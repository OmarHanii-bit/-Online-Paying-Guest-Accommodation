<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

// Record gateway over the users table: static methods in, plain row arrays out.
// Depends only on the shared Database connection and holds all SQL for accounts.
// Invariant: password_hash stores password_hash() output and plaintext never reaches
// the database, so verification stays the caller's job with password_verify().
final class User
{
    // Inserts only: an account gains no session here, so registration ends at the login form.
    public static function create(string $name, string $email, string $phone, string $password): int
    {
        // email is unique, so a duplicate signup fails on that key; the controller checks first.
        $statement = Database::connection()->prepare(
            'INSERT INTO users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)'
        );
        // password_hash() picks its own salt and cost, so no plaintext is stored or returned.
        $statement->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function byEmail(string $email): ?array
    {
        // The full row is deliberate: the login action needs password_hash to verify against.
        $statement = Database::connection()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();
        // fetch() gives false with no match, which becomes null for the ?array contract.
        return $user ?: null;
    }

    public static function byId(int $id): ?array
    {
        // Returns id, name, email, phone, role and status for one account, and no hash.
        $statement = Database::connection()->prepare('SELECT id, name, email, phone, role, status FROM users WHERE id = ?');
        $statement->execute([$id]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public static function updateProfile(int $id, string $name, string $email, string $phone): void
    {
        // Contact fields only; role and status are reserved for the admin moderation screen.
        $statement = Database::connection()->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?');
        $statement->execute([$name, $email, $phone, $id]);
    }

    public static function changePassword(int $id, string $password): void
    {
        // Assumes the caller has already confirmed the current password for this account.
        $statement = Database::connection()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $statement->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }
}
