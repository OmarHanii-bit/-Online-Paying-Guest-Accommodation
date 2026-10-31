<?php // Listing moderation table; AdminController::listings() supplies $listings. ?>
<?php // Every label a visitor reads here is looked up with t(); the key is the English source text. ?>
<h1 class="h2 mb-4"><?= e(t('Review listings')) ?></h1>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th><?= e(t('Title')) ?></th><th><?= e(t('Owner')) ?></th><th><?= e(t('Area')) ?></th><th><?= e(t('Price')) ?></th><th><?= e(t('Status')) ?></th><th><?= e(t('Action')) ?></th></tr></thead><tbody>
<?php // Listing::allForAdmin() returns every row newest first, whatever its status ?>
<?php // Remove posts to admin-remove-listing; data-confirm makes app.js ask before submitting ?>
<?php foreach ($listings as $listing): ?><tr><td><a href="<?= e(url('index.php?action=show&id=' . (int) $listing['id'])) ?>"><?= e($listing['title']) ?></a></td><td><?= e($listing['owner_name']) ?></td><td><?= e($listing['area']) ?></td><td><?= e(format_money($listing['price'], $listing['currency'])) ?></td><td><?= e(status_label($listing['status'])) ?></td><td><form method="post" action="<?= e(url('index.php?action=admin-remove-listing')) ?>" data-confirm="<?= e(t('Permanently remove this listing?')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $listing['id'] ?>"><button class="btn btn-sm btn-outline-danger"><?= e(t('Remove')) ?></button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
