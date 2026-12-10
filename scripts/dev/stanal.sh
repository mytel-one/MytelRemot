#!/usr/bin/env bash
# Run PHPStan (Larastan) on the console, in a container.
#
#   scripts/dev/stanal.sh                       phpstan.neon as committed
#   scripts/dev/stanal.sh --level=5             any "phpstan analyse" option
#   scripts/dev/stanal.sh --clear-result-cache   analyse everything again
#
# Exit status: non-zero when PHPStan reports an error.
# The same analysis runs in CI (.github/workflows/ci.yml).
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=../ci/lib/dev-container.sh
. "$here/../ci/lib/dev-container.sh"

dev_container_require_docker

dev_container_run ro "$@" <<'SNIPPET'
set -euo pipefail
. /scripts/ci/lib/prepare-console-volume.sh

vendor/bin/phpstan analyse --configuration=phpstan.neon --no-progress --memory-limit=1G "$@"
SNIPPET
