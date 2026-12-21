# Licensing

What MyTel Remote distributes under which licence, what that obliges, and how the licence
inventory is kept true. The notices themselves are in `THIRD_PARTY_NOTICES.md`; the list of every
component is in `licenses/INVENTORY.md`. This is an engineering reading of the licences, not legal
advice.

Last updated: 2026-12-11 (no release is published; since 2026-12-11 the official service runs a
pre-release build on the public name of the product, on the owner's own installation). Until
2026-12-11 this line read "nothing released, nothing deployed".

## 1. What is distributed under which licence

| What | Licence | Notes |
| --- | --- | --- |
| MyTel Remote: the repository, the product image, the installer | AGPL-3.0-only (`LICENSE`) | A modified build on three AGPL projects: CortenDesk (console and browser client), CortenDesk Server (ID and relay servers, a fork of rustdesk-server), RustDesk (native clients) |
| Console: 83 Composer packages | MIT, BSD-2-Clause, BSD-3-Clause, Apache-2.0; `nette/schema` and `nette/utils` as a choice, of which BSD-3-Clause is taken | Composer installs each with its own licence file under `vendor/` |
| Browser client: 7 npm packages bundled | MIT, ISC, Unlicense, MIT AND BSD-3-Clause | Their copyright lines are in `THIRD_PARTY_NOTICES.md` and `licenses/packages.json` |
| ID and relay servers: 527 crates | MIT, Apache-2.0 (7 with the LLVM exception), BSD-2-Clause, BSD-3-Clause, ISC, Zlib, Unlicense, Unicode-3.0, CDLA-Permissive-2.0 | One crate states no licence at all: `hbb_common` (section 6). A second, `default_net`, was removed on 2026-12-10 |
| Product image | Its own code AGPL-3.0-only; on PHP 8.5 (PHP-3.01) and Alpine Linux | The Alpine packages keep their own licences, GPL-licensed tools among them; the release SBOM lists them |
| Optional services: `mariadb:11.4`, `caddy:2.11-alpine` | GPL-2.0-only; Apache-2.0 | Pulled unmodified by the customer's engine, never modified or redistributed by MyTel Remote |
| Fonts: Figtree, Estedad, Roboto, Vazirmatn | OFL-1.1 | Licence file beside each font; no Reserved Font Name declared |
| Bootstrap, ApexCharts | MIT | Under `public/assets/vendor`, with their licence files |
| Remix Icon | Apache-2.0 | `remixicon.css` modified by CortenDesk; its header says how |
| Graphics of the CortenDesk tree | AGPL-3.0-only | The upstream author's marks; to be replaced before a release |
| MyTel marks (`branding/` and its copies) | Not under the AGPL: brand assets of MyTel.one | `branding/LICENSES.md` |
| Native clients: 1028 Rust crates, 213 Flutter and Dart packages | RustDesk 1.5.5, AGPL-3.0, with the patch series. The third-party crates rely on 11 licences: MIT 799, Apache-2.0 121, Apache-2.0 with the LLVM exception 13, BSD-3-Clause 23, Zlib 11, Unlicense 10, BSD-2-Clause 10, ISC 9, MPL-2.0 4, CDLA-Permissive-2.0 3, CC0-1.0 2. One crate is under GPL-3.0-or-later, outside the list | `licenses/NATIVE_CLIENT.md`. Findings for the owner: 21 crates and every Dart package (section 8) |

Development-only packages are not distributed. At `d214a04` (2026-12-11, after the dependency
updates of that day, PR #3 and PR #6) the inventory holds 52 Composer and 116 npm packages of this
kind (`licenses/inventory.json`); until `8db58dd` it held 53 and 114.

## 2. Obligations, and their state

`THIRD_PARTY_NOTICES.md`, section 12, lists each obligation of the AGPL-3.0 with how it is met
and what is open. In short:

- **Met in the source tree.** The licence text at the root; the upstream licence files kept; the
  modifications stated and recorded as dated commits (`CHANGES.md` for the servers, the patch
  series for the clients); the corresponding source published with each version; the build
  information (Dockerfile, Compose files, workflows, lock files, image labels, `build-info.json`
  and SBOM of each release).
- **Met for administrators of the console.** The About box states the licence, credits the upstream
  project and author, and links the release of the running version (its corresponding source), the
  repository, the releases and the licence text.
- **Open.** Section 6, for the servers and the product image; section 8.5, for the native clients.

## 3. The check: a release gate

`scripts/ci/license-inventory.sh` runs `scripts/ci/license_inventory.py` in an official Python
image pinned by digest. The `Licence inventory` job of the `security` workflow runs it on every
push, pull request and weekly. It fails the run when:

1. a runtime component carries no licence statement, or one that is not an SPDX expression
   (unverified);
2. a licence is outside the allow-list, or is admitted only for a kind of component this is not;
3. a curated entry no longer matches the tree: a file's hash, a copyright line, a checksum in a
   lock file, a commit, an image reference;
4. a licence text a runtime component relies on is missing under `licenses/texts/`;
5. the committed inventory differs from what the tree produces (stale), unless started with
   `--write`.

Rules of the policy, all in `license_inventory.py`:

- **Only what is distributed is gated.** Build-time and development-only components are listed
  with the verdict they would have. They are not distributed, so they do not fail the run.
- **The allow-list** is explicit: MIT, BSD-2-Clause, BSD-3-Clause, BSD-1-Clause, ISC, Apache-2.0,
  MPL-2.0, LGPL-2.1-or-later, LGPL-3.0, OFL-1.1, CC-BY-4.0, CC0-1.0, Unlicense, Zlib,
  BlueOak-1.0.0, PHP-3.01, Python-2.0, PostgreSQL and AGPL-3.0, as specified for the gate; plus
  Unicode-3.0 and CDLA-Permissive-2.0, added on 2026-12-10 because the lock files contain them
  (section 7). Anything else fails, including "proprietary" and "UNLICENSED".
- **Admitted with a scope.** GPL-2.0-only, only as the licence of an unmodified third-party
  service image that a Compose file pulls from its publisher (MariaDB). The brand terms of
  MyTel.one, only for the brand marks.
- **Deprecated SPDX spellings** read as their replacement (`GPL-2.0` is `GPL-2.0-only`, and so on).
- **A choice** (`MIT OR Apache-2.0`) passes on the first admitted operand, which is then the
  licence the product relies on.
- **An unverified runtime component fails the run** until it is replaced or the owner acknowledges
  it in `licenses/acknowledgements.json`: name, version, reason, approver, date, expiry. The file
  was empty until 2026-12-13 and holds one entry since (the state below). Nobody but the owner
  writes an entry.

**State on 2026-12-10: the check fails**, for `hbb_common` of section 6. That is the intended
finding. The `security` workflow stays red on every revision that contains it. (`default_net`,
the second crate, no longer belongs to the tree: the patch `docker/patches/hbb_common/0001`
removes it, and `Cargo.lock` is regenerated with that patch applied.)

**State on 2026-12-11 at `d214a04`: the same finding, and nothing else.** The inventory holds 813
components: 598 allowed, 39 allowed with a note, 175 not distributed, 1 unverified (`hbb_common`)
(`licenses/inventory.json`). In the `security` run of that revision (48805619052) the
`Licence inventory` job failed on it, and the image scan failed as well: it read the lock evidence
of the native clients inside the image (section 8, and ADR-009 in
`docs/ARCHITECTURE_DECISIONS.md`).

**State on 2026-12-13: the check passes.** The owner acknowledged `hbb_common 0.1.0` in
`licenses/acknowledgements.json`, until 2027-06-13; on that day the check fails again unless the
entry is renewed. The owner was told what the component is and that it states no licence, and
left the assessment to the engineering assistant; the entry says so. `licenses/inventory.json` and
`licenses/INVENTORY.md` were rewritten with `--write`: 598 allowed, 39 allowed with a note, 175 not
distributed, 1 acknowledged as unverified. Run by hand on the tree of that day, the check printed
"OK: every runtime component carries a licence that is verified and admitted."

The native clients have an inventory of their own (section 8). `scripts/ci/client-licence-inventory.sh`
runs `scripts/ci/client_licence_inventory.py` in the same image, and the `Licence inventory of the
native clients` job of the `ci` workflow runs it on every push, pull request and by hand. That job
needs no network: the two lock files of the applied RustDesk tree are kept under
`licenses/native-client/locks/`, and what crates.io, the pinned commits of the git dependencies and
pub.dev state is cached under `licenses/cache/native-client/`. It fails when an entry of a lock has
no cached answer, or when `licenses/native-client.json` or `licenses/NATIVE_CLIENT.md` is missing or
differs from what those produce. It does **not** fail on a licence finding: those are the owner's
decisions. `--gate` exits 1 while one is open. No workflow runs `--gate` today; a client release
has to, before anything is built.

## 4. What the check does not cover

- The packages inside the product image (Alpine Linux and what the Dockerfile adds). The image
  rows state the licence of each image's principal software only. The package-level list with
  licences is the SBOM that `scripts/ci/release-attest.sh` attaches to each release.
- The copyright line of each crate of the servers: neither the lock file nor a registry states one.
- The native clients have their own inventory, section 8. What it does not cover is listed there
  and in `licenses/NATIVE_CLIENT.md`: the Flutter engine, the SDKs, the libraries built from the
  vcpkg manifest, and the prebuilt libraries the client links.
- Whether a file under `upstream/` was itself taken from a third party that the upstream project
  did not declare. The upstream NOTICE files are trusted for the files they mention.

## 5. How an upstream update changes the inventory

1. Take the update as `docs/UPSTREAM_SYNC.md` describes and commit the lock files and the trees.
2. Read the registry for what moved:

   ```bash
   scripts/ci/license-inventory.sh --write --fetch-crates   # after Cargo.lock changed
   scripts/ci/license-inventory.sh --write --fetch-git      # after a git dependency moved
   ```

   Each answer is bound to the checksum or the commit in the lock; a changed entry is read again,
   the others are kept.
3. Regenerate and review: `scripts/ci/license-inventory.sh --write`, then `git diff licenses/`.
   A new licence identifier, a package without a licence, a changed asset file or a new image
   shows up as a finding, not as a silent row.
4. Add what is missing, after verifying it: an entry in `licenses/packages.json` for a package
   whose registry states no licence, in `licenses/images.json` for an image, the hash of a changed
   asset in `licenses/assets.json`, the licence text under `licenses/texts/`.
5. Run without `--write` and commit. Update `THIRD_PARTY_NOTICES.md` where a count or a notice
   changed.

The inventory of the native clients (section 8) follows the same steps from the lock files of the
applied tree:

```bash
python3 -I scripts/ci/client_licence_inventory.py --tree <applied tree> --write  # after apply.sh: take the two lock files
scripts/ci/client-licence-inventory.sh --fetch-crates                           # after Cargo.lock moved
scripts/ci/client-licence-inventory.sh --fetch-pub                              # after pubspec.lock moved
scripts/ci/client-licence-inventory.sh --git-requests > requests.json           # the GitHub API requests still open
scripts/ci/client-licence-inventory.sh --git-answers < answers.json             # {request: response}, made with gh api
scripts/ci/client-licence-inventory.sh --write                                  # regenerate, offline
scripts/ci/client-licence-inventory.sh --check                                  # then commit
```

The first line runs with a Python 3.11 or later of the host, next to the tree; the others in the
pinned image. The script holds no token and makes no request to GitHub: it names the requests, and
any GitHub client answers them. Each answer is bound to the checksum or the commit in the lock; a
changed entry is read again, the others are kept.

## 6. What remains unverified or open

| Point | Evidence | Owner |
| --- | --- | --- |
| `hbb_common` (submodule of the server tree, commit `229b9045`) states no licence: no licence file, no `license` field, none detected by GitHub | `licenses/packages.json`; read 2026-12-10. **Acknowledged 2026-12-13**, until 2027-06-13, in `licenses/acknowledgements.json` | Owner: confirm with the RustDesk project or counsel, acknowledge in `licenses/acknowledgements.json`, or replace the crate |
| `default_net` (git dependency at `78f8f70c`) stated no licence. **Closed 2026-12-10:** the patch `docker/patches/hbb_common/0001` removes it from the servers; `mac_address` (MIT) reads the hardware address instead. **Closed for the native clients on 2026-12-11:** `clients/mytel-remote/patches/hbb_common/0002` makes the same change in the client, and `patches/rustdesk/0011` takes the package out of the client's lock file (every client build is `--locked`). The crate of a similar name that the client keeps, `default-net` from `rustdesk-org/netdev` at `cda9ab9d`, states MIT in its manifest and carries its licence file. The dependency lists of the clients exist since 2026-12-11: `licenses/NATIVE_CLIENT.md` (section 8) | `THIRD_PARTY_NOTICES.md`, "Packages (Cargo)" | Native client workstream |
| Copyright lines of the 528 crates of the servers are not collected | the lock file and the registries state none | Release: generate them from the crate sources at release time (for example with `cargo about`) and ship them |
| The product image contained the AGPL text (`/app/LICENSE` of the console, the same bytes as the `LICENSE` of the repository) but not `THIRD_PARTY_NOTICES.md`, `licenses/` or the notices of the crates. **Closed in part on 2026-12-10 (`a47a8ee`):** the image file copies `THIRD_PARTY_NOTICES.md` and `licenses/` beside the licence text; `/app/licenses/` was read in an image by the scanner at `d214a04` (the findings of the image scan stood under that path) and again on 2026-12-11 in the running container of the installation, after its upgrade (CHG-011): the folder is there without the folder of the native client, beside the statement of modifications of the console. The notices file itself was not read in an image for this record. Since `825bda8` the dependency lists and the lock evidence of the native clients stay out of the build context. Still open: the copyright lines of the crates (two rows below) | `docker/Dockerfile:162` and `:164`; `docker/Dockerfile.dockerignore`; `docs/CONTINUOUS_INTEGRATION.md` | The copyright lines: release |
| Users of the console without settings access, and the guest pages, show no licence notice and no source link (AGPL section 13 says all users) | The About box is rendered for `consoleAllows('setting')` only | Owner and design: decide where the offer appears for them |
| The CortenDesk logos and application icon were shipped and shown. **Closed 2026-12-11:** the downloads page was the last to show one; the three logos are removed from the tree, and the path the browser client and the share page load holds the MyTel Remote mark, listed with the brand marks (DEF-020) | `THIRD_PARTY_NOTICES.md`, section 8; `licenses/assets.json` | — |
| Font binaries were not compared with an upstream release by hash; their licence is stated by the OFL.txt beside them and by their own name tables | `branding/LICENSES.md`, `licenses/assets.json` | None needed unless the files are regenerated |
| The About box showed the version of the upstream console (the `VERSION` file of the console: 1.24.0 when this was written, 1.24.2 since the sync of 2026-12-21; an installation made by the image of the product was right already, because the image names the product version to the console instead) and linked release notes to a tag of that number, which the product repository does not have; the product version is `brand.version`. **Closed 2026-12-21:** where an installation names a version, the About box, the foot of the sidebar, the About card of the settings and the pages of the browser client and of a share link name that one (`app/Support/ProductVersion.php`), and the date of the console's own number is not shown under the product's; the credit the AGPL requires stays in the box, under the links. Seen on a development sample that names the product version; pinned by `BrandPassTest` and `AboutReleaseDateTest` (`docs/DESIGN_REVIEW.md`, section 11) | `about-modal.blade.php`, `sidebar.blade.php`, `settings-page.blade.php` | — |
| The licence of `clients/mytel-remote/` is not stated in a file of its own | `docs/CLIENTS.md`, section 5.3 | Native clients |
| The native clients: 12 crates outside the allow-list, 5 that state no licence, 4 under MPL-2.0, and 213 Dart packages no one has read by hand. **Open 2026-12-11.** Section 8 names each and the decision it needs | `licenses/NATIVE_CLIENT.md`; read 2026-12-11 from crates.io, pub.dev and the pinned commits | Owner |
| Copyright lines of the 1017 third-party crates and of the 213 Dart packages of the clients are not collected | `licenses/NATIVE_CLIENT.md`: neither the lock files nor the registries state one | Release: generate them from the crate and package sources at release time, and ship them |

## 7. Decisions taken on 2026-12-10, for the owner to confirm

- **Two licences added** to the specified allow-list: Unicode-3.0 (the Unicode License v3, a
  permissive notice licence; 19 crates) and CDLA-Permissive-2.0 (a permissive data licence; the
  certificate data of `webpki-roots`, 3 crates).
- **GPL-2.0-only admitted for one case only:** an unmodified third-party service image pulled
  from its publisher. Not admitted for a package or for anything inside the product image.
- **The brand terms** are a licence of their own (`LicenseRef-MyTel-Brand`), admitted for the
  brand marks only.
- **Only runtime components are gated.** The alternative, gating build-time tools as well, would
  fail on build images that bundle licences such as the Artistic-2.0 of Node.js.
- **An unverified licence is never passed silently.** It fails until the owner acknowledges it in
  `licenses/acknowledgements.json`. That file exists so the gate has a way to green that is the
  owner's decision and is visible in the history; it is empty.

## 8. Native clients: what they are built from

The native client is built from 1028 Rust crates and 213 Flutter and Dart packages.
`scripts/ci/client_licence_inventory.py` lists them with the licence their source states
(`licenses/NATIVE_CLIENT.md`, and `licenses/native-client.json` for machines) and holds every Rust
crate against the allow-list of section 3. Nothing was added to the list for the client. This is an
engineering reading of the licences, not legal advice.

The lists are of the tree `clients/mytel-remote/apply.sh` makes: RustDesk `c8fcee54` (tag 1.5.5),
`libs/hbb_common` at `4aa4ed26`, the 14 patches of the series. The two lock files of that tree are
kept as copies under `licenses/native-client/locks/` (section 3 says how they are taken and checked).
The copy of `Cargo.lock` has SHA-256 `80ae2be30d26d9753b11a57f03e321606150aeebb21428856854e9bf8677a3ba`
and is the file as the patch series leaves it (taken again on 2026-12-11 after patch 12 moved
crates to patched versions: `docs/SECURITY_AUDIT.md`, section 7); `pubspec.lock` has `7cc8954805c2d98afea0f46285b6b21c6fd3b19e8b7780bf6b70baaade928f7a`.
What the sources state was read on 2026-12-11.

### 8.1 Rust crates

| | Count |
| --- | --- |
| Crates of the lock file | 1028 |
| From crates.io | 957 |
| Git dependencies, at the commit the lock pins | 60, from 35 repositories (29 of them under `rustdesk-org`) |
| Crates of the RustDesk tree itself: no source in the lock | 11: the root crate and `libs/base`, `clipboard`, `enigo`, `hbb_common`, `libxdo-sys`, `portable`, `remote_printer`, `scrap`, `virtual_display` and its dylib |

Verdicts by the allow-list: 994 allowed, 18 allowed with a note, 12 outside the allow-list, 4
unverified. The 11 crates of the tree are the product's own code under the AGPL (`LICENCE` of the
tree). `libs/enigo` states MIT in its manifest and carries the MIT text with its copyright line;
`libs/scrap` states MIT in its manifest and carries no licence file. The MIT text travels with the
copies.

The 1017 third-party crates, by family:

| Family | Crates | Of which outside the allow-list |
| --- | --- | --- |
| Permissive | 1006 | 9: 4 under `BSL-1.0`, 2 under `IJG`, 1 under `WTFPL`, 1 under `MIT-0`, 1 under `Unicode-DFS-2016` |
| A licence file of its own, no SPDX identifier | 2 | 2 (`non-standard`) |
| Weak copyleft | 4 | 0: `MPL-2.0`, admitted with a note |
| Strong copyleft | 1 | 1: `GPL-3.0-or-later` |
| No licence stated | 4 | 0: unverified |

The 997 admitted permissive crates rely on: MIT 799, Apache-2.0 121, Apache-2.0 with the LLVM
exception 13, BSD-3-Clause 23, Zlib 11, Unlicense 10, BSD-2-Clause 10, ISC 9, CDLA-Permissive-2.0 3,
CC0-1.0 2 (`is_debug`, `ring` and `shadow-rs` under two licences at once). The lock states 49
different licence strings in all; a choice such as `MIT OR Apache-2.0` passes on its first admitted
operand, which is the licence the product relies on.

### 8.2 Findings: Rust crates

**Outside the allow-list, strong copyleft (1).**

- `rust-pulsectl` 0.2.12 states `GPL-3.0+`, that is GPL-3.0-or-later. It comes from
  `rustdesk-org/pulsectl` at `d2ec086b`, a fork of `krruzic/pulsectl`; the three versions on
  crates.io state the same (read on 2026-12-11). The list has no GPL-3.0. For the reading: the
  client is under the AGPL v3, and section 13 of the GPL v3 lets a work under the GPL v3 be
  combined with a work under the AGPL v3. Whether that makes the crate acceptable is the owner's
  decision, with counsel.

**Outside the allow-list, permissive licences the list does not name (9).**

- `BSL-1.0` (Boost Software License): `clipboard-win` 5.4.0, `error-code` 3.2.0, `windows-win` 3.0.0,
  `xxhash-rust` 0.8.18.
- `IJG`, the licence of the Independent JPEG Group: `mozjpeg` 0.10.11; `mozjpeg-sys` 2.2.2 states
  `IJG AND Zlib AND BSD-3-Clause`.
- `WTFPL`: `terminfo` 0.8.0.
- `MIT-0`: `tzdb_data` 0.1.2.
- `Unicode-DFS-2016`: `unicode-ident` 1.0.12 states `(MIT OR Apache-2.0) AND Unicode-DFS-2016`.
  The list has `Unicode-3.0`, not this one.

**Outside the allow-list, a licence file of its own (2).** `allo-isolate` 0.1.25 and
`fuchsia-cprng` 0.1.1: crates.io states `non-standard`, which means that the crate names a licence
file instead of an SPDX identifier. The files were not read.

**No licence statement (5).**

- `hbb_common` 0.1.0: the submodule `libs/hbb_common` at `4aa4ed26` is a repository of its own with
  no `license` field and no licence file. It is part of the AGPL work and is treated as AGPL v3
  (`docs/CLIENTS.md`, section 5.7). It is the crate of the servers' finding in section 6, at
  another commit.
- `hwcodec` 0.8.0 (`rustdesk-org/hwcodec` at `ec38ebaf`) and `impersonate_system` 0.1.0
  (`rustdesk-org/impersonate-system` at `2f429010`): no `license` field, and no licence file in
  either repository.
- `cidre` 0.4.0 and `cidre-macros` 0.1.0 (`yury/cidre` at `f05c4288`): no `license` field in either
  manifest. Read by hand on 2026-12-11, outside the inventory: `LICENSE.txt` at the root of the
  repository is the MIT text, and every published version of both crates on crates.io states MIT.

**Weak copyleft, admitted with a note (4).** `webm` 1.1.0, `webm-sys` 1.0.4, `epoll` 4.3.3 and
`option-ext` 0.2.0 are under `MPL-2.0`: changes to the covered files must stay under the MPL, and
the sources are published.

**A licence stated, and no licence file in the repository (4).** `evdev` 0.11.5 states
`Apache-2.0 OR MIT`, `wallpaper` 3.2.0 states `Unlicense`, and `webm` and `webm-sys` state
`MPL-2.0`: none of their forks carries a licence file. This is not a finding of the list, but the
notices cannot be taken from the tree.

**Yanked on crates.io (4).** `clipboard-win` 5.4.0, `owned_ttf_parser` 0.25.1,
`pin-project-lite` 0.2.14, `spin` 0.9.8. Not a licence matter: a yanked version stays where it was
and keeps its licence. The security side of the lock file is `docs/SECURITY_AUDIT.md`, section 7.

### 8.3 Flutter and Dart packages

213 packages: 198 from pub.dev, 9 git dependencies (8 under `rustdesk-org`, `window_size` from
`21pages/flutter-desktop-embedding`), 6 that ship with the Flutter SDK (`flutter`,
`flutter_localizations`, `flutter_web_plugins`, `flutter_test`, `sky_engine`, `_macros`). Of the
213, 60 are direct dependencies, 6 direct development dependencies (`build_runner`, `ffigen`,
`flutter_lints`, `flutter_test`, `freezed`, `icons_launcher`), 2 are overridden and 145 transitive.

**All 213 are unverified until read by hand.** pub.dev shows what it detected in the licence file of
the archive of a version; that is not a statement of the package's manifest, and nothing was read
from the packages themselves.

- pub.dev states a licence for 90 of the 198 hosted packages: BSD-3-Clause 50, MIT 30,
  BSD-2-Clause 6, Apache-2.0 3, EUPL-1.2 1. Each of the 89 under a BSD, MIT or Apache licence would
  be admitted by the list once read by hand.
- `contextmenu` 3.0.0: pub.dev states `EUPL-1.2`, the European Union Public License, a weak
  copyleft licence that is not on the allow-list.
- For 108 hosted packages pub.dev shows "unknown" for the locked version, among them `http` 1.4.0,
  `intl` 0.19.0, `collection` 1.18.0 and `flutter_rust_bridge` 1.80.1. That says pub.dev detected
  no licence in the archive of that version; it does not say there is none.
- The 9 git dependencies have no `license` field in their `pubspec.yaml`. Each repository carries a
  `LICENSE` file at its root, and `uni_links` and `window_size` one in the folder of the package
  too; none was read.
- The licence of the Flutter SDK is not in the lock and was not read.

### 8.4 What the inventory does not cover

- The Flutter engine binaries, and the custom engine of the Windows x64 build (`docs/CLIENTS.md`,
  section 5.5).
- The Flutter SDK and the Dart SDK, and the platform SDKs.
- The Gradle and CocoaPods dependencies of the Android, iOS and macOS builds: no lock file of them
  is in this inventory.
- The C and C++ libraries the client links and builds from `vcpkg.json` at vcpkg commit
  `9e593bb18ea69cc5095e012465dcd675a822ed0d`: FFmpeg, libvpx, libaom, libopus and the rest. The
  licence of FFmpeg depends on its build flags.
- The prebuilt libraries some crates link or download: they carry licences of their own, which the
  `license` field of the crate does not state. None was read.
- Which crate ends up in the package of which platform: `Cargo.lock` is the union of every platform
  and target.
- The copyright line of a crate or a package, and the licence files of the Dart packages.

### 8.5 Decisions for the owner

1. `rust-pulsectl`, under GPL-3.0-or-later: admit that licence for the client, replace the crate, or
   build without it. With counsel.
2. Nine crates under permissive licences the list does not name (`BSL-1.0`, `IJG`, `WTFPL`, `MIT-0`,
   `Unicode-DFS-2016`): add them to the list, as `Unicode-3.0` and `CDLA-Permissive-2.0` were added
   on 2026-12-10 (section 7), or replace the crates.
3. `allo-isolate` and `fuchsia-cprng`: have their licence files read, then admit or replace.
4. The five crates that state no licence: `hbb_common`, `hwcodec`, `impersonate_system`, `cidre`,
   `cidre-macros`. For each: get the statement (a newer commit, a patch that adds the `license`
   field, a confirmation from the authors), acknowledge it in `licenses/acknowledgements.json`, or
   replace it. An acknowledgement is by name and version: the servers' `hbb_common 0.1.0` and the
   client's `hbb_common 0.1.0` are two commits of the same repository, and one entry covers both.
5. The four crates under `MPL-2.0`: admitted with a note. Confirm that the MPL text ships and where
   the sources of the covered files are published.
6. `contextmenu` (EUPL-1.2): admit the licence or replace the package.
7. Have the licences of the 213 Dart packages read by hand, starting with the 108 for which pub.dev
   states none, before the notices are made.
8. What no inventory covers yet (8.4): the custom Flutter engine, the vcpkg libraries, the prebuilt
   libraries. Each needs a list and a licence reading before a client is distributed.
9. Who completes `THIRD_PARTY_NOTICES.md` from this inventory, and when. It still says that the
   dependency lists do not exist; `docs/CLIENTS.md`, section 5.9, lists what remains before the
   first distribution.

Until these are settled, `scripts/ci/client-licence-inventory.sh --gate` exits 1. The `ci` workflow
itself passes: it checks that the committed lists equal what the tree produces, not that the
findings are settled.
