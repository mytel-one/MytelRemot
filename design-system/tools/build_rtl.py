#!/usr/bin/env python3
"""Fill the generated blocks of public/assets/css/mytel-rtl.css.

    python design-system/tools/build_rtl.py           # rewrite the blocks
    python design-system/tools/build_rtl.py --check   # exit 1 when stale

The console ships Bootstrap's left-to-right build, which is not ours to edit.
mytel-rtl.css therefore carries an overlay that applies Bootstrap's own
right-to-left values under [dir="rtl"]. This tool derives the overlay instead
of leaving it to hand work:

  bootstrap   every rule the official bootstrap.rtl.min.css of the same version
              declares differently (design-system/reference/, build-time only,
              not shipped): the RTL build's own declarations, plus a reset for
              the side the RTL build leaves alone.
  utilities   the spacing utilities spacing.css restates with !important,
              restated with logical properties.
  upstream    every rule in shell.css and cortendesk.css that places things
              with left or right, restated with logical properties.

Every generated selector is prefixed with :where([dir="rtl"]), which adds no
specificity: the overlay wins over the rule it mirrors only because it loads
later, and changes nothing else in the cascade.

A block sits between "/* @@name */" and "/* @@end */". Everything outside the
blocks is hand-written and is never touched.
"""

from __future__ import annotations

import argparse
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
CSS = ROOT / "upstream/cortendesk/public/assets/css"
RTL_REFERENCE = Path(__file__).resolve().parents[1] / "reference/bootstrap.rtl.min.css"
TARGET = CSS / "mytel-rtl.css"
PREFIX = ":where([dir=\"rtl\"])"

Decl = tuple[str, str, bool]          # property, value, important
Out = tuple[tuple[str, ...], str, list[Decl]]   # at-rule context, selector, declarations

COMMENT = re.compile(r"/\*.*?\*/", re.S)
NESTED = ("@media", "@supports", "@layer", "@container", "@scope")


# --- parsing ---------------------------------------------------------------

def tokens(text: str, separator: str) -> list[str]:
    """Split on `separator` outside quotes and parentheses."""
    out, cur, depth, quote = [], [], 0, ""
    for ch in text:
        if quote:
            if ch == quote:
                quote = ""
        elif ch in "\"'":
            quote = ch
        elif ch == "(":
            depth += 1
        elif ch == ")":
            depth -= 1
        elif ch == separator and depth == 0:
            out.append("".join(cur))
            cur = []
            continue
        cur.append(ch)
    out.append("".join(cur))
    return [part for part in (p.strip() for p in out) if part]


class Parser:
    """Flat list of style rules, each with its stack of at-rules."""

    def __init__(self, css: str) -> None:
        self.css = COMMENT.sub("", css)
        self.i = 0
        self.rules: list[tuple[tuple[str, ...], str, list[Decl]]] = []

    def run(self) -> list[tuple[tuple[str, ...], str, list[Decl]]]:
        self.block(())
        return self.rules

    def block(self, at: tuple[str, ...]) -> None:
        css, size = self.css, len(self.css)
        while True:
            j = self.i
            while j < size and css[j] not in "{};":
                j += 1
            prelude = " ".join(css[self.i:j].split())
            self.i = j
            if j >= size:
                return
            if css[j] == ";":                       # at-rule without a block
                self.i += 1
            elif css[j] == "}":
                self.i += 1
                return
            else:
                self.i += 1
                if prelude.startswith("@"):
                    if prelude.split(" ", 1)[0].lower() in NESTED:
                        self.block(at + (prelude,))
                    else:                           # @font-face, @keyframes
                        self.skip()
                else:
                    end = css.find("}", self.i)     # style rules hold no braces
                    if end < 0:
                        return
                    self.rules.append((at, prelude, declarations(css[self.i:end])))
                    self.i = end + 1

    def skip(self) -> None:
        depth, css = 1, self.css
        while self.i < len(css) and depth:
            depth += (css[self.i] == "{") - (css[self.i] == "}")
            self.i += 1


def declarations(body: str) -> list[Decl]:
    out: list[Decl] = []
    for part in tokens(body, ";"):
        if ":" not in part:
            continue
        prop, value = part.split(":", 1)
        value = value.strip()
        important = value.lower().endswith("!important")
        value = value[:-10].rstrip() if important else value
        # The official build carries some deliberately empty custom properties.
        out.append((prop.strip().lower(), value, important))
    return out


def prefixed(selector: str) -> str:
    """The direction lives on <html>. A selector that already starts there
    (html[data-rd-sidebar="offcanvas"] .rd-topbar) gets it attached; any
    other gets it in front. A selector in front of html would never match."""
    parts = []
    for part in tokens(selector, ","):
        part = part.strip()
        if part.startswith("html"):
            parts.append("html" + PREFIX + part[4:])
        else:
            parts.append(PREFIX + " " + part)
    return ",".join(parts)


def render(rules: list[Out]) -> str:
    out: list[str] = []
    stack: list[str] = []

    def close(to: int) -> None:
        while len(stack) > to:
            stack.pop()
            out.append("}")

    for at, selector, decls in rules:
        if not decls:
            continue
        keep = 0
        while keep < min(len(stack), len(at)) and stack[keep] == at[keep]:
            keep += 1
        close(keep)
        while len(stack) < len(at):
            stack.append(at[len(stack)])
            out.append(stack[-1] + " {")
        body = "".join(f"{p}:{v}{'!important' if imp else ''};" for p, v, imp in decls)
        out.append(f"{prefixed(selector)}{{{body}}}")
    close(0)
    return "\n".join(out)


# --- 1. Bootstrap: the official RTL build, verbatim ------------------------

# What the side the RTL build leaves alone falls back to.
RESET = {
    "margin-left": "0", "margin-right": "0", "padding-left": "0", "padding-right": "0",
    "left": "auto", "right": "auto",
    "border-left": "0", "border-right": "0", "border-left-width": "0", "border-right-width": "0",
    "border-top-left-radius": "0", "border-top-right-radius": "0",
    "border-bottom-left-radius": "0", "border-bottom-right-radius": "0",
    "scroll-margin-left": "0", "scroll-margin-right": "0",
    "scroll-padding-left": "0", "scroll-padding-right": "0",
    "border-right-color": "currentColor", "border-left-color": "currentColor",
}


def index(css: str) -> dict[tuple[tuple[str, ...], str], list[Decl]]:
    """Declarations per single selector, in order. The two builds merge and
    split selector lists differently, so matching whole rules is not enough."""
    flat: dict[tuple[tuple[str, ...], str], list[Decl]] = {}
    for at, selector, decls in Parser(css).run():
        for item in tokens(selector, ","):
            flat.setdefault((at, item), []).extend(decls)
    return flat


def last(decls: list[Decl]) -> dict[str, tuple[str, bool]]:
    return {p: (v, imp) for p, v, imp in decls}        # a later declaration wins


def bootstrap(ltr: str, rtl: str, restated: set[str], notes: list[str]) -> list[Out]:
    left, right = index(ltr), index(rtl)
    out: list[Out] = []
    for (at, selector), decls in left.items():
        if selector in restated or selector in (":root", "html"):
            continue                                   # restated below, or not ours
        if (at, selector) not in right:
            notes.append(f"bootstrap: no RTL twin for {selector}")
            continue
        ours, theirs = last(decls), last(right[(at, selector)])
        changed = [(p, theirs[p][0], theirs[p][1]) for p in theirs if ours.get(p) != theirs[p]]
        for p, (value, imp) in ours.items():
            if p not in theirs:
                if p in RESET:
                    changed.append((p, RESET[p], imp))
                else:
                    notes.append(f"bootstrap: {selector} leaves {p}: {value} — reset by hand?")
        out.append((at, selector, changed))
    for at, selector in right:
        if (at, selector) not in left:
            notes.append(f"bootstrap: RTL-only rule {selector}")
    return merge(out)


def merge(rules: list[Out]) -> list[Out]:
    """Selectors with the same declarations share one rule, as in the build."""
    out: list[Out] = []
    seen: dict[tuple[tuple[str, ...], tuple[Decl, ...]], int] = {}
    for at, selector, decls in rules:
        key = (at, tuple(decls))
        if key in seen:
            old_at, old_selector, old_decls = out[seen[key]]
            out[seen[key]] = (old_at, old_selector + "," + selector, old_decls)
        else:
            seen[key] = len(out)
            out.append((at, selector, decls))
    return out


# --- 2. logical restatement (spacing.css, shell.css, cortendesk.css) ------

# physical property -> (value that releases the physical side, logical property)
SIDE = {
    "margin-left": ("0", "margin-inline-start"), "margin-right": ("0", "margin-inline-end"),
    "padding-left": ("0", "padding-inline-start"), "padding-right": ("0", "padding-inline-end"),
    "border-left": ("0", "border-inline-start"), "border-right": ("0", "border-inline-end"),
    "border-left-width": ("0", "border-inline-start-width"),
    "border-right-width": ("0", "border-inline-end-width"),
    "border-left-style": ("none", "border-inline-start-style"),
    "border-right-style": ("none", "border-inline-end-style"),
    "border-left-color": ("currentColor", "border-inline-start-color"),
    "border-right-color": ("currentColor", "border-inline-end-color"),
    "border-top-left-radius": ("0", "border-start-start-radius"),
    "border-top-right-radius": ("0", "border-start-end-radius"),
    "border-bottom-left-radius": ("0", "border-end-start-radius"),
    "border-bottom-right-radius": ("0", "border-end-end-radius"),
    "left": ("auto", "inset-inline-start"), "right": ("auto", "inset-inline-end"),
}
_PAIRS = [("margin-left", "margin-right"), ("padding-left", "padding-right"), ("left", "right"),
          ("border-left", "border-right"), ("border-left-width", "border-right-width"),
          ("border-left-style", "border-right-style"), ("border-left-color", "border-right-color"),
          ("border-top-left-radius", "border-top-right-radius"),
          ("border-bottom-left-radius", "border-bottom-right-radius")]
MIRROR = {**dict(_PAIRS), **{b: a for a, b in _PAIRS}}   # physical property -> the other side
KEYWORDS = {
    "text-align": {"left": "start", "right": "end"},
    "float": {"left": "inline-start", "right": "inline-end"},
    "clear": {"left": "inline-start", "right": "inline-end"},
}
SHORTHAND = ("margin", "padding", "inset", "border-width", "border-style", "border-color",
             "scroll-margin", "scroll-padding")
MOVEMENT = re.compile(r"(translate[xX]?\d*\(|translate3d\()\s*([^,)]*)")
DIRECTIONAL = re.compile(r"\b(to left|to right|left top|left bottom|right top|right bottom)\b")
# Rules whose direction is decided by hand in section 4 of mytel-rtl.css.
DECIDED = (".rd-nav-arrow",)


def box(values: list[str]) -> list[str]:
    """top, right, bottom, left of a 1–4 value shorthand."""
    if len(values) == 1:
        return values * 4
    if len(values) == 2:
        return [values[0], values[1], values[0], values[1]]
    if len(values) == 3:
        return [values[0], values[1], values[2], values[1]]
    return values


def corners(values: list[str]) -> list[str]:
    """top-left, top-right, bottom-right, bottom-left of border-radius."""
    if len(values) == 3:                               # the third value is bottom-right
        return [values[0], values[1], values[2], values[1]]
    return box(values)


def mirrored(prop: str, value: str) -> str | None:
    """A four-value shorthand with left and right exchanged, or None when the
    value is already symmetric."""
    parts = tokens(value, " ")
    if "/" in value:
        return None
    top, right, bottom, left = (corners if prop == "border-radius" else box)(parts)
    if prop == "border-radius":                        # TL TR BR BL -> TR TL BL BR
        return None if (top, left) == (right, bottom) else f"{right} {top} {left} {bottom}"
    return None if right == left else f"{top} {left} {bottom} {right}"


def logical(decls: list[Decl]) -> list[Decl] | str:
    """The declarations of one rule restated for [dir="rtl"], or a note when
    the rule needs a hand-written decision."""
    values = {p: (v, imp) for p, v, imp in decls}
    out: list[Decl] = []
    for prop, value, imp in decls:
        if prop in SIDE:
            twin = values.get(MIRROR.get(prop, ""), (None, False))[0]
            if twin == value:
                continue                                # already symmetric
            release, logical_prop = SIDE[prop]
            out += [(prop, release, imp), (logical_prop, value, imp)]
        elif prop in KEYWORDS and value.strip() in KEYWORDS[prop]:
            out.append((prop, KEYWORDS[prop][value.strip()], imp))
        elif prop in (*SHORTHAND, "border-radius"):
            flipped = mirrored(prop, value)
            if flipped:
                out.append((prop, flipped, imp))
        elif prop in ("transform", "translate"):
            for match in MOVEMENT.finditer(value):
                first = match.group(2).strip()
                if first not in ("0", "0px", ""):
                    return f"moves on the x axis: {value}"
        elif DIRECTIONAL.search(value) and not prop.startswith("--"):
            return f"directional value: {prop}: {value}"
    return out


def restate(css: str, name: str, notes: list[str]) -> list[Out]:
    out: list[Out] = []
    for at, selector, decls in Parser(css).run():
        result = logical(decls)
        if isinstance(result, str):
            if not any(part in selector for part in DECIDED):
                notes.append(f"{name}: {selector} — {result}")
        elif result:
            out.append((at, selector, result))
    return out


# --- assembly --------------------------------------------------------------

def build() -> tuple[str, list[str], dict[str, int]]:
    notes: list[str] = []
    ltr = CSS.parent / "vendor" / "bootstrap" / "bootstrap.min.css"
    spacing = (CSS / "spacing.css").read_text(encoding="utf-8")
    blocks = {
        "bootstrap": bootstrap(ltr.read_text(encoding="utf-8"), RTL_REFERENCE.read_text(encoding="utf-8"),
                               set(index(spacing)), notes),
        "utilities": merge(restate(spacing, "spacing.css", notes)),
        "upstream": merge([
            *restate((CSS / "shell.css").read_text(encoding="utf-8"), "shell.css", notes),
            *restate((CSS / "cortendesk.css").read_text(encoding="utf-8"), "cortendesk.css", notes),
        ]),
    }
    text = TARGET.read_text(encoding="utf-8")
    sizes = {}
    for name, rules in blocks.items():
        body = render(rules)
        sizes[name] = len([line for line in body.splitlines() if not line.endswith("{") and line != "}"])
        # The body is optional and lazily matched, so an empty block is found too.
        pattern = re.compile(r"(/\* @@" + name + r" \*/\n)(?:.*?\n)??(/\* @@end \*/)", re.S)
        if not pattern.search(text):
            raise SystemExit(f"mytel-rtl.css has no block {name}")
        text = pattern.sub(
            lambda m, body=body: m.group(1) + body + ("\n" if body else "") + m.group(2), text, count=1)
    return text, notes, sizes


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__.split("\n\n")[0])
    parser.add_argument("--check", action="store_true", help="exit 1 when the blocks are stale")
    args = parser.parse_args()
    text, notes, sizes = build()
    current = TARGET.read_text(encoding="utf-8")
    if args.check:
        if text != current:
            print("mytel-rtl.css is stale: run design-system/tools/build_rtl.py", file=sys.stderr)
            return 1
    else:
        TARGET.write_bytes(text.encode("utf-8"))
    print("rules written: " + ", ".join(f"{name} {count}" for name, count in sizes.items()), file=sys.stderr)
    for note in notes:
        print("  note: " + note, file=sys.stderr)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
