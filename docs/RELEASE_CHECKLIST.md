# Release checklist (draft)

To be confirmed by the owner. It describes how the workflows in
`docs/CONTINUOUS_INTEGRATION.md` are meant to be used for `v1.0.0` Stable and
the releases after it. No release has been made yet, and none of this has been
exercised on GitHub.

Three facts to keep in mind:

- Nothing is signed. No release artifact, no image attestation. Say so in
  release notes (SCL-004, DLC-003).
- No workflow deploys anything. Publishing a release does not change any
  server.
- Nothing goes to the commercial registry (Docker Hub) automatically: no
  publisher credential is available (DEF-001). The copy there is a manual job
  of the `image` workflow that needs the repository entries `DOCKERHUB_USERNAME`
  and `DOCKERHUB_TOKEN`, and it fails with a clear message when they are
  missing. Without it the image is on GitHub Container Registry only.

## 1. Before tagging

- [ ] The commit to be released is on `main`, and its `ci` run is green:
      console tests on MariaDB 10.6 and MySQL 8.4, translation check, Pint on
      changed files, PHPStan, web client type check and tests, ShellCheck,
      actionlint.
- [ ] Its `security` run is green: gitleaks, `composer audit --locked`,
      `npm audit`, Trivy image scan. The image scan must have run, not ended
      with "docker/Dockerfile does not exist". (`composer audit` is red on
      2026-12-10: `spomky-labs/otphp` needs an update.)
- [ ] The image was built and the Trivy scan of that build found no fixable
      HIGH or CRITICAL vulnerability.
- [ ] `docs/TEST_MATRIX.md` is current and the counts in
      `docs/PROJECT_STATUS.md` come from real runs.
- [ ] Every difference from upstream CortenDesk is in the patch inventory
      (ADR-002), including the added development tools (PHPStan, Larastan),
      `phpstan.neon`, `pint.json`.
- [ ] The deployment was tested by hand against a build of this commit: the
      browser and native client paths of the compatibility matrix, installer,
      upgrade, backup and restore. CI does not run these.
- [ ] Release notes are written: version, source commit, what changed, known
      limits, that nothing is signed, and the checksum file to verify against.
- [ ] On the repository: branch protection on `main` requires `ci` and
      `security`.

## 2. Publishing

- [ ] Create an annotated tag on the reviewed commit and push only the tag:

      ```bash
      git tag -a v1.0.0 -m "MyTel Remote 1.0.0" <commit>
      git push origin v1.0.0
      ```

      The tag starts with `v` and a digit, so `image` (build and publish) and
      `security` start for it. A pre-release tag contains a dash, for example
      `v1.1.0-rc.1`.
- [ ] Wait until the `image` run of the tag is green. Its summary shows the
      published reference and digest: `ghcr.io/mytel-one/mytelremot@sha256:…`.
      Record that digest.
- [ ] If the image must also be on the commercial registry (Docker Hub): run
      the `image` workflow by hand on the tag with the commercial registry
      option. It copies the published image by digest, so the digest is the
      same there, and it fails with a message when `DOCKERHUB_USERNAME` or
      `DOCKERHUB_TOKEN` is not set on the repository.
- [ ] Publish the GitHub release (not as a draft). Select "Set as a pre-release"
      for a tag with a dash. Publishing starts the `release` workflow, and the
      `clients-*` workflows if they are set to run on a release.
- [ ] Watch every run of the tagged commit. `release` waits for the other runs
      and fails when one of them failed, when a test fails, or when an asset
      cannot be verified.

If the client packages were uploaded after `release` finished, or a run
failed and was fixed: run `release` again by hand (Run workflow → tag
`v1.0.0`). It rewrites `build-info.json`, the SBOMs and `SHA256SUMS` for the
release as it is now, then verifies again.

## 3. After publishing

- [ ] The release has these assets, besides the client packages:
      `SHA256SUMS`, `build-info.json`, `sbom-image-amd64.cdx.json`,
      `sbom-image-arm64.cdx.json`.
- [ ] `build-info.json` names the right version, tag and source commit, and the
      image digest recorded in step 2.
- [ ] Every other asset of the release is a line of `SHA256SUMS`.
- [ ] Verify by hand from a clean machine, without `gh`:

      ```bash
      curl -sSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.0/SHA256SUMS
      sha256sum --check --strict SHA256SUMS   # after downloading the assets next to it
      ```

- [ ] Pull the published image on one amd64 and one arm64 host and check the
      health endpoint (DOCK-005, DOCK-012).
- [ ] Update `docs/PROJECT_STATUS.md` (`CURRENT_RELEASE`, publication status)
      and the acceptance matrix with real evidence.
- [ ] Commercial registry: only if the manual job was run, `docker.io/<DOCKERHUB_USERNAME>/mytel-remote:1.0.0`,
      `:1.0` and `:latest` exist and have the digest recorded in step 2.
      Otherwise the image is on GitHub Container Registry only, and the
      documentation must say so.

## 4. A release that turns out to be wrong

- Do not delete or replace the tag, the release or its assets: checksums
  already published for it would stop meaning anything.
- Publish a corrected release with a new version, and mark the old release as
  a pre-release with a note that says why.
- Whether the `latest` image tag may be moved back is a decision for the
  owner; the workflows never move it backwards.

## What the owner still has to decide

- The private reporting channel and the supported versions policy
  (`SECURITY.md`).
- Whether pre-releases are published for customers or only for testers.
- The policy for withdrawing a release (section 4).
- Whether publication to the commercial registry is required for `v1.0.0`
  (DOCK-011 is blocked on the credential, DEF-001).
