-- Baseline schema for the Java rebuild. It preserves the original seven entities,
-- relationships, checks and indexes from database/schema.sql; only the database name differs.
CREATE TABLE users (
    id BIGINT NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(32) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(16) NOT NULL DEFAULT 'user',
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_users_email UNIQUE (email),
    KEY idx_users_status_role (status, role),
    CONSTRAINT chk_users_role CHECK (role IN ('user', 'admin')),
    CONSTRAINT chk_users_status CHECK (status IN ('active', 'blocked'))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE listings (
    id BIGINT NOT NULL AUTO_INCREMENT,
    owner_id BIGINT NOT NULL,
    title VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(3) NOT NULL DEFAULT 'EGP',
    area VARCHAR(120) NOT NULL,
    address VARCHAR(255) NOT NULL,
    room_type VARCHAR(16) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_listings_search (status, area, room_type, currency, price),
    KEY idx_listings_owner (owner_id, status),
    CONSTRAINT chk_listings_currency CHECK (currency IN ('EGP', 'EUR', 'USD')),
    CONSTRAINT chk_listings_room_type CHECK (room_type IN ('private', 'shared', 'studio')),
    CONSTRAINT chk_listings_status CHECK (status IN ('available', 'reserved', 'rented', 'removed')),
    CONSTRAINT chk_listings_price CHECK (price > 0),
    CONSTRAINT fk_listings_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE listing_photos (
    id BIGINT NOT NULL AUTO_INCREMENT,
    listing_id BIGINT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_photos_listing (listing_id),
    CONSTRAINT fk_photos_listing FOREIGN KEY (listing_id) REFERENCES listings (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE interests (
    id BIGINT NOT NULL AUTO_INCREMENT,
    listing_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_interest_listing_user UNIQUE (listing_id, user_id),
    KEY idx_interests_user (user_id),
    CONSTRAINT fk_interests_listing FOREIGN KEY (listing_id) REFERENCES listings (id) ON DELETE CASCADE,
    CONSTRAINT fk_interests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE listing_ratings (
    id BIGINT NOT NULL AUTO_INCREMENT,
    listing_id BIGINT NOT NULL,
    user_id BIGINT NULL,
    listing_score TINYINT NOT NULL,
    owner_score TINYINT NOT NULL,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_rating_listing_user UNIQUE (listing_id, user_id),
    KEY idx_ratings_listing_demo (listing_id, is_demo),
    CONSTRAINT chk_rating_listing_score CHECK (listing_score BETWEEN 1 AND 5),
    CONSTRAINT chk_rating_owner_score CHECK (owner_score BETWEEN 1 AND 5),
    CONSTRAINT fk_ratings_listing FOREIGN KEY (listing_id) REFERENCES listings (id) ON DELETE CASCADE,
    CONSTRAINT fk_ratings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE user_preferences (
    user_id BIGINT NOT NULL,
    theme VARCHAR(8) NOT NULL DEFAULT 'dark',
    language VARCHAR(4) NULL DEFAULT NULL,
    notify_interest TINYINT(1) NOT NULL DEFAULT 1,
    notify_rating TINYINT(1) NOT NULL DEFAULT 1,
    notify_new_listings TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT chk_preferences_theme CHECK (theme IN ('light', 'dark')),
    CONSTRAINT chk_preferences_language CHECK (language IN ('en', 'ar', 'fr', 'it', 'de', 'es') OR language IS NULL),
    CONSTRAINT fk_preferences_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE saved_searches (
    id BIGINT NOT NULL AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    label VARCHAR(80) NOT NULL,
    area VARCHAR(80) NOT NULL DEFAULT '',
    room_type VARCHAR(16) NOT NULL DEFAULT '',
    currency VARCHAR(3) NOT NULL DEFAULT '',
    min_price DECIMAL(10, 2) NULL,
    max_price DECIMAL(10, 2) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_saved_search_user_label UNIQUE (user_id, label),
    KEY idx_saved_searches_user (user_id),
    CONSTRAINT chk_saved_search_room_type CHECK (room_type IN ('', 'private', 'shared', 'studio')),
    CONSTRAINT chk_saved_search_currency CHECK (currency IN ('', 'EGP', 'EUR', 'USD')),
    CONSTRAINT fk_saved_searches_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
