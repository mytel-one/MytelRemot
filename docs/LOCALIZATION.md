# Localization

How languages work in the MyTel Remote console, the rules for writing Persian, and the glossary the
Persian catalog follows. Decision record: ADR-005 in `ARCHITECTURE_DECISIONS.md`.

## 1. Languages

| Class | Languages | Rule |
|---|---|---|
| Source | `en` | Every key is defined here first. |
| Required, complete | `fa` (shown as «فارسی»), `en` | Translate every key. Any drift between the two fails `php artisan lang:check`. |
| Optional, upstream | `de`, `es`, `fr`, `it`, `hu`, `nl`, `pl`, `pt_BR`, `ru`, `sk`, `tr`, `uk`, `zh_CN` | Keep the keys they have. A newer key is reported, not failed; Laravel shows the English text. |

- Each language is 26 PHP files under `upstream/cortendesk/lang/<code>/`, with the same keys and the
  same nesting. `validation.php` is Laravel's own set plus field names under `attributes`.
- The list of offered languages is `User::LOCALES` in `app/Models/User.php`. Adding a language means
  adding its code there and its files under `lang/`.
- `App\Support\Locale::direction($locale)` gives `rtl` or `ltr`. `SetLocale` shares the result with
  every view as `$direction`.
- Persian is also enabled for dates: `Carbon::setLocale()` follows the console language.

### Adding or changing a string

1. Add the key to `lang/en/<file>.php` and `lang/fa/<file>.php` in the same change. Give the key a
   readable name made of the first words of the English text, as the existing keys do.
2. Keep every placeholder (`:name`, `:count`, `:product`) and every HTML tag, link and `|` in both
   languages. A key English writes with `|` needs exactly one `|` in Persian (two plural forms).
3. Use it with `__('file.key', [...])`. Keys that are looked up at runtime (`validation.*`,
   `labels.*`, `devices.col_*`, `diagnostics.status_*`, `webclient.*`, `pagination.*`) count as used.
4. Run `php artisan lang:check`. It also fails on a key nothing uses and on a key used but not defined.
5. For MyTel-specific strings, prefer new files named `lang/<code>/mytel*.php` (ADR-002).

### Browser client strings

The web client has no strings of its own. They are the `webclient.*` keys of the same catalogs:
`WebClientPageController` injects the active language over English as `window.__RD__.messages`, and
TypeScript reads them with `tl()`, `htl()` and `tn()`. So translating `lang/fa/webclient.php` is all
that is needed for Persian. `php artisan lang:webclient` rewrites
`webclient/src/i18n-en.json` (the English fallback bundled in the build) from `lang/en/webclient.php`;
rebuild the web client afterwards.

A line may say `:product` where the name of the product belongs. The console fills it before it
sends the messages of a page; the browser client fills it in the English fallback, in a page
without messages and in the session worker, with the name the console injected
(`window.__RD__.productName`) or a neutral name, so the placeholder never reaches the screen.

## 2. Rules for writing Persian

- **Tone:** professional and plain. Buttons and menu items are infinitives («ذخیره», «افزودن»).
  Messages speak to the reader with formal verbs. Never «می‌باشد», «گردید» or office wording.
- **Letters:** Persian `ی` (U+06CC) and `ک` (U+06A9), never the Arabic forms.
- **ZWNJ:** «می‌شود», «نمی‌توانید», «دفترچه‌های», «به‌طور», «دومرحله‌ای».
- **Digits:** numbers written in the text use Persian digits («۸ نویسه», «۲۴ ساعت», «۱۵ دقیقه»).
  Technical values stay in Latin: device IDs, ports, version numbers, HTTP status codes, times,
  key names, URLs, examples such as `hbbs.example.com:21116`. A count that arrives
  through a placeholder (`:count`, `:total`) is printed with Persian digits and the Persian
  thousands separator (`App\Support\Locale::localizeReplacements`); a value that must stay
  technical is kept out of that list.
- **Punctuation:** `،` `؛` `؟` and «گیومه». No em or en dash: use `؛`, a comma or parentheses.
  A period is `.`. No space before punctuation.
- **Latin terms:** acronyms stay Latin (`IP`, `ID` in identifiers, `CPU`, `UUID`, `API`, `SMTP`,
  `SSO`, `2FA`, `FPS`), as do product and component names. Where possible do not start a sentence
  with a Latin word; lead with a Persian one («نسخه‌ی RustDesk برای iOS …», not «RustDesk در iOS …»).
- **Quoted labels:** when a text names a button, use the Persian label of that button inside
  «»: «روی «افزودن گروه» کلیک کنید».
- **Menu paths:** console paths use the Persian labels with `←`: «تنظیمات ← ایمیل». The path inside
  the RustDesk client stays as the client shows it (`common.rustdesk_network_path`).
- **Plurals:** Persian usually has the same text for both forms; still write both with a `|`.
  Where the first form holds a written number, use Persian digits («۱ بیننده|تا :count بیننده»).
- **Empty states and confirmations:** «هیچ دستگاهی پیدا نشد.», «حذف شود؟ …».

### Strings a view joins together

Some keys are sentence fragments that the view joins with code, a link or a bold word in a fixed
order. Translate them as one sentence, checking the rendered page. Current sets:

- `settings.php`: `settings_were` + `not` + `saved_fix_highlighted_field_below`; `servers_ed25519_public_key_clients`
  + `is_enabled`; `opened_by_sidebars` + `common.build_installers` + `entry_point_it_at_your`;
  `used_by_links_that_open`; `adds_link_beneath_sign_in` + `text` + `page_stays_reachable_either_way`;
  `when_on_newly_seen_device` + `common.pending` + `and_hidden_from_console_and`; `relay_pool_hbbr_your_rendezvous`
  + `config_geo_tags_are_for` + `above_as_fallback`; `point_rustdesk_clients_at_this` + `common.rustdesk_network_path`;
  `configure_and_enable_mail_relay` + `common.email` + `tab_first_without_one_there`; `issuer_url` +
  `is_appended_automatically_or_paste`; `off_by_default_because_claim` + `for_everyone_accounts_are_matched`;
  `in_file` + `forces_it_off_from_shell`; `uses` + `saved` + `settings_not_what_is_typed`;
  `base_url_only_cortendesk_appends`.
- `backups.php`: `each_archive_holds_whole_database` + `and_id_servers_key_pair` +
  `everything_needed_to_rebuild_this`; `restoring_overwrites_all_your_settings` +
  `users_devices_address_books_and`.
- `downloads.php`: `installers_you_built_with` + `common.build_installers` + `published_on_sign_in_page`
  + `link_anyone_can_open_no`; `build_installer_with` + `common.build_installers` +
  `then_upload_it_here_cortendesk`; `published_builds_are_downloadable_by` + `anyone` +
  `with_link_that_is_what`.
- `invitations.php`: `email_is_not_configured_so` + `settings_email_link`.
- `strategies.php`: `controls_left_on` + `not_managed` + `are_not_part_of_this`; `count_device_s` +
  `will_receive_different_effective_strateg`; `changes_to`; `count_managed_option_s_will`.
- `api_tokens.php`: `scoped_bearer_tokens_for_automation` + `grant_each_token_only_resources`.
- `setup.php`: `in_rustdesk_open` + `common.rustdesk_network_path` + `and_enter_your_id_server`;
  `complete_server_settings` + `first`.
- `mail.php`: `name_invited_you_to_remote` + username + `choose_password_to_finish`;
  `someone_signed_in_as` + username + `from_browser_this_console_has`; `someone_asked_to_reset_password`
  + username + `on_app_use_link_below`.

In the web client, `peer_toggled` («همتا :what را :state کرد»), `connect_timeout`, `not_permitted`,
`op_done` and `op_failed` are completed with other translations at runtime.

## 3. Glossary

The Persian catalog uses one Persian term per English term. Keep to it in new strings, the
documentation and the website.

**Console and navigation**

| English | فارسی | English | فارسی |
|---|---|---|---|
| Console | کنسول | Overview | نمای کلی |
| Device | دستگاه | Address book | دفترچه آدرس |
| Entry (address book), item | مورد | Tag | برچسب |
| Label (of a file, a button) | عنوان | Alias | نام مستعار |
| Display name, friendly name | نام نمایشی | Hostname | نام میزبان |
| User | کاربر | Group | گروه |
| Device group | گروه دستگاه | User group | گروه کاربر |
| Owner | مالک | Unassigned | بدون تخصیص |
| Role | نقش | Permission | مجوز |
| Access | دسترسی | View / Manage (levels) | مشاهده / مدیریت |
| Administrator | مدیر | Standard user | کاربر عادی |
| Account | حساب کاربری | Profile | نمایه |
| Settings | تنظیمات | System | سیستم |
| Theme, appearance | ظاهر | Language | زبان |
| Logs | گزارش‌ها | Connection log | گزارش اتصال‌ها |
| Login log | گزارش ورودها | Alarm log | گزارش هشدارها |
| Audit, console audit | بازرسی، بازرسی کنسول | Diagnostics | عیب‌یابی |
| Invitations | دعوت‌نامه‌ها | Client downloads | دانلودهای کلاینت |
| API token | توکن API | Backup | نسخه‌ی پشتیبان |
| Backup (verb) | پشتیبان‌گیری | Restore | بازیابی |
| Recycle bin | سطل بازیافت | Destroy, delete for good | حذف دائمی |
| Duplicates | تکراری‌ها | Inherit | ارث‌بری |
| Overridden | کنار گذاشته‌شده | Wins | اولویت دارد |

**Remote desktop and network**

| English | فارسی | English | فارسی |
|---|---|---|---|
| Session | نشست | Connection | اتصال |
| Client | کلاینت | Web client | کلاینت وب |
| Peer | همتا | Machine, computer | رایانه |
| Remote computer | رایانه‌ی مقابل | Heartbeat | ضربان |
| Server | سرور | ID server | سرور شناسه |
| Relay, relay server | رله، سرور رله | Rendezvous server | سرور ملاقات |
| API server | سرور API | Host | میزبان |
| Port | پورت | Endpoint | نقطه‌پایانی |
| Public / private key | کلید عمومی / خصوصی | Key pair | جفت‌کلید |
| Direct / relay / LAN path | مستقیم / رله / شبکه‌ی محلی | NAT hole punching | سوراخ‌کاری NAT |
| Bandwidth | پهنای باند | Bitrate | بیت‌ریت |
| Strategy | راهبرد | Policy | خط‌مشی |
| In force, enforced | لازم‌الاجرا | Enforce | الزام |
| Compliance | انطباق | Revision | نسخه |
| Fleet | مجموعه‌ی دستگاه‌ها | Deployment gate | دروازه‌ی استقرار |
| Incoming / outgoing | ورودی / خروجی | Approve / reject | تأیید / رد |
| Pending | در انتظار | Online / offline | آنلاین / آفلاین |
| Share link | لینک اشتراک‌گذاری | Viewer | بیننده |
| File transfer | انتقال فایل | Terminal | ترمینال |
| Camera | دوربین | Monitor, display | نمایشگر |
| Clipboard | کلیپ‌بورد | Keyboard | صفحه‌کلید |
| Pointer, cursor | نشانگر | Trackpad | ترک‌پد |
| Keystroke | ضربه‌کلید | Shortcut | میان‌بر |
| Resolution | تفکیک‌پذیری | Frame rate | نرخ فریم |
| Codec | کدک | Privacy mode | حالت حریم خصوصی |
| View only | فقط مشاهده | Read only | فقط خواندنی |
| Full access, full control | دسترسی کامل، کنترل کامل | Elevation | دسترسی بالا |
| Voice call | تماس صوتی | Recording | ضبط |
| Virtual display | نمایشگر مجازی | Desktop | دسکتاپ |

**Identity and security**

| English | فارسی | English | فارسی |
|---|---|---|---|
| Sign in, log in | ورود | Sign out, log out | خروج |
| Username | نام کاربری | Password | گذرواژه |
| Permanent password | گذرواژه‌ی ثابت | Temporary, one-time password | گذرواژه‌ی موقت |
| Verification code | کد تأیید | Recovery code | کد بازیابی |
| Two-factor authentication | تأیید هویت دومرحله‌ای | Two-step verification | ورود دومرحله‌ای |
| Authenticator app | برنامه‌ی تأیید هویت | Force logout | خروج اجباری |
| Single sign-on (SSO) | ورود واحد | Identity provider | فراهم‌کننده‌ی هویت |
| Client ID, client secret | شناسه‌ی کلاینت، راز کلاینت | Scope | محدوده |
| Issuer | صادرکننده | Authorization code | کد مجوز |
| Device approval | تأیید دستگاه | Whitelist | فهرست سفید |
| Alarm | هشدار | Alert, notification | اعلان |
| Snooze | تعویق | Trust (a browser) | اعتماد |
| Encryption | رمزگذاری | License | مجوز |

**Mail, storage, misc.**

| English | فارسی | English | فارسی |
|---|---|---|---|
| Email | ایمیل | Link (URL) | لینک |
| Mail relay | رله‌ی ایمیل | From address | نشانی فرستنده |
| Upload / download | بارگذاری / دانلود | Build (an installer build) | بیلد |
| Installer | نصب‌کننده | Publish | انتشار |
| Bucket | باکت | Region | منطقه |
| Schedule / scheduler | زمان‌بندی / زمان‌بند | Retention | مدت نگهداری |
| Prune | پاکسازی | Off-site copy | نسخه‌ی خارج از محل |
| Idle | بی‌تحرک | Stale | کهنه |
| Operator (a person) | اپراتور | Operator (audit column) | انجام‌دهنده |

**Organizations** (added with the organizations pages; `docs/TENANCY.md`)

| English | فارسی | English | فارسی |
|---|---|---|---|
| Organization | سازمان | Customer | مشتری |
| Department | بخش | Team | تیم |
| Support case | مورد پشتیبانی | Webhook | وب‌هوک |
| Technician | کارشناس | Contact person | فرد رابط |
| Account manager | مدیر حساب | Assignee | مسئول پیگیری |
| Ticket reference | مرجع تیکت | Signing secret | راز امضا |
| Parent department | بخش بالادست | Limit (max. users, devices) | سقف |

Deliberate choices: «بخش» over «دپارتمان» for department; «مورد پشتیبانی» over «تیکت» for
support case, so that "ticket reference" (مرجع تیکت) stays a distinct term; «کارشناس» for
technician.

Two deliberate exceptions: `common.os` stays `OS` because it heads a 42-pixel column, and
`devices.col_os` is «سیستم‌عامل». «گزارش» and «نسخه‌ی پشتیبان» were chosen over the colloquial
«لاگ» and «بکاپ» for the interface.

## 4. `php artisan lang:check`

```
php artisan lang:check                     fails on drift; lists newer keys missing from optional languages
php artisan lang:check --accept-optional   re-records lang/optional-baseline.php, then checks
```

- Fails when: a required language (`en`, `fa`) lacks a key or has an extra one; a language changed a
  placeholder or the number of plural forms; an optional language dropped a key of the baseline; a
  key is used in code or by the web client but not defined in English; an English key is unused;
  `webclient/src/i18n-en.json` differs from `lang/en/webclient.php`; the baseline file is missing.
- Reports only: keys English has that an optional language lacks (one line per key), and baseline
  entries English no longer has.
- `lang/optional-baseline.php` is generated. Re-record it after an upstream import, after removing
  a key from English, or when an optional language gains translations. The recorded set is the keys
  English and every optional language all have, so nothing an optional language lacks today becomes
  a failure later.

## 5. Product name

No language file names the product (ADR-004). Where a text used to name the upstream product it now
carries the placeholder `:product`, in all 15 languages, on these 16 keys:

`account.two_factor_handled_by_sso`, `common.cortendesk`, `diagnostics.app_version`,
`devices.release_id_unavailable`, `downloads.then_upload_it_here_cortendesk`, `logs.path_unknown_hint`,
`messages.file_type_not_allowed`, `nav.about_copyright`, `nav.about_cortendesk`, `nav.auth_footer`,
`nav.cortendesk_compares_running_version_agai`, `nav.sponsor_cortendesk`, `nav.sponsor_cortendesk_title`,
`settings.base_url_only_cortendesk_appends`, `settings.needs_cortendesk_server_1_1`,
`settings.relay_bandwidth_external`.

No call site passes the name. `App\Support\ProductNameLoader` wraps the translation
loader and replaces `:product` with `config('brand.name')` when a line is loaded, so
every `__('…')` call, in views, Livewire components and the strings injected into the
browser client, receives the finished text. A call may still pass the name itself; it
then arrives after the replacement and changes nothing.

Other placeholders in the same line (`:version`, `:year`, `:author`) are left alone.
Email is separate: `mail.*` uses `:app`, which the mail classes pass as
`config('app.name')`, whose default is the product name.

`ProductNameTest.php` fails on a literal upstream name in any language file, checks that
the loader fills the placeholder, and checks that no console page shows `:product`.

## 6. Fonts and right-to-left layout

`public/assets/fonts/vazirmatn/` holds Vazirmatn 33.003, static WOFF2 weights Regular 400, Medium 500,
SemiBold 600 and Bold 700 (about 50 KB each), and the upstream `OFL.txt` (SIL Open Font License 1.1;
free for commercial use and embedding). Source: `github.com/rastikerdar/vazirmatn`, tag `v33.003`.

```
Vazirmatn-Regular.woff2  e382101336c6eb32cfb31381c027d02d2e0354bad08f6a395d4088beb3db3d91
Vazirmatn-Medium.woff2   3333e31188a2b628db8780ca22fd5aad85bc083ccee9beb8d4d52db18cb98d48
Vazirmatn-SemiBold.woff2 6a39a3c25eb18503cad590527b95bb5d4062b889a7ebbd3f01b0488d239e0499
Vazirmatn-Bold.woff2     836fae7d42d83faa249bc00e0099592be98a1fa260d22d82f269b6091e585627
```

`@font-face` rules for the stylesheet (the design work owns it). The Figtree file shipped by upstream
has Latin glyphs only, so Persian text currently falls back to a system font.

```css
/* Vazirmatn, the Persian UI typeface. Copyright 2015 The Vazirmatn Project Authors
   (https://github.com/rastikerdar/vazirmatn), SIL Open Font License 1.1 (fonts/vazirmatn/OFL.txt). */

@font-face {
    font-family: "Vazirmatn";
    font-style: normal;
    font-weight: 400;
    font-display: swap;
    src: url("../fonts/vazirmatn/Vazirmatn-Regular.woff2") format("woff2");
}

@font-face {
    font-family: "Vazirmatn";
    font-style: normal;
    font-weight: 500;
    font-display: swap;
    src: url("../fonts/vazirmatn/Vazirmatn-Medium.woff2") format("woff2");
}

@font-face {
    font-family: "Vazirmatn";
    font-style: normal;
    font-weight: 600;
    font-display: swap;
    src: url("../fonts/vazirmatn/Vazirmatn-SemiBold.woff2") format("woff2");
}

@font-face {
    font-family: "Vazirmatn";
    font-style: normal;
    font-weight: 700;
    font-display: swap;
    src: url("../fonts/vazirmatn/Vazirmatn-Bold.woff2") format("woff2");
}

/* Persian interface: Vazirmatn first. It carries Latin letters too, so mixed text keeps one voice. */
html[dir="rtl"] {
    --bs-body-font-family: "Vazirmatn", "Figtree", system-ui, -apple-system, "Segoe UI", sans-serif;
    --bs-font-sans-serif: "Vazirmatn", "Figtree", system-ui, -apple-system, "Segoe UI", sans-serif;
}
```

The relative URLs assume the rules live in `public/assets/css/`. Vazirmatn stops at 700: a heavier
request renders as 700. Monospace values (IDs, keys, addresses) keep the monospace stack and need an
isolated left-to-right run (`unicode-bidi: isolate` or `dir="ltr"` on the element).

## 7. Direction

- `App\Support\Locale::direction()` maps `fa`, `ar`, `he`, `ur` (with or without a region) to `rtl`.
- `SetLocale` shares the value as `$direction`. A layout prints it with
  `<html lang="…" dir="{{ $direction }}">`.
- Use logical CSS properties (`margin-inline-start`, `inset-inline-end`, `text-align: start`) so one
  stylesheet serves both directions.
- The browser client's own stylesheets follow the same rule. `webclient/src/ui/logical-properties.test.ts`
  fails on a physical left or right value that carries no `rtl-ignore` marker, so a value that must stay
  physical — a cursor, a safe-area inset, a bar docked at a chosen edge — gets the marker and a reason.
- Keep technical values left-to-right and isolated: device IDs, addresses, URLs, keys, ports.

## 8. Tests

`tests/Feature/MyTel/Localization/`:

- `PersianLocaleTest.php`: the language menu, a Persian browser, switching from the menu, the locale
  on the sign-in page and on a signed-in page, the shared direction, plural forms, validation
  messages, the web client catalog, Persian email.
- `LocaleDirectionTest.php`: the direction helper (Persian, with and without a region, Arabic,
  Hebrew, Urdu, English, unknown, none).
- `PersianCatalogTest.php`: for every file, the same keys in the same order as English, every
  placeholder and plural form, nothing left untranslated beyond a list of acronyms, Persian letters
  and digits, Latin digits only in a list of technical strings.
- `LangCheckRulesTest.php`: the drift rules on small catalogs, the repository catalogs in order, and
  that `--accept-optional` rewrites the baseline without changing it.
- `ProductNameTest.php`: no language file names the upstream product; the translation
  loader fills `:product`; no console page shows the placeholder.
- `ConsoleAuditLabelsTest.php`: the audit filter follows the console language — every action and
  area named in both catalogs, the English names equal to the component's fallbacks, no name left
  for an action that is gone, the filter and the audit page rendered in both languages.
- `tests/Feature/LocaleTest.php`: `lang:check` succeeds.

## 9. Open integration items

- The layouts print `lang` but no `dir`: `layouts/app.blade.php`, `layouts/guest.blade.php`,
  `share.blade.php` and `mail/layout.blade.php` (the browser client page prints it). Until they
  print `dir="{{ $direction }}"`, Persian pages render left-to-right. Three tests in `PersianLocaleTest.php`
  skip themselves until then.
- The browser client page carries the document direction, and its title, its home card and its
  add-to-home-screen manifest take the product name from the console. Its stylesheets place and
  align with logical properties since DEF-006. Checked in a browser engine with the built bundle,
  not in a live session: a session with a remote device, fullscreen and the light theme are still
  unverified.
- The browser client has one label outside its catalog: the frame-rate slider reads `Custom FPS` or
  `Maximum FPS` in every language (`webclient/src/ui/app.ts`).
- The console audit report and the log lines of the browser client carry English of their own
  (names of actions and of components): they are written for the person who reads a log, and
  were not translated.
- The line under the product name in the browser client's top bar is a product text in all fifteen
  catalogs (DEF-020). The parts of the imported program keep their names — the artisan commands, the
  settings, the environment variables, the backup file names and the browser's storage keys — in
  English and with the word of the upstream project; they are listed in the notices.
