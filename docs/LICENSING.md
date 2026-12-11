# Licensing

What MyTel Remote distributes under which licence, what that obliges, and how the licence
inventory is kept true. The notices themselves are in `THIRD_PARTY_NOTICES.md`; the list of every
component is in `licenses/INVENTORY.md`. This is an engineering reading of the licences, not legal
advice.

Last updated: 2026-12-10 (nothing released, nothing deployed).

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
| Native clients | RustDesk 1.5.5, AGPL-3.0, with the patch series | Dependency lists do not exist yet (`docs/CLIENTS.md`, section 5.9) |

Development-only packages (53 Composer, 114 npm) are not distributed.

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
- **Open.** Section 6.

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
  is empty. Nobody but the owner writes an entry.

**State on 2026-12-10: the check fails**, for `hbb_common` of section 6. That is the intended
finding. The `security` workflow stays red on every revision that contains it. (`default_net`,
the second crate, no longer belongs to the tree: the patch `docker/patches/hbb_common/0001`
removes it, and `Cargo.lock` is regenerated with that patch applied.)

## 4. What the check does not cover

- The packages inside the product image (Alpine Linux and what the Dockerfile adds). The image
  rows state the licence of each image's principal software only. The package-level list with
  licences is the SBOM that `scripts/ci/release-attest.sh` attaches to each release.
- The copyright line of each crate of the servers: neither the lock file nor a registry states one.
- The native clients.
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

## 6. What remains unverified or open

| Point | Evidence | Owner |
| --- | --- | --- |
| `hbb_common` (submodule of the server tree, commit `229b9045`) states no licence: no licence file, no `license` field, none detected by GitHub | `licenses/packages.json`; read 2026-12-10 | Owner: confirm with the RustDesk project or counsel, acknowledge in `licenses/acknowledgements.json`, or replace the crate |
| `default_net` (git dependency at `78f8f70c`) stated no licence. **Closed 2026-12-10:** the patch `docker/patches/hbb_common/0001` removes it from the servers; `mac_address` (MIT) reads the hardware address instead. **Closed for the native clients on 2026-12-11:** `clients/mytel-remote/patches/hbb_common/0002` makes the same change in the client, and `patches/rustdesk/0011` takes the package out of the client's lock file (every client build is `--locked`). The crate of a similar name that the client keeps, `default-net` from `rustdesk-org/netdev` at `cda9ab9d`, states MIT in its manifest and carries its licence file. Still open for the clients: their dependency lists (section 6) | `THIRD_PARTY_NOTICES.md`, "Packages (Cargo)" | Native client workstream |
| Copyright lines of the 528 crates of the servers are not collected | the lock file and the registries state none | Release: generate them from the crate sources at release time (for example with `cargo about`) and ship them |
| The product image contains the AGPL text (`/app/LICENSE` of the console, the same bytes as the `LICENSE` of the repository) but not `THIRD_PARTY_NOTICES.md`, `licenses/` or the notices of the crates | `docker/Dockerfile` on the operations branch copies the console tree only; read in an image built locally on 2026-12-10 | Operations package: copy them into the image |
| Users of the console without settings access, and the guest pages, show no licence notice and no source link (AGPL section 13 says all users) | The About box is rendered for `consoleAllows('setting')` only | Owner and design: decide where the offer appears for them |
| The CortenDesk logos and application icon were shipped and shown. **Closed 2026-12-11:** the downloads page was the last to show one; the three logos are removed from the tree, and the path the browser client and the share page load holds the MyTel Remote mark, listed with the brand marks (DEF-020) | `THIRD_PARTY_NOTICES.md`, section 8; `licenses/assets.json` | — |
| Font binaries were not compared with an upstream release by hash; their licence is stated by the OFL.txt beside them and by their own name tables | `branding/LICENSES.md`, `licenses/assets.json` | None needed unless the files are regenerated |
| The About box shows the version of the upstream console (1.24.0) and links release notes to a tag of that number, which the product repository does not have; the product version is `brand.version` | `about-modal.blade.php`, `sidebar.blade.php` | Console: show the product version where it is known |
| The licence of `clients/mytel-remote/` is not stated in a file of its own | `docs/CLIENTS.md`, section 5.3 | Native clients |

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
