# MyTel Remote — RouterOS (MikroTik) firewall and NAT

This page shows the rules a MikroTik router needs in front of a MyTel Remote
server. They are written for RouterOS 7 and use documentation addresses:
replace them with yours.

| Example | Stands for |
|---|---|
| `203.0.113.10` | the public address of the server (or of the router, with port forwarding) |
| `192.0.2.10` | the server's address in the local network |
| `WAN`, `LAN` | your interface lists |

Rules for other firewalls follow the same ports; the list is in
[NETWORKING.md](NETWORKING.md#1-ports). The installer never changes a router:
set these yourself, before or after the installation.

## 1. The ports

| Port | Protocol | Purpose |
|---|---|---|
| 443 | TCP | web console and browser client (HTTPS) |
| 80 | TCP | redirect to HTTPS, certificate renewal (built-in TLS) |
| 8080 | TCP | web console without TLS (instead of 80 and 443) |
| 21115 | TCP | NAT type test |
| 21116 | TCP and UDP | ID server: registration and rendezvous |
| 21117 | TCP | relay |
| 21118, 21119 | TCP | WebSocket variants of 21116 and 21117 |

UDP 21116 is the one most often forgotten. Without it no client registers.

## 2. The server has its own public address

No NAT is needed, only the forward rules (and the input chain, when the router
is the server itself):

```
/ipv4/firewall/filter/add chain=forward action=accept connection-state=new \
    dst-address=203.0.113.10 protocol=tcp dst-port=80,443,21115-21119 \
    comment="mytel-remote: tcp"
/ipv4/firewall/filter/add chain=forward action=accept connection-state=new \
    dst-address=203.0.113.10 protocol=udp dst-port=21116 \
    comment="mytel-remote: udp"
```

## 3. The server is behind the router (one public address, port forwarding)

Destination NAT sends the ports to the server, TCP and UDP separately (RouterOS
takes one protocol per rule):

```
/ipv4/firewall/nat/add chain=dstnat action=dst-nat in-interface-list=WAN \
    protocol=tcp dst-port=80,443,21115-21119 to-addresses=192.0.2.10 \
    comment="mytel-remote: tcp"
/ipv4/firewall/nat/add chain=dstnat action=dst-nat in-interface-list=WAN \
    protocol=udp dst-port=21116 to-addresses=192.0.2.10 \
    comment="mytel-remote: udp"
```

Hairpin NAT (clients in the LAN using the public address or the public name):

```
/ipv4/firewall/nat/add chain=dstnat action=dst-nat in-interface-list=LAN \
    dst-address=203.0.113.10 protocol=tcp dst-port=80,443,21115-21119 \
    to-addresses=192.0.2.10 comment="mytel-remote: hairpin tcp"
/ipv4/firewall/nat/add chain=dstnat action=dst-nat in-interface-list=LAN \
    dst-address=203.0.113.10 protocol=udp dst-port=21116 \
    to-addresses=192.0.2.10 comment="mytel-remote: hairpin udp"
/ipv4/firewall/nat/add chain=srcnat action=masquerade protocol=tcp \
    src-address=192.0.2.0/24 dst-address=192.0.2.10 dst-port=80,443,21115-21119 \
    comment="mytel-remote: hairpin tcp"
/ipv4/firewall/nat/add chain=srcnat action=masquerade protocol=udp \
    src-address=192.0.2.0/24 dst-address=192.0.2.10 dst-port=21116 \
    comment="mytel-remote: hairpin udp"
```

`192.0.2.0/24` is the local network here. The masquerade rules are what makes
the hairpin work: the server would otherwise answer LAN clients directly, past
the router, and the connection would never be established.

Set `MYTEL_REMOTE_PUBLIC_IPV4` in `/opt/mytel-remote/.env` when the server's
own address is not its public one and no name is configured.

## 4. One-to-one address translation (a public address mapped to a private one)

A `srcnat` and a `dstnat` pair for the server's address, then the filter
rules of section 2:

```
/ipv4/firewall/nat/add chain=srcnat action=src-nat src-address=192.0.2.10 \
    to-addresses=203.0.113.10 comment="mytel-remote: server address"
/ipv4/firewall/nat/add chain=dstnat action=dst-nat dst-address=203.0.113.10 \
    to-addresses=192.0.2.10 comment="mytel-remote: server address"
```

With one-to-one translation, the router forwards only what the filter chain
lets through: add the rules of section 2 for `203.0.113.10`.

## 5. Checking from outside

From a network other than the server's own:

```
nc -z -v 203.0.113.10 21116
nc -z -v 203.0.113.10 21117
curl -sS -o /dev/null -w '%{http_code}\n' https://remote.example.com/health/live
```

UDP has no handshake, so a port scan says nothing reliable about 21116/udp.
Look at the router instead: a rule that never matches a connection is a rule
with a wrong port or interface.

```
/ipv4/firewall/nat/print stats where comment~"mytel-remote"
/ipv4/firewall/filter/print stats where comment~"mytel-remote"
```

A first registration of a client makes the UDP rule's counter go up.

## 6. IPv6

The rules above forward the ports on IPv4. Give the server an IPv4 address, or
a name that resolves to one. The web console is reachable over IPv6 when the
name has an AAAA record and the router lets TCP 80 and 443 through for it:

```
/ipv6/firewall/filter/add chain=forward action=accept connection-state=new \
    protocol=tcp dst-port=80,443 comment="mytel-remote: https"
```

## 7. Notes

- These rules were written for RouterOS 7 and were not run on a router here.
  Compare them with your configuration before adding them: interface list
  names, the address of the server, and what else forwards these ports.
- Do not forward the console's plain-HTTP port (8080) to the Internet when TLS
  is in use: with built-in TLS it is bound to the server's loopback interface
  and cannot be reached from the router anyway.
- The database of the deployment publishes no port; there is nothing to
  forward for it.
- Keep the management ports of the router closed to the WAN; nothing of MyTel
  Remote needs them.
