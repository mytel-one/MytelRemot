# MyTel Remote — Project Status

Progress is computed from verified requirements (see `docs/ACCEPTANCE_MATRIX.md`), never estimated.
Do not mark a feature complete because code exists; do not mark an environment tested because an artifact was built.

Last updated: 2026-12-10

```text
CURRENT_RELEASE: none (pre-alpha integration)
CURRENT_COMMIT: b1fe8a8
VERIFIED_FEATURES: English and Persian catalogs that mirror each other; translation completeness check in continuous integration; formatting and static analysis in continuous integration; unit and integration tests of the console and the browser client; document direction in both console layouts and in e-mail; placement of every account and approved device in an organization; tenant isolation of every surface (automated tests)
TOTAL_REQUIREMENTS: 353
VERIFIED_REQUIREMENTS: 10
OPEN_CRITICAL_DEFECTS: 0
OPEN_HIGH_DEFECTS: 1
OPEN_RELEASE_BLOCKERS: 2
AUTOMATED_TESTS_EXECUTED: 2536
AUTOMATED_TESTS_PASSED: 2536
AUTOMATED_TESTS_FAILED: 0
AUTOMATED_TESTS_SKIPPED: 2
REAL_ACCEPTANCE_SCENARIOS_PASSED: 0
DESIGN_REVIEW_STATUS: not started
SECURITY_REVIEW_STATUS: hardening implemented; structured review not started
INFRASTRUCTURE_SAFETY_STATUS: deployment host hardened (three controlled changes on a dedicated host); router untouched; change plan and rollback scripts rehearsed read-only
PRODUCTION_DEPLOYMENT_STATUS: not deployed
DOCKER_PUBLICATION_STATUS: blocked (credential unavailable); image workflow publishes to GitHub Container Registry once the image is on the default branch
GITHUB_PUBLICATION_STATUS: source and workflows on the default branch; ci and security workflows green at the previous commit; native client build fixes merged, the platform builds have not been run again
NEXT_REQUIRED_ACTIONS: operations package; build and publish the image; private staging; controlled network change and TLS; versioned API; redesign of the remaining pages; DEF-006, DEF-008 and DEF-012 to DEF-014; documentation; review cycles
EXTERNAL_BLOCKERS: Docker Hub account credential; rolling usage limit of the engineering account
```

Test counts: console suite 1693 passed and 1 skipped (Pest, MariaDB), browser client 738
passed and 1 skipped (Vitest), ID and relay servers 105 passed (cargo test, local). The
skipped console test compares the shipped design tokens with the design-system folder, which
the local runner does not mount: the two files were compared by hand and are identical, and
continuous integration, which checks out the whole repository, runs the test. The skipped
browser client test is upstream's.

## Phase log

| Date | Phase | Outcome |
|---|---|---|
| 2026-12-09 | 0 — Discovery | Secure credential availability established for server, router and GitHub; read-only inventory of the deployment host and router completed; infrastructure baseline captured; destination repository inspected (empty, public); requirement register created (353 requirements); Docker Hub credential not found — blocked. |
| 2026-12-09 | 1 — Foundation | Architecture decisions, configuration contract, vendored upstream at pinned revisions, test runner, baseline of the untouched upstream (1217 tests green), headless real-device test rig. |
| 2026-12-10 | 2 — Deployment host | Docker installed, package sources repaired, key-only deployment path, brute-force protection, all security updates and a reboot of the dedicated host; no router change. |
| 2026-12-10 | 3 — Integration, first wave | Persian catalog, browser client product name, continuous integration, security hardening, organizations, native client kit merged to the default branch; whole suite green (1568 tests); ci and security workflows green on GitHub; seven work packages stopped once by the account usage limit and resumed without loss. |
| 2026-12-10 | 4 — Integration, second wave | Design system, layouts, sign-in pages and dashboard; completion of the organizations (DEF-009 to DEF-011 resolved; three isolation gaps found and closed, DEF-015 to DEF-017); native client build fixes; product name on every remaining surface; document direction in both layouts and in e-mail, whose tests had been skipped since the first pass; secret scan of the whole history clean; whole suite green (1693 tests). Nothing deployed. |
