<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\Listing;
use App\Models\SavedSearch;
use RuntimeException;

// Every listing-facing action: search, detail, create/edit, delete, status, interests,
// ratings and saving a search, one method per route. Depends on App\Models\Listing,
// App\Models\SavedSearch, App\Core\Database and the require_login(), verify_csrf(), flash(),
// current_user() and render() helpers.
// Invariant: identity and ownership are proved before any mutation, and 404 is used where an
// id must stay unguessable while 403 marks a known-but-forbidden action; keep that split.

final class ListingController
{
    // Mirror the MySQL enum columns; a value absent from these lists is rejected as invalid.
    private const ROOM_TYPES = ['private', 'shared', 'studio'];
    private const CURRENCIES = ['EGP', 'EUR', 'USD'];

    public function index(): void
    {
        [$filters, $errors] = $this->filtersFromRequest($_GET);
        // Area reaches the query as a LIKE pattern, so a typed % or _ stays a wildcard.
        $listings = Listing::search($filters);
        render('listings/index', compact('listings', 'filters', 'errors'));
    }

    /**
     * POST only. The filter set is normalised by the same method the search page uses, so a
     * saved search cannot store values the form itself would have rejected. On success the
     * visitor lands back on the results they just saved; on failure the reason is a flash.
     */
    public function saveSearch(): void
    {
        $user = require_login();
        verify_csrf();
        [$filters, $errors] = $this->filtersFromRequest($_POST);

        $label = trim((string) ($_POST['label'] ?? ''));
        if ($label === '' || mb_strlen($label) > 80) {
            $errors[] = t('Name the search with at most 80 characters.');
        }
        if (!$errors && !SavedSearch::save((int) $user['id'], $label, $filters)) {
            $errors[] = t('That search could not be saved.');
        }

        if ($errors) {
            foreach ($errors as $error) {
                flash('error', $error);
            }
            redirect('index.php?action=settings');
        }

        flash('success', t('Search saved as "%1$s".', [$label]));
        redirect('index.php?' . http_build_query(['action' => 'home'] + $filters));
    }

    /**
     * Reads the five search controls from whichever superglobal the caller names and returns
     * the normalised filters with any complaint about them. Shared by index() and saveSearch()
     * so the two can never drift apart on what a valid filter is.
     */
    private function filtersFromRequest(array $source): array
    {
        $filters = [
            'area' => trim((string) ($source['area'] ?? '')),
            'room_type' => (string) ($source['room_type'] ?? ''),
            'min_price' => (string) ($source['min_price'] ?? ''),
            'max_price' => (string) ($source['max_price'] ?? ''),
            'currency' => (string) ($source['currency'] ?? ''),
        ];
        $errors = [];
        // '' means "any"; a bad room type is dropped quietly, a bad currency is reported.
        if (!in_array($filters['room_type'], ['', ...self::ROOM_TYPES], true)) $filters['room_type'] = '';
        if (!in_array($filters['currency'], ['', ...self::CURRENCIES], true)) {
            $filters['currency'] = '';
            $errors[] = t('Select a supported currency.');
        }
        foreach (['min_price', 'max_price'] as $field) {
            if ($filters[$field] !== '' && (!is_numeric($filters[$field]) || (float) $filters[$field] < 0)) $filters[$field] = '';
        }
        // Prices are held in three currencies, so a range without one would compare nonsense.
        if ($filters['currency'] === '' && ($filters['min_price'] !== '' || $filters['max_price'] !== '')) {
            $errors[] = t('Choose a currency to filter by price.');
        }
        return [$filters, $errors];
    }

    public function show(): void
    {
        $listing = Listing::find((int) ($_GET['id'] ?? 0));
        // A gone or unknown id must not fall through to the contact decision below.
        if (!$listing || $listing['status'] === 'removed') {
            http_response_code(404);
            exit(t('Accommodation not found.'));
        }
        $viewer = current_user();
        // NFR-06: owner phone and email stay hidden until the viewer holds an interest row.
        $canSeeContact = $viewer && ((int) $viewer['id'] === (int) $listing['owner_id']
            || $viewer['role'] === 'admin'
            || $this->hasInterest((int) $listing['id'], (int) $viewer['id']));
        // Null for a guest or the owner; the view prefills and relabels the rating form.
        $viewerRating = $viewer && (int) $viewer['id'] !== (int) $listing['owner_id']
            ? Listing::userRating((int) $listing['id'], (int) $viewer['id'])
            : null;
        render('listings/show', compact('listing', 'canSeeContact', 'viewerRating'));
    }

    public function rate(): void
    {
        $user = require_login();
        verify_csrf();
        $listingId = (int) ($_POST['id'] ?? 0);
        // Validated, not cast, so "4.5" or "eight" is refused instead of becoming 4 or 0.
        $listingScore = filter_var($_POST['listing_score'] ?? null, FILTER_VALIDATE_INT);
        $ownerScore = filter_var($_POST['owner_score'] ?? null, FILTER_VALIDATE_INT);
        $listing = Listing::find($listingId);
        if (!$listing || $listing['status'] === 'removed') {
            http_response_code(404);
            exit(t('Accommodation not found.'));
        }
        if ((int) $listing['owner_id'] === (int) $user['id']) {
            // Owners cannot lift their own averages; the exit means no row is ever written.
            http_response_code(403);
            exit(t('You cannot rate your own listing.'));
        }
        if ($listingScore === false || $ownerScore === false
            || $listingScore < 1 || $listingScore > 5
            || $ownerScore < 1 || $ownerScore > 5) {
            // Out of range sends the visitor back with a flash rather than failing the request.
            flash('error', t('Choose a rating from 1 to 5 stars for both the listing and owner.'));
            redirect('index.php?action=show&id=' . $listingId);
        }
        // Upsert on UNIQUE(listing_id, user_id), so rating twice replaces the earlier scores.
        Listing::saveRating($listingId, (int) $user['id'], $listingScore, $ownerScore);
        flash('success', t('Your ratings have been saved.'));
        redirect('index.php?action=show&id=' . $listingId);
    }

    private function hasInterest(int $listingId, int $userId): bool
    {
        // EXISTS-style probe: fetchColumn() is false when the pair has no interest row.
        $statement = Database::connection()->prepare('SELECT 1 FROM interests WHERE listing_id = ? AND user_id = ?');
        $statement->execute([$listingId, $userId]);
        return (bool) $statement->fetchColumn();
    }

    public function create(): void
    {
        $user = require_login();
        $this->form(null, $user);
    }

    public function edit(): void
    {
        $user = require_login();
        $listing = Listing::find((int) ($_GET['id'] ?? 0));
        // Someone else's listing reads as "not found"; a 403 would confirm the id exists.
        if (!$listing || !Listing::ownedBy((int) $listing['id'], (int) $user['id'])) {
            http_response_code(404);
            exit(t('Accommodation not found.'));
        }
        $this->form($listing, $user);
    }

    private function form(?array $listing, array $user): void
    {
        // Shared by create and edit; $listing is null for a brand new accommodation.
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $data = $this->validatedData();
            $errors = $data['errors'];
            if (!$errors) {
                // Saved before writing: the create branch reassigns $listing below.
                $isNew = $listing === null;
                try {
                    // Create inserts and keeps the new id; update rewrites the existing row.
                    if ($listing) Listing::update((int) $listing['id'], $data['values']);
                    else $listing = ['id' => Listing::create((int) $user['id'], $data['values'])];
                    $this->savePhotos((int) $listing['id']);
                    flash('success', $isNew ? t('Accommodation created.') : t('Accommodation saved.'));
                    redirect('index.php?action=show&id=' . (int) $listing['id']);
                } catch (RuntimeException $error) {
                    if ($isNew) {
                        // The row may exist without its photos, so undo the half-saved ad.
                        $this->removeFailedNewListing($listing);
                        // Cleared so the form re-renders as a create, not an edit.
                        $listing = null;
                    }
                    $errors[] = $error->getMessage();
                } catch (\Throwable $error) {
                    log_error($error);
                    if ($isNew) {
                        // Same rollback as above; the real cause stays in the error log.
                        $this->removeFailedNewListing($listing);
                        $listing = null;
                    }
                    $errors[] = t('Accommodation could not be saved.');
                }
            }
        }
        // A redirect above exits, so this is only reached for a GET or a rejected post.
        render('listings/form', compact('listing', 'errors'));
    }

    private function removeFailedNewListing(?array $listing): void
    {
        // No id means no insert reached the database, so there is nothing to undo.
        if (!isset($listing['id'])) return;
        try {
            Listing::delete((int) $listing['id']);
        } catch (\Throwable $error) {
            // A failed cleanup is logged only; it must not mask the error being reported.
            log_error($error);
        }
    }

    private function validatedData(): array
    {
        $values = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'price' => trim((string) ($_POST['price'] ?? '')),
            'currency' => (string) ($_POST['currency'] ?? ''),
            'area' => trim((string) ($_POST['area'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'room_type' => (string) ($_POST['room_type'] ?? ''),
        ];
        $errors = [];
        // Caps track the VARCHAR widths; the description limit is policy, not the TEXT size.
        if ($values['title'] === '' || mb_strlen($values['title']) > 160) $errors[] = t('Title is required (maximum 160 characters).');
        if ($values['description'] === '' || mb_strlen($values['description']) > 10000) $errors[] = t('Description is required (maximum 10,000 characters).');
        // 99999999.99 is the ceiling of the DECIMAL(10,2) column.
        if (!is_numeric($values['price']) || (float) $values['price'] <= 0 || (float) $values['price'] > 99999999) $errors[] = t('Enter a valid positive price.');
        if (!in_array($values['currency'], self::CURRENCIES, true)) $errors[] = t('Select a valid currency.');
        if ($values['area'] === '' || mb_strlen($values['area']) > 120) $errors[] = t('Area is required (maximum 120 characters).');
        if ($values['address'] === '' || mb_strlen($values['address']) > 255) $errors[] = t('Address is required (maximum 255 characters).');
        if (!in_array($values['room_type'], self::ROOM_TYPES, true)) $errors[] = t('Select a valid room type.');
        return compact('values', 'errors');
    }

    private function savePhotos(int $listingId): void
    {
        // Photos are optional; a save that attaches none leaves the stored ones alone.
        if (!isset($_FILES['photos']) || !is_array($_FILES['photos']['name'])) return;
        // The five-photo cap counts what is already filed, not just this submission.
        $existing = Database::connection()->prepare('SELECT COUNT(*) FROM listing_photos WHERE listing_id = ?');
        $existing->execute([$listingId]);
        $count = (int) $existing->fetchColumn();
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        // The type is read from the bytes, so a forged browser MIME header does not count.
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $directory = dirname(__DIR__, 2) . '/public/uploads';
        // The trailing is_dir covers another request creating the folder in between.
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException(t('Photo storage is unavailable.'));
        }
        foreach ($_FILES['photos']['tmp_name'] as $index => $temporaryPath) {
            $error = $_FILES['photos']['error'][$index] ?? UPLOAD_ERR_NO_FILE;
            // An untouched file input arrives as UPLOAD_ERR_NO_FILE, one entry per empty slot.
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            // is_uploaded_file() rejects a tmp_name chosen by the client instead of by PHP.
            if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($temporaryPath)) throw new RuntimeException(t('A photo could not be uploaded.'));
            if ((int) ($_FILES['photos']['size'][$index] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException(t('Each photo must be 5 MB or smaller.'));
            $mime = $finfo->file($temporaryPath);
            if (!isset($allowed[$mime])) throw new RuntimeException(t('Photos must be JPG, PNG, or WebP images.'));
            if (++$count > 5) throw new RuntimeException(t('A listing can have no more than five photos.'));
            // Random names resist guessing and collisions; captions stay out of the URL.
            $fileName = bin2hex(random_bytes(20)) . '.' . $allowed[$mime];
            $destination = $directory . '/' . $fileName;
            if (!move_uploaded_file($temporaryPath, $destination)) throw new RuntimeException(t('A photo could not be stored.'));
            try {
                Listing::addPhoto($listingId, $fileName);
            } catch (\Throwable $error) {
                // With no row nothing references the file, so it goes before rethrowing.
                if (is_file($destination) && !unlink($destination)) {
                    error_log('Unable to remove unreferenced listing photo: ' . $destination);
                }
                // form() turns this into a flash; photos saved earlier in the run stay attached.
                throw $error;
            }
        }
    }

    public function delete(): void
    {
        $user = require_login();
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        // Admins pass here as well, unlike updateStatus(), which is strictly owner-only.
        if (!Listing::ownedBy($id, (int) $user['id']) && $user['role'] !== 'admin') {
            http_response_code(403);
            exit(t('You are not authorized to remove this accommodation.'));
        }
        // The photo rows follow through the cascade; delete() unlinks the files themselves.
        Listing::delete($id);
        flash('success', t('Accommodation removed.'));
        redirect('index.php?action=my-listings');
    }

    public function updateStatus(): void
    {
        $user = require_login();
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        // 'removed' is deliberately absent: an owner cannot retire a listing by setting a status.
        if (!in_array($status, ['available', 'reserved', 'rented'], true)) {
            http_response_code(400);
            exit(t('Select a valid listing status.'));
        }
        // 403, not 404: this action is posted from the owner's own list, so the id is not secret.
        if (!Listing::ownedBy($id, (int) $user['id'])) {
            http_response_code(403);
            exit(t('You are not authorized to change this listing status.'));
        }
        // The statement re-tests owner_id, so the guard and the write cannot drift apart.
        Listing::updateStatus($id, (int) $user['id'], $status);
        flash('success', t('Listing status updated.'));
        redirect('index.php?action=my-listings');
    }

    public function myListings(): void
    {
        $user = require_login();
        // Every status the owner holds, plus the interest count each listing has attracted.
        $listings = Listing::ownerListings((int) $user['id']);
        render('listings/mine', compact('listings'));
    }

    public function interest(): void
    {
        $user = require_login();
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            // INSERT IGNORE on UNIQUE(listing_id, user_id) makes a replay a no-op.
            Listing::addInterest($id, (int) $user['id']);
            flash('success', t('Your interest has been recorded. Owner contact details are now available.'));
        } catch (RuntimeException $error) {
            // Raised by the model when the listing is not available or its owner is blocked.
            flash('error', $error->getMessage());
        }
        // Either way the visitor returns to the listing, now with or without contact details.
        redirect('index.php?action=show&id=' . $id);
    }

    public function interests(): void
    {
        $user = require_login();
        $id = (int) ($_GET['id'] ?? 0);
        // This page exposes other people's contact details, so only its owner may read it.
        if (!Listing::ownedBy($id, (int) $user['id'])) {
            http_response_code(403);
            exit(t('You are not authorized to view these interests.'));
        }
        $listing = Listing::find($id);
        // The query filters on owner_id again, so a swapped listing id yields nothing.
        $interests = Listing::interestsForOwner($id, (int) $user['id']);
        render('listings/interests', compact('listing', 'interests'));
    }
}
