# MyTel Remote — Dependency graph

What depends on what: the upstream sources the product is built from, the
processes of a running installation, the modules of the code and the locked
packages. Read it with `docs/ARCHITECTURE_DECISIONS.md` (why the pins are what
they are), `docs/UPSTREAM_SYNC.md` (how an upstream change is taken) and
`THIRD_PARTY_NOTICES.md` (licences; `docs/LICENSING.md` says what they oblige).

Last updated: 2026-12-21. Nothing here describes the owner's own installation.

## 1. Upstream sources

| Tree of this repository | Taken from | Pinned revision | Used for |
| --- | --- | --- | --- |
| `upstream/cortendesk` | `marcpope/cortendesk` | `v1.24.2` (`1c11379`), tag `upstream/cortendesk-v1.24.2` on the subtree commit of the release (`UPSTREAM_SYNC.md`, the console section); first imported at `v1.24.0` (`af723feb`, tag `upstream/cortendesk-v1.24.0`), brought to `v1.24.2` on 2026-12-21 | the console (Laravel, Livewire, Blade) and the browser client (`webclient/`) |
| `upstream/cortendesk-server` | `marcpope/cortendesk-server` | `v1.5.1` | the ID server (`hbbs`) and the relay server (`hbbr`) |
| `upstream/cortendesk-server/libs/hbb_common` | `rustdesk/hbb_common` | submodule, commit `229b9045` | the protocol types both servers are built with |
| `clients/mytel-remote/patches` | applied to a fresh clone of `rustdesk/rustdesk` | `1.5.5` (with `libs/hbb_common` at `4aa4ed2`) | the native clients (Windows, Linux, macOS, Android, iOS; macOS and iOS are left out of the release since 2026-12-11, ADR-010); 2 patches for `libs/hbb_common` and 12 for the repository |

Rule: MyTel code lives in clearly named modules next to the upstream trees and
in `app/MyTel`, `config/mytel.php`, `lang/*/mytel*.php` and the `mytel-*.css`
files inside the console. Files of the upstream trees are changed only where a
documented reason exists, so that an upstream update can be taken as a diff.

The modifications are stated where the licence asks for them: the console in
`upstream/cortendesk/CHANGES.md` (since `aba61ee`; the image copies it to
`/app/CONSOLE-CHANGES.md`), the servers in `upstream/cortendesk-server/CHANGES.md`,
the native clients in the dated patch series.

## 2. A running installation

One container holds everything of the product — the console, the browser
client, the ID server and the relay server — and the ports are those of the
RustDesk protocol, so unmodified RustDesk clients interoperate. The variants
add containers: MariaDB as a private service, and with built-in TLS a proxy of
its own in front.

```text
  technician's browser
    │  HTTPS 443  (TLS ended by the proxy container of the built-in variant, or by a proxy in front of the stack)
    ▼
  nginx ─► php-fpm: console pages (Laravel, Livewire) ─► SQLite (default) or MariaDB
    │      browser client (built TypeScript)            (one database, shared with hbbs)
    │      scheduler
    ├─► hbbs  (ID server)      TCP 21116, UDP 21116   registration, hole punching
    │        TCP 21115                              probe and HTTP endpoints
    │        TCP 21118                              WebSocket: browser clients
    └─► hbbr  (relay server)   TCP 21117             relayed sessions of native clients
             TCP 21119                              WebSocket: relayed browser clients

  native clients ── TCP 21115–21119, UDP 21116 ──► the same container
```

- `hbbs` asks the console for the device policy (`CORTENDESK_CONSOLE_URL`):
  a device the console has disabled or not approved is refused.
- The console and the servers share the database: devices, strategies, tokens
  and audit records written by one are read by the other.
- The console serves the RustDesk client protocol routes (`/api/login`,
  `/api/heartbeat`, `/api/sysinfo`, `/api/audit/*`, `/api/server/*`) next to
  its own pages and the administrator API (`/api/v1`).

## 3. Modules of the code

An arrow reads "depends on".

| Module | Depends on | Depended on by |
| --- | --- | --- |
| `app/MyTel/Tenancy` (`Tenant` scope, `BelongsToOrganization`, `OrganizationAssignment`, `OrganizationAuditScope`, `OrganizationRegistry`, `SystemRoles`, `DefaultOrganization`, `ClientTokenUser`) | every model that carries `organization_id`, `ClientToken`, `User` | the console pages, the Livewire components, the client protocol routes, the administrator API, the seeders (`OrganizationSeeder` runs at every start) |
| Security settings (`config/mytel.php`): `App\Support\PasswordRules`, `SecurityHeaders`, `MyTelSecuritySeeder` | configuration and environment only | every form that sets a password, the first-boot seeders, every HTTP response |
| Brand (`config/brand.php`): `ProductNameLoader`, the design system (`design-system/`, `mytel-*.css`), the product mark (`branding/png/icon-256.png`) | configuration; the mark is written by the brand build to `public/rdclient/logo.png` of the browser client | every translation line with `:product`, the layouts, the e-mail layout, the browser client, the share page |
| Locales (`lang/en`, `lang/fa`, thirteen optional catalogs, `App\Support\Locale`, `lang:check`) | the brand name for `:product` | every page, e-mail and the browser client |
| `routes/api.php` (administrator API, version 1) | the services and models of the console, the tenant scopes | API tokens (`ClientToken`, hashed), automation and integrations |
| `webclient/` (TypeScript) | the console (`/webclient`, the message catalog of the active language), `hbbs` and `hbbr` over WebSocket | the browser |
| `upstream/cortendesk-server` (`hbbs`, `hbbr`) | the console over HTTP (device policy), the shared database | native and browser clients |
| `docker/`, `installer/` (image, Compose, `install.sh`, the `mytel-remote` command line) | the console, the built browser client, the two servers | every installation |
| `website/wordpress/mytel-remote-pages` (the website plugin) | WordPress 6.5 or newer and PHP 8.0 or newer, with nothing else installed; at run time the public GitHub Releases API of the configured repository, called from the server without a token and cached for fifteen minutes, and as an optional setting the Vazirmatn stylesheet the site already serves (`website/README.md`) | the company site. It is not installed on the live website |

No MyTel module is used by an upstream file, except through the extension
points the upstream offers (`config/brand.php`, the translation loader, the
Livewire components of the organizations pages).

## 4. Locked packages

| Component | Lock file | Direct dependencies |
| --- | --- | --- |
| Console | `upstream/cortendesk/composer.lock` | `laravel/framework` 13.46, `livewire/livewire` 4.4.13, `guzzlehttp/guzzle` 7.19.1, `firebase/php-jwt`, `bacon/bacon-qr-code`, `spomky-labs/otphp`, PHP 8.3 or newer (8.5 in continuous integration); development: Pest, PHPStan and Larastan, Pint, Faker, Mockery, Collision. Since the update of 2026-12-11 (section 4.1) the development packages — Pest 5.4.0 and what it brings — need PHP 8.4.1 or newer; the packages a production installation installs do not. Since the sync of 2026-12-21 (section 4.3) the Symfony components are on 8.1.15 and 8.1.14, and on 8.2.2 where the lock was on the 8.2 line (`console`, `finder`, `process`, `string`) |
| Browser client | `upstream/cortendesk/webclient/package-lock.json` | runtime: `@xterm/xterm`, `@xterm/addon-fit`, `jmuxer`, `libsodium-wrappers`, `tweetnacl`, `zstddec`; development: TypeScript, esbuild, Vitest, happy-dom, ts-proto, Buf, ws. On 2026-12-11, after the updates of section 4.1: `jmuxer` 2.1.4, `zstddec` 0.3.4, Vitest 5.1.2, ts-proto 2.24.2, `@types/node` 26.6.11. On 2026-12-21, with the sync of section 4.3: `vite` 8.4.4, `rolldown` 1.5.1, `postcss` 8.5.35 (development only) |
| ID and relay servers | `upstream/cortendesk-server/Cargo.lock` | `hbb_common`, tokio with tungstenite, sqlx (SQLite), serde, sodiumoxide and the rest of the Rust tree; 7 dependencies come from git repositories (7 forks of the RustDesk organisation and `open-trade/async-speed-limit`); the patch `docker/patches/hbb_common/0001` drops `default_net`, and `hbb_common` (a submodule) states no licence. Twelve vulnerabilities were found on this lock on 2026-12-11; the lock update of `74e0ab1` closed six, and six are accepted with their reason (section 4.2) |
| Native clients | `Cargo.lock`, `pubspec.lock` and `vcpkg.json` of the applied RustDesk tree | since `aba61ee` (2026-12-11): `Cargo.lock` holds 1024 packages, all still reached from the workspace; since the lock update of 2026-12-11 (`clients/mytel-remote/patches/rustdesk/0012`) it holds 1028. The package `default_net`, which stated no licence, is gone (`clients/mytel-remote/patches/hbb_common/0002` and `patches/rustdesk/0011`); the hardware address is read with `mac_address` only. The crate of a similar name that the client keeps, `default-net` from `rustdesk-org/netdev` at `cda9ab9d`, states MIT. Since `cc4856d` (2026-12-11) the dependency lists exist: `licenses/NATIVE_CLIENT.md` and `licenses/native-client.json`, 1028 Rust crates and 213 Flutter and Dart packages, with the findings that wait for the owner (`LICENSING.md`, section 8); the advisories of RustSec that stay open in the lock file, with the reason of each, are in `licenses/native-client/advisories-accepted.txt` (`SECURITY_AUDIT.md`, section 7). The two lock files of the applied tree are kept as evidence under `licenses/native-client/locks/` (the copy of `Cargo.lock` has 1028 package entries); they are not in the product image since `825bda8` |
| Website plugin | none (no dependency of its own) | — |

The checks of the website package need tools of their own, not shipped with
it: PHP 8.0 or newer, Python 3.8 or newer, a Playwright installation, Docker
with curl and python3, and GNU gettext (`website/README.md`).

The licence of every locked package, of the images and of the files in the tree is in
`licenses/INVENTORY.md`, regenerated by `scripts/ci/license-inventory.sh` and checked by the
`Licence inventory` job of the `security` workflow (`docs/LICENSING.md`).

Dependency advisories are a job of the `security` workflow (`composer audit
--locked`, `npm audit`, `cargo audit` on the lock file evidence of the native
client since the job `cargo-audit` of 2026-12-11, and since `74e0ab1` on the
lock file of the servers, against a list of accepted advisories; Trivy on the
image), as is
the licence inventory; pull
requests get a dependency review, and Dependabot keeps the manifests and the
actions current (`.github/dependabot.yml`). On 2026-12-11 the alerts of the
repository could not be read with the token of the engineering machine; the
advisories of section 4.2 were read from the dependency graph by the
coordinator of the project on that day, and in the night with the advisory
check of the repository. Update one component at a time, run the
whole console suite on MariaDB **and** MySQL after a change to the console's
lock file (the two databases differ in details such as the spelling of JSON
columns), and keep the lock files committed.

### 4.1 Dependency updates of 2026-12-11

Nine pull requests of the dependency updater were evaluated and merged on
2026-12-11; none is open. (Until the afternoon of that day this section said
the proposals were being evaluated and named four merges.) Each was tested on a
local merge of its head with the main of that moment — the whole console suite
on MariaDB 10.6 and on MySQL 8.4, `lang:check`, `composer validate --strict`,
PHPStan (Larastan) and Pint for the console; `npm ci`, the build, the type
check and the unit tests for the browser client (`TEST_REPORT.md`, section 3) —
and merged with `--match-head-commit`. `d214a04` is the first revision after
the last of them.

| PR | Package | Kind | Merge |
| --- | --- | --- | --- |
| 2 | `actions/upload-artifact` 4.6.2 → 7.0.2 | action | `5b86659` |
| 12 | `jmuxer` 2.1.1 → 2.1.4 | npm, runtime, patch | `7966713` |
| 8 | `mockery` 1.6.12 → 1.6.15 (`hamcrest-php` 2.1.1 → 3.0.0) | composer, development, patch | `ab0cf3a` |
| 10 | `zstddec` 0.1.0 → 0.3.4 | npm, runtime, minor | `8c95571` |
| 9 | `vitest` 5.0.3 → 5.1.2 (`vite` 8.3.4 → 8.4.1) | npm, development, minor | `4d9b016` |
| 7 | `laravel/pint` 1.29.3 → 1.32.3 | composer, development, minor | `83151c5` |
| 4 | `ts-proto` 2.12.0 → 2.24.2 (`@bufbuild/protobuf` 2.13.0 → 2.17.0) | npm, development, minor | `8db58dd` |
| 3 | `pestphp/pest` 4.7.5 → 5.4.0 (PHPUnit 12.5.30 → 13.4.7) | composer, development, major | `1078e0b` on the remote, taken into the line with `1902041` |
| 6 | `@types/node` 22.20.5 → 26.6.11 (`undici-types` 6.21.0 → 8.9.0) | npm, development, major | `bf0620d` on the remote, taken into the line with `4caaf15` |

What that work left behind:

- **PHP 8.4.1 for the development tooling.** Pest 5 and PHPUnit 13 need PHP
  8.4.1 or newer, and the lock file holds them since PR #3: the development
  packages no longer install on PHP 8.3. `composer.json` still states `php:
  ^8.3`, which is right for production, where those packages are not
  installed (`COMPATIBILITY_MATRIX.md`). The suite was not run on PHP 8.3, 8.4
  or 8.6.
- **Metadata of the lock file.** The composer merges reset `plugin-api-version`
  from 2.11.0 to 2.9.0 and changed `published-time` on about 16 entries:
  metadata only.
- **Red checks on four pull requests before anyone touched them.** On PRs 4, 6,
  8 and 10 every job failed at the step that checks the source out
  ("No url found for submodule"; runs of 2026-12-10 11:54 UTC). The later run
  on a pull request (PR #2, 2026-12-11 11:19 UTC, run 48771924340) was green in
  `ci`. The cause of the earlier failure was not determined.
- **The bundle of the browser client.** It was built again from the current
  lock file in `8b7f53a`; `session.worker.js` grew from 1,088,887 to 1,124,364
  bytes, `app.js` is unchanged (`TEST_REPORT.md`, section 3).

### 4.2 Advisories known on 2026-12-11

**The servers (`upstream/cortendesk-server/Cargo.lock`).** The dependency graph
of GitHub showed four alerts there, and until the night of 2026-12-11 this
section spoke of four. The advisory check of the repository, run by hand on
the lock file in that night (`cargo audit` 0.23.0, the advisory database of
RustSec at `9af89d8d`, with an empty list), found **twelve vulnerabilities**.

The lock update of `89fce74`, merged as `74e0ab1`, closed six of them:

| Crate in the lock | Was | Is | Advisories closed |
| --- | --- | --- | --- |
| `serde_json` | 1.0.151 | 1.0.157 | RUSTSEC-2026-0650, RUSTSEC-2026-0649, RUSTSEC-2026-0659 |
| `zstd` | 0.13.3 | 0.13.4 | RUSTSEC-2026-0391 |
| `zstd-safe` | 7.3.0 | 7.4.0 | RUSTSEC-2026-0398, RUSTSEC-2026-0403 |

`zstd-sys` moved with them, from 2.1.2+zstd.1.5.7 to 2.2.0+zstd.1.6.0.

Six stay open. They are accepted with their reason in
`licenses/server-advisories-accepted.txt`, and they are not fixed:

| Crate in the lock | Alert | Compiled into the server | Reason accepted |
| --- | --- | --- | --- |
| `rsa` 0.9.10 | RUSTSEC-2023-0071 (CVE-2023-49092, the Marvin Attack: key recovery through timing side channels of the private key) | no; it is in the lock only | the fix is 0.10.0, a breaking major version that the driver does not use, and the crate is not built into the server |
| `crypto-bigint` 0.5.5 | RUSTSEC-2026-0387 | no; it is in the lock only | its fix is a breaking version |
| `curve25519-dalek` 4.1.3 | RUSTSEC-2026-0620 | no; it is in the lock only | its fix is a breaking version |
| `users` 0.11.0 | RUSTSEC-2025-0040 (CVE-2025-5791: `root` is appended wrongly to the supplementary groups of a user and to the group access list of the current process; privilege escalation if a caller uses it for access control) | yes | there is no fixed version (the crate is unmaintained; a maintained fork exists: `uzers`), and nothing under the two `src/` trees calls it |
| `libsqlite3-sys` 0.30.1 | RUSTSEC-2026-0459 (CVE-2026-119375; the C SQLite it bundles) | yes | the fix needs a major upgrade of the database driver: a follow-up |
| `url` 2.5.8 | RUSTSEC-2026-0592 | yes | the fault is in `Url::origin()`, and nothing under the two `src/` trees calls it: a follow-up |

The two other alerts of the dependency graph (`users` GHSA-jcr6-4frq-9gjj and
`atty` GHSA-g98v-hv3f-hcfr) are an unsound and an unmaintained finding of
RustSec: they fail no job and they are on no list.

Read in the lock on 2026-12-11: `rsa` is a dependency of `sqlx-mysql` 0.8.6,
`users` of `hbb_common` 0.1.0, and `atty` of `clap` 2.34.0, `env_logger` 0.9.3
and `flexi_logger` 0.22.5. The server enables of sqlx only `runtime-tokio`,
`sqlite`, `macros`, `chrono` and `json` (`Cargo.toml`), and the installation
uses SQLite; the MySQL driver is in the lock because a lock lists every
optional dependency.

The coordinator of the project read the sources on the same day. It is a
reading, not a test:

- The MySQL driver uses `rsa` to encrypt a password with the public key of the
  database server. It holds no private key and decrypts nothing, which is the
  operation the attack needs.
- No file under `src/` of the server or under `libs/hbb_common/src/` calls
  `users`.
- The advisory of `atty` is an unaligned read on Windows. The server binaries
  are built for Linux.

**Measured on 2026-12-11.** `cargo tree --locked -p hbbs -e normal,build` was
run in the server stage of the image built from `2b6d108`, once for the target
the server is built for (`x86_64-unknown-linux-musl`) and once for all targets:

- `rsa` is in neither dependency graph. It is in the lock and is not built
  into the server.
- The sqlx crates in the graph are `sqlx`, `sqlx-core`, `sqlx-macros` and
  `sqlx-sqlite` only.
- `hbbs` builds the three binaries of the server: `hbbs`, `hbbr` and
  `cortendesk-utils`.
- `users` 0.11.0 and `atty` 0.2.14 are in the graph for the host target, so
  they are compiled in. The reading above stands for them: no source of the
  server calls `users`, and the defect of `atty` is on Windows while the server
  is built for Linux.

**Measured again in the night, on the new lock.** `cargo tree`, run in the
server stage built from the lock file of `74e0ab1`, finds `rsa`,
`crypto-bigint` and `curve25519-dalek` in neither dependency graph of the
server binaries, and `users`, `libsqlite3-sys` and `url` compiled in.

So six advisories are closed by the lock update and six are accepted with
their reason, two of them as follow-ups. Since `74e0ab1` the job `cargo-audit`
of the `security` workflow reads this lock file against
`licenses/server-advisories-accepted.txt`, beside the lock file of the native
client; the check passed on the new lock, and on GitHub (DEF-036;
`SECURITY_AUDIT.md`, section 2.10). The installation ran the image of
`74e0ab1` from its fifth upgrade (CHG-017) and runs the one of `e87467f`,
built from the same lock file, since the sixth (CHG-018); the server binaries
of both name `serde_json-1.0.157`, and the `zstd` crates were not read in them.

**The native client (the evidence copy).** The lock file of the native client
holds crates with known advisories, among them `openssl` 0.10.68,
`libgit2-sys`, `git2`, `idna`, `glib`, `time`, `rand`, `crossbeam-channel` and
`rpassword` (22 open alerts when they were read on 2026-12-11). On 2026-12-11 at 14:44 UTC the dependency graph started nine
security-update jobs for the evidence copy of that lock
(`licenses/native-client/locks/Cargo.lock`). All nine failed with `Cargo.toml
not found` — there is no manifest next to that file — so no pull request was
opened, and the alerts stay until someone acts on them:

| Crate | Run |
| --- | --- |
| `rand` | 48805674850 |
| `time` | 48805675157 |
| `crossbeam-channel` | 48805675271 |
| `glib` | 48805675297 |
| `libgit2-sys` | 48805676084 |
| `openssl` | 48805676161 |
| `rpassword` | 48805676358 |
| `git2` | 48805675884 |
| `idna` | 48805677426 |

The lock update of 2026-12-11 (patch 12 of the series) closes 13 of the 35
advisories of RustSec that the lock carried; 22 stay open (22 open alerts when
they were read on 2026-12-11), each with its reason (`SECURITY_AUDIT.md`,
section 7). On 2026-12-11 at 18:05 UTC the dependency graph started seven
security-update jobs again, on `758c7e4`, for the evidence copy of the new
lock: `git2` (48843417543), `rpassword` (48843417680), `idna` (48843417822),
`glib` (48843418175), `time` (48843418326), `openssl` (48843418726) and
`libgit2-sys` (48843421238). All seven failed; their logs were not read.
`rand` and `crossbeam-channel` were not named again. Whether the alerts
themselves closed on GitHub was not read. The Windows, Linux and Android builds
were started again on that lock file, by hand on `758c7e4`; macOS and iOS are
not rebuilt on it, by decision of the owner (ADR-010).

**The image.** The image scan of the `security` run at `d214a04` (48805619052)
reported six findings of high severity, all in
`app/licenses/native-client/locks/Cargo.lock`: the copy of the client's lock
file had gone into the image with the folder `licenses/`, and the scanner read
the dependencies of a client that is not in the image (`libgit2-sys` 0.14.2
and `openssl` 0.10.68). Since `825bda8` the build context leaves that folder
and the two lists of the client out (ADR-009). The scan of the image built from
`2b6d108` (run 48812761103) passed, and so did the scans of the images built
from `52b8b91` (run 48824724127), `15ef64a` (48832743908), `758c7e4`
(48843237071) and `215b06a` (48846547769): no vulnerability of high or critical
severity with a fix. The job does not look at the medium and low severities,
nor at those without a fix.

### 4.3 The sync of the console with CortenDesk v1.24.2 (2026-12-21)

The console was brought from `v1.24.0` to `v1.24.2`
(`docs/UPSTREAM_SYNC.md`, the console section). Upstream changed no manifest:
`composer.json` and `webclient/package.json` of `v1.24.2` are those of
`v1.24.0`, and ours differ from them only by the development packages we add
(`larastan/larastan`, `phpstan/phpstan`) and by the five ranges of the
dependency updater (section 4.1).

**What our lock held before.** `laravel/framework` 13.46.0 and
`guzzlehttp/guzzle` 7.17.5 since 2026-12-10, `livewire/livewire` 4.4.8, the
Symfony components on 8.1.10 to 8.1.12 and four of them on the 8.2 line
(`console`, `finder`, `process`, `string`: 8.2.1). `composer audit --locked`
on that lock, run on 2026-12-21 in the development image (Composer 2.11.3),
found **30 advisories in nine packages**:

| Package | Ours | Advisories | Fixed in |
| --- | --- | --- | --- |
| `guzzlehttp/guzzle` | 7.17.5 | 1 (high) | 7.19.1 |
| `livewire/livewire` | 4.4.8 | 1 (medium) | 4.4.9 |
| `symfony/error-handler` | 8.1.10 | 1 (medium) | 8.1.15 |
| `symfony/http-foundation` | 8.1.12 | 8: 3 high, 4 medium, 1 low | 8.1.15 |
| `symfony/http-kernel` | 8.1.12 | 7: 1 high, 6 medium | 8.1.15 |
| `symfony/mailer` | 8.1.12 | 2: 1 medium, 1 low | 8.1.15 |
| `symfony/mime` | 8.1.12 | 5: 3 high, 1 medium, 1 low | 8.1.15 |
| `symfony/routing` | 8.1.12 | 3: 2 medium, 1 low | 8.1.15 |
| `vlucas/phpdotenv` | 5.7.0 | 2 (low) | 5.8.1 |

Most of them are the Symfony advisories reported on 2026-12-16; on the 8.2
line the same fixes are in 8.2.2.

**What the sync changed in `composer.lock`.** Our lock stayed the base. In
the PHP test container `composer update` moved the packages upstream had
bumped, each held to the version upstream locks (`--with
<package>:<version>`): 20 moved, nothing was added or removed, and the lock
has 135 entries before and after. Our development packages are as they were.

| Package | Was | Is |
| --- | --- | --- |
| `guzzlehttp/guzzle` | 7.17.5 | 7.19.1 |
| `guzzlehttp/psr7` | 2.13.7 | 2.13.8 |
| `league/commonmark` | 2.10.11 | 2.10.12 |
| `livewire/livewire` | 4.4.8 | 4.4.13 |
| `symfony/console`, `symfony/finder`, `symfony/process`, `symfony/string` | 8.2.1 | **8.2.2** (upstream: 8.1.15) |
| `symfony/css-selector` | 8.1.10 | 8.1.14 |
| `symfony/error-handler`, `symfony/http-foundation`, `symfony/http-kernel`, `symfony/mailer`, `symfony/mime`, `symfony/routing`, `symfony/translation` | 8.1.10 to 8.1.12 | 8.1.15 |
| `symfony/uid`, `symfony/var-dumper` | 8.1.9, 8.1.12 | 8.1.14 |
| `symfony/polyfill-php86` | 1.43.0 | 1.44.1 |
| `vlucas/phpdotenv` | 5.7.0 | 5.8.1 |

Seven of the 27 packages upstream bumped were already at that version in our
lock (`laravel/framework`, `laravel/pint`, `guzzlehttp/promises`,
`nesbot/carbon`, `spomky-labs/otphp` and two polyfills). The four Symfony
components on the 8.2 line stay there, on the release that carries the fix;
that is the one place where our lock is not on the version upstream names.
A first attempt without the `--with` options was discarded: it took the
newest version allowed by the constraints, which brought `guzzlehttp/guzzle`
8.8.1, `brick/math` 1.0.0 and `laravel/framework` 13.48.0, three steps
beyond what the sync is for.

After the change, in the same image: `composer validate --strict` — `./composer.json is valid`;
`composer audit --locked` — `No security vulnerability advisories found.` The
two entries for `laravel/framework` that `scripts/ci/composer-audit.sh`
leaves out were not listed that day; the exception in the script stays as it
is and counts again only if they are.

**The lock of the browser client.** Upstream's `package-lock.json` of
`v1.24.2` was not taken: it holds the versions before the five updates of
section 4.1 (`jmuxer` 2.1.1, `zstddec` 0.1.0, Vitest 5.0.3, ts-proto
2.12.0, `@types/node` 22.20.5 and their satellites), and `npm ci` refuses it
against our `package.json` (`EUSAGE`: eight entries out of sync). Our lock
stayed the base, and `npm update` of the packages upstream had moved
brought exactly the 21 changes of version upstream made, all in packages
used to build and test: `rolldown` 1.3.4 → 1.5.1 and its sixteen bindings,
`@rolldown/pluginutils`
1.1.1 → 1.1.2, `@oxc-project/types` 0.160.0 → 0.163.0, `postcss` 8.5.34 →
8.5.35 and `vite` 8.4.1 → 8.4.4. The runtime packages (`jmuxer` 2.1.4,
`zstddec` 0.3.4 and the rest) did not move, so the four chunks of the built
client are byte for byte those of before. `npm audit`: 0 vulnerabilities.

The checks that were run on the new lock files, the whole console suite on
MariaDB and on MySQL among them, are in `TEST_REPORT.md` (update of
2026-12-21).

## 5. Tools the build depends on

- GitHub Actions: every third-party action pinned to a full commit SHA with a
  version comment; checked by `scripts/ci/actionlint.sh`.
- Container images used by the checks (ShellCheck, actionlint, gitleaks,
  Trivy, bash 3.2 for the build kit, Python for the licence inventory) are
  pinned by digest inside `scripts/ci/`; the list is in
  `docs/CONTINUOUS_INTEGRATION.md`.
- The native client builds need the toolchains of upstream RustDesk 1.5.5
  (Rust, Flutter, vcpkg, LLVM) at the versions its workflows pin.
