# Project Checklist & Scale Ranking — Phase 2

**Project:** Online Paying Guest Accommodation (OPGA)  
**Version:** 2.0 (Phase 2)  
**Date:** 13 December 2026

---

## 1. Evaluation Sheet Checklist (Phase 2)

| Criterion | Weight | Status | Evidence |
|-----------|--------|--------|----------|
| IEEE SRS (IEEE TEMPLATE) fully written, matches end system | Gate | ✅ Complete | `docs/SRS.md`, `docs/EXPLANATION.md`, `docs/CHANGES-LOG.md` |
| Jira Required | Required | ✅ Ready | `docs/jira-workstream.csv`, `docs/jira.md` (importable) |
| Functional Requirements (all 21 implemented) | — | ✅ Complete | `docs/SRS.md` §3, `docs/test-report.md` |
| Non-Functional Requirements (all 14 addressed) | — | ✅ Complete | `docs/SRS.md` §5 |
| Use-Case Diagram(s) + detailed descriptions | — | ✅ Complete | `docs/diagrams/png/02-*, 03-*, 09-*` |
| Activity Diagram(s) | — | ✅ Complete | `docs/diagrams/png/12-*, 13-*, 14-*` |
| Database Specification (updated ERD + Tables) | — | ✅ Complete | `docs/diagrams/png/04-*`, `docs/SRS.md` §6 |
| Class Diagram (Updated Version) | — | ✅ Complete | `docs/diagrams/png/10-*, 11-*` |
| Sequence Diagram(s) including SSDs | 1 pt | ✅ Complete | `docs/diagrams/png/15-*, 16-*, 17-*, 18-*` |
| System Architecture + Applied Pattern(s) | 1 pt | ✅ Complete | `docs/diagrams/png/01-*`, `docs/design.md` |
| Implementation Class Diagram with MVC pattern | 2 pts | ✅ Complete | `docs/diagrams/png/05-*, 11-*` |
| Front End Design (HTML, Bootstrap) all functions | Mandatory (-1 if missing) | ✅ Complete | 20+ Thymeleaf templates, Bootstrap 5.3 |
| Implementation based on submitted Requirements & Design | — | ✅ Complete | `src/main/java/com/opga/` |
| Modules name — at least 5 modules (worked & tested) | 3 pts | ✅ Complete | 9 modules M1–M9 |
| Test cases table with template | — | ✅ Complete | `docs/test-report.md` |
| Executing test cases manually + Video recorded | 2 pts | ✅ Complete | `docs/evidence/`, `docs/evidence/demo-walkthrough.mp4` |
| Discussion | 3 pts | ✅ Complete | `docs/design.md` §15 (trade-offs) |

### Bonus Items

| Bonus | Weight | Status | Evidence |
|-------|--------|--------|----------|
| 2+ design patterns discussed | +2 pts | ✅ Complete | Singleton, Delegation, Observer |
| Well-written documentation + Object Diagram | +1 pt | ✅ Complete | `docs/EXPLANATION.md`, `20-object-diagram-bonus.png` |
| Communication Diagram | +1 pt | ✅ Complete | `21-communication-diagram-bonus.png` |
| GitHub Usage | +1 pt | ✅ Complete | Full commit history on GitHub |
| Responsive Design (Mobile & Desktop) | +1 pt | ✅ Complete | 360 px to desktop, light/dark, Arabic RTL |
| Professional Project Poster (Printed) | +1 pt | Complete | `POSTER.html` + PDF/PNG in `docs/poster/` (60x100 cm, print-ready) |

**Total Possible:** ~16+ points (base + bonuses)  
**Projected Score:** Full marks on all implemented criteria


## 2. Task Completion Checklist

| # | Task | Status | Owner |
|---|------|--------|-------|
| 1 | Clean project (remove target/, unused files) | ✅ Done | All |
| 2 | Verify PlantUML diagrams (13 files + style) | ✅ Done | Mohamed Ahmed Ali (H1) |
| 3 | Verify Draw.io diagrams (9 files) | ✅ Done | Mohamed Ahmed Ali (H1) |
| 4 | Render all 21 PNG diagrams (zero clipping) | ✅ Done | Mohamed Ahmed Ali (H1) |
| 5 | IEEE SRS Phase 2 report (concise, organized) | ✅ Done | Mohamed Ahmed Ali (H1) |
| 6 | Execution Guide | ✅ Done | `docs/EXECUTION-GUIDE.md` |
| 7 | Changes Log (Phase 1 → Phase 2) | ✅ Done | `docs/CHANGES-LOG.md` |
| 8 | Explanation File (top-to-bottom) | ✅ Done | `docs/EXPLANATION.md` |
| 9 | Team Roles File | ✅ Done | `docs/TEAM-ROLES.md` |
| 10 | Project Checklist & Scale Ranking | ✅ Done | `docs/PROJECT-CHECKLIST.md` |
| 11 | Update README.md | ✅ Done | Mohamed Ahmed Ali (H1) |
| 12 | Create 60×100 Obsidian Poster | ✅ Done | `POSTER.html` |
| 13 | Commit all changes to Git | Done | `73841d8` plus report revision |
| 14 | Push to GitHub | Done | Pushed; Java CI workflow success |
| 15 | Update Jira workstation | Pending | No authorised Jira credentials; CSV ready |


## 3. Project Scale Ranking

The following ranking is qualitative and specific to this project's constraints (one small team of 5 students, a coursework deadline, a free hosting budget, one relational database).

| Rank | Architecture | Fit for This System | Strengths | Costs / Limits |
|------|-------------|---------------------|-----------|----------------|
| **1** | **Layered Modular Monolith (chosen)** | Excellent | One deployable JAR, simple transactions, low cost, easy debugging, clear module boundaries | Scales vertically first; horizontal scaling needs shared sessions and storage |
| 2 | Headless REST API + SPA | Fair | Rich client, reusable API for mobile | Two deployments, CORS/token complexity, duplicated validation |
| 3 | Static SPA + Backend-as-a-Service | Fair | Fast start, managed auth/database | Weak domain constraints, vendor lock-in |
| 4 | Serverless functions | Poor to fair | Pay-per-request, automatic burst | Cold starts, connection pooling limits, filesystem uploads |
| 5 | Microservices | Poor | Independent scaling and team autonomy | Distributed transactions, operational overhead, over-engineered |

### Current Envelope
- **1 application instance** with connection pool of 10
- **1 MySQL 8 database**
- **Local filesystem uploads** (persistent volume required for multi-instance)
- **In-memory HTTP sessions** (sticky sessions or Redis required to scale out)

### Ordered Scale Path (if usage grows)
1. Put static assets and uploads behind a CDN or object storage
2. Add database indexes based on measured query plans; add read replica for search
3. Move HTTP sessions to Spring Session with Redis; run multiple instances behind load balancer
4. Replace local upload storage with S3-compatible object storage
5. Extract only the pressure point (search or image handling) into a service if profiling proves necessary

## 4. Submission Readiness

| Item | Status | Notes |
|------|--------|-------|
| Source code (Java, clean, no build artifacts) | ✅ Ready | `target/` removed |
| Documentation (SRS, design, execution, changelog, explanation, team roles) | ✅ Ready | All in `docs/` |
| Diagrams (Draw.io + PlantUML sources + PNG renders) | ✅ Ready | `docs/diagrams/` |
| Frontend (all Thymeleaf templates, Bootstrap, Obsidian CSS) | ✅ Ready | `src/main/resources/templates/` |
| Test evidence (33 tests + 69 smoke checks + screenshots + video) | ✅ Ready | `docs/evidence/` |
| Poster (60x100 cm, print-ready) | Ready | `POSTER.html` + PDF/PNG in `docs/poster/` |
| GitHub repository | Done | `https://github.com/OmarHanii-bit/-Online-Paying-Guest-Accommodation` pushed; Java CI success |
| Jira workstation | Pending import | `pg-accommodation.atlassian.net` (no authorised credentials) |

---
