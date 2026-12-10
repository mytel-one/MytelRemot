#!/usr/bin/env bash
# Scan the history of the checked-out ref for secrets with gitleaks: every
# commit behind it, so a key that was committed and removed is still found.
# Other branches are scanned by their own runs; a run's verdict is about the
# ref it runs on, not about what another branch once contained.
#
#   scripts/ci/gitleaks.sh
#
# The official gitleaks image is pinned by digest. The rules are gitleaks's
# defaults plus the explained exceptions in .github/gitleaks.toml. Findings
# are printed with the secret redacted.
#
# The scan reads Git history, so the checkout must be a complete repository:
# CI checks out with fetch-depth 0. From WSL, a Windows worktree does not
# work (its .git link is a Windows path); scan a Linux-side clone instead:
#   GITLEAKS_REPO_DIR=/path/to/clone scripts/ci/gitleaks.sh
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

image='zricethezav/gitleaks@sha256:c00b6bd0aeb3071cbcb79009cb16a60dd9e0a7c60e2be9ab65d25e6bc8abbb7f' # v8.30.1
repo_dir="${GITLEAKS_REPO_DIR:-$CI_ROOT}"

ci_require_docker

[ -d "$repo_dir/.git" ] || {
    echo "error: $repo_dir is not a Git repository (a worktree's .git file points elsewhere)" >&2
    exit 2
}
[ -f "$repo_dir/.github/gitleaks.toml" ] || {
    echo "error: $repo_dir/.github/gitleaks.toml is missing" >&2
    exit 2
}

# --log-opts replaces gitleaks's default "--full-history --all": only the
# history of HEAD is scanned, not every branch in the repository.
exec docker run --rm -w /repo -v "$repo_dir:/repo:ro" "$image" \
    git /repo --config /repo/.github/gitleaks.toml --log-opts=--full-history \
    --no-banner --verbose --redact=100 --exit-code 1
