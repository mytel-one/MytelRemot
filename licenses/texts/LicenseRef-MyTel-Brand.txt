# Asset licences — MyTel Remote brand package

Every file under `branding/`, the brand images the console ships and the font
files added by this package, with where it came from and under what terms it is
used. "Build-time only" means the thing is never distributed with the product.

## 1. MyTel marks (emblem, wordmark, product marks)

| File | What it is |
|---|---|
| `branding/official/00-mytel-elementor-logo-icon.svg` | The MyTel header emblem, copied unchanged from the inline SVG of `https://mytel.one/` (captured 2026-12-09; line endings normalised to LF by git). Reference only; the build reads it. |
| `branding/official/09-mytel-hero-svg.svg` | The MyTel hero lock-up from the same page, same treatment. Reference only. |
| `branding/svg/mytel-remote-emblem.svg` | The official emblem, unchanged, cropped view box. |
| `branding/svg/mytel-remote-lockup-dark.svg`, `-light.svg` | Emblem plus the typeset product name, for dark and for light surfaces. |
| `branding/svg/mytel-remote-icon.svg`, `-small.svg`, `-square.svg` | App-icon masters (rounded tile, tab-icon tile, square tile). |
| `branding/svg/mytel-remote-icon-foreground.svg`, `-monochrome.svg`, `-background.svg` | Android adaptive-icon layers. |
| `branding/png/**` | Rasters of the masters above. |
| `upstream/cortendesk/public/favicon.ico`, `upstream/cortendesk/public/assets/images/brand/**` | The copies the console serves. |

- The MyTel name, emblem and wordmark are brand assets of **MyTel.one**. They are
  used here with the brand owner's agreement, for the MyTel Remote product.
- They are **not** covered by the repository's AGPL-3.0 licence. Anyone
  redistributing a modified build under another name must replace them with
  their own marks and must not use the MyTel marks to promote that build.
- Nothing in the marks is redrawn. `branding/tools/build.py` copies every path,
  stroke width, colour and gradient stop from `branding/official/`; the square
  icons only leave out whole bars of the emblem. Rebuild with
  `branding/tools/build.sh` and compare: the output is deterministic.
- The product name is typeset from the Estedad font (next section) and stored
  as outlines. Under the SIL OFL, images and documents made with a font are not
  subject to the font licence, so the lock-ups carry no font obligation.

## 2. Fonts shipped in the console

All three are under the **SIL Open Font License, Version 1.1**: free to use,
bundle, subset and embed in the software, including commercially. Each folder
holds the licence text beside the font files.

| Font | File | Copyright | Where the file came from |
|---|---|---|---|
| Estedad variable (v8.5) | `upstream/cortendesk/public/assets/fonts/estedad/Estedad-VF.woff2` | Copyright 2022 The Estedad Project Authors (https://github.com/aminabedi68/Estedad) — the font's own name table says 2026 | `https://mytel.one/wp-content/uploads/mytel-fonts/estedad-step158/` (the copy the MyTel.one site serves), with its `OFL.txt` |
| Roboto variable, Latin subset (v3.015) | `upstream/cortendesk/public/assets/fonts/roboto/Roboto-VF-latin.woff2` | Copyright 2011 The Roboto Project Authors (https://github.com/googlefonts/roboto-classic) | `https://mytel.one/wp-content/uploads/mytel-fonts/roboto-roboto-slab-v33/Roboto-latin-variable-f14.woff2` (the copy the MyTel.one site serves). It carries no licence file; `OFL.txt` is the upstream text from https://github.com/google/fonts/tree/main/ofl/roboto |
| Vazirmatn (v33.003) | `upstream/cortendesk/public/assets/fonts/vazirmatn/**` | Copyright 2015 The Vazirmatn Project Authors (https://github.com/rastikerdar/vazirmatn) | Added by the Persian-localization package, not by this one; `mytel-fonts.css` refers to it |

- The binaries were not hash-compared with the upstream repositories; they are
  the files the MyTel.one site serves.
- The Roboto file is a Latin-only subset. Persian text never uses it: the
  style sheets put Vazirmatn first for Persian, and the browser falls back to
  it per character for Persian inside an English page.
- The OFL forbids selling a font by itself and using a Reserved Font Name for
  a modified font. Neither happens here; the files are unmodified.

## 3. Tools used to build the rasters (build-time only, not distributed)

| Tool | Version used | Licence |
|---|---|---|
| librsvg (`rsvg-convert`) | 2.58.5 | LGPL-2.1-or-later |
| ImageMagick | 7.1.1 | ImageMagick License (permissive, Apache-2.0-like) |
| FontTools | 4.66.1 | MIT |
| Brotli (python module) | 1.2.0 | MIT |
| uharfbuzz / HarfBuzz | 0.57.0 / 15.0.0 | MIT / old-MIT ("MIT") |

They run inside the container described by `branding/tools/Dockerfile`
(`python:3.12-alpine` plus Alpine packages) and produce the PNG and ICO files.
