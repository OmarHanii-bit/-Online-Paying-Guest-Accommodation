#!/usr/bin/env python3
"""Build the two IEEE-format SRS deliverables from the Markdown docs and the supplied IEEE template.

    python tools/make-ieee-docx.py [--template path] [--outdir docs]

Reads docs/SRS.md and docs/design.md, writes docs/IEEE-SRS-Phase1.docx and docs/IEEE-SRS-Phase2.docx.
The template is opened read-only; nothing in it is modified, and the outputs are new files.
The template copy kept at docs/SRS_template-ieee.docx is used unless --template names another one.
"""

import argparse
import datetime
import json
import re
import struct
import sys
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DOCS = ROOT / "docs"
PNG_DIR = DOCS / "diagrams" / "png"

EMU = 914_400            # English Metric Units per inch
TWIP = 1440
PNG_DEFAULT_DPI = 96     # what Word assumes for a PNG with no pHYs chunk
MIN_DPI = 200            # the resolution floor for print and phone zoom
MIN_W_EMU = 3_000_000    # a 400 px diagram would otherwise print postage-stamp sized
CAPTION_RESERVE_IN = 0.6 # vertical room kept free for the caption under a figure
# Ceiling on the height a diagram may take on the page when it is embedded. It trades pages for
# no resolution: shrinking a 300 dpi PNG keeps it far above the MIN_DPI floor below.
FIGURE_MAX_HEIGHT_IN = 2.2

W_NS = "http://schemas.openxmlformats.org/wordprocessingml/2006/main"
A_NS = "http://schemas.openxmlformats.org/drawingml/2006/main"
PIC_NS = "http://schemas.openxmlformats.org/drawingml/2006/picture"
W = "{%s}" % W_NS

# ----------------------------------------------------------------------------- markdown


class Sec:
    def __init__(self, level, title, key):
        self.level = level
        self.title = title
        self.key = key
        self.blocks = []


def parse_markdown(text):
    """Headings, paragraphs, lists, pipe tables and fences — the subset these docs use."""
    lines = re.split(r"\r\n|\r|\n", text)
    blocks = []
    i = 0
    n = len(lines)
    while i < n:
        line = lines[i]
        m = re.match(r"^(#{1,4})\s+(.*)$", line)
        if m:
            blocks.append(("h", len(m.group(1)), m.group(2).strip()))
            i += 1
            continue
        if re.match(r"^\s*```", line):
            lang = line.strip()[3:].strip().lower()
            body = []
            i += 1
            while i < n and not re.match(r"^\s*```", lines[i]):
                body.append(lines[i])
                i += 1
            i += 1
            blocks.append(("fence", lang, "\n".join(body)))
            continue
        if re.match(r"^\s*\|", line):
            rows = []
            while i < n and re.match(r"^\s*\|", lines[i]):
                cells = [c.strip() for c in re.split(r"\s*\|\s*", lines[i].strip().strip("|"))]
                if not re.match(r"^[\s:|-]+$", "|".join(cells)):
                    rows.append(cells)
                i += 1
            if rows:
                blocks.append(("table", rows))
            continue
        if re.match(r"^\s*[-*]\s+", line):
            items = []
            while i < n and re.match(r"^\s*[-*]\s+", lines[i]):
                items.append(re.sub(r"^\s*[-*]\s+", "", lines[i]).strip())
                i += 1
            blocks.append(("ul", items))
            continue
        if re.match(r"^\s*\d+[.)]\s+", line):
            items = []
            while i < n and re.match(r"^\s*\d+[.)]\s+", lines[i]):
                items.append(re.sub(r"^\s*\d+[.)]\s+", "", lines[i]).strip())
                i += 1
            blocks.append(("ol", items))
            continue
        if line.strip() == "":
            i += 1
            continue
        para = []
        while i < n and lines[i].strip() != "" and not re.match(
            r"^(#{1,4}\s|\s*```|\s*\||\s*[-*]\s|\s*\d+[.)]\s)", lines[i]
        ):
            para.append(lines[i].strip())
            i += 1
        blocks.append(("p", " ".join(para)))
    return blocks


def section_key(title):
    m = re.match(r"^(\d+(?:\.\d+)*)[.\s]", title)
    if m:
        return m.group(1)
    m = re.match(r"^(UC-\d+|TC-\d+[A-Z]?|TR-\d+|M\d+)\b", title)
    return m.group(1) if m else None


def load_doc(path):
    """Return {key: Sec} plus the ordered heading list for one Markdown file."""
    secs = {}
    order = []
    current = None
    for block in parse_markdown(Path(path).read_text(encoding="utf-8")):
        if block[0] == "h":
            sec = Sec(block[1], block[2], section_key(block[2]))
            secs.setdefault(sec.key or sec.title.lower(), sec)
            secs.setdefault(sec.title.lower(), sec)
            order.append(sec)
            current = sec
            continue
        if current is not None:
            current.blocks.append(block)
    return secs, order


def figure_caption(section):
    """"3.5 System sequence diagram — express interest…" without the leading section number."""
    return re.sub(r"^\d+(?:\.\d+)*\s+", "", section.strip())


class Corpus:
    def __init__(self):
        self.srs, self.srs_order = load_doc(DOCS / "SRS.md")
        self.design, self.design_order = load_doc(DOCS / "design.md")
        self.demo, _ = load_doc(DOCS / "demo" / "README.md")
        index = json.loads((DOCS / "diagrams" / "src" / "index.json").read_text(encoding="utf-8"))
        self.figure_by_section = {}
        self.figure_pool = {}
        for entry in index:
            section = entry["section"].strip()
            png = Path(entry["file"]).with_suffix(".png").name
            self.figure_by_section[section] = png
            key = section_key(section) or section.lower()
            self.figure_pool.setdefault(key, []).append((png, figure_caption(section)))

    def figures_for(self, key):
        """A fresh list, because emit() consumes it as it meets each PlantUML block."""
        return list(self.figure_pool.get(key, []))

    def sec(self, which, key):
        book = {"srs": self.srs, "design": self.design, "demo": self.demo}[which]
        found = book.get(key)
        if found is None:
            raise KeyError("no section %r in %s" % (key, which))
        return found

    def text(self, which, key):
        return blocks_text(self.sec(which, key).blocks)

    def png_for(self, section_title):
        name = self.figure_by_section.get(section_title.strip())
        if name and (PNG_DIR / name).exists():
            return name
        return None


def blocks_text(blocks):
    out = []
    for block in blocks:
        if block[0] == "p":
            out.append(block[1])
        elif block[0] in ("ul", "ol"):
            out.extend(block[1])
    return " ".join(out)


# ----------------------------------------------------------------------------- inline runs


def esc(text):
    return text.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")


TOKEN = re.compile(r"(\*\*[^*]+\*\*|`[^`]+`|\[[^\]]+\]\([^)]+\)|(?<!\*)\*[^*]+\*(?!\*))")


def runs(text, rpr=""):
    """Inline Markdown -> runs. Links keep their label; the URL goes in the reference list."""
    xml = []
    for piece in TOKEN.split(esc(text)):
        if not piece:
            continue
        if piece.startswith("**") and piece.endswith("**"):
            xml.append(rpr_run(piece[2:-2], merge(rpr, "<w:b/>")))
        elif piece.startswith("`") and piece.endswith("`"):
            xml.append(
                rpr_run(
                    piece[1:-1],
                    merge(rpr, '<w:rFonts w:ascii="Consolas" w:hAnsi="Consolas" /><w:sz w:val="18" />'),
                )
            )
        elif piece.startswith("["):
            label = re.match(r"\[([^\]]+)\]", piece).group(1)
            xml.append(rpr_run(label, merge(rpr, "<w:u w:val='single' />")))
        elif piece.startswith("*") and piece.endswith("*") and len(piece) > 2:
            xml.append(rpr_run(piece[1:-1], merge(rpr, "<w:i/>")))
        else:
            xml.append(rpr_run(piece, rpr))
    return "".join(xml)


def rpr_run(text, rpr):
    if not text:
        return ""
    space = ' xml:space="preserve"' if text != text.strip() or "  " in text else ""
    return "<w:r>%s<w:t%s>%s</w:t></w:r>" % (rpr, space, text)


def merge(rpr, extra):
    if not rpr:
        return "<w:rPr>%s</w:rPr>" % extra
    return rpr.replace("</w:rPr>", "%s</w:rPr>" % extra)


# ----------------------------------------------------------------------------- document


class Ieee:
    # Figures and tables are sized to the template's own text area; main() replaces this
    # guess with the value read out of the template before any document is built.
    page_box = (6.5, 9.0)

    def __init__(self, embed_figures=True):
        self.body = []
        self.toc = []
        self.images = []          # (package name, png filename)
        self.figure_index = []    # (figure number, caption, png) for the appendix index
        self.embed_figures = embed_figures
        self.revision_rows = []
        self.cover_fields = {}
        self._bm = 500
        self._n1 = 0
        self._n2 = 0

    @property
    def content_dxa(self):
        return int(self.page_box[0] * TWIP)

    # -- primitives

    def p(self, style, content, ppr="", rpr=""):
        head = ""
        if ppr or style:
            inner = ('<w:pStyle w:val="%s" />' % style) if style else ""
            head = "<w:pPr>%s%s</w:pPr>" % (inner, ppr)
        self.body.append("<w:p>%s%s</w:p>" % (head, content))

    def para(self, text, style="Normal"):
        self.p(style, runs(text))

    def bullet(self, text, level=0, marker="•"):
        left = 634 + 340 * level
        ppr = (
            '<w:tabs><w:tab w:val="left" w:pos="%d" /></w:tabs>'
            '<w:ind w:left="%d" w:hanging="317" />' % (left, left)
        )
        content = rpr_run(marker, "") + "<w:r><w:tab /></w:r>" + runs(text)
        self.p("bullet", content, ppr=ppr)

    def item(self, text, marker):
        self.bullet(text, marker=marker)

    def note(self, text):
        self.p("Normal", runs(text), ppr='<w:ind w:left="634" />')

    def code(self, text):
        for line in text.split("\n"):
            rpr = (
                '<w:rPr><w:rFonts w:ascii="Consolas" w:hAnsi="Consolas" />'
                "<w:sz w:val=\"14\" /></w:rPr>"
            )
            self.p(
                "Normal",
                rpr_run(line, rpr),
                ppr='<w:spacing w:before="0" w:after="0" w:line="200" w:lineRule="exact" />'
                '<w:ind w:left="634" />',
            )

    # -- structure

    def h1(self, title):
        self._n1 += 1
        self._n2 = 0
        self._heading(1, title, "%d." % self._n1)

    def h2(self, title):
        self._n2 += 1
        self._heading(2, title, "%d.%d" % (self._n1, self._n2))

    def _heading(self, level, title, number):
        self._bm += 1
        name = "_Toc9%05d" % self._bm
        style = "Heading1" if level == 1 else "Heading2"
        content = '<w:bookmarkStart w:id="%d" w:name="%s" />%s<w:bookmarkEnd w:id="%d" />' % (
            self._bm,
            name,
            runs(title),
            self._bm,
        )
        self.p(style, content)
        self.toc.append((level, number, title, name))

    def appendix(self, title):
        self._bm += 1
        name = "_Toc9%05d" % self._bm
        content = '<w:bookmarkStart w:id="%d" w:name="%s" />%s<w:bookmarkEnd w:id="%d" />' % (
            self._bm,
            name,
            runs(title),
            self._bm,
        )
        self.p("TOCEntry", content)
        self.toc.append((1, "", title, name))

    def level4(self, number, title):
        content = rpr_run(number, "") + "<w:r><w:tab />%s</w:r>" % runs(title)
        self.p("level4", content)

    def requirement(self, tag, text):
        ppr = '<w:tabs><w:tab w:val="left" w:pos="2348" /></w:tabs>'
        content = rpr_run(tag, "") + "<w:r><w:tab />%s</w:r>" % runs(text)
        self.p("requirement", content, ppr=ppr)

    def spacer(self):
        self.p("Normal", "")

    # -- tables

    def table(self, rows, widths, header=True, pt=9):
        total = sum(widths)
        if total != self.content_dxa:
            widths = [int(w * self.content_dxa / total) for w in widths]
        sz = pt * 2
        border = (
            '<w:tblBorders>'
            '<w:top w:val="single" w:sz="6" w:space="0" w:color="auto" />'
            '<w:left w:val="single" w:sz="6" w:space="0" w:color="auto" />'
            '<w:bottom w:val="single" w:sz="6" w:space="0" w:color="auto" />'
            '<w:right w:val="single" w:sz="6" w:space="0" w:color="auto" />'
            '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="auto" />'
            '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="auto" />'
            "</w:tblBorders>"
        )
        xml = [
            "<w:tbl><w:tblPr><w:tblW w:w=\"0\" w:type=\"auto\" />%s"
            '<w:tblLayout w:type="fixed" /><w:tblCellMar>'
            '<w:top w:w="14" w:type="dxa" /><w:bottom w:w="14" w:type="dxa" />'
            '<w:left w:w="57" w:type="dxa" /><w:right w:w="57" w:type="dxa" />'
            "</w:tblCellMar>"
            '<w:tblLook w:val="0000" w:firstRow="1" w:lastRow="0" w:firstColumn="0" '
            'w:lastColumn="0" w:noHBand="0" w:noVBand="0" /></w:tblPr><w:tblGrid>%s</w:tblGrid>'
            % (
                border,
                "".join('<w:gridCol w:w="%d" />' % w for w in widths),
            )
        ]
        for r, row in enumerate(rows):
            is_head = header and r == 0
            tr = ['<w:tr>']
            if is_head:
                tr[0] = '<w:trPr><w:tblHeader /></w:trPr><w:tr>'
            for c, cell in enumerate(row[: len(widths)]):
                width = widths[c]
                tr.append(
                    '<w:tc><w:tcPr><w:tcW w:w="%d" w:type="dxa" />'
                    '<w:vAlign w:val="top" /></w:tcPr>' % width
                )
                ppr = (
                    '<w:spacing w:before="0" w:after="0" w:line="200" w:lineRule="exact" />'
                    '<w:rPr>%s</w:rPr>' % ("<w:b/>" if is_head else "")
                )
                pieces = cell.split("<br>") if "<br>" in cell else [cell]
                for piece in pieces:
                    tr.append(
                        "<w:p><w:pPr>%s</w:pPr>%s</w:p>"
                        % (
                            ppr,
                            runs(piece, '<w:rPr><w:sz w:val="%d" /><w:szCs w:val="%d" />%s</w:rPr>'
                                 % (sz, sz, "<w:b/>" if is_head else "")),
                        )
                    )
                tr.append("</w:tc>")
            tr.append("</w:tr>")
            xml.append("".join(tr))
        xml.append("</w:tbl>")
        self.body.append("".join(xml))
        self.p("Normal", "", ppr='<w:spacing w:before="0" w:after="120" />')

    def revision_table(self, rows):
        widths = [1560, 900, 5600, 1588]
        self.table(
            [["Name", "Date", "Reason For Changes", "Version"]] + rows,
            widths,
            header=True,
            pt=9,
        )

    # -- figures

    def _place(self, png):
        path = PNG_DIR / png
        px_w, px_h, dpi = png_info(path)
        # Placed size is capped by the page, by the resolution floor and by FIGURE_MAX_HEIGHT_IN:
        # a soft PNG is shrunk until it stops blurring rather than stretched to fill the column,
        # and the height ceiling is what keeps 35 inline diagrams inside the page budget.
        box_w = self.page_box[0] * EMU
        box_h = (self.page_box[1] - CAPTION_RESERVE_IN) * EMU
        cx = int(min(max(px_w / dpi * EMU, MIN_W_EMU), box_w, px_w / MIN_DPI * EMU,
                     box_h * px_w / px_h,
                     FIGURE_MAX_HEIGHT_IN * EMU * px_w / px_h))
        return cx, int(cx * px_h / px_w)

    def _drawing(self, cx, cy, png):
        """Register one PNG and return the inline drawing markup for it, numbered in draw order."""
        number = len(self.images) + 1
        self._bm += 1
        rid = "rIdImg%d" % number
        self.images.append(("image%d.png" % number, png))
        return (
            '<w:drawing><wp:inline xmlns:a="%s" xmlns:pic="%s" '
            'distT="0" distB="0" distL="0" distR="0">'
            '<wp:extent cx="%d" cy="%d" /><wp:effectExtent l="0" t="0" r="0" b="0" />'
            '<wp:docPr id="%d" name="Figure %d" />'
            '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="%s" noChangeAspect="1" />'
            "</wp:cNvGraphicFramePr>"
            "<a:graphic><a:graphicData uri=\"%s\">"
            "<pic:pic><pic:nvPicPr><pic:cNvPr id=\"%d\" name=\"%s\" /><pic:cNvPicPr /></pic:nvPicPr>"
            '<pic:blipFill><a:blip r:embed="%s" /><a:stretch><a:fillRect /></a:stretch>'
            "</pic:blipFill>"
            '<pic:spPr><a:xfrm><a:off x="0" y="0" /><a:ext cx="%d" cy="%d" /></a:xfrm>'
            '<a:prstGeom prst="rect"><a:avLst /></a:prstGeom></pic:spPr>'
            "</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing>"
            % (A_NS, PIC_NS, cx, cy, self._bm, number, A_NS, PIC_NS, self._bm,
               esc(png), rid, cx, cy)
        ), number

    def _caption(self, number, caption, png):
        rpr = '<w:rPr><w:i /><w:sz w:val="18" /><w:szCs w:val="18" /></w:rPr>'
        return rpr_run("Figure %d — %s (png: %s)" % (number, caption, png), rpr)

    def figure(self, png, caption):
        if not self.embed_figures:
            number = self.figure_pointer(png, caption)
            self.figure_index.append((number, caption, png))
            return
        cx, cy = self._place(png)
        drawing, number = self._drawing(cx, cy, png)
        self.p("Normal", "<w:r>%s</w:r>" % drawing,
               ppr='<w:spacing w:before="60" w:after="0" w:line="240" w:lineRule="auto" />'
                   '<w:jc w:val="center" />')
        self.p(
            "Normal", self._caption(number, caption, png),
            ppr='<w:spacing w:before="40" w:after="80" w:line="240" w:lineRule="auto" />'
                '<w:jc w:val="center" />',
        )
        self.figure_index.append((number, caption, png))

    def figure_pointer(self, png, caption):
        """Album mode: one line where the plate would otherwise stand, so the text keeps naming
        the figure the reader is told to look at while the drawing itself costs no page here."""
        number = len(self.figure_index) + 1
        rpr = '<w:rPr><w:i /><w:sz w:val="18" /><w:szCs w:val="18" /></w:rPr>'
        self.p(
            "Normal",
            rpr_run("Figure %d — %s (diagram album, plate %d)" % (number, caption, number), rpr),
            ppr='<w:spacing w:before="40" w:after="80" w:line="240" w:lineRule="auto" />',
        )
        return number

    # -- bulk Markdown

    def emit(self, blocks, depth=0, skip_fence=True, figures=None):
        """Body blocks of one source section. `figures` is consumed at each PlantUML block,
        so a diagram lands where its own text describes it rather than in a gallery."""
        for block in blocks:
            kind = block[0]
            if kind == "h":
                continue
            if kind == "p":
                self.para(block[1])
            elif kind == "ul":
                for item in block[1]:
                    self.bullet(item, level=depth)
            elif kind == "ol":
                for num, item in enumerate(block[1], 1):
                    self.item(item, marker="%d." % num)
            elif kind == "table":
                self.markdown_table(block[1])
            elif kind == "fence":
                if block[1] == "plantuml" and figures:
                    png, caption = figures.pop(0)
                    if (PNG_DIR / png).exists():
                        self.figure(png, caption)
                    continue
                if skip_fence and block[1] == "plantuml":
                    continue
                self.code(block[2])

    def markdown_table(self, rows):
        cols = max(len(r) for r in rows)
        rows = [r + [""] * (cols - len(r)) for r in rows]
        weights = []
        for c in range(cols):
            longest = max(len(re.sub(r"[*`]", "", r[c])) for r in rows)
            weights.append(max(900, min(longest * 95, 4600)))
        pt = 9 if cols <= 3 else (8 if cols <= 4 else 7)
        self.table(rows, weights, header=True, pt=pt)

    # -- assembly

    def document(self, template, project, date_line):
        cover = patch_cover("".join(template.parts["cover"]), project, date_line, self.cover_fields)
        middle = "".join(template.parts["revision_heading"])
        spacer = "".join(template.parts["spacer"])
        return (
            template.head
            + cover
            + template.parts["toc_entry"]
            + toc_xml(self.toc)
            + middle
            + self.revision_markup()
            + spacer
            + "".join(self.body)
            + template.parts["sectpr"]
            + "</w:body></w:document>"
        )

    def revision_markup(self):
        start = len(self.body)
        self.revision_table(self.revision_rows)
        markup = "".join(self.body[start:])
        del self.body[start:]
        return markup


def patch_cover(xml, project, date_line, fields):
    """Fill the template's cover from docs/SRS.md, so no hand typing into Word is ever needed.
    The template writes "Prepared by <author>" itself, so only the value goes in."""
    organization = esc("Institution / course: " + fields["Institution / course"])
    instructors = fields.get("Course instructor")
    if instructors:
        organization += "</w:t><w:br/><w:t>" + esc("Course Instructor: " + instructors)
    return (
        xml.replace("&lt;Project&gt;", esc(project))
        .replace("Version 1.0 approved", esc("Version " + fields["Version"]))
        .replace("&lt;date created&gt;", esc(date_line))
        .replace("&lt;author&gt;", esc(fields["Prepared by"]))
        .replace("&lt;organization&gt;", organization)
    )


def toc_xml(entries):
    """Rebuild the cached TOC result, keeping the field start/end the template opens with."""
    prefix = [
        (1, "", "Table of Contents", "_Toc441230970", "ii"),
        (1, "", "Revision History", "_Toc441230971", "ii"),
    ]
    rows = prefix + [(lvl, num, title, bm, str(page)) for (lvl, num, title, bm), page in
                     zip(entries, range(1, len(entries) + 1))]
    xml = []
    for i, (lvl, number, title, bm, page) in enumerate(rows):
        style = "TOC1" if lvl == 1 else "TOC2"
        bold0 = lvl == 1
        out = ['<w:p><w:pPr><w:pStyle w:val="%s" />' % style]
        if lvl == 2:
            out.append('<w:tabs><w:tab w:val="left" w:pos="720" /></w:tabs><w:rPr><w:noProof /></w:rPr>')
        out.append("</w:pPr>")
        if i == 0:
            out.append(
                '<w:r><w:fldChar w:fldCharType="begin" /></w:r>'
                '<w:r><w:instrText xml:space="preserve"> TOC \\o "1-2" \\t "TOCentry,1" </w:instrText></w:r>'
                '<w:r><w:fldChar w:fldCharType="separate" /></w:r>'
            )
        npr = "<w:rPr><w:noProof /></w:rPr>" if lvl == 2 else ""
        if number:
            out.append('<w:r>%s<w:t>%s</w:t></w:r>' % (npr, esc(number)))
        out.append('<w:r>%s<w:tab />%s</w:r>' % (npr, runs(title)))
        out.append("<w:r>%s<w:tab /></w:r>" % npr)
        out.append(
            '<w:r>%s<w:fldChar w:fldCharType="begin" /></w:r>'
            '<w:r>%s<w:instrText xml:space="preserve"> PAGEREF %s \\h </w:instrText></w:r>'
            '<w:r>%s<w:fldChar w:fldCharType="separate" /></w:r>'
            "<w:r>%s<w:t>%s</w:t></w:r>"
            '<w:r>%s<w:fldChar w:fldCharType="end" /></w:r>' % (npr, npr, bm, npr, npr, page, npr)
        )
        if i == len(rows) - 1:
            out.append('<w:r><w:fldChar w:fldCharType="end" /></w:r>')
        out.append("</w:p>")
        xml.append("".join(out))
    return "".join(xml)


def png_info(path):
    """(pixels wide, pixels high, native dpi) — the dpi Word would otherwise guess as 96."""
    data = Path(path).read_bytes()
    if data[:8] != b"\x89PNG\r\n\x1a\n":
        raise SystemExit("not a PNG: %s" % path)
    pos = 8
    size_px = None
    while pos + 8 <= len(data):
        length = struct.unpack(">I", data[pos:pos + 4])[0]
        kind = data[pos + 4:pos + 8]
        body = data[pos + 8:pos + 8 + length]
        if kind == b"IHDR":
            size_px = struct.unpack(">II", body[:8])
        elif kind == b"pHYs" and len(body) >= 9:
            per_meter, _y, unit = struct.unpack(">IIB", body[:9])
            if unit == 1:
                return size_px[0], size_px[1], max(1, round(per_meter * 0.0254))
        elif kind == b"IDAT":
            break
        pos += 12 + length
    return size_px[0], size_px[1], PNG_DEFAULT_DPI


def text_area_in(template):
    """The narrowest live text area the template's sections declare, in inches."""
    areas = []
    for sect in re.findall(r"<w:sectPr\b[^>]*>.*?</w:sectPr>", template.raw, re.S):
        size = re.search(r'<w:pgSz w:w="(\d+)" w:h="(\d+)"', sect)
        margin = re.search(
            r'<w:pgMar w:top="(\d+)" w:right="(\d+)" w:bottom="(\d+)" w:left="(\d+)"', sect)
        if size and margin:
            w, h = (int(v) for v in size.groups())
            t, r, b, l = (int(v) for v in margin.groups())
            areas.append(((w - r - l) / TWIP, (h - t - b) / TWIP))
    if not areas:
        raise SystemExit("the IEEE template declares no page size or margins")
    return min(w for w, _ in areas), min(h for _, h in areas)


# ----------------------------------------------------------------------------- template


class Template:
    def __init__(self, path):
        if not Path(path).exists():
            raise SystemExit(
                "IEEE template not found at %s\nPass --template with your copy of SRS_template-ieee.docx." % path
            )
        self.path = str(path)
        archive = zipfile.ZipFile(self.path)
        self.raw = archive.read("word/document.xml").decode("utf-8")
        for prefix, uri in re.findall(r'xmlns:(\w+)="([^"]+)"', re.search(r"<w:document ([^>]*)>", self.raw).group(1)):
            ET.register_namespace(prefix, uri)
        root = ET.fromstring(self.raw)
        kids = list(root.find(W + "body"))
        self.head = self.raw[: self.raw.index("<w:body>") + len("<w:body>")]
        self.parts = {
            "cover": [dump(kids[i]) for i in range(0, 9)],
            "toc_entry": dump(kids[9]),
            "revision_heading": [dump(kids[i]) for i in (44, 45, 46)],
            "spacer": [dump(kids[i]) for i in (48, 49, 50)],
            "sectpr": dump(kids[-1]),
        }


def dump(element):
    return ET.tostring(element, encoding="unicode")


# ----------------------------------------------------------------------------- content


def fr_rows(corpus):
    table = first_table(corpus.sec("srs", "4").blocks)
    return {row[0]: row[1] for row in table[1:]}


def nfr_rows(corpus):
    table = first_table(corpus.sec("srs", "5").blocks)
    return {row[0]: (row[1], row[2]) for row in table[1:]}


def traceability(corpus):
    table = first_table(corpus.sec("srs", "9").blocks)
    return table[1:]


def first_table(blocks):
    for block in blocks:
        if block[0] == "table":
            return block[1]
    raise SystemExit("expected a table")


def roles_table(corpus):
    """Return the shared role table, read from docs/SRS.md §11, used by both phase reports."""
    return first_table(corpus.sec("srs", "11").blocks)


def uc_feature_tables(corpus):
    """{UC id: {'frs': [...], 'nfrs': [...], 'tests': [...]}} from the traceability matrix."""
    out = {}
    for row in traceability(corpus):
        ids = re.findall(r"(?:FR|NFR)-\d+", row[0])
        ucs = re.findall(r"UC-\d+", row[1])
        tests = re.findall(r"TC-\d+[A-Z]?", row[4])
        for uc in ucs:
            entry = out.setdefault(uc, {"frs": [], "nfrs": [], "tests": []})
            entry["frs"] += [i for i in ids if i.startswith("FR")]
            entry["nfrs"] += [i for i in ids if i.startswith("NFR")]
            entry["tests"] += tests
    for entry in out.values():
        for key in ("frs", "nfrs", "tests"):
            entry[key] = list(dict.fromkeys(entry[key]))
    return out


def test_verdicts(corpus):
    table = first_table(corpus.sec("design", "13").blocks)
    verdicts = {}
    for row in table[1:]:
        actual = row[4] if len(row) > 4 else ""
        verdicts[row[0]] = "PASS" if actual.strip().upper().startswith("**PASS**") else "see report"
    return verdicts


def emit_flow(doc, blocks):
    """Main success scenario as a numbered list, extensions under their own 2a./4b. labels."""
    for block in blocks:
        if block[0] == "ol":
            for num, item in enumerate(block[1], 1):
                doc.item(item, marker="%d." % num)
        elif block[0] == "ul":
            for item in block[1]:
                m = re.match(r"^\*\*(\d+[a-z]?)\.\*\*\s*", item)
                if m:
                    doc.item(item[m.end():], marker="%s." % m.group(1))
                else:
                    doc.item(item, marker="•")


# --------------------------------------------------------------------- analysis models

MODEL_GROUPS = [
    ("Activity Models", ["2.1", "2.2", "2.3", "2.4", "2.5", "2.6"],
     "One activity diagram per flow, including the swimlane view of the seeker's end-to-end path. "
     "Each renders from its PlantUML source under docs/diagrams/src/ and has an editable page in "
     "docs/diagrams/drawio/."),
    ("Sequence Diagrams and System Sequence Diagrams", ["3.%d" % n for n in range(1, 11)],
     "The system sequence diagrams state the actor-to-system contract for one operation; the detailed "
     "sequences show the objects behind it. §3.9 is the combined-fragment coverage page (alt, opt, "
     "loop, par, break, critical, group, ref)."),
    ("Domain Class Model", ["6"],
     "The conceptual view: domain state, behaviour, relationships and multiplicities. The delivered "
     "MVC implementation view is placed in §2.1, where the architecture is described."),
    ("Object and Communication Diagrams", ["8", "9"],
     "Bonus models: a snapshot of the live objects while a listing is published, and the same "
     "interaction redrawn as a communication diagram."),
    ("State Machine Diagrams", ["15.1", "15.2", "15.3"],
     "The behavioural state of the three records that change status — the listing, the account and "
     "the rating — reconciled with the enum values the schema allows."),
]


def emit_model(doc, corpus, key):
    """The section's own words, then the diagram those words describe."""
    sec = corpus.sec("design", key)
    doc.para("**design.md §%s — %s**" % (key, re.sub(r"^\d+(?:\.\d+)*\.?\s+", "", sec.title)))
    doc.emit(sec.blocks, figures=corpus.figures_for(key))


def emit_source(doc, corpus, key):
    """Same, for a section whose figure lives in a standalone .puml rather than a fenced block."""
    sec = corpus.sec("design", key)
    figures = corpus.figures_for(key)
    doc.emit(sec.blocks, figures=figures)
    for png, caption in figures:
        doc.figure(png, caption)


def analysis_models(doc, corpus, first_number):
    """Appendix subsections carrying every model the two evaluation sheets score."""
    for offset, (title, keys, intro) in enumerate(MODEL_GROUPS):
        doc.level4("B.%d" % (first_number + offset), title)
        doc.para(intro)
        for key in keys:
            emit_model(doc, corpus, key)
    return first_number + len(MODEL_GROUPS)


# --------------------------------------------------------------------- database tables

SQL_WORDS = {"NOT", "NULL", "DEFAULT", "AUTO_INCREMENT", "COMMENT", "ON", "COLLATE"}
KEY_WORDS = {"PRIMARY", "UNIQUE", "KEY", "CONSTRAINT", "FOREIGN", "CHECK", "INDEX"}


def sql_tokens(line):
    """Whitespace split that keeps a parenthesised group like ENUM('user','admin') in one piece."""
    out, buf, depth = [], [], 0
    for char in line:
        if char == "(":
            depth += 1
        elif char == ")":
            depth -= 1
        if char.isspace() and depth == 0:
            if buf:
                out.append("".join(buf))
                buf = []
        else:
            buf.append(char)
    if buf:
        out.append("".join(buf))
    return out


def schema_tables(path):
    """The CREATE TABLE statements as delivered, so the report's table spec cannot drift
    from the file the setup task imports."""
    text = Path(path).read_text(encoding="utf-8")
    out = []
    for match in re.finditer(r"(?:-- ([^\n]*)\n)?CREATE TABLE (\w+) \((.*?)\n\)", text, re.S):
        purpose, name, body = match.group(1) or "", match.group(2), match.group(3)
        cols, integrity = [], []
        for raw in body.splitlines():
            line = raw.strip()
            if not line or line.startswith("--"):
                continue
            line = line.rstrip(",").strip()
            tokens = sql_tokens(line)
            if not tokens:
                continue
            if tokens[0].upper() in KEY_WORDS:
                integrity.append(line)
                continue
            if len(tokens) == 1:
                cols.append((tokens[0], "—", "—"))
                continue
            stop = next((i for i, w in enumerate(tokens[1:], 1) if w.upper() in SQL_WORDS), len(tokens))
            cols.append((tokens[0], " ".join(tokens[1:stop]), " ".join(tokens[stop:]) or "NULL allowed"))
        out.append((name, purpose, cols, integrity))
    return out


def database_schema(doc, corpus):
    purposes = {}
    for block in corpus.design["5"].blocks:
        if block[0] == "table":
            for row in block[1][1:]:
                purposes[row[0].replace("`", "").strip()] = row[1]
    doc.para(
        "The seven relations as delivered, read column by column from database/schema.sql — the same "
        "statements the setup task imports, including the migrations 001…006 that were folded back "
        "into it. A type repeats here because it repeats there: this table is generated, not retyped."
    )
    for name, comment, cols, integrity in schema_tables(ROOT / "database" / "schema.sql"):
        doc.para("**%s** — %s" % (name, purposes.get(name) or comment))
        doc.table(
            [["Column", "Type", "Nullability, default and auto-increment"]]
            + [[c, "`%s`" % t if t != "—" else t, x] for c, t, x in cols],
            [2000, 2500, 5148],
            header=True,
            pt=8,
        )
        for line in integrity:
            doc.bullet("`%s`" % line)


def revision_rows(corpus):
    """The front-matter revision table, read from SRS.md so the names and dates live in one place."""
    table = first_table(corpus.sec("srs", "revision history").blocks)
    if [c.strip("*` ") for c in table[0][:4]] != ["Name", "Date", "Reason For Changes", "Version"]:
        raise SystemExit(
            "docs/SRS.md '### Revision history' must be a Name | Date | Reason For Changes | Version table"
        )
    if len(table) < 2:
        raise SystemExit("docs/SRS.md '### Revision history' has no rows")
    return table[1:]


def document_fields(corpus):
    """Cover-page facts the template asks for, taken from the SRS document-control table."""
    fields = {r[0].strip("*` "): r[1].strip() for r in first_table(corpus.sec("srs", "document control").blocks)[1:]}
    for needed in ("Prepared by", "Institution / course", "Version"):
        if not fields.get(needed):
            raise SystemExit(
                "docs/SRS.md document control needs a '%s' row — the cover page has nowhere else to read it from" % needed
            )
    return fields


def build_phase1(corpus, date_line, embed_figures=True):
    # The lean text is what the 40-page ceiling is paid for; where the diagrams land is a separate
    # choice. The pattern table and the responsive and accessibility audits stay in docs/design.md,
    # which the submission ships, while Appendix C carries the open items so nothing goes undisclosed.
    compact = True
    doc = Ieee(embed_figures)
    doc.revision_rows = revision_rows(corpus)
    doc.cover_fields = document_fields(corpus)
    srs, design = corpus.srs, corpus.design

    doc.p("SuperTitle", runs("Phase 1 — requirements and design"))

    doc.h1("Introduction")
    doc.h2("Purpose")
    doc.emit(srs["1.1"].blocks)
    doc.para(
        "This document is the IEEE-format requirements report for Project 15. It carries the "
        "requirements baseline and the design that satisfies them, and it stands on its own: every "
        "model, table and identifier it relies on is either in these pages%s or in the repository the "
        "submission ships with. The section numbering follows the supplied IEEE SRS template."
        % (", in the diagram album it cites by plate" if not doc.embed_figures else "")
    )
    doc.h2("Document Conventions")
    doc.bullet("Requirements keep their project identifiers — FR-01…FR-18 and NFR-01…NFR-13 — rather than the template's generic REQ-n tags, so every line stays traceable to the traceability matrix in Appendix B.")
    doc.bullet("Use cases are UC-01…UC-12, modules M1…M9, test cases TC-01…TC-38 (with TC-05A and TC-06A), test reports TR-01…TR-12, and recorded deviations D-1…D-11.")
    doc.bullet("Code, file and column names appear in a monospaced face. Verdicts appear as bold PASS.")
    doc.bullet("Section numbers are produced by the template's own Heading 1 and Heading 2 styles; the level-4 sub-headings inside section 4 carry literal numbers because the template writes them literally too.")
    doc.bullet("All 35 rendered diagrams are %s, including the Level 0 and Level 1 data-flow diagrams; each renders from docs/diagrams/src/ and is editable in docs/diagrams/drawio/."
               % ("embedded here" if doc.embed_figures
                  else "drawn once in the companion IEEE-Diagrams-Album.pdf, which this report cites by plate number"))
    doc.h2("Intended Audience and Reading Suggestions")
    doc.markdown_table(first_table(srs["document control"].blocks))
    doc.para(
        "Primary readers are the teaching assistant who approves the submission and the team members "
        "who own it. A reviewer short on time should read §1.4 for scope, §2.2 for the function "
        "list, §4 for the feature specifications, and Appendix B for traceability; the executed test "
        "evidence sits with the source under docs/design.md §13–§14 and docs/demo/, and Appendix C "
        "states which requirements that evidence does not yet cover."
    )
    doc.h2("Product Scope")
    doc.emit(srs["1.2"].blocks)
    doc.h2("Business Need and Objectives")
    doc.emit(srs["1.5"].blocks)
    doc.h2("References")
    doc.emit(srs["1.4"].blocks)
    doc.bullet("docs/SRS.md and docs/design.md — the Markdown sources this document is generated from.")
    doc.bullet("docs/CHECKLIST.md — the submission checklist the phase deliverables are scored against.")
    doc.bullet("README.md — setup, migrations and the two VS Code database tasks.")
    doc.bullet("database/schema.sql and database/migrations/001…006 — the schema this document specifies.")
    doc.bullet("The project brief for Project 15, which names the deliverables and the team-size rule.")

    doc.h1("Overall Description")
    doc.h2("Product Perspective")
    doc.emit(srs["2.1"].blocks)
    doc.emit(design["10.1"].blocks, figures=corpus.figures_for("10.1"))
    doc.para(
        "The implementation view of that structure — the real classes, their namespaces, the route "
        "table and the composition and dependency edges — is the second figure of this section."
    )
    emit_model(doc, corpus, "7")
    doc.h2("Product Functions")
    doc.para(
        "Eighteen functional requirements cover five feature groups: account and profile management, "
        "listing publication and maintenance, search and discovery, interest and contact disclosure, "
        "ratings, moderation, and the per-account settings added after the Phase 2 baseline "
        "(appearance, notification switches, saved searches, map links, interest count, interface "
        "language). §4 states each one under the feature it belongs to. FR-01…FR-10 restate the ten "
        "requirements named in the project brief, tightened so that each is testable; FR-11…FR-18 "
        "were derived during analysis and each is traced in Appendix B to the use case, module, code "
        "and test case that deliver it."
    )
    doc.markdown_table(first_table(srs["4"].blocks))
    doc.h2("Data-flow Diagrams")
    doc.para("The following Level 0 and Level 1 data-flow diagrams complement the use-case and sequence models.")
    emit_model(doc, corpus, "17.1")
    emit_model(doc, corpus, "17.2")
    doc.h2("User Classes and Characteristics")
    doc.para(
        "The use-case models are part of this specification rather than an attachment: the full "
        "diagram first, then the general use cases drawn per actor. Each use case is written out in "
        "full in §4."
    )
    emit_source(doc, corpus, "1")
    doc.markdown_table(first_table(srs["2.2"].blocks))
    doc.h2("User Requirements")
    doc.emit(srs["12"].blocks)
    for actor_key in ["1.1", "1.2", "1.3", "1.4", "1.5"]:
        emit_model(doc, corpus, actor_key)
    doc.h2("Operating Environment")
    doc.emit(srs["2.3"].blocks)
    doc.emit(design["10.2"].blocks, figures=corpus.figures_for("10.2"))
    doc.h2("Design and Implementation Constraints")
    if compact:
        doc.emit(design["10.6"].blocks)
        doc.para(
            "The architectural and design patterns applied against those constraints, the ones "
            "considered and deliberately not applied, and the code each is evidenced in, are tabulated "
            "in docs/design.md §10.4, §10.5 and §10.7. What a requirements report must own is the "
            "constraint itself, and those statements are the ones above."
        )
    else:
        for pattern_key in ("10.4", "10.5", "10.6", "10.7"):
            emit_model(doc, corpus, pattern_key)
    doc.h2("User Documentation")
    doc.bullet("README.md — install, the two database paths, how to run the app locally, and where every document lives.")
    doc.bullet("docs/demo/README.md — how the test evidence was recorded and how to re-run it.")
    doc.bullet("In-page guidance: validation messages name the rule that failed, the Settings screen explains each card, and a setup failure renders a page naming the missing prerequisite and the command that fixes it (app/Views/partials/setup-error.php).")
    doc.bullet("tools/doctor.php — the same five environment checks from a terminal, exit 0 when every row passes.")
    doc.h2("Assumptions and Dependencies")
    doc.emit(srs["2.4"].blocks)
    doc.emit(srs["2.5"].blocks)
    doc.emit(srs["2.6"].blocks)

    doc.h1("External Interface Requirements")
    doc.h2("User Interfaces")
    doc.emit(srs["3.1"].blocks)
    doc.emit(design["11.1"].blocks)
    doc.emit(design["11.2"].blocks)
    doc.para(
        "Every screen the delivered system exposes, with what it is for, who may open it and which "
        "requirement it answers, is listed row by row in docs/design.md §11.3, which the submission "
        "ships with; the §4 feature that owns each screen names it, and §2.2 carries the functions "
        "they implement."
    )
    if compact:
        doc.para(
            "How those screens reflow at each breakpoint, and the contrast, focus, label and "
            "right-to-left checks each one passes, are recorded with their measured values in "
            "docs/design.md §11.4 and §11.6; the requirement they satisfy is NFR-13 in §5.4."
        )
    else:
        doc.emit(design["11.4"].blocks)
        doc.emit(design["11.6"].blocks)
    doc.h2("Hardware Interfaces")
    doc.para(
        "The application has no direct hardware interface. It runs as a PHP process behind a web "
        "server and is reached through a browser on any device; the only device capability it uses is "
        "the standard HTML file chooser, which supplies the photo a user uploads. Server-side file "
        "system access to public/uploads/ is required and is probed by tools/doctor.php."
    )
    doc.h2("Software Interfaces")
    doc.emit(srs["3.2"].blocks)
    doc.emit(design["5"].blocks)
    doc.h2("Communications Interfaces")
    doc.emit(srs["3.3"].blocks)
    doc.bullet("Sessions ride on the PHP session cookie; the interface-language choice rides on a separate pg_lang cookie so a guest's selection survives navigation.")
    doc.bullet("Outbound calls: none. Map links are plain https deep links built from the stored address and opened by the browser, not by the server.")

    doc.h1("System Features")
    doc.para(
        "Each feature below is one use case from the requirements baseline. Description and Priority "
        "reproduces the use-case attribute table; Stimulus/Response Sequences gives the main success "
        "scenario followed by its lettered extensions; Functional Requirements lists identifiers "
        "and points to the single canonical statement in §2.2 or §5. Appendix B ties each identifier "
        "to its use case, module, code and test case."
    )
    features = {sec.key: sec for sec in corpus.srs_order if sec.key and sec.key.startswith("UC-")}
    links = uc_feature_tables(corpus)
    frs = fr_rows(corpus)
    nfrs = nfr_rows(corpus)
    for index, key in enumerate(sorted(features), 1):
        sec = features[key]
        doc.h2(sec.title)
        doc.level4("4.%d.1" % index, "Description and Priority")
        doc.markdown_table(first_table(sec.blocks))
        doc.level4("4.%d.2" % index, "Stimulus/Response Sequences")
        emit_flow(doc, sec.blocks)
        doc.level4("4.%d.3" % index, "Functional Requirements")
        entry = links.get(key, {"frs": [], "nfrs": []})
        if compact:
            # One line per use case: the identifiers are what §4 owes, the statements stay in one
            # place each (§2.2 and §5) so the two copies can never drift apart.
            if entry["frs"]:
                doc.requirement("%s:" % ", ".join(tag for tag in entry["frs"] if tag in frs),
                                "Stated in §2.2 Product Functions.")
            if entry["nfrs"]:
                doc.requirement("%s:" % ", ".join(tag for tag in entry["nfrs"] if tag in nfrs),
                                "Stated in §5 Other Nonfunctional Requirements.")
        else:
            for tag in entry["frs"]:
                if tag in frs:
                    doc.requirement("%s:" % tag, "See §2.2 Product Functions for the requirement statement.")
            for tag in entry["nfrs"]:
                if tag in nfrs:
                    doc.requirement("%s:" % tag, "See §5 Other Nonfunctional Requirements for the requirement statement.")
        if not entry["frs"] and not entry["nfrs"]:
            doc.para("No requirement line in the traceability matrix names this use case.")

    doc.h1("Other Nonfunctional Requirements")
    doc.para(
        "The project brief names six quality areas, and this specification gives each one a statement "
        "that can be tested on its own: security (NFR-01…NFR-05), usability (NFR-08), performance "
        "(NFR-09), reliability (NFR-10), maintainability (NFR-11) and data integrity (NFR-12). Three "
        "further statements cover areas the brief does not name but this product creates: privacy "
        "(NFR-06, because a seeker receives an owner's contact details), transparency (NFR-07, because "
        "demo ratings must not be read as community evidence) and accessibility (NFR-13, because the "
        "interface serves six languages including right-to-left Arabic). §4 cites the applicable "
        "identifiers; each full statement appears only once in this section."
    )
    doc.h2("Performance Requirements")
    doc.requirement("NFR-09:", nfrs["NFR-09"][1])
    doc.para(
        "The indexes behind the search are named in design.md; the 100-concurrent-user measurement "
        "was not taken on this prototype and is carried in Appendix C."
    )
    doc.h2("Safety Requirements")
    doc.para(
        "No function can injure a person or damage equipment. The hazards this product can create are "
        "loss of listing data and unintended disclosure of a contact number, and they are bounded by "
        "NFR-06 and NFR-12: destructive actions require a confirmation, a state-changing form without "
        "a valid token is refused before any write, and every fictional sample record carries "
        "(Demo Data) in its title and a placeholder @example.test contact so it cannot be mistaken "
        "for a rentable room or a real person."
    )
    doc.h2("Security Requirements")
    for tag in ["NFR-01", "NFR-02", "NFR-03", "NFR-04", "NFR-05", "NFR-06"]:
        doc.requirement("%s:" % tag, nfrs[tag][1])
    doc.h2("Software Quality Attributes")
    for tag in ["NFR-07", "NFR-08", "NFR-10", "NFR-11", "NFR-12", "NFR-13"]:
        doc.requirement("%s:" % tag, nfrs[tag][1])
    doc.h2("Business Rules")
    doc.bullet("Owner contact details are visible to the owner, to an administrator, and to the one seeker who expressed interest on that listing — and to nobody else (NFR-06).")
    doc.bullet("One rating per user per listing; a second submission updates the first row instead of adding a second vote (NFR-12).")
    doc.bullet("Community averages and demo averages are stored and rendered separately; a demo row is flagged is_demo and never enters the community figure (NFR-07).")
    doc.bullet("A listing in a status other than available is excluded from search and refuses new interest.")
    doc.bullet("Prices are never converted. A price-range filter applies only within the currency selected with it.")
    doc.bullet("A saved search belongs to one account: its label is unique within that account, and a row can be read or removed only by the account that created it.")
    doc.bullet("A blocked account loses access on the next request, not only on the next log-in.")
    doc.bullet("Administrator accounts are provisioned by a trusted operator; the interface offers no path that grants the role.")

    doc.h1("Other Requirements")
    doc.level4("6.1", "Data requirements")
    doc.emit(srs["6"].blocks)
    emit_model(doc, corpus, "4.1")
    emit_model(doc, corpus, "4.2")
    doc.level4("6.2", "Database specification — the seven relations as delivered")
    database_schema(doc, corpus)
    doc.level4("6.3", "Architecture and modules")
    doc.emit(srs["10"].blocks)
    doc.level4("6.4", "Team roles")
    doc.para("The %d registered members and their agreed responsibilities for both phases are listed below."
             % (len(roles_table(corpus)) - 1))
    doc.markdown_table(roles_table(corpus))
    doc.level4("6.5", "Known deviations")
    if compact:
        doc.para(
            "Eleven deviations between this specification and the delivered prototype are recorded, "
            "each with the file and line where the gap sits and what it costs a user. They are kept in "
            "one register, docs/design.md §10.8, so the list cannot read differently in two documents."
        )
    else:
        doc.emit(design["10.8"].blocks)
    doc.level4("6.6", "System evolution")
    if compact:
        doc.para(
            "The staged plan for what the product does next — the verification work that turns each "
            "requirement into a recorded result, and the two features deliberately held back until "
            "their rules are defined — is maintained in docs/SRS.md §13 rather than restated here."
        )
    else:
        doc.emit(srs["13"].blocks)

    doc.appendix("Appendix A: Glossary")
    doc.markdown_table(first_table(srs["1.3"].blocks))
    if compact:
        doc.para(
            "The alphabetical term index that would follow as a fourth appendix is kept in one place, "
            "docs/SRS.md §14, which is also where this glossary is maintained."
        )

    doc.appendix("Appendix B: Analysis Models")
    if doc.embed_figures:
        doc.para(
            "The analysis model set behind this specification is 35 diagrams. Those that belong to a "
            "section of the text are embedded there: the use-case models in §2.3, the structural, "
            "deployment and implementation class views in §2.1 and §2.4, and the data model in §6.1. The "
            "activity, sequence, domain-class, object, communication and state models follow here, each "
            "with the section that explains it. B.6 states where the requirement traceability matrix is "
            "kept, and B.7 names the single source every diagram is drawn from."
        )
    else:
        doc.para(
            "The analysis model set behind this specification is 35 diagrams, and the report keeps its "
            "page budget by drawing them once, in IEEE-Diagrams-Album.pdf, instead of buying a page for "
            "each here. Nothing is lost by the move: every plate in the album carries the figure number "
            "this text uses, every figure that belongs to a section is still pointed at from that "
            "section (the use-case models at §2.3, the structural, deployment and implementation class "
            "views at §2.1 and §2.4, the data model at §6.1, and the activity, sequence, domain-class, "
            "object, communication and state models here in Appendix B), and the album is generated from "
            "the same index.json as the PNG, SVG and Draw.io sources, so no plate is drawn by hand. "
            "B.6 states where the requirement traceability matrix is kept, and B.7 names the single "
            "source every plate is drawn from."
        )
    next_number = analysis_models(doc, corpus, 1)
    doc.level4("B.%d" % next_number, "Requirements traceability")
    doc.para(
        "The matrix that ties every requirement to its use case, module, code and test case is kept in "
        "one place, docs/SRS.md §9, which the submission ships with, so the mapping cannot read "
        "differently in two documents. The §4 feature that owns each requirement names it, and §1.2 "
        "states the identifiers the matrix uses."
    )
    doc.level4("B.%d" % (next_number + 1), "Figure index")
    doc.para(
        "One row per figure is not printed here: docs/diagrams/src/index.json is the single source that "
        "names the PlantUML file behind each of the 35 diagrams, in the same order as the figure numbers "
        "in this text, and every caption above repeats that file name. The rendered PNG, its SVG twin "
        "and the editable Draw.io page all come from that source, so a figure a reader wants to change "
        "is never redrawn by hand."
    )

    doc.appendix("Appendix C: To Be Determined List")
    for number, item in enumerate(
        [
            "No public demo URL is live yet. Railway is the selected hosted target and the InfinityFree route is documented, but neither has been provisioned from this workspace; the Phase 1 sheet asks only that the specification match the end system, which the locally running application satisfies. Deployment awaits an authenticated account and database configuration, and any shared URL must be backed by the demo database only. See README.md, 'Share the project with your team'.",
            "NFR-09 performance at 100 concurrent users has not been measured on this prototype; the 2-second target rests on the index coverage in database/schema.sql rather than on a load test.",
            "Every pushed commit is authored under one member's two git identities and no commit subject carries an OPGA key, so the history does not yet evidence the four teammates' own work. Each of them owes their own contribution commit, and commits made later cannot be back-dated to evidence work claimed as already done. See README.md, 'Share the project with your team', step 1b.",
            "FR-16 (listing map links) and FR-17 (the owner's interest count) have no executed test case of their own. Both are specified here and both are implemented on the screens inventoried in §3.1; the two cases are open rows on the Scrum board (OPGA-143, OPGA-146) and are the Phase 1 requirements assigned to the fifth member.",
            "The recorded walkthrough is encoded VP9/WebM; no H.264 encoder was available on the build machine, so no MP4 exists.",
            "Table-of-contents page numbers are field results. Word refreshes them on open; otherwise select all and press F9.",
        ],
        1,
    ):
        doc.item(item, marker="TBD-%d:" % number)
    if not compact:
        doc.appendix("Appendix D: Alphabetical Index")
        doc.markdown_table(first_table(srs["14"].blocks))
    return doc


def build_phase2(corpus, date_line, embed_figures=True):
    doc = Ieee(embed_figures)
    doc.revision_rows = revision_rows(corpus)
    doc.cover_fields = document_fields(corpus)
    srs, design = corpus.srs, corpus.design
    frs = fr_rows(corpus)
    nfrs = nfr_rows(corpus)
    verdicts = test_verdicts(corpus)
    links = uc_feature_tables(corpus)

    doc.p("SuperTitle", runs("Phase 2 — implementation and test verification"))

    doc.h1("Introduction")
    doc.h2("Purpose")
    doc.para(
        "This document reports what was built and how it was verified for Project 15, an online "
        "paying-guest accommodation system. It is the companion to IEEE-SRS-Phase1.docx, which holds "
        "the requirements baseline and the design; here every requirement is answered with the case "
        "that exercised it and the evidence that case left behind. All 40 test cases in §13 of "
        "design.md have been executed and recorded, and the 12 test reports in §14 carry the raw "
        "observations."
    )
    doc.h2("Document Conventions")
    doc.bullet("TC-n identifies a test case, TR-n a test report, and bold PASS the verdict as recorded. Requirement tags keep the FR-nn / NFR-nn identifiers used in the Phase 1 document.")
    doc.bullet("A verdict is stated twice wherever it can be: once from what the page showed and once from a direct MySQL read. Where the interface cannot produce the bad input, the case was submitted as a hand-built request, so the server-side guard is what is tested.")
    doc.bullet("Recorded deviations keep their D-n identifiers from design.md §10.8.")
    doc.bullet("All 35 diagrams are %s, including the Level 0 and Level 1 data-flow diagrams."
               % ("embedded in this document as well" if doc.embed_figures
                  else "delivered in the companion IEEE-Diagrams-Album.pdf, cited here by plate number"))
    doc.h2("Intended Audience and Reading Suggestions")
    doc.para(
        "The teaching assistant grading Phase 2 and the team member who owns the test evidence are the "
        "primary readers. §4 states the verdict per feature; Appendix B holds the 40-row case table, "
        "the 12 test reports and the inventory of the video clips and stills."
    )
    doc.h2("Product Scope")
    doc.emit(srs["1.2"].blocks)
    doc.h2("Business Need and Objectives")
    doc.emit(srs["1.5"].blocks)
    doc.h2("References")
    doc.bullet("IEEE-SRS-Phase1.docx — the requirements and design report this one verifies.")
    doc.bullet("docs/SRS.md, docs/design.md §13 and §14, docs/CHECKLIST.md.")
    doc.bullet("docs/demo/ — 01-guard-tests-desktop.webm, 02-responsive-mobile.webm, 21 full-page stills, test-run-results.json and run-test-cases.js.")
    doc.bullet("docs/SRS.md §1.4 for the comparable services named by the brief.")

    doc.h1("Overall Description")
    doc.h2("Product Perspective")
    doc.emit(srs["7"].blocks)
    doc.emit(design["10.1"].blocks, figures=corpus.figures_for("10.1"))
    doc.emit(design["10.3"].blocks)
    doc.para(
        "The implementation class diagram below is the delivered structure, read off the code rather "
        "than drawn from intention: the five controllers, the four data-access classes, the front "
        "controller that composes them, and the 25-value route table."
    )
    emit_model(doc, corpus, "7")
    doc.h2("Product Functions")
    doc.para(
        "Twenty-five front-controller actions dispatch to five controllers over seven tables. The "
        "feature groups verified in §4 are the same 12 use cases specified in the Phase 1 document. "
        "FR-01…FR-10 restate the ten requirements named in the project brief, tightened so that each "
        "is testable; FR-11…FR-18 were derived during analysis as the design developed. All eighteen "
        "are written below as verification statements against delivered code rather than intention."
    )
    doc.markdown_table(first_table(srs["4"].blocks))
    doc.h2("Data-flow Diagrams")
    doc.para("The following Level 0 and Level 1 data-flow diagrams complement the use-case and sequence models.")
    emit_model(doc, corpus, "17.1")
    emit_model(doc, corpus, "17.2")
    doc.h2("User Classes and Characteristics")
    doc.markdown_table(first_table(srs["2.2"].blocks))
    doc.h2("User Requirements")
    doc.emit(srs["12"].blocks)
    doc.para(
        "The use-case models are reprinted here because the Phase 2 sheet re-grades them against the "
        "delivered system: the full diagram, then the general use cases per actor. §4 states what each "
        "one was verified by."
    )
    emit_source(doc, corpus, "1")
    for actor_key in ["1.1", "1.2", "1.3", "1.4", "1.5"]:
        emit_model(doc, corpus, actor_key)
    doc.h2("Operating Environment")
    doc.emit(srs["2.3"].blocks)
    doc.bullet("Execution host: Windows with XAMPP — PHP 8.2 with pdo_mysql and Fileinfo, MariaDB reachable over TCP on 127.0.0.1:3306, document root public/.")
    doc.bullet("Browser harness: Microsoft Edge driven by Playwright (demo/run-test-cases.js) against php -S 127.0.0.1:8000 -t public, plus curl with a cookie jar for the language cases.")
    doc.bullet("Data: the project database after migrations 001…006; temporary accounts, listings, preferences and saved searches were created for each run and deleted afterwards, and the pre-existing rows were re-read to prove the cleanup.")
    doc.emit(design["10.2"].blocks, figures=corpus.figures_for("10.2"))
    doc.h2("Design and Implementation Constraints")
    doc.para(
        "The Phase 2 sheet re-grades the applied patterns against the delivered code, so the two "
        "inventories are restated here rather than left in the Phase 1 report: what was applied, the "
        "cross-cutting decisions behind it, and the patterns considered and deliberately not applied."
    )
    for pattern_key in ("10.4", "10.5", "10.6", "10.7"):
        emit_model(doc, corpus, pattern_key)
    doc.h2("User Documentation")
    doc.para(
        "README.md carries both database paths (rebuild from schema.sql with demo fixtures, or upgrade "
        "an older database through the migrations) as VS Code tasks. docs/demo/README.md explains how "
        "the evidence was recorded and how to reproduce it. tools/doctor.php reports the five "
        "environment checks from a terminal."
    )
    doc.h2("Assumptions and Dependencies")
    doc.para(
        "These results are local prototype tests against a development database, not a production "
        "certification. They depend on the schema matching migrations 001…006, on uploads/ being "
        "writable by the PHP process, and on no external mail, payment or mapping service — the three "
        "absences the deviation register records as D-8, D-10 and D-11."
    )

    doc.h1("External Interface Requirements")
    doc.h2("User Interfaces")
    doc.emit(srs["3.1"].blocks)
    doc.para("Screen inventory as delivered and exercised:")
    doc.markdown_table(first_table(design["11.3"].blocks))
    doc.h2("Hardware Interfaces")
    doc.para(
        "None directly. The browser's file chooser supplies uploaded photos; the server writes them "
        "under public/uploads/, which the setup checks probe with a real write rather than a "
        "permission-bit guess."
    )
    doc.h2("Software Interfaces")
    doc.emit(srs["3.2"].blocks)
    doc.emit(srs["2.6"].blocks)
    doc.h2("Communications Interfaces")
    doc.emit(srs["3.3"].blocks)

    doc.h1("System Features")
    doc.para(
        "Each feature states the requirement it verifies and the executed cases that prove it. A "
        "feature whose cases were recorded only in a test report, not in a case row, says so instead "
        "of implying coverage."
    )
    features = {sec.key: sec for sec in corpus.srs_order if sec.key and sec.key.startswith("UC-")}
    for index, key in enumerate(sorted(features), 1):
        sec = features[key]
        doc.h2(sec.title)
        doc.level4("4.%d.1" % index, "Description and Priority")
        doc.markdown_table(first_table(sec.blocks))
        doc.level4("4.%d.2" % index, "Stimulus/Response Sequences")
        emit_flow(doc, sec.blocks)
        doc.level4("4.%d.3" % index, "Verification Results")
        entry = links.get(key, {"frs": [], "nfrs": [], "tests": []})
        if not entry["frs"]:
            doc.para("No requirement line names this use case; the flow is covered through the cases listed above.")
        for tag in entry["frs"]:
            tests = [t for t in re.findall(r"TC-\d+[A-Z]?", find_trace_row(corpus, tag) or "")]
            if tests:
                states = {verdicts.get(t, "recorded") for t in tests}
                verdict = "PASS" if states == {"PASS"} else "recorded — see Appendix B"
                doc.requirement("%s:" % tag, "%s — verified by %s. %s" % (verdict, ", ".join(tests), frs.get(tag, "")))
            else:
                doc.requirement("%s:" % tag, "Specified but not separately executed — see Appendix C. %s" % frs.get(tag, ""))
        for tag in entry["nfrs"]:
            tests = re.findall(r"TC-\d+[A-Z]?", find_trace_row(corpus, tag) or "")
            tail = " Verified by %s." % ", ".join(tests) if tests else " (review or not separately measured)."
            doc.requirement("%s:" % tag, "%s — %s%s" % (nfrs[tag][0], nfrs[tag][1], tail))

    doc.h1("Other Nonfunctional Requirements")
    doc.para(
        "The project brief names six quality areas, and this specification gives each one a statement "
        "that can be tested on its own: security (NFR-01…NFR-05), usability (NFR-08), performance "
        "(NFR-09), reliability (NFR-10), maintainability (NFR-11) and data integrity (NFR-12). Three "
        "further statements cover areas the brief does not name but this product creates: privacy "
        "(NFR-06, because a seeker receives an owner's contact details), transparency (NFR-07, because "
        "demo ratings must not be read as community evidence) and accessibility (NFR-13, because the "
        "interface serves six languages including right-to-left Arabic). Each is reported below as "
        "executed evidence or as a known gap, not as an intention."
    )
    doc.h2("Performance Requirements")
    doc.requirement("NFR-09:", nfrs["NFR-09"][1])
    doc.para("Indexes exist and are named in design.md; the concurrency measurement was not taken. Carried in Appendix C.")
    doc.h2("Safety Requirements")
    doc.para(
        "Data-loss and disclosure risks were tested rather than assumed: a rejected write leaves the "
        "stored row byte-identical (TC-06, TC-29, TC-30), a refused delete leaves the row present "
        "(TC-33), a cascade removes dependants exactly once (TC-16, TC-24), and every temporary "
        "account, listing, preference and saved search created by a run was removed and re-counted "
        "afterwards (TR-09, TR-10, TR-11, TR-12)."
    )
    doc.h2("Security Requirements")
    for tag in ["NFR-01", "NFR-02", "NFR-03", "NFR-04", "NFR-05", "NFR-06"]:
        tests = re.findall(r"TC-\d+[A-Z]?", find_trace_row(corpus, tag) or "")
        suffix = " Executed as %s." % ", ".join(tests) if tests else ""
        doc.requirement("%s:" % tag, "%s — %s%s" % (nfrs[tag][0], nfrs[tag][1], suffix))
    doc.h2("Software Quality Attributes")
    for tag in ["NFR-07", "NFR-08", "NFR-10", "NFR-11", "NFR-12", "NFR-13"]:
        tests = re.findall(r"TC-\d+[A-Z]?", find_trace_row(corpus, tag) or "")
        suffix = " Executed as %s." % ", ".join(tests) if tests else " Verified by review."
        doc.requirement("%s:" % tag, "%s — %s%s" % (nfrs[tag][0], nfrs[tag][1], suffix))
    doc.h2("Business Rules")
    doc.para("Enforced in the database and verified through HTTP, not only in the interface:")
    doc.bullet("UNIQUE(listing_id, user_id) plus INSERT IGNORE held interest to one row under a replayed request (TC-11).")
    doc.bullet("CHECK constraints refused a rating outside 1–5 and an out-of-enum room type or currency, and the ENUM itself could not produce the bad value (TC-26, TC-29, TC-32).")
    doc.bullet("UNIQUE(user_id, label) made a repeated saved-search label update the row in place instead of adding a second one (TC-32).")
    doc.bullet("Deleting a user cascaded to owned listings, interests, ratings, preferences and saved searches (TC-24, TR-10).")

    doc.h1("Other Requirements")
    doc.level4("6.1", "Implemented modules")
    doc.para(
        "The sheet asks for the module names written down, one line per module, with the code that "
        "delivers it. These are the modules as built, not as planned: M1…M9, each reaching the "
        "interface through a named controller method or view."
    )
    doc.emit(design["12.1"].blocks)
    doc.level4("6.2", "Requirement to module to test traceability")
    doc.para(
        "The same rows read the other way: every requirement names the use case it belongs to, the "
        "module that implements it, the file and method, and the executed cases that prove it."
    )
    doc.markdown_table(first_table(srs["9"].blocks))
    doc.level4("6.3", "Database specification — updated ERD and tables as delivered")
    emit_model(doc, corpus, "4.1")
    emit_model(doc, corpus, "4.2")
    database_schema(doc, corpus)
    doc.level4("6.4", "Deviation register")
    doc.emit(design["10.8"].blocks)
    doc.level4("6.5", "Defects found and closed during execution")
    doc.bullet("user_preferences.language was missing from the live databases because migration 006 had never been applied, so every page that read account preferences threw 1054 — invisible to a guest, fatal to a signed-in reader, and silent because the error page itself translated through the same broken query. Applying 006 to both databases closed it (TR-11, and the reason TC-34 exists).")
    doc.bullet("A setup failure previously rendered a blank page. It now names the missing prerequisite and the command that fixes it, in the page and in the terminal, and the server's own words appear only under APP_ENV=development (TC-37, TC-38, TR-12).")
    doc.level4("6.6", "Cosmetic issues left open")
    doc.bullet("The ratings panel in app/Views/listings/show.php reuses the .contact-card class, so owner-contact assertions key on the “Owner contact” heading instead of the class. No user-visible effect; recorded in TR-09.")
    doc.level4("6.7", "Team roles")
    doc.para(
        "The project instructions require the role of each member to be stated in every report, so the "
        "same %d-member role table used by the Phase 1 report is repeated here."
        % (len(roles_table(corpus)) - 1)
    )
    doc.markdown_table(roles_table(corpus))
    doc.level4("6.8", "Acceptance criteria as executed")
    doc.emit(srs["8"].blocks)
    doc.level4("6.9", "System evolution")
    doc.emit(srs["13"].blocks)

    doc.appendix("Appendix A: Glossary")
    doc.markdown_table(first_table(srs["1.3"].blocks))

    doc.appendix("Appendix B: Analysis Models and Test Evidence")
    doc.para(
        ("B.1–B.3 are the test evidence: all 40 executed case rows, the twelve reports those rows roll "
         "up into, and the files that hold the recording, screenshots and verdicts. B.4–B.8 restate the "
         "analysis model set, because the Phase 2 sheet grades the same model lines as Phase 1; the "
         "figures that belong to a section of this document's own text are embedded there rather than "
         "duplicated here. B.9 indexes every figure in the order it appears.")
        if doc.embed_figures else
        ("B.1–B.3 are the test evidence: all 40 executed case rows, the twelve reports those rows roll "
         "up into, and the files that hold the recording, screenshots and verdicts. B.4–B.8 restate the "
         "analysis model set, because the Phase 2 sheet grades the same model lines as Phase 1; the "
         "drawings themselves are delivered once, in the companion IEEE-Diagrams-Album.pdf, and each "
         "entry below names the plate that carries it, in the same order the two reports number them. "
         "B.9 indexes every figure against its plate.")
    )
    doc.level4("B.1", "Test cases (all 40 executed)")
    doc.markdown_table(first_table(design["13"].blocks))
    doc.level4("B.2", "Executed test reports")
    doc.markdown_table(first_table(design["14"].blocks))
    doc.level4("B.3", "Evidence inventory")
    for block in corpus.sec("demo", "test-execution evidence").blocks:
        if block[0] == "table":
            doc.markdown_table(block[1])
    next_number = analysis_models(doc, corpus, 4)
    doc.level4("B.%d" % next_number, "Figure index")
    doc.para(
        "One row per figure. Each renders from a PlantUML source under docs/diagrams/src/ and "
        "has an SVG twin and an editable Draw.io page, so a figure a reader wants to change is never "
        "redrawn by hand."
        if doc.embed_figures else
        "One row per figure, in the order the album prints them. Each renders from a PlantUML source "
        "under docs/diagrams/src/ and has an SVG twin and an editable Draw.io page, so a figure a "
        "reader wants to change is never redrawn by hand."
    )
    doc.table(
        [["Figure", "What it shows",
          "Rendered file (docs/diagrams/png/)" if doc.embed_figures else "Album plate"]]
        + [[str(number), caption,
            png if doc.embed_figures else "plate %d" % number]
           for number, caption, png in doc.figure_index],
        [700, 4200, 4748],
        header=True,
        pt=7,
    )

    doc.appendix("Appendix C: To Be Determined List")
    for number, item in enumerate(
        [
            "The teaching assistant's approval of the fifth team member (Khaled Shreef, 692400266, F4, added 11 November 2026) is still outstanding; the brief allows three to five, and the Scrum board carries the approval as an open task.",
            "The git history does not yet evidence the four teammates' own work: every pushed commit is authored under one member's two identities and no commit subject carries an OPGA key. Each teammate owes their own contribution commit, and a commit made later cannot be back-dated to cover work the earlier submission claimed as done. See README.md, 'Share the project with your team', step 1b.",
            "A public Railway URL a teammate or the teaching assistant can open, backed by the demo database only; deployment awaits an authenticated account and database configuration.",
            "NFR-09 — the 100-concurrent-user measurement behind the 2-second target was not taken.",
            "FR-16 and FR-17 have no executed test case of their own; they are specified on the screen inventory.",
            "The video deliverable is VP9/WebM; no H.264 encoder was available on the build machine, so no MP4 exists.",
            "Table-of-contents page numbers are field results; Word refreshes them on open, otherwise select all and press F9.",
        ],
        1,
    ):
        doc.item(item, marker="TBD-%d:" % number)
    doc.appendix("Appendix D: Alphabetical Index")
    doc.markdown_table(first_table(srs["14"].blocks))
    return doc


def find_trace_row(corpus, tag):
    for row in traceability(corpus):
        if tag in row[0]:
            return row[4]
    return None


# ----------------------------------------------------------------------------- packaging


def finalize(doc, template, out_path, title, project, date_line):
    xml = doc.document(template, project, date_line)
    rels = [("image%d.png" % (i + 1), png, "rIdImg%d" % i) for i, (_name, png) in enumerate(doc.images)]
    with zipfile.ZipFile(template.path) as reader, zipfile.ZipFile(out_path, "w", zipfile.ZIP_DEFLATED) as writer:
        for item in reader.infolist():
            data = reader.read(item.filename)
            if item.filename == "word/document.xml":
                data = xml.encode("utf-8")
            elif item.filename == "word/_rels/document.xml.rels":
                text = data.decode("utf-8")
                extra = "".join(
                    '<Relationship Id="%s" Type="http://schemas.openxmlformats.org/officeDocument/'
                    '2006/relationships/image" Target="media/%s" />' % (rid, name)
                    for name, _png, rid in rels
                )
                data = text.replace("</Relationships>", extra + "</Relationships>").encode("utf-8")
            elif item.filename == "[Content_Types].xml":
                text = data.decode("utf-8")
                if 'Extension="png"' not in text:
                    text = text.replace(
                        '<Default Extension="rels"',
                        '<Default Extension="png" ContentType="image/png" /><Default Extension="rels"',
                    )
                data = text.encode("utf-8")
            elif re.match(r"word/(header|footer)\d*\.xml$", item.filename):
                # The cover is not the only place the template names the product: every page's
                # running header carries the same "&lt;Project&gt;", and an unfilled one there is
                # visible on all 70 pages even when the cover itself reads correctly.
                short = project.replace(" (Project 15)", "")
                data = data.decode("utf-8").replace("&lt;Project&gt;", esc(short)).encode("utf-8")
            elif item.filename == "word/settings.xml":
                text = data.decode("utf-8")
                if "<w:updateFields" not in text:
                    # w:settings children are an ordered sequence; updateFields sits just
                    # before hdrShapeDefaults/footnotePr, not at the front of the list.
                    anchor = next(tag for tag in (
                        "<w:footnotePr>", "<w:hdrShapeDefaults>", "<w:compat>", "</w:settings>"
                    ) if tag in text)
                    text = text.replace(anchor, '<w:updateFields w:val="true" />' + anchor, 1)
                data = text.encode("utf-8")
            elif item.filename == "docProps/core.xml":
                text = data.decode("utf-8")
                if "<dc:title>" in text:
                    text = re.sub(r"<dc:title>.*?</dc:title>", "<dc:title>%s</dc:title>" % esc(title), text, flags=re.S)
                else:
                    text = text.replace("</cp:coreProperties>", "<dc:title>%s</dc:title></cp:coreProperties>" % esc(title))
                data = text.encode("utf-8")
            writer.writestr(item.filename, data)
        for name, png, _rid in rels:
            writer.writestr("word/media/%s" % name, (PNG_DIR / png).read_bytes())


# ----------------------------------------------------------------------------- verification


def verify(path, expected_figures):
    report = []
    with zipfile.ZipFile(path) as archive:
        names = set(archive.namelist())
        xml = archive.read("word/document.xml").decode("utf-8")
        root = ET.fromstring(xml)
        body = root.find(W + "body")
        kids = list(body)
        report.append("well-formed XML · %d body elements · %.1f KB document.xml"
                      % (len(kids), len(xml) / 1024))
        rels_xml = archive.read("word/_rels/document.xml.rels").decode("utf-8")
        rel_ids = dict(re.findall(r'Id="([^"]+)"[^>]*Target="([^"]+)"', rels_xml))
        for rid in set(re.findall(r'r:embed="([^"]+)"', xml)):
            if rid not in rel_ids:
                raise SystemExit("missing relationship %s in %s" % (rid, path))
            if "word/" + rel_ids[rid] not in names:
                raise SystemExit("relationship target missing: %s" % rel_ids[rid])
        report.append("%d image relationships resolve, %d media parts"
                      % (len([1 for k in rel_ids if rel_ids[k].startswith("media/")]),
                         len([n for n in names if n.startswith("word/media/")])))
        if 'Extension="png"' not in archive.read("[Content_Types].xml").decode("utf-8"):
            raise SystemExit("[Content_Types].xml has no png default")
        styles = re.findall(r'<w:pStyle w:val="([^"]+)"', xml)
        if "template" in styles:
            raise SystemExit("guidance style survived in %s" % path)
        counts = {}
        for style in styles:
            counts[style] = counts.get(style, 0) + 1
        report.append("paragraph styles: " + ", ".join(
            "%s=%d" % (k, counts[k]) for k in ("Title", "ByLine", "Heading1", "Heading2", "level4",
                                               "requirement", "bullet", "TOC1", "TOC2", "Normal") if k in counts))
        placeholders = re.findall(r"<w:t[^>]*>(&lt;[^&]*&gt;)</w:t>", xml)
        report.append("leftover angle-bracket placeholders: %s" % (", ".join(placeholders) or "none"))
        drawing = len(re.findall(r"<wp:inline", xml))
        if drawing != expected_figures:
            raise SystemExit("expected %d figures, found %d in %s" % (expected_figures, drawing, path))
        starts = re.findall(r'<w:bookmarkStart w:id="(\d+)" w:name="([^"]+)"', xml)
        ids = [s[0] for s in starts]
        if len(ids) != len(set(ids)):
            raise SystemExit("duplicate bookmark ids in %s" % path)
        named = {s[1] for s in starts}
        for target in set(re.findall(r"PAGEREF (\S+) ", xml)):
            if target not in named:
                raise SystemExit("TOC points at a bookmark that does not exist: %s" % target)
        report.append("%d bookmarks, every PAGEREF resolves" % len(starts))
        words = len(re.sub(r"<[^>]+>", " ", xml).split())
        loose = []
        for element in root.iter():
            if element.tag not in (W + "p", W + "r"):
                continue
            if (element.text or "").strip():
                loose.append(element.text.strip()[:40])
            for child in element:
                if (child.tail or "").strip():
                    loose.append(child.tail.strip()[:40])
        if loose:
            raise SystemExit(
                "text sits outside a <w:t> in %s — Word will drop it: %s"
                % (path, ", ".join(loose[:8]))
            )
        report.append("~%d words of body text · %d figures · no loose text nodes" % (words, drawing))
    return report


def build_album(corpus, date_line, figure_index):
    """The page-budget build draws every diagram once, here, instead of buying a page for each in
    both reports. Plate N is Figure N of either phase report: the numbering comes from the report's
    own emission order, so a reader who is told 'plate 21' lands on it without hunting."""
    doc = Ieee(True)
    doc.revision_rows = revision_rows(corpus)
    doc.cover_fields = document_fields(corpus)
    doc.p("SuperTitle", runs("Diagram album — the %d analysis and design models" % len(figure_index)))
    doc.h1("How to read this album")
    doc.para(
        "This document carries the diagrams that IEEE-SRS-Phase1.docx and IEEE-SRS-Phase2.docx refer "
        "to, at full width, so that neither report spends a page on a drawing the reader can also open "
        "as an editable file. Plate %d is Figure %d in both reports: they number the models in their "
        "own order of appearance, and that order is the order printed here. Each caption names the "
        "rendered PNG, and every PNG, its SVG twin and its editable Draw.io page are generated from "
        "one PlantUML source under docs/diagrams/src/, so nothing in this album was redrawn by hand."
        % (1, 1)
    )
    doc.para(
        "The %d plates cover the use-case, structural, data-flow, activity, sequence, domain-class, "
        "object, communication and state models, plus the deployment and implementation views and the "
        "two data-flow levels." % len(figure_index)
    )
    doc.h1("Plates")
    for _number, caption, png in figure_index:
        doc.figure(png, caption)
    return doc


def plate_pointers(path):
    """Count the album-mode citations actually written into a report, so a silent regression to
    zero pointers cannot pass the build."""
    with zipfile.ZipFile(path) as archive:
        xml = archive.read("word/document.xml").decode("utf-8")
    return len(re.findall(r"diagram album, plate \d+", re.sub(r"<[^>]+>", "", xml)))


def default_template():
    """The repo keeps its own copy so any teammate rebuilds identically; Downloads is the fallback."""
    for candidate in (DOCS / "SRS_template-ieee.docx", Path.home() / "Downloads" / "SRS_template-ieee.docx"):
        if candidate.exists():
            return str(candidate)
    return str(DOCS / "SRS_template-ieee.docx")


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--template", default=default_template())
    parser.add_argument("--outdir", default=str(DOCS))
    parser.add_argument("--phase", choices=("1", "2", "both"), default="both",
                        help="which report to rewrite (default: both)")
    parser.add_argument("--figures", choices=("embedded", "album"), default="embedded",
                        help="embedded (default): every diagram is drawn inline in the report, and "
                             "the 40-page ceiling is met by placing them two-to-a-line where they "
                             "are narrow and by citing the blocks the report only used to duplicate. "
                             "album: the 35 diagrams are drawn once in IEEE-Diagrams-Album.docx and "
                             "cited by plate number instead.")
    parser.add_argument("--date", help="cover date in 'D Month YYYY' form; defaults to today")
    args = parser.parse_args()

    template = Template(args.template)
    corpus = Corpus()
    if args.date:
        try:
            date_line = datetime.datetime.strptime(args.date, "%d %B %Y").strftime("%d %B %Y").lstrip("0")
        except ValueError as exc:
            parser.error("--date must use 'D Month YYYY', for example '6 November 2026'")
    else:
        today = datetime.date.today()
        date_line = today.strftime("%d %B %Y").lstrip("0")

    project = "Online Paying Guest Accommodation (Project 15)"
    outdir = Path(args.outdir)

    built = []
    Ieee.page_box = text_area_in(template)
    wanted = {"1": {"IEEE-SRS-Phase1.docx"}, "2": {"IEEE-SRS-Phase2.docx"},
              "both": {"IEEE-SRS-Phase1.docx", "IEEE-SRS-Phase2.docx"}}[args.phase]
    # Both documents carry every rendered diagram, so the figure gate is the size of the set itself.
    all_figures = sum(len(v) for v in corpus.figure_pool.values())
    for name, builder, figures, title in (
        ("IEEE-SRS-Phase1.docx", build_phase1, all_figures, "Software Requirements Specification — Phase 1: requirements and design"),
        ("IEEE-SRS-Phase2.docx", build_phase2, all_figures, "Software Requirements Specification — Phase 2: implementation and test verification"),
    ):
        if name not in wanted:
            continue
        doc = builder(corpus, date_line, args.figures == "embedded")
        if len(doc.figure_index) != all_figures or len({png for _n, _c, png in doc.figure_index}) != all_figures:
            raise SystemExit(
                "%s numbered %d of %d diagrams (some duplicated or missing)"
                % (name, len(doc.figure_index), all_figures)
            )
        out_path = outdir / name
        finalize(doc, template, str(out_path), title, project, date_line)
        lines = verify(out_path, all_figures if args.figures == "embedded" else 0)
        if args.figures == "album" and plate_pointers(out_path) != all_figures:
            raise SystemExit("%s cites %d of the %d album plates"
                             % (name, plate_pointers(out_path), all_figures))
        built.append((name, out_path, doc, lines))
        print("wrote %s (%.1f KB, %d body elements)" % (out_path, out_path.stat().st_size / 1024, len(doc.body)))
        for line in lines:
            print("   " + line)

    if args.figures == "album" and built:
        album_doc = build_album(corpus, date_line, built[0][2].figure_index)
        album_path = outdir / "IEEE-Diagrams-Album.docx"
        finalize(album_doc, template, str(album_path),
                 "Diagram album — the analysis and design models behind Phases 1 and 2",
                 project, date_line)
        album_lines = verify(album_path, all_figures)
        built.append(("IEEE-Diagrams-Album.docx", album_path, album_doc, album_lines))
        print("wrote %s (%.1f KB, %d plates)" % (album_path, album_path.stat().st_size / 1024,
                                                 len(album_doc.figure_index)))
        for line in album_lines:
            print("   " + line)

    for name, _path, doc, _lines in built:
        print("\n%s contents" % name)
        for level, number, title, _bm in doc.toc:
            print("  %s%s %s" % ("    " if level == 2 else "", number.ljust(4), title))


if __name__ == "__main__":
    main()
