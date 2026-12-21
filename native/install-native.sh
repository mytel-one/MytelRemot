#!/usr/bin/env bash
# MyTel Remote — installer of the installation without a container.
#
#   install-native.sh                         asks for what is not given
#   install-native.sh --yes --domain remote.example.com --tls builtin
#
# Options:
#   --yes                     no questions; what is needed must be given here
#   --domain HOSTNAME         public name of the installation (a bare hostname)
#   --public-ipv4 ADDRESS     the public address, when there is no name (default:
#                             the address of this machine on its network)
#   --admin-username NAME     administrator login name (default: admin)
#   --admin-password-file F   first line of F is the administrator's password;
#                             without it one is generated and shown once
#   --tls none|builtin|proxy  TLS (default: none; builtin needs a name)
#   --http-port PORT          port of the web console on this host (default: 8080)
#   --version V               version to install (default: the version of this installer)
#   --bundle FILE             the bundle is already on this machine (downloaded
#                             elsewhere): install FILE, whose checksum file
#                             FILE.sha256 lies beside it, instead of downloading
#   --caddyfile FILE          with --tls builtin: this Caddyfile instead of the
#                             bundled one
#   --dry-run                 check the host and show what would be done
#   --version (alone) | --help
#
# Written for Ubuntu 22.04/24.04/26.04 and Debian 12/13 on x86-64 or arm64 with
# systemd. Nothing is installed into the system — no Docker, no PHP, no web
# server, no database: the bundle holds the software of the product image
# (the console, PHP, nginx, the ID and relay servers) and it runs from
# /opt/mytel-remote-native under a user of its own, as systemd units. The one
# exception is logrotate, which turns over the log files: a machine that lacks
# it gets it with its own package manager.
#
# Run it again, with --version, to put another version in place; the settings,
# the data and the previous version are kept (the tool mytel-remote-native
# does the same under update).
#
# The password of the administrator is never held in a variable of this
# installer: it is taken from the file that was named, or generated straight
# into the settings file and shown once from there.
#
# Exit codes: 0 ok · 1 failed · 2 usage · 3 not root · 4 unsupported system ·
# 5 disk · 6 memory · 7 port in use · 8 not this product, or a machine with
# the container installation · 10 network · 11 checksum · 12 settings.

MYTEL_REMOTE_VERSION="1.0.3"
MYTEL_REMOTE_RELEASES_URL_DEFAULT="https://github.com/mytel-one/MytelRemot/releases/download"

PRODUCT=mytel-remote-native
PREFIX=/opt/$PRODUCT
DATA_DIR=/var/lib/$PRODUCT
ETC_DIR=/etc/$PRODUCT
LOG_DIR=/var/log/$PRODUCT
RUN_USER=$PRODUCT
BIN_PATH=/usr/local/bin/$PRODUCT
UNITS=(php-fpm nginx hbbs hbbr scheduler)
# Settings the services read when they are set. One that is in the environment
# of this installer is written; without it, what an earlier run wrote stays.
OPTIONAL_SETTINGS=(MYTEL_REMOTE_TRUSTED_PROXIES MYTEL_REMOTE_UPDATE_CHECK MYTEL_REMOTE_RELEASED_AT CORTENDESK_FPM_MAX_CHILDREN CORTENDESK_DOWNLOADS_MAX_MB CORTENDESK_LOG_LEVEL CORTENDESK_NGINX_WORKER_CONNECTIONS)

say() { printf '%s\n' "$*"; }
warn() { printf 'WARNING: %s\n' "$*" >&2; }
die() { local code="$1"; shift; printf 'ERROR: %s\n' "$*" >&2; exit "$code"; }
usage_error() { printf 'ERROR: %s\n\nRun with --help for usage.\n' "$*" >&2; exit 2; }

usage() {
    if [ -f "$0" ]; then
        awk 'NR > 1 && /^#/ { sub(/^# ?/, ""); print; next } NR > 1 { exit }' "$0"
    else
        say "MyTel Remote installer $MYTEL_REMOTE_VERSION, for the installation without a container. Save it as install-native.sh and run: bash install-native.sh --help"
    fi
}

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
        die 11 "the checksum can only be checked when this installer is a file on disk, not '$script'. Save it and run: bash install-native.sh"
    fi
    actual="$(sha256sum "$script" | awk '{ print $1 }')"
    if [ "$actual" != "$expected" ]; then
        die 11 "the checksum of this installer is $actual, not $expected. The download is incomplete or the file was changed; take it again from its published location."
    fi
}

# ---- small pieces -------------------------------------------------------------
# shellcheck disable=SC2018,SC2019
lower_ascii() {
    # shellcheck disable=SC2018,SC2019
    printf '%s' "$1" | tr 'A-Z' 'a-z'
}
valid_hostname() { grep -Eq '^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$' <<<"$1"; }
# Four numbers from 0 to 255, apart; nothing else. The same function is in the
# installer with a container.
valid_ipv4() {
    local part
    grep -Eq '^([0-9]{1,3}\.){3}[0-9]{1,3}$' <<<"$1" || return 1
    for part in ${1//./ }; do
        [ "$((10#$part))" -le 255 ] || return 1
    done
    return 0
}
valid_port() { grep -Eq '^[0-9]+$' <<<"$1" && [ "$1" -ge 1 ] && [ "$1" -le 65535 ]; }
valid_username() { grep -Eq '^[A-Za-z0-9._@-]{1,64}$' <<<"$1"; }
have_terminal() { { : </dev/tty; } 2>/dev/null; }
# The address this machine has on the network its default route leaves by: what
# clients on that network reach it at. Nothing when no address is found. The
# same function is in the installer with a container and in the image's library
# (lib/common.sh): the three must stay the same.
host_ipv4() {
    local out=''
    out="$( { ip -4 route get 1 2>/dev/null || true; } | sed -n 's/.* src \([0-9][0-9.]*\).*/\1/p' | head -n 1)"
    [ -n "$out" ] || out="$( { hostname -I 2>/dev/null | tr ' ' '\n' | grep -E '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$' | head -n 1; } || true)"
    printf '%s\n' "$out"
}
arch_name() {
    case "$(uname -m)" in
        x86_64 | amd64) echo amd64 ;;
        aarch64 | arm64) echo arm64 ;;
        *) return 1 ;;
    esac
}

protocol_ports=' 21115 21116 21117 21118 21119 '
is_protocol_port() { case "$protocol_ports" in *" $1 "*) return 0 ;; esac; return 1; }

# password_problem: the password is on standard input (its first line). Prints
# why the policy of the product refuses it (app-tool.php in the image applies
# the same), or nothing when it can be used. The password itself is not kept.
password_problem() {
    local pw
    IFS= read -r pw
    if [ "${#pw}" -lt 12 ]; then
        say 'it is shorter than 12 characters'
    elif ! grep -q '[A-Z]' <<<"$pw" || ! grep -q '[a-z]' <<<"$pw"; then
        say 'it needs upper-case and lower-case letters'
    elif ! grep -q '[0-9]' <<<"$pw"; then
        say 'it needs a number'
    elif LC_ALL=C grep -q "[^ -~]" <<<"$pw" || grep -q "[[:space:]\"'\`\\\\]" <<<"$pw"; then
        # No backslash either: the settings file is read by systemd, where it
        # would begin an escape sequence.
        say 'it may only contain printable characters without accents, and no whitespace, quotes or backslash'
    fi
}

# Ten lower-case letters, three upper-case ones and three digits: it always
# satisfies the policy.
# shellcheck disable=SC2018,SC2019
new_password() {
    # shellcheck disable=SC2018,SC2019
    { tr -dc 'a-z' </dev/urandom | head -c 10; tr -dc 'A-Z' </dev/urandom | head -c 3; tr -dc '0-9' </dev/urandom | head -c 3; } 2>/dev/null | tr -d '\n'
    echo
}

# A setting that may hold only one word: the settings file is read by systemd,
# which reads a backslash as the start of an escape and a quote as a quote.
setting_problem() {
    if LC_ALL=C grep -q '[^ -~]' <<<"$1" || grep -q "[[:space:]\"'\`\\\\#]" <<<"$1"; then
        say 'it may only contain printable characters without accents, and no whitespace, quote, backslash or #'
    fi
}

ask() {
    local reply
    printf '%s [%s] ' "$3" "$2" >/dev/tty
    IFS= read -r reply </dev/tty || reply=''
    printf -v "$1" '%s' "${reply:-$2}"
}

confirm() {
    local reply
    printf '%s [%s] ' "$1" "$([ "$2" = yes ] && printf 'Y/n' || printf 'y/N')" >/dev/tty
    IFS= read -r reply </dev/tty || reply=''
    reply="${reply:-$2}"
    case "$reply" in
        [Yy] | [Yy][Ee][Ss]) return 0 ;;
        *) return 1 ;;
    esac
}

fetch() {
    if command -v curl >/dev/null 2>&1; then
        curl -fsSL --retry 3 --connect-timeout 20 -o "$2" "$1"
    elif command -v wget >/dev/null 2>&1; then
        wget -q --timeout=60 -O "$2" "$1"
    else
        return 10
    fi
}

# env_get NAME: one setting of the settings file, or nothing.
env_get() {
    local line
    line="$(sed -n "s/^$1=//p" "$ETC_DIR/env" 2>/dev/null | head -n 1)"
    line="${line%\"}"
    printf '%s' "${line#\"}"
}

# http_code PATH: the status code of a plain GET to the console on loopback,
# or 000 when nothing answers (bash's own /dev/tcp).
http_code() {
    local line code
    { exec 3<>"/dev/tcp/127.0.0.1/$PLAN_HTTP_PORT"; } 2>/dev/null || { echo 000; return 0; }
    printf 'GET %s HTTP/1.0\r\nHost: localhost\r\n\r\n' "$1" >&3
    IFS= read -r -t 5 line <&3 || line=''
    exec 3>&- 3<&-
    # The first line of the answer: HTTP/1.0 200 OK
    read -r _ code _ <<<"$line"
    echo "${code:-000}"
}

console_url() {
    local scheme=http host="$PLAN_DOMAIN" port="$PLAN_HTTP_PORT"
    case "$PLAN_TLS" in '' | none) ;; *) scheme=https ;; esac
    [ -n "$host" ] || host="$PLAN_IPV4"
    if [ -z "$host" ]; then
        host="$(hostname -I 2>/dev/null | awk '{print $1}')"
        host="${host:-<the address of this server>}"
    fi
    case "$scheme:$port" in
        http:80 | https:*) printf '%s://%s\n' "$scheme" "$host" ;;
        *) printf '%s://%s:%s\n' "$scheme" "$host" "$port" ;;
    esac
}

# ---- checks -------------------------------------------------------------------
# These run first, so nothing is changed on a machine that cannot run the product.
early_checks() {
    local t mb
    [ "$(id -u)" -eq 0 ] || die 3 "run this as root (sudo)."
    arch_name >/dev/null || die 4 "this machine has a $(uname -m) processor; the bundle exists for x86-64 (amd64) and arm64."
    if [ ! -d /run/systemd/system ] || ! command -v systemctl >/dev/null 2>&1; then
        die 4 "this machine is not run by systemd (a container without it, or another init). The services of MyTel Remote are systemd units."
    fi
    for t in tar sha256sum awk sed getent; do
        command -v "$t" >/dev/null 2>&1 || die 4 "$t is needed and is not installed."
    done
    if [ -z "$PLAN_BUNDLE" ] && ! command -v curl >/dev/null 2>&1 && ! command -v wget >/dev/null 2>&1; then
        die 4 "neither curl nor wget is installed. Install one of them, or download the bundle and its .sha256 on another machine and run this installer with --bundle."
    fi
    mb="$(df -Pk /opt 2>/dev/null | awk 'NR == 2 { print int($4 / 1024) }' || true)"
    if [ -n "$mb" ] && [ "$mb" -lt 2048 ]; then
        die 5 "only ${mb} MB are free under /opt; at least 2048 MB (2 GB) are needed for the program files of two versions."
    fi
    mb="$(df -Pk /var/lib 2>/dev/null | awk 'NR == 2 { print int($4 / 1024) }' || true)"
    if [ -n "$mb" ] && [ "$mb" -lt 3072 ]; then
        die 5 "only ${mb} MB are free under /var/lib; at least 3072 MB (3 GB) are needed for the data."
    fi
    mb="$(awk '/^MemTotal:/ { print int($2 / 1024) }' /proc/meminfo 2>/dev/null || true)"
    if [ "${mb:-0}" -lt 1024 ]; then
        die 6 "this machine has ${mb:-?} MB of memory; at least 1024 MB are needed."
    fi
}

# Says on which system this runs, when it is not one this installer was
# written for: nothing is stopped, but nothing has been verified there.
system_note() {
    local id version
    [ -r /etc/os-release ] || return 0
    id="$(sed -n 's/^ID=//p' /etc/os-release | head -n 1 | tr -d '"')"
    version="$(sed -n 's/^VERSION_ID=//p' /etc/os-release | head -n 1 | tr -d '"')"
    case "$id:$version" in
        ubuntu:22.04 | ubuntu:24.04 | ubuntu:26.04 | debian:12 | debian:13) ;;
        *) warn "this installer is written and tested for Ubuntu 22.04, 24.04 and 26.04 and Debian 12 and 13. On ${id:-?} ${version:-?} it is not stopped, but nothing has been verified there." ;;
    esac
}

# The ports of the product that another program listens on, one per line
# ("tcp 8080"). Nothing when ss is not installed.
ports_in_use() {
    command -v ss >/dev/null 2>&1 || return 0
    local tcp=" $PLAN_HTTP_PORT$protocol_ports" udp=' 21116 ' address port out=''
    if [ "$PLAN_TLS" = builtin ]; then tcp=" 80 443$tcp"; fi
    while read -r address; do
        port="${address##*:}"
        case "$tcp" in *" $port "*) out="$out
tcp $port" ;; esac
    done < <(ss -ltnH 2>/dev/null | awk '{ print $4 }')
    while read -r address; do
        port="${address##*:}"
        case "$udp" in *" $port "*) out="$out
udp $port" ;; esac
    done < <(ss -lunH 2>/dev/null | awk '{ print $4 }')
    printf '%s\n' "$out" | sed '/^$/d'
}

# ---- the bundle ---------------------------------------------------------------
# obtain_bundle DIR: the bundle and its checksum, downloaded for this machine
# or taken from --bundle; the bundle matches the checksum or nothing is installed.
obtain_bundle() {
    local dir="$1" name="mytel-remote-native-$PLAN_VERSION-$ARCH.tar.gz" expected actual
    if [ -n "$PLAN_BUNDLE" ]; then
        [ -f "$PLAN_BUNDLE" ] || usage_error "--bundle: there is no file $PLAN_BUNDLE"
        [ -f "$PLAN_BUNDLE.sha256" ] || usage_error "--bundle: the checksum file $PLAN_BUNDLE.sha256 is missing beside the bundle; download both."
        cp -- "$PLAN_BUNDLE" "$dir/$name" || die 8 "the bundle could not be copied from $PLAN_BUNDLE."
        cp -- "$PLAN_BUNDLE.sha256" "$dir/$name.sha256" || die 8 "the checksum file could not be copied."
    else
        say "Downloading the bundle of version $PLAN_VERSION ($ARCH)."
        fetch "$PLAN_BASE/$name" "$dir/$name" \
            || die 10 "could not download the bundle from $PLAN_BASE/$name. Check that version $PLAN_VERSION exists and that GitHub is reachable, or download the bundle and its .sha256 on another machine and run this installer with --bundle."
        fetch "$PLAN_BASE/$name.sha256" "$dir/$name.sha256" \
            || die 10 "could not download the checksum of the bundle from $PLAN_BASE/$name.sha256."
    fi
    expected="$(awk 'NR == 1 { print $1 }' "$dir/$name.sha256")"
    actual="$(sha256sum "$dir/$name" | awk '{ print $1 }')"
    [ -n "$expected" ] && [ "$expected" = "$actual" ] \
        || die 11 "the bundle does not match its published checksum ($actual, expected ${expected:-nothing}). Nothing was installed; take both files again."
}

# unpack_bundle FILE STAGE: unpacked without the owners of the archive (root
# everywhere; the service user gets the two writable trees below), and only
# kept when it is a bundle of this product for this machine.
unpack_bundle() {
    local f
    tar -xzf "$1" -C "$2" --no-same-owner || die 8 "the bundle could not be unpacked."
    for f in VERSION image.env bin/entrypoint.sh bin/hbbs bin/hbbr bin/service-run app/artisan cli/mytel-remote \
             lib/app-tool.php runtime/bin/busybox runtime/usr/local/bin/php runtime/usr/local/sbin/php-fpm \
             runtime/usr/sbin/nginx systemd/"$PRODUCT.target" systemd/"$PRODUCT-setup.service"; do
        [ -e "$2/$f" ] || die 8 "this is not a bundle of MyTel Remote for the installation without a container: $f is missing in it."
    done
    [ "$(sed -n 's/^MYTEL_REMOTE_ARCH=//p' "$2/VERSION" | head -n 1)" = "$ARCH" ] \
        || die 8 "this bundle is for another processor architecture. Take the one for $ARCH."
}

# ---- the machine --------------------------------------------------------------
system_setup() {
    local shell=/usr/sbin/nologin
    [ -e "$shell" ] || { shell=/sbin/nologin; [ -e "$shell" ] || shell=/bin/false; }
    getent group "$RUN_USER" >/dev/null || groupadd --system "$RUN_USER"
    if ! getent passwd "$RUN_USER" >/dev/null; then
        useradd --system --gid "$RUN_USER" --home-dir "$DATA_DIR" --no-create-home --shell "$shell" --comment "MyTel Remote" "$RUN_USER" \
            || die 1 "the service user $RUN_USER could not be made."
    fi
    install -d -m 0755 -o root -g root "$PREFIX" "$PREFIX/releases"
    install -d -m 0750 -o "$RUN_USER" -g "$RUN_USER" "$DATA_DIR" "$LOG_DIR"
    install -d -m 0700 -o root -g root "$ETC_DIR"
    if [ "$PLAN_TLS" = builtin ]; then
        install -d -m 0700 -o "$RUN_USER" -g "$RUN_USER" "$DATA_DIR/caddy" "$DATA_DIR/caddy/config"
    fi
    ensure_logrotate
}

# ensure_logrotate: the log files are turned over by logrotate, which a
# minimal Debian does not have. It is the one package this installer adds to a
# machine, with the machine's own package manager. When that is not possible
# the installation goes on, and says so where the units are put in place.
ensure_logrotate() {
    local options
    command -v logrotate >/dev/null 2>&1 && [ -d /etc/logrotate.d ] && return 0
    command -v apt-get >/dev/null 2>&1 || return 0
    say "Adding logrotate, which turns over the log files."
    options=(-q -y --no-install-recommends -o Acquire::Retries=1 -o Acquire::http::Timeout=20 -o Acquire::https::Timeout=20)
    DEBIAN_FRONTEND=noninteractive apt-get "${options[@]}" install logrotate >/dev/null 2>&1 && return 0
    # The lists of the machine may be older than the archive: read them once more.
    DEBIAN_FRONTEND=noninteractive apt-get "${options[@]}" update >/dev/null 2>&1
    DEBIAN_FRONTEND=noninteractive apt-get "${options[@]}" install logrotate >/dev/null 2>&1 \
        || warn "logrotate could not be added to this machine, so the log files in $LOG_DIR grow until something else removes them. (Install it with the package manager and run this installer again.)"
}

# write_env_file: the settings file, written whole. What this installer
# manages is written from the plan; a setting it does not manage is kept as it
# was. The file is root's alone: it holds the password of the administrator.
write_env_file() {
    local tmp v line name problem hsts
    tmp="$(mktemp "$ETC_DIR/.env.XXXXXX")"
    chmod 600 "$tmp"
    {
        say "# MyTel Remote, installation without a container: the settings."
        say "# Read by the services at every start. Change a value, then run: $PRODUCT restart"
        say "MYTEL_REMOTE_DOMAIN=$PLAN_DOMAIN"
        say "MYTEL_REMOTE_PUBLIC_IPV4=$PLAN_IPV4"
        say "MYTEL_REMOTE_TLS=$PLAN_TLS"
        say "MYTEL_REMOTE_HTTP_PORT=$PLAN_HTTP_PORT"
        say "MYTEL_REMOTE_DB=sqlite"
        say "MYTEL_REMOTE_ADMIN_USERNAME=$PLAN_ADMIN_USER"
        say "MYTEL_REMOTE_VERSION=$PLAN_VERSION"
        if [ "$UPGRADE" = 0 ]; then
            # A new installation: the password goes from the file that was
            # named, or from the generator, straight into this file.
            if [ -n "$PLAN_PASSWORD_FILE" ]; then
                printf 'MYTEL_REMOTE_ADMIN_PASSWORD=%s\n' "$(head -n 1 "$PLAN_PASSWORD_FILE" | tr -d '\r')"
            else
                printf 'MYTEL_REMOTE_ADMIN_PASSWORD=%s\n' "$(new_password)"
            fi
        fi
        for v in "${OPTIONAL_SETTINGS[@]}"; do
            if [ -n "${!v:-}" ]; then
                problem="$(setting_problem "${!v}")"
                [ -z "$problem" ] || usage_error "$v cannot be used: $problem"
                printf '%s=%s\n' "$v" "${!v}"
            elif [ -n "$(env_get "$v")" ]; then
                printf '%s=%s\n' "$v" "$(env_get "$v")"
            fi
        done
        # HSTS is off until the installation is known to work over HTTPS.
        hsts="${MYTEL_REMOTE_HSTS:-$(env_get MYTEL_REMOTE_HSTS)}"
        [ -z "$hsts" ] || { problem="$(setting_problem "$hsts")"; [ -z "$problem" ] || usage_error "MYTEL_REMOTE_HSTS cannot be used: $problem"; }
        say "MYTEL_REMOTE_HSTS=${hsts:-off}"
        # What was there and is not managed here (the password on an update,
        # a setting put in by hand).
        if [ -f "$ETC_DIR/env" ]; then
            while IFS= read -r line; do
                case "$line" in '' | '#'*) continue ;; esac
                name="${line%%=*}"
                [ "$name" != "$line" ] || continue
                case " MYTEL_REMOTE_DOMAIN MYTEL_REMOTE_PUBLIC_IPV4 MYTEL_REMOTE_TLS MYTEL_REMOTE_HTTP_PORT MYTEL_REMOTE_DB MYTEL_REMOTE_ADMIN_USERNAME MYTEL_REMOTE_VERSION MYTEL_REMOTE_HSTS ${OPTIONAL_SETTINGS[*]} $([ "$UPGRADE" = 1 ] || echo MYTEL_REMOTE_ADMIN_PASSWORD) " in
                    *" $name "*) continue ;;
                esac
                printf '%s\n' "$line"
            done < <(sed -e 's/\r$//' "$ETC_DIR/env")
        fi
    } > "$tmp"
    mv -f "$tmp" "$ETC_DIR/env"
    chmod 600 "$ETC_DIR/env"
}

# place_release BUNDLE: unpacked below releases/, ready to be linked.
place_release() {
    local stage version revision id
    stage="$(mktemp -d "$PREFIX/releases/.incoming.XXXXXX")"
    unpack_bundle "$1" "$stage"
    version="$(sed -n 's/^MYTEL_REMOTE_VERSION=//p' "$stage/VERSION" | head -n 1)"
    [ -n "$version" ] || die 8 "the bundle does not say which version it is."
    PLAN_VERSION="$version"
    revision="$(sed -n 's/^MYTEL_REMOTE_REVISION=//p' "$stage/VERSION" | head -n 1)"
    id="$version-$(printf '%s' "${revision:-unknown}" | cut -c1-7)"
    if [ -e "$PREFIX/releases/$id" ]; then
        # The same build again: what runs from it is stopped, then it is replaced.
        systemctl stop "$PRODUCT.target" >/dev/null 2>&1 || true
        rm -rf -- "$PREFIX/releases/$id"
    fi
    chown -R root:root "$stage"
    chown -R "$RUN_USER:$RUN_USER" "$stage/app/storage" "$stage/app/bootstrap/cache"
    chmod 755 "$stage"
    mv -T "$stage" "$PREFIX/releases/$id"
    RELEASE="$PREFIX/releases/$id"
}

install_units() {
    local u enabled=("$PRODUCT.target")
    for u in "$RELEASE"/systemd/*.service "$RELEASE"/systemd/*.target; do
        install -m 0644 "$u" /etc/systemd/system/ || die 1 "$u could not be installed."
    done
    if [ -d /etc/logrotate.d ] && command -v logrotate >/dev/null 2>&1; then
        install -m 0644 "$RELEASE/logrotate/$PRODUCT" "/etc/logrotate.d/$PRODUCT"
    else
        warn "logrotate is not on this machine, so the log files in $LOG_DIR grow until something else removes them. (Install logrotate and run this installer again.)"
    fi
    printf 'MYTEL_CADDYFILE=%s\n' "$CADDYFILE" > "$ETC_DIR/caddy.env"
    chmod 644 "$ETC_DIR/caddy.env"
    ln -sfn "$PREFIX/current/cli/mytel-remote" "$BIN_PATH"
    systemctl daemon-reload || die 1 "systemd could not be told about the services (systemctl daemon-reload)."
    for u in "${UNITS[@]}"; do enabled+=("$PRODUCT-$u.service"); done
    [ "$PLAN_TLS" != builtin ] || enabled+=("$PRODUCT-caddy.service")
    systemctl enable "${enabled[@]}" >/dev/null 2>&1 \
        || die 1 "the services could not be enabled to start with the machine (systemctl enable ${enabled[*]})."
    if [ "$PLAN_TLS" != builtin ]; then
        systemctl disable "$PRODUCT-caddy.service" >/dev/null 2>&1 || true
    fi
}

# switch_current: the link "current" points at the new release; the one it
# pointed at is recorded for the tool's rollback.
switch_current() {
    local old
    old="$(readlink -f "$PREFIX/current" 2>/dev/null || true)"
    if [ -n "$old" ] && [ "$old" != "$RELEASE" ] && [ -d "$old" ]; then
        printf '%s\n' "$old" > "$PREFIX/previous"
    fi
    ln -sfn "$RELEASE" "$PREFIX/.current.new"
    mv -Tf "$PREFIX/.current.new" "$PREFIX/current"
}

# The two newest releases besides the current and the previous one are kept.
prune_releases() {
    local name keep
    keep=" $(basename "$(readlink -f "$PREFIX/current")" 2>/dev/null) $(basename "$(cat "$PREFIX/previous" 2>/dev/null)" 2>/dev/null) "
    while read -r name; do
        case "$keep" in *" $name "*) continue ;; esac
        rm -rf -- "$PREFIX/releases/$name"
        say "Removed an old release: $name"
    done < <(find "$PREFIX/releases" -mindepth 1 -maxdepth 1 -type d -printf '%T@ %f\n' 2>/dev/null | sort -rn | awk 'NR > 2 { print $2 }')
}

show_setup_log() {
    say "The last lines of $LOG_DIR/setup.log:" >&2
    tail -n 20 "$LOG_DIR/setup.log" >&2 2>/dev/null || true
}

run_setup() {
    systemctl restart "$PRODUCT-setup.service" || { show_setup_log; die 1 "the preparation of the installation failed (see above). Nothing was started."; }
}

wait_healthy() {
    local deadline=$((SECONDS + 180)) code
    while :; do
        code="$(http_code /health/ready)"
        [ "$code" = 200 ] && return 0
        [ "$SECONDS" -lt "$deadline" ] || return 1
        sleep 2
    done
}

show_plan() {
    local note='generated, shown once'
    [ -z "$PLAN_PASSWORD_FILE" ] || note="the first line of $PLAN_PASSWORD_FILE"
    say "   version:       $PLAN_VERSION"
    say "   way:           systemd units, no container, in $PREFIX"
    say "   TLS:           $PLAN_TLS${PLAN_DOMAIN:+ (name: $PLAN_DOMAIN)}"
    say "   web port:      $PLAN_HTTP_PORT"
    say "   data:          $DATA_DIR"
    say "   administrator: $PLAN_ADMIN_USER, password $note"
}

# ---- main -----------------------------------------------------------------------
installer_main() {
    local given_domain=0 given_ipv4=0 given_tls=0 given_port=0 given_admin=0 given_password=0
    local f choice old_version='' busy address waited stable
    verify_own_checksum "$0"

    PLAN_YES=0 PLAN_DRY_RUN=0 UPGRADE=0
    PLAN_VERSION="$MYTEL_REMOTE_VERSION" PLAN_BUNDLE='' CADDYFILE="/opt/mytel-remote-native/current/caddy/Caddyfile"
    PLAN_DOMAIN='' PLAN_IPV4='' PLAN_ADMIN_USER=admin PLAN_PASSWORD_FILE='' PLAN_TLS=none PLAN_HTTP_PORT=8080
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
                given_admin=1
                shift
                ;;
            --admin-password-file)
                [ $# -ge 2 ] || usage_error "--admin-password-file needs a file"
                PLAN_PASSWORD_FILE="$2"
                given_password=1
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
            --version)
                if [ $# -ge 2 ] && [ "${2#-}" = "$2" ]; then
                    PLAN_VERSION="$2"
                    shift
                else
                    say "MyTel Remote installer $MYTEL_REMOTE_VERSION (installation without a container)"
                    return 0
                fi
                ;;
            --bundle)
                [ $# -ge 2 ] || usage_error "--bundle needs a file"
                PLAN_BUNDLE="$2"
                shift
                ;;
            --caddyfile)
                [ $# -ge 2 ] || usage_error "--caddyfile needs a file"
                [ -r "$2" ] || usage_error "cannot read the Caddyfile $2"
                [ "${2#/}" != "$2" ] || usage_error "--caddyfile needs the full path of the file, starting with /"
                CADDYFILE="$2"
                shift
                ;;
            -h | --help) usage; return 0 ;;
            *) usage_error "unknown option '$1'" ;;
        esac
        shift
    done
    set -euo pipefail
    umask 022

    [ -z "$PLAN_DOMAIN" ] || valid_hostname "$PLAN_DOMAIN" || usage_error "'$PLAN_DOMAIN' is not a hostname (no scheme, path or port): --domain remote.example.com"
    [ -z "$PLAN_IPV4" ] || valid_ipv4 "$PLAN_IPV4" || usage_error "'$PLAN_IPV4' is not an IPv4 address: --public-ipv4 203.0.113.10"
    case "$PLAN_TLS" in none | builtin | proxy) ;; *) usage_error "--tls must be none, builtin or proxy" ;; esac
    valid_port "$PLAN_HTTP_PORT" || usage_error "--http-port must be a port (1-65535)"
    is_protocol_port "$PLAN_HTTP_PORT" && usage_error "--http-port must not be one of the ports of the protocol (21115-21119)"
    valid_username "$PLAN_ADMIN_USER" || usage_error "'$PLAN_ADMIN_USER' is not a usable login name (letters, digits, . _ @ -)"
    if [ -n "$PLAN_PASSWORD_FILE" ]; then
        [ -r "$PLAN_PASSWORD_FILE" ] || usage_error "cannot read the password file $PLAN_PASSWORD_FILE"
    fi
    [ "$PLAN_TLS" != builtin ] || [ -n "$PLAN_DOMAIN" ] || usage_error "--tls builtin needs --domain: a certificate cannot be issued for a bare address"
    [ -z "$PLAN_BUNDLE" ] || [ -f "$PLAN_BUNDLE" ] || usage_error "--bundle: there is no file $PLAN_BUNDLE"
    [ "$PLAN_YES" = 1 ] || have_terminal || usage_error "there is no terminal to ask on: give every answer as an option and add --yes"
    early_checks
    ARCH="$(arch_name)"
    # MYTEL_REMOTE_RELEASES_URL is read as the bootstrap reads it: the folder
    # that holds the folders of the versions, or the folder of this version.
    PLAN_BASE="${MYTEL_REMOTE_RELEASES_URL:-$MYTEL_REMOTE_RELEASES_URL_DEFAULT}"
    PLAN_BASE="${PLAN_BASE%/}"
    case "$PLAN_BASE" in */v"$PLAN_VERSION") ;; *) PLAN_BASE="$PLAN_BASE/v$PLAN_VERSION" ;; esac

    # --- what is already on this machine ---
    if [ -e /opt/mytel-remote/.env ]; then
        die 8 "this machine already has MyTel Remote installed with a container (its settings are in /opt/mytel-remote). The two ways of installing cannot share a machine: remove that one first (mytel-remote uninstall), or install on another machine."
    fi
    if [ -e "$BIN_PATH" ] || [ -L "$BIN_PATH" ]; then
        # The link this installer makes points into its own directory; the
        # link of an earlier installation is taken over below.
        mine=no
        if [ -L "$BIN_PATH" ]; then
            case "$(readlink -f "$BIN_PATH")" in
                "$PREFIX"/*/cli/mytel-remote) mine=yes ;;
            esac
        fi
        [ "$mine" = yes ] || die 8 "there is another file at $BIN_PATH. It was not made by this installer and is not replaced; move it away and run this again."
    fi
    if [ -L "$PREFIX/current" ] && [ -f "$ETC_DIR/env" ]; then
        UPGRADE=1
        old_version="$(env_get MYTEL_REMOTE_VERSION)"
        # What was not given comes from the settings of the installation.
        [ "$given_domain" = 1 ] || PLAN_DOMAIN="$(env_get MYTEL_REMOTE_DOMAIN)"
        [ "$given_ipv4" = 1 ] || PLAN_IPV4="$(env_get MYTEL_REMOTE_PUBLIC_IPV4)"
        [ "$given_tls" = 1 ] || { PLAN_TLS="$(env_get MYTEL_REMOTE_TLS)"; [ -n "$PLAN_TLS" ] || PLAN_TLS=none; }
        [ "$given_port" = 1 ] || { PLAN_HTTP_PORT="$(env_get MYTEL_REMOTE_HTTP_PORT)"; [ -n "$PLAN_HTTP_PORT" ] || PLAN_HTTP_PORT=8080; }
        [ "$given_admin" = 1 ] || { f="$(env_get MYTEL_REMOTE_ADMIN_USERNAME)"; [ -z "$f" ] || PLAN_ADMIN_USER="$f"; }
    fi
    if [ "$given_password" = 1 ] && [ "$UPGRADE" = 1 ]; then
        warn "--admin-password-file changes nothing on an existing installation. A new password for the administrator: $PRODUCT reset-password"
        PLAN_PASSWORD_FILE=''
    fi

    # Without a name, the desktop and mobile apps are told the servers are at
    # the address of this machine on its network, unless another one is given
    # (DEF-092: an installation without either told them "localhost"). On an
    # existing installation only what was asked for is changed.
    if [ "$UPGRADE" = 0 ] || [ "$PLAN_YES" != 1 ]; then
        if [ -z "$PLAN_DOMAIN" ] && [ "$PLAN_TLS" != builtin ] && [ -z "$PLAN_IPV4" ]; then
            PLAN_IPV4="$(host_ipv4)"
        fi
    fi

    # --- questions ---
    if [ "$PLAN_YES" != 1 ]; then
        say
        say "MyTel Remote $PLAN_VERSION, installation without a container. A few answers; Enter takes the default."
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
                case "$PLAN_IPV4" in none) PLAN_IPV4='' ; break ;; esac
                [ -z "$PLAN_IPV4" ] || valid_ipv4 "$PLAN_IPV4" || { say "  That is not an IPv4 address, such as 203.0.113.10."; continue; }
                break
            done
        fi
        while :; do
            ask PLAN_ADMIN_USER "$PLAN_ADMIN_USER" "Administrator login name:"
            valid_username "$PLAN_ADMIN_USER" && break
            say "  Letters, digits and . _ @ - only."
        done
        if [ "$UPGRADE" = 0 ]; then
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
        fi
        while :; do
            ask PLAN_HTTP_PORT "$PLAN_HTTP_PORT" "Port of the web console on this host (the port a reverse proxy sends to):"
            if valid_port "$PLAN_HTTP_PORT" && ! is_protocol_port "$PLAN_HTTP_PORT"; then break; fi
            say "  Not a usable port (21115-21119 belong to the protocol)."
        done
        say
        say "This will install:"
        show_plan
        confirm "Install now?" yes || { say "Cancelled. Nothing was changed."; return 0; }
    fi

    # --- the password that was named is checked before anything is changed ---
    if [ "$UPGRADE" = 0 ] && [ -n "$PLAN_PASSWORD_FILE" ]; then
        f="$(head -n 1 "$PLAN_PASSWORD_FILE" | tr -d '\r' | password_problem)"
        [ -z "$f" ] || usage_error "the password in $PLAN_PASSWORD_FILE cannot be used: $f"
    fi
    system_note

    if [ "$PLAN_DRY_RUN" = 1 ]; then
        say
        if [ "$UPGRADE" = 1 ]; then
            say "Dry run: MyTel Remote $old_version would be replaced in $PREFIX by:"
        else
            say "Dry run for MyTel Remote in $PREFIX:"
        fi
        show_plan
        busy="$(ports_in_use)"
        if [ -n "$busy" ]; then
            say
            say "In use by another program, so the installation could not start:"
            say "$busy" | sed 's/^/   /'
        fi
        say
        say "Nothing was changed. The bundle was not downloaded, so its checksum was not checked."
        return 0
    fi

    # --- a new installation: these ports must be free ---
    if [ "$UPGRADE" = 0 ]; then
        busy="$(ports_in_use)"
        [ -z "$busy" ] || die 7 "another program already listens on these ports of this machine:
$busy
Stop that program, or choose another port for the console with --http-port."
    fi

    system_setup
    f="$(mktemp -d "${TMPDIR:-/tmp}/mytel-remote-native-install.XXXXXX")"
    STAGE_DIR="$f"
    chmod 700 "$STAGE_DIR"
    obtain_bundle "$STAGE_DIR"
    place_release "$STAGE_DIR/mytel-remote-native-$PLAN_VERSION-$ARCH.tar.gz"
    if [ "$UPGRADE" = 0 ]; then
        say "MyTel Remote $PLAN_VERSION, installation without a container."
    else
        say "Putting MyTel Remote $PLAN_VERSION in place of $old_version; the settings and the data are kept."
    fi
    write_env_file
    install_units
    switch_current
    # The preparation runs before anything is started, and reports itself.
    run_setup
    systemctl start "$PRODUCT.target" || die 1 "the services could not be started. Run: systemctl status '$PRODUCT-*'"
    if [ "$PLAN_TLS" = builtin ]; then
        # The web server in front is started again and again when it fails, so
        # for a moment it counts as running while the console, which answers
        # meanwhile on loopback, says nothing about it. It must keep running.
        waited=0
        stable=0
        while [ "$stable" -lt 3 ]; do
            waited=$((waited + 1))
            if [ "$waited" -gt 45 ]; then
                journalctl -u "$PRODUCT-caddy.service" -n 15 --no-pager >&2 || true
                die 1 "the web server in front (Caddy) did not keep running (see above). The console runs; look with: $PRODUCT logs caddy"
            fi
            if [ "$(systemctl show "$PRODUCT-caddy.service" -p ActiveState --value)" = active ]; then
                stable=$((stable + 1))
            else
                stable=0
            fi
            sleep 1
        done
    fi
    if ! wait_healthy; then
        show_setup_log
        say "The last lines of the web server's log:" >&2
        tail -n 20 "$LOG_DIR/nginx.log" >&2 2>/dev/null || true
        die 1 "the console did not become ready within 180 seconds (see above). Run: $PRODUCT doctor"
    fi
    rm -rf "$STAGE_DIR"
    STAGE_DIR=''
    prune_releases

    # --- what was installed ---
    address="$PLAN_DOMAIN"
    [ -n "$address" ] || address="$PLAN_IPV4"
    [ -n "$address" ] || address="$(hostname -I 2>/dev/null | awk '{print $1}')"
    address="${address:-<the address of this server>}"
    say
    if [ "$UPGRADE" = 0 ]; then
        say "MyTel Remote $PLAN_VERSION is running, without a container."
        say
        say "   Console:       $(console_url)"
        say "   ID server and relay for the clients: $address"
        say "   Administrator: $PLAN_ADMIN_USER"
        if [ -n "$PLAN_PASSWORD_FILE" ]; then
            say "   Password:      the first line of $PLAN_PASSWORD_FILE"
        else
            # Shown once, read back from the settings file where it was written.
            say "   Password:      $(env_get MYTEL_REMOTE_ADMIN_PASSWORD)"
            say "                  (shown once; kept only in $ETC_DIR/env)"
        fi
        say
        say "   Command line tool: $PRODUCT status | doctor | logs | backup | update | help"
        say "   Documentation and support: https://mytel.one"
    else
        say "MyTel Remote $PLAN_VERSION is running in place of $old_version: $(console_url)"
        say "The previous version is kept; $PRODUCT rollback goes back to it."
    fi
    say
    if [ "$PLAN_TLS" = builtin ]; then
        say "Ports 80 and 443 must reach this server from the Internet: the certificate of $PLAN_DOMAIN is issued over them."
        say "Open them in its firewall, together with TCP 21115-21119 and UDP 21116 (the ID server and the relay)."
    else
        say "Open these ports in the firewall of this server: TCP $PLAN_HTTP_PORT (the console), TCP 21115-21119 and UDP 21116 (the ID server and the relay)."
    fi
    say "The firewall of this machine was not changed."
}

STAGE_DIR=''
cleanup() { [ -z "${STAGE_DIR:-}" ] || rm -rf "$STAGE_DIR"; }

# Runs unless the file is sourced (tests source it to reach its functions).
if [ "${MYTEL_INSTALL_SOURCED:-0}" != 1 ]; then
    trap cleanup EXIT
    installer_main "$@"
fi
