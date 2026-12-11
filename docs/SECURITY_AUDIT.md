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
- **Read in the night (the fourth pass), for `f1eb810` and for the two merges
  that followed it, `74e0ab1` and `e87467f`:** the fact sheet of the
  coordinator and its three
  result files, the register, the diffs of `74e0ab1` and `e87467f`, and on GitHub the runs of
  the commits from `15ef64a` to `e87467f`, read on 2026-12-11 at 18:53 UTC, at
  19:29 and at 19:56 UTC. The reads of the public surface after each upgrade of the
  installation, the smoke tests of the images and the advisory check of the
  servers' lock are the work of the coordinator: self-checks.
- **Read in the night (the fifth pass), for the end of the runs of `e87467f`,
  its sixth upgrade (CHG-018), the external-network test that followed it
  (CHG-019) and the second copy to Docker Hub:** the final result file of the
  coordinator, and on GitHub the runs of `e87467f` and the two runs started by
  hand, read on 2026-12-11 at 20:27 UTC. The reads of the installation after
  its sixth upgrade and the three cases of the comparison of the proxy's file
  are the work of the coordinator: self-checks.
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
| HSTS only after the operator switches it on (DEF-018) | `SecurityHeadersTest`; the end-to-end test of the installer; the smoke test of the built-in TLS variant since `d2ddda3` | Two layers follow one switch: with built-in TLS the proxy sends `max-age=31536000; includeSubDomains` (`docker/Caddyfile`, `docs/CONFIGURATION_CONTRACT.md`), and the application sends a header of its own, 30 days, on HTTPS responses when the setting is exactly `on` (`docs/SECURITY_HARDENING.md`). Until `d2ddda3` both went out at once (DEF-026). Since then the proxy drops the header of the application (`header_down -Strict-Transport-Security` in `docker/Caddyfile`); measured by the smoke test, red before the fix and green after, and in a throwaway network with the image of Caddy the product uses |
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
| The image is scanned for known vulnerabilities with Trivy on every `security` run | job `image-scan` of `.github/workflows/security.yml` | The result in the runs of `4199e70` and `f6588ae` was not read; the run of `aba61ee` was cancelled by the next push. **Failed at `d214a04`:** six findings of high severity, all in the copy of the native client's lock file that the image then held. Passed at `2b6d108` (run 48812761103), `52b8b91` (48824724127), `15ef64a` (48832743908), `758c7e4` (48843237071), `215b06a` (48846547769), `f1eb810` (48850302278), `74e0ab1` (48857781931) and `e87467f` (48861660342): no HIGH or CRITICAL with a fix |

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
| Advisories of the locked packages of the console and of the browser client | jobs `composer-audit` and `npm-audit` of `security` | Their result in the runs of `4199e70` and `f6588ae` was not read. Both jobs passed at `aba61ee` (before that run was cancelled), `4d9b016`, `d214a04`, `2b6d108`, `52b8b91`, `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`, `74e0ab1` and `e87467f`. No job reads the lock file of the servers until `74e0ab1`; since then the last row of this table does (section 2.10) |
| Every component the product distributes has an admitted licence | job `license-inventory` of `security` | It **fails by design** on every revision: `hbb_common` states no licence and the owner's acknowledgement is pending (`docs/LICENSING.md`, section 6) |
| Advisories of the locked Rust crates of the native client, and since `74e0ab1` of the ID and relay servers | job `cargo-audit` of `security`: `scripts/ci/advisories_check.sh` on `licenses/native-client/locks/Cargo.lock`, with the accepted list `licenses/native-client/advisories-accepted.txt` (section 7); since `74e0ab1` also on `upstream/cortendesk-server/Cargo.lock`, with `licenses/server-advisories-accepted.txt` (section 2.10) | Green means no vulnerability outside the advisories that a list names with a reason. It does not mean the client carries no known vulnerability: 22 were open and accepted on 2026-12-11; nor the servers: six (section 2.10). What cargo audit reports as unsound, unmaintained or yanked fails nothing |

### 2.10 Advisories in the lock file of the ID and relay servers

Read on 2026-12-11, twice. First as a reading of the four alerts of the dependency graph of
GitHub, of the lock file and of the sources: not a test. Then, at 19:25 UTC, with the advisory
check of the repository itself (`cargo audit` 0.23.0, the advisory database of RustSec at
`9af89d8d`), run by hand on the lock file with an empty list. The sources and the check are the
coordinator's, the reading of the lock again the records agent's: self-checks. Nothing here was
verified by a second party.

**Twelve vulnerabilities were open on `upstream/cortendesk-server/Cargo.lock`; the dependency
graph of GitHub shows four of them.** Until the reading by hand this record spoke of four alerts
and said that none could be closed by a lock update: that was not the whole truth. Three crates
had their fix on the line they are on, and the servers compile them. A lock update of the same
day (`89fce74`, merged as `74e0ab1`) closed six advisories. **The six that stay are open, and
they are not fixed.**

| Crate in the lock | Advisory | State on 2026-12-11 |
| --- | --- | --- |
| `serde_json` 1.0.151 | RUSTSEC-2026-0650 (parsing a Value from untrusted input can overflow the stack), RUSTSEC-2026-0649, RUSTSEC-2026-0659 | closed by the lock update: 1.0.157 |
| `zstd` 0.13.3 | RUSTSEC-2026-0391 | closed: 0.13.4 |
| `zstd-safe` 7.3.0 | RUSTSEC-2026-0398, RUSTSEC-2026-0403 | closed: 7.4.0, with `zstd-sys` 2.1.2+zstd.1.5.7 at 2.2.0+zstd.1.6.0 |
| `rsa` 0.9.10 | RUSTSEC-2023-0071 (CVE-2023-49092, the Marvin Attack: key recovery through timing side channels of the private key) | open, accepted: in the lock only; the fix, 0.10.0, is a breaking major version that the driver does not use |
| `crypto-bigint` 0.5.5 | RUSTSEC-2026-0387 | open, accepted: in the lock only; its fix, 0.7.6, is another major version |
| `curve25519-dalek` 4.1.3 | RUSTSEC-2026-0620 | open, accepted: in the lock only; its fix, 5.1.0, is another major version |
| `users` 0.11.0 | RUSTSEC-2025-0040 (CVE-2025-5791: `root` is appended wrongly to the supplementary groups of a user and to the group access list of the current process; privilege escalation if a caller uses it for access control). Rated high | open, accepted: compiled into the servers; no fixed version, the crate is unmaintained (a maintained fork exists: `uzers`) |
| `libsqlite3-sys` 0.30.1 | RUSTSEC-2026-0459 (CVE-2026-119375, the C SQLite it bundles) | open, accepted: compiled, through sqlx 0.8.6; the fix, 0.39.0, needs a major upgrade of the database driver. A follow-up |
| `url` 2.5.8 | RUSTSEC-2026-0592 (the fault is in `Url::origin()`, on nested blob: URLs) | open, accepted: compiled; no file under the two `src/` trees calls `origin()`, and whether a dependency does was not read; the fix brings ICU4X into the servers. A follow-up |

The two other alerts of GitHub, `users` GHSA-jcr6-4frq-9gjj and `atty` 0.2.14
GHSA-g98v-hv3f-hcfr, are an unsound and an unmaintained finding of RustSec: they fail no job and
are on no list. Each advisory that stays has its reason on one line of
`licenses/server-advisories-accepted.txt`.

**In the lock.** Read in the lock file: `rsa` is a dependency of `sqlx-mysql` 0.8.6, `users` of
`hbb_common` 0.1.0, and `atty` of `clap` 2.34.0, `env_logger` 0.9.3 and `flexi_logger` 0.22.5.

**Why the operation each advisory needs is not reached** (a reading of the sources, not a test):

- `rsa`. The crate is in the lock through the MySQL driver of sqlx. The server enables of sqlx only
  `runtime-tokio`, `sqlite`, `macros`, `chrono` and `json` (`Cargo.toml`), and the installation
  uses SQLite; the MySQL driver is in the lock because a lock lists every optional dependency. The
  driver uses the crate to encrypt a password with the public key of the database server
  (`RsaPublicKey::from_public_key_pem`, `encrypt` with OAEP padding;
  `sqlx-mysql/src/connection/auth.rs` at tag v0.8.6). It holds no private key and decrypts nothing,
  which is the operation the attack needs.
- `users`. The crate is a dependency of the pinned `hbb_common` on Linux
  (`libs/hbb_common/Cargo.toml`, target `linux`), re-exported by it (`pub use users;` in
  `libs/hbb_common/src/lib.rs`). No file under `src/` of the server or under `libs/hbb_common/src/`
  calls it.
- `atty`. The advisory is an unaligned read on Windows. The server binaries are built for Linux.

**Measured in the build (2026-12-11).** `cargo tree --locked -p hbbs -e normal,build`, run in the
server stage of the image built from `2b6d108`, for the target the server is built for
(`x86_64-unknown-linux-musl`) and for all targets, finds `rsa` in neither dependency graph: it is
in the lock and is not built into the server. The sqlx crates in the graph are `sqlx`, `sqlx-core`,
`sqlx-macros` and `sqlx-sqlite` only. `users` 0.11.0 and `atty` 0.2.14 are in the graph for the
host target, so they are compiled in: for them the reading above is all that stands. Read again
in the server stage built from the new lock, for the three binaries of the server: `rsa`,
`crypto-bigint` and `curve25519-dalek` are in neither dependency graph; `users`,
`libsqlite3-sys` and `url` are compiled in.

**What is not verified.**

- That no path of the servers reaches `users` at run time: a search found no caller under the two
  `src/` trees; nothing was run.
- That the binaries are built for nothing but Linux: the build says so; it was not checked here.
- Any behaviour under an exploit, a timing measurement, or a test of the three: none was made.
- For `url`, that no dependency calls `Url::origin()`: a search found no caller under the two
  `src/` trees; the dependencies were not read.
- The servers under load on the binaries built from the new lock: the installation runs them
  since its fifth upgrade (CHG-017), where `serde_json-1.0.157` was read in the running
  binaries; no session went through them, and the `zstd` crates were not read in the binaries.

**What follows.** Since `74e0ab1` the job `cargo-audit` of the `security` workflow reads this
lock file against the accepted list of the servers, beside the lock file of the native client
(section 7.5). Measured by the coordinator: the check passes on the new lock (17 warnings that
fail nothing remain, 27 before); the server stage of the image builds from it
(`cargo build --release --locked` made the three binaries); the licence inventory is rewritten
for the four versions and is current (528 runtime crates of the servers; the one unverified is
the crate that states no licence, a decision of the owner). On GitHub the job passed at
`74e0ab1` (run 48857781931), read at 19:29 UTC, and at `e87467f` (48861660342:
its `Rust advisories` job, which reads both lock files, passed; the licence
inventory is the only job that failed; read at 20:27 UTC, after the end of the
run). DEF-036 in the register holds the state, and
`docs/DEPENDENCY_GRAPH.md`, section 4.2, the lock.

## 3. The public surface as measured

Measured by the main session on 2026-12-11 on the private installation, which
runs on the public name of the product. How the requests were made is in the
private record. The checks used two temporary accounts, which were removed
afterwards (section 4). The rows that name an upgrade are reads of the
coordinator after that upgrade, over the public name from a workstation, with
a temporary account where one was needed, removed afterwards. The numbers of
the upgrades are in `docs/CHANGE_MANAGEMENT.md`.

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
| The probe of the `e2e-wan` workflow, run on a computer of GitHub, three times on 2026-12-11 (runs 48819987005, 48826854011 and 48863579644) | the name resolves to one address (read in the first two runs); the six TCP ports (443, 21115 to 21119) answer; `/api/version` 200 over TLS; the certificate is trusted; plain HTTP 308 to HTTPS |
| Sessions from a browser in the network of the installation to a device on an external network, three on 2026-12-11 | opened over WebRTC, direct, in English and in Persian; a command typed in the browser ran on the device each time. Each after a sign-in with a temporary administrator account, removed after the test |
| After the second upgrade (CHG-013): `/health/ready`, then `/api/version` | 200 in 0.15 s; then `1.0.0` |
| The same read: the security headers of the sign-in page | a content security policy, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` and `Referrer-Policy`, present |
| The same read: `/.env`, `/storage/.gitignore`, `/CONSOLE-CHANGES.md`, `/licenses/packages.json` | 404 |
| The same read: `/webclient` without an account | 302 |
| The same read: `/rdclient/app.js` and its `session.worker.js` | 253,884 bytes and 1,124,364 bytes: the bundle built from the current lock file |
| The same read: the stylesheet of the theme, the faces stylesheet and the regular Persian face | served; the theme carries the two container queries of 1160 px; the Persian face is 50,684 bytes |
| The certificate | Let's Encrypt, valid 2026-12-11 to 2027-03-11 |
| `Strict-Transport-Security` over HTTPS | `max-age=31536000; includeSubDomains`; nothing of it over plain HTTP |
| `Strict-Transport-Security` after the second upgrade (CHG-013) | **two headers**: the proxy's (`max-age=31536000; includeSubDomains`) and then the console's (`max-age=2592000`). Found by this read: DEF-026 |
| `Strict-Transport-Security` after the third upgrade (CHG-014) and after the fourth (CHG-015) | **two headers still.** The proxy was not made again in either (DEF-027) |
| `Strict-Transport-Security` after the rollback (CHG-016, the proxy started again at 18:56 UTC) and after the update that followed | **one header**: `max-age=31536000; includeSubDomains`, read on the sign-in page through the proxy over HTTPS, after each of the two operations |
| `Strict-Transport-Security` after the fifth upgrade (CHG-017) | **one header**: `max-age=31536000; includeSubDomains` |
| `Strict-Transport-Security` after the sixth upgrade (CHG-018) | **one header**: `max-age=31536000; includeSubDomains` |
| After the fourth upgrade, the rollback and the update again, over the public name | `/health/ready`, `/login`, `/downloads` and `/s` 200; `/webclient` 302 to a guest; plain HTTP 308 to HTTPS; the disk 24 percent used; one administrator account and no device on the installation |
| After the fifth upgrade, over the public name and on the host | `/health/ready`, `/login`, `/downloads` and `/s` 200; `/webclient` 302 to a guest; plain HTTP 308 to HTTPS; the database, the ID server and the relay server ready; the five ports of the protocol answer on the host (21115 to 21119 over TCP) |
| After the sixth upgrade, over the public name and on the host | `/health/ready`, `/login`, `/downloads` and `/s` 200; `/webclient` 302 to a guest; the database, the ID server and the relay server ready; the server binaries name `serde_json-1.0.157` in hbbs and hbbr; the 12 files and the mark served; 14 backups on the server, each with its checksum file; one administrator account and no device |
| After the external-network test of 19:56 UTC (CHG-019) | the device that registered from outside was removed; the audit rows stay; one administrator account and no device were on the installation before the test |
| Sign-in pages and console pages over HTTPS, in both languages | shown in the browser |
| After the second upgrade (CHG-013), in a browser: the page of the browser client in Persian at 1440 and at 390 px, the share page in Persian, the roles page in Persian and in English, the devices page in Persian | shown. On the browser client page `lang="fa"`, `dir="rtl"`, and the root of the client computes to the Persian face first; no console error on these pages (`docs/DESIGN_REVIEW.md`). One observation came out of it: DEF-037 |
| `mytel-remote doctor` | "All checks passed (0 warnings)" (read again after each operation of 2026-12-11: CHG-011, CHG-013 to CHG-018) |

How far this goes:

- Dotfiles answer 404 by a rule of the web server in the container
  (`docker/nginx.conf.template`). Which layer gives the other answers was not
  examined.
- The console records the real client address behind the proxy: a failed
  sign-in was logged with it.
- The certificate is one day old. Its renewal has not been seen.
- **Not probed:** udp 21116 on its own (the six TCP ports were probed from a
  network outside, see the row above); any route beyond those listed; any
  attempt to misuse an account; the management services of the host and of the
  network equipment.
- **No session from a browser on an external network.** In every session of
  2026-12-11 the browser was in the network of the installation and only the
  device was outside.
- **The installation sees a device under the router's own address**
  (hairpin): its records do not show where a device connects from. The cause
  was not examined.
- One thing of the workstation that made the read after the second upgrade,
  not of the service: its curl could not reach the service that answers whether
  a certificate was revoked, and refused the connection on its own
  (`CRYPT_E_REVOCATION_OFFLINE`). The same read went through with a client
  that tolerates a revocation service that cannot be reached; the chain and the
  name were verified as always.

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
DEF-022 is resolved on the default branch since `16850f6`: before each start of
the stack the installer names an exported setting it will not keep and says
where the setting belongs. The installation keeps the setting in its settings
file and has the installer's change since its first upgrade (CHG-011).

**Two defects of the header, found on the installation on 2026-12-11.** With
the fix of DEF-022 on the installation, the read of its public surface after
the second upgrade (CHG-013) found two `Strict-Transport-Security` headers:
the proxy's (`max-age=31536000; includeSubDomains`) and then the console's
(`max-age=2592000`). A browser keeps the last one it reads, so the promise it
kept was thirty days without the subdomains, not the year of the proxy
(DEF-026). Both layers follow one switch on purpose, and each had been measured
alone. The fix is on the default branch since `215b06a`: the proxy drops the
header of the console (`header_down -Strict-Transport-Security` in
`docker/Caddyfile`), with a check in the smoke test that was red before the fix
and is green after; a throwaway network with the image of Caddy the product
uses gave the same answer.

The third upgrade of the installation (CHG-014) brought that fix, and showed a
second defect: the update installed the new Caddyfile and **the proxy was not
made again**. Its start time did not change, and the file it had mounted was
the previous one: the proxy went on running the Caddyfile without the fix of
DEF-026 (DEF-027). The number of headers that went out after that upgrade was
not counted. An update
starts the stack with `compose up -d`, which makes a container again when its
definition changed, not when a file mounted into it did; and the installer
puts a new file in place by a rename, which leaves the old one mounted. The
first form of the fix compared the installed file with the one of the image and
asked Compose whether the proxy was running; on that installation Compose
answered nothing, so nothing was made again. The second form is on the default
branch since `f1eb810`: the update reads the Caddyfile the running proxy has
and compares it with the installed one, and makes the proxy again when they
differ. No unit test calls the update; on GitHub `ops-e2e` passed at `215b06a`
and at `f1eb810` (runs 48846547846 and 48850302593, the four jobs each), with
the first and the second form in it; that test does not reach the case, its
images having the same deployment files.

**The fourth upgrade (CHG-015, 18:52 UTC) brought the second form and did not
make the proxy again either: two headers still went out.** The reason is not
the fix. An update runs with the tool that was installed before it; this one
ran with the tool of `215b06a`, which holds the first form, and installed the
tool of `f1eb810` for the next time. A fix of the update command acts from the
operation after the one that installs it, never in that one. **So the way out
was the documented rollback (CHG-016, 18:55 UTC), run with the new tool:** it
made a backup, put `215b06a` back and made the proxy again; the proxy started
at 18:56:26 UTC on the installed Caddyfile, and one header went out. The
update that followed (18:57 UTC) returned to `f1eb810`, and the proxy kept the
installed file. Since then the installation sends one
`Strict-Transport-Security` header, the proxy's: DEF-026 is resolved on it,
and DEF-027 with the limit above, which `docs/UPGRADE_ROLLBACK.md`, section 1,
now states. The rollback of the product was exercised on a real installation
with the new tool and did what it says. Each of the three operations made a
backup first (12 backups on the server, 10 before; the figure of the night,
24 and 20, had matched the files of the folder, a checksum file beside each
archive: DEF-038).

**The fifth upgrade (CHG-017) showed a fault in the second form.** It was the
first update run with the tool of `f1eb810`, and it made the proxy again
although the Caddyfile had not changed, and said the proxy ran another file.
The call that reads the file of the proxy in its container was written as
`exec`, and the wrapper of the tool answers `container exec` only: the read
failed, the comparison saw an empty file, and the proxy was made again. The
service was not harmed (the proxy started again within a second); it was
wrong in what it said, and it would have happened on every update. Corrected
in `d08d58e`, merged as `e87467f`: the call in the form the wrapper answers,
and a file that cannot be read is no longer taken for another one. Measured
on the installation before an image carried it, with the wrapper of the
installed tool: the same file, no; a file with one more line, yes; no file,
no. No test of the repository saw the fault.

**The sixth upgrade (CHG-018, 19:54 UTC) brought the image of `e87467f`.** It
ran with the tool of `74e0ab1`, so it made the proxy again once more. The
installation runs the image of `e87467f` since then, and the tool installed
there holds the corrected call. The comparison was measured on the
installation, with the wrapper of the installed tool, in the same three cases:
the same file, no; a file with one more line, yes; no file, no. From the next
update on, the proxy is made again only when its file differs. No update that
changes the Caddyfile has run with the corrected tool yet.

A way back from HSTS is not immediate for browsers that have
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
| DEF-001 | P1 (release blocker) | No credential for the commercial registry (Docker Hub) | Owner | Resolved 2026-12-11: the owner gave the credential, and the manual job of the `image` workflow copied the image of `52b8b91` to Docker Hub (run 48825489280), where it reads without a credential, under the tag `main` only. The package on GitHub Container Registry stays private: the token in use has no permission for packages. A second run of the job (48863689701, at 19:58 UTC) put the image the `image` workflow built from `e87467f` under the same tag, with the digest `sha256:f00cfaeb7a519ab6578c8e9318d3d512571043c2d1380b273f306f450f809e8e`; its architectures were not read again from the workstation, because the authentication service of the registry did not answer that network at that hour |
| DEF-003 | P2 | The production router is shared with live services | Infrastructure | The controlled change was made on 2026-12-11; the health checks of the neighbouring services were identical before and after (CHG-004, `docs/CHANGE_MANAGEMENT.md`). Resolved in the register on 2026-12-11. Still open: udp 21116, which no probe checks on its own |
| DEF-022 | P2 | A setting exported to the installer reaches the containers once and is then lost | Installer | Resolved on the default branch (`16850f6`), measured on the GitHub runner at `2b6d108` (`ops-e2e`, run 48812761097). The installation has the fix since its first upgrade (CHG-011) |
| DEF-014 | P3 | The full content security policy is report-only | Console | Open |
| DEF-013 | P3 | Residual: a device added by hand, approved before its client has reported, stays claimable for the rest of the window | Console | Resolved with a documented remainder |
| DEF-002 | P2 | The host has less memory than the reference target | Owner, infrastructure | In progress; the installation has 1362 MB (`docs/PERFORMANCE_REPORT.md`) |
| — | not rated | Every native client artefact is unsigned; Android is signed with the throwaway debug key of the build runner; no client was verified on a device | Native clients | Open; no client release exists |
| DEF-025 | P1 (proposed by the native client workstream, for the owner to confirm) | 35 advisories of RustSec and one of GitHub name crate versions of the native client's lock file; a lock update closes 13 of them and 14 unsound ones, and 22 stay open: 14 because the builds pin Rust 1.75, six whose fix is on another version line, two with no fix. Two crates rated high stay open, `libgit2-sys` (build time only) and `users` (CVE-2025-5791, linked into the Linux client) | Native clients | Merged in `758c7e4`: patch 12 of the client series closes 13 advisories and 14 unsound findings, and the 22 that stay are accepted with their reason (section 7). The job `cargo-audit` of `security` is on the default branch since the same merge and passed on GitHub at `758c7e4`, `215b06a` and `f1eb810`. Three builds were started by hand on `758c7e4`, on the lock file of patch 12 (Universal edition): Linux and Android passed, and the run of Windows shows success (section 7.6) |
| DEF-026 | P2 | Two promises of Strict-Transport-Security went out when the built-in TLS and the switch are on | Built-in TLS | Found on the installation after its second upgrade (CHG-013). Fix on the default branch since `215b06a`, with a check in the smoke test (red before the fix, green after) and a measurement in a throwaway network. The installation sent two headers until the rollback of CHG-016 and one since (section 4) |
| DEF-027 | P2 | An update that changes the Caddyfile leaves the running proxy on the old one | Command line tool | The first form (`215b06a`) did not work on the installation: its third upgrade (CHG-014) installed the new Caddyfile and the proxy was not made again. The second form is on the default branch since `f1eb810`. No unit test calls the update; `ops-e2e` passed at `215b06a` and at `f1eb810` on GitHub. On the installation the fourth upgrade (CHG-015) did not make the proxy again either, because an update runs with the tool installed before it; the rollback that followed (CHG-016), with the new tool, did. The fifth upgrade (CHG-017) then showed the second form making the proxy again at every update, its comparison being written in a form the tool's wrapper refuses; corrected in `e87467f`. Resolved on the default branch, with the limit of the update (section 4), and on the installation since its sixth upgrade (CHG-018), where the corrected comparison was measured in three cases |
| DEF-036 | P2 (proposed) | Twelve vulnerabilities were open on the lock file of the ID and relay servers; the dependency graph of GitHub shows four. A lock update (`74e0ab1`) closed six advisories; six stay open and are accepted with their reason, two of them as follow-ups (section 2.10) | Backend | Open — six accepted with their reason, and since `74e0ab1` watched by the job `cargo-audit`. Why the operation each advisory needs is not reached was read in the sources; nothing was tested. The installation runs the image of `e87467f` since CHG-018, built from the same lock file of the servers as the image of `74e0ab1` (CHG-017): its server binaries name `serde_json-1.0.157`; no session went through them |
| — | not rated | `hbb_common` states no licence; the `security` workflow is red on every revision | Owner | Acknowledgement pending |
| — | not rated | The token of the engineering machine should be rotated after the project | Owner | Open |
| — | not rated | The alerts of the dependency updater could not be read with that token (403). Its update proposals were being evaluated; four were merged on the default branch later on 2026-12-11, after `aba61ee` | Release | Nine updates merged on 2026-12-11; none of the pull requests is open. Open: six advisories on the lock file of the servers, accepted with their reason (section 2.10, DEF-036). The advisories of the native client's lock are recorded in section 7: 13 closed by patch 12, 22 accepted with their reason (DEF-025) |
| — | not rated | The variables and the secret of the external-network test are set; the test passed three times on 2026-12-11 and the six TCP ports were probed open from a network outside. Open: udp 21116 is not probed on its own, and no session was opened from a browser on an external network (the devices of the tests were outside, the browsers inside) | Release | Partly closed |
| — | not rated | Security headers in a real browser, the breach lookup against the live service, and the servers against clients of the product's own build | Console, backend | Not verified. The unmodified official client registered at the servers and opened sessions on 2026-12-11, from the network of the installation and from a network outside |
| — | not rated | The package of the image on GitHub Container Registry is private: the token in use has no permission for packages | Owner | Open. The copy on Docker Hub reads without a credential and is, since 19:58 UTC, the image the workflow built from `e87467f`; the installation of the owner was made, and upgraded, from images built on a workstation, and no image from a registry has been installed on it |
| — | not rated | E-mail is not configured on the installation of the owner: no invitation and no verification code is sent | Owner | Open |
| — | not rated | The session tool of the external-network test records a disconnect after a click whose failure it swallows; no test checks that a session ends | Release | Open (TST-007 is not run) |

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
- **The native clients.** No client code was examined. The clients were built
  on the default branch at `aba61ee` (`docs/CLIENTS.md`), on the lock file
  before the update of section 7, and three of them again on `758c7e4`, on the
  lock file of patch 12 (section 7.6); none ran on a device. Their Rust lock file
  was read for known vulnerabilities on 2026-12-11 (section 7). The Dart
  packages, the libraries built from `vcpkg.json` and the prebuilt libraries
  the client links were not.
- **The host and the network.** The hardening of the deployment host and the
  rules of the network equipment are in the private record; they were not
  audited here, and no scan was made of what the network exposes.
- **The published image.** The installation that was measured ran images built
  on a workstation, from `076c162`, `ac2e144`, `4b4f963`, `215b06a`,
  `f1eb810`, `74e0ab1` and `e87467f`: none is an image the workflow published.
  Neither published image,
  on GitHub Container Registry or on Docker Hub, was installed on the
  installation. Not read: the architectures of the copy on Docker Hub made at
  19:58 UTC (the authentication service of the registry did not answer the
  network of the workstation at that hour).
- **State in flight.** The `security` run of `aba61ee` was cancelled by the next
  push: its gitleaks, `composer audit` and `npm audit` jobs had passed and its
  image scan was stopped, so the image scan of that revision is unknown. In the
  night, at `f1eb810`, both runs ended: `security` (48850302278) failed on the
  licence inventory alone, and `ops-e2e` (48850302593) passed with its four
  jobs. At `74e0ab1` (pushed at 19:24 UTC), read at 19:29, at 19:40 and again
  at 19:56 UTC: `ci` (48857781996) and `image` (48857781861) ended in success,
  and `security` (48857781931) in a failure on the licence inventory alone.
  At `e87467f` (pushed at 19:45 UTC), read at 20:27 UTC after the end of its
  runs: `ci` (48861660310), `image` (48861660348) and `ops-e2e` (48861660390,
  its four jobs) ended in success, and `security` (48861660342) in a failure
  on the licence inventory alone. Started by hand on the same revision, the
  external-network test (48863579644) and the copy to Docker Hub
  (48863689701) passed.
- **Second factor, recovery, and the lifecycle of an account** beyond the
  tests that exist.
- **Backups** of the installation and a restore from them.

## 7. Dependencies of the native clients (record of 2026-12-11)

Which crate versions the Rust lock file of the native client names, what
known vulnerabilities were open in it, what a lock update closed, and what
stays open and why. Written by the native client workstream on 2026-12-11 on
the branch `wp/client-advisories`, from the default branch at `d214a04`; its
lock evidence is unchanged at `49e844e`. A matching of versions: whether the
client's own code reaches a vulnerable function was not analysed. An
independent reviewer read the record on the same day and rejected the reason
it gave for `url` and `idna`. That reason was wrong; sections 7.2 and 7.4 say
what was measured since.

### 7.1 What was read, and with what

- **The lock file.** `licenses/native-client/locks/Cargo.lock`, the copy of
  the `Cargo.lock` of RustDesk 1.5.5 with patches 0001 to 0011: 1025
  packages, SHA-256 `39db8b20…747461`. It is the union of every platform.
- **RustSec.** `cargo audit` 0.23.0, built from its source on crates.io with
  `--locked` in `rust:1.88-bookworm` pinned by digest, against the advisory
  database of RustSec at commit `9af89d8d` (fetched on 2026-12-11, 1641
  advisories).
- **GitHub.** The global advisory database, asked for each of the 1014
  published crate versions of the lock (`ecosystem=rust&affects=<crate>@<version>`):
  25 advisories for 14 crate versions. The alerts of the dependency updater
  were not read (the token of the engineering machine gets 403 there).
- **The build path.** `cargo tree --locked` with cargo 1.75.0 on the tree
  `apply.sh` prepares, for the 13 `cargo` invocations of the five platform
  builds, with normal and build dependencies. Development dependencies were
  read apart: a release build compiles none of them. "Linked" below means the
  crate is in the normal dependency tree; "build time" means it is compiled
  for a build script or a procedural macro only; "no build" means none of the
  13 reaches it, with every feature of the workspace on.

| Builds | Target | Crate built | Features | Rust |
| --- | --- | --- | --- | --- |
| Linux x86_64 | `x86_64-unknown-linux-gnu` | `rustdesk` | `hwcodec, flutter, unix-file-copy-paste, drm, drm-wake` | 1.75 |
| Windows x64 and ARM64 | `x86_64-`, `aarch64-pc-windows-msvc` | `rustdesk` | `flutter, hwcodec` (`vram` on x64) | 1.75 |
| Windows x64 and ARM64 | the same | `dylib_virtual_display`, `rustdesk-portable-packer` | none | 1.75 |
| macOS x86_64 and ARM64 | `x86_64-`, `aarch64-apple-darwin` | `rustdesk` | `flutter, hwcodec, unix-file-copy-paste` | 1.81 |
| Android arm64, armv7, x86_64 | `-linux-android`, `-androideabi` | `rustdesk` | `flutter, hwcodec` | 1.75 |
| iOS | `aarch64-apple-ios` | `rustdesk` | `flutter, hwcodec` | 1.75 |

### 7.2 What was found

Before the update, against the lock file with 1025 packages:

- **39 vulnerabilities: 35 advisories of RustSec on 20 crate versions**, and
  one more advisory of GitHub alone (`rpassword`).
- **21 unsound findings: 20 advisories on 12 crate versions.** `cargo audit`
  reports these as warnings; GitHub shows them as alerts.
- **26 unmaintained crates.** No fix exists for these by definition.
- **5 versions yanked on crates.io.**

The dependency updater, which reads GitHub alone, saw the other face of it:
its update jobs of 2026-12-11 named nine crates (`openssl`, `idna`,
`rpassword`, `git2`, `libgit2-sys`, `glib`, `crossbeam-channel`, `time`,
`rand`) and all failed before opening a pull request. GitHub's database
answered for 16 of the 35 advisories of RustSec. Of the other 19, ten name a
GHSA id that its API does not know (404 on that day) and nine name none:
among them every `quinn-proto`, `quick-xml`, `serde_json` and `zstd` finding.

Severity is the one of GitHub; where GitHub has no record, the base score of
the CVSS vector the advisory carries, or nothing. "Patched" is the first
version that clears the advisory.

| Crate, version | Advisory (RustSec, CVE, GHSA) | Severity | Vulnerable range, patched | Build path | After patch 12 |
| --- | --- | --- | --- | --- | --- |
| `crossbeam-channel` 0.5.13 | RUSTSEC-2025-0024, CVE-2025-4574, GHSA-pg9f-39pc-qf8g | medium | `>= 0.5.12, < 0.5.15`, 0.5.15 | linked, all platforms | closed: 0.5.15 |
| `crypto-bigint` 0.5.5 | RUSTSEC-2026-0387 | not rated | patched in 0.7.6 | linked, all platforms | open (2) |
| `curve25519-dalek` 4.1.3 | RUSTSEC-2026-0620 | not rated | patched in 5.1.0 | linked, all platforms | open (2) |
| `idna` 0.5.0 | RUSTSEC-2024-0421, CVE-2024-12224, GHSA-h97m-ww89-6jmq | medium | `< 1.0.0`, 1.0.0 | linked, all platforms | open (1) |
| `libgit2-sys` 0.14.2+1.5.1 | RUSTSEC-2024-0013, GHSA-22q8-ghmq-63vf | high | `< 0.16.2`, 0.16.2 | build time: Linux, macOS | open (2) |
| `libz-sys` 1.1.18 | RUSTSEC-2026-0418, GHSA-8p3x-q3q3-q3v5 | not rated | patched in 1.1.31 | build time: Linux, macOS | closed: 1.1.33 |
| `openssl` 0.10.68 | RUSTSEC-2025-0004, CVE-2025-24898, GHSA-rpmj-rpgj-qmpm | medium | `>= 0.10.0, < 0.10.70`, 0.10.70 | linked: Linux, Android; build time: Windows, macOS, iOS | closed |
| `openssl` 0.10.68 | RUSTSEC-2025-0022, GHSA-4fcv-w3qc-ppgg | medium | `>= 0.10.39, < 0.10.72`, 0.10.72 | the same | closed |
| `openssl` 0.10.68 | RUSTSEC-2026-0463, CVE-2026-41678, GHSA-8c75-8mhr-p7r9 | high | `>= 0.10.24, < 0.10.78`, 0.10.78 | the same | closed |
| `openssl` 0.10.68 | RUSTSEC-2026-0473, CVE-2026-41676, GHSA-pqf5-4pqq-29f5 | high | `>= 0.9.27, < 0.10.78`, 0.10.78 | the same | closed |
| `openssl` 0.10.68 | RUSTSEC-2026-0475, CVE-2026-41681, GHSA-ghm9-cr32-g9qj | high | `>= 0.10.39, < 0.10.78`, 0.10.78 | the same | closed |
| `openssl` 0.10.68 | RUSTSEC-2026-0478, CVE-2026-41898, GHSA-hppc-g8h3-xhp3 | high | `>= 0.9.24, < 0.10.78`, 0.10.78 | the same | closed |
| `openssl` 0.10.68 | RUSTSEC-2026-0479, CVE-2026-41677, GHSA-xmgf-hq76-4vx2 | low | `>= 0.9.0, < 0.10.78`, 0.10.78 | the same | closed |
| `openssl` 0.10.68 | RUSTSEC-2026-0474, CVE-2026-42327, GHSA-xp3w-r5p5-63rr | high | `>= 0.9.7, < 0.10.79`, 0.10.79 | the same | open (1) |
| `openssl` 0.10.68 | RUSTSEC-2026-0476, CVE-2026-44662, GHSA-xv59-967r-8726 | medium | `>= 0.10.0, < 0.10.79`, 0.10.79 | the same | open (1) |
| `openssl` 0.10.68 | RUSTSEC-2026-0477, CVE-2026-45784, GHSA-phqj-4mhp-q6mq | medium | `>= 0.10.50, < 0.10.80`, 0.10.80 | the same | open (1) |
| `quick-xml` 0.30.0 | RUSTSEC-2026-0194, RUSTSEC-2026-0195 | not rated (CVSS 7.5) | patched in 0.41.0 | linked: Windows | open (2) |
| `quick-xml` 0.31.0 | RUSTSEC-2026-0194, RUSTSEC-2026-0195 | not rated (CVSS 7.5) | patched in 0.41.0 | no build | open (2) |
| `quick-xml` 0.37.5 | RUSTSEC-2026-0194, RUSTSEC-2026-0195 | not rated (CVSS 7.5) | patched in 0.41.0 | build time: the `wayland-scanner` macro, Linux | open (2) |
| `quinn-proto` 0.11.15 | RUSTSEC-2026-0338, 0339, 0340, 0341, 0342, 0523, 0524 | not rated (CVSS 7.5 on 0340 and 0341) | patched in 0.11.17 to 0.11.19 | no build | open (1) |
| `quinn-udp` 0.5.14 | RUSTSEC-2026-0538 | not rated | patched in 0.5.16 | no build | open (1) |
| `ringbuf` 0.3.3 | RUSTSEC-2026-0293 | not rated | patched in 0.5.2 | linked: Windows, macOS, Android, iOS | open (2) |
| `serde_json` 1.0.118 | RUSTSEC-2026-0650, RUSTSEC-2026-0659 | not rated | patched in 1.0.157 | linked, all platforms | closed: 1.0.157 |
| `time` 0.1.45 | RUSTSEC-2020-0071, CVE-2020-26235, GHSA-wcg3-cvx6-7396 | medium | `>= 0.1.0, < 0.2.0`, no release of the 0.1 line | linked: macOS | open (3) |
| `time` 0.3.36 | RUSTSEC-2026-0009, CVE-2026-25727, GHSA-r6v5-fh4h-64xc | medium | `>= 0.3.6, < 0.3.47`, 0.3.47 | linked, all platforms | open (1) |
| `url` 2.5.2 | RUSTSEC-2026-0592, GHSA-hrj5-67jp-wqp9 | not rated | patched in 2.5.9 | linked, all platforms | open (1) |
| `users` 0.11.0 | RUSTSEC-2025-0040, CVE-2025-5791, GHSA-m65q-v92h-cm7q | high | `>= 0.8.0, <= 0.11.0`, no fix | linked: Linux; build time: Windows, macOS, Android, iOS | open (3) |
| `zstd-safe` 7.1.0 | RUSTSEC-2026-0403 | not rated | patched in 7.4.0 | linked, all platforms | closed: 7.4.0 |
| `zstd-sys` 2.0.11+zstd.1.5.6 | RUSTSEC-2026-0410 | not rated | patched in 2.1.2 | linked, all platforms | closed: 2.2.0+zstd.1.6.0 |
| `rpassword` 2.1.0 | GHSA-2p6r-x3vv-xqm2 (no RustSec record) | low | `<= 7.4.0`, 7.5.0 | development only (`cargo test` of `scrap`) | open (2) |

The groups of what stays open:

1. **The patched version, or a crate it needs, states a minimum compiler
   above the builds.** Fourteen advisories. Rust 1.80 for `openssl` 0.10.79
   and later and `openssl-sys` 0.9.115 and later; 1.85 for `quinn-proto`
   0.11.17 and `quinn-udp` 0.5.16; 1.88 for `time` 0.3.47. `url` 2.5.9 states
   1.63 but needs `idna` 1.x, and `idna` needs `idna_adapter`: with the
   `idna_adapter` 1.2.2 that cargo resolves, the lock does not load with cargo
   1.75 (edition 2024, measured); held on 1.2.0 it loads, but the lock then
   names `utf8_iter` 1.1.0, `utf16_iter` 1.1.0, `utf_types` 1.0.0 (Rust 1.83)
   and `litemap` 0.7.5 (Rust 1.81), which rustc 1.75 refuses to build
   (measured). Section 7.4 says what a move of `url` would take.
2. **The patched version is on another version line**, so the fix is a
   change of the sources, not of the lock: `libgit2-sys` (0.14 against
   0.16.2), `crypto-bigint` (0.5 against 0.7.6), `curve25519-dalek` (4.1
   against 5.1.0), `quick-xml` (0.30, 0.31, 0.37 against 0.41.0), `ringbuf`
   (0.3 against 0.5.2), `rpassword` (2.1 against 7.5.0).
3. **No patched version exists**: `users` 0.11.0 and `time` 0.1.45.

What stays open, by severity. "Linked" means a client build links the crate;
"build time" means only a build script or a procedural macro compiles it.

| Severity | Crate, advisory | Build path |
| --- | --- | --- |
| high | `libgit2-sys` 0.14.2+1.5.1, RUSTSEC-2024-0013 (CVSS 8.6) | build time only: Linux, macOS, in the build script of `keepawake` |
| high | `users` 0.11.0, RUSTSEC-2025-0040, CVE-2025-5791 | linked: Linux; build time: Windows, macOS, Android, iOS |
| high | `openssl` 0.10.78, RUSTSEC-2026-0474, CVE-2026-42327 | linked: Linux, Android; build time: Windows, macOS, iOS |
| medium | `openssl` 0.10.78, RUSTSEC-2026-0476 (CVE-2026-44662) and RUSTSEC-2026-0477 (CVE-2026-45784) | the same |
| medium | `idna` 0.5.0, RUSTSEC-2024-0421, CVE-2024-12224 | linked, all platforms |
| medium | `time` 0.3.36, RUSTSEC-2026-0009, CVE-2026-25727 | linked, all platforms |
| medium | `time` 0.1.45, RUSTSEC-2020-0071, CVE-2020-26235 | linked: macOS |
| not rated (CVSS 7.5) | `quick-xml` 0.30.0, RUSTSEC-2026-0194 and 0195 | linked: Windows |
| not rated (CVSS 7.5) | `quick-xml` 0.37.5, the same two | build time: Linux, in the `wayland-scanner` macro |
| not rated (CVSS 7.5) | `quick-xml` 0.31.0, the same two | no build |
| not rated (CVSS 7.5 on two of the seven) | `quinn-proto` 0.11.15, RUSTSEC-2026-0338, 0339, 0340, 0341, 0342, 0523, 0524 | no build |
| not rated | `quinn-udp` 0.5.14, RUSTSEC-2026-0538 | no build |
| not rated | `crypto-bigint` 0.5.5, RUSTSEC-2026-0387 | linked, all platforms |
| not rated | `curve25519-dalek` 4.1.3, RUSTSEC-2026-0620 | linked, all platforms |
| not rated | `url` 2.5.2, RUSTSEC-2026-0592 | linked, all platforms |
| not rated | `ringbuf` 0.3.3, RUSTSEC-2026-0293 | linked: Windows, macOS, Android, iOS |

Unsound advisories, before the update (20): `anyhow` 1.0.98 (RUSTSEC-2026-0190),
`atty` 0.2.14 (2021-0145), `event-listener` 5.3.1 (2026-0221), `git2` 0.16.1
(2026-0008, 2026-0183, 2026-0184), `glib` 0.18.5 (2024-0429), `memmap2` 0.9.8
(2026-0186), `rand` 0.8.5 and 0.9.2 (2026-0097), `rustix` 1.1.2 (2026-0486),
`tokio` 1.44.2 (2026-0386), `users` 0.11.0 (2023-0059), `zstd-safe` 7.1.0
(eight, 2026-0395 to 2026-0406).

Unmaintained (26): `adler`, `ansi_term`, `atty`, `bincode`, `chrono`,
`derivative`, `dlopen_derive`, `humantime`, `instant`, `paste`, `pin-utils`,
`proc-macro-error`, `rand_os`, `serial`, `sodiumoxide`, `ttf-parser`,
`unic-bidi`, `unic-char-property`, `unic-char-range`, `unic-common`,
`unic-ucd-bidi`, `unic-ucd-version`, `users`, `zbus_names`, `zvariant`,
`zvariant_derive`.

### 7.3 What the lock update closed

Patch `clients/mytel-remote/patches/rustdesk/0012-security-lock-updates.patch`
changes `Cargo.lock` only; no manifest changes and every build stays
`--locked`. It was made with cargo 1.75.0 on the tree `apply.sh` prepares,
one `cargo update -p <crate> --precise <version>` at a time, from the lock as
patch 0011 leaves it. Every package it moves:

| Package | From, to | Why |
| --- | --- | --- |
| `crossbeam-channel` | 0.5.13 to 0.5.15 | RUSTSEC-2025-0024 |
| `serde_json` | 1.0.118 to 1.0.157 | RUSTSEC-2026-0650, RUSTSEC-2026-0659 |
| `openssl` | 0.10.68 to 0.10.78 | seven of its ten advisories; 0.10.79 needs Rust 1.80 |
| `libz-sys` | 1.1.18 to 1.1.33 | RUSTSEC-2026-0418; not 1.1.31, the smallest patched release, because 1.1.25 to 1.1.32 have RUSTSEC-2026-0544 |
| `zstd-safe` | 7.1.0 to 7.4.0 | RUSTSEC-2026-0403 and eight unsound ones |
| `anyhow`, `memmap2`, `event-listener`, `rand` 0.8.5 and 0.9.2, `rustix`, `tokio` | 1.0.103, 0.9.11, 5.4.2, 0.8.6 and 0.9.3, 1.1.6, 1.51.6 | unsound: RUSTSEC-2026-0190, 0186, 0221, 0097, 0486, 0386 |
| `openssl-sys` | 0.9.104 to 0.9.114 | `openssl` 0.10.78 needs it; 0.9.115 and later need Rust 1.80 |
| `zstd-sys` | 2.0.11+zstd.1.5.6 to 2.2.0+zstd.1.6.0 | `zstd-safe` 7.4.0 needs it |
| `bitflags`, `libc`, `linux-raw-sys` | 2.13.2, 0.2.191, 0.12.1 | `rustix` 1.1.6 needs them |
| `tokio-macros`, `mio`, `socket2` 0.6.5 (new), `syn` 3.0.10 (new) | 2.7.2, 1.2.5 | `tokio` 1.51.6 and `tokio-macros` 2.7.2 need them |
| `zmij` 1.0.23 (new) | — | `serde_json` 1.0.157 needs it |

Result, against the same advisory database: **39 vulnerabilities to 26**
(35 advisories to 22), unsound findings 21 to 6, yanked versions 5 to 4,
unmaintained 26. The evidence lock `licenses/native-client/locks/Cargo.lock`
holds 1028 packages, SHA-256 `80ae2be3…f8677a3ba`; the lock the patch makes
differs from it in one line, the version of the portable packer, as before
the patch. The licence evidence was taken again for it (`docs/LICENSING.md`,
section 8): no new licence finding.

### 7.4 Why it stops there

The limit is the compiler the workflows pin. Linux, Windows, Android and iOS
pin Rust 1.75 and macOS 1.81, and today no crate on any of the 13 build paths
states a higher minimum (measured on both lock files). A patched version
that does would stop the build ("requires rustc 1.80 or newer"), so it was
left out. **Fourteen of the 22 advisories that stay open are open because of
that pin.** Raising the toolchain is the upstream decision that closes most
of them: by the minimums the fixes state, Rust 1.88 or later would close the
fourteen. That was not tried, and nothing was built with another compiler.

`url` is the one crate of the fourteen that could move on Rust 1.75. Measured
on 2026-12-11 on a scratch copy of the tree, with cargo and rustc 1.75.0:
`cargo update -p url@2.5.2 --precise 2.5.9`, then `idna_adapter` held on
1.2.0, `utf8_iter` on 1.0.4, `utf16_iter` on 1.0.5 and `litemap` on 0.7.4. In
that lock no package the move adds states a minimum above 1.75, and `url`
2.5.9, `idna` 1.1.0, `idna_adapter`, `icu_normalizer`, `icu_properties`,
`totp-rs` and `percent-encoding` pass `cargo check --locked` on Linux x86_64.
The price: ICU4X 1.5 comes into every client build. The lock goes from 1028
to 1051 packages (25 crates added, ten of them ICU4X; two removed; five
moved), and three of the pins hold crates on releases older than cargo
resolves. It was not put into patch 12: the clients that are built again on
this lock file would carry it, and no build has shown it (decision of the
coordinator of 2026-12-11). It is a follow-up patch, for the owner to decide,
with builds of every platform that remains.

The other eight need a change of sources: replacing `users` and `time` 0.1,
moving `shadow-rs`, the WebRTC stack and `tauri-winrt-notification` to the
lines that carry the fixes, or dropping `ringbuf`. Each is a change for an
upstream sync (`docs/UPSTREAM_SYNC.md`), with builds to prove it.

### 7.5 The check that keeps it true

The job `cargo-audit` of the `security` workflow runs
`scripts/ci/advisories_check.sh` on every push, pull request and week. It
reads the lock file evidence with `cargo audit`, built from source in an
image pinned by digest, against the advisory database of the day. A
vulnerability that is not on the accepted list fails the job, and cargo
audit says which. A line of the list whose advisory the lock no longer
carries as a vulnerability fails it too, so the list says no more than is
true.

`licenses/native-client/advisories-accepted.txt` holds the 22 advisories of
group 1, 2 and 3 above, one line each with its reason. **A green job means no
vulnerability outside these 22.** It does not mean the client carries none.

Measured on 2026-12-11 on the branch: the same command as the job passed
locally in a fresh container with the scripts as committed (exit 0, 144
seconds); against the lock before the update the same list fails with 13
vulnerabilities; a line left out, a stale line and a line without a reason
each fail the run, and so does a line that names an unsound warning. On GitHub
the job passed at `758c7e4` (run 48843237071, its first), at `215b06a`
(48846547769) and at `f1eb810` (48850302278), read on 2026-12-11 at 18:53 UTC,
and at `74e0ab1` (48857781931), read at 19:29 UTC, and at `e87467f`
(48861660342), read at 20:27 UTC. Since `74e0ab1` the same
job reads the lock file of the servers beside this one, against a list of its
own (section 2.10).

### 7.6 What was not verified

- **No client was started on a device, and none is signed.** On the lock file
  of patch 12 three builds were started by hand on `758c7e4` at 18:03 UTC
  (Universal edition), and all three passed: Linux (run 48843277823), Android
  (48843319498) and Windows (48843255126). The artefacts stay on GitHub as
  workflow artefacts and expire (the Windows ones on 2026-12-25, the bridge
  files on 2026-12-14); no release was made.
  macOS and iOS are not rebuilt on this lock, by decision of the owner; their
  builds at `aba61ee`, on the lock file before patch 12, are the last evidence
  for them.
- What was run with the pinned compiler, on Linux x86_64 only: `cargo
  metadata --locked` (default features and all features), `cargo tree
  --locked` for the 13 builds, and `cargo check --locked` of the 22 packages
  the patch moves (each with its default features, or through a crate that
  uses it). They compile with rustc 1.75.0. That is not a client build: the
  features the workflows select, the other targets and the C libraries were
  not compiled.
- Whether the client reaches a vulnerable function. The record matches
  versions; the build path says which crate is compiled, not which code runs.
- The advisory database moves daily: the counts are of commit `9af89d8d`.
- The Dart packages, the `vcpkg` libraries and the prebuilt binaries of the
  client: not read.
