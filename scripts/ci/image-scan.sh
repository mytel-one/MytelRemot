#!/usr/bin/env bash
# Scan the container image with Trivy for HIGH and CRITICAL vulnerabilities
# that have a fix. Unfixed ones are reported by Trivy's output only.
#
#   scripts/ci/image-scan.sh                 build docker/Dockerfile from this tree, then scan
#   scripts/ci/image-scan.sh --image REF     scan an existing image reference
#
# The official Trivy image is pinned by digest. docker/Dockerfile is
# maintained separately from this script: when it does not exist in a commit,
# or when the image reference is not in the registry, the run ends with a
# notice.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

image='ghcr.io/aquasecurity/trivy@sha256:6c905f47039ccead7e05e9c452b9a880e02d5a410d7eb6b70fa71fd9f7f54a36' # 0.77.0
dockerfile="$CI_ROOT/docker/Dockerfile"

ci_require_docker

usage() {
    echo "usage: $0 [--image REF]" >&2
    exit 2
}

scan() {
    local reference="$1"
    docker run --rm -v /var/run/docker.sock:/var/run/docker.sock "$image" \
        image --quiet --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed --exit-code 1 "$reference"
}

case "${1:-}" in
    --image)
        reference="${2:-}"
        [ -n "$reference" ] && [ "$#" -eq 2 ] || usage
        if docker manifest inspect "$reference" >/dev/null 2>&1; then
            echo "Scanning $reference."
            scan "$reference"
        else
            ci_notice "Image scan" "$reference is not in the registry; nothing to scan."
        fi
        ;;
    '')
        if [ ! -f "$dockerfile" ]; then
            ci_notice "Image scan" "docker/Dockerfile does not exist in this commit; nothing to build or scan."
            exit 0
        fi
        echo "Building $dockerfile."
        docker build --file "$dockerfile" --tag mytel-remote:scan "$CI_ROOT"
        echo "Scanning the image built from this commit."
        scan mytel-remote:scan
        ;;
    *)
        usage
        ;;
esac
