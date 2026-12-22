# MyTel Remote — Test report

Report of 2026-12-11 for the default branch. It was written four times that day:
a first pass for `aba61ee`, a second in the evening for `2b6d108`, a third
late in the evening for `52b8b91`, which adds what the external-network test
and the upgrade of the installation showed, and a fourth in the night for
`e87467f`, which adds the six further upgrades of the installation and its
rollback, the reads of its public surface that came with them, and what the
runs on GitHub said. It
lists, per layer, what was run, on which revision, and with what result. A
result that stands from an earlier pass keeps its revision; a result of a
later pass names its source.

Every count comes from a recorded run: a fact sheet of the main session or of
the coordinator of 2026-12-11, a run on GitHub that was read for this report
(named by its number), or a document of this repository (named where it is
cited). The third pass also read two private records of the evening that the
fact sheet of the day points to: the output of the cleanup after the
external-network tests, and the result files that the session tool wrote. The
fourth pass read on GitHub, on 2026-12-11 at 18:53 UTC, at 19:40 UTC, at
19:56 UTC and again at 20:27 UTC,
the runs of the commits from `15ef64a` to `e87467f` job by job, and the summary
lines of the `ci` runs of `f1eb810`, `74e0ab1` and `e87467f`; and the three result files
the coordinator wrote in the night (the last with its final part). The author of this report ran no test; this is a record of the runs of
others. Where the revision of a run was not recorded, this report says so.

**Update of 2026-12-21 for `a6fea97`, the commit of the tag `v1.0.3`.** Section 12
holds what was run for the release `1.0.3`: the workflows on GitHub, five fresh
machines of the test lab with the files of the tag and the published image, and
the sessions of the browser client, among them one from a network outside. The
sections before it stand as they were written on 2026-12-11 and 2026-12-13.

**This is not an independent review.** The runs were made by the engineering
agents and by the main session, each on its own work (self-checks), and by the
workflows of the repository on GitHub. The owner ended the independent review
on 2026-11-13; no independent review of anything has taken place since, and
the review cycles of the directive are open (`docs/RELEASE_CHECKLIST.md`).

## Update of 2026-12-21 — the console brought to CortenDesk `v1.24.2`, and the tree it was checked on

Written on 2026-12-21 by the agent that made the change, from runs it made
itself in the work tree of `wp/upstream-sync`: the merge of `v1.24.2` stood
resolved and staged on `3e0307d` (`MERGE_HEAD` = `78e3bb4`, the squash commit
of the release), and nothing was committed. A self-check, like the rest of
this report. The PHP sources and the lock files did not change after the
first two rows; the documents of the sync were finished while the console
suite ran, so the tests that read one of them (the contract of the API) ran
again on the final tree (third row). The logs are in the private folder
`MytelRemote-work/tmp/` of the workstation (`php-*-final.txt`,
`us-static-run.txt`, `wc-*-final.txt`, `proof-final.txt`, `installer-tests*.txt`,
`gate-check.txt`, `shellcheck-ci.txt`, `licence-inventory-write.txt`,
`installer-tests-full.txt`).

| What was run | Where | Result |
|---|---|---|
| The console suite on MariaDB 10.6: `wtest.cmd MytelRemote-wt\upstream-sync mariadb`, which is `scripts/dev/test-php.sh mariadb` (`composer install`, `php artisan test`, `php artisan lang:check`) | WSL; the containers `mytel-remote-php-dev:local` (PHP 8.5.13, Composer 2.11.3) and `mariadb:10.6` | `Tests: 2332 passed (20276 assertions)`, `Duration: 169.42s`; `2522 keys, 15 languages, no drift.` A run before two files were formatted with Pint gave the same: 2332 passed (20276 assertions), 147.30 s |
| The console suite on MySQL 8.4: the same with `mysql` (container `mysql:8.4`) | WSL | `Tests: 2332 passed (20276 assertions)`, `Duration: 288.84s`; the same line of `lang:check`. **A first run had one failure:** `Tests: 1 failed, 2331 passed (20276 assertions)`, in `DeviceDetailTest`, "it writes the length of a session in words". Its `assertDontSee('4m')` met the letters `4m` inside the random identifier of the Livewire component on the page: the message of the failure shows the end of that identifier, `…Y2Qd4mC4x…`, right before `wire:name="device-detail"`. A test of this project that the merge does not touch, which fails by chance — by a rough count once in two hundred runs — and passed in the three other whole runs of the day. Not fixed by this change |
| `php artisan test tests/Feature/MyTel/Api` on MariaDB, after the last change to a document | WSL | `Tests: 161 passed (8304 assertions)`, `Duration: 18.92s` |
| `composer validate --strict`; `composer audit --locked`; `scripts/ci/lib/composer-audit-run.sh` (the audit of the `security` workflow, with its documented exception) | the PHP container, on the staged `composer.lock` | `./composer.json is valid`; `No security vulnerability advisories found.`; `0 advisory(ies) reported, 0 left out, 0 open; locked packages: 135.` The same audit on the lock before the sync, the same day: `Found 30 security vulnerability advisories affecting 9 packages` (`DEPENDENCY_GRAPH.md`, section 4.3) |
| PHPStan as the `ci` workflow runs it: `vendor/bin/phpstan analyse --configuration=phpstan.neon --no-progress --memory-limit=1G` | the PHP container | `[OK] No errors` |
| Pint on the 19 PHP files the merge touches (`vendor/bin/pint --config pint.json --test`, the files `scripts/ci/pint-changed.sh` would find) | the PHP container | `PASS ... 19 files`. Two were not clean as the merge left them — `app/Services/OidcUserResolver.php` (two arrays written over two lines) and `tests/Feature/WebClientBootstrapTest.php` (fully qualified names) — and were formatted with Pint; Pint run on the merge result as it was before gives the staged file of each, by blob id |
| The browser client: `npm ci`, `npm run typecheck`, `npm test`, `npm audit`, `npm run build` | Windows, Node 24.21.0 and npm 11.19.0, in `upstream/cortendesk/webclient` | `npm ci`: `added 66 packages`, exit 0 — on the lock file of upstream it refuses: `EUSAGE`, eight entries out of sync with our `package.json`; type check: exit 0; `Test Files 78 passed (78)`, `Tests 802 passed | 1 skipped (803)`; `found 0 vulnerabilities`; the build wrote the six staged files of `public/rdclient/` byte for byte |
| The proof that the merge kept every local change: `MytelRemote-work/diag/us-proof.txt` | Windows, on the index | `RESULT: PROVEN`. 42 paths: 33 merged as text, with the local delta unchanged and 74 regions of upstream intact; `webclient/src/core/contracts.ts`, the one line both sides changed, is upstream's line plus exactly our insertion; 2 files formatted after the merge (the row above); 8 made again (`composer.lock`, `webclient/package-lock.json`, six built files). The index differs from `3e0307d` in those 42 paths and in the 17 local edits of the sync, and in nothing else. Three runs with a wrong file in the place of a right one end `RESULT: NOT PROVEN` (an upstream change missing; a local change lost; a local change lost in one file while all others are right) |
| The new setting `CORTENDESK_WEBRTC_HAIRPIN_CIDRS` in the cached configuration: `php artisan config:cache` with the variable in the environment of the start, then a reading with the variable taken out of the environment of the process | the PHP container | `configuration cached: yes`; the cached configuration holds `'203.0.113.0/24, nonsense, 198.51.100.7'`; `IceServers::hairpinCidrs()` returns `["203.0.113.0\/24","198.51.100.7\/32"]` |
| The unit tests of the installer: `native-local.py installer-tests --tree upstream-sync` (`scripts/dev/test-installer.sh`, Debian 12 and Ubuntu 24.04) | WSL, containers without a network | `The installer tests passed.`, exit 0; on each of Debian 12 and Ubuntu 24.04: `408 checks, 0 failed.`, `76 checks, 0 failed.`, `324 checks, 0 failed.` (`Unit tests on debian:12: passed`, `Unit tests on ubuntu:24.04: passed`) |
| The version gate: `native-local.py gate-check 1.0.2 --tree upstream-sync` | WSL | `stale=0`, exit 0 |
| The acceptance records after the change to ARC-001: `scripts/acceptance_report.py` (regenerate), then `--check` | Windows | `check rc=0`; `VERIFIED_REQUIREMENTS: 54`, `NOT_RUN: 299`, `FAILED: 0` |
| ShellCheck as the `ci` workflow runs it: `native-local.py shellcheck-ci --tree upstream-sync` | WSL, container | exit 0, no finding |
| The licence inventory: `native-local.py licence-inventory --tree upstream-sync --write` | WSL, container | `Written: licenses/inventory.json (813 components) and licenses/INVENTORY.md.` and the verdict of the job: `OK: every runtime component carries a licence that is verified and admitted.` (the note on `hbb_common`, acknowledged by the owner, is unchanged) |

Counts against the release `1.0.2` (GitHub, `cdc1ada`): the console has 11
tests more (2321 → 2332), the browser client 11 (791 passed → 802), the
languages the same 2522 keys.

Not run: the workflows on GitHub (nothing was pushed), the servers (`cargo
test`: their tree did not change), the image and its scan, gitleaks, the
end-to-end test of the installer, the native client builds, a session in a
browser between two parties on one network behind a NAT, and the console
suite on PHP 8.3, 8.4 or 8.6.

## Update of 2026-12-13 — the release `1.0.2`: both one-line installers from the public release, and the evidence of the release

Written on 2026-12-13 (at night, time of the workstation), by the main
session, from runs it made or read itself. A self-check, like the rest of this
report. The release is the tag `v1.0.2` on `cdc1ada`. A result that stands
from an earlier update keeps its revision there.

| What was run | Where | Result |
|---|---|---|
| `ci`, `security`, `image`, `ops-e2e` | GitHub, at `cdc1ada` (runs 49127579449, 49127579464, 49127579447 and 49127579519) | all four green at the first attempt. The console: 2321 passed, 20238 assertions, on MariaDB 10.6 and on MySQL 8.4; "2522 keys, 15 languages, no drift"; the browser client: 78 files, 791 passed, 1 skipped. In the two build jobs the label of version was written as the installers name it |
| `image`, on the tag `v1.0.2` | GitHub, run 49130153869 | green: the image of both architectures, digest `sha256:db3960f4b83dc38d1fd95193771fea1b06a7a12f7b259eba9c55cd4727d6a973` (tags `1.0.2`, `1.0`, `latest`), the two bundles, and the draft release. The new step of the `release` job read the label on the published image before it attached anything: `linux/amd64 1.0.2` and `linux/arm64 1.0.2` |
| `security`, on the tag `v1.0.2` | GitHub, run 49130153938 | green |
| The copy to Docker Hub | GitHub, the manual job on the tag, run 49132216657 | green. Read from the workstation without a credential: `dashsaman/mytel-remote:1.0.2` and `:latest` have the digest above, and on both architectures the label of version is `1.0.2` and the revision `cdc1ada5acef0f8e2109cbb2464a6da79415bc80` |
| The files of the draft | the workstation | the four scripts of the release are, byte for byte, the files of the tag; the four checksum files hold (66,546,798 bytes for the amd64 bundle, 63,897,342 for arm64) |
| Round 1 of the lab: both installers with the files of the release, from a private copy that has the names of the release, and the image the workflow published | four fresh machines, started again from their cloud images: Ubuntu 22.04, Ubuntu 24.04, Debian 12, Debian 13 | **4 of 4 installations, each in one run.** The Docker way on the two servers that had no Docker: exit code 0 after 637 s (Ubuntu 22.04, the address in place of the folder of the releases) and 589 s (Debian 13, the address of the folder of the version). The way without a container: after 24 s and 161 s. **4 of 4 checks.** On the Docker way the container runs `dashsaman/mytel-remote:1.0.2` and the revision above, `doctor` passed every check with the one warning that no address is set, and a backup was made and verified. Without a container: the release `1.0.2-cdc1ada`, every service active, every check of `doctor` ok |
| The publication | GitHub, 2026-12-13 at 16:25 UTC | the release `v1.0.2` is published, marked as a pre-release at first, with ten files |
| `release`, its first run, on the event of the publication | GitHub, run 49133937909 | **red** in its first job (DEF-081). Nothing was attached |
| `release`, by hand, from the default branch at `ed277fc` | GitHub, run 49135362554 | green: the first job; the console suite on MariaDB 10.6 and on MySQL 8.4 and the browser client (the jobs of `ci`); `SHA256SUMS`, `build-info.json` and the two SBOMs attached; the verification download from the public addresses |
| The release as a customer reads it | the workstation, with no credential, from the public addresses | 14 assets. The 13 lines of `SHA256SUMS` all hold. `build-info.json`: version `1.0.2`, tag `v1.0.2`, `prerelease: true` at that hour, the source commit and the image digest above, "no release artifact is signed" |
| Round 2 of the lab: the two commands of the README as they stand, from the public release, with no variable set | four fresh machines, started again from their cloud images | **4 of 4 installations:** exit code 0 after 986 s (Ubuntu 22.04, no Docker before), 916 s (Debian 13, no Docker before), 334 s (Ubuntu 24.04) and 531 s (Debian 12). **The checks after them:** version `1.0.2` on the four, every service and container up, `doctor` passed every check. On two machines one request of the sign-in step of the check passed its 15 seconds (the observation below) |
| `ci`, `security`, `image` | GitHub, at `ed277fc` (runs 49135344389, 49135344394 and 49135344416) | green |
| The official installation, updated to the published image (CHG-020) | the installation of the owner, 2026-12-13 at 17:08 UTC | `dashsaman/mytel-remote:1.0.2` pulled from Docker Hub with the digest above; a backup made by hand and verified before it; the container of the console made again; healthy; `doctor`: all checks passed, 0 warnings; over the public name: readiness 200, the sign-in page 200, one `Strict-Transport-Security` header, plain HTTP 308 |
| The release made a full release, and `release` by hand once more | GitHub, 2026-12-13 at night, run 49148429834 | green in every job. The owner made `1.0.2` a full release; the notes of the release were rewritten, and the evidence of the release was written again. Read once more from the public addresses with no credential: 14 assets, 13 of 13 checksums holding, `build-info.json` saying `prerelease: false` |

**An observation of round 2, and what it is.** In the checks after the public
commands, the sign-in of the administrator did not finish in the 15 seconds
the check allows, on two machines: on Ubuntu 24.04 the page after the
sign-in, on Debian 13 the request of the sign-in itself. The installations
were well. The same four machines were then asked again:

- The sign-in itself, `POST /login`: 0.35 s to 0.42 s, 24 times out of 24, on
  the four machines. It is one bcrypt check, of the 12 rounds the
  environment of the product names; nothing on that path waits for anything
  else (read in the code: `AuthController::login`).
- The page after it: 0.06 s to 0.08 s. Readiness: 0.013 s to 0.03 s.
- The sign-in page, `GET /login`: 10 s to 14 s on the four machines at four
  requests made at the same moment, and 0.05 s to 0.08 s right after; 1.4 s
  and 0.7 s at another minute, after eighty seconds of quiet. So it is not
  one costly thing that is kept for a while: the machines are slow together,
  at some minutes.
- Why together: the host of the lab is itself a virtual machine, and these
  four run inside it. Since it started, the host lost 10 % of its time to
  its own host. Since the machines started, each had spent 14 % to 24 % of
  its time waiting for the disk, and in single seconds of the readings made
  then 9 % to 65 %, with a process blocked and the processors idle (all read
  with `vmstat`).
  The wait is inside the serving of the page, not in front of it: on the
  Docker way the time the client sees is the time the web server reports. In
  a quiet three minutes, a request every fifteen seconds and no wait for the
  disk, all of 24 requests took 0.04 s to 0.07 s. What waits for the disk in
  a slow minute was not captured.
- On the official installation, which is not on that host: the sign-in page
  in 0.32 s to 0.46 s, five times in a hundred seconds, and in 0.74 s to
  0.80 s over the public name after its update.

Nothing was changed in the product for it. One question of the product on a
slow disk stays open, and it is not measured: the console commits to its
database with the full synchronisation of SQLite (`busy_timeout`,
`journal_mode` and `synchronous` are not set in its configuration, so the
defaults hold), and the cache of the compiled pages of PHP is cold at every
start of the console (OPcache is on and does not look at the files again;
there is no file cache and no preload). It is among the next actions of the
project.

What this update does not show: the bundle for arm64 on a machine of that
architecture; a certificate from Let's Encrypt through the way without a
container; a session with a device on an installation made from this release
(the list is in `INSTALL_NATIVE.md`); and the `release` workflow on the event
of a publication. Its first run on that event failed (DEF-081); the
correction has run by hand only, and runs on the event at the next release.

## Update of 2026-12-13 — the tag `v1.0.1`: the Docker way on real machines, and the version the published image names

Written on 2026-12-13 (at night, time of the workstation), by the main session,
from runs it made or read itself. A self-check, like the rest of this report.
The tree of this update is `1.0.2`; `v1.0.1` is the tag described below, and it
is not published either. A result that stands from an earlier update keeps its
revision there.

| What was run | Where | Result |
|---|---|---|
| `ci`, `security`, `image`, `ops-e2e` | GitHub, at `94625b6` (runs 49119352981, 49119352905, 49119352916 and 49119352924) | all four green at the first attempt. The console: 2321 passed, 20238 assertions, on MariaDB 10.6 and on MySQL 8.4; "2522 keys, 15 languages, no drift"; the browser client: 78 files, 791 passed, 1 skipped |
| `ops-e2e`, before that | GitHub, at `65ecbfc` (run 49115803564, two attempts) | red. First attempt: the variant with TLS of the Compose test did not bring the stack up (the container of the proxy stayed "created"); the run was made again and that job passed. Second attempt: the end-to-end test still compared with `1.0.0`, which it held as a fixed string. `5695d49` deals with both: the test reads the version from the tree, and the Compose test prints the last lines of Compose when the stack does not start. The failure of the TLS variant was seen once and is not explained |
| `image`, on the tag `v1.0.1` | GitHub, run 49122313735 | green: the image of both architectures (digest `sha256:806a47f64ca083ba5729962932a9a5221cce2caf09948e20e671161835091f0c`, tagged `1.0.1`, `1.0`, `latest`), the two bundles, the version gate, and a draft release with ten files. **Not published:** DEF-080 |
| `security`, on the tag `v1.0.1` | GitHub, run 49122313675 | green |
| The copy to Docker Hub | GitHub, the manual job on the tag, run 49122594530 | green: `dashsaman/mytel-remote:1.0.1`, `1.0` and `latest` |
| The way without a container, with the files of `v1.0.1` | four fresh machines of the test host, started again from their images, from a private copy of the folder of the release; Ubuntu 24.04 and Debian 12 | **2 of 2**: exit 0 after 28 s and 181 s (logrotate added on Debian 12); `MYTEL_REMOTE_VERSION=1.0.1` and the release `1.0.1-94625b6` on each; the checks of the update below all passing |
| The Docker way, with the files of `v1.0.1`, on servers without Docker | the same round: Ubuntu 22.04 and Debian 13, "docker before: none" | **0 of 2**, and the correction of DEF-079 did its part on both: the installer added the repository of Docker under the code name, installed Docker Engine and its Compose plugin from `download.docker.com`, and pulled the image. Then it refused the image, exit code 8 after 682 s and 659 s: "reports version v1.0.1, not 1.0.1" (DEF-080). Nothing was installed |
| The version the published image names | the same machines, `docker image inspect` on `dashsaman/mytel-remote:1.0.1` | `v1.0.1`; the revision on the image is `94625b6f24595dd124a5e24ed3dd5ddf22985539` |
| The same image with its label written as the installer names a version (one label on top of it, nothing else), installed by the installer of `v1.0.1` | the same two machines | **2 of 2**: exit code 0 after 20 s and 21 s, "The console is up and healthy" |
| The checks after that installation | the same two machines | ready 200, sign-in 200, the WebSocket 101; `POST /login` 302 and the page after it 200, "Overview \| MyTel Remote"; the old name on no page but once, in the attribution of the licence; `doctor`: "All checks passed (1 warning)", the one being that no address is set for clients; a backup made and verified ("The backup can be restored."); Docker 29.10.2 with Compose 5.8.1; the container runs the revision above, console 1.24.0, server 1.5.1 |
| The unit tests of the installers, with the correction of the label and `1.0.2` | workstation, in the local runner, Debian 12 and Ubuntu 24.04 | **408 + 76 + 324 checks, 0 failed** on each |
| ShellCheck; actionlint; the version gate of the release job | workstation, this tree | 49 scripts, no finding; the two workflow files, no finding; `stale=0` for 1.0.2 |

One job of the round is not in the table, because it says nothing about
the product: job 003 gave the bootstrap no address while it fetched the
bootstrap itself from the private copy, so the bootstrap asked GitHub for
the files of a draft and stopped with exit code 10. It was a mistake of the
round, made right in the job after it.

What this update does not show: the Docker way in one run from a machine
without Docker to the end (on the two machines the installer of `v1.0.1`
did the first part, and a corrected label the rest); the label the
workflow writes after its correction (the workflow changed in the tree and
has not run on a tag since); and the two commands of the README against a
public release (none is published). The three are run with the files of
`v1.0.2` before that release is published, and recorded in the update
after this one.

## Update of 2026-12-13 — the tag `v1.0.0`, and what the machines of the test host found in its files

Written on 2026-12-13 (in the evening, time of the workstation), by the main
session, from runs it made or read itself. A self-check, like the rest of this
report. The tree of this update is `1.0.1`; `1.0.0` is the tag described
below. A result that stands from an earlier update keeps its revision there.

| What was run | Where | Result |
|---|---|---|
| `ci`, `security`, `image`, `ops-e2e` | GitHub, at `ebcb19b` (runs 49106185986, 49106185957, 49106185963 and, started by hand, 49106239992) | all four green. The console: 2321 passed, 20238 assertions, on MariaDB 10.6 and on MySQL 8.4; "2522 keys, 15 languages, no drift"; the browser client: 78 files, 791 tests, 1 skipped |
| `image`, on the tag `v1.0.0` | GitHub, run 49108816708 | green: the image of both architectures (digest `sha256:56401421b48cf95f23111f1b431e8f5fa873533b22ac25c457cc7261b090725c`, tagged `1.0.0`, `1.0`, `latest`), the two bundles, the version gate, and a draft release with ten files |
| `security`, on the tag `v1.0.0` | GitHub, run 49108816705 | green |
| The copy to Docker Hub | GitHub, the manual job on the tag, run 49109113069 | green: `dashsaman/mytel-remote:1.0.0`, `1.0` and `latest` |
| The files of the draft | the workstation, downloaded with the account of the project | the four checksum files hold; amd64 bundle 66,536,508 bytes, arm64 bundle 63,897,540 bytes |
| The way without a container, with the files of the tag | four fresh machines of the test host (as in the update below), from a private copy of the folder of the release; the command of the guide | **2 of 2**: Ubuntu 24.04 (23 s) and Debian 12 (126 s, logrotate added), exit 0. On each: `MYTEL_REMOTE_VERSION=1.0.0`, the release `1.0.0-ebcb19b` on the disk, and the checks of the update below all passing |
| The Docker way, with the files of the tag, on servers without Docker | the same round: Ubuntu 22.04 and Debian 13 | **0 of 2.** The installer stopped at "Installing Docker Engine and its Compose plugin", exit code 10, after 136 s and 108 s (DEF-079). A first attempt had given the bootstrap the address in the form the other bootstrap takes: exit code 10 at once (DEF-078) |
| What the machines reach | the same machines, by curl | `download.docker.com` 200; the registry of Docker Hub 401 (as without a credential) and its token service 200; the registry of GitHub 401; `raw.githubusercontent.com` 200; the folder of the repository of Docker: `jammy`, `noble`, `bookworm`, `trixie` 200, and `22.04`, `24.04`, `12`, `13` 404 |
| The unit tests of the installers, with the two corrections and `1.0.1` | workstation, in the local runner, Debian 12 and Ubuntu 24.04 | **408 + 76 + 322 checks, 0 failed** on each; 25 checks more than before (21 on the suite of the repository of Docker, 4 on the address of the files of a release) |
| ShellCheck; the version gate of the release job | workstation, this tree | no finding; `stale=0` for 1.0.1 |

The Docker way on a server without Docker was not run again with the
correction when this was written; it is run on the files of the tag `v1.0.1`
before that release is published, and its result is recorded in the update
after this one. Nor were the two commands of the README run against a public
release: none is published.

## Update of 2026-12-13 — the installation without a container, the name of the product in every language, and the tree it ends on

Written on 2026-12-13 (in the afternoon, time of the workstation), by the
main session, from runs it made or read itself. A self-check, like the rest
of this report. The tree holds five merges into the default branch since
`72cb07a`: `95e2c3d` (the installation without a container, the `bundle` and
`release` jobs, the guides and the READMEs), `4e66a4b` (the console and the
browser client name the client by the product's own name in every language),
`fc22f0a` (the version gate of the release job; the second bootstrap names its
version to the installer), `413f7c7` (the records, with two corrections that
the runs below asked for: `6014813`, eight lines of Hungarian and Slovak, the
English fallback of the browser client, two tests; and `a1092d1`, the
installer adds logrotate to a machine that lacks it), and the merge of this
record, which carries the correction of what `ci` found at `413f7c7` (DEF-077:
the browser client fills the placeholder of the product name). A result
that stands from an earlier update keeps its revision there; this part names
its own.

| What was run | Where | Result |
|---|---|---|
| Installer: unit tests (both installers, both bootstraps) | workstation, the tree of `7466f00` | 408 + 76 + 297 checks, 0 failed. Not run again by hand after `a1092d1`, which adds one function to the installer without a container; that function ran for real on the two Debian machines below |
| The Docker way, end to end, from an image of the working tree | workstation, `debian:12` with systemd | 249 checks, 1 failed: the one that compares the version in the label of the image, which names a test build of the workstation and not a release. Not a fault of the product: `ops-e2e` passed on GitHub at `95e2c3d` |
| Console (PHP, Pest) and `lang:check` | workstation, the tree of `6014813`, MariaDB 10.6 and MySQL 8 | both passed on both; **2522 keys, 15 languages, no drift**. The count of tests of these runs was not kept; the count on GitHub is in the `ci` run of this tree |
| Static analysis of the workflows (actionlint) and of the shell scripts (shellcheck) | workstation, the files of these merges | no finding |
| `ci`, `security`, `image`, `ops-e2e` | GitHub, at `95e2c3d` (runs 49094484655, 49094484654, 49094484679 and 49094484648) | all four green. `image` built the image of both architectures and the first two bundles |
| `image` | GitHub, at `fc22f0a`, run 49096492910 | green: the image and the two bundles |
| `ci` | GitHub, at `fc22f0a`, run 49096492856 | **red**: six console tests and the translation check (DEF-077). Corrected by `6014813`, which is in this tree; `security` (49096492857) and `ops-e2e` (49096492924) were green at that commit |
| `ci` | GitHub, at `413f7c7`, run 49102940615 | **red on one test of the browser client**, which expected the old name in an English line (DEF-077). Corrected in this tree; the `ci` run of this tree is the proof. `ops-e2e` was started by hand at that commit (49103008214), because the push touched none of its paths |
| Browser client: type check and tests | workstation, in a container of Node 24, this tree | **78 files passed; 791 tests passed, 1 skipped** (one test more than before: the placeholder of the product name in `tl` and `tn`) |
| The installation without a container, on real machines | a test host of the owner: four machines with KVM, x86-64, each started from the cloud image of its maker with its checksum checked — Ubuntu 22.04.5, Ubuntu 24.04.5, Debian 12, Debian 13 | **4 of 4.** The bundle that GitHub built for `fc22f0a` (amd64), installed by the command of the guide, with a private copy of the folder of a release in the place of the release. From the bootstrap to the end: 25 s, 23 s, 142 s and 148 s (the two Debian machines had logrotate added first); exit 0 on each. On each: every unit active, readiness 200, sign-in page 200, the WebSocket pair 101, `POST /login` 302 and then the page "Overview \| MyTel Remote", `doctor` all checks passed, `backup --verify` of both databases, the rule of logrotate installed |
| The old names on a machine installed without a container | the same four: the sign-in page, and the page after signing in | 0 on the sign-in page; 1 after signing in, the attribution of the licence, which is allowed |
| A reboot of the machine | the same four | the installation came up by itself on the four (readiness 200 and sign-in page 200, read from the host); the checks of the two rows above, run inside each machine a few minutes after the restart, passed on 4 of 4. A check that the machines ran at the moment of the boot, while the unit of the first start was still running, found the services not active; it is not a result |
| Secret scan | before each push | the tree: 0 lines; the history (gitleaks): no leak |

The bundles on GitHub: amd64 66,546,693 bytes at `95e2c3d` and 66,547,892
bytes at `fc22f0a` (sha256 `90bbfb28821b1e56351e3b25a6d6458ef3ad347a62c96aa38c92816b93884da6`);
arm64 about 64 MB. In each of these builds every program of the bundle was
started in an empty root, and the checksum of the archive was checked.

Not run for this tree: the installer's unit tests by hand after `a1092d1`
(above; `ops-e2e` of this tree runs them on GitHub); the arm64 bundle on a
machine of that kind; the issuance of a certificate by Let's Encrypt through
the installation without a container; a reverse proxy of one's own (`--tls
proxy`) from end to end; a session with a device on an installation made that
way; and the two commands of the README against a release, because no release
exists at this revision — the files they download are attached to the release
of a tag.

## Update of 2026-12-13 — the ninth fix, and the tree it ends on

Written on 2026-12-13 (in the morning of the time of the workstation), by the
coordinator, from runs it made or read itself. A self-check, like the rest of
this report. The tree is `72cb07a`, the merge of the ninth fix
(`docs/DESIGN_REVIEW.md`, section 10; DEF-073): the hint of a search field,
which was cut with an ellipsis where the field had no room for it. A result
that stands from the update below keeps its revision there; this part names
its own.

| What was run | Where | Result |
|---|---|---|
| Console (PHP, Pest), the local runner | workstation, MariaDB 10.6, the tree of `106c7ea` (the same as the product tree of `72cb07a`) | **2321 passed, 20238 assertions**; four tests are new (`NinthFixTest`) |
| Console (PHP, Pest), the `ci` workflow | GitHub, run 49062664171, read in its log | 2321 passed, 20238 assertions (the line of MariaDB 10.6, and the same on MySQL 8.4) |
| Browser client; static analysis; translation check | the same run, and the local runner | 78 files passed; static analysis with no errors (local runner; the count of the ID and relay servers was not read in this log); **2522 keys, 15 languages, no drift** |
| Formatting | workstation, the files of the fix | 402 files, nothing to change |
| `ci`, `image`, `security` | GitHub, at `72cb07a` (runs 49062664171, 49062664216 and 49062664190) | `ci` and `image` green; `security` red on the licence inventory alone, its only job that failed |
| Secret scan | before the push | the tree: 0 lines; the history (gitleaks): no leak (the repository has 362 commits, of which the tool reports 280 scanned) |
| Image | workstation, a clone with Linux line endings, `docker/Dockerfile`, target `runtime` | 390,896,386 bytes, id `sha256:b9c9217fcbd92f40fd01253019f44653fdd18d892bea888c1358ce7146c47cfc`, revision `72cb07a8cee60ba9c906ad7741cb096765968220`, built in 90 s; carried to the host as an archive of 88,629,296 bytes (sha256 `07e3576c3f370eba9fadf4190fd360e86f885f8bed04f8130f6988842fbb0fc5`), whose sum and image id were checked there before anything changed |
| Image: Compose smoke test | workstation, four variants (sqlite, mariadb, external, tls) | **113 checks, 0 failed**, exit 0 (311 s) |
| The installer's commands on the installation | `482e61e` to `72cb07a` (03:49 UTC of 2026-12-13) | one update, exit 0, with a backup made first; after it: doctor all checks passed (0 warnings), readiness true for the database, the ID server and the relay server, the 12 linked files served, the script of the shell served with the names of the fix, one Strict-Transport-Security header, 8 archives of backup with 8 checksum files |
| The hint of every search field | development sample of the branch, then the installation with a temporary account, removed at once | sample: 14 pages and the dialog that assigns devices, at 390 px and at 1366 px, in four variants — the short word on five fields, the whole hint on every other, each kept after a query was typed, and seen in the shots; installation: 52 fields on 13 pages in four variants — the same five short, none cut, none changed after a query was typed |

The count of backups fell from 13 to 7 before this update: the scheduled
backup ran at 02:47 UTC of 2026-12-13, made one, and removed seven older than
the seven it keeps (read in the journal of the service); the update added the
eighth.

Not run on `72cb07a`: the installer's unit tests and its end-to-end test (not
started by hand, and `ops-e2e` did not run for these pushes); the test from an
external network; a session with a device; the clients on a device; anything
in Firefox or in Safari; on the installation, the dialog that assigns devices,
which needs a row. The copy of the image to Docker Hub was made from `72cb07a`
(run 49063007824): the tag `main`, read from the workstation without a
credential, holds the manifest list
`sha256:af654232dc3be1dc4c7fffdbcab53eca58c66be4267944bb09864bd533983f82`,
linux/amd64 and linux/arm64, both with the label of the revision `72cb07a`.
Not run: a pull and a test of that image on the installation. The default
branch is one record ahead of that revision when this report is pushed, which
changes no file of the product.

## Update of 2026-12-13 — the eighth design pass, and the tree it ends on

Written on 2026-12-13 (in the morning of the time of the workstation), by the
coordinator, from runs it made or read itself. A self-check, like the rest of
this report. The tree is `482e61e`, the merge of the eighth design pass
(`docs/DESIGN_REVIEW.md`, section 10): twenty faults that six second readers
found in the shots of the seventh pass. Its product tree is that of `c65422d`.
A result that stands from an earlier update keeps its revision below; this
part names its own.

| What was run | Where | Result |
|---|---|---|
| Console (PHP, Pest), the local runner | workstation, MariaDB 10.6, the tree of `c65422d` (the same as the product tree of `482e61e`) | **2317 passed, 20168 assertions** (151 s); 19 tests are new in this pass (`EighthReadingTest`), and one test of the seventh pass was rewritten for the card of the two-factor settings, which is no longer narrow |
| Console (PHP, Pest), the `ci` workflow | GitHub, run 49055275600, read in its log | 2317 passed, 20168 assertions (the line of MariaDB 10.6, and the same on MySQL 8.4) |
| Browser client; ID and relay servers; static analysis; translation check | the same run, and the local runner | 78 files passed and 1 skipped (upstream's skipped test); 105 passed; no errors; 2521 keys, 15 languages, no drift |
| Formatting; static analysis | workstation, the tree of the branch | 418 files, nothing to change; no errors |
| `ci`, `image`, `security` | GitHub, at `482e61e` (runs 49055275600, 49055275605 and 49055275564) | `ci` and `image` green; `security` red on the licence inventory alone (`hbb_common 0.1.0` unverified: runtime 528, allowed 504, allowed-with-note 23, unverified 1), its five other jobs green (among them the scan of the history for secrets and the scan of the image built from this commit) and two skipped by design |
| Secret scan | before each push | the tree: 0 lines; the history (gitleaks): no leak (at the push of this record the repository has 360 commits, of which the tool reports 279 scanned) |
| Image | workstation, a clone with Linux line endings, `docker/Dockerfile`, target `runtime` | 390,895,620 bytes, id `sha256:18983611e625b0f7e5d83d43b0d1928f23b14d1c03ac7938a0f80591cbd9f3ca`, revision `482e61e770cf7510155e9c2638b7baa1ebc06302`, built in 110 s; carried to the host as an archive of 88,627,271 bytes (sha256 `a64be91a0f53883cc87d6ee8c4af48d0b7882540510ab916be15c5b80d8ca223`), whose sum and image id were checked there before anything changed |
| Image: Compose smoke test | workstation, four variants (sqlite, mariadb, external, tls) | **113 checks, 0 failed**, exit 0 (399 s) |
| The installer's commands on the installation | `8ea4d09` to `482e61e` (02:29 UTC of 2026-12-13) | one update, exit 0, with a backup made first; after it: doctor all checks passed (0 warnings), readiness true for the database, the ID server and the relay server, the 12 linked files served, the style sheet, the right-to-left sheet and the script of the shell served with the rules and the names of the pass, one Strict-Transport-Security header, 13 archives of backup with 13 checksum files |
| Capture of the places the pass changed | development sample of the branch, `c65422d` | 185 shots in eight variants (two languages, light and dark, laptop and phone: 34 at the laptop and 6 at the phone in each of three variants, and 34 with 31 in Persian light, where the readers of the phone had looked), opened at each place a reader had named and enlarged where a doubt was left. Measured besides: the layer that dims the page behind a dialog (the top bar and the page keep 0.50 to 0.55 of their light, the menu 0.61 to 0.69, in both themes), and the border of the two fields a reader took for outlined twice (the colour of a field at rest) |
| Capture of the installation | a temporary account, removed at once | 109 shots on `482e61e` in five variants (English dark; Persian light and dark; laptop and phone): no page wider than its window, no text under 12 px, no line cut with an ellipsis, no broken image; the 10 actions that failed are the two dialogs of the address book page that need a book to press on, its rule and its rename, on an installation without one |

Two things in the measurements of the installation are said here so that
they are not read as faults. The list of low contrast of the tool names the
links of the side menu (1.7 and 1.8 as it computes them): the tool does not
resolve the navy behind them; measured from the shots, the links are 9.78 to 1
on the navy of the menu, in the light theme and in the dark one. The Latin-only
texts of the Persian pages are the name of the temporary account and the name
of its role, addresses and codes in the fields of the settings, and the
examples of two fields that are identifiers (the scheme of a client, a key of
a notification service).

Not run on `482e61e`: the installer's unit tests and its end-to-end test (not
started by hand, and `ops-e2e` did not run for these pushes); the test from an
external network; a session with a device; the clients on a device; anything
in Firefox or in Safari (only Chromium is installed on the workstation); a
browser without the sub-grid rules of the style sheet, which the page of the
backups uses to align its two columns (Firefox has them since version 71, and
Safari since 16); the window of the colour picker of the system, which the
button "Other color…" of the address book opens (the control was measured in
its page, not in its window); on the installation, the confirmation of a
deletion after a click (the account was temporary, and the dialogs were opened
without confirming) and the states of the strategies (the installation has
none). The copy of the image to Docker Hub was made from `482e61e` before
this record was written: the manual job ran as the project account (run
49057888874), and the tag `main`, read from the workstation without a
credential, holds the manifest list
`sha256:0e33035f60ef759468c5a811590feaa477baebc394b4363216f5098fd7549b9b`,
linux/amd64 and linux/arm64, both with the label of the revision `482e61e`.
Not run: a pull and a test of that image on the installation. The default
branch is one record ahead of that revision when this report is pushed, which
changes no file of the product. At the push of this record the scans were run again: the tree 0 lines, the history without a leak.

## Update of 2026-12-13 — the seventh design pass, and the tree it ends on

Written on 2026-12-13 (in the night of the time of the workstation; the evening
of 2026-12-12 in UTC), by the coordinator, from runs it made or read itself. A
self-check, like the rest of this report. The tree is `8ea4d09`, the merge of
the seventh design pass (`docs/DESIGN_REVIEW.md`, section 10). Between it and
the tree of the update below stands `06d325a`, the merge of the sixth fix (the
card of a strategy on a phone). A result that stands from an earlier update
keeps its revision below; this part names its own.

| What was run | Where | Result |
|---|---|---|
| Console (PHP, Pest), the local runner | workstation, MariaDB 10.6, the tree of `8ea4d09` (the same as the tree of the branch, `5c400c4`); before it, the tree of `06d325a` (that of `5813ad0`) | **2298 passed, 19944 assertions, none skipped** (twice: on the branch, 135 s; on the merged tree, 277 s); on `06d325a`: 2287 passed, 19893 assertions |
| Console (PHP, Pest), the `ci` workflow | GitHub, run 49034213777, read in its log | 2298 passed, 19944 assertions (the line of MariaDB 10.6; the job on MySQL 8.4 green) |
| Browser client; ID and relay servers; static analysis; translation check | the same run, and the local runner | 78 files passed; 105 passed; no errors; 2519 keys, 15 languages, no drift |
| `ci`, `image`, `security` | GitHub, at `06d325a` (runs 49024093336, 49024093307, 49024093330) and at `8ea4d09` (49034213777, 49034213784, 49034213869) | `ci` and `image` green at both; `security` red on the licence inventory alone at both (`hbb_common 0.1.0` unverified); at `8ea4d09` its other jobs are green (five, among them the scan of the history for secrets) or skipped by design (two) |
| Secret scan | before the push | the tree: 0 lines; the history (gitleaks): 275 commits scanned, no leak. The first scan of the pass found one line: the start of a token written as the fixture of the new test. It is no credential, and it was changed before the push, so that the job of the workflow stays green |
| Image | workstation, a clone with Linux line endings, `docker/Dockerfile`, target `runtime` | of `8ea4d09`: 390,879,360 bytes, id `sha256:9199fc71746357f41453f85fe9d2dbef9d18996b46d8400d15ec6490bcfbd043`, revision `8ea4d09130c7352ba77e27d5b5b5f08e2e0dbbb1`, built in 102 s; before it, of `06d325a`: 390,865,419 bytes, id `sha256:8b989a2c27ecd53f106b41477eecc92e7be60b9d15b69f15417a6e0dd3431d3c` |
| Image: Compose smoke test | workstation, four variants (sqlite, mariadb, external, tls) | **113 checks, 0 failed**, exit 0 (on the image of `06d325a` and on that of `8ea4d09`; 319 s on the latter) |
| The installer's commands on the installation | `618321c` to `06d325a` (20:57 UTC), then `06d325a` to `8ea4d09` (22:36 UTC) | two updates, each exit 0 with a backup made first; after the last: doctor all checks passed (0 warnings), readiness true for the database, the ID server and the relay server, the 12 linked files served, the style sheet and the script of the shell served with the rules and the names of the pass, one Strict-Transport-Security header, 12 archives of backup with 12 checksum files |
| Capture of the places the pass changed | development sample of the branch, `5c400c4` | 66 shots in six variants (two languages, light and dark, laptop and phone) and the open menu of a phone in the two languages: no page wider than its window, no text under 12 px, no action failed; measured besides: the list of the devices 1032 in 1032 at 1366, the list of the API tokens the same, in the two languages; the menu at rest on the edge of an entry after three turns of the wheel (138, 225 and 181) and at the heights 768, 1100 and 1200 |
| Capture of the installation | a temporary account, removed at once | 80 shots on `8ea4d09`, the same places in eight variants: no page wider than its window, no text under 12 px, no line cut with an ellipsis; the 8 actions that failed are the dialog that edits a device, which has no row to press on an installation without devices |

Not run on `8ea4d09`: the installer's unit tests and its end-to-end test (not
started by hand, and `ops-e2e` did not run for these pushes); the test from an
external network; a session with a device; the clients on a device; the rest of
a scroll made by hand in Firefox and in Safari (only Chromium is installed on
the workstation). The copy of the image to Docker Hub, refused on 2026-12-12
(DEF-043), was made on 2026-12-13 after the owner gave the permission to the
token of the project account: the manual job ran from `e9e25d1` (run
49041364454, the same product code as `8ea4d09`) and the tag `main` read
without a credential from the workstation holds the manifest list
`sha256:60796b2e0d4df2f7c361528bdaf1ee628a028ecbba618f667e551f0592751176`,
linux/amd64 and linux/arm64, both with the label of the revision `e9e25d1`. On
GitHub at `e9e25d1` (the records): `ci` and `image` green, `security` red on
the licence inventory alone with its image scan green (runs 49037865138,
49037865071 and 49037865140). Not run: a pull and a test of the published
image on the installation.

## Update of 2026-12-12 — the audit of every page, and the tree it ends on

Written on 2026-12-12, in the evening, by the coordinator, from runs it made
or read itself. A self-check, like the rest of this report. The tree is
`618321c`, the merge of the fifth design pass (`docs/DESIGN_REVIEW.md`,
sections 9 and 10). A result that stands from an earlier pass keeps its
revision below; this part names its own.

| What was run | Where | Result |
|---|---|---|
| Console (PHP, Pest), the local runner | workstation, MariaDB 10.6, the tree of `618321c` | **2286 passed, 19888 assertions, none skipped** |
| Console (PHP, Pest), the `ci` workflow | GitHub, run 49013632394, read in its log | 2286 passed, 19888 assertions, on MariaDB 10.6 and the same on MySQL 8.4 |
| Browser client; ID and relay servers; static analysis; translation check | the same run | 78 files passed; 105 passed; no errors; 2518 keys, 15 languages, no drift |
| `ci`, `image`, `security` | GitHub, at `010bfb1` and at `618321c` | `ci` and `image` green at both; `security` red on the licence inventory alone at both (`hbb_common 0.1.0` unverified; runs 49004631095 and 49013632808), its six other jobs green |
| Secret scan | before each push of the day | the history (gitleaks): no leak, 272 commits scanned at the last push; the tree: 0 lines |
| Image | workstation, a clone with Linux line endings, `docker/Dockerfile`, target `runtime` | 390,865,466 bytes, id `sha256:7d2d81866c68447e41a016a30527148bfa67926931e38b23ddb6a9ac0c0a9401`, revision `618321cc5a80e5b3b465334b61fceb98356cbdcd` |
| Image: Compose smoke test | workstation, four variants (sqlite, mariadb, external, tls) | **113 checks, 0 failed**, exit 0 (310 s on `010bfb1`, 322 s on `618321c`) |
| The installer's commands on the installation | `c3ee658` to `010bfb1`, then `010bfb1` to `618321c` | two updates, each exit 0 with a backup made first; after the last: doctor all checks passed (0 warnings), readiness true for the database, the ID server and the relay server, the 12 linked files served, 10 archives of backup with 10 checksum files |
| Capture of every page and state | development sample with demonstration rows, on `010bfb1` | 768 shots in eight variants: no page wider than its window, no text under 12 px, no action failed; 16 lines cut with an ellipsis on the page of a device in Persian (DEF-042, answered in `d4603b6`) |
| Capture of the installation | a temporary account, removed at once | 264 shots on `010bfb1` and 132 on `618321c`: the same three answers, and no line cut with an ellipsis |

Not run on `618321c`: the installer's unit tests and its end-to-end test (not
started by hand, and `ops-e2e` did not run for these pushes); the test from an
external network; a session with a device; the clients on a device. The copy
of the image to Docker Hub was not made (DEF-043: the start of the manual job
was refused to the tokens of the workstation).

## 1. Summary

| Layer | Result | Revision | Section |
|---|---|---|---|
| Console (PHP, Pest), local runner | 1964 passed, 6 skipped, 12573 assertions, on MariaDB 10.6 and on MySQL 8.4; 1968 passed, 6 skipped, 12587 assertions on the merged tree of the Persian interface work (`bd8386e`) | the dependency work of 2026-12-11, on a merge of each pull request's head with the main of that moment; `bd8386e` | 2 |
| Console (PHP, Pest), the `ci` workflow on GitHub | **2073 passed, 17837 assertions at `aba61ee` to `2b6d108`; 2078 passed, 17853 assertions at `52b8b91`; 2080 passed, 17865 assertions at `f1eb810`, at `74e0ab1` and at `e87467f`; none skipped**, on MariaDB 10.6 and on MySQL 8.4 | `aba61ee`, `4d9b016`, `1078e0b`, `d214a04`, `2b6d108`; `52b8b91`; `f1eb810`; `74e0ab1`; `e87467f` | 2 |
| Translation check | 2415 keys, 15 languages, no drift | `d214a04`, `2b6d108` and `52b8b91` on GitHub (at `f1eb810`, at `74e0ab1` and at `e87467f` the job passed; its count was not read) | 2 |
| ID and relay servers (Rust) | 105 passed, 0 failed | `2b6d108` and `52b8b91` on GitHub; `f1eb810`, `74e0ab1` and `e87467f` (the sum of the result lines of each log) | 2 |
| Browser client (TypeScript) | 777 passed, 1 skipped, in 76 files; type check clean | `d214a04`, `2b6d108`, `52b8b91`, `f1eb810`, `74e0ab1` and `e87467f` on GitHub | 3 |
| Committed bundle, built again | the same 777 passed, 1 skipped | `8b7f53a` | 3 |
| Installer unit tests | 408, 76 and 289 checks, none failed, on each of Debian 12 and Ubuntu 24.04 | `2b6d108` on GitHub; the tree with the second form of the fix of DEF-027 and the tree with its correction, by the coordinator; the job passed again at `215b06a`, at `f1eb810` and at `e87467f` on GitHub, its counts not read there | 4 |
| Image: Compose smoke test | 112 checks, 0 failed; 113 with the new check of DEF-026 | `2b6d108` on GitHub; four variants at `076c162`; on the workstation for the images of `ac2e144`, `e9e5799` and `4b4f963` (112), and of `215b06a`, `f1eb810`, `74e0ab1` and `e87467f` (113) | 4 |
| Installer end to end (GitHub) | 249 checks, 0 failed; passed again at `215b06a`, at `f1eb810` and at `e87467f`, the count of its checks not read there | `2b6d108`; `215b06a`; `f1eb810`; `e87467f` | 4 |
| The installer's commands on the installation | six upgrades, each exit 0; doctor all checks passed (0 warnings) after each; a manual backup tested; the daily schedule on; one rollback, run with the new tool, which made the proxy again, and then the update again. The fifth upgrade made the proxy again although its file had not changed: a fault in the tool, corrected in `e87467f`. The sixth installed the corrected comparison, which ran once more with the old tool and was then measured on the installation in three cases | images of `ac2e144`, `4b4f963`, `215b06a`, `f1eb810`, `74e0ab1` and `e87467f`, 2026-12-11 | 4 |
| Real session, browser client to a device | four checks passed; the session opened in 1.7 s | the product's own installation, 2026-12-11 | 9 |
| From an external network: the `e2e-wan` workflow | first run failed on the start of its device; three runs passed (the probe, a device registered over the public Internet) | `e9e5799` (48819987005), `52b8b91` (48826854011), `e87467f` (48863579644) | 9 |
| Sessions to a device on an external network | three session tests from the workstation's browser, one in English and two in Persian; each opened in 1.7 to 2.1 s over direct WebRTC, and the command typed in each ran on the device | images of `076c162` and `ac2e144`, 2026-12-11 | 9 |
| Website package | 1481 checks, 0 failed | branch; merged tree `f6588ae` | 5 |
| Native client patch series | 13 patches apply to fresh clones of the pinned commits | series merged as `aba61ee` | 6 |
| Native client builds | five passed, once each, unsigned; none started on a device. macOS and iOS are left out by the owner's decision of 2026-12-11; Windows, Linux and Android stay, and were built again on the lock file of patch 12, started by hand on `758c7e4`: all three passed, unsigned, so every client that stays in the release was built on that lock once | `aba61ee`; `758c7e4` | 7 |
| Continuous integration | `ci` and `image` green at `d214a04`, `2b6d108`, `52b8b91`, `15ef64a`, `758c7e4`, `215b06a`, `f1eb810`, `74e0ab1` and `e87467f`; `ops-e2e` green at `2b6d108`, at `215b06a`, at `f1eb810` and at `e87467f`; `security` red at every revision (the licence inventory; at `d214a04` also the image scan) | see the table | 7 |
| Secret scan (gitleaks) | no leak before every push of the day; 166 commits before the push of `2b6d108`, a count taken on a clone that stayed behind the default branch (corrected in the night); 257 commits at `f1eb810`, the whole history | up to `f1eb810` | 8 |
| Browser verification | sign-in, dashboard, session top bar; two languages; two widths; 0 console errors. After the second upgrade: the browser client page, the share page, the roles page and the devices page in Persian; 0 console errors | the private installation and the public name | 9 |

No revision has every layer green: `security` fails on the licence inventory
until the owner settles one crate. The console suite has two counts that
differ, and the difference is not explained (section 2). No session was opened
from a browser on an external network: in every session of the day the browser
was in the network of the installation and only the device was outside (section
9). udp 21116 was not probed on its own.

## 2. Console (PHP, Laravel, Pest)

| Run | Revision | Result |
|---|---|---|
| Whole suite, local runner (`scripts/dev/test-php.sh`), MariaDB 10.6 and MySQL 8.4, PHP 8.5 | the dependency work of 2026-12-11, on a merge of each of the nine pull requests' heads with the main of that moment | 1964 passed, 6 skipped, 12573 assertions |
| Whole suite, local runner, on the merged tree of the Persian interface work | `bd8386e` (the merge of the default branch up to `2b6d108` into the branch); the count is in the message of the merge `f7681b7`; the database was not recorded | 1968 passed, 6 skipped, 12587 assertions |
| Whole suite, the `ci` workflow on GitHub, PHP 8.5, on MariaDB 10.6 and on MySQL 8.4 | `aba61ee` (48783145749), `4d9b016` (48793061280), `1078e0b` (48803055186), `d214a04` (48805619258), `2b6d108` (48812761362) | 2073 passed, 17837 assertions, in each job; the same count before and after the update to Pest 5 |
| Whole suite, the `ci` workflow on GitHub, PHP 8.5, on MariaDB 10.6 and on MySQL 8.4 | `52b8b91` (48824723970) | 2078 passed, 17853 assertions, in each job |
| Whole suite, the `ci` workflow on GitHub, PHP 8.5, on MariaDB 10.6 and on MySQL 8.4 | `f1eb810` (48850302220); `74e0ab1` (48857781996); `e87467f` (48861660310) | 2080 passed, 17865 assertions, in each job |
| `php artisan lang:check` | `d214a04`, `2b6d108` and `52b8b91` on GitHub, in both database jobs; and locally in the dependency work | 2415 keys, 15 languages, no drift. Before it, `--accept-optional` recorded the baseline of the thirteen optional languages (2176 keys) |
| `composer validate --strict` | the dependency work | valid |
| PHPStan with Larastan | the dependency work; the `static-analysis` job on GitHub at `d214a04`, `2b6d108` and `52b8b91` | no errors |
| Pint, whole tree | the dependency work, with pint 1.32.3 | findings in the same 14 files and rules as with pint 1.29.3. The workflow checks the changed files only, and passed |
| ShellCheck; actionlint on the 13 workflows and the composite actions; the native client build kit under bash 3.2 | the jobs of `ci` at `d214a04`, `2b6d108` and `52b8b91` (first pass: clean at `4199e70` and `aba61ee`) | passed |
| ID and relay servers, `cargo test --locked` | `2b6d108` on GitHub (48812761362): the sum of the result lines of the log; `52b8b91` (48824723970); `f1eb810` (48850302220), `74e0ab1` (48857781996) and `e87467f` (48861660310), the sum of the result lines of each | 105 passed, 0 failed |
| Brand guards of the console, `tests/Feature/MyTel/Design/ShellBrandingTest.php` (19 tests) | the tree before the fix, then the tree after it (first pass) | red before (5 of 7 failed), green after |

**Two counts of the console suite.** At `2b6d108` the workflow on GitHub ran
103 more tests (executed, skipped included) and 5264 more assertions than the
local runner, and skipped none where the local run skipped six; at `52b8b91`
against `bd8386e` it is 104 more tests and 5266 more assertions; at `f1eb810`
it is 112 more tests and 5278 more assertions (computed); at `74e0ab1` the same,
since no test changed. Both run
`php artisan test` on the same tree. Which tests the
local run does not reach was not determined; nothing in the records of the
day explains it. Compare the list of tests of both runs before either count is
quoted as "the suite".

**Not run with the new development toolchain:** PHP 8.3, 8.4 and 8.6. Pest 5
and PHPUnit 13, in the lock file since dependency update PR #3, need PHP 8.4.1
or newer, so the development packages do not install on 8.3 any more; what
was measured is 8.5. A production installation installs without those packages
(`docs/COMPATIBILITY_MATRIX.md`).

The first pass recorded the same local counts on the branch of the brand fix
(MariaDB) and on the merged `ecf3a44` (MySQL). Which six tests the local run
skips is not itemised. A skipped test is not a pass.

Earlier counts, kept for comparison: 1693 and 1694 passed, 1 skipped
(2026-12-10, `docs/PROJECT_STATUS.md` of that day); 1334 of 1335 on the branch
of the security package (`docs/SECURITY_HARDENING.md`).

## 3. Browser client (TypeScript, Vitest)

| Run | Revision | Result |
|---|---|---|
| Unit tests, the `ci` workflow on GitHub | `d214a04` (48805619258), `2b6d108` (48812761362), `52b8b91` (48824723970), `f1eb810` (48850302220), `74e0ab1` (48857781996) and `e87467f` (48861660310) | 76 files, 777 passed, 1 skipped |
| Unit tests, locally: `npm ci`, esbuild build, `tsc --noEmit`, vitest | the dependency work, on a merge of each pull request's head with the main of that moment | 76 files, 777 passed, 1 skipped |
| Unit tests on the committed bundle, built again with the documented command in the pinned development image | `8b7f53a` | 777 passed, 1 skipped |
| Type check (`tsc --noEmit`) | the same merges; `ecf3a44` / `5426f1e` (first pass) | clean |
| Name guard, `product-name.test.ts` (DEF-020) | tree before the fix, then after (first pass) | fails before, passes after (`docs/DEFECT_REGISTER.md`) |

The skipped test is upstream's. Sizes after `8b7f53a`: `app.js` 253,884 bytes
(unchanged) and `session.worker.js` 1,124,364 bytes (1,088,887 before). The
weight of the new worker with gzip was not measured. The installation serves
this bundle since its upgrade to the image of `ac2e144` (CHG-011): the two
sizes were read from it over the public name after the upgrade. Before, it ran
the image of `076c162`, which served the earlier bundle. After the second
upgrade (CHG-013), on the image of `4b4f963`, the two sizes were read again
over the public name: the same.

## 4. Image and installer

| Run | Where | Revision | Result |
|---|---|---|---|
| Installer unit tests (job `unit`) | GitHub, `ops-e2e`, run 48812761097 | `2b6d108` | 408, 76 and 289 checks, none failed, on each of Debian 12 and Ubuntu 24.04 |
| Compose smoke test, `scripts/dev/compose-smoke.sh` (job `smoke`) | GitHub, the same run | `2b6d108` | 112 checks ok, 0 failed |
| Compose smoke test, four variants | `ops-e2e` (first pass) | `076c162` | 112 checks ok, 0 failed, over the variants sqlite, mariadb, external, tls |
| Installer end to end, `installer/tests/e2e.sh` (job `e2e`) | GitHub, the same run | `2b6d108` | 249 checks, 0 failed |
| Installer end to end | GitHub, `ops-e2e` (first pass) | `076c162` | success; the number of its checks was not read |
| The mark and the code of the browser client served by the image | image built from `076c162` (first pass) | `076c162` | `/rdclient/app.js` as `application/javascript`; `/rdclient/logo.png` as `image/png`, with the hash of the product mark. Before DEF-021 was fixed, the mark answered 404 |
| `mytel-remote doctor` on the private installation | the private installation (first pass) | image of `076c162` | "All checks passed (0 warnings)" |
| Compose smoke test, on the workstation | the workstation | image built from `ac2e144`, and from `e9e5799` | 112 checks ok, 0 failed, over the variants sqlite, mariadb, external, tls (346 seconds for the image of `ac2e144`) |
| `mytel-remote update --image <image> --yes` (CHG-011) | the private installation | image of `ac2e144` | exit 0; the container healthy; the image of `076c162` kept as the target of rollback |
| `mytel-remote doctor` after the upgrade | the private installation | image of `ac2e144` | all checks passed, 0 warnings |
| What the installation serves after the upgrade | the private installation | image of `ac2e144` | the 12 files the sign-in page links, the browser client and its mark; `/login`, `/downloads` and `/health/ready` answer 200; `/api/version` answers `1.0.0`; HSTS on every answer |
| `mytel-remote backup`, by hand, then `--schedule --daily 02:30 --keep 7` (CHG-012) | the private installation | image of `ac2e144` | the backup tested by the tool: the checksum of the archive and of its 23 files, the integrity of the database, "The backup can be restored."; the timer enabled and active, the next run announced for 2026-12-12 02:33:17 UTC. Not seen: the first automatic run. Not made: a restore from that backup |
| Compose smoke test, on the workstation | the workstation | image built from `4b4f963` | 112 checks ok, 0 failed (374 seconds) |
| Compose smoke test, built-in TLS variant with the new check of DEF-026 (the console is made again with the switch on; the header lines must be exactly the one of the proxy) | the workstation | image built from `215b06a` (323 seconds); and the Caddyfile before the fix | 113 checks ok, 0 failed; the variant: 23 checks, none failed. Red on the Caddyfile before the fix (two header lines) |
| The header of the proxy in a throwaway network, with the image of Caddy the product uses and a backend that sends the header of the console | the coordinator | the form of the product before the fix; `header_down` in the proxy | two headers before the fix; one with `header_down`; none with the switch off |
| ShellCheck on the shell scripts | the coordinator | `d2ddda3` and `5231f3a` | clean |
| Installer unit tests, by the coordinator | the workstation | the tree with the second form of the fix of DEF-027 | 408, 76 and 289 checks, none failed, on each of Debian 12 and Ubuntu 24.04 |
| Installer unit tests (job `unit`) | GitHub, `ops-e2e`, runs 48846547846 and 48850302593 | `215b06a`, `f1eb810` | passed in both; the counts were not read |
| Installer end to end, smoke test, image | GitHub, `ops-e2e`, runs 48846547846 and 48850302593 | `215b06a`, `f1eb810` | success, the four jobs in each; the counts were not read |
| `mytel-remote update --image <image> --yes` (CHG-013) | the private installation | image of `4b4f963` | exit 0, after a backup; running `4b4f963`, previous `ac2e144`; the application healthy; doctor: all checks passed, 0 warnings |
| `mytel-remote update --image <image> --yes` (CHG-014) | the private installation | image of `215b06a` | exit 0; running `215b06a`, previous `4b4f963`; the application healthy; doctor: all checks passed, 0 warnings. **The proxy was not made again:** its start time did not change and the file it had mounted was the previous one, although the update had installed the new Caddyfile (DEF-027) |
| Read of the public surface after the second upgrade (CHG-013), over the public name from the workstation | the workstation | image of `4b4f963` | `/health/ready` 200 in 0.15 s; `/api/version` `1.0.0`; the security headers of the sign-in page; plain HTTP 308 to HTTPS; `/.env`, `/storage/.gitignore`, `/CONSOLE-CHANGES.md`, `/licenses/packages.json` 404; `/webclient` 302 to a guest; **two `Strict-Transport-Security` headers**, the proxy's and the console's (DEF-026) |
| Compose smoke test, four variants | the workstation | image built from `f1eb810` (390,584,620 bytes) | 113 checks ok, 0 failed (396 seconds); the check "with the switch on in both layers, one promise goes out: the one of the proxy" passed |
| `mytel-remote update --image <image> --yes` (CHG-015) | the private installation | image of `f1eb810` | exit 0, after a backup; running `f1eb810`, previous `215b06a`; the application healthy; doctor: all checks passed, 0 warnings; the 12 files the sign-in page links, the mark and the faces served; `/login`, `/downloads` and `/health/ready` 200; `/api/version` `1.0.0`. **The proxy was not made again**, as after CHG-014: its start time was still the one of the morning and the file it had mounted was the previous one; two `Strict-Transport-Security` headers still went out. The update ran with the tool of `215b06a`, which holds the first form of the fix of DEF-027, and installed the tool of `f1eb810` for the next operation |
| `mytel-remote rollback --yes` (CHG-016), run with the tool of `f1eb810` | the private installation | the image of `215b06a` put back | made a backup and **made the proxy again**: the proxy started on the installed Caddyfile, and one `Strict-Transport-Security` header goes out, `max-age=31536000; includeSubDomains`. The documented rollback ran on a real installation and did what it says |
| `mytel-remote update --image <image> --yes`, again (CHG-016) | the private installation | image of `f1eb810` | exit 0, after a backup; the proxy kept the installed file; still one header; running `f1eb810`, previous `215b06a`; doctor: all checks passed, 0 warnings. Over the public name: `/health/ready`, `/login`, `/downloads` and `/s` 200; `/webclient` 302 to a guest; plain HTTP 308 to HTTPS |
| Compose smoke test, four variants | the workstation | image built from `74e0ab1` (390,589,926 bytes) | 113 checks ok, 0 failed (321 seconds) |
| `mytel-remote update --image <image> --yes` (CHG-017) | the private installation | image of `74e0ab1` | exit 0; running `74e0ab1`, previous `f1eb810`; the application healthy; doctor: all checks passed, 0 warnings. The server binaries in the running container name `serde_json-1.0.157` (1.0.151 before); the `zstd` crates were not read in the binaries. Readiness: the database, the ID server and the relay server ready; the five ports of the protocol answer on the host (21115 to 21119 over TCP). Over the public name: `/health/ready`, `/login`, `/downloads` and `/s` 200; `/webclient` 302 to a guest; plain HTTP 308 to HTTPS; one `Strict-Transport-Security` header. **One thing was wrong:** the update made the proxy again although its file had not changed, and said the proxy ran another file. The call that reads the file of the proxy in its container was written as `exec` in the tool of `f1eb810`, and the wrapper of the tool answers `container exec` only: the read failed and the comparison saw an empty file. Harmless for the service (the proxy started again within a second); it would have happened on every update |
| The corrected comparison of the proxy's file, measured by hand | the private installation, before an image carried it, with the wrapper of the installed tool | `d08d58e` (`e87467f`) | the same file: no; a file with one more line: yes; no file: no. ShellCheck clean; the unit tests of the installer: 408, 76 and 289 checks on each of Debian 12 and Ubuntu 24.04, none failed |
| Compose smoke test, four variants | the workstation | image built from `e87467f` (390,590,000 bytes) | 113 checks ok, 0 failed (317 seconds) |
| `mytel-remote update --image <image> --yes` (CHG-018) | the private installation | image of `e87467f` | exit 0, after a backup; running `e87467f`, previous `74e0ab1`; the application healthy; doctor: all checks passed, 0 warnings; one `Strict-Transport-Security` header (`max-age=31536000; includeSubDomains`); readiness: the database, the ID server and the relay server ready; the server binaries name `serde_json-1.0.157` in hbbs and hbbr; the 12 files the sign-in page links and the mark served. Over the public name: `/health/ready`, `/login`, `/downloads` and `/s` 200; `/webclient` 302 to a guest. One administrator account and no device. This update ran with the tool of `74e0ab1`, so it made the proxy again once more, as expected |
| The corrected comparison, measured with the installed wrapper | the private installation, after CHG-018 | the tool of `e87467f` | the same file: no; a file with one more line: yes; no file: no. From the next update on, the proxy is made again only when its file differs |

`ops-e2e` did not run between `2b6d108` and `215b06a`: it starts only on a
change under the paths it watches, and the revisions in between changed none
of them. The unit tests and the end-to-end test of the installer were
therefore not run again on the images of `ac2e144` and `4b4f963`; what was
run on those is the smoke test on the workstation and the commands of the
upgrades on the installation. It ran at `215b06a` (48846547846) and at
`f1eb810` (48850302593) and passed, the four jobs each. **What those passes
are worth:** they carried the first and the second form of the fix of DEF-027,
and neither form made the proxy again in the upgrade of the installation that
carried it (CHG-014, CHG-015; the second upgrade ran with the tool of the
first form). The
images the end-to-end test uses have the same deployment files, so the test
does not reach the case of a Caddyfile that changed between two images. No
unit test calls the update. `ops-e2e` does not run at `74e0ab1`: that push
changes nothing under the paths it watches; it ran at `e87467f`, which
changes the installer, and passed (48861660390, the four jobs). **What the
fifth upgrade showed:** the second form, run
at last with its own tool, made the proxy again although the file had not
changed, because the call that reads the file of the proxy was written in a
form the wrapper of the tool refuses (CHG-017). No test of the repository saw
it; it is corrected in `e87467f`, and the correction reached the installation
with CHG-018, where it was measured by hand in three cases (the rows above).

What the runs at `076c162` close (first pass):

- **DEF-019** (three of twelve files the sign-in page links were not in the
  image): the end-to-end test and the smoke test now follow the links of the
  sign-in page (`docs/DEFECT_REGISTER.md`). The fix is `58151bc`; it was
  measured on the private installation after the fix, and the end-to-end test
  passed on GitHub at `076c162`.
- **DEF-021** (the mark of the browser client was not in the image): both tests
  now ask for the code and for the mark. Before the fix the path answered 404
  on the installed product.
- **DEF-018** (HSTS sent before it was switched on): the end-to-end test failed
  its check "no HSTS until it is switched on" on 2026-12-10 (236 checks, 1
  failed, on `main`). The fix is `828cc34`; the same job succeeded at `076c162`.

Earlier counts (`docs/DEPLOYMENT.md`, 2026-12-10, test engines): smoke test 100
checks; end to end 236 checks; installer unit tests 689 checks on Debian 12 and
689 on Ubuntu 24.04.

## 5. Website package (`website/`)

Run by the agent that wrote the package. This report cites its record, the
section "What was verified, and how" of `website/README.md`; it is not a second
run, and nothing of it was run again on 2026-12-11 after the merge.

| Run | Revision | Result |
|---|---|---|
| `website/tools/check.sh` | the package; again on the merged tree `f6588ae` | 1481 checks, 0 failed (PHP 8.5.13 image) |
| Syntax of every PHP file | the package | 13 files, no error, under PHP 8.0.30 and under PHP 8.5.13 |
| Contrast of the tokens | the package | 68 colour pairs, 57 required, none below its threshold |
| The plugin in a throwaway WordPress | the package | 573 unit checks and 431 smoke checks on WordPress 6.5.5, 6.6.2 and 7.2 with PHP 8.3, and on WordPress 6.5.5 and 7.2 with PHP 8.0.30 |
| Pages in a browser | the package | 32 of 32 pass, headless Chromium (`website/README.md`) |

The package is on the default branch since `f6588ae`. It is **not installed on
the live website**, and nothing of it was tested there.

## 6. Native client patch series

| Run | Revision | Result |
|---|---|---|
| `git apply --check` and `git apply` of the whole series on fresh clones of the pinned commits (RustDesk `c8fcee5`, `libs/hbb_common` `4aa4ed2`) | the series merged as `aba61ee` | applies: 2 patches for `libs/hbb_common`, 11 for the repository |
| Lock file after the series | `aba61ee` | 1024 packages, all still reached from the workspace; the package `default_net` is gone |
| `src/fingerprint.rs` after the series | `aba61ee` | reads the hardware address with `mac_address` only |
| Licence of the crate that stays, `default-net` (`rustdesk-org/netdev` at `cda9ab9d`), read through the GitHub API | — | states MIT and carries its licence file |

This is a check that the series applies. It is not a build and not a running
client.

## 7. Continuous integration and the native client builds

State of the workflows on GitHub, read on 2026-12-11. The table per revision,
with the runs that were cancelled by the next push, is in
`docs/CONTINUOUS_INTEGRATION.md`.

| Revision | `ci` | `security` | `image` | `ops-e2e` |
|---|---|---|---|---|
| `ecf3a44` | success | not recorded | success | not recorded |
| `076c162` | not recorded | not recorded | success | success |
| `4199e70` | success | **failure**: the `Licence inventory` job | success | not recorded |
| `f6588ae` | success | **failure**: the same job | success | not recorded |
| `aba61ee` | success | cancelled by the next push: gitleaks, `composer audit` and `npm audit` had passed, the `Licence inventory` job had failed, the image scan was stopped | success | cancelled: `unit` had passed, the other jobs were stopped |
| `d214a04` | success (48805619258) | **failure** (48805619052): the `Licence inventory` job, and the image scan with six findings of high severity, all in the copy of the native client's lock file that the image then held. gitleaks, `composer audit` and `npm audit` passed | success (48805618974) | no run |
| `2b6d108` | success (48812761362) | **failure** (48812761103): the `Licence inventory` job only; the image scan passed | success (48812761153) | success (48812761097) |
| `f7681b7` | cancelled by the next push (48818961616) | cancelled by the next push (48818961851) | success (48818961663) | no run |
| `e9e5799` | success (48819981405) | cancelled by the next push (48819981723) | success (48819981728) | no run |
| `ac2e144` | cancelled by the next push (48823044424) | cancelled by the next push (48823044455) | success (48823044201) | no run |
| `55b9b2b` | no run of its own | no run of its own | no run of its own | no run |
| `52b8b91` | success (48824723970) | **failure** (48824724127): the `Licence inventory` job only; `npm audit`, `composer audit`, the secret scan and the image scan passed | success (48824724202); and, started by hand, success (48825489280): the copy of the image to Docker Hub | no run |
| `49e844e` | success (48831099642) | cancelled by the next push (48831099412) | success (48831099456) | no run |
| `15ef64a` | success (48832744025) | **failure** (48832743908): the `Licence inventory` job only; gitleaks, `composer audit`, `npm audit` and the image scan passed | success (48832744108) | no run |
| `4b4f963` | cancelled by the next push (48838388744) | cancelled by the next push (48838388765) | success (48838388776) | no run |
| `6a1786f` | success (48839560505) | **failure** (48839560581); not read job by job | success (48839560529) | no run |
| `758c7e4` | success (48843237012) | **failure** (48843237071): the `Licence inventory` job only. `Rust advisories` passed, its first run on GitHub; gitleaks, `composer audit`, `npm audit` and the image scan passed | success (48843236820) | no run |
| `215b06a` | success (48846547860) | **failure** (48846547769): the `Licence inventory` job only; the same five jobs passed, `Rust advisories` among them | success (48846547755) | success (48846547846), the four jobs |
| `f1eb810` | success (48850302220) | **failure** (48850302278): the `Licence inventory` job only; the same five jobs passed, `Rust advisories` among them; the image scan passed | success (48850302375) | success (48850302593), the four jobs |
| `74e0ab1` | success (48857781996) | **failure** (48857781931): the `Licence inventory` job only; `Rust advisories`, which reads the lock file of the servers since this revision, gitleaks, `composer audit`, `npm audit` and the image scan passed | success (48857781861) | no run: the push changed none of the paths the workflow listens to |
| `e87467f` | success (48861660310) | **failure** (48861660342): the `Licence inventory` job only; `Rust advisories`, which reads both lock files, gitleaks, `composer audit`, `npm audit` and the image scan passed | success (48861660348); and, started by hand, success (48863689701): the copy of the image to Docker Hub | success (48861660390), the four jobs |

The `Licence inventory` job fails by design: `hbb_common`, a crate of the
servers, states no licence, and the acknowledgement of the owner is pending
(`docs/LICENSING.md`, section 6). The result of the other jobs of `security`
in the runs of `4199e70` and `f6588ae` was not read. Between `aba61ee` and
`d214a04` eleven of twelve `security` runs were cancelled by the next push,
and in the evening three more (`f7681b7`, `e9e5799`, `ac2e144`): each was
still running when the next push came. `55b9b2b` has no run of its own; the
runs that follow it are those of `52b8b91`. `f3d4a3a` and `4b4f963` were
pushed together: the runs are those of `4b4f963`, which was cancelled by the
next push, and both workflows ran to their end at `6a1786f`. `ops-e2e` did
not start after `2b6d108`, because nothing under the paths it watches changed
up to `15ef64a`; it started again at `215b06a` and ran at `f1eb810`; it did
not start at `74e0ab1`, for the same reason, and it ran at
`e87467f`, which changes the installer. Two jobs of `security` do
not run on a push to the default branch, by their own condition in the
workflow file: the dependency review, which runs for pull requests only, and
the scan of the published image, which runs weekly and by hand.

**The external-network test (`e2e-wan`).** Started by hand four times on
2026-12-11, from a computer of GitHub, which is in a network outside the
server's own. It is not in the table above because it has no run on a push.

| Run | Revision | Result |
|---|---|---|
| 48818138381 (15:50 UTC) | `2b6d108` | **failure**: the probe passed; the step that registers the test device stopped at once, `tests/e2e/rig/up.sh: Permission denied`. The script is called by its path there and was not executable in the repository. Fixed in `e9e5799` (the mode of three scripts in the index, and the device script calls the rig's script through `bash`) |
| 48819987005 (16:00 UTC) | `e9e5799` | success: the probe and the device step. The device registered over the public Internet with the key of the server and stayed online for 20 minutes (device 100007454) |
| 48826854011 (16:36 UTC) | `52b8b91` | success, on the upgraded installation (image of `ac2e144`): the probe and the device step (device 451396101) |
| 48863579644 (19:56 UTC) | `e87467f` | success, on the upgraded installation (image of `e87467f`): the probe and the device step (device 479549039, online five minutes and removed afterwards). No session followed (`docs/CHANGE_MANAGEMENT.md`, CHG-019) |

What the probe measured, the same in the three runs that passed: the six TCP
ports answer (443, 21115, 21116, 21117, 21118, 21119); `/api/version` answers
HTTP 200 with `1.0.0`; the certificate is the one of Let's Encrypt for the
official name, and trusted; plain HTTP answers 308 to HTTPS. The name resolving
to one address and the dates of the certificate (2026-12-11 to 2027-03-11) were
read in the first two runs only. **Not probed on its own: udp 21116.** After
each of the first three tests the device and its rows were removed from the
installation, and with them the temporary administrator account that had been
made for the test (one account remains); the rows of the audit table stay (3
after the first test) (`docs/CHANGE_MANAGEMENT.md`, CHG-010). After the fourth
the device row was removed and the audit rows stay (CHG-019).

The sessions that followed the second and the third run were made from the
workstation's browser, not by the workflow: section 9. No session followed the
fourth run.

**Native client builds.** Every client workflow passed on `main` at `aba61ee`
on 2026-12-11, once each, started by hand (Universal edition, unsigned):

| Platform | Run | Jobs that ran |
|---|---|---|
| Windows | 48783146729 | x86_64 (unsigned), aarch64 (unsigned), two bridge jobs (Flutter 3.44.9 and 3.22.3) |
| Linux | 48783154042 | x86_64 (unsigned): DEB, two RPM packages, AppImage; two bridge jobs |
| Android | 48783160850 | arm64-v8a, armeabi-v7a, x86_64, universal, AAB (unsigned); two bridge jobs |
| macOS | 48783167589 | x86_64 (unsigned) on an Intel runner; aarch64 (unsigned, cross-built on an Intel runner); the native aarch64 job skipped by design |
| iOS | 48783174414 | arm64 (unsigned, built on an Intel runner); the native job skipped by design |

Since `aba61ee` the four workflows that upload artefacts changed one line each:
the commit hash of the artifact action (v7.0.1 to v7.0.2, after the build). In
`825bda8` the two composite actions moved to the same hash. Until `758c7e4` no
file a build compiles changed; since then the lock file is the one of patch
12. **No client was started on a device.**

**The owner's decision of 2026-12-11 (`docs/ARCHITECTURE_DECISIONS.md`,
ADR-010):** macOS and iOS are left out; Windows, Linux and Android stay. The
two builds of the Apple platforms in the table above are evidence only: they
are not published and they are not built again.

**The builds on the lock file of patch 12 (night).** The lock update is on
the default branch since `758c7e4`. On it the three platforms that stay were
built again, started by hand (Universal edition, unsigned) at 18:03 UTC:

| Platform | Run | Result |
|---|---|---|
| Windows | 48843255126 | success (the result file of the coordinator, final at 19:50 UTC; read on GitHub at 19:40 UTC): x86_64 (51,124,600 bytes) and aarch64 (47,251,743 bytes), unsigned; the bridge files of 3.22 and 3.44 |
| Linux | 48843277823 | success: one artefact, x86_64, 183,715,951 bytes, unsigned; two bridge jobs |
| Android | 48843319498 | success: one artefact, 259,430,128 bytes, unsigned; its jobs arm64-v8a, armeabi-v7a, x86_64, universal and AAB; two bridge jobs |

So every client that stays in the release was built on that lock file once.
The artefacts stay on GitHub as workflow artefacts and expire (the Windows
ones on 2026-12-25, the bridge files on 2026-12-14).

The builds of `aba61ee` show an older set of dependencies than the lock file
that patch 12 makes.

The `release` workflow has never run: there is no release.

## 8. Secret scan

| Run | Result |
|---|---|
| gitleaks before every push of 2026-12-11 (first pass) | no leaks; the ranges held 20 commits for `f6588ae` and 2 for `aba61ee` |
| gitleaks before the push of `2b6d108`, with the rules of the repository (`.github/gitleaks.toml`, v8.30.1, `--full-history`) | 166 commits scanned, no leak |
| gitleaks before every push of the evening, up to `52b8b91` | no leak; the number of commits read was not recorded |
| gitleaks before the pushes of the night | no leak. The scans of the day before 17:35 UTC ran on a clone that stayed behind the default branch and said so nowhere: it reported 166 commits for three pushes. Since then the clone is moved to the tip on every call and the count is printed beside the count of the branch: 257 commits at `f1eb810`, the whole history |
| The scan of the coordinator over the tree for private details | 0 lines at every push, up to `f1eb810` |
| The same scan as job `secrets` of the `security` workflow (`scripts/ci/gitleaks.sh`) | passed at `aba61ee` (before that run was cancelled), `4d9b016`, `d214a04`, `2b6d108`, `52b8b91` (48824724127), `15ef64a` (48832743908), `758c7e4` (48843237071), `215b06a` (48846547769), `f1eb810` (48850302278), `74e0ab1` (48857781931) and `e87467f` (48861660342) |

The rules matter: without `.github/gitleaks.toml` the scanner stops on names
of the symbol table of libsodium in the built bundle, which the existing
exception covers (`docs/LESSONS_LEARNED.md`).

Earlier: the scan of the whole history was clean on 2026-12-10
(`docs/PROJECT_STATUS.md` of that day).

## 9. Browser verification and the real session

**Pages, first pass.** A self-check of the main session: headless Chromium
with Playwright, on 2026-12-11. The screenshots are private and are not in the
repository.

| What was checked | Where | Result |
|---|---|---|
| Sign-in page, dashboard, session top bar; Persian and English; desktop and phone width | the private installation | product name with its space; Persian subtitle; accent `rgb(255,159,34)`; no upstream name or image; 0 console errors |
| The same pages, both languages | the public name of the product, over HTTPS | the same result |

The facts files of the captures (private) add, for four views (Persian and
English, desktop and phone): 0 console errors in each; the mark of the browser
client answered 200 as `image/png` with the same hash in all four; the downloads
page carries no upstream name or image and no second brand on its card; the
error box of the share page shows the product mark. What the captures show,
and what they do not show, is in `docs/DESIGN_REVIEW.md`.

**Pages, after the second upgrade of the installation (night).** Seen by the
coordinator in Chromium on Windows, on the image of `4b4f963`, with a
temporary account that was removed afterwards. A self-check; no second party
repeated it.

| What was checked | Result |
|---|---|
| The page of the browser client in Persian, at 1440 and at 390 px | `lang="fa"`, `dir="rtl"`; the root of the client computes to Vazirmatn first, and the Persian sentences are drawn in it; the version shown is v1.0.0 |
| The share page in Persian | the same face |
| The same two pages in English | set in the stack of the client |
| The roles page in Persian, at 1366 and at 1160 px | the list equals its wrapper: 1032 in 1032 px (the tallest row 153 px) and 826 in 826 px (186 px); every column and the actions visible. The names and the descriptions of the built-in roles are English (DEF-037) |
| The roles page in English, at 1366 px | 1032 in 1032 px; the tallest row 139 px |
| The devices page in Persian, at 1280 px | 946 in 946 px; its empty state |
| Console errors on these pages | none |

The images of `215b06a` and `f1eb810` change no file of the console, so the
same captures stand for the third and the fourth upgrade. After the rollback
and the update again (CHG-016) the header was read on the sign-in page, through
the proxy over HTTPS: exactly one `Strict-Transport-Security` header,
`max-age=31536000; includeSubDomains`. After the fifth and the sixth upgrade
(CHG-017, CHG-018) the same: one header.

**A real session, 2026-12-11.** The record is `tests/e2e/rig/README.md`, the
test rig of the project: a headless device that runs the unmodified official
client (1.5.5), against the product's own installation, reached through the
public name of the service. The device ran on the network of the installation
and the browser on a workstation of that network.

| Check | Result |
|---|---|
| Device registers at the ID server of the product with its public key | passed: the session's top bar showed the device as online; a device row was in the console |
| Permanent password set through the client | passed |
| Browser client opens a session to the device | passed: opened in 1.7 s, remote screen 1280×800 drawn at 7–8 frames a second, transport `WebRTC, direct`, no console error |
| Keyboard typed in the browser reaches the device | passed: a command typed through the web client created a file on the device |

The first attempt of that day failed for a reason of the rig (a dialog of the
window manager took the keyboard focus); the rig was changed for it (`59f93c9`)
and the device, its rows and its account were removed from the installation
afterwards. This is a run of the team on its own product, a self-check that no
second party repeated. **Not covered by that session:** the path from an
external network, the relay transport, file transfer, several monitors.

**Sessions to a device on an external network, 2026-12-11, in the evening
(CHG-010).** The device was the test device of the `e2e-wan` workflow: started
on the computer of GitHub that ran the workflow and registered over the public
Internet. The browser was the workstation's, in the network of the installation,
over the public name of the product. The tool is `tests/e2e/wan/session.mjs`:
it signs in to the console, opens the browser client to the device, types a
command on the remote computer and moves the pointer. Each session is a
self-check; no second party repeated it.

| Session | Image of the installation | Result |
|---|---|---|
| English, device 100007454 | `076c162` | opened in 1.7 s; remote screen 1280 × 800 drawn, 1 frame a second at the start; transport `WebRTC, direct`; the command created `/tmp/e2e-wan-ok` on the device (seen in the screenshot) |
| Persian, the same device (the tool ran twice) | `076c162` | opened in 1.8 s and, in the second run, in 2.1 s; screen ۱۲۸۰×۸۰۰ drawn («مستقیم با WebRTC»); the command ran on the device at 16:18 UTC; the tool wrote `ok: false` both times |
| Persian, device 451396101, after the upgrade | `ac2e144` | opened in 1.9 s; «مستقیم با WebRTC»; the command ran on the device at 16:40 UTC; `ok: true`; no console error |

Why the tool wrote `ok: false` on sessions that worked: it took a session for
drawn only when the browser client reported a figure of frames per second, and
a remote picture that does not change delivers no new frame, so the figure
stayed empty on a still desktop while the picture was drawn. Corrected in
`52b8b91`: the tool now waits until the canvas has the size of the remote
picture (one that received no frame keeps the default 300 × 150) and judges by
that; the figure is written down as information only. With the corrected tool
the session on the image of `ac2e144` was judged drawn with no figure at all.

One attempt before these received no picture: the canvas kept its default
size. It is the failed first attempt that the message of `52b8b91` names; its
cause was not determined.

What these sessions show:

- a device registers from an external network, and a session between two
  networks opens over a direct WebRTC transport;
- the browser client works in a session in Persian: the resolution in Persian
  digits and the transport in Persian words were read on the screen;
- a command typed in the browser reaches the device over the public name.

What they do not show:

- **the path from a browser on an external network.** In every session the
  browser was in the network of the installation and only the device was
  outside. That path is not tested;
- that the device saw the pointer that the tool moved: nothing checked it;
- that a session ends when Disconnect is clicked: the tool clicks the button,
  catches an error and records `disconnected` without looking;
- udp 21116 on its own: a direct session across two networks is the evidence
  for it that the README of the test names, and no probe measured it;
- the relay transport, file transfer, several monitors, audio, clipboard.

The installation saw the devices of these tests under the router's own address
(the fact sheet of the day calls it hairpin): its records do not show where a
device connects from. Why the router does this was not examined.

## 10. What was not tested

**Not measured at all:**

- any load, concurrency or long-run test; a soak test;
- a remote session whose browser is on an external network (the sessions of
  the evening had the device outside and the browser in the network of the
  installation);
- udp 21116 from outside (the six TCP ports were probed from a network outside
  on 2026-12-11);
- video quality under network impairment.

Stress tests on the shared production infrastructure are forbidden by the
directive; the task for them (T-025) is pending.

**Not tested, by layer:**

- Console: the suite on SQLite, the default database of the image
  (`docs/TEST_MATRIX.md`); the suite on PHP 8.3, 8.4 and 8.6 with the new
  development toolchain; the headers in a real browser
  (`docs/SECURITY_HARDENING.md`); the breach lookup against the live service
  (faked in the tests).
- Browser client: a live session opened from a browser on an external network,
  the relay transport, file transfer, several monitors, fullscreen, the light
  theme in a session, that the device sees the pointer moved from the browser,
  and that a session ends when Disconnect is clicked. A session in Persian was
  made on 2026-12-11 (section 9).
- Image and installer: the installer installing Docker on a host that has none;
  the first automatic run of the scheduled backup (the schedule is on; the
  timer's first run is announced for 2026-12-12 02:33:17 UTC); an update
  between two released versions (one update between two pre-release builds of
  the same version was made, CHG-011 and CHG-013 to CHG-018); an update that
  changes the Caddyfile, run with the corrected tool on the installation (the
  tool installed there holds the corrected comparison of the proxy's file
  since CHG-018, and it was measured there in three cases, section 4; no
  update has changed the Caddyfile yet); a
  restore onto another machine, and a
  restore made from a backup of the installation itself; arm64
  (`docs/DEPLOYMENT.md`, section 10). The
  published image was never installed: the private installation was upgraded
  all day to images built on the workstation, the last of them from
  `e87467f`, because the package on GitHub
  Container Registry is private, and the copy on Docker Hub has not been pulled.
- ID and relay servers: the binaries built from the lock file of `74e0ab1`
  run on the installation since CHG-017, where `serde_json-1.0.157` was read
  in them; what was checked on them there was readiness and the ports of the
  protocol. No session went through them, and the `zstd` crates were not read
  in the binaries. `cargo test --locked` passed on that lock on GitHub
  (section 2).
- Native clients: every client on a device, and the Persian interface of the
  client on a device. The builds of Windows, Linux and Android on the lock
  file of patch 12 (started on `758c7e4`) passed, unsigned (section 7). macOS
  and iOS are left out by the owner's decision of 2026-12-11; while they were
  in, the Apple Silicon runners were not used (the native jobs of the macOS and
  iOS workflows were skipped: both arm64 packages were built on Intel runners);
  the compatibility checklist
  (`clients/mytel-remote/compatibility-checklist.md`: none of its tests has
  been run).
- Website: the live site, the embed in a real page of the theme, other
  browsers, a real release (`website/README.md`, "What was not verified").
- Accessibility: a screen-reader pass, a keyboard-only walk through every
  screen, the target size of every upstream control
  (`design-system/DESIGN_SYSTEM.md`).
- Browsers: anything but headless Chromium. No Firefox, no Safari, no real
  phone, no Chrome or Edge by hand.
- Release: checksums and build information of a release were never produced,
  because no release exists (the image workflow attaches an SBOM and provenance
  to the image it publishes).
- Acceptance: no scenario of `docs/ACCEPTANCE_MATRIX.md` is recorded as passed.

## 11. Known limits of this evidence

1. **Self-checks only.** Every local run was made by whoever built the thing
   that was run. The workflows of the repository ran the same suites on GitHub;
   that is the same tree checked a second time by machines, not a review by a
   second party. No independent review of anything has taken place.
2. **This report repeats; it does not measure.** No count was produced for it.
   A count is worth what the record behind it is worth.
3. **The numbers come from different revisions.** The local console counts come
   from the merges of the dependency work and from `bd8386e`; the counts on
   GitHub from `d214a04`, `2b6d108`, `52b8b91`, `f1eb810`, `74e0ab1` and
   `e87467f`; the
   commands of the installation from the images of `076c162`, `ac2e144`,
   `4b4f963`, `215b06a`, `f1eb810`, `74e0ab1` and `e87467f`; the browser checks
   from `076c162`,
   `ac2e144` and `4b4f963`; the external network runs from `e9e5799`, `52b8b91`
   and `e87467f`; the
   website from `f6588ae`; the patch series and the first client builds from
   `aba61ee`; the second client builds from `758c7e4`. No single revision was
   measured on every layer.
4. **The installation that was examined is not the published product.** It ran
   a locally built image of `076c162` (24 commits of the first-parent line
   behind `2b6d108`, 18 of them merges) until the evening, and from the evening
   on images built on the workstation: `ac2e144` (CHG-011), then `4b4f963`,
   `215b06a`, `f1eb810`, `74e0ab1` and `e87467f` (CHG-013 to CHG-015, CHG-017,
   CHG-018, and the rollback of CHG-016).
   None is the image the `image`
   workflow published or the copy on Docker Hub; that copy is, since 19:58 UTC,
   the image that workflow built from `e87467f`, and it was not installed on
   the private installation.
5. **The browser evidence cannot be checked from the repository.** The captures
   and the facts files are private. A reader has this report's word for them.
6. **One browser engine, driven without a person looking.** Headless Chromium
   cannot show what a font looks like on a phone, what a screen reader reads,
   or what a user does.
7. **At rest, with nobody using it.** The checks of the installation were made
   while nobody used it; nothing says how it behaves with sessions open.
8. **Two counts of the console suite.** 2078 in the workflow on GitHub at
   `52b8b91`, 1968 and 6 skipped locally at `bd8386e`; the difference is not
   explained (section 2).
9. **Skipped tests are counted as skipped.** Six in the local console suite,
   none in the workflow on GitHub, one in the browser client; none is itemised
   here.
10. **Checks whose count was not read.** For the end-to-end job at `076c162`
    only the verdict is known.
11. **In every session over two networks the browser was inside.** The device
    was on an external network and the browser in the network of the
    installation. Nothing here says how the browser client behaves for a user
    who is away.
12. **The end of a session and the pointer were not checked.** The session tool
    records that it disconnected after a click whose failure it swallows, and
    nothing on the device confirmed the pointer movement.
13. **The upgrades and the backup were made on one installation.** Six
    updates by the night (CHG-011, CHG-013, CHG-014, CHG-015, CHG-017 and
    CHG-018), one rollback and the update again (CHG-016), and one manual
    backup tested by its own tool: no second installation, no restore from that
    backup, and the first automatic run of the schedule has not been seen.
14. **The reads of the night are those of the coordinator alone.** The smoke
    tests of the images, the six upgrades, the rollback, the reads of the
    public surface after the second upgrade and after the operations of
    CHG-016, CHG-018 and CHG-019, the comparison of the proxy's file measured
    in three cases, and the look at the pages in a browser were made by the
    coordinator and written down in a fact sheet and in result files;
   this report repeats them. What the workflows of GitHub said was read for
   this report.

## 12. The release 1.0.3 — what was run, and on what (2026-12-21)

The commit of the tag `v1.0.3` is `a6fea97`, on the default branch. Everything in
this section was made by whoever built the release: a self-check, on the machines of
a private lab and on the workflows of the repository. Nothing was reviewed by a second
party. The times are UTC. Private addresses and the files of evidence are not in the
tree; a reader has this section's word for what only they can show.

### 12.1 On GitHub

| Workflow | Ref | Run | Result |
| --- | --- | --- | --- |
| `ci` | `a6fea97` (main) | 50845465815 | green, ten jobs. Read in its log: the console suite 2367 passed with 20627 assertions on MariaDB 10.6 and the same on MySQL 8.4; 2535 keys, 15 languages, no drift; the browser client 79 files, 810 passed, 1 skipped; the ID and relay servers 105 passed in 14 test binaries; ShellCheck, actionlint, Pint, PHPStan with Larastan, the build kit on bash 3.2 and the licence inventory of the native clients |
| `security` | `a6fea97` (main) | 50845465806 | green |
| `image` | `a6fea97` (main) | 50845465930 | green |
| `ops-e2e` | `a6fea97` (main), by hand | 50845610965 | green, four jobs: the unit tests of the installer, the image built from `docker/Dockerfile`, the Compose deployments on a real engine, a real installation and the `mytel-remote` command |
| `image` | tag `v1.0.3` | 50850272671 | green: the image for linux/amd64 and linux/arm64, and the draft of the release with its ten files |
| `security` | tag `v1.0.3` | 50850272717 | green |
| `image`, the manual job with the commercial registry | tag `v1.0.3` | 50852629609 | green: the copy on Docker Hub |
| `image`, the manual job with the commercial registry | `a6fea97` (main) | 50853413019 | green: the tag `main` on Docker Hub |
| `release` | on the event of the publication | 50859229908 | green, five jobs: the tag, the browser client, the console on MySQL 8.4 and on MariaDB 10.6, and checksums, SBOM and build information |

Before each push the two private scans ran on the tree: the secret scan over the
whole history of the ref found no leak, and the scan for the addresses and names of the
owner's network found nothing.

### 12.2 The release

- Published on 2026-12-21 at 17:34 as a full release: not a draft, not a pre-release.
- Fourteen assets. Ten were made by the `image` workflow on the tag: `bootstrap.sh`,
  `install.sh` and `install.sha256`; `bootstrap-native.sh`, `install-native.sh` and
  `install-native.sha256`; the two bundles of the installation without a container,
  amd64 (66,606,354 bytes) and arm64 (63,975,264 bytes), each with its `.sha256`. Four
  were attached by the `release` workflow on the event of the publication: `SHA256SUMS`
  (13 lines), `build-info.json` and the two SBOMs of the image.
- Before publication the ten files of the draft were compared with the files of the
  tag: every file of the release is the file of the tag, and every checksum holds.
- After publication the fourteen assets were downloaded from a workstation with no
  credential: the thirteen files of `SHA256SUMS` all check; `build-info.json` names
  version 1.0.3, the tag `v1.0.3`, `prerelease: false`, the source commit and
  `signing: none`.
- Not signed: the image (it carries an SBOM and a build provenance attestation made
  by the workflow, and neither is signed), the installer files and bundles on their
  own, and every client package.
- On 2026-12-21, after the publication, the four files made by the `release` workflow
  were signed with the OpenPGP key of the project; the four signatures and the public
  key were added to the release (nineteen assets), and the signatures were verified
  again from the public addresses with no credential, in a fresh key ring that held
  the public key file only: four of four good, the fingerprint the one named in
  `RELEASE_SIGNING.md`. The fourteen files of the publication were not replaced.

### 12.3 The image

`dashsaman/mytel-remote:1.0.3`, `1.0` and `latest` hold one manifest list
(`sha256:6a4bd41529a8b5f3c8c63ecca2d5894267efc0cc1ad2605ec62085c1ed610596`), for
linux/amd64 and linux/arm64, read without a credential. The tag `main` holds the image
built from `a6fea97`
(`sha256:5028a7389a9a0e2908c4de2de5817c783704e218da261a382fccc3341187b45c`). The
image was pulled from Docker Hub by the installer on five fresh machines and run there,
on x86-64 only.

### 12.4 The lab: the files of the tag, on five fresh machines

Each machine was made again from its cloud image before the round (x86-64, two
processors, 2 GB of memory, a private network of the test host, no Docker on it). The
ten files of the release were put on a private mirror and checked there against the
tag, file by file and by their checksums; the image came from Docker Hub.

| System | With Docker: fresh | the tool | removal | 1.0.2 → 1.0.3 → back | with MariaDB | Without Docker: fresh | the tool | removal | 1.0.2 → 1.0.3 → back |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Ubuntu 22.04 | 532 s | ok | ok | 179 s / 16 s | ok | 11 s | — | ok | 10 s / 6 s |
| Ubuntu 24.04 | 553 s | ok | ok | — | — | 16 s | ok | ok | 12 s / 8 s |
| Ubuntu 26.04 | 535 s | ok | ok | — | — | 14 s | ok | — | — |
| Debian 12 | 523 s | ok | ok | 168 s / 17 s | — | 20 s | — | — | — |
| Debian 13 | 567 s | ok | ok | — | ok | 16 s | — | ok | 9 s / 7 s |

What each column holds:

- **Fresh, with Docker.** The installer put Docker on the machine, pulled the image
  from Docker Hub, wrote the address of the machine for the desktop and mobile apps,
  and the container came up healthy.
- **The tool, with Docker** (the same steps on each): `version` names 1.0.3 and the
  image; the administrator signs in and 24 pages of the console answer 200; the link
  to the site and the brand images are on the home page; the page of the browser
  client dials no `localhost`; the settings page names the switch of the product and
  no variable of the upstream; `doctor` passes every check and names two warnings (an
  address of a private network; a console served over plain HTTP); a backup is
  verified; stop and start; restart; a new password for the administrator.
- **Removal.** `purge` with the name of the project on the input: with Docker no
  container, no file of the tool, no setting, no data and no image is left, and the
  backups are kept on purpose and said so; without Docker the releases, the tool, the
  settings, the data, the backups and the three folders are gone, and the port does
  not answer.
- **From 1.0.2 up and back.** The published one command of 1.0.2, then the update to
  1.0.3 with a backup made first, a backup of the new version verified, the rollback,
  and after each step the administrator signed in and the pages answered. With Docker
  the update carries the download of the image (179 and 168 seconds) and the rollback
  took 16 and 17 seconds. Without Docker the update took 9 to 12 seconds. The
  rollback of the first chain was not made: the job did not give the option that a
  machine without a terminal needs, and the tool refused as it should (exit 2); a
  second job made it on each of the three systems (6 to 8 seconds, signed in again on
  1.0.2), then the update again (11 seconds).
- **With MariaDB.** After a removal, a fresh installation with MariaDB (355 seconds
  on Ubuntu 22.04, 391 on Debian 13); a backup whose SQL dump is complete, verified;
  a restore of it: `doctor` with no failed check, the administrator signed in.
- **Fresh, without Docker.** The bundle of the release in 11 to 20 seconds; the
  address of the machine written; the console answers on its port; `doctor` with no
  failed check; a backup verified; the firewall of the machine not changed.
- **The tool, without Docker.** Sign-in with the password of the file and the refusal
  of a wrong one; the secrets masked by `config`; `doctor`; `health`; the password
  reset and its two refusals; backups; a restore that undoes a change of the
  password, and the refusal of a file that is not an archive; stop, start and
  restart; the logs and their rotation; wrong input (an update to a version that does
  not exist changes nothing).

Read on two of the machines: the page of the browser client names the address of the
machine in its two sockets, and `localhost` stands only inside the catalog of the
page; the home page shows `v1.0.3` and the line that names CortenDesk.

### 12.5 The two commands of the README, from the public release

After the publication, two machines were made again, and the one command of the README
of each way was run as it stands, from the public release, with the answers given as
options because no terminal asks.

- **Ubuntu 22.04, with Docker** (no Docker on the machine): installed in 356 seconds,
  the container `dashsaman/mytel-remote:1.0.3` healthy, the address of the machine
  written. Then the tool, with the steps of the lab, and the proof of DEF-095: a
  setting was written and `restart` ran; the container was made again with the new
  value (read from the container itself), and again with the old one when the setting
  was taken out; signed in after each. Then the removal.
- **Ubuntu 24.04, without Docker**: installed in 160 seconds (the download of the
  bundle from GitHub included); the tool names the revision `a6fea97`, console
  `1.24.2`. Then the tool, with the steps of the lab, and the removal.
- **Ubuntu 24.04, without Docker, from 1.0.2 up and back with nothing but public
  files**: the published one command of 1.0.2 from GitHub (170 seconds), then
  `mytel-remote-native update --version 1.0.3` with no address given — the tool went to
  GitHub by itself (134 seconds with the download of the bundle): `doctor` names the
  release `a6fea97`, the administrator signs in; a backup verified; the rollback
  (6 seconds) put 1.0.2 back, signed in again; the update again (133 seconds).

### 12.6 Sessions of the browser client

- On a console built from the sources of the release, with a Linux desktop that has
  no H.264 encoder as the device: on a page without HTTPS, in English and in Persian,
  the session ended at once with the reason and what to do — one connection, no new
  attempt, and the device stopped sending; on a page over HTTPS the screen of the
  device was drawn, the keyboard reached it, and the transport was the relay (the
  session tool wrote `ok: true`, `screenDrawn: true`).
- From a network outside that of the installation, through a production router, to a
  device behind two address translations: over the public relay servers, the screen
  (1280x800) was drawn, and three commands typed in the browser stand in the terminal
  of the device. The temporary path on the router and on the test server was removed
  by its own timers (`CHANGE_MANAGEMENT.md`, CHG-021).

### 12.7 What was not tested

- The image and the bundle of arm64 on a machine of that architecture.
- A certificate of Let's Encrypt through the installation without a container; a
  page without HTTPS with a device that has an H.264 encoder; a session that ends
  with the Disconnect button, and the pointer; a direct session with a picture on
  this code (two direct sessions were established, on a page that could not show
  them).
- The Android, Windows and Linux clients: they are not in the release.
- The owner's installation: its server did not answer on 2026-12-21, so it still
  runs `1.0.2`.
- Other browsers, a real phone, a screen reader, any load.

## 13. The release 1.0.4 — what was run, and on what (2026-12-21 and 2026-12-22)

The commit of the tag `v1.0.4` is `1637a68`, on the default branch. As in section
12, everything was made by whoever built the release: a self-check. The lab of
real machines no longer exists (its machines were removed on 2026-12-21); what
stood in for it is said where it was used. The times are UTC.

### 13.1 On GitHub

| Workflow | Ref | Run | Result |
| --- | --- | --- | --- |
| `ci` | `1637a68` (main) | 50903875283 | green. Read in its log: the console suite 2367 passed with 20627 assertions on MariaDB 10.6 and the same on MySQL 8.4; 15 languages, no drift; the browser client, 79 files; the ID and relay servers 105 passed in 14 test binaries; ShellCheck, actionlint, Pint, PHPStan, the build kit on bash 3.2, the licence inventory of the native clients |
| `security` | `1637a68` (main) | 50903875413 | green |
| `image` | `1637a68` (main) | 50903875704 | green |
| `ops-e2e` | `1637a68` (main) | 50903875578 | green after one rerun. Three of its four jobs passed at once. The job "A real installation, and the `mytel-remote` command" failed at its first run: 249 checks, 12 failed, all with one cause — when Caddy was started in the group of the built-in TLS, port 443 was already taken on the runner (`address already in use`), seconds after the check of the free ports had passed. The same job, run again with no change to anything, passed. What took the port was not found; it was not reproduced |
| `image` | tag `v1.0.4` | 50911375094 | green: the image for linux/amd64 and linux/arm64, and the draft of the release with its ten files |
| `security` | tag `v1.0.4` | 50911375229 | green |
| `image`, the manual job with the commercial registry | tag `v1.0.4` | 50912064766 | green: the copy on Docker Hub |
| `release` | on the event of the publication | 50914153865 | green |

Before the push the two private scans ran on the tree and found nothing. On the
workstation, before the push: the unit tests of the installer (450 checks, 0
failed, on Debian 12 and on Ubuntu 24.04), ShellCheck, and the suite of the
browser client (79 files, 816 passed, 1 skipped) with its type check.

### 13.2 The release

- Published on 2026-12-21 at 22:25 as a full release: not a draft, not a
  pre-release.
- Ten files were made by the `image` workflow on the tag and four were attached
  by the `release` workflow on the event of the publication: `SHA256SUMS`
  (13 lines), `build-info.json` and the two SBOMs of the image.
- Before the publication the ten files of the draft were compared with the files
  of the tag: every file of the release is the file of the tag, and every
  checksum holds.
- After the publication the fourteen assets were downloaded from a workstation
  with no credential: the thirteen files of `SHA256SUMS` all check;
  `build-info.json` names version 1.0.4, the tag `v1.0.4`, `prerelease: false`
  and the source commit.
- The four files made by the `release` workflow were signed with the OpenPGP key
  of the project; the four signatures and the public key were added to the
  release (nineteen assets), and the signatures were downloaded again from the
  public addresses and verified in a fresh key ring that held the public key file
  only: four of four good, the fingerprint the one named in `RELEASE_SIGNING.md`.
- **Wrong in this release:** `build-info.json` says the four files are signed
  "before the release is published". They are attached after the publication and
  signed after that; the sentence is wrong about the order (`DEFECT_REGISTER.md`,
  DEF-115). The file is signed as it is and was not replaced.
- Not signed: the image (it carries an SBOM and a build provenance attestation,
  neither signed), the installer files and bundles on their own, and every client
  package.

### 13.3 The image

`dashsaman/mytel-remote:1.0.4`, `1.0` and `latest` hold one manifest list
(`sha256:ef7153fe58f1796df9250543a549977774f22bfae59bf1d8600cf7ebf700f18f`), for
linux/amd64 and linux/arm64, read without a credential. The tag `main` on Docker
Hub was not moved by this release; it still holds the image built from `a6fea97`
(section 12.3). The image was not pulled and run from Docker Hub on a fresh
machine for this release: the Docker way was run on GitHub only (the end-to-end
job of `ops-e2e`, with an image built from the same commit).

### 13.4 The round before the publication: the installation without a container

With the ten files of the draft, on two machines with systemd that are not real
machines — privileged containers of the container engine of the workstation, on
Ubuntu 24.04 and on Debian 12, x86-64:

- A fresh installation from the bundle and its checksum: the installer ends with
  0, the console answers "ready" with 200 from the workstation.
- `status`: release 1.0.4 (`1637a68`), the target active, the five services
  running, the administrator named.
- `doctor`: every check ok and exit 0; one warning, the one about plain HTTP,
  with the new wording of DEF-112.
- `stop` (exit 0; every service inactive), `start` (exit 0), `restart` (exit 0),
  the console ready again, and no failed unit.
- **What this round found (DEF-114):** the disk line of `doctor` printed the
  number twice ("840429 MB free for the data840429") on both machines. The cause
  is the correction of DEF-111 in `9223417`: `${free:-word}` gives the value of
  the variable when it is set, not nothing. The verdict of the check was right;
  the line was wrong. It is corrected in the next release, with a unit test that
  the round of 1.0.4 did not have.
- Not run in this round, for the lack of a real machine and of a published
  earlier bundle to come from: the update from 1.0.3 and the rollback, a restore,
  removal. The corrections of `9223417` to those commands are covered by the unit
  tests of the installer only.

### 13.5 The clients, tried and not published

The clients are not in the release 1.0.4: their licence review is not closed
(`LICENSING.md`, `CLIENTS.md`). They were built by the three client workflows on
GitHub from `98e0dda` with the kit at version 1.0.3 (runs 50893206741 for
Windows, 50893233202 for Linux, 50893259580 for Android; all green; every package
unsigned, the Android packages with the debug key of the runner; the artefacts
are kept fourteen days). Every package carries the brand: the inspection of the
workflow found the product name in each program and no forbidden identifier, and
the names of the packages, the programs, the desktop entry, the service, the
settings folder and the window titles are the product's.

Tried on the workstation of the engineering agents against an installation of
1.0.3 on a private network of the container engine (no credential, no public
address):

- **Linux (the Debian package).** Installed on a desktop without a display server
  of its own (a virtual display). The program opened with the brand, took an
  identifier and registered at the ID server of the installation. On a secure
  page of the browser client (`localhost`), the screen of the desktop was drawn
  at 1280×800 over the relay and what was typed in the browser was carried out on
  the device: the command typed created its file there. On a page without HTTPS
  the session ended at once with the reason (DEF-096): this desktop sends no
  H.264 there. The official client of the pinned version, installed for a moment
  on the same desktop, reports the same lists of encoders and decoders as the
  branded client.
- **Windows (the portable program of x86-64).** Started on the workstation
  without installation. It opened with the brand, took an identifier and showed
  "Ready", registered at the installation. The browser client reached it over a
  direct connection and the branded request for access appeared on its screen
  with the permissions it asks for. **The session was not completed:** the
  program refuses a permanent password while it is not installed ("Installation
  and administrative privileges required"), and the acceptance of the request on
  its window was not managed by the automation of the test. The MSI was not
  installed. The program was stopped and its files were removed afterwards.
- **Android.** Not completed: the emulator of the workstation refused to install
  (its package service did not answer).
- Not tried on any platform: the client as the controlling side, a file transfer,
  the editions other than Universal, the arm64 packages on a machine of that
  architecture, the RPM packages, the AppImage.

### 13.6 What was not tested

- Everything that needs a real machine: both ways of the installation outside
  GitHub and the containers of the workstation, the update from 1.0.3 and the
  rollback of both ways, an update from an image without a repository digest
  (DEF-106) on a real installation, the questions of the installer on a terminal.
- The three corrections of the browser client (`9223417`: DEF-107, DEF-108,
  DEF-109) on a live page: unit tests only.
- The image and the bundle of arm64 on a machine of that architecture.
- The owner's installation: its server did not answer on 2026-12-21 nor on
  2026-12-22, so it still runs `1.0.2`.
- Other browsers, a real phone, a screen reader, any load.

### 13.7 The register of acceptance

The pass of 2026-12-22 wrote 76 lines, each read from a test in the tree or from
the release page: 147 of 353 requirements with recorded evidence (41.6 percent),
206 not run, none failed. The register keeps its rule: a line only where a test
asserts the behaviour the requirement names, every named thing of it. What the
pass found wrong in the tree and left as it is: the three tests of the health
probes of the console read the Dockerfile of the upstream project, not the one
the product ships (`docker/Dockerfile`, whose health check is on readiness); the
image layers are scanned for vulnerabilities only, never for secrets; the name of
`ScheduleLocksTest` promises more than its one test about signal handlers.

## 14. The release 1.0.5 — what was run, and on what (2026-12-21)

The commit of the tag `v1.0.5` is `d2617a7`. From 1.0.4 it changes two things of
the product — the disk line of the doctor of the installation without a container
(DEF-114) and the sentence of `build-info.json` about the signatures (DEF-115) —
and it holds the records of section 13. The conditions are those of section 13: a
self-check, and no real machine.

### 14.1 On GitHub

| Workflow | Ref | Run | Result |
| --- | --- | --- | --- |
| `ci` | `d2617a7` (main) | 50923075875 | green (its counts were not read again: neither the console nor the browser client changed since `1637a68`) |
| `security` | `d2617a7` (main) | 50923075826 | green |
| `image` | `d2617a7` (main) | 50923075818 | green |
| `ops-e2e` | `d2617a7` (main) | 50923075876 | green at once, four jobs |
| `image` | tag `v1.0.5` | 50927003035 | green: the image for linux/amd64 and linux/arm64, and the draft of the release with its ten files |
| `security` | tag `v1.0.5` | 50927002991 | green |
| `image`, the manual job with the commercial registry | tag `v1.0.5` | 50929244960 | green: the copy on Docker Hub |
| `release` | on the event of the publication | 50929741390 | green, five jobs |

Before the push: the two private scans found nothing; on the workstation the unit
tests of the installer (413, 456 and 76 checks, 0 failed, on Debian 12 and on
Ubuntu 24.04) and ShellCheck.

### 14.2 The release

- Published on 2026-12-21 at 23:54 as a full release: not a draft, not a
  pre-release.
- Ten files were made by the `image` workflow on the tag and compared with the
  files of the tag before the publication: every file of the release is the file
  of the tag, and every checksum holds. Four were attached by the `release`
  workflow on the event of the publication.
- After the publication the fourteen assets were downloaded from a workstation
  with no credential: the thirteen files of `SHA256SUMS` all check;
  `build-info.json` names version 1.0.5, the tag `v1.0.5`, `prerelease: false`,
  the source commit and the corrected sentence: the evidence files are attached
  after the publication and signed after that.
- The four evidence files were signed with the OpenPGP key of the project; the
  signatures and the public key were added (nineteen assets, read as the public
  API names them) and the signatures were downloaded again from the public
  addresses and verified in a fresh key ring: four of four good.

### 14.3 The image

`dashsaman/mytel-remote:1.0.5`, `1.0` and `latest` hold one manifest list
(`sha256:f7a476130bad1526097b8eb62380a461ebab5078e8cd0cb45fce99a97cba68de`), for
linux/amd64 and linux/arm64, read without a credential. The tag `main` on Docker
Hub was not moved. The image was not pulled from Docker Hub onto a fresh machine
for this release.

### 14.4 The round before the publication

The installation without a container, with the ten files of the draft, on the two
machines with systemd of section 13.4 (Ubuntu 24.04 and Debian 12, containers of
the workstation): the installer ends with 0, the console is ready, `status`,
`doctor` (every check ok, exit 0), `stop`, `start`, `restart`, ready again, no
failed unit — and the disk line prints its number once on both ("ok 841142 MB
free for the data"). DEF-114 is closed on what was seen there.

### 14.5 After the publication: the one command of the README, from the public release

- **Without Docker.** On a terminal of a fresh machine with systemd (a container
  of the workstation), the command exactly as the README has it, with `sh` for
  `sudo sh` because the shell is root there, every question answered with its
  default by Enter (six questions): on Ubuntu 24.04 it ended with exit code 0
  after 16 seconds, on Debian 12 after 19 seconds. From the workstation the
  console answered ready with 200; the tool named release 1.0.5 (`d2617a7`) and
  `doctor` passed every check. The same command of the public release 1.0.4 had
  done the same on Ubuntu 24.04 in 24 seconds.
- **With Docker: not achieved.** Twice on Ubuntu 24.04 the command installed the
  engine and its plugin from the official repository, as it says, and the engine
  then could not extract the layers of the image ("failed to extract layer … to
  overlayfs"), the second time with a folder of its own for its images; the
  installer stopped with exit code 10 and its message about the download. This is
  an engine inside a container of the workstation: on GitHub the Docker way ran
  end to end at the same commit (the job of `ops-e2e`), and on 2026-12-21 on five
  real machines with 1.0.3 (section 12.4). The command of a public release with
  Docker was not run on a real machine for 1.0.4 or 1.0.5.

### 14.6 What was not tested

- Everything that needs a real machine: both ways outside GitHub and the
  containers of the workstation, the one command with Docker from the public
  release, the update from 1.0.4 and the rollback of both ways, an update from an
  image without a repository digest (DEF-106) on a real installation.
- The three corrections of the browser client (`9223417`) on a live page: unit
  tests only.
- The image and the bundle of arm64 on a machine of that architecture.
- The owner's installation: its server did not answer on 2026-12-21 nor on
  2026-12-22, so it still runs `1.0.2`.
- The clients (section 13.5). The Android client was not installed anywhere: the
  emulator of the workstation did not get its package service up in three boots
  (its system server was stopped by its own watchdog), and the manager that makes
  a new virtual device is not installed there.
- Other browsers, a real phone, a screen reader, any load.

### 14.7 The register of acceptance

Not changed by this release: 147 of 353 requirements with recorded evidence.

## 15. A test of the servers that failed on the records (2026-12-22)

The push of the records (`57dabbc`: documents only) turned the workflow `ci`
red in one job, "ID and relay servers (Rust)" (run 50934942706): in
`stream_registration` the test `signalling_messages_over_1_mib_are_refused`
stopped at its first line with "hbbs exited during startup". Eleven tests of the
file passed and the other nine jobs were green. What the server wrote went to
nowhere, so the cause is not known (DEF-116). The rerun of the job on the same
commit passed (03:00 UTC); `security` and `image` passed at once.

The tests were changed in that file alone: the ports are checked on the
any-address where the two servers bind them, what a server writes goes to a
file of its folder, a server that leaves during its start is started again on
other ports, three times at most, and the wait for a listening server is ten
seconds. The product does not change, and no release is cut for it.

What was run with the change, on the workstation, in the image of CI and with
the command of CI (`scripts/ci/servers-test.sh`; a container, not a real
machine):

- `cargo test --locked` three times: 105 tests, 0 failed, each time (50, 15, 9,
  3, 1, 1, 3, 4, 12, 5 and 2, binary by binary).
- `cargo test --locked --test stream_registration` four times in a row with the
  wait of ten seconds: 12 passed each time. With the wait of five seconds that
  the file had before, seven of ten runs failed: eight or nine of the twelve
  servers had not listened after five seconds, and the last line of each was the
  one before the line that says its key is written. A server listens in about
  150 ms when the disk is quiet (measured in the same image, twelve started at
  once); the disk of the workstation was busy.
- On GitHub: the workflows of the commit that carries the change — on its work
  branch, then on the default branch after the merge — are its evidence there;
  their run numbers stand under the commit in the tab of the actions.

Not changed: the other test files of the servers (`udp_punch.rs`,
`signalling_handshake.rs`, `admin_console.rs`, `relay_websocket.rs`,
`relay_report.rs`) still send what their servers write to nowhere. None of them
failed.
