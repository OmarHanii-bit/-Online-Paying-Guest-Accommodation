-- Migration 006 of 006: the interface language each account chose. Additive only; nothing
-- existing is altered, and every current row simply gains a NULL, meaning "no choice yet".
-- No USE line, as in 001: the database is named on the command line.
-- Apply with: mysql -u root --protocol=tcp pg_accommodation < database/migrations/006_add_user_language.sql

ALTER TABLE user_preferences
    -- The same six codes the selector offers; a value outside the list is refused by MySQL here
    -- and by Preference::LANGUAGES in the application, so neither can store an unknown language.
    -- NULL means "never chosen", which lets the browser's own Accept-Language be consulted;
    -- 'en' would have meant a deliberate pick and would have overridden it for every new account.
    ADD COLUMN language ENUM('en','ar','fr','it','de','es') NULL DEFAULT NULL AFTER theme;
