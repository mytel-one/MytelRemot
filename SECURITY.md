# Security policy

## Supported versions

MyTel Remote `v1.0.0` is the first stable release. Until it is published, no
version is supported.

> **To be confirmed by the owner:** which versions receive security fixes, and
> for how long after a newer version is published. The table below is a draft.

| Version | Security fixes |
| --- | --- |
| `1.0.x` (latest patch) | Yes |
| Older versions | No — upgrade |

## Reporting a vulnerability

> **To be confirmed by the owner:** the private reporting channel. No address
> is listed here because none has been given. Until this section names one,
> do not assume that a public issue or any e-mail address reaches the project
> privately.

Please include the affected version or image digest, the steps to reproduce,
and what an attacker gains. Do not open a public issue for an unpatched
vulnerability, and do not test it against a deployment you do not own.

## What every change goes through

- `ci`: the PHP suite on MariaDB 10.6 and MySQL 8.4, the translation check,
  formatting of changed files, PHPStan (Larastan), the web client's type check
  and tests, ShellCheck and actionlint.
- `security`: gitleaks over the history of the ref, `composer audit --locked`,
  `npm audit`, a Trivy scan of the image built from the commit (HIGH and
  CRITICAL with a fix fail the run), and a dependency review on pull requests.
- `release`: the tests again on the tagged commit, then `SHA256SUMS`, SBOMs
  and `build-info.json` attached to the release and verified by a second
  download.

Limits, so that no claim goes further than the evidence:

- Pull requests from forks run without secrets.
- Release artifacts are **not signed**. The image carries an SBOM and a build
  provenance attestation, and neither is signed.
- Container images are published to GitHub Container Registry. The copy to
  the commercial registry (Docker Hub) is a manual job that needs credentials
  the repository does not have today.
- The console, the protocol servers and the native client come from the
  upstream projects and keep their security properties; `upstream/cortendesk`
  and `upstream/cortendesk-server` carry their `LICENSE` and `NOTICE` files.
