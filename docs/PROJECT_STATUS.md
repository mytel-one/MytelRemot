# MyTel Remote — Project Status

Progress is computed from verified requirements (see `docs/ACCEPTANCE_MATRIX.md`), never estimated.
Do not mark a feature complete because code exists; do not mark an environment tested because an artifact was built.

Last updated: 2026-12-10

```text
CURRENT_RELEASE: none (pre-alpha integration)
CURRENT_COMMIT: 72749bd
VERIFIED_FEATURES: English catalog complete; translation completeness check in continuous integration; formatting and static analysis in continuous integration; unit and integration tests of the console and the browser client
TOTAL_REQUIREMENTS: 353
VERIFIED_REQUIREMENTS: 10
OPEN_CRITICAL_DEFECTS: 0
OPEN_HIGH_DEFECTS: 1
OPEN_RELEASE_BLOCKERS: 2
AUTOMATED_TESTS_EXECUTED: 2411
AUTOMATED_TESTS_PASSED: 2411
AUTOMATED_TESTS_FAILED: 0
AUTOMATED_TESTS_SKIPPED: 4
REAL_ACCEPTANCE_SCENARIOS_PASSED: 0
DESIGN_REVIEW_STATUS: not started
SECURITY_REVIEW_STATUS: hardening implemented; structured review not started
INFRASTRUCTURE_SAFETY_STATUS: deployment host hardened (three controlled changes on a dedicated host); router untouched; change plan and rollback scripts rehearsed read-only
PRODUCTION_DEPLOYMENT_STATUS: not deployed
DOCKER_PUBLICATION_STATUS: blocked (credential unavailable); image workflow publishes to GitHub Container Registry once the image is on the default branch
GITHUB_PUBLICATION_STATUS: source and workflows on the default branch; ci and security workflows green; native client build pipelines under repair
NEXT_REQUIRED_ACTIONS: merge design and operations packages; build and publish the image; private staging; controlled network change and TLS; versioned API; tenancy completion; documentation
EXTERNAL_BLOCKERS: Docker Hub account credential; rolling usage limit of the engineering account
```

Test counts: console suite 1568 passed and 3 skipped (Pest, MariaDB and MySQL), browser client 738
passed and 1 skipped (Vitest), ID and relay servers 105 passed (cargo test, local). The three
skipped console tests wait for the document direction on three layouts; the skipped browser client
test is upstream's.

## Phase log

| Date | Phase | Outcome |
|---|---|---|
| 2026-12-09 | 0 — Discovery | Secure credential availability established for server, router and GitHub; read-only inventory of the deployment host and router completed; infrastructure baseline captured; destination repository inspected (empty, public); requirement register created (353 requirements); Docker Hub credential not found — blocked. |
| 2026-12-09 | 1 — Foundation | Architecture decisions, configuration contract, vendored upstream at pinned revisions, test runner, baseline of the untouched upstream (1217 tests green), headless real-device test rig. |
| 2026-12-10 | 2 — Deployment host | Docker installed, package sources repaired, key-only deployment path, brute-force protection, all security updates and a reboot of the dedicated host; no router change. |
| 2026-12-10 | 3 — Integration, first wave | Persian catalog, browser client product name, continuous integration, security hardening, organizations, native client kit merged to the default branch; whole suite green (1568 tests); ci and security workflows green on GitHub; seven work packages stopped once by the account usage limit and resumed without loss. |
