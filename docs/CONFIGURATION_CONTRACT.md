# MyTel Remote — configuration contract

The customer-facing variable names every component must honour. The installer writes them into
`/opt/mytel-remote/.env`; the container entry point maps them onto the application's internal settings.
Internal names inherited from the upstream core are not documented to customers.

## Product

| Variable | Required | Meaning |
|---|---|---|
| `MYTEL_REMOTE_VERSION` | yes | Installed product version, written by the installer |
| `MYTEL_REMOTE_IMAGE` | yes | Container image reference, e.g. `dashsaman/mytel-remote:1.0.4` |
| `MYTEL_REMOTE_DOMAIN` | no | Public hostname, e.g. `remote.example.com`. Empty means address-only access |

## Administrator (first boot only)

| Variable | Required | Meaning |
|---|---|---|
| `MYTEL_REMOTE_ADMIN_USERNAME` | yes | Administrator login name; the installer defaults to `admin` |
| `MYTEL_REMOTE_ADMIN_PASSWORD` | yes | At least 12 characters and must satisfy the password policy. The installer generates a random one and shows it once |

The seeder creates this administrator only when no administrator exists yet. It never creates an account with a
built-in password.

## Network

| Variable | Required | Default | Meaning |
|---|---|---|---|
| `MYTEL_REMOTE_HTTP_PORT` | no | `8080` | Host port of the web console when TLS is not built in |
| `MYTEL_REMOTE_TLS` | no | `none` | `none`, `builtin` (Caddy obtains a certificate) or `proxy` (an existing reverse proxy terminates TLS) |
| `MYTEL_REMOTE_PUBLIC_IPV4` | no | empty | Public address when the host is behind one-to-one address translation. The installer writes the address of the host on its network when no name is given; with neither, the browser client follows the address the console is opened with and apps are told `127.0.0.1` |
| `MYTEL_REMOTE_ID_SERVER` | no | empty | External ID server instead of the embedded one |
| `MYTEL_REMOTE_RELAY_SERVER` | no | empty | External relay server instead of the embedded one |
| `MYTEL_REMOTE_SERVER_PUBLIC_KEY` | with `MYTEL_REMOTE_ID_SERVER` | empty | The public key of that ID server: the one line of its `id_ed25519.pub` |

## Deployment

| Variable | Required | Default | Meaning |
|---|---|---|---|
| `MYTEL_REMOTE_TRUSTED_PROXIES` | no | `127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16` (loopback and the private networks) | The reverse proxies whose `X-Forwarded-For` and `X-Forwarded-Proto` the console honours; set it when a proxy reaches the console from a public address |
| `MYTEL_REMOTE_DATA_DIR` | no | `mytel-remote-data`, a Docker volume; the installer writes `/var/lib/mytel-remote` | Where `/data` is kept: the name of a Docker volume or an absolute path on the host |
| `MYTEL_REMOTE_DB_ROOT_PASSWORD` | with `MYTEL_REMOTE_DB=mariadb` | empty; the installer generates it | Password of the root account of the private MariaDB service, for maintenance by hand |

## Database

| Variable | Required | Default | Meaning |
|---|---|---|---|
| `MYTEL_REMOTE_DB` | no | `sqlite` | `sqlite`, `mariadb` (managed by the deployment) or `external` |
| `DB_HOST` `DB_PORT` `DB_DATABASE` `DB_USERNAME` `DB_PASSWORD` | with `external` | — | Connection to the external MySQL/MariaDB database |

## Security policy

Every value below ships with its safe default; an offline installation works with all of them empty.

| Variable | Required | Default | Meaning |
|---|---|---|---|
| `MYTEL_REMOTE_PASSWORD_MIN_LENGTH` | no | `12` | Minimum password length; a value below 12 is raised to 12. Upper-case and lower-case letters and a number are always required |
| `MYTEL_REMOTE_PASSWORD_BREACH_CHECK` | no | `false` | New passwords are compared with the public breach lookup; off means the installation makes no such request |
| `MYTEL_REMOTE_REQUIRE_DEVICE_APPROVAL` | no | `true` | A newly registered device waits for approval before it can be used |
| `MYTEL_REMOTE_CSP_ENFORCE` | no | `false` | Enforce the full Content-Security-Policy instead of reporting only. Enforcing needs the inline scripts removed from the views named in `docs/SECURITY_HARDENING.md` |
| `MYTEL_REMOTE_CSP_REPORT_URI` | no | empty | Address that receives the policy violation reports |
| `MYTEL_REMOTE_HSTS` | no | `off` | `on` sends HSTS, and only that exact value does: any other value, or none, sends nothing. With built-in TLS, Caddy sends `Strict-Transport-Security` for a year, subdomains of this host included, in place of the header of the application. Behind a proxy of one's own, the application sends its own header, 30 days and this host only, on HTTPS responses ([DEPLOYMENT.md](DEPLOYMENT.md)) |
| `MYTEL_REMOTE_UPDATE_CHECK` | no | `false` | Let the console read the published version file to show an update notice; off means no outbound request |
| `MYTEL_REMOTE_SSO_DISABLED` | no | empty | `true` switches single sign-on off whatever the settings of the console say; an account can always sign in with its password. The SSO tab of the settings names this variable |

## Rules

- Names use `MYTEL_REMOTE_` followed by upper-case words. A variable documented here must exist in the application
  or the deployment files; a variable must not be documented unless it works.
- Secrets are never written to logs, committed files or the image.
- A setting belongs in `/opt/mytel-remote/.env`. The installer takes only the connection of an external
  database (`DB_*` with `MYTEL_REMOTE_DB=external`) from its environment; any other exported `MYTEL_REMOTE_*` or
  `DB_*` variable is in effect for one start of the stack only, and the installer names it before the start.
- A self-hosted installation works with all optional variables empty and never needs vendor infrastructure.
