-- Migration 001 of 006, for a database imported from the earlier schema revision, which
-- had no 'reserved' status. A fresh install loads database/schema.sql and skips them all.
-- Apply the migrations in numeric order: 002 rebuilds the search index around the column
-- it adds, and 003 creates a table the app reads on the search and detail pages.
-- Deliberately no USE line: the database is named on the command line, so the same file
-- applies to pg_accommodation or to the pg_accommodation_demo copy without being edited.
-- A hard-coded USE would silently override that argument and write into the wrong database.
-- Apply with: mysql -u root --protocol=tcp pg_accommodation < database/migrations/001_add_reserved_listing_status.sql

-- Safe to replay: restating the same definition leaves the column exactly as it already is.
ALTER TABLE listings
    -- 'reserved' is appended to the list, so stored statuses keep their meaning unchanged.
    MODIFY status ENUM('available', 'reserved', 'rented', 'removed')
    NOT NULL DEFAULT 'available';
