# Contrast record — MyTel Remote website pages

Measured, not estimated, and measured twice.

**From the tokens.** Every row of the table is computed by `tools/contrast.py`
from the custom properties of the `.mr` block in
`wordpress/mytel-remote-pages/assets/mytel-remote-pages.css`, with the
relative-luminance formula of WCAG 2.2. "Min" is the level a pair has to reach:
4.5:1 for text (1.4.3), 3:1 for a control boundary or a focus ring (1.4.11).
Headings are held to 4.5:1 although large text is allowed 3:1. A colour with
alpha is composited over the surface it lies on, as a browser does. Rows
marked *informational* are exempt from the success criterion and are listed so
that nobody assumes they pass.

**From the rendering.** The table says what the tokens give, not what a rule
really applies. `tools/preview-check.mjs` therefore opens every preview page
in both languages at four widths and reads the computed colour of every piece
of text against the colour composited behind it: at rest, hovered (the
pointer is moved over every link) and focused (Tab through everything). It
also checks that keyboard focus always shows a ring of 2 px or more with 3:1
against what it lies on. This is what caught the worst defect of the package:
the rule `.mr a` outranked the button and skip-link rules, so the primary
button and the skip link painted light-blue text on orange, 1.13:1, while the
table passed. The control selectors now name the link (`.mr a.mr-x`).

Regenerate the table after changing a token or a rule:

```
python website/tools/contrast.py --markdown
```

The same tool without `--markdown` prints the table and exits non-zero when a
required pair is below its threshold, when the stylesheet holds a literal
colour outside the token block (the print styles excepted), when a colour
token is defined that no pair measures, or when a token is defined that the
stylesheet never uses. It needs Python 3.8 or newer and nothing else.

## The design system

```
python website/tools/contrast.py --design-system design-system/CONTRAST.md
```

Seventeen pairs of the table have a namesake in the record of the design
system and reach the same minimum and ratio there (2026-12-10): the pages use
the palette of the dark theme unchanged. That record names two different
pairs "Card border on card", so this pair is left out of the comparison. The
other pairs exist only on these pages (notices on the page surface, tags, the
states of the navigation and of the buttons) and are not part of
`design-system/CONTRAST.md`.

## Not measured

- The print styles (black on white) and the forced-colour styles (the colours
  of the operating system): neither is under the control of the tokens.
- Logotypes: the lock-up and the product mark are brand artwork, exempt from
  1.4.3 and 1.4.11.
- A light theme: the pages have none.
- Embedded in a page of the site: the embedded block carries its own dark
  surface (`.mr` paints `--mytel-page`), so the pairs are the same, but it was
  not rendered inside a real page of mytel.one.

## Pairs

| Foreground on background | Min | Ratio | Where it is used |
|---|---|---|---|
| Body text on page | 4.5 | 18.17 | paragraphs, headings, the language link, the secondary button |
| Body text on card | 4.5 | 15.48 | feature cards |
| Body text on raised surface | 4.5 | 14.13 | the latest release panel: text, headings, file names |
| Secondary text on page | 4.5 | 12.82 | the introduction under the title, the status line, navigation items, the footer |
| Muted text, labels on card | 4.5 | 6.78 | the label above the title of a card |
| Muted text, labels on raised surface | 4.5 | 6.19 | release date, file sizes, the note for administrators |
| Link on page | 4.5 | 11.01 | every link in a section |
| Link on card | 4.5 | 9.38 | links inside a card |
| Link on raised surface | 4.5 | 8.56 | release notes, all releases |
| Link on a neutral notice | 4.5 | 8.99 | the official service is not open yet |
| Link on an info notice | 4.5 | 9.48 | the official service is open, the client does not update itself |
| Link on a warning notice | 4.5 | 9.62 | the installers are not code-signed |
| Link, hovered, on page | 4.5 | 14.88 |  |
| Link, hovered, on card | 4.5 | 12.68 |  |
| Link, hovered, on raised surface | 4.5 | 11.57 |  |
| Link, hovered, on a neutral notice | 4.5 | 12.15 |  |
| Link, hovered, on an info notice | 4.5 | 12.81 |  |
| Link, hovered, on a warning notice | 4.5 | 13.00 |  |
| Text on a neutral notice | 4.5 | 14.83 | the body of the notice |
| Text on an info notice | 4.5 | 15.64 | the body of the notice |
| Text on a warning notice | 4.5 | 15.88 | the body of the notice |
| Text on a success notice | 4.5 | 16.06 | style of the stylesheet; no page prints it today |
| Text on a danger notice | 4.5 | 16.68 | style of the stylesheet; no page prints it today |
| Title of a neutral notice | 4.5 | 6.50 |  |
| Title of an info notice | 4.5 | 9.48 |  |
| Title of a warning notice | 4.5 | 9.54 |  |
| Title of a success notice | 4.5 | 7.91 | style of the stylesheet; no page prints it today |
| Title of a danger notice | 4.5 | 6.06 | style of the stylesheet; no page prints it today |
| Number of a step | 4.5 | 9.48 | the numbered list of the installation steps |
| Current page in the navigation | 4.5 | 8.01 |  |
| Navigation item, hovered | 4.5 | 15.64 | the language link too |
| Tag on the latest release | 4.5 | 4.76 | only the warning tag is printed today |
| Warning tag on the latest release | 4.5 | 7.08 | pre-release, not code-signed |
| Skip link | 4.5 | 9.73 | visible on focus |
| Primary button text, gradient start | 4.5 | 8.45 |  |
| Primary button text, gradient end | 4.5 | 9.73 |  |
| Primary button text, hover start | 4.5 | 9.41 |  |
| Primary button text, hover end | 4.5 | 10.96 |  |
| Primary button text, pressed | 4.5 | 7.68 |  |
| Focus ring on page | 3.0 | 9.73 | links, navigation items, buttons, the brand lock-up |
| Focus ring on card | 3.0 | 8.29 |  |
| Focus ring on raised surface | 3.0 | 7.57 |  |
| Focus ring on a neutral notice | 3.0 | 7.94 |  |
| Focus ring on an info notice | 3.0 | 8.38 |  |
| Focus ring on a warning notice | 3.0 | 8.50 |  |
| Focus ring inside the current navigation item | 3.0 | 8.01 | the ring lies between the page and the tinted item |
| Focus ring inside a hovered navigation item | 3.0 | 8.38 |  |
| Primary button inner focus ring (navy on orange) | 3.0 | 8.45 |  |
| Primary button inner focus ring, gradient end | 3.0 | 9.73 |  |
| Primary button inner focus ring, hover start | 3.0 | 9.41 |  |
| Primary button inner focus ring, hover end | 3.0 | 10.96 |  |
| Primary button inner focus ring, pressed | 3.0 | 7.68 |  |
| Secondary button border on the page | 3.0 | 4.77 |  |
| Secondary button border, hovered | 3.0 | 11.01 | against the page, outside |
| Secondary button border, hovered, inside | 3.0 | 9.38 | against the card fill |
| Language link border on the page | 3.0 | 4.77 |  |
| Language link border, hovered | 3.0 | 4.11 |  |
| Underline of a link on page (informational) | 3.0 | 4.77 | the text colour marks the link; the line is a second mark |
| Underline of a link on card (informational) | 3.0 | 4.07 |  |
| Underline of a link on raised surface (informational) | 3.0 | 3.71 |  |
| Separator above a section, under the header, above the footer (informational) | 3.0 | 1.56 | a divider, nothing to act on |
| Card border against the page (informational) | 3.0 | 1.71 | the fill tells the card from the page |
| Card border on card (informational) | 3.0 | 1.46 |  |
| File border on the latest release (informational) | 3.0 | 1.33 |  |
| File border, hovered (informational) | 3.0 | 8.56 |  |
| Bullet of a list on page (informational) | 3.0 | 11.01 | the list reads as a list without it |
| Status dot on page (informational) | 3.0 | 7.96 | the words next to it say the same |
| Status dot when a release exists (informational) | 3.0 | 8.95 | the words next to it say the same |
