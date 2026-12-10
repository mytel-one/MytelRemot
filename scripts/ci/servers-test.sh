#!/usr/bin/env bash
# cargo test of the ID and relay servers, in the Rust image that builds them
# for the product image (docker/Dockerfile), pinned by digest.
#
#   scripts/ci/servers-test.sh [cargo test option...]
#
# Needs a Docker engine (a Linux host or WSL) and the submodule
# upstream/cortendesk-server/libs/hbb_common checked out. The checkout is
# mounted read-only; the copy the build needs, the build directory and the
# downloaded crates go to two named volumes that are removed when the script
# ends. Without a server tree the run ends with a notice.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

image='rust@sha256:18f976945a72e7862f00f6aa3b3c96e4abb0db4316dbb098498b0eb1b936c915' # 1.100, alpine

ci_require_docker

server="$CI_ROOT/upstream/cortendesk-server"
if [ ! -d "$server/src" ]; then
    ci_notice "ID and relay servers" "No server tree under upstream/cortendesk-server."
    exit 0
fi
if [ ! -f "$server/libs/hbb_common/Cargo.toml" ]; then
    echo "error: the submodule upstream/cortendesk-server/libs/hbb_common is not checked out (git submodule update --init)" >&2
    exit 2
fi

id="$(date +%s)-$$"
registry="mytel-remote-cargo-registry-$id"
build="mytel-remote-servers-target-$id"
# The build is bounded so that it cannot starve a machine that runs other
# things next to it; a bigger engine may raise both values.
cpus="${MYTEL_SERVERS_TEST_CPUS:-2}"
memory="${MYTEL_SERVERS_TEST_MEMORY:-3g}"
cleanup() {
    docker rm -f mytel-remote-servers-test >/dev/null 2>&1 || true
    docker volume rm "$registry" "$build" >/dev/null 2>&1 || true
}
trap cleanup EXIT
docker volume create "$registry" >/dev/null
docker volume create "$build" >/dev/null

# The same packages, the same build-time database and the same patches to the
# shared library as the server stage of docker/Dockerfile (the sqlx macros
# check their SQL against the database). The build script of the servers writes
# into their tree, so the tree is copied into the build volume first; nothing is
# written to the checkout.
docker run --rm --name mytel-remote-servers-test \
    --cpus "$cpus" --memory "$memory" -e CARGO_BUILD_JOBS="$cpus" \
    -v "$server:/src:ro" -v "$CI_ROOT/docker/patches/hbb_common:/patches:ro" \
    -v "$build:/work" -v "$registry:/cargo" \
    -e CARGO_HOME=/cargo -e DATABASE_URL=sqlite:///work/server/db_v2.sqlite3 \
    "$image" sh -c '
        apk add --no-cache git gcc musl-dev make perl >/dev/null
        mkdir -p /work/server
        cd /src && tar --exclude=./target -cf - . | tar -xf - -C /work/server
        cd /work/server/libs/hbb_common && rm -f .git
        # --ignore-whitespace: a checkout with CRLF line endings still applies.
        for patch in /patches/*.patch; do git apply --ignore-whitespace --whitespace=nowarn "$patch"; done
        cd /work/server && exec cargo test --locked "$@"
    ' sh "$@"
