# MyTel Remote — security hardening

What the console (`upstream/cortendesk`) and the server (`upstream/cortendesk-server`) now do differently
from the upstream core, why, and what is left for deployment and integration. Tests named here live in
`upstream/cortendesk/tests/Feature/MyTel/Security/`.

## First administrator

There is no built-in administrator password. `database/seeders/MyTelSecuritySeeder.php` creates the first
administrator only when no administrator exists, from `MYTEL_REMOTE_ADMIN_USERNAME` (default `admin`) and
`MYTEL_REMOTE_ADMIN_PASSWORD` (no default). It refuses a password that fails the policy below, and says so in
the log and on the console, naming the reason and never the password. Set the variable and run
`php artisan db:seed` to retry. `DatabaseSeeder` and `DockerSeeder` both call it.

The same seeder stores `require_device_approval` as enabled when the setting does not exist yet. A value an
operator has already chosen is kept.

## Password policy

`app/Support/PasswordRules.php` is the only definition: at least 12 characters with upper-case, lower-case
and numeric characters. `MYTEL_REMOTE_PASSWORD_MIN_LENGTH` can raise the minimum, not lower it.

The rule is applied wherever a password is set: password reset, invitation acceptance, the account page,
user creation and edit in the console, and the admin API. Sign-in is not checked, so existing passwords keep
working until they are changed.

`MYTEL_REMOTE_PASSWORD_BREACH_CHECK=1` also refuses passwords that appear in known data breaches. The check
sends five characters of the hash prefix to the range search of `api.pwnedpasswords.com`, never the password.
It is off by default, and it fails open: if the service cannot be reached within 5 seconds the password is
accepted and the error is reported.

## Sessions

The default session driver is `database`. With it, "force logout", disabling an account and a password reset
end the sessions that user holds in other browsers (`SessionRevocationTest`). A deployment that selects
another driver does not get this: `SESSION_DRIVER` must be `database`.

## Client bearer tokens

`client_tokens` stores the sha256 of each client token in `token_hash`; the plaintext is returned once, by
`POST /api/login`, and is never written to the table. The client API is unchanged. Migration
`2026_12_11_000001_hash_client_tokens.php` hashes the rows that were stored in clear before, so those clients
stay signed in. Its `down()` drops the hashes, because the plaintext cannot be recovered.

## Single sign-on tokens

A RustDesk client that signs in through single sign-on polls `oidc_auth_requests` for the access token the
identity provider issued. The column stores it encrypted with the application key
(`OidcAuthRequest::access_token`, encrypted cast; DEF-012), and the model hides it from JSON together with
the code, state, nonce and verifier. The client still receives the clear token once, by the poll it already
makes. Nothing logs it.

Migration `2026_12_11_000090_encrypt_oidc_auth_request_tokens.php` widens the column to `text` and encrypts
the rows that were stored in clear before, in place, so a sign-in that is waiting across the upgrade
completes. Run it as part of the release switch: run ahead of the new code, it would hand the old code an
encrypted value. Its `down()` empties the column, because there is no way back to clear.

A row whose value cannot be decrypted — written under another application key — is refused with the expiry
message and deleted, and the warning in the log names the request, not the value. Changing `APP_KEY` therefore
makes every sign-in in flight start again.

## Client sign-in throttling

`POST /api/login` fails five times per account and address a minute, and twenty times per address, counting
failures only and clearing the account's counter on success. It raises the same alarm records as the console
form (brute force, address spraying), and answers HTTP 200 with an `error` the client shows. The route's own
request ceiling is 120 a minute, so it is the failure budgets a client meets, not a bare 429.

## Device identity

New devices wait for approval by default. A device whose stored uuid is empty could previously be taken over
by anyone who knew its ID and sent a sysinfo. Now it can be written only while it is pending, or within
`mytel.device_claim_window_minutes` (15) of its registration, or by a client token that was issued to that
device, which must carry the same uuid when it carries one. A device with a stored uuid accepts only that
uuid. Heartbeats still report presence without it.

A device added by hand on the Devices screen or on the device detail page is created pending while the
approval gate is on (DEF-013), like a device that registers itself: a client that posts its ID only moves
it within the Pending tab, and it becomes active when an operator approves it after its client has
reported. With the gate off it is created approved, as any other new device. An operator who approves
such a row before its client has reported leaves it claimable for the rest of the window.

## Audit ingestion

`/api/audit/conn`, `/api/audit/file` and `/api/audit/alarm` store records only for device IDs the console has
registered, and refuse a uuid that contradicts the stored one. An unknown ID gets
`404 {"error":"Unknown device"}` and nothing is stored. Each device may add 120 records a minute to its own
history, whatever addresses it sends from.

## Security headers

`app/Http/Middleware/SecurityHeaders.php` runs on every console response:

- `X-Frame-Options: DENY`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin` (share pages keep their stricter `no-referrer`)
- `Permissions-Policy`: camera, microphone and geolocation denied, except that the browser client and the
  share pages allow camera and microphone
- `Content-Security-Policy`, enforced: `frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'`
- `Strict-Transport-Security: max-age=2592000` when `MYTEL_REMOTE_HSTS` is exactly `on` and the request
  is HTTPS (default off; no header before the operator switches it on). Behind the proxy of the built-in
  TLS, which sends its own promise of a year with the subdomains, the proxy drops this one: one promise
  goes out (`docker/Caddyfile`; DEF-026)

The full policy is sent as `Content-Security-Policy-Report-Only` until `MYTEL_REMOTE_CSP_ENFORCE=1`:

```
default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' 'wasm-unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self' ws: wss:; worker-src 'self' blob:; frame-src 'self' blob:; child-src 'self' blob:; media-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'
```

It keeps the browser client working: WebSockets (`ws:`/`wss:`), workers, WASM, and media and blob URLs. It
still needs `'unsafe-inline'` and `'unsafe-eval'` for scripts because four views hold inline scripts and the
console's components are compiled in the browser. `MYTEL_REMOTE_CSP_REPORT_URI` adds a `report-uri` to the
Report-Only header, so a deployment can collect violations before enforcing. The headers are verified by
tests on the response, not in a real browser.

## Secrets in JSON

`AddressBookEntry` no longer serialises `password_enc` and `hash`. The token hash of `ClientToken` and
`ApiToken`, and the password fields of `User`, are hidden as well (`HiddenSecretsTest`). The access token
of a single sign-on request is hidden with its code, state, nonce and verifier (`OidcTokenAtRestTest`).

## Update check

`app/Support/UpdateChecker.php` asks only `brand.update_check_url`, and only when `brand.update_check` is
on, which it is not by default. No request goes to any upstream project.

## Configuration

All knobs are in `upstream/cortendesk/config/mytel.php`.

| Variable | Default | Meaning |
|---|---|---|
| `MYTEL_REMOTE_ADMIN_USERNAME` | `admin` | Login name of the first administrator |
| `MYTEL_REMOTE_ADMIN_PASSWORD` | none | Its password; must satisfy the policy |
| `MYTEL_REMOTE_PASSWORD_MIN_LENGTH` | `12` | Minimum password length, never below 12 |
| `MYTEL_REMOTE_PASSWORD_BREACH_CHECK` | off | Refuse passwords found in data breaches |
| `MYTEL_REMOTE_REQUIRE_DEVICE_APPROVAL` | on | Stored as the approval setting when it does not exist |
| `MYTEL_REMOTE_CSP_ENFORCE` | off | Send the full Content-Security-Policy enforced |
| `MYTEL_REMOTE_CSP_REPORT_URI` | none | Where browsers report violations of the Report-Only policy |
| `MYTEL_REMOTE_HSTS` | off | `on` sends HSTS on HTTPS responses; any other value, or none, sends nothing |

## Server

- A relay request that `hbbs` passes on to a device no longer carries the controller's token or permission
  overrides (port of rustdesk-server PR 756, via marcpope/cortendesk-server PR 23). The device policy still
  checks the token first; it now stays at `hbbs`.
- `hbbr` matches an IPv4 client against its relay lists in either the plain or the IPv4-mapped form
  (port of rustdesk-server PR 748): at accept, after the WebSocket handshake, and during a session.
- `upstream/cortendesk-server/CHANGES.md` lists both.

About the two CVEs published against RustDesk Server in December 2026, as far as this fork goes:

- **CVE-2026-30784** (missing authorization in `handle_punch_hole_request`, the RegisterPeer handler and relay
  forwarding; the advisory names OSS releases through 1.1.15). This fork is based on 1.1.17 and: does not
  accept punch-hole or local-address requests over UDP at all (`src/rendezvous_server.rs`); checks the
  initiator and the target against the console's device policy on every punch-hole and relay request over
  TCP and WebSocket; updates a peer's address on `RegisterPeer` only for a peer registered with a key and
  only from the same address, otherwise asks for the key; and now strips the relay fields above. The policy
  applies only when the console connection is configured; without it the server behaves like upstream.
- **CVE-2026-30790** (brute forcing the password challenge). The file it names, `src/server/connection.rs`,
  belongs to the RustDesk client and the Pro server; it is not in this server, which verifies no password.
  The console side of "API login" brute forcing is the sign-in throttling above.

The advisory text was read from the GitHub advisory database; the NVD records could not be retrieved.

## Open points

These were the open points of the branch `wp/security-hardening` before integration; none of these files
was changed on that branch. The first column keeps them as they were written. The second column is what
the default branch holds at `2b6d108`, read on 2026-12-11 (a reading of the tree and of its history, not
a test run for this table).

| Open point, as written | State on 2026-12-11 | Where |
|---|---|---|
| The console image sets `SESSION_DRIVER=file`; it must set `database`. | Done. The default of the console is `database` and a test asserts it (`eee61d1`). The product image, the Compose file and the entry point set `database` since the image entered the default branch (`8821696`). One development script still sets `file` | `config/session.php:21`; `SessionRevocationTest.php:97`; `docker/Dockerfile:191`; `docker/compose.yml:66`; `docker/entrypoint.sh:249`; `scripts/dev/serve.sh:53` |
| `app/Services/ServerLink.php` keys the access tokens it sends the server by the empty `token` column; it must send `token_hash`. | Done (`eee61d1`): the query selects `token_hash` and the map of the tokens is keyed by it | `app/Services/ServerLink.php:95-106` |
| `ImportLejianwen` matches client tokens on `token`; it must match on `token_hash`. | Done (`eee61d1`): each carried-over token is matched on its hash | `app/Console/Commands/ImportLejianwen.php:582-583` |
| Hints that still say "At least 8 characters" in the language files and three views. | Done for what a page shows (`eee61d1`): the three views print the minimum of the policy, and the key `at_least_8_characters` left the English and the Persian catalog. Left: that unused key is still in the 13 optional catalogs (two files each); no view and no class reads it | `auth/invite.blade.php:45`; `auth/password-reset.blade.php:24`; `livewire/account-profile.blade.php:106` (all under `resources/views/`); `lang/en/mytel.php:111` |
| `Device.php`, `SettingsPage.php` and `SetupWizard.php` fall back to "approval off" when the setting row is missing; the seeder now stores the row. | Still as written: the three files read the setting with the default `'0'`, so a missing row still means approval off there. What stands between that and an installation is the seeder, which stores the row when it is missing and runs at every start of the container | `app/Models/Device.php:119`; `app/Livewire/SettingsPage.php:243`; `app/Livewire/SetupWizard.php:71`; `database/seeders/MyTelSecuritySeeder.php:85-86`; `docker/entrypoint.sh:719` (through `DockerSeeder.php:20`) |
| `PasswordReset` and `DeviceShare` do not hide their token columns from JSON. | `PasswordReset`: done (`eee61d1`). `DeviceShare`: hides its `token_hash` as well; that line is in the tree since the upstream was imported (`09bb4b9`), and no commit of this project added it. Why the point named this model: not determined. No test of `HiddenSecretsTest.php` asserts the two (it names `AddressBook`, `ApiToken`, `ClientToken` and `User`) | `app/Models/PasswordReset.php:17`; `app/Models/DeviceShare.php:44` |
| `config/cortendesk.php` `update_check` has no effect any more. | Done (`eee61d1`): the key is gone from that file, and the check is read from the brand configuration only | `config/cortendesk.php:219-225` (a comment says where it went); `config/brand.php:49` and `:51`; `app/Support/UpdateChecker.php:31` and `:37` |
| Enforcing the full Content-Security-Policy needs the inline scripts removed from four views and the browser-side components built for it. | Still open: four views hold an inline script block, the switch is off by default, and DEF-014 is open in the register. The policy enforced was not verified in a browser | `livewire/client-download-manager.blade.php:262`; `overview.blade.php:263`; `share.blade.php:41`; `webclient.blade.php:42` (all under `resources/views/`); `config/mytel.php:69`; `app/Http/Middleware/SecurityHeaders.php:71` |

Paths are under `upstream/cortendesk/` unless they start with `docker/` or `scripts/`.

Of the eight, six are done — one of them leaves an unused line in the optional catalogs, and one carries
a detail that was not determined — and two are open: the default of the approval setting in the three
files, and the enforcement of the full policy. The "Verification" section below was measured before
these were closed and keeps its counts of that time.

## Verification

Measured on the branch `wp/security-hardening`, in containers:

- PHP suite on MariaDB 10.6: 1335 tests, 1334 passed, 1 failed (5926 assertions). The failure is
  `ServerLinkTest › maps hashed access tokens`, which needs the `ServerLink.php` change listed under "Open
  points". The untouched baseline had 1217 tests; 118 were added, none removed.
- PHP suite on MySQL 8.4: 1335 tests, 1334 passed, the same 1 failed.
- `php artisan lang:check`: 2184 keys, 14 languages, no drift (same as the baseline; no new strings).
- Server, `cargo test --locked` (rustc 1.100.1, Alpine): 105 passed, 0 failed, including the six tests added
  or extended here.
- The token migration on a fresh SQLite database: migrates, hashes a row stored in clear, and survives
  `down()` and `up()` again.

Not verified: the headers in a real browser (the tests assert on the response only), and the breach
lookup against the live service (faked in the tests). The server against real clients was seen on
2026-12-11: the unmodified official client registered at the servers and opened sessions, from the
network of the installation and from a network outside (`TEST_REPORT.md`, section 9); whether the
clients of the product's own build do the same is not verified.
