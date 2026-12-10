# MyTel Remote

MyTel Remote is a self-hosted remote desktop and remote support platform under the **MyTel.one** brand.
It is built on the open-source [CortenDesk](https://github.com/marcpope/cortendesk) and
[RustDesk](https://github.com/rustdesk/rustdesk) ecosystems and stays compatible with official RustDesk clients.

> **Status: work in progress toward v1.0.0 Stable.** Nothing has been released yet. There is no published
> installer, container image or client package, and the official service is not live. Do not use in production.

- Website: <https://mytel.one>
- Official service: <https://remot.mytel.one> (not live yet)
- Languages: Persian (fa-IR) and English (en-US)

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
Upstream copyright notices and attribution are preserved in
[THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md); the inventory of every component and its licence is in
[licenses/INVENTORY.md](licenses/INVENTORY.md) and what it obliges is in [docs/LICENSING.md](docs/LICENSING.md).

## فهرست فارسی

[فارسی](README.fa.md)
