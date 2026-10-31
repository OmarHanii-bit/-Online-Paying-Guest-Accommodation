<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Record Gateway for one account's display and notification choices.
 * Preference::forUser() is the only read the interface needs, and it never returns null.
 */
final class Preference
{
    public const THEMES = ['light', 'dark'];
    public const FLAGS = ['notify_interest', 'notify_rating', 'notify_new_listings'];
    // The six codes app/Lang/ holds a catalogue for. Keys, not display names: the selector shows
    // each language in its own script so it stays findable whichever language is on screen.
    public const LANGUAGES = ['en', 'ar', 'fr', 'it', 'de', 'es'];

    /**
     * The state of an account that has never opened Settings, so a missing row is not a
     * special case the views have to test for. A null language means "no choice yet", which
     * lets current_language() fall through to the browser header instead of an account default.
     */
    public static function defaults(): array
    {
        return ['theme' => 'light', 'language' => null] + array_fill_keys(self::FLAGS, 1);
    }

    public static function forUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT theme, language, notify_interest, notify_rating, notify_new_listings
             FROM user_preferences WHERE user_id = ?'
        );
        $statement->execute([$userId]);
        $row = $statement->fetch();
        // Merging over the defaults covers a row written before a later flag was added.
        return $row ? array_merge(self::defaults(), $row) : self::defaults();
    }

    /**
     * Insert-or-update keyed by user_id. Values are validated, not cast, so a request cannot
     * store a theme the interface would then fail to render.
     */
    public static function save(int $userId, array $preferences): void
    {
        $theme = in_array($preferences['theme'] ?? '', self::THEMES, true) ? $preferences['theme'] : 'light';
        $flags = [];
        foreach (self::FLAGS as $flag) {
            // empty(), not isset(): the caller passes 0 for an off switch, and isset(0) is true,
            // which would silently turn every switch back on.
            $flags[$flag] = empty($preferences[$flag]) ? 0 : 1;
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO user_preferences (user_id, theme, notify_interest, notify_rating, notify_new_listings)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                 theme = VALUES(theme),
                 notify_interest = VALUES(notify_interest),
                 notify_rating = VALUES(notify_rating),
                 notify_new_listings = VALUES(notify_new_listings)'
        );
        $statement->execute([$userId, $theme, $flags['notify_interest'], $flags['notify_rating'], $flags['notify_new_listings']]);
    }

    /**
     * The language is written on its own: the selector also serves visitors who never open
     * Settings, and switching languages must leave the appearance and the three notification
     * switches in the same row untouched.
     */
    public static function saveLanguage(int $userId, string $language): void
    {
        // Whitelisted rather than cast, so a hand-crafted POST cannot store a code with no catalogue.
        if (!in_array($language, self::LANGUAGES, true)) {
            throw new InvalidArgumentException('Unsupported language.');
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO user_preferences (user_id, language)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE language = VALUES(language)'
        );
        $statement->execute([$userId, $language]);
    }
}
