# shellcheck shell=bash
# Installing and changing the deployment. Used by the quick installer and by
# `mytel-remote update` and `mytel-remote rollback`.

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

# Refuses settings that cannot work, with the reason. Also used by doctor.
validate_settings() {
    local tls db domain ext=0 v problem
    require_installed
    tls="$(env_get MYTEL_REMOTE_TLS)"; [ -n "$tls" ] || tls=none
    db="$(env_get MYTEL_REMOTE_DB)"; [ -n "$db" ] || db=sqlite
    domain="$(env_get MYTEL_REMOTE_DOMAIN)"
    case "$tls" in none | builtin | proxy) ;; *) die "$EXIT_CONFIG" "MYTEL_REMOTE_TLS='$tls' is not one of none, builtin, proxy." ;; esac
    case "$db" in sqlite | mariadb | external) ;; *) die "$EXIT_CONFIG" "MYTEL_REMOTE_DB='$db' is not one of sqlite, mariadb, external." ;; esac
    if [ "$tls" = builtin ] && [ -z "$domain" ]; then
        die "$EXIT_CONFIG" "MYTEL_REMOTE_TLS=builtin needs MYTEL_REMOTE_DOMAIN: a certificate cannot be issued for a bare address."
    fi
    if external_servers; then
        ext=1
        [ -n "$(env_get MYTEL_REMOTE_ID_SERVER)" ] && [ -n "$(env_get MYTEL_REMOTE_RELAY_SERVER)" ] ||
            die "$EXIT_CONFIG" "set both MYTEL_REMOTE_ID_SERVER and MYTEL_REMOTE_RELAY_SERVER to use your own servers, or neither."
        [ -n "$(env_get CORTENDESK_PUBLIC_KEY)" ] ||
            die "$EXIT_CONFIG" "MYTEL_REMOTE_ID_SERVER is set: CORTENDESK_PUBLIC_KEY must then hold the public key of that ID server (put it in .env)."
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
    rm -rf "${STAGE_DIR:?}"
    STAGE_DIR="$(mktemp -d "${TMPDIR:-/tmp}/mytel-remote-stage.XXXXXX")"
    dk run --rm --network none --user "$RUN_UID:$RUN_GID" --entrypoint tar "$image" -C /opt/mytel-remote -cf - . |
        tar -xf - -C "$STAGE_DIR" || die "$EXIT_DOCKER" "could not read the deployment files from $image."
    for f in $DEPLOY_FILES $STAGE_PATHS; do
        [ -f "$STAGE_DIR/$f" ] || die "$EXIT_DOCKER" "$image is not a MyTel Remote image of version $MYTEL_PRODUCT_VERSION or later: '$f' is missing inside it."
    done
}

image_version() { dk image inspect --format "{{ index .Config.Labels \"org.opencontainers.image.version\" }}" "$1" 2>/dev/null; }

pull_image() {
    local image="$1"
    say "Downloading the image $image."
    dk pull --quiet "$image" || die "$EXIT_NETWORK" "could not download $image. Check that the address is right and that the registry can be reached, then run this again."
}

# Copies a file into place by a rename, so nothing is ever seen half written.
install_file() {
    local src="$1" dest="$2" mode="${3:-0644}"
    mkdir -p "$(dirname "$dest")"
    cp "$src" "$dest.new" && chmod "$mode" "$dest.new" && mv -f "$dest.new" "$dest"
}

# Prints what replacing the installed deployment files would change.
show_file_changes() {
    local staged="$1" f changes
    [ -f "$(env_file)" ] || return 0
    for f in $DEPLOY_FILES; do
        [ -f "$INSTALL_DIR/$f" ] || continue
        cmp -s "$staged/deploy/$f" "$INSTALL_DIR/$f" && continue
        changes="$(diff -u "$INSTALL_DIR/$f" "$staged/deploy/$f" | sed '1,2d' | grep -E '^[+-]')"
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

show_recent_logs() {
    say "Last lines of the console container's log:"
    dk container logs --tail 30 "$(ctr app)" 2>&1 | tail -n 30 | cut -c1-160 | sed 's/^/   /'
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
    docker_root="$(docker info --format '{{.DockerRootDir}}' 2>/dev/null || true)"
    pf_check_disk "$INSTALL_DIR" "$PLAN_DATA_DIR" "${docker_root:-/var/lib/docker}"
    pf_check_memory

    # --- what the change is ---
    say
    if [ -f "$(env_file)" ]; then
        existing=1
        say "MyTel Remote is already installed in $INSTALL_DIR. This keeps .env and the data."
        current_db="$(env_get MYTEL_REMOTE_DB)"; [ -n "$current_db" ] || current_db=sqlite
        [ "$current_db" = "$db" ] || die "$EXIT_CONFIG" "this installation uses MYTEL_REMOTE_DB=$current_db; the installer cannot change the database type (the data would not follow). See docs/BACKUP_RESTORE.md for moving data to another database."
        current_data="$(env_get MYTEL_REMOTE_DATA_DIR)"
        if [ -n "$current_data" ] && [ "$current_data" != "$PLAN_DATA_DIR" ]; then
            die "$EXIT_CONFIG" "this installation keeps its data in $current_data; the installer cannot move it. To move the data: stop the stack, copy the directory, and change MYTEL_REMOTE_DATA_DIR in .env."
        fi
        say "   version:   $(env_get MYTEL_REMOTE_VERSION) -> $version"
        say "   image:     $(env_get MYTEL_REMOTE_IMAGE) -> $image"
    else
        say "Installing MyTel Remote $version in $INSTALL_DIR."
    fi
    say "   database:  $db"
    say "   TLS:       $tls${PLAN_DOMAIN:+, name $(printf '%s' "$PLAN_DOMAIN" | tr 'A-Z' 'a-z')}"
    say "   data:      $PLAN_DATA_DIR"
    say "   web port:  $PLAN_HTTP_PORT"
    if [ "$PLAN_DRY_RUN" = 1 ]; then
        docker_usable || warn "Docker is not usable on this host; without --dry-run it would be installed from download.docker.com."
        say
        say "Dry run: nothing was changed. Without --dry-run the image would be downloaded and the stack started."
        return 0
    fi
    pf_ensure_docker
    pf_check_ports "$tls" "$PLAN_HTTP_PORT" 0

    # --- image ---
    pull_image "$image"
    f="$(image_version "$image")"
    if [ -n "$f" ] && [ "$f" != "$version" ]; then
        if [ -n "$PLAN_IMAGE_GIVEN" ]; then
            warn "$image reports version $f, not $version; going with the image's own version."
            version="$f"
        else
            die "$EXIT_DOCKER" "the image $image reports version $f, not $version. It was not installed; nothing was changed."
        fi
    fi
    [ -n "$f" ] || warn "the image does not carry a version label."
    stage_image "$image"
    if [ "$existing" = 1 ]; then
        show_file_changes "$STAGE_DIR"
    fi

    # --- administrator password ---
    if [ -n "$PLAN_PASSWORD_FILE" ]; then
        [ -r "$PLAN_PASSWORD_FILE" ] || usage_error "cannot read the password file $PLAN_PASSWORD_FILE"
        password="$(head -n 1 "$PLAN_PASSWORD_FILE")"
    elif [ "$existing" = 0 ] || [ -z "$(env_get MYTEL_REMOTE_ADMIN_PASSWORD)" ]; then
        password="$(new_password)"
        generated=1
    fi
    if [ "$generated" = 0 ] && [ -n "$PLAN_PASSWORD_FILE" ]; then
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
        env_set MYTEL_REMOTE_DOMAIN "$(printf '%s' "$PLAN_DOMAIN" | tr 'A-Z' 'a-z')"
        env_set MYTEL_REMOTE_DB "$db"
        env_set MYTEL_REMOTE_TLS "$tls"
        env_set MYTEL_REMOTE_HTTP_PORT "$PLAN_HTTP_PORT"
        env_set MYTEL_REMOTE_DATA_DIR "$PLAN_DATA_DIR"
        env_set MYTEL_REMOTE_ADMIN_USERNAME "$PLAN_ADMIN_USER"
        [ "$db" != mariadb ] || {
            env_set DB_HOST db
            env_set DB_PORT 3306
            env_set DB_DATABASE mytel_remote
            env_set DB_USERNAME mytel
            env_set DB_PASSWORD "$(new_password)"
            env_set MYTEL_REMOTE_DB_ROOT_PASSWORD "$(new_password)"
        }
    elif [ "$PLAN_TLS_GIVEN" = 1 ] || [ "$PLAN_PORT_GIVEN" = 1 ] || [ "$PLAN_DOMAIN_GIVEN" = 1 ]; then
        env_set MYTEL_REMOTE_TLS "$tls"
        env_set MYTEL_REMOTE_HTTP_PORT "$PLAN_HTTP_PORT"
        env_set MYTEL_REMOTE_DOMAIN "$(printf '%s' "$PLAN_DOMAIN" | tr 'A-Z' 'a-z')"
    fi
    if [ -n "$password" ]; then
        env_set MYTEL_REMOTE_ADMIN_USERNAME "$PLAN_ADMIN_USER"
        env_set MYTEL_REMOTE_ADMIN_PASSWORD "$password"
    fi
    if [ "$db" = external ] && [ -z "$(env_get DB_PASSWORD)" ] && [ "$existing" = 0 ]; then
        warn "MYTEL_REMOTE_DB=external needs the connection to your database. Put DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in $(env_file) (see $INSTALL_DIR/.env.example) and run this again."
    fi
    validate_settings
    external_servers && external=1

    # --- files and tool ---
    install_deployment_files "$STAGE_DIR"
    compose_files_for "$db" "$tls" "$external" > "$(compose_files_file)"
    install_cli "$STAGE_DIR"
    mkdir -p "$PLAN_DATA_DIR" && chmod 711 "$PLAN_DATA_DIR"

    # --- start ---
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
    rm -rf "${STAGE_DIR:?}"; STAGE_DIR=""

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
}

# Replaces the running image by another one (update, rollback): back up, pull,
# show what changes, switch, wait. PREVIOUS_IMAGE always names the image to
# fall back to.
switch_image() {
    local version="$1" image="$2" current label
    require_installed
    validate_settings
    current="$(env_get MYTEL_REMOTE_IMAGE)"
    [ -n "$current" ] || die "$EXIT_CONFIG" "MYTEL_REMOTE_IMAGE is not set in .env."
    if [ "$image" = "$current" ]; then
        say "The installation already uses $image."
        return 0
    fi
    say "Backing up before the change."
    backup_run || die "$EXIT_ERROR" "the backup did not succeed, so nothing was changed."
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
    dc up -d --remove-orphans || die "$EXIT_ERROR" "the stack did not start with $image. Run '$BIN_PATH rollback' to go back to $current."
    if ! wait_healthy; then
        show_recent_logs
        die "$EXIT_ERROR" "the console did not become healthy with $version. Run '$BIN_PATH rollback' to go back to $current."
    fi
    state_set MYTEL_REMOTE_INSTALLED_VERSION "$version"
    state_set MYTEL_REMOTE_UPDATED_AT "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
    rm -rf "${STAGE_DIR:?}"; STAGE_DIR=""
    say
    say "MyTel Remote $version is running."
    say "   To go back to the previous image: $BIN_PATH rollback"
}
