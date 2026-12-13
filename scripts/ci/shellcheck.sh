#!/usr/bin/env bash
# ShellCheck every shell script under installer/, docker/, native/, scripts/
# and tests/ (the end-to-end rig scripts at the repository root), and the two
# scripts of the installation without a container that carry no ending.
#
#   scripts/ci/shellcheck.sh
#
# The official ShellCheck image is pinned by digest, so a local run (Linux
# host or WSL) and CI use the same version. Without scripts to check, the run
# ends with a notice.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

image='koalaman/shellcheck@sha256:58f379f5dc85dd049c9795f66706745f7cf9c8638f5149f4a5b87c0d42de4149' # v0.12.0

directories=(installer docker native scripts tests)
# Scripts without an ending in their name.
named=(native/cli/mytel-remote native/bin/service-run)

ci_require_docker

list="$(mktemp)"
trap 'rm -f "$list"' EXIT

# Tracked files when Git can read the tree, every file otherwise (a Windows
# worktree opened from WSL has no usable Git directory).
if git -C "$CI_ROOT" rev-parse --git-dir >/dev/null 2>&1; then
    git -C "$CI_ROOT" ls-files -- "${directories[@]}" \
        | grep -E '\.(sh|bash)$' > "$list" || true
else
    for dir in "${directories[@]}"; do
        [ -d "$CI_ROOT/$dir" ] || continue
        find "$CI_ROOT/$dir" -type f \( -name '*.sh' -o -name '*.bash' \) -print
    done | while IFS= read -r file; do
        printf '%s\n' "${file#"$CI_ROOT"/}"
    done > "$list"
fi
for file in "${named[@]}"; do
    [ -f "$CI_ROOT/$file" ] && printf '%s\n' "$file" >> "$list"
done
LC_ALL=C sort -u -o "$list" "$list"

if [ ! -s "$list" ]; then
    ci_notice "ShellCheck" "No shell scripts under ${directories[*]}."
    exit 0
fi

echo "ShellCheck on $(wc -l < "$list") script(s)."
sed 's/^/  /' "$list"

mapfile -t files < "$list"
# -x follows the sourced files through their "shellcheck source=" directives.
docker run --rm -v "$CI_ROOT:/mnt:ro" "$image" -x --source-path=SCRIPTDIR "${files[@]}"
