# MyTel Remote — Change management

How a change reaches the code, an installation or the network, and where it
is recorded. The private record of the owner's infrastructure (addresses,
credentials, router configuration) is kept outside this repository; this
document holds the process and a sanitized log.

Last updated: 2026-12-10.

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
- Docker Hub is a manual copy until its credential exists (DEF-001).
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
| — | — | No change yet. The change for the public exposure (destination NAT for the service's address and ports, one static DNS entry, with an automatic rollback) is prepared and rehearsed read-only. | — |

### Public DNS and website

| ID | When (UTC) | What changed | Result |
| --- | --- | --- | --- |
| — | — | No change. The service name resolves to the approved public address already. The website is not modified. | — |

## 6. How to add an entry

Give the change the next identifier of its target, write the sanitized row
(one line: what, without addresses or credentials) into the table above and
the full detail into the private log, and link both from the task or defect
the change belongs to.
