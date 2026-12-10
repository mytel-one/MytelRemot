# MyTel Remote — Task Register

Task states: Pending · In progress · Implemented · Awaiting verification · Verified · Blocked.
"Implemented" never means "Verified".

Last updated: 2026-12-10

| ID | Task | Workstream | Depends on | State | Evidence |
|---|---|---|---|---|---|
| T-001 | Secure credential availability (server, router, GitHub, Docker Hub) | Infrastructure | — | Verified (Docker Hub: Blocked) | DEF-001; private deployment record |
| T-002 | Read-only inventory of the deployment host | Infrastructure | T-001 | Verified | private deployment record, 2026-12-09 |
| T-003 | Read-only router discovery and infrastructure baseline | Infrastructure | T-001 | Verified | private deployment record, 2026-12-09 |
| T-004 | Public DNS validation | Infrastructure | — | Verified | resolves to the approved address, no proxy |
| T-005 | Destination repository inspection | Release | — | Verified | public, default branch `main` |
| T-006 | Requirement register and acceptance matrix | Governance | — | Verified | `docs/acceptance/`, `docs/ACCEPTANCE_MATRIX.md`; 10 of 353 verified with evidence |
| T-007 | Upstream source audit (CortenDesk, CortenDesk Server, RustDesk, RustDesk Server) | Architecture | — | Verified | research notes in the private work record; ADR-001 pins the audited revisions |
| T-008 | MyTel brand analysis and official assets | Design | — | In progress | brand audit and product marks on the design branch (commit 4eb6421) |
| T-009 | Architecture decisions and repository layout | Architecture | T-007 | Verified | `docs/ARCHITECTURE_DECISIONS.md`, `docs/CONFIGURATION_CONTRACT.md`, subtree tags, registered submodule |
| T-010 | Design directions, scoring and design system | Design | T-008 | In progress | five scored directions, tokens with measured contrast, brand fonts on the design branch |
| T-011 | Web application redesign and localization (fa-IR, en-US, RTL) | Frontend | T-009, T-010 | In progress | Persian complete in two passes on `main` (2346 keys); shell, sign-in pages and remaining pages still on the design branch; DEF-006 |
| T-012 | Server stack: images, compose, API, security hardening | Backend | T-009 | In progress | security package on `main` (commit d24fec1); images and Compose on the operations branch; API package in progress (T-023) |
| T-013 | Browser remote desktop verification | Frontend | T-011, T-012 | In progress | verified against the reference instance with a real device and with an external-network script; not yet against the product image |
| T-014 | Native client branding, editions and build pipelines | Native | T-007, T-010 | In progress | patch series applied on GitHub, bridge files generated; first platform builds failed and are being fixed; no artefact built yet |
| T-015 | Installer, `mytel-remote` CLI, backup and restore | Lifecycle | T-012 | In progress | on the operations branch; installer tests in flight |
| T-016 | Automated test suite and CI | Quality | T-011, T-012 | Awaiting verification | `ci` workflow green on GitHub (commit 0edbeba), `security` workflow green (commit 72749bd); image scan waits for the image |
| T-017 | Private staging deployment | Infrastructure | T-012, T-015 | Pending | host prepared (Docker, security updates, key-only deployment, brute-force protection) |
| T-018 | Controlled NAT, TLS and public exposure | Infrastructure | T-017 | Pending | change plan and scripts ready and rehearsed read-only; no router change made |
| T-019 | Documentation (English and Persian) and website package | Documentation | T-011, T-015 | Pending | architecture, configuration, localization, tenancy, security and integration guides exist; the rest is open |
| T-020 | Release automation, image publication | Release | T-016 | In progress (Docker Hub: Blocked by DEF-001) | `image` and `release` workflows on `main`; first image publication waits for the Dockerfile |
| T-021 | Review cycles 1–6 and acceptance scenarios | Quality | T-013, T-017 | Pending | `docs/DEFECT_REGISTER.md` holds the findings so far (DEF-001 to DEF-014) |
| T-022 | Final handover and release report | Governance | T-021 | Pending | — |
| T-023 | Versioned API with OpenAPI specification and contract tests | Backend | T-012 | In progress | branch `wp/api` |
| T-024 | Tenancy completion (DEF-009, DEF-010, DEF-011) | Backend | T-012 | In progress | branch `wp/tenancy2` |
| T-025 | Performance, network impairment and soak tests | Quality | T-012, T-015 | Pending | — |
| T-026 | Website integration package | Documentation | T-010 | Pending | — |
