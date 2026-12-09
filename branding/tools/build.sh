#!/usr/bin/env bash
# Rebuild the MyTel Remote brand rasters (branding/svg, branding/png, the
# console's favicon and brand images) inside a throw-away container.
# Needs a Docker engine on a Linux host or in WSL; nothing is installed on
# the host. Deterministic: the same sources give the same files.
#
#   branding/tools/build.sh              # build the tool image if missing, then run
#
# From Windows (Git Bash), for the "design" worktree:
#   MSYS_NO_PATHCONV=1 wsl -e bash -c "tr -d '\r' < /mnt/c/Users/<you>/Documents/GLM/MytelRemote-wt/design/branding/tools/build.sh | bash -s"
set -euo pipefail

ROOT="${MYTEL_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}"
IMAGE="mytel-remote-brand-tools:local"

docker image inspect "$IMAGE" >/dev/null 2>&1 \
    || docker build -q -t "$IMAGE" "$ROOT/branding/tools" >/dev/null

exec docker run --rm -v "$ROOT:/repo:rw" -w /repo "$IMAGE" python /repo/branding/tools/build.py --repo /repo
