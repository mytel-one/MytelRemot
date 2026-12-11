# MyTel Remote — Compatibility matrix

What the product is built for, and what was actually exercised. "Verified"
means a recorded run or test exists; "designed" means it is implemented and
not yet run. Nothing is called compatible because it is meant to be.

Last updated: 2026-12-11, in the night (no release; one private installation is
live on the public name of the product). The counts of the runs named here are
in `TEST_REPORT.md`.

## Server

| Component | Built for | State |
| --- | --- | --- |
| Processor | x86-64 (amd64) and arm64 | amd64: verified (image built, tests run). arm64: built by the `image` workflow, which was green at every push to the default branch of 2026-12-11 that was read, up to `e87467f`; never run on an arm64 host |
| Operating system of the host (installer) | Ubuntu 22.04 and 24.04, Debian 12 and 13 | installer unit tests on Debian 12 and Ubuntu 24.04 (at `2b6d108`: 408, 76 and 289 checks on each, none failed; the job passed again at `215b06a` and at `f1eb810`, its counts not read there; the same 408, 76 and 289 on the tree with the second form of the fix of DEF-027, by the coordinator); the end-to-end test on Debian 12, on GitHub at `076c162`, at `2b6d108` (249 checks, none failed), at `215b06a`, at `f1eb810` and at `e87467f` (the counts of the last three were not read). The installer ran for real on the private installation (2026-12-11: installed with built-in TLS, upgraded six times by the night, rolled back once, doctor, a manual backup and the daily schedule); the system of that host is not named here. Not run: Ubuntu 22.04, Debian 13 |
| Container engine | Docker Engine with its Compose plugin (installed by the installer when missing) | verified with Docker 29.10.1 and Compose 5.8.1 (`DEPLOYMENT.md`); on the GitHub runner with Docker 29.4.2 and Compose 5.1.3 (run 48812761097) |
| Memory | 1 GiB or more | measured at rest on test engines: 136–143 MiB with SQLite; plus 105–143 MiB with the MariaDB sidecar; plus 14–16 MiB with built-in TLS (`DEPLOYMENT.md`). On the private installation on 2026-12-11 (1362 MB, built-in TLS): console 109 MiB, proxy 10.7 MiB (`PERFORMANCE_REPORT.md`). A host under the reference size is DEF-002 |
| Disk | 10 GB free | designed |
| Database | SQLite (built in), MariaDB as a sidecar, an external MySQL or MariaDB | the smoke test at `076c162` and at `2b6d108` (2026-12-11), and again at `e9e5799`, at `ac2e144` and at `4b4f963` (the last three on the workstation), ran its four variants — sqlite, mariadb, external and tls — with 112 checks, none failed; in the images of `215b06a` and `f1eb810`, with one check more (DEF-026), 113, none failed. (Until 2026-12-10 this said: external, unit test only.) The end-to-end test at `2b6d108` installed with SQLite and with MariaDB as a private service, and backed up and restored both. **Read `external` right:** that variant of the smoke test is the one with ID and relay servers of one's own, not a database of one's own. An external MySQL or MariaDB is named in the unit tests of the installer only; no recorded run installed the product against one. The type the private installation uses was not read from its settings; a fact of the evening points to SQLite: its manual backup was tested with the integrity check of the SQLite database (CHG-012) |
| TLS | built in (Caddy), an existing proxy, or none | built-in TLS ran with Caddy's local authority only until 2026-12-10. Since 2026-12-11 it runs on the private installation with a certificate from Let's Encrypt (valid 2026-12-11 to 2027-03-11), trusted from a network outside; its renewal has not been seen. With HSTS switched on, the installation sent two `Strict-Transport-Security` headers, the proxy's and the console's, until the night of 2026-12-11 (DEF-026); since the rollback of CHG-016 it sends one. An existing proxy: covered by the end-to-end test of the installer |
| Ports | 80 and 443 with TLS, 8080 without, 21115–21119 TCP and 21116 UDP for the clients | published ports verified in the smoke test; the six TCP ports (443 and 21115 to 21119) were probed open from a network outside on 2026-12-11, three times (runs 48819987005, 48826854011 and 48863579644). Not probed on its own: udp 21116 |
| Console | PHP 8.3 or newer (8.5 in CI and in the image), Laravel 13.46, Livewire 4 | verified |
| Console, development tooling | PHP 8.4.1 or newer: Pest 5.4 and PHPUnit 13.4, which the lock file holds since dependency update PR #3 (2026-12-11), do not install on PHP 8.3; the test image uses 8.5 | the whole suite passed on 8.5 in `ci` at `1078e0b`, `d214a04`, `2b6d108`, `52b8b91`, `f1eb810`, `74e0ab1` and `e87467f`; not run on 8.3, 8.4 or 8.6. A production installation is not affected: it installs without the development packages |
| Console database in tests | MariaDB 10.6 and MySQL 8.4 | verified, both, in every `ci` run (`ci` green at `ecf3a44`, `4199e70` and `f6588ae`, and at `d214a04`, `2b6d108`, `52b8b91`, `f1eb810`, `74e0ab1` and `e87467f` on 2026-12-11: 2080 tests passed on each database in the last three) |
| ID and relay servers | Rust 1.100, the same image as the production build | their tests are a job of the `ci` workflow since 2026-12-10: 105 passed on 2026-12-10 (`CONTINUOUS_INTEGRATION.md`), and 105 passed, 0 failed, in the runs of `2b6d108`, `52b8b91`, `f1eb810`, `74e0ab1` and `e87467f` (the last two on the updated lock file of the servers). The binaries built from that lock file run on the private installation since its fifth upgrade (CHG-017); since the sixth (CHG-018) the image of `e87467f`, built from the same lock file, runs there, and `serde_json-1.0.157` was read in its binaries after both upgrades; no session went through them, and the `zstd` crates were not read in them. Not verified against real clients of the product's own build; the unmodified official client registered at them and opened a session on 2026-12-11, from the network of the installation and, in the evening, from a network outside (`TEST_REPORT.md`, section 9) |
| Website plugin (`website/`) | WordPress 6.5 or newer, PHP 8.0 or newer | run by its author in throwaway installations: WordPress 6.5.5, 6.6.2 and 7.2 with PHP 8.3, and WordPress 6.5.5 and 7.2 with PHP 8.0.30 (573 unit checks and 431 smoke checks on each); the syntax of every file under both PHP versions. Not started: WordPress 6.7 to 7.1. Not installed on the live website (`website/README.md`) |

## Browsers

Chromium is the only engine in which anything was exercised on 2026-12-11:
headless, and in the night also in a browser on Windows, for four pages. The
console and the browser client were checked by the main session and, in the
night, by the coordinator (self-checks); the website pages by the agent that
wrote them.

| Browser | Console | Browser client | Website package |
| --- | --- | --- | --- |
| Chromium, headless | sign-in page and dashboard in Persian and English, at desktop and phone width, on the private installation and over the public name; other pages captured at desktop width. In the night, in Chromium on Windows on the installation: the roles page in Persian (at 1366 and at 1160 px) and in English, and the devices page in Persian; no console error | its connect card and session top bar checked the same way. Before that, verified against a reference instance, on a local network path and over an external network path. Real sessions against the installed product on 2026-12-11, by the test tools of the project: one from the network of the installation to a device on that network, and three to a device on an external network, in English and in Persian. In the night, in Chromium on Windows: its page and the share page in Persian, at 1440 and at 390 px, in the Persian face. No session from a browser on an external network | the eight preview pages at 360, 768, 1024 and 1440 px: 32 of 32 pass |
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
Silicon runners were skipped by design. Until `758c7e4` the only change to the
workflows since `aba61ee` was the commit hash of the artifact action; since
`758c7e4` the lock file is the one of patch 12.

**The platforms of the release were fixed on 2026-12-11, by the owner
(`ARCHITECTURE_DECISIONS.md`, ADR-010): macOS and iOS are left out; Windows,
Linux and Android stay.** The two builds of the Apple platforms below are
evidence only: they are not published and they are not built again. On the
lock file of patch 12 the three platforms that stay were built again, started
by hand on `758c7e4`, and all three passed, unsigned.

| Client | Built for | State |
| --- | --- | --- |
| Windows | x86-64 and arm64, unsigned | built on `aba61ee` (run 48783146729): x86_64 and aarch64, plus the two bridge jobs; built again on `758c7e4` (run 48843255126): success (x86_64, 51,124,600 bytes, and aarch64, 47,251,743 bytes, unsigned); not started on a device |
| Linux | x86-64, DEB and RPM packages, AppImage, unsigned | built on `aba61ee` (run 48783154042): a DEB, two RPM packages and an AppImage; built again on `758c7e4` (run 48843277823): success (x86_64, one artefact, unsigned); not started on a device |
| macOS | x86-64 and arm64, unsigned | **left out on 2026-12-11 (ADR-010).** Built once on `aba61ee` (run 48783167589): x86_64 on an Intel runner, and aarch64 cross-built on an Intel runner; the native aarch64 job was skipped. Never started on a device; not published |
| Android | arm64-v8a, armeabi-v7a, x86-64, a universal APK and an AAB | built on `aba61ee` (run 48783160850); built again on `758c7e4` (run 48843319498): success (one artefact, unsigned; the jobs arm64-v8a, armeabi-v7a, x86_64, universal and AAB); signed with the throwaway debug key of the build runner; not started on a device |
| iOS | arm64, unsigned | **left out on 2026-12-11 (ADR-010).** Built once on `aba61ee` (run 48783174414), on an Intel runner; the native job was skipped. Never started on a device; not published |
| Unmodified RustDesk clients | RustDesk 1.4.1 and newer (encrypted signalling); 1.5 for WebRTC signalling, key exchange version 1, UDP hole punching and IPv6 | the protocol of RustDesk 1.5.5 was exercised with the headless test rig against a reference instance, and on 2026-12-11 against the product's own installation: from the network of the installation, and in the evening over the public Internet (the official client of the test device, on a network outside, to the browser client in the network of the installation: one session in English and two in Persian). Not through the relay; not with a browser on an external network |

## Languages

| Language | Console | E-mail | Browser client | Native client | Website package |
| --- | --- | --- | --- | --- | --- |
| Persian (fa-IR), right-to-left | complete in its catalogs; Persian digits and the Jalali calendar since 2026-12-11; checked in a browser at two widths on 2026-12-11, and on four more pages in the night. Outside the catalogs: the names and the descriptions of the built-in roles are English on the roles page (DEF-037) | complete, right-to-left | complete. The in-session toolbar, menus and file-transfer panel follow the document direction since DEF-006 was resolved (2026-12-10); a live session in Persian was seen on 2026-12-11, in two session tests to a device on an external network (the resolution in Persian digits and the transport in Persian words on the screen; `TEST_REPORT.md`, section 9). Not seen: the menus and the file-transfer panel of a session in Persian, on a device by hand. Its page and the share page take the Persian face since `2945d98` | translated upstream; the patch series completes the table and ties the layout to the chosen language. Unchecked on every device (`CLIENTS.md`) | complete |
| English (en-US) | complete | complete | complete | upstream's | complete |
| The thirteen other languages of the upstream console | as upstream: newer keys and pages appear in English | as upstream | as upstream | as upstream | not offered |

## Updating the matrix

Add a row when a platform or a component is added. Move a "designed" to
"verified" only with the run, test or measurement that proves it, named in
`TEST_REPORT.md`.
