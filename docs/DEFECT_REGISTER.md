# MyTel Remote — Defect Register

Severity: P0 critical · P1 high · P2 medium · P3 low · P4 enhancement.
Every P0/P1 and every release-blocking P2 must be resolved before stable publication.
Severity is never changed to satisfy a release gate.
This public register contains no private address, credential or router detail; those stay in the private deployment record.

Last updated: 2026-12-22

## DEF-006 — Browser client chrome has no right-to-left rules

- Severity: P2
- Priority: 2
- Component: Web client / localization
- Environment: browser
- Expected: Persian technicians use the in-session toolbar, menus and file-transfer panel in right-to-left layout
- Actual: the page now carries the document direction and the Persian strings, but 44 stylesheet rules still position elements with physical left and right values
- Root cause: upstream stylesheet written for left-to-right only
- Proposed solution: replace the physical values with logical properties and verify in a real Persian session on desktop and mobile widths
- Regression test: `logical-properties.test.ts` of the web client (twelve tests: no unmarked physical left or right value in either stylesheet, no stale or reason-less marker, Latin tracking dropped in right-to-left, the side panel docks and parks at the inline end, the direction-following icons flip and keep their quarter turn)
- Status: **Resolved** (2026-12-10: the two stylesheets of the browser client place and align with logical properties, so the top bar, the menus, the Files, Chat and Details panel, the transfer table, the monitor menu, the camera panel and the phone toolbars follow the document direction. The values that must stay physical — the trackpad cursor, safe-area insets, a toolbar docked at a chosen edge, the centred toast — carry a justified marker. The three icons whose meaning follows the reading order are flipped in a right-to-left session and keep their quarter turn inside the stacked Files pane; Persian tracking is dropped and the local-pane hint gets more leading. Checked in a browser engine with a page that loads the real built bundle and the real catalogs: against the previous build the left-to-right layout is identical box for box in twenty-three state and width combinations, and in right-to-left every box is the exact mirror of its left-to-right box except icon interiors and the Latin wordmark. Persian screenshots were taken at desktop and phone widths. Not verified: fullscreen, and the light theme in a session. A live session in Persian was seen on 2026-12-11, in two session tests to a device on an external network: the resolution in Persian digits and the transport in Persian words were on the screen; the menus and the file-transfer panel were not (`docs/TEST_REPORT.md`, section 9))

## DEF-007 — Rolling usage limit of the engineering account stops parallel work

- Severity: P3
- Priority: 3
- Component: Delivery process
- Environment: engineering
- Expected: parallel work packages finish without loss
- Actual: six parallel packages stopped on 2026-12-10 when the account reached its five-hour limit; their uncommitted work stayed on disk and was resumed later
- Root cause: external — account quota shared by all parallel sessions
- Proposed solution: commit after every green sub-step, run fewer packages in parallel, keep the integration sequence resumable
- Regression test: not applicable (process)
- Status: **Mitigated**

## DEF-008 — Console audit filter labels are English only

- Severity: P3
- Priority: 3
- Component: Console / localization
- Environment: web
- Expected: the action and area names of the audit filter follow the selected language
- Actual: `ConsoleAuditList::ACTIONS` and `AREAS` carry English literals for every entry, the twenty-one added with the organizations package included
- Root cause: upstream design
- Proposed solution: move the labels into the language catalogs (English and Persian complete)
- Regression test: `ConsoleAuditLabelsTest` (nine tests: every action and area named in English and Persian, the English names equal to the component's fallbacks, no name left for an action that is gone, the whole filter rendered in both languages, the audit page in both languages)
- Status: **Resolved** (2026-12-10: the names of the audit filter's actions and areas moved from the component into the language catalogs, twenty-six of them, complete in English and Persian; the thirteen optional languages fall back to English until they are translated. Every value of the filter is unchanged, so saved filters and links keep working, and an action added later without a name fails the test instead of reading English in every language)

## DEF-009 — Accounts created outside the organizations pages get no organization

- Severity: P2
- Priority: 1
- Component: Tenancy
- Environment: web
- Expected: every account belongs to an organization
- Actual: an account created on the Users screen, by accepting an invitation or through single sign-on gets none; only the organizations pages place it
- Root cause: the organizations package covers its own pages only
- Proposed solution: place every new account in the default organization on a single-organization installation and in the organization of the creating or inviting account otherwise
- Regression test: `AccountPlacementTest` (seventeen tests: the upstream Users screen, an accepted invitation, single sign-on for console and client, the administrator API, and the account limit on every path)
- Status: **Resolved** (2026-12-10: every path that creates an account now places it — in the only organization of a single-organization installation, otherwise in the organization of the creating or inviting account, and in the default organization when there is none to inherit; a full administrator stays installation-wide; the account limit of the chosen organization applies on every path. Rows that existed before the change are filed by the organization seeder at the next start, without overwriting an administrator's decision)

## DEF-010 — Device enrollment of a signed-in client is not held to the account's organization

- Severity: P2
- Priority: 2
- Component: Tenancy
- Environment: server
- Expected: a device that registers with an account's token lands in that account's organization
- Actual: the enrollment helper does not read the organization of the signing-in account
- Root cause: the organizations package covers its own pages only
- Proposed solution: derive the organization from the token's account during enrollment and cover both directions with a negative test
- Regression test: `ClientEnrollmentTest` (ten tests, both directions)
- Status: **Resolved** (2026-12-10: a device that registers with an account's token lands in that account's organization, whichever way the token arrives — the bearer sent with the registration, the sign-in itself by password or single sign-on, a device API token, or a token issued before the registration; a token of one organization never moves a device of another organization)

## DEF-011 — The Devices screen does not choose an organization on approval

- Severity: P3
- Priority: 3
- Component: Tenancy
- Environment: web
- Expected: approving a pending device on the upstream Devices screen places it in an organization
- Actual: the device stays outside every organization until it is assigned on the customers page
- Root cause: the organizations package covers its own pages only
- Proposed solution: default organization for single-organization installations; a choice for the rest
- Regression test: `DeviceApprovalTest` (six tests)
- Status: **Resolved** (2026-12-10: a device approved on the Devices screen takes the default organization of a single-organization installation, or keeps its own; with several organizations a platform administrator chooses in the row and nothing is filed without the choice; an account of an organization approves the devices of that organization only)

## DEF-012 — Single sign-on keeps the access token in clear until the client polls

- Severity: P3
- Priority: 3
- Component: Security / client single sign-on
- Environment: server
- Expected: no access token is stored in clear
- Actual: `OidcAuthRequest` keeps the token the identity provider issued until the RustDesk client fetches it; the row now hides it from JSON
- Root cause: upstream flow design
- Proposed solution: encrypt the value at rest or store only what the client needs to re-request it
- Regression test: `OidcTokenAtRestTest` (eight tests: stored encrypted, handed to the client once and working, absent from every serialized form, never logged, a clear or foreign-key row refused with the row deleted, the pending answer unchanged, and the migration that widens the column and encrypts existing rows in place)
- Status: **Resolved** (2026-12-10: the access token of a single sign-on request is stored with the encrypted cast, as the console already stores the sign-in secret of an account and the secret of a webhook. A migration widens the column and encrypts rows written before the change in place. The client still receives the token once, by the poll it already makes. A row whose value cannot be decrypted — written under another application key — is refused with the expiry message and deleted, and the warning in the log names the request, not the value. Needs `php artisan migrate` and an application key that does not change between requests)

## DEF-013 — A device added by hand on the Devices screen is claimable for fifteen minutes

- Severity: P3
- Priority: 3
- Component: Security / devices
- Environment: web
- Expected: a row created by an operator cannot be taken over by a client that sends any hardware identifier
- Actual: the row is created as active without an identifier, so the first client that sends one may claim it within the claim window
- Root cause: claim rule of the security package applies to every row without an identifier
- Proposed solution: create the row as pending, or tie it to the account that adds it
- Regression test: `ManualDeviceClaimTest` (eight tests: pending while the approval gate is on, a posted identifier or a heartbeat moves it only within the Pending tab, what the operator chose is kept until approval, a second registration is refused, the hint appears only while the gate is on, approved at creation when the gate is off); `DeviceClaimTest` of the security package unchanged and green
- Status: **Resolved** (2026-12-10: a device added by hand on the Devices screen or on the device detail page is created pending while the approval gate is on, like a device that signs in or registers itself, and stays so until its own client has reported and an operator approves it. What the operator chose — owner, group, alias, note — is kept for then, and the form says so. With the gate off the row is created approved, as before: the operator has chosen to trust devices on first sight. The claim rule itself is unchanged, so an operator who approves such a row before its client has reported leaves it claimable for the rest of the fifteen-minute window)

## DEF-014 — The full content security policy cannot be enforced yet

- Severity: P3
- Priority: 3
- Component: Security / browser
- Environment: web
- Expected: `MYTEL_REMOTE_CSP_ENFORCE=1` works on every page
- Actual: four views and the Livewire script injection need inline scripts, which the full policy forbids; the policy is therefore report-only by default
- Root cause: upstream views
- Proposed solution: move the inline scripts into files, verify every page in a browser with the policy enforced, then change the default
- Regression test: browser check of every page with the policy enforced
- Status: **Open**

The next three were found on 2026-12-10 by the isolation tests of the organizations package (`IsolationTest`: one row of every tenant-owned model in each of two organizations, every surface driven by a manager of the first). They came with that package, before any release of the product was published, and were closed in the same change.

## DEF-015 — A client sign-in of one organization could post audit records for a device of another

- Severity: P2
- Priority: 2
- Component: Tenancy / client API
- Environment: server
- Expected: a client bearer acts on the devices of its own organization only
- Actual: `api/audit/*` accepted the bearer for any device id; heartbeat and sysinfo were already held to the organization
- Root cause: the client API routes were covered one by one and the audit posts were missed
- Proposed solution: applied — the bearer now acts on the audit posts as on heartbeat and sysinfo
- Regression test: `IsolationTest`, client API part
- Status: **Resolved** (2026-12-10)

## DEF-016 — A strategy of one organization could be assigned to a row of another

- Severity: P3
- Priority: 3
- Component: Tenancy / strategies
- Environment: web
- Expected: a strategy is assigned to devices, accounts and address books of its own organization only
- Actual: the strategies screen checked the posted ids against the tables without the tenant filter; the assignment service itself was already held
- Root cause: the screen did not go through the assignment service's guard
- Proposed solution: applied — the ids are checked with the tenant filter before the assignment
- Regression test: `IsolationTest`, strategies screen part
- Status: **Resolved** (2026-12-10)

## DEF-017 — An address book could be owned by an account of another organization

- Severity: P3
- Priority: 3
- Component: Tenancy / administrator API
- Environment: server
- Expected: the owner of an address book belongs to the organization the book is created in
- Actual: the administrator API accepted an owner id from another organization
- Root cause: the create hook did not check the owner
- Proposed solution: applied — the hook checks the owner before the book is created
- Regression test: `IsolationTest`, administrator API part
- Status: **Resolved** (2026-12-10)

## DEF-018 — HSTS was sent before it was switched on

- Severity: P2
- Priority: 2
- Component: Console / security headers
- Environment: server
- Expected: no `Strict-Transport-Security` header until the operator sets `MYTEL_REMOTE_HSTS=on`
- Actual: an installation with built-in TLS and the switch off answered the login page with `max-age=2592000`. The end-to-end test of the installer failed its check "no HSTS until it is switched on" on main (236 checks, 1 failed, run of 2026-12-10)
- Root cause: the proxy honoured the switch; the application read the unset variable as on
- Proposed solution: applied — the application sends the header only for exactly `on`, the one value the proxy honours too, so both layers follow one switch. What went out when both held it is DEF-026
- Regression test: `SecurityHeadersTest` (none until it is switched on; only `on` switches it on; behind a trusted proxy only then)
- Status: **Resolved** (2026-12-10; the unit tests are measured, and the end-to-end check ran on the runner: `ops-e2e` green at 076c162)

## DEF-019 — The image lacked the front-end libraries, and no test asked for them

- Severity: P0
- Priority: 1
- Component: Image / build context
- Environment: server — every image built from `docker/Dockerfile`, those the workflow published included
- Expected: every stylesheet and script the console links is in the image: the stylesheet and the scripts of Bootstrap, the icon font, the charts
- Actual: the installed product answered the sign-in page with 200, and three of the twelve files that page links with 404 (`bootstrap.min.css`, `remixicon.css`, `bootstrap.bundle.min.js` under `/assets/vendor/`). Every page rendered without a layout, without icons and without its menus. Found on 2026-12-11 on the first private installation, by opening the page in a browser
- Root cause: the ignore file of the build context left out every directory named `vendor`, for Composer's — and with it `upstream/cortendesk/public/assets/vendor`, nine tracked files. The end-to-end tests asked the pages and the health endpoints, never the files a page links
- Proposed solution: applied — the ignore file keeps that one directory, and two tests follow the links of the sign-in page and require each to be served as a stylesheet or a script
- Regression test: `installer/tests/e2e.sh` ("every stylesheet and script of the sign-in page is in the image and is served as what it is") and the same check in `scripts/dev/compose-smoke.sh` for every Compose variant. The check was run by hand against the broken installation before the fix: 12 linked, 3 not served
- Status: **Resolved** (2026-12-11; measured on the private installation after the fix and on the runner, `ops-e2e` green at 076c162; see the test report)

## DEF-020 — The name and the mark of the upstream project were shown to customers

- Severity: P2
- Priority: 2
- Component: Web client and console / brand
- Environment: browser — the top bar of a session, the connect card, the error box of a share link; the downloads page of the console; three files and lines a customer can read
- Expected: the product shows its own name, mark and subtitle everywhere; the upstream project is named only where the licence requires it (the About box, the notices, the source)
- Actual: found on 2026-12-11 while looking at the brand in a browser. (1) The top bar of a browser session wrote `CortenDesk` and the line under it read "RustDesk Remote Console" in every language. (2) The browser client and the share page loaded the application icon of the upstream product. (3) The downloads page showed the upstream logo and wordmark above its card, under the lock-up of the layout. (4) The diagnostics export, the file of the two-factor recovery codes and the summary line of the restore command carried the upstream name
- Root cause: a name split over two tags (`Corten<span>Desk</span>`) is not one string, so two guards that looked for `CortenDesk` in the sources passed. The guard of the views covered a fixed list, and the downloads page was not on it. The asset ledger recorded the icon and the logos as "to be replaced before a release", and nothing carried the item to a defect
- Proposed solution: applied — the top bar and the connect card take the name from the console configuration (first word in the ink, the rest in the accent colour, as the lock-up of the console), the line under the name is a product text in all fifteen catalogs, the brand build writes the product mark to the path the client loads, the downloads page leaves the brand to the layout, the three upstream logos are removed from the tree, and the two downloads and the restore line take the product name. With the name in place, two things of the browser client were finished in the same change: the two words of the name were printed without the space between them, and the accent of the client was the orange of the upstream project — it is the brand orange now, with the brand ink on it in dark, as a button of the console. The parts of the imported program keep their names (artisan commands, settings, environment variables, backup file names, the browser's storage keys): they are listed in the notices
- Regression test: `product-name.test.ts` of the browser client (every source, comments aside, in any spelling; the three storage keys are the only exceptions and are listed; the mark shown is the product mark, byte for byte) and `ShellBrandingTest` (every view file; no image of the upstream project in the tree; the downloads page, the diagnostics export, the recovery-code file and the restore line carry the product name). Measured against the tree before the fix: both guards fail
- Status: **Resolved** (2026-12-11; the tests are measured on the merged tree, the pages in a browser. The check of the mark on the installed product found DEF-021)

## DEF-021 — The image did not contain the mark of the browser client

- Severity: P2
- Priority: 2
- Component: Image / browser client files
- Environment: server — every image built from `docker/Dockerfile`, those the workflow published included
- Expected: the mark beside the product name is served where the browser client, the connect card and the share page load it (`/rdclient/logo.png`)
- Actual: the installed product answered that path with 404, so the top bar of a session and the connect card showed a broken image in every installation. Found on 2026-12-11 on the private installation, by a check written for the mark of DEF-020. It had been so since the first image, with the icon of the upstream project
- Root cause: the build context leaves out the committed directory of the browser client, because the image builds the code again, and the image replaces that directory with the build. The build writes code only; the image file lived in the committed directory and reached neither the context nor the image
- Proposed solution: applied — the context keeps the one file that is not code, and the image copies it in beside the built code
- Regression test: `installer/tests/e2e.sh` and `scripts/dev/compose-smoke.sh` ask for the code of the browser client and for the mark, and require each to be served as what it is. Measured against the installation before the fix: 404
- Status: **Resolved** (2026-12-11; measured on the private installation after the fix and on the runner, `ops-e2e` green at 076c162; see the test report)

## DEF-024 — The daily backup schedule could not be switched on as documented

- Severity: P2
- Priority: 2
- Component: Command line tool / backup
- Environment: every installation with systemd. Found on 2026-12-11 on the private installation, while the daily schedule of the guide was switched on before the service went into use
- Expected: `mytel-remote backup --schedule --daily 02:30 --keep 7`, the command of `docs/BACKUP_RESTORE.md` and of the help, installs the timer
- Actual: the command stopped with `unknown option '02:30'`. The option `--schedule` always took the next word as its argument, so `--daily` was swallowed and the time became an unknown option. A second fault sat behind it: `--keep` was read by the manual backup only, so a timer would never have removed an old backup
- Root cause: the parser and the documentation were written for two different shapes of the command, and no test ran the documented one: the end-to-end test runs in a container without systemd and the unit tests never called the schedule
- Proposed solution: applied — `--schedule` takes `on` or `off`, or nothing, which means `on`; `--keep` reaches the timer and must be a number; where systemd is absent the message names the whole command another scheduler has to run
- Regression test: 17 checks in `installer/tests/30-install.sh`: the parser of the tool with a stand-in for what installs the timer, and the timer installed with a stand-in for systemctl, its unit files read. Measured red on the tree before the fix (5 of the new checks fail on Debian 12 and on Ubuntu 24.04), green after (773 checks, none failed)
- Status: **Resolved** (2026-12-11). Not measured on a real systemd at the time of the fix: the end-to-end test has no systemd. The private installation enables the schedule with this build since its upgrade (CHG-011): the documented command ran there as written (CHG-012), the timer is enabled and active, and the first automatic run has not been seen yet

## DEF-023 — The installation guide gave the addresses of a release that does not exist

- Severity: P2
- Priority: 2
- Component: Documentation / installation guide
- Environment: `docs/INSTALLATION.md`, public on the default branch since 2026-12-10; the website package links to it as the installation guide
- Expected: a reader is not sent to download what is not there
- Actual: the quick installation and the by-hand variant gave the addresses of three files of a release that was never published, with no word about it. Found on 2026-12-11 by a check for nonexistent download links
- Root cause: the guide was written for the day of the first release and published before that day
- Proposed solution: applied — a notice at the top of the page says that no release is published, that the addresses answer 404 until one is, and where the list of releases is. The notice is removed on the day of the first release
- Regression test: none (a document); the release checklist asks to read the page on that day
- Status: **Resolved** (2026-12-11)

## DEF-022 — A setting exported to the installer reaches the containers once and is then lost

- Severity: P2
- Priority: 2
- Component: Installer / settings file
- Environment: every installation. Found on 2026-12-11 on the private installation, while the HSTS header was switched on
- Expected: a setting the installer is given is kept, or the installer says that it will not keep it
- Actual: `MYTEL_REMOTE_HSTS=on`, exported in the shell that ran the installer, reached the containers of that run and the header was sent. After the next start of the stack from the tool's own command the header was gone: the installer writes a fixed set of keys into the settings file, and this one is not among them. Nothing in the output said so
- Root cause: the container engine hands the environment of the caller to every container, and the installer neither keeps nor mentions a variable of its own prefix that is outside its set
- Proposed solution: applied — before each start of the whole stack (the installer, update and rollback, restore, and start) the kit names every exported `MYTEL_REMOTE_*` or `DB_*` variable whose value is not the one in `.env` ("not in .env" or "another value than in .env"), says that the value is in effect for this start only, and says where the setting belongs. Names only, never a value. Not named: what the installer persists itself (the connection of an external database, compared after it is written), a variable exported with the value the file holds, one that is set but not exported, and the names that are no settings (`MYTEL_REMOTE_CLI_*`, the bootstrap's, the state's). The reasoning for each case is in the comment of `note_unkept_environment` in `installer/lib/deploy.sh`
- Regression test: `installer/tests/30-install.sh`: the note on its own for each case (exported and not kept; exported with another value; not exported; exported as in the file; exported as empty; names that are no settings; a password among them, and not printed; several, in order); through the installer against the stand-in (a setting exported on a new installation and again over it; the external database kept, and not kept when it differs on an existing installation; an exported administrator password, data directory, image and version); and the sources read for the four starts. `installer/tests/e2e.sh`: a normal installation names nothing; the installer over an installation names an exported variable and not its value; with built-in TLS, `mytel-remote start` with `MYTEL_REMOTE_HSTS=on` exported names it, the header is sent for that start, and it is gone after the next start. Measured against the tree before the change: 33 of the 272 checks of the installer suite fail on Debian 12 and on Ubuntu 24.04, and the end-to-end test fails its three checks that ask for the name
- Status: **Resolved** (2026-12-11; on the private installation the setting was put into `.env`, where it belongs, and read back after a restart. On the tree with the change the unit tests of the installer pass with 756 checks on each of Debian 12 and Ubuntu 24.04, and the end-to-end test with 249 checks on a local engine — Docker 29.10.1, Compose 5.8.1 — against an image made of the newest local product image with the kit of this commit on top. How Compose resolves an exported variable was measured with `docker compose config` on the Compose files of the repository: the exported value is the image that runs, the directory that is mounted and the port the console reads. Not measured: the GitHub runner; and the installer itself, as against the tool's start, starting Caddy with an exported value on a real engine, which the end-to-end test cannot show because the installer replaces the Caddyfile that test needs patched. No customer installation exists yet. The GitHub runner measured it at `2b6d108` (`ops-e2e`, run 48812761097), and the installation received the installer's files with its upgrade (CHG-011))

## DEF-025 — Known vulnerabilities in the lock file of the native client

- Severity: P1 (proposed by the native client workstream on 2026-12-11; for the owner to confirm)
- Priority: 1
- Component: Native clients / dependency lock file
- Environment: RustDesk 1.5.5 with the patch series; the `Cargo.lock` of every platform build
- Expected: no crate version of the lock file is inside the vulnerable range of a RustSec advisory, except on a list that says why, and a job fails when one appears
- Actual: found on 2026-12-11 with `cargo audit` 0.23.0 against the advisory database of RustSec at commit `9af89d8d`: 35 advisories on 20 crate versions (39 findings), 20 unsound advisories, 26 unmaintained crates and 5 yanked versions. Two rated high stay open: `libgit2-sys` 0.14.2+1.5.1 (RUSTSEC-2024-0013, CVSS 8.6; compiled and run at build time only, in the build script of `keepawake` on Linux and macOS) and `users` 0.11.0 (RUSTSEC-2025-0040, CVE-2025-5791; linked into the Linux client, compiled for build scripts on the other platforms). Ten of the advisories named `openssl` 0.10.68, which the Linux and Android clients link. Nothing had read the lock file before: the inventory of 2026-12-11 covered licences only, and the dependency updater reads GitHub alone, which knows 16 of the 35
- Root cause: the lock file is the one of upstream at tag 1.5.5 and nothing moved it since. The builds pin Rust 1.75 on Linux, Windows, Android and iOS, and the fixes of several advisories state a newer compiler. **Fourteen of the 22 advisories that stay open are open because of that pin**: raising the toolchain is the upstream decision that closes most of them
- Proposed solution: applied in part. Patch 12 of the series moves 12 crates to patched versions, with the 10 packages they require, and closes 13 advisories and 14 unsound ones. The job `cargo-audit` of the `security` workflow fails on any vulnerability outside `licenses/native-client/advisories-accepted.txt`, which holds the 22 that stay, each with its reason. Their severities and whether a client build links them or only reaches them at build time are in `docs/SECURITY_AUDIT.md`, section 7.2. Open: 14 for the toolchain (above), 8 that need a change of the sources (an upstream sync). `url` and `idna` are among the 14: their fixed versions bring ICU4X and compile with Rust 1.75 only when three crates are held on older releases than cargo resolves. That move is measured and not made; it is written down as a follow-up patch
- Regression test: job `cargo-audit` of `security.yml` (`scripts/ci/advisories_check.sh`). Measured on 2026-12-11: against the lock before the fix it fails with 13 vulnerabilities; against the lock after it passes; a line missing from the list, a stale line and a line without a reason each fail it
- Status: **Merged, with 22 advisories accepted and still open** (2026-12-11: patch 12 is on the default branch since `758c7e4`, with the job `cargo-audit`; the job passed on GitHub at `758c7e4` (its first run), at `215b06a`, at `f1eb810`, at `74e0ab1` and at `e87467f`. On the lock file of patch 12 the three platforms that stay were built again, started by hand on `758c7e4` at 18:03 UTC, Universal edition, and all three passed: Linux (run 48843277823), Android (48843319498) and Windows (48843255126), read in the result file of the coordinator, final at 19:50 UTC, and on GitHub; none was started on a device. The 22 that stay are accepted with their reasons in `docs/SECURITY_AUDIT.md`, section 7, and stay open until the toolchain moves or the sources change. macOS and iOS are not rebuilt on this lock, by decision of the owner)

## DEF-026 — Two promises of Strict-Transport-Security went out when the built-in TLS and the switch are on

- Severity: P2
- Priority: 2
- Component: Built-in TLS / response headers
- Environment: every installation with the built-in TLS whose console holds `MYTEL_REMOTE_HSTS=on`. Found on 2026-12-11 on the private installation, by a read of its public surface after an upgrade
- Expected: one `Strict-Transport-Security` header, the promise the proxy sends: `max-age=31536000; includeSubDomains`
- Actual: two headers went out, the proxy's and then the console's (`max-age=2592000`). A browser keeps the last one it reads, so the promise it kept was thirty days without the subdomains, not the year of the proxy. It had not been seen on that installation before: while DEF-022 was open its console did not receive the setting, so the proxy alone sent a header; the upgrade that brought the fix of DEF-022 brought this out
- Root cause: both layers follow one switch on purpose, and each was measured alone: the proxy with the switch of the console off, the console with no proxy in front. No test had both on
- Proposed solution: applied — the proxy drops the header of the console (`header_down -Strict-Transport-Security` in `docker/Caddyfile`). With the switch off nothing goes out either way. Measured in a throwaway network with the image of Caddy the product uses: one header with the switch on, none with it off
- Regression test: `scripts/dev/compose-smoke.sh`, the variant of the built-in TLS: the console is made again with the switch on, and the header lines must be exactly the one of the proxy. Measured red on the Caddyfile before the fix (two lines), green after
- Status: **Resolved** (2026-12-11: the fix is on the default branch since `215b06a`, with the check in the smoke test. On the installation the two headers were found after its second upgrade (CHG-013), and were still there after the third (CHG-014: the proxy was not made again) and after the fourth (CHG-015: for the reason of DEF-027). **One header since the rollback of CHG-016, at 18:56 UTC**, `max-age=31536000; includeSubDomains`, read on the sign-in page through the proxy over HTTPS after the rollback, and again after the update that followed)

## DEF-027 — An update that changes the Caddyfile leaves the running proxy on the old one

- Severity: P2
- Priority: 2
- Component: Command line tool / update
- Environment: installations with the built-in TLS. Found on 2026-12-11 while DEF-026 was being fixed, by reading the update
- Expected: after `mytel-remote update`, the proxy runs the Caddyfile of the new image
- Actual: the update installed the new Caddyfile and started the stack with `compose up -d`, which makes a container again when its definition changed, not when a file mounted into it did. The installer puts a new file in place by a rename, which leaves the old one mounted, so even a restart of the container would have kept it. Caddy reads its configuration when it starts, so the old one stayed in use until the container was made again. No update before had changed the file, so it had not shown
- Root cause: the update was measured with images whose deployment files were the same
- Proposed solution: applied — the update reads the Caddyfile the running proxy has and compares it with the installed one; when they differ, the proxy is made again. That also repairs an installation whose proxy was left on an old file. A first form compared the installed file with the one of the image before installing it and asked Compose whether the proxy was running; on the installation of 2026-12-11 Compose answered nothing to that question, so the proxy was not made again. The second form made the proxy again there, in a rollback, and then needed a correction: the call that reads the file in the container was written in a form the wrapper of the tool refuses (`exec` for `container exec`), so the comparison failed and the update made the proxy again every time. That was seen in the update of 19:34 UTC, when the file had not changed. The call is corrected, and a file that cannot be read is no longer taken for another one
- Regression test: none in the unit tests of the installer, which do not call the update. Measured on the installation: the first form did not make the proxy again (its start time did not change, and the file it had mounted was the previous one); the second form did, in a rollback of 18:55 UTC on 2026-12-11, and one security header went out from then on; the corrected comparison was measured there in three cases before an image carried it (the same file: no; a file with one more line: yes; no file: no)
- Status: **Resolved** (2026-12-11). One limit stays and is written in the guide: an update runs with the tool that was installed before it, so a fix of the update reaches an installation with the update after the one that installs it

## DEF-028 — The external-network test could not start its device

- Severity: P3
- Priority: 3
- Component: Tests / workflow `e2e-wan`
- Environment: GitHub Actions. Found on 2026-12-11 in the first run of the workflow (48818138381, 15:51 UTC)
- Expected: the step that registers the test device starts the headless device of the rig and keeps it online
- Actual: the step stopped at once with `Permission denied` on `tests/e2e/rig/up.sh`: the device script calls that script by its path, and the file was not executable in the repository. The probe step of the same run had passed: every public entry point answered from a network outside the server's
- Root cause: the mode of a file is part of the repository, and a checkout on Windows cannot set the executable bit; the bit was never written to the index, and the workflow had not run on GitHub before
- Proposed solution: applied — the three scripts that are run by their path are executable in the index, and the device script calls the script of the rig through `bash`, so that a checkout without the bit still runs (`e9e5799`)
- Regression test: none in the repository; the workflow itself is the test. It was run again and passed (48819987005, 48826854011)
- Status: **Resolved** (2026-12-11). The registration of a device from an external network was verified by the rerun

## DEF-029 — The product image carried the lock evidence of the native clients

- Severity: P2
- Priority: 2
- Component: Image / build context
- Environment: the images built between `cc4856d` (the lists of the client were committed) and `825bda8` (they were left out). Found on 2026-12-11 by the image scan of the `security` run at `d214a04` (48805619052)
- Expected: the image holds the console, the browser client, the ID and relay servers and the command line of the installer, and nothing of the native client
- Actual: the folder `licenses/` went into the image with the copy of the native client's lock file (`licenses/native-client/locks/Cargo.lock`), and the scan stopped on six findings of high severity in it: `libgit2-sys` (GHSA-22q8-ghmq-63vf) and `openssl` 0.10.68 (CVE-2026-41676, -41678, -41681, -41898, -42327), the advisories of a client that is not in the image
- Root cause: the build context copied the whole folder of the licence texts to carry the notices, and that folder also held the evidence of the client; the ignore file of the context named no exception
- Proposed solution: applied — the build context leaves the lists and the lock evidence of the native clients out (`825bda8`, ADR-009); the lists stay in the repository for the licence job
- Regression test: none is named in the records of the day. Measured by the image scan: passed on the images built from `2b6d108` (run 48812761103), `52b8b91` (48824724127), `15ef64a` (48832743908), `758c7e4` (48843237071), `215b06a` (48846547769) and `f1eb810` (48850302278)
- Status: **Resolved** (2026-12-11). The advisories of the native client itself are not closed by this

## DEF-030 — Two composite actions of the client builds uploaded with an old version of the artifact action

- Severity: P3
- Priority: 3
- Component: Continuous integration / native client builds
- Environment: `clients/mytel-remote/actions/build-macos/action.yml` and `build-ios/action.yml`
- Expected: every workflow and composite action pins `actions/upload-artifact` to the same commit
- Actual: the two composite actions pinned v7.0.1 while the four workflows had moved to v7.0.2 with dependency update PR #2
- Root cause: the update changed the workflows and missed the two composite actions
- Proposed solution: applied — both pin v7.0.2 (`825bda8`)
- Regression test: none. Not verified by a build: the owner left macOS and iOS out on 2026-12-11 before a build with this change ran (ADR-010)
- Status: **Resolved in the tree, not verified by a build** (2026-12-11)

## DEF-031 — The committed bundle of the browser client was stale

- Severity: P3
- Priority: 3
- Component: Browser client / committed bundle
- Environment: `upstream/cortendesk/public/rdclient/` on the default branch, after the dependency updates of 2026-12-11. Found on 2026-12-11
- Expected: the committed bundle is built from the current lock file
- Actual: the bundle still held `jmuxer` 2.1.1 and `zstddec` 0.1.0 after the lock had moved to 2.1.4 and 0.3.4. The image builds its own bundle and was not affected
- Root cause: the bundle is a built artefact that is committed; a dependency update changes the lock and not the bundle
- Proposed solution: applied — built again with the documented command in the pinned development image (`8b7f53a`)
- Regression test: the unit tests of the browser client on the rebuilt bundle: 777 passed, 1 skipped. The sizes are in `docs/TEST_REPORT.md`, section 3
- Status: **Resolved** (2026-12-11)

## DEF-032 — Documents described a state that had ended

- Severity: P3
- Priority: 3
- Component: Documentation
- Environment: the notices of the repository, the two READMEs and the documents of the native clients. Found on 2026-12-11
- Expected: a public document says what is true at the revision it is read at
- Actual: the notices said in two places that the dependency lists of the native clients do not exist; both READMEs said the official service was not live; the documents of the clients said nothing was built on the default branch
- Root cause: each document was written at the start of a work package and not read again at its end
- Proposed solution: applied — `369378f` (the notices), `2b6d108` (the READMEs), `3ccbe6d` (the documents of the clients). One sentence of the READMEs outlived the pass: until the fourth pass of the records both said that no container image is published
- Regression test: none (documents)
- Status: **Resolved** (2026-12-11). The READMEs name the copy of the image on Docker Hub since the fourth pass of the records

## DEF-033 — The development toolchain of the console needs a newer PHP than the manifest states

- Severity: P3
- Priority: 3
- Component: Console / development dependencies
- Environment: the development installation of the console, since dependency update PR #3 (Pest 5.4 and PHPUnit 13.4) entered the lock on 2026-12-11
- Expected: `composer.json` states the platform the development packages need
- Actual: the development packages need PHP 8.4.1 or newer and do not install on 8.3; `composer.json` still states `^8.3`
- Root cause: the update raised the requirement of two packages and the manifest's platform hint was not moved with them
- Proposed solution: not a defect of the product — a production installation installs without the development packages. Decision for the owner: raise the platform hint in `require-dev`, or keep the state as documented (`docs/COMPATIBILITY_MATRIX.md`, `825bda8`)
- Regression test: none
- Status: **Open — a decision** (2026-12-11: read again on the default branch at `f1eb810`; `composer.json` still states `^8.3` and no platform for the development packages)

## DEF-034 — Observations on the Persian interface from the screenshots of the READMEs

- Severity: P3
- Priority: 3
- Component: Console / Persian interface
- Environment: the screenshots taken for the header of the two READMEs on 2026-12-11, at widths of 1280 to 1444
- Expected: every field and every table of the Persian interface is set with a Persian face and fits its card
- Actual: the placeholder of the quick-connect field in the top bar was set in a monospace stack without a Persian face; the table of the devices was wider than its card at viewport widths 1280 to 1444 in English and at 1280 in Persian
- Root cause: the hint of the quick-connect field takes the monospace stack of the field, which had no Persian face; and the theme kept every value cell of a list with row actions on one line from 1000 px of its wrapper, where the list needs 1072 to 1148 px (`docs/DESIGN_REVIEW.md`, section 8, items 7 and 8)
- Proposed solution: applied by the writer of the Persian interface — `86c5e3f` (merged as `f7681b7`) gives the monospace stack a Persian face, so the hint of the field is drawn in Vazirmatn; `633199d` (merged as `ac2e144`) puts the hint next to its icon; `7d8678f` (merged as `15ef64a`) makes lists with row actions keep one line only from 1160 px of their wrapper, and sit closer below it
- Regression test: none in the test suites. Measured in a browser by the author of the fix, on the development sample at 1280, 1366, 1440 and 1536 px in both languages: the list fills its wrapper without a scroll range and every action is whole (`docs/DESIGN_REVIEW.md`, section 8). Measured on the private installation on 2026-12-11, in a browser, on the image of `4b4f963`: the list of the roles page in Persian equals its wrapper at 1366 px (1032 in 1032 px, the tallest row 153 px) and at 1160 px (826 in 826 px, 186 px), with every column and the actions visible; in English at 1366 px: 1032 in 1032 px, 139 px. The devices page in Persian at 1280 px: 946 in 946 px, in its empty state
- Status: **Resolved** (2026-12-11). What stays true by design: the roles list needs 2176 px on one line and scrolls from 1160 px of its wrapper up; a devices list with more actions than the sample shows still scrolls between 1160 px and its own need

## DEF-035 — Five smaller observations on the console and the browser client, registered and not scheduled

- Severity: P3
- Priority: 3
- Component: Console and browser client / interface
- Environment: the same screenshots of 2026-12-11 (a development installation) and the Persian dashboard of the installation
- Expected: one name for the sign-in action; the page in Persian laid out right to left throughout; a device cell that begins with its content; the product's own version in a development installation
- Actual: (1) on the English sign-in page the heading of the form and the button do not use one name for the login; (2) the footer of the Persian sign-in page is laid out left to right; (3) the date axis of the charts stays left to right in Persian; (4) the second line of a device cell can start with a separator; (5) a development sample shows the version of the upstream tree in the foot of the sidebar and in the About box, because the development script does not set the product version
- Root cause: upstream strings and layouts that were not revisited (1 to 4); a sample script that does not set the version (5)
- Proposed solution: to register, not to fix now. (5) is the open point of `docs/LICENSING.md`, section 6, on the About box
- Regression test: none
- Status: **Resolved** (2026-12-12, by the two design passes of that day; registered and not scheduled on 2026-12-11). (1) the heading, the button and the links of the sign-in page say "Sign in" in English; (2) the signed-out pages are laid out right to left in Persian, the footer with them; (3) the charts of the overview take the direction of the page, the newest day at the start; (4) the second line of a device cell takes the direction of its own first character and never opens with a separator; (5) the development sample names the version of the product (`v1.24.0` in the foot of its sidebar and in its About box). Seen on the screenshots of the two passes, in both languages and both themes (`docs/DESIGN_REVIEW.md`, section 10)

## DEF-036 — Advisories are open on the lock file of the ID and relay servers

- Severity: P2 (proposed; one advisory that stays is rated high by its database)
- Priority: 2
- Component: ID and relay servers / dependencies
- Environment: `upstream/cortendesk-server/Cargo.lock`, every image. The four alerts of the dependency graph of GitHub were read on 2026-12-11; the lock file itself was read with the advisory check of the repository on the same day
- Expected: no crate with a known advisory is built into the server
- Actual: the advisory check (`cargo audit` 0.23.0, the advisory database of RustSec at `9af89d8d`), run by hand on the lock file with an empty list, found 12 vulnerabilities. The dependency graph of GitHub shows four of them: `rsa` 0.9.10 (CVE-2023-49092), `users` 0.11.0 (CVE-2025-5791 and GHSA-jcr6-4frq-9gjj) and `atty` 0.2.14 (GHSA-g98v-hv3f-hcfr). Until that reading this entry and the records spoke of four alerts
- Root cause: the pinned upstream tree carries the crates. Three had their fix on the line they are on, and the servers compile them: `serde_json`, `zstd` and `zstd-safe`. Six others have no fix that a lock update can reach: `rsa`, `crypto-bigint` and `curve25519-dalek` need breaking versions; `users` has no fixed version; `libsqlite3-sys` needs a major upgrade of the database driver; `url` needs a version that brings ICU4X into the servers
- Proposed solution: applied in part. `89fce74` (merged as `74e0ab1`) moves `serde_json` from 1.0.151 to 1.0.157, `zstd` from 0.13.3 to 0.13.4, `zstd-safe` from 7.3.0 to 7.4.0 and `zstd-sys` from 2.1.2+zstd.1.5.7 to 2.2.0+zstd.1.6.0, and closes six advisories: RUSTSEC-2026-0650, 2026-0649 and 2026-0659 (`serde_json`), 2026-0391 (`zstd`), 2026-0398 and 2026-0403 (`zstd-safe`). Six stay open and are accepted with their reason in `licenses/server-advisories-accepted.txt`: `rsa`, `crypto-bigint` and `curve25519-dalek` are in the lock only (in neither dependency graph of the server binaries, read with `cargo tree` in the server stage built from the new lock); `users` is compiled and has no fixed version; `libsqlite3-sys` 0.30.1 (RUSTSEC-2026-0459) is compiled and its fix needs a major upgrade of the database driver: a follow-up; `url` 2.5.8 (RUSTSEC-2026-0592) is compiled, its fault is in `Url::origin()`, and nothing under the two `src/` trees calls it: a follow-up. The two other alerts of GitHub, on `users` and on `atty`, are an unsound and an unmaintained finding of RustSec: they fail no job and are on no list. What stays is recorded as open, accepted with its reason (`docs/SECURITY_AUDIT.md`, section 2.10), or the crates are replaced
- Regression test: the job `cargo-audit` of the `security` workflow reads this lock file against that list since `74e0ab1`, beside the lock file of the native client. Measured by the coordinator: the check passes on the new lock (17 warnings that fail nothing remain, 27 before), and the server stage builds from it (`cargo build --release --locked` made the three binaries). On GitHub the job passed at `74e0ab1` (run 48857781931), read on 2026-12-11 at 19:29 UTC
- Status: **Open — six advisories accepted with their reason, two follow-ups** (2026-12-11). On GitHub `ci` and `image` passed at `74e0ab1` (48857781996, 48857781861), and `security` failed on the licence inventory alone (48857781931); since the owner's acknowledgement of `hbb_common` on 2026-12-13 that job passes. The installation ran the image of `74e0ab1` from its fifth upgrade (CHG-017) and runs the one of `e87467f`, built from the same lock file, since the sixth (CHG-018): the server binaries in its running container name `serde_json-1.0.157` (1.0.151 before the update; read after both upgrades); the `zstd` crates were not read in the binaries. `docs/SECURITY_AUDIT.md`, section 2.10; `docs/DEPENDENCY_GRAPH.md`, section 4.2

On DEF-036: of the advisories that stay, `users` (CVE-2025-5791) is rated high by its database;
the other five are not rated in the facts of the night. The severity P2 is proposed because the
code path is not called, as far as a reading of the sources shows; the register says that a
severity is never changed to satisfy a release gate, so if the owner reads CVE-2025-5791 as P1
for this product, the entry takes P1 and blocks the stable publication until the crate is
replaced.

## DEF-037 — The built-in roles show an English name and description on the Persian roles page

- Severity: P4
- Priority: 4
- Component: Console / Persian interface
- Environment: the roles page of the console in Persian, on the private installation. Seen on 2026-12-11 in a browser, on the image of `4b4f963`, after the second upgrade of the installation
- Expected: on the roles page in Persian the name and the description of every role are Persian, the built-in roles included
- Actual: the names and the descriptions of the built-in roles are English; the rest of the page is Persian. The list itself fits: it equals its wrapper at 1366 px (1032 in 1032 px) and at 1160 px (826 in 826 px), with every column and the actions visible
- Root cause: read in the sources, not tested. The page prints the name and the description of a role as they are stored in its row (`resources/views/livewire/role-list.blade.php`), without the language catalogs; the descriptions of the built-in roles are English literals in `app/MyTel/Tenancy/SystemRoles.php`. Every other text of the page goes through the catalogs
- Proposed solution: applied by the design passes of 2026-12-12. `Role::displayName()` and `Role::displayDescription()` read the name and the description of a built-in role from the catalogs of the page, and every page prints a role through them: the roles page, the top bar, the drawer of the sidebar, the pages of the users, of the organizations and of the teams. What is stored never changes: the editor and the trail of audit go on using `name`
- Regression test: `tests/Feature/MyTel/Design/ThirdReadingTest.php` (a page that prints the stored name of a role is named by the test; a support manager is named in Persian in the top bar and in the drawer)
- Status: **Resolved** (2026-12-12: seen on the screenshots of the two passes, the roles page and the page of a user in Persian)

## DEF-038 — The records counted the files of the backup folder as backups

- Severity: P3
- Priority: 3
- Component: Records
- Environment: the records of the night of 2026-12-11: the change log, the security audit and the performance report. Found by the coordinator on 2026-12-12. The tool is not at fault
- Expected: a figure that says how many backups the installation holds names backups
- Actual: the change log, the security audit and the performance report said 24 backups on the server (20 before them) after the operations of CHG-016. The server held 12 (10 before them), and 14 after CHG-018: the folder of the backups holds an archive and a checksum file for each backup
- Root cause: every count of backups taken on the installation in that night matched `tar.gz`, which names the checksum files (`.tar.gz.sha256`) beside the archives, and the figure was written as a number of backups without a look at the folder
- Proposed solution: applied. The change log (the rows of CHG-016 and CHG-018), the security audit (section 4) and the performance report (section 2) now give the number of backups and say what the figure of the night had counted. The rule for later counts: count the archives (the `.tar.gz` files) only, and name the checksum files apart. No code change
- Regression test: none (records). Evidence: the list of the folder of 2026-12-12, in the private record: 14 archives and 14 checksum files, 604K in all; the oldest archive of 2026-12-10 21:50 UTC, the newest of 2026-12-11 19:54 UTC
- Status: **Resolved** (2026-12-12: the three sentences corrected in the records; the folder counted by the coordinator)

## DEF-039 — The design pass was merged without the static analysis of the workflow

- Severity: P3
- Priority: 3
- Component: Process / continuous integration
- Environment: `b5fd796`, the merge of the first design pass of 2026-12-12. The runs of the three workflows on that commit were read on GitHub on the same day
- Expected: a merge to `main` passes every job of the workflows
- Actual: both console jobs of `ci` (MariaDB 10.6 and MySQL 8.4) failed at the static analysis: `Access to an undefined property App\MyTel\Livewire\Webhooks::$search` (`app/MyTel/Livewire/Concerns/WorksInOrganization.php:147`). The `image` workflow passed and built the image of that commit; it was never deployed
- Root cause: the whole test suite, the language check and both scans were run on the tree before the merge; the static analysis was not. It is a job of its own in the workflow and nothing ran it locally
- Proposed solution: applied in `e7e8a11` (merged as `c3ee658`): the property is read through `isset()`, as the list of the webhooks declares no search box. The analysis (`scripts/dev/stanal.sh`) is run on the tree before every merge since
- Regression test: the jobs of the workflow; the same analysis by hand before each merge
- Status: **Resolved** (2026-12-12: `ci` and `image` green at `c3ee658`)

## DEF-040 — The local test runner skipped the tests that read outside the application directory

- Severity: P3
- Priority: 3
- Component: Development tooling / process
- Environment: `scripts/dev/test-php.sh`. Found on 2026-12-12, when the merge `8df6f8c` turned the console jobs of `ci` red
- Expected: the suite a developer runs before a merge is the suite the workflow runs
- Actual: by hand "2137 passed, 6 skipped" and the static analysis clean; on GitHub "1 failed, 2245 passed". The test that failed, `DesignSystemFilesTest` ("it ships the design tokens verbatim"), compares `public/assets/css/mytel-tokens.css` with `design-system/tokens.css`: the ink of the accent in the light theme had been changed in the shipped file alone (`#a84a08`, from `#b4530a`). By hand that test skipped itself. So did the contract tests of the API, and their dataset stood at one sentinel test where the workflow runs about a hundred
- Root cause: two. The runner copied `upstream/cortendesk` alone into its container, so `design-system/` and `docs/api/openapi.yaml`, which tests read from the root of the repository, were not there; a test that cannot reach its file says so and skips. And the token was edited in its shipped copy, not in its source
- Proposed solution: applied. `design-system/tokens.css` carries the new colour, so the two files are identical again; `design-system/CONTRAST.md` is regenerated (four rows change) and `design-system/DESIGN_SYSTEM.md` names the new ink. The runner mounts the repository read-only at `/repo` around the application volume (`/repo/upstream/cortendesk`), where a checkout has it: every test now reads the repository as the workflow does, and none skips for a missing file
- Regression test: `scripts/dev/test-php.sh` runs the tokens test and the contract tests (2267 passed, none skipped, on the tree of the third pass, by hand, where 2137 passed and 6 skipped before). ShellCheck reads the runner in the `ci` workflow and read it in a container before the push
- Status: **Resolved** (2026-12-12)

## DEF-041 — The button of the setup guide stood in the colour of a link

- Severity: P3
- Priority: 3
- Component: Console / design (the overview of an installation without a device)
- Environment: the official installation on the image of `010bfb1`, captured on 2026-12-12 with a temporary account in both languages and both themes. No development sample shows it: each of them holds devices, and the banner stands only while none does
- Expected: the orange button "Open setup guide" of the first banner of the overview reads as a button
- Actual: its text stood in the blue of a link and underlined, on orange; in the dark theme in the light blue of a link. The measurement of the capture raised it as a contrast of 1.3:1
- Root cause: read in the sources and measured on a page. `.alert-link, .alert a` of `public/assets/css/mytel.css` colours and underlines every anchor inside a banner; the button is an anchor with the classes of a button (`resources/views/overview.blade.php`). It is the only anchor drawn as a button that stands inside a banner (23 such anchors in the views; the other 22 are in cards, empty states and toolbars)
- Proposed solution: applied in `d4603b6` (merged as `618321c`): the rule leaves `.btn` out (`.alert a:not(.btn)`). Measured after, on a page of a development sample, in both themes: the text of the button `rgb(2, 9, 20)` on `rgb(255, 138, 0)`, no line under it; a plain link in the same banner keeps its colour and its line
- Regression test: `tests/Feature/MyTel/Design/FifthReadingTest.php` (the rule leaves a button out; the way to the guide is drawn as a button)
- Status: **Resolved** (2026-12-12: measured on the sample; then seen on the official installation after its update to the image of `618321c`, in a second capture with a temporary account: the button reads as a button in Persian and in English, in both themes, at 1366 and at 390)

## DEF-042 — The action of a tile of the device page was cut in Persian

- Severity: P3
- Priority: 3
- Component: Console / design (the page of a device)
- Environment: the confirmation capture of the merged tree of the fourth design pass (`010bfb1`): Persian, both themes, at 1366 and at 390; 16 shots
- Expected: the name of the action of the tile of the share page is read whole
- Actual: "لینک اشتراک‌گذاری جد…": the last word was cut with an ellipsis, at both widths. In English the name fits
- Root cause: the fourth pass (`b053ff5`) made the line give with `text-overflow: ellipsis` and `white-space: nowrap`, to end a line that ran over the edge of the tile; the name is longer in Persian than the room the tile leaves it
- Proposed solution: applied in `d4603b6`: the line wraps instead (`overflow-wrap: break-word`, no ellipsis and no single line forced), and each tile of the row takes the height of its column, so the three keep one height when one of them grows a line
- Regression test: `FifthReadingTest` (the action of a tile wraps and is never cut; the tiles keep one height)
- Status: **Resolved** (2026-12-12: seen at 1366 and at 390 in Persian on a development sample: the name on two lines, whole, and the three tiles of one height)

## DEF-043 — The copy of the image to Docker Hub could not be started

- Severity: P2
- Priority: 2
- Component: Release / publication
- Environment: the workstation, 2026-12-12 at 21:43 UTC+03:30 and again at 21:47, for the merge of the fourth design pass (`010bfb1`). The runs on GitHub were read the day before
- Expected: `gh workflow run image --ref main -f commercial_registry=true` starts the manual job that copies the published image to the commercial registry, as it did on 2026-12-11 (runs 48825489280 and 48863689701, started by the project account)
- Actual: `HTTP 403: Resource not accessible by personal access token`, with the answer header `X-Accepted-GitHub-Permissions: actions=write`; the same answer from the login of the GitHub client of the machine. The tag `main` on Docker Hub therefore still holds the image of `e87467f`, while the default branch is at `618321c`
- Root cause: external. Neither token on the machine had the permission Actions: write for the repository on 2026-12-12; the project token had it on 2026-12-11. A token changed, or its permissions were taken back, between the two days; nothing in the repository did
- Proposed solution: the owner gives the permission Actions: read and write to the fine-grained token of the project account for this repository, or starts the workflow by hand (Actions, `image`, Run workflow, `commercial_registry` on). Not done from the workstation: a push of the image built there would put one architecture under a tag that holds two
- Regression test: the manual job runs and its copy reads without a credential on Docker Hub
- Status: **Resolved** (2026-12-13: the owner gave the permission to the token of the project account. With it the job started at once, from `e9e25d1` (run 49041364454), and the tag `main` holds that image since 23:40 UTC of 2026-12-12: the manifest list `sha256:60796b2e0d4df2f7c361528bdaf1ee628a028ecbba618f667e551f0592751176`, linux/amd64 and linux/arm64, read without a credential from the workstation, and the label of the revision of both architectures names `e9e25d1d938974118d9c3f70b0128e720c647782`. The last refusal, on the morning of 2026-12-13, was a command run as the other account of the machine, the login of the GitHub client, which has no such permission: the job is started as the project account. Not done: a pull and a test of that image on the installation of the owner, which runs the image built on the workstation from the same product code)

## DEF-044 — Three fields of the single sign-on tab shared one name

- Severity: P3
- Priority: 3
- Component: Console / design (the settings, the tab of the single sign-on)
- Environment: the shots of the sixth pass on the development sample with demonstration rows, 2026-12-12: the settings tabs in the three variants that were read (Persian light and dark, English light)
- Expected: each field has the name of its own above it and its help under it
- Actual: the three fields of the block "Advanced" stood under that one name; the help of a field ("Scopes requested from the provider.") read as the name of the field under it, and the field of the button label carried the sentence "Label for the login-page button." as the description of the address below it
- Root cause: `settings-page.blade.php` drew the block as one group: a name, then three inputs each followed by its help
- Proposed solution: applied in `5c400c4` (merged as `8ea4d09`): the group keeps its name as a heading, and each field has a name tied to it by `for` and `id`. The two sentences that became names lost their full stop; one key was added (`browser_facing_provider_url`) and the long sentence of the address is its help now
- Regression test: `tests/Feature/MyTel/Design/SeventhReadingTest.php` (the names in English and in Persian)
- Status: **Resolved** (2026-12-13: seen on a development sample in both languages, light and dark, at 1366 and at 390; and on the official installation after its update to the image of `8ea4d09`)

## DEF-045 — The button of a presence maintenance window came out on two lines

- Severity: P3
- Priority: 3
- Component: Console / design (the settings, the tab of the notifications)
- Environment: the same shots, both languages and both themes at 1366
- Expected: "Snooze alerts" on one line, in a button as tall as the fields beside it
- Actual: the name on two lines, in a button about 60 px tall against 44 px for the fields
- Root cause: the row was a grid of twelfths and the button had two of them, about 81 px inside the card; its name needs about 95
- Proposed solution: applied in `5c400c4`: the row is a flex row (`.rd-fitrow`); the fields share the line, the button keeps one line, and on a narrow card it goes under the fields as one piece
- Regression test: `SeventhReadingTest` (the row and the button in the markup; the rule of the button in the theme)
- Status: **Resolved** (2026-12-13: seen on a development sample in both languages, light and dark, at 1366 and at 390; and on the official installation)

## DEF-046 — The list of the API tokens was squeezed and its values broke inside themselves

- Severity: P3
- Priority: 3
- Component: Console / design (the settings, the tab of the security)
- Environment: the same shots, both languages and both themes at 1366
- Expected: the start of a token, the name of its creator and its date each on one line
- Actual: the list had 593 px for six columns: the start of a token broke between its letters (an ellipsis alone on a line in English, a line that began with the ellipsis in Persian), "demo-admin" broke at its hyphen and the date at its own
- Root cause: the list stood in the column of seven twelfths that holds the form above it; and the second line of a list cell may wrap by design
- Proposed solution: applied in `5c400c4`: the list takes the whole width of the page (1032 px at 1366 with the sidebar open, measured); the start of a token is one line cut short as a whole (`.rd-one-line`), and the cells of the creator and of the date keep one line
- Regression test: `SeventhReadingTest` (the place of the list on the page; the markup of the three cells)
- Status: **Resolved** (2026-12-13: measured on the development sample with demonstration rows in both languages: the list equals its box, each head on one line; seen in both themes; and seen in its empty state on the official installation)

## DEF-047 — The list of the devices was wider than its box on a laptop screen

- Severity: P3
- Priority: 3
- Component: Console / design (the list of the devices)
- Environment: the same shots, English at 1366 with the sidebar open
- Expected: the last head of the list stands as far from the edge of the card as in the other lists (20 px)
- Actual: the list was 20 px wider than its box, and the head "Action" stood 8 px from the edge, the amount changing with the values of the rows
- Root cause: ten columns at the least room each needs came to 1052 px in a box of 1032 px; below 1160 px of the box the cells of every list take 8 px of air on each side
- Proposed solution: applied in `5c400c4`: below 1160 px of its box, this one list takes 6 px on each side (the list with a column of check boxes is the devices list alone). Measured after: 1032 in 1032, in English and in Persian. With values longer than those of the demonstration rows the list still scrolls inside its box, as before
- Regression test: `SeventhReadingTest` (the rule of the theme)
- Status: **Resolved** (2026-12-13: measured and seen on the development sample with demonstration rows, in both languages; and in its empty state on the official installation)

## DEF-048 — "Accessed from" stood against the note of a group

- Severity: P3
- Priority: 3
- Component: Console / design (the dialogs of the device groups)
- Environment: the shots of the sixth pass, English light at 1366: the dialogs of a device group, add and edit
- Expected: the room between two fields is the same everywhere in the dialog (31 px under the name)
- Actual: 7 px between the note and the label under it
- Root cause: the note was the last field of a group of devices (a bottom margin of none) and of "Accessed from" followed it for both kinds of group
- Proposed solution: applied in `5c400c4`: the note keeps the margin of every field
- Regression test: `SeventhReadingTest` (the room under the note, for a device group and for a user group)
- Status: **Resolved** (2026-12-13: seen on a development sample in both languages, light and dark; and on the official installation)

## DEF-049 — The code of the two-factor setup began inside the card

- Severity: P3
- Priority: 3
- Component: Console / design (the page of the two factors, the setup)
- Environment: the shots of the sixth pass, English light at 1366
- Expected: the code stands on the padding of the card, as the sentence above it and the box of the key beside it
- Actual: centred in its column, it began 30 px to the right of both
- Root cause: the column of the code was centred (`text-center`) in a row whose other column is flush with the card
- Proposed solution: applied in `5c400c4`: the column starts at the padding of the card
- Regression test: `SeventhReadingTest` (the column of the code)
- Status: **Resolved** (2026-12-13: seen on a development sample in both languages, light and dark, at 1366 and at 390)

## DEF-050 — The control of a restore from a file spoke the language of the browser

- Severity: P3
- Priority: 3
- Component: Console / design (the settings, the tab of the backups)
- Environment: the shots of the sixth pass, Persian light and dark at 1366
- Expected: the control reads in the language of the page
- Actual: "Choose File" and "No file chosen", in English, among Persian labels: it was the file control of the browser
- Root cause: a plain input of a file (`backup-manager.blade.php`); the picker of the theme (`rd-filepick`) existed for the dialog of the client downloads alone
- Proposed solution: applied in `5c400c4`: the picker of the theme, with its button and the name of the file the component holds; the control itself stays behind it and is still what Livewire listens to
- Regression test: `SeventhReadingTest` (the picker and its words in English and in Persian)
- Status: **Resolved** (2026-12-13: seen on a development sample in both languages, light and dark, at 1366 and at 390; and on the official installation)

## DEF-051 — The ID of a device was drawn like a placeholder in the dialog that edits it

- Severity: P3
- Priority: 3
- Component: Console / design (the dialog of a device, add and edit)
- Environment: the shots of the sixth pass, English light at 1366
- Expected: the ID reads as text: it is the one line of the dialog that says which device is edited
- Actual: drawn like a placeholder, at 2.35:1 (text `rgb(143,161,181)` on `rgb(238,242,247)`)
- Root cause: the field is switched off while a device is edited, and the theme draws a field that is switched off in the colour of what cannot be used
- Proposed solution: applied in `5c400c4`: read-only instead of switched off, in the face of a code; the value is the one the component holds, and it does not change an existing device
- Regression test: `SeventhReadingTest` (read-only and not switched off while a device is edited; neither while one is added)
- Status: **Resolved** (2026-12-13: seen on a development sample in both languages at 1366 and at 390)

## DEF-052 — The menu of the sidebar rested through the middle of an entry

- Severity: P3
- Priority: 3
- Component: Console / design (the menu of the sidebar)
- Environment: the shots of the sixth pass, English light at 1366 by 768: every page of the settings
- Expected: where the menu comes to rest, the entry at its top is whole
- Actual: the menu (22 lines, 993 px, in a box of 614 px) was scrolled to its end or to its current entry, and "Support cases" stood sliced in half under the brand, half faded. The same state in Persian, on every window lower than about 1050 px
- Root cause: the scroll of the shell puts the current entry 300 px from the top and the browser stops the scroll where the content ends; neither is the edge of an entry. Measured: Chromium does not snap a scroll made by a script, and its end of the scroll is wherever the content stops
- Proposed solution: applied in `5c400c4`: each line is a place to rest (`scroll-snap-type: y proximity`, measured in Chromium: 138, 225 and 181 after three turns of the wheel, each on an edge); the script of the shell puts the scroll it makes itself on the edge below, and gives the list the room under its last line that puts the end of the scroll on an edge. The shade at the top of a scrolled menu is shorter, so that it ends above the label of a whole entry
- Regression test: `SeventhReadingTest` (the rules of the theme and the two functions of the shell)
- Status: **Resolved** (2026-12-13: measured and seen on a development sample in both languages, at 768, at 1100 and at 1200 of height, and in the drawer of a phone; seen on the official installation. Not verified: the snap of a scroll made by hand in Firefox and in Safari, where only the script's part is known to run)

## DEF-053 — A reset link that is no good painted the field of the username in the red of an error

- Severity: P3
- Priority: 3
- Component: Console / sign-in (the card after a link of the password reset)
- Environment: the mail pages of the seventh pass, four variants at 1366 by 768
- Expected: a message about the link marks no field; the field of the username is as it was
- Actual: the field was empty and untouched, and stood in the red of a field in error, under a banner about the link
- Root cause: `PasswordResetController` filed the message under the key `username`, and the card gives the mark of an error to the field whose key has one
- Proposed solution: applied in `c65422d`: the message is filed under a key of its own (`reset_link`), for the link that is invalid, the link that was used and the case without a relay
- Regression test: `EighthReadingTest` (the key of the session, and the card that follows the redirect)
- Status: **Resolved** (2026-12-13: seen on a development sample in both languages and in both themes, and on the installation through its own address of a false link)

## DEF-054 — "Request a new one" was the end of a sentence, not a link

- Severity: P3
- Priority: 3
- Component: Console / sign-in and mail (the message of an invalid link)
- Environment: the same pages
- Expected: the words that ask for the action can be pressed, and go to the form that asks for a link
- Actual: "That reset link is invalid or has expired. Request a new one." stood as plain text in the colour and the weight of the message
- Root cause: the call to action was the second sentence of one string in fifteen languages
- Proposed solution: applied in `c65422d`: the string is split where its sentence always was; the second part (`reset_request_new`) is a link to the request form, drawn in all fifteen languages from the words each already had. Where no relay can deliver the link, no link is offered
- Regression test: `EighthReadingTest` (the link on the card; the two parts in every catalog)
- Status: **Resolved** (2026-12-13: seen on a development sample with the mail setting on, in both languages; on the installation, which has no relay, the card offers none, as before)

## DEF-055 — Three marks that point with the flow were not mirrored in Persian

- Severity: P4
- Priority: 4
- Component: Console / right-to-left (the icons of the theme)
- Environment: the mail pages and the dialogs, Persian
- Expected: a mark that shows a movement points the way the page is read
- Actual: the mail with its lines of speed kept its lines on the left, as in English: a movement to the right on a page read from right to left
- Root cause: the list of the mirrored icons in `mytel-rtl.css` named the arrows and not the mail
- Proposed solution: applied in `c65422d`: `ri-mail-send-line`, `ri-logout-box-line` and `ri-user-follow-line` join the list
- Regression test: `EighthReadingTest` (the rule of the sheet)
- Status: **Resolved** (2026-12-13: seen on a development sample, the button of the request form and the button of an invitation in Persian)

## DEF-056 — The two cards of the security tab ended at two places

- Severity: P4
- Priority: 4
- Component: Console / settings (the security tab)
- Environment: the settings pages of the seventh pass, 1366 by 768
- Expected: the cards of one tab are a stack of one width
- Actual: the card of the two factors ended at 892 px and the list of the tokens under it at 1330 px: the first had seven twelfths of the row with the last five empty
- Root cause: the list was given the whole width in the seventh pass and the card above it kept the column of a form
- Proposed solution: applied in `c65422d`: the card of the two factors takes the whole width too
- Regression test: `EighthReadingTest`, and the seventh reading follows the wider card
- Status: **Resolved** (2026-12-13: seen on a development sample in both languages and in both themes)

## DEF-057 — The two columns of the backups tab did not step with each other

- Severity: P4
- Priority: 4
- Component: Console / settings (the backups tab)
- Environment: the settings pages of the seventh pass, 1366 by 768
- Expected: the cards of the first row end together and the cards of the second begin together
- Actual: the card of the backups ended 8 px lower than the card of the schedule, and the restore form began 8 px lower than the off-site copy
- Root cause: two columns of stacked cards, each card the height of its own content; the two settings share one form, so the rows could not be made in the markup
- Proposed solution: applied in `c65422d`: from lg up the row takes the lines of a grid and each column shares them (`rd-stepcols`). Measured before: the first cards end at 528.3 and at 520.6 px; after, the two cards of each row end on one line in the shot. A browser without lines of a grid keeps the two columns
- Regression test: `EighthReadingTest` (the markup and the rules)
- Status: **Resolved** (2026-12-13: measured and seen on a development sample. Not verified: a browser without the lines of a grid, which keeps the look of before)

## DEF-058 — The chip of the account stood 10 px past the edge of the content

- Severity: P4
- Priority: 4
- Component: Console / shell (the top bar)
- Environment: every page with a top bar at 1366 by 768
- Expected: the last control of the bar ends where the head of the page and the cards end
- Actual: the chip ended at 1342 px and the content at 1332 px; on the start side the button of the menu stood within 3 px
- Root cause: the bar kept 24 px at its end and the content 34 (the line of the page and the gutter of its column)
- Proposed solution: applied in `c65422d`: the bar keeps the room of the line at its end too
- Regression test: `EighthReadingTest` (the rule)
- Status: **Resolved** (2026-12-13: measured on a development sample in both languages before, seen in the shots after)

## DEF-059 — A piece of code was not a chip that could be seen in the dark theme

- Severity: P4
- Priority: 4
- Component: Console / theme (the chip of code)
- Environment: the security tab, English dark
- Expected: the padding of the chip reads as the padding of a chip
- Actual: "( /api/v1/… ). … See docs/admin-api.md ." read as spaces set inside a bracket and before a full stop
- Root cause: the ground of the chip in the dark theme is the colour of the card it stands on
- Proposed solution: applied in `c65422d`: in the dark theme a piece of code takes a little light
- Regression test: `EighthReadingTest` (the rule)
- Status: **Resolved** (2026-12-13: seen on a development sample and on the installation, English dark)

## DEF-060 — In Persian the column "in force on" carried the word of the tag "enforced"

- Severity: P4
- Priority: 4
- Component: Console / localization (the list of the strategies)
- Environment: the strategies page, Persian dark
- Expected: two things of one row that mean different things are not named with one word
- Actual: the row had the tag «لازم‌الاجرا» beside its name, and the cell of the column «لازم‌الاجرا بر» showed a dash
- Root cause: two strings translated with the same word: "Enforced" and "In force on"
- Proposed solution: applied in `c65422d`: the column reads «اعمال‌شده روی»
- Regression test: `EighthReadingTest` (the two strings in Persian)
- Status: **Resolved** (2026-12-13: the strings read in the test; not seen on a page with a strategy)

## DEF-061 — The colour control of a tag was the raw control of the browser

- Severity: P3
- Priority: 3
- Component: Console / address books (the dialog of a tag)
- Environment: the dialogs of the seventh pass, English dark
- Expected: the field that takes any other colour is one of the swatches
- Actual: a wide blue pill in a bordered box of its own stood at the head of eight round swatches, and drew the colour of the first of them a second time
- Root cause: `<input type="color">` with the class of a field and a width of its own
- Proposed solution: applied in `c65422d`: the field is inside the last round swatch, in a ring of every colour; a colour that is not of the palette is marked on that swatch
- Regression test: `EighthReadingTest` (the order of the swatches and the field, the mark of a colour of its own); `PickersAndDecisionsTest` keeps its counts
- Status: **Resolved** (2026-12-13: seen on a development sample, English dark. Not verified: the picker of the system that the swatch opens, on a device)

## DEF-062 — The groups of an invitation were a list of bare lines

- Severity: P3
- Priority: 3
- Component: Console / users (the dialog of an invitation)
- Environment: the dialogs of the seventh pass, English dark and Persian light
- Expected: it can be seen whether the groups are given or to be picked
- Actual: two names as plain lines in an empty box; in Persian their boxes were outside the box of the list
- Root cause: a `<select multiple>` of the browser, which draws its options as lines until one is chosen
- Proposed solution: applied in `c65422d`: a box of check boxes, as in the form of a user, for the groups of users and of devices
- Regression test: `EighthReadingTest` (the markup)
- Status: **Resolved** (2026-12-13: seen on a development sample and on the installation, in both languages)

## DEF-063 — A deletion was confirmed with the button of every safe action

- Severity: P3
- Priority: 3
- Component: Console / dialogs (the one confirmation)
- Environment: the dialogs and the phone states of the seventh pass, four variants
- Expected: a confirmation of a deletion is drawn as one, and unlike a save
- Actual: the deletion of a user was asked under "Please confirm" with an orange "Confirm", while the dialogs that delete a device name the action and offer a red "Delete"
- Root cause: the shared dialog had one state, and the dialog of a device was made apart
- Proposed solution: applied in `c65422d`: a button that destroys something carries `data-rd-confirm="delete"`; the shared dialog then names the action in its title and offers a red "Delete". The 29 buttons of the 14 lists that delete carry it
- Regression test: `EighthReadingTest` (the dialog, the buttons of the users list, and a sweep of every list)
- Status: **Resolved** (2026-12-13: seen on a development sample, Persian dark. Not verified: the dialog after a click on the installation, which has no row to delete; the three questions that remove something from a book keep the plain state)

## DEF-064 — The widest dialog cut the name of the brand in the side menu in two

- Severity: P4
- Priority: 4
- Component: Console / theme (the widest dialogs)
- Environment: the dialogs of the seventh pass, Persian dark at 1366 by 768: the dialog of a role
- Expected: a dialog does not slice a word of the menu under it
- Actual: the dialog (1140 px) was centred on the whole window and its edge fell inside the lock-up: the mark and one word were seen, the other was under the dialog
- Root cause: the dialog takes the width of the window, the menu included
- Proposed solution: applied in `c65422d`: from 1280 px up, with the menu open, the widest dialog is centred on the part of the window beside the menu
- Regression test: `EighthReadingTest` (the rule)
- Status: **Resolved** (2026-12-13: seen on a development sample, Persian dark, at 1366. Not verified: a condensed menu, where the dialog stays clear of the bar by its own width)

## DEF-065 — The mark of the RustDesk button stood at the end of its name

- Severity: P4
- Priority: 4
- Component: Console / right-to-left (the head of a device)
- Environment: the page of a device, Persian dark
- Expected: a mark stands at the start of the name of its button, as on the buttons beside it
- Actual: the name of this button is Latin in every language, and as one run of text the mark stood after it
- Root cause: the order of a mark and its name was left to the algorithm of the two directions; it holds while the name is Persian
- Proposed solution: applied in `c65422d`: the button is a box in the direction of the page. A scan of every button and link that begins with a mark found no other whose Persian name is Latin
- Regression test: `EighthReadingTest` (the markup)
- Status: **Resolved** (2026-12-13: seen on a development sample, Persian dark)

## DEF-066 — A name stood over the tags of an entry where the book had none

- Severity: P4
- Priority: 4
- Component: Console / address books (the dialog of an entry)
- Environment: the dialogs of the seventh pass, Persian light
- Expected: no name of a field stands without its control
- Actual: "Tags" and under it only the sentence that says the book has no tag
- Root cause: the name was written before the list, apart from its case of emptiness
- Proposed solution: applied in `c65422d`: the name is written only where there is a tag to choose
- Regression test: `EighthReadingTest` (the markup)
- Status: **Resolved** (2026-12-13: seen on a development sample and on the installation, Persian light)

## DEF-067 — The names of the columns of a compliance broke on a phone

- Severity: P4
- Priority: 4
- Component: Console / strategies (the dialog of the compliance)
- Environment: the phone states of the seventh pass, Persian light at 390
- Expected: a name of a column keeps one line, or the table scrolls in its box
- Actual: «آخرین بار» stood on two lines above four names on one, and the last name stood on the edge of the table
- Root cause: five columns in 339 px, and the names allowed to break
- Proposed solution: applied in `c65422d`: the names keep one line (`rd-nowrap-head`); the table then scrolls in its box
- Regression test: `EighthReadingTest` (the class and the rule)
- Status: **Resolved** (2026-12-13: seen on a development sample, Persian light at 390, with a strategy made for it. Not seen on the installation, which has no strategy)

## DEF-068 — The switch of a strategy hung below its title on a phone

- Severity: P4
- Priority: 4
- Component: Console / strategies (the card of a phone)
- Environment: the phone states of the seventh pass, Persian light at 390
- Expected: the switch stands in the middle of the title and the note beside it
- Actual: its middle was 17 to 19 px lower than theirs: it began on the line of the note
- Root cause: the label around the track keeps a padding for the finger, and the row sets its children from the top
- Proposed solution: applied in `c65422d`: the padding is taken out of the place of the label and the label stands in the middle of the row
- Regression test: `EighthReadingTest` (the markup)
- Status: **Resolved** (2026-12-13: seen on a development sample, Persian light at 390)

## DEF-069 — The box that clears a search stood glued to a query in Latin letters

- Severity: P3
- Priority: 3
- Component: Console / right-to-left (the field of a search)
- Environment: the after-states of the seventh pass, Persian light at 1366 and at 390
- Expected: the box that clears the field stands at the end of the field, apart from what was typed
- Actual: "×zzzz-no-device" read as one string at the far end of the field from its icon
- Root cause: the field took the direction of its first strong letter like a note; a query in Latin letters went to the other end, where the page draws the box that clears
- Proposed solution: applied in `c65422d`: a search keeps the direction of the page
- Regression test: `EighthReadingTest` (the rule of the sheet)
- Status: **Resolved** (2026-12-13: seen on a development sample, Persian light at 1366 and at 390)

## DEF-070 — The card of an address book put its chip and its buttons at the start on a phone

- Severity: P4
- Priority: 4
- Component: Console / address books (the card of a book)
- Environment: the phone states of the seventh pass, Persian light at 390
- Expected: the chip of the status and the row of actions stand at the end of the card, as on the cards of the other lists
- Actual: the chip stood beside the title at the start, and the two buttons at the start with the rest of the row empty
- Root cause: the actions wrap under the title on a phone, and a line that holds one thing puts it at the start
- Proposed solution: applied in `c65422d`: the block of the title takes the line on a phone, its chip goes to the end of it, and the buttons keep themselves at the end
- Regression test: `EighthReadingTest` (the markup and the rules)
- Status: **Resolved** (2026-12-13: seen on a development sample, Persian light at 390)

## DEF-071 — The chip of a book was laid out from the left with a name in Latin letters

- Severity: P4
- Priority: 4
- Component: Console / devices (the card of the address books of a device)
- Environment: the phone states of the seventh pass, Persian light at 390
- Expected: the mark of a chip and its button that removes stand where the page starts and where it ends, whatever the script of its name
- Actual: with "Support queue" the mark stood at the left end and the button at the right; with a name in Persian, the other way round
- Root cause: the three parts of the chip are one run of text, and the glyphs of the marks count as left-to-right letters: with a name in Latin letters the whole run reads from the left
- Proposed solution: applied in `c65422d`: the chip is a box in the direction of the page, and the name an island of its own
- Regression test: `EighthReadingTest` (the markup)
- Status: **Resolved** (2026-12-13: seen on a development sample, Persian light at 390)

## DEF-072 — The apostrophe was written two ways in the English strings

- Severity: P4
- Priority: 4
- Component: Console / localization (the English catalog)
- Environment: the settings pages of the seventh pass, English dark
- Expected: one form in one language
- Actual: two sentences of the catalog carried the curved form among hundreds that carry the straight one (the rest of what the reader saw as curved is the straight form drawn small)
- Root cause: two strings typed apart from the others
- Proposed solution: applied in `c65422d`: the two take the straight form; the generated strings of the browser client follow their source
- Regression test: `EighthReadingTest` (no curved apostrophe in the English catalog); `lang:check` sees the strings of the browser client in date
- Status: **Resolved** (2026-12-13: read in the files and in the run of the suite)

## DEF-073 — The hint of a search field was cut where it did not fit its field

- Severity: P3
- Priority: 3
- Component: Console / every list with a search field (the shell script)
- Environment: the states of a phone of the seventh pass, Persian light; measured again on a development sample for the fix, at 390 px and at 1366 px
- Expected: a hint a person can read whole, on every page, at every width and in every language
- Actual: the hint lists what the search reads, and where the search shares its line with another control the browser ended it with an ellipsis in the middle of a word: on the page of the devices at 390 px in both languages (276 px of text in a field with 137), on one page of the logs in each language at 390 px, in the dialog that assigns devices at 390 px in Persian, and on the page of the devices at 1366 px in Persian too (276 px in 213)
- Root cause: a placeholder is one line and cannot wrap, and nothing measured it against its field. The tools of the audit measure text elements, not the hint of a field, so no measurement saw it: the reader of the phone states did, and it was left as a note for the owner (item 19 of the design review, since gone from the list)
- Proposed solution: applied in `106c7ea`: the shell script measures the whole hint against the room of the field and stands the short word of the page in where it does not fit; where it fits, the whole hint stays. The word is `common.search_short`, in the fifteen languages, on the root of the page as `data-rd-search-short`. The hint is measured again when a re-render brings the placeholder anew, when a dialog opens, when the width changes and when the face of the page has loaded
- Regression test: `NinthFixTest` (the word on the root in the two required languages; the word in every catalog, one word with an ellipsis; every field with a hint is of the type the script asks for; the parts of the script)
- Status: **Resolved** (2026-12-13: measured on a development sample at 390 px and at 1366 px, in four variants, on fourteen pages and in the dialog that assigns devices: the short word on five fields, the whole hint on every other, each kept after a query was typed; seen in the shots. Read again on the installation after its update to `72cb07a`: the hint of 52 fields on 13 pages, in four variants, the short word on the same five fields and none cut)

## DEF-074 — The advice for the administrator password named a generator whose result the policy refuses

- Severity: P2
- Priority: 2
- Component: Documentation / the Docker way of the README and the example settings file
- Environment: a fresh stack of the image under `main` (revision `72cb07a`), started by hand as the README writes it, on a development machine
- Expected: a reader who follows the Docker way gets an administrator and can sign in
- Actual: the README (from `9f837ba` on) and, before that, the comment of `docker/.env.example` told the reader to make the administrator password with `openssl rand -hex 16`. Its result is 32 characters of lower-case letters and digits. The first start refuses a password without an upper-case letter, and says so only in the log of the container: the stack came up healthy, the log read "No administrator was created: MYTEL_REMOTE_ADMIN_PASSWORD does not satisfy the password policy (at least 12 characters with upper- and lower-case letters and a number)", and the installation had 0 accounts, so nobody could sign in
- Root cause: the policy was stated next to a generator that was never checked against it. The policy is `PasswordRules` (twelve or more characters, upper- and lower-case letters, a number), and the seeder of the first start applies it. The Docker test that stood behind the README used a password from a private file, not one made the way the page advised
- Proposed solution: applied on 2026-12-13. Both places give a line whose result always has ten lower-case letters, three upper-case letters and three numbers. The README says when an administrator is made (only while none exists, and only from a password that fits) and what to do after a refusal: a fitting password in the file and one more `docker compose up -d`. Run for real: in the stack that had been refused, exactly that created the administrator
- Regression test: none in the suite, as the change is documentation. Run instead: 300 of 300 passwords of the new line passed the rule; steps 1 to 4 of the page, with the commands taken from the README file itself, created the administrator and a sign-in in a browser passed; the HTTPS variant of the page, as written and with the name set to `localhost`, answered through HTTPS with the certificate checked against the local authority of the web server, and the plain port answered on the loopback interface only
- Status: **Resolved** (2026-12-13: the README and `docker/.env.example` corrected, and the old line is gone from the page. The example file is copied into the image, so an image built before this change still carries the old advice in that one comment; the Docker way tells the reader to download the file from the default branch, where it is corrected. No code changes, and the image under `main` was not built again for it)

## DEF-075 — Inside a container, the web console followed the customer's port instead of 8080

- Severity: P2
- Priority: 2
- Component: Image / entry point (`docker/entrypoint.sh`)
- Environment: an image built from the working tree of 2026-12-13, while the installation without a container was written. No published image carried it
- Expected: a container of the image answers on 8080 whatever `MYTEL_REMOTE_HTTP_PORT` says, because the port of the customer is mapped onto 8080 from the host
- Actual: the first form of the work on the installation without a container made nginx take its port from `MYTEL_REMOTE_HTTP_PORT` in a container too. With that setting at another value than 8080, the port the container publishes had no listener. Found by the regression of the Docker way, run with an image built from the working tree
- Root cause: without a container nginx must listen on the customer's port itself, and that was made the rule for both ways
- Proposed solution: applied on 2026-12-13, before anything was committed: the entry point keeps 8080 for a container and takes the customer's port only without a container (`CONSOLE_PORT`); the template of nginx listens on that value
- Regression test: none in the suite. Run instead, with the image built from the working tree after the change: containers published on the host ports 8090 and 8088 came up healthy, the readiness endpoint and the sign-in page answered 200, the WebSocket pair of the browser client was switched to the tunnel (101), a sign-in passed in a browser engine, and the console gave the web client the address with port 8080 in both
- Status: **Resolved** (2026-12-13: corrected in the working tree before the first commit of the installation without a container)

## DEF-076 — On a machine without logrotate, nothing turned over the log files

- Severity: P3
- Priority: 2
- Component: Installer without a container (`native/install-native.sh`)
- Environment: fresh machines of Debian 12 and Debian 13 (the cloud images of the maker, x86-64) on a test host
- Expected: the log files of the installation are turned over on every system the guide names
- Actual: the cloud images of Debian carry no logrotate. The installer installed its rule only where logrotate and its folder were present, so on these two machines it printed a warning and installed no rule; `doctor` warned that the log files grow
- Root cause: the rule was written on Ubuntu, where logrotate is always present, while the guide named Debian from the start
- Proposed solution: applied on 2026-12-13 (`a1092d1`): before the rule is installed, a machine that has `apt-get` and no logrotate gets the package with its own package manager, once, and once more after reading its package lists; when that fails, the installer warns and goes on. It is the one package the installer installs into the system, and the guide says so
- Regression test: none in the suite. Run instead, on the two Debian machines, started again from their images: the installation printed "Adding logrotate", the rule is in `/etc/logrotate.d`, the timer of logrotate is active, and `doctor` reports the line as ok
- Status: **Resolved** (2026-12-13)

## DEF-077 — Eight lines still named the old product, and the English fallback of the browser client was behind its source

- Severity: P3
- Priority: 2
- Component: Console / the catalogues of Hungarian and Slovak; browser client / the English fallback
- Environment: `fc22f0a` on GitHub, the `ci` workflow (run 49096492856)
- Expected: after `4e66a4b` every line of every catalogue names the product through its placeholder, the English fallback of the browser client equals its source, and `ci` is green
- Actual: `ci` was red: six console tests and the translation check. Five lines of Hungarian held the old name with a suffix — Hungarian writes "to" the name as one word — which the search for the name as a whole word had not found; three lines of Slovak were not in step with their English lines; and the generated English fallback of the browser client (`webclient/src/i18n-en.json`) had not been written again after its source changed, so it held the old name in three lines. The next `ci` (49102940615, at `413f7c7`) found the rest: one test of the browser client expected the old name in an English line, and the fallback, which keeps the placeholder as the catalogue has it, had nothing to fill it with
- Root cause: the rename looked for the name between word boundaries. A generated file was not regenerated. Two tests compared the messages the browser client receives with the raw catalogue, while the server fills the placeholder before it sends them. And the browser client had no rule for the placeholder: the fallback, a page without messages and the session worker were left with it
- Proposed solution: applied on 2026-12-13 in two steps: `6014813` (the eight lines, the fallback written again, the two tests compare with the catalogue after its placeholder is filled), and the commit that carries this sentence (the browser client fills `:product` with the name the console injected, the name handed to the worker with the table, or a neutral name; the test expects the neutral name)
- Regression test: the two tests changed (`LocaleTest`, `PersianLocaleTest`) and `lang:check`, which fails when the fallback differs from its source. Run in the local runner, on MariaDB and on MySQL: passed; "2522 keys, 15 languages, no drift". In the browser client: a new case of `i18n.test.ts` for `tl` and `tn`; type check and tests passed in a container of Node 24 (78 files, 791 tests, 1 skipped)
- Status: **Resolved** (2026-12-13: on the default branch with the merges that carry this entry; the `ci` run of that tree is the proof, not this line)

## DEF-078 — The two bootstraps read the address of the files of a release differently

- Severity: P3
- Priority: 3
- Component: Installers / the two bootstrap scripts
- Environment: four fresh machines of a test host, installed from a private copy of the folder of the release `v1.0.0`
- Expected: `MYTEL_REMOTE_RELEASES_URL` means the same thing in both bootstraps and in both installers
- Actual: the bootstrap of the Docker way took it as the address of the folder that holds the installer; that of the way without a container, and both installers, took it as the address in place of `…/releases/download` and appended the folder of the version. With one address given to both, one of the two looked in a folder that does not exist (exit code 10)
- Root cause: the variable grew in the Docker way first; the second way was written with the layout of the releases in mind, and nothing compared the two
- Proposed solution: applied on 2026-12-13: the folder of the version is appended in the four places; an address that ends with the folder of the version is taken as it is; and the bootstrap of the Docker way also takes a file from the folder that was given itself when the folder of the version is not there, as it did before
- Regression test: four cases in `installer/tests/30-install.sh` (each bootstrap with the form of the other; a slash at the end). Run: 408, 76 and 322 checks, none failed
- Status: **Resolved** (2026-12-13: in `1.0.1`; the files of the tag `v1.0.0` keep the two readings)

## DEF-079 — The installer could not add the repository of Docker: it named the release by its number

- Severity: P1
- Priority: 1
- Component: Installer (`installer/install.sh`, `pf_ensure_docker`)
- Environment: fresh machines of Ubuntu 22.04 and Debian 13 (x86-64, the cloud images of the maker) on a test host, without Docker, installed from a private copy of the folder of the release `v1.0.0`
- Expected: the one command of the Docker way installs Docker Engine and its Compose plugin on a server that has none, as the README says
- Actual: the installer wrote the repository of Docker with the number of the release as its suite (`Suites: 22.04`, `Suites: 13`). The repository names its suites by code name only (`jammy`, `noble`, `bookworm`, `trixie`): read on 2026-12-13, `…/linux/ubuntu/dists/22.04` and `…/24.04`, and `…/linux/debian/dists/12` and `/13` answer 404, and the four code names 200. The package manager found no `Release` file, and the installer stopped with exit code 10 and a message that spoke of the network. Nothing else was installed. The one command did not work on any server without Docker; on a server that has Docker it did
- Root cause: the suite was taken from `VERSION_ID`. No test reached the step: the unit tests stand in for Docker and never install it, and the end-to-end test runs on an engine that is there. The first installation on a real machine without Docker found it
- Proposed solution: applied on 2026-12-13: the suite is `VERSION_CODENAME`; a system that names none is refused with the reason; the release of that suite is asked for on the repository before anything depends on it (404 names the system, anything else the network); a file written before by this installer under another suite is replaced; a source of the customer's own is left alone
- Regression test: a group of 21 checks in `installer/tests/30-install.sh`, with the package manager and the network stood in for: the four supported systems write their code name; no code name; another system; a release the repository has none for; the repository not reachable; a file written before; a source of the customer's own. Run: 408, 76 and 322 checks, none failed, on Debian 12 and on Ubuntu 24.04. Then on real machines (2026-12-13): fresh machines of Ubuntu 22.04 and Debian 13 that had no Docker, with the installer of `v1.0.1` from a private copy of the folder of that release. On both, the installer added the repository of Docker under the code name of the system, installed Docker Engine and its Compose plugin from `download.docker.com`, and went on to the image (682 s and 659 s in that network). The installation stopped one step later, at the version the image reports (DEF-080)
- Status: **Resolved** (2026-12-13: in `1.0.1`, and run the same day on two machines without Docker, as the line above says; the rest of the installation passed on both once the label of the image read as the installer names a version). The draft release of `v1.0.0` was not published: its tag, its image on the registries and its draft stay as they are

## DEF-080 — The published image names its version with a "v", and the installer refused it

- Severity: P1
- Priority: 1
- Component: Image / the workflow that builds it (`.github/workflows/image.yml`); installer (`image_version` in `installer/lib/deploy.sh`)
- Environment: the tag `v1.0.1` on `94625b6` (the `image` run 49122313735, and its copy to Docker Hub 49122594530); fresh machines of Ubuntu 22.04 and Debian 13 on a test host, with the image pulled from Docker Hub
- Expected: the image that the workflow publishes for a tag is installed by the installer of that tag, on every server
- Actual: the label `org.opencontainers.image.version` of the published image reads `v1.0.1`. The installer compares it with the version it installs, `1.0.1`, and refuses the image with exit code 8: "the image dashsaman/mytel-remote:1.0.1 reports version v1.0.1, not 1.0.1. It was not installed; nothing was changed." So the one command of the Docker way could not work with the files of `v1.0.1` on any server that got as far as the image. With the files of `v1.0.0` the machines that were run on stopped earlier (DEF-079), so this was not seen there. The installation without a container does not read the label and was not affected
- Root cause: `docker/metadata-action` writes the label from the name of the tag, with its "v"; the Dockerfile writes it from `VERSION`, without it. No test read the label of a published image: the unit tests stand in for Docker and write the label themselves, and the end-to-end test builds its own image with `--build-arg VERSION`. The files of a tag were run on real machines only after the image of the tag existed, and the release job attaches the files without reading the image
- Proposed solution: applied on 2026-12-13, on three sides: the workflow writes the label of version the way the installers name a version (the name of the tag without its "v"; the name of the branch on a branch); the installer reads the label without a "v" that stands before the version, so an image with the old form is installed too; and from a tag of a version, before the `release` job attaches anything, it reads the label on the published image of both architectures and fails when it is not the version of the tag
- Regression test: a check in `installer/tests/30-install.sh` (an image whose label has the "v": installed, and the version written is the one of the installer). Run with `1.0.2`: 408, 76 and 324 checks, none failed, on Debian 12 and on Ubuntu 24.04. The step of the release job runs on the next tag. Meanwhile, on the two machines, the published image `dashsaman/mytel-remote:1.0.1` with one label written on top of it (nothing else changed) was installed by the installer of `v1.0.1`: exit code 0 after 20 s and 21 s, and every check after it passed (ready, sign-in, the page after sign-in, `doctor`: all checks passed, with the one warning that no address is set for clients)
- Status: **Resolved** (2026-12-13, on the next tag; the line after this one says what it showed). The tags `v1.0.0` and `v1.0.1` stay as they are, their drafts are not published, and the installer files of those two tags should not be used
- Closed: 2026-12-13, on the tag `v1.0.2` (`cdc1ada`). Its `image` run (49130153869) read the label on the published image before it attached anything: `linux/amd64 1.0.2` and `linux/arm64 1.0.2`. With the files and that image, on four fresh machines of the test host, each in one run: the Docker way installed on Ubuntu 22.04 and on Debian 13, two servers that had no Docker (exit code 0 after 637 s and 589 s), and the way without a container on Ubuntu 24.04 and on Debian 12; every check after the installations passed (`TEST_REPORT.md`)

## DEF-081 — The first job of the release workflow could not read the release: it named no repository

- Severity: P2
- Priority: 1
- Component: Release / the `release` workflow (`.github/workflows/release.yml`, job `check`)
- Environment: the publication of `v1.0.2` on 2026-12-13 (run 49133937909)
- Expected: when a release is published, the workflow reads the release, runs the tests of the tagged commit and attaches `SHA256SUMS`, `build-info.json` and the two SBOMs
- Actual: the first job failed at once ("failed to run git: fatal: not a git repository", exit code 1). The tests were not run and the three files were not attached. The files of the release itself were in place, and this workflow does not touch them
- Root cause: the job has no checkout, and `gh release view TAG` looks for the repository in a checkout when none is named. The workflow had never run: there was no release before
- Proposed solution: applied on 2026-12-13: the job names the repository to the command (`GH_REPO`). The run is made again by hand, on the default branch, with the tag as the input
- Regression test: the command as the job runs it, from a folder that is not a checkout, with `GH_REPO` set: `draft=false published=true`
- Status: **Resolved** (2026-12-13: the run by hand from the default branch, 49135362554, attached `SHA256SUMS`, `build-info.json` and the two SBOMs to `v1.0.2` and verified them; read again from the public addresses with no credential, 13 of 13 checksums holding). The workflow runs on the event of a publication at the next release — and it did: on the publication of `v1.0.3` (2026-12-21, run 50859229908) it ran on the event, its five jobs green, and attached the four files; read again with no credential, 13 of 13 checksums holding (`TEST_REPORT.md`, section 12)

## DEF-082 — A run of the release workflow by hand was blocked by the run that failed before it

- Severity: P3
- Priority: 2
- Component: Release / `scripts/ci/release-attest.sh` (`sibling_runs`); the `attest` job of the workflow
- Environment: read on 2026-12-13 after DEF-081, before the run by hand of `v1.0.2`
- Expected: after a run that failed for a reason since corrected, the run by hand does the whole work again and passes
- Actual: found by reading, not by a run. Before it writes the files, the script waits for the other workflow runs of the commit and fails when one failed. It left out the current run only, so the run that failed before it (49133937909: the same workflow, the same commit) would have stopped the run by hand with "other workflow runs … failed: release". The guide of the workflow asks for exactly that run by hand
- Root cause: the runs of a commit were read as those of every workflow alike. That the workflow would meet its own earlier runs was not thought of, because the workflow had never run
- Proposed solution: applied on 2026-12-13: the runs of this workflow are left out of the list. And the workflow takes itself and its scripts from the ref the run was started on (the default branch when the run is made by hand), while the sources and the image stay those of the tag; without that, a correction of the script could not reach the run by hand for a tag already cut
- Regression test: none in the suite. The filter was run on the real list of the runs of `cdc1ada`, from the workstation: with the old filter it holds `release:failure`, with the new one nothing failed; the run by hand is recorded in the test report
- Status: **Resolved** (2026-12-13, with DEF-081: the same run by hand passed the step that waits for the other runs, with the failed run of the workflow in the list)

## DEF-083 — A retention that is not a number was taken, and the backup was made anyway

- Severity: P3
- Priority: 2
- Component: Operations / `backup --keep` of both tools (`installer/mytel-remote`, `native/cli/mytel-remote`)
- Environment: found on 2026-12-21 by running the tool on real installations of 1.0.2 (Ubuntu 22.04, 24.04 and 26.04 with Docker; Ubuntu 24.04 without)
- Expected: `--keep` takes a whole number from 1 up; anything else is refused with a message, before anything is written
- Actual: with Docker, `--keep abc` and `--keep 1.5` wrote the backup, printed an error of the shell (`[: abc: integer expression expected`) and ended with the exit code 0; `--keep 0` and `--keep -1` were taken silently and kept everything. Without Docker every wrong value wrote the backup first and stopped with an error afterwards. Only the schedule checked the value (DEF-024), and only when old backups were removed
- Root cause: the value was checked where it was used, late, and only on one of the two ways to it
- Proposed solution: applied on 2026-12-21: both parsers check the value right after the options are read, before a backup is made
- Regression test: `installer/tests/30-install.sh`, "a wrong retention or a wrong time is refused before anything happens" and "the tool of the installation without a container"
- Status: **Resolved** (2026-12-21 in the sources; it reaches an installation with the next release)

## DEF-084 — A time of day that is no time of day left two unit files behind

- Severity: P3
- Priority: 2
- Component: Operations / `backup --schedule --daily` (`installer/lib/backup.sh`, `backup_schedule`)
- Environment: found on 2026-12-21 on the machines of DEF-083
- Expected: `--daily 25:00` is refused with a message, and nothing is written
- Actual: the shape of the time was checked only (`[0-9]{1,2}:[0-9]{2}`), the two unit files were written, and systemd then refused the timer: "the timer could not be enabled. See: systemctl status mytel-remote-backup.timer" — and `mytel-remote-backup.service` and `.timer` stayed on the disk as a timer that never runs
- Root cause: the range of the hour and of the minute was not checked, and the failure of the enable kept what was written before it
- Proposed solution: applied on 2026-12-21: the time is checked as a time of day in one place, before any unit file is written; when the enable fails, the two files are removed again and the disk is told, and the message says so
- Regression test: the same group of `installer/tests/30-install.sh`: "a time of day that is no time of day is refused", "so is a minute past 59", "a timer that cannot be enabled ends with an error", "the unit files are gone"
- Status: **Resolved** (2026-12-21 in the sources; it reaches an installation with the next release)

## DEF-085 — `stop` of the installation without a container returned before the services stopped

- Severity: P2
- Priority: 1
- Component: Operations / `mytel-remote-native stop`, `restart` and `restore` (`stop_all`)
- Environment: found on 2026-12-21 on Ubuntu 24.04 without Docker, installation of 1.0.2
- Expected: `stop` returns when every service has ended, and says "stopped" only then
- Actual: `stop` took 0 seconds and printed "MyTel Remote is stopped" while the web server was still stopping and PHP was still running; two seconds later all were gone. A restore stops the services and then moves the data directory: what writes to it at that moment is not waited for
- Root cause: stopping a systemd target only enqueues the stop of its members; `systemctl stop` of the target itself returns at once
- Proposed solution: applied on 2026-12-21: the target is stopped, then every unit by name (which waits), and the state of each is asked before `stop_all` returns
- Regression test: `installer/tests/30-install.sh`, "the tool of the installation without a container": "the target and the seven units are stopped", "the state of each unit is asked once", "the target first"
- Status: **Resolved** (2026-12-21 in the sources; it reaches an installation with the next release)

## DEF-086 — The web server of the installation without a container was "failed" after every stop

- Severity: P3
- Priority: 2
- Component: Installation without a container / `native/systemd/mytel-remote-native-nginx.service`
- Environment: found on 2026-12-21 on Ubuntu 24.04 without Docker, installation of 1.0.2
- Expected: after a stop or a restart `systemctl --failed` lists nothing of the product
- Actual: after every stop the unit of nginx was in the state "failed" (`Main process exited, code=exited, status=131`), and stayed so until the next start or a `systemctl reset-failed`
- Root cause: the service is a pipeline under a shell. On the stop signal (SIGQUIT, nginx's graceful stop) that shell ends with the exit code 128 + 3 instead of dying from the signal, and systemd counts only the signal as a clean stop
- Proposed solution: applied on 2026-12-21: the unit says `SuccessExitStatus=131`
- Regression test: `installer/tests/30-install.sh`: "the unit of the web server counts its stop as a clean one"
- Status: **Resolved** (2026-12-21 in the sources; it reaches an installation with the next release)

## DEF-087 — `logs` of the installation without a container could not show a line

- Severity: P2
- Priority: 1
- Component: Operations / `logs` of both tools
- Environment: found on 2026-12-21 on Ubuntu 24.04 without Docker and on Ubuntu 22.04 with Docker, installations of 1.0.2
- Expected: `logs [SERVICE]` shows the last lines of the log, and `--tail N` (the way the usage of the container engine writes it) sets their number
- Actual: without Docker every `logs` ended at once with `tail: unrecognized option '--tail=200'` and exit code 1, for every service: the command was unusable. With Docker `--tail 50` was refused ("unknown option '--tail' for logs"); only `--tail=50` was taken. After a failed call both tools printed the two lines of an unexpected stop after the message of Docker or of tail
- Root cause: the option of Compose was given to tail unchanged; the number was not read in both of its forms; a failed call was not marked as one that said why
- Proposed solution: applied on 2026-12-21: both tools read `--tail N` and `--tail=N` (and `-n N` without Docker), check that it is a whole number, and give the engine or tail what each takes; the usage names the option; a failed call keeps its exit code and prints its own message only
- Regression test: `installer/tests/30-install.sh`, "logs: the number of lines is written either way" and, in the group of the tool without a container, "the default shows the last 200 lines", "written with a space", "written with an equals sign"
- Status: **Resolved** (2026-12-21 in the sources; it reaches an installation with the next release)

## DEF-088 — Two tests of the console failed by chance

- Severity: P4
- Priority: 3
- Component: Tests / `DeviceDetailTest`, `LogScreensTest`
- Environment: seen on 2026-12-21 in the first whole run on MySQL 8.4 of the tree of the sync to v1.24.2; passed in the three other whole runs
- Expected: a test passes every time the product is right
- Actual: "writes the length of a session in words" looked for `4m` in the whole page, the random state of the Livewire components in their `wire:` attributes included; when that held the letters `4m` (about once in two hundred runs) the test failed
- Root cause: the assertion read the markup, not what the page says
- Proposed solution: applied on 2026-12-21: the attributes of Livewire are removed from the rendered page before the text is looked for
- Regression test: the two tests themselves; each run again on MariaDB on 2026-12-21 (36 and 9 tests passed)
- Status: **Resolved** (2026-12-21)

## DEF-089 — Every usage error of the tool without a container ended with "stopped unexpectedly"

- Severity: P3
- Priority: 2
- Component: Operations / `usage_error` in `native/cli/mytel-remote`
- Environment: found on 2026-12-21 on Ubuntu 24.04 without Docker, installation of 1.0.2
- Expected: a wrong command or a missing value prints its message and "Run with --help for usage."
- Actual: after every such message two more lines followed: "ERROR: stopped unexpectedly (exit code 2) at line 800 of the tool." and "Run it again; if this repeats, report the line above." — an unknown command, a missing version, a missing file, a wrong retention, a wrong service. The tool with Docker printed them not
- Root cause: `usage_error` of this tool did not set the mark that tells the trap at the exit that the failure was said
- Proposed solution: applied on 2026-12-21: the mark is set
- Regression test: `installer/tests/30-install.sh`, the group of the tool without a container: "and without the trailer of an unexpected stop" (twice) and "with the message only"
- Status: **Resolved** (2026-12-21 in the sources; it reaches an installation with the next release)

## DEF-090 — The browser client dialled "localhost" when the console declared no address

- Severity: P1
- Priority: 1
- Component: Web client / `WebClientPageController::wsBase`
- Environment: found on 2026-12-21; an installation of 1.0.2 made without a name, whose console was opened from another machine through a port forward
- Expected: the browser client connects on the address the console was opened with
- Actual: "websocket error before open: ws://localhost:8080/ws/id". The session never opened; what was typed never reached the device
- Root cause: the entry point of the image falls back to `APP_URL=http://localhost:PORT` when neither `MYTEL_REMOTE_DOMAIN` nor `MYTEL_REMOTE_PUBLIC_IPV4` is set, and the page took the WebSocket origin from `APP_URL` whenever it parsed
- Proposed solution: applied on 2026-12-21: a declared loopback address is no address, and the origin comes from the request. Desktop and mobile apps still need an address of their own (DEF-092)
- Regression test: `upstream/cortendesk/tests/Feature/WebClientBootstrapTest.php`, "follows the address the page was opened on when the console declares localhost". Without the fix it fails with `ws://localhost:8080/ws/id`
- Status: **Resolved** (2026-12-21 in the sources; it reaches installations with the next release)

## DEF-091 — `doctor` stopped in the middle of its round when the certificate probe failed

- Severity: P2
- Priority: 2
- Component: Operations / `lib/doctor.sh` of the tool with Docker
- Environment: found on 2026-12-21 on Debian 13, with MariaDB and built-in TLS under a name that did not resolve
- Expected: every check answers, then the summary, exit code 1
- Actual: after "FAILED remote.test does not resolve" the tool ended with "ERROR: stopped unexpectedly (exit code 1) at line 414 of the tool."; the checks after it and the summary never ran
- Root cause: the pipeline of the probe (`openssl s_client | openssl x509 | sed`) stands in an assignment, and under `set -e` with `pipefail` its failure ends the command
- Proposed solution: applied on 2026-12-21: the probe never ends the command. Three reads of the same kind are guarded the same way: the image of a container in `dr_containers`, and `df` and `ss` in the tool without a container
- Regression test: `installer/tests/30-install.sh`, "doctor finishes its round when a check fails": "the certificate is reported", "the round is finished with its summary" and "the memory of the machine is still checked after it". Without the fix the stand-in output ends with the trailer of the unexpected stop
- Status: **Resolved** (2026-12-21 in the sources; it reaches installations with the next release)

## DEF-092 — An installation made without a name told desktop and mobile apps the servers are at 127.0.0.1

- Severity: P1
- Priority: 1
- Component: Installer, both ways
- Environment: found on 2026-12-21 on every installation of the lab made without `--domain` (Ubuntu 22.04, 24.04 and 26.04, Debian 12 and 13)
- Expected: "access by address only" gives the apps the address of the machine
- Actual: the installer with a container had no option for an address at all; its question offered "access by address only" and then wrote no address, so apps were told 127.0.0.1 and only `doctor` said why. The installer without a container had `--public-ipv4` but found nothing by itself
- Proposed solution: applied on 2026-12-21: both installers find the address of the machine on its network (the source address of the default route) when no name and no address are given, show it in the plan, write it as `MYTEL_REMOTE_PUBLIC_IPV4` and accept `--public-ipv4`; when the address is a private one they say that clients from other networks need the public address. `doctor` of both tools names the address it found. On an existing installation only an address that was asked for is written
- Regression test: `installer/tests/30-install.sh`, "the address of the installation when it has no name", "settings: the address apps are told" and "an address given on an existing installation"; the address questions of `doctor` in the group of DEF-091
- Status: **Resolved** (2026-12-21 in the sources; it reaches installations with the next release)

## DEF-093 — The SSO tab told the customer to write a variable of the upstream console

- Severity: P3
- Priority: 3
- Component: Settings / single sign-on; `docker/entrypoint.sh`
- Environment: found on 2026-12-21 in the pass over every page of the console of 1.0.2
- Expected: a page of the product names the settings of the product
- Actual: under the switch for password sign-in the tab showed `CORTENDESK_OIDC_DISABLED=true` as the line to write into `.env`
- Root cause: the view of the console shows the name of its own variable
- Proposed solution: applied on 2026-12-21: the tab names `MYTEL_REMOTE_SSO_DISABLED=true`, and the entry point of the image maps it onto the variable of the console; a `CORTENDESK_OIDC_DISABLED` set directly is still honoured
- Regression test: `upstream/cortendesk/tests/Feature/MyTel/Design/AccountSettingsMarkupTest.php`, "names the switch that turns single sign-on off after the product, in both languages"
- Status: **Resolved** (2026-12-21 in the sources; it reaches installations with the next release)

## DEF-094 — `update --image` with the name the installation already used did nothing, although the registry held another image under it

- Severity: P3
- Priority: 3
- Component: Operations / `switch_image` in `lib/deploy.sh`
- Environment: found on 2026-12-21 on Ubuntu 22.04, moving an installation of the image `main` of the branch to the build that holds the fix of DEF-090
- Expected: the image behind the name is fetched and, when it is not the one running, the installation moves to it
- Actual: "The installation already uses dashsaman/mytel-remote:main." and nothing happened. A name that moves with every build could not be followed with the tool
- Root cause: the comparison was made on the name alone, before anything was fetched
- Proposed solution: applied on 2026-12-21: the name is fetched and the two images are compared by their id. When they differ the installation moves to the new one, and the image that ran is kept by its digest, so that `rollback` returns to it (by its name when it has no digest, as one loaded from a file)
- Regression test: `installer/tests/30-install.sh`, "update to a name that moves: the image behind the name is compared"
- Status: **Resolved** (2026-12-21 in the sources; the tool on an installation is replaced by the next update)

## DEF-095 — `restart` did not bring a changed settings file to the containers

- Severity: P2
- Priority: 2
- Component: Installer / management program (an installation with Docker)
- Environment: every installation made with Docker; seen on a test machine on 2026-12-21, after the address for the desktop and mobile apps was written into the settings file
- Expected: after a setting is changed in the settings file, `restart` makes the console run with it
- Actual: `restart` restarted the containers, which kept the settings they were made with; only `start`, which makes them again, applied the change. The summary of the installer and the doctor both said "restart"
- Root cause: the command ran `docker compose restart`, which does not read the settings file again
- Proposed solution: applied on 2026-12-21: `restart` makes the containers again with the settings as they stand (`up -d --remove-orphans --force-recreate`), after the note about settings exported in the environment of the command
- Regression test: `installer/tests/30-install.sh`, "the whole stack is started in five places: the installer, update and rollback, restore, start and restart" and "and the containers are never merely restarted"; the end-to-end test runs `restart` on a real installation
- Status: **Resolved** (2026-12-21 in the sources, and seen on the tool of the release `1.0.3`: on five fresh machines `restart` after a setting was written makes the container again, and with the one command of the README from the public release the container was made again with the new value — read from the container itself — and with the old one when the setting was taken out; `TEST_REPORT.md`, section 12. The tool on an older installation is replaced by the next update)

## DEF-096 — The browser client on a page without HTTPS showed a black screen when the device sends no H.264

- Severity: P2
- Priority: 2
- Component: Web client / video (the path of a page opened over plain HTTP)
- Environment: a console opened over plain HTTP (an installation with an address and no name), which has no WebCodecs in the browser, and a device that cannot encode H.264; seen on 2026-12-21 with a Linux desktop without hardware encoding, over a real connection from outside the network. The same device over a secure page showed its screen
- Expected: the operator is told why the screen stays black
- Actual: the session connected (the device showed as online, the transport as relay) and the screen stayed black with no word; the device encoded a fresh key frame every second for nothing, for as long as the session lasted
- Root cause: without HTTPS the browser has no WebCodecs, and the client falls back to Media Source, which plays H.264 only. The client advertises that; a device with no H.264 encoder sends another codec anyway, and the client answered every such frame with a request for a fresh key frame
- Proposed solution: applied on 2026-12-21: after four seconds of frames in a codec the page cannot show, the session ends with the reason and what to do (open the console over HTTPS, or use the desktop or mobile app), in the language of the page, and the page does not try a new connection: the first build still did, because the page takes every end of a session that streamed for a dropped line and connects again (the rule of `core/reconnect.ts`); the end is marked as final since. The doctor of both installations says, when there is no name, that the browser client then shows only devices that send H.264 video
- Regression test: `webclient/src/media/mse-video.test.ts` (four tests), `webclient/src/core/reconnect.test.ts` ("not when the worker says the end is final") and `webclient/src/worker/session.worker.test.ts`, "ends the session with the reason when the plain-HTTP path cannot show the device"
- Status: **Resolved** (2026-12-21: seen on real pages against an image built from these sources, with a Linux desktop that has no H.264 encoder: on a plain page the reason stands in the place of the black screen, in English and in Persian, with one connection and no new attempt; on a secure page the same device shows its screen and takes typed text. The committed bundle of the browser client is built again from the sources)

## DEF-097 — A user who may not open a page was sent to the overview without a word

- Severity: P2
- Priority: 2
- Component: Console / shell (the signed-in layout)
- Environment: the interface pass of 2026-12-21, every restricted page for a signed-in user who is not an administrator; seen on a development sample, Persian light at 390×844, with an account without a role opening `/settings`
- Expected: the overview the user is sent to says why they were sent there
- Actual: `/settings` (or any restricted page) opened the overview as if nothing had been asked: no banner, no explanation
- Root cause: `ConsoleCan`, `EnsureAdmin` and `SetTenant` bounce with `->with('denied', __('…'))`, and no Blade view read `session('denied')`
- Proposed solution: applied on 2026-12-21 (`49ca31f`): `resources/views/layouts/app.blade.php` prints `session('denied')` as a warning alert between the head of the page and its content, the way the sign-in page prints `status`
- Regression test: `tests/Feature/MyTel/Design/InterfaceFixesTest.php`, "says why a signed-in user who may not open a page lands on the overview", "prints the reason of every bounce, and nothing when nobody was sent back"
- Status: **Resolved** (2026-12-21: seen on a development sample, Persian light at 390; the alert stands once and is gone on the next load)

## DEF-098 — "Add rule" took a form nobody had filled in, and the same rule again

- Severity: P2
- Priority: 2
- Component: Console / address books (the sharing rules of a shared book)
- Environment: the interface pass of 2026-12-21, phone and desktop; seen on a development sample, Persian light at 390×844
- Expected: the dialog asks who the book is shared with; a subject that already has a rule is not taken a second time; the page says that the rule was added
- Actual: the dialog opened with "Everyone" and "Read" already chosen, the primary button added that rule without a word, and pressing it again added the same rule again
- Root cause: `AddressBookManager` opened the form with `ruleSubjectType = 'everyone'`, whose default passes the validation without a subject; `addRule()` looked for no existing rule for the subject; the closing of the dialog was the only feedback
- Proposed solution: applied on 2026-12-21 (`49ca31f`): the form opens with nothing chosen, so the validation asks for a choice; `addRule()` refuses a second rule for the same user, group or everyone with a message under the field; a banner that dismisses itself says that the rule was added
- Regression test: `InterfaceFixesTest`, "asks for a choice when the form of a sharing rule is submitted untouched", "refuses a second sharing rule for the same subject", "says that a sharing rule was added"
- Status: **Resolved** (2026-12-21: seen on a development sample, Persian light at 390)

## DEF-099 — The device dialog named the levels of its strategy inspector in English on a Persian page

- Severity: P3
- Priority: 3
- Component: Console / devices (the edit dialog; the inspector under the strategy select)
- Environment: the interface pass of 2026-12-21, Persian states; seen on a development sample, Persian light at 390×844
- Expected: the three names of the levels in Persian, beside the other Persian lines of the list
- Actual: `This device`, `Owner`, `Device group` among Persian lines
- Root cause: `Strategy::explainFor()` stored the three labels as English strings and `device-edit-modal.blade.php` printed them as they were
- Proposed solution: applied on 2026-12-21 (`49ca31f`): the model looks the three names up in `labels.php`, as it already did for the default strategy
- Regression test: `InterfaceFixesTest`, "names the levels of the strategy inspector in the language of the page"
- Status: **Resolved** (2026-12-21: seen on a development sample, Persian light at 390)

## DEF-100 — A validation message named its field in English on a Persian page

- Severity: P3
- Priority: 3
- Component: Console / localization (the address books, the strategies, the second step)
- Environment: the interface pass of 2026-12-21: a new or renamed address book, a new tag, a new rule, a new strategy, turning the second step off; Persian states
- Expected: «فیلد نام دفترچه آدرس الزامی است.»
- Actual: «فیلد name الزامی است.», and the same for seven other fields
- Root cause: the third argument of `$this->validate()` in `AddressBookManager`, `StrategyList` and `TwoFactorSettings` held English names set by hand, which cover the names of `validation.php`
- Proposed solution: applied on 2026-12-21 (`49ca31f`): the custom name arrays are dropped, so the validator takes the name of the field from `lang/<code>/validation.php`; the two fields that had no name there got one in both languages
- Regression test: `InterfaceFixesTest`, "names the field of a validation message in the language of the page", "names every field the three forms validate in both catalogs"
- Status: **Resolved** (2026-12-21: seen on a development sample, Persian light at 390)

## DEF-101 — The badge of a console log row wrote the code of the action

- Severity: P3
- Priority: 3
- Component: Console / logs (the console log, the page of a user)
- Environment: the interface pass of 2026-12-21, Persian states
- Expected: the name of the action in the language of the page where the row said `user.create`
- Actual: every row carried a badge with a code (`device.approve`, `user.create`, `settings.update`), in both languages
- Root cause: `console-audit-list.blade.php` and `user-detail.blade.php` printed `$audit->action`; the filter of the same page already looked the name up through `App\Support\Label`
- Proposed solution: applied on 2026-12-21 (`49ca31f`): the badge shows the name the filter uses; the code stays as the hint of the badge
- Regression test: `InterfaceFixesTest`, "names the action of a console log row in the language of the page and keeps a code it does not know"
- Status: **Resolved, in part** (2026-12-21. Not done: the English sentence of the Details column and the rows of the alarm log, which are stored in English — known limit 11 of `DESIGN_REVIEW.md`)

## DEF-102 — The impact review of a strategy was in English on a Persian page

- Severity: P3
- Priority: 3
- Component: Console / strategies (the second step of the editor, after "Review impact")
- Environment: the interface pass of 2026-12-21, Persian states; seen on a development sample, Persian light at 390×844
- Expected: the rows of the review, and their yes and no, in the language of the page
- Actual: the labels `Name`, `Enabled` and the value `No` in English, beside «به»
- Root cause: the table of the review in `strategy-list.blade.php` wrote its rows out of the names of the columns and a literal `'No'`; the sample of affected devices wrote its level out of the code the same way
- Proposed solution: applied on 2026-12-21 (`49ca31f`): the rows take the names of the editor, yes and no come from the catalog, and the level that won is named from `labels.php`
- Regression test: `InterfaceFixesTest`, "shows the impact review of a strategy in the language of the page", "names the level that won for a device of the review as the inspector of a device does"
- Status: **Resolved** (2026-12-21: seen on a development sample, Persian light at 390)

## DEF-103 — The key of the second step read from the right and was typed in reverse

- Severity: P2
- Priority: 2
- Component: Console / account (the setup of two-factor authentication)
- Environment: the interface pass of 2026-12-21, Persian, phone and desktop; measured on a development sample, Persian light at 390×844
- Expected: the groups of the key read from the left, one line after the other, with the short last line under the first group
- Actual: the groups stood flush to the right on five lines and the short last line at the right; a user who reads the block as a Persian paragraph starts at the right and types the groups in reverse, and gets "wrong code"
- Root cause: `#tf-secret` followed the direction of the page, and a run of Latin letters inside a right-to-left paragraph is aligned as that paragraph is
- Proposed solution: applied on 2026-12-21 (`49ca31f`): the key is marked `dir="ltr"` in the view and its sheet makes it an island (`direction: ltr; unicode-bidi: isolate`), as the recovery codes and the one-time token already were; a test holds the two rules
- Regression test: `InterfaceFixesTest`, "sets the key of the second step as a left-to-right island, in the markup and in the sheet", "keeps the recovery codes and the one-time token left to right, as the key now is"
- Status: **Resolved** (2026-12-21: measured on a development sample, Persian light at 390: the five lines start at the left of the block and the last line stands under the first group)

## DEF-104 — Tap targets under 40 px on a phone

- Severity: P3
- Priority: 3
- Component: Console / theme (the phone states of every page)
- Environment: the interface pass of 2026-12-21, 390×844; measured again on a development sample, Persian light at 390×844, and the desktop at 1440×900 in English dark
- Expected: a hit area of at least 40 px for the controls a thumb presses most
- Actual: the box that selects a device 17×17; the identifier and alias links of a row 18 and 17 px high; the lock-up of the brand in the top bar 117×28; the close of a dialog 31×31; the close of the drawer 22 px wide; the items of the menus of the top bar 40 and 38 px
- Root cause: the controls are sized for a pointer; the rules of the theme for a phone enlarge the buttons of the action strip and the menu button, and none of these
- Proposed solution: applied on 2026-12-21 (`49ca31f`), all in the block of the phone of `mytel.css` and with logical properties only: each control of the list got a sheet that stands out around it, so that a tap reaches it from 40 px or more; the desktop measures as before
- Regression test: `InterfaceFixesTest`, "gives the small controls of a phone a hit area of at least 40 px and keeps the desktop as it was", "wraps the box that selects a device in the label that stands around it"
- Status: **Resolved, in part** (2026-12-21: measured on a development sample with a tap at points around each control. Not done: the status chips (38 px), the colour swatches of a tag (32 px), the version button (51×29), "View log" on the page of a device (101×26), and the checkbox of the browser client)

## DEF-105 — The mark of "required" stayed under a field that had been filled

- Severity: P4
- Priority: 4
- Component: Console / users (the form of a user)
- Environment: the interface pass of 2026-12-21, Users, "Add user", on a phone; seen on a development sample, Persian light at 390×844
- Expected: once the username and the password hold a value, their red border and message go away
- Actual: after an empty submit both fields kept the red border and the message while they held a value, until the next submit
- Root cause: the fields were bound with the deferred `wire:model`, so a value typed into them reached the server with the next request only
- Proposed solution: applied on 2026-12-21 (`49ca31f`): the two required fields are bound live on blur, and the errors of a field are withdrawn when it is left with a value in it; a field left empty keeps its mark
- Regression test: `InterfaceFixesTest`, "withdraws the error of a required field of the user form as soon as the field is filled", "binds the two required fields of the user form live on blur"
- Status: **Resolved** (2026-12-21: seen on a development sample, Persian light at 390)

## DEF-106 — The rollback had nothing to go back to after an update from an image without a repository digest

- Severity: P2
- Priority: 2
- Component: Installer / update and rollback (`lib/deploy.sh`)
- Environment: a second reading of the sources of the release 1.0.3 (2026-12-22, a fresh context of the same assistant); the installer tests with a stand-in for Docker
- Expected: after `update --image` from an image built on the machine or loaded from a file, `update --rollback` returns to the image that ran
- Actual: the image that ran was recorded by its first repository digest, which such an image does not have; the record stayed empty, so the rollback found nothing to return to
- Root cause: the code read one form of name only and kept an empty answer as it was
- Proposed solution: applied on 2026-12-22 (`9223417`): the image that ran is kept as `mytel-remote-previous:<the last twelve characters of its id>` before anything changes; when it cannot be tagged, nothing is changed and the message says so. The tool accepts `image tag` for that one name only
- Regression test: `installer/tests/30-install.sh`, "the image that runs is kept under a name of its own", "and that name is kept for the rollback", "when it cannot be kept under a name, nothing is done"; `installer/tests/10-common.sh`, "image tag under the name a rollback finds"
- Status: **Resolved** (2026-12-22: the installer tests with a stand-in for Docker. Not run on a real installation: the machines of the lab were removed on 2026-12-21)

## DEF-107 — The browser client connected again after an end that was final

- Severity: P2
- Priority: 2
- Component: Browser client / session flows (`ui/app.ts`)
- Environment: the same reading; the tests of the browser client
- Expected: a session that ends with a reason marked final (the page cannot show what the device sends) stays ended, with the reason on the screen
- Actual: while a drop or a restart flow was running, the page took the final end as a drop and connected again, and the new session could only end the same way
- Root cause: the event of the session was routed by the flow that was running before the mark was looked at
- Proposed solution: applied on 2026-12-22 (`9223417`): a final end clears the flow and sets the state with its reason; an end that is not final reconnects as before
- Regression test: `ui/app.reconnect.test.ts`, "RdApp: an end that is final during a reconnect flow" (three tests)
- Status: **Resolved** (2026-12-22: unit tests. The first build of DEF-096 was seen on a live page without HTTPS on 2026-12-21; the corrected flow was not seen on a live page)

## DEF-108 — Two lone frames in another codec, far apart, ended a session on a page without HTTPS

- Severity: P3
- Priority: 3
- Component: Browser client / the plain-HTTP video path (`media/mse-video.ts`)
- Environment: the same reading; the tests of the browser client
- Expected: a stall (a slow link, a busy device) is not a stream that the page cannot show
- Actual: the window of four seconds counted frames and not the time between them, and it survived a reset of the stream
- Root cause: the window counted frames in a row and was not cleared by `reset()`
- Proposed solution: applied on 2026-12-22 (`9223417`): a silence of more than a second between two frames starts the window again; a reset forgets it
- Regression test: `media/mse-video.test.ts`, "starts the window again after a stall, so two lone frames far apart do not end the session", "forgets the window when it is reset"
- Status: **Resolved** (2026-12-22: unit tests)

## DEF-109 — An address held back while the device reports none was never sent

- Severity: P3
- Priority: 3
- Component: Browser client / the connection (`core/session.ts`)
- Environment: the same reading; the tests of the browser client
- Expected: a candidate that waits for the address of the device is sent after a moment when no address comes
- Actual: it stayed held for the whole session
- Root cause: the hold was released by the report of an address only
- Proposed solution: applied on 2026-12-22 (`9223417`): one timer of 1.5 seconds from the first held candidate (`HELD_RELEASE_MS`), then it is sent
- Regression test: `core/session.webrtc.test.ts`, "sends a held candidate after a moment when the device reports no address"
- Status: **Resolved** (2026-12-22: unit tests)

## DEF-110 — `stop` said "stopped" while a service was still ending

- Severity: P3
- Priority: 3
- Component: Native installation / the tool (`native/cli/mytel-remote`)
- Environment: the same reading; the installer tests with a stand-in for systemctl
- Expected: after ten seconds a service that is still active, activating, deactivating or reloading is named, and a restore or a rollback does not touch the data
- Actual: the stop waited ten seconds and returned success whatever the state; a restore or a rollback then moved the data directory while something might still write to it
- Root cause: the loop of the wait fell through with the status of its last command
- Proposed solution: applied on 2026-12-22 (`9223417`): `stop_all` warns with the names and returns 1; `stop`, `restart`, `restore` and `rollback` end there, the last two before anything is moved
- Regression test: `installer/tests/30-install.sh`, "a service still ending after ten seconds: the stop does not end well", "and says which one", "stop: the command ends with an error and not with success"
- Status: **Resolved** (2026-12-22: unit tests with a stand-in for systemctl; not run on a real installation)

## DEF-111 — The doctor of the native installation passed its disk check when the free space could not be read

- Severity: P3
- Priority: 3
- Component: Native installation / doctor (`native/cli/mytel-remote`)
- Environment: the same reading
- Expected: a disk that cannot be asked is one failed check
- Actual: the check passed and printed "? MB free for the data"
- Root cause: the check failed only when a number below the limit was read
- Proposed solution: applied on 2026-12-22 (`9223417`): it passes only when a number was read and is at least 1024 MB; otherwise it says that the free space could not be read
- Regression test: none; the doctor of the native installation needs an installation, which the installer tests do not have
- Status: **Resolved** (2026-12-22: read and checked by ShellCheck; not covered by a test at first. Its first form printed the number twice: DEF-114. Since the release 1.0.5 the check is `doctor_disk`, covered by the unit tests)

## DEF-112 — The doctor warned of plain HTTP behind a reverse proxy, and of the address the installer itself writes

- Severity: P3
- Priority: 3
- Component: Installer / doctor (`lib/doctor.sh`); native installation / doctor
- Environment: the same reading
- Expected: the warning about plain HTTP is given when the console is served without HTTPS; an address of the machine's own network, written by the installer for an installation without a name, does not raise a warning on every run
- Actual: with TLS behind a reverse proxy and no name in the settings, the doctor said the console was served over plain HTTP; the address found by the installer raised a warning each time
- Root cause: both looked at the name only, and the address was judged as if an operator had chosen it
- Proposed solution: applied on 2026-12-22 (`9223417`): the warning is given with TLS none only; the private address is a note (it does not count as a warning)
- Regression test: `installer/tests/30-install.sh`, "behind a reverse proxy: no word of plain HTTP", "without TLS and without a name: the limit of plain HTTP is said", "a private address: a note, not a warning"
- Status: **Resolved** (2026-12-22: unit tests for the installer; the doctor of the native installation is not covered by a test)

## DEF-113 — "none" to the question about the address left an address written before in place

- Severity: P3
- Priority: 3
- Component: Installer / the questions (`installer/install.sh`)
- Environment: the same reading
- Expected: on an existing installation, "none" removes the address that an earlier run wrote
- Actual: the plan then showed "none" and the address stayed in the settings
- Root cause: an empty answer was taken for "nothing said"
- Proposed solution: applied on 2026-12-22 (`9223417`): "none" is an answer (`address_is_a_change`), and the plan says that the address is removed
- Regression test: `installer/tests/30-install.sh`, the group "the answer \"none\" to the address is a change for an existing installation" (six checks on what the questions decide; the questions themselves need a terminal)
- Status: **Resolved** (2026-12-22: unit tests; not run on a real machine)

## DEF-114 — The disk line of the doctor printed the number twice

- Severity: P3
- Priority: 3
- Component: Native installation / doctor (`native/cli/mytel-remote`)
- Environment: the round of the release 1.0.4 before its publication, on Ubuntu 24.04 and on Debian 12, in containers with systemd
- Expected: "ok 840429 MB free for the data"
- Actual: "ok 840429 MB free for the data840429"; the verdict of the check was right
- Root cause: the correction of DEF-111 built its line with `${free:-word}` after `${free:+word}`; the first gives the value of the variable when it is set, not nothing
- Proposed solution: applied on 2026-12-22 (release 1.0.5): the check is a function of its own, `doctor_disk`, and the number is printed once
- Regression test: `installer/tests/30-install.sh`, "the disk line of the doctor names the number once", "and not a second time after it", "a disk under the limit fails", "a disk that cannot be asked fails and says so"
- Status: **Resolved** (2026-12-22: unit tests; the release 1.0.4 carries the defect. In the release 1.0.5 the line was seen with the files of the release on both machines of its round, with the number once: `TEST_REPORT.md`, section 14.4)

## DEF-115 — build-info.json said the evidence files are signed before the publication

- Severity: P4
- Priority: 4
- Component: Release evidence (`scripts/ci/release-attest.sh`)
- Environment: the release 1.0.4, read from the published `build-info.json`
- Expected: the file says when its four evidence files are signed
- Actual: it said "Before the release is published … are signed"; the workflow attaches the files on the event of the publication, and they are signed after that
- Root cause: the sentence was written for the release 1.0.4 without reading the order of the workflow again
- Proposed solution: applied on 2026-12-22 (release 1.0.5): the sentence names the order as it is
- Regression test: none; a sentence
- Status: **Resolved** (2026-12-22: the file of the release 1.0.4 is signed as it is and was not replaced)

## DEF-116 — A test of the ID server failed when the server left during its start

- Severity: P4
- Priority: 4
- Component: Tests of the ID and relay servers (`upstream/cortendesk-server/tests/stream_registration.rs`); the product does not change
- Environment: the workflow `ci` on `57dabbc`, a change of the records alone; the job "ID and relay servers (Rust)"; run 50934942706
- Expected: the twelve tests of the file pass, as on the commits before
- Actual: `signalling_messages_over_1_mib_are_refused` stopped at its first line with "hbbs exited during startup"; eleven passed; the other nine jobs of the workflow were green
- Root cause: not known. The test picked its ports before it started the server and checked them on the loopback address alone, while the server binds the any-address, and what the server wrote went to nowhere; a port taken on the way, or held on another address of the runner, is the likely cause. The output that would have shown it was discarded
- Proposed solution: applied on 2026-12-22: the ports are checked on the any-address; what a started server writes goes to a file of its folder; a server that leaves during its start is started again on other ports, three times at most; one that leaves every time, or never listens, fails the test with its status and its last lines. The wait for a listening server is ten seconds and not five: on a workstation with a busy disk eight of twelve servers had not listened after five, each before the line that says its key is written
- Regression test: the file itself, run on the workstation in the image of CI: the command of CI three times (105 tests, 0 failed each time), then the file alone four times in a row with the wait of ten seconds (12 passed each time). On GitHub, the workflows of the commit that carries the change (`TEST_REPORT.md`, section 15)
- Status: **Resolved** (2026-12-22: the rerun of the job on `57dabbc` passed without any change)

## DEF-001 — Docker Hub publication credential unavailable

- Severity: P1 (release blocker)
- Priority: 1
- Component: Release / publication
- Environment: development workstation
- Reproduction: search every approved secure store (environment variables, owner secrets file, sealed vault, OS credential store) for the container-registry account
- Expected: a registry token is available for publishing the product image
- Actual: no credential exists anywhere
- Root cause: external — credential not supplied to any approved store
- Proposed solution: owner supplies a registry token through an approved secure store; until then, builds publish to GitHub Container Registry and the installer keeps the registry configurable
- Regression test: publication workflow dry run
- Status: **Resolved** (2026-12-11: the owner gave the credential of the commercial registry and a token with full access to the repository; the two repository entries that the manual job reads are set, and the job copied the image of `52b8b91` to Docker Hub on 2026-12-11, run 48825489280, under the tag `main` only. The package on GitHub Container Registry stays private: that token has no permission for packages. Before that day the manual job had run only against a throwaway registry. It ran a second time against Docker Hub at 19:58 UTC of that day, from `e87467f` (run 48863689701): the tag `main` holds that image since then, with the digest `sha256:f00cfaeb7a519ab6578c8e9318d3d512571043c2d1380b273f306f450f809e8e`. The architectures of that copy were not read again: an anonymous read of the tag from the workstation failed at that hour, because the authentication service of the registry did not answer that network)

## DEF-002 — Deployment host has less memory than the reference target

- Severity: P2
- Priority: 2
- Component: Infrastructure / capacity
- Environment: designated deployment host
- Expected: 2 vCPU and 4 GB RAM reference target
- Actual: 2 vCPU and about 1.3 GB RAM
- Root cause: virtual machine sizing
- Proposed solution: design the stack for a low-memory footprint (no heavy workers), measure real usage, and document the limit; raising memory is an owner-side host change
- Status: **In progress**

## DEF-003 — Production router is shared with other live services

- Severity: P2 (must be closed before public exposure)
- Priority: 1
- Component: Infrastructure / network
- Environment: production router
- Expected: public exposure without touching any other service
- Actual: the approved public address already serves another production service, and generic port-forwarding rules would catch the web ports before product-specific rules
- Root cause: shared addressing on a multi-service router
- Proposed solution: product-specific destination-NAT rules placed above the generic ones, unique comments, exact rollback commands, health checks of existing services before and after each change
- Status: **Resolved** (2026-12-11: eight destination-NAT rules scoped to the public address, the WAN interface, the protocol and the port, each with the comment prefix of the project, placed above the generic rules, and one name entry for the local network. Applied one rule at a time with a rollback armed first; the health of the other services was identical before and after. The six TCP ports (443, 21115 to 21119) were probed open from a network outside that one on 2026-12-11, by the workflow `e2e-wan` (runs 48819987005 and 48826854011). Not verified: udp 21116, which no probe checks on its own)

## DEF-004 — No local container, Rust or Flutter toolchain on the development machine

- Severity: P3
- Priority: 3
- Component: Build tooling
- Environment: development workstation
- Expected: local build and test of images and clients
- Actual: no container runtime, no Rust, no Flutter locally
- Root cause: environment
- Proposed solution: build and test in continuous integration and on the private staging host
- Status: **In progress** (2026-12-10: a container engine now runs inside the development machine's Linux environment and the browser client toolchain is available there; Rust and Flutter client builds remain in continuous integration)

## DEF-005 — SSH hardening pending on the deployment host

- Severity: P3 (must be closed before public exposure)
- Priority: 2
- Component: Infrastructure / host security
- Environment: designated deployment host
- Expected: key-based SSH and brute-force protection before the service is public
- Actual: root password login enabled, no brute-force protection installed
- Root cause: default installation
- Proposed solution: after key-based access is verified, restrict root login and add brute-force protection; record as a controlled change
- Status: **Resolved** (2026-12-09: dedicated deployment key authorized, login-by-key verified with strict host-key checking, brute-force protection active for SSH; the host itself is reachable from the private network only)