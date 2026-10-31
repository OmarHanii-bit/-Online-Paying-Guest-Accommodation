<?php // Account registration screen; AuthController::register() supplies $errors. ?>
<?php // Every label a visitor reads here is looked up with t(); the key is the English source text. ?>
<h1 class="h2 mb-4"><?= e(t('Create an account')) ?></h1>
<?php require dirname(__DIR__) . '/partials/errors.php'; ?>
<form method="post" class="form-card">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
<?php // the fields below fall back to $_POST, so a rejected registration keeps the typed values ?>
    <div class="mb-3"><label class="form-label" for="name"><?= e(t('Name')) ?></label><input class="form-control" id="name" name="name" maxlength="120" required value="<?= e($_POST['name'] ?? '') ?>"></div>
    <div class="mb-3"><label class="form-label" for="email"><?= e(t('Email')) ?></label><input class="form-control" id="email" name="email" type="email" maxlength="190" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></div>
    <div class="mb-3"><label class="form-label" for="phone"><?= e(t('Phone')) ?></label><input class="form-control" id="phone" name="phone" maxlength="32" required value="<?= e($_POST['phone'] ?? '') ?>"></div>
    <div class="mb-3"><label class="form-label" for="password"><?= e(t('Password (minimum 10 characters)')) ?></label><input class="form-control" id="password" name="password" type="password" minlength="10" required autocomplete="new-password"></div>
    <button class="btn btn-primary"><?= e(t('Register')) ?></button>
</form>
