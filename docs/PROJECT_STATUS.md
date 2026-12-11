# MyTel Remote — Project Status

Progress is computed from verified requirements (see `docs/ACCEPTANCE_MATRIX.md`), never estimated.
Do not mark a feature complete because code exists; do not mark an environment tested because an artifact was built.

Last updated: 2026-12-11, evening, for the default branch at `2b6d108`. Nothing in this record was
reviewed by a second party: the owner ended the independent review on 2026-11-13, and every check
below is a self-check or a run of the repository's own workflows.

```text
CURRENT_RELEASE: none (no tag, no published release, no client release; the official service runs a pre-release build on the owner's own installation)
CURRENT_COMMIT: 2b6d108
VERIFIED_FEATURES: infrastructure checks (read-only inventories, the controlled change on the shared network equipment, LAN access); the official service on its public name (name resolution, HTTPS, certificate, sign-in page) and its ID service; English and Persian catalogs that mirror each other, with the translation check in continuous integration; formatting, static analysis, dependency, secret and container scanning, and multi-architecture image builds in continuous integration; unit and integration tests of the console and the browser client; the management commands of the installer end to end (status, start, stop, restart, logs, health, backup, restore, rollback, config, reset-password, uninstall, purge) and the health, readiness and liveness endpoints; a real session from the browser client to a device with the official client on the installation, with keyboard control; macOS packages built; the architecture, patch and defect records and the acceptance matrix
TOTAL_REQUIREMENTS: 353
VERIFIED_REQUIREMENTS: 52
OPEN_CRITICAL_DEFECTS: 0 (no P0 open)
OPEN_HIGH_DEFECTS: 1 (DEF-001, P1, blocked on an external credential)
OPEN_RELEASE_BLOCKERS: 1 (DEF-001; no P2 of the register is marked as release-blocking; DEF-002, P2, is in progress)
AUTOMATED_TESTS_EXECUTED: 2956
AUTOMATED_TESTS_PASSED: 2955
AUTOMATED_TESTS_FAILED: 0
AUTOMATED_TESTS_SKIPPED: 1
REAL_ACCEPTANCE_SCENARIOS_PASSED: 0
DESIGN_REVIEW_STATUS: first design review written on 2026-12-11 by the team (a self-check, headless Chromium); no independent review; fixes of the Persian interface in progress
SECURITY_REVIEW_STATUS: hardening integrated (six of its eight open points closed, two open); first security audit written on 2026-12-11 by the team (a self-check); no independent review; no threat model; four advisories open in the lock file of the servers, none fixed
INFRASTRUCTURE_SAFETY_STATUS: deployment host hardened (three controlled changes on a dedicated host); the change on the shared network equipment made on 2026-12-11 (eight port forwards and one name entry, one at a time, rollback armed, health checks of the neighbouring services identical before and after); the device ports are not verified from outside
PRODUCTION_DEPLOYMENT_STATUS: live since 2026-12-11 on the public name of the product, on the owner's own installation; no customer installation
  IMAGE: built locally from commit 076c162, tag 1.0.0-staging-076c162; not the image the workflow published (the package on GitHub Container Registry is private)
  TLS: built in, through the installer; certificate of Let's Encrypt for the public name, valid 2026-12-11 to 2027-03-11; plain HTTP answers 308 to HTTPS
  VERIFIED: the readiness, version and health endpoints answer from a network outside this one; the sign-in page and console pages over HTTPS in both languages; a real session from the browser client to a device, from the network of the installation
  NOT_VERIFIED: the device ports from outside; a session from an external network; the relay transport; the renewal of the certificate; any load
  PENDING: the last upgrade, to an image built from the last commit of the default branch
  PENDING: the scheduled backup
  PENDING: the session test in Persian
DOCKER_PUBLICATION_STATUS: blocked for Docker Hub (no credential, DEF-001); the image workflow publishes every build of the default branch to GitHub Container Registry, where the package is private (green up to 2b6d108)
GITHUB_PUBLICATION_STATUS: source and workflows on the default branch at 2b6d108; ci, image and ops-e2e green at that revision; security red on every revision (the licence inventory: one crate of the servers states no licence); five native client builds passed once each at aba61ee, unsigned; no release published
NEXT_REQUIRED_ACTIONS: the last upgrade of the installation; the scheduled backup; the session test in Persian; the advisories of the native client (lock update in progress) and the four open alerts of the servers' lock; the licence decisions of the owner; make the package of the image pullable and install the published image; the settings of the external-network workflow; native clients on devices; performance tests in an installation that may be loaded; review cycles 1 to 6; the user guide and the enterprise and developer guides
EXTERNAL_BLOCKERS: Docker Hub credential; the visibility of the package on GitHub Container Registry; the token of the engineering machine (cannot read the alerts of the dependency graph, write the secrets of the external-network workflow, or pull the package; to be rotated after the project); code signing certificates; the owner's acknowledgement of the crate that states no licence
```

Test counts, from the `ci` run of `2b6d108` on GitHub (48812761362): the console suite 2073
passed with 17837 assertions on MariaDB 10.6 and the same on MySQL 8.4 (counted once above);
the browser client 777 passed and 1 skipped (upstream's skipped test), in 76 files; the ID and
relay servers 105 passed. The skipped test is the browser client's.

**The console suite has two counts.** In the local runner the same suite gives 1964 passed, 6
skipped and 12573 assertions (measured by the dependency work of 2026-12-11); on GitHub it
gives 2073 passed and none skipped. Both run `php artisan test` on the same tree, and the
difference is not explained (`docs/TEST_REPORT.md`, section 2). The count above is the one of
the workflow on GitHub.

Not in the three suites, and green in the same revision: the installer's unit tests (408, 76
and 289 checks on each of Debian 12 and Ubuntu 24.04), its end-to-end test (249 checks) and
the Compose smoke test (112 checks), in the `ops-e2e` run 48812761097; the translation check
(2415 keys, 15 languages, no drift); the licence inventory of the native clients. Red on every
revision: the licence inventory of the product, on one crate. Not run: the console suite on
PHP 8.3, 8.4 and 8.6 with the new development toolchain; the clients on a device.

## Phase log

| Date | Phase | Outcome |
|---|---|---|
| 2026-12-09 | 0 — Discovery | Secure credential availability established for server, router and GitHub; read-only inventory of the deployment host and router completed; infrastructure baseline captured; destination repository inspected (empty, public); requirement register created (353 requirements); Docker Hub credential not found — blocked. |
| 2026-12-09 | 1 — Foundation | Architecture decisions, configuration contract, vendored upstream at pinned revisions, test runner, baseline of the untouched upstream (1217 tests green), headless real-device test rig. |
| 2026-12-10 | 2 — Deployment host | Docker installed, package sources repaired, key-only deployment path, brute-force protection, all security updates and a reboot of the dedicated host; no router change. |
| 2026-12-10 | 3 — Integration, first wave | Persian catalog, browser client product name, continuous integration, security hardening, organizations, native client kit merged to the default branch; whole suite green (1568 tests); ci and security workflows green on GitHub; seven work packages stopped once by the account usage limit and resumed without loss. |
| 2026-12-10 | 4 — Integration, second wave | Design system, layouts, sign-in pages and dashboard; completion of the organizations (DEF-009 to DEF-011 resolved; three isolation gaps found and closed, DEF-015 to DEF-017); native client build fixes; product name on every remaining surface; document direction in both layouts and in e-mail, whose tests had been skipped since the first pass; secret scan of the whole history clean; whole suite green (1693 tests). Nothing deployed. |
| 2026-12-11 | 5 — Go-live on the official name | The change on the shared network equipment, one rule at a time with a rollback armed (CHG-004). The installation made with the product's own installer from a locally built image of `076c162`, with built-in TLS and a public certificate; HSTS switched on from the settings file. The public surface measured; pages checked in a browser in both languages; a real session from the browser client to a device. Defects found on the installed product and in its use, and resolved: DEF-019, DEF-021, DEF-022 and DEF-024; the upstream name and mark removed from what customers see (DEF-020). Five native client build pipelines merged (`4199e70`) and five builds passed on `aba61ee`. The website package merged (`f6588ae`), not installed. First records written: test report, security audit, performance report, design review. |
| 2026-12-11 | 6 — Integration, third wave | Nine dependency updates merged; the dependency lists of the native clients on the default branch (`cc4856d`); two faults of the installer and its command fixed (DEF-022, DEF-024); the lock evidence of the clients kept out of the image after the image scan of `d214a04` stopped on it (`825bda8`); the bundle of the browser client built again (`8b7f53a`). The image scan passed at `2b6d108`. The records brought up to that revision in the evening; 52 of 353 requirements verified. Four advisories stay open in the lock file of the servers; the advisories of the native client are in progress. No release. |
