# Changes Log — Online Paying Guest Accommodation

**Project:** Online Paying Guest Accommodation (OPGA)  
**Version:** 1.0 (Phase 1, PHP era) → 2.0 (Phase 2, Java rebuild)  
**Date:** 13 December 2026

---

## Summary

Phase 2 is a complete rebuild of the Phase 1 PHP application in **Java 21 + Spring Boot 3.5**. The PHP codebase has been removed from the working tree (its full history remains in Git). All functional requirements are preserved and re-implemented with stronger security, transactional correctness, and the Obsidian Black design system.

---

## 1. Runtime & Language

| Area | Phase 1 (PHP) | Phase 2 (Java) |
|------|--------------|----------------|
| Language | PHP 8.x | Java 21 |
| Framework | Custom PHP MVC | Spring Boot 3.5 / Spring MVC |
| Web server | Apache/Nginx + PHP-FPM | Embedded Tomcat 10.1 |
| Template engine | PHP templates | Thymeleaf 3 |
| Build tool | None | Maven 3.9+ |
| Packaging | Loose files | Executable JAR + Docker |

## 2. Database

| Area | Phase 1 | Phase 2 |
|------|---------|---------|
| Database name | `pg_accommodation` | `pg_accommodation` |
| Engine | MySQL | MySQL 8 / MariaDB 10.4+ |
| Character set | utf8mb4 | utf8mb4 |
| Schema management | Manual SQL files | Flyway versioned migrations (`V1__baseline_schema.sql`) |
| Tables | 7 | 7 (same entities, preserved column names/constraints) |
| ORM | Raw PDO/PDO-like | Spring Data JPA + Hibernate 6 (`ddl-auto=none`) |

**Tables preserved:** `users`, `listings`, `listing_photos`, `interests`, `listing_ratings`, `user_preferences`, `saved_searches`

## 3. Security Improvements

| Feature | Phase 1 | Phase 2 |
|---------|---------|---------|
| Password hashing | `$2y$` (PHP `password_hash`) | BCrypt cost 12 (Spring `BCryptPasswordEncoder`) |
| CSRF protection | Basic token | Spring Security CSRF on all state-changing POST |
| Session handling | PHP sessions | Spring Security session + `JSESSIONID` cookie |
| Account status | Basic active/blocked | `AccountStatusFilter` revalidates every request |
| Upload validation | Extension-based | Magic-byte signature (JPG/PNG/WebP) + 5 MB limit |
| XSS protection | Partial escaping | Thymeleaf auto-escaping + CSP headers |
| Access control | URL-level only | URL rules + service-level ownership checks |


## 4. Functional Requirements (All Preserved)

| ID | Phase 1 | Phase 2 | Status |
|----|---------|---------|--------|
| FR-01 | Register | Register (password ≥ 8 chars, unique email) | ✅ Implemented |
| FR-02 | Login | Login with blocked-account detection | ✅ Implemented |
| FR-03 | Logout | CSRF-protected POST logout | ✅ Implemented |
| FR-04 | Profile edit | Profile edit with email-uniqueness check | ✅ Implemented |
| FR-05 | Password change | Current-password verification + new policy | ✅ Implemented |
| FR-06 | Create listing | Create listing + up to 5 photos (≤5 MB each) | ✅ Implemented |
| FR-07 | Edit listing | Owner-only edit with magic-byte photo validation | ✅ Implemented |
| FR-08 | Status toggle | available / reserved / rented | ✅ Implemented |
| FR-09 | Delete listing | Hard delete with cascade + file unlink | ✅ Implemented |
| FR-10 | Search listings | Search by area, type, currency, price range + pagination | ✅ Implemented |
| FR-11 | View listing detail | Detail page with contact gate + map links | ✅ Implemented |
| FR-12 | Express interest | Idempotent interest + contact disclosure | ✅ Implemented |
| FR-13 | Rate listing/owner | 1–5 stars, no self-rating, repeat updates | ✅ Implemented |
| FR-14 | Owner workspace | Listings, interest count, interested seekers | ✅ Implemented |
| FR-15 | Admin user moderation | Block/unblock/delete (no self-moderation) | ✅ Implemented |
| FR-16 | Admin listing moderation | Remove any listing + platform counts | ✅ Implemented |
| FR-17 | Admin access control | `ROLE_ADMIN` + styled 403 + CSRF | ✅ Implemented |
| FR-18 | Saved searches | Named searches (max 80 chars), unique per user | ✅ Implemented |
| FR-19 | Theme & notifications | Dark/light theme, 3 notification switches | ✅ Implemented |
| FR-20 | Localisation | 6 languages incl. Arabic RTL | ✅ Implemented |
| FR-21 | Styled error pages | 400/403/404/500 with site chrome | ✅ Implemented |


## 5. Non-Functional Requirements

| ID | Category | Phase 2 Implementation |
|----|----------|----------------------|
| NFR-01 | Security | BCrypt(12), no plaintext passwords logged |
| NFR-02 | Security | CSRF + ownership checks at URL and service layers |
| NFR-03 | Security | Upload: size, magic-byte, UUID rename, outside classpath |
| NFR-04 | Security | CSP, X-Content-Type-Options, HttpOnly/SameSite cookies |
| NFR-05 | Privacy | Contact visible only to owner, admin, or interested seeker |
| NFR-06 | Performance | Composite index `(status, area, room_type, currency, price)`, pagination size 9 |
| NFR-07 | Reliability | `@Transactional` services with rollback |
| NFR-08 | Usability | Responsive from 360 px, keyboard navigable, visible focus |
| NFR-09 | Maintainability | Layered packages, constructor injection, Flyway-only schema |
| NFR-10 | Portability | Environment-variable config, Docker non-root user |
| NFR-11 | Localisation | 5 JSON catalogues × 215 keys, English fallback, Arabic RTL |
| NFR-12 | Testability | H2 in MySQL mode for tests, MockMvc HTTP flows |
| NFR-13 | Observability | Startup, migration, auth failure, and error logging |
| NFR-14 | Cost | Single JAR + one MySQL + persistent upload volume |


## 6. Design Patterns Added (Phase 2 New)

| Pattern | Category | Classes |
|---------|----------|---------|
| Singleton | Creational | `AppConfig`, `DatabaseConnection` (config/constants) |
| Delegation | Structural | `MapLinkService` → `MapProviderDelegate` (Google/Apple Maps); `NotificationService` → `NotificationChannel` |
| Observer | Behavioral | `ListingSubject` → `InterestNotificationObserver`, `AuditLogObserver`, `ListingMetricsObserver` |

Pre-existing patterns retained: Layered Architecture, MVC, Repository, Service Layer, DTO/View Model, Specification, Strategy, Adapter, Chain of Responsibility, Template Method, Converter, POST/Redirect/GET, Dependency Injection.

## 7. Modules (Phase 2 Exceeds Requirement)

| ID | Module | Core Functions |
|----|--------|----------------|
| M1 | Authentication & Account | Register, login, logout, profile, password change |
| M2 | Listing Management | Create/edit/delete, status toggle, photo upload (≤5, ≤5 MB) |
| M3 | Search & Discovery | Area, room type, currency, price range + pagination |
| M4 | Interest & Contact Disclosure | Guarded interest, owner contact reveal |
| M5 | Community & Demo Ratings | 1–5 star listing + owner ratings, demo averages separate |
| M6 | Administration & Moderation | Dashboard counts, block/unblock/delete users, remove listings |
| M7 | Core Infrastructure & Security | FrontController-style routing, Singleton DB/Config, CSRF, XSS escaping |
| M8 | Database & Migration | 7-table MySQL 8 InnoDB schema, indexes, constraints, cascades |
| M9 | Settings, Saved-Search & Language | Theme, 3 notification switches, saved searches, map links, 6 languages RTL |


## 8. Files Removed (PHP Era)

The entire PHP application tree was deleted from the working tree:
- `app/` — PHP controllers, models, views, core, language files
- `public/` — PHP entry point, assets, uploads
- `config/database.example.php`, `database/*.sql`, `database/migrations/`
- `tools/*.php`, `tools/deploy/*`
- Old diagram SVGs, PDFs, DOCX, and PHP-era SRS documents

Full history remains in Git; no data was destroyed.

## 9. Files Added (Phase 2)

- `src/main/java/com/opga/` — Complete Java source (MVC + 3 design patterns)
- `src/main/resources/templates/` — 20+ Thymeleaf views (Obsidian Black)
- `src/main/resources/static/css/obsidian.css` — Custom design system
- `src/main/resources/static/vendor/bootstrap/` — Bootstrap 5.3.3 + RTL
- `src/main/resources/db/migration/V1__baseline_schema.sql` — Flyway schema
- `src/main/resources/i18n/*.json` — 5 language catalogues (215 keys each)
- `src/test/java/com/opga/` — 6 test classes (30 test methods)
- `docs/diagrams/drawio/*.drawio` — 9 Draw.io diagrams
- `docs/diagrams/puml/*.puml` — 13 PlantUML diagrams + shared style
- `docs/diagrams/png/*.png` — 21 rendered diagram PNGs
- `docs/EXECUTION-GUIDE.md`, `docs/CHANGES-LOG.md`, `docs/EXPLANATION.md`
- `docs/TEAM-ROLES.md`, `docs/PROJECT-CHECKLIST.md`
- `POSTER.html` — Print-ready 60×100 cm obsidian poster

## 10. Verification

| Activity | Result |
|----------|--------|
| `mvn clean test` | 33 tests, 0 failures, 0 errors |
| HTTP smoke suite | 69 checks passed, 0 failures |
| Clean DB migration + demo seed | 3 users, 8 listings, 2 interests, 11 ratings |
| Diagrams rendered | 21 PNG diagrams, zero clipping |
| Poster generated | 60×100 cm, print-ready |

---
