# End-to-end test rig

A headless "customer computer" for real remote-desktop tests against a MyTel Remote
server. It runs the unmodified official RustDesk Linux client (1.5.5, package SHA-256
pinned in `device/Dockerfile`) on a virtual X display with a visible terminal, so a
browser session can be checked by what happens **on the device**, not only on the screen.

## What it verified on 2026-12-10

Against an unmodified reference instance of the upstream product running locally:

| Check | Result | Evidence |
|---|---|---|
| Device registers at the ID server with the server public key | passed | device row appeared in the console with status `active` |
| Permanent password set through the client | passed | `rustdesk --password` answered `Done!` |
| Browser client shows the remote screen | passed | screenshot of the remote terminal in the browser |
| Keyboard typed in the browser reaches the device | passed | `touch /tmp/e2eok` typed through the web client created the file on the device |
| Mouse moved and clicked in the browser reaches the device | passed | pointer position on the device changed |

The same procedure is the template for the acceptance scenarios of the product itself.

## What it verified on 2026-12-11

Against the product's own installation, on the image the project builds, reached through
the official name of the service. The device ran on the host of the installation (on its
network) and the browser on a workstation of the local network. **Not tested here: the path
from an external network** (the public port forwards), which is the `e2e-wan` workflow.

| Check | Result | Evidence |
|---|---|---|
| Device registers at the ID server of the product with its public key | passed | the session's top bar showed the device as online; a device row was in the console |
| Permanent password set through the client | passed | `rustdesk --password` answered `Done!` |
| Browser client opens a session to the device | passed | opened in 1.7 s, remote screen 1280×800 drawn at 7–8 frames a second, transport `WebRTC, direct`, no console error |
| Keyboard typed in the browser reaches the device | passed | `touch /tmp/e2e-prod-ok` typed through the web client created the file on the device, and the screenshot shows the command in the remote terminal |

The first attempt of that day failed for a reason of the rig, and the rig was changed for
it: a dialog of the window manager took the keyboard focus, and the test terminal stood in
a corner while the test clicks the centre of the picture. The helper that showed the dialog
now does nothing, and the terminal sits in the middle of the screen. The device, its rows
and its account were removed from the installation afterwards.

## Build and start

On a Linux host or in WSL with Docker:

```bash
RIG_ID_SERVER=<id host> RIG_KEY='<server public key>' RIG_API_SERVER=<console url> \
RIG_PASSWORD='<permanent password>' tests/e2e/rig/up.sh lab-pc-01
```

Optional variables: `RIG_RELAY_SERVER` (defaults to the ID server) and `RIG_NETWORK`
(the Docker network the server container is attached to). The script builds the image
when there is none or when it is behind the entrypoint (a label in `device/Dockerfile`
and `ENTRYPOINT_REVISION` in `up.sh` say which is current), starts one container, waits
for registration and prints the RustDesk ID.

## Controlling it

1. Sign in to the console and open **Web Client** (or start a session from the device list).
2. Enter the printed device ID and the permanent password.
3. Type into the terminal and verify the effect inside the device:

```bash
docker exec lab-pc-01 ls -la /tmp/e2eok
docker exec lab-pc-01 bash -c 'DISPLAY=:99 xdotool getmouselocation'
```

## Known limits

- One device per container; start several containers for several devices.
- The root `--service` process of the client is intentionally not started: without a
  logind session it kills the server process. The server process alone handles sessions.
- Audio, file transfer and multi-monitor behaviour of the device are not exercised.
- Keyboard automation must send uppercase characters with an explicit Shift key.
- The image is for tests only and must never be published as a product artifact.
