# The installation without a container

MyTel Remote can be installed on a server that has no Docker. One command
downloads the installer, the installer downloads one bundle, and the bundle
holds everything the product image holds: the console, PHP, nginx, the ID and
relay servers. Nothing is installed into the system (no Docker, no PHP, no web
server, no database server) and nothing is written into the system's own
directories. The one exception is logrotate, which turns over the log files: a
machine that lacks it (a minimal Debian does) gets it with its own package
manager. The software runs from `/opt/mytel-remote-native` under a user of its
own, as systemd units.

The other way is [the installation with Docker](INSTALLATION.md). Both run the
same software; the differences are listed in the last section.

## 1. What the server needs

- Ubuntu 22.04 or 24.04, Debian 12 or 13, on x86-64 (`amd64`) or arm64, run by
  systemd.
- 2 processors, 1 GiB of memory, and disk for two versions: 2 GB under `/opt`
  and 3 GB under `/var/lib`.
- Access as root (`sudo`).
- `curl` or `wget`, to download.
- These ports free on the host:

| Port | Used for |
|---|---|
| TCP 8080 | the web console (80 and 443 instead, when HTTPS is built in) |
| TCP 21115 to 21119 | the ID server, the relay, and the WebSocket pair of the browser client |
| UDP 21116 | registration and rendezvous |

The installer refuses the ports another program listens on, and it does not
change the firewall of the machine.

**What was tested, on 2026-12-13** (the bundle of that day, on x86-64, in
systems started fresh with systemd): a new installation on Ubuntu 22.04, Ubuntu
24.04 and Debian 12 (the services, the readiness of the console, signing in,
the policy the clients fetch, the WebSocket pair, the scheduler); `backup
--verify`, `stop`, `start`, `restart`; `update` and `rollback`; the start after
a reboot of the machine; `uninstall`, a new installation on the same data, and
`uninstall --purge`; and the built-in TLS with a certificate of a private test
authority.

The same day, the bundle that GitHub builds was installed on four real
machines of a test host — Ubuntu 22.04, Ubuntu 24.04, Debian 12 and Debian 13
— with the command of section 2, from a private copy of the folder of a
release. On each of the four: the services, the readiness of the console,
signing in, the WebSocket pair, `doctor`, `backup --verify`, logrotate, and
the installation coming up by itself after a reboot of the machine.

**Not tested:** arm64 on a machine of that kind (the bundle is built on a
runner of that architecture, and its programs are started during the build,
but no installation was made on an arm64 server); the issuance of a
certificate by Let's Encrypt through this way; a reverse proxy of one's own
(`--tls proxy`) from end to end; a session with a device on an installation
made this way.

The database is SQLite, in the data directory. This installer offers no
MariaDB or MySQL; that choice exists in the installation with Docker.

## 2. One command

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.4/bootstrap-native.sh | sudo sh
```

The command downloads the installer of version 1.0.4 and the checksum published
with it, refuses to run when the two do not match, and runs the installer.
Another version: `MYTEL_REMOTE_BOOTSTRAP_VERSION=1.0.5` in front of the command.

The installer then downloads the bundle of this version for the processor of
the machine (about 65 MB) with its checksum, and refuses it when the two do not
match. The checksum protects against an incomplete or changed download; it is
not a signature. Nothing in a release is signed.

## 3. The questions

1. **The public name** of the installation. Leave it empty to reach the console
   by the address of the server only.
2. **TLS**, when a name was given: `builtin` (a certificate is obtained and
   renewed for the name; ports 80 and 443 must reach the server from the
   Internet), `proxy` (a reverse proxy you run terminates HTTPS and sends to
   the console), or `none`.
3. **The login name of the administrator** (`admin` by default).
4. **The password of the administrator**: generated and shown once, or taken
   from the first line of a file. It has at least 12 characters, with an
   upper-case letter, a lower-case letter and a number, and no whitespace,
   quotes or backslash.
5. **The port of the console** on this host (8080 by default; the port a
   reverse proxy sends to).

The installer shows what it will do and asks for confirmation. At the end it
prints the address of the console, the administrator and, when it generated
one, the password (shown once; it is kept in the settings file, readable by
root only).

## 4. After the installation

Everything that follows is done with one tool, as root:

```sh
mytel-remote-native status
mytel-remote-native doctor
mytel-remote-native logs
mytel-remote-native health
```

| Command | What it does |
|---|---|
| `status` | what runs, and which release |
| `start`, `stop`, `restart` | start, stop, or restart; `start` and `restart` wait until the console is ready |
| `logs [-f] [SERVICE]` | the log files (`setup`, `nginx`, `php-fpm`, `hbbs`, `hbbr`, `scheduler`, `caddy`) |
| `health` | is the console ready (exit code 0 when it is) |
| `doctor` | checks everything that can be wrong, and says what to do |
| `version` | the versions of the tool and of the installation |
| `config` | the settings, with every secret masked |
| `reset-password [USER]` | a new password for an administrator, shown once |

## 5. Options of the installer

```sh
bash install-native.sh --help
```

| Option | Meaning |
|---|---|
| `--yes` | no questions; what is needed must be given here |
| `--domain HOSTNAME` | the public name of the installation |
| `--public-ipv4 ADDRESS` | the public address, when there is no name (without it: the address of this machine on its network) |
| `--admin-username NAME` | the login name of the administrator (`admin`) |
| `--admin-password-file F` | the first line of F is the password of the administrator |
| `--tls none\|builtin\|proxy` | TLS (`none`; `builtin` needs a name) |
| `--http-port PORT` | the port of the console on this host (8080) |
| `--version V` | the version to install (the version of the installer) |
| `--bundle FILE` | the bundle is already on this machine: install FILE, whose checksum file `FILE.sha256` lies beside it, instead of downloading |
| `--caddyfile FILE` | with `--tls builtin`: this Caddyfile instead of the bundled one |
| `--dry-run` | check the host and show what would be done; nothing is changed |

Without a question to answer, for example:

```sh
sudo bash install-native.sh --yes --domain remote.example.com --tls builtin --admin-password-file /root/admin-password.txt
```

Exit codes: 0 ok, 1 failed, 2 usage, 3 not root, 4 unsupported system, 5 disk,
6 memory, 7 port in use, 8 not this product (or a machine that has the
installation with Docker), 10 network, 11 checksum, 12 settings.

## 6. Without a download from GitHub

Download the bundle of your processor architecture and its checksum from the
[releases page](https://github.com/mytel-one/MytelRemot/releases) on another
machine, and copy both next to the installer:

```sh
sha256sum --check --strict mytel-remote-native-1.0.4-amd64.tar.gz.sha256
sudo bash install-native.sh --bundle mytel-remote-native-1.0.4-amd64.tar.gz
```

The installer and its checksum (`install-native.sh`, `install-native.sha256`)
can be checked the same way. Both can also be taken from another place:
`MYTEL_REMOTE_RELEASES_URL` names the address that holds them in place of
`https://github.com/mytel-one/MytelRemot/releases/download`.

## 7. Where everything is

| Path | What |
|---|---|
| `/opt/mytel-remote-native/releases/<version>-<revision>/` | one directory per release |
| `/opt/mytel-remote-native/current` | the release in use (a link); `previous` names the one before it |
| `/var/lib/mytel-remote-native` | the data: the database, the files, the keys of the servers (home of the service user) |
| `/etc/mytel-remote-native/env` | the settings, readable by root only |
| `/etc/mytel-remote-native/caddy.env` | the settings of the web server in front (built-in TLS) |
| `/var/log/mytel-remote-native/<service>.log` | one log file per service; rotated daily, 14 days kept |
| `/var/backups/mytel-remote-native` | the backups of the tool |
| `/usr/local/bin/mytel-remote-native` | the command line tool |
| `mytel-remote-native.target` | the systemd units: `setup` (runs before the others, at every start), `php-fpm`, `nginx`, `hbbs`, `hbbr`, `scheduler`, and `caddy` with the built-in TLS |

A setting that the image knows can be written into the settings file, one
`NAME=value` per line (the contract is in [CONFIGURATION_CONTRACT.md](CONFIGURATION_CONTRACT.md));
`mytel-remote-native restart` makes the services read it.

## 8. Update and rollback

```sh
sudo mytel-remote-native update --version 1.0.5
sudo mytel-remote-native rollback
```

`update` makes a backup, downloads the bundle of that version with its
checksum, puts it next to the current release and switches to it; the release
before it is kept. `rollback` goes back to it. The settings and the data stay.

## 9. Backup and restore

```sh
sudo mytel-remote-native backup --verify
sudo mytel-remote-native backup --list
sudo mytel-remote-native restore /var/backups/mytel-remote-native/<file>.tar.gz
```

A backup holds the data directory with consistent copies of the two databases
and the settings; `--verify` tests the databases after writing it. `--keep N`
keeps the newest N backups. `restore` stops the services, moves the current
data aside (it is not deleted), puts the backup back and starts again. The
backup schedule of the console ([BACKUP_RESTORE.md](BACKUP_RESTORE.md)) works
in this installation too.

## 10. Uninstall

```sh
sudo mytel-remote-native uninstall
```

The services, the tool and the program files go; the settings, the data and
the backups stay, so a new installation finds them again. `uninstall --purge`
removes those too (it asks for the name of the product first) and the service
user with them.

## 11. What is different from the installation with Docker

| | With Docker | Without a container |
|---|---|---|
| What is needed on the server | Docker Engine | systemd |
| The command line tool | `mytel-remote` | `mytel-remote-native` |
| Database | SQLite, MariaDB or MySQL | SQLite |
| Built-in TLS | the container of the web server in front | a systemd unit (`caddy`) |
| Update | `mytel-remote update` | `mytel-remote-native update --version V` |

The two ways cannot share a machine: each installer refuses to start when it
finds the other.
