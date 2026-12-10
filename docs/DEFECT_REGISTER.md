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
