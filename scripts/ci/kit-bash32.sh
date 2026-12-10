#!/usr/bin/env bash
# Run the checks of the native client build kit under bash 3.2, the default
# shell of macOS. The kit is written for that shell as well as for current
# ones: its first macOS build stopped on an associative array (2026-12-10),
# which bash 3.2 does not have.
#
#   scripts/ci/kit-bash32.sh
#
# The image is pinned by digest, so a local run (Linux host or WSL) and CI
# use the same shell. Without a build kit the run ends with a notice.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

image='bash@sha256:c96e207d53f6a1cd1758e53319fb534940b0715547f0db50b498e36db743015a' # 3.2.57

ci_require_docker

if [ ! -d "$CI_ROOT/clients/mytel-remote" ]; then
    ci_notice "Build kit on bash 3.2" "No build kit under clients/mytel-remote."
    exit 0
fi

echo "Build kit on $(docker run --rm "$image" bash -c 'bash --version' | head -1)."
# The checks are piped to the shell instead of being run as a file, so that a
# checkout with Windows line endings works too.
docker run --rm \
    -v "$CI_ROOT/clients/mytel-remote:/kit:ro" \
    -v "$here/kit-bash32-checks.sh:/checks.sh:ro" \
    "$image" bash -c 'tr -d "\r" < /checks.sh | bash'
