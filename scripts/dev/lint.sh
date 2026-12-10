#!/usr/bin/env bash
# Check the console's PHP formatting with Laravel Pint, in a container.
#
#   scripts/dev/lint.sh                       whole console tree, report only
#   scripts/dev/lint.sh check <path>...       these paths, report only
#   scripts/dev/lint.sh fix <path>...         rewrite these paths
#
# Paths are relative to upstream/cortendesk. `fix` requires explicit paths and
# rewrites PHP files in the working tree: it refuses to run on the whole tree,
# because the vendored upstream code was not written for the current rule set
# (31 files differ today) and a whole-tree fix would mix formatting into
# unrelated changes.
#
# Exit status: 1 when a file is not formatted as the rules require.
# The same rules run in CI on the changed files (scripts/ci/pint-changed.sh).
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=../ci/lib/dev-container.sh
. "$here/../ci/lib/dev-container.sh"

usage() {
    echo "usage: $0 [check [path ...] | fix <path ...>]" >&2
    echo "       paths are relative to upstream/cortendesk" >&2
    exit 2
}

# Without arguments: the whole tree, report only.
mode="${1:-check}"
[ "$mode" = "check" ] || [ "$mode" = "fix" ] || usage
[ "$#" -eq 0 ] || shift

if [ "$mode" = "fix" ] && [ "$#" -eq 0 ]; then
    echo "error: fix rewrites files, so it needs explicit paths" >&2
    usage
fi

# A path must stay inside the console tree and outside generated directories.
for path in "$@"; do
    case "$path" in
        ''|/*|..|*/..|../*|*/../*|vendor|vendor/*|node_modules|node_modules/*|.git|.git/*|.env|.env*)
            die "refusing path: $path"
            ;;
    esac
    [ -e "$MYTEL_APP/$path" ] || die "no such path in upstream/cortendesk: $path"
done

dev_container_require_docker

if [ "$mode" = "fix" ]; then
    access="rw"
else
    access="ro"
fi

dev_container_run "$access" "$mode" "$@" <<'SNIPPET'
set -euo pipefail
. /scripts/ci/lib/prepare-console-volume.sh

mode="$1"
shift

status=0
if [ "$#" -gt 0 ]; then
    if [ "$mode" = "fix" ]; then
        vendor/bin/pint --config pint.json --no-interaction "$@" || status=$?
    else
        vendor/bin/pint --config pint.json --test --no-interaction "$@" || status=$?
    fi
else
    vendor/bin/pint --config pint.json --test --no-interaction || status=$?
fi

# Pint rewrote the copy in the volume; write the changed PHP files back.
if [ "$mode" = "fix" ]; then
    status=0
    for path in "$@"; do
        if [ -d "/app/$path" ]; then
            rsync -a --no-owner --no-group -c --prune-empty-dirs \
                --include='*/' --include='*.php' --exclude='*' --out-format='written: %n' \
                "/app/$path/" "/src/$path/"
        else
            rsync -a --no-owner --no-group -c --out-format='written: %n' "/app/$path" "/src/$path"
        fi
    done
fi
exit "$status"
SNIPPET
