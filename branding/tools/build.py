#!/usr/bin/env python3
"""Build the MyTel Remote product marks and their rasters.

Runs inside the container defined by branding/tools/Dockerfile (see build.sh):

    svg masters   branding/svg/**             written by this script, deterministically
    png + ico     branding/png/**             rsvg-convert + ImageMagick
    deployables   upstream/cortendesk/public  favicon, icons, brand svg copies

The rule this file exists to enforce: the brand mark is never redrawn. Every
path, stroke width, colour and gradient stop of the emblem is read from the
official artwork in branding/official/00-mytel-elementor-logo-icon.svg
(extracted verbatim from mytel.one) and copied into the derived files. A square
icon only selects whole bars of the official emblem; it never changes a shape.

The wordmark is typeset with the brand heading face (Estedad, SIL OFL) and
stored as outlines, so the lock-ups render without any font installed.
"""

from __future__ import annotations

import argparse
import io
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
ICON_WIDTH_SHARE = 0.78       # part of the tile width the emblem spans
ICON_CENTRE_BIAS = 0.5        # 0 centres the ring, 1 centres the whole emblem
TILE_CORNER_SHARE = 0.2237    # corner radius, share of the tile side
ADAPTIVE_GRID = 108.0         # Android adaptive icon canvas
ADAPTIVE_SAFE_ZONE = 66.0     # ... of which the central circle is never cropped
# 16 px and 32 px keep only the ring and the handset: six bars are below the
# resolution of a tab icon there and turn the mark into mud.
SMALL_BARS = {"blue": (), "orange": ()}
SMALL_WIDTH_SHARE = 0.68      # ring diameter as a share of the tile
SMALL_SIZES = (16, 32)

# --- Wordmark ---------------------------------------------------------------
WORDMARK = "MyTel Remote"
WORDMARK_WEIGHT = 800
WORDMARK_CAP_RATIO = 0.46     # cap height as a share of the emblem height
WORDMARK_GAP = 30             # between the emblem and the first letter
WORDMARK_SPACE = 0.16         # extra word space in em; the face's own is too tight

RING_CENTRE = (120.0, 58.0)   # the emblem circle's centre in the artwork
RING_OUTER = 46.0             # ring radius 42 + stroke 8 / 2

PNG_SIZES = (16, 32, 48, 64, 128, 256, 512, 1024)
ICO_SIZES = (16, 32, 48)
PUBLIC_SVG = ("mytel-remote-emblem.svg", "mytel-remote-icon.svg",
              "mytel-remote-lockup-dark.svg", "mytel-remote-lockup-light.svg")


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


class Emblem:
    """The emblem, complete or reduced to chosen bars, at its original size."""

    def __init__(self, official: Official, prefix: str, blue, orange):
        self.o = official
        self.p = prefix
        self.blue = blue
        self.orange = orange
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
        if ink:
            blue = blue_ring = orange = orange_ring = ink
            disc, handset_fill = "none", ink
        else:
            blue, orange = f"url(#{self.p}blue)", f"url(#{self.p}orange)"
            blue_ring = f"url(#{self.p}blue-ring)"
            orange_ring = f"url(#{self.p}orange-ring)"
            disc, handset_fill = circle["fill"], handset["fill"]
        return "\n".join(part for part in [
            bar_group(self.blue, blue, indent) if self.blue else "",
            f'{indent}<circle cx="{circle["cx"]}" cy="{circle["cy"]}" r="{circle["r"]}" '
            f'fill="{disc}" stroke="{blue_ring}" stroke-width="{circle["stroke-width"]}"/>',
            f'{indent}<path d="{handset["d"]}" transform="{handset["transform"]}" '
            f'fill="{handset_fill}"/>',
            f'{indent}<path d="{ring["d"]}" stroke="{orange_ring}" '
            f'stroke-width="{ring["stroke-width"]}" fill="none" stroke-linecap="round"/>',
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

        pen = SVGPathPen(glyph_set, ntos=compact)
        start = pen_x
        for info, pos in zip(buffer.glyph_infos, buffer.glyph_positions):
            name = order[info.codepoint]
            if name == ".notdef":
                sys.exit("the heading face has no glyph for a wordmark character")
            move = Transform(scale, 0, 0, -scale, origin[0] + pen_x * scale, origin[1])
            glyph_set[name].draw(TransformPen(pen, move))
            box = BoundsPen(glyph_set)
            glyph_set[name].draw(TransformPen(box, move))
            if box.bounds:
                bounds.append(box.bounds)
            pen_x += pos.x_advance
        words.append({"d": pen.getCommands(), "x": origin[0] + start * scale,
                      "width": (pen_x - start) * scale})
        pen_x += space_units

    ink = (min(b[0] for b in bounds), min(b[1] for b in bounds),
           max(b[2] for b in bounds), max(b[3] for b in bounds))
    return words, ink


# --------------------------------------------------------------------------
# Marks
# --------------------------------------------------------------------------

def build_emblem(official: Official, out: Path) -> None:
    full = Emblem(official, "emblem-", official.blue_bars, official.orange_bars)
    pad = 1.5
    write(out / "mytel-remote-emblem.svg", document(
        (full.x_min - pad, full.y_min - pad, full.width + 2 * pad, full.height + 2 * pad),
        "MyTel", full.defs(), full.body(),
        "The official MyTel emblem, unchanged.",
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
    x_min, y_min = full.x_min - pad, min(full.y_min, ink[1]) - pad
    y_max = max(full.y_max, ink[3])
    view = (x_min, y_min, ink[2] + pad - x_min, y_max - y_min + pad)

    def text(ink_fill: str) -> str:
        return "\n".join([
            '    <g id="wordmark">',
            f'        <path fill="{ink_fill}" d="{first["d"]}"/>',
            f'        <path fill="{WORDMARK_ACCENT}" d="{second["d"]}"/>',
            "    </g>",
        ])

    for variant, colour in (("dark", WORDMARK_DARK), ("light", WORDMARK_LIGHT)):
        write(out / f"mytel-remote-lockup-{variant}.svg", document(
            view, WORDMARK, full.defs(), full.body() + "\n" + text(colour),
            f"MyTel Remote lock-up for {variant} surfaces: the official emblem, unchanged.",
        ))


def icon_emblem(official: Official, prefix: str, spec: dict) -> Emblem:
    blue = [bar for bar in official.blue_bars if bar[0] in spec["blue"]]
    orange = [bar for bar in official.orange_bars if bar[0] in spec["orange"]]
    if len(blue) != len(spec["blue"]) or len(orange) != len(spec["orange"]):
        sys.exit("a bar list names a bar that the official emblem does not have")
    return Emblem(official, prefix, blue, orange)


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
        "App icon master: the official emblem's ring, handset and six whole bars.",
    ))

    # --- Small sizes (tab icon): ring and handset only, a little larger.
    small = icon_emblem(official, "small-", SMALL_BARS)
    write(out / "mytel-remote-icon-small.svg", document(
        (0, 0, 512, 512), WORDMARK,
        tile_gradient() + "\n" + small.defs(),
        tile_body(512, radius, small, place(small, 512, SMALL_WIDTH_SHARE)),
        "Tab-icon master (16 px and 32 px): the official emblem's ring and handset.",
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
    for variant in ("dark", "light"):
        render(svg / f"mytel-remote-lockup-{variant}.svg",
               png / f"lockup-{variant}-2x.png", height=224)
    print(f"  png   {len(PNG_SIZES)} icon sizes, square 1024, apple-touch 180, 2 lock-ups")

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
    print("  copy  favicon.ico, assets/images/brand/* -> upstream/cortendesk/public")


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
    build_rasters(repo)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
