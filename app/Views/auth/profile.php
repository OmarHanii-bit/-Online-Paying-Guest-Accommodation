<?php // Profile edit screen; AuthController::profile() supplies $user and $errors. ?>
<?php // Every label a visitor reads here is looked up with t(); the key is the English source text. ?>
<h1 class="h2 mb-4"><?= e(t('Your profile')) ?></h1>
<?php require dirname(__DIR__) . '/partials/errors.php'; ?>
<form method="post" class="form-card">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
<?php // $user is the session row, merged with the submitted values when a save was rejected ?>
    <div class="mb-3"><label class="form-label" for="name"><?= e(t('Name')) ?></label><input class="form-control" id="name" name="name" maxlength="120" required value="<?= e($user['name']) ?>"></div>
    <div class="mb-3"><label class="form-label" for="email"><?= e(t('Email')) ?></label><input class="form-control" id="email" name="email" type="email" maxlength="190" required value="<?= e($user['email']) ?>"></div>
    <div class="mb-3"><label class="form-label" for="phone"><?= e(t('Phone')) ?></label><input class="form-control" id="phone" name="phone" maxlength="32" required value="<?= e($user['phone']) ?>"></div>
    <button class="btn btn-primary"><?= e(t('Save profile')) ?></button>
<?php // the password is not part of this form; it has its own screen and its own checks ?>
    <a class="btn btn-outline-secondary" href="<?= e(url('index.php?action=password')) ?>"><?= e(t('Change password')) ?></a>
</form>
