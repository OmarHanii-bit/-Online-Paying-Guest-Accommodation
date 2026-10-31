<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

// Record gateway over the listings table and its dependent rows - photos, interests
// and ratings. Every method is static, exchanges plain row arrays, and writes SQL
// against the shared Database connection; there is no ORM and no class hierarchy.
// Invariants a reader must not break: public search shows only available listings from
// active owners, a price range never compares amounts across currencies, and owner
// contact details stay hidden until an interest row exists (NFR-06).
final class Listing
{
    public static function search(array $filters): array
    {
        // Photo and rating columns are scalar subqueries rather than joins, because a join
        // would repeat the listing row once per photo and once per rating.
        $sql = "SELECT l.*, u.name AS owner_name,
                       (SELECT file_name FROM listing_photos p WHERE p.listing_id = l.id ORDER BY p.id LIMIT 1) AS photo,
                       (SELECT AVG(r.listing_score) FROM listing_ratings r WHERE r.listing_id = l.id AND r.is_demo = 0) AS listing_rating,
                       (SELECT COUNT(*) FROM listing_ratings r WHERE r.listing_id = l.id AND r.is_demo = 0) AS listing_rating_count,
                       (SELECT AVG(r.owner_score) FROM listing_ratings r WHERE r.listing_id = l.id AND r.is_demo = 0) AS owner_rating,
                       (SELECT COUNT(*) FROM listing_ratings r WHERE r.listing_id = l.id AND r.is_demo = 0) AS owner_rating_count,
                       (SELECT AVG(r.listing_score) FROM listing_ratings r WHERE r.listing_id = l.id AND r.is_demo = 1) AS demo_listing_rating,
                       (SELECT COUNT(*) FROM listing_ratings r WHERE r.listing_id = l.id AND r.is_demo = 1) AS demo_rating_count,
                       (SELECT AVG(r.owner_score) FROM listing_ratings r WHERE r.listing_id = l.id AND r.is_demo = 1) AS demo_owner_rating
                FROM listings l JOIN users u ON u.id = l.owner_id
                WHERE l.status = 'available' AND u.status = 'active'";
        // Seeded demo scores are averaged into their own columns, kept apart from community ones.
        $params = [];
        // Conditions are appended in the column order of idx_listings_search.
        if ($filters['area'] !== '') {
            $sql .= ' AND l.area LIKE ?';
            // The wildcards belong to the bound value, never to the SQL text.
            $params[] = '%' . $filters['area'] . '%';
        }
        if ($filters['room_type'] !== '') {
            $sql .= ' AND l.room_type = ?';
            $params[] = $filters['room_type'];
        }
        if ($filters['currency'] !== '') {
            $sql .= ' AND l.currency = ?';
            $params[] = $filters['currency'];
        }
        // Both bounds require a currency, so an EGP figure is never compared with a USD one.
        if ($filters['currency'] !== '' && $filters['min_price'] !== '') {
            $sql .= ' AND l.price >= ?';
            $params[] = $filters['min_price'];
        }
        if ($filters['currency'] !== '' && $filters['max_price'] !== '') {
            $sql .= ' AND l.price <= ?';
            $params[] = $filters['max_price'];
        }
        $sql .= ' ORDER BY l.created_at DESC';
        // Prepared only now, because the statement text above is still being assembled.
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        // Loads any status; the caller rejects removed rows, so reserved ones still open.
        // Owner contact is read here, but the view withholds it until an interest exists.
        $statement = Database::connection()->prepare(
            "SELECT l.*, u.name AS owner_name, u.email AS owner_email, u.phone AS owner_phone
             FROM listings l JOIN users u ON u.id = l.owner_id WHERE l.id = ?"
        );
        $statement->execute([$id]);
        $listing = $statement->fetch();
        if (!$listing) {
            return null;
        }
        $listing['ratings'] = self::ratingSummary($id);
        // Ordered by id, which is upload order, so the first photo is the card thumbnail.
        $photos = Database::connection()->prepare('SELECT file_name FROM listing_photos WHERE listing_id = ? ORDER BY id');
        $photos->execute([$id]);
        $listing['photos'] = $photos->fetchAll();
        return $listing;
    }

    public static function ratingSummary(int $listingId): array
    {
        // A CASE with no ELSE gives NULL and AVG skips NULL, which is how one pass over the
        // table separates demo seeds from community scores.
        $statement = Database::connection()->prepare(
            'SELECT
                AVG(CASE WHEN is_demo = 0 THEN listing_score END) AS listing_rating,
                SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END) AS listing_rating_count,
                AVG(CASE WHEN is_demo = 0 THEN owner_score END) AS owner_rating,
                SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END) AS owner_rating_count,
                AVG(CASE WHEN is_demo = 1 THEN listing_score END) AS demo_listing_rating,
                SUM(CASE WHEN is_demo = 1 THEN 1 ELSE 0 END) AS demo_rating_count,
                AVG(CASE WHEN is_demo = 1 THEN owner_score END) AS demo_owner_rating
             FROM listing_ratings WHERE listing_id = ?'
        );
        $statement->execute([$listingId]);
        // An aggregate returns one row even with no ratings, so the columns arrive as nulls.
        $summary = $statement->fetch();
        return $summary ?: [];
    }

    public static function userRating(int $listingId, int $userId): ?array
    {
        // Community rows only: a demo seed has no user id, so it is never the viewer's own.
        $statement = Database::connection()->prepare(
            'SELECT listing_score, owner_score FROM listing_ratings
             WHERE listing_id = ? AND user_id = ? AND is_demo = 0'
        );
        $statement->execute([$listingId, $userId]);
        $rating = $statement->fetch();
        return $rating ?: null;
    }

    public static function saveRating(int $listingId, int $userId, int $listingScore, int $ownerScore): void
    {
        // uq_rating_listing_user means a repeat submission replaces the row instead of adding one.
        // is_demo is a literal 0 because the application never writes a seeded demo score.
        $statement = Database::connection()->prepare(
            'INSERT INTO listing_ratings (listing_id, user_id, listing_score, owner_score, is_demo)
             VALUES (?, ?, ?, ?, 0)
             ON DUPLICATE KEY UPDATE listing_score = VALUES(listing_score), owner_score = VALUES(owner_score)'
        );
        $statement->execute([$listingId, $userId, $listingScore, $ownerScore]);
    }

    public static function create(int $ownerId, array $data): int
    {
        // status is left out so a new listing takes the 'available' default from the schema.
        $statement = Database::connection()->prepare(
            'INSERT INTO listings (owner_id, title, description, price, currency, area, address, room_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([$ownerId, $data['title'], $data['description'], $data['price'], $data['currency'], $data['area'], $data['address'], $data['room_type']]);
        // lastInsertId() is scoped to the connection, so no other insert may run first.
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        // status is absent on purpose: editing details must not relist or hide a listing.
        $statement = Database::connection()->prepare(
            'UPDATE listings SET title = ?, description = ?, price = ?, currency = ?, area = ?, address = ?, room_type = ? WHERE id = ?'
        );
        $statement->execute([$data['title'], $data['description'], $data['price'], $data['currency'], $data['area'], $data['address'], $data['room_type'], $id]);
    }

    public static function addPhoto(int $listingId, string $fileName): void
    {
        // The file is on disk already; the caller unlinks it if this insert fails.
        $statement = Database::connection()->prepare('INSERT INTO listing_photos (listing_id, file_name) VALUES (?, ?)');
        $statement->execute([$listingId, $fileName]);
    }

    public static function ownedBy(int $id, int $userId): bool
    {
        // id and owner_id in one WHERE, so another owner's listing can never match here.
        $statement = Database::connection()->prepare('SELECT 1 FROM listings WHERE id = ? AND owner_id = ?');
        $statement->execute([$id, $userId]);
        return (bool) $statement->fetchColumn();
    }

    public static function updateStatus(int $id, int $ownerId, string $status): void
    {
        // owner_id stays in the WHERE so a forged listing id cannot change another owner's row.
        $statement = Database::connection()->prepare(
            'UPDATE listings SET status = ? WHERE id = ? AND owner_id = ?'
        );
        $statement->execute([$status, $id, $ownerId]);
    }

    public static function delete(int $id): void
    {
        // Paths must be read before the delete, whose cascade removes the rows holding them.
        $photos = Database::connection()->prepare('SELECT file_name FROM listing_photos WHERE listing_id = ?');
        $photos->execute([$id]);
        $fileNames = $photos->fetchAll(\PDO::FETCH_COLUMN);
        // Photo rows go with the listing through the ON DELETE CASCADE key.
        $statement = Database::connection()->prepare('DELETE FROM listings WHERE id = ?');
        $statement->execute([$id]);
        // Files follow the row, so the database never points at a photo it no longer owns.
        self::removePhotoFiles($fileNames);
    }

    public static function addInterest(int $listingId, int $userId): void
    {
        // UNIQUE(listing_id, user_id) with IGNORE makes a double-click or replay a harmless no-op.
        // Availability is tested inside the SELECT, so an unsuitable listing inserts no row at all.
        $statement = Database::connection()->prepare(
            "INSERT IGNORE INTO interests (listing_id, user_id)
             SELECT l.id, ? FROM listings l JOIN users u ON u.id = l.owner_id
             WHERE l.id = ? AND l.status = 'available' AND u.status = 'active'"
        );
        $statement->execute([$userId, $listingId]);
        // A zero-row insert could mean a duplicate or an unavailable listing, hence the re-read.
        $check = Database::connection()->prepare('SELECT 1 FROM interests WHERE listing_id = ? AND user_id = ?');
        $check->execute([$listingId, $userId]);
        if (!$check->fetchColumn()) {
            // The controller shows this text to the visitor, so it must stay readable.
            throw new \RuntimeException(t('This accommodation is not available.'));
        }
    }

    public static function deleteUser(int $userId): void
    {
        // Photo paths are collected while the rows carrying them still exist.
        $db = Database::connection();
        $photos = $db->prepare(
            'SELECT p.file_name FROM listing_photos p JOIN listings l ON l.id = p.listing_id WHERE l.owner_id = ?'
        );
        $photos->execute([$userId]);
        $fileNames = $photos->fetchAll(\PDO::FETCH_COLUMN);
        // Only users is written: listings, photos, interests and ratings all cascade from it.
        $statement = $db->prepare('DELETE FROM users WHERE id = ?');
        $statement->execute([$userId]);
        self::removePhotoFiles($fileNames);
    }

    private static function removePhotoFiles(array $fileNames): void
    {
        $directory = dirname(__DIR__, 2) . '/public/uploads/';
        foreach ($fileNames as $fileName) {
            // basename() stops a stored name from escaping the upload folder.
            $path = $directory . basename((string) $fileName);
            // A file already gone is not an error; a stuck one is logged, as the row is deleted.
            if (is_file($path) && !unlink($path)) {
                error_log('Unable to remove listing photo: ' . $path);
            }
        }
    }

    public static function interestsForOwner(int $listingId, int $ownerId): array
    {
        // owner_id is tested in the SQL, so only the listing's owner can read these details.
        // Blocked seekers are left out, matching what public search already hides.
        $statement = Database::connection()->prepare(
            "SELECT u.id, u.name, u.email, u.phone, i.created_at
             FROM interests i JOIN users u ON u.id = i.user_id
             JOIN listings l ON l.id = i.listing_id
             WHERE l.id = ? AND l.owner_id = ? AND u.status = 'active'
             ORDER BY i.created_at DESC"
        );
        $statement->execute([$listingId, $ownerId]);
        return $statement->fetchAll();
    }

    public static function ownerListings(int $ownerId): array
    {
        // Interest totals are a subquery so that a listing with none still appears.
        // No status filter: owners need their reserved and rented listings on this page.
        $statement = Database::connection()->prepare(
            'SELECT l.*, (SELECT COUNT(*) FROM interests i WHERE i.listing_id = l.id) AS interest_count
             FROM listings l WHERE l.owner_id = ? ORDER BY l.created_at DESC'
        );
        $statement->execute([$ownerId]);
        return $statement->fetchAll();
    }

    public static function adminCounts(): array
    {
        $db = Database::connection();
        return [
            'users' => (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            // <> 'removed' keeps hidden rows out of the total; no screen writes that status.
            'listings' => (int) $db->query("SELECT COUNT(*) FROM listings WHERE status <> 'removed'")->fetchColumn(),
            'interests' => (int) $db->query('SELECT COUNT(*) FROM interests')->fetchColumn(),
        ];
    }

    public static function allForAdmin(): array
    {
        // No status or owner filter, because moderation has to review every listing.
        return Database::connection()->query(
            'SELECT l.*, u.name AS owner_name FROM listings l JOIN users u ON u.id = l.owner_id ORDER BY l.created_at DESC'
        )->fetchAll();
    }
}
