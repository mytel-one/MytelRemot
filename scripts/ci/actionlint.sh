#!/usr/bin/env bash
# actionlint on every workflow file: YAML syntax, runner labels, expression
# types, and ShellCheck and Pyflakes on the embedded scripts. The image does
# the same checks locally (Linux host or WSL) and in CI.
#
#   scripts/ci/actionlint.sh [actionlint option...]
#
# Two extra checks of this repository's rules:
#   1. Every third-party action is pinned to a full commit SHA and carries a
#      version comment: uses: owner/action@<40 hex digits> # v1.2.3#   2. The workflows are linted a second time with the SHA replaced by the
#      version from that comment. actionlint validates input names only for
#      actions named by version, and only for the versions in its built-in
#      table: a mistyped input is otherwise just a warning on GitHub, with the
#      default silently applied. On 2026-12-10 the table did not cover any of
#      the versions pinned here, so inputs were checked by hand against each
#      action's action.yml at the pinned commit.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

image='rhysd/actionlint@sha256:b1934ee5f1c509618f2508e6eb47ee0d3520686341fec936f3b79331f9315667' # 1.7.12

# uses: owner/action@<40 hex digits> # <version: optional v, then a digit>
pinned='^[[:space:]]*(- )?uses:[[:space:]]+[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+(/[A-Za-z0-9_./-]+)?@[0-9a-f]{40}[[:space:]]+# v?[0-9][^[:space:]]*[[:space:]]*$'
local_reference='^[[:space:]]*(- )?uses:[[:space:]]+(\./|docker://)'

ci_require_docker

files=()
for file in "$CI_ROOT"/.github/workflows/*.yml "$CI_ROOT"/.github/workflows/*.yaml; do
    [ -f "$file" ] || continue
    files+=("${file#"$CI_ROOT"/}")
done

if [ "${#files[@]}" -eq 0 ]; then
    ci_notice "actionlint" "No workflow files under .github/workflows/."
    exit 0
fi

echo "actionlint on ${#files[@]} workflow file(s)."
printf '  %s\n' "${files[@]}"

# Check 1: pinning. Check 2: a copy with the version from the comment in place
# of the SHA.
unpinned=0
by_version="$(mktemp -d)"
# The image runs as an unprivileged user: it must be able to read the copy.
chmod 755 "$by_version"
trap 'rm -rf "$by_version"' EXIT
for file in "${files[@]}"; do
    mkdir -p "$by_version/$(dirname "$file")"
    sed -E 's#^([[:space:]]*(- )?uses:[[:space:]]+[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+(/[A-Za-z0-9_./-]+)?)@[0-9a-f]{40}[[:space:]]+#\1@#' \
        "$CI_ROOT/$file" > "$by_version/$file"
    while IFS= read -r line; do
        if [[ "$line" =~ $local_reference ]]; then
            continue
        fi
        if [[ ! "$line" =~ $pinned ]]; then
            echo "not pinned to a commit SHA with a version comment: $file: $line" >&2
            unpinned=1
        fi
    done < <(grep -E '^[[:space:]]*(- )?uses:' "$CI_ROOT/$file")
done
if [ "$unpinned" -ne 0 ]; then
    echo "Pin third-party actions as: uses: owner/action@<40 hex digits> # v1.2.3 (the tag the SHA belongs to)" >&2
    exit 1
fi

docker run --rm -v "$CI_ROOT:/repo:ro" -w /repo "$image" "$@" "${files[@]}"
docker run --rm -v "$by_version:/repo:ro" -w /repo "$image" "$@" "${files[@]}"
