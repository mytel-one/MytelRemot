# MyTel Remote — Lessons learned

What went wrong or better than expected, and what the next product should do
differently. Each lesson names the evidence it comes from. New lessons go on
top with their date.

Last updated: 2026-12-11.

## 2026-12-11 — A licence gate has to fail, and a crate nobody chose is still distributed

`default_net`, a crate of the upstream tree that the servers and the native
clients were built with, stated no licence anywhere. Nobody on this project
chose it. The licence inventory, made a gate that fails closed, found it on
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
and nothing in the output said so (DEF-022, open). It was found because the
header was read back after a restart.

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
