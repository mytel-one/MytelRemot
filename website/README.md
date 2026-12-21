# MyTel Remote — website integration package

Work package `wp/website`. State of 2026-12-10, asked again on 2026-12-11: **no release of MyTel Remote is published.** The pages say so, link to the releases page, and promise no download, version, certificate or number. The Persian text follows the English one ([فارسی](#فارسی)).

**Asked again on 2026-12-21:** release `v1.0.2` is published (2026-12-13). The download centre reads the releases of GitHub at run time, so a site with the plugin shows them without a change to the plugin. Nothing of this package was changed for it: the preview was made in the state "no release" and was not made again (that needs the lab below), and the two recommendations of the brand pass of that day are recorded in the private hand-off, not applied: the support link should lead to the contact page of the site (`https://mytel.one/contact/`), and the pages should carry the published e-mail (`info@mytel.one`) and phone number (021-91018746).

## Contents

```
website/
├── README.md                 this guide: English, then Persian
├── CONTRAST.md               every colour pair with its measured ratio
├── wordpress/
│   └── mytel-remote-pages/   the plugin; zip this folder to install it (346 KB)
│       ├── mytel-remote-pages.php
│       ├── uninstall.php
│       ├── readme.txt
│       ├── includes/         nine classes (no dependencies)
│       ├── assets/mytel-remote-pages.css      the one stylesheet (21 KB, unminified)
│       ├── assets/brand/     four SVG files, byte-identical to branding/svg
│       └── languages/        the template and two complete catalogs (.po and .mo)
├── preview/                  the eight pages as static HTML, made by the real plugin
│   ├── index.html, download/, help/, security/, en/…
│   ├── assets/               the stylesheet and the brand files
│   └── screenshots/          16 full-page captures (WebP, under 150 KB each)
└── tools/                    the checks; see "Tools" below
```

## What the plugin does

It serves four pages of the MyTel Remote product on the company site, in Persian and in English, without creating a post:

| Page | Persian | English |
|---|---|---|
| Overview | `/remote/` | `/remote/en/` |
| Download center | `/remote/download/` | `/remote/en/download/` |
| Help and documentation | `/remote/help/` | `/remote/en/help/` |
| Security | `/remote/security/` | `/remote/en/security/` |

- Each address is a real document with its own `<title>`, description, canonical address, Open Graph and Twitter tags, the `hreflang` pair and structured data (`Organization` everywhere, `SoftwareApplication` on the overview, `FAQPage` on the help page). Only facts are in it: no rating, no price, no offer.
- Persian pages are `<html lang="fa-IR" dir="rtl">`, English ones `<html lang="en-US" dir="ltr">`. The heading direction comes from the document, so nothing is mirrored by hand.
- **The download center reads the public GitHub Releases API** of the repository that is set, from the server, without a token. It keeps the answer for fifteen minutes (five after a failure). It shows the latest release with its files, names as they are, grouped by platform only where the file name says the platform. "Latest release" means what it means on GitHub: the newest release that is not a pre-release, however old it is. Only while GitHub has none is the newest pre-release shown, with its label. When there is no release, when GitHub is limiting the requests, when the repository does not exist or when GitHub does not answer, the page says exactly that and links to the releases page. It never shows a file that is not in the answer of GitHub.
- Only the download page waits for GitHub (two requests and eight seconds at most). The other pages read the cached answer and never wait. What they may say depends on that answer: **a stable release** exists (GitHub says so now, or said so before), **pre-releases only** exist (GitHub says so), **there is no release** (only while GitHub answered so), or **nothing is known** (no answer yet, or GitHub did not answer). "There is no release", "there is nothing to install" and "no version is supported" are said in the third case only. The caution for production is said in every case but the first.
- It creates no post, no table, no term, no capability and no REST route; it loads no JavaScript of its own; it writes no file. Uninstalling removes its settings, its cached answer and what it keeps in mind about releases. Deactivating removes its addresses.
- Standalone pages print their own document. The theme, Elementor, other plugins, analytics and cookie banners are **not** loaded on them; the pages have their own header (the brand, the language switch, the product navigation) and footer.

## Install

Requirements: WordPress 6.5 or newer, PHP 8.0 or newer. Nothing else.

**From a zip.** Zip the folder so that `mytel-remote-pages.php` sits at the top level of `mytel-remote-pages/` inside the zip:

```
cd website/wordpress
zip -r mytel-remote-pages.zip mytel-remote-pages -x '*.DS_Store'
```

Then **Plugins > Add New > Upload Plugin**, activate.

**By hand.** Copy `website/wordpress/mytel-remote-pages/` to `wp-content/plugins/` and activate it under **Plugins**.

**After activation, three steps:**

1. **Settings > MyTel Remote**: check the addresses (see "Settings").
2. Open `/remote/download/` once, so that the answer of GitHub is cached. Until then the other pages say "Downloads and release notes are on the download page" and do not claim that there is no release. The caution for production stays until the day a release that is not a pre-release is seen; from then on it does not come back, not with a cold cache and not when GitHub does not answer. It comes back only when GitHub itself says that the repository has no release that is not a pre-release.
3. If `/remote/` answers 404: open **Settings > Permalinks** and save, so that the addresses are rebuilt. The same after the site language is changed: WordPress 7.2 empties the stored addresses when the site language changes, and the next request rebuilds them.

## Addresses

- Persian sits directly under the base address, English under `/remote/en/`. The setting **Default language** trades the two: with English as the default, `/remote/` is English and `/remote/fa/` is Persian.
- Every other spelling is redirected permanently (301) to the one canonical address: `/remote` → `/remote/`, `/remote/fa/` → `/remote/` when Persian is the default, `/remote/download/x/` → 404.
- A query string cannot reach a page: `/?mytel_remote_page=download` is an ordinary front page.
- The base address `remote` can be changed in `wp-config.php`:

```php
define( 'MYTEL_REMOTE_SLUG', 'mytel-remote' ); // then /mytel-remote/ and /mytel-remote/en/
```

After the base address was changed, open **Settings > Permalinks** and save, so that the addresses are rebuilt. Until then the addresses under the old base answer 404, and those under the new one do not exist yet.

## Settings

**Settings > MyTel Remote**, for administrators (`manage_options`). Every address has to be a complete `http` or `https` address; anything else is refused and the previous value is kept.

| Setting | Default | Note |
|---|---|---|
| GitHub repository | `mytel-one/MytelRemot` | owner and name of a public repository; the cached answer belongs to it and is dropped when it changes, and so is what was seen about its stable releases |
| Official service | `https://remot.mytel.one` | |
| Documentation | `https://github.com/mytel-one/MytelRemot` | |
| Installation guide | `https://github.com/mytel-one/MytelRemot/blob/main/docs/INSTALLATION.md` | on the public default branch since 2026-12-10 |
| Security policy | `https://github.com/mytel-one/MytelRemot/blob/main/SECURITY.md` | |
| Known limitations | `https://github.com/mytel-one/MytelRemot/blob/main/docs/KNOWN_LIMITATIONS.md` | |
| License | `https://github.com/mytel-one/MytelRemot/blob/main/LICENSE` | |
| Support | `https://mytel.one` | the home page; the contact page of the site, `https://mytel.one/contact/`, carries the e-mail and the phone (not on these pages today) |
| Default language | Persian | |
| The official service is open to customers | off | while off, the pages say it is not open yet |
| The release packages are code-signed | off | while off, the download page warns that they are not signed |
| Vazirmatn stylesheet (optional) | `https://mytel.one/wp-content/uploads/mytel-fonts/vazirmatn-v33.003/Vazirmatn-local.css?ver=33.003` | the stylesheet the site already serves; empty means the fonts of the system |
| Image for link previews (optional) | empty | landscape, at least 1200 × 630; without it the card has no picture |

Saving the settings forgets the cached answer of GitHub; open the download page once more. When the repository is changed, what was seen about the stable releases of the old one is forgotten as well. The two facts "the service is open" and "the packages are signed" are the only things the plugin cannot know; turn them on only when they are true.

## Embedding in an Elementor page

The four pages also exist as a shortcode, for a page built with the theme:

```
[mytel_remote page="download" lang="fa"]
[mytel_remote page="overview" lang="en" schema="yes"]
```

- `page`: `overview`, `download`, `help` or `security` (anything else falls back to the overview).
- `lang`: `fa` or `en` (anything else falls back to the default language).
- `schema`: `no` (default) or `yes`, which adds the structured data of the page to the body.
- In Elementor: drag a **Shortcode** widget (or an **HTML** widget) into a section and put the shortcode there. The stylesheet is placed in the `<head>` by itself when the shortcode is in the content or in the Elementor data of the page.
- The embedded block is `<div class="mr mr-embed">` with its own dark surface. Give the section the full width and no extra padding or background of its own. The headings drop by one level (the title is an `h2`), because the page around it owns its `h1`.
- One embed per page: the ids inside (`mr-latest`, `mr-not-yet`, …) are used for anchors and for `aria-labelledby`.
- **The rules of the theme with `!important` reach into the block.** The home page of mytel.one carries, in its own style, these three global rules (read on 2026-12-10):

```css
* { font-family: Vazirmatn, Tahoma, Arial, sans-serif !important }
a { font-family: MyTelEstedad158, Vazirmatn, Tahoma, sans-serif !important; letter-spacing: 0 !important }
strong { font-family: MyTelEstedad158, Vazirmatn, sans-serif !important; font-size: 20px !important; font-weight: 750 }
```

  Inside an embedded block they force Vazirmatn on everything (also on code), Estedad on links, and 20 px at weight 750 on every `strong` (the titles of the notices and the emphasized words). The stylesheet of the plugin does not use `!important` and does not fight them. Test the embed on a staging copy; if it has to look exactly like the standalone page, a scoped rule of the page is needed, for example in the custom CSS of that Elementor section.

## Before go-live

1. **Support**: set the address of the real contact page. The default is the home page.
2. **Installation guide**: the default is `docs/INSTALLATION.md` of the repository, public since 2026-12-10 (read: 200). The link is shown on the help page only once a release exists; read the guide again on that day.
3. **Facts with a date** (see "Sources"): read them again on the day. The pages state, among others: no release yet; work in progress toward 1.0.0; the official service is not open; installers are not code-signed; the Persian interface of the client is not checked on devices; security review not started; no acceptance scenarios; pricing not announced. Each of these stops being true at some point, and then the page has to change with it.
4. **Official service** and **code signing**: turn the two switches on only when they are true.
5. **Image for link previews**: a landscape image with a complete address, if the link previews of the messaging apps should show a picture.
6. **Brand files**: the four files in `assets/brand/` are copies of `branding/svg/` of the main branch (public since 2026-12-10): lock-up English, lock-up Persian, product mark, icon. When the brand changes, copy the new files and run `tools/check.php`.
7. **Every external address**: `CHECK_ONLINE=1` asks each of them once (see "Tools"). The addresses of the pages of the plugin itself are not asked: they exist only once it is installed.
8. **Cache and CDN**: the pages are ordinary WordPress answers; the plugin sets no cache header of its own. Purge the cache for `/remote/*` after activation and after every change of the settings, and do not cache `/remote/download/` longer than a few minutes, or the list of releases will lag behind.
9. **Search engines**: the pages are indexable. If the sitemap of the site lists posts only, add the eight addresses by hand.
10. **A native reader** reads the Persian pages once. They were written and checked with rules and tools, not by a second Persian reader.

## Changing the wording

Every sentence goes through the text domain `mytel-remote-pages`. Two ways:

- Edit the catalog of the plugin: `languages/mytel-remote-pages-fa_IR.po` is written by hand; the English catalog repeats the source. Then compile:

```
docker run --rm -v "$PWD:/work" -w /work alpine:3.20 sh -c 'apk add --no-cache bash gettext && bash website/tools/i18n.sh compile'
```

- Or edit the translation in WordPress (for example with a translation plugin) into `wp-content/languages/plugins/`: a catalog that WordPress finds there wins over the bundled one.

After a change of a source string run `i18n.sh all`, translate the new string in the Persian catalog, and run `tools/check.sh`: it fails when a placeholder (`%s`) gets lost in a translation, which is how one lost link was found.

## Tools

They write nothing in the package, except `wp-lab.sh export` (the folder `preview/`) and `preview-check.mjs` (the folder of the screenshots).

| Tool | What it does | Needs |
|---|---|---|
| `tools/check.sh` | syntax of every PHP file, then `check.php` | PHP 8.0+ with dom, mbstring, json; an image is enough |
| `tools/check.php` | the plugin (nothing newer than PHP 8.0, a guard at the top of every file, no dangerous call, the text domain everywhere), the translations without gettext, the preview (every address, one `h1` and one `title`, language and direction, canonical, `hreflang`, structured data, both languages the same page), the assets, the stylesheet, and the structure of this guide (the same code in both halves, each code block of the Persian half in a left-to-right block of its own) | PHP |
| `tools/contrast.py` | 68 colour pairs from the tokens of the stylesheet; with `--design-system` compared with the record of the design system | Python 3.8+ |
| `tools/preview-check.mjs` | opens the eight pages at 360, 768, 1024 and 1440 px in headless Chromium: overflow, console, contrast of every text at rest, hovered and focused, focus ring by keyboard, underline of every link, one `h1`; writes the screenshots | a Playwright installation (none is downloaded) |
| `tools/wp-lab.sh` | a throwaway WordPress in Docker: `up`, `smoke`, `export`, `down` | Docker, curl and python3 |
| `tools/i18n.sh` | `extract`, `english`, `sort`, `compile`, `all` | GNU gettext |

```
# the package, offline
docker run --rm -v "$PWD:/work" -w /work mytel-remote-php-dev:local bash website/tools/check.sh

# the same, and every external address of the preview asked once
docker run --rm -v "$PWD:/work" -w /work mytel-remote-php-dev:local bash -c 'CHECK_ONLINE=1 bash website/tools/check.sh'

# the syntax under PHP 8.0 itself
docker run --rm -v "$PWD:/work" -w /work php:8.0-cli-alpine sh -c \
    'for f in $(find website -name "*.php"); do php -d error_reporting=-1 -l "$f" >/dev/null || exit 1; done'

# the contrast of the tokens, and against the design system
python website/tools/contrast.py --design-system design-system/CONTRAST.md

# the pages in a browser
PLAYWRIGHT_MODULE=file:///path/to/node_modules/playwright/index.mjs \
FONTS=/path/to/the/vazirmatn/woff2/files node website/tools/preview-check.mjs

# a throwaway WordPress: start, test, remove
website/tools/wp-lab.sh up && website/tools/wp-lab.sh smoke && website/tools/wp-lab.sh down

# the shell scripts
docker run --rm -v "$PWD:/mnt:ro" koalaman/shellcheck@sha256:58f379f5dc85dd049c9795f66706745f7cf9c8638f5149f4a5b87c0d42de4149 \
    -x --source-path=SCRIPTDIR website/tools/check.sh website/tools/i18n.sh website/tools/wp-lab.sh
```

On a branch that is behind `main`, `check.php` compares the brand files with `branding/svg` of the checkout. Mount the package of the main checkout for that run:

```
docker run --rm -v "$PWD:/work" -v /path/to/MytelRemote-main/branding/svg:/work/branding/svg:ro \
    -w /work mytel-remote-php-dev:local bash website/tools/check.sh
```

The browser check can be shown to fail: `EXTRA_CSS` adds a style sheet to every page, for example an invisible underline or a weak focus ring, and the matching check reports it.

## What was verified, and how

All of it on 2026-12-10 and 2026-12-11, on the final state of the package. After the last change to the code, the runs of items 1 to 6 and the addresses of item 10 were made again on exactly the committed files, with the same result (the export of the lab and the screenshots reproduced the committed ones byte for byte). The two lints of the skills (items 7 and 8) ran on the files they read.

1. **Syntax.** PHP 8.0.30 (image `php:8.0-cli-alpine`) and PHP 8.5.13 (image `mytel-remote-php-dev:local`), every file with `error_reporting=-1`: 13 files, no error.
2. **The package.** `tools/check.sh`: 1481 checks, 0 failed (1488 with `CHECK_ONLINE=1`). It is not a formality: while it was written it found two real defects of the package, which are fixed (a lost placeholder in a Persian sentence, and a preview page written with a cold cache), and later the displaced code fences of the Persian half of this guide.
3. **A real WordPress.** `tools/wp-lab.sh`: WordPress 7.2 (image `wordpress@sha256:cad5666ec7ba…`, PHP 8.3.37, Apache 2.4.71), WordPress 6.6.2 (`wordpress@sha256:04be81de8538…`, PHP 8.3.13) and WordPress 6.5.5 (`wordpress@sha256:a9ea04325159…`, PHP 8.3.9), the oldest version the plugin declares, each with MariaDB 10.6.28 (`mariadb@sha256:75079c0fb968…`), bound to 127.0.0.1 only, removed afterwards.
   - `lab-unit.php` through WP-CLI: **573 checks** on the pure functions (the calendars, the sizes, the digits, the settings, the markup, and what a page may say about releases). GitHub is answered there by the filter that WordPress has for every outgoing request, so the real code runs: which requests it makes, in which order, what it shows and what it keeps when the ten newest releases are pre-releases, when GitHub has no other release, and when the second request fails; and two requests that overlap, one of them still running when the repository is changed.
   - `wp-lab.sh smoke`: **431 checks** in 25 steps, with the same result on each of the five combinations below. Activation on a clean site registers the four addresses; the eight addresses answer 200 with the right language and direction, one title, one `h1`, the canonical address, the `hreflang` pair and structured data that parses; the same in a site whose own language is Persian; the download page in every state (no release, a pre-release, a stable release, repository not found, network down, and whatever the live API of GitHub answered at that moment: "No release has been published yet"), the releases being synthetic fixtures that exist nowhere; the other pages with no cached answer (no claim that there is no release, the caution stays), with a pre-release only (the caution stays), with a stable release (the caution goes), and with a cold cache after a stable release was seen (it does not come back); ten pre-releases and a stable release older than all of them (GitHub is asked for its latest release too, and the page shows that one and says nothing about pre-releases); ten pre-releases and no other release (GitHub is asked as well, and the caution stays); one request whenever the first says all; a request about the repository that was left behind, which finishes after the administrator chose another one and a page of that one was answered (two web requests that really overlap: the late answer changes nothing of the new repository); an answer that arrives late about a repository that is no longer set; a catalog that WordPress keeps for the language of the site; dates in both calendars; the other default language; the settings page for an administrator and for nobody else; the shortcode in the content and in Elementor data; another base address (and an address under the base that was left behind is a 404 until the addresses are rebuilt); redirects, 404, a query string that reaches nothing; deactivation and uninstall (one row per repository is removed too); and `debug.log` stays empty.
   - **The same with PHP 8.0.30**: WordPress 7.2 on a throwaway image (the WordPress of `wordpress:latest` on the base of `wordpress:php8.0-apache`), and WordPress 6.5.5 the same way: again **573 unit checks and 431 checks passed** on each, `debug.log` empty. The images were removed afterwards. The official image `wordpress:php8.0-apache` carries WordPress 6.4.1 and refuses to activate the plugin, as intended: it is older than the declared minimum.
   - **The catalog check was shown to fail.** With the catalog loader of the first candidate of this package, WordPress 6.5.5 and 6.6.2 show the Persian page in English as soon as WordPress keeps a catalog for the language of the site; with the loader as it is now, the page is Persian.
4. **A browser.** `tools/preview-check.mjs` with Playwright 1.65.2 and Chromium 159.0.8154.6, the eight pages at 360, 768, 1024 and 1440 px, with the Vazirmatn files of the repository: **32 of 32 pass**. No sideways scrolling, no console error, no failed request, one `h1`, no heading level skipped, no link without a name, every link painted with its underline, every text at 4.5:1 or more at rest and hovered, and a focus ring of 2 px with 3:1 on every element the keyboard reaches. The 16 screenshots in `preview/screenshots/` come from the same run.
5. **Contrast from the tokens.** `tools/contrast.py`: 68 pairs, 57 required, none below its threshold; 17 pairs have a namesake in `design-system/CONTRAST.md` with the same minimum and ratio, which shows that the palette of the design system is used unchanged. The record is `CONTRAST.md`.
6. **ShellCheck** v0.12.0 (the image pinned by digest, as `scripts/ci/shellcheck.sh` does): three scripts, no finding. It found one real defect on the way (a cleanup that could never run, because a shell function was passed to `xargs`), which is fixed and now tested.
7. **The RTL detector** of the `rtl-design` skill on the stylesheet and the eight pages: 0 errors, 5 warnings, each read (the `dir="ltr"` of the four English documents, and Latin digits inside structured data).
8. **The Persian catalog** through the lint of the `persian-writing` skill: 239 strings, no Arabic letter, no Arabic-Indic digit, no dash; 13 findings, each read (placeholders such as `%s` at the start of a sentence, and version numbers that stay Latin).
9. **Every check was shown to fail** before it was trusted. With `EXTRA_CSS`, which the browser tool injects for that purpose only: an underline made transparent (32 of 32 pages fail), a text made as dark as its surface (32 of 32), the focus ring removed (32 of 32), a ring in a colour too close to the surface (8 of 8: the overview pages, the ones with a primary button), a primary button that takes a colour too close to its surface when hovered (8 of 8), a box inside a link transformed (32 of 32), a footer wider than a phone (24 of 32: at 1440 px it fits). The same check had reported the transformed boxes of the first stylesheet, which is why nothing inside a link is transformed now. With a damaged copy of the stylesheet, `tools/contrast.py` exits with 1 for: a token below its threshold, a focus colour too weak, a token that no pair measures, a literal colour outside the token block, a token that is defined but never used. In the lab, the two scenarios of the second review were run against the plugin of the previous candidate: with ten pre-releases and a stable release older than all of them it asks GitHub once and says "Pre-release only"; and after the two overlapping requests the caution is back on the overview of the new repository, while what it keeps in mind holds the old repository (or nothing, when the late answer said that there is no release).
10. **Public pages, read only.** The home page of mytel.one (200) and its Vazirmatn stylesheet (200, nine faces from 100 to 900, `font-display: swap`), which is the default of the setting; and on GitHub the pages of `docs/INSTALLATION.md`, `docs/KNOWN_LIMITATIONS.md`, `SECURITY.md`, `LICENSE` and the releases (each 200). With `CHECK_ONLINE=1`, every one of the 7 external addresses of the preview answered 200; the 8 addresses of the pages of the plugin are not asked, because they exist only once it is installed.

Several defects are worth knowing about, because no screenshot showed them:

- The rule `.mr a` outranked the rules of the buttons and of the skip link, so the primary button and the skip link painted light-blue text on orange: **1.13:1**. The static table passed, because it measures the tokens, not the cascade. The check in the browser found it; the selectors of the controls now name the link.
- The sentence "there is nothing to install, and it should not be used in production" depended on the cached answer of GitHub: with a cold cache, or when GitHub did not answer, the warning disappeared from the overview. Only the claim about downloads needs the answer of GitHub now; the caution stays until a stable release was seen.
- The security page said "No version is published yet" whenever nothing was cached, also after releases existed. "There is no release" is said now only while the cached answer of GitHub says so; with no answer the page states the policy and claims nothing.
- A pre-release removed the caution: any release counted as "published". A pre-release is listed with its label and keeps the caution; only a release that is not a pre-release makes it go, and that is kept in mind beyond the cache.
- A stable release older than the ten newest pre-releases was not found: ten was all the plugin asked for, so the pages said "pre-release only" although a stable release existed. When none of the ten newest is a plain release, the plugin now asks GitHub for its own "latest release", however old it is.
- A newer pre-release was shown as the "latest release", above a stable one that sat further down the list, while the pages said that stable support had started. The newest release that is not a pre-release is shown now, as GitHub names it; a pre-release only while there is none.
- What was seen about a stable release was kept in one row for every repository. A request about a repository that had been left behind could overwrite or delete it when it finished late, and the caution came back on the pages of the new repository. Each repository has a row of its own now, each row carries the moment its request started, and an answer to a request that started earlier is ignored.
- Four lines of the English half of this guide lost their beginning while the guide was being edited: a bullet, a step, the first cells of a row in the table of tools, and the end of an item of the list above. They are restored. The Persian half was not affected, and `tools/check.php` compares only the code of the two halves, so no tool could see it: it was found by reading the diff against an older commit.
- After the base address was changed in `wp-config.php`, an address under the base that was left behind showed the home page of the site with the status 200, until the addresses were rebuilt: the stored addresses still led to the plugin, and the plugin stood back. It is a 404 now (`Plugin::refuse_an_old_address`). The lab ran into it by chance: the web server kept the `wp-config.php` it had compiled for two seconds, answered the home page to a request two seconds after the change, and the smoke stopped without a word. The lab now waits after a change of `wp-config.php`, and says what it got when a page names no state.
- The cached answer was not tied to its repository: an answer that arrived late could show the downloads of a repository that was no longer set. The answer now carries its repository and counts for nothing when another one is set.
- On WordPress 6.5 and 6.6 the Persian pages fell back to English as soon as WordPress kept a catalog for the language of the site, because `load_plugin_textdomain()` there returns before it registers the folder of the plugin. The pages now load their catalogs by file.
- In the Persian half of this guide three code fences were displaced, so that a `<div>` stood inside the PHP a reader was meant to copy. `tools/check.sh` now compares the code of both halves and checks every fence.

## What was not verified

- **The live site.** Nothing was installed on mytel.one and no access was asked for.
- **Embedding in a real Elementor page**, with the real theme and its global `!important` rules. The embed was tested in the lab only (the shortcode in the content and in `_elementor_data`, with the default theme).
- **Other browsers and real devices**: Chromium headless only. No Safari, no Firefox, no phone, no screen reader.
- **A real release.** No release exists; the states with a release were tested with synthetic fixtures only. The first real release is the first real test of the download list, and the first pre-release is the first real test of the caution that stays. The second request, for the latest release of GitHub, was answered from a plan in the lab only; the real API has no release to name yet.
- **The limit of eight seconds was not measured against a slow network.** It is the timeout the plugin hands to each request, and the second request gets only the whole seconds that remain of the eight. With cURL, which the official image has, WordPress turns that timeout into the time limit of the whole request (read in the source of its HTTP layer in the lab); with another transport it is not known to mean the same. In the lab GitHub is answered from a plan, and the live call took under a second.
- **Two answers about one repository that are kept within the same millisecond** can still land in the wrong order. The row carries the moment its request started, to the microsecond, which orders every pair that starts further apart. It was not reproduced; it lasts until the next answer of GitHub.
- **The cache and the CDN** of the site in front of `/remote/`.
- **The server-side call to GitHub from the real server** (a firewall or a security plugin may block it; the page would then say that the list could not be loaded).
- **WordPress 6.7 to 7.1** were not started on any PHP. What ran is WordPress 6.5.5, 6.6.2 and 7.2 with PHP 8.3, and 6.5.5 and 7.2 with PHP 8.0 (see above).
- **A second Persian reader.** The Persian text follows the glossary of the project and passed the tools; it was not proofread by a native reader.
- **The address of the official service** was not opened; the default state of the pages does not link to it.
- **The REST API of mytel.one** answered 502 on the day; the package does not use it.
- **An approval that counts.** The package is on the default branch since 2026-12-11, and its checks were run again on the merged tree with the same result. That is the check of the one who merged it, not a review by a second party. The review gate of this machine works in its provisional mode: it records a review as advice and creates no authoritative approval. Whether a GPT review ran is written in the hand-over, not here.

## Decisions

Made alone, as the brief allowed; each one is the safest choice that was in reach.

1. **Standalone pages are the default; the shortcode is the second way.** A page that prints its own document cannot be broken by the theme, and the theme could not be tested. The embed exists for a page built with Elementor.
2. **Persian under the bare address, English under `/remote/en/`**, with a setting that trades the two. The site is Persian-first.
3. **Addresses by rewrite rules, pages matched by path.** No post is created; a query string cannot reach a page.
4. **Dark theme only.** The brand publishes a dark site; the pages carry their own dark surface, also when embedded.
5. **Vazirmatn through the stylesheet the site already serves.** No font file is bundled, nothing is fetched from a third party; an empty setting means the fonts of the system.
6. **The preview is made by the real plugin** in the lab (`wp-lab.sh export`), in the state "no release", with the addresses rewritten to `https://mytel.one`. It is not a hand-written mock.
7. **Only the download page waits for GitHub.** A slow or failing GitHub must not slow the overview.
8. **Nothing is claimed that GitHub did not answer.** "There is no release" is said only while the cached answer of GitHub says so; with no answer the pages stay neutral and keep the caution for production.
9. **Brand files are copies of `branding/svg`**, not drawn again. They are the artwork of the MyTel.one brand, not covered by the AGPL of the code (`branding/LICENSES.md`).
10. **The Persian date is the Jalali calendar**, with Persian digits and Persian separators, from an algorithm of the public domain (Borkowski; the reference implementation `jalaali-js` is MIT). Sizes in Persian are «مگابایت» and «کیلوبایت»; platform names and file names stay as they are.
11. **No JavaScript, no REST route, no filter of the plugin's own.** What has to be changed is a setting or a translation.
12. **One stylesheet with logical properties only**, from 360 px, with a focus ring that is never removed, `prefers-reduced-motion` and print styles. `CONTRAST.md` holds the measurements.
13. **External links carry an arrow that is drawn twice**, once per direction, instead of mirrored with a transform. One capture once showed short Persian links without their underline; it was never reproduced, not even with the old code, so the cause is unknown. The browser check now measures the underline of every link.
14. **A pre-release is shown only while there is no other release.** It then appears on the download page with its label and the caution for production. When a release that is not a pre-release exists, that one is the "latest release", as GitHub names it, and the caution goes. What was seen is kept in mind beyond the cache: a cold cache or a failure of GitHub does not bring the caution back. It comes back only when GitHub itself says that the repository has no such release, or no release at all.
15. **The pages load their catalogs by file, not through the registry of WordPress.** On WordPress 6.5 and 6.6 `load_plugin_textdomain()` returns before it registers the folder of the plugin when WordPress keeps a catalog for the language of the site.
16. **A second request, only when it is needed.** When none of the ten newest releases is a plain release, the plugin asks GitHub for its latest release: two requests and eight seconds at most altogether, and one request whenever the first says all. Without it, a stable release older than ten pre-releases made the pages say "pre-release only". When that second request fails, the answer of the list stands and nothing is claimed either way.
17. **Each repository has a row of its own for what was seen.** Requests overlap, and WordPress serves a request the settings it started with. A request therefore keeps what it saw under the repository it asked about, never under the one that is set by the time the answer arrives. A request that is still running when the repository is changed finishes for the old one and can fill its row again; it touches nothing of the new one.

## Sources

Every statement of the pages comes from one of these. They were read on 2026-12-10, except for the second row of the table, which was read a day later.

| Fact on the pages | Source |
|---|---|
| No release published | the public API of GitHub Releases, on the day; asked again on 2026-12-11: still none |
| Which release is "the latest" one, and that the list of releases has pages | the documentation of the REST API of GitHub ("Get the latest release": the most recent release that is neither a pre-release nor a draft, 404 when there is none; "List releases": paginated), read on 2026-12-11 |
| What the product is, its three parts, the two editions of the client | the README of the repository, `docs/` of the main branch |
| What is not done yet, and the date of it | `docs/KNOWN_LIMITATIONS.md` |
| How to report a vulnerability, which versions are supported | `SECURITY.md` |
| The license of the source | `LICENSE` |
| The installation, the ports, the steps | `docs/INSTALLATION.md` (on the public default branch since 2026-12-10) |
| The colours, the spacing, the type scale | `design-system/tokens.css`, `design-system/CONTRAST.md` |
| The wording of the Persian terms | `docs/LOCALIZATION.md` (the glossary of the project) |
| The address of the Vazirmatn files | the source of the home page of mytel.one |

The facts that were not taken from a document: the address of the official service and the fact that it is not open yet (a setting, off by default), and whether the packages are signed (a setting, off by default).

---

<div dir="rtl">

# فارسی

بستهٔ کاری `wp/website`. وضعیت در ۱۹ آذر ۱۴۰۵ (۲۰۲۶-۱۲-۱۰)، که روز بعد هم پرسیده شد و همان بود: **هیچ نسخه‌ای از مای‌تل ریموت منتشر نشده است.** صفحه‌ها همین را می‌گویند، به صفحهٔ انتشارها لینک می‌دهند و هیچ دانلود، نسخه، گواهی یا عددی را وعده نمی‌دهند.

**بار دیگر در ۳۰ آذر ۱۴۰۵ (۲۰۲۶-۱۲-۲۱) پرسیده شد:** نسخه‌ی `v1.0.2` در ۲۲ آذر ۱۴۰۵ (۲۰۲۶-۱۲-۱۳) منتشر شده است. مرکز دانلود در زمان اجرا انتشارهای گیتهاب را می‌خواند؛ پس سایتی که این افزونه را دارد، آن‌ها را بدون تغییرِ افزونه نشان می‌دهد. از این بسته برای آن چیزی تغییر نکرد: پیش‌نمایش در وضعیت «بدون نسخه» ساخته شده و دوباره ساخته نشد (کارِ آزمایشگاه در پایین همین صفحه است)، و دو پیشنهادِ گذرِ برندِ همان روز در یادداشتِ تحویلِ خصوصی ثبت شده است، نه اعمال شده: پیوند پشتیبانی باید به صفحه‌ی تماس سایت (`https://mytel.one/contact/`) برود، و صفحه‌ها باید ایمیل منتشرشده (`info@mytel.one`) و شماره‌ی تلفن (<span dir="ltr">021-91018746</span>) را داشته باشند.

## محتویات

<div dir="ltr">

```
website/
├── README.md                 همین راهنما؛ انگلیسی و فارسی
├── CONTRAST.md               نسبت‌های کنتراست هر جفت رنگ، اندازه‌گیری‌شده
├── wordpress/
│   └── mytel-remote-pages/   افزونه؛ برای نصب از همین پوشه فایل فشرده بسازید (۳۴۶ کیلوبایت)
│       ├── mytel-remote-pages.php
│       ├── uninstall.php
│       ├── readme.txt
│       ├── includes/         نُه کلاس، بدون هیچ وابستگی
│       ├── assets/mytel-remote-pages.css      تنها شیوه‌نامه (۲۱ کیلوبایت، بدون فشرده‌سازی)
│       ├── assets/brand/     چهار فایل SVG، عین فایل‌های پوشهٔ branding/svg
│       └── languages/        قالب و دو فهرست کامل ترجمه (با پسوندهای po و mo)
├── preview/                  هشت صفحه به‌صورت HTML ایستا، ساخته‌شده با خودِ افزونه
│   ├── index.html، download/، help/، security/، en/…
│   ├── assets/               شیوه‌نامه و فایل‌های نشان
│   └── screenshots/          شانزده تصویر تمام‌صفحه (با پسوند webp، هر کدام زیر ۱۵۰ کیلوبایت)
└── tools/                    ابزارهای بررسی؛ بخش «ابزارها» را ببینید
```

</div>


## افزونه چه می‌کند

چهار صفحهٔ محصول مای‌تل ریموت را روی وب‌سایت شرکت، به فارسی و انگلیسی، بدون ساختن هیچ نوشته‌ای نمایش می‌دهد:

| صفحه | فارسی | انگلیسی |
|---|---|---|
| معرفی | `/remote/` | `/remote/en/` |
| مرکز دانلود | `/remote/download/` | `/remote/en/download/` |
| راهنما و مستندات | `/remote/help/` | `/remote/en/help/` |
| امنیت | `/remote/security/` | `/remote/en/security/` |

- هر نشانی یک سند واقعی است با تیتر، توضیح کوتاه، نشانی یکتا، برچسب‌های Open Graph و Twitter، جفت `hreflang` و دادهٔ ساخت‌یافته (در همهٔ صفحه‌ها `Organization`، در صفحهٔ معرفی `SoftwareApplication` و در صفحهٔ راهنما `FAQPage`). در آن فقط واقعیت هست: هیچ امتیاز، قیمت یا پیشنهادی نیست.
- صفحهٔ فارسی با `<html lang="fa-IR" dir="rtl">` و صفحهٔ انگلیسی با `<html lang="en-US" dir="ltr">` ساخته می‌شود. جهت از خودِ سند می‌آید و چیزی با دست آینه نمی‌شود.
- **مرکز دانلود از سمت سرور، بدون توکن، فهرست انتشارهای عمومی گیت‌هاب را می‌خواند.** پاسخ را پانزده دقیقه نگه می‌دارد (پنج دقیقه پس از یک شکست). آخرین انتشار را با فایل‌هایش نشان می‌دهد؛ نام فایل‌ها همان است که هست و فقط وقتی نام فایل، سکو را می‌گوید، فایل‌ها بر اساس سکو گروه می‌شوند. «آخرین انتشار» همان معنایی را دارد که در خودِ گیت‌هاب دارد: تازه‌ترین انتشاری که پیش‌انتشار نیست، هرقدر هم که کهن باشد. فقط تا وقتی گیت‌هاب چنین انتشاری ندارد، تازه‌ترین پیش‌انتشار با برچسبش نشان داده می‌شود. وقتی نسخه‌ای نیست، وقتی گیت‌هاب درخواست‌ها را محدود کرده، وقتی مخزن وجود ندارد یا وقتی گیت‌هاب پاسخ نمی‌دهد، صفحه دقیقاً همین را می‌گوید و به صفحهٔ انتشارها لینک می‌دهد. هیچ فایلی که در پاسخ گیت‌هاب نباشد نمایش داده نمی‌شود.
- فقط صفحهٔ دانلود منتظر گیت‌هاب می‌ماند (حداکثر دو درخواست و هشت ثانیه). بقیهٔ صفحه‌ها پاسخ نگه‌داشته‌شده را می‌خوانند و هرگز منتظر نمی‌مانند. آنچه می‌توانند بگویند به همان پاسخ بستگی دارد: **نسخهٔ پایدار** وجود دارد (گیت‌هاب حالا همین را می‌گوید، یا پیش‌تر گفته بود)، **فقط پیش‌انتشار** وجود دارد (گیت‌هاب همین را می‌گوید)، **هیچ نسخه‌ای نیست** (فقط تا وقتی گیت‌هاب خودش این را گفته)، یا **چیزی دانسته نیست** (هنوز پاسخی نیست، یا گیت‌هاب پاسخ نداد). «هیچ نسخه‌ای نیست»، «چیزی برای نصب نیست» و «هیچ نسخه‌ای پشتیبانی نمی‌شود» فقط در حالت سوم گفته می‌شود. هشدار محیط تولیدی در هر حالت جز حالت نخست گفته می‌شود.
- هیچ نوشته، جدول، دسته، دسترسی یا مسیر REST نمی‌سازد؛ هیچ جاوااسکریپتی بارگیری نمی‌کند؛ هیچ فایلی نمی‌نویسد. حذف افزونه، تنظیمات، پاسخِ نگه‌داشته‌شده و آنچه از انتشارها به یاد دارد را پاک می‌کند. غیرفعال‌کردن، نشانی‌ها را برمی‌دارد.
- صفحه‌های مستقل، سند خودشان را چاپ می‌کنند. قالب، المنتور، افزونه‌های دیگر، آمارگیر و بنر کوکی روی آن‌ها **بارگیری نمی‌شوند**؛ هر صفحه سربرگ (نشان، تغییر زبان، ناوبری محصول) و پانویس خودش را دارد.

## نصب

نیازمندی‌ها: وردپرس ۶٫۵ یا تازه‌تر، PHP نسخهٔ ۸٫۰ یا تازه‌تر. هیچ چیز دیگر.

**با فایل فشرده.** از پوشه‌ طوری فایل فشرده بسازید که `mytel-remote-pages.php` در سطح اول پوشهٔ `mytel-remote-pages/` باشد:

<div dir="ltr">

```
cd website/wordpress
zip -r mytel-remote-pages.zip mytel-remote-pages -x '*.DS_Store'
```

</div>


سپس **افزونه‌ها > افزودن > بارگذاری افزونه** و فعال‌سازی.

**با دست.** پوشهٔ `website/wordpress/mytel-remote-pages/` را به `wp-content/plugins/` کپی کنید و زیر **افزونه‌ها** فعالش کنید.

**پس از فعال‌سازی، سه گام:**

۱. **تنظیمات > MyTel Remote**: نشانی‌ها را بررسی کنید (بخش «تنظیمات»).
۲. یک بار `/remote/download/` را باز کنید تا پاسخ گیت‌هاب نگه داشته شود. تا آن وقت بقیهٔ صفحه‌ها می‌گویند «دانلودها و یادداشت‌های انتشار در صفحهٔ دانلود هستند» و ادعای «نسخه‌ای نیست» ندارند. هشدار محیط تولیدی تا روزی می‌ماند که انتشارِ غیر از پیش‌انتشار دیده شود؛ از آن پس برنمی‌گردد، نه با کشِ خالی و نه وقتی گیت‌هاب پاسخ نمی‌دهد. فقط وقتی برمی‌گردد که خودِ گیت‌هاب بگوید مخزن هیچ انتشاری که پیش‌انتشار نباشد ندارد.
۳. اگر `/remote/` با خطای ۴۰۴ پاسخ داد: **تنظیمات > پیوندهای یکتا** را باز کنید و ذخیره کنید تا نشانی‌ها دوباره ساخته شوند. همین کار را پس از تغییر زبان سایت هم بکنید: وردپرس ۷٫۲ با تغییر زبان سایت، نشانی‌های ذخیره‌شده را خالی می‌کند و درخواست بعدی آن‌ها را دوباره می‌سازد.

## نشانی‌ها

- فارسی مستقیماً زیر نشانیِ پایه می‌نشیند و انگلیسی زیر `/remote/en/`. با تنظیم **زبان پیش‌فرض** این دو جابه‌جا می‌شوند: با انگلیسی به‌عنوان پیش‌فرض، `/remote/` انگلیسی و `/remote/fa/` فارسی است.
- هر املای دیگری برای همیشه (۳۰۱) به نشانی یکتا می‌رود: `/remote` به `/remote/`، `/remote/fa/` به `/remote/` وقتی فارسی پیش‌فرض است، و `/remote/download/x/` خطای ۴۰۴ می‌دهد.
- رشتهٔ پرس‌وجو به هیچ صفحه‌ای نمی‌رسد: `/?mytel_remote_page=download` صفحهٔ اصلی معمولی است.
- نشانی پایه را می‌توان در `wp-config.php` عوض کرد:

<div dir="ltr">

```php
define( 'MYTEL_REMOTE_SLUG', 'mytel-remote' ); // از این پس /mytel-remote/ و /mytel-remote/en/
```

</div>

پس از تغییر نشانی پایه، **تنظیمات > پیوندهای یکتا** را باز کنید و ذخیره کنید تا نشانی‌ها دوباره ساخته شوند. تا آن وقت نشانی‌های زیر نشانی پایهٔ قبلی خطای ۴۰۴ می‌دهند و نشانی‌های زیر نشانی تازه هنوز وجود ندارند.

## تنظیمات

**تنظیمات > MyTel Remote**، فقط برای مدیران. هر نشانی باید یک نشانی کامل با `http` یا `https` باشد؛ هر چیز دیگری رد می‌شود و مقدار قبلی می‌ماند.

| تنظیم | مقدار پیش‌فرض | توضیح |
|---|---|---|
| مخزن GitHub | `mytel-one/MytelRemot` | مالک و نام یک مخزن عمومی؛ پاسخ نگه‌داشته‌شده از آنِ آن است و با تغییرش کنار گذاشته می‌شود، و همین‌طور آنچه از انتشارهای پایدارش دیده شده |
| سرویس رسمی | `https://remot.mytel.one` | |
| مستندات | `https://github.com/mytel-one/MytelRemot` | |
| راهنمای نصب | `https://github.com/mytel-one/MytelRemot/blob/main/docs/INSTALLATION.md` | از امروز روی شاخهٔ عمومیِ پیش‌فرض هست |
| خط‌مشی امنیت | `https://github.com/mytel-one/MytelRemot/blob/main/SECURITY.md` | |
| محدودیت‌های شناخته‌شده | `https://github.com/mytel-one/MytelRemot/blob/main/docs/KNOWN_LIMITATIONS.md` | |
| مجوز | `https://github.com/mytel-one/MytelRemot/blob/main/LICENSE` | |
| پشتیبانی | `https://mytel.one` | صفحه‌ی اصلی؛ صفحه‌ی تماس سایت، `https://mytel.one/contact/`، ایمیل و شماره‌ی تلفن را دارد (امروز روی این صفحه‌ها نیست) |
| زبان پیش‌فرض | فارسی | |
| سرویس رسمی برای مشتریان باز است | خاموش | تا خاموش است، صفحه‌ها می‌گویند هنوز باز نشده |
| بسته‌های انتشار امضای دیجیتال دارند | خاموش | تا خاموش است، صفحهٔ دانلود هشدار می‌دهد که امضا ندارند |
| شیوه‌نامهٔ وزیرمتن (اختیاری) | `https://mytel.one/wp-content/uploads/mytel-fonts/vazirmatn-v33.003/Vazirmatn-local.css?ver=33.003` | همان شیوه‌نامه‌ای که سایت همین حالا سرو می‌کند؛ خالی یعنی قلم‌های سیستم |
| تصویر پیش‌نمایش لینک (اختیاری) | خالی | افقی، دست‌کم ۱۲۰۰ در ۶۳۰ پیکسل؛ بدون آن کارت تصویر ندارد |

ذخیرهٔ تنظیمات، پاسخ نگه‌داشته‌شدهٔ گیت‌هاب را پاک می‌کند؛ یک بار دیگر صفحهٔ دانلود را باز کنید. با تغییر مخزن، آنچه از انتشارهای پایدارِ مخزن قبلی دیده شده بود هم فراموش می‌شود. دو واقعیت «سرویس باز است» و «بسته‌ها امضا دارند» تنها چیزهایی هستند که افزونه نمی‌تواند خودش بفهمد؛ فقط وقتی درست است روشنشان کنید.

## جای‌گذاری در یک صفحهٔ المنتور

هر چهار صفحه به‌شکل شورت‌کد هم هستند، برای صفحه‌ای که با قالب ساخته می‌شود:

<div dir="ltr">

```
[mytel_remote page="download" lang="fa"]
[mytel_remote page="overview" lang="en" schema="yes"]
```

</div>

- صفحه با `page`: یکی از `overview`، `download`، `help` یا `security` (هر چیز دیگری به صفحهٔ معرفی می‌رود).
- زبان با `lang`: `fa` یا `en` (هر چیز دیگری به زبان پیش‌فرض می‌رود).
- دادهٔ ساخت‌یافته با `schema`: `no` (پیش‌فرض) یا `yes`؛ با `yes` دادهٔ ساخت‌یافتهٔ همان صفحه به متن صفحه اضافه می‌شود.
- در المنتور: یک ابزارک **Shortcode** (یا **HTML**) را داخل یک سکشن بگذارید و شورت‌کد را در آن بنویسید. شیوه‌نامه خودش در `<head>` قرار می‌گیرد، وقتی شورت‌کد در محتوا یا در دادهٔ المنتور صفحه باشد.
- بلوک جای‌گذاری‌شده `<div class="mr mr-embed">` است با سطح تیرهٔ خودش. سکشن را تمام‌عرض بگیرید و نه پس‌زمینهٔ اضافه و نه فاصلهٔ درونی اضافه برایش بگذارید. سطح تیترها یکی پایین می‌آید (تیتر صفحه یک `h2` است)، چون صفحهٔ میزبان `h1` خودش را دارد.
- در هر صفحه فقط یک بلوک: شناسه‌های داخل بلوک (`mr-latest`، `mr-not-yet` و…) برای لنگر و `aria-labelledby` به کار می‌روند.
- **قاعده‌های قالب با `!important` به داخل بلوک می‌رسند.** صفحهٔ اصلی mytel.one این سه قاعدهٔ سراسری را در شیوه‌نامهٔ خودش دارد (خوانده‌شده در همین روز):

<div dir="ltr">

```css
* { font-family: Vazirmatn, Tahoma, Arial, sans-serif !important }
a { font-family: MyTelEstedad158, Vazirmatn, Tahoma, sans-serif !important; letter-spacing: 0 !important }
strong { font-family: MyTelEstedad158, Vazirmatn, sans-serif !important; font-size: 20px !important; font-weight: 750 }
```

</div>


  این قاعده‌ها داخل بلوک، وزیرمتن را روی همه‌چیز (حتی کد) تحمیل می‌کنند، اُستد را روی لینک‌ها، و اندازهٔ ۲۰ پیکسل با وزن ۷۵۰ را روی هر `strong` (تیتر اعلام‌ها و واژه‌های تأکیدشده). شیوه‌نامهٔ افزونه از `!important` استفاده نمی‌کند و با آن‌ها نمی‌جنگد. جای‌گذاری را روی یک نسخهٔ آزمایشی بیازمایید؛ اگر دقیقاً باید مثل صفحهٔ مستقل باشد، یک قاعدهٔ محدود به همان صفحه لازم است، برای نمونه در CSS سفارشی همان سکشن المنتور.

## پیش از راه‌اندازی

۱. **پشتیبانی**: نشانی صفحهٔ تماس واقعی را بگذارید. مقدار پیش‌فرض صفحهٔ اصلی است.
۲. **راهنمای نصب**: مقدار پیش‌فرض، سند `docs/INSTALLATION.md` مخزن است که از امروز روی شاخهٔ عمومیِ پیش‌فرض هست (خوانده شد: کد ۲۰۰). این لینک در صفحهٔ راهنما فقط وقتی نمایش داده می‌شود که نسخه‌ای منتشر شده باشد؛ روزِ انتشار آن را دوباره بخوانید.
۳. **واقعیت‌های تاریخ‌دار** (بخش «سرچشمهٔ واقعیت‌ها»): روزِ راه‌اندازی دوباره بخوانیدشان. صفحه‌ها از این‌ها می‌گویند: هنوز نسخه‌ای نیست؛ کار تا نسخهٔ ۱٫۰٫۰ ادامه دارد؛ سرویس رسمی باز نشده؛ نصب‌کننده‌ها امضای دیجیتال ندارند؛ رابط فارسی کلاینت روی دستگاه بررسی نشده؛ بازبینی امنیتی آغاز نشده؛ سناریوی پذیرش‌نامه نیست؛ قیمت اعلام نشده. هر کدام روزی درست بودنش تمام می‌شود و صفحه باید با آن تغییر کند.
۴. **سرویس رسمی** و **امضای دیجیتال**: فقط وقتی درست است روشنشان کنید.
۵. **تصویر پیش‌نمایش لینک**: یک تصویر افقی با نشانی کامل، اگر پیش‌نمایش لینک در پیام‌رسان‌ها تصویر داشته باشد.
۶. **فایل‌های نشان**: چهار فایلِ `assets/brand/` رونوشت فایل‌های `branding/svg/` روی شاخهٔ اصلی‌اند (نشانِ ترکیبیِ انگلیسی، نشانِ ترکیبیِ فارسی، نشان محصول، آیکون؛ از امروز روی شاخهٔ عمومی هست). اگر نشان تغییر کرد، فایل‌های تازه را کپی کنید و `tools/check.php` را اجرا کنید.
۷. **همهٔ نشانی‌های بیرونی**: با `CHECK_ONLINE=1` هر کدام یک بار پرسیده می‌شود (بخش «ابزارها»). نشانی‌های خودِ صفحه‌های افزونه پرسیده نمی‌شوند، چون فقط پس از نصب وجود دارند.
۸. **کش و CDN**: صفحه‌ها پاسخ‌های معمولی وردپرس‌اند و افزونه هدر کش خودش را نمی‌فرستد. پس از فعال‌سازی و پس از هر تغییر تنظیمات، کش `/remote/*` را پاک کنید، و `/remote/download/` را بیشتر از چند دقیقه کش نکنید، وگرنه فهرست انتشارها عقب می‌ماند.
۹. **موتورهای جست‌وجو**: صفحه‌ها ایندکس می‌شوند. اگر نقشهٔ سایت فقط نوشته‌ها را فهرست می‌کند، هشت نشانی را با دست اضافه کنید.
۱۰. **یک خوانندهٔ فارسی‌زبان** یک بار صفحه‌های فارسی را بخواند. این متن‌ها با قاعده و ابزار نوشته و بررسی شده‌اند، نه با بازخوانیِ خوانندهٔ دوم.

## تغییر متن‌ها

هر جمله از دامنهٔ متن `mytel-remote-pages` می‌گذرد. دو راه هست:

- فهرست ترجمهٔ خودِ افزونه را ویرایش کنید: `languages/mytel-remote-pages-fa_IR.po` با دست نوشته شده و فهرست انگلیسی، متن اصلی را تکرار می‌کند. سپس کامپایل کنید:

<div dir="ltr">

```
docker run --rm -v "$PWD:/work" -w /work alpine:3.20 sh -c 'apk add --no-cache bash gettext && bash website/tools/i18n.sh compile'
```

</div>


- یا ترجمه را در خودِ وردپرس ویرایش کنید (برای نمونه با یک افزونهٔ ترجمه) تا در `wp-content/languages/plugins/` بیفتد: فهرستی که وردپرس آنجا پیدا کند، بر فهرست همراه افزونه مقدم است.

پس از تغییر یک متن اصلی، `i18n.sh all` را اجرا کنید، متن تازه را در فهرست فارسی ترجمه کنید و `tools/check.sh` را بزنید: اگر جای‌نگهدار (`%s`) در ترجمه گم شود، این بررسی خطا می‌دهد؛ همین‌طور یک لینک گم‌شده پیدا شد.

## ابزارها

هیچ‌کدام در بسته چیزی نمی‌نویسند، جز `wp-lab.sh export` (پوشهٔ `preview/`) و `preview-check.mjs` (پوشهٔ تصویرها).

| ابزار | چه می‌کند | چه لازم دارد |
|---|---|---|
| `tools/check.sh` | نحو همهٔ فایل‌های PHP و سپس `check.php` | PHP نسخهٔ ۸٫۰ یا تازه‌تر با dom، mbstring و json؛ یک ایمیج کافی است |
| `tools/check.php` | افزونه (هیچ چیزی تازه‌تر از PHP نسخهٔ ۸٫۰، محافظ در ابتدای هر فایل، هیچ فراخوانی خطرناک، دامنهٔ متن همه‌جا)، ترجمه‌ها بدون gettext، پیش‌نمایش (هر نشانی، یک `h1` و یک `title`، زبان و جهت، نشانی یکتا، `hreflang`، دادهٔ ساخت‌یافته، یکسان‌بودن دو زبان)، دارایی‌ها و شیوه‌نامه، و ساختار همین راهنما (یکسان‌بودن کد در دو نیمه، و نشستن هر بلوک کدِ نیمهٔ فارسی در یک بلوک چپ‌به‌راستِ خودش) | PHP |
| `tools/contrast.py` | ۶۸ جفت رنگ از توکن‌های شیوه‌نامه؛ با `--design-system` در برابر سند سیستم طراحی | پایتون ۳٫۸ یا تازه‌تر |
| `tools/preview-check.mjs` | هشت صفحه را در کروم بدون سر، در عرض ۳۶۰، ۷۶۸، ۱۰۲۴ و ۱۴۴۰ پیکسل باز می‌کند: سرریز، کنسول، کنتراست هر متن در حالت عادی و زیر نشانگر و در حالت کانون‌دار، حلقهٔ کانون با صفحه‌کلید، خط زیرین هر لینک، یک `h1`؛ تصویرها را می‌نویسد | یک نصب Playwright (چیزی دانلود نمی‌شود) |
| `tools/wp-lab.sh` | یک وردپرس موقت در داکر: `up`، `smoke`، `export`، `down` | داکر، curl و پایتون ۳ |
| `tools/i18n.sh` | `extract`، `english`، `sort`، `compile`، `all` | بستهٔ gettext |

<div dir="ltr">

```
# بستهٔ سایت، بدون شبکه
docker run --rm -v "$PWD:/work" -w /work mytel-remote-php-dev:local bash website/tools/check.sh

# همان، به‌همراه پرسیدن هر نشانی بیرونیِ پیش‌نمایش، یک بار
docker run --rm -v "$PWD:/work" -w /work mytel-remote-php-dev:local bash -c 'CHECK_ONLINE=1 bash website/tools/check.sh'

# نحو زیر خودِ PHP نسخهٔ ۸٫۰
docker run --rm -v "$PWD:/work" -w /work php:8.0-cli-alpine sh -c \
    'for f in $(find website -name "*.php"); do php -d error_reporting=-1 -l "$f" >/dev/null || exit 1; done'

# کنتراست توکن‌ها، و در برابر سیستم طراحی
python website/tools/contrast.py --design-system design-system/CONTRAST.md

# صفحه‌ها در مرورگر
PLAYWRIGHT_MODULE=file:///path/to/node_modules/playwright/index.mjs \
FONTS=/path/to/the/vazirmatn/woff2/files node website/tools/preview-check.mjs

# یک وردپرس موقت: بالا آوردن، آزمودن، برداشتن
website/tools/wp-lab.sh up && website/tools/wp-lab.sh smoke && website/tools/wp-lab.sh down

# اسکریپت‌های پوسته
docker run --rm -v "$PWD:/mnt:ro" koalaman/shellcheck@sha256:58f379f5dc85dd049c9795f66706745f7cf9c8638f5149f4a5b87c0d42de4149 \
    -x --source-path=SCRIPTDIR website/tools/check.sh website/tools/i18n.sh website/tools/wp-lab.sh
```

</div>


روی شاخه‌ای که از `main` عقب است، `check.php` فایل‌های نشان را با `branding/svg` همان checkout مقایسه می‌کند. برای آن اجرا، بستهٔ نشان از checkout اصلی به‌صورت فقط‌خواندنی ضمیمه کنید:

<div dir="ltr">

```
docker run --rm -v "$PWD:/work" -v /path/to/MytelRemote-main/branding/svg:/work/branding/svg:ro \
    -w /work mytel-remote-php-dev:local bash website/tools/check.sh
```

</div>


## چه چیزی تأیید شد، و چگونه

همه در ۱۹ و ۲۰ آذر ۱۴۰۵ (۲۰۲۶-۱۲-۱۰ و ۲۰۲۶-۱۲-۱۱) و روی وضعیت نهایی بسته. پس از آخرین تغییر در کد، اجراهای مورد‌های ۱ تا ۶ و نشانی‌های مورد ۱۰ دیگر بار دقیقاً روی فایل‌های کامیت‌شده انجام شد، با همان نتیجه (خروجیِ آزمایشگاه و تصویرها بایت‌به‌بایت همان چیزهایی بودند که کامیت شده بود). دو لینت اسکیل‌ها (مورد‌های ۷ و ۸) روی فایل‌هایی اجرا شدند که می‌خوانند.

۱. **نحو.** با PHP نسخهٔ ۸٫۰٫۳۰ (ایمیج `php:8.0-cli-alpine`) و ۸٫۵٫۱۳ (ایمیج `mytel-remote-php-dev:local`)، هر فایل با `error_reporting=-1`: ۱۳ فایل، بدون خطا.
۲. **بسته.** `tools/check.sh`: ۱۴۸۱ بررسی، صفر شکست (۱۴۸۸ بررسی با `CHECK_ONLINE=1`). این یک تشریفات نیست: در حال نوشتن، دو ایراد واقعیِ بسته را پیدا کرد که رفع شدند (جای‌نگهدار گم‌شده در یک جملهٔ فارسی، و صفحهٔ پیش‌نمایشِ نوشته‌شده با کشِ خالی)؛ بعدها هم جابه‌جاییِ خطوطِ آغاز و پایانِ بلوک‌های کد در نیمهٔ فارسیِ همین راهنما را پیدا کرد.
۳. **یک وردپرس واقعی.** `tools/wp-lab.sh`: وردپرس ۷٫۲ (ایمیج `wordpress@sha256:cad5666ec7ba…`، با PHP نسخهٔ ۸٫۳٫۳۷ و Apache نسخهٔ ۲٫۴٫۷۱)، وردپرس ۶٫۶٫۲ (ایمیج `wordpress@sha256:04be81de8538…`، با PHP نسخهٔ ۸٫۳٫۱۳) و وردپرس ۶٫۵٫۵ (ایمیج `wordpress@sha256:a9ea04325159…`، با PHP نسخهٔ ۸٫۳٫۹)، که کهن‌ترین نسخه‌ای است که افزونه اعلام می‌کند؛ هر کدام با MariaDB نسخهٔ ۱۰٫۶٫۲۸ (ایمیج `mariadb@sha256:75079c0fb968…`)، فقط روی ۱۲۷٫۰٫۰٫۱، و پس از کار برچیده شدند.
   - بررسی‌های واحدی با `lab-unit.php` و WP-CLI: **۵۷۳ بررسی** روی توابع خالص (گاه‌شماری‌ها، اندازه‌ها، ارقام، تنظیمات، نشانه‌گذاری، و آنچه یک صفحه می‌تواند دربارهٔ انتشارها بگوید). گیت‌هاب را در آن‌ها فیلتری پاسخ می‌دهد که وردپرس برای هر درخواستِ خروجی دارد، پس کد واقعی اجرا می‌شود: چه درخواست‌هایی می‌فرستد، به چه ترتیب، چه چیزی را نشان می‌دهد و چه چیزی را نگه می‌دارد وقتی ده انتشار تازه همگی پیش‌انتشارند، وقتی گیت‌هاب انتشار دیگری ندارد، و وقتی درخواست دوم شکست می‌خورد؛ و دو درخواستی که روی‌هم می‌افتند و یکی‌شان هنوز در جریان است وقتی مخزن عوض می‌شود.
   - آزمون دود با `wp-lab.sh smoke`: **۴۳۱ بررسی** در ۲۵ گام، با همان نتیجه روی هر پنج ترکیبِ زیر. فعال‌سازی روی سایت پاک، چهار نشانی را ثبت می‌کند؛ هشت نشانی با کد ۲۰۰ و زبان و جهت درست پاسخ می‌دهند، هر کدام یک تیتر، یک `h1`، نشانی یکتا، جفت `hreflang` و دادهٔ ساخت‌یافتهٔ قابل‌تجزیه؛ همین‌ها در سایتی که زبان خودش فارسی است؛ صفحهٔ دانلود در هر حالت (بدون نسخه، فقط پیش‌انتشار، نسخهٔ پایدار، مخزن ناموجود، شبکه از دست‌رس خارج، و هرچه API زندهٔ گیت‌هاب در همان لحظه پاسخ داد: «هنوز هیچ نسخه‌ای منتشر نشده است»)؛ انتشارها قطعه‌های ساختگی‌اند که هیچ‌جا وجود ندارند؛ بقیهٔ صفحه‌ها بدون پاسخ نگه‌داشته‌شده (بدون ادعای «نسخه‌ای نیست»، و هشدار می‌ماند)، با فقط پیش‌انتشار (هشدار می‌ماند)، با نسخهٔ پایدار (هشدار می‌رود)، و با کشِ خالی پس از دیده‌شدنِ یک نسخهٔ پایدار (برنمی‌گردد)؛ ده پیش‌انتشار و یک نسخهٔ پایدار کهن‌تر از همهٔ آن‌ها (گیت‌هاب برای «آخرین انتشار»ش هم پرسیده می‌شود و صفحه همان را نشان می‌دهد و چیزی دربارهٔ پیش‌انتشار نمی‌گوید)؛ ده پیش‌انتشار و هیچ انتشار دیگری (گیت‌هاب دوباره پرسیده می‌شود و هشدار می‌ماند)؛ یک درخواست، هر وقت درخواست اول همه‌چیز را می‌گوید؛ درخواستی دربارهٔ مخزنی که کنار گذاشته شده و پس از آن تمام می‌شود که مدیر مخزن دیگری انتخاب کرده و صفحه‌ای از آن پاسخ گرفته (دو درخواست وب که واقعاً روی‌هم می‌افتند: پاسخِ دیرهنگام چیزی از مخزن تازه را تغییر نمی‌دهد)؛ پاسخی که دیر می‌رسد و از مخزنی است که دیگر تنظیم نشده؛ فهرستی که وردپرس برای زبان خودش نگه می‌دارد؛ تاریخ در هر دو گاه‌شماری؛ زبان پیش‌فرض دیگر؛ صفحهٔ تنظیمات برای مدیر و برای هیچ‌کس دیگر؛ شورت‌کد در محتوا و در دادهٔ المنتور؛ نشانی پایهٔ دیگر (و نشانی‌ای زیر نشانی پایهٔ قبلی، که تا دوباره‌سازی نشانی‌ها خطای ۴۰۴ می‌دهد)؛ تغییرمسیرها، خطای ۴۰۴ و رشتهٔ پرس‌وجویی که به جایی نمی‌رسد؛ غیرفعال‌سازی و حذف (سطرِ هر مخزن هم برداشته می‌شود)؛ و `debug.log` که خالی می‌ماند.
   - **همین آزمون با PHP نسخهٔ ۸٫۰٫۳۰**: وردپرس ۷٫۲ روی یک ایمیج موقت (وردپرسِ `wordpress:latest` روی پایهٔ `wordpress:php8.0-apache`)، و وردپرس ۶٫۵٫۵ به همین روش: باز هم روی هر کدام **۵۷۳ بررسیِ واحدی و ۴۳۱ بررسی گذشت** و `debug.log` خالی ماند. ایمیج‌ها پس از کار حذف شدند. ایمیج رسمیِ `wordpress:php8.0-apache` وردپرس ۶٫۴٫۱ دارد و افزونه را طبق انتظار فعال نمی‌کند، چون از حداقلِ اعلامی قدیمی‌تر است.
   - **بررسی فهرست، شکستش دیده شد.** با بارکنندهٔ فهرستِ نخستین نامزدِ این بسته، وردپرس ۶٫۵٫۵ و ۶٫۶٫۲ صفحهٔ فارسی را انگلیسی نشان می‌دهند، به‌محض آنکه وردپرس فهرستی برای زبان خودش نگه دارد؛ با بارکننده‌ای که حالا هست، صفحه فارسی است.
۴. **یک مرورگر.** `tools/preview-check.mjs` با Playwright نسخهٔ ۱٫۶۵٫۲ و Chromium نسخهٔ ۱۵۹، هشت صفحه در عرض ۳۶۰، ۷۶۸، ۱۰۲۴ و ۱۴۴۰ پیکسل، با فایل‌های وزیرمتن مخزن: **۳۲ از ۳۲ می‌گذرد**. هیچ پیمایش افقی، هیچ خطای کنسول، هیچ درخواست ناموفق، یک `h1`، هیچ سطح تیتر جاافتاده، هیچ لینک بدون نام، هر لینک با خط زیرینِ رسم‌شده، هر متن با کنتراست دست‌کم ۴٫۵ به ۱ در حالت عادی و زیر نشانگر، و حلقهٔ کانونِ ۲ پیکسلی با نسبت ۳ به ۱ روی هر چیزی که صفحه‌کلید به آن می‌رسد. شانزده تصویرِ `preview/screenshots/` از همین اجراست.
۵. **کنتراست از توکن‌ها.** `tools/contrast.py`: ۶۸ جفت، ۵۷ الزامی، هیچ‌کدام زیر آستانه؛ ۱۷ جفت در `design-system/CONTRAST.md` همتایی با همان حداقل و همان نسبت دارند، که نشان می‌دهد پالت سیستم طراحی دست‌نخورده به کار رفته است. سندش `CONTRAST.md` است.
۶. **بررسی با ShellCheck** نسخهٔ ۰٫۱۲٫۰ (ایمیج قفل‌شده با digest، مثل `scripts/ci/shellcheck.sh`): سه اسکریپت، بدون هیچ یافته. در راه، یک ایراد واقعی پیدا کرد (پاک‌سازی‌ای که هرگز اجرا نمی‌شد، چون یک تابع پوسته به `xargs` داده شده بود) که رفع و حالا آزموده می‌شود.
۷. **آشکارساز RTL** اسکیل `rtl-design` روی شیوه‌نامه و هشت صفحه: صفر خطا، ۵ هشدار که هر کدام خوانده شد (مقدار `dir="ltr"` چهار سند انگلیسی، و ارقام لاتین داخل دادهٔ ساخت‌یافته).
۸. **فهرست فارسی** با لینت اسکیل `persian-writing`: ۲۳۹ رشته، بدون حرف عربی، بدون رقم عربی، بدون خط تیره؛ ۱۳ یافته که هر کدام خوانده شد (جای‌نگهدارهایی مثل `%s` در ابتدای جمله، و شمارهٔ نسخه‌ها که لاتین می‌مانند).
۹. **هر بررسی، پیش از اعتماد، شکستش دیده شد.** با `EXTRA_CSS`، که ابزار مرورگر فقط برای همین کار در صفحه می‌نشاند: خط زیرینِ شفاف‌شده (۳۲ از ۳۲ صفحه می‌شکند)، متنی به‌اندازهٔ زمینه‌اش تیره (۳۲ از ۳۲)، حلقهٔ کانونِ برداشته‌شده (۳۲ از ۳۲)، حلقه‌ای با رنگی نزدیک به زمینه (۸ از ۸: صفحه‌های معرفی، که دکمهٔ اصلی دارند)، دکمهٔ اصلی‌ای که زیر نشانگر رنگی نزدیک به زمینه می‌گیرد (۸ از ۸)، جعبهٔ ترنسفورم‌شده داخل لینک (۳۲ از ۳۲)، و پانویسی پهن‌تر از گوشی (۲۴ از ۳۲: در عرض ۱۴۴۰ پیکسل جا می‌شود). همین بررسی، جعبه‌های ترنسفورم‌شدهٔ نخستین شیوه‌نامه را هم گزارش کرده بود؛ به همین دلیل حالا هیچ چیزی داخل لینک ترنسفورم نمی‌شود. با یک رونوشتِ آسیب‌دیده از شیوه‌نامه، `tools/contrast.py` برای این‌ها با کد ۱ بیرون می‌رود: توکنِ زیر آستانه، رنگ کانونِ بی‌رمق، توکنی که هیچ جفت اندازه نمی‌گیرد، رنگِ خام بیرون از بلوک توکن، و توکنی که تعریف شده و به کار نمی‌رود. در آزمایشگاه، هر دو سناریوی بازبینی دوم روی افزونهٔ نامزدِ قبلی هم اجرا شد: با ده پیش‌انتشار و یک نسخهٔ پایدار کهن‌تر از همهٔ آن‌ها، یک بار از گیت‌هاب می‌پرسد و می‌گوید «فقط پیش‌انتشار»؛ و پس از دو درخواستِ روی‌هم‌افتاده، هشدار روی صفحهٔ معرفی مخزن تازه برگشته است و آنچه به یاد دارد از مخزن قبلی است (یا هیچ، وقتی پاسخِ دیرهنگام می‌گوید نسخه‌ای نیست).
۱۰. **صفحه‌های عمومی، فقط‌خواندنی.** صفحهٔ اصلی mytel.one (کد ۲۰۰) و شیوه‌نامهٔ وزیرمتن آن (کد ۲۰۰، نُه وزن از ۱۰۰ تا ۹۰۰، با `font-display: swap`)، که مقدار پیش‌فرض تنظیمات است؛ و روی گیت‌هاب، صفحه‌های `docs/INSTALLATION.md`، `docs/KNOWN_LIMITATIONS.md`، `SECURITY.md`، `LICENSE` و انتشارها (هر کدام کد ۲۰۰). با `CHECK_ONLINE=1` هر یک از ۷ نشانی بیرونیِ پیش‌نمایش کد ۲۰۰ داد؛ ۸ نشانیِ خودِ صفحه‌های افزونه پرسیده نمی‌شوند، چون فقط پس از نصب وجود دارند.

چند ایراد را بد نیست بدانید، چون در هیچ تصویری دیده نمی‌شدند:

- قاعدهٔ `.mr a` بر قاعده‌های دکمه‌ها و لینکِ پرش بر متن مقدم بود؛ دکمهٔ اصلی و لینک پرش، متنِ آبیِ روشن روی نارنجی چاپ می‌کردند: **۱٫۱۳ به ۱**. جدول ایستا پاس می‌شد، چون توکن‌ها را اندازه می‌گیرد نه آبشار را. بررسی در مرورگر آن را پیدا کرد؛ انتخاب‌گرهای کنترل‌ها حالا خودِ لینک را نام می‌برند.
- جملهٔ «چیزی برای نصب وجود ندارد و نباید در محیط تولیدی به کار رفت» به پاسخ نگه‌داشته‌شدهٔ گیت‌هاب وابسته بود: با کشِ خالی یا وقتی گیت‌هاب پاسخ نمی‌داد، این هشدار از صفحهٔ معرفی پاک می‌شد. حالا فقط ادعا دربارهٔ دانلودها به پاسخ گیت‌هاب نیاز دارد؛ هشدار تا دیده‌شدنِ یک نسخهٔ پایدار می‌ماند.
- صفحهٔ امنیت هر وقت چیزی در کش نبود می‌گفت «هنوز هیچ نسخه‌ای منتشر نشده است»، حتی پس از وجودِ انتشارها. حالا «هیچ نسخه‌ای نیست» فقط تا وقتی گفته می‌شود که پاسخ نگه‌داشته‌شدهٔ گیت‌هاب همین را بگوید؛ بدون پاسخ، صفحه خط‌مشی را بیان می‌کند و ادعایی نمی‌کند.
- یک پیش‌انتشار هشدار را برمی‌داشت: هر انتشار «منتشرشده» به حساب می‌آمد. پیش‌انتشار با برچسبش فهرست می‌شود و هشدار را نگه می‌دارد؛ فقط انتشاری که پیش‌انتشار نیست هشدار را می‌برد، و آن فراتر از کش به یاد می‌ماند.
- یک نسخهٔ پایدار کهن‌تر از ده پیش‌انتشارِ تازه پیدا نمی‌شد: افزونه فقط ده تا را می‌خواست، پس صفحه‌ها می‌گفتند «فقط پیش‌انتشار»، آن هم وقتی نسخهٔ پایدار وجود داشت. حالا وقتی همهٔ ده انتشار تازه پیش‌انتشارند، افزونه «آخرین انتشار» را از خودِ گیت‌هاب می‌پرسد، هرقدر هم که کهن باشد.
- پیش‌انتشاری تازه‌تر، بالای نسخهٔ پایداری که پایین‌تر در فهرست نشسته بود، «آخرین انتشار» نشان داده می‌شد، آن هم وقتی صفحه‌ها می‌گفتند پشتیبانی پایدار آغاز شده است. حالا تازه‌ترین انتشاری که پیش‌انتشار نیست نشان داده می‌شود، همان‌طور که گیت‌هاب نام می‌برد؛ و پیش‌انتشار فقط وقتی که انتشار دیگری نیست.
- آنچه از یک نسخهٔ پایدار دیده شده بود، در یک سطر برای همهٔ مخزن‌ها نگه داشته می‌شد. درخواستی دربارهٔ مخزنی که کنار گذاشته شده بود می‌توانست وقتی دیر تمام می‌شد، آن را بازنویسی یا پاک کند، و هشدار روی صفحه‌های مخزن تازه برگردد. حالا هر مخزن سطرِ خودش را دارد، هر سطر لحظهٔ آغاز درخواستش را با خود دارد، و پاسخِ درخواستی که زودتر آغاز شده نادیده گرفته می‌شود.
- پاسخ نگه‌داشته‌شده به مخزنش بسته نبود: پاسخی که دیر می‌رسید می‌توانست دانلودهای مخزنی را نشان دهد که دیگر تنظیم نشده بود. پاسخ حالا مخزنش را با خود دارد و با تنظیمِ مخزنی دیگر هیچ به حساب نمی‌آید.
- روی وردپرس ۶٫۵ و ۶٫۶ صفحه‌های فارسی، به‌محض آنکه وردپرس فهرستی برای زبان خودش نگه می‌داشت، انگلیسی می‌شدند، چون `load_plugin_textdomain()` آنجا پیش از ثبتِ پوشهٔ افزونه برمی‌گردد. صفحه‌ها حالا فهرست‌هایشان را فایل‌به‌فایل بار می‌کنند.
- در نیمهٔ فارسیِ همین راهنما، خطوطِ آغاز و پایانِ سه بلوک کد جابه‌جا بود، تا آنجا که یک `<div>` داخل کدی نشسته بود که خواننده باید کپی می‌کرد. `tools/check.sh` حالا کد دو نیمه را مقایسه می‌کند و هر بلوک کد را بررسی می‌کند.
- چهار سطر از نیمهٔ انگلیسی همین راهنما، در میان ویرایش، آغازشان را از دست دادند: یک مورد از فهرست، یک گام، خانه‌های نخست یک سطر از جدول ابزارها، و پایان یک مورد از فهرست بالا. بازگردانده شدند. نیمهٔ فارسی سالم ماند و `tools/check.php` فقط کد دو نیمه را مقایسه می‌کند، پس هیچ ابزاری نمی‌توانست ببیندش: با خواندن تفاوت در برابر یک کامیت کهن‌تر پیدا شد.
- پس از تغییر نشانی پایه در `wp-config.php`، نشانی‌ای زیر نشانی پایهٔ قبلی تا دوباره‌سازی نشانی‌ها صفحهٔ اصلی سایت را با وضعیت ۲۰۰ نشان می‌داد: نشانی‌های ذخیره‌شده هنوز به افزونه می‌رسیدند و افزونه کنار می‌ایستاد. حالا خطای ۴۰۴ است (`Plugin::refuse_an_old_address`). آزمایشگاه تصادفی به آن برخورد: وب‌سرور `wp-config.php`ی را که کامپایل کرده بود دو ثانیه نگه داشت، به درخواستِ دو ثانیه پس از تغییر صفحهٔ اصلی را داد و آزمون دود بی‌هیچ پیامی ایستاد. آزمایشگاه حالا پس از تغییر `wp-config.php` کمی صبر می‌کند و وقتی صفحه هیچ حالتی را نام نمی‌برد، می‌گوید چه دریافته است.

## چه چیزی تأیید نشد

- **سایت زنده.** چیزی روی mytel.one نصب نشد و هیچ دسترسی‌ای خواهش نشد.
- **جای‌گذاری در یک صفحهٔ واقعی المنتور**، با قالب واقعی و قاعده‌های `!important` آن. جای‌گذاری فقط در آزمایشگاه آزموده شد (شورت‌کد در محتوا و در `_elementor_data`، با قالب پیش‌فرض).
- **مرورگرهای دیگر و دستگاه واقعی**: فقط کرومِ بدون سر. نه Safari، نه Firefox، نه گوشی، نه صفحه‌خوان.
- **یک انتشار واقعی.** نسخه‌ای نیست؛ حالت‌های همراه با انتشار فقط با قطعه‌های ساختگی آزموده شدند. نخستین انتشار واقعی، نخستین آزمون واقعی فهرست دانلود است، و نخستین پیش‌انتشار نخستین آزمون واقعیِ هشداری است که می‌ماند. درخواست دوم، برای آخرین انتشارِ گیت‌هاب، فقط در آزمایشگاه و از یک نقشه پاسخ گرفت؛ API واقعی هنوز انتشاری برای نام‌بردن ندارد.
- **حد هشت ثانیه روی شبکهٔ کُند اندازه گرفته نشد.** آن مهلتی است که افزونه به هر درخواست می‌دهد، و درخواست دوم فقط ثانیه‌های کاملِ باقی‌مانده از هشت ثانیه را می‌گیرد. با cURL، که ایمیج رسمی دارد، وردپرس آن مهلت را به محدودیت زمانِ کل درخواست تبدیل می‌کند (در سورس لایهٔ HTTP آن، در آزمایشگاه، خوانده شد)؛ با روش انتقال دیگری معلوم نیست که همین معنا را داشته باشد. در آزمایشگاه گیت‌هاب را یک نقشه پاسخ می‌دهد، و فراخوانی زنده زیر یک ثانیه طول کشید.
- **دو پاسخ دربارهٔ یک مخزن که در همان یک میلی‌ثانیه نگه داشته شوند** باز هم می‌توانند به ترتیب نادرست بنشینند. سطر، لحظهٔ آغاز درخواستش را تا میکروثانیه با خود دارد، که هر جفتِ با فاصلهٔ بیشتر را مرتب می‌کند. بازتولید نشد؛ تا پاسخ بعدی گیت‌هاب می‌ماند.
- **کش و CDN** سایت در برابر `/remote/`.
- **فراخوانی گیت‌هاب از سرور واقعی** (فایروال یا یک افزونهٔ امنیتی ممکن است مانع شود؛ صفحه در آن حالت می‌گوید فهرست بارگیری نشد).
- **وردپرس ۶٫۷ تا ۷٫۱** روی هیچ PHP اجرا نشدند. آنچه اجرا شد: وردپرس ۶٫۵٫۵، ۶٫۶٫۲ و ۷٫۲ با PHP نسخهٔ ۸٫۳، و ۶٫۵٫۵ و ۷٫۲ با PHP نسخهٔ ۸٫۰ (بالا را ببینید).
- **خوانندهٔ دوم فارسی.** متن فارسی واژه‌نامهٔ پروژه را رعایت می‌کند و از ابزارها گذشت؛ بازخوانیِ یک فارسی‌زبانِ مادرزاد را نداشته است.
- **نشانی سرویس رسمی** باز نشد؛ حالت پیش‌فرض صفحه‌ها به آن لینک نمی‌دهد.
- **رابط REST سایت mytel.one** در همان روز خطای ۵۰۲ داد؛ بسته به آن نیاز ندارد.
- **تأییدی که حکم داشته باشد.** بسته از ۲۰ آذر ۱۴۰۵ (۲۰۲۶-۱۲-۱۱) روی شاخهٔ پیش‌فرض است و بررسی‌هایش روی درخت ادغام‌شده دوباره اجرا شد، با همان نتیجه. این بررسیِ کسی است که ادغام کرده، نه بازبینی از سوی شخص دوم. دروازهٔ بازبینی این ماشین در حالت موقت کار می‌کند: بازبینی را به‌عنوان توصیه ثبت می‌کند و تأیید معتبر نمی‌سازد. اینکه بازبینی GPT انجام شد یا نه، در گزارش تحویل آمده است، نه اینجا.

## تصمیم‌ها

تنها گرفته شدند، همان‌طور که شرح کار اجازه می‌داد؛ هر کدام امن‌ترین انتخابِ در دسترس بود.

۱. **صفحه‌های مستقل پیش‌فرض‌اند و شورت‌کد راه دوم.** صفحه‌ای که سند خودش را چاپ می‌کند، قالب را نمی‌شکند و قالب را نمی‌شد آزمود. جای‌گذاری برای صفحه‌ای است که با المنتور ساخته می‌شود.
۲. **فارسی زیر نشانیِ ساده و انگلیسی زیر `/remote/en/`**، با یک تنظیم که این دو را جابه‌جا می‌کند. سایت فارسی‌اول است.
۳. **نشانی‌ها با قواعد بازنویسی و تطبیق صفحه‌ها با مسیر.** هیچ نوشته‌ای ساخته نمی‌شود و رشتهٔ پرس‌وجو به صفحه‌ای نمی‌رسد.
۴. **فقط پوستهٔ تیره.** برند یک سایت تیره منتشر می‌کند؛ صفحه‌ها سطح تیرهٔ خودشان را دارند، حتی وقتی جای‌گذاری می‌شوند.
۵. **وزیرمتن از شیوه‌نامه‌ای که سایت همین حالا سرو می‌کند.** هیچ فایل قلمی همراه بسته نیست و چیزی از شخص ثالث گرفته نمی‌شود؛ تنظیم خالی یعنی قلم‌های سیستم.
۶. **پیش‌نمایش را خودِ افزونه می‌سازد**، در آزمایشگاه (`wp-lab.sh export`)، در حالت «بدون نسخه»، با نشانی‌های بازنویسی‌شده به `https://mytel.one`. یک ماکت دست‌ساز نیست.
۷. **فقط صفحهٔ دانلود منتظر گیت‌هاب می‌ماند.** یک گیت‌هابِ کُند یا از کار افتاده نباید صفحهٔ معرفی را کُند کند.
۸. **هیچ چیزی ادعا نمی‌شود که گیت‌هاب پاسخ نداده.** «هیچ نسخه‌ای نیست» فقط تا وقتی گفته می‌شود که پاسخ نگه‌داشته‌شدهٔ گیت‌هاب همین را بگوید؛ بدون پاسخ، صفحه‌ها بی‌طرف می‌مانند و هشدار محیط تولیدی را نگه می‌دارند.
۹. **فایل‌های نشان رونوشت `branding/svg`‌اند**، نه ترسیم تازه. آن‌ها اثر هنری برند MyTel.one هستند و زیر مجوز AGPL کد نیستند (`branding/LICENSES.md`).
۱۰. **تاریخ فارسی با گاه‌شماری جلالی است**، با ارقام و جداکننده‌های فارسی، از الگوریتمی در مالکیت عمومی (بورکوفسکی؛ پیاده‌سازی مرجع `jalaali-js` با مجوز MIT). اندازه‌ها به «مگابایت» و «کیلوبایت» نوشته می‌شوند؛ نام سکوها و نام فایل‌ها همان‌طور می‌مانند که هستند.
۱۱. **هیچ جاوااسکریپت، هیچ مسیر REST و هیچ فیلترِ مخصوصِ افزونه.** آنچه باید تغییر کند، یک تنظیم یا یک ترجمه است.
۱۲. **یک شیوه‌نامه فقط با ویژگی‌های منطقی**، از ۳۶۰ پیکسل، با حلقهٔ کانونی که هرگز برداشته نمی‌شود، `prefers-reduced-motion` و شیوه‌های چاپ. اندازه‌گیری‌ها در `CONTRAST.md` است.
۱۳. **لینک‌های بیرونی فلش‌شان دو بار ترسیم شده**، یک بار برای هر جهت، به‌جای آینه‌کردن با ترنسفورم. در یک تصویر، لینک‌های کوتاهِ فارسی بدون خط زیرین دیده شدند؛ دیگر تکرار نشد، حتی با کد قبلی، و علتش نامعلوم است. بررسی مرورگر حالا خط زیرینِ هر لینک را اندازه می‌گیرد.
۱۴. **پیش‌انتشار فقط وقتی نشان داده می‌شود که انتشار دیگری نیست.** در آن حالت با برچسبش و هشدار محیط تولیدی در صفحهٔ دانلود می‌آید. وقتی انتشاری که پیش‌انتشار نیست وجود دارد، همان «آخرین انتشار» است، همان‌طور که گیت‌هاب نام می‌برد، و هشدار می‌رود. آنچه دیده شده فراتر از کش به یاد می‌ماند: کشِ خالی یا شکستِ گیت‌هاب هشدار را برنمی‌گرداند. فقط وقتی برمی‌گردد که خودِ گیت‌هاب بگوید مخزن چنین انتشاری ندارد، یا هیچ انتشاری ندارد.
۱۵. **صفحه‌ها فهرست‌هایشان را فایل‌به‌فایل بار می‌کنند، نه از راه فهرست‌راهِ وردپرس.** روی وردپرس ۶٫۵ و ۶٫۶، `load_plugin_textdomain()` وقتی وردپرس فهرستی برای زبان خودش نگه دارد، پیش از ثبتِ پوشهٔ افزونه برمی‌گردد.
۱۶. **درخواست دوم، فقط وقتی لازم است.** وقتی همهٔ ده انتشار تازه پیش‌انتشارند، افزونه آخرین انتشار را از گیت‌هاب می‌پرسد: حداکثر دو درخواست و هشت ثانیه روی‌هم، و یک درخواست هر وقت درخواست اول همه‌چیز را می‌گوید. بدون آن، یک نسخهٔ پایدار کهن‌تر از ده پیش‌انتشار صفحه‌ها را به «فقط پیش‌انتشار» می‌کشانید. اگر درخواست دوم شکست بخورد، پاسخ فهرست می‌ماند و در هیچ سو چیزی ادعا نمی‌شود.
۱۷. **هر مخزن برای آنچه دیده شده سطرِ خودش را دارد.** درخواست‌ها روی‌هم می‌افتند، و وردپرس به هر درخواست همان تنظیماتی را می‌دهد که با آن آغاز کرده است. پس هر درخواست آنچه دیده را زیر نام مخزنی نگه می‌دارد که از آن پرسیده، نه مخزنی که تا وقت رسیدن پاسخ تنظیم شده است. درخواستی که هنوز در جریان است وقتی مخزن عوض می‌شود، برای مخزن قبلی تمام می‌شود و می‌تواند سطر آن را دوباره پر کند؛ به مخزن تازه دست نمی‌زند.

## سرچشمهٔ واقعیت‌ها

هر جملهٔ صفحه‌ها از یکی از این‌ها آمده است. در ۱۹ آذر ۱۴۰۵ خوانده شدند، به‌جز سطر دوم جدول که روز بعد خوانده شد.

| واقعیتِ روی صفحه‌ها | سرچشمه |
|---|---|
| نسخه‌ای منتشر نشده | API عمومی انتشارهای گیت‌هاب، در همان روز؛ در ۲۰ آذر هم پرسیده شد: هنوز هیچ |
| «آخرین انتشار» کدام است، و اینکه فهرست انتشارها صفحه‌بندی می‌شود | مستندات REST API گیت‌هاب («Get the latest release»: تازه‌ترین انتشاری که نه پیش‌انتشار است و نه پیش‌نویس، و در نبودنش خطای ۴۰۴؛ «List releases»: صفحه‌بندی‌شده) |
| محصول چیست، سه بخش آن، دو ویرایش کلاینت | فایل README مخزن و پوشهٔ `docs` روی شاخهٔ اصلی |
| چه چیز هنوز انجام نمی‌شود و تاریخ آن | `docs/KNOWN_LIMITATIONS.md` |
| گزارش آسیب‌پذیری و نسخه‌های تحت پشتیبانی | `SECURITY.md` |
| مجوز متن منبع | `LICENSE` |
| نصب، پورت‌ها و گام‌ها | `docs/INSTALLATION.md` (از امروز روی شاخهٔ پیش‌فرض عمومی) |
| رنگ‌ها، فاصله‌ها و مقیاس تایپ | `design-system/tokens.css` و `design-system/CONTRAST.md` |
| معادل واژه‌های فارسی | `docs/LOCALIZATION.md` (واژه‌نامهٔ پروژه) |
| نشانی فایل‌های وزیرمتن | سورس صفحهٔ اصلی mytel.one |

واقعیت‌هایی که از سند نیامده‌اند: نشانی سرویس رسمی و اینکه هنوز باز نشده (یک تنظیم، به‌طور پیش‌فرض خاموش)، و اینکه بسته‌ها امضا دارند یا نه (یک تنظیم، به‌طور پیش‌فرض خاموش).

</div>
