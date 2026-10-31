<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Record Gateway for saved searches. A row is one normalised set of the five search controls,
 * so re-opening it is a redirect back to the search page with the same query string.
 */
final class SavedSearch
{
    public static function forUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, label, area, room_type, currency, min_price, max_price, created_at
             FROM saved_searches WHERE user_id = ? ORDER BY label'
        );
        $statement->execute([$userId]);
        return $statement->fetchAll();
    }

    public static function find(int $id, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, label, area, room_type, currency, min_price, max_price
             FROM saved_searches WHERE id = ? AND user_id = ?'
        );
        $statement->execute([$id, $userId]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    /**
     * Saving an existing label rewrites that row instead of adding a clone, because the UNIQUE
     * key is (user_id, label). Returns false when the label is empty or too long to store.
     */
    public static function save(int $userId, string $label, array $filters): bool
    {
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 80) {
            return false;
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO saved_searches (user_id, label, area, room_type, currency, min_price, max_price)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                 area = VALUES(area),
                 room_type = VALUES(room_type),
                 currency = VALUES(currency),
                 min_price = VALUES(min_price),
                 max_price = VALUES(max_price)'
        );
        $statement->execute([
            $userId,
            $label,
            mb_substr((string) ($filters['area'] ?? ''), 0, 80),
            // The model whitelists rather than trusts, so a forged select value cannot reach the row.
            in_array($filters['room_type'] ?? '', ['private', 'shared', 'studio'], true) ? $filters['room_type'] : '',
            in_array($filters['currency'] ?? '', ['EGP', 'EUR', 'USD'], true) ? $filters['currency'] : '',
            self::price($filters['min_price'] ?? null),
            self::price($filters['max_price'] ?? null),
        ]);
        return true;
    }

    /**
     * Scoped by user_id in the statement itself, so a guessed id belonging to somebody else
     * deletes nothing rather than reaching another account's list.
     */
    public static function delete(int $id, int $userId): void
    {
        $statement = Database::connection()->prepare('DELETE FROM saved_searches WHERE id = ? AND user_id = ?');
        $statement->execute([$id, $userId]);
    }

    /**
     * Blank and non-numeric both mean "no bound"; anything else is stored rounded to the two
     * decimals the DECIMAL(10,2) column can actually hold.
     */
    private static function price(mixed $value): ?string
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        return number_format((float) $value, 2, '.', '');
    }
}
