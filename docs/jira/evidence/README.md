# Grading evidence captures

Eight PNGs live here. Three carry the names below and answer one Scrum concept each; the other five
(`04`–`08`) were captured from a real desktop window on 2026-11-10 and cover the board views the first
three cannot — see [Captured from the desktop window](#captured-from-the-desktop-window-0408).
Save the first three with these exact names so [../README.md](../README.md) "Grading evidence" links
resolve:

| file | view | what must be legible |
|---|---|---|
| `01-backlog.png` | `https://pg-accommodation.atlassian.net/jira/software/c/projects/OPGA/boards/2/backlog` | all three sprint headers expanded, each with its `N work items / Estimate: P` footer. On screen this is Sprint 1 (**8 rows** — that section is active, and an active section stops hiding Done), Sprint 2 (2 of 24), Sprint 3 (10 of 31). See the note below for why 20 of 63 is what the board will ever show |
| `02-fr01-hierarchy.png` | issue `OPGA-11` | the breadcrumb Epic `OPGA-1` Access -> Story `OPGA-11` FR-01, and its Implement / Specify / Verify sub-tasks |
| `03-phase-1-version.png` | backlog → **Releases** panel → *Expand Phase 1 version summary* | Work items 8, Completed 5, Start/Release date None |

There is no URL for the third view: this site has no Reports hub, so `.../projects/OPGA/reports`,
`/jira/projects/OPGA/reports`, `.../boards/2/reports` and `/browse/OPGA` all 404. The Releases panel
on the backlog is the version report, and it is reached by the two clicks above.

**What the three files on disk actually hold**, read back one by one on 2026-11-10:

- `03` is complete as specified — the expanded Phase 1 summary shows Work items **8**, Completed
  **5**, Estimate **0 points**, "0% of estimated work complete", "0 issues unestimated". Nothing to
  re-shoot.
- `02` proves epic → story (`OPGA-1 / OPGA-11` in the breadcrumb) and the story's own text, but the
  Implement / Specify / Verify sub-tasks are below the fold. It does not yet evidence the *subtask*
  half of the sheet's wording.
- `01` proves the least: the headers and Sprint 1's rows are in frame, but the
  `N work items / Estimate: P` footer line is cut at the bottom edge and Sprints 2 and 3 are not
  in frame at all.

The footer is a **vertical** clip, so the fix is a full-page capture rather than a wider panel — an
earlier note in this file blamed the panel width and told the team to widen it. That was wrong, and
the correction matters: `take_screenshot` with `fullPage: true` reaches all three sections without
any layout change. What it does need is the in-app Browser open and **visible**, because while the
panel is hidden the tool refuses with `visibilityState=hidden` and no positive viewport. Reading the
DOM needs no surface at all, and it already confirms the three sections are expanded and their
footers read **8 / 2 / 10 work items** and **0 / 0 / 3 story points** — so those numbers are
measured, not hoped for.

Re-tested 2026-11-10 and three more routes are now closed, so do not spend time on them: the pane
still refuses at `viewport=466x570, visible=false, attached=true, cdpAttached=true`;
`select_page` with `bringToFront: true` succeeds without making the pane visible; and the separate
Chrome that the devtools surface drives has **no Jira session**, so it renders the Atlassian
`Log in to continue` wall instead of the board — and logging in as the account owner is not an option
here. There is no local DevTools endpoint either (`9222/9223/9229/9333` all answer nothing), so the
page cannot be captured around the refusal. The one route that works is the one used for 04–08:
**capture it in a signed-in browser window and hand the file over.**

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
  **"Completed this week"** is a third counting rule again — every issue in *Done*, sub-tasks and
  Done epics included; the pixels show **147** and the board now holds **151**.
  [../README.md](../README.md) "Every number, in one place" reconciles all of
  them; keep it next to these files when submitting.
- **`03-phase-1-version.png` shows 0 % complete**, and the reason is arithmetic, not a stalled
  project: Phase 1's eight rows are all Tasks, Tasks carry no story points, and the panel computes
  its percentage from points. Say "how many of the 8 work items are Done", never "0 %" — the pixels
  show 5, and the board now reads **7 of 8** after OPGA-42 and OPGA-43 closed on 2026-11-11.

Two separate crops, and they have different fixes. The `Estimate:` footer is lost **vertically**, at
the bottom edge of a 466 × 570 CSS px viewport, so `fullPage: true` recovers it with no layout change.
The right-hand columns are lost **horizontally**, and only a wider panel fixes that — so those columns
stay cropped until whoever captures it drags the in-app Browser wider. Neither is a reason to skip the
re-shoot: the three headers, their footers and the sub-task list are what the sheet asks to see, and
all three are reachable.

## What no capture can show

- **Sprint goals.** All three `goal` fields are `null`, and no screenshot of a started sprint can
  invent one. There is no API path to set a goal without also sending `name` and `state` — see
  [../README.md](../README.md) *Sprint goals and sizes* for the three malformed `PUT` requests that
  activated Sprint 1 while leaving its goal untouched. The goals live in the docs and in the
  discussion; say so out loud rather than letting an empty header speak for itself.
- **Who owns what — now shown, but not in these files.** As of 2026-11-11 all 169 rows carry a real
  assignee: **Omar Hani 117 / haneenhany2020 23 / Muhamed yehya 14 / Mohamed Ali 13 / Khaled
  shreef 2 / 0 unassigned**, with **0** rows where the assignee contradicts that row's own `owner-*`
  label — measured over `/rest/api/3/search/jql`, not read off a widget. Those are the names the
  accounts actually render, and every one of them is now an account created from that person's own
  address: the gravatar hash in `avatarUrls` equals `md5(lowercased email)` for each, so **`3a097aa3…`**
  is Haneen's `haneenhany2020@gmail.com`, **`c33c150…`** is `Muhamedyehya4@gmail.com`, **`300c3891…`**
  is `mokamedo55pp@gmail.com` and **`7e7831c…`** is `Khaledshreef633@gmail.com`. The three invites to
  `692400805@ecu.edu.eg`, `692400656@ecu.edu.eg` and `692501131@ecu.edu.eg` — which is why those
  accounts render as digits, and why their hashes are exactly those roll numbers — were emptied and
  carry **0 rows**. Two things still differ from what a capture shows. Her account carries the name
  Atlassian derived from her email address rather than "Haneen Hany", a rendering gap and not an
  attribution gap: same person, same 23 rows, and `labels = "owner-haneen-hany"` reaches them
  whichever way the profile is named. None of the captures here show
  **59 % Unassigned / 41 % Omar Hani**, because only the implementation lead had an account.
  Say which state a capture is in, and recapture
  `05` before this pack is submitted. See [../README.md](../README.md) *Assignees* for how the change
  was made and for the caveats that came with it: the teammates' own accounts are the ones the rows
  now point at, and the reassignment ran through the implementation lead's session, so the history
  reads "Omar Hani reassigned" rather than evidencing the teammates' own actions.

Deliberately **not** included: a Sprint 2 burndown chart. The sprint was never run, so its chart
would be flat and would read as delivery evidence the team does not have.

## Captured from the desktop window (04–08)

Five files, each ~1535 × 735 CSS px — three times the width of the in-app panel, so the right-hand
columns survive. They were copied out of the browser at 00:01 on 2026-11-10 and every one was
checksum-verified against its source (`md5sum` matched on all five).

| file | view | what it proves | what the caption has to say |
|---|---|---|---|
| `04-summary-key-metrics.png` | board → **Summary**, top | 147 completed / 169 updated / 169 created / 0 due soon, donut Done **147** · In Progress **16** · To Do **6**, recent activity "updated field *labels* on OPGA-1/4/6" | the only view that shows all the Done rows the backlog hides — **147** in these pixels, **151 Done / 12 In Progress / 6 To Do** on the board as of 2026-11-11, so this capture needs re-reading. "In the last 7 days" is the **import day**, not a weekly cadence — never quote it as velocity |
| `05-summary-types-and-workload.png` | board → **Summary**, scrolled | Types of work Task 59 % / Sub-task 18 % / Epic 14 % / Story / **Bug empty**, Priority Highest 6 + High 16, Team workload ~59 % Unassigned / ~41 % Omar Hani, Epic progress bars | the empty Bug row **is** the known gap, say it as one. The workload split frozen in this file is the **pre-2026-11-10** state, when only the implementation lead had an account; the board now reads **117 / 23 / 14 / 13 / 2 / 0 unassigned** across five named teammates, so this capture needs re-shooting before submission — see [../README.md](../README.md) *Assignees*. **Do not read the type or priority bars as project-wide**: both widgets count only the issues not in *Done* — 22 of them in these pixels, **18** now — so 59 % Task is 13 of 22, not 45 of 169, and the absent Medium bar is the Done rows the widget drops (147 then, 151 now). |
| `06-board-active-sprint-1.png` | **Active sprints** | columns To Do **1** · In Progress **2** · Done **5** = Sprint 1's eight Phase 1 rows OPGA-42…49, each carrying `deliverable` / `owner-*` / `phase-1` / `sprint-1`, and the **Complete sprint** button | this is the picture that proves Sprint 1 is running. The 5 Done rows arrived Done from the import; nobody closed them inside the window. **2026-11-11:** OPGA-42 and OPGA-43 were closed, so the same eight rows now read To Do **1** · In Progress **0** · Done **7** and this capture is one re-shoot behind |
| `07-timeline-sprint-1.png` | **Timeline** | one sprint bar, `Sprint 1 - Requireme…`, in November; epics OPGA-1…8 with progress; "10 of 10" | Sprints 2 and 3 render **no bar at all**, because they have no dates — absence, not a rendering failure |
| `08-calendar-sprint-1-dates.png` | **Calendar**, Nov 2026 | `Sprint 1 - Requirements and design` as a band across the 9 / 16 / 23 Nov weeks | the band is Jira's automatic two-week default from the accidental start, **not** weeks 1–5. The *Unscheduled work* panel (OPGA-142/144/146/147) is a **due-date** list and no issue carries a due date, so it is expected rather than a defect |

What none of the eight shows, and no capture can: **a sprint goal.** All three `goal` fields are
`null` and there is no way to write one without starting a sprint, which the team chose not to do.
The goals live in [../README.md](../README.md) *Sprint goals and sizes* and in the discussion.
