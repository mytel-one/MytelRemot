#!/usr/bin/env bash
# Check the PHP formatting of the files a change touches, with Laravel Pint.
# This is what CI runs: the vendored upstream code is not formatted to the
# current rule set (31 files differ), so only changed files are required to
# pass. A file that is touched must be clean afterwards.
#
#   scripts/ci/pint-changed.sh
#
# Environment (CI sets them; all optional):
#   CI_BASE_SHA   the previous tip of the branch, for push events
#   CI_BASE_REF   the branch to compare with, for pull requests
#   PINT_BIN      default vendor/bin/pint, relative to upstream/cortendesk
#
# The base is the first of these that is usable: CI_BASE_SHA, the fork point
# from CI_BASE_REF, the previous commit. With no history at all, every PHP
# file is checked. Blade templates are left out: Pint's whole-tree run does
# not visit them either.
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
app="$root/upstream/cortendesk"
prefix="upstream/cortendesk/"
pint_bin="${PINT_BIN:-vendor/bin/pint}"

notice() {
    if [ -n "${GITHUB_ACTIONS:-}" ]; then
        echo "::notice title=Pint::$*"
    else
        echo "note: $*"
    fi
}

# Prints the paths (relative to the repository root, NUL separated) of the PHP
# files that changed. Runs in the current shell so that a failing Git command
# fails the check instead of producing an empty list.
changed_php_files() {
    local base

    if [ -n "${CI_BASE_SHA:-}" ] && git -C "$root" cat-file -e "${CI_BASE_SHA}^{commit}" 2>/dev/null; then
        base="$CI_BASE_SHA"
    elif [ -n "${CI_BASE_REF:-}" ] \
        && git -C "$root" rev-parse -q --verify "refs/remotes/origin/${CI_BASE_REF}^{commit}" >/dev/null 2>&1; then
        base="$(git -C "$root" merge-base "refs/remotes/origin/$CI_BASE_REF" HEAD)"
    elif git -C "$root" rev-parse -q --verify 'HEAD~1^{commit}' >/dev/null 2>&1; then
        base="HEAD~1"
    else
        git -C "$root" ls-files -z -- "$prefix*.php"
        return
    fi
    git -C "$root" diff --name-only -z --no-renames --diff-filter=ACMR "$base" HEAD -- "$prefix*.php"
}

list="$(mktemp)"
trap 'rm -f "$list"' EXIT
changed_php_files > "$list"

files=()
while IFS= read -r -d '' path; do
    case "$path" in
        *.blade.php) continue ;;
    esac
    [ -f "$root/$path" ] || continue
    files+=("${path#"$prefix"}")
done < "$list"

if [ "${#files[@]}" -eq 0 ]; then
    notice "No changed PHP files to check."
    exit 0
fi

echo "Checking the formatting of ${#files[@]} changed PHP file(s)."
cd "$app"
"$pint_bin" --config pint.json --test --no-interaction "${files[@]}"
