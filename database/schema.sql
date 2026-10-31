-- Complete schema of the pg_accommodation database: users, listings, listing_photos,
-- interests, listing_ratings, user_preferences and saved_searches, created parent-first
-- because the InnoDB foreign keys below reference users and listings, which must exist
-- before their children can.
-- Import once into a fresh server; a database from an earlier revision is upgraded with
-- database/migrations/001-006 instead. No DROP and no ALTER anywhere here, and only
-- CREATE DATABASE carries IF NOT EXISTS: the seven CREATE TABLE statements do not, so a
-- repeat load stops at "table already exists" at the first table it reaches. That stop is
-- harmless — it happens before any row is written — but it does mean schema.sql is a
-- one-time load, not an updater. utf8mb4 keeps names and addresses whole in any script.
-- This file fixes its own target with the USE below, so it always builds pg_accommodation;
-- the migrations and fixtures do not, and go wherever the command line names.
CREATE DATABASE IF NOT EXISTS pg_accommodation
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE pg_accommodation;

-- Accounts. No administrator is seeded and no default password exists, deliberately.
CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    -- 190 characters keeps a utf8mb4 unique index under the older 767-byte key limit.
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(32) NOT NULL,
    -- Holds a password_hash() value; the password a user types is never stored anywhere.
    password_hash VARCHAR(255) NOT NULL,
    -- 'admin' is granted only by editing this column: no form field or request body can set it.
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    -- Read again on every request by the front controller, so a blocked user loses the session.
    status ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- A duplicate registration surfaces as SQLSTATE 23000, and that is this key speaking.
    UNIQUE KEY uq_users_email (email),
    -- Meant for moderation filters on status and role; the users list sorts by created_at.
    KEY idx_users_status_role (status, role)
) ENGINE=InnoDB;

-- A room offered by one host; owner_id is NOT NULL, so a listing always belongs to somebody.
CREATE TABLE listings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    -- DECIMAL(10,2), not FLOAT: money has to add up exactly, and binary fractions do not.
    price DECIMAL(10,2) UNSIGNED NOT NULL,
    -- A price on its own is not comparable, so search applies a range only with a currency.
    currency ENUM('EGP', 'EUR', 'USD') NOT NULL DEFAULT 'EGP',
    area VARCHAR(120) NOT NULL,
    address VARCHAR(255) NOT NULL,
    room_type ENUM('private', 'shared', 'studio') NOT NULL,
    -- Owners may write only the first three; no code stores 'removed', queries only test for it.
    status ENUM('available', 'reserved', 'rented', 'removed') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- Order mirrors the search filters; currency before price keeps a range single-currency.
    KEY idx_listings_search (status, area, room_type, currency, price),
    -- "My listings" and the ownership checks both start from the owner, so it leads the key.
    KEY idx_listings_owner (owner_id, status),
    -- Deleting an account must not strand its listings; photos and interests follow suit below.
    CONSTRAINT fk_listings_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Composition-owned by a listing: these rows have no meaning apart from it, hence the cascade.
CREATE TABLE listing_photos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id BIGINT UNSIGNED NOT NULL,
    -- The generated file name under public/uploads, never the bytes; that folder blocks scripts.
    file_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_photos_listing (listing_id),
    CONSTRAINT fk_photos_listing FOREIGN KEY (listing_id) REFERENCES listings (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- A seeker's registered interest in one listing; it is what unlocks the host's contact details.
CREATE TABLE interests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- With the model's INSERT IGNORE this makes a replayed or double-clicked interest a no-op.
    UNIQUE KEY uq_interest_listing_user (listing_id, user_id),
    -- The owner-facing list joins interests back to the users who raised them by this column.
    KEY idx_interests_user (user_id),
    CONSTRAINT fk_interests_listing FOREIGN KEY (listing_id) REFERENCES listings (id) ON DELETE CASCADE,
    CONSTRAINT fk_interests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- One row per rater, averaged when read, so an aggregate can never drift away from the votes.
CREATE TABLE listing_ratings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id BIGINT UNSIGNED NOT NULL,
    -- NULL marks a demo row, which has no account behind it; a real vote always names its rater.
    user_id BIGINT UNSIGNED NULL,
    -- Two separate scores, so a friendly host cannot lift the rating of the room itself.
    listing_score TINYINT UNSIGNED NOT NULL,
    owner_score TINYINT UNSIGNED NOT NULL,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- saveRating() leans on this key: a second vote from the same user updates the first one.
    UNIQUE KEY uq_rating_listing_user (listing_id, user_id),
    -- The score subqueries filter a listing by is_demo, so each average is one index range scan.
    KEY idx_ratings_listing_demo (listing_id, is_demo),
    -- CHECK holds even if a controller check is bypassed: a rating outside 1-5 cannot be stored.
    CONSTRAINT chk_rating_listing_score CHECK (listing_score BETWEEN 1 AND 5),
    CONSTRAINT chk_rating_owner_score CHECK (owner_score BETWEEN 1 AND 5),
    CONSTRAINT fk_ratings_listing FOREIGN KEY (listing_id) REFERENCES listings (id) ON DELETE CASCADE,
    CONSTRAINT fk_ratings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- One row per account, keyed by the account id itself, so a user can never have two settings.
CREATE TABLE user_preferences (
    user_id BIGINT UNSIGNED NOT NULL,
    -- The only two appearances the interface offers; anything else is refused by the controller.
    theme ENUM('light','dark') NOT NULL DEFAULT 'light',
    -- The six languages the selector offers (migration 006 adds this to an older database).
    -- NULL is "no choice yet", so the browser language is then used; English is the last fallback.
    language ENUM('en','ar','fr','it','de','es') NULL DEFAULT NULL,
    -- Three switches, each about a real event in this app. Nothing sends mail yet: the flags
    -- record what the owner wants to hear about, and the report says delivery is out of scope.
    notify_interest TINYINT(1) NOT NULL DEFAULT 1,
    notify_rating TINYINT(1) NOT NULL DEFAULT 1,
    notify_new_listings TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    -- Deleting the account takes its preferences with it, so no orphan row can survive.
    CONSTRAINT fk_preferences_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- A filter set kept under a name, so a weekly search is one click instead of a retyping.
CREATE TABLE saved_searches (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    -- The name the seeker types; it is also what makes a row unique for that account.
    label VARCHAR(80) NOT NULL,
    -- Each column mirrors one control of the search form, empty meaning "any", exactly as the
    -- form itself sends it, so re-opening a saved search reproduces the original results.
    area VARCHAR(80) NOT NULL DEFAULT '',
    room_type VARCHAR(16) NOT NULL DEFAULT '',
    currency VARCHAR(3) NOT NULL DEFAULT '',
    min_price DECIMAL(10,2) NULL,
    max_price DECIMAL(10,2) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- Saving the same label twice updates that row rather than filling the list with clones.
    UNIQUE KEY uq_saved_search_user_label (user_id, label),
    -- The Settings page lists a user's own searches, always filtered by this column.
    KEY idx_saved_searches_user (user_id),
    -- The controller whitelists these, and the database repeats the rule behind it.
    CONSTRAINT chk_saved_search_room_type CHECK (room_type IN ('','private','shared','studio')),
    CONSTRAINT chk_saved_search_currency CHECK (currency IN ('','EGP','EUR','USD')),
    CONSTRAINT fk_saved_searches_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;
