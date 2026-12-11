#!/usr/bin/env bash
# Build and start one headless test device (run on a Linux host or in WSL with Docker).
#
#   RIG_ID_SERVER=<id host> RIG_KEY='<public key>' RIG_API_SERVER=<console url> \
#   RIG_PASSWORD='<permanent password>' tests/e2e/rig/up.sh [device-name]
#
# Optional: RIG_RELAY_SERVER, RIG_NETWORK (docker network the server is attached to).
# The device appears in the console after a few seconds; its RustDesk ID is printed.
set -eu

# RIG_DIR overrides the folder when this script is piped into bash instead of run by path.
HERE="${RIG_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)}"
NAME="${1:-rig-device}"
IMAGE="mytel-rig-device:local"
# The revision of the entrypoint the image has to carry (the label mytel.rig.entrypoint in
# device/Dockerfile; raise both together). An image behind it is built again.
ENTRYPOINT_REVISION=3

: "${RIG_ID_SERVER:?RIG_ID_SERVER is required}"
: "${RIG_KEY:?RIG_KEY is required}"
: "${RIG_API_SERVER:?RIG_API_SERVER is required}"
: "${RIG_PASSWORD:?RIG_PASSWORD is required}"

[ "$(docker image inspect "$IMAGE" --format "{{index .Config.Labels \"mytel.rig.entrypoint\"}}" 2>/dev/null)" = "$ENTRYPOINT_REVISION" ] \
    || docker build -q -t "$IMAGE" "$HERE/device"

ARGS=(--network "${RIG_NETWORK:-bridge}")
if [ -n "${RIG_RELAY_SERVER:-}" ]; then ARGS+=(-e "RIG_RELAY_SERVER=$RIG_RELAY_SERVER"); fi

docker rm -f "$NAME" >/dev/null 2>&1 || true
docker run -d --name "$NAME" "${ARGS[@]}" --memory 800m \
    -e "RIG_ID_SERVER=$RIG_ID_SERVER" -e "RIG_KEY=$RIG_KEY" \
    -e "RIG_API_SERVER=$RIG_API_SERVER" -e "RIG_PASSWORD=$RIG_PASSWORD" "$IMAGE" >/dev/null
sleep 30
# The plain device ID is not stored when a server key is set; the server log names it.
docker exec "$NAME" bash -c "grep -h -o 'Generated id [0-9]*' /root/.local/share/logs/RustDesk/server/* 2>/dev/null | tail -1"
docker exec "$NAME" bash -c 'tail -2 /tmp/rustdesk-password.log 2>/dev/null'
