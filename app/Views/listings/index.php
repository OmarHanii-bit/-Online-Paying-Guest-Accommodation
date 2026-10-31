<?php // Search results; ListingController::index() supplies $listings, $filters and $errors. ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h1 class="h2 mb-1"><?= e(t('Find accommodation')) ?></h1><p class="text-muted mb-0"><?= e(t('Search available paying-guest rooms near your preferred area.')) ?></p></div>
    <?php if (current_user()): ?><a class="btn btn-primary" href="<?= e(url('index.php?action=create')) ?>"><?= e(t('Post a room')) ?></a><?php endif; ?>
</div>
<?php // $errors here flags unusable filters, such as a price range with no currency ?>
<?php require dirname(__DIR__) . '/partials/errors.php'; ?>
<?php // a GET form keeps searches linkable; the hidden action routes it to the home action ?>
<form method="get" class="filter-card row g-3 mb-4">
    <input type="hidden" name="action" value="home">
<?php // each control is filled from $filters, which the controller has already normalised ?>
    <div class="col-md-4"><label class="form-label" for="area"><?= e(t('Area')) ?></label><input class="form-control" id="area" name="area" value="<?= e($filters['area']) ?>" placeholder="<?= e(t('City or neighborhood')) ?>"></div>
    <div class="col-md-2"><label class="form-label" for="room_type"><?= e(t('Room type')) ?></label><select class="form-select" id="room_type" name="room_type"><option value=""><?= e(t('Any')) ?></option><?php foreach (['private', 'shared', 'studio'] as $type): ?><option value="<?= e($type) ?>" <?= $filters['room_type'] === $type ? 'selected' : '' ?>><?= e(room_type_label($type)) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label" for="currency"><?= e(t('Currency')) ?></label><select class="form-select" id="currency" name="currency"><option value=""><?= e(t('Any')) ?></option><?php foreach (['EGP' => t('EGP — Egyptian pound'), 'EUR' => t('EUR — Euro'), 'USD' => t('USD — US dollar')] as $code => $label): ?><option value="<?= e($code) ?>" <?= $filters['currency'] === $code ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label" for="min_price"><?= e(t('Min price')) ?></label><input class="form-control" id="min_price" name="min_price" type="number" min="0" step="0.01" value="<?= e($filters['min_price']) ?>"></div>
    <div class="col-md-2"><label class="form-label" for="max_price"><?= e(t('Max price')) ?></label><input class="form-control" id="max_price" name="max_price" type="number" min="0" step="0.01" value="<?= e($filters['max_price']) ?>"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-dark w-100"><?= e(t('Search')) ?></button></div>
</form>
<?php // saving is a POST: it writes a row, so it carries the CSRF token like every other write ?>
<?php if (current_user()): ?>
<form method="post" action="<?= e(url('index.php?action=save-search')) ?>" class="save-search row g-2 mb-4">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
<?php // the five hidden fields replay exactly the filters currently on screen ?>
    <input type="hidden" name="area" value="<?= e($filters['area']) ?>"><input type="hidden" name="room_type" value="<?= e($filters['room_type']) ?>"><input type="hidden" name="currency" value="<?= e($filters['currency']) ?>"><input type="hidden" name="min_price" value="<?= e($filters['min_price']) ?>"><input type="hidden" name="max_price" value="<?= e($filters['max_price']) ?>">
    <div class="col-md-4"><label class="form-label" for="label"><?= e(t('Save this search')) ?></label><input class="form-control" id="label" name="label" maxlength="80" placeholder="<?= e(t('e.g. Maadi studios under 12,000 EGP')) ?>" required></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-dark w-100"><?= e(t('Save')) ?></button></div>
    <div class="col-12"><p class="small text-muted mb-0"><?= e(t('Reopen it any time from')) ?> <a href="<?= e(url('index.php?action=settings')) ?>"><?= e(t('Settings')) ?></a>.</p></div>
</form>
<?php endif; ?>
<?php if (!$listings): ?><p class="text-muted"><?= e(t('No available rooms matched those filters.')) ?></p><?php else: ?>
<?php // Listing::search() supplies available rooms of active owners, with their first photo ?>
<div class="row g-4">
<?php foreach ($listings as $listing): ?>
    <div class="col-md-6 col-lg-4"><article class="card h-100 shadow-sm">
        <?php if ($listing['photo']): ?><img class="card-img-top listing-photo" src="<?= e(url('uploads/' . rawurlencode($listing['photo']))) ?>" alt="<?= e(t('Accommodation photo')) ?>"><?php else: ?><div class="photo-placeholder"><?= e(t('Photo not provided')) ?></div><?php endif; ?>
        <div class="card-body d-flex flex-column"><div class="d-flex justify-content-between gap-2"><h2 class="h5"><?= e($listing['title']) ?></h2><strong><?= e(format_money($listing['price'], $listing['currency'])) ?></strong></div><p class="text-muted mb-1"><?= e($listing['area']) ?> · <?= e(room_type_label($listing['room_type'])) ?></p>
<?php // the card offers the map links; the partial takes the address it was given ?>
<?php $map_address = $listing['address']; require dirname(__DIR__) . '/partials/map-links.php'; ?>
<?php // community and demo scores are shown apart so sample data stays identifiable ?>
        <?php if ((int) $listing['listing_rating_count'] > 0): ?><p class="small mb-1"><?= e(t('Community: %1$s/5 listing · %2$s/5 owner (%3$s)', [number_format((float) $listing['listing_rating'], 1), number_format((float) $listing['owner_rating'], 1), (int) $listing['listing_rating_count']])) ?></p><?php endif; ?>
        <?php if ((int) $listing['demo_rating_count'] > 0): ?><p class="small text-muted mb-2"><?= e(t('Demo ratings: %1$s/5 listing · %2$s/5 owner (sample)', [number_format((float) $listing['demo_listing_rating'], 1), number_format((float) $listing['demo_owner_rating'], 1)])) ?></p><?php endif; ?>
        <p><?= e(mb_strimwidth($listing['description'], 0, 130, '…')) ?></p><a class="btn btn-outline-primary mt-auto" href="<?= e(url('index.php?action=show&id=' . (int) $listing['id'])) ?>"><?= e(t('View details')) ?></a></div>
    </article></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
