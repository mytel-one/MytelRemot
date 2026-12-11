# MyTel Remote — Performance report (record of 2026-12-11)

What one running installation used and answered while nobody was using it,
what the browser loads, and what was not measured. It is a reading of an
installation at rest, not a benchmark: no load was produced, no session was
opened, and nothing was compared with the upstream product under the same
conditions.

## 1. Conditions of the measurement

| | |
|---|---|
| Where | the private installation, live on the public name of the product since 2026-12-11 |
| What runs | an image built locally from commit `076c162`; not the image the workflow published |
| Variant | built-in TLS (a proxy container in front of the console); the type of database is not recorded |
| When | 2026-12-11, 12:38 UTC, with nobody using it |
| How | read-only, by the main session (a self-measurement); the tool is in the private record |
| From where | from inside the local network; every timed request opened a new connection |

The number of samples behind each range is not recorded.

## 2. The host

| | |
|---|---|
| Processors | 2 vCPU |
| Memory | 1362 MB: 627 used, 735 available |
| Swap | 2 GB, 4 MB used |
| Disk | 6.7 GB of 29 GB used |
| Load average | 0.15 |

The host has less memory than the reference target of 2 vCPU and 4 GB (DEF-002).

## 3. The containers at rest

| Container | Memory | CPU at rest | Processes |
|---|---|---|---|
| Console (web server, PHP, the ID server and the relay, the scheduler) | 109 MiB | 0.17 % | 27 |
| Proxy of the built-in TLS | 10.7 MiB | not recorded | not recorded |

The sum of the two is about 120 MiB, about 9 percent of the memory of the host
(computed from the rows above).

For comparison, from `docs/DEPLOYMENT.md` (test engines; read with
`docker stats` twenty seconds after the console was healthy): the same variant
took console 138–140 MiB and proxy 14–15 MiB; the whole stack 132 MiB (own
servers) to 277 MiB (MariaDB) at rest. The two readings were not taken the
same way, and this record does not explain the difference.

From the code, not measured: the entry point sizes the pool of PHP workers at
24 at most, fewer under a memory limit, and its comment estimates a worker at
35–40 MB (`docker/entrypoint.sh`). How many workers ran on the installation
was not read.

## 4. Time to answer over HTTPS

| Request | Time | Of which the TLS handshake |
|---|---|---|
| Sign-in page | 0.42–0.92 s | 0.14–0.21 s |
| `/health/ready` | 0.18–0.28 s | 0.14–0.21 s |
| `/api/version` | 0.16–0.21 s | 0.14–0.21 s |

- Every request opened a new connection, so every answer includes the
  handshake: 0.14–0.21 s on this path, which is most of the time of the two
  small answers.
- The requests came one at a time, from inside the local network. From a
  network outside, only the answers were checked (`/api/version` and
  `/health/ready`), not their time.
- These are times of a server that is doing nothing else. They say what an
  idle request costs, not what a busy one costs.

## 5. What the browser loads

| File | Size | With gzip |
|---|---|---|
| Sign-in page (HTML) | 8.7 KB | 2.2 KB |
| Browser client, `app.js` | 253,884 B | 75,242 B |
| Browser client, `app.css` | 52,332 B | 9,931 B |
| `session.worker.js` | 1,088,887 B | 314,009 B |
| The product mark (`logo.png`) | 16,388 B | — |

The four files of the browser client together are 1,411,491 B (about 1.4 MB)
and 415,570 B with gzip (about 0.4 MB), the mark counted once and not
compressed. The worker alone is 77 percent of the first number and 76 percent
of the second (computed from the rows above). The four sizes are those of the
files committed under `upstream/cortendesk/public/rdclient/` on the default
branch at `aba61ee` (read on 2026-12-11).

Since `8b7f53a` the committed bundle is built again from the current lock
file: there `session.worker.js` is 1,124,364 B, and `app.js` (253,884 B),
`app.css` (52,332 B) and the mark (16,388 B) are unchanged (read in the tree
at `2b6d108`). The weight of the new worker with gzip was not measured. The
installation measured here still runs the image of `076c162`, which serves
the earlier bundle.

Not weighed: everything else a page pulls in — the fonts (Vazirmatn, Estedad,
Roboto), the stylesheets and scripts of the upstream console, the chart
library, the catalogs of the other languages. The weight of a whole page was
not measured.

## 6. Observations

None of these was changed on 2026-12-11. They are recorded so that the next
work on performance starts from them.

1. **The files of the browser client are sent without `Cache-Control`.** They
   come with gzip and an ETag, and without a `Cache-Control` header. The
   server thus does not tell the browser how long it may keep a copy; the
   browser decides by its own rule (heuristic caching). The ETag lets it ask
   whether the file changed. Not measured: what a returning visitor downloads
   again, and how soon a browser picks up a new version of the files after an
   update.
2. **The session worker is the heaviest file.** `session.worker.js` is
   1,088,887 B (314,009 B with gzip) on the installation: the WebRTC stack,
   and three quarters of the weight of the browser client's files. In the
   committed bundle it is 1,124,364 B since `8b7f53a` (section 5).
3. **The handshake is the larger part of a small answer on a new
   connection.** 0.14–0.21 s of 0.16–0.28 s. Whether browsers reuse a
   connection for these requests was not measured.
4. **At rest, the stack is small on this host** (about 120 MiB, section 3).
   What a session adds on top of it is unknown (section 7).

## 7. What was not measured, and why

| Not measured | Why it matters | Requirement |
|---|---|---|
| Any load, concurrency or long-run test; a soak test | capacity, and whether memory grows over time | PRF-005, PRF-006, PRF-007 |
| A real remote session: memory per session, relay throughput, video quality | what the product is for | PRF-001 |
| Video quality under network impairment (added latency, packet loss, low bandwidth) | what a user sees on a bad line | PRF-004 |
| How fast devices register in number | a large fleet | PRF-005 |
| Time from start to healthy on this host; a breakdown of an answer's time | startup after an update | PRF-001 |
| The device ports from outside; the time of an answer from outside | the path a real customer takes | PUB-012, PUB-013 |
| The weight of a whole page; repeat visits; caching behaviour | the first and the second visit of a page | — |
| arm64 | the second architecture of the image | DOCK-005 |
| The native clients, and the pages of the website package | the other two products | — |
| The upstream product under the same conditions | a regression against upstream | PRF-002 |

Requirement identifiers are those of `docs/ACCEPTANCE_MATRIX.md`; all of them
are `NOT_RUN` there. The numbers of this report do not change that: one
reading at rest is not a baseline.

**Why nothing was loaded.** The installation runs on a host and behind network
equipment that serve other live services (DEF-002, DEF-003). Stress tests on
that shared production infrastructure are forbidden by the directive. The task
for performance, network impairment and soak tests (T-025) is pending.

To close the gap, these measurements need an installation that may be loaded —
a throwaway host or a container lab with the same image — and a client that
can open real sessions. Until then, every number about sessions, about many
devices and about long runs is unknown.

## 8. Earlier measurements in the repository

Cited, not repeated, and not made on the installation of this report:

- `docs/DEPLOYMENT.md`, section 3: memory peaks and time of each build step
  (639 MiB and 26 minutes for the two servers; the build fits a machine with
  2 GB).
- `docs/DEPLOYMENT.md`, section 9: memory at rest per variant, time from
  `up` to healthy (8–55 s), time to stop (0–6 s), the image (385 MB; 87 MB as
  a compressed file).
- `docs/COMPATIBILITY_MATRIX.md`: the memory row.
