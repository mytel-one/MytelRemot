# MyTel Remote — Dependency graph

What depends on what: the upstream sources the product is built from, the
processes of a running installation, the modules of the code and the locked
packages. Read it with `docs/ARCHITECTURE_DECISIONS.md` (why the pins are what
they are), `docs/UPSTREAM_SYNC.md` (how an upstream change is taken) and
`THIRD_PARTY_NOTICES.md` (licences; `docs/LICENSING.md` says what they oblige).

Last updated: 2026-12-11. Nothing here describes the owner's own installation.

## 1. Upstream sources

| Tree of this repository | Taken from | Pinned revision | Used for |
| --- | --- | --- | --- |
| `upstream/cortendesk` | `marcpope/cortendesk` | `v1.24.0`, tag `upstream/cortendesk-v1.24.0` | the console (Laravel, Livewire, Blade) and the browser client (`webclient/`) |
| `upstream/cortendesk-server` | `marcpope/cortendesk-server` | `v1.5.1` | the ID server (`hbbs`) and the relay server (`hbbr`) |
| `upstream/cortendesk-server/libs/hbb_common` | `rustdesk/hbb_common` | submodule, commit `229b9045` | the protocol types both servers are built with |
| `clients/mytel-remote/patches` | applied to a fresh clone of `rustdesk/rustdesk` | `1.5.5` (with `libs/hbb_common` at `4aa4ed2`) | the native clients (Windows, Linux, macOS, Android, iOS); 2 patches for `libs/hbb_common` and 11 for the repository |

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
| Console | `upstream/cortendesk/composer.lock` | `laravel/framework` 13.46, `livewire/livewire` 4, `firebase/php-jwt`, `bacon/bacon-qr-code`, `spomky-labs/otphp`, PHP 8.3 or newer (8.5 in continuous integration); development: Pest, PHPStan and Larastan, Pint, Faker, Mockery, Collision |
| Browser client | `upstream/cortendesk/webclient/package-lock.json` | runtime: `@xterm/xterm`, `@xterm/addon-fit`, `jmuxer`, `libsodium-wrappers`, `tweetnacl`, `zstddec`; development: TypeScript, esbuild, Vitest, happy-dom, ts-proto, Buf, ws |
| ID and relay servers | `upstream/cortendesk-server/Cargo.lock` | `hbb_common`, tokio with tungstenite, sqlx (SQLite), serde, sodiumoxide and the rest of the Rust tree; 7 dependencies come from git repositories (7 forks of the RustDesk organisation and `open-trade/async-speed-limit`); the patch `docker/patches/hbb_common/0001` drops `default_net`, and `hbb_common` (a submodule) states no licence |
| Native clients | `Cargo.lock`, `pubspec.lock` and `vcpkg.json` of the applied RustDesk tree | since `aba61ee` (2026-12-11): `Cargo.lock` holds 1024 packages, all still reached from the workspace. The package `default_net`, which stated no licence, is gone (`clients/mytel-remote/patches/hbb_common/0002` and `patches/rustdesk/0011`); the hardware address is read with `mac_address` only. The crate of a similar name that the client keeps, `default-net` from `rustdesk-org/netdev` at `cda9ab9d`, states MIT. The dependency lists of the native clients do not exist yet (`LICENSING.md`, section 6) |
| Website plugin | none (no dependency of its own) | — |

The checks of the website package need tools of their own, not shipped with
it: PHP 8.0 or newer, Python 3.8 or newer, a Playwright installation, Docker
with curl and python3, and GNU gettext (`website/README.md`).

The licence of every locked package, of the images and of the files in the tree is in
`licenses/INVENTORY.md`, regenerated by `scripts/ci/license-inventory.sh` and checked by the
`Licence inventory` job of the `security` workflow (`docs/LICENSING.md`).

Dependency advisories are a job of the `security` workflow (`composer audit
--locked`, `npm audit`, Trivy on the image), as is the licence inventory; pull
requests get a dependency
review, and Dependabot keeps the manifests and the actions current
(`.github/dependabot.yml`). On 2026-12-11 the update proposals of Dependabot
were being evaluated, and the alerts of the repository could not be read with
the token of the engineering machine. Four of them were merged on the default
branch later that day, after `aba61ee`: `upload-artifact` 7.0.2 (`5b86659`),
`jmuxer` 2.1.4 (`7966713`), `mockery` 1.6.15 (`ab0cf3a`) and `zstddec` 0.3.4
(`8c95571`). Update one component at a time, run the
whole console suite on MariaDB **and** MySQL after a change to the console's
lock file (the two databases differ in details such as the spelling of JSON
columns), and keep the lock files committed.

## 5. Tools the build depends on

- GitHub Actions: every third-party action pinned to a full commit SHA with a
  version comment; checked by `scripts/ci/actionlint.sh`.
- Container images used by the checks (ShellCheck, actionlint, gitleaks,
  Trivy, bash 3.2 for the build kit, Python for the licence inventory) are
  pinned by digest inside `scripts/ci/`; the list is in
  `docs/CONTINUOUS_INTEGRATION.md`.
- The native client builds need the toolchains of upstream RustDesk 1.5.5
  (Rust, Flutter, vcpkg, LLVM) at the versions its workflows pin.
