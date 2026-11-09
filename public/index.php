<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\LanguageController;
use App\Controllers\ListingController;
use App\Controllers\SettingsController;
use App\Core\Diagnostics;

/**
 * Front controller: the only file the web server runs, and public/ is the document root,
 * so app/, database/ and the configuration above it are never reachable over HTTP.
 * One query parameter, ?action=, picks one of the twenty-five routes in the table below
 * (Front Controller + Page Controller); every other value is answered with a 404.
 */
// HttpOnly keeps the session id out of scripts; Secure tracks the current protocol.
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();
// Blocks a browser that would sniff an uploaded image and run it as HTML or script.
header('X-Content-Type-Options: nosniff');

// On shared hosting, htdocs is the public directory and app/ is its private sibling.
defined('APP_PUBLIC_DIR') || define('APP_PUBLIC_DIR', __DIR__);
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));

// Minimal PSR-4 loader: App\Foo\Bar resolves to app/Foo/Bar.php, so Composer is not needed.
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $path = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) require $path;
});
require APP_ROOT . '/app/Core/helpers.php';

// Request data is used only as an array key below, never as a class, file or method name.
$action = (string) ($_GET['action'] ?? 'home');
$auth = new AuthController();
$listing = new ListingController();
$admin = new AdminController();
$settings = new SettingsController();
$language = new LanguageController();
// Twenty-five actions make up the whole web surface; each still checks its own login and role.
$routes = [
    'home' => [$listing, 'index'],
    'show' => [$listing, 'show'],
    'register' => [$auth, 'register'],
    'login' => [$auth, 'login'],
    'logout' => [$auth, 'logout'],
    'profile' => [$auth, 'profile'],
    'password' => [$auth, 'password'],
    'create' => [$listing, 'create'],
    'edit' => [$listing, 'edit'],
    'delete-listing' => [$listing, 'delete'],
    'update-status' => [$listing, 'updateStatus'],
    'my-listings' => [$listing, 'myListings'],
    'interest' => [$listing, 'interest'],
    'rate' => [$listing, 'rate'],
    'interests' => [$listing, 'interests'],
    'save-search' => [$listing, 'saveSearch'],
    'language' => [$language, 'update'],
    'settings' => [$settings, 'index'],
    'settings-update' => [$settings, 'update'],
    'remove-saved-search' => [$settings, 'removeSavedSearch'],
    'admin' => [$admin, 'dashboard'],
    'admin-users' => [$admin, 'users'],
    'admin-user-action' => [$admin, 'userAction'],
    'admin-listings' => [$admin, 'listings'],
    'admin-remove-listing' => [$admin, 'removeListing'],
];

// Whitelist test before dispatch: an unlisted action reaches no controller and reveals nothing.
// It sits inside the guard because translating the reply reads the account's stored language, and
// a database that cannot answer is worth reporting rather than leaving as a blank page.
try {
    if (!isset($routes[$action])) {
        http_response_code(404);
        exit(t('Page not found.'));
    }

    // A blocked or deleted account is dropped from the session here, so a live cookie cannot act.
    if (current_user() && !user_is_active((int) current_user()['id'])) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }
    $routes[$action]();
} catch (Throwable $error) {
    // The detail goes to the server log; the browser sees the cause, not the internals.
    log_error($error);
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    // A failure that comes from the machine names its prerequisite and the command that fixes it;
    // any other failure stays generic. Diagnosing is kept separate from rendering so the page can
    // be built without the database - which is what a setup failure usually means.
    $diagnosis = Diagnostics::forError($error);
    $checklist = $diagnosis === null ? [] : Diagnostics::environment();
    require APP_ROOT . '/app/Views/partials/setup-error.php';
}
