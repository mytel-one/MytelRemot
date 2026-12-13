#!/usr/bin/env bash
# End to end: the installer and the mytel-remote tool on a real engine.
# Started by scripts/dev/test-installer.sh inside a container that is the
# "host" (Debian 12, with the Docker command line of the machine that started
# it). Everything the product needs is installed, used and removed for real.
#
# Environment: E2E_IMAGE (the image to install), E2E_SHARED (a directory this
# container and the host of the engine have at the same path), E2E_CONSOLE_HOST
# (where the ports of the engine's host are reached from here; 127.0.0.1 for a
# local engine), DOCKER_HOST as for any Docker command line, TESTS_DIR.
#
# The engine resolves the path of every bind mount on its own host, so the
# installation, the data, the backups and the temporary files of the test are
# under E2E_SHARED (through the variables with which a test moves the tool,
# and --data-dir) instead of the product's default paths: nothing of the
# machine itself is touched. Their content is what matters here, not where
# the product puts it by default.
#
# What the test prints holds no password: it reads them where the product
# keeps them and only says whether they work. At the end it proves that, by
# looking for each of them in everything it printed.
set -u
. "${TESTS_DIR:?}/lib.sh"
: "${E2E_IMAGE:?the image to install}"
: "${E2E_SHARED:?the directory this container and the engine host share}"
E2E_CONSOLE_HOST="${E2E_CONSOLE_HOST:-127.0.0.1}"
SHARED="$E2E_SHARED"
export TMPDIR="$SHARED/tmp"
export MYTEL_REMOTE_CLI_INSTALL_DIR="$SHARED/opt"
export MYTEL_REMOTE_CLI_LIB_DIR="$SHARED/opt/lib"
export MYTEL_REMOTE_CLI_BACKUP_DIR="$SHARED/backups"
T_WORK="$(mktemp -d "$TMPDIR/mytel-remote-e2e.XXXXXX")"
export T_WORK
MR=/usr/local/bin/mytel-remote
INSTALL_DIR="$MYTEL_REMOTE_CLI_INSTALL_DIR"
# The name contains the product's, as the purge of the tool requires.
DATA="$SHARED/mytel-remote-data"
BACKUPS="$MYTEL_REMOTE_CLI_BACKUP_DIR"
KEEP=mytel-remote-e2e:keep
SRC="$TESTS_DIR/../.."
# installer OPTIONS: the installer, with the data directory of this test.
installer() { bash "$SRC/installer/install.sh" --data-dir "$DATA" "$@"; }

# Everything printed is kept as well, for the last check.
exec > >(tee "$T_WORK/output.log") 2>&1
export T_WORK
SEEN_SECRETS="$T_WORK/secrets"
: > "$SEEN_SECRETS"; chmod 600 "$SEEN_SECRETS"
# secret VALUE: to be looked for in the output at the end (never printed here).
secret() { printf '%s\n' "$1" >> "$SEEN_SECRETS"; }
# t_same "what" ACTUAL EXPECTED: equal or not; the values are never printed.
t_same() {
    t_count
    if [ "$2" = "$3" ]; then t_pass "$1"; else t_fail "$1" "the two values differ (lengths ${#2} and ${#3})"; fi
}
# t_nonempty "what" VALUE: a value that is a secret was found (not printed).
t_nonempty() {
    t_count
    if [ "${#2}" -ge 12 ]; then t_pass "$1"; else t_fail "$1" "nothing was found (length ${#2})"; fi
}

env_value() { sed -n "s/^$1=//p" "$INSTALL_DIR/.env" | head -n 1 | sed -e "s/^'//" -e "s/'\$//"; }
compose_ps() { docker ps -a --filter 'label=com.docker.compose.project=mytel-remote' --format '{{.Names}} {{.Status}}' | sort; }
app_state() { docker container inspect --format '{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' mytel-remote-app 2>/dev/null || echo missing; }
# Prints the status code of a request (more curl options may come before the address).
http_code() { curl -s -o /dev/null -w '%{http_code}' --max-time 20 "$@"; }
console() { printf 'http://%s:8080%s' "$E2E_CONSOLE_HOST" "$1"; }
# The stylesheets and scripts a page links, as paths (the page may write them
# as full addresses).
linked_assets() {
    curl -s --max-time 20 "$1" | grep -o -E '(href|src)="[^"]+\.(css|js)(\?[^"]*)?"' \
        | sed -E 's#^[a-z]+="(https?://[^/"]+)?(/[^"?]+)(\?[^"]*)?"$#\2#' | sort -u
}
# How many of them the console does not serve as a stylesheet or a script. A
# page can answer 200 and still be unusable: an image once lacked its whole
# directory of front-end libraries, and only the page was asked (DEF-019).
assets_bad() {
    local path line bad=0
    while read -r path; do
        [ -n "$path" ] || continue
        line="$(curl -s -o /dev/null -w '%{http_code} %{content_type}' --max-time 20 "$(console "$path")")"
        case "$line" in
            '200 text/css'* | '200 application/javascript'* | '200 text/javascript'*) ;;
            *) bad=$((bad + 1)); echo "      not served: $line  $path" ;;
        esac
    done < <(linked_assets "$(console "$1")")
    echo "$bad"
}
# The uninstall removes the image of the installation; the test keeps a second
# name for it and puts the first back before every installation.
ensure_image() { docker image inspect "$E2E_IMAGE" >/dev/null 2>&1 || docker tag "$KEEP" "$E2E_IMAGE"; }
# A WebSocket upgrade request to the console's bridge: 101 when it is taken.
# The handshake needs a key: sixteen random bytes, base64. It is made when due;
# no key stands written in this file.
ws_key() { head -c 16 /dev/urandom | base64 | tr -d '\n'; }
ws_code() { http_code --http1.1 --max-time 5 -H 'Connection: Upgrade' -H 'Upgrade: websocket' -H 'Sec-WebSocket-Version: 13' -H "Sec-WebSocket-Key: $(ws_key)" "$@"; }
# True when the login page answers 200 over HTTPS again: Caddy needs a moment
# after a start has made it again. Gives up after a minute.
tls_answers() {
    local attempt
    for ((attempt = 1; attempt <= 30; attempt++)); do
        [ "$(http_code "${tls[@]}" https://remote.example.com/login)" = 200 ] && return 0
        sleep 2
    done
    return 1
}

# 0 when the console lets the account in, 1 when it does not, 2 when it could
# not be asked. A wrong password is counted by the console's own throttle,
# so it is tried once only.
login_ok() {
    local jar="$T_WORK/jar" token headers code location
    rm -f "$jar"
    token="$(curl -s -c "$jar" -b "$jar" --max-time 20 "$(console /login)" | grep -o -E 'name="_token" value="[^"]+"' | head -n 1 | sed -E 's/.*value="([^"]+)"/\1/')"
    [ -n "$token" ] || return 2
    headers="$(curl -s -o /dev/null -D - -c "$jar" -b "$jar" --max-time 20 -X POST "$(console /login)" \
        --data-urlencode "_token=$token" --data-urlencode "username=$1" --data-urlencode "password=$2" | tr -d '\r')"
    code="$(printf '%s\n' "$headers" | head -n 1 | awk '{ print $2 }')"
    location="$(printf '%s\n' "$headers" | grep -i -E '^location:' | head -n 1 | sed -E 's#^location: *https?://[^/]+##I')"
    if [ "$code" = 302 ] && [ "$location" != '/login' ]; then return 0; fi
    return 1
}
# t_signs_in "what" PASSWORD
t_signs_in() { t_eq "$1" "$(login_ok admin "$2"; echo $?)" 0; }

# The host ports a container publishes ("8080", "21116/udp"); default: the console.
published_ports() {
    docker port "${1:-mytel-remote-app}" 2>/dev/null | awk -F' -> ' '{ n = split($2, a, ":"); print a[n], $1 }' \
        | awk '{ print ($2 ~ /udp/ ? $1 "/udp" : $1) }' | sort -u | tr '\n' ' '
}

# How many of the paths exist (a glob that matches nothing is none).
count_existing() {
    local n=0 p
    for p in "$@"; do [ -e "$p" ] && n=$((n + 1)); done
    echo "$n"
}
# How many entries a directory has, hidden ones included (0 when it is not there).
count_entries() {
    local n=0 f
    for f in "$1"/* "$1"/.[!.]* "$1"/..?*; do [ -e "$f" ] && n=$((n + 1)); done
    echo "$n"
}
# The backups in a directory: the archives, plain or encrypted, without their
# checksum files.
count_backups() { count_existing "$1"/*.tar.gz "$1"/*.tar.gz.age; }

# Things of other projects, and one that merely looks like this one. Nothing
# the tool does may change them.
UNRELATED="$T_WORK/unrelated"
# Prints a difference when something of them changed.
others_fingerprint() {
    {
        for c in other-project-web mytel-remote-test-app; do
            docker container inspect --format '{{.Id}} {{.State.Status}} {{.State.StartedAt}}' "$c" 2>/dev/null || echo "$c missing"
        done
        docker volume inspect --format '{{.Name}}' other-project-data 2>/dev/null || echo 'volume missing'
        docker network inspect --format '{{.Id}} {{.Name}}' other-project-net 2>/dev/null || echo 'network missing'
    } > "$UNRELATED.new"
    if cmp -s "$UNRELATED" "$UNRELATED.new"; then return 0; fi
    diff "$UNRELATED" "$UNRELATED.new" | sed -E 's/^/      /'
    return 1
}
others_baseline() { others_fingerprint >/dev/null 2>&1 || true; cp "$UNRELATED.new" "$UNRELATED"; }
# t_others "what": the other projects are as they were.
t_others() { t_count; if others_fingerprint; then t_pass "$1: nothing of another project was touched"; else t_fail "$1: something of another project was touched"; fi; }

cleanup() {
    docker rm -f other-project-web mytel-remote-test-app >/dev/null 2>&1
    docker volume rm other-project-data >/dev/null 2>&1
    docker network rm other-project-net >/dev/null 2>&1
    docker image rm mytel-remote-e2e:newer >/dev/null 2>&1
    # The last test purges, which removes the name of the image: put it back,
    # so that the engine is as the next run expects it.
    ensure_image
    rm -rf "$T_WORK"
}
trap cleanup EXIT

t_group "what belongs to other projects"
docker tag "$E2E_IMAGE" "$KEEP" 2>/dev/null
docker rm -f other-project-web mytel-remote-test-app >/dev/null 2>&1
docker volume rm other-project-data >/dev/null 2>&1
docker network rm other-project-net >/dev/null 2>&1
t_ok "a network of another project" docker network create other-project-net
t_ok "a volume of another project" docker volume create other-project-data
t_ok "a container of another project (from the same image)" docker run -d --name other-project-web --network other-project-net --entrypoint sh "$E2E_IMAGE" -c 'sleep infinity'
t_ok "a container whose name merely begins like this project's" docker run -d --name mytel-remote-test-app --entrypoint sh "$E2E_IMAGE" -c 'sleep infinity'
others_baseline

t_group "1. a fresh installation (SQLite, plain HTTP, a generated password)"
ensure_image
out="$(installer --yes --image "$E2E_IMAGE" </dev/null 2>&1)"
rc=$?
password="$(env_value MYTEL_REMOTE_ADMIN_PASSWORD)"
secret "$password"
t_eq "exit code" "$rc" 0
printf '%s\n' "$out" | sed -E 's/^/      /' | head -n 40
t_has "reports the installation" "$out" "is installed"
t_lacks "nothing is exported to it, so nothing is named as not kept" "$out" "not in .env:"
t_has "the password was generated and not printed" "$out" "generated but not printed"
t_has "how to get it" "$out" "MYTEL_REMOTE_ADMIN_PASSWORD="
t_count
if [ -n "$password" ] && ! grep -qF -- "$password" <<<"$out"; then t_pass "the password is nowhere in the output"; else t_fail "the password is nowhere in the output"; fi
t_same "a password was generated" "$(printf '%s' "$password" | sed -E 's/^[A-Za-z0-9]{20}$/ok/')" ok
t_eq ".env is for root only" "$(stat -c %a "$INSTALL_DIR/.env")" 600
t_eq "the tool is installed" "$(test -x "$MR" && echo yes)" yes
t_eq "the data directory is closed to others" "$(stat -c %a "$DATA")" 711
t_ok "the tool starts" "$MR" version
t_rc "status" 0 try "$MR" status
printf '%s\n' "$T_OUT" | sed -E 's/^/      /'
t_rc "health" 0 try "$MR" health
printf '%s\n' "$T_OUT" | sed -E 's/^/      /'
t_rc "doctor" 0 try "$MR" doctor
printf '%s\n' "$T_OUT" | sed -E 's/^/      /'
t_rc "config" 0 try "$MR" config
t_count
if [ -z "$password" ] || grep -qF -- "$password" <<<"$T_OUT"; then t_fail "config does not show the password"; else t_pass "config does not show the password"; fi
t_matches "config marks it as set" "$T_OUT" '^MYTEL_REMOTE_ADMIN_PASSWORD=\*+ \(set\)$'
t_lacks "APP_NAME is not set" "$T_OUT" "APP_NAME"
t_eq "the console publishes 8080 and the ports of the protocol" "$(published_ports)" "21115 21116 21116/udp 21117 21118 21119 8080 "
t_eq "login page" "$(http_code "$(console /login)")" 200
t_ge "the sign-in page links its stylesheets and scripts" "$(linked_assets "$(console /login)" | wc -l)" 10
t_eq "every stylesheet and script of the sign-in page is in the image and is served as what it is" "$(assets_bad /login)" 0
t_eq "the code of the browser client is served as what it is" "$(curl -s -o /dev/null -w '%{http_code} %{content_type}' --max-time 20 "$(console /rdclient/app.js)")" "200 application/javascript"
t_eq "the mark beside the product name is in the image and is served as an image" "$(curl -s -o /dev/null -w '%{http_code} %{content_type}' --max-time 20 "$(console /rdclient/logo.png)")" "200 image/png"
t_eq "ready" "$(http_code "$(console /health/ready)")" 200
t_eq "live" "$(http_code "$(console /health/live)")" 200
t_eq "hidden files are not served" "$(http_code "$(console /.env)")" 404
t_eq "no version of the web server in the headers" "$(curl -s -I --max-time 20 "$(console /login)" | grep -i -E '^server:' | tr -d '\r')" "Server: nginx"
t_eq "the WebSocket bridge to the ID server takes an upgrade request (101)" "$(ws_code "$(console /ws/id)")" 101
t_group "1b. the Compose files the image installed parse, in every combination"
# A file that is not valid where it is used stopped the TLS deployment once,
# so every combination is handed to Compose, with what it requires.
: > "$T_WORK/.env"
for files in "compose.yml" "compose.yml compose.mariadb.yml" "compose.yml compose.tls.yml" "compose.yml compose.external-server.yml" "compose.yml compose.mariadb.yml compose.tls.yml"; do
    args=()
    for f in $files; do args+=(-f "$INSTALL_DIR/$f"); done
    t_rc "$files" 0 try env MYTEL_REMOTE_ADMIN_USERNAME=check MYTEL_REMOTE_ADMIN_PASSWORD=Check-Password-1 DB_DATABASE=check DB_USERNAME=check DB_PASSWORD=check MYTEL_REMOTE_DB_ROOT_PASSWORD=check MYTEL_REMOTE_DOMAIN=remote.example.com \
        docker compose --project-name mytel-remote-check --project-directory "$T_WORK" "${args[@]}" config --quiet
done
t_signs_in "the administrator can sign in with the generated password" "$password"
# The numeric user of every process, read from /proc (busybox ps has no uid column).
u="$(docker exec -u 82:82 mytel-remote-app sh -c 'for p in /proc/[0-9]*; do stat -c %u "$p"; done | sort -u' | tr '\n' ' ')"
t_eq "every process in the console container runs as the service user (82)" "$u" "82 "
t_eq "the secrets in the data directory are for that user only" "$(docker exec mytel-remote-app sh -c 'stat -c %a /data/.app_key /data/.server_secret /data/rustdesk/id_ed25519' | tr '\n' ' ')" "600 600 600 "
logcfg="$(docker container inspect --format '{{json .HostConfig.LogConfig.Config}}' mytel-remote-app)"
t_has "the container log is limited to 10 MB a file" "$logcfg" '"max-size":"10m"'
t_has "and five files" "$logcfg" '"max-file":"5"'
t_others "install"

t_group "2. a restart keeps the data and the secrets"
key_before="$(sha256sum "$DATA/.app_key" | cut -c1-16) $(cat "$DATA/rustdesk/id_ed25519.pub")"
t_rc "restart" 0 try "$MR" restart
t_eq "healthy" "$(app_state)" "running healthy"
t_same "the application key and the server key pair are the same" "$(sha256sum "$DATA/.app_key" | cut -c1-16) $(cat "$DATA/rustdesk/id_ed25519.pub")" "$key_before"
t_signs_in "the administrator still signs in" "$password"

t_group "3. stop and start"
t_rc "stop" 0 try "$MR" stop
t_eq "the console container is stopped" "$(app_state | cut -d' ' -f1)" exited
t_rc "health says so" 1 try "$MR" health
t_rc "doctor fails while it is stopped" 1 try "$MR" doctor
t_has "and says what" "$T_OUT" "Start it"
t_rc "start" 0 try "$MR" start
t_eq "running and healthy again" "$(app_state)" "running healthy"
t_rc "logs" 0 try "$MR" logs --tail=5
t_rc "logs of an unknown service are refused" 2 try "$MR" logs nosuchservice

t_group "3b. the operator's own additions (compose.custom.yml)"
cp "$SRC/examples/compose.small-host.yml" "$INSTALL_DIR/compose.custom.yml"
t_rc "start takes the file in" 0 try "$MR" start
t_eq "the console container has the memory limit of the example" "$(docker container inspect --format '{{.HostConfig.Memory}}' mytel-remote-app)" 671088640
t_eq "and its processor limit" "$(docker container inspect --format '{{.HostConfig.NanoCpus}}' mytel-remote-app)" 1500000000
t_eq "healthy with them" "$(app_state)" "running healthy"
t_rc "doctor is content" 0 try "$MR" doctor
rm -f "$INSTALL_DIR/compose.custom.yml"
t_rc "start without the file" 0 try "$MR" start
t_eq "the limits are gone" "$(docker container inspect --format '{{.HostConfig.Memory}}' mytel-remote-app)" 0

t_group "4. backup, verify, restore"
t_rc "backup" 0 try "$MR" backup --verify
out="$T_OUT"; printf '%s\n' "$out" | sed -E 's/^/      /'
file="$(printf '%s\n' "$out" | sed -n 's/^Backup written: //p' | tail -n 1)"
# The version in the name is the one of the tree the image was built from.
product_version="$(sed -n 's/^MYTEL_PRODUCT_VERSION="\(.*\)"$/\1/p' "$SRC/installer/lib/common.sh")"
t_matches "the backup is where the tool puts it" "$file" "^$BACKUPS/mytel-remote-${product_version//./\\.}-[0-9TZ]+\\.tar\\.gz\$"
t_eq "with its checksum file" "$(test -f "$file.sha256" && echo yes)" yes
t_eq "and for root only" "$(stat -c %a "$file")" 600
listing="$(tar -tzf "$file" | sort)"
for part in backup/database/console.sqlite backup/secrets/.app_key backup/secrets/.server_secret backup/server/id_ed25519 backup/server/id_ed25519.pub backup/config/.env backup/manifest.txt; do
    t_has "the archive holds $part" "$listing" "$part"
done
t_lacks "but no log of the application" "$listing" "laravel.log"
t_eq "no work directory of the backup is left" "$(count_existing "$TMPDIR"/mytel-remote-backup.*)" 0
t_rc "backup --list" 0 try "$MR" backup --list
t_has "lists it" "$T_OUT" "$(basename "$file")"
t_rc "restore --verify-only" 0 try "$MR" restore "$file" --verify-only
t_has "checksum of the archive" "$T_OUT" "Checksum of the archive: ok"
t_has "checksums inside" "$T_OUT" "files inside it: ok"
t_has "the restore test" "$T_OUT" "integrity check passed"
cp "$file" "$T_WORK/damaged.tar.gz"
printf 'x' | dd of="$T_WORK/damaged.tar.gz" bs=1 seek=2000 conv=notrunc 2>/dev/null
t_rc "a damaged copy is refused: exit code 11" 11 try "$MR" restore "$T_WORK/damaged.tar.gz" --verify-only
t_has "and says why" "$T_OUT" "damaged"
rm -f "$T_WORK/damaged.tar.gz"
t_rc "restore without --yes and without a terminal: cancelled" 0 try "$MR" restore "$file"
t_has "and says so" "$T_OUT" "Cancelled"
t_rc "restore" 0 try "$MR" restore "$file" --yes
t_eq "healthy after the restore" "$(app_state)" "running healthy"
t_matches "the data that was replaced is kept aside" "$(count_existing "$DATA"/.before-restore-*)" '^[1-9][0-9]*$'
t_signs_in "the administrator still signs in" "$password"
t_others "backup and restore"

t_group "4b. an encrypted backup"
keydir="$T_WORK/keys"; mkdir -p "$keydir"; chmod 700 "$keydir"
age-keygen -o "$keydir/identity.txt" 2>"$keydir/recipient.txt"
t_rc "backup, encrypted for a key" 0 try "$MR" backup --encrypt --recipient-key "$keydir/recipient.txt"
enc="$(printf '%s\n' "$T_OUT" | sed -n 's/^Backup written: //p' | tail -n 1)"
t_matches "the file is encrypted" "$enc" '\.age$'
t_lacks "it is not an archive any more" "$(tar -tzf "$enc" 2>&1 | head -n 1)" "manifest.txt"
t_rc "restore --verify-only with the key" 0 try "$MR" restore "$enc" --verify-only --identity "$keydir/identity.txt"
t_rc "restore --verify-only with a wrong key: exit code 11" 11 bash -c 'age-keygen -o "$1" 2>/dev/null; "$2" restore "$3" --verify-only --identity "$1"' _ "$T_WORK/wrong-identity.txt" "$MR" "$enc"
t_rc "restore, encrypted, with the key" 0 try "$MR" restore "$enc" --yes --identity "$keydir/identity.txt"
t_eq "healthy again" "$(app_state)" "running healthy"
t_rc "backup with a passphrase needs a terminal: exit code 2" 2 try "$MR" backup --encrypt
for _ in 1 2 3; do "$MR" backup --scheduled >/dev/null 2>&1; done
t_rc "backup with a retention" 0 try "$MR" backup --keep 2
t_eq "two backups are left" "$(count_backups "$BACKUPS")" 2
t_others "encrypted backups"

t_group "5. update and rollback"
current="$(env_value MYTEL_REMOTE_IMAGE)"
docker tag "$KEEP" mytel-remote-e2e:newer
t_rc "update to another image" 0 try "$MR" update --image mytel-remote-e2e:newer --yes
t_same "it is the one in use now" "$(env_value MYTEL_REMOTE_IMAGE)" mytel-remote-e2e:newer
t_eq "healthy with it" "$(app_state)" "running healthy"
t_same "the image before it is recorded" "$(sed -n 's/^MYTEL_REMOTE_PREVIOUS_IMAGE=//p' "$INSTALL_DIR/state.env")" "$current"
t_rc "rollback" 0 try "$MR" rollback --yes
t_same "back on the image before" "$(env_value MYTEL_REMOTE_IMAGE)" "$current"
t_eq "healthy again" "$(app_state)" "running healthy"
t_eq "update and rollback made backups first" "$(count_backups "$BACKUPS" | awk '{ print ($1 >= 4) ? "yes" : "no" }')" yes
t_rc "update to a version that does not exist: exit code 10" 10 try "$MR" update --version 0.0.1-e2e --yes
t_same "nothing was changed by it" "$(env_value MYTEL_REMOTE_IMAGE)" "$current"
t_others "update and rollback"

t_group "6. a new password for the administrator"
old_password="$password"
script -qec "$MR reset-password" /dev/null </dev/null > "$T_WORK/reset.out"
t_eq "exit code" "$?" 0
out="$(tr -d '\r' < "$T_WORK/reset.out")"
password="$(printf '%s\n' "$out" | grep -B1 -E '^\(the line above is the new password' | head -n 1)"
secret "$password"
t_nonempty "a new password was shown" "$password"
t_has "and said to be shown once" "$out" "not shown again"
t_signs_in "it works" "$password"
t_eq "the old one does not" "$(login_ok admin "$old_password"; echo $?)" 1
t_same "the setting in .env holds the password that works now" "$(env_value MYTEL_REMOTE_ADMIN_PASSWORD)" "$password"
out="$("$MR" reset-password 2>&1 </dev/null)"
t_eq "without a terminal nothing is changed: exit code 2" "$?" 2
t_has "and why" "$out" "run this on a terminal"
t_others "reset-password"

t_group "7. the installer over an installation"
secret 'Fitting-Passw0rdFromFile'
printf 'Fitting-Passw0rdFromFile\n' > "$T_WORK/password-file"
ensure_image
out="$(installer --yes --image "$E2E_IMAGE" --admin-username operator --admin-password-file "$T_WORK/password-file" </dev/null 2>&1)"
t_eq "exit code" "$?" 0
t_has "says it is installed already" "$out" "already installed"
t_has "the password file was not used" "$out" "was not used"
t_lacks "and its password is not in the output" "$out" "Fitting-Passw0rdFromFile"
t_eq "the administrator is unchanged" "$(env_value MYTEL_REMOTE_ADMIN_USERNAME)" admin
t_same "the password is unchanged" "$(env_value MYTEL_REMOTE_ADMIN_PASSWORD)" "$password"
t_eq "healthy" "$(app_state)" "running healthy"
t_signs_in "the administrator still signs in" "$password"
out="$(installer --yes --dry-run --image "$E2E_IMAGE" </dev/null 2>&1)"
t_eq "a dry run over an installation" "$?" 0
t_has "changes nothing" "$out" "Dry run: nothing was changed"
t_rc "a different database is refused: exit code 12" 12 installer --yes --image "$E2E_IMAGE" --db mariadb
# A setting exported to the installer is not kept, and the installer says so
# (DEF-022): the name, never the value. This installation is served over plain
# HTTP, so the variable changes nothing that runs; the last group looks for the
# value in everything this test printed.
exported_value="exported-$(head -c 8 /dev/urandom | od -An -tx1 | tr -d ' \n')"
secret "$exported_value"
out="$(MYTEL_REMOTE_HSTS="$exported_value" installer --yes --image "$E2E_IMAGE" </dev/null 2>&1)"
t_eq "the installer with a setting exported to it: exit code" "$?" 0
t_has "names the variable it does not keep" "$out" "not in .env: MYTEL_REMOTE_HSTS"
t_has "and says where the setting belongs" "$out" "$INSTALL_DIR/.env"
t_others "installer over an installation"

t_group "8. uninstall keeps the settings and the data"
t_rc "uninstall" 0 try "$MR" uninstall --yes
t_eq "no container of the installation is left" "$(compose_ps | wc -l | tr -d ' ')" 0
t_eq "no network of the installation is left" "$(docker network ls --format '{{.Name}}' | grep -c '^mytel-remote_')" 0
t_eq "the settings are kept" "$(test -f "$INSTALL_DIR/.env" && echo yes)" yes
t_eq "the data is kept" "$(test -f "$DATA/console.sqlite" && test -f "$DATA/.app_key" && echo yes)" yes
t_eq "the backups are kept" "$(count_backups "$BACKUPS" | awk '{ print ($1 >= 1) ? "yes" : "no" }')" yes
t_eq "the tool is gone" "$(test -e "$MR" && echo yes || echo no)" no
t_others "uninstall"

t_group "9. installed again over the kept data"
ensure_image
out="$(installer --yes --image "$E2E_IMAGE" </dev/null 2>&1)"
t_eq "exit code" "$?" 0
t_has "it says so" "$out" "already installed"
t_eq "healthy" "$(app_state)" "running healthy"
t_signs_in "the administrator signs in with the password that was set before" "$password"
t_same "the application key is still the same" "$(sha256sum "$DATA/.app_key" | cut -c1-16)" "${key_before%% *}"
t_others "reinstall"

t_group "10. purge"
out="$(printf 'not-the-name\n' | "$MR" uninstall --purge 2>&1)"
t_eq "a wrong name: exit code 2" "$?" 2
t_has "nothing was removed" "$out" "nothing was removed"
t_eq "the installation still runs" "$(app_state)" "running healthy"
out="$(printf 'mytel-remote\n' | "$MR" uninstall --purge 2>&1)"
t_eq "the project name, typed: exit code 0" "$?" 0
t_eq "no container of the installation is left" "$(compose_ps | wc -l | tr -d ' ')" 0
t_eq "the settings are gone, or their directory is empty (a mount point stays)" "$(count_entries "$INSTALL_DIR")" 0
t_eq "the data is gone" "$(count_entries "$DATA")" 0
t_eq "no volume of the installation is left" "$(docker volume ls --format '{{.Name}}' | grep -c '^mytel-remote_')" 0
t_eq "the backups are kept" "$(count_backups "$BACKUPS" | awk '{ print ($1 >= 1) ? "yes" : "no" }')" yes
t_eq "the tool is gone" "$(test -e "$MR" && echo yes || echo no)" no
t_others "purge"

t_group "11. MariaDB as a private database service"
ensure_image
out="$(installer --yes --image "$E2E_IMAGE" --db mariadb </dev/null 2>&1)"
rc=$?
db_password="$(env_value DB_PASSWORD)"
root_password="$(env_value MYTEL_REMOTE_DB_ROOT_PASSWORD)"
secret "$db_password"; secret "$root_password"
t_eq "exit code" "$rc" 0
t_has "a password was generated for the administrator" "$out" "generated but not printed"
t_count
if [ -z "$db_password" ] || { ! grep -qF -- "$db_password" <<<"$out" && ! grep -qF -- "$root_password" <<<"$out"; }; then t_pass "neither database password is in the output"; else t_fail "neither database password is in the output"; fi
t_nonempty "a password was generated for the database" "$db_password"
t_eq "healthy" "$(app_state)" "running healthy"
t_eq "the database service is running and healthy" "$(docker container inspect --format '{{.State.Status}} {{.State.Health.Status}}' mytel-remote-db)" "running healthy"
t_eq "the database publishes no port" "$(docker port mytel-remote-db 2>/dev/null | wc -l | tr -d ' ')" 0
t_rc "doctor" 0 try "$MR" doctor
printf '%s\n' "$T_OUT" | sed -E 's/^/      /'
t_has "the database answers" "$T_OUT" "the database answers (mariadb)"
password="$(env_value MYTEL_REMOTE_ADMIN_PASSWORD)"; secret "$password"
t_signs_in "the administrator signs in" "$password"
t_rc "backup (an SQL dump)" 0 try "$MR" backup --verify
t_has "the dump is complete" "$T_OUT" "SQL dump complete"
file="$(printf '%s\n' "$T_OUT" | sed -n 's/^Backup written: //p' | tail -n 1)"
t_has "the archive holds the dump" "$(tar -tzf "$file" | sort | tr '\n' ' ')" "backup/database/console.sql "
t_eq "no database password is in the log of the database container" "$(docker logs mytel-remote-db 2>&1 | grep -c -F -- "$db_password")" 0
t_eq "nor in that of the console container" "$(docker logs mytel-remote-app 2>&1 | grep -c -F -- "$db_password")" 0
t_rc "restore the dump" 0 try "$MR" restore "$file" --yes
t_eq "healthy after the restore" "$(app_state)" "running healthy"
t_signs_in "the administrator signs in after the restore" "$password"
t_others "MariaDB"
out="$(printf 'mytel-remote\n' | "$MR" uninstall --purge 2>&1)"
t_eq "purged" "$?" 0
t_eq "no volume is left" "$(docker volume ls --format '{{.Name}}' | grep -c '^mytel-remote_')" 0
t_others "purge of the MariaDB installation"

t_group "12. behind a reverse proxy: plain HTTP on the internal port only"
ensure_image
out="$(installer --yes --image "$E2E_IMAGE" --tls proxy </dev/null 2>&1)"
t_eq "exit code" "$?" 0
t_eq "healthy" "$(app_state)" "running healthy"
t_eq "only the console and the ports of the protocol are published" "$(published_ports)" "21115 21116 21116/udp 21117 21118 21119 8080 "
t_eq "no TLS service of this installation exists" "$(docker ps -a --format '{{.Names}}' | grep -c '^mytel-remote-caddy$')" 0
t_rc "doctor" 0 try "$MR" doctor
printf '%s\n' "$T_OUT" | sed -E 's/^/      /'
t_eq "the console is reached over plain HTTP" "$(env_value MYTEL_REMOTE_TLS)" proxy
cp "$SRC/examples/compose.proxy-loopback.yml" "$INSTALL_DIR/compose.custom.yml"
t_rc "the example for a proxy on this host: start" 0 try "$MR" start
t_eq "the console port is on the engine host's loopback interface only" "$(docker port mytel-remote-app 8080/tcp | sort | tr '\n' ' ')" "127.0.0.1:8080 "
t_eq "the ports of the protocol are published as before" "$(published_ports)" "21115 21116 21116/udp 21117 21118 21119 8080 "
t_eq "the console is not reached from another machine (HTTP 000: no answer)" "$(http_code "$(console /login)")" 000
t_rc "the tool still reaches it, from inside the container" 0 try "$MR" health
rm -f "$INSTALL_DIR/compose.custom.yml"
t_rc "start without the file" 0 try "$MR" start
t_has "the console port is on every interface again" "$(docker port mytel-remote-app 8080/tcp)" "0.0.0.0:8080"
t_eq "and reached from another machine" "$(http_code "$(console /login)")" 200
t_others "proxy mode"
out="$(printf 'mytel-remote\n' | "$MR" uninstall --purge 2>&1)"
t_eq "purged" "$?" 0

t_group "12b. built-in TLS: the installer, then Caddy with a certificate of its own authority"
ensure_image
out="$(installer --yes --image "$E2E_IMAGE" --tls builtin --domain remote.example.com </dev/null 2>&1)"
t_eq "exit code" "$?" 0
t_eq "healthy" "$(app_state)" "running healthy"
t_eq "two containers: the console and Caddy" "$(compose_ps | wc -l | tr -d ' ')" 2
t_eq "compose.files names the TLS file" "$(tr '\n' ' ' < "$INSTALL_DIR/compose.files")" "compose.yml compose.tls.yml "
t_eq "the console port is on the engine host's loopback interface only" "$(docker port mytel-remote-app 8080/tcp | sort | tr '\n' ' ')" "127.0.0.1:8080 "
t_eq "Caddy publishes 80 and 443" "$(published_ports mytel-remote-caddy)" "443 80 "
# A public certificate cannot be obtained for the name of a test: the Caddyfile
# the image installed gets one line, as the smoke test does, and Caddy is made again.
awk '{ print } /^\{\$MYTEL_REMOTE_DOMAIN\} \{$/ { print "\ttls internal" }' "$INSTALL_DIR/Caddyfile" > "$T_WORK/Caddyfile"
cat "$T_WORK/Caddyfile" > "$INSTALL_DIR/Caddyfile"
docker compose --project-name mytel-remote --project-directory "$INSTALL_DIR" \
    -f "$INSTALL_DIR/compose.yml" -f "$INSTALL_DIR/compose.tls.yml" up -d --force-recreate caddy >/dev/null 2>&1
tls=(--cacert "$T_WORK/root.crt" --resolve "remote.example.com:443:$E2E_CONSOLE_HOST")
for ((attempt = 1; attempt <= 30; attempt++)); do
    docker cp mytel-remote-caddy:/data/caddy/pki/authorities/local/root.crt "$T_WORK/root.crt" >/dev/null 2>&1 \
        && [ "$(http_code "${tls[@]}" https://remote.example.com/login)" = 200 ] && break
    sleep 2
done
t_eq "HTTPS: the login page, the certificate verified against the authority Caddy made" "$(http_code "${tls[@]}" https://remote.example.com/login)" 200
t_eq "HTTPS: readiness" "$(http_code "${tls[@]}" https://remote.example.com/health/ready)" 200
t_eq "HTTP redirects to HTTPS (308)" "$(http_code --resolve "remote.example.com:80:$E2E_CONSOLE_HOST" http://remote.example.com/login)" 308
t_lacks "no HSTS until it is switched on" "$(curl -sI "${tls[@]}" https://remote.example.com/login | grep -i -E '^strict-transport')" "max-age"
t_eq "the WebSocket bridge takes an upgrade request through Caddy (101)" "$(ws_code "${tls[@]}" https://remote.example.com/ws/id)" 101
# A setting exported to the command that starts the stack reaches the containers
# of that start only (DEF-022): the tool names the variable, the header is sent
# for that start, and it is gone after the next start, which takes .env again.
out="$(MYTEL_REMOTE_HSTS=on "$MR" start </dev/null 2>&1)"
t_eq "start with MYTEL_REMOTE_HSTS exported: exit code" "$?" 0
t_has "names the variable it does not keep" "$out" "not in .env: MYTEL_REMOTE_HSTS"
t_count
if tls_answers && curl -sI "${tls[@]}" https://remote.example.com/login | grep -i -E '^strict-transport' | grep -q -F 'max-age=31536000'; then t_pass "HSTS is sent for that start"; else t_fail "HSTS is sent for that start" "the page did not answer over HTTPS, or no HSTS header came"; fi
t_rc "start again, nothing exported" 0 try "$MR" start
t_count
if tls_answers && ! curl -sI "${tls[@]}" https://remote.example.com/login | grep -i -q -E '^strict-transport'; then t_pass "no HSTS after the next start: it takes .env again"; else t_fail "no HSTS after the next start: it takes .env again" "the page did not answer over HTTPS, or the header is still sent"; fi
t_rc "backup" 0 try "$MR" backup
file="$(printf '%s\n' "$T_OUT" | sed -n 's/^Backup written: //p' | tail -n 1)"
t_has "the certificates are in the backup" "$(tar -tzf "$file" | sort | tr '\n' ' ')" "backup/tls/"
# The name of the test resolves here only; doctor looks it up.
printf '%s remote.example.com\n' "$E2E_CONSOLE_HOST" >> /etc/hosts
t_rc "doctor" 0 try "$MR" doctor
printf '%s\n' "$T_OUT" | sed -E 's/^/      /'
# (Not sed -i: /etc/hosts cannot be renamed in a container.)
grep -v -E 'remote\.example\.com$' /etc/hosts > "$T_WORK/hosts" && cat "$T_WORK/hosts" > /etc/hosts
t_others "built-in TLS"
out="$(printf 'mytel-remote\n' | "$MR" uninstall --purge 2>&1)"
t_eq "purged" "$?" 0
t_eq "no container is left" "$(compose_ps | wc -l | tr -d ' ')" 0

t_group "12c. servers of one's own: the installer moves the installation to them"
ensure_image
out="$(installer --yes --image "$E2E_IMAGE" </dev/null 2>&1)"
t_eq "a plain installation first" "$?" 0
t_eq "healthy" "$(app_state)" "running healthy"
password="$(env_value MYTEL_REMOTE_ADMIN_PASSWORD)"
secret "$password"
# The ID and relay servers of the same image, as servers of their own on
# another network, run the way the smoke test runs them.
docker network create ext-servers >/dev/null 2>&1
docker rm -f ext-id-server >/dev/null 2>&1
docker run -d --name ext-id-server --network ext-servers --entrypoint sh "$E2E_IMAGE" -c \
    'mkdir -p /ext && cd /ext && RELAY_SERVERS=ext-id-server hbbs -p 21116 -k _ >/dev/null 2>&1 & sleep 1; mkdir -p /ext; cd /ext; exec hbbr -p 21117 -k _' >/dev/null
sleep 3
pub="$(docker exec ext-id-server cat /ext/id_ed25519.pub 2>/dev/null | tr -d '\r\n')"
t_nonempty "the ID server of the test made its key pair" "$pub"
docker network connect mytel-remote_mytel-remote ext-id-server >/dev/null 2>&1
# The three settings go into .env; then the installer runs again over the
# installation.
printf 'MYTEL_REMOTE_ID_SERVER=ext-id-server\nMYTEL_REMOTE_RELAY_SERVER=ext-id-server\nMYTEL_REMOTE_SERVER_PUBLIC_KEY=%s\n' "$pub" >> "$INSTALL_DIR/.env"
out="$(installer --yes --image "$E2E_IMAGE" </dev/null 2>&1)"
t_eq "the installer again, with the three settings in .env" "$?" 0
t_eq "healthy, with the servers of the test" "$(app_state)" "running healthy"
t_eq "the file for servers of one's own is in use" "$(tr '\n' ' ' < "$INSTALL_DIR/compose.files")" "compose.yml compose.external-server.yml "
t_eq "only the port of the console is published" "$(published_ports)" "8080 "
t_has "the readiness says the ID server of the test answers" "$(curl -s --max-time 20 "$(console /health/ready)")" '"id_server":true'
t_has "the entry point was given the key of that server" "$(docker logs mytel-remote-app 2>&1)" "ID server ext-id-server, key $pub"
t_signs_in "the administrator signs in" "$password"
t_rc "doctor is content with servers of one's own" 0 try "$MR" doctor
printf '%s\n' "$T_OUT" | sed -E 's/^/      /'
t_has "it says where the servers run" "$T_OUT" "run elsewhere"
out="$(printf 'mytel-remote\n' | "$MR" uninstall --purge 2>&1)"
t_eq "purged" "$?" 0
docker rm -f ext-id-server >/dev/null 2>&1
docker network rm ext-servers >/dev/null 2>&1
t_eq "no container of the installation is left" "$(compose_ps | wc -l | tr -d ' ')" 0
t_others "servers of one's own"

t_group "13. a port that is taken"
docker rm -f other-project-web >/dev/null 2>&1
ensure_image
t_ok "a container of another project that uses the port of the console" docker run -d --name other-project-web --network other-project-net -p 8080:8080 --entrypoint sh "$E2E_IMAGE" -c 'sleep infinity'
out="$(installer --yes --image "$E2E_IMAGE" </dev/null 2>&1)"
t_eq "exit code 7" "$?" 7
t_has "names the port" "$out" "8080"
t_has "and what has it" "$out" "other-project-web"
t_has "and what to do" "$out" "--http-port"
t_eq "nothing was installed" "$(compose_ps | wc -l | tr -d ' ')" 0
out="$(installer --yes --image "$E2E_IMAGE" --http-port 9090 </dev/null 2>&1)"
t_eq "with another port for the console" "$?" 0
t_eq "healthy" "$(app_state)" "running healthy"
t_eq "the console is on that port" "$(http_code "http://$E2E_CONSOLE_HOST:9090/login")" 200
out="$(printf 'mytel-remote\n' | "$MR" uninstall --purge 2>&1)"
t_eq "purged" "$?" 0
# The installation of the next test needs the image, and so does the container
# of the other project, which is put back as it was.
ensure_image
docker rm -f other-project-web >/dev/null 2>&1
docker run -d --name other-project-web --network other-project-net --entrypoint sh "$E2E_IMAGE" -c 'sleep infinity' >/dev/null
others_baseline
t_others "a port that is taken"

t_group "14. nothing of a password is in anything this test printed"
while IFS= read -r s; do
    [ -n "$s" ] || continue
    if grep -qF -- "$s" "$T_WORK/output.log" 2>/dev/null; then t_fail "a secret (length ${#s}) was printed"; else t_pass "a secret (length ${#s}) was not printed"; fi
done < "$SEEN_SECRETS"
t_done
