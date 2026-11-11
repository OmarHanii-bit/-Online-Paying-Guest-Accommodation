# Software Requirements Specification
## Online Paying Guest Accommodation

### Document control

| Field | Value |
|---|---|
| Version | 1.7 |
| Status | Phase 2 baseline, revised for the Settings and saved-search feature and the five-member roster — aligned with the delivered system |
| Intended audience | Student project team, teaching assistant, testers |
| System boundary | Browser-based application, PHP server, MySQL database |
| Related documents | `design.md` (diagrams, architecture, front-end design, modules, test cases), `project-overview.md`, `use-case-diagram.puml` |
| Team roles | §11 |
| Prepared by | Omar Hani Mohamed (692400470, F1); Haneen Hany (692400805, H2); Mohamed Yehya (692501131, F1); Mohamed Ahmed Ali (692400656, H1); Khaled Shreef (692400266, F4) |
| Institution / course | Software Engineering |
| Course instructor | DR. Heba Hamdi; DR. Amira Mohey |

### Revision history

Edit this table, not the generated Word file: `python tools/make-ieee-docx.py` copies it into the
front matter of both IEEE reports, so anything typed only into the `.docx` is lost at the next build.

| Name | Date | Reason For Changes | Version |
|---|---|---|---|
| Mohamed Ahmed Ali (692400656, H1) | 28 October 2026 | Phase 1 baseline — the requirements specification submitted for Phase 1 approval. | 1.0 |
| Mohamed Yehya (692501131, F1) | 29 October 2026 | Phase 2 baseline — the requirements the implemented system satisfies: currency-aware search, listing status control, community and demo ratings. | 1.1 |
| Haneen Hany (692400805, H2) | 30 October 2026 | Settings, saved searches, map links and the interest count; interface language across six catalogues; the named-cause setup reporter. | 1.2 |
| Omar Hani Mohamed (692400470, F1) | 6 November 2026 | Reformatted into the IEEE SRS template as the Phase 1 requirements and design report, and Phase 2 verification report. | 1.2 (IEEE) |
| Khaled Shreef (692400266, F4) | 11 November 2026 | Joins the roster as test-execution support and takes the two requirements that still have no executed case — FR-16 (listing map links) and FR-17 (the interest count) — together with the full suite re-run before hand-in. The two cases are on the Scrum board as OPGA-143 and OPGA-146, both To Do, and no already-submitted work is re-attributed to him. | 1.3 |
| Omar Hani Mohamed (692400470, F1) | 11 November 2026 | Carries the five-member roster into every graded source — §11 here, `design.md` §12.2, `project-overview.md` §5 and both generated IEEE reports — re-measures the week-5 report against the 200–500 word limit, and records Khaled Shreef's two cases as the only rows on the Scrum board assigned to him. | 1.4 |
| Omar Hani Mohamed (692400470, F1) | 11 November 2026 | Scrum-board attribution closed against real accounts rather than labels: all 169 rows now sit on an account created from each member's own address, `assignee is EMPTY` returns 0 and 0 rows contradict their own `owner-*` label, and the three roll-number invites carry 0 rows each. Khaled Shreef's two gap cases are recorded against him, `README.md` gains the teammate first-commit handout, and Appendix C now lists the outstanding contribution commits as a to-be-determined item. | 1.5 |
| Omar Hani Mohamed (692400470, F1) | 11 November 2026 | Moves the 35 analysis and design models out of the Phase 1 report and into a companion album, `IEEE-Diagrams-Album.pdf`, which the report cites plate by plate; replaces the blocks the report only duplicated from `design.md` and `SRS.md` with pointers to them, keeps the seven column-by-column relation tables the Phase 1 sheet scores, and extends Appendix C to every open item from both phases including the two requirements still without an executed case. Phase 1 measures 38 pages, and `tools/check-page-budget.py` fails the delivery above that. | 1.6 |
| Omar Hani Mohamed (692400470, F1) | 12 November 2026 | Draws all 35 analysis and design models inline in the Phase 1 report again — each on its own centred line, capped at 2.2 in tall so every placement still clears the 200 dpi print floor — and meets the ceiling by citing rather than reprinting the screen inventory (`design.md` §11.3), the requirement traceability matrix (§9) and the figure sources (`docs/diagrams/src/index.json`), tightening table rows and shortening figure captions. Appendix C drops the fifth member's approval item; the roster, role table and §6.4 responsibilities already carry Khaled Shreef (692400266, F4). Phase 1 measures 40 pages with 35 inline diagrams at a worst 384 dpi, and `tools/check-page-budget.py` now caps it at 40. | 1.7 |

## 1. Introduction

### 1.1 Purpose
This document defines the requirements for an online paying-guest accommodation system. Version 1.0 was the Phase 1 baseline; version 1.1 records the requirements the implemented system satisfies for Phase 2, including currency-aware search, listing status control, and community and demo ratings; this revision adds the per-account settings delivered since then — appearance, notification preferences, saved searches, listing map links and the interest count on the Settings screen — and the architecture and front-end design that `design.md` documents.

### 1.2 Scope
The system helps students and workers discover longer-term paying-guest rooms near a chosen area. Registered users can publish accommodation details and photos, maintain their account and its settings, and review interest in their posts. Seekers can filter available listings, save the filter set under a name and re-open it later, express interest, and view the owner’s contact details after expressing interest. Administrators moderate user accounts and listings and view system counts.

The system does not process rent payments, verify property ownership, guarantee listing accuracy, provide geolocation routing, or negotiate rental agreements. It also does not deliver notifications, bill any subscription, or carry private messages between users; three declared deviations (D-8, D-10 and D-11 in `design.md` §10.8) record exactly where each of these touches the delivered code, and §2.4 restates them as assumptions.

### 1.3 Definitions
| Term | Definition |
|---|---|
| User | Registered non-administrator account; a user may act as owner and seeker |
| Owner | User who publishes a listing |
| Seeker | User who searches for accommodation and may express interest |
| Listing | A room/accommodation record and its photos |
| Interest | A recorded expression of interest linking a user and a listing |
| CRUD | Create, read, update, and delete operations |
| CSRF | Cross-site request forgery; a request made without the user's intended action |
| Data flow diagram (DFD) | A model of processes, external entities, data stores, and data flows |
| Foreign key | A relational constraint linking a row to a row in another table |
| Functional requirement (FR) | A testable statement of a system capability |
| HTTPS | HTTP protected by transport-layer encryption |
| MVC | Model-View-Controller separation of data access, request handling, and presentation |
| NFR | Non-functional requirement describing a quality or constraint |
| PDO | PHP Data Objects, the database access interface used by the application |
| Personally identifiable information (PII) | Data that can identify or contact a person, such as an email address |
| Preference | One account's stored appearance and notification-switch values |
| Saved search | A named copy of the five search controls, reopenable or removable from the Settings screen |
| Responsive design | A layout that adapts to different screen sizes |
| Session | Server-side state associated with a browser after authentication |
| SQL | Structured Query Language used to query and modify relational data |
| SRS | Software Requirements Specification |
| XSS | Cross-site scripting; execution of untrusted content as browser code |
| Administrator | Authorized account that moderates users and listings |

### 1.4 References and related services
The project brief identifies SpareRoom, Airbnb, and OLX / Property Finder (Egypt) as comparable services. The system’s intended positioning is local paying-guest rooms, longer-term stays, and a simple core experience. These are broad-purpose comparisons, not technical benchmark claims.

### 1.5 Business need and objectives
Students and workers moving to an unfamiliar area need a focused way to discover longer-term rooms, while owners need a simple way to publish availability and review interest. General property and travel services do not specifically target the local paying-guest use case. This student prototype addresses that need by:

1. bringing room discovery, listing publication, and interest in one browser-based system;
2. helping seekers narrow results by area, room type, currency, and price without comparing unlike currencies;
3. letting owners manage their own listings and review interested seekers;
4. protecting account and contact data with authentication, ownership checks, and controlled contact disclosure; and
5. providing a maintainable, testable baseline that can be extended after evaluation.

These are project objectives, not measured commercial outcomes. The prototype does not guarantee listing accuracy, tenant placement, or revenue.

## 2. Overall description

### 2.1 Product perspective
The product is a web application implemented with PHP 8, object-oriented PHP, MVC separation, MySQL, HTML5, CSS3, Bootstrap 5, and JavaScript. XAMPP is the target local development environment; Git/GitHub and draw.io/StarUML are the suggested collaboration and diagram tools.

### 2.2 User classes
| User class | Capabilities |
|---|---|
| Visitor | Browse/search available listings; register or log in |
| Registered user | Manage profile/password; publish/edit/remove listings; set owned listings to available, reserved, or rented; choose the appearance and the notification switches of the account; save, re-open and remove named searches; see the interest count on their listings; express interest; view owner contact after interest; review interests on owned listings |
| Administrator | All administrator functions: overview counts, block/unblock/delete accounts, and remove listings |

### 2.3 Operating environment and constraints
- PHP 8 with PDO MySQL and Fileinfo; MySQL 8 or compatible MariaDB.
- Modern desktop and mobile browsers with HTML form and image-upload support.
- Server-rendered MVC application; public web root is `public/`.
- Database credentials are configured outside source control.
- The project is intended to run locally under XAMPP; deployment requires HTTPS and production-grade configuration.
- **Local hardware, minimum:** a dual-core 2 GHz processor, 4 GB RAM, and 2 GB free disk space for the application, PHP, database, and a small set of test uploads.
- **Local hardware, recommended:** a quad-core 2 GHz or faster processor, 8 GB RAM, and 10 GB free disk space to allow the database, browser, editor, and test evidence to run together. These are planning estimates, not benchmark results; upload storage grows with user content.
- A public deployment additionally needs a persistent database, persistent upload storage, and a TLS-enabled endpoint; a local workstation configuration is not a production capacity claim.

### 2.4 Assumptions and dependencies
- Users provide valid contact details and are responsible for confirming listing information.
- A user account can both post and seek accommodation; there is no separate owner registration class.
- Administrator provisioning is performed by a trusted operator.
- Photo storage is available and writable by the PHP process.
- Currency and rental period are not standardized in the initial scope; the interface must label these explicitly before real deployment.
- Notification delivery assumes a mail or push transport that this deployment does not have, so the switches record intent only (D-8 in `design.md` §10.8).
- The language setting offers English, Arabic, French, Italian, German and Spanish and stores the user's choice. All six catalogues ship complete, so a selection changes the whole interface, and Arabic additionally uses right-to-left layout. User-entered text is not translated.
- The Plan card assumes no billing system: it states the single free plan in static text (D-10).
- The Inbox card assumes the `interests` table as the only message-like store; there is no private-message table, so it reports the interest backlog (D-11).

### 2.5 Declared deviations carried into this revision
The Settings feature ships three partial implementations. They are recorded in `design.md` §10.8 as **D-8** (notification switches persist, nothing is delivered because no mail server is configured), **D-10** (the Plan card is static and there is no billing), and **D-11** (the Inbox counts `interests` rows because there is no private-message store). FR-13…FR-17 are written so that they promise only what the code does; each deviation above bounds what those requirements mean in operation.
**D-9, the Language select, is closed.** The selector is active, persists the choice for the account and the browser, and all six translation catalogues ship complete — 215 strings each, verified by `php tools/check-languages.php`, which fails when a string is missing, stale, or loses a placeholder. Arabic additionally flips the layout to right-to-left. Recorded as TC-34…TC-36 and TR-11 in `design.md`.

### 2.6 Reused software components
The system reuses PHP's PDO MySQL driver for database connectivity, MySQL or compatible MariaDB for relational storage, Bootstrap 5.3 for responsive components and theming, and the browser's HTML, CSS, JavaScript, and form controls. XAMPP packages the local PHP/Apache/MySQL development stack. These components are configured or used by the project; the application does not claim to implement or redistribute them. No payment, mapping SDK, identity-provider, messaging, or notification-delivery component is integrated.

## 3. External interface requirements

### 3.1 User interface
Responsive Bootstrap pages provide navigation, accessible labels, validation feedback, search filters, listing cards, a save-this-search form, a Settings screen (appearance, notification switches, saved searches, inbox count, language and plan cards), account forms, owner/interest tables, and administrator screens. Destructive actions require confirmation. The appearance the account saved is applied through Bootstrap 5.3's `data-bs-theme` attribute on the `<html>` element, so components and the project stylesheet switch together on every page. The language the reader chose is applied through the same element's `lang` attribute, with `dir="rtl"` and Bootstrap's mirrored stylesheet for Arabic; a language selector sits in the navigation bar of every page, so it is reachable without an account.

### 3.2 Software interfaces
- MySQL is accessed through PDO and parameterized SQL statements.
- Prices are stored in the currency selected for each listing; the system does not convert currencies.
- Uploaded images are stored as files; database records reference generated file names.
- The application has no external payment, mapping-API, or identity-provider integration. Listing addresses are offered as plain `https` deep links to Google Maps and Apple Maps, built by `maps_url()` from the stored address string and escaped on output; no key, SDK, or reverse-geocoding call is involved.
- There is no mail or push transport: the notification switches write to `user_preferences` and nothing sends (D-8).

### 3.3 Communications interfaces
The application uses HTTP/HTTPS. Production deployments shall use HTTPS for credentials, session cookies, and contact data.

## 4. System features and functional requirements

FR-01…FR-10 restate the ten functional requirements named in the project brief, tightened so that each one is testable. FR-11…FR-18 were derived during analysis as the design developed; §9 traces each of them to the use case, module, code and test case that deliver it, so none is claimed without an implemented feature behind it.

| ID | Requirement |
|---|---|
| FR-01 | The system shall allow users to register, log in, and log out. |
| FR-02 | The system shall allow authenticated users to view and edit their profile and change their password after verifying the current password. |
| FR-03 | The system shall allow listing owners to create, edit, delete, and set their listings to available, reserved, or rented. |
| FR-04 | Each listing shall include a title, description, positive price with a currency code (EGP, EUR, or USD), area, address, room type, an availability status, and up to five photos. |
| FR-05 | The system shall allow visitors and users to search available listings by area, price range and currency, and room type. |
| FR-06 | The system shall allow an authenticated seeker to express interest in an available listing and then view its owner's contact details. |
| FR-07 | The system shall allow listing owners to view the contact details of active users interested in each of their listings. |
| FR-08 | The system shall allow administrators to view, block, unblock, and delete user accounts. |
| FR-09 | The system shall allow administrators to review and remove listings. |
| FR-10 | The system shall display user, listing, and interest counts to administrators. |
| FR-11 | The system shall display community and demo average ratings for each listing and its owner to all visitors, keeping the two sources separate. |
| FR-12 | The system shall allow authenticated non-owners to submit or update a 1–5-star rating for a listing and its owner. |
| FR-13 | The system shall allow an authenticated user to store a light or dark appearance for the account and shall apply the stored appearance to every page that account opens. |
| FR-14 | The system shall allow an authenticated user to store the on/off state of the interest, rating, and new-listing notification switches; delivering a notification is out of scope (D-8). |
| FR-15 | The system shall allow an authenticated user to save the filters currently applied on the search page under a label of at most 80 characters, re-open a saved search from its label, and remove it; re-saving an existing label updates that row rather than adding a second one, and a row is readable and removable only by its own account. |
| FR-16 | The system shall present each listing's stored address on the search card and the listing page as links that open it in Google Maps or Apple Maps in a new tab. |
| FR-17 | The system shall show an authenticated user the number of interests recorded against their own listings on the Settings screen. |
| FR-18 | The system shall render every page it serves — to a visitor without an account as well as to a signed-in one — in any of English, Arabic, French, Italian, German or Spanish chosen by the reader from the navigation bar or the Settings screen, shall hold that choice in a cookie on this browser and, for a signed-in reader, in their own account row, shall fall back to the browser's own language and then to English when no choice exists, and shall lay the page out right to left when Arabic is the chosen language. |

### 4.1 Use-case specifications

Descriptions use the fully-dressed template: identifier, goal level, actors, preconditions, trigger, numbered main success scenario, lettered extensions, postconditions, and supplementary requirements. Each scenario maps to the activity flows in `design.md` §2, the system and detailed sequence diagrams in §3, and the object and communication views in §8–§9.

#### UC-01 — Register an account
| Attribute | Value |
|---|---|
| Goal level | User goal |
| Primary actor | Visitor |
| Supporting actors | MySQL, PHP session |
| Preconditions | Visitor holds no session; the e-mail address is not already registered |
| Trigger | Visitor opens `action=register` and submits the form |
| Postcondition (success) | One `users` row exists with role `user`, status `active`, and a hashed password; the plaintext password is not stored anywhere |
| Priority / Complexity / Frequency | High / Low / Every new participant |

1. Visitor enters name, e-mail, phone, and password.
2. System verifies the CSRF token carried by the form.
3. System trims the inputs and normalizes the e-mail to lower case.
4. System validates: name 1–120 characters, e-mail syntactically valid and ≤190 characters, phone 1–32 characters, password ≥10 characters.
5. System stores the account with `password_hash()`.
6. System flashes "Account created. Please log in." and redirects to the log-in page.
7. Visitor signs in (UC-02).
- **2a.** Token absent or mismatched: request is refused with HTTP 400 and no data changes.
- **4a.** Any rule fails: the form is re-rendered with the collected messages and the submitted values preserved.
- **5a.** The e-mail is already taken (unique-key violation): the visitor sees "An account with that email already exists." and no row is written.
- **5b.** Any other database failure: a generic "The account could not be created." is shown; the exception is logged server-side only.
- **Special requirements:** NFR-01 (hashing), NFR-02 (server validation), NFR-12 (unique e-mail).

#### UC-02 — Log in and log out
| Attribute | Value |
|---|---|
| Goal level | Sub-function |
| Primary actor | Registered user (or Visitor starting the flow) |
| Preconditions | An active account exists |
| Trigger | User opens `action=login`, or presses Log out in the navigation bar |
| Postcondition (success) | A session holds the identity, or the session and cookie are destroyed |
| Priority / Complexity / Frequency | High / Low / Many times per day |

1. User submits e-mail and password.
2. System verifies the CSRF token, then looks the account up by e-mail.
3. System compares the password against the stored hash with `password_verify()`.
4. System confirms the account status is `active`.
5. System regenerates the session identifier and stores id, name, e-mail, phone, and role.
6. System redirects to the search page; role-conditional navigation appears.
- **3a.** Unknown e-mail or wrong password: a single message "The email or password is incorrect." is shown so that accounts are not enumerated.
- **4a.** Blocked account: "This account is currently unavailable. Contact the administrator." and no session is created.
- **5a.** A user blocked while signed in loses access on the next request: the front controller re-reads the status and clears the session.
- **Logout flow:** the POST form clears the session, expires the cookie, and redirects to the search page; a GET link is not accepted.

#### UC-03 — Search and view accommodation
| Attribute | Value |
|---|---|
| Goal level | User goal |
| Primary actor | Visitor or registered user (seeker) |
| Preconditions | None |
| Trigger | Actor opens *Find a room* or submits the filter bar |
| Postcondition | No data changes; matching `available` listings owned by `active` users are displayed |
| Priority / Complexity / Frequency | High / Medium / Highest-traffic flow |

1. Actor enters area text and optionally room type, currency, and price bounds.
2. System normalizes each filter against the supported enumerations.
3. If a price bound is present but no currency was chosen, System warns "Choose a currency to filter by price." and ignores the numeric bounds.
4. System runs one indexed query returning listings with the owner name, first photo, and rating aggregates.
5. System renders a card per listing with price and currency, area, room type, the Google/Apple map-link pair for the stored address (FR-16), community rating, separately labeled demo rating, and a 130-character description preview.
6. Actor opens a listing (UC-04).
- **4a.** No match: "No available rooms matched those filters." is shown; the filter bar retains the values.
- **4b.** Query failure: HTTP 500 with a generic message; details are logged only.
- **Special requirements:** NFR-09 (the composite index `status, area, room_type, currency, price` serves this query); prices in different currencies are never compared numerically; a signed-in actor can keep these filters as a saved search (UC-11).

#### UC-04 — View a listing and read its ratings
| Attribute | Value |
|---|---|
| Goal level | User goal |
| Primary actor | Visitor or registered user |
| Preconditions | Listing exists and is not `removed` |
| Trigger | Actor opens `action=show&id=` |
| Postcondition | No data changes |
| Priority / Complexity / Frequency | High / Low / Every seeker |

1. System loads the listing, its owner, its photos, and both rating summaries.
2. System renders title, area, room type, price with currency, photos, description, address with its Google/Apple map-link pair (FR-16), and status.
3. System renders community averages and demo averages in separate paragraphs, with a note that ratings do not verify a rental.
4. If the viewer is signed in and is not the owner, System offers the rating form (UC-07); if the viewer is anonymous, System offers a log-in link instead.
5. If the viewer may see contact data, System renders the owner contact card; otherwise, for an available listing, it renders "I'm interested".
- **1a.** Unknown or removed id: HTTP 404 "Accommodation not found."
- **5a.** Contact is revealed to exactly three viewers: the owner, an administrator, or a seeker with a stored interest for that listing.

#### UC-05 — Express interest in a listing
| Attribute | Value |
|---|---|
| Goal level | User goal |
| Primary actor | Registered seeker |
| Preconditions | Seeker authenticated; listing `available`; owner `active`; seeker is not the owner |
| Trigger | Seeker presses "I'm interested" |
| Postcondition | Exactly one `interests` row for the (listing, seeker) pair; contact details become visible to that seeker |
| Priority / Complexity / Frequency | High / Low / Core conversion step |

1. Seeker submits the interest form.
2. System verifies the session and CSRF token.
3. System inserts the interest only if the guarded sub-select still matches (`status='available'`, owner `active`), ignoring duplicates.
4. System re-reads the pair to confirm the row exists.
5. System flashes "Your interest has been recorded…" and redirects to the listing.
6. Seeker reads the owner contact card and makes direct contact; no further processing happens in the system.
- **3a.** Confirmation read fails: "This accommodation is not available." and no row is created.
- **3b.** Seeker already interested: the unique key absorbs the attempt; still one row.
- **4a.** Owner meanwhile marked the listing `reserved` or `rented`: the insert matches nothing and 3a applies.

#### UC-06 — Publish or maintain a listing
| Attribute | Value |
|---|---|
| Goal level | User goal |
| Primary actor | Registered user acting as owner |
| Preconditions | Owner authenticated; for edits, the owner owns the listing |
| Trigger | Owner opens *Post accommodation* or *Edit* from My listings |
| Postcondition | Listing state reflects the accepted action; status is one of available/reserved/rented |
| Priority / Complexity / Frequency | High / High (uploads, status, cascades) |

1. Owner completes title, description, price, currency, area, address, room type and optionally up to five photos.
2. System verifies the CSRF token and validates every field (title ≤160, description ≤10 000, price > 0 and ≤ 99 999 999.99, currency and room type in the allow-lists).
3. System inserts or updates the listing row.
4. For each uploaded file, System checks the upload error code, the 5 MB limit, and the detected MIME type (JPG/PNG/WebP), then stores it under a generated random name and records the reference.
5. System flashes "Accommodation created/saved." and redirects to the listing.
6. Later, from My listings, owner may change status, edit, or delete the listing.
- **2a.** Invalid field: the form is redisplayed with messages and retained values.
- **4a.** Any file rejected: an exception aborts the run; if the listing was newly created, System deletes that listing and unlinks any photos already stored (compensating action).
- **4b.** Total photos would exceed five: "A listing can have no more than five photos."
- **6a.** Status changed to reserved or rented: the listing leaves available search results and refuses new interests; the owner can return it to available.
- **6b.** Delete: photos, interests, and ratings cascade in the database and the photo files are unlinked.
- **6c.** A non-owner targeting another listing's edit, status, or delete route receives 404 or 403 and no data changes.

#### UC-07 — Rate a listing and its owner
| Attribute | Value |
|---|---|
| Goal level | Sub-function |
| Primary actor | Registered user who is not the listing owner |
| Preconditions | Listing exists and is not `removed`; viewer authenticated |
| Trigger | User submits the rating form on the listing page |
| Postcondition | One community rating row for the (listing, user) pair, with both scores between 1 and 5 |
| Priority / Complexity / Frequency | Medium / Low / Optional |

1. User selects 1–5 stars for the accommodation and 1–5 for the owner.
2. System verifies the session and CSRF token, reloads the listing, and rejects self-rating with 403.
3. System validates both scores as integers in 1–5.
4. System inserts or updates the single community row and recomputes the averages.
5. System redirects to the listing with "Your ratings have been saved."
- **2a.** Owner attempts to rate: 403 "You cannot rate your own listing."
- **3a.** Score outside 1–5 or non-numeric: error flash, nothing stored.
- **4a.** Repeat submission: the unique key makes the second submission an update, so a user never inflates the average.
- **Note:** demo rows carry no user and `is_demo = 1`; their averages stay separate from community averages (NFR-07).

#### UC-08 — Review interested seekers as an owner
| Attribute | Value |
|---|---|
| Goal level | User goal |
| Primary actor | Listing owner |
| Preconditions | Owner authenticated and owns the listing |
| Trigger | Owner opens the interest count link on My listings |
| Postcondition | No data changes |
| Priority / Complexity / Frequency | High / Low |

1. System confirms ownership before querying.
2. System lists active seekers for that listing with name, e-mail, phone, and the date the interest was recorded, newest first.
3. Owner contacts selected seekers directly.
- **1a.** Requester does not own the listing: 403, and no names or contact data are exposed.
- **2a.** No interest yet: "No users have expressed interest yet."
- **2b.** A blocked seeker is filtered out even if the interest row still exists.

#### UC-09 — Moderate users and listings as an administrator
| Attribute | Value |
|---|---|
| Goal level | User goal |
| Primary actor | Administrator |
| Preconditions | Authenticated session with role `admin` |
| Trigger | Administrator opens *Administration* |
| Postcondition | The chosen moderation change is persisted; cascades remove dependent rows |
| Priority / Complexity / Frequency | High / Medium |

1. System shows the count of users, non-removed listings, and interests.
2. Administrator opens user or listing management and chooses block, unblock, delete user, or remove listing.
3. System verifies the CSRF token and refuses self-moderation.
4. System applies the change and flashes a confirmation.
5. Deleting a user cascades their listings, photos, interests, and ratings, and unlinks the photo files; removing a listing cascades its photos, interests, and ratings.
- **1a.** Authenticated non-administrator: 403. Unauthenticated visitor: redirected to the log-in page.
- **3a.** Self-moderation: flash "You cannot change your own administrator account here." and no change.
- **5a.** Blocked user with a live session is logged out on the next request (UC-02 5a).
- **5b.** Administrator can open any listing, including `removed` ones, from the review table.

#### UC-10 — Maintain profile and change password
| Attribute | Value |
|---|---|
| Goal level | Sub-function |
| Primary actor | Registered user |
| Preconditions | User authenticated |
| Trigger | User opens *Profile* (`action=profile`) or *Change password* (`action=password`) |
| Postcondition (success) | The `users` row and the session copy hold the new values, or the password hash is replaced |
| Priority / Complexity / Frequency | Medium / Low |

1. User edits name, e-mail, and phone, or supplies the current and a new password.
2. System verifies the CSRF token and re-validates every field with the same rules as registration.
3. For a password change, System verifies the current password against the stored hash and requires the new one to be at least 10 characters.
4. System stores the update and refreshes the session copy so the navigation labels match.
5. System redirects to the same page (303) with "Profile updated." or "Password changed."
- **2a.** E-mail already used by another account: "That email address is already in use."; the previous values stay in force.
- **3a.** Wrong current password: "Current password is incorrect." and the hash is untouched.
- **3b.** New password shorter than 10 characters: refused, hash untouched.
- **Note:** there is no password-reset flow; the system sends no e-mail, so the current password is the only way back in.

#### UC-11 — Manage settings and saved searches
| Attribute | Value |
|---|---|
| Goal level | User goal |
| Primary actor | Registered user (owner or seeker) |
| Supporting actors | MySQL, PHP session, Google Maps / Apple Maps (link target only) |
| Preconditions | User authenticated; for saving a search, the filters were submitted on *Find a room* |
| Trigger | User opens *Settings* (`action=settings`) from the navigation bar, or *Save this search* on the search page |
| Postcondition (success) | One `user_preferences` row holds the chosen theme and the three switch values; each named filter set is one `saved_searches` row keyed by (user, label); the stored theme is the theme of every later page |
| Priority / Complexity / Frequency | Medium / Low / Weekly per active account |

1. System shows the account's stored appearance, the three notification switches, the saved-search list ordered by label, the interest count over the account's own listings, and the Language and Plan cards.
2. User picks Light or Dark and sets the switches, then presses *Save settings*.
3. System verifies the CSRF token, accepts only `light` or `dark`, coerces each switch to 0 or 1, and inserts or updates the single row for that account.
4. System flashes "Settings saved." and redraws the page; from the next request `current_theme()` returns the stored value, so the layout renders `data-bs-theme` with it on every screen.
5. On the search page, user types a label under the filters already on screen and presses Save.
6. System normalizes the five controls with the same method the search itself uses, rejects an empty or over-80-character label, and writes one row for (user, label).
7. System returns the user to the results they just saved with "Search saved as …".
8. Later, from Settings, user clicks a label to re-run that search, or presses *Remove* to delete that row only.
- **3a.** A theme value outside the two radios: "Choose either the light or the dark appearance." and the stored row is untouched.
- **3b.** Missing or wrong CSRF token: HTTP 400 before any write.
- **1a.** Anonymous opening `action=settings`: redirected to the log-in page with "Please log in to continue."; no settings control is rendered.
- **6a.** An empty or over-long label: "Name the search with at most 80 characters." and 0 rows written; the user lands on Settings.
- **8a.** A remove request carrying another account's row id: nothing is deleted and no error page is shown, because `SavedSearch::delete()` binds `id` and `user_id` together.
- **8b.** No saved rows yet: "Nothing saved yet. Set filters on the search page, then choose *Save this search*."
- **Note:** the notification switches store intent only — no transport exists (D-8); the Plan card is static text with no billing behind it (D-10); the Inbox card counts `interests` rows because there is no private-message store (D-11). The Language card is a complete preference control (UC-12): every catalogue ships filled, and the layout mirrors for Arabic.
- **Special requirements:** NFR-02, NFR-03, NFR-04, NFR-12, NFR-13; requirements FR-13…FR-18; screen S-14 and test cases TC-28…TC-36 in `design.md`.

#### UC-12 — Change the interface language
| Attribute | Value |
|---|---|
| Goal level | User goal |
| Primary actor | Visitor or any signed-in user |
| Supporting actors | MySQL (account row, when signed in), the browser cookie jar |
| Preconditions | None. The control is on every page, so an anonymous visitor with no session can use it |
| Trigger | Reader picks a language from the navigation bar or the Language card and presses *Apply* |
| Postcondition (success) | `pg_lang` holds the chosen code in this browser; for a signed-in reader the `user_preferences.language` column holds it too; every page rendered from the next request writes that code into `lang`, and Arabic additionally writes `dir="rtl"` and loads the mirrored stylesheet |
| Priority / Complexity / Frequency | Medium / Low | Once per reader per device |

1. Reader opens the language select, which lists English, العربية, Français, Italiano, Deutsch and Español — each in its own script, so the option is findable whichever language is on screen.
2. Reader picks one and presses *Apply*; the form posts to `action=language` with the page it came from.
3. System verifies the CSRF token and accepts only one of the six codes.
4. System stores the code in a one-year, SameSite=Lax cookie, and, when a session exists, in that account's preference row.
5. System redirects back to the page the reader was on, filters and all, with "Language changed to …".
6. The next request resolves the language from the cookie, then the account row, then the browser's `Accept-Language`, then English, and renders the whole page from `app/Lang/<code>.php`.
- **3a.** A code outside the six: "Choose one of the listed languages." and nothing is stored.
- **3b.** Missing or wrong CSRF token: HTTP 400 before any write.
- **2a.** A GET on `action=language`: refused with HTTP 405 and `Allow: POST`, because the choice changes stored state.
- **5a.** A return target that is not the app's own front controller: the reader lands on the home page instead, so the form cannot be used to bounce them off-site.
- **6a.** A string missing from a catalogue: the English source is rendered, because the key and the English text are the same sentence.
- **6b.** Arabic: `dir="rtl"` is set and `bootstrap.rtl.min.css` replaces the default stylesheet, so the grid, spacing and borders mirror; the line-height rule for Arabic script lives in `public/assets/style.css`.
- **Special requirements:** FR-18, NFR-13, NFR-04; screen S-14 and the navigation bar on every screen; test cases TC-34…TC-36 in `design.md`.

## 5. Non-functional requirements

The brief names six quality areas, and this project covers each of them with a statement that can be tested on its own: security (NFR-01…NFR-05), usability (NFR-08), performance (NFR-09), reliability (NFR-10), maintainability (NFR-11) and data integrity (NFR-12). Three further rows cover areas the brief does not name but this product creates: privacy (NFR-06, because a seeker receives an owner's contact details), transparency (NFR-07, because demo ratings must not be read as community evidence) and accessibility (NFR-13, because the interface serves six languages including right-to-left Arabic).

| ID | Quality area | Requirement |
|---|---|---|
| NFR-01 | Security | Store passwords using a modern password-hashing function; never store plaintext passwords. |
| NFR-02 | Security | Validate user input on the server and use parameterized database queries. |
| NFR-03 | Security | Require authentication and role/ownership authorization for protected operations. |
| NFR-04 | Security | Protect state-changing forms with CSRF tokens; escape untrusted output in HTML. |
| NFR-05 | Security | Restrict uploads to validated image MIME types, enforce a per-file size limit, and generate server-side file names. |
| NFR-06 | Privacy | Show owner contact details only to the owner, administrator, or seeker who expressed interest; limit interested-user contact data to the listing owner and administrator. |
| NFR-07 | Transparency | Label demo scores separately from community scores and disclose that community ratings do not verify a rental. |
| NFR-08 | Usability | Provide clear navigation and responsive layouts for desktop and mobile screen sizes. |
| NFR-09 | Performance | Index common listing search and relationship fields; common searches should complete within 2 seconds at 100 concurrent users on the agreed test environment. |
| NFR-10 | Reliability | Show a safe user-facing error and log technical details server-side; do not disclose stack traces in production. When the failure is caused by the machine rather than the code, name the missing prerequisite and the command that fixes it, so a setup gap is never mistaken for a broken feature. |
| NFR-11 | Maintainability | Separate routing/controllers, models/data access, and views; use consistent naming and documented setup steps. |
| NFR-12 | Data integrity | Enforce required fields, valid room types/statuses, positive prices and 1–5 ratings, unique email addresses, one rating per user/listing, and valid foreign-key relationships. |
| NFR-13 | Accessibility | Mark every page with the `lang` attribute of the language it is actually serving and `dir="rtl"` for Arabic, load the mirrored stylesheet for that direction, and name the language control with a label so a screen reader announces what the select changes. |

## 6. Data requirements

The MySQL schema contains seven tables: `users`, `listings`, `listing_photos`, `interests`, `listing_ratings`, `user_preferences`, and `saved_searches`. Each listing stores one currency code (`EGP`, `EUR`, or `USD`); existing listings default to EGP when upgraded. Price-range searches require a selected currency and do not perform conversion. Listing ratings store separate 1–5 scores for the accommodation and owner. Real user ratings are unique per listing/user; nullable-user demo ratings are marked with `is_demo` and displayed separately. `user_preferences` holds the per-account appearance and notification switches: its columns are `user_id` (both the primary key and the `users` foreign key, so an account can have at most one row), `theme ENUM('light','dark')` default `light`, `notify_interest`, `notify_rating`, `notify_new_listings` (`TINYINT(1)`, default 1), and `updated_at`; the foreign key cascades on user delete. `saved_searches` holds one named copy of the five search controls per row: `id`, `user_id`, `label VARCHAR(80)`, `area VARCHAR(80)`, `room_type VARCHAR(16)`, `currency VARCHAR(3)`, `min_price`/`max_price DECIMAL(10,2) NULL`, and `created_at`, with `UNIQUE (user_id, label)` so re-saving a name updates that row, `CHECK` constraints restricting `room_type` to `''/private/shared/studio` and `currency` to `''/EGP/EUR/USD`, an index on `user_id`, and a cascading `users` foreign key. User deletion cascades to owned listings, interests, user ratings, preferences, and saved searches; listing deletion cascades to photos, interests, and ratings. Optional fictional sample listing/rating scripts use a reserved `example.test` email and a placeholder phone. See `database/schema.sql`, migrations `004`/`005` for the two preference tables, and the ERD in `docs/design.md` §4 (relationships R-6 and R-7).

## 7. Architecture

The implementation uses a lightweight MVC architecture behind a single front controller. `design.md` §10 carries the layered and deployment diagrams, the request lifecycle, and the full pattern analysis; this section summarizes the decisions that requirements depend on.

- **Model:** `app/Models/User.php`, `app/Models/Listing.php`, `app/Models/Preference.php` and `app/Models/SavedSearch.php` own all SQL and the data-integrity guards (availability, ownership, one-rating-per-pair, one-settings-row-per-account, one saved search per user/label) as DAO/Record-Gateway classes returning row arrays.
- **View:** thirteen page templates plus the layout and three partials under `app/Views`, composed through a shared layout with a reusable error partial and a shared map-link partial, and one partial that deliberately stands outside the layout — `partials/setup-error.php` renders on its own so a page explaining a broken database cannot itself need one; HTML5, Bootstrap 5.3.3, the project stylesheet with its `[data-bs-theme="dark"]` block, and a short progressive-enhancement script.
- **Controller:** `AuthController`, `ListingController`, `AdminController`, `SettingsController` and `LanguageController` (Page Controllers) handle guards, CSRF verification, validation, workflow, and response selection.
- **Core:** `app/Core/Database.php` exposes one request-scoped PDO connection (lazy static Singleton); `app/Core/helpers.php` provides escaping, URL, map-link URL, redirect, flash, CSRF, render, appearance and access-guard helpers.

The front controller at `public/index.php` maps the 25 `action` values to controller methods and holds the session policy, the blocked-account re-check, and the global error handler. The five newest routes are `settings`, `settings-update`, `save-search`, `remove-saved-search` and `language` (`design.md` §10.3). The web server document root must be `public/`, keeping application source and configuration outside the directly served directory.

**Architectural patterns:** Model-View-Controller, Front Controller, Page Controller, Template View with a Two-Step View layout, partial view components, and a separated web root.
**Design patterns:** Singleton (PDO connection), DAO/Record Gateway, guard clauses for role and ownership authorization, Post/Redirect/Get with a flash session, a compensating action for partially failed photo uploads, and static factory methods that embed domain rules in SQL.
**Deliberately not used:** entity-object repositories, observer notification, a DI container, and a unit-of-work transaction — with the reasons recorded in `design.md` §10.7; the Observer row is the pattern the stored notification switches (§2.5, D-8) would need. Known deviations, including the missing interface that keeps realization relationships out of the class diagrams (D-6), the unreachable `removed` listing state (D-7), and the three Settings deviations (D-8, D-10 and D-11), are logged in `design.md` §10.8.

Behavioural state is specified in `design.md` §15 (listing, account, and rating lifecycles), and every relationship type claimed or excluded by the diagrams is reconciled against the code in `design.md` §16.

## 8. Acceptance criteria

1. A visitor can register, log in, and log out, and persisted passwords are not plaintext.
2. A user can create/edit/remove a listing, add valid photos, and change its status between available, reserved, and rented.
3. Search returns only available listings matching supplied area, price/currency, and room-type filters; listings in different currencies are never compared by numeric price alone.
4. An authenticated seeker can express interest once and see owner contact information; other visitors cannot see it.
5. An owner sees interested active users only for their own listings.
6. Non-admin users cannot access administrator actions; administrators can moderate users/listings and see counts.
7. Invalid input and database failures do not expose sensitive technical details to production users.
8. The core pages remain usable at narrow mobile viewport widths.
9. Visitors can see separate community and demo ratings for the listing and owner; authenticated non-owners can submit or update their ratings.
10. A signed-in user can choose the light or dark appearance, and the stored choice applies to every page that user opens; an unrecognized theme value is refused and leaves the stored value unchanged.
11. A signed-in user can save the filters currently applied under a label of at most 80 characters, re-open and remove that saved search, and can neither read nor remove another account's row; re-saving the same label updates the existing row.
12. The Settings screen is not reachable without a session, and its state-changing forms reject a missing or wrong token before any write.
13. Every listing address offers Google/Apple map links on the search card and the detail page, and the Settings screen shows the count of interests recorded against the account's own listings.
14. A visitor without an account and a signed-in user can each switch the interface to any of the six offered languages and see the whole page re-render in it, including the messages a failed form returns; choosing Arabic mirrors the page right to left, and a language nobody chose is taken from the browser header before English.

## 9. Traceability

| Requirement | Use case | Module | Main implementation | Test cases |
|---|---|---|---|---|
| FR-01 | UC-01, UC-02 | M1 | `AuthController::register/login/logout`, `User::create/byEmail`, auth views, `users` | TC-01, TC-02, TC-03, TC-04 |
| FR-02 | UC-10 | M1 | `AuthController::profile/password`, `User::updateProfile/changePassword` | TC-05, TC-05A, TC-06, TC-06A |
| FR-03 | UC-06 | M2 | `ListingController::create/edit/delete/updateStatus/myListings`, `Listing::updateStatus/delete` | TC-07, TC-12, TC-13, TC-21, TC-23 |
| FR-04 | UC-03, UC-04, UC-06 | M2, M8 | `ListingController::validatedData/savePhotos`, `listing_photos`, currency enum | TC-07, TC-08, TC-22 |
| FR-05 | UC-03 | M3 | `Listing::search`, `listings/index` view, `idx_listings_search` | TC-09, TC-22 |
| FR-06 | UC-04, UC-05 | M4 | `ListingController::interest/show`, `Listing::addInterest`, `interests` | TC-10, TC-11 |
| FR-07 | UC-08 | M4 | `ListingController::interests`, `Listing::interestsForOwner` | TC-10, TC-12 |
| FR-08 | UC-09 | M6 | `AdminController::users/userAction`, `Listing::deleteUser` | TC-14, TC-15, TC-24 |
| FR-09 | UC-09 | M6 | `AdminController::listings/removeListing`, `Listing::delete` | TC-16 |
| FR-10 | UC-09 | M6 | `AdminController::dashboard`, `Listing::adminCounts` | TC-17 |
| FR-11 | UC-04 | M5 | `Listing::ratingSummary`, rating blocks in search and detail views | TC-25, TC-27 |
| FR-12 | UC-07 | M5 | `ListingController::rate`, `Listing::saveRating`, `listing_ratings` | TC-25, TC-26 |
| FR-13 | UC-11 | M9 | `SettingsController::update`, `Preference::save/forUser`, `current_theme()`, `data-bs-theme` in `layout.php:14`, `user_preferences.theme` | TC-28, TC-29, TC-30, TC-31 |
| FR-14 | UC-11 | M9, M8 | `SettingsController::update`, `Preference::FLAGS`, `user_preferences.notify_interest/notify_rating/notify_new_listings`; no transport (D-8) | TC-28 (same POST path; the three flags were not asserted separately) |
| FR-15 | UC-11, UC-03 | M9, M3 | `ListingController::saveSearch/filtersFromRequest`, `SettingsController::removeSavedSearch`, `SavedSearch::save/find/forUser/delete`, `saved_searches`, `listings/index` save form, `settings/index` list | TC-32, TC-33 |
| FR-16 | UC-03, UC-04 | M9, M7 | `maps_url()`, `app/Views/partials/map-links.php`, `.map-links` rules in `public/assets/style.css` | no executed case; specified on S-01 and S-02 in `design.md` §11.3 |
| FR-17 | UC-11 | M9, M4 | `SettingsController::index` (sums `interest_count` from `Listing::ownerListings`), Inbox card in `settings/index.php` | no executed case; specified on S-14 in `design.md` §11.3 |
| FR-18 | UC-03, UC-11 | M9, M7, M8 | `t()`, `current_language()`, `available_languages()`, `language_is_rtl()`, `negotiate_language()` and `request_uri()` in `helpers.php`, `app/Lang/<code>.php`, `LanguageController::update`, the `language` route, `Preference::saveLanguage` and `user_preferences.language` (`migrations/006`), the navbar form and `lang`/`dir` in `layout.php`, `bootstrap.rtl` swap, the Language card in `settings/index.php` | TC-34, TC-35, TC-36 |
| NFR-01, NFR-02 | UC-01, UC-02, UC-10 | M1, M7 | `password_hash()`, prepared statements, `partials/errors.php` | TC-01, TC-08 |
| NFR-03 | all mutating cases | M1–M7, M9 | `require_login/require_admin`, `Listing::ownedBy`, `SavedSearch::delete` id + user binding | TC-12, TC-14, TC-31, TC-33 |
| NFR-04, NFR-05 | all POST cases | M7, M2, M9 | `csrf_token/verify_csrf`, `e()`, `finfo` allow-list | TC-08, TC-18, TC-30 |
| NFR-06 | UC-04, UC-05, UC-08 | M4 | `$canSeeContact`, ownership gate | TC-10, TC-12 |
| NFR-07 | UC-04, UC-07 | M5 | `is_demo` separation in `ratingSummary` | TC-25, TC-27 |
| NFR-08 | all | M7, M1–M6, M9 | layout shell, Bootstrap grid and the Settings card row (§11 of `design.md`) | TC-19 |
| NFR-09 | UC-03 | M3, M8 | `idx_listings_search`, `idx_listings_owner`, `idx_ratings_listing_demo` | not measured |
| NFR-10 | all | M7 | `log_error`, `public/index.php` error handler, `app/Core/Diagnostics.php` and `app/Views/partials/setup-error.php` for a setup failure, `tools/doctor.php` for the same checks from a terminal | TC-20, TC-37, TC-38 |
| NFR-11 | all | M7 | MVC folders, this SRS, `design.md` | review |
| NFR-12 | UC-01…UC-12 | M8, M9 | unique keys, `CHECK` constraints, FK cascades, `uq_saved_search_user_label`, `user_preferences` PK = FK | TC-02, TC-11, TC-26, TC-32, TC-33 |
| NFR-13 | UC-03, UC-11 | M7, M9 | `lang` and `dir` written from `current_language()` in `layout.php`, the `bootstrap.rtl` stylesheet swap, the `visually-hidden` label on the selector, `tools/check-languages.php` | TC-35, TC-36 |

## 10. Module summary

The implementation is organized into the following modules; `design.md` §12.1 lists their files and screens.

1. **M1 — Authentication and account module** (register, log in, log out, profile, password)
2. **M2 — Listing management module** (create, edit, delete, status, photo upload, My listings)
3. **M3 — Search and discovery module** (area, room type, currency and price-range filtering)
4. **M4 — Interest and contact-disclosure module** (express interest, owner interest review, privacy gate)
5. **M5 — Community and demo ratings module** (listing and owner scores, separate aggregates)
6. **M6 — Administration and moderation module** (counts, user block/unblock/delete, listing removal)
7. **M7 — Core infrastructure module** (front controller, routing, PDO singleton, helpers including the translation lookup, layout, the six catalogues in `app/Lang`, and the setup reporter in `app/Core/Diagnostics.php` with `tools/doctor.php`)
8. **M8 — Database and migration module** (schema, migrations 001–006, demo fixtures, upload protection)
9. **M9 — Settings, saved-search and language module** (appearance, notification switches, saved searches, inbox count, map links, interface language)

## 11. Team roles

The brief specifies a team of three to five. These are the registered members and the responsibilities each owns in both phases; the same assignment appears in the design report, the project overview and both generated IEEE reports.

Khaled Shreef joined the roster on 11 November 2026, after both phase baselines were recorded, so his row carries Phase 2 work only — the two requirements that still have no executed test case (§4 FR-16 and FR-17) and the re-run of the suite before hand-in. Nothing already submitted is re-attributed to him: the 151 closed board rows keep the names of the four people who did them. The TA approval that a five-member group needs is tracked as its own row on the Scrum board.

| Member (name and roll number) | Role | Phase 1 responsibilities | Phase 2 responsibilities |
|---|---|---|---|
| Haneen Hany — 692400805 (H2) | Requirements and documentation lead | Scope, glossary, functional/non-functional requirements, traceability | Reconcile requirements with delivered features; maintain the SRS and front-end design |
| Mohamed Ahmed Ali — 692400656 (H1) | Analysis and diagrams lead | Use cases, activity diagrams, and use-case descriptions | Data-flow, sequence, and state diagrams |
| Mohamed Yehya — 692501131 (F1) | Data and design lead | ER model, relational specification, and domain class model | Architecture, design patterns, database specification, and module inventory |
| Omar Hani Mohamed — 692400470 (F1) | Implementation and verification lead | MVC prototype and test-case planning | Application modules, test execution, regression evidence, and demo recording |
| Khaled Shreef — 692400266 (F4) | Test-execution support | Not applicable — joined 11 November 2026, after the Phase 1 baseline was submitted (revision 1.0, 28 October). The Phase 1 requirements he now owns, FR-16 and FR-17, are the two cases in the next column. | Design and run the two uncovered cases (FR-16 map links, FR-17 interest count), record them in `design.md` §13 and a §14 test report, and re-run the suite before hand-in |

## 12. User requirements

The following user goals describe outcomes in the users' language; the detailed system obligations remain the testable FR and NFR statements in §§4–5.

| ID | User requirement | User class | Related requirements |
|---|---|---|---|
| UR-01 | I need to browse available rooms and narrow results using area, room type, currency, and price. | Visitor / seeker | FR-05 |
| UR-02 | I need to register, sign in, and keep my profile and password under my control. | Registered user | FR-01, FR-02 |
| UR-03 | I need to publish and maintain a room listing, photos, and its availability status. | Owner | FR-03, FR-04 |
| UR-04 | I need to express interest and see an owner's contact details only after I do so. | Seeker | FR-06 |
| UR-05 | I need to review interest in my own listings without exposing it to other users. | Owner | FR-07 |
| UR-06 | I need to moderate accounts and remove inappropriate listings. | Administrator | FR-08, FR-09, FR-10 |
| UR-07 | I need community and sample ratings to be clearly distinguished. | Visitor / registered user | FR-11, FR-12 |
| UR-08 | I need to manage appearance, preferences, saved searches, and interface language. | Registered user / visitor | FR-13…FR-18 |

## 13. System evolution

The current release is a local-development prototype. A future release should be prioritized with the project owner and evaluated against privacy, legal, and operational requirements before implementation:

1. connect the notification preferences to a verified email or push transport, with consent and delivery controls;
2. add private messaging only after defining retention, abuse reporting, and access rules;
3. add property or user verification and a moderation workflow before treating listings as trusted;
4. consider reservation, payment, and subscription features only with a payment provider, financial controls, and a revised scope; and
5. measure performance on a documented hosted environment before setting capacity targets.

These are future options, not delivered functions or commitments.

## 14. Alphabetical index

Entries point to sections in this Markdown specification. The generated Word reports include the same index entries; page numbers should be refreshed in Word after opening the document.

| Entry | Section |
|---|---|
| Administrator | 1.3, 2.2, 12 |
| Bootstrap | 2.1, 2.6, 3.1 |
| Contact disclosure | 1.2, 4, 12 |
| CSRF | 1.3, 5 |
| Data flow diagram | 1.3, `design.md` §17 |
| Database | 2.3, 6 |
| Foreign key | 1.3, 6 |
| Functional requirement | 1.3, 4, 9 |
| Hardware | 2.3 |
| HTTPS | 1.3, 2.3 |
| MVC | 1.3, 2.1, 7 |
| NFR | 1.3, 5, 9 |
| PDO | 1.3, 2.6, 7 |
| Saved search | 1.3, 2.2, 4 |
| Session | 1.3, 2.2, 5 |
| System evolution | 13 |
| User requirement | 12 |
| XSS | 1.3, 5 |
