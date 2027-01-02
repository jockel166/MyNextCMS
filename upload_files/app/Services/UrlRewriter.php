<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Router;

/**
 * Zentrale Engine für Sprechende URLs (Pretty URLs / mod_rewrite) in Frontend & ACP.
 *
 * - Eingehende sprechende Pfade (/forum, /news/12, /forum/topic/7, /admin/plugins, /admin/config-section/forum)
 *   werden immer automatisch aufgelöst (100 % rückwärtskompatibel mit index.php?route=...).
 * - Ausgehendes HTML- & Redirect-Rewriting greift zentral, sobald pretty_urls_enabled aktiviert ist,
 *   und korrigiert zugleich relative Asset-Pfade (assets/, themes/, uploads/) für verschachtelte URLs.
 */
final class UrlRewriter
{
    /**
     * Ermittelt den Webroot-Basispfad (z. B. '' im Domain-Root oder '/cms' in einem Unterordner).
     */
    public static function detectBasePath(Request $request, bool $isAdmin = false): string
    {
        $script = str_replace('\\', '/', $request->server('SCRIPT_NAME', ''));
        if ($script === '' || !str_contains($script, '.php')) {
            return '';
        }

        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($dir === '.' || $dir === '') {
            return '';
        }

        if ($isAdmin) {
            if ($dir === '/admin') {
                return '';
            }
            if (str_ends_with($dir, '/admin')) {
                $dir = substr($dir, 0, -6);
            }
        }

        return ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
    }

    /**
     * Prüft, ob die .htaccess-Dateien vorhanden sind und der Webserver Rewrite voraussichtlich unterstützt.
     *
     * @return array{htaccess: bool, admin_htaccess: bool, server_hint: string, recommended: bool}
     */
    public static function supportsRewrite(?string $rootDir = null): array
    {
        $root = rtrim(str_replace('\\', '/', $rootDir ?? (defined('MNC_ROOT') ? MNC_ROOT : dirname(__DIR__, 2))), '/');
        $hasRoot = is_file($root . '/.htaccess');
        $hasAdmin = is_file($root . '/admin/.htaccess');

        $software = strtolower((string)($_SERVER['SERVER_SOFTWARE'] ?? ''));
        $modKnown = false;
        $modRewrite = false;
        if (function_exists('apache_get_modules')) {
            $mods = @apache_get_modules();
            if (is_array($mods)) {
                $modKnown = true;
                $modRewrite = in_array('mod_rewrite', $mods, true);
            }
        }

        if ($modKnown) {
            $ok = $hasRoot && $hasAdmin && $modRewrite;
            return [
                'htaccess' => $hasRoot,
                'admin_htaccess' => $hasAdmin,
                'server_hint' => $modRewrite
                    ? 'Apache mod_rewrite aktiv'
                    : 'Apache ohne geladenes mod_rewrite erkannt',
                'recommended' => $ok,
            ];
        }

        $isApacheLike = str_contains($software, 'apache') || str_contains($software, 'litespeed');
        if ($isApacheLike) {
            return [
                'htaccess' => $hasRoot,
                'admin_htaccess' => $hasAdmin,
                'server_hint' => 'Apache / LiteSpeed erkannt (.htaccess unterstützt)',
                'recommended' => $hasRoot && $hasAdmin,
            ];
        }

        return [
            'htaccess' => $hasRoot,
            'admin_htaccess' => $hasAdmin,
            'server_hint' => $software !== ''
                ? 'Webserver „' . (string)($_SERVER['SERVER_SOFTWARE'] ?? '') . '“ – ggf. manuelle Rewrite-Regeln nötig'
                : 'CLI / unbekannter Webserver – vor Aktivierung Testlink prüfen',
            'recommended' => false,
        ];
    }

    /**
     * Löst eingehende sprechende Frontend-URLs in die erwarteten Query-Parameter (route, id, slug, feed, …) auf.
     * Klassische Anfragen mit ?route=... bleiben zu 100 % unverändert.
     */
    public static function resolveFrontendRequest(Request $request): Request
    {
        if ($request->getString('route', '') !== '') {
            return $request;
        }

        $path = $request->getString('mnc_path', '');
        if ($path === '') {
            $legacyPage = $request->getString('page', '');
            if ($legacyPage !== '' && !ctype_digit($legacyPage)) {
                $path = $legacyPage;
            }
        }
        if ($path === '') {
            $path = self::extractPathFromRequestUri($request, false);
        }

        $clean = trim(str_replace('\\', '/', $path), '/');
        if ($clean === '' || strcasecmp($clean, 'index.php') === 0) {
            return $request;
        }

        $parsed = self::parseFrontendPath($clean);
        if ($parsed === []) {
            return $request;
        }

        $merged = $request->query();
        unset($merged['mnc_path']);
        foreach ($parsed as $k => $v) {
            if (!isset($merged[$k]) || $merged[$k] === '') {
                $merged[$k] = $v;
            }
        }
        return $request->withQuery($merged);
    }

    /**
     * Löst eingehende sprechende ACP-URLs (/admin/plugins, /admin/config-section/forum, …) auf.
     * Klassische Anfragen mit ?route=... bleiben zu 100 % unverändert.
     */
    public static function resolveAdminRequest(Request $request): Request
    {
        if ($request->getString('route', '') !== '') {
            return $request;
        }

        $path = $request->getString('mnc_path', '');
        if ($path === '') {
            $path = self::extractPathFromRequestUri($request, true);
        }

        $clean = trim(str_replace('\\', '/', $path), '/');
        if ($clean === '' || strcasecmp($clean, 'index.php') === 0) {
            return $request;
        }

        $parsed = self::parseAdminPath($clean);
        if ($parsed === []) {
            return $request;
        }

        $merged = $request->query();
        unset($merged['mnc_path']);
        foreach ($parsed as $k => $v) {
            if (!isset($merged[$k]) || $merged[$k] === '') {
                $merged[$k] = $v;
            }
        }
        return $request->withQuery($merged);
    }

    /**
     * Schreibt eine HTTP-Antwort (Redirect-Location + HTML-Body) auf sprechende URLs um.
     */
    public static function rewriteResponse(Response $response, string $basePath = '', bool $isAdmin = false): Response
    {
        $out = $response;
        $headers = $out->headers();

        foreach ($headers as $hName => $hVal) {
            if (strcasecmp($hName, 'Location') === 0 && $hVal !== '') {
                $rewritten = self::buildPrettyUrl($hVal, $basePath, $isAdmin);
                if ($rewritten !== $hVal) {
                    $out = $out->withHeader($hName, $rewritten);
                }
                break;
            }
        }

        $contentType = (string)($headers['Content-Type'] ?? '');
        $body = $out->body();
        if ($body !== '' && str_contains(strtolower($contentType), 'text/html')) {
            $out = $out->withBody(self::rewriteHtml($body, $basePath, $isAdmin));
        }

        return $out;
    }

    /**
     * Wandelt interne index.php-URLs (href/action) und relative Asset-Pfade im HTML sauber um.
     * Schützt <textarea>- und <pre>-Inhalte, damit Formulardaten/Codebeispiele niemals verändert werden.
     */
    public static function rewriteHtml(string $html, string $basePath = '', bool $isAdmin = false): string
    {
        $base = rtrim($basePath, '/');

        // 1. <textarea> und <pre> temporär schützen
        $placeholders = [];
        $protected = (string)preg_replace_callback(
            '/<(textarea|pre)\b[^>]*>.*?<\/\1>/is',
            static function (array $m) use (&$placeholders): string {
                $key = '__MNC_URL_PROTECT_' . count($placeholders) . '__';
                $placeholders[$key] = $m[0];
                return $key;
            },
            $html
        );

        // 2. href="..." / href='...'
        $protected = (string)preg_replace_callback(
            '/\bhref=(["\'])([^"\']+)\1/i',
            static function (array $m) use ($base, $isAdmin): string {
                $rawAttr = $m[2];
                if (
                    $rawAttr === ''
                    || $rawAttr[0] === '#'
                    || str_starts_with($rawAttr, 'http://')
                    || str_starts_with($rawAttr, 'https://')
                    || str_starts_with($rawAttr, 'mailto:')
                    || str_starts_with($rawAttr, 'tel:')
                    || str_starts_with($rawAttr, 'javascript:')
                    || str_starts_with($rawAttr, '//')
                ) {
                    return $m[0];
                }
                $quote = $m[1];
                $raw = html_entity_decode($rawAttr, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $new = self::rewriteAttributeUrl($raw, $base, $isAdmin, 'href');
                if ($new === $raw) {
                    return $m[0];
                }
                return 'href=' . $quote . htmlspecialchars($new, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $quote;
            },
            $protected
        );

        // 3. action="..." / action='...'
        $protected = (string)preg_replace_callback(
            '/\baction=(["\'])([^"\']+)\1/i',
            static function (array $m) use ($base, $isAdmin): string {
                $rawAttr = $m[2];
                if (
                    $rawAttr === ''
                    || $rawAttr[0] === '#'
                    || str_starts_with($rawAttr, 'http://')
                    || str_starts_with($rawAttr, 'https://')
                    || str_starts_with($rawAttr, '//')
                ) {
                    return $m[0];
                }
                $quote = $m[1];
                $raw = html_entity_decode($rawAttr, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $new = self::rewriteAttributeUrl($raw, $base, $isAdmin, 'action');
                if ($new === $raw) {
                    return $m[0];
                }
                return 'action=' . $quote . htmlspecialchars($new, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $quote;
            },
            $protected
        );

        // 4. src="..." / src='...' (relative Assets/Uploads/Themes für verschachtelte Pretty-URLs absichern)
        $protected = (string)preg_replace_callback(
            '/\bsrc=(["\'])([^"\']+)\1/i',
            static function (array $m) use ($base, $isAdmin): string {
                $rawAttr = $m[2];
                if (
                    $rawAttr === ''
                    || $rawAttr[0] === '/'
                    || str_starts_with($rawAttr, 'http://')
                    || str_starts_with($rawAttr, 'https://')
                    || str_starts_with($rawAttr, 'data:')
                ) {
                    return $m[0];
                }
                $quote = $m[1];
                $raw = html_entity_decode($rawAttr, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $new = self::rewriteAssetPath($raw, $base, $isAdmin);
                if ($new === $raw) {
                    return $m[0];
                }
                return 'src=' . $quote . htmlspecialchars($new, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $quote;
            },
            $protected
        );

        // 5. Inline-CSS url('uploads/...') / url('assets/...') / url('themes/...')
        $protected = (string)preg_replace_callback(
            '/url\(\s*(["\']?)((?:\.\.\/)?(?:assets|themes|uploads)\/[^)\'"]+)\1\s*\)/i',
            static function (array $m) use ($base, $isAdmin): string {
                $quote = $m[1];
                $new = self::rewriteAssetPath($m[2], $base, $isAdmin);
                return 'url(' . $quote . $new . $quote . ')';
            },
            $protected
        );

        // 6. Geschützte Blöcke zurücksetzen
        if ($placeholders !== []) {
            $protected = strtr($protected, $placeholders);
        }

        return $protected;
    }

    /**
     * Übersetzt eine interne MyNextCMS-URL (z. B. index.php?route=forum-topic&id=7) in eine sprechende URL.
     */
    public static function buildPrettyUrl(string $url, string $basePath = '', bool $isAdmin = false): string
    {
        $trimmed = trim($url);
        if (
            $trimmed === ''
            || str_starts_with($trimmed, '#')
            || str_starts_with($trimmed, '//')
            || preg_match('/^[a-z][a-z0-9+\-.]*:/i', $trimmed) === 1
        ) {
            return $url;
        }

        $base = rtrim($basePath, '/');

        // Fragment (#...) sauber abspalten
        $fragment = '';
        $hashPos = strpos($trimmed, '#');
        if ($hashPos !== false) {
            $fragment = substr($trimmed, $hashPos);
            $trimmed = substr($trimmed, 0, $hashPos);
        }

        // Zielkontext (Frontend vs. ACP) bestimmen
        $targetAdmin = $isAdmin;
        $work = $trimmed;
        if (str_starts_with($work, './')) {
            $work = substr($work, 2);
        }

        if ($isAdmin && (str_starts_with($work, '../index.php') || $work === '..' || $work === '../')) {
            $targetAdmin = false;
            $work = str_starts_with($work, '../') ? substr($work, 3) : '';
            if ($work === '') {
                $work = 'index.php';
            }
        } elseif (!$isAdmin && (str_starts_with($work, 'admin/index.php') || $work === 'admin' || $work === 'admin/')) {
            $targetAdmin = true;
            if ($work === 'admin' || $work === 'admin/') {
                return $base . '/admin/dashboard' . $fragment;
            }
            $work = substr($work, 6); // "index.php..."
        }

        if ($work !== 'index.php' && !str_starts_with($work, 'index.php?')) {
            return $url;
        }

        $queryStr = '';
        $qPos = strpos($work, '?');
        if ($qPos !== false) {
            $queryStr = substr($work, $qPos + 1);
        }

        $params = [];
        if ($queryStr !== '') {
            parse_str($queryStr, $params);
        }

        if ($targetAdmin) {
            return self::buildAdminPrettyPath($params, $base) . $fragment;
        }

        return self::buildFrontendPrettyPath($params, $base) . $fragment;
    }

    /**
     * @return array<string, string>
     */
    private static function parseFrontendPath(string $cleanPath): array
    {
        $lower = strtolower($cleanPath);
        if ($lower === 'home') {
            return ['route' => 'home'];
        }
        if ($lower === 'sitemap.xml') {
            return ['route' => 'sitemap-xml'];
        }

        if (preg_match('/^forum\/board\/(\d+)$/i', $cleanPath, $m) === 1) {
            return ['route' => 'forum-board', 'id' => $m[1]];
        }
        if (preg_match('/^forum\/topic\/(\d+)$/i', $cleanPath, $m) === 1) {
            return ['route' => 'forum-topic', 'id' => $m[1]];
        }
        if (preg_match('/^forum\/new-topic\/(\d+)$/i', $cleanPath, $m) === 1) {
            return ['route' => 'forum-new-topic', 'board_id' => $m[1]];
        }
        if (preg_match('/^(news|articles|downloads|profile)\/(\d+)$/i', $cleanPath, $m) === 1) {
            return ['route' => strtolower($m[1]), 'id' => $m[2]];
        }
        if (preg_match('/^pm\/(\d+)$/i', $cleanPath, $m) === 1) {
            return ['route' => 'pm-view', 'id' => $m[1]];
        }
        if (preg_match('/^page\/([a-z0-9_\-]+)$/i', $cleanPath, $m) === 1) {
            return ['route' => 'page', 'slug' => $m[1]];
        }
        if (strcasecmp($cleanPath, 'rss-feeds') === 0) {
            return ['route' => 'rss', 'view' => 'list'];
        }
        if (preg_match('/^rss\/([a-z0-9_\-]+)$/i', $cleanPath, $m) === 1) {
            return ['route' => 'rss', 'feed' => strtolower($m[1])];
        }
        if (preg_match('/^([a-z0-9_\-]+)\/(\d+)$/i', $cleanPath, $m) === 1) {
            return ['route' => Router::normalizeSlug($m[1]), 'id' => $m[2]];
        }
        if (preg_match('/^([a-z0-9_\-]+)$/i', $cleanPath, $m) === 1) {
            return ['route' => Router::normalizeSlug($m[1])];
        }

        // Unbekannter verschachtelter Pfad -> als Route durchreichen (liefert sauber 404)
        return ['route' => $cleanPath];
    }

    /**
     * @return array<string, string>
     */
    private static function parseAdminPath(string $cleanPath): array
    {
        if (preg_match('/^config-section\/([a-z0-9_\-]+)$/i', $cleanPath, $m) === 1) {
            return ['route' => 'config-section', 's' => strtolower($m[1])];
        }
        if (preg_match('/^([a-z0-9_\-]+)\/(\d+)$/i', $cleanPath, $m) === 1) {
            return ['route' => Router::normalizeSlug($m[1]), 'id' => $m[2]];
        }
        if (preg_match('/^([a-z0-9_\-]+)$/i', $cleanPath, $m) === 1) {
            return ['route' => Router::normalizeSlug($m[1])];
        }

        return ['route' => $cleanPath];
    }

    /**
     * @param array<string|int, mixed> $params
     */
    private static function buildFrontendPrettyPath(array $params, string $base): string
    {
        $rawRoute = isset($params['route']) && is_scalar($params['route']) ? trim((string)$params['route']) : '';
        unset($params['route']);

        $route = $rawRoute !== '' ? Router::normalizeSlug($rawRoute) : 'home';

        $path = '';
        if ($route === 'home') {
            $path = $base . '/';
        } elseif ($route === 'sitemap-xml') {
            $path = $base . '/sitemap.xml';
        } elseif (
            in_array($route, ['news', 'articles', 'downloads', 'profile'], true)
            && isset($params['id'])
            && is_scalar($params['id'])
            && ctype_digit((string)$params['id'])
            && (int)$params['id'] > 0
        ) {
            $id = (string)$params['id'];
            unset($params['id']);
            $path = $base . '/' . $route . '/' . $id;
        } elseif (
            $route === 'forum-board'
            && isset($params['id'])
            && is_scalar($params['id'])
            && ctype_digit((string)$params['id'])
            && (int)$params['id'] > 0
        ) {
            $id = (string)$params['id'];
            unset($params['id']);
            $path = $base . '/forum/board/' . $id;
        } elseif (
            $route === 'forum-topic'
            && isset($params['id'])
            && is_scalar($params['id'])
            && ctype_digit((string)$params['id'])
            && (int)$params['id'] > 0
        ) {
            $id = (string)$params['id'];
            unset($params['id']);
            $path = $base . '/forum/topic/' . $id;
        } elseif (
            $route === 'forum-new-topic'
            && isset($params['board_id'])
            && is_scalar($params['board_id'])
            && ctype_digit((string)$params['board_id'])
            && (int)$params['board_id'] > 0
        ) {
            $bid = (string)$params['board_id'];
            unset($params['board_id']);
            $path = $base . '/forum/new-topic/' . $bid;
        } elseif (
            $route === 'pm-view'
            && isset($params['id'])
            && is_scalar($params['id'])
            && ctype_digit((string)$params['id'])
            && (int)$params['id'] > 0
        ) {
            $id = (string)$params['id'];
            unset($params['id']);
            $path = $base . '/pm/' . $id;
        } elseif (
            $route === 'page'
            && isset($params['slug'])
            && is_scalar($params['slug'])
            && preg_match('/^[a-z0-9_\-]+$/i', (string)$params['slug']) === 1
        ) {
            $slug = (string)$params['slug'];
            unset($params['slug']);
            $path = $base . '/page/' . rawurlencode($slug);
        } elseif (
            $route === 'rss'
            && isset($params['view'])
            && is_scalar($params['view'])
            && strtolower((string)$params['view']) === 'list'
        ) {
            unset($params['view']);
            $path = $base . '/rss-feeds';
        } elseif (
            $route === 'rss'
            && isset($params['feed'])
            && is_scalar($params['feed'])
            && preg_match('/^[a-z0-9_\-]+$/i', (string)$params['feed']) === 1
        ) {
            $feed = strtolower((string)$params['feed']);
            unset($params['feed']);
            $path = $base . '/rss/' . rawurlencode($feed);
        } else {
            $path = $base . '/' . rawurlencode($route);
        }

        if ($params !== []) {
            $path .= '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }
        return $path;
    }

    /**
     * @param array<string|int, mixed> $params
     */
    private static function buildAdminPrettyPath(array $params, string $base): string
    {
        $rawRoute = isset($params['route']) && is_scalar($params['route']) ? trim((string)$params['route']) : '';
        unset($params['route']);

        $route = $rawRoute !== '' ? Router::normalizeSlug($rawRoute) : 'dashboard';
        if ($route === 'home') {
            $route = 'dashboard';
        }

        if (
            $route === 'config-section'
            && isset($params['s'])
            && is_scalar($params['s'])
            && preg_match('/^[a-z0-9_\-]+$/i', (string)$params['s']) === 1
        ) {
            $sec = strtolower((string)$params['s']);
            unset($params['s']);
            $path = $base . '/admin/config-section/' . rawurlencode($sec);
        } elseif (
            in_array($route, ['content-edit', 'user-edit'], true)
            && isset($params['id'])
            && is_scalar($params['id'])
            && ctype_digit((string)$params['id'])
            && (int)$params['id'] > 0
        ) {
            $id = (string)$params['id'];
            unset($params['id']);
            $path = $base . '/admin/' . $route . '/' . $id;
        } else {
            $path = $base . '/admin/' . rawurlencode($route);
        }

        if ($params !== []) {
            $path .= '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }
        return $path;
    }

    private static function rewriteAttributeUrl(string $raw, string $base, bool $isAdmin, string $attr): string
    {
        $trimmed = trim($raw);
        if (
            $trimmed === ''
            || str_starts_with($trimmed, '#')
            || str_starts_with($trimmed, '//')
            || preg_match('/^[a-z][a-z0-9+\-.]*:/i', $trimmed) === 1
        ) {
            return $raw;
        }

        // Bei <form action="index.php"> (ohne ?route=...) root-relatives /index.php behalten,
        // damit GET-Filter/Suchformulare mit <input type="hidden" name="route"> auf verschachtelten URLs sicher funktionieren.
        if ($attr === 'action') {
            if ($trimmed === 'index.php') {
                return $base . ($isAdmin ? '/admin/index.php' : '/index.php');
            }
            if ($isAdmin && $trimmed === '../index.php') {
                return $base . '/index.php';
            }
        }

        $pretty = self::buildPrettyUrl($trimmed, $base, $isAdmin);
        if ($pretty !== $trimmed) {
            return $pretty;
        }

        if ($attr === 'href') {
            return self::rewriteAssetPath($trimmed, $base, $isAdmin);
        }

        return $raw;
    }

    private static function rewriteAssetPath(string $raw, string $base, bool $isAdmin): string
    {
        $trimmed = trim($raw);
        if (
            $trimmed === ''
            || str_starts_with($trimmed, '/')
            || str_starts_with($trimmed, '#')
            || str_starts_with($trimmed, 'data:')
            || preg_match('/^[a-z][a-z0-9+\-.]*:/i', $trimmed) === 1
        ) {
            return $raw;
        }

        if ($isAdmin && preg_match('/^\.\.\/(assets|themes|uploads)\//i', $trimmed) === 1) {
            return $base . '/' . substr($trimmed, 3);
        }

        if (preg_match('/^(assets|themes|uploads)\//i', $trimmed) === 1) {
            return $base . '/' . $trimmed;
        }

        return $raw;
    }

    private static function extractPathFromRequestUri(Request $request, bool $isAdmin): string
    {
        $uri = $request->uri();
        if ($uri === '' || $uri === '/') {
            return '';
        }
        $uriPath = (string)(parse_url($uri, PHP_URL_PATH) ?? '');
        if ($uriPath === '' || $uriPath === '/') {
            return '';
        }

        $base = self::detectBasePath($request, $isAdmin);
        if ($base !== '' && str_starts_with($uriPath, $base)) {
            $uriPath = substr($uriPath, strlen($base));
        }

        if ($isAdmin) {
            if (str_starts_with($uriPath, '/admin/')) {
                $uriPath = substr($uriPath, 7);
            } elseif ($uriPath === '/admin') {
                return '';
            } else {
                return '';
            }
        }

        $trimmed = trim($uriPath, '/');
        if ($trimmed === '' || strcasecmp($trimmed, 'index.php') === 0) {
            return '';
        }

        return $trimmed;
    }
}
