# Design Specification, Diagrams, and Test Cases

Every `plantuml` block in this document is a diagram source of record. [`diagrams/`](diagrams/README.md)
holds the extracted `.puml` files, their rendered SVG and PNG, and an editable Draw.io page for each
one — generated from the same sources and cross-checked so the two formats cannot disagree. To refresh
after editing a block: `node docs/diagrams/tools/split-puml.js && sh docs/diagrams/tools/render.sh && node docs/diagrams/tools/make-drawio.js`.

## 1. Use-case diagram

The actor-focused diagrams keep each association set small and easy to follow. The full-sized
[`use-case-diagram.puml`](use-case-diagram.puml) adds the actor generalizations and
`<<include>>`/`<<extend>>` relationships; §2–§9 of this document and SRS §4.1 describe the flows.

### 1.1 Visitor use cases

```plantuml
@startuml
left to right direction
skinparam shadowing false
skinparam ActorBorderColor #284B63
skinparam UsecaseBackgroundColor #F1F6FA
skinparam UsecaseBorderColor #426A83

actor Visitor
rectangle "PG Accommodation System" {
  usecase "Register, log in,\nand log out" as UC1
  usecase "Search and view\naccommodation" as UC2
  usecase "View listing\nand owner ratings" as UC3
  usecase "Choose interface\nlanguage" as UC4
}
Visitor -- UC1
Visitor -- UC2
Visitor -- UC3
Visitor -- UC4
@enduml
```

### 1.2 Registered user use cases

```plantuml
@startuml
left to right direction
skinparam shadowing false
skinparam ActorBorderColor #284B63
skinparam UsecaseBackgroundColor #F1F6FA
skinparam UsecaseBorderColor #426A83

actor "Registered user" as User
rectangle "PG Accommodation System" {
  usecase "Manage profile\nand password" as UC1
  usecase "Manage settings\nand saved searches" as UC2
  usecase "Choose interface\nlanguage" as UC3
}
User -- UC1
User -- UC2
User -- UC3
@enduml
```

### 1.3 Seeker use cases

```plantuml
@startuml
left to right direction
skinparam shadowing false
skinparam ActorBorderColor #284B63
skinparam UsecaseBackgroundColor #F1F6FA
skinparam UsecaseBorderColor #426A83

actor Seeker
rectangle "PG Accommodation System" {
  usecase "Search and view\naccommodation" as UC1
  usecase "Express interest\nand view owner contact" as UC2
  usecase "View and submit\nlisting ratings" as UC3
}
Seeker -- UC1
Seeker -- UC2
Seeker -- UC3
@enduml
```

### 1.4 Owner use cases

```plantuml
@startuml
left to right direction
skinparam shadowing false
skinparam ActorBorderColor #284B63
skinparam UsecaseBackgroundColor #F1F6FA
skinparam UsecaseBorderColor #426A83

actor Owner
rectangle "PG Accommodation System" {
  usecase "Create, edit or delete\na listing" as UC1
  usecase "Upload photos and\nset listing status" as UC2
  usecase "Review interested\nseekers" as UC3
}
Owner -- UC1
Owner -- UC2
Owner -- UC3
@enduml
```

### 1.5 Administrator use cases

```plantuml
@startuml
left to right direction
skinparam shadowing false
skinparam ActorBorderColor #284B63
skinparam UsecaseBackgroundColor #F1F6FA
skinparam UsecaseBorderColor #426A83

actor Administrator
rectangle "PG Accommodation System" {
  usecase "Block, unblock or\ndelete users" as UC1
  usecase "Review and remove\nlistings" as UC2
  usecase "View system counts" as UC3
}
Administrator -- UC1
Administrator -- UC2
Administrator -- UC3
@enduml
```

Owner and seeker are roles a registered user may both perform; the diagrams separate those flows
for readability rather than implying separate account types.

## 2. Activity diagrams

### 2.1 Expressing interest

```plantuml
@startuml
start
:Open available listing;
if (Authenticated?) then (yes)
  :Submit interest with CSRF token;
  if (Listing available?) then (yes)
    :Insert unique interest record;
    :Show owner contact details;
  else (no)
    :Report listing unavailable;
  endif
else (no)
  :Prompt user to log in;
endif
stop
@enduml
```

### 2.2 Register, then log in

```plantuml
@startuml
start
:Open Register;
:Submit name, email, phone, password;
if (POST with valid CSRF token?) then (no)
  :Reject request (400);
  stop
endif
if (Fields valid\n(name ≤120, email format, phone ≤32, password ≥10)?) then (no)
  :Redisplay form with field errors;
  stop
endif
if (Email already registered?) then (yes)
  :Redisplay form: "An account with that email already exists.";
  stop
endif
:Store account with hashed password;
:Flash "Account created. Please log in.";
:Redirect to Log in (303);
:Submit email and password;
if (Credentials match AND status = active?) then (yes)
  :Regenerate session ID;
  :Store user identity in session;
  :Redirect to search page;
else (no)
  :Show "email or password is incorrect"\nor "account unavailable";
endif
stop
@enduml
```

### 2.3 Publish or edit a listing with photos

```plantuml
@startuml
start
:Open Post accommodation / Edit;
:Trim and read title, description, price,
currency, area, address and room type;
if (All required fields valid\n(price > 0, currency and room type in allow-list)?) then (no)
  :Redisplay form with errors;
  stop
endif
:Create or update the listing row;
repeat
  :Read next uploaded photo slot;
  if (A file was submitted in this slot?) then (no)
    :Leave the empty slot untouched;
  else (yes)
    if (Upload OK, ≤5 MB, MIME is JPG/PNG/WebP, total ≤5?) then (no)
      :Reject the upload;
      if (Listing was newly created?) then (yes)
        :Delete the partial listing\nand any photos already stored;
      endif
      :Redisplay form with the error message;
      stop
    else (yes)
      :Store file under a generated random name;
      :Insert the photo reference;
    endif
  endif
repeat while (More uploaded files?) is (yes)
:Flash "Accommodation created/saved.";
:Redirect to listing details (303);
stop
@enduml
```

### 2.4 Search available listings

```plantuml
@startuml
start
:Open Find a room (with optional GET filters);
if (All filter values supported?) then (no)
  :Ignore the invalid filter;
  if (Currency missing but a price bound given?) then (yes)
    :Add "Choose a currency to filter by price.";
  endif
else (yes)
  :Keep the submitted filters;
endif
:Add status = available AND owner status = active to the query;
if (Area given?) then (yes)
  :Add area LIKE filter;
endif
if (Room type and currency/price given?) then (yes)
  :Add equality and price-range filters;
endif
:Execute indexed query with rating aggregates;
if (Result set empty?) then (yes)
  :Show "No available rooms matched those filters.";
else (no)
  :Render one card per listing\n(title, price with currency, area, room type, photo, rating summary);
endif
stop
@enduml
```

### 2.5 Administrator moderation

```plantuml
@startuml
start
:Open Administration;
if (Session role = admin?) then (no)
  :Reject with 403;
  stop
endif
:Show user, listing and interest counts;
repeat
  :Choose Manage users or Review listings;
  :Select a moderation operation;
  if (Operation is block/unblock/delete on own admin account?) then (yes)
    :Flash "You cannot change your own administrator account here.";
  else (no)
    if (POST with valid CSRF token?) then (no)
      :Reject request (400);
      stop
    endif
    if (Operation = delete user?) then (yes)
      :Delete account;
      :Cascade listings, photos, interests, ratings;
      :Delete photo files from storage;
    elseif (Operation = remove listing?) then (yes)
      :Delete listing;
      :Cascade photos, interests, ratings;
      :Delete photo files from storage;
    else (block / unblock)
      :Set user status to blocked or active;
      :Blocked user loses any live session on next request;
    endif
    :Flash "moderation updated";
  endif
  :Redirect back to the moderation list (303);
repeat while (More moderation work?) is (yes)
-> no;
stop
@enduml
```

### 2.6 Swimlane view — the seeker's end-to-end path

Same behaviour as UC-01 → UC-05, partitioned by who is responsible, which is the form a reviewer reads fastest.

```plantuml
@startuml
title Swimlane activity — register, sign in, search, express interest
|Visitor|
start
:Open Register and submit details;
|Application|
:Verify the CSRF token;
if (Fields valid?) then (no)
  :Return the form with messages;
  stop
endif
:Store the hashed password;
|Visitor|
:Submit email and password;
|Application|
if (Credentials match and status is active?) then (yes)
  :Regenerate the session id;
else (no)
  :Refuse with a generic message;
endif
|Visitor|
:Enter area and price filters;
|Application|
:Add "status = available AND owner active" to the query;
|MySQL|
:Run the indexed SELECT with rating aggregates;
|Application|
if (Rows returned?) then (no)
  :Show the empty-result notice;
else (yes)
  :Render the listing cards;
endif
|Visitor|
:Open a listing and press "I'm interested";
|Application|
:Compute canSeeContact;
:Insert the interest while the listing is still available;
:Redirect with a confirmation flash;
|Visitor|
:Read the owner phone and email;
:Contact the owner outside the system;
stop
@enduml
```

## 3. Sequence diagrams

### 3.1 System sequence diagram — search listing

```plantuml
@startuml
actor Seeker
participant "PG Accommodation System" as System
database MySQL
Seeker -> System: Search(area, minPrice, maxPrice, currency, roomType)
System -> System: Validate and normalize filters
System -> MySQL: Select available listings and owner names
MySQL --> System: Matching listing rows
System --> Seeker: Listing cards or empty result message
@enduml
```

### 3.2 System sequence diagram — view and submit listing ratings

```plantuml
@startuml
actor Visitor
participant "PG Accommodation System" as System
database MySQL
Visitor -> System: Open listing details
System -> MySQL: Retrieve community and demo rating summaries
MySQL --> System: Separate community/demo averages
System --> Visitor: Listing, owner and labeled rating summaries
opt Authenticated non-owner submits/updates ratings
  Visitor -> System: Submit listingScore and ownerScore (1..5) with CSRF token
  System -> System: Verify session, ownership and score ranges
  System -> MySQL: Insert or update one community rating per user/listing
  MySQL --> System: Save result
  System --> Visitor: Updated averages, demo scores still separate
end
@enduml
```

### 3.3 Detailed sequence — publish listing with photos

```plantuml
@startuml
actor Owner
participant "ListingController" as Controller
participant "Listing model" as Model
database MySQL
Owner -> Controller: POST listing fields and photo files
Controller -> Controller: Verify session, ownership (if edit), CSRF, fields
Controller -> Model: create(ownerId, fields)
Model -> MySQL: INSERT listing
MySQL --> Model: listing id
Model --> Controller: listing id
loop For each uploaded image
  Controller -> Controller: Check upload error, size and image MIME
  Controller -> Controller: Generate random name and move file
  Controller -> Model: addPhoto(listingId, fileName)
  Model -> MySQL: INSERT listing photo
end
Controller --> Owner: Redirect to listing details
@enduml
```

### 3.4 System sequence diagram — register and log in

```plantuml
@startuml
actor Visitor
participant "PG Accommodation System" as System
database MySQL
Visitor -> System: POST register(name, email, phone, password, csrfToken)
System -> System: Verify CSRF token and validate field lengths/formats
System -> MySQL: Select account by email (uniqueness check)
alt email free
  System -> MySQL: Insert user with password hash
  System --> Visitor: 303 redirect to log-in page with success flash
else email taken (SQL 23000)
  System --> Visitor: Re-render form: "An account with that email already exists."
end
Visitor -> System: POST login(email, password, csrfToken)
System -> MySQL: Select user row by email
System -> System: password_verify() and status = active check
alt credentials valid
  System -> System: session_regenerate_id(true); store identity in session
  System --> Visitor: 303 redirect to search page
else invalid or blocked
  System --> Visitor: Re-render form with generic refusal
end
@enduml
```

### 3.5 System sequence diagram — express interest and reveal contact

```plantuml
@startuml
actor Seeker
participant "PG Accommodation System" as System
database MySQL
Seeker -> System: GET show(id)
System -> MySQL: Select listing, owner, photos, rating summary
System --> Seeker: Listing without owner contact + "I'm interested" button
Seeker -> System: POST interest(id, csrfToken)
System -> System: require_login() and verify_csrf()
System -> MySQL: INSERT IGNORE interest, guarded by listing.status = available AND owner.status = active
System -> MySQL: Confirm the interest row exists
alt interest stored
  System --> Seeker: 303 redirect to listing with success flash
  Seeker -> System: GET show(id)
  System -> MySQL: Select interest for (listing, seeker)
  System --> Seeker: Listing with owner contact card
else listing not available
  System --> Seeker: 303 redirect to listing with "This accommodation is not available."
end
@enduml
```

### 3.6 System sequence diagram — owner changes listing status

```plantuml
@startuml
actor Owner
participant "PG Accommodation System" as System
database MySQL
Owner -> System: GET my-listings
System -> MySQL: Select owned listings with interest counts
MySQL --> System: Listing rows
System --> Owner: Table with per-row status selector
Owner -> System: POST update-status(id, status, csrfToken)
System -> System: require_login(), verify_csrf(), status in {available, reserved, rented}
System -> MySQL: Select 1 FROM listings WHERE id = ? AND owner_id = ?
alt row is owned by requester
  System -> MySQL: UPDATE listings SET status WHERE id AND owner_id
  System --> Owner: 303 redirect to My listings with confirmation flash
else not owned
  System --> Owner: 403 "You are not authorized to change this listing status."
end
note over System: reserved/rented listings drop out of available search\nand reject new interests (query-level status filter)
@enduml
```

### 3.7 System sequence diagram — administrator moderates users

```plantuml
@startuml
actor Administrator
participant "PG Accommodation System" as System
database MySQL
Administrator -> System: GET admin
System -> System: require_admin()
System -> MySQL: Count users, non-removed listings, interests
MySQL --> System: Counts
System --> Administrator: Dashboard with three stat cards
Administrator -> System: GET admin-users
System -> MySQL: Select all accounts ordered by created_at
System --> Administrator: User table with Block/Delete actions
Administrator -> System: POST admin-user-action(id, operation, csrfToken)
System -> System: require_admin(), verify_csrf(), refuse self-moderation
alt operation = block | unblock
  System -> MySQL: UPDATE users SET status
else operation = delete
  System -> MySQL: Select owned listing photo names
  System -> MySQL: DELETE FROM users (cascades to listings, photos, interests, ratings)
  System -> System: Unlink retrieved photo files from public/uploads
end
System --> Administrator: 303 redirect to admin-users with confirmation flash
@enduml
```

### 3.8 Detailed sequence — profile and password maintenance

```plantuml
@startuml
actor User
participant "AuthController" as Controller
participant "User model" as Model
participant "Database" as DB
database MySQL
User -> Controller: POST profile(name, email, phone, csrfToken)
Controller -> Controller: verify_csrf(), require_login(), validate inputs
Controller -> Model: updateProfile(id, name, email, phone)
Model -> DB: connection()
DB -> MySQL: Prepared UPDATE users ...
alt unique email still holds
  Model --> Controller: void
  Controller -> Controller: Refresh session copy of the user
  Controller --> User: 303 redirect to profile + "Profile updated."
else SQL 23000 duplicate email
  Controller --> User: Re-render form: "That email address is already in use."
end
User -> Controller: POST password(old_password, new_password, csrfToken)
Controller -> DB: connection()
DB -> MySQL: Prepared SELECT password_hash FROM users WHERE id = ?
Controller -> Controller: password_verify(old) and strlen(new) >= 10
Controller -> Model: changePassword(id, new_password)
Model -> MySQL: Prepared UPDATE users SET password_hash = ?
Controller --> User: 303 redirect to password page + "Password changed."
@enduml
```

### 3.9 Combined-fragment coverage — listing detail, interest and moderation

One diagram whose purpose is to show every interaction fragment the project actually uses, so a reviewer can read the notation once.

```plantuml
@startuml
title Sequence combined fragments — show, interest, admin removal
actor Visitor
actor Administrator
participant "index.php" as FC
participant "ListingController" as LC
participant "AdminController" as AC
database MySQL

Visitor -> FC : GET show?id=204
FC -> LC : show()
critical authorised assembly of the row
  LC -> MySQL : SELECT listing JOIN users
  MySQL --> LC : row including owner contact columns
  LC -> LC : compute canSeeContact
end
opt viewer is signed in and is not the owner
  LC -> MySQL : SELECT 1 FROM interests WHERE listing_id = ? AND user_id = ?
end
alt contact is visible (owner, admin, or interested seeker)
  LC --> Visitor : page with the owner contact card
else visitor is anonymous
  LC --> Visitor : page with "Log in to express interest"
else seeker has not interested yet
  LC --> Visitor : page with the "I'm interested" button
end
group asserted outcome
  LC --> Visitor : owner contact only when a stored interest exists
end
Visitor -> FC : POST interest (id, _csrf)
FC -> LC : interest()
break guard rejects the request
  LC -> LC : verify_csrf() fails
  LC --> Visitor : 400 "Invalid request token."
end
loop for each file in photos[] on a save
  LC -> LC : size and MIME check
  LC -> MySQL : INSERT listing_photos
end
ref over LC, MySQL : interest existence re-check (§3.5)
Administrator -> FC : GET admin
FC -> AC : dashboard()
par logically independent reads
  AC -> MySQL : SELECT COUNT(*) FROM users
else
  AC -> MySQL : SELECT COUNT(*) FROM listings WHERE status <> 'removed'
else
  AC -> MySQL : SELECT COUNT(*) FROM interests
end
AC --> Administrator : three stat cards
note right of AC
  `par` marks the three counts as independent of each
  other. PHP still issues them one after another, so the
  fragment states logical independence, not true
  concurrency — see §16 row "parallel fragment".
end note
@enduml
```

### 3.10 System sequence diagram — change the interface language

The same exchange serves a signed-out visitor and an account holder, which is why the storage step is an `alt`: the cookie is always written, and the `user_preferences` row only exists to be written when somebody is signed in.

```plantuml
@startuml
title System sequence — POST action=language
actor Visitor
participant "index.php" as FC
participant "LanguageController" as LGC
participant "Preference" as PR
database MySQL
participant "layout.php" as VIEW

Visitor -> FC : POST action=language (language=ar, _csrf, next)
FC -> LGC : update()
break token missing or wrong
  LGC -> LGC : verify_csrf()
  LGC --> Visitor : 400 "Invalid request token. Please reload the page and try again."
end
alt value outside Preference::LANGUAGES
  LGC -> LGC : in_array(language, LANGUAGES, true)
  LGC --> Visitor : flash "Choose one of the listed languages." then 303 to index.php
else value is one of the six
  LGC -> LGC : setcookie(pg_lang, language, 1 year, path, Lax)
  alt visitor is signed in
    LGC -> PR : saveLanguage(userId, language)
    PR -> MySQL : INSERT ... ON DUPLICATE KEY UPDATE language
    MySQL --> PR : ok
  else visitor is a guest
    LGC -> LGC : nothing stored per account
  end
  LGC --> Visitor : flash "Language changed to العربية." then 303 to next
end
Visitor -> FC : GET <next>
FC -> VIEW : render()
VIEW -> VIEW : current_language() = cookie, then row, then Accept-Language, then en
VIEW --> Visitor : <html lang="ar" dir="rtl"> with bootstrap.rtl.min.css
@enduml
```

## 4. Entity-relationship diagram

### 4.1 Physical ER diagram (crow's foot)

```plantuml
@startuml
entity users {
  * id : BIGINT <<PK>>
  --
  name : VARCHAR(120)
  email : VARCHAR(190) <<UQ>>
  phone : VARCHAR(32)
  password_hash : VARCHAR(255)
  role : ENUM(user, admin)
  status : ENUM(active, blocked)
  created_at : TIMESTAMP
}
entity listings {
  * id : BIGINT <<PK>>
  --
  owner_id : BIGINT <<FK>>
  title : VARCHAR(160)
  description : TEXT
  price : DECIMAL(10,2)
  currency : ENUM(EGP, EUR, USD)
  area : VARCHAR(120)
  address : VARCHAR(255)
  room_type : ENUM
  status : ENUM
  created_at : TIMESTAMP
}
entity listing_photos {
  * id : BIGINT <<PK>>
  --
  listing_id : BIGINT <<FK>>
  file_name : VARCHAR(255)
}
entity interests {
  * id : BIGINT <<PK>>
  --
  listing_id : BIGINT <<FK>>
  user_id : BIGINT <<FK>>
  created_at : TIMESTAMP
  UNIQUE(listing_id, user_id)
}
entity listing_ratings {
  * id : BIGINT <<PK>>
  --
  listing_id : BIGINT <<FK>>
  user_id : BIGINT <<FK, nullable for demo>>
  listing_score : TINYINT (1..5)
  owner_score : TINYINT (1..5)
  is_demo : BOOLEAN
  UNIQUE(listing_id, user_id)
}
entity user_preferences {
  * user_id : BIGINT <<PK, FK>>
  --
  theme : ENUM(light, dark)
  language : ENUM(en, ar, fr, it, de, es) NULL
  notify_interest : BOOLEAN
  notify_rating : BOOLEAN
  notify_new_listings : BOOLEAN
  updated_at : TIMESTAMP
}
entity saved_searches {
  * id : BIGINT <<PK>>
  --
  user_id : BIGINT <<FK>>
  label : VARCHAR(80)
  area : VARCHAR(80)
  room_type : VARCHAR(16)
  currency : VARCHAR(3)
  min_price : DECIMAL(10,2)
  max_price : DECIMAL(10,2)
  created_at : TIMESTAMP
  UNIQUE(user_id, label)
}
users ||--o{ listings : owns
listings ||--o{ listing_photos : has
users ||--o{ interests : expresses
listings ||--o{ interests : receives
users ||--o{ listing_ratings : submits
listings ||--o{ listing_ratings : receives
users ||--o| user_preferences : chooses
users ||--o{ saved_searches : saves
@enduml
```

### 4.2 Logical relationship model (cardinality, participation, identifying status)

Every persisted relationship in the schema, with the notation a reviewer expects to see on the ER model.

| # | Relationship | Cardinality | Participation | Foreign key | Identifying? | Delete rule | Notes |
|---|---|---|---|---|---|---|---|
| R-1 | `users` 1 — 0..* `listings` ("owns") | one-to-many | owner: total (a listing cannot exist without one); user: partial | `listings.owner_id → users.id`, `NOT NULL` | non-identifying (surrogate `id` PK) | `ON DELETE CASCADE` | Uniqueness makes it exactly one owner per listing, so the inverse is 1:1 from `listings` to `users` |
| R-2 | `listings` 1 — 0..5 `listing_photos` ("has") | one-to-many, bounded | listing: total; photo: partial (0 allowed) | `listing_photos.listing_id → listings.id`, `NOT NULL` | non-identifying | `ON DELETE CASCADE` | The bound of five is enforced in `savePhotos()`, not in SQL |
| R-3 | `users` * — * `listings` ("interest"), resolved through `interests` | many-to-many → two one-to-many links | interest row: total on both sides | `interests.listing_id`, `interests.user_id`, both `NOT NULL` | non-identifying | `ON DELETE CASCADE` both | `UNIQUE (listing_id, user_id)` reduces each pair to at most one row, so the effective degree is 1:1 per user/listing |
| R-4 | `listings` 1 — 0..* `listing_ratings` ("receives") | one-to-many | listing: total | `listing_ratings.listing_id → listings.id`, `NOT NULL` | non-identifying | `ON DELETE CASCADE` | `CHECK (score BETWEEN 1 AND 5)` on both score columns |
| R-5 | `users` 0..1 — 0..* `listing_ratings` ("submits") | one-to-many, optional side | user: **partial** (`user_id` is nullable) | `listing_ratings.user_id → users.id`, nullable | non-identifying | `ON DELETE CASCADE` | The nullable side is exactly what lets demo rows (`is_demo = 1`) exist with no author; `UNIQUE (listing_id, user_id)` keeps one community rating per pair |
| R-6 | `users` 1 — 0..1 `user_preferences` ("chooses") | one-to-one, optional | user: partial (no row until the first save); preference row: total (it cannot exist without a user) | `user_preferences.user_id → users.id`, `NOT NULL`, and the PK itself | **identifying** — the only one in this schema, because the FK *is* the primary key | `ON DELETE CASCADE` | `theme ENUM('light','dark') DEFAULT 'light'`; `language ENUM('en','ar','fr','it','de','es') NULL DEFAULT NULL` — NULL means "no choice yet", so the browser's `Accept-Language` is consulted and English is the last fallback; three `TINYINT(1)` notification flags `DEFAULT 1`; `updated_at` on update. `Preference::forUser()` supplies the defaults in code, so the absence of a row is not a special case |
| R-7 | `users` 1 — 0..* `saved_searches` ("saves") | one-to-many | user: total (`user_id NOT NULL`); search: partial (an account may save none) | `saved_searches.user_id → users.id`, `NOT NULL` | non-identifying (surrogate `id` PK) | `ON DELETE CASCADE` | `UNIQUE (user_id, label)` — re-saving a name updates that row instead of cloning it; `CHECK` restricts `room_type` and `currency` to the form's own value sets (empty means "any"); `min_price`/`max_price` are `DECIMAL(10,2) NULL`, null meaning "no bound" |

**Relationship types present and absent:** R-6 is the schema's only identifying relationship — `user_preferences.user_id` is the primary key and the foreign key at once, which makes that row an aspect of its account rather than a weak entity in the classic composite-key sense; the other six all keep a surrogate `BIGINT UNSIGNED` key, so no FK enters any of their primary keys. Still absent: no self/unary relationship (a user never references a user); no 1:1 mandatory-partition or subclass table (role and status are `ENUM` attributes, not inheritance — see §6 for the role generalization); no referential cycle (`users` and `listings` are the only referenced ends, so every edge points away from them).

```plantuml
@startuml
title Logical model — cardinality (crow's foot) with participation annotated
hide circle
top to bottom direction
skinparam linetype ortho
skinparam nodesep 65
skinparam ranksep 75
skinparam entity {
  BackgroundColor #F7FAFC
  BorderColor #486581
  FontColor #243B53
}
entity users {
  * id : BIGINT <<PK>>
}
entity listings {
  * id : BIGINT <<PK>>
  ..
  o owner_id : BIGINT <<FK, NOT NULL>>
}
entity listing_photos {
  * id : BIGINT <<PK>>
  ..
  o listing_id : BIGINT <<FK, NOT NULL>>
}
entity interests {
  * id : BIGINT <<PK>>
  ..
  o listing_id : BIGINT <<FK, NOT NULL>>
  o user_id : BIGINT <<FK, NOT NULL>>
}
entity listing_ratings {
  * id : BIGINT <<PK>>
  ..
  o listing_id : BIGINT <<FK, NOT NULL>>
  o user_id : BIGINT <<FK, nullable>>
}
entity user_preferences {
  * user_id : BIGINT <<PK, FK>>
}
entity saved_searches {
  * id : BIGINT <<PK>>
  ..
  o user_id : BIGINT <<FK, NOT NULL>>
}

users -[hidden]right- listings
user_preferences -[hidden]right- saved_searches
users -[hidden]down- user_preferences
saved_searches -[hidden]right- listing_photos
listing_photos -[hidden]down- interests
interests -[hidden]right- listing_ratings

users ||--o{ listings : R-1
listings ||--o{ listing_photos : R-2
users ||--o{ interests : R-3a
listings ||--o{ interests : R-3b
listings ||--o{ listing_ratings : R-4
users |o--o{ listing_ratings : R-5
users ||--o| user_preferences : R-6
users ||--o{ saved_searches : R-7

legend bottom
  || = exactly one,  o{ = zero or many,  o| = zero or one
  |o marks optional participation; relationship details are in the table above.
  R-6 is identifying because user_preferences.user_id is its primary key and foreign key.
endlegend
@enduml
```

## 5. Database specification

| Table | Purpose | Important constraints |
|---|---|---|
| `users` | Account, contact, role, and moderation state | Unique email; role/status enums |
| `listings` | Accommodation details and availability | Owner FK; positive monetary type; indexed search columns |
| `listing_photos` | Generated image file names for each listing | Listing FK; cascade on listing delete |
| `interests` | Seeker/listing interest relationship | Unique listing/user pair; both FKs cascade |
| `listing_ratings` | Community and explicitly marked demo ratings for listing and owner | Scores 1–5; one community rating per listing/user; demo and community averages shown separately |
| `user_preferences` | Per-account appearance, interface language and the three notification switches behind the Settings screen | Primary key is the `users` FK (so at most one row per account); theme enum; `language` enum nullable so "no choice yet" falls through to the browser and then English; flags default to 1; cascade on user delete |
| `saved_searches` | A named copy of the five search controls, reopenable from Settings | Unique (user, label) so a repeat updates in place; `CHECK` on room type and currency; price bounds nullable; cascade on user delete |

The executable table definitions and indexes are in [`../database/schema.sql`](../database/schema.sql).

Optional fictional public sample data is available through [`../database/demo_listing.sql`](../database/demo_listing.sql) and [`../database/demo_ratings.sql`](../database/demo_ratings.sql). The sample owner uses an `example.test` address and placeholder phone, cannot log in, and the sample listing/ratings are explicitly labeled. Demo scores are synthetic demonstration values, not actual user reviews.

## 6. Domain class diagram — conceptual view

This view shows domain state, behavior, relationships, and multiplicities. It is a domain model; persistence is implemented through the `User`, `Listing`, `Preference` and `SavedSearch` data-access classes rather than separate PHP entity classes.

```plantuml
@startuml
skinparam classAttributeIconSize 0

class User {
  - id: int
  - name: string
  - email: string
  - phone: string
  - passwordHash: string
  - role: UserRole
  - status: UserStatus
  + updateProfile(name, email, phone): void
  + changePassword(password): void
  + setPreferences(theme, flags): void
  + publishListing(details): Listing
  + expressInterest(listing): Interest
}

class Listing {
  - id: int
  - title: string
  - description: string
  - price: decimal
  - currency: Currency
  - area: string
  - address: string
  - roomType: RoomType
  - status: ListingStatus
  + edit(details): void
  + changeStatus(status): void
  + addPhoto(file): ListingPhoto
  + remove(): void
}

class ListingPhoto {
  - id: int
  - fileName: string
  + getPublicPath(): string
}

class Interest {
  - id: int
  - createdAt: DateTime
  + record(user, listing): Interest
}

class ListingRating {
  - id: int
  - listingScore: int
  - ownerScore: int
  - isDemo: bool
  - createdAt: DateTime
  + submitOrUpdate(listingScore, ownerScore): void
}

class Preference {
  - theme: Theme
  - language: Language
  - notifyInterest: bool
  - notifyRating: bool
  - notifyNewListings: bool
  - updatedAt: DateTime
  + save(theme, flags): void
  + saveLanguage(language): void
}

class SavedSearch {
  - id: int
  - label: string
  - area: string
  - roomType: RoomType
  - currency: Currency
  - minPrice: decimal
  - maxPrice: decimal
  + reopen(): Listing[*]
}

enum UserRole {
  user
  admin
}

enum UserStatus {
  active
  blocked
}

enum Currency {
  EGP
  EUR
  USD
}

enum RoomType {
  private
  shared
  studio
}

enum ListingStatus {
  available
  reserved
  rented
  removed
}

enum Theme {
  light
  dark
}

class Owner {
  + publishListing(details): Listing
  + setListingStatus(listing, status): void
  + reviewInterests(listing): Interest[*]
}

class Seeker {
  + search(area, priceRange, roomType, currency): Listing[*]
  + saveSearch(label, filters): SavedSearch
  + expressInterest(listing): Interest
  + rate(listing, listingScore, ownerScore): ListingRating
}

class Administrator {
  + moderateUsers(operation, userId): void
  + removeListing(listingId): void
  + systemCounts(): RatingSummary
}

class RatingSummary {
  - communityListingAvg: real {derived}
  - communityOwnerAvg: real {derived}
  - demoListingAvg: real {derived}
  - sampleCount: int {derived}
}

Owner --|> User : generalization\n{role specialisation}
Seeker --|> User : generalization\n{same table, role.is in user.class}
Administrator --|> User : generalization\n{discriminated by role = admin}

User "1" <--> "0..*" Listing : R-1 owns\n{bidirectional navigation\nvia owner_id}
Listing "1" *--> "0..5" ListingPhoto : R-2 contains\n{composition}
User "0..*" <--> "0..*" Listing : R-3 interest\n{logical M:N,\nresolved by Interest}
Listing "1" -- "0..*" Interest : R-3a recorded for
User "1" -- "0..*" Interest : R-3b recorded by
User "0..1" -- "0..*" ListingRating : R-5 submits\n{0..1 end allows demo rows}
Listing "1" *--> "0..*" ListingRating : R-4 receives\n{composition}
User "1" -- "0..1" Preference : R-6 chooses\n{no row until the first save}
User "1" -- "0..*" SavedSearch : R-7 saves\n{one row per label}
Listing "1" --> "0..1" RatingSummary : {derived view}
Listing ..> Currency : <<use>>
Listing ..> RoomType : <<use>>
Listing ..> ListingStatus : <<use>>
Preference ..> Theme : <<use>>
SavedSearch ..> RoomType : <<use>>
SavedSearch ..> Currency : <<use>>
User ..> UserRole : <<use>>
User ..> UserStatus : <<use>>
Seeker ..> Listing : <<use>> searches
Seeker ..> SavedSearch : <<create>> names a filter set
Owner ..> Listing : <<create>> publishes

note right of Interest
  **Association class.** `Interest` resolves the
  M:N association between User and Listing; the
  physical table adds id and created_at, and
  UNIQUE(listing_id, user_id) caps each pair at
  one row. Same treatment for `ListingRating`.
end note

note bottom of ListingPhoto
  **Composition** (filled diamond, `*-->`): a photo's
  lifetime is bound to its listing — FK cascade plus
  `removePhotoFiles()` unlink. `ListingRating` holds
  the same bond.
  **Aggregation** (open diamond, `o-->`) appears in no
  diagram of this project: every whole/part pair is
  destroyed together, so claiming the weaker bond
  would misstate the schema.
end note

note bottom of Preference
  **Flags without delivery.** The three switches are
  stored, read back and rendered checked or not, but
  no code sends anything to anybody: the prototype
  has no mail server and no push channel (§10.8 D-8).
  `SavedSearch` is likewise read-only evidence of a
  past filter set — nothing is matched against new
  listings automatically.
end note

note bottom of Administrator
  Generalization models the *roles* named in SRS §1.3.
  One account can hold the owner and seeker roles at
  once, and the role column discriminates the admin
  subclass, so roles are modelled as subclasses of
  one `users` row rather than separate tables.
end note

legend bottom
  "1" <--> "0..*"   bidirectional navigable association
  "1" --> "0..1"    unidirectional navigable association
  "1" *--> "0..5"   composition (filled diamond)
  "1" o--> "0..*"   aggregation (open diamond) — unused, see note
  Sub --|> Super     generalization (inheritance)
  Impl ..|> Iface    realisation — not present in code, see §10.8 D-6
  A ..> B : <<use>>  dependency (uses without owning)
  A ..> B : <<create>> dependency (creates instances)
  1 / 0..1 / 0..* / 0..5   multiplicity;  {derived} = computed, not stored
endlegend
@enduml
```

## 7. Class diagram — MVC implementation view

This view shows actual PHP classes, their important state and operations, and their code dependencies. Dashed arrows are dependencies; multiplicities belong on domain associations, not on “uses” relationships.

```plantuml
@startuml
skinparam classAttributeIconSize 0
allowmixing

class FrontController <<script, public/index.php>> {
  + dispatch(): void
  --
  route table: 25 action values
}

class AuthController {
  + register(): void
  + login(): void
  + logout(): void
  + profile(): void
  + password(): void
}

class ListingController {
  - ROOM_TYPES: string[]
  - CURRENCIES: string[]
  + index(): void
  + show(): void
  + rate(): void
  + create(): void
  + edit(): void
  + delete(): void
  + updateStatus(): void
  + myListings(): void
  + interest(): void
  + interests(): void
  + saveSearch(): void
  - hasInterest(listingId, userId): bool
  - filtersFromRequest(source): array
  - validatedData(): array
  - savePhotos(listingId): void
}

class SettingsController {
  + index(): void
  + update(): void
  + removeSavedSearch(): void
}

class LanguageController {
  + update(): void
  - returnTarget(): string
}

class AdminController {
  + dashboard(): void
  + users(): void
  + userAction(): void
  + listings(): void
  + removeListing(): void
}

class User <<model>> {
  {static} + create(name, email, phone, password): int
  {static} + byEmail(email): ?array
  {static} + byId(id): ?array
  {static} + updateProfile(id, name, email, phone): void
  {static} + changePassword(id, password): void
}

class Listing <<model>> {
  {static} + search(filters): array
  {static} + find(id): ?array
  {static} + ratingSummary(listingId): array
  {static} + userRating(listingId, userId): ?array
  {static} + saveRating(listingId, userId, listingScore, ownerScore): void
  {static} + create(ownerId, data): int
  {static} + update(id, data): void
  {static} + addPhoto(listingId, fileName): void
  {static} + ownedBy(id, userId): bool
  {static} + updateStatus(id, ownerId, status): void
  {static} + delete(id): void
  {static} + addInterest(listingId, userId): void
  {static} + deleteUser(userId): void
  {static} + interestsForOwner(listingId, ownerId): array
  {static} + ownerListings(ownerId): array
  {static} + adminCounts(): array
  {static} + allForAdmin(): array
}

class Preference <<model>> {
  + THEMES: string[]
  + FLAGS: string[]
  + LANGUAGES: string[]
  {static} + defaults(): array
  {static} + forUser(userId): array
  {static} + save(userId, preferences): void
  {static} + saveLanguage(userId, language): void
}

class SavedSearch <<model>> {
  {static} + forUser(userId): array
  {static} + find(id, userId): ?array
  {static} + save(userId, label, filters): bool
  {static} + delete(id, userId): void
  {static} - price(value): ?string
}

class Database <<core>> {
  {static} - connection: ?PDO
  {static} + connection(): PDO
}

package "Server-rendered PHP templates" {
  artifact "layout.php + partials" as LAYOUT
  artifact "Auth templates" as AuthViews
  artifact "Listing templates" as ListingViews
  artifact "Admin templates" as AdminViews
  artifact "Settings template" as SettingsViews
}

class Helpers <<global function library, app/Core/helpers.php>> {
  {static} + e(value): string
  {static} + url(path): string
  {static} + maps_url(address, engine): string
  {static} + current_theme(): string
  {static} + redirect(path): void
  {static} + csrf_token(): string
  {static} + verify_csrf(): void
  {static} + current_user(): ?array
  {static} + require_login(): array
  {static} + require_admin(): array
  {static} + flash(type, message): void
  {static} + render(view, data): void
}

class PDO <<external, ext-pdo_mysql>> {
  + prepare(sql): PDOStatement
  + query(sql): PDOStatement
  + lastInsertId(): string
}

class PDOStatement <<external>> {
  + execute(params): bool
  + fetch(): array
  + fetchColumn(): mixed
}

FrontController "1" *--> "1" AuthController : <<instantiate>>\nnew + route table
FrontController "1" *--> "1" ListingController : <<instantiate>>
FrontController "1" *--> "1" AdminController : <<instantiate>>
FrontController "1" *--> "1" SettingsController : <<instantiate>>
FrontController "1" *--> "1" LanguageController : <<instantiate>>
FrontController ..> Helpers : <<use>>
Database "1" *--> "0..1" PDO : caches one\nrequest-scoped instance
Database ..> PDO : <<create>>
User ..> Database : <<use>> connection()
Listing ..> Database : <<use>> connection()
Preference ..> Database : <<use>> connection()
SavedSearch ..> Database : <<use>> connection()
Listing ..> PDOStatement : <<create>> prepare()
Preference ..> PDOStatement : <<create>> prepare()
SavedSearch ..> PDOStatement : <<create>> prepare()
AuthController ..> User : <<use>>
AuthController ..> Helpers : <<use>>
AuthController ..> AuthViews : <<render>>
ListingController ..> Listing : <<use>>
ListingController ..> SavedSearch : <<use>>
ListingController ..> Helpers : <<use>>
ListingController ..> ListingViews : <<render>>
SettingsController ..> Preference : <<use>>
SettingsController ..> SavedSearch : <<use>>
SettingsController ..> Listing : <<use>> inbox count
SettingsController ..> Helpers : <<use>>
SettingsController ..> SettingsViews : <<render>>
LanguageController ..> Preference : <<use>> saveLanguage()
LanguageController ..> Helpers : <<use>>
AdminController ..> Listing : <<use>>
AdminController ..> Helpers : <<use>>
AdminController ..> AdminViews : <<render>>
Helpers ..> Database : <<use>> user_is_active()
Helpers ..> Preference : <<use>> current_theme()\naccount_preferences()
Helpers ..> LAYOUT : <<use>> render()

note right of FrontController
  Routes incoming actions to controllers.
end note

note bottom of Helpers
  **Relationship types present here:** composition
  (`*-->`, the front controller owns exactly one
  instance of each controller for the request, and
  `Database` owns one PDO), dependency (`..>` with
  `<<use>>` / `<<create>>` / `<<render>>`), and the
  unidirectional navigability implied by each call.
  **Absent, truthfully:** generalization — every class
  is declared `final` with no parent, so no inheritance
  net exists; realisation — no interface or abstract
  class is implemented today (see §10.8 D-6 for the
  DAO interface that would add it). Neither is faked
  on this diagram.
end note

legend bottom
  A "1" *--> "1" B   composition: A creates and owns B
  A ..> B            dependency (<<use>>, <<create>>, <<render>>)
  --|>               generalization — not applicable (all classes final)
  ..|>               realisation — not applicable (no interfaces yet, D-6)
  o-->               aggregation — not applicable (no shared-lifetime parts)
endlegend
@enduml
```

## 8. Object diagram (bonus)

Runtime snapshot for one request: a signed-in seeker (user 102) posts `action=interest` on listing 204, which is `available` and owned by user 101.

```plantuml
@startuml
title Object diagram — instances alive while POST action=interest is served
skinparam objectBorderColor #426A83

object "index.php\n(front controller)" as FC {
  action = "interest"
  routes = 25 entries
}
object "ListingController\n:lc1" as LC {
  ROOM_TYPES = private | shared | studio
  CURRENCIES = EGP | EUR | USD
}
object "Listing\n(static data-access class)" as LM
object "Database\n(static)" as DBS
object "PDO\n:pdo1" as PDO {
  dsn = mysql:host=127.0.0.1;port=3306;dbname=pg_accommodation
  ERRMODE = EXCEPTION
  EMULATE_PREPARES = false
}
object "PDOStatement\n:st41" as INS {
  sql = INSERT IGNORE INTO interests …
  params = [102, 204]
  rowCount = 1
}
object "PDOStatement\n:st42" as CHK {
  sql = SELECT 1 FROM interests WHERE …
  params = [204, 102]
  fetchColumn = 1
}
object "$_SESSION" as SESS {
  user = id 102, name "Sara", role "user"
  csrf_token = "9c1f…e7"
  flash = success: "Your interest has been recorded…"
}
object "listings row\n:204" as L {
  owner_id = 101
  status = "available"
  price = 3500.00
  currency = "EGP"
  room_type = "private"
}
object "interests row\n:77" as I {
  listing_id = 204
  user_id = 102
  created_at = "2026-10-29 18:42:11"
}
object "users row\n:101 (owner)" as OWNER {
  name = "Omar"
  phone = "+20 100 000 0000"
  status = "active"
}

FC --> LC : 1 dispatch lc1.interest()
LC --> SESS : 2 require_login()\nverify_csrf()
LC --> LM : 3 Listing::addInterest(204, 102)
LM --> DBS : 4 Database::connection()
DBS --> PDO : 5 returns the one\nrequest-cached instance
PDO --> INS : 6 prepare + execute
PDO --> CHK : 7 prepare + execute
INS --> I : 8 creates
CHK --> I : 9 confirms existence
LM ..> L : 10 status guard\n(INSERT … SELECT … WHERE status='available')
L --> OWNER : 11 owner_id
LC --> SESS : 12 writes flash, then 303 redirect
note bottom of SESS
  No new instance graph is kept between
  requests: PHP rebuilds these objects per
  request, so the diagram is a snapshot of a
  single request, not a persistent object net.
end note
@enduml
```

## 9. Communication diagram (bonus)

Same collaboration expressed as numbered message links, for the richer flow "owner publishes a listing with two photos" (`action=create`, both uploads valid).

```plantuml
@startuml
title Communication diagram — POST action=create with two photos
skinparam objectBorderColor #426A83

object "index.php\nfront controller" as FC
object "ListingController\n:lc1" as LC
object "Listing\n(data access)" as LM
object "finfo" as MIME
object "Database → PDO" as DB
object "public/uploads/" as FS
object "listings row\n:205" as L
object "listing_photos\n:311, :312" as P
object "layout + listings/form\n(view)" as V

FC -> LC : 1 create()
LC -> LC : 1.1 require_login()
LC -> LC : 1.2 verified POST / CSRF
LC -> LC : 1.3 validatedData()
LC -> LM : 1.4 create(101, data)
LM -> DB : 1.5 INSERT listings
DB -> L : 1.6 row 205, lastInsertId
LC -> MIME : 1.7 file(tmp) per photo
MIME -> LC : 1.8 image/jpeg, image/png
LC -> FS : 1.9 move_uploaded_file()\nrandom 40-hex name
LC -> LM : 1.10 addPhoto(205, name) ×2
LM -> DB : 1.11 INSERT listing_photos
DB -> P : 1.12 rows 311, 312
LC -> LC : 1.13 flash("Accommodation created.")
LC -> FC : 1.14 redirect → 303 show&id=205
FC -> V : 1.15 next request renders details\nwith owner contact gate
note bottom of LC
  Messages 1.9–1.12 repeat per accepted file. If any
  step throws, the controller deletes the newly created
  listing 205 and unlinks stored files (compensating
  action), then re-renders the form with the error.
end note
@enduml
```

## 10. System architecture and applied patterns

### 10.1 Structural view

```plantuml
@startuml
title Layered view of the implemented system
skinparam packageStyle rectangle

package "Presentation (View)" {
  [layout.php + partials] as LAYOUT
  [auth/, listings/, admin/, settings/ templates] as TEMPLATES
  [assets: style.css, app.js] as ASSETS
}
package "Control (Controller)" {
  [public/index.php — front controller and router] as FC
  [AuthController] as AUTH
  [ListingController] as LISTING
  [AdminController] as ADMIN
  [SettingsController] as SETTINGS
  [LanguageController] as LANGUAGE
  [Core/helpers.php — request, session, CSRF, guard, render] as HELPERS
}
package "Data access (Model)" {
  [User] as USERDAO
  [Listing] as LISTINGDAO
  [Preference] as PREFDAO
  [SavedSearch] as SAVEDDAO
}
package "Infrastructure (Core)" {
  [Database — request-scoped PDO singleton] as DB
}
database "MySQL: pg_accommodation" as SQL
artifact "public/uploads/ image files" as UPLOADS
cloud "Browser: HTML5 + Bootstrap 5.3.3" as BROWSER

BROWSER --> FC : HTTP (local development)\nGET action | POST form
FC --> AUTH
FC --> LISTING
FC --> ADMIN
FC --> SETTINGS
AUTH --> USERDAO
LISTING --> LISTINGDAO
LISTING --> SAVEDDAO
ADMIN --> LISTINGDAO
SETTINGS --> PREFDAO
SETTINGS --> SAVEDDAO
SETTINGS --> LISTINGDAO
AUTH ..> HELPERS
LISTING ..> HELPERS
ADMIN ..> HELPERS
SETTINGS ..> HELPERS
HELPERS ..> LAYOUT : render()
LAYOUT --> TEMPLATES
TEMPLATES --> ASSETS
USERDAO --> DB
LISTINGDAO --> DB
PREFDAO --> DB
SAVEDDAO --> DB
HELPERS ..> DB : user_is_active()
HELPERS ..> PREFDAO : current_theme()
DB --> SQL
LISTING ..> UPLOADS : move_uploaded_file
LISTINGDAO ..> UPLOADS : unlink on delete
note right of FC
  app/ and database/ stay outside the
  served document root.
end note
@enduml
```

### 10.2 Deployment view (target local environment)

```plantuml
@startuml
title Deployment — XAMPP local development
node "Client device" as CLIENT {
  artifact "Browser (desktop / mobile)\nBootstrap 5 responsive pages" as BROWSER2
}
node "XAMPP host 127.0.0.1" as HOST {
  node "Apache HTTPD" as APACHE {
    artifact "Document root public/\nindex.php, assets/, uploads/" as WEBROOT
  }
  node "PHP 8 runtime" as PHPRT {
    artifact "app/Controllers, app/Models,\napp/Core, app/Views" as APPCODE
  }
  node "MySQL 8 (InnoDB)" as MY {
    database "pg_accommodation" as SQL2
  }
  file "public/uploads/" as UPL
  file "PHP error log" as LOGF
}
artifact "Git / GitHub (source control)" as GIT

BROWSER2 --> WEBROOT : HTTP (local development)
WEBROOT --> APPCODE : front controller include
APPCODE --> SQL2 : PDO prepared statements
APPCODE --> UPL : listing photo files
APPCODE --> LOGF : error_log()
GIT ..> APPCODE : versioned
note bottom of UPL
  Names are server-generated random hex, so a
  guessed URL cannot enumerate uploaded files.
end note
@enduml
```

The deployment above is not only drawn: it was run. [`tools/apache/httpd-pg.conf`](../tools/apache/httpd-pg.conf)
serves the app from Apache 2.4.58 with PHP 8.2.12 at `http://localhost:8080/pg/` — an `Alias` to
`public/` plus `SetEnv APP_BASE_URL /pg`, which `url()` and `redirect()` read so a subfolder needs
no code change. Checked against the running server: the page and `assets/style.css` return `200` with
`/pg`-prefixed links; `/pg/uploads/` returns `403` because `public/uploads/.htaccess` is enforced —
the guard the PHP development server ignores, which is why Apache is the documented target; a login
`POST` without `_csrf` returns `400`; and `GET /pg/../app/Core/Database.php` returns `404`, confirming
`app/` and `database/` stay outside the served root. The two directives that are easy to leave out and
fatal without are `PHPIniDir` (without it mod_php loads no extensions and every request dies with
"PDOException: could not find driver") and `DirectoryIndex index.php` (Apache's default looks for
`index.html`, so `/pg/` alone returns `404`).

### 10.3 Request lifecycle

| Step | Location | Responsibility |
|---|---|---|
| 1 | `public/index.php:16-23` | Set HttpOnly/SameSite=Lax cookie parameters, `secure` when HTTPS, start the session, send `X-Content-Type-Options: nosniff` |
| 2 | `public/index.php:26-32` | PSR-4-style autoloader maps `App\…` to `app/…`; loads the helper functions |
| 3 | `public/index.php:35-66` | Read `?action=`, build the 25-entry route table of `[controller, method]` pairs; the newest are `save-search` → `ListingController::saveSearch`, `settings` → `SettingsController::index`, `settings-update` → `SettingsController::update`, `remove-saved-search` → `SettingsController::removeSavedSearch` and `language` → `LanguageController::update` |
| 4 | `public/index.php:69-72` | Unknown action → `404 Page not found.` |
| 5 | `public/index.php:74-80` | Re-read the account status of the session user and drop the session if it was blocked meanwhile, then dispatch |
| 6 | controller method | Guard (`require_login` / `require_admin`) → `verify_csrf()` on every mutating POST → validate input → call model |
| 7 | `app/Models/*` | Parameterized SQL only; domain guards live in the `WHERE` clause (`status='available'`, `owner_id=?`) |
| 8 | `app/Core/Database.php` | Provide the single request-scoped PDO connection |
| 9 | `app/Core/helpers.php:127-133` → `app/Views/layout.php:60` | Two-step view: page template inside the shared layout; every value passes through `e()` |
| 10 | `app/Core/helpers.php:64-70` | Mutations finish with 303 redirect plus flash message (Post/Redirect/Get) |
| 11 | `public/index.php:81-90` | `catch (Throwable)`: log server-side, generic message in production, message only in `APP_ENV=development` |

### 10.4 Architectural patterns applied

| Pattern | Applied in | Evidence | Why it fits this project |
|---|---|---|---|
| **Model-View-Controller** | whole `app/` tree | `app/Controllers` (workflow + authorization), `app/Models` (SQL), `app/Views` (templates) | Required by the brief; keeps presentation swap-able and models testable in isolation |
| **Front Controller** | `public/index.php:16-98` | One entry point owns session setup, routing table, blocked-account re-check and the global error handler | Single place for cross-cutting security policy; `app/` stays outside the document root |
| **Page Controller** | the five controller classes | `AuthController`, `ListingController`, `AdminController`, `SettingsController`, `LanguageController`, one method per route | Small system; avoids the complexity of a command-per-request framework |
| **Template View + Two-Step View** | `app/Views/layout.php`, `app/Core/helpers.php:127-133` | `render('listings/show', $data)` extracts variables, then the layout requires the page view at line 60 | Shared navigation/flash/footer without duplication |
| **Partial template (view component)** | `app/Views/partials/errors.php`, `partials/map-links.php`, `partials/setup-error.php` | `errors.php` is included by the register/login/profile/password/listing-form/search/settings pages; `map-links.php` by the search card and the detail page, both fed the stored address through `maps_url()`; `setup-error.php` is required from the front controller's catch block and renders without the layout, Bootstrap or a database read | One validation-error presentation for all forms, one map-link pair for every address shown, one setup page that still renders when the database is the thing that failed |
| **Layered separation of the web root** | `public/` vs `app/`, `database/` | Only `index.php`, `assets/`, `uploads/` are directly servable | Configuration and source are not reachable by URL |

### 10.5 Design patterns applied

| Pattern | Applied in | Evidence | Note |
|---|---|---|---|
| **Singleton (lazy, static)** | `app/Core/Database.php:18, 35-52` | `private static ?PDO $connection`; the instance is created once and reused; `settings()` (24-33) is the one place the `DB_*` coordinates are read; `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `FETCH_ASSOC` set centrally | Scope is one PHP request, which is the correct granularity for shared-nothing PHP; prevents a connection per model call |
| **Data Access Object / Record Gateway** | `app/Models/User.php`, `app/Models/Listing.php`, `app/Models/Preference.php`, `app/Models/SavedSearch.php` | Every table's SQL lives behind static methods (`byEmail`, `search`, `saveRating`, `updateStatus`, `forUser`, `save`, `delete`); callers receive arrays | Named DAO rather than Repository: rows/arrays are returned, not entity objects (see 10.7) |
| **Guard clause for access control** | `helpers.php:54-72` and ownership checks | `require_login()` redirects + flashes; `require_admin()` returns 403; `Listing::ownedBy()`, `updateStatus … AND owner_id = ?` | Programmatic rather than interceptor-based, because PHP executes one request per script |
| **Post/Redirect/Get + Flash Session** | `helpers.php:26-30, 74-77`; `layout.php:3-4, 47-49` | Every successful mutation calls `redirect(...)` (303) and the layout consumes `$_SESSION['flash']` once | Removes the resubmit-on-refresh problem for interest, rating, status, moderation, settings and saved-search forms |
| **Compensating action (saga-lite)** | `ListingController::form()` + `removeFailedNewListing()` (142-150), `savePhotos()` (197-204) | If a photo is rejected after the row was inserted, the new listing is deleted and already-stored files are unlinked | Chosen instead of an DB transaction because photo files live on the filesystem |
| **Template method–style flow** | the five controllers | Each mutating action repeats login guard (except `LanguageController`, which is open by design) → CSRF verify → validate → persist → flash → redirect | Consistent, reviewable shape across modules |
| **Safe output / view helper** | `helpers.php:6-9` (`e()`), `format_money()` (11-18), `url()` (20-24), `maps_url()` | All dynamic values in views pass through `e()`; file names are URL-encoded in image `src`; the Google/Apple map hrefs are built by `maps_url()` from the stored address, then escaped by the same `e()` | Central XSS and formatting rules in one place |
| **Static factory for domain decisions** | `Listing::addInterest()` (155-168), `saveRating()` (97-105) | Availability enforced inside `INSERT … SELECT … WHERE status='available'`; `INSERT … ON DUPLICATE KEY UPDATE` gives one updatable rating per user/listing | Rules cannot be bypassed by another caller |
| **Fail-visible error handler (classifier + probe)** | `app/Core/Diagnostics.php`, `app/Views/partials/setup-error.php`, `tools/doctor.php` | `forError()` maps the PDO driver number carried in `errorInfo[1]` (2002/1045/1049/1054/1146, plus "could not find driver") to the missing prerequisite and the command that fixes it; `environment()` answers the same questions without a database at all, using a server-level connection and a real write probe in `public/uploads`; the partial is required with no layout, no translation call and no model | The class documents that no method throws, so the handler cannot fail the way the old handler did (translate through the broken connection, then emit a blank page); `doctor.php` exits 0 or 1 for scripts and editors (NFR-10, TC-37/TC-38) |

### 10.6 Cross-cutting decisions

- **Security (NFR-01–05):** `password_hash`/`password_verify`; `session_regenerate_id(true)` on login; `hash_equals()` for CSRF; MIME allow-list with `finfo` plus random generated file names; parameterized SQL everywhere; blocked sessions revoked at dispatch.
- **Privacy (NFR-06):** the owner contact card renders only when `$canSeeContact` is true — owner, administrator, or a seeker with a stored interest (`ListingController::show()` 48-50); the interested-user table is restricted to the owner (`interests()` 266-268).
- **Integrity (NFR-12):** FK `ON DELETE CASCADE`, `CHECK (score BETWEEN 1 AND 5)`, unique keys for email, interest pair and rating pair; `Listing::delete()`/`deleteUser()` remove the referenced files after the cascades.
- **Availability of data:** uploads are treated as derived artifacts — an unlink failure is logged, not surfaced to the user.

### 10.7 Patterns considered and deliberately not applied

| Pattern | Why not now | What would trigger adopting it |
|---|---|---|
| Domain entity objects + Repository (the classes drawn in §6) | PHP arrays from the DAO are enough for 7 tables; entity hydration would add indirection without behavior today | Ratings/interest rules grow beyond a guard clause, or unit tests must run without a database |
| **Observer** | Owners read the interest list on demand; there is no push channel. The Settings switches record intent only — nothing observes an event and sends it (§10.8 D-8) | Email/in-app notification when interest or a rating arrives, now that the preference flags exist to gate it |
| **Strategy / Specification** for search filters | `Listing::search()` builds one WHERE clause with four conditions; a filter-object hierarchy is more code for the same result | Two more filter dimensions plus sorting and paging options |
| **Dependency Injection container** | Static `Database::connection()` is adequate at five controllers; a container is framework-scale machinery | Multiple environments/databases or test doubles |
| **Unit of Work / DB transaction** | Photo storage is the filesystem, so a transaction alone cannot make the flow atomic | Move uploads to object storage, or require all-or-nothing multi-row writes |
| **Controller middleware pipeline** | Route table is explicit and short; guards are visible at the top of each action | Route count grows enough that a missed guard becomes a realistic risk |

### 10.8 Known deviations (recorded for review)

Eleven deviations were logged across the two phases. Ten are open; D-9's language selector is now
enabled, but its translation catalogues remain incomplete. Its row is kept so the earlier claim
stays traceable; the Settings screen still has the partial cards recorded as D-8, D-10 and D-11.

| # | Deviation | Location | Impact | Suggested resolution |
|---|---|---|---|---|
| D-1 | SQL executed in a controller instead of the model | `ListingController::hasInterest()` 84-89 | Breaks the "all SQL in models" invariant | Add `Listing::interestExists(listingId, userId)` |
| D-2 | SQL executed in a controller | `AuthController::password()` 119-121 | Same | Add `User::passwordHash(id)` |
| D-3 | SQL executed in a controller | `AdminController::users()` 21, `userAction()` 39-40 | Admin queries bypass the DAO | Add `User::all()` and `User::setStatus(id, status)` |
| D-4 | Plain-text error responses for 400/403/404, and for a 500 that is not about the setup | `public/index.php:77-79`, `verify_csrf()`, guard exits | Correct HTTP codes, but no styled page. The 500 path is the exception since this revision: a failure caused by the machine renders a styled page naming the cause and the remedy (`app/Views/partials/setup-error.php`, `app/Core/Diagnostics.php`), because a blank 500 was indistinguishable from a broken login | Render the layout with an error view for the remaining three codes; the layout needs the database, so the setup page deliberately does not use it |
| D-5 | Models are static-only | `app/Models/*` | Verification requires a live database | Wrap the DAO behind an interface if unit tests are added |
| D-6 | No `interface` or `abstract` class exists, so no **realization** relationship can be drawn truthfully | `app/Core/Database.php`, `app/Models/*`, `app/Controllers/*` (all `final`, no parent) | The class diagram cannot show the `<<realization>>` dashed-triangle edge; polymorphism is limited to route dispatch | Introduce `DataAccess` (or `Repository`) and let `User`/`Listing` implement it — one dashed edge per model then becomes real |
| D-7 | The `removed` listing status is **read but never written**, so the state is unreachable | enum in `database/schema.sql:31`; read at `ListingController.php:43, 65`, `Listing.php:222`; never assigned — `updateStatus()` whitelists only `available`/`reserved`/`rented` at `ListingController.php:228`, and moderation deletes the row (`Listing::delete`) | Dead branch in the state machine (§15.1) and a wasted enum value; the guards at 43/65 can never fire | Either let owners/admins set `removed` (soft delete, keeps history) or drop the value from the enum and the two guards |
| D-8 | The three notification switches are **stored but nothing is delivered** | `app/Views/settings/index.php` switches, `user_preferences.notify_*` columns, `Preference::save()`; no `mail()` or transport call exists anywhere in `app/` | The screen asks an owner what they want to hear about and then never sends it, so the flags are intent recorded with no effect; §10.7's Observer row stays unpaid | Emit from the existing events (`interest()`, `saveRating()`, a listing whose area matches a `saved_searches` row) through a configured transport, or drop the switches until one exists |
| D-9 | **Closed in this revision.** The language selector persists a choice and all six catalogues now ship complete — 215 strings each for ar, fr, it, de and es against the 215 the code asks for | `app/Lang/{en,ar,fr,it,de,es}.php`, `t()`/`current_language()`/`negotiate_language()` in `app/Core/helpers.php`, the `pg_lang` cookie and `user_preferences.language` column (`migrations/006`), `app/Controllers/LanguageController.php`, and `lang`/`dir` plus Bootstrap RTL in `app/Views/layout.php` | Was: English text shown for every selection until non-English catalogues were added; Arabic layout direction still changed to RTL. Now: the whole interface, including flash and validation messages, renders in the chosen language | Keeping it closed is a check, not a promise: `php tools/check-languages.php` (the VS Code task `php: check translation catalogues`) fails when a key has no translation, when a catalogue holds a string no code asks for, or when a `%1$s` placeholder changes shape. Recorded in TR-11, TC-34…TC-36 |
| D-10 | The Plan card is **static text with no billing behind it** | `app/Views/settings/index.php` (`badge text-bg-primary` "Free" plus one sentence); no price, subscription or payment code anywhere in the project | Reads like a pricing screen for a product with exactly one plan; nothing can be bought or compared | Keep as an honest "what this prototype is" note, or remove the card until a paid tier is specified |
| D-11 | The Inbox counts `interests` rows **only** — there is no private-message table | `SettingsController::index()` sums `interest_count` over `Listing::ownerListings()`; `database/schema.sql` has no messages table | The card is labelled "Inbox" while it reports the interest backlog; a user expecting conversation threads finds none (the SRS already states contact happens outside the system) | Retitle the card "Interests", or add a `messages` table with its own gateway before claiming an inbox |

## 11. Front-end design for all functions

### 11.1 Shared page shell

Every screen is produced by `app/Views/layout.php`; there is no separate SPA or template engine.

| Region | Bootstrap construction | Behavior |
|---|---|---|
| Head | `meta viewport`, Bootstrap 5.3.3 CSS from CDN, `assets/style.css` | `<html lang="en" data-bs-theme="light\|dark">` (`layout.php:14`), per-page `<title>` from `$title` |
| Navbar | `navbar navbar-expand-lg navbar-dark bg-dark` inside `.container`, collapsible via `navbar-toggler` + `data-bs-toggle="collapse"`, `aria-label="Toggle navigation"` | Role-conditional links: *Find a room* always; *Post accommodation* and *My listings* when signed in; *Administration* only for `role=admin`; a language picker for everyone (POST form to `action=language` with hidden `_csrf` and `next`, `select#navbarLanguage name="language"` holding the six endonyms behind a `visually-hidden` `<label>`, and an *Apply* `btn-outline-light btn-sm`); right side shows *Settings*, *Profile* + a logout **form button** (POST with CSRF) when signed in, otherwise *Log in* / *Register* |
| Flash band | `main.container.py-4` first child; `alert alert-danger` / `alert-success` with `role="alert"` | Consumes and clears `$_SESSION['flash']` at `layout.php:9-10, 57-59` |
| Page body | required at `layout.php:60` | One of the 14 screens in 11.3 |
| Footer | `border-top py-4 mt-5`, muted small text | Standing reminder to verify details with the owner |
| Scripts | Bootstrap bundle, then `assets/app.js` with `defer` | Progressive enhancement only — see 11.5 |

**Design tokens** (`public/assets/style.css:4`): six colour custom properties on `:root` — `--ink #17212b`, `--accent #145da0`, `--surface #f5f7fa`, `--page #fff`, `--line #e3e8ee`, `--muted #64748b`; four card classes `.form-card` (max-width 720px), `.filter-card`, `.contact-card` (max-width 520px), `.stat-card` (min-height 125px) share `border-radius: .75rem` and a 1.25rem padded surface; image classes `.listing-photo` (210px, `object-fit: cover`), `.listing-detail-photo` (max-height 360px), `.thumbnail` (112×84), `.photo-placeholder` (centered grid, muted text); `.listing-description` caps line length at `75ch`; `.map-links`/`.map-link` keep the Google/Apple pin pair inline under the address at `.8rem`.

**Theming** (`app/Views/layout.php:14`, `public/assets/style.css:21-27`): the appearance switch is Bootstrap 5.3's own `data-bs-theme` attribute on `<html>`, not a project class, so Bootstrap's components and the project layer change together. The value comes from `current_theme()`, which reads `Preference::forUser()` once per request and memoises it, so a signed-in account costs one extra query per page and a guest costs none (guests get `light`). The six tokens above are re-declared under `[data-bs-theme="dark"]` (`--ink #e8eef5`, `--accent #7db4e6`, `--surface #1b2430`, `--page #12181f`, `--line #2d3a49`, `--muted #9fb0c1`) and every other rule reads the current set, which is why no rule needed a second copy. Three Bootstrap button variants keep their light-theme inks and fail on a dark card — `.btn-outline-primary` measured 3.43:1 — so the project layer overrides `.btn-outline-primary`, `.btn-dark` and `.btn-outline-dark` inside the dark block with light-on-dark fills and inks.

### 11.2 Interaction model

| Concern | Design decision |
|---|---|
| Navigation | Server-side links shaped `index.php?action=…`; the router is the only navigation authority |
| Reads | `GET` (search, detail, lists) → bookmarkable and refresh-safe |
| Writes | `POST` forms only, each carrying `<input type="hidden" name="_csrf">`; response is 303 + flash |
| Validation | HTML5 attributes (`required`, `type=email`, `minlength`, `min`/`max`/`step`, `maxlength`, `accept`) give instant feedback; the controller re-validates identically and re-renders with `partials/errors.php` |
| Value retention | Form fields re-echo `$_POST` (or the loaded record when editing) so a rejected submission is not retyped |
| Destructive actions | `data-confirm` message plus the shared submit handler in `app.js` |
| Access-denied rendering | Controls are not merely hidden: the contact card is rendered only when authorized, and the rating form only for a signed-in non-owner |

### 11.3 Screen inventory — every function

| # | Screen (URL) | Function (FR) | Bootstrap layout | Controls | Feedback & states |
|---|---|---|---|---|---|
| S-01 | Find a room — `action=home` | Search & browse (FR-05) | Header row `d-flex flex-wrap` + `.filter-card` `row g-3` + a separate `form.save-search row g-2` under it + result `row g-4` of `col-md-6 col-lg-4` cards `h-100 shadow-sm` | Area text (col-md-4), Room type select (col-md-2), Currency select (col-md-2), Min/Max price number inputs (col-md-2 each), dark Search button (`w-100`, `d-flex align-items-end`); *Save this search* text input (`maxlength=80`, `required`) + CSRF and five hidden fields replaying the filters on screen + `btn-outline-dark` Save — that POST form to `action=save-search` renders only for a signed-in visitor | Card shows photo or `.photo-placeholder` "Photo not provided", title + `format_money` price, area · room type, the Google/Apple map-link pair from `partials/map-links.php` (new tab, `rel="noopener noreferrer"`), community and separately labeled demo rating lines, 130-char description trim with `…`, *View details* (`mt-auto`); empty set → "No available rooms matched those filters."; invalid currency → danger alert list; signed-in users get a *Post a room* button; a saved search comes back here with "Search saved as …", an empty or over-long label lands on S-14 with "Name the search with at most 80 characters." |
| S-02 | Listing details — `action=show&id=` | Detail view, interest, ratings (FR-04, FR-06, FR-11) | `article` with `d-flex flex-wrap justify-content-between` title/price block; photos `row g-3` of `col-sm-6 col-lg-4`; `.contact-card` sections | Back-to-search link; Google/Apple map-link pair directly under the address line; two `form-select` star pickers (1–5) inside `.form-card`; "I'm interested" `btn-primary` POST form | Description via `nl2br(e())`; status and address lines; rating block states: community rows if count > 0 else "No community ratings yet.", demo block only when demo rows exist; owner contact card (mailto/tel links) only for owner/admin/interested seeker; anonymous visitors get "Log in to rate…"/"Log in to express interest…"; non-available listing shows no interest button; unknown/removed id → plain `404 Accommodation not found.` |
| S-03 | Post accommodation — `action=create` | Create listing + photos (FR-03, FR-04) | `.form-card` (≤720px), first row `row` of four `col-md-3` fields | Title (160), Description textarea `rows=5` (10 000), Price `number min=0.01 max=99999999 step=0.01`, Currency select (EGP/EUR/USD), Area (120), Room type select (`Choose…`), Address (255), `photos[]` file input `multiple accept="image/jpeg,image/png,image/webp"`, Save `btn-primary`; `enctype=multipart/form-data` | Field errors from the controller in `partials/errors.php`; upload errors ("Each photo must be 5 MB or smaller.", "Photos must be JPG, PNG, or WebP images.", "…no more than five photos."); success → redirect to S-02 with "Accommodation created." |
| S-04 | Edit accommodation — `action=edit&id=` | Update listing (FR-03) | Identical to S-03 | Same controls, prefilled from the record; existing photos shown as `.thumbnail` strip | Non-owner or unknown id → `404 Accommodation not found.`; success flash "Accommodation saved." |
| S-05 | My listings — `action=my-listings` | Own-listing management (FR-03, FR-07) | Header `d-flex justify-content-between` + `.table-responsive` `table align-middle` | Per row: status `form-select-sm` + Update button in an inline POST form; interests link "N users" to S-06; Edit link; Delete POST button (`btn-outline-danger`, `data-confirm`) | Empty → "You have not posted any accommodation yet."; status restricted to available/reserved/rented; `visually-hidden` label per status select; flashes "Listing status updated." / "Accommodation removed." |
| S-06 | Interested users — `action=interests&id=` | Owner interest review (FR-07) | `.table-responsive` table | Read-only rows: name, mailto email, tel phone, `created_at` | Empty → "No users have expressed interest yet."; only active seekers listed; a non-owner receives `403` text response |
| S-07 | Register — `action=register` | Account creation (FR-01) | `.form-card` | Name, email (`type=email autocomplete=email`), phone, password (`type=password minlength=10 autocomplete=new-password`), Register button | Duplicate email → "An account with that email already exists."; success → redirect to S-08 with "Account created. Please log in." |
| S-08 | Log in — `action=login` | Authentication (FR-01) | `.form-card` | Email, password (`autocomplete=current-password`), Log in | Generic "The email or password is incorrect."; blocked account → "This account is currently unavailable. Contact the administrator."; success → 303 to S-01 |
| S-09 | Profile — `action=profile` | Profile edit (FR-02) | `.form-card` | Name, email, phone, Save profile, secondary *Change password* outline button | "That email address is already in use."; session copy refreshed so nav labels update; "Profile updated." |
| S-10 | Change password — `action=password` | Password change (FR-02) | `.form-card` | Current password, New password (`minlength=10`), Change password | "Current password is incorrect." / "New password must be at least 10 characters long."; "Password changed." |
| S-11 | Admin dashboard — `action=admin` | Overview counts (FR-10) | `row g-3` of three `col-md-4` `.stat-card`, `display-6` numbers, then two outline buttons | Links to S-12, S-13 | Counts are users, non-removed listings, interests; a signed-in non-admin gets `403`, an anonymous visitor is redirected to S-08 |
| S-12 | Manage users — `action=admin-users` | User moderation (FR-08) | `.table-responsive` table | Per row Block/Unblock (`btn-outline-warning`) and Delete (`btn-outline-danger`, `data-confirm`) POST forms; both omitted for the administrator's own row | "User moderation updated."; self-moderation attempt flashes "You cannot change your own administrator account here." |
| S-13 | Review listings — `action=admin-listings` | Listing moderation (FR-09) | `.table-responsive` table | Title link to S-02; Remove POST button with `data-confirm` | "Listing removed."; cascade deletes photos, interests and ratings |
| S-14 | Settings — `action=settings` | Appearance, notification switches, saved searches, inbox count, interface language (FR-13, FR-14, FR-15, FR-17 and FR-18 in SRS §4; re-opening a search serves FR-05; the map links on S-01/S-02 serve FR-16. Three parts of the screen are deliberately partial — §10.8 D-8, D-10 and D-11) | `d-flex flex-wrap justify-content-between` header with an *Account details* outline button, then `row g-4` of three `col-lg-6` columns holding five `.filter-card` blocks (settings form, Saved searches, Inbox, Language, Plan) | POST form to `action=settings-update` with hidden `_csrf`: two `form-check` radios named `theme` (light, dark) and three `form-check form-switch` checkboxes (`notify_interest`, `notify_rating`, `notify_new_listings`), then *Save settings* `btn-primary`; Saved-searches `list-unstyled` rows, each an `fw-semibold` link back to S-01 plus its own POST form to `action=remove-saved-search` (hidden `_csrf` and `id`) with a `btn-sm btn-outline-danger` *Remove*; *View interests* outline button to S-06; separate POST form to `action=language` carrying hidden `_csrf`, hidden `next` set to the current request URI, `select#settingsLanguage name="language"` with the six endonyms, named by a `<label for="settingsLanguage">`, and an *Apply* `btn-primary`; static Plan badge | Unknown theme value → flash "Choose either the light or the dark appearance." and the stored row is left as it was; missing or wrong token → `400` from `verify_csrf()` before any write; anonymous GET → 303 to S-08 with "Please log in to continue."; a saved appearance renders on every page from the next request (S-14 and S-01 both measured `data-bs-theme="dark"`); empty list → "Nothing saved yet. Set filters on the search page, then choose *Save this search*."; each row's summary reads "Any area"/"Any type" for blank filters and "up to X", "from X" or "X – Y" for a priced bound in its own currency; Remove → flash "Saved search removed."; Inbox prints "One interest is waiting on your listings." or "N interests are waiting on your listings." counted from the `interests` rows on this account's own listings (D-11); an unknown `language` value → flash "Choose one of the listed languages." and nothing is written; a valid one sets the `pg_lang` cookie, writes `user_preferences.language` when signed in, flashes "Language changed to X." and returns to `next`, so the whole page re-renders in that language and Arabic flips `dir="rtl"` with the mirrored stylesheet; Plan carries a `small text-muted` sentence saying there is no billing (D-10); a crafted `remove-saved-search` for another account's id removes nothing and shows no error page |
| — | Log out | Session end (FR-01) | Navbar POST form styled `btn-link nav-link` | CSRF-bearing submit | Session emptied, cookie expired, redirect to S-01 |

### 11.4 Responsive behavior

| Breakpoint | Effect |
|---|---|
| `< 576px` | `table-responsive` lets wide tables scroll (`style.css` sets `.table { min-width: 700px }` under 575.98px so columns stay readable); navbar collapses to the toggler; filter fields stack to full width (`col-md-*` collapse); card images stay 210px tall with `object-fit: cover` |
| `≥ 576px` | Detail photos become `col-sm-6` (two across); thumbnails and form fields widen |
| `≥ 768px` | Search cards two per row, filter row groups into the six/two/two/two rhythm, listing form's price/currency/area/room-type row renders inline |
| `≥ 992px` | `navbar-expand-lg` shows the full horizontal navigation; search cards three per row (`col-lg-4`); detail photos `col-lg-4`; Settings cards two per row (`col-lg-6`), stacking to full width below it |
| Everywhere | `.container` max width, `form-card` capped at 720px for line length, `contact-card` at 520px, description `75ch` |

### 11.5 Client-side layer

`public/assets/app.js` is intentionally eight lines — a header comment and one delegated `submit` listener that cancels the submit when a `form[data-confirm]` dialog is dismissed. Everything else — validation, status changes, interest, ratings, moderation — works with JavaScript disabled, because the server repeats every check and the HTML5 attributes are only advisory. Bootstrap's bundle supplies the collapsing navbar; no other component is used because none of the flows need modals or carousels.

### 11.6 Accessibility checklist implemented

- Every control has an explicit `<label for>`. Two controls whose visible text would clutter the layout carry a `visually-hidden` label instead: the per-row status select in S-05, which names the listing, and the navbar language select, labelled *Language*. The S-14 language select uses an ordinary visible `form-label` (*Interface language*).
- `<html>` carries `lang` and `dir` from the resolved language on every page, so a screen reader switches pronunciation per language and Arabic is announced as right-to-left rather than read left-to-right with mirrored glyphs.
- Arabic loads Bootstrap's own `bootstrap.rtl.min.css`, so mirroring comes from the framework rather than from hand-written overrides; the only project rule under `[dir="rtl"]` in `public/assets/style.css` is the Arabic font stack and the wider `.listing-description` line-height.
- The S-14 appearance radios and notification switches each bind a `form-check-label` with `for`, so the switch text names the event it covers.
- The Google/Apple map links on S-01 and S-02 hide their pin SVG with `aria-hidden="true"` and keep visible "Google"/"Apple" text, and open in a new tab with `rel="noopener noreferrer"`.
- Alerts carry `role="alert"`; the ratings block is labelled with `aria-labelledby="ratings-heading"`; the toggler carries `aria-label`.
- Images carry `alt`; when a listing has no photo, text replaces the image rather than an empty `alt`.
- `autocomplete` is set to `email`, `current-password`, or `new-password` on the relevant inputs.
- Star pickers and status selects are native `select` elements (keyboard and screen-reader support for free); no custom widget was introduced.
- Touch targets use Bootstrap default control sizing; destructive buttons are separated from navigation.

### 11.7 Wireframes for the two most complex screens

```text
S-01 Find a room                                  S-02 Listing details
┌──────────────────────────────────────────┐      ┌──────────────────────────────────────────┐
│ NAVBAR  Find a room · Post · My listings  │      │ ← Back to search                         │
├──────────────────────────────────────────┤      ├──────────────────────────────────────────┤
│ Find accommodation        [Post a room]  │      │ Title                        EGP 3,500.00│
│ Nasr City / 6 October · Private          │      │ (flash: Your interest has been recorded.)  │
│ ┌ filter-card ─────────────────────────┐ │      │ ┌───────┐ ┌───────┐ ┌───────┐  photos     │
│ │ Area      [__________]  Room [▾]     │ │      │ └───────┘ └───────┘ └───────┘             │
│ │ Currency  [▾]  Min [____] Max [____] │ │      │ Description (nl2br, 75ch line length)     │
│ │                            [ Search ]│ │      │ Address: …  Status: Available              │
│ └──────────────────────────────────────┘ │      │ ┌ contact-card ────────────────────────┐   │
│ ┌ card ──────────┐ ┌ card ──────────┐    │      │ │ Ratings                              │   │
│ │ photo 210px    │ │ photo not      │    │      │ │ Community 4.3/5 listing · 4.0/5 owner│   │
│ │ Title  EGP 3500│ │ provided       │    │      │ │ (1 rating)  ·  Demo 4.5/5 (sample)   │   │
│ │ Nasr City·Priv │ │ …              │    │      │ └──────────────────────────────────────┘   │
│ │ Community 4.3/5│ └────────────────┘    │      │ ┌ form-card ───────────────────────────┐   │
│ │ Demo 4.5/5     │                       │      │ │ Rate this accommodation and owner    │   │
│ │ desc…          │  [View details]       │      │ │ Accommodation [5 stars ▾]            │   │
│ └────────────────┘                       │      │ │ Owner         [4 stars ▾]            │   │
│ (no results → "No available rooms…")     │      │ │ [ Submit ratings ]                   │   │
│ FOOTER verify details with owner         │      │ └──────────────────────────────────────┘   │
└──────────────────────────────────────────┘      │ [ I'm interested ]  ← hidden once interest   │
                                                  │ ┌ contact-card ────────────────────────┐   │
                                                  │ │ Owner contact: Omar · mail · tel     │   │
                                                  │ └──────────────────────────────────────┘   │
                                                  └──────────────────────────────────────────┘
```

## 12. Module inventory and team roles

### 12.1 Implemented modules

| # | Module name | Files | Requirements covered | Screens |
|---|---|---|---|---|
| M1 | Authentication & account module | `app/Controllers/AuthController.php`, `app/Models/User.php`, `app/Views/auth/*` | FR-01, FR-02; NFR-01, NFR-03 | S-07…S-10, logout |
| M2 | Listing management module | `ListingController::create/edit/form/savePhotos/delete/updateStatus/myListings`, `app/Models/Listing.php`, `app/Views/listings/form.php`, `mine.php` | FR-03, FR-04; NFR-05, NFR-12 | S-03…S-05 |
| M3 | Search & discovery module | `ListingController::index`, `Listing::search`, `app/Views/listings/index.php` | FR-05; NFR-09 | S-01 |
| M4 | Interest & contact-disclosure module | `ListingController::interest/interests/hasInterest`, `Listing::addInterest/interestsForOwner`, `app/Views/listings/interests.php` | FR-06, FR-07; NFR-06 | S-02 (gate), S-06 |
| M5 | Community & demo ratings module | `ListingController::rate`, `Listing::ratingSummary/userRating/saveRating`, migration `003`, rating blocks in `index.php`/`show.php` views | FR-11, FR-12; NFR-07, NFR-12 | S-01, S-02 |
| M6 | Administration & moderation module | `app/Controllers/AdminController.php`, `Listing::adminCounts/allForAdmin/delete/deleteUser`, `app/Views/admin/*` | FR-08, FR-09, FR-10; NFR-03 | S-11…S-13 |
| M7 | Core infrastructure module | `public/index.php`, `app/Core/Database.php`, `app/Core/Diagnostics.php`, `app/Core/helpers.php` (including `t()`, `current_language()`, `negotiate_language()`, `available_languages()`, `language_is_rtl()`, `room_type_label()`, `status_label()`, `role_label()`), `app/Lang/en.php`, `app/Views/layout.php`, `partials/errors.php`, `partials/map-links.php`, `partials/setup-error.php`, `public/assets/*`, `tools/check-languages.php`, `tools/doctor.php` | NFR-02…NFR-05, NFR-08, NFR-10, NFR-11, NFR-13 | all |
| M8 | Database & migration module | `database/schema.sql`, `migrations/001-006`, `demo_listing.sql`, `demo_ratings.sql`, `public/uploads/.htaccess` | FR-04, FR-11; NFR-12 | — |
| M9 | Settings, saved-search and language module | `app/Controllers/SettingsController.php`, `app/Controllers/LanguageController.php`, `app/Models/Preference.php`, `app/Models/SavedSearch.php`, `app/Views/settings/index.php`, `app/Views/partials/map-links.php`, `ListingController::saveSearch` and the extracted `filtersFromRequest`, the `save-search`/`settings`/`settings-update`/`remove-saved-search`/`language` routes, `helpers.php` `maps_url()`, `current_theme()` and the language resolution chain, the Settings navbar link and language picker in `app/Views/layout.php`, the `[data-bs-theme="dark"]` and `[dir="rtl"]` blocks in `public/assets/style.css`, `app/Lang/{ar,fr,it,de,es}.php` (the five non-English catalogues; `en.php` sits with M7), `migrations/004`–`006` | FR-13, FR-14, FR-15, FR-16, FR-17, FR-18; re-opening a saved search also serves FR-05. Partial behaviors are recorded as D-8, D-10 and D-11 (D-9 was this module's and is closed); NFR-02, NFR-03, NFR-04, NFR-08, NFR-12, NFR-13 | S-14, plus S-01 (save-this-search form and per-card map links) and S-02 (map links under the address) |

### 12.2 Team roles

These are the registered members and the responsibilities each owns in both phases. The role split is identical to SRS §11 and appears in both generated reports. Khaled Shreef joined on 11 November 2026, after both phase baselines, so his row covers Phase 2 work only; the two §13 cases he owes (FR-16 and FR-17) are the only rows on the Scrum board assigned to him, and no already-recorded result is re-attributed.

| Member (name and roll number) | Role | Phase 1 responsibilities | Phase 2 responsibilities |
|---|---|---|---|
| Haneen Hany — 692400805 (H2) | Requirements and documentation lead | Scope, glossary, functional/non-functional requirements, traceability | Reconcile requirements with delivered features; maintain the SRS and front-end design |
| Mohamed Ahmed Ali — 692400656 (H1) | Analysis and diagrams lead | Use cases, activity diagrams, and use-case descriptions | Data-flow, sequence, and state diagrams |
| Mohamed Yehya — 692501131 (F1) | Data and design lead | ER model, relational specification, and domain class model | Architecture, design patterns, database specification, and module inventory |
| Omar Hani Mohamed — 692400470 (F1) | Implementation and verification lead | MVC prototype and test-case planning | Application modules, test execution, regression evidence, and demo recording |
| Khaled Shreef — 692400266 (F4) | Test-execution support | Not applicable — joined 11 November 2026, after the Phase 1 baseline was submitted (SRS revision 1.0, 28 October). The Phase 1 requirements he now owns, FR-16 and FR-17, are the two cases in the next column. | Design and run the two uncovered cases (FR-16 map links, FR-17 interest count), record them in `design.md` §13 and a §14 test report, and re-run the suite before hand-in |

## 13. Test cases

| ID | Module | Test steps | Expected result | Actual result |
|---|---|---|---|---|
| TC-01 | Registration | Register with valid unique name/email/phone/password | Account is stored; password column contains a hash; success feedback shown | **PASS** — two temporary test accounts registered and showed the success message. |
| TC-02 | Registration | Submit duplicate email | Registration rejected; no duplicate account created | **PASS** — the form answered "An account with that email already exists." and `SELECT COUNT(*) FROM users WHERE email = …` stayed at 1. See TR-09. |
| TC-03 | Authentication | Log in with valid active credentials, then log out | Session is established then invalidated; protected pages require login | **PASS** — both test accounts logged in; logout returned to the public page. |
| TC-04 | Authentication | Attempt login with invalid password or blocked account | Access denied with safe message | **PASS** — old password was rejected after password change; blocked account login was denied with the expected message. |
| TC-05 | Profile | Change profile to another account's email | Save rejected; current profile remains intact | **PASS** — save rejected with "That email address is already in use."; both rows were re-read from MySQL and neither email had moved. See TR-09. |
| TC-05A | Profile | Change profile name using a valid value | Updated profile is saved and displayed | **PASS** — test owner profile name update appeared on the listing. |
| TC-06 | Password | Submit wrong current password | Password remains unchanged | **PASS** — "Current password is incorrect." shown; the stored `password_hash` read before and after was byte-identical, and the original password still produced a logged-in session. See TR-09. |
| TC-06A | Password | Change password with the correct current password; log in with old and new passwords | Change succeeds; old password fails and new password succeeds | **PASS** — confirmation shown; old password rejected and new password accepted. |
| TC-07 | Listing | Create listing with valid required fields and a valid image | Listing and photo reference are persisted; detail page displays listing | **PASS** — temporary listing displayed its price and uploaded image. |
| TC-08 | Listing | Upload an oversized or non-image file | Upload rejected; no file reference is stored | **PASS** — a non-image upload returned the expected validation error; the temporary listing and any photo references were removed. |
| TC-09 | Search | Search using area, price bounds, and room type | Only available matching listings are shown | **PASS** — area and price search returned the matching available test listing. |
| TC-10 | Interest | Seeker expresses interest in available listing | One interest is stored; owner contact is shown to that seeker | **PASS** — contact was hidden before interest and shown afterward. |
| TC-11 | Interest | Same seeker submits interest repeatedly | Only one row exists for listing/seeker pair | **PASS** — the first click stored 1 row and removed the button from the page; a hand-built second POST (the request a user could replay from the browser) left the count at 1, which is `INSERT IGNORE` plus `UNIQUE(listing_id, user_id)` holding. Owner contact panel: 0 before, 1 after. See TR-09. |
| TC-12 | Authorization | User tries to edit another user's listing or view its interest list | Request is denied; no unauthorized data is exposed | **PASS** — another user received 404 for edit and 403 for interests/status mutation; the owner's listing remained available and unchanged. |
| TC-13 | Owner | Owner changes own listing status to rented | Listing status becomes rented and it no longer appears in available search or accepts interests | **PASS** — rented status saved; listing was absent from available search; status was restored afterward. |
| TC-14 | Administration | Non-admin opens an admin route or posts an admin action | Request denied | **PASS** — authenticated non-admin request to the admin route returned 403. |
| TC-15 | Administration | Admin blocks a user | User status becomes blocked and the user cannot continue using an existing session | **PASS** — blocked status appeared and the blocked account could not log in; account was then unblocked. |
| TC-16 | Administration | Admin removes a listing | Listing, photos, and interests are deleted according to FK cascade | **PASS** — admin removal confirmation was accepted and the test listing disappeared from review. |
| TC-17 | Administration | Admin opens dashboard | Counts for users, non-removed listings, and interests are displayed | **PASS** — all three dashboard counts were visible (2 users, 1 listing, 0 interests during the test). |
| TC-18 | Input safety | Submit a missing or invalid CSRF token for a state-changing form | Request rejected without applying the operation | **PASS** — an authenticated status update without a CSRF token returned 400; the listing remained available. |
| TC-19 | Responsive UI | Open search, detail, and form pages at mobile width | Content and controls remain usable without horizontal page overflow | **PASS** — at a 390 × 844 viewport, `documentElement.scrollWidth − window.innerWidth` measured 0 px on the search page, the listing detail page and the listing form. See TR-09. |
| TC-20 | Error handling | Force a database connection failure in production mode | Generic error is displayed; diagnostic details are logged server-side | **PASS** — production-mode app returned HTTP 500 with a generic message; the PDO exception and stack trace appeared in the PHP server log, not the response. |
| TC-21 | Owner | Owner changes listing status between available, reserved, and rented | Selected status is saved; reserved and rented listings do not appear in available search or accept new interests; an owner can set them back to available | **PASS** — reserved and rented statuses were saved, hidden from available search, then restored to available. |
| TC-22 | Currency | Create listings in EGP, EUR, and USD; filter by a currency and price range | Listing cards show the correct currency; range results include only the selected currency; entering a price range without selecting currency prompts the user | **PASS** — USD result appeared for USD filter, not EGP filter; missing-currency warning appeared. EGP display was also verified on a test listing. |
| TC-23 | Owner | Delete an owned listing | Listing and dependent photo/interest records are removed | **PASS** — owner deleted a separate temporary listing; it no longer appeared in My Listings. |
| TC-24 | Administration | Delete a non-admin test account | Account is removed and dependent interests are removed | **PASS** — temporary seeker was removed; its test interest was cascaded. |
| TC-25 | Ratings | Open a listing as a logged-out visitor, submit and update ratings as a logged-in non-owner, then revisit the listing | Visitor sees public community/demo scores; authenticated user can submit/update both 1–5 scores; averages update and demo scores remain separate | **PASS** — anonymous detail and search card showed the 4.5/5 demo average; logged-in rating saved and updated once; community scores were shown separately from the four demo samples. Temporary account/rating removed afterward. |
| TC-26 | Ratings | Attempt to rate one's own listing and submit out-of-range values | Owner rating is denied; invalid scores are rejected without saving | **PASS** — the owner's detail page rendered no rating form, and a crafted POST to `action=rate` from the owner's own session was answered HTTP 403 "You cannot rate your own listing." with 0 rows stored. A seeker's form was then edited in the DOM to offer a 7-star option: the submit was rejected with "Choose a rating from 1 to 5 stars for both the listing and owner." and 0 rows stored, while the same seeker's valid 4/5 submission immediately afterward stored 1 row and displayed the new average. See TR-09. |
| TC-27 | Public demo data | Open the home page and demo listing as a logged-out visitor | A clearly labeled fictional listing appears in search; its demo rating is visible on the card and detail page; no rating form or owner contact is exposed | **PASS** — seeded public demo card showed 4.5/5 sample averages; anonymous details showed the demo scores and login prompts only. |
| TC-28 | Settings | Open Settings signed in, choose the dark appearance, save, then open the search page | Appearance is stored per account and applies to every page | **PASS** — `data-bs-theme` read off `document.documentElement` was `dark` on the Settings page and on the search page, and `SELECT theme FROM user_preferences` for that account returned `dark`. See TR-10. |
| TC-29 | Settings | Submit `action=settings-update` with `theme=neon`, a value the two radios cannot produce | Request refused with a message; stored appearance unchanged | **PASS** — the crafted POST answered 303 with "Choose either the light or the dark appearance." while the stored theme stayed `dark` (and was never written as `neon`). See TR-10. |
| TC-30 | Settings | Submit the settings form with a truncated CSRF token, as a cross-site form would | Request rejected without applying the operation | **PASS** — HTTP 400 with the "Invalid request token" refusal and the stored theme unchanged; no row was written. See TR-10. |
| TC-31 | Authorization | An anonymous visitor opens `index.php?action=settings` directly | Login is required and no settings controls are exposed | **PASS** — the browser landed on `action=login` and the page rendered 0 `input[name="theme"]` controls. See TR-10. |
| TC-32 | Saved searches | Save a search with an 81-character label; then search area Maadi in EGP with max price 12,000 from the form and save it as "Maadi under 12000"; then repeat that label with max price 9,000 | Over-long label rejected; one row per label, so repeating it updates in place | **PASS** — the over-long label stored 0 rows; the first save stored `Maadi under 12000 / Maadi / 12000.00`; the repeat left exactly 1 row for that account, now `… / 9000.00`; the Settings list displayed the label. See TR-10. |
| TC-33 | Saved searches | Signed in as account B, submit `action=remove-saved-search` carrying a row id that belongs to account A | Nothing belonging to another account is deleted | **PASS** — the crafted POST answered 303 with no error page and the row was still present afterwards (1 row with that id). See TR-10. |
| TC-34 | Language | A guest picks Français from the navigation bar on the filtered search page, then reloads and opens a second page; then a signed-in account does the same | The choice takes effect at once and survives navigation; the cookie carries it for a guest and the account row additionally stores it | **PASS** — the response set `pg_lang=fr`, the re-rendered page carried French strings and kept the filters it was submitted from, and `user_preferences.language` held `fr` for the account. See TR-11. |
| TC-35 | Language | Switch to العربية and read the page source of `<html>` and the stylesheet link | The page is marked `lang="ar" dir="rtl"` and loads the mirrored Bootstrap stylesheet, so the layout flips rather than the text merely changing language | **PASS** — `<html lang="ar" dir="rtl">` and `bootstrap.rtl.min.css` were both present in the served Settings page. See TR-11. |
| TC-36 | Language | Run `php tools/check-languages.php`; then look up a sentence no catalogue holds | Every catalogue covers every `t()` key with the placeholders intact, and a string that is missing still renders as its English source instead of a blank or a marker | **PASS** — 215 of 215 strings for ar, fr, it, de and es, `ALL CATALOGUES COMPLETE`, exit 0; the fallback is the design of `t()`, whose key is the English sentence. See TR-11. |
| TC-37 | Error handling | Point the app at a database that is missing migration 006 and open a page as a signed-in user; repeat with `APP_ENV=development`; then with the server on a closed port | The failure names its cause and the command that fixes it, never a blank page; the server's own words appear only under `APP_ENV=development` | **PASS** — HTTP 500 with "The database is missing the "language" column the app reads" and `mysql … < database/migrations/006_add_user_language.sql`, plus the five-row checklist; the closed port answered "The database server is not reachable at 127.0.0.1:3399"; production mode carried no SQL text and no path. See TR-12. |
| TC-38 | Error handling | Run `php tools/doctor.php` on a working setup, then with `DB_PORT` at a closed port, then against a schema with `user_preferences.language` removed | Exit 0 when every row passes and exit 1 otherwise, each failing row printed with its remedy | **PASS** — 5/5 `OK` and exit 0 healthy; exit 1 with the unreachable row and the schema row for the closed port; exit 1 naming `database/migrations/006_add_user_language.sql` for the stripped schema. See TR-12. |

## 14. Executed test results

| Test | Execution and evidence | Result |
|---|---|---|
| TR-01 — Database schema import | Imported `database/schema.sql` in phpMyAdmin. Although its output displayed a `#1046 No database selected` message for `USE pg_accommodation`, a subsequent read-only MySQL CLI check confirmed that the `pg_accommodation` database exists and contains `users`, `listings`, `listing_photos`, and `interests`. | **PASS** — all four expected tables are present in the intended database. |
| TR-02 — PHP syntax | Ran `php -l` on all 36 project PHP files under `app/` and `public/`, and on the four scripts under `tools/`. | **PASS** — no syntax errors reported. |
| TR-03 — Reserved-status database migration | Applied the status-column migration to the local `pg_accommodation` database and checked the column definition with MySQL. | **PASS** — the enum now accepts `available`, `reserved`, `rented`, and `removed`. |
| TR-04 — Listing currency migration and query smoke test | Applied migration 002, confirmed the `currency` enum and currency-aware search index in MySQL, and ran PHP smoke checks for EGP, EUR, and USD search queries and price formatting. Existing listings default to EGP. | **PASS** — all three currency queries execute and render currency codes with prices. |
| TR-05 — Core browser functional checks | Ran the original 16 passing core cases in the local browser using temporary test accounts and clearly labeled listings. Removed the test accounts and listings afterward; confirmed the original account/listing and uploaded photo remained. Rating and public-demo checks are recorded separately in TR-06 and TR-07. | **PASS** — 16 core browser test cases passed; the six cases still open at that point were executed later and are recorded in TR-09. |
| TR-06 — Public/community/demo ratings | Applied migration 003 and optional demo seed, opened a demo listing while logged out, and submitted then updated a temporary user's listing/owner ratings. Temporarily made the demo listing available to verify the public search card, then restored its original rented status. Removed the temporary account and confirmed only the four demo sample scores remained. | **PASS** — public display, community submission/update, separation, demo seed, and cleanup verified. |
| TR-07 — Public sample listing | Imported the optional demo fixture and rating seed; opened home and listing details while logged out. | **PASS** — public demo listing and its clearly labeled sample ratings were visible without exposing real contact data. |
| TR-08 — Authorization, uploads, CSRF, and production errors | Created a disposable test database from `database/schema.sql`, then exercised the application over HTTP with temporary accounts and a listing. Tested cross-owner edit/interests/status actions, a non-admin admin-route request, a status update without a CSRF token, and a non-image upload. Also ran production mode with the database port deliberately unavailable. | **PASS** — unauthorized actions returned 404/403, the admin route returned 403, the missing-token request returned 400 without changing listing status, and the non-image upload was rejected with no leftover listing/photo records. The simulated database failure returned a generic 500 while diagnostic details appeared in the PHP server log. (The browser-facing half of that verdict no longer holds: a setup failure now names its cause on the page, which is what TR-12 records.) |
| TR-09 — Guard cases with recorded video | Ran TC-02, TC-05, TC-06, TC-11, TC-19 and TC-26 in a real browser (Microsoft Edge driven by the Playwright script kept at [`demo/run-test-cases.js`](demo/run-test-cases.js)) against `php -S 127.0.0.1:8000 -t public` with the project's own `pg_accommodation` database. Three temporary accounts and one temporary listing were created for the run and deleted afterwards; the pre-existing account and listing were left untouched (`users` and `listings` counts returned to 2 and 2). Each guard case was asserted twice — once from what the page showed and once from a direct MySQL read — and the two negative paths (replayed interest, out-of-range rating) were submitted as hand-built requests the interface does not offer. The run is recorded in [`demo/01-guard-tests-desktop.webm`](demo/01-guard-tests-desktop.webm) and [`demo/02-responsive-mobile.webm`](demo/02-responsive-mobile.webm), with 15 full-page screenshots in [demo/screenshots/](demo/screenshots/) — stills 01–15; the Settings run added 16–20, see TR-10 — and the machine-readable verdicts in [demo/test-run-results.json](demo/test-run-results.json), which now also carries the six TR-10 cases. | **PASS** — 7/7 recorded assertions passed (TC-26 counted as its two parts). No product defect was found; two harness selectors were corrected during the run, and one cosmetic issue was noted: the ratings panel in `listings/show.php` reuses the `.contact-card` class, so owner-contact assertions key on the "Owner contact" heading instead. |
| TR-10 — Settings, theming and saved searches | Ran TC-28, TC-29, TC-30, TC-31, TC-32 and TC-33 in the same real-browser session (Microsoft Edge, launched by channel, through [`demo/run-test-cases.js`](demo/run-test-cases.js)) against `php -S 127.0.0.1:8000 -t public` and the project's own `pg_accommodation` database, after migrations 004 and 005 created the two new tables. Every case was asserted twice — once from the page (`data-bs-theme` read off `document.documentElement`, the alert text, the number of rendered `input[name="theme"]` controls, the row the Settings list shows) and once from a direct MySQL read through the XAMPP `mysql` client (the stored `theme`, `saved_searches` rows counted and compared by `label`/`area`/`max_price`, and whether a given row `id` still exists). The four paths the interface never offers — a theme value the radios cannot produce, a truncated CSRF token, a guest opening the page directly, one account deleting another's row — were submitted as crafted requests, so the server-side guard is what is tested rather than the hidden control. Evidence: the six verdicts appended to [`demo/test-run-results.json`](demo/test-run-results.json), stills [`16-tc28-dark-appearance.png`](demo/screenshots/16-tc28-dark-appearance.png) through [`20-tc33-foreign-row-survives.png`](demo/screenshots/20-tc33-foreign-row-survives.png) in [demo/screenshots/](demo/screenshots/) (TC-30 has no still because its answer is a plain-text 400), and the same [`demo/01-guard-tests-desktop.webm`](demo/01-guard-tests-desktop.webm) clip, which now runs through these cases after the guard cases. | **PASS** — 6/6 cases, 18 named assertions, every one reported `yes`. The three temporary accounts and their `user_preferences` and `saved_searches` rows were deleted by the script's own cleanup, which removes those two tables by user id before deleting the accounts. Nothing in the product needed changing for these six cases. |
| TR-11 — Language switching over HTTP | Ran TC-34, TC-35 and TC-36 against `php -S 127.0.0.1:8000 -t public` on the project's own `pg_accommodation` database, driving the app the way a browser does — `curl` with a cookie jar, reading the CSRF token out of the form and posting the register, log-in and `action=language` requests in order — so the session, the cookie and the stored preference are all exercised together rather than assumed. A temporary account was registered for the run, signed in, and asked for العربية and then Français from the navigation bar; each answer was checked in the served HTML (`lang`/`dir`, the stylesheet actually linked, the translated headings) and in MySQL (`user_preferences.language`). `php tools/check-languages.php` ran over the whole `app/` and `public/` tree with PHP's own tokenizer. The temporary account and its `user_preferences` row were deleted afterwards; `SELECT id, name, email FROM users` returned the two pre-existing rows it started with. | **PASS** — the served Settings page carried `<html lang="ar" dir="rtl">` with `bootstrap.rtl.min.css` and Arabic headings, the French choice replaced them, and the checker reported 215 of 215 strings for ar, fr, it, de and es with `ALL CATALOGUES COMPLETE` and exit 0. One defect was found and fixed by this run, and it is the reason TC-34 exists at all: `user_preferences.language` was missing from the live databases because migration 006 had never been applied, so every page that read the account's preferences threw `1054 Unknown column 'language'` — invisible to a guest, fatal to a signed-in reader, and silent because the error page itself translated through the same broken query. Applying 006 to both databases closed it. |
| TR-12 — Setup diagnostics | Built a throwaway database `pg_diag_probe` from a structure-only dump of `pg_accommodation_demo` (`mysqldump --no-data`), then removed one column from it (`ALTER TABLE user_preferences DROP COLUMN language`) to reproduce the defect TR-11 found, without touching either working database. Served the app three times over that schema and over a closed port (`DB_PORT=3399`), signed a temporary account in, and requested a page that reads preferences; ran `php tools/doctor.php` in the same three states with the environment variables it reads (`DB_NAME`, `DB_PORT`, `DB_USER`); compared `APP_ENV=development` against production for what reaches the HTML. The page was then read as an image in a real browser, and the probe database was dropped and the temporary account deleted; `pg_accommodation` and `pg_accommodation_demo` were re-read afterwards and are unchanged. | **PASS** — the signed-in request returned HTTP 500 with "The database is missing the "language" column the app reads" and the exact remedy `mysql -u root --protocol=tcp … < database/migrations/006_add_user_language.sql`, alongside the five-row checklist with the failing row crossed; the closed port returned "The database server is not reachable at 127.0.0.1:3399"; production HTML carried no SQL text, no path and no stack, and the same page under `APP_ENV=development` added `SQLSTATE[42S22]: Column not found: 1054 …`. The doctor exited 0 on the healthy setup and 1 in every broken state, naming `006_add_user_language.sql` for the stripped schema. Evidence: [`demo/screenshots/21-tc37-named-cause-setup-page.png`](demo/screenshots/21-tc37-named-cause-setup-page.png). |

These results cover every case in §13: all 40 are now executed and recorded, with schema creation, PHP syntax, migrations, currency query/formatting, authorization, uploads, CSRF, error handling, ratings, the six guard cases, the six Settings, theming and saved-search cases, the three language cases and the two setup-diagnostics cases included. They are local prototype tests against a development database, not a production certification.

## 15. State machine diagrams

### 15.1 Listing lifecycle

Derived from the `status` enum, `ListingController::updateStatus()` (222-239), `Listing::addInterest()` (155-168) and `Listing::delete()` (145-153).

```plantuml
@startuml
title Listing lifecycle — trigger [guard] / effect
hide empty description
state "available\n(search-visible, accepts interest)" as AV
state "reserved\n(hidden from search, interest refused)" as RS
state "rented\n(hidden from search, interest refused)" as RT
state "row deleted\n(no listing, cascade)" as DEL

[*] --> AV : owner saves a listing\n/ entry: default status
AV --> RS : owner sets reserved\n[CSRF valid, requester owns listing]
RS --> AV : owner re-lists
AV --> RT : owner sets rented
RT --> AV : owner re-lists
RT --> RS : owner marks reserved
RS --> RT : owner marks rented
AV --> DEL : owner delete or admin removal\n/do: photos, interests, ratings cascade;\nuploaded files unlinked
RS --> DEL : owner delete or admin removal
RT --> DEL : owner delete or admin removal
DEL --> [*]
note right of RS
  While a listing is not `available`,
  `addInterest()` matches no row, so the
  seeker sees "This accommodation is not
  available." and no interest is written.
end note
note bottom of DEL
  The enum also declares `removed`, but no code
  path can set it: `updateStatus()` accepts only
  available/reserved/rented, and moderation
  deletes the row. `removed` is therefore an
  unreachable state kept for read-side filters
  (search excludes it, `show()` rejects it) —
  recorded as deviation D-7.
end note
@enduml
```

### 15.2 Account lifecycle

```plantuml
@startuml
title Account lifecycle — role and status
hide empty description
state "active user\n(role = user)" as U
state "blocked user" as B
state "administrator" as A
state "deleted\n(cascade)" as GONE

[*] --> U : register\n/ entry: password_hash(), role default 'user'
U --> B : admin blocks\n[CSRF valid, not self]
B --> U : admin unblocks
U --> A : trusted operator edits the role column\n(manual provisioning step, not a screen)
A --> U : role demoted manually
U --> GONE : admin deletes\n/do: listings, photos, interests, ratings cascade
B --> GONE : admin deletes
A --> GONE : another admin deletes
GONE --> [*]
note right of B
  A blocked account cannot start a session, and a
  session already open is dropped by the front
  controller on the next request (index.php:57-60).
end note
@enduml
```

### 15.3 Rating lifecycle

```plantuml
@startuml
title One user's community rating on one listing
hide empty description
state "no rating" as N
state "rating submitted" as R
state "rating updated" as R2
state "gone with listing or user" as X

[*] --> N : listing created
N --> R : non-owner rates 1..5 for both scores\n[CSRF valid, viewer is not the owner]
R --> R2 : same user resubmits\n/do: ON DUPLICATE KEY UPDATE, still one row
R2 --> R2 : further updates
R --> X : listing removed or user deleted\n/do: FK cascade, average recomputes
R2 --> X : listing removed or user deleted
X --> [*]
note bottom of R
  Demo rows (`is_demo = 1`, `user_id = NULL`) are
  seeded by the fixture script and never enter this
  lifecycle; their average is displayed separately.
end note
@enduml
```

## 16. Relationship coverage matrix

Every relationship kind a reviewer expects in this diagram set, with where it appears — and an explicit reason where the system genuinely has none. Inventing a relationship to fill a row would make the model wrong, so absent types are marked as such.

### 16.1 Use-case relationships

| Type | Present | Where | Example |
|---|---|---|---|
| Association (actor → use case) | yes | §1, `use-case-diagram.puml` | `Seeker -- UC_Interest` |
| Actor generalization | yes | §1 | `User <\|- Owner`, `Seeker`, `Administrator` |
| `<<include>>` | yes | §1, puml | `UC_Edit ..> UC_Validate` (always before saving) |
| `<<extend>>` | yes | §1, puml | `UC_Interest ..> UC_Contact` [only after an interest row exists] |
| Use-case generalization | no | — | No use case specializes another; the role split lives on the actors |

### 16.2 Class and object relationships

| Type | Present | Where | Example |
|---|---|---|---|
| Unidirectional association + navigability | yes | §6, §7 | `Listing "1" --> "0..1" RatingSummary` |
| Bidirectional association | yes | §6 | `User "1" <--> "0..*" Listing` (FK readable both ways) |
| Multiplicity | yes | §6, §7 | `1`, `0..1`, `0..*`, `0..5` |
| Composition (filled diamond) | yes | §6, §7 | `Listing *--> ListingPhoto`; `FrontController *--> ListingController` |
| Aggregation (open diamond) | **no** | stated in §6 and §7 notes | No part survives its whole: every parent link is `ON DELETE CASCADE`, so the weaker bond would misstate behaviour |
| Generalization | yes | §1, §6 | `Administrator --\|> User` role subclass |
| Realization (interface) | **no** | §10.8 D-6 | No `interface`/`abstract` class exists in the code; all five controllers and all four models are `final` with no parent. Adding `DataAccess` is the one change that would make this row truthful |
| Dependency `<<use>>` | yes | §6, §7 | `AuthController ..> User` |
| Dependency `<<create>>` | yes | §6, §7 | `Listing ..> PDOStatement` |
| Association class | yes | §6 | `Interest`, `ListingRating` resolving the two M:N associations |
| Derived/read-only property | yes | §6 | `RatingSummary - communityListingAvg {derived}` |
| Visibility, `{static}`, stereotypes | yes | §6, §7 | `- id: int`, `{static} + search()`, `<<model>>`, `<<DAO>>` |
| Object link with slot values | yes | §8 | `:st41 params = [102, 204]` |
| Nested/inner class, realization-by-component | no | — | PHP files hold one class each; components are modelled in §10.1 instead |

### 16.3 Data-model relationships

| Type | Present | Where | Example |
|---|---|---|---|
| 1:N mandatory-parent | yes | §4.2 R-1 | each listing has exactly one owner (`NOT NULL`) |
| 1:N bounded | yes | §4.2 R-2 | `listings 1 — 0..5 listing_photos` |
| M:N (logical) with junction table | yes | §4.2 R-3 | `users * — * listings` through `interests` |
| 1:1 (effective, by unique key) | yes | §4.2 R-3, R-5, R-6 | `UNIQUE (listing_id, user_id)` caps interest and rating at one row per pair; R-6 is one row per account by primary key |
| Optional (nullable FK) participation | yes | §4.2 R-5 | `listing_ratings.user_id` nullable for demo rows |
| Total participation | yes | §4.1/§4.2 | `NOT NULL` FKs on all seven relationships; the only nullable FK is `listing_ratings.user_id` (R-5) |
| Partial participation | yes | §4.2 R-1, R-5, R-6, R-7 | a user may own nothing, may have saved no search, and has no `user_preferences` row until the first save |
| Identifying relationship | yes | §4.2 R-6 | `user_preferences.user_id` is the primary key *and* the FK, so that one table is identified by its owner; the other six all keep a surrogate `BIGINT UNSIGNED` key, so there is still no weak entity in the classic composite-key sense |
| Self/unary relationship | no | — | no table references itself |
| Referential cycle | no | — | graph is acyclic: `users → listings → listing_photos/interests/listing_ratings` and `users → user_preferences/saved_searches` |
| Cascade delete rule | yes | §4.2 | `ON DELETE CASCADE` on all seven FKs, so removing an account also removes its preferences and saved searches |
| Domain/CHECK constraint | yes | §4.2 R-4, R-7 | `CHECK (score BETWEEN 1 AND 5)` on both rating columns; `CHECK (room_type IN ('','private','shared','studio'))` and `CHECK (currency IN ('','EGP','EUR','USD'))` on `saved_searches` |

### 16.4 Behavioural and interaction relationships

| Type | Present | Where | Example |
|---|---|---|---|
| Control flow, branch, merge | yes | §2.1–§2.5 | status guards in the moderation flow |
| Swimlane partition | yes | §2.6 | Visitor / Application / MySQL lanes |
| Loop (`repeat while`) | yes | §2.3 | per-file photo upload |
| `if/then/else` guard labels | yes | §2.1–§2.6 | "Upload OK, ≤5 MB, MIME allowed?" |
| Fork/join (concurrent regions) | **no** | — | One request runs one thread; no activity path actually forks. Listing them would be a modelling error |
| Interruptible/error region | no | — | Failures are modelled as branch exits and `break` fragments instead |
| Sync message, return message | yes | §3.1–§3.8 | `System --> Seeker` |
| `alt`/`else`, `opt`, `loop` | yes | §3.4–§3.9 | credential outcomes |
| `break`, `critical`, `neg` | yes | §3.9 | CSRF refusal; protected assembly; "contact without interest must never occur" |
| `ignore`/`consider`, `ref` | yes | §3.9 | duplicate clicks; reference to §3.5 |
| `par` | annotated | §3.9 | three independent admin counts, labelled as logical (not physical) concurrency |
| State transition with trigger/guard/effect | yes | §15.1–§15.3 | `AV --> RS : owner sets reserved [owns listing]` |
| Initial/final pseudo-states | yes | §15 | `[*]` |
| Choice, history pseudo-states | no | — | Branching has no runtime-predictable default worth a history junction |
| Component provided/required interface | annotated | §10.1 | dependency arrows; formal ball-and-socket notation is omitted because the interfaces are functions, not contracts |
| Deployment communication path | yes | §10.2 | browser → document root → PHP runtime → MySQL → files |
| Traceability link (diagram ↔ code) | yes | §10.3–§10.8, §16 | every pattern row cites file and line |

## 17. Data-flow diagrams

These diagrams show the system boundary and the principal data paths. The Level 0 view treats the application as one process; the Level 1 view decomposes it into account, listing/search, interest/rating, and moderation/settings processes and the data stores they access. They complement the UML interaction diagrams and do not claim to model execution timing.

### 17.1 Context diagram (Level 0)

```plantuml
@startuml
title DFD Level 0 — Online Paying Guest Accommodation
left to right direction
actor "Visitor / seeker" as Seeker
actor "Accommodation owner" as Owner
actor Administrator
usecase "0. Online Paying Guest\nAccommodation System" as System
Seeker --> System : search criteria, registration,\ninterest and rating input
System --> Seeker : search results, listing details,\ncontact after interest
Owner --> System : account, listing, photo,\nand profile data
System --> Owner : saved listings, interest records,\nand listing status
Administrator --> System : moderation commands
System --> Administrator : account/listing records\nand system counts
@enduml
```

### 17.2 Decomposed data-flow diagram (Level 1)

```plantuml
@startuml
title DFD Level 1 — Principal application processes and stores
left to right direction
actor "Visitor / user" as User
actor Owner
actor Administrator
usecase "1.0 Account\nand session" as Account
usecase "2.0 Listing\nand search" as Listings
usecase "3.0 Interest\nand ratings" as Interactions
usecase "4.0 Moderation,\nsettings and language" as AdminSettings
database "D1 Users" as D1
database "D2 Listings\nand photos" as D2
database "D3 Interests\nand ratings" as D3
database "D4 Preferences\nand saved searches" as D4
User --> Account : registration and\nlogin credentials
Account --> User : session result and\nprofile response
Account --> D1 : account and profile changes
D1 --> Account : account and role data
User --> Listings : filters and listing request
Owner --> Listings : listing details and photos
Listings --> User : search results and listing details
Listings --> Owner : listing status and save result
Listings --> D2 : listing, photo, and status changes
D2 --> Listings : available listings and photos
User --> Interactions : interest and rating
Interactions --> User : rating result and eligible contact
Interactions --> Owner : interest list and rating summary
Interactions --> D1 : account identity lookup
D1 --> Interactions : seeker and owner records
Interactions --> D2 : listing availability lookup
D2 --> Interactions : listing and owner reference
Interactions --> D3 : interest and rating changes
D3 --> Interactions : interest and rating records
User --> AdminSettings : preferences, language,\nand saved-search actions
Administrator --> AdminSettings : moderation commands
AdminSettings --> User : saved preferences and\nmoderation response
AdminSettings --> Administrator : system counts and results
AdminSettings --> D1 : user moderation and preferences
AdminSettings --> D2 : listing moderation
AdminSettings --> D4 : preferences and saved searches
D1 --> AdminSettings : account and role records
D2 --> AdminSettings : listing counts and records
D4 --> AdminSettings : stored preferences and searches
@enduml
```
