# MyTel Remote — Design review (record of 2026-12-11)

The first design review of the product, with the audit of every page of
2026-12-12 and of the passes that followed it to 2026-12-13 (sections 9 and
10). It records the design system as it stands, the
two rounds in which the owner's judgement changed the work, what each round
changed, what was verified in a browser and what was not, and the gaps that
remain.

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
| The Persian dashboard on the image of `ac2e144`: the hint of the quick-connect field beside its icon, rounded corners on the fields | the coordinator | headless Chromium | the private installation | seen once on 2026-12-11, in the evening; no measurement; the captures are private |
| The page of the browser client and the share page in Persian, at 1440 and at 390 px; the roles page in Persian (1366 and 1160 px) and in English (1366 px); the devices page in Persian (1280 px) | the coordinator | Chromium on Windows | the private installation, on the image of `4b4f963`, after its second upgrade; a temporary account, removed afterwards | `lang="fa"`, `dir="rtl"`; the root of the browser client computes to Vazirmatn first and the Persian sentences are drawn in it; the version shown is v1.0.0. The roles list equals its wrapper: 1032 in 1032 px at 1366 (the tallest row 153 px), 826 in 826 px at 1160 (186 px), in English 1032 in 1032 px (139 px); the devices list 946 in 946 px, in its empty state. 0 console errors. Seen on 2026-12-11, in the night; a self-check |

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

- **A session.** Live sessions with a remote device were made on 2026-12-11
  by the test tools of the project, one in English and two in Persian
  (`docs/TEST_REPORT.md`, section 9): the remote screen was drawn, and in the
  Persian ones the resolution (۱۲۸۰×۸۰۰) and the transport («مستقیم با WebRTC»)
  were Persian on the screen. Not seen from the design side: the in-session
  toolbar, menus and file transfer of DEF-006 in use, fullscreen, the light
  theme in a session, and a session by hand on a phone.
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
   with a remote device, is not verified from the design side.* — A live
   session in Persian was seen on 2026-12-11, in two session tests of the
   browser client to a device on an external network: the remote screen was
   drawn, and the resolution (۱۲۸۰×۸۰۰) and the transport («مستقیم با WebRTC»)
   were Persian on the screen. Not seen from the design side: the menus and the
   file-transfer panel in a session, fullscreen, and a session by hand on a
   phone.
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
  follow the document direction in the stylesheet; a live session in Persian
  was seen on 2026-12-11, in two session tests to a device on an external
  network, as in gap 1; the menus and the file-transfer panel in a session
  were not (DEF-006).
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

### Outcome of the six observations

Checked on 2026-12-11 in Chromium on Windows, in Persian and in English, at
1440 and at 390 px, on the development sample, on the branch `wp/fa-polish`.
The captures are private and are not in the repository. A finding is called
confirmed only where it was seen in the browser.

1. **The version in Persian mixes the digits — the look is confirmed, the
   mixed text is not; one defect of the face, fixed in `86c5e3f`.** The page
   carries Latin digits only: the About box, the foot of the sidebar and the
   card of the browser client each hold `1.24.0` (measured in the About box:
   4 Latin digits, 0 Persian), and nothing converts a digit of a version — a
   version keeps its Latin digits in every language (`docs/LOCALIZATION.md`;
   `PersianDigitsTest` pins it). The one looks Persian because the faces that
   draw it, Vazirmatn in the About box and the system face in the card of the
   browser client, draw a Latin one that resembles the Persian one. The
   defect was in the face: the line of the About box is set in the mono
   stack, which has no Persian letters, so its Persian word came from the
   browser's typewriter face (Courier New for its four glyphs). In Persian
   the mono token now carries Vazirmatn in front of its last entry: the
   word takes Vazirmatn and the digits stay in Consolas; English is
   unchanged.
   The foot of the sidebar holds Latin only, and the card of the browser
   client uses the sans stack of the client, not the mono one.
2. **The check box stays on the left of its label in Persian — not
   reproduced.** The box sits at the start of its label, which is on its
   right: at 1440 the box is at x = 508 and the label begins at x = 414 on
   the sign-in page, and at x = 927 against x = 744 in the browser client
   (at 390: 341 against 158). In English the box is on the left of the label
   as before (915 against 940; at 390: 498 against 526). Nothing changed.
3. **The show-password button is a square piece in Persian — confirmed, and
   wider than seen; fixed in `d0a0761`.** In Persian the whole password group
   was square on all four corners, as were every search field with its add-on
   and the group of the appearance buttons on the account page. Bootstrap's
   left-to-right build squares the corners that face the neighbouring
   control, and the generated part of the overlay squares the other pair: in
   right-to-left every control of a group was square. The hand-written part
   of `mytel-rtl.css` now gives the control at each end of a group its outer
   corners back, with the radius the theme names for each control
   (`--mytel-corner`). After, at 1440 and at 390: the button 10/0/0/10 and
   the field 10/0/0/10 (top, right, bottom, left), the add-on of a search
   field 0/10/10/0, the first and the last button of a group 0/12/12/0 and
   12/0/0/12 — the values English has, which did not change.
4. **On the phone the top bar of the browser client shows the mark alone —
   confirmed in both languages; the rule upstream wrote; not changed.** Up to
   640 px the bar keeps the mark and hides the name and the subtitle of the
   brand and the initials avatar (`webclient/src/app.css`: on a phone the
   controls need the room). In the streaming state at 390 the island of the
   controls has 336 px and its parts need 308 px in English (28 px free) and
   291 px in Persian (45 px free): the name would not fit beside them. The
   card under the bar still shows the lock-up with the name.
5. **The share page shows the mark and a sentence — confirmed in both
   languages; a defect against DEF-020; fixed in `16ffbf2`.** The box of a
   link that is not valid, has expired or was ended showed the mark and one
   sentence; the name of the product was nowhere on the page but in the
   title of the tab. The box now carries the name under the mark, split as
   the lock-up of the browser client splits it (the first word in the ink,
   the rest in the accent), read from the brand configuration.
6. **Two numbers in one view — not reproduced on the development sample.**
   With the same data the tiles read the same in both languages (devices 11,
   online 6, users 1, sessions 0, connections 9, alarms 1) and the cards
   agree with them (share of 11 devices; Windows 7, Linux 2, Android 2; relay
   20, direct 31, LAN 11, unknown 0; client versions 1.4.2 seven times, 1.4.1
   twice, 1.4.0 and 1.3.9 once). The tile and the card both count the devices
   the user may see. Read from the database: the sample holds 12 devices, of
   which 11 are active and visible and 6 of those online; the twelfth waits
   for approval and is not counted, which is the "pending approval 1" of the
   devices page. The captures of the first review, taken on an installed
   product with other data, show 0/0/3/0/0/0 in English and the Persian zero
   in the Persian page — a small dot at the size of a tile, which reads as no
   number. Two things stay true: the tiles are polled every 15 s while the
   card is drawn once with the page, so after a device changes they can
   disagree until the page is loaded again; and the database behind the
   captures of the first review was not at hand, so its counts were not
   checked.

### Two more faults found while checking, on the same branch

7. **The hint of the quick-connect field sat at the far end of its icon in
   Persian; fixed in `633199d`.** The field of the top bar takes an
   identifier and stays left-to-right for its digits, so the start of its
   line is the far end of the page. Its hint, a sentence in the language of
   the page, sat there, and the room the theme keeps for the icon was at the
   other end: at 1440 the hint began 42 px from the left edge of a 452 px
   field while the icon is at 421 px (288 px apart); at 390, 110 px apart.
   In English the hint begins 11 px after the icon. The hand-written part of
   `mytel-rtl.css` now puts the hint and the digits at the end next to the
   icon; the digits keep their order. The hint takes the mono stack of the
   field: with the stack of before, its letters came from Courier New (the
   hamza on its own); with the stack of `86c5e3f` they take Vazirmatn, and
   the digits stay in Consolas.
8. **The devices list was wider than its wrapper at the usual window widths;
   fixed in `7d8678f`.** Seen on a 1280, a 1366 and a 1440 px window in
   English and on a 1280 px one in Persian. The numbers (the list in the
   wrapper): English 1056 in 946, 1072 to 1080 in 1032 and 1140 to 1148 in
   1106; Persian 964 in 946; from 1536 (1202) the list fit. The wrapper
   scrolls, but nothing says so, and the last actions of every row were cut:
   at 1280 the delete button was gone and the edit button cut (33 of the 61
   action buttons outside the visible part). The cause was the width from
   which the theme keeps every value cell on one line — 1000 px, with a
   comment that still reasoned with 988 px — where the list needs 1072 to
   1148 px; below 1000 px the cells wrapped but kept the padding of 1rem,
   which held the list at 1056 px. One line now starts at 1160 px of wrapper;
   below it the cells sit closer (0.5rem) and wrap, which the list needs
   920 px for in English and 836 px in Persian. Measured after, at 1280,
   1366, 1440 and 1536 in both languages: the list fills its wrapper without
   a scroll range, every action is whole, and no row is taller than before
   (English 109, 88, 88 and 88 px; Persian 95 at each). The rule touches
   every list with row actions; six have rows on the development sample.
   Users, groups and organizations are unchanged; the address book entries
   no longer lose their last action at 1280; the roles list, which was
   2144 px wide in 1032 and showed neither its last three columns nor its
   actions, now fits with rows of up to 139 px instead of 88. What stays
   true: the roles list needs 2176 px on one line and scrolls from 1160 px of
   wrapper up; a devices list with more actions than the sample shows still
   scrolls between 1160 px and its own need (1216 px with eight actions in
   the widest rows, measured; about 1180 with seven, derived); and below
   920 px of wrapper in English (836 in Persian) the devices list still
   scrolls — in English at windows from about 1152 to 1253 px with the
   sidebar open, and up to about 1060 px with it folded.

**Seen on the private installation, 2026-12-11, in the night.** On the image
of `4b4f963`, which carries `15ef64a`, in Chromium on Windows, with a
temporary account that was removed afterwards: the roles list in Persian
equals its wrapper at 1366 px (1032 in 1032 px, the tallest row 153 px) and at
1160 px (826 in 826 px, 186 px), with every column and the actions visible; in
English at 1366 px: 1032 in 1032 px, the tallest row 139 px. The devices page
in Persian at 1280 px: 946 in 946 px, in its empty state. The rule of item 8
holds on the installed product for the lists that had rows there; the devices
list had none. No console error on these pages. The images of `215b06a`,
`f1eb810` and `74e0ab1`, to which the installation was upgraded afterwards,
change no file
of the console (their changes are the proxy's file, the update command, the
servers' lock file and the licence lists), so the same captures stand for them.

### Measured in the same pass, not changed

For the defect register. Each was seen in the browser on the development
sample, unless marked otherwise.

- **The sign-in page in English names the act twice.** The heading of the
  form reads "Sign In" and the button "Log In"; in Persian both are one word.
- **The footer of the sign-in page runs from left to right in Persian.**
  Read from the left it shows the sign, the year, the vendor, the separator
  and then the sentence (`layouts/guest.blade.php`, the string `auth_footer`
  of `mytel_ui`); a Persian line would begin with the sign and the year at
  the right.
- **The date axis of the charts runs from left to right in Persian** (known
  gap 2 of section 7), seen again at 1440 and at 390: the first day is at the
  left.
- **The second line of a device cell can begin with a separator or with the
  mark of a cut line** in Persian, where the line is cut after two lines.
- **The development stack shows the version of the upstream tree.** The foot
  of the sidebar and the About box read `v1.24.0`: the console takes its
  version from `CORTENDESK_API_VERSION` or from the `VERSION` file of the
  upstream tree, the entrypoint of the product image sets it
  (`docker/entrypoint.sh`), and the development script does not.
- **The browser client sets Persian text in the system face**, not in
  Vazirmatn: `webclient/src` declares no Persian face (the tagline of its
  card is drawn in Segoe UI on Windows). **No longer open** (`2945d98`): the
  page of the browser client and the share page in Persian take the Persian
  face of the console. Seen on a development sample of that tree in Persian
  at 1440 and at 390 px: the root of the client computes to Vazirmatn first
  and its face files are loaded; the same pages in English load none. Seen
  again on the private installation on 2026-12-11, after its second upgrade,
  in Chromium on Windows: `lang="fa"`, `dir="rtl"`, the root of the client
  computes to Vazirmatn first and the Persian sentences are drawn in it
  (section 4). The face is loaded on these two pages only, in Persian only:
  its files weigh 50 to 51 KB each (`docs/PERFORMANCE_REPORT.md`, section 5).
- **On the roles page in Persian the names and the descriptions of the
  built-in roles are English.** Seen on the private installation on
  2026-12-11, in the night, on the image of `4b4f963`: the page prints them as
  they are stored in the database, and the rest of the page is Persian.
  Entered in the register as DEF-037 (P4, cosmetic); not fixed.
- **The button of the release notes in the About box** shows, in Persian, the
  arrow between the label and the version at 1440, and at the far end at
  390.
- **In the streaming state at 390 the browser client cuts the remote ID in
  English** (`514206…`); in Persian it is whole.
- **The right-to-left detector** on the two theme files: 0 errors and six
  warnings, the same six as on the default branch.

## 9. The audit of 2026-12-12 — how every page was read

**The order.** On 2026-12-12 the owner asked for every page to be tested one by
one, in Persian and in English, with the mark of MyTel, in the light theme and
in the dark one, and for what is found to be fixed. This section and the next
record how it was read, pass by pass. The status of the record does not change:
it is a self-review, and every commit of it is provisional.

**What was captured.** Thirty-four pages: the overview; devices, the page of a
device, users, the page of a user, groups, address books, strategies, roles;
organizations, departments, teams, customers, support cases; the five logs
(connections, alarms, console, file transfers, sign-ins); settings, the
account, the second step; the browser client, webhooks, client downloads,
downloads; and the pages that need no account or answer the server (sign-in,
forgotten password, share, an invitation no longer valid, a reset link no
longer valid, a guest refused, a page not found, diagnostics). With them the
states that follow an action: 48 on the desktop and 50 on the phone (dialogs,
menus, empty lists, a form with its errors, the drawer of the sidebar), the
eight tabs of the settings page, and the five pages of a mail. Each in eight
variants: Persian and English, the light theme and the dark one, at 1366×768
and at 390×844. Seven hundred and sixty-eight shots.

**How.** A private tool signs in to a development sample that holds
demonstration rows, opens each page and each state of a manifest, takes a shot
of the whole page and measures it: whether the page is wider than its window,
the smallest text, a line cut with an ellipsis, the language and the direction
of the page against its title, the mark of the brand and its checks, the runs
of Latin letters on a Persian page, and a count of low-contrast flags. The
shots were then read on contact sheets at both widths, and wherever a sheet
left a doubt, enlarged to the size of the page or measured in the page itself
before anything was changed. The tool and the shots are private and are not in
the repository.

**What the measurement said of the shots of the third pass.** Over the 768:
no page wider than its window, no text under 12 px, no line cut with an
ellipsis, the language, the direction and the title of a page in agreement on
every page, and the mark of the brand on every page. The low-contrast flags of
the light theme are the text of the sidebar measured against white; the
sidebar has a ground of its own. The runs of Latin letters on the Persian
pages are the data of the customer (identifiers, addresses, the names of
systems and of peers), the names of products and the examples of placeholders.

**A lesson of the sheets.** A sheet at half the size shows where a thing stands
and not what it says. Four lines of the drafts of the last readers were a word
read small: a column that reads "note" was called "immediately", an action that
reads "assign" was called "guarantee", a heading was called letter-spaced that
is not, and the mark of a platform was taken for a version in Persian digits.
Each was read again at its size before it was set aside, and nothing was
changed for them.

**The passes.**

| Pass | Read by | Found | Fixed in | Suite |
|---|---|---|---|---|
| 1 | thirteen reviews | 305 findings | six trees in parallel, merged in `b5fd796` | 2124 passed, 6 skipped |
| 2 | seven readers, against the tree of the first pass | 258 answered, 41 open or answered in part, 4 the owner's call | `8df6f8c`, then `c3ee658` | 2137 passed, 6 skipped |
| 3 | fourteen readers, page by page, and a scan for Latin words on the Persian pages | words of English on Persian pages, and lines that broke in right-to-left | `c6b0f5e` | 2267 passed, none skipped |
| 4 | the coordinator, on the shots of the third pass | the edge of a row, the marks of a sheet, the words that can be pressed, and what a phone holds | `010bfb1` | 2283 passed, none skipped |
| 5 | the coordinator, on the capture of the official installation and on the confirmation capture of the fourth pass | the first banner of an installation that is still empty, and the tile of the share page | `618321c` | 2286 passed, none skipped |

The fourteen readers of a last round closed on the usage limit of their
session before one report was finished. The drafts they had written were kept,
and the coordinator read every line of them again, at its size, before acting
on it: this is the fourth pass.

**What the first two passes changed.** The shell on a phone (two rows in the
top bar, the quick-connect field on a row of its own, targets of 44 px, the
drawer with the lock-up and the signed-in person). Dialogs (one scrim for every
dialog in both themes, a body that scrolls under a footer that stays). Fields
(a free-text field takes its direction from its content; an address, a key or a
version reads from the left). Lists (an empty list says whether nothing was
added yet or nothing matches, and offers the one action that helps). The
pending list, client downloads, address books, the account, the headings (one
heading of the first level on a page), and the words (sentence case, "Add …"
where a dialog adds something, the Persian sentences written again). In the
second reading: the page of an invitation that is no longer valid says why it
does not; the menu of languages lists the language of the page first; the mark
under the sidebar's menu; the trail of a section; the line under the active
tab; the Jalali date filter; the second line of a device; the accent as text a
step darker in the light theme (4.9:1 on the peach tint of a badge). The list
of each finding and of each change is in the message of its commit.

## 10. The audit of 2026-12-12 — the last four passes, a ninth fix, and what is left to the owner

**The third pass (`9bf7485`).** A word of English on a Persian page that was
not the customer's own data: a personal address book nobody has named, an owner
who is gone, the name of a built-in role (top bar, drawer, organizations,
teams), seven of the thirteen areas a token can reach. Lines that broke in
right-to-left: what the client reported of a device ("4 vCPU, 2.4 GHz" came
out with its number at the end), the foot line of a card on a phone, the line
of an entry of an address book, a version under its label, the identifier and
the platform of an entry on one line, the palette of a tag beside its field.
The signed-out pages: the tools of the corner never under the card, every form
checked by the server in the language of the page, the banners with their icon.
The register: DEF-039 and DEF-040 recorded and resolved; DEF-035 and DEF-037
resolved.

**The fourth pass (`b053ff5`, `649366b`; merged in `010bfb1`).** Two commits.

The edge of a row and the marks that say a box goes on:

- The Jalali date filter at the end of a group of fields keeps the rounded
  outer corners of the group; the rule of the group had squared them.
- The sheet that says the menu of the sidebar goes on runs to the edge of the
  menu, on solid ground under its mark; a bare chevron under an entry of the
  menu read as the caret of that entry, so the mark sits in a small pill, and
  a menu scrolled away from its start fades at its top edge too.
- The actions of a strategy in its row carry no rule that could stand for
  nothing at the start of a row that wraps.
- The name of an address book sits in an island of its own: the glyph of the
  icon before it gave the title a left-to-right direction.
- The body of a dialog that scrolls has the same sheet and the same mark as the
  menu.
- A dialog of the devices page dims the page as every other dialog does, in
  both themes (its scrim did not match the others).
- The line of the action of a tile on the page of a device gives before the tile
  runs over its edge. The fourth pass made it give with an ellipsis; the fifth
  made it wrap (below).

The words that can be pressed, and the rows:

- Every word of an action in the row of a table carries a thin rule of its own
  colour under itself; read in a line ("Edit Devices Disable") the words ran
  into one sentence.
- The editor of a built-in role shows the name and the description of the
  catalog in the language of the page, and keeps what is stored when the two
  fields come back as they were shown. It was the last place that printed them
  as they are stored (DEF-037 covers the list).
- A count of none is left out of the table of the strategies, and a dash
  stands where nothing is assigned.
- The dot that parts the values of a device cell holds on to the value before
  it, so that a line which wraps never begins with a dot.
- The CSV of every log page is a secondary action, as the connection log has
  it.
- A sentence of the roles page reads as one.

What a phone holds:

- Six actions of a card share one row; the sixth fell to a row of its own.
- The lock-up and the tools of a guest page stand at the two ends of the row;
  the tools stood glued to the word of the mark.
- The share page carries the mark of the tab in every form the other pages
  have it.

**Checks of the fourth pass, by its author.** The whole suite on the merged
tree (2283 passed, 19881 assertions, none skipped; the tree of the merge is the
tree of the branch, with no difference); the static analysis as the workflow
runs it (no errors); the language check (2518 keys, 15 languages, no drift);
the formatting of the changed PHP files; the right-to-left sheet built again
from its source (no difference); the scan of the history for leaks (none found)
and the scan of the tree for the details of the private network (0 lines). A
test of the fourth reading for most of the changes (`FourthReadingTest`,
16 tests). Seen in a browser on a development sample, in Persian and in
English, in both themes, at both widths.

**The fifth pass (`d4603b6`; merged in `618321c`).** Two things that no
development sample could show.

- **The first banner of an installation that is still empty.** The capture of
  the official installation after the fourth pass, made with a temporary
  account, shows on the overview the banner that offers the setup guide. Its
  orange button stood in the blue of a link, underlined, in both themes and in
  both languages: the rule that colours a link inside a banner (`.alert a`)
  took an anchor drawn as a button for a link. The rule now leaves `.btn` out.
  Measured after, on a page of a sample, in both themes: the text of the button
  `rgb(2, 9, 20)` on `rgb(255, 138, 0)`, with no line under it; a plain link in
  the same banner keeps its colour and its line.
- **The tile of the share page, on the page of a device.** The fourth pass had
  made the line of its action give with an ellipsis; in Persian the last word
  of "لینک اشتراک‌گذاری جدید" was lost at both widths (16 shots of the
  confirmation capture). It gives by wrapping now, and the tiles of one row
  keep one height. Seen at 1366 and at 390 in Persian.

Checks of the fifth pass, by its author: the whole suite (2286 passed, 19888
assertions, none skipped); the static analysis (no errors); the language check
(2518 keys, no drift); a test of the fifth reading (`FifthReadingTest`,
3 tests).

**The confirmation capture (`010bfb1`).** The same 768 shots as before, on the
merged tree of the fourth pass, with the full demonstration rows. The
measurement says of them: no page wider than its window, no text under 12 px,
no action of the capture failed. It says also: 16 lines cut with an ellipsis,
all on the page of a device in Persian (the tile above, answered in the fifth
pass); the page of the share link is dark in the run of the light theme (it is
a stage, set dark on purpose, and its sheet says so); and the pages that answer
404 are the two that are asked for an address that does not exist.

**The capture of the official installation (private; 264 shots: 33 pages in
the same eight variants, on `010bfb1`, with an account made for it and removed
at once).** The installation is empty of devices, so its lists are read in
their empty state. No page wider than its window, no text under 12 px, no line
cut with an ellipsis, no action failed. Read on sheets (Persian, light,
desktop) and in crops enlarged: the overview with its two banners, the account
page, the empty lists, the page of a user, the browser client. The banner's
button is the finding of the fifth pass.

**The sixth fix (`5813ad0`; merged in `06d325a`).** Found by the coordinator on
the shots of the confirmation capture at phone width, in the two languages: the
card of a strategy still printed the three counts as three zeros between their
icons, and a badge that said it was in force on no device, where the fourth pass
had taken the count of none out of its row. The card keeps the rule of its row:
a count appears when there is something to count, and a dash stands where
nothing is assigned. Seen on a development sample; on the installation, which
has no strategy, there is nothing to see.

**The seventh pass (`5c400c4`; merged in `8ea4d09`): what two second readers
found.** Two readers went through the shots that nobody had read in depth: one
the English dialogs and the after-states (54 of 96 images), the other the
settings tabs and the mail pages (24 of 52). Ten findings. Eight were faults of
the page; each is entered in the register (DEF-044 to DEF-052) and fixed.

- **The single sign-on tab.** Three fields of the block "Advanced" shared one
  name, and the help of a field read as the name of the one under it. Each field
  has its own name now, tied to it, in the two languages.
- **The notifications tab.** The button of a presence maintenance window had
  two twelfths of the card, and its name came out on two lines, in a button
  taller than the fields beside it. The row is a flex row: the fields share the
  line, the button keeps one line, and where the line has no room it goes under
  the fields as one piece.
- **The security tab.** The list of the API tokens stood in the seven twelfths
  of the form above it (593 px at 1366), and the start of a token broke between
  its letters, the name of a creator at its hyphen and a date at its own. The
  list takes the whole width of the page (1032 px), and each of those values
  keeps one line.
- **The list of the devices** was 20 px wider than its box at 1366 with the
  sidebar open, and its last head stood 8 px from the edge of the card where
  every other list keeps 20. Below 1160 px of its box its cells take two pixels
  less of air on each side; measured 1032 in 1032, in both languages.
- **The dialogs of a device group.** "Accessed from" stood 7 px under the note
  against 31 px under the name.
- **The two-factor setup.** The code began 30 px inside the card; it stands on
  the padding of the card now.
- **The backups tab.** The control of a restore from a file was the browser's
  own, and said "Choose File" on the Persian page. It is the picker of the
  theme.
- **The dialog that edits a device.** The ID was a field switched off, drawn
  like a placeholder (2.35:1). It is read-only and reads as text.
- **The menu of the sidebar** is longer than the window on every laptop screen
  (22 lines, 993 px, in a box of 614 px at 768), and where it came to rest the
  entry at the top stood sliced in half under the brand, in both languages. It
  rests on the edge of a line now: the browser snaps a scroll made by hand, the
  script of the shell snaps the scroll it makes itself, and the end of the
  scroll falls on an edge too. Measured in Chromium at 768, at 1100 and at 1200
  of height, and in the drawer of a phone. Not verified: a scroll made by hand
  in Firefox and in Safari.

The other two findings were read and left as they are. The sentence of the
Build Installers URL names the entry that appears in the menu once an address is
set ("Build Installers"), not "Client Downloads": it is right as it stands. And
the links of a row of the users list wrap onto two lines by decision (in the
list for the owner below).

**Checks of the sixth fix and of the seventh pass, by their author.** The whole
suite on the merged tree of `8ea4d09` (2298 passed, 19944 assertions, none
skipped; 2287 and 19893 on `06d325a`); the static analysis as the workflow runs
it (no errors); the language check (2519 keys, 15 languages, no drift); the
formatting of the changed files; the right-to-left sheet built again from its
source; the scan of the history (no leak, after one line of the fixture of a
new test was changed) and the scan of the tree (0 lines). A test of the seventh
reading (`SeventhReadingTest`, 11 tests). On GitHub at `8ea4d09`: `ci` and
`image` green, `security` red on the licence inventory alone.

**Seen after the two updates.** On a development sample of the branch, 66 shots
of the places the seventh pass changed, in six variants (two languages, light
and dark, laptop and phone), and the open menu of a phone in the two languages.
On the installation, after its update to `8ea4d09`: 80 shots of the same places
in eight variants, with an account made for it and removed at once; no page
wider than its window, no text under 12 px, no line cut with an ellipsis.

**What was read in the last round, and by whom.** The coordinator alone: the
measurement of all 768 shots; the Persian pages scanned for Latin letters; the
desktop sheets of the five logs; the sheets of the dialogs in Persian, light,
on the desktop; the phone sheets of all 34 pages in Persian, light; the sheets
of every state on the phone in Persian, light, and in English, dark; and crops
enlarged where a sheet left a doubt. In the confirmation capture: the pages of
the strategies, of the users, of the address books and of a device in Persian,
light, at 1366; the editor of a role in Persian, light; the history of a
strategy in Persian, dark; the pages of the devices, of the sign-in and the
tiles of a device at 390; the measurement of all 768. **Not read in the last
round:** the dialogs of the other variants beyond spot checks, the mail pages
beyond their first sheets, and the settings tabs in depth.

**Since then, two second readers.** One read the English dialogs and the
after-states: all 48 images of the light theme, and 6 of the 48 of the dark. The
other read the settings tabs: all the pages in Persian in both themes to their
last row, the English light pages (the SSO page in its top band alone); of the
English dark pages and of the 20 mail pages, none. **Still not read by anyone:**
the 20 mail pages, the 8 English dark settings pages, 42 of the 48 English dark
dialogs, and the dialogs of the other variants beyond spot checks.

**The eighth pass (`c65422d`; merged in `482e61e`): what six second readers
found in the shots of the seventh pass.** The gaps above were given to six
readers, one folder of shots each: the 20 pages of the sign-in and its mail,
the 19 settings pages of the English dark theme, the 48 English dark dialogs,
the 48 Persian light dialogs, the 48 Persian dark dialogs and the 48 Persian
light states of a phone — 231 images, each opened whole and enlarged where it
left a doubt. They wrote 36 findings: 25 pointed at faults of the page, which
are twenty distinct faults (three of them were written up by more than one
reader); 10 did not hold; and 1 is a note for the owner. Two remarks that the
readers set apart as not counted do not hold, and two others are notes for the
owner. (The message of `c65422d` says
"thirteen did not hold, three are notes": counted by finding it is ten and
one.) Each finding was read against the code, measured on the running sample,
or read again in the reader's own crop before it was taken up or set aside.

*Twenty faults of the page* (DEF-053 to DEF-072, resolved; 25 of the findings):

- *The sign-in card.* A reset link that is no good painted the field of the
  username in the red of an error: the message was filed under the name of
  that field. It is filed under a key of its own. "Request a new one" was the
  last words of the message and nothing to click: it is a link to the request
  form, in the fifteen languages, each from the words it already had. The mail
  with its lines of speed was not mirrored in Persian, where the arrows are;
  it, the door of a sign-out and the following user are. Two sentences of
  English carried a curved apostrophe among hundreds of straight ones.
- *The settings tabs.* The card of the two factors and the list of the tokens
  under it ended at two places 438 px apart: both take the whole width now. The
  two columns of the backups tab did not step with each other: from lg up they
  share the lines of a grid. The chip of the account stood 10 px past the edge
  of the content. A piece of code was not a chip that could be seen in the dark
  theme. In Persian the column "in force on" carried the word of the tag
  "enforced".
- *The dialogs.* The field that takes any other colour was the raw control of
  the browser, a wide pill at the head of the round swatches: it is the last of
  them now, in a ring of every colour. The groups of an invitation were a list
  of bare lines: a box of check boxes, as in the form of a user. A deletion was
  confirmed under "Please confirm" with the orange button of every safe action:
  the 29 buttons of the 14 lists that delete open the shared dialog in the
  state that names the action and offers a red "Delete", as the dialog of a
  device does. The widest dialog cut the name of the brand in the side menu in
  two: from 1280 px up it is centred beside the menu. The mark of the RustDesk
  button stood at the end of its name. A name stood over the tags of an entry
  where the book had none.
- *The phone.* The names of the columns of a compliance broke over two lines in
  339 px. The switch of a strategy hung 17 to 19 px below its title. The box
  that clears a search stood glued to a query in Latin letters: a search keeps
  the direction of the page now. The card of an address book put its chip and
  its buttons at the start where the cards of the other lists put them at the
  end. The chip of a book was laid out from the left when its name was in Latin
  letters, and its button that removes changed side with the script of the
  name.

*Ten findings did not hold, and two remarks that were not counted:*

- the layer that dims the page behind a dialog stops at the top bar and the
  side menu (two findings, by two readers in two variants): measured on the
  running sample with three dialogs of two kinds, in the light theme and in the
  dark one — the top bar, the menu and the page lose the same share of their
  light (0.50 to 0.55; the menu, navy, 0.61 to 0.69), and at the point of every
  control of the bar the dialog stands first;
- a typeface of the system in the dialog that assigns devices: every text of
  it takes the body face of the console, as in the dialog that adds a user; the
  helper it was set beside is the same face in a heavier weight;
- two outlines of focus in one dialog, in the dialog of a sharing rule and in
  the invitation: with a click of the pointer no field of either carries the
  outline, and in the shot itself the border of both fields is the colour of a
  field at rest;
- the pill of an offline device in the colours of an online one: slate on grey
  beside teal on green, measured;
- the field of a password named "Groups": it is named with the word for the
  password, in the reader's own crop;
- the primary button of a strategy dialog reading "Lower": it reads "Review
  impact", in the crop;
- the arrow of "Back to devices" on two sides: on the same side on both pages,
  in both crops;
- a single check box at the end of its sentence: at the start, on the sign-in
  card and in the dialog that deletes a device, measured and seen;
- the head of the column of areas reading "Write": it reads "Area", in the
  crop;
- an address in Persian digits (a remark not counted): in Latin digits, in the
  crop;
- the mark of a banner at the end of its text (a remark not counted): at the
  start, beside the first word, measured.

*Three notes were left for the owner* (items 19 to 21 of the list as this
pass left it; the first did not wait and is the ninth fix below, and the two
others are items 19 and 20 of the list now).

*Where it was seen.* The fixes were read on the development sample of the
branch, in eight variants (185 shots), and after the update on the
installation, with an account made for it and removed at once (109 shots in
five variants: English dark; Persian light and dark; laptop and phone). The
installation is empty, so what needs a row of a list was read on the sample
only. The numbers of these runs are in `docs/TEST_REPORT.md`.

**The ninth fix (`106c7ea`; merged in `72cb07a`).** Found by the reader of the
Persian states of a phone, and left above as a note for the owner. It is a
fault of the page like the others, so it was fixed: the hint of a search
field, which lists what the search reads, was cut with an ellipsis where the
field had no room for it — on the page of the devices at 390 px in both
languages, on one page of the logs in each, in the dialog that assigns devices
in Persian, and, measured for the fix, on the page of the devices at 1366 px
in Persian too (276 px of text in a field with 213). The shell script measures
the hint against its field now and stands the short word of the page in where
the whole hint does not fit; where it fits, the whole hint stays (DEF-073,
resolved). Measured on the development sample at 390 px and at 1366 px, in
four variants, on fourteen pages and in the dialog that assigns devices: the
short word on five fields, the whole hint on every other, and each kept after
a query was typed. No tool of the audit measures the hint of a field, which is
why the passes before read every text and not this one.

*Where the ninth fix was seen on the installation.* After its update to
`72cb07a` (03:49 UTC of 2026-12-13), with an account made for the read and
removed at once: the hint of 52 search fields on 13 pages, in four variants
(Persian light and English dark, at 390 px and at 1366 px) — the whole hint
on 47, the short word on the same five fields as on the sample, none cut, and
none changed after a query was typed. The dialog that assigns devices was not
opened there: it needs a row, and the installation has none.

**Left as it is, for the owner.** None is entered in the register; each is for
the owner to accept, change or enter. On 2026-12-21 the owner left the items
that concern the brand and the polish to the executor; what was decided for
each of them is in section 11.

1. **The word of the mark is a step smaller in Persian than in English**: 24 px
   against 26 px in the large lock-up, and 14 px against 15 px in the small one
   (`mytel.css`). It is set so on purpose, and the sheet says why: the letters
   of Vazirmatn are taller at the same size.
2. **The order of Cancel in the footers of the dialogs**, the **option checked
   in the confirmation of a delete**, the **lock-up of the share page and the
   place of its mark in Persian** (from the second reading).
3. **The spelling of the ezafe in the catalog**: "he, a zero-width
   non-joiner, yeh" in 386 places of 26 files, and "he with a hamza above" in
   10 places of 5 files. The first is the form the owner chose (M3-24); the
   ten others were not rewritten.
4. **The long page of the settings on a phone**: the eight tabs are a strip
   that scrolls.
5. **A value and a placeholder read from the start of their field** in the
   fields that take their direction from their content, where the fields that
   read from the left put their value at the left end.
6. **"4 vCPU" keeps a Latin digit**: it is what the client reported, shown as
   it came.
7. **A menu that is taller than a window of 768 px** keeps its mark under it;
   it is not made shorter. Since the seventh pass it rests on the edge of an
   entry. The snap of a scroll made by hand was measured in Chromium alone; in
   Firefox and in Safari only the part of the script is known to run.
8. **A card stretched to the height of its neighbour shows a blank band**
   under its content on the overview.
9. **A banner can leave one word alone on its last line.**
10. **The digit of a page not found ("404") and the mark of a platform in a
    tooltip ("macOS")** stay as they are written.
11. **The summaries of the console and of the alarms are stored in English**
    and are shown as they are stored.
12. **The acknowledgement of `hbb_common`** in `licenses/acknowledgements.json`
    is the owner's to enter; until then the job "Licence inventory" of the
    `security` workflow is red on every commit, for that component alone.
13. **"Rendezvous server" is bound to "سرور ملاقات"** by the glossary of
    `docs/LOCALIZATION.md`; whether that is the word the owner wants is the
    owner's call.
14. **The page of a share link is dark in both themes**: it is the stage of a
    session (`share.blade.php` sets the theme dark and the ground black), as is
    the stage of the browser client. The box of a link that is not valid stands
    on that stage.
15. **The two low-contrast flags that the measurement raises in the dark theme
    are not defects**: the selected segment of the appearance switch (navy on
    orange, measured against the dark of the group) and the initials of the
    account in the top bar (kept for readers of the page, out of sight).
16. **The links of a row of the users list wrap onto two lines at 1366**, with
    20 px of the card on the right: six of them on one line were wider than the
    list there, and "Log out" was cut. And **a separator dot can end a line** in
    the cell of a device whose column has no room ("Android 13 ·", then
    "warehouse"): the dot holds on to the value before it, so that a line never
    begins with one.
17. **The archives that the console makes for itself carry the name of the
    upstream component** (`cortendesk-backup-…`), and the list of the backups
    tab shows it; the line of the last scheduled run is stored in English (the
    eleventh item). An installation holds archives of that name already, so a
    new name would have to accept the old ones.
18. **A browser that visited before an update may keep the style sheet and the
    script of the shell of the update before for some hours.** The installation
    serves them with a validator and no limit of freshness, and a browser may
    then reuse them without asking; this is the rule of the browsers as it is
    written, not a measurement. The assets carry the number of a version in
    their address (`?v=`), which the passes did not change.
19. **The primary button of the dialog that creates a strategy reads "Review
    impact",** not "Add strategy": it is the first step of a save in two steps
    (the impact is computed, then confirmed). A reader took the word for
    "Lower". Whether the step is kept, or the button named for what it begins,
    is the owner's call.
20. **The dialog that creates a strategy has two fields of a note,** "Note"
    and "Change note (kept in the version history)", one under the other.

## 11. The brand pass of 2026-12-21 — what was decided and why

**The order.** On 2026-12-21 the owner asked for four things: that the MyTel
brand look beautiful and stand out; that the address of the site, `mytel.one`,
be everywhere, in every version of the program and on the web; that the brand
icon of the site be used; and that the templates be clean and excellent. The
owner left the items of section 10 to the executor where they concern the brand
and the polish, and asked for no question. This section records what was found,
what was changed and what was decided. The status of the record does not
change: a self-review, on the branch `wp/brand-site`, nothing committed.

**What the survey found, before the pass.**

- The name was right on every page a customer reads: the lock-up, the titles
  and the `:product` placeholder of the English and the Persian catalogue. No
  line of a catalogue carried the old name in its text; the keys keep the names
  they were born with, which nobody reads.
- The version was not, outside the image of the product. The About box, the
  foot of the sidebar, the About card of the settings, the browser client and
  the page of a share link read the number of the console. The entry point of
  the image hands that of the product to the console as its number
  (`docker/entrypoint.sh`), so an installation made by the image was right; a
  run that names a version and does not hand it over (the development sample,
  an installation from the sources) showed `1.24.0` and linked notes of a
  release the product repository does not have. The API document carried that
  number too.
- `mytel.one` was in the brand configuration and on no page: the links of the
  sidebar foot appeared only when an operator set a support or a documentation
  address; an e-mail carried no mark and no signature; no page said what it is
  to a messenger.
- The archives the console makes for itself carried the name of the upstream
  component (`cortendesk-backup-…`), as did two placeholders of the backups tab
  and the file a write test leaves on an FTP target.
- A printed page carried the side menu over its content, and its own head: two
  rules later in the cascade outrank the print rule of the shell.
- The image built by the workflow took the labels of the repository, its name
  and its description, over those of the image file.
- `SECURITY.md` named no address; the README named the site and not the
  published e-mail, phone and Instagram; the command-line tools and the
  installers said nothing of the site; the API document no contact.
- The icon needed nothing. The emblem of the site is in the tree
  (`branding/official/00-mytel-elementor-logo-icon.svg`: 1776 bytes, identical
  byte for byte to the capture of the site), and every mark the console serves
  is made from it by `branding/tools/build.py`: the lock-ups, the app icon of
  the sidebar and of the sign-in card, the favicon set, the icons of the tab.
- The page of a maintenance window (503) already wore the brand
  (`errors/page.blade.php`; `ErrorPagesTest`).
- The website package links to `https://mytel.one` as its support address and
  carries neither the published e-mail nor the phone.

**What changed.**

- *The version.* `App\Support\ProductVersion`: the pages name the version the
  installation names (`brand.version`), and the console's own only where nobody
  named one — the About box, the foot of the sidebar, the About card of the
  settings, the pages of the browser client and of a share link. The date the
  tree carries is not shown under a number it does not belong to. Seen on a
  sample that names `1.0.2`: "Version 1.0.2" and no date, where the box said
  "Version 1.0.2" over the date of the console's own release.
- *The site on every page.* Two partials: `copyright` (the year and the
  vendor, the vendor leading to the site) and `site-link` (the address itself
  is the text of the link). A foot on every page with an account, whatever it
  may reach; in the foot of the side menu; first in the About box; in the hero
  of every signed-out page and under the card on a phone; on the page of a
  share link that is not valid; under the version line of the connect card of
  the browser client; in the signature of every e-mail, under a navy band that
  carries the mark and the orange rule.
- *Previews.* The Open Graph tags (type, site name, title, description) and the
  application name, on the signed-out pages and on those of the console.
- *Print.* The menu, the top bar and the head of the page are hidden on paper
  again; the foot stays.
- *Archives.* Named after the product (`mytel-remote-backup-…`). Those of the
  earlier name stay listed, downloadable and restorable, in one list by time.
  The two placeholders and the write test follow.
- *Around the console.* The API document: the version of the product and the
  contact of MyTel.one. `SECURITY.md`: the published support address, with the
  two confirmations still marked for the owner. The README: e-mail, phone and
  Instagram beside the site. The image: the labels of the product in the
  workflow too. Both command-line tools and both installers: the address in the
  help, in `version`, and at the end of an installation.
- *Catalogues.* Three keys in English and Persian (`nav_website`,
  `signature_website`, and `copyright` in the place of `auth_footer`); the ten
  lines of the other spelling of the ezafe rewritten (below).

**Decisions on the items of section 10**, by their numbers there:

1. **The word of the mark, a step smaller in Persian**: kept. The letters of
   Vazirmatn are taller at the same size.
2. **The lock-up of the share page and its mark in Persian**: kept. The mark
   stands above the word, centred on it in both directions (measured at 1366 in
   English and at 390 in Persian: the word under the mark, their centres 3 px
   apart at most); the word is split as the lock-up of the browser client splits
   it and reads in the direction of its own letters. A mark is never mirrored.
   **The line of the brand on a Persian page**: measured, it reads from the
   right with the sign and the year first, then the vendor, then the sentence
   (the sign at x 1306 to 1318, the right edge of the panel, at 1366). The note
   made before, that it ran from left to right, does not hold for it.
3. **The spelling of the ezafe**: one form, the one the owner chose (M3-24):
   he, a zero-width non-joiner, yeh. The catalogue had 335 lines of it and 10 of
   "he with a hamza above" in five files; the ten were rewritten, and two
   assertions of `ErrorPagesTest` follow.
8. **A card stretched to the height of its neighbour**: kept. Cards of one
   height read as a row; a card that ends early reads as one that lost its
   content.
9. **A word alone on the last line of a banner**: the browser is asked to avoid
   it (`text-wrap: pretty` on every alert). Computed on every alert of the
   sample; the banner of the overview had no such line before or after (last
   lines of 10, 6, 8 and 3 words in the four variants). Not verified on a banner
   that would leave one.
10. **"404" and "macOS"**: kept. A status code is a technical identifier and
    keeps its Latin digits (`docs/LOCALIZATION.md`); macOS is the name of a
    product.
14. **The page of a share link is dark**: kept; it is the stage of a session.
    The box of a link that is not valid leads to the site now, beside the
    sign-in and the downloads.
17. **The archives**: named after the product, and the earlier ones accepted.
    The storage of an operator is not touched: what is there keeps its name and
    is still mirrored.

Items 4 to 7, 11 to 13, 15, 16 and 18 to 20 are not of the brand or of the
templates; they stay as they were.

**Decisions of the pass itself.**

- The address is the text of its link: a customer types what they read.
- The foot follows the brand configuration and not what an account may reach.
  Where the configuration names no vendor or no site, nothing is rendered.
- The About box stays for those who can reach the settings; who else must see
  the notice of the licence is the open row of `docs/LICENSING.md`, unchanged.
- The credit the AGPL requires stays in the About box, under the links, and
  nowhere else on a page: on the eight signed-in pages of the sample the text
  of the content, of the top bar and of the menu holds no upstream name
  (measured).
- No picture for a preview: no image of the brand is made for a messenger. Left.
- The maintenance page and the favicons: nothing to change.
- The website package: nothing changed. Its lab is needed to make the preview
  again and to run its checks; recorded for a pass of its own.

**Checks, on the tree of the branch.** The whole suite on MariaDB: 2332
passed, 20365 assertions, none skipped (146 s). The language check: 2524 keys,
15 languages, no drift. PHPStan: no errors. Pint on the 15 changed PHP files:
pass. The browser client: the type check is clean; 78 files, 793 passed and 1
skipped; the four built files under `public/rdclient` are what a fresh build
of the sources writes (a second build changed none of them). The installer
tests: 324 checks, none failed. The gate of the version 1.0.2: nothing stale.
ShellCheck: 49 scripts, clean. The detector of the `rtl-design` skill: 0 errors
and 0 warnings on the 104 views, and no finding in the lines this pass added.
A test of the pass: `BrandPassTest`, 11 tests. Every identifier the branch
writes was compared by a script with its source, never read by eye: the 7 pins
of the workflow are those of the base of the branch (40 hexadecimal characters
each); `1.0.2` is what the two installers, the two tools and the image name;
`1.24.0` is the console tree's own file on that base and `1.24.2` that file on
`main` since the sync, compared the same way; the site, the e-mail, Instagram
and the phone number are those of the audit of the site; the emblem is
identical byte for byte to the capture.

**Seen in a browser.** A development sample of the branch on `127.0.0.1:8093`,
with `MYTEL_REMOTE_VERSION=1.0.2`, in Chromium: 34 pictures and 32
measurements — sign-in, downloads and a page not found, in English light at
1366, English dark at 390, Persian dark at 1366 and Persian light at 390; the
overview and the settings in four variants (two languages, light and dark, 1366
and 390), each with its About box; the print sheet; the drawer of a phone in
two languages; the browser client in three variants; the page of a share link
that is not valid in two. No page wider than its window (20 pages); the foot at
the bottom of every page, its text starting where the first card starts (8
pages);
the site in the foot of the menu, inside the drawer of a phone; on paper no
menu, no top bar, no head of the page and no margin of the column; no error of
a page. Not seen: Firefox and Safari; an e-mail in a mail client (its markup is
pinned by a test); the mail of an invitation or of a reset; a banner that
leaves a word alone.

**Left.** Bringing the branch onto `main`: the main session merged
`wp/upstream-sync` there on 2026-12-21 (the console at v1.24.2) while this pass
ran, and ten files are changed on both sides — six sources and documents, and
the four built files of the browser client, which are to be made again after
it (the private hand-off of the pass lists them, and the lines that meet). The
theme on paper: a page in the dark theme prints its dark
colours. The image of a preview. The native clients: surveyed for the hand-off
only, their series not touched. `SECURITY.md`: two confirmations of the owner.
The keys of the catalogues that keep a name with the old product name
(`common.cortendesk`, `nav.about_cortendesk` and the like): not read by anyone,
and renaming them touches fifteen catalogues and the baseline of the optional
ones.

## 12. Sources

- The private run of the brand pass of 2026-12-21 (section 11): its 34
  pictures and its file of measurements; the audit of the site of 2026-12-09
  (`BRAND_AUDIT.md`, private); the hand-off `handoff-brand-site-20261221.md`
  (private).
- The fact sheet of the main session of 2026-12-11 (the two judgements of the
  owner, the browser checks, the facts of the mark).
- `design-system/DESIGN_SYSTEM.md`, `CONTRAST.md`, `DESIGN_DIRECTIONS.md`.
- `docs/DEFECT_REGISTER.md` (DEF-006, DEF-020, DEF-021).
- The history of the default branch (the revisions named above).
- The private captures, opened as images: ten of the console set, ten of the
  public brand set, four of the first set; and three of the captures in the
  repository.
- The private captures of the pass on `wp/fa-polish`, opened as images:
  before and after, in Persian and in English, at 1440 and at 390, and at
  1280, 1366, 1440 and 1536 for the lists; with what the page reported for
  each (the digits in the text, the faces of a node, the corners of a
  control, the box of a field and of its icon, the width of a list in its
  wrapper).
- The fact sheet of the coordinator for the night of 2026-12-11: what was
  seen on the private installation after its second upgrade (section 4; the
  paragraph on the lists in section 8).
- The private shots of the audit of 2026-12-12 (sections 9 and 10): the four
  manifests in eight variants, taken on development samples of the trees named
  there; the measurement file of each run; the contact sheets made from the
  shots and the crops enlarged from them.
- The thirteen reviews of the first pass, the fourteen reports that the seven
  readers of the second reading went through, and the drafts of the fourteen
  readers of the last round (all private).
- The messages of the commits named in sections 9 and 10.
- The two reports of the second readers of 2026-12-13, the crops they enlarged,
  and what the coordinator measured on them (all private): the lists of the
  devices and of the API tokens against their boxes, the lines of the menu of
  the sidebar at rest, and the shots of the seventh pass (66 on a development
  sample, 80 on the installation).
