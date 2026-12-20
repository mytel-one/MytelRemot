# Changes from CortenDesk

This file is the statement of modifications required by section 5(a) of the
GNU Affero General Public License. It names every area in which MyTel Remote
changed the original work, with the date of the change and where to read it.

**Base:** [CortenDesk](https://github.com/marcpope/cortendesk) release `1.24.0`,
up to commit `af723feb`, imported in commit `09bb4b9` on 2026-12-10; brought
to release `1.24.2` (commit `1c11379`) on 2026-12-21. The updates taken from
upstream are listed under "Updates from upstream" below. Copyright
of the original work remains with its authors; see LICENSE and NOTICE.

The complete record is the history of this directory since the import:
`git log 09bb4b9..HEAD -- upstream/cortendesk`. Every change is a commit with
its date. No licence text and no copyright line was changed or removed.

---

## Changes made by the MyTel Remote project

All of them between 2026-12-10 and 2026-12-13, and the formatting of two
files on 2026-12-21 (under Packaging and tools). Files that are not named
here and are not in that history are the files of the original work,
unchanged.

### Identity

- `config/brand.php`, `config/mytel.php`, `app/Support/ProductNameLoader.php`: the
  product is "MyTel Remote" of MyTel.one. The name, the mark and the links of the
  original project are no longer shown to users.
- `lang/` (every language), `resources/views/livewire/user-detail.blade.php`,
  `app/Livewire/StrategyList.php`,
  `app/Http/Controllers/Api/ClientAuthController.php`,
  `app/Services/Backups/BackupService.php` (2026-12-13): the lines that still
  called the client by the name it has upstream name the product through the
  `:product` placeholder, or name no product where there is no translation. The
  keys of the lines are unchanged, and so is every technical name.
- `app/Support/UpdateChecker.php`: the update check compares the running version
  with the one published for the product, from the address in `config/brand.php`.
- `resources/views/`: the product lock-up in the layouts, the sign-in page, the
  dashboard, the navigation and the downloads page.
- `app/Http/Controllers/DiagnosticsController.php`,
  `app/Console/Commands/Restore.php`,
  `resources/views/livewire/two-factor-settings.blade.php`: exported files and the
  line of the restore command are named after the product.
- `public/assets/images/`: the three logo images of the original project were
  removed.
- `webclient/` (source) and `public/rdclient/` (built): the browser client shows
  the product name, the product mark (`logo.png`), the accent colour of the brand
  and its own wording in every language. The names it uses to store its settings
  are unchanged, so settings saved by an earlier build are kept.

### Languages and direction

- `lang/fa/`: Persian for every string of the console; `lang/*/webclient.php` and
  `webclient/src/i18n-en.json`: the browser client in 15 languages.
- `app/Support/Locale.php`, `LocaleTranslator.php`, `LocaleCarbonTranslator.php`,
  `LocaleValidator.php`, `Jalali.php`: right-to-left layout, Persian digits, the
  Jalali calendar and translated validation messages.
- `lang/optional-baseline.php`: records which strings the optional languages do
  not have yet, so that a missing translation is a known state and not a drift.
- `resources/views/webclient.blade.php`, `resources/views/share.blade.php`: the
  page of the browser client and the share page in Persian take the Persian face
  of the console (`assets/css/mytel-fonts.css`); the browser client alone names
  the faces of the operating system only.

### Design

- `resources/views/` and `resources/views/mytel/`: the design system of MyTel
  Remote (tokens, type scale, spacing and colour in `design-system/` of this
  repository), a light and a dark theme, layouts for phones and desktops.

### Security

- `app/Http/Controllers/AuthController.php` and `app/Http/Middleware/`: sign-in
  limits per address and per account, and the checks around every request.
- `app/MyTel/Rules/`, `app/MyTel/Support/SsrfGuard.php`,
  `app/Support/PasswordRules.php`, `app/Support/Permissions.php`,
  `app/Support/TwoFactor.php`: stricter validation, a guard against requests to
  private addresses made in the name of the server, password rules, permissions
  and two-factor settings.
- `database/seeders/MyTelSecuritySeeder.php`, `config/cortendesk.php`: the
  security settings and their defaults.

### Organizations

- `app/MyTel/Tenancy/`, `app/MyTel/Models/`, `app/MyTel/Livewire/`,
  `app/MyTel/Support/OrganizationGate.php`, `OrganizationLimits.php`,
  `OrganizationSuspension.php`, `OrganizationUsers.php`,
  `database/seeders/OrganizationSeeder.php`, `database/migrations/`:
  organizations with their members, limits and suspension. Every list and every
  action is limited to the organizations of the signed-in user.
- `app/MyTel/Support/DevicePlacement.php`, `DeviceRegistration.php`: the
  registration of devices and the organization a new device belongs to.

### API

- `app/MyTel/Api/`, `routes/mytel.php`, `routes/api.php`: a versioned API with
  its specification and contract tests.
- `app/MyTel/Api/`, `app/MyTel/Jobs/DeliverWebhook.php`,
  `app/MyTel/Support/WebhookDelivery.php`, `Webhooks.php`: webhooks that are sent
  in the background.

### Packaging and tools

- `bootstrap/app.php`, `config/app.php`, `.env.example`, `composer.json`,
  `composer.lock`, `Dockerfile`, `phpstan.neon`, `pint.json`: the console is a
  package of this repository and is built, linted and tested with its tools.
- `database/seeders/DemoSeeder.php`, `database/factories/UserFactory.php`,
  `database/seeders/DatabaseSeeder.php`, `DockerSeeder.php`: demonstration data
  and factories for the tests.
- `tests/Feature/MyTel/` (`Api`, `Design`, `Localization`, `Security`, `Tenancy`)
  and the other test files that were added or changed: the tests of all of the
  above.
- `app/Services/OidcUserResolver.php`, `tests/Feature/WebClientBootstrapTest.php`
  (2026-12-21): formatted with Laravel Pint — two `return` arrays written on
  one line each, and fully qualified names of the test replaced by two `use`
  lines — because the continuous integration of this repository requires a
  file it touches to pass Pint. No change of behaviour.

---

## Updates from upstream

On 2026-12-21 the console was brought from CortenDesk `1.24.0` to `1.24.2`
(commits `fb10953` and `1c11379` of the upstream repository). These are the
changes of the original work, taken as they are, not modifications of this
project; every change of this project made before that day is kept. In short:

- **PHP packages** (`composer.lock`): security updates to Laravel 13.46.0,
  Guzzle 7.19.1, Livewire 4.4.13, the Symfony components (8.1.15 and 8.1.14;
  8.2.2 for the four this repository kept on the 8.2 line) and
  `vlucas/phpdotenv` 5.8.1, and what depends on them. The lock was made again
  from the lock of this repository, so its development packages are as they
  were.
- **Usernames in any letter case** (`app/Models/User.php` and the places that
  look an account up: sign-in, the client API, password reset, invitations,
  the user lists, the two-factor reset command, single sign-on): `Admin`
  finds `admin` on every database; a name that fits two accounts that differ
  in case only signs in to neither; a new account or invitation is refused
  when the name exists in another case.
- **Fleet diagnostics** (`app/Services/FleetDiagnostics.php`,
  `app/Models/Setting.php`): the relay server of the environment is probed
  again when the saved setting holds the same address.
- **Browser client, address books**
  (`app/Services/WebClientAddressBookPassword.php`): an entry without a
  password of its own signs in with the default password of its book.
- **Browser client, sessions** (`webclient/src/core/webrtc.ts`, `session.ts`,
  `webclient/src/input/view-transform.ts`, `webclient/src/ui/`): WebRTC
  between two parties on the same network behind a NAT that does not
  hairpin, with the setting `CORTENDESK_WEBRTC_HAIRPIN_CIDRS`
  (`config/cortendesk.php`, `app/Support/IceServers.php`), empty by default;
  a custom scale on touch screens.
- **Packages of the browser client** (`webclient/package-lock.json`): the
  development packages upstream moved (`vite` 8.4.4, `rolldown` 1.5.1 and
  what goes with them), taken onto the lock of this repository, whose runtime
  packages are newer than upstream's and stay.
- `VERSION` (`1.24.2`), `RELEASED` (`2026-12-19`), `README.md`, `.env.example`
  and the tests of the above.
