#!/bin/sh
# MyTel Remote container entry point.
#
# One script, two phases:
#
#   root      The container normally starts as root. This phase does one thing
#             only — make the data volume and a runtime directory writable by
#             the unprivileged user — and then re-executes the script as that
#             user. Nothing else ever runs as root.
#   www-data  Everything else: map the customer's MYTEL_REMOTE_* settings onto
#             the application's internal names, make sure the per-installation
#             secrets exist, migrate, render the service configuration and
#             start supervisord (nginx, php-fpm, the scheduler and, unless
#             external servers are configured, hbbs and hbbr).
#
# A container started with `--user 82:82` skips the root phase and needs a data
# volume that user can write. Any argument is run as a command instead of the
# services, with the settings already mapped (the management CLI uses this).
#
# An installation without a container (systemd; see native/) runs the same
# second phase from its setup unit, as its own service user, with
# MYTEL_NATIVE=1 and the paths of that installation in MYTEL_APP_DIR,
# MYTEL_DATA_DIR, MYTEL_PHP_ETC, MYTEL_NGINX_ETC, MYTEL_TEMPLATE_DIR and
# MYTEL_RUN_USER. It ends where the container starts supervisord: what was
# mapped is written to $RUNTIME_DIR/service.env for the units of the services.
#
# Derived from the CortenDesk container entry point
# (github.com/marcpope/cortendesk, AGPL-3.0, Marc Pope and contributors).
set -eu

TAG="[mytel-remote]"
NATIVE="${MYTEL_NATIVE:-}"
RUN_USER="${MYTEL_RUN_USER:-www-data}"
RUNTIME_DIR=/run/mytel-remote
DATA_DIR="${MYTEL_DATA_DIR:-/data}"
APP_DIR="${MYTEL_APP_DIR:-/app}"
PHP_ETC="${MYTEL_PHP_ETC:-/usr/local/etc}"
NGINX_ETC="${MYTEL_NGINX_ETC:-/etc/nginx}"
TEMPLATE_DIR="${MYTEL_TEMPLATE_DIR:-/etc/mytel-remote}"
HTTP_PORT=8080
# Proxies whose forwarded headers are honoured: loopback and the private
# ranges (container networks and a proxy on the same host).
DEFAULT_TRUSTED_PROXIES="127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16"

say() { echo "$TAG $*"; }
warn() { echo "$TAG WARNING: $*" >&2; }
die() { echo "$TAG ERROR: $*" >&2; exit 1; }
is_uint() { case "$1" in ''|*[!0-9]*) return 1 ;; *) return 0 ;; esac; }
# Lower-case of a value, ASCII letters only. The values compared after it are
# ASCII keywords (on, off, sqlite, builtin, proxy) and names are ASCII: a letter
# outside A-Z stays as it is and keeps the value recognisable as invalid.
# shellcheck disable=SC2018,SC2019
lower() { printf '%s\n' "$1" | tr 'A-Z' 'a-z'; }
# A setting that came from an edited .env may carry a trailing carriage return
# or padding spaces. Passwords are never cleaned: they are passed on untouched.
clean() { printf '%s\n' "$1" | tr -d '\r' | sed -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//'; }

# ---- the service environment (an installation without a container) ------------
# Under systemd every service is started by its own unit and nothing inherits
# this process's environment, so what was mapped here is written once for all
# of them. The file stands in the runtime directory, which belongs to the
# runtime user alone and is not kept over a boot. A value is written between
# double quotes with the two characters that would end or change it escaped,
# which is the form the unit manager reads; one with a line break cannot be
# written that way and is left out with a line in the log.
write_service_environment() {
    _out="$RUNTIME_DIR/service.env"
    (umask 077; : > "$_out") || die "cannot write $_out."
    export -p | sed -n 's/^export \([A-Za-z_][A-Za-z0-9_]*\)=.*/\1/p' | while IFS= read -r _name; do
        case "$_name" in
            PATH|HOME|PWD|OLDPWD|SHLVL|IFS|PS1|PS2|PS4|OPTIND|TAG|RUN_UID|RUN_GID|FD_LIMIT|_) continue ;;
            INVOCATION_ID|JOURNAL_STREAM|SYSTEMD_EXEC_PID|MYTEL_NATIVE) continue ;;
            # Where this installation keeps its files: the units name them
            # themselves, and a path is not a setting of the services.
            MYTEL_APP_DIR|MYTEL_DATA_DIR|MYTEL_PHP_ETC|MYTEL_NGINX_ETC|MYTEL_TEMPLATE_DIR) continue ;;
            MYTEL_RUN_USER|MYTEL_RUNTIME_DIR|MYTEL_LOG_DIR|MYTEL_NGINX_BIN) continue ;;
        esac
        eval "_value=\${$_name}"
        case "$_value" in *'
'*) warn "$_name holds a line break; it is not passed on to the services. Put it in the settings in one line." ; continue ;; esac
        printf '%s=%s\n' "$_name" "\"$(printf '%s' "$_value" | sed -e 's/\\/\\\\/g' -e 's/"/\\"/g')\"" >> "$_out"
    done
    [ -s "$_out" ] || die "nothing was written to $_out."
    say "wrote the environment of the services to $_out ($(wc -l < "$_out") settings)"
}

# Many Docker hosts start containers with a soft limit of 1024 open files and a
# much higher hard limit. 1024 is too few once a few hundred devices connect:
# nginx fails accept4() with EMFILE and hbbr runs out of sockets. Raise the soft
# limit toward the hard one (raising it needs no privilege; the hard limit does
# and is never touched). Every process started below inherits the result.
raise_fd_limit() {
    _fd_want=65536
    _fd_hard="$(ulimit -Hn)"
    if is_uint "$_fd_hard" && [ "$_fd_hard" -lt "$_fd_want" ]; then
        _fd_want="$_fd_hard"
    fi
    _fd_soft="$(ulimit -Sn)"
    if is_uint "$_fd_soft" && [ "$_fd_soft" -lt "$_fd_want" ]; then
        ulimit -Sn "$_fd_want" 2>/dev/null || true
    fi
    FD_LIMIT="$(ulimit -Sn)"
    if ! is_uint "$FD_LIMIT" || [ "$FD_LIMIT" -lt 4096 ]; then
        say "WARNING: only $FD_LIMIT open files allowed (hard limit $_fd_hard)."
        say "         Larger fleets need more: ulimits.nofile = 65536 in Compose."
    fi
}

# ---- phase 1: root ------------------------------------------------------------
root_phase() {
    RUN_UID="$(id -u "$RUN_USER")"
    RUN_GID="$(id -g "$RUN_USER")"

    # Refuse to continue as root if privileges cannot be dropped: the rest of
    # this script must never run with them.
    if [ "$(su-exec "$RUN_USER:$RUN_USER" /usr/bin/id -u 2>/dev/null || true)" != "$RUN_UID" ]; then
        die "cannot switch to user $RUN_USER, so nothing was started. Start the container as
    root without dropping CAP_SETUID and CAP_SETGID, or run it with
    --user $RUN_UID:$RUN_GID and a data volume owned by that user."
    fi

    raise_fd_limit

    mkdir -p "$DATA_DIR" 2>/dev/null || true
    [ -d "$DATA_DIR" ] || die "the data directory $DATA_DIR does not exist and cannot be created."
    # A named volume starts out with the image's ownership; a host folder does
    # not (Docker creates it root-owned), and SQLite keeps its journal beside
    # the database, so every write then fails. -h: never follow a symlink, so
    # a link planted inside the volume cannot make root hand another file over.
    chown -Rh "$RUN_UID:$RUN_GID" "$DATA_DIR" \
        || die "cannot make $DATA_DIR writable by $RUN_USER. Dropping CAP_CHOWN and CAP_DAC_OVERRIDE
    is not supported when the container starts as root; run it with --user $RUN_UID:$RUN_GID
    and a data volume owned by that user instead."

    # pid files and rendered configuration live outside the image layers.
    if ! (mkdir -p "$RUNTIME_DIR" && chown "$RUN_UID:$RUN_GID" "$RUNTIME_DIR" && chmod 700 "$RUNTIME_DIR") 2>/dev/null; then
        RUNTIME_DIR=/tmp/mytel-remote-run
        (mkdir -p "$RUNTIME_DIR" && chown "$RUN_UID:$RUN_GID" "$RUNTIME_DIR" && chmod 700 "$RUNTIME_DIR") 2>/dev/null \
            || die "cannot create a runtime directory in /run or /tmp."
    fi
    export MYTEL_RUNTIME_DIR="$RUNTIME_DIR"

    # Tools such as tinker keep their state under HOME.
    _home="$(awk -F: -v u="$RUN_USER" '$1 == u { print $6 }' /etc/passwd)"
    if [ -n "$_home" ] && [ -d "$_home" ]; then HOME="$_home"; export HOME; fi

    exec su-exec "$RUN_USER:$RUN_USER" "$SELF" --unprivileged "$@"
}

SELF="$(readlink -f "$0" 2>/dev/null || printf '%s' "$0")"
if [ "$(id -u)" -eq 0 ] && [ "${1:-}" != "--unprivileged" ]; then
    root_phase "$@"
fi

# ---- phase 2: unprivileged ----------------------------------------------------
if [ "${1:-}" = "--unprivileged" ]; then shift; fi

RUN_UID="$(id -u "$RUN_USER")"
RUN_GID="$(id -g "$RUN_USER")"
if [ -n "$NATIVE" ]; then
    [ "$(id -u)" -eq "$RUN_UID" ] || die "the setup of this installation must run as $RUN_USER (uid $RUN_UID), not as uid $(id -u)."
else
    [ "$(id -u)" -eq "$RUN_UID" ] || die "this container runs as uid $(id -u). Start it as root (the entry point
switches to $RUN_USER itself) or with --user $RUN_UID:$RUN_GID."
fi

raise_fd_limit
RUNTIME_DIR="${MYTEL_RUNTIME_DIR:-$RUNTIME_DIR}"
if [ -n "$NATIVE" ]; then
    # The unit of this installation owns the directory, and the other units
    # read what is mapped here from exactly there: a second one in /tmp would
    # not be seen by them.
    mkdir -p "$RUNTIME_DIR/php-conf.d" "$RUNTIME_DIR/supervisor.d" "$RUNTIME_DIR/nginx" \
        || die "cannot create the runtime directory $RUNTIME_DIR."
elif ! mkdir -p "$RUNTIME_DIR/php-conf.d" "$RUNTIME_DIR/supervisor.d" "$RUNTIME_DIR/nginx" 2>/dev/null; then
    RUNTIME_DIR=/tmp/mytel-remote-run
    mkdir -p "$RUNTIME_DIR/php-conf.d" "$RUNTIME_DIR/supervisor.d" "$RUNTIME_DIR/nginx" \
        || die "cannot create the runtime directory $RUNTIME_DIR."
fi
export MYTEL_RUNTIME_DIR="$RUNTIME_DIR" PHP_INI_SCAN_DIR="$PHP_ETC/php/conf.d:$RUNTIME_DIR/php-conf.d"

# supervisord, nginx and php-fpm reach the container log by opening
# /dev/stdout and /dev/stderr, which reopens /proc/self/fd/N — allowed only on
# a file this user owns. A container that started as root got its streams from
# Docker as files owned by root. In that case the runtime user gets streams of
# its own (FIFOs in the runtime directory) and two relays copy them to the real
# ones. The relays run as the same user and stay children of this process,
# which later becomes PID 1; nothing is left running as root. An installation
# without a container writes to the journal of its unit, which it owns.
if [ -z "$NATIVE" ] && ! { [ -w /dev/stdout ] && [ -w /dev/stderr ]; }; then
    rm -f "$RUNTIME_DIR/stdout.fifo" "$RUNTIME_DIR/stderr.fifo"
    mkfifo "$RUNTIME_DIR/stdout.fifo" "$RUNTIME_DIR/stderr.fifo" \
        || die "cannot create the log streams in $RUNTIME_DIR."
    cat "$RUNTIME_DIR/stdout.fifo" >&1 &
    cat "$RUNTIME_DIR/stderr.fifo" >&2 &
    exec 1>"$RUNTIME_DIR/stdout.fifo" 2>"$RUNTIME_DIR/stderr.fifo"
fi

[ -d "$DATA_DIR" ] && [ -w "$DATA_DIR" ] \
    || die "the data volume $DATA_DIR is not writable by $RUN_USER (uid $RUN_UID). With a host
    directory, run: chown -R $RUN_UID:$RUN_GID <directory>"

cd "$APP_DIR"

# --- customer settings -> application settings ---------------------------------
TLS="$(lower "$(clean "${MYTEL_REMOTE_TLS:-none}")")"
case "$TLS" in
    none|builtin|proxy) ;;
    *) die "MYTEL_REMOTE_TLS='$TLS' is not one of none, builtin or proxy." ;;
esac

DOMAIN="$(lower "$(clean "${MYTEL_REMOTE_DOMAIN:-}")")"
case "$DOMAIN" in
    '') ;;
    *[!a-z0-9.-]*|.*|*..*|-*|*.) die "MYTEL_REMOTE_DOMAIN must be a bare hostname such as remote.example.com (no scheme, path or port); '$DOMAIN' is not." ;;
esac

PUBLIC_IPV4="$(clean "${MYTEL_REMOTE_PUBLIC_IPV4:-}")"
case "$PUBLIC_IPV4" in *[!0-9.]*) die "MYTEL_REMOTE_PUBLIC_IPV4 must be an IPv4 address; '$PUBLIC_IPV4' is not." ;; esac

if [ "$TLS" = builtin ] && [ -z "$DOMAIN" ]; then
    die "MYTEL_REMOTE_TLS=builtin needs MYTEL_REMOTE_DOMAIN: a certificate cannot be issued for a bare address."
fi

HTTP_PORT="$(clean "${MYTEL_REMOTE_HTTP_PORT:-8080}")"
if ! is_uint "$HTTP_PORT" || [ "$HTTP_PORT" -lt 1 ] || [ "$HTTP_PORT" -gt 65535 ]; then
    die "MYTEL_REMOTE_HTTP_PORT='$HTTP_PORT' is not a port (1-65535)."
fi
# The port nginx listens on here. In a container that is always 8080: the
# customer's port is mapped onto it from the host. Without a container nginx
# listens on the customer's port itself.
CONSOLE_PORT=8080
[ -z "$NATIVE" ] || CONSOLE_PORT="$HTTP_PORT"

DB_KIND="$(lower "$(clean "${MYTEL_REMOTE_DB:-sqlite}")")"
case "$DB_KIND" in
    sqlite|mariadb|external) ;;
    *) die "MYTEL_REMOTE_DB='$DB_KIND' is not one of sqlite, mariadb or external." ;;
esac

ID_SERVER="$(clean "${MYTEL_REMOTE_ID_SERVER:-}")"
RELAY_SERVER="$(clean "${MYTEL_REMOTE_RELAY_SERVER:-}")"
# The public key of an ID server of the customer's own is a product setting;
# the application knows it under its own name. One given under that name
# directly (CORTENDESK_PUBLIC_KEY in the environment) is still honoured.
if [ -n "${MYTEL_REMOTE_SERVER_PUBLIC_KEY:-}" ]; then
    _key="$(clean "$MYTEL_REMOTE_SERVER_PUBLIC_KEY")"
    export CORTENDESK_PUBLIC_KEY="${CORTENDESK_PUBLIC_KEY:-$_key}"
fi
# Single sign-on is switched off from the settings file under the name of the
# product, which is the name the page of the settings shows. One given under
# the console's own name (CORTENDESK_OIDC_DISABLED) is still honoured.
if [ -n "${MYTEL_REMOTE_SSO_DISABLED:-}" ] && [ -z "${CORTENDESK_OIDC_DISABLED:-}" ]; then
    CORTENDESK_OIDC_DISABLED="$(clean "$MYTEL_REMOTE_SSO_DISABLED")"
    export CORTENDESK_OIDC_DISABLED
fi
if [ -n "$ID_SERVER" ] || [ -n "$RELAY_SERVER" ]; then
    [ -n "$ID_SERVER" ] && [ -n "$RELAY_SERVER" ] \
        || die "set both MYTEL_REMOTE_ID_SERVER and MYTEL_REMOTE_RELAY_SERVER to use your own servers, or neither to use the embedded ones."
    [ -n "${CORTENDESK_PUBLIC_KEY:-}" ] \
        || die "MYTEL_REMOTE_ID_SERVER is set: MYTEL_REMOTE_SERVER_PUBLIC_KEY must then hold the public key of that ID server (the line of its id_ed25519.pub)."
    EMBEDDED=0
else
    EMBEDDED=1
fi

# --- addresses -----------------------------------------------------------------
# Everything clients and browsers need is derived from MYTEL_REMOTE_DOMAIN, or
# from MYTEL_REMOTE_PUBLIC_IPV4 for address-only access.
case "$TLS" in none) scheme=http ;; *) scheme=https ;; esac
if [ -n "$DOMAIN" ]; then
    url_host="$DOMAIN"
elif [ -n "$PUBLIC_IPV4" ]; then
    url_host="$PUBLIC_IPV4"
else
    url_host=""
fi
if [ -n "$url_host" ]; then
    derived_url="$scheme://$url_host"
    if [ "$TLS" = none ] && [ "$HTTP_PORT" != 80 ]; then derived_url="$derived_url:$HTTP_PORT"; fi
else
    derived_url="http://localhost:$HTTP_PORT"
fi

# An internal name that is already set wins over what would be derived; the
# MYTEL_REMOTE_* settings are the documented way and fill in everything else.
if [ -z "${APP_URL:-}" ]; then
    APP_URL="$derived_url"
else
    say "APP_URL is set explicitly; the address derived from MYTEL_REMOTE_DOMAIN is not used."
fi
export APP_URL

# --- database ------------------------------------------------------------------
case "$DB_KIND" in
    sqlite)
        export DB_CONNECTION=sqlite
        # A container of this image keeps the database in /data. An installation
        # without a container starts from the same environment and keeps its
        # data elsewhere: there /data is only the default, not a choice.
        if [ -n "$NATIVE" ] && [ "${DB_DATABASE:-/data/console.sqlite}" = /data/console.sqlite ]; then
            unset DB_DATABASE
        fi
        export DB_DATABASE="${DB_DATABASE:-$DATA_DIR/console.sqlite}"
        ;;
    *)
        export DB_CONNECTION=mysql
        export DB_PORT="${DB_PORT:-3306}"
        for _v in DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD; do
            eval "_value=\${$_v:-}"
            [ -n "$_value" ] || die "$_v must be set in the container environment when MYTEL_REMOTE_DB is $DB_KIND."
        done
        ;;
esac

# Sessions live in the database so they can be revoked. With built-in TLS the
# console is only ever used over HTTPS, so the session cookie is Secure always
# and a sign-in over plain HTTP is refused.
export SESSION_DRIVER=database
if [ "$TLS" = builtin ] && [ -z "${SESSION_SECURE_COOKIE:-}" ]; then
    export SESSION_SECURE_COOKIE=true
fi

# Whose X-Forwarded-* headers the console honours (it is this list, not '*',
# so a client reaching a published port directly cannot forge its address).
TRUSTED_PROXIES="$(clean "${TRUSTED_PROXIES:-${MYTEL_REMOTE_TRUSTED_PROXIES:-$DEFAULT_TRUSTED_PROXIES}}")"
export TRUSTED_PROXIES

# No outbound update check unless the customer turns it on.
export CORTENDESK_UPDATE_CHECK="${CORTENDESK_UPDATE_CHECK:-${MYTEL_REMOTE_UPDATE_CHECK:-false}}"

# The version this installation runs is the product version the installer
# wrote. The console reads it wherever it names its version: the sidebar, the
# About box, the update check and GET /api/version. Without it the console would
# report the version of the upstream tree it was built from.
# The release date belongs to the version that is named. The tree carries the
# date of its own last release, which is not the product's; so the product
# names its date too (MYTEL_REMOTE_RELEASED_AT, YYYY-MM-DD), and until a
# release records one the About box shows none rather than a date of another version.
if [ -n "${MYTEL_REMOTE_VERSION:-}" ]; then
    export CORTENDESK_API_VERSION="${CORTENDESK_API_VERSION:-$MYTEL_REMOTE_VERSION}"
    export CORTENDESK_RELEASED_AT="${CORTENDESK_RELEASED_AT-${MYTEL_REMOTE_RELEASED_AT:-}}"
fi

# --- administrator (first start only) -------------------------------------------
# MYTEL_REMOTE_ADMIN_* are passed through unchanged for the seeder. Until the
# seeder reads them, the same values are mirrored onto the upstream names it
# reads today; remove the mirror once it does.
if [ -n "${MYTEL_REMOTE_ADMIN_USERNAME:-}" ]; then
    export CORTENDESK_ADMIN_USER="${CORTENDESK_ADMIN_USER:-$MYTEL_REMOTE_ADMIN_USERNAME}"
fi
if [ -n "${MYTEL_REMOTE_ADMIN_PASSWORD:-}" ]; then
    export CORTENDESK_ADMIN_PASSWORD="${CORTENDESK_ADMIN_PASSWORD:-$MYTEL_REMOTE_ADMIN_PASSWORD}"
else
    # No credentials: never fall back to a built-in password. The upstream
    # seeder would create its default account with this throwaway value, which
    # is not recorded anywhere; `mytel-remote reset-password` sets a new one.
    # Made before it is exported: a generation that fails must stop the start,
    # and in one line the exit code of export would hide it.
    _password="$(php -r 'echo bin2hex(random_bytes(32));')"
    export CORTENDESK_ADMIN_PASSWORD="$_password"
    warn "MYTEL_REMOTE_ADMIN_PASSWORD is not set. No administrator can be created from
    installer-provided credentials, and an account created now gets a password nobody
    knows. Set MYTEL_REMOTE_ADMIN_PASSWORD in .env before the first start, or run
    'mytel-remote reset-password' afterwards."
fi

# --- log level -----------------------------------------------------------------
# One knob for the console (LOG_LEVEL), hbbs/hbbr (RUST_LOG) and php-fpm's
# per-request access log. LOG_LEVEL or RUST_LOG set explicitly still wins.
# hbbs/hbbr only know off, error, warn, info, debug and trace, and an unknown
# word there silences them, so map onto those.
_fpm_access=/proc/self/fd/2
if [ -n "${CORTENDESK_LOG_LEVEL:-}" ]; then
    _ll="$(lower "$(clean "$CORTENDESK_LOG_LEVEL")")"
    case "$_ll" in
        debug)                    _rl=info,hbbs=debug,hbbr=debug,hbb_common=debug ;;
        info|notice)              _rl=info ;;
        warn|warning)             _ll=warning; _rl=warn ;;
        error|critical|alert|emergency) _rl=error ;;
        *)
            warn "CORTENDESK_LOG_LEVEL='$CORTENDESK_LOG_LEVEL' is not one of debug, info, notice, warning, error, critical; ignoring it"
            _ll=""
            ;;
    esac
    if [ -n "$_ll" ]; then
        export LOG_LEVEL="${LOG_LEVEL:-$_ll}"
        export RUST_LOG="${RUST_LOG:-$_rl}"
        # One line per PHP request is info-level output.
        case "$_rl" in warn|error) _fpm_access=/dev/null ;; esac
    fi
fi

# A command given to the container runs now, with the settings mapped.
if [ "$#" -gt 0 ]; then
    exec "$@"
fi

# --- per-installation secrets ---------------------------------------------------
# APP_KEY, the server-link secret and the server key pair are generated once
# into the data volume and are never silently regenerated: on an initialized
# installation a missing one stops the container instead. "Initialized" means
# the volume holds anything this product wrote to it.
RD_DIR="$DATA_DIR/rustdesk"
BACKUPS_DIR="${CORTENDESK_BACKUPS_PATH:-$DATA_DIR/backups}"
DOWNLOADS_DIR="${CORTENDESK_DOWNLOADS_PATH:-$DATA_DIR/downloads}"

mkdir -p "$DATA_DIR"
fresh=1
for _f in "$DATA_DIR/.initialized" "$DATA_DIR/.app_key" "$DATA_DIR/.server_secret" \
          "$RD_DIR/id_ed25519" "$RD_DIR/db_v2.sqlite3" "$DATA_DIR/console.sqlite"; do
    if [ -e "$_f" ]; then fresh=0; break; fi
done

# The application key encrypts cookies and stored secrets. A different one
# makes all of them unreadable.
if [ -z "${APP_KEY:-}" ]; then
    if [ -s "$DATA_DIR/.app_key" ]; then
        APP_KEY="$(tr -d '\r\n' < "$DATA_DIR/.app_key")"
        [ "$(printf '%s' "${APP_KEY#base64:}" | base64 -d 2>/dev/null | wc -c)" -eq 32 ] \
            || die "$DATA_DIR/.app_key does not hold a valid application key. Restore it from backup;
    to start with a new key (every session ends, stored secrets become unreadable), create
    an empty file $DATA_DIR/.allow-new-app-key."
    elif [ "$fresh" = 1 ] || [ -e "$DATA_DIR/.allow-new-app-key" ]; then
        APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"
        (umask 077; printf '%s' "$APP_KEY" > "$DATA_DIR/.app_key")
        rm -f "$DATA_DIR/.allow-new-app-key"
        say "generated the application key (kept in $DATA_DIR/.app_key)"
    else
        die "the application key is missing: $DATA_DIR/.app_key does not exist on an initialized
    installation. Restore it from backup; starting with a new one would end every session
    and make stored secrets unreadable. To do exactly that, create an empty file
    $DATA_DIR/.allow-new-app-key."
    fi
    export APP_KEY
fi

# The link between hbbs and the console: hbbs pulls the device policy with this
# secret and the console signs web client tickets with it.
if [ "$EMBEDDED" = 1 ] && [ -z "${CORTENDESK_SERVER_SECRET:-}" ]; then
    if [ -s "$DATA_DIR/.server_secret" ]; then
        CORTENDESK_SERVER_SECRET="$(tr -d '\r\n' < "$DATA_DIR/.server_secret")"
    elif [ "$fresh" = 1 ] || [ -e "$DATA_DIR/.allow-new-server-secret" ]; then
        CORTENDESK_SERVER_SECRET="$(php -r 'echo bin2hex(random_bytes(32));')"
        (umask 077; printf '%s' "$CORTENDESK_SERVER_SECRET" > "$DATA_DIR/.server_secret")
        rm -f "$DATA_DIR/.allow-new-server-secret"
        say "generated the server link secret (kept in $DATA_DIR/.server_secret)"
    else
        die "the server link secret is missing: $DATA_DIR/.server_secret does not exist on an
    initialized installation. Restore it from backup, or create an empty file
    $DATA_DIR/.allow-new-server-secret to generate a new one."
    fi
    export CORTENDESK_SERVER_SECRET
fi

if [ "$EMBEDDED" = 1 ]; then
    mkdir -p "$RD_DIR"

    # A restore (Settings -> Backups) stages the server's files beside the
    # live ones rather than overwriting what hbbs has open. Swap them in now,
    # before hbbs starts and before the key check below could generate a
    # fresh pair over a restored one.
    for _f in id_ed25519 id_ed25519.pub db_v2.sqlite3; do
        if [ -f "$RD_DIR/$_f.restore" ]; then
            mv -f "$RD_DIR/$_f.restore" "$RD_DIR/$_f"
            if [ "$_f" = db_v2.sqlite3 ]; then
                rm -f "$RD_DIR/db_v2.sqlite3-wal" "$RD_DIR/db_v2.sqlite3-shm"
            fi
            say "adopted restored $_f"
        fi
    done

    # The private key from a Docker secret or any mounted file. It wins over
    # the one in the volume, restored ones included, on every boot.
    if [ -n "${CORTENDESK_PRIVATE_KEY_FILE:-}" ]; then
        [ -r "$CORTENDESK_PRIVATE_KEY_FILE" ] \
            || die "CORTENDESK_PRIVATE_KEY_FILE=$CORTENDESK_PRIVATE_KEY_FILE is not readable."
        _sk="$(tr -d ' \r\n' < "$CORTENDESK_PRIVATE_KEY_FILE")"
        [ "$(printf '%s' "$_sk" | base64 -d 2>/dev/null | wc -c)" -eq 64 ] \
            || die "CORTENDESK_PRIVATE_KEY_FILE does not hold a server private key (base64 of 64 bytes, the content of id_ed25519)."
        if [ "$(tr -d ' \r\n' 2>/dev/null < "$RD_DIR/id_ed25519" || true)" != "$_sk" ]; then
            printf '%s' "$_sk" > "$RD_DIR/id_ed25519"
            say "server private key taken from CORTENDESK_PRIVATE_KEY_FILE"
        fi
        unset _sk
    fi

    # The key pair is what every client is configured with. It is generated
    # before anything reads it, because the console caches its configuration
    # before supervisord starts anything. Keys containing / or : are rejected:
    # they end up in URLs, configuration strings and command lines, and hbbs
    # skips them for the same reason.
    if [ ! -f "$RD_DIR/id_ed25519" ]; then
        if [ "$fresh" != 1 ] && [ ! -e "$DATA_DIR/.allow-new-server-key" ]; then
            die "the server private key is missing: $RD_DIR/id_ed25519 does not exist on an
    initialized installation. Every client is configured with its public key; restore the
    pair from backup. To generate a new pair anyway (every client must then be given the
    new key), create an empty file $DATA_DIR/.allow-new-server-key."
        fi
        _n=0
        while [ "$_n" -lt 300 ]; do
            _pair="$(cortendesk-utils genkeypair)"
            _pub="$(printf '%s\n' "$_pair" | awk '/Public Key:/ {print $3}')"
            _sec="$(printf '%s\n' "$_pair" | awk '/Secret Key:/ {print $3}')"
            case "$_pub" in *[/:]*) _n=$((_n + 1)); continue ;; esac
            break
        done
        # No trailing newline: the key is compared byte for byte, and hbbs
        # writes these files the same way.
        (umask 077; printf '%s' "$_sec" > "$RD_DIR/id_ed25519")
        printf '%s' "$_pub" > "$RD_DIR/id_ed25519.pub"
        rm -f "$DATA_DIR/.allow-new-server-key"
        say "generated the server key pair (kept in $RD_DIR)"
    fi
    chmod 600 "$RD_DIR/id_ed25519"

    # hbbs takes its public key from the private key (the last 32 of its 64
    # bytes) and never reads id_ed25519.pub. An adopted or restored directory
    # can carry a .pub that doesn't match, and clients set up with it get
    # "Key mismatch". Derive the key, and fix the file if needed.
    _sk="$(tr -d '\r\n' < "$RD_DIR/id_ed25519")"
    [ "$(printf '%s' "$_sk" | base64 -d 2>/dev/null | wc -c)" -eq 64 ] \
        || die "$RD_DIR/id_ed25519 is not a valid server private key. Restore the pair from backup,
    or create an empty file $DATA_DIR/.allow-new-server-key to generate a new one
    (every client must then be given the new public key)."
    unset _sk
    _derived="$(tr -d '\r\n' < "$RD_DIR/id_ed25519" | base64 -d 2>/dev/null | tail -c 32 | base64 | tr -d '\n')"
    if [ "$(tr -d '\r\n' 2>/dev/null < "$RD_DIR/id_ed25519.pub" || true)" != "$_derived" ]; then
        if [ -f "$RD_DIR/id_ed25519.pub" ]; then
            warn "id_ed25519.pub did not match the private key; replaced it with the key hbbs uses."
        fi
        printf '%s' "$_derived" > "$RD_DIR/id_ed25519.pub"
    fi
    export CORTENDESK_PUBLIC_KEY="${CORTENDESK_PUBLIC_KEY:-$(tr -d '\r\n' < "$RD_DIR/id_ed25519.pub")}"
    export CORTENDESK_EMBEDDED_SERVER=true
    export CORTENDESK_RUSTDESK_DIR="${CORTENDESK_RUSTDESK_DIR:-$RD_DIR}"
else
    export CORTENDESK_EMBEDDED_SERVER=false
    export CORTENDESK_ID_SERVER="${CORTENDESK_ID_SERVER:-$ID_SERVER}"
    export CORTENDESK_RELAY_SERVER="${CORTENDESK_RELAY_SERVER:-$RELAY_SERVER}"
fi

# --- addresses handed to clients ------------------------------------------------
# The public address clients use to reach this host.
if [ -n "$url_host" ]; then
    server_host="$url_host"
else
    server_host=127.0.0.1
    warn "neither MYTEL_REMOTE_DOMAIN nor MYTEL_REMOTE_PUBLIC_IPV4 is set. The browser
    client connects on the address the console is opened with, but desktop and mobile
    apps will be told the servers are at '$server_host', which only works on this
    host; set one of them to the address apps reach."
fi
if [ "$EMBEDDED" = 1 ]; then
    # An explicit setting always wins; these only fill in the blanks.
    export CORTENDESK_ID_SERVER="${CORTENDESK_ID_SERVER:-$server_host:21116}"
    export CORTENDESK_RELAY_SERVER="${CORTENDESK_RELAY_SERVER:-$server_host:21117}"
    export RUSTDESK_RELAY_ADVERTISED="$CORTENDESK_RELAY_SERVER"
    # hbbs reaches the console over loopback through nginx.
    export CORTENDESK_CONSOLE_URL="${CORTENDESK_CONSOLE_URL:-http://127.0.0.1:$CONSOLE_PORT}"
    # Whose X-Forwarded-For hbbs and hbbr believe for a WebSocket client: this
    # container's nginx, which bridges /ws/id and /ws/relay over loopback.
    export CORTENDESK_WS_TRUSTED_PROXIES="${CORTENDESK_WS_TRUSTED_PROXIES:-127.0.0.1/32}"
fi
# The ws bridge: nginx takes /ws/id and /ws/relay and hands them to the
# WebSocket ports of the ID server and the relay. With the servers of this
# container that is a hop over loopback, whatever address the clients use to
# reach it (the public name or address is not a way from here to the servers,
# and those ports are not published). With servers of the customer's own it is
# the host of the ID server. RUSTDESK_WS_HOST wins over both.
if [ -z "${RUSTDESK_WS_HOST:-}" ]; then
    if [ "$EMBEDDED" = 1 ]; then
        RUSTDESK_WS_HOST=127.0.0.1
    else
        case "${CORTENDESK_ID_SERVER:-127.0.0.1}" in
            # [2001:db8::1]:21116 — strip the port, keep the brackets nginx needs.
            \[*\]*) RUSTDESK_WS_HOST="${CORTENDESK_ID_SERVER%%\]*}]" ;;
            *)      RUSTDESK_WS_HOST="${CORTENDESK_ID_SERVER%%:*}" ;;
        esac
    fi
fi
export RUSTDESK_WS_HOST

# --- uploads and backups --------------------------------------------------------
export CORTENDESK_BACKUPS_PATH="$BACKUPS_DIR"
mkdir -p "$CORTENDESK_BACKUPS_PATH"
chmod 700 "$CORTENDESK_BACKUPS_PATH"

# Settings -> Client Downloads writes here. Default it into the data volume:
# nothing is mounted at /app/storage, so a default under storage/ would
# silently lose every uploaded build the next time the container is recreated.
export CORTENDESK_DOWNLOADS_PATH="$DOWNLOADS_DIR"
mkdir -p "$CORTENDESK_DOWNLOADS_PATH"
# nginx sends the files (X-Accel-Redirect); see the internal location in
# nginx.conf.template.
export CORTENDESK_DOWNLOADS_ACCEL=/_cortendesk_downloads

# Upload ceiling. One variable sizes every layer an installer upload passes
# through: the app's own limit, PHP and nginx.
if [ -n "${CORTENDESK_DOWNLOADS_MAX_MB:-}" ]; then
    _max_mb="$(clean "$CORTENDESK_DOWNLOADS_MAX_MB")"
elif is_uint "${CORTENDESK_DOWNLOADS_MAX_KB:-}"; then
    _max_mb=$(( (CORTENDESK_DOWNLOADS_MAX_KB + 1023) / 1024 ))
else
    _max_mb=512
fi
if ! is_uint "$_max_mb" || [ "$_max_mb" -lt 1 ]; then
    warn "CORTENDESK_DOWNLOADS_MAX_MB='$_max_mb' is not a whole number of MB; using 512"
    _max_mb=512
fi
export CORTENDESK_DOWNLOADS_MAX_MB="$_max_mb"
# Headroom over the app limit: Livewire accepts 1 MB more than it so the
# operator sees the application's own message, plus the multipart framing.
export CORTENDESK_UPLOAD_BODY_MB=$((_max_mb + 16))

# Scratch space for an upload in flight: nginx, PHP and Livewire each hold a
# copy of the file while it arrives, so keep them beside the finished files on
# the volume sized for them; Save is then a rename. Emptied at boot: no upload
# in flight survives a restart.
export CORTENDESK_UPLOAD_TMP="$CORTENDESK_DOWNLOADS_PATH/.incoming"
rm -rf "$CORTENDESK_UPLOAD_TMP"
mkdir -p "$CORTENDESK_UPLOAD_TMP/nginx" "$CORTENDESK_UPLOAD_TMP/php"
chmod 711 "$CORTENDESK_UPLOAD_TMP"
chmod 700 "$CORTENDESK_UPLOAD_TMP/nginx" "$CORTENDESK_UPLOAD_TMP/php"

printf '; Written by the entry point from CORTENDESK_DOWNLOADS_MAX_MB. Edits are lost.\nupload_max_filesize = %sM\npost_max_size = %sM\nupload_tmp_dir = %s\n' \
    "$CORTENDESK_UPLOAD_BODY_MB" "$CORTENDESK_UPLOAD_BODY_MB" "$CORTENDESK_UPLOAD_TMP/php" \
    > "$RUNTIME_DIR/php-conf.d/zz-uploads.ini"

# --- php-fpm pool size ----------------------------------------------------------
# The stock pool is 5 workers. Every heartbeat, sysinfo upload and console page
# needs one, so a few hundred devices fill it, requests queue up in nginx and
# the console stops answering. A worker is roughly 35-40 MB.
# Default: 24 workers, or fewer when the container has a memory limit, so that
# a full pool stays under about half of it. CORTENDESK_FPM_MAX_CHILDREN wins.
_mem_mb=""
for _f in /sys/fs/cgroup/memory.max /sys/fs/cgroup/memory/memory.limit_in_bytes; do
    if [ -r "$_f" ]; then
        _mem_mb="$(awk '$1 ~ /^[0-9]+$/ && $1 < 1099511627776 { printf "%d", $1 / 1048576 }' "$_f")"
        break
    fi
done
# Without a container there is no memory limit to read; the machine's own
# memory sizes the pool instead, so a small server does not start a full one.
if [ -z "$_mem_mb" ] && [ -n "$NATIVE" ] && [ -r /proc/meminfo ]; then
    _mem_mb="$(awk '$1 == "MemTotal:" && $2 ~ /^[0-9]+$/ { printf "%d", $2 / 1024; exit }' /proc/meminfo)"
fi
_fpm_default=24
if is_uint "$_mem_mb" && [ "$_mem_mb" -gt 0 ]; then
    _fpm_default=$((_mem_mb / 2 / 40))
    [ "$_fpm_default" -gt 24 ] && _fpm_default=24
    [ "$_fpm_default" -lt 5 ] && _fpm_default=5
fi
_fpm_max="${CORTENDESK_FPM_MAX_CHILDREN:-$_fpm_default}"
if ! is_uint "$_fpm_max" || [ "$_fpm_max" -lt 1 ]; then
    warn "CORTENDESK_FPM_MAX_CHILDREN='$_fpm_max' is not a whole number above 0; using $_fpm_default"
    _fpm_max="$_fpm_default"
fi
# Spare workers scale with the pool: 24 gives min 3, start 6, max 12.
_fpm_min_spare=$((_fpm_max / 8)); [ "$_fpm_min_spare" -lt 1 ] && _fpm_min_spare=1
_fpm_max_spare=$((_fpm_max / 2)); [ "$_fpm_max_spare" -lt "$_fpm_min_spare" ] && _fpm_max_spare="$_fpm_min_spare"
_fpm_start=$((_fpm_max / 4))
[ "$_fpm_start" -lt "$_fpm_min_spare" ] && _fpm_start="$_fpm_min_spare"
[ "$_fpm_start" -gt "$_fpm_max_spare" ] && _fpm_start="$_fpm_max_spare"

cat > "$RUNTIME_DIR/php-fpm.conf" <<EOF
; Written by the entry point on every start. Edits are lost.
[global]
pid = $RUNTIME_DIR/php-fpm.pid
; Let workers finish their request on a reload or stop instead of being killed.
process_control_timeout = 10s
include = $PHP_ETC/php-fpm.d/*.conf

[www]
; Only nginx in this container talks to php-fpm. The base image listens on
; every interface, which exposes FastCGI to the rest of the Docker network.
listen = 127.0.0.1:9000
; /dev/null when CORTENDESK_LOG_LEVEL is warning or quieter.
access.log = $_fpm_access
; Only scripts ending in .php may be executed through this pool.
security.limit_extensions = .php
pm = dynamic
pm.max_children = $_fpm_max
pm.start_servers = $_fpm_start
pm.min_spare_servers = $_fpm_min_spare
pm.max_spare_servers = $_fpm_max_spare
; Recycle workers now and then so a slow leak cannot grow without bound.
pm.max_requests = 1000
EOF

# --- the ID server and relay ----------------------------------------------------
# hbbs and hbbr run in this container unless external servers are configured.
# Without a container their own units start them; nothing is staged here.
rm -f "$RUNTIME_DIR/supervisor.d/"*.conf
if [ -n "$NATIVE" ]; then
    [ "$EMBEDDED" = 1 ] || say "the embedded ID server and relay are off: external servers are configured"
elif [ "$EMBEDDED" = 1 ]; then
    cp /etc/mytel-remote/rustdesk-server.conf "$RUNTIME_DIR/supervisor.d/rustdesk-server.conf"
else
    say "the embedded ID server and relay are off: external servers are configured"
fi

# --- nginx -----------------------------------------------------------------------
# Per-request DNS for the ws bridge: use the container's own resolver.
NGINX_RESOLVER="${NGINX_RESOLVER:-$(awk '/^nameserver/{print $2; exit}' /etc/resolv.conf)}"
NGINX_RESOLVER="${NGINX_RESOLVER:-127.0.0.11}"
# nginx wants an IPv6 resolver in square brackets and an IPv4 one without them.
# Some platforms hand the container an IPv6-only /etc/resolv.conf, and passing
# that through verbatim aborts startup with
#   nginx: [emerg] invalid port in resolver "fd12::10"
case "$NGINX_RESOLVER" in
    \[*\]) ;;                                    # already bracketed
    *:*)   NGINX_RESOLVER="[$NGINX_RESOLVER]" ;; # bare IPv6 — only v6 has colons
esac
export NGINX_RESOLVER

# Connections per nginx worker. A proxied request holds two descriptors (client
# and php-fpm or the ws upstream), so each worker may open twice as many files,
# capped at what the container allows.
_ngx_conn="${CORTENDESK_NGINX_WORKER_CONNECTIONS:-4096}"
if ! is_uint "$_ngx_conn" || [ "$_ngx_conn" -lt 64 ]; then
    warn "CORTENDESK_NGINX_WORKER_CONNECTIONS='$_ngx_conn' is not a whole number of at least 64; using 4096"
    _ngx_conn=4096
fi
_ngx_files=$((_ngx_conn * 2))
_fd_hard="$(ulimit -Hn)"
if is_uint "$_fd_hard" && [ "$_ngx_files" -gt "$_fd_hard" ]; then
    _ngx_files="$_fd_hard"
    if [ "$_ngx_conn" -gt "$_ngx_files" ]; then
        warn "$_ngx_conn nginx connections need more open files than the hard limit ($_fd_hard); using $_ngx_files"
        _ngx_conn="$_ngx_files"
    fi
fi
export NGINX_WORKER_CONNECTIONS="$_ngx_conn" NGINX_WORKER_RLIMIT_NOFILE="$_ngx_files"

# The same proxy list the console trusts decides whose X-Forwarded-For the
# WebSocket bridge passes on to hbbs and hbbr.
: > "$RUNTIME_DIR/nginx-trusted-proxies.conf"
# set -f: an entry of '*' is a value here, not a glob over the working directory.
_oifs="$IFS"; IFS=','; set -f
for _cidr in $TRUSTED_PROXIES; do
    _cidr="$(clean "$_cidr")"
    case "$_cidr" in
        '*') printf 'set_real_ip_from 0.0.0.0/0;\nset_real_ip_from ::/0;\n' >> "$RUNTIME_DIR/nginx-trusted-proxies.conf" ;;
        *[!0-9a-fA-F.:/*]*|'')
            IFS="$_oifs"; set +f
            die "MYTEL_REMOTE_TRUSTED_PROXIES must be a comma-separated list of addresses or CIDRs; '$_cidr' is not." ;;
        *)   printf 'set_real_ip_from %s;\n' "$_cidr" >> "$RUNTIME_DIR/nginx-trusted-proxies.conf" ;;
    esac
done
IFS="$_oifs"; set +f

# What nginx listens on: 8080 in a container. Without a container it is the
# customer's port, and with built-in TLS the loopback interface only, since the
# web server in front (Caddy) is then the only way in.
NGINX_LISTEN=8080
if [ -n "$NATIVE" ]; then
    NGINX_LISTEN="$HTTP_PORT"
    if [ "$TLS" = builtin ]; then NGINX_LISTEN="127.0.0.1:$HTTP_PORT"; fi
fi

# envsubst only replaces exported variables.
export RUNTIME_DIR APP_DIR NGINX_ETC NGINX_LISTEN
# Each list names the variables envsubst may replace. It is on purpose in
# single quotes, where this shell expands nothing.
# shellcheck disable=SC2016
envsubst '${RUNTIME_DIR} ${RUSTDESK_WS_HOST} ${NGINX_RESOLVER} ${NGINX_WORKER_CONNECTIONS} ${NGINX_WORKER_RLIMIT_NOFILE} ${CORTENDESK_UPLOAD_BODY_MB} ${CORTENDESK_UPLOAD_TMP} ${CORTENDESK_DOWNLOADS_PATH} ${APP_DIR} ${NGINX_ETC} ${NGINX_LISTEN}' \
    < "$TEMPLATE_DIR/nginx.conf.template" > "$RUNTIME_DIR/nginx.conf"
if [ -z "$NATIVE" ]; then
    # shellcheck disable=SC2016
    envsubst '${RUNTIME_DIR}' < "$TEMPLATE_DIR/supervisord.conf.template" > "$RUNTIME_DIR/supervisord.conf"
fi
# Test both configurations before anything is started. -e: where nginx reports
# startup problems before it has read its configuration (Alpine's compiled-in
# default is not writable by the runtime user).
nginx -t -q -e /dev/stderr -c "$RUNTIME_DIR/nginx.conf" 2>"$RUNTIME_DIR/nginx-test.log"
_nginx_test=$?
cat "$RUNTIME_DIR/nginx-test.log" >&2
rm -f "$RUNTIME_DIR/nginx-test.log" "$RUNTIME_DIR/nginx.pid"
[ "$_nginx_test" -eq 0 ] || die "the rendered nginx configuration is not valid (see above)."
php-fpm -t -y "$RUNTIME_DIR/php-fpm.conf" >/dev/null 2>&1 \
    || die "the rendered php-fpm configuration is not valid; run 'php-fpm -t' in the container to see why."

# --- database --------------------------------------------------------------------
if [ "$DB_CONNECTION" = sqlite ]; then
    # Every boot, not just the first: a database copied into a host folder
    # may lack its journal files.
    touch "$DB_DATABASE"
fi
# A configuration cached by an earlier start of this container would be used
# by the commands below; this start must work from the settings as they are now.
php artisan config:clear --no-interaction -q 2>/dev/null || true

# Wait for an external database to accept connections (MySQL, MariaDB).
tries=0
until php artisan migrate --force --no-interaction 2>"$RUNTIME_DIR/migrate.err"; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
        echo "$TAG ERROR: the database did not answer within 150s:" >&2
        cat "$RUNTIME_DIR/migrate.err" >&2
        exit 1
    fi
    say "waiting for the database... ($tries)"
    sleep 5
done
rm -f "$RUNTIME_DIR/migrate.err"

# First start: create the administrator (a no-op once any user exists).
php artisan db:seed --class=Database\\Seeders\\DockerSeeder --force --no-interaction

# The relay list saved on Settings -> Server, for hbbs (see rustdesk-server.conf).
if [ "$EMBEDDED" = 1 ]; then
    php artisan cortendesk:relay-servers --no-interaction \
        || warn "could not read the saved relay list; hbbs uses $RUSTDESK_RELAY_ADVERTISED"
fi

php artisan config:cache --no-interaction -q
php artisan route:cache --no-interaction -q
php artisan view:cache --no-interaction -q
# The cached configuration holds the application key, the server link secret
# and the database password.
chmod 600 bootstrap/cache/config.php 2>/dev/null || true

# From now on a missing secret is an error, never something to regenerate.
(umask 077; : > "$DATA_DIR/.initialized")

if [ "$EMBEDDED" = 1 ]; then
    say "ready — console on :$HTTP_PORT, ID server on :21116, relay on :21117"
    say "server ${CORTENDESK_SERVER_VERSION:-?}, key $CORTENDESK_PUBLIC_KEY"
else
    say "ready — listening on :$HTTP_PORT (ws bridge -> ${RUSTDESK_WS_HOST}:21118/21119)"
    # The key is public: the line says which one the application was given.
    say "ID server $ID_SERVER, key $CORTENDESK_PUBLIC_KEY"
fi
say "php-fpm $_fpm_max workers, nginx $NGINX_WORKER_CONNECTIONS connections per worker, $FD_LIMIT open files"

if [ -n "$NATIVE" ]; then
    write_service_environment
    exit 0
fi

# supervisord is PID 1 and receives the stop signal.
exec supervisord -c "$RUNTIME_DIR/supervisord.conf"
