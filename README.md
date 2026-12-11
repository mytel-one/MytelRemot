<div align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="branding/svg/mytel-remote-lockup-dark.svg">
    <img src="branding/svg/mytel-remote-lockup-light.svg" alt="MyTel Remote" width="360">
  </picture>
</div>

# MyTel Remote

**Remote desktop and remote support on your own servers, in Persian and English.**

MyTel Remote is a self-hosted remote desktop and remote support platform under the **MyTel.one** brand.
It is built on the open-source [CortenDesk](https://github.com/marcpope/cortendesk) and
[RustDesk](https://github.com/rustdesk/rustdesk) ecosystems and stays compatible with official RustDesk clients.

> **Status: work in progress toward v1.0.0 Stable.** No version has been released yet: there is no published
> installer and no client package. A container image of the default branch is on Docker Hub under the tag `main`
> only, as a pre-release build: it has no version tag and no `latest` tag. The official service runs a pre-release
> build. Do not use in production.

- Website: <https://mytel.one>
- Official service: <https://remot.mytel.one> (a pre-release build)
- Languages: Persian (fa-IR) and English (en-US)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/images/dashboard-dark-en-1440x758.webp">
  <img src="docs/images/dashboard-light-en-1440x758.webp" alt="The Overview page of the console in English">
</picture>

<p>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/dashboard-dark-fa-1176x688.webp">
    <img src="docs/images/dashboard-light-fa-1176x688.webp" alt="The Overview page of the console in Persian" width="49%">
  </picture>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/login-dark-fa-1440x844.webp">
    <img src="docs/images/login-light-fa-1440x844.webp" alt="The sign-in page in Persian" width="49%">
  </picture>
</p>

*The pictures were taken from a console installed for development on a local machine; what they show is its demo data. Each of them exists in a dark and in a light theme.*

## Project tracking

- [Project status](docs/PROJECT_STATUS.md)
- [Task register](docs/TASK_REGISTER.md)
- [Defect register](docs/DEFECT_REGISTER.md)
- [Acceptance matrix](docs/ACCEPTANCE_MATRIX.md) — progress is computed from verified requirements, never estimated
- [Known limitations](docs/KNOWN_LIMITATIONS.md)
- [Dependency graph](docs/DEPENDENCY_GRAPH.md)
- [Change management](docs/CHANGE_MANAGEMENT.md) and [lessons learned](docs/LESSONS_LEARNED.md)

## License

The upstream components are licensed under the GNU Affero General Public License v3.0:
the console and the browser client come from
[CortenDesk](https://github.com/marcpope/cortendesk) by Marc Pope and contributors, the ID and relay servers from
[CortenDesk Server](https://github.com/marcpope/cortendesk-server), a fork of
[RustDesk Server](https://github.com/rustdesk/rustdesk-server), and the native clients from
[RustDesk](https://github.com/rustdesk/rustdesk), which Purslane Tech Pte. Ltd. publishes.
MyTel Remote is licensed under the same license; the text is in [LICENSE](LICENSE).
Nothing has been distributed yet. When a build is published, its corresponding source is this
repository at the tagged commit together with the pinned upstream revisions, and the About box
of the console and the [releases page](https://github.com/mytel-one/MytelRemot/releases) link to it.
The container image under the tag `main` is a pre-release build of the default branch, not a
distribution of a version.
Upstream copyright notices and attribution are preserved in
[THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md); the inventory of every component and its licence is in
[licenses/INVENTORY.md](licenses/INVENTORY.md) and what it obliges is in [docs/LICENSING.md](docs/LICENSING.md).

## فهرست فارسی

[فارسی](README.fa.md)
