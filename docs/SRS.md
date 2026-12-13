# Software Requirements Specification
## Online Paying Guest Accommodation — Java Rebuild

| Item | Value |
| --- | --- |
| Version | 2.0 |
| Date | 11 December 2026 |
| Status | Implemented and verified locally; public deployment pending |
| Supersedes | PHP-era SRS (retained in Git history) |
| Reference implementation | Java 21, Spring Boot 3.5.16 |
| Document owner | Online Paying Guest Accommodation project |

## 1. Introduction

### 1.1 Purpose

This document specifies the functional and non-functional requirements of the Online Paying Guest
Accommodation system after its rebuild in Java. It is the authoritative requirements baseline for the
Java application, its tests and its deployment. It intentionally replaces the PHP-based specification
rather than describing both implementations.

### 1.2 Scope

The system is a server-rendered web application that helps students and workers find longer-term rooms
and helps owners advertise and manage those rooms. It includes:

- account registration, authentication, profiles and password management;
- listing publication, photo management, status changes and deletion;
- search, filtering, sorting and pagination;
- interest recording with controlled disclosure of owner contact details;
- listing and owner ratings;
- an owner workspace and an administrator moderation workspace;
- saved searches, notification preferences, theme selection and six-language localisation,
  including Arabic right-to-left layout.

Out of scope:

- online payments, deposits or rent collection;
- automated e-mail, SMS or push delivery (preference flags are stored but no delivery channel is
  configured);
- map-provider integration (the interface offers external map links only);
- identity verification, background checks or tenancy contracts;
- native mobile applications;
- a public REST API. The application is intentionally server-rendered.

### 1.3 Definitions and acronyms

| Term | Meaning |
| --- | --- |
| Listing | An accommodation advertisement owned by one user. |
| Owner | A registered user who owns at least one listing. Ownership is a relationship, not a separate account role. |
| Seeker | A visitor or registered user looking for accommodation. |
| Interest | A recorded intention to contact an owner about a listing. |
| Saved search | A named set of search filters stored for a registered user. |
| Obsidian Black | The project's dark design system: near-black surfaces, violet accent and high-contrast text. |
| CSRF | Cross-Site Request Forgery. |
| CSP | Content Security Policy. |
| JPA | Jakarta Persistence API. |
| MVC | Model-View-Controller. |
| RTL | Right-to-left text direction. |
| SRS | Software Requirements Specification. |

### 1.4 References

- IEEE 830-1998, *Recommended Practice for Software Requirements Specifications* (structure only;
  this document uses a concise modern adaptation).
- Spring Boot 3.5, Spring Security 6, Spring Data JPA and Flyway reference documentation.
- OWASP Application Security Verification Standard and OWASP File Upload Cheat Sheet.
- Project documents: [`design.md`](design.md), [`test-report.md`](test-report.md),
  [`deployment.md`](deployment.md), [`migration-report.md`](migration-report.md).

## 2. Overall description

### 2.1 Product perspective

The system is a self-contained web application. A browser sends HTTP requests to an embedded Tomcat
server. Spring MVC controllers validate and authorise requests, transactional services apply business
rules, Spring Data JPA persists state in MySQL or MariaDB, and Thymeleaf renders HTML. Flyway owns the
schema. Uploaded photographs are stored in a configured filesystem directory.

![System context](diagrams/png/01-system-context.png)

The architecture is a modular monolith: one deployable JAR with clear presentation, application,
domain and infrastructure boundaries. This keeps transactions and authorisation simple while leaving
a credible path to horizontal scaling and, if ever required, service extraction.

### 2.2 User classes

| User class | Description | Main capabilities |
| --- | --- | --- |
| Visitor | Unauthenticated browser user | Browse home page and listings, search, view listing details and ratings, switch language, register and log in |
| Registered user | Authenticated account with `user` role | Everything a visitor can do, plus profile, password, saved searches, preferences, listing publication, interest and ratings |
| Owner | A registered user who owns listings | Owner workspace, listing CRUD, photo management, status changes, interested-seeker lists |
| Administrator | Account with `admin` role | Moderation dashboard, user block/unblock/delete, listing removal, platform counts |

An owner is not a distinct role. Any active registered user may create a listing and becomes its owner.
Administrator accounts are provisioned by an operator; the application does not expose self-service
admin registration.

### 2.3 Operating environment

- Java 21 runtime; Spring Boot 3.5.16 with embedded Tomcat 10.1.
- MySQL 8 or MariaDB 10.4+ with `utf8mb4`.
- Maven 3.9+ for builds.
- Modern evergreen browsers with JavaScript enabled for progressive enhancements; core flows work
  without JavaScript.
- Responsive layout from mobile widths (approximately 360 px) to desktop.
- Optional Google Fonts for Inter and Noto Sans Arabic; the interface falls back to system fonts when
  the font CDN is unavailable.

### 2.4 Design and implementation constraints

- The implementation shall be Java only. No PHP runtime, Composer dependency or PHP template may be
  required at build time or run time.
- The database schema shall preserve the original seven entities, column names, enum values, foreign
  keys, unique constraints and check constraints.
- Schema changes shall be applied by versioned Flyway migrations; Hibernate shall not alter the schema.
- The application shall be deployable as one executable JAR and via a multi-stage Docker image.
- Runtime configuration shall be supplied through environment variables, not committed secrets.
- All user-facing text shall be localisable, with English as the source and fallback language.
- The design shall follow the Obsidian Black palette and the existing responsive information
  architecture.

### 2.5 Assumptions and dependencies

- One listing has exactly one owner; ownership transfer is not supported.
- A user may express interest in a listing at most once; repeat submissions are idempotent.
- A user may rate a listing at most once. A later rating updates the existing row.
- Contact details are disclosed to a signed-in seeker after an interest is recorded. The owner and an
  administrator can always see them.
- The database is available when the application starts; Flyway fails fast otherwise.
- A reverse proxy terminates TLS in production. The application itself may serve HTTP behind it.
- The demo seed is optional, fictional and never loaded automatically.

## 3. Functional requirements

Priority uses MoSCoW: **M** = must, **S** = should. All requirements below are implemented unless a
limitation is stated. Verification references the automated or smoke evidence described in
[`test-report.md`](test-report.md).

### 3.1 Account management

| ID | Priority | Requirement |
| --- | --- | --- |
| FR-01 | M | A visitor shall register with name, e-mail, phone, password and password confirmation. The e-mail shall be unique and case-insensitive; the password shall be at least 8 characters and match confirmation. A successful registration creates an active `user` account and redirects to login with a success message. |
| FR-02 | M | A registered user shall log in with e-mail and password. Invalid credentials shall show a generic error. A blocked account shall be rejected with an explanatory message. Successful login redirects to the listing search. |
| FR-03 | M | An authenticated user shall log out. Logout shall invalidate the session, clear the authentication and delete the session cookie. State-changing logout shall require CSRF protection. |
| FR-04 | M | An authenticated user shall view and update their name, e-mail and phone. Changing to an e-mail owned by another account shall be rejected without losing form input. |
| FR-05 | M | An authenticated user shall change their password by supplying the current password, a new password and confirmation. The current password shall be verified, the new password shall meet the password policy, and all other sessions shall remain valid until they next hit the account-status filter. |

### 3.2 Listings and discovery

| ID | Priority | Requirement |
| --- | --- | --- |
| FR-06 | M | An authenticated user shall create a listing with title, description, price, currency (`EGP`, `EUR`, `USD`), area, address and room type (`private`, `shared`, `studio`). New listings start as `available`. |
| FR-07 | M | An owner shall edit only their own listing. The edit form shall support adding photographs, subject to a maximum of five photographs and 5 MB per file. Files shall be validated by magic-byte image signature (JPG, PNG or WebP) and stored under generated names. |
| FR-08 | M | An owner shall change a listing between `available`, `reserved` and `rented`. Only `available` listings appear in public search. Owners see their own non-deleted rows in the owner workspace. |
| FR-09 | M | An owner shall delete only their own listing after confirmation. Deleting a listing shall remove dependent photographs, interests, ratings and stored image files. An administrator may remove any listing. |
| FR-10 | M | Any user shall search listings by area text, room type, currency, minimum price and maximum price, with sorting and pagination. Only `available` listings shall be returned. The home page shall show a small set of the latest available listings. |
| FR-11 | M | Any user shall view a visible listing's details, photographs, price, area, address, room type, aggregate ratings and map links. A non-existent or removed listing shall return a styled 404 page. |
| FR-12 | M | A signed-in user shall express interest in a listing. The action shall be idempotent, shall be forbidden on the user's own listing, and shall reveal the owner's e-mail and phone on the listing page after success. |
| FR-13 | M | A signed-in user shall rate a listing and its owner from 1 to 5. A user may not rate their own listing. A repeat rating shall update the existing row. Aggregate listing and owner scores shall be displayed with counts. |

### 3.3 Owner workspace

| ID | Priority | Requirement |
| --- | --- | --- |
| FR-14 | M | An owner shall see a workspace with their listings, status, interest count and aggregate rating, plus a page listing interested seekers and contact details for each of their listings. Owners shall not see another owner's interest list. |

### 3.4 Administration

| ID | Priority | Requirement |
| --- | --- | --- |
| FR-15 | M | An administrator shall list users, block or unblock an account and delete an account. An administrator shall not block or delete their own account through the moderation action. Blocking shall prevent new logins and invalidate an existing session at the next request. Deleting a user shall cascade to that user's listings and related rows. |
| FR-16 | M | An administrator shall view platform counts (users, listings, interests), list all listings, remove a listing and confirm the removal. Removed listings shall disappear from public and owner views and return 404. |
| FR-17 | M | An administrator area shall be inaccessible to non-administrators, returning a styled 403 page. All admin state changes shall require CSRF protection. |

### 3.5 Personalisation and localisation

| ID | Priority | Requirement |
| --- | --- | --- |
| FR-18 | M | A signed-in user shall save a named search with area, room type, currency and price range, apply it from the listing page, and delete it. Labels shall be unique per user. Saved searches shall survive logout and login. |
| FR-19 | M | A signed-in user shall choose a theme (`dark` or `light`) and notification preferences, and change language. The theme shall apply immediately and persist. Language resolution order shall be: explicit reader cookie, signed-in account preference, `Accept-Language`, then English. |
| FR-20 | M | The interface shall support English, Arabic, French, Italian, German and Spanish. Arabic shall render right-to-left with mirrored layout and appropriate fonts. Missing translations shall fall back to the English source string. |
| FR-21 | M | Validation errors, success messages and error pages shall be human-readable, localised and styled. Binding errors shall never expose internal message codes. The application shall render styled 400, 403, 404 and 500 pages while retaining site navigation. |

## 4. External interfaces

### 4.1 User interface

The interface is server-rendered HTML5 with Bootstrap 5.3.3 (vendored locally) and the Obsidian Black
design layer. It uses semantic landmarks, a skip link, visible focus states, labelled form controls,
responsive navigation and reduced-motion support. The default theme is dark; users may switch to light.
Arabic switches the document to `dir="rtl"` and uses Noto Sans Arabic.

### 4.2 HTTP interface

- Browser routes are listed in [`design.md`](design.md#7-route-inventory).
- Form submissions use POST and the POST/Redirect/GET pattern with flash messages.
- All state-changing POST forms include a Spring Security CSRF token.
- Authentication uses a server-side session; the login parameter is `email`, not `username`.
- Static assets are served from `/css`, `/js`, `/vendor`, `/images` and uploaded files from `/uploads`.
- Responses include CSP, `X-Content-Type-Options`, referrer policy and frame restrictions.
- The application does not expose a public JSON API.

### 4.3 Database interface

- JDBC via HikariCP and MySQL Connector/J.
- Flyway migration `V1__baseline_schema.sql` creates seven tables:
  `users`, `listings`, `listing_photos`, `interests`, `listing_ratings`, `user_preferences`,
  `saved_searches`.
- Character set `utf8mb4`; timestamps are handled in UTC.
- Hibernate `ddl-auto=none`; `open-in-view=false`; lazy relationships are loaded inside transactions.

### 4.4 File interface

- Listing photographs are written to `app.upload-dir` (default `uploads`).
- Maximum five photographs per listing and 5 MB per file.
- Accepted formats are JPEG, PNG and WebP, identified by magic-byte signature rather than the
  browser-supplied content type. Generated UUID-based names prevent path traversal and collisions.
- Orphaned files are deleted when a listing or photograph is removed.

### 4.5 External services

No business-critical external service is required. Google Fonts is an optional presentation dependency.
Map links open an external map provider in a new tab; no map API key is embedded.

## 5. Non-functional requirements

| ID | Category | Requirement | Verification |
| --- | --- | --- | --- |
| NFR-01 | Security | Passwords shall be hashed with BCrypt cost 12. No plaintext password shall be logged or persisted. | Automated and code review |
| NFR-02 | Security | Every state-changing request shall be CSRF-protected. Authorisation shall combine URL rules with service-level ownership checks. | MockMvc and smoke tests |
| NFR-03 | Security | Uploaded files shall be size-limited, signature-validated, renamed and stored outside the classpath. | `StorageServiceTest`, `ListingPhotoUploadTest` |
| NFR-04 | Security | Responses shall set CSP, content-type, referrer and frame protections. Session cookies shall be HttpOnly, SameSite=Lax and Secure when configured. | Configuration review |
| NFR-05 | Privacy | Owner contact details shall be visible only to the owner, an administrator, or a signed-in seeker who has recorded interest. | Service and smoke tests |
| NFR-06 | Performance | Public pages shall remain responsive with pagination of nine listings. Search shall use the composite listing index. No formal load test has been executed. | Index review; load test pending |
| NFR-07 | Reliability | Business operations that span multiple rows shall be transactional. Failures shall roll back and display a safe error page. | Service tests and code review |
| NFR-08 | Usability | The interface shall be usable at 360 px width, keyboard-operable, and shall provide visible focus and reduced-motion handling. A formal WCAG 2.1 AA audit has not been performed. | CSS/template review; audit pending |
| NFR-09 | Maintainability | Code shall use constructor injection, layered packages, DTO/view models for forms, and no field injection. Schema changes shall be Flyway-only. | Code review |
| NFR-10 | Portability | The application shall run on any JDK 21 host with MySQL/MariaDB and shall be configurable through environment variables. Docker images shall run as a non-root user. | Dockerfile review; local run |
| NFR-11 | Localisation | Five translation catalogues shall each contain 215 keys, with English fallback for missing entries. Arabic shall be RTL. | `I18nTest` |
| NFR-12 | Testability | The automated suite shall run without a local MySQL server, using H2 in MySQL mode. HTTP flows shall be covered with MockMvc. | `mvn test` |
| NFR-13 | Observability | The application shall log startup, migrations, authentication failures and unhandled errors without logging credentials. | Code review; startup log |
| NFR-14 | Cost | The system shall be deployable on a free or student hosting option with one JAR, one MySQL database and a persistent upload volume. | [`deployment.md`](deployment.md) |

## 6. Data requirements

### 6.1 Entities and integrity

| Entity | Key data | Integrity rules |
| --- | --- | --- |
| User | name, e-mail, phone, password hash, role, status | Unique e-mail; role in `user/admin`; status in `active/blocked`; cascade delete to owned data |
| Listing | owner, title, description, price, currency, area, address, room type, status | Positive price; currency in `EGP/EUR/USD`; room type in `private/shared/studio`; status in `available/reserved/rented/removed`; owner foreign key |
| Listing photo | listing, generated file name | Cascade with listing; one row per stored file |
| Interest | listing, user | Unique `(listing_id, user_id)`; cascade with listing/user |
| Rating | listing, optional user, listing score, owner score, demo flag | Scores 1–5; unique `(listing_id, user_id)`; cascade with listing/user |
| User preference | user, theme, language, notification flags | One row per user; theme `light/dark`; language nullable and constrained |
| Saved search | user, label, area, room type, currency, min/max price | Unique `(user_id, label)`; constrained room type/currency |

`listing_ratings.user_id` is nullable to preserve anonymous/demo rating rows from the original schema.
The application only writes authenticated ratings; demo seeding is explicit.

### 6.2 Retention and deletion

- Deleting a user cascades to listings, preferences, saved searches, interests and ratings by database
  foreign keys.
- Deleting a listing cascades to photographs, interests and ratings, and the service removes stored
  image files after the transaction commits.
- Uploaded files are not backed up by the database. A production deployment shall back up both the
  database and the upload volume.

### 6.3 Migration and seed data

- The baseline schema is `V1__baseline_schema.sql`, applied by Flyway at startup.
- The database name differs from the PHP database; the schema shape is preserved.
- `demo/demo-data.sql` is optional, fictional and contains known demo-only credentials. It is not
  executed automatically.
- No production data is included in the repository.

## 7. Architecture and design constraints

The required architecture is a layered Spring MVC monolith:

![Layered architecture](diagrams/png/02-layered-architecture.png)

- **Presentation:** Thymeleaf templates, Bootstrap, Obsidian CSS, controllers.
- **Application:** transactional services, validation, ownership rules, i18n message service.
- **Domain:** JPA entities, enums, converters and invariants.
- **Infrastructure:** Spring Data repositories, specifications, MySQL, Flyway, filesystem storage.
- **Cross-cutting:** Spring Security filter chain, CSRF, account-status filter, error handling.

Detailed responsibilities, patterns and scale ranking are in [`design.md`](design.md).

## 8. Verification and traceability

Verification on 11 December 2026:

| Activity | Result |
| --- | --- |
| `mvn clean test` | 30 tests, 0 failures, 0 errors, BUILD SUCCESS |
| HTTP smoke suite against a clean MariaDB database | 69 checks passed, 0 failures |
| Clean database migration and demo seed | 3 users, 8 listings, 2 interests, 11 ratings |
| Remote CI / public deployment | Not performed in this environment |

Automated test classes:

| Class | Tests | Focus |
| --- | --- | --- |
| `I18nTest` | 4 | catalogue completeness, fallback, placeholders, RTL metadata |
| `ListingServiceTest` | 7 | search filters, visibility, ownership, interest, ratings |
| `SavedSearchAndAdminServiceTest` | 6 | saved-search uniqueness/ownership, admin moderation, deletion |
| `StorageServiceTest` | 5 | upload validation, size/type limits, deletion safety |
| `ListingPhotoUploadTest` | 2 | multipart photo upload and limit handling |
| `WebFlowTest` | 6 | registration, login, CSRF, access control, styled errors |

The smoke suite additionally covered registration, login/logout, profile/password changes, search,
listing detail, contact disclosure, ratings, saved searches, themes, Arabic RTL, owner CRUD and status,
admin block/unblock/delete/remove, CSRF rejection and database spot checks. Raw output is in
[`evidence/`](evidence/).

## 9. Limitations and future work

- Notification preferences are stored but no e-mail/SMS/push sender is configured.
- Uploads use local filesystem storage; a multi-instance deployment needs shared object storage.
- HTTP sessions are in-memory; horizontal scaling needs sticky sessions or a shared session store.
- Search is SQL-based; no full-text search engine or geospatial radius search is included.
- No formal load, penetration or WCAG audit has been executed.
- No public URL exists yet; the hosting recommendation and deployment steps are documented but not
  provisioned.
- Jira and GitHub were not modified remotely; traceability is provided as an offline, importable
  workstream in [`jira.md`](jira.md).

## Appendix A — Requirement-to-evidence summary

| Requirements | Primary evidence |
| --- | --- |
| FR-01–FR-05 | `WebFlowTest`, smoke account flows, `UserService` |
| FR-06–FR-11 | `ListingServiceTest`, `ListingPhotoUploadTest`, smoke owner/search flows |
| FR-12–FR-13 | `ListingServiceTest`, smoke interest/contact and rating flows, DB spot checks |
| FR-14–FR-17 | `SavedSearchAndAdminServiceTest`, smoke owner/admin flows, styled 403 checks |
| FR-18–FR-20 | `I18nTest`, smoke saved-search, theme and Arabic RTL checks |
| FR-21 | `WebFlowTest`, `GlobalExceptionHandler`, smoke 403/404 checks |
| NFR-01–NFR-05 | Security configuration review, service tests, upload tests |
| NFR-06–NFR-14 | Test report, design review, deployment guide; load/accessibility audits pending |
