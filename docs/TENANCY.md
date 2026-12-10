# Organizations and tenant isolation

Status: implemented and under integration review. Decision: `ARCHITECTURE_DECISIONS.md`, ADR-006.

This document is for the engineers who integrate, review and operate the tenancy package.
Paths are relative to `upstream/cortendesk/`.

## 1. Model

| Table | Purpose |
|---|---|
| `organizations` | The tenant: name, unique slug, note, labels, `limits` JSON, `is_active`, `suspension` |
| `departments` | Organization, optional parent |
| `teams` | Support teams; `team_user` (members), `customer_team` (customers served) |
| `customers` | Company, contact person, e-mail, phone, note, labels, account manager, `is_active` |
| `customer_notes` | Notes appended to a customer |
| `support_cases` | Customer, optional device, ticket reference, subject, note, status, assignee |
| `webhooks` | Name, address, encrypted secret, events, `is_active`, last delivery |
| `customer_device`, `customer_technician` | Pivots |

Tenant-owned tables that get a nullable `organization_id`: `users`, `devices`,
`device_groups`, `user_groups`, `address_books`, `roles`, `strategies`, `invitations`,
`device_shares`, `client_downloads`. Also: `users.customer_id`, `users.department_id`,
`devices.customer_id`, `roles.is_system`.

Migrations: `database/migrations/2026_12_11_000010…` to `…000012`. Seeder:
`database/seeders/OrganizationSeeder.php` (idempotent).

## 2. Isolation

- `app/MyTel/Tenancy/BelongsToOrganization.php` is the trait every tenant-owned model uses.
  Its global scope holds a query to the actor's organization.
- `app/MyTel/Tenancy/Tenant.php` answers "who is acting". The actor is read from the
  authentication guards on every call and never cached: the route middleware decides which
  guard (`web`, `client`, `api-token`), and the scope follows it.
- `app/Http/Middleware/SetTenant.php` resolves the actor up front and turns away an account
  of a disabled organization. The MyTel routes carry it. The filter itself does not depend
  on it, so the upstream routes are isolated either way.

Who sees what:

| Actor | Sees |
|---|---|
| Nobody signed in (artisan, scheduler, tokenless client calls) | Everything |
| Platform administrator: `is_admin` and no organization | Everything |
| Account with `organization_id` | Rows of its organization only |
| Account without an organization, several organizations installed | No tenant row, except its own account row |
| Account without an organization, one organization installed | That organization |

`organization_id IS NULL` therefore means "the platform's": invisible to organization
accounts once the installation has more than one organization.

Two deliberate exceptions:

- **System roles** (`roles.is_system`) are platform rows shared with every organization. A
  role name is unique installation-wide, so they exist once. An organization can define its
  own roles, which stay inside it.
- **In a single-organization installation the account list stays the whole installation's.**
  Platform administrators and unfiled accounts remain in it, as before the migration. The
  same applies to the login and console audit logs.

Log tables carry no organization column. `OrganizationAuditScope` adds one by proxy:
connection, file-transfer and alarm rows follow the organization of their device; login and
console-audit rows follow the organization of their account. It is registered whenever a
tenant-owned model boots, which is always before an actor can exist. The framework clears
the registry of global scopes each time an application boots, so the registration follows
every boot and sits under one fixed key per model; a flag that remembers it per process
would leave every application after the first without the scopes.

A log row whose device or account is gone, was never registered or was never filed belongs
to nobody: with one organization installed it is that organization's, since there is no
other it could be; with several, it is the platform's.

## 3. Where a new row goes

`OrganizationAssignment` runs on every tenant-owned model:

1. An organization-bound account files into its own organization. A row that names another
   organization is refused (`AuthorizationException`) on create and on update.
2. Otherwise the row inherits the organization of the row it belongs to: an address book
   from its owner, a device share from its device, a device from its owner.
3. Otherwise, in a single-organization installation, the only organization.
4. Otherwise none: the platform's, until a platform administrator assigns it.

A full administrator (`is_admin`) never belongs to an organization. Promoting an account to
`is_admin` clears its organization, the same as creating one.

## 4. Roles

`app/MyTel/Tenancy/SystemRoles.php` is the catalogue; the migration and the seeder insert
any role that is missing and never overwrite one.

| Role | Matrix |
|---|---|
| `super administrator` | Everything, settings included. Platform only: never given to an organization account |
| `administrator` | Everything, settings included, without the `is_admin` flag |
| `organization administrator` | Everything except `setting` |
| `support manager` | Devices, accounts, groups, address books, logs, strategies, organization, customers, cases, teams, webhooks: manage. No `setting`, no `token` |
| `technician` | Devices and address books: manage. Logs: view. Customers: view. Cases: manage |
| `customer` | Devices and address books: manage. Own cases |
| `read-only auditor` | View on everything except `setting` and `token` |

New console areas: `organization`, `customer`, `support_case`, `team`, `webhook`. An
account without a role keeps the upstream default, which grants none of them.

Enforced in code, not only in matrices:

- With more than one organization installed, `User::consoleAllows('setting')` is false for
  every organization-bound account, whatever its role. In a single-organization installation
  the matrix decides, as before.
- An account can hold a role of its own organization or a system role. Never the
  platform-only one, never a role of another organization (`assertRoleUsable`).
- On the MyTel pages a role is offered only when it grants nothing above what the giver holds.

## 5. Devices

RustDesk ids are allocated by one ID server for the whole installation, so an id belongs to
one device row. Where that row's organization comes from:

1. A client bearer arriving with `POST /api/sysinfo` or `/api/heartbeat`: the bearer's
   organization. The bearer is honoured on exactly these two tokenless endpoints and
   nowhere else.
2. A client token earlier issued from that device id: that account's organization.
3. The only organization of a single-organization installation.
4. None. A platform administrator assigns it on `/organizations`, which approves it too.

A bearer of one organization for a device of another is refused (403 on sysinfo, an empty
heartbeat), and the device is left untouched.

**Disabling an organization** (`OrganizationSuspension`) makes every active account of it
inactive and puts every device of it in the recycle bin — the two states every upstream
check already honours. Client bearers and API tokens of those accounts stop working, web
sessions end, such devices get no heartbeat answer. Enabling gives back exactly what was
taken; anything disabled by hand before stays disabled. Nothing can be filed into a
disabled organization while it is disabled.

## 6. Limits

`limits.max_users` and `limits.max_devices` are enforced by the model hook on creation, so
the MyTel pages, the upstream Users screen, invitations and the APIs are all covered. A
refusal is a `ValidationException` on `organization`, shown in place on forms and answered
as 422 by the APIs. A device in the recycle bin frees its place. `max_concurrent_sessions`
and `plan` are recorded, not enforced.

## 7. Webhooks

`app/MyTel/Support/WebhookDelivery.php`.

- Event: `support_case.created`, `support_case.updated`, `customer.created`,
  `device.pending_approval`.
- POST, `application/json`: `{event, created_at, organization: {id, slug}, data}`.
- Headers: `X-MyTel-Event`, `X-MyTel-Delivery` (unique per delivery), `X-MyTel-Timestamp`
  (Unix seconds) and `X-MyTel-Signature: sha256=<hex>`.
- Signature: HMAC-SHA256 with the webhook secret over `"<timestamp>.<body>"`. Verify with a
  constant-time comparison and reject timestamps far from your clock.

```php
$expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
hash_equals($expected, $signature) || http_response_code(401);
```

- The secret is generated on creation, encrypted at rest, shown once, and can be rotated.
- `User-Agent` carries the configured product name (`config('brand.name')`), slugified;
  nothing here writes a product name into a string.
- Time-out: 5 seconds (configuration `mytel.webhooks.timeout`, capped at 10). Redirects
  are not followed.
- Deliveries go through the queue: inline with `QUEUE_CONNECTION=sync`, asynchronous on a
  worker. A delivery never throws back into the action that caused it.
- **SSRF protection** (`SsrfGuard`): the host is resolved and every address must be public.
  Loopback, private, link-local, carrier-grade NAT, multicast, reserved and documentation
  ranges are refused, for IPv4 and IPv6, including addresses carried inside IPv6. The same
  check runs when the address is saved and at every delivery, and the connection is pinned
  to the approved addresses. `config('mytel.webhooks.allow_private_networks')` (default
  `false`) turns the range check off for an installation whose receivers are on a private
  network.

## 8. Pages

| Page | Route name | Area |
|---|---|---|
| `/organizations` | `mytel.organizations` | Platform administrators only |
| `/customers` | `mytel.customers` | `customer` |
| `/support-cases` | `mytel.support-cases` | `support_case` |
| `/teams` | `mytel.teams` | `team` |
| `/departments` | `mytel.departments` | `organization` |
| `/webhooks` | `mytel.webhooks` | `webhook` |

Routes: `routes/mytel.php`, included from `bootstrap/app.php`. Components:
`app/MyTel/Livewire`, views `resources/views/livewire/mytel`, strings
`lang/en/mytel.php` and nowhere else. Each page is gated by its area at the route and
re-checked inside every mutating method.

The pages touch the app shell in one file only: each extends
`resources/views/mytel/partials/page.blade.php`, which extends the app layout and hands it
`page.title`, `page.subtitle` and `page.content`. The Livewire views include nothing but
their own partials under `resources/views/livewire/mytel/partials`. A changed shell is
therefore followed in that one file.

Navigation entries: `resources/views/layouts/partials/nav-mytel.blade.php`, list items
only, each shown when the account may open its page. The sidebar needs this one line
inside its list, and nothing else of this package:

```blade
@include('layouts.partials.nav-mytel')
```

An account that is a contact of a customer (`users.customer_id`) and does not manage
customers sees only its own customer, its devices and its cases.

## 9. Integration points

- `ConsoleAuditList::ACTIONS` and `AREAS` do not list the actions and areas this package
  records (`customer.*`, `support_case.*`, `team.*`, `department.*`, `organization.*`,
  `webhook.*`). Until they do, `ConsoleAuditTest > it lists every action the code records in
  the filter` fails and the audit screen cannot filter by them.
- Every string of this package is in the one catalog `lang/en/mytel.php` (English only, by
  design). `lang:check` requires each English key to have a Persian twin, so on a branch
  that has this catalog and no `lang/fa/mytel.php` it fails, and
  `LocaleTest > it keeps every catalog in step with English` with it. The Persian catalog
  is produced centrally after the merge; this package creates nothing under `lang/fa`.
  On this branch alone the older check also reports the keys as missing from the other
  catalogs.
- Upstream screens that create accounts (Users, invitations, OIDC provisioning) do not choose
  an organization. In an installation with several, an account made there belongs to none
  until a platform administrator files it on `/organizations`. Invitation acceptance should
  copy `organization_id` from the invitation.
- `DeviceEnrollment::signedIn` resolves a device without the tenant filter. A sign-in from
  a client naming the id of another organization's pending device is stopped — a device's
  owner must be of its organization — but it surfaces as a refusal at sign-in; the call
  should be held to the signing-in account's organization.
- The role editor shows English labels for the five new areas until `lang/*/labels.php` has
  `resource_*` and `resource_hint_*` entries for them.
- `OrganizationSeeder` must be run on upgrade (`db:seed --class=OrganizationSeeder`).
- `config/mytel.php` should publish `webhooks.timeout` and
  `webhooks.allow_private_networks`; both work without the file.
- `App\MyTel\Rules\StrongPassword` repeats the ADR-007 policy for accounts created on the
  MyTel pages. It should be replaced by the policy rule of the security package.
- The sidebar should include `layouts.partials.nav-mytel` (one line, section 8).
- Device approval in the upstream Devices screen does not choose an organization; approving
  there keeps the device where it is. Unassigned devices are approved on `/organizations`.

## 10. Tests

`tests/Feature/MyTel/Tenancy` and `tests/Unit/MyTel`. The fixtures build every
organization's rows so that the upstream grants alone would show them to the other
organization (`Tenancy::world`): what stays hidden is the tenant filter's doing.

134 test cases in nine files: isolation 19, webhooks 25, SSRF 35, devices 11, pages 11,
roles 8, default organization 7, limits 7, system roles 11.

Whole suite on this branch, PHP 8.5.13, 180 seconds:

- MariaDB 10.6: 1349 passed, 2 failed, 5567 assertions. The two are the upstream tests
  named in section 9 (the audit action list, the catalogs); both wait on integration.
- MySQL 8.4: 1348 passed, 3 failed, 5525 assertions, measured one commit earlier. The
  third failure was one of these tests comparing a JSON column by key order, which MySQL
  changes; it is corrected, not re-measured on MySQL.

`php artisan lang:check` on this branch: 1989 problems, all of them the 153 keys of
`lang/en/mytel.php` missing from the 13 other catalogs, the one integration point of
section 9.
