<?php // Owner's own listings; ListingController::myListings() supplies $listings. ?>
<div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h2 mb-0"><?= e(t('My listings')) ?></h1><a class="btn btn-primary" href="<?= e(url('index.php?action=create')) ?>"><?= e(t('Post accommodation')) ?></a></div>
<?php if (!$listings): ?><p class="text-muted"><?= e(t('You have not posted any accommodation yet.')) ?></p><?php else: ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th><?= e(t('Title')) ?></th><th><?= e(t('Area')) ?></th><th><?= e(t('Price')) ?></th><th><?= e(t('Status')) ?></th><th><?= e(t('Interests')) ?></th><th><?= e(t('Actions')) ?></th></tr></thead><tbody>
<?php // every status is listed, newest first, with the interest count for each row ?>
<?php foreach ($listings as $listing): ?><tr><td><?= e($listing['title']) ?></td><td><?= e($listing['area']) ?></td><td><?= e(format_money($listing['price'], $listing['currency'])) ?></td><td>
<?php // status is saved by a per-row POST form; the controller re-checks that the user owns it ?>
<form method="post" action="<?= e(url('index.php?action=update-status')) ?>" class="d-flex gap-2">
<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $listing['id'] ?>">
<label class="visually-hidden" for="status-<?= (int) $listing['id'] ?>"><?= e(t('Status for %1$s', [$listing['title']])) ?></label>
<select class="form-select form-select-sm" id="status-<?= (int) $listing['id'] ?>" name="status"><?php foreach (['available' => t('Available'), 'reserved' => t('Reserved'), 'rented' => t('Rented')] as $value => $label): ?><option value="<?= e($value) ?>" <?= $listing['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
<button class="btn btn-sm btn-outline-primary"><?= e(t('Update')) ?></button>
</form></td><td><a href="<?= e(url('index.php?action=interests&id=' . (int) $listing['id'])) ?>"><?= e(t('%1$s users', [(int) $listing['interest_count']])) ?></a></td><td class="d-flex flex-wrap gap-2">
<a class="btn btn-sm btn-outline-primary" href="<?= e(url('index.php?action=edit&id=' . (int) $listing['id'])) ?>"><?= e(t('Edit')) ?></a>
<?php // deleting drops the row, its interests and ratings, and its stored photo files ?>
<form method="post" action="<?= e(url('index.php?action=delete-listing')) ?>" data-confirm="<?= e(t('Permanently delete this listing and its interests?')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $listing['id'] ?>"><button class="btn btn-sm btn-outline-danger"><?= e(t('Delete')) ?></button></form>
</td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>
