<?php
declare(strict_types=1);

use App\Core\Database;
use App\Models\Preference;

// Global helper functions loaded by public/index.php before any routing happens, so
// controllers and views call them unqualified. They depend on an open session for the
// CSRF token, the flash queue and the signed-in user, and on Database and Preference for
// the two lookups they wrap.
// Escaping is a render-time concern: rows are stored raw and each view calls e().
// Invariant: nothing here may emit output of its own - a stray character reaches
// every page, because this file is included first.
function e(?string $value): string
{
    // ENT_SUBSTITUTE keeps malformed UTF-8 readable instead of returning an empty string.
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_money(string|float|int $amount, string $currency): string
{
    // Fails loudly rather than printing an amount labelled with an unknown currency.
    if (!in_array($currency, ['EGP', 'EUR', 'USD'], true)) {
        throw new InvalidArgumentException('Unsupported currency.');
    }

    return $currency . ' ' . number_format((float) $amount, 2);
}

function url(string $path = ''): string
{
    // APP_BASE_URL lets the app run from a subfolder; the trims keep the slash single.
    $base = rtrim(getenv('APP_BASE_URL') ?: '', '/');
    return $base . '/' . ltrim($path, '/');
}

/**
 * Public map link for a stored address. Both forms are the vendors' documented URL schemes, so
 * no key and no API call is involved; the address is only ever a search string for them.
 */
function maps_url(string $address, string $engine = 'google'): string
{
    $query = rawurlencode($address);
    return $engine === 'apple'
        ? 'https://maps.apple.com/?address=' . $query
        : 'https://www.google.com/maps/search/?api=1&query=' . $query;
}

/**
 * The six languages the interface offers, each one written in its own script. Deliberately not
 * translated: a reader who cannot read the current language still recognises their own.
 */
function available_languages(): array
{
    return ['en' => 'English', 'ar' => 'العربية', 'fr' => 'Français', 'it' => 'Italiano', 'de' => 'Deutsch', 'es' => 'Español'];
}

function language_is_rtl(string $code): bool
{
    return $code === 'ar';
}

/**
 * The signed-in account's stored choices, memoised for the request because the theme and the
 * language are both asked for on every page. A guest costs no query at all, so an anonymous
 * visitor never reaches the database for either.
 */
function account_preferences(): array
{
    static $preferences = null;
    if ($preferences === null) {
        $user = current_user();
        $preferences = $user
            ? Preference::forUser((int) $user['id'])
            : ['theme' => 'light', 'language' => null];
    }
    return $preferences;
}

/**
 * The appearance in force for this page.
 */
function current_theme(): string
{
    return account_preferences()['theme'];
}

/**
 * The language in force for this page, resolved once per request.
 * Order: the pg_lang cookie (the choice just made in this browser, so a guest sees the switch
 * take effect and a signed-in account sees it immediately rather than only after a save), then
 * the account row, then Accept-Language, then English. The language route keeps the cookie and
 * the account row in step for anyone who signs in.
 */
function current_language(): string
{
    static $code = null;
    if ($code !== null) {
        return $code;
    }

    $cookie = isset($_COOKIE['pg_lang']) ? (string) $_COOKIE['pg_lang'] : '';
    $stored = account_preferences()['language'];
    foreach ([$cookie, $stored] as $candidate) {
        if ($candidate !== null && in_array($candidate, array_keys(available_languages()), true)) {
            return $code = $candidate;
        }
    }

    $code = negotiate_language() ?? 'en';
    return $code;
}

/**
 * Reads Accept-Language (for example "fr-FR,fr;q=0.9,en;q=0.8") and returns the supported code
 * with the highest quality. The regional part is dropped before matching, so ar-EG selects
 * Arabic. Returns null when nothing in the header is offered by the app.
 */
function negotiate_language(): ?string
{
    $header = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    if ($header === '') {
        return null;
    }

    $best = null;
    $bestQuality = -1.0;
    foreach (array_filter(array_map('trim', explode(',', $header))) as $part) {
        [$tag, $quality] = array_pad(explode(';q=', $part, 2), 2, '1');
        $quality = (float) $quality;
        $prefix = strtolower(strtok($tag, '-') ?: $tag);
        if (isset(available_languages()[$prefix]) && $quality > $bestQuality) {
            $best = $prefix;
            $bestQuality = $quality;
        }
    }
    return $best;
}

/**
 * Looks a UI string up in the catalogue of the current language.
 * The key is the English sentence itself, so a catalogue that has not caught up still renders
 * correct English instead of a missing-key marker, and en.php can stay an empty array.
 * Arguments fill %1$s-style placeholders; the result is plain text, so callers wrap it in e().
 */
function t(string $key, array $args = []): string
{
    static $catalogues = [];
    $code = current_language();

    if (!isset($catalogues[$code])) {
        $file = dirname(__DIR__) . '/Lang/' . $code . '.php';
        // An absent file is a language with no translations yet, not a fatal error.
        $catalogues[$code] = is_file($file) ? require $file : [];
    }

    $text = $catalogues[$code][$key] ?? $key;
    // Positional placeholders let a language reorder a sentence without mis-filling the arguments.
    return $args === [] ? $text : vsprintf($text, $args);
}

/**
 * The path and query of the request being rendered. The language form carries it as its return
 * target, so switching language keeps the reader on the page - and inside the filters - they
 * were looking at.
 */
function request_uri(): string
{
    // Only path and query travel: a scheme or host in a proxied URI is stripped here, and
    // LanguageController rebuilds the target from the app's own base path, so this cannot point off-site.
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? url('index.php'));
    return preg_replace('/[^A-Za-z0-9=&;%_.\-?\/]/', '', $uri) ?: '/';
}

/**
 * The display label for one of the three room types the form offers. The stored value stays the
 * English column code; only the label is translated, and a value outside the list shows as
 * written instead of disappearing.
 */
function room_type_label(?string $type): string
{
    $labels = ['private' => t('Private'), 'shared' => t('Shared'), 'studio' => t('Studio')];
    return $labels[$type ?? ''] ?? ucfirst((string) $type);
}

/**
 * The words a stored status or role is displayed as. Listing status, account status and account
 * role share one map because the six codes are all distinct; a value the columns cannot hold
 * shows as written rather than as a blank cell.
 */
function status_label(?string $status): string
{
    $labels = [
        'available' => t('Available'),
        'reserved' => t('Reserved'),
        'rented' => t('Rented'),
        'removed' => t('Removed'),
        'active' => t('Active'),
        'blocked' => t('Blocked'),
    ];
    return $labels[$status ?? ''] ?? ucfirst((string) $status);
}

/**
 * The display label for users.role. The column code stays English, as with the other enums.
 */
function role_label(?string $role): string
{
    $labels = ['user' => t('User'), 'admin' => t('Admin')];
    return $labels[$role ?? ''] ?? ucfirst((string) $role);
}

function redirect(string $path): void
{
    // 303 makes the browser re-request with GET, so a refresh cannot repeat a POST.
    header('Location: ' . url($path), true, 303);
    // Without this exit the caller would keep running and append a body to the reply.
    exit;
}

function csrf_token(): string
{
    // One token per session: created by the first form and reused until the session ends.
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    // is_string rejects an array sent as _csrf, which would make hash_equals throw.
    // hash_equals is constant-time, and csrf_token() supplies a value if none is stored.
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit(t('Invalid request token. Please reload the page and try again.'));
    }
}

function current_user(): ?array
{
    // The snapshot taken at login: it carries no password hash and no status column.
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    // redirect() exits, so code below the guard really does have a signed-in user.
    if ($user === null) {
        flash('error', t('Please log in to continue.'));
        redirect('index.php?action=login');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    // The empty default keeps a session row without a role out of the admin screens.
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit(t('You are not authorized to access this page.'));
    }
    return $user;
}

function flash(string $type, string $message): void
{
    // Queued rather than overwritten so several notices can reach the next page render.
    // Views/layout.php reads and clears the queue, so a message lasts for one page only.
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function render(string $view, array $data = []): void
{
    // EXTR_SKIP stops a data key from overwriting $view or $data themselves.
    // layout.php requires the view file inside this scope, so the keys become its variables.
    extract($data, EXTR_SKIP);
    require dirname(__DIR__) . '/Views/layout.php';
}

function log_error(Throwable $error): void
{
    // Detail goes to the server log only; the visitor sees the generic failure message.
    error_log((string) $error);
}

function user_is_active(int $userId): bool
{
    // Reads the live row because the session snapshot has no status to check.
    $statement = Database::connection()->prepare("SELECT status FROM users WHERE id = ?");
    $statement->execute([$userId]);
    // A deleted account gives false from fetchColumn(), which fails the identity test.
    return $statement->fetchColumn() === 'active';
}
