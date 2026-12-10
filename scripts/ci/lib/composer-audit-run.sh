#!/usr/bin/env bash
# Runs `composer audit --locked` on the console and applies the documented
# exception to its answer. Run it where PHP and Composer are installed: on the
# GitHub runner, or inside the development image. scripts/ci/composer-audit.sh
# decides which one and starts this script there.
#
#   scripts/ci/lib/composer-audit-run.sh <repository root>
#
# The audit writes its answer as data to a file; the filter next to it reads
# that file and the lock file and starts no process. No argument of this
# script reaches Composer: the options of the audit are fixed here.
set -uo pipefail

root="${1:?the root of the repository}"
console="$root/upstream/cortendesk"
[ -f "$console/composer.lock" ] || { echo "composer-audit: composer.lock not found under upstream/cortendesk" >&2; exit 2; }

answer=$(mktemp)
errors=$(mktemp)
trap 'rm -f "$answer" "$errors"' EXIT

status=0
(cd "$console" && composer audit --locked --no-interaction --format=json) </dev/null >"$answer" 2>"$errors" || status=$?
cat "$errors" >&2

php "$root/scripts/ci/composer-audit.php" "$answer" "$console/composer.lock" "$status" </dev/null
