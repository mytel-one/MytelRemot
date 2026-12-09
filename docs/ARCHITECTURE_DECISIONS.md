# MyTel Remote — Architecture Decisions

Status values: proposed · accepted · superseded. Decisions are never deleted; a changed decision gets a new ADR that supersedes the old one.

## ADR-001 — Technical foundation and pinned versions (accepted 2026-12-10)

| Component | Choice | Pinned version |
|---|---|---|
| Web console, API, browser client | `marcpope/cortendesk` — Laravel 13, Livewire 4, Blade, Bootstrap 5.3.8, native TypeScript browser client (`webclient/`) | `v1.24.0` (`af723febbcdd113a7acddb1f2b00c2bce16ecd83`) |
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
