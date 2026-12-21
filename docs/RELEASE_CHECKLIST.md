# Release checklist (draft)

**One release is published: `1.0.4`.** It was marked as a pre-release for some
hours, until the owner made it a full release on 2026-12-13. The tags `v1.0.0` and
`v1.0.1` before it have no published release (below). There is no signed
package and no client release. Since 2026-12-13 at 17:08 UTC the official
service runs the published image of `1.0.4` on the owner's own installation.

To be confirmed by the owner. It describes how the workflows in
`docs/CONTINUOUS_INTEGRATION.md` are meant to be used for the releases after
`v1.0.4`, a stable one first. The `image` workflow has built and published
images of the default branch on GitHub since 2026-12-10, and on 2026-12-13
its whole path for a tag ran three times (below). The `release` workflow
failed on the event of the first publication and passed by hand after its
correction; the checks of section 3 were made for `v1.0.4`, as the note under
that heading says. (Until 2026-12-11 this said none of it had been exercised
on GitHub.)

**What the first tag showed, on 2026-12-13.** The tag `v1.0.0` was pushed on
`ebcb19b`: the `image` run (49108816708) built the image of both
architectures and the two bundles, passed the version gate and made the draft
release with its ten files, and the manual job put the image on Docker Hub
(49109113069). Before the draft was published, the two one-line installers of
that tag were run on fresh machines of a test host, with the files of the
release (section 3 of this checklist, read before publication and not after).
The way without a container passed on Ubuntu 24.04 and on Debian 12. The
Docker way failed on Ubuntu 22.04 and on Debian 13, two servers without
Docker: the installer could not add the repository of Docker (DEF-079), and
the two bootstraps read the address of a private copy of a release
differently (DEF-078). The draft was not published; both are corrected in
`1.0.1`.

**What the second tag showed, the same day.** The tag `v1.0.1` was pushed on
`94625b6`: the `image` run (49122313735) and the copy to Docker Hub
(49122594530) were green. On the same two machines, started again from their
images, the installer now installed Docker, and then refused the image the
workflow had published: its label of version reads `v1.0.1`, and the
installer compares it with `1.0.1` (DEF-080). That draft was not published
either. `1.0.4` corrects the label, the reading of it by the installer, and
the `release` job, which now reads the label on the published image before it
attaches anything. Section 2 starts again from the tag of that version. From
now on section 3 is read before the release is published, and its first run
is made with the image the workflow published, never with one built on the
side.

**What the third tag showed, the same night.** The tag `v1.0.4` was pushed on
`cdc1ada`: the `image` run (49130153869) and the copy to Docker Hub
(49132216657) were green, and the `release` job read the version on the
published image before it attached anything. Section 3 was read before
publication: both installers, with the files and the image of the tag,
installed on four fresh machines, the two servers without Docker included.
The release was published at 16:25 UTC, marked as a pre-release until the
owner made it a full release the same night. On that event the
`release` workflow failed in its first job (DEF-081), and a run by hand would
have failed on the run before it (DEF-082); both were corrected on the default
branch, and the run by hand (49135362554) attached the three kinds of evidence
and verified them. The two commands of the README were then run from the
public release, with no variable set, on four fresh machines, and installed on
each.

Four facts to keep in mind:

- No client package, no image and no installer package is signed. The four evidence
  files of a release (`SHA256SUMS`, `build-info.json` and the two SBOMs) carry a
  detached OpenPGP signature made with the key of the project
  (`RELEASE_SIGNING.md`). The image carries an SBOM and a build provenance
  attestation, and neither is signed. Say so in release notes (SCL-004, DLC-003).
- No workflow deploys anything. Publishing a release does not change any
  server.
- Nothing goes to the commercial registry (Docker Hub) automatically. The copy
  there is a manual job of the `image` workflow that needs the repository
  entries `DOCKERHUB_USERNAME` and `DOCKERHUB_TOKEN`, and fails with a clear
  message when they are missing. The owner gave the credential on 2026-12-11
  (DEF-001 closed) and the job ran once that day: `dashsaman/mytel-remote:main`,
  the image of `52b8b91`, a pre-release build. No version tag and no `latest`
  are there, because nothing is released. The job ran a second time at 19:58
  UTC: since then the tag `main` holds the image the `image` workflow built
  from `e87467f`, a pre-release build too (run 48863689701;
  `CONTINUOUS_INTEGRATION.md`, the section on the registries).
- The package on GitHub Container Registry is private. An image that customers
  can pull from there exists only once the owner makes it visible. The copy on
  Docker Hub reads without a credential.

## 0. State of the gates on 2026-12-11

Read in the evening of 2026-12-11 for the default branch at `2b6d108`, and
again late in the evening for `52b8b91`, and in the night for `e87467f`, from
the runs of those revisions, read on GitHub at 18:53 UTC, at 19:40 UTC, at
19:56 UTC and at 20:27 UTC for the last, when its runs had ended, and the
records of the day (`TEST_REPORT.md`,
`CONTINUOUS_INTEGRATION.md`, `DEPENDENCY_GRAPH.md`, `LICENSING.md`). None of
the boxes of sections 1 to 3 is ticked: the table says why. No second party
reviewed any of it.

| Gate | State | What is missing |
|---|---|---|
| Continuous integration (`ci`) | green on GitHub at `aba61ee`, `d214a04`, `2b6d108`, `52b8b91`, `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`, `74e0ab1` and `e87467f` (runs 48805619258, 48812761362, 48824723970, 48850302220: ten jobs, among them the licence inventory of the native clients; 48857781996 at `74e0ab1` and 48861660310 at `e87467f`, their jobs not counted) | a green run of the revision to be released |
| `security` workflow | **red at every revision.** The `Licence inventory` job fails by design. At `d214a04` the image scan failed as well; at `2b6d108` and at every later revision whose finished run was read (`52b8b91`, `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`, `74e0ab1`, `e87467f`) the licence job is the only one that fails; at `e87467f` (48861660342) `Rust advisories` passed with both lock files. Its job `cargo-audit` is green since `758c7e4`; since `74e0ab1` it reads the lock file of the servers too | the owner's acknowledgement of `hbb_common`, or its replacement |
| Dependency advisories | **Console and browser client:** `composer audit` and `npm audit` passed at `4d9b016`, `d214a04`, `2b6d108`, `52b8b91`, `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`, `74e0ab1` and `e87467f`. **Servers:** the advisory check of the repository, run by hand on `Cargo.lock` in the night of 2026-12-11, found 12 vulnerabilities; the lock update of `74e0ab1` closed 6 (`serde_json`, `zstd`, `zstd-safe`); 6 stay open, accepted with their reason in `licenses/server-advisories-accepted.txt` (`rsa`, `crypto-bigint` and `curve25519-dalek`, in the lock and not built into the server; `users`, with no fixed version; `libsqlite3-sys` and `url`, two follow-ups), and since `74e0ab1` the job `cargo-audit` reads that lock against the list (DEF-036). The installation runs the image of `e87467f` since CHG-018; its server binaries name `serde_json-1.0.157` (read there after the fifth and the sixth upgrade). **Native client:** patch 12 (`758c7e4`) closed 13 advisories and 14 unsound findings of its lock file; 22 advisories stay open, accepted with their reason, and the job `cargo-audit` fails on one outside that list (DEF-025) | the two follow-ups of the servers closed (`libsqlite3-sys` needs a major upgrade of the database driver); the 22 advisories of the client closed (14 need a newer toolchain, 8 a change of the sources) |
| Image scan (Trivy) | **failed at `d214a04`:** six findings of high severity, all in `app/licenses/native-client/locks/Cargo.lock`, the evidence copy of the native client's lock file that went into the image with the folder `licenses/`. Excluded from the build context since `825bda8`. **Passed at `2b6d108`, `52b8b91`, `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`, `74e0ab1` and `e87467f`** (runs 48812761103, 48824724127, 48832743908, 48843237071, 48846547769, 48850302278, 48857781931 and 48861660342): no HIGH or CRITICAL with a fix. The job does not look at the medium and low severities, nor at those without a fix | a pass at the revision to be released; it has one at `e87467f` |
| Image build and publication | `image` green at every push to the default branch of 2026-12-11 that was read, up to `e87467f`; the package on GitHub Container Registry is private; the copy on Docker Hub exists, under the tag `main` only, and is since 19:58 UTC the image the workflow built from `e87467f` (copied by the manual job, run 48863689701; before it the copy was the image of `52b8b91`, run 48825489280). The architectures of the copy were not read again: the authentication service of the registry did not answer the network of the workstation at that hour | a version tag on a registry the public can read; documentation that names the image; an installation made from it (DOCK-010, DOCK-011) |
| Installer and operations (`ops-e2e`) | success at `076c162`, `5b86659`, `16850f6`, `2b6d108`, `215b06a`, `f1eb810` and `e87467f` (at `2b6d108`: unit tests 408, 76 and 289 checks per system, smoke test 112, end to end 249, none failed; at `215b06a`, run 48846547846, at `f1eb810`, run 48850302593, and at `e87467f`, run 48861660390: the four jobs, the counts not read). It did not run at `74e0ab1`: that push changed none of the paths it listens to. The installer ran for real on the private installation: installed, switched to built-in TLS, upgraded six times, rolled back once, doctor, a manual backup and the daily schedule (CHG-005, CHG-011 to CHG-018). The passes at `215b06a` and at `f1eb810` carried the two forms of the fix of DEF-027, and neither made the proxy again in the upgrade that carried it; the fifth upgrade then showed that the second form made the proxy again at every update, which is corrected in `e87467f`: no test of the repository reaches those cases. The sixth upgrade ran with the old tool once more (CHG-018); the corrected comparison was measured by hand on the installation, in three cases | a run at the revision to be released; a test that changes the Caddyfile between two images and calls `update` (DEF-027) |
| Licence and AGPL obligations | **not met** (LIC-001): the inventory has one finding, `hbb_common`, which is unverified. The copyright lines of the crates of the servers and the source offer for console users without settings access are open. The dependency lists of the native clients exist since `cc4856d` and hold the decisions of the owner: 21 crates and every Dart package (`LICENSING.md`, section 8.5). The statement of modifications of the console is in the tree since `aba61ee`, and the notices are in the image since `a47a8ee`; the statement and the folder of the licence texts were read in the running container of the installation after its upgrade (CHG-011), without the native client's lock evidence | the points of `LICENSING.md`, sections 6 and 8.5 |
| Signing | the four evidence files of the release are signed with the OpenPGP key of the project (`RELEASE_SIGNING.md`). **No client package, no image and no installer package is signed.** Android is signed with the throwaway debug key of the build runner | certificates, and the decision whether `v1.0.4` ships without them |
| Native clients | five builds passed, once each, on `aba61ee`, unsigned; **no client was started on a device**; the compatibility checklist was not run. By the owner's decision of 2026-12-11 macOS and iOS are left out (ADR-010); Windows, Linux and Android stay, and their builds were started again on the lock file of patch 12 (`758c7e4`): all three passed, unsigned | NTV-009 to NTV-017, CMP-001 to CMP-012, for the three platforms that stay |
| Website | the package is on the default branch (`f6588ae`; 1481 checks, none failed) and **not installed on the live website**; its pages state facts with a date | installation, a second reading of its facts on the day |
| Review | **no independent review.** The owner ended it on 2026-11-13; the review cycles 1 to 6 are open. What exists: the self-checks of the engineering team and the first records of 2026-12-11 (test report, security audit, performance report, design review) | GOV-002 |
| Acceptance scenarios | none is recorded as passed (ACC-A to ACC-I); 54 of 353 requirements have recorded evidence (`docs/acceptance/status.txt`, third pass of 2026-12-11); none is blocked | all of them |
| Performance | one installation at rest was measured; no load, no soak, no network impairment (T-025) | PRF-001 to PRF-008 |
| Public exposure | the private installation is live on the public name of the product; the six TCP ports were probed open from a network outside on 2026-12-11 and `e2e-wan` passed three times (the last at 19:56 UTC, on the image of `e87467f`, where a device registered from outside and stayed online five minutes); udp 21116 is not probed on its own; no session was opened from a browser on an external network (the devices of the day were outside, the browsers inside) | INF-015 to INF-017, PUB-011, PUB-013, PUB-016, PUB-017 |
| The installation of the owner | upgraded six times in the evening and the night (CHG-011, CHG-013 to CHG-015, CHG-017, CHG-018) and rolled back once (CHG-016); it runs the image of `e87467f` since 19:54 UTC (CHG-018), whose tool holds the corrected comparison of the proxy's file (DEF-027), measured there in three cases; the daily backup schedule is on (CHG-012); **e-mail is not configured**: no invitation and no verification code is sent | the first automatic run of the schedule; e-mail; a browser session from an external network |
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
      three advisories. On 2026-12-11 the two audit jobs passed at `d214a04`,
            `2b6d108`, `52b8b91`, `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`,
            `74e0ab1` and `e87467f`; the
      image scan passed at `2b6d108` and at every later revision whose finished
      run was read, and failed at
      `d214a04`. The `Licence inventory` job is red on every revision until the
      owner settles `hbb_common`. The job `cargo-audit` passed at every
      revision from `758c7e4` on, and reads the lock file of the servers too
      since `74e0ab1`.)
- [ ] The image was built and the Trivy scan of that build found no fixable
      HIGH or CRITICAL vulnerability. (It did at `2b6d108`, `52b8b91`,
      `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`, `74e0ab1` and `e87467f`, runs
      48812761103, 48824724127, 48832743908, 48843237071, 48846547769,
      48850302278, 48857781931 and 48861660342.)
- [ ] `docs/TEST_MATRIX.md` is current and the counts come from real runs.
      (On 2026-12-11 `TEST_REPORT.md` holds the counts with their revisions.
      The console suite has two counts that differ — 2080 in the workflow on
      GitHub at `f1eb810`, at `74e0ab1` and at `e87467f`, 1968 with 6 skipped in the local runner at
      `bd8386e` — and the difference is not explained.)
- [ ] Every difference from upstream CortenDesk is in the patch inventory
      (ADR-002), including the added development tools (PHPStan, Larastan),
      `phpstan.neon`, `pint.json`.
- [ ] The deployment was tested by hand against a build of this commit: the
      browser and native client paths of the compatibility matrix, installer,
      upgrade, backup and restore. CI does not run these. (On 2026-12-11 the
      installer ran for real on the private installation: installed, switched
      to built-in TLS, upgraded six times by the night, rolled back once,
      doctor, a manual
      backup and the daily schedule. The third and the fourth upgrade showed
      that an update which changes the Caddyfile left the running proxy on the
      old one (DEF-027); the update was corrected in `f1eb810`, the documented
      rollback of CHG-016 made the proxy again, and the fifth upgrade showed
      the second form making the proxy again at every update, corrected in
      `e87467f`; no test of the
      repository reaches those cases. The sixth upgrade (CHG-018) ran with the
      tool installed before it, so it made the proxy again once more; the tool
      installed since then holds the corrected comparison, measured by hand on
      the installation in three cases. Sessions of the browser client were made against it, from the
      network of the installation: one to a device on that network and three to
      a device on an external network. The native client paths, a session from
      a browser on an external network, an upgrade between two released
      versions and a restore onto another machine did not happen.)
- [ ] The files that say what a one-line installer of the release takes by
      default name this version: `MYTEL_REMOTE_BOOTSTRAP_VERSION` in
      `installer/bootstrap.sh` and `installer/bootstrap-native.sh`,
      `MYTEL_REMOTE_VERSION` and `MYTEL_REMOTE_IMAGE` in `installer/install.sh`,
      `MYTEL_REMOTE_VERSION` in `native/install-native.sh`, and `ARG VERSION`
      in `docker/Dockerfile`. From a stable tag the `release` job of the
      `image` workflow stops when one of them names another version.
- [ ] Release notes are written: version, source commit, what changed, known
      limits, which files are signed (the four evidence files, `RELEASE_SIGNING.md`)
      and which are not, and the checksum file to verify against.
- [ ] On the repository: branch protection on `main` requires `ci` and
      `security`. (While the `Licence inventory` job fails on every revision,
      a rule that requires `security` would reject every merge: settle the
      crate first.)

## 2. Publishing

- [ ] Create an annotated tag on the reviewed commit and push only the tag:

      ```bash
      git tag -a v1.0.4 -m "MyTel Remote 1.0.4" <commit>
      git push origin v1.0.4
      ```

      The tag starts with `v` and a digit, so `image` (build and publish) and
      `security` start for it. A pre-release tag contains a dash, for example
      `v1.1.0-rc.1`.
- [ ] Wait until the `image` run of the tag is green. Its summary shows the
      published reference and digest: `ghcr.io/mytel-one/mytelremot@sha256:…`.
      Record that digest.
- [ ] The same run built the bundle of the installation without a container
      for both architectures (its `bundle` jobs) and attached the following to
      a **draft** release of the tag (its `release` job): `bootstrap.sh`,
      `install.sh`, `install.sha256`, `bootstrap-native.sh`,
      `install-native.sh`, `install-native.sha256`,
      `mytel-remote-native-<version>-amd64.tar.gz` and `-arm64.tar.gz` with
      their `.sha256`. A release that is published already is left alone.
- [ ] If the image must also be on the commercial registry (Docker Hub): run
      the `image` workflow by hand on the tag with the commercial registry
      option. It copies the published image by digest, so the digest is the
      same there. The entries `DOCKERHUB_USERNAME` and `DOCKERHUB_TOKEN` are
      set on the repository since 2026-12-11, and the job ran twice on `main`
      that day (run 48825489280, the image of `52b8b91`; run 48863689701, the
      image of `e87467f`, at 19:58 UTC); it fails with a
      message when one of them is not set.
- [ ] Before anything is published: both one-line installers were run by hand
      from clean machines of each kind with the files and the image of this
      tag (the first item of section 3, read here). Two drafts of 2026-12-13
      were stopped by this run and never published.
- [ ] Publish the GitHub release (the draft the `image` run made, with the
      release notes written into it; not as a draft any more). Select "Set as a pre-release"
      for a tag with a dash. (`v1.0.4` was marked so for some hours, until the
      owner made it a full release.) Publishing starts the `release` workflow, and the
      `clients-*` workflows if they are set to run on a release.
- [ ] Watch every run of the tagged commit. `release` waits for the other runs
      and fails when one of them failed, when a test fails, or when an asset
      cannot be verified.

If the client packages were uploaded after `release` finished, or a run
failed and was fixed: run `release` again by hand (Run workflow → the default
branch, with the tag as the input). It rewrites `build-info.json`, the SBOMs
and `SHA256SUMS` for the release as it is now, then verifies again. The
workflow and its scripts are then those of the default branch; the sources
and the image stay those of the tag. (The run of `v1.0.2` on 2026-12-13
failed in its first job, DEF-081, and was made again that way.)

## 3. After publishing

Made for `v1.0.2` on 2026-12-13; the readings are in the last update of
`TEST_REPORT.md`. Every asset below is there; both one-line installers were
run by hand from clean machines of each kind against the public release;
`build-info.json` names the version, the tag and the source commit; every
asset is a line of `SHA256SUMS`, and the checksums were checked from a
workstation with no credential. Not made: the pull of the image on a host of
arm64.

- [ ] The release has these assets, besides the client packages:
      `bootstrap.sh`, `install.sh`, `install.sha256` (the installation with
      Docker), `bootstrap-native.sh`, `install-native.sh`,
      `install-native.sha256` and the two bundles of the installation without
      a container with their `.sha256`, `SHA256SUMS`, `build-info.json`,
      `sbom-image-amd64.cdx.json`, `sbom-image-arm64.cdx.json`.
- [ ] Both one-line installers of the README were run by hand from a clean
      machine of each kind, with the assets of this release (the bundle was
      installed on fresh systems before the tag, as `INSTALL_NATIVE.md`
      records).
- [ ] `build-info.json` names the right version, tag and source commit, and the
      image digest recorded in step 2.
- [ ] Every other asset of the release is a line of `SHA256SUMS`.
- [ ] Verify by hand from a clean machine, without `gh`:

      ```bash
      curl -sSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.4/SHA256SUMS
      sha256sum --check --strict SHA256SUMS   # after downloading the assets next to it
      ```

- [ ] Pull the published image on one amd64 and one arm64 host and check the
      health endpoint (DOCK-005, DOCK-012).
- [ ] Update `docs/PROJECT_STATUS.md` (`CURRENT_RELEASE`, publication status)
      and the acceptance matrix with real evidence.
- [ ] Commercial registry: only if the manual job was run, `docker.io/<DOCKERHUB_USERNAME>/mytel-remote:1.0.4`,
      `:1` and `:latest` exist and have the digest recorded in step 2.
      Otherwise the image is on GitHub Container Registry only, and the
      documentation must say so. (The copy under `main` that exists since
      2026-12-11 was made as `docker.io/dashsaman/mytel-remote:main`; the
      digest of its second copy, the image of `e87467f`, was read as
      `sha256:f00cfaeb7a519ab6578c8e9318d3d512571043c2d1380b273f306f450f809e8e`.)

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
- Whether the copy to the commercial registry stays a manual job for every
  release. For `v1.0.4` it was made (run 49132216657), the documentation
  names the image, and the installation of the owner runs it since CHG-020:
  what DOCK-010 and DOCK-011 waited for is there, and the record of
  acceptance was not updated for it.
- What the workflow does with `latest` on a tag of a pre-release: it moves
  `latest` on every tag of a version. That has not been exercised; `1.0.4` is
  a full release, so `latest` is well placed (`KNOWN_LIMITATIONS.md`).
- Whether the account used for the copy on Docker Hub on 2026-12-11 stays the
  home of the image, or an organization is made for it.
- E-mail on the installation of the owner: which service sends it, or whether
  the installation stays without invitations and verification codes.
- The licence of `hbb_common`: confirm it, acknowledge it in
  `licenses/acknowledgements.json`, or replace the crate (`LICENSING.md`).
  Until then the `security` workflow stays red.
- The findings of the native clients' lists: the 21 crates and the Dart
  packages (`LICENSING.md`, section 8.5).
- The advisories of the lock file of the servers. The lock update of
  `74e0ab1` closed six; the six that stay open are accepted with their reason
  in `licenses/server-advisories-accepted.txt`, which the job `cargo-audit`
  reads since `74e0ab1` (`DEPENDENCY_GRAPH.md`, section 4.2; DEF-036). To
  decide: that the owner confirms that acceptance, or has the crates replaced;
  and the two follow-ups, `libsqlite3-sys` (a major upgrade of the database
  driver) and `url`. P2 is proposed for that entry; the highest alert is
  rated high by its database.
- The severity of DEF-025: the native client workstream proposed P1, for the
  owner to confirm.
- Whether the package of the image on GitHub Container Registry becomes
  public.
- Whether `v1.0.4` may ship with unsigned client packages, and whether code
  signing certificates are bought.
- Whether the official service is opened to customers. The private
  installation is live on its public name; the pages of the website package
  say the service is not open, and the setting that changes it is off by
  default.
- To rotate the GitHub token of the engineering machine after the project.
