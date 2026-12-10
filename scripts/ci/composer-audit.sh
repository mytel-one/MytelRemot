#!/usr/bin/env bash
# composer audit --locked on the console, with one documented exception.
#
#   scripts/ci/composer-audit.sh
#
# The advisory database states the affected versions of some advisories for
# two release branches in one line, for example ">=12.45.0|<13.27.0": every
# release from 12.45.0 up to 12.67 on the one branch, every 13.x below
# 13.27.0 on the other. Composer reads the first part as unbounded and reports
# such an advisory for every later release. These entries are left out while
# the locked release is outside their real range, and count again as soon as
# the lock moves back inside it. Every other advisory fails the run, exactly
# as `composer audit` does. The entries and their sources are in
# composer-audit.php next to this file.
#
# On GitHub the audit runs with the PHP and Composer of the runner. Locally it
# runs in the development image (a Linux host or WSL; nothing is installed on
# the host).
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

if [ -n "${GITHUB_ACTIONS:-}" ]; then
    exec bash "$here/lib/composer-audit-run.sh" "$CI_ROOT"
fi

# shellcheck source=lib/dev-container.sh
. "$here/lib/dev-container.sh"

dev_container_require_docker

# The script is piped to the shell instead of being run as a file, so that a
# checkout with Windows line endings works too.
docker run --rm -i \
    -v "$MYTEL_ROOT:/mnt:ro" -v "$MYTEL_COMPOSER_CACHE_VOLUME:/root/.cache/composer" \
    "$MYTEL_PHP_IMAGE" bash -s /mnt <"$here/lib/composer-audit-run.sh"
