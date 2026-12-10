# MyTel Remote — backup and restore

A backup is one file that holds everything an installation cannot do without:
its identity, its data and its settings. It is made and put back with the
`mytel-remote` command on the server. All of this needs root.

## 1. What is in a backup

The archive `mytel-remote-<version>-<time>.tar.gz` holds a directory `backup/`:

| Path in the archive | Content |
|---|---|
| `database/console.sqlite` | the console database (SQLite: a consistent copy taken while the console runs) |
| `database/console.sql` | the console database (MariaDB or external: a dump) |
| `server/id_ed25519`, `server/id_ed25519.pub` | the key pair of the embedded ID server — **the identity of the server for every client** |
| `server/db_v2.sqlite3` | the peers registered with the ID server |
| `secrets/.app_key` | the application key: sessions and encrypted settings depend on it |
| `secrets/.server_secret` | the secret between the console and the ID server |
| `data/` | the client installers that were uploaded |
| `config/` | `.env`, the Compose files, `Caddyfile`, `compose.files`, `state.env` |
| `tls/` | the certificates Caddy obtained (built-in TLS only) |
| `manifest.txt`, `SHA256SUMS` | what the backup is, and the checksum of every file in it |

Not in it: the image (load or pull it again), the data directory of MariaDB
(the dump stands in for it), the backups the console makes itself
(`/var/lib/mytel-remote/backups`), and the container logs.

Losing the server key pair means every client has to be given the new public
key; losing the application key means every session ends and values stored
encrypted with it are unreadable. A backup without these is not a backup, so
the command refuses to make one when they are missing.

Next to the archive lies `<archive>.sha256`, the checksum of the archive
itself.

## 2. Making a backup

```
sudo mytel-remote backup
```

The console keeps running. SQLite databases are copied with SQLite's own
online backup (out of a throwaway container of the installed image, without a
network, as the unprivileged user); MariaDB is dumped in one transaction.

| Option | Meaning |
|---|---|
| `--verify` | test the backup right after writing it (section 4) |
| `--keep N` | keep the newest N backups in the directory, remove older ones |
| `--output DIR` | another directory than `/var/backups/mytel-remote` |
| `--list` | show the backups there are |

```
sudo mytel-remote backup --verify --keep 7
```

Backups are for root only (mode 600, directory mode 700). The command never
prints a password or a key.

## 3. Encrypted backups

A backup holds every secret of the installation. To keep it somewhere that is
not trusted completely, encrypt it with [age](https://github.com/FiloSottile/age)
(`apt-get install age` on the server):

```
sudo mytel-remote backup --encrypt
```

asks for a passphrase (twice) on the terminal and writes `...tar.gz.age`. The
passphrase is not stored anywhere; whoever has the file and the passphrase can
read everything in it.

For unattended backups use a key pair instead. The public key goes on the
server, the private key stays somewhere else (a password manager, a printed
sheet, another machine):

```
age-keygen -o mytel-remote-backup-key.txt        # elsewhere: shows the public key
sudo mytel-remote backup --encrypt --recipient-key /root/backup-recipient.txt
```

The file holds the public key as `age-keygen` prints it (`Public key: age1...`)
or as the bare `age1...`; several keys, one per line, encrypt for all of them.
The private key file is needed to read the backups; without it they are lost.

## 4. Testing a backup

A backup that was never restored is a hope. Every backup can be tested
without touching the installation:

```
sudo mytel-remote restore /var/backups/mytel-remote/mytel-remote-1.0.0-20260101T023000Z.tar.gz --verify-only
```

It checks, in this order: the checksum of the archive, that it holds no link
and nothing outside itself, the checksum of every file inside, and that the
database in it is usable (SQLite's `integrity_check`, or that an SQL dump is
complete). `--verify` does the same after making one.

Encrypted backups need the key: `--identity FILE` for the private key; for a
passphrase-encrypted backup the passphrase is asked for.

## 5. Restoring

```
sudo mytel-remote restore FILE
```

The backup is tested first (section 4); a damaged one is refused. Then the
command asks for confirmation, and:

1. stops the stack;
2. moves the current database, server keys, secrets and uploads aside, into
   `/var/lib/mytel-remote/.before-restore-<time>` — nothing is deleted;
3. puts the files of the backup in their place (and imports the SQL dump when
   the backup holds one);
4. starts the stack again and waits until the console is healthy.

With `--config` the settings and the Compose files of the backup are put back
as well; the ones in use are kept under `/opt/mytel-remote/previous/`. The
image is never taken from the backup: the one installed on this machine stays
(see [UPGRADE_ROLLBACK.md](UPGRADE_ROLLBACK.md) for the version).

| Option | Meaning |
|---|---|
| `--verify-only` | only test the backup, change nothing |
| `--config` | also put `.env`, the Compose files and the state back |
| `--identity FILE` | the private key of an encrypted backup |
| `--yes` | do not ask |

Without a terminal there is no question: the answer is no. Use `--yes` from a
script.

When the restored installation has been checked, delete the directory that
was moved aside:

```
sudo rm -rf /var/lib/mytel-remote/.before-restore-*
```

### Restoring onto a new machine

Install first (the same way as on the old machine; the database type must be
the one of the backup), copy the backup file and its `.sha256` there, then
restore. With built-in TLS the certificates come with the backup when
`--config` is given; otherwise Caddy obtains new ones (which counts against
the rate limit of the authority, so prefer the first).

### Moving to another database type

The backup of an SQLite installation holds an SQLite database, the backup of
a MariaDB installation an SQL dump. Restoring keeps the type: the command does
not convert between them. To move from SQLite to MariaDB, restore as SQLite
and convert the database with the usual tools (`sqlite3 .dump`, then import),
in a maintenance window, before switching `MYTEL_REMOTE_DB` by hand.

## 6. Scheduled backups

On a host with systemd:

```
sudo mytel-remote backup --schedule --daily 02:30 --keep 7
```

installs `mytel-remote-backup.timer` and `mytel-remote-backup.service`: one
backup every day around 02:30 (up to 20 minutes later, spread on purpose),
also for a missed time after the machine was off. Scheduled backups are
encrypted only with a key (`--recipient-key FILE`), never with a passphrase:
nobody is there to type one.

```
sudo mytel-remote backup --schedule --daily 02:30 --keep 7 --recipient-key /root/backup-recipient.txt
sudo mytel-remote backup --schedule off        # removes the timer
systemctl list-timers mytel-remote-backup.timer
```

The timer survives an update and is removed by `mytel-remote uninstall`.

Without systemd, or with another scheduler, run the command yourself:

```
sudo mytel-remote backup --scheduled --keep 7 --recipient-key /root/backup-recipient.txt
```

`--scheduled` asks nothing and prints little.

Backups on the same disk as the installation survive a wrong command, not a
broken disk. Copy them to another machine regularly (the encrypted ones are
made for that), and keep the private key apart from them.

## 7. By hand

Everything is in `/var/lib/mytel-remote`, `/opt/mytel-remote` and the volumes
of the project. For a cold copy:

```
sudo mytel-remote stop
sudo tar -C /var/lib/mytel-remote -czf /var/backups/mytel-remote/cold-$(date -u +%Y%m%dT%H%M%SZ).tar.gz .
sudo tar -C /opt/mytel-remote -czf /var/backups/mytel-remote/cold-$(date -u +%Y%m%dT%H%M%SZ)-settings.tar.gz .
sudo mytel-remote start
```

A copy of a running SQLite directory made with `cp` or `tar` alone may be
inconsistent; use the command, or stop first.

## 8. When something is wrong

| Message | Meaning |
|---|---|
| `does not match its checksum file` | the archive is damaged: take another copy, or another backup |
| `files inside the archive do not match their checksums` | damaged as well; do not use it |
| `this is not a MyTel Remote backup` | another archive, or one of a version this tool does not know |
| `the backup could not be decrypted` | wrong key or passphrase |
| `.app_key is missing from the data volume` | the installation never started completely; start it, then back up |
| `systemd is not running here` | the schedule needs systemd; use another scheduler with `--scheduled` |
