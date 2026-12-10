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

MYTEL_PROJECT="mytel-remote"
# Version of the installer and of this tool: the version of the image they
# belong to (docker/Dockerfile writes it to the image label).
MYTEL_PRODUCT_VERSION="1.0.0"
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
DATA_DIR_DEFAULT="/var/lib/mytel-remote"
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
say() { printf '%s\n' "$*"; }
note() { printf '   %s\n' "$*"; }
warn() { printf 'WARNING: %s\n' "$*" >&2; }
die() { local code="$1"; shift; printf 'ERROR: %s\n' "$*" >&2; exit "$code"; }
usage_error() { printf 'ERROR: %s\n\nRun with --help for usage.\n' "$*" >&2; exit "$EXIT_USAGE"; }

is_yes() { case "$(printf '%s' "$1" | tr 'A-Z' 'a-z')" in 1|true|yes|on|y) return 0 ;; esac; return 1; }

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

# Asks a yes/no question on the terminal; without one, the default is used.
confirm() {
    local question="$1" default="${2:-no}" reply hint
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
    mapfile -t r < <(od -An -v -N "$n" -tu1 /dev/urandom | tr -s ' \n' '\n\n' | grep -v '^$')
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
password_problem() {
    local pw="$1"
    if [ "${#pw}" -lt 12 ]; then
        say 'it is shorter than 12 characters'
    elif ! printf '%s' "$pw" | grep -q '[A-Z]' || ! printf '%s' "$pw" | grep -q '[a-z]'; then
        say 'it needs upper-case and lower-case letters'
    elif ! printf '%s' "$pw" | grep -q '[0-9]'; then
        say 'it needs a number'
    elif ! printf '%s' "$pw" | LC_ALL=C grep -q '^[!-~]*[A-Za-z][!-~]*$' || printf '%s' "$pw" | grep -q "[\"'\`]"; then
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
# in single quotes, which Compose takes literally.
env_set() {
    local key="$1" value="$2" file
    check_key "$key"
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
        [ -f "$file" ] && grep -v -E "^${key}=" "$file"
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
                if [ -z "$value" ]; then value='' ; else value='******** (set)'; fi ;;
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
        [ -f "$file" ] && grep -v -E "^${key}=" "$file"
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

is_project_container() { case "$1" in "$MYTEL_PROJECT"-*) return 0 ;; esac; return 1; }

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
dk() {
    local group verb a
    case "${1:-}" in
        '' | prune | system)
            die "$EXIT_ERROR" "refused: docker ${1:-} is not something this tool does." ;;
    esac
    for a in "$@"; do
        [ "$a" = prune ] && die "$EXIT_ERROR" "refused: this tool never prunes Docker."
    done
    group="$1"
    verb="$group"
    case "$group" in container | image | volume | network) verb="${2:-}"; shift ;; esac
    shift
    case "$group/$verb" in
        container/exec)
            # The first non-option argument is the container; the rest is the command.
            for a in "$@"; do
                case "$a" in -*) continue ;; esac
                is_project_container "$a" || die "$EXIT_ERROR" "refused: '$a' is not a container of this project."
                break
            done
            ;;
        container/*)
            case "$verb" in
                stop | rm | kill | restart | start | pause | unpause | wait | inspect | port | top | update | stats)
                    for a in "$@"; do
                        case "$a" in -*) continue ;; esac
                        is_project_container "$a" || die "$EXIT_ERROR" "refused: '$a' is not a container of this project."
                    done
                    ;;
                ps | logs | attach) ;;
                *) die "$EXIT_ERROR" "refused: docker $group $verb is not something this tool does." ;;
            esac
            ;;
        image/rm)
            for a in "$@"; do
                case "$a" in -*) continue ;; esac
                project_image_refs | grep -qxF -- "$a" || die "$EXIT_ERROR" "refused: '$a' is not an image of this installation."
            done
            ;;
        image/*)
            case "$verb" in inspect | ls | list | pull) ;; *) die "$EXIT_ERROR" "refused: docker $group $verb is not something this tool does." ;; esac
            ;;
        volume/rm)
            for a in "$@"; do
                case "$a" in
                    -*) continue ;;
                    "$MYTEL_PROJECT"-* | "$MYTEL_PROJECT"_*) ;;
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
            case "$verb" in pull | ps | info | version | run) ;; *) die "$EXIT_ERROR" "refused: docker $verb is not something this tool does." ;; esac
            ;;
    esac
    docker "$@"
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

# Names of the containers of this project (running or not).
project_containers() { docker ps -a --filter "label=com.docker.compose.project=$MYTEL_PROJECT" --format '{{.Names}}' 2>/dev/null; }

# Prints "<container> <host port>" for every port a running container publishes.
docker_published_ports() {
    docker ps --format '{{.Names}}|{{.Ports}}' 2>/dev/null | awk -F'|' '
        {
            n = split($2, items, ", ")
            for (i = 1; i <= n; i++) {
                if (match(items[i], /:[0-9]+(-[0-9]+)?->/)) {
                    range = substr(items[i], RSTART + 1, RLENGTH - 3)
                    m = split(range, e, "-")
                    if (m == 2) for (p = e[1]; p <= e[2]; p++) print $1, p
                    else print $1, e[1]
                }
            }
        }'
}

# Answers an HTTP request from inside the console container, which works in
# every deployment mode. Prints the body, then the status code on a line.
http_probe() {
    local path="$1"
    dk container exec "$(ctr app)" curl -s -o - -w '\n%{http_code}' --noproxy '*' --max-time 15 "http://127.0.0.1:8080$path" 2>/dev/null
}
