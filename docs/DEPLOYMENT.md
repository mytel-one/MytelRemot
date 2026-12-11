# MyTel Remote — deployment

This page is for whoever decides how the product runs: the image, the ways to
deploy it, what it needs, and what was measured. Installing is described in
[INSTALLATION.md](INSTALLATION.md); the daily commands (`status`, `doctor`,
`backup`, `update`) in [UPGRADE_ROLLBACK.md](UPGRADE_ROLLBACK.md) and
[BACKUP_RESTORE.md](BACKUP_RESTORE.md).

## 1. The ways to deploy

| Way | For | What it does |
|---|---|---|
| The installer (`install.sh`, [INSTALLATION.md](INSTALLATION.md)) | one server, in a minute | checks the host, installs Docker when missing, writes `.env`, starts the stack with the Compose files of the image, installs the `mytel-remote` command |
| Compose by hand (section 5) | from a checkout, or where nothing may be installed but the stack | `docker compose up -d` with the files of this directory |
| Loaded from a file (section 4) | a server without Internet access | the image travels as one file |

Both use the same image and the same Compose files. The installer adds
nothing to what runs in the containers; it puts the files in
`/opt/mytel-remote`, writes the settings, and gives the server the command
that manages the stack.

| Variant | Compose files | Containers | Published on the host |
|---|---|---|---|
| Standard | `compose.yml` | `mytel-remote-app` | 8080 TCP, 21115–21119 TCP, 21116 UDP |
| MariaDB | `compose.yml`, `compose.mariadb.yml` | app, `mytel-remote-db` | the same; the database publishes nothing |
| Built-in TLS | `compose.yml`, `compose.tls.yml` | app, `mytel-remote-caddy` | 80 and 443 TCP, 21115–21119 TCP, 21116 UDP; 8080 on 127.0.0.1 only |
| Own ID and relay servers | `compose.yml`, `compose.external-server.yml` | app | 8080 only |
| Behind a reverse proxy | `compose.yml`, `MYTEL_REMOTE_TLS=proxy` | app | 8080 (for the proxy), 21115–21119 TCP, 21116 UDP |

The variants combine: MariaDB and built-in TLS is
`compose.yml compose.mariadb.yml compose.tls.yml`. The project is always
named `mytel-remote`, so the command and the files address the same stack
from any directory.

## 2. The image

One image (`dashsaman/mytel-remote:1.0.0`, 385 MB uncompressed) holds
the whole product: the web console (nginx and PHP-FPM), the ID server (`hbbs`)
and the relay (`hbbr`), the browser client, and under `/opt/mytel-remote/` the
Compose files and the management command that belong to exactly this image.

| Property | Value |
|---|---|
| Base | `php:8.5-fpm-alpine` (Alpine), packages brought up to date during the build |
| Processes | nginx, PHP-FPM, the two servers and the scheduler, under supervisord — all as `www-data` (uid 82) after the entry point has prepared the data directory as root and dropped its privileges |
| Ports in the container | 8080 (console), 21115, 21116 TCP and UDP, 21117, 21118, 21119; PHP-FPM on 127.0.0.1:9000, not published |
| Data | `/data`: database, server key pair, application key, uploads |
| Health | `curl /health/ready` every 30 s (start period 60 s): readiness includes the database and the two servers |
| Stop | SIGTERM; services stop in order; Compose gives them 60 s |
| Hardening in Compose | all capabilities dropped except what the entry point needs to hand over the data directory, `no-new-privileges`, log files of 10 MB (five of them), restart `unless-stopped` |
| Labels | `org.opencontainers.image.{title,description,version,revision,created,source,licenses}` and `com.mytel.remote.{server,console}.version` |
| `EXPOSE` | 8080, 21115–21119, 21116/udp — and 9000/tcp, which the PHP base image declares and cannot be taken out; nothing listens on it off the loopback interface |

## 3. Building the image

From the root of a checkout:

```
docker build --target runtime -f docker/Dockerfile \
    --build-arg VERSION=1.0.0 \
    --build-arg VCS_REF="$(git rev-parse HEAD)" \
    --build-arg BUILD_DATE="$(date -u +%Y-%m-%dT%H:%M:%SZ)" \
    -t mytel-remote:1.0.0 .
```

Five stages: the servers (Rust), the console's dependencies (Composer), the
browser client (npm), the runtime, and the runtime plus the deployment files
(`runtime`). It needs network access for crates.io, Packagist, npm, the Alpine
repositories and Docker Hub.

It compiles on **one job at a time** on purpose (`JOBS=1`, override with
`--build-arg JOBS=...`): the build must fit a small machine. Measured peaks of
memory the processes themselves used (not counting file cache), each step
alone:

| Step | Peak memory | Time |
|---|---|---|
| The ID and relay servers (cargo, link-time optimisation of the whole program) | 639 MiB | 26 min |
| PHP extensions (`pdo_mysql`, `bcmath`, `intl`, `ftp`) | 362 MiB | 2 min 16 s |
| The browser client (`npm ci`, build) | 107 MiB | 14 s |
| The console's dependencies (Composer) | 39 MiB | 43 s |

The steps run one after another, so the build never needs more than its
largest step: well under 1.5 GiB. A machine with 2 GB of memory builds it.
The limit was checked with a hard container limit of 1400 MiB: the build of
the servers finished in it without being killed.

The same through Compose: `docker compose -f docker/compose.build.yml build`
(the file was checked with `docker compose -f docker/compose.build.yml config`;
the build itself was run with the `docker build` above).

## 4. Without Internet access

The image is one file. On a machine that has it (same processor architecture):

```
docker pull dashsaman/mytel-remote:1.0.0
docker save dashsaman/mytel-remote:1.0.0 | gzip -1 > mytel-remote-1.0.0.tar.gz
sha256sum mytel-remote-1.0.0.tar.gz > mytel-remote-1.0.0.tar.gz.sha256
```

Copy both files to the server (the compressed archive is 87 MB for 1.0.0), and
there:

```
sha256sum --check mytel-remote-1.0.0.tar.gz.sha256
gunzip -c mytel-remote-1.0.0.tar.gz | docker load
```

`docker load` took 4 to 14 seconds on the test engine. The installer and the
`update` command use an image that is on the machine and do not try to download
it again ([INSTALLATION.md](INSTALLATION.md#6-without-internet-access-load-the-image-from-a-file)).

Docker itself has to be installed on the server beforehand in this case, and
`install.sh` copied over. With MariaDB a second image is needed:
`mariadb:11.4`; with built-in TLS a third: `caddy:2.11-alpine`. Save and load
them the same way.

## 5. Compose by hand

```
cd docker
cp .env.example .env
```

Edit `.env`: at least `MYTEL_REMOTE_ADMIN_USERNAME` and
`MYTEL_REMOTE_ADMIN_PASSWORD` (12 characters or more, upper-case and lower-case
letters and a number). Without them Compose refuses to start — no account with
a built-in password is ever created. Then:

```
docker compose up -d
docker compose ps                 # wait for "healthy"
docker compose logs --tail 50 app
```

The console answers on `http://<host>:8080`. Add a variant with another `-f`
file (section 1). Everything else is as with the installer: the entry point
makes the server key pair and the application key at the first start and keeps
them in the volume.

Without the installer there is no `mytel-remote` command: `docker compose`
(in this directory) stops, starts and shows the stack. Backups then have to be
made by hand ([BACKUP_RESTORE.md](BACKUP_RESTORE.md#7-by-hand)).

## Databases

| `MYTEL_REMOTE_DB` | What runs | Backups |
|---|---|---|
| `sqlite` (default) | a file in the data volume; no other container | a consistent copy taken while the console runs |
| `mariadb` | `mariadb:11.4` as a private service, on the project's own network, no port published; the installer generates both passwords | an SQL dump in one transaction |
| `external` | a MySQL or MariaDB server of yours, given by `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | an SQL dump, as above |

SQLite keeps the deployment at one container and has no database server to
administer. MariaDB is there where the console is busy enough for it to
matter; it adds a container and memory (section 9). Changing the type later is
a migration, not a setting:
[BACKUP_RESTORE.md](BACKUP_RESTORE.md#moving-to-another-database-type).

## Own ID and relay servers

The console can use an ID server and a relay server that run separately from
it, instead of the two inside its own container. Three settings, in `.env`:

| Setting | Meaning |
|---|---|
| `MYTEL_REMOTE_ID_SERVER` | the ID server, as `host:port`, for example `hbbs.example.com:21116` |
| `MYTEL_REMOTE_RELAY_SERVER` | the relay server, as `host:port` |
| `MYTEL_REMOTE_SERVER_PUBLIC_KEY` | the public key of that ID server: the one line of its `id_ed25519.pub` |

Both servers or neither; with them, the key is required. The installer and
the entry point refuse an installation that names servers without the key —
it is never guessed — and `mytel-remote doctor` says so when it is missing
later.

With Compose by hand, add `compose.external-server.yml` to the files. With
the installer, put the three lines in `/opt/mytel-remote/.env` and run it
again (`bash install.sh --yes`): it keeps `.env` and the data, brings
`compose.external-server.yml` into use and starts the stack. In both cases
the embedded servers do not run and the ports 21115–21119 are not published,
so they stay free on that host
([NETWORKING.md](NETWORKING.md#7-own-id-and-relay-servers)).

The key is a product setting. The entry point hands it to the application
under the name the application knows; that name, `CORTENDESK_PUBLIC_KEY` in
the environment of the container, still works where it was set directly. A
public key is not a secret: `mytel-remote config` shows it with the other
settings.

## 6. TLS

| Setting | Ports | Certificates |
|---|---|---|
| `MYTEL_REMOTE_TLS=none` | 8080 | none: for a trusted network or a test |
| `MYTEL_REMOTE_TLS=builtin` | 80 and 443 (Caddy); 8080 on 127.0.0.1 only | obtained and renewed by Caddy over ACME for `MYTEL_REMOTE_DOMAIN` |
| `MYTEL_REMOTE_TLS=proxy` | 8080 for your reverse proxy; the proxy takes 80 and 443 | by the proxy |

With built-in TLS both ports must reach the host from the Internet (Caddy
answers the HTTP-01 challenge on 80 and the TLS-ALPN-01 challenge on 443).
The certificates are kept in a volume; a recreated Caddy container reuses
them. `MYTEL_REMOTE_HSTS=on` sends HSTS — only once the installation is known
to work over HTTPS, since every browser that has visited remembers it.

Behind a proxy: [NETWORKING.md](NETWORKING.md#4-behind-an-existing-reverse-proxy).

## 7. Configuration

The settings and what each one does are in
[CONFIGURATION_CONTRACT.md](CONFIGURATION_CONTRACT.md). What the installer
generates itself: the administrator password (unless given), and for MariaDB
the two database passwords. What the entry point generates at the first start
and keeps in the data volume: the server key pair, the application key and the
server secret. None of these is ever printed twice or written to a log.

`mytel-remote config` shows the settings of an installation with every secret
masked. A public key is not a secret: it is shown.

Section [Settings not in the configuration contract](#settings-not-in-the-configuration-contract)
lists the settings that page does not have yet.

## 8. A small host

The stack runs on 2 processors and 1.3 GB of memory (section 9 has the
numbers). `examples/compose.small-host.yml` puts a ceiling on the console and
the database so that neither can starve the other or the system:
`/opt/mytel-remote/compose.custom.yml` is applied by the tool as long as it
exists ([INSTALLATION.md](INSTALLATION.md#5-after-the-installation)).

For a reverse proxy on the same host, `examples/compose.proxy-loopback.yml`
binds the console port to the loopback interface.

## 9. What was measured

Everything below is from test engines with Docker 29.10.1 and Compose 5.8.1,
on amd64, with nothing else going on in the installation: no client was
connected and no load was produced. The values at rest say what the stack
needs to sit there, not what a remote session costs.

### Memory at rest, start and stop

`scripts/dev/compose-smoke.sh`, each variant started on its own; memory as
`docker stats` reports it 20 seconds after the console was healthy, as the
range of four complete runs of the final image:

| Variant | Memory at rest | From `up` to healthy | Stop |
|---|---|---|---|
| Standard (SQLite) | console 138–155 MiB | 8–20 s | 1–6 s |
| MariaDB | console 135–143 MiB, database 104–134 MiB (limit 512 MiB) | 23–26 s | 1–3 s |
| Own ID and relay servers | console 132–140 MiB | 8–55 s | 0–1 s |
| Built-in TLS | console 138–140 MiB, Caddy 14–15 MiB | 9–13 s | 1–3 s |

The whole stack thus needs 132 MiB (own servers) to 277 MiB (MariaDB) at
rest, besides Docker Engine and the system. The peak of the console
container's cgroup since its start, as the kernel counts it (file cache
included), was 143 to 231 MiB. "From up to healthy" is as coarse as the
health check's interval allows; the 55 seconds are of one run, the first
after the engine had been made again. Stopping is a clean SIGTERM: the exit
code of the console container was 0 every time.

So a host with 2 processors and 1.3 GB of memory runs every variant, with
`examples/compose.small-host.yml` keeping the containers short of the
memory the system needs. What a remote session adds on top was not measured
(section 10).

### The image

| | |
|---|---|
| Size of the image | 384,598,589 bytes (385 MB) |
| `docker save ... \| gzip -1` | 87,087,565 bytes (87 MB), 7 seconds |
| `docker load` | 16 seconds, into an engine that had none of it |
| Build | about half an hour, 26 of them for the servers (section 3) |

### Tests, and what they found

| Test | What it does | Result |
|---|---|---|
| `scripts/dev/test-installer.sh` | the unit tests of the installer and the command, with a stand-in for Docker | 773 checks on Debian 12 and 773 on Ubuntu 24.04, 0 failed; among them the daily backup schedule as the guide writes it, with a stand-in for systemctl (DEFECT_REGISTER.md, DEF-024) |
| `scripts/dev/test-installer.sh --e2e mytel-remote:1.0.0` | installs for real in a container that is the host, against the engine of the machine or the one named by `DOCKER_HOST`: sign-in, restart, stop and start, limits, backup, verify, restore, encrypted backups, retention, update, rollback, a new password, reinstall, purge, MariaDB, reverse proxy, built-in TLS (a setting exported to `start` is named and lasts one start), servers of one's own, a port that is taken; the installer names a setting exported to it, without its value; nothing of another project touched; no password in the output | 249 checks, 0 failed, with an image that carries the kit of this tree (DEFECT_REGISTER.md, DEF-022, says how it was made) |
| `scripts/dev/compose-smoke.sh` | every variant started with the Compose files, checked from the container, from the engine host and through the published ports: readiness, pages, the WebSocket bridge, the key of an ID server of one's own, the user of the processes, file modes, log rotation, restart policy, memory, stop | 100 checks, 0 failed |

The real runs were what found these; none of them shows in a test with a
stand-in:

- `docker container exec` has no `-T` (only `docker exec` has): the state and
  key checks of `doctor` and `reset-password` never reached the container.
- PDO has no online backup; the SQLite copies go through `SQLite3::backup`.
- `--yes` took the default of each question, so `restore --yes` and
  `uninstall --yes` were cancelled.
- `compose.tls.yml` was not valid YAML (a message with ": " in it), and the
  Caddyfile did not load in Caddy 2.11 (a global option written in the site
  block, an expression that did not compile): built-in TLS could not start.
- The WebSocket bridge for the browser client took the public name of the
  installation for the address of the ID server inside the container: 502
  with a name configured.
- A port another project's container publishes was not seen as taken from
  where the installer could not see the listener.

Three more came from making the scripts pass ShellCheck, and from running
the tests the way a GitHub runner would:

- The stand-in for Docker of the unit tests answered, for the format the
  doctor asks with, the health alone; ShellCheck pointed at the unquoted
  braces of the pattern that was meant for it.
- The smoke test judged the Caddyfile by the output of `diff`, and BusyBox
  prints unified diffs only.
- Against the engine of the machine itself the end-to-end test could not
  run: the socket of the engine was not in the "host" container.

A host firewall was tried as well, on a test engine
(`examples/firewall/nftables.conf`): a rule in the input chain does not close
a port Docker publishes; the same rule in the forward hook, or in
`DOCKER-USER`, does, and the host itself keeps access
([NETWORKING.md](NETWORKING.md#2-firewall)).

### The workflow that runs them on GitHub

`.github/workflows/ops-e2e.yml` runs all three, and the build of the image,
on GitHub's runners, where the engine is the runner's own: by hand, every
week, and on every push that changes `docker/` or `installer/`. It builds
the image once (the `runtime` stage of `docker/Dockerfile`, for amd64),
hands it to the other two jobs as one file, and needs no secret. Its header
says what it leaves out because a runner cannot do it.

Its jobs have not run on GitHub Actions itself (section 10). They were run
as a runner runs them — an Ubuntu 24.04 with the Docker command line, the
engine reached through its socket, the image loaded from the saved file —
on a private engine inside Docker-in-Docker: the results in the table
above; the smoke test took 4.3 to 4.4 minutes and the end-to-end test 5.6
to 6.3, in the two runs of this kind.

## 10. Not verified here

- **A public certificate.** Built-in TLS ran here with a certificate of Caddy's
  own local authority. Obtaining one over ACME was done on the private
  installation of the project on 2026-12-11 (Let's Encrypt, for its public
  name); a renewal has not been due yet, so renewal is not measured anywhere.
- **The installer installing Docker.** On a host without Docker the installer
  installs it from `download.docker.com` after checking the signing key's
  fingerprint. The unit tests cover that path with a stand-in for the package
  manager, and the check of the key was run against Docker's published key;
  the installer itself was not run on a machine that had no Docker.
- **The scheduled backup.** `backup --schedule` writes a systemd timer; the
  host of the tests has no systemd. The unit tests install the timer with a
  stand-in for systemctl and read its unit files (DEFECT_REGISTER.md, DEF-024:
  the command of this guide did not work on a real installation until it was
  fixed). A timer firing on a real systemd is not measured by any test here.
- **arm64.** Every run was on amd64.
- **Load and many clients.** In these tests no client was connected and no
  remote session was opened: relay throughput, memory per session under load,
  and hundreds of clients are untested. On the private installation
  (2026-12-11) one device with the official client registered and two browser
  sessions were opened and controlled over a direct WebRTC transport
  (`tests/e2e/rig/README.md`); the relay transport was not used.
- **Updates between versions.** `update` and `rollback` were run with the same
  image under two names. A migration of the database by a newer version, and
  going back from it, were not run. On the private installation (2026-12-11)
  both ran between pre-release builds, and showed that an update uses the
  command installed before it (`UPGRADE_ROLLBACK.md`, section 1; DEF-027).
- **The published files.** `bootstrap.sh` was not run against a real release:
  it needs `install.sh` and `install.sha256` as assets of the release, and
  they do not exist yet.
- **Restore onto another machine** was run in the same host container of the
  test, not across machines.
- **The RouterOS rules** ([MIKROTIK.md](MIKROTIK.md)) were not run on a router
  by these tests. They were applied on the production router of the project on
  2026-12-11: eight rules and one name entry, with the health of the other
  services identical before and after. The device ports were not reached from
  a network outside that one.
- **On GitHub Actions.** `.github/workflows/ops-e2e.yml` runs there on every
  push that changes the image, the installer or the workflow, and ran green at
  `076c162`: the image built from the Dockerfile, the unit tests, a real
  installation with the command, and the Compose deployments. What the
  workflow leaves out is listed at its top.
- **The check for a newer version.** `MYTEL_REMOTE_UPDATE_CHECK` is off by
  default and was not turned on in any test.
- **Rootless Docker** was not tried. An engine of this machine that is
  reached through a TCP address (`DOCKER_HOST=tcp://127.0.0.1:2375`, as
  inside some Docker-in-Docker setups) is refused with a message: the
  container that is the host cannot reach it there.

## Settings of the deployment

[CONFIGURATION_CONTRACT.md](CONFIGURATION_CONTRACT.md) lists every setting of
the same `.env`, read by the entry point, the Compose files or the installer,
since 2026-12-10: the trusted proxies, the data directory, the root password of
the private database, the public key of an ID server of your own
([above](#own-id-and-relay-servers)) and the check for a newer version. None of
them is required.

Names that are not settings, although they begin the same way: what the
bootstrap and the installer read from their environment
(`MYTEL_REMOTE_BOOTSTRAP_VERSION`, `MYTEL_REMOTE_RELEASES_URL`,
`MYTEL_REMOTE_INSTALL_SHA256`); the paths the tests move
(`MYTEL_REMOTE_CLI_INSTALL_DIR`, `MYTEL_REMOTE_CLI_LIB_DIR`,
`MYTEL_REMOTE_CLI_BACKUP_DIR`, `MYTEL_REMOTE_CLI_BIN`,
`MYTEL_REMOTE_CLI_PROC_NET`, `MYTEL_REMOTE_CLI_OS_RELEASE`); and what the
tool records in `state.env` (`MYTEL_REMOTE_INSTALLED_VERSION`,
`MYTEL_REMOTE_INSTALLED_AT`, `MYTEL_REMOTE_UPDATED_AT`,
`MYTEL_REMOTE_PREVIOUS_IMAGE`).
