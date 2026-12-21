# MyTel Remote — Architecture Decisions

Status values: proposed · accepted · superseded. Decisions are never deleted; a changed decision gets a new ADR that supersedes the old one.

## ADR-001 — Technical foundation and pinned versions (accepted 2026-12-10)

| Component | Choice | Pinned version |
|---|---|---|
| Web console, API, browser client | `marcpope/cortendesk` — Laravel 13, Livewire 4, Blade, Bootstrap 5.3.8, native TypeScript browser client (`webclient/`) | `v1.24.2` (`1c113795b43707134021557eb3ac522012d8d243`) since 2026-12-21; accepted on 2026-12-10 at `v1.24.0` (`af723febbcdd113a7acddb1f2b00c2bce16ecd83`), the first import (`docs/UPSTREAM_SYNC.md`, the console section) |
| ID and relay servers | `marcpope/cortendesk-server` — Rust fork of `rustdesk-server` | `v1.5.1` (`a0b469eddc56b9485d85926ef27816332ab02463`) |
| Native client | `rustdesk/rustdesk`, `libs/hbb_common` at `4aa4ed26519b15ede45ca3fa5b955c687b4cd3ae` | `1.5.5` (`c8fcee54fa301850cbe22190e0c2dc38ba4f67bf`) |

Why these versions: they are the latest stable releases on 2026-12-09 and the pair the upstream console itself pins
(`SERVER_VERSION=1.5.1`). The server fork is required because RustDesk clients 1.4.1 and later that are signed in to an
API server cannot connect through stock `hbbs`; the fork adds the encrypted signalling key exchange, WebRTC signalling
and trusted-proxy handling.

Rejected alternatives: `rustdesk-server` release 1.1.16 (no HTTP API, lacks security fixes present on its master branch);
RustDesk Pro (proprietary); CortenDesk `2.0.0-beta` line (marked "not recommended for production" upstream).

Licensing: all four upstream repositories are AGPL-3.0. MyTel Remote is distributed under AGPL-3.0 with its
corresponding source published; see `LICENSE` and `THIRD_PARTY_NOTICES.md`.

## ADR-002 — Monorepo with vendored upstream trees (accepted 2026-12-10)

- `upstream/cortendesk` and `upstream/cortendesk-server` are imported with `git subtree add --squash` at the pinned
  tags; each import point is tagged `upstream/<name>-v<version>`. Modifications are made in place, so importing a
  future upstream release is an ordinary three-way merge (procedure in `docs/UPSTREAM_SYNC.md`).
- The RustDesk client is **not** vendored (repository size, submodules, build toolchain). `clients/mytel-remote/`
  keeps the brand assets, a patch series and the build workflows pinned to the tag.
- MyTel-specific code lives in clearly named modules where practical: `app/MyTel`, `routes/mytel.php`,
  `lang/*/mytel*.php`, `resources/views/mytel`, `resources/views/livewire/mytel`, `tests/Feature/MyTel`.
- Every intentional deviation from upstream is listed in `docs/UPSTREAM_SYNC.md` (patch inventory).

## ADR-003 — Deployment shape (accepted 2026-12-10)

- One all-in-one image — nginx, php-fpm, scheduler, `hbbs` and `hbbr` under one process supervisor — with ports
  8080 (web console/API) and 21115–21119 (native protocol) and a single data volume. This is the simplest shape for
  a customer with basic Linux knowledge.
- Hardened relative to upstream: unprivileged runtime after a minimal bootstrap, security headers, access logging,
  database-backed sessions, no default administrator password.
- Database: SQLite by default (lightweight installations); MariaDB/MySQL as a compose service or an external database.
- TLS: built-in (Caddy with ACME) or terminated by an existing reverse proxy.
- The native protocol ports are forwarded straight to the container; the web console is routed by hostname.

## ADR-004 — Branding and design (accepted 2026-12-10)

- The product identity comes from `upstream/cortendesk/config/brand.php`; no view, e-mail or language file hard-codes
  a product name.
- The design system lives in `design-system/` and is compiled into the console as `public/assets/css/mytel.css`
  over re-themed Bootstrap variables. Direction-aware styling uses logical CSS properties so one stylesheet serves
  LTR and RTL.

## ADR-005 — Localization (accepted 2026-12-10)

- English and Persian (`fa-IR`) are the complete, required locales. The other upstream locales stay and fall back to
  English for strings added by MyTel Remote.
- `php artisan lang:check` enforces completeness for `en` and `fa` and reports the others.
- Text direction follows the locale (`fa` is RTL). Technical values — device IDs, addresses, URLs, codes — are kept
  left-to-right and isolated.

## ADR-006 — Organizations (accepted 2026-12-10)

- An `organizations` table owns tenants. Tenant-owned models carry `organization_id` and a global scope restricts
  every user who is not a platform (super) administrator to their own organization.
- A migration creates a default organization so single-organization installations behave exactly as before.

## ADR-007 — Security defaults (accepted 2026-12-10)

- No universal administrator password: the first administrator is created only from installer-provided credentials
  that satisfy the password policy.
- Password policy: at least 12 characters with letters, mixed case and numbers.
- Sessions are stored in the database so they can be revoked; client bearer tokens are stored hashed.
- Device approval is on by default; audit records are accepted only for registered devices.
- Security headers on every console response; no outbound update check unless enabled.

## ADR-008 — Testing and continuous integration (accepted 2026-12-10)

- The PHP suite (Pest) runs in throwaway containers on MariaDB 10.6 and MySQL 8.4
  (`scripts/dev/test-php.sh`), and identically in GitHub Actions.
- Browser end-to-end tests and visual regression tests run against a real deployment.
- CI adds formatting, static analysis and dependency, secret and container scanning before any release.

## ADR-009 — The product image carries no lists and no lock evidence of the native clients (accepted 2026-12-11, `825bda8`)

- **What happened.** The product image holds the console, the browser client, the ID and relay
  servers and the installer's command line; it holds no native client. Since `cc4856d` the
  repository keeps the two lock files of the applied RustDesk tree as evidence for the licence
  job (`licenses/native-client/locks/`) and the two dependency lists of the client
  (`licenses/native-client.json`, `licenses/NATIVE_CLIENT.md`). The image file copies the folder
  `licenses/` beside the licence text (since `a47a8ee`), so that evidence went into the image
  built from `d214a04`.
- **Why it was changed.** The image scan of `d214a04` (`security` run 48805619052) stopped on six
  findings of high severity, all in `app/licenses/native-client/locks/Cargo.lock`: the advisories
  of a client that is not in the image, read as findings of the image.
- **Decision.** The build context leaves `licenses/native-client`, `licenses/native-client.json` and
  `licenses/NATIVE_CLIENT.md` out, as it already left the cache of registry answers
  (`docker/Dockerfile.dockerignore`). The lists stay in the repository, where the `Licence inventory
  of the native clients` job of `ci` checks them offline. The product inventory does not list the
  crates of the client: it says of the native client `in_this_inventory: false` and names the two
  lists (`licenses/inventory.json`).
- **What the decision does not do.** It closes no advisory of the native client. Those stay
  findings of the client and are followed there (`docs/DEPENDENCY_GRAPH.md`, section 4.2).
- **Result read.** The image scan of the image built from `2b6d108` (`security` run 48812761103)
  passed: no HIGH or CRITICAL vulnerability with a fix. The job does not look at the medium and low
  severities, nor at those without a fix. It passed again on `52b8b91` (run 48824724127).

## ADR-010 — The native client ships for Windows, Linux and Android; macOS and iOS are left out (decided by the owner on 2026-12-11)

- **What happened.** On 2026-12-11 the five client workflows built the Universal edition of `aba61ee`
  once each: Windows, Linux, Android, macOS and iOS. Every artefact is unsigned, and no client was
  started on a device. In the evening of that day the owner fixed the platforms of the release:
  macOS and iOS are left out, Windows, Linux and Android stay.
- **Why.** The record of the day gives the decision without its reason. None is supplied here.
- **Decision.** The release of the native client covers Windows, Linux and Android. The two builds of
  the Apple platforms that passed at `aba61ee` stay as evidence only: they are not published, and
  they are not built again after the next change of the client's lock file.
- **What follows.** The lock file of the client changes with the lock update that is in preparation
  for its advisories (`docs/DEPENDENCY_GRAPH.md`, section 4.2). The builds of the three platforms
  that stay run again after it; until then the only builds that exist are those of `aba61ee`, with
  the older set of dependencies.
- **What the decision does not do.** It removes no workflow: `clients-macos` and `clients-ios` stay
  in the repository as they were, started by hand only; whether they are kept, archived or deleted
  is not decided. It changes no row of the acceptance register: NTV-013 (macOS) and NTV-015 (iOS)
  keep their status until the owner reads them against this decision. It settles nothing about
  signing, about a client on a device, or about the compatibility checklist.
- **No commit carries it.** The decision changed no file. It is written in this record,
  `COMPATIBILITY_MATRIX.md` (Clients), `TEST_REPORT.md` (section 7), `TASK_REGISTER.md` (T-014)
  and `CONTINUOUS_INTEGRATION.md`. The documents of the native client and the READMEs do not say
  it yet.
- **How to change it.** A platform comes back through a new ADR that supersedes this one, followed
  by a build of that platform on the current lock file.
