# MyTel Remote — Defect Register

Severity: P0 critical · P1 high · P2 medium · P3 low · P4 enhancement.
Every P0/P1 and every release-blocking P2 must be resolved before stable publication.
Severity is never changed to satisfy a release gate.
This public register contains no private address, credential or router detail; those stay in the private deployment record.

Last updated: 2026-12-11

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
- Status: **Resolved** (2026-12-10: the two stylesheets of the browser client place and align with logical properties, so the top bar, the menus, the Files, Chat and Details panel, the transfer table, the monitor menu, the camera panel and the phone toolbars follow the document direction. The values that must stay physical — the trackpad cursor, safe-area insets, a toolbar docked at a chosen edge, the centred toast — carry a justified marker. The three icons whose meaning follows the reading order are flipped in a right-to-left session and keep their quarter turn inside the stacked Files pane; Persian tracking is dropped and the local-pane hint gets more leading. Checked in a browser engine with a page that loads the real built bundle and the real catalogs: against the previous build the left-to-right layout is identical box for box in twenty-three state and width combinations, and in right-to-left every box is the exact mirror of its left-to-right box except icon interiors and the Latin wordmark. Persian screenshots were taken at desktop and phone widths. Not verified: a live session with a remote device, fullscreen, and the light theme)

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
- Status: **Resolved** (2026-12-11). Not measured on a real systemd at the time of the fix: the end-to-end test has no systemd. The private installation enables the schedule with this build; the change record of the deployment says what came out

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
- Status: **Resolved** (2026-12-11; on the private installation the setting was put into `.env`, where it belongs, and read back after a restart. On the tree with the change the unit tests of the installer pass with 756 checks on each of Debian 12 and Ubuntu 24.04, and the end-to-end test with 249 checks on a local engine — Docker 29.10.1, Compose 5.8.1 — against an image made of the newest local product image with the kit of this commit on top. How Compose resolves an exported variable was measured with `docker compose config` on the Compose files of the repository: the exported value is the image that runs, the directory that is mounted and the port the console reads. Not measured: the GitHub runner; and the installer itself, as against the tool's start, starting Caddy with an exported value on a real engine, which the end-to-end test cannot show because the installer replaces the Caddyfile that test needs patched. No customer installation exists yet)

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
- Status: **In progress** (2026-12-11: fixed in the branch `wp/client-advisories` by a patch of the lock file only; not merged. Not built yet on this lock file: Windows, Linux and Android are built again after the merge, and macOS and iOS are not rebuilt on it, by decision of the owner. The 22 advisories that stay are accepted with reasons in `docs/SECURITY_AUDIT.md`, section 7)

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
- Status: **Fix made, the measurement on the installation is pending** (2026-12-11, branch `wp/hsts`)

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
- Status: **Blocked (external)**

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
- Status: **Resolved** (2026-12-11: eight destination-NAT rules scoped to the public address, the WAN interface, the protocol and the port, each with the comment prefix of the project, placed above the generic rules, and one name entry for the local network. Applied one rule at a time with a rollback armed first; the health of the other services was identical before and after. Not verified: the device ports from a network outside that one)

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