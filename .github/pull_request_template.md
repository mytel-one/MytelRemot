<!-- Answer what applies; delete the rest. The ci and security workflows run on this pull request. -->

## What this changes

<!-- One or two sentences, and the requirement or defect it belongs to. -->

## How it was verified

<!-- What you ran and what you saw. For example: scripts/dev/test-php.sh mariadb, scripts/dev/stanal.sh, a browser test against a deployment. Say what was not run. -->

## Checklist

- [ ] No credential, token or private key is in this change, not even for a test.
- [ ] `composer.lock` and `package-lock.json` change only together with `composer.json` and `package.json`.
- [ ] Third-party actions and tool images are pinned, with a version comment.
- [ ] Documentation is updated where the behaviour changed.
- [ ] A difference from upstream CortenDesk is written down in the upstream patch inventory (ADR-002 in `docs/ARCHITECTURE_DECISIONS.md`).
