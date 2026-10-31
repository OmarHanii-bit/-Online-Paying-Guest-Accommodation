<?php // Password change screen; AuthController::password() supplies $errors. ?>
<?php // Every label a visitor reads here is looked up with t(); the key is the English source text. ?>
<h1 class="h2 mb-4"><?= e(t('Change password')) ?></h1>
<?php require dirname(__DIR__) . '/partials/errors.php'; ?>
<form method="post" class="form-card">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
<?php // the current password is required: the controller verifies it against the stored hash ?>
    <div class="mb-3"><label class="form-label" for="old_password"><?= e(t('Current password')) ?></label><input class="form-control" id="old_password" name="old_password" type="password" required autocomplete="current-password"></div>
<?php // minlength guides the browser only, the controller enforces the same 10 character floor ?>
    <div class="mb-3"><label class="form-label" for="new_password"><?= e(t('New password (minimum 10 characters)')) ?></label><input class="form-control" id="new_password" name="new_password" type="password" minlength="10" required autocomplete="new-password"></div>
    <button class="btn btn-primary"><?= e(t('Change password')) ?></button>
</form>
