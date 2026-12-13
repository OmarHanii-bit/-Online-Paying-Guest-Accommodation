# Execution Guide — Online Paying Guest Accommodation (Phase 2)

**Project:** Online Paying Guest Accommodation (OPGA) — Java 21 / Spring Boot 3.5 Rebuild  
**Version:** 2.0 (Phase 2)  
**Date:** 13 December 2026  
**Audience:** Examiners, instructors, and deployment engineers

---

## 1. Prerequisites

| Tool | Minimum Version | Purpose |
|------|----------------|---------|
| JDK | 21 (Eclipse Adoptium recommended) | Compile and run the application |
| MySQL | 8.x or MariaDB 10.4+ | Relational database (`pg_accommodation`) |
| Git | 2.x | Clone the repository |
| Web browser | Evergreen (Chrome, Edge, Firefox) | Test the UI (desktop & mobile) |

> **Note:** Maven is **not** required to run the pre-built JAR, but is required to rebuild from source.

---

## 2. Clone the Repository

```powershell
git clone https://github.com/OmarHanii-bit/-Online-Paying-Guest-Accommodation.git
cd "-Online-Paying-Guest-Accommodation"
```

---

## 3. Database Setup

Create the database and a dedicated user:

```sql
CREATE DATABASE pg_accommodation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'opga'@'localhost' IDENTIFIED BY 'opga_pass';
GRANT ALL PRIVILEGES ON pg_accommodation.* TO 'opga'@'localhost';
FLUSH PRIVILEGES;
```

---

## 4. Configure the Application

Copy the environment template and adjust credentials:

```powershell
copy .env.example .env
```

Edit `.env` (or set environment variables):

| Variable | Example Value | Description |
|----------|---------------|-------------|
| `DB_URL` | `jdbc:mysql://localhost:3306/pg_accommodation?useSSL=false&serverTimezone=UTC` | JDBC URL |
| `DB_USER` | `opga` | Database username |
| `DB_PASS` | `opga_pass` | Database password |
| `PORT` | `8080` | HTTP port |
| `UPLOAD_DIR` | `uploads` | Listing photo storage directory |
| `SECURE_COOKIES` | `false` | Set `true` behind HTTPS |

Load variables in PowerShell:

```powershell
Get-Content .env | ForEach-Object { if ($_ -match '^(\w+)=(.*)$') { $env:$matches[1] = $matches[2] } }
```

---

## 5. Run the Application

### Option A — Pre-built JAR (fastest)

```powershell
java -jar target/opga.jar
```

Open <http://localhost:8080>.

### Option B — Rebuild from Source (if Maven is installed)

```powershell
mvn clean package
java -jar target/opga.jar
```

---

## 6. Verify the Application

### 6.1 Smoke Test Checklist

| # | Action | Expected Result |
|---|--------|-----------------|
| 1 | Open <http://localhost:8080> | Home page loads with latest listings (dark theme) |
| 2 | Click "Register" | Registration form appears |
| 3 | Register a new account | Redirect to login with success message |
| 4 | Log in with credentials | Redirect to listing search |
| 5 | Search by area/currency/price | Filtered results shown |
| 6 | Open a listing detail | Photos, price, map links, contact hidden |
| 7 | Click "I'm interested" (signed in) | Owner phone/email revealed |
| 8 | Submit a rating (1–5 stars) | Rating saved, average updated |
| 9 | Switch language to Arabic | Page flips to RTL, Arabic text |
| 10 | Switch theme to light | UI changes to light theme |
| 11 | Create a listing (owner role) | Listing appears in search |
| 12 | Edit own listing | Changes saved |
| 13 | Change listing status | Status toggles available/reserved/rented |
| 14 | Admin: block/unblock user | User status changes |
| 15 | Admin: remove listing | Listing returns 404 |

### 6.2 Test Credentials (Demo Data)

Import optional demo data:

```powershell
Get-Content demo\demo-data.sql | mysql -u opga --protocol=tcp pg_accommodation
```

| Role | Email | Password |
|------|-------|----------|
| Administrator | `admin@example.test` | `AdminPass123!` |
| Owner | `owner@example.test` | `DemoPass123!` |
| Seeker | `seeker@example.test` | `DemoPass123!` |

---

## 7. Run Automated Tests

If Maven is available:

```powershell
mvn test
```

Expected: **30 tests, 0 failures**, H2 in-memory database (does not touch local MySQL).

---

## 8. Build for Production

```powershell
mvn clean package -DskipTests
java -jar target/opga.jar
```

For Docker deployment, see [`docs/deployment.md`](docs/deployment.md).

---

## 9. Directory Reference

| Path | Purpose |
|------|---------|
| `src/main/java/com/opga/` | Java source (MVC: controllers, services, domain, config) |
| `src/main/resources/templates/` | Thymeleaf HTML views (Obsidian Black design) |
| `src/main/resources/static/css/obsidian.css` | Custom dark-design stylesheet |
| `src/main/resources/static/vendor/bootstrap/` | Vendored Bootstrap 5.3.3 (offline) |
| `src/main/resources/db/migration/` | Flyway schema migrations (7 tables) |
| `demo/demo-data.sql` | Optional fictional demo seed |
| `docs/SRS.md` | Software Requirements Specification (Phase 2) |
| `docs/design.md` | Architecture and design patterns |
| `docs/diagrams/` | Draw.io + PlantUML diagrams and PNG renders |
| `docs/evidence/` | Test logs, smoke results, screenshots, demo video |
| `target/opga.jar` | Pre-built executable JAR |

---

## 10. Troubleshooting

| Issue | Fix |
|-------|-----|
| `Access denied for user` | Verify `DB_USER`/`DB_PASS` and that the user exists in MySQL |
| `Unknown database 'pg_accommodation'` | Create the database first (see §3) |
| Port 8080 already in use | Set `PORT=8081` environment variable |
| Photos not saving | Ensure `UPLOAD_DIR` exists and is writable |
| Arabic text appears as boxes | Ensure Noto Sans Arabic loads or use system fallback |
| Styles missing | Verify `vendor/bootstrap/` and `obsidian.css` are present |

---

## 11. Support

- SRS: [`docs/SRS.md`](docs/SRS.md)
- Design & Patterns: [`docs/design.md`](docs/design.md)
- Jira Traceability: [`docs/jira.md`](docs/jira.md)
- Deployment: [`docs/deployment.md`](docs/deployment.md)
- Test Report: [`docs/test-report.md`](docs/test-report.md)

---