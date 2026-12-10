#!/usr/bin/env bash
# Turn a pristine RustDesk 1.5.5 checkout into the source tree of a MyTel Remote client.
#
# Usage: apply.sh --repo DIR --edition universal|official [--conf FILE] [--version X.Y.Z]
#                 [--build-number N] [--env-out FILE]
#   --repo          checkout of https://github.com/rustdesk/rustdesk: clean, at the commit that
#                   tag 1.5.5 points to (checked below), with libs/hbb_common initialised at
#                   its pinned commit
#   --conf          configuration file (default: editions.conf next to this script)
#   --version       product version, instead of the configured one
#   --build-number  build number, instead of the configured one
#   --env-out       where to write the build environment as KEY=VALUE lines, the format of
#                   GITHUB_ENV (default: <repo>/mytel-remote-build-env.sh)
#
# In order: validate the edition, check the checkout, apply the patch series of
# libs/hbb_common and then of the repository, copy the artwork, set the product version and
# write the build environment. The variables of that file MUST be exported for every cargo or
# flutter build (in a shell: set -a; . mytel-remote-build-env.sh; set +a). The server defaults
# are compiled in from them, and a build without them stops with an error.
set -euo pipefail

HERE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
REPO=; EDITION=; CONF=$HERE/editions.conf; VERSION=; BUILD_NUMBER=; ENV_OUT=
while [ $# -gt 0 ]; do
  case $1 in
    --repo) REPO=$2; shift 2 ;;
    --edition) EDITION=$2; shift 2 ;;
    --conf) CONF=$2; shift 2 ;;
    --version) VERSION=$2; shift 2 ;;
    --build-number) BUILD_NUMBER=$2; shift 2 ;;
    --env-out) ENV_OUT=$2; shift 2 ;;
    *) echo "apply.sh: unknown argument: $1" >&2; exit 2 ;;
  esac
done

# Upstream identities: apply.sh refuses any other source.
RUSTDESK_COMMIT=c8fcee54fa301850cbe22190e0c2dc38ba4f67bf # tag 1.5.5
HBB_COMMON_COMMIT=4aa4ed26519b15ede45ca3fa5b955c687b4cd3ae

die() { echo "apply.sh: $*" >&2; exit 1; }

# ---- 1. Configuration of the edition.
ENV_LINES=$(bash "$HERE/validate-edition.sh" --edition "$EDITION" --conf "$CONF" \
  ${VERSION:+--version "$VERSION"} ${BUILD_NUMBER:+--build-number "$BUILD_NUMBER"} --print-env)
get() { printf '%s\n' "$ENV_LINES" | sed -n "s/^$1=//p"; }
PRODUCT_VERSION=$(get MYTEL_PRODUCT_VERSION)
BUILD_NUMBER=$(get MYTEL_BUILD_NUMBER)

# ---- 2. The checkout.
[ -n "$REPO" ] || die "--repo is required"
[ -d "$REPO/libs/hbb_common" ] || die "$REPO is not a RustDesk checkout (no libs/hbb_common)"
REPO=$(cd "$REPO" && pwd -P)
git -C "$REPO" rev-parse --git-dir >/dev/null 2>&1 || die "$REPO is not a git checkout"
[ -z "$(git -C "$REPO" rev-parse --show-prefix)" ] || die "$REPO is not the top of the checkout"
head=$(git -C "$REPO" rev-parse HEAD)
[ "$head" = "$RUSTDESK_COMMIT" ] || die "checkout is at $head, expected $RUSTDESK_COMMIT (tag 1.5.5)"
[ -z "$(git -C "$REPO" status --porcelain --untracked-files=no)" ] || die "the checkout has local modifications; use a fresh checkout"
[ -e "$REPO/libs/hbb_common/.git" ] || die "libs/hbb_common is not initialised; run: git submodule update --init libs/hbb_common"
sub=$(git -C "$REPO/libs/hbb_common" rev-parse HEAD)
[ "$sub" = "$HBB_COMMON_COMMIT" ] || die "libs/hbb_common is at $sub, expected $HBB_COMMON_COMMIT"
[ -z "$(git -C "$REPO/libs/hbb_common" status --porcelain --untracked-files=no)" ] || die "libs/hbb_common has local modifications; use a fresh checkout"

# ---- 3. Patch series.
apply_series() { # <directory with *.patch> <repository>
  local patches=("$1"/*.patch) repository=$2
  git -C "$repository" apply --check --whitespace=nowarn "${patches[@]}"
  git -C "$repository" apply --whitespace=nowarn "${patches[@]}"
}
apply_series "$HERE/patches/hbb_common" "$REPO/libs/hbb_common"
apply_series "$HERE/patches/rustdesk" "$REPO"

# ---- 4. Artwork, in the paths that the patch series freed.
ICONS=$HERE/icons/out
[ -f "$ICONS/MANIFEST.txt" ] || die "icon tree not found in $ICONS"
missing=0
while IFS= read -r path; do
  [ -f "$ICONS/$path" ] || { echo "apply.sh: the icon tree lacks $path" >&2; missing=1; }
done <"$ICONS/MANIFEST.txt"
[ "$missing" = 0 ] || die "run clients/mytel-remote/icons/generate-icons.sh"
(cd "$ICONS" && tar -cf - --exclude=.generated --exclude=MANIFEST.txt .) | (cd "$REPO" && tar -xf -)

# ---- 5. Product version where the UI and the packages read it.
version_line() { # <file> <old line without its end> <new line without its end>
  local count
  count=$(grep -cF -- "$2" "$1") || true
  [ "$count" = 1 ] || die "$1: expected one line '$2', found $count"
  # The line end is kept where the awk keeps it (Linux, macOS). The awk of Git for Windows
  # reads a text file without its carriage returns, so there the edited file gets LF line
  # endings, which cargo and Flutter read the same.
  awk -v old="$2" -v new="$3" '
    index($0, old) == 1 { print new substr($0, length(old) + 1); next }
    { print }' "$1" >"$1.mytel-new"
  mv "$1.mytel-new" "$1"
}
version_line "$REPO/flutter/lib/mytel/brand.dart" "const String kMytelProductVersion = '0.0.0';" \
  "const String kMytelProductVersion = '$PRODUCT_VERSION';"
version_line "$REPO/flutter/pubspec.yaml" 'version: 1.5.5+73' "version: $PRODUCT_VERSION+$BUILD_NUMBER"
# The portable packer is a program of its own, and its crate version is the file version that
# Windows shows for the portable executable. It is a leaf of the workspace, so nothing depends
# on the number; the lock file of the workspace has to agree with it, because every build here
# is --locked.
lock_version_line() { # <file> <name line without its end> <old line without its end> <new line without its end>
  # Cargo.lock has the version of a package on the line after its name; the same version
  # number is on many lines of the file. Line ends as in version_line.
  local count
  count=$(awk -v name="$2" -v old="$3" '
    { line = $0; sub(/\r$/, "", line) }
    line == name { after_name = 1; next }
    after_name { if (line == old) found++ ; after_name = 0 }
    END { print found + 0 }' "$1")
  [ "$count" = 1 ] || die "$1: expected one line '$3' after '$2', found $count"
  awk -v name="$2" -v old="$3" -v new="$4" '
    { line = $0; sub(/\r$/, "", line) }
    line == name { after_name = 1; print; next }
    after_name { after_name = 0; if (line == old) { print new substr($0, length(line) + 1); next } }
    { print }' "$1" >"$1.mytel-new"
  mv "$1.mytel-new" "$1"
}
version_line "$REPO/libs/portable/Cargo.toml" 'version = "1.5.5"' "version = \"$PRODUCT_VERSION\""
lock_version_line "$REPO/Cargo.lock" 'name = "rustdesk-portable-packer"' 'version = "1.5.5"' "version = \"$PRODUCT_VERSION\""

# ---- 6. The build environment.
ENV_OUT=${ENV_OUT:-$REPO/mytel-remote-build-env.sh}
printf '%s\n' "$ENV_LINES" >"$ENV_OUT"
echo "MyTel Remote $PRODUCT_VERSION ($EDITION edition) prepared in $REPO"
echo "Build environment written to $ENV_OUT; export it before every build: set -a; . \"$ENV_OUT\"; set +a"
