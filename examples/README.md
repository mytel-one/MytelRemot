# MyTel Remote — examples

Files to copy and adapt. All addresses are documentation addresses
(RFC 5737), all names are `example.com`.

| File | For |
|---|---|
| `compose.small-host.yml` | memory and processor limits for a small host (2 processors, about 1.3 GB) |
| `compose.proxy-loopback.yml` | the console reachable from this host only, for a reverse proxy on the same machine |
| `firewall/nftables.conf` | a host firewall run by nftables: only the ports of the product reach the containers |

The two Compose files are additions the `mytel-remote` tool applies by itself:
copy one to `/opt/mytel-remote/compose.custom.yml` and run
`sudo mytel-remote start`. Only that one name is read; need both, then put
both in it. Each file says so at its top.

The reverse proxy examples (nginx, Caddy) are in `docker/reverse-proxy/`.
The ports are listed in [../docs/NETWORKING.md](../docs/NETWORKING.md), the
rules for a MikroTik router in [../docs/MIKROTIK.md](../docs/MIKROTIK.md).
