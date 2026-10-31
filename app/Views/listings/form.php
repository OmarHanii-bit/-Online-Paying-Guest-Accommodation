<?php // Accommodation create/edit form; ListingController::create() and ::edit() render it. ?>
<h1 class="h2 mb-4"><?= e($listing ? t('Edit accommodation') : t('Post accommodation')) ?></h1>
<?php require dirname(__DIR__) . '/partials/errors.php'; ?>
<?php // no action attribute: the page posts back here, and multipart carries the photos ?>
<form method="post" enctype="multipart/form-data" class="form-card">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
<?php // $_POST is tried before $listing so a rejected save redisplays what the owner typed ?>
    <div class="mb-3"><label class="form-label" for="title"><?= e(t('Title')) ?></label><input class="form-control" id="title" name="title" maxlength="160" required value="<?= e($_POST['title'] ?? $listing['title'] ?? '') ?>"></div>
    <div class="mb-3"><label class="form-label" for="description"><?= e(t('Description')) ?></label><textarea class="form-control" id="description" name="description" rows="5" maxlength="10000" required><?= e($_POST['description'] ?? $listing['description'] ?? '') ?></textarea></div>
    <div class="row"><div class="mb-3 col-md-3"><label class="form-label" for="price"><?= e(t('Price')) ?></label><input class="form-control" id="price" name="price" type="number" min="0.01" max="99999999" step="0.01" required value="<?= e($_POST['price'] ?? $listing['price'] ?? '') ?>"></div>
    <div class="mb-3 col-md-3"><label class="form-label" for="currency"><?= e(t('Currency')) ?></label><?php $selectedCurrency = $_POST['currency'] ?? $listing['currency'] ?? 'EGP'; ?><select class="form-select" id="currency" name="currency" required><?php foreach (['EGP' => t('EGP — Egyptian pound'), 'EUR' => t('EUR — Euro'), 'USD' => t('USD — US dollar')] as $code => $label): ?><option value="<?= e($code) ?>" <?= $selectedCurrency === $code ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3 col-md-3"><label class="form-label" for="area"><?= e(t('Area')) ?></label><input class="form-control" id="area" name="area" maxlength="120" required value="<?= e($_POST['area'] ?? $listing['area'] ?? '') ?>"></div>
    <div class="mb-3 col-md-3"><label class="form-label" for="room_type"><?= e(t('Room type')) ?></label><?php $selectedType = $_POST['room_type'] ?? $listing['room_type'] ?? ''; ?><select class="form-select" id="room_type" name="room_type" required><option value=""><?= e(t('Choose…')) ?></option><?php foreach (['private', 'shared', 'studio'] as $type): ?><option value="<?= e($type) ?>" <?= $selectedType === $type ? 'selected' : '' ?>><?= e(room_type_label($type)) ?></option><?php endforeach; ?></select></div></div>
    <div class="mb-3"><label class="form-label" for="address"><?= e(t('Address')) ?></label><input class="form-control" id="address" name="address" maxlength="255" required value="<?= e($_POST['address'] ?? $listing['address'] ?? '') ?>"></div>
    <div class="mb-3"><label class="form-label" for="photos"><?= e(t('Photos (JPG, PNG, WebP; up to 5 total, 5 MB each)')) ?></label><input class="form-control" id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple></div>
<?php // $listing is null when creating, so stored photos are previewed only while editing ?>
    <?php if ($listing && $listing['photos']): ?><p><?= e(t('Current photos:')) ?></p><div class="d-flex flex-wrap gap-2 mb-3"><?php foreach ($listing['photos'] as $photo): ?><img class="thumbnail" src="<?= e(url('uploads/' . rawurlencode($photo['file_name']))) ?>" alt="<?= e(t('Current accommodation photo')) ?>"><?php endforeach; ?></div><?php endif; ?>
    <button class="btn btn-primary"><?= e(t('Save accommodation')) ?></button>
</form>
