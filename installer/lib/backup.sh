# shellcheck shell=bash
# Backups: create, verify, restore, schedule.
#
# An archive holds everything an installation cannot do without:
#   database/   the console database: an SQLite copy or an SQL dump
#   server/     key pair and peer database of the embedded ID server
#   secrets/    application key and server link secret
#   data/       uploaded client installers
#   config/     .env, Compose files, Caddyfile, state
#   tls/        the certificates Caddy obtained (when it runs)
# plus a manifest and SHA256SUMS of all of it. Encryption, when wanted, is
# done with age: a passphrase typed at the terminal, or the public key of a
# key pair whose private half stays elsewhere.

BACKUP_WORK=""     # temporary directory of the operation that runs
RESTORE_DIR=""     # where backup_verify unpacked and checked the archive
BACKUP_FILE=""     # path of the archive being verified or restored
MARIADB_CLIENT_IMAGE="mariadb:11.4"
CADDY_DATA_VOLUME="${MYTEL_PROJECT}_mytel-remote-caddy-data"

backup_work_dir() {
    [ -n "$BACKUP_WORK" ] && return 0
    BACKUP_WORK="$(mktemp -d "${TMPDIR:-/tmp}/mytel-remote-backup.XXXXXX")"
    chmod 700 "$BACKUP_WORK"
}

# Makes a backup in this shell, so that BACKUP_WORK is set here and the exit
# trap of the tool removes it, and leaves the path printed in BACKUP_MADE.
backup_make() {
    backup_work_dir
    backup_run > "$BACKUP_WORK/path" || return $?
    BACKUP_MADE=''
    IFS= read -r BACKUP_MADE < "$BACKUP_WORK/path" || true
    [ -n "$BACKUP_MADE" ] || return "$EXIT_ERROR"
}

# Runs the PHP helper in a throwaway container of the installed image: no
# network, as the unprivileged user, with paths mounted where the helper
# expects them (/data, /backup, /restore, /verify). The image's entry point is
# not run: nothing is set up or repaired by a backup or a restore test.
#   app_tool_run [docker run options...] -- arguments...
app_tool_run() {
    local -a extra=()
    while [ "${1:-}" != -- ]; do
        extra+=("$1")
        shift
    done
    shift
    dk run --rm --network none --user "$RUN_UID:$RUN_GID" --entrypoint php "${extra[@]}" "$(env_get MYTEL_REMOTE_IMAGE)" "$APP_TOOL_IN_IMAGE" "$@"
}

# A directory of the work area that the helper, which runs as the image's
# unprivileged user, may write into. Closed to everyone else; the files put
# there are given back to root afterwards (file_for_root).
work_dir_for_runtime_user() {
    mkdir -p "$1" && chmod 700 "$1" && chown "$RUN_UID:$RUN_GID" "$1"
}
file_for_root() { chown root:root "$1" && chmod 600 "$1"; }

# Prints the paths (relative to /data) that exist in the data volume. Fails
# when the volume cannot be read, so that a backup never silently lacks a part.
# The script in single quotes runs in the container: its variables are expanded
# there, by that shell, and not here.
# shellcheck disable=SC2016
data_list() {
    dk run --rm --network none --user "$RUN_UID:$RUN_GID" -v "$(data_mount):/data:ro" --entrypoint sh "$(env_get MYTEL_REMOTE_IMAGE)" \
        -c 'cd /data && for p in "$@"; do [ -e "$p" ] && printf "%s\n" "$p"; done; exit 0' sh "$@"
}

# Streams the given paths of the data volume as a tar archive on stdout.
data_tar() {
    dk run --rm --network none --user "$RUN_UID:$RUN_GID" -v "$(data_mount):/data:ro" --entrypoint tar "$(env_get MYTEL_REMOTE_IMAGE)" \
        -C /data -cf - "$@"
}

# data_list that refuses to go on when the volume cannot be read.
data_list_or_die() {
    data_list "$@" || die "$EXIT_ERROR" "the data volume could not be read; no backup was written."
}

# SQL dump of a MySQL or MariaDB console database. The password goes into the
# environment of the dumping process, never onto a command line.
#   database_dump HOST PORT USER PASSWORD NAME > file
database_dump() {
    if [ "$1" = db ] && [ "$(env_get MYTEL_REMOTE_DB)" = mariadb ]; then
        dc exec -T -e MYSQL_PWD="$4" db sh -c \
            'exec mariadb-dump --single-transaction --quick --no-tablespaces --default-character-set=utf8mb4 -h 127.0.0.1 -u "$1" "$2"' sh "$3" "$5"
    else
        dk image inspect "$MARIADB_CLIENT_IMAGE" >/dev/null 2>&1 || pull_image "$MARIADB_CLIENT_IMAGE"
        dk run --rm -e MYSQL_PWD="$4" "$MARIADB_CLIENT_IMAGE" \
            mariadb-dump --single-transaction --quick --no-tablespaces --default-character-set=utf8mb4 -h "$1" -P "$2" -u "$3" "$5"
    fi
}

backup_manifest_value() { sed -n "s/^$1=//p" "$RESTORE_DIR/manifest.txt" | head -n 1; }

# Creates one backup and prints its path on standard output (nothing else):
# a caller that reads the path uses the output as it is. Progress and errors
# go to standard error. Run it through backup_make. Settings: BACKUP_ENCRYPT
# (0|1), BACKUP_RECIPIENT (file of age public keys, or empty).
backup_run() {
    local image db work base file listed p
    require_installed
    docker_usable || die "$EXIT_DOCKER" "Docker does not answer."
    image="$(env_get MYTEL_REMOTE_IMAGE)"
    dk image inspect "$image" >/dev/null 2>&1 || die "$EXIT_DOCKER" "the image $image is not on this machine. Start the installation once ($BIN_PATH start) and run this again."
    db="$(env_get MYTEL_REMOTE_DB)"; [ -n "$db" ] || db=sqlite
    backup_work_dir
    work="$BACKUP_WORK"
    rm -rf "$work/backup" "$work/x"
    mkdir -p "$work/backup/database" "$work/backup/config" "$work/backup/data" "$work/backup/server" "$work/backup/secrets" "$work/x"
    printf 'Backing up MyTel Remote %s (database: %s).\n' "$(env_get MYTEL_REMOTE_VERSION)" "$db" >&2

    # --- database ---
    # The snapshots are made by the helper, which runs as the unprivileged
    # user: it writes into a directory of its own, and the file is given back
    # to root right after.
    case "$db" in
        sqlite)
            work_dir_for_runtime_user "$work/backup/database" || die "$EXIT_ERROR" "the work directory could not be made; no backup was written."
            app_tool_run -v "$(data_mount):/data" -v "$work/backup/database:/out" -- db-snapshot /data/console.sqlite /out/console.sqlite >/dev/null \
                || die "$EXIT_ERROR" "the console database could not be copied; no backup was written."
            file_for_root "$work/backup/database/console.sqlite"
            ;;
        mariadb | external)
            database_dump "$(env_get DB_HOST)" "$(env_get DB_PORT)" "$(env_get DB_USERNAME)" "$(env_get DB_PASSWORD)" "$(env_get DB_DATABASE)" \
                > "$work/backup/database/console.sql" || die "$EXIT_ERROR" "the database could not be dumped; no backup was written."
            grep -q 'Dump completed on' "$work/backup/database/console.sql" || die "$EXIT_ERROR" "the database dump did not finish; no backup was written."
            ;;
        *) die "$EXIT_CONFIG" "MYTEL_REMOTE_DB='$db' is not one of sqlite, mariadb, external." ;;
    esac

    # --- ID server, secrets, uploads ---
    if ! external_servers; then
        if [ -n "$(data_list_or_die rustdesk/db_v2.sqlite3)" ]; then
            work_dir_for_runtime_user "$work/backup/server" || die "$EXIT_ERROR" "the work directory could not be made; no backup was written."
            app_tool_run -v "$(data_mount):/data" -v "$work/backup/server:/out" -- db-snapshot /data/rustdesk/db_v2.sqlite3 /out/db_v2.sqlite3 >/dev/null \
                || die "$EXIT_ERROR" "the peer database could not be copied; no backup was written."
            file_for_root "$work/backup/server/db_v2.sqlite3"
        fi
        listed="$(data_list_or_die rustdesk/id_ed25519 rustdesk/id_ed25519.pub)"
        if [ -n "$listed" ]; then
            mkdir -p "$work/x"
            # shellcheck disable=SC2086
            data_tar $listed | tar -xf - -C "$work/x" --no-same-owner || die "$EXIT_ERROR" "the server keys could not be read; no backup was written."
            cp "$work/x/rustdesk/"* "$work/backup/server/"
        fi
    fi
    # Without these an installation cannot come back as itself: their absence
    # is not an empty part but a broken backup.
    listed="$(data_list_or_die .app_key .server_secret .initialized)"
    for p in .app_key .server_secret; do
        grep -qx "$p" <<<"$listed" || die "$EXIT_ERROR" "$p is missing from the data volume, so the installation never started completely (start it and run this again). No backup was written."
    done
    # shellcheck disable=SC2086
    data_tar $listed | tar -xf - -C "$work/backup/secrets" --no-same-owner || die "$EXIT_ERROR" "the application key and server secret could not be read; no backup was written."
    if [ -n "$(data_list_or_die downloads)" ]; then
        data_tar downloads | tar -xf - -C "$work/backup/data" --no-same-owner || die "$EXIT_ERROR" "the uploaded installers could not be read; no backup was written."
    fi
    rm -rf "$work/x"

    # --- configuration and certificates ---
    for p in .env state.env compose.files Caddyfile; do
        if [ -f "$INSTALL_DIR/$p" ]; then cp "$INSTALL_DIR/$p" "$work/backup/config/"; fi
    done
    for p in "$INSTALL_DIR"/compose*.yml; do
        if [ -f "$p" ]; then cp "$p" "$work/backup/config/"; fi
    done
    if dc config --services 2>/dev/null | grep -qx caddy; then
        mkdir -p "$work/backup/tls"
        dk run --rm --network none --user 0:0 -v "$CADDY_DATA_VOLUME:/tls:ro" --entrypoint tar "$image" -C /tls -cf - . 2>/dev/null \
            | tar -xf - -C "$work/backup/tls" --no-same-owner || warn "the certificates could not be copied; Caddy obtains new ones if ever needed."
    fi

    # --- manifest, checksums, archive ---
    {
        say 'format=1'
        say 'product=MyTel Remote'
        say "version=$(env_get MYTEL_REMOTE_VERSION)"
        say "image=$image"
        say "created=$(date -u +%Y-%m-%dT%H:%M:%SZ)"
        say "database=$db"
        say "tls=$(env_get MYTEL_REMOTE_TLS)"
        say "runtime_uid=$RUN_UID"
    } > "$work/backup/manifest.txt"
    # The list is written next to the tree it lists, and moved in once it is
    # complete: nothing reads the file that is being written.
    (cd "$work/backup" && find . -type f -print0 | LC_ALL=C sort -z | xargs -0 -r sha256sum) > "$work/SHA256SUMS"
    mv "$work/SHA256SUMS" "$work/backup/SHA256SUMS"
    base="mytel-remote-$(env_get MYTEL_REMOTE_VERSION)-$(date -u +%Y%m%dT%H%M%SZ)"
    mkdir -p "$BACKUP_DIR"
    chmod 700 "$BACKUP_DIR"
    (umask 077; tar -C "$work" -czf "$work/$base.tar.gz" backup)
    file="$BACKUP_DIR/$base.tar.gz"
    if [ "${BACKUP_ENCRYPT:-0}" = 1 ]; then
        backup_encrypt "$work/$base.tar.gz" "$file.age"
        file="$file.age"
    else
        mv "$work/$base.tar.gz" "$file"
    fi
    chmod 600 "$file"
    (cd "$BACKUP_DIR" && sha256sum "$(basename "$file")" > "$(basename "$file").sha256")
    chmod 600 "$file.sha256"
    rm -rf "$work/backup"
    printf '%s\n' "$file"
}

backup_encrypt() {
    local src="$1" dest="$2"
    command -v age >/dev/null 2>&1 || die "$EXIT_CONFIG" "age is needed for an encrypted backup (apt-get install age), or leave --encrypt out."
    if [ -n "${BACKUP_RECIPIENT:-}" ]; then
        [ -r "$BACKUP_RECIPIENT" ] || usage_error "cannot read the key file $BACKUP_RECIPIENT"
        # age-keygen prints "Public key: age1...". The file is accepted as it
        # comes, with that prefix or without: only the keys themselves are
        # passed on, one per line.
        recipients="$(grep -o -E 'age1[0-9a-z]+' "$BACKUP_RECIPIENT" | sort -u | tr '\n' ' ')"
        [ -n "$recipients" ] || usage_error "no age public key (a value that begins with age1) was found in $BACKUP_RECIPIENT"
        # shellcheck disable=SC2086
        printf '%s\n' $recipients | age -R - -o "$dest" "$src" || die "$EXIT_ERROR" "encryption failed; no backup was written."
    else
        { : </dev/tty; } 2>/dev/null || die "$EXIT_USAGE" "the passphrase of an encrypted backup is typed at a terminal, and there is none. Use --recipient-key FILE instead (docs/BACKUP_RESTORE.md)."
        say "Choose the passphrase of this backup. It is asked twice and is not stored anywhere;"
        say "whoever has the file and the passphrase can read everything in it."
        age -p -o "$dest" "$src" || die "$EXIT_ERROR" "encryption failed; no backup was written."
    fi
    rm -f "$src"
}

backup_decrypt() {
    local src="$1" dest="$2"
    command -v age >/dev/null 2>&1 || die "$EXIT_CONFIG" "age is needed to read an encrypted backup: apt-get install age"
    if [ -n "${BACKUP_IDENTITY:-}" ]; then
        [ -r "$BACKUP_IDENTITY" ] || usage_error "cannot read the key file $BACKUP_IDENTITY"
        age -d -i "$BACKUP_IDENTITY" -o "$dest" "$src" 2>/dev/null || die "$EXIT_CHECKSUM" "the backup could not be decrypted with that key."
    else
        say "Passphrase of the backup:"
        age -d -o "$dest" "$src" 2>/dev/null || die "$EXIT_CHECKSUM" "the backup could not be decrypted with that passphrase."
    fi
}

# Keeps the newest KEEP backups and removes older ones: only files this tool
# named, in its own directory.
backup_prune() {
    local keep="$1" name
    [ "${keep:-0}" -gt 0 ] || return 0
    # Newest first by modification time: a rollback can put an older version
    # into a newer file name, so the name is no measure of age. Only the files
    # this tool named are candidates; the time is printed with the fractions of
    # a second, since two backups can be made within one.
    find "$BACKUP_DIR" -maxdepth 1 -type f \( -name 'mytel-remote-*.tar.gz' -o -name 'mytel-remote-*.tar.gz.age' \) -printf '%T@ %f\n' 2>/dev/null \
        | LC_ALL=C sort -rn | cut -d' ' -f2- | tail -n "+$((keep + 1))" | while read -r name; do
            rm -f -- "$BACKUP_DIR/$name" "$BACKUP_DIR/$name.sha256"
            say "Removed an old backup: $name"
        done
}

# Opens a backup in the temporary directory, checks it, and tests that it can
# be used: its checksums, and an integrity check of every SQLite database it
# holds (or a completeness check of its SQL dump). Sets RESTORE_DIR and
# BACKUP_FILE. Settings: BACKUP_IDENTITY (age private key file, or empty).
backup_verify() {
    local file="$1" plain="" count db type name
    [ -f "$file" ] || usage_error "there is no backup at $file"
    BACKUP_FILE="$(readlink -f "$file")"
    file="$BACKUP_FILE"
    backup_work_dir
    if [ -f "$file.sha256" ]; then
        (cd "$(dirname "$file")" && sha256sum --status -c "$(basename "$file").sha256") ||
            die "$EXIT_CHECKSUM" "$(basename "$file") does not match its checksum file: the backup is damaged. Do not use it."
        say "Checksum of the archive: ok"
    else
        warn "there is no checksum file next to $(basename "$file"); only the checksums inside the archive can be checked."
    fi
    plain="$file"
    if [ "${file##*.}" = age ]; then
        plain="$BACKUP_WORK/decrypted.tar.gz"
        backup_decrypt "$file" "$plain"
    fi
    tar -tzf "$plain" >/dev/null 2>&1 || die "$EXIT_CHECKSUM" "$(basename "$file") is not a readable backup archive.$(
        case "$(basename "$file")" in
            *-backup-*.tar*) printf ' It has the name of a backup the console makes itself on its backup page; those are put back from there, and this tool reads the ones it wrote itself.' ;;
            *) printf '' ;;
        esac)"
    # A backup is input like any other: nothing in it may point outside the
    # directory it is unpacked into, and it may contain no link at all.
    while read -r type name; do
        case "$type" in
            - | d) ;;
            *) die "$EXIT_CHECKSUM" "the archive holds a link or a special file ('$name'); refusing it." ;;
        esac
        case "/$name/" in
            "/"/* | *"/../"*) die "$EXIT_CHECKSUM" "the archive holds a path outside itself ('$name'); refusing it." ;;
        esac
    done < <(tar -tvzf "$plain" | awk '{ print substr($1, 1, 1), $NF }')
    rm -rf "$BACKUP_WORK/backup"
    tar -xzf "$plain" -C "$BACKUP_WORK" --no-same-owner --no-same-permissions || die "$EXIT_CHECKSUM" "the archive could not be unpacked: it is damaged."
    RESTORE_DIR="$BACKUP_WORK/backup"
    [ -f "$RESTORE_DIR/manifest.txt" ] && [ -f "$RESTORE_DIR/SHA256SUMS" ] || die "$EXIT_CHECKSUM" "this is not a MyTel Remote backup (its manifest or checksums are missing)."
    (cd "$RESTORE_DIR" && sha256sum --quiet -c SHA256SUMS) || die "$EXIT_CHECKSUM" "files inside the archive do not match their checksums: the backup is damaged."
    count="$(wc -l < "$RESTORE_DIR/SHA256SUMS")"
    say "Checksums of the $count files inside it: ok"

    # --- restore test, here in the temporary directory ---
    db="$(backup_manifest_value database)"
    case "$db" in
        sqlite)
            # The helper reads as the unprivileged user, so it gets a copy of
            # its own of the database files (the work area is root's alone).
            work_dir_for_runtime_user "$BACKUP_WORK/check" || die "$EXIT_ERROR" "the work directory could not be made."
            mkdir -p "$BACKUP_WORK/check/console" "$BACKUP_WORK/check/server"
            if ! cp "$RESTORE_DIR/database/console.sqlite" "$BACKUP_WORK/check/console/" \
                || ! chown -R "$RUN_UID:$RUN_GID" "$BACKUP_WORK/check"; then
                die "$EXIT_ERROR" "the database of the backup could not be read for the test."
            fi
            set -- /check/console/console.sqlite
            if [ -f "$RESTORE_DIR/server/db_v2.sqlite3" ]; then
                if ! cp "$RESTORE_DIR/server/db_v2.sqlite3" "$BACKUP_WORK/check/server/" \
                    || ! chown "$RUN_UID:$RUN_GID" "$BACKUP_WORK/check/server/db_v2.sqlite3"; then
                    die "$EXIT_ERROR" "the peer database of the backup could not be read for the test."
                fi
                set -- "$@" /check/server/db_v2.sqlite3
            fi
            app_tool_run -v "$BACKUP_WORK/check:/check" -- integrity-check "$@" >/dev/null \
                || die "$EXIT_CHECKSUM" "a database in the backup did not pass SQLite's integrity check."
            rm -rf "$BACKUP_WORK/check"
            say "Databases in the backup: SQLite integrity check passed"
            ;;
        mariadb | external)
            grep -q 'Dump completed on' "$RESTORE_DIR/database/console.sql" || die "$EXIT_CHECKSUM" "the SQL dump in the backup is not complete."
            say "Console database in the backup: SQL dump complete"
            ;;
        *) die "$EXIT_CHECKSUM" "the backup names an unknown kind of database ('$db')." ;;
    esac
    say "The backup can be restored."
}

# Waits until a service's container reports healthy.
wait_service_healthy() {
    local service="$1" timeout="${2:-120}" waited=0 status
    while :; do
        status="$(dk container inspect --format '{{.State.Health.Status}}' "$(ctr "$service")" 2>/dev/null || echo missing)"
        [ "$status" = healthy ] && return 0
        [ "$waited" -lt "$timeout" ] || return 1
        sleep 3
        waited=$((waited + 3))
    done
}

# Puts an installation back from a verified backup (backup_verify has run and
# set RESTORE_DIR and BACKUP_WORK). The data that is replaced is not deleted:
# it is moved aside, inside the data volume. RESTORE_CONFIG=1 also puts the
# settings back.
backup_restore() {
    local image data aside dir p
    require_installed
    image="$(env_get MYTEL_REMOTE_IMAGE)"
    data="$(data_mount)"
    aside=".before-restore-$(date -u +%Y%m%dT%H%M%SZ)"
    dc stop || die "$EXIT_ERROR" "the stack could not be stopped; nothing was restored."
    # One helper container does the whole move, as one step: the current data
    # aside, then the files of the backup in their place. The script in single
    # quotes runs in the container: its variables are expanded there, by that
    # shell, and not here.
    # shellcheck disable=SC2016
    dk run --rm --network none --user 0:0 -v "$data:/data" -v "$RESTORE_DIR:/restore:ro" --entrypoint sh "$image" -c '
        set -eu
        cd /data
        mkdir -m 700 "/data/$1"
        for p in console.sqlite console.sqlite-wal console.sqlite-shm rustdesk downloads .app_key .server_secret .initialized; do
            if [ -e "$p" ]; then mv -f "$p" "/data/$1/"; fi
        done
        mkdir -p rustdesk downloads
        if [ -d /restore/server ]; then cp -R /restore/server/. /data/rustdesk/; fi
        if [ -d /restore/secrets ]; then cp -R /restore/secrets/. /data/; fi
        if [ -d /restore/data ]; then cp -R /restore/data/. /data/; fi
        if [ -f /restore/database/console.sqlite ]; then cp /restore/database/console.sqlite /data/console.sqlite; fi
        chown -R '"$RUN_UID:$RUN_GID"' /data
    ' sh "$aside" || die "$EXIT_ERROR" "restoring the files failed. The previous data is kept in $aside inside the data volume."
    if [ -f "$RESTORE_DIR/database/console.sql" ]; then
        database_import || die "$EXIT_ERROR" "restoring the database failed. Nothing of the database was deleted: the dump made before the restore and $aside remain."
    fi
    if [ -d "$RESTORE_DIR/tls" ] && [ -n "$(ls -A "$RESTORE_DIR/tls" 2>/dev/null)" ]; then
        dk run --rm --network none --user 0:0 -v "$CADDY_DATA_VOLUME:/tls" -v "$RESTORE_DIR/tls:/restore:ro" --entrypoint sh "$image" \
            -c 'mkdir -p /tls && cp -R /restore/. /tls/' >/dev/null 2>&1 || warn "the certificates could not be put back; Caddy obtains new ones."
    fi
    if [ "${RESTORE_CONFIG:-0}" = 1 ]; then
        dir="$INSTALL_DIR/previous/restore-$(date -u +%Y%m%dT%H%M%SZ)"
        mkdir -p "$dir"
        for p in .env state.env compose.files compose.yml compose.mariadb.yml compose.tls.yml compose.external-server.yml compose.custom.yml Caddyfile; do
            if [ -f "$INSTALL_DIR/$p" ]; then cp -a "$INSTALL_DIR/$p" "$dir/"; fi
            if [ -f "$RESTORE_DIR/config/$p" ]; then
                cp "$RESTORE_DIR/config/$p" "$INSTALL_DIR/$p.new" && mv -f "$INSTALL_DIR/$p.new" "$INSTALL_DIR/$p"
            fi
        done
        # The image stays the one installed here: the one of the backup may no
        # longer exist on this machine.
        env_set MYTEL_REMOTE_IMAGE "$image"
        env_set MYTEL_REMOTE_VERSION "$(state_get MYTEL_REMOTE_INSTALLED_VERSION)"
        chmod 600 "$(env_file)"
        say "Settings were put back from the backup; the image in use ($image) was kept."
        validate_settings
    fi
    say "Starting MyTel Remote from the restored data."
    note_unkept_environment
    dc up -d --remove-orphans || die "$EXIT_ERROR" "the stack did not start after the restore. Previous data: $aside inside the data volume."
    wait_healthy || die "$EXIT_ERROR" "the console did not become healthy after the restore. Run '$BIN_PATH doctor'. Previous data: $aside inside the data volume."
    say
    say "Restored the backup of $(backup_manifest_value created) (version $(backup_manifest_value version))."
    say "   The data that was replaced is kept in $aside inside the data volume."
    say "   Delete it once the restored installation has been checked."
}

# Imports the SQL dump of a verified backup into the console database.
database_import() {
    local name
    name="$(env_get DB_DATABASE)"
    if [ "$(env_get MYTEL_REMOTE_DB)" = mariadb ]; then
        dc up -d db || return 1
        wait_service_healthy db 180 || return 1
        # The application's user keeps its rights on the database, so the
        # database is dropped and created again under the same name.
        dc exec -T -e MYSQL_PWD="$(env_get MYTEL_REMOTE_DB_ROOT_PASSWORD)" db sh -c 'exec mariadb -u root' \
            <<< "DROP DATABASE IF EXISTS \`$name\`; CREATE DATABASE \`$name\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || return 1
        dc exec -T -e MYSQL_PWD="$(env_get DB_PASSWORD)" db sh -c 'exec mariadb -u "$1" "$2"' sh "$(env_get DB_USERNAME)" "$name" \
            < "$RESTORE_DIR/database/console.sql"
    else
        dk image inspect "$MARIADB_CLIENT_IMAGE" >/dev/null 2>&1 || dk pull --quiet "$MARIADB_CLIENT_IMAGE" || return 1
        dk run --rm -i -e MYSQL_PWD="$(env_get DB_PASSWORD)" "$MARIADB_CLIENT_IMAGE" \
            mariadb -h "$(env_get DB_HOST)" -P "$(env_get DB_PORT)" -u "$(env_get DB_USERNAME)" "$name" < "$RESTORE_DIR/database/console.sql"
    fi
}

# The time of day of the schedule: of the right shape, and a time of day. A time of
# the right shape that is none (25:00, 12:71) is refused before any unit file is
# written: systemd refused it later, and two unit files stayed on the disk (DEF-084).
backup_check_time() {
    local time="${BACKUP_TIME:-02:30}"
    printf '%s' "$time" | grep -Eq '^[0-9]{1,2}:[0-9]{2}$' || usage_error "--daily takes a time such as 02:30"
    if [ "$((10#${time%%:*}))" -gt 23 ] || [ "$((10#${time##*:}))" -gt 59 ]; then
        usage_error "--daily takes a time of day from 00:00 to 23:59, not $time"
    fi
}

# Installs or removes the daily backup timer. mode: on|off. Settings:
# BACKUP_TIME (HH:MM), BACKUP_KEEP, BACKUP_RECIPIENT.
backup_schedule() {
    # The options are kept in one string, not in an array: an empty array cannot be
    # expanded under `set -u` by every shell the kit runs on.
    local mode="$1" unit=/etc/systemd/system/mytel-remote-backup time="${BACKUP_TIME:-02:30}"
    local schedule_options=''
    backup_check_time
    [ -z "${BACKUP_KEEP:-}" ] || schedule_options="$schedule_options --keep $BACKUP_KEEP"
    if [ -n "${BACKUP_RECIPIENT:-}" ]; then
        [ -r "$BACKUP_RECIPIENT" ] || usage_error "cannot read the key file $BACKUP_RECIPIENT"
        schedule_options="$schedule_options --recipient-key $(readlink -f "$BACKUP_RECIPIENT")"
    fi
    # What another scheduler has to run to get the same backups.
    local elsewhere="$BIN_PATH backup --scheduled$schedule_options"
    command -v systemctl >/dev/null 2>&1 || die "$EXIT_CONFIG" "systemd is needed for a scheduled backup and systemctl was not found. Schedule this command with another scheduler instead: $elsewhere"
    systemd_running || die "$EXIT_CONFIG" "systemd is not running here, so no timer can be installed. Schedule this command with the scheduler of this system instead: $elsewhere"
    if [ "$mode" = off ]; then
        systemctl disable --now mytel-remote-backup.timer >/dev/null 2>&1 || true
        rm -f "$unit.timer" "$unit.service"
        systemctl daemon-reload
        say "The scheduled backup was removed."
        return 0
    fi
    cat > "$unit.service" <<EOF
[Unit]
Description=MyTel Remote backup
Requires=docker.service
After=docker.service

[Service]
Type=oneshot
ExecStart=$BIN_PATH backup --scheduled$schedule_options
Nice=10
IOSchedulingClass=idle
EOF
    cat > "$unit.timer" <<EOF
[Unit]
Description=Daily MyTel Remote backup

[Timer]
OnCalendar=*-*-* $time:00
RandomizedDelaySec=20m
Persistent=true

[Install]
WantedBy=timers.target
EOF
    systemctl daemon-reload
    if ! systemctl enable --now mytel-remote-backup.timer >/dev/null 2>&1; then
        # The two files were written a moment ago; a timer that cannot be enabled
        # would stay on the disk as a unit that never runs.
        rm -f "$unit.timer" "$unit.service"
        systemctl daemon-reload
        die "$EXIT_ERROR" "the timer could not be enabled, so no backup is scheduled now. Its unit files were removed; nothing was left behind."
    fi
    say "A backup is made every day around $time."
    systemctl list-timers mytel-remote-backup.timer --no-pager 2>/dev/null | sed -n '2p' | sed 's/^/   Next run: /'
}
