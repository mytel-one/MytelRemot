# MyTel Remote — Change management

How a change reaches the code, an installation or the network, and where it
is recorded. The private record of the owner's infrastructure (addresses,
credentials, router configuration) is kept outside this repository; this
document holds the process and a sanitized log.

Last updated: 2026-12-11.

## 1. Code

| Step | Rule |
| --- | --- |
| Where | One writer per worktree. A work package gets its own branch `wp/<name>` and its own worktree; nobody edits another package's worktree. |
| Base | Branched from the current default branch. Before integrating, the integrator fetches `main` and checks that the base did not move. |
| Commits | After every green sub-step, so that a stopped session loses nothing. Conventional commits; one logical change per commit. |
| Checks before integration | Whole console suite on MariaDB **and** MySQL, `lang:check` without drift, PHPStan, Pint on the changed files, ShellCheck and actionlint for scripts and workflows, gitleaks over the history. |
| Secrets | Never in a commit, a log or a command line. Test fixtures use made-up values; a made-up password literal in a test trips the scanner, so fixtures use the factory constants. |
| History | Unpublished commits may be rebuilt to remove something that must not be published (done once on 2026-12-10, before the push). Published history is never rewritten. |
| Integration | Sequential, by one integrator, with `--no-ff` merges onto `main`; each merge is followed by the full suite and a push that triggers `ci`, `security` and `image`. |
| Pull requests | Reviewed with the same checks; a pull request from a fork can never publish anything. |

## 2. Release and publication

- A release is a tag `v<version>` on the default branch. The `release`
  workflow attaches checksums, SBOMs and build information; the `image`
  workflow publishes to GitHub Container Registry on the tag.
- Release candidates are promoted, not rebuilt: the artefact that was tested
  is the artefact that is published.
- The progression is alpha, beta, release candidate, stable; `latest` points
  to a stable build only.
- Docker Hub is a manual copy: the `image` workflow has a job, started by hand
  only, that copies the image published on GitHub Container Registry to the
  commercial registry. Its credential was given on 2026-12-11 (DEF-001), and
  the first copy was made the same day: one tag, `main`. A copy under `main`
  is a pre-release build, not a release; a version tag goes there with the
  release, and `latest` only when a stable build exists.
- `docs/RELEASE_CHECKLIST.md` lists the gates; `docs/acceptance/status.txt`
  holds the verified requirements.

## 3. Installations

- An installation is changed only through the installer or the
  `mytel-remote` command line, never by editing files of a running
  installation by hand.
- An upgrade keeps the data directory; a rollback returns to the previous
  image with a database that is still compatible with it. The rules are in
  the upgrade section of the installation guide.
- Backups are taken before a risky operation and their restore is tried, not
  assumed.

## 4. Shared production infrastructure

The network equipment serves other live services. Therefore:

1. **Read first.** The current state is captured before anything is changed
   (rule counts, address lists, static DNS entries, schedulers, CPU load) and
   compared with the previous capture.
2. **Plan.** The change is written as a script with the exact commands, the
   expected counts afterwards, the health checks that must give the same
   answer before and after, the rollback commands and an owner.
3. **Rehearse without changing.** The read-only parts of the script are run
   against the real device; the change itself is run with a dry switch or on
   a copy.
4. **Arm the rollback.** A scheduled job on the device reverses the change
   automatically some minutes later unless it is confirmed; the confirmation
   is given only after the health checks pass.
5. **Apply, verify, confirm or roll back.** Each step is verified on the
   device; any unexpected difference stops the sequence and rolls back.
6. **Record.** The private log gets the identifier, the time, the exact
   commands and the result; the public log (below) gets the identifier and a
   sanitized description.
7. **Never** (short list; the complete list is part of the project rules):
   reset the device, flush firewall or NAT rules, replace routing tables,
   change unrelated default routes, touch existing VPN configurations,
   disable a protection or a firewall, expose the device's management
   services publicly, weaken SSH protections, reboot production
   infrastructure without a separate authorization, or run a global Docker
   cleanup on shared infrastructure.

## 5. Sanitized change log

### Deployment host (a dedicated server; reachable from the private network only)

| ID | When (UTC) | What changed | Result |
| --- | --- | --- | --- |
| CHG-001 | 2026-12-09 20:31 | Docker's official package repository added (signing key fingerprint verified first) and the container engine, its build plugin and Compose installed | verified: engine and Compose answer |
| CHG-002 | 2026-12-09 21:34 | Package sources repaired (two mirrors were unreachable from this network), brute-force protection for SSH installed, a dedicated deployment key authorized and verified with strict host-key checking | verified: login by key works, protection active |
| CHG-003 | 2026-12-10 10:39 | Maintenance window while nothing was deployed: all pending package updates applied, then one reboot into the new kernel | verified: no failed unit after the reboot, engine and protection active |

### Network equipment

| ID | When (UTC) | What changed | Result |
| --- | --- | --- | --- |
| CHG-004 | 2026-12-11 | Destination network address translation for the ports the product publishes (the web ports and the device ports of `NETWORKING.md`): eight rules, one per port, each carrying the comment prefix of the product; and one static name entry, so that clients of the local network reach the server by the public name. Applied one rule at a time, with an automatic rollback scheduled on the device before the first rule | verified: the health checks of the neighbouring production services (telephony, VPN, websites) gave the same answer before and after; the rollback schedule was removed afterwards. The ports were probed later the same day from a network outside (CHG-010): the six TCP ports answered. Not verified: udp 21116, which no probe checks on its own |

Until 2026-12-10 this table read "no change yet; the change is prepared and
rehearsed read-only". The change was made under the seven steps of section 4;
the exact commands, the addresses and the rollback commands are in the private
change plan, which was rehearsed read-only on 2026-12-10.

### Private installation (live since 2026-12-11 on the public name of the product)

The installation was made with the product's own installer from a locally built
image of commit `076c162`, and upgraded the same day to a locally built image
of `ac2e144` (CHG-011). Neither is the image the `image` workflow published or
the copy on Docker Hub: the package on GitHub Container Registry is private,
and the image was built on the workstation and carried to the host as an
archive. The times of the day are in the private log.

| ID | When (UTC) | What changed | Result | Way back |
| --- | --- | --- | --- | --- |
| CHG-005 | 2026-12-11 | TLS built in, set up through the installer with the public name of the product | verified: certificate from Let's Encrypt, valid 2026-12-11 to 2027-03-11; plain HTTP answers 308 to HTTPS; the WebSocket upgrade to the ID server answers 101 through the proxy; `mytel-remote doctor` says "All checks passed (0 warnings)". From a network outside: `/api/version` answers `1.0.0` and `/health/ready` `ready: true` | the installer run again with another TLS setting; it keeps the settings and the data and changes only what an option names (`INSTALLATION.md`). The certificate is kept in a volume of the installation |
| CHG-006 | 2026-12-11 | HSTS switched on: the setting written into the settings file of the installation, the place its documentation names | verified: `Strict-Transport-Security: max-age=31536000; includeSubDomains` over HTTPS and not over plain HTTP; read back after a restart. On the way DEF-022 was found and entered in the register | remove the setting from the settings file and start the stack again. For browsers that have received the header this is not immediate: they keep to HTTPS for this host for up to the time the header names, one year (`DEPLOYMENT.md`, `CONFIGURATION_CONTRACT.md`) |
| CHG-007 | 2026-12-11 | The two temporary accounts of the checks removed from the console | verified: one administrator remains. Not recorded: whether two-factor authentication is on for that account (`SECURITY_AUDIT.md`) | none is needed: the accounts were made for the checks, and an account that is needed again is created anew |
| CHG-010 | 2026-12-11 15:50–16:51 UTC | The workflow `e2e-wan` started three times by hand: its probe of the public entry points, run on a computer of GitHub (a network outside the server's own); its test device, started on the computer that ran the workflow and registered over the public Internet with the key of the server, kept online for 20 minutes; and, while a device was online, sessions from the workstation's browser to it. The variables and the secret the workflow reads were written into the repository settings first | verified: the first run (48818138381) passed its probe and could not start the device, because a script of the test rig was not executable in the repository; fixed in `e9e5799`. The second (48819987005) and the third (48826854011) passed: the name resolved to one address, the six TCP ports answered, `/api/version` 200, the certificate trusted, plain HTTP 308 to HTTPS; the device registered (device 100007454, then 451396101). Three session tests followed from the workstation's browser, one in English and two in Persian, and the command typed in each ran on the device (16:18 UTC on the image of `076c162`, 16:40 UTC on the image of `ac2e144`). On the image of `076c162` in Persian the tool wrote `ok: false`: it waited for a frame rate that a still picture does not deliver; corrected in `52b8b91`. The browser was in the network of the installation each time; the device was outside. Removed after each test: the device with its rows of the session table, and a temporary administrator account made for the test. The rows of the audit table stay (3 after the first test) | nothing is left to undo; the repository settings keep the variables and the secret the workflow needs |
| CHG-011 | 2026-12-11 | Upgrade of the installation to an image built on the workstation from `ac2e144` (390,579,769 bytes), with `mytel-remote update --image <image> --yes`. The image had passed the Compose smoke test (112 checks, none failed) and was checked by its digest and its identifier on the host before the command ran | verified: the command exited 0; the container is healthy; `mytel-remote doctor`: all checks passed, 0 warnings; the 12 files the sign-in page links, the browser client and its mark are served; `/login`, `/downloads` and `/health/ready` answer 200; over the public name from the workstation: `/health/ready` 200, `/api/version` `1.0.0`, HSTS on every answer. The probe of CHG-010 passed again on this image (run 48826854011). The image carries the change notes of the console and the licence texts without the folder of the native clients. The tool of the installation received the files of the image with it: the notice of DEF-022 in `deploy.sh` and the fix of DEF-024 in `backup.sh`. The image carries a pre-release build: no tag exists | `mytel-remote rollback` returns to the image of `076c162`, which stays on the host for that (`UPGRADE_ROLLBACK.md`). The command makes a backup before it changes anything and changes nothing if the backup fails; the facts given to this record do not say whether that backup was tried by a restore |
| CHG-012 | 2026-12-11 | The daily backup schedule switched on with the form the guide writes, `mytel-remote backup --schedule --daily 02:30 --keep 7`. It could run since CHG-011: on the image of `076c162` this form stopped on an unknown option (DEF-024) | verified: a manual backup was made and tested first (the checksum of the archive and of its 23 files, the integrity check of the database, "The backup can be restored."); the timer is enabled and active; the next run is announced for 2026-12-12 02:33:17 UTC. Not seen yet: the first automatic run. The backups stay on the server only (`BACKUP_RESTORE.md`) | `mytel-remote backup --schedule off` removes the timer |

The identifiers CHG-008 and CHG-009 were given on 2026-12-11 to changes that
this log does not describe: the session test of midday, made with a test device
started on the host of the installation, and the temporary account made for it
and removed after it. They are in the private log; the facts given to the
writer of this record did not cover them, so their rows are missing here.

The installer does not write the HSTS setting; it reached the settings file by
hand, outside the installer, and nothing said so at the time (DEF-022). Since
`16850f6` (2026-12-11) the installer names, before each start of the stack,
every exported setting it will not keep and says where it belongs; the setting
itself still belongs in the settings file. The installation received that
change with CHG-011; whether the notice was read on it is not recorded.

Looking at the installed product found three defects that no test had asked
for: the front-end libraries missing from the image (DEF-019), the mark
missing from the image (DEF-021) and the setting that reaches the containers
once (DEF-022). A fourth of the day, the upstream name and mark shown to
customers (DEF-020), was found by looking at the pages in a browser, and a
fifth while the daily backup schedule was switched on: the documented command
stopped on an unknown option (DEF-024). All five are resolved on the default
branch, each with a regression test (`docs/DEFECT_REGISTER.md`). DEF-022 and
DEF-024 were measured on the GitHub runner at `2b6d108`: 773 unit checks on
each of Debian 12 and Ubuntu 24.04, and the end to end with 249 checks, none
failed. The installation received both with its upgrade (CHG-011), and
the documented backup command then ran on it as written (CHG-012).

**The afternoon and the evening of 2026-12-11.** Up to the upgrade the work
stayed in the repository: nothing of the installation or of the network
equipment was changed. The evening changed the installation twice, CHG-011 and
CHG-012. The tests of CHG-010 left three rows of the audit table in its
database and nothing else that was not removed. No rule of the network
equipment was touched after CHG-004.

The session test in Persian, which the last version of this record listed as
pending, was made in CHG-010.

**Pending on the installation (not done when this was written; each gets its
identifier when it is made):**

- the first automatic run of the scheduled backup: the timer is on and
  announces the next run for 2026-12-12 02:33:17 UTC; the run itself has not
  been seen;
- udp 21116, which no probe checks on its own;
- e-mail: the installation shows the notice that it is not configured, so it
  sends no invitation and no verification code;
- a session opened from a browser on an external network: the session tests of
  CHG-010 were opened from the network of the installation, to a device
  outside;
- an installation from the image on Docker Hub: that image has not been pulled
  and installed anywhere.

### Public DNS and website

| ID | When (UTC) | What changed | Result |
| --- | --- | --- | --- |
| — | — | No change. The service name resolves to the approved public address already. The website is not modified: the website package is on the default branch and is not installed on the live website. | — |

### Repository (default branch)

Every merge is a `--no-ff` merge by the integrator (section 1). The revisions
of 2026-12-11, in order; the state of the workflows at each is in
`CONTINUOUS_INTEGRATION.md`. gitleaks ran before every push of the day and
found no leak.

| Revision | What reached the default branch |
| --- | --- |
| `828cc34` | HSTS is sent only after it is switched on (DEF-018) |
| `604c914` | Merge of `wp/redesign`: the type scale and headings of the console |
| `0f3baaf` | Merge of `wp/redesign`: the list keeps its action buttons in a 1366 px window |
| `58151bc` | The front-end libraries are part of the image again, and a test asks for them (DEF-019) |
| `5691cfc` | The release date belongs to the version that is named |
| `96aabf9` | Merge of `wp/fa-format`: Persian digits and Jalali dates |
| `6f0cb79` | `image`: each architecture builds on a runner of its own |
| `ecf3a44` | Merge of `wp/webclient-brand`: the upstream name and mark are no longer shown (DEF-020) |
| `5426f1e` | Merge of `wp/logo-image`: the mark of the browser client is in the image again (DEF-021) |
| `076c162` | The build context keeps the mark of the browser client |
| `4199e70` | Merge of `wp/client-builds`: the five native client build pipelines |
| `f6588ae` | Merge of `wp/website`: the website integration package |
| `aba61ee` | Merge of `wp/client-licence`: the native clients no longer depend on a crate that states no licence; the console tree gets its statement of modifications; DEF-022 entered |

Three more commits of the day updated dependencies and their licence
inventory (`89166c3`, `b0c03de`) and a test (`2025a40`). No tag was created
and nothing was released.

The first pass of this record ended at `aba61ee`. The afternoon followed, in
first-parent order, up to `2b6d108`, which is on GitHub:

| Revision | What reached the default branch |
| --- | --- |
| `5b86659` | Merge of dependency update PR #2: `actions/upload-artifact` 7.0.2 |
| `7966713` | Merge of PR #12: `jmuxer` 2.1.4 |
| `ab0cf3a` | Merge of PR #8: `mockery` 1.6.15 |
| `8c95571` | Merge of PR #10: `zstddec` 0.3.4 |
| `59f93c9` | Merge of `wp/e2e-rig`: the test device keeps the focus on its terminal |
| `4d9b016` | Merge of PR #9: `vitest` 5.1.2 |
| `83151c5` | Merge of PR #7: `laravel/pint` 1.32.3 |
| `16850f6` | Merge of `wp/defect-024`: two faults of the installer and its command |
| `3ad0358` | Merge of `wp/records`: the four missing records, and the others brought up to date |
| `8db58dd` | Merge of PR #4: `ts-proto` 2.24.2 |
| `cc4856d` | Merge of `wp/client-licences`: the dependency lists of the native clients |
| `1902041` | Merge of the remote main: PR #3 (`pestphp/pest` 5.4.0) had been merged on GitHub and a push was refused because the remote had moved. The remote main was fetched and merged; nothing was forced |
| `3b8da76` | Licence evidence for `jmuxer` 2.1.4 and `zstddec` 0.3.4; inventory regenerated |
| `4caaf15` | Merge of the remote main: PR #6 (`@types/node` 26.6.11), the second refused push. Fetched and merged in the same way; nothing was forced |
| `d214a04` | Licence inventory regenerated (813 components) |
| `3ccbe6d` | Merge of `wp/client-docs`: task register, defect register, acceptance (23 of 353), installation guide (DEF-023), deployment guide section 10, client documents |
| `825bda8` | Image: the lock evidence of the native clients stays out of the image; the two composite actions upload with artifact action v7.0.2; a matrix row on PHP 8.4.1 |
| `369378f` | Notices: the dependency lists of the native client exist since 2026-12-11 |
| `8b7f53a` | Web client: the committed bundle is built again from the current lock file |
| `4f24341` | Merge of `wp/readme`: the header of both READMEs, with pictures of the product |
| `2b6d108` | README: the official service runs a pre-release build |

**What the checks of the afternoon are worth.** Each of the nine dependency
updates was tested by the one who merged it, on a local merge of the head of
the pull request with the main of that moment, and merged with
`--match-head-commit`; the merge commits carry the title
`Merge pull request #N …` of GitHub, not the `Merge branch` of section 1.
Those checks, the merges of the two moved pushes and the scans before the
pushes are self-checks: no second party reviewed any of them. The workflows of
the repository ran on GitHub after each push; what they said at each revision,
and which of their runs the next push cancelled, is in
`CONTINUOUS_INTEGRATION.md`. gitleaks read 166 commits before the push of
`2b6d108` and found no leak.

The evening followed, in first-parent order, from `f7681b7` to `52b8b91`, the
revision this record describes:

| Revision | What reached the default branch |
| --- | --- |
| `f7681b7` | Merge of `wp/fa-polish`: three faults of the Persian interface fixed, and three observations of the design review recorded as not defects |
| `e9e5799` | The external-network test can start its device: the three scripts that are run by their path are executable in the index, and the device script calls the script of the rig through `bash` |
| `ac2e144` | Merge of `wp/fa-polish`: the hint of the quick-connect field sits next to its icon |
| `55b9b2b` | Merge of `wp/records2`: the records of the afternoon, brought to `2b6d108` |
| `52b8b91` | The session tool of the external-network test judges the picture by the size of the canvas, not by a frame rate |

The two merges of `wp/fa-polish` and the merge of `wp/records2` are merges of
a branch, as section 1 says; `e9e5799` and `52b8b91` reached the default branch
as single commits, without a merge commit, both in the test scripts of the
external-network test.
The secret scan before every push of the evening found no leak. No tag was
created and nothing was released. The image that runs on the installation is
built from `ac2e144`, not from `52b8b91`: the last commit changes tests only.

## 6. How to add an entry

Give the change the next identifier of its target, write the sanitized row
(one line: what, without addresses or credentials) into the table above and
the full detail into the private log, and link both from the task or defect
the change belongs to.
