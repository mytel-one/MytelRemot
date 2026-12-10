#!/usr/bin/env bash
# Builds the MyTel Remote macOS application of one architecture: the Rust library where the
# Xcode project links it, the application, and the service in the application bundle. Run it
# from the root of the prepared (patched) RustDesk tree after the bridge files were restored
# and the vcpkg libraries of the architecture were installed (clients-macos.yml). Called by
# the build step of that workflow.
#
# Usage: build-macos.sh --arch x86_64|aarch64 [--build-args "ARG ..."]
#   --arch        architecture of the application
#   --build-args  extra arguments of build.py, for example --screencapturekit
#
# On the runner of the same architecture this is the upstream build: build.py with the
# arguments of the build-for-macOS job of rustdesk/rustdesk .github/workflows/flutter-build.yml
# at tag 1.5.5. Built for arm64 on an Intel runner it is a cross build, because GitHub gives
# no Apple Silicon runner to many jobs ("The job was not acquired by Runner of type hosted
# even after multiple attempts"): cargo gets the arm64
# target, the library and the service go where the Xcode project expects them, and Xcode
# builds for arm64 only (ARCHS=arm64 and ONLY_ACTIVE_ARCH=NO, where the native build has YES).
# Those are the three commands of build_flutter_dmg in build.py, with the target added. Runs
# on bash 3.2.
set -euo pipefail

ARCH=; BUILD_ARGS=()
while [ $# -gt 0 ]; do
  case $1 in
    --arch) ARCH=$2; shift 2 ;;
    --build-args) read -r -a BUILD_ARGS <<<"$2"; shift 2 ;;
    *) echo "build-macos.sh: unknown argument: $1" >&2; exit 2 ;;
  esac
done
case $ARCH in
  x86_64) rust_target=x86_64-apple-darwin; xcode_arch=x86_64 ;;
  aarch64) rust_target=aarch64-apple-darwin; xcode_arch=arm64 ;;
  *) echo "build-macos.sh: --arch must be x86_64 or aarch64 (got '${ARCH:-none}')" >&2; exit 2 ;;
esac

# The tree is the working directory; nothing is hard-coded, because the job keeps it in a
# subdirectory of its workspace.
TREE=$(pwd -P)
[ -f "$TREE/build.py" ] && [ -d "$TREE/libs/hbb_common" ] || {
  echo "build-macos.sh: the working directory is not the root of the RustDesk tree: $TREE" >&2
  exit 1
}

app=flutter/build/macos/Build/Products/Release/MyTel-Remote.app
case $(uname -m) in
  "$ARCH")
    echo "== native build for $ARCH"
    ./build.py --flutter --hwcodec --unix-file-copy-paste ${BUILD_ARGS[@]+"${BUILD_ARGS[@]}"}
    ;;
  *)
    echo "== cross build for $ARCH on $(uname -m)"
    features=$(python3 ./build.py --flutter --hwcodec --unix-file-copy-paste \
      ${BUILD_ARGS[@]+"${BUILD_ARGS[@]}"} --print-features)
    echo "features: $features"
    MACOSX_DEPLOYMENT_TARGET=${MACOSX_DEPLOYMENT_TARGET:-10.14} \
      cargo build --locked --features "$features" --release --target "$rust_target"
    built="target/$rust_target/release"
    # The Xcode project links ../../target/release/liblibrustdesk.dylib, where the native
    # build leaves it; nothing else of a cross build is under target/release.
    mkdir -p target/release
    cp "$built/liblibrustdesk.dylib" target/release/liblibrustdesk.dylib
    # ONLY_ACTIVE_ARCH is NO here, where the native build passes YES. With YES, Xcode keeps
    # the active architecture only, that of the machine it runs on, whatever ARCHS says
    # (Flutter's macos_assemble.sh says so too: Xcode filters the ARCHS build setting to the
    # active arch). On an Intel runner ARCHS=arm64 would then leave no architecture to build,
    # or the wrong one. With NO, Xcode builds the architectures of ARCHS, arm64 only.
    (cd flutter && FLUTTER_XCODE_ARCHS=$xcode_arch FLUTTER_XCODE_ONLY_ACTIVE_ARCH=NO \
      flutter build macos --release)
    cp -R "$built/service" "$app/Contents/MacOS/"
    ;;
esac
[ -d "$app" ] || { echo "build-macos.sh: no application was built at $app" >&2; exit 1; }
