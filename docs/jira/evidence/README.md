# Grading evidence captures

Three PNG screenshots, one per Scrum concept the sheet asks for. Save them here with these exact
names so [../README.md](../README.md) "Grading evidence" links resolve:

| file | view | what must be legible |
|---|---|---|
| `01-backlog.png` | `https://pg-accommodation.atlassian.net/jira/software/c/projects/OPGA/boards/2/backlog` | all three sprint headers expanded, each with its `N work items / Estimate: P` footer. On screen this is Sprint 1 (**8 rows** — that section is active, and an active section stops hiding Done), Sprint 2 (2 of 24), Sprint 3 (10 of 31). See the note below for why 20 of 63 is what the board will ever show |
| `02-fr01-hierarchy.png` | issue `OPGA-11` | the breadcrumb Epic `OPGA-1` Access -> Story `OPGA-11` FR-01, and its Implement / Specify / Verify sub-tasks |
| `03-phase-1-version.png` | backlog → **Releases** panel → *Expand Phase 1 version summary* | Work items 8, Completed 5, Start/Release date None |

There is no URL for the third view: this site has no Reports hub, so `.../projects/OPGA/reports`,
`/jira/projects/OPGA/reports`, `.../boards/2/reports` and `/browse/OPGA` all 404. The Releases panel
on the backlog is the version report, and it is reached by the two clicks above.

Two things `01-backlog.png` cannot show on its own, so its caption has to:

- **Future sections hide Done rows.** 20 top-level rows appear (8 / 2 / 10) while the sprints hold 63
  — the other 43 are in *Done*. Sprint 1 now shows all 8 of its rows because it is the active
  section; Sprints 2 and 3 will show 2 and 10 until something changes that, and nothing in either
  section reveals the rest. Under Sprint 1's name the header also renders `9 Nov – 23 Nov`, which is
  Jira's own two-week default from the accidental start recorded in
  [../README.md](../README.md) *Sprint goals and sizes* — it is **not** the weeks 1–5 the sprint
  covers, so the caption has to say so; Sprints 2 and 3 correctly show `Add dates` and no range. Three routes were tried and
  do not work: `…/boards/2/settings` redirects to `/not-found`, `/issues/?jql=…` now opens the
  global search UI instead of the old issue table, and there is no Reports hub — `…/boards/2/reports`
  returns 404 (trace `f7fafd8225bf4fa095e96cb4fe009ae9`).
  **The List tab does work**, and it is the route to use. It is addressable at
  `/jira/software/c/projects/OPGA/list?jql=…` (the URL that 404s is the shorter
  `/jira/projects/OPGA/list`, missing the `/software/c/` segment), and it shows Done rows:
  `jql=project=OPGA AND sprint="Sprint 1 - Requirements and design"` renders **8 of 8** —
  OPGA-42…49 — where the same sprint shows 3 rows on the board. Use the sprint's exact name; a
  guessed name returns 0 rows, which is what an earlier version of this note mis-recorded as
  "sprint names are not searchable". A plain `project=OPGA` List view is not the inventory either:
  it loads only the 10 epics and reports "10 of 10", so query per sprint. The same counts are
  available from the API (`GET /rest/agile/1.0/sprint/{id}/issue`) and from the Releases panel,
  which reports 8 and 55 work items for the two phases; quote those with the screenshot, not
  instead of it. The Summary widget's
  **147** "Completed this week" is a third counting rule again — every issue in *Done*, sub-tasks and
  7 Done epics included. [../README.md](../README.md) "Every number, in one place" reconciles all of
  them; keep it next to these files when submitting.
- **`03-phase-1-version.png` shows 0 % complete**, and the reason is arithmetic, not a stalled
  project: Phase 1's eight rows are all Tasks, Tasks carry no story points, and the panel computes
  its percentage from points. Say "5 of 8 work items Done", never "0 %".

Known limitation of the current three files: the browser panel was only ~470 CSS px wide, so the
right-hand columns are cropped. Widen the in-app browser panel and re-capture before submitting.

Deliberately **not** included: a Sprint 2 burndown chart. The sprint was never run, so its chart
would be flat and would read as delivery evidence the team does not have.
