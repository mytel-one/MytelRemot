# MyTel Remote — configuration contract

The customer-facing variable names every component must honour. The installer writes them into
`/opt/mytel-remote/.env`; the container entry point maps them onto the application's internal settings.
Internal names inherited from the upstream core are not documented to customers.

## Product

| Variable | Required | Meaning |
|---|---|---|
| `MYTEL_REMOTE_VERSION` | yes | Installed product version, written by the installer |
| `MYTEL_REMOTE_IMAGE` | yes | Container image reference, e.g. `dashsaman/mytel-remote:1.0.0` |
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
| `MYTEL_REMOTE_PUBLIC_IPV4` | no | empty | Public address when the host is behind one-to-one address translation |
| `MYTEL_REMOTE_ID_SERVER` | no | empty | External ID server instead of the embedded one |
| `MYTEL_REMOTE_RELAY_SERVER` | no | empty | External relay server instead of the embedded one |

## Database

| Variable | Required | Default | Meaning |
|---|---|---|---|
| `MYTEL_REMOTE_DB` | no | `sqlite` | `sqlite`, `mariadb` (managed by the deployment) or `external` |
| `DB_HOST` `DB_PORT` `DB_DATABASE` `DB_USERNAME` `DB_PASSWORD` | with `external` | — | Connection to the external MySQL/MariaDB database |

## Rules

- Names use `MYTEL_REMOTE_` followed by upper-case words. A variable documented here must exist in the application
  or the deployment files; a variable must not be documented unless it works.
- Secrets are never written to logs, committed files or the image.
- A self-hosted installation works with all optional variables empty and never needs vendor infrastructure.
