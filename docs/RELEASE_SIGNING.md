# Release signing

## What is signed

From the release `1.0.3` on, the four evidence files of a release carry a detached
OpenPGP signature:

| File | Its signature |
| --- | --- |
| `SHA256SUMS` (the checksum of every installer file and bundle) | `SHA256SUMS.asc` |
| `build-info.json` | `build-info.json.asc` |
| `sbom-image-amd64.cdx.json` | `sbom-image-amd64.cdx.json.asc` |
| `sbom-image-arm64.cdx.json` | `sbom-image-arm64.cdx.json.asc` |

The release also holds the public key, as `SIGNING-KEY.asc`.

**What a good signature proves, and what it does not.** It proves that the file is the
one that was signed with this key: a damaged or replaced file does not verify. It does
not prove who holds the key, because the public key travels with the release and with
this repository, which come from the same account. To have an anchor of your own, take
the fingerprint below from a second place you trust, and compare it with the one your
tool prints.

**Not signed:** the container image (it carries an SBOM and a build provenance
attestation made by the workflow, and neither is signed); the installer files and the
bundles on their own (they are covered through the signed `SHA256SUMS`); every client
package.

## The key

- OpenPGP, EdDSA (Ed25519), made on 2026-12-21 for this purpose alone, sign-only.
- Fingerprint: `B54A F136 CD23 14E3 C221  8AE4 0278 AFCD 1829 09CA`
- Key id: `0278 AFCD 1829 09CA`
- User id: `MyTel Remote release signing (https://mytel.one)`
- The private key is kept outside the repository. If it is ever doubted, it is revoked
  with the revocation certificate made with it, and the next release says so here.

## Verify

In a folder that holds the files of the release:

```sh
curl -sSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.3/SHA256SUMS
curl -sSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.3/SHA256SUMS.asc
curl -sSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.3/SIGNING-KEY.asc
gpg --import SIGNING-KEY.asc
gpg --verify SHA256SUMS.asc SHA256SUMS
sha256sum --check --strict SHA256SUMS
```

`gpg` answers `Good signature from "MyTel Remote release signing (https://mytel.one)"`
and `Primary key fingerprint: B54A F136 CD23 14E3 C221  8AE4 0278 AFCD 1829 09CA`.
Compare the fingerprint with the one on this page. The other three files are verified
the same way (`gpg --verify build-info.json.asc build-info.json`).

## How the signatures of `1.0.3` were made

By hand, after the publication, on the four files as the `release` workflow published
them; then verified again from the public addresses with no credential, in a fresh key
ring that held the public key file only (`TEST_REPORT.md`, section 12). The signatures
and the public key were added to the release on 2026-12-21; the ten installer files and
the four evidence files were not replaced.
