# MyTel Remote client

Native client of MyTel Remote: the RustDesk 1.5.5 client with the patch series in this
directory applied. Everything here only prepares and builds a source tree; nothing has been
built with it yet, so none of the steps below is verified beyond the checks listed at the end.

## Layout

| Path | What it is |
| --- | --- |
| `editions.conf` | The one build-time configuration of both editions (version, official servers, public key) |
| `validate-edition.sh` | Validates a configuration for one edition; refuses the Official edition with a missing or placeholder key or server |
| `apply.sh` | Turns a pristine RustDesk 1.5.5 checkout into the MyTel Remote source tree |
| `patches/rustdesk/`, `patches/hbb_common/` | The patch series, applied in file name order |
| `icons/generate-icons.sh`, `icons/out/` | Icon pipeline and its generated output, copied into the tree by `apply.sh` |
| `actions/prepare/` | GitHub Actions step that runs `apply.sh` in the workflows |
| `ci/build-linux.sh`, `ci/build-android.sh` | Platform build steps used by the workflows |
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

| Workflow | Runner | Artefacts (all named `...-unsigned`) |
| --- | --- | --- |
| `clients-windows.yml` | `windows-2022`, `windows-11-arm` | MSI and portable EXE, x64 and ARM64 |
| `clients-linux.yml` | `ubuntu-22.04` | DEB, RPM, RPM for SUSE, AppImage, x86_64 |
| `clients-macos.yml` | `macos-26-intel`, `macos-26` | DMG, x86_64 and arm64 |
| `clients-android.yml` | `ubuntu-24.04` | APK for arm64-v8a, armeabi-v7a, x86_64; universal APK; AAB |
| `clients-ios.yml` | `macos-latest` | IPA, arm64 (`flutter build ipa --release --no-codesign`) |

The artefact name is `mytel-remote-<edition>-<version>-<build>-<platform>-unsigned`. Each
contains `SHA256SUMS` and `INSPECTION.txt` (output of `inspect-artifact.sh`) and is kept 14
days. Every workflow calls `clients-bridge.yml` first, which generates the
flutter_rust_bridge files from the patched tree.

**Nothing is signed.** Windows shows an unknown-publisher warning, macOS refuses to open the
application until the user approves it, the iOS IPA cannot be installed as it is, and the
Android packages are signed with the throwaway debug key of the build runner (they install, but
they cannot be upgraded over another build and must not be published).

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

Verified: the series applies with `git apply --check` and `git apply` to fresh clones of the
tag with LF and with CRLF line endings; `apply.sh` was run end to end on both; the edition
validator was tested with valid and invalid configurations; actionlint and shellcheck are clean;
the kit runs under bash 3.2.57 as well as under current shells (`scripts/ci/kit-bash32.sh`: 14
checks, also a job of the `ci` workflow since the first macOS build stopped on an associative
array, which bash 3.2 does not have);
two runs of the icon pipeline give identical files; on GitHub (Universal edition) the bridge jobs
produced the bridge files and the patch series applied on the Linux and Windows runners.

Not verified: every build. The first Linux and Windows runs on GitHub stopped before anything was
compiled, the fixes for that have not run, and the macOS, Android and iOS workflows have not run.
No client has been started, and the Persian and right-to-left rendering has not been seen on any
device.
