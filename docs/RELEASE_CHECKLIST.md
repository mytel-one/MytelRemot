# Release checklist (draft)

**Nothing is released.** There is no tag, no GitHub release, no signed package
and no client release. The version is `1.0.0` in preparation only. Since
2026-12-11 the official service runs a pre-release build on the owner's own
installation.

To be confirmed by the owner. It describes how the workflows in
`docs/CONTINUOUS_INTEGRATION.md` are meant to be used for `v1.0.0` Stable and
the releases after it. No release has been made yet. The `image` workflow has
built and published images of the default branch on GitHub since 2026-12-10;
the tag, the `release` workflow and the verification of section 3 have not been
exercised. (Until 2026-12-11 this said none of it had been exercised on
GitHub.)

Four facts to keep in mind:

- Nothing is signed: no client package, no release artefact. The image carries
  an SBOM and a build provenance attestation, and neither is signed. Say so in
  release notes (SCL-004, DLC-003).
- No workflow deploys anything. Publishing a release does not change any
  server.
- Nothing goes to the commercial registry (Docker Hub) automatically: no
  publisher credential is available (DEF-001). The copy there is a manual job
  of the `image` workflow that needs the repository entries `DOCKERHUB_USERNAME`
  and `DOCKERHUB_TOKEN`, and it fails with a clear message when they are
  missing. Without it the image is on GitHub Container Registry only.
- The package on GitHub Container Registry is private. An image that customers
  can pull exists only once the owner makes it visible.

## 0. State of the gates on 2026-12-11

Read in the evening of 2026-12-11 for the default branch at `2b6d108`, from
the runs of that revision and the records of the day (`TEST_REPORT.md`,
`CONTINUOUS_INTEGRATION.md`, `DEPENDENCY_GRAPH.md`, `LICENSING.md`). None of
the boxes of sections 1 to 3 is ticked: the table says why. No second party
reviewed any of it.

| Gate | State | What is missing |
|---|---|---|
| Continuous integration (`ci`) | green on GitHub at `aba61ee`, `d214a04` and `2b6d108` (runs 48805619258, 48812761362: ten jobs, among them the licence inventory of the native clients) | a green run of the revision to be released |
| `security` workflow | **red at every revision.** The `Licence inventory` job fails by design. At `d214a04` the image scan failed as well; at `2b6d108` the licence job is the only one | the owner's acknowledgement of `hbb_common`, or its replacement |
| Dependency advisories | **Console and browser client:** `composer audit` and `npm audit` passed at `4d9b016`, `d214a04` and `2b6d108`. **Servers:** four alerts are open on `Cargo.lock`; none can be closed by a lock update; they are not fixed. **Native client:** its lock file holds crates with known advisories; a lock update is in progress and has no result | the four alerts of the servers settled or accepted, each with its reason; the advisories of the client closed |
| Image scan (Trivy) | **failed at `d214a04`:** six findings of high severity, all in `app/licenses/native-client/locks/Cargo.lock`, the evidence copy of the native client's lock file that went into the image with the folder `licenses/`. Excluded from the build context since `825bda8`. **Passed at `2b6d108`** (run 48812761103): no HIGH or CRITICAL with a fix. The job does not look at the medium and low severities, nor at those without a fix | a pass at the revision to be released; it has one at `2b6d108` |
| Image build and publication | `image` green at every push to the default branch of 2026-12-11 that was read, up to `2b6d108`; the package is private | an image the public can pull; Docker Hub (DEF-001) |
| Installer and operations (`ops-e2e`) | success at `076c162`, `5b86659`, `16850f6` and `2b6d108` (at `2b6d108`: unit tests 408, 76 and 289 checks per system, smoke test 112, end to end 249, none failed). The installer ran for real once, on the private installation; the upgrade of that installation to an image of the last commit is pending | a run at the revision to be released; it has one at `2b6d108` |
| Licence and AGPL obligations | **not met** (LIC-001): the inventory has one finding, `hbb_common`, which is unverified. The copyright lines of the crates of the servers and the source offer for console users without settings access are open. The dependency lists of the native clients exist since `cc4856d` and hold the decisions of the owner: 21 crates and every Dart package (`LICENSING.md`, section 8.5). The statement of modifications of the console is in the tree since `aba61ee`, and the notices are in the image since `a47a8ee` | the points of `LICENSING.md`, sections 6 and 8.5 |
| Signing | **nothing is signed.** Android is signed with the throwaway debug key of the build runner | certificates, and the decision whether `v1.0.0` ships without them |
| Native clients | five builds passed, once each, on `aba61ee`, unsigned; **no client was started on a device**; the compatibility checklist was not run; the builds have to run again after the lock update of the client | NTV-009 to NTV-017, CMP-001 to CMP-012 |
| Website | the package is on the default branch (`f6588ae`; 1481 checks, none failed) and **not installed on the live website**; its pages state facts with a date | installation, a second reading of its facts on the day |
| Review | **no independent review.** The owner ended it on 2026-11-13; the review cycles 1 to 6 are open. What exists: the self-checks of the engineering team and the first records of 2026-12-11 (test report, security audit, performance report, design review) | GOV-002 |
| Acceptance scenarios | none is recorded as passed (ACC-A to ACC-I); 52 of 353 requirements have recorded evidence (`docs/acceptance/status.txt`, second pass of 2026-12-11) | all of them |
| Performance | one installation at rest was measured; no load, no soak, no network impairment (T-025) | PRF-001 to PRF-008 |
| Public exposure | the private installation is live on the public name of the product; the device ports are not verified from outside; `e2e-wan` has never run | INF-015 to INF-017, PUB-010 to PUB-013, PUB-026 |
| Patch inventory, branch protection | not examined for this record | — |

## 1. Before tagging

- [ ] The commit to be released is on `main`, and its `ci` run is green:
      console tests on MariaDB 10.6 and MySQL 8.4, translation check, Pint on
      changed files, PHPStan, web client type check and tests, ShellCheck,
      actionlint.
- [ ] Its `security` run is green: gitleaks, `composer audit --locked`,
      `npm audit`, Trivy image scan. The image scan must have run, not ended
      with "docker/Dockerfile does not exist". (`composer audit` was red on
      2026-12-10; `89166c3` of 2026-12-11 updated the Markdown library past its
      three advisories. On 2026-12-11 the two audit jobs passed at `d214a04`
      and `2b6d108`; the image scan passed at `2b6d108` and failed at
      `d214a04`. The `Licence inventory` job is red on every revision until the
      owner settles `hbb_common`.)
- [ ] The image was built and the Trivy scan of that build found no fixable
      HIGH or CRITICAL vulnerability. (It did at `2b6d108`, run 48812761103.)
- [ ] `docs/TEST_MATRIX.md` is current and the counts come from real runs.
      (On 2026-12-11 `TEST_REPORT.md` holds the counts with their revisions.
      The console suite has two counts that differ — 2073 in the workflow on
      GitHub, 1964 with 6 skipped in the local runner — and the difference is
      not explained.)
- [ ] Every difference from upstream CortenDesk is in the patch inventory
      (ADR-002), including the added development tools (PHPStan, Larastan),
      `phpstan.neon`, `pint.json`.
- [ ] The deployment was tested by hand against a build of this commit: the
      browser and native client paths of the compatibility matrix, installer,
      upgrade, backup and restore. CI does not run these. (On 2026-12-11 the
      installer ran for real once, on the private installation, and one real
      session from the browser client to a device was made against it, from the
      network of the installation; the native client paths, a session from an
      external network, an upgrade between two versions and a restore onto
      another machine did not.)
- [ ] Release notes are written: version, source commit, what changed, known
      limits, that nothing is signed, and the checksum file to verify against.
- [ ] On the repository: branch protection on `main` requires `ci` and
      `security`. (While the `Licence inventory` job fails on every revision,
      a rule that requires `security` would reject every merge: settle the
      crate first.)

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
      `:1` and `:latest` exist and have the digest recorded in step 2.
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
- The licence of `hbb_common`: confirm it, acknowledge it in
  `licenses/acknowledgements.json`, or replace the crate (`LICENSING.md`).
  Until then the `security` workflow stays red.
- The findings of the native clients' lists: the 21 crates and the Dart
  packages (`LICENSING.md`, section 8.5).
- The four alerts that are open on the lock file of the servers and cannot be
  closed by a lock update (`DEPENDENCY_GRAPH.md`, section 4.2): accept each
  with its reason when the check that reads the lock exists, or replace the
  crates.
- Whether the package of the image on GitHub Container Registry becomes
  public.
- Whether `v1.0.0` may ship with unsigned client packages, and whether code
  signing certificates are bought.
- Whether the official service is opened to customers. The private
  installation is live on its public name; the pages of the website package
  say the service is not open, and the setting that changes it is off by
  default.
- To rotate the GitHub token of the engineering machine after the project.
