#!/usr/bin/env bash
# Serve the console from this checkout for design work and manual checks:
# one long-lived container, one throwaway SQLite database, demo data.
#
#   scripts/dev/serve.sh               start; if it already runs, sync the code
#   scripts/dev/serve.sh sync          copy the current code into the server
#   scripts/dev/serve.sh seed          wipe the demo data and create it again
#   scripts/dev/serve.sh schema        print the columns of the demo tables
#   scripts/dev/serve.sh status | log | stop | destroy
#
# Needs a Docker engine on a Linux host or in WSL; nothing is installed on the
# host. The server listens on 127.0.0.1:8089 only and nothing leaves the
# machine: the database is a file inside a Docker volume.
#
# The demo sign-in is written to storage/demo-login inside that volume when
# the data is created. Set MYTEL_DEMO_PASSWORD to choose it yourself; nothing
# is printed then.
#
# From Windows, in Git Bash or PowerShell (path = this checkout):
#   MSYS_NO_PATHCONV=1 wsl -e bash -c "tr -d '\r' < /mnt/c/<path>/scripts/dev/serve.sh | MYTEL_ROOT=/mnt/c/<path> bash -s -- start"

set -euo pipefail

# --- inside the container: bring the app up, or reseed it ------------------

if [ "${1:-}" = "__serve" ] || [ "${1:-}" = "__reseed" ]; then
    set -euo pipefail
    PORT="${MYTEL_DEV_PORT:-8089}"
    SEED="${MYTEL_DEV_SEED:-1}"
    cd /app

    env_set() {   # key value: replace the line in .env, or append it
        if grep -q "^$1=" .env; then
            sed -i "s|^$1=.*|$1=$2|" .env
        else
            printf '%s=%s\n' "$1" "$2" >> .env
        fi
    }

    if [ "$1" = "__serve" ]; then
        rsync -a --delete --exclude /vendor --exclude .git --exclude node_modules --exclude .env --exclude '*.sqlite*' --exclude '/storage/demo-*' /src/ /app/
        composer install --no-interaction --no-progress --prefer-dist
    fi

    [ -f .env ] || cp .env.example .env
    touch storage/demo.sqlite
    env_set APP_ENV local
    env_set APP_DEBUG true
    env_set APP_URL "http://localhost:${PORT}"
    env_set DB_CONNECTION sqlite
    env_set DB_DATABASE /app/storage/demo.sqlite
    env_set SESSION_SECURE_COOKIE false
    env_set SESSION_DRIVER file
    env_set QUEUE_CONNECTION sync
    env_set CACHE_STORE file
    env_set LOG_CHANNEL stderr
    grep -qE '^APP_KEY=.+' .env || php artisan key:generate --ansi

    # Seed once: a restart keeps the database and its sign-in. "$0 seed" starts
    # over. No sign-in file means the database is new or half-built, so it is
    # wiped and built again rather than seeded twice.
    seed_now=0
    if [ "$SEED" = "1" ] && { [ "$1" = "__reseed" ] || [ ! -f storage/demo-login ]; }; then
        seed_now=1
    fi
    if [ "$1" = "__reseed" ] || [ "$seed_now" = "1" ]; then
        php artisan db:wipe --force
    fi
    php artisan migrate --force

    if [ "$seed_now" = "1" ]; then
        # The sign-in lives in the volume, never in the checkout.
        if [ -z "${MYTEL_DEMO_PASSWORD:-}" ]; then
            MYTEL_DEMO_PASSWORD="$(php -r 'echo bin2hex(random_bytes(8));')"
        fi
        export MYTEL_DEMO_PASSWORD
        MYTEL_DEMO_USERNAME="${MYTEL_DEMO_USERNAME:-demo-admin}" php artisan db:seed --class=DemoSeeder --force
        umask 077
        printf 'username: %s\npassword: %s\n' "${MYTEL_DEMO_USERNAME:-demo-admin}" "$MYTEL_DEMO_PASSWORD" > storage/demo-login
    fi

    if [ "$1" = "__reseed" ]; then
        exit 0
    fi

    # The devices that were online at seed time stay online while the server runs.
    if [ -f storage/demo-online.json ]; then
        (
            while sleep 25; do
                php artisan tinker --execute '(new \Database\Seeders\DemoSeeder)->pulse();' >/dev/null 2>&1 || true
            done
        ) &
    fi
    exec php artisan serve --host=0.0.0.0 --port="$PORT"
fi

# --- on the host -----------------------------------------------------------

ROOT="${MYTEL_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}"
APP="$ROOT/upstream/cortendesk"
SELF="$ROOT/scripts/dev/serve.sh"
PORT="${MYTEL_DEV_PORT:-8089}"
NS="$(printf '%s' "$ROOT" | sha256sum | cut -c1-8)"
IMAGE="mytel-remote-php-dev:local"
NAME="mytel-remote-dev-$NS"
VOLUME="mytel-remote-dev-app-$NS"
CACHE="mytel-remote-test-composer-$NS"
COMMAND="${1:-start}"

running() { [ "$(docker container inspect -f '{{.State.Running}}' "$NAME" 2>/dev/null)" = "true" ]; }

code_in_container() {   # sync + clear compiled views, in the running container
    docker exec "$NAME" bash -c '
        set -euo pipefail
        rsync -a --delete --exclude /vendor --exclude .git --exclude node_modules --exclude .env --exclude "*.sqlite*" --exclude "/storage/demo-*" /src/ /app/
        cd /app && php artisan view:clear >/dev/null' </dev/null
}

wait_until_up() {
    for _ in $(seq 1 90); do
        if ! running; then
            echo "the server stopped while starting; its last lines:" >&2
            docker logs --tail 40 "$NAME" </dev/null >&2 || true
            return 1
        fi
        if docker exec "$NAME" php -r 'exit(@file_get_contents("http://127.0.0.1:".getenv("MYTEL_DEV_PORT")."/login") === false ? 1 : 0);' >/dev/null 2>&1 </dev/null; then
            return 0
        fi
        sleep 2
    done
    echo "the server did not answer on port $PORT; see: $0 log" >&2
    return 1
}

print_sign_in() {
    echo "console:    http://localhost:$PORT"
    if docker exec "$NAME" test -f /app/storage/demo-login </dev/null 2>&1; then
        docker exec "$NAME" sh -c 'sed -e "s/^username:/sign-in:   /" -e "s/^password:/password:  /" /app/storage/demo-login' </dev/null
        echo "            (throwaway demo account, database inside the container volume)"
    fi
}

case "$COMMAND" in
    start)
        docker info >/dev/null 2>&1 || { echo "Docker is not running. In WSL: service docker start" >&2; exit 1; }
        docker image inspect "$IMAGE" >/dev/null 2>&1 \
            || docker build -q -f "$ROOT/docker/dev/Dockerfile.php" -t "$IMAGE" "$ROOT/docker/dev" >/dev/null
        docker volume inspect "$VOLUME" >/dev/null 2>&1 || docker volume create "$VOLUME" >/dev/null
        docker volume inspect "$CACHE" >/dev/null 2>&1 || docker volume create "$CACHE" >/dev/null

        if running; then
            code_in_container
        else
            docker rm -f "$NAME" >/dev/null 2>&1 || true
            docker run -d --name "$NAME" \
                -p "127.0.0.1:${PORT}:${PORT}" \
                -v "$APP:/src:ro" -v "$VOLUME:/app" -v "$CACHE:/root/.cache/composer" -v "$SELF:/serve.sh:ro" \
                -w /app -e MYTEL_DEV_PORT="$PORT" -e MYTEL_DEV_SEED="${MYTEL_DEV_SEED:-1}" \
                -e MYTEL_DEMO_PASSWORD="${MYTEL_DEMO_PASSWORD:-}" -e MYTEL_DEMO_USERNAME="${MYTEL_DEMO_USERNAME:-demo-admin}" \
                "$IMAGE" bash /serve.sh __serve </dev/null >/dev/null
        fi
        wait_until_up
        print_sign_in
        ;;

    sync)
        running || { echo "not running: $0 start" >&2; exit 1; }
        code_in_container
        echo "code synced"
        ;;

    seed)
        running || { echo "not running: $0 start" >&2; exit 1; }
        docker exec -e MYTEL_DEV_SEED=1 -e MYTEL_DEMO_PASSWORD="${MYTEL_DEMO_PASSWORD:-}" \
            -e MYTEL_DEMO_USERNAME="${MYTEL_DEMO_USERNAME:-demo-admin}" \
            "$NAME" bash /serve.sh __reseed </dev/null
        print_sign_in
        ;;

    schema)
        running || { echo "not running: $0 start" >&2; exit 1; }
        docker exec "$NAME" php artisan tinker --execute '
            foreach (["devices", "device_groups", "address_books", "address_book_entries", "audit_connections",
                      "audit_file_transfers", "alarm_logs", "console_audits", "login_logs", "users", "strategies"] as $t) {
                echo $t, PHP_EOL;
                foreach (Schema::getColumns($t) as $c) {
                    echo "  ", str_pad($c["name"], 28), $c["type"], ($c["nullable"] ? "  null" : ""), PHP_EOL;
                }
            }' </dev/null
        ;;

    status)
        if running; then
            echo "running: http://localhost:$PORT (container $NAME)"
        else
            echo "not running"
        fi
        ;;

    log)
        running || { echo "not running" >&2; exit 1; }
        docker logs -f --tail 100 "$NAME" </dev/null
        ;;

    stop)
        docker rm -f "$NAME" >/dev/null 2>&1 || true
        echo "stopped (the database volume is kept)"
        ;;

    destroy)
        docker rm -f "$NAME" >/dev/null 2>&1 || true
        docker volume rm "$VOLUME" >/dev/null 2>&1 || true
        echo "removed the container and the database volume"
        ;;

    *)
        sed -n '2,20p' "$SELF" | sed 's/^# \{0,1\}//'
        exit 2
        ;;
esac
