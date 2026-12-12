# Contrast record — MyTel Remote design system

Measured, not estimated: every row is computed from `tokens.css` with the
relative-luminance formula of WCAG 2.2. "Min" is the level a pair has to
reach: 4.5:1 for text (1.4.3), 3:1 for UI boundaries, focus rings and large
text (1.4.11, 2.4.13, 1.4.3 large). Rows marked *informational* are exempt
from the success criterion and are reported so nobody assumes they pass.

Regenerate this file after changing a token:

```
python design-system/tools/contrast.py --markdown
```

The same tool without `--markdown` prints the one-line verdict and exits
non-zero when a required pair falls below its threshold.

| Foreground on background | Min | Dark | Light |
|---|---|---|---|
| Body text on page | 4.5 | 18.17 | 15.68 |
| Body text on card | 4.5 | 15.48 | 17.01 |
| Body text on raised surface | 4.5 | 14.13 | 15.83 |
| Secondary text on page | 4.5 | 12.82 | 8.77 |
| Secondary text on card | 4.5 | 10.92 | 9.51 |
| Secondary text on raised surface | 4.5 | 9.97 | 8.85 |
| Muted text, labels on page | 4.5 | 7.96 | 4.76 |
| Muted text, labels on card | 4.5 | 6.78 | 5.17 |
| Muted text, labels on raised surface | 4.5 | 6.19 | 4.81 |
| Link on page | 4.5 | 11.01 | 5.79 |
| Link on card | 4.5 | 9.38 | 6.28 |
| Link on raised surface | 4.5 | 8.56 | 5.84 |
| Accent text on page | 4.5 | 9.73 | 5.30 |
| Accent text on card | 4.5 | 8.29 | 5.76 |
| Accent text on raised surface | 4.5 | 7.57 | 5.36 |
| Info text on page | 4.5 | 11.01 | 5.79 |
| Info text on card | 4.5 | 9.38 | 6.28 |
| Success text on page | 4.5 | 8.95 | 5.95 |
| Success text on card | 4.5 | 7.62 | 6.45 |
| Warning text on page | 4.5 | 10.92 | 5.00 |
| Warning text on card | 4.5 | 9.30 | 5.43 |
| Danger text on page | 4.5 | 6.60 | 5.25 |
| Danger text on card | 4.5 | 5.62 | 5.69 |
| Neutral status text on card | 4.5 | 6.78 | 5.17 |
| Purple text on card | 4.5 | 6.25 | 7.10 |
| Purple text on page | 4.5 | 7.34 | 6.55 |
| Purple on its tint (badge) (informational) | 4.5 | 4.93 | 5.83 |
| Placeholder in a field | 4.5 | 5.91 | 4.94 |
| Field text on field | 4.5 | 14.13 | 15.83 |
| Text on an accent (info) badge | 4.5 | 6.79 | 5.46 |
| Text on a success badge | 4.5 | 5.80 | 5.49 |
| Text on a warning badge | 4.5 | 7.01 | 4.60 |
| Text on a danger badge | 4.5 | 4.74 | 4.84 |
| Text on an accent badge | 4.5 | 6.55 | 5.18 |
| Text on an alert (info) | 4.5 | 7.64 | 5.62 |
| Text on an alert (success) | 4.5 | 6.42 | 5.80 |
| Text on an alert (warning) | 4.5 | 7.81 | 4.87 |
| Text on an alert (danger) | 4.5 | 5.07 | 5.08 |
| Primary button text, gradient start | 4.5 | 8.45 | 8.45 |
| Primary button text, gradient end | 4.5 | 9.73 | 9.73 |
| Primary button text, hover start | 4.5 | 9.41 | 7.53 |
| Primary button text, hover end | 4.5 | 10.96 | 10.74 |
| Primary button text, pressed | 4.5 | 7.68 | 6.34 |
| Secondary button text, gradient start | 4.5 | 6.28 | 6.28 |
| Secondary button text, gradient end | 4.5 | 4.78 | 4.78 |
| Secondary button text, hover start | 4.5 | 5.02 | 5.02 |
| Secondary button text, hover end | 4.5 | 4.66 | 4.66 |
| White on the brand blue gradient end (not used for text) (informational) | 4.5 | 3.40 | 3.40 |
| Text on a success button | 4.5 | 8.95 | 6.45 |
| Text on a success button, hovered | 4.5 | 10.74 | 4.99 |
| Text on a warning button | 4.5 | 10.92 | 5.43 |
| Text on a warning button, hovered | 4.5 | 12.26 | 6.39 |
| Text on a danger button | 4.5 | 6.60 | 5.69 |
| Text on a danger button, hovered | 4.5 | 7.96 | 4.69 |
| Neutral button text on its fill | 4.5 | 14.13 | 15.83 |
| Neutral button text, hovered | 4.5 | 12.22 | 14.58 |
| Neutral button border on card | 3.0 | 4.07 | 4.03 |
| Neutral button border on the page | 3.0 | 4.77 | 3.72 |
| Card border on card (informational) (informational) | 3.0 | 1.46 | 1.24 |
| Shell: item text, top of sidebar | 4.5 | 9.71 | 9.71 |
| Shell: item text, bottom of sidebar | 4.5 | 10.38 | 10.38 |
| Shell: group label, top of sidebar | 4.5 | 6.05 | 6.05 |
| Shell: group label, bottom of sidebar | 4.5 | 6.47 | 6.47 |
| Shell: active item text, top | 4.5 | 7.29 | 7.29 |
| Shell: active item text, bottom | 4.5 | 8.01 | 8.01 |
| Shell: brand text on sidebar | 4.5 | 17.00 | 17.00 |
| Shell: badge text on sidebar | 4.5 | 7.39 | 7.39 |
| Shell: link on sidebar | 4.5 | 10.30 | 10.30 |
| Chart series 1 on card (informational) | 3.0 | 5.00 | 4.78 |
| Chart series 2 on card (informational) | 3.0 | 8.29 | 3.61 |
| Chart series 3 on card (informational) | 3.0 | 7.62 | 3.49 |
| Chart series 4 on card (informational) | 3.0 | 6.25 | 5.70 |
| Chart series 5 on card (informational) | 3.0 | 9.38 | 6.28 |
| Card border on page (informational) | 3.0 | 1.98 | 1.26 |
| Card border on card (informational) | 3.0 | 1.69 | 1.36 |
| Input border on card | 3.0 | 4.07 | 4.03 |
| Input border on field | 3.0 | 3.71 | 3.75 |
| Strong rule on card | 3.0 | 4.07 | 4.03 |
| Focus ring on page | 3.0 | 9.73 | 4.18 |
| Focus ring on card | 3.0 | 8.29 | 4.54 |
| Focus ring on field | 3.0 | 7.57 | 4.22 |
| Primary button inner focus ring (navy on orange) | 3.0 | 8.45 | 8.45 |
| Focus ring on sidebar | 3.0 | 9.10 | 4.12 |
| Disabled text on card (exempt, reported) (informational) | 4.5 | 3.60 | 2.65 |
| Disabled text in a field (exempt, reported) (informational) | 4.5 | 3.60 | 2.35 |
