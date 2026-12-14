# Online Paying Guest Accommodation

A complete rebuild of the Online Paying Guest Accommodation system in **Java 21 and Spring Boot 3.5**.
The application lets seekers find and shortlist rooms, lets owners publish and manage listings, and
gives administrators moderation and reporting tools. The interface uses the **Obsidian Black** design
system, supports six languages (including Arabic RTL), and ships with a dark and light theme.

The PHP application has been removed from the working tree. Its complete history is still available
in Git, and the rebuild is documented in [`docs/migration-report.md`](docs/migration-report.md).

## Stack

| Layer | Technology |
| --- | --- |
| Language | Java 21 |
| Framework | Spring Boot 3.5.16, Spring MVC |
| Security | Spring Security 6, BCrypt (cost 12), CSRF, role and ownership checks |
| Persistence | Spring Data JPA, Hibernate 6, Flyway |
| Database | MySQL 8 or MariaDB 10.4+ |
| Views | Thymeleaf, Bootstrap 5.3.3 (vendored), custom `obsidian.css` |
| Validation | Jakarta Bean Validation |
| Build | Maven 3.9+ |
| Tests | JUnit 5, Spring Boot Test, MockMvc, H2 in MySQL mode |

## Features

- Registration, login, logout, profile editing and password change.
- Listing create, edit, photo upload, status changes and deletion with ownership checks.
- Search by area, room type, currency and price range, with sorting and pagination.
- Listing detail pages with owner contact disclosure only after a seeker expresses interest.
- Ratings for the listing and the owner, with aggregate scores and duplicate prevention.
- Owner workspace: listings, interest lists and dashboard counts.
- Admin workspace: user block/unblock/delete, listing removal, platform counts.
- Saved searches, notification preferences and language/theme preferences.
- Six languages: English, Arabic, French, Italian, German and Spanish, with full RTL layout for Arabic.
- Responsive Obsidian Black UI with accessible focus states and a no-JavaScript fallback.

## Quick start

### Prerequisites

- JDK 21 (`java -version`)
- Maven 3.9+ (`mvn -version`)
- MySQL 8 or MariaDB 10.4+ running locally

### 1. Create the database

```sql
CREATE DATABASE pg_accommodation_java
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Flyway creates every table on first start. Hibernate does not alter the schema
(`spring.jpa.hibernate.ddl-auto=none`).

### 2. Configure the connection

The defaults target `root` with no password on `127.0.0.1:3306`. Override them with environment
variables or copy [`.env.example`](.env.example) into your shell. Do not commit real credentials.

```powershell
$env:DB_URL = "jdbc:mysql://127.0.0.1:3306/pg_accommodation_java?useUnicode=true&characterEncoding=utf8&serverTimezone=UTC"
$env:DB_USER = "root"
$env:DB_PASS = ""
```

### 3. Run

```powershell
mvn spring-boot:run
```

or build the executable JAR:

```powershell
mvn clean package
java -jar target/opga.jar
```

Open <http://localhost:8080>.

### 4. Optional demo data

The seed is fictional and intended for demonstrations only. Start the application once so Flyway can
create the schema, then import it:

```powershell
Get-Content demo\demo-data.sql | mysql -u root --protocol=tcp pg_accommodation_java
```

| Role | Email | Password |
| --- | --- | --- |
| Administrator | `admin@example.test` | `AdminPass123!` |
| Owner | `owner@example.test` | `DemoPass123!` |
| Seeker | `seeker@example.test` | `DemoPass123!` |

The seed is **not** loaded automatically and no default account exists in a fresh production
database. Change or remove demo accounts before exposing a demo instance publicly.

### 5. Tests

```powershell
mvn test
```

The suite uses an isolated H2 database in MySQL compatibility mode and does not touch your local
MySQL data. See [`docs/test-report.md`](docs/test-report.md) for the latest recorded results.

## Configuration

| Variable | Default | Purpose |
| --- | --- | --- |
| `PORT` | `8080` | HTTP port |
| `DB_URL` | local `pg_accommodation_java` | JDBC URL |
| `DB_USER` | `root` | Database user |
| `DB_PASS` | empty | Database password |
| `UPLOAD_DIR` | `uploads` | Directory for listing photographs |
| `SECURE_COOKIES` | `false` | Set to `true` behind HTTPS |
| `THYMELEAF_CACHE` | `true` | Disable during template development |

Uploaded files are written outside the JAR. On a container platform, mount a persistent volume and
point `UPLOAD_DIR` at it. See [`docs/deployment.md`](docs/deployment.md).

## Project layout

```text
src/main/java/com/opga/
  config/         Security and web configuration
  domain/         JPA entities, enums and enum converters
  repository/     Spring Data repositories and listing specifications
  service/        Transactional business rules
  security/       UserDetailsService, principal and account-status filter
  i18n/           JSON message source, locale resolver and message service
  web/            MVC controllers, forms and view models
src/main/resources/
  db/migration/   Flyway schema
  i18n/           Arabic, German, Spanish, French and Italian catalogues
  templates/      Thymeleaf views
  static/         Obsidian CSS, progressive-enhancement JS, local Bootstrap
src/test/java/    Service, i18n, storage and HTTP-flow tests
demo/             Optional fictional demo seed
docs/             SRS, design, migration, testing, deployment and diagrams
```

## Documentation

- [Documentation index](docs/README.md)
- [Software requirements specification](docs/SRS.md)
- [Architecture and design](docs/design.md)
- [Migration report](docs/migration-report.md)
- [Test report](docs/test-report.md)
- [Deployment and free hosting](docs/deployment.md)
- [Jira traceability](docs/jira.md)
- [Diagram album](docs/diagrams/README.md)

## Security notes

- Passwords are hashed with BCrypt cost 12; no password is logged or stored in plain text.
- Every state-changing request uses Spring Security's CSRF protection.
- Authorization combines URL rules with ownership checks in the service layer.
- Blocked accounts are rejected at login and invalidated by `AccountStatusFilter` during a session.
- Uploads are limited to 5 MB per file, 5 photos per listing, and are validated by content type and
  decoded image content before being stored under generated file names.
- Security headers include CSP, `X-Content-Type-Options`, referrer policy and frame restrictions.
- Set `SECURE_COOKIES=true` and terminate TLS at a reverse proxy in production.

## Status

Implementation and local verification are complete: **33 automated tests**, **69 HTTP smoke
checks** (2026-12-11) and **13/13 Playwright E2E checks** (2026-12-14) passed. The repository is
pushed to GitHub and its Java CI workflow completed successfully. Jira remote synchronisation and
public deployment have not been performed because no authorised credentials or hosting account
were available.

## Phase 2 Documentation

| Document | Path |
|----------|------|
| Execution guide | [`docs/EXECUTION-GUIDE.md`](docs/EXECUTION-GUIDE.md) |
| Changes log (Phase 1 → Phase 2) | [`docs/CHANGES-LOG.md`](docs/CHANGES-LOG.md) |
| Project explanation (top-to-bottom) | [`docs/EXPLANATION.md`](docs/EXPLANATION.md) |
| Team roles | [`docs/TEAM-ROLES.md`](docs/TEAM-ROLES.md) |
| Project checklist & scale ranking | [`docs/PROJECT-CHECKLIST.md`](docs/PROJECT-CHECKLIST.md) |
| Diagram album | [`docs/diagrams/README.md`](docs/diagrams/README.md) |
| Print-ready poster (60×100 cm) | [`POSTER.html`](POSTER.html) · [`PDF`](docs/poster/OPGA-Phase2-Poster-60x100.pdf) · [`PNG`](docs/poster/OPGA-Phase2-Poster-60x100.png) |

## Evaluation Sheet Readiness (Phase 2)

| Criterion | Status |
|-----------|--------|
| IEEE SRS + Jira Required | ✅ Complete |
| Functional Requirements (21/21) | ✅ Complete |
| Non-Functional Requirements (14/14) | ✅ Complete |
| Use-Case Diagrams + descriptions | ✅ Complete |
| Activity Diagrams | ✅ Complete |
| Database Specification (ERD + Tables) | ✅ Complete |
| Class Diagram (Updated) | ✅ Complete |
| Sequence Diagrams + SSDs | ✅ Complete |
| System Architecture + Patterns | ✅ Complete |
| Implementation Class Diagram (MVC) | ✅ Complete |
| Front End Design (HTML, Bootstrap) | ✅ Complete |
| 9 Modules (exceeds 5 minimum) | ✅ Complete |
| Test cases + manual execution + video | ✅ Complete |
| Discussion | ✅ Complete |
| Bonus: 2+ design patterns | ✅ Complete |
| Bonus: Object + Communication Diagrams | ✅ Complete |
| Bonus: GitHub usage | ✅ Complete |
| Bonus: Responsive design | ✅ Complete |
| Bonus: Project poster | ✅ Complete |
those steps require accounts and authorization that were not available in this environment.
