# MyTel Remote — Lessons learned

What went wrong or better than expected, and what the next product should do
differently. Each lesson names the evidence it comes from. New lessons go on
top with their date.

Last updated: 2026-12-12.

## 2026-12-12 — A count that matches two files for each thing counts files

The records of the night said 24 backups on the server, 20 before them. The
server held 12 and 10: the folder of the backups keeps an archive and a
checksum file for each backup, and the count of the night had matched
`tar.gz`, which names both. The figure was written as a number of backups in
three sentences, none of them checked against the folder (DEF-038).

A count taken with a pattern is a count of what the pattern matches. Before it
is written as a count of things, look at what it matched. Where a folder keeps
two files for each thing, count the archives only and say so.

Evidence: `DEFECT_REGISTER.md`, DEF-038; `CHANGE_MANAGEMENT.md`, the rows of
CHG-016 and CHG-018; the list of the folder of 2026-12-12, in the private
record.

## 2026-12-11 — A tool that judges a session by a frame rate fails on a still picture

The session tool of the external-network test took a session for drawn only
when the browser client reported a figure of frames per second. A remote
picture that does not change delivers no new frame, so the figure stays empty
on a session that works: on 2026-12-11 the tool wrote `screenDrawn: false` and
`ok: false` on two sessions of the Persian interface while the screenshot
showed the remote desktop and the command typed in the browser had run on the
device. `52b8b91` judges by the size of the canvas, which keeps its default
300 × 150 when no frame arrived, and writes the figure down as information
only. The same tool records `disconnected` after a click whose failure it
swallows: that step cannot fail, so it is not a check, and the requirement
that names the end of a session is not run (TST-007).

A missing measurement is not a failed check. Before a tool makes a verdict out
of a number, know what the number looks like when all is well — here, empty.
And read a `false` next to what the picture and the device say before
recording a failure. A step that cannot fail proves nothing; make it look at
the result, or do not count it.

Evidence: commit `52b8b91`; `TEST_REPORT.md`, section 9;
`docs/acceptance/status.txt`, TST-007.

## 2026-12-11 — A script without the executable bit in the index stops a workflow on its first run

The workflow for a real device from an external network had never run on
GitHub. Its first run (48818138381) passed the probe and stopped at once at
`tests/e2e/rig/up.sh: Permission denied`: the workflow calls that script by its
path, and the executable bit was not in the index — a checkout on Windows
cannot set it, so the bit was set in the index directly. `e9e5799`
set the bit on the three scripts that are run by their path and made the device
script call the one of the rig through `bash`, so that a checkout without the
bit still runs. The second run (48819987005) passed.

The mode of a file is part of the repository. Where a workflow calls a script
by its path, read the index (`git ls-files -s`) before the first run, not the
working copy. And a workflow that has never run has not been tested, whatever
its steps did on the machine that wrote it.

Evidence: runs 48818138381 and 48819987005; commit `e9e5799`.

## 2026-12-11 — An alert on a lock file is not an alert on the binary until the build says so

Four alerts stood on the lock file of the ID and relay servers. A reading of
the sources said that the operation each one needs is not reached, and the
record said so as a reading. The measurement came later: `cargo tree --locked
-p hbbs -e normal,build`, run in the server stage of the image built from
`2b6d108`, finds `rsa` in neither dependency graph — it is in the lock and is
not built into the server — and finds `users` and `atty` compiled in for the
host target. So one alert is measured away from the binary and three are
compiled in, each with its reason to be written down or its crate to be
replaced. None is fixed.

A lock file lists what may be built, not what is. Measure the dependency graph
in the build that ships, for the target and for the host, before calling a
crate absent — and before calling one present. "Not reached" is a reading of
the code: record it as one, next to the measurement.

The night of that day added a second lesson to it. The advisory check of the
repository, run by hand on the lock file with an empty list, found twelve
vulnerabilities where the dependency graph of GitHub showed four. A lock
update closed six (`74e0ab1`); six are accepted with their reason, two of
them as follow-ups. The graph of the hosting platform is a view of the lock
file, not the whole of it: read the lock with the advisory database of the
language before writing how many advisories stand on it.

Evidence: `DEPENDENCY_GRAPH.md`, section 4.2; `TASK_REGISTER.md`, T-031;
`DEFECT_REGISTER.md`, DEF-036.

## 2026-12-11 — A fix reaches an installation only with the image that carries it

The documented command that switches on the daily backup stopped on an unknown
option, and was fixed on the default branch at `16850f6` (DEF-024), measured
on the GitHub runner at `2b6d108`. The installation kept the old command line
of the tool until the upgrade of the evening, which took the tool's files out
of the new image (CHG-011); only then did the command run there as the guide
prints it (CHG-012). The records of the afternoon said "resolved" and "pending
on the installation" in the same sentence, and both were true.

"Resolved on the default branch" is not "fixed on the installation". Write
both states until the installation has the image. And run a command of a guide
once exactly as the guide prints it.

The night added two cases to it. A fix of the `update` command itself reached
the default branch three times (`215b06a`, `f1eb810`, `e87467f`). The first
form did not work on an installation. The second did not run in the upgrade
that installed it, because an update always runs with the command that was
installed before it; the documented rollback, run with the new command, made
the proxy again (CHG-016). And the second form, once it ran, did something
wrong at every update: its comparison was written in a form the wrapper of the
tool refuses, and no test had run it (CHG-017). A fix of the command that
installs is one operation later than any other fix; the guide says so now.
A command of the tool is only measured on an installation, with the wrapper
it has there.

Evidence: `DEFECT_REGISTER.md`, DEF-024 and DEF-027; `CHANGE_MANAGEMENT.md`,
CHG-011, CHG-012 and CHG-014 to CHG-017; `TEST_REPORT.md`, section 4;
`UPGRADE_ROLLBACK.md`, section 1.

## 2026-12-11 — A test from outside that had the browser inside

On 2026-12-11 a device registered over the public Internet from a computer of
GitHub and three sessions were opened to it. Every session was opened from the
workstation's browser, which is in the network of the installation. The tests
prove the path of a device that is away; they do not prove the path a customer
takes, with a browser that is away too, which is what the README of the test
names as the proof. The installation also saw the devices under the router's
own address, so its records do not show where a device connects from.

Write down, for each end of a test, which network it was in. "From an external
network" was true of one end only; a record that says it of the whole session
overstates it. And when port forwards stand in front of a server, read what the
server sees of the source of a connection before relying on it.

Evidence: `TEST_REPORT.md`, section 9 and section 11;
`docs/acceptance/status.txt`, PUB-018, PUB-026 and INF-017.

## 2026-12-11 — A credential arrived, and the records that named the blocker were old within the hour

Every record that said no credential for Docker Hub existed — a blocked defect,
two blocked requirements, a sentence in six of the records of the repository —
became untrue when the
owner gave it on 2026-12-11. The copy to Docker Hub was made the same evening
(run 48825489280), and the image reads there without a credential. The token
that came with it was called one with full access to the repository; it has no
permission for packages, so the package on GitHub Container Registry stayed
private. And the image being on Docker Hub did not make its two requirements
pass: the documentation does not name the image yet, and nobody has pulled it.

A blocked item is a clock that starts when the blocker goes: write who lifts
it and what has to run first. Read what a token can do from what it did, not
from its label. And when a blocker falls, check the requirement as it is
written again — the blocker was only its first missing part.

Evidence: `CONTINUOUS_INTEGRATION.md`, the section on the commercial registry;
`docs/acceptance/status.txt`, DOCK-010 and DOCK-011; run 48825489280.

## 2026-12-11 — A pass is worth its evidence sentence

Re-reading the rows of the acceptance register that were marked as weak found
one that said a session "was ended cleanly". No run, no fact sheet and no
document of the tree held those words; the session tool clicks Disconnect
without looking. The requirement names the end of a session, so the row was
withdrawn. The requirement itself had been passed for a day on a clause that
led nowhere.

When a row is read again, follow every clause of its evidence to a run, a
record or a document. A clause that leads nowhere is removed, even where the
outcome was probably fine: the register records what was seen, not what is
likely.

Evidence: `docs/acceptance/status.txt`, TST-007; `TEST_REPORT.md`, section 9.

## 2026-12-11 — An evidence file inside an image is scanned as part of that image

The licence lists of the native clients need the two lock files of the applied
RustDesk tree. They were kept under `licenses/` as evidence, and the image
copies that folder beside the licence text. No native client is in the image,
but the scanner found the client's lock file in it and stopped the `security`
run of `d214a04` on six findings of high severity: advisories of a product the
image does not hold. `825bda8` keeps the lock evidence and the two lists out of
the build context, and the scan of the image built from `2b6d108` passed. No
advisory of the client was closed by that.

Keep the evidence of one product out of another product's image. A scanner
reads whatever is in the image and cannot tell a file kept for its information
from a file the product depends on.

Evidence: `ARCHITECTURE_DECISIONS.md`, ADR-009; `security` runs 48805619052 and
48812761103.

## 2026-12-11 — A lock file without a manifest gets alerts whose fix cannot start

The dependency graph of GitHub read the evidence copy of the native client's
lock file, found crates with known advisories, and opened alerts for it. For
nine of them it started a security-update job at 14:44 UTC. Every job failed
with `Cargo.toml not found`: the lock file lies under `licenses/` with no
manifest next to it, because it is a copy kept for the licence job, not a
package that is built there. No pull request was opened, and the alerts stay
until someone acts on them.

A file that a scanner can read is a dependency to the scanner, whether or not
anything is built from it. Before such a file is committed, decide where its
alerts are handled; and an alert whose automatic update cannot run needs a
person, the same day.

Evidence: `DEPENDENCY_GRAPH.md`, section 4.2 (the nine runs); T-030 in
`TASK_REGISTER.md`.

## 2026-12-11 — The secret scan has to run with the rules of the repository

Run without `.github/gitleaks.toml`, the scanner stopped on names of the
symbol table of libsodium in the built bundle: 15 names, as the coordinator of
the project recorded it for this lesson. All of them are covered by the
exception the configuration already holds for that export table. Nothing had
leaked.

A scan without the rules of the repository measures the rules, not the tree.
Run it with them; and when a finding appears, read the rule it trips before
reading it as a leak.

Evidence: `.github/gitleaks.toml` (the exception for the export table of
libsodium); `TEST_REPORT.md`, section 8.

## 2026-12-11 — A major bump of the test toolchain moved the platform it needs

The update of Pest from 4.7.5 to 5.4.0 brought PHPUnit 13, and both need PHP
8.4.1 or newer. The suite was green on PHP 8.5, in the local merges and in the
workflow; nothing failed. The development packages simply do not install on PHP
8.3 any more, which `composer.json` still names as the minimum. A production
installation is not affected: it installs without those packages. Nothing in
the merge showed the new requirement: on the PHP version of the tests the
update resolves and everything passes.

Before a major update of a development tool is merged, read the platform it
requires and compare it with what the project promises. A green suite on one
version of the language says nothing about the others; record what was not
run.

Evidence: `DEPENDENCY_GRAPH.md`, section 4.1; `COMPATIBILITY_MATRIX.md`, the
row on the development tooling (`825bda8`).

## 2026-12-11 — Quick pushes in a row leave a series of revisions unscanned

Twelve pushes reached the default branch in under two hours. The `security`
workflow cancels the older run of the same ref, so eleven of the twelve runs
were cancelled by the next push; only `4d9b016` ran to its end. For the other
eleven revisions there is no finished `security` run. The one failure that
mattered, the image scan on the lock evidence at `d214a04`, was seen because
the next push came 38 minutes later.

A cancelled run is not a pass. When merges come in a series, the workflows have
fully read the last revision only: say so, and let the `security` run of a
revision finish before calling the series checked.

Evidence: `CONTINUOUS_INTEGRATION.md`, the state per revision.

## 2026-12-11 — The workflow and the local runner print different counts for one suite

The console suite printed 2073 passed with 17837 assertions in the workflow on
GitHub, at five revisions from `aba61ee` to `2b6d108`, and 1964 passed with 6
skipped and 12573 assertions in the local runner. Both run `php artisan test`
on the same tree. The records of the day carried the local count alone. Which
tests the local run does not reach was not determined.

Read the count of the environment you cite, and compare the two when both
exist. A count without its runner is not a count of the suite.

Evidence: `TEST_REPORT.md`, section 2.

## 2026-12-11 — Red checks on a fresh pull request: read the step, not the change

The first runs of the pull requests of the dependency updater failed in every
job, at the step that checks the source out; on PRs 4, 6, 8 and 10 that was
before anyone had touched them. The later run on one of the pull requests
(PR #2) was green in `ci`. The cause of the earlier failure was not
determined, so this is not a lesson about a cause: when every job fails at its
first step, the change under test has not run yet. Read that step's log before
reading the pull request.

Evidence: `CONTINUOUS_INTEGRATION.md`, the state per revision (run
48540061433).

## 2026-12-11 — Nothing verified the published image

The `image` workflow has published an image of every push to the default
branch since 2026-12-10. The package is private, and the token of the
engineering machine cannot pull it. The first installation was therefore made
from an image built locally from `076c162`, and everything measured on the
installation measures that image. The published image was installed nowhere.

Install what you publish, once, before the records call a revision deployed.
An image that no one can pull has not been tested as published.

Late on 2026-12-11 two things changed and the lesson stayed. The installation
was upgraded to an image built on the workstation from `ac2e144` (CHG-011):
a different image again, not the one the workflow builds. And the image of
`52b8b91` that the workflow published was copied to Docker Hub, where it reads
without a credential (run 48825489280). No image from a registry has been
installed on the installation.

In the night the installation was upgraded five more times, the last to an
image built on the workstation from `e87467f` (CHG-018), and the image that
the workflow built from the same revision was copied to Docker Hub (run
48863689701). Same revision, two images: the one that runs is still the one
built on the workstation.

Evidence: `KNOWN_LIMITATIONS.md`; `CHANGE_MANAGEMENT.md`, the section on the
private installation; `TEST_REPORT.md`, section 11.

## 2026-12-11 — One token, and three checks that could not be made

The token of the engineering machine can push to the repository. It cannot
read the alerts of the dependency graph (403), write the repository variables
and the secret that the workflow for a real device from an external network
needs, or pull the package of the image. Three checks waited on that: the
advisories, the external-network test, the published image. The token should
be rotated after the project in any case.

Write down, at the start, what the automation's credential can and cannot do.
A check that waits for a permission is not pending work: it is blocked, and it
should be recorded as blocked from the first day.

In the evening of the day the owner gave a token with full access to the
repository and the credential of Docker Hub. Two of the three checks moved: the
external-network test ran and passed, and the image reached Docker Hub. The
third did not move to its end: that token has no permission for packages, the
package on GitHub Container Registry stayed private, and the image of that
registry is still pulled nowhere.

Evidence: `KNOWN_LIMITATIONS.md`, the section on infrastructure;
`SECURITY_AUDIT.md`, section 5; `CONTINUOUS_INTEGRATION.md`, the section on the
commercial registry.

## 2026-12-11 — A lab that may be loaded did not exist when the questions came

The installation is live on a host and behind network equipment that serve
other services, where stress tests are forbidden. So no load, no concurrency
and no soak test was run, and the performance record holds one reading at rest
with nobody using it. The measurements that need a loaded installation have no
place to run.

Build the throwaway installation that may be loaded before the performance
questions are asked, not after: otherwise the day of the records arrives with
no number about a session under load.

Evidence: `PERFORMANCE_REPORT.md`, section 7; T-025 in `TASK_REGISTER.md`.

## 2026-12-11 — Read what a variant starts before citing it

The smoke test has a variant named `external`. In the compatibility matrix it
stood in the row on databases, where it reads as an external database. It is
the variant with ID and relay servers of one's own; no recorded run installed
the product against an external MySQL or MariaDB.

Evidence: `scripts/dev/compose-smoke.sh`; `COMPATIBILITY_MATRIX.md`, the row on
databases.

## 2026-12-11 — A licence gate has to fail, and a crate nobody chose is still distributed

`default_net`, a crate of the upstream tree that the servers and the native
clients were built with, stated no licence anywhere. It came with the tree.
The licence inventory, made a gate that fails closed, found it on
2026-12-10. It was replaced, not waved through: the patch
`docker/patches/hbb_common/0001` drops it from the servers, and
`mac_address` (MIT) reads the hardware address instead;
`clients/mytel-remote/patches/hbb_common/0002` and `patches/rustdesk/0011` do
the same for the native clients (2026-12-11). Two crates of nearly the same
name are not one crate: `default-net` from `rustdesk-org/netdev`, which the
client keeps, states MIT and carries its licence file. `hbb_common` itself
still states no licence, and the gate stays red until the owner decides.

Gate only what is distributed; read the manifest of each crate yourself; and
let an acknowledgement be an entry of the owner in a file with a history,
never a quiet exception in a script.

Evidence: `LICENSING.md`, sections 3, 6 and 7.

## 2026-12-11 — The installed product is the test: two defects a green pipeline did not see

The sign-in page answered 200 on the first private installation, and three of
the twelve files it linked answered 404: the ignore file of the build context
left out every directory named `vendor` — it meant Composer's — and with it
nine tracked files of the console's public assets (DEF-019). The mark of the
browser client was not in the image either, and had not been since the first
image: the build writes code only, the image file lived in the committed
directory that the build replaces, and so it reached neither the context nor
the image (DEF-021). Both were found on 2026-12-11 by looking at the installed
product — one by opening the page in a browser, one by a check written for
another defect. The end-to-end tests asked the pages and the health endpoints,
never the files a page links.

A page that answers 200 has proven nothing. Follow the links of a page and
require each to be served as what it is (both tests do since). Read a pattern
of the build context as a claim about every file of that name, everywhere.
And carry into the image, by an explicit step, what is not code: a guard on
the source tree does not see the image.

Evidence: `DEFECT_REGISTER.md`, DEF-019 and DEF-021; commits `58151bc`,
`5426f1e` and `076c162`; the smoke test counted 112 checks at `076c162`.

## 2026-12-11 — "It works" right after a start proves nothing about the next start

`MYTEL_REMOTE_HSTS=on`, exported in the shell that ran the installer, reached
the containers of that run, and the header was sent: the container engine
hands the environment of the caller to every container. After the next start
of the stack from the tool's own command the header was gone. The installer
writes a fixed set of keys into the settings file, this one is not among them,
and nothing in the output said so (DEF-022; resolved on the default branch
since `16850f6`, measured on the GitHub runner at `2b6d108`). It was found
because the header was read back after a restart.

A setting that is not in the settings file is not a setting. Read a setting
back after a restart, not after the change. An installer must keep every
variable of its own prefix, or refuse it and say where it belongs.

Evidence: `DEFECT_REGISTER.md`, DEF-022; `CHANGE_MANAGEMENT.md`, CHG-006.

## 2026-12-11 — A scan that read nothing is not a pass

A scanner can end with "nothing found" because there was nothing to scan. The
secret scan of this repository reads Git history, and `CONTINUOUS_INTEGRATION.md`
warns that it cannot read a Windows worktree from inside the Linux
environment: where the scanner cannot read the tree, it has nothing to count.
The scans before the pushes of 2026-12-11 are recorded with what they covered
(20 commits for the range of `f6588ae`, 2 for `aba61ee`) and found no leak.

Read the count of what was scanned next to the verdict. Zero scanned is a
failed run, whatever the exit code says.

The run that showed this is in the record of the main session, not here.

## 2026-12-11 — A read-only check can fail because the tool cannot read the tree

A check that only reads changes nothing, so it looks harmless to run
anywhere. One failed inside a container, and the cause was not in the tree:
Git could not read the working copy from inside the container. The repository
records a case of the same family: the secret scan cannot read a Windows
worktree from the Linux environment because its Git link is a Windows path
(`CONTINUOUS_INTEGRATION.md`).

When a read-only check fails in a container, ask first whether the tool could
read the tree at all. Then run it where the tree is readable (a copy, a clone
on the Linux side) before reading the failure as a finding on the code.

The check that showed this is in the record of the main session, not here.

## 2026-12-11 — What worked

- **The product's own installer, run for real.** On the first installation
  it found what no pipeline asked for: DEF-019, DEF-021 and DEF-022. A fourth
  defect of the same day, DEF-020, was found by looking at the pages in a
  browser.
- **A guard measured red before it is trusted green.** The brand guards were
  run against the tree before the fix (5 of 7 failed) and after it. A new test
  that has never failed has not been shown to test anything.
- **The change on the shared equipment, as prepared.** One rule at a time,
  the rollback armed first, the health checks of the other services read
  before and after and identical. The counting of the rules and the read-only
  rehearsal of the days before were part of this change.
- **A temporary account for each test, removed after it.** Each run of the
  external-network test worked with an administrator account made for it. The
  account, the device and its rows of the session table were removed
  afterwards; the rows of the audit table stayed as the record.
- **The device outside, on a computer of GitHub.** The workflow started the
  project's own headless test device on a runner of GitHub, with the variables
  and the secret it reads in the settings of the repository. The registration
  over the public Internet was proven without a second site.
- **A backup tested before the schedule was trusted.** The daily schedule was
  switched on only after a manual backup had been made and tested by the tool
  (CHG-012). The first automatic run is still to be seen.
- **An image checked before it was trusted.** The image for the upgrade was
  built from a revision that had passed the Compose smoke test, uploaded, and
  checked by its digest and its identifier on the host before the update ran;
  the image before it stayed on the host as the target of the rollback
  (CHG-011).

## 2026-12-10 — Test the scripts with the shell of the platform, not with the developer's

The first macOS build stopped in the first step: `declare: -A: invalid
option`. The shell of macOS is still bash 3.2; the build kit had only been
run with bash 5. A real bash 3.2 image costs one container run
(`scripts/ci/kit-bash32.sh`, now a job of `ci`). ShellCheck does not catch a
feature of a newer bash.

## 2026-12-10 — "Skipped" is a result that has to be read

Three direction tests had been skipped since the first Persian pass, with the
message "the layouts print no dir attribute yet". When the layouts did print
it, they stayed skipped: the guard matched `<html … dir=` in the Blade source
and stopped at the arrow of `app()->getLocale()`, which contains `>`. Nobody
had looked at the skip count for two integration waves. A test that waits for
other work needs a date and an owner, and a skip count that does not go down
is a finding.

## 2026-12-10 — Run the suite on the second database, not only in continuous integration

The tenancy package was developed against MariaDB only. On MySQL, two tests
compared a JSON column as text: MySQL stores JSON in its own spelling,
MariaDB keeps the text as written. The `ci` workflow runs both databases and
caught it at the push; the local work of the package had not. Run both
locally before integrating a package that touches the database.

## 2026-12-10 — A made-up password in a test is a finding; fix it before the push

Eight literals in a new test file stopped the secret scan. The commits were
not published yet, so the history was rebuilt with the factory constant
instead of adding an eighth exception to the scanner's allow-list. Order:
scan before the first push of a branch, and never weaken the scanner for
something that can be fixed in the source.

## 2026-12-10 — An advisory database can be wrong in both directions

- `composer audit` on the developer machine listed two advisories for the
  framework that do not affect the locked release: the database writes the
  ranges of two branches in one line, which Composer 2.11 reads as unbounded.
  Checked against the GitHub Advisory Database, then decided.
- The same day, six real advisories appeared for the framework and five for
  the HTTP client; the weekly schedule of the security workflow would have
  found them days later. A push runs the audit, and the audit is part of the
  definition of green.
- A major version is not a security fix: the first update attempt moved the
  HTTP client from 7 to 8. Pin the fix to the same major with a temporary
  constraint (`--with package:^7.17.4`) and keep the diff small.

## 2026-12-10 — Parallel agents share one account limit

Six work packages stopped at once when the account reached its five-hour
limit. Their uncommitted work stayed on disk and was resumed later without
loss, because each package had been told to commit after every green
sub-step. Keep that rule, and do not run more packages in parallel than the
work can absorb.

## 2026-12-10 — A waiting loop needs a condition that can become true

Two background loops waited for hours on conditions that could never be met
(the test summary line did not start where the pattern expected; `gh run list`
prints titles, not commit ids). Filter on `--json` fields (`headSha`,
`status`), bound the number of attempts, and stop a loop that has lost its
purpose.

## 2026-12-10 — Read the failure through the annotation, then the log

GitHub shows "Process completed with exit code 2" and the reason in the next
line, or only in the job's annotations ("The job was not acquired by Runner
of type hosted": capacity, not a defect). Check the annotations of the job
first, then the failing step's lines. A job that was cancelled with no step
listed never ran.

## 2026-12-10 — What worked

- Vendored upstream trees with pinned tags: every MyTel change is visible as
  a diff against the tag, and the baseline run of the untouched upstream
  (1217 tests green) gave a known starting point before the first change.
- One throwaway-container test runner for every worktree (named volumes keyed
  by the worktree path): several packages ran their suites at the same time
  on one machine without a single dependency installed on it.
- Locking the localization rule into a command (`lang:check`, English and
  Persian must mirror each other) kept 2361 keys in step across the packages
  that all added strings.
- A headless real-device rig and a reference instance let the browser client
  be verified end to end before any product image existed.
- Preparing the router change as a script with expected counts, health checks
  and an armed automatic rollback, and rehearsing its read-only half against
  the real device, found two command errors before anything was changed.

## 2026-12-09 — Count the rules before planning a change on shared equipment

The public address named for the product is also the peer of a live voice
tunnel on the same router: a change that treated the address as free could
have broken production voice. The read-only inventory (rule counts per
service prefix, static DNS entries, schedulers, load) showed the sharing
before any command was written. The change plan therefore adds rules for the
product's ports only, each with its own comment prefix so that the rollback
removes exactly those rules, and its health checks include the voice
tunnel. Never plan a network change from a diagram; count the rules.
