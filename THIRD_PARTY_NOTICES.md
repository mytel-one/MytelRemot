# Third-party notices

Notices for everything MyTel Remote is built from and ships, in the order of a distribution. They
are written from the source trees and the registries; where no copyright line is stated, it says so
rather than inventing one. This is an engineering reading of the licences, not legal advice; have
counsel review it before the first distribution.

- What is distributed under which licence, and the obligations: `docs/LICENSING.md`.
- Every component with its version, licence and copyright line: `licenses/INVENTORY.md`
  (machine-readable: `licenses/inventory.json`), checked by `scripts/ci/license-inventory.sh`.
- Full licence texts to bundle with a release: `licenses/texts/`.
- The native clients have a list of their own since 2026-12-11: `licenses/NATIVE_CLIENT.md`
  (machine-readable: `licenses/native-client.json`). Section 9 says what is still open for them.

## 1. MyTel Remote

MyTel Remote is free software under the **GNU Affero General Public License, version 3**
(`LICENSE` at the root of this repository; SPDX `AGPL-3.0-only`). Copyright: not stated in the tree.
The MyTel marks (section 10) are not covered by that licence.

It is a modified build on three open-source projects, all under the same licence. MyTel Remote
claims no exclusive right in their code, and the names CortenDesk, RustDesk and their marks are
used only to state where the code comes from.

## 2. Console: CortenDesk

- Project: CortenDesk, `https://github.com/marcpope/cortendesk`, release `v1.24.2` (commit
  `1c11379`), imported as the tree `upstream/cortendesk` at `v1.24.0` (commit `af723feb`, tag
`upstream/cortendesk-v1.24.0`) and brought to `v1.24.2` on 2026-12-21 (tag
`upstream/cortendesk-v1.24.2`, on the subtree commit of the release;
`docs/UPSTREAM_SYNC.md`, the console section).
- Author: Marc Pope and contributors.
- Copyright: not stated in the tree. `LICENSE` is the unmodified GNU AGPL v3 and `NOTICE` carries
  no copyright line.
- Licence: AGPL-3.0-only (`composer.json`, `license` field).

Modified by MyTel Remote contributors. The modifications are the difference between the tag
of the upstream release the tree is on and the tree `upstream/cortendesk/` of the released
commit. Since the sync of 2026-12-21 that release is `v1.24.2`:

```bash
git diff --stat upstream/cortendesk-v1.24.2 <release tag> -- upstream/cortendesk
```

The same command with the tag `upstream/cortendesk-v1.24.0` gives the difference against the
release the tree was imported at; it includes the changes upstream made between the two
releases, which are not modifications of this project. `upstream/cortendesk/CHANGES.md` states
the modifications in words.

In short: the modules of MyTel Remote next to the upstream code (`app/MyTel`, `config/mytel.php`,
`config/brand.php`, `lang/*/mytel*.php`, `routes/mytel.php`, the `mytel-*.css` style sheets), the
redesigned layouts, sign-in pages and dashboard, the organization (tenancy) model with its
migrations and seeders, the security settings and headers, and the matching tests. Upstream files
were changed where those features required it (controllers, models, middleware, Livewire
components); each change is a commit of this repository with its date.

Packages (Composer). The console runs 83 packages from `upstream/cortendesk/composer.lock`; 53
further packages are development-only and are not distributed. Each runtime package is under one
of MIT (72), BSD-3-Clause (6), BSD-2-Clause (2), Apache-2.0 (1), or, for the two `nette` packages,
a choice of BSD-3-Clause, GPL-2.0-only or GPL-3.0-only, of which MyTel Remote takes BSD-3-Clause.
The lock file and Packagist state no copyright line. Composer installs every runtime package with
its own licence file under `vendor/<vendor>/<package>/`, so each package's copyright and permission
notice travels with it inside the console (82 of 82 packages had it in an image built locally on
2026-12-10). The list is in `licenses/INVENTORY.md`.

## 3. Browser client: cortendesk-webclient on CortenDesk

- Project and author: as section 2; the browser client is the folder `webclient/` of the same tree.
- Copyright: not stated in the tree.
- Licence: AGPL-3.0-only (`webclient/package.json`, `license` field).

Modified by MyTel Remote contributors: the product name is read from the console configuration
instead of being written in the source (the window title, the top bar of a session and the connect
card no longer say CortenDesk), the mark beside the name is the MyTel Remote mark
(`public/rdclient/logo.png`, written there by `branding/tools/build.py`), the line under the name in
the top bar describes the product instead of naming the upstream project, and a recorded session is
saved as `remote-session-…` instead of `cortendesk-session-…`; the built files
under `public/rdclient/` were built again from it
(`git diff upstream/cortendesk-v1.24.2 <release tag> -- upstream/cortendesk/webclient`). The
protocol definitions in `webclient/protos/` come from the RustDesk project and are AGPL-3.0
(CortenDesk's `NOTICE`).

Further modified by MyTel Remote contributors: numbers and dates are written in Persian for a
Persian reader, on the Jalali calendar (the files `app/Support/Jalali.php` of the console and
`webclient/src/jalali.ts` of the browser client). The conversion between the Gregorian and the
Jalali calendar in them is a port of the arithmetic of
[jalaali-js](https://github.com/jalaali/jalaali-js) (MIT License, Copyright (c) 2020 Behrang
Norouzinia). It is not a package of either dependency tree: the functions were ported into the
tree. The MIT text is `licenses/texts/MIT.txt`.

The client bundles seven runtime packages of `webclient/package-lock.json`. A minified bundle does
not carry their notices, so they are printed here. The 114 development packages are not distributed.

| Package | Version | Licence | Copyright notice | Where the notice is kept |
| --- | --- | --- | --- | --- |
| `@xterm/xterm` | 6.0.0 | MIT | Copyright (c) 2017-2019, The xterm.js authors (https://github.com/xtermjs/xterm.js); Copyright (c) 2014-2016, SourceLair Private Company (https://www.sourcelair.com); Copyright (c) 2012-2013, Christopher Jeffrey (https://github.com/chjj/) | this file; the bundle's notice file also carries the header lines (2014-2024 The xterm.js authors; 2012-2013 Christopher Jeffrey; 2011 Fabrice Bellard) |
| `@xterm/addon-fit` | 0.11.0 | MIT | Copyright (c) 2019, The xterm.js authors (https://github.com/xtermjs/xterm.js) | this file; the bundle's notice file carries the header lines as above |
| `jmuxer` | 2.1.1 | MIT | Copyright (c) 2018 Samir Das <cse.samir@gmail.com> | this file. The registry states no licence; the licence file is in the package itself and in its source repository |
| `libsodium-wrappers` | 0.7.16 | ISC | Copyright (c) 2015-2026; Ahmad Ben Mrad <batikhsouri at gmail dot org>; Frank Denis <j at pureftpd dot org>; Ryan Lester <ryan at cyph dot com> | this file |
| `libsodium` | 0.7.16 | ISC | Copyright (c) 2015-2026; Ahmad Ben Mrad <batikhsouri at gmail dot org>; Frank Denis <j at pureftpd dot org>; Ryan Lester <ryan at cyph dot com> | nothing of it is bundled |
| `tweetnacl` | 1.0.3 | Unlicense | none: a dedication to the public domain | none required |
| `zstddec` | 0.1.0 | MIT AND BSD-3-Clause | Copyright (c) 2020 Don McCurdy; Copyright (c) 2016-present, Yann Collet, Facebook, Inc. All rights reserved. | this file |

MIT, ISC and BSD-3-Clause texts: `licenses/texts/`.

## 4. ID server and relay server: CortenDesk Server

- Project: CortenDesk Server, `https://github.com/marcpope/cortendesk-server`, release `v1.5.1`
  (commit `a0b469ed`), imported as the tree `upstream/cortendesk-server` at the tag
  `upstream/cortendesk-server-v1.5.1`. It builds `hbbs`, `hbbr` and `cortendesk-utils`.
- It is a modified version of rustdesk-server (`https://github.com/rustdesk/rustdesk-server`),
  release 1.1.17 up to commit `a7736be` of 2026-08-07. Its `NOTICE` states: "Copyright of the
  original work belongs to its authors (Purslane Ltd. and contributors)." For CortenDesk Server
  itself no copyright line is stated in the tree; `Cargo.toml` names the author "CortenDesk".
- Licence: AGPL-3.0-only (`Cargo.toml`, `license` field).

Modified twice. CortenDesk lists its own changes, with dates, in `CHANGES.md` as the licence asks.
MyTel Remote contributors changed five files after the import: `src/relay_server.rs`,
`src/rendezvous_server.rs`, `tests/access_policy.rs`, `tests/stream_registration.rs` and the
"Unreleased" part of `CHANGES.md`, which says what and when. The diff is
`git diff upstream/cortendesk-server-v1.5.1 <release tag> -- upstream/cortendesk-server`.

Packages (Cargo). `Cargo.lock` holds 527 crates besides the tree itself, all compiled into the
servers:

- 519 from crates.io: MIT, Apache-2.0, BSD-2-Clause, BSD-3-Clause, ISC, Zlib, Unlicense (alone or
  as a choice), 19 under the Unicode License v3, 3 under the Community Data License Agreement
  Permissive 2.0 (the certificate data of `webpki-roots`; its text is
  `licenses/texts/CDLA-Permissive-2.0.txt`), and 7 under Apache-2.0 with the LLVM exception.
- 7 from git repositories of the RustDesk organisation (forks): async-speed-limit, confy,
  machine-uid, reqwest, sysinfo, tokio-socks and tokio-tungstenite, each under MIT or Apache-2.0,
  read from the `license` field of its `Cargo.toml` at the pinned commit.
- 1 without a licence statement. **Open finding.**

  `default_net` (`rustdesk-org/default_net` at commit `78f8f70cd85151a3a2c4a3230d80d5272703c02e`)
  was the second. It is gone since 2026-12-10: the patch `docker/patches/hbb_common/0001` drops
  the dependency, and `mac_address` (MIT), which was already the fallback, reads the hardware
  address. No server calls that function. The native client is to receive the same patch before
  its first release (`docs/CLIENTS.md`).

  | Crate | Where | What was found |
  | --- | --- | --- |
  | `hbb_common` (submodule `libs/hbb_common`) | `rustdesk/hbb_common` at commit `229b904508364c8997aad0fb5af57effac859f60` | No file named like a licence anywhere in the tree, no `license` or `license-file` field in `Cargo.toml` (authors "open-trade <info@opentradesolutions.com>"), and the GitHub API reports no licence for the repository (read 2026-12-10). crates.io hosts no crate of that name (asked the same day), so that tree is the only source |

  It is compiled into the servers and is distributed only as part of the AGPL-3.0 work; the
  upstream `NOTICE` says of `hbb_common` that it "is used unmodified". MyTel Remote changed it
  on 2026-12-10, with the patch `docker/patches/hbb_common/0001`: the dependency `default_net`
  is dropped and `src/fingerprint.rs` reads the hardware address with `mac_address` only.
  **The missing licence is a risk to confirm
  with the owner before anything is distributed, not a pass.** The licence check fails until the
  owner acknowledges it in `licenses/acknowledgements.json` or the crate is replaced.

Not available yet: the copyright line of each crate. Neither the lock file nor a registry states
one; it is in each crate's own licence file. The list has to be generated from the crate sources
at release time (docs/LICENSING.md).

## 5. Container image and base images

The product image is built from this repository (`docker/Dockerfile`) and carries the licence of
this repository. Its labels state the licence (`org.opencontainers.image.licenses = AGPL-3.0-only`),
the source repository and the revision it was built from.

Beside the licence text (`/app/LICENSE`), the image carries this file and the statement of
modifications of the console (`/app/THIRD_PARTY_NOTICES.md`, `/app/CONSOLE-CHANGES.md`) and the
folder `licenses/` (`/app/licenses/`), without two parts of it: the cache of registry answers,
and the dependency lists and the lock evidence of the native clients (`licenses/native-client.json`,
`licenses/NATIVE_CLIENT.md`, `licenses/native-client/`). No native client is in the image. With
the lock evidence inside it, the image scan of 2026-12-11 reported six advisories of the client's
dependencies as findings of the image; they are findings of the native client and are followed
there (`docs/LICENSING.md`, section 8, and `docs/SECURITY_AUDIT.md`).

| Image | Role | Version read on 2026-12-10 | Licence | Copyright notice |
| --- | --- | --- | --- | --- |
| `php:8.5-fpm-alpine` | base of the product image | PHP 8.5.13, Alpine 3.25.0 | PHP-3.01 | Copyright (c) 1999 - 2024 The PHP Group. All rights reserved. (`LICENSE` of php/php-src) |
| `rust:1.100-alpine` | build stage only | Rust 1.100.1 | MIT OR Apache-2.0 | Copyright (c) The Rust Project Contributors (`LICENSE-MIT`) |
| `node:24-alpine` | build stage only | Node.js 24.24.0 | MIT; it bundles components under other licences, listed in its `LICENSE` | Copyright Node.js contributors. All rights reserved. |
| `composer:2` | build stage only | Composer 2.11.3 | MIT | Copyright (c) Nils Adermann, Jordi Boggiano |
| `mariadb:11.4` | optional service | 11.4.14 | GPL-2.0-only | Copyright (c) 2008, 2026, MariaDB plc. (source header of MariaDB/server) |
| `caddy:2.11-alpine` | optional service | v2.11.9 | Apache-2.0 | not stated: the licence file carries its template line only |

Nothing of the three build stages reaches the product image. The two service images are pulled
unmodified from Docker Hub by the customer's engine and are not redistributed by MyTel Remote.

An image is an aggregate. The product image also holds Alpine Linux and its packages, each under
its own licence and each unmodified: among them GPL-licensed tools (BusyBox, `apk-tools`,
`readline`, `tar`, `gettext`) and LGPL libraries, plus what the `Dockerfile` adds (nginx, supervisor,
`icu-libs`, `gettext`, `curl`, `su-exec`). Their source is published by Alpine and the projects;
the SBOM of each release lists every package with the licence Alpine states.

## 6. Fonts

All under the **SIL Open Font License 1.1**: free to use, bundle and embed, also commercially. The
licence text sits beside each font (`OFL.txt`), the binaries carry it in their name tables, and
none of the four declares a Reserved Font Name. The files were not compared with an upstream
release by hash.

| Font | Version (name table) | Copyright notice (`OFL.txt`) |
| --- | --- | --- |
| Figtree, Latin and Latin Extended | 2.002 | Copyright 2022 The Figtree Project Authors (https://github.com/erikdkennedy/figtree) |
| Estedad variable | 8.5 | Copyright 2022 The Estedad Project Authors (https://github.com/aminabedi68/Estedad); the name table of the file says 2026 |
| Roboto variable, Latin subset | 3.015 | Copyright 2011 The Roboto Project Authors (https://github.com/googlefonts/roboto-classic) |
| Vazirmatn Regular, Medium, SemiBold, Bold | 33.003 | Copyright 2015 The Vazirmatn Project Authors (https://github.com/rastikerdar/vazirmatn) |

Text: `licenses/texts/OFL-1.1.txt`. Images made with a font (the lock-ups of the brand) are not
subject to the font licence.

## 7. Icons and libraries

The only icon library under `public/assets` and in the views; there is no Bootstrap Icons and no
content-delivery link.

| Library | Version | Licence | Copyright notice | Changes |
| --- | --- | --- | --- | --- |
| Bootstrap (CSS, bundled JavaScript) | 5.3.8 | MIT | Copyright (c) 2011-2025 The Bootstrap Authors (`LICENSE`); Copyright 2011-2025 The Bootstrap Authors (file headers) | none reported: CortenDesk's `NOTICE` names a change for `remixicon.css` only |
| ApexCharts | 3.35.4 | MIT | Copyright (c) 2018 ApexCharts (`LICENSE`); (c) 2018-2022 ApexCharts (file header) | none reported |
| Remix Icon (style sheet, fonts) | 4.8.0 | Apache-2.0 | Copyright RemixIcon.com (`remixicon.css`) | `remixicon.css`, by CortenDesk: its header says that the font-face rule lists only the two font files shipped beside it and that four brand icon class rules were removed |

`design-system/reference/bootstrap.rtl.min.css` is Bootstrap 5.3.8 (MIT, the same copyright line)
kept as reference material; the product does not serve it.

Texts: `licenses/texts/MIT.txt`, `licenses/texts/Apache-2.0.txt`.

## 8. Graphics of the upstream tree

| File | What it is | Licence |
| --- | --- | --- |
| `public/assets/images/login-bkg.jpg` | the sign-in background | AGPL-3.0-only: CortenDesk's `NOTICE` states that everything else under `public/assets/` is part of CortenDesk |

Copyright: not stated in the tree. The CortenDesk logos and the CortenDesk application icon that the
tree imported (`cortendesk-logo-dark.svg`, `cortendesk-logo-light.svg`, `cortendesk-sm.svg` and the
former `public/rdclient/logo.png`) are no longer part of MyTel Remote: the downloads page was the
last to show one, and the path the browser client and the share page load now holds the MyTel Remote
mark. The names are used only to state the origin. Inside the program, parts of the imported code
keep their names (the artisan commands, the settings, the environment variables, the backup file
names and the browser's storage keys); they name parts of the program, not the product.

## 9. Native client (MyTel Remote on RustDesk 1.5.5)

MyTel Remote is a modified build of RustDesk. The notices below have to ship with every client
package.

### RustDesk

- Project: `https://github.com/rustdesk/rustdesk`, tag `1.5.5`, commit `c8fcee54`.
- Licence: GNU Affero General Public License, version 3. The complete licence text is in the file
  `LICENCE` of the project and at `https://www.gnu.org/licenses/agpl-3.0.txt`; reproduce it in full
  in the distributed packages and on the download page.
- Copyright: not stated in the tree. `LICENCE` is the unmodified AGPL v3 and `Cargo.toml` names the
  author `rustdesk <info@rustdesk.com>`. The company behind RustDesk is Purslane Tech Pte. Ltd.,
  as its website states.
- Modified by MyTel Remote contributors: the patch series in `clients/mytel-remote/patches/`,
  also licensed under the GNU AGPL v3. The corresponding source of every build is published
  with it (`https://github.com/mytel-one/MytelRemot`).

Libraries inside the RustDesk tree:

| Library | Licence | Copyright notice in the tree |
| --- | --- | --- |
| `libs/hbb_common` (submodule, commit `4aa4ed26`) | No licence file and no `license` field at this commit; distributed as part of RustDesk under the AGPL v3. **Unverified** | none (authors "open-trade") |
| `libs/enigo` | MIT | "Copyright (c) 2017 pythoneer"; full text in `libs/enigo/LICENSE` |
| `libs/scrap` | MIT (declared in `Cargo.toml`) | none |

MIT licence text (for the MIT components above):

```text
Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

### Not yet listed

The Rust crates and the Flutter and Dart packages of the native client are listed since
2026-12-11: `licenses/NATIVE_CLIENT.md` and `licenses/native-client.json`, made from copies of
the `Cargo.lock` and `flutter/pubspec.lock` of the applied RustDesk tree
(`licenses/native-client/locks/`) by `scripts/ci/client-licence-inventory.sh`, which a job of the
`ci` workflow runs and which fails when the committed lists differ from what the tree produces.
The list gives the licence of each package as its registry states it; what it found for the
owner (crates outside the allow-list, packages that state no licence) is in `docs/LICENSING.md`,
section 8. Still open for a client release:

| Component | Where it comes from | What has to be done |
| --- | --- | --- |
| Copyright lines of the Rust crates and of the Dart packages | Neither the lock files nor the registries state one | Collect them from the source of each package before a client release |
| Libraries built by vcpkg (FFmpeg, libvpx, libaom, libopus and the rest) | `vcpkg.json` at the vcpkg commit the workflows pin | List them with their licences; FFmpeg's licence depends on the build flags |
| Flutter SDK and Dart SDK | Flutter 3.24.5 and 3.44.9, pinned in the workflows | BSD-3-Clause; add the notice |
| Custom Flutter engine for Windows x64 | `rustdesk/engine`, release `windows-x64-release.zip` | Verify the licence of the patches and publish their source, or build without it |
| AppRun inside the AppImage | AppImageCrafters/AppRun at the commit pinned in `appimage/build-apprun.sh`, with two patches | Verify the licence and add the notice |
| `create-dmg` | build tool on the macOS runner only | Not distributed; nothing to do |

### Not bundled

The upstream Windows package downloads third-party binaries whose licences were not verified.
They are not included in MyTel Remote packages: the remote printer driver
(`rustdesk_printer_driver_v4-1.4.zip`, `printer_driver_adapter.zip`), the virtual display
driver (`usbmmidd_v2.zip`) and `WindowInjection.dll`
(`rustdesk-org/RustDeskTempTopMostWindow`). Do not add any of them before its licence is
cleared and its notice is listed here.

## 10. Brand marks

The MyTel name, emblem, wordmark and the marks derived from them (`branding/`, the copies under
`public/assets/images/brand/`, `public/favicon.ico`, and the client icons) are brand assets of
**MyTel.one**. They are not covered by the AGPL-3.0 licence and carry no copyright line in the
tree. They are redistributed as part of MyTel Remote with the owner's agreement; anyone
redistributing a modified build under another name must replace them and must not use the MyTel
marks to promote that build. The terms are in `branding/LICENSES.md`.

## 11. Corresponding source and build information

Nothing has been distributed yet. For every published version, the corresponding source and the
build information are published at `https://github.com/mytel-one/MytelRemot`:

- The source at the tag `v<version>`: this repository, including the three upstream trees with
  their modifications, the patch series of the clients, the `Dockerfile`, the Compose files, the
  installer, the workflows and the lock files. GitHub offers the source archives of the tag on
  the release page, `https://github.com/mytel-one/MytelRemot/releases/tag/v<version>`.
- `build-info.json` (version, tag, source commit, image reference and digest, the locked PHP and
  npm packages), the SBOMs of the image (its packages with the licences Alpine states) and
  `SHA256SUMS`, attached to the release by the `release` workflow (`scripts/ci/release-attest.sh`).
- The image labels `org.opencontainers.image.revision`, `.created`, `.version` and `.source`.
- This file, `LICENSE` and `licenses/` in the source tree.

The About box of the console links the source of the version that is running.

## 12. Obligations under the AGPL-3.0, and their state

| Obligation | How MyTel Remote meets it | State |
| --- | --- | --- |
| Keep copyright and licence notices; mark modified versions with a notice and a date (sections 4 and 5(a)) | Upstream licence files kept in the trees; modifications stated above and recorded as dated commits: `CHANGES.md` for the servers and for the console (`upstream/cortendesk/CHANGES.md`), the patch series for the clients | Met. The product image carries this file and the statement of the console beside the licence text (`/app/THIRD_PARTY_NOTICES.md`, `/app/CONSOLE-CHANGES.md`, `/app/LICENSE`); all three were read in a running container of the official installation on 2026-12-11, the statement of the console in the image built from `ac2e144` |
| Licence the whole work under the AGPL (section 5) | `LICENSE` at the root; the patches and build scripts of the clients under the same licence | Met, except the decision on `clients/mytel-remote/` recorded in `docs/CLIENTS.md`, section 5.3 |
| Show legal notices and credit the upstream work (sections 5(d), 7) | The About box of the console: the licence, the link to the licence text, the credit "Based on CortenDesk, © <year> Marc Pope and contributors.", the source links | Met for administrators. **Open:** signed-in users without settings access and the guest pages show no notice or source link |
| Give recipients a copy of the licence with the program (sections 4, 6) | `LICENSE` in the source tree; `/app/LICENSE` in the image; `licenses/texts/AGPL-3.0-only.txt` | Met for the image. **Open:** the client packages (docs/CLIENTS.md, section 5.1) |
| Offer the Corresponding Source with the object code (section 6) | Section 11: the tag, the release page and its build information; the image labels | Mechanism in place; to be done for the first release |
| Offer the source to users of the network service (section 13) | The About box links the release of the running version | Met for administrators; same open point as the legal notices |
| Pass on the notices of the other licences (MIT, BSD, ISC, Apache-2.0, OFL, Unicode, CDLA) | Composer packages carry their files; the browser client's packages are listed above; the fonts, the icon set and the libraries keep their licence files; the licence texts are in `licenses/texts/` | **Open:** the copyright lines of the 528 crates of the servers |
| No rights in upstream names and marks (section 7) | Names used only to state the origin; the upstream logos and icon are not shipped (section 8) | Met |

These points stay open until the change that closes them is on the default branch: `docs/LICENSING.md`
lists them with their owner.
