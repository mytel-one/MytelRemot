#!/usr/bin/env bash
# Generate every platform icon of MyTel Remote from the SVG masters in branding/.
#
# Needs ImageMagick 7 (`magick` with SVG, PNG and ICO support) and python3. The reference run
# is the pinned container, started from the repository root in WSL or Linux:
#   docker run --rm -v "$PWD:/repo" -w /repo --entrypoint bash \
#     dpokidov/imagemagick@sha256:bbedfd383b2b68d9588c9542ae59db7567baeddec18b5c5a7d3dbb7a17fcf7fb \
#     clients/mytel-remote/icons/generate-icons.sh
#
# The output tree mirrors the paths of the RustDesk source tree: apply.sh copies it over a
# patched checkout (the patch series deletes the upstream artwork at the same paths).
#   branding/product-icon.svg          application icons, splash images, UI icon
#   branding/product-icon-small.svg    the same mark reduced to ring and pointer: 32 px or less
#   branding/tray-icon-mono.svg        macOS tray template, Android adaptive-icon foreground, notification icon
#   branding/png/lockup-*-2x.png       home-page logo of the client, one for each theme
#
# The masters are written by branding/tools/build.py from the official MyTel emblem. This script
# draws them with ImageMagick's own SVG renderer, which fills shapes and draws no stroke.
#
# Usage: generate-icons.sh [--repo DIR] [--out DIR] [--check]
#   --repo   directory that holds branding/ (default: three levels above this script)
#   --out    output directory (default: <repo>/clients/mytel-remote/icons/out)
#   --check  regenerate into a temporary directory and compare with --out byte for byte
set -euo pipefail

SCRIPT_DIR=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
REPO=$(cd "$SCRIPT_DIR/../../.." && pwd)
OUT=$REPO/clients/mytel-remote/icons/out
CHECK=0
while [ $# -gt 0 ]; do
  case $1 in
    --repo) REPO=$(cd "$2" && pwd); shift 2 ;;
    --out) OUT=$2; shift 2 ;;
    --check) CHECK=1; shift ;;
    *) echo "generate-icons.sh: unknown argument: $1" >&2; exit 2 ;;
  esac
done
command -v magick >/dev/null || {
  echo "generate-icons.sh: ImageMagick 7 (magick) is required; use the pinned container" >&2
  exit 1
}
[ -f "$REPO/branding/product-icon.svg" ] && [ -f "$REPO/branding/product-icon-small.svg" ] \
  && [ -f "$REPO/branding/tray-icon-mono.svg" ] && [ -f "$REPO/branding/png/lockup-light-2x.png" ] \
  && [ -f "$REPO/branding/png/lockup-dark-2x.png" ] || {
  echo "generate-icons.sh: SVG masters or lock-ups not found under $REPO/branding (run branding/tools/build.sh)" >&2
  exit 1
}

# Background colour of the artwork: the tile of product-icon.svg.
TILE=$(sed -n 's/.*id="tile"[^>]*fill="\(#[0-9A-Fa-f]\{6\}\)".*/\1/p' "$REPO/branding/product-icon.svg")
[ -n "$TILE" ] || { echo "generate-icons.sh: no element id=\"tile\" with a fill in product-icon.svg" >&2; exit 1; }

# No metadata and 8 bits per channel in the PNGs, so that two runs give identical small files.
PNG=(-strip -define png:include-chunk=none -define png:bit-depth=8)

T=$(mktemp -d)
trap 'rm -rf "$T"' EXIT
O=$T/out
RES=$O/res
AND=$O/flutter/android/app/src/main/res
IOS=$O/flutter/ios/Runner/Assets.xcassets
mkdir -p "$RES" "$AND/values" "$O/flutter/assets" "$O/flutter/macos/Runner" \
  "$O/flutter/windows/runner/resources" "$IOS/AppIcon.appiconset" "$IOS/LaunchImage.imageset"
for dpi in mdpi hdpi xhdpi xxhdpi xxxhdpi; do mkdir -p "$AND/mipmap-$dpi"; done

# Rasterise the masters at four times their size; everything is reduced from these. The SVG
# renderer scales the canvas with the density, so the result is fitted to exactly 4096 px.
magick -background none -density 384 "$REPO/branding/product-icon.svg" -resize '4096x4096!' -define png:bit-depth=8 PNG32:"$T/icon.png"
magick -background none -density 384 "$REPO/branding/product-icon-small.svg" -resize '4096x4096!' -define png:bit-depth=8 PNG32:"$T/icon-small.png"
magick -background none -density 384 "$REPO/branding/tray-icon-mono.svg" -resize '2880x2880!' -define png:bit-depth=8 PNG32:"$T/mono.png"
[ "$(magick identify -format %w "$T/icon.png")" = 4096 ] || { echo "product-icon.svg did not render at 4096 px" >&2; exit 1; }
[ "$(magick identify -format %w "$T/icon-small.png")" = 4096 ] || { echo "product-icon-small.svg did not render at 4096 px" >&2; exit 1; }
[ "$(magick identify -format %w "$T/mono.png")" = 2880 ] || { echo "tray-icon-mono.svg did not render at 2880 px" >&2; exit 1; }

# Transparent images keep their natural channel layout (the mono master is grey with alpha).
ALPHA=(-colorspace sRGB)
square() { # <src> <size> <dst>: reduce a square image
  magick "$1" -resize "$2x$2" "${ALPHA[@]}" "${PNG[@]}" "$3"
}

# ---- Windows, Linux: executable icon, package icons, UI icon and logo.
square "$T/icon.png" 1024 "$RES/icon.png"
square "$T/icon.png" 1024 "$RES/mac-icon.png"
square "$T/icon-small.png" 32 "$RES/32x32.png"   # at 32 px the bars and the display blur; ring and pointer hold
for size in 64 128; do square "$T/icon.png" "$size" "$RES/${size}x$size.png"; done
square "$T/icon.png" 256 "$RES/128x128@2x.png"
# The Windows icon carries its own frames: the reduced mark up to 32 px, the full one from 40 px.
magick \( "$T/icon-small.png" -resize 16x16 \) \( "$T/icon-small.png" -resize 20x20 \) \
  \( "$T/icon-small.png" -resize 24x24 \) \( "$T/icon-small.png" -resize 32x32 \) \
  \( "$T/icon.png" -resize 40x40 \) \( "$T/icon.png" -resize 48x48 \) \( "$T/icon.png" -resize 64x64 \) \
  \( "$T/icon.png" -resize 96x96 \) \( "$T/icon.png" -resize 128x128 \) \
  \( "$T/icon.png" -resize 256x256 \) "$RES/icon.ico"
cp "$RES/icon.ico" "$O/flutter/windows/runner/resources/app_icon.ico"
cp "$REPO/branding/product-icon.svg" "$RES/scalable.svg"
cp "$REPO/branding/product-icon.svg" "$O/flutter/assets/icon.svg"
square "$T/icon.png" 256 "$O/flutter/assets/icon.png"
# Home-page logo of the client, shown in a 300x60 logical box: the lock-ups that
# branding/tools/build.py renders (branding/png), at four times that height. The
# client shows the one of its theme; logo.png is the fallback and the dark one.
for variant in light dark; do
  magick "$REPO/branding/png/lockup-$variant-2x.png" -resize x240 "${ALPHA[@]}" "${PNG[@]}" \
    "$O/flutter/assets/logo_$variant.png"
done
cp "$O/flutter/assets/logo_dark.png" "$O/flutter/assets/logo.png"

# ---- Tray: the reduced mark on Windows and Linux, a template image on macOS.
magick "$T/icon-small.png" -resize 32x32 -colorspace sRGB -depth 8 "$RES/tray-icon.ico"
square "$T/mono.png" 60 "$RES/mac-tray-dark-x2.png"
square "$T/mono.png" 60 "$RES/mac-tray-light-x2.png"

# ---- macOS: the artwork inset on a transparent canvas, as the platform guidelines ask.
magick "$T/icon.png" -resize 824x824 "$T/tile.png"
magick -size 824x824 xc:none -draw 'roundrectangle 0,0 823,823 185,185' "$T/mask.png"
magick "$T/tile.png" "$T/mask.png" -alpha off -compose CopyOpacity -composite \
  -background none -gravity center -extent 1024x1024 PNG32:"$T/mac.png"
mkdir -p "$T/mac"
for size in 32 64 128 256 512 1024; do square "$T/mac.png" "$size" "$T/mac/$size.png"; done
python3 - "$T/mac" "$O/flutter/macos/Runner/AppIcon.icns" <<'PY'
# An .icns file is a header and a list of elements, each a 4-byte type, a big-endian length
# that includes the 8 header bytes, and PNG data for the icon size the type stands for.
import struct
import sys

src, dst = sys.argv[1], sys.argv[2]
# (element type, pixel size): 16..256 px at 1x and 2x, 512 and 1024 px.
ELEMENTS = [("ic07", 128), ("ic08", 256), ("ic09", 512), ("ic10", 1024),
            ("ic11", 32), ("ic12", 64), ("ic13", 256), ("ic14", 512)]
body = b""
for kind, size in ELEMENTS:
    with open("%s/%d.png" % (src, size), "rb") as handle:
        data = handle.read()
    assert data[:8] == b"\x89PNG\r\n\x1a\n", "not a PNG: %d" % size
    body += kind.encode("ascii") + struct.pack(">I", len(data) + 8) + data
with open(dst, "wb") as handle:
    handle.write(b"icns" + struct.pack(">I", len(body) + 8) + body)
PY

# ---- iOS: opaque icons (the store rejects an alpha channel) and the launch image.
ios_icon() { # <pixels> <name>
  magick "$T/icon.png" -resize "$1x$1" -background "$TILE" -alpha remove -alpha off \
    -colorspace sRGB -type TrueColor "${PNG[@]}" "$IOS/AppIcon.appiconset/Icon-App-$2.png"
}
ios_icon 20 20x20@1x; ios_icon 40 20x20@2x; ios_icon 60 20x20@3x
ios_icon 29 29x29@1x; ios_icon 58 29x29@2x; ios_icon 87 29x29@3x
ios_icon 40 40x40@1x; ios_icon 80 40x40@2x; ios_icon 120 40x40@3x
ios_icon 120 60x60@2x; ios_icon 180 60x60@3x
ios_icon 76 76x76@1x; ios_icon 152 76x76@2x; ios_icon 167 83.5x83.5@2x
ios_icon 1024 1024x1024@1x
# The storyboard gives the launch image a 168x185 point box.
magick "$T/icon.png" -resize 168x168 -background none -gravity center -extent 168x185 \
  "${ALPHA[@]}" "${PNG[@]}" "$IOS/LaunchImage.imageset/LaunchImage.png"
magick "$T/icon.png" -resize 336x336 -background none -gravity center -extent 336x370 \
  "${ALPHA[@]}" "${PNG[@]}" "$IOS/LaunchImage.imageset/LaunchImage@2x.png"
magick "$T/icon.png" -resize 504x504 -background none -gravity center -extent 504x555 \
  "${ALPHA[@]}" "${PNG[@]}" "$IOS/LaunchImage.imageset/LaunchImage@3x.png"

# ---- Android: launcher, adaptive icon, notification icon and splash image.
magick "$T/icon.png" -resize 1024x1024 \
  \( +clone -alpha extract -draw 'fill black polygon 0,0 0,1024 1024,1024 1024,0 fill white circle 512,512 512,0' \) \
  -alpha off -compose CopyOpacity -composite "${ALPHA[@]}" "${PNG[@]}" "$T/round.png"
densities=(mdpi:1 hdpi:1.5 xhdpi:2 xxhdpi:3 xxxhdpi:4)
for entry in "${densities[@]}"; do
  dpi=${entry%%:*}; d=${entry##*:}
  dir=$AND/mipmap-$dpi
  px() { python3 -c "import sys; print(round($1 * $d))"; } # pixels for a size in dp
  square "$T/icon.png" "$(px 48)" "$dir/ic_launcher.png"
  square "$T/round.png" "$(px 48)" "$dir/ic_launcher_round.png"
  # Adaptive icons mask a 108dp canvas to at least a circle of 66dp: the glyph gets 54dp.
  square "$T/mono.png" "$(px 54)" "$T/foreground.png"
  magick -size "$(px 108)x$(px 108)" xc:none "$T/foreground.png" -gravity center -compose Over \
    -composite "${ALPHA[@]}" "${PNG[@]}" "$dir/ic_launcher_foreground.png"
  square "$T/mono.png" "$(px 24)" "$dir/ic_stat_logo.png"
  # Splash image of launch_background.xml, centred on the window background.
  square "$T/icon.png" "$(px 144)" "$dir/launch_image.png"
done
cat >"$AND/values/ic_launcher_background.xml" <<XML
<?xml version="1.0" encoding="utf-8"?>
<resources>
    <color name="ic_launcher_background">$TILE</color>
</resources>
XML

# ---- Write the output tree. The manifest lists what apply.sh copies into a checkout.
printf '%s\n' "Generated from branding/*.svg by clients/mytel-remote/icons/generate-icons.sh. Do not edit." >"$O/.generated"
(cd "$O" && find . -type f ! -name MANIFEST.txt ! -name .generated | LC_ALL=C sort) >"$O/MANIFEST.txt"
if [ "$CHECK" = 1 ]; then
  if diff -r "$O" "$OUT" >/dev/null; then
    echo "icons/out matches the masters ($(($(wc -l <"$O/MANIFEST.txt") - 1)) files)"
  else
    echo "icons/out differs from the masters: run generate-icons.sh and commit its output" >&2
    diff -rq "$O" "$OUT" >&2
    exit 1
  fi
else
  if [ -e "$OUT" ] && [ ! -f "$OUT/.generated" ] && [ -n "$(ls -A "$OUT")" ]; then
    echo "generate-icons.sh: refusing to replace $OUT: it is not a previous output of this script" >&2
    exit 1
  fi
  rm -rf "$OUT"
  mkdir -p "$(dirname "$OUT")"
  cp -a "$O" "$OUT"
  echo "wrote $(($(wc -l <"$OUT/MANIFEST.txt") - 1)) icon files to $OUT"
fi
