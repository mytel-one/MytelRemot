# MyTel Remote — Known limitations

Everything a customer, an operator or the next engineer must know before
relying on the product, as it is on the date below. A limitation leaves this
file only when the change that removes it is on the default branch and a
test or a recorded run proves it.

Last updated: 2026-12-10 (nothing released, nothing deployed).

## Release state

- **No release exists.** There is no tag, no published image on Docker Hub or
  GitHub Container Registry, no signed package. The version is `1.0.0` in
  preparation only. The release progression is alpha, beta, release
  candidate, stable.
- **Nothing is deployed.** The service at its official address does not run
  yet; no customer data exists.
- Of 353 requirements, 10 are verified with recorded evidence
  (`docs/acceptance/status.txt`). Code that exists is not a verified
  requirement.

## Infrastructure

- **Docker Hub publication is blocked** (DEF-001, P1): no credential of the
  commercial namespace is available. The `image` workflow publishes to GitHub
  Container Registry; the copy to Docker Hub is a manual step until the
  credential exists.
- **The production router is shared** with live voice, VPN and website
  services (DEF-003). Its change is prepared as a controlled change with an
  automatic rollback and has not been made. Until it is, the product is
  reachable from the private network only.
- The deployment host has less memory than the reference target (DEF-002):
  capacity for large installations is not measured.

## Native clients

- **No native package has been built to the end yet.** The pipelines run on
  GitHub; their state is in `clients/mytel-remote/compatibility-checklist.md`
  and `docs/CLIENTS.md`. Bridge files and the patch series apply on every
  platform.
- Every package of the current workflows is **unsigned**: no Authenticode
  signature, no Apple notarization, no Play Store signing. SmartScreen,
  Gatekeeper and Android will warn. Code signing needs certificates the
  project does not have.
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
- The browser client's in-session toolbar, menus and file-transfer panel are
  written for left-to-right layouts (DEF-006): a Persian session shows Persian
  text in a left-to-right frame.
- The action and area names of the audit filter are English only (DEF-008).
- Single sign-on keeps the identity provider's access token in clear in the
  database until the client fetches it (DEF-012).
- A device added by hand on the Devices screen can be claimed by the first
  client that sends a hardware identifier, for fifteen minutes (DEF-013).
- Persian and English are complete and mirror each other. The thirteen other
  languages of the upstream console are kept as they were: newer keys and
  pages appear in English there.
- The remaining console pages (devices, users, strategies, logs, settings,
  organizations…) still use the upstream layout inside the new shell; only the
  shell, the sign-in pages and the dashboard are redesigned so far.

## Tests and evidence

- No real-world acceptance scenario has been executed against the product
  (`REAL_ACCEPTANCE_SCENARIOS_PASSED: 0`). The browser client was verified
  against a reference instance and over an external network path, not yet
  against the product image.
- Performance, load, stress and soak tests are not run. There are no
  benchmark numbers for the product.
- The structured security review and the design review are not started.
- One console test (the comparison of the shipped design tokens with
  `design-system/`) is skipped by the local runner, which mounts the console
  directory only; continuous integration runs it.

## Documentation

- The installation, user, MikroTik, enterprise and developer guides are not
  written yet; `README.md` and `README.fa.md` describe the project.
- The third-party notices cover every component (`THIRD_PARTY_NOTICES.md`,
  `licenses/INVENTORY.md`, `docs/LICENSING.md`), and the `Licence inventory` job of the
  `security` workflow checks them (LIC-001). **That job fails on every revision** until the
  owner settles one crate of the servers that states no licence (`hbb_common`); the second,
  `default_net`, was removed on 2026-12-10 from the servers and on 2026-12-11 from the native
  clients (`clients/mytel-remote/patches/hbb_common/0002`). Still open: the copyright lines of
  the crates of the servers, the source offer for console users without settings access, the
  dependency lists of the native clients (`docs/LICENSING.md`, section 6).
- The website integration package is on the default branch (`website/`); nothing was installed
  on the live website.
