# MyTel Remote — Design review (record of 2026-12-11)

The first design review of the product. It records the design system as it
stands, the two rounds in which the owner's judgement changed the work, what
each round changed, what was verified in a browser and what was not, and the
gaps that remain.

**Status:** self-review. The rounds were judged by the owner; the checks were
made by the engineering agents and by the main session, each on its own work.
No independent design critique has taken place, and the requirement that asks
for one (BRD-004) is open. `docs/PROJECT_STATUS.md` read "design review: not
started" on 2026-12-10; this record is the first.

## 1. The design system as it stands

Source: `design-system/DESIGN_SYSTEM.md`, `design-system/CONTRAST.md`,
`design-system/DESIGN_DIRECTIONS.md` (all read on 2026-12-11).

- **Direction.** "5 MyTel hybrid": the brand's navy shell with the lock-up, a
  labelled sidebar, a quick-connect bar in the top bar, tiles with sparklines,
  the brand's card geometry. It was chosen on 2026-12-10 among five scored
  directions; the scores are the author's judgement, not a review.
- **Tokens.** `design-system/tokens.css` is the source of truth: brand colours,
  semantic tokens per theme, and theme-independent primitives. Components read
  `--mytel-*` tokens only. The copy the pages load must equal the source; a test
  fails when they differ.
- **Colour.** Navy surfaces, orange reserved for the primary action and the
  active navigation state, blue for links and information. Dark is the default
  and the brand's own look; light is derived from the same hues.
- **Typography.** Estedad for the Latin headings and the lock-up; Roboto for
  Latin body text; Vazirmatn for Persian text, headings included. Scale 12,
  13, 14, 15, 17, 22, 24, 32 and 40 px; body and controls at 15 px; inputs at
  17 px on phones. Persian body 1.9 leading, Persian headings 1.6; no
  letter-spacing in Persian.
- **Shape, size, motion.** Cards 20 px, inner panels 16, buttons 12, inputs 10;
  controls 32, 40 and 48 px high, 48 px on phones; motion 120, 180 and 280 ms,
  none under `prefers-reduced-motion`.
- **Shell.** Top bar 64 px; sidebar 264 px, rail 72 px; a drawer on phones.
- **Both directions from one stylesheet.** `mytel.css` is written with logical
  properties; the upstream stylesheets are physical, so `mytel-rtl.css`
  restates what differs for right-to-left.
- **Accessibility.** 73 required colour pairs are measured from the tokens in
  both themes and all pass; focus is always visible. **Not verified:** a
  screen-reader pass, a complete keyboard-only walk, the target size of every
  upstream control.
- **Guards.** Tests under `tests/Feature/MyTel/Design/`; the right-to-left
  detector with 0 errors and seven reviewed warnings (six in `mytel.css`, one
  in the views).
- **The website package** has its own, smaller system: dark only, one
  stylesheet with logical properties from 360 px, 68 colour pairs of which 57
  are required (`website/CONTRAST.md`).
- **The native clients** carry artwork built from the official emblem
  (`branding/`, `clients/mytel-remote/icons/`). It has not been seen on a
  device.

## 2. Round 1 — the owner's judgement on the Persian interface

**The judgement.** The owner called the first Persian interface "completely
ugly, with the worst font".

**What changed: the typography pass.** What it set:

| Area | Since the pass |
|---|---|
| Persian headings | Vazirmatn 700 for every heading, card title and page title. Estedad is a display face whose heavy weights close up at the size of a page; it is kept only for the headline of the sign-in page |
| Leading | Persian body 1.9 and headings 1.6; Latin 1.5 and 1.25, and a single-line control keeps the Latin leading in Persian, so a button is as tall in Persian as in English |
| Type sizes | The scale of section 1; body and controls at 15 px, because Persian reads smaller than Latin at the same pixel size |
| Digits and calendar | Persian digits and the Jalali calendar on the Persian pages |
| Menus | Corrected wording |

The brand tokens and the light and dark themes belong to the same answer.

**Revisions.** `604c914` (the type scale and the headings of the console),
`0f3baaf` (lists keep their action buttons in a 1366 px window), `96aabf9`
(Persian digits and Jalali dates, in the console and in the browser client).

**Guards.** `PersianDigitsTest`, `JalaliDateFilterTest`, `JalaliTest`,
`LocaleNumberTest`, `PersianPagesTest`, `PersianLocaleTest`, the tests under
`tests/Feature/MyTel/Design/`. The counts of their last runs are in
`docs/TEST_REPORT.md`.

**What was verified in a browser.** By the author of the pass, on its own
captures: the dashboard, the devices list, users, the account page and
sign-in, in Persian and English, in both themes, at 1440×900 and at 390×844;
the captures are not in the repository (`design-system/DESIGN_SYSTEM.md`). By
the main session on 2026-12-11: the sign-in page and the dashboard of the
installed product, in both languages and at both widths (section 4).

**Not verified.** Whether the owner accepted the result is not recorded. A
native Persian reader's judgement of the wording is not recorded. The console
in the light theme was not captured on 2026-12-11 (section 6).

## 3. Round 2 — the owner's judgement on the icon

**The judgement.** The owner asked why there was no custom MyTel icon.

**What changed: the product mark.**

- The mark (`branding/png/icon-256.png`) stands beside the product name
  everywhere: the browser client, the connect card, the share page. In the
  console it is part of the lock-up.
- The upstream name and mark that customers could see were removed (DEF-020):
  the top bar of a session, the line under the name, the icon the browser
  client and the share page loaded, the downloads page, and three files and
  lines a customer can read.
- The mark was missing from the image: every installation answered 404 for it
  (DEF-021). The build context keeps the file and the image copies it in.
- Two things of the browser client were finished in the same change: the two
  words of the name are printed with the space between them, and the accent is
  the brand orange with the brand ink on it, as a button of the console
  (DEF-020).

**Revisions.** `ecf3a44` (the upstream name and mark are no longer shown),
`5426f1e` and `076c162` (the mark is in the image).

**Guards.** `product-name.test.ts` of the browser client and
`ShellBrandingTest` of the console (19 tests; measured red on the tree before
the fix, green after), with `WebClientBrandTest`, `ProductNameTest` and
`DesignSystemFilesTest`. `installer/tests/e2e.sh` and
`scripts/dev/compose-smoke.sh` now ask for the mark and for the code of the
browser client.

**What was verified.** In a browser, by the main session: the product name
with its space, the Persian subtitle, the accent `rgb(255,159,34)`, no upstream
name or image, 0 console errors (section 4). On the installed product: the mark
is served as `image/png` with the hash of the product mark. **Not verified:**
whether the owner accepted the mark.

## 4. What was verified in a browser, and by whom

| Check | By whom | Engine | Where | Result |
|---|---|---|---|---|
| Sign-in page, dashboard, session top bar; Persian and English; desktop and phone width | main session (self-check) | headless Chromium, Playwright | the private installation | product name with its space; Persian subtitle; accent `rgb(255,159,34)`; no upstream name or image; 0 console errors |
| The same pages, both languages | main session | the same | the public name of the product | the same result |
| Sign-in, dashboard, devices, About box, account; both languages; desktop width | main session (captures only) | the same | the installation over the public name | described in section 5; no script result is recorded for these pages |
| Browser client, share page, downloads page; both languages; desktop and phone width | main session (captures and a facts file) | the same | the public name | 0 console errors in each of the four views; the mark one file with one hash |
| The pages of the website package | the agent that wrote it | headless Chromium | a static preview made by the plugin | 32 of 32 pass (`website/README.md`) |

The captures and the facts files are private and are not in the repository.

## 5. What the captures show

Described by the author of this record, who opened the captures and wrote down
what is in them. Four sets exist, all in the dark theme and at 1440×900 or
390×844 unless said otherwise. Opened: all ten captures of the console set
taken over the public name; ten of the twenty of the brand set taken over the
public name, the latest by the time stamp of its files ("the public set");
four of the twenty-eight of the earliest set ("the first set"); none of the
set for the staging installation, which has the same file names as the latest.

**The console, sign-in page.** Two panels. One carries the brand: the lock-up
at its top, a headline, a paragraph, three points each with a round tinted icon,
and a copyright line. The other holds a card: a title, a subtitle, two labelled
fields, a ticked orange check box and a full-width orange button with an arrow.
The first field has an orange outline. In Persian the page is the mirror of the
English one: the brand panel on the right, the mark on the right of the name,
text right-aligned, the icons on the right of each point, the button's arrow
pointing left, the year of the copyright line in Persian digits. The Persian
headline is set in a heavy display face on two lines. On the phone the brand
panel is gone and a centred lock-up sits above the card.

**The console, dashboard.** A sidebar with grouped entries and the active entry
in orange on a soft orange field; a top bar with a quick-connect field and an
orange button; two notices, one blue with an orange button and one amber with a
link; six tiles, each with a tinted icon, a large number and a caption; a chart
card with range chips and a legend of three colours; a card with an empty state
and a button. In Persian everything is mirrored, the numbers are Persian
digits, the chart's labels carry a Persian month name, and the time axis runs
from left to right as it does in English. The version in the foot of the
sidebar is in Latin digits in both languages.

**The console, devices page.** Count chips; a filter row with a search field,
three selects, a reset button and an orange button to add a device at the far
end; a table head with one column marked as sorted in orange; an empty state
with two buttons. In Persian the row and the columns are mirrored and the
search field's text names `IP` in Latin letters.

**The console, account page and About box.** A profile card (an avatar with the
initial of the account, three fields of which one is disabled, an orange save
button) and a card to change the password. The About box is a centred dialog
over a dimmed page: the mark, the name, one sentence, the version, a button to
the release notes, the licence sentence, four links (the source of this version,
the source code, the releases, the licence) and the credit of the upstream
project with a year.

**The browser client.** A top bar with the lock-up (mark, name with the second
word in orange, a subtitle) at one end, a small pill in the middle and a round
orange avatar at the other end; a centred card with the mark beside the name, a
line with the version, two lines of text, a field for the device ID with an
orange outline, a password field, an orange square button with an arrow at the
end of the row, and a check box. In Persian the page is mirrored: the top bar
puts the lock-up at the right and the avatar at the left, the subtitle is in
Persian, the card has the mark on the right of the name, the arrow points
left, and the orange button sits on the left of the password field. On the
phone the top bar shows the mark alone, without name, subtitle and avatar.

**The share page.** The mark in the middle of a black page and one sentence
under it. Nothing else.

**The downloads page.** The signed-out layout with a card: a title, a sentence,
an icon, the statement that no client build is published, a sentence on where
an administrator uploads them, and a link to the sign-in. One lock-up, in the
brand panel; nothing above the card.

**The first set, which shows a state that has since changed.** The same browser
client pages with the product mark on the card but another mark in the top bar
(a small rounded square with a different glyph), and a line naming version
1.24.0 of the client. It also holds the only captures of an open session page:
a top bar with a device chip, two icon buttons, a "more" button, a view mode, a
"view only" option and an orange disconnect button; a strip of three icons at
the right edge; a toolbar along the bottom with eleven tools; and a black
remote area, with no remote picture. The remote area is black in every such
capture: no session with a remote device was captured.

**The light theme** appears only in the first set, in English: a white card,
the second word of the name, the arrow button and the disconnect button in a
darker orange, a light-grey top bar and toolbar.

**The captures in the repository** (`design-system/screenshots/`) show the
console of the local demo server before the typography pass, as their document
says: on the Persian pages the text of the brand panel, the root of the
breadcrumb, the label of the connect button and the labels of the chart's time
axis are in English, the digits of the tiles are Latin and Persian side by
side, and the foot of the sidebar names the version of the upstream console.
The files on the default branch at `aba61ee` still show that state.

## 6. What was not verified in a browser

- **A session.** No live session with a remote device, neither in Persian nor in
  English: not the in-session toolbar, menus and file transfer of DEF-006, not
  fullscreen, not the light theme in a session.
- **The console in the light theme** after the typography pass. It exists only
  on the private captures of the author of the pass.
- **Pages not captured on 2026-12-11:** users, groups, address books,
  organizations, customers, support cases, logs, strategies, settings, the
  invitation and password pages, error pages. The remaining pages are known to
  use the upstream layout inside the new shell (`docs/KNOWN_LIMITATIONS.md`);
  the devices and account pages of section 5 show that layout re-themed.
- **The console on the phone** beyond what the script checked: the console set
  of captures holds desktop captures only.
- **Any other engine.** No Firefox, no Safari, no real phone, no zoom or
  display scaling.
- **Accessibility.** No screen reader, no keyboard-only walk, no audit of the
  target sizes of the upstream controls.
- **The native clients** on any device, in any language.
- **The website package** on the live site, and embedded in a real page of the
  theme.
- **Long content:** long names, large tables, Persian text in every state of
  every control.
- **Acceptance by the owner** of either round.

## 7. Known gaps

The list of `design-system/DESIGN_SYSTEM.md`, with its state on 2026-12-11:

1. *The browser client places and aligns with logical properties (DEF-006) and
   wears the product name, mark and accent (DEF-020); a live session in Persian,
   with a remote device, is not verified from the design side.* — Unchanged.
2. *The dashboard chart date axis is produced by upstream PHP and stays
   left-to-right.* — The direction is unchanged: the axis runs from left to
   right in the Persian page too. Its labels are Persian in the capture of
   2026-12-11 (Persian digits and a Jalali month name) and were English, with
   Latin month names, in the committed capture of before the typography pass.
3. *The figtree font files stay until the last style sheet that names them is
   converted; they are outside this package's files. The upstream logos and
   icon are no longer in the tree (DEF-020).* — Unchanged.
4. *New strings exist in English only until the other catalogs are updated.* —
   Unchanged: the thirteen optional languages of the upstream console fall back
   to English for them.

Gaps recorded elsewhere:

- The remaining console pages use the upstream layout inside the new shell;
  only the shell, the sign-in pages and the dashboard were redesigned.
- The in-session toolbar, menus and file-transfer panel of the browser client
  follow the document direction in the stylesheet; a real Persian session is
  not verified (DEF-006).
- The full content security policy is report-only (DEF-014).
- The target-size minimum (24 px) is not audited against every upstream
  control.
- The captures in the repository predate the typography pass and the product
  mark.
- The native artwork has never been seen on a device; the Persian interface of
  the client is unchecked on every platform.
- The website package is dark only and not installed on the live site.

## 8. Observations from the captures, to decide

Seen on 2026-12-11; none is a defect in the register. Each is for the owner or
the next review to accept, change or enter.

1. **The version in Persian mixes the digits.** The About box reads the version
   with a Persian digit one followed by Latin zeros, and the browser client's
   card does the same after a Latin `v`. The foot of the sidebar keeps Latin
   digits. (Read from a capture; to be confirmed in a browser.)
2. **The check box stays on the left of its label in Persian**, on the sign-in
   page and in the browser client, where the rest of the row is mirrored.
3. **The show-password button in Persian is a square piece at the left end of
   the field**, and does not follow the rounded outline of the field; in English
   it has the rounded outer corners.
4. **On the phone the browser client's top bar shows the mark alone.** The
   name, the subtitle and the avatar are not shown.
5. **The share page shows the mark and a sentence, not the name** of the
   product.
6. **Two numbers in one view.** The Persian dashboard capture counts devices in
   a tile while the card beside it says its share is of zero devices; and the
   English and the Persian dashboard captures do not show the same numbers.

## 9. Sources

- The fact sheet of the main session of 2026-12-11 (the two judgements of the
  owner, the browser checks, the facts of the mark).
- `design-system/DESIGN_SYSTEM.md`, `CONTRAST.md`, `DESIGN_DIRECTIONS.md`.
- `docs/DEFECT_REGISTER.md` (DEF-006, DEF-020, DEF-021).
- The history of the default branch (the revisions named above).
- The private captures, opened as images: ten of the console set, ten of the
  public brand set, four of the first set; and three of the captures in the
  repository.
