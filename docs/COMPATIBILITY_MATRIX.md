# MyTel Remote — Compatibility matrix

What the product is built for, and what was actually exercised. "Verified"
means a recorded run or test exists; "designed" means it is implemented and
not yet run. Nothing is called compatible because it is meant to be.

Last updated: 2026-12-10 (nothing released, nothing deployed).

## Server

| Component | Built for | State |
| --- | --- | --- |
| Processor | x86-64 (amd64) and arm64 | amd64: verified (image built, tests run). arm64: designed; not run |
| Operating system of the host (installer) | Ubuntu 22.04 and 24.04, Debian 12 and 13 | installer unit tests on Debian 12 and Ubuntu 24.04; the end-to-end test on Debian 12. Not run: Ubuntu 22.04, Debian 13, a real host |
| Container engine | Docker Engine with its Compose plugin (installed by the installer when missing) | verified with Docker 29.10.1 and Compose 5.8.1 |
| Memory | 1 GiB or more | measured at rest: 136–143 MiB with SQLite; plus 105–143 MiB with the MariaDB sidecar; plus 14–16 MiB with built-in TLS. A host under the reference size is DEF-002 |
| Disk | 10 GB free | designed |
| Database | SQLite (built in), MariaDB as a sidecar, an external MySQL or MariaDB | SQLite and MariaDB: verified in the smoke test of the four deployments. External: unit test only |
| TLS | built in (Caddy), an existing proxy, or none | built-in TLS ran with Caddy's local authority only: no public certificate yet. An existing proxy: covered by the end-to-end test of the installer |
| Ports | 80 and 443 with TLS, 8080 without, 21115–21119 TCP and 21116 UDP for the clients | published ports verified in the smoke test |
| Console | PHP 8.3 or newer (8.5 in CI), Laravel 13.46, Livewire 4 | verified |
| Console database in tests | MariaDB 10.6 and MySQL 8.4 | verified, both, in every `ci` run |
| ID and relay servers | Rust 1.100, the same image as the production build | their tests are a job of the `ci` workflow since 2026-12-10; the result is in `docs/TEST_REPORT.md` |

## Browsers

| Browser | Console | Browser client (in session) |
| --- | --- | --- |
| Chromium (and Chrome, Edge) | verified in an automated Chromium; not tested by hand on the others | verified against a reference instance, on a local network path and over an external network path |
| Firefox | designed (no browser-specific code) | not tested |
| Safari | designed (no browser-specific code) | not tested |

## Clients

| Client | Built for | State |
| --- | --- | --- |
| Windows | x86-64 and arm64, unsigned | pipeline under repair; no package yet |
| Linux | x86-64, DEB and RPM packages, unsigned | pipeline under repair; no package yet |
| macOS | x86-64 and arm64, unsigned | pipeline under repair; no package yet |
| Android | arm64-v8a, armeabi-v7a, x86-64, a universal APK and an AAB, unsigned | pipeline under repair; no package yet |
| iOS | arm64, unsigned | pipeline under repair; no package yet |
| Unmodified RustDesk clients | RustDesk 1.4.1 and newer (encrypted signalling); 1.5 for WebRTC signalling, key exchange version 1, UDP hole punching and IPv6 | the protocol of RustDesk 1.5.5 was exercised with the headless test rig against a reference instance; not yet against the product image |

## Languages

| Language | Console | E-mail | Browser client |
| --- | --- | --- | --- |
| Persian (fa-IR), right-to-left | complete | complete, right-to-left | complete; the in-session toolbar, menus and file-transfer panel are not yet mirrored (DEF-006) |
| English (en-US) | complete | complete | complete |
| The thirteen other languages of the upstream console | as upstream: newer keys and pages appear in English | as upstream | as upstream |

## Updating the matrix

Add a row when a platform or a component is added. Move a "designed" to
"verified" only with the run, test or measurement that proves it, named in
`docs/TEST_REPORT.md`.
