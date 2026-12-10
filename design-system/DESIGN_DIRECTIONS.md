# MyTel Remote — design directions and decision

Status: decided (2026-12-10). Author: the design package. The scores are a
design judgement by the author of the five mock-ups, not an independent
review; the measured checks in "What was actually checked" are facts.

## What was compared

Five static mock-ups of the dashboard, all built from one source so they show
the same content, the same brand tokens and the same official emblem:

| # | Direction | File | Native theme |
|---|---|---|---|
| 1 | Premium enterprise administration | `directions/01-enterprise-admin.html` | light, navy rail |
| 2 | Minimal professional remote support | `directions/02-support-desk.html` | light |
| 3 | High-density network operations | `directions/03-network-operations.html` | dark |
| 4 | Modern corporate SaaS | `directions/04-corporate-saas.html` | light |
| 5 | MyTel hybrid | `directions/05-mytel-hybrid.html` | dark |

- Content: 128 devices (94 online), 12 users, 3 live sessions, 41 connections
  today, 2 alarms, 14 days of connections, platforms, connection paths, client
  versions, 2 alerts. These are the widgets the real dashboard renders.
- Open a file with `?lang=fa&theme=light` (or `en` / `dark`).
- Rebuild: `python design-system/directions/directions.py`.
- Screenshots: `directions/screenshots/<file>-<lang>-<theme>-<size>.png`,
  1440×900 and 390×844, English (LTR) and Persian (RTL). They are captures of
  the mock-ups, **not** product screens; product screens are in
  `screenshots/`.

## The five, in one paragraph each

**1 — Enterprise administration.** Navy rail, light content, bordered white
cards, the accent reserved for the active item and the primary action. Calm
and easy to learn. Its weakness is character: swap the logo and it is any
admin template, and the light content area leaves the MyTel identity in the
sidebar only.

**2 — Remote support.** Icon rail, a "connect to a device" bar first, live
sessions as large cards, hairlines instead of cards, almost no colour. The
best flow for a technician and the closest to the native client's mental
model. It hides administration behind unlabelled icons, pushes analytics below
the fold, and carries the least brand.

**3 — Network operations.** 13 px type, a counter strip, a dense device table
with a Connect action on every row. The most information per screen and the
fastest path from "which device" to "connect". It reads as a monitoring tool,
the rows are below touch-target size, and dense 13 px Persian is tiring.

**4 — Corporate SaaS.** Top tabs, a greeting, 20 px cards with icon bubbles,
pill controls, a "devices waiting for approval" banner. Polished and
friendly. Horizontal tabs cannot carry fifteen destinations, the phone
navigation has no visible menu, and nothing in it resembles the site or the
native client.

**5 — MyTel hybrid.** The brand navy shell with the app-icon lock-up, a
labelled sidebar for administrators, a quick-connect bar in the top bar for
technicians, KPI tiles with sparklines, and the brand's card geometry. It
borrows: the connect bar and session-first order from 2, the direct
"connect" affordance and tabular numbers from 3, the approval banner idea and
the round card geometry from 4.

## Scores

Scale 1 (poor) to 5 (excellent). Weighted total = Σ score × weight.

| Criterion | Weight | 1 Enterprise | 2 Support | 3 Operations | 4 SaaS | 5 Hybrid |
|---|---|---|---|---|---|---|
| Brand consistency | 25 % | 4.0 | 3.0 | 3.3 | 3.4 | **4.6** |
| Usability and customer workflow | 25 % | 3.8 | 3.9 | 3.8 | 3.0 | **4.4** |
| Professional visual quality | 20 % | 3.6 | 3.8 | 3.3 | 4.0 | **4.3** |
| Persian / English typography | 10 % | 3.8 | 3.9 | 3.2 | 3.9 | **4.4** |
| Responsive and accessibility | 10 % | 4.0 | 3.5 | 3.3 | 3.6 | **4.2** |
| Native / web consistency | 10 % | 3.5 | 4.3 | 3.9 | 2.8 | **4.2** |
| **Weighted total** | | 3.80 | 3.66 | 3.48 | 3.43 | **4.39** |

Why the leader wins, criterion by criterion:

- **Brand.** Only 5 puts the MyTel marks, the navy surfaces, the orange
  primary action with navy text and the blue-to-orange active marker in one
  coherent screen, and it holds in light and in dark.
- **Workflow.** It is the only one that serves both people who use the
  console: the administrator (every destination labelled and grouped) and the
  technician (type an ID, connect, see live sessions first).
- **Visual quality.** 4 is marginally more decorative, 2 more airy; 5 keeps
  the brand card geometry without heavy gradients or glass.
- **Typography.** Same faces in all five; 5 and 2 give Persian the line height
  and label room it needs. 3 is the weakest: dense small Persian.
- **Responsive and accessibility.** 5, 1 and 2 reach the phone without
  horizontal overflow; 3's rows and 2's icon-only rail are the weak points.
- **Native consistency.** The native client is "ID → connect" plus a device
  tree; 2 and 5 match that model, 4 does not.

## What was actually checked

- 24 screenshots taken in the in-app browser (Chromium): 5 directions ×
  (LTR 1440×900, RTL 1440×900, LTR 390×844, RTL 390×844), plus the hybrid in
  the other theme at both sizes (4 more).
- Horizontal overflow measured in the page on every capture: 0 px on all 24.
- `rtl-design` detector on the folder: 0 errors, 18 warnings, all reviewed:
  five `dir="ltr"` warnings are the English default of bilingual files whose
  script sets `dir` from the language (Persian is never laid out LTR); the
  line-height warnings point at the Latin default, with `html[lang="fa"]`
  rules setting 1.8 for body text and 1.5 for headings.
- 125 Persian UI strings in the mock-ups: no Arabic yeh/kaf, no Arabic-Indic
  digits, `fa_lint.py` reports 0 issues.
- Not checked: other browsers, real devices, screen readers, keyboard-only
  walks, contrast in the mock-ups (it is measured for the design system, see
  `DESIGN_SYSTEM.md`).

## Decision

**Direction 5, the MyTel hybrid, is implemented** as the design system
(`tokens.css`, `mytel*.css`) and the application shell.

Taken from the others on the way:

- From 2: the quick-connect bar (it uses the existing `/webclient?id=` route)
  and active sessions placed above the analytics.
- From 3: a direct connect action where a device is listed, tabular numerals
  for every count.
- From 4: the pending-approval prompt as a banner above the KPI tiles, the
  20 px card radius (which is also the MyTel.one card radius).

Left out on purpose: the icon-only rail (unlabelled navigation), 13 px body
text, top-tab navigation, and decorative gradients beyond the brand's two
action gradients.
