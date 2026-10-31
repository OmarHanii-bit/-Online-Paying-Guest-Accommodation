<?php // Listing detail page; ListingController::show() supplies $listing and the access flags. ?>
<a href="<?= e(url('index.php')) ?>" class="text-decoration-none">&larr; <?= e(t('Back to search')) ?></a>
<article class="mt-3">
    <div class="d-flex flex-wrap justify-content-between gap-3"><div><h1 class="h2"><?= e($listing['title']) ?></h1><p class="text-muted"><?= e($listing['area']) ?> · <?= e(room_type_label($listing['room_type'])) ?></p></div><div class="h4"><?= e(format_money($listing['price'], $listing['currency'])) ?></div></div>
<?php // photos are optional and each file name is url-encoded for the uploads path ?>
    <?php if ($listing['photos']): ?><div class="row g-3 mb-4"><?php foreach ($listing['photos'] as $photo): ?><div class="col-sm-6 col-lg-4"><img class="img-fluid rounded listing-detail-photo" src="<?= e(url('uploads/' . rawurlencode($photo['file_name']))) ?>" alt="<?= e(t('Accommodation photo')) ?>"></div><?php endforeach; ?></div><?php endif; ?>
    <p class="listing-description"><?= nl2br(e($listing['description'])) ?></p>
    <p class="mb-1"><strong><?= e(t('Address:')) ?></strong> <?= e($listing['address']) ?></p>
<?php $map_address = $listing['address']; require dirname(__DIR__) . '/partials/map-links.php'; ?>
    <p><strong><?= e(t('Status:')) ?></strong> <?= e(status_label($listing['status'])) ?></p>
    <section class="contact-card mb-4" aria-labelledby="ratings-heading">
        <h2 class="h5" id="ratings-heading"><?= e(t('Ratings')) ?></h2>
        <p class="small text-muted"><?= e(t('Community ratings are user-submitted and do not verify a rental. Demo scores are sample data and are shown separately.')) ?></p>
<?php // $listing['ratings'] splits real scores from the seeded ones using the is_demo flag ?>
        <?php if ((int) $listing['ratings']['listing_rating_count'] > 0): ?>
            <p class="mb-1"><?= e(t('Community — accommodation:')) ?> <strong><?= e(number_format((float) $listing['ratings']['listing_rating'], 1)) ?>/5</strong>
                · <?= e(t('owner:')) ?> <strong><?= e(number_format((float) $listing['ratings']['owner_rating'], 1)) ?>/5</strong>
                (<?= e((int) $listing['ratings']['listing_rating_count'] === 1 ? t('%1$s rating', [(int) $listing['ratings']['listing_rating_count']]) : t('%1$s ratings', [(int) $listing['ratings']['listing_rating_count']])) ?>)</p>
        <?php else: ?><p class="mb-1"><?= e(t('No community ratings yet.')) ?></p><?php endif; ?>
        <?php if ((int) $listing['ratings']['demo_rating_count'] > 0): ?>
            <p class="mb-0"><?= e(t('Demo sample — accommodation:')) ?> <strong><?= e(number_format((float) $listing['ratings']['demo_listing_rating'], 1)) ?>/5</strong>
                · <?= e(t('owner:')) ?> <strong><?= e(number_format((float) $listing['ratings']['demo_owner_rating'], 1)) ?>/5</strong>
                (<?= e(t('%1$s sample ratings', [(int) $listing['ratings']['demo_rating_count']])) ?>)</p>
        <?php endif; ?>
    </section>
<?php // the rating form is offered only to a signed-in visitor who is not the owner ?>
    <?php if (current_user() && (int) current_user()['id'] !== (int) $listing['owner_id']): ?>
        <form method="post" action="<?= e(url('index.php?action=rate')) ?>" class="form-card mb-4">
<?php // $viewerRating is the visitor's stored row, so a second visit updates those scores ?>
            <h2 class="h5"><?= e($viewerRating ? t('Update your ratings') : t('Rate this accommodation and owner')) ?></h2>
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $listing['id'] ?>">
            <div class="mb-3"><label class="form-label" for="listing_score"><?= e(t('Accommodation (1–5 stars)')) ?></label>
                <select class="form-select" id="listing_score" name="listing_score" required><?php for ($score = 1; $score <= 5; $score++): ?><option value="<?= $score ?>" <?= (int) ($viewerRating['listing_score'] ?? 0) === $score ? 'selected' : '' ?>><?= e($score === 1 ? t('%1$s star', [$score]) : t('%1$s stars', [$score])) ?></option><?php endfor; ?></select>
            </div>
            <div class="mb-3"><label class="form-label" for="owner_score"><?= e(t('Owner (1–5 stars)')) ?></label>
                <select class="form-select" id="owner_score" name="owner_score" required><?php for ($score = 1; $score <= 5; $score++): ?><option value="<?= $score ?>" <?= (int) ($viewerRating['owner_score'] ?? 0) === $score ? 'selected' : '' ?>><?= e($score === 1 ? t('%1$s star', [$score]) : t('%1$s stars', [$score])) ?></option><?php endfor; ?></select>
            </div>
            <button class="btn btn-outline-primary"><?= e($viewerRating ? t('Update ratings') : t('Submit ratings')) ?></button>
        </form>
    <?php elseif (!current_user()): ?><p><a href="<?= e(url('index.php?action=login')) ?>"><?= e(t('Log in')) ?></a> <?= e(t('to rate the accommodation and owner.')) ?></p><?php endif; ?>
<?php // $canSeeContact is the server-side NFR-06 test: an interest row, the owner, or an admin ?>
    <?php if ($canSeeContact): ?><section class="contact-card"><h2 class="h5"><?= e(t('Owner contact')) ?></h2><p class="mb-1"><?= e($listing['owner_name']) ?></p><p class="mb-1"><a href="mailto:<?= e($listing['owner_email']) ?>"><?= e($listing['owner_email']) ?></a></p><p class="mb-0"><a href="tel:<?= e($listing['owner_phone']) ?>"><?= e($listing['owner_phone']) ?></a></p></section>
<?php // otherwise an available listing asks a non-owner to post interest before contacting ?>
    <?php elseif (current_user() && (int) current_user()['id'] !== (int) $listing['owner_id'] && $listing['status'] === 'available'): ?><form method="post" action="<?= e(url('index.php?action=interest')) ?>" class="my-3"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $listing['id'] ?>"><button class="btn btn-primary"><?= e(t('I’m interested')) ?></button></form>
    <?php elseif (!current_user()): ?><p><a href="<?= e(url('index.php?action=login')) ?>"><?= e(t('Log in')) ?></a> <?= e(t('to express interest and view owner contact information.')) ?></p><?php endif; ?>
</article>
