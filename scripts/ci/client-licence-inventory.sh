#!/usr/bin/env bash
# The licence inventory of the native clients: what the client is built from
# and under what licence, read from the lock files of the applied RustDesk tree
# (the copies under licenses/native-client/locks/) and the caches under
# licenses/cache/native-client/, and held against the allow-list in
# license_inventory.py.
#
#   scripts/ci/client-licence-inventory.sh --check         the committed files equal what the tree produces
#   scripts/ci/client-licence-inventory.sh --write         rewrite licenses/ from the committed lock copies and
#                                                          the caches (then run without --write)
#   scripts/ci/client-licence-inventory.sh --fetch-crates  read crates.io for the locked crates missing from
#                                                          the cache (after the lock moved)
#   scripts/ci/client-licence-inventory.sh --fetch-pub     the same for pub.dev
#   scripts/ci/client-licence-inventory.sh --git-requests  print the GitHub API requests still open, as JSON
#   scripts/ci/client-licence-inventory.sh --git-answers   read the answers from standard input and keep them
#
# The lock copies are taken from an applied tree with a Python of the host, next
# to that tree (the container cannot see it):
#
#   python3 -I scripts/ci/client_licence_inventory.py --tree <applied tree> --write
#
# The official Python image is pinned by digest, so a local run (Linux host
# or WSL) and CI use the same interpreter. Without a fetch option the container
# has no network: the run reads the tree only. The tree is mounted read-only
# and nothing is written, except with --write, --fetch-crates, --fetch-pub and
# --git-answers, which mount it read-write; only licenses/ is written then.
#
# Exit status: 0 when the committed files equal what the tree produces; 1 for
# a missing or stale file (and, with --gate, for a finding a release must not
# ship with); 2 when an input cannot be read, or an entry of a lock has no
# cached answer.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

image='python:3.12-alpine@sha256:f78d4aeebc7903c6a445e7480e2d765dc0f67e6d235564e66f1f556172e60612' # 3.12.16

ci_require_docker

mode=ro
offline=(--network none)
for argument in "$@"; do
    case "$argument" in
        --write|--fetch-crates|--fetch-pub|--git-answers) mode=rw ;;
    esac
    case "$argument" in
        --fetch-crates|--fetch-pub) offline=() ;;
    esac
done

# -I (isolated mode) keeps the interpreter to the standard library and to no
# module of the tree. The image's Python runs as the calling user, so the
# files it writes belong to that user on a Linux host.
exec docker run --rm ${offline[@]+"${offline[@]}"} --user "$(id -u):$(id -g)" -e HOME=/tmp -e PYTHONDONTWRITEBYTECODE=1 \
    -v "$CI_ROOT:/mnt:$mode" "$image" python3 -I /mnt/scripts/ci/client_licence_inventory.py "$@"
