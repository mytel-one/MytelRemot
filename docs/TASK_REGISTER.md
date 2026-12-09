# MyTel Remote — Task Register

Task states: Pending · In progress · Implemented · Awaiting verification · Verified · Blocked.
"Implemented" never means "Verified".

Last updated: 2026-12-09

| ID | Task | Workstream | Depends on | State | Evidence |
|---|---|---|---|---|---|
| T-001 | Secure credential availability (server, router, GitHub, Docker Hub) | Infrastructure | — | Verified (Docker Hub: Blocked) | DEF-001; private deployment record |
| T-002 | Read-only inventory of the deployment host | Infrastructure | T-001 | Verified | private deployment record, 2026-12-09 |
| T-003 | Read-only router discovery and infrastructure baseline | Infrastructure | T-001 | Verified | private deployment record, 2026-12-09 |
| T-004 | Public DNS validation | Infrastructure | — | Verified | resolves to the approved address, no proxy |
| T-005 | Destination repository inspection | Release | — | Verified | public, empty, default branch `main` |
| T-006 | Requirement register and acceptance matrix | Governance | — | Verified | `docs/acceptance/`, `docs/ACCEPTANCE_MATRIX.md` |
| T-007 | Upstream source audit (CortenDesk, CortenDesk Server, RustDesk, RustDesk Server) | Architecture | — | In progress | — |
| T-008 | MyTel brand analysis and official assets | Design | — | In progress | — |
| T-009 | Architecture decisions and repository layout | Architecture | T-007 | Pending | — |
| T-010 | Design directions, scoring and design system | Design | T-008 | Pending | — |
| T-011 | Web application redesign and localization (fa-IR, en-US, RTL) | Frontend | T-009, T-010 | Pending | — |
| T-012 | Server stack: images, compose, API, security hardening | Backend | T-009 | Pending | — |
| T-013 | Browser remote desktop verification | Frontend | T-011, T-012 | Pending | — |
| T-014 | Native client branding, editions and build pipelines | Native | T-007, T-010 | Pending | — |
| T-015 | Installer, `mytel-remote` CLI, backup and restore | Lifecycle | T-012 | Pending | — |
| T-016 | Automated test suite and CI | Quality | T-011, T-012 | Pending | — |
| T-017 | Private staging deployment | Infrastructure | T-012 | Pending | — |
| T-018 | Controlled NAT, TLS and public exposure | Infrastructure | T-017 | Pending | — |
| T-019 | Documentation (English and Persian) and website package | Documentation | T-011, T-015 | Pending | — |
| T-020 | Release automation, Docker Hub publication | Release | T-016 | Blocked (DEF-001) | — |
| T-021 | Review cycles 1–6 and acceptance scenarios | Quality | T-013, T-017 | Pending | — |
| T-022 | Final handover and release report | Governance | T-021 | Pending | — |
