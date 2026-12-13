#!/bin/sh
# MyTel Remote — bootstrap of the installation without a container: the one
# command that installs the product on a server that has no Docker. It is the
# first command of the guide "Install on the server without Docker" in the
# README of the repository, which pipes this script to sh under sudo.
#
# It downloads the installer and the checksum published with it, checks that
# the installer matches the checksum, and runs it. Everything the installer
# needs beyond that is in the bundle it downloads, which holds the software of
# the product image.
#
# Options are passed on to the installer after "--" (the guide shows how), for
# example --yes together with --domain remote.example.com.
#
# How it is meant to be trusted: this script pins the version by the address
# it is fetched from, and both files come from that same release over HTTPS.
# The checksum protects against an incomplete or damaged download; it is not
# a signature. To check authenticity, compare the checksum with the one in
# the release notes, or download both files and verify by hand:
#
#   curl -fsSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.1/install-native.sh
#   curl -fsSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.1/install-native.sha256
#   sha256sum --check install-native.sha256
#   bash install-native.sh --help
#
# Environment: MYTEL_REMOTE_BOOTSTRAP_VERSION installs another version,
# MYTEL_REMOTE_RELEASES_URL takes the files from another place, in the layout
# of the releases (the address in place of
# https://github.com/mytel-one/MytelRemot/releases/download; the folder of a
# version is appended to it), or the address of the folder of the version
# itself. The other bootstrap and both installers read it the same way.

set -eu

VERSION="${MYTEL_REMOTE_BOOTSTRAP_VERSION:-1.0.1}"
# The installer reads the same variable with the same meaning, and takes the
# bundle of its version from there as well.
BASE="${MYTEL_REMOTE_RELEASES_URL:-https://github.com/mytel-one/MytelRemot/releases/download}"
BASE="${BASE%/}"
case "$BASE" in */v"$VERSION") ;; *) BASE="$BASE/v$VERSION" ;; esac
WORK="$(mktemp -d "${TMPDIR:-/tmp}/mytel-remote-native-install.XXXXXX")"
# The directory goes when this ends, the installer included. A signal (Ctrl-C)
# reaches the installer as well; it is waited for, then everything is removed.
trap 'rm -rf "$WORK"' EXIT
trap ':' HUP INT TERM
chmod 700 "$WORK"

fail() { printf 'ERROR: %s\n' "$*" >&2; exit "${2:-1}"; }

fetch() {
    if command -v curl >/dev/null; then
        curl -fsSL --retry 3 --connect-timeout 20 -o "$2" "$1"
    elif command -v wget >/dev/null; then
        wget -q --timeout=60 -O "$2" "$1"
    else
        fail "neither curl nor wget is installed; install one of them (apt-get install curl)." 10
    fi
}

command -v sha256sum >/dev/null 2>&1 || fail "sha256sum is needed to check the download (coreutils)." 11
command -v bash >/dev/null 2>&1 || fail "bash is needed by the installer." 4

fetch "$BASE/install-native.sh" "$WORK/install-native.sh" || fail "could not download the installer from $BASE/install-native.sh. Check the address and the network." 10
fetch "$BASE/install-native.sha256" "$WORK/install-native.sha256" || fail "could not download the checksum from $BASE/install-native.sha256. Check the address and the network." 10

expected="$(awk 'NR == 1 { print $1 }' "$WORK/install-native.sha256")"
actual="$(sha256sum "$WORK/install-native.sh" | awk '{ print $1 }')"
[ -n "$expected" ] && [ "$expected" = "$actual" ] \
    || fail "the installer does not match the checksum published with it ($actual, expected ${expected:-nothing}). Nothing was run; take both files again from $BASE." 11

# The installer checks its own checksum again before it starts, so that what
# was verified here is what runs. (It is started, not exec'd: the directory
# made above is removed when it has ended.) The version is named to it as
# well: what is installed is the version this script was taken from, whatever
# the installer names by default.
MYTEL_REMOTE_INSTALL_SHA256="$actual"
export MYTEL_REMOTE_INSTALL_SHA256
bash "$WORK/install-native.sh" --version "$VERSION" "$@"
