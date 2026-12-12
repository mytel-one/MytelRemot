#!/usr/bin/env bash
# Run the console's PHP test suite in throwaway containers (MariaDB or MySQL).
# Needs a Docker engine on a Linux host or in WSL; nothing is installed on the host.
#
#   scripts/dev/test-php.sh                       # MariaDB 10.6, whole suite
#   scripts/dev/test-php.sh mysql                 # MySQL 8.4
#   scripts/dev/test-php.sh mariadb tests/Feature/MyTel   # one path
#   scripts/dev/test-php.sh mariadb --filter=name           # one filter
#
# The application directory is synced into a named volume so vendor/ is kept
# between runs and a slow Windows mount does not slow the tests down. The rest
# of the repository is mounted read-only around that volume, where a checkout
# has it, so a test that reads outside the application directory (the design
# tokens, the API specification) runs here as it does in CI instead of skipping.
# Container and volume names carry a short hash of the repository path, so
# several worktrees can run their suites at the same time.
set -euo pipefail

ROOT="${MYTEL_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}"
APP="$ROOT/upstream/cortendesk"
KIND="${1:-mariadb}"
FILTER="${2:-}"
case "$KIND" in
    mariadb) DB_IMAGE="mariadb:10.6" ;;
    mysql) DB_IMAGE="mysql:8.4" ;;
    *) echo "usage: $0 [mariadb|mysql] [test path | --filter=...]" >&2; exit 2 ;;
esac

NS="$(printf '%s' "$ROOT" | sha256sum | cut -c1-8)"
IMAGE="mytel-remote-php-dev:local"
NETWORK="mytel-remote-test-$NS"
DB_CONTAINER="mytel-remote-test-db-$NS"
APP_VOLUME="mytel-remote-test-app-$NS"
CACHE_VOLUME="mytel-remote-test-composer-$NS"

cleanup() { docker rm -f "$DB_CONTAINER" >/dev/null 2>&1 || true; }
trap cleanup EXIT

docker image inspect "$IMAGE" >/dev/null 2>&1 \
    || docker build -q -f "$ROOT/docker/dev/Dockerfile.php" -t "$IMAGE" "$ROOT/docker/dev" >/dev/null
docker network inspect "$NETWORK" >/dev/null 2>&1 || docker network create "$NETWORK" >/dev/null
docker volume inspect "$APP_VOLUME" >/dev/null 2>&1 || docker volume create "$APP_VOLUME" >/dev/null
docker volume inspect "$CACHE_VOLUME" >/dev/null 2>&1 || docker volume create "$CACHE_VOLUME" >/dev/null

docker run -d --rm --name "$DB_CONTAINER" --network "$NETWORK" \
    -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=cortendesk_test \
    -e MYSQL_USER=cortendesk_test -e MYSQL_PASSWORD=cortendesk_test "$DB_IMAGE" >/dev/null

ready=0
for _ in $(seq 1 60); do
    if docker run --rm --network "$NETWORK" "$IMAGE" php -r \
        'new PDO("mysql:host='"$DB_CONTAINER"';dbname=cortendesk_test", "cortendesk_test", "cortendesk_test");' >/dev/null 2>&1; then
        ready=1
        break
    fi
    sleep 2
done
[ "$ready" = 1 ] || { echo "the test database did not start" >&2; exit 1; }

docker run --rm --network "$NETWORK" \
    -v "$ROOT:/repo:ro" -v "$APP:/src:ro" -v "$APP_VOLUME:/repo/upstream/cortendesk" \
    -v "$CACHE_VOLUME:/root/.cache/composer" \
    -w /repo/upstream/cortendesk -e DB_HOST="$DB_CONTAINER" -e DB_DATABASE=cortendesk_test -e TEST_FILTER="$FILTER" "$IMAGE" bash -lc '
        set -euo pipefail
        rsync -a --delete --exclude /vendor --exclude .git --exclude node_modules --exclude .env /src/ /repo/upstream/cortendesk/
        composer install --no-interaction --no-progress --prefer-dist
        cp .env.example .env
        php artisan key:generate --ansi
        php artisan test ${TEST_FILTER:+"$TEST_FILTER"}
        php artisan lang:check
    '
