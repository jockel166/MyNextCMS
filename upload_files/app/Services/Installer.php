<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Schema;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Version;
use MyNextCMS\Models\Faq;
use MyNextCMS\Models\Group;
use MyNextCMS\Models\Navigation;
use MyNextCMS\Models\User;

/**
 * Kernlogik des Web-Installers (Systemprüfung, DB-Setup, Hauptadmin, Standard-Seeds & config.php-Erzeugung).
 */
final class Installer
{
    /**
     * Führt alle Systemvoraussetzungs-Checks durch.
     *
     * @return array{ok: bool, checks: list<array{label: string, ok: bool, detail: string, required: bool}>}
     */
    public static function systemCheck(?string $rootDir = null): array
    {
        $root = rtrim(str_replace('\\', '/', $rootDir ?? MNC_ROOT), '/');
        $checks = [];

        $phpOk = Version::isPhpCompatible();
        $checks[] = [
            'label' => 'PHP-Version (>= ' . Version::MIN_PHP . ')',
            'ok' => $phpOk,
            'detail' => 'Installiert: PHP ' . PHP_VERSION,
            'required' => true,
        ];

        $extensions = [
            'pdo' => ['PDO-Datenbankabstraktion', true],
            'pdo_mysql' => ['PDO MySQL/MariaDB Treiber', true],
            'mbstring' => ['Multibyte-String (UTF-8)', true],
            'json' => ['JSON-Verarbeitung', true],
            'gd' => ['GD-Bibliothek (Avatare, Fotos & lokales Captcha)', false],
            'fileinfo' => ['Fileinfo (sichere Upload-MIME-Prüfung)', false],
            'openssl' => ['OpenSSL (TLS/SMTP-Verschlüsselung)', false],
        ];

        foreach ($extensions as $ext => [$label, $req]) {
            $loaded = extension_loaded($ext);
            $checks[] = [
                'label' => $label,
                'ok' => $loaded,
                'detail' => $loaded ? 'Aktiviert' : ($req ? 'Fehlt (erforderlich)' : 'Fehlt (empfohlen)'),
                'required' => $req,
            ];
        }

        foreach (['config', 'storage', 'uploads'] as $dir) {
            $full = $root . '/' . $dir;
            if (!is_dir($full)) {
                @mkdir($full, 0755, true);
            }
            $writable = is_dir($full) && is_writable($full);
            $checks[] = [
                'label' => "Schreibrechte auf /{$dir}/",
                'ok' => $writable,
                'detail' => $writable ? 'Beschreibbar' : 'Nicht beschreibbar',
                'required' => true,
            ];
        }

        $rw = UrlRewriter::supportsRewrite($root);
        $checks[] = [
            'label' => 'Sprechende URLs (.htaccess & mod_rewrite)',
            'ok' => $rw['htaccess'] && $rw['admin_htaccess'] && $rw['recommended'],
            'detail' => ($rw['htaccess'] && $rw['admin_htaccess'] ? '.htaccess bereit – ' : '.htaccess fehlt – ') . $rw['server_hint'],
            'required' => false,
        ];

        $allRequiredOk = true;
        foreach ($checks as $c) {
            if ($c['required'] && !$c['ok']) {
                $allRequiredOk = false;
                break;
            }
        }

        return ['ok' => $allRequiredOk, 'checks' => $checks];
    }

    /**
     * Erstellt die benötigten Unterordner unter storage/ und uploads/.
     */
    public static function ensureDirectories(?string $rootDir = null): void
    {
        $root = rtrim(str_replace('\\', '/', $rootDir ?? MNC_ROOT), '/');
        $dirs = [
            'storage/logs',
            'storage/cache',
            'storage/ratelimit',
            'storage/backups',
            'storage/sessions',
            'uploads/avatars',
            'uploads/photos',
            'uploads/media',
            'uploads/attachments',
            'uploads/downloads',
            'uploads/hosted',
            'uploads/catimages',
            'uploads/signatures',
            'uploads/ranks',
        ];
        foreach ($dirs as $rel) {
            $full = $root . '/' . $rel;
            if (!is_dir($full)) {
                @mkdir($full, 0755, true);
            }
        }
    }

    /**
     * Validiert die Installationsdaten für Seite und Hauptadministrator.
     *
     * @param array<string, mixed> $input
     * @return list<string>
     */
    public static function validateSetupInput(array $input): array
    {
        $errors = [];

        $siteName = trim((string)($input['site_name'] ?? ''));
        if ($siteName === '' || mb_strlen($siteName) > 100) {
            $errors[] = 'Bitte geben Sie einen gültigen Seitennamen (1–100 Zeichen) ein.';
        }

        $siteEmail = strtolower(trim((string)($input['site_email'] ?? '')));
        if (filter_var($siteEmail, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Bitte geben Sie eine gültige System-E-Mail-Adresse ein.';
        }

        $adminUser = trim((string)($input['admin_username'] ?? ''));
        if (!preg_match('/^[\p{L}\p{N}_\-\.]{3,32}$/u', $adminUser)) {
            $errors[] = 'Der Admin-Benutzername muss 3–32 Zeichen lang sein (Buchstaben, Zahlen, _, -, .).';
        }

        $adminEmail = strtolower(trim((string)($input['admin_email'] ?? '')));
        if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Bitte geben Sie eine gültige E-Mail-Adresse für den Hauptadministrator ein.';
        }

        $adminPass = (string)($input['admin_password'] ?? '');
        $adminPass2 = (string)($input['admin_password_confirm'] ?? '');
        if (mb_strlen($adminPass) < 8) {
            $errors[] = 'Das Administrator-Passwort muss mindestens 8 Zeichen lang sein.';
        } elseif ($adminPass !== $adminPass2) {
            $errors[] = 'Die Administrator-Passwörter stimmen nicht überein.';
        }

        return $errors;
    }

    /**
     * Installiert Schema, Standard-Gruppen, Standard-Navigation, Grundkonfiguration & Hauptadministrator.
     *
     * @param array<string, mixed> $setup
     */
    public static function runDatabaseSetup(Database $db, array $setup): int
    {
        Schema::installAll($db);

        $groups = new Group($db);
        $groups->seedDefaults();

        $adminGroupId = (int)($db->fetchValue(
            'SELECT id FROM ' . $db->table('groups') . ' WHERE name = ? LIMIT 1',
            ['Administratoren']
        ) ?? 0);

        $cfg = new Config();
        $siteName = trim((string)($setup['site_name'] ?? 'MyNextCMS'));
        $siteUrl = rtrim(Security::sanitizeUrl((string)($setup['site_url'] ?? 'http://localhost'), false), '/');
        $siteEmail = strtolower(trim((string)($setup['site_email'] ?? 'info@example.org')));
        $rawChoice = trim((string)($setup['site_theme'] ?? 'default:petrol'));
        $theme = 'default';
        $preset = 'petrol';
        $validPresets = ['petrol', 'blue', 'green', 'orange', 'red', 'violet', 'pink', 'brown', 'sand', 'silver', 'black'];
        if (str_contains($rawChoice, ':')) {
            [$tPart, $pPart] = explode(':', $rawChoice, 2);
            if ($tPart === 'mynextgaming' && is_dir(MNC_THEMES . '/mynextgaming')) {
                $theme = 'mynextgaming';
                $preset = $pPart === 'dark' ? 'dark' : 'light';
            } elseif (in_array($pPart, $validPresets, true)) {
                $theme = 'default';
                $preset = $pPart;
            }
        } elseif ($rawChoice === 'mynextgaming' && is_dir(MNC_THEMES . '/mynextgaming')) {
            $theme = 'mynextgaming';
            $preset = 'light';
        }

        $cfg->save($db, 'site_name', $siteName, 'general');
        $cfg->save($db, 'site_url', $siteUrl !== '' ? $siteUrl : 'http://localhost', 'general');
        $cfg->save($db, 'site_email', $siteEmail, 'general');
        $cfg->save($db, 'site_theme', $theme, 'design');
        $cfg->save($db, 'theme_preset', $preset, 'design');
        $prettyDefault = isset($setup['pretty_urls_enabled'])
            ? (bool)$setup['pretty_urls_enabled']
            : UrlRewriter::supportsRewrite()['recommended'];
        $cfg->save($db, 'pretty_urls_enabled', $prettyDefault, 'general');

        // Standard-Navigation (3-Ebenen-Dropdown), Standard-Widgets & Grundpaket-FAQs anlegen
        (new Navigation($db))->seedDefaults();
        (new Faq($db))->seedDefaults();

        // Hauptadministrator anlegen (falls noch kein Benutzer vorhanden)
        $users = new User($db);
        $existingAdmin = $users->findByEmail((string)$setup['admin_email']);
        if ($existingAdmin !== null) {
            return (int)$existingAdmin['id'];
        }

        return $users->create([
            'email' => strtolower(trim((string)$setup['admin_email'])),
            'username' => trim((string)$setup['admin_username']),
            'password_hash' => Security::hashPassword((string)$setup['admin_password']),
            'role_slug' => 'mainadmin',
            'group_id' => $adminGroupId,
            'status' => User::STATUS_ACTIVE,
            'is_main_admin' => 1,
        ]);
    }

    /**
     * Erzeugt den PHP-Quelltext für config/config.php (typsicher, sicher per var_export).
     *
     * @param array{host: string, port: int, database: string, username: string, password: string, prefix: string} $dbConfig
     */
    public static function buildConfigPhp(array $dbConfig, ?string $appSecret = null): string
    {
        $prefix = Database::validateIdentifier($dbConfig['prefix'], true);
        $secret = ($appSecret !== null && strlen($appSecret) >= 32) ? $appSecret : Security::randomHex(32);

        $data = [
            'installed' => true,
            'debug' => false,
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
            'db' => [
                'host' => $dbConfig['host'],
                'port' => $dbConfig['port'],
                'database' => $dbConfig['database'],
                'username' => $dbConfig['username'],
                'password' => $dbConfig['password'],
                'prefix' => $prefix,
            ],
            'security' => [
                'app_secret' => $secret,
            ],
        ];

        $exported = var_export($data, true);

        return "<?php\n"
            . "declare(strict_types=1);\n\n"
            . "/**\n"
            . " * MyNextCMS 1.0 – Produktive Basiskonfiguration.\n"
            . " * Automatisch erstellt am " . gmdate('Y-m-d H:i:s') . " UTC.\n"
            . " * WICHTIG: Niemals in Update-Paketen überschreiben!\n"
            . " */\n"
            . "return " . $exported . ";\n";
    }

    /**
     * Schreibt config/config.php atomar auf die Festplatte.
     *
     * @param array{host: string, port: int, database: string, username: string, password: string, prefix: string} $dbConfig
     */
    public static function writeConfigFile(string $targetPath, array $dbConfig, ?string $appSecret = null): bool
    {
        $dir = dirname($targetPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $php = self::buildConfigPhp($dbConfig, $appSecret);
        return @file_put_contents($targetPath, $php, LOCK_EX) !== false;
    }
}
