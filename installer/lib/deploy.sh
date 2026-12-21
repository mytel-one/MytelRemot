# shellcheck shell=bash
# Installing and changing the deployment. Used by the quick installer and by
# `mytel-remote update` and `mytel-remote rollback`.

# Read by the other libraries that are sourced with this one (backup, doctor).
# shellcheck disable=SC2034
APP_TOOL_IN_IMAGE=/opt/mytel-remote/cli/lib/app-tool.php
# Paths inside the image (under /opt/mytel-remote) that are taken out of it.
STAGE_PATHS="cli/mytel-remote cli/lib/app-tool.php cli/lib/common.sh"
# Where the files of the image being installed are put; removed when done.
STAGE_DIR=""
STARTUP_TIMEOUT=300

# True when the installation points at its own ID or relay server.
external_servers() { [ -n "$(env_get MYTEL_REMOTE_ID_SERVER)" ] || [ -n "$(env_get MYTEL_REMOTE_RELAY_SERVER)" ]; }

# Compose files of a deployment, in the order they are applied.
compose_files_for() {
    local db="$1" tls="$2" external="$3"
    say compose.yml
    [ "$db" != mariadb ] || say compose.mariadb.yml
    [ "$tls" != builtin ] || say compose.tls.yml
    [ "$external" != 1 ] || say compose.external-server.yml
    return 0
}

# Refuses settings that cannot work, with the reason. Also used by doctor and
# by the installer, before the installation is complete (so it needs only .env).
validate_settings() {
    local tls db domain v problem
    [ -f "$(env_file)" ] || die "$EXIT_CONFIG" "$(env_file) does not exist."
    tls="$(env_get MYTEL_REMOTE_TLS)"; [ -n "$tls" ] || tls=none
    db="$(env_get MYTEL_REMOTE_DB)"; [ -n "$db" ] || db=sqlite
    domain="$(env_get MYTEL_REMOTE_DOMAIN)"
    case "$tls" in none | builtin | proxy) ;; *) die "$EXIT_CONFIG" "MYTEL_REMOTE_TLS='$tls' is not one of none, builtin, proxy." ;; esac
    case "$db" in sqlite | mariadb | external) ;; *) die "$EXIT_CONFIG" "MYTEL_REMOTE_DB='$db' is not one of sqlite, mariadb, external." ;; esac
    if [ "$tls" = builtin ] && [ -z "$domain" ]; then
        die "$EXIT_CONFIG" "MYTEL_REMOTE_TLS=builtin needs MYTEL_REMOTE_DOMAIN: a certificate cannot be issued for a bare address."
    fi
    if external_servers; then
        [ -n "$(env_get MYTEL_REMOTE_ID_SERVER)" ] && [ -n "$(env_get MYTEL_REMOTE_RELAY_SERVER)" ] ||
            die "$EXIT_CONFIG" "set both MYTEL_REMOTE_ID_SERVER and MYTEL_REMOTE_RELAY_SERVER to use your own servers, or neither."
        [ -n "$(env_get MYTEL_REMOTE_SERVER_PUBLIC_KEY)" ] || [ -n "$(env_get CORTENDESK_PUBLIC_KEY)" ] ||
            die "$EXIT_CONFIG" "MYTEL_REMOTE_ID_SERVER is set: MYTEL_REMOTE_SERVER_PUBLIC_KEY must then hold the public key of that ID server (the line of its id_ed25519.pub, in .env)."
    fi
    if [ "$db" != sqlite ]; then
        for v in DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD; do
            [ -n "$(env_get "$v")" ] || die "$EXIT_CONFIG" "$v must be set in .env when MYTEL_REMOTE_DB is $db."
        done
        if [ "$db" = external ]; then
            [ "$(env_get DB_HOST)" != db ] || die "$EXIT_CONFIG" "MYTEL_REMOTE_DB=external but DB_HOST is 'db', the name of the private database service. Use MYTEL_REMOTE_DB=mariadb, or the address of your server."
        fi
    fi
    if [ "$db" = mariadb ]; then
        [ -n "$(env_get MYTEL_REMOTE_DB_ROOT_PASSWORD)" ] || die "$EXIT_CONFIG" "MYTEL_REMOTE_DB_ROOT_PASSWORD must be set in .env when MYTEL_REMOTE_DB is mariadb."
    fi
    problem="$(password_problem "$(env_get MYTEL_REMOTE_ADMIN_PASSWORD)")"
    [ -z "$problem" ] || die "$EXIT_CONFIG" "MYTEL_REMOTE_ADMIN_PASSWORD does not satisfy the password policy: $problem."
}

# Where the data is kept, as it is given to Docker: a host directory or the
# name of this project's volume.
data_mount() {
    local dir
    dir="$(env_get MYTEL_REMOTE_DATA_DIR)"
    case "$dir" in
        '' | mytel-remote-data) printf '%s_mytel-remote-data' "$MYTEL_PROJECT" ;;
        /*) printf '%s' "$dir" ;;
        *) printf '%s_%s' "$MYTEL_PROJECT" "$dir" ;;
    esac
}

# Copies the deployment files and the command line tool out of an image into
# STAGE_DIR.
stage_image() {
    local image="$1" f
    [ -z "$STAGE_DIR" ] || rm -rf "$STAGE_DIR"
    STAGE_DIR="$(mktemp -d "${TMPDIR:-/tmp}/mytel-remote-stage.XXXXXX")"
    dk run --rm --network none --user "$RUN_UID:$RUN_GID" --entrypoint tar "$image" -C /opt/mytel-remote -cf - . |
        tar -xf - -C "$STAGE_DIR" || die "$EXIT_DOCKER" "could not read the deployment files from $image."
    for f in $DEPLOY_FILES; do
        [ -f "$STAGE_DIR/deploy/$f" ] || die "$EXIT_DOCKER" "$image is not a MyTel Remote image of version $MYTEL_PRODUCT_VERSION or later: 'deploy/$f' is missing inside it."
    done
    for f in $STAGE_PATHS; do
        [ -f "$STAGE_DIR/$f" ] || die "$EXIT_DOCKER" "$image is not a MyTel Remote image of version $MYTEL_PRODUCT_VERSION or later: '$f' is missing inside it."
    done
}

# Prints the version of an image, or nothing: its version label, written the
# way a version is named here (the "v" a tag may carry is not part of it).
image_version() {
    local version
    version="$(dk image inspect --format "{{ index .Config.Labels \"org.opencontainers.image.version\" }}" "$1" 2>/dev/null || true)"
    printf '%s' "${version#v}"
}

# Makes sure the image is on this machine. One that is there is used as it is
# and not downloaded again: an image that was loaded from a file (the offline
# way of docs/DEPLOYMENT.md) has no registry to come from, and what was loaded
# is what was verified. `mytel-remote update` is how a newer one comes.
pull_image() {
    local image="$1"
    if dk image inspect "$image" >/dev/null 2>&1; then
        note "The image $image is on this machine already."
        return 0
    fi
    say "Downloading the image $image."
    dk pull --quiet "$image" || die "$EXIT_NETWORK" "could not download $image. Check that the address is right and that the registry can be reached, then run this again. Without Internet access, load the image from its file first (docs/DEPLOYMENT.md)."
}

# Copies a file into place by a rename, so nothing is ever seen half written.
install_file() {
    local src="$1" dest="$2" mode="${3:-0644}"
    mkdir -p "$(dirname "$dest")"
    if ! { cp "$src" "$dest.new" && chmod "$mode" "$dest.new" && mv -f "$dest.new" "$dest"; }; then
        die "$EXIT_ERROR" "could not write $dest."
    fi
}

# Prints what replacing the installed deployment files would change.
show_file_changes() {
    local staged="$1" f changes
    [ -f "$(env_file)" ] || return 0
    for f in $DEPLOY_FILES; do
        [ -f "$INSTALL_DIR/$f" ] || continue
        cmp -s "$staged/deploy/$f" "$INSTALL_DIR/$f" && continue
        changes="$(diff -u "$INSTALL_DIR/$f" "$staged/deploy/$f" | sed '1,2d' | grep -E '^[+-]' || true)"
        say "   $f changes:"
        head -n 60 <<<"$changes" | cut -c1-110 | sed 's/^/      /'
        [ "$(wc -l <<<"$changes")" -le 60 ] || say '      ...'
    done
}

install_deployment_files() {
    local staged="$1" f
    mkdir -p "$INSTALL_DIR/previous"
    for f in $DEPLOY_FILES; do
        if [ -f "$INSTALL_DIR/$f" ] && ! cmp -s "$staged/deploy/$f" "$INSTALL_DIR/$f"; then
            cp -a "$INSTALL_DIR/$f" "$INSTALL_DIR/previous/$f"
        fi
        install_file "$staged/deploy/$f" "$INSTALL_DIR/$f" 0644
    done
}

install_cli() {
    local staged="$1" f
    for f in "$staged"/cli/lib/*; do
        [ -f "$f" ] && install_file "$f" "$LIB_DIR/$(basename "$f")" 0644
    done
    install_file "$staged/cli/mytel-remote" "$BIN_PATH" 0755
}

# Waits until the console container reports healthy.
wait_healthy() {
    local timeout="${1:-$STARTUP_TIMEOUT}" waited=0 status
    while :; do
        status="$(dk container inspect --format '{{.State.Health.Status}}' "$(ctr app)" 2>/dev/null || echo missing)"
        [ "$status" = healthy ] && return 0
        [ "$waited" -lt "$timeout" ] || return 1
        case "$status" in
            exited | dead) sleep 4; return 1 ;;
        esac
        sleep 4
        waited=$((waited + 4))
    done
}

# Never fails: it is shown on the way to an error message.
show_recent_logs() {
    say "Last lines of the console container's log:"
    { dk container logs --tail 30 "$(ctr app)" 2>&1 || true; } | tail -n 30 | cut -c1-160 | sed 's/^/   /'
    return 0
}

console_url() {
    local tls domain port
    tls="$(env_get MYTEL_REMOTE_TLS)"; [ -n "$tls" ] || tls=none
    domain="$(env_get MYTEL_REMOTE_DOMAIN)"
    port="$(env_get MYTEL_REMOTE_HTTP_PORT)"; [ -n "$port" ] || port=8080
    if [ -n "$domain" ]; then
        if [ "$tls" = none ]; then
            [ "$port" = 80 ] || domain="$domain:$port"
            say "http://$domain"
        else
            say "https://$domain"
        fi
    elif [ -n "$(env_get MYTEL_REMOTE_PUBLIC_IPV4)" ]; then
        say "http://$(env_get MYTEL_REMOTE_PUBLIC_IPV4):$port"
    else
        say "http://<address of this host>:$port"
    fi
}

# Where the administrator's password can be found when it could not be shown.
password_retrieval_hint() {
    note "It is kept in $(env_file) (readable by root only):"
    note "    grep '^MYTEL_REMOTE_ADMIN_PASSWORD=' $(env_file)"
}

# --db external on a new installation: the connection comes from the
# environment of the installer (DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME,
# DB_PASSWORD) and is stored in .env like the other settings. The installer
# has checked that the values are there.
database_settings_from_environment() {
    env_set DB_HOST "$DB_HOST"
    env_set DB_PORT "${DB_PORT:-3306}"
    env_set DB_DATABASE "$DB_DATABASE"
    env_set DB_USERNAME "$DB_USERNAME"
    env_set DB_PASSWORD "$DB_PASSWORD"
}

# Names that begin like a setting but are not one: what the bootstrap and the
# installer read from their environment, and what the tool records in state.env
# (docs/DEPLOYMENT.md, "Settings of the deployment"). The third kind, the paths
# the tests move, is told by its prefix: MYTEL_REMOTE_CLI_*.
NOT_SETTINGS='MYTEL_REMOTE_BOOTSTRAP_VERSION MYTEL_REMOTE_RELEASES_URL MYTEL_REMOTE_INSTALL_SHA256 MYTEL_REMOTE_INSTALLED_VERSION MYTEL_REMOTE_INSTALLED_AT MYTEL_REMOTE_UPDATED_AT MYTEL_REMOTE_PREVIOUS_IMAGE'

# Says before the stack is started which exported variables this start is given
# and the installer does not keep (DEFECT_REGISTER.md, DEF-022).
#
# Why: Compose reads an exported variable before the same key in .env. An
# exported MYTEL_REMOTE_HSTS=on is what the Caddy container is made with, and
# it stays in that container until the container is made again: at the next
# start of the stack by the tool it comes from .env, where it never was, and
# the setting is gone. Measured with the Compose files of this repository and
# Compose 5.8.1 (`docker compose config`): an exported MYTEL_REMOTE_IMAGE is
# the image that runs, an exported MYTEL_REMOTE_DATA_DIR is the directory that
# is mounted, and an exported DB_PORT= replaces the port the file holds.
#
# What is named: a variable in the environment of this command (only an
# exported one reaches the engine; `env` prints what a child process is given,
# sorted here because GNU env does not) whose name is that of a setting,
# MYTEL_REMOTE_* or DB_*, and whose value is not the value of that key in .env.
# A missing key is an empty value, as it is to Compose's ${VAR:-} and ${VAR:?},
# so an exported empty value is named only where the file holds a value.
#
# Not named, on purpose:
#   - What the installer persists itself. This is compared after env_set, so a
#     variable it writes with the value it holds agrees with the file. That is
#     the connection of an external database on a new installation: --db
#     external is the one case where the installer takes settings from its
#     environment (DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD) and
#     writes them into .env as they are (the port as 3306 when none is given).
#     MYTEL_REMOTE_VERSION and MYTEL_REMOTE_IMAGE are assigned by install.sh
#     before anything reads them, so an exported one carries the installer's
#     own value from then on, which is what is written. The tool replaces
#     neither: in update and rollback an exported MYTEL_REMOTE_IMAGE that is
#     not the image being switched to is named, as it must be, since it is the
#     image Compose would run. Anything else that is exported with the value
#     the file holds is not named either: this start and the next are the same.
#   - A variable that is set but not exported: the engine never sees it.
#   - NOT_SETTINGS and MYTEL_REMOTE_CLI_*: not settings, .env is not their
#     place, and no Compose file reads them. The tests export the latter and
#     the bootstrap exports MYTEL_REMOTE_INSTALL_SHA256, so the note must not
#     sound for them on a normal run.
#
# Named:
#   - An exported value the file does not hold, such as MYTEL_REMOTE_HSTS. The
#     installer reads no setting from its environment but the five of the
#     external database, so every other one is a second source that lasts one
#     start.
#   - MYTEL_REMOTE_ADMIN_PASSWORD with another value than the one written: the
#     installer does not read it (it writes the password of the file, or a
#     generated one, and shows that), while compose.yml passes the exported one
#     on and the entry point hands it to the application, which would create
#     the first administrator with it.
#   - MYTEL_REMOTE_DATA_DIR: the directory comes from --data-dir only; the
#     exported value would be mounted instead.
#   - DB_* on an existing installation: .env is left as it is there, so an
#     exported DB_HOST (a name many a host has in its environment for something
#     else) would be what the console connects to for this start.
#
# Never a value: a password can be among them (MYTEL_REMOTE_ADMIN_PASSWORD,
# DB_PASSWORD, MYTEL_REMOTE_DB_ROOT_PASSWORD). Never fails: it is called on the
# way to a start.
note_unkept_environment() {
    local name missing='' differing=''
    while IFS= read -r name; do
        case "$name" in MYTEL_REMOTE_CLI_*) continue ;; esac
        case " $NOT_SETTINGS " in *" $name "*) continue ;; esac
        # A line of a value that holds a line break can look like a variable
        # (env prints it as a line of its own): one that is not set is not.
        [ -n "${!name+x}" ] || continue
        [ "${!name}" = "$(env_get "$name")" ] && continue
        if env_has "$name"; then differing="$differing $name"; else missing="$missing $name"; fi
    done < <(env | LC_ALL=C sed -n -E 's/^((MYTEL_REMOTE_|DB_)[A-Z0-9_]+)=.*/\1/p' | LC_ALL=C sort)
    [ -n "$missing$differing" ] || return 0
    note "Exported in the environment of this command, and not kept by it:"
    [ -z "$missing" ] || note "   not in .env:$missing"
    [ -z "$differing" ] || note "   another value than in .env:$differing"
    note "Compose reads an exported value before .env, so it is in effect for this start only;"
    note "the next start of the stack takes .env again. A setting belongs in $(env_file)."
    note "Put it there, then run: $BIN_PATH start"
    return 0
}

# Installs or upgrades the deployment from the PLAN_* settings. The settings
# are the installer's options; on an existing installation .env and the data
# are kept, and only what the options explicitly change is touched.
mr_deploy() {
    local image="$PLAN_IMAGE" db="$PLAN_DB" tls="$PLAN_TLS" version="$PLAN_VERSION"
    local existing=0 external=0 password='' staged generated=0 docker_root f
    local current_db current_data
    [ -f "$(env_file)" ] && existing=1

    # --- host ---
    pf_architecture
    pf_distribution
    docker_root="$(dk info --format '{{.DockerRootDir}}' 2>/dev/null || true)"
    pf_check_disk "$INSTALL_DIR" "$PLAN_DATA_DIR" "${docker_root:-/var/lib/docker}"
    pf_check_memory

    # --- what is there, and what cannot change ---
    say
    if [ -f "$(env_file)" ]; then
        existing=1
        current_db="$(env_get MYTEL_REMOTE_DB)"; [ -n "$current_db" ] || current_db=sqlite
        [ "$current_db" = "$db" ] || die "$EXIT_CONFIG" "this installation uses MYTEL_REMOTE_DB=$current_db; the installer cannot change the database type (the data would not follow). See docs/BACKUP_RESTORE.md for moving data to another database."
        current_data="$(env_get MYTEL_REMOTE_DATA_DIR)"
        if [ -n "$current_data" ] && [ "$current_data" != "$PLAN_DATA_DIR" ]; then
            die "$EXIT_CONFIG" "this installation keeps its data in $current_data; the installer cannot move it. To move the data: stop the stack, copy the directory, and change MYTEL_REMOTE_DATA_DIR in .env."
        fi
    fi
    if [ "$PLAN_DRY_RUN" = 1 ]; then
        docker_usable || warn "Docker is not usable on this host; without --dry-run it would be installed from download.docker.com."
        say
        if [ "$existing" = 1 ]; then
            say "MyTel Remote is already installed in $INSTALL_DIR. A real run keeps .env and the data and would change:"
        else
            say "Dry run: installing MyTel Remote $version in $INSTALL_DIR."
        fi
        say "   database:  $db"
        say "   TLS:       $tls${PLAN_DOMAIN:+, name $(lower_ascii "$PLAN_DOMAIN"))}"
        say "   data:      $PLAN_DATA_DIR"
        say "   web port:  $PLAN_HTTP_PORT"
        if [ -z "$PLAN_DOMAIN" ] && [ "$tls" != builtin ]; then
            say "   address:   ${PLAN_IPV4:-none found; desktop and mobile apps need one (--public-ipv4)}"
        fi
        say
        say "Dry run: nothing was changed. Without --dry-run the image would be downloaded and the stack started."
        return 0
    fi
    pf_ensure_docker
    pf_check_ports "$tls" "$PLAN_HTTP_PORT" 0

    # --- image: the version is the one the image itself carries ---
    pull_image "$image"
    f="$(image_version "$image")"
    if [ -n "$f" ] && [ "$f" != "$version" ]; then
        if [ "$PLAN_IMAGE_GIVEN" = 1 ]; then
            warn "$image reports version $f, not $version; going with the image's own version."
            version="$f"
        else
            die "$EXIT_DOCKER" "the image $image reports version $f, not $version. It was not installed; nothing was changed."
        fi
    fi
    [ -n "$f" ] || warn "the image does not carry a version label."
    stage_image "$image"

    # --- what the change is ---
    say
    if [ "$existing" = 1 ]; then
        say "MyTel Remote is already installed in $INSTALL_DIR. This keeps .env and the data."
        say "   version:   $(env_get MYTEL_REMOTE_VERSION) -> $version"
        say "   image:     $(env_get MYTEL_REMOTE_IMAGE) -> $image"
        show_file_changes "$STAGE_DIR"
    else
        say "Installing MyTel Remote $version in $INSTALL_DIR."
    fi
    say "   database:  $db"
    say "   TLS:       $tls${PLAN_DOMAIN:+, name $(lower_ascii "$PLAN_DOMAIN")}"
    say "   data:      $PLAN_DATA_DIR"
    say "   web port:  $PLAN_HTTP_PORT"

    # --- administrator password ---
    # The application creates the administrator account when it first starts on
    # an empty database, from these two settings. Once the account exists the
    # password in .env has no effect on it any more, so it is never replaced
    # here: an account's password is changed with "mytel-remote reset-password".
    if [ -n "$PLAN_PASSWORD_FILE" ]; then
        if [ "$existing" = 1 ] && [ -n "$(env_get MYTEL_REMOTE_ADMIN_PASSWORD)" ]; then
            note "The administrator account already exists, so the password file was not used."
            note "To change the password of an account: $BIN_PATH reset-password USER"
        else
            [ -r "$PLAN_PASSWORD_FILE" ] || usage_error "cannot read the password file $PLAN_PASSWORD_FILE"
            password="$(head -n 1 "$PLAN_PASSWORD_FILE")"
        fi
    elif [ "$existing" = 0 ] || [ -z "$(env_get MYTEL_REMOTE_ADMIN_PASSWORD)" ]; then
        password="$(new_password)"
        generated=1
    fi
    if [ "$generated" = 0 ] && [ -n "$password" ]; then
        f="$(password_problem "$password")"
        [ -z "$f" ] || usage_error "the password in $PLAN_PASSWORD_FILE cannot be used: $f"
    fi

    # --- .env: written on a new installation, edited key by key on an existing one ---
    if [ "$existing" = 0 ]; then
        mkdir -p "$INSTALL_DIR"
        (umask 077; : > "$(env_file)")
    fi
    env_set MYTEL_REMOTE_VERSION "$version"
    env_set MYTEL_REMOTE_IMAGE "$image"
    if [ "$existing" = 0 ]; then
        env_set MYTEL_REMOTE_DOMAIN "$(lower_ascii "$PLAN_DOMAIN")"
        env_set MYTEL_REMOTE_PUBLIC_IPV4 "${PLAN_IPV4:-}"
        env_set MYTEL_REMOTE_DB "$db"
        env_set MYTEL_REMOTE_TLS "$tls"
        env_set MYTEL_REMOTE_HTTP_PORT "$PLAN_HTTP_PORT"
        env_set MYTEL_REMOTE_DATA_DIR "$PLAN_DATA_DIR"
        env_set MYTEL_REMOTE_ADMIN_USERNAME "$PLAN_ADMIN_USER"
        case "$db" in
            mariadb)
                env_set DB_HOST db
                env_set DB_PORT 3306
                env_set DB_DATABASE mytel_remote
                env_set DB_USERNAME mytel
                env_set DB_PASSWORD "$(new_password)"
                env_set MYTEL_REMOTE_DB_ROOT_PASSWORD "$(new_password)"
                ;;
            external) database_settings_from_environment ;;
        esac
    elif [ "$PLAN_TLS_GIVEN" = 1 ] || [ "$PLAN_PORT_GIVEN" = 1 ] || [ "$PLAN_DOMAIN_GIVEN" = 1 ] || [ "${PLAN_IPV4_GIVEN:-0}" = 1 ]; then
        env_set MYTEL_REMOTE_TLS "$tls"
        env_set MYTEL_REMOTE_HTTP_PORT "$PLAN_HTTP_PORT"
        env_set MYTEL_REMOTE_DOMAIN "$(lower_ascii "$PLAN_DOMAIN")"
        [ "${PLAN_IPV4_GIVEN:-0}" = 0 ] || env_set MYTEL_REMOTE_PUBLIC_IPV4 "${PLAN_IPV4:-}"
    fi
    if [ -n "$password" ]; then
        env_set MYTEL_REMOTE_ADMIN_USERNAME "$PLAN_ADMIN_USER"
        env_set MYTEL_REMOTE_ADMIN_PASSWORD "$password"
    fi
    validate_settings
    if external_servers; then external=1; fi

    # --- files and tool ---
    install_deployment_files "$STAGE_DIR"
    compose_files_for "$db" "$tls" "$external" > "$(compose_files_file)"
    install_cli "$STAGE_DIR"
    mkdir -p "$PLAN_DATA_DIR" && chmod 711 "$PLAN_DATA_DIR"

    # --- start ---
    # .env is complete here: what is exported and differs from it is said now.
    note_unkept_environment
    say "Starting MyTel Remote."
    dc up -d --remove-orphans || die "$EXIT_ERROR" "the stack could not be started."$'\n'"$(show_recent_logs)"
    if wait_healthy; then
        say "The console is up and healthy."
    else
        show_recent_logs
        die "$EXIT_ERROR" "the console did not become healthy in time. Check the log above and run: $BIN_PATH doctor"
    fi
    state_set MYTEL_REMOTE_INSTALLED_VERSION "$version"
    state_set MYTEL_REMOTE_INSTALLED_AT "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
    rm -rf "$STAGE_DIR"; STAGE_DIR=""

    # --- summary ---
    say
    say "MyTel Remote $version is installed."
    say "   Console:   $(console_url)"
    say "   Data:      $PLAN_DATA_DIR"
    [ "$tls" = builtin ] || {
        say "   Web port:  $PLAN_HTTP_PORT"
    }
    [ "$tls" = builtin ] || note "The console is served over plain HTTP. Put it behind a reverse proxy with TLS (MYTEL_REMOTE_TLS=proxy), or reinstall with --tls builtin and a domain name."
    [ "$tls" != builtin ] || note "The certificate is being obtained for $(env_get MYTEL_REMOTE_DOMAIN); the first start of HTTPS can take a minute or two."
    if [ -z "$(env_get MYTEL_REMOTE_DOMAIN)" ] && [ -n "$(env_get MYTEL_REMOTE_PUBLIC_IPV4)" ] && ipv4_private "$(env_get MYTEL_REMOTE_PUBLIC_IPV4)"; then
        note "Desktop and mobile apps reach the servers at $(env_get MYTEL_REMOTE_PUBLIC_IPV4), the address of this machine on its network."
        note "Clients that come from outside it (through address translation or a port forward) need MYTEL_REMOTE_PUBLIC_IPV4 in .env set to the public address, then: $BIN_PATH restart"
    fi
    say "   Administrator: $(env_get MYTEL_REMOTE_ADMIN_USERNAME)"
    if [ "$generated" = 1 ]; then
        if reveal "$password"; then :; else
            note "The administrator password was generated but not printed: there is no terminal to print it on."
            password_retrieval_hint
        fi
        note "(the line above is the administrator password, shown this once)"
    elif [ "$existing" = 0 ] || [ -n "$password" ]; then
        note "The password you supplied is the administrator's."
    fi
    say
    say "Manage the installation with: $BIN_PATH status|doctor|backup|update|help"
    say "Documentation and support: https://mytel.one"
}

# True when the proxy of the built-in TLS runs another Caddyfile than the installed one.
# Compose makes a container again when its definition changed, not when a file mounted
# into it did, and the mount keeps the file the container started with: the installer
# puts a new one in place by a rename, which leaves the old one mounted. Caddy reads its
# configuration when it starts, so such a proxy serves the old one until it is made again.
proxy_on_old_file() {
    local mounted
    [ -f "$INSTALL_DIR/Caddyfile" ] || return 1
    [ "$(dk container inspect -f '{{.State.Running}}' mytel-remote-caddy 2>/dev/null || true)" = true ] || return 1
    # The wrapper of the tool answers "container exec" only, as "container inspect" above.
    # When the file cannot be read, nothing says the proxy is on another one.
    mounted="$(dk container exec mytel-remote-caddy cat /etc/caddy/Caddyfile 2>/dev/null)" || return 1
    [ "$mounted" = "$(cat "$INSTALL_DIR/Caddyfile")" ] && return 1
    return 0
}

# Replaces the running image by another one (update, rollback): back up, pull,
# show what changes, switch, wait. PREVIOUS_IMAGE always names the image to
# fall back to.
switch_image() {
    local version="$1" image="$2" current label running wanted
    require_installed
    validate_settings
    current="$(env_get MYTEL_REMOTE_IMAGE)"
    [ -n "$current" ] || die "$EXIT_CONFIG" "MYTEL_REMOTE_IMAGE is not set in .env."
    if [ "$image" = "$current" ]; then
        # (DEF-094) A name that moves, such as "main", can stand for another
        # image than the one running. The name is fetched and the two images
        # compared; the image running is then kept by its digest, so that the
        # rollback goes back to it and not to whatever the name will mean then.
        dk pull --quiet "$image" >/dev/null 2>&1 || true
        running="$(dk container inspect --format '{{.Image}}' "$(ctr app)" 2>/dev/null || true)"
        wanted="$(dk image inspect --format '{{.Id}}' "$image" 2>/dev/null || true)"
        if [ -z "$running" ] || [ -z "$wanted" ] || [ "$running" = "$wanted" ]; then
            say "The installation already uses $image."
            return 0
        fi
        say "The name $image now stands for another image than the one running; the installation moves to it."
        current="$(dk image inspect --format '{{index .RepoDigests 0}}' "$running" 2>/dev/null || true)"
        if [ -z "$current" ]; then
            # An image built here or loaded from a file has no repository digest. It is kept
            # under a name of its own, so that the rollback finds this image and not whatever
            # the name that moved will mean then.
            current="$MYTEL_PROJECT-previous:$(printf '%s' "${running#sha256:}" | tail -c 12)"
            # The error of the tool is kept: a refusal of dk must not vanish with it.
            if ! output="$(dk image tag "$running" "$current" 2>&1)"; then
                die "$EXIT_DOCKER" "the image that runs ($running) has no repository digest and could not be kept under a name of its own. Nothing was changed.${output:+ ($output)}"
            fi
            say "   The image that runs has no repository digest; it is kept as $current."
        fi
    fi
    say "Backing up before the change."
    backup_make || die "$EXIT_ERROR" "the backup did not succeed, so nothing was changed."
    say "   Backup written: $BACKUP_MADE"
    pull_image "$image"
    label="$(image_version "$image")"
    # A version of "unknown" takes the image's own.
    if [ -n "$label" ] && [ "$label" != "$version" ] && [ "$version" != unknown ]; then
        die "$EXIT_DOCKER" "the image $image reports version $label, not $version. Nothing was changed."
    fi
    [ -z "$label" ] || version="$label"
    stage_image "$image"
    say "Switching from $(env_get MYTEL_REMOTE_VERSION) ($current) to $version ($image)."
    show_file_changes "$STAGE_DIR"
    state_set MYTEL_REMOTE_PREVIOUS_IMAGE "$current"
    env_set MYTEL_REMOTE_IMAGE "$image"
    env_set MYTEL_REMOTE_VERSION "$version"
    install_deployment_files "$STAGE_DIR"
    install_cli "$STAGE_DIR"
    note_unkept_environment
    dc up -d --remove-orphans || die "$EXIT_ERROR" "the stack did not start with $image. Run '$BIN_PATH rollback' to go back to $current."
    if proxy_on_old_file; then
        say "   The proxy of the built-in TLS runs another Caddyfile than the installed one: it is made again."
        dc up -d --no-deps --force-recreate caddy >/dev/null 2>&1 || die "$EXIT_ERROR" "the proxy did not start with the installed Caddyfile. Run '$BIN_PATH rollback' to go back to $current."
    fi
    if ! wait_healthy; then
        show_recent_logs
        die "$EXIT_ERROR" "the console did not become healthy with $version. Run '$BIN_PATH rollback' to go back to $current."
    fi
    state_set MYTEL_REMOTE_INSTALLED_VERSION "$version"
    state_set MYTEL_REMOTE_UPDATED_AT "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
    rm -rf "$STAGE_DIR"; STAGE_DIR=""
    say
    say "MyTel Remote $version is running."
    say "   To go back to the previous image: $BIN_PATH rollback"
}
