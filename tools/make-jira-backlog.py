#!/usr/bin/env python3
"""Writes docs/jira/opga-scrum-backlog.csv — the project's work as a Jira Scrum backlog.

Every row is read from the documents that already carry the work, so the board cannot
disagree with the report:

  docs/SRS.md        user requirements (UR), functional requirements (FR),
                     non-functional requirements (NFR), §9 traceability, §11 team roles
  docs/design.md     §12.1 modules, §13 test cases, §14 executed test reports
  docs/CHECKLIST.md  the Phase 1 and Phase 2 submission sheets and the course rules

Statuses and priorities come from that evidence, never from intention: a case recorded
**PASS** imports as Done, a requirement with no executed case imports as In Progress with
a gap sub-task, and an open blocker imports as To Do at Highest priority.

    python tools/make-jira-backlog.py               # write the CSV
    python tools/make-jira-backlog.py --no-assignee # blank Assignee (sites that need account ids)
    python tools/make-jira-backlog.py --check       # re-read the CSV and validate it
"""

import argparse
import csv
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / "docs" / "jira" / "opga-scrum-backlog.csv"

SPRINTS = {
    1: "Sprint 1 - Requirements and design",
    2: "Sprint 2 - Core modules",
    3: "Sprint 3 - Settings, language, verification",
}
RELEASE = {1: "Phase 1", 2: "Phase 2", 3: "Phase 2"}

COLUMNS = [
    "Issue Type", "Issue ID", "Parent", "Summary", "Description", "Status",
    "Priority", "Assignee", "Labels", "Story Points", "Epic Name", "Sprint", "Fix Version",
]
PRIORITY = {"To Do": "Highest", "In Progress": "High", "Done": "Medium"}
ROLE_SLUG = {
    "requirements": "lead-requirements",
    "analysis": "lead-analysis",
    "data": "lead-data",
    "implementation": "lead-implementation",
    # Not "verification": the implementation lead's role already carries that word, and a
    # second match would be an error rather than a silent steal of the other's rows.
    "test-execution": "lead-test-execution",
}

# One story per functional requirement, in the users' own words. The requirement text, the
# use cases, the module, the implementation, the screens and the test cases are added to the
# description from the traceability table, so these lines carry only the narrative and the
# estimate. Points are the team's planning poker sizes from the sprint planning session.
STORIES = [
    ("FR-01", "visitor", "create an account and then sign in and out",
     "my listings, interests and preferences live in one identity", 3, "requirements"),
    ("FR-02", "signed-in user", "edit my profile and change my password after proving the current one",
     "my account stays accurate and stays mine", 5, "requirements"),
    ("FR-03", "listing owner", "create, edit, delete and set the status of my listings",
     "only rooms that are genuinely free appear in search", 5, "data"),
    ("FR-04", "listing owner", "record a title, description, amount with currency, area, address, room type, status and up to five photos",
     "a seeker can judge a room without phoning me", 5, "data"),
    ("FR-05", "seeker", "search available listings by area, price range and currency, and room type",
     "I see rooms I can actually afford", 3, "data"),
    ("FR-06", "seeker", "express interest in an available listing and then read the owner's contact details",
     "I can arrange a viewing", 3, "analysis"),
    ("FR-07", "listing owner", "see the users interested in each of my listings",
     "I answer the right people and no one else sees their details", 2, "analysis"),
    ("FR-08", "administrator", "view, block, unblock and delete user accounts",
     "an abusive user cannot keep posting rooms", 3, "analysis"),
    ("FR-09", "administrator", "review and remove listings",
     "a false or inappropriate room leaves the search results", 2, "analysis"),
    ("FR-10", "administrator", "see the user, listing and interest counts",
     "I can report the state of the platform at a glance", 1, "analysis"),
    ("FR-11", "visitor", "see community and demo average ratings for a listing and its owner, kept apart",
     "I know which numbers come from real users", 3, "analysis"),
    ("FR-12", "signed-in non-owner", "submit or update a 1-5 star rating for a listing and its owner",
     "the next seeker reads honest feedback", 5, "analysis"),
    ("FR-13", "signed-in user", "have my light or dark appearance stored on my account and applied to every page",
     "the site looks the same wherever I open it", 2, "requirements"),
    ("FR-14", "signed-in user", "store the on/off state of the interest, rating and new-listing switches",
     "my notification intent is recorded with my account", 1, "requirements"),
    ("FR-15", "seeker", "save the filters I am using under a label, re-open them later and remove them",
     "I do not retype a search I run every week", 5, "requirements"),
    ("FR-16", "seeker", "open a listing's address in Google Maps or Apple Maps in a new tab",
     "I can check where the room really is before I contact anyone", 2, "requirements"),
    ("FR-17", "listing owner", "see on the Settings screen how many interests my listings received",
     "I can notice activity without hunting for it", 1, "requirements"),
    ("FR-18", "any reader", "have every page render in English, Arabic, French, Italian, German or Spanish, right to left for Arabic",
     "I can read the whole site in my own language, with or without an account", 8, "requirements"),
]

# CHECKLIST.md rows, in the order the sheet lists them: who owns that deliverable.
DELIVERABLE_LEADS = {
    1: ["requirements", "requirements", "analysis", "analysis", "data", "analysis", "data", "requirements"],
    2: ["requirements", "data", "data", "requirements", "implementation", "implementation",
        "implementation", "requirements", "analysis", "data", "implementation", "implementation"],
    "rules": ["requirements", "requirements", "requirements", "implementation", "data",
              "implementation", "analysis", "implementation", "requirements"],
}
# Short board titles for the thirteen quality statements; the full sentence from
# docs/SRS.md §5 stays in the description.
NFR_TITLES = {
    "NFR-01": "password hashing, never plaintext",
    "NFR-02": "server-side validation and parameterized queries",
    "NFR-03": "authentication and ownership authorization",
    "NFR-04": "CSRF tokens and escaped output",
    "NFR-05": "validated uploads with server-side file names",
    "NFR-06": "contact details shown only to the right party",
    "NFR-07": "demo scores labelled apart from community scores",
    "NFR-08": "clear navigation and responsive layouts",
    "NFR-09": "indexed searches within 2 s at 100 concurrent users",
    "NFR-10": "safe errors, logged details, named setup gaps",
    "NFR-11": "layered MVC and documented setup",
    "NFR-12": "field, uniqueness and foreign-key integrity",
    "NFR-13": "lang and dir attributes, mirrored stylesheet, labelled language control",
}
BLOCKERS = [
    ("Registered member names and roll numbers", "requirements", "Done",
     "Filled from the Document control table in docs/SRS.md §2. Both IEEE reports are generated from it, "
     "so the names, roll numbers and institution are updated once, in Markdown."),
    ("A live demo URL on permanent hosting", "implementation", "To Do",
     "Railway is the selected target and a Docker path is documented in README.md. An account, a MySQL "
     "service, the demo schema, a persistent upload volume and a generated domain are still needed, and "
     "none of them can be provisioned from this workspace. Only pg_accommodation_demo may be exposed."),
    ("Submission artefacts pushed, and teammate contribution commits", "implementation", "In Progress",
     "The submission artefacts are tracked and pushed as of 2026-11-11. What is left is authorship: "
     "measured with `git shortlog -sne`, all 24 commits are under the project owner's two identities "
     "and 0 commit subjects carry an OPGA key. Each teammate must make their own genuine commit; no "
     "one can manufacture those contributions on their behalf, and history cannot be back-filled. "
     "README.md *1b. A teammate's first commit* is the handout they each run."),
]


def cells_of(line):
    return [c.strip() for c in line.strip().strip("|").split("|")]


def plain(text):
    """Markdown bold is a docs convention; a Jira summary should read as a sentence."""
    return (text or "").replace("**", "")


def table(path, first, cols):
    """Rows in `path` whose first cell matches `first` and that have exactly `cols` cells."""
    pattern = re.compile(first)
    out = []
    for line in path.read_text(encoding="utf-8").splitlines():
        if line.startswith("|"):
            cells = cells_of(line)
            if len(cells) == cols and pattern.match(cells[0]):
                out.append(cells)
    return out


def read_sources():
    srs = ROOT / "docs" / "SRS.md"
    design = ROOT / "docs" / "design.md"
    src = {}
    src["fr"] = {c[0]: c[1] for c in table(srs, r"FR-\d\d$", 2)}
    src["nfr"] = {c[0]: (c[1], c[2]) for c in table(srs, r"NFR-\d\d$", 3)}
    src["ur"] = {c[0]: (c[1], c[2], c[3]) for c in table(srs, r"UR-\d\d$", 4)}
    src["roles"] = [(c[0], c[1]) for c in table(srs, r"[A-Z][a-zA-Z ]+ . \d{9}", 4)]
    # §9 writes one row for a group of requirements ("NFR-04, NFR-05"), so index every id the
    # first cell names rather than assuming one key per row.
    src["fr_trace"] = {}
    for c in table(srs, r"FR-\d\d", 5):
        for key in find(r"FR-\d\d", c[0]):
            src["fr_trace"].setdefault(key, c[1:])
    src["nfr_trace"] = {}
    for c in table(srs, r"NFR-\d\d", 5):
        for key in find(r"NFR-\d\d", c[0]):
            src["nfr_trace"].setdefault(key, c[1:])
    src["module"] = {}
    for c in table(design, r"M\d$", 5):
        src["module"].setdefault(c[0], (c[1], c[2], c[3], c[4]))
    src["tc"] = {}
    for c in table(design, r"TC-\d\dA?$", 5):
        src["tc"].setdefault(c[0], (c[1], c[2], c[3], c[4]))
    src["tr"] = [[plain(c) for c in row] for row in table(design, r"TR-\d\d .", 3)]

    src["sheet"], src["rules"] = {1: [], 2: []}, []
    phase = None
    for line in (ROOT / "docs" / "CHECKLIST.md").read_text(encoding="utf-8").splitlines():
        sheet = re.match(r"^## Phase ([12]) sheet", line)
        if sheet:
            phase = int(sheet.group(1))
            continue
        if re.match(r"^## Instructions to students", line):
            phase = 0
            continue
        if not line.startswith("|"):
            continue
        cells = cells_of(line)
        if phase in (1, 2) and len(cells) == 6 and re.match(r"^\d+$", cells[0]):
            src["sheet"][phase].append([plain(c) for c in cells[1:]])
        elif phase == 0 and len(cells) == 3 and re.match(r"^\*?\*?(Group|Role|Week|Object|Applying|Testing|UML|Git|Own)", cells[0]):
            src["rules"].append([plain(c) for c in cells])
    return src


def expand_ranges(text):
    """'S-07…S-10, logout' -> 'S-07, S-08, S-09, S-10, logout'.

    The documents write ranges with three different dashes and the board needs every id in
    them, not the two the notation happens to name.
    """
    def splice(match):
        prefix, digits, lo, hi = match.group(1), match.group(2), int(match.group(2)), int(match.group(3))
        return ", ".join("%s%0*d" % (prefix, len(digits), n) for n in range(lo, hi + 1))

    return re.sub(r"([A-Z]+-?)(\d+)A?[…\u2013\u2014]\1(\d+)A?", splice, text or "")


def find(pattern, text):
    return re.findall(pattern, expand_ranges(text))


def verdict(cell):
    """The word the evidence tables put first: PASS, FAIL, BLOCKED, or nothing."""
    match = re.search(r"\b(PASS|FAIL|BLOCKED)\b", (cell or "")[:12].upper())
    return match.group(1) if match else ""


def status_of(mark):
    return {"✅": "Done", "🟡": "In Progress"}.get(mark.strip(), "To Do")


def as_role(actor):
    """'administrator' -> 'an administrator'; 'any reader' is left as it is."""
    if actor.startswith(("any ", "each ", "the ")):
        return actor
    return ("an " if actor[0] in "aeiou" else "a ") + actor


class Backlog:
    """Rows are built as objects that reference their parent row, so ids can be assigned last."""

    def __init__(self, src, assignee=True):
        self.src = src
        self.assignee = assignee
        self.levels = {0: [], 1: [], 2: []}

    def lead(self, key):
        slug = ROLE_SLUG[key].replace("lead-", "")
        hits = [m for m, role in self.src["roles"] if slug in role.lower()]
        if not hits:
            raise SystemExit("docs/SRS.md §11 has no role matching %s" % key)
        if len(hits) > 1:
            raise SystemExit("the §11 role wording for %s matches %s — reword one of them so the "
                             "assignment is unambiguous" % (key, " and ".join(sorted(hits))))
        return hits[0].split(" — ")[0]

    def add(self, level, itype, summary, description, status, lead, labels=(), points=None,
            epic_name=None, sprint=None, release=None, parent=None):
        if parent is not None and level <= parent["_level"]:
            raise SystemExit("%s cannot parent %s" % (parent["Issue Type"], itype))
        row = {
            "Issue Type": itype, "Issue ID": None, "Parent": "", "Summary": summary,
            "Description": description, "Status": status, "Priority": PRIORITY[status],
            "Assignee": self.lead(lead) if self.assignee else "",
            "Labels": " ".join(labels), "Story Points": "" if points is None else str(points),
            "Epic Name": epic_name or "", "Sprint": sprint or "", "Fix Version": release or "",
            "_level": level, "_lead": lead, "_kids": [], "_parent": parent,
        }
        if parent is not None:
            parent["_kids"].append(row)
        self.levels[level].append(row)
        return row

    def write(self, path):
        ordered = []
        for level in (0, 1, 2):
            for row in self.levels[level]:
                row["Issue ID"] = str(len(ordered) + 1)
                ordered.append(row)
            for row in self.levels[level]:
                row["Parent"] = str(row["_parent"]["Issue ID"]) if row["_parent"] else ""
        for row in ordered:
            if row["Assignee"]:
                # A teammate with no Jira account cannot be an Assignee, and the import would drop
                # the name, so the owner survives as a label: "labels = owner-mohamed-yehya".
                row["Labels"] = (row["Labels"] + " " if row["Labels"] else "") + \
                                "owner-" + "-".join(row["Assignee"].lower().split())
            if row["Sprint"]:
                # The importer cannot put work in a sprint, so the sprint survives as a label and
                # the board filter "labels = sprint-2" is what makes the bulk assign possible.
                row["Labels"] = (row["Labels"] + " " if row["Labels"] else "") + \
                                "sprint-%s" % re.search(r"\d+", row["Sprint"]).group(0)
        for row in ordered:
            for key in ("_level", "_lead", "_kids", "_parent"):
                row.pop(key)
        path.parent.mkdir(parents=True, exist_ok=True)
        with path.open("w", encoding="utf-8", newline="") as handle:
            writer = csv.DictWriter(handle, fieldnames=COLUMNS, lineterminator="\r\n")
            writer.writeheader()
            for row in ordered:
                writer.writerow(row)
        return ordered


def trace(src, fr):
    """(use cases, modules, implementation, test case ids) for one functional requirement."""
    uc, module, impl, cases = src["fr_trace"].get(fr, ["", "", "", ""])
    return find(r"UC-\d\d", uc), find(r"\bM\d\b", module), impl, find(r"TC-\d\dA?", cases)


def ur_for(src, fr):
    for ur, (_text, _klass, related) in src["ur"].items():
        if fr in find(r"FR-\d\d", related):
            return ur
    return ""


def build(src, assignee=True):
    b = Backlog(src, assignee)
    epics = [
        ("Account, profile and access", "Access", "implementation"),
        ("Publishing and maintaining listings", "Listings", "data"),
        ("Search and discovery", "Search", "data"),
        ("Interest and contact disclosure", "Interest", "implementation"),
        ("Ratings and transparency", "Ratings", "analysis"),
        ("Administration and moderation", "Admin", "implementation"),
        ("Personalisation, saved searches and maps", "Settings", "implementation"),
        ("Six-language, right-to-left interface", "Language", "requirements"),
        ("Quality attributes and technical debt", "Quality", "data"),
        ("Course deliverables and submission", "Deliverables", "requirements"),
    ]
    epic_of = {}
    for summary, name, lead in epics:
        epic_of[name] = b.add(0, "Epic", summary,
                              "Product backlog. Everything under this epic traces to docs/SRS.md and "
                              "docs/design.md, so the board and the submitted report cannot disagree.\n\n"
                              "Sprint goal, backlog refinement, Definition of Ready and Definition of Done "
                              "for this team are recorded in docs/jira/README.md.",
                              "In Progress", lead, labels=("epic", name.lower()), epic_name=name)

    fr_epic = {
        "FR-01": "Access", "FR-02": "Access",
        "FR-03": "Listings", "FR-04": "Listings", "FR-05": "Search",
        "FR-06": "Interest", "FR-07": "Interest",
        "FR-08": "Admin", "FR-09": "Admin", "FR-10": "Admin",
        "FR-11": "Ratings", "FR-12": "Ratings",
        "FR-13": "Settings", "FR-14": "Settings", "FR-15": "Settings", "FR-16": "Settings", "FR-17": "Settings",
        "FR-18": "Language",
    }

    covered = set()
    for fr, actor, want, because, points, review_lead in STORIES:
        ucs, modules, impl, cases = trace(src, fr)
        ur = ur_for(src, fr)
        passed = [c for c in cases if verdict(src["tc"][c][3]) == "PASS"]
        done = bool(cases) and len(passed) == len(cases)
        status = "Done" if done else "In Progress"
        sprint_no = 3 if int(fr[3:]) >= 13 else 2
        parent = epic_of[fr_epic[fr]]
        screens = ", ".join(sorted({s for m in modules for s in find(r"S-\d\d", src["module"][m][3])}))

        lines = [src["fr"][fr], ""]
        if ur:
            text, klass, related = src["ur"][ur]
            lines += ["User requirement %s (%s): %s" % (ur, klass, text), ""]
        lines += [
            "Use cases: %s" % (", ".join(ucs) or "not traced in docs/SRS.md §9"),
            "Modules: %s" % (", ".join("%s - %s" % (m, src["module"][m][0]) for m in modules) or "not traced"),
            "Implementation: %s" % (impl or "not traced"),
            "Screens: %s" % (screens or "none"),
            "", "Acceptance criteria:"]
        for case in cases:
            _module, steps, expected, actual = src["tc"][case]
            lines.append("  - %s (%s): %s Expected: %s" % (case, verdict(actual), steps, expected))
        if not cases:
            lines.append("  - behaviour is specified on the screens above, but docs/SRS.md §9 records no "
                         "executed test case for it.")
        lines += [
            "",
            "Definition of Ready: %s" % ("met - a use case, a module and a test case are named."
                                         if ucs and cases else
                                         "not met - no executed test case traces to this requirement."),
            "Definition of Done: %s" % ("met - the code is in app/ and every traced case is recorded PASS "
                                         "in docs/design.md §13." if done else
                                         "not met - see the open sub-task."),
        ]
        story = b.add(1, "Story", "As %s I want to %s so that %s" % (as_role(actor), want, because),
                      "\n".join(lines), status, "implementation",
                      labels=(fr.lower(), parent["Epic Name"].lower()) + tuple(ucs) + tuple(modules),
                      points=points, sprint=SPRINTS[sprint_no], release=RELEASE[sprint_no], parent=parent)

        b.add(2, "Sub-task", "Implement %s (%s)" % (fr, ", ".join(modules) or "core"),
              "Files named in docs/SRS.md §9:\n%s\n\nModule inventory: docs/design.md §12.1." % impl,
              "Done", "implementation", labels=("implement", fr.lower()), parent=story)
        for case in cases:
            module, steps, expected, actual = src["tc"][case]
            b.add(2, "Sub-task", "Verify %s - %s" % (case, module),
                  "Steps: %s\nExpected: %s\nRecorded result: %s" % (steps, expected, actual),
                  "Done" if verdict(actual) == "PASS" else "In Progress",
                  "implementation", labels=("verify", case.lower(), fr.lower()), parent=story)
        if not cases:
            b.add(2, "Sub-task", "Design and run a test case for %s" % fr,
                  "docs/SRS.md §9 records this requirement as specified but not yet covered by an executed "
                  "case. Add the row to docs/design.md §13, run it against the app, and record it in a test "
                  "report under §14.", "To Do", "test-execution", labels=("gap", fr.lower()), parent=story)
        b.add(2, "Sub-task", "Specify %s: use case, activity and screen" % fr,
              "Backlog refinement, owned by the %s lead in docs/SRS.md §11.\n\n"
              "Use cases: %s\nScreens: %s\nConfirm the wording of the requirement and the acceptance "
              "criteria with the team before the sprint review." % (review_lead, ", ".join(ucs) or "-",
              screens or "none"),
              "Done" if cases else "In Progress", review_lead,
              labels=("refinement", fr.lower()), parent=story)
        covered.update(cases)

    quality = epic_of["Quality"]
    for nfr in sorted(src["nfr"]):
        category, statement = src["nfr"][nfr]
        trace_row = src["nfr_trace"].get(nfr)
        cases = find(r"TC-\d\dA?", trace_row[3]) if trace_row else []
        modules = find(r"\bM\d\b", trace_row[1]) if trace_row else []
        measured = any(verdict(src["tc"][c][3]) == "PASS" for c in cases)
        lead = {"Data integrity": "data", "Performance": "data", "Transparency": "requirements",
                "Accessibility": "requirements"}.get(category, "implementation")
        task = b.add(1, "Task", "%s %s - %s" % (nfr, category,
                                         NFR_TITLES.get(nfr) or statement.split(";")[0].rstrip(".")[:80]),
              "%s\n\nSource: docs/SRS.md §5 (%s).\nVerified by: %s\nModules: %s"
              % (statement, nfr, ", ".join(cases) or (trace_row[3] if trace_row else "not traced"),
                 ", ".join(modules) or "-"),
              "Done" if measured else "In Progress", lead,
              labels=("nfr", nfr.lower(), category.lower()) + tuple(cases),
              sprint=SPRINTS[3] if nfr == "NFR-13" else SPRINTS[2], release=RELEASE[2], parent=quality)
        # Nine cases (§9 rows NFR-04/05, NFR-08, NFR-10) verify a quality statement and no
        # functional one, so their evidence lives under the NFR task instead of a story.
        for case in cases:
            if case in covered:
                continue
            covered.add(case)
            _module, steps, expected, actual = src["tc"][case]
            b.add(2, "Sub-task", "Verify %s - %s" % (case, _module),
                  "Steps: %s\nExpected: %s\nRecorded result: %s" % (steps, expected, actual),
                  "Done" if verdict(actual) == "PASS" else "In Progress",
                  lead, labels=("verify", case.lower(), nfr.lower()), parent=task)

    deliver = epic_of["Deliverables"]
    for phase in (1, 2):
        for index, (item, pts, mark, where, gap) in enumerate(src["sheet"][phase]):
            sprint_no = 1 if phase == 1 else 3
            row = b.add(1, "Task", "Phase %d.%d - %s" % (phase, index + 1, item),
                        "Phase %d submission sheet, row %d.\nPoints: %s\nWhere the content is: %s\n"
                        "Gap / action: %s\n\nThe status comes from the checklist mark, not from intention."
                        % (phase, index + 1, pts, where, gap),
                        status_of(mark), DELIVERABLE_LEADS[phase][index],
                        labels=("deliverable", "phase-%d" % phase),
                        sprint=SPRINTS[sprint_no], release=RELEASE[phase], parent=deliver)
            if (phase, index) == (2, 11):  # "all modules testing" carries the twelve executed reports
                for title, execution, result in src["tr"]:
                    code, _sep, name = title.partition(" — ")
                    b.add(2, "Sub-task", "%s - %s" % (code, name),
                          "Execution and evidence: %s\nResult: %s" % (execution, result),
                          "Done" if verdict(result) == "PASS" else "In Progress",
                          "implementation", labels=("test-report", code.lower()), parent=row)
    for index, (rule, mark, note) in enumerate(src["rules"]):
        b.add(1, "Task", "Course rule - %s" % rule,
              "From CHECKLIST.md, Instructions to students.\nNote: %s" % note,
              status_of(mark), DELIVERABLE_LEADS["rules"][index], labels=("course-rule",),
              sprint=SPRINTS[3], release=RELEASE[3], parent=deliver)
    for title, lead, status, note in BLOCKERS:
        b.add(1, "Task", "Blocker - %s" % title, note, status, lead,
              labels=("blocker", "scrum-master"), sprint=SPRINTS[3], release=RELEASE[3], parent=deliver)

    # an epic is finished only when everything under it is; epics stay in the product
    # backlog and are never scheduled themselves, so no Sprint value is written for them.
    for epic in b.levels[0]:
        states = {kid["Status"] for kid in epic["_kids"]}
        epic["Status"] = "Done" if states == {"Done"} else "In Progress"
        epic["Priority"] = PRIORITY[epic["Status"]]
    return b


def validate(rows):
    problems = []
    seen = set()
    by_id = {}
    for n, row in enumerate(rows, start=1):
        if row["Issue ID"] in seen:
            problems.append("duplicate Issue ID %s" % row["Issue ID"])
        seen.add(row["Issue ID"])
        by_id[row["Issue ID"]] = row
        if row["Parent"]:
            if row["Parent"] not in by_id:
                problems.append("%s: parent %s does not appear earlier" % (row["Summary"], row["Parent"]))
            elif int(row["Parent"]) >= int(row["Issue ID"]):
                problems.append("%s: parent listed after the child" % row["Summary"])
        if row["Issue Type"] == "Sub-task" and rows and by_id.get(row["Parent"], {}).get("Issue Type") == "Epic":
            problems.append("%s: a sub-task cannot sit directly under an epic" % row["Summary"])
        if not row["Summary"] or not row["Issue Type"]:
            problems.append("row %d is missing a type or a summary" % n)
        for placeholder in ("TBD", "TODO", "Lorem", "Member 1", "__________", "Student A"):
            if placeholder in row["Summary"] or placeholder in row["Description"]:
                problems.append("%s: holds the placeholder %r" % (row["Summary"], placeholder))
        if row["Status"] not in PRIORITY:
            problems.append("%s: %r is not a workflow status" % (row["Summary"], row["Status"]))
    return problems


def report(rows):
    counts, statuses, points, open_items = {}, {}, {}, {}
    for row in rows:
        counts[row["Issue Type"]] = counts.get(row["Issue Type"], 0) + 1
        statuses[row["Status"]] = statuses.get(row["Status"], 0) + 1
        if row["Sprint"]:
            key = row["Sprint"]
            if row["Issue Type"] == "Story":
                points[key] = points.get(key, 0) + int(row["Story Points"])
            if row["Status"] != "Done":
                open_items[key] = open_items.get(key, 0) + 1
    print("issues: " + ", ".join("%s=%d" % kv for kv in sorted(counts.items())))
    print("status: " + ", ".join("%s=%d" % kv for kv in sorted(statuses.items())))
    for sprint in SPRINTS.values():
        print("  %-42s %3d points, %d open" % (sprint, points.get(sprint, 0), open_items.get(sprint, 0)))
    owners = {}
    for row in rows:
        if row["Assignee"]:
            load = owners.setdefault(row["Assignee"], [0, 0])
            load[0] += 1
            load[1] += row["Status"] != "Done"
    print("load by member (docs/SRS.md §11):")
    for name, (total, open_count) in sorted(owners.items(), key=lambda kv: -kv[1][0]):
        print("  %-40s %3d issues, %2d open" % (name, total, open_count))


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--no-assignee", action="store_true", help="leave the Assignee column empty")
    parser.add_argument("--check", action="store_true", help="validate the CSV on disk, write nothing")
    parser.add_argument("--out", default=str(OUT))
    args = parser.parse_args()

    src = read_sources()
    missing = [label for label, value in (
        ("FR-01…FR-18", src["fr"]), ("§9 traceability", src["fr_trace"]),
        ("NFR-01…NFR-13", src["nfr"]), ("UR-01…UR-08", src["ur"]), ("TC rows", src["tc"]),
        ("M1…M9", src["module"]), ("team roles", src["roles"]), ("test reports", src["tr"]),
        ("Phase 1 sheet", src["sheet"][1]), ("Phase 2 sheet", src["sheet"][2]),
        ("course rules", src["rules"])) if not value]
    if missing:
        raise SystemExit("could not read %s from docs/" % ", ".join(missing))
    for fr in STORIES:
        if fr[0] not in src["fr"]:
            raise SystemExit("%s is not in docs/SRS.md §4" % fr[0])

    if args.check:
        with open(args.out, encoding="utf-8", newline="") as handle:
            rows = list(csv.DictReader(handle))
        problems = validate(rows)
        report(rows)
        print("check: %d rows, %d problem%s" % (len(rows), len(problems), "" if len(problems) == 1 else "s"))
        for problem in problems:
            print("   " + problem)
        raise SystemExit(1 if problems else 0)

    rows = build(src, assignee=not args.no_assignee).write(Path(args.out))
    problems = validate(rows)
    if problems:
        raise SystemExit("refusing to ship a broken backlog:\n   " + "\n   ".join(problems))
    print("wrote %s" % args.out)
    report(rows)


if __name__ == "__main__":
    main()
