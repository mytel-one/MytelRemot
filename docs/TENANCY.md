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
`database/seeders/OrganizationSeeder.php` (idempotent). `DatabaseSeeder` and `DockerSeeder`
— the one the container entry point runs at every start — both call it, so an upgraded
installation gets the baseline again at each start (section 3a).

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

**Accounts (DEF-009).** An account that is not a platform administrator always has an
organization, whichever path creates it: the upstream Users screen, an accepted invitation,
single sign-on (console and client), the administrator API, the MyTel pages. The rule runs
in the model hook, so no path is left out:

1. An organization-bound account creates it: that organization.
2. An invitation is accepted: the organization of the invitation, else that of the account
   that invited it.
3. Exactly one organization is installed: that one.
4. Otherwise: the default organization (`OrganizationRegistry::defaultId()`). This document
   prescribed nothing for single sign-on before this rule; the default organization was
   chosen, and it is where an account of a platform administrator made on the upstream
   Users screen goes too.

If the default organization is disabled or has reached its account limit, the account is
refused (`ValidationException` on `organization`) and nothing is created; the console single
sign-on then says so on the login page. The account limit applies on every one of these paths.

**Updating.** An organization-bound account may only change rows of its own organization,
and never moves a row out of it or into another one, whatever id a request carries. A
device's owner, and an address book's owner, must be an account of the row's organization or
a platform account. A strategy is assigned only inside one organization (`Strategy::assignTo`
asks `OrganizationAssignment::assertStrategyTarget`): an organization-bound account assigns
only rows it can see, to a strategy it can see, and the strategy of an organization is never
attached to the row of another, whoever does it.

## 3a. Upgrades: the baseline at every start

`OrganizationSeeder` is called by `DatabaseSeeder` and by `DockerSeeder`, which
`upstream/cortendesk/docker/entrypoint.sh` runs at every container start. It is idempotent,
and nothing an administrator decided is touched:

- The default organization is created only when it is missing; its name, limits, labels and
  state are never written over. (The Organizations screen never deletes it.)
- **The backfill** (`DefaultOrganization::backfill`) moves only rows that belong to no
  organization, and only while the installation has exactly the one organization, which is
  the default one: there a row without an organization can belong to nobody else — it was
  written past the model (a command, a seeder with its events off, as the sample rows of
  `DatabaseSeeder` are) and the organization's accounts could not see it. Full
  administrators and the system roles stay out. With several organizations a row without one
  is the platform's by design — an account or a pending device waiting for a platform
  administrator to name its organization — and nothing moves. Accounts that the code before
  DEF-009 left without an organization in such an installation are filed there, by hand.
- A system role is inserted only when no role carries its name; one that was deleted is back
  at the next start, and a matrix an administrator tuned is never overwritten.

A default organization row deleted by hand is created again at the next start; rows that
pointed at the old one are not moved.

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
   organization. The bearer is honoured on exactly the tokenless device endpoints and
   nowhere else — heartbeat, sysinfo and the audit posts (`/api/audit/*`), where a record
   for a device of another organization is refused instead of stored.
2. A client token earlier issued from that device id **and that machine**: that account's
   organization. A client names its own id at sign-in, so a token can exist for the id of
   another organization's device without that machine ever having been signed in; a token
   whose recorded uuid contradicts the uuid in the registration was issued to another
   machine and does not decide (`ClientTokenUser::organizationForDevice`).
3. The only organization of a single-organization installation.
4. None. A platform administrator assigns it on `/organizations`, which approves it too.

A device API token (`POST /api/devices/cli`) registers the device in the organization that
issued the token.

A bearer of one organization for a device of another is refused (403 on sysinfo, an empty
heartbeat), and the device is left untouched. The same bearer on an audit post is refused.

**A client sign-in** (`DeviceEnrollment::signedIn`: password or single sign-on) registers
the device in the organization of the signing-in account, and a pending device that belongs
to no organization takes that organization when the sign-in approves it.

**An approval with nobody signed in** — a client sign-in, never a console session or an API
token — is held to the organization of the account that holds the most recent client token
issued from the device (`OrganizationAssignment::placeApprovedDevice`). A client that names
the id of another organization's pending device approves nothing and becomes the owner of
nothing: the sign-in is refused and the device is left as it was.

**Approved devices (DEF-011).** A device approved while filed in no organization takes the
approver's, else the only organization of a single-organization installation. With several
organizations and a device that belongs to none, a platform administrator names the
organization on the upstream Devices screen (`App\Livewire\Concerns\ApprovesDevices`,
`App\MyTel\Support\DevicePlacement`, the partial
`resources/views/mytel/partials/approval-organization.blade.php`), and an approval without
the choice is refused: nothing is filed into a tenant by accident. An account of an
organization approves the devices of that organization only. The device limit of the
organization applies from the moment the device is filed into it.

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
as 422 by the APIs. Single sign-on and the administrator API are covered by the same hook,
and an accepted invitation is left unclaimed when its account is refused. `max_devices`
also applies when a device that belongs to no organization is filed into one — on
approval, on the Devices screen, on `/organizations`. A device in the recycle bin frees its
place. `max_concurrent_sessions` and `plan` are recorded, not enforced.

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

- `ConsoleAuditList::ACTIONS` and `AREAS` list the actions and areas this package records
  (`customer.*`, `support_case.*`, `team.*`, `department.*`, `organization.*`,
  `webhook.*`). Their names come from the `labels.<group>_<slug>` keys of the language
  catalogs since DEF-008 — English and Persian, the other languages fall back to English —
  so an action this package adds needs a name in `lang/en/labels.php` and `lang/fa/labels.php`;
  `ConsoleAuditLabelsTest` fails without one.
- Every string of this package is in the one catalog `lang/en/mytel.php` (English only, by
  design). `lang:check` requires each English key to have a Persian twin, so on a branch
  that has this catalog and no `lang/fa/mytel.php` it fails, and
  `LocaleTest > it keeps every catalog in step with English` with it. The Persian catalog
  is produced centrally after the merge; this package creates nothing under `lang/fa`.
  On this branch alone the older check also reports the keys as missing from the other
  catalogs.
- Accounts that the code before DEF-009 left without an organization stay the platform's in
  an installation with several, until a platform administrator files them on
  `/organizations`; the seeder does not move them (section 3a).
- `DeviceEnrollment::signedIn` (`app/Services/DeviceEnrollment.php`, outside this package)
  still resolves a device without the tenant filter. Its writes are held by the model hook
  (section 5), so a client sign-in that names the id of another organization's device
  approves nothing and owns nothing; it surfaces as a refusal at sign-in (HTTP 403 from
  `POST /api/login`) rather than as "registered to another organization". Looking the device
  up within `$user->organization_id` there would make it a plain refusal.
- The client single sign-on callback (`ClientOidcController::browserCallback`) does not
  catch the `ValidationException` of a refused account — the default organization full or
  disabled. Nothing is created, but the browser tab gets the framework's error page and the
  polling client waits for its time-out; the console callback reports it on the login page.
- The upstream forms validate posted ids with `Rule::exists`, which reads the bare tables.
  `UserList` and `InvitationManager` then clamp the ids to what the actor can see, and the
  MyTel pages go through the models (`App\MyTel\Rules\InOrganization`). `StrategyList::saveAssign`
  clamps nothing, which is why `Strategy::assignTo` itself is held (section 3).
  `GroupList::save` does not clamp `accessor_group_ids` for a delegated account: an
  organization-bound account can write an "accessed from" link from its own user group to a
  user group of another organization. The link exposes nothing — the tenant filter still
  hides the folder's devices — but the row is out of place and should be clamped the way
  `UserList` clamps its lists.
- `cortendesk:import-lejianwen` writes accounts and devices straight into the tables, so
  they take no organization. In a single-organization installation the next start files
  them (section 3a); with several, a platform administrator files them on `/organizations`.
- The tokenless device endpoints (heartbeat, sysinfo, audit) accept a device that proves its
  id and uuid, signed in or not: that is the upstream contract. A client that sends no
  bearer is therefore nobody's, and a client that sends one is held to its organization.
- `device.pending_approval` is listed as a webhook event, but nothing dispatches it to
  webhooks yet; it only raises a notification.
- The role editor shows English labels for the five new areas until `lang/*/labels.php` has
  `resource_*` and `resource_hint_*` entries for them.
- `OrganizationSeeder` needs nothing done by hand on upgrade: `DatabaseSeeder` and
  `DockerSeeder` call it at every start (section 3a).
- `config/mytel.php` should publish `webhooks.timeout` and
  `webhooks.allow_private_networks`; both work without the file.
- `App\MyTel\Rules\StrongPassword` repeats the ADR-007 policy for accounts created on the
  MyTel pages. It should be replaced by the policy rule of the security package.
- The sidebar should include `layouts.partials.nav-mytel` (one line, section 8).
- The upstream Devices screen now places an approved device (DEF-011, section 5): the only
  organization of a single-organization installation, else the one a platform administrator
  chooses in the row. `/organizations` also assigns and approves unfiled devices.
- The pending-approval view of the upstream Devices screen carries two `@include` lines of
  this package (`mytel.partials.approval-organization`, in
  `resources/views/livewire/device-list-pending.blade.php`), and `DeviceList` uses one
  trait of it (`ApprovesDevices`) in three changed lines.

## 10. Tests

`tests/Feature/MyTel/Tenancy` and `tests/Unit/MyTel`. The fixtures build every
organization's rows so that the upstream grants alone would show them to the other
organization (`Tenancy::world`): what stays hidden is the tenant filter's doing.

177 test cases in twelve files under `tests/Feature/MyTel/Tenancy`: the isolation of every
path 51, webhooks 25, tenant isolation 19, account placement 17, devices 11, pages 11,
client enrollment 10, roles 8, default organization 7, limits 7, device approval 6, the
baseline at every start 5. Under `tests/Unit/MyTel`: SSRF 35, system roles 11.

Whole suite on the `wp/tenancy2` branch, PHP 8.5.13, 10 December 2026:

- MariaDB 10.6: 1650 passed, 6 failed, 3 skipped, 7324 assertions, 149 seconds. The six
  are the localization tests of section 9 (the Persian catalog is produced in another
  branch); the three skipped are `PersianLocaleTest`.
- MySQL 8.4: not run on this branch.
- The default branch after the integration, same day: whole suite 1693 passed, 1 skipped
  (the comparison of the design tokens, which the local runner does not mount), 7487
  assertions; `lang:check` 2361 keys, 15 languages, no drift.

`php artisan lang:check` on this branch: 153 problems, all of them the keys of
`lang/en/mytel.php` missing from the other catalogs, the one integration point of
section 9.

## 11. The isolation of every path

For each model that carries `organization_id`: where its rows are created, and the proof
that an account of one organization neither reads nor writes a row of another. The proofs
are in `tests/Feature/MyTel/Tenancy/IsolationTest.php` unless another file is named. Its
fixture `isolationWorld()` puts one row of every model in each of two organizations (Acme,
Globex) and gives Acme's manager every grant upstream knows, so that only the tenant filter
withholds Globex's rows. Every refused call is followed by a check that the row is as it
was.

| Model | Rows are created by | Proof that Acme neither reads nor writes Globex's |
|---|---|---|
| `users` | `UserList::save`; `InvitationController::accept`; `OidcUserResolver::provision` (console and client single sign-on); `POST /api/v1/users`; `OrganizationUsers::create` (MyTel pages); `MyTelSecuritySeeder` | Read: *no row of another on any tenant-owned model*. Pages: `/users`, `UserList`, `/users/{id}`, `UserDetail`. Refused: `edit`, `toggleActive`, `approveSso`, `resetTwoFactor`, `forceLogout`, `deleteUser`, `openAssign`. Client API `/api/users` and administrator API list, show, disable, force-logout, delete (`TenantIsolationTest`, *refuses every administrator API call*). |
| `devices` | `SyncController::sysinfo`; `DeviceEnrollment::signedIn` (client sign-in); `POST /api/devices/cli`; `EditsDevices::save`; `DatabaseSeeder` (sample rows, filed by `OrganizationSeeder`) | Read: idem. Pages: `/devices`, `DeviceList`, `/devices/{id}`, `DeviceDetail`. Refused: `edit`, `deleteDevice`, `restoreDevice`, `forceDeleteDevice`, `approveDevice`, `rejectDevice`, the bulk actions with posted ids, `removeFromBook`. Client API: `/api/peers`, sysinfo, heartbeat, the audit posts, `--assign` (`DeviceAssignmentTest`, `ClientEnrollmentTest`). Administrator API: show, disable, delete, folder membership both ways. |
| `device_groups` | `GroupList::save`; `POST /api/v1/device-groups`; `DatabaseSeeder` | Pages: `/groups`, `GroupList`. Refused: `edit`, `deleteGroup`. Client API `/api/device-group/accessible`. Administrator API: show, delete, membership both ways. |
| `user_groups` | `GroupList::save`; `POST /api/v1/user-groups` | Pages: `/groups`. Refused: `edit`, `deleteGroup`. Administrator API: show, update, delete, membership both ways. |
| `address_books`, with its entries, tags and rules | `AddressBookManager`; the client API `/api/ab/*`; `POST /api/v1/address-books`; the personal book | Pages: `AddressBookManager`, and a posted book id opens nothing. Refused: entry, tag, rule. Client API: shared profiles, peers, add, update and delete a peer, tags. Administrator API: show, update, delete, peers, tags, rules; an owner of another organization is refused. |
| `roles` | `RoleList::save` (platform administrators only); `SystemRoles::ensure` | Read: idem — the system roles are shared by design. `/roles` is closed to an account of an organization. |
| `strategies`, with their assignments | `StrategyList::save`; `Strategy::assignTo` | Pages: `/strategies`, `StrategyList`. Refused: `edit`, `toggleEnabled`, `deleteStrategy`; and Globex's device, account or folder is refused at the write itself. |
| `invitations` | `InvitationManager::save` | Refused by silence: `resend` and `revoke` change nothing. |
| `device_shares` | `DeviceShares::create` | The share card of Globex's device opens nowhere; `revoke` on a posted id is refused. |
| `client_downloads` | `ClientDownloadManager` (settings area) | `/downloads` lists Acme's builds alone; `/client-downloads` is closed. |
| `customers`, `customer_notes` | `Customers` (MyTel page); `Customer::create` | `TenantIsolationTest` and `PagesTest`: select, edit, toggle, delete, attach a device; a change of organization is refused by the hook (`ClientEnrollmentTest`). |
| `support_cases` | `SupportCases` (MyTel page) | Refused: `edit`, `changeStatus`, `delete`. |
| `departments` | `Departments` (MyTel page) | Refused: `edit`, `delete`. |
| `teams` | `Teams` (MyTel page) | Refused: `select`, `edit`, `delete`. |
| `webhooks` | `Webhooks` (MyTel page) | Refused: `edit`, `toggle`, `rotateSecret`, `sendTest`, `delete`. An event reaches the webhooks of its organization alone. |

Log tables carry no `organization_id`: connection, file-transfer and alarm rows follow
their device, login and console-audit rows follow their account (`TenantIsolationTest`).
Every export — devices, connections, logins, console audit, file transfers, alarms —
carries the organization's rows alone (*exports only the rows of the organization*).
`DiagnosticsController::export` belongs to the settings area, which is closed to
organization accounts while several organizations are installed.

Paths this check found and closed here: an audit record that a client of one organization
posted for the device of another (section 5); the strategy of one organization assigned to
the row of another (section 3); an address book owned by an account of another
organization through the administrator API (section 3). Paths found and left open, each
with its reason, are in section 9.
