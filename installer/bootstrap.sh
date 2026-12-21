#!/bin/sh
# MyTel Remote — bootstrap: the one command that installs the product.
#
#   curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.4/bootstrap.sh | sh
#
# It downloads the quick installer and the checksum published with it, checks
# that the installer matches the checksum, and runs it. Everything the
# installer needs beyond that comes out of the image it installs.
#
# Options are passed on to the installer:
#
#   curl -fsSL .../bootstrap.sh | sh -s -- --yes --domain remote.example.com
#
# How it is meant to be trusted: this script pins the version by the address
# it is fetched from, and both files come from that same release over HTTPS.
# The checksum protects against an incomplete or damaged download; it is not
# a signature. To check authenticity, compare the checksum with the one in
# the release notes, or download both files and verify by hand:
#
#   curl -fsSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.4/install.sh
#   curl -fsSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.4/install.sha256
#   sha256sum --check install.sha256
#   bash install.sh --help
#
# Environment: MYTEL_REMOTE_BOOTSTRAP_VERSION installs another version,
# MYTEL_REMOTE_RELEASES_URL takes the files from another place: the address in
# place of https://github.com/mytel-one/MytelRemot/releases/download (the
# folder of the version is appended to it, as the other bootstrap appends it),
# or the address of a folder that holds the files of this version itself. A
# file is taken from the first of the two where it is.

set -eu

VERSION="${MYTEL_REMOTE_BOOTSTRAP_VERSION:-1.0.4}"
GIVEN="${MYTEL_REMOTE_RELEASES_URL:-https://github.com/mytel-one/MytelRemot/releases/download}"
GIVEN="${GIVEN%/}"
BASE="$GIVEN/v$VERSION"
WORK="$(mktemp -d "${TMPDIR:-/tmp}/mytel-remote-install.XXXXXX")"
# The directory goes when this ends, the installer included. A signal (Ctrl-C)
# reaches the installer as well; it is waited for, then everything is removed.
trap 'rm -rf "$WORK"' EXIT
trap ':' HUP INT TERM
chmod 700 "$WORK"

fail() { printf 'ERROR: %s\n' "$*" >&2; exit "${2:-1}"; }

fetch() {
    if command -v curl >/dev/null 2>&1; then
        curl -fsSL --retry 3 --connect-timeout 20 -o "$2" "$1"
    elif command -v wget >/dev/null 2>&1; then
        wget -q --timeout=60 -O "$2" "$1"
    else
        fail "neither curl nor wget is installed; install one of them (apt-get install curl)." 10
    fi
}

command -v sha256sum >/dev/null 2>&1 || fail "sha256sum is needed to check the download (coreutils)." 11
command -v bash >/dev/null 2>&1 || fail "bash is needed by the installer." 4

# A file is taken from the folder of the version under the folder that was
# given, and, when it is not there, from that folder itself.
fetch_from() {
    fetch "$BASE/$1" "$WORK/$1" 2>/dev/null && return 0
    fetch "$GIVEN/$1" "$WORK/$1"
}
fetch_from install.sh || fail "could not download the installer, neither from $BASE/install.sh nor from $GIVEN/install.sh. Check the address and the network." 10
fetch_from install.sha256 || fail "could not download the checksum, neither from $BASE/install.sha256 nor from $GIVEN/install.sha256. Check the address and the network." 10

expected="$(awk 'NR == 1 { print $1 }' "$WORK/install.sha256")"
actual="$(sha256sum "$WORK/install.sh" | awk '{ print $1 }')"
[ -n "$expected" ] && [ "$expected" = "$actual" ] \
    || fail "the installer does not match the checksum published with it ($actual, expected ${expected:-nothing}). Nothing was run; take both files again from $BASE, or from $GIVEN." 11

# The installer checks its own checksum again before it starts, so that what
# was verified here is what runs. (It is started, not exec'd: the directory
# made above is removed when it has ended.)
MYTEL_REMOTE_INSTALL_SHA256="$actual"
export MYTEL_REMOTE_INSTALL_SHA256
bash "$WORK/install.sh" "$@"
