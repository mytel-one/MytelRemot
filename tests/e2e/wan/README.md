# External-network probe

`probe.sh` checks the public entry points of a deployment from wherever it runs: name
resolution, the six TCP ports (HTTPS, NAT type test, signalling, relay, browser
signalling, browser relay), the console version endpoint over TLS, certificate trust and
the redirect from plain HTTP to HTTPS.

`device.sh` starts the headless test device (see `../rig/README.md`) against a public
server and keeps it online. With `E2E_API_TOKEN` set, it confirms through the console
API that the device is registered before it starts waiting. While it is online, a
console user on another network opens a real session to it: that is the end-to-end
proof that signalling and relay work between two different networks.

```bash
E2E_SERVER=<public host> E2E_CONSOLE_URL=<console base url> tests/e2e/wan/probe.sh
E2E_SERVER=<public host> E2E_CONSOLE_URL=<console base url> E2E_SERVER_KEY='<public key>' \
E2E_DEVICE_PASSWORD='<permanent password>' tests/e2e/wan/device.sh wan-test-device 20
```

`E2E_EXPECT_HTTP_REDIRECT=0` skips the port 80 check for deployments whose TLS is
terminated by a proxy in front of the product.

## Session from a browser

`session.mjs` signs in to the console, opens the browser client to a registered
device, waits until the remote screen is drawn and frames arrive, types on the remote
computer, moves the pointer, disconnects and takes a screenshot at each step. The
result is one JSON line; the exit code is non-zero when the session does not open.

```bash
E2E_CONSOLE_URL=<console base url> E2E_CONSOLE_USERNAME=<user> E2E_CONSOLE_PASSWORD=<password> \
E2E_DEVICE_ID=<device id> E2E_DEVICE_PASSWORD=<device password> node session.mjs shots
```

It needs the `playwright` package next to the script. `E2E_TEXT` (default
`touch /tmp/e2e-wan-ok`) must contain only unshifted characters: automation sends a
capital letter or a symbol such as `>` without the Shift key and the remote computer
receives the unshifted key. Check the file on the device afterwards; only the device
proves that the keystrokes arrived.

Verified on 2026-12-10 against an unmodified reference instance on the development
machine: sign-in, session opened in 1.3 seconds over the relay, screen 1280x800,
the typed command created the file on the device. Not yet run from another network.

## What it does not prove

- UDP 21116 is not probed directly; a session that reaches the device across two
  networks is the evidence for it.
- Audio, file transfer and clipboard are not exercised; they are checked in the
  interactive acceptance scenarios.
