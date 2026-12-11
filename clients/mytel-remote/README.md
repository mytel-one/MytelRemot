# MyTel Remote client

Native client of MyTel Remote: the RustDesk 1.5.5 client with the patch series in this
directory applied. Everything here prepares and builds a source tree. The Universal edition has
been built with it on GitHub; what is verified, with the runs, and what is not is listed at the
end.

## Layout

| Path | What it is |
| --- | --- |
| `editions.conf` | The one build-time configuration of both editions (version, official servers, public key) |
| `validate-edition.sh` | Validates a configuration for one edition; refuses the Official edition with a missing or placeholder key or server |
| `apply.sh` | Turns a pristine RustDesk 1.5.5 checkout into the MyTel Remote source tree |
| `patches/rustdesk/`, `patches/hbb_common/` | The patch series, applied in file name order |
| `icons/generate-icons.sh`, `icons/out/` | Icon pipeline and its generated output, copied into the tree by `apply.sh` |
| `actions/prepare/` | GitHub Actions step that runs `apply.sh` in the workflows |
| `actions/build-macos/`, `actions/build-ios/` | The steps of the macOS and the iOS workflows |
| `ci/build-linux.sh`, `ci/build-android.sh`, `ci/build-macos.sh` | Platform build steps used by the workflows |
| `ci/build-info.sh` | Writes `build-info.json` into every artefact |
| `ci/unzip-shim.sh` | The part of unzip that the Flutter action calls; the Windows jobs put it on the PATH, because Git for Windows 2.56.1 ships none |
| `inspect-artifact.sh` | Size, SHA-256 and embedded identity strings of a built file |
| `compatibility-checklist.md` | Tests to run against the official RustDesk client before a release |
| `../../.github/workflows/clients-*.yml` | The build workflows |

The artwork is built from the official MyTel emblem. `branding/tools/build.py` writes the masters
(`branding/product-icon.svg`, `branding/product-icon-small.svg`, `branding/tray-icon-mono.svg`) and the
lock-ups (`branding/png/lockup-*.png`) in the root of the repository; `icons/generate-icons.sh` turns
them into `icons/out/`: every platform icon, both tray images and the client's home-page logo.

## Build on GitHub Actions

Each workflow is started by hand (`workflow_dispatch`) with these inputs:

- `edition`: `universal` or `official`.
- `version`: product version `X.Y.Z`; empty takes `editions.conf`.
- `build_number`: Android `versionCode` and iOS build number; empty takes `editions.conf`.
- `patch_set_ref`: branch, tag or commit of this repository that holds `clients/`; empty takes
  the branch the workflow runs on.
- `id_server`, `relay_server`, `api_server`, `public_key` (Official edition only): replace the
  values in `editions.conf`. The order is input, then the repository variables
  `MYTEL_OFFICIAL_ID_SERVER`, `MYTEL_OFFICIAL_RELAY_SERVER`, `MYTEL_OFFICIAL_API_SERVER`,
  `MYTEL_OFFICIAL_PUBLIC_KEY`, then `editions.conf`. They are public values, not secrets.
- `arm64_host` (macOS only): `native`, the default, builds the arm64 application on an Apple
  Silicon runner as upstream does; `cross` cross-builds it on an Intel runner. See "Apple
  Silicon runners" below.
- `runner` (iOS only): `native`, the default, or `cross` for the Intel runner. Same reason.

| Workflow | Runner | Artefacts (all named `...-unsigned`) |
| --- | --- | --- |
| `clients-windows.yml` | `windows-2022`, `windows-11-arm` | MSI and portable EXE, x64 and ARM64 |
| `clients-linux.yml` | `ubuntu-22.04` | DEB, RPM, RPM for SUSE, AppImage, x86_64 |
| `clients-macos.yml` | `macos-26-intel`; arm64 on `macos-26` (`native`) or on `macos-26-intel` (`cross`) | DMG, x86_64 and arm64 |
| `clients-android.yml` | `ubuntu-24.04` | APK for arm64-v8a, armeabi-v7a, x86_64; universal APK; AAB |
| `clients-ios.yml` | `macos-latest` (`native`) or `macos-26-intel` (`cross`) | IPA, arm64: the application of the unsigned archive of `flutter build ipa --release --no-codesign`, which makes no IPA itself |

The artefact name is `mytel-remote-<edition>-<version>-<build>-<platform>-unsigned`. Each
contains `SHA256SUMS`, `INSPECTION.txt` (output of `inspect-artifact.sh`) and `build-info.json`
(the product, the edition, the version and build number, the platform, the upstream and kit
commits, the toolchains and the workflow run), and is kept 14 days. Every workflow calls
`clients-bridge.yml` first, which generates the flutter_rust_bridge files from the patched tree.

`inspect-artifact.sh` also runs on a downloaded artefact: `inspect-artifact.sh --version X.Y.Z
--name-optional FILE...` for an installer, a disk image or a package, and without
`--name-optional` for a program file, an APK or an IPA.

**Nothing is signed.** Windows shows an unknown-publisher warning, macOS refuses to open the
application until the user approves it, the iOS IPA cannot be installed as it is, and the
Android packages are signed with the throwaway debug key of the build runner (they install, but
they cannot be upgraded over another build and must not be published).

## Apple Silicon runners and Intel bottles

Two things on GitHub's side limit the Apple workflows; both are documented with their evidence
in `compatibility-checklist.md` and `docs/CLIENTS.md`.

- **GitHub gives no Apple Silicon runner to many jobs.** Such a job is cancelled after fifteen
  minutes with "The job was not acquired by Runner of type hosted even after multiple attempts",
  and the run is a failure. A native run therefore needs a re-dispatch when that happens. The
  `cross` inputs are the way that does not depend on it: the macOS arm64 application is then
  cross-built on an Intel runner (`ci/build-macos.sh`), and the iOS build, which is a cross
  build on every Mac, runs there with the same steps. The collect step checks with `lipo` that
  what was built is for the architecture of the artefact.
- **Homebrew publishes no bottles of most formulae for Intel macOS** (2026-12-10: `llvm`
  23.1.7, `llvm@20` 20.1.8, `zstd`, `z3`, `cmake`, `pkgconf`, `gettext` and `libunistring` have
  `arm64_*` and `x86_64_linux` bottles and none for Intel macOS). On an Intel runner
  `brew install llvm` compiles LLVM from source for hours. The macOS workflow installs only
  `create-dmg` there, which is one bottle for every Mac, and points bindgen at the libclang of
  Xcode through `LIBCLANG_PATH`. What else the Apple workflows take from Homebrew on an Intel
  runner (`gnu-sed`, `nasm`, `yasm`) still has an Intel bottle and pours (`nasm` and `yasm` did
  in run 48602084661).

## Build locally

Requirements: git, bash 3.2 or newer (the scripts also run on the default shell of macOS, and
`scripts/ci/kit-bash32.sh` proves it), python 3, and the toolchains that the upstream build
needs (Rust 1.75, Flutter 3.24.5, vcpkg, LLVM 15.0.6, a C++ toolchain). The exact steps and
versions of each platform are the steps of its workflow; this is the part they share.

```sh
git clone --branch 1.5.5 https://github.com/rustdesk/rustdesk.git
cd rustdesk && git submodule update --init libs/hbb_common && cd ..
path/to/repo/clients/mytel-remote/apply.sh --repo "$PWD/rustdesk" --edition universal
cd rustdesk
set -a; . ./mytel-remote-build-env.sh; set +a
```

`apply.sh` refuses any checkout that is not exactly the commit that tag 1.5.5 pointed to when
the series was made (`c8fcee54fa301850cbe22190e0c2dc38ba4f67bf`, `libs/hbb_common` at
`4aa4ed26519b15ede45ca3fa5b955c687b4cd3ae`), and any checkout with local changes.

The variables of `mytel-remote-build-env.sh` must be exported for every build, in every
shell. The server defaults are compiled in from them and a build without them stops with an
error. Then build as the upstream documentation describes, for example:

```sh
python3 build.py --portable --flutter --skip-portable-pack --hwcodec --vram   # Windows
./build.py --flutter --hwcodec --unix-file-copy-paste                         # macOS
```

For the other platforms, reproduce the steps of the workflow after "Apply the MyTel Remote
patch series". The Flutter project also needs the generated bridge files: the workflow
`clients-bridge.yml` shows how (flutter_rust_bridge_codegen 1.80.1 on a patched tree).

For the Official edition, fill the four `MYTEL_OFFICIAL_*` values in `editions.conf` or pass
them to the workflow. They are compiled into the client and shipped to every user.

## Change the artwork

Replace the two SVG masters and regenerate:

```sh
docker run --rm -v "$PWD:/repo" -w /repo --entrypoint bash \
  dpokidov/imagemagick@sha256:bbedfd383b2b68d9588c9542ae59db7567baeddec18b5c5a7d3dbb7a17fcf7fb \
  clients/mytel-remote/icons/generate-icons.sh
```

Commit the result in `icons/out`. `generate-icons.sh --check` tells whether it is current.

## Change the patch series

See the client section of `docs/UPSTREAM_SYNC.md`.

## What is verified and what is not

Verified, with the run or the command named:

- Locally: the series applies with `git apply --check` and `git apply` to fresh clones of the
  tag with LF and with CRLF line endings, and `apply.sh` runs end to end on both (again after
  every change of a patch); the edition validator was tested with valid and invalid
  configurations; actionlint 1.7.12 and ShellCheck 0.12.0 are clean on the workflows, the two
  composite actions and the scripts; the kit runs under bash 3.2.57 as well as under current
  shells (`scripts/ci/kit-bash32.sh`: 25 checks); two runs of the icon pipeline give identical
  files. The `ci` workflow runs the same checks on GitHub and is green on every push it ran
  for (from commit fcc4167 to the last; the seven commits before have no run).
- On GitHub, Universal edition, on the default branch: every workflow passed on `main` at
  aba61ee on 2026-12-11, once each:
  - Windows: run 48783146729: x86_64 and ARM64, MSI and portable EXE.
  - Linux: run 48783154042: DEB, two RPM packages and an AppImage.
  - Android: run 48783160850: four APK and one AAB.
  - macOS: run 48783167589 (`arm64_host=cross`): x86_64 built on an Intel runner, and arm64
    cross-built on an Intel runner.
  - iOS: run 48783174414 (`runner=cross`): the IPA of the unsigned archive, built on an Intel
    runner.

  Since aba61ee the four workflows that upload artefacts changed one line each, the commit
  hash of the action that uploads (v7.0.1 to v7.0.2, after the build); no file a build reads
  changed.

  Before that, the same builds passed on the branch `wp/client-builds`, on baee606, the last
  commit that changed a build file, which contains the default branch up to 0f3baaf: Windows
  twice (48652940822 and 48652946988), Linux twice (48652954675 and 48652962162), Android
  twice (48652968610 and 48652974710), macOS twice (48652994760 and 48653001804, both jobs
  each), iOS once (48652980851); a second dispatch (48652988013) built the same and failed at
  the upload.

  Before the default branch was merged, with its earlier artwork, the same builds passed in
  runs 48618636003 and 48618642065 (Windows), 48607428563 and 48607435458 (Linux), 48603201705
  and 48630189048 (Android), 48634855391 and the arm64 job of 48634849218 (macOS), 48616428247
  and 48634862722 (iOS). The dispatches that stopped on the network of a runner or of a host a
  build downloads from are listed in `compatibility-checklist.md`.
- One artefact of each platform was downloaded and inspected again with `inspect-artifact.sh`;
  its `SHA256SUMS` verify, and its `build-info.json` names the product, the edition, the version
  and the build number. The portable Windows executable carries 1.0.0 in its version resource
  (it carried 1.5.5 before commit 0ada863). The AppImage carries no update information, and
  the icons inside it are the ones of `icons/out` (same SHA-256). The application bundle in
  the macOS disk image has the product name and 1.0.0 in its property list, and every Mach-O
  file in it is for the architecture of the artefact only.

Not verified:

- The Apple Silicon runners: GitHub gave none to seven jobs in a row on 2026-12-10, so the
  `native` jobs of the macOS and the iOS workflow (`macos-26`, `macos-latest`) have not run to
  the end. The arm64 application cross-built on an Intel runner was not compared with a native
  one.
- The Official edition on a runner.
- Any client: none was started. Connections, clipboard, file transfer, permissions, address
  book, coexistence with an official RustDesk client and the Persian rendering are unchecked
  (`compatibility-checklist.md`).
