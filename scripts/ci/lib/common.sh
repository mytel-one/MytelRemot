# Shared settings for scripts/ci/*.sh. Source it from a script; do not run it.
# shellcheck shell=bash

CI_ROOT="${CI_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)}"

# The scripts run on a Linux host or in WSL: they need a Docker engine.
ci_require_docker() {
    command -v docker >/dev/null 2>&1 || {
        echo "error: docker is required (a Linux host or WSL)" >&2
        exit 2
    }
}

# A message that GitHub Actions shows as a notice; plain text elsewhere.
ci_notice() {
    local title="$1"
    shift
    if [ -n "${GITHUB_ACTIONS:-}" ]; then
        echo "::notice title=$title::$*"
    else
        echo "note: $*"
    fi
}
