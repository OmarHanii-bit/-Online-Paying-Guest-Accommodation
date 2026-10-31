<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\Listing;

// Admin back office: one Page Controller method per admin action in the route table.
// Depends on App\Models\Listing for counts, deletes and moderation and on App\Core\Database
// for the direct user query; require_admin(), verify_csrf(), flash(), redirect() and render()
// come from app/Core/helpers.php.
// Invariant: each method opens with require_admin() and each write also calls verify_csrf()
// before any database statement runs; dropping either turns the action into an open endpoint.

final class AdminController
{
    public function dashboard(): void
    {
        require_admin();
        $counts = Listing::adminCounts();
        render('admin/dashboard', compact('counts'));
    }

    public function users(): void
    {
        require_admin();
        // No WHERE clause: blocked accounts must stay listed so they can be unblocked again.
        $users = Database::connection()->query('SELECT id, name, email, phone, role, status, created_at FROM users ORDER BY created_at DESC')->fetchAll();
        render('admin/users', compact('users'));
    }

    public function userAction(): void
    {
        $admin = require_admin();
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $operation = (string) ($_POST['operation'] ?? '');
        if ($id === (int) $admin['id']) {
            // An admin cannot block or delete their own account; that would lock the back office.
            flash('error', t('You cannot change your own administrator account here.'));
            redirect('index.php?action=admin-users');
        }
        if ($operation === 'delete') {
            // Deleting the user cascades to their listings, photos, interests and ratings.
            Listing::deleteUser($id);
        } elseif (in_array($operation, ['block', 'unblock'], true)) {
            // Blocked owners drop out of search - Listing::search() requires u.status = 'active'.
            $status = $operation === 'block' ? 'blocked' : 'active';
            $statement = Database::connection()->prepare('UPDATE users SET status = ? WHERE id = ?');
            $statement->execute([$status, $id]);
        } else {
            // Unknown operation: nothing has been written, so there is no flash worth showing.
            http_response_code(400);
            exit(t('Invalid user operation.'));
        }
        flash('success', t('User moderation updated.'));
        redirect('index.php?action=admin-users');
    }

    public function listings(): void
    {
        require_admin();
        // Unfiltered: admins see every status, unlike the public available-only search query.
        $listings = Listing::allForAdmin();
        render('admin/listings', compact('listings'));
    }

    public function removeListing(): void
    {
        require_admin();
        verify_csrf();
        // No ownership check by design, and delete() unlinks the photo files as well as the rows.
        Listing::delete((int) ($_POST['id'] ?? 0));
        flash('success', t('Listing removed.'));
        redirect('index.php?action=admin-listings');
    }
}
