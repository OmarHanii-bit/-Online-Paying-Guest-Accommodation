-- Optional fixture that follows demo_listing.sql: four fixed score pairs for every listing
-- whose title carries the "(Demo Data)" marker. Listing rows are matched by title, not by
-- id, so the script works on any database that loaded the fixture. Safe to re-run, and the
-- scores stay labelled as sample data in the UI because of the two columns noted below.
-- No USE line, as in demo_listing.sql: the database is named on the command line. Re-run this
-- after adding demo listings, so a new fixture property is not left with no sample scores.
-- Apply with: mysql -u root --protocol=tcp pg_accommodation < database/demo_ratings.sql

-- NULL user plus is_demo = 1 mark these as sample figures, kept apart from real averages.
INSERT INTO listing_ratings (listing_id, user_id, listing_score, owner_score, is_demo)
SELECT l.id, NULL, demo.listing_score, demo.owner_score, 1
FROM listings l
-- Four literal pairs rather than random values, so every machine shows the same demo scores.
CROSS JOIN (
    SELECT 5 AS listing_score, 5 AS owner_score
    UNION ALL SELECT 4, 5
    UNION ALL SELECT 4, 4
    UNION ALL SELECT 5, 4
) AS demo
WHERE l.title LIKE '%(Demo Data)%'
  -- The unique key cannot stop repeats here, as NULL user ids never collide with each other.
  AND NOT EXISTS (
      SELECT 1 FROM listing_ratings existing
      WHERE existing.listing_id = l.id AND existing.is_demo = 1
  );
