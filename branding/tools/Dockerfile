# Toolchain for rebuilding the MyTel Remote brand rasters (branding/tools/build.sh).
# Nothing here ships with the product: it only turns the SVG masters under
# branding/svg into PNG / ICO files with free, open-source tools.
#
#   librsvg (rsvg-convert)  SVG -> PNG        (LGPL-2.1-or-later, binary only used at build time)
#   ImageMagick             PNG -> multi-size ICO  (ImageMagick License, Apache-2.0-like)
#   FontTools + Brotli      reads the OFL font files to outline the wordmark  (MIT / MIT)
#   uharfbuzz               shapes the wordmark (kerning) before outlining   (MIT, HarfBuzz old-MIT)
FROM python:3.12-alpine

RUN apk add --no-cache rsvg-convert imagemagick \
    && pip install --no-cache-dir "fonttools==4.66.1" "brotli==1.2.0" "uharfbuzz==0.57.0"
