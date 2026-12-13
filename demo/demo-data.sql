-- Fictional demonstration data for defences, screenshots and the demo video.
-- Load it explicitly after Flyway has created the schema:
--   mysql -u root --protocol=tcp pg_accommodation_java < demo/demo-data.sql
-- Every password is a known demo-only credential and every listing is fictional.
-- Demo admin: admin@example.test / AdminPass123!
-- Demo owner: owner@example.test / DemoPass123!
-- Demo seeker: seeker@example.test / DemoPass123!

INSERT INTO users (name, email, phone, password_hash, role, status) VALUES
('Demo Administrator', 'admin@example.test', '+20 100 000 0001',
 '$2y$12$ScJ3OEjhZ2vl5nRhQjvyauC2qMpizUwZaSPCGGhtRtm.5Y2yaQmYC', 'admin', 'active'),
('Nour Hassan', 'owner@example.test', '+20 100 000 0002',
 '$2y$12$U4ipvbD6epqQtm72tWAPl.JdUldBA.C3nBNMtUqM9sHcLlyK8dIyu', 'user', 'active'),
('Yassin Adel', 'seeker@example.test', '+20 100 000 0003',
 '$2y$12$U4ipvbD6epqQtm72tWAPl.JdUldBA.C3nBNMtUqM9sHcLlyK8dIyu', 'user', 'active');

INSERT INTO user_preferences (user_id, theme, language) VALUES
(1, 'dark', 'en'), (2, 'dark', 'en'), (3, 'light', 'ar');

INSERT INTO listings (owner_id, title, description, price, currency, area, address, room_type, status) VALUES
(2, 'Sunlit private room in Maadi',
 'A quiet private room in a shared flat two streets from the Maadi Metro stop. The room has a desk, wardrobe and a private balcony. Utilities and weekly cleaning are included. The flat is shared with two working professionals and has a shared kitchen and living room.',
 8500.00, 'EGP', 'Maadi', '12 Road 9, Maadi, Cairo', 'private', 'available'),
(2, 'Modern studio near Zamalek',
 'Fully furnished studio with a compact kitchenette and a small workspace. Five minutes on foot from the Zamalek waterfront and close to cafes, a pharmacy and the bus corridor. Suitable for one person on a longer stay.',
 14500.00, 'EGP', 'Zamalek', '8 Brazil Street, Zamalek, Cairo', 'studio', 'available'),
(2, 'Shared room for students in Nasr City',
 'Bright shared room in a student flat, one metro stop from Nasr City station. Two single beds, a shared study desk and a large kitchen. The building has a lift and a resident doorman. Rent includes water and internet.',
 4200.00, 'EGP', 'Nasr City', '23 Abbas El Akkad, Nasr City, Cairo', 'shared', 'available'),
(2, 'Quiet studio in Sheikh Zayed',
 'A calm studio in a low-rise compound with a small garden. Air conditioning, a washing machine and a dedicated parking space are included. Supermarkets and a clinic are within a ten-minute walk.',
 11000.00, 'EGP', 'Sheikh Zayed', 'Building 14, District 2, Sheikh Zayed, Giza', 'studio', 'reserved'),
(2, 'Private room with garden view in Mokattam',
 'Private room in a family apartment on the Mokattam hills. The room opens onto a shared garden and includes a desk and wardrobe. A quiet area with easy access to the ring road.',
 6000.00, 'EGP', 'Mokattam', '5 Street 12, Mokattam, Cairo', 'private', 'available'),
(2, 'Furnished room near Heliopolis',
 'Comfortable room in a shared flat ten minutes from Sheraton Heliopolis. Close to the airport road, a gym and a small market. The flat has two bathrooms and a shared kitchen.',
 7800.00, 'EGP', 'Heliopolis', '31 El Hegaz Street, Heliopolis, Cairo', 'private', 'available'),
(2, 'Student room in 6th of October',
 'Affordable room in a shared student flat near the university shuttle stop. Bunk bed, study table and a shared kitchen. Water, electricity and internet are included in the rent.',
 3500.00, 'EGP', '6th of October', '7 Street 4, 6th of October City, Giza', 'shared', 'available'),
(2, 'Short-stay studio in Uptown Cairo',
 'A compact studio for a longer stay in Uptown Cairo. The compound has a shared pool, a small gym and 24-hour security. The studio is furnished and has a kitchenette and a washing machine.',
 13000.00, 'EGP', 'Uptown Cairo', 'Uptown Cairo, Mokattam, Cairo', 'studio', 'rented');

INSERT INTO listing_ratings (listing_id, user_id, listing_score, owner_score, is_demo) VALUES
(1, 3, 5, 4, 0),
(1, NULL, 4, 5, 1),
(1, NULL, 5, 4, 1),
(2, 3, 4, 5, 0),
(2, NULL, 5, 5, 1),
(3, NULL, 4, 4, 1),
(4, 3, 4, 4, 0),
(5, NULL, 5, 4, 1),
(6, 3, 4, 5, 0),
(7, NULL, 4, 4, 1),
(8, NULL, 5, 5, 1);

INSERT INTO interests (listing_id, user_id) VALUES
(1, 3),
(6, 3);

INSERT INTO saved_searches (user_id, label, area, room_type, currency, min_price, max_price) VALUES
(3, 'Maadi private rooms under 10,000 EGP', 'Maadi', 'private', 'EGP', 0.00, 10000.00),
(3, 'Studios in Cairo', '', 'studio', '', NULL, NULL);
