#!/usr/bin/env python3
"""Fails when a submitted report grows past the page budget agreed for it.

The 40-page ceiling on the Phase 1 report is a delivery condition, not a preference: the build
reached 70 pages once the diagrams went back inline, and nothing in the docx pipeline noticed.
Phase 1 now carries all 35 diagrams inline and must still fit, so the ceiling counts diagrams.
This checks the exported PDF, because that is what the page count of a Word document actually
means — the .docx has no page count of its own until Word lays it out.

    python tools/check-page-budget.py

Run it after `tools/export-ieee-pdf.ps1`. Exits 0 within budget, 1 over or when a PDF is missing.
"""

import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PDF = ROOT / "docs"

# Agreed ceilings. A budget of None means the file ships but is not capped.
BUDGETS = [
    ("IEEE-SRS-Phase1.pdf", 40),
    ("IEEE-Diagrams-Album.pdf", None),
    ("IEEE-SRS-Phase2.pdf", None),
]


def pages(path):
    from PyPDF2 import PdfReader
    return len(PdfReader(str(path)).pages)


def main():
    failed = False
    for name, budget in BUDGETS:
        path = PDF / name
        if not path.exists():
            print("MISSING  %-28s export it with tools/export-ieee-pdf.ps1" % name)
            failed = True
            continue
        count = pages(path)
        if budget is None:
            print("info     %-28s %d pages (no budget)" % (name, count))
        elif count > budget:
            print("FAIL     %-28s %d pages, budget %d" % (name, count, budget))
            failed = True
        else:
            print("PASS     %-28s %d pages, budget %d" % (name, count, budget))
    print()
    print("Page budget %s." % ("FAILED" if failed else "met"))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
