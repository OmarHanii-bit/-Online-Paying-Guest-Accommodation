# Architecture and Design
## Online Paying Guest Accommodation — Java Rebuild

| Item | Value |
| --- | --- |
| Version | 2.0 |
| Date | 11 December 2026 |
| Implementation | Java 21, Spring Boot 3.5.16, Spring MVC, Spring Security, Spring Data JPA, Flyway |
| Architecture style | Layered modular monolith, server-rendered MVC |

## 1. Design goals

The rebuild had to preserve the PHP application's behaviour while replacing its implementation,
language and runtime. The design therefore optimises for:

1. **Behavioural parity** with the existing listing, interest, rating, owner and admin workflows.
2. **A single deployable unit** that a student can run, demonstrate and host cheaply.
3. **Transactional correctness** for ownership, moderation and cascade operations.
4. **A clear security boundary**: Spring Security for authentication and URL rules, services for
   ownership rules, database constraints for integrity.
5. **Maintainability**: layered packages, constructor injection, small controllers, Flyway-owned
   schema, typed enums instead of loose strings.
6. **Presentation continuity**: the Obsidian Black palette, responsive layout, six languages and RTL.

## 2. System context

![System context](diagrams/png/01-system-context.png)

Actors use a browser over HTTPS. The application is the only business service; MySQL/MariaDB and the
upload directory are its stateful dependencies. Google Fonts is an optional presentation dependency.
There is no payment gateway, mail server or map API in the current scope.

## 3. Layered architecture

![Layered architecture](diagrams/png/02-layered-architecture.png)

| Layer | Responsibility | Representative classes |
| --- | --- | --- |
| Presentation | HTTP binding, validation, view models, rendering | `HomeController`, `AuthController`, `ListingController`, `OwnerController`, `AdminController`, `SettingsController`, Thymeleaf templates |
| Cross-cutting security | Session, CSRF, role rules, account status, headers | `SecurityConfig`, `AccountStatusFilter`, `AppUserDetailsService`, `AppUserPrincipal` |
| Application | Business rules, ownership, transactions, orchestration | `UserService`, `ListingService`, `AdminService`, `SavedSearchService`, `PreferenceService`, `StorageService` |
| Domain | Entities, enums, invariants, persistence mapping | `User`, `Listing`, `Interest`, `ListingRating`, `SavedSearch`, `UserPreference`, converters |
| Infrastructure | Query execution, schema migration, filesystem | Spring Data repositories, `ListingSpecifications`, `V1__baseline_schema.sql`, `StorageService` |
| Localisation | Message lookup, formatting, locale resolution | `JsonMessageSource`, `MessageService`, `AppLocaleResolver` |

Controllers do not contain SQL or persistence logic. Services do not depend on Thymeleaf. Repositories
do not make authorisation decisions. This keeps each layer replaceable and testable.

## 4. Request lifecycle

![Request lifecycle](diagrams/png/03-request-lifecycle.png)

A typical state-changing request:

1. Spring Security restores the session and validates the CSRF token.
2. `AccountStatusFilter` re-reads the account; a blocked or deleted user is signed out immediately.
3. `DispatcherServlet` selects a controller method.
4. The controller binds a form object, runs Bean Validation and calls a service.
5. The service applies ownership and business rules inside a transaction and writes through a
   repository.
6. The controller redirects with a flash message (POST/Redirect/GET). A GET renders the Thymeleaf view.
7. `GlobalExceptionHandler` or `AppErrorController` renders a styled error page for failures.

`spring.jpa.open-in-view=false` means lazy associations are initialised inside the service transaction,
never during template rendering. Services return records or detached values where a template needs data.

## 5. Domain model

![Entity relationship diagram](diagrams/png/05-erd.png)

### 5.1 Aggregate responsibilities

- **User** is the identity and ownership root. It owns listings, preferences, saved searches and
  interests/ratings as a participant.
- **Listing** is the central aggregate for publication. It owns photographs and receives interests and
  ratings. Its owner is a `User`.
- **Interest** is a unique join between one listing and one user.
- **ListingRating** stores a listing score and an owner score for one user; a repeat rating updates the
  same row.
- **UserPreference** is a one-to-one settings row keyed by user.
- **SavedSearch** stores a named filter set; labels are unique per user.

### 5.2 Invariants

| Invariant | Enforcement |
| --- | --- |
| E-mail is unique and normalised to lower case | Service normalisation + unique index |
| Listing price is positive | Bean Validation + `chk_listings_price` |
| Currency, room type, role, status and theme are known values | Enums + check constraints + converters |
| A listing has one owner | Foreign key `owner_id` |
| Interest is unique per listing and user | `uq_interest_listing_user` + idempotent service |
| Rating is unique per listing and user | `uq_rating_listing_user` + update-in-place service |
| Saved-search label is unique per user | `uq_saved_search_user_label` + update-on-resave |
| Removing a user or listing cascades to dependent rows | `ON DELETE CASCADE` |
| An owner cannot interest in or rate their own listing | Service-level `ForbiddenException` |
| A listing with status `removed` is never public | `publicSearch` predicate + `isVisible()` |

The historical `removed` status remains in the schema and enum for data compatibility, but no current
screen can set it; owner and admin deletions remove the row. Ratings keep a nullable `user_id` to
preserve the original schema's anonymous/demo rows.

### 5.3 Listing state model

![Listing state](diagrams/png/08-listing-state.png)

Owners can move a listing among `available`, `reserved` and `rented`. Public discovery only returns
`available` listings whose owner is active. `reserved` and `rented` remain visible by direct link and
in the owner workspace, so an owner can still share or reopen them. Deletion is a hard delete with
cascade; it is not a `removed` transition in the current UI.

## 6. Security design

### 6.1 Authentication

- Form login at `POST /login` with parameters `email` and `password`.
- `AppUserDetailsService` loads the account and maps it to `AppUserPrincipal`.
- `DaoAuthenticationProvider` uses `BCryptPasswordEncoder(12)` and hides user-not-found details.
- Blocked accounts fail authentication with a distinct `blocked` message.
- Logout is a CSRF-protected POST that invalidates the session and deletes `JSESSIONID`.

### 6.2 Authorisation matrix

| Capability | Visitor | Registered user | Owner of the row | Administrator |
| --- | --- | --- | --- | --- |
| Browse/search/list detail | Yes | Yes | Yes | Yes |
| Register / log in | Yes | n/a | n/a | n/a |
| Create listing | No | Yes | Yes | Yes |
| Edit listing | No | No | Yes | No (admin removes instead) |
| Change status / delete own listing | No | No | Yes | No |
| Express interest | No | Yes, not own listing | No | Yes, not own listing |
| Rate listing | No | Yes, not own listing | No | Yes, not own listing |
| Owner workspace / interest list | No | Own rows only | Own rows only | No |
| Profile / password / settings | No | Own account | Own account | Own account |
| Admin dashboard / moderation | No | No | No | Yes |

URL rules in `SecurityConfig` provide the coarse boundary. Services enforce the row-level rule:
`ListingService.update`, `changeStatus`, `deleteOwned` and `interestsForOwner` all require the actor's
ID to match the owner ID. Admin controllers are protected by `hasRole("ADMIN")`.

### 6.3 Account-status enforcement

`AccountStatusFilter` runs on every non-static request. It re-reads the user, invalidates the session if
the account is missing or blocked, and refreshes the principal when the name, e-mail or role changed.
This closes the window in which a user blocked by an administrator could keep using an existing
session.

### 6.4 Upload security

- Maximum 5 photographs per listing and 5 MB per file; multipart limits are also set in properties.
- The browser content type is ignored. JPEG, PNG and WebP are recognised by magic bytes.
- Files are written with UUID names under a normalised root; path traversal is rejected on delete.
- Files are stored outside the classpath and served read-only from `/uploads/**`.
- Deleting a listing or user removes the associated files after the database operation succeeds.
- Files are not executable and no original filename is trusted.

### 6.5 Response security

CSP restricts scripts to same-origin, styles to same-origin plus inline/Google Fonts, images to
same-origin/data, and frames to same-origin. The application also sets `X-Content-Type-Options`,
`Referrer-Policy: strict-origin-when-cross-origin`, HttpOnly session cookies, SameSite=Lax and a Secure
flag controlled by `SECURE_COOKIES`.

## 7. Route inventory

| Method | Path | Access | Purpose |
| --- | --- | --- | --- |
| GET | `/` | Public | Home page and latest available listings |
| GET | `/listings` | Public | Search, filters, sort and pagination |
| GET | `/listings/{id}` | Public | Listing detail, photos, ratings, contact gate |
| GET | `/listings/new` | Authenticated | Create-listing form |
| POST | `/listings/new` | Authenticated | Create listing with optional photos |
| GET | `/listings/{id}/edit` | Owner | Edit form and existing photos |
| POST | `/listings/{id}/edit` | Owner | Save listing and add photos |
| POST | `/listings/{id}/status` | Owner | Set `available`, `reserved` or `rented` |
| POST | `/listings/{id}/delete` | Owner | Delete listing and dependent data |
| POST | `/listings/{id}/interest` | Authenticated, non-owner | Record interest and unlock contact |
| POST | `/listings/{id}/ratings` | Authenticated, non-owner | Create or update listing/owner rating |
| GET | `/listings/mine` | Authenticated | Redirect to `/my-listings` |
| POST | `/listings/searches` | Authenticated | Save or update a named search |
| POST | `/listings/searches/{id}/delete` | Authenticated, owner | Delete a saved search |
| GET | `/my-listings` | Authenticated | Owner workspace and counts |
| GET | `/my-listings/{id}/interests` | Owner | Interested seekers for one listing |
| GET | `/login` | Public | Login form |
| POST | `/login` | Public | Authenticate |
| POST | `/logout` | Authenticated | Logout |
| GET | `/register` | Public | Registration form |
| POST | `/register` | Public | Create account |
| GET | `/profile` | Authenticated | Profile form |
| POST | `/profile` | Authenticated | Update profile |
| GET | `/profile/password` | Authenticated | Password form |
| POST | `/profile/password` | Authenticated | Change password |
| GET | `/settings` | Authenticated | Theme, notifications and saved searches |
| POST | `/settings` | Authenticated | Save settings |
| POST | `/language` | Public | Set language cookie and optional account preference |
| GET | `/admin` | Administrator | Dashboard counts |
| GET | `/admin/users` | Administrator | User moderation list |
| POST | `/admin/users/{id}/moderate` | Administrator | Block, unblock or delete user |
| GET | `/admin/listings` | Administrator | Listing moderation list |
| POST | `/admin/listings/{id}/remove` | Administrator | Delete listing |
| GET | `/error` | Public | Fallback error dispatch |

Static routes: `/css/**`, `/js/**`, `/images/**`, `/favicon.ico`, `/vendor/**`, `/uploads/**`.

## 8. Search and persistence design

- `SearchForm.normalise()` performs a single, shared validation pass for the search page and saved
  searches. Invalid room types are cleared; invalid currencies produce a message; invalid prices are
  cleared; an unknown sort falls back to newest; a negative page becomes zero.
- `ListingSpecifications.publicSearch` composes predicates: `status = available`, owner
  `status = active`, optional case-insensitive area contains, optional room type, optional currency.
  Price bounds apply when a currency is selected; the UI warns if a price is supplied without one.
- Sorting options: newest, price ascending, price descending, area. Page size is nine.
- Photos and ratings for a page of listings are fetched in batch and mapped by listing ID, avoiding a
  query per card.
- Repositories use explicit fetch graphs for detail pages so lazy associations are available inside the
  service transaction. Templates never trigger lazy loading.
- The composite index `idx_listings_search (status, area, room_type, currency, price)` supports the
  public search shape. `idx_listings_owner` supports owner workspace queries.

## 9. Localisation design

- English is the source language. The English sentence is both the key and the fallback.
- Five JSON catalogues (`ar`, `de`, `es`, `fr`, `it`) each contain 215 entries.
- `JsonMessageSource` adapts JSON maps to Spring's `AbstractMessageSource`.
- `MessageService` formats `{0}` placeholders from JSON and the original `%1$s` placeholders retained in
  English source strings. Missing keys return the readable English sentence, never an internal code.
- `AppLocaleResolver` resolves locale in this order: `pg_lang` cookie, signed-in preference,
  `Accept-Language`, English. Language changes set a one-year HttpOnly cookie and update the account
  preference when signed in.
- `GlobalModelAdvice` exposes `dir`, `currentLanguage`, `languages`, `theme` and `currentUser` to every
  view. Arabic sets `dir="rtl"`, loads the RTL Bootstrap stylesheet and uses Noto Sans Arabic.

## 10. UI and design system

- Obsidian Black tokens: background `#0B0D12`, cards `#151820`, borders `#2A2F3A`, text `#E8EAF0`,
  accent `#B8A4FF`, success `#48C78E`, warning `#E5B567`, error `#F07878`.
- Inter for Latin text, Noto Sans Arabic for Arabic, with system-font fallbacks.
- Dark theme by default; `data-theme` on `<html>` is resolved from the user's preference or `dark` for
  visitors. Bootstrap is vendored locally for offline use.
- Responsive navigation, skip link, semantic landmarks, labelled controls, visible focus states and
  reduced-motion handling are included. A formal WCAG audit is still pending.
- Progressive enhancement in `app.js` covers the mobile menu, auto-submitting the language selector,
  confirmation dialogs, alert dismissal and password visibility. Core flows work without JavaScript.

## 11. Error handling

| Failure | Handler | Result |
| --- | --- | --- |
| Unknown listing / account | `NotFoundException` | Styled 404, site chrome retained |
| Ownership violation / denied role | `ForbiddenException`, `AccessDeniedException` | Styled 403 |
| Invalid business input / upload | `BusinessException`, `UploadException` | Styled 400 or form error |
| Unexpected exception | `GlobalExceptionHandler` | Logged error; styled 500 without internals |
| Filter-level denial or unmapped URL | `AppErrorController` | Styled 403/404 with layout |
| Validation failure | BindingResult | Field errors with localised messages |

Templates used by exception handlers must be null-safe because `GlobalModelAdvice` does not run for
error dispatches. `AppErrorController` supplies the navigation model for filter-level errors.

## 12. Design patterns

| Pattern | Where | Why |
| --- | --- | --- |
| Layered architecture | Package structure | Separates HTTP, business rules, domain and persistence |
| MVC | Spring MVC + Thymeleaf | Server-rendered pages with clear controller/view split |
| Repository | `UserRepository`, `ListingRepository`, etc. | Isolates persistence and enables derived queries |
| Service layer / transaction script | `UserService`, `ListingService`, `AdminService` | Centralises transactions and business rules |
| Data Transfer Object / view model | `RegisterForm`, `ListingForm`, `ListingCard`, `ListingDetailView`, `RatingSummary` | Keeps entities out of forms and templates |
| Specification | `ListingSpecifications.publicSearch` | Composes optional search predicates safely |
| Strategy | `AppLocaleResolver`, `PasswordEncoder` | Swappable locale and password algorithms |
| Adapter | `JsonMessageSource`, `AppUserDetailsService` | Adapts JSON catalogues and domain users to Spring contracts |
| Chain of responsibility | Spring Security filter chain + `AccountStatusFilter` | Layered request checks |
| Template method | `AbstractEnumConverter` and concrete converters | Reuses lowercase database enum mapping |
| Converter | JPA `AttributeConverter` | Preserves original lowercase enum values |
| POST/Redirect/GET | All form controllers | Prevents duplicate submits and refresh resubmission |
| Dependency injection | Constructor injection throughout | Explicit dependencies and easy tests |

## 13. Scale ranking

The ranking is qualitative and specific to this project's constraints (one small team, a coursework
deadline, a free hosting budget, one relational database). It is not a claim that other architectures
are universally worse.

| Rank | Architecture | Fit for this system | Strengths | Costs / limits |
| --- | --- | --- | --- | --- |
| 1 | **Layered modular monolith (chosen)** | Excellent | One deployable JAR, simple transactions, low cost, easy debugging, clear module boundaries | Scales vertically first; horizontal scaling needs shared sessions and storage |
| 2 | Headless REST API + SPA | Fair | Rich client, reusable API for mobile | Two deployments, CORS/token complexity, duplicated validation, larger test surface |
| 3 | Static SPA + backend-as-a-service | Fair | Fast start, managed auth/database | Weak domain constraints, vendor lock-in, harder ownership rules and reporting |
| 4 | Serverless functions | Poor to fair | Pay-per-request, automatic burst | Cold starts, connection pooling limits, filesystem uploads, split transactions |
| 5 | Microservices | Poor | Independent scaling and team autonomy | Distributed transactions, operational overhead, over-engineered for this scope |

### 13.1 Scale path

The current envelope is one application instance with a connection pool of 10 and a single MySQL
database. That is appropriate for a departmental demonstration and a small real deployment. If usage
grows, the ordered path is:

1. Put static assets and uploads behind a CDN or object storage.
2. Add database indexes based on measured query plans; add a read replica for search.
3. Move HTTP sessions to Spring Session with Redis and run multiple application instances behind a
   load balancer.
4. Replace local upload storage with S3-compatible object storage.
5. Extract only the pressure point (for example search or image handling) into a service if profiling
   proves it necessary. Do not start with microservices.

The current design deliberately does **not** claim horizontal scalability: sessions are in memory and
uploads are on local disk. Both are documented deployment constraints, not hidden assumptions.

## 14. Deployment topology

![Deployment](diagrams/png/04-deployment.png)

A production instance needs:

- an HTTPS reverse proxy (Caddy or Nginx) in front of the JAR;
- `DB_URL`, `DB_USER`, `DB_PASS` for MySQL;
- a persistent volume mounted at `UPLOAD_DIR`;
- `SECURE_COOKIES=true`;
- a backup job for the database and upload volume;
- firewall rules exposing only 80/443, not the database or application port.

Docker Compose and platform-specific steps are in [`deployment.md`](deployment.md).

## 15. Trade-offs and known limits

| Decision | Benefit | Cost |
| --- | --- | --- |
| Server-rendered Thymeleaf | Simple deployment, SEO-friendly, no API contract | Less interactive than an SPA; full page reloads |
| Local filesystem uploads | No cloud dependency; easy local demo | Needs a persistent volume; not shareable across instances |
| In-memory sessions | Zero extra infrastructure | Sticky sessions or Redis required to scale out |
| SQL `LIKE` search | No search cluster; adequate for small data | No relevance ranking, fuzzy matching or geo radius |
| Hard delete for listings/users | Matches current UI; simple semantics | No soft-delete/audit trail; accidental deletion is permanent |
| Notification flags only | Preserves the preference feature honestly | No e-mail/SMS delivery yet |
| Preserved `$2y$` demo hashes | Demo data works with Spring BCrypt | Hash format is a PHP-era artifact; new passwords use standard BCrypt |

## 16. Verification

The design is exercised by 33 automated tests and a 69-check HTTP smoke suite against a clean MariaDB
database. The route inventory, authorization matrix and state model above were checked against the
implementation during the migration audit. See [`test-report.md`](test-report.md) for exact results and
limitations.
