#!/usr/bin/env python3
"""Render every PlantUML source to PNG at the sharpest dpi that still fits the renderer.

    python docs/diagrams/tools/render-png.py            # uses tools/plantuml.jar
    python docs/diagrams/tools/render-png.py --check     # report the dpi each file would get

PlantUML silently clamps a PNG to 4096 px, which squashes the drawing off aspect — it hit
seven of these diagrams at a flat -Sdpi=300. The safe dpi is derived from the SVG geometry
(a PNG is svg_units * dpi / 96 pixels) and the result is re-measured, so a distorted or
clamped file fails the build instead of reaching the report. The dpi is then stamped into
the PNG so Word lays it out at that dpi instead of guessing 96.
"""

import argparse
import re
import struct
import subprocess
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
DIAGRAMS = HERE.parent
ROOT = DIAGRAMS.parent.parent
SRC = DIAGRAMS / "src"
SVG = DIAGRAMS / "svg"
PNG = DIAGRAMS / "png"

MAX_DPI = 300
PIXEL_LIMIT = 4000      # stay clear of PlantUML's 4096 px clamp
SVG_UNITS_PER_INCH = 96.0
ASPECT_TOLERANCE = 0.02


def png_pixels(path):
    data = Path(path).read_bytes()
    pos = 8
    while pos + 8 <= len(data):
        length = struct.unpack(">I", data[pos:pos + 4])[0]
        kind = data[pos + 4:pos + 8]
        if kind == b"IHDR":
            return struct.unpack(">II", data[pos + 8:pos + 16])
        if kind == b"IDAT":
            break
        pos += 12 + length
    raise SystemExit("no IHDR in %s" % path)


def svg_size(path):
    text = Path(path).read_text(encoding="utf-8")
    m = re.search(r'viewBox="0 0 ([\d.]+) ([\d.]+)"', text)
    if not m:
        raise SystemExit("%s has no viewBox to measure" % path)
    return float(m.group(1)), float(m.group(2))


def safe_dpi(width_units, height_units):
    return max(100, min(MAX_DPI, int(PIXEL_LIMIT * SVG_UNITS_PER_INCH / max(width_units, height_units))))


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--jar", default=str(HERE / "plantuml.jar"))
    parser.add_argument("--check", action="store_true", help="print the plan, run nothing")
    args = parser.parse_args()

    files = sorted(SRC.glob("*.puml"))
    if not files:
        raise SystemExit("no .puml sources in %s — run node tools/split-puml.js first" % SRC)

    plan = []
    for source in files:
        svg = SVG / (source.stem + ".svg")
        if not svg.exists():
            raise SystemExit("%s has no rendered SVG beside it — run render.sh" % source.name)
        w, h = svg_size(svg)
        dpi = safe_dpi(w, h)
        expected = (round(w * dpi / SVG_UNITS_PER_INCH), round(h * dpi / SVG_UNITS_PER_INCH))
        plan.append((source, dpi, expected))

    if args.check:
        for source, dpi, expected in plan:
            print("%-58s %3d dpi -> %4d x %d" % (source.name, dpi, expected[0], expected[1]))
        return 0

    for source, dpi, expected in plan:
        subprocess.run(
            ["java", "-jar", args.jar, "-tpng", "-Sdpi=%d" % dpi,
             "-o", str(PNG.resolve()), str(source)],
            check=True, capture_output=True,
        )
        out = PNG / (source.stem + ".png")
        width, height = png_pixels(out)
        if max(width, height) >= 4096:
            raise SystemExit("%s came back clamped at %dx%d — lower MAX_DPI" % (source.name, width, height))
        got, want = width / height, expected[0] / expected[1]
        if abs(got - want) / want > ASPECT_TOLERANCE:
            raise SystemExit(
                "%s is %dx%d (%.3f) but the SVG asks for %dx%d (%.3f) — the renderer distorted it"
                % (source.name, width, height, got, *expected, want)
            )
        subprocess.run([sys.executable, str(ROOT / "tools" / "set-png-dpi.py"),
                        "--file", str(out), "--dpi", str(dpi)], check=True,
                       stdout=subprocess.DEVNULL)

    print("rendered %d PNGs at %s dpi" % (len(plan), ", ".join(str(d) for d in sorted({dpi for _s, dpi, _e in plan}, reverse=True))))
    return 0


if __name__ == "__main__":
    sys.exit(main())
