# Test matrix (draft)

Status on 2026-12-10. "CI" means the `ci` workflow, "Security" the `security`
workflow, "Release" the `release` workflow (`docs/CONTINUOUS_INTEGRATION.md`).
Nothing has run on GitHub yet; the counts are from local container runs on the
tree of commit `5f31078` plus the continuous integration package.

Requirement identifiers refer to `docs/acceptance/requirements-*.txt`.

## What runs where

| Test type | Requirements | Local | CI | Security | Release | Result on 2026-12-10 |
| --- | --- | --- | --- | --- | --- | --- |
| Console unit and integration tests (Pest), MariaDB 10.6 | TST-001, TST-002 | `scripts/dev/test-php.sh mariadb` | yes | — | yes | 1217 passed, 4957 assertions |
| Console unit and integration tests (Pest), MySQL 8.4 | TST-001, TST-002 | `scripts/dev/test-php.sh mysql` | yes | — | yes | 1217 passed, 4957 assertions |
| Translation completeness (`php artisan lang:check`) | LOC-010 | part of `test-php.sh` | yes | — | yes | 2184 keys, 14 languages, no drift |
| Web client type check (`tsc --noEmit`) | — | `npm run typecheck` in `upstream/cortendesk/webclient` | yes | — | yes | passed |
| Web client unit tests (Vitest) | TST-001 | `npm test` | yes | — | yes | 72 files, 735 passed, 1 skipped |
| Formatting (Pint, changed files) | CI-001 | `scripts/dev/lint.sh` (whole tree) | yes | — | no | 31 files of the vendored tree differ; changed files must be clean |
| Static analysis (PHPStan + Larastan, level 1) | CI-001 | `scripts/dev/stanal.sh` | yes | — | no | no errors, six explained entries in `phpstan.neon` |
| ShellCheck on `installer/`, `docker/`, `scripts/`, `tests/` | CI-001 | `scripts/ci/shellcheck.sh` | yes | — | no | clean |
| actionlint on workflows | CI-007 | `scripts/ci/actionlint.sh` | yes | — | no | clean |
| Secrets in the Git history of the ref (gitleaks) | CI-003, SEC-006 | `scripts/ci/gitleaks.sh` | — | yes | no | 0 findings with the explained exceptions |
| Composer advisories (`composer audit --locked`) | CI-003 | `composer audit --locked` | — | yes | no | **1 advisory in `spomky-labs/otphp`** (to be updated) |
| npm advisories (`npm audit`) | CI-003 | `npm audit` | — | yes | no | 0 vulnerabilities |
| Vulnerabilities in the image (Trivy, fixable HIGH/CRITICAL) | CI-003, DOCK-001 | `scripts/ci/image-scan.sh` | — | yes | no | not run: `docker/Dockerfile` does not exist yet |
| Dependencies added by a pull request | CI-003 | — | — | yes (pull requests) | no | not run on GitHub |
| Checksums, SBOMs, build information | CI-005, SCL-001 to SCL-004 | `scripts/ci/release-attest.sh TAG` | — | — | yes | not run: no release yet |

## Not run by these workflows

Listed so that a green run is not read as more than it is.

| Test type | Requirements | Where it belongs |
| --- | --- | --- |
| Console tests on SQLite | TST-002, DOCK-006 | Not covered: the suite is written for MySQL/MariaDB (`phpunit.xml`), while SQLite is the default database of the image. Needs a decision |
| Console tests on PostgreSQL | — | Not supported by the upstream console |
| Browser end-to-end tests (console, browser client) | TST-005, TST-007 | Against a real deployment (ADR-008); not automated in CI |
| Visual regression, RTL and LTR | LOC-003, LOC-011, LOC-012, VIS | Against a real deployment; not automated in CI |
| Native client build and tests | TST-006, NTV | `clients-*` workflows (separate package) |
| Protocol interoperability and compatibility | TST-007, CMP-001 to CMP-012 | Manual or rig-based; evidence in the compatibility matrix |
| Installer, upgrade, rollback, backup and restore | TST-009, INS, UPG, BKP | Against a deployment; not automated in CI |
| Accessibility, performance, failure recovery | TST-008, TST-010, PRF | Not automated in CI |

## Databases

The CI jobs use the same service images and the same test login as
`scripts/dev/test-php.sh`: database `cortendesk_test`, user and password
`cortendesk_test`, root password `root`, port 3306. These are throwaway
containers; the credentials exist only for the length of a run.

## Test reports

The workflows print the counts into the run log; no report file is written.
TST-011 (test reports with counts, environments and versions) is not covered
by this package. The one skipped web client test is reported as skipped, not
as passed.
