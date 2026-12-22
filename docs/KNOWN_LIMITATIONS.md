# MyTel Remote — Known limitations

Everything a customer, an operator or the next engineer must know before
relying on the product, as it is on the date below. A limitation leaves this
file only when the change that removes it is on the default branch and a
test or a recorded run proves it.

Last updated: 2026-12-22 (the release `1.0.5` is published, after `1.0.4` and
`1.0.3`; the tags `v1.0.0` and `v1.0.1` were withdrawn before publication; one
private installation is live on the public name of the product and still runs
`1.0.2`). Until 2026-12-10 this line read "nothing released, nothing deployed".

## Release state

- **The current published release is `1.0.5`**, a full release, on `d2617a7`,
  pushed and published on 2026-12-21. Its image of both architectures is on
  Docker Hub (`dashsaman/mytel-remote:1.0.5`, also under `1.0` and `latest`;
  digest `sha256:f7a476130bad1526097b8eb62380a461ebab5078e8cd0cb45fce99a97cba68de`)
  and on GitHub Container Registry. It was not run on a real machine: the lab of
  real machines no longer exists. What was run is in `TEST_REPORT.md`, sections 13
  and 14: the Docker way end to end on GitHub, the installation without a
  container with the files of the release on two machines with systemd that are
  containers of the workstation, and the one command of the README without Docker
  from the public release on two such machines. **The one command with Docker
  from a public release was not run outside GitHub for 1.0.4 and 1.0.5.** The four
  evidence files of the release are signed with the key of the project
  (`RELEASE_SIGNING.md`); no client is released and no image and no installer
  package is signed. The defects the two releases close are DEF-106 to DEF-115 in
  `DEFECT_REGISTER.md`.
- **The release before it, `1.0.4`**, on `1637a68` (published on 2026-12-21),
  carries one defect of display (DEF-114: the disk line of `doctor` on an
  installation without a container printed its number twice) and one wrong
  sentence in `build-info.json` (DEF-115); its image stays on Docker Hub under its
  version tag.
- **The release before it, `1.0.3`**, on `a6fea97`, published on 2026-12-21.
  Both one-line installers were run with the
  files of the tag and the published image on five fresh machines (Ubuntu
  22.04, 24.04 and 26.04; Debian 12 and 13), and the two commands of the README
  as they stand from the public release on two of them
  (`TEST_REPORT.md`, section 12). What the release changes is in its notes; the defects it
  closes are DEF-090 to DEF-105 in `DEFECT_REGISTER.md`.
- **The first published release was `1.0.2`** (2026-12-13). It was marked as a
  pre-release for some hours, until the owner made it a full release. The
  release progression is alpha, beta, release candidate, stable. **Two tags
  before it were withdrawn before publication, and their installer files
  should not be used:** `v1.0.0` (`ebcb19b`: the one command of the Docker way
  could not add the repository of Docker on a server without Docker, DEF-079,
  and the two bootstraps read the address of a private copy of a release
  differently, DEF-078) and `v1.0.1` (`94625b6`: the image the workflow
  published for it named its version as `v1.0.1`, and the installer of the tag
  refused it, DEF-080). Their drafts say so. The images `1.0.0` and `1.0.1` on
  the registries are the images of those commits and run. The package on
  GitHub Container Registry is private: the public pulls the image from Docker
  Hub.
- **`latest` is the image of `1.0.3`.** The `image` workflow moves `latest` on
  every tag of a version; for `1.0.3` the three tags point to one digest.
  The installer never uses `latest`: it names the version.
- **The evidence of the release `1.0.3`.** The ten installer files and bundles were
  made by the `image` workflow on the tag and checked against the tag, file by file
  and by their checksums, before publication. `SHA256SUMS`, `build-info.json` and the
  two SBOMs of the image were attached by the `release` workflow on the event of the
  publication (run 50859229908, its five jobs green), and the fourteen assets were
  downloaded again from a workstation with no credential, every file matching its
  checksum. The four files are signed with the OpenPGP key of the project: the
  signatures and the public key were added to the release, and the signatures were
  verified again from the public addresses with no credential (`RELEASE_SIGNING.md`;
  `TEST_REPORT.md`, section 12).
- **One installation runs, and it is the owner's, and it runs `1.0.2`.** Since
  2026-12-11 a private installation is live on the public name of the product;
  since 2026-12-13 at 17:08 UTC it runs the published image of `1.0.2`
  (CHG-020). It was not moved to `1.0.3`: on 2026-12-21 its server did not
  answer (`CHANGE_MANAGEMENT.md`, CHG-021). No customer installation exists.
- **The installation without a container is in the releases `1.0.2` and
  `1.0.3`.** In `1.0.3` its one command was run with the files of the tag on
  fresh machines of each of the five systems, and the way from `1.0.2` up and
  back on three of them (`TEST_REPORT.md`, section 12). What was not tested on
  it is listed below.
- Of 353 requirements, 71 are verified with recorded evidence
  (`docs/acceptance/status.txt`, pass of 2026-12-21). No requirement is
  blocked. Code that exists is not a verified requirement.

## Infrastructure

- **The image is on Docker Hub under the tag of the release `1.0.2` (`1.0.2`,
  `1.0`, `latest`; run 49132216657, the digest read again from the
  workstation), under the tags of the two withdrawn tags (`1.0.0` and `1.0.1`;
  runs 49109113069 and 49122594530), and under `main`.** `main` is a
  pre-release build. (Until 2026-12-11
  there was `main` only, run 48825489280; DEF-001 closed. The documentation
  did not name the image then, and it had not been pulled and installed on
  the installation of the owner.) That copy was the image
  of `52b8b91` until 19:58 UTC of that day; since then it is the image the
  `image` workflow built from `e87467f`, copied by the manual job (run
  48863689701). Its architectures were not read again from the workstation:
  the authentication service of the registry did not answer that network at
  that hour. The copy is the same manifest the workflow builds, which named
  linux/amd64 and linux/arm64 at its read of the afternoon. The `image`
  workflow publishes to GitHub Container Registry, and that package is
  private.
- **The production router is shared** with live voice, VPN and website
  services (DEF-003). The controlled change for the public exposure was made
  on 2026-12-11, one rule at a time with an armed rollback, and the health
  checks of the other services were identical before and after
  (`CHANGE_MANAGEMENT.md`, CHG-004). The six TCP ports (443, 21115 to 21119)
  were probed open from a network outside on 2026-12-11, and the workflow for a
  real device from an external network (`e2e-wan`) passed three times, its
  variables and secret being set. Still open: UDP 21116 is not probed on its own; no
  session was opened from a browser on an external network (the devices of the
  tests were outside, the browsers in the network of the installation); and the
  installation sees a device under the router's own address, so its records do
  not show where a device connects from.
- The deployment host has less memory than the reference target (DEF-002):
  1362 MB. The stack needs about 120 MiB at rest on it
  (`PERFORMANCE_REPORT.md`); capacity for large installations is not measured.
- **The token of the engineering machine** could not read the alerts of the
  dependency updater or write the secrets the `e2e-wan` workflow needs, and it
  cannot pull the package of the image. On 2026-12-11 the owner gave a token
  with full access to the repository: the alerts were read, and the variables
  and the secret of the test are set. The package on GitHub Container Registry
  stays private. The owner should rotate the token after the project
  (`SECURITY_AUDIT.md`).
- **E-mail is not configured on the installation**: no invitation and no
  verification code is sent.
- **The daily backup schedule is on, and its first automatic run has not been
  seen** (the timer is enabled and active; the next run was announced for
  2026-12-12 02:33:17 UTC). A manual backup was made and tested first; backups
  stay on the server only.

## The installation without a container

The guide is `docs/INSTALL_NATIVE.md`; the evidence is in `docs/TEST_REPORT.md`
(the update of 2026-12-13).

- **Its one command was run against the public release** (`1.0.2`), on
  2026-12-13, on fresh x86-64 machines of Ubuntu 24.04 and Debian 12 of a
  test host: installed on both, exit code 0 after 334 s and 531 s, most of it
  the download of the bundle on that network, and the checks after it passed.
  Before that, the bundles built on GitHub were installed on four fresh
  machines from a private copy of the folder of a release, which has the
  names of a release but is not the public address, with the files of
  `v1.0.0`, of `v1.0.1` and of `1.0.2` (`TEST_REPORT.md`).
- **Not tested:** the arm64 bundle on an arm64 machine (it is built, and its
  programs are started during the build); the issuance of a certificate by
  Let's Encrypt through this way; a reverse proxy of one's own (`--tls proxy`)
  from end to end; a session with a device on an installation made this way.
- **The database is SQLite** on this way. MariaDB and MySQL exist in the
  installation with Docker only.
- **One package can be installed into the system:** logrotate, when the
  machine lacks it, as a Debian started from a cloud image does. The installer
  adds it with the package manager of the machine, so the machine must reach
  its package mirrors. When that fails, the installation ends with a warning
  and the log files grow until something else removes them; `doctor` repeats
  the warning.
- **No test of the repository runs this installer on a real machine.** Its
  unit tests run on GitHub (`ops-e2e`). The four machines were started,
  installed and read by the session that wrote the installer.

## Native clients

- **Every native package was built once, and none was started on a device.**
  The five client workflows passed on the default branch at `aba61ee` on
  2026-12-11, once each (Universal edition): Windows x86_64 and ARM64, Linux
  x86_64, Android, macOS x86_64 and arm64, and iOS arm64
  (`docs/TEST_REPORT.md`, section 7). The two packages for Apple's arm64 were
  built on Intel runners; the Apple Silicon runners were not used. Windows,
  Linux and Android were built again on the lock file of patch 12 (`758c7e4`):
  see the bullet on that lock below. (Until 2026-12-10 this said no package had
  been built to the end.) Bridge files and the patch series apply on every
  platform.
- Every package of the current workflows is **unsigned**: no Authenticode
  signature, no Apple notarization, no Play Store signing. SmartScreen,
  Gatekeeper and Android will warn. Android is signed with the throwaway debug
  key of the build runner. Code signing needs certificates the project does
  not have.
- **No client was verified on a device**, and the Persian interface of the
  client is unchecked on every platform.
- **The Rust lock file of the client carries 22 known vulnerabilities that
  are open on purpose** (DEF-025). Until 2026-12-11 it carried 35 advisories
  of RustSec on 20 crate versions. Patch 12 of the series moved 12 crates to
  patched versions and closed 13 of them, with 14 unsound ones. What stays,
  by severity: two crates rated high, `libgit2-sys` 0.14.2+1.5.1
  (RUSTSEC-2024-0013), compiled and run at build time only, on Linux and
  macOS, and `users` 0.11.0 (CVE-2025-5791), linked into the Linux client
  and compiled for build scripts elsewhere; one advisory rated high in
  `openssl` 0.10.78 (RUSTSEC-2026-0474), linked into the Linux and Android
  clients; five rated medium; 14 not rated, among them `crypto-bigint`,
  `curve25519-dalek`, `idna`, `time` 0.3 and `url`, which every client
  build links.
  **Fourteen of the 22 are open because of the Rust 1.75 that Linux, Windows,
  Android and iOS pin**: their fixed versions, or a crate those need, state a
  newer compiler. Raising the toolchain is the upstream decision that closes
  most of them. Six have their fix on another version line (`libgit2-sys`,
  `crypto-bigint`, `curve25519-dalek`, `quick-xml`, `ringbuf`) and two have
  no fix (`users`, `time` 0.1). The list with a reason per advisory is
  `licenses/native-client/advisories-accepted.txt`; the severity and the
  build path of each are in `docs/SECURITY_AUDIT.md`, section 7.2. The job
  `cargo-audit` of the `security` workflow is built to pass with them and to
  fail on a vulnerability outside that list; it was measured locally on
  2026-12-11, and it passed on GitHub at `758c7e4` (its first run), at
  `215b06a` and at `f1eb810`.
- **On the lock file that patch 12 makes, three clients were built, and none
  was started on a device.** That lock was read with cargo 1.75 (the resolve
  and the dependency trees of the 13 builds) and its 22 moved packages
  compiled with `cargo check` on Linux x86_64. Windows, Linux and Android were
  built again by hand on `758c7e4` on 2026-12-11, and all three passed,
  unsigned: Windows (run 48843255126), Linux (48843277823) and Android
  (48843319498). The artefacts stay on GitHub as workflow artefacts and
  expire (the Windows ones on 2026-12-25, the bridge files on 2026-12-14).
  macOS and iOS are not
  rebuilt on it, by decision of the owner, and their builds at
  `aba61ee` are the last evidence for them.
- The dependency lists of the native clients exist since 2026-12-11
  (`licenses/NATIVE_CLIENT.md`); 21 crates and every Dart package are
  findings for the owner (`docs/LICENSING.md`, section 8).
- The Official edition has no server values yet: they are written into the
  build only after the official server exists with its final key.
- The upstream Windows package ships third-party binaries whose licences were
  not verified (remote printer driver, virtual display driver,
  `WindowInjection.dll`). They are **not included**: remote printing and the
  virtual display are therefore not available on Windows.
- Universal clients have no built-in server and therefore no update channel:
  they do not look for a newer version of themselves. The update channel of
  the Official edition is configured together with the official server.

## Console and browser client

- The content security policy is sent as **report-only** by default
  (DEF-014): four views and the Livewire script injection still need inline
  scripts. `frame-ancestors`, `base-uri`, `form-action` and `object-src` are
  enforced.
- A setting exported to the installer **reached the containers once and was
  then lost** (DEF-022). Resolved on the default branch since `16850f6`:
  before each start the installer names every exported setting it will not
  keep and says where it belongs; measured on the GitHub runner at `2b6d108`.
  The setting's place is the settings file. The owner's installation has the
  fix since its first upgrade (CHG-011).
- With the built-in TLS and HSTS switched on, the installation sent **two
  `Strict-Transport-Security` headers** from its first upgrade until the night
  of 2026-12-11, the proxy's and then the console's, so the promise a browser
  kept was thirty days without the subdomains (DEF-026). Found after the second
  upgrade (CHG-013); it had not shown before, because while DEF-022 was open
  the console of that installation did not receive the setting. The proxy drops
  the header of the console since `215b06a`, with a check in the smoke test,
  and the installation has it since the rollback of CHG-016: it sends one
  header, the proxy's (`docs/CHANGE_MANAGEMENT.md`). Not a limitation any more;
  the bullet stays because the fix reached the installation only through a
  rollback.
- An update that changes the Caddyfile **left the running proxy on the old
  one** (DEF-027), on the default branch until `f1eb810` and on the
  installation until the rollback of CHG-016. The first form of the fix did
  not work on an installation, and the second, once it ran, made the proxy
  again at every update until its comparison was corrected (`e87467f`; seen
  in CHG-017: the proxy was made again although its file had not changed,
  which harmed nothing and was wrong in what it said). **A limit stays:** an
  update always runs with the tool that was installed before it, so
  a fix of the update command acts from the operation after the one that
  installs it, never in that one. `docs/UPGRADE_ROLLBACK.md`, section 1,
  states it. The correction reached the installation with CHG-018: that
  update ran once more with the old tool, and the tool installed since then
  holds the corrected comparison, measured there in three cases (the same
  file: no; a file with one more line: yes; no file: no). No test of the
  repository reaches the case (see Tests and evidence).
- The browser client's in-session toolbar, menus and file-transfer panel
  follow the document direction in their stylesheets since 2026-12-10 (DEF-006,
  resolved; checked in a browser engine with the built bundle). Until then
  this file said they were written for left-to-right layouts. A live session in
  Persian was seen on 2026-12-11, in two session tests to a device on an
  external network: the resolution in Persian digits and the transport in
  Persian words were on the screen. Not verified: the menus and the
  file-transfer panel in a session in Persian, fullscreen, and the light theme
  in a session.
- The action and area names of the audit filter were English only until
  2026-12-10 (DEF-008). They are in the English and Persian catalogs since;
  the thirteen optional languages fall back to English.
- The access token of a single sign-on request was stored in clear until
  2026-12-10 (DEF-012). It is stored encrypted since; a migration encrypts the
  rows written before.
- A device added by hand on the Devices screen was claimable for fifteen
  minutes until 2026-12-10 (DEF-013). It is created pending since; an operator
  who approves it before its client has reported leaves it claimable for the
  rest of the window.
- Persian and English are complete and mirror each other. The thirteen other
  languages of the upstream console are kept as they were: newer keys and
  pages appear in English there.
- The remaining console pages (devices, users, strategies, logs, settings,
  organizations…) still use the upstream layout inside the new shell; only the
  shell, the sign-in pages and the dashboard are redesigned so far.
- On the roles page in Persian the names and the descriptions of the
  **built-in roles are English** (DEF-037, cosmetic): the page prints them as
  they are stored in the database. Seen on the installation on 2026-12-11; not
  fixed.
- The files of the browser client are sent **without a `Cache-Control`
  header**, and its session worker weighs 1,088,887 B (314,009 B with gzip) in
  the reading on the installation while it ran the image of `076c162`. Both are
  observations, not defects that were fixed (`PERFORMANCE_REPORT.md`). In the
  bundle that runs since the first upgrade, built again in `8b7f53a`, the
  worker is 1,124,364 B; its weight with gzip was not measured.
- The browser client can use WebRTC between two parties who are on the same
  network behind a NAT that does not hairpin since the sync with CortenDesk
  `v1.24.2` (2026-12-21), but only where the networks are named in the
  internal setting `CORTENDESK_WEBRTC_HAIRPIN_CIDRS`. It is empty by default,
  so there the browser client behaves as before; no variable of the product
  maps to it, the installers have no option for it, and it is not in
  `docs/CONFIGURATION_CONTRACT.md`, which lists no internal name. It is set by
  putting the line into `.env` by hand, or into the settings file of an
  installation without a container (`docs/UPSTREAM_SYNC.md`, the console
  section). Not verified: a session between two parties on one such network.
  What was run: the tests of upstream for it and a reading of the cached
  configuration in the PHP container (`docs/TEST_REPORT.md`, update of
  2026-12-21).
- The browser client shows **H.264 video only on a page opened over plain
  HTTP**, which is what an installation with an address and no name serves:
  without HTTPS the browser gives the page no WebCodecs, and the client falls
  back to Media Source playback, which plays H.264 alone. A device that cannot
  encode H.264 (a Linux desktop without hardware encoding, for one) cannot be
  shown there; since 2026-12-21 the session ends with the reason and what to do
  (DEF-096), where before it stayed black without a word. Seen on that day on
  real pages: the reason on a plain page, in English and in Persian, and the
  screen of the same device on a secure page, also over a real connection from
  outside the network. Over HTTPS every codec is available as before. The doctor
  of both installations says it when there is no name. Not tested: such a page
  with a device that has an H.264 encoder.

## The ID and relay servers

- **Twelve vulnerabilities were open in the lock file of the servers; six are
  still open, and they are not fixed** (`upstream/cortendesk-server/Cargo.lock`).
  The dependency graph of GitHub showed four of them (`rsa` 0.9.10,
  CVE-2023-49092; `users` 0.11.0, CVE-2025-5791 and GHSA-jcr6-4frq-9gjj; and
  `atty` 0.2.14, GHSA-g98v-hv3f-hcfr), and until the night the records spoke
  of four. The advisory check of the repository, run by hand on the lock file
  on 2026-12-11, found twelve. The lock update of `74e0ab1` closed six, on
  `serde_json`, `zstd` and `zstd-safe`, which the servers compile. **The six
  that stay are accepted with their reason**
  (`licenses/server-advisories-accepted.txt`; DEF-036): `rsa`,
  `crypto-bigint` and `curve25519-dalek` are in the lock and in neither
  dependency graph of the server binaries (measured with `cargo tree` in the
  server stage built from the new lock; their fixes are breaking versions);
  `users` is compiled and has no fixed version, and no file under the two
  `src/` trees calls it; `libsqlite3-sys` 0.30.1 (CVE-2026-119375) is compiled
  and its fix needs a major upgrade of the database driver; `url` 2.5.8 is
  compiled, its fault is in `Url::origin()`, and nothing under the two `src/`
  trees calls it. The last two are follow-ups. Nothing of this was tested
  against an exploit. Since `74e0ab1` the job `cargo-audit` of the `security`
  workflow reads this lock file against that list; the check passed on the new
  lock and on GitHub. The installation received the image of `74e0ab1` with
  CHG-017 and runs the one of `e87467f` since CHG-018; its server binaries
  name `serde_json-1.0.157`, and the test device of the external-network test
  registered at them from outside (CHG-019); the `zstd`
  crates were not read in the binaries
  (`docs/SECURITY_AUDIT.md`, section 2.10; `docs/DEPENDENCY_GRAPH.md`,
  section 4.2).

## Tests and evidence

- **No acceptance scenario of `ACCEPTANCE_MATRIX.md` is recorded as passed.**
  The browser client was verified against a reference instance and over an
  external network path before a product image existed. On 2026-12-11 its
  pages were loaded from the installed product in a browser, in both languages
  and at two widths, and one real session was made from the browser client to
  a device that runs the unmodified official client, on the product's own
  installation and from its network (`tests/e2e/rig/README.md`). In the
  evening three session tests were made from the workstation's browser, in the
  network of the installation, to a device on an external network; two of them
  in Persian. In the two Persian sessions the resolution and the transport
  were Persian on the screen; the menus and the file-transfer panel were not
  seen. Not recorded: a session opened from a browser on an external network,
  and a session through the relay.
- **No load, stress or soak test was run**, and no session was measured. The
  numbers of 2026-12-11 are those of one installation at rest with nobody
  using it (`PERFORMANCE_REPORT.md`); stress tests on the shared production
  infrastructure are forbidden.
- **Everything checked was checked by whoever built it.** A first test
  report, a first security audit and a first design review exist since
  2026-12-11, written by the engineering team on its own work. The owner ended
  the independent review on 2026-11-13; no independent review of the
  integrated product has taken place, and the review cycles 1 to 6 of the
  directive are open.
- **The `security` workflow is red on every revision** until the owner settles
  a crate of the servers that states no licence (below). At `d214a04` the
  image scan failed as well, on the copy of the native client's lock file that
  the image held; it passed at `2b6d108` and at every later revision whose
  finished run was read.
- **No test of the repository reaches the update of the installer in the case
  of DEF-027.** No unit test calls `mytel-remote update`. The end-to-end test
  of the installer passed on GitHub at `215b06a` and at `f1eb810` (runs
  48846547846 and 48850302593, the four jobs each) with the two forms of the
  fix in it. The first did not make the proxy again in the update that carried
  it (CHG-014, CHG-015), and the second was never exercised by that test,
  whose images have the same deployment files. On the installation the
  rollback of CHG-016 did, and the update of CHG-017 showed a fault of the
  second form that the test did not see. At `e87467f` the run passed
  (48861660390); its counts were not read.
- Skipped tests: on 2026-12-10 the local runner skipped the comparison of the
  shipped design tokens with `design-system/`, which continuous integration
  runs. On 2026-12-11 the local run of the console suite skipped six tests and
  the run on GitHub none; the browser client skipped one; which they are is
  not itemised (`TEST_REPORT.md`).
- Browser checks ran in Chromium only: headless, and on 2026-12-11 also in
  Chromium on Windows, for the pages of the Persian interface
  (`docs/DESIGN_REVIEW.md`).

## Documentation

- On 2026-12-10 this said the installation, user, MikroTik, enterprise and
  developer guides were not written. On 2026-12-11 `docs/` holds guides for
  the installation, the deployment, the networking, the MikroTik equipment,
  backup and restore, upgrade and rollback, the API, the configuration, the
  clients, the localization, the organizations and the upstream sync. Not in
  `docs/`: a user guide, an administrator guide, a troubleshooting guide of
  its own, a developer guide.
- The third-party notices cover every component (`THIRD_PARTY_NOTICES.md`,
  `licenses/INVENTORY.md`, `docs/LICENSING.md`), and the `Licence inventory` job of the
  `security` workflow checks them (LIC-001). **That job failed on every revision** until 2026-12-13,
  when the owner acknowledged the one crate of the servers that states no licence (`hbb_common`),
  until 2027-06-13 (`licenses/acknowledgements.json`); the second,
  `default_net`, was removed on 2026-12-10 from the servers and on 2026-12-11 from the native
  clients (`clients/mytel-remote/patches/hbb_common/0002`). Since `aba61ee` the console tree
  carries its statement of modifications (`upstream/cortendesk/CHANGES.md`) and the image
  copies it. Still open: the copyright lines of the crates of the servers, the
  source offer for console users without settings access, and the decisions on
  the dependency lists of the native clients, which exist since `cc4856d`
  (`docs/LICENSING.md`, sections 6 and 8.5).
- The website integration package is on the default branch (`website/`); nothing was installed
  on the live website. Its pages state facts with a date, which have to be read again before
  it goes live.
- Until the evening of 2026-12-11 this bullet listed the documents that still
  described the state before the go-live of that day: `README.md` ("the
  official service is not live yet"), `PROJECT_STATUS.md`, `TASK_REGISTER.md`,
  the register entry of DEF-003, `DEPLOYMENT.md` (section 10), the open points
  of `SECURITY_HARDENING.md`, and the header line of `LICENSING.md`. They were
  brought up to date on 2026-12-11: the READMEs say that the official service
  runs a pre-release build (`2b6d108`), the register entry of DEF-003 and
  section 10 of the deployment guide are current, and the second pass of the
  records brought the other four to the default branch at `2b6d108`. The
  fourth pass, in the night, corrected one sentence more in both READMEs: they
  said that no container image is published (DEF-032).
