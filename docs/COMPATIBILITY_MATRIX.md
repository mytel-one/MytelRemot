# MyTel Remote — Compatibility matrix

What the product is built for, and what was actually exercised. "Verified"
means a recorded run or test exists; "designed" means it is implemented and
not yet run. Nothing is called compatible because it is meant to be.

Last updated: 2026-12-11, evening (no release; one private installation is
live on the public name of the product). The counts of the runs named here are
in `TEST_REPORT.md`.

## Server

| Component | Built for | State |
| --- | --- | --- |
| Processor | x86-64 (amd64) and arm64 | amd64: verified (image built, tests run). arm64: built by the `image` workflow, which was green at every push to the default branch of 2026-12-11 that was read, up to `2b6d108`; never run on an arm64 host |
| Operating system of the host (installer) | Ubuntu 22.04 and 24.04, Debian 12 and 13 | installer unit tests on Debian 12 and Ubuntu 24.04 (at `2b6d108`: 408, 76 and 289 checks on each, none failed); the end-to-end test on Debian 12, on GitHub at `076c162` and at `2b6d108` (249 checks, none failed). The installer ran for real once, on the private installation (2026-12-11, built-in TLS); the system of that host is not named here. Not run: Ubuntu 22.04, Debian 13 |
| Container engine | Docker Engine with its Compose plugin (installed by the installer when missing) | verified with Docker 29.10.1 and Compose 5.8.1 (`DEPLOYMENT.md`); on the GitHub runner with Docker 29.4.2 and Compose 5.1.3 (run 48812761097) |
| Memory | 1 GiB or more | measured at rest on test engines: 136–143 MiB with SQLite; plus 105–143 MiB with the MariaDB sidecar; plus 14–16 MiB with built-in TLS (`DEPLOYMENT.md`). On the private installation on 2026-12-11 (1362 MB, built-in TLS): console 109 MiB, proxy 10.7 MiB (`PERFORMANCE_REPORT.md`). A host under the reference size is DEF-002 |
| Disk | 10 GB free | designed |
| Database | SQLite (built in), MariaDB as a sidecar, an external MySQL or MariaDB | the smoke test at `076c162` and at `2b6d108` (2026-12-11) ran its four variants — sqlite, mariadb, external and tls — with 112 checks, none failed. (Until 2026-12-10 this said: external, unit test only.) The end-to-end test at `2b6d108` installed with SQLite and with MariaDB as a private service, and backed up and restored both. **Read `external` right:** that variant of the smoke test is the one with ID and relay servers of one's own, not a database of one's own. An external MySQL or MariaDB is named in the unit tests of the installer only; no recorded run installed the product against one. Which type the private installation uses is not recorded |
| TLS | built in (Caddy), an existing proxy, or none | built-in TLS ran with Caddy's local authority only until 2026-12-10. Since 2026-12-11 it runs on the private installation with a certificate from Let's Encrypt (valid 2026-12-11 to 2027-03-11); its renewal has not been seen. An existing proxy: covered by the end-to-end test of the installer |
| Ports | 80 and 443 with TLS, 8080 without, 21115–21119 TCP and 21116 UDP for the clients | published ports verified in the smoke test; the web ports answer from a network outside; the device ports are not verified from outside |
| Console | PHP 8.3 or newer (8.5 in CI and in the image), Laravel 13.46, Livewire 4 | verified |
| Console, development tooling | PHP 8.4.1 or newer: Pest 5.4 and PHPUnit 13.4, which the lock file holds since dependency update PR #3 (2026-12-11), do not install on PHP 8.3; the test image uses 8.5 | the whole suite passed on 8.5 in `ci` at `1078e0b`, `d214a04` and `2b6d108`; not run on 8.3, 8.4 or 8.6. A production installation is not affected: it installs without the development packages |
| Console database in tests | MariaDB 10.6 and MySQL 8.4 | verified, both, in every `ci` run (`ci` green at `ecf3a44`, `4199e70` and `f6588ae`, and at `d214a04` and `2b6d108` on 2026-12-11: 2073 tests passed on each database in the last two) |
| ID and relay servers | Rust 1.100, the same image as the production build | their tests are a job of the `ci` workflow since 2026-12-10: 105 passed on 2026-12-10 (`CONTINUOUS_INTEGRATION.md`), and 105 passed, 0 failed, in the run of `2b6d108`. Not verified against real clients of the product's own build; the unmodified official client registered at them and opened a session on 2026-12-11 (`TEST_REPORT.md`, section 9) |
| Website plugin (`website/`) | WordPress 6.5 or newer, PHP 8.0 or newer | run by its author in throwaway installations: WordPress 6.5.5, 6.6.2 and 7.2 with PHP 8.3, and WordPress 6.5.5 and 7.2 with PHP 8.0.30 (573 unit checks and 431 smoke checks on each); the syntax of every file under both PHP versions. Not started: WordPress 6.7 to 7.1. Not installed on the live website (`website/README.md`) |

## Browsers

Chromium, headless, is the only engine in which anything was exercised on
2026-12-11. The console and the browser client were checked by the main
session (a self-check); the website pages by the agent that wrote them.

| Browser | Console | Browser client | Website package |
| --- | --- | --- | --- |
| Chromium, headless | sign-in page and dashboard in Persian and English, at desktop and phone width, on the private installation and over the public name; other pages captured at desktop width | its connect card and session top bar checked the same way. Before that, verified against a reference instance, on a local network path and over an external network path. No real session against the installed product | the eight preview pages at 360, 768, 1024 and 1440 px: 32 of 32 pass |
| Chrome and Edge by hand | not tested | not tested | not tested |
| Firefox | designed (no browser-specific code) | not tested | not tested |
| Safari; phones and tablets by hand | designed (no browser-specific code) | not tested | not tested |

## Clients

The five build pipelines are on the default branch since `4199e70`. Each
built once, by hand, on `aba61ee` on 2026-12-11 (Universal edition), and
every build passed. Every artefact of these workflows is unsigned, **no client
was started on a device**, and the compatibility checklist
(`clients/mytel-remote/compatibility-checklist.md`) was not run. The arm64
packages of macOS and iOS were built on Intel runners; the jobs on the Apple
Silicon runners were skipped by design. Since `aba61ee` the only change to the
workflows is the commit hash of the artifact action; no file a build compiles
changed. The builds have to run again after the lock update of the client that
is in preparation.

| Client | Built for | State |
| --- | --- | --- |
| Windows | x86-64 and arm64, unsigned | built on `aba61ee` (run 48783146729): x86_64 and aarch64, plus the two bridge jobs; not started on a device |
| Linux | x86-64, DEB and RPM packages, AppImage, unsigned | built on `aba61ee` (run 48783154042): a DEB, two RPM packages and an AppImage; not started on a device |
| macOS | x86-64 and arm64, unsigned | built on `aba61ee` (run 48783167589): x86_64 on an Intel runner, and aarch64 cross-built on an Intel runner; the native aarch64 job was skipped. Not started on a device |
| Android | arm64-v8a, armeabi-v7a, x86-64, a universal APK and an AAB | built on `aba61ee` (run 48783160850); signed with the throwaway debug key of the build runner; not started on a device |
| iOS | arm64, unsigned | built on `aba61ee` (run 48783174414), on an Intel runner; the native job was skipped. Not started on a device |
| Unmodified RustDesk clients | RustDesk 1.4.1 and newer (encrypted signalling); 1.5 for WebRTC signalling, key exchange version 1, UDP hole punching and IPv6 | the protocol of RustDesk 1.5.5 was exercised with the headless test rig against a reference instance, and on 2026-12-11 against the product's own installation from the network of the installation (the browser client to a device with the official client). Not from an external network, not through the relay |

## Languages

| Language | Console | E-mail | Browser client | Native client | Website package |
| --- | --- | --- | --- | --- | --- |
| Persian (fa-IR), right-to-left | complete; Persian digits and the Jalali calendar since 2026-12-11; checked in a browser at two widths on 2026-12-11 | complete, right-to-left | complete. The in-session toolbar, menus and file-transfer panel follow the document direction since DEF-006 was resolved (2026-12-10); a live Persian session with a remote device is not verified | translated upstream; the patch series completes the table and ties the layout to the chosen language. Unchecked on every device (`CLIENTS.md`) | complete |
| English (en-US) | complete | complete | complete | upstream's | complete |
| The thirteen other languages of the upstream console | as upstream: newer keys and pages appear in English | as upstream | as upstream | as upstream | not offered |

## Updating the matrix

Add a row when a platform or a component is added. Move a "designed" to
"verified" only with the run, test or measurement that proves it, named in
`TEST_REPORT.md`.
