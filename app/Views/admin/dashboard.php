<?php // Admin landing page; AdminController::dashboard() supplies $counts. ?>
<?php // Every label a visitor reads here is looked up with t(); the key is the English source text. ?>
<h1 class="h2 mb-4"><?= e(t('Administration')) ?></h1>
<?php // the keys looped here are the ones Listing::adminCounts() returns ?>
<div class="row g-3 mb-4"><?php foreach (['users' => t('Users'), 'listings' => t('Listings'), 'interests' => t('Interests')] as $key => $label): ?><div class="col-md-4"><div class="stat-card"><div class="text-muted"><?= e($label) ?></div><div class="display-6"><?= (int) $counts[$key] ?></div></div></div><?php endforeach; ?></div>
<a class="btn btn-outline-primary me-2" href="<?= e(url('index.php?action=admin-users')) ?>"><?= e(t('Manage users')) ?></a><a class="btn btn-outline-primary" href="<?= e(url('index.php?action=admin-listings')) ?>"><?= e(t('Review listings')) ?></a>
