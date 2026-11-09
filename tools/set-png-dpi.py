#!/usr/bin/env python3
"""Stamp a physical-pixel-size (pHYS) chunk into PNG diagrams so Word and PDF export lay them
out at their real dpi instead of guessing 96.

    python tools/set-png-dpi.py --dir docs/diagrams/png --dpi 300
    python tools/set-png-dpi.py --dir docs/diagrams/png --dpi 300 --check   # report only

Idempotent: a file that already carries the wanted dpi is left alone. Stdlib only.
"""

import argparse
import struct
import sys
import zlib
from pathlib import Path

CHUNK_MAX = 28   # IHDR is 13 bytes of data + 12 bytes of framing


def read_png(data):
    """(width, height, dpi or None, chunks) — chunks is a list of (type, body) in order."""
    if data[:8] != b"\x89PNG\r\n\x1a\n":
        raise ValueError("not a PNG")
    chunks = []
    pos = 8
    width = height = None
    dpi = None
    while pos + 8 <= len(data):
        length = struct.unpack(">I", data[pos:pos + 4])[0]
        kind = data[pos + 4:pos + 8]
        body = data[pos + 8:pos + 8 + length]
        crc = data[pos + 8 + length:pos + 12 + length]
        if len(crc) != 4 or zlib.crc32(kind + body) != struct.unpack(">I", crc)[0]:
            raise ValueError("corrupt chunk %s at offset %d" % (kind, pos))
        if kind == b"IHDR":
            width, height = struct.unpack(">II", body[:8])
        elif kind == b"pHYs":
            px, _py, unit = struct.unpack(">IIB", body[:9])
            dpi = round(px * 0.0254) if unit == 1 else None
        chunks.append((kind, body))
        pos += 12 + length
        if kind == b"IEND":
            break
    return width, height, dpi, chunks


def build(chunks):
    out = [b"\x89PNG\r\n\x1a\n"]
    for kind, body in chunks:
        out.append(struct.pack(">I", len(body)) + kind + body)
        out.append(struct.pack(">I", zlib.crc32(kind + body)))
    return b"".join(out)


def physs(dpi):
    per_metre = round(dpi / 0.0254)
    return struct.pack(">IIB", per_metre, per_metre, 1)


def stamp(path, dpi, check_only):
    data = path.read_bytes()
    _w, _h, current, chunks = read_png(data)
    if current == dpi:
        return "already %d dpi" % dpi
    if check_only:
        return "needs %d dpi (has %s)" % (dpi, current if current else "nothing")
    body = physs(dpi)
    if current is None:
        chunks.insert(1, (b"pHYs", body))        # straight after IHDR
    else:
        chunks = [(b"pHYs", body) if kind == b"pHYs" else (kind, body)
                  for kind, body in chunks]
    path.write_bytes(build(chunks))
    again = read_png(path.read_bytes())
    if again[2] != dpi:
        raise SystemExit("wrote %s but it now reads %s dpi" % (path, again[2]))
    return "stamped %d dpi" % dpi


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--dir", default=str(Path(__file__).resolve().parent.parent / "docs" / "diagrams" / "png"))
    parser.add_argument("--file", help="stamp this one PNG instead of a whole directory")
    parser.add_argument("--dpi", type=int, default=300)
    parser.add_argument("--check", action="store_true", help="report what would change, write nothing")
    args = parser.parse_args()

    if args.file:
        files = [Path(args.file)]
        if not files[0].exists():
            raise SystemExit("no such PNG: %s" % files[0])
    else:
        files = sorted(Path(args.dir).glob("*.png"))
        if not files:
            raise SystemExit("no PNGs found in %s" % args.dir)
    changed = 0
    for path in files:
        note = stamp(path, args.dpi, args.check)
        if not note.startswith("already"):
            changed += 1
    print("%s %d dpi into %d/%d PNGs in %s"
          % ("would stamp" if args.check else "stamped", args.dpi, changed, len(files), args.dir))
    return 0


if __name__ == "__main__":
    sys.exit(main())
