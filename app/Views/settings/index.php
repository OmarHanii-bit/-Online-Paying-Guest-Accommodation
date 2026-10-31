<?php // Settings screen; SettingsController::index() supplies $user, $preferences, $savedSearches and $pendingInterests. ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h1 class="h2 mb-1"><?= e(t('Settings')) ?></h1><p class="text-muted mb-0"><?= e(t('Appearance, notifications and the searches you saved for %1$s.', [$user['name']])) ?></p></div>
    <a class="btn btn-outline-primary" href="<?= e(url('index.php?action=profile')) ?>"><?= e(t('Account details')) ?></a>
</div>
<nav class="settings-menu mb-4" aria-label="<?= e(t('Settings sections')) ?>">
    <?php foreach ([
        'appearance' => t('Appearance'),
        'language' => t('Language'),
        'notifications' => t('Notifications'),
        'saved-searches' => t('Saved searches'),
        'inbox' => t('Inbox'),
        'plan' => t('Plan'),
    ] as $section => $label): ?>
        <a class="btn btn-sm btn-outline-secondary" href="#<?= e($section) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
<?php require dirname(__DIR__) . '/partials/errors.php'; ?>
<div class="row g-4">
    <div class="col-lg-6">
        <form method="post" action="<?= e(url('index.php?action=settings-update')) ?>" class="filter-card">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <h2 class="h5 mb-3" id="appearance"><?= e(t('Appearance')) ?></h2>
            <div class="d-flex gap-3 mb-3">
                <?php foreach (['light' => t('Light'), 'dark' => t('Dark')] as $value => $label): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="theme" id="theme-<?= e($value) ?>" value="<?= e($value) ?>" <?= $preferences['theme'] === $value ? 'checked' : '' ?>>
                        <label class="form-check-label" for="theme-<?= e($value) ?>"><?= e($label) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="small text-muted"><?= e(t('The choice is stored per account and applies to every page as soon as it is saved, on this device and any other.')) ?></p>
            <h2 class="h5 mt-4 mb-3" id="notifications"><?= e(t('Notifications')) ?></h2>
            <?php // Each switch names a real event in this app; delivery by mail or push is not built. ?>
            <?php foreach ([
                'notify_interest' => t('Someone expresses interest in one of my listings'),
                'notify_rating' => t('Someone rates my listing or my host score'),
                'notify_new_listings' => t('A room new to the market matches one of my saved searches'),
            ] as $flag => $label): ?>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="<?= e($flag) ?>" name="<?= e($flag) ?>" value="1" <?= (int) $preferences[$flag] === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="<?= e($flag) ?>"><?= e($label) ?></label>
                </div>
            <?php endforeach; ?>
            <p class="small text-muted mb-3"><?= e(t('This prototype records what you want to hear about; it does not send anything yet, because no mail server is configured.')) ?></p>
            <button class="btn btn-primary" type="submit"><?= e(t('Save settings')) ?></button>
        </form>
    </div>
    <div class="col-lg-6">
        <div class="filter-card mb-4">
            <h2 class="h5 mb-3" id="saved-searches"><?= e(t('Saved searches')) ?></h2>
            <?php if (!$savedSearches): ?>
                <p class="text-muted mb-0"><?= e(t('Nothing saved yet. Set filters on the search page, then choose')) ?> <em><?= e(t('Save this search')) ?></em>.</p>
            <?php else: ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($savedSearches as $saved): ?>
                        <?php // Only the controls that carry a value go into the link, so opening it reproduces the original search ?>
                        <?php $query = array_filter([
                            'action' => 'home',
                            'area' => $saved['area'],
                            'room_type' => $saved['room_type'],
                            'currency' => $saved['currency'],
                            'min_price' => (string) $saved['min_price'],
                            'max_price' => (string) $saved['max_price'],
                        ], static fn (string $value): bool => $value !== ''); ?>
                        <?php // A range needs both ends, a ceiling needs only its cap, and either one needs a currency to be meaningful ?>
                        <?php $hasRange = $saved['currency'] !== '' && ($saved['min_price'] !== null || $saved['max_price'] !== null); ?>
                        <?php
                        if (!$hasRange) {
                            $priceNote = '';
                        } elseif ($saved['min_price'] === null) {
                            $priceNote = t('up to %1$s', [format_money($saved['max_price'], $saved['currency'])]);
                        } elseif ($saved['max_price'] === null) {
                            $priceNote = t('from %1$s', [format_money($saved['min_price'], $saved['currency'])]);
                        } else {
                            $priceNote = t('%1$s – %2$s', [format_money($saved['min_price'], $saved['currency']), format_money($saved['max_price'], $saved['currency'])]);
                        }
                        ?>
                        <li class="d-flex justify-content-between align-items-center gap-2 border-bottom py-2">
                            <div>
                                <a class="fw-semibold" href="<?= e(url('index.php?' . http_build_query($query))) ?>"><?= e($saved['label']) ?></a>
                                <div class="small text-muted"><?= e($saved['area'] !== '' ? $saved['area'] : t('Any area')) ?> · <?= e($saved['room_type'] !== '' ? room_type_label($saved['room_type']) : t('Any type')) ?><?= $priceNote !== '' ? ' · ' . e($priceNote) : '' ?></div>
                            </div>
                            <form method="post" action="<?= e(url('index.php?action=remove-saved-search')) ?>" class="m-0">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $saved['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit"><?= e(t('Remove')) ?></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div class="filter-card mb-4">
            <h2 class="h5 mb-3" id="inbox"><?= e(t('Inbox')) ?></h2>
            <p class="mb-2"><?= e((int) $pendingInterests === 1 ? t('One interest is waiting on your listings.') : t('%1$s interests are waiting on your listings.', [(int) $pendingInterests])) ?></p>
            <a class="btn btn-outline-primary btn-sm" href="<?= e(url('index.php?action=interests')) ?>"><?= e(t('View interests')) ?></a>
            <p class="small text-muted mt-3 mb-0"><?= e(t('Private messaging is not part of this prototype, so the inbox is the list of people who asked to contact you.')) ?></p>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="filter-card mb-4" id="language">
            <h2 class="h5 mb-3"><?= e(t('Language')) ?></h2>
            <?php // The same POST the navbar form sends, so the card and the picker cannot drift apart. ?>
            <form method="post" action="<?= e(url('index.php?action=language')) ?>" class="d-flex flex-wrap gap-2 align-items-end">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="next" value="<?= e(request_uri()) ?>">
                <div class="flex-grow-1">
                    <label class="form-label small text-muted" for="settingsLanguage"><?= e(t('Interface language')) ?></label>
                    <select class="form-select" name="language" id="settingsLanguage">
                        <?php foreach (available_languages() as $code => $endonym): ?>
                            <option value="<?= e($code) ?>" <?= $code === current_language() ? 'selected' : '' ?>><?= e($endonym) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit"><?= e(t('Apply')) ?></button>
            </form>
            <p class="small text-muted mt-2 mb-0"><?= e(t('Arabic is shown right to left; the other five read left to right. Your choice is saved to your account when you are signed in, and to this browser when you are not.')) ?></p>
        </div>
        <section class="filter-card" id="plan">
            <h2 class="h5 mb-3"><?= e(t('Plan')) ?></h2>
            <p class="mb-1"><span class="badge text-bg-primary"><?= e(t('Free')) ?></span> <?= e(t('All app features are available to every user.')) ?></p>
            <p class="small text-muted mb-0"><?= e(t('There are no paid tiers, feature restrictions, or billing in this app.')) ?></p>
        </section>
    </div>
</div>
