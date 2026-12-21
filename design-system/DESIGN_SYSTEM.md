# MyTel Remote — design system

The system that makes the console a MyTel.one product: the brand's navy
stage, its orange as the one action colour, its card geometry and type — in
Persian and in English, left-to-right and right-to-left, in a dark and a light
theme. The direction behind it ("5 Hybrid") and the four alternatives it beat
are in `DESIGN_DIRECTIONS.md`.

## Files

| File | Role |
|---|---|
| `design-system/tokens.css` | Source of truth: brand, semantic and primitive tokens. |
| `upstream/cortendesk/public/assets/css/mytel-tokens.css` | Verbatim copy of the tokens, loaded by the pages. A test fails when the two differ. |
| `upstream/cortendesk/public/assets/css/mytel-fonts.css` | `@font-face` for Estedad, Roboto and the four Vazirmatn weights. |
| `upstream/cortendesk/public/assets/css/mytel.css` | The theme: maps tokens onto Bootstrap and onto the console's own components. One stylesheet for both directions. |
| `upstream/cortendesk/public/assets/css/mytel-rtl.css` | Right-to-left overlay: generated for Bootstrap and the upstream stylesheets, hand-written for the rest. |
| `upstream/cortendesk/public/assets/js/theme-init.js` | Applies the stored theme before first paint and keeps the browser's colour in step. |
| `design-system/tools/contrast.py` | Measures every token pair and writes `CONTRAST.md`. |
| `design-system/tools/build_rtl.py` | Regenerates the overlay from the vendored stylesheets. |
| `design-system/CONTRAST.md` | The measured contrast table. |
| `design-system/screenshots/` | Real captures from the local demo server. |

Load order in the layouts: Bootstrap, Remix Icon, `spacing.css`, `shell.css`,
`cortendesk.css` (all upstream, untouched), then `mytel-tokens.css`,
`mytel-fonts.css`, `mytel.css`, `mytel-rtl.css`. The theme wins by load order
and by feeding the console's own `--rd-*` variables from MyTel tokens, so no
vendored or upstream file was edited.

`mytel.css` has five parts: **1 bridge** (console tokens from MyTel tokens),
**2 baseline** (Bootstrap variables and shared elements), **3 shell** (metrics,
brand, sidebar, top bar, page head), **4 signed-out pages**, **5 phones and
small tablets**.

## Principles

1. **The brand is the structure, not a coat of paint.** Navy surfaces, orange
   for the one primary action, blue for links and information, 20 px cards.
2. **Orange means "go".** It is reserved for the primary action and the
   active navigation state; it is never decoration.
3. **Semantic tokens only.** Components read `--mytel-*` tokens and never a
   raw colour, so both themes and both directions come from one source.
4. **Persian is not a translation skin.** It has its own face, line height and
   no letter-spacing; every layout is written with logical properties.
5. **Measured, not assumed.** Contrast is computed, direction is tested, and
   every screen was captured from a running server.

## Colour

Three layers in `tokens.css`:

- **Brand** — the MyTel.one palette verbatim: `--mytel-background` #020914,
  `--mytel-surface` #0b1d31, `--mytel-surface-alt` #10253c, `--mytel-line`,
  `--mytel-ink`, `--mytel-copy`, `--mytel-blue` #83c7ff, `--mytel-orange`
  #ff9f22, the blue and orange gradients, 180 ms motion.
- **Semantic** — what a colour *means*, flipped per theme: surfaces
  (`--mytel-page`, `--mytel-card`, `--mytel-card-raised`), lines (`--mytel-rule*`),
  text (`--mytel-text`, `-2`, `-3`), roles (`--mytel-accent`, `--mytel-brand`,
  `--mytel-link`, `--mytel-success`, `--mytel-warning`, `--mytel-danger`,
  `--mytel-info`, `--mytel-neutral`, `--mytel-purple`, each with `-soft`,
  many with `-rgb` and `-hover`), fields (`--mytel-field-*`), focus
  (`--mytel-focus`, `-width`, `-offset`), charts (`--mytel-chart-1…5`),
  elevation, the shell (`--mytel-shell-*`, `--mytel-topbar`).
- **Primitives** — theme-independent: type scale, leading, weights, spacing,
  radii, control heights, durations, z-index.

Dark is the brand's own look and the default. Light is derived from the same
hues — lighter surfaces, the brand navy as ink, inks darkened and fills
darkened until every threshold holds. The brand publishes only a dark site, so
the light values are measured here, not taken from it.

Two deliberate departures, both for legibility:

- The brand's blue gradient gives white text only 3.4:1 at its light end, so a
  button that carries text uses the same hue one step deeper
  (`--mytel-action-blue-a/b`). The brand gradient itself stays for decoration.
- Orange text on a white card fails 4.5:1, so `--mytel-accent` (fills, icons)
  and `--mytel-accent-ink` (text) are separate tokens; in light the ink is
  #a84a08 (5.8:1 on a card, and 4.9:1 on the peach tint of a badge).

The browser client (`webclient/src/ui/app.css`) keeps a small set of variables
of its own, because it loads on a page of its own and takes nothing from the
console's sheets at run time. Its accent follows the same rule: in dark the
brand orange #ff9f22 with the brand ink on it (`--rd-accent`,
`--rd-accent-fg`), which is what a button of the console looks like; in light
one variable serves fills and text, so it is the darker orange #b4530a with
white on it. The mark beside the product name is the product mark
(`public/rdclient/logo.png`, written there by the brand build), and the name
comes from the console: the first word in the ink, the rest in the accent, as
the lock-up of the console (DEF-020).

## Typography

| Face | Used for | Loaded as |
|---|---|---|
| Estedad | Headings, the brand lock-up, display numbers; in Persian only the display headline of the sign-in page | variable, 100–900 |
| Roboto | Latin body text, controls, tables | variable, Latin subset |
| Vazirmatn | Persian text, headings and page titles included | 400, 500, 600, 700 |

Stacks: `--mytel-font-head`, `--mytel-font-body`, `--mytel-font-persian`,
`--mytel-font-persian-display`, `--mytel-font-mono`. All faces load with
`font-display: swap`. The Vazirmatn files are owned by the Persian package and
are referenced by URL.

Estedad is a display face: at the sizes of a page its heavy weights close up
and Persian loses its air. In Persian every heading, card title and page title
is therefore Vazirmatn 700, and only the sign-in headline keeps Estedad, at a
display size, as the MyTel.one site does. This follows a comparison of three
specimens at the sizes of a page: headings in Vazirmatn 700, in Estedad 700,
and the two mixed.

Scale: 12 / 13 / 14 / 15 / 17 / 22 / 24 / 32 / 40 px (`--mytel-text-2xs` …
`-4xl`). Body and controls are 15 px — Persian reads smaller than Latin at the
same pixel size — and inputs step up to 17 px on phones (16 px is the least
that keeps iOS from zooming into a field).

Rules that are checked by tests and by the detector:

- Latin body and controls use 1.5, Latin headings 1.25. Persian body uses 1.9,
  Persian headings and card titles 1.6 (`--mytel-leading-snug`), and the text
  that can wrap inside a control (badges, menu and navigation items, table
  cells) 1.7–1.8. A single-line control keeps the Latin leading in Persian, so
  a button is as tall in Persian as it is in English (`html[lang="fa"]` rules
  in `mytel.css`).
- Persian is never letter-spaced: `html[lang="fa"] *` resets tracking to
  normal in `mytel-rtl.css`, because tracking tears the joined script.
- Device IDs, IPs, ports and codes stay left-to-right inside right-to-left
  text (`dir="ltr"` on the input, `.mytel-num` for numerals).

## Spacing, shape, size, motion

- **Spacing** — 4 px base, `--mytel-space-1` (4) to `-9` (48).
- **Shape** — cards 20 px (`--mytel-radius-xl`), inner panels 16, buttons 12,
  inputs and menu items 10, chips 6, pills round. The MyTel.one geometry.
- **Controls** — 32 / 40 / 48 px high; 48 px on phones and on the sign-in
  form, above the 44 pt touch target. `--mytel-target-min` is 24 px (WCAG 2.2
  2.5.8); not every upstream control was audited against it.
- **Motion** — 120 / 180 / 280 ms with one easing curve; all three become 0
  under `prefers-reduced-motion`.
- **Elevation** — three shadows plus accent and brand glows used only on the
  primary and the blue action.

## Components (`mytel.css`, part 2)

- **Buttons.** Primary: orange gradient, navy text, 12 px radius, inner navy
  focus ring (an orange ring would vanish on the orange fill). Information:
  the deeper action blue with white text. Success, warning and danger: solid
  fills with `--mytel-on-status` text (navy in dark, white in light). Neutral:
  `btn-secondary` and `btn-outline-secondary` as quiet secondary actions.
- **Fields.** Tinted background, 1 px `--mytel-field-border` that darkens on
  hover, a 2 px orange focus ring 3 px away, a select chevron per theme, a
  navy check mark, invalid and valid colours from tokens.
- **Focus, everywhere else.** 2 px solid `--mytel-focus`, 3 px offset, on
  every focusable element; links in content are underlined.
- **Cards and tiles.** 20 px cards with a 1 px border; stat tiles pair a
  tinted icon chip with a large number and a quiet caption.
- **Badges and status.** Pills; success, warning, danger, info and neutral
  each have a soft background and an ink that passes 4.5:1 on it.
- **Tables, alerts, dropdowns, modals, tooltips, tabs, pagination, list
  groups** are re-themed through Bootstrap's own variables, so every upstream
  screen inherits them without markup changes.

## Shell (part 3)

- **Metrics.** Top bar 64 px; sidebar 264 px, condensed rail 72 px; sidebar
  foot 116 px. Below `md` (768 px) the sidebar becomes an off-canvas drawer.
- **Dashboard tiles and lists.** A row of stat tiles keeps the room for a
  label of two lines, so the numbers of a row sit on one line; on phones the
  row is two columns (one below 360 px).
- **Lists with row actions** measure their own wrapper, with a container
  query — not the window, which says nothing about the room the table has
  with the sidebar open or folded to a rail. From 1000 px of wrapper the
  second line of a cell keeps the room for two lines and a column head
  keeps its label with its arrow, so all the rows are as tall as each
  other. From 1160 px every value holds one line too, the column heads
  included. Below that the cells sit closer and wrap as upstream lays them
  out — the devices list then fits a 1280 px window with the sidebar open —
  and a browser without container queries always wraps. (A first version
  measured the window: at 1366 px the list grew wider than its wrapper and
  lost its action buttons at the left edge. A second one kept one line from
  1000 px: at windows from 1280 to 1440 px the list was again wider than
  its wrapper and lost its last actions.)
- **Brand.** `layouts/partials/brand` is the only lock-up: an icon (`sm` or
  `md`) and the word split into `MyTel` + an orange second word, read from
  `config('brand.name')`. Include it; never paste a logo path. Sizes come
  from `public/assets/images/brand/` through `Asset::url()`. The mark is
  derived from the emblem of the site: `branding/official/00-mytel-elementor-logo-icon.svg`
  is the emblem as the site serves it, and `branding/tools/build.py` copies
  its paths, strokes and gradients into the icon, the favicon set and the
  rasters (`branding/LICENSES.md`).
- **Sidebar** keeps the brand navy in both themes because it carries the light
  wordmark. The active item is orange text on a soft orange field with a
  blue-to-orange marker on the edge; group titles are small and muted; nested
  sections fold behind one arrow that turns when open.
- **Top bar** follows the theme (navy in dark, white in light): menu toggle
  and lock-up on phones, the quick-connect bar, theme toggle, language menu,
  fullscreen, and the user chip. The user's saved theme, language and role
  drive what is shown.
- **Quick-connect bar** (`$mytelQuickConnect`, only when the built-in client
  is enabled): one ID field with `dir="ltr"` and one primary "Connect" button;
  on phones it takes its own row under the bar and the button collapses to an
  icon.
- **Page head.** Title first, then a breadcrumb whose root is the product's
  name for the home link.
- **Foot of every page** (`layouts/partials/copyright`, `site-link`, since
  2026-12-21): the line of the brand (the year and the vendor, the vendor
  leading to the site of the vendor) at the start, the address of the site at
  the end, on the room the fluid container gives its columns. It follows the
  brand configuration and not what an account may reach, and it is the one
  thing a printed page keeps of the brand: the print sheet hides the side
  menu, the top bar and the head of the page (`mytel.css`, at its end).
- **Sidebar foot.** The address of the site of the vendor (the address itself
  is the link, `brand.website`), then the version and the update state (for
  users who can reach settings) opening the About box, then the operator's
  support and documentation links from `config('brand.*')`. An empty value
  hides its link. There is no sponsor or donation link anywhere.

## Signed-out pages (part 4)

Sign-in, invitation, password and two-factor pages share one layout: a navy
**hero** with the lock-up, a headline and three points, beside a **stage**
that holds the form and follows the stored theme. The hero is the brand's
constant; only the stage flips between dark and light. Below `lg` the hero
hides and a centred lock-up moves above the card, and the line of the brand
stands under the card, so that every width names the vendor and leads to its
site. In Persian the line reads from the right with the sign and the year
first (measured 2026-12-21, section 11 of `docs/DESIGN_REVIEW.md`).

The headline is the one Persian heading set in Estedad (`--mytel-font-persian-display`,
700, 1.6): a display size of 30–44 px, as on the MyTel.one site.

## Theming

- The direction and the theme live on `<html>`:
  `dir="{{ \App\Support\Locale::direction(app()->getLocale()) }}"` and
  `data-bs-theme="dark|light"`, plus `data-rd-theme-pref` with the user's
  preference (`dark`, `light`, `system`). The layout prints only the two
  values the stylesheet knows; a test checks it.
- `theme-init.js` runs before the first stylesheet: it normalises the stored
  value, applies it, and keeps `<meta name="theme-color">` in step when the
  theme changes.
- `color-scheme` follows the theme, so native controls, scrollbars and date
  pickers match.
- The top-bar toggle steps dark ↔ light. A signed-in user's choice is stored
  with the account; a signed-out visitor's is kept in the browser.

## Right-to-left

- **One stylesheet for both directions.** `mytel.css` is written with logical
  properties (`margin-inline`, `padding-inline`, `inset-inline-start`,
  `text-align: start`, `border-inline-start`), so it needs no mirrored copy.
- **The upstream stylesheets are physical.** The detector reports 180 + 33 +
  52 physical-direction declarations in `spacing.css`, `shell.css` and
  `cortendesk.css`, and Bootstrap itself ships separate LTR and RTL builds.
  `mytel-rtl.css` is the answer: `build_rtl.py` diffs every vendored
  Bootstrap rule against the official 5.3.8 RTL build kept in
  `design-system/reference/`, and restates what differs; the spacing
  utilities and the upstream shell rules are restated with logical properties.
  Every generated rule is prefixed with `:where([dir="rtl"])` — zero
  specificity, so it wins by order and can still be overridden by anything.
- **Rebuild after a Bootstrap or upstream CSS change:**

  ```
  python design-system/tools/build_rtl.py           # rewrite the three blocks
  python design-system/tools/build_rtl.py --check   # exit 1 when stale
  ```

- **Hand-written tail** for what cannot be derived: left-to-right entry for
  email, number, telephone and URL fields; the navigation arrow; the Remix
  icons that carry direction (arrows, share, send, back, log in and out,
  mirrored with `scaleX(-1)`); the Persian tracking reset; the breadcrumb
  chevron; the gradient angle of the two filled buttons.
- **Mirror what carries meaning, not what is only position.** Icons that
  point (back, next, send) are mirrored; logos, check marks and media icons
  are not.

## Accessibility

- **Contrast.** 73 required pairs are measured from the tokens — text on each
  surface, text on every status fill, links, field boundaries, focus rings,
  the sidebar — in both themes; all pass (4.5:1 text, 3:1 UI and large text).
  Disabled text is exempt and reported rather than counted. See
  `CONTRAST.md`; rerun `python design-system/tools/contrast.py` after any
  token change.
- **Focus** is always visible (2 px orange ring, 3 px away) and is never
  removed.
- **Persian** gets its line height, one readable face and no tracking (above).
- **Reduced motion** collapses all durations.
- **Not verified:** a screen-reader pass, a complete keyboard-only walk
  through every screen, and an audit of every upstream screen's target sizes.

## Working in this system

- Read colours, sizes and durations from tokens; do not add a raw hex value
  to a component. If a new pair of colours is needed, add the token and the
  pair to `contrast.py`.
- Use logical properties. Never write `left`, `right`, `margin-left`,
  `text-align: left` in new CSS; the detector (`rtl-design` skill,
  `scripts/detect.py`) flags them.
- The product name comes from `config('brand.name')` or the `:product`
  placeholder in a translation. New English strings go to
  `lang/en/mytel_ui.php`; nothing user-visible is hard-coded.
- Use the existing Bootstrap classes and the re-themed components; the
  upstream screens need no markup changes to pick up the theme.
- Never load an icon font or a font file that is not in `mytel-fonts.css`.

## Verifying

- **Local demo server:** `scripts/dev/serve.sh` (`start`, `sync`, `seed`,
  `schema`, `status`, `log`, `stop`, `destroy`) serves the app from a
  container with an SQLite database at `http://localhost:8089` and prints the
  sign-in it created for a demo administrator, over data from
  `database/seeders/DemoSeeder`: 12 devices (online, offline and one
  pending), 3 groups, a shared address book, session history, file transfers,
  alarms and audit records. The seeder refuses to run unless the environment
  is `local` **and** the database is an SQLite file, and a test proves it.
  All names and addresses in the data are made up (documentation ranges
  only).
- **Tests** (`tests/Feature/MyTel/Design/`): the product name comes from the
  brand configuration; every owned layout prints the direction of its locale;
  the theme attribute only takes `dark` or `light`; no upstream brand or
  sponsor link on the rendered pages; only existing brand assets are linked;
  every new string is defined and used, and none contains the product name;
  the stylesheets are balanced; the direction-carrying selectors are rooted at
  `html`; the four Persian weights and the brand faces are declared; the demo
  seeder's guards, record counts and addresses. The brand pass of 2026-12-21
  (`BrandPassTest`, 11 tests): the version named is the product's where an
  installation names one; the line of the brand and the address of the site
  stand on every page, signed in or not, whatever the account may reach; the
  About box leads to the site; the previews name the product; an e-mail
  carries the band of the brand and the signature of the vendor; an archive
  is named after the product and the archives of the earlier name stay
  listed; and nothing of it is rendered where the brand configuration names
  no site or no vendor.
- **Detector:** `rtl-design` on the owned stylesheets and views: 0 errors; 6
  warnings in `mytel.css`, all reviewed — five are line-heights of headings,
  of the brand word and of a stat number (1.4–1.6, intentional; Persian body
  is 1.9) and one is the tracking on the Latin device-ID field, which the
  Persian reset cancels. The views have 1 warning: the SMTP test field carries
  no `dir` attribute; the stylesheet gives every e-mail field left-to-right
  entry (`[type="email"]` in `mytel-rtl.css`), so nothing changes for the user.
- **Screenshots** in `screenshots/` — sign-in in the full matrix (dark/light ×
  en/fa × 1440×900 and 390×844), the dashboard in the same matrix in English,
  the About box and the phone drawer. Fifteen of them were taken again on
  2026-12-11, with Playwright (Chromium) from the demo server of
  `scripts/dev/serve.sh`, waiting for fonts, charts and the live statistics.
  They show the console after the typography pass, with Persian digits and
  Jalali dates, and with the focus ring taken off the first field of the
  sign-in form.

  Three honest notes on how they were taken and what they show. Outbound
  email was switched on in that demo server (Settings → Email, with the
  example values the form suggests), so the dashboard carries no "Email is
  not configured" notice; a fresh demo server shows it until email is set
  up. A sample that names no product version shows the number of the
  upstream tree in the sidebar foot and in the About box, with its date: the
  demo server does not set `MYTEL_REMOTE_VERSION`, as the entry point of the
  image does (`docs/LICENSING.md`). A sample that names one
  (`MYTEL_REMOTE_VERSION=1.0.2` in its `.env`) shows that number and no date
  of another version (seen 2026-12-21). And the line of the brand in the
  hero of a Persian page reads from the right with the sign and the year
  first, then the vendor, then the sentence: measured 2026-12-21 on the
  markup of that day, with the name of the vendor in an isolate of its own
  (the sign at x 1306 to 1318, the right edge of the panel; the sentence
  from 1030 to 1199, at 1366 px).

  Eight files are still from 2026-12-10, from before the typography pass, and
  were not taken again because the page is not ready to be shown: the
  dashboard in Persian (four files) and the devices table (four). Two
  defects stand in the way, on every capture of those pages. The placeholder
  of the quick-connect field ("شناسهٔ دستگاه") takes the monospace stack, which
  has no Persian face, so the browser falls back to a face that tears the
  joined word; it is in the top bar of every signed-in Persian page. And at
  1280, 1366 and 1440 px in English (1280 px in Persian) the devices table is
  wider than its card: the last action button and the header of the last
  column start outside it. The eight old files show the console as it was:
  Latin digits in the Persian pages, and English for the strings that were
  not translated yet.

## Known gaps

- The browser client places and aligns with logical properties (DEF-006) and
  wears the product name, mark and accent (DEF-020); a live session in Persian,
  with a remote device, is not verified from the design side.
- The dashboard chart date axis is produced by upstream PHP and stays
  left-to-right.
- The figtree font files stay until the last style sheet that names them is
  converted; they are outside this package's files. The upstream logos and
  icon are no longer in the tree (DEF-020).
- New strings exist in English only until the other catalogs are updated.
- The Persian placeholder of the quick-connect field ("شناسهٔ دستگاه") is set
  in the monospace stack. The stack has no Persian face, so the browser
  picks a fallback that tears the joined word, and the text sits at the end
  of the field, away from its icon. Typed device IDs can stay monospace; the
  placeholder needs the Persian face.
- The devices table is wider than its card at 1280, 1366 and 1440 px in
  English and at 1280 px in Persian. The wrapper scrolls sideways, but the
  last action button and the header of the last column start outside the
  card.
