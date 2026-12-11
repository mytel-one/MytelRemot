#!/usr/bin/env bash
# Register the headless test device at a MyTel Remote server and keep it online.
#
#   E2E_SERVER=<public host> E2E_CONSOLE_URL=<console base url> E2E_SERVER_KEY='<public key>' \
#   E2E_DEVICE_PASSWORD='<permanent password>' tests/e2e/wan/device.sh <device-name> [minutes]
#
# Prints the device ID once the client is up. With E2E_API_TOKEN (a console token that
# may read devices) the script also confirms from the server side that the device is
# registered before it starts waiting.
set -eu

SERVER="${E2E_SERVER:?E2E_SERVER is required}"
CONSOLE_URL="${E2E_CONSOLE_URL:?E2E_CONSOLE_URL is required}"
CONSOLE_URL="${CONSOLE_URL%/}"
NAME="${1:?device name is required}"
MINUTES="${2:-20}"

export RIG_ID_SERVER="$SERVER"
export RIG_API_SERVER="$CONSOLE_URL"
export RIG_KEY="${E2E_SERVER_KEY:?E2E_SERVER_KEY is required}"
export RIG_PASSWORD="${E2E_DEVICE_PASSWORD:?E2E_DEVICE_PASSWORD is required}"
RIG_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../rig" && pwd)"
export RIG_DIR

# Called through bash: a checkout that does not keep the executable bit of the
# file (a tar export, a file system without modes) can still start the device.
bash "$RIG_DIR/up.sh" "$NAME" >"/tmp/$NAME.start" 2>&1 || {
    cat "/tmp/$NAME.start"
    exit 1
}
sed 's/^/   /' "/tmp/$NAME.start"

ID=$(grep -o 'Generated id [0-9]*' "/tmp/$NAME.start" | grep -o '[0-9]*$' || true)
if [ -z "$ID" ]; then
    echo "the device did not report an ID"
    docker exec "$NAME" tail -n 30 /tmp/rustdesk-server.log 2>/dev/null || true
    exit 1
fi
echo "device id: $ID"
echo "device name: $NAME"

if [ -n "${E2E_API_TOKEN:-}" ]; then
    registered=""
    for _ in $(seq 1 18); do
        answer=$(curl --silent --show-error --max-time 20 -H "Authorization: Bearer $E2E_API_TOKEN" \
            "$CONSOLE_URL/api/v1/devices?id=$ID" || true)
        if printf '%s' "$answer" | grep -q "$ID"; then
            registered=yes
            break
        fi
        sleep 10
    done
    if [ -n "$registered" ]; then
        echo "registered at the console: yes"
    else
        echo "registered at the console: NOT FOUND"
        docker exec "$NAME" tail -n 30 /tmp/rustdesk-server.log 2>/dev/null || true
        exit 1
    fi
fi

echo "online for $MINUTES minutes"
sleep $((MINUTES * 60))
