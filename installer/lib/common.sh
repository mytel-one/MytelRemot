# shellcheck shell=bash
# Shared by the quick installer and the mytel-remote command line tool.
#
# Rules this library keeps, whichever command runs:
#   - Docker is only ever addressed for the project "mytel-remote": every
#     Compose call names the project and its files explicitly (dc), and every
#     other Docker call goes through dk, which refuses what this tool must
#     never do (pruning, system-wide commands, anything of another project).
#   - .env is edited key by key and never replaced on an existing installation.
#   - Passwords are shown once, on the terminal, and never written to a log.

# The constants and flags defined below are read by the scripts and libraries
# that source this file. Checked on its own, this file cannot show those reads.
# shellcheck disable=SC2034
MYTEL_PROJECT="mytel-remote"
# Version of the installer and of this tool: the version of the image they
# belong to (docker/Dockerfile writes it to the image label).
MYTEL_PRODUCT_VERSION="1.0.5"
MYTEL_PRODUCT_IMAGE="dashsaman/mytel-remote:${MYTEL_PRODUCT_VERSION}"

# The four paths can be moved for tests; a customer never needs to.
: "${MYTEL_REMOTE_CLI_INSTALL_DIR:=/opt/mytel-remote}"
: "${MYTEL_REMOTE_CLI_LIB_DIR:=${MYTEL_REMOTE_CLI_INSTALL_DIR}/lib}"
: "${MYTEL_REMOTE_CLI_BACKUP_DIR:=/var/backups/mytel-remote}"
: "${MYTEL_REMOTE_CLI_BIN:=/usr/local/bin/mytel-remote}"
INSTALL_DIR="$MYTEL_REMOTE_CLI_INSTALL_DIR"
LIB_DIR="$MYTEL_REMOTE_CLI_LIB_DIR"
BACKUP_DIR="$MYTEL_REMOTE_CLI_BACKUP_DIR"
BIN_PATH="$MYTEL_REMOTE_CLI_BIN"
# Where the kernel's socket tables are read from (tests provide their own).
: "${MYTEL_REMOTE_CLI_PROC_NET:=/proc/net}"

MIN_FREE_DISK_MB=10240
MIN_MEMORY_MB=1024
# Fixed by the protocol and probed from outside.
NATIVE_PORTS_TCP="21115 21116 21117 21118 21119"
NATIVE_PORTS_UDP="21116"
TLS_PORTS="80 443"
# The image runs everything as this user (www-data in the image).
RUN_UID=82
RUN_GID=82
SERVICES="app db caddy"
DEPLOY_FILES="compose.yml compose.mariadb.yml compose.tls.yml compose.external-server.yml Caddyfile .env.example"

EXIT_OK=0
EXIT_ERROR=1
EXIT_USAGE=2
EXIT_NOT_ROOT=3
EXIT_UNSUPPORTED=4
EXIT_DISK=5
EXIT_MEMORY=6
EXIT_PORT=7
EXIT_DOCKER=8
EXIT_NETWORK=10
EXIT_CHECKSUM=11
EXIT_CONFIG=12

# ---- output -------------------------------------------------------------------
# ERROR_REPORTED: set when a message was already printed, so that the exit
# trap of the tool does not add a second one.
ERROR_REPORTED=0
say() { printf '%s\n' "$*"; }
note() { printf '   %s\n' "$*"; }
warn() { printf 'WARNING: %s\n' "$*" >&2; }
die() { local code="$1"; shift; ERROR_REPORTED=1; printf 'ERROR: %s\n' "$*" >&2; exit "$code"; }
usage_error() { ERROR_REPORTED=1; printf 'ERROR: %s\n\nRun with --help for usage.\n' "$*" >&2; exit "$EXIT_USAGE"; }

# Lower-case of a value, ASCII letters only. Values compared here are ASCII
# keywords (yes, on, builtin, proxy) and hostnames are ASCII by definition, so
# a letter outside A-Z stays as it is and keeps the value recognisable as
# invalid: folding other alphabets is not meant.
# shellcheck disable=SC2018,SC2019
lower_ascii() { printf '%s' "$1" | tr 'A-Z' 'a-z'; }

is_yes() { case "$(lower_ascii "$1")" in 1|true|yes|on|y) return 0 ;; esac; return 1; }

# The address this machine has on the network its default route leaves by:
# what clients on that network reach it at. Nothing when no address is found
# (a machine without a network, or a container). The same function is in both
# installers: the three must stay the same. Never fails.
host_ipv4() {
    local out=''
    out="$( { ip -4 route get 1 2>/dev/null || true; } | sed -n 's/.* src \([0-9][0-9.]*\).*/\1/p' | head -n 1)"
    [ -n "$out" ] || out="$( { hostname -I 2>/dev/null | tr ' ' '\n' | grep -E '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$' | head -n 1; } || true)"
    printf '%s\n' "${out:-}"
}

# True for an address that is reached from its own network only (the private
# and the link-local ranges). The same function is in both installers.
ipv4_private() {
    local a b
    IFS=. read -r a b _ <<<"${1:-}"
    case "$a.$b" in
        10.* | 127.* | 169.254 | 192.168 | 192.0.0 | 172.1[6-9] | 172.2[0-9] | 172.3[0-1]) return 0 ;;
        *) return 1 ;;
    esac
}

# Prints its argument once, on the terminal only: standard output when that is
# a terminal, otherwise the controlling terminal. Returns 1 when there is none
# (output redirected and no terminal): the caller then says how to retrieve the
# value, instead of writing it where a log may capture it.
reveal() {
    if [ -t 1 ]; then printf '%s\n' "$1"; return 0; fi
    if { : </dev/tty; } 2>/dev/null && [ -w /dev/tty ]; then
        printf '%s\n' "$1" >/dev/tty
        return 0
    fi
    return 1
}

# Asks a yes/no question on the terminal; without one the default is used.
# With --yes (ASSUME_YES) the answer is yes. The one question that is never
# answered by it is the name that has to be typed for a purge.
ASSUME_YES=0
confirm() {
    local question="$1" default="${2:-no}" reply hint
    if [ "$ASSUME_YES" = 1 ]; then return 0; fi
    if is_yes "$default"; then hint='Y/n'; else hint='y/N'; fi
    if ! { : </dev/tty; } 2>/dev/null; then
        is_yes "$default"
        return
    fi
    while :; do
        printf '%s [%s] ' "$question" "$hint" >/dev/tty
        IFS= read -r reply </dev/tty || return 1
        [ -n "$reply" ] || reply="$default"
        case "$reply" in [Yy] | [Yy][Ee][Ss]) return 0 ;; [Nn] | [Nn][Oo]) return 1 ;; esac
    done
}

# ---- random values ------------------------------------------------------------
random_hex() { od -An -v -N "$1" -tx1 /dev/urandom | tr -d ' \n'; }

pick_char() {
    local alphabet="$1" byte
    byte="$(od -An -N1 -tu1 /dev/urandom | tr -d ' ')"
    printf '%s' "${alphabet:$((byte % ${#alphabet})):1}"
}

# A password for the product's policy: at least 12 characters with letters,
# upper and lower case, and numbers. Letters and digits only, without the ones
# that are easy to confuse when read from a screen (0 O o l 1 I).
new_password() {
    local length="${1:-20}"
    local upper='ABCDEFGHJKMNPQRSTUVWXYZ' lower='abcdefghijkmnpqrstuvwxyz' digits='23456789'
    local all="${upper}${lower}${digits}" i j n tmp out=''
    local -a chars=() r=()
    chars+=("$(pick_char "$upper")" "$(pick_char "$lower")" "$(pick_char "$digits")")
    while [ "${#chars[@]}" -lt "$length" ]; do chars+=("$(pick_char "$all")"); done
    n=${#chars[@]}
    mapfile -t r < <(od -An -v -N "$n" -tu1 /dev/urandom | tr -s '[:space:]' '\n' | grep -v '^$')
    [ "${#r[@]}" -eq "$n" ] || { new_password "$length"; return; }
    # Fisher-Yates shuffle, driven by /dev/urandom.
    for ((i = n - 1; i > 0; i--)); do
        j=$((r[i] % (i + 1)))
        tmp=${chars[i]}; chars[i]=${chars[j]}; chars[j]=$tmp
    done
    for ((i = 0; i < n; i++)); do out+="${chars[i]}"; done
    printf '%s' "$out"
}

# Prints why a password cannot be used, or nothing when it can: the policy
# (12 characters or more, letters in both cases, a number), and nothing that
# could not be stored in .env and typed at a prompt: whitespace and quotes.
# The installer carries the same rules (it runs before this file is at hand).
password_problem() {
    local pw="$1"
    if [ "${#pw}" -lt 12 ]; then
        say 'it is shorter than 12 characters'
    elif ! grep -q '[A-Z]' <<<"$pw" || ! grep -q '[a-z]' <<<"$pw"; then
        say 'it needs upper-case and lower-case letters'
    elif ! grep -q '[0-9]' <<<"$pw"; then
        say 'it needs a number'
    elif LC_ALL=C grep -q '[^ -~]' <<<"$pw" || grep -q "[[:space:]\"'\`]" <<<"$pw"; then
        say 'it may only contain printable characters without accents, and no whitespace or quotes'
    fi
}

# ---- settings (.env) and state --------------------------------------------------
env_file() { printf '%s/.env' "$INSTALL_DIR"; }
state_file() { printf '%s/state.env' "$INSTALL_DIR"; }
compose_files_file() { printf '%s/compose.files' "$INSTALL_DIR"; }

check_key() { printf '%s' "$1" | grep -Eq '^[A-Z][A-Z0-9_]*$' || usage_error "'$1' is not a setting name"; }

# Value of a setting in .env, or nothing. The file is read, never sourced.
env_get() {
    local key="$1" line
    check_key "$key"
    [ -f "$(env_file)" ] || return 0
    line="$(grep -m1 -E "^${key}=" "$(env_file)" || true)"
    line="${line#*=}"
    if [ "${line:0:1}" = "'" ] && [ "${line: -1}" = "'" ]; then
        line="${line:1:${#line} - 2}"
    fi
    printf '%s\n' "$line"
}

env_has() { [ -f "$(env_file)" ] && grep -q -E "^$1=" "$(env_file)"; }

# Sets one setting in .env and leaves every other line as it is. The file is
# replaced by a rename, so an interruption leaves either the old or the new
# file. A value Compose would read differently (spaces, #, $, quotes) is stored
# in single quotes, which Compose takes literally. What .env cannot hold at all
# (a single quote, a line break, anything but printable ASCII) is refused.
env_set() {
    local key="$1" value="$2" file
    check_key "$key"
    case "$value" in
        *$'\n'* | *$'\r'*) die "$EXIT_CONFIG" "$key cannot be stored in .env: a line break is not possible there." ;;
    esac
    if [ -n "$value" ] && ! printf '%s' "$value" | grep -Eq '^[A-Za-z0-9_./:@+=-]+$'; then
        if printf '%s' "$value" | grep -q "'" || [ "$(printf '%s' "$value" | LC_ALL=C grep -c '[^ -~]')" -gt 0 ]; then
            die "$EXIT_CONFIG" "$key cannot be stored in .env: single quotes and characters outside printable ASCII are not possible there."
        fi
        value="'$value'"
    fi
    file="$(env_file)"
    mkdir -p "$INSTALL_DIR"
    (umask 077; : > "$file.tmp")
    {
        if [ -f "$file" ]; then grep -v -E "^${key}=" "$file" || true; fi
        printf '%s=%s\n' "$key" "$value"
    } > "$file.tmp"
    chmod 600 "$file.tmp"
    mv -f "$file.tmp" "$file"
}

# Prints .env with every secret masked.
config_show() {
    local line key value
    [ -f "$(env_file)" ] || die "$EXIT_CONFIG" "$(env_file) does not exist: MyTel Remote is not installed here."
    while IFS= read -r line || [ -n "$line" ]; do
        case "$line" in '' | '#'*) printf '%s\n' "$line"; continue ;; esac
        key="${line%%=*}"
        value="${line#*=}"
        case "$key" in
            *PASSWORD* | *SECRET* | *TOKEN* | *_KEY)
                # A public key is meant to be published: it is shown as it is.
                case "$key" in
                    *PUBLIC_KEY) ;;
                    *) if [ -z "$value" ]; then value='' ; else value='******** (set)'; fi ;;
                esac ;;
        esac
        printf '%s=%s\n' "$key" "$value"
    done < "$(env_file)"
}

# The state file holds what is not a setting: versions and dates.
state_get() {
    local key="$1"
    check_key "$key"
    [ -f "$(state_file)" ] || return 0
    grep -m1 -E "^${key}=" "$(state_file)" | cut -d= -f2- || true
}

state_set() {
    local key="$1" value="$2" file
    check_key "$key"
    printf '%s' "$value" | grep -Eq '^[A-Za-z0-9_./:@+=-]*$' || die "$EXIT_ERROR" "cannot record $key in the state file."
    file="$(state_file)"
    mkdir -p "$INSTALL_DIR"
    (umask 077; : > "$file.tmp")
    {
        if [ -f "$file" ]; then grep -v -E "^${key}=" "$file" || true; fi
        printf '%s=%s\n' "$key" "$value"
    } > "$file.tmp"
    chmod 600 "$file.tmp"
    mv -f "$file.tmp" "$file"
}

is_installed() { [ -f "$(env_file)" ] && [ -s "$(compose_files_file)" ]; }

require_installed() {
    is_installed || die "$EXIT_CONFIG" "MyTel Remote is not installed in $INSTALL_DIR (.env or compose.files is missing)."
}

# ---- Docker ---------------------------------------------------------------------
# Container of this project for a service name.
ctr() {
    case " $SERVICES " in
        *" $1 "*) ;;
        *) die "$EXIT_ERROR" "'$1' is not a service of this project." ;;
    esac
    printf '%s-%s' "$MYTEL_PROJECT" "$1"
}

# True for exactly the container names of this installation's services
# (mytel-remote-app, mytel-remote-db, mytel-remote-caddy) — a name that merely
# begins the same is something else's.
is_project_container() {
    local service
    for service in $SERVICES; do
        [ "$1" = "$MYTEL_PROJECT-$service" ] && return 0
    done
    return 1
}

# Image references this installation has used: the running one and the one
# before it. Only these may ever be removed.
project_image_refs() {
    local ref
    for ref in "$(env_get MYTEL_REMOTE_IMAGE)" "$(state_get MYTEL_REMOTE_PREVIOUS_IMAGE)" "$MYTEL_PRODUCT_IMAGE"; do
        [ -n "$ref" ] && printf '%s\n' "$ref"
    done | sort -u
}

# Every Docker call that is not a Compose call goes through here. It works
# from an allow-list and refuses what this tool must never do, whatever calls
# it: pruning, system-wide commands, and touching a container, volume or image
# that is not this project's. Container forms are always written in full
# (docker container inspect, not docker inspect).
#
# Options that take a value, per command (the value is not a container name).
dk_value_options() {
    case "$1" in
        exec) printf '%s' '-e --env --env-file -n --name -p --publish -u --user -w --workdir' ;;
        logs) printf '%s' '--tail -n --since --until' ;;
        attach) printf '%s' '--detach-keys' ;;
        stop | restart | kill) printf '%s' '-t --time --timeout -s --signal' ;;
        inspect) printf '%s' '-f --format' ;;
        stats) printf '%s' '--format' ;;
        *) printf '%s' '' ;;
    esac
}

# Prints the arguments that are left after the options: what names containers.
# list holds the options that take a value, separated by spaces.
dk_container_args() {
    local list=" $1 "
    shift
    while [ $# -gt 0 ]; do
        case "$1" in -*) ;; *) break ;; esac
        case "$list" in
            *" $1 "*) [ $# -ge 2 ] || break; shift 2 ;;
            *) shift ;;
        esac
    done
    printf '%s\n' "$@"
}

dk() {
    local -a call=("$@")
    local group verb a
    case "${1:-}" in
        '' | prune | system)
            die "$EXIT_ERROR" "refused: docker ${1:-} is not something this tool does." ;;
    esac
    for a in "${call[@]}"; do
        case "$a" in
            prune) die "$EXIT_ERROR" "refused: this tool never prunes Docker." ;;
            system) die "$EXIT_ERROR" "refused: docker system is not something this tool does." ;;
        esac
    done
    group="$1"
    verb="$group"
    case "$group" in container | image | volume | network) verb="${2:-}"; shift ;; esac
    shift
    case "$group/$verb" in
        # The first name is the container; what follows is the command run
        # in it or an argument of the call.
        container/exec | container/logs | container/attach | container/port | container/top | container/wait)
            a="$(dk_container_args "$(dk_value_options "$verb")" "$@" | head -n 1)"
            if [ -z "$a" ] || ! is_project_container "$a"; then
                die "$EXIT_ERROR" "refused: this tool names only containers of this project."
            fi
            ;;
        # One or more containers, and nothing else.
        container/stop | container/rm | container/kill | container/restart | container/start | container/pause | container/unpause | container/inspect | container/stats)
            while IFS= read -r a; do
                is_project_container "$a" || die "$EXIT_ERROR" "refused: '$a' is not a container of this project."
            done < <(dk_container_args "$(dk_value_options "$verb")" "$@")
            ;;
        container/ps) ;;
        container/*) die "$EXIT_ERROR" "refused: docker $group $verb is not something this tool does." ;;
        image/rm)
            for a in "$@"; do
                case "$a" in -*) continue ;; esac
                project_image_refs | grep -qxF -- "$a" || die "$EXIT_ERROR" "refused: '$a' is not an image of this installation."
            done
            ;;
        image/*)
            # tag only names the image that ran for a rollback: mytel-remote-previous:<id>.
            case "$verb" in
                inspect | ls | list | pull) ;;
                tag) case "${!#}" in "$MYTEL_PROJECT"-previous:*) ;; *) die "$EXIT_ERROR" "refused: docker image tag names only $MYTEL_PROJECT-previous:<id> here." ;; esac ;;
                *) die "$EXIT_ERROR" "refused: docker $group $verb is not something this tool does." ;;
            esac
            ;;
        # Compose names the volumes of a project "<project>_<name>".
        volume/rm)
            for a in "$@"; do
                case "$a" in
                    -*) continue ;;
                    "$MYTEL_PROJECT"_*) ;;
                    *) die "$EXIT_ERROR" "refused: '$a' is not a volume of this project." ;;
                esac
            done
            ;;
        volume/*)
            case "$verb" in inspect | ls | list) ;; *) die "$EXIT_ERROR" "refused: docker $group $verb is not something this tool does." ;; esac
            ;;
        network/*)
            case "$verb" in inspect | ls | list) ;; *) die "$EXIT_ERROR" "refused: docker $group $verb is not something this tool does." ;; esac
            ;;
        *)
            case "$verb" in
                pull | ps | info | version | run) ;;
                # Which Compose is at hand: asked without a project.
                compose) [ "${1:-}" = version ] || die "$EXIT_ERROR" "refused: docker compose goes through dc, with the project named." ;;
                *) die "$EXIT_ERROR" "refused: docker $verb is not something this tool does." ;;
            esac
            ;;
    esac
    # The call goes out exactly as it came in: the checks above only read it.
    docker "${call[@]}"
}

# Every Compose call goes through here: the project name, the project
# directory and the files are always explicit, so the command works from any
# directory and can only ever address this installation.
dc() {
    local -a args=()
    local file
    require_installed
    while IFS= read -r file; do
        [ -n "$file" ] || continue
        [ -f "$INSTALL_DIR/$file" ] || die "$EXIT_CONFIG" "$INSTALL_DIR/$file is listed in compose.files but is missing."
        args+=(-f "$INSTALL_DIR/$file")
    done < "$(compose_files_file)"
    [ "${#args[@]}" -gt 0 ] || die "$EXIT_CONFIG" "no Compose file is listed in $(compose_files_file)."
    # The operator's own additions (resource limits, labels...), if any.
    if [ -f "$INSTALL_DIR/compose.custom.yml" ] && ! grep -qx 'compose.custom.yml' "$(compose_files_file)"; then
        args+=(-f "$INSTALL_DIR/compose.custom.yml")
    fi
    docker compose --project-name "$MYTEL_PROJECT" --project-directory "$INSTALL_DIR" "${args[@]}" "$@"
}

docker_usable() { docker info >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; }

# The version of the Compose plugin, or nothing.
compose_version() { dk compose version --short 2>/dev/null || true; }

# Names of the containers of this project (running or not). Empty when Docker
# does not answer; dr_docker reports that.
project_containers() { docker ps -a --filter "label=com.docker.compose.project=$MYTEL_PROJECT" --format '{{.Names}}' 2>/dev/null || true; }

# Prints "<container> <host port> <tcp|udp>" for every port a running
# container publishes.
docker_published_ports() {
    { docker ps --format '{{.Names}}|{{.Ports}}' 2>/dev/null || true; } | awk -F'|' '
        {
            n = split($2, items, ", ")
            for (i = 1; i <= n; i++) {
                if (match(items[i], /:[0-9]+(-[0-9]+)?->/)) {
                    proto = (items[i] ~ /\/udp$/) ? "udp" : "tcp"
                    range = substr(items[i], RSTART + 1, RLENGTH - 3)
                    m = split(range, e, "-")
                    if (m == 2) for (p = e[1]; p <= e[2]; p++) print $1, p, proto
                    else print $1, e[1], proto
                }
            }
        }'
}

# Answers an HTTP request from inside the console container, which works in
# every deployment mode. Prints the body, then the status code on a line (no
# line at all when the console cannot be asked).
http_probe() {
    local path="$1"
    dk container exec "$(ctr app)" curl -s -o - -w '\n%{http_code}' --noproxy '*' --max-time 15 "http://127.0.0.1:8080$path" 2>/dev/null || true
}
