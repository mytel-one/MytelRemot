# MyTel Remote — Test report

Report of 2026-12-11 for the default branch at `aba61ee`. It lists, per layer,
what was run, on which revision, and with what result.

Every count comes from a recorded run: the fact sheet of the main session of
2026-12-11, or a document of this repository (named where it is cited). The
author of this report ran no test; this is a record of the runs of others.
Where the revision of a run was not recorded, this report says so.

**This is not an independent review.** The runs were made by the engineering
agents and by the main session, each on its own work (self-checks). The owner
ended the independent review on 2026-11-13; the review cycles of the directive
are open (`docs/RELEASE_CHECKLIST.md`).

## 1. Summary

| Layer | Result | Revision | Section |
|---|---|---|---|
| Console (PHP, Pest) | 1964 passed, 6 skipped, 12573 assertions, on MariaDB 10.6 and on MySQL 8.4 | branch of the brand fix; merged tree `ecf3a44` | 2 |
| Translation check | 2415 keys, 15 languages, no drift | not recorded | 2 |
| Browser client (TypeScript) | 777 passed, 1 skipped; type check clean | `ecf3a44` / `5426f1e` | 3 |
| Image: Compose smoke test | 112 checks, 0 failed, four variants | `076c162` | 4 |
| Installer end to end (GitHub) | success; count not read | `076c162` | 4 |
| Website package | 1481 checks, 0 failed | branch; merged tree `f6588ae` | 5 |
| Native client patch series | 13 patches apply to fresh clones of the pinned commits | series merged as `aba61ee` | 6 |
| Continuous integration | `ci` green at three revisions; `image` green at five; `security` red at two (licence inventory, by design) and running at `aba61ee` | see the table | 7 |
| Secret scan (gitleaks) | no leak before every push of the day | up to `aba61ee` | 8 |
| Browser verification | sign-in, dashboard, session top bar; two languages; two widths; 0 console errors | the private installation and the public name | 9 |
| Native client builds | five started by hand; **result not known** | `aba61ee` | 7, 10 |

No revision has every layer green: `security` fails on the licence inventory
until the owner settles one crate, and the native client builds have no result.

## 2. Console (PHP, Laravel, Pest)

| Run | Revision | Result |
|---|---|---|
| Whole suite, MariaDB 10.6 | the branch of the brand fix (merged as `ecf3a44`) | 1964 passed, 6 skipped, 12573 assertions |
| Whole suite, MySQL 8.4 | `ecf3a44` (merged tree) | 1964 passed, 6 skipped, 12573 assertions |
| `php artisan lang:check` | not recorded | 2415 keys, 15 languages, no drift. Before it, `--accept-optional` recorded the baseline of the thirteen optional languages (2176 keys) |
| Pint | not recorded | clean |
| PHPStan with Larastan, level 1 | `0edbeba` | clean |
| ShellCheck; actionlint on the 13 workflows and the composite actions; the native client build kit under bash 3.2 | `4199e70` and `aba61ee` | clean |
| Brand guards of the console, `tests/Feature/MyTel/Design/ShellBrandingTest.php` (19 tests) | the tree before the fix, then the tree after it | red before (5 of 7 failed), green after |

Where the two runs of the whole suite were made was not recorded. The `ci`
workflow runs the same suite on both databases; it was green at `ecf3a44`,
`4199e70` and `f6588ae` (section 7), and its counts were not read.

Which six tests are skipped is not itemised in the record of 2026-12-11. A
skipped test is not a pass.

Earlier counts, kept for comparison (`docs/PROJECT_STATUS.md` and
`docs/ACCEPTANCE_MATRIX.md`, 2026-12-10): 1693 and 1694 passed, 1 skipped.

## 3. Browser client (TypeScript, Vitest)

| Run | Revision | Result |
|---|---|---|
| Unit tests | `ecf3a44` / `5426f1e` | 777 passed, 1 skipped |
| Type check (`tsc --noEmit`) | `ecf3a44` / `5426f1e` | clean |
| Name guard, `product-name.test.ts` (DEF-020) | tree before the fix, then after | fails before, passes after (`docs/DEFECT_REGISTER.md`) |

The skipped test is upstream's (`docs/PROJECT_STATUS.md`).

## 4. Image and installer

| Run | Where | Revision | Result |
|---|---|---|---|
| Compose smoke test, `scripts/dev/compose-smoke.sh` | not recorded (the job `smoke` of `ops-e2e` runs it, and that workflow succeeded at this revision) | `076c162` | 112 checks ok, 0 failed, over the variants sqlite, mariadb, external, tls |
| Installer end to end, `installer/tests/e2e.sh` | GitHub, workflow `ops-e2e`, whose job `e2e` runs it | `076c162` | success; the number of its checks was not read |
| The mark and the code of the browser client served by the image | image built from `076c162` | `076c162` | `/rdclient/app.js` as `application/javascript`; `/rdclient/logo.png` as `image/png`, with the hash of the product mark. Before DEF-021 was fixed, the mark answered 404 |
| `mytel-remote doctor` on the private installation | the private installation | image of `076c162` | "All checks passed (0 warnings)" |

What these runs close:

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
689 on Ubuntu 24.04. The smoke test counted 112 on 2026-12-11.

## 5. Website package (`website/`)

Run by the agent that wrote the package. This report cites its record, the
section "What was verified, and how" of `website/README.md`; it is not a second
run.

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

State of the workflows on GitHub, read on 2026-12-11. "Not recorded" means the
fact sheet does not name that workflow for that revision; it does not mean the
workflow did not run.

| Revision | `ci` | `security` | `image` | `ops-e2e` |
|---|---|---|---|---|
| `ecf3a44` | success | not recorded | success | not recorded |
| `076c162` | not recorded | not recorded | success | success |
| `4199e70` | success | **failure**: the `Licence inventory` job | success | not recorded |
| `f6588ae` | success | **failure**: the same job | success | not recorded |
| `aba61ee` | running when the fact sheet was written | running | success | running |

The `Licence inventory` job fails by design: `hbb_common`, a crate of the
servers, states no licence, and the acknowledgement of the owner is pending
(`docs/LICENSING.md`, section 6). The result of the other jobs of `security`
(advisories, image scan) in those runs was not read.

**Native client builds.** Five builds were started by hand on `aba61ee`
(Universal edition): Windows, Linux, Android, macOS (`arm64_host=cross`) and iOS
(`runner=cross`). **Their results are not known at the time of this report.**
No result is claimed for them here, neither success nor failure.

The `release` workflow has never run: there is no release.

## 8. Secret scan

| Run | Result |
|---|---|
| gitleaks before every push of 2026-12-11 | no leaks; the ranges held 20 commits for `f6588ae` and 2 for `aba61ee` |
| The same scan as job `secrets` of the `security` workflow (`scripts/ci/gitleaks.sh`) | part of every run of section 7 |

Earlier: the scan of the whole history was clean on 2026-12-10
(`docs/PROJECT_STATUS.md`).

## 9. Browser verification

A self-check of the main session: headless Chromium with Playwright, on
2026-12-11. The screenshots are private and are not in the repository.

| What was checked | Where | Result |
|---|---|---|
| Sign-in page, dashboard, session top bar; Persian and English; desktop and phone width | the private installation | product name with its space; Persian subtitle; accent `rgb(255,159,34)`; no upstream name or image; 0 console errors |
| The same pages, both languages | the public name of the product, over HTTPS | the same result |

The facts files of the captures (private) add, for four views (Persian and
English, desktop and phone): 0 console errors in each; the mark of the browser
client answered 200 as `image/png` with the same hash in all four; the downloads
page carries no upstream name or image and no second brand on its card; the
error box of the share page shows the product mark.

What the captures show, and what they do not show, is in
`docs/DESIGN_REVIEW.md`.

This checked pages as they load. **No real remote session against the installed
product is recorded**: the fact sheet lists a session from an external network
as not measured, and no client was verified on a device.

## 10. What was not tested

**Not measured at all (fact sheet):**

- any load, concurrency or long-run test; a soak test;
- a real remote session from an external network;
- the device ports (21115 to 21119, UDP 21116) from outside;
- video quality under network impairment.

Stress tests on the shared production infrastructure are forbidden by the
directive; the task for them (T-025) is pending.

**Not tested, by layer:**

- Console: the suite on SQLite, the default database of the image
  (`docs/TEST_MATRIX.md`); the headers in a real browser
  (`docs/SECURITY_HARDENING.md`); the breach lookup against the live service
  (faked in the tests).
- Browser client: a live session with a remote device, fullscreen, the light
  theme in a session (DEF-006, "not verified" in `docs/DEFECT_REGISTER.md`).
- Image and installer: the installer installing Docker on a host that has none;
  the scheduled backup; updates between two versions; a restore onto another
  machine; arm64 (`docs/DEPLOYMENT.md`, section 10). The published image was
  never installed: the private installation runs an image built locally from
  `076c162`, because the package on GitHub Container Registry is private.
- Native clients: every build (result not known); every client on a device;
  the compatibility checklist (`clients/mytel-remote/compatibility-checklist.md`:
  none of its tests has been run); the Persian interface of the client on a
  device.
- Website: the live site, the embed in a real page of the theme, other
  browsers, a real release (`website/README.md`, "What was not verified").
- Accessibility: a screen-reader pass, a keyboard-only walk through every
  screen, the target size of every upstream control
  (`design-system/DESIGN_SYSTEM.md`).
- Browsers: anything but headless Chromium. No Firefox, no Safari, no real
  phone, no Chrome or Edge by hand.
- Release: checksums, SBOMs and build information were never produced, because
  no release exists.
- Acceptance: no scenario of `docs/ACCEPTANCE_MATRIX.md` is recorded as passed.

## 11. Known limits of this evidence

1. **Self-checks only.** Every run was made by whoever built the thing that was
   run. No second party repeated a run, and no independent review of the
   integrated product has taken place.
2. **This report repeats; it does not measure.** No count was produced for it.
   A count is worth what the record behind it is worth.
3. **The numbers come from different revisions.** The console counts are from
   the branch of the brand fix and from `ecf3a44`; the smoke test from
   `076c162`; the website from `f6588ae`; the patch series from `aba61ee`. No
   single revision was measured on every layer.
4. **The installation that was examined is not the published product.** It runs
   a locally built image of `076c162`. That revision is on the default branch
   after `ecf3a44` and before the three merges that followed it (`4199e70`,
   `f6588ae`, `aba61ee`), and it is not the image the `image` workflow
   published.
5. **The browser evidence cannot be checked from the repository.** The captures
   and the facts files are private. A reader has this report's word for them.
6. **One browser engine, driven without a person looking.** Headless Chromium
   cannot show what a font looks like on a phone, what a screen reader reads,
   or what a user does.
7. **At rest, with nobody using it.** The checks of the installation were made
   while nobody used it; nothing says how it behaves with sessions open.
8. **In flight.** The `ci`, `ops-e2e` and `security` runs of `aba61ee` and the
   five native client builds had no result when this was written.
9. **Skipped tests are counted as skipped.** Six in the console suite, one in
   the browser client; none is itemised here.
10. **Checks whose count was not read.** For the end-to-end job at `076c162`
    only the verdict is known.
