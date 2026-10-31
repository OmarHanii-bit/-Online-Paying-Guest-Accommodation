<?php // Interested seekers; ListingController::interests() passes $listing and $interests. ?>
<h1 class="h2"><?= e(t('Interested users')) ?></h1><p class="text-muted"><?= e($listing['title'] ?? '') ?></p>
<?php // the controller has already confirmed that the signed-in user owns this listing ?>
<?php if (!$interests): ?><p><?= e(t('No users have expressed interest yet.')) ?></p><?php else: ?>
<?php // $interests holds active accounts only, with the newest request first ?>
<div class="table-responsive"><table class="table"><thead><tr><th><?= e(t('Name')) ?></th><th><?= e(t('Email')) ?></th><th><?= e(t('Phone')) ?></th><th><?= e(t('Interested since')) ?></th></tr></thead><tbody><?php foreach ($interests as $interested): ?><tr><td><?= e($interested['name']) ?></td><td><a href="mailto:<?= e($interested['email']) ?>"><?= e($interested['email']) ?></a></td><td><a href="tel:<?= e($interested['phone']) ?>"><?= e($interested['phone']) ?></a></td><td><?= e($interested['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>
