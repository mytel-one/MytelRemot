# MyTel Remote — networking

## 1. Ports

Everything the product publishes is fixed by the remote-desktop protocol. All
of them must reach the host from the Internet for clients outside to connect.

| Port | Protocol | Served by | Needed for |
|---|---|---|---|
| 443 | TCP | the console (Caddy with built-in TLS, or your reverse proxy) | the web console and the browser client over HTTPS; the WebSocket bridge for clients configured with the server's name |
| 80 | TCP | same | redirect to HTTPS; the HTTP-01 certificate check of built-in TLS |
| 8080 | TCP | the console | plain HTTP of the console: the only published web port when TLS is not built in; with built-in TLS it is bound to the host's loopback interface only |
| 21115 | TCP | ID server (hbbs) | NAT type test of clients |
| 21116 | TCP **and UDP** | ID server | registration and rendezvous (hole punching) — the port every client needs |
| 21117 | TCP | relay (hbbr) | relayed sessions when a direct connection is not possible |
| 21118 | TCP | ID server | WebSocket variant of 21116 (clients behind very restrictive firewalls) |
| 21119 | TCP | relay | WebSocket variant of 21117 |

Which of them are open on the host depends on the deployment:

| Deployment | Published on the host |
|---|---|
| Standard (plain HTTP) | 8080, 21115–21119 TCP, 21116 UDP |
| Behind a reverse proxy (`MYTEL_REMOTE_TLS=proxy`) | 8080 (reached by the proxy only), 21115–21119 TCP, 21116 UDP; the proxy takes 80 and 443 |
| Built-in TLS (`MYTEL_REMOTE_TLS=builtin`) | 80 and 443 (Caddy), 8080 on 127.0.0.1 only, 21115–21119 TCP, 21116 UDP |
| Own ID and relay servers | 8080 only (or 80 and 443) |

With built-in TLS, redirecting 80 is not optional: Caddy uses it to obtain and
renew the certificate (HTTP-01) and to send the redirect.

## 2. Firewall

Only the ports above. They belong in the firewall in front of the server —
a router ([MIKROTIK.md](MIKROTIK.md)) — or in the firewall of the host itself,
as described below. Do not open 3306: the MariaDB of the deployment publishes
no port and is reached only on its private Docker network. The installer never
changes a firewall; these rules are yours to set.

On the host itself, a host firewall does less than its rules suggest. Docker
publishes the ports with rules of its own that forward the connections to the
containers, and a forwarded connection does not pass the input chain of the
host. A rule there that allows one of these ports changes nothing, and a rule
that denies it does not close it. (Tried on a test engine with Docker 29: an
input rule that dropped the port of a container left it reachable from
outside, while it did cut the port for the host's own programs.)

Two places do close a port Docker publishes, both tried the same way: the host
itself kept access (which is what a reverse proxy on the same machine needs)
and the port was no longer reachable from outside.

The `DOCKER-USER` chain of iptables, which every forwarded connection passes
first:

```
sudo iptables -I DOCKER-USER -i eth0 -p tcp --dport 8080 -j DROP
```

`eth0` is the interface the connections come in on; `8080` is the port as the
containers see it, so the rule meets every container that has this port, not
only this product's. It does not survive a reboot by itself.

nftables, in the forward hook: `examples/firewall/nftables.conf` states what
the product needs and, where wanted, drops everything else Docker forwards.

For the console port behind a reverse proxy on the same host, no firewall rule
is needed: bind the port to the loopback interface
(`examples/compose.proxy-loopback.yml`, section 4).

The health endpoints are public and rate-limited by the product itself (one
bucket per endpoint for the whole installation): watch them from outside, not
by allowing a monitoring host through the firewall.

## 3. Addresses and names

| Setting | When |
|---|---|
| `MYTEL_REMOTE_DOMAIN` | the name clients and browsers use, e.g. `remote.example.com`. Its address record must point at the host's public address. Required for built-in TLS |
| `MYTEL_REMOTE_PUBLIC_IPV4` | when the host is behind one-to-one address translation (its own address is not its public one): the public address clients use when no name is set. With no name and no address, the installer writes the address of the host on its network; set the public one when clients come from outside that network |
| `MYTEL_REMOTE_HTTP_PORT` | another host port for the plain-HTTP console (default 8080) |

Without a name and without a public address, the installation works, but
clients have to be told the address by hand.

`mytel-remote doctor` resolves the name and compares it with the addresses of
the host. A name that resolves to another address is a warning, not a failure:
it is normal behind a load balancer or a content delivery network.

## 4. Behind an existing reverse proxy

Set `MYTEL_REMOTE_TLS=proxy`. The console then serves plain HTTP on its
internal port only (8080 in the container, published as `MYTEL_REMOTE_HTTP_PORT`
on the host), and your proxy terminates TLS.

Tell the console which proxy to trust, or it takes the proxy's address for
every client's address and does not know that the connection is HTTPS. In
`/opt/mytel-remote/.env`:

```
MYTEL_REMOTE_TRUSTED_PROXIES=127.0.0.1/32
```

For a proxy on another host, its address or network in CIDR notation. Only
these may set `X-Forwarded-For` and `X-Forwarded-Proto`; from anyone else the
console ignores the headers.

The proxy must:

- pass `Host`, `X-Forwarded-For`, `X-Forwarded-Proto` and the WebSocket
  headers (`Upgrade`, `Connection`), using HTTP/1.1 to the console;
- not buffer the responses of the WebSocket paths `/ws/*` and of the console's
  live updates under `/livewire/*` (long-lived streams);
- allow uploads of at least 512 MB in the body (client installers the
  administrator uploads), and give long requests time (an hour);
- forward `/ws/id` and `/ws/relay` unchanged: the console bridges them to the
  ID server and the relay itself, so clients that can use WebSockets need
  only 443 for the signalling as well.

Two complete examples are in the repository: `docker/reverse-proxy/nginx.conf.example`
(nginx with a certificate from Let's Encrypt) and
`docker/reverse-proxy/Caddyfile.example` (Caddy with automatic certificates).
They assume the proxy runs on the same host and the console on `127.0.0.1:8080`.
With a proxy on the same host, bind the console's port to the loopback
interface, so that nothing else reaches it directly: copy
`examples/compose.proxy-loopback.yml` to `/opt/mytel-remote/compose.custom.yml`
and run `mytel-remote start`. Without it the plain-HTTP port of the console is
published on every interface of the host.

## 5. WebSocket paths and timeouts

The console's web server keeps these connections open for an hour without
traffic (`proxy_read_timeout 3600s`) and closes idle keep-alive connections
after 30 seconds. A proxy in front needs the same or longer: a shorter timeout
shows up as sessions that end by themselves or clients that keep reconnecting.

With built-in TLS, Caddy is configured for it (`flush_interval -1`, no read
or write timeout on the upstream connection).

## 6. Built-in TLS

`MYTEL_REMOTE_TLS=builtin` with `MYTEL_REMOTE_DOMAIN` starts Caddy next to the
console. Caddy obtains a certificate from Let's Encrypt and renews it by
itself. Requirements:

- the name points at the host's public address;
- ports 80 and 443 reach the host from the Internet (the checks of the
  certificate issuance use them);
- the `mytel-remote-caddy-data` volume is kept: it holds the certificate and
  the account. A lost volume means new certificates, and the rate limit of
  the authority applies.

HTTP on port 80 answers with a redirect to HTTPS. To send HSTS as well (the
browsers then keep HTTPS for a year for this name), set in `.env`
`MYTEL_REMOTE_HSTS=on` and run `mytel-remote start`; leave it off until the
installation is known to work over HTTPS.

`mytel-remote doctor` shows for how many days the certificate is valid.

## 7. Own ID and relay servers

`MYTEL_REMOTE_ID_SERVER` and `MYTEL_REMOTE_RELAY_SERVER` (both or neither)
point the console at servers run separately, and
`MYTEL_REMOTE_SERVER_PUBLIC_KEY` holds the public key of that ID server. The
embedded servers are then not started and the ports 21115–21119 stay free on
the console's host. See
[DEPLOYMENT.md](DEPLOYMENT.md#own-id-and-relay-servers).

## 8. Bandwidth

Sessions that are relayed (no direct connection possible between the two ends)
flow through TCP 21117: the relay's up-link carries the whole stream of each
such session, both ways. A direct connection costs the server nothing beyond
the signalling. Plan the relay host's bandwidth for the number of simultaneous
relayed sessions times their bit rate, and keep clients on the same network as
each other direct.

## 9. Health endpoints

| Path | Meaning | Limit |
|---|---|---|
| `/health/live` | the process answers | 120 requests per minute |
| `/health/ready` | the database, the ID server and the relay answer | 30 requests per minute |

The limit is one bucket per endpoint for the whole installation, whatever the
source address: the console cannot know whose forwarded address to trust.
Above it the endpoint answers `429` for a minute, which a monitor would show
as down. Watch `/health/live` often, and `/health/ready` at most every 10 to
20 seconds in total from all watchers. The container's own health check
already asks `/health/ready` every 30 seconds; `docker ps` shows its result as
`healthy`, and `mytel-remote health` and `mytel-remote doctor` read it too.
