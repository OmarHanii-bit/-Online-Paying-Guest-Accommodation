# Submission checklist — Project 15, Online Paying Guest Accommodation

Checked against the Phase 1 sheet, the Phase 2 sheet and the *Instructions to Students*, as of
2026-10-31 (re-checked for the Settings feature, the six-language UI and the setup diagnostics).
Status is based on what is actually in this repository, not on intention.

Legend — ✅ complete · 🟡 exists but needs finishing or re-placing · ❌ missing · 🔵 oral, not a file

**Score at risk right now:** the two Discussion lines are worth 3 + 3, and every written line is
already covered except the ones in [Blockers](#blockers-in-priority-order). The single largest
structural gap is that the sheets ask for the SRS in an **IEEE template** and this repo holds
Markdown only.

---

## Phase 1 sheet

| # | Sheet item | Pts | Status | Where the content is | Gap / action |
| --- | --- | ---: | --- | --- | --- |
| 1 | SRS (IEEE template) — Functional Requirements | 1 | 🟡 | [SRS.md §4](SRS.md) — FR-01…FR-17 | Content is complete and FR-01…FR-10 match the brief's IDs one-for-one; FR-11/12 are labelled extensions (ratings); FR-13…FR-17 cover the Settings feature (appearance, notification switches, saved searches, map links, inbox count). **Must be re-emitted in the IEEE template.** |
| 2 | Non-Functional Requirements | 1 | 🟡 | [SRS.md §5](SRS.md) — NFR-01…NFR-12 | Covers all six quality areas named in the brief, split into 12 testable statements. Same template gap. |
| 3 | Use-case diagrams + detailed descriptions | 1 | ✅ | [design.md §1](design.md) + `docs/use-case-diagram.puml`; UC-01…UC-12 fully-dressed in [SRS.md §4](SRS.md) | Rendered `png`/`svg` + editable `drawio` in [diagrams/](diagrams/README.md). |
| 4 | Activity diagrams | 1 | ✅ | [design.md §2.1–§2.6](design.md) | 6 diagrams, incl. branch, loop and a swimlane view. |
| 5 | Database specification (ERD, tables) | 1 | ✅ | [design.md §4.1–§4.2](design.md), [§5](design.md); `database/schema.sql` | Crow's-foot ER + logical relationship model R-1…R-7 + column-by-column spec; 7 tables incl. `user_preferences` and `saved_searches`. |
| 6 | Sequence diagrams incl. SSDs | 1 | ✅ | [design.md §3.1–§3.9](design.md) | 4 SSDs, 2 detailed sequences, 1 combined-fragment coverage page (`alt`/`opt`/`loop`/`par`/`break`/`critical`/`group`/`ref`). |
| 7 | Class diagram | 1 | ✅ | [design.md §6](design.md) | Domain/conceptual view with the notation legend. |
| 8 | Discussion | 3 | 🔵 | — | See [Discussion prep](#discussion-prep-both-phases). |

## Phase 2 sheet

| # | Sheet item | Pts | Status | Where the content is | Gap / action |
| --- | --- | ---: | --- | --- | --- |
| 1 | SRS re-graded (FR, NFR, use cases, activity, updated ERD, architecture + patterns, updated SSDs, updated class diagram) | re-grade | 🟡 | as Phase 1, plus [design.md §10](design.md) | Each item was re-checked against the delivered code; the deviation register D-1…D-11 in §10.8 is the honest "what differs from the design" answer. |
| 2 | System architecture incl. applied architectural patterns | — | ✅ | [design.md §10](design.md) | Front Controller, MVC, Page Controller, Two-Step View/partials, Singleton, DAO/Record Gateway, PRG + flash, and the fail-visible error handler (Diagnostics + setup page + doctor) — each cited to the file that implements it, plus the patterns deliberately *not* used and why. |
| 3 | Implementation class diagram with MVC pattern | 2 | ✅ | [design.md §7](design.md) | Real classes/namespaces, the 25-value route table, associations, composition, dependency `<<use>>`/`<<create>>`. |
| 4 | Front End Design for all functions (HTML, Bootstrap) | 0 (−1 if absent) | 🟡 | [design.md §11](design.md) | Written for every function, all 14 screens S-01…S-14; S-14 Settings is documented card by card (settings form, Saved searches, Inbox, Language, Plan), incl. the saved-search form and the Google/Apple map links on S-01 and the map links under the address on S-02, and the navbar language picker in the shared chrome row; **must appear inside the submitted report**, not only in the repo, or it reads as unsubmitted. |
| 5 | Implementation based on submitted requirements & design — module names | 3 (1/module) | ✅ | code + [design.md §12.1](design.md) | M1…M9 named in [README.md](../README.md); each traced FR → UC → module → code → TC. Delivered capabilities: search with currency/price/room-type filters, listing CRUD with photos and status, interest + contact disclosure, community/demo ratings, administration, and the Settings feature (per-account dark appearance on every page, notification switches, save/re-open/remove searches, inbox interest count, map links). |
| 6 | Test cases table with template | 2 | ✅ | [design.md §13](design.md) — 40 rows (TC-01…TC-38, with TC-05A/TC-06A split) | All 40 executed and recorded; TC-28…TC-33 (Settings, theming, saved searches) are in `TR-10`, TC-34…TC-36 (language) in `TR-11`, TC-37/TC-38 (named-cause setup page, doctor exit codes) in `TR-12`. Still confirm the column set matches the course template. |
| 7 | Video of executing the test cases manually | 1 | ✅ | [demo/](demo/README.md) | Two WebM recordings of the real browser run (`01-guard-tests-desktop.webm` now runs the guard cases then the Settings cases, 73 s), 21 full-page stills, machine-readable verdicts and the script that produced them. |
| 8 | Discussion | 3 | 🔵 | — | See [Discussion prep](#discussion-prep-both-phases). |
| 9 | Bonus — extra object & communication diagrams | 1 | ✅ | [design.md §8](design.md), [§9](design.md) | Both rendered in all three formats. |
| 10 | Bonus — design patterns | 1 | ✅ | [design.md §10.7](design.md) | Applied *and* rejected patterns with reasons. |
| 11 | Bonus — all modules implementation | 2 | ✅ | `app/`, `public/index.php` | 9 modules, 25 routed actions, 5 controllers, 4 models, 14 screens. |
| 12 | Bonus — all modules testing | 2 | ✅ | [design.md §14](design.md) TR-01…TR-12 | Every module has an executed row; `TR-09` covers the six guard cases, `TR-10` the six Settings/saved-search cases (both on video), `TR-11` the language switch end to end and `TR-12` the setup-diagnostics page and CLI. |

## Instructions to students — compliance

| Requirement | Status | Note |
| --- | --- | --- |
| Group of 3–5, members approved by the TA | ❓ | Only you can confirm registration was completed. |
| **Role of each member stated in each report** | 🟡 | Tables exist in [SRS.md §11](SRS.md) and [design.md §12.2](design.md) but still say *Student A…E*. Replace with registered names + roll numbers. |
| Week 5 report, 200–500 words: idea, functionalities, similar applications, development platform | ✅ | [project-overview.md](project-overview.md) is **378 words** under the four required sub-headings. |
| Object-oriented PHP 8 | ✅ | `declare(strict_types=1)`, `final` classes, namespaces, typed properties. |
| Applying design/architectural patterns | ✅ | §10.7. |
| Testing | ✅ | 40 of 40 case rows executed and recorded; the browser-run subset is captured on video in [demo/](demo/README.md). |
| UML diagrams (draw.io / StarUML) | ✅ | `.drawio` editable pages **and** PlantUML sources + SVG/PNG. |
| Git / GitHub version control | ❌ | **No commit and no remote yet.** `git status` shows the Settings and language code (`SettingsController.php`, `LanguageController.php`, `app/Lang/`, `app/Views/settings/`, `app/Views/partials/map-links.php`, `app/Models/Preference.php`, `app/Models/SavedSearch.php`, migration 006), the diagnostics layer (`app/Core/Diagnostics.php`, `partials/setup-error.php`, `tools/doctor.php`) and screenshots 16–21 as **untracked**, and most staged paths modified again since staging — commit history is the evidence of individual contribution. |
| Own work only (plagiarism fails the course) | ✅ | Diagrams generated from this project's own `design.md`; code written against the audited implementation. Keep third-party code out. |

---

## Blockers, in priority order

1. **IEEE-template export.** The sheets name the template twice; Markdown satisfies the content
   but not the format. Either download the official Word/LaTeX template from
   [template-selector.ieee.org](https://template-selector.ieee.org/) and fill it, or generate an
   editable draft from these files. Nothing else in the checklist moves until the report format is
   decided, because items 4 and 6 have to land *inside* that document.
2. **Member names and roles** in both tables (5 minutes, unblocks the "role of each member" rule).
3. **Commit and push** to a private GitHub repo (identity + repo creation are yours to do) — the
   Settings/language/diagnostics files listed above are not even staged yet, and the 8.8 MB of WebM
   is well under GitHub's limit.
4. **A URL the teammates and supervisor can open** (asked for; not a sheet item). You chose a hosted
   URL over "install XAMPP yourself", and that is the only route here that needs no PHP or MySQL on
   their machine — but it needs a host account, which only you can create. The repo already documents
   the no-install alternatives (`php -S 0.0.0.0:8000` on one Wi-Fi, a `cloudflared` tunnel for the
   demo recording, Apache under XAMPP at `/pg`) in
   [../README.md](../README.md#share-the-project-with-your-team). Whichever host you pick, publish
   `pg_accommodation_demo` — never `pg_accommodation`, which holds your real account and contact
   details.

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
host) so a teammate or the supervisor can be given instructions without a live call.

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
