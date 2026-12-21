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

## Console: CortenDesk v1.24.2

*Owner: the console workstream.*

### Pins

| Item | Value |
| --- | --- |
| Repository | `https://github.com/marcpope/cortendesk` |
| Tag | `v1.24.2` (`1c113795b43707134021557eb3ac522012d8d243`), reached on 2026-12-21 by the merge below. The first import was `v1.24.0` (`af723feb`), in `09bb4b9`, tag `upstream/cortendesk-v1.24.0` |
| Tag of this repository | `upstream/cortendesk-v1.24.2`, on the subtree commit of the release (step 10 of the sync). It does not exist while the merge waits in its work tree, resolved and not committed; until then `78e3bb4` (the squash commit, in the object store) stands for the release |
| Licence | GNU AGPL v3 (file `LICENSE` in the tree) |

The tree is a git subtree: a plain directory of this repository whose changes
are ordinary commits (`git log -- upstream/cortendesk`). The statement of
modifications the licence asks for is `upstream/cortendesk/CHANGES.md`.

### How the first import was made, and what follows from it

`09bb4b9` is a merge commit with two parents: our line of that day and a
squash commit, `ab3f252`, whose tree is the upstream tree of `v1.24.0` at its
root and whose message is `Squashed 'upstream/cortendesk/' content from commit
af723fe`. That is what `git subtree add --squash` makes. The upstream history
is not in the history of this repository, so a later upstream commit has no
merge base with our line: `git merge` of the upstream commit itself refuses
the merge as unrelated histories, and would add every upstream file afresh.

### How the sync of 2026-12-21 was made

1. `git fetch <clone of the upstream> refs/tags/v1.24.2` brought the commit
   into the object store: no branch, no tag.
2. The squash commit of the new release was made the way `git subtree pull
   --squash` makes it: `git commit-tree FETCH_HEAD^{tree} -p ab3f252 -m
   "Squashed 'upstream/cortendesk/' content from commit 1c11379"`, which is
   `78e3bb4`: the tree of `v1.24.2` at its root, with the squash of `v1.24.0`
   as its parent. From then on the merge base is `ab3f252`.
3. `git merge --no-ff --no-commit -s subtree -X subtree=upstream/cortendesk
   78e3bb4`. The subtree strategy moves the base and the new tree under the
   prefix, so the merge is, file by file: base = the file of `v1.24.0`, ours =
   our file, theirs = the file of `v1.24.2`.
4. Ten files conflicted. Six are built assets under `public/rdclient/` (made
   again, step 7) and two are lock files (steps 5 and 6). The other two are
   sources of the browser client where both sides had changed the same line,
   and both changes were kept: `webclient/src/core/contracts.ts` (the type
   `SessionConfig`: our field `productName`, upstream's `webrtc.hairpinCidrs`)
   and `webclient/src/ui/common.ts` (`buildSessionConfig`: our line that
   passes `productName`, upstream's `...hairpin(g.webrtc)` on the next line).
5. `composer.lock` was not merged by hand. Our lock is the base; in the PHP
   test container (Composer 2.11.3, PHP 8.5.13) `composer update` moved the
   packages upstream had bumped, each held to the version upstream locked
   (`--with <package>:<version>`). Of the 27, twenty moved and seven were
   already there; nothing was added or removed, and our development packages
   (Pest 5, PHPUnit 13, Larastan, PHPStan) stay as they were. Four Symfony
   components that our lock kept on the 8.2 line took the fix of that line,
   8.2.2, where upstream locks 8.1.15 (`DEPENDENCY_GRAPH.md`, section 4.3).
6. `webclient/package-lock.json` was not merged by hand and was not taken
   from upstream: that file locks the versions before the five updates of
   2026-12-11 (`DEPENDENCY_GRAPH.md`, section 4.1), and `npm ci` refuses it
   against our `package.json` (eight entries out of sync). Our lock is the
   base; `npm update` of the packages upstream had moved brought exactly
   upstream's 21 changes of version, all of packages used to build and test.
7. `public/rdclient/` was built again with `npm run build` in
   `upstream/cortendesk/webclient`, from the merged sources. The four chunks
   under `chunks/` are byte for byte those of `3e0307d`.
8. Two files that the merge touches were formatted with Pint, because the
   continuous integration requires a file it touches to be clean
   (`scripts/ci/pint-changed.sh`): `app/Services/OidcUserResolver.php` and
   `tests/Feature/WebClientBootstrapTest.php`. Whitespace and two `use`
   lines; no change of behaviour.
9. Everything upstream changed lies under `upstream/cortendesk/`: 42 paths,
   exactly the ones upstream touched between `v1.24.0` and `v1.24.2`. Nothing
   is at the top level of the repository; `VERSION`, `RELEASED` and
   `README.md` of the console are upstream's files under the prefix.
10. The tag `upstream/cortendesk-v1.24.2` is **not on the merge commit**.
    `THIRD_PARTY_NOTICES.md` states the modifications of this project as the
    difference between that tag and a release tag, under `upstream/cortendesk`,
    and that difference must show all of them, those made before a sync
    included. The merge commit of a sync holds them already. So the tag goes
    on a **subtree commit of the release**: a commit that no branch contains,
    whose tree is the tree of the release under `upstream/cortendesk/` and
    nothing else, with the import as its parent (so the difference between
    the two tags is what upstream changed). The first import needed no commit
    of its own: `09bb4b9` held nothing but the upstream tree under the
    prefix. Made when the merge is finished, in any checkout of this
    repository (both objects are in its store):

    ```sh
    inner=$(printf '040000 tree %s\tcortendesk\n' "$(git rev-parse 78e3bb4^{tree})" | git mktree)
    tree=$(printf '040000 tree %s\tupstream\n' "$inner" | git mktree)
    commit=$(git commit-tree "$tree" -p 09bb4b9 -m "Squashed 'upstream/cortendesk/' content from commit 1c11379")
    git tag upstream/cortendesk-v1.24.2 "$commit"
    git diff --stat upstream/cortendesk-v1.24.0 upstream/cortendesk-v1.24.2 -- upstream/cortendesk | tail -n 1   # 42 files changed, 1188 insertions(+), 361 deletions(-)
    git diff --stat upstream/cortendesk-v1.24.2 HEAD -- upstream/cortendesk | tail -n 1                         # the modifications of this project
    ```

    Checked on 2026-12-21 with the commit made in a throwaway object
    directory, no tag: the difference between the two tags under the prefix
    is upstream's own difference between `v1.24.0` and `v1.24.2`, patch for
    patch; from the subtree commit to the merged tree of the sync, 746 files
    differ (43,219 lines added, 3,657 removed) — the modifications of this
    project.

### What the sync brings

From upstream's notes of the two releases, as they read in our tree:

- **Security updates of the PHP packages.** Before the sync `composer audit`
  listed 30 advisories for the lock of the console, in nine packages (Guzzle,
  Livewire, six Symfony components, `vlucas/phpdotenv`); after it none
  (`DEPENDENCY_GRAPH.md`, section 4.3).
- **Sign-in with a username in any letter case** (`Admin` finds `admin`) on
  every database, where SQLite used to compare names with their case. A name
  that fits two accounts that differ in case only signs in to neither, and a
  new account or invitation is refused when another account has the name in
  another case.
- **Fleet diagnostics** read the relay server of the environment again when
  the saved setting is the same address.
- **Browser client, address books:** an entry without a password of its own
  signs in with the default password of its book, as a desktop client does.
- **Browser client, sessions:** WebRTC between two parties on the same
  network behind a NAT that does not hairpin, with the new setting
  `CORTENDESK_WEBRTC_HAIRPIN_CIDRS` (below); a custom scale on touch screens.
- `VERSION` and `RELEASED` of the console are upstream's (`1.24.2`,
  2026-12-19). The entry point of the product image names the product
  version to the console (`CORTENDESK_API_VERSION`), so a user of the product
  reads no change there; a development stack that sets neither shows
  `v1.24.2` in the foot of the sidebar and in the About box.

### The new setting

`CORTENDESK_WEBRTC_HAIRPIN_CIDRS` is an internal name of the console
(`config/cortendesk.php`), empty by default: with it empty the browser client
behaves as before. It is covered the way the other internal settings are:

- `docker/compose.yml` hands the whole `.env` to the container (`env_file`),
  and the entry point runs `php artisan config:cache` at every start, so a
  line put into `.env` under that name reaches the console. Measured on
  2026-12-21 in the PHP container: with the variable in the environment of
  the start and not in the environment of the process that reads the
  configuration (what a php-fpm worker sees), the cached configuration holds
  it, and `IceServers::hairpinCidrs()` returns the networks that parse.
- It is not listed in `docker/.env.example` nor in
  `docs/CONFIGURATION_CONTRACT.md`: neither lists internal names of the
  console, by the rule of that contract.
- The installer without a container keeps a setting put in by hand in its
  settings file (`native/install-native.sh`) and hands it to the services;
  it is not one of the settings that installer takes from its environment.

### Proof that the local changes survived

`MytelRemote-work/diag/us-proof.txt` compares, for each of the 42 paths, four
versions of the file: upstream `v1.24.0`, ours before the merge (`3e0307d`),
upstream `v1.24.2` and the merged file. Result of 2026-12-21:

- 33 files merged as text: the lines we had added to and removed from
  `v1.24.0` are the same before and after the merge, and every region
  upstream changed is intact.
- `webclient/src/core/contracts.ts`: the one line both sides changed. The
  merged line is upstream's line plus exactly the text we had inserted
  (character by character; `common.ts`, the other conflict, merged as text).
- Eight files made again, compared with both sides instead: `composer.lock`
  (20 versions changed, all to what upstream locks; 135 entries before and
  after), `webclient/package-lock.json` (21 versions changed, equal to
  upstream's changes; 124 entries before and after) and the six built assets.
- The two files of step 8 were files we had never changed, so each differs
  from `v1.24.2` by Pint's change alone (2 lines added and 4 removed in the
  one, 8 and 6 in the other), and Pint run on the merge result as it was
  before gives the staged file, by blob id.
- Files upstream did not touch are identical to `3e0307d`, inside the
  subtree and outside it: the paths the merge staged are exactly the 42. The
  local edits made for the sync besides the merge — the documents, the
  default of `CONSOLE_VERSION` in `docker/Dockerfile`, the notices, the
  licence inventory and `upstream/cortendesk/CHANGES.md` — are listed in
  `MytelRemote-work/diag/us-proof-edits.txt`, and the script fails on any
  other path.
- The script was tried with a wrong file in the place of a right one, three
  times: an upstream change missing, a local change lost, and a local change
  lost in one file while all others are right. Each run ends `RESULT: NOT
  PROVEN`.

### Verifying and regenerating

The runs of 2026-12-21 on this tree, with their summary lines, are in
`docs/TEST_REPORT.md` (update of 2026-12-21). To rebuild what is built:
`npm ci && npm run build` in `upstream/cortendesk/webclient`; to make the
lock of the console again, the command of step 5 in the PHP test container
(`scripts/dev/test-php.sh` names the image and the volumes).

### Moving to a newer upstream version

1. Fetch the tag, make the squash commit of the new release with the squash
   commit of the release before it as its parent (`78e3bb4` after this sync),
   and merge it with the subtree strategy, as above. Do not merge the
   upstream commit itself.
2. Resolve, keep both sides, and make the lock files and the built assets
   again rather than merging them. Hold the PHP packages to the versions
   upstream locks unless our lock is ahead of upstream on another line.
3. Run `us-proof.txt`, then every check of `docs/TEST_REPORT.md` for the
   console and the browser client, the whole suite on MariaDB **and** MySQL.
4. Run Pint on every PHP file the merge touches: a file that was never
   touched before may not be clean under the rule set of this repository.
5. Update the pins of this section, `docs/ARCHITECTURE_DECISIONS.md`,
   `docs/DEPENDENCY_GRAPH.md`, the acceptance records ARC-001,
   `THIRD_PARTY_NOTICES.md`, the default of `CONSOLE_VERSION` in
   `docker/Dockerfile`, `upstream/cortendesk/CHANGES.md` and the licence
   inventory; and set the tag `upstream/cortendesk-v<version>` on a subtree
   commit of the release (step 10 of the sync above), not on the merge
   commit.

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
