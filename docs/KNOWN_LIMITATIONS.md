# MyTel Remote — Known limitations

Everything a customer, an operator or the next engineer must know before
relying on the product, as it is on the date below. A limitation leaves this
file only when the change that removes it is on the default branch and a
test or a recorded run proves it.

Last updated: 2026-12-11 (no release; one private installation is live on the
public name of the product). Until 2026-12-10 this line read "nothing
released, nothing deployed".

## Release state

- **No release exists.** There is no tag, no published release, no signed
  package. The version is `1.0.0` in preparation only. The release progression
  is alpha, beta, release candidate, stable. The `image` workflow publishes an
  image of every push to the default branch to GitHub Container Registry, but
  that package is private: the public cannot pull it. (On 2026-12-10 this said
  there was no published image on either registry.)
- **One installation runs, and it is the owner's.** Nothing was deployed until
  2026-12-10. Since 2026-12-11 a private installation is live on the public
  name of the product, made with the product's installer from a locally built
  image of commit `076c162`. It is not the image the workflow published, and
  the published image was installed nowhere. No customer installation exists.
- Of 353 requirements, 10 are verified with recorded evidence
  (`docs/acceptance/status.txt`; the matrix was generated on 2026-12-09). Code
  that exists is not a verified requirement.

## Infrastructure

- **Docker Hub publication is blocked** (DEF-001, P1): no credential of the
  commercial namespace is available. The `image` workflow publishes to GitHub
  Container Registry; the copy to Docker Hub is a manual step until the
  credential exists.
- **The production router is shared** with live voice, VPN and website
  services (DEF-003). The controlled change for the public exposure was made
  on 2026-12-11, one rule at a time with an armed rollback, and the health
  checks of the other services were identical before and after
  (`CHANGE_MANAGEMENT.md`, CHG-004). Still open: the device ports (21115 to
  21119, UDP 21116) are not verified from outside, and the workflow for a real
  device from an external network (`e2e-wan`) needs repository variables and a
  secret that are not set.
- The deployment host has less memory than the reference target (DEF-002):
  1362 MB. The stack needs about 120 MiB at rest on it
  (`PERFORMANCE_REPORT.md`); capacity for large installations is not measured.
- **The token of the engineering machine** can push to the repository, but it
  cannot read the alerts of the dependency updater, write the secrets the
  `e2e-wan` workflow needs, or pull the package of the image. The owner should
  rotate it after the project (`SECURITY_AUDIT.md`).

## Native clients

- **No native package has a known build result.** The five build pipelines are
  on the default branch since `4199e70`. Five builds were started by hand on
  `aba61ee` (Universal edition) on 2026-12-11; their result was not known when
  this was written. (Until 2026-12-10 this said no package had been built to
  the end.) Bridge files and the patch series apply on every platform.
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
  2026-12-11 and has not run on GitHub yet.
- **The clients were not built yet on the lock file that patch 12 makes.**
  It was read with cargo 1.75 (the resolve and the dependency trees of the 13
  builds) and its 22 moved packages compiled with `cargo check` on Linux
  x86_64. Windows, Linux and Android are built again after the merge; macOS
  and iOS are not rebuilt on it, by decision of the owner, and their builds at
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
- A setting exported to the installer **reaches the containers once and is
  then lost** (DEF-022, open): the installer writes a fixed set of keys into
  the settings file and says nothing about a variable of its own prefix that
  is not among them. Its documented place is the settings file.
- The browser client's in-session toolbar, menus and file-transfer panel
  follow the document direction in their stylesheets since 2026-12-10 (DEF-006,
  resolved; checked in a browser engine with the built bundle). Until then
  this file said they were written for left-to-right layouts. Not verified: a
  live Persian session with a remote device, fullscreen, and the light theme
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
- The files of the browser client are sent **without a `Cache-Control`
  header**, and its session worker weighs 1,088,887 B (314,009 B with gzip).
  Both are observations, not defects that were fixed (`PERFORMANCE_REPORT.md`).

## Tests and evidence

- **No acceptance scenario of `ACCEPTANCE_MATRIX.md` is recorded as passed.**
  The browser client was verified against a reference instance and over an
  external network path before a product image existed. On 2026-12-11 its
  pages were loaded from the installed product in a browser, in both languages
  and at two widths; a real session with a remote device against the product
  is not recorded.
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
  a crate of the servers that states no licence (below).
- Skipped tests: on 2026-12-10 the local runner skipped the comparison of the
  shipped design tokens with `design-system/`, which continuous integration
  runs. On 2026-12-11 the recorded runs skipped six console tests and one
  browser client test; which they are is not itemised (`TEST_REPORT.md`).
- Browser checks ran in headless Chromium only.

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
  `security` workflow checks them (LIC-001). **That job fails on every revision** until the
  owner settles one crate of the servers that states no licence (`hbb_common`); the second,
  `default_net`, was removed on 2026-12-10 from the servers and on 2026-12-11 from the native
  clients (`clients/mytel-remote/patches/hbb_common/0002`). Since `aba61ee` the console tree
  carries its statement of modifications (`upstream/cortendesk/CHANGES.md`) and the image
  copies it. Still open: the copyright lines of the crates of the servers, the source offer
  for console users without settings access, the dependency lists of the native clients
  (`docs/LICENSING.md`, section 6).
- The website integration package is on the default branch (`website/`); nothing was installed
  on the live website. Its pages state facts with a date, which have to be read again before
  it goes live.
- On the default branch at `aba61ee` these documents still described the state before the
  go-live of 2026-12-11: `README.md` ("the official service is not live yet"),
  `PROJECT_STATUS.md`, `TASK_REGISTER.md`, the register entry of DEF-003,
  `DEPLOYMENT.md` (section 10), the open points of `SECURITY_HARDENING.md`, and the header
  line of `LICENSING.md`.
