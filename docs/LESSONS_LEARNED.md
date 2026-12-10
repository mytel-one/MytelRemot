# MyTel Remote — Lessons learned

What went wrong or better than expected, and what the next product should do
differently. Each lesson names the evidence it comes from. New lessons go on
top with their date.

Last updated: 2026-12-10.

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
