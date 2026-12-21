#!/usr/bin/env bash
# Smoke test of the Compose deployments on a real engine: every variant is
# started for real, checked from inside the container, from the engine's host
# and through the published ports, restarted, stopped and removed.
#
#   scripts/dev/compose-smoke.sh                       all four variants
#   scripts/dev/compose-smoke.sh --variants sqlite     some of them
#   scripts/dev/compose-smoke.sh --build               build the image first
#   scripts/dev/compose-smoke.sh --image REF           the image to test
#       (default mytel-remote:1.0.5; --build makes it)
#   Options: --variants sqlite,mariadb,external,tls   --keep   -h
#
# It needs an engine where the ports of the product are free (80, 443, 8080
# and 21115-21119): DOCKER_HOST names it, else the local one. The project is
# named mytel-remote-smoke; it refuses to start where containers named
# mytel-remote-* exist, and removes only what it made. The TLS variant gets
# its certificate from Caddy's own local authority (the Caddyfile with one
# line added), since a public certificate needs a public name. The external
# variant runs the ID and relay servers of the same image as separate
# containers.
#
# The passwords it generates are never printed.
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
IMAGE=mytel-remote:1.0.5
VARIANTS=sqlite,mariadb,external,tls
BUILD=0
KEEP=0
PROJECT=mytel-remote-smoke
WORK=''
RAN=0
FAILED=0
declare -a FILES=()

say() { printf '%s\n' "$*"; }
pass() { RAN=$((RAN + 1)); printf 'ok    %s\n' "$1"; }
fail() { RAN=$((RAN + 1)); FAILED=$((FAILED + 1)); printf 'FAIL  %s\n      %s\n' "$1" "${2:-}"; }
# check "what" ACTUAL EXPECTED
check() { if [ "$2" = "$3" ]; then pass "$1"; else fail "$1" "got '$2', expected '$3'"; fi; }
# has "what" "text" "part"
# The text is read from a here-string, not from a pipe: under pipefail, grep -q
# stopping at the first match would leave the writer of a pipe interrupted.
has() { if grep -qF -- "$3" <<<"$2"; then pass "$1"; else fail "$1" "not found: $3 (in: $(printf '%s' "$2" | tail -n 3 | tr '\n' ' ' | cut -c1-300))"; fi; }
lacks() { if grep -qF -- "$3" <<<"$2"; then fail "$1" "found: $3"; else pass "$1"; fi; }
# Starts the stack. What Compose answers is shown only when it fails, so a
# stack that does not start says why.
stack_up() {
    local out
    out="$(dc up -d 2>&1)" || { printf '%s\n' "$out" | tail -n 12 | sed 's/^/      /'; return 1; }
}
usage() { awk 'NR > 1 && /^#/ { sub(/^# ?/, ""); print; next } NR > 1 { exit }' "${BASH_SOURCE[0]}"; }

while [ $# -gt 0 ]; do
    case "$1" in
        --image) [ $# -ge 2 ] || { say "--image needs a reference"; exit 2; }; IMAGE="$2"; shift ;;
        --variants) [ $# -ge 2 ] || { say "--variants needs a list"; exit 2; }; VARIANTS="$2"; shift ;;
        --build) BUILD=1 ;;
        --keep) KEEP=1 ;;
        -h | --help) usage; exit 0 ;;
        *) say "unknown option '$1'"; exit 2 ;;
    esac
    shift
done

docker info >/dev/null 2>&1 || { say "Docker does not answer (set DOCKER_HOST or start it)."; exit 2; }
docker compose version >/dev/null 2>&1 || { say "the Compose plugin is missing."; exit 2; }

cleanup() {
    local rc=$?
    if [ -n "$WORK" ] && [ "${#FILES[@]}" -gt 0 ] && [ "$KEEP" = 0 ]; then
        dc down -v --remove-orphans >/dev/null 2>&1
    fi
    if [ "$KEEP" = 0 ]; then
        docker rm -f mytel-remote-smoke-ext-server >/dev/null 2>&1
        docker network rm mytel-remote-smoke-helper >/dev/null 2>&1
    fi
    [ -z "$WORK" ] || [ "$KEEP" = 1 ] || rm -rf "$WORK"
    if [ "$rc" = 0 ] && [ "$FAILED" -gt 0 ]; then rc=1; fi
    say
    say "$RAN checks, $FAILED failed."
    exit "$rc"
}
trap cleanup EXIT

# A password for the product's policy: 20 characters, upper-case and lower-case
# letters and a number (characters that read alike are left out).
ALPHABET='ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'
new_password() {
    local pw='' n byte
    while :; do
        pw=''
        for ((n = 0; n < 20; n++)); do
            byte="$(od -An -N1 -tu1 /dev/urandom | tr -d ' ')"
            pw="$pw${ALPHABET:$((byte % ${#ALPHABET})):1}"
        done
        if grep -q '[A-Z]' <<<"$pw" && grep -q '[a-z]' <<<"$pw" && grep -q '[0-9]' <<<"$pw"; then
            printf '%s' "$pw"
            return 0
        fi
    done
}

if [ "$BUILD" = 1 ]; then
    say "Building the image ..."
    docker build -q -f "$ROOT/docker/Dockerfile" --build-arg VERSION=1.0.5 -t "$IMAGE" "$ROOT" >/dev/null || { say "the build failed."; exit 1; }
fi
docker image inspect "$IMAGE" >/dev/null 2>&1 || { say "the image $IMAGE is not on the engine."; exit 2; }

# The names are read first: on a pipe, grep -q stops reading at the first match
# and under pipefail the interrupted writer would fail the line.
containers_there="$(docker ps -a --format '{{.Names}}')"
if grep -qE '^mytel-remote-(app|db|caddy)$' <<<"$containers_there"; then
    say "Containers named mytel-remote-* exist on this engine: an installation is there, or another test runs. Nothing was started."
    exit 2
fi

WORK="$(mktemp -d "${TMPDIR:-/tmp}/mytel-remote-smoke.XXXXXX")"
export WORK
chmod 700 "$WORK"
for f in compose.yml compose.mariadb.yml compose.tls.yml compose.external-server.yml Caddyfile; do
    cp "$ROOT/docker/$f" "$WORK/$f"
done

# Every Compose call names the project and the directory.
dc() { docker compose -p "$PROJECT" --project-directory "$WORK" "${FILES[@]}" "$@"; }
use_files() {
    local f
    FILES=()
    for f in "$@"; do FILES+=(-f "$WORK/$f"); done
}
# From the engine's host network: the published ports are reached there.
hc() { docker run --rm --network host -v "$WORK:/w:ro" --entrypoint curl "$IMAGE" -s --max-time 20 "$@"; }
hcode() { hc -o /dev/null -w '%{http_code}' "$@"; }
hsh() { docker run --rm --network host --entrypoint sh "$IMAGE" -c "$1"; }
# A WebSocket handshake needs a key: sixteen random bytes, base64. It is made
# when due; no key stands written in this file.
ws_key() { head -c 16 /dev/urandom | base64 | tr -d '\n'; }
inside() { docker exec mytel-remote-app sh -c "$1"; }
# The status of a WebSocket upgrade request: 101 when the bridge takes it. It
# is read from the status line, because the upgraded connection does not end
# the way an ordinary transfer does.
ws_code() { hc -i --http1.1 --max-time 5 -H 'Connection: Upgrade' -H 'Upgrade: websocket' -H 'Sec-WebSocket-Version: 13' -H "Sec-WebSocket-Key: $(ws_key)" "$@" 2>/dev/null | awk 'NR == 1 { print $2 }'; }
app_state() { docker container inspect --format '{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' mytel-remote-app 2>/dev/null || echo missing; }
state_of() { docker container inspect --format '{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' "$1" 2>/dev/null || echo missing; }
ready_body() { inside "curl -s --noproxy '*' --max-time 10 http://127.0.0.1:8080/health/ready"; }
# The stylesheets and scripts the sign-in page links, as paths (the page may
# write them as full addresses).
linked_assets() {
    hc "http://127.0.0.1:$1/login" | grep -o -E '(href|src)="[^"]+\.(css|js)(\?[^"]*)?"' \
        | sed -E 's#^[a-z]+="(https?://[^/"]+)?(/[^"?]+)(\?[^"]*)?"$#\2#' | sort -u
}
# How many of them the console does not serve as a stylesheet or a script. A
# page can answer 200 and still be unusable: an image once lacked its whole
# directory of front-end libraries, and only the page was asked (DEF-019).
assets_bad() {
    local port="$1" path line bad=0
    while read -r path; do
        [ -n "$path" ] || continue
        line="$(hc -s -o /dev/null -w '%{http_code} %{content_type}' "http://127.0.0.1:$port$path")"
        case "$line" in
            '200 text/css'* | '200 application/javascript'* | '200 text/javascript'*) ;;
            *) bad=$((bad + 1)); echo "      not served: $line  $path" ;;
        esac
    done < <(linked_assets "$port")
    echo "$bad"
}

wait_healthy() {
    local what="$1" tries="$2" attempt
    for ((attempt = 1; attempt <= tries; attempt++)); do
        [ "$(state_of "$what")" = 'running healthy' ] && return 0
        sleep 4
    done
    return 1
}
published() { docker port "$1" 2>/dev/null | awk -F' -> ' '{ n = split($2, a, ":"); print a[n], $1 }' | awk '{ print ($2 ~ /udp/ ? $1 "/udp" : $1) }' | sort -u | tr '\n' ' '; }
write_env() {
    local kind="$1"
    (umask 077; : > "$WORK/.env")
    {
        echo "MYTEL_REMOTE_IMAGE=$IMAGE"
        echo "MYTEL_REMOTE_ADMIN_USERNAME=smoke"
        echo "MYTEL_REMOTE_ADMIN_PASSWORD=$(new_password)"
        case "$kind" in
            mariadb)
                echo "MYTEL_REMOTE_DB=mariadb"
                echo "DB_HOST=db"
                echo "DB_PORT=3306"
                echo "DB_DATABASE=mytel_remote"
                echo "DB_USERNAME=mytel"
                echo "DB_PASSWORD=$(new_password)"
                echo "MYTEL_REMOTE_DB_ROOT_PASSWORD=$(new_password)"
                ;;
            external)
                echo "MYTEL_REMOTE_ID_SERVER=mytel-remote-smoke-ext-server"
                echo "MYTEL_REMOTE_RELAY_SERVER=mytel-remote-smoke-ext-server"
                ;;
            tls)
                echo "MYTEL_REMOTE_TLS=builtin"
                echo "MYTEL_REMOTE_DOMAIN=remote.example.com"
                echo "MYTEL_REMOTE_HSTS=off"
                ;;
        esac
    } >> "$WORK/.env"
}
secrets_fingerprint() { inside "cat /data/.app_key /data/rustdesk/id_ed25519.pub 2>/dev/null | sha256sum | cut -c1-24"; }

# What holds for every variant.   common_checks KIND HTTP_PORT
common_checks() {
    local kind="$1" port="$2" out fp
    if wait_healthy mytel-remote-app 45; then pass "the console is running and healthy"; else fail "the console is running and healthy" "$(app_state)"; docker logs --tail 20 mytel-remote-app 2>&1 | sed -E 's/^/      /' | cut -c1-200; fi
    say "   from up to healthy: about $(( $(date +%s) - ${UP_T0:-$(date +%s)} )) seconds (the health check itself waits between probes)"
    out="$(ready_body)"
    has "readiness: the database answers" "$out" '"database":true'
    has "readiness: the ID server answers" "$out" '"id_server":true'
    has "readiness: the relay answers" "$out" '"relay_server":true'
    check "the login page is served (HTTP $(hcode "http://127.0.0.1:$port/login"))" "$(hcode "http://127.0.0.1:$port/login")" 200
    check "the sign-in page links its stylesheets and scripts" "$([ "$(linked_assets "$port" | wc -l)" -ge 10 ] && echo yes)" yes
    check "every stylesheet and script of the sign-in page is in the image and is served as what it is" "$(assets_bad "$port")" 0
    check "the code of the browser client is served as what it is" "$(hc -s -o /dev/null -w '%{http_code} %{content_type}' "http://127.0.0.1:$port/rdclient/app.js")" "200 application/javascript"
    check "the mark beside the product name is in the image and is served as an image" "$(hc -s -o /dev/null -w '%{http_code} %{content_type}' "http://127.0.0.1:$port/rdclient/logo.png")" "200 image/png"
    check "readiness over the published port" "$(hcode "http://127.0.0.1:$port/health/ready")" 200
    check "liveness over the published port" "$(hcode "http://127.0.0.1:$port/health/live")" 200
    check "a hidden file is not served" "$(hcode "http://127.0.0.1:$port/.env")" 404
    lacks "no version of the web server is given" "$(hc -sI "http://127.0.0.1:$port/login" | grep -i -E '^server:')" "/"
    # The numeric user of every process, read from /proc by the service user
    # itself (busybox ps has no uid column; root would count its own shell).
    out="$(docker exec -u 82:82 mytel-remote-app sh -c 'for p in /proc/[0-9]*; do stat -c %u "$p"; done | sort -u | tr "\n" " "')"
    check "every process in the console container runs as the service user" "$out" "82 "
    # Without the embedded servers there is no key pair, and no secret shared with them.
    if [ "$kind" = external ]; then expected="600 "; else expected="600 600 600 "; fi
    # The command in single quotes runs in the container: its variables are
    # expanded there, by that shell, and not here.
    # shellcheck disable=SC2016
    check "the secrets in the data directory are for that user only" "$(inside 'for f in /data/.app_key /data/.server_secret /data/rustdesk/id_ed25519; do [ -e "$f" ] && stat -c %a "$f"; done | tr "\n" " "')" "$expected"
    check "the log of the console container is rotated" "$(docker container inspect --format '{{json .HostConfig.LogConfig.Config}}' mytel-remote-app)" '{"max-file":"5","max-size":"10m"}'
    check "the console container gets no new privileges" "$(docker container inspect --format '{{.HostConfig.SecurityOpt}}' mytel-remote-app)" "[no-new-privileges:true]"
    check "and starts again after a reboot or a crash" "$(docker container inspect --format '{{.HostConfig.RestartPolicy.Name}}' mytel-remote-app)" "unless-stopped"

    say "   memory at rest (after 20 seconds):"
    sleep 20
    for c in $(docker ps --filter "label=com.docker.compose.project=$PROJECT" --format '{{.Names}}' | sort); do
        say "      $c: $(docker container stats --no-stream --format '{{.MemUsage}}' "$c" 2>/dev/null)"
    done
    say "      memory.peak of the console container's cgroup since its start: $(( $(inside 'cat /sys/fs/cgroup/memory.peak 2>/dev/null || echo 0') / 1048576 )) MiB (the kernel counts file cache in it, so this is above what the processes used)"

    fp="$(secrets_fingerprint)"
    dc up -d --force-recreate app >/dev/null 2>&1 || fail "the console container is made again" "compose failed"
    if wait_healthy mytel-remote-app 45; then pass "the console is healthy again after its container was made again"; else fail "the console is healthy again after its container was made again" "$(app_state)"; fi
    check "the application key and the server key pair survived it" "$(secrets_fingerprint)" "$fp"

    local t0 t1
    t0=$(date +%s)
    dc stop >/dev/null 2>&1
    t1=$(date +%s)
    check "the console container ended cleanly" "$(docker container inspect --format '{{.State.ExitCode}}' mytel-remote-app)" 0
    say "   stop took $((t1 - t0)) seconds (SIGTERM to supervisor; nginx, PHP and the servers shut down in order)."
    dc start >/dev/null 2>&1
    if wait_healthy mytel-remote-app 45; then pass "and starts again"; else fail "and starts again" "$(app_state)"; fi
    out="$(docker logs --tail 200 mytel-remote-app 2>&1 | grep -i -c -E 'emerg|alert|critic' || true)"
    say "   lines at level emerg/alert/crit in the last 200 log lines: $out"
}

# ---- sqlite -------------------------------------------------------------------
variant_sqlite() {
    use_files compose.yml
    write_env sqlite
    say
    say "=== SQLite: one container ==="
    check "the Compose files are valid" "$(dc config --quiet 2>&1 && echo ok)" ok
    UP_T0=$(date +%s)
    stack_up || fail "the stack starts" "compose up failed"
    common_checks sqlite 8080
    check "the published ports" "$(published mytel-remote-app)" "21115 21116 21116/udp 21117 21118 21119 8080 "
    # The command in single quotes runs in the container: its variables are
    # expanded there, by that shell, and not here.
    # shellcheck disable=SC2016
    check "the ports of the protocol are open on the host" "$(hsh 'for p in 21115 21116 21117 21118 21119; do nc -z -w 3 127.0.0.1 $p && printf "%s open; " $p || printf "%s CLOSED; " $p; done')" "21115 open; 21116 open; 21117 open; 21118 open; 21119 open; "
    check "21116 is bound on UDP on the host" "$(hsh 'netstat -lun 2>/dev/null | grep -c -E ":21116 "' | awk '{ print ($1 >= 1) ? "yes" : "no" }')" yes
    # A WebSocket handshake on /ws/id: the console's web server bridges it to the ID server.
    check "the WebSocket bridge to the ID server takes an upgrade request (101)" "$(ws_code "http://127.0.0.1:8080/ws/id")" 101
    say "   containers: $(docker ps --filter "label=com.docker.compose.project=$PROJECT" --format '{{.Names}}' | tr '\n' ' ')"
}

# ---- mariadb ------------------------------------------------------------------
variant_mariadb() {
    use_files compose.yml compose.mariadb.yml
    write_env mariadb
    say
    say "=== MariaDB: a private database service ==="
    check "the Compose files are valid" "$(dc config --quiet 2>&1 && echo ok)" ok
    UP_T0=$(date +%s)
    stack_up || fail "the stack starts" "compose up failed"
    if wait_healthy mytel-remote-db 60; then pass "the database is running and healthy"; else fail "the database is running and healthy" "$(state_of mytel-remote-db)"; fi
    common_checks mariadb 8080
    check "the database publishes no port" "$(docker port mytel-remote-db 2>/dev/null | wc -l | tr -d ' ')" 0
    check "the database container gets no new privileges" "$(docker container inspect --format '{{.HostConfig.SecurityOpt}}' mytel-remote-db)" "[no-new-privileges:true]"
    check "the database has a limit of memory (512M, in bytes)" "$(dc config --format json 2>/dev/null | grep -c -E '"memory": ?"?536870912')" 1
    check "the console reaches the database under its service name" "$(docker exec mytel-remote-app printenv DB_HOST)" db
    # The administrator of .env is in the users table (the number, never a value).
    check "the tables are there and the administrator is in them" "$(docker exec mytel-remote-db sh -c 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" -N -e "select count(*) from users"' 2>/dev/null | tr -d '[:space:]')" 1
    say "   containers: $(docker ps --filter "label=com.docker.compose.project=$PROJECT" --format '{{.Names}}' | tr '\n' ' ')"
}

# ---- external ID and relay servers ---------------------------------------------
variant_external() {
    local pub
    use_files compose.yml compose.external-server.yml
    write_env external
    say
    say "=== External servers: own ID server and relay, the console alone ==="
    docker network create mytel-remote-smoke-helper >/dev/null 2>&1 || true
    docker rm -f mytel-remote-smoke-ext-server >/dev/null 2>&1
    # The servers of the same image, run the way the product runs them, as
    # two containers of their own on another network.
    docker run -d --name mytel-remote-smoke-ext-server --network mytel-remote-smoke-helper --entrypoint sh "$IMAGE" -c \
        'mkdir -p /ext && cd /ext && RELAY_SERVERS=mytel-remote-smoke-ext-server hbbs -p 21116 -k _ >/dev/null 2>&1 & sleep 1; mkdir -p /ext; cd /ext; exec hbbr -p 21117 -k _' >/dev/null \
        || fail "the external servers start" "docker run failed"
    sleep 3
    pub="$(docker exec mytel-remote-smoke-ext-server cat /ext/id_ed25519.pub 2>/dev/null | tr -d '\r\n')"
    if [ -n "$pub" ]; then
        pass "the external ID server made its key pair"
    else
        fail "the external ID server made its key pair" "no public key"
    fi
    # The key goes in under the product's name; the entry point hands it to the
    # application under the application's own name.
    printf 'MYTEL_REMOTE_SERVER_PUBLIC_KEY=%s\n' "$pub" >> "$WORK/.env"
    check "the Compose files are valid" "$(dc config --quiet 2>&1 && echo ok)" ok
    UP_T0=$(date +%s)
    stack_up || fail "the stack starts" "compose up failed"
    docker network connect "${PROJECT}_mytel-remote" mytel-remote-smoke-ext-server >/dev/null 2>&1
    common_checks external 8080
    check "only the port of the console is published" "$(published mytel-remote-app)" "8080 "
    check "no embedded ID or relay server runs in the console container" "$(inside 'ps -o args | grep -c -E "^(hbbs|hbbr)"')" 0
    check "the key of the external ID server, given as MYTEL_REMOTE_SERVER_PUBLIC_KEY, reached the application" "$(docker logs mytel-remote-app 2>&1 | grep -c -F -- "ID server mytel-remote-smoke-ext-server, key $pub" | awk '{ print ($1 >= 1) ? "yes" : "no" }')" yes
    check "no server key pair is made in the console's data directory" "$(inside 'ls /data/rustdesk/id_ed25519 2>/dev/null | wc -l | tr -d " "')" 0
    docker rm -f mytel-remote-smoke-ext-server >/dev/null 2>&1
    say "   containers: $(docker ps --filter "label=com.docker.compose.project=$PROJECT" --format '{{.Names}}' | tr '\n' ' ')"
}

# ---- built-in TLS ---------------------------------------------------------------
variant_tls() {
    local ca out
    use_files compose.yml compose.tls.yml
    write_env tls
    say
    say "=== Built-in TLS: Caddy in front, a certificate of its local authority ==="
    # The Caddyfile of the product, with one line that makes Caddy issue the
    # certificate itself instead of asking a public authority.
    awk '{ print } /^\{\$MYTEL_REMOTE_DOMAIN\} \{$/ { print "\ttls internal" }' "$ROOT/docker/Caddyfile" > "$WORK/Caddyfile"
    # Counted without diff, whose output format is not the same everywhere:
    # the line must be the only difference.
    tls_line=$'\ttls internal'
    added="$(grep -c -x -F -- "$tls_line" "$WORK/Caddyfile")"
    if cmp -s <(grep -v -x -F -- "$tls_line" "$WORK/Caddyfile") "$ROOT/docker/Caddyfile"; then rest=same; else rest=differ; fi
    check "the Caddyfile of the product is used, with exactly one line added" "$added $rest" "1 same"
    out="$(docker run --rm -v "$WORK/Caddyfile:/etc/caddy/Caddyfile:ro" -e MYTEL_REMOTE_DOMAIN=remote.example.com caddy:2.11-alpine caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile 2>&1)"
    has "Caddy accepts the Caddyfile" "$out" "Valid configuration"
    check "the Compose files are valid" "$(dc config --quiet 2>&1 && echo ok)" ok
    UP_T0=$(date +%s)
    stack_up || fail "the stack starts" "compose up failed"
    if wait_healthy mytel-remote-app 45; then pass "the console is running and healthy"; else fail "the console is running and healthy" "$(app_state)"; fi
    say "   from up to healthy: about $(( $(date +%s) - ${UP_T0:-$(date +%s)} )) seconds (the health check itself waits between probes)"
    check "Caddy is running" "$(state_of mytel-remote-caddy | cut -d' ' -f1)" running
    ca="$WORK/root.crt"
    for ((attempt = 1; attempt <= 20; attempt++)); do
        docker cp mytel-remote-caddy:/data/caddy/pki/authorities/local/root.crt "$ca" >/dev/null 2>&1 && break
        sleep 2
    done
    if [ -s "$ca" ]; then
        pass "Caddy made its local authority"
    else
        fail "Caddy made its local authority" "no root certificate"
    fi
    for ((attempt = 1; attempt <= 30; attempt++)); do
        [ "$(hc -o /dev/null -w '%{http_code}' --cacert /w/root.crt --resolve remote.example.com:443:127.0.0.1 https://remote.example.com/login)" = 200 ] && break
        sleep 2
    done
    local https
    https=(--cacert /w/root.crt --resolve remote.example.com:443:127.0.0.1)
    check "HTTPS: the login page, with the certificate verified against that authority" "$(hcode "${https[@]}" https://remote.example.com/login)" 200
    check "HTTPS: readiness" "$(hcode "${https[@]}" https://remote.example.com/health/ready)" 200
    # Caddy's automatic redirect from HTTP to HTTPS answers 308.
    check "HTTP redirects to HTTPS (308)" "$(hcode --resolve remote.example.com:80:127.0.0.1 http://remote.example.com/login)" 308
    check "and says where" "$(hc -sI --resolve remote.example.com:80:127.0.0.1 http://remote.example.com/login | grep -i -E '^location:' | tr -d '\r' | awk '{ print $2 }')" "https://remote.example.com/login"
    lacks "no HSTS until it is switched on" "$(hc -sI "${https[@]}" https://remote.example.com/login | grep -i -E '^strict-transport')" "max-age"
    check "the plain-HTTP port of the console is on the host's loopback interface only" "$(docker port mytel-remote-app 8080/tcp | sort -u | tr '\n' ' ')" "127.0.0.1:8080 "
    check "the ports of the protocol are published all the same" "$(published mytel-remote-app)" "21115 21116 21116/udp 21117 21118 21119 8080 "
    check "the WebSocket bridge to the ID server takes an upgrade request through Caddy (101)" "$(ws_code "${https[@]}" https://remote.example.com/ws/id)" 101
    # HSTS, switched on: only Caddy is made again.
    sed -i 's/^MYTEL_REMOTE_HSTS=off$/MYTEL_REMOTE_HSTS=on/' "$WORK/.env"
    dc up -d caddy >/dev/null 2>&1
    sleep 4
    has "with MYTEL_REMOTE_HSTS=on, HSTS is sent" "$(hc -sI "${https[@]}" https://remote.example.com/login | grep -i -E '^strict-transport' | tr -d '\r')" "max-age=31536000"
    # The console holds the switch as well, as in an installation whose stack was
    # started with it: it sends a promise of its own then. Only one may go out.
    dc up -d app >/dev/null 2>&1
    wait_healthy mytel-remote-app 45
    check "with the switch on in both layers, one promise goes out: the one of the proxy" "$(hc -sI "${https[@]}" https://remote.example.com/login | grep -i -E '^strict-transport' | tr -d '\r' | tr '[:upper:]' '[:lower:]')" "strict-transport-security: max-age=31536000; includesubdomains"
    say "   memory at rest (after 20 seconds):"
    sleep 20
    for c in $(docker ps --filter "label=com.docker.compose.project=$PROJECT" --format '{{.Names}}' | sort); do
        say "      $c: $(docker container stats --no-stream --format '{{.MemUsage}}' "$c" 2>/dev/null)"
    done
    local fp t0 t1 cert
    cert_fingerprint() { docker exec mytel-remote-caddy sha256sum /data/caddy/certificates/local/remote.example.com/cert.crt 2>/dev/null | cut -c1-16; }
    cert="$(cert_fingerprint)"
    fp="$(secrets_fingerprint)"
    dc up -d --force-recreate app >/dev/null 2>&1
    if wait_healthy mytel-remote-app 45; then pass "the console is healthy again after its container was made again"; else fail "the console is healthy again after its container was made again" "$(app_state)"; fi
    check "the application key and the server key pair survived it" "$(secrets_fingerprint)" "$fp"
    check "HTTPS still works after it" "$(hcode "${https[@]}" https://remote.example.com/login)" 200
    check "and the certificate is kept" "$(cert_fingerprint)" "$cert"
    t0=$(date +%s)
    dc stop >/dev/null 2>&1
    t1=$(date +%s)
    check "the console container ended cleanly" "$(docker container inspect --format '{{.State.ExitCode}}' mytel-remote-app)" 0
    say "   stop took $((t1 - t0)) seconds."
    say "   containers: $(docker ps -a --filter "label=com.docker.compose.project=$PROJECT" --format '{{.Names}}' | tr '\n' ' ')"
}

say "Image $IMAGE: $(( $(docker image inspect --format '{{.Size}}' "$IMAGE") / 1000000 )) MB, engine $(docker version --format '{{.Server.Version}}'), Compose $(docker compose version --short)"
# The command in single quotes runs in the container: its variables are
# expanded there, by that shell, and not here.
# shellcheck disable=SC2016
say "Engine host: $(hsh 'nproc; grep -E "^MemTotal" /proc/meminfo | awk "{ print \$2 }"' | tr '\n' ' ') (processors, kB of memory)"

for variant in ${VARIANTS//,/ }; do
    case "$variant" in
        sqlite) variant_sqlite ;;
        mariadb) variant_mariadb ;;
        external) variant_external ;;
        tls) variant_tls ;;
        *) fail "unknown variant '$variant'" "sqlite, mariadb, external or tls" ;;
    esac
    if [ "$KEEP" = 0 ]; then
        dc down -v --remove-orphans >/dev/null 2>&1
        check "nothing of the stack is left" "$(docker ps -a --filter "label=com.docker.compose.project=$PROJECT" --format '{{.Names}}' | wc -l | tr -d ' ')" 0
        check "and no volume of it" "$(docker volume ls --format '{{.Name}}' | grep -c "^${PROJECT}_")" 0
    fi
done
