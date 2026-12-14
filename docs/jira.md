# Jira Workstream and Traceability

| Item | Value |
| --- | --- |
| Date | 14 December 2026 |
| Remote Jira site | Not connected, not inspected, not modified |
| Remote GitHub updates | Repository pushed; Java CI workflow completed successfully |
| Remote Jira updates | None performed |
| Local artifact | [`jira-workstream.csv`](jira-workstream.csv) |
| Proposed issues | 10 epics + 30 stories/tasks = 40 |

## 1. Honest status statement

No authorised Jira connection, API token or export was available in this environment. Therefore:

- no Jira issue was created, edited, transitioned or commented on remotely;
- no remote Jira key, sprint, board or status is claimed;
- the keys in the CSV (`OPGA-E1`, `OPGA-101`, ...) are **proposed local identifiers**, not remote keys;
- the `Status` column describes the **local implementation state**, not a remote Jira workflow state;
- the evidence links point to files in this repository and to recorded local test output.

The CSV is an importable workstream, not a claim that Jira has been updated.

## 2. Workstream structure

| Epic | Scope | Requirements |
| --- | --- | --- |
| OPGA-E1 | Java platform foundation | NFR-09, NFR-10 |
| OPGA-E2 | Accounts, authentication and profiles | FR-01–FR-05 |
| OPGA-E3 | Listings, photos and discovery | FR-06–FR-11 |
| OPGA-E4 | Interest, contact disclosure and ratings | FR-12–FR-13 |
| OPGA-E5 | Owner workspace | FR-14 |
| OPGA-E6 | Administration and moderation | FR-15–FR-17 |
| OPGA-E7 | Personalisation, themes and localisation | FR-18–FR-20 |
| OPGA-E8 | Obsidian Black UI and accessibility | NFR-08 |
| OPGA-E9 | PHP migration, cleanup and documentation | Migration scope |
| OPGA-E10 | Verification, packaging and deployment readiness | NFR-06–NFR-14 |

Every functional requirement from [`SRS.md`](SRS.md) appears in at least one story's `Requirements`
column. Every story has an `Evidence` entry pointing to a test class, document section or exact
verification activity.

## 3. How to import

1. Review the CSV with the project owner; adjust assignees, story points and sprint names first.
2. In Jira Cloud, open **Issues → Import issues from CSV**.
3. Import the epic rows first. Map `Issue Type` to Epic and `Epic Name` to the Epic Name field.
4. Import the story rows. Map `Epic Link` to the Epic Link field and `Issue Type` to Story or Task.
5. Map `Status` only if the target workflow has matching statuses (`To Do`, `In Progress`, `Done`).
   Otherwise import everything as `To Do` and transition explicitly after review.
6. Map `Components`, `Labels` and `Priority` to the corresponding Jira fields. `Requirements`,
   `Verification` and `Evidence` can become custom fields or remain in the description.
7. Jira will assign real keys. Update the local references if you want the two systems to stay linked.
8. Do not mark an item Done in Jira solely because this CSV says Done locally. Confirm the evidence in
   the target environment and record who verified it.

## 4. Traceability matrix

| Requirement group | Stories | Automated evidence | Smoke evidence |
| --- | --- | --- | --- |
| FR-01–FR-05 | OPGA-201, 202, 203 | `WebFlowTest`, `UserService`, `I18nTest` (messages) | Registration, duplicate e-mail, login/logout, blocked login, profile, password change |
| FR-06–FR-11 | OPGA-301, 302, 303, 304 | `ListingServiceTest`, `ListingPhotoUploadTest` | Owner create/edit/status/delete, search filters, detail, styled 404 |
| FR-12–FR-13 | OPGA-401, 402 | `ListingServiceTest` | Interest idempotency, contact disclosure, rating create/update, DB checks |
| FR-14 | OPGA-501, 502 | `ListingServiceTest` (owner rows/interests) | Owner workspace, interested-seeker list, ownership denial |
| FR-15–FR-17 | OPGA-601, 602, 603 | `SavedSearchAndAdminServiceTest` | Block/unblock/delete user, self-block guard, remove listing, styled 403 |
| FR-18–FR-20 | OPGA-701, 702, 703 | `SavedSearchAndAdminServiceTest`, `I18nTest` | Saved search persistence/delete, theme persistence, Arabic RTL |
| FR-21 / NFR-01–05 | OPGA-103, 304, 401 | `WebFlowTest`, `StorageServiceTest` | CSRF rejection, styled 403/404, upload limits, contact gate |
| NFR-08 | OPGA-801, 802 | Template/CSS review | Responsive smoke navigation, RTL check; formal audit pending |
| NFR-09–NFR-14 | OPGA-101, 102, 1001–1004 | Build and test reports | Clean database, JAR start, Dockerfile review; deployment pending |

## 5. Evidence locations

- [`test-report.md`](test-report.md) - actual 33-test and 69-check results.
- [`evidence/`](evidence/) — raw command output.
- [`migration-report.md`](migration-report.md) — PHP removal and parity mapping.
- [`SRS.md`](SRS.md) and [`design.md`](design.md) — requirement and architecture references.
- [`deployment.md`](deployment.md) — hosting evaluation and deployment steps.

## 6. Remaining remote actions

These require authorization and cannot be completed honestly from this environment:

- create the Jira project/epics/stories and record real keys;
- assign owners, estimates and sprints;
- link commits and pull requests to Jira issues;
- push the Java-only repository and run GitHub Actions remotely;
- provision a public deployment and record its URL.
