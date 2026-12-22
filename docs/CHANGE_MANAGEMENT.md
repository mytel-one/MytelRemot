# MyTel Remote — Change management

How a change reaches the code, an installation or the network, and where it
is recorded. The private record of the owner's infrastructure (addresses,
credentials, router configuration) is kept outside this repository; this
document holds the process and a sanitized log.

Last updated: 2026-12-21.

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
  release, and `latest` only when a stable build exists. (The workflow moves
  `latest` on every tag of a version. `1.0.2` was marked as a pre-release for
  some hours and is a full release by the decision of the owner of
  2026-12-13, so `latest` is well placed; what the workflow does with it on a
  tag of a pre-release has not been exercised.)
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

| ID | When (UTC) | What changed | Result |
| --- | --- | --- | --- |
| CHG-022 | 2026-12-21 | On the shared router of the test of CHG-021, a production device: the password of its administrator account changed; its configuration service limited to the private networks; the history of its console cleared; a recovery key that had been made for the change removed again. A timer that would have put the old limits back was made before the change | verified: only the new password signs in; the configuration service answers from the private networks only; no timer of the change is left. Nothing else on the device was changed |

### Test host (a private server of the owner; held the lab of virtual machines)

| ID | When (UTC) | What changed | Result |
| --- | --- | --- | --- |
| CHG-023 | 2026-12-21 | The password of the root account changed. The five virtual machines of the lab, their disks, the private file mirror that served them and the rules that forwarded to them removed; the hypervisor stays installed | verified: only the new password signs in; no machine, disk, mirror or forward of the lab is left. The rounds of the releases after 1.0.3 were made in containers of the workstation instead (`TEST_REPORT.md`, sections 13.4 and 14) |

### Private installation (live since 2026-12-11 on the public name of the product)

The installation was made with the product's own installer from a locally built
image of commit `076c162`, and upgraded the same day to a locally built image
of `ac2e144` (CHG-011). In the night it was upgraded five more times, to
images of `4b4f963`, `215b06a`, `f1eb810`, `74e0ab1` and `e87467f` (CHG-013
to CHG-015, CHG-017 and CHG-018), rolled
back once and brought back to the image of `f1eb810` (CHG-016). None of
them is the image the `image` workflow published or the copy on Docker Hub: the
package on GitHub Container Registry is private, and each image was built on
the workstation and carried to the host as an archive. A second image, of
`15ef64a`, was built and archived in the same way and never run on the
installation; it stayed as the fallback. The times of the day are in the private
log.

| ID | When (UTC) | What changed | Result | Way back |
| --- | --- | --- | --- | --- |
| CHG-005 | 2026-12-11 | TLS built in, set up through the installer with the public name of the product | verified: certificate from Let's Encrypt, valid 2026-12-11 to 2027-03-11; plain HTTP answers 308 to HTTPS; the WebSocket upgrade to the ID server answers 101 through the proxy; `mytel-remote doctor` says "All checks passed (0 warnings)". From a network outside: `/api/version` answers `1.0.0` and `/health/ready` `ready: true` | the installer run again with another TLS setting; it keeps the settings and the data and changes only what an option names (`INSTALLATION.md`). The certificate is kept in a volume of the installation |
| CHG-006 | 2026-12-11 | HSTS switched on: the setting written into the settings file of the installation, the place its documentation names | verified: `Strict-Transport-Security: max-age=31536000; includeSubDomains` over HTTPS and not over plain HTTP; read back after a restart. On the way DEF-022 was found and entered in the register | remove the setting from the settings file and start the stack again. For browsers that have received the header this is not immediate: they keep to HTTPS for this host for up to the time the header names, one year (`DEPLOYMENT.md`, `CONFIGURATION_CONTRACT.md`) |
| CHG-007 | 2026-12-11 | The two temporary accounts of the checks removed from the console | verified: one administrator remains. Not recorded: whether two-factor authentication is on for that account (`SECURITY_AUDIT.md`) | none is needed: the accounts were made for the checks, and an account that is needed again is created anew |
| CHG-010 | 2026-12-11 15:50–16:51 UTC | The workflow `e2e-wan` started three times by hand: its probe of the public entry points, run on a computer of GitHub (a network outside the server's own); its test device, started on the computer that ran the workflow and registered over the public Internet with the key of the server, kept online for 20 minutes; and, while a device was online, sessions from the workstation's browser to it. The variables and the secret the workflow reads were written into the repository settings first | verified: the first run (48818138381) passed its probe and could not start the device, because a script of the test rig was not executable in the repository; fixed in `e9e5799`. The second (48819987005) and the third (48826854011) passed: the name resolved to one address, the six TCP ports answered, `/api/version` 200, the certificate trusted, plain HTTP 308 to HTTPS; the device registered (device 100007454, then 451396101). Three session tests followed from the workstation's browser, one in English and two in Persian, and the command typed in each ran on the device (16:18 UTC on the image of `076c162`, 16:40 UTC on the image of `ac2e144`). On the image of `076c162` in Persian the tool wrote `ok: false`: it waited for a frame rate that a still picture does not deliver; corrected in `52b8b91`. The browser was in the network of the installation each time; the device was outside. Removed after each test: the device with its rows of the session table, and a temporary administrator account made for the test. The rows of the audit table stay (3 after the first test) | nothing is left to undo; the repository settings keep the variables and the secret the workflow needs |
| CHG-011 | 2026-12-11 | Upgrade of the installation to an image built on the workstation from `ac2e144` (390,579,769 bytes), with `mytel-remote update --image <image> --yes`. The image had passed the Compose smoke test (112 checks, none failed) and was checked by its digest and its identifier on the host before the command ran | verified: the command exited 0; the container is healthy; `mytel-remote doctor`: all checks passed, 0 warnings; the 12 files the sign-in page links, the browser client and its mark are served; `/login`, `/downloads` and `/health/ready` answer 200; over the public name from the workstation: `/health/ready` 200, `/api/version` `1.0.0`, HSTS on every answer. The probe of CHG-010 passed again on this image (run 48826854011). The image carries the change notes of the console and the licence texts without the folder of the native clients. The tool of the installation received the files of the image with it: the notice of DEF-022 in `deploy.sh` and the fix of DEF-024 in `backup.sh`. The image carries a pre-release build: no tag exists | `mytel-remote rollback` returns to the image of `076c162`, which stays on the host for that (`UPGRADE_ROLLBACK.md`). The command makes a backup before it changes anything and changes nothing if the backup fails; the facts given to this record do not say whether that backup was tried by a restore |
| CHG-012 | 2026-12-11 | The daily backup schedule switched on with the form the guide writes, `mytel-remote backup --schedule --daily 02:30 --keep 7`. It could run since CHG-011: on the image of `076c162` this form stopped on an unknown option (DEF-024) | verified: a manual backup was made and tested first (the checksum of the archive and of its 23 files, the integrity check of the database, "The backup can be restored."); the timer is enabled and active; the next run is announced for 2026-12-12 02:33:17 UTC. Not seen yet: the first automatic run. The backups stay on the server only (`BACKUP_RESTORE.md`) | `mytel-remote backup --schedule off` removes the timer |
| CHG-013 | 2026-12-11 | Second upgrade of the installation, with `mytel-remote update --image <image> --yes`, to an image built on the workstation from `4b4f963` (390,584,120 bytes). The image had passed the Compose smoke test (112 checks, none failed). It brings the lists with row actions that keep one line only from 1160 px of their wrapper (`15ef64a`) and the page of the browser client and the share page in Persian in the Persian face (`2945d98`) | verified: the command made a backup first and exited 0; running `4b4f963`, previous `ac2e144`; the application healthy; `mytel-remote doctor`: all checks passed, 0 warnings; the two view rules and the faces stylesheet are in the image, and the Persian face is served (50,684 bytes for the regular face); the 12 files the sign-in page links, `/login`, `/downloads` and `/health/ready` answer as before; `/api/version` `1.0.0`; the backup timer enabled and active; disk 24 percent used. Over the public name, from the workstation: `/health/ready` 200 in 0.15 s; the security headers of the sign-in page; plain HTTP 308 to HTTPS; four sensitive paths 404; `/webclient` 302 to a guest; the certificate valid to 2027-03-11. In a browser, with a temporary account that was removed afterwards: the browser client page and the share page in Persian in the Persian face, the roles page in Persian and in English, the devices page in Persian; no console error. **Found by the read: two `Strict-Transport-Security` headers** (DEF-026). Found by the look: the built-in roles in English on the Persian roles page (DEF-037). The exact times are in the private log | `mytel-remote rollback` returns to the previous image, as in CHG-011 (`UPGRADE_ROLLBACK.md`) |
| CHG-014 | 2026-12-11 | Third upgrade, the same command, to an image built on the workstation from `215b06a` (390,584,485 bytes; Compose smoke test 113 checks, none failed, the new check among them). It brings the fix of DEF-026 (the proxy drops the header of the console) and the first form of the fix of DEF-027 | verified: the command exited 0; running `215b06a`, previous `4b4f963`; the application healthy; `mytel-remote doctor`: all checks passed, 0 warnings. **The proxy was not made again.** The update printed the change of the Caddyfile and installed the new file, but the start time of the proxy did not change and the file it had mounted was the previous one. So the first form of the fix of DEF-027 did not work on an installation, and the proxy went on running the Caddyfile without the fix of DEF-026. How many headers went out after this upgrade was not counted. The exact times are in the private log | `mytel-remote rollback` returns to the previous image, as above |
| CHG-015 | 2026-12-11 | Fourth upgrade, the same command, to an image built on the workstation from `f1eb810` (390,584,620 bytes; Compose smoke test 113 checks, none failed). It brings the second form of the fix of DEF-027 (the proxy is made again when it runs another Caddyfile than the installed one) | verified: the command made a backup first and exited 0; running `f1eb810`, previous `215b06a`; the application healthy; `mytel-remote doctor`: all checks passed, 0 warnings; the 12 files the sign-in page links, the mark and the faces served; `/login`, `/downloads` and `/health/ready` 200; `/api/version` `1.0.0`. **The proxy was not made again**, as after CHG-014: its start time was still the one of the morning, the file it had mounted was the previous one, and two `Strict-Transport-Security` headers still went out. The reason is not the second form of the fix: an update always runs with the tool that was installed before it. This update ran with the tool of `215b06a`, which holds the first form, and installed the tool of `f1eb810` for the next operation. The exact times are in the private log | `mytel-remote rollback` returns to the previous image, as above. It was used: CHG-016 |
| CHG-016 | 2026-12-11 | The documented rollback, `mytel-remote rollback --yes`, run with the tool of `f1eb810`: it put the image of `215b06a` back. Then the update again, with the same command as the upgrades, to the image of `f1eb810`. Nothing was changed by hand | verified: the rollback made a backup and **made the proxy again**: the proxy started on the installed Caddyfile, and one `Strict-Transport-Security` header goes out, `max-age=31536000; includeSubDomains`. The update that followed made a backup, exited 0 and left the proxy on that file: still one header. Running `f1eb810`, previous `215b06a`; the application healthy; `mytel-remote doctor`: all checks passed, 0 warnings. Through the public name: `/health/ready`, `/login`, `/downloads` and `/s` 200; `/webclient` 302 to a guest; plain HTTP 308 to HTTPS; disk 24 percent used. So DEF-026 is resolved on the installation, and DEF-027 with the limit in its entry: the tool on the host now holds the second form, and an update that changes the Caddyfile has not been made with it yet. The rollback of the product ran on a real installation and did what it says. Each of the three operations of the night made a backup first: 12 backups were on the server (10 before them). The figure of the night said 24 and 20: it had matched the files of the folder, an archive and a checksum file for each backup (DEF-038). The exact times are in the private log | `mytel-remote rollback` returns to the image of `215b06a`, as above |
| CHG-017 | 2026-12-11 | Fifth upgrade, the same command, to an image built on the workstation from `74e0ab1` (390,589,926 bytes; Compose smoke test 113 checks, none failed). It brings the updated lock file of the ID and relay servers (DEF-036) | verified: the command exited 0; running `74e0ab1`, previous `f1eb810`; the application healthy; `mytel-remote doctor`: all checks passed, 0 warnings. The server binaries name `serde_json-1.0.157`, read in the running container (1.0.151 before the update); the `zstd` crates were not read in the binaries. Readiness after it: the database, the ID server and the relay server ready; the five ports of the protocol answer on the host (21115 to 21119 over TCP); through the public name `/health/ready`, `/login`, `/downloads` and `/s` 200, `/webclient` 302 to a guest, plain HTTP 308 to HTTPS; one `Strict-Transport-Security` header. **One thing was wrong:** the update made the proxy again although its file had not changed, and said the proxy ran another file. The cause is in the tool of `f1eb810`: the call that reads the file of the proxy in its container was written as `exec`, and the wrapper of the tool answers `container exec` only; the read failed and the comparison saw an empty file. Harmless for the service (the proxy started again within a second) and wrong in what it said; it would have happened on every update. Corrected in `d08d58e`, merged as `e87467f`: the call in the form the wrapper answers, and a file that cannot be read is no longer taken for another one. Measured on the installation before an image carried it, with the wrapper of the installed tool, in three cases: the same file, no; a file with one more line, yes; no file, no. ShellCheck clean; the unit tests of the installer passed on Debian 12 and on Ubuntu 24.04 (408, 76 and 289 checks on each). The exact times are in the private log | `mytel-remote rollback` returns to the image of `f1eb810`, as above |
| CHG-018 | 2026-12-11 | Sixth upgrade, the same command, to an image built on the workstation from `e87467f` (390,590,000 bytes; Compose smoke test 113 checks, none failed). It brings the corrected comparison of the proxy's Caddyfile (DEF-027) | verified: the command made a backup first and exited 0; running `e87467f`, previous `74e0ab1`; the application healthy; `mytel-remote doctor`: all checks passed, 0 warnings; one `Strict-Transport-Security` header (`max-age=31536000; includeSubDomains`); readiness: the database, the ID server and the relay server ready; the server binaries name `serde_json-1.0.157` in hbbs and hbbr; the 12 files the sign-in page links and the mark served; through the public name `/health/ready`, `/login`, `/downloads` and `/s` 200, `/webclient` 302 to a guest; 14 backups on the server, each with its checksum file. This update ran with the tool of `74e0ab1`, so it made the proxy again once more, as expected. The tool installed now holds the corrected call, measured on the installation with the installed wrapper in three cases: the same file, no; a file with one more line, yes; no file, no. From the next update on, the proxy is made again only when its file differs. The exact times are in the private log | `mytel-remote rollback` returns to the image of `74e0ab1`, as above |
| CHG-019 | 2026-12-11 | The workflow `e2e-wan` started by hand once more, from a computer of GitHub, on the image of `e87467f` (run 48863579644, started 19:56 UTC): its probe of the public entry points, and its test device, which registered over the public Internet on the servers built from the new lock file (DEF-036) | verified: the run passed. From a network outside the server's: TCP 443 and 21115 to 21119 open; `/api/version` 200; the certificate trusted; plain HTTP 308 to HTTPS. The device (RustDesk ID 479549039) stayed online five minutes. Removed afterwards: the device row; the audit rows stay. Not probed on its own: udp 21116. No session was opened from a browser on an external network | nothing is left to undo |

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

**The night of 2026-12-11.** The installation was upgraded five more times,
CHG-013 to CHG-015, CHG-017 and CHG-018, and rolled back once and updated
again (CHG-016). The reads
and the looks that came with them found two defects and one observation: the
two `Strict-Transport-Security` headers (DEF-026), the proxy that an update
leaves on its old Caddyfile (DEF-027), and the built-in roles in English on
the Persian roles page (DEF-037, registered and not fixed). DEF-026 was fixed
on the default branch (`215b06a`) before the third upgrade; DEF-027 was found
while it was fixed, and the third upgrade showed that the first form of its
fix did not work on this installation, and with it that the fix of DEF-026
had not reached the proxy. The fourth upgrade carried the second form
(`f1eb810`) and did not make the proxy again either, because an update runs
with the tool that was installed before it. The rollback of CHG-016, run with
the new tool, made the proxy again; since then the installation sends one
`Strict-Transport-Security` header. Each command makes a backup before it
changes anything, as in CHG-011. The fifth upgrade brought the updated lock
file of the servers and showed a fault in the second form of the fix of
DEF-027 (CHG-017), corrected in `e87467f`: the update made the proxy again
although its file had not changed. The sixth upgrade (CHG-018) brought the
correction to the installation: it ran once more with the old tool, and the
tool installed since then holds the corrected comparison, measured there in
three cases. The external-network test ran once more on that image (CHG-019)
and passed, with its test device registered and removed afterwards. The copy
on Docker Hub was made again from `e87467f`, by the manual job of the `image`
workflow (run 48863689701). The account used for the look in a browser
after the second upgrade was temporary and was removed afterwards. No rule of
the network equipment was touched, and no file of the installation was changed
by hand.

**CHG-020, 2026-12-13 at 17:08 UTC: the installation was updated to the
published image of the release `1.0.2`.** With the command of the tool
(`update --version 1.0.2`), after a backup made by hand and verified; the
tool made its own before it changed anything. The image
`dashsaman/mytel-remote:1.0.2` was pulled from Docker Hub, and the digest
read there is that of the image the workflow built for the tag
(`sha256:db3960f4b83dc38d1fd95193771fea1b06a7a12f7b259eba9c55cd4727d6a973`;
revision `cdc1ada5acef0f8e2109cbb2464a6da79415bc80`). The container of the
console was made again; the proxy kept running. Read after it: healthy,
`doctor` with all checks passed and no warning, and over the public name
readiness 200, the sign-in page 200 in 0.74 s to 0.80 s, one
`Strict-Transport-Security` header, plain HTTP 308. The image recorded for
`rollback` is `mytel-remote:1.0.0-staging-72cb07a`, the one that ran before.
It is the first time the installation runs an image taken from a registry,
and the first time it runs the image of a published release: before it ran
images built on the workstation from the default branch. No rule of the
network equipment was touched, and no file of the installation was changed by
hand. (The updates of 2026-12-12 and of the day, to the eighth and the ninth
pass of the design review, were made the same way and are in
`PROJECT_STATUS.md`.)

**CHG-021, 2026-12-21: a path for a test from outside the network, on the
shared router and on the test server, made for a few hours and removed by its
own timers the same day.** On the router three rules of destination
translation, one entry of an address list and one scheduler, each marked with
the comment of the test and placed so that they caught only the test's own
traffic; on the test server one forward and one timer. Through it a session of
the browser client was opened from a network outside, over the public address
of the site, to a test machine behind the address translation of the test
server: on a secure page the screen of the device and typed text. A plain page
showed nothing there, which became DEF-096. The scheduler and the timer
removed everything at the hour they were made for. Read afterwards: the counts
of the router are those of before the test (78 rules of destination
translation, 2959 entries of address lists, one scheduler) and no rule with
the mark is left on either machine. Nothing was exported from the router and
no other service was touched. The website and the name of the product were not
changed.

**Pending on the installation (not done when this was written; each gets its
identifier when it is made):**

- the update of the installation: on 2026-12-21 and on 2026-12-22 the server of
  the installation did not answer (no reply from the workstation, every port
  timed out), so it still runs the published image of `1.0.2` (CHG-020). The
  command is the one of CHG-020 with the current version (`1.0.4`, then `1.0.5`);
- the first automatic run of the scheduled backup: the timer is on and
  announces the next run for 2026-12-12 02:33:17 UTC; the run itself has not
  been seen;
- udp 21116, which no probe checks on its own;
- e-mail: the installation shows the notice that it is not configured, so it
  sends no invitation and no verification code;
- a session opened from a browser on an external network: the session tests of
  CHG-010 were opened from the network of the installation, to a device
  outside;
- an installation made from the first step by the installer, from the image on
  a registry: it was made on the machines of the test host only
  (`TEST_REPORT.md`). An update from that image was made on 2026-12-13
  (CHG-020).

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
`2b6d108` and found no leak. (That count came from a clone that stayed behind
the default branch; the scan was corrected in the night, at the end of this
section.)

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
created and nothing was released. At the end of the evening the image that ran
on the installation was built from `ac2e144`, not from `52b8b91`: the last
commit changes tests only.

The night followed, in first-parent order, from `49e844e` to `e87467f`, the
revision this record describes:

| Revision | What reached the default branch |
| --- | --- |
| `49e844e` | Notices: the statement of the console was read in a running image |
| `15ef64a` | Merge of `wp/fa-polish`: lists with row actions keep one line only from 1160 px of their wrapper, and fit their card again |
| `f3d4a3a` | Merge of `wp/fa-polish`: the record of the design review (the six observations of the owner, and two faults found while checking) |
| `4b4f963` | Merge of `wp/rd-face`: the page of the browser client and the share page in Persian take the Persian face |
| `6a1786f` | Merge of `wp/records3`: the third pass over the records |
| `758c7e4` | Merge of `wp/client-advisories`: patch 12 of the client series, the lock file on patched versions; the job `cargo-audit` of `security`; DEF-025 |
| `215b06a` | Merge of `wp/hsts`: the proxy sends one promise of Strict-Transport-Security (DEF-026); an update applies a changed Caddyfile, the first form (DEF-027) |
| `f1eb810` | Merge of `wp/hsts2`: the proxy is made again when it runs another Caddyfile than the installed one (DEF-027, the second form) |
| `74e0ab1` | Merge of `wp/server-lock`: the lock file of the ID and relay servers on patched `serde_json`, `zstd` and `zstd-safe`; the job `cargo-audit` of `security` reads it against a list of accepted advisories (DEF-036) |
| `e87467f` | Merge of `wp/hsts3`: the comparison of the proxy's Caddyfile in the form the tool's wrapper answers (DEF-027, corrected) |

`49e844e` reached the default branch as a single commit; the nine after it
are merges of a branch. **The scan before a push was corrected in the night.**
The scans of the day before 17:35 UTC ran on a clone that stayed behind the
default branch and said so nowhere: it reported 166 commits for three pushes.
The job of the `security` workflow scanned each push after it. Since then the
clone is moved to the tip on every call and the count is printed beside the
count of the branch: 257 commits at `f1eb810`, no leak in the whole history.
The scan of the tree for private details found 0 lines at every push. No tag
was created and nothing was released. The image that ran on the installation
at the end of the night was built on the workstation from `e87467f` (CHG-018),
the last merge of the night; the copy on Docker Hub is the image the `image`
workflow built from the same revision.

**2026-12-13: the first published release.** The merges of the day that led
to it, in first-parent order: `95e2c3d` (the installation without a container,
the jobs `bundle` and `release`, the guides and the READMEs), `4e66a4b` (the
console and the browser client name the client by the name of the product in
every language), `fc22f0a` (the version gate of the job `release`), `413f7c7`
(the records of the afternoon), `ebcb19b` (the browser client fills the
placeholder of the name of the product; DEF-077), `3592a4b` (Release 1.0.1:
DEF-078, DEF-079), `65ecbfc` and `94625b6` (the inventory of the licences; the
end-to-end test reads the version from the tree), `cdc1ada` (Release 1.0.2:
DEF-080) and `ed277fc` (the workflow of the release: DEF-081, DEF-082). Three
tags: `v1.0.0` on `ebcb19b` and `v1.0.1` on `94625b6`, whose drafts were not
published because the installer files of each failed on fresh machines of a
test host; and `v1.0.2` on `cdc1ada`, published at 16:25 UTC as a
pre-release, after both one-line installers had installed on four fresh
machines with the files and the image of the tag. Each tag's image was copied
to Docker Hub by the manual job (49109113069, 49122594530, 49132216657). It
was published at 16:25 UTC marked as a pre-release; the same night the owner
made it a full release, and the evidence of the release was written again by
a run made by hand (49148429834). The
evidence of `v1.0.2` had been attached by a run of the `release` workflow made
by hand from the default branch (49135362554), after the run on the event of the
publication had failed. Both secret scans ran before every push and found
nothing. `latest` moved before the release was made a full one; since then
it is on a full release, as section 2 says.

**2026-12-21: the console brought to CortenDesk `v1.24.2` (prepared on the
branch `wp/upstream-sync`; not on the default branch when this was written,
and no merge revision to name yet).** The upstream tree `upstream/cortendesk`
was taken from `v1.24.0` (`af723feb`) to `v1.24.2` (`1c11379`) with a
subtree merge, and every change of this project was kept
(`docs/UPSTREAM_SYNC.md`, the console section; `docs/DEPENDENCY_GRAPH.md`,
section 4.3). What it brings: the security updates of the PHP packages —
the lock of the console held 30 advisories in nine packages (Guzzle,
Livewire, six Symfony components, `vlucas/phpdotenv`), and
`composer audit --locked` reports none on the new lock —; sign-in with a
username in any letter case on every database; the relay server of the
environment probed again by the fleet diagnostics; the default password of an
address book for an entry without one, in the browser client; WebRTC on the
same network behind a NAT that does not hairpin, off until the internal
setting `CORTENDESK_WEBRTC_HAIRPIN_CIDRS` is set; and a custom scale on
touch screens. The product version stays `1.0.2`: what names the version of
the console moved (`CONSOLE_VERSION` in `docker/Dockerfile`, the pins of the
documents, the licence inventory). Checked on the work tree by the agent that
made the change (self-checks; `docs/TEST_REPORT.md`, the update of
2026-12-21): the whole console suite on MariaDB and on MySQL, `lang:check`,
PHPStan, Pint on the PHP files the merge touches, the type check and the
unit tests of the browser client, the unit tests of the installer, the
version gate and ShellCheck. Nothing was committed, tagged, pushed, built
into an image or installed. **The installation of the owner still runs the
image of the release 1.0.2 (CHG-020), whose console was built from the lock
file with those 30 advisories** (the same lock file as the default branch
before this change); it keeps them until a release that carries this change.

**Since then, the same day: the release 1.0.3.** The merges from the release
1.0.2 to it, in first-parent order: `d914b71` and `3e0307d` (the main page of the
repository, Persian first; 2026-12-13), `b2422ae` (the release 1.0.2 made a full
release), `ddb67cf` (the console brought to upstream `v1.24.2`, the paragraph
above), `05e0ce2` (the management tools do what their help says), `bc5ec18` (the
brand of MyTel.one, its site address and its icon on every page and in every
client), `ccbc43c` (the browser client follows the address it is opened with;
`doctor` finishes its round; the desktop and mobile apps get the address of the
machine), `9652c42` (the tab of single sign-on names the switch of the product;
DEF-093), `d819fe6` (`update` follows a name that moves), `13112f9` (the
interface pass; DEF-097 to DEF-105), `2384654` (1.0.3: DEF-095, DEF-096, the
register to DEF-105, the version) and `a6fea97` (the end of a session on a page
without HTTPS is final). One tag, `v1.0.3`, on `a6fea97`, pushed after the four
workflows were green there (50845465815, 50845465806, 50845465930, 50845610965);
on the tag the `image` and `security` workflows green (50850272671,
50850272717). Both secret scans ran before every push and found nothing. The
image of the tag was copied to Docker Hub by the manual job (50852629609), and
the tag `main` by a second copy from the default branch (50853413019). The ten
files of the draft were checked against the tag, file by file and by their
checksums, and installed with the image on five fresh machines of the test host,
both ways, with the way from 1.0.2 up and back. The release was published at
17:34 UTC as a full release, the two commands of the README were run from the
public release on two fresh machines, and the `release` workflow ran on the
event of the publication and attached the checksums, the build information and
the SBOMs (50859229908) (`TEST_REPORT.md`, section 12). After the publication, on
the same day, the four evidence files of the release were signed with the OpenPGP
key of the project, made for this purpose and kept outside the repository, and the
signatures and the public key were added to the release (`RELEASE_SIGNING.md`;
nothing of the fourteen files of the publication was replaced). The installation of the
owner was not moved: see CHG-021.

**Since then: the release 1.0.4 (2026-12-21).** The merges from the release 1.0.3
to it, in first-parent order: `98e0dda` (the records of the release 1.0.3),
`afbae55` (the corrections of a second reading of the sources; DEF-106 to
DEF-113), `8b244f0` (the guide of the signatures) and `1637a68` (1.0.4: the
version, the register of acceptance with the pass of 2026-12-22, the register of
defects, the sentence of `build-info.json` about the signatures). One tag,
`v1.0.4`, on `1637a68`, pushed after the four workflows were green there
(50903875283, 50903875413, 50903875704, and 50903875578 green on the rerun of
one job: `TEST_REPORT.md`, section 13.1); on the tag the `image` and `security`
workflows green (50911375094, 50911375229). Both secret scans ran before the
push and found nothing. The image of the tag was copied to Docker Hub by the
manual job (50912064766); the tag `main` there was not moved. The ten files of
the draft were checked against the tag, and the installation without a container
was run from them on two machines with systemd that are containers, not real
machines. The release was published at 22:25 UTC as a full release, before the
four evidence files were attached by the `release` workflow (50914153865); they
were signed right after and the signatures added (nineteen assets). Two defects
of the release were found in its round and its reading: DEF-114 and DEF-115,
both corrected in the release that follows. The installation of the owner was
not moved.

**Then: the release 1.0.5 (2026-12-21).** One merge from the release 1.0.4 to
it: `d2617a7` (the disk line of the doctor, DEF-114; the sentence of
`build-info.json`, DEF-115; the records of the release 1.0.4; the version). One
tag, `v1.0.5`, on `d2617a7`, pushed after the four workflows were green there at
once (50923075875, 50923075826, 50923075818, 50923075876); on the tag the `image`
and `security` workflows green (50927003035, 50927002991). Both secret scans ran
before the push and found nothing. The image of the tag was copied to Docker Hub
by the manual job (50929244960). The ten files of the draft were checked against
the tag, and the installation without a container was run from them on the two
machines with systemd of the release before. The release was published at 23:54
UTC as a full release; the `release` workflow attached the four evidence files on
the event of the publication (50929741390), they were signed right after and the
signatures added (nineteen assets). After the publication the one command of the
README without Docker was run from the public release, on a terminal, on two such
machines (`TEST_REPORT.md`, section 14.5); the one command with Docker was not
achieved in the containers of the workstation and was not run on a real machine.
The installation of the owner was not moved.

## 6. How to add an entry

Give the change the next identifier of its target, write the sanitized row
(one line: what, without addresses or credentials) into the table above and
the full detail into the private log, and link both from the task or defect
the change belongs to.
