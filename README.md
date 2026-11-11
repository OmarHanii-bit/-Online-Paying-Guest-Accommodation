# Online Paying Guest Accommodation

A PHP 8 and MySQL MVC application for finding and listing longer-term paying-guest accommodation.

## Features

- Search and browse available rooms by area, room type, currency and price range; prices stay in each listing's own currency and are never converted.
- Listing management: create, edit and delete a listing, up to five photos, and an available / reserved / rented status.
- Interest and contact disclosure: a seeker records interest once and only then sees the owner's e-mail and phone.
- Community and demo ratings for a listing and its owner, shown separately and never merged.
- Administration: overview counts, user block/unblock/delete, and listing removal.
- Settings (`action=settings`, signed-in only), with a section menu:
  - Appearance — light or dark, stored per account and applied to every page through Bootstrap 5.3's `data-bs-theme` on `<html>`.
  - Language — English, Arabic, French, Italian, German or Spanish can be selected and stored for the account and browser; Arabic is right-to-left. All six catalogues ship complete (215 strings each), so the whole interface, including flash messages and validation errors, renders in the chosen language; `php tools/check-languages.php` proves no string is missing.
  - Notifications — interest, rating and new-listing switches; the values are stored, nothing is sent, because no mail server is configured.
  - Saved searches — save the filters currently on the search page under a label, re-open them from the list, remove them; re-using a label updates that row instead of cloning it.
  - Inbox — the number of interests waiting on your own listings; there is no private-message store, so this is the whole inbox.
  - Plan — one free plan. All app features are available to every user; there are no paid tiers or billing.

## Requirements

- PHP 8.2 with PDO MySQL, Fileinfo, and mbstring extensions
- MySQL 8.0+ (or a compatible MariaDB release)
- A web server configured to use `public/` as its document root

PHP 8.2 is the version the brief names and the version `tools/doctor.php` accepts; the code itself
uses nothing newer than 8.0.

## Setup

1. Create a MySQL database and import [`database/schema.sql`](database/schema.sql) — it holds all seven tables, `user_preferences` and `saved_searches` included.
   If you already imported the older schema, instead import [`database/migrations/001_add_reserved_listing_status.sql`](database/migrations/001_add_reserved_listing_status.sql) once to add the `reserved` status.
   If you already applied migration 001, also import [`database/migrations/002_add_listing_currency.sql`](database/migrations/002_add_listing_currency.sql) once. Existing listings will default to EGP.
   If you already applied migration 002, import [`database/migrations/003_add_listing_ratings.sql`](database/migrations/003_add_listing_ratings.sql) once.
   If you already applied migration 003, import [`database/migrations/004_add_user_preferences.sql`](database/migrations/004_add_user_preferences.sql) and [`database/migrations/005_add_saved_searches.sql`](database/migrations/005_add_saved_searches.sql) once — they add the two tables the Settings screen needs. Then apply [`database/migrations/006_add_user_language.sql`](database/migrations/006_add_user_language.sql) to add the language column the interface selector writes. All migrations are additive.
   To show a public fictional sample listing and ratings, optionally import [`database/demo_listing.sql`](database/demo_listing.sql), then [`database/demo_neighbourhood_listings.sql`](database/demo_neighbourhood_listings.sql), then [`database/demo_ratings.sql`](database/demo_ratings.sql). The middle script adds twelve rooms in Mokattam, Uptown Cairo, Maadi, Mivida, Mountain View, Zamalek twice, Nasr City, Sheikh Zayed, 6th of October, Sheraton Heliopolis and Heliopolis so the area search returns something recognisable. All three are safe to run again; the sample host is a non-login fixture with placeholder contact details, and every listing title ends in `(Demo Data)` because none of it is rentable.
   The migrations and the three fixtures carry no `USE` statement: name the database on the command line (`mysql -u root --protocol=tcp pg_accommodation < file`), because a `USE` inside the file would override that argument and write into whichever schema it names. `database/schema.sql` is the exception — it creates `pg_accommodation` itself, so it is a one-time load for that schema and not a tool for building a differently named copy.
   `.vscode/tasks.json` splits the two paths. `db: rebuild from schema.sql + demo data` is the fresh install: schema plus the three fixtures. `db: upgrade an older database (migrations 001-006)` is the other path; adding a migration only means dropping a file in `database/migrations/`.
2. Set the environment variables below for the PHP process:

   | Variable | Required | Default |
   |---|---:|---|
   | `DB_HOST` | No | `127.0.0.1` |
   | `DB_PORT` | No | `3306` |
   | `DB_NAME` | No | `pg_accommodation` |
   | `DB_USER` | No | `root` |
   | `DB_PASS` | No | empty |
   | `APP_BASE_URL` | No | empty (root URL) |
   | `APP_ENV` | No | `production` |

3. Ensure `public/uploads/` exists and is writable by the PHP process.
4. Serve it. For a quick local check, run `php -S 127.0.0.1:8000 -t public` from the project root and open `http://127.0.0.1:8000`. For the setup the brief expects, see [Run it under XAMPP Apache](#run-it-under-xampp-apache) below.
5. Register a user, then promote the account to administrator by setting its `role` to `admin` in the `users` table. Do this only for a trusted account.
6. Check the setup before you trust anything else: `php tools/doctor.php`. It answers the five questions the app itself asks on every request, and prints the command that fixes any row that fails.

The application intentionally does not ship with default credentials or a seeded administrator. Configure HTTPS and secure database credentials before deployment.

## When a page does not load

A missing prerequisite used to look like a dead button: the search page a guest sees needs no
preferences query, so the first request that reads the new column failed, and the error page that
followed tried to translate itself with the same broken database and printed nothing. Both halves
are fixed, and neither depends on noticing the server log:

- **In the browser.** Any request that fails because of the machine rather than the code now
  returns a page that names the cause ("The database is missing the `language` column the app
  reads"), gives the exact command, and lists the five setup checks with a tick or a cross. A
  failure that is not about the setup keeps the ordinary generic message. Set `APP_ENV=development`
  to add the server's own words to the page; on a public URL they stay in the log, never in HTML.
- **On the command line.** `php tools/doctor.php` (also the VS Code task
  `php: check the setup (doctor)`) prints the same five rows and exits non-zero when any fails:

  ```
  [OK  ] PHP 8.2 or newer
  [OK  ] pdo_mysql extension
  [OK  ] Database server at 127.0.0.1:3306
  [OK  ] Database "pg_accommodation" schema
  [OK  ] public/uploads is writable
  ```

Both read the same unit, [`app/Core/Diagnostics.php`](app/Core/Diagnostics.php), which never
touches the database it is reporting on and never throws: a report that failed would leave exactly
the blank page it exists to replace. The schema row is the useful one — it compares the database
against every table and column the code reads and names the migration file that is missing.

## Run it under XAMPP Apache

`php -S` is fine for your own machine, but it ignores `.htaccess`, so the guard that stops a
uploaded photo being executed as PHP does not apply there. Apache does apply it. Rather than
editing XAMPP's shared `conf\httpd.conf`, [`tools/apache/httpd-pg.conf`](tools/apache/httpd-pg.conf)
runs the app from its own config on port 8080:

```sh
C:/xampp/apache/bin/httpd.exe -d C:/xampp/apache \
  -f "<repo>/tools/apache/httpd-pg.conf" -t          # check it
C:/xampp/apache/bin/httpd.exe -d C:/xampp/apache \
  -f "<repo>/tools/apache/httpd-pg.conf"             # serve it; Ctrl+C stops it
```

Then open `http://localhost:8080/pg/`. Edit one line of that file — `Define PG_ROOT`, the folder
that holds `app/`, `public/` and `database/`. To publish it on the XAMPP port instead, change
`Listen 8080` to `Listen 80`, or move the `Alias`, `<Directory>` and `SetEnv` blocks into
`conf/extra/httpd-xampp.conf` and start Apache from the XAMPP control panel.

This was run against Apache 2.4.58 with PHP 8.2.12 from this XAMPP install, and the following were
read off the responses rather than assumed: `GET /pg/` → `200` with `href="/pg/index.php?action=login"`
and `href="/pg/assets/style.css"`; `GET /pg/assets/style.css` → `200`; `GET /pg/uploads/` → `403`,
which is the `.htaccess` the dev server ignores; a login `POST` with no `_csrf` → `400` "Invalid
request token."; `GET /pg/../app/Core/Database.php` → `404`, because only `public/` is exposed.

Two lines in that config are easy to omit and fatal without:

- `PHPIniDir "C:/xampp/php"` — without it mod_php loads no extensions and every page dies with
  `PDOException: could not find driver` before rendering. This is what happened on the first run.
- `DirectoryIndex index.php` — Apache's default looks for `index.html`, so `/pg/` alone returns
  `404` while `/pg/index.php` still works.

`SetEnv APP_BASE_URL /pg` is what makes the subfolder work: `url()` and `redirect()` read it, so
without it the page loads with no CSS and every form posts to the wrong place.

## Open it in VS Code

`File > Open Folder` on the repository root — there is no build step, no `npm install`, no Composer install. The workspace ships four shared `.vscode` files so every member gets the same behaviour:

- **`extensions.json`** — VS Code offers to install Intelephense (PHP intelligence), PHP Debug, PlantUML, Draw.io Integration, SQLTools.
- **`settings.json`** — points the PHP validator at `C:/xampp/php/php.exe`. Change that one line if your XAMPP lives elsewhere or you are on macOS/Linux.
- **`tasks.json`** — Terminal > Run Task... gives you `php: lint all files`, `php: prove comments changed no code`, `php: check translation catalogues`, `php: check the setup (doctor)`, `php: dev server (public/)`, `db: rebuild from schema.sql + demo data`, `db: upgrade an older database (migrations 001-006)`, `db: drop pg_accommodation` (destructive), `docs: rebuild the printable draft`, and the three diagram tasks. The Windows variants call the XAMPP binaries by absolute path because XAMPP does not add them to `PATH`.
- **`launch.json`** — `Open the running app` starts Chrome against `http://127.0.0.1:8000`. Step-through debugging needs Xdebug enabled in `php.ini`, which stock XAMPP does not do.

## Share the project with your team

The repository is the deliverable, so teammates need the code, not your running machine. Three levels, cheapest first:

**1. Git + GitHub (required by the brief — do this first).** From the project root:

```bash
git init
git add .
git commit -m "Online Paying Guest Accommodation: PHP 8 MVC + MySQL, docs and diagrams"
git branch -M main
# on github.com: create a *private* repository, then
git remote add origin https://github.com/<your-account>/<repo-name>.git
git push -u origin main
```

Every teammate runs `git clone`, then the Setup steps above. `git pull` afterwards keeps everyone on the same commit, and the commit history is the evidence of who did which module.

**1b. A teammate's first commit.** This is what the *Instructions to students* row checks with `git shortlog -sne`: every member appearing as an author at least once. It cannot be done from the project owner's machine, because the identity in `git config` is what becomes the author. Each teammate, once they have been added as a collaborator (GitHub → the repository → Settings → Collaborators → Add people):

```bash
git clone https://github.com/<your-account>/-Online-Paying-Guest-Accommodation.git
cd ./-Online-Paying-Guest-Accommodation
git config user.name  "Their Registered Name"
git config user.email "the address their GitHub account uses"
```

Paste the URL from the repository's **Code** button rather than typing it. The `./` before the folder name is not decoration: the repository's directory starts with a hyphen, so a bare `cd -Online-Paying-Guest-Accommodation` is parsed as options and fails with `cd: -O: invalid option`.

Then they make their own change — one of the open rows carrying their name on the board — and publish it:

```bash
git pull --rebase origin main
git add <only the files they changed>
git status
git commit -m "OPGA-142 design and run the FR-16 test case"
git push origin main
```

Three conventions, both because they are honest and because a grader can verify them. The issue key goes at the **start of the subject line** (`OPGA-142 …`), which is what links the commit to the board. Never use a Smart Commit transition (`done #OPGA-142`): one keystroke moves somebody else's row on the sprint board. And `git status` before `git add`, never `git add -A`, so a commit carries the person's own work and nothing else.

What does not earn the row: reformatting someone else's file, a commit the owner writes and attributes to a teammate, or a commit dated after the deadline for work submitted before it — history is dated and cannot be back-filled.

**2. Same Wi-Fi, no hosting.** One person serves the app to the whole group:

```bash
php -S 0.0.0.0:8000 -t public
ipconfig   # read the IPv4 address, e.g. 192.168.1.23
```

Teammates open `http://192.168.1.23:8000`; they need no database import of their own, because your PHP and MySQL answer every request. One step is easy to miss: Windows ships no inbound allow rule for `php.exe`, so a colleague's browser just times out. Add it once from an **elevated** prompt:

```bat
netsh advfirewall firewall add rule name="PG Accommodation 8000" dir=in action=allow protocol=TCP localport=8000
```

Re-read the IPv4 address with `ipconfig` after every Wi-Fi reconnect — it changes. `php -S` is a development server: it serves a handful of people, not a lecture room.

**3. Anywhere, for the demo video.** A temporary public HTTPS URL from the same machine, no deploy:

```bash
cloudflared tunnel --url http://localhost:8000    # prints an https://<words>.trycloudflare.com URL
```

`cloudflared` is not installed by default; it is a single executable from the Cloudflare GitHub releases, needs no administrator rights, and `Ctrl+C` ends the tunnel. Treat the generated URL as a secret and keep it short-lived: a public tunnel exposes the login form and every listing's contact details. Serve it from a demo database, not your working one — `database/schema.sql` and the fixture files all say `USE pg_accommodation`, so load a copy of them into a separate schema and start the server with `DB_NAME=pg_accommodation_demo`.

**4. Permanently, on a real web server.** Point the document root at `public/` and export `APP_BASE_URL` (or `SetEnv APP_BASE_URL /subfolder` under Apache). Prefer Apache over `php -S` for anything reachable by other people: the upload guard is `public/uploads/.htaccess`, and the PHP development server ignores `.htaccess` entirely while Apache enforces it.

**5. Chosen hosted target: Railway.** The repository includes an Apache/PHP Dockerfile that listens on Railway's injected `PORT` and serves only `public/`. Push the repository to GitHub, create a Railway project from it, add a MySQL service, and set the application service variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` from that service's connection values. Import `database/schema.sql` once into a dedicated demo database, then optionally load only the fictional demo fixtures. Attach a persistent Railway volume at `/var/www/html/public/uploads` so uploaded photos survive redeployments. Generate a Railway domain and share it only after confirming the app uses the demo database and production-mode settings. This workspace has no Railway account or credentials, so no public URL has been provisioned yet.

**6. InfinityFree shared hosting.** The app can be placed with its PHP code outside the public web root. Build a minimal upload tree with `C:/xampp/php/php.exe tools/deploy/prepare-infinityfree.php`. In `build/infinityfree/config/database.php`, enter the MySQL host, database name, username and hosting-account password from the hosting panel; this file is ignored by Git. Using FTP, upload the `app/` and `config/` directories beside the remote `htdocs/` directory, then upload the *contents* of `build/infinityfree/htdocs/` into `htdocs/`. Do not upload the repository, `database/`, `docs/`, or the real `public/uploads/` contents. Test the site over HTTPS and verify listing creation and photo upload before sharing the URL. The hosting account password was exposed during setup and must be rotated before deployment.

Do not put real user data or a production database on a shared host: keep PHP code and database configuration outside the public web root, and never commit database credentials.

Diagrams travel with the clone: `docs/diagrams/svg|png` are ready to paste into the report, `docs/diagrams/src/*.puml` is the source, and `docs/diagrams/drawio/*.drawio` opens in [diagrams.net](https://app.diagrams.net) or Draw.io desktop (File → Open from → Device) for anyone who wants to edit one. Nothing needs a plugin to *view* the report. See [`docs/diagrams/README.md`](docs/diagrams/README.md) for the commands that regenerate all three formats and prove they agree.

## Modules

| ID | Module |
|---|---|
| M1 | Authentication and account (register, log in/out, profile, password) |
| M2 | Listing management (create, edit, delete, status, photo upload, My listings) |
| M3 | Search and discovery (area, room type, currency and price-range filters, save-this-search form) |
| M4 | Interest and contact disclosure (express interest, owner interest review) |
| M5 | Community and demo ratings (listing and owner scores, separate aggregates) |
| M6 | Administration and moderation (counts, user block/unblock/delete, listing removal) |
| M7 | Core infrastructure (front controller with 25 routes, PDO singleton, helpers, `Diagnostics` setup reporter, layout and the three partials) |
| M8 | Database and migrations (schema, migrations 001–006, demo fixtures, upload protection) |
| M9 | Settings and saved searches (appearance, six complete language catalogues, notification switches, saved searches, inbox, plan) |

## Documentation map

| Document | Contents |
|---|---|
| [`docs/project-overview.md`](docs/project-overview.md) | Short project report (idea, functionality, similar applications, platform, and editable five-member role table) |
| [`docs/SRS.md`](docs/SRS.md) | IEEE-style SRS: FR-01–18, NFR-01–13, user requirements, hardware figures, glossary, system evolution, alphabetical index, traceability, and editable team roles |
| [`docs/design.md`](docs/design.md) | §1 use-case diagram, §2 activity diagrams (incl. §2.6 swimlane), §3 sequence diagrams and SSDs (incl. §3.9 combined fragments and §3.10 the language change), §4 ER diagram and logical relationship model, §5 database specification, §6–§7 class diagrams, §8 object diagram, §9 communication diagram, §10 system architecture, applied patterns and deviations D-1–D-11 (D-9 closed), §11 front-end design for all functions (14 screens incl. S-14 Settings), §12 module inventory and editable team roles (M1–M9), §13–§14 all 40 test cases with executed results TR-01–TR-12, §15 state machine diagrams, §16 relationship coverage matrix, §17 Level 0/1 data-flow diagrams |
| [`docs/use-case-diagram.puml`](docs/use-case-diagram.puml) | Full use-case diagram with include/extend relations |
| [`docs/diagrams/`](docs/diagrams/README.md) | All 35 diagrams in PlantUML source (`src/`), rendered SVG/PNG, and editable Draw.io pages (`drawio/`), including two data-flow diagrams. Includes regeneration and consistency-check scripts. |
| [`docs/demo/`](docs/demo/README.md) | Test-execution evidence for `TR-09`–`TR-12`: two WebM recordings of the browser run, 21 full-page screenshots, the machine-readable verdicts, and the Playwright script that produced them. |
| [`docs/CHECKLIST.md`](docs/CHECKLIST.md) | Submission checklist mapping every Phase 1 / Phase 2 evaluation-sheet line, and every instruction to students, to the file that satisfies it — with status, points at risk, and the ordered blocker list. |
| [`docs/PHASE-1.md`](docs/PHASE-1.md) | One-page Phase 1 handout for the team: each evaluation-sheet line with its points, the identifiers it must carry (FR, NFR, UC, figure and table numbers), where each already sits in `docs/IEEE-SRS-Phase1.docx`, and an owner column to fill when the roles are partitioned. No status markers — those stay in `CHECKLIST.md`. |
| [`docs/report-print.html`](docs/report-print.html) | The three documents above assembled into one responsive A4 print-ready draft (cover page, page breaks, all 35 diagrams embedded as rendered PNGs). On phones and PCs, diagrams scale to the page and open full-size when tapped/clicked; print pages use portrait or landscape sizing. Open it in a browser and use Print → Save as PDF. Regenerate it with the `docs: rebuild the printable draft` task, or `php tools/make-print-draft.php` — editing the HTML by hand is overwritten on the next run. |
| [`docs/IEEE-SRS-Phase1.docx`](docs/IEEE-SRS-Phase1.docx) and [`docs/IEEE-SRS-Phase2.docx`](docs/IEEE-SRS-Phase2.docx) | The two IEEE-template reports are generated from the Markdown. Phase 1 carries all 35 diagrams drawn inline and must fit a 40-page ceiling, which [`tools/check-page-budget.py`](tools/check-page-budget.py) enforces; Phase 2 cites the same 35 as plates in [`docs/IEEE-Diagrams-Album.docx`](docs/IEEE-Diagrams-Album.docx). Phase 1 contains the requirements and data-flow diagrams; Phase 2 contains verification, the 40-row test-case table, 12 test reports, and evidence inventory. Both carry the glossary; Phase 1 cites the alphabetical index to `docs/SRS.md` §14 instead of printing it, and Phase 2 still prints it as Appendix D. Rebuild with `docs: rebuild the IEEE Word reports` or `python tools/make-ieee-docx.py --phase 1|2|both [--figures embedded|album]`; `--figures embedded` is the default and the only mode Phase 1 ships in. Both reports include the same five-member role template, already filled from `docs/SRS.md` §11. Open in Word and press Ctrl+A then F9 to refresh the contents page. |
