<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Zentrale Sicherheitsfunktionen (Argon2id/Bcrypt, CSRF, XSS, URL-Filter, Rate-Limit).
 */
final class Security
{
    public const string CSRF_FIELD = '_mnc_csrf';

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function randomHex(int $bytes = 32): string
    {
        return bin2hex(random_bytes(max(1, $bytes)));
    }

    public static function hashPassword(string $plainPassword): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($plainPassword, $algo);
    }

    public static function verifyPassword(string $plainPassword, string $storedHash): bool
    {
        if ($storedHash === '') {
            return false;
        }

        // Standard: Argon2id / Bcrypt
        if (str_starts_with($storedHash, '$')) {
            return password_verify($plainPassword, $storedHash);
        }

        // Optionaler Migrations-Fallback für importierte Legacy-MD5-Hashes (32 Hex)
        if (preg_match('/^[a-f0-9]{32}$/i', $storedHash)) {
            return hash_equals(strtolower($storedHash), md5($plainPassword));
        }

        return false;
    }

    public static function needsRehash(string $storedHash): bool
    {
        if (!str_starts_with($storedHash, '$')) {
            return true;
        }
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_needs_rehash($storedHash, $algo);
    }

    public static function csrfToken(): string
    {
        $token = $_SESSION['_mnc_csrf_token'] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            $token = self::randomHex(32);
            $_SESSION['_mnc_csrf_token'] = $token;
        }
        return $token;
    }

    public static function rotateCsrfToken(): string
    {
        $current = $_SESSION['_mnc_csrf_token'] ?? '';
        if (is_string($current) && preg_match('/^[a-f0-9]{64}$/', $current)) {
            $_SESSION['_mnc_csrf_prev'] = $current;
        }
        $newToken = self::randomHex(32);
        $_SESSION['_mnc_csrf_token'] = $newToken;
        return $newToken;
    }

    public static function verifyCsrf(?string $submittedToken): bool
    {
        if ($submittedToken === null || $submittedToken === '') {
            return false;
        }

        $current = $_SESSION['_mnc_csrf_token'] ?? '';
        if (is_string($current) && $current !== '' && hash_equals($current, $submittedToken)) {
            return true;
        }

        $prev = $_SESSION['_mnc_csrf_prev'] ?? '';
        if (is_string($prev) && $prev !== '' && hash_equals($prev, $submittedToken)) {
            return true;
        }

        return false;
    }

    /**
     * Fügt das CSRF-Hidden-Feld automatisch in alle POST-Formulare ein.
     */
    public static function injectCsrfForms(string $html): string
    {
        if ($html === '' || stripos($html, '<form') === false) {
            return $html;
        }

        $token = self::escape(self::csrfToken());
        $field = '<input type="hidden" name="' . self::CSRF_FIELD . '" value="' . $token . '" />';

        return (string)preg_replace_callback(
            '/<form\b([^>]*)>/i',
            static function (array $match) use ($field): string {
                $attrs = $match[1];
                if (!preg_match('/\bmethod\s*=\s*["\']?post["\']?/i', $attrs)) {
                    return $match[0];
                }
                return $match[0] . "\n" . $field;
            },
            $html
        );
    }

    /**
     * Prüft URLs gegen javascript:/data:/vbscript:-XSS und normalisiert auf https://.
     */
    public static function sanitizeUrl(string $url, bool $allowRelative = false): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return '';
        }

        if ($allowRelative && (str_starts_with($url, '/') || str_starts_with($url, '?') || str_starts_with($url, '#'))) {
            if (str_starts_with($url, '//')) {
                return '';
            }
            return $url;
        }

        if (
            $allowRelative
            && !str_contains($url, '..')
            && preg_match('#^(?:(?:index\.php|admin/index\.php|install\.php)(?:[?\#][^\s]*)?|(?:uploads|assets|themes)/[^\s]+)$#i', $url) === 1
        ) {
            return $url;
        }

        if (preg_match('#^https?://#i', $url)) {
            return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : '';
        }

        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)) {
            return '';
        }

        $candidate = 'https://' . $url;
        return filter_var($candidate, FILTER_VALIDATE_URL) !== false ? $candidate : '';
    }

    /**
     * Bereinigt Dateinamen strikt gegen Path Traversal.
     */
    public static function sanitizeFilename(string $filename): string
    {
        $base = basename(str_replace('\\', '/', $filename));
        $base = (string)preg_replace('/[^a-zA-Z0-9._\-]/', '_', $base);
        $base = ltrim($base, '.');
        return $base !== '' ? mb_substr($base, 0, 120) : 'file';
    }

    /**
     * DSGVO-konformes dateibasiertes Rate-Limit (speichert nur SHA-256-Hash der IP).
     */
    public static function checkRateLimit(
        string $scope,
        string $ip,
        int $maxAttempts,
        int $windowSeconds,
        ?string $storageDir = null
    ): bool {
        $dir = $storageDir ?? (defined('MNC_STORAGE') ? MNC_STORAGE . '/ratelimit' : sys_get_temp_dir());
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $hash = hash('sha256', $scope . '|' . $ip);
        $file = rtrim($dir, '/\\') . '/rl_' . $hash . '.json';
        $now = time();
        $cutoff = $now - max(1, $windowSeconds);

        $timestamps = [];
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                foreach ($decoded as $ts) {
                    if (is_int($ts) && $ts >= $cutoff) {
                        $timestamps[] = $ts;
                    }
                }
            }
        }

        if (count($timestamps) >= max(1, $maxAttempts)) {
            return false;
        }

        $timestamps[] = $now;
        @file_put_contents($file, json_encode($timestamps), LOCK_EX);
        return true;
    }
}
