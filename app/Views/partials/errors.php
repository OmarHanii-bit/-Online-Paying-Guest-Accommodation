<?php
// Shared validation-error partial, required by the page templates that render() wraps in
// layout.php. $errors is the array a controller passes down when it rejects submitted input,
// and an empty array prints nothing at all, so a form that has not failed shows no alert.
// Each message is written through e() on the way out, like every other dynamic value.
// The controller already translated it with t(): looking the message up again here would use a
// sentence that may carry a name or an amount as a catalogue key, which no catalogue can hold.
?>
<?php if (!empty($errors)): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

