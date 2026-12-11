# MyTel Remote — Security audit (record of 2026-12-11)

An engineering record, not a certification. It states what the product does
and where the evidence of each control is, what the public surface answered
when it was measured, and what is open. It does not conclude that the product
is free of vulnerabilities, and nothing in it was verified by a second party.

## 1. Scope and method

- **Written by** the records agent of the engineering team, on 2026-12-11, for
  the default branch at `aba61ee`. Nothing was executed for this record and no
  request was sent.
- **Read for it:** `docs/SECURITY_HARDENING.md`, `docs/TENANCY.md`,
  `docs/DEFECT_REGISTER.md`, `docs/LICENSING.md`, `docs/CONFIGURATION_CONTRACT.md`,
  `docs/CONTINUOUS_INTEGRATION.md`, the workflows `ci.yml` and `security.yml`,
  the deployment files (`docker/compose.yml`, `docker/compose.tls.yml`,
  `docker/Caddyfile`, `docker/nginx.conf.template`, `docker/entrypoint.sh`),
  and the names of the test files under `upstream/cortendesk/tests/`.
- **The measured surface** (section 3) is the work of the main session on the
  private installation, read on 2026-12-11: a self-check.
- **Not done:** a line-by-line review of the console and of the two servers, a
  penetration test, a threat model, an independent review (section 6).

The tests named below are automated tests. They prove what they assert, on
the revision they ran on; the counts of the last recorded runs are in
`docs/TEST_REPORT.md`.

## 2. What the product does, and the evidence of each

### 2.1 Accounts and sign-in

| Control | Evidence | What the evidence does not show |
|---|---|---|
| No built-in administrator password. The first administrator is created only from installer-provided credentials; a password that fails the policy is refused and named in the log without its value | `MyTelSecuritySeeder.php`; `AdministratorBootstrapTest` | — |
| Password policy: at least 12 characters with upper-case, lower-case and numeric characters; the minimum can be raised, never lowered | `app/Support/PasswordRules.php`; `PasswordPolicyTest` | Sign-in is not checked: an existing password keeps working until it is changed |
| Breach lookup, off by default: refuses passwords that appear in known breaches; sends five characters of the hash prefix; fails open after 5 seconds | `MYTEL_REMOTE_PASSWORD_BREACH_CHECK` | It is off; the live lookup is faked in the tests and is not verified against the service |
| Sessions in the database, so that "force logout", disabling an account and a password reset end the sessions of other browsers | `SessionRevocationTest`; `docker/compose.yml` and `docker/entrypoint.sh` set `SESSION_DRIVER=database` | — |
| With built-in TLS the session cookie is `Secure` | `docker/entrypoint.sh`; the upstream test `SessionCookieSchemeTest` exists | The flags of the cookie on the installation were not read for this record |
| Sign-in limits of the console: 20 attempts per address and 5 per account per 60 seconds | measured on the private installation (section 4); the upstream test `LoginBruteForceTest` exists | The limits of the other routes were not measured |
| Sign-in limits of the client API: five failures per account and address a minute and twenty per address, with the same alarms as the console form | `ClientLoginThrottleTest` | — |
| Two-factor authentication of the upstream console | the tests `TwoFactorTest` and `ClientSecondFactorTest` exist and are part of the suite | Not examined for this record; whether the administrator of the private installation has it on is not recorded |

### 2.2 Tokens and secrets at rest

| Control | Evidence | What the evidence does not show |
|---|---|---|
| Client bearer tokens are stored as a hash; the plaintext is returned once and never written to the table | `ClientTokenStorageTest` | — |
| The single sign-on access token is stored encrypted; a row that cannot be decrypted is refused and deleted (DEF-012) | `OidcTokenAtRestTest` | The client still receives the clear token once, by its poll |
| Password fields, token hashes and the secrets of address-book entries are hidden from JSON | `HiddenSecretsTest` | `docs/SECURITY_HARDENING.md` lists the token columns of `PasswordReset` and `DeviceShare` as an open point; whether that was closed was not re-examined |
| The application key, the link secret and the server key pair are generated once and never silently regenerated; on an initialized installation a missing one stops the container | `docker/entrypoint.sh` | — |
| File modes: the server's private key 600, the backup directory 700, the cached configuration 600 | `docker/entrypoint.sh` | — |
| No outbound update check unless it is switched on, and then only to the configured address | `UpdateCheckTest`; `docker/entrypoint.sh` (`CORTENDESK_UPDATE_CHECK` defaults to false) | — |

### 2.3 Devices

| Control | Evidence | What the evidence does not show |
|---|---|---|
| New devices wait for approval; the setting is stored as enabled when it does not exist | `DeviceApprovalGateTest`; `MyTelSecuritySeeder.php` | — |
| A device's identifier can be written only while the device is pending, within the claim window (15 minutes) of its registration, or by a client token issued to that device | `DeviceClaimTest` | — |
| A device added by hand is created pending while the gate is on (DEF-013) | `ManualDeviceClaimTest` | An operator who approves such a row before its client has reported leaves it claimable for the rest of the window |
| Audit records are stored only for devices the console has registered, at most 120 per device per minute | `AuditIngestionTest` | — |

### 2.4 Tenant isolation

| Control | Evidence | What the evidence does not show |
|---|---|---|
| Every account and every approved device belongs to an organization; a query of an organization-bound account returns its organization's rows only, on every surface (pages, client API, administrator API, exports) | `IsolationTest`, `TenantIsolationTest`, `AccountPlacementTest`, `ClientEnrollmentTest`, `DeviceApprovalTest`, `DeviceAssignmentTest`, `OrganizationSeederTest`, `PagesTest`; `tests/Feature/MyTel/Api/TenantIsolationTest` and `AuthorizationTest`. 177 test cases in twelve files as counted on 2026-12-10
(`docs/TENANCY.md`, section 10) | `docs/TENANCY.md`, section 9, lists paths left open with their reason: an "accessed from" link a delegated account can write to a user group of another organization (the row is out of place; it exposes nothing), and an error page on the client single sign-on callback when the account is refused |
| Seven system roles; the platform-only role is never given to an organization account; with several organizations no organization account reaches the settings | `RoleMatrixTest`; `SystemRolesTest` | — |
| Limits on accounts and devices, enforced on every path that creates them | `LimitsTest` | The concurrent-session limit and the plan are recorded, not enforced (`docs/TENANCY.md`, section 6) |
| Webhooks: signature by HMAC-SHA256 over a timestamp and the body, the secret encrypted and shown once, timeouts, no redirects, and a guard that refuses every non-public address | `WebhookTest`; `SsrfGuardTest` | `device.pending_approval` is listed as an event but not yet dispatched to webhooks (`docs/TENANCY.md`, section 9) |

### 2.5 Headers and transport

| Control | Evidence | What the evidence does not show |
|---|---|---|
| On every console response: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, a `Permissions-Policy` that denies camera, microphone and geolocation (the browser client and the share pages allow camera and microphone) | `SecurityHeadersTest`; `app/Http/Middleware/SecurityHeaders.php` | Asserted on the response in tests; not seen in a browser |
| Enforced part of the content security policy: `frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'` | `SecurityHeadersTest` | As above |
| The full policy is sent as `Content-Security-Policy-Report-Only` | `SecurityHeadersTest` | It is **not enforced**: four views and the Livewire script injection need inline scripts (DEF-014, open) |
| HSTS only after the operator switches it on (DEF-018) | `SecurityHeadersTest`; the end-to-end test of the installer | Two layers send it: with built-in TLS the proxy sends `max-age=31536000; includeSubDomains` in place of the application's header (`docker/Caddyfile`, `docs/CONFIGURATION_CONTRACT.md`); the application's header is 30 days, on HTTPS responses, when the setting is exactly `on` (`docs/SECURITY_HARDENING.md`) |
| Built-in TLS: a separate proxy container obtains and renews the certificate; the console's plain port is then bound to the loopback interface of the host | `docker/compose.tls.yml`, `docker/Caddyfile` | The protocol versions and cipher suites offered were not examined |
| The proxy has no administration interface and offers HTTP/1.1 and HTTP/2 only | `docker/Caddyfile` | — |
| Forwarded headers are honoured from a list of proxies, never from any address; the WebSocket bridge never passes on a client-supplied forwarded address | `docker/entrypoint.sh`, `docker/nginx.conf.template`; the upstream test `TrustedProxyTest` exists | — |

### 2.6 The web server in the container

| Control | Evidence |
|---|---|
| The server's version is not announced; hidden files (`.env`, `.git`, any name that starts with a dot, at the root or in any directory) answer 404 | `docker/nginx.conf.template` |
| Request bodies are limited to 32 MB everywhere but the installer upload, which needs a signed URL; installer files are served from an internal location that cannot be reached from outside | `docker/nginx.conf.template` |
| The access log leaves out the query string, cuts the tokens of two paths, and records neither the Referer nor the User-Agent | `docker/nginx.conf.template` |
| PHP-FPM listens on the loopback interface of the container and executes `.php` files only | `docker/entrypoint.sh` |

### 2.7 The container

| Control | Evidence | What the evidence does not show |
|---|---|---|
| The container starts as root for one step (making the data volume writable) and then switches to an unprivileged user; if it cannot switch, nothing is started | `docker/entrypoint.sh` | — |
| All capabilities are dropped except the five that step needs; `no-new-privileges`; no Docker socket is mounted; log files are rotated; the restart policy is set | `docker/compose.yml` | The smoke test checks the user of the processes, file modes, log rotation and the restart policy (`docs/DEPLOYMENT.md`); it is not a scan of the image |
| The image is scanned for known vulnerabilities with Trivy on every `security` run | job `image-scan` of `.github/workflows/security.yml` | The result in the runs of `4199e70` and `f6588ae` was not read; the run of `aba61ee` had not finished (section 6) |

### 2.8 The ID and relay servers

| Control | Evidence | What the evidence does not show |
|---|---|---|
| A relay request passed on to a device no longer carries the controller's token or permission overrides; the relay server matches an IPv4 client in the mapped form as well | `upstream/cortendesk-server/CHANGES.md`; `cargo test --locked` of the whole tree (105 passed on 2026-12-10; a job of `ci` since then) | Not verified against real clients |
| On two vulnerabilities published against RustDesk Server in December 2026: the server does not accept punch-hole or local-address requests over UDP, checks initiator and target against the console's device policy, and strips the relay fields; it verifies no password itself | `docs/SECURITY_HARDENING.md` | The device policy applies only when the console connection is configured; without it the server behaves like upstream. The advisory text was read from the GitHub advisory database; the NVD records could not be retrieved |

### 2.9 Supply chain

| Control | Evidence | What the evidence does not show |
|---|---|---|
| Third-party actions are pinned to full commit SHAs; tool images by digest; no checkout leaves a token in the working tree; workflow level permission is read-only; pull requests from forks get no secret | `.github/workflows/ci.yml` and `security.yml` (read on 2026-12-11); `scripts/ci/actionlint.sh` | — |
| Secrets in the history: scanned before every push | gitleaks: no leak before every push of 2026-12-11 (`docs/TEST_REPORT.md`, section 8) | A scan that reads no commit is not a pass (`docs/LESSONS_LEARNED.md`) |
| Advisories of the locked packages of the console and of the browser client | jobs `composer-audit` and `npm-audit` of `security` | Their result in the runs of `4199e70` and `f6588ae` was not read |
| Every component the product distributes has an admitted licence | job `license-inventory` of `security` | It **fails by design** on every revision: `hbb_common` states no licence and the owner's acknowledgement is pending (`docs/LICENSING.md`, section 6) |

## 3. The public surface as measured

Measured by the main session on 2026-12-11 on the private installation, which
runs on the public name of the product. How the requests were made is in the
private record. The checks used two temporary accounts, which were removed
afterwards (section 4).

| Request | Answer |
|---|---|
| The setup page | redirects to the sign-in page |
| The administrator API without credentials (`/api/v1/devices`) | 401 |
| Sensitive paths: the environment file, other dotfiles, the storage path and the like | 404 or 400 |
| `TRACE` | 405 |
| Plain HTTP | 308 to HTTPS |
| WebSocket upgrade to the ID server, through the proxy | 101 |
| From a network outside: `/api/version` | `1.0.0` |
| From a network outside: `/health/ready` | `ready: true` |
| The certificate | Let's Encrypt, valid 2026-12-11 to 2027-03-11 |
| `Strict-Transport-Security` over HTTPS | `max-age=31536000; includeSubDomains`; nothing of it over plain HTTP |
| Sign-in pages and console pages over HTTPS, in both languages | shown in the browser |
| `mytel-remote doctor` | "All checks passed (0 warnings)" |

How far this goes:

- Dotfiles answer 404 by a rule of the web server in the container
  (`docker/nginx.conf.template`). Which layer gives the other answers was not
  examined.
- The console records the real client address behind the proxy: a failed
  sign-in was logged with it.
- The certificate is one day old. Its renewal has not been seen.
- **Not probed:** the device ports from outside; any route beyond those listed;
  any attempt to use an account; the management services of the host and of the
  network equipment.

## 4. Transport, HSTS, sign-in limits, accounts

**Transport.** TLS is built in and was set up through the installer with the
public name. Plain HTTP answers with a permanent redirect (308), the WebSocket
bridge answers through the proxy, and the console's plain port is reachable
from the host's loopback interface only. Not examined: the protocol versions
and cipher suites offered, a renewal of the certificate, and the encryption of
the native protocol, which is the upstream's and was not reviewed.

**HSTS.** The header is sent over HTTPS only, as measured. The setting lives in
the settings file of the installation and was read back after a restart. On the
way, DEF-022 was found: a variable exported in the shell of the installer
reaches the containers of that run and is lost at the next start, because the
installer writes a fixed set of keys into the settings file and says nothing.
DEF-022 is open. A way back from HSTS is not immediate for browsers that have
already received the header: they remember it for the time it names
(`docs/DEPLOYMENT.md`).

**Sign-in limits.** The console allows 20 attempts per address and 5 per
account per 60 seconds (measured); the client API stops a client after five
failures per account and address a minute, and an address after twenty
(tested). Not measured: the limits of the administrator API and of any other
route.

**Accounts.** The two temporary accounts of the checks were removed; one
administrator remains. Not recorded: whether two-factor authentication is on
for that account, and when its password was last changed.

## 5. Open findings

Severity is the one of the register. Findings without an entry there are
marked "not rated"; this record rates nothing.

| ID | Severity | Finding | Owner | State on 2026-12-11 |
|---|---|---|---|---|
| DEF-001 | P1 (release blocker) | No credential for the commercial registry (Docker Hub) | Owner | Blocked, external. Images are published to GitHub Container Registry only, and that package is private |
| DEF-003 | P2 | The production router is shared with live services | Infrastructure | The controlled change was made on 2026-12-11; the health checks of the neighbouring services were identical before and after (`docs/CHANGE_MANAGEMENT.md`). The entry of the register still reads "no change made yet" and is to be updated by its owner |
| DEF-022 | P2 | A setting exported to the installer reaches the containers once and is then lost | Installer | Open; a fix is being made on a branch |
| DEF-014 | P3 | The full content security policy is report-only | Console | Open |
| DEF-013 | P3 | Residual: a device added by hand, approved before its client has reported, stays claimable for the rest of the window | Console | Resolved with a documented remainder |
| DEF-002 | P2 | The host has less memory than the reference target | Owner, infrastructure | In progress; the installation has 1362 MB (`docs/PERFORMANCE_REPORT.md`) |
| — | not rated | Every native client artefact is unsigned; Android is signed with the throwaway debug key of the build runner; no client was verified on a device | Native clients | Open; no client release exists |
| — | not rated | `hbb_common` states no licence; the `security` workflow is red on every revision | Owner | Acknowledgement pending |
| — | not rated | The token of the engineering machine should be rotated after the project | Owner | Open |
| — | not rated | The alerts of the dependency updater cannot be read with that token (403). Its update proposals were being evaluated; four were merged on the default branch later on 2026-12-11, after `aba61ee` | Release | In evaluation; four updates merged after the revision this record was written for |
| — | not rated | The workflow that tests a real device from an external network needs repository variables and a secret that the token cannot write; the device ports are not verified from outside | Owner, release | Open |
| — | not rated | Security headers in a real browser, the breach lookup against the live service, and the servers against real clients | Console, backend | Not verified |
| — | not rated | The package of the image on GitHub Container Registry is private: the installer cannot pull the published image with the token of the engineering machine | Owner | Open; the private installation was made from an image built locally |

**Residual risk, disclosed.** The installation and the network equipment are
changed over administrative connections, by hand, through the installer and
through the recorded process of `docs/CHANGE_MANAGEMENT.md`. Nothing technical
prevents a change outside that process.

## 6. What was not audited

- **The code.** No line-by-line review of the console, the browser client, the
  installer, the ID server or the relay server was made for this record. The
  controls of section 2 are taken from the documents and from the names of the
  tests.
- **No attack.** No penetration test, no fuzzing, no attempt to cross a tenant
  boundary or to bypass an approval by hand. CSRF, cross-site scripting, SQL
  injection and path traversal are covered only by what the upstream suite
  happens to test; this project added nothing and recorded nothing for them.
- **No threat model.** The structured threat model the requirement register
  asks for (SEC-001) does not exist.
- **Logs and data.** What the logs contain, how long records are kept, and
  whether a log line can hold a password, clipboard content or a file name
  were not reviewed.
- **The native clients.** None was examined: none has a known build result and
  none ran on a device.
- **The host and the network.** The hardening of the deployment host and the
  rules of the network equipment are in the private record; they were not
  audited here, and no scan was made of what the network exposes.
- **The published image.** The installation that was measured runs an image
  built locally from `076c162`, not the image the workflow published. The
  published image was not installed anywhere.
- **State in flight.** The `security` run of `aba61ee` had no result: the
  advisories and the image scan of that revision are unknown.
- **Second factor, recovery, and the lifecycle of an account** beyond the
  tests that exist.
- **Backups** of the installation and a restore from them.
