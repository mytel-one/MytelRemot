#!/usr/bin/env bash
# GitHub Actions step of actions/prepare/action.yml: compose the configuration of the build
# and run apply.sh. The build environment goes to GITHUB_ENV, so every later step of the job
# has it. Nothing here downloads or builds a client.
set -euo pipefail

KIT=$(cd "$GITHUB_ACTION_PATH/../.." && pwd)
[ -n "${RUNNER_TEMP:-}" ] && [ -n "${GITHUB_ENV:-}" ] || {
  echo "prepare.sh runs only inside a GitHub Actions job" >&2
  exit 1
}
CONF=$RUNNER_TEMP/mytel-editions.conf
cp "$KIT/editions.conf" "$CONF"

# A value given to the workflow replaces the one in the file. The file is data, so a value
# must not carry anything a shell could read.
UNSAFE='["`\\$]'
set_official() { # <NAME> <value>
  local name=$1 value=$2
  [ -n "$value" ] || return 0
  if [[ $value =~ $UNSAFE ]]; then
    echo "::error::invalid value for MYTEL_OFFICIAL_$name"
    exit 1
  fi
  awk -v key="MYTEL_OFFICIAL_$name=" -v line="MYTEL_OFFICIAL_$name=\"$value\"" '
    index($0, key) != 1 { print } END { print line }' "$CONF" >"$CONF.new"
  mv "$CONF.new" "$CONF"
}
set_official ID_SERVER "$ID_SERVER"
set_official RELAY_SERVER "$RELAY_SERVER"
set_official API_SERVER "$API_SERVER"
set_official PUBLIC_KEY "$PUBLIC_KEY"

args=(--repo "$GITHUB_WORKSPACE/$RUSTDESK_DIR" --edition "$EDITION" --conf "$CONF" --env-out "$GITHUB_ENV")
if [ -n "$VERSION" ]; then args+=(--version "$VERSION"); fi
if [ -n "$BUILD_NUMBER" ]; then args+=(--build-number "$BUILD_NUMBER"); fi
bash "$KIT/apply.sh" "${args[@]}"
