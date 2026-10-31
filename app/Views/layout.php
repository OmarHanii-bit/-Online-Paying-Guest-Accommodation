<?php
// Outer template of the two-step view: render() in app/Core/helpers.php includes this file
// for every page, so the head, navbar, flash area and footer live here and the page template
// named by $view is required below. Page templates require partials/errors.php themselves to
// show the messages their controller collected. Text outside these tags reaches the browser
// unchanged, so notes here are PHP comments and dynamic values go through e() to stop XSS.
// Every word a visitor reads is written as t('English source') and looked up in app/Lang/:
// that is what lets one template serve six languages instead of one.
$pageTitle = $title ?? t('PG Accommodation');
// flashes are read once and cleared, so reloading the page does not repeat the message
$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
?>
<!doctype html>
<?php // Bootstrap 5.3 switches its own components on data-bs-theme; style.css follows it for ours ?>
<?php // dir="rtl" plus the bootstrap.rtl stylesheet mirrors the whole layout for Arabic ?>
<html lang="<?= e(current_language()) ?>" dir="<?= language_is_rtl(current_language()) ? 'rtl' : 'ltr' ?>" data-bs-theme="<?= e(current_theme()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(t('PG Accommodation')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap<?= language_is_rtl(current_language()) ? '.rtl' : '' ?>.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/style.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('index.php')) ?>"><?= e(t('PG Accommodation')) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="<?= e(t('Toggle navigation')) ?>"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="<?= e(url('index.php')) ?>"><?= e(t('Find a room')) ?></a>
                <?php if (current_user()): ?>
                    <a class="nav-link" href="<?= e(url('index.php?action=create')) ?>"><?= e(t('Post accommodation')) ?></a>
                    <a class="nav-link" href="<?= e(url('index.php?action=my-listings')) ?>"><?= e(t('My listings')) ?></a>
                <?php endif; ?>
<?php // the role is read from the session copy written at login, not from the database ?>
                <?php if ((current_user()['role'] ?? '') === 'admin'): ?>
                    <a class="nav-link" href="<?= e(url('index.php?action=admin')) ?>"><?= e(t('Administration')) ?></a>
                <?php endif; ?>
            </div>
            <div class="navbar-nav">
<?php // The language picker is a POST form like every other control that stores state, so it ?>
<?php // works for a visitor without an account and cannot be triggered by a link. ?>
                <form method="post" action="<?= e(url('index.php?action=language')) ?>" class="d-flex align-items-center gap-1 my-2 my-lg-0">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="next" value="<?= e(request_uri()) ?>">
                    <label class="visually-hidden" for="navbarLanguage"><?= e(t('Language')) ?></label>
                    <select class="form-select form-select-sm" name="language" id="navbarLanguage">
                        <?php foreach (available_languages() as $code => $endonym): ?>
                            <option value="<?= e($code) ?>" <?= $code === current_language() ? 'selected' : '' ?>><?= e($endonym) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-light btn-sm" type="submit"><?= e(t('Apply')) ?></button>
                </form>
                <?php if (current_user()): ?>
                    <a class="nav-link" href="<?= e(url('index.php?action=settings')) ?>"><?= e(t('Settings')) ?></a>
                    <a class="nav-link" href="<?= e(url('index.php?action=profile')) ?>"><?= e(t('Profile')) ?></a>
<?php // logging out is a POST form carrying _csrf, so a link or an image cannot end the session ?>
                    <form method="post" action="<?= e(url('index.php?action=logout')) ?>" class="d-flex">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <button class="nav-link btn btn-link" type="submit"><?= e(t('Log out')) ?></button>
                    </form>
                <?php else: ?>
                    <a class="nav-link" href="<?= e(url('index.php?action=login')) ?>"><?= e(t('Log in')) ?></a>
                    <a class="nav-link" href="<?= e(url('index.php?action=register')) ?>"><?= e(t('Register')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4">
    <?php foreach ($flashes as $message): ?>
        <div class="alert alert-<?= e($message['type'] === 'error' ? 'danger' : 'success') ?>" role="alert"><?= e($message['message']) ?></div>
    <?php endforeach; ?>
    <?php require dirname(__DIR__) . '/Views/' . $view . '.php'; ?>
</main>
<footer class="border-top py-4 mt-5"><div class="container text-muted small"><?= e(t('Accommodation for students and workers. Verify details with the owner before making arrangements.')) ?></div></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/app.js')) ?>" defer></script>
</body>
</html>
