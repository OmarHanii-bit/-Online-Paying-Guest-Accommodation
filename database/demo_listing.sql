-- Optional demonstration fixture, loaded after schema.sql or after all seven migrations:
-- one fictional host account and one listing labelled [DEMO]. It is not a property anybody
-- can rent and must never be shown as a real one: the contact details are placeholders and
-- the hash below belongs to a password nobody knows, so the account is not a usable login.
-- Re-running is safe, because both inserts below guard themselves against a second copy.
-- No USE line, as in the migrations: the database is named on the command line, so the same
-- file fills pg_accommodation or the pg_accommodation_demo copy. A hard-coded USE would
-- override that argument and write the fixture into whichever database it names.
-- Apply with: mysql -u root --protocol=tcp pg_accommodation < database/demo_listing.sql

-- Four columns only: role and status take their defaults, so the host is an ordinary user.
INSERT INTO users (name, email, phone, password_hash)
VALUES (
    'Demo Host',
    'demo-host@example.test',
    '0000000000',
    '$2y$10$FMN1wwpQWgUdbbGm6Xj4ZerHO4OyZn7aJStN6TN8ytSXudhAav6Yu'
)
-- On a re-run the unique email collides, and this turns that collision into a silent no-op.
ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id);

-- The id is read back from the table rather than trusted from an auto-increment counter.
SET @demo_owner_id = (
    SELECT id FROM users WHERE email = 'demo-host@example.test'
);

-- The "(Demo Data)" tail of this title is the handle demo_ratings.sql matches listings on.
INSERT INTO listings (owner_id, title, description, price, currency, area, address, room_type, status)
SELECT @demo_owner_id,
       '[DEMO] Shared room near Sample Station (Demo Data)',
       'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders.',
       5000.00,
       'EGP',
       'Sample District',
       '1 Example Street, Sample District',
       'shared',
       'available'
FROM DUAL
-- Listing-side re-run guard: it already exists, so the select produces no row to insert.
WHERE NOT EXISTS (
    SELECT 1 FROM listings
    WHERE owner_id = @demo_owner_id
      AND title = '[DEMO] Shared room near Sample Station (Demo Data)'
);
