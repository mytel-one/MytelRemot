# Continuous integration and supply chain

Status on 2026-12-10: implemented and validated locally (actionlint, ShellCheck,
YAML parse, and every command the workflows run was run in containers). **None
of the workflows has run on GitHub yet**: nothing was pushed and no workflow
was triggered. The first push shows whether the workflow definitions are
accepted as written.

Four workflows under `.github/workflows/`, named `ci`, `security`, `image`
and `release`. Two more belong to the test package and run by hand only:
`e2e-wan.yml` and `e2e-session.yml`. All six are linted by the same script.

| Workflow | Runs on | Jobs |
| --- | --- | --- |
| `ci` (`ci.yml`) | push to `main` and `wp/**`, pull requests, by hand | console tests on MariaDB 10.6 and MySQL 8.4, then the translation check (`php artisan lang:check`, fails on drift; English and Persian are required), Pint on changed files, PHPStan (Larastan), web client type check and tests, ShellCheck, actionlint |
| `security` (`security.yml`) | the same pushes, version tags (`v<digit>…`), pull requests, weekly (Monday 06:17 UTC), by hand | gitleaks over the history of the ref, `composer audit --locked`, `npm audit`, Trivy scan of the image built from the commit, dependency review on pull requests; weekly also the published `latest` image |
| `image` (`image.yml`) | push to `main`, push of a version tag, by hand | build for linux/amd64 and linux/arm64, publish to GitHub Container Registry, SBOM and provenance attestations. By hand only: copy the published image to the commercial registry |
| `release` (`release.yml`) | published release (stable or pre-release), by hand for a tag | the console and web client tests on the tagged commit, then `SHA256SUMS`, SBOMs and `build-info.json` attached to the release, then a verification download |

Requirements covered (see `docs/acceptance/requirements-c.txt`): CI-001, CI-002
(unit and integration part; browser tests run against a deployment, see
`docs/TEST_MATRIX.md`), CI-003, CI-004 (container part; native builds are the
`clients-*` workflows), CI-005, CI-006, CI-007, CI-008, LOC-010, SCL-001,
SCL-002, SCL-003 and the provenance half of SCL-004. No artifact is signed.

## Rules every workflow follows

- **Permissions.** Workflow level is `contents: read`. Only these jobs have
  more: `publish` in `image` (`packages: write`), `attest` in `release`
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
| **`composer audit --locked`** | **1 advisory: `spomky-labs/otphp`** (runtime dependency, reported 2026-12-05, fixed in 11.4.5 / 11.5.2). The `security` workflow will be red until `composer update spomky-labs/otphp` is run and committed. This package did not change that entry of the lock file. |
| Pint, whole tree | 31 files differ (18 under `tests`, 11 under `app`, `routes/api.php`, `config/livewire.php`); CI checks changed files only |
| PHPStan (Larastan), level 1 | no errors with six explained entries in `phpstan.neon` |
| gitleaks | 0 findings on this branch with `.github/gitleaks.toml`; 17 false positives without it. A second exception covers one made-up password in the breach-check test that branch `wp/security-hardening` adds, in that file only |
| ShellCheck | clean: the scripts of this package, `scripts/dev/test-php.sh`, and the four `tests/e2e` scripts of `main` |
| actionlint | clean on the four workflows of this package and, since 2026-12-10, on the two `e2e` workflows of the test package (six files, exit 0) |
| Trivy image scan | not run: `docker/Dockerfile` does not exist yet; the job ends with a notice until it does |
| `image` workflow | ends with a notice until `docker/Dockerfile` exists |

## Workflows of other packages

`scripts/ci/actionlint.sh` checks every workflow file, including those that
belong to another package. A file that does not pass yet is listed in
`other_package` in that script, is skipped with a warning on every run, and
is removed from the list as soon as it is fixed. The list is empty since
2026-12-10: `e2e-wan.yml` and `e2e-session.yml` pin their actions to commit
SHA values with version comments (`checkout` v7.0.1 and `upload-artifact`
v4.6.2, both verified through the GitHub API), and `e2e-wan.yml` uses a fixed
job timeout with a checked input instead of an addition inside an expression.
The `clients-*` workflows of the native client package are checked the same
way when they arrive.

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
scripts/ci/gitleaks.sh               # secrets in the history (needs a Linux-side clone; see below)
scripts/ci/image-scan.sh             # build docker/Dockerfile and scan it
```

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

- The workflows were not executed on GitHub. The commands they run were
  executed locally (containers in WSL), and `release-attest.sh` was run end
  to end with stand-ins for `gh`, `docker`, `curl` and `git`.
- No pull request from a fork can publish anything, and none is meant to.
- `composer audit` is red until `spomky-labs/otphp` is updated.
- The image scan and the `image` workflow do nothing until `docker/Dockerfile`
  exists.
- `CodeQL`-style code scanning is not configured; `security` covers secrets,
  dependencies and the image.
- The two `e2e` workflows run by hand only and need repository variables and
  secrets for a deployment; neither has run on GitHub yet.
- The copy to the commercial registry was tested only against a throwaway
  registry inside WSL, never against Docker Hub: no credential exists.
