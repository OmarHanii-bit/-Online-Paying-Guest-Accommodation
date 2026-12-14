# Test Report
## Online Paying Guest Accommodation — Java rebuild

| Item | Value |
| --- | --- |
| Test date | 14 December 2026 |
| Build | `mvn package` after removing `target/` (tests executed during the build) |
| Automated result | **33 tests, 0 failures, 0 errors, 0 skipped** |
| HTTP smoke result | **69 checks passed, 0 failures** |
| Database verification | Fresh MariaDB 10.4.32 database + Flyway + demo seed |
| Overall local status | Pass |

This report records what was actually executed. It does not claim a remote CI run, a public deployment,
a load test or an accessibility audit that did not take place.

## 1. Environment

| Component | Version / detail |
| --- | --- |
| Operating system | Windows 11 Home Single Language |
| JDK | Eclipse Temurin 21.0.13.1+2 |
| Maven | Apache Maven 3.9.9 |
| Framework | Spring Boot 3.5.16 |
| Test database | H2 in-memory, MySQL compatibility mode |
| Runtime database | MariaDB 10.4.32 (XAMPP), `utf8mb4` |
| Database schema | Flyway `V1__baseline_schema.sql` |
| Browser-independent HTTP client | PowerShell `Invoke-WebRequest` |

## 2. Automated test suite

Command:

```powershell
$env:JAVA_HOME = "$env:TEMP\opga-tools\jdk21\jdk-21.0.13.1+2"
& "$env:TEMP\opga-tools\apache-maven-3.9.9\bin\mvn.cmd" clean test
```

Result:

```text
Tests run: 33, Failures: 0, Errors: 0, Skipped: 0
BUILD SUCCESS
```

| Test class | Tests | Time | Coverage |
| --- | ---: | ---: | --- |
| `com.opga.pattern.DesignPatternsTest` | 3 | 0.67 s | Singleton holder identity, delegation to the map/notification targets, observer fan-out |
| `com.opga.i18n.I18nTest` | 4 | 11.71 s | Catalogue loading, English `%1$s` formatting, translated `{0}` formatting, missing-key fallback |
| `com.opga.service.ListingServiceTest` | 7 | 0.50 s | Search visibility, filters, price/currency rule, contact gate, interest idempotency, rating update, owner counts |
| `com.opga.service.SavedSearchAndAdminServiceTest` | 6 | 0.16 s | Saved-search upsert/validation/ownership, admin block/unblock/self-guard, cascade delete, dashboard counts |
| `com.opga.service.StorageServiceTest` | 5 | 0.07 s | Image storage/deletion, non-image rejection, photo-count limit, size/empty limits, path traversal |
| `com.opga.web.ListingPhotoUploadTest` | 2 | 4.73 s | Multipart photo upload and detail serving; text file disguised as image rejected |
| `com.opga.web.WebFlowTest` | 6 | 3.25 s | Public pages, registration validation, login/profile/interest/admin flow, 404, CSRF, language/RTL |
| **Total** | **33** | | |

The suite uses `src/test/resources/application-test.properties`: an isolated H2 database, Flyway
disabled, Hibernate `create-drop`, and a temporary upload directory. It does not read or modify the
developer's MariaDB database.

### 2.1 Notable test assertions

- Search returns only `available` listings whose owner is active.
- Price bounds without a currency are reported and ignored, matching the UI contract.
- Contact details are hidden before interest and visible to the owner, an administrator, or an
  interested user.
- A second interest submission leaves exactly one row.
- A second rating updates the existing row instead of creating a duplicate.
- An owner cannot rate their own listing.
- Deleting a user cascades to listings, interests and ratings.
- Deleting a listing removes uploaded files while keeping unrelated files.
- A file named `.jpg` but containing text is rejected before a listing is created.
- CSRF protection rejects a POST without a token.
- Arabic returns `dir="rtl"` and the correct language cookie.

## 3. HTTP smoke suite

The smoke suite ran against the packaged application (`target/opga.jar`) and a **fresh** database:

1. Drop and recreate `pg_accommodation_java`.
2. Start the application; Flyway creates the schema.
3. Import `demo/demo-data.sql`.
4. Confirm 3 users, 8 listings, 2 interests and 11 ratings.
5. Run 69 HTTP checks plus database spot checks.

The suite uses real HTTP sessions, CSRF tokens, redirects, cookies, multipart-independent form posts
and direct SQL verification. It is not a mock of the controllers.

### 3.1 Results by area

| Area | Checks | Result |
| --- | ---: | --- |
| Anonymous home, search filters and default theme | 4 | Pass |
| Registration validation, duplicate e-mail, success and styled 404 | 6 | Pass |
| Seeker login, contact gate, interest idempotency and ratings | 9 | Pass |
| Saved searches, theme switch, Arabic RTL and back to English | 8 | Pass |
| Profile update and 403 chrome | 3 | Pass |
| Owner ownership checks, interest list, create/edit/status/delete | 13 | Pass |
| New-user password change, logout, old/new password behaviour | 5 | Pass |
| Admin dashboard, block/unblock/delete, self-guard, listing removal | 15 | Pass |
| CSRF rejection and non-admin 403 | 2 | Pass |
| Database spot checks (interest, rating, user, listing) | 4 | Pass |
| **Total** | **69** | **Pass** |

Representative output:

```text
PASS  contact hidden before interest
PASS  express interest flash
PASS  contact visible after interest
PASS  interest is idempotent
PASS  Arabic RTL
PASS  owner sees interested seeker
PASS  owner cannot rate own listing status 403
PASS  blocked login explained
PASS  admin cannot block self
PASS  POST without CSRF rejected status 403
PASS  403 admin page keeps chrome
PASS  database interest exactly once count 1
PASS  database rating updated in place count 1
PASS  database user deleted count 0
PASS  database listing removed count 0
FAILURES=0
```

The complete transcript is in
[`evidence/2026-12-11-http-smoke.txt`](evidence/2026-12-11-http-smoke.txt).

### 3.2 Browser end-to-end checks (14 December 2026)

The Playwright suite was rerun against the rebuilt application after the localisation completion.
It drove real Chromium sessions through **13 scenarios** covering home rendering, search filters,
currency validation, guest contact privacy, map links, registration, profile and password changes,
interest disclosure, ratings, saved searches, Arabic RTL, light/dark themes, role-based 403,
owner listing lifecycle, admin moderation and a 390 px responsive viewport.

```text
ALL 13 E2E CHECKS PASSED
```

Results: [`evidence/e2e-results.json`](evidence/e2e-results.json).
Recorded walkthrough: [`evidence/demo-walkthrough.mp4`](evidence/demo-walkthrough.mp4)
(H.264; the source recording is `demo-walkthrough.webm`).

## 4. Database and build verification

| Check | Result |
| --- | --- |
| Fresh schema creation by Flyway | Pass |
| Demo seed counts before smoke | 3 users, 8 listings, 2 interests, 11 ratings |
| Packaged JAR starts with no PHP runtime | Pass |
| `target/opga.jar` produced | Pass (about 59 MB) |
| Application log shows `Started OnlinePgAccommodationApplication` | Pass |
| Hibernate schema alteration | Disabled (`ddl-auto=none`) |
| Demo seed auto-load | No; explicit import only |

Logs:

- [`evidence/2026-12-14-mvn-package.txt`](evidence/2026-12-14-mvn-package.txt)
- [`evidence/2026-12-14-app-startup.log`](evidence/2026-12-14-app-startup.log)
- [`evidence/2026-12-11-http-smoke.txt`](evidence/2026-12-11-http-smoke.txt)

## 5. Defects found and resolved during verification

| Defect | Symptom | Resolution | Evidence |
| --- | --- | --- | --- |
| Validation message code leakage | A mismatched password printed `error.form.confirmPassword` instead of a sentence | `JsonMessageSource` returns `null` for unknown codes; `MessageService` falls back to the English source sentence | Smoke registration check |
| Filter-level error lost chrome | A 403 from the security filter rendered a bare error page | Added `AppErrorController` and shared error layout for filter dispatches | Smoke 403 chrome checks |
| English placeholder not formatted | Strings with no translation kept `%1$s` | `MessageService` formats the English key as a pattern as well as translated catalogues | `I18nTest` |
| Interest forbidden path returned the wrong status | A crafted POST on an own listing produced an unexpected error | `GlobalExceptionHandler` maps `ForbiddenException` to the styled 403 page; controller catches it for a flash on normal navigation | `ListingServiceTest`, smoke owner check |
| Secure-cookie setting was declared but unused | `SECURE_COOKIES` did not affect cookies | Wired to `server.servlet.session.cookie.secure` and the language cookie | Configuration review and startup check |

## 6. Requirements coverage

| Requirement group | Automated | Smoke | Status |
| --- | --- | --- | --- |
| FR-01–FR-05 accounts | Yes | Yes | Verified |
| FR-06–FR-11 listings and discovery | Yes | Yes | Verified |
| FR-12–FR-13 interest and ratings | Yes | Yes | Verified |
| FR-14 owner workspace | Partial | Yes | Verified |
| FR-15–FR-17 administration | Yes | Yes | Verified |
| FR-18–FR-20 saved searches, preferences, i18n | Yes | Yes | Verified |
| FR-21 errors and messages | Yes | Yes | Verified |
| NFR-01–NFR-05 security | Yes | Yes | Verified for implemented controls |
| NFR-06 performance | No | No | **Not measured** |
| NFR-07 reliability | Yes | Yes | Transaction and rollback behaviour reviewed |
| NFR-08 accessibility | No | Partial | **Formal audit pending** |
| NFR-09–NFR-14 maintainability, portability, cost | Review | Build | Partially verified; deployment pending |

## 7. Limitations and unperformed tests

- Browser automation is limited to 13 Playwright scenarios in Chromium/Edge on this machine. It does
  not cover Firefox, Safari, visual regression or assistive technology behaviour.
- No load, stress or soak test was run. There is no measured throughput or latency figure.
- No penetration test or dependency vulnerability scan was run.
- No WCAG 2.1 AA audit or screen-reader test was run.
- The GitHub Actions workflow exists but has not been pushed or executed remotely.
- No public deployment was provisioned, so TLS, proxy headers, free-tier sleep behaviour and production
  backups are unverified in a real host.
- The local MariaDB 10.4 run triggers a Hibernate warning because the MySQL connector reports an old
  server version. The application and all checks passed; production should use MySQL 8.0/8.4.
- The demo seed is fictional and its credentials are public in the repository. It must not be loaded on
  a public host.

## 8. Reproduction

```powershell
# 1. Automated suite
$env:JAVA_HOME = "$env:TEMP\opga-tools\jdk21\jdk-21.0.13.1+2"
& "$env:TEMP\opga-tools\apache-maven-3.9.9\bin\mvn.cmd" clean test

# 2. Package
& "$env:TEMP\opga-tools\apache-maven-3.9.9\bin\mvn.cmd" -DskipTests package

# 3. Fresh database (MariaDB/MySQL)
mysql -u root --protocol=tcp -e "DROP DATABASE IF EXISTS pg_accommodation_java; CREATE DATABASE pg_accommodation_java CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Start the application, then load demo data
java -jar target/opga.jar
Get-Content demo\demo-data.sql | mysql -u root --protocol=tcp pg_accommodation_java

# 5. Run the HTTP smoke script used for this report
# The script is environment-specific; the recorded transcript is in docs/evidence/.
```

The smoke script lives outside the repository because it targets the local XAMPP paths. Its full
transcript is committed as evidence so the checks and outcomes remain reviewable.
