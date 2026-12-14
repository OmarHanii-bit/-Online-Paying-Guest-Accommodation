# Migration Report
## PHP to Java rebuild

| Item | Value |
| --- | --- |
| Date | 11 December 2026 |
| Source system | PHP 8 application, MySQL/MariaDB, server-rendered views |
| Target system | Java 21, Spring Boot 3.5.16, Spring MVC, Spring Security, Spring Data JPA, Flyway |
| Migration strategy | Rebuild in parallel, verify, then remove PHP from the working tree |
| Final working tree | Java only |
| Historical record | Removed PHP files remain available in Git history |

## 1. Summary

The PHP application was rebuilt feature-for-feature in Java. The Java implementation was developed in
a separate `java/` directory, tested against H2 and a clean MariaDB database, exercised with a 69-check
HTTP smoke suite, and only then promoted to the repository root. The PHP application, its build scripts,
its deployment tooling, its generated reports and its diagram sources were removed from the working
tree after the Java build passed.

**248 tracked PHP-era files were removed** from the working tree. They were moved to a temporary archive
during the swap and remain recoverable from Git history. The final repository contains one Java Maven
project, one Flyway schema, one demo seed, one documentation set and Java-specific build/deployment
configuration.

No production database, user account, Jira issue or GitHub workflow was modified remotely.

## 2. What was removed

| Area | Files | Examples | Replacement |
| --- | --- | --- | --- |
| PHP application | 35 | `app/Controllers`, `app/Models`, `app/Views`, `app/Lang`, `app/Core` | `src/main/java/com/opga`, Thymeleaf templates, JSON catalogues |
| Database scripts | 11 | `database/schema.sql`, six PHP migrations, three demo scripts | `V1__baseline_schema.sql`, `demo/demo-data.sql` |
| PHP tooling | 14 | `doctor.php`, `check-languages.php`, `code-digest.php`, deployment scripts, DOCX/PDF generators | Maven, CI workflow, Java documentation scripts |
| Web entry point and assets | 4 | `public/index.php`, PHP assets, uploaded demo file | Spring Boot entry point, `static/` assets, runtime upload directory |
| Configuration | 1 | `config/database.example.php` | `.env.example` and `application.properties` |
| Editor/CI configuration | 5 | `.vscode/*`, `.github/workflows/php.yml` | `.github/workflows/ci.yml`; VS Code uses Maven/JDK settings |
| PHP-era documentation | 176 | 125 old diagram assets, 26 demo files, 12 Jira exports, SRS/PDF/DOCX reports | This Java documentation set and eight new diagrams |
| Root build files | 2 | PHP `Dockerfile`, `.dockerignore` | Java multi-stage `Dockerfile`, Java `.dockerignore` |
| **Total** | **248** | | |

The legacy diagrams, screenshots and demo recordings described the PHP UI and would have been
misleading after the rebuild. They were replaced rather than retained as current evidence.

## 3. Feature parity matrix

| Feature | PHP implementation | Java implementation | Verification |
| --- | --- | --- | --- |
| Registration | `AuthController`, `User` model, PHP view | `AuthController`, `UserService`, `RegisterForm`, Thymeleaf | `WebFlowTest`, smoke |
| Login/logout | PHP session, password hash | Spring Security form login, BCrypt, session fixation protection | `WebFlowTest`, smoke |
| Profile | PHP profile controller/view | `AuthController` + `UserService.updateProfile` | Smoke |
| Password change | PHP current-password check | `UserService.changePassword` with BCrypt | Smoke |
| Listing CRUD | `ListingController`, `Listing` model, PHP views | `ListingController`, `ListingService`, `OwnerController` | `ListingServiceTest`, smoke |
| Photo upload | PHP file move and validation | `StorageService` magic-byte validation, UUID names, limits | `StorageServiceTest`, `ListingPhotoUploadTest` |
| Search/filter/sort | PHP SQL query | `ListingSpecifications.publicSearch` + paging/sorting | `ListingServiceTest`, smoke |
| Listing detail | PHP view | `ListingDetailView` + Thymeleaf | `WebFlowTest`, smoke |
| Interest/contact gate | PHP interest row + conditional contact | `Interest` entity, pessimistic lock, idempotent insert, detail gate | `ListingServiceTest`, smoke, DB check |
| Ratings | PHP rating table and views | `ListingRating`, update-in-place, aggregate `RatingSummary` | `ListingServiceTest`, smoke, DB check |
| Owner workspace | PHP owner views | `OwnerController`, `ListingService.ownerRows` | Smoke |
| Admin moderation | PHP admin controller/views | `AdminController`, `AdminService`, Spring Security role rule | `SavedSearchAndAdminServiceTest`, smoke |
| Saved searches | PHP model/controller | `SavedSearchService`, `SavedSearchForm`, settings page | `SavedSearchAndAdminServiceTest`, smoke |
| Preferences/theme | PHP preference model | `PreferenceService`, `UserPreference`, `data-theme` | Smoke |
| Six languages/RTL | PHP language files and direction logic | JSON catalogues, `AppLocaleResolver`, `MessageService`, RTL Bootstrap | `I18nTest`, smoke |
| Error pages | PHP partials | `GlobalExceptionHandler`, `AppErrorController`, styled error templates | `WebFlowTest`, smoke |
| Demo data | Three PHP SQL files | One fictional `demo/demo-data.sql` | Clean-database verification |
| Documentation | PHP-era SRS, reports, diagrams | Java SRS, design, test, deployment, migration, Jira and eight diagrams | This directory |

## 4. Intentional behavioural and technical changes

These changes are deliberate and were verified rather than assumed:

1. **No default administrator.** No account is created at startup. Administrators are provisioned by
   an operator. The demo seed contains a fictional admin only when explicitly imported.
2. **Stronger password storage.** New passwords use BCrypt cost 12 through Spring Security. The demo
   seed's PHP `$2y$` hashes remain readable by Spring BCrypt, which is why the demo accounts work.
3. **Flyway owns the schema.** Hibernate runs with `ddl-auto=none`; the schema cannot drift silently.
4. **CSRF on every state change.** Logout, moderation, status changes and deletions are POST requests
   with a token. The smoke suite confirms a missing token returns 403.
5. **Server-side ownership checks.** Hiding a button is not the security boundary; services compare the
   authenticated user ID with the row owner ID.
6. **Account-status filter.** A blocked user's existing session is invalidated on the next request,
   not only at the next login.
7. **Upload validation by signature.** The browser content type is ignored; only JPEG, PNG and WebP
   magic bytes are accepted, with generated file names and path checks.
8. **Styled error handling.** Filter-level 403s and unmapped URLs keep the site chrome; validation
   messages never expose internal message codes.
9. **JSON localisation catalogues.** The PHP language arrays were converted to JSON keyed by the
   English sentence. Five catalogues contain 215 keys each; English is the fallback.
10. **Hard delete instead of the legacy `removed` status.** The schema keeps `removed` for compatibility,
    but current owner/admin screens delete the row and cascade. The listing state diagram documents this.
11. **Consolidated demo data.** The three PHP demo scripts became one fictional seed with three users,
    eight listings, two interests and eleven ratings. It is never auto-loaded.
12. **Vendored Bootstrap.** Bootstrap 5.3.3 LTR/RTL CSS and the bundle are local, so the UI works
    offline. Google Fonts is optional with a system-font fallback.
13. **Hosting portability.** The application is a single executable JAR with environment-driven
    configuration and a multi-stage Dockerfile; the PHP/Apache deployment scripts are gone.

## 5. Data migration guidance

No production data was available, so no production data migration was performed. The schema shape was
preserved. For a real PHP database:

1. Take a verified dump of the PHP database and a backup of the PHP upload directory.
2. Create a new database (for example `pg_accommodation_java`) with `utf8mb4`.
3. Restore the dump into the new database.
4. Start the Java application with `spring.flyway.baseline-on-migrate=true` (the default in this
   project). Flyway baselines the existing schema at `V1` instead of trying to recreate it.
5. Verify row counts and the seven tables. If the PHP schema lacks a later column, apply a new Flyway
   migration rather than editing `V1`.
6. Copy the PHP upload files into `UPLOAD_DIR` and confirm filenames still match `listing_photos`.
7. Log in with a known account and test the search, detail, interest, rating, owner and admin flows.
8. Keep the old database read-only until the new deployment has been accepted.

Do not point the Java application at a database whose schema has not been reconciled: Hibernate will
not repair it, by design.

## 6. Verification performed

| Check | Result |
| --- | --- |
| `mvn clean test` at repository root | 33 tests, 0 failures, 0 errors, BUILD SUCCESS |
| Clean MariaDB database + Flyway | Schema created successfully |
| Demo seed | 3 users, 8 listings, 2 interests, 11 ratings |
| HTTP smoke suite | 69 checks passed, 0 failures |
| Java-only runtime | Application started from `target/opga.jar` with no PHP runtime |
| Static asset check | Local Bootstrap/CSS/JS served; no PHP asset path |
| Git history | PHP deletion is visible as tracked removals; old files remain in history |

Raw output is stored in [`evidence/`](evidence/) and summarised in [`test-report.md`](test-report.md).

## 7. Risks and follow-ups

| Risk / gap | Impact | Mitigation / next step |
| --- | --- | --- |
| No public deployment | The system has not been exercised on a real host | Follow [`deployment.md`](deployment.md); start with Railway or Oracle Always Free |
| Jira not updated remotely | Remote traceability is absent | Import [`jira-workstream.csv`](jira-workstream.csv) after review; do not claim remote status |
| No production data migration | A real cutover is unproven | Use the rehearsal steps in section 5 on a copy |
| MariaDB 10.4 driver warning | Hibernate logs an unsupported-version warning via the MySQL connector | Use MySQL 8.0/8.4 in production; the local MariaDB run passed |
| Local uploads and in-memory sessions | Blocks naive horizontal scaling | Persistent volume/object storage and Spring Session + Redis |
| No load or penetration test | Capacity and adversarial security are unmeasured | Schedule before public launch |
| No WCAG audit | Accessibility conformance is unproven | Run an automated and manual audit |
| Demo credentials are public in the repo | Importing the seed on a public host creates known accounts | Do not import on public hosts; change/remove accounts if used |

## 8. Conclusion

The working tree now contains a complete Java implementation of every PHP-era feature, a verified
Flyway schema, a fictional demo seed, Java deployment/CI configuration, and documentation that describes
the Java system rather than the retired PHP one. The PHP implementation is no longer required to build,
run, test or explain the project.
