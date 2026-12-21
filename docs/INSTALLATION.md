# MyTel Remote — installation

This page is for the person who installs the product on a server. It covers the
quick installer, what it needs, what it changes, and how an installation is
removed. The day-to-day commands (`status`, `backup`, `update`, `doctor`, ...)
are described in [DEPLOYMENT.md](DEPLOYMENT.md).

> **The release `1.0.5` is published, since 2026-12-21.**
> The addresses on this page are its addresses, and the one command of the
> Docker way was run from them, as it stands, on fresh machines of Ubuntu 22.04
> and Debian 13 that had no Docker. The list of what there is:
> [releases](https://github.com/mytel-one/MytelRemot/releases). (Until
> 2026-12-13 this said that no release was published and that the addresses
> answered 404.)

## 1. What the server needs

| Requirement | Minimum | Notes |
|---|---|---|
| System | Ubuntu 22.04, 24.04 or 26.04, Debian 12 or 13 | x86-64 (amd64) or arm64 |
| Processors | 2 | |
| Memory | 1 GiB | 2 GiB gives room for MariaDB and more simultaneous sessions |
| Free disk | 10 GB | the image (about 385 MB), the data, and room for an update |
| Ports, free on the host | TCP 80, 443, 8080, 21115–21119; UDP 21116 | see [NETWORKING.md](NETWORKING.md) |
| Docker | Engine with the Compose plugin | installed by the installer when missing |
| Access | root (`sudo`) | |

Nothing else is needed: no database server, no web server, no PHP. The product
brings everything in one container (a second one for MariaDB, a third for TLS).

## 2. Quick installation

One command, as root:

```
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.5/bootstrap.sh | sudo sh
```

It downloads the installer of version 1.0.5 and the checksum published with
it, refuses to run anything when the two do not match, and then asks a few
questions (name, TLS, administrator, database, ports, data directory). The
administrator password is generated and shown **once**, at the end.

What the bootstrap does is small enough to read before running it: it fetches
two files from the same release and compares one SHA-256 value. To do the same
by hand:

```
curl -fsSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.5/install.sh
curl -fsSLO https://github.com/mytel-one/MytelRemot/releases/download/v1.0.5/install.sha256
sha256sum --check install.sha256
sudo bash install.sh
```

Compare the checksum with the one in the release notes when the download has
to be trusted beyond the transport: the checksum file proves the download is
complete and unchanged, not who published it.

To install another version through the bootstrap, set `MYTEL_REMOTE_BOOTSTRAP_VERSION`:

```
curl -fsSL .../releases/download/v1.0.5/bootstrap.sh | sudo MYTEL_REMOTE_BOOTSTRAP_VERSION=1.0.6 sh
```

## 3. Without questions

Every answer can be given as an option; `--yes` then skips the questions. The
password is either generated (and printed only when there is a terminal to
print it on) or read from a file.

```
sudo bash install.sh --yes --domain remote.example.com
```

```
sudo bash install.sh --yes --domain remote.example.com --db mariadb \
    --admin-username admin --admin-password-file /root/mytel-remote-password.txt
```

The password file holds the password in its first line. Make it readable by
root only and delete it afterwards (`chmod 600`, `rm`). The password needs at
least 12 characters with upper-case and lower-case letters and a number, and it
may contain printable characters only — no spaces, no quotes.

Without a terminal (from a provisioning tool) a generated password is not
printed; it is in `/opt/mytel-remote/.env`, readable by root:

```
sudo grep '^MYTEL_REMOTE_ADMIN_PASSWORD=' /opt/mytel-remote/.env
```

### Options

| Option | Meaning |
|---|---|
| `--yes` | no questions; what is needed must be given here |
| `--domain HOSTNAME` | public name, e.g. `remote.example.com` (a name only: no `https://`, no port) |
| `--public-ipv4 ADDRESS` | the public address of this host, when it has no name. Without it the installer uses the address of this machine on its network, and desktop and mobile apps are told that address |
| `--tls none\|builtin\|proxy` | `builtin`: a certificate is obtained for the name (needs `--domain`); `proxy`: an existing reverse proxy terminates TLS; `none`: plain HTTP on the web port |
| `--http-port PORT` | host port of the web console (default 8080; not with built-in TLS) |
| `--db sqlite\|mariadb\|external` | see [DEPLOYMENT.md](DEPLOYMENT.md#databases) |
| `--data-dir DIR` | where the data is kept (default `/var/lib/mytel-remote`) |
| `--admin-username NAME` | administrator login name (default `admin`) |
| `--admin-password-file F` | first line of F is the administrator's password |
| `--image REF` | install this image instead of the released one (a loaded file, a test build) |
| `--dry-run` | check the host and show what would be done; change nothing |
| `--version`, `--help` | |

For `--db external`, export the connection before the installer runs; it is
copied into `/opt/mytel-remote/.env` like the other settings:

```
sudo env DB_HOST=db.internal.example.com DB_PORT=3306 DB_DATABASE=mytel_remote \
    DB_USERNAME=mytel_remote DB_PASSWORD='...' bash install.sh --yes --db external --domain remote.example.com
```

That connection is the only setting the installer takes from its environment.
Any other exported `MYTEL_REMOTE_*` or `DB_*` variable is not kept — Compose
reads an exported value before `.env`, so it is in effect for one start of the
stack only — and the installer names it before the start (the name, never the
value). A setting belongs in `/opt/mytel-remote/.env`.

## 4. What the installer does, in order

1. Checks its own checksum when it is told what it must be (the bootstrap does).
2. Checks that it runs as root, on a supported processor, with 10 GB of free
   disk and 1 GiB of memory. Anything else stops here, with an exit code.
3. Installs Docker Engine with its Compose plugin **only when Docker is
   missing**: from `https://download.docker.com` over HTTPS, after checking
   that the signing key has the fingerprint
   `9DC8 5822 9FC7 DD38 854A E2D8 8D81 803C 0EBF CD88`. No other package source
   is added and the package sources of the distribution are not changed.
4. Checks the ports the installation will publish. Ports that another program
   uses stop the installation (exit code 7) with the name of the program or
   container when Docker knows it.
5. Makes sure the image is on the machine (downloads it once; an image that is
   already there is used as it is), and takes the Compose files and the
   `mytel-remote` command out of it. They always match the image.
6. Generates what has no value yet: the administrator password (unless given),
   and for MariaDB the two database passwords. Writes `/opt/mytel-remote/.env`
   with mode 600, owned by root.
7. Installs the command line tool to `/usr/local/bin/mytel-remote`, starts the
   stack and waits until the console reports healthy.
8. Prints the address, the administrator's name, and the password once.

The installer never changes a firewall, never stops or removes a container that
is not part of `mytel-remote`, and never prunes Docker.

### Running it again over an installation

The installer keeps `.env` and the data. Only what an option explicitly changes
is touched (the image, the name, TLS, the web port). It cannot change the
database type or move the data directory: that is a migration, see
[BACKUP_RESTORE.md](BACKUP_RESTORE.md#restoring-onto-a-new-machine).
The administrator password in `.env` is used only when the administrator
account is first created; the installer never replaces it on an existing
installation. A password of an existing account is changed with
`mytel-remote reset-password`.

### Exit codes

| Code | Meaning |
|---|---|
| 0 | installed |
| 1 | failed (the message says what) |
| 2 | wrong or missing option |
| 3 | not run as root |
| 4 | unsupported system or processor |
| 5 | not enough free disk |
| 6 | not enough memory |
| 7 | a port the installation needs is in use |
| 8 | Docker missing or not usable, or not the expected image |
| 10 | network: the image or a package source could not be reached |
| 11 | checksum mismatch (the installer does not match its published checksum) |
| 12 | settings that cannot work |

When the package sources of the distribution are reachable over plain HTTP
only, and the network refuses that, the installer stops with exit code 10
before installing anything: switch the mirror addresses to their `https://`
form (same names) and run it again.

## 5. After the installation

Open the address the installer printed and sign in as the administrator. Then:

```
mytel-remote status      # what runs, on which image
mytel-remote doctor      # checks everything that can be wrong
mytel-remote backup --schedule   # a backup every day
mytel-remote help
```

### Where things are

| Path | Content |
|---|---|
| `/opt/mytel-remote/.env` | the settings, including the secrets (root only, mode 600) |
| `/opt/mytel-remote/compose*.yml`, `Caddyfile` | the deployment files of the installed image |
| `/opt/mytel-remote/compose.files` | which of them this installation uses |
| `/opt/mytel-remote/state.env` | installed version, previous image (for rollback) |
| `/opt/mytel-remote/previous/` | deployment files before the last change |
| `/opt/mytel-remote/compose.custom.yml` | optional: your own additions (limits, labels); applied last |
| `/var/lib/mytel-remote` | everything that must survive: database, server keys, application key, uploads |
| `/var/backups/mytel-remote` | backups |
| `/usr/local/bin/mytel-remote` | the command line tool |

The data directory can be anywhere (option `--data-dir`); with the default it
is a plain directory of the host.

## 6. Without Internet access: load the image from a file

The image is a single file. Build or download it somewhere else, copy it over,
and load it:

```
# on the machine that has the image
docker save dashsaman/mytel-remote:1.0.5 | gzip > mytel-remote-1.0.5.tar.gz
sha256sum mytel-remote-1.0.5.tar.gz > mytel-remote-1.0.5.tar.gz.sha256

# on the server (Docker installed already)
sha256sum --check mytel-remote-1.0.5.tar.gz.sha256
gunzip -c mytel-remote-1.0.5.tar.gz | docker load
sudo bash install.sh --yes --domain remote.example.com
```

The installer finds the image on the machine and does not try to download it.
The installer itself (`install.sh`) has to be copied over as well; check its
published checksum the same way. Updates work alike: load the image of the new
version, then `mytel-remote update --version V`.

## 7. Removing the installation

```
mytel-remote uninstall            # removes the containers, network and tool
```

The settings, the data and the backups stay, for a later reinstallation or
restore. To delete them too, the command asks for the project name to be
typed:

```
mytel-remote uninstall --purge
```

Backups are kept in either case; remove `/var/backups/mytel-remote` by hand
when they must go too. Docker itself is never removed.

## 8. When something does not work

| Symptom | What to do |
|---|---|
| `exit code 7`, a port is in use | stop what uses the port, or choose another web port with `--http-port`. The ports 21115–21119 and UDP 21116 are fixed by the protocol |
| `exit code 10`, package lists | `apt-get update` shows why; see the note on plain-HTTP mirrors above |
| `exit code 10`, the image | check the address and the registry; without Internet, load the image from a file |
| the console did not become healthy | `mytel-remote doctor`, `mytel-remote logs app` |
| the password is lost | `sudo mytel-remote reset-password` on a terminal |
| `ERROR: stopped unexpectedly` | run the command again; if it repeats, report the line with its number |
