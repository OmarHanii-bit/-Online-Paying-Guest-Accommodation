<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Listing;
use App\Models\Preference;
use App\Models\SavedSearch;

/**
 * Page Controller for the Settings screen: one Page Controller per screen, as the rest of the
 * app does. Depends on Preference and SavedSearch for persistence and on the require_login(),
 * verify_csrf(), flash(), redirect() and render() helpers.
 */
final class SettingsController
{
    public function index(): void
    {
        $user = require_login();
        $userId = (int) $user['id'];

        // The inbox card counts interest rows against this owner's listings, which is the only
        // real traffic the prototype has; there is no message table to read.
        $pending = 0;
        foreach (Listing::ownerListings($userId) as $listing) {
            $pending += (int) $listing['interest_count'];
        }

        render('settings/index', [
            'user' => $user,
            'preferences' => Preference::forUser($userId),
            'savedSearches' => SavedSearch::forUser($userId),
            'pendingInterests' => $pending,
            'errors' => [],
        ]);
    }

    public function update(): void
    {
        $user = require_login();
        verify_csrf();

        $theme = (string) ($_POST['theme'] ?? '');
        if (!in_array($theme, Preference::THEMES, true)) {
            flash('error', t('Choose either the light or the dark appearance.'));
            redirect('index.php?action=settings');
        }

        $preferences = ['theme' => $theme];
        foreach (Preference::FLAGS as $flag) {
            $preferences[$flag] = isset($_POST[$flag]) ? 1 : 0;
        }
        Preference::save((int) $user['id'], $preferences);

        flash('success', t('Settings saved.'));
        redirect('index.php?action=settings');
    }

    /**
     * POST only, and the row is deleted by id *and* owner, so a guessed id from another account
     * removes nothing. The statement in SavedSearch::delete() repeats that second condition.
     */
    public function removeSavedSearch(): void
    {
        $user = require_login();
        verify_csrf();
        SavedSearch::delete((int) ($_POST['id'] ?? 0), (int) $user['id']);
        flash('success', t('Saved search removed.'));
        redirect('index.php?action=settings');
    }
}
