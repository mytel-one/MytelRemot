# Continuous integration and supply chain

Status on 2026-12-11: the workflows run on GitHub on every push to the
default branch since 2026-12-10; the state per revision is in the next
section. (On 2026-12-10, before the first push, this read: implemented and
validated locally — actionlint, ShellCheck, YAML parse, and every command the
workflows run was run in containers — and none of the workflows had run on
GitHub.)

## State per revision (read on 2026-12-11)

"Not recorded" means the record of the day does not name that workflow for
that revision; it does not mean the workflow did not run.

| Revision | `ci` | `security` | `image` | `ops-e2e` |
| --- | --- | --- | --- | --- |
| `ecf3a44` | success | not recorded | success | not recorded |
| `076c162` | not recorded | not recorded | success | success |
| `4199e70` | success | **failure**: the `Licence inventory` job | success | not recorded |
| `f6588ae` | success | **failure**: the same job | success | not recorded |
| `aba61ee` | running when this was written | running | success | running |

- The `Licence inventory` job fails **by design**: `hbb_common`, a crate of
  the servers, states no licence, and the acknowledgement of the owner is
  pending (`LICENSING.md`, section 6). The result of the other jobs of
  `security` in those two runs (advisories, image scan) was not read.
- The five native client builds were started by hand on `aba61ee` (Universal
  edition): Windows, Linux, Android, macOS (`arm64_host=cross`) and iOS
  (`runner=cross`). **Started; result not known.** No result is claimed for
  them.
- The `release` workflow has never run: there is no release.
- gitleaks ran before every push of the day and found no leak (the ranges
  held 20 commits for `f6588ae` and 2 for `aba61ee`).

The counts of the tests these workflows run are in `TEST_REPORT.md`.

Thirteen workflow files are under `.github/workflows/`. Four are named `ci`,
`security`, `image` and `release`. The operations kit adds `ops-e2e`
(`ops-e2e.yml`). Two belong to the test package and run by hand only:
`e2e-wan.yml` and `e2e-session.yml`. The native client package adds the five
`clients-*` build workflows and `clients-bridge.yml`, which each of them calls
first. All are linted by the same script.

| Workflow | Runs on | Jobs |
| --- | --- | --- |
| `ci` (`ci.yml`) | push to `main` and `wp/**`, pull requests, by hand | console tests on MariaDB 10.6 and MySQL 8.4, then the translation check (`php artisan lang:check`, fails on drift; English and Persian are required), Pint on changed files, PHPStan (Larastan), web client type check and tests, `cargo test --locked` of the ID and relay servers (`scripts/ci/servers-test.sh`, with the patches of `docker/patches/hbb_common` applied), ShellCheck, actionlint, the native client build kit under bash 3.2 (the default shell of macOS), the licence inventory of the native clients (`scripts/ci/client-licence-inventory.sh --check`, offline) |
| `security` (`security.yml`) | the same pushes, version tags (`v<digit>…`), pull requests, weekly (Monday 06:17 UTC), by hand | gitleaks over the history of the ref, `composer audit --locked` (through `scripts/ci/composer-audit.sh`), `npm audit`, the licence inventory (`scripts/ci/license-inventory.sh`), Trivy scan of the image built from the commit, dependency review on pull requests; weekly also the published `latest` image |
| `image` (`image.yml`) | push to `main`, push of a version tag, by hand | build for linux/amd64 and linux/arm64, publish to GitHub Container Registry, SBOM and provenance attestations. By hand only: copy the published image to the commercial registry |
| `ops-e2e` (`ops-e2e.yml`) | push to `main` or `wp/**` that changes `docker/**`, `installer/**` or the two scripts the jobs run, weekly, by hand | `unit`: the unit tests of the installer and of the command-line tool on Debian 12 and Ubuntu 24.04; `image`: the product image, saved to a file; `smoke`: `scripts/dev/compose-smoke.sh` against it; `e2e`: `scripts/dev/test-installer.sh`, the documented installation path end to end |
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
  more: `build` and `merge` in `image` (`packages: write`), `attest` in `release`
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
- **Concurrency.** `ci` and `security` cancel the older run of the same ref.
  `image` and `release` never cancel: a publication or an attestation runs to
  the end, and a second run of the same ref waits.
- **Timeouts** on every job, from 5 to 150 minutes.
- **Nothing deploys.** No workflow reaches a server. `image` publishes a
  container image, `release` attaches files to the GitHub release.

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
| Licence inventory of the native clients | passes since 2026-12-11, when the job was added: the two committed lists equal what the lock copies and the caches produce. They hold 1025 Rust crates and 213 Flutter and Dart packages; 21 crates and every Dart package are findings for the owner, which this job does not fail on (`docs/LICENSING.md`, section 8). Measured locally in the pinned image, on a Linux copy and through WSL on the Windows worktree; the job itself has not run on GitHub yet |
| `image` workflow | **did not finish on 2026-12-10**: four runs (`d8e36b9` to `0f3baaf`) were stopped at the 60 minutes a job may take. One job built both architectures on an x86 runner, and the arm64 half emulated a processor through the Rust servers. Since the commit that carries this line each architecture builds on a runner of its own (`ubuntu-24.04-arm` for arm64, 90 minutes at most), pushes by digest, and a third job puts the tags on one image and confirms the attestations (`6f0cb79`). Measured since: the workflow was green on 2026-12-11 at `ecf3a44`, `076c162`, `4199e70`, `f6588ae` and `aba61ee`. The package it publishes to is private |
| `ops-e2e` workflow | ran on GitHub for `58151bc` (2026-12-10): all four jobs passed, among the end-to-end checks the two that follow the stylesheets and scripts the sign-in page links (they failed by hand against an image that lacked them, 12 linked and 3 not served). It ran again for `076c162` (2026-12-11) and succeeded; the smoke test counted 112 checks there |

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
composite actions at `4199e70` and at `aba61ee`.

## Commercial registry (Docker Hub): by hand only

No publisher credential for the commercial registry is available, so nothing
is published there automatically. The `commercial-registry` job of `image`
exists, is documented here, and is started by hand: run the `image` workflow
on the published tag (or on `main`) with **commercial registry** set to true.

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
checksums are written. After adding an asset, run `release` again by hand for
the tag: it rewrites the three files and verifies the release.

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
  `installer/`, weekly and by hand. `release` has not run yet: there is no
  release.
- No pull request from a fork can publish anything, and none is meant to.
- `composer audit` reports two advisories for `laravel/framework` that do not
  affect the locked release; `scripts/ci/composer-audit.sh` leaves them out
  while that is so (see the table of the validation above).
- The `image` workflow builds an image from every push to `main` and
  publishes it under the tag `main`; a version tag publishes the version tags
  (`v1.2.3` to `1.2.3`, `1.2`, `latest`); the copy to the commercial registry
  is by hand only. (Until 2026-12-11 this bullet said the image was published
  on a version tag or by hand only.)
- **The package on GitHub Container Registry is private.** An image customers
  can pull exists only once the owner makes it visible; the installer cannot
  pull the published image with the token of the engineering machine.
- `CodeQL`-style code scanning is not configured; `security` covers secrets,
  dependencies and the image.
- The two `e2e` workflows run by hand only and need repository variables and
  secrets for a deployment; neither has run on GitHub yet. The one for a real
  device from an external network (`e2e-wan`) needs a secret that the token of
  the engineering machine cannot write; the device ports are not verified from
  outside.
- The copy to the commercial registry was tested only against a throwaway
  registry inside WSL, never against Docker Hub: no credential exists.
- The `Licence inventory` job fails on every revision until the owner settles
  the one crate of the servers that states no licence, `hbb_common`
  (`docs/LICENSING.md`). The second, `default_net`, was removed on 2026-12-10
  from the servers and on 2026-12-11 from the native clients. (Until
  2026-12-11 this bullet named two crates.)
- The alerts of the dependency updater cannot be read with the token of the
  engineering machine (403). Its update proposals were being evaluated on
  2026-12-11; four were merged on the default branch later that day, after
  `aba61ee` (`5b86659`, `7966713`, `ab0cf3a`, `8c95571`), so the state per
  revision above does not cover the default branch after them.
- The native client builds have no known result: five were started by hand on
  `aba61ee` on 2026-12-11 (see the state per revision).
