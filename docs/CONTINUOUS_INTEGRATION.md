# Continuous integration and supply chain

Status on 2026-12-11: the workflows run on GitHub on every push to the
default branch since 2026-12-10; the state per revision is in the next
section. (On 2026-12-10, before the first push, this read: implemented and
validated locally — actionlint, ShellCheck, YAML parse, and every command the
workflows run was run in containers — and none of the workflows had run on
GitHub.)

## State per revision (read on 2026-12-11)

"Not recorded" means the record of the day does not name that workflow for
that revision; it does not mean the workflow did not run. "Cancelled" is the
conclusion GitHub gives a run that the concurrency group stopped (below).

| Revision | `ci` | `security` | `image` | `ops-e2e` |
| --- | --- | --- | --- | --- |
| `ecf3a44` | success | not recorded | success | not recorded |
| `076c162` | not recorded | not recorded | success | success |
| `4199e70` | success | **failure**: the `Licence inventory` job | success | not recorded |
| `f6588ae` | success | **failure**: the same job | success | not recorded |
| `aba61ee` | success (48783145749) | **cancelled** (48783145469) by the next push, 14 minutes in: gitleaks, `composer audit` and `npm audit` had passed, the `Licence inventory` job had failed, the image scan was stopped | success (48783145639) | **cancelled** (48783145752): `unit` had passed, the other three jobs were stopped |
| 12 pushes from `5b86659` to `bf0620d`: the nine merges of the dependency updates and three work packages (`wp/e2e-rig`, `wp/defect-024`, `wp/records`) | success at 8 of them; cancelled at 4 (`8c95571`, `83151c5`, `16850f6`, `bf0620d`) | **failure** at `4d9b016` (48793061205): the `Licence inventory` job; the other four jobs passed. **Cancelled** at the other 11, none of them at its end | success at 11; **cancelled** at `83151c5` (48797779398) before any job started | success at `5b86659` (48785262758) and `16850f6` (48798433869); no run at the others |
| `d214a04` (with `wp/client-licences` on the default branch) | success (48805619258), 10 jobs | **failure** (48805619052): two jobs. `Licence inventory`, and the image scan with six findings of high severity, all in the copy of the native client's lock file that the image then held | success (48805618974) | no run: the push changed none of the paths the workflow listens to |
| `2b6d108` (with `wp/client-docs` and `wp/readme`) | success (48812761362), 10 jobs | **failure** (48812761103): one job, `Licence inventory`. The image scan passed on the image that no longer holds that copy | success (48812761153) | success (48812761097), the four jobs |
| `f7681b7` (the first merge of `wp/fa-polish`) | **cancelled** (48818961616) by the next push | **cancelled** (48818961851) | success (48818961663) | no run |
| `e9e5799` | success (48819981405) | **cancelled** (48819981723) | success (48819981728) | no run |
| `ac2e144` (the second merge of `wp/fa-polish`) | **cancelled** (48823044424) | **cancelled** (48823044455) | success (48823044201) | no run |
| `55b9b2b` (the merge of `wp/records2`) | no run of its own | no run of its own | no run of its own | no run |
| `52b8b91` | success (48824723970), 10 jobs | **failure** (48824724127): one job, `Licence inventory`. The image scan passed | success (48824724202); and, started by hand with the commercial registry set, success (48825489280) | no run: the pushes from `f7681b7` to `52b8b91` changed none of the paths the workflow listens to |
| `49e844e` | success (48831099642) | **cancelled** (48831099412) by the next push | success (48831099456) | no run |
| `15ef64a` (the merge of `wp/fa-polish`: the lists with row actions) | success (48832744025) | **failure** (48832743908): one job, `Licence inventory`. The image scan passed | success (48832744108) | no run |
| `4b4f963` (the merge of `wp/rd-face`; `f3d4a3a` reached the default branch with it) | **cancelled** (48838388744) by the next push | **cancelled** (48838388765) by the next push | success (48838388776) | no run |
| `6a1786f` (the merge of `wp/records3`) | success (48839560505) | **failure** (48839560581); not read job by job | success (48839560529) | no run |
| `758c7e4` (the merge of `wp/client-advisories`) | success (48843237012) | **failure** (48843237071): one job, `Licence inventory`. `Rust advisories` passed, its first run; the image scan passed | success (48843236820) | no run: the push changed none of the paths the workflow listens to |
| `215b06a` (the merge of `wp/hsts`) | success (48846547860) | **failure** (48846547769): one job, `Licence inventory` | success (48846547755) | success (48846547846), the four jobs |
| `f1eb810` (the merge of `wp/hsts2`) | success (48850302220) | **failure** (48850302278): one job, `Licence inventory`. The image scan passed | success (48850302375) | success (48850302593), the four jobs |
| `74e0ab1` (the merge of `wp/server-lock`) | success (48857781996) | **failure** (48857781931): `Licence inventory` alone; `Rust advisories`, which reads the lock file of the servers since this revision, and the image scan passed among the others | success (48857781861) | no run: the push changed none of the paths the workflow listens to |
| `e87467f` (the merge of `wp/hsts3`) | success (48861660310) | **failure** (48861660342): `Licence inventory` alone; `Rust advisories`, which reads both lock files, gitleaks, `composer audit`, `npm audit` and the image scan passed among the others | success (48861660348); and, started by hand with the commercial registry set, success (48863689701): the copy to Docker Hub | success (48861660390), the four jobs |

The night brought ten revisions to the default branch after `52b8b91`, from
`49e844e` to `e87467f`. Their runs were read on 2026-12-11 at 18:53 UTC, at
19:40 UTC, at 19:56 UTC and, for `e87467f`, again at 20:27 UTC after its runs
had ended, job by job where a run had ended.

- The `Licence inventory` job fails **by design**: `hbb_common`, a crate of
  the servers, states no licence, and the acknowledgement of the owner is
  pending (`LICENSING.md`, section 6). It failed in every `security` run of
  the default branch that was read on 2026-12-11.
- **Image scan.** At `d214a04` it failed: six findings of high severity, all
  in `app/licenses/native-client/locks/Cargo.lock`, the copy of the native
  client's lock file that the licence job reads and that went into the image
  with the folder `licenses/` (`libgit2-sys` 0.14.2 and `openssl` 0.10.68;
  Alpine 3.25.0, the web client's packages and the console's vendor directory:
  none). Since `825bda8` the build context leaves the lock evidence and the
  two lists of the native client out: no native client is in the image
  (`ARCHITECTURE_DECISIONS.md`, ADR-009). At `2b6d108` and at `52b8b91` the
  job passed, and at `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`, `74e0ab1` and
  `e87467f`: no
  vulnerability of high or critical severity with a fix. The job does not look
  at the medium and low severities, nor at those without a fix.
- **Advisories of the console and of the browser client.** `composer audit`
  and `npm audit` passed in every `security` run of the default branch whose
  jobs were read on 2026-12-11 (`aba61ee`, `4d9b016`, `d214a04`, `2b6d108`,
  `52b8b91`, `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`, `74e0ab1`, `e87467f`).
  The result of the other jobs in the runs of `4199e70` and `f6588ae` was not
  read.
- **Rust advisories of the native client and, since `74e0ab1`, of the
  servers.** The job `cargo-audit` ran on
  GitHub for the first time at `758c7e4` (48843237071) and passed. It passed
  again at `215b06a` (48846547769) and at `f1eb810` (48850302278). Until
  `74e0ab1` it read the lock file of the native client only, and no job read
  the lock file of the servers. Since `74e0ab1` it reads that lock file too,
  against the list of accepted advisories `licenses/server-advisories-accepted.txt`
  (six advisories accepted with their reason, after a lock update that closed
  six), and it passed at `74e0ab1` (48857781931) and at `e87467f` (48861660342)
  (`docs/SECURITY_AUDIT.md`,
  section 2.10). What the first run at `758c7e4` printed was not read: only
  its verdict.
- **Native client builds.** The five builds started by hand on `aba61ee`
  (Universal edition) passed, once each (Windows, Linux, Android, macOS with
  `arm64_host=cross`, iOS with `runner=cross`); the run numbers are in
  `TEST_REPORT.md`, section 7. Every artefact is unsigned and no client was
  started on a device. Since `aba61ee` the only change to those workflows is
  the commit hash of the artifact action (v7.0.1 to v7.0.2); the lock file
  changed with patch 12 (`758c7e4`). On 2026-12-11 the owner left macOS and iOS
  out of the release and kept Windows, Linux and Android
  (`ARCHITECTURE_DECISIONS.md`, ADR-010). On the lock file of patch 12 the
  three builds were started by hand on `758c7e4`: Linux (48843277823),
  Android (48843319498) and Windows (48843255126) passed, so every client
  that stays in the release was built on that lock once. No
  artefact is signed and no client was started on a device.
- The `release` workflow ran for the first time on 2026-12-13, on the
  publication of `v1.0.2`: it failed in its first job, and passed by hand after
  its correction (DEF-081, DEF-082; the section on release evidence).
- gitleaks ran before every push of the day and found no leak (the ranges
  held 20 commits for `f6588ae` and 2 for `aba61ee`; the last scan before the
  push of `2b6d108`, with the rules of the repository and over the whole
  history, read 166 commits). The scans before the pushes of the evening found
  no leak either; their number of commits was not recorded.
- **The scan before a push was corrected in the night.** The scans of the day
  before 17:35 UTC ran on a clone that stayed behind the default branch and
  said so nowhere: it reported 166 commits for three pushes. The job `secrets`
  of the `security` workflow scanned each push after it. Since then the clone
  is moved to the tip on every call and the count is printed beside the count
  of the branch: 257 commits at `f1eb810`, no leak in the whole history. The
  scan of the tree for private details found 0 lines at every push.
- **The security-update jobs of the dependency graph ran again at `758c7e4`**
  (18:05 UTC), on the evidence copy of the new lock: seven, for `git2`,
  `rpassword`, `idna`, `glib`, `time`, `openssl` and `libgit2-sys`; all failed.
  Nine had failed at `d214a04`; `rand` and `crossbeam-channel` are no longer
  named, their advisories being closed by patch 12. The logs of the seven were
  not read (`DEPENDENCY_GRAPH.md`, section 4.2). The seven failed again at
  `74e0ab1` (19:24 UTC); their logs were not read either.

**How the concurrency groups behaved on 2026-12-11.** The afternoon brought
twelve pushes to the default branch in under two hours (12:44 to 14:38 UTC).
`ci`, `security` and `ops-e2e` cancel the run of the same ref that is still
going, and did: eleven of the twelve `security` runs were cancelled by the next
push, so only `4d9b016` ran to its end. In the two cancelled `security` runs
that were read job by job (`aba61ee` and `83151c5`) the image scan was the job
still running when the next push came. A cancelled run is not a pass: for most
revisions of that series there is no finished `security` run. `image` never
cancels a run in progress; its run at `83151c5` was cancelled with no job
started, one second after the next push, which is what a waiting run does when
a newer one is queued in the same group. That reading of the cause was not
confirmed from a log. `release` has the same setting as `image`.

The evening brought four revisions with runs, in half an hour (15:54 to 16:25
UTC). `ci` was cancelled at two of them (`f7681b7`, `ac2e144`) and `security`
at three (`f7681b7`, `e9e5799`, `ac2e144`); both ran to their end at `52b8b91`,
and `ci` also at `e9e5799`. `image` finished at each of the four.

The night brought nine pushes in under three hours (16:59 to 19:45
UTC), for ten revisions. `security` was cancelled at two of them (`49e844e`,
`4b4f963`) and `ci` at one (`4b4f963`, six minutes before the next push); both
ran to their end at `15ef64a`, `6a1786f`, `758c7e4`, `215b06a`, `f1eb810`,
`74e0ab1` and `e87467f`. `image` finished at each of the nine. `ops-e2e`
started at `215b06a`, at `f1eb810` and at `e87467f`, the three pushes that
changed `docker/` or `installer/`.

- **Red checks on four pull requests before anyone touched them.** The
  `ci` and `security` runs of PRs 4, 6, 8 and 10 (created 2026-12-10 11:54
  UTC) failed in every job that ran, at the step that checks the source out,
  with
  `fatal: No url found for submodule path 'upstream/cortendesk-server/libs/hbb_common' in .gitmodules`
  (read in the log of run 48540061433). The later run on a pull request
  (PR #2, 2026-12-11 11:19 UTC, run 48771924340) was green in `ci`. The cause
  of the earlier failure was not determined.

The counts of the tests these workflows run are in `TEST_REPORT.md`.

Thirteen workflow files are under `.github/workflows/`. Four are named `ci`,
`security`, `image` and `release`. The operations kit adds `ops-e2e`
(`ops-e2e.yml`). Two belong to the test package and run by hand only:
`e2e-wan.yml` and `e2e-session.yml`. The native client package adds the five
`clients-*` build workflows and `clients-bridge.yml`, which each of them calls
first. All are linted by the same script.

| Workflow | Runs on | Jobs |
| --- | --- | --- |
| `ci` (`ci.yml`) | push to `main` and `wp/**`, pull requests, by hand | Nine jobs, ten runs of them, since `cc4856d`: `console` (PHP 8.5, on MariaDB 10.6 and on MySQL 8.4), which ends with the translation check (`php artisan lang:check`, fails on drift; English and Persian are required); `formatting` (Pint on changed files); `static-analysis` (PHPStan, Larastan); `webclient` (type check and tests); `servers` (`cargo test --locked` of the ID and relay servers, `scripts/ci/servers-test.sh`, with the patches of `docker/patches/hbb_common` applied); `shellcheck`; `actionlint`; `kit-bash32` (the native client build kit under bash 3.2, the default shell of macOS); `client-licences` (the licence inventory of the native clients, `scripts/ci/client-licence-inventory.sh --check`, offline) |
| `security` (`security.yml`) | the same pushes, version tags (`v<digit>…`), pull requests, weekly (Monday 06:17 UTC), by hand | Eight jobs. Six on every run: `secrets` (gitleaks over the history of the ref), `composer-audit` (`composer audit --locked` through `scripts/ci/composer-audit.sh`), `npm-audit`, `cargo-audit` (`cargo audit` on the lock file evidence of the native client through `scripts/ci/advisories_check.sh`, added on 2026-12-11; since `74e0ab1` also on the lock file of the ID and relay servers, against `licenses/server-advisories-accepted.txt`), `license-inventory` (`scripts/ci/license-inventory.sh`), `image-scan` (Trivy on the image built from the commit; a HIGH or CRITICAL vulnerability with a fix fails the run). Two by event: `dependency-review` on pull requests only, `published-image-scan` weekly and by hand only |
| `image` (`image.yml`) | push to `main`, push of a version tag, by hand | `plan` (decide whether to publish), `build` for linux/amd64 and linux/arm64, `merge` (the tags on one image; publish to GitHub Container Registry, SBOM and provenance attestations). By hand only: `commercial-registry`, the copy of the published image to the commercial registry |
| `ops-e2e` (`ops-e2e.yml`) | push to `main` or `wp/**` that changes `docker/**`, `installer/**`, `scripts/dev/test-installer.sh`, `scripts/dev/compose-smoke.sh` or the workflow file, weekly (Monday 05:37 UTC), by hand | `unit`: the unit tests of the installer and of the command-line tool on Debian 12 and Ubuntu 24.04; `image`: the product image, saved to a file; `smoke`: `scripts/dev/compose-smoke.sh` against it; `e2e`: `scripts/dev/test-installer.sh`, the documented installation path end to end |
| `release` (`release.yml`) | published release (stable or pre-release), by hand for a tag | the console and web client tests on the tagged commit, then `SHA256SUMS`, SBOMs and `build-info.json` attached to the release, then a verification download |
| `clients-*` (`clients-windows`, `clients-linux`, `clients-macos`, `clients-android`, `clients-ios`), with `clients-bridge` | by hand only | apply the patch series to a fresh clone of RustDesk 1.5.5, generate the bridge files, build the packages of the platform. The artefacts are named `...-unsigned`, hold `SHA256SUMS` and `INSPECTION.txt`, and are kept 14 days (`clients/mytel-remote/README.md`). Nothing is signed |

Requirements covered (see `docs/acceptance/register-c.txt`): CI-001, CI-002
(unit and integration part; browser tests run against a deployment, see
`docs/TEST_MATRIX.md`), CI-003, CI-004 (container part; native builds are the
`clients-*` workflows), CI-005, CI-006, CI-007, CI-008, LOC-010, SCL-001,
SCL-002, SCL-003 and the provenance half of SCL-004. No artifact is signed. The `Licence
inventory` job serves LIC-001, which is not met yet: see `docs/LICENSING.md`.

## Rules every workflow follows

- **Permissions.** Workflow level is `contents: read`. Only these jobs have
  more: `build` and `merge` in `image` (`packages: write`), the `bundle` jobs
  in `image` (`packages: read`, to pull the published image) and its `release`
  job (`contents: write`, for the draft release of a version tag and its
  assets), `attest` in `release`
  (`contents: write` to attach files, `actions: read` to list the runs of the
  commit, `packages: read` to pull the image), the `commercial-registry` job
  in `image` and the weekly scan of the published image (`packages: read`).
- **No token left behind.** Every checkout sets `persist-credentials: false`.
- **Pull requests from forks** get no secret. `ci` and `security` use only the
  automatic token; `image` and `release` do not run on pull requests.
- **Pinned third-party code.** Actions are pinned to full commit SHAs with the
  tag in a comment (`uses: actions/checkout@3d3c42e… # v7.0.1`). Tools that run
  as container images are pinned by digest in `scripts/ci/`. `scripts/ci/actionlint.sh`
  fails when a third-party action is not pinned that way; no exception is
  listed at the moment.
- **Concurrency.** `ci`, `security` and `ops-e2e` cancel the older run of the
  same ref (`cancel-in-progress: true`). `image` and `release` never cancel a
  run in progress: a publication or an attestation runs to the end, and a
  second run of the same ref waits. What the first setting did on 2026-12-11,
  when the pushes came minutes apart, is under the state per revision. (Until
  2026-12-11 this bullet named only `ci` and `security` as the ones that
  cancel.)
- **Timeouts** on every job, from 5 to 150 minutes.
- **Nothing deploys.** No workflow reaches a server. `image` publishes a
  container image and, from a version tag, attaches the installers and the
  bundles to a draft release; `release` attaches files to the published GitHub
  release.

## Known state on 2026-12-10

Measured on the tree of commit `5f31078` plus this package:

| Check | Result |
| --- | --- |
| Console tests, MariaDB 10.6 and MySQL 8.4 | 1217 passed each (`scripts/dev/test-php.sh`) |
| `php artisan lang:check` | 2184 keys, 14 languages, no drift |
| Web client (`npm ci`, typecheck, tests) | 72 files, 735 passed, 1 skipped |
| `npm audit` | 0 vulnerabilities |
| **`composer audit --locked`** | The `security` workflow found five advisories for `guzzlehttp/guzzle` 7.15.5 at commit `3d6f884` (2026-12-10). `guzzlehttp/guzzle` 7.17.5, `guzzlehttp/promises` 2.6.2, `guzzlehttp/psr7` 2.13.7 and `laravel/framework` 13.46.0 (six advisories of 2026-12-09 fixed in 13.46.0) were then locked; the whole console suite passed on MariaDB and MySQL with them. Composer 2.11.3 still lists two advisories for the framework, `PKSA-4hy6-m98j-dz9f` and `PKSA-8qx3-n5y5-vvnd`, that do not affect any release from 13.27.0 on: the database writes the ranges of two branches in one line (`>=12.45.0|<13.27.0`, `<11.44.1|>=12|<12.1.1`), which that Composer reads as unbounded. Checked against the GitHub Advisory Database (GHSA-5wcm-3v2w-8362: `>= 13.0.0, < 13.27.0`; GHSA-78fx-h6xr-vch4: `>= 12.0.0, < 12.1.1`, `>= 11.0.0, < 11.44.1`, `< 10.48.29`). The `security` workflow therefore runs `scripts/ci/composer-audit.sh`: the audit with these two entries left out while the locked release is outside their real range (on an older release they count again); every other advisory fails the run as before. Composer 2.11 also refuses `composer update laravel/framework` for the same reason until the block is switched off for that one command: `composer config -g policy.advisories.block false`. On the evening of 2026-12-10 the audit found three advisories for `league/commonmark` 2.10.3 (run of commit `58151bc`); 2.10.11 is locked since, with `nette/schema` 1.4.0 and `nette/utils` 4.1.6, and the audit on the locked packages reports nothing. |
| Pint, whole tree | 31 files differ (18 under `tests`, 11 under `app`, `routes/api.php`, `config/livewire.php`); CI checks changed files only |
| PHPStan (Larastan), level 1 | no errors with six explained entries in `phpstan.neon` |
| gitleaks | 0 findings on this branch with `.github/gitleaks.toml`; 17 false positives without it. A second exception covers one made-up password in the breach-check test that branch `wp/security-hardening` adds, in that file only |
| ShellCheck | clean on the integrated tree (2026-12-10, commit `a47a8ee`): 41 scripts under `installer/`, `docker/`, `scripts/` and `tests/`, 0 findings |
| actionlint | clean on every workflow file of the integrated tree (`a47a8ee`) |
| ID and relay servers | `cargo test --locked` of the whole tree with the patch that removes `default_net`: 105 passed, 0 failed, measured on 2026-12-10 in the image of the server stage |
| Trivy image scan | the `security` workflow scanned the image built from `58151bc` on the runner (2026-12-10): the job passed |
| **Licence inventory** | **fails** on the integrated tree, as it must: one crate of the servers states no licence anywhere (`hbb_common`; `default_net` was removed on 2026-12-10). The inventory holds 813 components; everything else is verified and admitted. It passes as soon as the owner settles that crate (`docs/LICENSING.md`, section 6) |
| Licence inventory of the native clients | passes since 2026-12-11, when the job was added: the two committed lists equal what the lock copies and the caches produce. They hold 1028 Rust crates since the lock update of 2026-12-11 (patch 12 of the series) and 213 Flutter and Dart packages; 21 crates and every Dart package are findings for the owner, which this job does not fail on (`docs/LICENSING.md`, section 8). Measured locally in the pinned image, on a Linux copy and through WSL on the Windows worktree. On GitHub the job passed at `d214a04` and at `2b6d108` (runs 48805619258 and 48812761362), with the lists of 1025 crates; the `ci` workflow, which holds the job, was green with the lists of 1028 at `758c7e4`, `215b06a` and `f1eb810` (the output of the job was not read there) |
| Rust advisories (`cargo-audit`) | added on 2026-12-11: `scripts/ci/advisories_check.sh` reads `licenses/native-client/locks/Cargo.lock` with cargo-audit 0.23.0, built from source in the pinned image, and fails on a vulnerability outside `licenses/native-client/advisories-accepted.txt` (22 advisories, each with its reason) and on a stale line of that list. Measured locally in a fresh container: it passes on the lock after patch 12 and fails with 13 vulnerabilities on the lock before it. On GitHub it passed at `758c7e4` (48843237071, its first run), at `215b06a` (48846547769) and at `f1eb810` (48850302278), read on 2026-12-11 at 18:53 UTC (`docs/SECURITY_AUDIT.md`, section 7.5). Until `74e0ab1` it read the lock file of the native client only. Since `74e0ab1` the script also reads `upstream/cortendesk-server/Cargo.lock`, against `licenses/server-advisories-accepted.txt` (six advisories, each with its reason); the advisory check of the repository, run by hand on that lock with an empty list in the night of 2026-12-11, found 12 vulnerabilities there, 6 of them closed by the lock update of `74e0ab1`. The job passed at `74e0ab1` (48857781931) and at `e87467f` (48861660342) (`docs/SECURITY_AUDIT.md`, section 2.10) |
| `image` workflow | **did not finish on 2026-12-10**: four runs (`d8e36b9` to `0f3baaf`) were stopped at the 60 minutes a job may take. One job built both architectures on an x86 runner, and the arm64 half emulated a processor through the Rust servers. Since the commit that carries this line each architecture builds on a runner of its own (`ubuntu-24.04-arm` for arm64, 90 minutes at most), pushes by digest, and a third job puts the tags on one image and confirms the attestations (`6f0cb79`). Measured since: the workflow was green on 2026-12-11 at `ecf3a44`, `076c162`, `4199e70`, `f6588ae` and `aba61ee`, and at every later push of that day that was read, up to `f1eb810`, and at `74e0ab1` (48857781861) and `e87467f` (48861660348); one queued run (`83151c5`) was cancelled before any job started. The package it publishes to is private |
| `ops-e2e` workflow | ran on GitHub for `58151bc` (2026-12-10): all four jobs passed, among the end-to-end checks the two that follow the stylesheets and scripts the sign-in page links (they failed by hand against an image that lacked them, 12 linked and 3 not served). It ran again for `076c162` (2026-12-11) and succeeded; the smoke test counted 112 checks there. It succeeded at `5b86659`, `16850f6` and `2b6d108` (2026-12-11), at `215b06a` (run 48846547846, the four jobs; its counts were not read) and at `f1eb810` (48850302593, the four jobs). Read in the log of `2b6d108` (run 48812761097), where all four jobs passed: the unit tests 408, 76 and 289 checks, none failed, on each of Debian 12 and Ubuntu 24.04; the smoke test 112 checks, none failed; the end to end 249 checks, none failed. It did not run at `74e0ab1`: that push changed none of the paths it listens to. It succeeded at `e87467f` (48861660390, the four jobs; its counts were not read) |

## Workflows of other packages

`scripts/ci/actionlint.sh` checks every workflow file, including those that
belong to another package. A file that does not pass yet is listed in
`other_package` in that script, is skipped with a warning on every run, and
is removed from the list as soon as it is fixed. The list is empty since
2026-12-10: `e2e-wan.yml` and `e2e-session.yml` pin their actions to commit
SHA values with version comments (`checkout` v7.0.1 and `upload-artifact`
v4.6.2, both verified through the GitHub API), and `e2e-wan.yml` uses a fixed
job timeout with a checked input instead of an addition inside an expression.
The `clients-*` workflows of the native client package arrived with `4199e70`
and are checked the same way: actionlint is clean on the 13 workflows and the
composite actions at `4199e70` and at `aba61ee`, and the `actionlint` job of
`ci` passed at `d214a04` and at `2b6d108`. Since dependency update PR #2
(`5b86659`) `upload-artifact` is at v7.0.2, at one commit hash, in every
workflow and composite action that uses it; the two composite actions that
build macOS and iOS followed in `825bda8`.

## Commercial registry (Docker Hub): by hand only

Nothing is published there automatically. The `commercial-registry` job of
`image` is started by hand: run the `image` workflow on the published tag (or
on `main`) with **commercial registry** set to true.

It reads two entries on the repository (Settings → Secrets and variables →
Actions) and **fails with a message naming what is missing** when either is
not set; nothing is published in that case:

| Kind | Name | Content |
| --- | --- | --- |
| Secret or variable | `DOCKERHUB_USERNAME` | the account or organization on the commercial registry |
| Secret | `DOCKERHUB_TOKEN` | an access token of that account with read and write scope |

Image name there: `docker.io/<DOCKERHUB_USERNAME>/mytel-remote`, the same tags
as on GitHub Container Registry. No credential is stored in the repository,
and no account is assumed anywhere in the workflows.

**What is there on 2026-12-11.** The owner gave the credential of the
registry that day (DEF-001 closed); the two entries are set on the repository.
The job ran against Docker Hub for the first time on 2026-12-11, at 16:29 UTC
(run 48825489280, on `52b8b91`, started by hand), and succeeded. It copied,
by digest, the manifest list that the push run of `52b8b91` (48824724202) had
published to GitHub Container Registry under `main` a few minutes before:

| | |
| --- | --- |
| Image | `docker.io/dashsaman/mytel-remote:main` |
| Digest of the manifest list | `sha256:5ceb2a4a03ac906a76887c2b060ba3832e4b3c93e48669a586161a2f9b3c22de`, the same on both registries |
| What it holds | linux/amd64 and linux/arm64, with the SBOM and provenance attestations |
| Read without a credential | yes: the manifest answered HTTP 200 to a reader who was not signed in |
| Tags there | `main` only. No version tag and no `latest`: nothing is released, and `main` is a pre-release build. (On 2026-12-13 the tags of `v1.0.0`, `v1.0.1` and `v1.0.2` were added: `1.0.0`, `1.0.1`, `1.0.2`, and `1.0` and `latest` on the image of `1.0.3`, the published release.) |

Two things follow. Neither copy is an image of the installation of the owner,
which was built, all day, on
a workstation (from `ac2e144` in the evening, then from `4b4f963`, `215b06a`,
`f1eb810`, `74e0ab1` and `e87467f`). And the copy does not repeat itself: each push to the
default branch moves `main` on GitHub Container Registry, and the copy on
Docker Hub shows the revision of the last manual run. The image there has not
been pulled and installed on the installation of the owner
(`docs/RELEASE_CHECKLIST.md`).

**A second copy, in the night.** The job ran again on 2026-12-11, at 19:58
UTC (run 48863689701, on `e87467f`, started by hand), and succeeded. It
copied, by digest, the manifest list that the push run of `e87467f`
(48861660348) had published to GitHub Container Registry under `main`:

| | |
| --- | --- |
| Image | `docker.io/dashsaman/mytel-remote:main` |
| Digest of the manifest list | `sha256:f00cfaeb7a519ab6578c8e9318d3d512571043c2d1380b273f306f450f809e8e`, the same on both registries |
| What it holds | the same manifest the workflow builds, which named linux/amd64 and linux/arm64 at its read of the afternoon. **Not read again from the workstation:** an anonymous read of the tag failed at that hour, because the authentication service of the registry did not answer that network, so the architectures of this copy were not read |
| Tags there | `main` only, as before: no version tag, no `latest` |

Since then `main` on Docker Hub is the image the workflow built from `e87467f`,
the last merge of the night.

The job does not build. `scripts/ci/image-promote.sh` copies the manifest
list that is already on GitHub Container Registry, by digest, so both
registries serve the same bytes with the same SBOM and provenance
attestations, and it fails when a destination tag does not resolve to the
source digest. A manual run with the option set therefore never builds; a
manual run without it repeats the normal build and publication to GitHub
Container Registry.

Image tags:

- push to `main` → `main`
- `v1.2.3` → `1.2.3`, `1.2`, `latest`
- `v1.2.3-rc.1` → `1.2.3-rc.1` only

Other tags never publish: the workflow is not triggered for them, and the
`plan` job also checks the tag name.

## Running the same checks locally

All of these need a Docker engine (a Linux host or WSL); nothing is installed
on the host.

```bash
scripts/dev/test-php.sh mariadb      # the console test suite (existing)
scripts/dev/test-php.sh mysql
scripts/dev/lint.sh                  # Pint on the whole console tree
scripts/dev/lint.sh check app/MyTel  # Pint on some paths
scripts/dev/lint.sh fix app/MyTel    # rewrite these paths
scripts/dev/stanal.sh                # PHPStan (Larastan)
scripts/ci/shellcheck.sh             # ShellCheck on installer/, docker/, scripts/, tests/
scripts/ci/actionlint.sh             # actionlint and the pinning rule
scripts/ci/kit-bash32.sh             # the native client build kit under bash 3.2 (macOS's shell)
scripts/ci/composer-audit.sh         # composer audit --locked, with the documented exception
scripts/ci/advisories_check.sh <Cargo.lock> <accepted list>   # cargo audit on a lock file, with its accepted advisories
scripts/ci/gitleaks.sh               # secrets in the history (needs a Linux-side clone; see below)
scripts/ci/image-scan.sh             # build docker/Dockerfile and scan it
scripts/ci/license-inventory.sh      # the licence inventory: the committed files must match the tree
scripts/ci/client-licence-inventory.sh --check   # the native clients: their inventory must match the lock copies and the caches
```

The licence inventory fails on the tree of this package by design (see the table above).
It reads the lock files, the Dockerfiles and Compose files and the asset folders, needs no network
and writes nothing; `docs/LICENSING.md` has the policy and what to do after a dependency changes:

```bash
scripts/ci/license-inventory.sh --write                  # regenerate licenses/, then run without --write
scripts/ci/license-inventory.sh --write --fetch-crates   # after Cargo.lock changed: read crates.io for what moved
scripts/ci/license-inventory.sh --write --fetch-git      # after a git dependency moved
```

The inventory of the native clients (`scripts/ci/client-licence-inventory.sh`) is checked by the
`Licence inventory of the native clients` job of the `ci` workflow. That job passes: it fails only
when `licenses/native-client.json` or `licenses/NATIVE_CLIENT.md` is missing or differs from what
the committed lock copies and caches produce, or when an entry of a lock has no cached answer.
The findings of that inventory are the owner's decisions and do not fail any workflow
(`docs/LICENSING.md`, section 8). The run has no network: the RustDesk tree is not cloned, the two
lock files of the applied tree are kept under `licenses/native-client/locks/`. How they are taken
and how the caches are read after the tree moves: `docs/LICENSING.md`, section 5.

The console tree is copied into a Docker volume (`mytel-remote-tools-app-<hash>`)
so the working tree is not touched; `fix` writes the changed PHP files back.

`gitleaks` reads Git history, so it cannot run on a Windows worktree from WSL
(its `.git` link is a Windows path). Scan a clone inside WSL instead:

```bash
git clone --branch <branch> /mnt/c/<path>/MytelRemote-main ~/mytel-clone
GITLEAKS_REPO_DIR=~/mytel-clone scripts/ci/gitleaks.sh
```

`scripts/dev/test-php.sh` is committed without the executable bit
(mode 100644): call it with `bash scripts/dev/test-php.sh …`, or set the bit
with `git update-index --chmod=+x scripts/dev/test-php.sh`.

## Bumping a pinned action

1. Look up the commit of the new release and keep the tag in the comment:

   ```bash
   gh api repos/actions/checkout/git/ref/tags/v7.0.2
   gh api repos/actions/checkout/commits/<sha-from-the-step-above>
   ```

2. Replace the SHA and the comment, then run `scripts/ci/actionlint.sh`.
3. Dependabot does the same every week and opens a pull request.

`actionlint` cannot check input names for actions pinned by SHA. It is run a
second time on a copy with the version from the comment in place of the SHA,
which catches a mistyped input only for the action versions in its built-in
table; on 2026-12-10 that table covered none of the pinned versions. The
inputs used here were checked by hand against each action's `action.yml` at
the pinned commit.

## Bumping a tool image

Each `scripts/ci/*.sh` names one image with a digest. To move to a new release:

```bash
docker buildx imagetools inspect zricethezav/gitleaks:v8.31.0
```

Take the `digest` printed for the whole image (the manifest list), replace it
and the version comment in the script, then run that script once. Dependabot
does not update these.

| Tool | Version | Used by |
| --- | --- | --- |
| gitleaks | v8.30.1 | `scripts/ci/gitleaks.sh` |
| Trivy | 0.77.0 | `scripts/ci/image-scan.sh`, `scripts/ci/release-attest.sh` |
| ShellCheck | v0.12.0 | `scripts/ci/shellcheck.sh` |
| actionlint | 1.7.12 | `scripts/ci/actionlint.sh` |
| Python | 3.12.16 | `scripts/ci/license-inventory.sh`, `scripts/ci/client-licence-inventory.sh` |
| bash | 3.2.57 | `scripts/ci/kit-bash32.sh` |

## The installation without a container: the `bundle` and `release` jobs

Written on 2026-12-13. The jobs are part of the `image` workflow, because the
bundle is cut out of the image that the `merge` job of the same run tags.
Their first runs on GitHub are those of `95e2c3d` (49094484679) and `fc22f0a`
(49096492910): both bundles were built each time, every program of each bundle
was started in the empty root, and the checksum of each archive was checked.
The amd64 bundle is 66,547,892 bytes at `fc22f0a`, the arm64 bundle about
64 MB.

The first run of the `release` job was the run of the tag `v1.0.0`
(49108816708, on `ebcb19b`): the version gate passed, the checksum files were
written, and a draft release was made with ten files (the two bootstraps, the
two installers and their checksum files, the two bundles and their checksum
files). The image of that run is `ghcr.io/mytel-one/mytelremot:1.0.0`, digest
`sha256:56401421b48cf95f23111f1b431e8f5fa873533b22ac25c457cc7261b090725c`,
also tagged `1.0` and `latest`; the manual job copied it to Docker Hub
(49109113069). **That draft was not published:** the files of the tag failed on
a server without Docker (DEF-079). The second run was that of the tag
`v1.0.1` (49122313735, on `94625b6`; the image has the digest
`sha256:806a47f64ca083ba5729962932a9a5221cce2caf09948e20e671161835091f0c`, and
the manual job copied it to Docker Hub, 49122594530). **That draft was not
published either:** the label of version on the published image read
`v1.0.1`, and the installer of the tag refused the image (DEF-080). Since
then the `build` job writes that label the way the installers name a version
(the name of the tag without its "v"; the name of the branch on a branch),
and from a tag of a version the `release` job reads the label on the
published image of both architectures before it attaches anything. Neither
has run on a tag at the time of writing; the first tag after the change is
`v1.0.3`.
The bundle is 66,536,508 bytes (amd64) and 63,897,540 bytes (arm64) at that
commit.

- `bundle` runs once per processor architecture, each on a runner of that
  architecture (`linux/amd64` on `ubuntu-latest`, `linux/arm64` on
  `ubuntu-24.04-arm`). It reads the versions of the console and of the servers
  from the labels of the published image, and builds `native/Dockerfile.bundle`
  for that platform: `native/make-bundle.sh` copies the console, the servers,
  the entry point and the PHP, nginx, envsubst, BusyBox and Caddy of the image
  into one directory, tells every program where its loader and its libraries
  are (`patchelf`), and starts each of them in an empty root (`chroot`) before
  the archive is written. The build fails when one of them does not start, or
  when the PHP of the bundle does not load the same extensions as the PHP of
  the image. What leaves: `mytel-remote-native-<version>-<amd64|arm64>.tar.gz`
  (about 65 MB) and its `.sha256`. The build context is the repository, cut to
  `native/` by `Dockerfile.bundle.dockerignore`; the archive is an artifact of
  the run, kept 14 days.
- `release` runs from a version tag only, after both bundles. It first
  reads the label of version on the image the `merge` job published for the
  tag, on each architecture, and fails when one is not the version of the
  tag, or when fewer than two architectures were read: the installer refuses
  such an image, and the files it attaches are meant to install it. Then it
  checks that the files of the release name the version of the tag (the two
  bootstrap scripts, the two installers and `docker/Dockerfile`; a pre-release
  tag is not checked). Then it writes the
  checksums of the two installers (`install.sha256`, `install-native.sha256`)
  and attaches them, the two bootstrap scripts, the two installers and the four
  bundle files to the release of the tag. When the tag has no release, it
  makes a **draft** with a first text; the release notes are written into that
  draft by hand and the draft is published by hand (section 2 of
  `RELEASE_CHECKLIST.md`). When the release is published already, the job
  changes nothing: a checksum file that was published must keep its meaning.
- `SHA256SUMS` is not written here. The `release` workflow writes it over
  every asset of the published release (next section), the installers and the
  bundles included.

The same build runs locally, with the product image of the working tree:

```sh
docker build -f native/Dockerfile.bundle --build-arg IMAGE=<image> --build-arg VERSION=1.0.3 \
  --output type=local,dest=dist .
```

The bundle was installed and run from that build on 2026-12-13 on fresh
systems of Ubuntu 22.04, Ubuntu 24.04 and Debian 12 (x86-64, systemd), with
every check of `mytel-remote-native doctor` passing. Later the same day the
bundle that GitHub built for `fc22f0a` was installed on four real machines of
a test host — Ubuntu 22.04, Ubuntu 24.04, Debian 12 and Debian 13 — with a
private copy of the folder of a release in the place of the release, and each
was checked again after a reboot of the machine (`TEST_REPORT.md`, the update
of 2026-12-13). What was not tested is listed in `INSTALL_NATIVE.md`.

## Release evidence

`release` attaches three kinds of files to a published release:

- `build-info.json`: version, tag, source commit, image reference and digest,
  the locked PHP packages (runtime and development, names and versions) and
  npm packages, the SBOM file names, and the statement that nothing is signed.
- `sbom-image-amd64.cdx.json` and `sbom-image-arm64.cdx.json`: CycloneDX 1.7
  inventories of the image per platform, written by Trivy.
- `SHA256SUMS`: one line for every other asset of the release.

Then the workflow downloads every asset again from its public download URL,
checks the checksums, and fails when an asset is not listed.

The script behind it, `scripts/ci/release-attest.sh TAG`, waits until the
other workflow runs of the tagged commit are complete and fails when one of
them failed, so the image and the client packages are in place before the
checksums are written. The runs `release` made before for that commit are
not among them: a run by hand replaces them. The workflow and its scripts
are taken from the ref the run was started on — the tag when a release is
published, the default branch when the run is made by hand — and the sources
and the image stay those of the tag. After adding an asset, or after a run
that failed for a reason since corrected on the default branch, run `release`
again by hand on the default branch, with the tag as the input: it rewrites
the three files and verifies the release.

The first real run was the one of the release `v1.0.2` (2026-12-13, run
49133937909). It failed in its first job, which reads the release: that job
checks out nothing, and its command looked for the repository in a checkout
(DEF-081). Read after it: the same run would have stopped in the last job on
its own first run, which it counted among the failed runs of the commit
(DEF-082). Both are corrected; the run by hand that followed is recorded in
`TEST_REPORT.md`.

The container image carries an SBOM and a build provenance attestation in the
registry. Neither is signed, and neither is a release artifact.

## Suggested repository settings

These are settings for the owner; a workflow cannot set them.

- Branch protection on `main`: require the `ci` and `security` checks.
- Dependabot alerts and security updates (repository setting; this file only
  configures version updates).
- `GITHUB_TOKEN` default permissions: read-only (the workflows request more
  per job).

## Limits

- The workflows run on GitHub since 2026-12-10: `ci`, `security` and `image` on
  every push to `main`; `ops-e2e` on a push that changes `docker/` or
  `installer/`, weekly and by hand. `release` ran for the first
  time on 2026-12-13, for `v1.0.2`: its first run failed in its first job
  (DEF-081, DEF-082; the section on release evidence).
- No pull request from a fork can publish anything, and none is meant to.
- `composer audit` reports two advisories for `laravel/framework` that do not
  affect the locked release; `scripts/ci/composer-audit.sh` leaves them out
  while that is so (see the table of the validation above).
- The `image` workflow builds an image from every push to `main` and
  publishes it under the tag `main`; a version tag publishes the version tags
  (`v1.2.3` to `1.2.3`, `1.2`, `latest`); the copy to the commercial registry
  is by hand only. (Until 2026-12-11 this bullet said the image was published
  on a version tag or by hand only.)
- **The package on GitHub Container Registry is private.** The token in use
  has no permission for packages, so its visibility was not changed; the
  installer cannot pull that image with the token of the engineering machine.
  The copy on Docker Hub reads without a credential (see the section on the
  commercial registry).
- `CodeQL`-style code scanning is not configured; `security` covers secrets,
  dependencies and the image.
- The two `e2e` workflows run by hand only and need repository variables and
  secrets for a deployment. `e2e-wan` ran four times on 2026-12-11: it failed
  once on a script that was not executable (run 48818138381; fixed in
  `e9e5799`) and passed three times (48819987005, 48826854011 and 48863579644,
  the last on the installation on the image of `e87467f`). Its probe measured
  the six TCP ports from a network outside; udp 21116 is not probed on its
  own. `e2e-session` has not run on GitHub.
- The copy to the commercial registry ran against Docker Hub on 2026-12-11
  for the first time (run 48825489280). Before that it had been tested only
  against a throwaway registry inside WSL. It ran a second time at 19:58 UTC
  (run 48863689701), from `e87467f`: `main` on Docker Hub is the image of
  that revision since then. Not read: the architectures of that copy, because
  an anonymous read of the tag from the workstation failed at that hour (the
  authentication service of the registry did not answer that network).
- The `Licence inventory` job fails on every revision until the owner settles
  the one crate of the servers that states no licence, `hbb_common`
  (`docs/LICENSING.md`). The second, `default_net`, was removed on 2026-12-10
  from the servers and on 2026-12-11 from the native clients. (Until
  2026-12-11 this bullet named two crates.)
- The alerts of the dependency updater could not be read with the token of the
  engineering machine (403). On 2026-12-11 the owner gave a token with full
  access to the repository, and the alerts on the lock file of the native
  client were read that day: 22 open. Nine of its pull requests were evaluated and
  merged on 2026-12-11; none is open (`DEPENDENCY_GRAPH.md`, section 4.1).
  (Until that afternoon this bullet said the proposals were being evaluated
  and named four merges.) Advisories that stay open: on the lock file of the
  servers the advisory check of the repository, run by hand in the night,
  found 12; the lock update of `74e0ab1` closed 6, and 6 are accepted with
  their reason (`licenses/server-advisories-accepted.txt`; DEF-036); since
  `74e0ab1` the job `cargo-audit` reads that lock too. On the lock of the
  native client 13 were
  closed by patch 12 (`758c7e4`) and 22 are accepted with their reason
  (`SECURITY_AUDIT.md`, section 7); the security-update jobs of the dependency
  graph failed for the evidence copy of that lock, nine at `d214a04`, seven
  again at `758c7e4` and at `74e0ab1` (`DEPENDENCY_GRAPH.md`, section 4.2).
- The native client builds passed once each on `aba61ee` on 2026-12-11 (see
  the state per revision). Every artefact is unsigned, and no client was
  started on a device. (Until 2026-12-11 this bullet said there was no known
  result.) Since the owner's decision of that day macOS and iOS are left out;
  Windows, Linux and Android stay. On the lock file of patch 12 their builds
  were started by hand on `758c7e4`, and all three passed (ADR-010).
- No revision has a green `security` run: the `Licence inventory` job fails
  until the owner settles `hbb_common`, and at `d214a04` the image scan failed
  as well. A cancelled run of a series of quick pushes is not a check of that
  revision.
