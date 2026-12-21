# The automation API (`/api/v1`)

Status: implemented; the contract between this guide and the console is tested
(`upstream/cortendesk/tests/Feature/MyTel/Api/`, see section 12).

This document is for engineers who write against the console from a script, a
scheduler or another system. The reference of every field is the OpenAPI
document next to it, `docs/api/openapi.yaml`; this guide tells how to start and
shows one call for each resource. Paths in backticks are relative to the
repository root unless they start with `/api`.

MyTel Remote is a product of MyTel.one: <https://mytel.one> (support:
<mailto:info@mytel.one>). The version the API answers with is the version of
the product the installation runs (`1.0.2` in the examples below), the same
number the About box of the console shows.

## 1. Base URL

Every endpoint sits under `/api/v1` on the address the console itself is
reached at, behind the same reverse proxy:

```
https://console.example.com/api/v1
```

`GET /api/v1` needs no token and lists what this console serves: its version,
and for each resource whether it is for platform administrators only, with
every endpoint's method, path and permission. A client that wants to know what
it may call reads that, not this guide:

```bash
curl -s https://console.example.com/api/v1
```

```json
{
  "code": 0,
  "data": {
    "version": "1.0.2",
    "resources": [
      {
        "name": "users",
        "platform_only": false,
        "endpoints": [
          { "method": "GET", "path": "/api/v1/users", "permission": "user:r" },
          { "method": "POST", "path": "/api/v1/users", "permission": "user:rw" }
        ]
      }
    ]
  },
  "message": ""
}
```

(The example shows two endpoints of one resource; the answer lists all of
every resource.)

## 2. Tokens

Every request carries an API token:

```
Authorization: Bearer cdk_...
```

A token is a random string with the prefix `cdk_`. The console stores only its
SHA-256 hash (and the first characters, to recognise it by in a list), so the
token itself is shown exactly once, in the answer that creates it.

### 2.1 The first token

The API creates tokens, but creating one needs a token. The first is made in
the console: sign in as a platform administrator, open the Settings page and
its API tokens section, name the token, tick what it may do and copy it there
and then.

### 2.2 Every token after that

A token that holds `token:rw` creates, lists and revokes the tokens of its own
account:

```bash
curl -s -X POST https://console.example.com/api/v1/tokens \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{
    "name": "Nightly export",
    "permissions": { "device": "r", "audit": "r" },
    "expires_in_days": 30
  }'
```

```json
{
  "code": 0,
  "data": {
    "id": 417,
    "name": "Nightly export",
    "token_prefix": "cdk_Kx7Qm2Ui",
    "permissions": { "device": "r", "user": "none", "...": "none", "audit": "r" },
    "address_book_add": [],
    "status": "active",
    "created_at": "2026-12-10T14:37:59+00:00",
    "last_used_at": null,
    "expires_at": "2027-01-09T14:37:59+00:00",
    "revoked_at": null,
    "token": "cdk_Kx7Qm2UiWd8RzL9pT4vN6bYhC3sE1aGfJ0oHqAz"
  },
  "message": "Token created."
}
```

(`"..."` stands for the eleven areas left out here; the answer names all
thirteen.)

The body:

| Field | Meaning |
|---|---|
| `name` | Required. Yours, to tell the account's tokens apart. |
| `permissions` | An object with one entry per area the token may work in: `none`, `r` or `rw`. An area left out is `none`. |
| `address_book_add` | Ids of shared address books the token may add peers to even without `address_book:rw`. |
| `expires_in_days` | After how many days the token stops working: 1 to 3650. Left out or null, it never does. |

What a token may do is bounded by the account that creates it: a level above
the account's own is brought down to it, so a token can never be a way around
a delegated role. A token that would be able to do nothing is refused (422).
A token created through the API is bounded by the token that asks as well: a
level above the caller's is brought down to it, and an `address_book_add`
entry is kept only for a book the caller may itself add to or change.

### 2.3 What stops a token

- **Expiry.** `expires_at` passed: the token is answered 401 from then on, and
  its `status` reads `expired`.
- **Revocation.** `DELETE /api/v1/tokens/{id}` stops a token at once and for
  good (`status` reads `revoked`, `revoked_at` says when). It may be the token
  the request itself is signed with. Another account's token is not found (404).
- **Its owner's standing.** A token lives as long as its owner may act: the
  owner deleted or disabled, or no longer allowed to manage API tokens, ends
  every token of that account. And on each route the token is held to what its
  owner may do in the console today: when the owner loses an area, the token's
  level in it stops working, whatever its `permissions` still say. The
  add-only grants of address books go the same way: when the owner may no
  longer change address books, they stop working.
- **`is_active` cleared in the database** (the older way) keeps working as
  before: such a token is answered 401 as well.

Tokens created before tokens could expire or be revoked keep working as they
did: they never expire, and in the areas the API gained since (organizations,
departments, customers, support cases, teams, webhooks) they hold `none` until
revoked and made anew.

### 2.4 The areas

| Area | The endpoints it opens |
|---|---|
| `device` | `/devices` |
| `user` | `/users`, `/invitations` |
| `group` | `/user-groups`, `/device-groups` |
| `address_book` | `/address-books` and their peers, tags and rules |
| `audit` | `/audits/*`, `/sessions` |
| `organization` | `/organizations` (platform administrators only), `/departments` |
| `customer` | `/customers` and their notes and devices |
| `support_case` | `/support-cases` |
| `team` | `/teams` |
| `webhook` | `/webhooks` |
| `setting` | `/relay-status` |
| `token` | `/tokens` |
| `strategy` | No endpoint of version 1 needs it. |

`r` reads and lists; `rw` also creates, changes and deletes. `/health` and the
directory ask for a valid token only (the directory for none at all).

## 3. Whose rows a token sees

A token acts for the account that created it, and that account's organization
is the boundary: the token lists, reads and changes the rows of that one
organization and of no other. This is the console's own tenant isolation (the
tenancy package, `ARCHITECTURE_DECISIONS.md` ADR-006), not a rule of the API:
nothing is filtered by the API's own code.

- The row of another organization is **not found** (404), never shown and never
  changed, whatever its id.
- Three operations name a row in their body and look it up as a path would:
  adding or removing a member of a user group or of a device group, and
  assigning a device. A row of another organization is 404 there too, the same
  as the read of that row and the same as for an id that does not exist.
- Any other body attribute that names a row of another organization —
  `owner_user_id`, `account_manager_id`, the subject of a rule, `customer_id`
  inside a case — fails validation: 422 on that field, with the message an id
  that does not exist gets. Nothing is written.
- `organization_id` naming another organization than the caller's is 403.
- A **platform administrator** sees every organization. On the lists of
  devices, users, user groups, device groups and address books the filter
  `organization=<id or slug>` narrows to one; in a body that creates a row,
  `organization_id` says where to file it. The account behind such a token has
  no organization of its own: an account that nobody files goes to the default
  organization, and a user group, a device group or an address book made
  without one is filed in none.
- An account that is the contact of one customer and does not manage customers
  gets that customer, its devices and its cases, and nothing else.
- An account filed in no organization follows the installation. Where it has
  **one** organization, the account belongs to it like every other. Where it
  has **several**, the account belongs to none: it lists no tenant row — its
  own account and its own tokens are the only rows it is shown — and it may
  write none. Every write but on `/tokens` is refused with 422 on
  `organization_id`, before any row is looked up. The console files a new
  account that nobody files in the default organization; an account of none at
  all is what an installation upgraded from an earlier release may still hold.
- `organizations` is for platform administrators only: any other account is
  answered 403 on all of its endpoints, whatever its token holds.

One level finer than the organization is not applied here. Two rules that the
console's pages keep — which device folders an account may open, and with whom
an address book is shared — are not kept by `/api/v1`: a token with `device:r`
lists every device of its organization, one with `address_book:r` every address
book of it. Do not give a token for an area to an account that holds that area
only through such a row-level grant.

## 4. Calls

```
Authorization: Bearer cdk_...      the token
Accept: application/json           optional: the API answers JSON whatever is sent
Content-Type: application/json     with a body
```

- A write sends **one JSON object**, with `Content-Type: application/json`. No
  body and `[]` both mean "no fields". A body that is malformed JSON, a list
  with something in it, or a bare value is answered 400 before the route sees it.
- Send that content type. The framework reads a body as fields only under it
  (a form is parsed for a `POST`). Under another content type the fields would
  be dropped on the floor, so the API refuses the body instead:
  - on a `DELETE`, anything but one JSON object under a JSON content type is
    400 and nothing is deleted — a form, or a good JSON body under
    `text/plain`. Read as empty, it would delete a device for good without the
    address-book cleanup it asked for;
  - on `PUT` and `PATCH`, a body under a content type that is neither JSON nor
    a form is 400 — it would answer "updated" and change nothing.
- A field that is sent is set; one that is left out keeps its value. To clear a
  nullable field send `null`. `organization_id` cannot be changed on an
  existing row (422), and neither can an organization's `slug`.
- Every write route validates its body; failures are 422 (section 6).
- Dates are ISO 8601 in UTC (`2026-12-10T14:37:59+00:00`); date filters take a
  day (`2026-12-01`).

### 4.1 The envelope

Every answer is one JSON object:

| Field | Success | Error |
|---|---|---|
| `code` | `0` | the HTTP status |
| `data` | the row, the rows, or `null` | `null` |
| `message` | what was done; `""` on a list | what was refused |
| `total`, `current`, `total_pages`, `per_page` | on a list only | — |
| `errors` | — | on 422: each field with one message |

The HTTP status says the same thing `code` does on an error: 401, 403, 404 and
so on. Success is 200, and 201 when a row was created.

### 4.2 Lists and pages

Every list that can grow is one page:

```json
{
  "code": 0,
  "data": [ { "id": 20, "username": "acme.admin", "...": "..." } ],
  "total": 4,
  "current": 1,
  "total_pages": 1,
  "per_page": 50,
  "message": ""
}
```

| Query | Meaning |
|---|---|
| `page` | The page to return. Default 1. |
| `page_size` | Rows per page. Default 50; 1 at the least and 200 at the most. `per_page` is read as the same. |

A filter is a query parameter; the reference documents each one under its
operation. An empty result is an empty `data` with `total` 0, not an error.

Five lists are whole, with no page, because they are the children of one row:
the peers, the tags and the rules of an address book, and the notes and the
devices of a customer. They answer `{code, data, message}` with every row in
`data`.

## 5. One call for each resource

`$TOKEN` holds the token. The bodies are the ones `docs/api/openapi.yaml`
documents; `id` values are examples.

### 5.1 Users

```bash
curl -s -X POST https://console.example.com/api/v1/users \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"username": "dana.scully", "name": "Dana Scully", "email": "dana.scully@example.com",
       "password": "Meet-The-Policy-2026", "note": "Created by the inventory sync"}'
```

Lists with `GET /users` (`name`, `group`, `status`); one with `GET /users/{id}`.
`POST /users/{id}/enable` and `.../disable` turn an account on and off,
`POST /users/{id}/force-logout` ends its sessions, `DELETE /users/{id}` deletes
it. An account cannot disable or delete the one its own token belongs to.

### 5.2 Devices

```bash
curl -s "https://console.example.com/api/v1/devices?offline_days=30&page_size=200" \
  -H "Authorization: Bearer $TOKEN"
```

`GET /devices/{id}`; `POST /devices/{id}/assign` names the account and the
device group of a device, each by id or by name (`null` clears it);
`POST /devices/{id}/disable` is the soft delete of the console and `enable`
its undo; `DELETE /devices/{id}` deletes for good, and takes
`{"remove_from_address_books": true}` to take the device out of address books
too (that needs `address_book:rw` as well).

### 5.3 User groups and device groups

```bash
curl -s -X POST https://console.example.com/api/v1/user-groups \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"name": "Support tier 2", "note": "Escalations only"}'

curl -s -X POST https://console.example.com/api/v1/user-groups/71/members \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"user_id": 277}'
```

`GET /user-groups/{id}` returns the group with its `members`;
`GET /device-groups/{id}` with its `devices`. A member is removed with
`DELETE .../members` and a body naming it (`{"user_id": 277}` or
`{"user_name": "acme.tech"}`; a device by `device_id` or `rustdesk_id`).

### 5.4 Address books

```bash
curl -s -X POST https://console.example.com/api/v1/address-books/62/peers \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"rustdesk_id": "710000042", "alias": "Front desk PC", "hostname": "DESK-01",
       "force_always_relay": true, "tag_ids": [9]}'
```

`/address-books/{id}` itself is created, read, updated and deleted like any
row. Under it: `/peers` (the whole book), `/peers/{peer}`, `/tags`,
`/tags/{tag}`, `/rules` and `/rules/{rule}`. A rule is
`{"subject_type": "user", "subject_id": 277, "permission": 2}` — for everyone,
one account or one user group; 1 reads, 2 reads and writes, 3 owns the book.
A rule about an account or a group names it with `subject_id`, and that row
must be of the caller's organization (422 otherwise); a rule about everyone
has no subject. On an update the subject is checked before anything is
written, so a refused change leaves the rule as it was. A peer's `tag_ids`
names tags of the same address book; any other id is 422 too. A peer's id is
unique inside its book, as on the page: adding one that is already there is
409 and nothing is added.

Adding a peer is also open to a token without `address_book:rw` that holds an
add-only grant for that book (the `add` in the permission
`address_book:rw:add` the directory shows for this one endpoint). Such a token
gets back only the new peer's `id`.

### 5.5 Audits and sessions

```bash
curl -s "https://console.example.com/api/v1/audits/conn?id=710000001&date_from=2026-12-01" \
  -H "Authorization: Bearer $TOKEN"
```

`/audits/conn` (connections), `/audits/file` (file transfers), `/audits/alarm`
and `/audits/console` (what accounts did in the console and through this API).
`/sessions` reads the connection records as sessions, open and ended;
`/sessions/active` only the open ones.

### 5.6 Organizations and departments (the organization's own rows)

```bash
curl -s -X POST https://console.example.com/api/v1/organizations \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"name": "Umbrella", "slug": "umbrella", "labels": ["trial", "emea"],
       "limits": {"max_devices": 500, "max_users": 25, "max_concurrent_sessions": 20, "plan": "business"}}'
```

`/organizations` is for platform administrators only; `{id}` is an id or a
slug, and `limits` sent replaces the four limits together. `/departments` is a
tree: `parent_id` files a department under another, and deleting one moves its
accounts and sub-departments up.

### 5.7 Teams

```bash
curl -s -X POST https://console.example.com/api/v1/teams/136/customers \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"customer_id": 135}'
```

A team has accounts (`POST .../members`, `DELETE .../members/{user}`) and the
customers it serves (`POST .../customers`, `DELETE .../customers/{customer}`).

### 5.8 Customers

```bash
curl -s -X POST https://console.example.com/api/v1/customers \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"company": "Build Co", "contact_person": "Bob Builder", "email": "bob@buildco.example",
       "labels": ["vip"], "account_manager_id": 277}'

curl -s -X POST https://console.example.com/api/v1/customers/135/notes \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"body": "Called: the new branch opens on Monday."}'
```

`/customers/{id}/notes` and `/customers/{id}/devices` list and take notes and
devices (`POST .../devices` with `{"device_id": 22}`;
`DELETE .../devices/{device}` unassigns).

### 5.9 Support cases

```bash
curl -s -X POST https://console.example.com/api/v1/support-cases \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"customer_id": 135, "subject": "Printer will not print", "ticket_ref": "INC-7"}'
```

`status` is `open`, `in_progress`, `on_hold`, `resolved` or `closed`; the
device of a case must be one assigned to the customer; the assignee an account
of the case's organization. The list filters by customer, device, assignee and
status, and `filter=open|done`.

### 5.10 Webhooks

```bash
curl -s -X POST https://console.example.com/api/v1/webhooks \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"name": "ERP", "url": "https://erp.example.com/hooks/mytel",
       "events": ["support_case.created", "customer.created"]}'
```

The answer holds the webhook's `secret`, this once. The address must be http
or https, on the public internet, and its host must resolve: a private range or
a name that does not resolve is refused (422 on `url`). `POST
.../rotate-secret` makes a new secret and shows it once; `POST .../test` posts
a `ping` now and returns what came back.

Every delivery is signed so the receiver can tell it came from the console:

```
X-MyTel-Event: support_case.created
X-MyTel-Timestamp: 1765379879
X-MyTel-Signature: sha256=<hex HMAC-SHA256 of "<X-MyTel-Timestamp>.<body>" with the secret>
```

The events are `support_case.created`, `support_case.updated`,
`customer.created` and `device.pending_approval`. These four are the console's
own names (`Webhook::EVENTS`); any other is 422 on `events.0`.

### 5.11 Invitations

```bash
curl -s -X POST https://console.example.com/api/v1/invitations \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"email": "fox.mulder@example.com", "username": "fox.mulder", "name": "Fox Mulder",
       "user_group_ids": [71], "device_group_ids": [200]}'
```

The answer holds `accept_url`, this once, and `mail_sent`. The invited account
is never a platform administrator, and groups the caller could not grant
itself are refused. `DELETE /invitations/{id}` revokes one that was not
accepted yet.

### 5.12 Console state

```bash
curl -s https://console.example.com/api/v1/health -H "Authorization: Bearer $TOKEN"
curl -s https://console.example.com/api/v1/relay-status -H "Authorization: Bearer $TOKEN"
```

`/health` tells whether the console is ready (database, ID server, relay
servers) and its version, for any valid token; not ready is 503 with the facts
still in `data`. `/relay-status` (`setting:r`) tells what the console knows
about its relay servers: configured, reachable, latency, pool size, sessions
carried. Neither returns an address, a port, a host name or a secret.

## 6. Errors

One shape for all of them:

```json
{ "code": 403, "data": null, "message": "This action is unauthorized." }
```

and on 422 the fields:

```json
{
  "code": 422,
  "data": null,
  "message": "The contact person field is required.",
  "errors": { "contact_person": ["The contact person field is required."] }
}
```

| Status | When |
|---|---|
| 400 | The body of a write is not one JSON object, or came under a content type its method would not read: on a `DELETE`, anything but JSON; on `PUT` and `PATCH`, anything but JSON or a form. |
| 401 | No token, or one that is unknown, revoked, expired, or whose owner is gone, disabled or may no longer manage tokens. |
| 403 | The token does not hold the permission the route needs; the resource is for platform administrators only; `organization_id` names another organization than the caller's; or a token without `address_book:rw` asks to remove a device from address books. |
| 404 | A row with this id that the caller may see does not exist — one of another organization included, in the body of the membership and assignment operations as on a path; or a path under `/api/v1` that is not served. |
| 405 | The path is served, but not with this method. `Allow` names the methods it takes. |
| 409 | Adding a peer whose RustDesk id is already in that address book. Nothing is added. |
| 422 | The body failed validation, or names a row that is not in the caller's organization — one that does not exist and one of another organization are answered alike; or the account belongs to no organization in an installation that has several (section 3), on `organization_id`. |
| 429 | The request ceiling of the account was reached. `Retry-After` says how long to wait. |
| 503 | `/health` only: the console is not ready. |

A 404 never says which model the id was looked for, and a 403 never says
whether the row exists: a token cannot find out what another organization owns.
A 422 says of a row of another organization what it says of an id that does
not exist. Validation is answered on the fields, with one message each.

## 7. Rate limit

**120 requests a minute for one account**, counted over all of the account's
tokens and every endpoint together. The 121st is 429. A request without a
valid token is refused before it is counted (401); on the directory, which
needs no token, it counts for its address.

Every answer to a request that carried a valid token says how much is left:

```
X-RateLimit-Limit: 120
X-RateLimit-Remaining: 117
```

and the 429 adds `Retry-After` (seconds) and `X-RateLimit-Reset` (a Unix
timestamp). The limit is per account, not per token: a second token of the same
account does not double it.

## 8. Versioning

The version is in the path. `/api/v1` is version 1.

Within a version the console only adds:

- new endpoints, and new optional query parameters;
- new fields in answers, and new optional fields in bodies.

A field keeps its name, its type and its meaning, and a field is never removed.
A new value can appear in a field that enumerates (`status` of a case, for
one): a client must take a value it does not know as "not known", not as a
failure. New endpoints need a permission an older token may hold at `none`,
and so change nothing for it.

What is not an addition — a removed or renamed field, a changed meaning, a
field that becomes required — gets **version 2 under `/api/v2`**. Version 1
keeps answering unchanged while version 2 exists, and its end is announced in
the console's changelog at least two minor releases ahead.

`GET /api/v1` and `GET /api/v1/health` tell the version of the console a
client is talking to.

## 9. What is written down

Every write through the API is in the console's audit trail
(`GET /api/v1/audits/console`): the action, the row, the account and one
sentence ending in `(API)`. Creating and revoking a token is there too; the
token itself never is.

## 10. Before going to production

- Keep the token where the script runs, not in the repository; it is shown once.
- Give a token the least it needs: `r` where nothing is changed, and an expiry
  for anything that is not a permanent integration.
- A second token for a second integration, so one can be revoked alone.
- Read `GET /api/v1` at start-up rather than keeping a copy of the endpoint
  list: it is what this console serves.

## 11. Limits of this version

- The row-level rules of the console's pages in section 3.
- A token belongs to an account. When that account is deleted, its tokens go
  with it; an integration that must outlive people needs an account of its own.
- `DELETE /devices/{id}` deletes for good. Disabling (`POST .../disable`) is
  the reversible one.

## 12. The contract

`docs/api/openapi.yaml` (OpenAPI 3.1) is checked against the console by
`upstream/cortendesk/tests/Feature/MyTel/Api/`:

- *OpenApiContractTest*: for every operation of the document, a request made
  exactly as documented is answered with a status the document names, in the
  envelope, field for field as its schema says; every route of `/api/v1` is in
  the document and the document has no route that is missing; each operation
  names the permission its route declares; every `$ref` is defined.
- *AuthorizationTest*, *TenantIsolationTest*: no token, revoked, expired,
  insufficient permission, another organization — and that nothing changes.
- *PaginationValidationTest*, *MiddlewareOrderTest*: one page shape, every
  write validated, one error shape, one middleware order with the routes cached
  or not.

```bash
cd upstream/cortendesk && php artisan test tests/Feature/MyTel/Api
```

The document is at the repository root, outside the application tree. A run
that has the whole repository finds it: continuous integration, and
`scripts/dev/test-php.sh`, which mounts the repository read-only around the
application directory. One that has only `upstream/cortendesk` must name it:

```bash
MYTEL_OPENAPI_SPEC=/path/to/docs/api/openapi.yaml php artisan test tests/Feature/MyTel/Api
```

Where it is not at hand, the contract tests say so and skip.

When the document is edited, keep to the YAML it is written in: the test reads
it with a reader of its own (`Yaml.php`, the console has no YAML library).
Block mappings and block sequences, one-line strings in quotes, flow sequences
(`[a, b]`) only for short lists of scalars, no flow mappings (`{...}`) and no
multi-line strings. Add an endpoint to `routes/api.php` and the test fails
until the document has it; a field in an answer that the document lacks, or the
other way round, fails the operation it belongs to.
