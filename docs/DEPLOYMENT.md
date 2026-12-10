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

One image (`dashsaman/mytel-remote:1.0.0`, about 396 MB uncompressed) holds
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

Copy both files to the server (the compressed archive is 85 MB for 1.0.0), and
there:

```
sha256sum --check mytel-remote-1.0.0.tar.gz.sha256
gunzip -c mytel-remote-1.0.0.tar.gz | docker load
```

`docker load` took 5 to 14 seconds on the test engine. The installer and the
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
masked.

## 8. A small host

The stack runs on 2 processors and 1.3 GB of memory (section 9 has the
numbers). `examples/compose.small-host.yml` puts a ceiling on the console and
the database so that neither can starve the other or the system:
`/opt/mytel-remote/compose.custom.yml` is applied by the tool as long as it
exists ([INSTALLATION.md](INSTALLATION.md#5-after-the-installation)).

For a reverse proxy on the same host, `examples/compose.proxy-loopback.yml`
binds the console port to the loopback interface.

## 9. What was measured

<!-- measured -->
