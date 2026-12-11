#!/usr/bin/env bash
# Start a virtual desktop with a visible test application and the RustDesk server.
# Server settings arrive as environment variables:
#   RIG_ID_SERVER    ID server host (required)
#   RIG_RELAY_SERVER relay server host (defaults to the ID server)
#   RIG_KEY          server public key (required)
#   RIG_API_SERVER   console API base URL (required for presence in the console)
#   RIG_PASSWORD     permanent password for unattended access
# The root "service" process is deliberately not started: without a logind
# session it kills the server. The server process alone handles connections.
set -eu
CONFIG=/root/.config/rustdesk
mkdir -p "$CONFIG"
{
    echo "rendezvous_server = '${RIG_ID_SERVER}:21116'"
    echo "nat_type = 1"
    echo "serial = 0"
    echo ""
    echo "[options]"
    echo "custom-rendezvous-server = '${RIG_ID_SERVER}'"
    echo "relay-server = '${RIG_RELAY_SERVER:-$RIG_ID_SERVER}'"
    echo "key = '${RIG_KEY}'"
    echo "api-server = '${RIG_API_SERVER}'"
} > "$CONFIG/RustDesk2.toml"
chmod 600 "$CONFIG/RustDesk2.toml"

rm -f /tmp/.X99-lock 2>/dev/null || true
mkdir -p /tmp/.X11-unix
chmod 1775 /tmp/.X11-unix
Xvfb :99 -screen 0 1280x800x24 -nolisten tcp >/tmp/xvfb.log 2>&1 &
sleep 1
fluxbox >/tmp/fluxbox.log 2>&1 &
# The test terminal sits in the middle of the screen: a test that clicks the centre of the
# remote picture to give it the focus lands inside it, whatever the letterboxing.
xterm -geometry 100x30+340+190 -title "MyTel Remote test app" >/tmp/xterm.log 2>&1 &
sleep 3
# The shell in the terminal replaces the title it was started with, so the window is found
# by its class, not by a name that is gone a moment later.
xdotool search --onlyvisible --class xterm windowactivate --sync >/dev/null 2>&1 || true

export DISPLAY=:99
rustdesk --server >/tmp/rustdesk-server.log 2>&1 </dev/null &
sleep 20
if [ -n "${RIG_PASSWORD:-}" ]; then
    rustdesk --password "${RIG_PASSWORD}" >/tmp/rustdesk-password.log 2>&1 || echo "setting the password failed"
fi
echo "rig: device id: $(grep -E '^id' "$CONFIG/RustDesk.toml" 2>/dev/null | head -1)"
# Stay as the init process so that stopped children are reaped.
while true; do sleep 3600 & wait $!; done
