#!/usr/bin/env python3
"""Measure the contrast ratios of the MyTel Remote design tokens.

    python design-system/tools/contrast.py              # table, exit 1 on a failure
    python design-system/tools/contrast.py --markdown   # the table for DESIGN_SYSTEM.md
    python design-system/tools/contrast.py --json       # machine-readable

Reads design-system/tokens.css, resolves every token per theme (dark is the
default) and computes WCAG 2.x contrast for the pairs listed in PAIRS. A pair
that must hold (text 4.5:1, UI and focus 3:1) fails the run when it does not.
Colours with alpha are composited over the background they sit on, as a
browser would.
"""

from __future__ import annotations

import argparse
import json
import re
import sys
from pathlib import Path

TOKENS = Path(__file__).resolve().parents[1] / "tokens.css"
TEXT, LARGE, UI = 4.5, 3.0, 3.0

# (what, foreground token, background token or literal, minimum, required)
PAIRS = [
    ("Body text on page", "--mytel-text", "--mytel-page", TEXT, True),
    ("Body text on card", "--mytel-text", "--mytel-card", TEXT, True),
    ("Body text on raised surface", "--mytel-text", "--mytel-card-raised", TEXT, True),
    ("Secondary text on page", "--mytel-text-2", "--mytel-page", TEXT, True),
    ("Secondary text on card", "--mytel-text-2", "--mytel-card", TEXT, True),
    ("Secondary text on raised surface", "--mytel-text-2", "--mytel-card-raised", TEXT, True),
    ("Muted text, labels on page", "--mytel-text-3", "--mytel-page", TEXT, True),
    ("Muted text, labels on card", "--mytel-text-3", "--mytel-card", TEXT, True),
    ("Muted text, labels on raised surface", "--mytel-text-3", "--mytel-card-raised", TEXT, True),
    ("Link on page", "--mytel-link", "--mytel-page", TEXT, True),
    ("Link on card", "--mytel-link", "--mytel-card", TEXT, True),
    ("Link on raised surface", "--mytel-link", "--mytel-card-raised", TEXT, True),
    ("Accent text on page", "--mytel-accent-ink", "--mytel-page", TEXT, True),
    ("Accent text on card", "--mytel-accent-ink", "--mytel-card", TEXT, True),
    ("Accent text on raised surface", "--mytel-accent-ink", "--mytel-card-raised", TEXT, True),
    ("Info text on page", "--mytel-info", "--mytel-page", TEXT, True),
    ("Info text on card", "--mytel-info", "--mytel-card", TEXT, True),
    ("Success text on page", "--mytel-success", "--mytel-page", TEXT, True),
    ("Success text on card", "--mytel-success", "--mytel-card", TEXT, True),
    ("Warning text on page", "--mytel-warning", "--mytel-page", TEXT, True),
    ("Warning text on card", "--mytel-warning", "--mytel-card", TEXT, True),
    ("Danger text on page", "--mytel-danger", "--mytel-page", TEXT, True),
    ("Danger text on card", "--mytel-danger", "--mytel-card", TEXT, True),
    ("Neutral status text on card", "--mytel-neutral", "--mytel-card", TEXT, True),
    ("Purple text on card", "--mytel-purple", "--mytel-card", TEXT, True),
    ("Purple text on page", "--mytel-purple", "--mytel-page", TEXT, True),
    ("Purple on its tint (badge)", "--mytel-purple", "--mytel-purple-soft:--mytel-card", TEXT, False),
    ("Placeholder in a field", "--mytel-field-placeholder", "--mytel-field-bg", TEXT, True),
    ("Field text on field", "--mytel-text", "--mytel-field-bg", TEXT, True),
    ("Text on an accent (info) badge", "--mytel-info", "--mytel-info-soft:--mytel-card", TEXT, True),
    ("Text on a success badge", "--mytel-success", "--mytel-success-soft:--mytel-card", TEXT, True),
    ("Text on a warning badge", "--mytel-warning", "--mytel-warning-soft:--mytel-card", TEXT, True),
    ("Text on a danger badge", "--mytel-danger", "--mytel-danger-soft:--mytel-card", TEXT, True),
    ("Text on an accent badge", "--mytel-accent-ink", "--mytel-accent-soft:--mytel-card", TEXT, True),
    ("Text on an alert (info)", "--mytel-info", "--mytel-info-bg:--mytel-card", TEXT, True),
    ("Text on an alert (success)", "--mytel-success", "--mytel-success-bg:--mytel-card", TEXT, True),
    ("Text on an alert (warning)", "--mytel-warning", "--mytel-warning-bg:--mytel-card", TEXT, True),
    ("Text on an alert (danger)", "--mytel-danger", "--mytel-danger-bg:--mytel-card", TEXT, True),
    ("Primary button text, gradient start", "--mytel-on-accent", "--mytel-gradient-orange-a", TEXT, True),
    ("Primary button text, gradient end", "--mytel-on-accent", "--mytel-gradient-orange-b", TEXT, True),
    ("Primary button text, hover start", "--mytel-on-accent", "--mytel-accent-hover-a", TEXT, True),
    ("Primary button text, hover end", "--mytel-on-accent", "--mytel-accent-hover-b", TEXT, True),
    ("Primary button text, pressed", "--mytel-on-accent", "--mytel-accent-active", TEXT, True),
    ("Secondary button text, gradient start", "--mytel-on-brand", "--mytel-action-blue-a", TEXT, True),
    ("Secondary button text, gradient end", "--mytel-on-brand", "--mytel-action-blue-b", TEXT, True),
    ("Secondary button text, hover start", "--mytel-on-brand", "--mytel-action-blue-hover-a", TEXT, True),
    ("Secondary button text, hover end", "--mytel-on-brand", "--mytel-action-blue-hover-b", TEXT, True),
    ("White on the brand blue gradient end (not used for text)", "--mytel-on-brand", "--mytel-gradient-blue-b", TEXT, False),
    ("Text on a success button", "--mytel-on-status", "--mytel-success", TEXT, True),
    ("Text on a success button, hovered", "--mytel-on-status", "--mytel-success-hover", TEXT, True),
    ("Text on a warning button", "--mytel-on-status", "--mytel-warning", TEXT, True),
    ("Text on a warning button, hovered", "--mytel-on-status", "--mytel-warning-hover", TEXT, True),
    ("Text on a danger button", "--mytel-on-status", "--mytel-danger", TEXT, True),
    ("Text on a danger button, hovered", "--mytel-on-status", "--mytel-danger-hover", TEXT, True),
    ("Neutral button text on its fill", "--mytel-text", "--mytel-card-raised", TEXT, True),
    ("Neutral button text, hovered", "--mytel-text", "--mytel-card-hover", TEXT, True),
    ("Neutral button border on card", "--mytel-field-border", "--mytel-card", UI, True),
    ("Neutral button border on the page", "--mytel-field-border", "--mytel-page", UI, True),
    ("Card border on card (informational)", "--mytel-card-border", "--mytel-card", UI, False),
    ("Shell: item text, top of sidebar", "--mytel-shell-text-2", "--mytel-shell-a", TEXT, True),
    ("Shell: item text, bottom of sidebar", "--mytel-shell-text-2", "--mytel-shell-b", TEXT, True),
    ("Shell: group label, top of sidebar", "--mytel-shell-text-3", "--mytel-shell-a", TEXT, True),
    ("Shell: group label, bottom of sidebar", "--mytel-shell-text-3", "--mytel-shell-b", TEXT, True),
    ("Shell: active item text, top", "--mytel-shell-active-text", "--mytel-shell-active-bg:--mytel-shell-a", TEXT, True),
    ("Shell: active item text, bottom", "--mytel-shell-active-text", "--mytel-shell-active-bg:--mytel-shell-b", TEXT, True),
    ("Shell: brand text on sidebar", "--mytel-shell-text", "--mytel-shell-a", TEXT, True),
    ("Shell: badge text on sidebar", "--mytel-shell-text-2", "--mytel-shell-badge-bg:--mytel-shell-a", TEXT, True),
    ("Shell: link on sidebar", "--mytel-blue", "--mytel-shell-a", TEXT, True),
    ("Chart series 1 on card", "--mytel-chart-1", "--mytel-card", UI, False),
    ("Chart series 2 on card", "--mytel-chart-2", "--mytel-card", UI, False),
    ("Chart series 3 on card", "--mytel-chart-3", "--mytel-card", UI, False),
    ("Chart series 4 on card", "--mytel-chart-4", "--mytel-card", UI, False),
    ("Chart series 5 on card", "--mytel-chart-5", "--mytel-card", UI, False),
    ("Card border on page", "--mytel-rule", "--mytel-page", UI, False),
    ("Card border on card", "--mytel-rule", "--mytel-card", UI, False),
    ("Input border on card", "--mytel-field-border", "--mytel-card", UI, True),
    ("Input border on field", "--mytel-field-border", "--mytel-field-bg", UI, True),
    ("Strong rule on card", "--mytel-rule-strong", "--mytel-card", UI, True),
    ("Focus ring on page", "--mytel-focus", "--mytel-page", UI, True),
    ("Focus ring on card", "--mytel-focus", "--mytel-card", UI, True),
    ("Focus ring on field", "--mytel-focus", "--mytel-field-bg", UI, True),
    ("Primary button inner focus ring (navy on orange)", "--mytel-on-accent", "--mytel-gradient-orange-a", UI, True),
    ("Focus ring on sidebar", "--mytel-focus", "--mytel-shell-a", UI, True),
    ("Disabled text on card (exempt, reported)", "--mytel-text-disabled", "--mytel-card", TEXT, False),
    ("Disabled text in a field (exempt, reported)", "--mytel-text-disabled", "--mytel-field-bg-disabled", TEXT, False),
]


def parse(path: Path) -> dict[str, dict[str, str]]:
    css = re.sub(r"/\*.*?\*/", "", path.read_text(encoding="utf-8"), flags=re.S)
    themes = {"dark": {}, "light": {}}
    for selector, body in re.findall(r"([^{}]+)\{([^{}]*)\}", css):
        declarations = dict(
            (name.strip(), value.strip())
            for name, value in re.findall(r"(--[\w-]+)\s*:\s*([^;]+);", body)
        )
        for theme in themes:
            selectors = [s.strip() for s in selector.split(",")]
            on = ":root" in selectors or f'[data-bs-theme="{theme}"]' in selectors
            if on:
                themes[theme].update(declarations)
    return themes


def resolve(themes: dict[str, dict[str, str]], value: str) -> str:
    """Replace var() references by their value, in the dark theme (brand and
    primitive tokens are theme-independent; semantic tokens are literals)."""
    seen = set()
    while "var(" in value:
        name = re.search(r"var\((--[\w-]+)\)", value).group(1)
        if name in seen or name not in themes["dark"]:
            break
        seen.add(name)
        value = value.replace(f"var({name})", themes["dark"][name])
    return value.strip()


def colour(themes, value: str) -> tuple[float, float, float, float]:
    value = resolve(themes, value)
    m = re.fullmatch(r"rgba?\(([^)]+)\)", value)
    if m:
        parts = [float(p) for p in re.split(r"[ ,/]+", m.group(1).strip()) if p]
        return parts[0] / 255, parts[1] / 255, parts[2] / 255, parts[3] if len(parts) > 3 else 1.0
    m = re.fullmatch(r"#([0-9a-fA-F]{3,8})", value)
    if not m:
        raise SystemExit(f"cannot read colour: {value}")
    hex_ = m.group(1)
    if len(hex_) == 3:
        hex_ = "".join(c * 2 for c in hex_)
    if len(hex_) == 8:
        return (int(hex_[0:2], 16) / 255, int(hex_[2:4], 16) / 255, int(hex_[4:6], 16) / 255,
                int(hex_[6:8], 16) / 255)
    return int(hex_[0:2], 16) / 255, int(hex_[2:4], 16) / 255, int(hex_[4:6], 16) / 255, 1.0


def background(themes, theme: str, spec: str) -> tuple[float, float, float]:
    """A colour, or 'colour:under' for a translucent colour over a surface."""
    if ":" in spec:
        over, under = spec.split(":", 1)
        base = background(themes, theme, under)
        r, g, b, a = colour(themes, themes[theme].get(over, over))
        return tuple(a * c + (1 - a) * d for c, d in zip((r, g, b), base))  # type: ignore[return-value]
    value = themes[theme].get(spec, spec)
    return colour(themes, value)[:3]  # type: ignore[return-value]


def luminance(rgb) -> float:
    channel = lambda c: c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4  # noqa: E731
    r, g, b = (channel(c) for c in rgb)
    return 0.2126 * r + 0.7152 * g + 0.0722 * b


def ratio(fg, bg) -> float:
    a, b = sorted((luminance(fg), luminance(bg)), reverse=True)
    return (a + 0.05) / (b + 0.05)


def measure(themes) -> list[dict]:
    rows = []
    for label, fg, bg, minimum, required in PAIRS:
        row = {"pair": label, "minimum": minimum, "required": required}
        for theme in ("dark", "light"):
            front = background(themes, theme, themes[theme].get(fg, fg))
            row[theme] = round(ratio(front, background(themes, theme, bg)), 2)
        row["ok"] = row["dark"] >= minimum and row["light"] >= minimum
        rows.append(row)
    return rows


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__.split("\n\n")[0])
    parser.add_argument("--markdown", action="store_true", help="print a Markdown table")
    parser.add_argument("--json", action="store_true", help="print JSON")
    args = parser.parse_args()

    themes = parse(TOKENS)
    rows = measure(themes)
    failed = [r for r in rows if r["required"] and not r["ok"]]

    if args.json:
        print(json.dumps(rows, ensure_ascii=False, indent=1))
    elif args.markdown:
        print("| Foreground on background | Min | Dark | Light |")
        print("|---|---|---|---|")
        for r in rows:
            note = "" if r["required"] else " (informational)"
            print(f"| {r['pair']}{note} | {r['minimum']:.1f} | {r['dark']:.2f} | {r['light']:.2f} |")
    else:
        print(f"{'pair':<58}{'min':>5}{'dark':>8}{'light':>8}")
        for r in rows:
            flag = "" if r["ok"] or not r["required"] else "  FAIL"
            print(f"{r['pair'][:57]:<58}{r['minimum']:>5.1f}{r['dark']:>8.2f}{r['light']:>8.2f}{flag}")

    checked = [r for r in rows if r["required"]]
    print(f"\n{len(checked)} required pairs, {len(failed)} below threshold; "
          f"{len(rows) - len(checked)} informational", file=sys.stderr)
    return 1 if failed else 0


if __name__ == "__main__":
    raise SystemExit(main())
