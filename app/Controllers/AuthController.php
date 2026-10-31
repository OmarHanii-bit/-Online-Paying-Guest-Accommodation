<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\User;
use PDOException;

// Session identity: registration, login, logout, profile edit and password change.
// Depends on App\Models\User for the writes, App\Core\Database for the hash lookup in
// password(), and the helpers verify_csrf(), require_login(), flash(), log_error() and render().
// Invariant: $_SESSION['user'] is a copy of the users row and is the only identity the views
// read; it must never hold password_hash, and it has to be rewritten here whenever one of its
// stored fields changes.

final class AuthController
{
    public function register(): void
    {
        $errors = [];
        // GET shows the blank form, POST re-renders it with $errors instead of redirecting.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $name = trim((string) ($_POST['name'] ?? ''));
            // Stored lowercased, so the unique index also settles case differences at insert.
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            if ($name === '' || mb_strlen($name) > 120) $errors[] = t('Enter a name of at most 120 characters.');
            // 190 is the longest email the utf8mb4 UNIQUE index on users.email can hold.
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors[] = t('Enter a valid email address.');
            if ($phone === '' || mb_strlen($phone) > 32) $errors[] = t('Enter a phone number of at most 32 characters.');
            // A floor only: the hash, not the password, is stored, so nothing caps its length.
            if (strlen($password) < 10) $errors[] = t('Password must be at least 10 characters long.');

            if (!$errors) {
                try {
                    User::create($name, $email, $phone, $password);
                    // No session is created here: a new account signs in through the login form.
                    flash('success', t('Account created. Please log in.'));
                    redirect('index.php?action=login');
                } catch (PDOException $error) {
                    if ($error->getCode() === '23000') {
                        // SQLSTATE 23000: the unique index on users.email rejected the insert.
                        $errors[] = t('An account with that email already exists.');
                    } else {
                        // Other driver faults are logged; the visitor sees a general message.
                        log_error($error);
                        $errors[] = t('The account could not be created. Please try again.');
                    }
                }
            }
        }
        render('auth/register', compact('errors'));
    }

    public function login(): void
    {
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $user = User::byEmail($email);
            if (!$user || !password_verify($password, $user['password_hash'])) {
                // One message for both cases, so the form cannot be used to probe for accounts.
                $errors[] = t('The email or password is incorrect.');
            } elseif ($user['status'] !== 'active') {
                // Tested only after the password, so a stranger cannot spot blocked accounts.
                $errors[] = t('This account is currently unavailable. Contact the administrator.');
            } else {
                // A fresh id at login defeats fixation through an id planted beforehand.
                session_regenerate_id(true);
                // Only the display fields the views read; password_hash stays out of the session.
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'],
                    'role' => $user['role'],
                ];
                redirect('index.php');
            }
        }
        render('auth/login', compact('errors'));
    }

    public function logout(): void
    {
        // Logging out changes state, so a forged link alone cannot sign a user out.
        verify_csrf();
        $_SESSION = [];
        // The cookie is expired as well, or the browser keeps sending a destroyed session id.
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('index.php');
    }

    public function profile(): void
    {
        $user = require_login();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            if ($name === '' || mb_strlen($name) > 120) $errors[] = t('Enter a name of at most 120 characters.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors[] = t('Enter a valid email address.');
            if ($phone === '' || mb_strlen($phone) > 32) $errors[] = t('Enter a phone number of at most 32 characters.');
            if (!$errors) {
                try {
                    User::updateProfile((int) $user['id'], $name, $email, $phone);
                    // Views read the session copy, so it is rewritten alongside the row.
                    $_SESSION['user'] = array_merge($user, compact('name', 'email', 'phone'));
                    flash('success', t('Profile updated.'));
                    redirect('index.php?action=profile');
                } catch (PDOException $error) {
                    // Same index as registration; here it means someone else holds the address.
                    if ($error->getCode() === '23000') $errors[] = t('That email address is already in use.');
                    else { log_error($error); $errors[] = t('Profile could not be updated.'); }
                }
            }
            // A rejected post re-renders with what was typed, not with the stored values.
            $user = array_merge($user, compact('name', 'email', 'phone'));
        }
        render('auth/profile', compact('user', 'errors'));
    }

    public function password(): void
    {
        $user = require_login();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $oldPassword = (string) ($_POST['old_password'] ?? '');
            $newPassword = (string) ($_POST['new_password'] ?? '');
            // The session never holds the hash, so the stored one is reread for comparison.
            $statement = Database::connection()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $statement->execute([$user['id']]);
            $hash = $statement->fetchColumn();
            // is_string comes first because fetchColumn() returns false when no row matched.
            if (!is_string($hash) || !password_verify($oldPassword, $hash)) $errors[] = t('Current password is incorrect.');
            if (strlen($newPassword) < 10) $errors[] = t('New password must be at least 10 characters long.');
            if (!$errors) {
                User::changePassword((int) $user['id'], $newPassword);
                flash('success', t('Password changed.'));
                redirect('index.php?action=password');
            }
        }
        render('auth/password', compact('errors'));
    }
}
