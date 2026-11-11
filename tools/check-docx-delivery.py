#!/usr/bin/env python3
"""Checks the generated IEEE Word reports before they are exported or submitted.

Run after `python tools/make-ieee-docx.py`, and again after any round-trip through
Word (Save As, Reduce File Size, mobile editors) — those are the steps that silently
drop or clip figures.

    python tools/check-docx-delivery.py            # both reports
    python tools/check-docx-delivery.py --verbose  # per-figure dpi table

Exits 0 when every check passes, 1 otherwise.
"""

import re
import struct
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DOCX = [ROOT / "docs" / "IEEE-SRS-Phase1.docx", ROOT / "docs" / "IEEE-SRS-Phase2.docx"]
ALBUM = ROOT / "docs" / "IEEE-Diagrams-Album.docx"
if ALBUM.exists():
    DOCX.append(ALBUM)
PNG_DIR = ROOT / "docs" / "diagrams" / "png"

EMU = 914400.0
TWIP = 1440.0
MIN_DPI = 200
PLACEHOLDERS = ("__________", "Member 1 name", "Member 1–4", "<Project>", "<author>")


def png_info(data):
    """(pixels_w, pixels_h, dpi or None) read from the PNG header chunks."""
    if data[:8] != b"\x89PNG\r\n\x1a\n":
        return None
    w = h = None
    dpi = None
    pos = 8
    while pos + 8 <= len(data):
        size = struct.unpack(">I", data[pos:pos + 4])[0]
        kind = data[pos + 4:pos + 8]
        body = data[pos + 8:pos + 8 + size]
        if kind == b"IHDR":
            w, h = struct.unpack(">II", body[:8])
        elif kind == b"pHYs" and len(body) >= 9:
            px, _py, unit = struct.unpack(">IIB", body[:9])
            if unit == 1:
                dpi = round(px * 0.0254)
        elif kind == b"IDAT":
            break
        pos += 12 + size
    return w, h, dpi


def paragraphs(xml):
    """Every <w:p> in document order as (own spacing attrs, pStyle id or None, has_drawing)."""
    out = []
    for p in re.findall(r"<w:p\b[^>]*>.*?</w:p>", xml, re.S):
        m = re.search(r"<w:pPr>.*?</w:pPr>", p, re.S)
        ppr = m.group(0) if m else ""
        sp = re.search(r"<w:spacing\b([^>]*)/?>", ppr)
        st = re.search(r'<w:pStyle w:val="([^"]+)"', ppr)
        out.append((sp.group(1) if sp else "", st.group(1) if st else None, "<w:drawing>" in p))
    return out


def paragraph_styles(styles_xml):
    """styleId -> (lineRule, basedOn) for paragraph styles, plus the default style id."""
    rules = {}
    default = "Normal"
    for m in re.finditer(r'<w:style [^>]*w:styleId="([^"]+)"[^>]*>(.*?)</w:style>', styles_xml, re.S):
        sid, body = m.group(1), m.group(2)
        if 'w:type="paragraph"' not in m.group(0):
            continue
        sp = re.search(r"<w:spacing\b([^>]*)/?>", body)
        rule = re.search(r'w:lineRule="(\w+)"', sp.group(1)) if sp else None
        based = re.search(r'<w:basedOn w:val="([^"]+)"', body)
        rules[sid] = (rule.group(1) if rule else None, based.group(1) if based else None)
        if 'w:default="1"' in m.group(0):
            default = sid
    return rules, default


def line_rule(spacing, style, styles, default, seen=()):
    """The line rule a paragraph actually renders under: its own, else its style chain."""
    own = re.search(r'w:lineRule="(\w+)"', spacing)
    if own:
        return own.group(1)
    sid = style or default
    if sid in seen or sid not in styles:
        return None
    rule, based = styles[sid]
    return rule or line_rule("", based, styles, default, seen + (sid,))


def content_box(doc):
    """The smallest declared page text area in inches — no figure may exceed it."""
    sizes = [(int(a) / TWIP, int(b) / TWIP)
             for a, b in re.findall(r'<w:pgSz w:w="(\d+)" w:h="(\d+)"', doc)]
    margins = [tuple(int(g) for g in m.groups()) for m in re.finditer(
        r'<w:pgMar w:top="(\d+)" w:right="(\d+)" w:bottom="(\d+)" w:left="(\d+)"', doc)]
    if not sizes:
        return 7.0, 9.0
    pairs = list(zip(sizes, margins or [(900, 900, 900, 900)] * len(sizes)))
    if not pairs:
        return 7.0, 9.0
    return (min(w - (r + l) / TWIP for (w, _), (t, r, b, l) in pairs),
            min(h - (t + b) / TWIP for (_, h), (t, r, b, l) in pairs))


def checks(path):
    """Yield (check id, verdict, detail) for one .docx."""
    z = zipfile.ZipFile(path)
    doc = z.read("word/document.xml").decode("utf-8")
    styles_xml = z.read("word/styles.xml").decode("utf-8")
    rels = z.read("word/_rels/document.xml.rels").decode("utf-8")

    n_png = len(list(PNG_DIR.glob("*.png")))
    extents = [(int(a), int(b)) for a, b in re.findall(r'<wp:extent cx="(\d+)" cy="(\d+)"\s*/>', doc)]
    media = {n.split("/")[-1] for n in z.namelist() if n.startswith("word/media/") and n != "word/media/"}
    referenced = set(re.findall(r'Target="media/([^"]+)"', rels))
    max_w, max_h = content_box(doc)

    plain = re.sub(r"<[^>]+>", " ", doc)
    plates = len(re.findall(r"diagram album, plate \d+", plain))
    if len(extents) == n_png:
        verdict, detail = "PASS", "%d of %d diagrams embedded" % (len(extents), n_png)
    elif not extents and plates == n_png:
        verdict, detail = "PASS", "%d plates cited; the drawings are in the album" % plates
    else:
        verdict, detail = "FAIL", "%d embedded, %d plate citations, %d diagrams in the set" % (
            len(extents), plates, n_png)
    yield ("figures-present", verdict, detail)
    yield ("media-all-used", "PASS" if media == referenced else "FAIL",
           "%d image parts, %d referenced from the document" % (len(media), len(referenced)))

    # An inline image in a paragraph whose effective line rule is "exact" is cut to that
    # line height. The IEEE template's Normal style sets exactly that, so figure
    # paragraphs have to override it.
    styles, default = paragraph_styles(styles_xml)
    clipped = [line_rule(spacing, style, styles, default)
               for spacing, style, drawn in paragraphs(doc) if drawn]
    clipped = [c for c in clipped if c == "exact"]
    yield ("figures-not-line-clipped", "PASS" if not clipped else "FAIL",
           "%d figure paragraph(s) render under an exact line rule, which cuts the image" % len(clipped)
           if clipped else "no figure paragraph inherits an exact line rule")

    oversize = [(i + 1, round(cx / EMU, 2), round(cy / EMU, 2))
                for i, (cx, cy) in enumerate(extents)
                if cx / EMU > max_w + 0.02 or cy / EMU > max_h + 0.02]
    yield ("figures-fit-the-page", "PASS" if not oversize else "FAIL",
           "text area %.2f x %.2f in — %s" % (max_w, max_h,
            "all figures inside" if not oversize else "overflowing: %s" % oversize[:4]))

    embeds = re.findall(r'r:embed="([^"]+)"', doc)
    rid_target = dict(re.findall(r'Id="([^"]+)"[^>]*Target="media/([^"]+)"', rels))
    dpi_rows, weak = [], []
    for (cx, cy), rid in zip(extents, embeds):
        part = rid_target.get(rid)
        info = png_info(z.read("word/media/" + part)) if part else None
        if not info:
            continue
        pw, _ph, _dpi = info
        effective = pw / (cx / EMU)
        dpi_rows.append((part, pw, round(cx / EMU, 2), round(effective)))
        if effective < MIN_DPI:
            weak.append((part, round(effective)))
    worst = min((d for *_rest, d in dpi_rows), default=0)
    yield ("figures-print-resolution", "PASS" if not weak else "FAIL",
           "worst %.0f dpi, floor %d — below floor: %s" % (worst, MIN_DPI, [w[0] for w in weak[:5]])
           if weak else "worst %.0f dpi, floor %d" % (worst, MIN_DPI))

    text = re.sub(r"<[^>]+>", "", doc)
    # Placeholders hide in the running header too, and that part prints on every page.
    running = "".join(
        re.sub(r"<[^>]+>", "", z.read(n).decode("utf-8", "ignore"))
        for n in z.namelist()
        if re.match(r"word/(header|footer)\d*\.xml$", n)
    )
    left = [p for p in PLACEHOLDERS if p in text or p in running]
    yield ("no-placeholders", "PASS" if not left else "FAIL",
           "clean" if not left else "still in the document: %s" % left)

    captions = len(re.findall(r"Figure \d+ —", text))
    want = len(extents) or plates
    yield ("captions-match-figures", "PASS" if captions == want else "FAIL",
           "%d captions against %d figures" % (captions, want))

    if "--verbose" in sys.argv:
        for part, pw, width_in, d in sorted(dpi_rows, key=lambda r: r[3]):
            print("      %5d dpi  %5d px -> %4.2f in  %s" % (d, pw, width_in, part))


def main():
    failed = 0
    for path in DOCX:
        if not path.exists():
            print("FAIL  %s is missing — run: python tools/make-ieee-docx.py" % path.name)
            failed += 1
            continue
        print(path.name)
        for check, verdict, detail in checks(path):
            if verdict == "FAIL":
                failed += 1
            print("  %-4s %-26s %s" % (verdict, check, detail))
    print("\n%d check(s) failed." % failed if failed else "\nAll checks passed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
