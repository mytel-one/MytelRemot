# MyTel Remote — Defect Register

Severity: P0 critical · P1 high · P2 medium · P3 low · P4 enhancement.
Every P0/P1 and every release-blocking P2 must be resolved before stable publication.
Severity is never changed to satisfy a release gate.
This public register contains no private address, credential or router detail; those stay in the private deployment record.

Last updated: 2026-12-10

## DEF-006 — Browser client chrome has no right-to-left rules

- Severity: P2
- Priority: 2
- Component: Web client / localization
- Environment: browser
- Expected: Persian technicians use the in-session toolbar, menus and file-transfer panel in right-to-left layout
- Actual: the page now carries the document direction and the Persian strings, but 44 stylesheet rules still position elements with physical left and right values
- Root cause: upstream stylesheet written for left-to-right only
- Proposed solution: replace the physical values with logical properties and verify in a real Persian session on desktop and mobile widths
- Regression test: browser check of a Persian session in the acceptance scenarios
- Status: **Open**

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
- Regression test: catalog parity test of `lang:check`
- Status: **Open**

## DEF-009 — Accounts created outside the organizations pages get no organization

- Severity: P2
- Priority: 1
- Component: Tenancy
- Environment: web
- Expected: every account belongs to an organization
- Actual: an account created on the Users screen, by accepting an invitation or through single sign-on gets none; only the organizations pages place it
- Root cause: the organizations package covers its own pages only
- Proposed solution: place every new account in the default organization on a single-organization installation and in the organization of the creating or inviting account otherwise
- Regression test: tenant isolation tests of the organizations package
- Status: **Open**

## DEF-010 — Device enrollment of a signed-in client is not held to the account's organization

- Severity: P2
- Priority: 2
- Component: Tenancy
- Environment: server
- Expected: a device that registers with an account's token lands in that account's organization
- Actual: the enrollment helper does not read the organization of the signing-in account
- Root cause: the organizations package covers its own pages only
- Proposed solution: derive the organization from the token's account during enrollment and cover both directions with a negative test
- Regression test: device assignment tests of the organizations package
- Status: **Open**

## DEF-011 — The Devices screen does not choose an organization on approval

- Severity: P3
- Priority: 3
- Component: Tenancy
- Environment: web
- Expected: approving a pending device on the upstream Devices screen places it in an organization
- Actual: the device stays outside every organization until it is assigned on the customers page
- Root cause: the organizations package covers its own pages only
- Proposed solution: default organization for single-organization installations; a choice for the rest
- Regression test: device assignment tests
- Status: **Open**

## DEF-012 — Single sign-on keeps the access token in clear until the client polls

- Severity: P3
- Priority: 3
- Component: Security / client single sign-on
- Environment: server
- Expected: no access token is stored in clear
- Actual: `OidcAuthRequest` keeps the token the identity provider issued until the RustDesk client fetches it; the row now hides it from JSON
- Root cause: upstream flow design
- Proposed solution: encrypt the value at rest or store only what the client needs to re-request it
- Regression test: single sign-on tests
- Status: **Open**

## DEF-013 — A device added by hand on the Devices screen is claimable for fifteen minutes

- Severity: P3
- Priority: 3
- Component: Security / devices
- Environment: web
- Expected: a row created by an operator cannot be taken over by a client that sends any hardware identifier
- Actual: the row is created as active without an identifier, so the first client that sends one may claim it within the claim window
- Root cause: claim rule of the security package applies to every row without an identifier
- Proposed solution: create the row as pending, or tie it to the account that adds it
- Regression test: device claim tests of the security package
- Status: **Open**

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
- Status: **In progress** (no change made yet)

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
