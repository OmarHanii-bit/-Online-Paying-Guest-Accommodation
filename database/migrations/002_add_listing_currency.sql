-- Migration 002 of 006, applied once after 001; a fresh install already has this column
-- through database/schema.sql. A price alone says nothing, because 5000 EGP and 5000 EUR
-- are not comparable, so search filters a range only within a chosen currency.
-- Not safe to replay: a second run fails with "Duplicate column name 'currency'" and the
-- client stops there, which damages nothing but is expected rather than a problem.
-- No USE line, as in 001: the database is named on the command line.
-- Apply with: mysql -u root --protocol=tcp pg_accommodation < database/migrations/002_add_listing_currency.sql

ALTER TABLE listings
    -- NOT NULL plus a default backfills the existing listings as EGP instead of erroring.
    ADD COLUMN currency ENUM('EGP', 'EUR', 'USD') NOT NULL DEFAULT 'EGP' AFTER price;

-- Rebuilt, not added beside it: a search index that ignores currency would be near-duplicate.
ALTER TABLE listings
    DROP INDEX idx_listings_search,
    ADD KEY idx_listings_search (status, area, room_type, currency, price);
