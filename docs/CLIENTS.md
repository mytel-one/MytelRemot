# Native clients

MyTel Remote ships a native desktop and mobile client: the RustDesk 1.5.5 client with a patch
series applied. This document is the reference for the client: what it is, what it must
satisfy to be distributed, and what exists today.

**Status: built, unsigned, not run.** The Universal edition has been built on GitHub on the
default branch for every platform (section 9), once each at aba61ee on 2026-12-11: Windows
x86_64 and ARM64, Linux x86_64, Android, macOS x86_64 and arm64, iOS arm64. Every artefact is
unsigned, no client has been started, and no behaviour of a running client has been observed.

**The platforms of the release were fixed by the owner on 2026-12-11:** Windows, Linux and
Android stay; macOS and iOS are left out (`docs/ARCHITECTURE_DECISIONS.md`, ADR-010). The two
builds of the Apple platforms are evidence only: they are not published and they are not built
again. The lock update of the client series (patch 12) is on the default branch since
`758c7e4`, and the three platforms that stay were built again on its lock file, started by
hand on `758c7e4`, and all three passed (section 9).

## 1. What it is

| Item | Value |
| --- | --- |
| Upstream project | `https://github.com/rustdesk/rustdesk` |
| Upstream release | tag `1.5.5`, commit `c8fcee54fa301850cbe22190e0c2dc38ba4f67bf` |
| Submodule `libs/hbb_common` | commit `4aa4ed26519b15ede45ca3fa5b955c687b4cd3ae` |
| Upstream licence | GNU Affero General Public License, version 3 (file `LICENCE`) |
| Wire version reported to peers and servers | 1.5.5 (the upstream version; not changed) |
| Product version | `MYTEL_PRODUCT_VERSION` in `clients/mytel-remote/editions.conf` |

The source of a build is the upstream commit plus `clients/mytel-remote/patches/`, the artwork
of `clients/mytel-remote/icons/out/` and the configuration used for the build. Build procedure
and inputs: `clients/mytel-remote/README.md`. What each patch changes:
`docs/UPSTREAM_SYNC.md`.

## 2. Editions

| Edition | Built-in servers | Built for |
| --- | --- | --- |
| Universal | None. The user must configure an ID server, relay and key before anything connects. | Anyone; no MyTel infrastructure is involved |
| Official | The MyTel ID, relay and API servers and the public key of the ID server, fixed at build time | The MyTel Remote service |

Rules that both editions follow:

- The client never contacts a RustDesk server. The upstream public server, the upstream public
  key and the hosted API server are removed from the code, so neither edition can fall back to
  them.
- The Universal edition never has built-in servers, whatever the configuration file says about
  the Official one.
- The server defaults come from the build environment. A build without that environment stops
  with an error, so no edition can be built by accident without its defaults.
- `validate-edition.sh` refuses the Official edition while a server is missing or the public key
  is missing or is the placeholder. It also refuses private, loopback, link-local and reserved
  addresses and non-public host names for the Official servers.

The Official servers and key are **not in the repository**: their values are empty and the key is
the placeholder `PLACEHOLDER-NOT-A-REAL-KEY`. They are public information that every client
carries, not secrets; the owner decides where they are maintained (in `editions.conf`, in the
repository variables `MYTEL_OFFICIAL_*`, or passed to each build).

## 3. Identity

| Where | Upstream | MyTel Remote |
| --- | --- | --- |
| Display name | RustDesk | `MyTel Remote` |
| Internal app name (`APP_NAME`, names files and paths) | `RustDesk` | `MyTel-Remote` |
| Organisation (`ORG`) | `carriez` | `one.mytel` |
| Android application id | `com.carriez.flutter_hbb` | `one.mytel.remote` |
| iOS bundle identifier | `com.carriez.flutterHbb` | `one.mytel.remote.ios` |
| macOS bundle identifier | `com.carriez.flutterHbb` | `one.mytel.remote.macos` |
| Apple developer team | `HZF9JMC8YN` | none (builds are unsigned) |
| Linux package, D-Bus name | `rustdesk`, `org.rustdesk.rustdesk` | `mytel-remote`, `one.mytel.remote` |
| Linux install paths | `/usr/share/rustdesk`, `/usr/lib/rustdesk` | `/usr/share/mytel-remote`, `/usr/lib/mytel-remote` |
| Windows executable | `rustdesk.exe` | `mytel-remote.exe` |
| Copyright in package metadata | Purslane Tech Pte. Ltd. | MyTel Remote contributors, with "Portions Copyright Purslane Tech Pte. Ltd. and RustDesk contributors" |
| URL scheme | `rustdesk` | `mytel-remote` |
| Website, privacy, source | rustdesk.com | `https://mytel.one`, `https://remot.mytel.one/privacy`, `https://github.com/mytel-one/MytelRemot` |

The internal app name has no space on purpose: upstream requires "alphanumeric and hyphen"
there, and derives the URL prefix, the name of desktop entries and the name of system services
from it. Configuration and log directories follow it as upstream computes them, which gives
(for example `~/.config/MyTel-Remote` on Linux, `%APPDATA%\MyTel-Remote` on Windows); the exact
paths have not been checked on a running client. They do not overlap with those of an installed
RustDesk.

Names that stay as upstream has them because the code depends on them: the library
`librustdesk`, the Rust crate names, the Java class `ffi.FFI`, the Xcode module name `RustDesk`
bound by `MainMenu.xib`, and the printer driver directory name.

## 4. What a client connects to

1. The ID and relay servers: the built-in ones (Official) or those in Settings (both editions).
2. The API server, for login, address book and device list: the built-in one (Official), the one
   derived from the ID server the user configured, or none.
3. Public STUN servers (Cloudflare, Google and two others, a list in hbb_common) when a
   connection is attempted and IPv6 hole punching is enabled, to find the device's IPv6 address.
4. The peers it connects to.

It never checks for updates by itself (section 7) and has no telemetry. Links to the website,
the privacy page, the releases page and the upstream manual are opened only when the user
clicks them.

## 5. Licence and attribution obligations

This is an engineering reading of the upstream licence, not legal advice. Have counsel review it
before the first distribution.

The file `LICENCE` of `rustdesk/rustdesk` at tag 1.5.5 is the unmodified GNU AGPL v3 (661 lines,
no text added by upstream). The README and the root `Cargo.toml` carry no licence statement of
their own; the grant for the whole work is `LICENCE`.

### 5.1 Pass the licence on with every copy (section 4)

> "You may convey verbatim copies of the Program's source code as you receive it, in any medium,
> provided that you conspicuously and appropriately publish on each copy an appropriate copyright
> notice; keep intact all notices stating that this License and any non-permissive terms added in
> accord with section 7 apply to the code; keep intact all notices of the absence of any
> warranty; and give all recipients a copy of this License along with the Program."

What this means here: every download of a client must come with the full text of the AGPL v3
and the upstream copyright notice. Today the packages carry a short notice in the About box and
in the Windows installer, not the full text, and the DEB and RPM packages ship no licence file
at all. **Before any distribution: publish the full licence text next to every artefact** (for
example a `LICENSE-AGPL-3.0.txt` in each release), or add it to the packages.

### 5.2 Mark the work as modified (section 5)

> "a) The work must carry prominent notices stating that you modified it, and giving a relevant
> date."

How it is met: the patch series in `clients/mytel-remote/patches/` carries one commit per
change, each with its date; the README of an applied tree starts with a notice that says that
the tree is a modified build of RustDesk 1.5.5; the About box shows the product version next to
the upstream version and the sentence "Based on RustDesk 1.5.5"; the version resource of the
Windows files names both copyright holders.

### 5.3 Licence the whole work under the AGPL (section 5)

> "c) You must license the entire work, as a whole, under this License to anyone who comes into
> possession of a copy."

What this means here: the patches, the build scripts and the workflows are part of the work and
must be published under the AGPL v3 as well. The repository has no licence file at its root
today. **Decision needed: state the licence of `clients/mytel-remote/` (it can only be the AGPL
v3 for everything that is linked into the client).**

### 5.4 Legal notices in the interface (section 5)

> "d) If the work has interactive user interfaces, each must display Appropriate Legal Notices;
> however, if the Program has interactive user interfaces that do not display Appropriate Legal
> Notices, your work need not make them do so."

The About box of the desktop and mobile clients shows the AGPL notice, the source link and the
copyright line (section 5.2). The main window shows no notice, as upstream does not either.

### 5.5 Offer the Corresponding Source for every binary (section 6)

> "You may convey a covered work in object code form under the terms of sections 4 and 5,
> provided that you also convey the machine-readable Corresponding Source under the terms of
> this License"

and section 6 d):

> "Convey the object code by offering access from a designated place (gratis or for a charge),
> and offer equivalent access to the Corresponding Source in the same way through the same place
> at no further charge. ... provided you maintain clear directions next to the object code
> saying where to find the Corresponding Source."

Section 1 defines it:

> "The 'Corresponding Source' for a work in object code form means all the source code needed to
> generate, install, and (for an executable work) run the object code and to modify the work,
> including scripts to control those activities."

What this means here: every published build needs, next to its download, an archive of exactly
what produced it:

- the upstream commit and the `libs/hbb_common` commit it pins;
- the patch series, the artwork and the icon pipeline;
- the build workflows and scripts, with the exact toolchain versions they pin;
- the edition configuration used for that build (including the Official servers and key: they
  are in the binary anyway);
- the recipes of the third-party components. The DEB, RPM, AppImage, macOS, Android and iOS
  builds compile them from the vcpkg commit that the workflows pin. Two things are not source:

  | Component | Used in | Gap |
  | --- | --- | --- |
  | Custom Flutter engine, `windows-x64-release.zip` from `rustdesk/engine` (SHA-256 `ec8cabf3…`) | Windows x64 | A prebuilt binary. Its source or patch set has to be published with each release, or the build has to use the stock Flutter engine (not tested) |
  | Third-party dependencies of the Rust crate and the Flutter project | all | Listed since 2026-12-11 in `licenses/NATIVE_CLIENT.md`: 1028 crates of `Cargo.lock` and 213 packages of `pubspec.lock`, each with the licence its source states and the verdict of the allow-list. The notices to ship are not made from that list yet (section 5.9) |

### 5.6 Offer the source to users over the network (section 13)

> "if you modify the Program, your modified version must prominently offer all users interacting
> with it remotely through a computer network (if your version supports such interaction) an
> opportunity to receive the Corresponding Source of your version by providing access to the
> Corresponding Source from a network server at no charge, through some standard or customary
> means of facilitating copying of software."

What this means here: a MyTel Remote client that is being controlled is interacted with over
the network. The About box of that client carries the source link, and the client reports its
name to the controlling side. Whether this is a prominent enough offer is a question for
counsel. The download page must state where the source of each version is.

### 5.7 Components with their own licence

| Component | Licence found | Note |
| --- | --- | --- |
| `libs/enigo` | MIT, "Copyright (c) 2017 pythoneer" | Full text in `libs/enigo/LICENSE`; keep the notice |
| `libs/scrap` | MIT (declared in `Cargo.toml`) | No licence file; author not stated in the tree |
| `libs/hbb_common` (submodule) | **None found** | No licence file and no `license` field at the pinned commit; authors "open-trade <info@opentradesolutions.com>". It is distributed as part of an AGPL project and is treated as AGPL v3 here. Unverified; ask counsel |
| Root crate, `libs/base`, `libs/clipboard`, `libs/portable` and other libraries | No `license` field | Covered by the repository licence (`LICENCE`) |
| Printer driver, virtual display driver (`usbmmidd_v2`), `WindowInjection.dll` | **Not verified** | Third-party binaries that the upstream Windows package downloads. They are **not bundled** in the MyTel Remote packages |

The notices to ship are drafted in `THIRD_PARTY_NOTICES.md`.

### 5.8 Name and artwork

- No trademark policy was found in the upstream repository at tag 1.5.5. The upstream word mark
  is used only to name the project the client is based on; the product is never presented as
  RustDesk.
- No upstream logo, icon, splash or screenshot is shipped: the patch series deletes all of it
  and the icon pipeline writes the MyTel Remote artwork, built by `branding/tools/build.py`
  from the official MyTel emblem (ring, bars and colours unchanged; a display with a pointer
  replaces the handset).
- "Powered by RustDesk" is a string of the upstream interface shown only to "custom clients".
  MyTel Remote is not a custom client in that sense (it has no `custom.txt`), so the string is
  never shown. The attribution is carried by the About box and the package metadata instead.

### 5.9 Before the first distribution

1. Publish the full AGPL v3 text with every artefact (5.1).
2. Add a licence file to the repository that covers `clients/` under the AGPL v3 (5.3).
3. For each build, publish the source archive of 5.5 next to the download, including the
   configuration of the build and the engine source or a decision to drop the custom engine.
4. The dependency lists exist (`licenses/NATIVE_CLIENT.md`, 2026-12-11): 1028 Rust crates and 213
   Flutter and Dart packages, each with the licence its source states and the verdict of the
   allow-list of `docs/LICENSING.md`. What remains before the notices are made from them and
   shipped with `THIRD_PARTY_NOTICES.md`: the owner settles the findings of `docs/LICENSING.md`,
   section 8 (12 crates outside the allow-list, among them `rust-pulsectl` under GPL-3.0-or-later;
   5 crates that state no licence); the licences of the 213 Dart packages are read by hand, none is
   verified; the inventory does not cover the custom Flutter engine, the SDKs, the vcpkg libraries
   and the prebuilt libraries. `scripts/ci/client-licence-inventory.sh --gate` exits 1 until then.
5. Have counsel review 5.6, 5.7 and the use of the name.

## 6. Building and signing

Builds run on GitHub-hosted runners through the `clients-*.yml` workflows, started by hand.
Inputs, artefacts and the local procedure: `clients/mytel-remote/README.md`.

**Every artefact is unsigned.** No code-signing certificate exists on any platform:

| Platform | Consequence |
| --- | --- |
| Windows | Unknown-publisher warning; SmartScreen may block the installer and the portable executable |
| macOS (left out of the release since 2026-12-11, ADR-010) | Gatekeeper blocks the application until the user approves it; no notarisation |
| iOS (left out of the release since 2026-12-11, ADR-010) | The IPA cannot be installed until it is signed with some profile |
| Android | Signed with the throwaway debug key of the build runner; for testing only, not publishable, no upgrade path |
| Linux | No package signature |

The About box and the artefact names say so (`-unsigned`). Do not describe any of these
builds as signed or release-ready.

Not bundled in the Windows package: the remote printer driver, the virtual display driver and
`WindowInjection.dll` (used by the Windows privacy mode). All three are optional; their
features are unavailable until their licences are verified for redistribution.

**Runners.** The workflows use the runners of the upstream CI. Two things on GitHub's side shape
the Apple builds; both are documented with their evidence in
`clients/mytel-remote/compatibility-checklist.md`:

- GitHub gives no Apple Silicon runner to many jobs (seven macOS arm64 and iOS jobs in a row on
  2026-12-10 were cancelled after fifteen minutes). The macOS and the iOS workflow therefore
  also build on an Intel runner: `arm64_host=cross` cross-builds the arm64 application there
  (`ci/build-macos.sh`), and `runner=cross` runs the iOS build there, which is a cross build on
  every Mac. The collect step checks with `lipo` that every program file of the bundle is for
  the architecture of the artefact.
- Homebrew publishes no bottles of most formulae for Intel macOS, so the macOS workflow installs
  no `llvm` on an Intel runner and points bindgen at the libclang of Xcode.

Every artefact carries `build-info.json` (the product, the edition, the version and build
number, the platform and architectures, the upstream and kit commits, the toolchains, the
runner and the workflow run), `INSPECTION.txt` (the output of `inspect-artifact.sh`) and
`SHA256SUMS`, which covers both with the files. The artefacts are kept 14 days on GitHub.

## 7. Updates

The client has **no automatic update**. Upstream checks a software-update endpoint of the API
server and can download and install a package; the patch series removes that: the update check
returns nothing, so the update URL is always empty and the update download code never runs.

What a user can do: the About box has a "Check for updates" entry that opens the releases page
of the repository in the browser. It downloads and executes nothing.

Options for the future:

| Option | Safety | Effort |
| --- | --- | --- |
| Releases page link (today) | The user sees what they download and from where; the OS applies its own checks (SmartScreen, Gatekeeper) | None |
| In-app notice of a new version | Same as the link, plus a version check against a public endpoint; must not download anything | Small |
| Signed in-app update | Needs the mechanism below | Large, and a signing key to protect |

### Design of a signed update mechanism (not implemented)

Nothing of this exists in the code. It is written down so that the decision is made before any
update feature is added.

- **Manifest.** A small file per release, published with the artefacts: product version, build
  number, platform and architecture, file name, SHA-256 of the file, minimum version that may
  upgrade to it, and a short description. JSON, UTF-8, size limit of 64 KiB.
- **Signature.** The manifest is signed with Ed25519 (minisign format) and carries the key
  identifier and the signature. The public key is compiled into the client, one per edition.
  The private key never touches a build runner: it stays with the release signer, on hardware
  that can sign but not export the key.
- **Trust chain.** Client verifies the manifest signature with the embedded key, then verifies
  that the manifest matches what it asked for (platform, architecture, current version lower
  than the new one), then downloads the file over HTTPS from a host the manifest is allowed to
  name, and checks its SHA-256 against the manifest.
- **Two keys.** A root key kept offline signs the manifest key; the manifest key can be
  replaced without shipping a new client. This bounds the damage of a stolen manifest key.
- **Still not enough.** A valid hash only proves that the signer produced the file. The package
  itself must also be signed with the platform's code-signing certificate, or the OS will warn
  or block it anyway, and on macOS an unsigned update cannot be installed.
- **Rollback.** The client keeps the previous version's installer and its manifest until the
  new version has run once. If the new version fails to start (a marker file is written at the
  end of the first start), the next start runs the old installer silently. On Windows and
  Linux the update is installed by the installer of the package (MSI, DEB or RPM), on macOS the
  DMG is mounted and the application replaced; on Android and iOS updates go through the store
  or the device owner and are not done by the app.
- **Version pinning.** A manifest may declare a minimum safe version; below it the client shows
  a notice and a link, and never installs anything by itself.
- **Audience.** Each edition has its own key and its own manifest location, so an Official
  client cannot be updated by a Universal manifest.

## 8. Persian and right-to-left interface

The client interface is translated by the upstream project; Persian is one of its languages.
The patch series adds what was missing or wrong:

- the Persian entries for strings that reached the user untranslated (Token, WOL, RDP, the
  token-required error), the text of two shortcut-inhibitor prompts that every language showed
  as raw keys, and the new "Check for updates" entry;
- an explicit interface locale that follows the language chosen in Settings: before, Persian
  chosen in Settings on a non-Persian system was laid out left-to-right.

Not changed, on purpose: the places where upstream positions elements with fixed left and right
values, and the side on which submenus open. They are listed in `docs/UPSTREAM_SYNC.md`.

**Rendering on a device is unverified on every platform.** The checklist in
`clients/mytel-remote/compatibility-checklist.md` has to be executed before any statement is
made about the Persian interface. Translation terms follow the glossary of the console
(`docs/LOCALIZATION.md`).

## 9. What is verified and what is not

Verified, with the command or tool named:

- `git apply --check` and `git apply` of the whole series on fresh clones of the tag, with LF
  and with CRLF line endings; the resulting trees are identical to the tree the series was made
  from.
- `apply.sh` end to end on both kinds of clone, and its refusals (wrong commit, dirty tree,
  already applied, Official edition with the placeholder).
- `validate-edition.sh` with 21 configurations, valid and invalid.
- actionlint 1.7.12 (with shellcheck) on the six workflows and on the two composite actions;
  shellcheck 0.12.0 on the scripts; the kit under bash 3.2.57 (25 checks).
- The icon pipeline twice in its pinned container: identical files; the `.icns` and `.ico`
  outputs read back with an independent decoder.
- The 68 edited source files parsed with tree-sitter before and after (the one `.xcconfig`
  file with a line-pattern rule): no syntax error introduced. This is not a compile.
- On GitHub, Universal edition: on the default branch every workflow passed at aba61ee on
  2026-12-11, once each: Windows x86_64 and ARM64, Linux x86_64 (DEB, two RPM packages,
  AppImage), Android (four APK, one AAB), macOS x86_64 and arm64, iOS arm64. Before that the
  same builds passed on the branch `wp/client-builds`, which contains the default branch up to
  0f3baaf (the runs are named in `clients/mytel-remote/README.md`); the bridge jobs of
  `clients-bridge.yml` (Flutter 3.22.3 and 3.44.9) and `apply.sh` under Git Bash on both
  Windows runners ran in each of them. The macOS arm64 application and the iOS build were made
  on an Intel runner (section 6). What each build that failed on the way showed is in the
  messages of the commits of the branch. Since the owner's decision of
  2026-12-11 (ADR-010) macOS and iOS are left out of the release; on the lock
  file of patch 12 the builds of Windows, Linux and Android were started again
  by hand on `758c7e4`, and all three passed on GitHub: Linux (run
  48843277823), Android (48843319498) and Windows (48843255126), unsigned.
  So every client that stays in the release was built on that lock file once
  (the list of what is not verified, below). The artefacts stay on GitHub as
  workflow artefacts and expire (the Windows ones on 2026-12-25, the bridge
  files on 2026-12-14).
- The inspection step on real binaries: it passed in each of those builds, and again on a
  downloaded artefact of every platform. Its lists of forbidden and tolerated identifiers were
  written from the source; the builds show that no forbidden one is in a built file.
- Patch 12 (2026-12-11, the lock file on patched versions of crates with
  advisories): `apply.sh` end to end on a fresh clone with the 12 patches, and
  the `Cargo.lock` of the tree identical to the one the `cargo update` steps
  made. With cargo 1.75.0, the pinned version, `cargo metadata --locked` and
  `cargo tree --locked` for the 13 builds read the new lock file, and the 22
  packages it moves passed `cargo check` on Linux x86_64
  (`docs/SECURITY_AUDIT.md`, section 7).

Not verified:

- The Apple Silicon runners: `macos-26` (arm64 application) and `macos-latest` (iOS) gave no
  runner while the builds ran, so the `native` jobs have not run to the end. The arm64
  application cross-built on an Intel runner was not compared with a native one.
- The runners `macos-26-intel` and `windows-11-arm` used as the upstream CI uses them have run
  whole builds now; `macos-26` has not.
- That the clients run with the lock file of patch 12. The three builds on this
  lock file passed on GitHub (section 9), and none was started on a device;
  macOS and iOS are not rebuilt on it, by decision of the owner, and their
  builds at `aba61ee` are the last evidence for them. 22 advisories stay open
  in the lock file, with their reasons (`docs/KNOWN_LIMITATIONS.md`).
- The behaviour of any running client: connections, clipboard, file transfer, permissions,
  address book, coexistence with an official RustDesk client, Persian rendering.
- `apply.sh` for the Official edition on a runner: the GitHub runs used the Universal edition.
- Signing: no artefact was signed with a release key; the iOS IPA was not installed anywhere.

## 10. Decisions to take

1. Official servers and public key: who maintains the values and where (section 2).
2. Licence file of the repository and of `clients/` (5.3).
3. The custom Flutter engine of the Windows x64 build: publish its source or drop it (5.5).
4. `libs/hbb_common` has no licence file (5.7).
5. Bundling the printer driver, the virtual display driver or `WindowInjection.dll`: licence
   check first (5.7, 6).
6. The custom-client mechanism of upstream (`custom.txt`, configuration encoded in the
   executable name): it needs a RustDesk signature to activate, so it is inert here. Remove it,
   or leave it.
7. The artwork is final artwork now (section 8); what remains is to see it on every platform
   once a build of each exists.
8. Code-signing certificates, without which no build is distributable as a normal installer.
9. Apple Silicon runners for the arm64 macOS application and for iOS: dispatch again until
   GitHub gives one, provide a self-hosted one, or accept the builds made on an Intel runner,
   which have not been compared with native ones (section 6).
