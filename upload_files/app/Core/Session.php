<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Gehärtete PHP-Session-Verwaltung (HttpOnly, SameSite=Lax, Secure, Flash-Meldungen).
 */
final class Session
{
    /** Standard-Sitzungsdauer bei „Angemeldet bleiben“: 30 Tage (in Sekunden). */
    public const int PERSISTENT_LIFETIME = 2592000;
    public const string REMEMBER_KEY = '_mnc_remember';
    public const string REFRESHED_AT_KEY = '_mnc_cookie_refreshed_at';

    public static function start(bool $isHttps = false, string $cookiePath = '/', string $cookieDomain = ''): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (!headers_sent()) {
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.use_only_cookies', '1');
            @ini_set('session.cookie_httponly', '1');
            @ini_set('session.gc_maxlifetime', (string)self::PERSISTENT_LIFETIME);
            @ini_set('session.gc_probability', '1');
            @ini_set('session.gc_divisor', '200');

            $saveDir = defined('MNC_STORAGE') ? (MNC_STORAGE . '/sessions') : '';
            if ($saveDir !== '' && !is_dir($saveDir)) {
                @mkdir($saveDir, 0750, true);
            }
            if ($saveDir !== '' && is_dir($saveDir) && is_writable($saveDir)) {
                @ini_set('session.save_path', $saveDir);
            }

            session_name('MNCSESSID');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => $cookiePath !== '' ? $cookiePath : '/',
                'domain' => $cookieDomain,
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();

            // Gleitende Verlängerung für dauerhaft angemeldete Benutzer (1x pro Stunde)
            if (!empty($_SESSION[self::REMEMBER_KEY])) {
                $lastRefresh = (int)($_SESSION[self::REFRESHED_AT_KEY] ?? 0);
                if (time() - $lastRefresh >= 3600) {
                    self::extendCookie(self::PERSISTENT_LIFETIME, $isHttps);
                }
            }
        }
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    /**
     * Verlängert das Session-Cookie bei „Anmeldedaten dauerhaft speichern“ (HttpOnly, SameSite=Lax).
     */
    public static function extendCookie(int $lifetimeSeconds, bool $isHttps = false): void
    {
        if ($lifetimeSeconds <= 0) {
            return;
        }
        $_SESSION[self::REMEMBER_KEY] = true;
        $_SESSION[self::REFRESHED_AT_KEY] = time();
        if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
            return;
        }
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + $lifetimeSeconds,
            'path' => (string)($params['path'] ?? '/'),
            'domain' => (string)($params['domain'] ?? ''),
            'secure' => $isHttps || !empty($params['secure']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * Setzt das Session-Cookie beim Abmelden auf eine flüchtige Sitzung (lifetime = 0) zurück.
     */
    public static function clearPersistent(): void
    {
        unset($_SESSION[self::REMEMBER_KEY], $_SESSION[self::REFRESHED_AT_KEY]);
        if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
            return;
        }
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => 0,
            'path' => (string)($params['path'] ?? '/'),
            'domain' => (string)($params['domain'] ?? ''),
            'secure' => !empty($params['secure']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $type, string $message): void
    {
        if (!isset($_SESSION['_mnc_flash']) || !is_array($_SESSION['_mnc_flash'])) {
            $_SESSION['_mnc_flash'] = [];
        }
        $_SESSION['_mnc_flash'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /** @return list<array{type: string, message: string}> */
    public static function pullFlashes(): array
    {
        $flashes = $_SESSION['_mnc_flash'] ?? [];
        unset($_SESSION['_mnc_flash']);
        return is_array($flashes) ? $flashes : [];
    }
}
