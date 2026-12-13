# Explanation — Online Paying Guest Accommodation (Phase 2)

**Project:** Online Paying Guest Accommodation (OPGA)  
**Version:** 2.0 (Phase 2)  
**Date:** 13 December 2026

This document explains the project from top to bottom: what it is, how it is built, the Jira traceability strategy, the design and architecture patterns, and how every piece fits together.

---

## 1. Project Overview

The **Online Paying Guest Accommodation (OPGA)** platform helps students and workers find longer-term rooms (paying-guest style accommodation). It supports three actor types:

- **Visitor / Seeker** — browses listings, searches, views details, registers, logs in.
- **Registered User / Owner** — publishes and manages listings, expresses interest, rates, saves searches.
- **Administrator** — moderates users and listings, views platform counts.

The system is a **server-rendered web application** (not a SPA). Every interaction is an HTTP request handled by Spring MVC controllers, with Thymeleaf rendering HTML. No public REST API or native mobile app is in scope.

## 2. System Architecture (Three Patterns Combined)

Phase 2 applies three architectural patterns simultaneously:

### 2.1 Client-Server

Thin clients (desktop/mobile browsers with Bootstrap 5 UI) send HTTP/HTTPS requests to a central Java application server (embedded Tomcat). The server enforces authentication, CSRF validation, role/ownership checks, and contact-disclosure gates before returning views.

**Benefit:** Single source of truth prevents stale client copies and unauthorized contact access.  
**Trade-off:** Central server load.

### 2.2 Data-Centred (Repository)

All functional modules (Accounts, Listings, Search, Interests, Ratings, Admin, Settings) read and write a **single shared MySQL 8 database** (`pg_accommodation`) via parameterized JDBC/JPA queries rather than isolated local stores.

**Benefit:** Immediate consistency across seeker search, owner status edits, and admin counts.  
**Trade-off:** DB single point of failure.

### 2.3 MVC (Model-View-Controller)

- **Controllers** — route requests, validate input, enforce `requireLogin()` / `requireAdmin()`, invoke models/services.
- **Models / DAOs** — encapsulate domain rules and JDBC/JPA persistence; enforce contact-privacy gate (`canSeeContact`).
- **Views** — Thymeleaf + Bootstrap 5.3 templates with Obsidian Black dark/light theme and Arabic RTL.

**Benefit:** UI/theme/language changes do not alter business rules or SQL logic.  
**Trade-off:** Extra class wiring.

## 3. Applied Object-Oriented Design Patterns (3 Patterns)

### 3.1 Singleton (Creational)

`AppConfig` and `DatabaseConnection` guarantee exactly one shared instance with a global access point (private constructor, static holder, `getInstance()`). `AppConfig` holds application constants (supported currencies EGP/EUR/USD, room types, 5 MB / 5-photo limits, 6 locales). `DatabaseConnection` manages JDBC connections.

### 3.2 Delegation (Structural)

Uses composition (has-a) instead of inheritance. A delegator forwards specialized tasks to a swappable interface delegate at runtime:
- `MapLinkService` delegates to `MapProviderDelegate` (`GoogleMapsDelegate`, `AppleMapsDelegate`) for address deep-link generation.
- `NotificationService` delegates to `NotificationChannel` (`IntentNotificationChannel`) for intent-based notifications (stored now, SMTP/push ready later).

### 3.3 Observer (Behavioral)

Decouples listing state transitions (new interest, status change, rating submission) from dependent reactions:
- `ListingSubject` notifies `ListingObserver` implementations: `InterestNotificationObserver`, `AuditLogObserver`, `ListingMetricsObserver`.
- Used for refreshing owner interest counts, updating admin dashboard counters, and writing audit logs.


## 4. Jira Traceability Strategy

The project maintains an **offline, importable Jira workstream** in [`docs/jira-workstream.csv`](docs/jira-workstream.csv) and [`docs/jira.md`](docs/jira.md):

- **10 Epics** (OPGA-E1 through OPGA-E10) covering platform foundation, accounts, listings, interest/ratings, owner workspace, administration, personalisation, UI, migration, and verification.
- **30 Stories/Tasks** mapped to every functional requirement (FR-01 through FR-21).
- Each story has `Requirements`, `Verification`, and `Evidence` columns pointing to test classes, document sections, or verification activities.
- The CSV is importable via Jira Cloud's **Issues → Import issues from CSV** workflow.
- Real Jira keys are not claimed; local identifiers (`OPGA-101`, etc.) are proposed and should be replaced after import.

### Remote Jira Workstation

The team's Jira board is at:
`https://pg-accommodation.atlassian.net/jira/software/c/projects/OPGA/list`

Assignees (5 team members) should be mapped to the 5 student accounts when importing into Jira.

## 5. Package Structure (MVC + Patterns)

| Package | Layer | Key Classes |
|---------|-------|-------------|
| `com.opga.config` | Infrastructure | `AppConfig` (Singleton), `SecurityConfig`, `WebConfig` |
| `com.opga.domain` | Domain / Models | `User`, `Listing`, `Interest`, `ListingRating`, `SavedSearch`, `UserPreference`, enums + converters |
| `com.opga.repository` | Infrastructure | Spring Data JPA repositories + `ListingSpecifications` |
| `com.opga.service` | Application / Patterns | `UserService`, `ListingService`, `AdminService`, `NotificationService` (Delegation), `MapLinkService` (Delegation) |
| `com.opga.service.observer` | Observer Pattern | `ListingObserver`, `ListingSubject`, `ListingEvent`, `AuditLogObserver`, `InterestNotificationObserver`, `ListingMetricsObserver` |
| `com.opga.web` | MVC Controllers | `AuthController`, `ListingController`, `OwnerController`, `AdminController`, `SettingsController`, `LanguageController`, `HomeController` |
| `com.opga.web.form` | View Models / DTOs | `RegisterForm`, `ListingForm`, `ProfileForm`, `PasswordForm`, `RatingForm`, `SearchForm`, `SavedSearchForm`, `SettingsForm` |
| `com.opga.web.view` | View Models | `ListingCard`, `ListingDetailView`, `OwnerListingRow`, `InterestView`, `RatingSummary` |
| `com.opga.i18n` | Localisation | `JsonMessageSource`, `MessageService`, `AppLocaleResolver` |
| `com.opga.security` | Security | `AppUserPrincipal`, `AppUserDetailsService`, `AccountStatusFilter` |


## 6. Database Schema (7 Tables)

| Table | Primary Key | Key Foreign Keys | Integrity Rules |
|-------|-------------|------------------|-----------------|
| `users` | `id` | — | UNIQUE(email); role ∈ {USER, ADMIN}; status ∈ {ACTIVE, BLOCKED} |
| `listings` | `id` | `owner_id` → `users.id` | ON DELETE CASCADE; price > 0; currency ∈ {EGP, EUR, USD}; room_type ∈ {PRIVATE, SHARED, STUDIO}; status ∈ {AVAILABLE, RESERVED, RENTED, REMOVED} |
| `listing_photos` | `id` | `listing_id` → `listings.id` | ON DELETE CASCADE; max 5 per listing (service-layer enforced) |
| `interests` | `id` | `listing_id`, `user_id` | UNIQUE(listing_id, user_id); both FKs ON DELETE CASCADE |
| `listing_ratings` | `id` | `listing_id`, `user_id` (nullable) | UNIQUE(listing_id, user_id); CHECK(score BETWEEN 1 AND 5); cascade delete |
| `user_preferences` | `user_id` (PK, FK) | `user_id` → `users.id` | Identifying 1:0..1; theme ∈ {light, dark}; ON DELETE CASCADE |
| `saved_searches` | `id` | `user_id` → `users.id` | UNIQUE(user_id, label); CHECK on room_type & currency; cascade delete |

Composite index `idx_listings_search(status, area, room_type, currency, price)` supports public search.

## 7. Implemented Modules (9 — Exceeds 5-Module Minimum)

| ID | Module | FR Trace |
|----|--------|----------|
| M1 | Authentication & Account | FR-01–FR-05, UC-01–UC-05 |
| M2 | Listing Management | FR-06–FR-09, UC-06–UC-09 |
| M3 | Search & Discovery | FR-10, UC-03–UC-04 |
| M4 | Interest & Contact Disclosure | FR-12, UC-05, UC-08 |
| M5 | Community & Demo Ratings | FR-13, UC-07, UC-04 |
| M6 | Administration & Moderation | FR-15–FR-17, UC-09, UC-14–UC-15 |
| M7 | Core Infrastructure & Security | NFR-01–NFR-05, NFR-10–NFR-11 |
| M8 | Database & Migration | NFR-09, NFR-12 |
| M9 | Settings, Saved-Search & Language | FR-18–FR-20, NFR-13, UC-11–UC-12 |

## 8. Front End Design

- **HTML5 + Bootstrap 5.3.3** (vendored locally for offline use)
- **Obsidian Black** design system: `#0B0D12` background, `#151820` cards, `#2A2F3A` borders, `#E8EAF0` text, `#B8A4FF` accent
- **Responsive:** 360 px to desktop, mobile-first navigation
- **Dark/Light theme:** user-selectable, persisted in preferences
- **6 languages:** English, Arabic (RTL), French, Italian, German, Spanish
- **No-JavaScript fallback:** core flows work without JS; progressive enhancement for menus, language selector, confirmations
- **Security:** CSP headers, XSS escaping, CSRF tokens on all forms

## 9. Test Strategy

| Layer | Tool | Coverage |
|-------|------|----------|
| Unit | JUnit 5 | `I18nTest`, `DesignPatternsTest`, service tests |
| Integration | Spring Boot Test + H2 | `ListingServiceTest`, `SavedSearchAndAdminServiceTest`, `StorageServiceTest` |
| HTTP flows | MockMvc | `WebFlowTest`, `ListingPhotoUploadTest` |
| Manual smoke | Browser + scripts | 69 checks against clean MariaDB |

**Result:** 30 automated tests, 0 failures; 69 HTTP smoke checks, 0 failures.

## 10. Bonus Deliverables

| Bonus | Implementation |
|-------|---------------|
| 2+ design patterns | Singleton, Delegation, Observer (documented + implemented + tested) |
| Object Diagram | Runtime snapshot during interest disclosure (`20-object-diagram-bonus.png`) |
| Communication Diagram | Express interest + observer dispatch (`21-communication-diagram-bonus.png`) |
| GitHub usage | Full commit history on GitHub |
| Responsive design | Mobile + desktop, light + dark, Arabic RTL |
| Project poster | 60×100 cm print-ready obsidian poster |


## 11. How Everything Fits Together (Top to Bottom)

1. **Browser** sends HTTP request (GET/POST with CSRF token).
2. **Spring Security filter chain** authenticates, validates CSRF, checks account status.
3. **DispatcherServlet** routes to a Controller based on URL.
4. **Controller** binds form data, runs Bean Validation, calls a Service.
5. **Service** applies business rules inside `@Transactional`, uses Repository for persistence.
6. **Repository** (Spring Data JPA) executes parameterized SQL against MySQL 8.
7. **Flyway** manages schema migrations at startup (`ddl-auto=none`).
8. **Observer** (`ListingSubject`) fires on listing changes → notifies audit, notification, metrics observers.
9. **Delegation** (`MapLinkService`, `NotificationService`) swaps providers at runtime.
10. **View** (Thymeleaf + Bootstrap) renders HTML with Obsidian Black theme, RTL support, escaped user content.
11. **Response** returns to browser with CSP/security headers.

---
