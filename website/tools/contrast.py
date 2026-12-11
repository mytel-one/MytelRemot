#!/usr/bin/env python3
"""Measure the contrast of every colour pair the MyTel Remote website pages use.

    python website/tools/contrast.py                        # verdict, exit 1 on a failure
    python website/tools/contrast.py --markdown             # the table for website/CONTRAST.md
    python website/tools/contrast.py --json                 # machine-readable
    python website/tools/contrast.py --design-system FILE   # also compare with that record

The tokens are read from the plugin stylesheet itself (the custom properties
of the `.mr` block), so the measurement cannot drift from the pages. Colours
with alpha are composited over what they sit on, as a browser does. The pages
are dark in both languages, so there is one ratio column.

The run fails when a required pair is below its threshold (4.5:1 for text,
3:1 for a control boundary or a focus ring), when the stylesheet holds a
literal colour outside the token block (the print styles excepted), when a
colour token is defined that no pair measures, or when a token is defined that
the stylesheet never uses. With --design-system, every pair that has a
namesake in that record must have the same minimum and the same dark ratio:
that proves the pages use the palette of the design system unchanged.
"""

from __future__ import annotations

import argparse
import json
import re
import sys
from pathlib import Path

CSS = Path(__file__).resolve().parents[1] / "wordpress" / "mytel-remote-pages" / "assets" / "mytel-remote-pages.css"
TEXT, UI = 4.5, 3.0
NOTICE = "style of the stylesheet; no page prints it today"

# Colours that are not a pair of anything that has to be told apart.
NOT_A_PAIR = {
    "--mytel-shadow-accent": "the shadow under the primary button",
}

# (name, foreground token, background (a token, or "tint:surface"), minimum, required, where)
PAGE, CARD, RAISED = "--mytel-page", "--mytel-card", "--mytel-card-raised"
TEXT_, TEXT_2, TEXT_3 = "--mytel-text", "--mytel-text-2", "--mytel-text-3"
LINK, HOVER = "--mytel-link", "--mytel-link-hover"
NEUTRAL, INFO, WARNING = "--mytel-neutral-soft:" + PAGE, "--mytel-info-bg:" + PAGE, "--mytel-warning-bg:" + PAGE
SUCCESS, DANGER = "--mytel-success-bg:" + PAGE, "--mytel-danger-bg:" + PAGE
NAV_HOVER, NAV_CURRENT = "--mytel-info-bg:" + PAGE, "--mytel-accent-soft:" + PAGE
FILL_A, FILL_B = "--mytel-gradient-orange-a", "--mytel-gradient-orange-b"
HOVER_A, HOVER_B, PRESSED = "--mytel-accent-hover-a", "--mytel-accent-hover-b", "--mytel-accent-active"
INK, RING = "--mytel-on-accent", "--mytel-focus"
RULE, EDGE = "--mytel-rule-strong", "--mytel-rule-soft"

PAIRS = [
    ("Body text on page", TEXT_, PAGE, TEXT, True, "paragraphs, headings, the language link, the secondary button"),
    ("Body text on card", TEXT_, CARD, TEXT, True, "feature cards"),
    ("Body text on raised surface", TEXT_, RAISED, TEXT, True, "the latest release panel: text, headings, file names"),
    ("Secondary text on page", TEXT_2, PAGE, TEXT, True, "the introduction under the title, the status line, navigation items, the footer"),
    ("Muted text, labels on card", TEXT_3, CARD, TEXT, True, "the label above the title of a card"),
    ("Muted text, labels on raised surface", TEXT_3, RAISED, TEXT, True, "release date, file sizes, the note for administrators"),
    ("Link on page", LINK, PAGE, TEXT, True, "every link in a section"),
    ("Link on card", LINK, CARD, TEXT, True, "links inside a card"),
    ("Link on raised surface", LINK, RAISED, TEXT, True, "release notes, all releases"),
    ("Link on a neutral notice", LINK, NEUTRAL, TEXT, True, "the official service is not open yet"),
    ("Link on an info notice", LINK, INFO, TEXT, True, "the official service is open, the client does not update itself"),
    ("Link on a warning notice", LINK, WARNING, TEXT, True, "the installers are not code-signed"),
    ("Link, hovered, on page", HOVER, PAGE, TEXT, True, ""),
    ("Link, hovered, on card", HOVER, CARD, TEXT, True, ""),
    ("Link, hovered, on raised surface", HOVER, RAISED, TEXT, True, ""),
    ("Link, hovered, on a neutral notice", HOVER, NEUTRAL, TEXT, True, ""),
    ("Link, hovered, on an info notice", HOVER, INFO, TEXT, True, ""),
    ("Link, hovered, on a warning notice", HOVER, WARNING, TEXT, True, ""),
    ("Text on a neutral notice", TEXT_, NEUTRAL, TEXT, True, "the body of the notice"),
    ("Text on an info notice", TEXT_, INFO, TEXT, True, "the body of the notice"),
    ("Text on a warning notice", TEXT_, WARNING, TEXT, True, "the body of the notice"),
    ("Text on a success notice", TEXT_, SUCCESS, TEXT, True, NOTICE),
    ("Text on a danger notice", TEXT_, DANGER, TEXT, True, NOTICE),
    ("Title of a neutral notice", "--mytel-neutral", NEUTRAL, TEXT, True, ""),
    ("Title of an info notice", "--mytel-info", INFO, TEXT, True, ""),
    ("Title of a warning notice", "--mytel-warning", WARNING, TEXT, True, ""),
    ("Title of a success notice", "--mytel-success", SUCCESS, TEXT, True, NOTICE),
    ("Title of a danger notice", "--mytel-danger", DANGER, TEXT, True, NOTICE),
    ("Number of a step", "--mytel-info", INFO, TEXT, True, "the numbered list of the installation steps"),
    ("Current page in the navigation", "--mytel-accent-ink", NAV_CURRENT, TEXT, True, ""),
    ("Navigation item, hovered", TEXT_, NAV_HOVER, TEXT, True, "the language link too"),
    ("Tag on the latest release", "--mytel-neutral", "--mytel-neutral-soft:" + RAISED, TEXT, True,
     "only the warning tag is printed today"),
    ("Warning tag on the latest release", "--mytel-warning", "--mytel-warning-bg:" + RAISED, TEXT, True, "pre-release, not code-signed"),
    ("Skip link", INK, "--mytel-accent-ink", TEXT, True, "visible on focus"),
    ("Primary button text, gradient start", INK, FILL_A, TEXT, True, ""),
    ("Primary button text, gradient end", INK, FILL_B, TEXT, True, ""),
    ("Primary button text, hover start", INK, HOVER_A, TEXT, True, ""),
    ("Primary button text, hover end", INK, HOVER_B, TEXT, True, ""),
    ("Primary button text, pressed", INK, PRESSED, TEXT, True, ""),
    ("Focus ring on page", RING, PAGE, UI, True, "links, navigation items, buttons, the brand lock-up"),
    ("Focus ring on card", RING, CARD, UI, True, ""),
    ("Focus ring on raised surface", RING, RAISED, UI, True, ""),
    ("Focus ring on a neutral notice", RING, NEUTRAL, UI, True, ""),
    ("Focus ring on an info notice", RING, INFO, UI, True, ""),
    ("Focus ring on a warning notice", RING, WARNING, UI, True, ""),
    ("Focus ring inside the current navigation item", RING, NAV_CURRENT, UI, True, "the ring lies between the page and the tinted item"),
    ("Focus ring inside a hovered navigation item", RING, NAV_HOVER, UI, True, ""),
    ("Primary button inner focus ring (navy on orange)", INK, FILL_A, UI, True, ""),
    ("Primary button inner focus ring, gradient end", INK, FILL_B, UI, True, ""),
    ("Primary button inner focus ring, hover start", INK, HOVER_A, UI, True, ""),
    ("Primary button inner focus ring, hover end", INK, HOVER_B, UI, True, ""),
    ("Primary button inner focus ring, pressed", INK, PRESSED, UI, True, ""),
    ("Secondary button border on the page", RULE, PAGE, UI, True, ""),
    ("Secondary button border, hovered", LINK, PAGE, UI, True, "against the page, outside"),
    ("Secondary button border, hovered, inside", LINK, CARD, UI, True, "against the card fill"),
    ("Language link border on the page", RULE, PAGE, UI, True, ""),
    ("Language link border, hovered", RULE, NAV_HOVER, UI, True, ""),
    ("Underline of a link on page", RULE, PAGE, UI, False, "the text colour marks the link; the line is a second mark"),
    ("Underline of a link on card", RULE, CARD, UI, False, ""),
    ("Underline of a link on raised surface", RULE, RAISED, UI, False, ""),
    ("Separator above a section, under the header, above the footer", EDGE, PAGE, UI, False, "a divider, nothing to act on"),
    ("Card border against the page", "--mytel-card-border", PAGE, UI, False, "the fill tells the card from the page"),
    ("Card border on card", "--mytel-card-border", CARD, UI, False, ""),
    ("File border on the latest release", "--mytel-card-border", RAISED, UI, False, ""),
    ("File border, hovered", LINK, RAISED, UI, False, ""),
    ("Bullet of a list on page", LINK, PAGE, UI, False, "the list reads as a list without it"),
    ("Status dot on page", "--mytel-neutral", PAGE, UI, False, "the words next to it say the same"),
    ("Status dot when a release exists", "--mytel-success", PAGE, UI, False, "the words next to it say the same"),
]


def strip_comments(css: str) -> str:
    return re.sub(r"/\*.*?\*/", "", css, flags=re.S)


def cut_block(css: str, start: str) -> tuple[str, str]:
    """Remove the block that starts with `start` (balanced braces): (rest, block)."""
    at = css.index(start)
    depth, index = 0, at
    while True:
        if css[index] == "{":
            depth += 1
        elif css[index] == "}":
            depth -= 1
            if depth == 0:
                break
        index += 1
    return css[:at] + css[index + 1:], css[at:index + 1]


def parse(css: str) -> dict[str, str]:
    _, block = cut_block(css, "\n.mr {")
    return dict(re.findall(r"(--mytel-[a-z0-9-]+):\s*([^;]+);", block))


def colour(values: dict[str, str], value: str) -> tuple[float, float, float, float]:
    value = value.strip()
    var = re.fullmatch(r"var\((--mytel-[a-z0-9-]+)\)", value)
    if var:
        return colour(values, values[var.group(1)])
    m = re.fullmatch(r"rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([0-9.]+)\s*)?\)", value)
    if m:
        return int(m[1]) / 255, int(m[2]) / 255, int(m[3]) / 255, float(m[4]) if m[4] else 1.0
    m = re.fullmatch(r"#([0-9a-f]{6})", value)
    if m:
        return int(m[1][0:2], 16) / 255, int(m[1][2:4], 16) / 255, int(m[1][4:6], 16) / 255, 1.0
    raise SystemExit(f"cannot read colour: {value}")


def is_colour(value: str) -> bool:
    if "var(" in value:  # a reference to another token, judged by its own name
        return False
    try:
        colour({}, value)
    except SystemExit:
        return False
    return True


def background(values: dict[str, str], spec: str) -> tuple[float, float, float, float]:
    """A token, or "tint:surface" for a translucent colour over a surface."""
    if ":" in spec:
        tint, under = spec.split(":", 1)
        r, g, b, a = colour(values, values.get(tint, tint))
        base = background(values, under)
        return (a * r + (1 - a) * base[0], a * g + (1 - a) * base[1], a * b + (1 - a) * base[2], 1.0)
    return colour(values, values.get(spec, spec))


def luminance(rgb: tuple[float, ...]) -> float:
    channel = lambda c: c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4  # noqa: E731
    r, g, b = (channel(c) for c in rgb[:3])
    return 0.2126 * r + 0.7152 * g + 0.0722 * b


def ratio(fg: tuple[float, ...], bg: tuple[float, ...]) -> float:
    a, b = sorted((luminance(fg), luminance(bg)), reverse=True)
    return (a + 0.05) / (b + 0.05)


def measure(values: dict[str, str]) -> list[dict]:
    rows = []
    for name, fg, bg, minimum, required, where in PAIRS:
        front = colour(values, values.get(fg, fg))
        back = background(values, bg)
        if front[3] < 1:  # a translucent ink over its surface
            front = (front[3] * front[0] + (1 - front[3]) * back[0], front[3] * front[1] + (1 - front[3]) * back[1],
                     front[3] * front[2] + (1 - front[3]) * back[2], 1.0)
        value = round(ratio(front, back), 2)
        rows.append({"pair": name, "minimum": minimum, "ratio": value, "ok": value >= minimum,
                     "required": required, "where": where})
    return rows


def stylesheet_problems(css: str, values: dict[str, str]) -> list[str]:
    """What would let a colour escape the measurement."""
    problems = []
    rest, block = cut_block(css, "\n.mr {")
    for name, value in values.items():
        if re.search(r"var\(" + re.escape(name) + r"\)", block.replace(name + ":", "", 1) + rest):
            continue
        problems.append(f"token defined but never used: {name}")
    measured = {part for _, fg, bg, _, _, _ in PAIRS for part in (fg, *re.split("[:]", bg))}
    for name in sorted(measured):  # a brand token is measured through the token that refers to it
        var = re.fullmatch(r"var\((--mytel-[a-z0-9-]+)\)", values.get(name, ""))
        if var:
            measured.add(var.group(1))
    colours = {name for name, value in values.items() if is_colour(value) or re.fullmatch(r"var\(--mytel-[a-z0-9-]+\)", value)}
    for name in sorted(colours - measured - set(NOT_A_PAIR)):
        problems.append(f"colour token that no pair measures: {name}")
    if "print {" in rest:
        rest, _ = cut_block(rest, "@media print {")
    literal = re.search(r"#[0-9a-fA-F]{3,8}\b|rgba?\(", rest)
    if literal:
        problems.append(f"literal colour outside the token block: {literal.group(0)}")
    return problems


def design_system(path: Path, rows: list[dict]) -> tuple[list[str], int, list[str]]:
    """Compare with a record of the design system, pair by namesake pair.

    Returns (problems, number of pairs compared, names that record uses for two
    different pairs; those are left out, because either could be meant).
    """
    theirs: dict[str, list[tuple[float, float]]] = {}
    for line in path.read_text(encoding="utf-8").splitlines():
        cells = [cell.strip() for cell in line.split("|")[1:-1]]
        if len(cells) == 4 and re.fullmatch(r"[0-9.]+", cells[1]) and re.fullmatch(r"[0-9.]+", cells[2]):
            theirs.setdefault(re.sub(r"( \(informational\))+", "", cells[0]), []).append((float(cells[1]), float(cells[2])))
    problems, compared, ambiguous = [], 0, []
    for row in rows:
        entries = theirs.get(row["pair"], [])
        if not entries:
            continue
        if len(entries) > 1:
            ambiguous.append(row["pair"])
            continue
        compared += 1
        minimum, dark = entries[0]
        if abs(minimum - row["minimum"]) > 0.001 or abs(dark - row["ratio"]) > 0.005:
            problems.append(f"differs from {path.name}: {row['pair']} is {row['ratio']:.2f} (min {row['minimum']:.1f}) here, "
                            f"{dark:.2f} (min {minimum:.1f}) there")
    return problems, compared, ambiguous


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__.split("\n\n")[0])
    parser.add_argument("--markdown", action="store_true", help="print a Markdown table")
    parser.add_argument("--json", action="store_true", help="print JSON")
    parser.add_argument("--design-system", type=Path, help="a CONTRAST.md to compare with, pair by namesake")
    args = parser.parse_args()

    css = strip_comments(CSS.read_text(encoding="utf-8"))
    values = parse(css)
    rows = measure(values)
    failed = [r for r in rows if r["required"] and not r["ok"]]
    problems = stylesheet_problems(css, values)
    compared, differing, ambiguous = 0, 0, []
    if args.design_system:
        extra, compared, ambiguous = design_system(args.design_system, rows)
        differing = len(extra)
        problems += extra

    if args.json:
        print(json.dumps(rows, ensure_ascii=False, indent=1))
    elif args.markdown:
        print("| Foreground on background | Min | Ratio | Where it is used |")
        print("|---|---|---|---|")
        for r in rows:
            note = "" if r["required"] else " (informational)"
            print(f"| {r['pair']}{note} | {r['minimum']:.1f} | {r['ratio']:.2f} | {r['where']} |")
    else:
        print(f"{'pair':<66}{'min':>5}{'ratio':>8}")
        for r in rows:
            flag = "  FAIL" if r["required"] and not r["ok"] else ""
            print(f"{r['pair'][:65]:<66}{r['minimum']:>5.1f}{r['ratio']:>8.2f}{flag}")

    required = [r for r in rows if r["required"]]
    print(f"\n{len(rows)} pairs, {len(required)} required, {len(failed)} required pairs below threshold, "
          f"{len(rows) - len(required)} informational", file=sys.stderr)
    if args.design_system:
        print(f"{compared} pairs have a namesake in {args.design_system.name}: "
              f"{'the same minimum and ratio' if not differing else str(differing) + ' differ'}", file=sys.stderr)
        if ambiguous:
            print(f"left out, the name is used there for two different pairs: {', '.join(ambiguous)}", file=sys.stderr)
    for problem in problems:
        print(problem, file=sys.stderr)
    return 1 if failed or problems else 0


if __name__ == "__main__":
    raise SystemExit(main())
