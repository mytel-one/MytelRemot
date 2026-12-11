# Upstream synchronisation

How each upstream project is pinned and modified for MyTel Remote. Each component has its own
section; keep changes to one component inside its section.

## Client: RustDesk 1.5.5

*Owner: the native client workstream. Reference for the client: `docs/CLIENTS.md`. Tooling:
`clients/mytel-remote/`.*

*Platforms of the release: Windows, Linux and Android, since the owner's decision of 2026-12-11
(`docs/ARCHITECTURE_DECISIONS.md`, ADR-010); macOS and iOS are left out. The series is unchanged:
it applies to the whole tree, and its patches for macOS stay in it. The leftovers that concern
macOS (the upstream bundle identifier in the manual update, the privilege scripts) stay listed;
they matter only if that platform comes back.*

### Pins

| Item | Value |
| --- | --- |
| Repository | `https://github.com/rustdesk/rustdesk` |
| Tag | `1.5.5` |
| Commit | `c8fcee54fa301850cbe22190e0c2dc38ba4f67bf` |
| Submodule `libs/hbb_common` | `4aa4ed26519b15ede45ca3fa5b955c687b4cd3ae` |
| Licence | GNU AGPL v3 (file `LICENCE`) |

`apply.sh` compares the checkout with both commits and refuses anything else, so a moved tag
cannot slip through.

### How the series is made and applied

Every change is a commit on top of the pinned commit, made in a scratch clone, and exported
with `git format-patch`. The files in `clients/mytel-remote/patches/` are those mails, applied
in file name order with `git apply` (first `hbb_common/`, then `rustdesk/`). They apply to a
checkout with LF and to one with CRLF line endings.

The patch series alone leaves the tree without artwork: the last patch deletes the upstream
icons because a text patch cannot carry sensible images. `apply.sh` copies the output of the
icon pipeline into the same paths, sets the product version and writes the build environment.
A tree that was only patched, without `apply.sh`, cannot be built.

### Patches

`hbb_common/0001`: identity and build-time server defaults.

- `config.rs`: `ORG` becomes `one.mytel`, `APP_NAME` becomes `MyTel-Remote`. The built-in ID
  server, relay server, API server and public key come from `MYTEL_DEFAULT_*` set at build time
  instead of the RustDesk public server and key.
- `build.rs`: reads the four variables, validates them (a key that is set must be a base64
  Ed25519 key; the Official placeholder fails here), and stops the build when one is not set.

`hbb_common/0002`: licence (2026-12-11).

- `Cargo.toml`, `src/fingerprint.rs`: `default_net` is removed, because its repository
  (`rustdesk-org/default_net` at `78f8f70c`) states no licence. `mac_address`, which was
  already the fallback, is the only reader of the hardware address. The servers made the same
  change in `docker/patches/hbb_common/0001`.

`rustdesk/`:

| # | Subject | What it changes |
| --- | --- | --- |
| 1 | brand: add product identity module | New `src/brand.rs` (display name, links, licence text). Window titles, tray, notifications and the About box use "MyTel Remote" |
| 2 | network: edition server defaults | No fallback to the RustDesk API server; the update check returns nothing; an address with `@public` is refused when the edition has no public server |
| 3 | linux: install under mytel-remote | Package name, paths, D-Bus name, desktop entries, systemd unit, RPM and AppImage metadata, DEBIAN scripts |
| 4 | windows: package metadata | Version resources, installer strings and links, MSI product name and manufacturer, licence notice |
| 5 | apple: own identifiers | Bundle identifiers, URL scheme, Xcode and export settings; the upstream developer team is removed |
| 6 | macos: privileged service labels | Service and daemon labels follow the organisation and app name at run time |
| 7 | android: application id | Application id, Kotlin package, manifest strings, splash image |
| 8 | ui: name, About box, links | Flutter constants, About boxes with product version and releases link, privacy and website links |
| 9 | l10n: Persian and UI locale | Missing Persian strings; the interface locale follows the chosen language |
| 10 | brand: remove the upstream artwork | Deletes 52 upstream images and SVG icons; adds a notice of modification to the README |
| 11 | licence: the lock file without `default_net` | Takes the package out of `Cargo.lock`. Every build is `--locked`, so the lock file has to agree with `hbb_common/0002`; no other package leaves it (each of the three it needed is used by others too) |
| 12 | security: the lock file on patched versions of crates with advisories | `Cargo.lock` only. Moves the crates that RustSec advisories name to the smallest version that clears the advisory and states no minimum compiler above the pinned one (12 crates), and the 10 packages they require; three are new. Made with `cargo update -p <crate> --precise <version>` on the applied tree, one crate at a time. Closes 13 advisories and 14 unsound ones; 22 stay open, with their reasons in `licenses/native-client/advisories-accepted.txt` (`docs/SECURITY_AUDIT.md`, section 7). The clients were built on this lock file on GitHub on 2026-12-11: Linux, Android and Windows (`docs/CLIENTS.md`, section 9) |

### Deviations from upstream and leftovers

Deliberate changes of behaviour:

1. **Two names.** The display name is "MyTel Remote"; the internal app name is `MyTel-Remote`.
   Upstream requires "alphanumeric and hyphen" for the internal name and derives the URL prefix,
   desktop entries and service names from it.
2. **Version.** The product version (`1.0.0` by default) is shown in the About box and in the
   packages. The crate version stays `1.5.5`: it is the version that peers and servers see and
   that gates features on the peer side.
3. **No update check.** `do_check_software_update()` clears the update URL instead of asking the
   API server. The code that downloads and installs an update is still in the tree but cannot
   run because the URL is always empty.
4. **Build environment is mandatory.** A build without `MYTEL_DEFAULT_*` stops. Upstream
   builds do not need it, so the upstream Docker and CI files of the tree cannot be used as they
   are.
5. **Signed-in features of the official package are not bundled**: the remote printer driver,
   the virtual display driver (`usbmmidd_v2`) and `WindowInjection.dll` (Windows privacy mode).
   Their licences were not verified for redistribution. On Windows those features are missing
   compared with the official client.

Left as upstream has it:

6. `custom.txt` and the configuration encoded in the executable name: the custom-client
   mechanism of upstream. It only activates with a signature by RustDesk, so it is inert here.
7. `src/manual_update.rs` still names the upstream macOS bundle identifier; the function fails
   closed and is not reached.
8. macOS privilege scripts are templates that still contain the upstream identifiers
   (`com.carriez.RustDesk_service` and similar); `correct_app_name` replaces them at run time.
9. Internal names: `librustdesk`, `rustdesk-portable-packer`, `RuntimeBroker_rustdesk.exe`,
   `RustDeskPrinterDriver`, the Xcode module name `RustDesk`, the Java class `ffi.FFI`.
10. Links to the upstream manual (`rustdesk.com/docs`), shown where upstream explains a
    platform limitation. The "Powered by RustDesk" string is shown only to custom clients.
11. Legacy interface files that no Flutter build uses: `src/ui/*.tis`, `res/rpm.spec`,
    `res/rpm-suse.spec`, the F-Droid metadata and the upstream README translations. They still
    carry the upstream name.
12. Right-to-left layout. Only the interface locale was made explicit. Not changed: about 50
    `Alignment.*Left`/`*Right` positions (most in `desktop_setting_page.dart`,
    `desktop_home_page.dart`, `peer_card.dart`, `popup_menu.dart`), 46 `EdgeInsets.only(left:`
    or `right:` margins, and the pop-up menus, which upstream opens on the right side only
    ("Only support right side (TextDirection.ltr) for now"). Each needs a look at a running
    Persian interface before it is touched. Rendering on a device is unverified.

### Verifying and regenerating

Checks that were run on the series as committed:

```sh
git clone --branch 1.5.5 https://github.com/rustdesk/rustdesk.git
cd rustdesk && git submodule update --init libs/hbb_common
path/to/repo/clients/mytel-remote/apply.sh --repo . --edition universal
```

- `git apply --check` and `git apply` of the series on a fresh clone with LF and on one with
  `core.autocrlf=true`: both applied, and the resulting trees were identical to the trees the
  patches were made from.
- `apply.sh` end to end on both clones; a second run, a dirty tree, a subdirectory and the
  wrong commit are refused.
- Upstream's own patch helpers still work on the applied tree:
  `.github/patches/apply_flutter_3.44_source_patches.sh` and
  `.github/patches/flutter_3.22_bridge_pubspec.lock.diff` (the build workflows use both).
- Syntax of the edited files with tree-sitter. Nothing was compiled.

Patch 12 was checked on 2026-12-11 on a fresh clone: `apply.sh` ran end to
end with the 12 patches (it applies `git apply --check` first), and the
`Cargo.lock` of the tree was byte for byte the one the `cargo update` steps
made. With cargo 1.75.0, `cargo metadata --locked` and `cargo tree --locked`
for the 13 builds of the five workflows read the new lock file. At that check
nothing was built from it (`docs/SECURITY_AUDIT.md`, section 7.6). After the
merge, on 2026-12-11, the three platforms that stay were built on it on
GitHub, by hand at `758c7e4`: Linux (run 48843277823), Android (48843319498)
and Windows (48843255126) passed, unsigned, and none was started on a
device.

To change the client, make the change as a new commit in a scratch clone of the pinned commit,
run the checks above, export with `git format-patch`, and replace the files in `patches/`.
Renumber if a patch is inserted in the middle.

### Moving to a newer upstream version

1. Change the tag and both commits above, in `apply.sh` and in the workflows.
2. Rebase the series on the new commit; every conflict is a place where upstream changed
   something the client depends on.
3. Repeat the checks of the previous section, then run every workflow and the whole checklist
   `clients/mytel-remote/compatibility-checklist.md`.
4. Check the new upstream tree for additions that contact RustDesk servers, for new identifiers
   and for new artwork; `inspect-artifact.sh` fails on the identifiers that must not be there.
5. Re-read `LICENCE` and the licences of the submodules of the new version for
   `docs/CLIENTS.md`.

## Servers: CortenDesk Server v1.5.1

*Owner: the operations workstream.*

### Pins

| Item | Value |
| --- | --- |
| Repository | `https://github.com/marcpope/cortendesk-server` |
| Tag | `v1.5.1` (`a0b469ed`), imported as a git subtree under `upstream/cortendesk-server` in `732cc8b` |
| Submodule `libs/hbb_common` | `https://github.com/rustdesk/hbb_common` at `229b904508364c8997aad0fb5af57effac859f60` |
| Licence | GNU AGPL v3 (file `LICENSE` in the tree) |

The tree itself is a plain directory of this repository and carries its changes as ordinary
commits (`git log -- upstream/cortendesk-server`). `libs/hbb_common` stays a submodule at the
pinned commit, untouched: its changes are patches.

### Patches to the shared library

`docker/patches/hbb_common/` holds one patch per change, applied in file name order to the
pinned commit. Two places apply them, and they must stay the same:

- the server stage of `docker/Dockerfile`, which fetches the submodule at the pinned commit;
- `scripts/ci/servers-test.sh`, the `servers` job of the `ci` workflow.

`upstream/cortendesk-server/Cargo.lock` is generated with the patches applied, so that
`cargo build --locked` holds. After a change to a patch or to the manifest of the library,
regenerate it in the image of the server stage and commit it.

| # | Subject | What it changes |
| --- | --- | --- |
| 1 | licence: drop `default_net`, whose repository states no licence | `Cargo.toml` loses the dependency; `src/fingerprint.rs` reads the hardware address with `mac_address` only (it was already the fallback). No server calls that function. The native client's series is to carry the same change before its first release (`docs/CLIENTS.md`) |

The upstream `NOTICE` describes `libs/hbb_common` as used unmodified; from patch 1 on that is
no longer so, and `THIRD_PARTY_NOTICES.md` says what was changed.

### Verifying

`scripts/ci/servers-test.sh` runs `cargo test --locked` of the whole tree in the image of the
server stage, bounded. Measured on 2026-12-10 with patch 1: 105 passed, 0 failed
(`hbb_common` 50, `hbbr` 15, the integration tests of `hbbs` 40).
