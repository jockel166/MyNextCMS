<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\PopupGenerator;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * Zentrale Konfigurations-, Sound-, Rechte-, Erkennungs- & Rendering-Schicht für
 * AddOn #20 „Popup Generator 2.0“ (100 % Clean-Room, PHP 8.5, 0 Core-Patches).
 */
final class PopupService
{
    public const string CONFIG_GROUP = 'plugin_popup_generator';
    public const string CONFIG_KEY   = 'plug_popup_config';
    public const string UPLOAD_REL   = 'uploads/popup';

    /** @var list<string> */
    public const array ALLOWED_AUDIO_EXTS = ['mp3', 'ogg', 'wav', 'm4a'];

    /**
     * @return array<string, string>
     */
    public static function soundPresets(): array
    {
        return [
            'uploads/popup/Ring.mp3' => 'Standard: Ring.mp3',
            'uploads/popup/1.mp3'    => '1. "Hallo, Sie haben Post" (Kaya Yanar)',
            'uploads/popup/2.mp3'    => '2. "Sie haben Post" (AOL-Stimme)',
            'uploads/popup/3.mp3'    => '3. "Neue Nachricht"',
            'uploads/popup/4.mp3'    => '4. "Neue Nachrichten liegen auf dem Server"',
            'uploads/popup/5.mp3'    => '5. "There is one message..."',
            'uploads/popup/6.mp3'    => '6. "Brücke an Captain. Es kommt eine Nachricht herein"',
            'uploads/popup/7.mp3'    => '7. "Hey, du hest Post kregen"',
            'uploads/popup/8.mp3'    => '8. "I got mail"',
            'uploads/popup/9.mp3'    => '9. "You\'ve got mail"',
            'uploads/popup/10.mp3'   => '10. "Master, I have mail for you"',
            'uploads/popup/11.mp3'   => '11. "Post ist daar"',
            'uploads/popup/12.mp3'   => '12. "Achtung! SMS von der Ostfront"',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function muteStyleOptions(): array
    {
        return [
            'speaker' => 'Lautsprecher (Standard Smaragd)',
            'note'    => 'Musiknote (Kompakt)',
            'bell'    => 'Glocke (Klassisch)',
            'pill'    => 'Text-Pill „Stumm / Ton“',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return [
            'popup_enable'              => true,
            'popup_im'                  => true,
            'popup_sound_im'            => 'uploads/popup/Ring.mp3',
            'popup_sound_user_override' => true,
            'popup_soundrepeat'         => false,
            'popup_sound_startposition' => 0,
            'popup_sound_volume'        => 100,
            'popup_sound_mute_style'    => 'speaker',
            'popup_forumposts'          => true,
            'popup_register'            => true,
            'popup_width'               => 210,
            'popup_vpos'                => 90,
            'popup_hpos'                => 12,
            'popup_fade_ms'             => 1800,
            'popup_register_title'      => 'Noch nicht registriert...',
            'popup_register_text'       => 'Sie sind noch nicht registriert! Einige Bereiche werden für Sie nicht zugänglich sein.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getConfig(Config $config): array
    {
        $def = self::defaultConfig();
        $stored = $config->get(self::CONFIG_KEY, null);
        return is_array($stored) ? array_merge($def, $stored) : $def;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function saveConfig(Database $db, Config $config, array $data): void
    {
        $merged = array_merge(self::defaultConfig(), $data);
        $config->save($db, self::CONFIG_KEY, $merged, self::CONFIG_GROUP);
    }

    /**
     * Validiert einen lokalen relativen Audio-Pfad (0 Path-Traversal, nur Audio-Endungen).
     */
    public static function sanitizeAudioPath(string $raw): string
    {
        $p = str_replace('\\', '/', trim($raw));
        $p = ltrim($p, '/');
        if ($p === '' || str_contains($p, '..') || str_contains($p, "\0")) {
            return '';
        }
        if (preg_match('#^[a-zA-Z0-9._/\-]+$#', $p) !== 1) {
            return '';
        }
        $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_AUDIO_EXTS, true)) {
            return '';
        }
        // Nur Dateien unter uploads/ oder assets/ zulassen
        if (!str_starts_with($p, 'uploads/') && !str_starts_with($p, 'assets/')) {
            return '';
        }
        return $p;
    }

    /**
     * Prüft, ob die konfigurierte Audio-Datei lokal existiert (sicher via realpath).
     */
    public static function audioFileExists(string $relPath): bool
    {
        $clean = self::sanitizeAudioPath($relPath);
        if ($clean === '') {
            return false;
        }
        $root = self::webRoot();
        $full = $root . '/' . $clean;
        if (!is_file($full)) {
            return false;
        }
        $realRoot = realpath($root);
        $realFile = realpath($full);
        if ($realRoot === false || $realFile === false) {
            return false;
        }
        $realRootNorm = str_replace('\\', '/', rtrim($realRoot, '/\\')) . '/';
        $realFileNorm = str_replace('\\', '/', $realFile);
        return str_starts_with($realFileNorm, $realRootNorm);
    }

    public static function webRoot(): string
    {
        return str_replace('\\', '/', dirname(__DIR__, 2));
    }

    /**
     * Stellt den geschützten Upload-Ordner `uploads/popup/` inkl. Apache-2.4-`.htaccess` sicher.
     */
    public static function ensureUploadDir(): string
    {
        $dir = self::webRoot() . '/' . self::UPLOAD_REL;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $ht = $dir . '/.htaccess';
        if (is_dir($dir) && !is_file($ht)) {
            $rules = "<FilesMatch \"\\.(php|phtml|phar|cgi|pl|sh|js|html|htm|svg)$\">\n"
                . "    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n"
                . "    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n"
                . "</FilesMatch>\nOptions -Indexes\n";
            @file_put_contents($ht, $rules);
        }
        $idx = $dir . '/index.html';
        if (is_dir($dir) && !is_file($idx)) {
            @file_put_contents($idx, '');
        }
        return $dir;
    }

    /**
     * Verarbeitet einen sicheren Audio-Upload im ACP nach `uploads/popup/`.
     *
     * @param array<string, mixed> $file
     * @return array{ok: bool, path: string, error: string}
     */
    public static function handleAudioUpload(array $file): array
    {
        $errCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => '', 'error' => 'Upload fehlgeschlagen (Fehlercode ' . $errCode . ').'];
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $origName = (string)($file['name'] ?? '');
        $size = (int)($file['size'] ?? 0);
        if ($tmp === '' || !is_file($tmp) || $size <= 0 || $size > 5 * 1024 * 1024) {
            return ['ok' => false, 'path' => '', 'error' => 'Audio-Datei muss zwischen 1 Byte und 5 MB groß sein.'];
        }
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_AUDIO_EXTS, true)) {
            return ['ok' => false, 'path' => '', 'error' => 'Erlaubt sind ausschließlich MP3, OGG, WAV und M4A.'];
        }
        if (function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi !== false) {
                $mime = (string)@finfo_file($fi, $tmp);
                $allowedMimes = [
                    'audio/mpeg', 'audio/mp3', 'audio/ogg', 'application/ogg',
                    'audio/wav', 'audio/x-wav', 'audio/mp4', 'audio/x-m4a', 'video/mp4', 'application/octet-stream',
                ];
                if ($mime !== '' && !in_array($mime, $allowedMimes, true) && !str_starts_with($mime, 'audio/')) {
                    return ['ok' => false, 'path' => '', 'error' => 'Ungültiger Audio-MIME-Typ (' . $mime . ').'];
                }
            }
        }

        $base = preg_replace('/[^a-zA-Z0-9._\-]+/', '_', pathinfo($origName, PATHINFO_FILENAME)) ?? 'sound';
        $base = trim($base, '._-');
        if ($base === '') {
            $base = 'sound_' . date('Ymd_His');
        }
        $fileName = substr($base, 0, 60) . '.' . $ext;
        $dir = self::ensureUploadDir();
        $dest = $dir . '/' . $fileName;
        if (!@move_uploaded_file($tmp, $dest)) {
            if (!@copy($tmp, $dest)) {
                return ['ok' => false, 'path' => '', 'error' => 'Zieldatei konnte nicht gespeichert werden.'];
            }
        }
        @chmod($dest, 0644);
        return ['ok' => true, 'path' => self::UPLOAD_REL . '/' . $fileName, 'error' => ''];
    }

    /**
     * Listet alle vorhandenen Audio-Dateien in `uploads/popup/`.
     *
     * @return list<string>
     */
    public static function listUploadedSounds(): array
    {
        $dir = self::webRoot() . '/' . self::UPLOAD_REL;
        if (!is_dir($dir)) {
            return [];
        }
        $out = [];
        foreach (scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (in_array($ext, self::ALLOWED_AUDIO_EXTS, true) && is_file($dir . '/' . $f)) {
                $out[] = self::UPLOAD_REL . '/' . $f;
            }
        }
        natcasesort($out);
        return array_values($out);
    }

    /**
     * Ermittelt das aktiv anzuzeigende Popup (max. 1 pro Seitenaufruf, strikte Priorität)
     * und gibt das vollständige HTML+CSS+JS (inkl. langsamem Ausblenden & HTML5-Audio) zurück.
     */
    public static function renderFrontendPopup(App $app, string $route): string
    {
        $cfg = self::getConfig($app->config());
        if (empty($cfg['popup_enable'])) {
            return '';
        }

        $user = $app->auth()->user();
        $db = $app->db();
        $popup = null;

        if ($user === null) {
            // 1) Registrierungs-Popup für Gäste (nicht auf Login/Registrierung)
            if (!empty($cfg['popup_register']) && !in_array($route, ['register', 'login', 'forgot-password', 'reset-password'], true)) {
                $regTitle = trim((string)($cfg['popup_register_title'] ?? '')) ?: 'Noch nicht registriert...';
                $regText  = trim((string)($cfg['popup_register_text'] ?? '')) ?: 'Sie sind noch nicht registriert! Einige Bereiche werden für Sie nicht zugänglich sein.';
                $popup = [
                    'type'       => 'register',
                    'dismissKey' => '',
                    'title'      => $regTitle,
                    'body'       => $regText,
                    'ctaLabel'   => 'Zur Registrierung',
                    'ctaUrl'     => 'index.php?route=register',
                    'sound'      => '',
                ];
            }
        } else {
            $uid = (int)($user['id'] ?? 0);

            // 2) PN-Popup (höchste Priorität für eingeloggte Benutzer, nicht im PN-Center)
            if (!empty($cfg['popup_im']) && $uid > 0 && !str_starts_with($route, 'pm')) {
                try {
                    $pmRow = $db->fetchOne(
                        'SELECT COUNT(*) AS cnt, COALESCE(MAX(id), 0) AS max_id FROM '
                        . $db->table('private_messages')
                        . ' WHERE recipient_id = ? AND is_read = 0 AND deleted_by_recipient = 0',
                        [$uid]
                    );
                    $unreadPm = (int)($pmRow['cnt'] ?? 0);
                    $maxPmId  = (int)($pmRow['max_id'] ?? 0);
                    if ($unreadPm > 0) {
                        $soundPath = self::resolveUserPmSound($cfg, $user);
                        $popup = [
                            'type'       => 'pm',
                            'dismissKey' => '',
                            'title'      => $unreadPm === 1 ? 'Neue Private Nachricht' : $unreadPm . ' neue Private Nachrichten',
                            'body'       => $unreadPm === 1
                                ? 'Sie haben eine ungelesene Private Nachricht in Ihrem Postfach.'
                                : 'Sie haben ' . $unreadPm . ' ungelesene Private Nachrichten in Ihrem Postfach.',
                            'ctaLabel'   => 'Zum Postfach',
                            'ctaUrl'     => 'index.php?route=pm',
                            'sound'      => $soundPath,
                        ];
                    }
                } catch (\Throwable) {
                    // Kein Fehler bei fehlender Tabelle
                }
            }

            // 3) Neue-Forenbeiträge-Popup (nur wenn kein PN-Popup aktiv & nicht im Forum)
            if ($popup === null && !empty($cfg['popup_forumposts']) && $uid > 0 && !str_starts_with($route, 'forum')) {
                $newPosts = self::countNewForumPostsForUser($app, $user);
                if ($newPosts['count'] > 0) {
                    $cnt = $newPosts['count'];
                    $popup = [
                        'type'       => 'forum',
                        'dismissKey' => 'mnc_pop_forum_' . $uid . '_' . $newPosts['max_id'],
                        'title'      => 'Neue Forenbeiträge',
                        'body'       => $cnt === 1
                            ? 'Es gibt 1 neuen Forenbeitrag seit Ihrem letzten Besuch.'
                            : 'Es gibt ' . $cnt . ' neue Forenbeiträge seit Ihrem letzten Besuch.',
                        'ctaLabel'   => 'Zum Forum',
                        'ctaUrl'     => 'index.php?route=forum',
                        'sound'      => '',
                    ];
                }
            }
        }

        if ($popup === null) {
            return '';
        }

        return self::renderPopupMarkup($popup, $cfg);
    }

    /**
     * Löst den gültigen PN-Sound-Pfad auf (User-Profil `pn_sound` 1–12 falls vorhanden, sonst ACP-Standard).
     *
     * @param array<string, mixed> $cfg
     * @param array<string, mixed> $user
     */
    public static function resolveUserPmSound(array $cfg, array $user): string
    {
        if (!empty($cfg['popup_sound_user_override'])) {
            $uSound = (int)($user['pn_sound'] ?? 0);
            if ($uSound === 0 && array_key_exists('pn_sound', $user)) {
                return ''; // Benutzer hat PN-Sound bewusst auf „Aus“ gestellt
            }
            if ($uSound >= 1 && $uSound <= 12) {
                $cand = self::UPLOAD_REL . '/' . $uSound . '.mp3';
                if (self::audioFileExists($cand)) {
                    return $cand;
                }
            }
        }
        $acpSound = self::sanitizeAudioPath((string)($cfg['popup_sound_im'] ?? ''));
        return ($acpSound !== '' && self::audioFileExists($acpSound)) ? $acpSound : '';
    }

    /**
     * Zählt ungelesene / neue Forenbeiträge unter strikter Beachtung der Board-Leserechte.
     *
     * @param array<string, mixed> $user
     * @return array{count: int, max_id: int}
     */
    private static function countNewForumPostsForUser(App $app, array $user): array
    {
        $db = $app->db();
        $uid = (int)($user['id'] ?? 0);
        if ($uid <= 0) {
            return ['count' => 0, 'max_id' => 0];
        }
        $prevVisit = isset($_SESSION['mnc_pop_prev_visit']) ? (int)$_SESSION['mnc_pop_prev_visit'] : 0;
        $lastLogin = (int)($user['last_login_at'] ?? 0);
        $since = $prevVisit > 0 ? $prevVisit : ($lastLogin > 0 ? $lastLogin : (time() - 86400));

        try {
            $boards = $db->fetchAll('SELECT id, min_role_read FROM ' . $db->table('forum_boards') . ' WHERE is_category = 0');
            $isMain = !empty($user['is_main_admin']);
            $uRole = $app->roles()->findBySlug((string)($user['role_slug'] ?? 'user'));
            $uLvl = $uRole !== null ? (int)$uRole['level'] : 10;

            $allowedIds = [];
            foreach ($boards as $b) {
                $minSlug = strtolower(trim((string)($b['min_role_read'] ?? 'guest')));
                if ($isMain || $minSlug === '' || $minSlug === 'guest') {
                    $allowedIds[] = (int)$b['id'];
                    continue;
                }
                $rRole = $app->roles()->findBySlug($minSlug);
                $rLvl = $rRole !== null ? (int)$rRole['level'] : 10;
                if ($uLvl >= $rLvl) {
                    $allowedIds[] = (int)$b['id'];
                }
            }
            if ($allowedIds === []) {
                return ['count' => 0, 'max_id' => 0];
            }

            $ph = implode(',', array_fill(0, count($allowedIds), '?'));
            $params = array_merge([$uid, $since], $allowedIds);
            $row = $db->fetchOne(
                'SELECT COUNT(*) AS cnt, COALESCE(MAX(id), 0) AS max_id FROM '
                . $db->table('forum_posts')
                . " WHERE author_id != ? AND created_at > ? AND board_id IN ({$ph})",
                $params
            );
            return [
                'count'  => (int)($row['cnt'] ?? 0),
                'max_id' => (int)($row['max_id'] ?? 0),
            ];
        } catch (\Throwable) {
            return ['count' => 0, 'max_id' => 0];
        }
    }

    /**
     * Erzeugt das Clean-Room HTML + CSS + Vanilla-JS für das Popup inkl.
     * langsamem Ausblenden (Fade-Out) beim Bestätigen & Smartphone-Toast.
     *
     * @param array{type: string, dismissKey: string, title: string, body: string, ctaLabel: string, ctaUrl: string, sound: string} $popup
     * @param array<string, mixed> $cfg
     */
    public static function renderPopupMarkup(array $popup, array $cfg, bool $isPreview = false): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $width   = max(180, min(420, (int)($cfg['popup_width'] ?? 210)));
        $top     = max(0, min(800, (int)($cfg['popup_vpos'] ?? 90)));
        $left    = max(0, min(1200, (int)($cfg['popup_hpos'] ?? 12)));
        $fadeMs  = max(200, min(5000, (int)($cfg['popup_fade_ms'] ?? 1800)));
        $volume  = max(1, min(100, (int)($cfg['popup_sound_volume'] ?? 100)));
        $startS  = max(0, min(600, (int)($cfg['popup_sound_startposition'] ?? 0)));
        $repeat  = !empty($cfg['popup_soundrepeat']);
        $mStyle  = (string)($cfg['popup_sound_mute_style'] ?? 'speaker');
        $sound   = $popup['sound'];

        $iconSvg = match ($popup['type']) {
            'pm'    => self::mailIconSvg(),
            'forum' => self::forumIconSvg(),
            default => self::registerIconSvg(),
        };

        $audioHtml = '';
        $muteBtnHtml = '';
        if ($sound !== '') {
            $audioHtml = '<audio id="mnc-pop-audio" preload="auto"' . ($repeat ? ' loop' : '') . '>'
                . '<source src="' . $e($sound) . '"></audio>';
            $muteLbl = $mStyle === 'pill' ? '<span data-mnc-pop-mlbl>Ton an</span>' : '';
            $muteIcon = self::muteIconSvg($mStyle, false);
            $muteBtnHtml = '<button type="button" class="mnc-pop-mbtn" id="mnc-pop-mute" title="Ton stummschalten / einschalten" aria-label="Ton umschalten">'
                . $muteIcon . $muteLbl . '</button>';
        }

        $dismissJson = json_encode($popup['dismissKey'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '""';
        $previewAttr = $isPreview ? ' data-preview="1"' : '';

        return '<style>'
            . '.mnc-pop-box{position:fixed;z-index:960;width:' . $width . 'px;top:' . $top . 'px;left:' . $left . 'px;'
            . 'background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);border:1px solid #9cc9aa;'
            . 'border-radius:7px;box-shadow:0 6px 20px rgba(0,0,0,.32);overflow:hidden;'
            . 'opacity:1;transform:none;'
            . 'transition:opacity ' . $fadeMs . 'ms ease,transform ' . $fadeMs . 'ms ease;font-size:11.5px;line-height:1.45;}'
            . '.mnc-pop-box.is-anchored{position:absolute;}'
            . '.mnc-pop-box.is-fading{opacity:0 !important;transform:translateY(-8px) scale(.95) !important;pointer-events:none;}'
            . '.mnc-pop-head{background:linear-gradient(180deg,#ebf7ef 0%,#d7efe0 100%);color:#14532d;padding:7px 9px;'
            . 'border-bottom:1px solid #bcdcc6;display:flex;align-items:center;justify-content:space-between;gap:6px;font-weight:800;font-size:12px;}'
            . '.mnc-pop-head-t{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#14532d;}'
            . '.mnc-pop-x{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border:none;'
            . 'background:transparent;padding:0;cursor:pointer;flex-shrink:0;transition:transform .14s;}'
            . '.mnc-pop-x:hover{transform:scale(1.14);}'
            . '.mnc-pop-body{padding:14px 12px 16px;text-align:center;background:var(--mnc-surface,#fff);}'
            . '.mnc-pop-txt{margin:0 0 6px;font-size:11.5px;color:var(--mnc-text,#1e293b);line-height:1.42;word-wrap:break-word;overflow-wrap:anywhere;}'
            . '.mnc-pop-cta{display:inline-block;margin:2px 0 10px;color:#14532d !important;font-weight:800;font-size:12px;'
            . 'text-decoration:none !important;}'
            . '.mnc-pop-cta:hover{color:#15803d !important;text-decoration:underline !important;}'
            . '.mnc-pop-icon{margin:2px auto 0;display:flex;align-items:center;justify-content:center;}'
            . '.mnc-pop-mbtn{display:inline-flex;align-items:center;justify-content:center;gap:4px;padding:3px 8px;border-radius:999px;'
            . 'border:1px solid #cbd5e1;background:#f4faf6;color:#15803d;font-size:10.5px;font-weight:700;cursor:pointer;margin-top:8px;}'
            . '.mnc-pop-mbtn.is-muted{color:#dc2626;border-color:#fca5a5;background:#fef2f2;}'
            . 'html[data-mode="dark"] .mnc-pop-box{background:#111b15;border-color:#2d523a;color:#e5f2ea;}'
            . 'html[data-mode="dark"] .mnc-pop-head{background:linear-gradient(180deg,#1a3324 0%,#14281c 100%);border-bottom-color:#264532;color:#bbf7d0;}'
            . 'html[data-mode="dark"] .mnc-pop-head-t{color:#bbf7d0;}'
            . 'html[data-mode="dark"] .mnc-pop-body{background:#111b15;}'
            . 'html[data-mode="dark"] .mnc-pop-txt{color:#d7e9dd;}'
            . 'html[data-mode="dark"] .mnc-pop-cta{color:#4ade80 !important;}'
            . 'html[data-mode="dark"] .mnc-pop-mbtn{background:#1a2b21;border-color:#2d4a38;color:#4ade80;}'
            . '@media(max-width:900px){.mnc-pop-box,.mnc-pop-box.is-anchored{position:fixed !important;top:auto !important;left:10px !important;right:10px !important;bottom:12px !important;'
            . 'width:auto !important;max-width:min(380px,calc(100vw - 20px)) !important;margin:0 auto !important;box-sizing:border-box !important;}}'
            . '</style>'
            . '<aside id="mnc-popup-gen" class="mnc-pop-box mnc-pop-' . $e($popup['type']) . '" role="dialog" aria-live="polite" aria-label="' . $e($popup['title']) . '"' . $previewAttr . '>'
            . '<div class="mnc-pop-head">'
            . '<span class="mnc-pop-head-t">' . $e($popup['title']) . '</span>'
            . '<button type="button" class="mnc-pop-x" data-mnc-pop-close title="Schließen" aria-label="Schließen">' . self::closeBadgeSvg() . '</button>'
            . '</div>'
            . '<div class="mnc-pop-body">'
            . '<p class="mnc-pop-txt">' . $e($popup['body']) . '</p>'
            . '<a class="mnc-pop-cta" href="' . $e($popup['ctaUrl']) . '" data-mnc-pop-cta>' . $e($popup['ctaLabel']) . '</a>'
            . '<div class="mnc-pop-icon"><a href="' . $e($popup['ctaUrl']) . '" data-mnc-pop-cta title="' . $e($popup['ctaLabel']) . '">' . $iconSvg . '</a></div>'
            . $muteBtnHtml . $audioHtml
            . '</div></aside>'
            . '<script>(function(){'
            . 'var box=document.getElementById("mnc-popup-gen");if(!box)return;'
            . 'var isPrev=box.getAttribute("data-preview")==="1";'
            . 'var key=' . $dismissJson . ';'
            . 'if(!isPrev&&key){try{if(window.sessionStorage&&sessionStorage.getItem(key)==="1"){box.remove();return;}}catch(e){}}'
            . 'if(!isPrev){'
            . '  var anchor=document.querySelector(".mnc-mng-shell, .mnc-classic-shell, .mnc-portal, .mnc-container");'
            . '  var syncPos=function(){'
            . '    var vw=Math.min(window.innerWidth||9999,document.documentElement.clientWidth||9999);'
            . '    if(vw<=900){'
            . '      if(box.parentNode!==document.body){document.body.appendChild(box);}'
            . '      box.classList.remove("is-anchored");'
            . '      var vv=window.visualViewport;'
            . '      var visW=vv?Math.floor(vv.width):vw;'
            . '      var offL=vv?Math.floor(vv.offsetLeft):0;'
            . '      var maxW=Math.max(220,Math.min(380,visW-20));'
            . '      var xL=Math.max(10,offL+Math.floor((visW-maxW)/2));'
            . '      box.style.setProperty("position","fixed","important");'
            . '      box.style.setProperty("left",xL+"px","important");'
            . '      box.style.setProperty("right","auto","important");'
            . '      box.style.setProperty("width",maxW+"px","important");'
            . '      box.style.setProperty("max-width",(visW-20)+"px","important");'
            . '    }else if(anchor){'
            . '      box.style.removeProperty("position");box.style.removeProperty("left");box.style.removeProperty("right");box.style.removeProperty("width");box.style.removeProperty("max-width");'
            . '      if(getComputedStyle(anchor).position==="static"){anchor.style.position="relative";}'
            . '      if(box.parentNode!==anchor){anchor.appendChild(box);}'
            . '      box.classList.add("is-anchored");'
            . '    }'
            . '  };'
            . '  syncPos();'
            . '  window.addEventListener("resize",syncPos,{passive:true});'
            . '  window.addEventListener("orientationchange",syncPos,{passive:true});'
            . '  if(window.visualViewport){window.visualViewport.addEventListener("resize",syncPos,{passive:true});window.visualViewport.addEventListener("scroll",syncPos,{passive:true});}'
            . '}'
            . 'var aud=document.getElementById("mnc-pop-audio");'
            . 'var mbtn=document.getElementById("mnc-pop-mute");'
            . 'var stopAudio=function(){if(!aud)return;try{aud.pause();aud.currentTime=0;}catch(e){}};'
            . 'if(aud){'
            . '  aud.volume=' . number_format($volume / 100, 2, '.', '') . ';'
            . '  var startAt=' . $startS . ';'
            . '  var tryPlay=function(){try{if(startAt>0&&aud.readyState>=1){aud.currentTime=startAt;}var p=aud.play();if(p&&p.catch){p.catch(function(){if(mbtn)mbtn.classList.add("is-muted");});}}catch(e){}};'
            . '  if(startAt>0){aud.addEventListener("loadedmetadata",function(){try{aud.currentTime=startAt;}catch(e){}tryPlay();},{once:true});}else{tryPlay();}'
            . '  if(mbtn){mbtn.addEventListener("click",function(){if(aud.paused||aud.muted){aud.muted=false;mbtn.classList.remove("is-muted");try{aud.play();}catch(e){}var l=mbtn.querySelector("[data-mnc-pop-mlbl]");if(l)l.textContent="Ton an";}else{aud.muted=true;aud.pause();mbtn.classList.add("is-muted");var l2=mbtn.querySelector("[data-mnc-pop-mlbl]");if(l2)l2.textContent="Stumm";}});}'
            . '}'
            . 'var fadeClose=function(e){'
            . '  if(e)e.preventDefault();'
            . '  if(box.classList.contains("is-fading"))return;'
            . '  stopAudio();'
            . '  if(!isPrev&&key){try{if(window.sessionStorage)sessionStorage.setItem(key,"1");}catch(ex){}}'
            . '  box.classList.add("is-fading");'
            . '  setTimeout(function(){if(box&&box.parentNode)box.parentNode.removeChild(box);},' . ($fadeMs + 40) . ');'
            . '};'
            . 'var closes=box.querySelectorAll("[data-mnc-pop-close]");'
            . 'for(var i=0;i<closes.length;i++){closes[i].addEventListener("click",fadeClose);}'
            . 'var ctas=box.querySelectorAll("[data-mnc-pop-cta]");'
            . 'for(var j=0;j<ctas.length;j++){ctas[j].addEventListener("click",function(){stopAudio();if(!isPrev&&key){try{if(window.sessionStorage)sessionStorage.setItem(key,"1");}catch(ex){}}});}'
            . '})();</script>';
    }

    public static function closeBadgeSvg(): string
    {
        return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
            . '<defs><radialGradient id="mncPopCloseG" cx="35%" cy="30%" r="70%"><stop offset="0%" stop-color="#f87171"/><stop offset="55%" stop-color="#dc2626"/><stop offset="100%" stop-color="#991b1b"/></radialGradient></defs>'
            . '<circle cx="12" cy="12" r="10.5" fill="url(#mncPopCloseG)" stroke="#7f1d1d" stroke-width="1"/>'
            . '<path d="M8.5 8.5l7 7M15.5 8.5l-7 7" stroke="#fff" stroke-width="2.6" stroke-linecap="round"/>'
            . '</svg>';
    }

    public static function mailIconSvg(): string
    {
        return '<svg width="36" height="36" viewBox="0 0 36 36" fill="none" aria-hidden="true">'
            . '<rect x="3" y="7" width="30" height="22" rx="3.5" fill="#fef3c7" stroke="#d97706" stroke-width="2"/>'
            . '<path d="M4.5 9.5L18 20l13.5-10.5" stroke="#b45309" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'
            . '<circle cx="28" cy="10" r="4.5" fill="#16a34a" stroke="#fff" stroke-width="1.5"/>'
            . '</svg>';
    }

    public static function forumIconSvg(): string
    {
        return '<svg width="36" height="36" viewBox="0 0 36 36" fill="none" aria-hidden="true">'
            . '<path d="M30 22a3 3 0 0 1-3 3H12l-6 5V9a3 3 0 0 1 3-3h18a3 3 0 0 1 3 3z" fill="#dcfce7" stroke="#15803d" stroke-width="2" stroke-linejoin="round"/>'
            . '<path d="M12 13h12M12 18h8" stroke="#14532d" stroke-width="2.2" stroke-linecap="round"/>'
            . '</svg>';
    }

    public static function registerIconSvg(): string
    {
        return '<svg width="38" height="38" viewBox="0 0 38 38" fill="none" aria-hidden="true">'
            . '<defs><linearGradient id="mncPopPenB" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#e2e8f0"/><stop offset="50%" stop-color="#94a3b8"/><stop offset="100%" stop-color="#334155"/></linearGradient>'
            . '<radialGradient id="mncPopPenTip" cx="40%" cy="35%" r="65%"><stop offset="0%" stop-color="#fef08a"/><stop offset="100%" stop-color="#eab308"/></radialGradient></defs>'
            . '<path d="M6 31l3.2-9.5L24.5 6.2a3.6 3.6 0 0 1 5.1 0l1.2 1.2a3.6 3.6 0 0 1 0 5.1L15.5 27.8 6 31z" fill="url(#mncPopPenB)" stroke="#1e293b" stroke-width="1.6" stroke-linejoin="round"/>'
            . '<path d="M22.5 8.2l6.3 6.3" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/>'
            . '<circle cx="28.8" cy="8.8" r="3.4" fill="url(#mncPopPenTip)" stroke="#ca8a04" stroke-width="1.2"/>'
            . '<path d="M6 31l4.8-1.6-3.2-3.2L6 31z" fill="#0f172a"/>'
            . '</svg>';
    }

    public static function muteIconSvg(string $style, bool $muted): string
    {
        if ($style === 'note') {
            return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>';
        }
        if ($style === 'bell') {
            return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>';
        }
        return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>'
            . ($muted
                ? '<line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/>'
                : '<path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>')
            . '</svg>';
    }
}
