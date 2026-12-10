#!/usr/bin/env bash
# The licence inventory: what the product is built from and under what
# licence, read from the lock files, the Dockerfiles and Compose files and
# the asset folders, and held against the allow-list in license_inventory.py.
#
#   scripts/ci/license-inventory.sh                          check the committed inventory
#   scripts/ci/license-inventory.sh --write                  rewrite licenses/ (then run without --write)
#   scripts/ci/license-inventory.sh --fetch-crates           read crates.io for the locked crates missing
#                                                            from licenses/cache/ (after a lock change)
#   scripts/ci/license-inventory.sh --fetch-git              the same for the git dependencies
#
# The official Python image is pinned by digest, so a local run (Linux host
# or WSL) and CI use the same interpreter. Without a fetch option the run
# needs no network: the tree is mounted read-only and nothing is written.
# With one, the tree is mounted read-write and only licenses/cache/ is written.
#
# Exit status: 0 when every runtime component carries a licence that is
# verified and admitted and the committed inventory is current; 1 for a
# licence finding or a stale inventory; 2 when an input cannot be read.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

image='python:3.12-alpine@sha256:f78d4aeebc7903c6a445e7480e2d765dc0f67e6d235564e66f1f556172e60612' # 3.12.16

ci_require_docker

mode=ro
for argument in "$@"; do
    case "$argument" in
        --write|--fetch-crates|--fetch-git) mode=rw ;;
    esac
done

# -I (isolated mode) keeps the interpreter to the standard library and to no
# module of the tree. The image's Python runs as the calling user, so the
# files it writes belong to that user on a Linux host.
exec docker run --rm --user "$(id -u):$(id -g)" -e HOME=/tmp -e PYTHONDONTWRITEBYTECODE=1 \
    -v "$CI_ROOT:/mnt:$mode" "$image" python3 -I /mnt/scripts/ci/license_inventory.py "$@"
