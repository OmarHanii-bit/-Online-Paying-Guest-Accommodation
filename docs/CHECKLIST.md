# Submission checklist — Project 15, Online Paying Guest Accommodation

Checked against the Phase 1 sheet, the Phase 2 sheet and the *Instructions to Students*. The sheets
were read as of 2026-11-04 (including the SRS supplements, the then four-member role template, and
data-flow diagrams); rows below carry their own later check dates up to 2026-11-11, when the roster
became five members.
Status is based on what is actually in this repository, not on intention.

Legend — ✅ complete · 🟡 exists but needs finishing or re-placing · ❌ missing · 🔵 oral, not a file

**Items still requiring team action:** a provisioned public demo URL, each teammate's own
contribution commits, the TA added as a repository collaborator, and both oral Discussions. See
[Blockers](#blockers-in-priority-order).

---

## Phase 1 sheet

| # | Sheet item | Pts | Status | Where the content is | Gap / action |
| --- | --- | ---: | --- | --- | --- |
| 1 | SRS (IEEE template) — Functional Requirements | 1 | ✅ | [SRS.md §4](SRS.md) — FR-01…FR-18, in IEEE form as [IEEE-SRS-Phase1.docx](IEEE-SRS-Phase1.docx) §4 | Content is mapped to the project IDs. Both IEEE reports include the five-member role template, user requirements, hardware figures, glossary, system evolution and data-flow diagrams; the alphabetical index is cited to `SRS.md` §14 rather than reprinted in Phase 1. The registered names, roll numbers and institution are already filled in from SRS.md. |
| 2 | Non-Functional Requirements | 1 | ✅ | [SRS.md §5](SRS.md) — NFR-01…NFR-13, in IEEE form as [IEEE-SRS-Phase1.docx](IEEE-SRS-Phase1.docx) §5 | Covers the named quality areas in 13 testable statements; the team and institution lines are generated from SRS.md. |
| 3 | Use-case diagrams + detailed descriptions | 1 | ✅ | [design.md §1](design.md) + `docs/use-case-diagram.puml`; UC-01…UC-12 fully-dressed in [SRS.md §4](SRS.md) | Rendered `png`/`svg` + editable `drawio` in [diagrams/](diagrams/README.md). The full diagram is Figure 5 in §2.4 of Phase 1 and the five actor views are Figures 6–10 in §2.5; Phase 2 cites the same six as album plates. |
| 4 | Activity diagrams | 1 | ✅ | [design.md §2.1–§2.6](design.md) | 6 diagrams, incl. branch, loop and a swimlane view — all six drawn inline as Figures 14–19 of Phase 1 Appendix B.1, and cited as album plates in Phase 2. |
| 5 | Database specification (ERD, tables) | 1 | ✅ | [design.md §4.1–§4.2](design.md), [§5](design.md); `database/schema.sql` | Crow's-foot ER + logical relationship model R-1…R-7 + column-by-column spec; 7 tables incl. `user_preferences` and `saved_searches`. Both reports carry the ER figures plus a table spec read from `database/schema.sql` itself (Phase 1 §6.1–§6.2, Phase 2 §6.3), so the report cannot drift from the shipped schema. |
| 6 | Sequence diagrams incl. SSDs | 1 | ✅ | [design.md §3.1–§3.10](design.md) | 7 SSDs, 2 detailed sequences, 1 combined-fragment coverage page (`alt`/`opt`/`loop`/`par`/`break`/`critical`/`group`/`ref`); §3.10 covers the language change. All ten drawn inline as Figures 20–29 of Phase 1 Appendix B.2, and cited as album plates in Phase 2. |
| 7 | Class diagram | 1 | ✅ | [design.md §6](design.md) | Domain/conceptual view with the notation legend — Figure 30 of Phase 1 Appendix B.3, next to the section that explains it, and cited by plate in Phase 2. |
| 8 | Discussion | 3 | 🔵 | — | See [Discussion prep](#discussion-prep-both-phases). |

## Phase 2 sheet

| # | Sheet item | Pts | Status | Where the content is | Gap / action |
| --- | --- | ---: | --- | --- | --- |
| 1 | SRS re-graded (FR, NFR, use cases, activity, updated ERD, architecture + patterns, updated SSDs, updated class diagram) | re-grade | 🟡 | as Phase 1, plus [design.md §10](design.md); in IEEE form as [IEEE-SRS-Phase2.docx](IEEE-SRS-Phase2.docx) | Each item was re-checked against the delivered code; the deviation register D-1…D-11 in §10.8 is the honest "what differs from the design" answer. Phase 2 rewrites every §4 feature as verification and carries the test tables in Appendix B.1–B.3 and the activity, sequence, class, object, communication and state models in Appendix B.4–B.8. |
| 2 | System architecture incl. applied architectural patterns | — | ✅ | [design.md §10](design.md) | Front Controller, MVC, Page Controller, Two-Step View/partials, Singleton, DAO/Record Gateway, PRG + flash, and the fail-visible error handler (Diagnostics + setup page + doctor) — each cited to the file that implements it, plus the patterns deliberately *not* used and why. In IEEE form as [IEEE-SRS-Phase2.docx](IEEE-SRS-Phase2.docx) §2.1 (structural view, request lifecycle, implementation class diagram) and §2.5 (both pattern inventories). |
| 3 | Implementation class diagram with MVC pattern | 2 | ✅ | [design.md §7](design.md) | Real classes/namespaces, the 25-value route table, associations, composition, dependency `<<use>>`/`<<create>>`. Figure 2 of Phase 1 §2.1, beside the architecture text, and cited by plate in Phase 2. |
| 4 | Front End Design for all functions (HTML, Bootstrap) | 0 (−1 if absent) | ✅ | [design.md §11](design.md) | Written for every function, all 14 screens S-01…S-14; S-14 Settings is documented card by card (settings form, Saved searches, Inbox, Language, Plan), incl. the saved-search form and the Google/Apple map links on S-01 and the map links under the address on S-02, and the navbar language picker in the shared chrome row; it now also appears inside the submitted report — §3.1 of both [IEEE-SRS-Phase1.docx](IEEE-SRS-Phase1.docx) and [IEEE-SRS-Phase2.docx](IEEE-SRS-Phase2.docx). |
| 5 | Implementation based on submitted requirements & design — module names | 3 (1/module) | ✅ | code + [design.md §12.1](design.md) | M1…M9 named in [README.md](../README.md); each traced FR → UC → module → code → TC. Delivered capabilities: search with currency/price/room-type filters, listing CRUD with photos and status, interest + contact disclosure, community/demo ratings, administration, and the Settings feature (per-account dark appearance on every page, notification switches, save/re-open/remove searches, inbox interest count, map links). |
| 6 | Test cases table with template | 2 | ✅ | [design.md §13](design.md) — 40 rows (TC-01…TC-38, with TC-05A/TC-06A split) | All 40 executed and recorded; TC-28…TC-33 (Settings, theming, saved searches) are in `TR-10`, TC-34…TC-36 (language) in `TR-11`, TC-37/TC-38 (named-cause setup page, doctor exit codes) in `TR-12`. Still confirm the column set matches the course template. |
| 7 | Video of executing the test cases manually | 1 | ✅ | [demo/](demo/README.md) | Two WebM recordings of the real browser run (`01-guard-tests-desktop.webm` now runs the guard cases then the Settings cases, 73 s), 21 full-page stills, machine-readable verdicts and the script that produced them. |
| 8 | Discussion | 3 | 🔵 | — | See [Discussion prep](#discussion-prep-both-phases). |
| 9 | Bonus — extra object & communication diagrams | 1 | ✅ | [design.md §8](design.md), [§9](design.md) | Both rendered in all three formats, drawn inline as Figures 31–32 of Phase 1 Appendix B and cited by plate in Phase 2. |
| 10 | Bonus — design patterns | 1 | ✅ | [design.md §10.7](design.md) | Applied *and* rejected patterns with reasons; §10.4–§10.7 (architectural patterns, design patterns, cross-cutting decisions, patterns not applied) are carried in §2.5 of each `.docx`. |
| 11 | Bonus — all modules implementation | 2 | ✅ | `app/`, `public/index.php` | 9 modules, 25 routed actions, 5 controllers, 4 models, 14 screens. |
| 12 | Bonus — all modules testing | 2 | ✅ | [design.md §14](design.md) TR-01…TR-12 | Every module has an executed row; `TR-09` covers the six guard cases, `TR-10` the six Settings/saved-search cases (both on video), `TR-11` the language switch end to end and `TR-12` the setup-diagnostics page and CLI. |

## Instructions to students — compliance

| Requirement | Status | Note |
| --- | --- | --- |
| Group of 3–5, members approved by the TA | ❓ | Only you can confirm registration was completed. |
| **Role of each member stated in each report** | ✅ | [SRS.md §11](SRS.md), [design.md §12.2](design.md), [project-overview.md §5](project-overview.md), and both IEEE reports contain the same five responsibilities, with the registered names and roll numbers generated from [SRS.md](SRS.md) §11. The roster was four members until 2026-11-11, when Khaled Shreef (692400266, F4) joined as test-execution support and all four sources plus the Appendix C list were updated together. He also has his own row in the [SRS.md](SRS.md) revision history (1.3, ahead of the two rows that record the bookkeeping), so the fifth member appears under his own name where a change log is read, not only in a note. His §11 Phase 1 cell is not a bare "None": it names the baseline he joined after (revision 1.0, 28 October) and points at the two Phase 1 requirements he now owns. On 2026-11-10 `project-overview.md` §5 was found to have three of the then-four roles rotated relative to the other three sources, and was realigned to SRS §11 — the mapping its own line 21 already claimed to follow. |
| Week 5 report, 200–500 words: idea, functionalities, similar applications, development platform | ✅ | [project-overview.md](project-overview.md) includes the four required subjects and a team-role table. Measured on 2026-11-11 with `wc -w` over the whole file (headings, table rows and link syntax all included, so it is the strict count): **415 words**, inside the 200–500 window, names and roll numbers filled in. The fifth member's row added 52 words to the **363** measured the same way on 2026-11-10 before he joined; an earlier note here read 334 words and was counted by a different method. |
| Object-oriented PHP 8 | ✅ | `declare(strict_types=1)`, `final` classes, namespaces, typed properties. |
| Applying design/architectural patterns | ✅ | §10.4–§10.7, restated in §2.5 of both generated reports. |
| Testing | ✅ | 40 of 40 case rows executed and recorded; the browser-run subset is captured on video in [demo/](demo/README.md). |
| UML diagrams (draw.io / StarUML) | ✅ | `.drawio` editable pages **and** PlantUML sources + SVG/PNG. |
| Git / GitHub version control | 🟡 | The repository is pushed and the submission artefacts are tracked — 24 commits, measured with `git shortlog -sne` on 2026-11-11 — but all of them are under the project owner's two identities and **0** commit subjects carry an OPGA key, so nothing links history to the board. Each teammate must make their own genuine contribution commit; [../README.md](../README.md) *1b. A teammate's first commit* is the handout they run, and the one step that cannot happen from this workspace is adding their GitHub accounts as collaborators on the private repository. |
| Own work only (plagiarism fails the course) | ✅ | Diagrams generated from this project's own `design.md`; code written against the audited implementation. Keep third-party code out. |

---

## Blockers, in priority order

1. **A live demo URL.** Railway is the selected permanent-host target, and a Docker deployment path
   is documented in [../README.md](../README.md#share-the-project-with-your-team). A Railway account,
   MySQL service, demo schema, persistent upload volume, and generated domain are still needed; none
   can be provisioned from this workspace. Use only a separate demo database, never personal data.
2. **Teammate commits.** Teammates must create their own truthful commits under their own git
   identities; no one can manufacture those contributions on their behalf, and they cannot be
   back-filled later. This is the only blocker that gets worse with every day it waits. It unblocks in
   two steps, both outside this workspace: add each member's GitHub account as a collaborator on the
   private repository, then have them run the *1b. A teammate's first commit* block in
   [../README.md](../README.md#share-the-project-with-your-team) — the `git config` identity in the clone
   is what becomes the commit author, so it has to be typed on their machine.
3. **The two oral Discussions** (3 points each phase) and the TA as a repository collaborator. The
   Development tab of the board still reads *Source code management: Not set up* until the repo is
   connected — see OPGA-69 and OPGA-73.

Closed on 2026-11-10: **registered member names and roll numbers.** They were already real in
[SRS.md §11](SRS.md), [design.md §12.2](design.md), [project-overview.md §5](project-overview.md)
and the generated reports' cover and document-control blocks, so the blocker itself was stale; what
it had been hiding is the role-mapping contradiction described in the compliance table above.
**Submission artefacts are tracked and pushed** — the Jira evidence pack, its README and the
diagnostics path fix are all in the repository.

Done since this checklist was first written: the four Week-5 sub-headings in
`project-overview.md`; the missing `## 4. Entity-relationship diagram` heading in `design.md`; the
stale route-count claims corrected (the front controller table has **25** actions — `settings`,
`settings-update`, `save-search` and `remove-saved-search` took it to 24, and `language` made it 25)
with all diagram formats regenerated from them; a shared `.vscode/` workspace (settings, recommended extensions,
lint / dev-server / database / diagram tasks, debug launch) plus `.gitattributes` so a Windows and a
macOS checkout produce byte-identical files; the Settings feature itself (dark appearance,
notification switches, saved searches, inbox count, Google/Apple map links) with its screen row
S-14, module M9, cases TC-28…TC-33 and report row TR-10 in `design.md`; and twelve outstanding test
cases (TC-02, TC-05, TC-06, TC-11, TC-19, TC-26, TC-28, TC-29, TC-30, TC-31, TC-32, TC-33) executed
against the running app and recorded on video as 13 machine-readable PASS verdicts — see `TR-09`,
`TR-10` and [demo/](demo/README.md). Since then: the whole UI speaks six languages (migration 006,
`LanguageController`, the `pg_lang` cookie, Arabic RTL, and five catalogues of 215 complete strings
checked by `tools/check-languages.php`), and a page that cannot start now says why
(`app/Core/Diagnostics.php` + `partials/setup-error.php` + `tools/doctor.php`, cases TC-34…TC-38,
reports `TR-11`/`TR-12`). [../README.md](../README.md) gained "When a page does not load", the XAMPP
Apache config under `/pg`, and the share-the-project section (git, same-Wi-Fi, public tunnel, real
host) so a teammate or the supervisor can be given instructions without a live call. The format gap
is closed too: [`tools/make-ieee-docx.py`](../tools/make-ieee-docx.py) reads the Markdown above and
writes three files into the IEEE template kept at
[`SRS_template-ieee.docx`](SRS_template-ieee.docx) —
[IEEE-SRS-Phase1.docx](IEEE-SRS-Phase1.docx) (the requirements report: exactly 40 pages with all 35
diagrams drawn inline),
[IEEE-Diagrams-Album.docx](IEEE-Diagrams-Album.docx) (the same 35 drawings at their full print size,
30 pages) and [IEEE-SRS-Phase2.docx](IEEE-SRS-Phase2.docx) (each feature rewritten as
verification, the same 35 plates cited rather than redrawn, plus the 40-row
test-case table, the 12 test reports and the evidence inventory) — rebuild them with the
*docs: rebuild the IEEE Word reports* task instead of typing into the `.docx`, or the next run
overwrites it. The cover, the revision history and the running header on every page are no longer
editable fields: they are read from the Document control table in [SRS.md](SRS.md), so the five
registered names, roll numbers and the institution are updated once, in Markdown. Until 2026-11-11
the header was the exception — the generator filled the cover but left the template's own
`<Project>` token in `word/header1.xml` and `word/header2.xml`, so all 70 pages printed
"Software Requirements Specification for <Project>"; `check-docx-delivery.py` did not catch it
because its placeholder scan read only `document.xml`. Both parts are now filled and scanned.

How the 40 pages are spent, measured on 2026-11-12 inside the shipped `docs/IEEE-SRS-Phase1.docx`: 35
inline drawings capped at 2.2 in tall (worst effective 384 dpi against the 200 dpi print floor), 30
tables / 259 rows, and 84,189 characters / 12,422 words counted over the text runs of
`word/document.xml` with adjacent runs joined by a space. The export is exactly 40 pages, and
[`tools/check-page-budget.py`](../tools/check-page-budget.py) fails the delivery above that. The
history is worth keeping straight because the same mistake is easy to repeat: an earlier build reached
70 pages with all 35 figures drawn at their natural size, which filled 174.3 in of the template's 9.00
in text column — 19.4 pages of drawings, and a figure cannot split across a page break. Revision 1.6
answered that by moving the drawings into the album and cutting the report to 38 pages; that answer
was rejected, because a Phase 1 report has to show the models Phase 1 is graded on. So the diagrams
came back and the pages were paid for with duplication instead: eight blocks that sit outside the
Phase 1 sheet's scored lines are now cited with the file that keeps them — the architectural and
design pattern tables (`design.md` §10.4, §10.5, §10.7), the responsive and accessibility measurements
(§11.4, §11.6), the screen inventory (§11.3), the deviation register (§10.8), the staged evolution plan
(`SRS.md` §13), the requirement traceability matrix (Appendix B.6 → §9), the figure sources
(Appendix B.7 → `docs/diagrams/src/index.json`) and the alphabetical index (§14). Nothing was deleted;
every one of them still ships in `design.md`, `SRS.md` and the Phase 2 report. What the sheet does
score stayed whole inside Phase 1: the eighteen FR statements, the thirteen NFRs, the twelve use-case
descriptions, the seven column-by-column relation tables in §6.2, and all 35 models as numbered
figures. Appendix C carries every open item from both phases, including the two requirements still
without an executed case, so nothing the shorter report stops repeating goes undisclosed. The same
levers took Phase 2 from 78 to 52 pages.

That task ends with [`tools/check-docx-delivery.py`](../tools/check-docx-delivery.py), which fails
the build on the three defects that made the last PDF unreadable: the IEEE template's `Normal` style
fixes every line to 12 pt with `w:lineRule="exact"`, so figure paragraphs must override it or each
diagram is cropped to one line; a figure wider than the template's own 6.50 × 9.00 in text area is
cut at the margin; and PlantUML writes PNGs with no dpi metadata, so Word assumes 96 dpi and prints
them soft. The diagrams are therefore rendered at the sharpest dpi that keeps each PNG under
PlantUML's 4096 px clamp ([`docs/diagrams/tools/render-png.py`](../diagrams/tools/render-png.py)
measures its own output and stops on a distorted file) and the dpi is stamped into the PNG by
[`tools/set-png-dpi.py`](../tools/set-png-dpi.py).

Export the submission PDF with the *docs: export the IEEE Phase 1 PDF* task — Word's print engine at
print resolution, from a read-only copy, and it refuses to run while Word is open. It counts the
delivery before it prints, and accepts either 35 inline diagrams or no inline figure with all 35 cited
as album plates, so a report that quietly lost its drawings cannot export. Then run
`python tools/check-page-budget.py`, which reads the page count off the exported PDFs and fails if
Phase 1 has grown past 38. Never use
File → Save As → **Reduce File Size** on these reports: it discarded 11 of the 35 diagrams and left
the surviving ones at thumbnail resolution.

## Discussion prep (both phases)

Expect to be asked, per member, about the part of the sheet that carries that member's name:

- Why MVC and Front Controller here, and what breaks if you drop the front controller.
- Where the composition boundary is (listing → photos) and why ratings are *not* composition.
- Why there is no `<<realization>>` edge anywhere — the answer is D-6: every class is `final` and
  no interface exists, so drawing one would be fiction.
- What `INSERT IGNORE` + `UNIQUE(listing_id, user_id)` guarantees for TC-11.
- Why owner contact details are hidden until an interest row exists (NFR-06) and where that is
  enforced server-side.
- Which of D-1…D-11 you would fix first if the prototype became a product, and what it costs.
- Why the Settings notification switches, Plan card and Inbox count are honest as shipped — the
  answer is D-8, D-10 and D-11: the switches write to `user_preferences` with no transport behind
  them, the Plan card is static text, and the Inbox sums `interests` rows because there is no
  message table. The Language card is no longer one of them: D-9 closed when the catalogues landed.
- Where the appearance actually comes from: `current_theme()` reads `Preference::forUser()` once per
  request and `layout.php` writes it to `data-bs-theme` on `<html>`, so Bootstrap 5.3 and the
  project tokens switch together on every page (TC-28).
- Where the language comes from, in the same order the code tries it: the `pg_lang` cookie, then
  `user_preferences.language`, then `Accept-Language`, then English — and why the key of every
  `t()` call is the English sentence itself, so a missing translation degrades to correct English
  instead of a blank (TC-34, TC-36).
- How one account is stopped from deleting another's saved search: `SavedSearch::delete()` binds
  `id` *and* `user_id` in the statement, which is what TC-33 proves.
- Why a page that used to fail silently now names its cause: the old catch block called `t()`, which
  read the account's stored language through the same database that had just thrown, so the handler
  died mid-render and the browser showed a blank page. `Diagnostics::forError()` maps the PDO driver
  number in `errorInfo[1]` to the missing prerequisite and the command that fixes it, and
  `environment()` answers the five setup questions with a server-level connection plus a real write
  probe, so `partials/setup-error.php` renders without touching the database (NFR-10, TC-37).
- How a teammate diagnoses their own machine without you: run task *php: check the setup (doctor)*,
  or `php tools/doctor.php` — it prints the effective `DB_*` values (never the password), one ✓/✗
  line per prerequisite, the fix under each failure, and exits 0 or 1 (TC-38).
- Each member: name your modules and show your commits.
