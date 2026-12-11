# MyTel Remote — Project Status

Progress is computed from verified requirements (see `docs/ACCEPTANCE_MATRIX.md`), never estimated.
Do not mark a feature complete because code exists; do not mark an environment tested because an artifact was built.

Last updated: 2026-12-11, late evening, for the default branch at `52b8b91`. Two
commits reached the default branch after it, while this was written (`49e844e`,
`15ef64a`); this record does not describe them. Nothing in this record was
reviewed by a second party: the owner ended the independent review on 2026-11-13, and every check
below is a self-check or a run of the repository's own workflows.

```text
CURRENT_RELEASE: none (no tag, no published release, no client release; the official service runs a pre-release build on the owner's own installation; the image of the default branch is on Docker Hub under the tag main only)
CURRENT_COMMIT: 52b8b91
VERIFIED_FEATURES: infrastructure checks (read-only inventories, the controlled change on the shared network equipment, LAN access); the official service on its public name (name resolution, HTTPS, certificate, sign-in page, authentication) and its ID service; the six TCP ports probed open from a network outside; a device registered over the public Internet; sessions of the browser client with a device on an external network, in English and in Persian, with keyboard control; English and Persian catalogs that mirror each other, with the translation check in continuous integration; formatting, static analysis, dependency, secret and container scanning, and multi-architecture image builds in continuous integration; unit and integration tests of the console and the browser client; the management commands of the installer end to end (status, start, stop, restart, logs, health, backup, restore, rollback, config, reset-password, uninstall, purge) and the health, readiness and liveness endpoints; macOS packages built once, before the owner left macOS and iOS out; the architecture, patch and defect records and the acceptance matrix
TOTAL_REQUIREMENTS: 353
VERIFIED_REQUIREMENTS: 54
OPEN_CRITICAL_DEFECTS: 0 (no P0 open)
OPEN_HIGH_DEFECTS: 0 (DEF-001, P1, closed on 2026-12-11: the owner gave the credential of the commercial registry; its entry in the register is still to be updated)
OPEN_RELEASE_BLOCKERS: 0 (no entry of the register marked as release-blocking is open; the gates that are still red are in docs/RELEASE_CHECKLIST.md, section 0)
AUTOMATED_TESTS_EXECUTED: 2961
AUTOMATED_TESTS_PASSED: 2960
AUTOMATED_TESTS_FAILED: 0
AUTOMATED_TESTS_SKIPPED: 1
REAL_ACCEPTANCE_SCENARIOS_PASSED: 0
DESIGN_REVIEW_STATUS: first design review written on 2026-12-11 by the team (a self-check, headless Chromium); no independent review; three faults of the Persian interface fixed and merged (f7681b7, ac2e144); the width rules of the lists with row actions were still in progress at 52b8b91 and reached the default branch after it (15ef64a), with no measurement recorded here
SECURITY_REVIEW_STATUS: hardening integrated (six of its eight open points closed, two open); first security audit written on 2026-12-11 by the team (a self-check); no independent review; no threat model; four advisories open in the lock file of the servers and none fixed: rsa is in the lock and is not built into the server (measured), users and atty are built into it
INFRASTRUCTURE_SAFETY_STATUS: deployment host hardened (three controlled changes on a dedicated host); the change on the shared network equipment made on 2026-12-11 (eight port forwards and one name entry, one at a time, rollback armed, health checks of the neighbouring services identical before and after); the six TCP ports were probed open from a network outside on 2026-12-11; udp 21116 is not probed on its own
PRODUCTION_DEPLOYMENT_STATUS: live since 2026-12-11 on the public name of the product, on the owner's own installation; no customer installation
  IMAGE: built on the workstation from the default branch at ac2e144, tag 1.0.0-staging-ac2e144 (390,579,769 bytes); not the image the workflow published and not the one on Docker Hub; the image of 076c162 stays on the host as the target of mytel-remote rollback
  TLS: built in, through the installer; certificate of Let's Encrypt for the public name, valid 2026-12-11 to 2027-03-11; plain HTTP answers 308 to HTTPS
  VERIFIED: the probe from a network outside on this image (run 48826854011): the name resolves, the six TCP ports are open, HTTPS answers 200, the certificate is trusted, plain HTTP redirects; a device registered over the public Internet; a session in Persian with that device, from the workstation's browser; readiness, the version endpoint and HSTS on every answer; doctor: all checks passed, 0 warnings; the browser client served from the bundle built from the current lock file
  NOT_VERIFIED: udp 21116 on its own; a session opened from a browser on an external network (the three sessions of the day were opened from the network of the installation; the devices were outside); the relay transport; the renewal of the certificate; any load
  PENDING: the first automatic run of the scheduled backup (the timer is enabled and active; the next run is 2026-12-12 02:33:17 UTC)
  PENDING: a session opened from a browser on an external network
  PENDING: e-mail on the installation (not configured: no invitations and no verification codes are sent)
  BACKUP: the schedule turned on with the command of the guide (daily at 02:30, keep 7); a manual backup was made and tested first; backups stay on the server only
DOCKER_PUBLICATION_STATUS: published to Docker Hub by the manual job of the image workflow on 2026-12-11 (run 48825489280): dashsaman/mytel-remote:main, an image index for linux/amd64 and linux/arm64, readable without a credential; the only tag is main, there is no version tag and no latest; the package on GitHub Container Registry is not public. Not verified there: neither requirement of the commercial registry is passed (DOCK-010, DOCK-011): the product documentation does not name the image yet, and it has not been pulled and tested anywhere
GITHUB_PUBLICATION_STATUS: source and workflows on the default branch at 52b8b91; ci and image green at that revision; security red on every revision (the licence inventory alone: one crate of the servers states no licence); ops-e2e last green at 2b6d108; five native client builds passed once each at aba61ee, unsigned, none started on a device; macOS and iOS are left out by the owner, Windows, Linux and Android stay and are to be built again after the lock update of the client; no release published
NEXT_REQUIRED_ACTIONS: see the first automatic run of the scheduled backup; a session from a browser on an external network; configure e-mail on the installation; the advisories of the native client (lock update in progress, three client builds to follow); the four open alerts of the servers' lock (to be accepted with their reason, or the crates replaced); the licence decisions of the owner; install and test the published image; native clients on devices; the width rules of the lists with row actions (merged after 52b8b91 as 15ef64a; no measurement recorded); performance tests in an installation that may be loaded; review cycles 1 to 6; the user guide and the enterprise and developer guides
EXTERNAL_BLOCKERS: the visibility of the package on GitHub Container Registry (the token in use has no permission for packages); code signing certificates; the owner's acknowledgement of the crate that states no licence; the owner's decisions on the 21 crates and the Dart packages of the native client
```

Test counts, from the `ci` run of `52b8b91` on GitHub (48824723970): the console suite 2078
passed with 17853 assertions on MariaDB 10.6 and the same on MySQL 8.4 (counted once above);
the browser client 777 passed and 1 skipped (upstream's skipped test), in 76 files; the ID and
relay servers 105 passed. The skipped test is the browser client's.

**The console suite has two counts.** In the local runner the same suite gives 1968 passed, 6
skipped and 12587 assertions (measured on the merged tree of the Persian interface work,
`bd8386e`); on GitHub it gives 2078 passed and none skipped. Both run `php artisan test` on the
same tree, and the difference is not explained (`docs/TEST_REPORT.md`, section 2). The count
above is the one of the workflow on GitHub.

Not in the three suites: the installer's unit tests (408, 76 and 289 checks on each of Debian 12
and Ubuntu 24.04), its end-to-end test (249 checks) and the Compose smoke test (112 checks),
green in the `ops-e2e` run of `2b6d108` (48812761097), the last revision that triggered the
workflow; the Compose smoke test of the image of `ac2e144` that runs on the installation: 112
checks, none failed; the translation check (2415 keys, 15 languages, no drift); the licence
inventory of the native clients. Red on every revision: the licence inventory of the product, on
one crate. Not run: the console suite on PHP 8.3, 8.4 and 8.6 with the new development toolchain;
the clients on a device.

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
| 2026-12-11 | 7 — From an external network, and the upgrade | The external-network test ran for the first time. Its device could not start (a script was not executable in the repository; fixed in `e9e5799`); then it passed twice (runs 48819987005 and 48826854011): the probe from a network outside, a device registered over the public Internet, and three sessions from the workstation's browser, in English and in Persian, with the device outside and the browser inside the network of the installation. The session tool judged a session by a frame rate and failed on a still picture; corrected in `52b8b91`. The installation was upgraded to an image of `ac2e144` (CHG-011) and the scheduled backup was turned on (CHG-012); its first automatic run has not been seen yet. The image of the default branch was copied to Docker Hub under the tag `main` (run 48825489280): DEF-001 closed. The owner left the macOS and iOS clients out; Windows, Linux and Android stay. Three faults of the Persian interface fixed and merged. The records brought to `52b8b91` in a third pass; 54 of 353 requirements verified, none blocked. No release. |
