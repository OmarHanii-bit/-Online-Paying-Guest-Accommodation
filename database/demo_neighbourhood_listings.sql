-- Optional demonstration fixture: twelve fictional rooms in districts a Cairo PG search would
-- actually be run for — Mokattam, Uptown Cairo, Maadi, Mivida, Mountain View, Zamalek twice,
-- Nasr City, Sheikh Zayed, 6th of October, Sheraton Heliopolis and Heliopolis. Loaded after
-- schema.sql (or after all seven migrations) and after demo_listing.sql, which creates the host
-- account these rows are attached to.
-- None of these is a property anybody can rent: the descriptions say so, and the title tail
-- "(Demo Data)" is the label the rest of the fixtures and the report match on.
-- Re-running is safe: the LEFT JOIN drops any title that is already in the table.
-- No USE line, as in demo_listing.sql: the database is named on the command line.
-- Apply with: mysql -u root --protocol=tcp pg_accommodation < database/demo_neighbourhood_listings.sql

-- Same owner as the other demo rows, read back from the table instead of assumed.
SET @demo_owner_id = (
    SELECT id FROM users WHERE email = 'demo-host@example.test'
);

INSERT INTO listings (owner_id, title, description, price, currency, area, address, room_type, status)
SELECT @demo_owner_id, n.title, n.description, n.price, n.currency, n.area, n.address, n.room_type, 'available'
FROM (
    SELECT 'Private room in Mokattam, near Road 9 (Demo Data)' AS title,
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Quiet residential street off Road 9, furnished single room with a shared bathroom and Wi-Fi included.' AS description,
           8500.00 AS price, 'EGP' AS currency, 'Mokattam' AS area,
           'El-Geish Street, Mokattam, Cairo' AS address, 'private' AS room_type
    UNION ALL SELECT 'Studio in Uptown Cairo, Mokattam (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Self-contained studio inside Emaar Misr''s gated Uptown Cairo development on the Mokattam hills, kitchenette and balcony, entry through a 24-hour desk.',
           14000.00, 'EGP', 'Uptown Cairo, Mokattam', 'Uptown Cairo, El-Mokatam, Cairo', 'studio'
    UNION ALL SELECT 'Shared room in Maadi, near Road 9 (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Two-bed flat with one bed free, walking distance to the Road 9 cafes and the Maadi bus stop.',
           6000.00, 'EGP', 'Maadi', 'Nile City Street, Old Maadi, Cairo', 'shared'
    UNION ALL SELECT 'Private room in Mivida, New Cairo (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. En-suite room in a shared villa inside Emaar Misr''s Mivida community, parking on site, utilities split evenly.',
           11500.00, 'EGP', 'Mivida, New Cairo', 'Mivida, New Cairo, Cairo', 'private'
    UNION ALL SELECT 'Studio in Mountain View, New Cairo (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Furnished studio in Emaar Misr''s Mountain View compound, gym and pool access, ten minutes from the AUC gate.',
           16500.00, 'EGP', 'Mountain View, New Cairo', 'Mountain View Compound, Rahman Rahim Axis, New Cairo, Cairo', 'studio'
    UNION ALL SELECT 'Private room in Zamalek, near 26th July Street (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Older apartment building a short walk from 26th July Street, bright private room with its own balcony over the corniche side streets.',
           13000.00, 'EGP', 'Zamalek', '26th July Street, Zamalek, Cairo', 'private'
    UNION ALL SELECT 'Studio in Zamalek, near Cairo Opera (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Furnished studio with a kitchenette, walking distance to the Cairo Opera and the Zamalek cafes.',
           19000.00, 'EGP', 'Zamalek', 'El-Hilali Street, Zamalek, Cairo', 'studio'
    UNION ALL SELECT 'Shared room in Nasr City, near Al-Azhar University (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Budget shared room a few minutes from the Al-Azhar University gates and the Abbas El-Akkad bus stop.',
           5500.00, 'EGP', 'Nasr City', 'Makram Ebeid Street, Nasr City, Cairo', 'shared'
    UNION ALL SELECT 'Private room in Sheikh Zayed, near Zayed Heights (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Private room with its own bathroom in a Sheikh Zayed villa district, 24-hour security at the gate and a shared garden.',
           12500.00, 'EGP', 'Sheikh Zayed, Giza', 'Zayed Heights, Sheikh Zayed City, Giza', 'private'
    UNION ALL SELECT 'Studio in 6th of October, near Ibn Battal (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Furnished studio block a few minutes from the Ibn Battal axis, with a small kitchenette and on-site parking.',
           9500.00, 'EGP', '6th of October, Giza', 'Ibn Battal Axis, 6th of October City, Giza', 'studio'
    UNION ALL SELECT 'Private room in Sheraton Heliopolis, near the Ring Road (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Furnished private room in a Sheraton Heliopolis apartment block off the Ring Road, ten minutes from Al-Matar and the airport, with a shared bathroom, elevator and Wi-Fi included.',
           10500.00, 'EGP', 'Sheraton, Heliopolis', 'El-Galaama Road, Sheraton Heliopolis, Cairo', 'private'
    UNION ALL SELECT 'Studio in Heliopolis, near Korba (Demo Data)',
           'Fictional prototype listing. This accommodation is not real or available for rent. The contact details are demonstration placeholders. Self-contained studio a short walk from Korba and El-Araby Street, close to the tram line and the Shubra-Badr axis, with a kitchenette and a small balcony.',
           15000.00, 'EGP', 'Heliopolis', 'Ismail El-Araby Street, Korba, Heliopolis, Cairo', 'studio'
) AS n
-- A title already present joins to its own row, so the WHERE clause discards the insert.
LEFT JOIN listings l ON l.title = n.title
WHERE l.id IS NULL;
