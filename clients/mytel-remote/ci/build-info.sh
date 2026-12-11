#!/usr/bin/env bash
# Prints build-info.json of one MyTel Remote client artefact: the product, the edition, the
# version and build number, the platform, and which sources, tools and workflow run produced
# it. The clients-*.yml workflows write it next to the files of the artefact, before the
# checksums, so that every download says what it is without being opened.
#
# Usage: build-info.sh --platform NAME --arch NAME [--arch NAME ...] --artefact NAME
#                      [--tree DIR] [--tool NAME=VALUE ...]
#   --platform   windows, linux, macos, android or ios
#   --arch       one architecture of the artefact; repeat it for a set (Android)
#   --artefact   name of the artefact; its files start with it
#   --tree       the prepared RustDesk tree that was built; its commit is recorded (optional)
#   --tool       a toolchain identity to record, for example flutter=3.24.5 (optional, repeat)
#
# Required environment: MYTEL_EDITION, MYTEL_PRODUCT_VERSION and MYTEL_BUILD_NUMBER, the build
# environment of apply.sh. The variables of a GitHub Actions job are read when they exist.
# Nothing here downloads, builds or runs an artefact. Runs on bash 3.2.
set -euo pipefail

HERE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
die() { echo "build-info.sh: $*" >&2; exit 1; }

# The product name that inspect-artifact.sh looks for in every built file.
PRODUCT='MyTel Remote'
PLATFORM=; ARTEFACT=; TREE=; ARCHES=(); TOOLS=()
while [ $# -gt 0 ]; do
  case $1 in
    --platform) PLATFORM=$2; shift 2 ;;
    --arch) ARCHES+=("$2"); shift 2 ;;
    --artefact) ARTEFACT=$2; shift 2 ;;
    --tree) TREE=$2; shift 2 ;;
    --tool) TOOLS+=("$2"); shift 2 ;;
    *) die "unknown argument: $1" ;;
  esac
done

case $PLATFORM in windows | linux | macos | android | ios) ;; *) die "--platform must be windows, linux, macos, android or ios (got '${PLATFORM:-none}')" ;; esac
[ "${#ARCHES[@]}" -gt 0 ] || die "--arch is required"
[ -n "$ARTEFACT" ] || die "--artefact is required"
for name in MYTEL_EDITION MYTEL_PRODUCT_VERSION MYTEL_BUILD_NUMBER; do
  [ -n "${!name:-}" ] || die "$name is not set (export the build environment of apply.sh)"
done
case $MYTEL_EDITION in universal | official) ;; *) die "MYTEL_EDITION must be universal or official (got '$MYTEL_EDITION')" ;; esac

# A JSON string: backslash and the double quote are the only characters that have to be escaped.
json() { printf '%s' "$1" | sed -e 's/\\/\\\\/g' -e 's/"/\\"/g'; }

# The upstream identities are read from apply.sh, which refuses any other source, so that the
# two files cannot disagree.
pinned() { # <variable of apply.sh>
  sed -n "s/^$1=\([0-9a-f]\{40\}\)\( .*\)*\$/\1/p" "$HERE/../apply.sh"
}
UPSTREAM_COMMIT=$(pinned RUSTDESK_COMMIT)
HBB_COMMON_COMMIT=$(pinned HBB_COMMON_COMMIT)
[ -n "$UPSTREAM_COMMIT" ] && [ -n "$HBB_COMMON_COMMIT" ] || die "cannot read the upstream commits from apply.sh"
TREE_COMMIT=null
if [ -n "$TREE" ]; then
  [ -d "$TREE" ] || die "--tree: not a directory: $TREE"
  head=$(git -C "$TREE" rev-parse HEAD 2>/dev/null) || die "--tree: not a git checkout: $TREE"
  [ "$head" = "$UPSTREAM_COMMIT" ] || die "--tree is at $head, expected $UPSTREAM_COMMIT (tag 1.5.5)"
  TREE_COMMIT="\"$head\""
fi

# A value of the environment, or null: the JSON of a missing value.
env_json() { # <NAME>
  if [ -n "${!1:-}" ]; then printf '"%s"' "$(json "${!1}")"; else printf 'null'; fi
}
# The page of the workflow run, or null outside a job.
run_url_json() {
  if [ -n "${GITHUB_SERVER_URL:-}" ] && [ -n "${GITHUB_REPOSITORY:-}" ] && [ -n "${GITHUB_RUN_ID:-}" ]; then
    printf '"%s/%s/actions/runs/%s"' "$(json "$GITHUB_SERVER_URL")" "$(json "$GITHUB_REPOSITORY")" "$(json "$GITHUB_RUN_ID")"
  else
    printf 'null'
  fi
}

# The kit is the directory tree above this script; inside a job it is a checkout of the
# repository, so its commit names the patch series, the artwork and the workflows.
KIT_COMMIT=null
if kit_head=$(git -C "$HERE/../.." rev-parse HEAD 2>/dev/null); then
  KIT_COMMIT="\"$kit_head\""
else
  # Not a reason to lose a finished build, but it must not pass unnoticed either.
  echo "::warning::build-info: the commit of the build kit could not be read" >&2
fi

# bash 3.2 reports an empty array as an unbound variable under set -u: "${arr[@]+${arr[@]}}"
# is the form that stays empty there.
arches_json=$(
  first=1
  for arch in ${ARCHES[@]+"${ARCHES[@]}"}; do
    [ -n "$arch" ] || die "--arch needs a value"
    [ "$first" = 1 ] || printf ', '
    first=0
    printf '"%s"' "$(json "$arch")"
  done
)
tools_json=$(
  first=1
  for tool in ${TOOLS[@]+"${TOOLS[@]}"}; do
    name=${tool%%=*}
    value=${tool#*=}
    [ -n "$name" ] && [ "$value" != "$tool" ] || die "--tool takes NAME=VALUE (got '$tool')"
    [ "$first" = 1 ] || printf ', '
    first=0
    printf '"%s": "%s"' "$(json "$name")" "$(json "$value")"
  done
)

cat <<JSON
{
  "product": "$PRODUCT",
  "edition": "$MYTEL_EDITION",
  "version": "$MYTEL_PRODUCT_VERSION",
  "build_number": "$MYTEL_BUILD_NUMBER",
  "artefact": "$(json "$ARTEFACT")",
  "platform": "$PLATFORM",
  "arch": [$arches_json],
  "signing": $(env_json SIGNING),
  "upstream": {
    "project": "https://github.com/rustdesk/rustdesk",
    "tag": "1.5.5",
    "commit": "$UPSTREAM_COMMIT",
    "hbb_common_commit": "$HBB_COMMON_COMMIT",
    "built_tree_commit": $TREE_COMMIT
  },
  "kit": {
    "repository": $(env_json GITHUB_REPOSITORY),
    "commit": $KIT_COMMIT
  },
  "tools": {${tools_json}},
  "run": {
    "workflow": $(env_json GITHUB_WORKFLOW),
    "job": $(env_json GITHUB_JOB),
    "id": $(env_json GITHUB_RUN_ID),
    "attempt": $(env_json GITHUB_RUN_ATTEMPT),
    "url": $(run_url_json),
    "ref": $(env_json GITHUB_REF),
    "runner": "$(json "${RUNNER_OS:-unknown} ${RUNNER_ARCH:-unknown} ${ImageVersion:-}")"
  },
  "built_at": "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
}
JSON
