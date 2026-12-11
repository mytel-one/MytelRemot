#!/usr/bin/env bash
# Known vulnerabilities in the locked Rust dependencies, read with cargo audit from the
# advisory database of RustSec (https://github.com/rustsec/advisory-db). A vulnerability
# that is open in a lock file and not on the accepted list of that lock file fails the run.
#
#   scripts/ci/advisories_check.sh <Cargo.lock> <accepted advisories> [<Cargo.lock> <accepted advisories> ...]
#
# The paths are relative to the root of the repository. A lock file is read together with
# its list of accepted advisories, one line per advisory that stays open on purpose:
#
#   RUSTSEC-YYYY-NNNN: reason
#
# A line whose advisory the lock no longer carries as a vulnerability fails the run as well: it
# is stale. What cargo audit reports as unsound, unmaintained or yanked is printed and fails
# nothing; a line of the list that names one is stale.
#
# The official Rust image is pinned by digest, so a local run (Linux host or WSL) and CI
# use the same compiler and the same cargo-audit, which scripts/ci/lib/advisories-run.sh
# builds from its source on crates.io. Nothing is installed on the host. The run needs a
# network: crates.io for the tool, GitHub for the advisory database.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

image='rust@sha256:af306cfa71d987911a781c37b59d7d67d934f49684058f96cf72079c3626bfe0' # rust:1.88-bookworm (built 2025-06-26)

ci_require_docker

usage() {
    echo "usage: $0 <Cargo.lock> <accepted advisories> [<Cargo.lock> <accepted advisories> ...]" >&2
    exit 2
}

[ "$#" -ge 2 ] && [ $(( $# % 2 )) -eq 0 ] || usage

pairs=()
while [ "$#" -ge 2 ]; do
    for path in "$1" "$2"; do
        [ -f "$CI_ROOT/$path" ] || { echo "error: $path is not a file in the repository" >&2; exit 2; }
    done
    pairs+=("$1" "$2")
    shift 2
done

# The script is piped to the shell instead of being run as a file, so that a checkout
# with Windows line endings works too.
tr -d "\r" <"$here/lib/advisories-run.sh" | docker run --rm -i \
    -v "$CI_ROOT:/mnt:ro" "$image" bash -s -- "${pairs[@]}"
