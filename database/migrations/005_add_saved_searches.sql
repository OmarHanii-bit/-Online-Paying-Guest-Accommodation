-- Migration 005 of 006: saved searches, so a filter set a seeker uses every week is one click
-- away instead of retyping. Additive only; nothing existing is altered.
-- No USE line, as in 001: the database is named on the command line.
-- Apply with: mysql -u root --protocol=tcp pg_accommodation < database/migrations/005_add_saved_searches.sql

CREATE TABLE IF NOT EXISTS saved_searches (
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
