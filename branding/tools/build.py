#!/usr/bin/env python3
"""Build the MyTel Remote product marks and their rasters.

Runs inside the container defined by branding/tools/Dockerfile (see build.sh):

    svg masters   branding/svg/**             written by this script, deterministically
    png + ico     branding/png/**             rsvg-convert + ImageMagick
    client masters branding/*-icon*.svg      flat artwork for the native client's icons
    deployables   upstream/cortendesk/public  favicon, icons, brand svg copies,
                  and the browser client's logo (public/rdclient/logo.png)

Two rules this file exists to enforce.

1. The official emblem is never redrawn. Every path, stroke width, colour and
   gradient stop is read from the official artwork in
   branding/official/00-mytel-elementor-logo-icon.svg (extracted verbatim from
   mytel.one) and copied into the derived files. A square icon only selects
   whole bars of the official emblem; it never changes a shape.

2. MyTel Remote is a product of that brand, not the brand itself. Its mark
   keeps the ring, the bars, the colours and the gradients of the official
   emblem exactly, and changes only what the ring encloses: the handset gives
   way to a display with a pointer on it. The company emblem itself
   (mytel-remote-emblem.svg) stays unchanged, handset included.

The wordmarks are typeset with the brand heading face (Estedad, SIL OFL) and
stored as outlines, so the lock-ups render without any font installed.
"""

from __future__ import annotations

import argparse
import io
import math
import re
import shutil
import subprocess
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

SVG_NS = "http://www.w3.org/2000/svg"

# Brand colours: mytel.one tokens and the official logo artwork.
NAVY_TILE_TOP = "#10253c"     # --mytel-surface-alt
NAVY_TILE_BOTTOM = "#020914"  # --mytel-background
WORDMARK_DARK = "#ffffff"     # the official wordmark colour on dark surfaces
WORDMARK_LIGHT = "#061422"    # the emblem disc navy, for light surfaces
WORDMARK_ACCENT = "#ff8a00"   # the official ".one" orange

# --- Icon composition -------------------------------------------------------
# Which whole bars of the official emblem the square icons keep (x positions
# in the official artwork). The lock-ups keep all twelve.
ICON_BARS = {"blue": (55, 69, 83), "orange": (178, 192, 206)}
ICON_WIDTH_SHARE = 0.85       # part of the tile width the emblem spans
ICON_CENTRE_BIAS = 1.0        # 0 centres the ring, 1 centres the whole emblem
TILE_CORNER_SHARE = 0.2237    # corner radius, share of the tile side
ADAPTIVE_GRID = 108.0         # Android adaptive icon canvas
ADAPTIVE_SAFE_ZONE = 66.0     # ... of which the central circle is never cropped
# 16 px and 32 px keep only the ring and the pointer: six bars and a display
# are below the resolution of a tab icon there and turn the mark into mud.
SMALL_BARS = {"blue": (), "orange": ()}
SMALL_WIDTH_SHARE = 0.70      # ring diameter as a share of the tile
SMALL_RING_STROKE = 12.0      # ring width in artwork units (official: 7 and 8)
SMALL_SIZES = (16, 32)

# --- Product glyph (inside the ring) ----------------------------------------
# Drawn in the units of the official artwork, whose ring is centred at
# RING_CENTRE with its inner edge at radius 38.5. Every corner of the display
# and of its base lies inside that circle.
DISPLAY = (95.0, 37.0, 50.0, 33.0, 5.0)              # x, y, width, height, corner radius
DISPLAY_SCREEN = (99.5, 41.5, 41.0, 22.0, 2.5)       # the dark screen inside the white frame
DISPLAY_STAND = (117.5, 70.0, 5.0, 7.0)              # x, y, width, height
DISPLAY_BASE = ((106.5, 82.5), (133.5, 82.5), 4.5)   # from, to, stroke width
# A pointer of the classic shape, pointing up and left, as (x, y) from its tip.
POINTER_SHAPE = ((0.0, 0.0), (11.31, 11.31), (11.67, 5.16), (18.74, 7.99),
                 (20.01, 4.74), (13.15, 1.98), (17.04, -1.91))
POINTER_ON_DISPLAY = (1.2, (114.0, 44.5))            # scale, tip: on the screen
POINTER_ALONE = (2.6, (94.0, 45.8))                  # scale, tip: filling the ring

# --- Wordmark ---------------------------------------------------------------
WORDMARK = "MyTel Remote"
WORDMARK_FA = "مای‌تل ریموت"
WORDMARK_WEIGHT = 800
WORDMARK_CAP_RATIO = 0.46     # cap height as a share of the emblem height
WORDMARK_GAP = 30             # between the emblem and the first letter
WORDMARK_SPACE = 0.16         # extra word space in em; the face's own is too tight

RING_CENTRE = (120.0, 58.0)   # the emblem circle's centre in the artwork
RING_OUTER = 46.0             # ring radius 42 + stroke 8 / 2

PNG_SIZES = (16, 32, 48, 64, 128, 256, 512, 1024)
ICO_SIZES = (16, 32, 48)
PUBLIC_SVG = ("mytel-remote-emblem.svg", "mytel-remote-icon.svg",
              "mytel-remote-lockup-dark.svg", "mytel-remote-lockup-light.svg",
              "mytel-remote-lockup-fa-dark.svg", "mytel-remote-lockup-fa-light.svg")


def n(value: float) -> str:
    """Compact number for SVG attributes."""
    text = f"{value:.3f}".rstrip("0").rstrip(".")
    return "0" if text in ("-0", "") else text


class Official:
    """The official emblem, parsed once and shared by every derived mark."""

    def __init__(self, path: Path):
        root = ET.parse(path).getroot()
        self.gradients = {
            grad.get("id"): [
                (stop.get("offset"), stop.get("stop-color"))
                for stop in grad.iter(f"{{{SVG_NS}}}stop")
            ]
            for grad in root.iter(f"{{{SVG_NS}}}linearGradient")
        }
        stroked = [el for el in root.iter() if (el.get("stroke") or "").startswith("url(")]
        filled = [el for el in root.iter() if el.get("transform") and el.get("fill")]
        if len(stroked) != 4 or len(filled) != 1:
            sys.exit("the official emblem does not have the expected structure")

        # Document order: blue bars, circle, orange half ring, orange bars.
        self.blue_bars = self.bars(stroked[0])
        self.circle = dict(stroked[1].attrib)
        self.ring = dict(stroked[2].attrib)
        self.orange_bars = self.bars(stroked[3])
        self.handset = dict(filled[0].attrib)
        self.blue_id = self.gradient_id(stroked[0])
        self.orange_id = self.gradient_id(stroked[2])

        # The round trip through the bar lists must give the original paths.
        if (self.path(self.blue_bars) != stroked[0].get("d")
                or self.path(self.orange_bars) != stroked[3].get("d")):
            sys.exit("bar parsing is not lossless")

    @staticmethod
    def bars(el) -> list[tuple[int, int, int]]:
        found = re.findall(r"M(\d+) (\d+) V(\d+)", el.get("d"))
        if not found:
            sys.exit("a bar group of the official emblem could not be read")
        return [(int(x), int(y1), int(y2)) for x, y1, y2 in found]

    @staticmethod
    def path(bars) -> str:
        return " ".join(f"M{x} {y1} V{y2}" for x, y1, y2 in bars)

    @staticmethod
    def gradient_id(el) -> str:
        return re.fullmatch(r"url\(#([^)]+)\)", el.get("stroke")).group(1)


def gradient(gid: str, stops, box: tuple[float, float, float, float]) -> str:
    """The official diagonal gradient pinned to a user-space box.

    The artwork uses objectBoundingBox units, so each gradient runs across the
    bounding box of its element's geometry. Writing those boxes out explicitly
    keeps the look identical when bars are grouped differently in an icon.
    """
    x1, y1, x2, y2 = box
    body = "".join(
        f'                    <stop offset="{offset}" stop-color="{colour}"/>\n'
        for offset, colour in stops
    )
    return (
        f'                <linearGradient id="{gid}" gradientUnits="userSpaceOnUse"\n'
        f'                    x1="{n(x1)}" y1="{n(y1)}" x2="{n(x2)}" y2="{n(y2)}">\n'
        f"{body}"
        f"                </linearGradient>"
    )


def geometry_box(bars) -> tuple[float, float, float, float]:
    """Bounding box of a bar group's geometry (stroke width not included)."""
    xs = [x for x, _, _ in bars]
    ys = [y for _, y1, y2 in bars for y in (y1, y2)]
    return min(xs), min(ys), max(xs), max(ys)


def bar_group(bars, paint: str, indent: str) -> str:
    return (
        f'{indent}<g stroke-linecap="round" stroke-width="7" fill="none">\n'
        f'{indent}    <path d="{Official.path(bars)}" stroke="{paint}"/>\n'
        f"{indent}</g>"
    )


def pointer_points(scale: float, tip: tuple[float, float]) -> str:
    """The pointer at `scale`, its tip at `tip`, as a polygon's points."""
    return " ".join(f"{n(tip[0] + x * scale)},{n(tip[1] + y * scale)}" for x, y in POINTER_SHAPE)


def display_body(indent: str, white: str, screen: str, pointer_fill: str) -> str:
    """The display with the pointer on its screen, in colour."""
    x, y, w, h, r = DISPLAY
    sx, sy, sw, sh, sr = DISPLAY_SCREEN
    kx, ky, kw, kh = DISPLAY_STAND
    (x1, y1), (x2, y2), stroke = DISPLAY_BASE
    return "\n".join([
        f'{indent}<rect x="{n(x)}" y="{n(y)}" width="{n(w)}" height="{n(h)}" rx="{n(r)}" fill="{white}"/>',
        f'{indent}<rect x="{n(sx)}" y="{n(sy)}" width="{n(sw)}" height="{n(sh)}" rx="{n(sr)}" fill="{screen}"/>',
        f'{indent}<rect x="{n(kx)}" y="{n(ky)}" width="{n(kw)}" height="{n(kh)}" fill="{white}"/>',
        f'{indent}<path d="M{n(x1)} {n(y1)} H{n(x2)}" stroke="{white}" stroke-width="{n(stroke)}" '
        'stroke-linecap="round" fill="none"/>',
        f'{indent}<polygon points="{pointer_points(*POINTER_ON_DISPLAY)}" fill="{pointer_fill}" '
        f'stroke="{screen}" stroke-width="1.4" stroke-linejoin="round"/>',
    ])


class Emblem:
    """The emblem, complete or reduced to chosen bars, at its original size.

    `glyph` is what the ring encloses: "handset" for the official emblem,
    "display" for the product, "pointer" where a display would be too small.
    As one ink (themed icons) the product glyph is always the pointer.
    """

    def __init__(self, official: Official, prefix: str, blue, orange, glyph: str = "display",
                 ring_stroke: float | None = None):
        self.o = official
        self.p = prefix
        self.blue = blue
        self.orange = orange
        self.glyph = glyph
        # `ring_stroke` widens the ring where a few pixels must carry the mark.
        self.ring_stroke = ring_stroke
        # With no bars on a side the ring itself is that edge.
        self.x_min = min((x for x, _, _ in blue), default=74.0) - 3.5 if blue else 74.0
        self.x_max = max((x for x, _, _ in orange), default=166.0) + 3.5 if orange else 166.0
        self.y_min = RING_CENTRE[1] - RING_OUTER
        self.y_max = RING_CENTRE[1] + RING_OUTER
        self.width = self.x_max - self.x_min
        self.height = self.y_max - self.y_min

    def defs(self) -> str:
        blue, orange = self.o.gradients[self.o.blue_id], self.o.gradients[self.o.orange_id]
        cx, cy, r = RING_CENTRE[0], RING_CENTRE[1], 42.0
        # Bars keep the gradient box of their complete official group, so a
        # selected bar shows exactly the colour it has in the full emblem.
        return "\n".join([
            gradient(f"{self.p}blue", blue, geometry_box(self.o.blue_bars)),
            gradient(f"{self.p}blue-ring", blue, (cx - r, cy - r, cx + r, cy + r)),
            gradient(f"{self.p}orange-ring", orange, (cx + 24, cy - 34, cx + r, cy + 34)),
            gradient(f"{self.p}orange", orange, geometry_box(self.o.orange_bars)),
        ])

    def body(self, indent: str = "    ", ink: str | None = None) -> str:
        """The artwork. With `ink`, a one-colour silhouette (themed icons)."""
        circle, ring, handset = self.o.circle, self.o.ring, self.o.handset
        circle_stroke = self.ring_stroke or float(circle["stroke-width"])
        ring_stroke = self.ring_stroke or float(ring["stroke-width"])
        if ink:
            blue = blue_ring = orange = orange_ring = ink
            disc = "none"
        else:
            blue, orange = f"url(#{self.p}blue)", f"url(#{self.p}orange)"
            blue_ring = f"url(#{self.p}blue-ring)"
            orange_ring = f"url(#{self.p}orange-ring)"
            disc = circle["fill"]
        inner_fill = ink or handset["fill"]
        if self.glyph == "handset":
            inner = (f'{indent}<path d="{handset["d"]}" transform="{handset["transform"]}" '
                     f'fill="{inner_fill}"/>')
        elif self.glyph == "display" and not ink:
            inner = display_body(indent, handset["fill"], circle["fill"], orange_ring)
        else:
            inner = f'{indent}<polygon points="{pointer_points(*POINTER_ALONE)}" fill="{inner_fill}"/>'
        return "\n".join(part for part in [
            bar_group(self.blue, blue, indent) if self.blue else "",
            f'{indent}<circle cx="{circle["cx"]}" cy="{circle["cy"]}" r="{circle["r"]}" '
            f'fill="{disc}" stroke="{blue_ring}" stroke-width="{n(circle_stroke)}"/>',
            inner,
            f'{indent}<path d="{ring["d"]}" stroke="{orange_ring}" '
            f'stroke-width="{n(ring_stroke)}" fill="none" stroke-linecap="round"/>',
            bar_group(self.orange, orange, indent) if self.orange else "",
        ] if part)


def document(viewbox: tuple[float, float, float, float], title: str, defs: str,
             body: str, desc: str) -> str:
    x, y, w, h = viewbox
    return (
        '<?xml version="1.0" encoding="UTF-8"?>\n'
        f'<svg xmlns="{SVG_NS}" viewBox="{n(x)} {n(y)} {n(w)} {n(h)}" '
        f'width="{n(w)}" height="{n(h)}" role="img" aria-label="{title}">\n'
        f"    <title>{title}</title>\n"
        f"    <!-- {desc} Generated by branding/tools/build.py; do not edit by hand. -->\n"
        "    <defs>\n"
        f"{defs}\n"
        "    </defs>\n"
        f"{body}\n"
        "</svg>\n"
    )


def write(path: Path, text: str) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(text, encoding="utf-8", newline="\n")
    print(f"  svg   {path.name}")


# --------------------------------------------------------------------------
# Wordmark outlines
# --------------------------------------------------------------------------

def outline_phrase(font_path: Path, phrase: str, weight: int, cap_height: float,
                   origin: tuple[float, float]):
    """Typeset `phrase` with HarfBuzz on a pinned instance of the variable
    font. Returns (words, ink box); each word is {d, x, width} in SVG user
    units: cap height `cap_height`, y flipped, baseline at `origin[1]`, first
    pen position at `origin[0]`.
    """
    import uharfbuzz as hb
    from fontTools.misc.transform import Transform
    from fontTools.pens.boundsPen import BoundsPen
    from fontTools.pens.svgPathPen import SVGPathPen
    from fontTools.pens.transformPen import TransformPen
    from fontTools.ttLib import TTFont
    from fontTools.varLib.instancer import instantiateVariableFont

    font = instantiateVariableFont(TTFont(str(font_path)), {"wght": weight})
    units = font["head"].unitsPerEm
    cap_units = getattr(font["OS/2"], "sCapHeight", 0) or int(0.7 * units)
    scale = cap_height / cap_units
    space_units = font["hmtx"]["space"][0] + WORDMARK_SPACE * units

    font.flavor = None  # HarfBuzz needs plain sfnt bytes, not WOFF2
    stream = io.BytesIO()
    font.save(stream)
    shaper = hb.Font(hb.Face(hb.Blob(stream.getvalue())))

    glyph_set = font.getGlyphSet()
    order = font.getGlyphOrder()
    compact = lambda v: f"{v:.2f}".rstrip("0").rstrip(".")  # noqa: E731

    # One word at a time: nothing kerns across a space, and it lets the word
    # gap be set here instead of by the face's own, too tight, space.
    words, bounds = [], []
    pen_x = 0.0
    for text in phrase.split(" "):
        buffer = hb.Buffer()
        buffer.add_str(text)
        buffer.guess_segment_properties()
        hb.shape(shaper, buffer, {"kern": True, "liga": True})
        infos, positions = list(buffer.glyph_infos), list(buffer.glyph_positions)
        if buffer.direction == "rtl":
            # HarfBuzz lists the glyphs in logical order; in a right-to-left
            # word the first letter is the one on the right.
            pens = []
            pen = sum(pos.x_advance for pos in positions)
            for pos in positions:
                pen -= pos.x_advance
                pens.append(pen)
        else:
            pens = []
            pen = 0.0
            for pos in positions:
                pens.append(pen)
                pen += pos.x_advance

        pen = SVGPathPen(glyph_set, ntos=compact)
        start = pen_x
        for info, pos, glyph_pen in zip(infos, positions, pens):
            name = order[info.codepoint]
            if name == ".notdef":
                # A zero-width default-ignorable character (the zero-width
                # non-joiner between two Persian letters) has no outline.
                if pos.x_advance == 0:
                    continue
                sys.exit("the heading face has no glyph for a wordmark character")
            move = Transform(scale, 0, 0, -scale,
                             origin[0] + (pen_x + glyph_pen + pos.x_offset) * scale,
                             origin[1] - pos.y_offset * scale)
            glyph_set[name].draw(TransformPen(pen, move))
            box = BoundsPen(glyph_set)
            glyph_set[name].draw(TransformPen(box, move))
            if box.bounds:
                bounds.append(box.bounds)
        words.append({"d": pen.getCommands(), "x": origin[0] + start * scale,
                      "width": sum(pos.x_advance for pos in positions) * scale})
        pen_x += sum(pos.x_advance for pos in positions) + space_units

    ink = (min(b[0] for b in bounds), min(b[1] for b in bounds),
           max(b[2] for b in bounds), max(b[3] for b in bounds))
    return words, ink


def word_path(word, fill: str, move: tuple[float, float], indent: str = "        ") -> str:
    """One outlined word, moved by `move` from where it was typeset."""
    dx, dy = move
    return (f'{indent}<path fill="{fill}" transform="translate({n(dx)} {n(dy)})" '
            f'd="{word["d"]}"/>')


# --------------------------------------------------------------------------
# Marks
# --------------------------------------------------------------------------

def build_emblem(official: Official, out: Path) -> None:
    full = Emblem(official, "emblem-", official.blue_bars, official.orange_bars, glyph="handset")
    pad = 1.5
    write(out / "mytel-remote-emblem.svg", document(
        (full.x_min - pad, full.y_min - pad, full.width + 2 * pad, full.height + 2 * pad),
        "MyTel", full.defs(), full.body(),
        "The official MyTel emblem, unchanged.",
    ))
    product = Emblem(official, "mark-", official.blue_bars, official.orange_bars)
    write(out / "mytel-remote-mark.svg", document(
        (product.x_min - pad, product.y_min - pad, product.width + 2 * pad, product.height + 2 * pad),
        "MyTel Remote", product.defs(), product.body(),
        "The product mark: the ring and the twelve bars of the official emblem around a display.",
    ))


def build_lockups(official: Official, out: Path, font_path: Path) -> None:
    full = Emblem(official, "lockup-", official.blue_bars, official.orange_bars)
    cap = WORDMARK_CAP_RATIO * full.height
    start = full.x_max + WORDMARK_GAP
    # The caps are centred vertically on the ring's centre.
    baseline = RING_CENTRE[1] + cap / 2
    words, ink = outline_phrase(font_path, WORDMARK, WORDMARK_WEIGHT, cap, (start, baseline))
    first, second = words[0], words[1]
    pad = 8.0

    # --- English: left to right, the wordmark to the right of the emblem.
    x_min, y_min = full.x_min - pad, min(full.y_min, ink[1]) - pad
    y_max = max(full.y_max, ink[3])
    view = (x_min, y_min, ink[2] + pad - x_min, y_max - y_min + pad)

    def latin(ink_fill: str) -> str:
        return "\n".join([
            '    <g id="wordmark" aria-label="MyTel Remote">',
            word_path(first, ink_fill, (0, 0)),
            word_path(second, WORDMARK_ACCENT, (0, 0)),
            "    </g>",
        ])

    for variant, colour in (("dark", WORDMARK_DARK), ("light", WORDMARK_LIGHT)):
        write(out / f"mytel-remote-lockup-{variant}.svg", document(
            view, WORDMARK, full.defs(), full.body() + "\n" + latin(colour),
            f"MyTel Remote lock-up for {variant} surfaces: the product mark and its wordmark.",
        ))

    # --- Persian: right to left, the wordmark to the left of the emblem, and
    # the ink of the letters centred on the ring's centre.
    words, ink = outline_phrase(font_path, WORDMARK_FA, WORDMARK_WEIGHT, cap, (0, 0))
    first, second = words[0], words[1]
    right = full.x_min - WORDMARK_GAP            # right edge of the text block
    gap = second["x"] - (first["x"] + first["width"])
    move_first = (right - first["width"] - first["x"], 0)
    move_second = (right - first["width"] - gap - second["width"] - second["x"], 0)
    both = (move_first, move_second)
    text_left = right - first["width"] - gap - second["width"]
    text_right = right
    lift = RING_CENTRE[1] - (ink[1] + ink[3]) / 2

    view_fa = (text_left - pad, min(full.y_min, ink[1] + lift) - pad,
               full.x_max + pad - (text_left - pad),
               max(full.y_max, ink[3] + lift) - min(full.y_min, ink[1] + lift) + pad)

    def persian(ink_fill: str) -> str:
        return "\n".join([
            f'    <g id="wordmark" aria-label="{WORDMARK_FA}">',
            word_path(first, ink_fill, (both[0][0], lift)),
            word_path(second, WORDMARK_ACCENT, (both[1][0], lift)),
            "    </g>",
        ])

    for variant, colour in (("dark", WORDMARK_DARK), ("light", WORDMARK_LIGHT)):
        write(out / f"mytel-remote-lockup-fa-{variant}.svg", document(
            view_fa, WORDMARK_FA, full.defs(), full.body() + "\n" + persian(colour),
            f"Persian MyTel Remote lock-up for {variant} surfaces: the product mark and its wordmark.",
        ))


def icon_emblem(official: Official, prefix: str, spec: dict, glyph: str = "display",
                ring_stroke: float | None = None) -> Emblem:
    blue = [bar for bar in official.blue_bars if bar[0] in spec["blue"]]
    orange = [bar for bar in official.orange_bars if bar[0] in spec["orange"]]
    if len(blue) != len(spec["blue"]) or len(orange) != len(spec["orange"]):
        sys.exit("a bar list names a bar that the official emblem does not have")
    return Emblem(official, prefix, blue, orange, glyph, ring_stroke)


def place(emblem: Emblem, tile: float, width_share: float | None,
          safe_zone: float | None = None):
    """Scale and offset that put the emblem on a square tile, centred between
    the ring (ICON_CENTRE_BIAS 0) and the whole emblem (1)."""
    cx, cy = RING_CENTRE
    centre = cx + ICON_CENTRE_BIAS * ((emblem.x_min + emblem.x_max) / 2 - cx)
    if width_share is not None:
        scale = width_share * tile / emblem.width
    else:
        # Largest scale at which every corner of the emblem stays in the zone.
        reach = max(
            ((x - centre) ** 2 + (y - cy) ** 2) ** 0.5
            for x in (emblem.x_min, emblem.x_max) for y in (emblem.y_min, emblem.y_max)
        )
        scale = (safe_zone / 2) / reach
    return scale, tile / 2 - centre * scale, tile / 2 - cy * scale


def tile_gradient() -> str:
    return (
        '                <linearGradient id="tile" x1="0" y1="0" x2="1" y2="1">\n'
        f'                    <stop offset="0" stop-color="{NAVY_TILE_TOP}"/>\n'
        f'                    <stop offset="1" stop-color="{NAVY_TILE_BOTTOM}"/>\n'
        "                </linearGradient>"
    )


def tile_body(tile: float, radius: float, emblem: Emblem, placement, ink=None) -> str:
    scale, dx, dy = placement
    return "\n".join([
        f'    <rect width="{n(tile)}" height="{n(tile)}" rx="{n(radius)}" fill="url(#tile)"/>',
        f'    <g id="emblem" transform="translate({n(dx)} {n(dy)}) scale({n(scale)})">',
        emblem.body(indent="        ", ink=ink),
        "    </g>",
    ])


def build_icons(official: Official, out: Path) -> None:
    icon = icon_emblem(official, "icon-", ICON_BARS)
    radius = round(512 * TILE_CORNER_SHARE, 1)

    # --- Master: rounded navy tile, the source of every raster size.
    write(out / "mytel-remote-icon.svg", document(
        (0, 0, 512, 512), WORDMARK,
        tile_gradient() + "\n" + icon.defs(),
        tile_body(512, radius, icon, place(icon, 512, ICON_WIDTH_SHARE)),
        "App icon master: the official emblem's ring and six whole bars around a display.",
    ))

    # --- Small sizes (tab icon): ring and pointer only, larger and bolder, so
    # that the ring keeps more than one pixel at 16 px.
    small = icon_emblem(official, "small-", SMALL_BARS, glyph="pointer",
                        ring_stroke=SMALL_RING_STROKE)
    write(out / "mytel-remote-icon-small.svg", document(
        (0, 0, 512, 512), WORDMARK,
        tile_gradient() + "\n" + small.defs(),
        tile_body(512, radius, small, place(small, 512, SMALL_WIDTH_SHARE)),
        "Tab-icon master (16 px and 32 px): the official emblem's ring around the pointer.",
    ))

    # --- Square tile for surfaces that apply their own mask (iOS, stores).
    write(out / "mytel-remote-icon-square.svg", document(
        (0, 0, 512, 512), WORDMARK,
        tile_gradient() + "\n" + icon.defs(),
        tile_body(512, 0, icon, place(icon, 512, ICON_WIDTH_SHARE)),
        "Square app icon (no pre-cut corners) for masks applied by the platform.",
    ))

    # --- Android adaptive layers on the 108 grid.
    layer = place(icon, ADAPTIVE_GRID, None, ADAPTIVE_SAFE_ZONE)
    body = "\n".join([
        f'    <g id="emblem" transform="translate({n(layer[1])} {n(layer[2])}) scale({n(layer[0])})">',
        icon.body(indent="        "),
        "    </g>",
    ])
    write(out / "mytel-remote-icon-foreground.svg", document(
        (0, 0, ADAPTIVE_GRID, ADAPTIVE_GRID), WORDMARK, icon.defs(), body,
        f"Android adaptive icon foreground (108 grid, {n(ADAPTIVE_SAFE_ZONE)} safe zone).",
    ))
    body = "\n".join([
        f'    <g id="emblem" transform="translate({n(layer[1])} {n(layer[2])}) scale({n(layer[0])})">',
        icon.body(indent="        ", ink="#ffffff"),
        "    </g>",
    ])
    write(out / "mytel-remote-icon-monochrome.svg", document(
        (0, 0, ADAPTIVE_GRID, ADAPTIVE_GRID), WORDMARK, icon.defs(), body,
        "Android themed-icon layer: the same geometry as one colour.",
    ))
    write(out / "mytel-remote-icon-background.svg", document(
        (0, 0, ADAPTIVE_GRID, ADAPTIVE_GRID), WORDMARK, tile_gradient(),
        f'    <rect width="{n(ADAPTIVE_GRID)}" height="{n(ADAPTIVE_GRID)}" fill="url(#tile)"/>',
        "Android adaptive icon background layer (108 grid).",
    ))


# --- Client masters ----------------------------------------------------------
# clients/mytel-remote/icons/generate-icons.sh rasterises these files with
# ImageMagick's own SVG renderer (MSVG). That renderer draws what a shape
# fills and no stroke at all: a stroked circle, rectangle or path leaves
# nothing behind (measured on 7.1.1-31). So these files carry no gradient,
# no group with a transform and no stroke; the ring and the half ring are
# filled outlines made of straight pieces.
CLIENT_TILE = "#0b1b30"       # between the two navy tones of the tile gradient
CLIENT_BLUE = "#1f86f0"       # the middle of the blue gradient
CLIENT_SIDE = 1024
CLIENT_TRAY_SHARE = 0.88      # part of the tray glyph's canvas the ring spans
RING_PIECES = 180             # straight pieces per half circle (below a tenth of a pixel at 4096 px)


class Flat:
    """An emblem as filled shapes with absolute coordinates on a square canvas."""

    def __init__(self, emblem: Emblem, placement: tuple[float, float, float], ink: str | None = None):
        self.e = emblem
        self.scale, self.dx, self.dy = placement
        self.ink = ink

    def point(self, x: float, y: float) -> tuple[float, float]:
        return self.dx + x * self.scale, self.dy + y * self.scale

    def circle(self, x: float, y: float, r: float, fill: str) -> str:
        x, y = self.point(x, y)
        return f'<circle cx="{n(x)}" cy="{n(y)}" r="{n(r * self.scale)}" fill="{fill}"/>'

    def rect(self, x: float, y: float, w: float, h: float, r: float, fill: str) -> str:
        x, y = self.point(x, y)
        corner = f' rx="{n(r * self.scale)}" ry="{n(r * self.scale)}"' if r else ""
        return (f'<rect x="{n(x)}" y="{n(y)}" width="{n(w * self.scale)}" '
                f'height="{n(h * self.scale)}"{corner} fill="{fill}"/>')

    def outline(self, loops, fill: str, evenodd: bool = False) -> str:
        """Closed outlines of straight pieces, as one filled path."""
        d = " ".join(
            "M" + " L".join(f"{n(x)} {n(y)}" for x, y in (self.point(*point) for point in loop)) + " Z"
            for loop in loops
        )
        rule = ' fill-rule="evenodd"' if evenodd else ""
        return f'<path d="{d}" fill="{fill}"{rule}/>'

    def polygon(self, corners, fill: str) -> str:
        points = " ".join(f"{n(x)},{n(y)}" for x, y in (self.point(*corner) for corner in corners))
        return f'<polygon points="{points}" fill="{fill}"/>'

    @staticmethod
    def arc(radius: float, start: float, end: float, centre=RING_CENTRE) -> list[tuple[float, float]]:
        """Points of a circular arc about `centre`, from `start` to `end`
        degrees, clockwise on screen (0 is right, 90 is down)."""
        pieces = max(2, round(RING_PIECES * abs(end - start) / 180))
        return [
            (centre[0] + radius * math.cos(math.radians(start + (end - start) * step / pieces)),
             centre[1] + radius * math.sin(math.radians(start + (end - start) * step / pieces)))
            for step in range(pieces + 1)
        ]

    def bar(self, x: float, y1: float, y2: float, fill: str) -> str:
        """A bar of stroke 7: a rounded rectangle of that width. The official
        paths draw each bar from its lower end up, so y1 need not be the top."""
        top, bottom = min(y1, y2), max(y1, y2)
        return self.rect(x - 3.5, top - 3.5, 7, bottom - top + 7, 3.5, fill)

    def ring(self, width: float, fill: str, inner: str) -> str:
        """The disc with its blue ring: a filled circle of the ring's width
        around the disc, or the ring alone around transparency."""
        outer, hole = 42 + width / 2, 42 - width / 2
        if inner == "none":
            return self.outline([self.arc(outer, 0, 360), self.arc(hole, 0, 360)], fill, evenodd=True)
        return "\n  ".join([
            self.outline([self.arc(outer, 0, 360)], fill),
            self.circle(*RING_CENTRE, hole, inner),
        ])

    def half_ring(self, width: float, fill: str) -> str:
        """The orange half ring: the right half of the ring, with round caps.
        One outline: down the outside, round the lower cap, back up the inside
        and round the upper cap; every piece runs clockwise."""
        cx, cy = RING_CENTRE
        cap = width / 2
        return self.outline([(
            self.arc(42 + cap, -90, 90)
            + self.arc(cap, 90, -90, (cx, cy + 42))
            + self.arc(42 - cap, 90, -90)
            + self.arc(cap, 90, -90, (cx, cy - 42))
        )], fill)

    def body(self) -> list[str]:
        """Document order of the official emblem: bars, circle, half ring, bars."""
        e, ink = self.e, self.ink
        blue, orange = CLIENT_BLUE, WORDMARK_ACCENT
        white, disc = e.o.handset["fill"], e.o.circle["fill"]
        stroke = e.ring_stroke or float(e.o.circle["stroke-width"])
        shapes = [self.bar(x, y1, y2, blue) for x, y1, y2 in e.blue]
        if ink:
            shapes.append(self.ring(stroke, ink, "none"))
            white = ink
        else:
            shapes.append(self.ring(stroke, blue, disc))
            shapes.append(self.half_ring(stroke + 1, orange))
        if e.glyph == "display" and not ink:
            x, y, w, h, r = DISPLAY
            sx, sy, sw, sh, sr = DISPLAY_SCREEN
            (bx1, by1), (bx2, _), bw = DISPLAY_BASE
            shapes += [
                self.rect(x, y, w, h, r, white),
                self.rect(sx, sy, sw, sh, sr, disc),
                self.rect(*DISPLAY_STAND, 0, white),
                self.rect(bx1, by1 - bw / 2, bx2 - bx1, bw, bw / 2, white),
                self.polygon(pointer_corners(*POINTER_ON_DISPLAY), orange),
            ]
        else:
            shapes.append(self.polygon(pointer_corners(*POINTER_ALONE), white))
        shapes += [self.bar(x, y1, y2, orange) for x, y1, y2 in e.orange]
        return shapes


def pointer_corners(scale: float, tip: tuple[float, float]) -> list[tuple[float, float]]:
    """The corners of the pointer at `scale`, its tip at `tip`."""
    return [(tip[0] + x * scale, tip[1] + y * scale) for x, y in POINTER_SHAPE]


def flat_document(shapes: list[str], title: str, tile: str | None = None, radius: float = 0.0) -> str:
    lines = [
        '<?xml version="1.0" encoding="UTF-8"?>',
        f"<!-- {title} Generated by branding/tools/build.py; do not edit.",
        "     Filled shapes and plain colours only (that renderer draws no stroke):",
        "     clients/mytel-remote/icons/generate-icons.sh draws this file with",
        "     ImageMagick's own SVG renderer. -->",
        f'<svg xmlns="{SVG_NS}" viewBox="0 0 {CLIENT_SIDE} {CLIENT_SIDE}" '
        f'width="{CLIENT_SIDE}" height="{CLIENT_SIDE}">',
    ]
    if tile:
        corner = n(radius)
        lines.append(f'  <rect id="tile" width="{CLIENT_SIDE}" height="{CLIENT_SIDE}" '
                     f'rx="{corner}" ry="{corner}" fill="{tile}"/>')
    lines += [f"  {shape}" for shape in shapes]
    lines.append("</svg>")
    return "\n".join(lines) + "\n"


def build_client_masters(official: Official, repo: Path) -> None:
    """The artwork the native client is built from (see generate-icons.sh)."""
    branding = repo / "branding"
    radius = CLIENT_SIDE * TILE_CORNER_SHARE
    icon = icon_emblem(official, "flat-", ICON_BARS)
    small = icon_emblem(official, "flat-small-", SMALL_BARS, glyph="pointer",
                        ring_stroke=SMALL_RING_STROKE)
    write(branding / "product-icon.svg", flat_document(
        Flat(icon, place(icon, CLIENT_SIDE, ICON_WIDTH_SHARE)).body(),
        "Application icon of MyTel Remote.", CLIENT_TILE, radius))
    write(branding / "product-icon-small.svg", flat_document(
        Flat(small, place(small, CLIENT_SIDE, SMALL_WIDTH_SHARE)).body(),
        "Application icon of MyTel Remote for 16 px to 32 px.", CLIENT_TILE, radius))
    # The tray glyph is the ring and the pointer alone, white, on transparency:
    # a template image on macOS, the adaptive-icon foreground on Android.
    outer = 42 + SMALL_RING_STROKE / 2
    scale = CLIENT_TRAY_SHARE * CLIENT_SIDE / (2 * outer)
    centre = (scale, CLIENT_SIDE / 2 - RING_CENTRE[0] * scale, CLIENT_SIDE / 2 - RING_CENTRE[1] * scale)
    write(branding / "tray-icon-mono.svg", flat_document(
        Flat(small, centre, ink="#ffffff").body(),
        "Tray glyph of MyTel Remote: the ring and the pointer, in white.",
    ))


def render(svg: Path, png: Path, width: int | None = None, height: int | None = None) -> None:
    size = []
    if width:
        size += ["--width", str(width)]
    if height:
        size += ["--height", str(height)]
    subprocess.run(["rsvg-convert", *size, "--output", str(png), str(svg)], check=True)


def build_rasters(repo: Path) -> None:
    svg, png = repo / "branding/svg", repo / "branding/png"
    icon = svg / "mytel-remote-icon.svg"
    small = svg / "mytel-remote-icon-small.svg"
    square = svg / "mytel-remote-icon-square.svg"
    master = lambda size: small if size in SMALL_SIZES else icon  # noqa: E731

    for size in PNG_SIZES:
        render(master(size), png / f"icon-{size}.png", width=size)
    render(square, png / "icon-square-1024.png", width=1024)
    render(square, png / "apple-touch-icon-180.png", width=180)
    lockups = 0
    for name in ("lockup-dark", "lockup-light", "lockup-fa-dark", "lockup-fa-light"):
        render(svg / f"mytel-remote-{name}.svg", png / f"{name}-2x.png", height=224)
        lockups += 1
    print(f"  png   {len(PNG_SIZES)} icon sizes, square 1024, apple-touch 180, {lockups} lock-ups")

    ico = png / "favicon.ico"
    subprocess.run(
        ["magick", *[str(png / f"icon-{size}.png") for size in ICO_SIZES], str(ico)],
        check=True,
    )
    print(f"  ico   favicon.ico ({', '.join(str(size) for size in ICO_SIZES)})")

    # --- What the console ships.
    public = repo / "upstream/cortendesk/public"
    images = public / "assets/images/brand"
    images.mkdir(parents=True, exist_ok=True)
    shutil.copyfile(ico, public / "favicon.ico")
    for size in (16, 32, 192):   # tab icon, hi-dpi tab icon, installable-app icon
        render(master(size), images / f"icon-{size}.png", width=size)
    shutil.copyfile(png / "apple-touch-icon-180.png", images / "apple-touch-icon.png")
    for name in PUBLIC_SVG:
        shutil.copyfile(svg / name, images / name)
    # The browser client's mark: the top bar of a session (30 px), the connect
    # card (60 px) and the error box of a share link (48 px) load this one path,
    # on a screen of two dots per pixel at most, so the 256 px raster is enough.
    rdclient = public / "rdclient"
    rdclient.mkdir(parents=True, exist_ok=True)
    shutil.copyfile(png / "icon-256.png", rdclient / "logo.png")
    print("  copy  favicon.ico, assets/images/brand/*, rdclient/logo.png -> upstream/cortendesk/public")


def main() -> int:
    parser = argparse.ArgumentParser(description="Build the MyTel Remote brand assets.")
    parser.add_argument("--repo", required=True, type=Path)
    args = parser.parse_args()
    repo = args.repo.resolve()

    print("MyTel Remote brand build")
    official = Official(repo / "branding/official/00-mytel-elementor-logo-icon.svg")
    svg = repo / "branding/svg"
    build_emblem(official, svg)
    build_lockups(official, svg,
                  repo / "upstream/cortendesk/public/assets/fonts/estedad/Estedad-VF.woff2")
    build_icons(official, svg)
    build_client_masters(official, repo)
    build_rasters(repo)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
