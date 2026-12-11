# Test matrix

Status on 2026-12-11, evening (default branch at `2b6d108`). "CI" means the
`ci` workflow, "Security" the `security` workflow, "Ops" the `ops-e2e` workflow
and "Release" the `release` workflow (`CONTINUOUS_INTEGRATION.md`). This
matrix says where a test runs and which record holds its evidence;
`TEST_REPORT.md` holds the result of each layer with the revision it was
measured on. (Until 2026-12-10 this said nothing had run on GitHub and gave
the counts of the tree of `5f31078`; until the evening of 2026-12-11 it gave
the counts of the first pass of that day.)

Nothing here was reviewed by a second party: the local runs are self-checks of
whoever built the work, and the runs on GitHub are the workflows of the
repository. The owner ended the independent review on 2026-11-13.

Requirement identifiers refer to `docs/acceptance/register-*.txt`.

## Where the evidence of each layer is held

| Layer | Record |
| --- | --- |
| Console, browser client, image and installer, website package, native client patch series, native client builds, continuous integration, secret scan, browser verification, the real session of 2026-12-11 | `TEST_REPORT.md` |
| The security controls of the product and the public surface | `SECURITY_AUDIT.md` |
| The numbers of the running installation | `PERFORMANCE_REPORT.md` |
| The design system in a browser | `DESIGN_REVIEW.md` |
| What was exercised on which platform, system and browser | `COMPATIBILITY_MATRIX.md` |

## What runs where

The column "Result on 2026-12-11" gives the last recorded result and the
revision; `TEST_REPORT.md` names the source of each. A result read in a run on
GitHub names the run.

| Test type | Requirements | Local | CI | Security | Ops | Release | Result on 2026-12-11 |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Console unit and integration tests (Pest), MariaDB 10.6 | TST-001, TST-002 | `scripts/dev/test-php.sh mariadb` | yes | — | — | yes | local runner: 1964 passed, 6 skipped, 12573 assertions (the dependency work of the day). On GitHub: **2073 passed, 17837 assertions, none skipped**, at `aba61ee` and at `2b6d108` (runs 48783145749, 48812761362). The two counts differ; the difference is not explained |
| Console unit and integration tests (Pest), MySQL 8.4 | TST-001, TST-002 | `scripts/dev/test-php.sh mysql` | yes | — | — | yes | the same two counts, on the same runs and merges |
| Console suite on PHP 8.3, 8.4 and 8.6 | TST-001 | — | no | — | — | no | **not run.** The development packages need PHP 8.4.1 or newer since the update to Pest 5; what was measured is 8.5 |
| Translation completeness (`php artisan lang:check`) | LOC-010 | part of `test-php.sh` | yes | — | — | yes | 2415 keys, 15 languages, no drift, on GitHub at `d214a04` and `2b6d108` |
| Web client type check (`tsc --noEmit`) | — | `npm run typecheck` | yes | — | — | yes | clean |
| Web client unit tests (Vitest) | TST-001 | `npm test` | yes | — | — | yes | 76 files, 777 passed, 1 skipped, on GitHub at `d214a04` and `2b6d108`; the same on the committed bundle built again in `8b7f53a` |
| Formatting (Pint, changed files) | CI-001 | `scripts/dev/lint.sh` (whole tree) | yes | — | — | no | the job passed at `d214a04` and `2b6d108`; the whole tree keeps findings in 14 files, the same as with pint 1.29.3 |
| Static analysis (PHPStan + Larastan, level 1) | CI-001 | `scripts/dev/stanal.sh` | yes | — | — | no | the job passed at `d214a04` and `2b6d108`; no errors locally in the dependency work |
| ShellCheck on `installer/`, `docker/`, `scripts/`, `tests/` | CI-001 | `scripts/ci/shellcheck.sh` | yes | — | — | no | the job passed at `d214a04` and `2b6d108` |
| actionlint on workflows | CI-007 | `scripts/ci/actionlint.sh` | yes (13 workflows and the composite actions) | — | — | no | the job passed at `d214a04` and `2b6d108` |
| Native client build kit under bash 3.2 | — | `scripts/ci/kit-bash32.sh` | yes | — | — | no | the job passed at `d214a04` and `2b6d108` |
| ID and relay servers (`cargo test --locked`) | — | `scripts/ci/servers-test.sh` | yes | — | — | no | 105 passed, 0 failed, in the run of `2b6d108` (48812761362) |
| Licence inventory of the native clients (lists equal what the lock copies and the caches produce) | — | `scripts/ci/client-licence-inventory.sh --check` | yes (`client-licences`, since `cc4856d`) | — | — | no | the job passed at `d214a04` and `2b6d108` |
| Compose smoke test | TST-009, DOCK-006 | `scripts/dev/compose-smoke.sh` | — | — | yes (`smoke`) | no | 112 checks, 0 failed, at `2b6d108` (run 48812761097); the same at `076c162`, over the variants sqlite, mariadb, external and tls |
| Installer unit tests | TST-009 | `scripts/dev/test-installer.sh` | — | — | yes (`unit`) | no | 408, 76 and 289 checks, none failed, on each of Debian 12 and Ubuntu 24.04, at `2b6d108` (run 48812761097) |
| Installer end to end | TST-009, INS | `scripts/dev/test-installer.sh --e2e <image>` | — | — | yes (`e2e`) | no | 249 checks, 0 failed, at `2b6d108` (the same run); success at `076c162`, count not read |
| Real session: browser client to a device on the product's installation | TST-007 | `tests/e2e/rig/` (a headless device; a browser on a workstation) | no | no | no | no | four checks passed on 2026-12-11; the session opened in 1.7 s over WebRTC, direct. Not from an external network |
| Website package check | INF-019, DOC-005 | `website/tools/check.sh` | — | — | — | — | 1481 checks, 0 failed (at `f6588ae`), by its author |
| Website plugin in a throwaway WordPress | INF-019, DOC-005 | `website/tools/wp-lab.sh` | — | — | — | — | 573 unit and 431 smoke checks on each of five combinations, by its author (`website/README.md`) |
| Native client patch series | — | `clients/mytel-remote/apply.sh` | — | — | — | — | applies to fresh clones of the pinned commits |
| Native client builds | TST-006, NTV | — | — | — | — | no | five passed, once each, on `aba61ee` (runs 48783146729, 48783154042, 48783160850, 48783167589, 48783174414); unsigned; none started on a device |
| Secrets in the Git history of the ref (gitleaks) | CI-003, SEC-006 | `scripts/ci/gitleaks.sh` (a clone inside the Linux environment) | — | yes | — | no | no leak before every push of 2026-12-11; 166 commits before the push of `2b6d108`; the job passed at `aba61ee`, `4d9b016`, `d214a04` and `2b6d108` |
| Composer advisories (`composer audit --locked`) | CI-003 | `scripts/ci/composer-audit.sh` | — | yes | — | no | the job passed at `aba61ee`, `4d9b016`, `d214a04` and `2b6d108` |
| npm advisories (`npm audit`) | CI-003 | `npm audit` | — | yes | — | no | the job passed at the same four revisions |
| Vulnerabilities in the image (Trivy, fixable HIGH/CRITICAL) | CI-003, DOCK-001 | `scripts/ci/image-scan.sh` | — | yes | — | no | **failed at `d214a04`**: six of high severity, all in the copy of the native client's lock file that the image held. Passed at `2b6d108` (run 48812761103). Stopped by the next push at `aba61ee` |
| Licence inventory | LIC-001 | `scripts/ci/license-inventory.sh` | — | yes | — | no | **fails by design**: `hbb_common` states no licence |
| Dependencies added by a pull request | CI-003 | — | — | yes (pull requests) | — | no | the job passed in the `security` run of PR #2 (48771924397); in the first runs of the pull requests of the dependency updater every job failed at the check-out step (`CONTINUOUS_INTEGRATION.md`) |
| Checksums, SBOMs, build information | CI-005, SCL-001 to SCL-004 | `scripts/ci/release-attest.sh TAG` | — | — | — | yes | not run: no release |
| Pages in a browser (by hand, headless Chromium) | TST-005 (in part) | Playwright | no | — | — | no | sign-in page, dashboard, session top bar; two languages; two widths; 0 console errors. A self-check |

## Not run by these workflows

Listed so that a green run is not read as more than it is.

| Test type | Requirements | Where it belongs |
| --- | --- | --- |
| Console tests on SQLite | TST-002, DOCK-006 | Not covered: the suite is written for MySQL/MariaDB (`phpunit.xml`), while SQLite is the default database of the image. Needs a decision |
| Console tests on PHP 8.3, 8.4 and 8.6 | TST-001 | Not run anywhere. The development packages need PHP 8.4.1 or newer since the update to Pest 5 (`COMPATIBILITY_MATRIX.md`) |
| Console tests on PostgreSQL | — | Not supported by the upstream console |
| Browser end-to-end tests (console, browser client) | TST-005, TST-007 | Against a real deployment (ADR-008); not automated in CI. What exists: the page checks made by hand and one real session on the installation, both on 2026-12-11 (`TEST_REPORT.md`, section 9) |
| Visual regression, RTL and LTR | LOC-003, LOC-011, LOC-012, VIS | Against a real deployment; not automated in CI. What exists: captures made by hand, which are private (`DESIGN_REVIEW.md`) |
| Native client build and tests | TST-006, NTV | The `clients-*` workflows, started by hand: each built once, at `aba61ee`. Not run: the clients on a device, their own tests, the Apple Silicon runners (both arm64 packages were built on Intel runners), a build after the lock update to come |
| Protocol interoperability and compatibility | TST-007, CMP-001 to CMP-012 | Manual or rig-based; evidence in the compatibility matrix. The client checklist was not run |
| Installer, upgrade, rollback, backup and restore | TST-009, INS, UPG, BKP | `ops-e2e` runs the unit tests, the end-to-end test and the smoke test of the installer on GitHub (success at `076c162`, `16850f6` and `2b6d108`). Not run anywhere: an upgrade between two versions, a scheduled backup, a restore onto another machine, a real host without Docker (`DEPLOYMENT.md`, section 10) |
| A real device from an external network | INF-015 to INF-017, PUB-010 to PUB-013, PUB-026 | The workflow `e2e-wan`, by hand; it has never run: it needs repository variables and a secret |
| A session from end to end, from outside | — | The workflow `e2e-session`, by hand; it has never run on GitHub. The session of 2026-12-11 was made from the network of the installation. A session in Persian is pending |
| Accessibility, performance, failure recovery | TST-008, TST-010, PRF | Not automated in CI. What exists: one installation at rest (`PERFORMANCE_REPORT.md`); no load, no soak |

## Databases

The CI jobs use the same service images and the same test login as
`scripts/dev/test-php.sh`: database `cortendesk_test`, user and password
`cortendesk_test`, root password `root`, port 3306. These are throwaway
containers; the credentials exist only for the length of a run.

## Test reports

`TEST_REPORT.md` holds, per layer, what was run on 2026-12-10 and 2026-12-11,
on which revision and with what result. The workflows print the counts into
the run log; no workflow writes a report file.

A skipped test is reported as skipped, never as passed: on 2026-12-11 six in
the local console suite, none in the console suite on GitHub, and one in the
browser client; none itemised. TST-011 (test reports with counts, environments
and versions) is met for the counts and the revisions of that day; the
environment and the versions of each local run were not all recorded, and the
console suite has two counts that differ (`TEST_REPORT.md`, section 2).
