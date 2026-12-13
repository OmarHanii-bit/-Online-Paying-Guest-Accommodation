# Team Roles — Online Paying Guest Accommodation (Phase 2)

**Project:** Online Paying Guest Accommodation (OPGA)  
**Version:** 2.0 (Phase 2)  
**Date:** 13 December 2026

All 5 team members have assigned responsibilities and individual GitHub commits. Jira issues should be assigned to each member when importing the workstream CSV.

---

## Team Member Roster

| # | Student Name | Student ID | Role | Primary Responsibilities | Jira Assignee |
|---|-------------|------------|------|-------------------------|---------------|
| 1 | Omar Hani Mohamed | 692400470 | Team Lead / Backend Architect | Overall coordination, Spring Boot architecture, MVC controllers, Security (CSRF, auth, account status), GitHub repo management, Jira traceability | Omar Hani Mohamed (F1) |
| 2 | Haneen Hany | 692400805 | Frontend Lead | Thymeleaf templates, Obsidian Black CSS, Bootstrap 5.3, Responsive design, Dark/Light theme, Arabic RTL, 6-language localisation | Haneen Hany (H2) |
| 3 | Khaled Shreef Abobakr | 692400266 | Database & Data Layer Lead | MySQL 8 schema, Flyway migrations, 7-table ERD, JPA entities/repositories, composite indexes, cascade constraints | Khaled Shreef Abobakr (F4) |
| 4 | Mohamed Yehya | 692501131 | Design Patterns & Testing Lead | Singleton, Delegation, Observer pattern implementation, JUnit 5 tests, MockMvc HTTP flows, test cases table, test report | Mohamed Yehya (F1) |
| 5 | Mohamed Ahmed Ali | 692400656 | Documentation & DevOps Lead | IEEE SRS Phase 2 report, Draw.io/PlantUML diagrams, execution guide, changelog, explanation, README, poster, deployment, evidence collection | Mohamed Ahmed Ali (H1) |

---

## Role Detail

### Omar Hani Mohamed (F1) — Team Lead / Backend Architect
- Project coordination and weekly sync
- Spring Boot application structure and configuration
- `AuthController`, `ListingController`, `OwnerController`, `AdminController`, `SettingsController`, `LanguageController`
- Spring Security configuration: `SecurityConfig`, `AccountStatusFilter`, `AppUserPrincipal`, `AppUserDetailsService`
- CSRF protection on all state-changing endpoints
- GitHub repository: branch management, commits, .gitignore
- Jira workstream CSV creation and import coordination

### Haneen Hany (H2) — Frontend Lead
- Thymeleaf template engine setup and all 20+ HTML views
- `obsidian.css` custom design system (dark/light themes)
- Bootstrap 5.3.3 vendored locally (CSS + RTL variant)
- Responsive layout from 360 px mobile to desktop
- Arabic RTL support (`dir="rtl"`, Noto Sans Arabic)
- 6-language localisation UI (language switcher, cookie persistence)
- Theme switcher (dark/light) with persistence
- Styled error pages (400, 403, 404, 500)

### Khaled Shreef Abobakr (692400266) — Database & Data Layer Lead
- MySQL 8 database design: 7 tables with PK/FK constraints
- Flyway baseline migration `V1__baseline_schema.sql`
- JPA entities: `User`, `Listing`, `ListingPhoto`, `Interest`, `ListingRating`, `UserPreference`, `SavedSearch`
- Enum converters for lowercase database storage
- Composite index `idx_listings_search(status, area, room_type, currency, price)`
- `ListingSpecifications` for search predicate composition
- ON DELETE CASCADE rules and CHECK constraints

### Mohamed Yehya (692501131) — Design Patterns & Testing Lead
- Singleton pattern: `AppConfig` (constants, limits)
- Delegation pattern: `MapLinkService` → `MapProviderDelegate` (Google/Apple Maps), `NotificationService` → `NotificationChannel`
- Observer pattern: `ListingSubject` → `InterestNotificationObserver`, `AuditLogObserver`, `ListingMetricsObserver`
- JUnit 5 test suite: `I18nTest`, `DesignPatternsTest`, `ListingServiceTest`, `SavedSearchAndAdminServiceTest`, `StorageServiceTest`, `ListingPhotoUploadTest`, `WebFlowTest`
- Test cases table with template
- `DesignPatternsTest.java` verifying all 3 patterns

### Mohamed Ahmed Ali (692400656) — Documentation & DevOps Lead
- IEEE SRS Phase 2 report (this document family)
- Draw.io diagrams (9 files) and PlantUML diagrams (13 files)
- PNG diagram renders (21 files, zero clipping)
- `EXECUTION-GUIDE.md`, `CHANGES-LOG.md`, `EXPLANATION.md`, `TEAM-ROLES.md`
- `README.md` updates
- Print-ready 60×100 cm Obsidian poster (`POSTER.html`)
- Evidence collection: screenshots, smoke test logs, demo video
- Deployment documentation (`docs/deployment.md`)

---

## Module-to-Member Mapping

| Module | Module Name | Lead Member |
|--------|-------------|-------------|
| M1 | Authentication & Account | Omar Hani Mohamed (F1) |
| M2 | Listing Management | Omar Hani Mohamed (F1) |
| M3 | Search & Discovery | Khaled Shreef Abobakr (F4) |
| M4 | Interest & Contact Disclosure | Omar Hani Mohamed (F1) |
| M5 | Community & Demo Ratings | Mohamed Yehya (F1) |
| M6 | Administration & Moderation | Omar Hani Mohamed (F1) |
| M7 | Core Infrastructure & Security | Omar Hani Mohamed (F1) |
| M8 | Database & Migration | Khaled Shreef Abobakr (F4) |
| M9 | Settings, Saved-Search & Language | Haneen Hany (H2) |

## Cross-Cutting Responsibilities

| Area | Responsible Member(s) |
|------|----------------------|
| Design Patterns (Singleton, Delegation, Observer) | Mohamed Yehya (F1) |
| Diagram album (Draw.io + PlantUML) | Mohamed Ahmed Ali (H1) |
| IEEE SRS documentation | Mohamed Ahmed Ali (H1) |
| Frontend (HTML, Bootstrap, responsive) | Haneen Hany (H2) |
| Testing (automated + manual smoke) | Mohamed Yehya (F1) |
| Database schema & migrations | Khaled Shreef Abobakr (F4) |
| GitHub commits (per member) | All 5 members |
| Poster design (60×100 cm) | Mohamed Ahmed Ali (H1) |
| Jira workstream import | Omar Hani Mohamed (F1) |

---