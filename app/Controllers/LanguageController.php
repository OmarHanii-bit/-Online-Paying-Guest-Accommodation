<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Preference;

/**
 * Page Controller for the one control that is not part of any screen: the language selector in
 * the navbar and the card in Settings. It is deliberately open to visitors without an account,
 * which is why it is a controller of its own rather than another method on SettingsController
 * (whose every action starts with require_login()).
 */
final class LanguageController
{
    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            // The choice changes stored state, so a link or a prefetched GET must not be able to.
            http_response_code(405);
            header('Allow: POST');
            exit(t('This page expects a form submission.'));
        }
        verify_csrf();

        $language = (string) ($_POST['language'] ?? '');
        if (!in_array($language, Preference::LANGUAGES, true)) {
            flash('error', t('Choose one of the listed languages.'));
            redirect($this->returnTarget());
        }

        // The cookie carries the choice for visitors who have no account row to write to, and
        // for the next request of anybody else. One year, SameSite=Lax: it is a display setting,
        // not a credential, so it is readable by the page it belongs to and sent on top-level
        // navigation only.
        setcookie('pg_lang', $language, [
            'expires' => time() + 31536000,
            'path' => url('/'),
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);

        $user = current_user();
        if ($user) {
            // Signing in again on another device then starts from the same language.
            Preference::saveLanguage((int) $user['id'], $language);
        }

        flash('success', t('Language changed to %1$s.', [available_languages()[$language]]));
        redirect($this->returnTarget());
    }

    /**
     * Where to send the browser back to. The hidden field is filled from REQUEST_URI when the
     * form is rendered, so it is always the page the reader was on; the value is only ever used
     * as our own path and query, never as a host, so a crafted target cannot leave the site.
     */
    private function returnTarget(): string
    {
        $target = (string) ($_POST['next'] ?? '');
        $path = parse_url($target, PHP_URL_PATH) ?: '';
        // Only the front controller is a valid destination; anything else lands on the home page.
        if (!str_ends_with($path, '/index.php')) {
            return 'index.php';
        }
        // Characters that could split a header or break a URL are dropped from the query.
        $query = preg_replace('/[^A-Za-z0-9=&;%_.\-]/', '', (string) parse_url($target, PHP_URL_QUERY));

        return 'index.php' . ($query === '' ? '' : '?' . $query);
    }
}
