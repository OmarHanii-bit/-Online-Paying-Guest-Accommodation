<?php // Log-in screen; AuthController::login() supplies $errors after a rejected attempt. ?>
<?php // Every label a visitor reads here is looked up with t(); the key is the English source text. ?>
<h1 class="h2 mb-4"><?= e(t('Log in')) ?></h1>
<?php require dirname(__DIR__) . '/partials/errors.php'; ?>
<?php // the form has no action attribute, so it posts back to this same login URL ?>
<form method="post" class="form-card">
<?php // verify_csrf() in the controller stops a request that carries no valid token ?>
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
<?php // the email is refilled from $_POST so a failed sign-in does not lose it ?>
    <div class="mb-3"><label class="form-label" for="email"><?= e(t('Email')) ?></label><input class="form-control" id="email" name="email" type="email" maxlength="190" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></div>
    <div class="mb-3"><label class="form-label" for="password"><?= e(t('Password')) ?></label><input class="form-control" id="password" name="password" type="password" required autocomplete="current-password"></div>
    <button class="btn btn-primary"><?= e(t('Log in')) ?></button>
</form>
