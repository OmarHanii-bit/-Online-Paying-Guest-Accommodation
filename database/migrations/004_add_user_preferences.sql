-- Migration 004 of 006: per-account display and notification choices, the rows behind the
-- Settings page. Additive only, so an existing database keeps every row it already holds.
-- No USE line, as in 001: the database is named on the command line, so this also applies to
-- the pg_accommodation_demo copy the public link serves.
-- Apply with: mysql -u root --protocol=tcp pg_accommodation < database/migrations/004_add_user_preferences.sql

-- One row per account, keyed by the account id itself, so a user can never have two settings.
CREATE TABLE IF NOT EXISTS user_preferences (
    user_id BIGINT UNSIGNED NOT NULL,
    -- The only two appearances the interface offers; anything else is refused by the controller.
    theme ENUM('light','dark') NOT NULL DEFAULT 'light',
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
