#!/usr/bin/env bash
# Builds the MyTel Remote Android packages: one APK per ABI, a universal APK and an AAB.
# Run it from the root of the prepared (patched) RustDesk tree after the bridge files were
# restored (clients-android.yml workflow). Adapted from the build-rustdesk-android and
# build-rustdesk-android-universal jobs of rustdesk/rustdesk .github/workflows/flutter-build.yml
# at tag 1.5.5.
#
# The release build type is switched to the debug signing configuration, as in the upstream
# job: the packages are signed with the throwaway debug key of the machine that builds them,
# not with a release key. They are for testing only.
#
# Required environment: ANDROID_NDK_HOME, JAVA_HOME, VCPKG_ROOT, the MYTEL_* build variables,
# cargo-ndk on PATH.
# Outputs in ./dist: mytel-remote-<abi>.apk for arm64-v8a, armeabi-v7a and x86_64,
# mytel-remote-universal.apk and mytel-remote-universal.aab.
set -euo pipefail

for name in ANDROID_NDK_HOME JAVA_HOME VCPKG_ROOT MYTEL_PRODUCT_VERSION; do
  [ -n "${!name:-}" ] || { echo "build-android.sh: $name is not set" >&2; exit 1; }
done
# The server defaults must be exported, but the Universal edition sets them empty.
for name in MYTEL_DEFAULT_ID_SERVER MYTEL_DEFAULT_RELAY_SERVER MYTEL_DEFAULT_API_SERVER MYTEL_DEFAULT_PUBLIC_KEY; do
  [ -n "${!name+x}" ] || { echo "build-android.sh: $name is not set (export the build environment of apply.sh)" >&2; exit 1; }
done
command -v cargo-ndk >/dev/null || { echo "build-android.sh: cargo-ndk is not on PATH" >&2; exit 1; }
export PATH="$JAVA_HOME/bin:$PATH"

sed -i "s/org.gradle.jvmargs=-Xmx1024M/org.gradle.jvmargs=-Xmx2g/g" flutter/android/gradle.properties
sed -i "s/signingConfigs.release/signingConfigs.debug/g" flutter/android/app/build.gradle

# target, ABI, directory of the NDK sysroot, script that builds the Rust library
libraries=(
  "aarch64-linux-android arm64-v8a aarch64-linux-android ndk_arm64.sh"
  "armv7-linux-androideabi armeabi-v7a arm-linux-androideabi ndk_arm.sh"
  "x86_64-linux-android x86_64 x86_64-linux-android ndk_x64.sh"
)
for entry in "${libraries[@]}"; do
  read -r target abi sysroot script <<<"$entry"
  echo "== Rust library and dependencies for $abi"
  if ! ./flutter/build_android_deps.sh "$abi"; then
    find "$VCPKG_ROOT/" -name '*.log' -exec sh -c 'echo "$1:"; cat "$1"' _ {} \;
    exit 1
  fi
  "./flutter/$script"
  jni="flutter/android/app/src/main/jniLibs/$abi"
  mkdir -p "$jni"
  cp "./target/$target/release/liblibrustdesk.so" "$jni/librustdesk.so"
  cp "$ANDROID_NDK_HOME/toolchains/llvm/prebuilt/linux-x86_64/sysroot/usr/lib/$sysroot/libc++_shared.so" "$jni/"
done

rm -rf dist
mkdir dist
for entry in "android-arm64 arm64-v8a" "android-arm armeabi-v7a" "android-x64 x86_64"; do
  read -r platform abi <<<"$entry"
  echo "== APK for $abi"
  (cd flutter && flutter build apk --release --target-platform "$platform" --split-per-abi)
  cp "flutter/build/app/outputs/flutter-apk/app-$abi-release.apk" "dist/mytel-remote-$abi.apk"
done
echo "== Universal APK"
(cd flutter && flutter build apk --release --target-platform android-arm64,android-arm,android-x64)
cp flutter/build/app/outputs/flutter-apk/app-release.apk dist/mytel-remote-universal.apk
echo "== App bundle"
(cd flutter && flutter build appbundle --release --target-platform android-arm64,android-arm,android-x64)
cp flutter/build/app/outputs/bundle/release/app-release.aab dist/mytel-remote-universal.aab
ls -l dist
