# External-network probe

`probe.sh` checks the public entry points of a deployment from wherever it runs: name
resolution, the six TCP ports (HTTPS, NAT type test, signalling, relay, browser
signalling, browser relay), the console version endpoint over TLS, certificate trust and
the redirect from plain HTTP to HTTPS.

`device.sh` starts the headless test device (see `../rig/README.md`) against a public
server and keeps it online. With `E2E_API_TOKEN` set, it confirms through the console
API that the device is registered before it starts waiting. While it is online, a
console user on another network opens a real session to it: that is the end-to-end
proof that signalling and relay work between two different networks. (On
2026-12-11 the sessions were opened from the network of the installation; that
proof is still to be made.)

```bash
E2E_SERVER=<public host> E2E_CONSOLE_URL=<console base url> tests/e2e/wan/probe.sh
E2E_SERVER=<public host> E2E_CONSOLE_URL=<console base url> E2E_SERVER_KEY='<public key>' \
E2E_DEVICE_PASSWORD='<permanent password>' tests/e2e/wan/device.sh wan-test-device 20
```

`E2E_EXPECT_HTTP_REDIRECT=0` skips the port 80 check for deployments whose TLS is
terminated by a proxy in front of the product.

## Session from a browser

`session.mjs` signs in to the console, opens the browser client to a registered
device, waits until the canvas has the size of the remote picture (a canvas that
received no frame keeps the default 300 x 150), writes down the figure of frames
per second as information, types on the remote computer, moves the pointer,
clicks Disconnect and takes a screenshot at each step. The result is one JSON
line; the exit code is non-zero when the session does not open or the picture
is not drawn. The disconnect is not checked: the step is recorded after the
click, whatever it did.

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
the typed command created the file on the device. Run on 2026-12-11 from another
network against the product's own installation: see below.

**What ran on 2026-12-11.** The workflow ran four times by hand from a computer
of GitHub. The first run (48818138381) passed the probe and could not start the
device (a script of the rig was not executable in the repository; fixed in
`e9e5799`). The second (48819987005), the third (48826854011) and the fourth
(48863579644, at 19:56 UTC, against the installation on the image of
`e87467f`; its device stayed online five minutes and was removed afterwards)
passed: the
probe and the registration of the device over the public Internet. The sessions
to that device were opened from a browser in the network of the installation,
not from the computer of GitHub: so the path that is proven is the one of a
device that is away, not the one of a user that is away. No session followed
the fourth run. udp 21116 was not
probed on its own.

## What it does not prove

- UDP 21116 is not probed directly; a session that reaches the device across two
  networks is the evidence for it.
- Audio, file transfer and clipboard are not exercised; they are checked in the
  interactive acceptance scenarios.
