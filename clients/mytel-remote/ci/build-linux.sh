#!/usr/bin/env bash
# Builds the MyTel Remote Linux amd64 program, DEB and RPM packages inside an ubuntu:18.04
# container, so that the binaries run on old distributions. Called by the clients-linux.yml
# workflow with the working directory set to the root of the prepared (patched) RustDesk tree
# and vcpkg at /opt/artifacts/vcpkg. Adapted from the container step of the build-rustdesk-linux
# job of rustdesk/rustdesk .github/workflows/flutter-build.yml at tag 1.5.5.
#
# Required environment: MYTEL_PRODUCT_VERSION and the four MYTEL_DEFAULT_* variables of the
# build environment, RUST_TOOLCHAIN_VERSION, RUST_SHA256, FLUTTER_VERSION, FLUTTER_SHA256.
# Outputs in the root of the tree: mytel-remote-<version>-x86_64.deb and two RPM packages.
set -euo pipefail

for name in MYTEL_PRODUCT_VERSION RUST_TOOLCHAIN_VERSION RUST_SHA256 FLUTTER_VERSION FLUTTER_SHA256; do
  [ -n "${!name:-}" ] || { echo "build-linux.sh: $name is not set" >&2; exit 1; }
done
# The server defaults must be exported, but the Universal edition sets them empty.
for name in MYTEL_DEFAULT_ID_SERVER MYTEL_DEFAULT_RELAY_SERVER MYTEL_DEFAULT_API_SERVER MYTEL_DEFAULT_PUBLIC_KEY; do
  [ -n "${!name+x}" ] || { echo "build-linux.sh: $name is not set (export the build environment of apply.sh)" >&2; exit 1; }
done
# The tree is the working directory; nothing is hard-coded, because the job keeps it in a
# subdirectory of its workspace.
TREE=$(pwd -P)
[ -f "$TREE/build.py" ] && [ -d "$TREE/libs/hbb_common" ] || {
  echo "build-linux.sh: the working directory is not the root of the RustDesk tree: $TREE" >&2
  exit 1
}
export DRMTAP_PREBUILT_DIR="$TREE/third_party/libdrmtap/build-pkg"
export DEBIAN_FRONTEND=noninteractive

apt-get update -y
apt-get install -y \
  build-essential clang cmake curl gcc git g++ libayatana-appindicator3-dev \
  libasound2-dev libclang-10-dev libgstreamer1.0-dev libgstreamer-plugins-base1.0-dev \
  libgtk-3-dev libpulse-dev libva-dev libxcb-randr0-dev libxcb-shape0-dev \
  libxcb-xfixes0-dev libxdo-dev libxfixes-dev llvm-10-dev nasm ninja-build pkg-config \
  tree python3 rpm unzip wget xz-utils libssl-dev
apt-get remove -y libopus-dev || true
# git exists only now: the image is a plain ubuntu:18.04.
git config --global --add safe.directory "*"

echo "== Rust $RUST_TOOLCHAIN_VERSION"
cd /opt
wget -O rust.tar.gz "https://static.rust-lang.org/dist/rust-${RUST_TOOLCHAIN_VERSION}-x86_64-unknown-linux-gnu.tar.gz"
echo "${RUST_SHA256}  rust.tar.gz" | sha256sum -c -
tar -zxf rust.tar.gz && rm rust.tar.gz
"./rust-${RUST_TOOLCHAIN_VERSION}-x86_64-unknown-linux-gnu/install.sh"
rm -rf "rust-${RUST_TOOLCHAIN_VERSION}-x86_64-unknown-linux-gnu"
mkdir -p ~/.cargo
printf '[source.crates-io]\nregistry = "https://github.com/rust-lang/crates.io-index"\n' >~/.cargo/config

echo "== Rust library"
cd "$TREE"
export VCPKG_ROOT=/opt/artifacts/vcpkg
cargo build --locked --lib --features hwcodec,flutter,unix-file-copy-paste,drm,drm-wake --release
rm -rf target/release/deps target/release/build
rm -rf ~/.cargo

echo "== Flutter $FLUTTER_VERSION"
cd /opt
wget "https://storage.googleapis.com/flutter_infra_release/releases/stable/linux/flutter_linux_${FLUTTER_VERSION}-stable.tar.xz"
echo "${FLUTTER_SHA256}  flutter_linux_${FLUTTER_VERSION}-stable.tar.xz" | sha256sum -c -
tar xf "flutter_linux_${FLUTTER_VERSION}-stable.tar.xz"
# From here on flutter is on PATH, as in the upstream job, whose first call is the doctor below.
export PATH=/opt/flutter/bin:$PATH
cd /opt/flutter && git apply "$TREE/.github/patches/flutter_3.24.4_dropdown_menu_enableFilter.diff"
cd /opt && flutter doctor -v

echo "== Packages"
cd "$TREE"
export CARGO_INCREMENTAL=0
export DEB_ARCH=amd64
(cd flutter && flutter pub get --enforce-lockfile)
python3 ./build.py --flutter --skip-cargo
shopt -s nullglob
debs=(mytel-remote*.deb)
[ "${#debs[@]}" -eq 1 ] || { echo "expected one deb, found ${#debs[@]}" >&2; exit 1; }
mv "${debs[0]}" "${debs[0]%.deb}-x86_64.deb"

check_rpm() {
  local contents requirements
  contents="$(rpm -qlp "$1")"
  if ! grep -qx /usr/lib/mytel-remote/libdrmtap.so.0 <<<"$contents"; then
    echo "$1 has no /usr/lib/mytel-remote/libdrmtap.so.0" >&2
    exit 1
  fi
  requirements="$(rpm -qpR "$1")"
  if grep -E 'GLIBC_2\.(2[89]|[3-9][0-9])' <<<"$requirements"; then
    echo "$1 needs a newer glibc than its build container" >&2
    exit 1
  fi
}
for spec in rpm-flutter rpm-flutter-suse; do
  sed -i "s/^Version:.*/Version:     ${MYTEL_PRODUCT_VERSION}/" "res/${spec}.spec"
  HBB="$TREE" rpmbuild "./res/${spec}.spec" -bb
  rpms=("$HOME"/rpmbuild/RPMS/x86_64/*.rpm)
  [ "${#rpms[@]}" -eq 1 ] || { echo "expected one rpm from $spec, found ${#rpms[@]}" >&2; exit 1; }
  check_rpm "${rpms[0]}"
  suffix=""
  if [ "$spec" = rpm-flutter-suse ]; then suffix="-suse"; fi
  rpm_name=$(basename "${rpms[0]}" .rpm)
  mv "${rpms[0]}" "$TREE/$rpm_name$suffix.rpm"
done
ls -l "$TREE"/*.deb "$TREE"/*.rpm
