-- Migration 003 of 006, applied once after 002. A fresh install gets this table from
-- database/schema.sql, whose definition is identical, so either route ends up the same.
-- Each row is one user's vote; the averages the pages show are computed when they are read.
-- Not safe to replay: there is no IF NOT EXISTS, so a second run stops with "table already
-- exists" before touching any data. database/demo_ratings.sql adds sample scores after it.
-- No USE line, as in 001: the database is named on the command line.
-- Apply with: mysql -u root --protocol=tcp pg_accommodation < database/migrations/003_add_listing_ratings.sql

-- Its two foreign keys aim at listings and users, which the older schema already provided.
CREATE TABLE listing_ratings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    listing_score TINYINT UNSIGNED NOT NULL,
    owner_score TINYINT UNSIGNED NOT NULL,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rating_listing_user (listing_id, user_id),
    KEY idx_ratings_listing_demo (listing_id, is_demo),
    CONSTRAINT chk_rating_listing_score CHECK (listing_score BETWEEN 1 AND 5),
    CONSTRAINT chk_rating_owner_score CHECK (owner_score BETWEEN 1 AND 5),
    CONSTRAINT fk_ratings_listing FOREIGN KEY (listing_id) REFERENCES listings (id) ON DELETE CASCADE,
    CONSTRAINT fk_ratings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;
