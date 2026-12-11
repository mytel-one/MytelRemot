# MyTel Remote — upgrade and rollback

An upgrade replaces the image of the installation; settings (`/opt/mytel-remote/.env`),
the data directory and the volumes are not touched. It is done with the
`mytel-remote` command on the server, as root. The installer is not for
upgrades: run over an existing installation it keeps the version in use.

## 1. Update

```
sudo mytel-remote update --version 1.0.1
```

takes the image of that version from the registry (`dashsaman/mytel-remote:1.0.1`).
Another image, for example one that was loaded from a file (section 3), or a
different registry:

```
sudo mytel-remote update --image dashsaman/mytel-remote:1.0.1
```

The command asks for confirmation (Enter is yes). With `--yes` it does not
ask, for a script. It then:

1. makes a backup (as `mytel-remote backup`) and prints where it is. If the
   backup fails, nothing is changed;
2. downloads the image, unless it is on the machine already, and checks that
   the version in its label is the one asked for;
3. shows what changes in the Compose files, and puts the new ones in place.
   The ones they replace are kept in `/opt/mytel-remote/previous/`;
4. records the image in use as the previous one, and writes the new image and
   version into `.env`;
5. replaces the containers and waits until the console is healthy. When the
   proxy of the built-in TLS runs another `Caddyfile` than the installed one,
   the proxy is made again;
6. installs the `mytel-remote` command of the new image, for the next
   operation (below).

The console is not reachable while the containers are replaced and until
the new one is healthy. The ID server and relay are replaced with it: plan
the update for a moment when nobody is being supported through this server.

The database is migrated by the new version at its first start. There is no
way back from a migration with the old image alone: see section 4.

**An update runs with the command that was installed before it.** The new
command is installed in step 6; the update itself does not use it. So a new
version that changes what `update` or `rollback` does acts from the next
operation on, never in the one that installs it. This was seen on one
installation (DEF-027): an update that changed the `Caddyfile` left the proxy
on the old file, because the running command did not yet make the proxy
again. The documented rollback, run with the new command, made the proxy
again, and the update that followed kept it there.

Afterwards:

```
sudo mytel-remote version      # installed, running, previous
sudo mytel-remote status
sudo mytel-remote doctor
```

Sign in once, and connect one client, to be sure the version works for you.

| Exit code | Meaning |
|---|---|
| 0 | the new version runs |
| 2 | no version or image was given |
| 8 | the image could not be used, or its label names another version; nothing was changed |
| 10 | the image could not be downloaded; nothing was changed |
| 12 | the settings in `.env` are inconsistent; nothing was changed |
| 1 | anything else; the message says whether `rollback` is needed |

### Exit code 1 after the containers were replaced

When the new version does not become healthy, the command says so and prints
the last log lines. The installation is then on the new image but not working:

```
sudo mytel-remote rollback --yes
```

## 2. What is kept

- `/opt/mytel-remote/.env`: never replaced. Settings that a new version needs
  are described in its release notes; add them by hand.
- `/opt/mytel-remote/previous/`: every Compose file and the `Caddyfile` as they
  were before they were replaced. Nothing reads this directory; it is there to
  compare and to copy back by hand.
- `/opt/mytel-remote/state.env`: `MYTEL_REMOTE_PREVIOUS_IMAGE` (where
  `rollback` goes), `MYTEL_REMOTE_INSTALLED_VERSION`, `MYTEL_REMOTE_UPDATED_AT`.
- `/var/lib/mytel-remote`, the named volumes and `/var/backups/mytel-remote`.
- The scheduled backup (`mytel-remote-backup.timer`): it calls the tool, which
  is replaced, and keeps working.

## 3. Without Internet access

On a machine that can reach the registry, with the same processor
architecture as the server:

```
docker pull dashsaman/mytel-remote:1.0.1
docker save dashsaman/mytel-remote:1.0.1 | gzip > mytel-remote-1.0.1.tar.gz
sha256sum mytel-remote-1.0.1.tar.gz > mytel-remote-1.0.1.tar.gz.sha256
```

Copy both files to the server (the archive is about 87 MB for 1.0.0), and
there:

```
sha256sum -c mytel-remote-1.0.1.tar.gz.sha256
gunzip -c mytel-remote-1.0.1.tar.gz | docker load
sudo mytel-remote update --image dashsaman/mytel-remote:1.0.1
```

The image reference must be the one the archive holds (`docker load` prints
it): `update` uses an image that is on the machine and does not try to
download it again.

## 4. Rollback

```
sudo mytel-remote rollback
```

returns to the image recorded as the previous one (`mytel-remote version`
shows it). It makes a backup first, as an update does, then goes through the
same steps. It works once per update: a rollback is a switch too, so after it
the previous image is the one you come from.

**The database is not rolled back.** The files and the image are those of the
older version; the data is as the newer version left it. This is fine when the
newer version did not change the database (read its release notes), and not
otherwise: the older version may fail on tables it does not know, or miss
columns it needs.

When the newer version migrated the database, go back in two steps:

```
sudo mytel-remote rollback --yes
sudo mytel-remote restore /var/backups/mytel-remote/mytel-remote-1.0.0-20260101T023000Z.tar.gz --yes
```

with the backup `update` made before the change (it printed its path; it is
the newest backup from before the update). The restore puts the database, the
server keys and the secrets back as they were, and keeps what it replaces in
`/var/lib/mytel-remote/.before-restore-<time>` — so nothing done in the newer
version is lost for good until that directory is deleted. Everything that was
changed after the backup (clients added, users, settings) is then back to the
moment of the update. Details: [BACKUP_RESTORE.md](BACKUP_RESTORE.md).

| Exit code | Meaning |
|---|---|
| 0 | the previous version runs |
| 2 | usage |
| 12 | no previous image is recorded, so there is nothing to go back to; use `update --image` |
| 8, 10 | the previous image is not on the machine any more; load it (section 3) and run `rollback` again |

## 5. Going to any other version

`update --image` takes any image of this product, older ones included, when
the database is compatible (section 4):

```
sudo mytel-remote update --image dashsaman/mytel-remote:1.0.0
```

## 6. When something is wrong

| Message | Meaning |
|---|---|
| `the backup did not succeed, so nothing was changed` | fix the backup first: `mytel-remote backup` shows why (usually disk space) |
| `could not download ...` (exit code 10) | no connection to the registry, or the version does not exist; nothing was changed |
| `the image ... reports version X, not Y` | the tag does not hold what it says; nothing was changed |
| `the console did not become healthy with ...` | run `mytel-remote rollback`; `mytel-remote logs app` has the reason |
| `no previous image is recorded` | nothing to go back to: install the version you want with `update --image` |

After a rollback, run `mytel-remote doctor` and sign in once.
