# Shared settings for the local validation scripts in scripts/dev/.
# Source it from a script; do not run it.
# shellcheck shell=bash
#
# The scripts need a Docker engine (a Linux host or WSL). Nothing is installed
# on the host: the console tree is copied into a named volume, the Composer
# dependencies are installed there and the tools run in the development image
# that scripts/dev/test-php.sh also uses.

MYTEL_ROOT="${MYTEL_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)}"
MYTEL_APP="$MYTEL_ROOT/upstream/cortendesk"
MYTEL_PHP_IMAGE="${MYTEL_PHP_IMAGE:-mytel-remote-php-dev:local}"

# Volume names carry a short hash of the repository path, so several worktrees
# can run their checks at the same time. The Composer cache is shared with the
# test runner.
_MYTEL_NS="$(printf '%s' "$MYTEL_ROOT" | sha256sum | cut -c1-8)"
export MYTEL_APP_VOLUME="mytel-remote-tools-app-$_MYTEL_NS"
export MYTEL_COMPOSER_CACHE_VOLUME="mytel-remote-test-composer-$_MYTEL_NS"

die() {
    echo "error: $*" >&2
    exit 2
}

dev_container_require_docker() {
    command -v docker >/dev/null 2>&1 || die "docker is required (a Linux host or WSL)"
    [ -d "$MYTEL_APP" ] || die "console tree not found at $MYTEL_APP"
    docker image inspect "$MYTEL_PHP_IMAGE" >/dev/null 2>&1 \
        || docker build -q -f "$MYTEL_ROOT/docker/dev/Dockerfile.php" \
            -t "$MYTEL_PHP_IMAGE" "$MYTEL_ROOT/docker/dev" >/dev/null
    docker volume inspect "$MYTEL_APP_VOLUME" >/dev/null 2>&1 || docker volume create "$MYTEL_APP_VOLUME" >/dev/null
    docker volume inspect "$MYTEL_COMPOSER_CACHE_VOLUME" >/dev/null 2>&1 \
        || docker volume create "$MYTEL_COMPOSER_CACHE_VOLUME" >/dev/null
}

# dev_container_run ro|rw [argument...]
#
# Runs the shell snippet from standard input in the development image, with
# the arguments as "$@". Inside the container:
#   /app        a copy of the console tree, with vendor/ installed
#   /src        the working tree of upstream/cortendesk (ro, or rw to write)
#   /scripts    this repository's scripts/ directory, read-only
# Start the snippet with `. /scripts/ci/lib/prepare-console-volume.sh`.
dev_container_run() {
    local access="${1:?ro or rw}"
    shift
    docker run --rm -i \
        -v "$MYTEL_APP:/src:$access" \
        -v "$MYTEL_APP_VOLUME:/app" \
        -v "$MYTEL_COMPOSER_CACHE_VOLUME:/root/.cache/composer" \
        -v "$MYTEL_ROOT/scripts:/scripts:ro" \
        -w /app "$MYTEL_PHP_IMAGE" bash -s -- "$@"
}
