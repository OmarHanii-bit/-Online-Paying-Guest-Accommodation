<?php
declare(strict_types=1);

// The page behind a 500 that was caused by the machine rather than by the code: which
// prerequisite is missing, and the command that satisfies it. Required reading for whoever
// installed a copy of this project, because the same failure looks like "the login does nothing"
// from a browser and takes a minute to spot from here.
// Deliberately self-contained: no layout, no Bootstrap, no database read. The layout would run
// the queries that just failed, and a stylesheet from a CDN would make the page that explains
// the setup depend on the setup's network.
// Text is English only, on purpose - it is addressed to whoever types the commands in README.md,
// and those instructions are English too.
// $diagnosis and $checklist are the values the catch block in public/index.php holds; a require
// inherits them, so nothing is passed by hand. $diagnosis is null for a failure that is not
// about the setup, and $checklist is then empty.
?>
<?php
// Stack text is shown solely under APP_ENV=development, where it cannot leak internals: a public
// tunnel or a shared host sees the cause and the remedy, never the path or the SQL.
$showDetail = (getenv('APP_ENV') ?: 'production') === 'development';

$generic = '';
if ($diagnosis === null) {
    try {
        $generic = t('Something went wrong. Please try again later.');
    } catch (Throwable $secondary) {
        // The translation reads the stored language of the signed-in account, and the database
        // that holds it may be what just failed. English is correct either way.
        $generic = 'Something went wrong. Please try again later.';
    }
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $diagnosis === null ? 'Problem' : 'Setup needs attention' ?></title>
<style>
    :root { color-scheme: light dark; }
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 2rem 1.25rem 3rem;
        font: 16px/1.55 system-ui, -apple-system, "Segoe UI", Arial, sans-serif;
        color: #16211d; background: #f6f7f4;
    }
    main { max-width: 46rem; margin: 0 auto; }
    .badge {
        display: inline-block; padding: .2rem .6rem; border-radius: 999px;
        background: #b3423a; color: #fff; font-size: .78rem; font-weight: 600;
        letter-spacing: .04em; text-transform: uppercase;
    }
    h1 { font-size: 1.45rem; margin: .9rem 0 0; }
    h2 { font-size: .95rem; margin: 2rem 0 .5rem; text-transform: uppercase; letter-spacing: .06em; color: #4a5a52; }
    p { margin: .8rem 0 0; }
    pre {
        margin: .6rem 0 0; padding: .85rem 1rem; overflow-x: auto;
        background: #fff; border: 1px solid #d9dfd6; border-radius: 8px;
        font: .84rem/1.5 ui-monospace, Consolas, monospace; white-space: pre-wrap;
    }
    ul { list-style: none; margin: .6rem 0 0; padding: 0; }
    li { padding: .5rem .75rem; border: 1px solid #d9dfd6; border-radius: 8px; background: #fff; margin-bottom: .4rem; }
    li span.state { font-weight: 700; margin-right: .5rem; }
    li.ok .state { color: #1d7a4c; }
    li.bad { border-color: #e3b7b3; background: #fdf2f1; }
    li.bad .state { color: #b3423a; }
    li code { font: .84rem ui-monospace, Consolas, monospace; }
    li p { margin: .35rem 0 0; font-size: .88rem; white-space: pre-wrap; }
    a.button {
        display: inline-block; margin-top: 2rem; padding: .55rem 1rem;
        background: #1d5c46; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600;
    }
    footer { margin-top: 2.25rem; font-size: .85rem; color: #5a6761; }
    @media (prefers-color-scheme: dark) {
        body { color: #e6eae7; background: #14181a; }
        pre, li { background: #1d2325; border-color: #333d3a; }
        li.bad { background: #2a1e1d; border-color: #6d3a35; }
        li.bad .state { color: #ef8a80; }
        h2 { color: #9fb0a7; }
        footer { color: #93a09a; }
    }
</style>
</head>
<body>
<main>
    <span class="badge"><?= $diagnosis === null ? 'Error' : 'Setup' ?></span>

    <?php if ($diagnosis === null) : ?>
        <h1><?= e($generic) ?></h1>
        <p>The details went to the server's error log.</p>
    <?php else : ?>
        <h1><?= e($diagnosis['label']) ?></h1>

        <h2>What to do</h2>
        <pre><?= e($diagnosis['fix']) ?></pre>
        <p>Then open this page again. Nothing else about the setup needs to change.</p>

        <?php if ($checklist !== []) : ?>
            <h2>Setup state on this machine</h2>
            <ul>
                <?php foreach ($checklist as $row) : ?>
                    <li class="<?= $row['ok'] ? 'ok' : 'bad' ?>">
                        <span class="state"><?= $row['ok'] ? '&#10003;' : '&#10007;' ?></span>
                        <code><?= e($row['name']) ?></code>
                        <?php if (!$row['ok']) : ?>
                            <p><?= e($row['fix']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($showDetail) : ?>
            <h2>Technical detail (development only)</h2>
            <pre><?= e($diagnosis['detail']) ?></pre>
        <?php endif; ?>
    <?php endif; ?>

    <a class="button" href="<?= e(url('index.php')) ?>">Try again</a>

    <footer>
        <?php if (!$showDetail) : ?>
            Running this on your own machine? Set <code>APP_ENV=development</code> to see the exact
            server message on this page.
        <?php endif; ?>
        <?php if ($diagnosis !== null) : ?>
            <br>Prefer the command line? <code>php tools/doctor.php</code> prints this checklist and
            exits non-zero when any row fails.
        <?php endif; ?>
    </footer>
</main>
</body>
</html>
