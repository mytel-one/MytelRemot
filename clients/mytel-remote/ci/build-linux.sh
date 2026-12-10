#!/usr/bin/env bash
# Builds the MyTel Remote Linux amd64 program, DEB and RPM packages inside an ubuntu:18.04
# container, so that the binaries run on old distributions. Called by the clients-linux.yml
# workflow with the prepared (patched) RustDesk tree mounted at /workspace and vcpkg at
# /opt/artifacts/vcpkg. Adapted from the container step of the build-rustdesk-linux job of
# rustdesk/rustdesk .github/workflows/flutter-build.yml at tag 1.5.5.
#
# Required environment: MYTEL_PRODUCT_VERSION and the four MYTEL_DEFAULT_* variables of the
# build environment, RUST_TOOLCHAIN_VERSION, RUST_SHA256, FLUTTER_VERSION, FLUTTER_SHA256.
# Outputs in /workspace: mytel-remote-<version>-x86_64.deb and two RPM packages.
set -euo pipefail

export DEBIAN_FRONTEND=noninteractive
for name in MYTEL_PRODUCT_VERSION MYTEL_DEFAULT_ID_SERVER MYTEL_DEFAULT_RELAY_SERVER \
  MYTEL_DEFAULT_API_SERVER MYTEL_DEFAULT_PUBLIC_KEY RUST_TOOLCHAIN_VERSION RUST_SHA256 \
  FLUTTER_VERSION FLUTTER_SHA256; do
  [ -n "${!name:-}" ] || { echo "build-linux.sh: $name is not set" >&2; exit 1; }
done
git config --global --add safe.directory "*"

apt-get update -y
apt-get install -y \
  build-essential clang cmake curl gcc git g++ libayatana-appindicator3-dev \
  libasound2-dev libclang-10-dev libgstreamer1.0-dev libgstreamer-plugins-base1.0-dev \
  libgtk-3-dev libpulse-dev libva-dev libxcb-randr0-dev libxcb-shape0-dev \
  libxcb-xfixes0-dev libxdo-dev libxfixes-dev llvm-10-dev nasm ninja-build pkg-config \
  tree python3 rpm unzip wget xz-utils libssl-dev
apt-get remove -y libopus-dev || true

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
cd /workspace
export VCPKG_ROOT=/opt/artifacts/vcpkg
export DRMTAP_PREBUILT_DIR=/workspace/third_party/libdrmtap/build-pkg
cargo build --locked --lib --features hwcodec,flutter,unix-file-copy-paste,drm,drm-wake --release
rm -rf target/release/deps target/release/build
rm -rf ~/.cargo

echo "== Flutter $FLUTTER_VERSION"
cd /opt
wget "https://storage.googleapis.com/flutter_infra_release/releases/stable/linux/flutter_linux_${FLUTTER_VERSION}-stable.tar.xz"
echo "${FLUTTER_SHA256}  flutter_linux_${FLUTTER_VERSION}-stable.tar.xz" | sha256sum -c -
tar xf "flutter_linux_${FLUTTER_VERSION}-stable.tar.xz"
cd /opt/flutter && git apply /workspace/.github/patches/flutter_3.24.4_dropdown_menu_enableFilter.diff
cd /opt && flutter doctor -v

echo "== Packages"
cd /workspace
export CARGO_INCREMENTAL=0
export DEB_ARCH=amd64
export PATH=/opt/flutter/bin:$PATH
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
  HBB=/workspace rpmbuild "./res/${spec}.spec" -bb
  rpms=(/root/rpmbuild/RPMS/x86_64/*.rpm)
  [ "${#rpms[@]}" -eq 1 ] || { echo "expected one rpm from $spec, found ${#rpms[@]}" >&2; exit 1; }
  check_rpm "${rpms[0]}"
  suffix=""
  if [ "$spec" = rpm-flutter-suse ]; then suffix="-suse"; fi
  mv "${rpms[0]}" "/workspace/${rpms[0]%.rpm}${suffix}.rpm"
done
ls -l /workspace/*.deb /workspace/*.rpm
