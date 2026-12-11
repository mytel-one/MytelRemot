# MyTel Remote — Test report

Report of 2026-12-11 for the default branch. It was written three times that day:
a first pass for `aba61ee`, a second in the evening for `2b6d108`, and a third
late in the evening for `52b8b91`, which adds what the external-network test
and the upgrade of the installation showed. It
lists, per layer, what was run, on which revision, and with what result. A
result that stands from an earlier pass keeps its revision; a result of a
later pass names its source. Two commits reached the default branch after
`52b8b91` (`49e844e`, `15ef64a`); they are not described here.

Every count comes from a recorded run: a fact sheet of the main session or of
the coordinator of 2026-12-11, a run on GitHub that was read for this report
(named by its number), or a document of this repository (named where it is
cited). The third pass also read two private records of the evening that the
fact sheet of the day points to: the output of the cleanup after the
external-network tests, and the result files that the session tool wrote. The author of this report ran no test; this is a record of the runs of
others. Where the revision of a run was not recorded, this report says so.

**This is not an independent review.** The runs were made by the engineering
agents and by the main session, each on its own work (self-checks), and by the
workflows of the repository on GitHub. The owner ended the independent review
on 2026-11-13; no independent review of anything has taken place since, and
the review cycles of the directive are open (`docs/RELEASE_CHECKLIST.md`).

## 1. Summary

| Layer | Result | Revision | Section |
|---|---|---|---|
| Console (PHP, Pest), local runner | 1964 passed, 6 skipped, 12573 assertions, on MariaDB 10.6 and on MySQL 8.4; 1968 passed, 6 skipped, 12587 assertions on the merged tree of the Persian interface work (`bd8386e`) | the dependency work of 2026-12-11, on a merge of each pull request's head with the main of that moment; `bd8386e` | 2 |
| Console (PHP, Pest), the `ci` workflow on GitHub | **2073 passed, 17837 assertions at `aba61ee` to `2b6d108`; 2078 passed, 17853 assertions at `52b8b91`; none skipped**, on MariaDB 10.6 and on MySQL 8.4 | `aba61ee`, `4d9b016`, `1078e0b`, `d214a04`, `2b6d108`; `52b8b91` | 2 |
| Translation check | 2415 keys, 15 languages, no drift | `d214a04`, `2b6d108` and `52b8b91` on GitHub | 2 |
| ID and relay servers (Rust) | 105 passed, 0 failed | `2b6d108` and `52b8b91` on GitHub | 2 |
| Browser client (TypeScript) | 777 passed, 1 skipped, in 76 files; type check clean | `d214a04`, `2b6d108` and `52b8b91` on GitHub | 3 |
| Committed bundle, built again | the same 777 passed, 1 skipped | `8b7f53a` | 3 |
| Installer unit tests | 408, 76 and 289 checks, none failed, on each of Debian 12 and Ubuntu 24.04 | `2b6d108` on GitHub, the last run of `ops-e2e` | 4 |
| Image: Compose smoke test | 112 checks, 0 failed | `2b6d108` on GitHub; four variants at `076c162`; on the workstation for the images of `ac2e144` and `e9e5799` | 4 |
| Installer end to end (GitHub) | 249 checks, 0 failed | `2b6d108` | 4 |
| The installer's commands on the installation | upgrade exit 0, doctor all checks passed (0 warnings); a manual backup tested; the daily schedule on | image of `ac2e144`, 2026-12-11 | 4 |
| Real session, browser client to a device | four checks passed; the session opened in 1.7 s | the product's own installation, 2026-12-11 | 9 |
| From an external network: the `e2e-wan` workflow | first run failed on the start of its device; two runs passed (the probe, a device registered over the public Internet) | `e9e5799` (48819987005), `52b8b91` (48826854011) | 9 |
| Sessions to a device on an external network | three session tests from the workstation's browser, one in English and two in Persian; each opened in 1.7 to 2.1 s over direct WebRTC, and the command typed in each ran on the device | images of `076c162` and `ac2e144`, 2026-12-11 | 9 |
| Website package | 1481 checks, 0 failed | branch; merged tree `f6588ae` | 5 |
| Native client patch series | 13 patches apply to fresh clones of the pinned commits | series merged as `aba61ee` | 6 |
| Native client builds | five passed, once each, unsigned; none started on a device. macOS and iOS are left out by the owner's decision of 2026-12-11; Windows, Linux and Android stay and are built again after the lock update of the client | `aba61ee` | 7 |
| Continuous integration | `ci` and `image` green at `d214a04`, `2b6d108` and `52b8b91`; `security` red at every revision (the licence inventory; at `d214a04` also the image scan) | see the table | 7 |
| Secret scan (gitleaks) | no leak before every push of the day; 166 commits before the push of `2b6d108`; no count read for the pushes after it | up to `52b8b91` | 8 |
| Browser verification | sign-in, dashboard, session top bar; two languages; two widths; 0 console errors | the private installation and the public name | 9 |

No revision has every layer green: `security` fails on the licence inventory
until the owner settles one crate. The console suite has two counts that
differ, and the difference is not explained (section 2). No session was opened
from a browser on an external network: in every session of the day the browser
was in the network of the installation and only the device was outside (section
9). udp 21116 was not probed on its own.

## 2. Console (PHP, Laravel, Pest)

| Run | Revision | Result |
|---|---|---|
| Whole suite, local runner (`scripts/dev/test-php.sh`), MariaDB 10.6 and MySQL 8.4, PHP 8.5 | the dependency work of 2026-12-11, on a merge of each of the nine pull requests' heads with the main of that moment | 1964 passed, 6 skipped, 12573 assertions |
| Whole suite, local runner, on the merged tree of the Persian interface work | `bd8386e` (the merge of the default branch up to `2b6d108` into the branch); the count is in the message of the merge `f7681b7`; the database was not recorded | 1968 passed, 6 skipped, 12587 assertions |
| Whole suite, the `ci` workflow on GitHub, PHP 8.5, on MariaDB 10.6 and on MySQL 8.4 | `aba61ee` (48783145749), `4d9b016` (48793061280), `1078e0b` (48803055186), `d214a04` (48805619258), `2b6d108` (48812761362) | 2073 passed, 17837 assertions, in each job; the same count before and after the update to Pest 5 |
| Whole suite, the `ci` workflow on GitHub, PHP 8.5, on MariaDB 10.6 and on MySQL 8.4 | `52b8b91` (48824723970) | 2078 passed, 17853 assertions, in each job |
| `php artisan lang:check` | `d214a04`, `2b6d108` and `52b8b91` on GitHub, in both database jobs; and locally in the dependency work | 2415 keys, 15 languages, no drift. Before it, `--accept-optional` recorded the baseline of the thirteen optional languages (2176 keys) |
| `composer validate --strict` | the dependency work | valid |
| PHPStan with Larastan | the dependency work; the `static-analysis` job on GitHub at `d214a04`, `2b6d108` and `52b8b91` | no errors |
| Pint, whole tree | the dependency work, with pint 1.32.3 | findings in the same 14 files and rules as with pint 1.29.3. The workflow checks the changed files only, and passed |
| ShellCheck; actionlint on the 13 workflows and the composite actions; the native client build kit under bash 3.2 | the jobs of `ci` at `d214a04`, `2b6d108` and `52b8b91` (first pass: clean at `4199e70` and `aba61ee`) | passed |
| ID and relay servers, `cargo test --locked` | `2b6d108` on GitHub (48812761362): the sum of the result lines of the log; `52b8b91` (48824723970) | 105 passed, 0 failed |
| Brand guards of the console, `tests/Feature/MyTel/Design/ShellBrandingTest.php` (19 tests) | the tree before the fix, then the tree after it (first pass) | red before (5 of 7 failed), green after |

**Two counts of the console suite.** At `2b6d108` the workflow on GitHub ran
103 more tests (executed, skipped included) and 5264 more assertions than the
local runner, and skipped none where the local run skipped six; at `52b8b91`
against `bd8386e` it is 104 more tests and 5266 more assertions. Both run
`php artisan test` on the same tree. Which tests the
local run does not reach was not determined; nothing in the records of the
day explains it. Compare the list of tests of both runs before either count is
quoted as "the suite".

**Not run with the new development toolchain:** PHP 8.3, 8.4 and 8.6. Pest 5
and PHPUnit 13, in the lock file since dependency update PR #3, need PHP 8.4.1
or newer, so the development packages do not install on 8.3 any more; what
was measured is 8.5. A production installation installs without those packages
(`docs/COMPATIBILITY_MATRIX.md`).

The first pass recorded the same local counts on the branch of the brand fix
(MariaDB) and on the merged `ecf3a44` (MySQL). Which six tests the local run
skips is not itemised. A skipped test is not a pass.

Earlier counts, kept for comparison: 1693 and 1694 passed, 1 skipped
(2026-12-10, `docs/PROJECT_STATUS.md` of that day); 1334 of 1335 on the branch
of the security package (`docs/SECURITY_HARDENING.md`).

## 3. Browser client (TypeScript, Vitest)

| Run | Revision | Result |
|---|---|---|
| Unit tests, the `ci` workflow on GitHub | `d214a04` (48805619258), `2b6d108` (48812761362) and `52b8b91` (48824723970) | 76 files, 777 passed, 1 skipped |
| Unit tests, locally: `npm ci`, esbuild build, `tsc --noEmit`, vitest | the dependency work, on a merge of each pull request's head with the main of that moment | 76 files, 777 passed, 1 skipped |
| Unit tests on the committed bundle, built again with the documented command in the pinned development image | `8b7f53a` | 777 passed, 1 skipped |
| Type check (`tsc --noEmit`) | the same merges; `ecf3a44` / `5426f1e` (first pass) | clean |
| Name guard, `product-name.test.ts` (DEF-020) | tree before the fix, then after (first pass) | fails before, passes after (`docs/DEFECT_REGISTER.md`) |

The skipped test is upstream's. Sizes after `8b7f53a`: `app.js` 253,884 bytes
(unchanged) and `session.worker.js` 1,124,364 bytes (1,088,887 before). The
weight of the new worker with gzip was not measured. The installation serves
this bundle since its upgrade to the image of `ac2e144` (CHG-011): the two
sizes were read from it over the public name after the upgrade. Before, it ran
the image of `076c162`, which served the earlier bundle.

## 4. Image and installer

| Run | Where | Revision | Result |
|---|---|---|---|
| Installer unit tests (job `unit`) | GitHub, `ops-e2e`, run 48812761097 | `2b6d108` | 408, 76 and 289 checks, none failed, on each of Debian 12 and Ubuntu 24.04 |
| Compose smoke test, `scripts/dev/compose-smoke.sh` (job `smoke`) | GitHub, the same run | `2b6d108` | 112 checks ok, 0 failed |
| Compose smoke test, four variants | `ops-e2e` (first pass) | `076c162` | 112 checks ok, 0 failed, over the variants sqlite, mariadb, external, tls |
| Installer end to end, `installer/tests/e2e.sh` (job `e2e`) | GitHub, the same run | `2b6d108` | 249 checks, 0 failed |
| Installer end to end | GitHub, `ops-e2e` (first pass) | `076c162` | success; the number of its checks was not read |
| The mark and the code of the browser client served by the image | image built from `076c162` (first pass) | `076c162` | `/rdclient/app.js` as `application/javascript`; `/rdclient/logo.png` as `image/png`, with the hash of the product mark. Before DEF-021 was fixed, the mark answered 404 |
| `mytel-remote doctor` on the private installation | the private installation (first pass) | image of `076c162` | "All checks passed (0 warnings)" |
| Compose smoke test, on the workstation | the workstation | image built from `ac2e144`, and from `e9e5799` | 112 checks ok, 0 failed, over the variants sqlite, mariadb, external, tls (346 seconds for the image of `ac2e144`) |
| `mytel-remote update --image <image> --yes` (CHG-011) | the private installation | image of `ac2e144` | exit 0; the container healthy; the image of `076c162` kept as the target of rollback |
| `mytel-remote doctor` after the upgrade | the private installation | image of `ac2e144` | all checks passed, 0 warnings |
| What the installation serves after the upgrade | the private installation | image of `ac2e144` | the 12 files the sign-in page links, the browser client and its mark; `/login`, `/downloads` and `/health/ready` answer 200; `/api/version` answers `1.0.0`; HSTS on every answer |
| `mytel-remote backup`, by hand, then `--schedule --daily 02:30 --keep 7` (CHG-012) | the private installation | image of `ac2e144` | the backup tested by the tool: the checksum of the archive and of its 23 files, the integrity of the database, "The backup can be restored."; the timer enabled and active, the next run announced for 2026-12-12 02:33:17 UTC. Not seen: the first automatic run. Not made: a restore from that backup |

`ops-e2e` has not run since `2b6d108`: it starts only on a change under the
paths it watches, and the revisions after `2b6d108` changed none of them up to
`52b8b91`. The unit tests and the end-to-end test of the installer were
therefore not run again on the image of `ac2e144`; what was run on that image
is the smoke test on the workstation and the commands of the upgrade on the
installation.

What the runs at `076c162` close (first pass):

- **DEF-019** (three of twelve files the sign-in page links were not in the
  image): the end-to-end test and the smoke test now follow the links of the
  sign-in page (`docs/DEFECT_REGISTER.md`). The fix is `58151bc`; it was
  measured on the private installation after the fix, and the end-to-end test
  passed on GitHub at `076c162`.
- **DEF-021** (the mark of the browser client was not in the image): both tests
  now ask for the code and for the mark. Before the fix the path answered 404
  on the installed product.
- **DEF-018** (HSTS sent before it was switched on): the end-to-end test failed
  its check "no HSTS until it is switched on" on 2026-12-10 (236 checks, 1
  failed, on `main`). The fix is `828cc34`; the same job succeeded at `076c162`.

Earlier counts (`docs/DEPLOYMENT.md`, 2026-12-10, test engines): smoke test 100
checks; end to end 236 checks; installer unit tests 689 checks on Debian 12 and
689 on Ubuntu 24.04.

## 5. Website package (`website/`)

Run by the agent that wrote the package. This report cites its record, the
section "What was verified, and how" of `website/README.md`; it is not a second
run, and nothing of it was run again on 2026-12-11 after the merge.

| Run | Revision | Result |
|---|---|---|
| `website/tools/check.sh` | the package; again on the merged tree `f6588ae` | 1481 checks, 0 failed (PHP 8.5.13 image) |
| Syntax of every PHP file | the package | 13 files, no error, under PHP 8.0.30 and under PHP 8.5.13 |
| Contrast of the tokens | the package | 68 colour pairs, 57 required, none below its threshold |
| The plugin in a throwaway WordPress | the package | 573 unit checks and 431 smoke checks on WordPress 6.5.5, 6.6.2 and 7.2 with PHP 8.3, and on WordPress 6.5.5 and 7.2 with PHP 8.0.30 |
| Pages in a browser | the package | 32 of 32 pass, headless Chromium (`website/README.md`) |

The package is on the default branch since `f6588ae`. It is **not installed on
the live website**, and nothing of it was tested there.

## 6. Native client patch series

| Run | Revision | Result |
|---|---|---|
| `git apply --check` and `git apply` of the whole series on fresh clones of the pinned commits (RustDesk `c8fcee5`, `libs/hbb_common` `4aa4ed2`) | the series merged as `aba61ee` | applies: 2 patches for `libs/hbb_common`, 11 for the repository |
| Lock file after the series | `aba61ee` | 1024 packages, all still reached from the workspace; the package `default_net` is gone |
| `src/fingerprint.rs` after the series | `aba61ee` | reads the hardware address with `mac_address` only |
| Licence of the crate that stays, `default-net` (`rustdesk-org/netdev` at `cda9ab9d`), read through the GitHub API | — | states MIT and carries its licence file |

This is a check that the series applies. It is not a build and not a running
client.

## 7. Continuous integration and the native client builds

State of the workflows on GitHub, read on 2026-12-11. The table per revision,
with the runs that were cancelled by the next push, is in
`docs/CONTINUOUS_INTEGRATION.md`.

| Revision | `ci` | `security` | `image` | `ops-e2e` |
|---|---|---|---|---|
| `ecf3a44` | success | not recorded | success | not recorded |
| `076c162` | not recorded | not recorded | success | success |
| `4199e70` | success | **failure**: the `Licence inventory` job | success | not recorded |
| `f6588ae` | success | **failure**: the same job | success | not recorded |
| `aba61ee` | success | cancelled by the next push: gitleaks, `composer audit` and `npm audit` had passed, the `Licence inventory` job had failed, the image scan was stopped | success | cancelled: `unit` had passed, the other jobs were stopped |
| `d214a04` | success (48805619258) | **failure** (48805619052): the `Licence inventory` job, and the image scan with six findings of high severity, all in the copy of the native client's lock file that the image then held. gitleaks, `composer audit` and `npm audit` passed | success (48805618974) | no run |
| `2b6d108` | success (48812761362) | **failure** (48812761103): the `Licence inventory` job only; the image scan passed | success (48812761153) | success (48812761097) |
| `f7681b7` | cancelled by the next push (48818961616) | cancelled by the next push (48818961851) | success (48818961663) | no run |
| `e9e5799` | success (48819981405) | cancelled by the next push (48819981723) | success (48819981728) | no run |
| `ac2e144` | cancelled by the next push (48823044424) | cancelled by the next push (48823044455) | success (48823044201) | no run |
| `55b9b2b` | no run of its own | no run of its own | no run of its own | no run |
| `52b8b91` | success (48824723970) | **failure** (48824724127): the `Licence inventory` job only; `npm audit`, `composer audit`, the secret scan and the image scan passed | success (48824724202); and, started by hand, success (48825489280): the copy of the image to Docker Hub | no run |

The `Licence inventory` job fails by design: `hbb_common`, a crate of the
servers, states no licence, and the acknowledgement of the owner is pending
(`docs/LICENSING.md`, section 6). The result of the other jobs of `security`
in the runs of `4199e70` and `f6588ae` was not read. Between `aba61ee` and
`d214a04` eleven of twelve `security` runs were cancelled by the next push,
and in the evening three more (`f7681b7`, `e9e5799`, `ac2e144`): each was
still running when the next push came. `55b9b2b` has no run of its own; the
runs that follow it are those of `52b8b91`. `ops-e2e` did not start after
`2b6d108`, because nothing under the paths it watches changed up to `52b8b91`.

**The external-network test (`e2e-wan`).** Started by hand three times on
2026-12-11, from a computer of GitHub, which is in a network outside the
server's own. It is not in the table above because it has no run on a push.

| Run | Revision | Result |
|---|---|---|
| 48818138381 (15:50 UTC) | `2b6d108` | **failure**: the probe passed; the step that registers the test device stopped at once, `tests/e2e/rig/up.sh: Permission denied`. The script is called by its path there and was not executable in the repository. Fixed in `e9e5799` (the mode of three scripts in the index, and the device script calls the rig's script through `bash`) |
| 48819987005 (16:00 UTC) | `e9e5799` | success: the probe and the device step. The device registered over the public Internet with the key of the server and stayed online for 20 minutes (device 100007454) |
| 48826854011 (16:36 UTC) | `52b8b91` | success, on the upgraded installation (image of `ac2e144`): the probe and the device step (device 451396101) |

What the probe measured, the same in the two runs that passed: the name
resolves to one address; the six TCP ports answer (443, 21115, 21116, 21117,
21118, 21119); `/api/version` answers HTTP 200 with `1.0.0`; the certificate is
the one of Let's Encrypt for the official name, valid 2026-12-11 to
2027-03-11, and trusted; plain HTTP answers 308 to HTTPS. **Not probed on its
own: udp 21116.** After each test the device and its rows were removed from the
installation, and with them the temporary administrator account that had been
made for the test (one account remains); the rows of the audit table stay (3
after the first test) (`docs/CHANGE_MANAGEMENT.md`, CHG-010).

The sessions that followed each run were made from the workstation's browser,
not by the workflow: section 9.

**Native client builds.** Every client workflow passed on `main` at `aba61ee`
on 2026-12-11, once each, started by hand (Universal edition, unsigned):

| Platform | Run | Jobs that ran |
|---|---|---|
| Windows | 48783146729 | x86_64 (unsigned), aarch64 (unsigned), two bridge jobs (Flutter 3.44.9 and 3.22.3) |
| Linux | 48783154042 | x86_64 (unsigned): DEB, two RPM packages, AppImage; two bridge jobs |
| Android | 48783160850 | arm64-v8a, armeabi-v7a, x86_64, universal, AAB (unsigned); two bridge jobs |
| macOS | 48783167589 | x86_64 (unsigned) on an Intel runner; aarch64 (unsigned, cross-built on an Intel runner); the native aarch64 job skipped by design |
| iOS | 48783174414 | arm64 (unsigned, built on an Intel runner); the native job skipped by design |

Since `aba61ee` the four workflows that upload artefacts changed one line each:
the commit hash of the artifact action (v7.0.1 to v7.0.2, after the build). In
`825bda8` the two composite actions moved to the same hash. No file a build
compiles changed. **No client was started on a device.**

**The owner's decision of 2026-12-11 (`docs/ARCHITECTURE_DECISIONS.md`,
ADR-010):** macOS and iOS are left out; Windows, Linux and Android stay. The
two builds of the Apple platforms in the table above are evidence only: they
are not published and they are not built again. The builds of the three
platforms that stay have to run again after the lock update of the client that
is in preparation (`docs/DEPENDENCY_GRAPH.md`, section 4.2), because the lock
file of the client changes there; the builds of `aba61ee` then show an older
set of dependencies.

The `release` workflow has never run: there is no release.

## 8. Secret scan

| Run | Result |
|---|---|
| gitleaks before every push of 2026-12-11 (first pass) | no leaks; the ranges held 20 commits for `f6588ae` and 2 for `aba61ee` |
| gitleaks before the push of `2b6d108`, with the rules of the repository (`.github/gitleaks.toml`, v8.30.1, `--full-history`) | 166 commits scanned, no leak |
| gitleaks before every push of the evening, up to `52b8b91` | no leak; the number of commits read was not recorded |
| The scan of the coordinator over the tree for private details | 0 lines |
| The same scan as job `secrets` of the `security` workflow (`scripts/ci/gitleaks.sh`) | passed at `aba61ee` (before that run was cancelled), `4d9b016`, `d214a04`, `2b6d108` and `52b8b91` (48824724127) |

The rules matter: without `.github/gitleaks.toml` the scanner stops on names
of the symbol table of libsodium in the built bundle, which the existing
exception covers (`docs/LESSONS_LEARNED.md`).

Earlier: the scan of the whole history was clean on 2026-12-10
(`docs/PROJECT_STATUS.md` of that day).

## 9. Browser verification and the real session

**Pages, first pass.** A self-check of the main session: headless Chromium
with Playwright, on 2026-12-11. The screenshots are private and are not in the
repository.

| What was checked | Where | Result |
|---|---|---|
| Sign-in page, dashboard, session top bar; Persian and English; desktop and phone width | the private installation | product name with its space; Persian subtitle; accent `rgb(255,159,34)`; no upstream name or image; 0 console errors |
| The same pages, both languages | the public name of the product, over HTTPS | the same result |

The facts files of the captures (private) add, for four views (Persian and
English, desktop and phone): 0 console errors in each; the mark of the browser
client answered 200 as `image/png` with the same hash in all four; the downloads
page carries no upstream name or image and no second brand on its card; the
error box of the share page shows the product mark. What the captures show,
and what they do not show, is in `docs/DESIGN_REVIEW.md`.

**A real session, 2026-12-11.** The record is `tests/e2e/rig/README.md`, the
test rig of the project: a headless device that runs the unmodified official
client (1.5.5), against the product's own installation, reached through the
public name of the service. The device ran on the network of the installation
and the browser on a workstation of that network.

| Check | Result |
|---|---|
| Device registers at the ID server of the product with its public key | passed: the session's top bar showed the device as online; a device row was in the console |
| Permanent password set through the client | passed |
| Browser client opens a session to the device | passed: opened in 1.7 s, remote screen 1280×800 drawn at 7–8 frames a second, transport `WebRTC, direct`, no console error |
| Keyboard typed in the browser reaches the device | passed: a command typed through the web client created a file on the device |

The first attempt of that day failed for a reason of the rig (a dialog of the
window manager took the keyboard focus); the rig was changed for it (`59f93c9`)
and the device, its rows and its account were removed from the installation
afterwards. This is a run of the team on its own product, a self-check that no
second party repeated. **Not covered by that session:** the path from an
external network, the relay transport, file transfer, several monitors.

**Sessions to a device on an external network, 2026-12-11, in the evening
(CHG-010).** The device was the test device of the `e2e-wan` workflow: started
on the computer of GitHub that ran the workflow and registered over the public
Internet. The browser was the workstation's, in the network of the installation,
over the public name of the product. The tool is `tests/e2e/wan/session.mjs`:
it signs in to the console, opens the browser client to the device, types a
command on the remote computer and moves the pointer. Each session is a
self-check; no second party repeated it.

| Session | Image of the installation | Result |
|---|---|---|
| English, device 100007454 | `076c162` | opened in 1.7 s; remote screen 1280 × 800 drawn, 1 frame a second at the start; transport `WebRTC, direct`; the command created `/tmp/e2e-wan-ok` on the device (seen in the screenshot) |
| Persian, the same device (the tool ran twice) | `076c162` | opened in 1.8 s and, in the second run, in 2.1 s; screen ۱۲۸۰×۸۰۰ drawn («مستقیم با WebRTC»); the command ran on the device at 16:18 UTC; the tool wrote `ok: false` both times |
| Persian, device 451396101, after the upgrade | `ac2e144` | opened in 1.9 s; «مستقیم با WebRTC»; the command ran on the device at 16:40 UTC; `ok: true`; no console error |

Why the tool wrote `ok: false` on sessions that worked: it took a session for
drawn only when the browser client reported a figure of frames per second, and
a remote picture that does not change delivers no new frame, so the figure
stayed empty on a still desktop while the picture was drawn. Corrected in
`52b8b91`: the tool now waits until the canvas has the size of the remote
picture (one that received no frame keeps the default 300 × 150) and judges by
that; the figure is written down as information only. With the corrected tool
the session on the image of `ac2e144` was judged drawn with no figure at all.

One attempt before these received no picture: the canvas kept its default
size. It is the failed first attempt that the message of `52b8b91` names; its
cause was not determined.

What these sessions show:

- a device registers from an external network, and a session between two
  networks opens over a direct WebRTC transport;
- the browser client works in a session in Persian: the resolution in Persian
  digits and the transport in Persian words were read on the screen;
- a command typed in the browser reaches the device over the public name.

What they do not show:

- **the path from a browser on an external network.** In every session the
  browser was in the network of the installation and only the device was
  outside. That path is not tested;
- that the device saw the pointer that the tool moved: nothing checked it;
- that a session ends when Disconnect is clicked: the tool clicks the button,
  catches an error and records `disconnected` without looking;
- udp 21116 on its own: a direct session across two networks is the evidence
  for it that the README of the test names, and no probe measured it;
- the relay transport, file transfer, several monitors, audio, clipboard.

The installation saw the devices of these tests under the router's own address
(the fact sheet of the day calls it hairpin): its records do not show where a
device connects from. Why the router does this was not examined.

## 10. What was not tested

**Not measured at all:**

- any load, concurrency or long-run test; a soak test;
- a remote session whose browser is on an external network (the sessions of
  the evening had the device outside and the browser in the network of the
  installation);
- udp 21116 from outside (the six TCP ports were probed from a network outside
  on 2026-12-11);
- video quality under network impairment.

Stress tests on the shared production infrastructure are forbidden by the
directive; the task for them (T-025) is pending.

**Not tested, by layer:**

- Console: the suite on SQLite, the default database of the image
  (`docs/TEST_MATRIX.md`); the suite on PHP 8.3, 8.4 and 8.6 with the new
  development toolchain; the headers in a real browser
  (`docs/SECURITY_HARDENING.md`); the breach lookup against the live service
  (faked in the tests).
- Browser client: a live session opened from a browser on an external network,
  the relay transport, file transfer, several monitors, fullscreen, the light
  theme in a session, that the device sees the pointer moved from the browser,
  and that a session ends when Disconnect is clicked. A session in Persian was
  made on 2026-12-11 (section 9).
- Image and installer: the installer installing Docker on a host that has none;
  the first automatic run of the scheduled backup (the schedule is on; the
  timer's first run is announced for 2026-12-12 02:33:17 UTC); an update
  between two released versions (one update between two pre-release builds of
  the same version was made, CHG-011); a restore onto another machine, and a
  restore made from a backup of the installation itself; arm64
  (`docs/DEPLOYMENT.md`, section 10). The
  published image was never installed: the private installation runs an image
  built on the workstation from `ac2e144`, because the package on GitHub
  Container Registry is private, and the copy on Docker Hub has not been pulled.
- Native clients: every client on a device, and the Persian interface of the
  client on a device; the builds of Windows, Linux and Android after the lock
  update of the client (the builds that exist are those of `aba61ee`). macOS
  and iOS are left out by the owner's decision of 2026-12-11; while they were
  in, the Apple Silicon runners were not used (the native jobs of the macOS and
  iOS workflows were skipped: both arm64 packages were built on Intel runners);
  the compatibility checklist
  (`clients/mytel-remote/compatibility-checklist.md`: none of its tests has
  been run).
- Website: the live site, the embed in a real page of the theme, other
  browsers, a real release (`website/README.md`, "What was not verified").
- Accessibility: a screen-reader pass, a keyboard-only walk through every
  screen, the target size of every upstream control
  (`design-system/DESIGN_SYSTEM.md`).
- Browsers: anything but headless Chromium. No Firefox, no Safari, no real
  phone, no Chrome or Edge by hand.
- Release: checksums and build information of a release were never produced,
  because no release exists (the image workflow attaches an SBOM and provenance
  to the image it publishes).
- Acceptance: no scenario of `docs/ACCEPTANCE_MATRIX.md` is recorded as passed.

## 11. Known limits of this evidence

1. **Self-checks only.** Every local run was made by whoever built the thing
   that was run. The workflows of the repository ran the same suites on GitHub;
   that is the same tree checked a second time by machines, not a review by a
   second party. No independent review of anything has taken place.
2. **This report repeats; it does not measure.** No count was produced for it.
   A count is worth what the record behind it is worth.
3. **The numbers come from different revisions.** The local console counts come
   from the merges of the dependency work and from `bd8386e`; the counts on
   GitHub from `d214a04`, `2b6d108` and `52b8b91`; the sessions and the browser
   checks from the installations of `076c162` and `ac2e144`; the external
   network runs from `e9e5799` and `52b8b91`; the website from `f6588ae`; the
   patch series and the client builds from `aba61ee`. No single revision was
   measured on every layer.
4. **The installation that was examined is not the published product.** It ran
   a locally built image of `076c162` (24 commits of the first-parent line
   behind `2b6d108`, 18 of them merges) until the evening, and runs a locally
   built image of `ac2e144` since CHG-011. Neither is the image the `image`
   workflow published or the copy on Docker Hub; that copy has not been
   installed anywhere.
5. **The browser evidence cannot be checked from the repository.** The captures
   and the facts files are private. A reader has this report's word for them.
6. **One browser engine, driven without a person looking.** Headless Chromium
   cannot show what a font looks like on a phone, what a screen reader reads,
   or what a user does.
7. **At rest, with nobody using it.** The checks of the installation were made
   while nobody used it; nothing says how it behaves with sessions open.
8. **Two counts of the console suite.** 2078 in the workflow on GitHub at
   `52b8b91`, 1968 and 6 skipped locally at `bd8386e`; the difference is not
   explained (section 2).
9. **Skipped tests are counted as skipped.** Six in the local console suite,
   none in the workflow on GitHub, one in the browser client; none is itemised
   here.
10. **Checks whose count was not read.** For the end-to-end job at `076c162`
    only the verdict is known.
11. **In every session over two networks the browser was inside.** The device
    was on an external network and the browser in the network of the
    installation. Nothing here says how the browser client behaves for a user
    who is away.
12. **The end of a session and the pointer were not checked.** The session tool
    records that it disconnected after a click whose failure it swallows, and
    nothing on the device confirmed the pointer movement.
13. **The upgrade and the backup were made once, on one installation.** One
    `update` and one manual backup tested by its own tool: no second
    installation, no restore from that backup, and the first automatic run of
    the schedule has not been seen.
