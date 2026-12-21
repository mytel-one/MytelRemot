#!/usr/bin/env bash
# MyTel Remote — quick installer.
#
#   install.sh                               asks for what is not given
#   install.sh --yes --domain remote.example.com
#
# Options:
#   --yes                    no questions; what is needed must be given here
#   --domain HOSTNAME        public name of the installation (a bare hostname)
#   --public-ipv4 ADDRESS    public address of this host, when it has no name;
#                            without it, the address of this machine on its network
#   --admin-username NAME    administrator login name (default: admin)
#   --admin-password-file F  first line of F is the administrator's password;
#                            without it one is generated and shown once
#   --image REF              image to install (default: the released image)
#   --db sqlite|mariadb|external      database (default: sqlite)
#   --tls none|builtin|proxy          TLS (default: none; builtin needs a name)
#   --http-port PORT         host port of the web console (default: 8080)
#   --data-dir DIR           where the data is kept (default: /var/lib/mytel-remote)
#   --dry-run                check the host and show what would be done
#   --version | --help
#
# Written for Ubuntu 22.04/24.04/26.04 and Debian 12/13 on x86-64 or arm64.
# Needs 10 GB of free disk and 1 GB of memory. Installs Docker Engine with its
# Compose plugin from Docker's own repository when Docker is missing.
#
# The installer is one command on purpose. Everything version-specific — the
# Compose files, the settings it needs and the mytel-remote command line tool
# — travels inside the image and is taken from there, so it always matches
# the image that is installed.
#
# Exit codes: 0 ok · 1 failed · 2 usage · 3 not root · 4 unsupported system ·
# 5 disk · 6 memory · 7 port in use · 8 Docker · 10 network · 11 checksum ·
# 12 settings.

MYTEL_REMOTE_VERSION="1.0.4"
MYTEL_REMOTE_IMAGE="dashsaman/mytel-remote:1.0.4"

say() { printf '%s\n' "$*"; }
warn() { printf 'WARNING: %s\n' "$*" >&2; }
die() { local code="$1"; shift; printf 'ERROR: %s\n' "$*" >&2; exit "$code"; }
usage_error() { printf 'ERROR: %s\n\nRun with --help for usage.\n' "$*" >&2; exit 2; }
cleanup() {
    # The copy of the libraries taken out of the image, and what the
    # deployment library staged (deploy.sh sets STAGE_DIR only later).
    [ -z "${LIBS_DIR:-}" ] || rm -rf "$LIBS_DIR"
    [ -z "${STAGE_DIR:-}" ] || rm -rf "$STAGE_DIR"
}

usage() {
    if [ -f "$0" ]; then
        awk 'NR > 1 && /^#/ { sub(/^# ?/, ""); print; next } NR > 1 { exit }' "$0"
    else
        say "MyTel Remote installer $MYTEL_REMOTE_VERSION. Save it as install.sh and run: bash install.sh --help"
    fi
}

# ---- own checksum -------------------------------------------------------------
# The installer checks its own checksum before anything else when it is told
# what the checksum must be (the bootstrap does), or when the published
# checksum file lies next to it.
verify_own_checksum() {
    local script="$1" expected="${MYTEL_REMOTE_INSTALL_SHA256:-}" actual
    if [ -z "$expected" ] && [ -f "$script.sha256" ]; then
        expected="$(awk 'NR == 1 { print $1 }' "$script.sha256")"
    fi
    [ -n "$expected" ] || return 0
    if [ ! -f "$script" ]; then
        say "ERROR: the checksum can only be checked when this installer is a file on disk, not '$script'. Save it and run: bash install.sh" >&2
        exit 11
    fi
    actual="$(sha256sum "$script" | awk '{ print $1 }')"
    if [ "$actual" != "$expected" ]; then
        say "ERROR: the checksum of this installer is $actual, not $expected. The download is incomplete or the file was changed; take it again from its published location." >&2
        exit 11
    fi
}

# ---- before anything is installed ---------------------------------------------
# These few checks run first, so Docker is not installed on a machine that
# cannot run the product. The full checks, with everything they look at, run
# once the libraries of the image are available.
early_checks() {
    local mb
    [ "$(id -u)" -eq 0 ] || die 3 "run this as root (sudo)."
    case "$(uname -m)" in
        x86_64 | amd64 | aarch64 | arm64) ;;
        *) die 4 "this machine has a $(uname -m) processor; the image exists for x86-64 (amd64) and arm64." ;;
    esac
    mb="$(df -Pk /var/lib 2>/dev/null | awk 'NR == 2 { print int($4 / 1024) }')"
    if [ -n "$mb" ] && [ "$mb" -lt 10240 ]; then
        die 5 "only ${mb} MB are free under /var/lib; at least 10240 MB (10 GB) are needed."
    fi
    mb="$(awk '/^MemTotal:/ { print int($2 / 1024) }' /proc/meminfo 2>/dev/null)"
    if [ "${mb:-0}" -lt 1024 ]; then
        die 6 "this machine has ${mb:-?} MB of memory; at least 1024 MB are needed."
    fi
}

# Docker's signing key is trusted only when its fingerprint is this one.
DOCKER_SIGNING_KEY_FINGERPRINT=9DC858229FC7DD38854AE2D88D81803C0EBFCD88

# Prints the fingerprint of the primary key of a key file, or nothing.
docker_key_fingerprint() {
    gpg --show-keys --with-fingerprint "$1" 2>/dev/null | awk '/^pub / { getline; gsub(/[ \t]/, ""); print; exit }'
}

# True when a key file is Docker's signing key.
is_docker_signing_key() { [ "$(docker_key_fingerprint "$1")" = "$DOCKER_SIGNING_KEY_FINGERPRINT" ]; }

# True when a source file of the repository (written in the deb822 way, as
# this installer writes it) names the given suite among its suites.
source_names_suite() {
    local suites
    suites="$(grep -hE '^Suites:' "$1" 2>/dev/null | tr -s ' \t' ' ' | tr '\n' ' ' || true)"
    case " $suites" in *" $2 "*) return 0 ;; esac
    return 1
}

# Installs Docker from Docker's own repository when it is missing. Only the
# engine, its command line and the Compose plugin are installed, without
# recommended extras; nothing else on the host is changed. The repository is
# reached over HTTPS only, and its signing key is verified by fingerprint
# before anything trusts it. Its suite is the code name of the release of this
# system (jammy, noble, bookworm, trixie): the repository knows no release by
# its number. The two paths are those of the machine, unless the tests point
# them elsewhere.
pf_ensure_docker() {
    local id suite fingerprint mine code
    local os_release="${MYTEL_INSTALL_OS_RELEASE:-/etc/os-release}" etc="${MYTEL_INSTALL_ETC:-/etc}"
    if command -v docker >/dev/null 2>&1 && [ -d /run/systemd/system ] && ! docker info >/dev/null 2>&1; then
        say "Docker is installed but not running; starting it."
        systemctl enable --now docker >/dev/null 2>&1 || true
    fi
    if docker info >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; then return 0; fi
    command -v apt-get >/dev/null 2>&1 || die 8 "Docker is not installed and this system has no apt. Install Docker Engine with its Compose plugin and run this again."
    [ -r "$os_release" ] || die 4 "this system has no /etc/os-release; it is not Ubuntu or Debian."
    id="$(sed -n 's/^ID=//p' "$os_release" | tr -d '"')"
    suite="$(sed -n 's/^VERSION_CODENAME=//p' "$os_release" | tr -d '"')"
    case "$id" in
        ubuntu | debian) ;;
        *) die 4 "this installer is written for Ubuntu 22.04/24.04 and Debian 12/13; $id is neither. Install Docker yourself and use the Compose deployment (docs/DEPLOYMENT.md)." ;;
    esac
    [ -n "$suite" ] || die 4 "this system ($id) does not name the code name of its release in /etc/os-release (VERSION_CODENAME), so the suite of Docker's repository is not known for it. Install Docker yourself and use the Compose deployment (docs/DEPLOYMENT.md)."

    say "Installing Docker Engine and its Compose plugin from https://download.docker.com ..."
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -qq || die 10 "could not read the package lists of $id: its package mirror is not reachable from here. Run 'apt-get update' to see why. Some networks refuse plain http, which the mirror addresses of the distribution use by default: switch them to their https addresses (the same names with https:// in /etc/apt/sources.list.d/). Behind a proxy, set http_proxy and https_proxy for root. Then run this again."
    apt-get install -y -qq --no-install-recommends ca-certificates curl gnupg >/dev/null ||
        die 10 "could not install ca-certificates, curl and gnupg, which are needed to add a repository. Check the network or the package mirror and run this again."

    install -m 0755 -d "$etc/apt/keyrings"
    curl -fsSL "https://download.docker.com/linux/$id/gpg" -o "$etc/apt/keyrings/docker.asc.new" ||
        die 10 "could not download Docker's signing key from https://download.docker.com."
    fingerprint="$(docker_key_fingerprint "$etc/apt/keyrings/docker.asc.new")"
    if [ "$fingerprint" != "$DOCKER_SIGNING_KEY_FINGERPRINT" ]; then
        rm -f "$etc/apt/keyrings/docker.asc.new"
        die 8 "the key downloaded as Docker's does not have the expected fingerprint 9DC8 5822 9FC7 DD38 854A E2D8 8D81 803C 0EBF CD88 (it is ${fingerprint:-not a key}). Nothing was installed."
    fi
    mv -f "$etc/apt/keyrings/docker.asc.new" "$etc/apt/keyrings/docker.asc"
    chmod a+r "$etc/apt/keyrings/docker.asc"
    # Docker's repository is the only place packages of this installation come
    # from, and it is reached over HTTPS only. A source file written here
    # before is kept only when it names the suite of this system; a source of
    # the same repository that is not this installer's is left alone.
    mine="$etc/apt/sources.list.d/docker.sources"
    if [ -f "$mine" ] && ! source_names_suite "$mine" "$suite"; then rm -f "$mine"; fi
    if [ ! -f "$mine" ] && ! grep -rsq 'download.docker.com' "$etc/apt/sources.list" "$etc/apt/sources.list.d" 2>/dev/null; then
        # The suite is asked for before anything depends on it, so that a
        # system the repository has no release for is named, and not the
        # network.
        code="$(curl -s -o /dev/null -m 30 -w '%{http_code}' "https://download.docker.com/linux/$id/dists/$suite/InRelease" || true)"
        case "$code" in
            200) ;;
            404) die 4 "Docker's repository has no release for this system ($id, $suite). Install Docker yourself and use the Compose deployment (docs/DEPLOYMENT.md)." ;;
            *) die 10 "could not read the release for $suite on https://download.docker.com (answer ${code:-none}). It is reached over HTTPS only: check the network, the clock and any proxy, then run this again." ;;
        esac
        install -m 0755 -d "$etc/apt/sources.list.d"
        printf 'Types: deb\nURIs: https://download.docker.com/linux/%s\nSuites: %s\nComponents: stable\nArchitectures: %s\nSigned-By: %s/apt/keyrings/docker.asc\n' \
            "$id" "$suite" "$(dpkg --print-architecture 2>/dev/null || uname -m)" "$etc" > "$mine"
    fi
    apt-get update -qq || die 10 "could not read the package lists after adding Docker's repository. It is reached over HTTPS only: check the network, the clock and any proxy, then run this again."
    # Read first and judged afterwards: grep -q on a pipe stops reading early,
    # and under pipefail the interrupted writer would fail the whole line.
    policy="$(apt-cache policy docker-ce 2>/dev/null || true)"
    case "$policy" in
        *download.docker.com*) ;;
        *) die 10 "Docker's repository did not answer, so its packages are not available. This installer installs Docker from https://download.docker.com only: make that address reachable, or install Docker yourself and run this again." ;;
    esac
    apt-get install -y -qq --no-install-recommends docker-ce docker-ce-cli containerd.io docker-compose-plugin >/dev/null ||
        die 8 "installing the Docker packages failed. See the output of: apt-get install docker-ce docker-ce-cli containerd.io docker-compose-plugin"
    if [ -d /run/systemd/system ]; then systemctl enable --now docker >/dev/null 2>&1; fi
    if ! { docker info >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; }; then
        die 8 "Docker was installed but does not answer. See: journalctl -u docker"
    fi
}

# ---- answers ------------------------------------------------------------------
# The same function is in the image's library (lib/common.sh): the installer
# needs it before that library is at hand, and the two must stay the same.
# shellcheck disable=SC2018,SC2019
lower_ascii() { printf '%s' "$1" | tr 'A-Z' 'a-z'; }

valid_hostname() { grep -Eq '^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$' <<<"$1"; }
valid_port() { grep -Eq '^[0-9]+$' <<<"$1" && [ "$1" -ge 1 ] && [ "$1" -le 65535 ]; }
valid_username() { grep -Eq '^[A-Za-z0-9._@-]{1,64}$' <<<"$1"; }
# Four numbers from 0 to 255, apart; nothing else. The same function is in the
# installer without a container.
valid_ipv4() {
    local part
    grep -Eq '^([0-9]{1,3}\.){3}[0-9]{1,3}$' <<<"$1" || return 1
    for part in ${1//./ }; do
        [ "$((10#$part))" -le 255 ] || return 1
    done
    return 0
}
have_terminal() { { : </dev/tty; } 2>/dev/null; }

# Without a name and without an address, the desktop and mobile apps are told
# the servers are at the address of this machine on its network (DEF-092: an
# installation without either told them "localhost"). Nothing is looked for
# with a name, with built-in TLS (which needs a name), or when an address is
# there already.
find_address() {
    [ -z "$PLAN_DOMAIN" ] && [ "$PLAN_TLS" != builtin ] && [ -z "$PLAN_IPV4" ] || return 0
    PLAN_IPV4="$(host_ipv4)"
}

# The address this machine has on the network its default route leaves by:
# what clients on that network reach it at. Nothing when no address is found
# (a machine without a network, or a container). The same function is in the
# installer without a container and in the image's library (lib/common.sh,
# host_ipv4): the three must stay the same.
host_ipv4() {
    local out=''
    out="$( { ip -4 route get 1 2>/dev/null || true; } | sed -n 's/.* src \([0-9][0-9.]*\).*/\1/p' | head -n 1)"
    [ -n "$out" ] || out="$( { hostname -I 2>/dev/null | tr ' ' '\n' | grep -E '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$' | head -n 1; } || true)"
    printf '%s\n' "$out"
}

# True for an address that is reached from its own network only (the private
# and the link-local ranges). The same function is in the image's library
# (lib/common.sh, ipv4_private).
ipv4_private() {
    local a b
    IFS=. read -r a b _ <<<"$1"
    case "$a.$b" in
        10.* | 127.* | 169.254 | 192.168 | 192.0.0 | 172.1[6-9] | 172.2[0-9] | 172.3[0-1]) return 0 ;;
        *) return 1 ;;
    esac
}

# True for a host port of the web console that is one of the ports of the
# protocol, which the console must never take. (The library of the image keeps
# the same list as NATIVE_PORTS_TCP.)
protocol_ports=' 21115 21116 21117 21118 21119 '
is_protocol_port() { case "$protocol_ports" in *" $1 "*) return 0 ;; esac; return 1; }

# The product's password policy and what .env can hold, as in the image's
# library (lib/common.sh): the two must stay the same.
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

# Before anything is downloaded or written: what cannot work at all is refused
# here. The library of the image is not available yet, hence the same policy
# once more above.
early_settings_checks() {
    local v problem
    if [ ! -f "${MYTEL_REMOTE_CLI_INSTALL_DIR:-/opt/mytel-remote}/.env" ]; then
        if [ "$PLAN_DB" = external ]; then
            for v in DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD; do
                [ -n "${!v:-}" ] || usage_error "--db external needs the connection in the environment of this installer: export DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD (DB_PORT defaults to 3306), then run it again."
            done
        fi
        if [ -n "$PLAN_PASSWORD_FILE" ]; then
            [ -r "$PLAN_PASSWORD_FILE" ] || usage_error "cannot read the password file $PLAN_PASSWORD_FILE"
            password="$(head -n 1 "$PLAN_PASSWORD_FILE")"
            problem="$(password_problem "$password")"
            [ -z "$problem" ] || usage_error "the password in $PLAN_PASSWORD_FILE cannot be used: $problem"
        fi
    fi
}

# ask VARIABLE DEFAULT "question": on the terminal, or nothing to ask.
ask() {
    local reply
    printf '%s [%s] ' "$3" "$2" >/dev/tty
    IFS= read -r reply </dev/tty || reply=''
    printf -v "$1" '%s' "${reply:-$2}"
}

show_plan() {
    local password='generated, shown once'
    [ -z "$PLAN_PASSWORD_FILE" ] || password="read from $PLAN_PASSWORD_FILE"
    say "   version:       $PLAN_VERSION"
    say "   image:         $PLAN_IMAGE"
    say "   database:      $PLAN_DB"
    say "   TLS:           $PLAN_TLS${PLAN_DOMAIN:+ (name: $PLAN_DOMAIN)}"
    say "   web port:      $PLAN_HTTP_PORT"
    if [ -z "$PLAN_DOMAIN" ] && [ "$PLAN_TLS" != builtin ]; then
        if [ "${PLAN_IPV4_NONE:-0}" = 1 ]; then
            say "   address:       none (an address written before is removed)"
        else
            say "   address:       ${PLAN_IPV4:-none found; desktop and mobile apps need one (--public-ipv4)}"
        fi
    fi
    say "   data:          $PLAN_DATA_DIR"
    say "   administrator: $PLAN_ADMIN_USER, password $password"
}

# True when the address of the plan is a change for an existing installation:
# another one than the settings hold, or "none" while they hold one (an
# address that an earlier run wrote is then removed). Read for the questions,
# where Enter takes what the settings hold; a value given as an option counts
# as given without this.
address_is_a_change() {
    local current
    current="$(env_get MYTEL_REMOTE_PUBLIC_IPV4)"
    if [ "${PLAN_IPV4_NONE:-0}" = 1 ]; then [ -n "$current" ]; return; fi
    [ -n "$PLAN_IPV4" ] && [ "$PLAN_IPV4" != "$current" ]
}

# ---- main -----------------------------------------------------------------------
installer_main() {
    local given_domain=0 given_tls=0 given_port=0 given_db=0 given_data=0 given_ipv4=0
    local f d u choice
    verify_own_checksum "$0"

    PLAN_YES=0 PLAN_DRY_RUN=0 PLAN_VERSION="$MYTEL_REMOTE_VERSION" PLAN_IMAGE="$MYTEL_REMOTE_IMAGE"
    PLAN_DOMAIN='' PLAN_IPV4='' PLAN_ADMIN_USER=admin PLAN_PASSWORD_FILE='' PLAN_DB=sqlite PLAN_TLS=none
    PLAN_HTTP_PORT=8080 PLAN_DATA_DIR=/var/lib/mytel-remote
    while [ $# -gt 0 ]; do
        case "$1" in
            --yes | -y) PLAN_YES=1 ;;
            --dry-run) PLAN_DRY_RUN=1 ;;
            --domain)
                [ $# -ge 2 ] || usage_error "--domain needs a hostname"
                PLAN_DOMAIN="$(lower_ascii "$2")"
                given_domain=1
                shift
                ;;
            --public-ipv4)
                [ $# -ge 2 ] || usage_error "--public-ipv4 needs an address"
                PLAN_IPV4="$2"
                given_ipv4=1
                shift
                ;;
            --admin-username)
                [ $# -ge 2 ] || usage_error "--admin-username needs a name"
                PLAN_ADMIN_USER="$2"
                shift
                ;;
            --admin-password-file)
                [ $# -ge 2 ] || usage_error "--admin-password-file needs a file"
                PLAN_PASSWORD_FILE="$2"
                shift
                ;;
            --image)
                [ $# -ge 2 ] || usage_error "--image needs an image reference"
                PLAN_IMAGE="$2"
                shift
                ;;
            --db)
                [ $# -ge 2 ] || usage_error "--db needs sqlite, mariadb or external"
                PLAN_DB="$2"
                given_db=1
                shift
                ;;
            --tls)
                [ $# -ge 2 ] || usage_error "--tls needs none, builtin or proxy"
                PLAN_TLS="$2"
                given_tls=1
                shift
                ;;
            --http-port)
                [ $# -ge 2 ] || usage_error "--http-port needs a port"
                PLAN_HTTP_PORT="$2"
                given_port=1
                shift
                ;;
            --data-dir)
                [ $# -ge 2 ] || usage_error "--data-dir needs a directory"
                PLAN_DATA_DIR="$2"
                given_data=1
                shift
                ;;
            --version) say "MyTel Remote installer $MYTEL_REMOTE_VERSION"; return 0 ;;
            -h | --help) usage; return 0 ;;
            *) usage_error "unknown option '$1'" ;;
        esac
        shift
    done
    set -euo pipefail
    umask 022

    [ -z "$PLAN_DOMAIN" ] || valid_hostname "$PLAN_DOMAIN" || usage_error "'$PLAN_DOMAIN' is not a hostname (no scheme, path or port): --domain remote.example.com"
    [ -z "$PLAN_IPV4" ] || valid_ipv4 "$PLAN_IPV4" || usage_error "'$PLAN_IPV4' is not an IPv4 address (four numbers, nothing else): --public-ipv4 203.0.113.10"
    case "$PLAN_DB" in sqlite | mariadb | external) ;; *) usage_error "--db must be sqlite, mariadb or external" ;; esac
    case "$PLAN_TLS" in none | builtin | proxy) ;; *) usage_error "--tls must be none, builtin or proxy" ;; esac
    valid_port "$PLAN_HTTP_PORT" || usage_error "--http-port must be a port (1-65535)"
    if is_protocol_port "$PLAN_HTTP_PORT"; then
        usage_error "--http-port must not be one of the ports of the protocol (21115-21119)"
    fi
    case "$PLAN_DATA_DIR" in /*) ;; *) usage_error "--data-dir must be an absolute path" ;; esac
    valid_username "$PLAN_ADMIN_USER" || usage_error "'$PLAN_ADMIN_USER' is not a usable login name (letters, digits, . _ @ -)"
    if [ -n "$PLAN_PASSWORD_FILE" ]; then
        [ -r "$PLAN_PASSWORD_FILE" ] || usage_error "cannot read the password file $PLAN_PASSWORD_FILE"
    fi
    if [ "$PLAN_YES" = 1 ] && [ "$PLAN_TLS" = builtin ] && [ -z "$PLAN_DOMAIN" ]; then
        usage_error "--tls builtin needs --domain: a certificate cannot be issued for a bare address"
    fi
    if [ "$PLAN_YES" != 1 ] && ! have_terminal; then
        usage_error "there is no terminal to ask on: give every answer as an option and add --yes"
    fi
    early_checks
    early_settings_checks

    # --- Docker ---
    if ! { docker info >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; }; then
        if [ "$PLAN_DRY_RUN" = 1 ]; then
            warn "Docker is not usable here; without --dry-run it would be installed from https://download.docker.com."
        else
            pf_ensure_docker
        fi
    fi

    # --- the libraries of the image ---
    # LIBS_DIR is this installer's own: the deployment library sets STAGE_DIR
    # for something else once it is sourced.
    LIBS_DIR="$(mktemp -d "${TMPDIR:-/tmp}/mytel-remote-install.XXXXXX")"
    trap cleanup EXIT
    if [ "$PLAN_DRY_RUN" = 1 ] && ! docker image inspect "$PLAN_IMAGE" >/dev/null 2>&1; then
        # A dry run downloads nothing. Without the image, its checks cannot
        # run; the plan is shown with the first checks only.
        say
        say "Dry run for MyTel Remote in $MYTEL_REMOTE_CLI_INSTALL_DIR:"
        find_address
        show_plan
        say
        say "Nothing was changed. The image is not on this machine, so the checks of the image (ports, disk, memory on every path) were not run."
        return 0
    fi
    if ! docker image inspect "$PLAN_IMAGE" >/dev/null 2>&1; then
        say "Downloading the image $PLAN_IMAGE."
        docker pull --quiet "$PLAN_IMAGE" || die 10 "could not download $PLAN_IMAGE. Check that the address is right and that the registry can be reached, then run this again. Without Internet access, load the image from its file first (docs/DEPLOYMENT.md)."
    fi
    docker run --rm --network none --user 82:82 --entrypoint tar "$PLAN_IMAGE" -C /opt/mytel-remote -cf - cli | tar -xf - -C "$LIBS_DIR" \
        || die 8 "could not read the files inside $PLAN_IMAGE: it is not a MyTel Remote image of version $MYTEL_REMOTE_VERSION or later."
    for f in common preflight deploy; do
        [ -f "$LIBS_DIR/cli/lib/$f.sh" ] || die 8 "$PLAN_IMAGE is not a MyTel Remote image of version $MYTEL_REMOTE_VERSION or later: cli/lib/$f.sh is missing inside it."
        # shellcheck source=/dev/null
        . "$LIBS_DIR/cli/lib/$f.sh"
    done

    # --- an existing installation: what was not given comes from its .env ---
    if [ -f "$(env_file)" ]; then
        if [ "$given_tls" = 0 ]; then PLAN_TLS="$(env_get MYTEL_REMOTE_TLS)"; [ -n "$PLAN_TLS" ] || PLAN_TLS=none; fi
        if [ "$given_port" = 0 ]; then PLAN_HTTP_PORT="$(env_get MYTEL_REMOTE_HTTP_PORT)"; [ -n "$PLAN_HTTP_PORT" ] || PLAN_HTTP_PORT=8080; fi
        if [ "$given_domain" = 0 ]; then PLAN_DOMAIN="$(env_get MYTEL_REMOTE_DOMAIN)"; fi
        if [ "$given_ipv4" = 0 ]; then PLAN_IPV4="$(env_get MYTEL_REMOTE_PUBLIC_IPV4)"; fi
        if [ "$given_db" = 0 ]; then PLAN_DB="$(env_get MYTEL_REMOTE_DB)"; [ -n "$PLAN_DB" ] || PLAN_DB=sqlite; fi
        if [ "$given_data" = 0 ]; then d="$(env_get MYTEL_REMOTE_DATA_DIR)"; [ -z "$d" ] || PLAN_DATA_DIR="$d"; fi
        u="$(env_get MYTEL_REMOTE_ADMIN_USERNAME)"
        [ -z "$u" ] || PLAN_ADMIN_USER="$u"
    fi
    # What the operator gave, read by mr_deploy (lib/deploy.sh). It is sourced
    # from inside the image, a path ShellCheck cannot follow.
    # shellcheck disable=SC2034
    PLAN_IMAGE_GIVEN=$([ "$PLAN_IMAGE" != "$MYTEL_REMOTE_IMAGE" ] && echo 1 || echo 0)
    # shellcheck disable=SC2034
    PLAN_TLS_GIVEN=$given_tls PLAN_PORT_GIVEN=$given_port PLAN_DOMAIN_GIVEN=$given_domain
    # shellcheck disable=SC2034
    PLAN_IPV4_GIVEN=$given_ipv4

    # --- questions ---
    # What was not given was read from .env above on an existing installation.
    find_address
    if [ "$PLAN_YES" != 1 ]; then
        say
        say "MyTel Remote $PLAN_VERSION. A few answers; Enter takes the default."
        while :; do
            ask PLAN_DOMAIN "$PLAN_DOMAIN" "Public hostname of this installation (or leave empty for access by address only):"
            PLAN_DOMAIN="$(lower_ascii "$PLAN_DOMAIN")"
            if [ -z "$PLAN_DOMAIN" ] || valid_hostname "$PLAN_DOMAIN"; then break; fi
            say "  That is not a hostname: no https:// in front and no port behind."
        done
        if [ -n "$PLAN_DOMAIN" ]; then
            [ "$PLAN_TLS" != none ] || PLAN_TLS=builtin
            while :; do
                ask choice "$PLAN_TLS" "TLS: builtin (a certificate is obtained for the name; recommended), proxy (a reverse proxy you run), none:"
                case "$choice" in builtin | proxy | none) break ;; esac
                say "  Answer builtin, proxy or none."
            done
            PLAN_TLS="$choice"
        else
            PLAN_TLS=none
            while :; do
                ask PLAN_IPV4 "${PLAN_IPV4:-$(host_ipv4)}" "Public IPv4 address of this machine, for the desktop and mobile apps (Enter: the address found on it; none: leave it out):"
                case "$PLAN_IPV4" in none) PLAN_IPV4=''; PLAN_IPV4_NONE=1; break ;; esac
                [ -z "$PLAN_IPV4" ] || valid_ipv4 "$PLAN_IPV4" || { say "  That is not an IPv4 address, such as 203.0.113.10."; continue; }
                break
            done
        fi
        while :; do
            ask PLAN_ADMIN_USER "$PLAN_ADMIN_USER" "Administrator login name:"
            valid_username "$PLAN_ADMIN_USER" && break
            say "  Letters, digits and . _ @ - only."
        done
        while :; do
            ask choice g "Administrator password: [g]enerate one and show it once, or take it from a [f]ile:"
            case "$choice" in
                g | '' | generate) PLAN_PASSWORD_FILE=''; break ;;
                f | file)
                    ask PLAN_PASSWORD_FILE '' "Path of the file whose first line is the password:"
                    [ -r "$PLAN_PASSWORD_FILE" ] && break
                    say "  That file cannot be read."
                    ;;
            esac
        done
        while :; do
            ask PLAN_DB "$PLAN_DB" "Database: sqlite (fine on a small machine), mariadb (a private database service) or external (your own MySQL or MariaDB):"
            case "$PLAN_DB" in sqlite | mariadb | external) break ;; esac
            say "  Answer sqlite, mariadb or external."
        done
        if [ "$PLAN_TLS" != builtin ]; then
            while :; do
                ask PLAN_HTTP_PORT "$PLAN_HTTP_PORT" "Port of the web console on this host:"
                if valid_port "$PLAN_HTTP_PORT" && ! is_protocol_port "$PLAN_HTTP_PORT"; then break; fi
                say "  Not a usable port (21115-21119 belong to the protocol)."
            done
        fi
        while :; do
            ask PLAN_DATA_DIR "$PLAN_DATA_DIR" "Directory for the data:"
            case "$PLAN_DATA_DIR" in /*) break ;; esac
            say "  An absolute path, starting with /."
        done
        say
        say "This will install:"
        show_plan
        confirm "Install now?" yes || { say "Cancelled. Nothing was changed."; return 0; }
        # An address answered or accepted here is a change; on an existing
        # installation only what was asked for is written.
        # shellcheck disable=SC2034  # read by mr_deploy (lib/deploy.sh)
        address_is_a_change && PLAN_IPV4_GIVEN=1
    fi

    mr_deploy
}

# Runs unless the file is sourced (tests source it to reach its functions).
if [ "${MYTEL_INSTALL_SOURCED:-0}" != 1 ]; then
    installer_main "$@"
fi
