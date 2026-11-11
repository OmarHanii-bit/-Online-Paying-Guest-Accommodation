# Phase 1 — what the report must contain

One-page handout for the Phase 1 submission. It lists the teaching assistant's grading lines, the
identifiers each line has to carry, and where each one already sits inside
[`IEEE-SRS-Phase1.docx`](IEEE-SRS-Phase1.docx). Fill the **Owner** column when the roles are
partitioned — the five responsibilities themselves are stated in §6.4 of that document.

Status, points at risk and the ordered blocker list are **not** duplicated here; they live in
[`CHECKLIST.md`](CHECKLIST.md). This file says what has to be in the report, nothing more.

Legend for Pts — as printed on the Phase 1 sheet.

## The sheet, line by line

Every **Figure N** in this handout is drawn in the report at that number: all 35 models are inline in
[`IEEE-SRS-Phase1.pdf`](IEEE-SRS-Phase1.pdf), each on its own centred line and capped at 2.2 in tall,
so every placement stays above the 200 dpi print floor (worst measured 384 dpi). The report fits its
40-page ceiling by citing the blocks it used to duplicate rather than by sending the drawings
elsewhere; [`IEEE-Diagrams-Album.pdf`](IEEE-Diagrams-Album.pdf) is still beside it as a plate-by-plate
copy where a diagram can be read at full size.

| # | Sheet line | Pts | Must carry | Where it is in the report | Owner |
|---|---|---:|---|---|---|
| 1 | Functional Requirements | 1 | **FR-01…FR-18** | §2.2 Product Functions holds the full table; each §4.x feature names its own FRs under *Functional Requirements* and points at §2.2 for the wording, so a statement exists once. The §2.2 lead-in states which ten come from the brief and which eight were derived during analysis. | |
| 2 | Non-Functional Requirements | 1 | **NFR-01…NFR-13** | Cited inside the §4.x feature that exercises each one; §5.1 Performance, §5.2 Safety, §5.3 Security, §5.4 Software Quality Attributes and §5.5 Business Rules carry the rest. §2.2's lead-in maps the brief's six quality areas onto the thirteen statements. | |
| 3 | Use-Case Diagram(s) + detailed descriptions | 1 | **Figure 5** (full diagram), **Figures 6–10** (one per actor), **UC-01…UC-12** | §2.4 User Classes and Characteristics, then §2.5 User Requirements. All twelve descriptions are in §4.1–§4.12, each with an attribute table (goal level, primary and supporting actors, preconditions, trigger, postcondition, priority/complexity/frequency), a numbered stimulus/response flow, lettered extensions, and special requirements. | |
| 4 | Activity Diagram(s) | 1 | **Figures 14–19** — six diagrams, including branch, loop and the swimlane view | Appendix B.1 Activity Models | |
| 5 | Database Specification (ERD, Tables) | 1 | **Figures 12–13** (physical crow's-foot ER, logical relationship model **R-1…R-7**) and **7** column-by-column tables | §6.1 Data requirements carries the figures; §6.2 *Database specification — the seven relations as delivered* carries the tables, generated from `database/schema.sql` so the report cannot drift from the shipped schema | |
| 6 | Sequence Diagram(s), including SSDs | 1 | **Figures 20–29** — 7 system sequence diagrams, 2 detailed object sequences, 1 combined-fragment coverage page (`alt`/`opt`/`loop`/`par`/`break`/`critical`/`group`/`ref`) | Appendix B.2 Sequence Diagrams and System Sequence Diagrams | |
| 7 | Class Diagram | see note | **Figure 30** domain/conceptual class diagram; **Figure 2** MVC implementation view | Appendix B.3 Domain Class Model, plus §2.1 Product Perspective | |
| 8 | Discussion | 3 | Oral, week 8 — no file satisfies it | Come with each owner able to walk their own line above | |

## Note on line 7

The sheet you were given prints **2** points for the Class Diagram; `CHECKLIST.md` records **1**.
Nobody in the team can settle that, so confirm it with the TA rather than assuming either figure.

## Also in the document, though not on the sheet

§1 Introduction (with §1.2 Document Conventions, §1.5 Business Need and Objectives, §1.6 References)
· §2.3 Data-flow Diagrams (**Figures 3–4**, Level 0 and Level 1) · §2.6 Operating Environment
(**Figure 11** deployment view) · §3 External Interface Requirements (user, hardware, software,
communications; the screen inventory is cited from §11.3, and the responsive and accessibility
measurements from §11.4 and §11.6) · §6.3 Architecture and modules (**M1…M9**) · §6.4 Team roles
(all five members) · Appendix A Glossary · Appendix B.4 object and communication diagrams
(**Figures 31–32**) and B.5 state machines (**Figures 33–35**) · Appendix C To Be Determined list.
B.6 and B.7 are pointers rather than tables: they name the file that keeps the
FR → UC → module → code → **TC-01…TC-40** matrix and the source behind each of the 35 diagrams.

Eight blocks an earlier draft repeated inside the report are now cited with the file that keeps them,
which is what pays for the diagrams living back inside the 40-page ceiling: the architectural and
design pattern tables (§2.7 → [`design.md`](design.md) §10.4, §10.5, §10.7), the responsive and
accessibility measurements (§3.1 → §11.4, §11.6), the screen inventory (§3.1 → §11.3), the deviation
register (§6.5 → §10.8), the staged evolution plan (§6.6 → [`SRS.md`](SRS.md) §13), the requirement
traceability matrix (Appendix B.6 → §9), the figure sources (Appendix B.7 →
`docs/diagrams/src/index.json`) and the alphabetical index (→ §14). Every one of them is still in the
repository and in the Phase 2 report; none was deleted.

## Before the file leaves your hands

1. The names and roll numbers are already real — in §6.4, the cover line, and `SRS.md` §11's
   document-control block. What still needs a human check is that all five **roles** read the same
   in the three places that carry them: [`SRS.md §11`](SRS.md), [`design.md §12.2`](design.md) and
   [`project-overview.md §5`](project-overview.md). On 2026-11-10, while the roster still had four
   members, the third of those had three of the four roles rotated and was realigned to SRS §11. If a
   teammate's role ever changes, edit all three together and rebuild — the instruction
   *"the role of each member must be clearly stated in each report"* is only satisfied while they
   agree.
2. Open the `.docx` in Word, press **Ctrl+A** then **F9**. The contents page is a field; the file sets
   `updateFields` so Word usually refreshes on open, but if it does not, the page numbers are stale.
3. Each teammate makes their own contribution commit under their own git identity. Commits under one
   person's name do not evidence four people's work.
4. Both Phase 1 and Phase 2 reports are generated from the same Markdown, so **never edit the
   `.docx` by hand** — the next rebuild overwrites it.

## How to rebuild, and how this page was checked

Run the VS Code task **`docs: rebuild the IEEE Word reports`** (or
`python tools/make-ieee-docx.py` from the repo root). `--figures embedded` is the default, and the
generator fails the build if any diagram is missing or duplicated, so a successful run means all 35
are placed inline in the report. `python tools/check-docx-delivery.py` then checks the captions,
placeholders and print resolution, `tools/export-ieee-pdf.ps1` prints the PDF through Word, and
`python tools/check-page-budget.py` reads the page count off that PDF and fails the delivery above
the 40-page ceiling.

Every count on this page was re-read on 2026-11-12 from `docs/IEEE-SRS-Phase1.docx` itself — heading
numbers from the document's own contents field, figure numbers from the 35 drawings it carries,
identifier ranges from its text (all 18 FR, 13 NFR and 12 UC identifiers are present as literals).
At that point the document held 18 FRs, 13 NFRs, 12 use cases, 7 column-by-column relation tables,
30 tables / 259 rows, 84,189 characters and 12,422 words — the last two counted over the text runs of
`word/document.xml` with adjacent runs joined by a space — and exported to exactly 40 pages with all
35 diagrams inline.
