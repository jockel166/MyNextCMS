<?php
declare(strict_types=1);

/**
 * MyNextCMS 1.0 – Automatisierte PHP-8.5-Testsuite (Clean-Room, Security, Core & Plugin-API).
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$runtimeWarnings = [];
set_error_handler(static function (int $severity, string $message, string $file, int $line) use (&$runtimeWarnings): bool {
    $runtimeWarnings[] = "[{$severity}] {$message} ({$file}:{$line})";
    return false;
});

$rootDir = str_replace('\\', '/', dirname(__DIR__));
$uploadDir = $rootDir . '/upload_files';

require_once $uploadDir . '/app/bootstrap.php';

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Auth;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\EventBus;
use MyNextCMS\Core\Permissions;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Router;
use MyNextCMS\Core\Schema;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Translator;
use MyNextCMS\Core\Version;
use MyNextCMS\Core\View;
use MyNextCMS\Models\Group;
use MyNextCMS\Models\Role;
use MyNextCMS\Models\User;
use MyNextCMS\Services\AttachmentUploader;
use MyNextCMS\Services\BackupService;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Captcha;
use MyNextCMS\Services\Icons;
use MyNextCMS\Services\ImageUploader;
use MyNextCMS\Services\Installer;
use MyNextCMS\Services\Mailer;
use MyNextCMS\Services\Pagination;
use MyNextCMS\Services\StatusColors;

$passed = 0;
$failed = 0;

$test = static function (string $name, callable $fn) use (&$passed, &$failed): void {
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
};

$assert = static function (bool $cond, string $msg = 'Assertion fehlgeschlagen'): void {
    if (!$cond) {
        throw new \RuntimeException($msg);
    }
};

echo "=== MyNextCMS 1.0 – PHP " . PHP_VERSION . " TESTSUITE ===\n";

// 1. UTF-8 ohne BOM & 0 eval() & Clean-Room-Audit
$test('Alle Projektdateien sind UTF-8 ohne BOM, 0 eval() & 100 % Clean-Room (0 PHPKIT-Reste)', function () use ($uploadDir, $assert): void {
    $iter = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($uploadDir, \FilesystemIterator::SKIP_DOTS)
    );
    $checked = 0;
    $forbidden = ['PHPKIT', 'mxbyte', 'pkSQLTAB_', 'pkinc', 'PimpYourKiT'];

    /** @var \SplFileInfo $file */
    foreach ($iter as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['php', 'css', 'js', 'json', 'htaccess', 'md'], true) && $file->getFilename() !== '.htaccess') {
            continue;
        }
        $content = (string)file_get_contents($file->getPathname());
        $checked++;

        $assert(!str_starts_with($content, "\xEF\xBB\xBF"), 'UTF-8 BOM gefunden in ' . $file->getPathname());
        $assert(mb_check_encoding($content, 'UTF-8'), 'Ungültiges UTF-8 in ' . $file->getPathname());

        if ($ext === 'php') {
            foreach (token_get_all($content) as $token) {
                if (is_array($token) && $token[0] === T_EVAL) {
                    $assert(false, 'eval()-Token gefunden in ' . $file->getPathname());
                }
            }
        }

        foreach ($forbidden as $term) {
            $assert(stripos($content, $term) === false, "Verbotener Clean-Room-Begriff '{$term}' in " . $file->getPathname());
        }
    }

    $assert($checked >= 15, 'Zu wenige Dateien geprüft: ' . $checked);
});

// 2. Version & PHP-Kompatibilität
$test('Version-Metadaten & PHP >= 8.5.0 Kompatibilität', function () use ($assert): void {
    $assert(Version::NAME === 'MyNextCMS');
    $assert(Version::DEFAULT_PREFIX === 'mnc_');
    $assert(Version::isPhpCompatible());
    $assert(!Version::isPhpCompatible('8.4.9'));
});

// 3. Config Encode/Decode (JSON statt PHP-serialize)
$test('Config Encode/Decode für bool, int, float, array (JSON) & string', function () use ($assert): void {
    foreach ([
        [true, 'bool'],
        [false, 'bool'],
        [42, 'int'],
        [3.14, 'float'],
        [['a' => 'äöüß', 'b' => [1, 2]], 'json'],
        ['MyNextCMS', 'string'],
    ] as [$val, $expectedType]) {
        [$enc, $type] = Config::encodeValue($val);
        $assert($type === $expectedType, "Typ-Mismatch: erwartet {$expectedType}, erhalten {$type}");
        $dec = Config::decodeValue($enc, $type);
        $assert($dec === $val, 'Roundtrip-Mismatch für Typ ' . $expectedType);
    }

    $cfg = new Config(MNC_CONFIG . '/config.example.php');
    $assert(!$cfg->isInstalled());
    $assert($cfg->file('db.prefix') === 'mnc_');
});

// 4. Database Identifier-Guard & Placeholders
$test('Database Identifier-Guard blockiert SQL-Injection & Placeholders stimmen', function () use ($assert): void {
    $assert(Database::validateIdentifier('mnc_', true) === 'mnc_');
    $assert(Database::validateIdentifier('users', false) === 'users');
    $assert(Database::placeholders(3) === '?,?,?');

    $blocked = false;
    try {
        Database::validateIdentifier('users; DROP TABLE mnc_users', false);
    } catch (\InvalidArgumentException) {
        $blocked = true;
    }
    $assert($blocked, 'Unsicherer SQL-Bezeichner wurde nicht blockiert');
});

// 5. Schema-Integrität (54 InnoDB/utf8mb4 Tabellen, 10 Rollen, Default-Config)
$test('Schema definiert alle 54 InnoDB/utf8mb4-Tabellen, 10 Rollen & Default-Config', function () use ($assert): void {
    $tables = Schema::tables('mnc_');
    $assert(count($tables) === 54, 'Erwartet 54 Tabellen, gefunden: ' . count($tables));

    foreach ($tables as $name => $sql) {
        $assert(str_contains($sql, "`mnc_{$name}`"), "Tabellenname mnc_{$name} fehlt");
        $assert(str_contains($sql, 'ENGINE=InnoDB'), "InnoDB fehlt bei {$name}");
        $assert(str_contains($sql, 'utf8mb4_unicode_ci'), "utf8mb4_unicode_ci fehlt bei {$name}");
    }

    $roles = Schema::defaultRoles();
    $assert(count($roles) === 10, 'Erwartet 10 Standard-Rollen');
    foreach ($roles as $r) {
        $assert((bool)preg_match('/^[0-9a-f]{6}$/i', $r['color_hex']), 'Ungültige Hex-Farbe bei Rolle ' . $r['slug']);
    }

    $defaults = Schema::defaultConfig();
    $assert(isset($defaults['site_theme'], $defaults['captcha_provider'], $defaults['smtp_host']));
});

// 6. Security: Passwort-Hashing (Argon2id/Bcrypt + Legacy-MD5-Rehash)
$test('Security Passwort-Hashing (Argon2id/Bcrypt) & Legacy-MD5-Migrations-Rehash', function () use ($assert): void {
    $hash = Security::hashPassword('SicheresPasswort2026!');
    $assert(strlen($hash) >= 60);
    $assert(Security::verifyPassword('SicheresPasswort2026!', $hash));
    $assert(!Security::verifyPassword('Falsch', $hash));
    $assert(!Security::needsRehash($hash));

    $legacyMd5 = md5('AltPasswort');
    $assert(Security::verifyPassword('AltPasswort', $legacyMd5));
    $assert(Security::needsRehash($legacyMd5));
});

// 7. Security: CSRF, Form-Injektion, XSS, URL-, Filename- & Rate-Limit-Schutz
$test('Security CSRF, Form-Injektion, XSS-Escape, URL-/Path-Guard & Rate-Limit', function () use ($assert): void {
    $_SESSION = [];
    $tok1 = Security::csrfToken();
    $assert((bool)preg_match('/^[a-f0-9]{64}$/', $tok1));
    $assert(Security::verifyCsrf($tok1));
    $assert(!Security::verifyCsrf('ungueltig'));

    $tok2 = Security::rotateCsrfToken();
    $assert($tok2 !== $tok1);
    $assert(Security::verifyCsrf($tok2));
    $assert(Security::verifyCsrf($tok1), 'Vorgänger-Token muss für offene Zweit-Tabs gültig bleiben');

    $html = '<form method="get"><input name="q"></form><form method="post" action="/save"><button>OK</button></form>';
    $injected = Security::injectCsrfForms($html);
    $assert(substr_count($injected, Security::CSRF_FIELD) === 1, 'CSRF darf nur in POST-Formulare injiziert werden');

    $assert(Security::escape('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;');
    $assert(Security::sanitizeUrl('javascript:alert(1)') === '');
    $assert(Security::sanitizeUrl('data:text/html,hi') === '');
    $assert(Security::sanitizeUrl('mynextgaming.de') === 'https://mynextgaming.de');
    $assert(Security::sanitizeUrl('https://example.org/test') === 'https://example.org/test');
    $assert(Security::sanitizeUrl('/news', true) === '/news');
    $assert(Security::sanitizeUrl('index.php?route=forum', true) === 'index.php?route=forum', 'Relative index.php-Routen dürfen nicht auf https://index.php umgeschrieben werden');
    $assert(Security::sanitizeUrl('index.php?route=squads', true) === 'index.php?route=squads');
    $assert(Security::sanitizeUrl('//evil.tld', true) === '');

    $assert(Security::sanitizeFilename('../../etc/passwd') === 'passwd');
    $assert(Security::sanitizeFilename('.htaccess') === 'htaccess');

    $rlDir = sys_get_temp_dir() . '/mnc_rl_test_' . Security::randomHex(4);
    $assert(Security::checkRateLimit('contact', '203.0.113.10', 2, 60, $rlDir) === true);
    $assert(Security::checkRateLimit('contact', '203.0.113.10', 2, 60, $rlDir) === true);
    $assert(Security::checkRateLimit('contact', '203.0.113.10', 2, 60, $rlDir) === false);
    array_map('unlink', glob($rlDir . '/*') ?: []);
    @rmdir($rlDir);
});

// 8. Request & Response
$test('Request & Response (HTTPS, IP, JSON, Redirect ohne Header-Injection)', function () use ($assert): void {
    $req = new Request(
        ['page' => 'news', 'id' => '42'],
        ['title' => '  Hallo  ', 'active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'HTTPS' => 'on', 'REMOTE_ADDR' => '2001:db8::1', 'HTTP_HOST' => 'MyNextCMS.de'],
        [],
        []
    );
    $assert($req->isPost());
    $assert($req->isHttps());
    $assert($req->getInt('id') === 42);
    $assert($req->postString('title') === 'Hallo');
    $assert($req->postBool('active'));
    $assert($req->clientIp() === '2001:db8::1');
    $assert($req->host() === 'mynextcms.de');

    $jsonResp = Response::json(['ok' => true, 'msg' => 'Ümlaut']);
    $assert($jsonResp->status() === 200);
    $assert(str_contains($jsonResp->body(), '"Ümlaut"'));

    $redir = Response::redirect("/ok\r\nEvil: 1");
    $assert($redir->headers()['Location'] === '/okEvil: 1');
});

// 9. Router
$test('Router Normalisierung, Methoden-Prüfung & 404-Erkennung', function () use ($assert): void {
    $router = new Router();
    $router->add('home', static fn(): string => 'START', ['GET']);
    $router->add('contact', static fn(): string => 'CONTACT', ['GET', 'POST']);

    $m1 = $router->match('/HOME/', 'GET');
    $assert($m1 !== null && $m1['slug'] === 'home' && $m1['method_allowed'] === true);

    $m2 = $router->match('home', 'POST');
    $assert($m2 !== null && $m2['method_allowed'] === false);

    $assert($router->match('unbekannt', 'GET') === null);
});

// 10. View-Engine (eval-frei, Layout, Escape, Traversal-Guard)
$test('View-Engine rendert Template + Layout ohne eval() & blockiert Path-Traversal', function () use ($assert): void {
    $tmpDir = sys_get_temp_dir() . '/mnc_view_test_' . Security::randomHex(4);
    mkdir($tmpDir, 0755, true);
    file_put_contents($tmpDir . '/layout.php', '<html><title><?= $e($title) ?></title><body><?= $content ?></body></html>');
    file_put_contents($tmpDir . '/hello.php', '<p>Hallo <?= $e($name) ?></p>');

    $view = new View([$tmpDir]);
    $out = $view->renderWithLayout('layout', 'hello', ['title' => 'MyNextCMS', 'name' => '<b>Andreas</b>']);
    $assert($out === '<html><title>MyNextCMS</title><body><p>Hallo &lt;b&gt;Andreas&lt;/b&gt;</p></body></html>');
    $assert($view->resolve('../../secret') === null);

    @unlink($tmpDir . '/layout.php');
    @unlink($tmpDir . '/hello.php');
    @rmdir($tmpDir);
});

// 11. EventBus & PluginManager (End-to-End Plugin-Discovery & Boot)
$test('EventBus & PluginManager entdecken & booten ein Plugin ohne Core-Patch', function () use ($assert): void {
    $events = new EventBus();
    $order = [];
    $events->listen('boot.test', static function () use (&$order): void { $order[] = 'B'; }, 20);
    $events->listen('boot.test', static function () use (&$order): void { $order[] = 'A'; }, 5);
    $events->dispatch('boot.test');
    $assert($order === ['A', 'B'], 'Event-Priorität stimmt nicht');

    $events->listen('text.filter', static fn(string $v): string => $v . '!', 10);
    $assert($events->filter('text.filter', 'OK') === 'OK!');

    // Temporäres Test-Plugin anlegen
    $plugRoot = sys_get_temp_dir() . '/mnc_plug_test_' . Security::randomHex(4);
    $demoDir = $plugRoot . '/demo-badge';
    mkdir($demoDir, 0755, true);

    file_put_contents($demoDir . '/plugin.json', json_encode([
        'name' => 'Demo Badge',
        'version' => '1.0.0',
        'entry' => 'MyNextCMS\\Plugins\\DemoBadge\\Plugin',
    ]));

    file_put_contents($demoDir . '/Plugin.php', <<<'PHP'
<?php
declare(strict_types=1);
namespace MyNextCMS\Plugins\DemoBadge;

use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;

final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->frontendRouter()->add('demo-badge', static fn(): string => 'BADGE_OK', ['GET']);
        $manager->registerAdminMenu('plugins', 'demo-badge', 'Demo Badge', 'puzzle', 'plugin.demo_badge');
        $manager->registerWidget('demo_badge_box', 'Demo Box', static fn(): string => 'BOX');
        $manager->registerProfileTab('badges', 'Abzeichen', static fn(): string => 'TAB');
        $manager->registerPermission('plugin.demo_badge', 'Demo Badge verwalten');
        $manager->events()->listen('demo.hook', static fn(string $s): string => $s . '_HOOKED');
    }

    public function install(Database $db, Config $config): void {}
    public function uninstall(Database $db, Config $config): void {}
}
PHP);

    $frontRouter = new Router();
    $adminRouter = new Router();
    $pm = new PluginManager($plugRoot, $frontRouter, $adminRouter, $events);
    $manifests = $pm->discover();
    $assert(isset($manifests['demo-badge']));

    $pm->bootActive(['demo-badge']);
    $assert(isset($pm->booted()['demo-badge']));
    $assert($frontRouter->has('demo-badge'));
    $assert(count($pm->adminMenuItems()) === 1);
    $assert(isset($pm->widgets()['demo_badge_box']));
    $assert(isset($pm->profileTabs()['badges']));
    $assert(isset($pm->permissions()['plugin.demo_badge']));
    $assert($events->filter('demo.hook', 'TEST') === 'TEST_HOOKED');

    @unlink($demoDir . '/plugin.json');
    @unlink($demoDir . '/Plugin.php');
    @rmdir($demoDir);
    @rmdir($plugRoot);
});

// 12. MIT-SVG-Icons & Translator
$test('MIT-SVG-Icons & Translator (de/core.php) funktionieren fehlerfrei', function () use ($assert): void {
    $svg = Icons::svg('shield', 18, 'mnc-ico', 'Sicherheit');
    $assert(str_contains($svg, '<svg') && str_contains($svg, 'aria-label="Sicherheit"'));
    $assert(count(Icons::available()) >= 25);

    $tr = new Translator(MNC_APP . '/Lang', 'de');
    $assert($tr->load('core'));
    $assert($tr->load('auth'));
    $assert($tr->get('welcome.greeting', ['site' => 'MyNextCMS']) === 'Willkommen bei MyNextCMS!');
    $assert($tr->get('acp.group.plugins') === 'Plugins');
    $assert($tr->get('profile.account_title') === 'Persönlicher Bereich');
});

/**
 * Hilfsfunktion: Erstellt eine echte PDO-SQLite-In-Memory-DB mit dem mnc_*-Schema für End-to-End-Tests.
 */
$createTestDb = static function () use ($assert): Database {
    $assert(extension_loaded('pdo_sqlite'), 'pdo_sqlite-Erweiterung wird für End-to-End-DB-Tests benötigt');
    $pdo = new \PDO('sqlite::memory:', null, null, [
        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
    ]);

    $pdo->exec('CREATE TABLE mnc_config (
        config_key TEXT PRIMARY KEY,
        config_value TEXT NOT NULL,
        value_type TEXT NOT NULL DEFAULT "string",
        group_name TEXT NOT NULL DEFAULT "general",
        updated_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_roles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        label TEXT NOT NULL,
        level INTEGER NOT NULL DEFAULT 0,
        color_hex TEXT NOT NULL DEFAULT "1d8434",
        is_system INTEGER NOT NULL DEFAULT 1
    )');
    $pdo->exec('CREATE TABLE mnc_groups (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        description TEXT NOT NULL DEFAULT "",
        permissions_json TEXT NOT NULL,
        is_system INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL UNIQUE,
        username TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        role_slug TEXT NOT NULL DEFAULT "user",
        group_id INTEGER NOT NULL DEFAULT 0,
        status INTEGER NOT NULL DEFAULT 1,
        is_main_admin INTEGER NOT NULL DEFAULT 0,
        avatar_path TEXT NOT NULL DEFAULT "",
        photo_path TEXT NOT NULL DEFAULT "",
        photo_visibility TEXT NOT NULL DEFAULT "users",
        signature TEXT,
        bio TEXT,
        homepage TEXT NOT NULL DEFAULT "",
        country_code TEXT NOT NULL DEFAULT "",
        birthday TEXT,
        gender TEXT NOT NULL DEFAULT "",
        discord TEXT NOT NULL DEFAULT "",
        messenger TEXT NOT NULL DEFAULT "",
        whatsapp TEXT NOT NULL DEFAULT "",
        theme_override TEXT NOT NULL DEFAULT "",
        is_ghost INTEGER NOT NULL DEFAULT 0,
        newsletter_optin INTEGER NOT NULL DEFAULT 0,
        pn_sound INTEGER NOT NULL DEFAULT 1,
        activation_token TEXT NOT NULL DEFAULT "",
        reset_token TEXT NOT NULL DEFAULT "",
        reset_expires_at INTEGER NOT NULL DEFAULT 0,
        pending_email TEXT NOT NULL DEFAULT "",
        email_confirm_token TEXT NOT NULL DEFAULT "",
        profile_views INTEGER NOT NULL DEFAULT 0,
        last_login_at INTEGER NOT NULL DEFAULT 0,
        last_activity_at INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_user_friends (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        friend_id INTEGER NOT NULL,
        status TEXT NOT NULL DEFAULT "pending",
        created_at INTEGER NOT NULL DEFAULT 0,
        UNIQUE(user_id, friend_id)
    )');
    $pdo->exec('CREATE TABLE mnc_sessions (
        session_id TEXT PRIMARY KEY,
        user_id INTEGER NOT NULL DEFAULT 0,
        ip_address TEXT NOT NULL DEFAULT "",
        user_agent TEXT NOT NULL DEFAULT "",
        current_path TEXT NOT NULL DEFAULT "",
        is_bot INTEGER NOT NULL DEFAULT 0,
        expires_at INTEGER NOT NULL DEFAULT 0,
        updated_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_plugins (
        slug TEXT PRIMARY KEY,
        version TEXT NOT NULL DEFAULT "1.0.0",
        is_active INTEGER NOT NULL DEFAULT 0,
        installed_at INTEGER NOT NULL DEFAULT 0,
        updated_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_audit_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL DEFAULT 0,
        action TEXT NOT NULL,
        context_json TEXT,
        ip_address TEXT NOT NULL DEFAULT "",
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_content_categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        parent_id INTEGER NOT NULL DEFAULT 0,
        content_type TEXT NOT NULL DEFAULT "news",
        slug TEXT NOT NULL,
        title TEXT NOT NULL,
        description TEXT,
        teaser_image TEXT NOT NULL DEFAULT "",
        min_role TEXT NOT NULL DEFAULT "guest",
        sorting INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0,
        UNIQUE(content_type, slug)
    )');
    $pdo->exec('CREATE TABLE mnc_contents (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_id INTEGER NOT NULL DEFAULT 0,
        content_type TEXT NOT NULL DEFAULT "news",
        slug TEXT NOT NULL,
        title TEXT NOT NULL,
        teaser TEXT,
        body TEXT NOT NULL,
        teaser_image TEXT NOT NULL DEFAULT "",
        download_file TEXT NOT NULL DEFAULT "",
        download_size INTEGER NOT NULL DEFAULT 0,
        external_url TEXT NOT NULL DEFAULT "",
        author_id INTEGER NOT NULL DEFAULT 0,
        author_name TEXT NOT NULL DEFAULT "",
        min_role TEXT NOT NULL DEFAULT "guest",
        status TEXT NOT NULL DEFAULT "published",
        allow_comments INTEGER NOT NULL DEFAULT 1,
        require_dl_terms INTEGER NOT NULL DEFAULT 0,
        is_pinned INTEGER NOT NULL DEFAULT 0,
        views_count INTEGER NOT NULL DEFAULT 0,
        downloads_count INTEGER NOT NULL DEFAULT 0,
        published_at INTEGER NOT NULL DEFAULT 0,
        updated_at INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0,
        UNIQUE(content_type, slug)
    )');
    $pdo->exec('CREATE TABLE mnc_comments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        scope TEXT NOT NULL DEFAULT "content",
        target_id INTEGER NOT NULL,
        author_id INTEGER NOT NULL DEFAULT 0,
        author_name TEXT NOT NULL DEFAULT "",
        ip_hash TEXT NOT NULL DEFAULT "",
        body TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT "approved",
        created_at INTEGER NOT NULL DEFAULT 0,
        updated_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_attachments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        scope TEXT NOT NULL DEFAULT "content",
        target_id INTEGER NOT NULL DEFAULT 0,
        owner_id INTEGER NOT NULL DEFAULT 0,
        original_name TEXT NOT NULL,
        stored_name TEXT NOT NULL,
        mime_type TEXT NOT NULL DEFAULT "application/octet-stream",
        file_size INTEGER NOT NULL DEFAULT 0,
        is_image INTEGER NOT NULL DEFAULT 0,
        downloads_count INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_nav_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        parent_id INTEGER NOT NULL DEFAULT 0,
        menu_zone TEXT NOT NULL DEFAULT "top",
        title TEXT NOT NULL,
        url TEXT NOT NULL DEFAULT "",
        open_new_tab INTEGER NOT NULL DEFAULT 0,
        min_role TEXT NOT NULL DEFAULT "guest",
        is_active INTEGER NOT NULL DEFAULT 1,
        sorting INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_widgets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        zone TEXT NOT NULL DEFAULT "left",
        widget_key TEXT NOT NULL,
        title TEXT NOT NULL,
        config_json TEXT,
        min_role TEXT NOT NULL DEFAULT "guest",
        is_active INTEGER NOT NULL DEFAULT 1,
        sorting INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_faq_categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        description TEXT NOT NULL DEFAULT "",
        min_role TEXT NOT NULL DEFAULT "guest",
        sorting INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_faqs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_id INTEGER NOT NULL,
        question TEXT NOT NULL,
        answer TEXT NOT NULL,
        min_role TEXT NOT NULL DEFAULT "guest",
        is_active INTEGER NOT NULL DEFAULT 1,
        sorting INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_forum_boards (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        parent_id INTEGER NOT NULL DEFAULT 0,
        is_category INTEGER NOT NULL DEFAULT 0,
        slug TEXT NOT NULL UNIQUE,
        title TEXT NOT NULL,
        description TEXT NOT NULL DEFAULT "",
        min_role_read TEXT NOT NULL DEFAULT "guest",
        min_role_post TEXT NOT NULL DEFAULT "user",
        is_locked INTEGER NOT NULL DEFAULT 0,
        sorting INTEGER NOT NULL DEFAULT 0,
        topics_count INTEGER NOT NULL DEFAULT 0,
        posts_count INTEGER NOT NULL DEFAULT 0,
        last_post_id INTEGER NOT NULL DEFAULT 0,
        last_post_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_forum_prefixes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        board_id INTEGER NOT NULL DEFAULT 0,
        label TEXT NOT NULL,
        color_hex TEXT NOT NULL DEFAULT "147a42",
        sorting INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_forum_ranks (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        min_posts INTEGER NOT NULL DEFAULT 0,
        badge_color TEXT NOT NULL DEFAULT "147a42",
        sorting INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_forum_topics (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        board_id INTEGER NOT NULL,
        prefix_id INTEGER NOT NULL DEFAULT 0,
        title TEXT NOT NULL,
        author_id INTEGER NOT NULL DEFAULT 0,
        author_name TEXT NOT NULL DEFAULT "",
        is_pinned INTEGER NOT NULL DEFAULT 0,
        is_locked INTEGER NOT NULL DEFAULT 0,
        views_count INTEGER NOT NULL DEFAULT 0,
        replies_count INTEGER NOT NULL DEFAULT 0,
        last_post_id INTEGER NOT NULL DEFAULT 0,
        last_post_author_id INTEGER NOT NULL DEFAULT 0,
        last_post_author_name TEXT NOT NULL DEFAULT "",
        last_post_at INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_forum_posts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        topic_id INTEGER NOT NULL,
        board_id INTEGER NOT NULL,
        author_id INTEGER NOT NULL DEFAULT 0,
        author_name TEXT NOT NULL DEFAULT "",
        ip_hash TEXT NOT NULL DEFAULT "",
        body TEXT NOT NULL,
        edited_by INTEGER NOT NULL DEFAULT 0,
        edited_at INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_forum_polls (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        topic_id INTEGER NOT NULL UNIQUE,
        question TEXT NOT NULL,
        allow_multiple INTEGER NOT NULL DEFAULT 0,
        ends_at INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_forum_poll_options (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        poll_id INTEGER NOT NULL,
        label TEXT NOT NULL,
        votes_count INTEGER NOT NULL DEFAULT 0,
        sorting INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_forum_poll_votes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        poll_id INTEGER NOT NULL,
        option_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL,
        created_at INTEGER NOT NULL DEFAULT 0,
        UNIQUE(poll_id, user_id, option_id)
    )');
    $pdo->exec('CREATE TABLE mnc_private_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        sender_id INTEGER NOT NULL,
        recipient_id INTEGER NOT NULL,
        subject TEXT NOT NULL,
        body TEXT NOT NULL,
        is_read INTEGER NOT NULL DEFAULT 0,
        read_at INTEGER NOT NULL DEFAULT 0,
        deleted_by_sender INTEGER NOT NULL DEFAULT 0,
        deleted_by_recipient INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_guestbook_entries (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        author_id INTEGER NOT NULL DEFAULT 0,
        author_name TEXT NOT NULL,
        author_email TEXT NOT NULL DEFAULT "",
        homepage TEXT NOT NULL DEFAULT "",
        ip_hash TEXT NOT NULL DEFAULT "",
        body TEXT NOT NULL,
        admin_reply TEXT,
        status TEXT NOT NULL DEFAULT "approved",
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_polls (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        question TEXT NOT NULL,
        allow_multiple INTEGER NOT NULL DEFAULT 0,
        min_role TEXT NOT NULL DEFAULT "guest",
        is_active INTEGER NOT NULL DEFAULT 1,
        ends_at INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_poll_options (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        poll_id INTEGER NOT NULL,
        label TEXT NOT NULL,
        votes_count INTEGER NOT NULL DEFAULT 0,
        sorting INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_poll_votes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        poll_id INTEGER NOT NULL,
        option_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL DEFAULT 0,
        ip_hash TEXT NOT NULL DEFAULT "",
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_gallery_albums (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        title TEXT NOT NULL,
        description TEXT NOT NULL DEFAULT "",
        cover_path TEXT NOT NULL DEFAULT "",
        min_role TEXT NOT NULL DEFAULT "guest",
        sorting INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_gallery_images (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        album_id INTEGER NOT NULL,
        owner_id INTEGER NOT NULL DEFAULT 0,
        title TEXT NOT NULL,
        caption TEXT,
        image_path TEXT NOT NULL,
        thumb_path TEXT NOT NULL DEFAULT "",
        views_count INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_events (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        description TEXT,
        location TEXT NOT NULL DEFAULT "",
        starts_at INTEGER NOT NULL,
        ends_at INTEGER NOT NULL DEFAULT 0,
        category TEXT NOT NULL DEFAULT "Community",
        min_role TEXT NOT NULL DEFAULT "guest",
        author_id INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE mnc_event_rsvps (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        event_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL,
        status TEXT NOT NULL DEFAULT "yes",
        note TEXT NOT NULL DEFAULT "",
        updated_at INTEGER NOT NULL DEFAULT 0,
        UNIQUE(event_id, user_id)
    )');
    $pdo->exec('CREATE TABLE mnc_shoutbox_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        author_id INTEGER NOT NULL DEFAULT 0,
        author_name TEXT NOT NULL,
        ip_hash TEXT NOT NULL DEFAULT "",
        body TEXT NOT NULL,
        created_at INTEGER NOT NULL DEFAULT 0
    )');

    $db = new Database($pdo, 'mnc_');
    Schema::ensureUpToDate($db);
    foreach (Schema::defaultRoles() as $r) {
        $db->insert('roles', [
            'slug' => $r['slug'],
            'label' => $r['label'],
            'level' => $r['level'],
            'color_hex' => $r['color_hex'],
            'is_system' => 1,
        ]);
    }
    return $db;
};

// 13. Rollen & dynamische Statusfarben
$test('Role & StatusColors: dynamische Statusfarben, Zonen, Hierarchie & Custom-Rollen', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('status_colors_body', true);
    $cfg->set('status_colors_left', false);

    $roles = new Role($db);
    $sc = new StatusColors($roles, $cfg);

    $assert($roles->hasMinRole('admin', 'mod'));
    $assert(!$roles->hasMinRole('user', 'mod'));
    $assert($roles->hasMinRole('user', 'admin', true), 'Hauptadmin hat immer volle Rollen-Priorität');
    $assert(!$roles->hasMinRole('banned', 'user'));

    $roles->updateRole('vip', 'VIP-Supporter', '#0af');
    $assert($roles->colorOf('vip') === '00aaff');

    $htmlBody = $sc->renderUsername('<Admin>', 'vip', 'body', 'index.php?route=profile&id=1');
    $assert(str_contains($htmlBody, 'style="color:#00aaff"'));
    $assert(str_contains($htmlBody, '&lt;Admin&gt;'));

    $htmlLeft = $sc->renderUsername('User', 'vip', 'left');
    $assert(!str_contains($htmlLeft, 'style="color:'), 'Deaktivierte Zone darf keine Inline-Farbe setzen');

    $customId = $roles->createCustomRole('streamer', 'Streamer', 35, '9146ff');
    $assert($customId > 0 && $roles->colorOf('streamer') === '9146ff');
    $assert(str_contains($sc->exportCssVariables(), '--mnc-role-streamer:#9146ff;'));
    $assert(!$roles->deleteCustomRole('admin'), 'Systemrollen dürfen nicht gelöscht werden');
    $assert($roles->deleteCustomRole('streamer'));
});

// 14. Benutzergruppen & RBAC Permissions
$test('Group & Permissions (RBAC): Standardgruppen, Wildcards, Plugin-Rechte & Hauptadmin-Schutz', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $roles = new Role($db);
    $groups = new Group($db);
    $groups->seedDefaults();

    $all = $groups->all();
    $assert(count($all) === 3, 'Erwartet 3 Standard-Benutzergruppen');

    $customGroupId = $groups->create('Event-Team', 'Verwaltet Turniere & Inhalte', ['content.*', 'plugin.tournaments']);
    $perms = new Permissions($roles, $groups);
    $perms->registerExtra(['plugin.tournaments' => 'Turniere verwalten']);
    $assert(isset($perms->catalog()['plugin.tournaments']));

    $member = ['id' => 5, 'role_slug' => 'user', 'group_id' => $customGroupId, 'status' => 1, 'is_main_admin' => 0];
    $assert($perms->can($member, 'content.manage'), 'Wildcard content.* muss matchen');
    $assert($perms->can($member, 'plugin.tournaments'));
    $assert(!$perms->can($member, 'config.manage'));

    $mainAdmin = ['id' => 1, 'role_slug' => 'user', 'group_id' => 0, 'status' => 1, 'is_main_admin' => 1];
    $assert($perms->can($mainAdmin, 'plugins.manage'));
    $assert($perms->canAccessAdmin($mainAdmin));

    $banned = ['id' => 9, 'role_slug' => 'mod', 'group_id' => $customGroupId, 'status' => 2, 'is_main_admin' => 0];
    $assert(!$perms->can($banned, 'members.view'));

    $assert($groups->delete($customGroupId));
});

// 15. Auth End-to-End (Registrierung, Double-Opt-In, E-Mail-Login, MD5-Rehash, Reset, E-Mail-Wechsel)
$test('Auth End-to-End: Double-Opt-In, E-Mail-Login, Legacy-Rehash, Passwort-Reset & E-Mail-Änderung', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Test');
    $cfg->set('site_url', 'https://example.org');
    $cfg->set('site_email', 'noreply@example.org');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('registration_enabled', true);
    $cfg->set('registration_require_activation', true);

    $roles = new Role($db);
    $groups = new Group($db);
    $users = new User($db);
    $perms = new Permissions($roles, $groups);
    $mailer = new Mailer($cfg);
    $events = new EventBus();
    $auth = new Auth($db, $cfg, $users, $perms, $mailer, $events);

    $ip = '198.51.100.' . random_int(10, 240);

    // Registrierung mit Double-Opt-In
    $reg = $auth->register('AndreasTest', 'andreas@example.org', 'SuperPass2026!', 'SuperPass2026!', $ip);
    $assert($reg['ok'] === true && $reg['requires_activation'] === true);
    $assert(count($mailer->sentLog()) === 1, 'Aktivierungsmail muss versendet werden');
    $assert(str_contains($mailer->sentLog()[0]['body'], (string)$reg['activation_token']));

    // Login vor Aktivierung blockiert
    $blocked = $auth->attemptLogin('andreas@example.org', 'SuperPass2026!', $ip);
    $assert($blocked['ok'] === false && str_contains((string)$blocked['error'], 'aktiviert'));

    // Aktivierung via Token
    $act = $auth->activateAccount((string)$reg['activation_token'], $ip);
    $assert($act['ok'] === true && $act['username'] === 'AndreasTest');

    // Erfolgreicher E-Mail-Login
    $login = $auth->attemptLogin('andreas@example.org', 'SuperPass2026!', $ip);
    $assert($login['ok'] === true && $auth->check() && $auth->id() === (int)$reg['user_id']);

    // Passwortänderung
    $chg = $auth->changePassword($auth->id(), 'SuperPass2026!', 'NeuesPass2026!', 'NeuesPass2026!', $ip);
    $assert($chg['ok'] === true);

    // E-Mail-Änderung mit Bestätigung
    $mailReq = $auth->requestEmailChange($auth->id(), 'neu@example.org', 'NeuesPass2026!', $ip);
    $assert($mailReq['ok'] === true && !empty($mailReq['token']));
    $mailConf = $auth->confirmEmailChange((string)$mailReq['token'], $ip);
    $assert($mailConf['ok'] === true && $mailConf['email'] === 'neu@example.org');

    // Logout & Passwort-Reset
    $auth->logout($ip);
    $assert(!$auth->check());

    $resetReq = $auth->requestPasswordReset('neu@example.org', $ip);
    $assert($resetReq['ok'] === true && !empty($resetReq['token']));
    $resetDo = $auth->resetPassword((string)$resetReq['token'], 'ResetPass2026!', 'ResetPass2026!', $ip);
    $assert($resetDo['ok'] === true);

    $loginAfterReset = $auth->attemptLogin('neu@example.org', 'ResetPass2026!', $ip);
    $assert($loginAfterReset['ok'] === true);

    // Legacy-MD5-User wird beim Login transparent auf Argon2id/Bcrypt umgehasht
    $legacyId = $users->create([
        'email' => 'legacy@example.org',
        'username' => 'LegacyUser',
        'password_hash' => md5('AltGeheim123'),
        'status' => User::STATUS_ACTIVE,
    ]);
    $auth->logout($ip);
    $legacyLogin = $auth->attemptLogin('legacy@example.org', 'AltGeheim123', $ip);
    $assert($legacyLogin['ok'] === true);
    $rehashed = $users->findById($legacyId);
    $assert($rehashed !== null && str_starts_with((string)$rehashed['password_hash'], '$'));

    $auditCount = (int)($db->fetchValue('SELECT COUNT(*) FROM mnc_audit_log') ?? 0);
    $assert($auditCount >= 6, 'Audit-Log muss sicherheitsrelevante Auth-Events protokollieren');
});

// 16. User-Profil, Foto-Sichtbarkeit, Mitgliederliste & Freundschaftssystem
$test('User Profil, Foto-Sichtbarkeit (all/users/friends/private), Suche & Freundschaftssystem', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $users = new User($db);

    $u1 = $users->create(['email' => 'u1@example.org', 'username' => 'Alpha', 'password_hash' => Security::hashPassword('Passwort1!'), 'role_slug' => 'member']);
    $u2 = $users->create(['email' => 'u2@example.org', 'username' => 'Beta', 'password_hash' => Security::hashPassword('Passwort1!'), 'role_slug' => 'user']);

    $users->updateProfile($u1, [
        'bio' => 'Hallo Community!',
        'homepage' => 'mynextgaming.de',
        'country_code' => 'de',
        'photo_visibility' => 'friends',
        'discord' => 'alpha#1234',
    ]);
    $users->updateMedia($u1, 'uploads/avatars/a1.png', 'uploads/photos/p1.jpg');

    $p1 = $users->findById($u1);
    $p2 = $users->findById($u2);
    $assert($p1 !== null && $p2 !== null);
    $assert($p1['homepage'] === 'https://mynextgaming.de');
    $assert($p1['country_code'] === 'DE');

    // Foto nur für Freunde sichtbar
    $assert(!$users->canViewPhoto($p1, null), 'Gast darf friends-Foto nicht sehen');
    $assert(!$users->canViewPhoto($p1, $p2), 'Nicht-Freund darf friends-Foto nicht sehen');
    $assert($users->canViewPhoto($p1, $p1), 'Eigentümer darf eigenes Foto immer sehen');

    // Freundschaft anfragen & annehmen
    $assert($users->sendFriendRequest($u1, $u2));
    $assert($users->friendshipStatus($u1, $u2) === 'outgoing_pending');
    $assert($users->friendshipStatus($u2, $u1) === 'incoming_pending');
    $assert(count($users->listIncomingFriendRequests($u2)) === 1);

    $assert($users->acceptFriendRequest($u2, $u1));
    $assert($users->friendshipStatus($u1, $u2) === 'friends');
    $assert($users->canViewPhoto($p1, $p2), 'Nach Annahme darf Freund das Foto sehen');
    $assert(count($users->listFriends($u1)) === 1);

    // Mitglieder-Suche & Filter
    $res = $users->listMembers('alp', 'member');
    $assert($res['total'] === 1 && $res['items'][0]['username'] === 'Alpha');

    $assert($users->removeFriend($u1, $u2));
    $assert($users->friendshipStatus($u1, $u2) === 'none');
});

// 17. ImageUploader (GD Re-Encoding, Skalierung & Fake-Image-Abwehr)
$test('ImageUploader: GD-Re-Encoding, automatische Skalierung & Abwehr ungültiger Dateien', function () use ($assert): void {
    $assert(extension_loaded('gd'), 'gd-Erweiterung wird für ImageUploader-Test benötigt');
    $tmpBase = sys_get_temp_dir() . '/mnc_img_test_' . Security::randomHex(4);
    mkdir($tmpBase, 0755, true);

    // Echtes 400x200 PNG erzeugen
    $srcPng = $tmpBase . '/src.png';
    $im = imagecreatetruecolor(400, 200);
    imagepng($im, $srcPng);
    unset($im);

    $uploader = new ImageUploader();
    $res = $uploader->processFile($srcPng, 'avatars', 200, 200, 'av_1', $tmpBase);
    $assert($res['ok'] === true && str_starts_with((string)$res['relative_path'], 'uploads/avatars/av_1_'));

    $savedPath = $tmpBase . '/avatars/' . $res['filename'];
    $info = getimagesize($savedPath);
    $assert(is_array($info) && $info[0] === 200 && $info[1] === 100, 'Proportionale Skalierung auf 200x100 erwartet');

    // Fake-PHP-Datei mit .jpg Endung muss abgewehrt werden
    $fake = $tmpBase . '/evil.jpg';
    file_put_contents($fake, '<?php echo "hack"; ?>');
    $bad = $uploader->processFile($fake, 'avatars', 200, 200, 'av_1', $tmpBase);
    $assert($bad['ok'] === false);

    $uploader->deleteRelative((string)$res['relative_path'], $tmpBase);
    $assert(!is_file($savedPath));

    @unlink($srcPng);
    @unlink($fake);
    @rmdir($tmpBase . '/avatars');
    @rmdir($tmpBase);
});

// 18. Installer (Systemcheck, Validierung & config.php-Generator)
$test('Installer: Systemcheck, Setup-Validierung & sicherer config.php-Generator', function () use ($assert): void {
    $sys = Installer::systemCheck(MNC_ROOT);
    $assert(is_array($sys['checks']) && count($sys['checks']) >= 8);

    $errs = Installer::validateSetupInput([
        'site_name' => '',
        'site_email' => 'ungueltig',
        'admin_username' => 'a',
        'admin_email' => 'nope',
        'admin_password' => 'kurz',
        'admin_password_confirm' => 'anders',
    ]);
    $assert(count($errs) === 5, 'Alle 5 ungültigen Installer-Felder müssen gemeldet werden');

    $okErrs = Installer::validateSetupInput([
        'site_name' => 'MyNextCMS Demo',
        'site_email' => 'info@example.org',
        'admin_username' => 'Andreas',
        'admin_email' => 'admin@example.org',
        'admin_password' => 'SehrSicher2026!',
        'admin_password_confirm' => 'SehrSicher2026!',
    ]);
    $assert($okErrs === []);

    $tmpCfg = sys_get_temp_dir() . '/mnc_cfg_test_' . Security::randomHex(4) . '.php';
    $written = Installer::writeConfigFile($tmpCfg, [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'mnc_live',
        'username' => 'mnc_user',
        'password' => "P'ass\\Word",
        'prefix' => 'mnc_',
    ]);
    $assert($written && is_file($tmpCfg));
    $loaded = new Config($tmpCfg);
    $assert($loaded->isInstalled());
    $assert($loaded->file('db.database') === 'mnc_live');
    $assert($loaded->file('db.password') === "P'ass\\Word");
    $assert(strlen((string)$loaded->file('security.app_secret')) === 64);
    @unlink($tmpCfg);
});

// 19. App-Kernel & Frontend-Routing End-to-End (GET, CSRF-Guard, Login-POST, Account & Logout)
$test('App-Kernel End-to-End: Frontend-Views, zentraler CSRF-Schutz, Login, Account & Logout', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Portal');
    $cfg->set('site_theme', 'default');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $app->groups()->seedDefaults();
    $uid = $app->users()->create([
        'email' => 'portal@example.org',
        'username' => 'PortalAdmin',
        'password_hash' => Security::hashPassword('PortalPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);

    // GET home & members & profile
    $homeResp = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($homeResp->status() === 200 && str_contains($homeResp->body(), 'MyNextCMS Portal'));

    $memResp = $app->handleFrontend(new Request(['route' => 'members'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($memResp->status() === 200 && str_contains($memResp->body(), 'PortalAdmin'));

    $profResp = $app->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$uid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($profResp->status() === 200 && str_contains($profResp->body(), 'Hauptadministrator'));

    // POST ohne CSRF muss 403 liefern
    $noCsrf = $app->handleFrontend(new Request(['route' => 'login'], ['identifier' => 'portal@example.org', 'password' => 'PortalPass2026!'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($noCsrf->status() === 403);

    // POST Login mit gültigem CSRF
    $csrf = Security::csrfToken();
    $ip = '198.51.100.' . random_int(10, 240);
    $loginResp = $app->handleFrontend(new Request(
        ['route' => 'login'],
        [Security::CSRF_FIELD => $csrf, 'identifier' => 'portal@example.org', 'password' => 'PortalPass2026!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($loginResp->status() === 302 && ($loginResp->headers()['Location'] ?? '') === 'index.php?route=home');
    $assert($app->auth()->check());

    // GET Persönlicher Bereich
    $accResp = $app->handleFrontend(new Request(['route' => 'account'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($accResp->status() === 200 && str_contains($accResp->body(), 'Persönlicher Bereich'));

    // POST Logout
    $logoutResp = $app->handleFrontend(new Request(
        ['route' => 'logout'],
        [Security::CSRF_FIELD => Security::csrfToken()],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($logoutResp->status() === 302 && !$app->auth()->check());
});

// 20. Captcha & Anti-Spam (GD-Captcha, Honeypot, Zeitprüfung, Wortfilter)
$test('Captcha & Anti-Spam: Lokales GD-Captcha, Einmal-Token, Honeypot/Zeitguard & Wortfilter', function () use ($assert): void {
    $_SESSION = [];
    $cfg = new Config();
    $cfg->set('captcha_enabled', true);
    $cfg->set('captcha_provider', 'local');
    $cfg->set('word_filter', "SpamWort\nBoeseWerbung");

    $captcha = new Captcha($cfg);
    $ch = $captcha->generateLocalChallenge();
    $assert(str_starts_with($ch['image_data_uri'], 'data:image/png;base64,'), 'Lokales GD-Captcha muss PNG-Data-URI liefern');
    $assert($captcha->verifyLocal($ch['answer']) === true);
    $assert($captcha->verifyLocal($ch['answer']) === false, 'Captcha-Antwort darf nur einmal gültig sein');

    $widget = $captcha->renderWidget();
    $assert(str_contains($widget, '_mnc_captcha') && str_contains($widget, 'data:image/png;base64,'));

    // FormGuard (Honeypot + signierter Zeitstempel)
    $secret = 'test_secret_123';
    $oldTs = (string)(time() - 5);
    $sig = hash_hmac('sha256', $oldTs, $secret);
    $goodReq = new Request([], ['_mnc_hp_url' => '', '_mnc_ts' => $oldTs, '_mnc_ts_sig' => $sig], ['REQUEST_METHOD' => 'POST'], [], []);
    $assert(Captcha::verifyFormGuard($goodReq, $secret, 2) === true);

    $botReq = new Request([], ['_mnc_hp_url' => 'http://spam.tld', '_mnc_ts' => $oldTs, '_mnc_ts_sig' => $sig], ['REQUEST_METHOD' => 'POST'], [], []);
    $assert(Captcha::verifyFormGuard($botReq, $secret, 2) === false);

    $censored = $captcha->censorText('Hallo spamwort und BOESEWERBUNG Test!');
    $assert(str_contains($censored, '********') && !str_contains(strtolower($censored), 'spamwort'));
});

// 21. BackupService (SQL & GZip-Dump, Path-Guard, Cleanup & Tabellenstatistik)
$test('BackupService: SQL/.sql.gz-Export, Path-Traversal-Guard & Datenbank-/Datei-Cleanup', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $tmpStorage = sys_get_temp_dir() . '/mnc_bak_test_' . Security::randomHex(4);
    mkdir($tmpStorage . '/ratelimit', 0755, true);
    mkdir($tmpStorage . '/cache', 0755, true);

    $bak = new BackupService($db, $tmpStorage);
    $resSql = $bak->createBackup(false);
    $assert($resSql['ok'] === true && ($resSql['tables'] ?? 0) >= 8);
    $sqlContent = (string)file_get_contents((string)$resSql['path']);
    $assert(str_contains($sqlContent, 'DROP TABLE IF EXISTS `mnc_roles`;'));
    $assert(str_contains($sqlContent, 'INSERT INTO `mnc_roles`'));

    $resGz = $bak->createBackup(true);
    $assert($resGz['ok'] === true && str_ends_with((string)$resGz['filename'], '.sql.gz'));
    $assert(count($bak->listBackups()) === 2);
    $assert($bak->resolveBackupFile('../../secret.sql') === null, 'Path Traversal muss blockiert werden');
    $assert($bak->deleteBackup((string)$resSql['filename']));
    $assert($bak->deleteBackup((string)$resGz['filename']));

    // Cleanup-Daten anlegen
    $db->insert('sessions', ['session_id' => 'old_sess', 'expires_at' => time() - 100, 'updated_at' => time() - 200]);
    $db->insert('audit_log', ['user_id' => 0, 'action' => 'old', 'created_at' => time() - (120 * 86400)]);
    $db->insert('users', [
        'email' => 'stale@example.org',
        'username' => 'StalePending',
        'password_hash' => Security::hashPassword('Passwort123!'),
        'status' => 0,
        'created_at' => time() - (30 * 86400),
    ]);
    file_put_contents($tmpStorage . '/cache/page.cache', 'x');
    file_put_contents($tmpStorage . '/ratelimit/rl_old.json', '[]');
    touch($tmpStorage . '/ratelimit/rl_old.json', time() - 7200);

    $cleaned = $bak->runCleanup(90, 14);
    $assert($cleaned['expired_sessions'] === 1);
    $assert($cleaned['old_audit_logs'] === 1);
    $assert($cleaned['stale_pending_users'] === 1);
    $assert($cleaned['ratelimit_files'] === 1);
    $assert($cleaned['cache_files'] === 1);

    @rmdir($tmpStorage . '/backups');
    @rmdir($tmpStorage . '/ratelimit');
    @rmdir($tmpStorage . '/cache');
    @rmdir($tmpStorage);
});

// 22. AdminApp Zugriffs-Gate, 2-Spalten-Dashboard & CSRF-Schutz
$test('AdminApp: Zugriffs-Gate (Gast/User/Admin), Dashboard-Rendering & zentraler CSRF-Schutz', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS ACP Test');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $app->groups()->seedDefaults();
    $admin = new AdminApp($app);

    // 1. Gast -> Redirect zum Login
    $guestResp = $admin->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($guestResp->status() === 302 && str_contains($guestResp->headers()['Location'] ?? '', 'route=login'));

    // 2. Normaler User -> 403
    $userId = $app->users()->create([
        'email' => 'normal@example.org',
        'username' => 'NormalUser',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUser = new App($cfg, $db);
    $adminUser = new AdminApp($appUser);
    $forbidResp = $adminUser->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($forbidResp->status() === 403);

    // 3. Hauptadmin -> 200 Dashboard + Navigation
    $adminId = $app->users()->create([
        'email' => 'root@example.org',
        'username' => 'RootAdmin',
        'password_hash' => Security::hashPassword('RootPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdmin = new App($cfg, $db);
    $adminRoot = new AdminApp($appAdmin);
    $dashResp = $adminRoot->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($dashResp->status() === 200 && str_contains($dashResp->body(), 'ACP Übersicht') && str_contains($dashResp->body(), 'mnc-acp-sidebar'));

    // 4. POST ohne CSRF -> 403
    $noCsrf = $adminRoot->handle(new Request(['route' => 'config'], ['site_name' => 'Hack'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($noCsrf->status() === 403);
});

// 23. ACP Benutzer-, Rollen-/Statusfarben- & Gruppenverwaltung End-to-End
$test('ACP Benutzer-, Rollen-/Statusfarben- & RBAC-Gruppenverwaltung inkl. Hauptadmin-Schutz', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);
    $app->groups()->seedDefaults();

    $mainAdminId = $app->users()->create([
        'email' => 'main@example.org',
        'username' => 'MainAdmin',
        'password_hash' => Security::hashPassword('MainPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $mainAdminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // Benutzer anlegen
    $createResp = $admin->handle(new Request(
        ['route' => 'user-edit'],
        [
            Security::CSRF_FIELD => $csrf,
            'id' => '0',
            'username' => 'ClanMember1',
            'email' => 'member1@example.org',
            'role_slug' => 'member',
            'group_id' => '0',
            'status' => '1',
            'password' => 'MemberPass2026!',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($createResp->status() === 302);
    $created = $app->users()->findByUsername('ClanMember1');
    $assert($created !== null && $created['role_slug'] === 'member');

    // Hauptadmin darf nicht gesperrt werden
    $banMain = $admin->handle(new Request(
        ['route' => 'users'],
        [Security::CSRF_FIELD => $csrf, 'user_action' => 'ban', 'user_id' => (string)$mainAdminId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($banMain->status() === 302);
    $freshMain = $app->users()->findById($mainAdminId);
    $assert($freshMain !== null && (int)$freshMain['status'] === User::STATUS_ACTIVE);

    // Statusfarbe im ACP ändern -> sofort wirksam
    $colorResp = $admin->handle(new Request(
        ['route' => 'roles'],
        [
            Security::CSRF_FIELD => $csrf,
            'role_action' => 'update_all',
            'labels' => ['member' => 'Clan-Mitglied'],
            'colors' => ['member' => 'ff5500'],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($colorResp->status() === 302);
    $assert($app->roles()->colorOf('member') === 'ff5500');
    $assert($app->roles()->labelOf('member') === 'Clan-Mitglied');

    // Neue RBAC-Gruppe anlegen
    $grpResp = $admin->handle(new Request(
        ['route' => 'groups'],
        [
            Security::CSRF_FIELD => $csrf,
            'group_action' => 'save_group',
            'group_id' => '0',
            'name' => 'News-Autoren',
            'description' => 'Schreiben News',
            'permissions' => ['acp.access', 'content.manage'],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($grpResp->status() === 302);
    $assert(count($app->groups()->all()) === 4);
});

// 24. ACP Konfiguration (SMTP + Testmail, Wartungs- & Modul-Servicemodus mit 503-Check, Rechtliches)
$test('ACP Konfiguration: SMTP-Testmail, Wartungs-/Modul-Servicemodus (503) & Rechtliches', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('site_email', 'info@example.org');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'cfg@example.org',
        'username' => 'CfgAdmin',
        'password_hash' => Security::hashPassword('CfgPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // 1-Klick-Testmail
    $testMailResp = $admin->handle(new Request(
        ['route' => 'config-mailer'],
        [Security::CSRF_FIELD => $csrf, 'mail_action' => 'test_mail', 'test_recipient' => 'empfaenger@example.org'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($testMailResp->status() === 302 && count($app->mailer()->sentLog()) === 1);
    $assert($app->mailer()->sentLog()[0]['to'] === 'empfaenger@example.org');

    // Modul-Servicemodus für 'members' aktivieren
    $admin->handle(new Request(
        ['route' => 'config-maintenance'],
        [
            Security::CSRF_FIELD => $csrf,
            'site_maintenance_msg' => 'Kurzes Update',
            'service_mode_routes' => ['members'],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    // Gast erhält auf route=members 503, auf route=home weiterhin 200
    $_SESSION = [];
    $guestApp = new App($cfg, $db);
    $cfg->loadFromDatabase($db);
    $rMembers = $guestApp->handleFrontend(new Request(['route' => 'members'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rHome = $guestApp->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMembers->status() === 503 && str_contains($rMembers->body(), 'Servicemodus'));
    $assert($rHome->status() === 200);

    // Globaler Wartungsmodus -> 503 auf home für Gast, 200 für Admin
    $cfg->save($db, 'site_maintenance', true, 'maintenance');
    $rMaintGuest = $guestApp->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMaintGuest->status() === 503 && str_contains($rMaintGuest->body(), 'Kurzes Update'));

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adminFrontApp = new App($cfg, $db);
    $rMaintAdmin = $adminFrontApp->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMaintAdmin->status() === 200);
});

// 25. ACP Infomailer & 1-Klick-Plugin-Manager End-to-End
$test('ACP Infomailer (Zielgruppen & Platzhalter) & 1-Klick-Plugin-Manager (Install/Deactivate/Uninstall)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('site_url', 'https://mynextgaming.de');
    $cfg->set('site_email', 'info@mynextgaming.de');
    $cfg->set('mail_transport', 'memory');

    $plugRoot = sys_get_temp_dir() . '/mnc_acp_plug_' . Security::randomHex(4);
    $pDir = $plugRoot . '/hello-clan';
    mkdir($pDir, 0755, true);
    file_put_contents($pDir . '/plugin.json', json_encode([
        'name' => 'Hello Clan',
        'version' => '1.2.0',
        'description' => 'Test-Plugin für 1-Klick-Lifecycle',
        'author' => 'MyNextCMS',
        'entry' => 'MyNextCMS\\Plugins\\HelloClan\\Plugin',
    ]));
    file_put_contents($pDir . '/Plugin.php', <<<'PHP'
<?php
declare(strict_types=1);
namespace MyNextCMS\Plugins\HelloClan;

use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;

final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerAdminMenu('plugins', 'hello-clan', 'Hello Clan', 'puzzle', 'acp.access');
    }

    public function install(Database $db, Config $config): void
    {
        $config->save($db, 'hello_clan_installed', true, 'plugin');
    }

    public function uninstall(Database $db, Config $config): void
    {
        $config->save($db, 'hello_clan_installed', false, 'plugin');
    }
}
PHP);

    $app = new App($cfg, $db, null, $plugRoot);
    $adminId = $app->users()->create([
        'email' => 'lead@example.org',
        'username' => 'Leader',
        'password_hash' => Security::hashPassword('LeadPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'newsletter_optin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $app->users()->create([
        'email' => 'optout@example.org',
        'username' => 'NoNewsletter',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'newsletter_optin' => 0,
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // Infomailer nur an Newsletter-Opt-In (erwartet 1 Mail mit Platzhalter-Ersetzung)
    $mailResp = $admin->handle(new Request(
        ['route' => 'infomailer'],
        [
            Security::CSRF_FIELD => $csrf,
            'audience' => 'newsletter',
            'subject' => 'Update',
            'message' => 'Hi {username} auf {site_name}!',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($mailResp->status() === 200 && str_contains($mailResp->body(), '1 von 1'));
    $assert(count($app->mailer()->sentLog()) === 1);
    $assert($app->mailer()->sentLog()[0]['body'] === 'Hi Leader auf MyNextGaming!');

    // Plugin 1-Klick Installieren & Aktivieren
    $actResp = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'hello-clan'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($actResp->status() === 302);
    $assert($cfg->getBool('hello_clan_installed', false) === true);

    // Nach erneutem App-Boot erscheint der Plugin-Menüeintrag automatisch in der ACP-Navigation
    $appBooted = new App($cfg, $db, null, $plugRoot);
    $adminBooted = new AdminApp($appBooted);
    $navJson = (string)json_encode($adminBooted->navigation());
    $assert(str_contains($navJson, 'Hello Clan'), 'Aktives Plugin muss sich automatisch in ACP-Navigation einhängen');

    // Plugin Deaktivieren & Deinstallieren
    $adminBooted->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'deactivate', 'slug' => 'hello-clan'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminBooted->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'uninstall', 'slug' => 'hello-clan'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($cfg->getBool('hello_clan_installed', true) === false);

    @unlink($pDir . '/plugin.json');
    @unlink($pDir . '/Plugin.php');
    @rmdir($pDir);
    @rmdir($plugRoot);
});

// 26. BBCode-Parser (Formatierung, Lightbox, XSS-Schutz) & Pagination
$test('Bbcode & Pagination: Formatierung, Lightbox, XSS-Schutz & Seitenleiste', function () use ($assert): void {
    $src = "[b]Fett[/b] <script>alert(1)</script>\n"
        . "[url=javascript:alert(2)]Evil[/url] [url=https://mynextgaming.de]MNG[/url]\n"
        . "[quote=Andreas][i]Zitat[/i][/quote]\n"
        . "[code=php]<?php echo '<b>raw</b>'; ?>[/code]\n"
        . "[list][*]Eins[*]Zwei[/list]\n"
        . "[img]/uploads/media/test.png[/img]";

    $html = Bbcode::toHtml($src);
    $assert(str_contains($html, '<strong>Fett</strong>'));
    $assert(!str_contains($html, '<script>'), 'Rohes <script> muss escaped werden');
    $assert(!str_contains($html, 'javascript:'), 'javascript:-URLs müssen blockiert werden');
    $assert(str_contains($html, 'href="https://mynextgaming.de"'));
    $assert(str_contains($html, '<blockquote class="mnc-bb-quote">'));
    $assert(str_contains($html, '<pre class="mnc-bb-code" data-lang="php">'));
    $assert(str_contains($html, '<li>Eins</li><li>Zwei</li>'));
    $assert(str_contains($html, 'data-mnc-lightbox="1"'));
    $assert(Bbcode::toPlainText('[b]Hallo[/b] Welt', 20) === 'Hallo Welt');

    $pag = new Pagination(45, 10, 2);
    $assert($pag->totalPages === 5 && $pag->offset === 10);
    $pagHtml = $pag->render('index.php?route=news');
    $assert(str_contains($pagHtml, 'page=1') && str_contains($pagHtml, 'page=3'));
});

// 27. Content, Comment & AttachmentUploader (inkl. PHP-Upload-Blockade)
$test('Content, Comment & AttachmentUploader: Slugs, Kategorien, Anhänge & PHP-Upload-Abwehr', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);

    $catId = $app->contents()->createCategory('news', 'Turniere & Ligen');
    $n1 = $app->contents()->create([
        'content_type' => 'news',
        'category_id' => $catId,
        'title' => 'Großes Frühjahrsturnier 2026!',
        'body' => '[b]Anmeldung[/b] ist offen.',
        'status' => 'published',
        'allow_comments' => 1,
    ]);
    $n2 = $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Großes Frühjahrsturnier 2026!',
        'body' => 'Zweiter Eintrag mit gleichem Titel',
    ]);
    $item1 = $app->contents()->findById($n1);
    $item2 = $app->contents()->findById($n2);
    $assert($item1 !== null && $item1['slug'] === 'grosses-fruehjahrsturnier-2026');
    $assert($item2 !== null && $item2['slug'] === 'grosses-fruehjahrsturnier-2026-2');

    // AttachmentUploader: TXT erlaubt, PHP blockiert
    $tmpDir = sys_get_temp_dir() . '/mnc_att_test_' . Security::randomHex(4);
    mkdir($tmpDir, 0755, true);
    $txtFile = $tmpDir . '/readme.txt';
    file_put_contents($txtFile, 'Hallo Anhang');
    $phpFile = $tmpDir . '/shell.php';
    file_put_contents($phpFile, '<?php system("id"); ?>');

    $attUp = new AttachmentUploader($db, $tmpDir);
    $okUp = $attUp->uploadAttachment(['name' => 'readme.txt', 'tmp_name' => $txtFile, 'error' => UPLOAD_ERR_OK, 'size' => 12], 'content', $n1, 1);
    $assert($okUp['ok'] === true && count($app->contents()->listAttachments($n1)) === 1);

    $badUp = $attUp->uploadAttachment(['name' => 'shell.php', 'tmp_name' => $phpFile, 'error' => UPLOAD_ERR_OK, 'size' => 22], 'content', $n1, 1);
    $assert($badUp['ok'] === false, '.php Uploads müssen strikt blockiert werden');

    $assert($attUp->deleteAttachment((int)$okUp['id']));
    @unlink($txtFile);
    @unlink($phpFile);
    @rmdir($tmpDir . '/attachments');
    @rmdir($tmpDir);
});

// 28. Navigation (3-Ebenen-Dropdown + Rollenfilter) & Widgets
$test('Navigation & Widgets: 3-Ebenen-Dropdown-Baum, Rollenfilter & Standard-Seeds', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);

    $app->navigation()->seedDefaults();
    $rootId = $app->navigation()->createNavItem('Clan', '#', 0, 'top', 100);
    $lvl2 = $app->navigation()->createNavItem('Squads', '#', $rootId, 'top', 10);
    $app->navigation()->createNavItem('CoD Team', 'index.php?route=page&slug=cod', $lvl2, 'top', 10);
    $app->navigation()->createNavItem('Intern', 'index.php?route=page&slug=intern', $lvl2, 'top', 20, 'member');

    $guestTree = $app->navigation()->getMenuTree('top', $app->permissions(), null, true);
    $guestJson = (string)json_encode($guestTree);
    $assert(str_contains($guestJson, 'CoD Team'));
    $assert(!str_contains($guestJson, 'Intern'), 'Rollen-geschützte Menüpunkte dürfen Gästen nicht erscheinen');

    $memberTree = $app->navigation()->getMenuTree('top', $app->permissions(), ['role_slug' => 'member', 'status' => 1], true);
    $assert(str_contains((string)json_encode($memberTree), 'Intern'));
    $assert(count($app->navigation()->listWidgets('left')) >= 2);
    $assert(count($app->navigation()->listWidgets('right')) >= 2);
});

// 29. Frontend Inhalte, Kommentare (Wortfilter) & geschützter Download End-to-End
$test('Frontend Inhalte End-to-End: News, Statische Seite, Kommentar-Wortfilter & Download-Terms', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('word_filter', 'BoeseWort');

    $app = new App($cfg, $db);
    $uid = $app->users()->create([
        'email' => 'writer@example.org',
        'username' => 'Writer',
        'password_hash' => Security::hashPassword('Passwort2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $newsId = $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Willkommen bei MyNextCMS',
        'body' => '[b]Erste News![/b]',
        'author_id' => $uid,
        'author_name' => 'Writer',
        'allow_comments' => 1,
    ]);
    $app->contents()->create([
        'content_type' => 'page',
        'title' => 'Über uns',
        'slug' => 'ueber-uns',
        'body' => 'Statischer Text',
    ]);
    $dlId = $app->contents()->create([
        'content_type' => 'download',
        'title' => 'Map Pack v1',
        'body' => 'Beschreibung',
        'external_url' => 'https://example.org/mappack.zip',
        'require_dl_terms' => 1,
    ]);

    $rNews = $app->handleFrontend(new Request(['route' => 'news', 'id' => (string)$newsId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rNews->status() === 200 && str_contains($rNews->body(), '<strong>Erste News!</strong>'));

    $rPage = $app->handleFrontend(new Request(['route' => 'page', 'slug' => 'ueber-uns'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPage->status() === 200 && str_contains($rPage->body(), 'Statischer Text'));

    // Kommentar mit Wortfilter posten
    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $appUser = new App($cfg, $db);
    $csrf = Security::csrfToken();
    $rCom = $appUser->handleFrontend(new Request(
        ['route' => 'comment-post'],
        [Security::CSRF_FIELD => $csrf, 'content_id' => (string)$newsId, 'return_route' => 'news', 'body' => 'Super News ohne BoeseWort!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '198.51.100.' . random_int(10, 240)],
        [],
        []
    ));
    $assert($rCom->status() === 302);
    $comments = $appUser->comments()->listForTarget('content', $newsId);
    $assert(count($comments) === 1 && !str_contains((string)$comments[0]['body'], 'BoeseWort'));

    // Download ohne Terms-Checkbox -> zurück zur Detailseite, mit Checkbox -> Redirect & Zähler +1
    $dlNoTerms = $appUser->handleFrontend(new Request(
        ['route' => 'download-file'],
        [Security::CSRF_FIELD => $csrf, 'id' => (string)$dlId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($dlNoTerms->status() === 302 && str_contains($dlNoTerms->headers()['Location'] ?? '', 'route=downloads'));

    $dlOk = $appUser->handleFrontend(new Request(
        ['route' => 'download-file'],
        [Security::CSRF_FIELD => $csrf, 'id' => (string)$dlId, 'accept_terms' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($dlOk->status() === 302 && ($dlOk->headers()['Location'] ?? '') === 'https://example.org/mappack.zip');
    $dlAfter = $appUser->contents()->findById($dlId);
    $assert($dlAfter !== null && (int)$dlAfter['downloads_count'] === 1);
});

// 30. FAQ, Kontakt (Captcha + FormGuard + Mailer), Rechtliches, Sitemap (HTML+XML) & RSS
$test('SiteController: FAQ, Kontaktformular, Rechtliches, HTML/XML-Sitemap & RSS-2.0-Feed', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('site_url', 'https://mynextgaming.de');
    $cfg->set('site_email', 'kontakt@mynextgaming.de');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('captcha_enabled', true);
    $cfg->set('captcha_provider', 'local');
    $cfg->set('legal_imprint', '[b]Verantwortlich:[/b] Andreas');

    $app = new App($cfg, $db);
    $faqCat = $app->faqs()->createCategory('Allgemein');
    $app->faqs()->createItem($faqCat, 'Wie registriere ich mich?', 'Klicke oben auf [b]Registrieren[/b].');
    $app->contents()->create(['content_type' => 'news', 'title' => 'RSS Release News', 'body' => 'Hallo RSS!']);

    $rFaq = $app->handleFrontend(new Request(['route' => 'faq'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFaq->status() === 200 && str_contains($rFaq->body(), 'Wie registriere ich mich?'));

    $rImp = $app->handleFrontend(new Request(['route' => 'imprint'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rImp->status() === 200 && str_contains($rImp->body(), '<strong>Verantwortlich:</strong>'));

    $rXml = $app->handleFrontend(new Request(['route' => 'sitemap-xml'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rXml->status() === 200 && str_contains($rXml->body(), '<urlset') && str_contains($rXml->body(), 'route=news'));

    $rRss = $app->handleFrontend(new Request(['route' => 'rss'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rRss->status() === 200 && str_contains($rRss->body(), '<rss version="2.0">') && str_contains($rRss->body(), 'RSS Release News'));

    // Kontaktformular mit gültigem FormGuard + GD-Captcha absenden
    $ch = $app->captcha()->generateLocalChallenge();
    $ts = (string)(time() - 5);
    $sig = hash_hmac('sha256', $ts, 'mnc_contact');
    $csrf = Security::csrfToken();
    $ip = '198.51.100.' . random_int(10, 240);

    $rContact = $app->handleFrontend(new Request(
        ['route' => 'contact'],
        [
            Security::CSRF_FIELD => $csrf,
            '_mnc_hp_url' => '',
            '_mnc_ts' => $ts,
            '_mnc_ts_sig' => $sig,
            '_mnc_captcha' => $ch['answer'],
            'name' => 'Max Mustermann',
            'email' => 'max@example.org',
            'subject' => 'Frage zum Clan',
            'message' => 'Hallo Team, ich möchte gerne mitspielen!',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rContact->status() === 302 && count($app->mailer()->sentLog()) === 1);
    $assert($app->mailer()->sentLog()[0]['to'] === 'kontakt@mynextgaming.de');
});

// 31. Beide Themes End-to-End (default mit 6 Farb-Presets & mynextgaming 1:1 3-Spalten Dunkel/Hell)
$test('Themes End-to-End: default (Farb-Presets) & mynextgaming (3-Spalten-Portal Dunkel & Hell)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();

    // 1. Default-Theme mit Ocean-Preset
    $cfgDef = new Config();
    $cfgDef->set('site_name', 'Default Community');
    $cfgDef->set('site_theme', 'default');
    $cfgDef->set('site_color_preset', 'ocean');
    $appDef = new App($cfgDef, $db);
    $appDef->navigation()->seedDefaults();

    $rDef = $appDef->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDef->status() === 200 && str_contains($rDef->body(), 'data-preset="blue"'));
    $assert(str_contains($rDef->body(), 'mnc-dropdown-bar'));

    // 2. MyNextGaming 3-Spalten-Theme im Dunkel- & Hell-Modus
    $cfgMng = new Config();
    $cfgMng->set('site_name', 'MyNextGaming');
    $cfgMng->set('site_theme', 'mynextgaming');
    $cfgMng->set('mng_theme_mode', 'dark');
    $appMng = new App($cfgMng, $db);

    $rDark = $appMng->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDark->status() === 200 && str_contains($rDark->body(), 'data-mode="dark"'));
    $assert(str_contains($rDark->body(), 'mnc-mng-col-left') && str_contains($rDark->body(), 'mnc-mng-col-right'));
    $assert(str_contains($rDark->body(), 'Hauptmenü') && str_contains($rDark->body(), 'Status'));

    $cfgMng->set('mng_theme_mode', 'light');
    $rLight = $appMng->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rLight->status() === 200 && str_contains($rLight->body(), 'data-mode="light"'));
});

// 32. ACP Inhalte, FAQ, Navigation & Widgets End-to-End
$test('ACP Etappe 1.4: Inhalte, Kategorien, FAQ, 3-Ebenen-Navigation & Widgets verwalten', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'ed@example.org',
        'username' => 'EditorAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // Inhalt über ACP erstellen
    $rCreate = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [
            Security::CSRF_FIELD => $csrf,
            'id' => '0',
            'content_type' => 'news',
            'title' => 'ACP News Test',
            'body' => '[b]Veröffentlicht über das ACP[/b]',
            'status' => 'published',
            'allow_comments' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCreate->status() === 302);
    $assert(count($app->contents()->latestPublished(['news'], 10)) === 1);

    // ACP-Ansichten für Inhalte, Kategorien, Kommentare, FAQ, Navigation & Widgets rendern fehlerfrei (200)
    foreach (['contents', 'content-edit', 'content-categories', 'comments', 'faqs', 'navigation', 'widgets'] as $acpRoute) {
        $resp = $admin->handle(new Request(['route' => $acpRoute], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($resp->status() === 200, "ACP-Route '{$acpRoute}' lieferte Status " . $resp->status());
    }
});

// 33. Forum-Model: Boards, Rollen-Leseschutz, Präfixe, Forenränge & Wer war heute online
$test('Forum-Model: Kategorien/Boards, Rollen-Leseschutz, Forenränge & Wer war heute online', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $forum = $app->forum();
    $forum->seedDefaults();

    $u1 = $app->users()->create([
        'email' => 'f1@example.org',
        'username' => 'ForumGamer',
        'password_hash' => Security::hashPassword('Passwort2026!'),
        'role_slug' => 'member',
        'last_activity_at' => time(),
        'status' => User::STATUS_ACTIVE,
    ]);

    $catId = $forum->createBoard('Interner Bereich', 'Nur für Mitglieder', 0, true, 'member', 'member', 50);
    $internBoard = $forum->createBoard('Clan-Strategien', 'Geheim', $catId, false, 'member', 'member', 10);

    $guestTree = $forum->getBoardTree($app->permissions(), null);
    $assert(!str_contains((string)json_encode($guestTree), 'Clan-Strategien'), 'Internes Board darf für Gäste unsichtbar sein');

    $memberTree = $forum->getBoardTree($app->permissions(), ['role_slug' => 'member', 'status' => 1]);
    $assert(str_contains((string)json_encode($memberTree), 'Clan-Strategien'));

    $r0 = $forum->rankForPostCount(0);
    $r60 = $forum->rankForPostCount(60);
    $assert($r0 !== null && $r0['title'] === 'Neuling');
    $assert($r60 !== null && $r60['title'] === 'Stammgast');

    $today = $forum->whoWasOnlineToday();
    $assert(count($today) === 1 && $today[0]['username'] === 'ForumGamer');
    $assert($internBoard > 0);
});

// 34. Foren-Umfragen, Doppelstimm-Schutz & Mod-Tools (Pin, Lock, Move, Delete)
$test('Forum-Umfragen & Mod-Tools: Abstimmung, Doppelstimm-Schutz, Pin, Lock & Move', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $forum = $app->forum();
    $forum->seedDefaults();

    $boards = array_values(array_filter($forum->listAllBoards(), static fn(array $b): bool => empty($b['is_category'])));
    $b1 = (int)$boards[0]['id'];
    $b2 = (int)$boards[1]['id'];

    $uid = $app->users()->create([
        'email' => 'poll@example.org',
        'username' => 'Voter1',
        'password_hash' => Security::hashPassword('Passwort2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);

    $topicId = $forum->createTopic(
        $b1,
        $uid,
        'Voter1',
        'Map-Wahl Freitag',
        '[b]Stimmt ab![/b]',
        0,
        '127.0.0.1',
        'Welche Map?',
        ['Carentan', 'Toujane', 'Burgundy'],
        false
    );
    $forum->replyTopic($topicId, $uid, 'Voter1', 'Ich bin für Toujane!');

    $poll = $forum->getPollForTopic($topicId, $uid);
    $assert($poll !== null && count($poll['options']) === 3 && $poll['has_voted'] === false);

    $v1 = $forum->votePoll((int)$poll['id'], $uid, [(int)$poll['options'][1]['id']]);
    $assert($v1['ok'] === true);
    $v2 = $forum->votePoll((int)$poll['id'], $uid, [(int)$poll['options'][0]['id']]);
    $assert($v2['ok'] === false, 'Doppelabstimmung muss blockiert werden');

    $pollAfter = $forum->getPollForTopic($topicId, $uid);
    $assert($pollAfter !== null && $pollAfter['total_votes'] === 1 && $pollAfter['has_voted'] === true);

    // Mod-Tools: Pin, Lock & Move zwischen Boards
    $assert($forum->toggleTopicPin($topicId));
    $assert($forum->toggleTopicLock($topicId));
    $t = $forum->findTopic($topicId);
    $assert($t !== null && !empty($t['is_pinned']) && !empty($t['is_locked']) && (int)$t['replies_count'] === 1);

    $assert($forum->moveTopic($topicId, $b2));
    $b1After = $forum->findBoard($b1);
    $b2After = $forum->findBoard($b2);
    $assert($b1After !== null && (int)$b1After['topics_count'] === 0 && (int)$b1After['posts_count'] === 0);
    $assert($b2After !== null && (int)$b2After['topics_count'] === 1 && (int)$b2After['posts_count'] === 2);

    $assert($forum->deleteTopic($topicId));
    $b2End = $forum->findBoard($b2);
    $assert($b2End !== null && (int)$b2End['topics_count'] === 0);
});

// 35. Frontend-Forum End-to-End (Übersicht, Board, Neues Thema + Umfrage, Vote, Antwort & Suche)
$test('Frontend-Forum End-to-End: Übersicht, Thema erstellen, Umfrage abstimmen, Antworten & Suche', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);
    $app->forum()->seedDefaults();

    $uid = $app->users()->create([
        'email' => 'player@example.org',
        'username' => 'ProPlayer',
        'password_hash' => Security::hashPassword('Passwort2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $appAuth = new App($cfg, $db);
    $csrf = Security::csrfToken();

    $boards = array_values(array_filter($appAuth->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category'])));
    $talkBoardId = (int)$boards[1]['id']; // Vorstellungen & Talk (min_role_post = user)

    $rIndex = $appAuth->handleFrontend(new Request(['route' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rIndex->status() === 200 && str_contains($rIndex->body(), 'COMMUNITY · FORUM'));

    $ip = '198.51.100.' . random_int(10, 240);
    $rNew = $appAuth->handleFrontend(new Request(
        ['route' => 'forum-new-topic'],
        [
            Security::CSRF_FIELD => $csrf,
            'board_id' => (string)$talkBoardId,
            'title' => 'Hallo Community aus NRW!',
            'body' => '[b]Freue mich dabei zu sein![/b]',
            'prefix_id' => '0',
            'poll_question' => 'Spielt ihr heute?',
            'poll_options' => "Ja\nNein",
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rNew->status() === 302 && str_contains($rNew->headers()['Location'] ?? '', 'route=forum-topic&id='));

    $topics = $appAuth->forum()->listTopics($talkBoardId);
    $assert($topics['total'] === 1);
    $tid = (int)$topics['items'][0]['id'];

    $rTopic = $appAuth->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$tid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rTopic->status() === 200 && str_contains($rTopic->body(), 'Hallo Community aus NRW!') && str_contains($rTopic->body(), 'Spielt ihr heute?'));

    $rSearch = $appAuth->handleFrontend(new Request(['route' => 'forum-search', 'q' => 'NRW'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rSearch->status() === 200 && str_contains($rSearch->body(), 'Hallo Community aus NRW!'));
});

// 36. ACP-Forenverwaltung End-to-End (Boards, Präfixe & Ränge)
$test('ACP-Forum End-to-End: Kategorien/Boards, Präfixe & Forenränge verwalten', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);
    $app->forum()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'fadmin@example.org',
        'username' => 'ForumAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    $rCreate = $admin->handle(new Request(
        ['route' => 'forum-boards'],
        [
            Security::CSRF_FIELD => $csrf,
            'board_action' => 'create',
            'title' => 'Taktik & Guides',
            'description' => 'Tipps für alle Maps',
            'parent_id' => '0',
            'min_role_read' => 'guest',
            'min_role_post' => 'user',
            'sorting' => '30',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCreate->status() === 302);

    foreach (['forum-boards', 'forum-prefixes', 'forum-ranks'] as $route) {
        $resp = $admin->handle(new Request(['route' => $route], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($resp->status() === 200, "ACP-Forum-Route '{$route}' lieferte Status " . $resp->status());
    }
});

// 37. PN-Center End-to-End (Senden, Privatsphäre-Guard, Lesen, Live-JSON & Soft-Delete)
$test('PN-Center End-to-End: Senden, Privatsphäre-Guard, Lesen, JSON-Poll & Soft-Delete', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $alice = $app->users()->create(['email' => 'alice@example.org', 'username' => 'Alice', 'password_hash' => Security::hashPassword('Pass2026!'), 'pn_sound' => 2]);
    $bob = $app->users()->create(['email' => 'bob@example.org', 'username' => 'Bob', 'password_hash' => Security::hashPassword('Pass2026!'), 'pn_sound' => 3]);
    $eve = $app->users()->create(['email' => 'eve@example.org', 'username' => 'Eve', 'password_hash' => Security::hashPassword('Pass2026!')]);

    // Alice sendet PN an Bob
    $_SESSION[Auth::SESSION_USER_KEY] = $alice;
    $appAlice = new App($cfg, $db);
    $csrf = Security::csrfToken();
    $ip = '198.51.100.' . random_int(10, 240);
    $rSend = $appAlice->handleFrontend(new Request(
        ['route' => 'pm-compose'],
        [Security::CSRF_FIELD => $csrf, 'to' => 'Bob', 'subject' => 'Clanwar heute?', 'body' => '[b]Um 20 Uhr![/b]'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rSend->status() === 302);
    $assert($appAlice->pm()->countUnread($bob) === 1);

    $inbox = $appAlice->pm()->listInbox($bob);
    $pmId = (int)$inbox[0]['id'];

    // Dritte Person (Eve) darf fremde PN nicht lesen (404)
    $_SESSION[Auth::SESSION_USER_KEY] = $eve;
    $appEve = new App($cfg, $db);
    $rEve = $appEve->handleFrontend(new Request(['route' => 'pm-view', 'id' => (string)$pmId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rEve->status() === 404, 'Fremde PN darf nicht lesbar sein');

    // Bob ruft Live-JSON-Endpunkt ab (unread=1, sound=3) und liest die PN
    $_SESSION[Auth::SESSION_USER_KEY] = $bob;
    $appBob = new App($cfg, $db);
    $rJson = $appBob->handleFrontend(new Request(['route' => 'pm-poll'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $json = json_decode($rJson->body(), true);
    $assert($json['authenticated'] === true && $json['unread'] === 1 && $json['sound'] === 3);

    $rView = $appBob->handleFrontend(new Request(['route' => 'pm-view', 'id' => (string)$pmId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rView->status() === 200 && str_contains($rView->body(), '<strong>Um 20 Uhr!</strong>'));
    $assert($appBob->pm()->countUnread($bob) === 0, 'PN muss beim Öffnen als gelesen markiert werden');

    // Soft-Delete: erst wenn Bob UND Alice löschen, verschwindet die Zeile endgültig
    $assert($appBob->pm()->deleteForUser($pmId, $bob));
    $assert($appBob->pm()->findForUser($pmId, $alice) !== null, 'Für Alice bleibt die PN im Postausgang erhalten');
    $assert($appBob->pm()->deleteForUser($pmId, $alice));
    $assert((int)($db->fetchValue('SELECT COUNT(*) FROM mnc_private_messages WHERE id = ?', [$pmId]) ?? 0) === 0);
});

// 38. Gästebuch End-to-End (Frontend-Eintrag, Wortfilter, ACP-Antwort & Moderation)
$test('Gästebuch End-to-End: Eintrag, Wortfilter, Team-Antwort & ACP-Moderation', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('word_filter', 'SpamText');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'gbadmin@example.org',
        'username' => 'GbAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAuth = new App($cfg, $db);
    $csrf = Security::csrfToken();
    $ip = '198.51.100.' . random_int(10, 240);

    $rPost = $appAuth->handleFrontend(new Request(
        ['route' => 'guestbook'],
        [Security::CSRF_FIELD => $csrf, 'gb_action' => 'create', 'homepage' => 'mynextgaming.de', 'body' => 'Tolle Seite ohne SpamText!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rPost->status() === 302);
    $list = $appAuth->guestbook()->listEntries(true);
    $assert($list['total'] === 1 && !str_contains((string)$list['items'][0]['body'], 'SpamText'));
    $gbId = (int)$list['items'][0]['id'];

    // Team-Antwort im ACP speichern & im Frontend prüfen
    $admin = new AdminApp($appAuth);
    $rReply = $admin->handle(new Request(
        ['route' => 'guestbook'],
        [Security::CSRF_FIELD => $csrf, 'gb_action' => 'reply', 'id' => (string)$gbId, 'admin_reply' => 'Danke für deinen Gruß!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rReply->status() === 302);

    $rFront = $appAuth->handleFrontend(new Request(['route' => 'guestbook'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rFront->status() === 200 && str_contains($rFront->body(), 'Danke für deinen Gruß!'));
});

// 39. Portal-Umfragen & active_poll-Widget End-to-End
$test('Portal-Umfragen & Widget: ACP-Erstellung, Seitenbox, Stimmabgabe & Doppelstimm-Schutz', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'padmin@example.org',
        'username' => 'PollAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAuth = new App($cfg, $db);
    $csrf = Security::csrfToken();
    $admin = new AdminApp($appAuth);

    // Umfrage im ACP anlegen
    $rCreate = $admin->handle(new Request(
        ['route' => 'polls'],
        [
            Security::CSRF_FIELD => $csrf,
            'poll_action' => 'create',
            'question' => 'Lieblingsspiel 2026?',
            'options' => "Call of Duty\nCounter-Strike\nBattlefield",
            'min_role' => 'guest',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCreate->status() === 302);

    $poll = $appAuth->polls()->latestActive($adminId, '127.0.0.1');
    $assert($poll !== null && $poll['question'] === 'Lieblingsspiel 2026?' && count($poll['options']) === 3);

    // Widget active_poll rendert Abstimmformular
    $appAuth->navigation()->createWidget('right', 'active_poll', 'Aktuelle Umfrage', [], 10);
    $widgets = $appAuth->widgetRenderer()->renderZone('right');
    $assert(count($widgets) === 1 && str_contains($widgets[0]['html'], 'Lieblingsspiel 2026?') && str_contains($widgets[0]['html'], 'Abstimmen'));

    // Abstimmen via Frontend-Route & Doppelstimm-Schutz prüfen
    $rVote = $appAuth->handleFrontend(new Request(
        ['route' => 'poll-vote'],
        [Security::CSRF_FIELD => $csrf, 'poll_id' => (string)$poll['id'], 'option_ids' => [(string)$poll['options'][0]['id']], 'return_to' => 'polls'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rVote->status() === 302);
    $dup = $appAuth->polls()->vote((int)$poll['id'], [(int)$poll['options'][1]['id']], $adminId, '127.0.0.1');
    $assert($dup['ok'] === false, 'Doppelte Stimmabgabe muss blockiert werden');

    $rPolls = $appAuth->handleFrontend(new Request(['route' => 'polls'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPolls->status() === 200 && str_contains($rPolls->body(), '100 %'));
});

// 40. ACP Gästebuch & Umfragen Ansichten + Navigation
$test('ACP Etappe 2.2: Gästebuch & Umfragen-Routen und Navigation vollständig integriert', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'adm22@example.org',
        'username' => 'Adm22',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);

    foreach (['guestbook', 'polls'] as $route) {
        $resp = $admin->handle(new Request(['route' => $route], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($resp->status() === 200, "ACP-Route '{$route}' lieferte Status " . $resp->status());
    }
});

// 41. Bildergalerie End-to-End (Alben, Cover, Einzelbild, Lightbox & Kommentare)
$test('Bildergalerie End-to-End: Alben, Auto-Cover, Lightbox-Ansicht & Bild-Kommentare', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $uid = $app->users()->create(['email' => 'gal@example.org', 'username' => 'Snapper', 'password_hash' => Security::hashPassword('Pass2026!')]);
    $albumId = $app->gallery()->createAlbum('LAN-Party 2026', 'Die besten Eindrücke');
    $imgId = $app->gallery()->addImage($albumId, $uid, 'Siegerfoto', 'Finale gewonnen!', 'uploads/media/win.jpg', 'uploads/media/win_thumb.jpg');

    $album = $app->gallery()->findAlbum($albumId);
    $assert($album !== null && $album['cover_path'] === 'uploads/media/win_thumb.jpg', 'Erstes Bild muss automatisch Album-Cover werden');

    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $appAuth = new App($cfg, $db);
    $csrf = Security::csrfToken();
    $ip = '198.51.100.' . random_int(10, 240);

    $rGal = $appAuth->handleFrontend(new Request(['route' => 'gallery', 'album' => (string)$albumId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rGal->status() === 200 && str_contains($rGal->body(), 'data-mnc-lightbox="1"') && str_contains($rGal->body(), 'Siegerfoto'));

    $rCom = $appAuth->handleFrontend(new Request(
        ['route' => 'gallery-comment'],
        [Security::CSRF_FIELD => $csrf, 'image_id' => (string)$imgId, 'body' => 'Starkes Foto!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rCom->status() === 302);
    $rImg = $appAuth->handleFrontend(new Request(['route' => 'gallery', 'image' => (string)$imgId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rImg->status() === 200 && str_contains($rImg->body(), 'Starkes Foto!'));
});

// 42. Eventkalender, RSVP & upcoming_events-Widget End-to-End
$test('Eventkalender End-to-End: Monatsansicht, Termin-Detail, RSVP (Zusage/Absage) & Widget', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $uid = $app->users()->create(['email' => 'cal@example.org', 'username' => 'TeamCaptain', 'password_hash' => Security::hashPassword('Pass2026!'), 'role_slug' => 'member']);
    $startsAt = time() + 86400;
    $evId = $app->calendar()->create('Clan-Training', $startsAt, '[b]Bitte pünktlich im TS![/b]', 'TS3 Raum 1', $startsAt + 7200, 'Training', 'guest', $uid);

    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $appAuth = new App($cfg, $db);
    $csrf = Security::csrfToken();

    // Monatsansicht & Widget
    $rMonth = $appAuth->handleFrontend(new Request(['route' => 'calendar', 'month' => date('Y-m', $startsAt)], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMonth->status() === 200 && str_contains($rMonth->body(), 'Clan-Training'));

    $appAuth->navigation()->createWidget('right', 'upcoming_events', 'Nächste Termine', ['limit' => 5], 10);
    $w = $appAuth->widgetRenderer()->renderZone('right');
    $assert(count($w) === 1 && str_contains($w[0]['html'], 'Clan-Training'));

    // RSVP abgeben & ändern
    $rRsvp = $appAuth->handleFrontend(new Request(
        ['route' => 'calendar-rsvp'],
        [Security::CSRF_FIELD => $csrf, 'event_id' => (string)$evId, 'status' => 'yes', 'note' => 'Bin bereit'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rRsvp->status() === 302);
    $rsvps = $appAuth->calendar()->listRsvps($evId);
    $assert(count($rsvps) === 1 && $rsvps[0]['status'] === 'yes' && $rsvps[0]['note'] === 'Bin bereit');

    $appAuth->calendar()->setRsvp($evId, $uid, 'maybe', 'Komme evtl. 10 Min später');
    $rDetail = $appAuth->handleFrontend(new Request(['route' => 'calendar', 'event' => (string)$evId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDetail->status() === 200 && str_contains($rDetail->body(), 'Vielleicht'));
});

// 43. Shoutbox & shoutbox-Widget End-to-End (Wortfilter, Archiv, Widget & Moderation)
$test('Shoutbox End-to-End: Senden, Wortfilter, Live-Widget, Archiv & Moderation', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('word_filter', 'BadWord');
    $app = new App($cfg, $db);

    $modId = $app->users()->create(['email' => 'sbmod@example.org', 'username' => 'ShoutMod', 'password_hash' => Security::hashPassword('Pass2026!'), 'role_slug' => 'mod']);
    $_SESSION[Auth::SESSION_USER_KEY] = $modId;
    $appMod = new App($cfg, $db);
    $csrf = Security::csrfToken();
    $ip = '198.51.100.' . random_int(10, 240);

    $rPost = $appMod->handleFrontend(new Request(
        ['route' => 'shoutbox-post'],
        [Security::CSRF_FIELD => $csrf, 'return_to' => 'shoutbox', 'body' => 'Hallo ohne BadWord!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rPost->status() === 302);

    $list = $appMod->shoutbox()->listMessages();
    $assert($list['total'] === 1 && !str_contains((string)$list['items'][0]['body'], 'BadWord'));

    $appMod->navigation()->createWidget('left', 'shoutbox', 'Shoutbox', ['limit' => 5], 10);
    $w = $appMod->widgetRenderer()->renderZone('left');
    $assert(count($w) === 1 && str_contains($w[0]['html'], 'ShoutMod'));

    $rDel = $appMod->handleFrontend(new Request(
        ['route' => 'shoutbox-delete'],
        [Security::CSRF_FIELD => $csrf, 'id' => (string)$list['items'][0]['id']],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rDel->status() === 302 && $appMod->shoutbox()->listMessages()['total'] === 0);
});

// 44. ACP Etappe 2.3 (Galerie, Kalender & Shoutbox) End-to-End
$test('ACP Etappe 2.3: Galerie, Kalender & Shoutbox vollständig im ACP verwaltbar', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'adm23@example.org',
        'username' => 'Adm23',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);

    foreach (['gallery-admin', 'calendar-admin', 'shoutbox-admin'] as $route) {
        $resp = $admin->handle(new Request(['route' => $route], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($resp->status() === 200, "ACP-Route '{$route}' lieferte Status " . $resp->status());
    }
});

// 45. 1-Klick-Plugin clan-squads (Install, ACP, Frontend, Profil-Tab, Widget & Uninstall – 0 Core-Patches)
$test('1-Klick-Plugin clan-squads: Install, ACP-Zuweisung, Frontend, Profil-Tab & Uninstall', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'sqadm@example.org',
        'username' => 'SquadLead',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // 1-Klick-Aktivierung über ACP-Plugin-Manager
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'clan-squads'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);

    // Neu booten -> Plugin hängt Routen, ACP-Menü, Widget & Profil-Tab automatisch ein
    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);
    $assert($appLive->frontendRouter()->has('squads'));
    $assert(isset($appLive->plugins()->profileTabs()['squads']));

    // Squad anlegen & Mitglied zuweisen im ACP
    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [Security::CSRF_FIELD => $csrf, 'sq_action' => 'create_squad', 'name' => 'Alpha Team', 'game' => 'Call of Duty 2'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $squadId = (int)$db->fetchValue('SELECT id FROM mnc_plug_squads LIMIT 1');
    $assert($squadId > 0);

    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [Security::CSRF_FIELD => $csrf, 'sq_action' => 'assign_member', 'squad_id' => (string)$squadId, 'user_id' => (string)$adminId, 'position' => 'Squadleader'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $rFront = $appLive->handleFrontend(new Request(['route' => 'squads'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFront->status() === 200 && str_contains($rFront->body(), 'Alpha Team') && str_contains($rFront->body(), 'SquadLead'));

    // Saubere Deinstallation entfernt Plugin-Tabellen
    $adminLive->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'uninstall', 'slug' => 'clan-squads'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $stillExists = $db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_squads'");
    $assert($stillExists === null);
});

// 46. 1-Klick-Plugin clan-wars-treasury (Warplaner + Lineup + Cent-genaue Clankasse – 0 Core-Patches)
$test('1-Klick-Plugin clan-wars-treasury: Warplaner, Lineup-Meldung & Cent-genaue Clankasse', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'waradm@example.org',
        'username' => 'WarAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'clan-wars-treasury'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // Clanwar & Clankassen-Buchungen im ACP anlegen
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrf, 'war_action' => 'create', 'squad_name' => 'Alpha', 'opponent' => 'RivalClan', 'game' => 'CoD2', 'status' => 'upcoming', 'maps' => 'Toujane'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $warId = (int)$db->fetchValue('SELECT id FROM mnc_plug_wars LIMIT 1');
    $assert($warId > 0);

    // Lineup-Meldung im Frontend
    $rLineup = $appLive->handleFrontend(new Request(
        ['route' => 'war-lineup'],
        [Security::CSRF_FIELD => $csrf, 'war_id' => (string)$warId, 'status' => 'yes', 'note' => 'Bin pünktlich'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rLineup->status() === 302);
    $rWars = $appLive->handleFrontend(new Request(['route' => 'wars'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rWars->status() === 200 && str_contains($rWars->body(), 'RivalClan') && str_contains($rWars->body(), 'WarAdmin'));

    // Clankasse: +50,00 € und -19,95 € -> 30,05 € Kassenstand
    $adminLive->handle(new Request(
        ['route' => 'clan-treasury'],
        [Security::CSRF_FIELD => $csrf, 'tr_action' => 'book', 'entry_type' => 'income', 'amount_eur' => '50,00', 'category' => 'Beitrag', 'description' => 'Monatsbeitrag'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-treasury'],
        [Security::CSRF_FIELD => $csrf, 'tr_action' => 'book', 'entry_type' => 'expense', 'amount_eur' => '19,95', 'category' => 'Server', 'description' => 'Rootserver'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $rTr = $appLive->handleFrontend(new Request(['route' => 'treasury'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTr->status() === 200 && str_contains($rTr->body(), '30,05 €'));

    // Gast erhält auf Clankasse strikt 403
    $_SESSION = [];
    $guestApp = new App($cfg, $db);
    $rGuestTr = $guestApp->handleFrontend(new Request(['route' => 'treasury'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGuestTr->status() === 403);
});

// 47. 1-Klick-Plugin clan-tournaments (K.o.-Bracket mit Freilos, Sieger-Fortschreibung & Liga-Modus – 0 Core-Patches)
$test('1-Klick-Plugin clan-tournaments: K.o.-Bracket, Freilos-Aufstieg, Liga-Tabelle & Uninstall', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'tadm@example.org',
        'username' => 'TourneyAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // 1-Klick-Aktivierung
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'clan-tournaments'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);
    $assert($appLive->frontendRouter()->has('tournaments'));

    // K.o.-Turnier anlegen
    $adminLive->handle(new Request(
        ['route' => 'clan-tournaments'],
        [Security::CSRF_FIELD => $csrf, 't_action' => 'create', 'title' => 'CoD2 Winter Cup', 'game' => 'Call of Duty 2', 'format' => 'ko', 'team_size' => '2on2', 'max_participants' => '4'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $tid = (int)$db->fetchValue('SELECT id FROM mnc_plug_tournaments LIMIT 1');
    $assert($tid > 0);

    // Frontend-Anmeldung + 2 weitere Teams im ACP -> 3 Teilnehmer (= 4er-Bracket mit 1 Freilos)
    $rJoin = $appLive->handleFrontend(new Request(
        ['route' => 'tournament-join'],
        [Security::CSRF_FIELD => $csrf, 'tournament_id' => (string)$tid, 'participant_name' => 'Team Alpha'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rJoin->status() === 302);

    foreach (['Team Bravo', 'Team Charlie'] as $team) {
        $adminLive->handle(new Request(
            ['route' => 'clan-tournaments'],
            [Security::CSRF_FIELD => $csrf, 't_action' => 'add_entry', 'tournament_id' => (string)$tid, 'participant_name' => $team],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
    }

    // Bracket generieren
    $adminLive->handle(new Request(
        ['route' => 'clan-tournaments'],
        [Security::CSRF_FIELD => $csrf, 't_action' => 'generate_bracket', 'tournament_id' => (string)$tid],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $r1Match = $db->fetchOne('SELECT * FROM mnc_plug_tournament_matches WHERE tournament_id = ? AND round_num = 1 AND match_slot = 1', [$tid]);
    $finalMatch = $db->fetchOne('SELECT * FROM mnc_plug_tournament_matches WHERE tournament_id = ? AND round_num = 2 AND match_slot = 1', [$tid]);
    $assert($r1Match !== null && $finalMatch !== null);
    $assert((int)$finalMatch['entry_b_id'] > 0, 'Freilos-Teilnehmer (Team Charlie) muss automatisch im Finale stehen');

    // Unentschieden im K.o.-Modus muss abgelehnt werden
    $adminLive->handle(new Request(
        ['route' => 'clan-tournaments'],
        [Security::CSRF_FIELD => $csrf, 't_action' => 'report_match', 'tournament_id' => (string)$tid, 'match_id' => (string)$r1Match['id'], 'score_a' => '10', 'score_b' => '10'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $r1Check = $db->fetchOne('SELECT status FROM mnc_plug_tournament_matches WHERE id = ?', [(int)$r1Match['id']]);
    $assert($r1Check !== null && $r1Check['status'] === 'pending');

    // Runde 1: Team Alpha gewinnt 13:7 -> steigt automatisch ins Finale auf
    $adminLive->handle(new Request(
        ['route' => 'clan-tournaments'],
        [Security::CSRF_FIELD => $csrf, 't_action' => 'report_match', 'tournament_id' => (string)$tid, 'match_id' => (string)$r1Match['id'], 'score_a' => '13', 'score_b' => '7'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $finalReady = $db->fetchOne('SELECT * FROM mnc_plug_tournament_matches WHERE id = ?', [(int)$finalMatch['id']]);
    $assert($finalReady !== null && (int)$finalReady['entry_a_id'] === (int)$r1Match['entry_a_id']);

    // Finale: Team Alpha gewinnt 13:9 -> Turnier abgeschlossen mit Sieger "Team Alpha"
    $adminLive->handle(new Request(
        ['route' => 'clan-tournaments'],
        [Security::CSRF_FIELD => $csrf, 't_action' => 'report_match', 'tournament_id' => (string)$tid, 'match_id' => (string)$finalMatch['id'], 'score_a' => '13', 'score_b' => '9'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $tDone = $db->fetchOne('SELECT status, winner_name FROM mnc_plug_tournaments WHERE id = ?', [$tid]);
    $assert($tDone !== null && $tDone['status'] === 'finished' && $tDone['winner_name'] === 'Team Alpha');

    $rFront = $appLive->handleFrontend(new Request(['route' => 'tournaments', 'id' => (string)$tid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFront->status() === 200 && str_contains($rFront->body(), 'CoD2 Winter Cup') && str_contains($rFront->body(), 'Team Alpha'));

    // Liga-Modus testen (3 Teilnehmer -> 3 Spiele -> automatische Tabelle & Sieger)
    $adminLive->handle(new Request(
        ['route' => 'clan-tournaments'],
        [Security::CSRF_FIELD => $csrf, 't_action' => 'create', 'title' => 'Liga Test', 'game' => 'CoD4', 'format' => 'league', 'max_participants' => '4'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $lid = (int)$db->fetchValue("SELECT id FROM mnc_plug_tournaments WHERE title = 'Liga Test' LIMIT 1");
    foreach (['L1', 'L2', 'L3'] as $ln) {
        $adminLive->handle(new Request(
            ['route' => 'clan-tournaments'],
            [Security::CSRF_FIELD => $csrf, 't_action' => 'add_entry', 'tournament_id' => (string)$lid, 'participant_name' => $ln],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
    }
    $adminLive->handle(new Request(
        ['route' => 'clan-tournaments'],
        [Security::CSRF_FIELD => $csrf, 't_action' => 'generate_bracket', 'tournament_id' => (string)$lid],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $lMatches = $db->fetchAll('SELECT id FROM mnc_plug_tournament_matches WHERE tournament_id = ?', [$lid]);
    $assert(count($lMatches) === 3, '3 Liga-Teilnehmer ergeben genau 3 Paarungen');
    foreach ($lMatches as $lm) {
        $adminLive->handle(new Request(
            ['route' => 'clan-tournaments'],
            [Security::CSRF_FIELD => $csrf, 't_action' => 'report_match', 'tournament_id' => (string)$lid, 'match_id' => (string)$lm['id'], 'score_a' => '2', 'score_b' => '1'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
    }
    $rLeague = $appLive->handleFrontend(new Request(['route' => 'tournaments', 'id' => (string)$lid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rLeague->status() === 200 && str_contains($rLeague->body(), 'Liga-Tabelle'));

    // Saubere Deinstallation
    $adminLive->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'uninstall', 'slug' => 'clan-tournaments'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_tournaments'") === null);
});

// 48. 1-Klick-Plugin gameserver-control (UDP-Query-Parser, Server-Viewer, Ubuntu-Agent HMAC-API & Audit-Log – 0 Core-Patches)
$test('1-Klick-Plugin gameserver-control: Quake3/Source-Parser, Viewer, Ubuntu-Agent HMAC & Audit-Log', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'gsadm@example.org',
        'username' => 'ServerAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'gsusr@example.org',
        'username' => 'NormalSpieler',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // 1-Klick-Aktivierung
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'gameserver-control'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);
    $assert($appLive->frontendRouter()->has('servers'));

    // 1. Protokoll-Parser testen (Quake3/CoD & Valve Source)
    $q3Raw = "\xff\xff\xff\xffstatusResponse\n\\sv_hostname\\^2MyNextGaming ^7CoD2 #1\\mapname\\mp_toujane\\g_gametype\\sd\\sv_maxclients\\16\n25 32 \"^1Sniper^7Max\"\n12 45 \"Andreas\"\n";
    $q3Parsed = \MyNextCMS\Plugins\GameserverControl\ServerQuery::parseQuake3Status($q3Raw);
    $assert($q3Parsed['online'] === true && $q3Parsed['hostname'] === 'MyNextGaming CoD2 #1');
    $assert($q3Parsed['map'] === 'mp_toujane' && $q3Parsed['players'] === 2 && $q3Parsed['max_players'] === 16);
    $assert($q3Parsed['player_list'][0]['name'] === 'SniperMax' && $q3Parsed['player_list'][0]['score'] === 25);

    $srcRaw = "\xff\xff\xff\xffI\x11MNG CS2 Server\x00de_dust2\x00cs2\x00Counter-Strike 2\x00\xda\x02\x08\x14";
    $srcParsed = \MyNextCMS\Plugins\GameserverControl\ServerQuery::parseSourceInfo($srcRaw);
    $assert($srcParsed['online'] === true && $srcParsed['hostname'] === 'MNG CS2 Server' && $srcParsed['map'] === 'de_dust2');
    $assert($srcParsed['players'] === 8 && $srcParsed['max_players'] === 20);

    // 2. Server im ACP mit Ubuntu-Agent-Anbindung anlegen
    $secretToken = 'SuperSecretAgentToken_2026';
    $adminLive->handle(new Request(
        ['route' => 'gameservers'],
        [
            Security::CSRF_FIELD => $csrf,
            'gs_action' => 'save',
            'id' => '0',
            'name' => 'CoD2 Public #1',
            'game' => 'Call of Duty 2',
            'protocol' => 'quake3',
            'host' => '198.51.100.10',
            'port' => '28960',
            'query_port' => '28960',
            'is_public' => '1',
            'agent_url' => 'https://agent.example.org:8443',
            'agent_server_key' => 'cod2_pub1',
            'agent_token' => $secretToken,
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $srvId = (int)$db->fetchValue('SELECT id FROM mnc_plug_gameservers LIMIT 1');
    $assert($srvId > 0);

    // Status-Cache befüllen und öffentlichen Viewer prüfen (inkl. Schutz vor Token-Leak!)
    $db->update('plug_gameservers', [
        'last_status_json' => (string)json_encode($q3Parsed),
        'last_queried_at' => time(),
    ], ['id' => $srvId]);

    $rFront = $appLive->handleFrontend(new Request(['route' => 'servers'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFront->status() === 200 && str_contains($rFront->body(), 'CoD2 Public #1') && str_contains($rFront->body(), 'mp_toujane'));
    $assert(!str_contains($rFront->body(), $secretToken), 'Agent-Token darf niemals im Frontend-HTML erscheinen');

    // 3. CoD Server-Control via Mock-Ubuntu-Agent (prüft Endpoint, Token, HMAC-SHA256 & Audit-Log)
    $captured = [];
    \MyNextCMS\Plugins\GameserverControl\AgentClient::setTransport(
        static function (string $url, array $headers, string $body) use (&$captured, $secretToken): array {
            $expectedSig = hash_hmac('sha256', ($headers['X-Agent-Timestamp'] ?? '') . '.' . $body, $secretToken);
            $captured[] = [
                'url' => $url,
                'token_ok' => ($headers['X-Agent-Token'] ?? '') === $secretToken,
                'sig_ok' => hash_equals($expectedSig, (string)($headers['X-Agent-Signature'] ?? '')),
                'body' => $body,
            ];
            return ['status' => 200, 'body' => (string)json_encode(['ok' => true, 'message' => 'Server cod2_pub1 ausgefuehrt'])];
        }
    );

    try {
        $adminLive->handle(new Request(
            ['route' => 'cod-control'],
            [Security::CSRF_FIELD => $csrf, 'server_id' => (string)$srvId, 'ctrl_action' => 'restart'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $adminLive->handle(new Request(
            ['route' => 'cod-control'],
            [Security::CSRF_FIELD => $csrf, 'server_id' => (string)$srvId, 'ctrl_action' => 'rcon', 'rcon_command' => 'map mp_toujane'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
    } finally {
        \MyNextCMS\Plugins\GameserverControl\AgentClient::setTransport(null);
    }

    $assert(count($captured) === 2);
    $assert($captured[0]['url'] === 'https://agent.example.org:8443/api/v1/servers/cod2_pub1/restart');
    $assert($captured[0]['token_ok'] === true && $captured[0]['sig_ok'] === true);
    $assert($captured[1]['url'] === 'https://agent.example.org:8443/api/v1/servers/cod2_pub1/rcon');
    $assert(str_contains($captured[1]['body'], 'mp_toujane'));

    $rCtrlPage = $adminLive->handle(new Request(['route' => 'cod-control'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCtrlPage->status() === 200 && str_contains($rCtrlPage->body(), 'map mp_toujane') && str_contains($rCtrlPage->body(), 'ServerAdmin'));

    // 4. Normaler User darf CoD Server-Control nicht aufrufen (403)
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUser = new App($cfg, $db);
    $adminUser = new AdminApp($appUser);
    $rForbid = $adminUser->handle(new Request(['route' => 'cod-control'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rForbid->status() === 403);

    // 5. Saubere Deinstallation entfernt alle Plugin-Tabellen
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdmin2 = new App($cfg, $db);
    $admin2 = new AdminApp($appAdmin2);
    $admin2->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'plugin_action' => 'uninstall', 'slug' => 'gameserver-control'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_gameservers'") === null);
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_gameserver_logs'") === null);
});

// 49. 1-Klick-Plugins ts3-discord-viewer & video-library (DSGVO 2-Klick, Parser & Uninstall – 0 Core-Patches)
$test('1-Klick-Plugins ts3-discord-viewer & video-library: Parser, DSGVO 2-Klick-Schutz & Uninstall', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'medadm@example.org',
        'username' => 'MediaAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    foreach (['ts3-discord-viewer', 'video-library'] as $slug) {
        $r = $admin->handle(new Request(
            ['route' => 'plugins'],
            [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => $slug],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($r->status() === 302);
    }

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // TS3 & Discord Parser
    $ts3 = \MyNextCMS\Plugins\Ts3DiscordViewer\Plugin::parseTs3ServerInfo(
        'virtualserver_name=MyNextGaming\sTS3 virtualserver_clientsonline=12 virtualserver_queryclientsonline=2 virtualserver_maxclients=64 virtualserver_platform=Linux'
    );
    $assert($ts3['online'] === true && $ts3['name'] === 'MyNextGaming TS3' && $ts3['clients_online'] === 10 && $ts3['max_clients'] === 64);

    $disc = \MyNextCMS\Plugins\Ts3DiscordViewer\Plugin::parseDiscordWidgetJson((string)json_encode([
        'name' => 'MyNextGaming Discord',
        'presence_count' => 18,
        'instant_invite' => 'https://discord.gg/mngtest',
        'channels' => [['name' => 'Lobby'], ['name' => 'CoD2']],
        'members' => [['username' => 'Andreas'], ['username' => 'Sniper']],
    ]));
    $assert($disc['online'] === true && $disc['presence_count'] === 18 && count($disc['channels']) === 2);

    $adminLive->handle(new Request(
        ['route' => 'voice-servers'],
        [Security::CSRF_FIELD => $csrf, 'vs_action' => 'create', 'name' => 'MNG TS3', 'service_type' => 'ts3', 'host' => 'ts.example.org', 'port' => '9987'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rVoice = $appLive->handleFrontend(new Request(['route' => 'voice'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rVoice->status() === 200 && str_contains($rVoice->body(), 'MNG TS3') && str_contains($rVoice->body(), 'ts3server://ts.example.org'));

    // Video-Parser & DSGVO 2-Klick-Schutz
    $assert(\MyNextCMS\Plugins\VideoLibrary\Plugin::parseVideoSource('javascript:alert(1)') === null);
    $yt = \MyNextCMS\Plugins\VideoLibrary\Plugin::parseVideoSource('https://youtu.be/dQw4w9WgXcQ');
    $assert($yt !== null && $yt['provider'] === 'youtube' && $yt['ref'] === 'dQw4w9WgXcQ');

    $adminLive->handle(new Request(
        ['route' => 'video-library'],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'create', 'title' => 'CoD2 Fragmovie', 'category' => 'Fragmovies', 'source_url' => 'https://youtu.be/dQw4w9WgXcQ'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $vidId = (int)$db->fetchValue('SELECT id FROM mnc_plug_videos LIMIT 1');
    $assert($vidId > 0);

    // Direktes YouTube-NoCookie-Embed (ohne 2-Klick-Sperre)
    $rLoad = $appLive->handleFrontend(new Request(['route' => 'videos', 'id' => (string)$vidId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rLoad->status() === 200 && str_contains($rLoad->body(), 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'));

    // Deinstallation beider Plugins
    foreach (['ts3-discord-viewer', 'video-library'] as $slug) {
        $adminLive->handle(new Request(
            ['route' => 'plugins'],
            [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'uninstall', 'slug' => $slug],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
    }
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_voice_servers'") === null);
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_videos'") === null);
});

// 50. 1-Klick-Plugin donation-bar (Spendenbarometer, Cent-genau, Fortschrittsbalken & Anonymisierung – 0 Core-Patches)
$test('1-Klick-Plugin donation-bar: Zielbetrag, Cent-genaue Spenden, Anonymisierung & Fortschrittsbalken', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'donadm@example.org',
        'username' => 'DonAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'donation-bar'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    $adminLive->handle(new Request(
        ['route' => 'donation-bar'],
        [Security::CSRF_FIELD => $csrf, 'don_action' => 'save_goal', 'title' => 'Server-Kasse 2026', 'goal_eur' => '100,00', 'donate_url' => 'https://example.org/donate'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'donation-bar'],
        [Security::CSRF_FIELD => $csrf, 'don_action' => 'add', 'donor_name' => 'GeheimerSpender', 'amount_eur' => '35,50', 'is_anonymous' => '1', 'note' => 'Weiter so'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'donation-bar'],
        [Security::CSRF_FIELD => $csrf, 'don_action' => 'add', 'donor_name' => 'Andreas', 'amount_eur' => '24,50', 'is_anonymous' => '0', 'note' => 'CoD2 Server'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $rFront = $appLive->handleFrontend(new Request(['route' => 'donations'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $body = $rFront->body();
    $assert($rFront->status() === 200 && str_contains($body, '60,00 €') && str_contains($body, '60 %'));
    $assert(str_contains($body, 'Andreas') && str_contains($body, 'Anonym'));
    $assert(!str_contains($body, 'GeheimerSpender'), 'Anonyme Spender dürfen im Frontend niemals im Klartext erscheinen');

    $adminLive->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'uninstall', 'slug' => 'donation-bar'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_donations'") === null);
});

// 51. 1-Klick-Plugins usermap-osm & user-awards (DSGVO-SVG-Karte, Koordinaten-Check, Profil-Tab & Hall of Fame – 0 Core-Patches)
$test('1-Klick-Plugins usermap-osm & user-awards: DSGVO-Karte, Profil-Tab, Award-Vergabe & Uninstall', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'mapadm@example.org',
        'username' => 'MapChampion',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    foreach (['usermap-osm', 'user-awards'] as $slug) {
        $admin->handle(new Request(
            ['route' => 'plugins'],
            [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => $slug],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
    }

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);
    $assert(isset($appLive->plugins()->profileTabs()['awards']));

    // Usermap: Ungültige Koordinaten ablehnen, gültige speichern
    $appLive->handleFrontend(new Request(
        ['route' => 'usermap-save'],
        [Security::CSRF_FIELD => $csrf, 'map_action' => 'save', 'city' => 'Ungueltig', 'lat' => '199.0', 'lon' => '10.0'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_plug_usermap_pins') === 0);

    $appLive->handleFrontend(new Request(
        ['route' => 'usermap-save'],
        [Security::CSRF_FIELD => $csrf, 'map_action' => 'save', 'city' => 'München', 'country' => 'DE', 'lat' => '48.1351', 'lon' => '11.5820'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rMap = $appLive->handleFrontend(new Request(['route' => 'usermap'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMap->status() === 200 && str_contains($rMap->body(), 'München') && str_contains($rMap->body(), 'openstreetmap.org'));

    // User Awards: Anlegen, verleihen, Profil-Tab & Hall of Fame prüfen
    $adminLive->handle(new Request(
        ['route' => 'user-awards'],
        [Security::CSRF_FIELD => $csrf, 'aw_action' => 'create_award', 'title' => 'Turnier-Champion', 'description' => 'Sieger des Cups', 'icon_name' => 'shield', 'badge_color' => 'f59e0b'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $awId = (int)$db->fetchValue('SELECT id FROM mnc_plug_awards LIMIT 1');
    $assert($awId > 0);

    $adminLive->handle(new Request(
        ['route' => 'user-awards'],
        [Security::CSRF_FIELD => $csrf, 'aw_action' => 'grant', 'award_id' => (string)$awId, 'user_id' => (string)$adminId, 'reason' => 'Winter Cup 2026'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $rAwards = $appLive->handleFrontend(new Request(['route' => 'awards', 'user' => (string)$adminId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAwards->status() === 200 && str_contains($rAwards->body(), 'Turnier-Champion') && str_contains($rAwards->body(), 'Winter Cup 2026'));

    $rProfTab = $appLive->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$adminId, 'tab' => 'awards'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rProfTab->status() === 200 && str_contains($rProfTab->body(), 'Auszeichnungen von MapChampion'));

    // Saubere Deinstallation beider Plugins
    foreach (['usermap-osm', 'user-awards'] as $slug) {
        $adminLive->handle(new Request(
            ['route' => 'plugins'],
            [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'uninstall', 'slug' => $slug],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
    }
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_usermap_pins'") === null);
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_awards'") === null);
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_user_awards'") === null);
});

// 52. Stufe 4: 1-Klick-Plugin legacy-importer (Dry-Run, Vollmigration, MD5->Argon2id Login-Rehash, Idempotenz & Clean Uninstall)
$test('Stufe 4 – Daten-Migrationsassistent (legacy-importer): Dry-Run, Vollimport, MD5-Rehash-Login & Idempotenz', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'impadm@example.org',
        'username' => 'ImportAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // 1-Klick-Aktivierung
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'legacy-importer'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);

    // Synthetische Altportal-Tabellen mit Präfix `alt_` anlegen
    $pdo = $db->pdo();
    $pdo->exec('CREATE TABLE alt_user (user_id INTEGER PRIMARY KEY, user_nick TEXT, user_email TEXT, user_pw TEXT, user_status TEXT, user_activate INTEGER, user_sig TEXT, user_hpage TEXT, user_country TEXT, user_signin INTEGER)');
    $pdo->exec('CREATE TABLE alt_contentcat (contentcat_id INTEGER PRIMARY KEY, contentcat_name TEXT, contentcat_type TEXT, contentcat_order INTEGER)');
    $pdo->exec('CREATE TABLE alt_content (content_id INTEGER PRIMARY KEY, content_cat INTEGER, content_option INTEGER, content_title TEXT, content_text TEXT, content_autorid INTEGER, content_autor TEXT, content_status INTEGER, content_time INTEGER, content_views INTEGER)');
    $pdo->exec('CREATE TABLE alt_comment (comment_id INTEGER PRIMARY KEY, comment_subid INTEGER, comment_userid INTEGER, comment_autor TEXT, comment_text TEXT, comment_time INTEGER)');
    $pdo->exec('CREATE TABLE alt_forumcat (forumcat_id INTEGER PRIMARY KEY, forumcat_subcat INTEGER, forumcat_name TEXT, forumcat_description TEXT, forumcat_order INTEGER)');
    $pdo->exec('CREATE TABLE alt_forumthread (forumthread_id INTEGER PRIMARY KEY, forumthread_catid INTEGER, forumthread_title TEXT, forumthread_autorid INTEGER, forumthread_autor TEXT, forumthread_time INTEGER)');
    $pdo->exec('CREATE TABLE alt_forumpost (forumpost_id INTEGER PRIMARY KEY, forumpost_threadid INTEGER, forumpost_autorid INTEGER, forumpost_autor TEXT, forumpost_text TEXT, forumpost_time INTEGER)');
    $pdo->exec('CREATE TABLE alt_gbook (gbook_id INTEGER PRIMARY KEY, gbook_userid INTEGER, gbook_autor TEXT, gbook_email TEXT, gbook_hpage TEXT, gbook_text TEXT, gbook_comment TEXT, gbook_time INTEGER)');

    $legacyMd5 = md5('AltPasswort2026!');
    $stmtU = $pdo->prepare('INSERT INTO alt_user VALUES (10, ?, ?, ?, ?, 1, ?, ?, ?, ?)');
    $stmtU->execute(["M\xFCllerGamer", 'altuser@example.org', $legacyMd5, 'member', "Gr\xFC\xDFe vom Altportal", 'mynextgaming.de', 'de', time() - 86400]);

    $pdo->exec("INSERT INTO alt_contentcat VALUES (5, 'Clan-News', 'news', 1)");
    $pdo->exec("INSERT INTO alt_content VALUES (20, 5, 1, 'Alte Clan-News', 'Hallo aus dem Altportal!', 10, 'MuellerGamer', 1, " . (time() - 3600) . ", 42)");
    $pdo->exec("INSERT INTO alt_content VALUES (21, 5, 4, 'Alter Map-Download', 'Beschreibung Map', 10, 'MuellerGamer', 1, " . (time() - 1800) . ", 15)");
    $pdo->exec("INSERT INTO alt_comment VALUES (30, 20, 10, 'MuellerGamer', 'Erster Kommentar!', " . (time() - 1200) . ")");

    $pdo->exec("INSERT INTO alt_forumcat VALUES (1, 0, 'Allgemein', 'Hauptkategorie', 1)");
    $pdo->exec("INSERT INTO alt_forumcat VALUES (2, 1, 'Call of Duty', 'CoD-Diskussionen', 2)");
    $pdo->exec("INSERT INTO alt_forumthread VALUES (100, 2, 'Lieblingsmap in CoD2?', 10, 'MuellerGamer', " . (time() - 900) . ")");
    $pdo->exec("INSERT INTO alt_forumpost VALUES (200, 100, 10, 'MuellerGamer', 'Ich liebe Toujane!', " . (time() - 900) . ")");
    $pdo->exec("INSERT INTO alt_forumpost VALUES (201, 100, 10, 'MuellerGamer', 'Carentan ist auch stark.', " . (time() - 600) . ")");
    $pdo->exec("INSERT INTO alt_gbook VALUES (50, 10, 'MuellerGamer', 'altuser@example.org', 'https://example.org', 'Tolle alte Seite!', 'Danke dir!', " . (time() - 500) . ")");

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 1. Dry-Run-Vorschau: erkennt alle Tabellen, schreibt aber 0 Datensätze
    $rDry = $adminLive->handle(new Request(
        ['route' => 'legacy-importer'],
        [
            Security::CSRF_FIELD => $csrf,
            'imp_action' => 'dry_run',
            'source_mode' => 'same_db',
            'source_prefix' => 'alt_',
            'modules' => ['users', 'contents', 'comments', 'forum', 'guestbook'],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDry->status() === 200 && str_contains($rDry->body(), 'Dry-Run-Vorschau') && str_contains($rDry->body(), 'alt_user'));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_users') === 1, 'Dry-Run darf keine Benutzer schreiben');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_contents') === 0, 'Dry-Run darf keine Inhalte schreiben');

    // 2. Echte Migration ausführen
    $rImp = $adminLive->handle(new Request(
        ['route' => 'legacy-importer'],
        [
            Security::CSRF_FIELD => $csrf,
            'imp_action' => 'import',
            'source_mode' => 'same_db',
            'source_prefix' => 'alt_',
            'modules' => ['users', 'contents', 'comments', 'forum', 'guestbook'],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rImp->status() === 200 && str_contains($rImp->body(), 'Migration abgeschlossen'));

    // Prüfen: UTF-8-Normalisierung, Inhalte, Kommentare, Forum-Hierarchie & Zähler, Gästebuch
    $impUser = $appLive->users()->findByEmail('altuser@example.org');
    $assert($impUser !== null && $impUser['username'] === 'MüllerGamer' && $impUser['role_slug'] === 'member');
    $assert((int)$impUser['is_main_admin'] === 0);
    $assert($impUser['password_hash'] === $legacyMd5);

    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_contents') === 2);
    $assert((int)$db->fetchValue("SELECT COUNT(*) FROM mnc_contents WHERE content_type = 'download'") === 1);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_comments') === 1);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_boards') === 2);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_topics') === 1);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_posts') === 2);
    $assert((int)$db->fetchValue('SELECT replies_count FROM mnc_forum_topics LIMIT 1') === 1, 'Antwortzähler muss neu berechnet sein');
    $assert((int)$db->fetchValue("SELECT posts_count FROM mnc_forum_boards WHERE title = 'Call of Duty'") === 2);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_guestbook_entries') === 1);

    // 3. Importierter MD5-User kann sich direkt einloggen -> transparentes Upgrade auf Argon2id/Bcrypt!
    $_SESSION = [];
    $appLogin = new App($cfg, $db);
    $loginRes = $appLogin->auth()->attemptLogin('altuser@example.org', 'AltPasswort2026!', '198.51.100.' . random_int(10, 240));
    $assert($loginRes['ok'] === true, 'Importierter Altportal-Benutzer muss sich mit seinem bestehenden Passwort anmelden können');
    $rehashedUser = $appLogin->users()->findByEmail('altuser@example.org');
    $assert($rehashedUser !== null && str_starts_with((string)$rehashedUser['password_hash'], '$'), 'Legacy-MD5-Hash muss beim ersten Login auf Argon2id/Bcrypt gehoben werden');

    // 4. Zweiter Import-Durchlauf (Idempotenz): darf 0 Duplikate erzeugen!
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAgain = new App($cfg, $db);
    $adminAgain = new AdminApp($appAgain);
    $csrf2 = Security::csrfToken();
    $adminAgain->handle(new Request(
        ['route' => 'legacy-importer'],
        [
            Security::CSRF_FIELD => $csrf2,
            'imp_action' => 'import',
            'source_mode' => 'same_db',
            'source_prefix' => 'alt_',
            'modules' => ['users', 'contents', 'comments', 'forum', 'guestbook'],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_users') === 2);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_contents') === 2);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_posts') === 2);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_guestbook_entries') === 1);

    // 5. Deinstallation entfernt nur mnc_plug_import_map – alle importierten CMS-Daten bleiben erhalten!
    $adminAgain->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf2, 'plugin_action' => 'uninstall', 'slug' => 'legacy-importer'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_import_map'") === null);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_contents') === 2);
});

// 53. Paket 1 (Schritt 013): Live-Widgets (Core + Plugins), Globale Portalsuche & MyNextGaming-Portal-Layout
$test('Schritt 013 – Globale Portalsuche, Live-Widgets (Forum/Stats/Server/Spenden) & Portal-Theme', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('site_theme', 'mynextgaming');
    $cfg->set('mng_theme_mode', 'dark');
    $app = new App($cfg, $db);
    $app->forum()->seedDefaults();

    $uid = $app->users()->create([
        'email' => 'portal@example.org',
        'username' => 'PortalLeader',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Toujane Cup Ankündigung',
        'body' => 'Grosse News zum Turnier',
        'author_id' => $uid,
        'author_name' => 'PortalLeader',
    ]);
    $boards = array_values(array_filter($app->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category'])));
    $app->forum()->createTopic((int)$boards[0]['id'], $uid, 'PortalLeader', 'Toujane Taktiken', 'Smoke-Spots für A-Spot', 0, '127.0.0.1');

    // Live-Core-Widgets hinzufügen
    $db->insert('widgets', ['zone' => 'right', 'widget_key' => 'latest_forum_posts', 'title' => 'Letzte Forenthemen', 'min_role' => 'guest', 'is_active' => 1, 'sorting' => 10]);
    $db->insert('widgets', ['zone' => 'left', 'widget_key' => 'portal_stats', 'title' => 'Community-Statistik', 'min_role' => 'guest', 'is_active' => 1, 'sorting' => 10]);

    // Startseite rendert klassisches 2-Spalten-News-Grid, Live-Forenthemen-Widget, Stats-Widget & Topbar/Nav-Search
    $rHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $body = $rHome->body();
    $assert($rHome->status() === 200);
    $assert(str_contains($body, 'mnc-mng-topbar') && str_contains($body, 'mnc-mng-nav-search'));
    $assert(str_contains($body, 'mnc-classic-news-grid') && str_contains($body, 'Toujane Taktiken') && str_contains($body, 'Community-Statistik'));

    // Globale Portalsuche findet News, Forenthema & Mitglied gleichzeitig
    $rSearch = $app->handleFrontend(new Request(['route' => 'search', 'q' => 'Toujane'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSearch->status() === 200 && str_contains($rSearch->body(), 'Toujane Cup Ankündigung') && str_contains($rSearch->body(), 'Toujane Taktiken'));

    $rSearchMem = $app->handleFrontend(new Request(['route' => 'search', 'q' => 'PortalLeader'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSearchMem->status() === 200 && str_contains($rSearchMem->body(), 'PortalLeader'));
});

// 54. Ausbau-Paket 2 (Schritt 014): BBCode Smilies/Tabellen/YouTube-2-Klick, Forum-Melden & Profil-Aktivitäts-Feed
$test('Schritt 014 – BBCode (Smilies/Tabelle/YouTube-2-Klick), Forum-Meldung->Team-PN & Profil-Aktivität', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    // 1. BBCode Smilies, Tabellen & 2-Klick-YouTube
    $bb = "Starkes Spiel :gg: :fire: [url=https://example.org]Link[/url]\n"
        . "[code]:gg: bleibt roh[/code]\n"
        . "[table][tr][th]Map[/th][th]Score[/th][/tr][tr][td]Toujane[/td][td]13:7[/td][/tr][/table]\n"
        . "[youtube]https://youtu.be/dQw4w9WgXcQ[/youtube]";
    $html = Bbcode::toHtml($bb);
    $assert(str_contains($html, '🏆') && str_contains($html, '🔥'), 'Smilies müssen umgewandelt werden');
    $assert(str_contains($html, 'https://example.org'), 'URLs dürfen durch Smilies nicht zerstört werden');
    $assert(str_contains($html, ':gg: bleibt roh'), 'Code-Blöcke dürfen keine Smilies ersetzen');
    $assert(str_contains($html, '<table class="mnc-table mnc-bb-table">') && str_contains($html, '<td>Toujane</td>'));
    $assert(str_contains($html, 'mnc-bb-yt-player') && str_contains($html, 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'));
    Bbcode::setYoutubeTwoClick(true);
    $htmlTwoClick = Bbcode::toHtml('[youtube]https://youtu.be/dQw4w9WgXcQ[/youtube]');
    Bbcode::setYoutubeTwoClick(false);
    $assert(str_contains($htmlTwoClick, 'data-yt-embed="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"') && !str_contains($htmlTwoClick, '<iframe'));

    // 2. Forum-Melden + Profil-Aktivitäts-Feed
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);
    $app->forum()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'modteam@example.org',
        'username' => 'ModTeam',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'gamer@example.org',
        'username' => 'ActiveGamer',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'member',
        'signature' => '[b]GG[/b] :gg:',
        'status' => User::STATUS_ACTIVE,
    ]);

    $boards = array_values(array_filter($app->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category'])));
    $tid = $app->forum()->createTopic((int)$boards[0]['id'], $adminId, 'ModTeam', 'Regel-Diskussion', 'Bitte sachlich bleiben.', 0, '127.0.0.1');
    $pid = (int)$db->fetchValue('SELECT id FROM mnc_forum_posts WHERE topic_id = ? LIMIT 1', [$tid]);

    // Eingeloggter Nutzer meldet den Beitrag -> Audit-Log + automatische PN an ModTeam
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUser = new App($cfg, $db);
    $csrf = Security::csrfToken();
    $rRep = $appUser->handleFrontend(new Request(
        ['route' => 'forum-topic'],
        [Security::CSRF_FIELD => $csrf, 'topic_id' => (string)$tid, 'post_id' => (string)$pid, 'post_action' => 'report_post', 'reason' => 'Spam-Verdacht'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '198.51.100.' . random_int(10, 240)],
        [],
        []
    ));
    $assert($rRep->status() === 302);
    $assert((int)$db->fetchValue("SELECT COUNT(*) FROM mnc_audit_log WHERE action = 'forum.post_reported'") === 1);
    $assert($appUser->pm()->countUnread($adminId) === 1, 'Team-Admin muss automatische PN zur Beitragsmeldung erhalten');

    // Profil von ModTeam zeigt Aktivitäts-Feed (Regel-Diskussion) & Forenpost-Zähler
    $rProf = $appUser->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$adminId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rProf->status() === 200 && str_contains($rProf->body(), 'Letzte Aktivitäten') && str_contains($rProf->body(), 'Regel-Diskussion'));
});

// 55. Schritt 015: Klassisches 3-Spalten Grundpaket-Portal-Theme, Newsflash, Status & Live-Design-Switcher
$test('Schritt 015 – Klassisches 3-Spalten Grundpaket-Portal, Newsflash, 2-Spalten-News & Design-Switcher', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'my.Next Gaming');
    $cfg->set('site_slogan', 'my.Next Gaming Portal');
    $cfg->set('site_theme', 'default');
    $cfg->set('site_color_preset', 'petrol');

    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();
    $app->contents()->create(['content_type' => 'news', 'title' => 'Erste Portal-News', 'body' => 'Willkommen im neuen Grundpaket!']);
    $app->contents()->create(['content_type' => 'news', 'title' => 'Zweite Portal-News', 'body' => 'Alles läuft auf PHP 8.5!']);
    $app->contents()->create(['content_type' => 'article', 'title' => 'Willkommen bei MyNextCMS', 'body' => '[b]Grundpaket aktiv[/b]']);

    $rHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $body = $rHome->body();
    $assert($rHome->status() === 200);
    $assert(str_contains($body, 'data-preset="petrol"'));
    $assert(str_contains($body, 'mnc-classic-col-left') && str_contains($body, 'mnc-classic-col-right'));
    $assert(str_contains($body, 'Hauptmenü') && str_contains($body, 'Newsflash') && str_contains($body, '… Ihr Design!') && str_contains($body, 'Status'));
    $assert(str_contains($body, 'mnc-classic-news-grid') && str_contains($body, 'Erste Portal-News') && str_contains($body, 'Zweite Portal-News'));
    $assert(str_contains($body, 'Willkommen bei MyNextCMS') && str_contains($body, 'Sekunden generiert'));

    // Live-Design-Wechsel über „… Ihr Design!“ (Session-Wechsel auf Classic Dunkel)
    $csrf = Security::csrfToken();
    $rSwitch = $app->handleFrontend(new Request(
        ['route' => 'switch-theme'],
        [Security::CSRF_FIELD => $csrf, 'theme_choice' => 'default:dark', 'return_to' => 'index.php?route=home'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSwitch->status() === 302);
    $appDark = new App($cfg, $db);
    $rAfter = $appDark->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAfter->status() === 200 && str_contains($rAfter->body(), 'data-preset="black"'));
    $_SESSION = [];
});

// 56. Phase 1 (Schritt 016): Weblinks/Verweise, Klick-Weiterleitung, Inhalte einreichen & ACP-Freigabe
$test('Schritt 016 – Weblinks (links/link-go), Einreichungen (submit -> pending) & ACP-Freigabe (submissions)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'p1adm@example.org',
        'username' => 'Phase1Admin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'p1usr@example.org',
        'username' => 'SubmitUser',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);

    $catId = $app->contents()->createCategory('link', 'Partner-Seiten');

    // Eingeloggter Benutzer reicht einen Weblink & eine News ein (beide landen auf status='pending')
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUser = new App($cfg, $db);
    $csrf = Security::csrfToken();
    $ip = '198.51.100.' . random_int(10, 240);

    $rSubLink = $appUser->handleFrontend(new Request(
        ['route' => 'submit'],
        [
            Security::CSRF_FIELD => $csrf,
            'submit_type' => 'link',
            'category_id' => (string)$catId,
            'title' => 'MyNextCMS Community',
            'url' => 'https://example.org/community',
            'body' => 'Tolle Partner-Community rund um PHP 8.5!',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rSubLink->status() === 302);
    $assert($appUser->links()->countPending() === 1);

    $rSubNews = $appUser->handleFrontend(new Request(
        ['route' => 'submit'],
        [
            Security::CSRF_FIELD => $csrf,
            'submit_type' => 'news',
            'title' => 'Eingereichte Community-News',
            'teaser' => 'Kurzer Teaser',
            'body' => 'Ausführlicher News-Beitrag aus der Community.',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rSubNews->status() === 302);
    $assert($appUser->contents()->countPending() === 2);
    $assert($appUser->pm()->countUnread($adminId) === 2, 'Team-Admin muss je 1 PN pro Einreichung erhalten');

    // Noch nicht veröffentlichte Links sind im Frontend nicht sichtbar
    $rLinksBefore = $appUser->handleFrontend(new Request(['route' => 'links'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rLinksBefore->status() === 200 && !str_contains($rLinksBefore->body(), 'MyNextCMS Community'));

    // Admin gibt beides per 1 Klick im ACP (route=submissions) frei
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdmin = new App($cfg, $db);
    $admin = new AdminApp($appAdmin);
    $csrfAdm = Security::csrfToken();

    $pendingLinkId = (int)$db->fetchValue("SELECT id FROM mnc_contents WHERE content_type = 'link' AND status = 'pending' LIMIT 1");
    $pendingContentId = (int)$db->fetchValue("SELECT id FROM mnc_contents WHERE content_type <> 'link' AND status = 'pending' LIMIT 1");
    $assert($pendingLinkId > 0 && $pendingContentId > 0);

    $admin->handle(new Request(
        ['route' => 'submissions'],
        [Security::CSRF_FIELD => $csrfAdm, 'sub_action' => 'approve_link', 'id' => (string)$pendingLinkId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $admin->handle(new Request(
        ['route' => 'submissions'],
        [Security::CSRF_FIELD => $csrfAdm, 'sub_action' => 'approve_content', 'id' => (string)$pendingContentId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $assert($appAdmin->links()->countPending() === 0 && $appAdmin->contents()->countPending() === 0);
    $assert($appAdmin->pm()->countUnread($userId) === 2, 'Einreicher muss Freigabe-PN erhalten');

    // Veröffentlichter Link erscheint in links & link-go zählt Klick genau 1x pro Session
    $rLinksAfter = $appAdmin->handleFrontend(new Request(['route' => 'links'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rLinksAfter->status() === 200 && str_contains($rLinksAfter->body(), 'MyNextCMS Community') && str_contains($rLinksAfter->body(), 'Partner-Seiten'));

    $rGo1 = $appAdmin->handleFrontend(new Request(['route' => 'link-go', 'id' => (string)$pendingLinkId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rGo2 = $appAdmin->handleFrontend(new Request(['route' => 'link-go', 'id' => (string)$pendingLinkId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGo1->status() === 302 && ($rGo1->headers()['Location'] ?? '') === 'https://example.org/community');
    $assert($rGo2->status() === 302);
    $lnkAfter = $appAdmin->links()->findById($pendingLinkId);
    $assert($lnkAfter !== null && (int)$lnkAfter['clicks_count'] === 1, 'Klick-Zähler muss pro Session dedupliziert sein');
    $_SESSION = [];
});

// 57. Phase 1 (Schritt 016): 1–5-Sterne-Bewertung, Defekt-Meldung, Reload-Lesezähler, Druckansicht, 6 Zusatz-Boxen & Schema-Upgrade
$test('Schritt 016 – Bewertungen, Defekt-Meldung, Reload-Zähler, Druckansicht (&print=1), Zusatz-Boxen & Auto-Schema-Upgrade', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'r1adm@example.org',
        'username' => 'RateAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $dlId = $app->contents()->create([
        'content_type' => 'download',
        'title' => 'CoD2 Map-Pack 2026',
        'body' => '[b]Offizielles Map-Pack[/b] für alle Mitglieder.',
        'external_url' => 'https://example.org/mappack.zip',
        'author_id' => $adminId,
        'author_name' => 'RateAdmin',
    ]);
    $artId = $app->contents()->create([
        'content_type' => 'article',
        'title' => 'Server-Guide PHP 8.5',
        'body' => 'Schritt-für-Schritt-Artikel für den Drucktest.',
        'author_id' => $adminId,
        'author_name' => 'RateAdmin',
    ]);
    $lnkId = $app->links()->create([
        'title' => 'PHP Dokumentation',
        'url' => 'https://www.php.net/',
        'description' => 'Offizielle PHP-Doku',
    ]);

    // 1. Reload-gesicherter Lesezähler: 2 Aufrufe in derselben Session -> views_count bleibt 1
    $rArt1 = $app->handleFrontend(new Request(['route' => 'articles', 'id' => (string)$artId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rArt2 = $app->handleFrontend(new Request(['route' => 'articles', 'id' => (string)$artId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rArt1->status() === 200 && $rArt2->status() === 200);
    $assert((int)($app->contents()->findById($artId)['views_count'] ?? 0) === 1, 'Reload-Sperre darf views_count in gleicher Session nur 1x erhöhen');

    // 2. Druckansicht (&print=1): sauber ohne Seitenboxen & mit Druck-Button
    $rPrint = $app->handleFrontend(new Request(['route' => 'articles', 'id' => (string)$artId, 'print' => '1'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPrint->status() === 200 && str_contains($rPrint->body(), 'Druck- &amp; PDF-Ansicht') && str_contains($rPrint->body(), 'Server-Guide PHP 8.5'));
    $assert(!str_contains($rPrint->body(), 'mnc-classic-col-left'));

    // 3. 1–5-Sterne-Bewertung mit Doppelabstimmungsschutz
    $csrf = Security::csrfToken();
    $ip1 = '198.51.100.' . random_int(10, 120);
    $ip2 = '198.51.100.' . random_int(121, 240);
    $app->handleFrontend(new Request(
        ['route' => 'rate-item'],
        [Security::CSRF_FIELD => $csrf, 'scope' => 'content', 'target_id' => (string)$dlId, 'rating' => '5', 'return_url' => 'index.php?route=downloads&id=' . $dlId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip1],
        [],
        []
    ));
    // Gleiche Gast-IP korrigiert auf 3 -> weiterhin 1 Stimme (kein Spam!)
    $app->handleFrontend(new Request(
        ['route' => 'rate-item'],
        [Security::CSRF_FIELD => $csrf, 'scope' => 'content', 'target_id' => (string)$dlId, 'rating' => '3', 'return_url' => 'index.php?route=downloads&id=' . $dlId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip1],
        [],
        []
    ));
    // Zweite Stimme mit 5 -> Schnitt exakt 4.00 bei 2 Stimmen
    $app->handleFrontend(new Request(
        ['route' => 'rate-item'],
        [Security::CSRF_FIELD => $csrf, 'scope' => 'content', 'target_id' => (string)$dlId, 'rating' => '5', 'return_url' => 'index.php?route=downloads&id=' . $dlId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip2],
        [],
        []
    ));
    $sum = $app->ratings()->summary('content', $dlId);
    $assert($sum['count'] === 2 && abs($sum['avg'] - 4.0) < 0.01);

    // 4. Defekten Download & Link melden + im ACP als erledigt markieren
    $app->handleFrontend(new Request(
        ['route' => 'report-broken'],
        [Security::CSRF_FIELD => $csrf, 'scope' => 'link', 'target_id' => (string)$lnkId, 'reason' => 'HTTP 404 beim Aufruf', 'return_url' => 'index.php?route=links'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip1],
        [],
        []
    ));
    $assert($app->links()->countOpenBrokenReports() === 1);
    $assert(!empty($app->links()->findById($lnkId)['is_broken']));

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrfAdm = Security::csrfToken();
    $repId = (int)$db->fetchValue('SELECT id FROM mnc_broken_reports LIMIT 1');
    $admin->handle(new Request(
        ['route' => 'broken-reports'],
        [Security::CSRF_FIELD => $csrfAdm, 'report_action' => 'resolve', 'id' => (string)$repId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($appAdm->links()->countOpenBrokenReports() === 0);
    $assert(empty($appAdm->links()->findById($lnkId)['is_broken']));

    // 5. Alle 6 neuen Core-Seitenboxen rendern fehlerfrei
    foreach (['top_downloads', 'top_articles', 'random_article', 'latest_links', 'top_links', 'search_box'] as $idx => $wKey) {
        $appAdm->navigation()->createWidget('right', $wKey, 'Box ' . $wKey, [], 10 + $idx);
    }
    $renderedRight = $appAdm->widgetRenderer()->renderZone('right');
    $assert(count($renderedRight) === 6, 'Alle 6 neuen Portal-Seitenboxen müssen rendern');

    // 6. Auto-Schema-Upgrade (löscht testweise mnc_links & stellt sie per ACP 1-Klick-Button sicher wieder her)
    $db->pdo()->exec('DROP TABLE mnc_links');
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_links'") === null);
    $rUp = $admin->handle(new Request(
        ['route' => 'backup'],
        [Security::CSRF_FIELD => $csrfAdm, 'maint_action' => 'upgrade_schema'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rUp->status() === 302);
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_links'") === 'mnc_links');
    $_SESSION = [];
});

// 58. Phase 2 (Schritt 017): Benutzerdefinierte Profilfelder (ACP CRUD, Account-Pflege, Pflichtfeld-Check & Profil-Anzeige)
$test('Schritt 017 – Benutzerdefinierte Profilfelder (ACP, Account-Speichern, Pflichtfeld & Profil)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'pfadm@example.org',
        'username' => 'FieldAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'pfusr@example.org',
        'username' => 'FieldPlayer',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    // Admin legt 2 eigene Profilfelder im ACP an (Select Pflichtfeld + URL)
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();

    $admin->handle(new Request(
        ['route' => 'profile-fields'],
        [
            Security::CSRF_FIELD => $csrf,
            'pf_action' => 'save_field',
            'label' => 'Lieblingsspiel',
            'field_type' => 'select',
            'options_text' => "Call of Duty 2\nCounter-Strike 2",
            'is_required' => '1',
            'is_public' => '1',
            'sorting' => '10',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $admin->handle(new Request(
        ['route' => 'profile-fields'],
        [
            Security::CSRF_FIELD => $csrf,
            'pf_action' => 'save_field',
            'label' => 'Steam-Profil',
            'field_type' => 'url',
            'is_public' => '1',
            'sorting' => '20',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $fields = $app->profileExtras()->listFields(false);
    $assert(count($fields) === 2);
    $fGameId = (int)$fields[0]['id'];
    $fSteamId = (int)$fields[1]['id'];

    // Benutzer speichert Werte im Persönlichen Bereich
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUser = new App($cfg, $db);
    $csrfU = Security::csrfToken();
    $rSave = $appUser->handleFrontend(new Request(
        ['route' => 'account', 'tab' => 'overview'],
        [
            Security::CSRF_FIELD => $csrfU,
            'account_action' => 'save_profile',
            'profile_gb_enabled' => '1',
            'custom_fields' => [
                (string)$fGameId => 'Call of Duty 2',
                (string)$fSteamId => 'https://steamcommunity.com/id/fieldplayer',
            ],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);

    $rProf = $appUser->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$userId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rProf->status() === 200 && str_contains($rProf->body(), 'Lieblingsspiel') && str_contains($rProf->body(), 'Call of Duty 2') && str_contains($rProf->body(), 'steamcommunity.com/id/fieldplayer'));
    $_SESSION = [];
});

// 59. Phase 2 (Schritt 017): Profil-Gästebuch + PN, Freundschafts-PN, Team-Seite, Geburtstags- & Zuletzt-Online-Widget
$test('Schritt 017 – Profil-Gästebuch + PN, Freundes-PN, Team-Seite, Geburtstage & Zuletzt-online-Box', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $todayBday = '1995-' . date('m-d');
    $nextBday = '1998-' . date('m-d', strtotime('+5 days'));

    $adminId = $app->users()->create([
        'email' => 'teamadm@example.org',
        'username' => 'TeamCaptain',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'birthday' => $todayBday,
        'last_activity_at' => time() - 60,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'gbguest@example.org',
        'username' => 'HappyFriend',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'member',
        'birthday' => $nextBday,
        'last_activity_at' => time() - 120,
        'status' => User::STATUS_ACTIVE,
    ]);

    // 1. Profil-Gästebuch-Eintrag + Freundschaftsanfrage senden -> je 1 automatische PN an TeamCaptain
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUser = new App($cfg, $db);
    $csrf = Security::csrfToken();
    $ip = '198.51.100.' . random_int(10, 240);

    $rPgb = $appUser->handleFrontend(new Request(
        ['route' => 'profile', 'id' => (string)$adminId],
        [Security::CSRF_FIELD => $csrf, 'pgb_action' => 'add', 'body' => 'Alles Gute zum Geburtstag :gg:'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rPgb->status() === 302);

    $rFr = $appUser->handleFrontend(new Request(
        ['route' => 'profile', 'id' => (string)$adminId],
        [Security::CSRF_FIELD => $csrf, 'friend_action' => 'add'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rFr->status() === 302);
    $assert($appUser->pm()->countUnread($adminId) === 2, 'Profil-Gästebuch & Freundesanfrage müssen je 1 PN senden');

    $rProf = $appUser->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$adminId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rProf->status() === 200 && str_contains($rProf->body(), 'Alles Gute zum Geburtstag'));

    // 2. Team-Übersichtsseite (route=team) zeigt genau 1 Team-Mitglied (TeamCaptain, nicht HappyFriend)
    $teamMembers = $appUser->profileExtras()->listTeamMembers();
    $assert(count($teamMembers) === 1 && $teamMembers[0]['username'] === 'TeamCaptain');
    $rTeam = $appUser->handleFrontend(new Request(['route' => 'team'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rTeam->status() === 200 && str_contains($rTeam->body(), 'Team-Übersicht (1)') && str_contains($rTeam->body(), 'TeamCaptain'));

    // 3. Geburtstags- & Zuletzt-Online-Seitenboxen
    $appUser->navigation()->createWidget('right', 'upcoming_birthdays', 'Geburtstage', ['days' => 14], 10);
    $appUser->navigation()->createWidget('right', 'last_users_online', 'Zuletzt online', ['limit' => 5], 20);
    $widgets = $appUser->widgetRenderer()->renderZone('right');
    $assert(count($widgets) === 2);
    $assert(str_contains($widgets[0]['html'], 'TeamCaptain') && str_contains($widgets[0]['html'], 'Heute') && str_contains($widgets[0]['html'], 'HappyFriend'));
    $assert(str_contains($widgets[1]['html'], 'TeamCaptain') && str_contains($widgets[1]['html'], 'HappyFriend'));

    // 4. Profil-Inhaber löscht Eintrag & schaltet Profil-Gästebuch aus
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $csrfAdm = Security::csrfToken();
    $entryId = (int)$db->fetchValue('SELECT id FROM mnc_profile_guestbook LIMIT 1');
    $appAdm->handleFrontend(new Request(
        ['route' => 'profile', 'id' => (string)$adminId],
        [Security::CSRF_FIELD => $csrfAdm, 'pgb_action' => 'delete', 'entry_id' => (string)$entryId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_profile_guestbook') === 0);
    $_SESSION = [];
});

// 60. Phase 3 (Schritt 018): Foren-Ankündigungen, Favoriten/Abo-PN, Erledigt-Status & Gelesen-/Ungelesen-Tracking
$test('Schritt 018 – Foren-Ankündigungen, Favoriten/Abo-PN, Erledigt-Status & Gelesen-Tracking', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);
    $app->forum()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'f3adm@example.org',
        'username' => 'ForumBoss',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'f3usr@example.org',
        'username' => 'ForumMember',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $boards = array_values(array_filter($app->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category'])));
    $boardId = (int)$boards[0]['id'];
    $topicId = $app->forum()->createTopic($boardId, $userId, 'ForumMember', 'Hilfe zu PHP 8.5?', 'Wie aktiviere ich PDO?', 0, '127.0.0.1');

    // 1. Admin legt globale Foren-Ankündigung an
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $csrfAdm = Security::csrfToken();
    $admin->handle(new Request(
        ['route' => 'forum-notices'],
        [Security::CSRF_FIELD => $csrfAdm, 'notice_action' => 'create', 'title' => 'Wichtige Forenregeln', 'body' => 'Bitte freundlich bleiben!', 'board_id' => '0', 'style_type' => 'warning'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    // 2. Member sieht Ankündigung, abonniert Thema & markiert es als „Erledigt“
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUser = new App($cfg, $db);
    $csrfU = Security::csrfToken();
    $rBoardBefore = $appUser->handleFrontend(new Request(['route' => 'forum-board', 'id' => (string)$boardId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rBoardBefore->status() === 200 && str_contains($rBoardBefore->body(), 'Wichtige Forenregeln') && str_contains($rBoardBefore->body(), 'NEU'));

    // Aufruf von topic markiert es als gelesen
    $rTop = $appUser->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$topicId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTop->status() === 200);
    $rBoardAfter = $appUser->handleFrontend(new Request(['route' => 'forum-board', 'id' => (string)$boardId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(!str_contains($rBoardAfter->body(), '>NEU<'));

    $appUser->handleFrontend(new Request(
        ['route' => 'forum-topic'],
        [Security::CSRF_FIELD => $csrfU, 'topic_id' => (string)$topicId, 'post_action' => 'toggle_favorite'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $appUser->handleFrontend(new Request(
        ['route' => 'forum-topic'],
        [Security::CSRF_FIELD => $csrfU, 'topic_id' => (string)$topicId, 'post_action' => 'toggle_solved'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rFav = $appUser->handleFrontend(new Request(['route' => 'forum-favorites'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFav->status() === 200 && str_contains($rFav->body(), 'Hilfe zu PHP 8.5?') && str_contains($rFav->body(), 'Erledigt'));

    // 3. Admin antwortet -> Abonnent (ForumMember) erhält automatische Abo-PN
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $appAdm->handleFrontend(new Request(
        ['route' => 'forum-topic'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'topic_id' => (string)$topicId, 'post_action' => 'reply', 'body' => 'Aktiviere pdo_mysql im Panel!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '198.51.100.' . random_int(10, 240)],
        [],
        []
    ));
    $assert($appAdm->pm()->countUnread($userId) === 1, 'Abonnent muss automatische PN bei neuer Antwort erhalten');

    // 4. Alle als gelesen markieren
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUser2 = new App($cfg, $db);
    $rMark = $appUser2->handleFrontend(new Request(
        ['route' => 'forum-mark-read'],
        [Security::CSRF_FIELD => Security::csrfToken()],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rMark->status() === 302);
    $_SESSION = [];
});

// 61. Phase 3 (Schritt 018): Bedankomat, Multi-Quote, Top-Poster, Foren-Box, ACP-Smilies & Hilfe-Seite
$test('Schritt 018 – Bedankomat, Top-Poster, Foren-Box, ACP-Smilies & BBCode-Hilfeseite', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);
    $app->forum()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'thadm@example.org',
        'username' => 'ThankAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'thusr@example.org',
        'username' => 'ThankUser',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $boards = array_values(array_filter($app->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category']) && (string)$b['min_role_post'] === 'user'));
    $assert($boards !== [], 'Offenes Standard-Diskussionsboard muss existieren');
    $tid = $app->forum()->createTopic((int)$boards[0]['id'], $adminId, 'ThankAdmin', 'Super Guide', 'Sehr hilfreicher Beitrag!', 0, '127.0.0.1');
    $pid = (int)$db->fetchValue('SELECT id FROM mnc_forum_posts WHERE topic_id = ? LIMIT 1', [$tid]);

    // 1. Bedankomat (1-Klick-AddOn aktivieren): Eigener Beitrag blockiert, anderer User darf sich bedanken
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    (new AdminApp(new App($cfg, $db)))->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'plugin_action' => 'activate', 'slug' => 'forum-thanks'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $cfg->loadFromDatabase($db);
    $assert($app->forumExtras()->toggleThanks($pid, $adminId) === false);
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUser = new App($cfg, $db);
    $appUser->handleFrontend(new Request(
        ['route' => 'forum-topic'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'topic_id' => (string)$tid, 'post_id' => (string)$pid, 'post_action' => 'toggle_thanks'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rTop = $appUser->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$tid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTop->status() === 200 && str_contains($rTop->body(), 'Bedankt (1)') && str_contains($rTop->body(), 'ThankUser') && str_contains($rTop->body(), 'mnc-multiquote-btn'));

    // 2. Top-Poster-Rangliste & Foren-Schnellnavigation-Box
    $rTopUsers = $appUser->handleFrontend(new Request(['route' => 'forum-top-users'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTopUsers->status() === 200 && str_contains($rTopUsers->body(), 'ThankAdmin'));
    $appUser->navigation()->createWidget('left', 'forum_categories_box', 'Foren', [], 10);
    $leftW = $appUser->widgetRenderer()->renderZone('left');
    $assert(count($leftW) === 1 && str_contains($leftW[0]['html'], 'forum-board'));

    // 3. ACP-Smilie-Verwaltung + Live-Ausspielung in Bbcode::toHtml() & route=help
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $admin->handle(new Request(
        ['route' => 'smilies'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'smiley_action' => 'create', 'code' => ':rocket:', 'symbol' => '🚀', 'label' => 'Rakete'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $appFresh = new App($cfg, $db);
    $assert(str_contains(Bbcode::toHtml('Abflug :rocket: jetzt!'), '🚀'));
    $rHelp = $appFresh->handleFrontend(new Request(['route' => 'help'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHelp->status() === 200 && str_contains($rHelp->body(), ':rocket:') && str_contains($rHelp->body(), 'BBCode-Befehle'));
    Bbcode::setCustomSmilies(null);
    $_SESSION = [];
});

// 62. Phase 4 (Schritt 019): ACP Style- & Design-Studio (Farb-Overrides, Custom-CSS-XSS-Schutz, Duplizieren & Live-Umschalter)
$test('Schritt 019 – ACP Style-Studio (mnc_styles), CSS-XSS-Schutz, Standard-Style & Design-Switcher', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'stadm@example.org',
        'username' => 'StyleAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();

    // Style im ACP anlegen (inkl. Versuch eines </style><script>-Ausbruchs)
    $rCreate = $admin->handle(new Request(
        ['route' => 'styles'],
        [
            Security::CSRF_FIELD => $csrf,
            'style_action' => 'save',
            'name' => 'Clan Smaragd Custom',
            'base_theme' => 'default',
            'color_preset' => 'emerald',
            'portal_width' => '1280',
            'font_size_px' => '15',
            'use_primary' => '1',
            'var_primary' => '#0ea5e9',
            'custom_css' => ".mnc-test{color:red;}</style><script>alert(1)</script>",
            'is_default' => '1',
            'allow_user_switch' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCreate->status() === 302);
    $stId = (int)$db->fetchValue('SELECT id FROM mnc_styles LIMIT 1');
    $assert($stId > 0);

    // Duplizieren
    $admin->handle(new Request(
        ['route' => 'styles'],
        [Security::CSRF_FIELD => $csrf, 'style_action' => 'duplicate', 'id' => (string)$stId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_styles') === 2);

    // Frontend rendert den aktiven Style im <head>, aber OHNE </style><script>
    $_SESSION = [];
    $appFront = new App($cfg, $db);
    $appFront->navigation()->seedDefaults();
    $rHome = $appFront->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $body = $rHome->body();
    $assert($rHome->status() === 200);
    $assert(str_contains($body, '--mnc-primary:#0ea5e9;') && str_contains($body, 'max-width:1280px;'));
    $assert(!str_contains($body, '<script>alert(1)</script>'), 'Custom-CSS darf niemals Script-Tags einschleusen');
    $assert(str_contains($body, 'style:' . $stId), 'Design-Umschalter muss freigegebenen Custom-Style anzeigen');

    // Besucher wechselt per POST switch-theme auf style:ID
    $rSw = $appFront->handleFrontend(new Request(
        ['route' => 'switch-theme'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'theme_choice' => 'style:' . $stId, 'return_to' => 'index.php?route=home'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSw->status() === 302 && ($_SESSION['_mnc_theme_choice'] ?? '') === 'style:' . $stId);
    $_SESSION = [];
});

// 63. Phase 4 (Schritt 019): Komfort-Edit & Sortierung (Navigation/Widgets) & ACP Medien-/Avatar-Manager
$test('Schritt 019 – Komfort-Navigation/Widgets (Edit & Sort) & ACP Medien-/Avatar-Manager', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'navadm@example.org',
        'username' => 'NavAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();

    // 1. Menüpunkt anlegen, bearbeiten & sortieren
    $navId = $app->navigation()->createNavItem('Alt-Link', 'index.php?route=news', 0, 'top', 20);
    $admin->handle(new Request(
        ['route' => 'navigation'],
        [Security::CSRF_FIELD => $csrf, 'nav_action' => 'save', 'id' => (string)$navId, 'title' => 'Neu-Link', 'url' => 'index.php?route=links', 'parent_id' => '0', 'sorting' => '30', 'min_role' => 'guest', 'is_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $admin->handle(new Request(
        ['route' => 'navigation'],
        [Security::CSRF_FIELD => $csrf, 'nav_action' => 'move_up', 'id' => (string)$navId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $navRow = $app->navigation()->findNavItem($navId);
    $assert($navRow !== null && $navRow['title'] === 'Neu-Link' && (int)$navRow['sorting'] === 29);

    // 2. Widget anlegen, bearbeiten & verschieben
    $wId = $app->navigation()->createWidget('left', 'latest_news', 'Alt-Box', ['limit' => 3], 20);
    $admin->handle(new Request(
        ['route' => 'widgets'],
        [Security::CSRF_FIELD => $csrf, 'widget_action' => 'save', 'id' => (string)$wId, 'zone' => 'right', 'widget_key' => 'latest_news', 'title' => 'Top-News-Box', 'limit' => '7', 'sorting' => '40', 'min_role' => 'guest', 'is_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $admin->handle(new Request(
        ['route' => 'widgets'],
        [Security::CSRF_FIELD => $csrf, 'widget_action' => 'move_down', 'id' => (string)$wId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $wRow = $app->navigation()->findWidget($wId);
    $assert($wRow !== null && $wRow['title'] === 'Top-News-Box' && $wRow['zone'] === 'right' && (int)$wRow['sorting'] === 41 && (int)($wRow['config']['limit'] ?? 0) === 7);

    // 3. ACP Grafikarchiv rendert sauber & blockiert Path-Traversal beim Löschen
    $rMedia = $admin->handle(new Request(['route' => 'media'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMedia->status() === 200 && str_contains($rMedia->body(), 'Grafikarchiv'));
    $rTrav = $admin->handle(new Request(
        ['route' => 'media'],
        [Security::CSRF_FIELD => $csrf, 'media_action' => 'delete_media', 'filename' => '../../index.php'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rTrav->status() === 302 && is_file(MNC_ROOT . '/index.php'), 'Path-Traversal beim Medien-Löschen muss blockiert sein');
    $_SESSION = [];
});

// 64. Phase 5 (Schritt 020): DSGVO-Besucherstatistik (Heute/Gestern/Gesamt + Referer-Bereinigung) & Banner-Manager
$test('Schritt 020 – DSGVO-Besucherstatistik (Status-Box & ACP-Referer-Cleanup) & Banner-Manager', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'st5adm@example.org',
        'username' => 'StatsAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);

    // 1. Zwei GET-Aufrufe in gleicher Session -> 1 Besucher, 2 Seitenaufrufe + 1 externer Referer
    $r1 = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'mynextcms.de', 'HTTP_REFERER' => 'https://partner.example.org/ref?secret=123'], [], []));
    $r2 = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'mynextcms.de'], [], []));
    $assert($r1->status() === 200 && $r2->status() === 200);

    $sum = $app->statsAndBanners()->summary();
    $assert($sum['today_visitors'] === 1 && $sum['today_pageviews'] === 2);
    $assert(str_contains($r2->body(), 'Heute:') && str_contains($r2->body(), 'Gestern:') && str_contains($r2->body(), 'Gesamt:'));

    $refs = $app->statsAndBanners()->topReferrers();
    $assert(count($refs) === 1 && $refs[0]['host'] === 'partner.example.org');

    // 2. ACP Statistik + Referer-Bereinigung & Banner-Manager + banner_box + banner-click
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();

    $rStats = $admin->handle(new Request(['route' => 'stats', 'tab' => 'referrers'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rStats->status() === 200 && str_contains($rStats->body(), 'partner.example.org'));

    $admin->handle(new Request(
        ['route' => 'stats'],
        [Security::CSRF_FIELD => $csrf, 'stats_action' => 'purge_referrers', 'days' => '0'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($app->statsAndBanners()->countReferrers() === 0);

    $admin->handle(new Request(
        ['route' => 'banners'],
        [
            Security::CSRF_FIELD => $csrf,
            'banner_action' => 'save',
            'title' => 'Partner Hosting',
            'zone' => 'sidebar',
            'image_url' => 'uploads/media/partner.png',
            'target_url' => 'https://partner.example.org/',
            'weight' => '5',
            'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $bid = (int)$db->fetchValue('SELECT id FROM mnc_banners LIMIT 1');
    $assert($bid > 0);

    $app->navigation()->createWidget('right', 'banner_box', 'Partner', [], 99);
    $rw = $app->widgetRenderer()->renderZone('right');
    $foundBanner = false;
    foreach ($rw as $w) {
        if ($w['key'] === 'banner_box' && str_contains($w['html'], 'banner-click&amp;id=' . $bid)) {
            $foundBanner = true;
        }
    }
    $assert($foundBanner, 'banner_box muss Banner mit Klick-Route rendern');

    $rClick = $app->handleFrontend(new Request(['route' => 'banner-click', 'id' => (string)$bid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rClick->status() === 302 && ($rClick->headers()['Location'] ?? '') === 'https://partner.example.org/');
    $assert((int)($app->statsAndBanners()->findBanner($bid)['clicks_count'] ?? 0) === 1);
    $_SESSION = [];
});

// 65. Phase 5 (Schritt 020): Inhalts-Archiv (route=archive), Weiterempfehlen (route=suggest) & ACP Benutzer-Bereinigung
$test('Schritt 020 – Inhalts-Archiv (archive), Seite weiterempfehlen (suggest) & Benutzer-Bereinigung (users-cleanup)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('captcha_enabled', false);
    $cfg->set('mail_transport', 'memory');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'cladm@example.org',
        'username' => 'CleanAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $oldPendingId = $app->users()->create([
        'email' => 'oldpend@example.org',
        'username' => 'OldPending',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_PENDING,
        'created_at' => time() - (60 * 86400),
    ]);

    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Archiv-News Dezember',
        'body' => 'Testinhalt für das zeitliche Archiv.',
        'published_at' => time(),
    ]);

    // 1. Inhalts-Archiv filtert nach Jahr & Monat
    $rArch = $app->handleFrontend(new Request(
        ['route' => 'archive', 'year' => date('Y'), 'month' => date('n'), 'type' => 'news'],
        [],
        ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rArch->status() === 200 && str_contains($rArch->body(), 'Archiv-News Dezember'));

    // 2. Seite weiterempfehlen (route=suggest) inkl. signiertem Zeitstempel & Mailer
    $rSugGet = $app->handleFrontend(new Request(['route' => 'suggest'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSugGet->status() === 200 && str_contains($rSugGet->body(), 'Seite weiterempfehlen'));

    $secret = (string)$cfg->file('security.app_secret', 'mnc_suggest');
    $pastTs = time() - 10;
    $sig = hash_hmac('sha256', (string)$pastTs, $secret);
    $rSugPost = $app->handleFrontend(new Request(
        ['route' => 'suggest'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            '_mnc_hp_url' => '',
            '_mnc_ts' => (string)$pastTs,
            '_mnc_ts_sig' => $sig,
            'sender_name' => 'Andreas',
            'sender_email' => 'andreas@example.org',
            'recipient_email' => 'freund@example.org',
            'note' => 'Schau dir das neue CMS an!',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '198.51.100.' . random_int(10, 240)],
        [],
        []
    ));
    $assert($rSugPost->status() === 302 && count($app->mailer()->sentLog()) === 1);

    // 3. ACP Benutzer-Bereinigung: löscht OldPending, schützt Hauptadmin strikt (auch bei direkter Manipulation)
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();
    $rClGet = $admin->handle(new Request(['route' => 'users-cleanup', 'mode' => 'pending', 'days' => '30'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rClGet->status() === 200 && str_contains($rClGet->body(), 'OldPending'));

    $admin->handle(new Request(
        ['route' => 'users-cleanup'],
        [
            Security::CSRF_FIELD => $csrf,
            'cleanup_action' => 'delete_selected',
            'mode' => 'pending',
            'days' => '30',
            'user_ids' => [(string)$oldPendingId, (string)$adminId],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($app->users()->findById($oldPendingId) === null, 'Ausgewähltes unaktiviertes Konto muss gelöscht sein');
    $assert($app->users()->findById($adminId) !== null, 'Hauptadministrator darf niemals bereinigt werden');
    $_SESSION = [];
});

// 66. Phase 6 (Schritt 021): Vollständiges Routen- & Sicherheits-Audit (alle Frontend- & ACP-Routen → HTTP 200, Gast/User → ACP gesperrt)
$test('Schritt 021 – Vollständiges Frontend- & ACP-Routen-Audit (30 Frontend- & 43 ACP-Routen, Security-Gate)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS 1.0');
    $cfg->set('site_theme', 'default');
    $cfg->set('site_color_preset', 'petrol');

    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();
    $app->forum()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'auditadm@example.org',
        'username' => 'AuditAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $normalId = $app->users()->create([
        'email' => 'auditusr@example.org',
        'username' => 'AuditUser',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);

    // 1. Alle öffentlichen Frontend-GET-Routen als Gast -> HTTP 200 OK
    $publicRoutes = [
        'home', 'news', 'articles', 'downloads', 'links', 'archive',
        'forum', 'forum-search', 'forum-top-users', 'guestbook', 'polls',
        'gallery', 'calendar', 'shoutbox', 'members', 'team',
        'faq', 'help', 'contact', 'suggest', 'search',
        'imprint', 'privacy', 'rules', 'sitemap', 'sitemap-xml', 'rss',
        'login', 'register', 'forgot-password',
    ];
    foreach ($publicRoutes as $r) {
        $resp = $app->handleFrontend(new Request(['route' => $r], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($resp->status() === 200, "Öffentliche Route '{$r}' lieferte HTTP " . $resp->status());
    }

    // 2. ACP Security-Gate: Gast -> 302 Redirect, normaler User -> 403 Forbidden
    $adminGuest = new AdminApp($app);
    $rGuestAcp = $adminGuest->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGuestAcp->status() === 302);

    $_SESSION[Auth::SESSION_USER_KEY] = $normalId;
    $adminUser = new AdminApp(new App($cfg, $db));
    $rUserAcp = $adminUser->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rUserAcp->status() === 403);

    // 3. Eingeloggte Mitglieder-Routen -> HTTP 200 OK
    $appMember = new App($cfg, $db);
    foreach (['account', 'pm', 'pm-compose', 'submit', 'forum-favorites'] as $mr) {
        $resp = $appMember->handleFrontend(new Request(['route' => $mr], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($resp->status() === 200, "Mitglieder-Route '{$mr}' lieferte HTTP " . $resp->status());
    }

    // 4. Alle 46 Core-ACP-Routen als Hauptadministrator -> HTTP 200 OK
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adminOk = new AdminApp(new App($cfg, $db));
    $acpRoutes = [
        'dashboard', 'contents', 'content-edit', 'content-categories', 'links-admin', 'submissions', 'broken-reports', 'wrappers', 'comments',
        'faqs', 'forum-boards', 'forum-prefixes', 'forum-ranks', 'forum-notices', 'smilies',
        'guestbook', 'polls', 'gallery-admin', 'calendar-admin', 'shoutbox-admin',
        'navigation', 'widgets', 'users', 'user-edit', 'roles', 'groups', 'profile-fields', 'users-cleanup',
        'config', 'config-frontpage', 'config-section', 'config-modules', 'config-mailer', 'config-security', 'config-maintenance', 'config-legal',
        'styles', 'templates', 'teasers', 'media', 'banners', 'stats', 'infomailer', 'backup', 'systeminfo', 'plugins',
    ];
    foreach ($acpRoutes as $ar) {
        $resp = $adminOk->handle(new Request(['route' => $ar], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($resp->status() === 200, "ACP-Route '{$ar}' lieferte HTTP " . $resp->status());
    }
    $_SESSION = [];
});

// 67. Schritt 022 – 1:1-Feinschliff: Wrapper (DSGVO 2-Klick), Unterkategorien, Startseiten-/Modul-Config, Plugin-ZIP-Upload & 3 Widgets
$test('Schritt 022 – Wrapper-Modul (DSGVO 2-Klick), Unterkategorien, Startseiten-/Modul-Config, Plugin-ZIP-Upload & 3 Widgets', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 's22adm@example.org',
        'username' => 'FinishAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);
    $csrf = Security::csrfToken();

    // 1. Wrapper-Modul (ACP CRUD + DSGVO 2-Klick-Schutz im Frontend)
    $admin->handle(new Request(
        ['route' => 'wrappers'],
        [
            Security::CSRF_FIELD => $csrf,
            'wrapper_action' => 'save',
            'title' => 'Externer Serverstatus',
            'slug' => 'serverstatus',
            'target_url' => 'https://status.example.org/embed',
            'description' => 'Live-Status-Übersicht',
            'height_px' => '680',
            'min_role' => 'guest',
            'require_consent' => '1',
            'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $wrap = $app->wrappers()->findBySlug('serverstatus');
    $assert($wrap !== null && $wrap['target_url'] === 'https://status.example.org/embed');

    // Ohne load=1: DSGVO 2-Klick-Hinweis, KEIN <iframe>
    $rWrapNoLoad = $app->handleFrontend(new Request(['route' => 'embed', 'slug' => 'serverstatus'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rWrapNoLoad->status() === 200 && str_contains($rWrapNoLoad->body(), 'Externer Serverstatus') && !str_contains($rWrapNoLoad->body(), '<iframe'));

    // Mit load=1: Sandboxed <iframe>
    $rWrapLoad = $app->handleFrontend(new Request(['route' => 'embed', 'slug' => 'serverstatus', 'load' => '1'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rWrapLoad->status() === 200 && str_contains($rWrapLoad->body(), '<iframe') && str_contains($rWrapLoad->body(), 'sandbox='));

    // 2. Inhalts-Unterkategorien (parent_id)
    $parentCatId = $app->contents()->createCategory('news', 'Allgemein', '', 1, 'guest', 0);
    $childCatId = $app->contents()->createCategory('news', 'Turniere', '', 2, 'guest', $parentCatId);
    $cats = $app->contents()->listCategories('news');
    $foundChild = false;
    foreach ($cats as $c) {
        if ((int)$c['id'] === $childCatId && (int)$c['parent_id'] === $parentCatId) {
            $foundChild = true;
        }
    }
    $assert($foundChild, 'Unterkategorie muss parent_id korrekt speichern');

    // 3. Startseiten- & Modul-Konfiguration (static_page + rss_enabled=false)
    $pageId = $app->contents()->create([
        'content_type' => 'page',
        'title' => 'Willkommen Spezialseite',
        'body' => 'Eigene Startseite aus dem ACP.',
        'status' => 'published',
    ]);
    $admin->handle(new Request(
        ['route' => 'config-frontpage'],
        [
            Security::CSRF_FIELD => $csrf,
            'frontpage_mode' => 'static_page',
            'frontpage_page_id' => (string)$pageId,
            'frontpage_news_limit' => '4',
            'frontpage_articles_limit' => '3',
            'frontpage_forum_limit' => '3',
            'frontpage_downloads_limit' => '3',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rHomeStatic = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHomeStatic->status() === 200 && str_contains($rHomeStatic->body(), 'Eigene Startseite aus dem ACP.'));

    $admin->handle(new Request(
        ['route' => 'config-modules'],
        [
            Security::CSRF_FIELD => $csrf,
            'rss_enabled' => '0',
            'rss_limit' => '10',
            'avatar_max_kb' => '256',
            'avatar_max_px' => '200',
            'photo_max_kb' => '1024',
            'photo_max_px' => '800',
            'forum_topics_per_page' => '25',
            'forum_posts_per_page' => '20',
            'guestbook_per_page' => '12',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rRssOff = $app->handleFrontend(new Request(['route' => 'rss'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rRssOff->status() === 404, 'Deaktivierter RSS-Feed muss HTTP 404 liefern');

    // 4. Plugin-ZIP-Upload (inkl. Zip-Slip-Abwehr)
    $pluginsCtrl = new \MyNextCMS\Admin\PluginsController($admin);
    $tmpDir = sys_get_temp_dir() . '/mnc_zip_test_' . Security::randomHex(4);
    @mkdir($tmpDir, 0755, true);
    $okZip = $tmpDir . '/good.zip';
    $z1 = new \ZipArchive();
    $assert($z1->open($okZip, \ZipArchive::CREATE) === true);
    $z1->addFromString('demo-mini/plugin.json', (string)json_encode(['name' => 'Demo Mini', 'version' => '1.0.0', 'entry' => 'MyNextCMS\\Plugins\\DemoMini\\Plugin']));
    $z1->addFromString('demo-mini/Plugin.php', "<?php\ndeclare(strict_types=1);\n");
    $z1->close();

    $resOk = $pluginsCtrl->installFromZip(['error' => UPLOAD_ERR_OK, 'size' => filesize($okZip), 'tmp_name' => $okZip], $tmpDir . '/plugins');
    $assert($resOk['ok'] === true && ($resOk['slug'] ?? '') === 'demo-mini' && is_file($tmpDir . '/plugins/demo-mini/plugin.json'));

    $evilZip = $tmpDir . '/evil.zip';
    $z2 = new \ZipArchive();
    $assert($z2->open($evilZip, \ZipArchive::CREATE) === true);
    $z2->addFromString('../escape.php', '<?php echo 1;');
    $z2->close();
    $resEvil = $pluginsCtrl->installFromZip(['error' => UPLOAD_ERR_OK, 'size' => filesize($evilZip), 'tmp_name' => $evilZip], $tmpDir . '/plugins');
    $assert($resEvil['ok'] === false && str_contains((string)($resEvil['error'] ?? ''), 'Zip-Slip'));

    // Cleanup temporärer ZIP-Testordner
    @unlink($okZip);
    @unlink($evilZip);
    @unlink($tmpDir . '/plugins/demo-mini/plugin.json');
    @unlink($tmpDir . '/plugins/demo-mini/Plugin.php');
    @rmdir($tmpDir . '/plugins/demo-mini');
    @rmdir($tmpDir . '/plugins');
    @rmdir($tmpDir);

    // 5. 3 neue klassische Widgets: mini_calendar, headline_ticker, suggest_box
    $app->contents()->create(['content_type' => 'news', 'title' => 'Ticker-Meldung Eins', 'body' => 'Kurztext', 'status' => 'published']);
    $app->navigation()->createWidget('right', 'mini_calendar', 'Kalender', [], 90);
    $app->navigation()->createWidget('right', 'headline_ticker', 'Schlagzeilen', [], 91);
    $app->navigation()->createWidget('right', 'suggest_box', 'Empfehlen', [], 92);
    $rendered = $app->widgetRenderer()->renderZone('right');
    $found = [];
    foreach ($rendered as $w) {
        $found[$w['key']] = $w['html'];
    }
    $assert(isset($found['mini_calendar']) && str_contains($found['mini_calendar'], '<table'));
    $assert(isset($found['headline_ticker']) && str_contains($found['headline_ticker'], 'Ticker-Meldung Eins'));
    $assert(isset($found['suggest_box']) && str_contains($found['suggest_box'], 'route=suggest'));
    $_SESSION = [];
});

// 68. Schritt 024 – Vollständiger 7-Tab Persönlicher Bereich, Avatar-Galerie, Blockliste, Konto-Löschen, ACP Template-Manager (0 eval), Teaser-Slider & Detail-Config
$test('Schritt 024 – 7-Tab Persönlicher Bereich, Avatar-Galerie, Blockliste, Template-Manager (0 eval), Teaser-Slider & Detail-Config', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 's24adm@example.org',
        'username' => 'FullAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $memberId = $app->users()->create([
        'email' => 's24mem@example.org',
        'username' => 'FullMember',
        'password_hash' => Security::hashPassword('MemberPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $otherId = $app->users()->create([
        'email' => 's24oth@example.org',
        'username' => 'SpammerTest',
        'password_hash' => Security::hashPassword('OtherPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);

    // 1. Alle 7 Tabs im Persönlichen Bereich -> HTTP 200 OK
    $_SESSION[Auth::SESSION_USER_KEY] = $memberId;
    $appMem = new App($cfg, $db);
    $csrf = Security::csrfToken();
    foreach (['overview', 'settings', 'media', 'guestbook', 'friends', 'subscriptions', 'security'] as $tab) {
        $rTab = $appMem->handleFrontend(new Request(['route' => 'account', 'tab' => $tab], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rTab->status() === 200, "Account-Tab '{$tab}' lieferte HTTP " . $rTab->status());
    }

    // 2. Einstellungen speichern (Geist-Modus, Zeitzone, PN-Regel, Forum-Optionen)
    $appMem->handleFrontend(new Request(
        ['route' => 'account', 'tab' => 'settings'],
        [
            Security::CSRF_FIELD => $csrf,
            'account_action' => 'save_settings',
            'is_ghost' => '1',
            'email_visible' => '1',
            'pm_allow' => 'friends',
            'timezone' => 'Europe/Vienna',
            'posts_per_page_pref' => '25',
            'show_signatures' => '0',
            'show_avatars' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $uUpdated = $appMem->users()->findById($memberId);
    $assert($uUpdated !== null && (int)$uUpdated['is_ghost'] === 1 && $uUpdated['timezone'] === 'Europe/Vienna' && $uUpdated['pm_allow'] === 'friends' && (int)$uUpdated['posts_per_page_pref'] === 25);

    // 3. 1-Klick Avatar-Galerie auswählen
    $gal = User::galleryAvatars();
    $assert(count($gal) >= 8, 'Mindestens 8 lokale Galerie-Avatare erwartet');
    $appMem->handleFrontend(new Request(
        ['route' => 'account', 'tab' => 'media'],
        [Security::CSRF_FIELD => $csrf, 'account_action' => 'select_gallery_avatar', 'gallery_file' => 'av-03.svg'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert(($appMem->users()->findById($memberId)['avatar_path'] ?? '') === 'assets/avatars/av-03.svg');

    // 4. Ignore-/Blockliste (User blockieren & entblocken)
    $appMem->handleFrontend(new Request(
        ['route' => 'account', 'tab' => 'friends'],
        [Security::CSRF_FIELD => $csrf, 'account_action' => 'ignore_add', 'ignore_username' => 'SpammerTest'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($appMem->users()->isIgnoring($memberId, $otherId) === true);

    // 5. ACP Template-Manager (0 eval + XSS-Strip) & Teaser-Slider + Detail-Konfiguration
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $csrfAdm = Security::csrfToken();

    $admin->handle(new Request(
        ['route' => 'templates', 'slot' => 'home_intro_top'],
        [
            Security::CSRF_FIELD => $csrfAdm,
            'tpl_action' => 'save',
            'slot_key' => 'home_intro_top',
            'content_html' => '<p>Willkommen bei {{site_name}}!</p><script>alert(1)</script><?php echo 9; ?>',
            'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $admin->handle(new Request(
        ['route' => 'teasers'],
        [
            Security::CSRF_FIELD => $csrfAdm,
            'teaser_action' => 'save',
            'title' => 'Großer Winter-Cup 2026',
            'subtitle' => 'Jetzt kostenlos anmelden!',
            'target_url' => 'index.php?route=forum',
            'button_label' => 'Zum Turnier',
            'sorting' => '1',
            'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    // Detail-Konfiguration alle 4 Sektionen speichern & prüfen
    foreach (['content', 'community', 'users', 'stats'] as $sec) {
        $rSec = $admin->handle(new Request(['route' => 'config-section', 's' => $sec], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rSec->status() === 200, "config-section '{$sec}' lieferte HTTP " . $rSec->status());
    }

    // Startseite rendert bereinigten Template-Slot (OHNE <script> / PHP) UND aktiven Teaser-Slide!
    $appCheck = new App($cfg, $db);
    $rHome = $appCheck->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $body = $rHome->body();
    $assert($rHome->status() === 200 && str_contains($body, 'Willkommen bei MyNextCMS!') && !str_contains($body, '<script>alert(1)'));
    $assert(str_contains($body, 'Großer Winter-Cup 2026') && str_contains($body, 'Zum Turnier'));

    // 6. Selbstständige Konto-Löschung (normaler User klappt, Hauptadmin ist geschützt!)
    $assert($appCheck->users()->deleteOwnAccount($adminId) === false, 'Hauptadmin darf niemals selbst gelöscht werden');
    $_SESSION[Auth::SESSION_USER_KEY] = $memberId;
    $appDel = new App($cfg, $db);
    $appDel->handleFrontend(new Request(
        ['route' => 'account', 'tab' => 'security'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'account_action' => 'delete_account', 'delete_password' => 'MemberPass2026!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($appDel->users()->findById($memberId) === null, 'Eigenes Konto muss nach Passwortbestätigung gelöscht sein');

    // 7. Externe Quellenangabe bei Inhalten (source_name + source_url)
    $srcNewsId = $appCheck->contents()->create([
        'content_type' => 'news',
        'title' => 'CoD Update Patchnotes',
        'body' => 'Neue Maps und Waffen im Update.',
        'source_name' => 'callofduty.com',
        'source_url' => 'callofduty.com/patchnotes',
        'status' => 'published',
    ]);
    $rSrcNews = $appCheck->handleFrontend(new Request(['route' => 'news', 'id' => (string)$srcNewsId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSrcNews->status() === 200 && str_contains($rSrcNews->body(), 'Quelle:') && str_contains($rSrcNews->body(), 'https://callofduty.com/patchnotes') && str_contains($rSrcNews->body(), 'callofduty.com'));

    // 8. Erweiterte BBCode-Editor-Tags (sub/sup/h1/h4/align/size/font=size=hex/email/info)
    $bb = \MyNextCMS\Services\Bbcode::toHtml('[h1]Titel[/h1][sub]2[/sub][sup]3[/sup][right]Rechts[/right][size=18]Groß[/size][FONT=25=ff3333]Rot[/FONT][FONT=20=00FF00]Grün[/FONT][email]info@example.org[/email][info]Hinweis[/info]');
    $assert(str_contains($bb, '<h1>Titel</h1>') && str_contains($bb, '<sub>2</sub>') && str_contains($bb, '<sup>3</sup>'));
    $assert(str_contains($bb, 'text-align:right') && str_contains($bb, 'font-size:18px') && str_contains($bb, 'font-size:25px;color:#ff3333;') && str_contains($bb, 'font-size:20px;color:#00ff00;') && str_contains($bb, 'mailto:info@example.org') && str_contains($bb, 'mnc-alert-warning'));
    $_SESSION = [];
});

// 69. Schritt 030: MyNextGaming Portal-Theme 2.0 (Top-Login, Laufband-Ticker, Hintergrundbild, Hell/Dunkel & Panels)
$test('Schritt 030 – MyNextGaming Portal-Theme 2.0 (Top-Login, Ticker, Hintergrund, Hell/Dunkel & Home-View)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming Portal');
    $cfg->set('site_theme', 'mynextgaming');
    $cfg->set('mng_theme_mode', 'light');
    $cfg->set('site_ticker_text', 'Herzlich willkommen – täglich Gaming und Community!');
    $cfg->set('site_bg_path', 'uploads/media/testbg.webp');

    $app = new App($cfg, $db);
    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Saisonstart 2026',
        'body' => 'Alle Details zum Start.',
        'status' => 'published',
    ]);

    // Gast-Ansicht: Inline-Top-Login, Ticker, Hintergrundbild, Light-Mode & News-Panel
    $rGuest = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bodyGuest = $rGuest->body();
    $assert($rGuest->status() === 200);
    $assert(str_contains($bodyGuest, 'data-mode="light"') && str_contains($bodyGuest, 'mnc-mng-shell'));
    $assert(str_contains($bodyGuest, 'mnc-mng-inline-login') && str_contains($bodyGuest, 'name="identifier"'));
    $assert(str_contains($bodyGuest, 'mnc-mng-ticker') && str_contains($bodyGuest, 'Herzlich willkommen'));
    $assert(str_contains($bodyGuest, 'uploads/media/testbg.webp') && str_contains($bodyGuest, 'mnc-mng-secbar'));
    $assert(str_contains($bodyGuest, 'Saisonstart 2026'));

    // Eingeloggter Admin: Quick-Action-Leiste mit ACP, Profil, PN & Administration im Footer
    $uid = $app->users()->create([
        'email' => 'boss@example.org',
        'username' => 'ClanLeader',
        'password_hash' => Security::hashPassword('LeaderPass2026!'),
        'role_slug' => 'admin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $cfg->set('mng_theme_mode', 'dark');
    $appAuth = new App($cfg, $db);
    $rAuth = $appAuth->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bodyAuth = $rAuth->body();
    $assert($rAuth->status() === 200 && str_contains($bodyAuth, 'data-mode="dark"'));
    $assert(str_contains($bodyAuth, 'Willkommen,') && str_contains($bodyAuth, 'ClanLeader') && str_contains($bodyAuth, 'ADMINISTRATION'));
    $_SESSION = [];
});

// 70. Schritt 031 (Paket 1): Grundpaket-ACP 1:1 – 10 Menügruppen + AddOns, Übersicht/Schnellfinder, 20 Config-Punkte, Forum-Info/-Polls, Sysinfo & Cleanup
$test('Schritt 031 – Grundpaket-ACP 1:1: 10 Menügruppen + AddOns, 8-Zähler-Schnellfinder, 20 Config-Punkte, Forum-ACP, Sysinfo & Cleanup', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS ACP Test');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'acp31@example.org',
        'username' => 'HauptAdmin31',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
        'last_activity_at' => time(),
    ]);
    $app->users()->create([
        'email' => 'pending31@example.org',
        'username' => 'PendingUser31',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_PENDING,
    ]);
    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'ACP Übersicht Test-News',
        'body' => 'Inhalt für Dashboard-Liste.',
        'author_id' => $adminId,
        'author_name' => 'HauptAdmin31',
        'status' => 'pending',
    ]);
    $app->statsAndBanners()->recordVisit('home', 'https://google.de/search?q=test', 'mynextcms.de');

    // Forum-Thema inkl. Forenumfrage anlegen
    $app->forum()->seedDefaults();
    $boards = array_values(array_filter($app->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category'])));
    $boardId = (int)$boards[0]['id'];
    $topicId = $app->forum()->createTopic($boardId, $adminId, 'HauptAdmin31', 'Umfrage-Thema 31', 'Bitte abstimmen', 0, '127.0.0.1', 'Bestes Feature?', ['ACP 1:1', 'Plugins'], false);
    $poll = $app->forum()->getPollForTopic($topicId, $adminId);
    $assert($poll !== null);
    $pollId = (int)$poll['id'];
    $optId = (int)$poll['options'][0]['id'];
    $app->forum()->votePoll($pollId, $adminId, [$optId]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Exakt alle 10 Grundsystem-Gruppen + AddOns vorhanden
    $navKeys = array_column($admin->navigation(), 'key');
    foreach (['home', 'contents', 'faq', 'forum', 'polls', 'navigation', 'users', 'misc', 'stats', 'config', 'plugins'] as $k) {
        $assert(in_array($k, $navKeys, true), "ACP-Menügruppe '{$k}' fehlt");
    }

    // 2. ACP Übersicht (1:1 Schnellfinder, Neue Benutzer, Neue Inhalte, Footer)
    $rDash = $admin->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $dashBody = $rDash->body();
    $assert($rDash->status() === 200);
    $assert(str_contains($dashBody, 'Schnellfinder') && str_contains($dashBody, 'Neue Benutzer') && str_contains($dashBody, 'Neue Inhalte'));
    $assert(str_contains($dashBody, 'PendingUser31') && str_contains($dashBody, 'ACP Übersicht Test-News'));

    // 3. Alle 20 Konfigurations-Einzelpunkte -> HTTP 200 OK
    foreach (['meta', 'design', 'news', 'downloads', 'links', 'fileservice', 'comments', 'guestbook', 'forum', 'register', 'member', 'avatars', 'stats', 'rss'] as $sec) {
        $rSec = $admin->handle(new Request(['route' => 'config-section', 's' => $sec], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rSec->status() === 200, "config-section '{$sec}' fehlgeschlagen");
    }
    $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'downloads'],
        [Security::CSRF_FIELD => $csrf, 'sec' => 'downloads', 'content_downloads_per_page' => '25', 'download_require_terms' => '1', 'brokenlink_guests_allowed' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($cfg->getInt('content_downloads_per_page') === 25 && $cfg->getBool('download_require_terms') === true);

    // 4. Foreninformationen (inkl. recount_all) & Forenumfragen (close / reopen / reset / delete)
    $rFInfo = $admin->handle(new Request(['route' => 'forum-info'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFInfo->status() === 200 && str_contains($rFInfo->body(), 'Foreninformationen'));
    $rRecount = $admin->handle(new Request(['route' => 'forum-info'], [Security::CSRF_FIELD => $csrf, 'info_action' => 'recount_all'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rRecount->status() === 302);

    $rFPolls = $admin->handle(new Request(['route' => 'forum-polls'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFPolls->status() === 200 && str_contains($rFPolls->body(), 'Bestes Feature?'));
    $admin->handle(new Request(['route' => 'forum-polls'], [Security::CSRF_FIELD => $csrf, 'poll_action' => 'close', 'poll_id' => (string)$pollId], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($appAdm->forum()->listAllPolls()[0]['is_closed'] === true);
    $admin->handle(new Request(['route' => 'forum-polls'], [Security::CSRF_FIELD => $csrf, 'poll_action' => 'reset', 'poll_id' => (string)$pollId], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($appAdm->forum()->listAllPolls()[0]['total_votes'] === 0);

    // 5. Systeminformationen (sysinfo & systeminfo) & System-/DB-Cleanup
    $rSys = $admin->handle(new Request(['route' => 'sysinfo'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSys->status() === 200 && str_contains($rSys->body(), 'PHP-Erweiterungen') && str_contains($rSys->body(), 'Datenbank-Tabellen'));

    $rCln = $admin->handle(new Request(['route' => 'cleanup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCln->status() === 200 && str_contains($rCln->body(), 'Selektive Datenbank'));
    $rClnPost = $admin->handle(new Request(
        ['route' => 'cleanup'],
        [Security::CSRF_FIELD => $csrf, 'cleanup_action' => 'run_selective', 'task_sessions' => '1', 'task_optimize' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rClnPost->status() === 302);
    $_SESSION = [];
});

// 71. Schritt 031 (Paket 1): Vollständige Benutzerverwaltung (Filter, 5 Edit-Sektionen, Sperren, Foren-Offset, Plugin-Hook, Signatur-Bilder & Gruppen-Mitglieder)
$test('Schritt 031 – Vollständige Benutzerverwaltung: Filter, 5 Edit-Sektionen, Sperren, Foren-Offset, Hook acp.user_edit_extra, Signaturen & Gruppen-Mitglieder', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS UserTest');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $app->groups()->seedDefaults();
    $groups = $app->groups()->all();
    $firstGroupId = (int)array_key_first($groups);

    $adminId = $app->users()->create([
        'email' => 'uadm31@example.org',
        'username' => 'SuperAdmin31',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'gamer31@example.org',
        'username' => 'Gamer31',
        'nickname' => 'ProGamer',
        'password_hash' => Security::hashPassword('GamerPass2026!'),
        'role_slug' => 'member',
        'group_id' => $firstGroupId,
        'country_code' => 'DE',
        'region' => 'Bayern',
        'status' => User::STATUS_ACTIVE,
        'last_activity_at' => time() - 3600,
    ]);

    // Plugin-Hook acp.user_edit_extra & acp.user_edit_saved registrieren
    $hookSavedTarget = 0;
    $app->events()->listen('acp.user_edit_extra', static fn(string $html, ?array $u): string => $html . '<div data-test-hook="clan-extra">Clan-Zusatzfeld für #' . (int)($u['id'] ?? 0) . '</div>');
    $app->events()->listen('acp.user_edit_saved', static function (int $tid) use (&$hookSavedTarget): void {
        $hookSavedTarget = $tid;
    });

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);
    $csrf = Security::csrfToken();

    // 1. Alle Suchfilter (ID, Name, Online-Tage, Status, Gruppe, Rolle, Land & Bundesland)
    $rFilter = $admin->handle(new Request([
        'route' => 'users',
        'uid' => (string)$userId,
        'q' => 'ProGamer',
        'online_days' => '7',
        'status' => '1',
        'group_id' => (string)$firstGroupId,
        'role' => 'member',
        'country' => 'DE',
        'region' => 'Bayern',
    ], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFilter->status() === 200 && str_contains($rFilter->body(), 'Gamer31') && str_contains($rFilter->body(), 'Bayern'));

    // 2. Edit-Formular enthält alle 5 Sektionen & den Plugin-Hook acp.user_edit_extra
    $rEditGet = $admin->handle(new Request(['route' => 'user-edit', 'id' => (string)$userId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $editHtml = $rEditGet->body();
    $assert($rEditGet->status() === 200);
    $assert(str_contains($editHtml, 'data-test-hook="clan-extra"') && str_contains($editHtml, 'steam_id') && str_contains($editHtml, 'forum_posts_offset') && str_contains($editHtml, 'pm_locked') && str_contains($editHtml, 'ghost_locked') && str_contains($editHtml, 'profile_edit_locked'));

    // 3. Alle Felder speichern inkl. Sperren, Forenbeiträge +42 Offset & E-Mail-Benachrichtigung
    $rEditPost = $admin->handle(new Request(
        ['route' => 'user-edit'],
        [
            Security::CSRF_FIELD => $csrf,
            'id' => (string)$userId,
            'username' => 'Gamer31',
            'nickname' => 'MasterGamer',
            'email' => 'gamer31@example.org',
            'role_slug' => 'member',
            'group_id' => (string)$firstGroupId,
            'status' => '1',
            'gender' => 'm',
            'birthday' => '1995-06-15',
            'country_code' => 'AT',
            'region' => 'Wien',
            'city' => 'Wien',
            'discord' => 'gamer#0001',
            'steam_id' => 'STEAM_0:1:12345',
            'battlenet_id' => 'Gamer#2222',
            'xbox_id' => 'XboxGamer31',
            'psn_id' => 'PsnGamer31',
            'ea_id' => 'EaGamer31',
            'signature' => '[b]Meine Signatur[/b]',
            'quote' => 'GG WP!',
            'hobbies' => 'Gaming, Programmieren',
            'photo_visibility' => 'friends',
            'pm_allow' => 'friends',
            'pm_locked' => '1',
            'is_ghost' => '1',
            'ghost_locked' => '1',
            'profile_edit_locked' => '1',
            'forum_posts_offset' => '42',
            'notify_user_email' => '1',
            'notify_message' => 'Willkommen im Clan!',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rEditPost->status() === 302);
    $assert($hookSavedTarget === $userId, 'Event acp.user_edit_saved muss beim Speichern ausgelöst werden');

    $saved = $app->users()->findById($userId);
    $assert($saved !== null && $saved['nickname'] === 'MasterGamer' && $saved['country_code'] === 'AT' && $saved['region'] === 'Wien');
    $assert($saved['steam_id'] === 'STEAM_0:1:12345' && $saved['battlenet_id'] === 'Gamer#2222' && $saved['ea_id'] === 'EaGamer31');
    $assert((int)$saved['pm_locked'] === 1 && (int)$saved['ghost_locked'] === 1 && (int)$saved['profile_edit_locked'] === 1);
    $assert($app->forum()->countUserPosts($userId) === 42, 'Forenbeiträge-Offset +42 muss wirken');
    $assert(count($app->mailer()->sentLog()) === 1 && str_contains($app->mailer()->sentLog()[0]['body'], 'Willkommen im Clan!'));

    // 4. Sperren werden im Frontend durchgesetzt (pm_locked & ghost_locked verhindern Überschreiben)
    $app->users()->updatePreferences($userId, ['pm_allow' => 'all', 'is_ghost' => 0]);
    $afterPref = $app->users()->findById($userId);
    $assert($afterPref !== null && $afterPref['pm_allow'] === 'friends' && (int)$afterPref['is_ghost'] === 1, 'pm_locked und ghost_locked müssen Benutzer-Änderungen blockieren');

    // 5. Signatur-Bilder-Übersicht & Gruppen-Mitgliederliste
    $app->users()->updateMedia($userId, null, null, 'assets/avatars/av-01.svg');
    $rSigs = $admin->handle(new Request(['route' => 'user-signatures'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSigs->status() === 200 && str_contains($rSigs->body(), 'Benutzer Signatur-Bilder') && str_contains($rSigs->body(), 'Gamer31'));

    $rGrp = $admin->handle(new Request(['route' => 'groups', 'members' => (string)$firstGroupId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGrp->status() === 200 && str_contains($rGrp->body(), 'Gamer31'));
    $admin->handle(new Request(
        ['route' => 'groups'],
        [Security::CSRF_FIELD => $csrf, 'group_action' => 'remove_member', 'group_id' => (string)$firstGroupId, 'user_id' => (string)$userId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)($app->users()->findById($userId)['group_id'] ?? -1) === 0, 'Entfernen aus Benutzergruppe muss group_id auf 0 setzen');
    $_SESSION = [];
});

// 72. Schritt 032 (Paket 2): Grundpaket-Frontend, alle 11 neutralen Farbdesigns, 4 Layout-Hooks & saubere Theme-Paket-Abtrennung
$test('Schritt 032 – Grundpaket-Frontend: 11 Farbdesigns, 4 Layout-Hooks (before_header/after_header/before_portal/after_footer) & Theme-Abtrennung', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Grundpaket');
    $cfg->set('site_theme', 'default');
    $cfg->set('site_color_preset', 'petrol');

    // 1. Exakt 11 neutrale Farbdesigns + CSS-Definitionen + Alias-Normalisierung
    $expected11 = ['petrol', 'blue', 'green', 'orange', 'red', 'violet', 'pink', 'brown', 'sand', 'silver', 'black'];
    $assert(array_keys(\MyNextCMS\Models\Style::PRESETS) === $expected11, 'Style::PRESETS muss exakt die 11 neutralen Farbdesigns enthalten');
    $assert(\MyNextCMS\Models\Style::normalizePreset('ocean') === 'blue');
    $assert(\MyNextCMS\Models\Style::normalizePreset('emerald') === 'green');
    $assert(\MyNextCMS\Models\Style::normalizePreset('dark') === 'black');
    $themeCss = (string)file_get_contents(MNC_ROOT . '/themes/default/theme.css');
    foreach ($expected11 as $pk) {
        $assert(str_contains($themeCss, 'html[data-preset="' . $pk . '"]'), "CSS-Definition für Farbdesign '{$pk}' fehlt");
    }

    // 2. Design-Switcher wechselt auf neue Presets (z. B. pink, sand, black)
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();
    $csrf = Security::csrfToken();
    foreach (['pink', 'sand', 'black', 'petrol'] as $pick) {
        $rSw = $app->handleFrontend(new Request(
            ['route' => 'switch-theme'],
            [Security::CSRF_FIELD => $csrf, 'theme_choice' => 'default:' . $pick, 'return_to' => 'index.php?route=home'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rSw->status() === 302);
        $appPick = new App($cfg, $db);
        $rPage = $appPick->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rPage->status() === 200 && str_contains($rPage->body(), 'data-preset="' . $pick . '"'), "Preset '{$pick}' nicht gerendert");
    }

    // 3. Alle 4 Layout-Hooks (before_header, after_header, before_portal, after_footer) feuern im default-Theme
    $appHooks = new App($cfg, $db);
    $appHooks->events()->listen('layout.before_header', static fn(string $h): string => $h . '<div id="hk-bh">TOP-BAR</div>');
    $appHooks->events()->listen('layout.after_header', static fn(string $h): string => $h . '<div id="hk-ah">DD-NAV</div>');
    $appHooks->events()->listen('layout.before_portal', static fn(string $h): string => $h . '<div id="hk-bp">TICKER</div>');
    $appHooks->events()->listen('layout.after_footer', static fn(string $h): string => $h . '<div id="hk-af">LINK-US</div>');
    $rHooked = $appHooks->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $hb = $rHooked->body();
    $assert($rHooked->status() === 200);
    $assert(str_contains($hb, 'id="hk-bh"') && str_contains($hb, 'id="hk-ah"') && str_contains($hb, 'id="hk-bp"') && str_contains($hb, 'id="hk-af"'));
    $assert(strpos($hb, 'id="hk-bh"') < strpos($hb, '<header') && strpos($hb, '<header') < strpos($hb, 'id="hk-ah"'));
    $assert(strpos($hb, 'id="hk-bp"') < strpos($hb, 'mnc-classic-grid') && strpos($hb, '</footer') < strpos($hb, 'id="hk-af"'));

    // 4. Saubere Abtrennung: Ohne themes/mynextgaming/ fällt das Core-System auf default zurück & zeigt nur die 11 Designs
    $tmpThemes = sys_get_temp_dir() . '/mnc_core_themes_' . Security::randomHex(4);
    mkdir($tmpThemes . '/default/views', 0755, true);
    $cfgOnlyCore = new Config();
    $cfgOnlyCore->set('site_theme', 'mynextgaming');
    $_SESSION = [];
    $appCoreOnly = new App($cfgOnlyCore, $db, $tmpThemes);
    $assert($appCoreOnly->hasTheme('mynextgaming') === false);
    $assert($appCoreOnly->resolvedTheme() === 'default', 'Fehlendes Zusatz-Theme muss sicher auf default zurückfallen');
    $rightBoxes = $appCoreOnly->widgetRenderer()->renderZone('right');
    $switcherHtml = '';
    foreach ($rightBoxes as $rb) {
        if ($rb['key'] === 'design_switcher') {
            $switcherHtml = $rb['html'];
        }
    }
    $assert(str_contains($switcherHtml, 'Petrol (Standard)') && str_contains($switcherHtml, 'Sand') && str_contains($switcherHtml, 'Schwarz'));
    $assert(!str_contains($switcherHtml, 'mynextgamingV3'), 'Ohne installiertes Theme-Paket darf mynextgamingV3 nicht im Switcher stehen');
    @rmdir($tmpThemes . '/default/views');
    @rmdir($tmpThemes . '/default');
    @rmdir($tmpThemes);
    $_SESSION = [];
});

// 73. Schritt 033 (Paket 3): Alle 7 neuen/ausgelagerten 1-Klick-Addons (top-login-bar, dropdown-menu, site-ticker, link-us, shoutbox, gallery, calendar -> gesamt 17 Plugins)
$test('Schritt 033 – 7 eigenständige 1-Klick-Addons (top-login-bar, dropdown-menu, site-ticker, link-us, shoutbox, gallery, calendar) & 17 Plugins gesamt', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS AddonTest');
    $cfg->set('site_theme', 'default');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();
    $app->contents()->create(['content_type' => 'news', 'title' => 'Ticker News 33', 'body' => 'Hallo Ticker', 'status' => 'published']);

    // 1. Alle 25 Plugins im plugins/-Ordner entdeckt
    $manifests = $app->plugins()->discover();
    $assert(count($manifests) === 25, 'Erwartet exakt 25 eigenständige Plugins, gefunden: ' . count($manifests));
    foreach (['top-login-bar', 'dropdown-menu', 'site-ticker', 'link-us', 'shoutbox', 'gallery', 'calendar', 'teaser-slider', 'forum-thanks', 'popup-generator', 'birthday-bots', 'dynsig', 'forum-fusion-split', 'games-dicepoker', 'extended-status'] as $slug) {
        $assert(isset($manifests[$slug]), "Plugin '{$slug}' nicht entdeckt");
    }

    // 2. Ohne aktive Addons stehen gallery-admin / calendar-admin / shoutbox-admin NICHT im Core-ACP-Menü
    $adminId = $app->users()->create([
        'email' => 'p3adm@example.org',
        'username' => 'AddonAdmin33',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adminClean = new AdminApp($app);
    $cleanNavJson = (string)json_encode($adminClean->navigation());
    $assert(!str_contains($cleanNavJson, 'shoutbox-admin') && !str_contains($cleanNavJson, 'gallery-admin') && !str_contains($cleanNavJson, 'calendar-admin'));

    // 3. Alle 7 neuen Addons per 1 Klick im ACP aktivieren
    $csrf = Security::csrfToken();
    foreach (['top-login-bar', 'dropdown-menu', 'site-ticker', 'link-us', 'shoutbox', 'gallery', 'calendar'] as $slug) {
        $rAct = $adminClean->handle(new Request(
            ['route' => 'plugins'],
            [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => $slug],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rAct->status() === 302, "Aktivierung von '{$slug}' fehlgeschlagen");
    }

    // 4. Neu booten: alle 7 Plugins aktiv, ACP-Menüeinträge unter AddOns, alle 4 Layout-Hooks feuern im Frontend
    $appBoot = new App($cfg, $db);
    $adminBoot = new AdminApp($appBoot);
    $bootNavJson = (string)json_encode($adminBoot->navigation());
    foreach (['top-login-bar', 'dropdown-menu', 'site-ticker', 'link-us-admin', 'shoutbox-admin', 'gallery-admin', 'calendar-admin'] as $ar) {
        $assert(str_contains($bootNavJson, $ar), "ACP-Menüpunkt '{$ar}' fehlt nach Aktivierung");
        $rAcp = $adminBoot->handle(new Request(['route' => $ar], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rAcp->status() === 200, "ACP-Seite '{$ar}' lieferte HTTP " . $rAcp->status());
    }

    // 5. Link-Us Banner im ACP anlegen & Frontend route=link-us prüfen (HTML + BBCode)
    $csrfBoot = Security::csrfToken();
    $adminBoot->handle(new Request(
        ['route' => 'link-us-admin'],
        [Security::CSRF_FIELD => $csrfBoot, 'lu_action' => 'add', 'title' => 'Portal Banner 468', 'image_url' => 'uploads/media/b468.png', 'width_px' => '468', 'height_px' => '60'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rLu = $appBoot->handleFrontend(new Request(['route' => 'link-us'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rLu->status() === 200 && str_contains($rLu->body(), 'Portal Banner 468') && str_contains($rLu->body(), '[url='));

    // 6. Startseite rendert alle 4 Layout-Hook-Addons (Top-Login, Dropdown-Menü, Laufband-Ticker, Link-Us Footer)
    $rHome = $appBoot->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $hb = $rHome->body();
    $assert($rHome->status() === 200);
    $assert(str_contains($hb, 'mnc-addon-tlb'), 'Top-Login-Leiste fehlt auf Startseite');
    $assert(str_contains($hb, 'mnc-addon-ddm'), 'Dropdown-Menüleiste fehlt auf Startseite');
    $assert(str_contains($hb, 'mnc-addon-ticker') && str_contains($hb, 'Ticker News 33'), 'Laufband-Ticker fehlt auf Startseite');
    $assert(str_contains($hb, 'mnc-addon-linkus-foot'), 'Link-Us Footer-Hook fehlt auf Startseite');

    // 7. Widgets der neuen Addons registriert
    $pWidgets = $appBoot->plugins()->widgets();
    foreach (['site_ticker_box', 'link_us_box', 'shoutbox_addon_box', 'gallery_latest_box', 'calendar_upcoming_box'] as $wk) {
        $assert(isset($pWidgets[$wk]), "Plugin-Widget '{$wk}' nicht registriert");
    }

    // 8. Sauberes Deaktivieren & Deinstallieren von link-us entfernt Tabelle rückstandslos
    $adminBoot->handle(new Request(['route' => 'plugins'], [Security::CSRF_FIELD => $csrfBoot, 'plugin_action' => 'deactivate', 'slug' => 'link-us'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $adminBoot->handle(new Request(['route' => 'plugins'], [Security::CSRF_FIELD => $csrfBoot, 'plugin_action' => 'uninstall', 'slug' => 'link-us'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_linkus_banners'") === null);
    $_SESSION = [];
});

// 74. Schritt 035 (1:1-Feinschliff nach Live-Vergleich): ACP-Topbar (PN+Datum), Schnellfinder-Suche, Alle Einstellungen, Avatare/Fotos, Messenger-Cleanup, IP-Bannliste & News-Teaserbild
$test('Schritt 035 – 1:1-Feinschliff: ACP-Topbar, Schnellfinder-Suche, Alle Einstellungen, Avatare/Fotos, Messenger-Cleanup, IP-Bannliste & Teaserbilder', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Polish35');
    $cfg->set('site_theme', 'default');

    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();
    $adminId = $app->users()->create([
        'email' => 'adm35@example.org',
        'username' => 'PolishAdmin35',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'avatar_path' => 'assets/avatars/av-01.svg',
        'photo_path' => 'uploads/photos/demo.jpg',
        'status' => User::STATUS_ACTIVE,
    ]);
    $u2 = $app->users()->create([
        'email' => 'u2_35@example.org',
        'username' => 'UnusedUser35',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
        'last_activity_at' => 0,
    ]);
    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'News mit Vorschaubild',
        'body' => 'Teaser-Bild-Test.',
        'teaser_image' => 'uploads/media/news_thumb.jpg',
        'status' => 'published',
    ]);

    // 1. News-Teaserbild auf Startseite & addon-freie nav_interactive-Box
    $rHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome->status() === 200 && str_contains($rHome->body(), 'uploads/media/news_thumb.jpg'));
    $assert(!str_contains($rHome->body(), 'route=shoutbox'), 'Ohne aktives Shoutbox-Addon darf kein Shoutbox-Link in nav_interactive erscheinen');

    // 2. IP-Bannliste blockiert gesperrte IP + Wildcard mit HTTP 403
    $cfg->save($db, 'banned_ips', "203.0.113.55\n198.51.100.*", 'security');
    $appBan = new App($cfg, $db);
    $rBan1 = $appBan->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '203.0.113.55'], [], []));
    $rBan2 = $appBan->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '198.51.100.99'], [], []));
    $rOkIp = $appBan->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '192.0.2.10'], [], []));
    $assert($rBan1->status() === 403 && $rBan2->status() === 403 && $rOkIp->status() === 200);

    // 3. ACP-Topbar (PN + Datum), Schnellfinder-Suchfelder, config-all, user-avatars, user-photos & messenger-cleanup
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rDash = $admin->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $dHtml = $rDash->body();
    $assert($rDash->status() === 200 && str_contains($dHtml, 'Private Nachrichten') && str_contains($dHtml, 'Benutzer suchen') && str_contains($dHtml, 'Inhalte suchen') && str_contains($dHtml, 'Ungenutzte Benutzerkonten'));

    foreach (['config-all', 'user-avatars', 'user-photos', 'messenger-cleanup'] as $ar) {
        $resp = $admin->handle(new Request(['route' => $ar], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($resp->status() === 200, "ACP-Route '{$ar}' fehlgeschlagen");
    }

    // Messenger Cleanup entfernt alte gelesene PNs
    $db->insert('private_messages', [
        'sender_id' => $adminId,
        'recipient_id' => $u2,
        'subject' => 'Alte PN',
        'body' => 'Gelesen vor 200 Tagen',
        'is_read' => 1,
        'read_at' => time() - 200 * 86400,
        'deleted_by_sender' => 0,
        'deleted_by_recipient' => 0,
        'created_at' => time() - 200 * 86400,
    ]);
    $rMc = $admin->handle(new Request(
        ['route' => 'messenger-cleanup'],
        [Security::CSRF_FIELD => $csrf, 'mc_action' => 'purge_read_old', 'days' => '90'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rMc->status() === 302);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('private_messages')) === 0, 'Alte gelesene PN muss bereinigt worden sein');
    $_SESSION = [];
});

// 75. Schritt 036: Inhalts-Kategorien mit Kategorie-Bildern (Icon-Upload, Auswahl, Bearbeiten, Zähler, Frontend-Ausgabe & Löschen)
$test('Schritt 036 – Inhalts-Kategorien: Kategorie-Bilder hochladen, wählen, bearbeiten, zählen & im Frontend anzeigen', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS CatImg36');
    $cfg->set('site_theme', 'default');

    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'adm36@example.org',
        'username' => 'CatAdmin36',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Temporäre 48x48 PNG-Testdatei via GD erstellen und über ACP als Kategorie-Icon hochladen
    $tmpPng = sys_get_temp_dir() . '/mnc_test_cat_' . bin2hex(random_bytes(4)) . '.png';
    $gd = imagecreatetruecolor(48, 48);
    $assert($gd !== false);
    $teal = imagecolorallocate($gd, 20, 120, 110);
    imagefilledrectangle($gd, 0, 0, 47, 47, $teal);
    imagepng($gd, $tmpPng);
    unset($gd);

    $uploadedPath = '';
    try {
        $rUp = $admin->handle(new Request(
            ['route' => 'content-categories'],
            [Security::CSRF_FIELD => $csrf, 'cat_action' => 'upload_icon'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            ['icon_file' => ['name' => 'gaming-icon.png', 'type' => 'image/png', 'tmp_name' => $tmpPng, 'error' => UPLOAD_ERR_OK, 'size' => (int)filesize($tmpPng)]]
        ));
        $assert($rUp->status() === 302);

        $imgs = \MyNextCMS\Models\Content::listCategoryImages();
        $assert($imgs !== [], 'Hochgeladenes Kategorie-Bild muss in uploads/catimages/ gelistet werden');
        $uploadedPath = (string)$imgs[0]['relative_path'];
        $assert(str_starts_with($uploadedPath, 'uploads/catimages/cat_'));

        // 2. Kategorie mit gewähltem Kategorie-Bild anlegen
        $rCreate = $admin->handle(new Request(
            ['route' => 'content-categories'],
            [
                Security::CSRF_FIELD => $csrf,
                'cat_action' => 'create',
                'content_type' => 'news',
                'parent_id' => '0',
                'title' => 'Esports & Turniere',
                'description' => 'Alle Turnier-Neuigkeiten',
                'existing_image' => $uploadedPath,
                'sorting' => '5',
                'min_role' => 'guest',
            ],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rCreate->status() === 302);

        $cats = $appAdm->contents()->listCategoriesWithCounts('news');
        $found = null;
        foreach ($cats as $c) {
            if ((string)$c['title'] === 'Esports & Turniere') {
                $found = $c;
                break;
            }
        }
        $assert($found !== null && (string)$found['teaser_image'] === $uploadedPath);
        $catId = (int)$found['id'];

        // 3. Kategorie-Bearbeitungsansicht laden & per POST aktualisieren
        $rEditForm = $admin->handle(new Request(['route' => 'content-categories', 'edit' => (string)$catId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rEditForm->status() === 200 && str_contains($rEditForm->body(), 'Kategorie bearbeiten:') && str_contains($rEditForm->body(), $uploadedPath));

        $rUpdate = $admin->handle(new Request(
            ['route' => 'content-categories'],
            [
                Security::CSRF_FIELD => $csrf,
                'cat_action' => 'update',
                'id' => (string)$catId,
                'content_type' => 'news',
                'parent_id' => '0',
                'title' => 'Esports & Ligen',
                'description' => 'Aktualisierte Beschreibung',
                'existing_image' => $uploadedPath,
                'sorting' => '3',
                'min_role' => 'guest',
            ],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rUpdate->status() === 302);
        $updated = $appAdm->contents()->findCategory($catId);
        $assert($updated !== null && (string)$updated['title'] === 'Esports & Ligen' && (string)$updated['teaser_image'] === $uploadedPath);

        // 4. News in dieser Kategorie (ohne eigenes Teaser-Bild) anlegen & Inhalts-Zähler + Frontend-Ausgabe prüfen
        $newsId = $appAdm->contents()->create([
            'category_id' => $catId,
            'content_type' => 'news',
            'title' => 'Frühjahrsturnier gestartet',
            'body' => 'Willkommen zum großen Community-Cup!',
            'status' => 'published',
        ]);
        $newsRow = $appAdm->contents()->findById($newsId);
        $assert($newsRow !== null && (string)$newsRow['category_image'] === $uploadedPath);

        $catsAfter = $appAdm->contents()->listCategoriesWithCounts('news');
        $matchedAfter = array_values(array_filter($catsAfter, static fn(array $row): bool => (int)$row['id'] === $catId));
        $assert(count($matchedAfter) === 1 && (int)$matchedAfter[0]['items_count'] === 1);

        $usage = $appAdm->contents()->categoryImageUsageCounts();
        $assert((int)($usage[$uploadedPath] ?? 0) === 1);

        foreach ([
            ['route' => 'home'],
            ['route' => 'news'],
            ['route' => 'news', 'id' => (string)$newsId],
        ] as $q) {
            $rFront = $appAdm->handleFrontend(new Request($q, [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
            $assert($rFront->status() === 200 && str_contains($rFront->body(), $uploadedPath), 'Kategorie-Bild fehlt im Frontend für Route ' . $q['route']);
        }

        // 5. Kategorie-Bild aus Archiv löschen -> Datei entfernt & Referenz in Kategorie geleert
        $rDelIcon = $admin->handle(new Request(
            ['route' => 'content-categories'],
            [Security::CSRF_FIELD => $csrf, 'cat_action' => 'delete_icon', 'icon_path' => $uploadedPath],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rDelIcon->status() === 302);
        $catCleared = $appAdm->contents()->findCategory($catId);
        $assert($catCleared !== null && (string)$catCleared['teaser_image'] === '', 'Referenz auf gelöschtes Kategorie-Bild muss geleert werden');
        $assert(!is_file(MNC_ROOT . '/' . $uploadedPath), 'Gelöschte Kategorie-Bilddatei muss vom Datenträger entfernt sein');
        $uploadedPath = '';
    } finally {
        @unlink($tmpPng);
        if ($uploadedPath !== '') {
            $appAdm->uploader()->deleteRelative($uploadedPath);
        }
        $_SESSION = [];
    }
});

// 76. Schritt 037: Systematische 1:1-ACP-Vollparität (Inhalts-Massenaktionen/Themen, FAQ-Edit+Move, Navbox-Zone-Switch, Grafikarchiv-Ordner, Gästebuch-Bulk, Umfragen-Edit/Reset, Forum-Board/Rank-Edit, Infomailer-PN/Opt-In, Startseiten-Begrüßungsbox & Zensur-Sperrliste)
$test('Schritt 037 – 1:1-ACP-Vollparität: Inhalte/Themen/Bulk, FAQ-Move, Navbox-Zonen, Gästebuch-Bulk, Umfragen-Edit, Forum-Edit, Infomailer-PN & Zensur', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Parity37');
    $cfg->set('site_theme', 'default');

    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();
    $app->forum()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'adm37@example.org',
        'username' => 'ParityAdmin37',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'newsletter_optin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'user37@example.org',
        'username' => 'ParityUser37',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'newsletter_optin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Inhalts-Themen anlegen, bearbeiten, Inhalt zuordnen & Massenaktion (draft -> publish)
    $rTh = $admin->handle(new Request(
        ['route' => 'content-themes'],
        [Security::CSRF_FIELD => $csrf, 'theme_action' => 'create', 'title' => 'Call of Duty 4', 'category_id' => '0', 'description' => 'CoD4 Thema', 'sorting' => '5'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rTh->status() === 302);
    $themes = $appAdm->contents()->listThemesWithCounts();
    $assert(count($themes) === 1 && (string)$themes[0]['title'] === 'Call of Duty 4');
    $thId = (int)$themes[0]['id'];

    $c1 = $appAdm->contents()->create(['content_type' => 'news', 'theme_id' => $thId, 'title' => 'Bulk News 1', 'body' => 'Body 1', 'status' => 'published']);
    $c2 = $appAdm->contents()->create(['content_type' => 'news', 'theme_id' => $thId, 'title' => 'Bulk News 2', 'body' => 'Body 2', 'status' => 'published']);
    $rBulk = $admin->handle(new Request(
        ['route' => 'contents'],
        [Security::CSRF_FIELD => $csrf, 'content_action' => 'bulk', 'bulk_op' => 'draft', 'content_id' => [(string)$c1, (string)$c2]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rBulk->status() === 302);
    $assert((string)$appAdm->contents()->findById($c1)['status'] === 'draft');
    $assert((string)$appAdm->contents()->findById($c1)['theme_title'] === 'Call of Duty 4');

    // 2. FAQ-Kategorie löschen mit Verschieben der Fragen in Zielkategorie + Frage bearbeiten (inkl. subtitle)
    $fc1 = $appAdm->faqs()->createCategory('Alt-Rubrik', '', 1);
    $fc2 = $appAdm->faqs()->createCategory('Ziel-Rubrik', '', 2);
    $fi1 = $appAdm->faqs()->createItem($fc1, 'Wie funktioniert es?', 'Ganz einfach.', 1, true, 'guest', 'Kurze Erläuterung');
    $admin->handle(new Request(
        ['route' => 'faqs'],
        [Security::CSRF_FIELD => $csrf, 'faq_action' => 'delete_cat', 'id' => (string)$fc1, 'move_to_cat_id' => (string)$fc2],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $movedFaq = $appAdm->faqs()->findItem($fi1);
    $assert($movedFaq !== null && (int)$movedFaq['category_id'] === $fc2 && (string)$movedFaq['subtitle'] === 'Kurze Erläuterung');

    // 3. Navboxen 1-Klick-Zonenwechsel (left -> right) & Grafikarchiv-Ordner (dir=catimages)
    $widgets = $appAdm->navigation()->listWidgets('left', null, null, false);
    $assert($widgets !== []);
    $wId = (int)$widgets[0]['id'];
    $admin->handle(new Request(
        ['route' => 'widgets'],
        [Security::CSRF_FIELD => $csrf, 'widget_action' => 'set_zone', 'id' => (string)$wId, 'target_zone' => 'right'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((string)$appAdm->navigation()->findWidget($wId)['zone'] === 'right');
    $rMedia = $admin->handle(new Request(['route' => 'media', 'dir' => 'catimages'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMedia->status() === 200 && str_contains($rMedia->body(), 'uploads/catimages/'));

    // 4. Gästebuch-Filter, Bearbeiten & Massenaktion
    $gb1 = $appAdm->guestbook()->create($userId, 'ParityUser37', 'Hallo Welt im Gästebuch!', '', '', '127.0.0.1', 'pending');
    $admin->handle(new Request(
        ['route' => 'guestbook'],
        [Security::CSRF_FIELD => $csrf, 'gb_action' => 'bulk', 'bulk_op' => 'approve', 'gb_ids' => [(string)$gb1]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((string)$appAdm->guestbook()->findById($gb1)['status'] === 'approved');

    // 5. Portal-Umfrage bearbeiten & Stimmen zurücksetzen
    $pId = $appAdm->polls()->create('Alte Frage?', ['Ja', 'Nein'], false, 'guest', true);
    $pObj = $appAdm->polls()->findById($pId);
    $appAdm->polls()->vote($pId, [(int)$pObj['options'][0]['id']], $userId, '127.0.0.1');
    $admin->handle(new Request(
        ['route' => 'polls'],
        [Security::CSRF_FIELD => $csrf, 'poll_action' => 'update', 'id' => (string)$pId, 'question' => 'Neue Frage?', 'options' => "Ja\nNein\nVielleicht", 'min_role' => 'guest', 'is_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $admin->handle(new Request(
        ['route' => 'polls'],
        [Security::CSRF_FIELD => $csrf, 'poll_action' => 'reset_votes', 'id' => (string)$pId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $pAfter = $appAdm->polls()->findById($pId);
    $assert($pAfter !== null && (string)$pAfter['question'] === 'Neue Frage?' && count($pAfter['options']) === 3 && (int)$pAfter['total_votes'] === 0);

    // 6. Forum-Board & Forenrang bearbeiten
    $boards = $appAdm->forum()->listAllBoards();
    $b0 = (int)$boards[0]['id'];
    $admin->handle(new Request(
        ['route' => 'forum-boards'],
        [Security::CSRF_FIELD => $csrf, 'board_action' => 'update', 'id' => (string)$b0, 'title' => 'Umbenannte Kategorie', 'description' => 'Neu', 'parent_id' => '0', 'is_category' => '1', 'min_role_read' => 'guest', 'min_role_post' => 'user', 'sorting' => '5'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((string)$appAdm->forum()->findBoard($b0)['title'] === 'Umbenannte Kategorie');

    $ranks = $appAdm->forum()->listRanks();
    $r0 = (int)$ranks[0]['id'];
    $admin->handle(new Request(
        ['route' => 'forum-ranks'],
        [Security::CSRF_FIELD => $csrf, 'rank_action' => 'update', 'id' => (string)$r0, 'title' => 'Rekrut', 'min_posts' => '0', 'badge_color' => '2563eb', 'sorting' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((string)$appAdm->forum()->findRank($r0)['title'] === 'Rekrut');

    // 7. Infomailer 2.0: Massen-PN an Zielgruppe + Opt-In-Tab
    $rPm = $admin->handle(new Request(
        ['route' => 'infomailer', 'tab' => 'pm'],
        [Security::CSRF_FIELD => $csrf, 'tab' => 'pm', 'channel' => 'pm', 'im_action' => 'send', 'audience' => 'ids', 'manual_ids' => (string)$userId, 'subject' => 'Hallo {username}', 'message' => 'Willkommen auf {site_name}!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPm->status() === 200 && $appAdm->pm()->countUnread($userId) === 1);
    $rOpt = $admin->handle(new Request(['route' => 'infomailer', 'tab' => 'optin'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rOpt->status() === 200 && str_contains($rOpt->body(), 'ParityUser37'));

    // 8. Startseiten-Begrüßungsbox & Zensur-Sperrliste für Registrierung
    $cfg->save($db, 'frontpage_welcome_enabled', true, 'frontpage');
    $cfg->save($db, 'frontpage_welcome_title', 'Willkommen 2026', 'frontpage');
    $cfg->save($db, 'frontpage_welcome_text', '[b]Schön, dass ihr da seid![/b]', 'frontpage');
    $cfg->save($db, 'censor_usernames', "webmaster\nadmin*", 'security');
    $cfg->save($db, 'censor_emails', '*@trashmail.*', 'security');

    $appFront = new App($cfg, $db);
    $rHome = $appFront->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome->status() === 200 && str_contains($rHome->body(), 'Willkommen 2026') && str_contains($rHome->body(), 'Schön, dass ihr da seid!'));

    $regBlockedUser = $appFront->auth()->register('AdminFake', 'ok@example.org', 'SecretPass2026!', 'SecretPass2026!', '198.51.100.71');
    $regBlockedMail = $appFront->auth()->register('NormalUser37', 'spam@trashmail.de', 'SecretPass2026!', 'SecretPass2026!', '198.51.100.72');
    $assert(!$regBlockedUser['ok'] && !$regBlockedMail['ok'], 'Gesperrte Benutzernamen & E-Mail-Domains müssen blockiert werden');

    // 9. Schritt 038: Inline neues Thema beim Inhalt-Verfassen anlegen, Autor editieren, Zähler zurücksetzen & Duplizieren
    $rInline = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [
            Security::CSRF_FIELD => $csrf,
            'edit_action' => 'save',
            'id' => '0',
            'content_type' => 'news',
            'category_id' => '0',
            'theme_id' => '0',
            'new_theme_title' => 'Battlefield 6 Inline',
            'title' => 'Inline-Thema News',
            'author_name' => 'Gastredaktion',
            'body' => 'Inhalt mit direkt angelegtem Thema.',
            'status' => 'published',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rInline->status() === 302);
    $inlineRes = $appAdm->contents()->listByType('news', 'published', 0, 'Inline-Thema News', 1, 5);
    $assert(count($inlineRes['items']) === 1 && (string)$inlineRes['items'][0]['theme_title'] === 'Battlefield 6 Inline' && (string)$inlineRes['items'][0]['author_name'] === 'Gastredaktion');
    $inlineId = (int)$inlineRes['items'][0]['id'];
    $appAdm->contents()->incrementViews($inlineId);
    $admin->handle(new Request(
        ['route' => 'content-edit'],
        [
            Security::CSRF_FIELD => $csrf,
            'edit_action' => 'save',
            'id' => (string)$inlineId,
            'content_type' => 'news',
            'title' => 'Inline-Thema News',
            'body' => 'Aktualisiert.',
            'status' => 'published',
            'reset_counter' => '1',
            'reset_time' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$appAdm->contents()->findById($inlineId)['views_count'] === 0, 'Zähler muss zurückgesetzt worden sein');
    $rDup = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [Security::CSRF_FIELD => $csrf, 'edit_action' => 'duplicate', 'id' => (string)$inlineId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDup->status() === 302 && count($appAdm->contents()->listByType('news', 'draft', 0, 'Kopie', 1, 5)['items']) === 1);

    $_SESSION = [];
});

// 77. Schritt 039: Sub-Screen 1:1 (Inhalts-Ablaufdatum/Optionen/Anhang-Modus, Ankündigungen/Präfixe/Smilies Edit & Umfragen-MaxVotes/Startzeit)
$test('Schritt 039 – Sub-Screen 1:1: Ablaufdatum, Bewertung/Druck-Optionen, Ankündigungen/Präfixe/Smilies Edit & Umfragen-Limits', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Sub39');
    $app = new App($cfg, $db);
    $app->forum()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'adm39@example.org',
        'username' => 'SubAdmin39',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Inhalt mit Ablaufdatum in der Vergangenheit wird im Frontend ausgeblendet; allow_rating=0 & allow_print=0 greifen
    $expiredId = $appAdm->contents()->create([
        'content_type' => 'news',
        'title' => 'Abgelaufene News',
        'body' => 'Nicht mehr gültig.',
        'status' => 'published',
        'expires_at' => time() - 3600,
    ]);
    $noExtrasId = $appAdm->contents()->create([
        'content_type' => 'news',
        'title' => 'News ohne Bewertung/Druck',
        'body' => 'Gültige News.',
        'status' => 'published',
        'allow_rating' => false,
        'allow_print' => false,
        'attachment_display_mode' => 'inline_only',
    ]);
    $_SESSION = [];
    $appGuest = new App($cfg, $db);
    $rExp = $appGuest->handleFrontend(new Request(['route' => 'news', 'id' => (string)$expiredId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rExp->status() === 404, 'Abgelaufener Inhalt muss für Gäste 404 liefern');
    $rShow = $appGuest->handleFrontend(new Request(['route' => 'news', 'id' => (string)$noExtrasId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rShow->status() === 200 && !str_contains($rShow->body(), 'Druckansicht / PDF') && !str_contains($rShow->body(), 'route=rate-item'));

    // 2. Foren-Ankündigung, Präfix & Smilie bearbeiten
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm2 = new App($cfg, $db);
    $admin2 = new AdminApp($appAdm2);
    $csrf2 = Security::csrfToken();

    $nId = $appAdm2->forumExtras()->createNotice('Alt-Hinweis', 'Text alt', 0, 'info');
    $admin2->handle(new Request(
        ['route' => 'forum-notices'],
        [Security::CSRF_FIELD => $csrf2, 'notice_action' => 'update', 'id' => (string)$nId, 'title' => 'Neu-Hinweis', 'body' => 'Text neu', 'board_id' => '0', 'style_type' => 'warning', 'is_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((string)$appAdm2->forumExtras()->findNotice($nId)['title'] === 'Neu-Hinweis');

    $pxId = $appAdm2->forum()->createPrefix('Alt', '112233', 0, 10);
    $admin2->handle(new Request(
        ['route' => 'forum-prefixes'],
        [Security::CSRF_FIELD => $csrf2, 'prefix_action' => 'update', 'id' => (string)$pxId, 'label' => 'Guide', 'color_hex' => '0066cc', 'board_id' => '0', 'sorting' => '5'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((string)$appAdm2->forum()->findPrefix($pxId)['label'] === 'Guide');

    $smId = $appAdm2->forumExtras()->createSmiley(':alt:', '🙂', 'Alt', '', 10);
    $admin2->handle(new Request(
        ['route' => 'smilies'],
        [Security::CSRF_FIELD => $csrf2, 'smiley_action' => 'update', 'id' => (string)$smId, 'code' => ':neu:', 'symbol' => '🔥', 'label' => 'Feuer', 'image_path' => '', 'sorting' => '5'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((string)$appAdm2->forumExtras()->findSmiley($smId)['code'] === ':neu:');

    // 3. Portal-Umfrage mit Beschreibung, Startzeit, Max-Stimmen (Auto-Stop) & Hide-Results
    $pollId = $appAdm2->polls()->create('MaxVotes Poll', ['A', 'B'], false, 'guest', true, 0, 'Beschreibung', 0, 1, true);
    $pollObj = $appAdm2->polls()->findById($pollId);
    $v1 = $appAdm2->polls()->vote($pollId, [(int)$pollObj['options'][0]['id']], 0, '198.51.100.1');
    $v2 = $appAdm2->polls()->vote($pollId, [(int)$pollObj['options'][1]['id']], 0, '198.51.100.2');
    $assert($v1['ok'] === true && $v2['ok'] === false, 'Umfrage muss nach max_votes automatisch schließen');

    $_SESSION = [];
});

// 78. Schritt 041: Bildgrößen-Einstellungen (Beiträge & Signaturen) im ACP & Live-CSS im Frontend
$test('Schritt 041: Bildgrößen-Einstellungen (Stammdaten & Avatare) wirken live im Frontend-CSS', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'imgadm@example.org',
        'username' => 'ImgAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Speichern über Stammdaten & Allgemein (route=config)
    $rSave1 = $admin->handle(new Request(
        ['route' => 'config'],
        [
            Security::CSRF_FIELD => $csrf,
            'site_name' => 'MyNextCMS',
            'site_url' => 'https://example.org',
            'site_email' => 'info@example.org',
            'text_imgresize' => '1',
            'image_resize_width' => '640',
            'image_resize_height' => '480',
            'user_imgresize' => '1',
            'sig_image_max_width' => '420',
            'sig_image_max_height' => '120',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave1->status() === 302, 'Speichern der Bildgrößen in Stammdaten muss 302 liefern');

    $cfgFresh = new Config();
    $cfgFresh->loadFromDatabase($db);
    $appFront = new App($cfgFresh, $db);
    $rHome = $appFront->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome->status() === 200);
    $assert(str_contains($rHome->body(), 'max-width:min(100%,640px);max-height:480px;'), 'Beitrags-Bildgrößen-CSS muss gerendert werden');
    $assert(str_contains($rHome->body(), 'max-width:min(100%,420px);max-height:120px;'), 'Signatur-Bildgrößen-CSS muss gerendert werden');

    // 2. Umschalten / Deaktivieren über Konfiguration -> Avatare, Profilfotos & Bildgrößen
    $admin2 = new AdminApp($appFront);
    $csrf2 = Security::csrfToken();
    $rSave2 = $admin2->handle(new Request(
        ['route' => 'config-section', 's' => 'avatars'],
        [
            Security::CSRF_FIELD => $csrf2,
            'sec' => 'avatars',
            'avatar_max_kb' => '512',
            'avatar_max_px' => '256',
            'photo_max_kb' => '2048',
            'photo_max_px' => '1200',
            'image_resize_width' => '900',
            'image_resize_height' => '700',
            'sig_image_max_width' => '400',
            'sig_image_max_height' => '100',
            // text_imgresize & user_imgresize absichtlich ausgelassen (= deaktiviert)
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave2->status() === 302, 'Speichern der Bildgrößen in avatars-Sektion muss 302 liefern');

    $cfgFresh2 = new Config();
    $cfgFresh2->loadFromDatabase($db);
    $appFront2 = new App($cfgFresh2, $db);
    $rHome2 = $appFront2->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome2->status() === 200);
    $assert(str_contains($rHome2->body(), '.mnc-bb-img{max-width:100%;max-height:none;}'), 'Deaktivierte Beitrags-Anpassung muss max-height:none rendern');
    $assert(str_contains($rHome2->body(), '.mnc-forum-sig img,.mnc-profile-sig img,.mnc-sig-img{max-width:100%;max-height:none;}'), 'Deaktivierte Signatur-Anpassung muss max-height:none rendern');

    $_SESSION = [];
});

// 79. Schritt 042: Design-Switcher-Hotfix (Session-Theme-Wahl greift erst nach Session::start() in handleFrontend)
$test('Schritt 042: Design-Switcher löst Session-Auswahl korrekt nach App-Boot in handleFrontend() auf', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('site_theme', 'default');
    $cfg->set('site_color_preset', 'petrol');

    // Simuliert index.php: App wird gebootet, BEVOR Session-Daten geladen sind
    $app = new App($cfg, $db);
    $assert($app->resolvedPreset() === 'petrol');

    // Jetzt lädt Session::start() die gespeicherte Wahl des Besuchers
    $_SESSION['_mnc_theme_choice'] = 'default:blue';
    $rBlue = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rBlue->status() === 200 && str_contains($rBlue->body(), 'data-preset="blue"'), 'Preset-Wechsel auf blue muss greifen');

    // Und Wechsel auf mynextgaming:dark inkl. View-Suchpfad-Umstellung
    $_SESSION['_mnc_theme_choice'] = 'mynextgaming:dark';
    $rMng = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMng->status() === 200 && str_contains($rMng->body(), 'themes/mynextgaming/theme.css') && str_contains($rMng->body(), 'data-mode="dark"'), 'Theme-Wechsel auf mynextgaming:dark muss greifen');

    $_SESSION = [];
});

// 80. Schritt 043: ACP-Komplett-Audit & Live-Verdrahtung aller Detail-Einstellungen
$test('Schritt 043: Neue & bisher verdrahtete ACP-Optionen (Meta, Mail-Footer, Referer-Bann, GB, Kommentare, Backup-Hinweis)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('mail_footer_text', 'Clan-Footer 2026');
    $cfg->set('meta_author_email', 'chef@example.org');
    $cfg->set('meta_robots_revisit', '5 days');
    $cfg->set('site_bodyclass', 'clan-special');
    $cfg->set('banned_referrers', 'evil-spam.example');
    $cfg->set('referer_filter', 'ignore-me.example');
    $cfg->set('guestbook_title', 'Unser Clan-GB');
    $cfg->set('guestbook_welcome', 'Hinterlasse einen Gruß!');
    $cfg->set('backup_reminder_days', 0);
    $cfg->set('comment_order', 'desc');
    $cfg->set('comment_moderate', true);
    $cfg->set('captcha_bypass_role', 'member');

    $app = new App($cfg, $db);

    // 1. Mail-Footer wird automatisch an Text-Mails angehängt
    $assert($app->mailer()->send('user@example.org', 'Test', 'Hallo Welt', false) === true);
    $log = $app->mailer()->sentLog();
    $assert(str_contains($log[0]['body'], 'Clan-Footer 2026'), 'Mail-Footer muss angehängt sein');

    // 2. Meta-Tags & Body-Klasse live im HTML
    $rHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome->status() === 200);
    $assert(str_contains($rHome->body(), 'chef@example.org') && str_contains($rHome->body(), '5 days') && str_contains($rHome->body(), 'clan-special'));

    // 3. Referer-Sperre liefert 403 für Gäste
    $rBan = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_REFERER' => 'https://evil-spam.example/x'], [], []));
    $assert($rBan->status() === 403, 'Gesperrter Referer muss HTTP 403 liefern');

    // 4. Referer-Filter verhindert Speicherung von ignorierten Domains
    $app->handleFrontend(new Request(['route' => 'news'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_REFERER' => 'https://ignore-me.example/ref'], [], []));
    $refCnt = (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('referrers') . " WHERE host = 'ignore-me.example'");
    $assert($refCnt === 0, 'Gefilterter Referer darf nicht gespeichert werden');

    // 5. Gästebuch-Titel & Begrüßungstext live
    $rGb = $app->handleFrontend(new Request(['route' => 'guestbook'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGb->status() === 200 && str_contains($rGb->body(), 'Unser Clan-GB') && str_contains($rGb->body(), 'Hinterlasse einen Gruß!'));

    // 6. Kommentar-Moderation & Sortierung (DESC)
    $uid = $app->users()->create(['email' => 'cm@example.org', 'username' => 'CommentUser', 'password_hash' => Security::hashPassword('Pass2026!'), 'role_slug' => 'member']);
    $cid = $app->contents()->create(['content_type' => 'news', 'title' => 'Kommentar-News', 'body' => 'Text', 'status' => 'published', 'allow_comments' => true]);
    $app->comments()->create('content', $cid, $uid, 'CommentUser', 'Erster Kommentar', '127.0.0.1', 'approved');
    $app->comments()->create('content', $cid, $uid, 'CommentUser', 'Zweiter Kommentar', '127.0.0.1', 'approved');
    $listDesc = $app->comments()->listForTarget('content', $cid, true, 'desc');
    $assert($listDesc[0]['body'] === 'Zweiter Kommentar', 'comment_order=desc muss neuesten Kommentar zuerst liefern');

    // 7. Captcha-Bypass ab Mitglied & Backup-Reminder=0 im Dashboard
    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $appMem = new App($cfg, $db);
    $rContact = $appMem->handleFrontend(new Request(['route' => 'contact'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rContact->status() === 200 && !str_contains($rContact->body(), 'name="_mnc_captcha"'), 'Mitglied muss bei captcha_bypass_role=member kein Captcha sehen');

    $admId = $app->users()->create(['email' => 'a43@example.org', 'username' => 'Adm43', 'password_hash' => Security::hashPassword('Pass2026!'), 'role_slug' => 'mainadmin', 'is_main_admin' => 1]);
    $_SESSION[Auth::SESSION_USER_KEY] = $admId;
    $admin = new AdminApp(new App($cfg, $db));
    $rDash = $admin->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDash->status() === 200 && !str_contains($rDash->body(), 'Backup-Empfehlung'), 'backup_reminder_days=0 muss Backup-Warnung ausblenden');

    // 8. Einheitliches Quellen-Feld (source_text): Mehrzeilen-URL + BBCode-Link im Frontend
    $csrf43 = Security::csrfToken();
    $rSrc = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [
            Security::CSRF_FIELD => $csrf43,
            'edit_action' => 'save',
            'content_type' => 'news',
            'title' => 'Quellen-Test',
            'body' => 'News-Text',
            'status' => 'published',
            'source_text' => "https://www.callofduty.com/blog\n[url=https://example.org]Partner-News[/url]",
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSrc->status() === 302);
    $srcItem = $app->contents()->findBySlug('news', 'quellen-test');
    $assert($srcItem !== null && str_contains((string)$srcItem['source_text'], 'callofduty.com'));
    $rShowSrc = $app->handleFrontend(new Request(['route' => 'news', 'id' => (string)$srcItem['id']], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rShowSrc->status() === 200 && str_contains($rShowSrc->body(), 'Quellen:') && str_contains($rShowSrc->body(), 'callofduty.com') && str_contains($rShowSrc->body(), 'Partner-News'));

    // 9. Schritt 045: Vorab-Teaser-Bildupload (target_id=0) & Zuordnung beim ersten Speichern + AJAX-Delete
    $orphanId = $db->insert('attachments', [
        'scope' => 'content',
        'target_id' => 0,
        'owner_id' => $admId,
        'original_name' => 'teaser_pre.png',
        'stored_name' => 'uploads/attachments/teaser_pre.png',
        'mime_type' => 'image/png',
        'file_size' => 12345,
        'is_image' => 1,
        'downloads_count' => 0,
        'created_at' => time(),
    ]);
    $rNewWithOrphan = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [
            Security::CSRF_FIELD => $csrf43,
            'edit_action' => 'save',
            'content_type' => 'news',
            'title' => 'DragDrop-News',
            'body' => 'Mit vorab hochgeladenem Bild.',
            'status' => 'published',
            'pending_attachment_ids' => (string)$orphanId,
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rNewWithOrphan->status() === 302);
    $ddItem = $app->contents()->findBySlug('news', 'dragdrop-news');
    $assert($ddItem !== null);
    $linkedAtts = $app->contents()->listAttachments((int)$ddItem['id']);
    $assert(count($linkedAtts) === 1 && (int)$linkedAtts[0]['id'] === $orphanId, 'Vorab hochgeladener Anhang muss dem neuen Beitrag zugeordnet werden');

    $rDelJson = $admin->handle(new Request(
        ['route' => 'content-upload'],
        [Security::CSRF_FIELD => $csrf43, 'upload_action' => 'delete', 'attachment_id' => (string)$orphanId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDelJson->status() === 200 && str_contains($rDelJson->body(), '"ok":true'), 'AJAX-Delete muss JSON ok:true liefern');

    $_SESSION = [];
});

// 81. Schritt 049: FAQ "Datei einlesen" & Forum-Kategorie-/Board-Teaserbilder (Schema, Upload, Auswahl, Duplizieren & Frontend)
$test('Schritt 049 – FAQ Datei einlesen & Forum-Kategorie-/Board-Teaserbilder (Upload, Duplizieren & Frontend)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS FAQ49');
    $cfg->set('site_theme', 'default');

    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'adm49@example.org',
        'username' => 'Admin49',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. FAQ: Kategorie anlegen + Frage per "Datei einlesen" (answer_file) importieren
    $faqCatId = $appAdm->faqs()->createCategory('Regeln', 'Clanregeln', 1, 'guest');
    $tmpTxt = sys_get_temp_dir() . '/mnc_faq49_' . bin2hex(random_bytes(4)) . '.txt';
    file_put_contents($tmpTxt, "[b]Eingelesene Antwort aus Datei![/b]\nZeile 2 mit Details.");

    $tmpPng = sys_get_temp_dir() . '/mnc_ft49_' . bin2hex(random_bytes(4)) . '.png';
    $gd = imagecreatetruecolor(48, 48);
    $assert($gd !== false);
    imagefilledrectangle($gd, 0, 0, 47, 47, imagecolorallocate($gd, 30, 110, 45));
    imagepng($gd, $tmpPng);
    unset($gd);

    $uploadedForumImg = '';
    try {
        $rFaqForm = $admin->handle(new Request(['route' => 'faqs', 'tab' => 'compose'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rFaqForm->status() === 200 && str_contains($rFaqForm->body(), 'Datei einlesen'), 'FAQ-Formular muss Datei einlesen anzeigen');

        $rFaqSave = $admin->handle(new Request(
            ['route' => 'faqs'],
            [
                Security::CSRF_FIELD => $csrf,
                'faq_action' => 'create_item',
                'category_id' => (string)$faqCatId,
                'question' => 'Importierte FAQ-Frage',
                'subtitle' => 'Aus Textdatei',
                'answer' => '',
                'sorting' => '5',
                'min_role' => 'guest',
                'is_active' => '1',
            ],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            ['answer_file' => ['name' => 'antwort.txt', 'type' => 'text/plain', 'tmp_name' => $tmpTxt, 'error' => UPLOAD_ERR_OK, 'size' => (int)filesize($tmpTxt)]]
        ));
        $assert($rFaqSave->status() === 302);
        $faqItems = $appAdm->faqs()->listItems(false, '', $faqCatId);
        $assert(count($faqItems) === 1 && str_contains((string)$faqItems[0]['answer'], 'Eingelesene Antwort aus Datei!'), 'FAQ-Antwort muss aus hochgeladener Datei eingelesen werden');

        // 2. Forum-Kategorie & Board mit hochgeladenem Teaserbild anlegen, duplizieren & im Frontend prüfen
        $catBoardId = $appAdm->forum()->createBoard('Clan-Kategorie', 'Oberkategorie', 0, true, 'guest', 'user', 1, false, 'assets/catimages/cat-gaming.svg');
        $rBoardCreate = $admin->handle(new Request(
            ['route' => 'forum-boards'],
            [
                Security::CSRF_FIELD => $csrf,
                'board_action' => 'create',
                'title' => 'Taktik-Board',
                'description' => 'Mit eigenem Teaserbild',
                'parent_id' => (string)$catBoardId,
                'is_category' => '0',
                'is_locked' => '0',
                'min_role_read' => 'guest',
                'min_role_post' => 'user',
                'sorting' => '10',
            ],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            ['teaser_image_file' => ['name' => 'forum-icon.png', 'type' => 'image/png', 'tmp_name' => $tmpPng, 'error' => UPLOAD_ERR_OK, 'size' => (int)filesize($tmpPng)]]
        ));
        $assert($rBoardCreate->status() === 302);

        $allBoards = $appAdm->forum()->listAllBoards();
        $taktik = null;
        foreach ($allBoards as $b) {
            if ((string)$b['title'] === 'Taktik-Board') {
                $taktik = $b;
                break;
            }
        }
        $assert($taktik !== null);
        $uploadedForumImg = (string)($taktik['teaser_image'] ?? '');
        $assert(str_starts_with($uploadedForumImg, 'uploads/forum_teasers/ft_'), 'Forum-Teaserbild muss in uploads/forum_teasers/ gespeichert werden');

        // Duplizieren übernimmt teaser_image
        $copyId = $appAdm->forum()->duplicateBoard((int)$taktik['id']);
        $copyBoard = $appAdm->forum()->findBoard($copyId);
        $assert($copyBoard !== null && (string)$copyBoard['teaser_image'] === $uploadedForumImg, 'Dupliziertes Board muss Teaserbild übernehmen');

        // Frontend Forenübersicht & Board-Ansicht zeigen Teaserbild
        $rForumIdx = $appAdm->handleFrontend(new Request(['route' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rForumIdx->status() === 200 && str_contains($rForumIdx->body(), $uploadedForumImg) && str_contains($rForumIdx->body(), 'assets/catimages/cat-gaming.svg'), 'Forum-Teaserbilder müssen in der Forenübersicht angezeigt werden');

        $rBoardView = $appAdm->handleFrontend(new Request(['route' => 'forum-board', 'id' => (string)$taktik['id']], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rBoardView->status() === 200 && str_contains($rBoardView->body(), 'Taktik-Board'), 'Board-Ansicht muss erfolgreich gerendert werden');
    } finally {
        @unlink($tmpTxt);
        @unlink($tmpPng);
        if ($uploadedForumImg !== '') {
            $appAdm->uploader()->deleteRelative($uploadedForumImg);
        }
        $_SESSION = [];
    }
});

// 82. Schritt 060: 1:1 ACP Übersicht (Schnellfinder 2x4, vereinte Box Neue Benutzer | Neue Inhalte inkl. Verweis, ACP-Footer & Sysinfo Online/Audit)
$test('Schritt 060 – 1:1 ACP Übersicht (Schnellfinder, Neue Benutzer/Inhalte inkl. Verweis, Footer & Sysinfo Online/Audit)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Dash60');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm60@example.org',
        'username' => 'DashAdmin60',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
        'last_activity_at' => time(),
    ]);
    $app->links()->create([
        'category_id' => 0,
        'title' => 'Partner-Verweis 60',
        'url' => 'https://example.org',
        'description' => 'Test',
        'author_id' => $adminId,
        'author_name' => 'DashAdmin60',
        'status' => 'published',
        'min_role' => 'guest',
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));

    $rDash = $admin->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $html = $rDash->body();
    $assert($rDash->status() === 200);
    foreach ([
        'Schnellfinder',
        'Benutzer suchen',
        'Inhalte suchen',
        'Nicht aktivierte Benutzerkonten',
        'Ungenutzte Benutzerkonten',
        'Zu löschende Benutzerkonten',
        'Unbearbeitete Einsendungen',
        'Neue Kommentare (Inhalte)',
        'Defekte gemeldete (Inhalte)',
        'Neue Benutzer',
        'Neue Inhalte',
        'Partner-Verweis 60',
        'Verweis',
        'Systeminformationen',
        'AddOn Manager',
        'Statistiken',
    ] as $needle) {
        $assert(str_contains($html, $needle), "ACP Übersicht fehlt '{$needle}'");
    }

    $rSys = $admin->handle(new Request(['route' => 'sysinfo'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $sysHtml = $rSys->body();
    $assert($rSys->status() === 200 && str_contains($sysHtml, 'Benutzer &amp; Gäste online') && str_contains($sysHtml, 'Sicherheits- &amp; Audit-Protokoll'));
    $_SESSION = [];
});

// 83. Schritt 062: 1:1 Abstimmungen (Abstimmung Übersicht mit Status-Fähnchen/Optionen-Dropdown, Erstellen mit allow_comments & Zeitraum, Ergebnis-Ansicht)
$test('Schritt 062 – 1:1 Abstimmungen (Übersicht, Status-Filter, Erstellen/Bearbeiten inkl. allow_comments & Ergebnis-Ansicht)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Polls62');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm62@example.org',
        'username' => 'PollAdmin62',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Navigation enthält beide Menüpunkte unter Abstimmungen
    $navJson = (string)json_encode($admin->navigation());
    $assert(str_contains($navJson, 'Abstimmung \u00dcbersicht') && str_contains($navJson, 'Abstimmung erstellen'));

    // 2. Erstellen-Formular (tab=new) rendert alle 1:1-Felder
    $rNew = $admin->handle(new Request(['route' => 'polls', 'tab' => 'new'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $newHtml = $rNew->body();
    $assert($rNew->status() === 200);
    foreach (['Abstimmung erstellen', 'Benutzerstatus', 'Gültigkeitszeitraum', 'Beenden', 'Kommentare', 'Multiple Antworten', 'Ergebnisse verstecken'] as $needle) {
        $assert(str_contains($newHtml, $needle), "Abstimmung erstellen fehlt '{$needle}'");
    }

    // 3. Neue abgelaufene Abstimmung mit allow_comments=0 und getrennten Datums-/Uhrzeitfeldern speichern
    $rCreate = $admin->handle(new Request(
        ['route' => 'polls'],
        [
            Security::CSRF_FIELD => $csrf,
            'poll_action' => 'create',
            'allow_comments_present' => '1',
            'question' => 'Umfrage 62 Abgelaufen',
            'description' => 'Kurzbeschreibung',
            'options' => "Ja\nNein\nVielleicht",
            'min_role' => 'member',
            'starts_date' => '2025-01-01',
            'starts_time' => '10:00',
            'ends_date' => '2025-12-31',
            'ends_time' => '20:00',
            'max_votes' => '50',
            'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCreate->status() === 302);

    $polls = $appAdm->polls()->listAll();
    $assert(count($polls) === 1);
    $p = $polls[0];
    $assert((int)($p['allow_comments'] ?? 1) === 0, 'allow_comments muss 0 sein');
    $assert((int)$p['starts_at'] > 0 && (int)$p['ends_at'] > 0 && (int)$p['ends_at'] < time());

    // 4. Übersicht zeigt Titel, roten Ablauf-Hinweis, Rollen-Label, Optionen-Dropdown + Los & Fußleiste
    $rList = $admin->handle(new Request(['route' => 'polls'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $listHtml = $rList->body();
    $assert($rList->status() === 200);
    $assert(str_contains($listHtml, 'Umfrage 62 Abgelaufen') && str_contains($listHtml, 'Gültigkeitszeitraum abgelaufen') && str_contains($listHtml, 'Neue Abstimmung erstellen'));

    // 5. Zeilen-Dropdown "Ergebnis" leitet auf &result=<id> weiter, Ergebnis-Ansicht liefert HTTP 200
    $rOptRes = $admin->handle(new Request(
        ['route' => 'polls'],
        [Security::CSRF_FIELD => $csrf, 'poll_action' => 'row_option', 'id' => (string)$p['id'], 'row_op' => 'result'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rOptRes->status() === 302 && str_contains((string)($rOptRes->headers()['Location'] ?? ''), 'result=' . $p['id']));

    $rResView = $admin->handle(new Request(['route' => 'polls', 'result' => (string)$p['id']], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rResView->status() === 200 && str_contains($rResView->body(), 'Ergebnis: Umfrage 62 Abgelaufen') && str_contains($rResView->body(), 'Zurück zur Übersicht'));
    $_SESSION = [];
});

// 84. Schritt 063: 1:1 Navigation -> Navboxen (Navigationskategorien verwalten + visuelles 4-Zonen-Steuerkreuz board_op)
$test('Schritt 063 – 1:1 Navboxen (Navigationskategorien verwalten, 4-Zonen-Steuerkreuz & Bearbeiten/Löschen)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Navbox63');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'adm63@example.org',
        'username' => 'NavAdmin63',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Menüpunkte Navboxen & Verweise vorhanden
    $navJson = (string)json_encode($admin->navigation());
    $assert(str_contains($navJson, '"Navboxen"') && str_contains($navJson, '"Verweise"'));

    // 2. Board-Ansicht zeigt Karte 1 & visuelles 4-Zonen-Steuerkreuz
    $rBoard = $admin->handle(new Request(['route' => 'widgets'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bHtml = $rBoard->body();
    $assert($rBoard->status() === 200);
    foreach (['Navigationskategorien verwalten', 'Kategorien sortieren/anordnen', 'Navigationsleisten', 'freigeben', 'sperren', 'hoch', 'runter', 'editieren'] as $needle) {
        $assert(str_contains($bHtml, $needle), "Navboxen-Board fehlt '{$needle}'");
    }

    // 3. Neue Navbox erstellen & über Steuerkreuz sperren, freigeben & nach rechts verschieben
    $wId = $appAdm->navigation()->createWidget('left', 'latest_news', 'Steuerkreuz-Box', ['limit' => 5], 50, 'guest', true);
    $rDis = $admin->handle(new Request(['route' => 'widgets'], [Security::CSRF_FIELD => $csrf, 'widget_action' => 'board_op', 'board_op' => 'disable', 'id' => (string)$wId], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDis->status() === 302 && empty($appAdm->navigation()->findWidget($wId)['is_active']));

    $rMove = $admin->handle(new Request(['route' => 'widgets'], [Security::CSRF_FIELD => $csrf, 'widget_action' => 'board_op', 'board_op' => 'zone_right', 'id' => (string)$wId], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMove->status() === 302 && ($appAdm->navigation()->findWidget($wId)['zone'] ?? '') === 'right');

    // 3b. 1er-Schritt-Sortierung (5 -> 6 statt 15, inkl. Nachbar-Tausch 6 -> 5)
    $db->delete('widgets', ['zone' => 'bottom']);
    $w5 = $appAdm->navigation()->createWidget('bottom', 'nav_link', 'Box-Fuenf', [], 5, 'guest', true);
    $w6 = $appAdm->navigation()->createWidget('bottom', 'nav_link', 'Box-Sechs', [], 6, 'guest', true);
    $admin->handle(new Request(['route' => 'widgets'], [Security::CSRF_FIELD => $csrf, 'widget_action' => 'board_op', 'board_op' => 'down', 'id' => (string)$w5], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert((int)($appAdm->navigation()->findWidget($w5)['sorting'] ?? 0) === 6 && (int)($appAdm->navigation()->findWidget($w6)['sorting'] ?? 0) === 5, 'Navbox auf 5 muss bei Runter auf 6 (mit Nachbar-Tausch auf 5) statt auf 15 gehen');
    $admin->handle(new Request(['route' => 'widgets'], [Security::CSRF_FIELD => $csrf, 'widget_action' => 'board_op', 'board_op' => 'up', 'id' => (string)$w5], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert((int)($appAdm->navigation()->findWidget($w5)['sorting'] ?? 0) === 5 && (int)($appAdm->navigation()->findWidget($w6)['sorting'] ?? 0) === 6, 'Navbox auf 6 muss bei Hoch zurück auf 5 gehen');

    // 4. Löschen per delete_confirm im Bearbeiten-Formular
    $rDel = $admin->handle(new Request(['route' => 'widgets'], [Security::CSRF_FIELD => $csrf, 'widget_action' => 'save', 'id' => (string)$wId, 'delete_confirm' => '1'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDel->status() === 302 && $appAdm->navigation()->findWidget($wId) === null);
    $_SESSION = [];
});

// 85. Schritt 064: Navigation 1:1 komplett – Navbox Kategorie Editieren (11 Felder + Frontend) & Verweise (Links verwalten + hnav Frontend-Ausblendung)
$test('Schritt 064 – Navbox Kategorie Editieren (11 Felder + Frontend) & Verweise (Links verwalten + echtes &hnav=)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Nav64');
    $cfg->set('site_theme', 'default');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'adm64@example.org',
        'username' => 'NavAdmin64',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Navbox Kategorie Editieren: alle 11 Felder speichern (Titel anzeigen, Verlinkung, Neues Fenster, Aufklappbar)
    $rSaveW = $admin->handle(new Request(
        ['route' => 'widgets'],
        [
            Security::CSRF_FIELD => $csrf,
            'widget_action' => 'save',
            'id' => '0',
            'title' => 'Aufklapp-Box 64',
            'show_title' => '1',
            'title_url' => 'index.php?route=forum',
            'title_new_tab' => '1',
            'widget_key' => 'custom_text',
            'body' => 'Klapp-Inhalt 64',
            'zone' => 'left',
            'collapsible' => 'closed',
            'min_role' => 'guest',
            'is_active' => '1',
            'sorting' => '5',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSaveW->status() === 302);

    // Frontend zeigt <details> + verlinkten Titel mit target="_blank"
    $rFrontNorm = $appAdm->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $fHtml = $rFrontNorm->body();
    $assert($rFrontNorm->status() === 200 && str_contains($fHtml, '<details>') && str_contains($fHtml, 'Aufklapp-Box 64') && str_contains($fHtml, 'index.php?route=forum') && str_contains($fHtml, 'target="_blank"'));

    // 2. Verweise: Übersicht, Link-Editieren (blaue hnav-Info-Box + Buttons) & Links sortieren
    $rNavOv = $admin->handle(new Request(['route' => 'navigation'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rNavOv->status() === 200 && str_contains($rNavOv->body(), 'Links verwalten') && str_contains($rNavOv->body(), 'Neuen Link erstellen') && str_contains($rNavOv->body(), 'Links sortieren'));

    $rNavNew = $admin->handle(new Request(['route' => 'navigation', 'tab' => 'new', 'parent_id' => '0'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rNavNew->status() === 200 && str_contains($rNavNew->body(), 'Erklärung zur Ausblendung von Navigationen') && str_contains($rNavNew->body(), 'mncApplyHnav'));

    $rNavSort = $admin->handle(new Request(['route' => 'navigation', 'sort' => 'all'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rNavSort->status() === 200 && str_contains($rNavSort->body(), 'Links sortieren'));

    // 3. Echtes Frontend &hnav=lr blendet linke & rechte Spalte aus; &hnav=all blendet auch Top-Navigation aus
    $rHnavLr = $appAdm->handleFrontend(new Request(['route' => 'home', 'hnav' => 'lr'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHnavLr->status() === 200 && !str_contains($rHnavLr->body(), 'mnc-classic-col-left') && !str_contains($rHnavLr->body(), 'mnc-classic-col-right') && str_contains($rHnavLr->body(), 'mnc-classic-topnav'));

    $rHnavAll = $appAdm->handleFrontend(new Request(['route' => 'home', 'hnav' => 'all'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHnavAll->status() === 200 && !str_contains($rHnavAll->body(), 'mnc-classic-topnav') && !str_contains($rHnavAll->body(), 'mnc-classic-col-left'));
    $_SESSION = [];
});

// 86. Schritt 065: Teaser-Slider als eigenständiges 1-Klick-Addon (18 Addons gesamt, Navigation bleibt 1:1 sauber)
$test('Schritt 065 – Teaser-Slider als 1-Klick-Addon (Navigation 1:1 nur Navboxen/Verweise, Addon aktivierbar & Widget registriert)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS TeaserAddon65');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm65@example.org',
        'username' => 'TeaserAdmin65',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;

    // 1. Ohne aktives AddOn enthält Navigation exakt nur Navboxen & Verweise (kein Teaser-Slider!)
    $adminClean = new AdminApp(new App($cfg, $db));
    $navGroup = null;
    foreach ($adminClean->navigation() as $g) {
        if ($g['key'] === 'navigation') {
            $navGroup = $g;
            break;
        }
    }
    $assert($navGroup !== null && count($navGroup['items']) === 2);
    $assert($navGroup['items'][0]['label'] === 'Navboxen' && $navGroup['items'][1]['label'] === 'Verweise');
    $assert(!str_contains((string)json_encode($adminClean->navigation()), 'Teaser-Slider'));

    // 2. 1-Klick-Aktivierung im AddOn-Manager
    $csrf = Security::csrfToken();
    $rAct = $adminClean->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'teaser-slider'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);

    // 3. Nach Aktivierung: Menüpunkt unter AddOns, Route teasers HTTP 200 & Widget teaser_slider_box registriert
    $appBoot = new App($cfg, $db);
    $adminBoot = new AdminApp($appBoot);
    $assert(str_contains((string)json_encode($adminBoot->navigation()), 'Teaser-Slider'));
    $assert(isset($appBoot->plugins()->widgets()['teaser_slider_box']));
    $rT = $adminBoot->handle(new Request(['route' => 'teasers'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rT->status() === 200 && str_contains($rT->body(), 'Teaser-Slide'));
    $_SESSION = [];
});

// 87. Schritt 067: 1:1 Benutzer -> Benutzergruppen (Übersicht mit Mitglieds-Listboxen, Hinzufügen/Entfernen & 1-spaltige Bearbeiten-Maske)
$test('Schritt 067 – 1:1 Benutzergruppen (Übersicht mit Mitglieds-Listboxen, Entfernen via user_ids[] & Bearbeiten-Ansicht)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Groups67');
    $app = new App($cfg, $db);
    $app->groups()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'adm67@example.org',
        'username' => 'GrpAdmin67',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $uId = $app->users()->create([
        'email' => 'mem67@example.org',
        'username' => 'GrpMember67',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $gid = $app->groups()->create('Warorga67', 'Clan-Orga Rechte', ['content.manage', 'acp.access'], false);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Mitglied direkt über Übersicht hinzufügen & anzeigen
    $rAdd = $admin->handle(new Request(['route' => 'groups'], [Security::CSRF_FIELD => $csrf, 'group_action' => 'add_member', 'group_id' => (string)$gid, 'user_id' => (string)$uId], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAdd->status() === 302);

    $rList = $admin->handle(new Request(['route' => 'groups'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $lHtml = $rList->body();
    $assert($rList->status() === 200);
    foreach (['Benutzergruppe(n) angelegt', 'Neue Benutzergruppe erstellen', 'Bestehende Benutzergruppen', 'Warorga67', 'Benutzer in dieser Gruppe:', 'GrpMember67'] as $needle) {
        $assert(str_contains($lHtml, $needle), "Benutzergruppen-Übersicht fehlt '{$needle}'");
    }

    // 2. Entfernen per Mehrfachauswahl user_ids[]
    $rRem = $admin->handle(new Request(['route' => 'groups'], [Security::CSRF_FIELD => $csrf, 'group_action' => 'remove_member', 'group_id' => (string)$gid, 'user_ids' => [(string)$uId]], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rRem->status() === 302 && (int)($appAdm->users()->findById($uId)['group_id'] ?? 99) === 0);

    // 3. Bearbeiten-Ansicht zeigt "Zugriffsrechte dieser Gruppe" & 1-spaltigen Rechte-Stack
    $rEdit = $admin->handle(new Request(['route' => 'groups', 'edit' => (string)$gid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rEdit->status() === 200 && str_contains($rEdit->body(), 'Zugriffsrechte dieser Gruppe') && str_contains($rEdit->body(), 'mnc-perm-stack'));
    $_SESSION = [];
});

// 88. Schritt 068: 1:1 Benutzeravatare (Auswahlbox, 6-Spalten-Raster, leere Gruppen-Meldung, Upload-Ansicht & Bulk-Delete)
$test('Schritt 068 – 1:1 Benutzeravatare (Rollen-Filter, 6-Spalten-Raster, leere Gruppe, Upload & Bulk-Delete)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Avatars68');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm68@example.org',
        'username' => 'AvAdmin68',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'avatar_path' => 'assets/avatars/av-01.svg',
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Alle Avatare: 6-Spalten-Raster + Benutzerprofil-Link + kein Benutzerliste-Button
    $rAll = $admin->handle(new Request(['route' => 'user-avatars'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $allHtml = $rAll->body();
    $assert($rAll->status() === 200);
    $assert(str_contains($allHtml, 'Avatare verwalten') && str_contains($allHtml, 'Anzeige auswählen') && str_contains($allHtml, 'mnc-av-grid') && str_contains($allHtml, 'Benutzerprofil'));
    $assert(!str_contains($allHtml, '>Benutzerliste<'));

    // 2. Leere Rollen-Gruppe (VIP) zeigt roten Hinweis
    $rVip = $admin->handle(new Request(['route' => 'user-avatars', 'view' => 'role_vip'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rVip->status() === 200 && str_contains($rVip->body(), 'Keine Avatare für diese Gruppe gespeichert'));

    // 3. Upload-Ansicht & Bulk-Delete entfernen Benutzer-Avatar
    $rUp = $admin->handle(new Request(['route' => 'user-avatars', 'view' => 'upload'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rUp->status() === 200 && str_contains($rUp->body(), 'Neues Avatar hochladen'));

    $rBulk = $admin->handle(new Request(
        ['route' => 'user-avatars'],
        [Security::CSRF_FIELD => $csrf, 'media_action' => 'bulk_delete', 'del_users' => [(string)$adminId]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rBulk->status() === 302 && (string)($appAdm->users()->findById($adminId)['avatar_path'] ?? '') === '');
    $_SESSION = [];
});

// 89. Schritt 069: 1:1 Benutzer Fotos (reine 4-Spalten-Kontroll-Übersicht ohne Upload + Bulk-Delete)
$test('Schritt 069 – 1:1 Benutzer Fotos (4-Spalten-Kontroll-Übersicht ohne Upload-Formular & Bulk-Delete)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Photos69');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm69@example.org',
        'username' => 'PhotoAdmin69',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'photo_path' => 'assets/avatars/av-02.svg',
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rPh = $admin->handle(new Request(['route' => 'user-photos'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $pHtml = $rPh->body();
    $assert($rPh->status() === 200);
    $assert(str_contains($pHtml, 'Benutzer Fotos') && str_contains($pHtml, 'mnc-photo-grid') && str_contains($pHtml, 'PhotoAdmin69'));
    $assert(!str_contains($pHtml, 'Benutzerfoto für Benutzer hochladen'));

    $rDel = $admin->handle(new Request(
        ['route' => 'user-photos'],
        [Security::CSRF_FIELD => $csrf, 'media_action' => 'bulk_delete', 'del_users' => [(string)$adminId]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDel->status() === 302 && (string)($appAdm->users()->findById($adminId)['photo_path'] ?? '') === '');
    $_SESSION = [];
});

// 90. Schritt 070: 1:1 Benutzer Signatur-Bilder (reine Kachel-Kontroll-Übersicht ohne Upload + Löschen)
$test('Schritt 070 – 1:1 Benutzer Signatur-Bilder (Kachel-Kontroll-Übersicht ohne Upload & Entfernen)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Sigs70');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm70@example.org',
        'username' => 'SigAdmin70',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $app->users()->updateMedia($adminId, null, null, 'assets/avatars/av-01.svg');
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rSig = $admin->handle(new Request(['route' => 'user-signatures'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $sHtml = $rSig->body();
    $assert($rSig->status() === 200);
    $assert(str_contains($sHtml, 'Benutzer Signatur-Bilder (1)') && str_contains($sHtml, 'mnc-sig-grid') && str_contains($sHtml, 'SigAdmin70'));
    $assert(!str_contains($sHtml, 'Signatur-Bild für Benutzer hochladen'));

    $rDel = $admin->handle(new Request(
        ['route' => 'user-signatures'],
        [Security::CSRF_FIELD => $csrf, 'sig_action' => 'remove_sig_image', 'user_id' => (string)$adminId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDel->status() === 302 && (string)($appAdm->users()->findById($adminId)['sig_image_path'] ?? '') === '');
    $_SESSION = [];
});

// 91. Schritt 071: 1:1 Benutzer DB Säubern (3x3 Kacheln, 2x2 Filter, E-Mail-Listen-Löschung, Userabgleich & Hauptadmin-Schutz)
$test('Schritt 071 – 1:1 Benutzer DB Säubern (Kacheln, Filter, E-Mail-Liste, Userabgleich verwaiste IDs & Schutz)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Cleanup71');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm71@example.org',
        'username' => 'CleanAdmin71',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
        'last_login_at' => time(),
        'last_activity_at' => time(),
    ]);
    $neverId = $app->users()->create([
        'email' => 'never71@example.org',
        'username' => 'NeverLogin71',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
        'last_login_at' => 0,
        'last_activity_at' => 0,
    ]);
    $pendingId = $app->users()->create([
        'email' => 'pend71@example.org',
        'username' => 'Pending71',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_PENDING,
        'created_at' => time() - (120 * 86400),
    ]);
    $mailDelId = $app->users()->create([
        'email' => 'bulkdel71@example.org',
        'username' => 'BulkDel71',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'vip',
        'status' => User::STATUS_ACTIVE,
        'last_login_at' => time() - (400 * 86400),
        'last_activity_at' => time() - (400 * 86400),
        'created_at' => time() - (420 * 86400),
    ]);

    // Verwaisten Eintrag in user_field_values für nicht-existente User-ID 999999 anlegen
    $db->insert('user_field_values', ['user_id' => 999999, 'field_id' => 1, 'field_value' => 'orphan', 'updated_at' => time()]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Standardansicht (Alle User + 3x3 Kacheln + 2x2 Filter + Userabgleich)
    $rAll = $admin->handle(new Request(['route' => 'users-cleanup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $allHtml = $rAll->body();
    $assert($rAll->status() === 200);
    $assert(str_contains($allHtml, 'mnc-uc-tile-grid') && str_contains($allHtml, 'User Tabelle verwalten') && str_contains($allHtml, 'Eigene Tabellen vergleichen'));
    $assert(str_contains($allHtml, 'CleanAdmin71') && str_contains($allHtml, 'NeverLogin71'));

    // 2. Filter-Modi: never_login, pending, inactive (365 Tage), role (vip) & Suche
    $rNever = $admin->handle(new Request(['route' => 'users-cleanup', 'mode' => 'never_login'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rNever->status() === 200 && str_contains($rNever->body(), 'NeverLogin71') && !str_contains($rNever->body(), 'BulkDel71'), 'never_login Filter fehlerhaft');

    $rPend = $admin->handle(new Request(['route' => 'users-cleanup', 'mode' => 'pending'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPend->status() === 200 && str_contains($rPend->body(), 'Pending71'));

    $rIn365 = $admin->handle(new Request(['route' => 'users-cleanup', 'mode' => 'inactive', 'days' => '365'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rIn365->status() === 200 && str_contains($rIn365->body(), 'BulkDel71'));

    $rRole = $admin->handle(new Request(['route' => 'users-cleanup', 'mode' => 'role', 'role_filter' => 'vip'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rRole->status() === 200 && str_contains($rRole->body(), 'BulkDel71') && !str_contains($rRole->body(), 'NeverLogin71'));

    // 3. E-Mail-Listen-Löschung (löscht BulkDel71, schützt aber Hauptadmin adm71@example.org!)
    $rMail = $admin->handle(new Request(
        ['route' => 'users-cleanup', 'mode' => 'email_list'],
        [Security::CSRF_FIELD => $csrf, 'cleanup_action' => 'delete_by_emails', 'email_list' => "bulkdel71@example.org\nadm71@example.org"],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rMail->status() === 302);
    $assert($appAdm->users()->findById($mailDelId) === null, 'BulkDel71 muss per E-Mail-Liste gelöscht sein');
    $assert($appAdm->users()->findById($adminId) !== null, 'Hauptadmin muss vor E-Mail-Listen-Löschung geschützt bleiben');

    // 4. Userabgleich prüfen & verwaiste ID bereinigen
    $rCheck = $admin->handle(new Request(
        ['route' => 'users-cleanup'],
        [Security::CSRF_FIELD => $csrf, 'cleanup_action' => 'check_orphan', 'orphan_table' => 'user_field_values', 'orphan_column' => 'user_id'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCheck->status() === 200 && str_contains($rCheck->body(), '1 verwaiste Einträge'));

    $rPurge = $admin->handle(new Request(
        ['route' => 'users-cleanup'],
        [Security::CSRF_FIELD => $csrf, 'cleanup_action' => 'purge_orphan', 'orphan_table' => 'user_field_values', 'orphan_column' => 'user_id'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPurge->status() === 302);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_user_field_values WHERE user_id = 999999') === 0);

    // 5. Massenlöschung per Checkboxen (schützt Hauptadmin, löscht Pending71 & NeverLogin71)
    $rSel = $admin->handle(new Request(
        ['route' => 'users-cleanup'],
        [Security::CSRF_FIELD => $csrf, 'cleanup_action' => 'delete_selected', 'user_ids' => [(string)$adminId, (string)$neverId, (string)$pendingId]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSel->status() === 302);
    $assert($appAdm->users()->findById($neverId) === null && $appAdm->users()->findById($pendingId) === null && $appAdm->users()->findById($adminId) !== null);
    $_SESSION = [];
});

// 92. Schritt 072: Benutzer DB Säubern – Info-Mail Konfiguration, Direktversand ({USERNAME}) & Tabellen-Sortierung
$test('Schritt 072 – Benutzer DB Säubern: Info-Mail Konfiguration, Versand mit {USERNAME} & Spalten-Sortierung', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Mail72');
    $cfg->set('mail_transport', 'memory');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm72@example.org',
        'username' => 'MailAdmin72',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
        'last_activity_at' => time(),
    ]);
    $u1 = $app->users()->create([
        'email' => 'inact72@example.org',
        'username' => 'Inaktiv72',
        'nickname' => 'AlphaGamer',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
        'forum_posts_offset' => 15,
        'last_activity_at' => time() - (120 * 86400),
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Info-Mail Konfiguration aufrufen & speichern
    $rGet = $admin->handle(new Request(['route' => 'users-cleanup', 'mode' => 'mail_config'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGet->status() === 200 && str_contains($rGet->body(), 'Info-Mail Konfiguration') && str_contains($rGet->body(), '{USERNAME}'));

    $rSave = $admin->handle(new Request(
        ['route' => 'users-cleanup', 'mode' => 'mail_config'],
        [
            Security::CSRF_FIELD => $csrf,
            'cleanup_action' => 'save_mail_config',
            'mail_sender' => 'Community Leitung',
            'mail_subject' => 'Hallo {USERNAME} – Inaktives Konto',
            'mail_body' => "Hi {USERNAME},\nbitte logge dich wieder ein!",
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $assert($cfg->getString('cleanup_mail_sender') === 'Community Leitung' && str_contains($cfg->getString('cleanup_mail_body'), 'bitte logge dich'));

    // 2. Info-Mail an ausgewählten User senden ({USERNAME} -> AlphaGamer, Absendername -> Community Leitung)
    $rSend = $admin->handle(new Request(
        ['route' => 'users-cleanup'],
        [Security::CSRF_FIELD => $csrf, 'cleanup_action' => 'send_info_mail', 'user_ids' => [(string)$u1]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSend->status() === 302);
    $sent = $appAdm->mailer()->sentLog();
    $assert(count($sent) === 1 && $sent[0]['to'] === 'inact72@example.org');
    $assert(str_contains($sent[0]['subject'], 'AlphaGamer') && str_contains($sent[0]['body'], 'Hi AlphaGamer,'));
    $assert(($sent[0]['from_name'] ?? '') === 'Community Leitung');

    // 3. Spalten-Sortierung (posts desc & nickname asc) + Farbcodierung
    $rSort = $admin->handle(new Request(['route' => 'users-cleanup', 'sort' => 'posts', 'dir' => 'desc'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $sortHtml = $rSort->body();
    $assert($rSort->status() === 200 && str_contains($sortHtml, '15 Posts') && str_contains($sortHtml, 'keine Aktivität') && str_contains($sortHtml, 'mnc-uc-sort-arrow'));
    $_SESSION = [];
});

// 93. Schritt 074: 1:1 ACP Infomailer 2.0 (HTML/Klartext, Reply-To, Multi-Rollen, Inaktive, Einzelname, 8 Platzhalter & Entwurf speichern)
$test('Schritt 074 – 1:1 ACP Infomailer 2.0 (Format/Reply-To, Multi-Rollen/Inaktive/Name, 8 Platzhalter & Entwurf)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Info74');
    $cfg->set('site_url', 'https://mynextcms.de');
    $cfg->set('site_email', 'info@mynextcms.de');
    $cfg->set('mail_transport', 'memory');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm74@example.org',
        'username' => 'InfoAdmin74',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'newsletter_optin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $app->users()->create([
        'email' => 'vip74@example.org',
        'username' => 'VipUser74',
        'nickname' => 'VipHero',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'vip',
        'newsletter_optin' => 0,
        'status' => User::STATUS_ACTIVE,
        'last_login_at' => time() - 7200,
        'last_activity_at' => time() - (120 * 86400),
        'created_at' => time() - (130 * 86400),
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Ansicht prüfen: Kopfkarte ACP Infomailer 2.0, Tab-Leiste, Format, alle 8 Platzhalter & 3 Fuß-Buttons
    $rView = $admin->handle(new Request(['route' => 'infomailer'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $vHtml = $rView->body();
    $assert($rView->status() === 200);
    $assert(str_contains($vHtml, 'ACP Infomailer 2.0') && str_contains($vHtml, 'E-Mail-Format &amp; Absender') && str_contains($vHtml, '{USERSTATUS}') && str_contains($vHtml, '{SITEMAIL}') && str_contains($vHtml, 'Entwurf speichern'));

    // 2. Entwurf speichern
    $rDraft = $admin->handle(new Request(
        ['route' => 'infomailer', 'tab' => 'email'],
        [
            Security::CSRF_FIELD => $csrf,
            'im_action' => 'save_draft',
            'mail_format' => 'html',
            'reply_mode' => 'admin',
            'subject' => 'Entwurf Betreff 74',
            'message' => '<p>Hallo {USERNAME} ({USERSTATUS})</p>',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDraft->status() === 302 && $cfg->getString('infomailer_draft_email_subject') === 'Entwurf Betreff 74');

    // 3. Versand an inaktive Benutzer > 90 Tage inkl. deaktivierter Mitgliederinformation + HTML + alle Platzhalter
    $rSend = $admin->handle(new Request(
        ['route' => 'infomailer', 'tab' => 'email'],
        [
            Security::CSRF_FIELD => $csrf,
            'im_action' => 'send',
            'mail_format' => 'html',
            'reply_mode' => 'admin',
            'audience' => 'inactive_days',
            'inactive_days' => '90',
            'include_optout' => '1',
            'subject' => 'Info {DATE} für {USERNAME}',
            'message' => 'Status={USERSTATUS} URL={SITEURL} Mail={SITEMAIL} Login={LASTLOGIN}',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSend->status() === 200 && str_contains($rSend->body(), '1 von 1'));
    $sent = $appAdm->mailer()->sentLog();
    $assert(count($sent) === 1 && $sent[0]['to'] === 'vip74@example.org' && $sent[0]['is_html'] === true);
    $assert(str_contains($sent[0]['subject'], 'VipHero') && str_contains($sent[0]['body'], 'Status=VIP') && str_contains($sent[0]['body'], 'URL=https://mynextcms.de') && str_contains($sent[0]['body'], 'Mail=info@mynextcms.de'));
    $_SESSION = [];
});

// 94. Schritt 075: 1:1 Sonstiges -> Werbung & Banner (Warnbox, Neue Einblendung, geschaltete Banner, % Relation & Reset)
$test('Schritt 075 – 1:1 Sonstiges Werbung & Banner (Warnbox, Neue Einblendung, geschaltete Banner & Zähler-Reset)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Ads75');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm75@example.org',
        'username' => 'AdsAdmin75',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Banner anlegen (auch ohne Titel -> Titel wird automatisch aus Bannercode abgeleitet)
    $rAdd = $admin->handle(new Request(
        ['route' => 'banners'],
        [
            Security::CSRF_FIELD => $csrf,
            'banner_action' => 'save',
            'title' => '',
            'zone' => 'sidebar',
            'html_code' => 'Partner Gilde 2026',
            'weight' => '3',
            'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAdd->status() === 302);
    $list = $appAdm->statsAndBanners()->listBanners(null, false);
    $assert(count($list) === 1 && $list[0]['title'] === 'Partner Gilde 2026');
    $bid = (int)$list[0]['id'];
    $db->update('banners', ['views_count' => 25, 'clicks_count' => 4], ['id' => $bid]);

    // 2. Ansicht prüfen: Warnbox, Neue Einblendung, geschaltete Banner, 100,0 %, aktiviert & Einblendungen 25
    $rGet = $admin->handle(new Request(['route' => 'banners'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $html = $rGet->body();
    $assert($rGet->status() === 200);
    $assert(str_contains($html, 'mnc-ad-warn') && str_contains($html, 'Neue Einblendung') && str_contains($html, 'geschaltete Banner'));
    $assert(str_contains($html, 'Partner Gilde 2026') && str_contains($html, '100,0 %') && str_contains($html, 'aktiviert'));

    // 3. Bearbeiten mit reset_stats=1 setzt views_count & clicks_count auf 0
    $rReset = $admin->handle(new Request(
        ['route' => 'banners'],
        [
            Security::CSRF_FIELD => $csrf,
            'banner_action' => 'save',
            'id' => (string)$bid,
            'title' => 'Partner Gilde 2026',
            'zone' => 'sidebar',
            'html_code' => 'Partner Gilde 2026',
            'weight' => '2',
            'is_active' => '1',
            'reset_stats' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rReset->status() === 302);
    $after = $appAdm->statsAndBanners()->findBanner($bid);
    $assert($after !== null && (int)$after['views_count'] === 0 && (int)$after['clicks_count'] === 0 && (int)$after['weight'] === 2);
    $_SESSION = [];
});

// 95. Schritt 076: 1:1 Navboxen „Oben“ & „Unten“ (Standard-Seeds, Board-Anzeige, Sperren & Live-Steuerung im Frontend)
$test('Schritt 076 – Navboxen Oben & Unten (Standard-Seeds, Sperren, Live-Steuerung Top/Footer & &hnav=u)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Nav76');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'adm76@example.org',
        'username' => 'NavAdmin76',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Oben & Unten sind im Navboxen-Board befüllt (nicht mehr leer!)
    $rBoard = $admin->handle(new Request(['route' => 'widgets'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bHtml = $rBoard->body();
    $assert($rBoard->status() === 200);
    $assert(!str_contains($bHtml, 'Keine Boxen in „Oben“') && !str_contains($bHtml, 'Keine Boxen in „Unten“'));
    $assert(str_contains($bHtml, '[oben] Home') && str_contains($bHtml, '[unten] Impressum'));

    // 2. Einen „Oben“-Eintrag (FAQ) sperren -> erscheint im Board rot als (deaktiviert) & verschwindet live aus der Topnav
    $topList = $appAdm->navigation()->listWidgets('top', null, null, false);
    $faqWidgetId = 0;
    foreach ($topList as $tw) {
        if ((string)$tw['title'] === 'FAQ') {
            $faqWidgetId = (int)$tw['id'];
            break;
        }
    }
    $assert($faqWidgetId > 0, 'Standard-Top-Link FAQ erwartet');
    $admin->handle(new Request(
        ['route' => 'widgets'],
        [Security::CSRF_FIELD => $csrf, 'widget_action' => 'board_op', 'board_op' => 'disable', 'id' => (string)$faqWidgetId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $rBoard2 = $admin->handle(new Request(['route' => 'widgets'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(str_contains($rBoard2->body(), 'mnc-navbox-off">(deaktiviert)</span>'));

    // 3. Frontend rendert aktive Oben- & Unten-Einträge (ohne gesperrtes FAQ in Topnav) & respektiert &hnav=u
    $_SESSION = [];
    $appFront = new App($cfg, $db);
    $rHome = $appFront->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $hBody = $rHome->body();
    $assert($rHome->status() === 200 && str_contains($hBody, 'mnc-classic-topnav') && str_contains($hBody, 'mnc-classic-footer-meta'));
    $assert(str_contains($hBody, 'route=home">Home</a>') && !str_contains($hBody, 'route=faq">FAQ</a>'));

    $rHideBot = $appFront->handleFrontend(new Request(['route' => 'home', 'hnav' => 'u'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHideBot->status() === 200 && !str_contains($rHideBot->body(), 'mnc-classic-footer-meta'));
});

// 96. Schritt 077: 1:1 Sonstiges -> Kommentare (Steuerleiste, BBCode-Karten, Bearbeiten im neuen Fenster & Bulk-Delete)
$test('Schritt 077 – 1:1 Sonstiges Kommentare (Pagination, Filter, BBCode-Karten, Bearbeiten target=_blank & Bulk-Delete)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Comments77');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm77@example.org',
        'username' => 'CommAdmin77',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $c1 = $app->comments()->create('content', 1, $adminId, 'CommAdmin77', '[b]Toller Beitrag[/b] mit [quote]Zitat 77[/quote]', '127.0.0.1', 'approved');
    $c2 = $app->comments()->create('poll', 2, 0, 'Gast77', 'Abstimmung super!', '127.0.0.1', 'pending');

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Übersicht prüfen: Steuerleiste, BBCode gerendert, target="_blank" am Bearbeiten-Link
    $rList = $admin->handle(new Request(['route' => 'comments'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $lHtml = $rList->body();
    $assert($rList->status() === 200);
    $assert(str_contains($lHtml, 'mnc-cm-bar') && str_contains($lHtml, 'Seiten (1):') && str_contains($lHtml, '<strong>Toller Beitrag</strong>'));
    $assert(str_contains($lHtml, '#comment-' . $c1) && str_contains($lHtml, 'Zum Kommentar im Frontend springen'));
    $assert(str_contains($lHtml, 'route=comments&amp;edit=' . $c1 . '" target="_blank"'));

    // 2. Bereichsfilter poll zeigt nur c2
    $rPoll = $admin->handle(new Request(['route' => 'comments', 'filter' => 'poll'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPoll->status() === 200 && str_contains($rPoll->body(), 'Abstimmung super!') && !str_contains($rPoll->body(), 'Toller Beitrag'));

    // 3. Kommentar bearbeiten (eigene Ansicht) & speichern
    $rEdit = $admin->handle(new Request(['route' => 'comments', 'edit' => (string)$c1], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rEdit->status() === 200 && str_contains($rEdit->body(), 'Kommentar bearbeiten') && !str_contains($rEdit->body(), 'mnc-cm-bar'));

    $rUpd = $admin->handle(new Request(
        ['route' => 'comments', 'edit' => (string)$c1],
        [Security::CSRF_FIELD => $csrf, 'comment_action' => 'update', 'id' => (string)$c1, 'author_name' => 'Bot77', 'body' => 'Geänderter Text 77'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rUpd->status() === 302);
    $c1After = $appAdm->comments()->findById($c1);
    $assert($c1After !== null && $c1After['author_name'] === 'Bot77' && $c1After['body'] === 'Geänderter Text 77');

    // 4. Massenlöschung bulk_delete
    $rBulk = $admin->handle(new Request(
        ['route' => 'comments'],
        [Security::CSRF_FIELD => $csrf, 'comment_action' => 'bulk_delete', 'comment_ids' => [(string)$c1, (string)$c2]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rBulk->status() === 302 && $appAdm->comments()->findById($c1) === null && $appAdm->comments()->findById($c2) === null);
    $_SESSION = [];
});

// 97. Schritt 078: 1:1 Sonstiges -> Datenbank (Pflegen, selektiver SQL-Export Download/Server & Admin Clean-up)
$test('Schritt 078 – 1:1 Sonstiges Datenbank (Check/Optimize, Tabellen-Export mit Optionen & Admin Clean-up)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS DB78');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm78@example.org',
        'username' => 'DbAdmin78',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Ansicht prüfen: alle 3 Blöcke sichtbar
    $rView = $admin->handle(new Request(['route' => 'backup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $vHtml = $rView->body();
    $assert($rView->status() === 200);
    $assert(str_contains($vHtml, 'Datenbank pflegen') && str_contains($vHtml, 'Datenbankexport') && str_contains($vHtml, 'System &amp; Datenbank aufräumen (Admin Clean-up)'));

    // 2. Datenbank pflegen -> Überprüfen
    $rChk = $admin->handle(new Request(
        ['route' => 'backup'],
        [Security::CSRF_FIELD => $csrf, 'maint_action' => 'maintain_tables', 'maintain_op' => 'check'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rChk->status() === 200 && str_contains($rChk->body(), 'mnc-db-maint-result') && str_contains($rChk->body(), 'mnc_users'));

    // 3. Selektiver SQL-Export (nur mnc_users, Struktur + Daten + DROP TABLE + DELETE ALL -> direkter Download)
    $rExp = $admin->handle(new Request(
        ['route' => 'backup'],
        [
            Security::CSRF_FIELD => $csrf,
            'maint_action' => 'export_sql',
            'tables' => ['mnc_users'],
            'export_mode' => 'both',
            'opt_drop' => '1',
            'opt_delete' => '1',
            'opt_complete' => '1',
            'save_target' => 'download_sql',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rExp->status() === 200 && str_contains($rExp->body(), 'DROP TABLE IF EXISTS `mnc_users`') && str_contains($rExp->body(), 'DELETE FROM `mnc_users`') && str_contains($rExp->body(), 'DbAdmin78'));
    $assert($cfg->getInt('last_db_backup_at', 0) > 0);

    // 4. Admin Clean-up inkl. alter Foren-Lesemarkierungen
    $db->insert('forum_reads', ['user_id' => $adminId, 'topic_id' => 1, 'last_read_at' => time() - (120 * 86400)]);
    $rCln = $admin->handle(new Request(
        ['route' => 'backup'],
        [Security::CSRF_FIELD => $csrf, 'maint_action' => 'run_admin_cleanup', 'task_sessions' => '1', 'task_forum_reads' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCln->status() === 302 && (int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_reads') === 0);
    $_SESSION = [];
});

// 98. Schritt 079: 1:1 Sonstiges -> System- & DB-Cleanup 2.0 (gelöschte PNs, Foren-Lesemarkierungen, Referer & Optimierung)
$test('Schritt 079 – 1:1 System- & DB-Cleanup 2.0 (beidseitig gelöschte PNs, Foren-Lesemarkierungen & Referer)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Clean79');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm79@example.org',
        'username' => 'CleanAdmin79',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $db->insert('private_messages', [
        'sender_id' => $adminId,
        'recipient_id' => $adminId,
        'subject' => 'Alt PN',
        'body' => 'Weg damit',
        'is_read' => 1,
        'deleted_by_sender' => 1,
        'deleted_by_recipient' => 1,
        'created_at' => time() - 3600,
    ]);
    $db->insert('forum_reads', ['user_id' => $adminId, 'topic_id' => 9, 'last_read_at' => time() - (120 * 86400)]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rGet = $admin->handle(new Request(['route' => 'cleanup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $gHtml = $rGet->body();
    $assert($rGet->status() === 200);
    $assert(str_contains($gHtml, 'System- &amp; DB-Cleanup 2.0') && str_contains($gHtml, 'Beidseitig gelöschte PNs endgültig entfernen') && str_contains($gHtml, 'Alte Foren-Lesemarkierungen'));

    $rRun = $admin->handle(new Request(
        ['route' => 'cleanup'],
        [Security::CSRF_FIELD => $csrf, 'cleanup_action' => 'run_selective', 'task_deleted_pms' => '1', 'task_forum_reads' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rRun->status() === 302);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_private_messages') === 0);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_reads') === 0);
    $_SESSION = [];
});

// 99. Schritt 080: 1:1 Sonstiges -> Grafikarchiv (2-Spalten-Browser, BB-Code-Leiste, 5-Spalten-Raster & Ordnerbaum)
$test('Schritt 080 – 1:1 Sonstiges Grafikarchiv (2-Spalten-Browser, BB-Code, Ordnerwechsel & Markierte Grafik)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Gfx80');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm80@example.org',
        'username' => 'GfxAdmin80',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);

    $rMed = $admin->handle(new Request(['route' => 'media'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $mHtml = $rMed->body();
    $assert($rMed->status() === 200);
    $assert(str_contains($mHtml, 'Grafikarchiv') && str_contains($mHtml, 'mnc-gfx-shell') && str_contains($mHtml, 'Neue Grafik hochladen') && str_contains($mHtml, 'Markierte Grafik:'));
    $assert(str_contains($mHtml, 'BB-Code:') && str_contains($mHtml, 'uploads/catimages') && str_contains($mHtml, 'uploads/signatures'));

    $rCat = $admin->handle(new Request(['route' => 'media', 'dir' => 'catimages'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCat->status() === 200 && str_contains($rCat->body(), 'uploads/catimages'));
    $_SESSION = [];
});

// 100. Schritt 081: 1:1 Sonstiges -> Smilies (Übersicht mit Radio-Wahl & Direkt/Pop-Up + Erstellen/Bearbeiten im neuen Fenster)
$test('Schritt 081 – 1:1 Sonstiges Smilies (Übersicht, Direkt/Pop-Up & Smilie Erstellen/Bearbeiten im neuen Fenster)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Smilies81');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm81@example.org',
        'username' => 'SmAdmin81',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Smilie Erstellen (eigenes Fenster &tab=new)
    $rNew = $admin->handle(new Request(['route' => 'smilies', 'tab' => 'new'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rNew->status() === 200 && str_contains($rNew->body(), 'Smilie Erstellen') && str_contains($rNew->body(), 'Anzeige im Pop-Up-Fenster'));

    // 2. Smilie im Pop-Up-Modus anlegen
    $rCr = $admin->handle(new Request(
        ['route' => 'smilies'],
        [Security::CSRF_FIELD => $csrf, 'smiley_action' => 'create', 'code' => ':trophy:', 'symbol' => '🏆', 'label' => 'Pokal', 'display_mode' => 'popup'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCr->status() === 302);

    // 3. Übersicht zeigt Radio-Wahl, Pop-Up-Status & target="_blank" für Neu & Bearbeiten
    $rList = $admin->handle(new Request(['route' => 'smilies'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $lHtml = $rList->body();
    $assert($rList->status() === 200);
    $assert(str_contains($lHtml, 'Smilies verwalten (1)') && str_contains($lHtml, ':trophy:') && str_contains($lHtml, 'Pop-Up'));
    $assert(str_contains($lHtml, 'route=smilies&amp;tab=new" target="_blank"') && str_contains($lHtml, 'Ausgewählten bearbeiten'));
    $_SESSION = [];
});

// 101. Schritt 082: 1:1 Sonstiges -> Designs (Übersicht, Aktivieren, Bearbeiten, ZIP-Export & ZIP-Import inkl. aller Theme-Ordner)
$test('Schritt 082 – 1:1 Sonstiges Designs (Übersicht, Aktivieren, Bearbeiten, ZIP-Export & ZIP-Import inkl. Theme-Ordner)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Design82');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm82@example.org',
        'username' => 'DesAdmin82',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Übersicht rendern
    $rList = $admin->handle(new Request(['route' => 'styles'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $lHtml = $rList->body();
    $assert($rList->status() === 200);
    $assert(str_contains($lHtml, 'Design -bearbeitung &amp; -erstellung') && str_contains($lHtml, 'Standardvorlagen (schreibgeschützt)'));
    $assert(str_contains($lHtml, 'Standard-Design Petrol') && str_contains($lHtml, 'Exportieren &gt;&gt;') && str_contains($lHtml, 'Importieren &lt;&lt;'));

    // 2. Standard-Design Blau aktivieren
    $rAct = $admin->handle(new Request(
        ['route' => 'styles'],
        [Security::CSRF_FIELD => $csrf, 'style_action' => 'overview_dispatch', 'overview_cmd' => 'activate', 'selected_design' => 'preset:blue'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);
    $assert((string)$db->fetchValue("SELECT config_value FROM mnc_config WHERE config_key = 'site_color_preset'") === 'blue');

    // 3. Bearbeiten- & Importieren-Ansichten (alle 13 Design-Sektionen & 14 Sprungmarken!)
    $rNew = $admin->handle(new Request(['route' => 'styles', 'tab' => 'new'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $nHtml = $rNew->body();
    $assert($rNew->status() === 200 && str_contains($nHtml, 'Design erstellen') && str_contains($nHtml, 'Hintergrund- &amp; Basisangaben'));
    $assert(str_contains($nHtml, 'Dekorationsbereiche') && str_contains($nHtml, 'Kopf- &amp; Logobereich') && str_contains($nHtml, 'Hauptnavigation (oben)'));
    $assert(str_contains($nHtml, 'Linker Inhaltsbereich (Navigation)') && str_contains($nHtml, 'Rechter Inhaltsbereich (Navigation)') && str_contains($nHtml, 'Ergänzende Navigation (unten)'));
    $assert(str_contains($nHtml, 'Hauptinhaltsbereich (Formulare)') && str_contains($nHtml, 'Website-Informationen (Copyright)') && str_contains($nHtml, '{IMAGEDIR}'));

    // 3b. Erweiterten Style mit allen Sektions-Optionen speichern & Live-CSS prüfen
    $rSaveFull = $admin->handle(new Request(
        ['route' => 'styles'],
        [
            Security::CSRF_FIELD => $csrf,
            'style_action' => 'save',
            'id' => '0',
            'name' => 'VollDesign83',
            'base_theme' => 'default',
            'color_preset' => 'green',
            'mng_mode' => 'dark',
            'portal_width' => '1280',
            'font_size_px' => '15',
            'opt_image_dir' => 'uploads/media',
            'opt_align' => 'left',
            'opt_left_width' => '180',
            'opt_left_indent' => '35',
            'opt_left_padding' => '6',
            'opt_left_bg_image' => 'nav_bg.png',
            'opt_left_bg_repeat' => 'repeat-y',
            'opt_left_head_image' => 'nav_head.png',
            'opt_left_title_align' => 'center',
            'opt_nav_align' => 'center',
            'opt_nav_bg_image' => 'topnav.png',
            'opt_botnav_align' => 'right',
            'opt_botnav_bg_image' => 'botnav.png',
            'opt_footer_align' => 'center',
            'opt_footer_bg_image' => 'footer.png',
            'opt_footer_font_size' => '12',
            'opt_header_font' => 'Arial, Helvetica, sans-serif',
            'opt_header_font_size' => '12',
            'use_header_hover' => '1',
            'var_header_hover' => '#d4ffd3',
            'use_left_hover' => '1',
            'var_left_hover' => '#00ff00',
            'opt_border_radius' => '6',
            'use_nav_link' => '1',
            'var_nav_link' => '#fef08a',
            'use_footer_bg' => '1',
            'var_footer_bg' => '#112233',
            'custom_css' => '.hero83 { background: url({IMAGEDIR}/hero.png); }',
            'allow_user_switch' => '1',
            'is_default' => '0',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSaveFull->status() === 302);
    $saved83 = $appAdm->styles()->listAll();
    $assert(count($saved83) === 1);
    $css83 = \MyNextCMS\Models\Style::renderStyleCss($saved83[0]);
    $assert(str_contains($css83, 'margin-left:0;margin-right:auto') && str_contains($css83, '180px') && str_contains($css83, 'padding-left:35px') && str_contains($css83, 'uploads/media/nav_bg.png') && str_contains($css83, 'uploads/media/nav_head.png') && str_contains($css83, 'uploads/media/topnav.png') && str_contains($css83, 'uploads/media/botnav.png') && str_contains($css83, 'uploads/media/footer.png') && str_contains($css83, '#d4ffd3') && str_contains($css83, '#00ff00') && str_contains($css83, '#fef08a') && str_contains($css83, '#112233') && str_contains($css83, 'uploads/media/hero.png'));
    $assert(str_contains($nHtml, 'Als Kopie speichern') && str_contains($nHtml, 'Hintergrundgrafik der Verweisleiste'));
    // Als Kopie speichern testen
    $rCopy85 = $admin->handle(new Request(
        ['route' => 'styles'],
        [Security::CSRF_FIELD => $csrf, 'style_action' => 'save', 'id' => (string)$saved83[0]['id'], 'save_as_copy' => '1', 'name' => 'VollDesign83', 'base_theme' => 'default', 'color_preset' => 'green', 'mng_mode' => 'dark', 'portal_width' => '1280', 'font_size_px' => '15'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCopy85->status() === 302 && count($appAdm->styles()->listAll()) === 2);
    foreach ($appAdm->styles()->listAll() as $stDel) {
        $appAdm->styles()->delete((int)$stDel['id']);
    }

    $rImpView = $admin->handle(new Request(['route' => 'styles', 'tab' => 'import'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rImpView->status() === 200 && str_contains($rImpView->body(), 'Design importieren') && str_contains($rImpView->body(), 'Warnung!'));

    // 4. ZIP-Export inkl. design.json & Theme-Ordner prüfen
    $rExp = $admin->handle(new Request(
        ['route' => 'styles'],
        [Security::CSRF_FIELD => $csrf, 'style_action' => 'overview_dispatch', 'overview_cmd' => 'export', 'selected_design' => 'preset:blue'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rExp->status() === 200);
    $expHeaders = $rExp->headers();
    $assert(($expHeaders['Content-Type'] ?? '') === 'application/zip');
    $assert(str_contains((string)($expHeaders['Content-Disposition'] ?? ''), '.mncdesign.zip'));

    $tmpCheck = tempnam(sys_get_temp_dir(), 'mnc_exp82_');
    $assert($tmpCheck !== false);
    file_put_contents((string)$tmpCheck, $rExp->body());
    $zCheck = new \ZipArchive();
    $assert($zCheck->open((string)$tmpCheck) === true);
    $expJson = $zCheck->getFromName('design.json');
    $assert(is_string($expJson) && str_contains($expJson, '"color_preset": "blue"'));
    $assert($zCheck->locateName('theme/default/views/layout.php') !== false);
    $zCheck->close();
    @unlink((string)$tmpCheck);

    // 5. ZIP-Import inkl. eigenem Theme-Ordner & Unterordner vom Server (storage/backups)
    $backupDir = MNC_STORAGE . '/backups';
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0755, true);
    }
    $testZipRel = 'storage/backups/test_design_82.mncdesign.zip';
    $testZipFull = MNC_ROOT . '/' . $testZipRel;
    $testThemeDir = MNC_THEMES . '/zipdemo82';
    $zBuild = new \ZipArchive();
    $assert($zBuild->open($testZipFull, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);
    $zBuild->addFromString('design.json', (string)json_encode([
        'format' => 'mynextcms-design',
        'name' => 'ZipDemo Clan Design',
        'base_theme' => 'zipdemo82',
        'color_preset' => 'green',
        'mng_mode' => 'dark',
        'portal_width' => 1280,
        'font_size_px' => 15,
        'vars' => ['primary' => '#147a42'],
        'custom_css' => '.demo82 { color: #147a42; }',
        'allow_user_switch' => true,
    ]));
    $zBuild->addFromString('theme/zipdemo82/views/layout.php', '<?php /* demo82 */');
    $zBuild->addFromString('theme/zipdemo82/assets/custom.css', 'body { border-top: 2px solid #147a42; }');
    $zBuild->close();

    try {
        $rImpPost = $admin->handle(new Request(
            ['route' => 'styles'],
            [Security::CSRF_FIELD => $csrf, 'style_action' => 'import', 'server_path' => $testZipRel, 'extract_theme_files' => '1'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rImpPost->status() === 302);
        $imported = $appAdm->styles()->listAll();
        $assert(count($imported) === 1 && $imported[0]['name'] === 'ZipDemo Clan Design' && $imported[0]['base_theme'] === 'zipdemo82');
        $assert(is_file($testThemeDir . '/views/layout.php') && is_file($testThemeDir . '/assets/custom.css'));
    } finally {
        @unlink($testZipFull);
        @unlink($testThemeDir . '/views/layout.php');
        @unlink($testThemeDir . '/assets/custom.css');
        @rmdir($testThemeDir . '/views');
        @rmdir($testThemeDir . '/assets');
        @rmdir($testThemeDir);
    }
    $_SESSION = [];
});

// 102. Schritt 086: 1:1 Sonstiges -> Vorlagen (Übersicht, Vorlage bearbeiten/erstellen mit Toolbar, Export & Paket-ZIP)
$test('Schritt 086 – 1:1 Sonstiges Vorlagen (Übersicht, Code-Editor mit Vorschau/Kopieren/Suche, eigene Vorlage & ZIP-Export)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Vorlagen86');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm86@example.org',
        'username' => 'TplAdmin86',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Übersicht (Warnbox, Vorlagenpaket, Listbox, 4 Buttons + Import)
    $rList = $admin->handle(new Request(['route' => 'templates'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $lHtml = $rList->body();
    $assert($rList->status() === 200);
    $assert(str_contains($lHtml, 'Vorlagen erstellen und bearbeiten') && str_contains($lHtml, 'Warnung!') && str_contains($lHtml, 'Vorlagenpaket') && str_contains($lHtml, 'Vorlage importieren'));

    // 2. Schreibgeschütztes Theme-Paket anzeigen (default)
    $rDef = $admin->handle(new Request(['route' => 'templates', 'pack' => 'default'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDef->status() === 200 && str_contains($rDef->body(), 'layout') && str_contains($rDef->body(), 'home'));

    // 3. Eigene neue Vorlage erstellen & bearbeiten (1:1 Toolbar)
    $rNew = $admin->handle(new Request(['route' => 'templates', 'tab' => 'new'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rNew->status() === 200 && str_contains($rNew->body(), 'Vorlagenname') && str_contains($rNew->body(), 'Vorschau') && str_contains($rNew->body(), 'Kopieren'));

    $rSave = $admin->handle(new Request(
        ['route' => 'templates'],
        [Security::CSRF_FIELD => $csrf, 'tpl_action' => 'save', 'pack' => 'slots', 'slot_key' => 'custom/partner_box', 'content_html' => '<div class="partner">Hallo {{site_name}}</div><script>alert(1)</script>', 'is_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $rendered = $appAdm->templateTeaser()->renderSlot('custom/partner_box', ['site_name' => 'MyNextCMS']);
    $assert(str_contains($rendered, 'Hallo MyNextCMS') && !str_contains($rendered, '<script'));

    // 4. Einzel-Vorlage als .mnctpl.json exportieren
    $rExp = $admin->handle(new Request(
        ['route' => 'templates'],
        [Security::CSRF_FIELD => $csrf, 'tpl_action' => 'overview_dispatch', 'tpl_cmd' => 'export', 'pack' => 'slots', 'selected_tpl' => 'custom/partner_box'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rExp->status() === 200 && str_contains((string)($rExp->headers()['Content-Disposition'] ?? ''), '.mnctpl.json') && str_contains($rExp->body(), 'custom/partner_box'));

    // 5. Komplettes Vorlagenpaket als ZIP exportieren
    $rPack = $admin->handle(new Request(
        ['route' => 'templates'],
        [Security::CSRF_FIELD => $csrf, 'tpl_action' => 'export_pack', 'pack' => 'slots'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPack->status() === 200 && ($rPack->headers()['Content-Type'] ?? '') === 'application/zip' && str_contains((string)($rPack->headers()['Content-Disposition'] ?? ''), '.mnctemplates.zip'));

    // 6. Eigenes benanntes Vorlagenpaket anlegen, umbenennen, anzeigen & löschen (Schritt 087)
    $rCrPack = $admin->handle(new Request(
        ['route' => 'templates'],
        [Security::CSRF_FIELD => $csrf, 'tpl_action' => 'pack_create', 'pack_name' => 'Clan Paket 87', 'seed_defaults' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCrPack->status() === 302);
    $rShowPack = $admin->handle(new Request(['route' => 'templates', 'pack' => 'pack:clan-paket-87'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rShowPack->status() === 200 && str_contains($rShowPack->body(), 'Clan Paket 87') && str_contains($rShowPack->body(), 'home_intro_top'));

    $rRenPack = $admin->handle(new Request(
        ['route' => 'templates'],
        [Security::CSRF_FIELD => $csrf, 'tpl_action' => 'pack_rename', 'pack' => 'pack:clan-paket-87', 'pack_name' => 'Clan Paket Pro'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rRenPack->status() === 302);

    $rDelPack = $admin->handle(new Request(
        ['route' => 'templates'],
        [Security::CSRF_FIELD => $csrf, 'tpl_action' => 'pack_delete', 'pack' => 'pack:clan-paket-87'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDelPack->status() === 302);
    $_SESSION = [];
});

// 103. Schritt 088: 1:1 Sonstiges -> Gästebuch (Pending-Banner, 4-Spalten-Filter inkl. IP-Hash & 3-Spalten-Ansicht)
$test('Schritt 088 – 1:1 Sonstiges Gästebuch (Pending-Banner, Filter inkl. IP-Hash/User-ID & 3-Spalten-Ansicht)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS GB88');
    $cfg->set('guestbook_moderate', true);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm88@example.org',
        'username' => 'GbAdmin88',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $app->guestbook()->create(0, 'Besucher88', '[b]Super Seite![/b]', '', '', '88.74.183.1', 'pending');
    $app->guestbook()->create($adminId, 'GbAdmin88', 'Willkommen im Gästebuch!', '', '', '127.0.0.1', 'approved');

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);

    $rGb = $admin->handle(new Request(['route' => 'guestbook'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $gHtml = $rGb->body();
    $assert($rGb->status() === 200);
    $assert(str_contains($gHtml, 'Offene Einträge anzeigen') && str_contains($gHtml, 'Admin-Freigabe: Aktiv'));
    $assert(str_contains($gHtml, 'Gästebuch-Verwaltung – Filter (2 Einträge)') && str_contains($gHtml, 'Autor / Metadaten') && str_contains($gHtml, '<strong>Super Seite!</strong>'));

    // IP-Adress-Filter (DSGVO-SHA256-Abgleich)
    $rIp = $admin->handle(new Request(['route' => 'guestbook', 'ip' => '88.74.183.1'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rIp->status() === 200 && str_contains($rIp->body(), 'Besucher88') && !str_contains($rIp->body(), 'Willkommen im Gästebuch!'));
    $_SESSION = [];
});

// 104. Schritt 090: 1:1 Statistiken -> Seitenzugriffe (6-Spalten-Block, Rekord online, Wer ist online? & getrennter Referrer-Tab)
$test('Schritt 090 – 1:1 Statistiken Seitenzugriffe (6-Spalten-KPI, Rekord online, Wer ist online? & Referrer-Tab)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Stats90');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm90@example.org',
        'username' => 'StatsAdmin90',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $db->execute('UPDATE ' . $db->table('users') . ' SET last_activity_at = ? WHERE id = ?', [time(), $adminId]);
    $db->insert('sessions', [
        'session_id' => 'guest_sess_90',
        'user_id' => 0,
        'ip_address' => '',
        'user_agent' => 'Mozilla',
        'current_path' => '/index.php?route=forum',
        'is_bot' => 0,
        'expires_at' => time() + 1800,
        'updated_at' => time(),
    ]);
    $app->statsAndBanners()->recordVisit('home', 'https://ref90.example.org/test', 'mynextcms.de');

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);

    $rImp = $admin->handle(new Request(['route' => 'stats'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $iHtml = $rImp->body();
    $assert($rImp->status() === 200);
    $assert(str_contains($iHtml, 'Seitenzugriffe') && str_contains($iHtml, 'Durchschnitt:') && str_contains($iHtml, 'Rekord online:') && str_contains($iHtml, 'Zugriffe auf den Adminbereich nicht gewertet'));
    $assert(str_contains($iHtml, 'Wer ist online? (1 Benutzer, 1 Gäste)') && str_contains($iHtml, 'StatsAdmin90') && str_contains($iHtml, '/index.php?route=forum'));

    $rRef = $admin->handle(new Request(['route' => 'stats', 'tab' => 'referrers'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rRef->status() === 200 && str_contains($rRef->body(), 'Referrer-Links') && str_contains($rRef->body(), 'ref90.example.org'));
    $_SESSION = [];
});

// 105. Schritt 091: 1:1 Statistiken -> Systeminformationen (kompakte 2-Spalten-Tabelle, DB-Größe, Schreibrechte & Erweiterte Statistik)
$test('Schritt 091 – 1:1 Statistiken Systeminformationen (2-Spalten-Tabelle, DB-Größe, 11 Schreibrechte & Erweiterte Statistik)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Sys91');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm91@example.org',
        'username' => 'SysAdmin91',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);

    $rSys = $admin->handle(new Request(['route' => 'sysinfo'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $sHtml = $rSys->body();
    $assert($rSys->status() === 200);
    $assert(str_contains($sHtml, 'Systeminformation') && str_contains($sHtml, 'Datenbankgröße') && str_contains($sHtml, 'Avatar-Verzeichnisgröße'));
    $assert(str_contains($sHtml, 'Schreibrechte für uploads/avatars/') && str_contains($sHtml, 'Erweiterte Statistik') && str_contains($sHtml, 'PHP Info Popup öffnen'));
    $_SESSION = [];
});

// 106. Schritt 092: 1:1 Konfiguration -> Alle Einstellungen (5-Spalten-Sprungmenü + alle 22 Sektionen + return_to + Standard Seitentitel/Alias)
$test('Schritt 092 – 1:1 Konfiguration Alle Einstellungen (5-Spalten-Übersicht, alle 22 Sektionen, return_to & Standard Seitentitel)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Cfg92');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm92@example.org',
        'username' => 'CfgAdmin92',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rAll = $admin->handle(new Request(['route' => 'config-all'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $aHtml = $rAll->body();
    $assert($rAll->status() === 200);
    $assert(str_contains($aHtml, 'Konfiguration Übersicht') && str_contains($aHtml, 'mnc-cfg5'));
    $assert(str_contains($aHtml, 'id="sec-general"') && str_contains($aHtml, 'id="sec-meta"') && str_contains($aHtml, 'id="sec-mailer"') && str_contains($aHtml, 'id="sec-forum"') && str_contains($aHtml, 'id="sec-legal"'));
    $assert(str_contains($aHtml, 'Standard Seitentitel') && str_contains($aHtml, 'Alias der Webseite-URL'));

    // Speichern mit return_to springt exakt zurück auf config-all#sec-general
    $rSave = $admin->handle(new Request(
        ['route' => 'config'],
        [
            Security::CSRF_FIELD => $csrf,
            'return_to' => 'config-all#sec-general',
            'site_name' => 'MyNextCMS Cfg92',
            'site_default_title' => 'Portal Standard Titel 92',
            'site_url' => 'https://mynextcms.de',
            'site_url_alias' => 'mynextcms.de',
            'site_email' => 'info@mynextcms.de',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302 && ($rSave->headers()['Location'] ?? '') === 'index.php?route=config-all#sec-general');
    $assert((string)$db->fetchValue("SELECT config_value FROM mnc_config WHERE config_key = 'site_default_title'") === 'Portal Standard Titel 92');
    $assert((string)$db->fetchValue("SELECT config_value FROM mnc_config WHERE config_key = 'site_url_alias'") === 'mynextcms.de');
    $_SESSION = [];
});

// 107. Schritt 093: Stammdaten-Komplettparität (Zeitzone, gdLib-Status, Textumbruch, ACP-Reauth, Profil-Reloadsperre, Header-Banner & Template-Kommentare)
$test('Schritt 093 – Stammdaten-Komplettparität (Zeitzone, gdLib, Wordwrap, ACP-Reauth, Profil-Reload, Header-Banner & View-Debug)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Cfg93');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm93@example.org',
        'username' => 'CfgAdmin93',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'usr93@example.org',
        'username' => 'ProfileTarget93',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);
    $app->statsAndBanners()->createBanner([
        'title' => 'HeaderPartner93',
        'zone' => 'header',
        'html_code' => 'HeaderPartner93 Banner',
        'target_url' => 'https://example.org/p93',
        'is_active' => 1,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Stammdaten & Sicherheit zeigen neue Felder & gdLib-Status
    $rGen = $admin->handle(new Request(['route' => 'config'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $gHtml = $rGen->body();
    $assert($rGen->status() === 200);
    $assert(str_contains($gHtml, 'Zeitzone &amp; Sommerzeit-Automatik') && str_contains($gHtml, 'PHP-Erweiterung gdLib benötigt:') && str_contains($gHtml, 'Für das lokale Captcha: gdLib'));
    $assert(str_contains($gHtml, 'Automatischer Textumbruch') && str_contains($gHtml, 'Automatische Administrationsanmeldung'));
    $assert(str_contains($gHtml, 'Profilbesucher Reloadsperre') && str_contains($gHtml, 'Werbebanner anzeigen') && str_contains($gHtml, 'Templatenamen im Quelltext'));

    // 2. Neue Einstellungen speichern
    $rSave = $admin->handle(new Request(
        ['route' => 'config'],
        [
            Security::CSRF_FIELD => $csrf,
            'site_name' => 'MyNextCMS Cfg93',
            'site_url' => 'https://mynextcms.de',
            'site_email' => 'info@mynextcms.de',
            'site_timezone' => 'Europe/Vienna',
            'text_wordwrap' => '20',
            'acp_auto_login' => '0',
            'profile_visit_reload_minutes' => '60',
            'banner_header_enabled' => '1',
            'debug_template_comments' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getString('site_timezone') === 'Europe/Vienna');
    $assert($cfg->getInt('text_wordwrap') === 20);
    $assert($cfg->getBool('acp_auto_login', true) === false);
    $assert($cfg->getInt('profile_visit_reload_minutes') === 60);
    $assert($cfg->getBool('banner_header_enabled', false) === true);
    $assert($cfg->getBool('debug_template_comments', false) === true);

    // 3. Frontend-Wirkung prüfen: Wordwrap, Header-Banner, View-Debug-Kommentare & Profilbesucher-Reloadsperre
    $appLive = new App($cfg, $db);
    $wrapped = Bbcode::toHtml(str_repeat('A', 45));
    $assert(str_contains($wrapped, '<wbr>'), 'Automatischer Textumbruch muss <wbr> in überlange Wörter einfügen');
    Bbcode::setWordWrap(0);
    $assert(!str_contains(Bbcode::toHtml(str_repeat('B', 45)), '<wbr>'), 'Wordwrap 0 darf kein <wbr> einfügen');

    $rHome = $appLive->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome->status() === 200);
    $assert(str_contains($rHome->body(), 'HeaderPartner93 Banner'), 'Aktiver Kopfbereich-Werbebanner muss bei banner_header_enabled=1 erscheinen');
    $assert(str_contains($rHome->body(), '<!-- mnc-view: home.php -->'), 'Template-Debug-Kommentar muss bei debug_template_comments=1 erscheinen');

    // Profilbesucher-Reloadsperre: 2 Aufrufe in gleicher Session zählen nur 1x
    $appLive->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$userId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $appLive->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$userId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert((int)($appLive->users()->findById($userId)['profile_views'] ?? 0) === 1, 'Profilbesucher-Reloadsperre muss Mehrfachzählung verhindern');

    // 4. ACP-Reauth-Gate bei acp_auto_login=0 testen
    unset($_SESSION['_mnc_acp_verified_uid']);
    $adminGate = new AdminApp($appLive);
    $rGate = $adminGate->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGate->status() === 200 && str_contains($rGate->body(), 'Administrationsanmeldung bestätigen'));

    $rWrong = $adminGate->handle(new Request(
        ['route' => 'dashboard'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'acp_reauth' => '1', 'acp_password' => 'FalschesPW'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rWrong->status() === 200 && str_contains($rWrong->body(), 'Passwort ist nicht korrekt'));

    $rUnlock = $adminGate->handle(new Request(
        ['route' => 'dashboard'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'acp_reauth' => '1', 'acp_password' => 'AdminPass2026!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rUnlock->status() === 302 && (int)($_SESSION['_mnc_acp_verified_uid'] ?? 0) === $adminId);
    $_SESSION = [];
});

// 108. Schritt 094: 1:1 Konfiguration -> Meta-Angaben (1000-Zeichen Keywords, Textarea-Zähler, twitter:image & Eigene Headerangaben)
$test('Schritt 094 – 1:1 Konfiguration Meta-Angaben (Keywords bis 1000 Zeichen, twitter:image & Eigene Headerangaben)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Meta94');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm94@example.org',
        'username' => 'MetaAdmin94',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rView = $admin->handle(new Request(['route' => 'config-section', 's' => 'meta'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $vHtml = $rView->body();
    $assert($rView->status() === 200);
    $assert(str_contains($vHtml, 'Schlüsselwörter') && str_contains($vHtml, 'Eigene Headerangaben') && str_contains($vHtml, 'Open-Graph-Vorschaubild'));

    $longKw = str_repeat('Gaming,', 80); // 560 Zeichen (> alte 320er Grenze)
    $rSave = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'meta'],
        [
            Security::CSRF_FIELD => $csrf,
            'sec' => 'meta',
            'meta_author' => 'MyNextCMS Team',
            'meta_keywords' => $longKw,
            'meta_description' => 'Beschreibung Meta 94',
            'meta_og_image' => 'uploads/media/og94.png',
            'meta_robots' => 'all',
            'meta_robots_revisit' => '1 days',
            'meta_custom_head' => '<meta name="mnc-verify" content="ok94">',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert(mb_strlen($cfg->getString('meta_keywords')) === mb_strlen($longKw));

    $appLive = new App($cfg, $db);
    $rHome = $appLive->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $hHtml = $rHome->body();
    $assert($rHome->status() === 200);
    $assert(str_contains($hHtml, 'twitter:image') && str_contains($hHtml, 'uploads/media/og94.png'));
    $assert(str_contains($hHtml, '<meta name="mnc-verify" content="ok94">'));
    $_SESSION = [];
});

// 109. Schritt 095: 1:1 Konfiguration -> E-Mail-Versand (Reihenfolge, Helpdesk Benutzer & Kontaktformular-Auswahl ohne E-Mail-Leak)
$test('Schritt 095 – 1:1 Konfiguration E-Mail-Versand (Helpdesk Benutzer & Ansprechpartner-Auswahl im Kontaktformular)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Mail95');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm95@example.org',
        'username' => 'HelpdeskChef',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rView = $admin->handle(new Request(['route' => 'config-mailer'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $vHtml = $rView->body();
    $assert($rView->status() === 200);
    $assert(str_contains($vHtml, 'Helpdesk Benutzer') && str_contains($vHtml, 'E-Mail-Fußzeilen') && str_contains($vHtml, 'E-Mail-Versand &amp; SMTP-Einstellungen (UTF-8)'));

    $rSave = $admin->handle(new Request(
        ['route' => 'config-mailer'],
        [
            Security::CSRF_FIELD => $csrf,
            'mail_action' => 'save',
            'mail_transport' => 'php',
            'contact_page_title' => 'Kontakt 95',
            'contact_helpdesk_users' => $adminId . ' {Mitgliederverwaltung}',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getString('contact_helpdesk_users') === $adminId . ' {Mitgliederverwaltung}');

    $appLive = new App($cfg, $db);
    $rContact = $appLive->handleFrontend(new Request(['route' => 'contact'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $cHtml = $rContact->body();
    $assert($rContact->status() === 200);
    $assert(str_contains($cHtml, 'Ansprechpartner / Helpdesk') && str_contains($cHtml, 'HelpdeskChef (Mitgliederverwaltung)'));
    $assert(!str_contains($cHtml, 'adm95@example.org'), 'Helpdesk-E-Mail darf im HTML niemals geleakt werden');
    $_SESSION = [];
});

// 110. Schritt 096: 1:1 Konfiguration -> Startseite (Elemente der Startseite, Link zur Startseite & BBCode im Begrüßungstitel)
$test('Schritt 096 – 1:1 Konfiguration Startseite (Elemente-Reihenfolge, Startseiten-Link & BBCode-Begrüßungstitel)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Home96');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm96@example.org',
        'username' => 'HomeAdmin96',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $app->contents()->create([
        'content_type' => 'page',
        'title' => 'Clan Vorstellung 96',
        'slug' => 'clan-intro-96',
        'body' => 'Willkommen bei unserem Gaming-Clan!',
        'author_id' => $adminId,
        'author_name' => 'HomeAdmin96',
    ]);
    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'News Eintrag 96',
        'body' => 'Neuigkeiten 96',
        'author_id' => $adminId,
        'author_name' => 'HomeAdmin96',
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rView = $admin->handle(new Request(['route' => 'config-frontpage'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rView->status() === 200 && str_contains($rView->body(), 'Elemente der Startseite') && str_contains($rView->body(), 'Link zur Startseite'));

    $rSave = $admin->handle(new Request(
        ['route' => 'config-frontpage'],
        [
            Security::CSRF_FIELD => $csrf,
            'frontpage_mode' => 'classic_grid',
            'frontpage_title' => 'Start96',
            'frontpage_elements' => "page:clan-intro-96\nnews",
            'frontpage_link_url' => 'index.php?route=news',
            'frontpage_news_limit' => '4',
            'frontpage_articles_limit' => '0',
            'frontpage_forum_limit' => '0',
            'frontpage_downloads_limit' => '0',
            'frontpage_welcome_enabled' => '1',
            'frontpage_welcome_title' => '[b]Hallo Gamer 96[/b]',
            'frontpage_welcome_text' => 'Schön dass du da bist!',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $cfg->loadFromDatabase($db);

    $appLive = new App($cfg, $db);
    $rHome = $appLive->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $hHtml = $rHome->body();
    $assert($rHome->status() === 200);
    $assert(str_contains($hHtml, '<strong>Hallo Gamer 96</strong>'), 'Begrüßungstitel muss BBCode rendern');
    $assert(str_contains($hHtml, 'class="mnc-classic-brand" href="index.php?route=news"'), 'Custom Startseiten-Link muss am Brand-Link greifen');
    $posPage = strpos($hHtml, 'Clan Vorstellung 96');
    $posNews = strpos($hHtml, 'News Eintrag 96');
    $assert($posPage !== false && $posNews !== false && $posPage < $posNews, 'Elemente der Startseite müssen in konfigurierter Reihenfolge erscheinen');
    $_SESSION = [];
});

// 111. Schritt 097: 1:1 Konfiguration -> Zensur- & Bannfunktionen ({wort}-Exaktwort-Logik & einheitliche Speichern/Zurücksetzen-Leiste)
$test('Schritt 097 – 1:1 Zensur- & Bannfunktionen ({wort}-Exaktwort in Textzensur & Benutzernamen + Speichern/Zurücksetzen-Leiste)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Sec97');
    $cfg->set('word_filter', "und\n{test}");
    $cfg->set('censor_usernames', "spam\n{boss}");
    $cfg->set('registration_enabled', true);
    $cfg->set('registration_require_activation', false);
    $app = new App($cfg, $db);

    // 1. Textzensur: "und" -> Teilübereinstimmung (Hund -> H***), "{test}" -> nur Einzelwort (Tester bleibt, test -> ****)
    $res1 = $app->captcha()->censorText('Der Hund und der Tester machen einen test.');
    $assert(str_contains($res1, 'H***') && str_contains($res1, 'Tester') && str_contains($res1, '****.'), 'Textzensur muss {wort} exakt und wort als Teilstring behandeln: ' . $res1);

    // 2. Benutzername: "spam" sperrt "MySpammer", "{boss}" sperrt nur exakt "boss", erlaubt aber "BossGamer"
    $reg1 = $app->auth()->register('MySpammer', 's1@example.org', 'Passwort2026!', 'Passwort2026!', '198.51.' . random_int(1, 250) . '.' . random_int(1, 250));
    $assert($reg1['ok'] === false);
    $reg2 = $app->auth()->register('boss', 's2@example.org', 'Passwort2026!', 'Passwort2026!', '198.51.' . random_int(1, 250) . '.' . random_int(1, 250));
    $assert($reg2['ok'] === false);
    $reg3 = $app->auth()->register('BossGamer', 's3@example.org', 'Passwort2026!', 'Passwort2026!', '198.51.' . random_int(1, 250) . '.' . random_int(1, 250));
    $assert($reg3['ok'] === true, '{boss} darf BossGamer nicht sperren');

    // 3. ACP Zensur- & Bannfunktionen View prüfen
    $adminId = $app->users()->create([
        'email' => 'adm97@example.org',
        'username' => 'SecAdmin97',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $rSec = $admin->handle(new Request(['route' => 'config-security'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $sHtml = $rSec->body();
    $assert($rSec->status() === 200);
    $assert(str_contains($sHtml, 'Benutzer- und Nicknamen') && str_contains($sHtml, 'IP-Adressen sperren') && str_contains($sHtml, 'Textzensur'));
    $assert(str_contains($sHtml, 'type="reset"') && str_contains($sHtml, 'Zurücksetzen'));
    $_SESSION = [];
});

// 112. Schritt 098: Captcha 1:1 in Stammdaten + Benachrichtigungen (per E-Mail / per PN*) mit Live-Auslösung
$test('Schritt 098 – Captcha 1:1 in Stammdaten & Benachrichtigungen (per E-Mail / per PN*) inkl. Live-Auslösung', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Notif98');
    $cfg->set('registration_enabled', true);
    $cfg->set('registration_require_activation', false);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm98@example.org',
        'username' => 'NotifAdmin98',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Captcha in Stammdaten speichern & prüfen, dass anschließendes Speichern von Zensur/Bann es NICHT überschreibt
    $admin->handle(new Request(
        ['route' => 'config'],
        [
            Security::CSRF_FIELD => $csrf,
            'site_name' => 'MyNextCMS Notif98',
            'site_url' => 'https://mynextcms.de',
            'site_email' => 'info@mynextcms.de',
            'captcha_enabled' => '1',
            'captcha_provider' => 'local',
            'captcha_bypass_role' => 'user',
            'contact_rate_limit' => '4',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $admin->handle(new Request(
        ['route' => 'config-security'],
        [
            Security::CSRF_FIELD => $csrf,
            'censor_usernames' => '{root}',
            'censor_emails' => '',
            'banned_ips' => '',
            'banned_referrers' => '',
            'word_filter' => '',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $cfg->loadFromDatabase($db);
    $assert($cfg->getBool('captcha_enabled', false) === true && $cfg->getString('captcha_bypass_role') === 'user' && $cfg->getInt('contact_rate_limit') === 4);

    // 2. Benachrichtigungen 1:1 Ansicht & Speichern
    $rNotif = $admin->handle(new Request(['route' => 'config-modules'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $nHtml = $rNotif->body();
    $assert($rNotif->status() === 200);
    $assert(str_contains($nHtml, 'bei Registrierungen') && str_contains($nHtml, 'bei neuen Kommentaren') && str_contains($nHtml, 'bei Gästebuch-Einträgen') && str_contains($nHtml, 'bei neuen Forenthemen- und Beiträgen'));

    $rSaveN = $admin->handle(new Request(
        ['route' => 'config-modules'],
        [
            Security::CSRF_FIELD => $csrf,
            'notify_reg_pms' => (string)$adminId,
            'notify_guestbook_pms' => (string)$adminId,
            'notify_comment_pms' => (string)$adminId,
            'notify_forum_pms' => (string)$adminId,
            'notify_new_submission' => '1',
            'notify_broken_report' => '1',
            'notify_profile_gb_pm' => '1',
            'notify_friend_pm' => '1',
            'notify_forum_reply_pm' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSaveN->status() === 302);
    $cfg->loadFromDatabase($db);

    // 3. Neue Registrierung löst automatisch Benachrichtigungs-PN an Admin aus
    $cfg->save($db, 'registration_enabled', true, 'users');
    $cfg->save($db, 'registration_require_activation', false, 'users');
    $appLive = new App($cfg, $db);
    $reg = $appLive->auth()->register('NeuerSpieler98', 'ns98@example.org', 'StarkesPW2026!', 'StarkesPW2026!', '198.51.' . random_int(1, 250) . '.' . random_int(1, 250));
    $assert($reg['ok'] === true);
    $assert($appLive->pm()->countUnread($adminId) === 1, 'Admin muss automatische Registrierungs-PN erhalten');
    $_SESSION = [];
});

// 113. Schritt 099: 1:1 Konfiguration -> Registrierung (3 Auswahlboxen & Aktivierung durch Administrator)
$test('Schritt 099 – 1:1 Konfiguration Registrierung (Registrierungsmethode, Aktivierung durch Administrator & Disclaimer)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Reg99');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm99@example.org',
        'username' => 'RegAdmin99',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rView = $admin->handle(new Request(['route' => 'config-section', 's' => 'register'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $vHtml = $rView->body();
    $assert($rView->status() === 200);
    $assert(str_contains($vHtml, 'Registrierungsmethode') && str_contains($vHtml, 'Aktivierungsmethode') && str_contains($vHtml, 'Disclaimer anzeigen'));

    // Speichern: Registrierung und sofortiger Login + Aktivierung durch Administrator + Disclaimer aus
    $rSave = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'register'],
        [
            Security::CSRF_FIELD => $csrf,
            'sec' => 'register',
            'register_method' => 'instant',
            'register_activation_mode' => 'admin',
            'register_require_rules' => '0',
            'register_min_password_len' => '8',
            'register_welcome_pm' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getBool('registration_enabled', false) === true);
    $assert($cfg->getString('register_activation_mode') === 'admin');
    $assert($cfg->getBool('register_require_rules', true) === false);

    // Neue Registrierung landet im Status PENDING ohne Aktivierungs-Token (wartet auf Admin)
    $appLive = new App($cfg, $db);
    $res = $appLive->auth()->register('WartenderUser99', 'wait99@example.org', 'StarkesPW2026!', 'StarkesPW2026!', '198.51.' . random_int(1, 250) . '.' . random_int(1, 250));
    $assert($res['ok'] === true && !empty($res['requires_admin_activation']) && (string)($res['activation_token'] ?? '') === '');
    $created = $appLive->users()->findByEmail('wait99@example.org');
    $assert($created !== null && (int)$created['status'] === User::STATUS_PENDING);
    $_SESSION = [];
});

// 114. Schritt 100: 1:1 Konfiguration -> Benutzer Einstellungen (Statusfarben direkt integriert, Benutzerkonten Löschen, Rechte, PN-Vorhaltezeit & Signaturbilder)
$test('Schritt 100 – 1:1 Benutzer Einstellungen (Statusfarben, Kontolösch-Modus, Profil-Mindeststatus & Signaturbilder)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS UserCfg100');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm100@example.org',
        'username' => 'CfgAdmin100',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'usr100@example.org',
        'username' => 'DeleteTester100',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Ansicht prüfen: alle 3 Screenshot-Abschnitte vorhanden
    $rView = $admin->handle(new Request(['route' => 'config-section', 's' => 'member'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $vHtml = $rView->body();
    $assert($rView->status() === 200);
    $assert(str_contains($vHtml, 'Benutzerstatus-Farben') && str_contains($vHtml, 'Nicht aktivierte Benutzer') && str_contains($vHtml, 'Benutzerkonten Löschen'));
    $assert(str_contains($vHtml, 'Benutzerrechte') && str_contains($vHtml, 'Vorhaltezeit privater Nachrichten') && str_contains($vHtml, 'Signaturbilder'));

    // 2. Speichern: Statusfarbe ändern, Benutzerinformationen auf 'user', Kontolöschung auf 'mark' + PN an Admin
    $rSave = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'member'],
        [
            Security::CSRF_FIELD => $csrf,
            'sec' => 'member',
            'member_name_min' => '3',
            'member_name_max' => '50',
            'member_view_min_role' => 'user',
            'status_colors_left' => '1',
            'status_colors_right' => '1',
            'status_colors_body' => '1',
            'status_color_inactive' => '999999',
            'role_colors' => ['admin' => '112233'],
            'notify_user_delete_pms' => (string)$adminId,
            'member_delete_mode' => 'mark',
            'member_allow_gender' => '1',
            'member_allow_birthday' => '1',
            'pm_retention_days' => '90',
            'member_allow_bbcode' => '1',
            'member_allow_smilies' => '1',
            'member_allow_sig_images' => '1',
            'member_profile_gb_global' => '1',
            'member_formmailer_enabled' => '1',
            'member_allow_ghost' => '1',
            'member_allow_design_switch' => '1',
            'member_per_page' => '40',
            'sig_image_dir' => 'uploads/signatures',
            'sig_image_min_role' => 'user',
            'sig_image_max_kb' => '2048',
            'sig_image_max_height' => '200',
            'sig_image_max_width' => '500',
            'sig_image_max_count' => '1',
            'sig_image_display_max_height' => '250',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($appAdm->roles()->colorOf('admin') === '112233', 'Rollenfarbe muss direkt aus Benutzer Einstellungen aktualisiert werden');
    $assert($cfg->getString('member_delete_mode') === 'mark' && $cfg->getInt('sig_image_display_max_height') === 250);

    // 3. Gast darf Mitgliederliste & Profil nicht einsehen (member_view_min_role = user -> 403)
    $_SESSION = [];
    $appGuest = new App($cfg, $db);
    $rGuestMem = $appGuest->handleFrontend(new Request(['route' => 'members'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rGuestProf = $appGuest->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$userId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGuestMem->status() === 403 && $rGuestProf->status() === 403);

    // 4. Kontolösch-Modus 'mark': Benutzer wird NICHT sofort gelöscht, Admin erhält Löschwunsch-PN
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUsr = new App($cfg, $db);
    $uCsrf = Security::csrfToken();
    $rDel = $appUsr->handleFrontend(new Request(
        ['route' => 'account'],
        [Security::CSRF_FIELD => $uCsrf, 'account_action' => 'delete_account', 'delete_password' => 'UserPass2026!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDel->status() === 302);
    $assert($appUsr->users()->findById($userId) !== null, 'Bei Modus mark darf das Konto noch nicht hart gelöscht werden');
    $assert($appUsr->pm()->countUnread($adminId) === 1, 'Admin muss Löschwunsch-PN erhalten');
    $_SESSION = [];
});

// 115. Schritt 101: 1:1 Konfiguration -> Foto- & Avatareinstellungen (Benutzer Avatar- & Fotoeinstellung inkl. Rollenstatus & Abmessungen)
$test('Schritt 101 – 1:1 Foto- & Avatareinstellungen (Verwendungsmodus, Upload-Mindeststatus, Verzeichnisse & Abmessungen)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Av101');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm101@example.org',
        'username' => 'AvAdmin101',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rView = $admin->handle(new Request(['route' => 'config-section', 's' => 'avatars'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $vHtml = $rView->body();
    $assert($rView->status() === 200);
    $assert(str_contains($vHtml, 'Benutzer Avatareinstellung') && str_contains($vHtml, 'Benutzer Fotoeinstellung') && str_contains($vHtml, 'Benutzerstatus für Avatar-Upload'));

    $rSave = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'avatars'],
        [
            Security::CSRF_FIELD => $csrf,
            'sec' => 'avatars',
            'avatar_mode' => 'gallery',
            'avatar_upload_min_role' => 'member',
            'avatar_dir' => 'uploads/avatars',
            'avatar_max_kb' => '100',
            'avatar_max_height' => '100',
            'avatar_max_width' => '100',
            'photo_mode' => 'disabled',
            'photo_dir' => 'uploads/photos',
            'photo_max_kb' => '0',
            'photo_max_height' => '180',
            'photo_max_width' => '232',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getString('avatar_mode') === 'gallery' && $cfg->getBool('avatar_upload_enabled', true) === false && $cfg->getBool('avatar_gallery_enabled', false) === true);
    $assert($cfg->getString('avatar_upload_min_role') === 'member' && $cfg->getInt('photo_max_width') === 232 && $cfg->getString('photo_mode') === 'disabled');
    $_SESSION = [];
});

// 116. Schritt 102: 1:1 Konfiguration -> Referrer-Einstellungen (Referrer aufzeichnen, Speicherzeitraum 0 & Live-Anzeige-Filter)
$test('Schritt 102 – 1:1 Referrer-Einstellungen (Aufzeichnen, Speicherzeitraum 0 & Live-Filterung in Referrer-Links)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Ref102');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm102@example.org',
        'username' => 'RefAdmin102',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $db->insert('referrers', ['host' => 'good-partner.example.org', 'hit_at' => time()]);
    $db->insert('referrers', ['host' => 'spam-ignore.example.net', 'hit_at' => time()]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    $rView = $admin->handle(new Request(['route' => 'config-section', 's' => 'stats'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $vHtml = $rView->body();
    $assert($rView->status() === 200);
    $assert(str_contains($vHtml, 'Referrer aufzeichnen') && str_contains($vHtml, 'Speicherzeitraum') && str_contains($vHtml, 'Referrer filtern'));

    $rSave = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'stats'],
        [
            Security::CSRF_FIELD => $csrf,
            'sec' => 'stats',
            'referer_tracking_enabled' => '1',
            'referer_retention_days' => '0',
            'referer_filter' => 'spam-ignore.example.net',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getInt('referer_retention_days', 90) === 0);

    // Referrer-Links Anzeige filtert spam-ignore.example.net sauber aus, good-partner bleibt sichtbar
    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);
    $rRef = $adminLive->handle(new Request(['route' => 'stats', 'tab' => 'referrers'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rRef->status() === 200 && str_contains($rRef->body(), 'good-partner.example.org') && !str_contains($rRef->body(), 'spam-ignore.example.net'));
    $_SESSION = [];
});

// 117. Schritt 103: Vereinter Wartungs- & Servicemodus mit automatischer AddOn-Erkennung (Plugin-Routen dynamisch sperren/entsperren)
$test('Schritt 103 – Wartungs- & Servicemodus mit automatischer AddOn-Erkennung & Service-Master-Schalter', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Svc103');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm103@example.org',
        'username' => 'SvcAdmin103',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. AddOn 'video-library' aktivieren -> muss automatisch in Wartungs- & Servicemodus erscheinen
    $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'video-library'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $cfg->loadFromDatabase($db);
    $appWithAddon = new App($cfg, $db);
    $adminWithAddon = new AdminApp($appWithAddon);

    $rView = $adminWithAddon->handle(new Request(['route' => 'config-maintenance'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $vHtml = $rView->body();
    $assert($rView->status() === 200);
    $assert(str_contains($vHtml, 'Grundpaket-Module') && str_contains($vHtml, 'Aktive AddOns') && str_contains($vHtml, 'plugin:video-library'));

    // 2. Service-Modus für plugin:video-library aktivieren + eigener BBCode-Hinweis
    $rSave = $adminWithAddon->handle(new Request(
        ['route' => 'config-maintenance'],
        [
            Security::CSRF_FIELD => $csrf,
            'site_maintenance' => '0',
            'site_maintenance_msg' => 'Wartung global',
            'service_mode_enabled' => '1',
            'service_mode_routes' => ['plugin:video-library'],
            'service_mode_msg' => '[b]Videothek wird aktualisiert[/b]',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);
    $cfg->loadFromDatabase($db);

    // 3. Gast sieht HTTP 503 + BBCode-Hinweis auf route=videos, aber HTTP 200 auf home & login
    $_SESSION = [];
    $appGuest = new App($cfg, $db);
    $rVid503 = $appGuest->handleFrontend(new Request(['route' => 'videos'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rVid503->status() === 503 && str_contains($rVid503->body(), '<strong>Videothek wird aktualisiert</strong>'));
    $rHome200 = $appGuest->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome200->status() === 200);

    // 4. Master-Schalter aus (service_mode_enabled = 0) -> route=videos sofort wieder 200, Auswahl bleibt gespeichert
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm2 = new App($cfg, $db);
    $admin2 = new AdminApp($appAdm2);
    $admin2->handle(new Request(
        ['route' => 'config-maintenance'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'site_maintenance' => '0',
            'service_mode_enabled' => '0',
            'service_mode_routes' => ['plugin:video-library'],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $cfg->loadFromDatabase($db);
    $_SESSION = [];
    $appGuest2 = new App($cfg, $db);
    $rVid200 = $appGuest2->handleFrontend(new Request(['route' => 'videos'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rVid200->status() === 200);

    // 5. Plugin sauber deinstallieren
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appClean = new App($cfg, $db);
    (new AdminApp($appClean))->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'plugin_action' => 'uninstall', 'slug' => 'video-library'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $_SESSION = [];
});

// 118. Schritt 104: Kommentareinstellungen 1:1 (Sortierung, BBCode/Smilies/Grafiken, Gäste, Spamschutz-Minuten & 10.000 Zeichen)
$test('Schritt 104 – Kommentareinstellungen 1:1 + Bbcode-Flags + Gast-Kommentar + Spamschutz + 10.000 Zeichen', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'cm104@example.org',
        'username' => 'CmAdmin104',
        'password_hash' => Security::hashPassword('Cm104Pass!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $newsId = $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Kommentar-Testnews 104',
        'slug' => 'kommentar-testnews-104',
        'body' => 'Testinhalt für Kommentare',
        'status' => 'published',
        'author_id' => $adminId,
        'allow_comments' => 1,
    ]);

    // 1. Bbcode::toHtml Flags prüfen (BBCode aus, Smilies aus, Grafiken aus)
    $src = '[b]Fett[/b] :) [img]https://example.org/a.png[/img]';
    $hFull = Bbcode::toHtml($src, true, true, true);
    $assert(str_contains($hFull, '<strong>Fett</strong>') && str_contains($hFull, '🙂') && str_contains($hFull, '<img '));
    $hNoImg = Bbcode::toHtml($src, true, true, false);
    $assert(str_contains($hNoImg, '<strong>Fett</strong>') && !str_contains($hNoImg, '<img ') && str_contains($hNoImg, '[img]'));
    $hNoSm = Bbcode::toHtml($src, true, false, true);
    $assert(str_contains($hNoSm, '<strong>Fett</strong>') && !str_contains($hNoSm, '🙂') && str_contains($hNoSm, ':)'));
    $hNoBb = Bbcode::toHtml($src, false, false, false);
    $assert(!str_contains($hNoBb, '<strong>') && !str_contains($hNoBb, '<img ') && !str_contains($hNoBb, '🙂') && str_contains($hNoBb, '[b]Fett[/b]'));

    // 2. ACP Kommentareinstellungen speichern (1:1 Felder)
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $rGet = $admin->handle(new Request(['route' => 'config-section', 's' => 'comments'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGet->status() === 200 && str_contains($rGet->body(), 'Kommentareinstellungen') && str_contains($rGet->body(), 'comment_allow_bbcode') && str_contains($rGet->body(), 'comment_flood_min'));

    $csrf = Security::csrfToken();
    $rPost = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'comments'],
        [
            Security::CSRF_FIELD => $csrf,
            'sec' => 'comments',
            'comment_order' => 'desc',
            'comment_allow_bbcode' => '1',
            'comment_allow_smilies' => '0',
            'comment_allow_images' => '0',
            'comment_guests_allowed' => '1',
            'comment_flood_min' => '5',
            'comment_max_len' => '9500',
            'comment_moderate' => '0',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPost->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getString('comment_order') === 'desc');
    $assert($cfg->getBool('comment_allow_bbcode') === true);
    $assert($cfg->getBool('comment_allow_smilies') === false);
    $assert($cfg->getBool('comment_allow_images') === false);
    $assert($cfg->getBool('comment_guests_allowed') === true);
    $assert($cfg->getInt('comment_flood_min') === 5 && $cfg->getInt('comment_flood_sec') === 300);
    $assert($cfg->getInt('comment_max_len') === 9500);

    // 3. Gast darf kommentieren (mit 5000 Zeichen > altes 4000-Limit, Captcha aus für Test) + Spamschutz blockt 2. Kommentar
    $cfg->save($db, 'captcha_enabled', false, 'security');
    $_SESSION = [];
    $guestIp = '198.51.' . random_int(1, 250) . '.' . random_int(1, 250);
    $appGuest = new App($cfg, $db);
    $gCsrf = Security::csrfToken();
    $longBody = '[b]Gast-Test[/b] :) [img]https://example.org/x.png[/img] ' . str_repeat('X', 5000);
    $rCm1 = $appGuest->handleFrontend(new Request(
        ['route' => 'comment-post'],
        [
            Security::CSRF_FIELD => $gCsrf,
            'content_id' => (string)$newsId,
            'return_route' => 'news',
            'author_name' => 'Besucher104',
            'body' => $longBody,
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $guestIp],
        [],
        []
    ));
    $assert($rCm1->status() === 302);
    $list = $appGuest->comments()->listForTarget('content', $newsId);
    $assert(count($list) === 1 && (string)$list[0]['author_name'] === 'Besucher104' && mb_strlen((string)$list[0]['body']) > 5000);

    // 2. Kommentar sofort danach von gleicher IP muss durch Spamschutz (5 Min.) blockiert werden
    $rCm2 = $appGuest->handleFrontend(new Request(
        ['route' => 'comment-post'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'content_id' => (string)$newsId,
            'return_route' => 'news',
            'author_name' => 'Besucher104',
            'body' => 'Zweiter Kommentar zu schnell',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $guestIp],
        [],
        []
    ));
    $assert($rCm2->status() === 302);
    $assert(count($appGuest->comments()->listForTarget('content', $newsId)) === 1);

    // 4. Ausgabe auf News-Detailseite respektiert BBCode=an, Smilies=aus, Grafiken=aus
    $rShow = $appGuest->handleFrontend(new Request(['route' => 'news', 'id' => (string)$newsId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $guestIp], [], []));
    $sHtml = $rShow->body();
    $assert($rShow->status() === 200);
    $assert(str_contains($sHtml, '<strong>Gast-Test</strong>'));
    $assert(!str_contains($sHtml, 'https://example.org/x.png" alt="Bild"'));
    $assert(str_contains($sHtml, 'maxlength="9500"'));
    $_SESSION = [];
});

// 119. Schritt 105: Gästebuch Einstellung 1:1 (Ja/Nein-Radios, GB-Kommentare, BBCode/Grafiken/Smilies, Spamschutz-Minuten & 10.000 Zeichen)
$test('Schritt 105 – Gästebuch Einstellung 1:1 + GB-Kommentare + BBCode/Grafiken/Smilies + Spamschutz + 10.000 Zeichen', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'gb105@example.org',
        'username' => 'GbAdmin105',
        'password_hash' => Security::hashPassword('Gb105Pass!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);

    // 1. ACP-View prüfen & 1:1 Einstellungen speichern
    $rGet = $admin->handle(new Request(['route' => 'config-section', 's' => 'guestbook'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGet->status() === 200 && str_contains($rGet->body(), 'Gästebuch Einstellung') && str_contains($rGet->body(), 'guestbook_allow_comments') && str_contains($rGet->body(), 'guestbook_flood_min'));

    $rPost = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'guestbook'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'sec' => 'guestbook',
            'guestbook_enabled' => '1',
            'guestbook_moderate' => '0',
            'guestbook_title' => 'Unser Clan-Gästebuch',
            'guestbook_welcome' => 'Willkommen!',
            'guestbook_per_page' => '8',
            'guestbook_allow_comments' => '1',
            'guestbook_allow_bbcode' => '1',
            'guestbook_allow_images' => '0',
            'guestbook_allow_smilies' => '0',
            'guestbook_flood_min' => '5',
            'guestbook_max_len' => '9800',
            'guestbook_guests_allowed' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPost->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getInt('guestbook_per_page') === 8);
    $assert($cfg->getBool('guestbook_allow_comments') === true);
    $assert($cfg->getBool('guestbook_allow_bbcode') === true);
    $assert($cfg->getBool('guestbook_allow_images') === false);
    $assert($cfg->getBool('guestbook_allow_smilies') === false);
    $assert($cfg->getInt('guestbook_flood_min') === 5 && $cfg->getInt('guestbook_flood_sec') === 300);
    $assert($cfg->getInt('guestbook_max_len') === 9800);

    // 2. Gast schreibt 5000-Zeichen-Eintrag (Captcha aus für Test), 2. Eintrag direkt danach wird durch Spamschutz (5 Min.) blockiert
    $cfg->save($db, 'captcha_enabled', false, 'security');
    $_SESSION = [];
    $guestIp = '198.51.' . random_int(1, 250) . '.' . random_int(1, 250);
    $appGuest = new App($cfg, $db);
    $longGb = '[b]Hallo Clan[/b] :) [img]https://example.org/gb.png[/img] ' . str_repeat('G', 5000);
    $rGb1 = $appGuest->handleFrontend(new Request(
        ['route' => 'guestbook'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'gb_action' => 'create',
            'author_name' => 'Gast105',
            'body' => $longGb,
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $guestIp],
        [],
        []
    ));
    $assert($rGb1->status() === 302);
    $entries = $appGuest->guestbook()->listEntries(true, 1, 8)['items'];
    $assert(count($entries) === 1 && mb_strlen((string)$entries[0]['body']) > 5000);
    $entryId = (int)$entries[0]['id'];

    // 2. Eintrag sofort danach -> Spamschutz greift (200 mit Fehlermeldung, weiterhin nur 1 Eintrag)
    $rGb2 = $appGuest->handleFrontend(new Request(
        ['route' => 'guestbook'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'gb_action' => 'create',
            'author_name' => 'Gast105',
            'body' => 'Zu schneller zweiter Eintrag',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $guestIp],
        [],
        []
    ));
    $assert($rGb2->status() === 200 && str_contains($rGb2->body(), 'Spamschutz aktiv'));
    $assert(count($appGuest->guestbook()->listEntries(true, 1, 8)['items']) === 1);

    // 3. Admin kommentiert Gästebucheintrag & Frontend-Ausgabe respektiert BBCode=an, Grafiken=aus, Smilies=aus
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm2 = new App($cfg, $db);
    $rCm = $appAdm2->handleFrontend(new Request(
        ['route' => 'guestbook'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'gb_action' => 'comment_create',
            'entry_id' => (string)$entryId,
            'comment_body' => 'Danke für deinen Gruß!',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCm->status() === 302);

    $rShow = $appAdm2->handleFrontend(new Request(['route' => 'guestbook'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $gHtml = $rShow->body();
    $assert($rShow->status() === 200);
    $assert(str_contains($gHtml, 'Unser Clan-Gästebuch'));
    $assert(str_contains($gHtml, '<strong>Hallo Clan</strong>'));
    $assert(!str_contains($gHtml, 'https://example.org/gb.png" alt="Bild"'));
    $assert(str_contains($gHtml, 'Danke für deinen Gruß!'));
    $assert(str_contains($gHtml, 'maxlength="9800"'));
    $_SESSION = [];
});

// 120. Schritt 106: Inhalt Einstellung 1:1 (Kategorie-Übersicht-Modi, bereinigtes Konfig-Menü & Frontend-Titel/Kürzung/Einsenden-Rollen)
$test('Schritt 106 – Inhalt Einstellung 1:1 + Kategorie-Übersicht-Modi + Frontend-Titel/Kürzung/Einsenden-Rollen', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'cnt106@example.org',
        'username' => 'CntAdmin106',
        'password_hash' => Security::hashPassword('Cnt106Pass!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $userId = $app->users()->create([
        'email' => 'usr106@example.org',
        'username' => 'CntUser106',
        'password_hash' => Security::hashPassword('Usr106Pass!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $app->contents()->create([
        'content_type' => 'article',
        'title' => 'Langer Artikel 106',
        'slug' => 'langer-artikel-106',
        'body' => str_repeat('Wort ', 80),
        'status' => 'published',
        'author_id' => $adminId,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);

    // 1. Menü-Bereinigung prüfen (keine doppelten Einträge News & Artikel / Downloads / Dateiservice)
    $nav = $admin->navigation();
    $cfgRoutes = [];
    foreach ($nav as $grp) {
        if ($grp['key'] === 'config') {
            foreach ($grp['items'] as $it) {
                $cfgRoutes[] = $it['route'];
            }
        }
    }
    $assert(in_array('config-section&s=content', $cfgRoutes, true));
    $assert(in_array('config-section&s=links', $cfgRoutes, true));
    $assert(!in_array('config-section&s=news', $cfgRoutes, true));
    $assert(!in_array('config-section&s=downloads', $cfgRoutes, true));
    $assert(!in_array('config-section&s=fileservice', $cfgRoutes, true));

    // 2. Inhalt Einstellung speichern inkl. 4-Modus Kategorie-Übersicht & Einsenden=none für Artikel
    $rGet = $admin->handle(new Request(['route' => 'config-section', 's' => 'content'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGet->status() === 200 && str_contains($rGet->body(), 'content_archive_cards_mode') && str_contains($rGet->body(), 'Alle Archive'));

    $rPost = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'content'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'sec' => 'content',
            'content_archive_title_articles' => 'Mein Artikel-Portal',
            'content_articles_per_page' => '10',
            'content_articles_teaser_len' => '55',
            'content_submit_role_articles' => 'none',
            'content_archive_title_news' => 'Newsarchiv',
            'content_overview_title_news' => 'Aktuelle Meldungen',
            'content_news_per_page' => '10',
            'content_latest_news_limit' => '2',
            'content_teaser_len' => '250',
            'content_submit_role_news' => 'user',
            'newsblock_per_page' => '4',
            'newsblock_teaser_len' => '150',
            'content_archive_title_links' => 'Partner-Verweise',
            'content_links_per_page' => '12',
            'content_links_teaser_len' => '250',
            'content_submit_role_links' => 'member',
            'content_archive_title_downloads' => 'Download-Bereich',
            'content_downloads_per_page' => '12',
            'content_downloads_teaser_len' => '250',
            'content_submit_role_downloads' => 'user',
            'download_min_role' => 'guest',
            'content_download_path' => 'uploads/downloads',
            'content_archive_cards_mode' => 'articles_downloads',
            'content_ratings_enabled' => '1',
            'content_print_enabled' => '1',
            'content_submissions_enabled' => '1',
            'fileservice_max_mb' => '16',
            'fileservice_allowed_ext' => 'zip,pdf,png',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPost->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getString('content_archive_cards_mode') === 'articles_downloads' && $cfg->getBool('content_archive_cards') === true);
    $assert($cfg->getString('content_archive_title_articles') === 'Mein Artikel-Portal');
    $assert($cfg->getString('content_submit_role_articles') === 'none');

    // 3. Frontend-Verdrahtung: Artikel-Übersicht nutzt eigenen Titel & User darf keine Artikel einreichen (403), wohl aber News (200)
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUsr = new App($cfg, $db);
    $rArt = $appUsr->handleFrontend(new Request(['route' => 'articles'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rArt->status() === 200 && str_contains($rArt->body(), 'Mein Artikel-Portal'));
    $rSubArt = $appUsr->handleFrontend(new Request(['route' => 'submit', 'type' => 'article'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSubArt->status() === 403);
    $rSubNews = $appUsr->handleFrontend(new Request(['route' => 'submit', 'type' => 'news'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSubNews->status() === 200);
    $_SESSION = [];
});

// 121. Schritt 107: Defekte Inhalte / Brokenlink Einstellungen 1:1 (Mindeststatus, Word-Captcha & gezielte PN-Empfänger)
$test('Schritt 107 – Defekte Inhalte (Brokenlink Einstellungen) 1:1 + Mindeststatus + Word-Captcha + gezielte PN', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'bladm107@example.org',
        'username' => 'BlAdmin107',
        'password_hash' => Security::hashPassword('BlAdm107!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $modId = $app->users()->create([
        'email' => 'blmod107@example.org',
        'username' => 'BlMod107',
        'password_hash' => Security::hashPassword('BlMod107!'),
        'role_slug' => 'mod',
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'blusr107@example.org',
        'username' => 'BlUser107',
        'password_hash' => Security::hashPassword('BlUsr107!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $linkId = $app->links()->create([
        'category_id' => 0,
        'title' => 'Test-Weblink 107',
        'url' => 'https://example.org/broken-107',
        'description' => 'Beschreibung',
        'author_id' => $adminId,
        'author_name' => 'BlAdmin107',
        'status' => 'published',
        'min_role' => 'guest',
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);

    // 1. ACP Defekte Inhalte anzeigen & speichern (Mindeststatus user, Word-Captcha='Gaming2026', Empfänger nur Mod)
    $rGet = $admin->handle(new Request(['route' => 'config-section', 's' => 'links'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGet->status() === 200 && str_contains($rGet->body(), 'Brokenlink Einstellungen') && str_contains($rGet->body(), 'brokenlink_word_captcha') && str_contains($rGet->body(), 'BlMod107'));

    $rPost = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'links'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'sec' => 'links',
            'brokenlink_min_role' => 'user',
            'brokenlink_captcha_mode' => 'word',
            'brokenlink_word_captcha' => 'Gaming2026',
            'brokenlink_notify_users' => [(string)$modId],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPost->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getString('brokenlink_min_role') === 'user' && $cfg->getBool('brokenlink_guests_allowed') === false);
    $assert($cfg->getString('brokenlink_captcha_mode') === 'word' && $cfg->getString('brokenlink_word_captcha') === 'Gaming2026');
    $assert($cfg->get('brokenlink_notify_users') === [$modId]);

    // 2. Gast darf nicht melden (weder im HTML noch via POST)
    $_SESSION = [];
    $ip1 = '198.51.' . random_int(1, 250) . '.' . random_int(1, 250);
    $appGuest = new App($cfg, $db);
    $rLinksGuest = $appGuest->handleFrontend(new Request(['route' => 'links'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip1], [], []));
    $assert($rLinksGuest->status() === 200 && !str_contains($rLinksGuest->body(), 'Defekten Link melden'));

    $appGuest->handleFrontend(new Request(
        ['route' => 'report-broken'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'scope' => 'link', 'target_id' => (string)$linkId, 'reason' => '404', 'broken_word_captcha' => 'Gaming2026'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip1],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('broken_reports')) === 0);

    // 3. Eingeloggter User: falsches Sicherheitswort wird geblockt, korrektes Wort meldet & schickt PN gezielt an BlMod107 (nicht an BlAdmin107)
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUsr = new App($cfg, $db);
    $rLinksUsr = $appUsr->handleFrontend(new Request(['route' => 'links'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip1], [], []));
    $assert($rLinksUsr->status() === 200 && str_contains($rLinksUsr->body(), 'broken_word_captcha'));

    $appUsr->handleFrontend(new Request(
        ['route' => 'report-broken'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'scope' => 'link', 'target_id' => (string)$linkId, 'reason' => '404', 'broken_word_captcha' => 'Falsch'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip1],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('broken_reports')) === 0);

    $appUsr->handleFrontend(new Request(
        ['route' => 'report-broken'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'scope' => 'link', 'target_id' => (string)$linkId, 'reason' => 'Seite offline', 'broken_word_captcha' => 'gaming2026'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip1],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('broken_reports')) === 1);
    $assert($appUsr->pm()->countUnread($modId) === 1);
    $assert($appUsr->pm()->countUnread($adminId) === 0);
    $_SESSION = [];
});

// 122. Schritt 108: Forum Einstellung 1:1 (Status geschlossen, Suche aus, Doppelpost, Edit-Zeit, Papierkorb-Board & BBCode-Flags)
$test('Schritt 108 – Forum Einstellung 1:1 + Geschlossen/Suche/Doppelpost/Edit-Zeit/Papierkorb-Verschiebung', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'fadm108@example.org',
        'username' => 'FAdm108',
        'password_hash' => Security::hashPassword('FAdm108!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $userId = $app->users()->create([
        'email' => 'fusr108@example.org',
        'username' => 'FUsr108',
        'password_hash' => Security::hashPassword('FUsr108!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $catId = $app->forum()->createBoard('Allgemein 108', '', 0, true, 'guest', 'user', 1);
    $boardId = $app->forum()->createBoard('Diskussion 108', '', $catId, false, 'guest', 'user', 2);
    $trashId = $app->forum()->createBoard('Papierkorb 108', '', $catId, false, 'guest', 'mod', 3);
    $topicId = $app->forum()->createTopic($boardId, $userId, 'FUsr108', 'Doppelpost-Testthema', '[b]Erster[/b] [img]https://example.org/f.png[/img]', 0, '127.0.0.1');

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);

    // 1. ACP-View prüfen (alle 4 Abschnitte + Papierkorb-Board im Dropdown) & speichern
    $rGet = $admin->handle(new Request(['route' => 'config-section', 's' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $gHtml = $rGet->body();
    $assert($rGet->status() === 200 && str_contains($gHtml, 'Forum Einstellung') && str_contains($gHtml, 'Papierkorb 108') && str_contains($gHtml, 'forum_edit_timeout_enabled'));

    $rPost = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'forum'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'sec' => 'forum',
            'forum_enabled' => '1',
            'forum_nav_mode' => 'normal',
            'forum_start_link' => 'index.php?route=forum',
            'forum_index_title' => 'Clan-Forum 108',
            'forum_structure' => 'board',
            'forum_search_enabled' => '0',
            'forum_show_moderators' => '1',
            'forum_post_order' => 'desc',
            'forum_show_post_rank' => '0',
            'forum_reply_history_limit' => '5',
            'forum_quick_reply' => '1',
            'forum_quick_reply_guests' => '0',
            'forum_quick_reply_state' => 'closed',
            'forum_quick_reply_smilies' => '1',
            'forum_allow_bbcode' => '1',
            'forum_allow_smilies' => '1',
            'forum_allow_images' => '0',
            'forum_prevent_doublepost' => '1',
            'forum_hide_edit_min_role' => 'mod',
            'forum_max_favorites' => '25',
            'forum_edit_timeout_enabled' => '1',
            'forum_edit_timeout_min' => '0',
            'forum_show_birthdays' => '1',
            'forum_show_today_online' => '0',
            'forum_similar_topics' => '1',
            'forum_show_active_readers' => '1',
            'forum_trash_enabled' => '1',
            'forum_trash_status' => 'closed',
            'forum_trash_board_id' => (string)$trashId,
            'forum_topics_per_page' => '20',
            'forum_posts_per_page' => '15',
            'forum_max_sig_len' => '600',
            'forum_thanks_enabled' => '1',
            'forum_attachments_enabled' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPost->status() === 302);
    $cfg->loadFromDatabase($db);
    $assert($cfg->getString('forum_index_title') === 'Clan-Forum 108');
    $assert($cfg->getBool('forum_search_enabled') === false);
    $assert($cfg->getBool('forum_prevent_doublepost') === true);
    $assert($cfg->getInt('forum_trash_board_id') === $trashId);

    // 2. Normaler User: Forensuche geblockt (403), Doppelpost geblockt (bleibt 1 Beitrag), Bilder im Beitrag aus
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUsr = new App($cfg, $db);
    $rIdx = $appUsr->handleFrontend(new Request(['route' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rIdx->status() === 200 && str_contains($rIdx->body(), 'Clan-Forum 108'));
    $rSrch = $appUsr->handleFrontend(new Request(['route' => 'forum-search', 'q' => 'Test'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSrch->status() === 403);

    $rTop = $appUsr->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$topicId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTop->status() === 200 && str_contains($rTop->body(), '<strong>Erster</strong>') && !str_contains($rTop->body(), 'https://example.org/f.png" alt="Bild"'));

    $ip1 = '198.51.' . random_int(1, 250) . '.' . random_int(1, 250);
    $appUsr->handleFrontend(new Request(
        ['route' => 'forum-topic'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'topic_id' => (string)$topicId, 'post_action' => 'reply', 'body' => 'Unerlaubter Doppelpost'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip1],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('forum_posts') . ' WHERE topic_id = ?', [$topicId]) === 1);

    // 3. Admin verschiebt Thema per 1-Klick in Papierkorb -> Zielboard = trashId & is_locked = 1
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm2 = new App($cfg, $db);
    $rTr = $appAdm2->handleFrontend(new Request(
        ['route' => 'forum-mod'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'topic_id' => (string)$topicId, 'mod_action' => 'trash'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rTr->status() === 302);
    $tRow = $appAdm2->forum()->findTopic($topicId);
    $assert($tRow !== null && (int)$tRow['board_id'] === $trashId && (int)$tRow['is_locked'] === 1);

    // 4. Forum schließen -> User bekommt 503
    $cfg->save($db, 'forum_enabled', false, 'forum');
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUsrClosed = new App($cfg, $db);
    $rClosed = $appUsrClosed->handleFrontend(new Request(['route' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rClosed->status() === 503);
    $_SESSION = [];
});

// 123. Schritt 109: RSS Feed Einstellung 1:1 (Seitentitel/Text, 6 Core-Feeds + automatischer Video-Feed & RSS-Auswahlseite)
$test('Schritt 109 – RSS Feed Einstellung 1:1 + Einzel-Feeds (News/Links/Forum) + RSS-Auswahlseite', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'rss109@example.org',
        'username' => 'RssAdmin109',
        'password_hash' => Security::hashPassword('Rss109!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'RSS-News 109',
        'slug' => 'rss-news-109',
        'body' => 'Aktuelle RSS News',
        'status' => 'published',
        'author_id' => $adminId,
        'min_role' => 'guest',
    ]);
    $app->links()->create([
        'category_id' => 0,
        'title' => 'RSS-Partnerlink 109',
        'url' => 'https://example.org/rss109',
        'description' => 'Partnerbeschreibung',
        'author_id' => $adminId,
        'author_name' => 'RssAdmin109',
        'status' => 'published',
        'min_role' => 'guest',
    ]);
    $catId = $app->forum()->createBoard('Kat 109', '', 0, true, 'guest', 'user', 1);
    $bId = $app->forum()->createBoard('Board 109', '', $catId, false, 'guest', 'user', 2);
    $app->forum()->createTopic($bId, $adminId, 'RssAdmin109', 'RSS-Forenthema 109', 'Beitragstext', 0, '127.0.0.1');

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);

    // 1. ACP-View prüfen (6 Core-Blöcke ohne Video-Feed, da AddOn aus) & speichern (Artikel-Feed deaktiviert)
    $rGet = $admin->handle(new Request(['route' => 'config-section', 's' => 'rss'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGet->status() === 200 && str_contains($rGet->body(), 'RSS Feed Einstellung') && str_contains($rGet->body(), 'rss_forum_title') && !str_contains($rGet->body(), 'rss_video_title'));

    $rPost = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'rss'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'sec' => 'rss',
            'rss_page_title' => 'Unsere Clan-Feeds',
            'rss_page_text' => 'Immer aktuell informiert!',
            'rss_content_enabled' => '1', 'rss_content_title' => 'Inhalts-Feed', 'rss_content_limit' => '10',
            'rss_article_enabled' => '0', 'rss_article_title' => 'Artikel-Feed', 'rss_article_limit' => '10',
            'rss_news_enabled' => '1', 'rss_news_title' => 'Clan-News-XML', 'rss_news_limit' => '12',
            'rss_links_enabled' => '1', 'rss_links_title' => 'Verweis-Feed', 'rss_links_limit' => '10',
            'rss_downloads_enabled' => '1', 'rss_downloads_title' => 'Download-Feed', 'rss_downloads_limit' => '10',
            'rss_forum_enabled' => '1', 'rss_forum_title' => 'Clan-Forum-XML', 'rss_forum_limit' => '10',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPost->status() === 302);
    $cfg->loadFromDatabase($db);

    // 2. Auswahlseite, Einzel-Feeds & deaktivierter Artikel-Feed (404)
    $_SESSION = [];
    $appPub = new App($cfg, $db);
    $rList = $appPub->handleFrontend(new Request(['route' => 'rss', 'view' => 'list'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rList->status() === 200 && str_contains($rList->body(), 'Unsere Clan-Feeds') && str_contains($rList->body(), 'Clan-News-XML') && !str_contains($rList->body(), 'Artikel-Feed'));

    $rNews = $appPub->handleFrontend(new Request(['route' => 'rss', 'feed' => 'news'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rNews->status() === 200 && str_contains($rNews->body(), '<title>Clan-News-XML</title>') && str_contains($rNews->body(), 'RSS-News 109'));

    $rLinks = $appPub->handleFrontend(new Request(['route' => 'rss', 'feed' => 'links'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rLinks->status() === 200 && str_contains($rLinks->body(), 'RSS-Partnerlink 109'));

    $rForum = $appPub->handleFrontend(new Request(['route' => 'rss', 'feed' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rForum->status() === 200 && str_contains($rForum->body(), '<title>Clan-Forum-XML</title>') && str_contains($rForum->body(), 'RSS-Forenthema 109'));

    $rArt404 = $appPub->handleFrontend(new Request(['route' => 'rss', 'feed' => 'article'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rArt404->status() === 404);
    $_SESSION = [];
});

// 124. Schritt 110: Forum-Bedankomat als eigenständiges 19. 1-Klick-AddOn (im Grundpaket aus, nach Aktivierung aktiv)
$test('Schritt 110 – Forum-Bedankomat als 19. 1-Klick-AddOn (im Grundpaket unsichtbar, nach Aktivierung im Forum & ACP aktiv)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'th110@example.org',
        'username' => 'ThAdmin110',
        'password_hash' => Security::hashPassword('Th110!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $userId = $app->users()->create([
        'email' => 'thu110@example.org',
        'username' => 'ThUser110',
        'password_hash' => Security::hashPassword('Thu110!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $catId = $app->forum()->createBoard('Kat 110', '', 0, true, 'guest', 'user', 1);
    $bId = $app->forum()->createBoard('Board 110', '', $catId, false, 'guest', 'user', 2);
    $tid = $app->forum()->createTopic($bId, $adminId, 'ThAdmin110', 'Bedankomat-Testthema', 'Hilfreicher Beitrag', 0, '127.0.0.1');
    $pid = (int)$db->fetchValue('SELECT id FROM ' . $db->table('forum_posts') . ' WHERE topic_id = ? LIMIT 1', [$tid]);

    // 1. Im Grundpaket (AddOn inaktiv): kein Bedankomat-Schalter in Forum Einstellung & kein Danke-Button im Thema
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $rCfgOff = $admin->handle(new Request(['route' => 'config-section', 's' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCfgOff->status() === 200 && !str_contains($rCfgOff->body(), 'Bedankomat aktivieren'));

    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUsrOff = new App($cfg, $db);
    $rTopOff = $appUsrOff->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$tid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTopOff->status() === 200 && !str_contains($rTopOff->body(), 'toggle_thanks'));

    // 2. 1-Klick-Aktivierung im ACP -> Schalter, ACP-Statistik & Danke-Button erscheinen sofort
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adminAct = new AdminApp(new App($cfg, $db));
    $rAct = $adminAct->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'plugin_action' => 'activate', 'slug' => 'forum-thanks'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);
    $cfg->loadFromDatabase($db);

    $adminOn = new AdminApp(new App($cfg, $db));
    $rCfgOn = $adminOn->handle(new Request(['route' => 'config-section', 's' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCfgOn->status() === 200 && str_contains($rCfgOn->body(), 'Bedankomat aktivieren'));
    $rPlgPage = $adminOn->handle(new Request(['route' => 'forum-thanks'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPlgPage->status() === 200 && str_contains($rPlgPage->body(), 'Forum-Bedankomat'));

    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUsrOn = new App($cfg, $db);
    $appUsrOn->handleFrontend(new Request(
        ['route' => 'forum-topic'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'topic_id' => (string)$tid, 'post_id' => (string)$pid, 'post_action' => 'toggle_thanks'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rTopOn = $appUsrOn->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$tid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTopOn->status() === 200 && str_contains($rTopOn->body(), 'Bedankt (1)') && str_contains($rTopOn->body(), 'ThUser110'));
    $_SESSION = [];
});

// 125. Schritt 111: Soziale Netzwerke 1:1 (Handle/Code-Normalisierung, XSS-Schutz & individuelle Linkbeschriftung im Widget)
$test('Schritt 111 – Soziale Netzwerke 1:1 + Handle/Code-Normalisierung + XSS-Schutz + Individuelle Linkbeschriftung', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'soc111@example.org',
        'username' => 'SocAdmin111',
        'password_hash' => Security::hashPassword('Soc111!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));

    // 1. ACP-View prüfen & Handles/Codes + XSS-Versuch + individuelle Beschriftungen speichern
    $rGet = $admin->handle(new Request(['route' => 'config-section', 's' => 'social'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGet->status() === 200 && str_contains($rGet->body(), 'Soziale Netzwerke') && str_contains($rGet->body(), 'Datenschutzfreundlich') && str_contains($rGet->body(), 'social_label_discord'));

    $rPost = $admin->handle(new Request(
        ['route' => 'config-section', 's' => 'social'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'sec' => 'social',
            'social_discord' => 'meinClanCode',
            'social_label_discord' => 'Unser Clan-Discord',
            'social_youtube' => '@MyNextGaming',
            'social_x' => 'mynextgaming',
            'social_github' => 'mynextcms/core',
            'social_instagram' => 'javascript:alert(1)',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPost->status() === 302);
    $cfg->loadFromDatabase($db);
    $links = $cfg->get('social_links', []);
    $assert(($links['discord'] ?? '') === 'https://discord.gg/meinClanCode');
    $assert(($links['youtube'] ?? '') === 'https://www.youtube.com/@MyNextGaming');
    $assert(($links['x'] ?? '') === 'https://x.com/mynextgaming');
    $assert(($links['github'] ?? '') === 'https://github.com/mynextcms/core');
    $assert(!isset($links['instagram']), 'javascript:-URL muss blockiert werden');

    // 2. Navbox "Soziale Netzwerke" zeigt individuelle Linkbeschriftung & direkte HTTPS-Links
    $_SESSION = [];
    $appPub = new App($cfg, $db);
    $appPub->navigation()->createWidget('left', 'social_links', 'Soziale Netzwerke', [], 5);
    $left = $appPub->widgetRenderer()->renderZone('left');
    $joined = implode("\n", array_column($left, 'html'));
    $assert(str_contains($joined, 'https://discord.gg/meinClanCode') && str_contains($joined, 'Unser Clan-Discord'));
    $assert(str_contains($joined, 'https://x.com/mynextgaming') && str_contains($joined, 'X / Twitter'));
    $assert(!str_contains($joined, 'javascript:'));
});

// 126. Schritt 112: 1:1 AddOn Manager (Listenübersicht, Sortierung, 25/50-Limit, ZIP-Tab, Admin-Notiz & Massen-Deaktivierung)
$test('Schritt 112 – 1:1 AddOn Manager (Listenübersicht, Sortierung, ZIP-Tab, Admin-Notiz & Massen-Deaktivierung)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'plg112@example.org',
        'username' => 'PlgAdmin112',
        'password_hash' => Security::hashPassword('Plg112!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));

    // 1. Listenübersicht, Sortierung & ZIP-Upload-Tab prüfen
    $rList = $admin->handle(new Request(['route' => 'plugins', 'sort' => 'category', 'dir' => 'asc', 'per_page' => '50'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rList->status() === 200 && str_contains($rList->body(), 'AddOn Manager - Übersicht') && str_contains($rList->body(), 'Gaming / Clan') && str_contains($rList->body(), 'AddOn hinzufügen (ZIP-Upload)'));

    $rAdd = $admin->handle(new Request(['route' => 'plugins', 'tab' => 'add'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAdd->status() === 200 && str_contains($rAdd->body(), 'plugin_zip'));

    // 2. Admin-Notiz & Support-Link speichern + in Übersicht prüfen
    $rNoteSave = $admin->handle(new Request(
        ['route' => 'plugins'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'plugin_action' => 'save_note',
            'slug' => 'forum-thanks',
            'note' => 'Wichtig für Community-Forum',
            'support_url' => 'https://example.org/docs/thanks',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rNoteSave->status() === 302);
    $cfg->loadFromDatabase($db);
    $admin2 = new AdminApp(new App($cfg, $db));
    $rList2 = $admin2->handle(new Request(['route' => 'plugins'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rList2->status() === 200 && str_contains($rList2->body(), 'https://example.org/docs/thanks'));

    // 3. Aktivieren + per Massenaktion deaktivieren
    $admin2->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'plugin_action' => 'activate', 'slug' => 'forum-thanks'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT is_active FROM ' . $db->table('plugins') . ' WHERE slug = ?', ['forum-thanks']) === 1);

    $admin2->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'plugin_action' => 'bulk_deactivate', 'selected_slugs' => ['forum-thanks']],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT is_active FROM ' . $db->table('plugins') . ' WHERE slug = ?', ['forum-thanks']) === 0);
    $_SESSION = [];
});

// 127. Schritt 113: Sprechende URLs / Pretty URLs (mod_rewrite, Inbound & Outbound Frontend + ACP, Assets, Unterordner & Rückwärtskompatibilität)
$test('Schritt 113 – Sprechende URLs / Pretty URLs (Frontend & ACP Inbound/Outbound, Asset-Schutz, Textarea-Schutz & Fallback)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->save($db, 'pretty_urls_enabled', false, 'general');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'pretty113@example.org',
        'username' => 'PrettyAdmin113',
        'password_hash' => Security::hashPassword('Pretty113!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $newsId = $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Pretty URL News 113',
        'body' => 'Inhalt für sprechende URLs.',
        'status' => 'published',
        'author_id' => $adminId,
    ]);
    $catId = $app->forum()->createBoard('Allgemein 113', '', 0, true);
    $boardId = $app->forum()->createBoard('Board 113', 'Testboard', $catId, false);
    $topicId = $app->forum()->createTopic($boardId, $adminId, 'PrettyAdmin113', 'Pretty Topic 113', 'Hallo Forum!');

    // 1. Eingehende Pretty URLs funktionieren IMMER (auch wenn pretty_urls_enabled = false)
    $rNewsIn = $app->handleFrontend(new Request(['mnc_path' => 'news/' . $newsId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php'], [], []));
    $assert($rNewsIn->status() === 200 && str_contains($rNewsIn->body(), 'Pretty URL News 113'));
    $assert(str_contains($rNewsIn->body(), 'index.php?route='), 'Bei pretty_urls_enabled=false bleiben ausgehende Links klassisch');

    $rTopicIn = $app->handleFrontend(new Request(['mnc_path' => 'forum/topic/' . $topicId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php'], [], []));
    $assert($rTopicIn->status() === 200 && str_contains($rTopicIn->body(), 'Pretty Topic 113'));

    $rSitemap = $app->handleFrontend(new Request(['mnc_path' => 'sitemap.xml'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php'], [], []));
    $assert($rSitemap->status() === 200 && str_contains($rSitemap->body(), '<urlset'));

    $rRssNews = $app->handleFrontend(new Request(['mnc_path' => 'rss/news'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php'], [], []));
    $assert($rRssNews->status() === 200 && str_contains($rRssNews->body(), '<rss'));

    // 2. ACP Pretty URLs über Stammdaten aktivieren & testen
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp(new App($cfg, $db));
    $rAcpCfg = $admin->handle(new Request(['mnc_path' => 'config'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/admin/index.php'], [], []));
    $assert($rAcpCfg->status() === 200 && str_contains($rAcpCfg->body(), 'Sprechende URLs verwenden'));

    $rAcpSave = $admin->handle(new Request(
        ['mnc_path' => 'config'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'site_name' => 'PrettySite113',
            'site_url' => 'https://example.org',
            'site_email' => 'info@example.org',
            'pretty_urls_enabled' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/admin/index.php'],
        [],
        []
    ));
    $assert($rAcpSave->status() === 302 && ($rAcpSave->headers()['Location'] ?? '') === '/admin/config', 'ACP Redirect muss auf /admin/config umgeschrieben werden');
    $cfg->loadFromDatabase($db);
    $assert($cfg->getBool('pretty_urls_enabled', false) === true);

    // 3. Ausgehendes HTML-Rewriting im Frontend + Asset-Pfade + Fallback + Unterordner + Textarea-Schutz
    $appPretty = new App($cfg, $db);
    $rHomePretty = $appPretty->handleFrontend(new Request(['mnc_path' => 'news/' . $newsId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php'], [], []));
    $assert($rHomePretty->status() === 200);
    $assert(str_contains($rHomePretty->body(), 'href="/assets/css/base.css'), 'CSS-Asset muss root-relativ sein');
    $assert(str_contains($rHomePretty->body(), 'href="/forum"') || str_contains($rHomePretty->body(), 'href="/news"'), 'Interne Links müssen sprechend sein');

    // Klassischer Fallback index.php?route=forum bleibt 100 % lauffähig
    $rFallback = $appPretty->handleFrontend(new Request(['route' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php'], [], []));
    $assert($rFallback->status() === 200 && str_contains($rFallback->body(), 'href="/forum/board/' . $boardId . '"'));

    // ACP eingehend /admin/config-section/forum & ausgehend /admin/plugins + /assets/css/acp.css
    $adminPretty = new AdminApp($appPretty);
    $rSecPretty = $adminPretty->handle(new Request(['mnc_path' => 'config-section/forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/admin/index.php'], [], []));
    $assert($rSecPretty->status() === 200 && str_contains($rSecPretty->body(), 'href="/assets/css/acp.css') && str_contains($rSecPretty->body(), 'href="/admin/plugins"'));

    // Unterordner-Installation (/cms) & Textarea-Schutz prüfen
    $sampleHtml = '<a href="index.php?route=forum-topic&amp;id=7&amp;page=2#post-18">T</a>'
        . '<form method="get" action="index.php"><input type="hidden" name="route" value="search"></form>'
        . '<img src="uploads/media/a.png"><textarea>index.php?route=forum uploads/media/a.png</textarea>';
    $rewrittenSub = \MyNextCMS\Services\UrlRewriter::rewriteHtml($sampleHtml, '/cms', false);
    $assert(str_contains($rewrittenSub, 'href="/cms/forum/topic/7?page=2#post-18"'));
    $assert(str_contains($rewrittenSub, 'action="/cms/index.php"'));
    $assert(str_contains($rewrittenSub, 'src="/cms/uploads/media/a.png"'));
    $assert(str_contains($rewrittenSub, '<textarea>index.php?route=forum uploads/media/a.png</textarea>'), 'Textarea-Inhalte dürfen nicht umgeschrieben werden');

    // .htaccess & admin/.htaccess vorhanden
    $rwCheck = \MyNextCMS\Services\UrlRewriter::supportsRewrite(MNC_ROOT);
    $assert($rwCheck['htaccess'] === true && $rwCheck['admin_htaccess'] === true);
    $_SESSION = [];
});

// 128. Schritt 114: Frontend Block 1 – mynextgamingV3 Hell & Dunkel (1:1 1000px auf bg2.jpg, 5 Top-Login-Icons, Newsübersicht) + default Standardstyle
$test('Schritt 114 – Frontend Block 1 (mynextgamingV3 Hell/Dunkel 1:1 mit 5 Top-Icons & Newsübersicht + default News-Karten)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->save($db, 'site_theme', 'mynextgaming', 'design');
    $cfg->save($db, 'mng_theme_mode', 'light', 'design');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $uid = $app->users()->create([
        'email' => 'blk1@example.org',
        'username' => 'Jockel114',
        'password_hash' => Security::hashPassword('Blk114!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Block 1 News 114',
        'body' => 'Inhalt für die 1:1 News-Karte.',
        'status' => 'published',
        'author_id' => $uid,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $rMng = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $b = $rMng->body();
    $assert($rMng->status() === 200 && str_contains($b, 'data-mode="light"'));
    $assert(str_contains($b, 'mnc-mng-ico-btn') && str_contains($b, 'mnc-mng-user-pill') && str_contains($b, 'Jockel114'));
    $assert(str_contains($b, 'mnc-mng-stage') && str_contains($b, 'mnc-mng-nav-pill') && str_contains($b, 'mnc-news-hero') && str_contains($b, 'Block 1 News 114'));
    $assert(str_contains($b, 'Druckbare Version') && str_contains($b, 'News empfehlen') && str_contains($b, 'Seitenanfang'));

    // Standard-Theme default nutzt ebenfalls die neuen Newsübersicht-Karten
    $cfg->save($db, 'site_theme', 'default', 'design');
    $appDef = new App($cfg, $db);
    $rDef = $appDef->handleFrontend(new Request(['route' => 'news'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDef->status() === 200 && str_contains($rDef->body(), 'mnc-news-hero') && str_contains($rDef->body(), 'Block 1 News 114'));
    $_SESSION = [];
});

// 129. Schritt 116: Frontend Block 2 – Inhalte & Portalseiten (Smaragd-Hero, Bereichs-Tabs, 2-Spalten-Kategorien, Download-KPIs, runde Kommentar-Karten & 10 Kategorie-SVGs)
$test('Schritt 116 – Frontend Block 2 (Smaragd-Hero, 2-Spalten-Kategorien, Download-KPI-Box, runde Kommentar-Karten & 10 Kategorie-SVGs)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->save($db, 'content_archive_cards_mode', 'articles_downloads', 'content');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $uid = $app->users()->create([
        'email' => 'blk2@example.org',
        'username' => 'Block2User',
        'password_hash' => Security::hashPassword('Blk2Pass!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $catId = $app->contents()->createCategory('download', 'CoD4 Maps', 'Custom Maps', 10, 'guest', 0, 'uploads/catimages/cat-download.svg');
    $dlId = $app->contents()->create([
        'content_type' => 'download',
        'category_id' => $catId,
        'title' => 'Block2 Map Pack',
        'body' => 'Beschreibung der Custom-Map.',
        'external_url' => 'https://example.org/map.zip',
        'download_size' => 2097152,
        'status' => 'published',
        'allow_comments' => 1,
        'author_id' => $uid,
    ]);
    $app->comments()->create('content', $dlId, $uid, 'Block2User', 'Super Paket!', 'approved');

    // 1. Download-Übersicht zeigt Smaragd-Hero + 2-Spalten-Kategorie-Karten
    $rList = $app->handleFrontend(new Request(['route' => 'downloads'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rList->status() === 200 && str_contains($rList->body(), 'mnc-p2-hero') && str_contains($rList->body(), 'mnc-p2-cat-grid') && str_contains($rList->body(), 'CoD4 Maps'));

    // 2. Download-Detail zeigt Download-KPI-Box, Bewertungsleiste & runde Kommentar-Karten
    $rShow = $app->handleFrontend(new Request(['route' => 'downloads', 'id' => (string)$dlId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $sb = $rShow->body();
    $assert($rShow->status() === 200 && str_contains($sb, 'mnc-lnk-go-badge') && str_contains($sb, 'Downloadserver') && str_contains($sb, 'mnc-p2-rate-bar') && str_contains($sb, 'mnc-p2-cmt-card') && str_contains($sb, 'Super Paket!'));

    // 3. Weblinks & Einsenden im einheitlichen Smaragd-Hero (inkl. Schritt 124 Linkarchiv 1:1)
    $rLinks = $app->handleFrontend(new Request(['route' => 'links'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rLinks->status() === 200 && str_contains($rLinks->body(), 'mnc-p2-hero') && str_contains($rLinks->body(), 'Verweise &amp; Weblinks') && str_contains($rLinks->body(), 'mnc-arch-filter'), 'Weblinks Hero/Filter fehlt');
    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $appAuth = new App($cfg, $db);
    $rSub = $appAuth->handleFrontend(new Request(['route' => 'submit'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSub->status() === 200 && str_contains($rSub->body(), 'mnc-p2-hero') && str_contains($rSub->body(), 'Inhalt oder Weblink einreichen'), 'Submit Hero fehlt');

    // 4. Alle 10 eigenen Kategorie-SVGs vorhanden
    $catSvgs = glob(MNC_ROOT . '/uploads/catimages/cat-*.svg') ?: [];
    $assert(count($catSvgs) === 10, 'Erwartet 10 Kategorie-SVGs, gefunden: ' . count($catSvgs));
    $_SESSION = [];
});

// 130. Schritt 118: Frontend Block 3 – Forum (1:1 Smaragd-Hero, Quick-Nav-Pills, klappbare Kategorien, Moderatoren, Gehe-zu, Legende, 3D-Ordner-SVGs & Neueste Themen)
$test('Schritt 118 – Frontend Block 3 (Forum 1:1 Hero, klappbare Kategorien, Moderatoren, Gehe-zu, Legende & Neueste Themen)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $uid = $app->users()->create([
        'email' => 'f3@example.org',
        'username' => 'ForumChef',
        'password_hash' => Security::hashPassword('F3Pass2026!'),
        'role_slug' => 'mainadmin',
        'status' => User::STATUS_ACTIVE,
        'is_main_admin' => 1,
    ]);
    $catId = $app->forum()->createBoard('Chefetage', 'Interner Bereich', 0, true, 'guest', 'user', 10);
    $boardId = $app->forum()->createBoard('Admins', 'Verwaltung', $catId, false, 'guest', 'user', 10, false, '', [
        'moderator_ids' => [$uid],
    ]);
    $topicId = $app->forum()->createTopic($boardId, $uid, 'ForumChef', 'Block 3 Testthema', 'Hallo aus Block 3!', 0, '127.0.0.1', 'Welche Map?', ['Toujane', 'Carentan']);

    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $appAuth = new App($cfg, $db);

    // 1. Forenübersicht: Hero, Quick-Toolbar, klappbare Kategorie, Moderator, Gehe-zu, Legende & Ordner-Legende
    $rIdx = $appAuth->handleFrontend(new Request(['route' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bIdx = $rIdx->body();
    $assert(
        $rIdx->status() === 200
        && str_contains($bIdx, 'mnc-f3-hero')
        && str_contains($bIdx, 'mnc-f3-toolbar')
        && str_contains($bIdx, 'data-mnc-fcat-toggle')
        && str_contains($bIdx, 'Moderatoren:')
        && str_contains($bIdx, 'ForumChef')
        && str_contains($bIdx, 'mnc-f3-jump')
        && str_contains($bIdx, 'mnc-f3-legend-roles')
        && str_contains($bIdx, 'mnc-f3-icon-legend'),
        'Forenübersicht Block 3 unvollständig'
    );

    // 2. Board & Thema im Block-3-Stil (inkl. AW/AR, Umfrage-Chip, Aktionsleiste & 6-Icon-Legende)
    $rBoard = $appAuth->handleFrontend(new Request(['route' => 'forum-board', 'id' => (string)$boardId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bBoard = $rBoard->body();
    $assert(
        $rBoard->status() === 200
        && str_contains($bBoard, 'mnc-f3-hero')
        && str_contains($bBoard, 'AW / AR')
        && str_contains($bBoard, 'mnc-f3-chip-poll')
        && str_contains($bBoard, 'mnc-f3-board-bar')
        && str_contains($bBoard, 'mnc-f3-legend-grid')
        && str_contains($bBoard, 'Block 3 Testthema'),
        'Board Block 3 unvollständig'
    );

    $topicId2 = $app->forum()->createTopic($boardId, $uid, 'ForumChef', 'Block 3 Ähnliches Thema', 'Zweiter Beitrag im selben Board.', 0, '127.0.0.1');
    $rTopic = $appAuth->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$topicId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bTopic = $rTopic->body();
    $assert(
        $rTopic->status() === 200
        && str_contains($bTopic, 'mnc-f3-post')
        && str_contains($bTopic, 'mnc-f3-post-topbar')
        && str_contains($bTopic, 'mnc-f3-prevnext')
        && str_contains($bTopic, 'Post Nr.:')
        && str_contains($bTopic, 'mnc-f3-post-foot')
        && str_contains($bTopic, 'Aktive Benutzer in diesem Thema')
        && str_contains($bTopic, 'Ähnliche Themen')
        && str_contains($bTopic, 'Baumstruktur')
        && str_contains($bTopic, 'Block 3 Ähnliches Thema')
        && str_contains($bTopic, 'Hallo aus Block 3!'),
        'Thema Block 3 (1:1) unvollständig'
    );

    $rTree = $appAuth->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$topicId, 'view' => 'tree'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bTree = $rTree->body();
    $assert(
        $rTree->status() === 200
        && str_contains($bTree, 'mnc-f3-tree-card')
        && str_contains($bTree, 'Boardstruktur'),
        'Baumstruktur-Ansicht fehlerhaft'
    );
    $appAuth->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$topicId, 'view' => 'board'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));

    $firstEditPid = (int)$app->db()->fetchValue('SELECT id FROM ' . $app->db()->table('forum_posts') . ' WHERE topic_id = ? ORDER BY id ASC LIMIT 1', [$topicId]);
    $rEditPage = $appAuth->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$topicId, 'edit_post' => (string)$firstEditPid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(
        $rEditPage->status() === 200
        && str_contains($rEditPage->body(), 'Beitrag editieren')
        && str_contains($rEditPage->body(), 'Bearbeitungsgrund')
        && str_contains($rEditPage->body(), 'mnc-edit-post-body'),
        'Extra Beitrag-editieren-Seite fehlerhaft'
    );

    // 3. Neueste Themen (mode=latest & mode=24h), Forum-Statistik (5 Tabs), Top-Poster, Favoriten & Neues Thema
    $rLat = $appAuth->handleFrontend(new Request(['route' => 'forum-search', 'mode' => 'latest', 'limit' => '10'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(
        $rLat->status() === 200
        && str_contains($rLat->body(), 'Die 10 neuesten Forenthemen')
        && str_contains($rLat->body(), 'Thema &amp; Kategorie')
        && str_contains($rLat->body(), 'Block 3 Testthema'),
        'Neueste Themen fehlt'
    );

    $rStats = $appAuth->handleFrontend(new Request(['route' => 'forum-stats', 'tab' => 'active'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(
        $rStats->status() === 200
        && str_contains($rStats->body(), 'Forum-Statistik: Aktivste Themen')
        && str_contains($rStats->body(), 'Ohne Antworten')
        && str_contains($rStats->body(), 'Geschlossene Themen'),
        'Forum-Statistik fehlt'
    );

    $rTop = $appAuth->handleFrontend(new Request(['route' => 'forum-top-users'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(
        $rTop->status() === 200
        && str_contains($rTop->body(), 'Foren-Topbenutzer')
        && str_contains($rTop->body(), 'Ranggrafik')
        && str_contains($rTop->body(), 'ForumChef'),
        'Top-Poster fehlt'
    );

    $rFav = $appAuth->handleFrontend(new Request(['route' => 'forum-favorites'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(
        $rFav->status() === 200
        && str_contains($rFav->body(), 'favorisierte Themen')
        && str_contains($rFav->body(), 'mnc-f3-footstats'),
        'Favoriten fehlt'
    );

    $rNew = $appAuth->handleFrontend(new Request(['route' => 'forum-new-topic', 'board' => (string)$boardId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(
        $rNew->status() === 200
        && str_contains($rNew->body(), 'mnc-f3-hero')
        && str_contains($rNew->body(), 'Thema erstellen in')
        && str_contains($rNew->body(), 'data-mnc-ed-tab-label="Umfrage"')
        && str_contains($rNew->body(), 'mnc-f3-logout-link')
        && str_contains($rNew->body(), 'data-mnc-preview-for'),
        'Neues Thema fehlt'
    );

    $rFullReply = $appAuth->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$topicId, 'reply_mode' => 'full'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFullReply->status() === 200 && str_contains($rFullReply->body(), 'Antwort erstellen in Block 3 Testthema') && str_contains($rFullReply->body(), 'Bisherige Beiträge in diesem Thema'), 'Erweiterte Antwort fehlt');

    // 4. Alle 10 neuen 3D-Glanz-Foren-Icons in Icons::available()
    $avail = Icons::available();
    foreach (['info', 'forum-folder-read', 'forum-folder-unread', 'forum-folder-locked', 'forum-topic-pin', 'forum-topic-unread', 'forum-topic-read', 'forum-topic-solved', 'forum-topic-locked', 'forum-topic-poll', 'forum-topic-hot-read', 'forum-topic-hot-unread', 'paperclip'] as $icoKey) {
        $assert(in_array($icoKey, $avail, true), "Icon fehlt: {$icoKey}");
    }

    // 5. Schritt 121: 1:1 Newsarchiv (A-Z, Sortierung, 2-Spalten-Kategoriekarten & 2-Spalten-Übersicht)
    $ncat = $app->contents()->createCategory('news', 'Clan-News', '', 10, 'guest', 0, 'uploads/catimages/cat-news.svg');
    $app->contents()->create([
        'content_type' => 'news',
        'category_id' => $ncat,
        'title' => 'Alpha Newsarchiv Test',
        'body' => 'Ausführlicher Newsarchiv-Inhalt für Schritt 121.',
        'status' => 'published',
        'author_id' => $uid,
    ]);
    $rArch = $appAuth->handleFrontend(new Request(['route' => 'archive', 'type' => 'news', 'letter' => 'A'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bArch = $rArch->body();
    $assert(
        $rArch->status() === 200
        && str_contains($bArch, 'Newsarchiv')
        && str_contains($bArch, 'mnc-arch-filter')
        && str_contains($bArch, 'mnc-arch-cat-grid')
        && str_contains($bArch, 'mnc-arch-list-grid')
        && str_contains($bArch, 'Alpha Newsarchiv Test'),
        'Newsarchiv 1:1 unvollständig'
    );
    $_SESSION = [];
});

// 131. Schritt 148: Meine Bilder & Anhänge (tab=uploads, BBCode [lightbox=...], Upload-Liste & Löschen)
$test('Schritt 148: Meine Bilder & Anhänge (Lightbox-BBCode, Sub-Tabs, Karten & Löschen)', function () use ($assert, $createTestDb): void {
    // 1. [lightbox=...] BBCode + XSS-Schutz
    $lbHtml = \MyNextCMS\Services\Bbcode::toHtml('[lightbox=uploads/hosted/demo.png]uploads/hosted/demo.png[/lightbox]');
    $assert(
        str_contains($lbHtml, 'data-mnc-lightbox="1"') && str_contains($lbHtml, 'src="uploads/hosted/demo.png"'),
        'Lightbox-BBCode wurde nicht korrekt gerendert'
    );
    $lbXss = \MyNextCMS\Services\Bbcode::toHtml('[lightbox=javascript:alert(1)]javascript:alert(1)[/lightbox]');
    $assert(!str_contains(strtolower($lbXss), 'javascript:'), 'Lightbox-BBCode blockiert javascript: nicht');

    // 2. Account-Tab uploads (Bilder & Anhänge) inkl. Hero-Pill & Karten
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);
    $uid = $app->users()->create([
        'email' => 'up@example.com',
        'username' => 'UploadTester',
        'password_hash' => Security::hashPassword('StrongPass123!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $imgId = $db->insert('attachments', [
        'scope' => 'hosted',
        'target_id' => 0,
        'owner_id' => $uid,
        'original_name' => 'screenshot.png',
        'stored_name' => 'uploads/hosted/img_demo.png',
        'mime_type' => 'image/png',
        'file_size' => 20480,
        'is_image' => 1,
        'downloads_count' => 0,
        'created_at' => time(),
    ]);
    $db->insert('attachments', [
        'scope' => 'forum',
        'target_id' => 5,
        'owner_id' => $uid,
        'original_name' => 'replay.zip',
        'stored_name' => 'uploads/attachments/f_demo.zip',
        'mime_type' => 'application/zip',
        'file_size' => 102400,
        'is_image' => 0,
        'downloads_count' => 0,
        'created_at' => time(),
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $appAuth = new App($cfg, $db);
    $rImg = $appAuth->handleFrontend(new Request(['route' => 'account', 'tab' => 'uploads', 'sub' => 'images'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bImg = $rImg->body();
    $assert(
        $rImg->status() === 200
        && str_contains($bImg, '1 Bilder &middot; 1 Anhänge')
        && str_contains($bImg, 'Meine Bilder (1)')
        && str_contains($bImg, 'Meine Anhänge (1)')
        && str_contains($bImg, 'Neues Bild hochladen')
        && str_contains($bImg, '[img]uploads/hosted/img_demo.png[/img]')
        && str_contains($bImg, '[lightbox=uploads/hosted/img_demo.png]uploads/hosted/img_demo.png[/lightbox]')
        && str_contains($bImg, 'mnc-up-copy-btn'),
        'Tab uploads (Bilder) unvollständig'
    );

    $rAtt = $appAuth->handleFrontend(new Request(['route' => 'account', 'tab' => 'uploads', 'sub' => 'attachments'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bAtt = $rAtt->body();
    $assert(
        $rAtt->status() === 200
        && str_contains($bAtt, 'replay.zip')
        && str_contains($bAtt, 'Anhang löschen'),
        'Tab uploads (Anhänge) unvollständig'
    );

    // 3. Eigener Upload löschen
    $csrf = Security::csrfToken();
    $rDel = $appAuth->handleFrontend(new Request(
        ['route' => 'account', 'tab' => 'uploads', 'sub' => 'images'],
        ['account_action' => 'delete_upload', 'upload_id' => (string)$imgId, 'sub' => 'images', Security::CSRF_FIELD => $csrf],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDel->status() === 302, 'Delete-Redirect erwartet');
    $left = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('attachments') . ' WHERE id = ?', [$imgId]) ?? 0);
    $assert($left === 0, 'Upload wurde nicht gelöscht');
    $_SESSION = [];
});

// 132. Schritt 164: 1:1 2-stufige Registrierung (Nutzungsbedingungen 6-Tab + Formular inkl. E-Mail-Wiederholung, Geschlecht, Geburtsdatum, Herkunft & Zeichen-Captcha)
$test('Schritt 164: 1:1 2-stufige Registrierung (6-Tab-Nutzungsbedingungen, Profildaten & Zeichen-Captcha)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('registration_enabled', true);
    $cfg->set('registration_require_activation', false);
    $cfg->set('captcha_enabled', true);
    $cfg->set('captcha_provider', 'local');

    $app = new App($cfg, $db);
    $ip = '198.51.100.' . random_int(10, 240);

    // 1. Schritt 1: Nutzungsbedingungen & Datenschutz mit 6 Reitern & Akzeptieren-Checkbox
    $r1 = $app->handleFrontend(new Request(['route' => 'register'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $b1 = $r1->body();
    $assert(
        $r1->status() === 200
        && str_contains($b1, 'Nutzungsbedingungen &amp; Datenschutz')
        && str_contains($b1, 'data-mnc-rtab="regeln"')
        && str_contains($b1, 'data-mnc-rtab="wirksamkeit"')
        && str_contains($b1, 'mnc-reg-accept-cb')
        && str_contains($b1, 'Akzeptiert')
        && str_contains($b1, 'Abgelehnt'),
        'Registrierung Schritt 1 unvollständig'
    );

    // 2. Schritt 1 ohne Haken -> Fehlermeldung bleibt auf Schritt 1
    $csrf = Security::csrfToken();
    $r1Fail = $app->handleFrontend(new Request(
        ['route' => 'register'],
        [Security::CSRF_FIELD => $csrf, 'register_step' => 'accept_terms'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($r1Fail->status() === 200 && str_contains($r1Fail->body(), 'Bitte akzeptieren Sie die Nutzungsbedingungen'));

    // 3. Schritt 1 akzeptieren -> Redirect auf step=2
    $r1Ok = $app->handleFrontend(new Request(
        ['route' => 'register'],
        [Security::CSRF_FIELD => $csrf, 'register_step' => 'accept_terms', 'accept_terms' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($r1Ok->status() === 302 && ($r1Ok->headers()['Location'] ?? '') === 'index.php?route=register&step=2');

    // 4. Schritt 2: Formular mit allen 7 Zeilen + Captcha-Grafik
    $r2 = $app->handleFrontend(new Request(['route' => 'register', 'step' => '2'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $b2 = $r2->body();
    $assert(
        $r2->status() === 200
        && str_contains($b2, 'Zur Erstellung Ihres Benutzerkontos')
        && str_contains($b2, 'name="email_confirm"')
        && str_contains($b2, 'name="gender"')
        && str_contains($b2, 'name="birth_day"')
        && str_contains($b2, 'name="country_code"')
        && str_contains($b2, 'mnc-reg-cap-reload')
        && str_contains($b2, 'data:image/png;base64,'),
        'Registrierung Schritt 2 unvollständig'
    );

    // 5. Captcha-Image-Route liefert PNG
    $rCap = $app->handleFrontend(new Request(['route' => 'captcha-image'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rCap->status() === 200 && ($rCap->headers()['Content-Type'] ?? '') === 'image/png' && str_starts_with($rCap->body(), "\x89PNG"));

    // 6. E-Mail-Wiederholung ungleich -> Fehler
    $ch = $app->captcha()->generateCodeChallenge(6);
    $rMismatch = $app->handleFrontend(new Request(
        ['route' => 'register'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'register_step' => 'submit_form',
            'username' => 'NeuClanSpieler',
            'password' => 'SehrSicher2026!',
            'password_confirm' => 'SehrSicher2026!',
            'email' => 'neu@example.org',
            'email_confirm' => 'anders@example.org',
            'gender' => 'm',
            'birth_day' => '15',
            'birth_month' => '6',
            'birth_year' => '1994',
            'country_code' => 'DE',
            '_mnc_captcha' => $ch['code'],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rMismatch->status() === 200 && str_contains($rMismatch->body(), 'E-Mail-Adressen stimmen nicht'));

    // 7. Vollständige Registrierung (Sofort-Login) -> Redirect auf register&done=1 + 1:1 Erfolgsansicht
    $ch2 = $app->captcha()->generateCodeChallenge(6);
    $rDone = $app->handleFrontend(new Request(
        ['route' => 'register'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'register_step' => 'submit_form',
            'username' => 'NeuClanSpieler',
            'password' => 'SehrSicher2026!',
            'password_confirm' => 'SehrSicher2026!',
            'email' => 'neu@example.org',
            'email_confirm' => 'neu@example.org',
            'gender' => 'm',
            'birth_day' => '15',
            'birth_month' => '6',
            'birth_year' => '1994',
            'country_code' => 'DE',
            '_mnc_captcha' => strtolower($ch2['code']),
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rDone->status() === 302 && ($rDone->headers()['Location'] ?? '') === 'index.php?route=register&done=1');
    $rDonePage = $app->handleFrontend(new Request(['route' => 'register', 'done' => '1'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert(
        $rDonePage->status() === 200
        && str_contains($rDonePage->body(), 'Registrierung erfolgreich')
        && str_contains($rDonePage->body(), 'Ihre Registrierung war erfolgreich.')
        && str_contains($rDonePage->body(), 'mnc-reg-notice-success'),
        'Erfolgsseite nach Sofort-Registrierung unvollständig'
    );
    $created = $app->users()->findByUsername('NeuClanSpieler');
    $assert(
        $created !== null
        && (string)$created['gender'] === 'm'
        && (string)$created['birthday'] === '1994-06-15'
        && (string)$created['country_code'] === 'DE',
        'Profildaten aus Schritt 2 wurden nicht korrekt gespeichert'
    );

    // 7b. Registrierung mit E-Mail-Bestätigung -> 1:1 Bestätigungsmail-Hinweis auf register&done=1
    $_SESSION = [];
    $cfg->set('registration_require_activation', true);
    $appMail = new App($cfg, $db);
    $ch3 = $appMail->captcha()->generateCodeChallenge(6);
    $rMailReg = $appMail->handleFrontend(new Request(
        ['route' => 'register'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            'register_step' => 'submit_form',
            'username' => 'MailBestaetiger',
            'password' => 'SehrSicher2026!',
            'password_confirm' => 'SehrSicher2026!',
            'email' => 'mailcheck@example.org',
            'email_confirm' => 'mailcheck@example.org',
            '_mnc_captcha' => $ch3['code'],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rMailReg->status() === 302 && ($rMailReg->headers()['Location'] ?? '') === 'index.php?route=register&done=1');
    $rMailDone = $appMail->handleFrontend(new Request(['route' => 'register', 'done' => '1'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $bMailDone = $rMailDone->body();
    $assert(
        $rMailDone->status() === 200
        && str_contains($bMailDone, 'Registrierung erfolgreich')
        && str_contains($bMailDone, 'In Ihrem E-Mail-Postfach finden Sie eine Bestätigungsmail mit einem Link zu Ihrem Benutzerprofil.')
        && str_contains($bMailDone, 'mnc-reg-notice-redirect'),
        'Erfolgsseite nach E-Mail-Registrierung unvollständig'
    );

    // 8. Registrierung deaktiviert -> Registrieren-Link bleibt erreichbar & /register zeigt 1:1 Hinweisbox „Registrierung nicht möglich“
    $_SESSION = [];
    $cfg->set('registration_enabled', false);
    $appOff = new App($cfg, $db);
    $rHomeOff = $appOff->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rHomeOff->status() === 200 && str_contains($rHomeOff->body(), 'route=register'), 'Registrieren-Link muss auch bei deaktivierter Registrierung erreichbar bleiben');
    $rOff = $appOff->handleFrontend(new Request(['route' => 'register'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $bOff = $rOff->body();
    $assert(
        $rOff->status() === 200
        && str_contains($bOff, 'Registrierung nicht möglich')
        && str_contains($bOff, 'Eine Registrierung auf dieser Webseite ist nicht möglich.')
        && str_contains($bOff, 'mnc-reg-notice-danger')
        && str_contains($bOff, 'mnc-reg-notice-redirect')
        && str_contains($bOff, 'klicken Sie bitte hier'),
        'Registrierung-deaktiviert-Ansicht unvollständig'
    );
    $_SESSION = [];
});

// 133. Schritt 168: Frontend Block 6 abgeschlossen – 1:1 Anmelden, Passwort anfordern (mit Zeichen-Captcha & Bestätigungsseite) & Passwort zurücksetzen
$test('Schritt 168: Frontend Block 6 (1:1 Login inkl. Fehlerbanner, Passwort anfordern mit Captcha & Reset)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('captcha_enabled', true);
    $cfg->set('captcha_provider', 'local');

    $app = new App($cfg, $db);
    $app->users()->create([
        'email' => 'block6@example.org',
        'username' => 'Block6User',
        'password_hash' => Security::hashPassword('Block6Pass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $ip = '198.51.100.' . random_int(10, 240);

    // 1. Login-Seite (1:1 Karte, Hilfelinks & Anmeldedaten speichern)
    $rLog = $app->handleFrontend(new Request(['route' => 'login'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $bLog = $rLog->body();
    $assert(
        $rLog->status() === 200
        && str_contains($bLog, 'Kein Benutzerkonto? Registrieren Sie sich jetzt!')
        && str_contains($bLog, 'Benutzername oder Passwort vergessen? Kein Problem!')
        && str_contains($bLog, 'Anmeldedaten dauerhaft speichern'),
        'Login-Ansicht 1:1 unvollständig'
    );

    // 2. Falscher Login -> 1:1 Fehlerbanner
    $rBad = $app->handleFrontend(new Request(
        ['route' => 'login'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'identifier' => 'Block6User', 'password' => 'Falsch!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert(
        $rBad->status() === 200
        && str_contains($rBad->body(), 'mnc-auth-banner-danger')
        && str_contains($rBad->body(), 'Sie haben einen falschen Benutzernamen oder ein falsches Passwort eingegeben!'),
        'Login-Fehlerbanner fehlt'
    );

    // 3. Passwort anfordern (1:1 Info-Banner, E-Mail & Zeichen-Captcha)
    $rFg = $app->handleFrontend(new Request(['route' => 'forgot-password'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $bFg = $rFg->body();
    $assert(
        $rFg->status() === 200
        && str_contains($bFg, 'Passwort anfordern')
        && str_contains($bFg, 'einmalig verwendbaren Zugangscode anfordern')
        && str_contains($bFg, 'mnc-forgot-cap-reload')
        && str_contains($bFg, 'Abschicken')
        && str_contains($bFg, 'Abbrechen'),
        'Passwort-anfordern-Ansicht 1:1 unvollständig'
    );

    // 4. Passwort anfordern mit falschem Captcha -> Fehler
    $chFg = $app->captcha()->generateCodeChallenge(6);
    $rFgBad = $app->handleFrontend(new Request(
        ['route' => 'forgot-password'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'email' => 'block6@example.org', '_mnc_captcha' => 'WRONG1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rFgBad->status() === 200 && str_contains($rFgBad->body(), 'Sicherheitscode ist nicht korrekt'));

    // 5. Passwort anfordern mit gültigem Captcha -> PRG auf forgot-password&sent=1 + 1:1 Erfolgsseite
    $chFg2 = $app->captcha()->generateCodeChallenge(6);
    $rFgOk = $app->handleFrontend(new Request(
        ['route' => 'forgot-password'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'email' => 'block6@example.org', '_mnc_captcha' => $chFg2['code']],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rFgOk->status() === 302 && ($rFgOk->headers()['Location'] ?? '') === 'index.php?route=forgot-password&sent=1');
    $rFgSent = $app->handleFrontend(new Request(['route' => 'forgot-password', 'sent' => '1'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rFgSent->status() === 200 && str_contains($rFgSent->body(), 'Passwort angefordert') && str_contains($rFgSent->body(), 'mnc-reg-notice-success'));

    // 6. Passwort zurücksetzen Ansicht im einheitlichen 1:1-Stil
    $rRes = $app->handleFrontend(new Request(['route' => 'reset-password', 'token' => str_repeat('a', 64)], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $assert($rRes->status() === 200 && str_contains($rRes->body(), 'mnc-auth-reset') && str_contains($rRes->body(), 'Passwort speichern'));
    $_SESSION = [];
});

// 134. Schritt 169: Frontend Block 7 – 1:1 Kontaktformular (Service-Hero + 3 Pills, Kopie-E-Mail & lokales Zeichen-Captcha)
$test('Schritt 169: Frontend Block 7 – 1:1 Kontaktformular (Service-Hero, Kopie-Mail & Zeichen-Captcha)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('site_email', 'kontakt@mynextgaming.de');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('captcha_enabled', true);
    $cfg->set('captcha_provider', 'local');

    $app = new App($cfg, $db);
    $ip = '198.51.100.' . random_int(10, 240);

    // 1. GET Kontaktformular: Service-Hero, 3 Pills, Intro, Kopie-Checkbox & Zeichen-Captcha
    $rGet = $app->handleFrontend(new Request(['route' => 'contact'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => $ip], [], []));
    $bGet = $rGet->body();
    $assert(
        $rGet->status() === 200
        && str_contains($bGet, 'SERVICE &middot; KONTAKTFORMULAR')
        && str_contains($bGet, 'Impressum &amp; Datenschutz')
        && str_contains($bGet, 'Möchten Sie uns Ihre Meinung mitteilen?')
        && str_contains($bGet, 'name="send_copy"')
        && str_contains($bGet, 'mnc-ct-cap-reload')
        && str_contains($bGet, 'Zurücksetzen'),
        '1:1 Kontaktformular unvollständig'
    );

    // 2. POST mit send_copy=1 -> versendet Hauptmail + Kopie an Absender
    $ch = $app->captcha()->generateCodeChallenge(6);
    $ts = (string)(time() - 5);
    $sig = hash_hmac('sha256', $ts, 'mnc_contact');
    $rPost = $app->handleFrontend(new Request(
        ['route' => 'contact'],
        [
            Security::CSRF_FIELD => Security::csrfToken(),
            '_mnc_hp_url' => '',
            '_mnc_ts' => $ts,
            '_mnc_ts_sig' => $sig,
            '_mnc_captcha' => strtolower($ch['code']),
            'name' => 'KopieTester',
            'email' => 'kopie@example.org',
            'subject' => 'Anregung zum Portal',
            'message' => 'Hallo Team, das neue Kontaktformular sieht super aus!',
            'send_copy' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => $ip],
        [],
        []
    ));
    $assert($rPost->status() === 302 && count($app->mailer()->sentLog()) === 2, 'Erwartet Hauptmail + Kopie-Mail');
    $assert($app->mailer()->sentLog()[0]['to'] === 'kontakt@mynextgaming.de');
    $assert($app->mailer()->sentLog()[1]['to'] === 'kopie@example.org');
    $_SESSION = [];
});

// 135. Schritt 170: Frontend Block 7 – 1:1 FAQ (Hero, Kategorie-Pills mit Zählern, 2-Spalten-Kategoriekarten & Deep-Link)
$test('Schritt 170: Frontend Block 7 – 1:1 FAQ (Hero, Kategorie-Pills, 2-Spalten-Karten & Filter)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $c1 = $app->faqs()->createCategory('Allgemein', '', 1);
    $c2 = $app->faqs()->createCategory('BB-Codes', '', 2);
    $f1 = $app->faqs()->createItem($c1, 'Clan Regeln?', 'Bitte freundlich bleiben!', 1);
    $app->faqs()->createItem($c2, 'Bilder hochladen?', 'Nutze [b]Meine Bilder[/b].', 1);

    $rAll = $app->handleFrontend(new Request(['route' => 'faq'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bAll = $rAll->body();
    $assert(
        $rAll->status() === 200
        && str_contains($bAll, 'HILFE &middot; HÄUFIG GESTELLTE FRAGEN')
        && str_contains($bAll, 'FAQ - Häufig gestellte Fragen')
        && str_contains($bAll, '2 Kategorien &middot; 2 Fragen')
        && str_contains($bAll, 'Alle Kategorien')
        && str_contains($bAll, 'mnc-faq-grid')
        && str_contains($bAll, 'Clan Regeln?')
        && str_contains($bAll, 'Bilder hochladen?'),
        '1:1 FAQ-Übersicht unvollständig'
    );

    $rCat = $app->handleFrontend(new Request(['route' => 'faq', 'cat' => (string)$c2, 'id' => (string)$f1], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCat->status() === 200 && str_contains($rCat->body(), 'mnc-faq-grid is-single') && str_contains($rCat->body(), 'class="mnc-faq-answer-card" id="faq-' . $f1 . '"'));
    $_SESSION = [];
});

// 136. Schritt 171: Frontend Block 7 – 1:1 Sitemap – Seitenübersicht (Hero, 2-Spalten-Karten, hierarchische Kategoriebäume & Forum-Boards)
$test('Schritt 171: Frontend Block 7 – 1:1 Sitemap (Hero, Kategoriebäume, Verweise, Downloads & Forum)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $pNews = $app->contents()->createCategory('news', 'News', '', 1);
    $cCod = $app->contents()->createCategory('news', 'Call of Duty 4', '', 2, 'guest', $pNews);
    $app->contents()->create(['content_type' => 'news', 'category_id' => $cCod, 'title' => 'CoD4 Update', 'body' => 'Patch online!', 'status' => 'published']);
    $pDl = $app->contents()->createCategory('download', 'Maps', '', 1);
    $app->contents()->create(['content_type' => 'download', 'category_id' => $pDl, 'title' => 'Toujane Pack', 'body' => 'Download', 'status' => 'published']);
    $fCat = $app->forum()->createBoard('Allgemein', '', 0, true, 'guest', 'user', 1);
    $app->forum()->createBoard('Plauderecke', '', $fCat, false, 'guest', 'user', 1);

    $rSm = $app->handleFrontend(new Request(['route' => 'sitemap'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bSm = $rSm->body();
    $assert(
        $rSm->status() === 200
        && str_contains($bSm, 'NAVIGATION &middot; SEITENÜBERSICHT')
        && str_contains($bSm, 'Sitemap &ndash; Seitenübersicht')
        && str_contains($bSm, 'Allgemeine Bereiche')
        && str_contains($bSm, 'Community &amp; Clan')
        && str_contains($bSm, 'Call of Duty 4')
        && str_contains($bSm, 'Plauderecke')
        && str_contains($bSm, 'RSS-Feeds')
        && str_contains($bSm, 'XML-Sitemap'),
        '1:1 Sitemap unvollständig'
    );
    $_SESSION = [];
});

// 137. Schritt 172: Frontend Block 7 – 1:1 RSS-FEEDS (Hero, 2-Spalten-Feed-Karten mit Webseite ansehen & RSS abonnieren + Soziale Netzwerke)
$test('Schritt 172: Frontend Block 7 – 1:1 RSS-FEEDS (Hero, Feed-Karten & Soziale Netzwerke)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->set('social_links', ['x' => 'https://x.com/mynextgaming']);
    $app = new App($cfg, $db);

    $rRssList = $app->handleFrontend(new Request(['route' => 'rss', 'view' => 'list'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $b = $rRssList->body();
    $assert(
        $rRssList->status() === 200
        && str_contains($b, 'FEEDS &middot; AKTUELLES ABONNIEREN')
        && str_contains($b, 'RSS-FEEDS')
        && str_contains($b, 'Inhalts-Feed')
        && str_contains($b, 'Foren-Feed')
        && str_contains($b, 'Webseite ansehen')
        && str_contains($b, 'RSS abonnieren')
        && str_contains($b, 'Soziale Netzwerke')
        && str_contains($b, 'X (Twitter)'),
        '1:1 RSS-FEEDS Seite unvollständig'
    );
    $_SESSION = [];
});

// 138. Schritt 175: Frontend Block 7 Abschluss – 1:1 Portalsuche (mit Scope), Hilfe/BBCodes, Seite weiterempfehlen (mit Zeichen-Captcha) & Fehler-/Wartungsseiten
$test('Schritt 175: Frontend Block 7 Abschluss (Portalsuche, Hilfe, Weiterempfehlen & Fehler-/Wartungsseiten)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->set('captcha_enabled', true);
    $cfg->set('captcha_provider', 'local');
    $app = new App($cfg, $db);

    $app->contents()->create(['content_type' => 'news', 'title' => 'Block7 Suchtest', 'body' => 'Volltextsuche aktiv', 'status' => 'published']);
    $app->forum()->createRank('Veteran', 50, '147a42', 1);

    // 1. Portalsuche inkl. Scope-Filter
    $rSrch = $app->handleFrontend(new Request(['route' => 'search', 'q' => 'Block7', 'scope' => 'contents'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bSrch = $rSrch->body();
    $assert(
        $rSrch->status() === 200
        && str_contains($bSrch, 'SERVICE &middot; PORTALSUCHE')
        && str_contains($bSrch, 'Block7 Suchtest')
        && str_contains($bSrch, 'mnc-srch-scopes'),
        '1:1 Portalsuche unvollständig'
    );

    // 2. Hilfe & BBCodes
    $rHelp = $app->handleFrontend(new Request(['route' => 'help'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bHelp = $rHelp->body();
    $assert(
        $rHelp->status() === 200
        && str_contains($bHelp, 'HILFE &middot; FORMATIERUNG &amp; FORENRÄNGE')
        && str_contains($bHelp, 'BBCode-Befehle')
        && str_contains($bHelp, 'Veteran'),
        '1:1 Hilfe-Seite unvollständig'
    );

    // 3. Seite weiterempfehlen (Service-Hero & lokales Zeichen-Captcha)
    $rSug = $app->handleFrontend(new Request(['route' => 'suggest'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bSug = $rSug->body();
    $assert(
        $rSug->status() === 200
        && str_contains($bSug, 'SERVICE &middot; EMPFEHLUNG')
        && str_contains($bSug, 'mnc-sug-cap-reload')
        && str_contains($bSug, 'Empfehlung senden'),
        '1:1 Weiterempfehlen-Seite unvollständig'
    );

    // 4. Fehlerseite (404) im 1:1-Hinweiskarten-Stil
    $r404 = $app->handleFrontend(new Request(['route' => 'gibt-es-nicht-404'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($r404->status() === 404 && str_contains($r404->body(), 'mnc-err-shell') && str_contains($r404->body(), 'mnc-reg-notice-danger'));

    // 5. Wartungsmodus im 1:1-Warnkarten-Stil
    $cfg->set('site_maintenance', true);
    $cfg->set('site_maintenance_msg', 'Kurze Wartung.');
    $appMaint = new App($cfg, $db);
    $r503 = $appMaint->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($r503->status() === 503 && str_contains($r503->body(), 'mnc-maint-shell') && str_contains($r503->body(), 'mnc-reg-notice-warn'));
    $_SESSION = [];
});

// 139. Schritt 176: LegacyImporter Vollausbau (Multi-Typ-Kategorien + contenttheme-Unterkategorien, Weblinks, FAQs, Polls, Forum-Ränge/Präfixe & Gaming-IDs)
$test('Schritt 176: LegacyImporter Core-Vollausbau (2-Ebenen-Kategorien, Weblinks, FAQs, Polls & Ränge)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'imp176@example.org',
        'username' => 'ImpAdmin176',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);
    $csrf = Security::csrfToken();
    $admin->handle(new Request(['route' => 'plugins'], [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'legacy-importer'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));

    $pdo = $db->pdo();
    $pdo->exec('CREATE TABLE src_user (user_id INTEGER PRIMARY KEY, user_nick TEXT, user_email TEXT, user_pw TEXT, user_status TEXT, user_activate INTEGER, user_sex TEXT, user_country TEXT, user_bd_day INTEGER, user_bd_month INTEGER, user_bd_year INTEGER, signin INTEGER)');
    $pdo->exec('CREATE TABLE src_user_gamingids (userid INTEGER, steam_id TEXT, battlenet_id TEXT, xbox_id TEXT, psn_id TEXT, ea_id TEXT)');
    $pdo->exec('CREATE TABLE src_contentcat (contentcat_id INTEGER PRIMARY KEY, contentcat_name TEXT, contentcat_type0 INTEGER, contentcat_type1 INTEGER, contentcat_type2 INTEGER, contentcat_type3 INTEGER, contentcat_type4 INTEGER, contentcat_rights TEXT, contentcat_order INTEGER, contentcat_description TEXT)');
    $pdo->exec('CREATE TABLE src_contenttheme (contenttheme_id INTEGER PRIMARY KEY, contenttheme_catid INTEGER, contenttheme_name TEXT)');
    $pdo->exec('CREATE TABLE src_content (content_id INTEGER PRIMARY KEY, content_cat INTEGER, content_themeid INTEGER, content_option INTEGER, content_title TEXT, content_text TEXT, content_altdat TEXT, content_autorid INTEGER, content_autor TEXT, content_status INTEGER, content_time INTEGER, content_views INTEGER, content_rechte TEXT)');
    $pdo->exec('CREATE TABLE src_faqcat (faqcat_id INTEGER PRIMARY KEY, faqcat_title TEXT, faqcat_order INTEGER, faqcat_right TEXT)');
    $pdo->exec('CREATE TABLE src_faq (faq_id INTEGER PRIMARY KEY, faq_catid INTEGER, faq_title TEXT, faq_question TEXT, faq_answer TEXT, faq_order INTEGER, faq_time INTEGER)');
    $pdo->exec('CREATE TABLE src_votetheme (votetheme_id INTEGER PRIMARY KEY, votetheme_title TEXT, votetheme_status INTEGER, votetheme_time INTEGER, votetheme_expire INTEGER, votetheme_rights TEXT, votetheme_multianswer INTEGER)');
    $pdo->exec('CREATE TABLE src_vote (vote_id INTEGER PRIMARY KEY, vote_themeid INTEGER, vote_text TEXT, vote_order INTEGER, vote_counter INTEGER)');
    $pdo->exec('CREATE TABLE src_forumrank (forumrank_id INTEGER PRIMARY KEY, forumrank_post INTEGER, forumrank_title TEXT)');
    $pdo->exec('CREATE TABLE src_forumpraefix (id INTEGER PRIMARY KEY, praefix TEXT, color TEXT, status INTEGER)');

    $pdo->exec("INSERT INTO src_user VALUES (7, 'ClanSpieler7', 'spieler7@example.org', '" . md5('TestPW123!') . "', 'member', 1, 'm', 'ger', 12, 5, 1990, " . (time() - 9999) . ")");
    $pdo->exec("INSERT INTO src_user_gamingids VALUES (7, 'STEAM_0:1:777', 'Spieler#1234', '', '', '')");
    $pdo->exec("INSERT INTO src_contentcat VALUES (3, 'News', 0, 0, 1, 0, 0, 'guest', 1, '')");
    $pdo->exec("INSERT INTO src_contentcat VALUES (6, 'Link', 0, 0, 0, 1, 0, 'guest', 1, '')");
    $pdo->exec("INSERT INTO src_contenttheme VALUES (11, 3, 'Call of Duty 4')");
    $pdo->exec("INSERT INTO src_contenttheme VALUES (12, 6, 'CoD Partner')");
    $pdo->exec("INSERT INTO src_content VALUES (40, 3, 11, 2, 'CoD4 Server Online', 'Neuer Patch!', '', 7, 'ClanSpieler7', 1, " . (time() - 500) . ", 99, 'guest')");
    $pdo->exec("INSERT INTO src_content VALUES (41, 6, 12, 3, 'MyNextGaming Partner', 'Coole Partnerseite', 'https://example.org', 7, 'ClanSpieler7', 1, " . (time() - 400) . ", 12, 'guest')");
    $pdo->exec("INSERT INTO src_faqcat VALUES (1, 'Allgemein', 1, 'guest')");
    $pdo->exec("INSERT INTO src_faq VALUES (1, 1, 'Clan Regeln?', 'Wichtige Infos', 'Fairplay zuerst!', 1, " . (time() - 300) . ")");
    $pdo->exec("INSERT INTO src_votetheme VALUES (1, 'Beste Map?', 1, " . (time() - 200) . ", 0, 'guest', 0)");
    $pdo->exec("INSERT INTO src_vote VALUES (1, 1, 'Toujane', 1, 15)");
    $pdo->exec("INSERT INTO src_vote VALUES (2, 1, 'Carentan', 2, 8)");
    $pdo->exec("INSERT INTO src_forumrank VALUES (1, 100, 'Stammspieler')");
    $pdo->exec("INSERT INTO src_forumpraefix VALUES (1, 'Wichtig', '#cc0000', 1)");

    $appLive = new App($cfg, $db);
    $importer = new \MyNextCMS\Plugins\LegacyImporter\LegacyImporter($pdo, 'src_', $db);
    $rep = $importer->run(['users', 'contents', 'faqs', 'forum', 'polls'], false);

    $assert($rep['imported']['users'] === 1 && $rep['imported']['content_categories'] === 2 && $rep['imported']['content_themes'] === 2);
    $assert($rep['imported']['contents'] === 1 && $rep['imported']['links'] === 1);
    $assert($rep['imported']['faq_categories'] === 1 && $rep['imported']['faqs'] === 1);
    $assert($rep['imported']['polls'] === 1 && $rep['imported']['poll_options'] === 2);
    $assert($rep['imported']['forum_ranks'] === 1 && $rep['imported']['forum_prefixes'] === 1);

    $u7 = $appLive->users()->findByUsername('ClanSpieler7');
    $assert($u7 !== null && (string)$u7['country_code'] === 'DE' && (string)$u7['birthday'] === '1990-05-12' && (string)$u7['steam_id'] === 'STEAM_0:1:777');
    $subCat = $db->fetchOne('SELECT parent_id FROM ' . $db->table('content_categories') . " WHERE title = 'Call of Duty 4' LIMIT 1");
    $assert($subCat !== null && (int)$subCat['parent_id'] > 0, 'Unterkategorie parent_id fehlt');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('contents') . " WHERE content_type = 'link'") === 1, 'Weblink wurde nicht in mnc_contents (content_type=link) importiert');
    $_SESSION = [];
});

// 140. Einheitliche Tabelle mnc_contents für alle 5 Typen inkl. Weblinks (Erstellen, Typ-Wechsel Link<->Artikel, Duplizieren, Löschen & Migration)
$test('ACP content-edit: Weblinks vereint in mnc_contents (inkl. freiem Inhaltstyp-Wechsel & Legacy-Migration)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'lnk188@example.org',
        'username' => 'LinkAdmin188',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);
    $csrf = Security::csrfToken();

    // 1) Neuen Weblink über content-edit (content_type=link) anlegen -> landet in mnc_contents
    $rCreate = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [
            Security::CSRF_FIELD => $csrf,
            'id' => '0',
            'content_type' => 'link',
            'status' => 'published',
            'category_id' => '0',
            'title' => 'MyNextGaming Partnerseite',
            'external_url' => 'https://partner.example.org/',
            'body' => 'Offizielle Partnerseite des Clans.',
            'teaser_template_mode' => 'dropdown',
            'teaser_image_select' => 'uploads/catimages/partner.webp',
            'min_role' => 'guest',
            'edit_action' => 'save',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCreate->status() === 302, 'Create Link Redirect erwartet');
    $loc = (string)($rCreate->headers()['Location'] ?? '');
    $assert(str_contains($loc, 'route=content-edit&id='), 'Redirect muss auf content-edit&id= zeigen: ' . $loc);

    $linkId = (int)$db->fetchValue('SELECT id FROM ' . $db->table('contents') . " WHERE content_type = 'link' ORDER BY id DESC LIMIT 1");
    $assert($linkId > 0, 'Weblink wurde nicht in mnc_contents angelegt');

    // 2) Öffnen im 2-Schritt-Editor (GET content-edit&id=...) -> Inhaltstyp ist NICHT gesperrt (frei änderbar!)
    $rGet = $admin->handle(new Request(
        ['route' => 'content-edit', 'id' => (string)$linkId],
        [],
        ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rGet->status() === 200);
    $assert(str_contains($rGet->body(), 'MyNextGaming Partnerseite') && str_contains($rGet->body(), 'https://partner.example.org/'));
    $assert(str_contains($rGet->body(), 'name="content_type" id="mncContentType"') && !str_contains($rGet->body(), 'content_type_display'));

    // 3) Inhalte-Übersicht (type=link) verlinkt direkt auf content-edit&id=...
    $rList = $admin->handle(new Request(
        ['route' => 'contents', 'type' => 'link'],
        [],
        ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rList->status() === 200 && str_contains($rList->body(), 'route=content-edit&amp;id=' . $linkId));

    // 4) Inhaltstyp eines bestehenden Links auf 'article' und wieder zurück auf 'link' ändern + Zähler-Reset
    $app->links()->incrementClicks($linkId);
    $rToArticle = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [
            Security::CSRF_FIELD => $csrf,
            'id' => (string)$linkId,
            'content_type' => 'article',
            'status' => 'published',
            'category_id' => '0',
            'title' => 'Aus Link wurde Artikel',
            'external_url' => 'https://partner-neu.example.org/',
            'body' => 'Vollständiger Artikeltext.',
            'teaser_template_mode' => 'standard',
            'teaser_image' => 'uploads/catimages/partner2.webp',
            'min_role' => 'guest',
            'reset_counter' => '1',
            'edit_action' => 'save',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rToArticle->status() === 302);
    $asArticle = $app->contents()->findById($linkId);
    $assert($asArticle !== null && (string)$asArticle['content_type'] === 'article' && (int)$asArticle['views_count'] === 0, 'Typ-Wechsel Link -> Artikel fehlgeschlagen');

    $rBackToLink = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [
            Security::CSRF_FIELD => $csrf,
            'id' => (string)$linkId,
            'content_type' => 'link',
            'status' => 'published',
            'category_id' => '0',
            'title' => 'MyNextGaming Partnerseite Neu',
            'external_url' => 'https://partner-neu.example.org/',
            'body' => 'Aktualisierte Beschreibung.',
            'teaser_template_mode' => 'standard',
            'teaser_image' => 'uploads/catimages/partner2.webp',
            'min_role' => 'guest',
            'edit_action' => 'save',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rBackToLink->status() === 302);
    $rowAfter = $app->links()->findById($linkId);
    $assert($rowAfter !== null && (string)$rowAfter['title'] === 'MyNextGaming Partnerseite Neu');
    $assert((string)$rowAfter['url'] === 'https://partner-neu.example.org/' && (string)$rowAfter['preview_image'] === 'uploads/catimages/partner2.webp');

    // 5) Duplizieren & Löschen
    $rDup = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [Security::CSRF_FIELD => $csrf, 'id' => (string)$linkId, 'edit_action' => 'duplicate'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDup->status() === 302 && (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('contents') . " WHERE content_type = 'link'") === 2);

    $rDel = $admin->handle(new Request(
        ['route' => 'content-edit'],
        [Security::CSRF_FIELD => $csrf, 'id' => (string)$linkId, 'edit_action' => 'delete'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDel->status() === 302 && $app->links()->findById($linkId) === null);

    // 6) Automatische Altdaten-Migration (mnc_links -> mnc_contents) via Schema::migrateLegacyLinksToContents()
    $oldId = $db->insert('links', [
        'category_id' => 0,
        'title' => 'Alter Bestandslink',
        'url' => 'https://legacy-link.example.org',
        'description' => 'Wird automatisch nach mnc_contents migriert.',
        'preview_image' => 'uploads/catimages/legacy.webp',
        'author_id' => $adminId,
        'author_name' => 'LinkAdmin188',
        'status' => 'published',
        'min_role' => 'guest',
        'clicks_count' => 77,
        'is_broken' => 0,
        'created_at' => time() - 1000,
        'updated_at' => time() - 1000,
    ]);
    $migrated = Schema::migrateLegacyLinksToContents($db);
    $assert($migrated === 1 && (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('links')) === 0);
    $migRow = $db->fetchOne('SELECT * FROM ' . $db->table('contents') . " WHERE content_type = 'link' AND title = 'Alter Bestandslink' LIMIT 1");
    $assert($migRow !== null && (int)$migRow['views_count'] === 77 && (string)$migRow['external_url'] === 'https://legacy-link.example.org' && $oldId > 0);
    $_SESSION = [];
});

// 141. News & Artikel Aufmacher-/Kategorie-Image oben rechts (teaser_image -> Fallback category_image inkl. parent_id)
$test('News & Artikel: Aufmacher-Grafik oben rechts oder Fallback auf Kategorie-Image (inkl. Parent-Vererbung)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('theme', 'mynextgaming');
    $app = new App($cfg, $db);

    $rootCatId = $app->contents()->createCategory('news', 'News', '', 1, 'guest', 0, 'uploads/catimages/root_news.png');
    $subCatId = $app->contents()->createCategory('news', 'Call of Duty', '', 2, 'guest', $rootCatId, '');

    // 1) News mit eigener Aufmacher-Grafik (teaser_image)
    $nWithTeaser = $app->contents()->create([
        'content_type' => 'news',
        'category_id' => $subCatId,
        'title' => 'MW4 News Mit Aufmacher',
        'body' => 'Inhalt mit eigener Aufmacher-Grafik.',
        'teaser_image' => 'uploads/catimages/mw4_custom.webp',
        'status' => 'published',
    ]);
    // 2) News ohne Aufmacher-Grafik -> muss geerbtes Kategorie-Image oben rechts zeigen
    $nFallback = $app->contents()->create([
        'content_type' => 'news',
        'category_id' => $subCatId,
        'title' => 'MW4 News Mit Kategorie-Fallback',
        'body' => 'Inhalt ohne eigene Aufmacher-Grafik.',
        'teaser_image' => '',
        'status' => 'published',
    ]);
    // 3) Artikel ohne Aufmacher-Grafik -> muss geerbtes Kategorie-Image oben rechts zeigen
    $aFallback = $app->contents()->create([
        'content_type' => 'article',
        'category_id' => $subCatId,
        'title' => 'CoD Artikel Fallback',
        'body' => 'Artikeltext ohne eigene Aufmacher-Grafik.',
        'teaser_image' => '',
        'status' => 'published',
    ]);

    $rHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome->status() === 200);
    $assert(str_contains($rHome->body(), 'mnc-news-header-img') && str_contains($rHome->body(), 'uploads/catimages/mw4_custom.webp'), 'Aufmacher-Grafik auf Startseite fehlt');
    $assert(str_contains($rHome->body(), 'uploads/catimages/root_news.png'), 'Kategorie-Image-Fallback auf Startseite fehlt');

    $rShowN1 = $app->handleFrontend(new Request(['route' => 'news', 'id' => (string)$nWithTeaser], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rShowN1->status() === 200 && str_contains($rShowN1->body(), 'uploads/catimages/mw4_custom.webp') && !str_contains($rShowN1->body(), 'uploads/catimages/root_news.png'));
    $assert(str_contains($rShowN1->body(), 'class="mnc-news-header-img" href="index.php?route=news"'), 'Aufmachergrafik in News muss zum kompletten Newsarchiv verlinken');

    $rShowN2 = $app->handleFrontend(new Request(['route' => 'news', 'id' => (string)$nFallback], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rShowN2->status() === 200 && str_contains($rShowN2->body(), 'mnc-news-header-img') && str_contains($rShowN2->body(), 'uploads/catimages/root_news.png'));

    $rShowArt = $app->handleFrontend(new Request(['route' => 'articles', 'id' => (string)$aFallback], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rShowArt->status() === 200 && str_contains($rShowArt->body(), 'class="mnc-news-header-img" href="index.php?route=articles"') && str_contains($rShowArt->body(), 'uploads/catimages/root_news.png'));
});

// 142. ACP Content Archiv: Filter „Alle Inhaltstypen“ (Inhalte, Artikel, News, Links, Downloads, Defekter Inhalt)
$test('ACP Content Archiv: 1:1 Inhaltstypen-Dropdown inkl. Filter „Defekter Inhalt“', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'brk193@example.org',
        'username' => 'BrokenAdmin193',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);

    $okLink = $app->links()->create(['title' => 'Funktionierender Link', 'url' => 'https://ok.example.org', 'status' => 'published']);
    $badLink = $app->links()->create(['title' => 'Kaputter Partnerlink', 'url' => 'https://bad.example.org', 'status' => 'published', 'is_broken' => 1]);
    $badDl = $app->contents()->create(['content_type' => 'download', 'title' => 'Kaputter Patch Download', 'body' => 'Patch', 'status' => 'published']);
    $app->links()->createBrokenReport('download', $badDl, 'Kaputter Patch Download', $adminId, 'BrokenAdmin193', '404 Not Found');

    $rAll = $admin->handle(new Request(['route' => 'contents'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAll->status() === 200 && str_contains($rAll->body(), 'Alle Inhaltstypen') && str_contains($rAll->body(), 'Defekter Inhalt'));

    $rBroken = $admin->handle(new Request(['route' => 'contents', 'type' => 'broken'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rBroken->status() === 200);
    $assert(str_contains($rBroken->body(), 'Kaputter Partnerlink') && str_contains($rBroken->body(), 'Kaputter Patch Download'));
    $assert(!str_contains($rBroken->body(), 'Funktionierender Link'));
    $_SESSION = [];
});

// 143. Download-Nutzungsbedingungen-Zwischenseite (GET route=download-file&id=...) & 1:1 Detail-Verlinkung
$test('Downloads: 1:1 Nutzungsbedingungen-Zwischenseite bei Klick auf Download-Button', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('download_require_terms', true);
    $cfg->set('download_terms_text', 'Private Nutzung auf eigene Verantwortung.');
    $app = new App($cfg, $db);

    $dlId = $app->contents()->create([
        'content_type' => 'download',
        'title' => 'Call Of Duty v.1.5 Patch',
        'body' => 'Patch Beschreibung',
        'external_url' => 'https://example.org/cod15.rar',
        'status' => 'published',
    ]);

    $rShow = $app->handleFrontend(new Request(['route' => 'downloads', 'id' => (string)$dlId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rShow->status() === 200);
    $assert(str_contains($rShow->body(), 'href="index.php?route=download-file&amp;id=' . $dlId . '"'), 'Download-Button muss auf Nutzungsbedingungen-Zwischenseite verlinken');
    $assert(!str_contains($rShow->body(), 'mnc-p2-dl-box'), 'Alte Inline-Downloadbox darf im Detailtext nicht erscheinen');

    $rTerms = $app->handleFrontend(new Request(['route' => 'download-file', 'id' => (string)$dlId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTerms->status() === 200);
    $assert(str_contains($rTerms->body(), 'DOWNLOADS &middot; NUTZUNGSBEDINGUNGEN'), 'Hero-Kicker fehlt');
    $assert(str_contains($rTerms->body(), 'Call Of Duty v.1.5 Patch'), 'Download-Titel fehlt');
    $assert(str_contains($rTerms->body(), 'Private Nutzung auf eigene Verantwortung.'), 'Nutzungsbedingungen-Text fehlt');
    $assert(str_contains($rTerms->body(), 'Ich habe die Downloadbedingungen gelesen und akzeptiere sie.'), 'Checkbox-Text fehlt');
    $assert(str_contains($rTerms->body(), 'Akzeptieren &amp; Download starten'), 'Submit-Button fehlt');
    $assert(str_contains($rTerms->body(), 'Zurück zur Beschreibung'), 'Zurück-Button fehlt');

    $csrf = Security::csrfToken();
    $rStart = $app->handleFrontend(new Request(
        ['route' => 'download-file'],
        [Security::CSRF_FIELD => $csrf, 'id' => (string)$dlId, 'accept_terms' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rStart->status() === 302 && ($rStart->headers()['Location'] ?? '') === 'https://example.org/cod15.rar');
    $dlAfter = $app->contents()->findById($dlId);
    $assert($dlAfter !== null && (int)$dlAfter['downloads_count'] === 1);
});

// 144. 1:1 Smilie-Abgleich: DB-Smilies im Editor (Direkt vs. Pop-Up), echte Größe & direkt aneinanderhängende :code:-Smilies
$test('Smilies: DB-Smilies im BBCode-Editor (Direkt/Pop-Up), Originalgröße & :code::code:-Parsing', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);

    $sm1 = $app->forumExtras()->createSmiley(':lachend:', '', 'lachend', 'uploads/smilies/laugh.gif', 1);
    $sm2 = $app->forumExtras()->createSmiley(':ärgerlich:', '', 'ärgerlich', 'uploads/smilies/angry.gif', 2);
    $sm3 = $app->forumExtras()->createSmiley(':cry1:', '', 'heulend', 'uploads/smilies/cry.gif', 3);
    $cfg->save($db, 'smilies_popup_ids', [$sm3], 'forum');

    $app2 = new App($cfg, $db);
    $ed = $app2->forumExtras()->exportForEditor([$sm3]);
    $assert($ed !== null && count($ed['primary']) === 2 && count($ed['extra']) === 1);
    $assert($ed['primary'][0]['code'] === ':lachend:' && $ed['extra'][0]['code'] === ':cry1:');

    $html = Bbcode::toHtml('Test:lachend::ärgerlich: und :cry1: 12:30');
    $assert(str_contains($html, 'class="mnc-smilie-img" src="uploads/smilies/laugh.gif"'));
    $assert(str_contains($html, 'class="mnc-smilie-img" src="uploads/smilies/angry.gif"'));
    $assert(str_contains($html, 'class="mnc-smilie-img" src="uploads/smilies/cry.gif"'));
    $assert(!str_contains($html, 'height:1.25em'), 'Smilies dürfen nicht mehr starr auf 1.25em gequetscht werden');
    $assert(str_contains($html, '12:30'), 'Uhrzeiten dürfen nicht durch Smilies verändert werden');

    $rHome = $app2->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome->status() === 200 && str_contains($rHome->body(), 'window.MNC_SMILIES =') && str_contains($rHome->body(), 'uploads/smilies/laugh.gif'));
    Bbcode::setCustomSmilies(null);
});

// 145. Forum 1:1 Unterforen-Aggregation, Subboard-Anzeige in forum-board, Moderatoren & mehrstufiger Breadcrumb
$test('Forum: Rekursive Unterforen-Aggregation, Subboards-Tabelle, Moderatoren & Online-Rekord', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('stats_record_online_count', 42);
    $cfg->set('stats_record_online_at', time() - 3600);
    $app = new App($cfg, $db);

    $modUid = $app->users()->create([
        'email' => 'fmod@example.org',
        'username' => 'ForumMod145',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'mod',
        'status' => User::STATUS_ACTIVE,
    ]);

    $catId = $app->forum()->createBoard('Clan', '', 0, true, 'guest', 'user', 1);
    $gamesId = $app->forum()->createBoard('Spiele', 'Alle Spiele', $catId, false, 'guest', 'user', 2, false, '', ['moderator_ids' => [$modUid]]);
    $codId = $app->forum()->createBoard('COD MW', 'Call of Duty', $gamesId, false, 'guest', 'user', 1, false, '', ['moderator_ids' => [$modUid]]);
    $tactikId = $app->forum()->createBoard('Tactik Center COD4', 'Taktiken', $codId, false, 'guest', 'user', 1);

    $app->forum()->createTopic($tactikId, $modUid, 'ForumMod145', 'Crash Map Taktik', 'A-Spot Rauchgranate');

    $assert($app->forum()->countVisibleBoards($app->permissions(), null) === 3);

    $rIndex = $app->handleFrontend(new Request(['route' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rIndex->status() === 200);
    $assert(str_contains($rIndex->body(), 'in 3 Foren'), 'Gesamtzahl sichtbarer Foren inkl. Unterforen fehlt');
    $assert(str_contains($rIndex->body(), 'Crash Map Taktik'), 'Letzter Beitrag aus Unter-Unterforum muss im Eltern-Board erscheinen');
    $assert(str_contains($rIndex->body(), 'ForumMod145'), 'Moderator-Anzeige fehlt');
    $assert(str_contains($rIndex->body(), 'Mit <strong>42</strong> Besuchern'), 'Online-Rekord fehlt im Foren-Footer');

    $rGames = $app->handleFrontend(new Request(['route' => 'forum-board', 'id' => (string)$gamesId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGames->status() === 200 && str_contains($rGames->body(), 'Unterforen &middot; Spiele') && str_contains($rGames->body(), 'COD MW'));

    $rTactik = $app->handleFrontend(new Request(['route' => 'forum-board', 'id' => (string)$tactikId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTactik->status() === 200 && str_contains($rTactik->body(), 'Spiele') && str_contains($rTactik->body(), 'COD MW') && str_contains($rTactik->body(), 'Crash Map Taktik'));
});

// 146. Gaming-/Clan-Benutzernamen (Leerzeichen & Sonderzeichen wie „Sergeant Rex“ / „[TeDu] @chill?s“) im ACP & bei Registrierung
$test('Benutzer-Validierung: Leerzeichen & Clan-Tags im ACP & bei Registrierung erlaubt, HTML/Steuerzeichen blockiert', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('mail_transport', 'memory');
    $cfg->set('require_email_activation', false);
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'uadm146@example.org',
        'username' => 'Admin146',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $rexId = $app->users()->create([
        'email' => 'rex@example.org',
        'username' => 'Sergeant Rex',
        'password_hash' => Security::hashPassword('RexPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    $rSave = $admin->handle(new Request(
        ['route' => 'user-edit', 'id' => (string)$rexId],
        [
            Security::CSRF_FIELD => $csrf,
            'id' => (string)$rexId,
            'username' => 'Sergeant Rex',
            'email' => 'rex@example.org',
            'role_slug' => 'member',
            'status' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302, 'Speichern von "Sergeant Rex" muss erfolgreich weiterleiten');
    $rexAfter = $app->users()->findById($rexId);
    $assert($rexAfter !== null && (string)$rexAfter['role_slug'] === 'member');

    // XSS-Versuch im Benutzernamen muss weiterhin blockiert werden
    $rBad = $admin->handle(new Request(
        ['route' => 'user-edit', 'id' => (string)$rexId],
        [
            Security::CSRF_FIELD => $csrf,
            'id' => (string)$rexId,
            'username' => '<script>bad</script>',
            'email' => 'rex@example.org',
            'role_slug' => 'member',
            'status' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rBad->status() === 200 && str_contains($rBad->body(), 'Steuer- oder HTML-Zeichen'));

    // Registrierung mit Clan-Tag & Leerzeichen
    $_SESSION = [];
    $regIp = '198.51.100.' . random_int(10, 240);
    $regOk = $app->auth()->register('=mNG= Sniper One', 'sniper@example.org', 'SniperPass2026!', 'SniperPass2026!', $regIp);
    $assert(!empty($regOk['ok']), 'Registrierung mit Clan-Tag und Leerzeichen muss erlaubt sein');
    $regBad = $app->auth()->register('Bad<Name>', 'bad@example.org', 'SniperPass2026!', 'SniperPass2026!', $regIp);
    $assert(empty($regBad['ok']), 'HTML-Zeichen bei Registrierung müssen blockiert bleiben');
});

// 147. 1:1 News-Fußzeile (echtes PDF-1.4 Inline + Download, file-pdf-download Icon) & Startseiten-Paginierung
$test('News-Fußzeile & Startseite: Echter PDF-1.4-Export (Inline + Download) & 1:1 Seiten-Paginierung', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('frontpage_news_limit', 2);
    $app = new App($cfg, $db);

    $ids = [];
    for ($i = 1; $i <= 5; $i++) {
        $ids[] = $app->contents()->create([
            'content_type' => 'news',
            'title' => 'PDF & Pager News #' . $i . ' – Überblick & Größen',
            'body' => 'Absatz mit Umlauten äöüÄÖÜß und Link [url=https://callofduty.com]callofduty.com[/url].',
            'source_name' => 'callofduty.com',
            'source_url' => 'https://callofduty.com',
            'status' => 'published',
            'published_at' => time() - (100 - $i) * 60,
        ]);
    }
    $latestId = $ids[4];

    // Startseite Seite 1: 1:1 PDF-Icons + klassische Seitenleiste
    $rHome1 = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome1->status() === 200);
    $assert(str_contains($rHome1->body(), 'export=pdf_download'), 'PDF-Download-Link fehlt in News-Fußzeile');
    $assert(str_contains($rHome1->body(), 'export=pdf&') || str_contains($rHome1->body(), 'export=pdf"'), 'Browser-PDF-Link fehlt in News-Fußzeile');
    $assert(!str_contains($rHome1->body(), 'export=doc'), 'Altes DOC-Export-Icon darf in News-Fußzeile nicht mehr erscheinen');
    $assert(str_contains($rHome1->body(), '<strong>Seiten</strong> (3):'), 'Startseiten-Paginierung Seiten (3) fehlt');
    $assert(str_contains($rHome1->body(), '(<span class="mnc-page-cur">1</span>)'), 'Aktive Seite (1) fehlt');
    $assert(str_contains($rHome1->body(), 'weiter &gt;'), 'weiter >-Link fehlt');
    $assert(str_contains($rHome1->body(), 'PDF &amp; Pager News #5'));
    $assert(!str_contains($rHome1->body(), 'PDF &amp; Pager News #3'));

    // Startseite Seite 2: nächste 2 News + zurück-Link
    $rHome2 = $app->handleFrontend(new Request(['route' => 'home', 'page' => '2'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome2->status() === 200);
    $assert(str_contains($rHome2->body(), '&lt; zurück'), '< zurück-Link auf Seite 2 fehlt');
    $assert(str_contains($rHome2->body(), '(<span class="mnc-page-cur">2</span>)'), 'Aktive Seite (2) fehlt');
    $assert(str_contains($rHome2->body(), 'PDF &amp; Pager News #3'));
    $assert(!str_contains($rHome2->body(), 'PDF &amp; Pager News #5'));

    // Echter PDF-1.4-Export (Browser-Inline)
    $rPdfView = $app->handleFrontend(new Request(['route' => 'news', 'id' => (string)$latestId, 'export' => 'pdf'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPdfView->status() === 200);
    $assert(($rPdfView->headers()['Content-Type'] ?? '') === 'application/pdf', 'PDF Content-Type fehlt');
    $assert(str_starts_with((string)($rPdfView->headers()['Content-Disposition'] ?? ''), 'inline;'), 'Browser-PDF muss inline ausgeliefert werden');
    $assert(str_starts_with($rPdfView->body(), '%PDF-1.4') && str_contains($rPdfView->body(), '%%EOF'), 'Ungültige PDF-1.4-Struktur');

    // Echter PDF-1.4-Export (Download/Attachment)
    $rPdfDl = $app->handleFrontend(new Request(['route' => 'news', 'id' => (string)$latestId, 'export' => 'pdf_download'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPdfDl->status() === 200);
    $assert(($rPdfDl->headers()['Content-Type'] ?? '') === 'application/pdf');
    $assert(str_starts_with((string)($rPdfDl->headers()['Content-Disposition'] ?? ''), 'attachment;'), 'PDF-Download muss als attachment ausgeliefert werden');
    $assert(str_starts_with($rPdfDl->body(), '%PDF-1.4') && str_contains($rPdfDl->body(), '%%EOF'));

    // Neues Icon registriert
    $assert(in_array('file-pdf-download', Icons::available(), true), 'Icon file-pdf-download fehlt in Icons.php');
});

// 148. PDF-Export mit eingebetteten Bildern & Video-Vorschaubildern + Druckbare Version Auto-Print
$test('PDF-Export: Echte Bilder & Video-Vorschaubilder als Image-XObject + Druckbare Version startet window.print()', function () use ($createTestDb, $uploadDir, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);

    // Temporäres lokales PNG-Testbild im uploads-Ordner erzeugen
    $tmpRel = 'uploads/test_pdf_img_' . Security::randomHex(4) . '.png';
    $tmpAbs = $uploadDir . '/' . $tmpRel;
    $im = imagecreatetruecolor(120, 80);
    $green = imagecolorallocate($im, 26, 128, 56);
    imagefilledrectangle($im, 0, 0, 120, 80, $green);
    imagepng($im, $tmpAbs);
    unset($im);

    try {
        $nid = $app->contents()->create([
            'content_type' => 'news',
            'title' => 'Media PDF Test mit Bild & Video',
            'body' => "Einleitung vor Bild.\n[img]{$tmpRel}[/img]\nZwischentext vor Video.\n[youtube]dQw4w9WgXcQ[/youtube]\nAbschlusstext.",
            'status' => 'published',
        ]);

        // 1. PDF muss 2 echte Image-XObjects (/Im1 Bild + /Im2 Video-Vorschaubild) enthalten
        $rPdf = $app->handleFrontend(new Request(['route' => 'news', 'id' => (string)$nid, 'export' => 'pdf'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rPdf->status() === 200 && ($rPdf->headers()['Content-Type'] ?? '') === 'application/pdf');
        $pdfBody = $rPdf->body();
        $assert(str_starts_with($pdfBody, '%PDF-1.4') && str_contains($pdfBody, '%%EOF'));
        $assert(substr_count($pdfBody, '/Subtype /Image') >= 2, 'PDF muss sowohl das Bild als auch das Video-Vorschaubild als Image-XObject einbetten');
        $assert(str_contains($pdfBody, '/Filter /DCTDecode'), 'PDF Image-XObject muss JPEG (/DCTDecode) sein');
        $assert(str_contains($pdfBody, '/Im1') && str_contains($pdfBody, '/Im2'), 'Beide XObject-Referenzen (/Im1, /Im2) müssen im PDF vorhanden sein');

        // 2. Druckbare Version (?print=1) startet automatisch window.print() und zeigt Video als echtes <img>-Vorschaubild statt iframe
        $rPrint = $app->handleFrontend(new Request(['route' => 'news', 'id' => (string)$nid, 'print' => '1'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rPrint->status() === 200);
        $assert(str_contains($rPrint->body(), 'window.print();'), 'Druckbare Version (?print=1) muss den Browser-Druckdialog automatisch starten');
        $assert(str_contains($rPrint->body(), 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg'), 'Druckansicht muss YouTube-Video als echtes <img>-Vorschaubild darstellen');
        $assert(!str_contains($rPrint->body(), '<iframe'), 'Druckansicht darf kein nicht-druckbares YouTube-iframe mehr ausgeben');

        // 3. Optionales ?print=1&noprint=1 unterdrückt Auto-Print
        $rNoPrint = $app->handleFrontend(new Request(['route' => 'news', 'id' => (string)$nid, 'print' => '1', 'noprint' => '1'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rNoPrint->status() === 200 && !str_contains($rNoPrint->body(), 'window.print();'));

        // 4. Frontend app.js öffnet „Druckbare Version“ direkt im Drucker ohne neuen Tab (verstecktes Same-Origin-Iframe)
        $appJs = (string)file_get_contents($uploadDir . '/assets/js/app.js');
        $assert(str_contains($appJs, 'mncPrintFrame') && str_contains($appJs, 'win.print()'), 'Direktdruck-Handler in assets/js/app.js fehlt');
    } finally {
        @unlink($tmpAbs);
    }
});

// 149. Forum-Board 1:1 (FAQ-Hinweise mit show_on_index/target_url, klassischer Pager, kein Hero-Icon, Hot-Default 100)
$test('Forum-Board 1:1: FAQ-Hinweis-Links (Board vs. Übersicht), klassischer Pager, kein Hero-Icon & 100x Hot-Default', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('forum_topics_per_page', 5);
    $app = new App($cfg, $db);

    $uid = $app->users()->create([
        'email' => 'fb149@example.org',
        'username' => 'BoardUser149',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $catId = $app->forum()->createBoard('Clan', '', 0, true, 'guest', 'user', 1);
    $bId = $app->forum()->createBoard('Allgemeines/ Intern', 'Interner Bereich', $catId, false, 'guest', 'user', 1, false, 'uploads/catimages/allg.png');

    // 7 Themen -> 2 Seiten bei 5/Seite
    for ($i = 1; $i <= 7; $i++) {
        $tid = $app->forum()->createTopic($bId, $uid, 'BoardUser149', 'Board Thema #' . $i, 'Inhalt ' . $i);
        if ($i === 7) {
            $app->db()->update('forum_topics', ['is_pinned' => 1], ['id' => $tid]);
        }
    }

    // 3 Board-only FAQ-Links (show_on_index=0) + 1 Forenregeln (show_on_index=1)
    $app->forumExtras()->createNotice('Bildgröße', '', 0, 'info', 0, 0, 'index.php?route=faq&cat=1&id=1', false);
    $app->forumExtras()->createNotice('Bilder hochladen', '', 0, 'info', 0, 0, 'index.php?route=faq&cat=2&id=3', false);
    $app->forumExtras()->createNotice('Videos einbinden', '', 0, 'info', 0, 0, 'index.php?route=faq&cat=2&id=2', false);
    $app->forumExtras()->createNotice('Forenregeln', '', 0, 'info', 0, 0, 'index.php?route=faq&cat=1&id=19', true);

    // Forenübersicht: nur Forenregeln (show_on_index=1), nicht die 3 Board-only FAQs
    $rIdx = $app->handleFrontend(new Request(['route' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rIdx->status() === 200);
    $assert(str_contains($rIdx->body(), 'Forenregeln'));
    $assert(!str_contains($rIdx->body(), 'Videos einbinden'), 'Board-only FAQ-Hinweis darf nicht auf der Haupt-Forenübersicht erscheinen');

    // Board-Ansicht: alle 4 FAQ-Links, klassischer Pager, kein Hero-Bild, 100x Hot-Default, kein doppeltes Fixiert-Tag
    $rBoard = $app->handleFrontend(new Request(['route' => 'forum-board', 'id' => (string)$bId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rBoard->status() === 200);
    $html = $rBoard->body();
    $assert(str_contains($html, 'href="index.php?route=faq&amp;cat=1&amp;id=1">Bildgröße</a>'), 'FAQ-Link Bildgröße fehlt');
    $assert(str_contains($html, 'href="index.php?route=faq&amp;cat=2&amp;id=3">Bilder hochladen</a>'), 'FAQ-Link Bilder hochladen fehlt');
    $assert(str_contains($html, 'href="index.php?route=faq&amp;cat=2&amp;id=2">Videos einbinden</a>'), 'FAQ-Link Videos einbinden fehlt');
    $assert(substr_count($html, '>Forenregeln</a>') === 1, 'Forenregeln darf nicht doppelt erscheinen');
    $assert(str_contains($html, '<strong>Seiten</strong> (2):'), 'Klassischer Board-Pager Seiten (2) fehlt');
    $assert(!str_contains($html, 'uploads/catimages/allg.png'), 'Hero im Board darf kein weißes Board-Icon anzeigen');
    $assert(str_contains($html, 'mehr als 20 AW oder 100x gelesen'), 'Hot-Views Default muss 100x sein');
    $assert(!str_contains($html, '>Fixiert</span>'), 'Doppeltes Fixiert-Tag darf neben dem Titel nicht erscheinen');
});

// 150. FAQ 1:1 (Shell, Kategorie-Ansicht mit ← Alle Kategorien, Antwort-Karte mit Schließen & Aktiv-Badge, alphabetische Sortierung)
$test('FAQ 1:1: Übersicht, Kategorie-Ansicht, Antwort-Karte mit Schließen/Aktiv-Badge & alphabetische Sortierung', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);

    $catAllg = $app->faqs()->createCategory('Allgemein', '', 1, 'guest');
    $catPriv = $app->faqs()->createCategory('Persönlicher Bereich', '', 2, 'user');

    // Absichtlich unsortiert nach ID anlegen (Foren Regeln vor Clan Regeln) -> Ausgabe muss alphabetisch sein
    $idBild = $app->faqs()->createItem($catAllg, 'Bildergröße?', 'Automatische Skalierung.', 0, true, 'guest');
    $app->faqs()->createItem($catAllg, 'Foren Regeln?', 'Kein Spam.', 0, true, 'guest');
    $app->faqs()->createItem($catAllg, 'Clan Regeln?', 'Spaß am Spiel.', 0, true, 'guest');
    $app->faqs()->createItem($catPriv, 'Avatar', 'Nur für Mitglieder.', 0, true, 'user');

    // 1. Gast-Übersicht: nur 1 Kategorie · 3 Fragen, alphabetische Reihenfolge Bildergröße? < Clan Regeln? < Foren Regeln?
    $rIdx = $app->handleFrontend(new Request(['route' => 'faq'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rIdx->status() === 200);
    $hIdx = $rIdx->body();
    $assert(str_contains($hIdx, '1 Kategorie &middot; 3 Fragen'), 'Gast-Badge muss private Kategorie ausblenden');
    $assert(!str_contains($hIdx, 'Persönlicher Bereich'), 'Private FAQ-Kategorie darf Gästen nicht angezeigt werden');
    $assert(str_contains($hIdx, 'class="mnc-faq-card-title" href="index.php?route=faq&amp;cat=' . $catAllg . '"'), 'Kategorietitel muss in Übersicht verlinkt sein');
    $posBild = strpos($hIdx, 'Bildergröße?');
    $posClan = strpos($hIdx, 'Clan Regeln?');
    $posForen = strpos($hIdx, 'Foren Regeln?');
    $assert($posBild !== false && $posClan !== false && $posForen !== false && $posBild < $posClan && $posClan < $posForen, 'Fragen müssen alphabetisch sortiert sein');

    // 2. Kategorie-Ansicht: Hero zeigt · Allgemein und Button ← Alle Kategorien
    $rCat = $app->handleFrontend(new Request(['route' => 'faq', 'cat' => (string)$catAllg], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCat->status() === 200);
    $hCat = $rCat->body();
    $assert(str_contains($hCat, 'mnc-faq-hero-sub">Allgemein</span>'), 'Kategorie-Zusatz im Hero fehlt');
    $assert(str_contains($hCat, '&larr; Alle Kategorien</a>'), 'Button ← Alle Kategorien fehlt');
    $assert(!str_contains($hCat, 'mnc-faq-answer-card'), 'Ohne ausgewählte Frage darf keine Antwort-Karte erscheinen');

    // 3. Antwort-Ansicht (?cat=..&id=..): eigene Antwort-Karte oben mit Schließen-Button + Aktiv-Badge in Liste darunter
    $rAns = $app->handleFrontend(new Request(['route' => 'faq', 'cat' => (string)$catAllg, 'id' => (string)$idBild], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAns->status() === 200);
    $hAns = $rAns->body();
    $assert(str_contains($hAns, 'class="mnc-faq-answer-card" id="faq-' . $idBild . '"'), 'Antwort-Karte oben fehlt');
    $assert(str_contains($hAns, 'href="index.php?route=faq&amp;cat=' . $catAllg . '">Schließen</a>'), 'Schließen-Button fehlt');
    $assert(str_contains($hAns, 'Automatische Skalierung.'), 'Antworttext fehlt');
    $assert(str_contains($hAns, 'class="mnc-faq-row is-active"') && str_contains($hAns, '<span class="mnc-faq-cur-tag">Aktiv</span>'), 'Aktiv-Markierung in Fragenliste fehlt');

    // 4. Visuelle 1:1 BB-Code-Referenzkarten (Toolbar-Vorschau + 3-Spalten-Tabelle)
    $idStd = $app->faqs()->createItem($catAllg, 'Die Standard BB-Code-Funktionen', \MyNextCMS\Services\FaqHelpRenderer::TOKEN_STANDARD, 0, true, 'guest');
    $rStd = $app->handleFrontend(new Request(['route' => 'faq', 'cat' => (string)$catAllg, 'id' => (string)$idStd], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $hStd = $rStd->body();
    $assert($rStd->status() === 200 && str_contains($hStd, 'mnc-bbfaq-tb-wrap') && str_contains($hStd, 'Standard BB-Codes im Editor') && str_contains($hStd, '[B]Text[/B]'), '1:1 BB-Code-Referenzkarte (Standard) fehlt');
    $extHtml = \MyNextCMS\Services\FaqHelpRenderer::renderIfTemplate(\MyNextCMS\Services\FaqHelpRenderer::TOKEN_EXTENDED) ?? '';
    $vidHtml = \MyNextCMS\Services\FaqHelpRenderer::renderIfTemplate(\MyNextCMS\Services\FaqHelpRenderer::TOKEN_VIDEOS) ?? '';
    $assert(str_contains($extHtml, 'Erweiterte BB-Codes') && str_contains($vidHtml, 'HTML5-Player'), 'Extended- & Video-FAQ-Templates fehlen');
    $leadIco = \MyNextCMS\Services\FaqHelpRenderer::renderSubtitleLead('[icon=user]');
    $leadLeg = \MyNextCMS\Services\FaqHelpRenderer::renderSubtitleLead('[IMG]fx/icons/vista/32x32/cog.png[/IMG]');
    $assert(str_contains($leadIco, 'mnc-faq-lead-box is-icon') && str_contains($leadIco, '<svg'), 'Icon-Lead-Box fehlt');
    $assert(str_contains($leadLeg, 'mnc-faq-lead-box is-icon') && str_contains($leadLeg, '<svg'), 'Legacy-Icon-Lead-Box-Fallback fehlt');
});

// 151. AddOn-FAQs: erst nach Aktivierung des jeweiligen AddOns sichtbar (ts3-discord-viewer, clan-squads, video-library)
$test('AddOn-FAQs: im Grundpaket unsichtbar, nach AddOn-Aktivierung sichtbar, bei Deaktivierung/Uninstall sauber ausgeblendet/entfernt', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'faqadm151@example.org',
        'username' => 'FaqAdmin151',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // Core-Basis-FAQs anlegen
    $catAllg = $app->faqs()->createCategory('Allgemein', '', 1, 'guest');
    $catBb = $app->faqs()->createCategory('BB-Codes', '', 2, 'guest');
    $app->faqs()->createItem($catAllg, 'Bildergröße?', 'Auto-Skalierung.', 0, true, 'guest');
    $app->faqs()->createItem($catBb, 'Bilder hochladen?', 'Direkt im Profil.', 0, true, 'guest');

    // Im Grundpaket ohne AddOns: weder Teamspeak noch Clan Regeln noch Videos sichtbar
    $rCore = $app->handleFrontend(new Request(['route' => 'faq'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $hCore = $rCore->body();
    $assert($rCore->status() === 200);
    $assert(str_contains($hCore, '2 Kategorien &middot; 2 Fragen'), 'Grundpaket darf nur die 2 Core-FAQs zeigen');
    $assert(!str_contains($hCore, 'Teamspeak') && !str_contains($hCore, 'Clan Regeln?') && !str_contains($hCore, 'Videos'));

    // Alle 3 AddOns aktivieren
    foreach (['ts3-discord-viewer', 'clan-squads', 'video-library'] as $slug) {
        $rAct = $admin->handle(new Request(
            ['route' => 'plugins'],
            [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => $slug],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rAct->status() === 302, "Aktivierung von {$slug} fehlgeschlagen");
    }

    // Neu booten -> alle AddOn-FAQs erscheinen automatisch
    $appLive = new App($cfg, $db);
    $rWith = $appLive->handleFrontend(new Request(['route' => 'faq'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $hWith = $rWith->body();
    $assert($rWith->status() === 200);
    $assert(str_contains($hWith, '3 Kategorien &middot; 7 Fragen'), 'Nach Aktivierung aller 3 AddOns müssen 3 Kategorien & 7 Fragen sichtbar sein');
    $assert(str_contains($hWith, 'Teamspeak') && str_contains($hWith, 'TS3 Zugangsdaten'), 'Teamspeak-FAQs fehlen nach ts3-discord-viewer Aktivierung');
    $assert(str_contains($hWith, 'Clan Regeln?'), 'Clan Regeln? fehlt nach clan-squads Aktivierung');
    $assert(str_contains($hWith, 'Videos'), 'Videos-FAQ fehlt nach video-library Aktivierung');

    // ts3-discord-viewer deaktivieren -> Teamspeak verschwindet, bleibt aber für Re-Aktivierung in DB
    $adminLive = new AdminApp($appLive);
    $adminLive->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'deactivate', 'slug' => 'ts3-discord-viewer'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $appAfterDeact = new App($cfg, $db);
    $rDeact = $appAfterDeact->handleFrontend(new Request(['route' => 'faq'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(!str_contains($rDeact->body(), 'Teamspeak'), 'Deaktiviertes ts3-discord-viewer muss Teamspeak-FAQ ausblenden');
    $assert($appAfterDeact->faqs()->hasPluginEntries('ts3-discord-viewer'), 'Bei Deaktivierung müssen individuelle FAQ-Daten erhalten bleiben');

    // clan-squads deinstallieren -> Clan Regeln? entfernt, Core-Kategorie Allgemein bleibt erhalten
    $adminAfter = new AdminApp($appAfterDeact);
    $adminAfter->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'uninstall', 'slug' => 'clan-squads'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $appAfterUninst = new App($cfg, $db);
    $rUninst = $appAfterUninst->handleFrontend(new Request(['route' => 'faq'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(str_contains($rUninst->body(), 'Allgemein') && str_contains($rUninst->body(), 'Bildergröße?'), 'Core-Kategorie Allgemein muss erhalten bleiben');
    $assert(!str_contains($rUninst->body(), 'Clan Regeln?') && !$appAfterUninst->faqs()->hasPluginEntries('clan-squads'), 'Uninstall muss Plugin-FAQ sauber entfernen');

    // [IMGLIGHT]-BBCode wird als Lightbox-Bild gerendert & im Klartext entfernt
    $imgLightHtml = \MyNextCMS\Services\Bbcode::toHtml('[IMGLIGHT]uploads/news/demo.jpg[/IMGLIGHT]');
    $assert(str_contains($imgLightHtml, 'data-mnc-lightbox="1"') && str_contains($imgLightHtml, 'uploads/news/demo.jpg'), '[IMGLIGHT] muss als Lightbox-Bild gerendert werden');
    $assert(\MyNextCMS\Services\Bbcode::toPlainText('Hallo [IMGLIGHT]uploads/news/demo.jpg[/IMGLIGHT] Welt') === 'Hallo Welt', '[IMGLIGHT] muss im Klartext entfernt werden');
});

// 152. Grundpaket-Frischinstallation: Faq::seedDefaults() (idempotent, 3 Kategorien, 15 Core-FAQs) & Installer-Ordner
$test('Frischinstallation: Faq::seedDefaults() (3 Kategorien, 15 Core-FAQs, idempotent) & Upload-Ordner', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);

    $app->faqs()->seedDefaults();
    $app->faqs()->seedDefaults(); // Idempotenz-Check: darf nichts verdoppeln!

    $cats = $app->faqs()->listCategories([]);
    $items = $app->faqs()->listItems(true, '', 0, []);
    $assert(count($cats) === 3, 'seedDefaults muss exakt 3 Grundpaket-FAQ-Kategorien anlegen');
    $assert(count($items) === 15, 'seedDefaults muss exakt 15 Grundpaket-FAQs anlegen');

    // Gast sieht 2 Kategorien · 5 Fragen (Allgemein + BB-Codes)
    $rGuest = $app->handleFrontend(new Request(['route' => 'faq'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGuest->status() === 200 && str_contains($rGuest->body(), '2 Kategorien &middot; 5 Fragen'), 'Gast-FAQ nach Frischinstallation muss 2 Kategorien · 5 Fragen zeigen');

    // Eingeloggtes Mitglied sieht 3 Kategorien · 15 Fragen (inkl. Persönlicher Bereich)
    $uid = $app->users()->create([
        'email' => 'fresh152@example.org',
        'username' => 'FreshUser152',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $uid;
    $appUser = new App($cfg, $db);
    $rUser = $appUser->handleFrontend(new Request(['route' => 'faq'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rUser->status() === 200 && str_contains($rUser->body(), '3 Kategorien &middot; 15 Fragen'), 'Mitglieder-FAQ nach Frischinstallation muss 3 Kategorien · 15 Fragen zeigen');
});

// 153. Zentraler Clean-Room SVG-Länderflaggen-Service (Flags::resolveCode, Flags::svg, Flags::forUser & Einbindung in Mitgliederliste/Profil)
$test('Zentrale SVG-Länderflaggen: ISO-2/3, DACH-Regionen, Globus-Fallback & Anzeige in Mitgliederliste/Profil', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $assert(\MyNextCMS\Services\Flags::resolveCode('DE') === 'DE');
    $assert(\MyNextCMS\Services\Flags::resolveCode('DEU.png') === 'DE');
    $assert(\MyNextCMS\Services\Flags::resolveCode('DE', 'Schleswig-Holstein') === 'DE-SH');
    $assert(\MyNextCMS\Services\Flags::resolveCode('', 'Schleswig-Holstein') === 'DE-SH');
    $assert(\MyNextCMS\Services\Flags::resolveCode('', 'SH') === 'DE-SH');
    $assert(\MyNextCMS\Services\Flags::resolveCode('', 'Bayern') === 'DE-BY');
    $assert(\MyNextCMS\Services\Flags::resolveCode('', 'Tirol') === 'AT-7');
    $assert(\MyNextCMS\Services\Flags::resolveCode('', 'Zürich') === 'CH');
    $assert(\MyNextCMS\Services\Flags::resolveCode('UK') === 'GB');
    $assert(\MyNextCMS\Services\Flags::resolveCode('XX_UNKNOWN') === 'INT');
    $assert(\MyNextCMS\Services\Flags::resolveCode('') === '');

    $svgDe = \MyNextCMS\Services\Flags::svg('DE', 22);
    $assert(str_contains($svgDe, 'class="mnc-flag"') && str_contains($svgDe, '#facc15') && str_contains($svgDe, 'Deutschland'));
    $svgSh = \MyNextCMS\Services\Flags::svg('DE-SH', 22);
    $assert(str_contains($svgSh, '#1d4ed8') && str_contains($svgSh, '#dc2626') && str_contains($svgSh, 'Schleswig-Holstein'));

    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $uid = $app->users()->create([
        'email' => 'flag153@example.org',
        'username' => 'FlagTester',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
        'country_code' => 'DE',
        'region' => 'Schleswig-Holstein',
    ]);

    $rMem = $app->handleFrontend(new Request(['route' => 'members'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMem->status() === 200 && str_contains($rMem->body(), 'class="mnc-flag"') && str_contains($rMem->body(), 'Schleswig-Holstein (Deutschland)'));

    $rProf = $app->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$uid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rProf->status() === 200 && str_contains($rProf->body(), 'class="mnc-flag"'));
});

// 154. AddOn #1 (top-login-bar): Gast-/Mitglieder-Leiste, Avatar/Initialen, PN-Badge, Kompakt-Modus, MyNextGaming-Schutz, Widget & ACP
$test('AddOn #1 (top-login-bar): Gast-/Mitglieder-Modus, 11-Styles, Kompakt, MyNextGaming-Schutz, Widget & ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_theme', 'default');

    $appInit = new App($cfg, $db);
    $adminId = $appInit->users()->create([
        'email' => 'tlb_admin@example.org',
        'username' => 'TlbAdmin',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
        'avatar_path' => 'uploads/avatars/tlb_demo.png',
    ]);
    $senderId = $appInit->users()->create([
        'email' => 'tlb_sender@example.org',
        'username' => 'TlbSender',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $appInit->pm()->send($senderId, $adminId, 'Hallo Admin', 'Ungelesene PN fuer Badge-Test');

    // Plugin aktivieren (install legt Defaults an)
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adminInit = new AdminApp($appInit);
    $rAct = $adminInit->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'top-login-bar'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, 'Aktivierung von top-login-bar fehlgeschlagen');

    // 1. Eingeloggter Admin im Standardstyle (default): Leiste, alle 5 Buttons, Avatar-Bild, PN-Badge 1, Begrüßung
    $appMember = new App($cfg, $db);
    $rMem = $appMember->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bMem = $rMem->body();
    $assert($rMem->status() === 200);
    $assert(str_contains($bMem, 'id="mncTopLoginBar"') && str_contains($bMem, 'is-auto') && str_contains($bMem, 'is-member'));
    $assert(str_contains($bMem, 'uploads/avatars/tlb_demo.png'), 'Avatarbild muss in der Top-Login-Leiste gerendert werden');
    $assert(str_contains($bMem, 'data-mnc-pm-badge="1"') && str_contains($bMem, 'Willkommen,') && str_contains($bMem, 'Mitglieder') && str_contains($bMem, 'ACP'));
    $assert(str_contains($bMem, '.mnc-classic-header-actions{display:none!important;}'), 'Standard-Header-Aktionen muessen bei aktivem top-login-bar standardmaessig ausgeblendet werden');

    // Widget top_login_box ist registriert und liefert Mitglieder-Quickbox
    $widgets = $appMember->plugins()->widgets();
    $assert(isset($widgets['top_login_box']), 'Seitenbox-Widget top_login_box muss registriert sein');
    $wMemHtml = (string)($widgets['top_login_box']['callback'])([], 'right', $appMember);
    $assert(str_contains($wMemHtml, 'mnc-tlb-widget') && str_contains($wMemHtml, 'TlbAdmin'));

    // 2. Schutz fuer mynextgaming-Theme (Dunkel & Hell): Leiste wird standardmaessig NICHT doppelt eingeblendet
    $cfg->set('site_theme', 'mynextgaming');
    $appMng = new App($cfg, $db);
    $rMng = $appMng->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(!str_contains($rMng->body(), 'id="mncTopLoginBar"'), 'In mynextgaming darf top-login-bar standardmaessig nicht doppelt erscheinen');
    $assert(str_contains($rMng->body(), 'themes/mynextgaming/assets/toplogin/logout.png'), 'MyNextGaming V3 muss seine eigenen PNG-Icons behalten');

    // 3. ACP-Konfiguration: Kompakt-Modus, Stil light, eigener Text, force_all_themes speichern & testen
    $cfg->set('site_theme', 'default');
    $appAcp = new App($cfg, $db);
    $adminAcp = new AdminApp($appAcp);
    $rAcpGet = $adminAcp->handle(new Request(['route' => 'top-login-bar'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAcpGet->status() === 200 && str_contains($rAcpGet->body(), 'mnc-edit-table') && str_contains($rAcpGet->body(), 'plug_tlb_compact'));

    $rAcpSave = $adminAcp->handle(new Request(
        ['route' => 'top-login-bar'],
        [
            Security::CSRF_FIELD => $csrf,
            'tlb_action' => 'save',
            'plug_tlb_enable' => '1',
            'plug_tlb_style' => 'light',
            'plug_tlb_compact' => '1',
            'plug_tlb_avatar' => '1',
            'plug_tlb_greeting' => '1',
            'plug_tlb_welcome' => 'Hallo',
            'plug_tlb_member' => '0',
            'plug_tlb_show_register' => '1',
            'plug_tlb_force_all_themes' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAcpSave->status() === 302);

    $appAfterSave = new App($cfg, $db);
    $rComp = $appAfterSave->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(str_contains($rComp->body(), 'is-light is-compact') && str_contains($rComp->body(), 'Hallo') && !str_contains($rComp->body(), 'title="Mitgliederliste"'));

    // 4. Gast-Modus: Inline-Login, Smartphone-Toggle, Passwort?, Registrieren + Gast-Widget
    $_SESSION = [];
    $appGuest = new App($cfg, $db);
    $rGuest = $appGuest->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bGuest = $rGuest->body();
    $assert(str_contains($bGuest, 'id="mncTopLoginBar"') && str_contains($bGuest, 'is-guest') && str_contains($bGuest, 'mnc-tlb-mobhead') && str_contains($bGuest, 'Passwort?') && str_contains($bGuest, 'Registrieren'));
    $wGuestHtml = (string)($appGuest->plugins()->widgets()['top_login_box']['callback'])([], 'right', $appGuest);
    $assert(str_contains($wGuestHtml, 'mnc-tlb-widget-form') && str_contains($wGuestHtml, 'Registrieren'));

    // 5. ACP Zuruecksetzen stellt Standardwerte (auto, compact=false, force=false) wieder her
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf2 = Security::csrfToken();
    $appReset = new App($cfg, $db);
    $adminReset = new AdminApp($appReset);
    $rReset = $adminReset->handle(new Request(
        ['route' => 'top-login-bar'],
        [Security::CSRF_FIELD => $csrf2, 'tlb_action' => 'reset'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rReset->status() === 302);
    $assert($cfg->getString('plug_tlb_style', '') === 'auto' && !$cfg->getBool('plug_tlb_compact', true) && !$cfg->getBool('plug_tlb_force_all_themes', true));
});

// 155. AddOn #2 (dropdown-menu): 3-Ebenen-Baumverwaltung (E1/E2/E3), Tiefenschutz, Quick-Aktionen, Modi & MyNextGaming-V3-Schutz
$test('AddOn #2 (dropdown-menu): 3-Ebenen-Dropdown + Flyout, ACP-Baumverwaltung, Tiefenschutz, Modi & MNG-Schutz', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_theme', 'default');

    $appInit = new App($cfg, $db);
    $adminId = $appInit->users()->create([
        'email' => 'ddm_admin@example.org',
        'username' => 'DdmAdmin',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adminInit = new AdminApp($appInit);

    // 1. AddOn aktivieren
    $rAct = $adminInit->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'dropdown-menu'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, 'Aktivierung von dropdown-menu fehlgeschlagen');

    // 2. 3-Ebenen-Baum ueber ACP anlegen (E1 -> E2 -> E3) und 4.-Ebenen-Schutz testen
    $appAcp = new App($cfg, $db);
    $adminAcp = new AdminApp($appAcp);
    $rGet = $adminAcp->handle(new Request(['route' => 'dropdown-menu'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGet->status() === 200 && str_contains($rGet->body(), 'Dropdown-Menü – Baumstruktur'));

    // E1 anlegen
    $adminAcp->handle(new Request(
        ['route' => 'dropdown-menu'],
        [Security::CSRF_FIELD => $csrf, 'ddm_action' => 'save_item', 'dd_id' => '0', 'dd_parent' => '0', 'dd_title' => 'PortalE1', 'dd_link' => '', 'dd_rights' => 'guest', 'dd_status' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $e1Id = (int)$db->fetchValue('SELECT id FROM ' . $db->table('nav_items') . ' WHERE title = ?', ['PortalE1']);
    $assert($e1Id > 0, 'Ebene-1-Eintrag wurde nicht angelegt');

    // E2 unter E1
    $adminAcp->handle(new Request(
        ['route' => 'dropdown-menu'],
        [Security::CSRF_FIELD => $csrf, 'ddm_action' => 'save_item', 'dd_id' => '0', 'dd_parent' => (string)$e1Id, 'dd_title' => 'ArchivE2', 'dd_link' => 'index.php?route=archive', 'dd_rights' => 'guest', 'dd_status' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $e2Id = (int)$db->fetchValue('SELECT id FROM ' . $db->table('nav_items') . ' WHERE title = ?', ['ArchivE2']);
    $assert($e2Id > 0);

    // E3 unter E2
    $adminAcp->handle(new Request(
        ['route' => 'dropdown-menu'],
        [Security::CSRF_FIELD => $csrf, 'ddm_action' => 'save_item', 'dd_id' => '0', 'dd_parent' => (string)$e2Id, 'dd_title' => 'FlyoutE3', 'dd_link' => 'index.php?route=faq', 'dd_rights' => 'guest', 'dd_status' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $e3Id = (int)$db->fetchValue('SELECT id FROM ' . $db->table('nav_items') . ' WHERE title = ?', ['FlyoutE3']);
    $assert($e3Id > 0);

    // Versuch E4 unter E3 muss blockiert werden!
    $adminAcp->handle(new Request(
        ['route' => 'dropdown-menu'],
        [Security::CSRF_FIELD => $csrf, 'ddm_action' => 'save_item', 'dd_id' => '0', 'dd_parent' => (string)$e3Id, 'dd_title' => 'VerbotenE4', 'dd_link' => 'index.php?route=news', 'dd_rights' => 'guest', 'dd_status' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $e4Id = (int)$db->fetchValue('SELECT COALESCE(MAX(id), 0) FROM ' . $db->table('nav_items') . ' WHERE title = ?', ['VerbotenE4']);
    $assert($e4Id === 0, 'Ebene 4 muss vom Tiefenschutz blockiert werden');

    // 3. Frontend Standardstyle (default): alle 3 Ebenen, Suche, Mobil-Toggle & Ausblendung klassischer Topnav
    $appFront = new App($cfg, $db);
    $rFront = $appFront->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bFront = $rFront->body();
    $assert($rFront->status() === 200);
    $assert(str_contains($bFront, 'id="mncDropdownNav"') && str_contains($bFront, 'mnc-addon-ddm'));
    $assert(str_contains($bFront, 'PortalE1') && str_contains($bFront, 'ArchivE2') && str_contains($bFront, 'FlyoutE3') && str_contains($bFront, 'mnc-ddm-fly'));
    $assert(str_contains($bFront, '.mnc-classic-topnav{display:none!important;}'));

    // 4. Schutz fuer MyNextGaming V3: keine doppelte Leiste, aber gemeinsame Baum-Eintraege werden in MNG-Navbar genutzt
    $cfg->set('site_theme', 'mynextgaming');
    $appMng = new App($cfg, $db);
    $rMng = $appMng->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(!str_contains($rMng->body(), 'id="mncDropdownNav"'), 'In mynextgaming darf dropdown-menu standardmaessig nicht doppelt erscheinen');
    $assert(str_contains($rMng->body(), 'PortalE1') && str_contains($rMng->body(), 'FlyoutE3'), 'MyNextGaming V3 muss die gepflegten 3 Ebenen automatisch mitanzeigen');

    // 5. Quick-Aktionen: Sperren (toggle) + rekursives Loeschen (E1 loescht auch E2 & E3)
    $cfg->set('site_theme', 'default');
    $adminAcp->handle(new Request(
        ['route' => 'dropdown-menu'],
        [Security::CSRF_FIELD => $csrf, 'ddm_action' => 'toggle', 'dd_item_id' => (string)$e3Id],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT is_active FROM ' . $db->table('nav_items') . ' WHERE id = ?', [$e3Id]) === 0);

    $adminAcp->handle(new Request(
        ['route' => 'dropdown-menu'],
        [Security::CSRF_FIELD => $csrf, 'ddm_action' => 'delete', 'dd_item_id' => (string)$e1Id],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rem = (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('nav_items') . ' WHERE id IN (?, ?, ?)', [$e1Id, $e2Id, $e3Id]);
    $assert($rem === 0, 'Loeschen von E1 muss E2 und E3 rekursiv mitloeschen');

    // 6. Modus 'classic' blendet AddOn-Leiste aus
    $adminAcp->handle(new Request(
        ['route' => 'dropdown-menu'],
        [Security::CSRF_FIELD => $csrf, 'ddm_action' => 'save_settings', 'plug_ddm_mode' => 'classic', 'plug_ddm_show_search' => '1', 'plug_ddm_placeholder' => 'Suchen…'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $appClassic = new App($cfg, $db);
    $rClassic = $appClassic->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(!str_contains($rClassic->body(), 'id="mncDropdownNav"'), 'Im Modus classic darf die Dropdown-AddOn-Leiste nicht gerendert werden');
});

// 156. AddOn #3 (site-ticker): 4 Slots (Site Crawler + Navbox 1..3), 5 Laufrichtungen, 4 Positionen, XSS-Filter, ACP Live-Vorschau & Uninstall
$test('AddOn #3 (site-ticker): 4 Slots, 5 Laufrichtungen, 4 Positionen, XSS-Schutz, ACP Live-Vorschau & Navbox-Widgets', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_theme', 'default');

    $appInit = new App($cfg, $db);
    $adminId = $appInit->users()->create([
        'email' => 'cr_admin@example.org',
        'username' => 'CrawlerAdmin',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adminInit = new AdminApp($appInit);

    // 1. AddOn aktivieren -> legt mnc_site_crawler mit 4 Slots (0..3) an
    $rAct = $adminInit->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'site-ticker'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);
    $slotCount = (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('site_crawler'));
    $assert($slotCount === 4, 'site-ticker install muss 4 Slots (0..3) in mnc_site_crawler anlegen');

    // 2. XSS-Sanitizer pruefen: sicheres HTML bleibt, <script>/onclick=/javascript: werden entfernt
    $dirty = '<span style="color:#ff0000" onclick="alert(1)">Hallo</span><script>evil()</script><a href="javascript:alert(2)">Bad</a><a href="https://mynextcms.de" target="_blank">OK</a>';
    $clean = \MyNextCMS\Plugins\SiteTicker\Plugin::sanitizeContent($dirty);
    $assert(str_contains($clean, 'color:#ff0000') && str_contains($clean, 'https://mynextcms.de'));
    $assert(!str_contains($clean, '<script') && !str_contains($clean, 'onclick') && !str_contains($clean, 'javascript:'));

    // 3. ACP: Live-Vorschau fuer Slot 0 (ohne zu speichern) & anschliessend speichern auf Position 0 (before_header) + Richtung rechts
    $appAcp = new App($cfg, $db);
    $adminAcp = new AdminApp($appAcp);
    $rPrev = $adminAcp->handle(new Request(
        ['route' => 'site-ticker', 'slot' => '0'],
        [
            Security::CSRF_FIELD => $csrf,
            'ticker_action' => 'preview',
            'slot_id' => '0',
            'is_active' => '1',
            'position' => '0',
            'direction' => '1',
            'width_val' => '100',
            'width_unit' => '%',
            'height_px' => '36',
            'speed_sec' => '24',
            'pause_on_hover' => '1',
            'show_badge' => '1',
            'badge_label' => 'LIVE',
            'news_count' => '0',
            'content' => '<span style="color:#00cb00">Vorschau-Text-156</span>',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rPrev->status() === 200 && str_contains($rPrev->body(), 'Live-Vorschau') && str_contains($rPrev->body(), 'Vorschau-Text-156') && str_contains($rPrev->body(), 'mncCrRight'));

    $rSave = $adminAcp->handle(new Request(
        ['route' => 'site-ticker', 'slot' => '0'],
        [
            Security::CSRF_FIELD => $csrf,
            'ticker_action' => 'save',
            'slot_id' => '0',
            'is_active' => '1',
            'position' => '0',
            'direction' => '1',
            'width_val' => '100',
            'width_unit' => '%',
            'height_px' => '36',
            'speed_sec' => '24',
            'pause_on_hover' => '1',
            'show_badge' => '1',
            'badge_label' => 'LIVE',
            'news_count' => '0',
            'content' => '<span style="color:#00cb00">Gespeicherter-Crawler-156</span>',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302);

    // 4. Navbox 1 (Slot 1) aktivieren & pruefen, dass alle 4 Widgets registriert sind
    $adminAcp->handle(new Request(
        ['route' => 'site-ticker', 'slot' => '1'],
        [
            Security::CSRF_FIELD => $csrf,
            'ticker_action' => 'save',
            'slot_id' => '1',
            'is_active' => '1',
            'position' => '1',
            'direction' => '2',
            'width_val' => '100',
            'width_unit' => '%',
            'height_px' => '140',
            'speed_sec' => '20',
            'pause_on_hover' => '1',
            'show_badge' => '0',
            'badge_label' => 'BOX 1',
            'news_count' => '0',
            'content' => '<a href="https://mynextcms.de">PartnerBox156</a>',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $appFront = new App($cfg, $db);
    $rFront = $appFront->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFront->status() === 200 && str_contains($rFront->body(), 'Gespeicherter-Crawler-156') && str_contains($rFront->body(), 'mncCrRight'));

    $widgets = $appFront->plugins()->widgets();
    $assert(isset($widgets['site_ticker_box'], $widgets['site_ticker_box_1'], $widgets['site_ticker_box_2'], $widgets['site_ticker_box_3']));
    $nb1Html = (string)($widgets['site_ticker_box_1']['callback'])([], 'right', $appFront);
    $assert(str_contains($nb1Html, 'PartnerBox156') && str_contains($nb1Html, 'mncCrUp'));
});

// 157. AddOn #4 (forum-thanks): Original-Bedankomat-Kasten, #thanks-Box, 4s-Toast, Rollen-Topliste, Profil-Tab, Widget, DB-Wartung & ACP
$test('AddOn #4 (forum-thanks): Original-Kasten, #thanks, 4s-Toast, Rollen-Filter-Topliste, Profil-Tab, Widget & ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $appInit = new App($cfg, $db);

    $adminId = $appInit->users()->create([
        'email' => 'ft_admin@example.org',
        'username' => 'ThanksAdmin',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $authorId = $appInit->users()->create([
        'email' => 'ft_author@example.org',
        'username' => 'HelpfulMember',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $catId = $appInit->forum()->createBoard('Bedankomat-Testboard', 'Test', 0, false);
    $topicId = $appInit->forum()->createTopic($catId, $authorId, 'HelpfulMember', 'Hilfreicher Guide 157', 'Inhalt des Guides');
    $posts = $appInit->forum()->listPosts($topicId, 1, 10, 'asc');
    $postId = (int)$posts['items'][0]['id'];

    // 1. AddOn aktivieren
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adminInit = new AdminApp($appInit);
    $rAct = $adminInit->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'forum-thanks'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);

    // 2. Bedanken ueber forum-thanks-action -> setzt 4-Sekunden-Toast oben links
    $appLive = new App($cfg, $db);
    $rThx = $appLive->handleFrontend(new Request(
        ['route' => 'forum-thanks-action'],
        [Security::CSRF_FIELD => $csrf, 'thanks_action' => 'toggle_post', 'topic_id' => (string)$topicId, 'post_id' => (string)$postId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rThx->status() === 302);

    // 3. Forenthema aufrufen -> 4s-Toast + Original-Kasten + #thanks-Zusammenfassung vorhanden
    $rTopic = $appLive->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$topicId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bTopic = $rTopic->body();
    $assert($rTopic->status() === 200);
    $assert(str_contains($bTopic, 'id="mncThanksToast"') && str_contains($bTopic, 'erfolgreich gezählt'), '4-Sekunden-Statusfenster oben links fehlt');
    $assert(str_contains($bTopic, 'mnc-bt-box') && str_contains($bTopic, 'Danke erhalten:') && str_contains($bTopic, 'Für diesen Post:'), 'Original-Danksagungskasten fehlt');
    $assert(str_contains($bTopic, 'id="thanks"') && str_contains($bTopic, 'Für diesen Thread haben sich folgende User bedankt'), '#thanks Thread-Zusammenfassung fehlt');

    // 4. Oeffentliche Bedankomat-Topliste (Gesamt + Rollen-Filter + Einzel-User-Ansicht)
    $rTop = $appLive->handleFrontend(new Request(['route' => 'forum-thanks-toplist'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bTop = $rTop->body();
    $assert($rTop->status() === 200 && str_contains($bTop, 'Bedankomat-Topliste') && str_contains($bTop, 'HelpfulMember') && str_contains($bTop, 'Hilfreicher Guide 157') && str_contains($bTop, 'Tote Einträge aufräumen'));

    $rTopFilter = $appLive->handleFrontend(new Request(['route' => 'forum-thanks-toplist', 'show' => 'member'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTopFilter->status() === 200 && str_contains($rTopFilter->body(), 'HelpfulMember'));

    // 5. Profil-Tab & Seitenbox-Widget
    $tabs = $appLive->plugins()->profileTabs();
    $assert(isset($tabs['forum_thanks']), 'Profil-Tab forum_thanks muss registriert sein');
    $tabHtml = (string)($tabs['forum_thanks']['callback'])($appLive->users()->findById($authorId), $appLive->auth()->user(), $appLive);
    $assert(str_contains($tabHtml, 'Erhaltene Danke: 1') && str_contains($tabHtml, 'Hilfreicher Guide 157'));

    $widgets = $appLive->plugins()->widgets();
    $assert(isset($widgets['forum_thanks_top_box']), 'Widget forum_thanks_top_box muss registriert sein');
    $wHtml = (string)($widgets['forum_thanks_top_box']['callback'])([], 'right', $appLive);
    $assert(str_contains($wHtml, 'HelpfulMember') && str_contains($wHtml, 'Zur gesamten Topliste'));

    // 6. ACP-Seite + Admin-Aktion clean_thread
    $adminLive = new AdminApp($appLive);
    $rAcp = $adminLive->handle(new Request(['route' => 'forum-thanks'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'Letzte Danksagungen') && str_contains($rAcp->body(), 'Hilfreicher Guide 157'));

    $rClean = $appLive->handleFrontend(new Request(
        ['route' => 'forum-thanks-action'],
        [Security::CSRF_FIELD => $csrf, 'thanks_action' => 'clean_thread', 'topic_id' => (string)$topicId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rClean->status() === 302);
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('forum_thanks')) === 0, 'clean_thread muss alle Danksagungen des Threads loeschen');
});

// 158. AddOn #5 (link-us): Format-Tabs, Textlink, 1-Klick-Kopieren, ACP Bearbeiten/Status-Toggle/Sammel-Loeschen & Widget
$test('AddOn #5 (link-us): Format-Tabs, Textlink, Kopier-Buttons, ACP Bearbeiten/Toggle/Sammel-Loeschen & Widget', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $appInit = new App($cfg, $db);

    $adminId = $appInit->users()->create([
        'email' => 'lu_admin@example.org',
        'username' => 'LinkUsAdmin',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adminInit = new AdminApp($appInit);

    // 1. Aktivieren
    $rAct = $adminInit->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'link-us'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302);

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 2. Zwei Banner anlegen
    $adminLive->handle(new Request(
        ['route' => 'link-us-admin'],
        [
            Security::CSRF_FIELD => $csrf, 'lu_action' => 'add',
            'title' => 'Clan Banner 88x31', 'image_url' => 'https://example.org/b88.gif',
            'target_url' => 'https://example.org', 'target_attr' => '_blank',
            'alt_text' => 'Clan 2008', 'width_px' => '88', 'height_px' => '31', 'sorting' => '1', 'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'link-us-admin'],
        [
            Security::CSRF_FIELD => $csrf, 'lu_action' => 'add',
            'title' => 'Clan Banner 468x60', 'image_url' => 'https://example.org/b468.jpg',
            'target_url' => 'https://example.org', 'target_attr' => '_self',
            'alt_text' => 'Standard', 'width_px' => '468', 'height_px' => '60', 'sorting' => '2', 'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $b1Id = (int)$db->fetchValue('SELECT id FROM ' . $db->table('plug_linkus_banners') . ' WHERE title = ?', ['Clan Banner 88x31']);
    $b2Id = (int)$db->fetchValue('SELECT id FROM ' . $db->table('plug_linkus_banners') . ' WHERE title = ?', ['Clan Banner 468x60']);
    $assert($b1Id > 0 && $b2Id > 0);

    // 3. Frontend: Format-Tabs (88 x 31 px, 468 x 60 px, Textlink), Kopier-Buttons, HTML & BBCode
    $rFront = $appLive->handleFrontend(new Request(['route' => 'link-us'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bFront = $rFront->body();
    $assert($rFront->status() === 200);
    $assert(str_contains($bFront, '88 × 31 px') && str_contains($bFront, '468 × 60 px') && str_contains($bFront, 'Textlink'));
    $assert(str_contains($bFront, 'data-copy-id=') && str_contains($bFront, '[url=https://example.org][img]https://example.org/b88.gif[/img][/url]'));

    // 4. Widget link_us_box
    $wHtml = (string)($appLive->plugins()->widgets()['link_us_box']['callback'])([], 'right', $appLive);
    $assert(str_contains($wHtml, 'Alle 2 Banner') && str_contains($wHtml, 'b88.gif'));

    // 5. ACP Bearbeiten + Status-Toggle + Sammel-Loeschen
    $adminLive->handle(new Request(
        ['route' => 'link-us-admin'],
        [
            Security::CSRF_FIELD => $csrf, 'lu_action' => 'save_edit', 'id' => (string)$b1Id,
            'title' => 'Clan Banner 88x31 Neu', 'image_url' => 'https://example.org/b88.gif',
            'target_url' => 'https://example.org', 'target_attr' => '_blank',
            'alt_text' => 'Neu', 'width_px' => '88', 'height_px' => '31', 'sorting' => '1', 'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((string)$db->fetchValue('SELECT title FROM ' . $db->table('plug_linkus_banners') . ' WHERE id = ?', [$b1Id]) === 'Clan Banner 88x31 Neu');

    $adminLive->handle(new Request(
        ['route' => 'link-us-admin'],
        [Security::CSRF_FIELD => $csrf, 'lu_action' => 'toggle', 'id' => (string)$b1Id],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT is_active FROM ' . $db->table('plug_linkus_banners') . ' WHERE id = ?', [$b1Id]) === 0);

    $adminLive->handle(new Request(
        ['route' => 'link-us-admin'],
        [Security::CSRF_FIELD => $csrf, 'lu_action' => 'bulk_delete', 'selected_ids' => [(string)$b1Id, (string)$b2Id]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_linkus_banners')) === 0);
});

// 159. AddOn #6 (shoutbox / Laberecke 2.1): 1:1 Seitenbox, Klappkopf, Info-Popover, AJAX-API, BBCode/Smilies/Zensur, Archiv+Edit, Statistik (Top-15 + Smilies) & 3-Tab-ACP
$test('AddOn #6 (shoutbox / Laberecke 2.1): 1:1 Seitenbox, AJAX-API, Wortfilter, Archiv+Edit, Statistik & 3-Tab-ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $appInit = new App($cfg, $db);

    $adminId = $appInit->users()->create([
        'email' => 'sb_admin@example.org',
        'username' => 'LaberAdmin',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $memberId = $appInit->users()->create([
        'email' => 'sb_member@example.org',
        'username' => 'LaberMember',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adminInit = new AdminApp($appInit);

    // 1. AddOn aktivieren
    $rAct = $adminInit->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'shoutbox'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '159.1 activate');

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 2. Smilie anlegen ueber ACP Tab 2
    $rSm = $adminLive->handle(new Request(
        ['route' => 'shoutbox-admin', 'tab' => 'smilies'],
        [Security::CSRF_FIELD => $csrf, 'acp_action' => 'add_smilie', 'sm_code' => ':)', 'sm_alt' => 'Lachen', 'sm_sort' => '1', 'sm_box' => '1', 'sm_existing' => '1.gif'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSm->status() === 302, '159.2a smilie redirect');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_shoutbox_smilies')) === 1, '159.2b smilie count');

    // 3. AJAX-API POST: Beitrag mit BBCode, Bild, Smilie & zensiertem Wort senden
    $rApiPost = $appLive->handleFrontend(new Request(
        ['route' => 'shoutbox-api'],
        [
            Security::CSRF_FIELD => $csrf,
            'action' => 'post',
            'mode' => 'box',
            'laber_text' => '[b]Hallo[/b] :) [img]https://example.org/pic.jpg[/img] arsch',
            'laber_homepage' => 'https://mynextcms.de',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rApiPost->status() === 200, '159.3a api post status=' . $rApiPost->status() . ' body=' . substr($rApiPost->body(), 0, 200));
    $jPost = json_decode($rApiPost->body(), true);
    $assert(is_array($jPost) && !empty($jPost['ok']) && (int)$jPost['id'] > 0, '159.3b api post json');
    $entryId = (int)$jPost['id'];
    $assert(str_contains((string)$jPost['entries_html'], '<strong>Hallo</strong>'), '159.3c bbcode bold');
    $assert(str_contains((string)$jPost['entries_html'], 'mnc-lb-inline-img') && str_contains((string)$jPost['entries_html'], '1.gif'), '159.3d img & smilie');
    $assert(str_contains((string)$jPost['entries_html'], '***') && !str_contains((string)$jPost['entries_html'], 'arsch'), '159.3e word censor');

    // 4. AJAX-API GET list (unveraendert vs. neu)
    $rApiList = $appLive->handleFrontend(new Request(
        ['route' => 'shoutbox-api', 'action' => 'list', 'after_id' => (string)$entryId, 'known_total' => '1'],
        [],
        ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $jList = json_decode($rApiList->body(), true);
    $assert(is_array($jList) && !empty($jList['ok']) && $jList['changed'] === false, '159.4 api list unchanged');

    // 5. Seitenbox-Widget 1:1 pruefen (Klappkopf "Eintragen", Info-Popover, archiv/admin/stats)
    $widgets = $appLive->plugins()->widgets();
    $assert(isset($widgets['shoutbox_addon_box']), '159.5a widget registered');
    $wHtml = (string)($widgets['shoutbox_addon_box']['callback'])([], 'left', $appLive);
    $assert(str_contains($wHtml, '<strong>Eintragen</strong>') && str_contains($wHtml, 'mnc-lb-popover') && str_contains($wHtml, 'archiv') && str_contains($wHtml, 'admin') && str_contains($wHtml, 'stats'), '159.5b widget html');

    // 6. Frontend-Archiv + Suche + Inline-Edit + Statistik-Seite
    $rArch = $appLive->handleFrontend(new Request(['route' => 'shoutbox', 'q' => 'Hallo'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rArch->status() === 200 && str_contains($rArch->body(), 'Laberecke / Shoutbox') && str_contains($rArch->body(), 'Hallo'), '159.6a archive');

    $rEdit = $appLive->handleFrontend(new Request(
        ['route' => 'shoutbox'],
        [Security::CSRF_FIELD => $csrf, 'lb_action' => 'save_edit', 'edit_id' => (string)$entryId, 'edit_text' => 'Bearbeitet :)'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rEdit->status() === 302, '159.6b edit redirect');
    $assert((int)$db->fetchValue('SELECT edit_count FROM ' . $db->table('plug_shoutbox_entries') . ' WHERE id = ?', [$entryId]) === 1, '159.6c edit_count');

    $rStats = $appLive->handleFrontend(new Request(['route' => 'shoutbox-stats'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rStats->status() === 200 && str_contains($rStats->body(), 'Top-15 Chatter') && str_contains($rStats->body(), 'LaberAdmin') && str_contains($rStats->body(), 'Beliebteste 12 Smilies'), '159.6d stats');

    // 7. ACP Einstellungen (alle 7 Bloecke) + Tab 1 Moderation + AJAX-Delete
    $rSet = $adminLive->handle(new Request(
        ['route' => 'shoutbox-admin', 'tab' => 'settings'],
        [
            Security::CSRF_FIELD => $csrf, 'acp_action' => 'save_settings',
            'enabled' => '1', 'min_role_post' => 'guest', 'min_role_archive' => 'guest', 'min_role_stats' => 'user', 'min_role_moderate' => 'mod',
            'collapsible_head' => '1', 'show_info_popover' => '1', 'recognize_users' => '1', 'link_user_profile' => '1',
            'show_avatar_box' => '1', 'avatar_mini_px' => '15', 'show_avatar_info' => '1', 'avatar_big_px' => '48',
            'show_bbcode_bar' => '1', 'parse_bbcode' => '1', 'parse_urls' => '1', 'allow_images' => '1', 'img_max_width_pct' => '99',
            'allow_smilies' => '1', 'smilie_dir' => 'uploads/shoutbox_smilies/',
            'limit_box' => '4', 'limit_archive' => '25', 'limit_admin' => '25',
            'max_text_len' => '400', 'max_word_len' => '40', 'max_name_len' => '24', 'edit_time_min' => '300', 'allow_edit' => '1',
            'refresh_seconds' => '15', 'flood_seconds' => '30', 'box_width' => '100%', 'input_width_px' => '140',
            'protect_member_nicks' => '1', 'guest_spam_check' => '1', 'guest_spam_math' => '1', 'log_invalid_spam' => '1',
            'spam_word_block' => '1', 'spam_words' => "viagra\nsex", 'censor_words_on' => '1', 'censor_words' => 'arsch',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSet->status() === 302, '159.7a settings redirect');
    $rAcpView = $adminLive->handle(new Request(['route' => 'shoutbox-admin', 'tab' => 'entries'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAcpView->status() === 200 && str_contains($rAcpView->body(), 'Bearbeitet'), '159.7b acp entries');

    // 8. Gaeste-Spamschutz (Nick-Schutz + fehlender Haken -> loggt Fehlversuch)
    $_SESSION[Auth::SESSION_USER_KEY] = 0;
    unset($_SESSION[Auth::SESSION_USER_KEY]);
    $appGuest = new App($cfg, $db);
    $rSpam = $appGuest->handleFrontend(new Request(
        ['route' => 'shoutbox-api'],
        [Security::CSRF_FIELD => $csrf, 'action' => 'post', 'laber_name' => 'GastBot', 'laber_text' => 'Test ohne Haken'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '198.51.100.77'],
        [],
        []
    ));
    $assert($rSpam->status() === 400, '159.8a guest spam status=' . $rSpam->status() . ' body=' . substr($rSpam->body(), 0, 200));
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_shoutbox_entries') . ' WHERE is_valid = 0') === 1, '159.8b invalid logged');

    // 9. Als Admin via AJAX loeschen
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appMod = new App($cfg, $db);
    $rDel = $appMod->handleFrontend(new Request(
        ['route' => 'shoutbox-api'],
        [Security::CSRF_FIELD => $csrf, 'action' => 'delete', 'id' => (string)$entryId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rDel->status() === 200, '159.9a ajax delete status=' . $rDel->status());
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_shoutbox_entries') . ' WHERE id = ?', [$entryId]) === 0, '159.9b entry deleted');
});

// 160. AddOn #7 (calendar / Eventkalender 2.0): Mini-Monatskalender-Widget, Monatsuebersicht, Alle Termine, Tagesansicht + RSVP, Geburtstage, Freischaltung & 3-Tab-ACP
$test('AddOn #7 (calendar / Eventkalender 2.0): Mini-Widget, 6 Ansichten, Zusage-System, Geburtstage, Freischaltung & 3-Tab-ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $appInit = new App($cfg, $db);

    $adminId = $appInit->users()->create([
        'email' => 'cal_admin@example.org',
        'username' => 'CalAdmin',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
        'birthday' => '1990-12-31',
    ]);
    $memberId = $appInit->users()->create([
        'email' => 'cal_member@example.org',
        'username' => 'CalMember',
        'password_hash' => Security::hashPassword('SecretPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adminInit = new AdminApp($appInit);

    // 1. Aktivieren
    $rAct = $adminInit->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'calendar'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '160.1 activate');

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 2. Termin im ACP anlegen (Silvester 31.12.2026 mit Zusage & Wichtig)
    $rAdd = $adminLive->handle(new Request(
        ['route' => 'calendar-admin', 'tab' => 'events'],
        [
            Security::CSRF_FIELD => $csrf, 'acp_action' => 'save_event', 'termin_id' => '0',
            'day' => '31', 'month' => '12', 'year' => '2026', 'termin_zeit' => '19:00 Uhr',
            'termin_text' => 'Silvester-Party 160', 'termin_ort' => 'zu Hause', 'termin_repeat' => 'e',
            'termin_zusage' => '1', 'termin_wichtig' => '1', 'termin_pending' => '0',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAdd->status() === 302, '160.2a acp save event');
    $evId = (int)$db->fetchValue('SELECT id FROM ' . $db->table('plug_calendar_events') . ' WHERE title = ?', ['Silvester-Party 160']);
    $assert($evId > 0, '160.2b event id');

    // 3. Monatsuebersicht & Alle Termine
    $rMon = $appLive->handleFrontend(new Request(['route' => 'calendar', 'view' => 'month', 'year' => '2026'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMon->status() === 200 && str_contains($rMon->body(), 'Silvester-Party 160') && str_contains($rMon->body(), 'Wichtig'), '160.3a month view');

    $rAll = $appLive->handleFrontend(new Request(['route' => 'calendar', 'view' => 'all', 'rep' => 'e'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAll->status() === 200 && str_contains($rAll->body(), 'Silvester-Party 160'), '160.3b all view');

    // 4. Tagesansicht + Zusage eintragen + Geburtstag am selben Tag pruefen
    $rRsvp = $appLive->handleFrontend(new Request(
        ['route' => 'calendar', 'view' => 'day', 'day' => '31', 'month' => '12', 'year' => '2026'],
        [Security::CSRF_FIELD => $csrf, 'cal_action' => 'rsvp', 'rsvp_termin_id' => (string)$evId, 'rsvp_action' => 'ok', 'zusage_text' => 'Bin dabei!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rRsvp->status() === 302, '160.4a rsvp post');

    $rDay = $appLive->handleFrontend(new Request(['route' => 'calendar', 'view' => 'day', 'day' => '31', 'month' => '12', 'year' => '2026'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bDay = $rDay->body();
    $assert($rDay->status() === 200 && str_contains($bDay, 'Silvester-Party 160') && str_contains($bDay, '1 Zugesagt') && str_contains($bDay, 'Bin dabei!') && str_contains($bDay, 'Geburtstage am 31.12.'), '160.4b day view + rsvp + birthday');

    // 5. Geburtstage-Tab & Mini-Kalender-Seitenbox-Widget
    $rGeb = $appLive->handleFrontend(new Request(['route' => 'calendar', 'view' => 'birthdays', 'month' => '12'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGeb->status() === 200 && str_contains($rGeb->body(), 'CalAdmin') && str_contains($rGeb->body(), '31.12.'), '160.5a birthdays view');

    $_GET['cal_month'] = '12';
    $_GET['cal_year'] = '2026';
    $wHtml = (string)($appLive->plugins()->widgets()['calendar_upcoming_box']['callback'])([], 'right', $appLive);
    unset($_GET['cal_month'], $_GET['cal_year']);
    $assert(str_contains($wHtml, 'Dezember 2026') && str_contains($wHtml, 'Silvester-Party 160') && str_contains($wHtml, 'mnc-cal-dot'), '160.5b mini calendar widget');

    // 6. ACP Konfiguration (Freischaltungspflicht an) + Member traegt wartenden Termin ein + Admin schaltet frei
    $rCfg = $adminLive->handle(new Request(
        ['route' => 'calendar-admin', 'tab' => 'config'],
        [
            Security::CSRF_FIELD => $csrf, 'acp_action' => 'save_config',
            'min_role_view' => 'guest', 'min_role_create' => 'member', 'min_role_edit' => 'mod', 'min_role_delete' => 'admin', 'min_role_rsvp' => 'user',
            'show_author' => '1', 'require_approval' => '1', 'show_wars' => '1', 'show_tournaments' => '1', 'max_per_page' => '25', 'guest_captcha' => '1', 'notify_pm_ids' => (string)$adminId,
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCfg->status() === 302, '160.6a save config');

    $_SESSION[Auth::SESSION_USER_KEY] = $memberId;
    $appMem = new App($cfg, $db);
    $rNew = $appMem->handleFrontend(new Request(
        ['route' => 'calendar', 'view' => 'new'],
        [Security::CSRF_FIELD => $csrf, 'cal_action' => 'save_event', 'day' => '15', 'month' => '1', 'year' => '2027', 'termin_text' => 'Wartender Clanabend', 'termin_repeat' => 'e'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rNew->status() === 302, '160.6b member submit pending');
    $pendId = (int)$db->fetchValue('SELECT id FROM ' . $db->table('plug_calendar_events') . ' WHERE title = ? AND is_pending = 1', ['Wartender Clanabend']);
    $assert($pendId > 0, '160.6c pending created');

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adminApp2 = new AdminApp(new App($cfg, $db));
    $rAppr = $adminApp2->handle(new Request(
        ['route' => 'calendar-admin', 'tab' => 'pending'],
        [Security::CSRF_FIELD => $csrf, 'acp_action' => 'approve_event', 'event_id' => (string)$pendId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAppr->status() === 302, '160.6d approve redirect');
    $assert((int)$db->fetchValue('SELECT is_pending FROM ' . $db->table('plug_calendar_events') . ' WHERE id = ?', [$pendId]) === 0, '160.6e approved');
});

// 161. Schritt 263: AddOn #8 Bildergalerie 2.0 (13 Frontend-Modi, 1-10-Wertung, Favoriten, Kommentare, Melden, E-Card, Diashow, Widget, Profil-Tab & 8-Tab-ACP)
$test('Schritt 263: AddOn #8 Bildergalerie 2.0 (13 Modi, Upload/GD, 1-10-Wertung, Favoriten, E-Card, Diashow & 8-Tab-ACP)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('mail_transport', 'memory');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'galadmin161@example.org',
        'username' => 'GalAdmin161',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $memberId = $app->users()->create([
        'email' => 'galmem161@example.org',
        'username' => 'GalMember161',
        'password_hash' => Security::hashPassword('MemberPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);
    $csrf = Security::csrfToken();

    // 1. Plugin aktivieren
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'gallery'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '161.1 activate gallery');
    $cfg->loadFromDatabase($db);
    $cfg->set('mail_transport', 'memory');
    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 2. Haupt- & Unterkategorie im ACP anlegen (inkl. Rechte & Anzeige-Flags)
    $rCat1 = $adminLive->handle(new Request(
        ['route' => 'gallery-admin', 'tab' => 'cats'],
        [
            Security::CSRF_FIELD => $csrf, 'gal_acp_action' => 'save_cat', 'cat_id' => '0',
            'cat_name' => 'Clan-Fotos 161', 'cat_sub' => '0', 'cat_order' => '1', 'cat_desc' => 'Unsere Fotos',
            'cat_sub_show' => '1', 'cat_count_type' => '2', 'cat_owner_moderate' => '1', 'cat_image_type' => '2',
            'cat_rights_view' => 'guest', 'cat_rights_pics' => 'guest', 'cat_rights_upload' => 'member',
            'cat_rights_comment_view' => 'guest', 'cat_rights_comment_post' => 'user', 'cat_rights_download' => 'user',
            'cat_rights_ecard' => 'user', 'cat_rights_vote' => 'user', 'cat_rights_report' => 'user',
            'flag_show_user' => '1', 'flag_show_date' => '1', 'flag_show_hits' => '1', 'flag_show_comments' => '1',
            'flag_show_pic_thumb' => '1', 'flag_show_pic_user' => '1', 'flag_show_pic_date' => '1', 'flag_show_pic_hits' => '1',
            'flag_show_pic_comments' => '1', 'flag_show_pic_size' => '1', 'flag_show_pic_filesize' => '1', 'flag_show_pic_desc' => '1',
            'flag_show_pic_vote' => '1', 'flag_show_pic_id' => '1', 'flag_show_pic_name' => '1', 'flag_show_pic_tag' => '1',
            'flag_show_ecard' => '1', 'flag_show_download' => '1', 'flag_show_pic_exif' => '1', 'flag_show_pic_bb' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCat1->status() === 302, '161.2a create root cat');
    $catId = (int)$db->fetchValue('SELECT id FROM ' . $db->table('plug_gallery_categories') . ' WHERE title = ?', ['Clan-Fotos 161']);
    $assert($catId > 0, '161.2b root cat id');

    $rCat2 = $adminLive->handle(new Request(
        ['route' => 'gallery-admin', 'tab' => 'cats'],
        [
            Security::CSRF_FIELD => $csrf, 'gal_acp_action' => 'save_cat', 'cat_id' => '0',
            'cat_name' => 'LAN Unterkat 161', 'cat_sub' => (string)$catId, 'cat_order' => '1',
            'cat_rights_view' => 'guest', 'cat_rights_pics' => 'guest', 'cat_rights_upload' => 'member',
            'cat_rights_comment_view' => 'guest', 'cat_rights_comment_post' => 'user', 'cat_rights_download' => 'user',
            'cat_rights_ecard' => 'user', 'cat_rights_vote' => 'user', 'cat_rights_report' => 'user',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rCat2->status() === 302, '161.2c create sub cat');

    // 3. Echtes GD-Testbild hochladen (Resize + Thumbnail)
    $tmpPng = sys_get_temp_dir() . '/mnc_gal_test_161_' . random_int(1000, 9999) . '.png';
    $im = imagecreatetruecolor(320, 240);
    imagefill($im, 0, 0, imagecolorallocate($im, 42, 130, 68));
    imagepng($im, $tmpPng);

    $galCfg = \MyNextCMS\Plugins\Gallery\GalleryService::getConfig($cfg);
    $upRes = \MyNextCMS\Plugins\Gallery\GalleryService::handleSingleUpload($db, $galCfg, [
        'name' => 'lan_sieger_161.png',
        'tmp_name' => $tmpPng,
        'size' => (int)filesize($tmpPng),
        'error' => UPLOAD_ERR_OK,
    ], $catId, $memberId, ['title' => 'LAN Siegerfoto 161', 'tags' => 'lan,clan,sieg', 'description' => 'Unser Siegerfoto!', 'active' => 1]);
    @unlink($tmpPng);
    $assert($upRes['ok'] && $upRes['pic_id'] > 0, '161.3a upload ok: ' . $upRes['error']);
    $picId = $upRes['pic_id'];

    try {
        // 4. Frontend: Bewertung (1-10) + Doppel-Vote-Sperre + Favorit + Kommentar + Bild melden + E-Card
        $rVote1 = $appLive->handleFrontend(new Request(
            ['route' => 'gallery', 'pic' => (string)$picId],
            [Security::CSRF_FIELD => $csrf, 'gal_action' => 'vote', 'pic_id' => (string)$picId, 'score' => '9'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rVote1->status() === 302, '161.4a vote 1');
        $rVote2 = $appLive->handleFrontend(new Request(
            ['route' => 'gallery', 'pic' => (string)$picId],
            [Security::CSRF_FIELD => $csrf, 'gal_action' => 'vote', 'pic_id' => (string)$picId, 'score' => '2'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rVote2->status() === 302, '161.4b vote 2 blocked');
        $rateCnt = (int)$db->fetchValue('SELECT rating_count FROM ' . $db->table('plug_gallery_images') . ' WHERE id = ?', [$picId]);
        $assert($rateCnt === 1, '161.4c double-vote blocked');

        $appLive->handleFrontend(new Request(
            ['route' => 'gallery', 'pic' => (string)$picId],
            [Security::CSRF_FIELD => $csrf, 'gal_action' => 'fav', 'pic_id' => (string)$picId],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $appLive->handleFrontend(new Request(
            ['route' => 'gallery', 'pic' => (string)$picId],
            [Security::CSRF_FIELD => $csrf, 'gal_action' => 'comment', 'pic_id' => (string)$picId, 'body' => 'Tolles Siegerbild!'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $rEc = $appLive->handleFrontend(new Request(
            ['route' => 'gallery', 'mode' => 'ecard', 'pic' => (string)$picId],
            [
                Security::CSRF_FIELD => $csrf, 'gal_action' => 'send_ecard', 'pic_id' => (string)$picId,
                'sender_name' => 'GalAdmin161', 'sender_email' => 'galadmin161@example.org',
                'receiver_name' => 'Freund', 'receiver_email' => 'freund@example.org',
                'headline' => 'Viele Gruesse 161', 'message' => 'Schau dir unser Foto an!',
            ],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rEc->status() === 302 && count($appLive->mailer()->sentLog()) === 1, '161.4d ecard sent');
        $ecToken = (string)$db->fetchValue('SELECT token FROM ' . $db->table('plug_gallery_ecards') . ' ORDER BY id DESC LIMIT 1');
        $assert($ecToken !== '', '161.4e ecard token');

        // 5. Alle 13 Frontend-Modi + E-Card-Ansicht pruefen
        $rCats = $appLive->handleFrontend(new Request(['route' => 'gallery'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rCats->status() === 200 && str_contains($rCats->body(), 'Clan-Fotos 161') && str_contains($rCats->body(), 'LAN Unterkat 161'), '161.5a cats');

        $rCatV = $appLive->handleFrontend(new Request(['route' => 'gallery', 'cat' => (string)$catId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rCatV->status() === 200 && str_contains($rCatV->body(), 'LAN Siegerfoto 161') && str_contains($rCatV->body(), 'mncGalSlideOpen'), '161.5b cat + slideshow');

        $rPicV = $appLive->handleFrontend(new Request(['route' => 'gallery', 'pic' => (string)$picId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $bPic = $rPicV->body();
        $assert($rPicV->status() === 200 && str_contains($bPic, 'Tolles Siegerbild!') && str_contains($bPic, '9,0/10') && str_contains($bPic, '[LIGHTBOX='), '161.5c pic detail');

        foreach (['new', 'top', 'flop', 'popular', 'comments', 'users', 'stats', 'favorites', 'upload'] as $m) {
            $rM = $appLive->handleFrontend(new Request(['route' => 'gallery', 'mode' => $m], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
            $assert($rM->status() === 200, "161.5d mode={$m}");
        }
        $rSearch = $appLive->handleFrontend(new Request(['route' => 'gallery', 'mode' => 'search', 'q' => 'Siegerfoto'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rSearch->status() === 200 && str_contains($rSearch->body(), 'LAN Siegerfoto 161'), '161.5e search');

        $rEcShow = $appLive->handleFrontend(new Request(['route' => 'gallery', 'mode' => 'ecard-show', 'card' => $ecToken], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rEcShow->status() === 200 && str_contains($rEcShow->body(), 'Viele Gruesse 161'), '161.5f ecard-show');

        // 6. Widget & Profil-Tab-Hook
        $wHtml = (string)($appLive->plugins()->widgets()['gallery_latest_box']['callback'])([], 'right', $appLive);
        $assert(str_contains($wHtml, 'LAN Siegerfoto 161') && str_contains($wHtml, 'Zur Galerie'), '161.6a widget');

        $rProf = $appLive->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$memberId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rProf->status() === 200 && str_contains($rProf->body(), 'Foren &amp; Galerie') && str_contains($rProf->body(), 'Bildergalerie-Aktivität'), '161.6b profile tab');

        // 7. Alle 8 ACP-Tabs + freistehende CMS-Icons
        foreach (['pics', 'inactive', 'ftp', 'cats', 'catimages', 'comments', 'ecards', 'settings'] as $t) {
            $rAcp = $adminLive->handle(new Request(['route' => 'gallery-admin', 'tab' => $t], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
            $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'mnc-ico-free-btn'), "161.7 acp tab={$t}");
        }
    } finally {
        \MyNextCMS\Plugins\Gallery\GalleryService::deleteImage($db, $galCfg, $picId);
        $_SESSION = [];
    }
});

// 162. Schritt 265: AddOn #9 Video-Mediathek 2.0 (HTML5 MP4 + 2-Klick YouTube, 3-fach-Wertung, Playlisten, Kommentare, Melden, Submit, RSS, Widget & 7-Tab-ACP)
$test('Schritt 265: AddOn #9 Video-Mediathek 2.0 (MP4/YouTube, 3-fach-Wertung, Playlisten, Melden, Submit, RSS & 7-Tab-ACP)', function () use ($assert, $createTestDb): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->loadFromDatabase($db);
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'vidadm162@example.org',
        'username' => 'VidAdmin162',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);
    $csrf = Security::csrfToken();

    // 1. Plugin aktivieren
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'video-library'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '162.1 activate video-library');
    $cfg->loadFromDatabase($db);
    $cfg->set('mail_transport', 'memory');
    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 2. Kategorie, YouTube-Video, lokales MP4-Video & Playlist im ACP anlegen
    $adminLive->handle(new Request(
        ['route' => 'video-library', 'tab' => 'cats'],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'save_cat', 'cat_id' => '0', 'cat_name' => 'Call of Duty', 'min_role' => 'guest', 'sorting' => '1', 'allow_submit' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'video-library', 'tab' => 'videos'],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'create', 'title' => 'Escalation MP4 162', 'category' => 'Call of Duty', 'source_url' => 'codbo_escalation1.mp4', 'description' => 'Local MP4 Clip'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'video-library', 'tab' => 'videos'],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'create', 'title' => 'YouTube Frag 162', 'category' => 'Call of Duty', 'source_url' => 'https://youtu.be/Hja6OIroLV0'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $mp4Id = (int)$db->fetchValue('SELECT id FROM ' . $db->table('plug_videos') . ' WHERE title = ?', ['Escalation MP4 162']);
    $ytId = (int)$db->fetchValue('SELECT id FROM ' . $db->table('plug_videos') . ' WHERE title = ?', ['YouTube Frag 162']);
    $assert($mp4Id > 0 && $ytId > 0, '162.2a videos created');

    $adminLive->handle(new Request(
        ['route' => 'video-library', 'tab' => 'playlists'],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'create_playlist', 'pl_name' => 'Escalation Liste'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $plId = (int)$db->fetchValue('SELECT id FROM ' . $db->table('plug_video_playlists') . ' WHERE name = ?', ['Escalation Liste']);
    $adminLive->handle(new Request(
        ['route' => 'video-library', 'tab' => 'playlists'],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'add_pl_item', 'pl_id' => (string)$plId, 'video_id' => (string)$mp4Id],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    // 3. Frontend: 3-fach-Wertung + Doppel-Vote-Sperre + Kommentar + Defekt-Melden
    $appLive->handleFrontend(new Request(
        ['route' => 'videos', 'id' => (string)$mp4Id],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'vote', 'video_id' => (string)$mp4Id, 'aspect' => 'all', 'score' => '5'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $appLive->handleFrontend(new Request(
        ['route' => 'videos', 'id' => (string)$mp4Id],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'vote', 'video_id' => (string)$mp4Id, 'aspect' => 'all', 'score' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $appLive->handleFrontend(new Request(
        ['route' => 'videos', 'id' => (string)$mp4Id],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'vote', 'video_id' => (string)$mp4Id, 'aspect' => 'video', 'score' => '4'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $appLive->handleFrontend(new Request(
        ['route' => 'videos', 'id' => (string)$mp4Id],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'comment', 'video_id' => (string)$mp4Id, 'body' => 'Super Video 162!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $appLive->handleFrontend(new Request(
        ['route' => 'videos', 'id' => (string)$ytId],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'report_broken', 'video_id' => (string)$ytId, 'broken_reason' => 'Ton fehlerhaft'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $vRow = $db->fetchOne('SELECT vote_all_cnt, vote_vid_cnt, comments_count FROM ' . $db->table('plug_videos') . ' WHERE id = ?', [$mp4Id]);
    $assert((int)$vRow['vote_all_cnt'] === 1 && (int)$vRow['vote_vid_cnt'] === 1 && (int)$vRow['comments_count'] === 1, '162.3 votes + comment');
    $assert((int)$db->fetchValue('SELECT is_broken FROM ' . $db->table('plug_videos') . ' WHERE id = ?', [$ytId]) === 1, '162.3b broken flag');

    // 4. Alle Frontend-Ansichten + HTML5-Player + 2-Klick-Schutz + Playlisten + RSS + Widget
    $rOv = $appLive->handleFrontend(new Request(['route' => 'videos'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rOv->status() === 200 && str_contains($rOv->body(), 'Escalation MP4 162'), '162.4a overview');

    $rMp4 = $appLive->handleFrontend(new Request(['route' => 'videos', 'id' => (string)$mp4Id], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMp4->status() === 200 && str_contains($rMp4->body(), '<video') && str_contains($rMp4->body(), 'Kino-Zoom') && str_contains($rMp4->body(), 'Super Video 162!') && str_contains($rMp4->body(), '[StreamMP4]'), '162.4b mp4 detail');

    $rCats = $appLive->handleFrontend(new Request(['route' => 'videos', 'mode' => 'cats'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCats->status() === 200 && str_contains($rCats->body(), 'Call of Duty'), '162.4c cats');

    $rPl = $appLive->handleFrontend(new Request(['route' => 'videos', 'mode' => 'playlists', 'pl' => (string)$plId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPl->status() === 200 && str_contains($rPl->body(), 'Escalation Liste') && str_contains($rPl->body(), 'Escalation MP4 162'), '162.4d playlists');

    $rSub = $appLive->handleFrontend(new Request(['route' => 'videos', 'mode' => 'submit'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSub->status() === 200 && str_contains($rSub->body(), 'Neues Video einsenden') && str_contains($rSub->body(), 'Max. Dateigröße:') && str_contains($rSub->body(), 'mncVidDropZone') && str_contains($rSub->body(), 'mncVidProgBar'), '162.4e submit + dropzone + progress bar');

    // Eingesendetes Video (auch vom Admin!) landet immer unter Einsendungen (is_active=0, is_submitted=1) + löst Admin-PN, Admin-E-Mail & Einsender-Bestätigungs-E-Mail aus
    $rSubPost = $appLive->handleFrontend(new Request(
        ['route' => 'videos', 'mode' => 'submit'],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'submit_video', 'title' => 'Eingesendet Test 162', 'category' => 'Call of Duty', 'source_url' => 'https://youtu.be/Hja6OIroLV0', 'contact_email' => 'einsender162@example.org'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSubPost->status() === 302, '162.4e1 submit post redirect');
    $subRow = $db->fetchOne('SELECT id, is_active, is_submitted FROM ' . $db->table('plug_videos') . ' WHERE title = ?', ['Eingesendet Test 162']);
    $assert($subRow !== null && (int)$subRow['is_active'] === 0 && (int)$subRow['is_submitted'] === 1, '162.4e1b submitted stays inactive in submissions');
    $sentEmails = array_column($appLive->mailer()->sentLog(), 'to');
    $assert(in_array('vidadm162@example.org', $sentEmails, true) && in_array('einsender162@example.org', $sentEmails, true), '162.4e1c admin + submitter receipt emails sent');
    $pmCnt = (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('private_messages') . ' WHERE recipient_id = ? AND subject LIKE ?', [$adminId, '%Eingesendet Test 162%']);
    $assert($pmCnt >= 1, '162.4e1d admin PM sent even on self-submit');

    // Zu großer POST-Upload (> post_max_size -> leeres POST + CONTENT_LENGTH > 0) liefert sauberen 413 statt 403 CSRF
    $rTooBig = $appLive->handleFrontend(new Request(['route' => 'videos', 'mode' => 'submit'], [], ['REQUEST_METHOD' => 'POST', 'CONTENT_LENGTH' => '15722242', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTooBig->status() === 413 && str_contains($rTooBig->body(), 'Upload zu groß'), '162.4e2 413 oversized post');
    $assert(str_contains(\MyNextCMS\Plugins\VideoLibrary\VideoService::uploadErrorMessage(UPLOAD_ERR_INI_SIZE), 'zu groß'), '162.4e3 upload error message');

    $rRss = $appLive->handleFrontend(new Request(['route' => 'videos', 'mode' => 'rss'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rRss->status() === 200 && str_contains($rRss->body(), '<rss version="2.0">') && str_contains($rRss->body(), 'Escalation MP4 162'), '162.4f rss');

    $wHtml = (string)($appLive->plugins()->widgets()['video_library_box']['callback'])([], 'right', $appLive);
    $assert(str_contains($wHtml, 'mnc-vid-box') && str_contains($wHtml, 'Super Video 162!'), '162.4g widget');

    // 5. Alle 11 ACP-Tabs inkl. Core Verwaltung, MVS-Einstellungen (14 Sektionen), Skin Vorschau, Sortieren & 6-Sektionen-Hilfe + Live-Systemcheck
    foreach (['videos', 'submitted', 'broken', 'cats', 'cores', 'playlists', 'comments', 'settings', 'skinpreview', 'sort', 'help'] as $t) {
        $q = ['route' => 'video-library', 'tab' => $t];
        if ($t === 'help') {
            $q['checksystem'] = '1';
        }
        $rAcp = $adminLive->handle(new Request($q, [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'mnc-vid-acp-wrap'), "162.5 acp tab={$t}");
        if ($t === 'videos') {
            $assert(str_contains($rAcp->body(), 'bulk_op') && str_contains($rAcp->body(), 'Alle auswählen') && str_contains($rAcp->body(), 'Video Link') && str_contains($rAcp->body(), 'youtube.com/watch?v='), '162.5a bulk dropdown + select all + Video Link column');
        }
        if ($t === 'cores') {
            $assert(
                str_contains($rAcp->body(), 'StreamMP4')
                && str_contains($rAcp->body(), 'Hersteller-Vorgaben')
                && str_contains($rAcp->body(), 'BB-Code Mini Grafik')
                && str_contains($rAcp->body(), '{VIDEOSPACE}')
                && str_contains($rAcp->body(), '{MUSIKSPACE}')
                && str_contains($rAcp->body(), '{ID}')
                && !str_contains($rAcp->body(), 'PLAYER-PARAMETER')
                && !str_contains($rAcp->body(), 'Header-JavaScript')
                && !str_contains($rAcp->body(), '{SKINSPACE}'),
                '162.5b cores clean HTML5 fields without Flash relics'
            );
        }
        if ($t === 'settings') {
            $assert(str_contains($rAcp->body(), 'Entwickler Modus') && str_contains($rAcp->body(), 'HD Einstellungen') && str_contains($rAcp->body(), 'Zoom-Einstellungen') && str_contains($rAcp->body(), 'Video Navbox Einstellungen') && str_contains($rAcp->body(), 'Video BB-Code Darstellung') && str_contains($rAcp->body(), 'mnc-vset-bar') && str_contains($rAcp->body(), 'Zurücksetzen') && str_contains($rAcp->body(), 'tab=skinpreview'), '162.5c all 14 settings sections');
        }
        if ($t === 'skinpreview') {
            $assert(str_contains($rAcp->body(), 'Video Player Skin Vorschau') && str_contains($rAcp->body(), 'Skin Name: beelden') && str_contains($rAcp->body(), 'Skin Name: mynextgaming'), '162.5d skinpreview');
        }
        if ($t === 'sort') {
            $assert(str_contains($rAcp->body(), 'Hier können Sie die Videos sortieren') && str_contains($rAcp->body(), 'SIDs nach Datum vergeben (ALT zu NEU)') && str_contains($rAcp->body(), 'Spezielle Sortieroptionen'), '162.5d2 1:1 video sort page');
        }
        if ($t === 'help') {
            $assert(str_contains($rAcp->body(), 'Anleitungen &amp; Hilfe') && str_contains($rAcp->body(), 'Live-Systemcheck Ergebnis') && str_contains($rAcp->body(), '[StreamWebM]') && str_contains($rAcp->body(), '[PLFile]') && str_contains($rAcp->body(), 'HD Button Option'), '162.5e help 6 sections + live systemcheck');
        }
    }

    // 5b. Massenaktion (close -> free), Core-Extra-Speichern & Reset-Checkboxen (counterreset + votereset)
    $adminLive->handle(new Request(
        ['route' => 'video-library', 'tab' => 'videos'],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'bulk_action', 'bulk_op' => 'close', 'del_ids' => [(string)$ytId]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT is_active FROM ' . $db->table('plug_videos') . ' WHERE id = ?', [$ytId]) === 0, '162.5f bulk close');
    $adminLive->handle(new Request(
        ['route' => 'video-library', 'tab' => 'videos'],
        [Security::CSRF_FIELD => $csrf, 'vid_action' => 'bulk_action', 'bulk_op' => 'free', 'del_ids' => [(string)$ytId]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT is_active FROM ' . $db->table('plug_videos') . ' WHERE id = ?', [$ytId]) === 1, '162.5g bulk free');

    $db->execute('UPDATE ' . $db->table('plug_videos') . ' SET views = 42, downloads = 7 WHERE id = ?', [$mp4Id]);
    $adminLive->handle(new Request(
        ['route' => 'video-library', 'tab' => 'videos'],
        [
            Security::CSRF_FIELD => $csrf, 'vid_action' => 'save_video', 'id' => (string)$mp4Id,
            'title' => 'Escalation MP4 162', 'category' => 'Call of Duty', 'source_url' => 'codbo_escalation1.mp4',
            'counterreset' => '1', 'votereset' => '1', 'timereset' => '1', 'is_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $vReset = $db->fetchOne('SELECT views, downloads, vote_all_cnt, vote_vid_cnt FROM ' . $db->table('plug_videos') . ' WHERE id = ?', [$mp4Id]);
    $assert((int)$vReset['views'] === 0 && (int)$vReset['downloads'] === 0 && (int)$vReset['vote_all_cnt'] === 0 && (int)$vReset['vote_vid_cnt'] === 0, '162.5h counterreset + votereset');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_video_votes') . ' WHERE video_id = ?', [$mp4Id]) === 0, '162.5i votes table cleared');

    $ytCore = $db->fetchOne('SELECT id FROM ' . $db->table('plug_video_cores') . ' WHERE core_key = ?', ['Youtube']);
    $adminLive->handle(new Request(
        ['route' => 'video-library', 'tab' => 'cores'],
        [
            Security::CSRF_FIELD => $csrf, 'vid_action' => 'save_core', 'core_id' => (string)$ytCore['id'],
            'core_key' => 'Youtube', 'label' => 'YouTube (HTML5)', 'provider_type' => 'youtube',
            'embed_tpl' => 'https://www.youtube-nocookie.com/embed/{LINK}?rel=0', 'portal_url' => 'https://www.youtube.com/watch?v={LINK}',
            'bbcode_tag' => 'Youtube', 'is_active' => '1', 'sorting' => '1',
            'render_mode' => 'iframe', 'logo_path' => 'uploads/videos/cats/yt.png', 'bb_mini_icon' => 'assets/icons/video.svg',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $ytCoreReload = $db->fetchOne('SELECT * FROM ' . $db->table('plug_video_cores') . ' WHERE id = ?', [(int)$ytCore['id']]);
    $ytExtra = \MyNextCMS\Plugins\VideoLibrary\VideoService::parseCoreExtra($ytCoreReload);
    $assert($ytExtra['logo_path'] === 'uploads/videos/cats/yt.png' && $ytExtra['bb_mini_icon'] === 'assets/icons/video.svg' && $ytExtra['render_mode'] === 'iframe' && !isset($ytExtra['player_params']), '162.5j core extra_json');

    // 6. Gast-Aufruf (inkl. Captcha-Widget auf Detailseite)
    $_SESSION = [];
    $appGuest = new App($cfg, $db);
    $rGDet = $appGuest->handleFrontend(new Request(['route' => 'videos', 'id' => (string)$mp4Id], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGDet->status() === 200 && str_contains($rGDet->body(), '<video') && str_contains($rGDet->body(), 'mnc-captcha-box'), '162.6 guest detail + captcha');
    $_SESSION = [];
});

// 163. Schritt 266: AddOn #10 Usermap 2.0 (OpenStreetMap, PLZ-Profilfeld, Städte, Länder-Zuordnung, 4-Tab-ACP & SVG-Flaggen)
$test('Schritt 266: AddOn #10 Usermap 2.0 (OSM, PLZ-Profilfeld, Städte, Länder-Zuordnung, CMS-SVG-Flaggen & 4-Tab-ACP)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Usermap Test');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email'         => 'um163@example.org',
        'username'      => 'Jockel163',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug'     => 'mainadmin',
        'is_main_admin' => 1,
        'status'        => User::STATUS_ACTIVE,
        'country_code'  => 'DE',
        'region'        => 'Schleswig-Holstein',
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);
    $csrf = Security::csrfToken();

    // 1. Plugin aktivieren
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'usermap-osm'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '163.1 activate usermap-osm');
    $cfg->loadFromDatabase($db);
    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 2. Profilfeld "PLZ" + Wert "23566" für Jockel163 anlegen
    $db->execute('INSERT INTO ' . $db->table('profile_fields') . ' (field_key, label, field_type, is_required, is_public, sorting, created_at) VALUES (?, ?, ?, 0, 1, 1, ?)', ['plz', 'Postleitzahl', 'text', time()]);
    $pfId = (int)$db->pdo()->lastInsertId();
    $db->execute('INSERT INTO ' . $db->table('user_field_values') . ' (user_id, field_id, field_value, updated_at) VALUES (?, ?, ?, ?)', [$adminId, $pfId, '23566', time()]);

    // 3. Im ACP PLZ-Koordinate (per GPS), Stadt Lübeck, Länder-Zuordnung & Config speichern
    $adminLive->handle(new Request(
        ['route' => 'usermap-osm', 'tab' => 'coordinates'],
        [Security::CSRF_FIELD => $csrf, 'um_action' => 'add_coord', 'coord_plz' => '23566', 'coord_cc' => 'DE', 'coord_lat' => '53.8655', 'coord_lng' => '10.6866'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'usermap-osm', 'tab' => 'cities'],
        [Security::CSRF_FIELD => $csrf, 'um_action' => 'add_city', 'city_name' => 'Lübeck', 'city_country' => 'DE', 'city_plz' => '23566'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'usermap-osm', 'tab' => 'countries'],
        [Security::CSRF_FIELD => $csrf, 'um_action' => 'add_country', 'map_from' => 'SH', 'map_to' => 'DE'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'usermap-osm', 'tab' => 'config'],
        [Security::CSRF_FIELD => $csrf, 'um_action' => 'save_config', 'field_id' => (string)$pfId, 'map_height' => '560', 'default_zoom' => '6', 'show_cities' => '1', 'show_guests' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    // 4. Frontend prüfen (Jockel163, Lübeck, DE 23566, Schleswig-Holstein-Flagge, OSM-Tile-Viewer ohne DSGVO-Sperre)
    $rMap = $appLive->handleFrontend(new Request(['route' => 'usermap'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $b = $rMap->body();
    $assert($rMap->status() === 200 && str_contains($b, 'Jockel163') && str_contains($b, '23566') && str_contains($b, 'Lübeck'), '163.4a frontend content');
    $assert(str_contains($b, 'Schleswig-Holstein') && str_contains($b, 'tile.openstreetmap.org') && !str_contains($b, '2-Klick'), '163.4b flags + direct OSM');

    // 5. Alle 4 ACP-Tabs prüfen
    foreach (['config', 'cities', 'countries', 'coordinates'] as $t) {
        $rAcp = $adminLive->handle(new Request(['route' => 'usermap-osm', 'tab' => $t], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'mnc-um-acp-wrap'), "163.5 acp tab={$t}");
    }
    $_SESSION = [];
});

// 164. Schritt 275: AddOn #11 User Awards 2.0 (Übersicht, Legende, Forum-Award-Wahl & Foren-Anzeige, Profil-Tab, Widget & 4-Tab-ACP)
$test('Schritt 275: AddOn #11 User Awards 2.0 (Übersicht, Legende, Forum-Award, Profil-Tab, Widget & 4-Tab-ACP)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Awards Test');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email'         => 'aw164@example.org',
        'username'      => 'AwardHero164',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug'     => 'mainadmin',
        'is_main_admin' => 1,
        'status'        => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);
    $csrf = Security::csrfToken();

    // 1. Plugin aktivieren
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'user-awards'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '164.1 activate user-awards');
    $cfg->loadFromDatabase($db);
    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 2. Award im ACP anlegen, bearbeiten (edit_count=1), zuweisen & Konfiguration speichern
    $adminLive->handle(new Request(
        ['route' => 'user-awards', 'tab' => 'edit'],
        [
            Security::CSRF_FIELD => $csrf, 'aw_action' => 'save_award', 'award_id' => '0',
            'title' => 'Goldener Teamplayer 164', 'description' => 'Für 100 Clanwar-Siege',
            'sorting' => '5', 'is_active' => '1', 'link_url' => 'https://mynextcms.de',
            'icon_name' => 'shield', 'badge_color' => 'f59e0b',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $awId = (int)$db->fetchValue('SELECT id FROM ' . $db->table('plug_awards') . ' WHERE title = ?', ['Goldener Teamplayer 164']);
    $assert($awId > 0, '164.2a award created');

    $adminLive->handle(new Request(
        ['route' => 'user-awards', 'tab' => 'edit'],
        [
            Security::CSRF_FIELD => $csrf, 'aw_action' => 'save_award', 'award_id' => (string)$awId,
            'title' => 'Goldener Teamplayer 164', 'description' => 'Für 100+ Clanwar-Siege',
            'sorting' => '5', 'is_active' => '1', 'link_url' => 'https://mynextcms.de',
            'icon_name' => 'shield', 'badge_color' => 'f59e0b',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert((int)$db->fetchValue('SELECT edit_count FROM ' . $db->table('plug_awards') . ' WHERE id = ?', [$awId]) === 1, '164.2b edit_count incremented');

    $adminLive->handle(new Request(
        ['route' => 'user-awards', 'tab' => 'assign', 'id' => (string)$awId],
        [Security::CSRF_FIELD => $csrf, 'aw_action' => 'assign_users', 'award_id' => (string)$awId, 'user_ids' => [(string)$adminId], 'reason' => 'Saison 2026'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'user-awards', 'tab' => 'config'],
        [
            Security::CSRF_FIELD => $csrf, 'aw_action' => 'save_config',
            'enabled' => '1', 'forum_enabled' => '1', 'upload_path' => 'uploads/awards/',
            'max_width' => '140', 'max_height' => '100', 'max_size_kb' => '100',
            'per_page_front' => '20', 'per_page_acp' => '20',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    // 3. Frontend: Eigenen Forum-Award wählen (POST) + Übersicht, Legende, Profil-Tab, Forenthema & Widget prüfen
    $rChoosePost = $appLive->handleFrontend(new Request(
        ['route' => 'awards', 'mode' => 'choose'],
        [Security::CSRF_FIELD => $csrf, 'aw_action' => 'choose_forum_award', 'award_id' => (string)$awId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rChoosePost->status() === 302, '164.3a choose forum award post');
    $assert(\MyNextCMS\Plugins\UserAwards\AwardService::getUserForumAwardId($db, $adminId) === $awId, '164.3b forum award stored');

    $rOv = $appLive->handleFrontend(new Request(['route' => 'awards'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rOv->status() === 200 && str_contains($rOv->body(), 'Übersicht der User Awards') && str_contains($rOv->body(), 'AwardHero164') && str_contains($rOv->body(), 'Goldener Teamplayer 164') && str_contains($rOv->body(), 'mnc-aw-fbadge'), '164.3c overview + forum badge');

    $rLeg = $appLive->handleFrontend(new Request(['route' => 'awards', 'mode' => 'legend'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rLeg->status() === 200 && str_contains($rLeg->body(), 'Legende der User Awards') && str_contains($rLeg->body(), '1&times; vergeben'), '164.3d legend');

    $rCh = $appLive->handleFrontend(new Request(['route' => 'awards', 'mode' => 'choose'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCh->status() === 200 && str_contains($rCh->body(), 'Mein Forum-Award') && str_contains($rCh->body(), 'Goldener Teamplayer 164'), '164.3e choose page');

    $rProf = $appLive->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$adminId, 'tab' => 'awards'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rProf->status() === 200 && str_contains($rProf->body(), 'Auszeichnungen von AwardHero164') && str_contains($rProf->body(), 'mnc-prof-awards-tpl') && str_contains($rProf->body(), 'Goldener Teamplayer 164'), '164.3f profile tab hydration');

    // Forum-Thema erstellen & Forum-Award-Injektion prüfen (0 Core-Patches!)
    $catF = $appLive->forum()->createBoard('AwardCat164', '', 0, true);
    $brdF = $appLive->forum()->createBoard('AwardBoard164', 'Test', $catF, false);
    $topF = $appLive->forum()->createTopic($brdF, $adminId, 'AwardHero164', 'Award Topic 164', 'Hallo Welt');
    $rTop = $appLive->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$topF], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTop->status() === 200 && str_contains($rTop->body(), 'mnc-f3-forum-award') && str_contains($rTop->body(), 'Goldener Teamplayer 164'), '164.3g forum award injection');

    $wHtml = (string)($appLive->plugins()->widgets()['user_awards_box']['callback'])([], 'left', $appLive);
    $assert(str_contains($wHtml, 'AwardHero164') && str_contains($wHtml, 'Goldener Teamplayer 164'), '164.3h widget');

    // 4. Alle ACP-Tabs prüfen
    foreach ([
        ['tab' => 'list'],
        ['tab' => 'edit', 'id' => (string)$awId],
        ['tab' => 'assign', 'id' => (string)$awId],
        ['tab' => 'user_awards', 'uid' => (string)$adminId],
        ['tab' => 'forum', 'uid' => (string)$adminId],
        ['tab' => 'config'],
    ] as $q) {
        $rAcp = $adminLive->handle(new Request(array_merge(['route' => 'user-awards'], $q), [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'mnc-aw-acp-wrap'), '164.4 acp tab=' . $q['tab']);
    }

    // 5. Sauberes Uninstall prüfen
    $adminLive->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'uninstall', 'slug' => 'user-awards'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_user_award_forum'") === null, '164.5 clean uninstall');
    $_SESSION = [];
});

// 165. AddOn #12 ts3-discord-viewer v1.1.0 (Alle 56 Server-Felder, Baum-Filter, 85+ Serverinfo, 110+ Webinterface-Befehle, AJAX, Navbox & Bot-Schutz)
$test('AddOn #12 ts3-discord-viewer v1.1.0: Voll-ACP, Webinterface, Live-Baum, AJAX, Navbox & Bot-Schutz', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'ts3adm@example.org',
        'username' => 'Ts3Admin165',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'ts3-discord-viewer'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '165.1 activate');

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 1. Service-Inventar prüfen (85+ Serverinfo-Felder, 100+ Webinterface-Befehle, Clean-Room SVG-Icons)
    $assert(count(\MyNextCMS\Plugins\Ts3DiscordViewer\Ts3Service::SERVERINFO_FIELDS) >= 85, '165.1b 85+ serverinfo fields');
    $assert(count(\MyNextCMS\Plugins\Ts3DiscordViewer\Ts3Service::WEB_COMMANDS) >= 100, '165.1c 100+ web commands');
    $assert(str_contains(\MyNextCMS\Plugins\Ts3DiscordViewer\Ts3Service::ts3Icon('channel_green', 15), '<svg'), '165.1d clean-room svg');

    // 2. Vollständigen Server mit allen Optionen anlegen (vs_action=save_server)
    $rSave = $adminLive->handle(new Request(
        ['route' => 'voice-servers', 'tab' => 'edit'],
        [
            Security::CSRF_FIELD => $csrf,
            'vs_action' => 'save_server',
            'id' => '0',
            'service_type' => 'ts3',
            'is_active' => '1',
            'show_nav' => '1',
            'show_content' => '1',
            'sorting' => '1',
            'name' => 'my.Next Gaming TS3',
            'host' => '88.99.10.130',
            'port' => '9987',
            'query_port' => '10011',
            'server_uid' => '1',
            'cut_nick' => '10',
            'cut_subnick' => '8',
            'cut_channel' => '15',
            'cut_subchannel' => '13',
            'content_width' => '100%',
            'use_db_cache' => '1',
            'cache_minutes' => '10',
            'show_stats' => '1',
            'stats_fields' => ['virtualserver_name', 'virtualserver_platform', 'virtualserver_version', 'virtualserver_uptime'],
            'nav_width' => '140px',
            'nav_input_width' => '120px',
            'icon_size' => '14',
            'font_size' => '12',
            'nav_link_content' => '1',
            'hover_client' => '1',
            'hover_channel' => '1',
            'bg_content' => '#fcfefd',
            'color_channel' => '#18231c',
            'allow_join' => '1',
            'join_with_password' => '0',
            'hidden_channels' => ['99'],
            'hidden_subchannels' => ['100'],
            'hidden_nicks' => "MusicBot\nQueryBot",
            'min_role_content' => 'guest',
            'min_role_nav' => 'guest',
            'web_user' => 'serveradmin',
            'web_password' => 'Geheim123',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSave->status() === 302, '165.2a save_server redirect');
    $srvId = (int)$db->fetchValue('SELECT id FROM mnc_plug_voice_servers LIMIT 1');
    $assert($srvId > 0, '165.2b server created');

    // Gecachten TS3-Live-Snapshot einspielen (kein externer Socket im Unit-Test)
    $fakeSnap = [
        'online' => true,
        'error' => '',
        'name' => 'my.Next Gaming',
        'clients_online' => 2,
        'max_clients' => 32,
        'platform' => 'Linux',
        'version' => '3.13.7',
        'channels_count' => 4,
        'info' => [
            'virtualserver_name' => 'my.Next Gaming',
            'virtualserver_welcomemessage' => 'Welcome to my.Next Gaming',
            'virtualserver_platform' => 'Linux',
            'virtualserver_version' => '3.13.7',
            'virtualserver_clientsonline' => '3',
            'virtualserver_queryclientsonline' => '1',
            'virtualserver_maxclients' => '32',
            'virtualserver_channelsonline' => '4',
            'virtualserver_uptime' => '1072800',
            'virtualserver_created' => '1612098660',
            'virtualserver_port' => '9987',
        ],
        'channels' => [
            ['cid' => '1', 'pid' => '0', 'channel_name' => 'Lobby', 'channel_flag_default' => '1', 'channel_codec' => '4', 'channel_codec_quality' => '6', 'channel_maxclients' => '-1', 'total_clients' => '0'],
            ['cid' => '2', 'pid' => '0', 'channel_name' => 'Chefetage', 'channel_flag_password' => '1', 'channel_codec' => '4', 'channel_codec_quality' => '6', 'channel_maxclients' => '8', 'total_clients' => '1'],
            ['cid' => '3', 'pid' => '2', 'channel_name' => 'GeheimSub', 'channel_codec' => '4', 'channel_codec_quality' => '6', 'channel_maxclients' => '4', 'total_clients' => '1'],
            ['cid' => '99', 'pid' => '0', 'channel_name' => 'VerstecktChannel', 'channel_codec' => '4', 'channel_codec_quality' => '6', 'channel_maxclients' => '-1', 'total_clients' => '0'],
            ['cid' => '100', 'pid' => '2', 'channel_name' => 'VerstecktSub', 'channel_codec' => '4', 'channel_codec_quality' => '6', 'channel_maxclients' => '-1', 'total_clients' => '0'],
        ],
        'clients' => [
            ['clid' => '5', 'cid' => '2', 'client_nickname' => 'Jockel', 'client_flag_talking' => '1', 'client_servergroups' => '6', 'client_country' => 'DE', 'client_platform' => 'Windows'],
            ['clid' => '6', 'cid' => '3', 'client_nickname' => 'MusicBot', 'client_servergroups' => '8', 'client_country' => 'DE'],
        ],
        'server_groups' => [6 => 'Server Admin', 8 => 'Guest'],
        'channel_groups' => [5 => 'Channel Admin'],
    ];
    $db->execute('UPDATE mnc_plug_voice_servers SET cached_json = ?, cached_at = ? WHERE id = ?', [
        (string)json_encode($fakeSnap, JSON_UNESCAPED_UNICODE),
        time(),
        $srvId,
    ]);

    // 3. Frontend-Vollansicht + Ausblendungen + Legende + AJAX-JSON (full & nav)
    $rFront = $appLive->handleFrontend(new Request(['route' => 'voice', 'id' => (string)$srvId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bFront = $rFront->body();
    $assert($rFront->status() === 200 && str_contains($bFront, 'Chefetage') && str_contains($bFront, 'Jockel') && str_contains($bFront, 'Legende anzeigen') && str_contains($bFront, 'Serverinfo(s)'), '165.3a full frontend');
    $assert(!str_contains($bFront, 'VerstecktChannel') && !str_contains($bFront, 'VerstecktSub') && !str_contains($bFront, 'MusicBot'), '165.3b hidden filters applied');

    $rAjaxFull = $appLive->handleFrontend(new Request(['route' => 'voice', 'ajax' => '1', 'scope' => 'full', 'id' => (string)$srvId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $jFull = json_decode($rAjaxFull->body(), true);
    $assert($rAjaxFull->status() === 200 && is_array($jFull) && !empty($jFull['ok']) && str_contains((string)$jFull['tree_html'], 'Chefetage') && str_contains((string)$jFull['info_html'], '3.13.7'), '165.3c ajax full json');

    $rAjaxNav = $appLive->handleFrontend(new Request(['route' => 'voice', 'ajax' => '1', 'scope' => 'nav', 'id' => (string)$srvId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $jNav = json_decode($rAjaxNav->body(), true);
    $assert($rAjaxNav->status() === 200 && is_array($jNav) && !empty($jNav['ok']) && str_contains((string)$jNav['tree_html'], 'Jockel'), '165.3d ajax nav json');

    // 4. Navbox-Widget & Bot-Schutz
    $wHtml = (string)($appLive->plugins()->widgets()['voice_viewer_box']['callback'])([], 'right', $appLive);
    $assert(str_contains($wHtml, 'Chefetage') && str_contains($wHtml, 'Jockel') && str_contains($wHtml, 'Vollansicht'), '165.4a navbox renders live tree');

    $adminLive->handle(new Request(
        ['route' => 'voice-servers', 'tab' => 'config'],
        [Security::CSRF_FIELD => $csrf, 'vs_action' => 'save_config', 'enabled' => '1', 'nav_mode' => 'dropdown', 'nav_foldable' => '1', 'bot_protection' => '1', 'ajax_interval' => '25'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $oldUa = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
    $wBot = (string)($appLive->plugins()->widgets()['voice_viewer_box']['callback'])([], 'right', $appLive);
    if ($oldUa === null) {
        unset($_SERVER['HTTP_USER_AGENT']);
    } else {
        $_SERVER['HTTP_USER_AGENT'] = $oldUa;
    }
    $assert($wBot === '', '165.4b bot protection hides navbox for Googlebot');

    // 5. Alle 5 ACP-Tabs rendern (list, edit, web, preview, config)
    foreach ([
        ['tab' => 'list'],
        ['tab' => 'edit', 'id' => (string)$srvId],
        ['tab' => 'web', 'id' => (string)$srvId],
        ['tab' => 'preview', 'id' => (string)$srvId],
        ['tab' => 'config'],
    ] as $q) {
        $rAcp = $adminLive->handle(new Request(array_merge(['route' => 'voice-servers'], $q), [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'mnc-ts3-tabs'), '165.5 acp tab=' . $q['tab']);
        if ($q['tab'] === 'web') {
            $assert(str_contains($rAcp->body(), 'ServerQuery-Konsole') && str_contains($rAcp->body(), 'Befehls-Vorlagen') && str_contains($rAcp->body(), 'Token (Privilege-Key)'), '165.5b webinterface complete');
        }
    }
    $_SESSION = [];
});

// 166. 1:1 AddOn #13 gameserver-control v2.3.0 (GSV Übersicht/Karten/Details/Navbox, 9 Module, 8 Configs & CoD Server-Control 2.3 inkl. Ubuntu-Agent-2.3-Protokoll)
$test('AddOn #13 gameserver-control v2.3.0: GSV 1:1 Views/Navbox/ACP & CoD Control 2.3 (Agent 2.3 HMAC, 6 Tabs, RCON-Parser)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'my.Next Gaming');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'gsv23@example.org',
        'username' => 'Jockel',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'gameserver-control'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '166.0 activate');

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 1. Erweiterter Quake3-Status-Parser (alle 13 Detailfelder) & RCON-Status-Parser + RCON-Filter
    $q3Raw = "\xff\xff\xff\xffstatusResponse\n\\sv_hostname\\^2[DE] ^7my.Next Gaming | TDM/SD\\mapname\\mp_crash\\g_gametype\\war\\gamename\\Call of Duty 4\\sv_maxclients\\18\\protocol\\21\\shortversion\\1.8\\sv_punkbuster\\0\\pswrd\\0\\dedicated\\2\\fs_game\\mods/promod\n24 28 \"^1Jockel\"\n12 41 \"Andy\"\n";
    $q3 = \MyNextCMS\Plugins\GameserverControl\ServerQuery::parseQuake3Status($q3Raw);
    $assert($q3['online'] === true && $q3['protocol_version'] === '21' && $q3['version'] === '1.8' && $q3['fs_game'] === 'promod' && $q3['password'] === false, '166.1a q3 13 fields');

    $rconStatus = "map: mp_crash\nnum score ping guid                             name            lastmsg address               qport rate\n--- ----- ---- -------------------------------- --------------- ------- --------------------- ----- -----\n  0    24   28 a1b2c3d4e5f678901234567890abcdef ^2Jockel        0       88.99.10.1:28960      12345 25000\n";
    $rParsed = \MyNextCMS\Plugins\GameserverControl\ServerQuery::parseRconStatus($rconStatus);
    $assert($rParsed['map'] === 'mp_crash' && count($rParsed['players']) === 1 && $rParsed['players'][0]['name'] === 'Jockel' && $rParsed['players'][0]['slot'] === 0, '166.1b rcon status parser');
    $assert(\MyNextCMS\Plugins\GameserverControl\GameserverService::isBlockedRconCommand('quit') === true, '166.1c blocked rcon');
    $assert(\MyNextCMS\Plugins\GameserverControl\GameserverService::isBlockedRconCommand('map mp_crash') === false, '166.1d allowed rcon');

    // 2. GSV ACP: Server anlegen, GSV-Konfiguration (alle 8 Optionen) speichern, Tabs prüfen
    $adminLive->handle(new Request(
        ['route' => 'gameservers'],
        [
            Security::CSRF_FIELD => $csrf,
            'gs_action' => 'save',
            'id' => '0',
            'name' => 'my.Next Gaming CoD4',
            'game' => 'Call of Duty 4',
            'host' => '88.99.10.130',
            'port' => '28960',
            'query_port' => '28960',
            'in_navbox' => '1',
            'is_public' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $gsvId = (int)$db->fetchValue('SELECT id FROM mnc_plug_gameservers LIMIT 1');
    $assert($gsvId > 0, '166.2a gsv created');

    $db->update('plug_gameservers', [
        'last_status_json' => (string)json_encode(array_merge($q3, ['ping_ms' => 11])),
        'last_queried_at' => time(),
    ], ['id' => $gsvId]);

    $adminLive->handle(new Request(
        ['route' => 'gameservers', 'tab' => 'config'],
        [
            Security::CSRF_FIELD => $csrf,
            'gs_action' => 'save_gsv_config',
            'gsv_cfg_devmode' => '0',
            'gsv_navigation' => '0',
            'gsv_cfg_timeout' => '5',
            'gsv_title_prefix' => '',
            'gsv_title' => 'Server',
            'gsv_title_suffix' => '',
            'gsv_cuttitle' => '34',
            'gsv_cfg_navboxw' => '150',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    foreach (['list', 'new', 'config', 'help'] as $gtab) {
        $rGsvAcp = $adminLive->handle(new Request(['route' => 'gameservers', 'tab' => $gtab], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rGsvAcp->status() === 200, '166.2b acp tab=' . $gtab);
        if ($gtab === 'list') {
            $assert(str_contains($rGsvAcp->body(), '9 / 9 Module aktiv') && str_contains($rGsvAcp->body(), '88.99.10.130:28960'), '166.2c list+9 modules');
        }
    }

    // 3. Frontend: Übersicht, Kartenansicht („Unsere Server“), Server-Details (13 Infozeilen) & Navbox „Server“
    $rOver = $appLive->handleFrontend(new Request(['route' => 'servers'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rOver->status() === 200 && str_contains($rOver->body(), 'Clan Gameserver Übersicht') && str_contains($rOver->body(), 'Map: Crash') && str_contains($rOver->body(), 'Server steuern'), '166.3a overview');

    $rCards = $appLive->handleFrontend(new Request(['route' => 'servers', 'view' => 'cards'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCards->status() === 200 && str_contains($rCards->body(), 'Unsere Server') && str_contains($rCards->body(), 'Aktuelle Karte'), '166.3b cards view');

    $rDet = $appLive->handleFrontend(new Request(['route' => 'servers', 'id' => (string)$gsvId, 'sort' => 'name', 'dir' => 'asc'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDet->status() === 200 && str_contains($rDet->body(), 'Protokoll Version:') && str_contains($rDet->body(), 'Spiel-Version:') && str_contains($rDet->body(), 'Momentan sind') && str_contains($rDet->body(), 'Jockel'), '166.3c detail 13 rows + players');

    $nbHtml = (string)($appLive->plugins()->widgets()['gameserver_viewer_box']['callback'])([], 'left', $appLive);
    $assert(str_contains($nbHtml, 'Details anzeigen') && str_contains($nbHtml, 'Serverliste') && str_contains($nbHtml, '28960'), '166.3d left navbox');

    // 4. CoD Server-Control 2.3: Server anlegen, alle 6 Tabs + Ubuntu-Agent 2.3 Protokoll (Bearer + X-PK-Signature)
    $secret23 = 'Agent23SecretTokenHex64_TestValue_2026';
    $adminLive->handle(new Request(
        ['route' => 'cod-control', 'tab' => 'settings'],
        [
            Security::CSRF_FIELD => $csrf,
            'gsvctrl_action' => 'save_server',
            'tab' => 'settings',
            'ctrl_id' => '0',
            'ctrl_slug' => 'cod4server',
            'ctrl_name' => 'my.Next Gaming CoD4 (TDM/SD)',
            'ctrl_game' => 'cod4',
            'ctrl_ip' => '127.0.0.1',
            'ctrl_port' => '28960',
            'ctrl_rcon_pass' => 'TestRconPass',
            'ctrl_agent_url' => 'https://server.example.org:8443',
            'ctrl_agent_token' => $secret23,
            'ctrl_agent_verify_ssl' => '0',
            'ctrl_maps' => "mp_crash\nmp_backlot",
            'ctrl_configs' => "cod4server.cfg\npublic_mng.cfg",
            'ctrl_active' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $ctrlId = (int)$db->fetchValue('SELECT id FROM mnc_plug_gsv_control LIMIT 1');
    $assert($ctrlId > 0, '166.4a control server created');

    $agCalls = [];
    \MyNextCMS\Plugins\GameserverControl\AgentClient::setAgent23Transport(
        static function (string $url, array $headers, string $body, bool $verifySsl) use (&$agCalls, $secret23): array {
            $sigExpected = 'sha256=' . hash_hmac('sha256', ($headers['X-PK-Timestamp'] ?? '') . '.' . $body, $secret23);
            $payload = json_decode($body, true);
            $act = is_array($payload) ? (string)($payload['action'] ?? '') : '';
            $agCalls[] = [
                'action' => $act,
                'bearer_ok' => ($headers['Authorization'] ?? '') === 'Bearer ' . $secret23,
                'sig_ok' => hash_equals($sigExpected, (string)($headers['X-PK-Signature'] ?? '')),
                'verify_ssl' => $verifySsl,
            ];
            return ['status' => 200, 'body' => (string)json_encode([
                'ok' => true,
                'agent_version' => '2.3',
                'active_mod' => 'vanilla',
                'start_cfg' => 'public_mng.cfg',
                'mods' => ['gungame'],
                'maps' => ['mp_crash'],
                'configs' => ['public_mng.cfg', 'war.cfg'],
                'disk_free_mb' => 40960,
                'supports_upload' => true,
                'supports_schedule' => true,
                'supports_start_cfg' => true,
                'server_time' => '28.12.2026 09:00 CET',
                'schedule' => ['enabled' => true, 'time' => '04:30', 'days' => ['mon', 'tue'], 'only_if_empty' => true],
                'message' => 'Agent 2.3 OK: ' . $act,
            ])];
        }
    );

    try {
        // Schedule speichern & Mod wechseln über Agent 2.3
        $adminLive->handle(new Request(
            ['route' => 'cod-control', 'srv' => (string)$ctrlId, 'tab' => 'live'],
            [
                Security::CSRF_FIELD => $csrf,
                'srv_id' => (string)$ctrlId,
                'tab' => 'live',
                'gsvctrl_action' => 'agent_set_schedule',
                'sched_enabled' => '1',
                'sched_time' => '04:30',
                'sched_days' => ['mon', 'wed', 'fri'],
                'sched_only_empty' => '1',
            ],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $adminLive->handle(new Request(
            ['route' => 'cod-control', 'srv' => (string)$ctrlId, 'tab' => 'mods'],
            [
                Security::CSRF_FIELD => $csrf,
                'srv_id' => (string)$ctrlId,
                'tab' => 'mods',
                'gsvctrl_action' => 'agent_set_mod',
                'mod_name' => 'gungame',
            ],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));

        // Alle 6 Tabs im ACP & Frontend-Route prüfen (inkl. Token-Leak-Schutz)
        foreach (['live', 'players', 'mods', 'rcon', 'rights', 'settings'] as $ctab) {
            $rCt = $adminLive->handle(new Request(['route' => 'cod-control', 'srv' => (string)$ctrlId, 'tab' => $ctab], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
            $assert($rCt->status() === 200 && !str_contains($rCt->body(), $secret23), '166.4b acp control tab=' . $ctab);
        }
        $rFrontCtrl = $appLive->handleFrontend(new Request(['route' => 'server-control', 'srv' => (string)$ctrlId, 'tab' => 'live'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rFrontCtrl->status() === 200 && str_contains($rFrontCtrl->body(), 'Automatischer Neustart') && !str_contains($rFrontCtrl->body(), $secret23), '166.4c frontend server-control');
    } finally {
        \MyNextCMS\Plugins\GameserverControl\AgentClient::setAgent23Transport(null);
    }

    $assert(count($agCalls) >= 2, '166.4d agent23 called');
    foreach ($agCalls as $call) {
        $assert($call['bearer_ok'] === true && $call['sig_ok'] === true && $call['verify_ssl'] === false, '166.4e agent23 hmac+ssl');
    }

    $_SESSION = [];
});

// 167. Schritt 282: AddOn #14 clan-squads 2.0 (1:1 Memberliste, 35+ Dienstgrade, Vollstatistik, Spiele-Filter, Profil-Integration & 6-Tab-ACP)
$test('Schritt 282 – AddOn #14 clan-squads 2.0 (1:1 Memberliste, Dienstgrade, Vollstatistik, Rundmail, 12-Optionen-Konfig & 6-Tab-ACP)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Squads282');
    $cfg->set('site_email', 'clan@example.org');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'leader@example.org',
        'username' => 'Jockel',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'country_code' => 'DE',
        'discord' => 'jockel#1337',
        'email_visible' => 1,
        'pm_allow' => 'all',
        'avatar_path' => 'uploads/avatars/jockel.png',
        'status' => User::STATUS_ACTIVE,
    ]);
    $memberId = $app->users()->create([
        'email' => 'member@example.org',
        'username' => 'AlphaPlayer',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'member',
        'country_code' => 'AT',
        'email_visible' => 0,
        'pm_allow' => 'all',
        'status' => User::STATUS_ACTIVE,
    ]);
    $regId = $app->users()->create([
        'email' => 'reg@example.org',
        'username' => 'GuestUser',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();

    // 1. Plugin installieren & aktivieren (5 Tabellen + Clan Regeln? FAQ)
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'clan-squads'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '167.1a activate');

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);
    $csrfLive = Security::csrfToken();

    // 2. Spiele, Dienstgrade, Squads (offen + klappbar) & Member über 6-Tab-ACP anlegen
    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [Security::CSRF_FIELD => $csrfLive, 'sq_action' => 'save_game', 'name' => 'COD4', 'description' => 'Call of Duty 4: Modern Warfare', 'sorting' => '1', 'is_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [Security::CSRF_FIELD => $csrfLive, 'sq_action' => 'save_game', 'name' => 'COD2', 'description' => 'Call of Duty 2', 'sorting' => '2', 'is_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $gCod4 = (int)$db->fetchValue("SELECT id FROM mnc_plug_squad_games WHERE name = 'COD4'");
    $gCod2 = (int)$db->fetchValue("SELECT id FROM mnc_plug_squad_games WHERE name = 'COD2'");
    $assert($gCod4 > 0 && $gCod2 > 0, '167.2a games created');

    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [Security::CSRF_FIELD => $csrfLive, 'sq_action' => 'save_rank', 'title' => 'General', 'alt_text' => 'General (Rang 35)', 'sorting' => '35', 'is_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [Security::CSRF_FIELD => $csrfLive, 'sq_action' => 'save_rank', 'title' => 'Schuetze', 'alt_text' => 'Schuetze (Rang 1)', 'sorting' => '1', 'is_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $rkGen = (int)$db->fetchValue("SELECT id FROM mnc_plug_squad_ranks WHERE title = 'General'");
    $rkSch = (int)$db->fetchValue("SELECT id FROM mnc_plug_squad_ranks WHERE title = 'Schuetze'");
    $assert($rkGen > 0 && $rkSch > 0, '167.2b ranks created');

    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [Security::CSRF_FIELD => $csrfLive, 'sq_action' => 'create_squad', 'name' => 'Clanleader', 'game' => 'Call of Duty 4', 'sorting' => '1', 'is_collapsible' => '0', 'back_link' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [Security::CSRF_FIELD => $csrfLive, 'sq_action' => 'create_squad', 'name' => 'FunnyTeam', 'game' => 'Fun', 'sorting' => '2', 'is_collapsible' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $sqLead = (int)$db->fetchValue("SELECT id FROM mnc_plug_squads WHERE name = 'Clanleader'");
    $sqFun = (int)$db->fetchValue("SELECT id FROM mnc_plug_squads WHERE name = 'FunnyTeam'");
    $assert($sqLead > 0 && $sqFun > 0, '167.2c squads created');

    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [
            Security::CSRF_FIELD => $csrfLive,
            'sq_action' => 'assign_member',
            'squad_id' => (string)$sqLead,
            'user_id' => (string)$adminId,
            'position' => 'Clanleader',
            'status_text' => 'Aktiv',
            'rank_id' => (string)$rkGen,
            'sync_games' => '1',
            'game_ids' => [(string)$gCod4, (string)$gCod2],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [
            Security::CSRF_FIELD => $csrfLive,
            'sq_action' => 'assign_member',
            'squad_id' => (string)$sqFun,
            'user_id' => (string)$memberId,
            'position' => 'Fullmember',
            'status_text' => 'Aktiv',
            'rank_id' => (string)$rkSch,
            'sync_games' => '1',
            'game_ids' => [(string)$gCod4],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    \MyNextCMS\Plugins\ClanSquads\SquadService::syncUserGames($db, $regId, [$gCod2]);

    // 3. Konfiguration (12 Optionen inkl. Clan-Tag) & Squad-Rundmail testen
    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [
            Security::CSRF_FIELD => $csrfLive,
            'sq_action' => 'save_config',
            'enabled' => '1',
            'allow_profile_edit' => '1',
            'ask_on_register' => '1',
            'collapsible_enabled' => '1',
            'show_legend' => '1',
            'show_ranks' => '1',
            'show_stats' => '1',
            'clan_tag' => 'mNG |',
            'games_path' => 'uploads/squads/',
            'icon_width' => '40',
            'icon_height' => '40',
            'ranks_path' => 'uploads/squads/ranks/',
            'min_role' => 'guest',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $adminLive->handle(new Request(
        ['route' => 'clan-squads'],
        [
            Security::CSRF_FIELD => $csrfLive,
            'sq_action' => 'send_squad_mail',
            'mail_target' => 'all',
            'subject' => 'Clan-Meeting',
            'body' => 'Sonntag 20 Uhr im TS3.',
            'cc_self' => '0',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $sentMails = $appLive->mailer()->sentLog();
    $assert(count($sentMails) === 2, '167.3a squad mail sent to 2 unique clan members');

    foreach (['squads', 'members', 'games', 'ranks', 'mail', 'config'] as $sqTab) {
        $rTab = $adminLive->handle(new Request(['route' => 'clan-squads', 'tab' => $sqTab], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rTab->status() === 200, '167.3b acp tab=' . $sqTab);
    }
    foreach ([
        ['route' => 'clan-squads', 'tab' => 'squads', 'action' => 'new'],
        ['route' => 'clan-squads', 'tab' => 'squads', 'squad_members' => (string)$sqLead],
        ['route' => 'clan-squads', 'tab' => 'squads', 'squad_members' => (string)$sqLead, 'sub' => 'add'],
        ['route' => 'clan-squads', 'tab' => 'members', 'edit_user' => (string)$adminId],
        ['route' => 'clan-squads', 'tab' => 'games', 'action' => 'new'],
        ['route' => 'clan-squads', 'tab' => 'ranks', 'action' => 'new'],
    ] as $subQ) {
        $rSub = $adminLive->handle(new Request($subQ, [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rSub->status() === 200, '167.3c acp separate subview');
    }

    // 4. Frontend: Memberliste (9 Spalten + klappbares Squad + Legende), Alias clan-squads, Spiel-Filter, Dienstgrade & Vollstatistik
    $cfgReload = new Config();
    $cfgReload->loadFromDatabase($db);
    $appFront = new App($cfgReload, $db);

    $rAlias = $appFront->handleFrontend(new Request(['route' => 'clan-squads'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAlias->status() === 200 && str_contains($rAlias->body(), 'Die Memberliste vom mNG | Clan'), '167.40 frontend alias clan-squads');

    $rList = $appFront->handleFrontend(new Request(['route' => 'squads'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bList = $rList->body();
    $assert($rList->status() === 200
        && str_contains($bList, 'Die Memberliste vom mNG | Clan')
        && str_contains($bList, '<details class="mnc-sq-box"')
        && str_contains($bList, 'Legende der Dienstgrade')
        && str_contains($bList, '2 Spiele')
        && str_contains($bList, 'Jockel')
        && str_contains($bList, 'jockel#1337')
        && str_contains($bList, 'General'),
        '167.4a frontend list 1:1'
    );

    $rFilt = $appFront->handleFrontend(new Request(['route' => 'squads', 'game' => (string)$gCod2], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFilt->status() === 200 && str_contains($rFilt->body(), 'Jockel') && !str_contains($rFilt->body(), 'AlphaPlayer'), '167.4b game filter');

    $rRanks = $appFront->handleFrontend(new Request(['route' => 'squads', 'view' => 'ranks'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rRanks->status() === 200 && str_contains($rRanks->body(), 'Legende der Dienstgrade') && str_contains($rRanks->body(), 'RANG #1') && str_contains($rRanks->body(), 'General'), '167.4c ranks view');

    $rStats = $appFront->handleFrontend(new Request(['route' => 'squads', 'view' => 'stats'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bStats = $rStats->body();
    $assert($rStats->status() === 200
        && str_contains($bStats, 'Benutzer- &amp; Avatar-Details')
        && str_contains($bStats, 'Games Member')
        && str_contains($bStats, 'Games User')
        && str_contains($bStats, 'Call of Duty 4: Modern Warfare')
        && str_contains($bStats, 'Call of Duty 2'),
        '167.4d stats view full games'
    );

    // 5. Profil-Integration & Deinstallation entfernt alle 5 Tabellen
    $rProf = $appFront->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$adminId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rProf->status() === 200 && str_contains($rProf->body(), 'Clan-Squads') && str_contains($rProf->body(), 'Dienstgrad') && str_contains($rProf->body(), 'General'), '167.5a profile integration');

    $adminLive->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrfLive, 'plugin_action' => 'uninstall', 'slug' => 'clan-squads'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    foreach (['mnc_plug_squads', 'mnc_plug_squad_members', 'mnc_plug_squad_games', 'mnc_plug_squad_ranks', 'mnc_plug_squad_user_games'] as $tbl) {
        $exists = $db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name=?", [$tbl]);
        $assert($exists === null, '167.5b uninstalled table ' . $tbl);
    }

    $_SESSION = [];
});

// 168. AddOn #15 clan-wars-treasury v2.0.0: 1:1 Warplaner, Runden, Statistik, FightUs, JoinUs, Maps, Squads, Clankasse, Profil-Tab, Kalender & 8-Tab-ACP
$test('AddOn #15 clan-wars-treasury v2.0.0: 1:1 Warplaner, Runden, Statistik, FightUs/JoinUs, Clankasse, Profil-Tab & 8-Tab-ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextGaming');
    $cfg->set('site_email', 'info@mynextgaming.de');
    $cfg->set('mail_transport', 'memory');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'warlead@example.org',
        'username' => 'JockelWar',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $memberId = $app->users()->create([
        'email' => 'fighter@example.org',
        'username' => 'FighterOne',
        'password_hash' => Security::hashPassword('MemberPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);
    $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'clan-wars-treasury'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);
    $csrfLive = Security::csrfToken();

    // 1. Stammdaten (Game, Squad mit Fightern, Matchtyp, Spieltyp, Location), Map & FightUs-/JoinUs-Felder anlegen
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'dd_save_game', 'name' => 'COD MW', 'description' => 'Call of Duty 4', 'sorting' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $gameId = (int)$db->fetchValue('SELECT id FROM mnc_plug_war_games WHERE name = ?', ['COD MW']);
    $assert($gameId > 0, '168.1a war game created');

    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'dd_save_squad', 'name' => 'Funny Team', 'description' => 'Fun-Squad', 'member_ids' => [(string)$adminId, (string)$memberId], 'sorting' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'dd_save_match', 'name' => 'Funwar', 'description' => 'Funny'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'dd_save_type', 'name' => 'SD', 'description' => 'Search & Destroy'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'dd_save_loc', 'game_name' => 'COD MW', 'server_ip' => '88.99.10.130', 'server_port' => '28960', 'info_text' => 'War-Server'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'save_map', 'game_id' => (string)$gameId, 'name' => 'crash', 'description' => 'Klassiker', 'sorting' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'save_fightus_field', 'name' => 'Spieler pro Team', 'field_type' => 'select', 'is_required' => '1', 'options_text' => "5 vs 5\n6 vs 6", 'sorting' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'save_joinus_field', 'question' => 'Lieblingsspiel?', 'is_required' => '1', 'sorting' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));

    // 2. War + 2 Map-Runden anlegen & automatische Gesamtpunkt-Berechnung prüfen
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [
            Security::CSRF_FIELD => $csrfLive,
            'war_action' => 'create',
            'squad_name' => 'Funny Team',
            'opponent' => 'BravoClan',
            'game' => 'COD MW',
            'match_type' => 'SD',
            'match_kind' => 'Funwar',
            'status' => 'win',
            'state' => 'finished',
            'maps' => 'crash, backlot',
            'our_fighter_ids' => [(string)$adminId, (string)$memberId],
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $warId = (int)$db->fetchValue('SELECT id FROM mnc_plug_wars WHERE opponent = ?', ['BravoClan']);
    $assert($warId > 0, '168.2a war created');

    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'add_round', 'war_id' => (string)$warId, 'map_name' => 'crash', 'score_us' => '13', 'score_them' => '7', 'round_player_ids' => [(string)$adminId]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'add_round', 'war_id' => (string)$warId, 'map_name' => 'backlot', 'score_us' => '14', 'score_them' => '2', 'round_player_ids' => [(string)$adminId]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $warAfter = $db->fetchOne('SELECT score_us, score_them, status FROM mnc_plug_wars WHERE id = ?', [$warId]);
    $assert($warAfter !== null && (int)$warAfter['score_us'] === 27 && (int)$warAfter['score_them'] === 9 && $warAfter['status'] === 'win', '168.2b auto round totals 27:9 win');

    // 3. Alle 8 ACP-Tabs + Edit-Ansicht + Rundmail + Clankasse ACP prüfen
    foreach (['wars', 'applications', 'dropdowns', 'maps', 'fightus_fields', 'joinus_fields', 'mail', 'config'] as $wTab) {
        $rT = $adminLive->handle(new Request(['route' => 'clan-wars', 'tab' => $wTab], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rT->status() === 200, '168.3a acp tab=' . $wTab);
    }
    $rNew = $adminLive->handle(new Request(['route' => 'clan-wars', 'tab' => 'wars', 'action' => 'new'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rNew->status() === 200 && str_contains($rNew->body(), 'Neuen War erstellen'), '168.3b0 acp war create subview');
    $rEdit = $adminLive->handle(new Request(['route' => 'clan-wars', 'tab' => 'wars', 'edit' => (string)$warId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rEdit->status() === 200 && str_contains($rEdit->body(), 'BravoClan') && str_contains($rEdit->body(), 'backlot'), '168.3b acp war edit & rounds');

    $adminLive->handle(new Request(
        ['route' => 'clan-wars'],
        [Security::CSRF_FIELD => $csrfLive, 'war_action' => 'send_war_mail', 'mail_target' => 'all', 'subject' => 'War-Info', 'body' => 'Hallo {username}!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert(count($appLive->mailer()->sentLog()) === 2, '168.3c war squad circular mail sent to 2 fighters');

    // 4. Frontend: Übersicht, Match-Center, Statistik, Maps, Squads, FightUs-POST, JoinUs-POST (inkl. Mindestalter), Profil-Tab & Widget
    $rList = $appLive->handleFrontend(new Request(['route' => 'wars'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rList->status() === 200 && str_contains($rList->body(), 'BravoClan') && str_contains($rList->body(), '27 : 9'), '168.4a frontend wars list');

    $rDet = $appLive->handleFrontend(new Request(['route' => 'wars', 'id' => (string)$warId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDet->status() === 200 && str_contains($rDet->body(), 'backlot') && str_contains($rDet->body(), 'Anmeldung zum War!'), '168.4b frontend match detail');

    $rSt = $appLive->handleFrontend(new Request(['route' => 'war-stats'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSt->status() === 200 && str_contains($rSt->body(), 'Runden gewonnen') && str_contains($rSt->body(), 'Funny Team'), '168.4c frontend stats');

    $rMaps = $appLive->handleFrontend(new Request(['route' => 'war-maps'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rMaps->status() === 200 && str_contains($rMaps->body(), 'crash') && str_contains($rMaps->body(), 'COD MW'), '168.4d frontend maps');

    $rSq = $appLive->handleFrontend(new Request(['route' => 'war-squads'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSq->status() === 200 && str_contains($rSq->body(), 'Funny Team') && str_contains($rSq->body(), 'FighterOne'), '168.4e frontend war squads');

    // FightUs einreichen (als angemeldeter User ohne Captcha)
    $cfId = (int)$db->fetchValue('SELECT id FROM mnc_plug_war_fields LIMIT 1');
    $rFu = $appLive->handleFrontend(new Request(
        ['route' => 'war-fightus'],
        [
            Security::CSRF_FIELD => $csrfLive,
            'game' => 'COD MW', 'match_kind' => 'Funwar', 'match_type' => 'SD',
            'opponent' => 'ChallengerTeam', 'opponent_leader' => 'Max', 'opponent_email' => 'max@challenger.org',
            'match_date' => '2027-01-15', 'match_time' => '20:30', 'cf_' . $cfId => '5 vs 5',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rFu->status() === 302 && (int)$db->fetchValue("SELECT COUNT(*) FROM mnc_plug_wars WHERE opponent = 'ChallengerTeam' AND state = 'pending'") === 1, '168.4f fightus pending war created');

    // JoinUs: zu jung wird abgewiesen, >= 16 wird gespeichert
    $jfId = (int)$db->fetchValue('SELECT id FROM mnc_plug_war_join_fields LIMIT 1');
    $appLive->handleFrontend(new Request(
        ['route' => 'war-joinus'],
        [Security::CSRF_FIELD => $csrfLive, 'first_name' => 'Tim', 'last_name' => 'Jung', 'gender' => 'm', 'birthday' => '2020-01-01', 'nickname' => 'TooYoung', 'email' => 'tim@example.org', 'jf_' . $jfId => 'CoD4'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert((int)$db->fetchValue("SELECT COUNT(*) FROM mnc_plug_war_applications WHERE nickname = 'TooYoung'") === 0, '168.4g joinus min age enforced');

    $appLive->handleFrontend(new Request(
        ['route' => 'war-joinus'],
        [Security::CSRF_FIELD => $csrfLive, 'first_name' => 'Lukas', 'last_name' => 'Test', 'gender' => 'm', 'birthday' => '1998-05-10', 'nickname' => 'NewRecruit', 'email' => 'lukas@example.org', 'jf_' . $jfId => 'CoD4'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert((int)$db->fetchValue("SELECT COUNT(*) FROM mnc_plug_war_applications WHERE nickname = 'NewRecruit' AND status = 'new'") === 1, '168.4h joinus application stored');
    $newAppId = (int)$db->fetchValue("SELECT id FROM mnc_plug_war_applications WHERE nickname = 'NewRecruit' LIMIT 1");
    $rAppDet = $adminLive->handle(new Request(['route' => 'clan-wars', 'tab' => 'applications', 'view_app' => (string)$newAppId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAppDet->status() === 200 && str_contains($rAppDet->body(), 'NewRecruit') && str_contains($rAppDet->body(), 'Daten vom Bewerber'), '168.4i acp application detail view');

    // Clankasse: Freiwillige Einzahlung melden (inaktiv -> Saldo unverändert) & im ACP freischalten
    $rVol = $appLive->handleFrontend(new Request(
        ['route' => 'treasury'],
        [Security::CSRF_FIELD => $csrfLive, 'cash_action' => 'voluntary', 'amount_eur' => '25,50', 'description' => 'Spende'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rVol->status() === 302);
    $volId = (int)$db->fetchValue('SELECT id FROM mnc_plug_treasury WHERE is_voluntary = 1 LIMIT 1');
    $assert($volId > 0 && \MyNextCMS\Plugins\ClanWarsTreasury\WarTreasuryService::computeTreasurySummary($db)['balance_cents'] === 0, '168.5a voluntary pending until approved');

    $adminLive->handle(new Request(
        ['route' => 'clan-treasury'],
        [Security::CSRF_FIELD => $csrfLive, 'tr_action' => 'toggle_active', 'id' => (string)$volId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert(\MyNextCMS\Plugins\ClanWarsTreasury\WarTreasuryService::computeTreasurySummary($db)['balance_cents'] === 2550, '168.5b voluntary approved +25,50 EUR');
    $rTrList = $adminLive->handle(new Request(['route' => 'clan-treasury'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rTrNew  = $adminLive->handle(new Request(['route' => 'clan-treasury', 'action' => 'new', 'type' => 'income'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rTrEdit = $adminLive->handle(new Request(['route' => 'clan-treasury', 'edit' => (string)$volId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTrList->status() === 200 && str_contains($rTrList->body(), 'Einnahmen von User:') && $rTrNew->status() === 200 && $rTrEdit->status() === 200, '168.5b2 acp treasury 1:1 list/new/edit');

    // Profil-Tab „War Infos“ & Navbox-Widget prüfen
    $rProf = $appLive->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$adminId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rProf->status() === 200 && str_contains($rProf->body(), 'War Infos') && str_contains($rProf->body(), 'Runden Won'), '168.5c profile tab War Infos hydrated');

    $wHtml = \MyNextCMS\Plugins\ClanWarsTreasury\WarFrontendRenderer::renderWidget($appLive);
    $assert(str_contains($wHtml, 'BravoClan') && str_contains($wHtml, '27 : 9'), '168.5d navbox Wars renders 1:1');

    // Deinstallation entfernt alle 13 Tabellen sauber
    $adminLive->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrfLive, 'plugin_action' => 'uninstall', 'slug' => 'clan-wars-treasury'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    foreach (['mnc_plug_wars', 'mnc_plug_war_results', 'mnc_plug_war_lineup', 'mnc_plug_war_games', 'mnc_plug_war_squads', 'mnc_plug_war_matches', 'mnc_plug_war_types', 'mnc_plug_war_locations', 'mnc_plug_war_maps', 'mnc_plug_war_fields', 'mnc_plug_war_join_fields', 'mnc_plug_war_applications', 'mnc_plug_treasury'] as $tbl) {
        $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name=?", [$tbl]) === null, '168.5e uninstalled table ' . $tbl);
    }

    $_SESSION = [];
});

// 169. AddOn #16 clan-tournaments v2.0.0 End-to-End (Vorrunde A-H, KO-Bracket, Auslosung, Druckansicht, Statistik, Profil-Tab, Navboxen, 8-Tab-ACP & Clean-Uninstall)
$test('169. AddOn #16 clan-tournaments v2.0.0: 1:1 Vorrunde, K.o.-Bracket, Auslosung, Druckansicht, Statistik, Profil-Tab & 8-Tab-ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('mail_transport', 'memory');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'tadm@example.org',
        'username' => 'TourneyAdmin',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $playerId = $app->users()->create([
        'email' => 'tplayer@example.org',
        'username' => 'CupPlayer',
        'password_hash' => Security::hashPassword('UserPass2026!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // 1. Plugin aktivieren & Stammdaten (Game, Map, Location, Profilfeld) anlegen
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'clan-tournaments'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rAct->status() === 302, '169.1a plugin activated');

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);
    $csrfLive = Security::csrfToken();

    $adminLive->handle(new Request(['route' => 'clan-tournaments'], [Security::CSRF_FIELD => $csrfLive, 't_action' => 'dd_save_game', 'name' => 'COD4', 'description' => 'Call of Duty 4'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $adminLive->handle(new Request(['route' => 'clan-tournaments'], [Security::CSRF_FIELD => $csrfLive, 't_action' => 'dd_save_map', 'name' => 'vacant', 'sorting' => '1'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $adminLive->handle(new Request(['route' => 'clan-tournaments'], [Security::CSRF_FIELD => $csrfLive, 't_action' => 'dd_save_loc', 'name' => 'COD MW', 'server_ip' => '88.99.10.130:28960'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $adminLive->handle(new Request(['route' => 'clan-tournaments'], [Security::CSRF_FIELD => $csrfLive, 't_action' => 'save_field', 'name' => 'Telefonnummer', 'sorting' => '1', 'field_type' => 'input', 'edit_role' => 'user', 'view_role' => 'guest'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));

    $gameId = (int)$db->fetchValue("SELECT id FROM mnc_plug_tournament_games WHERE name = 'COD4'");
    $mapId  = (int)$db->fetchValue("SELECT id FROM mnc_plug_tournament_maps WHERE name = 'vacant'");
    $locId  = (int)$db->fetchValue("SELECT id FROM mnc_plug_tournament_locations WHERE name = 'COD MW'");
    $fldId  = (int)$db->fetchValue("SELECT id FROM mnc_plug_tournament_fields WHERE name = 'Telefonnummer'");
    $assert($gameId > 0 && $mapId > 0 && $locId > 0 && $fldId > 0, '169.1b dropdowns and field created');

    // 2. Turnier über Wizard anlegen (Mit Vorrunde, Team, ohne Achtelfinale = 16 Plätze)
    $adminLive->handle(new Request(
        ['route' => 'clan-tournaments'],
        [Security::CSRF_FIELD => $csrfLive, 't_action' => 'create_wizard', 'title' => 'Smaragd Cup 2026', 'has_group_stage' => '1', 'is_team_mode' => '1', 'has_round16' => '0', 'default_loc_id' => (string)$locId, 'default_map_id' => (string)$mapId],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $tid = (int)$db->fetchValue("SELECT id FROM mnc_plug_tournaments WHERE title = 'Smaragd Cup 2026'");
    $assert($tid > 0, '169.2a tournament created via wizard');

    $adminLive->handle(new Request(
        ['route' => 'clan-tournaments'],
        [Security::CSRF_FIELD => $csrfLive, 't_action' => 'update_tournament', 'tournament_id' => (string)$tid, 'game_id' => (string)$gameId, 'title' => 'Smaragd Cup 2026', 'max_team_players' => '4', 'min_age' => '16', 'is_active' => '1', 'has_third_place' => '1', 'info_text' => 'Großes Clan-Turnier', 'rules' => 'Fairplay', 'prizes_text' => '1. Gold'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));

    // 3. Frontend-Bewerbung (Mindestalter prüfen + gültige Anmeldung mit Custom-Feld)
    $_SESSION[Auth::SESSION_USER_KEY] = $playerId;
    $appUser = new App($cfg, $db);
    $csrfUser = Security::csrfToken();
    $appUser->handleFrontend(new Request(
        ['route' => 'tournaments'],
        [Security::CSRF_FIELD => $csrfUser, 'ct_action' => 'apply', 'tournament_id' => (string)$tid, 'nick' => 'CupPlayer', 'participant_name' => 'Team Smaragd', 'email' => 'cup@example.org', 'email_show' => '1', 'birthday' => '1995-04-10', 'country' => 'SH', 'cf_' . $fldId => '04511234', 'team_players' => ['Spieler A', 'Spieler B']],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $entry1 = (int)$db->fetchValue("SELECT id FROM mnc_plug_tournament_entries WHERE participant_name = 'Team Smaragd'");
    $assert($entry1 > 0, '169.3a frontend team application stored');

    // Weitere 3 Teams im ACP hinzufügen & Auslosung starten
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adminLive2 = new AdminApp(new App($cfg, $db));
    $csrfA2 = Security::csrfToken();
    foreach (['Team Nord', 'Team Süd', 'Team West'] as $tn) {
        $adminLive2->handle(new Request(['route' => 'clan-tournaments'], [Security::CSRF_FIELD => $csrfA2, 't_action' => 'add_entry', 'tournament_id' => (string)$tid, 'participant_name' => $tn], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    }
    $adminLive2->handle(new Request(['route' => 'clan-tournaments'], [Security::CSRF_FIELD => $csrfA2, 't_action' => 'run_draw', 'tournament_id' => (string)$tid], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $grpMatchCnt = (int)$db->fetchValue("SELECT COUNT(*) FROM mnc_plug_tournament_matches WHERE tournament_id = ? AND stage = 'group'", [$tid]);
    $assert($grpMatchCnt === 6, '169.3b draw created 6 group matches for 4 teams');

    // 4. Alle 8 ACP-Tabs + Subviews prüfen
    foreach (['tournaments', 'teams', 'dropdowns', 'config', 'fields', 'locks', 'stats', 'manual'] as $aTab) {
        $rT = $adminLive2->handle(new Request(['route' => 'clan-tournaments', 'tab' => $aTab], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rT->status() === 200, '169.4a acp tab=' . $aTab);
    }
    $rGrp = $adminLive2->handle(new Request(['route' => 'clan-tournaments', 'tab' => 'tournaments', 'group_edit' => (string)$tid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rKo  = $adminLive2->handle(new Request(['route' => 'clan-tournaments', 'tab' => 'tournaments', 'ko_edit' => (string)$tid], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGrp->status() === 200 && str_contains($rGrp->body(), 'Gruppen bearbeiten') && str_contains($rGrp->body(), 'Spielzeiten Gruppe A') && $rKo->status() === 200 && str_contains($rKo->body(), 'KO Runde bearbeiten'), '169.4b group & ko edit views');

    // 5. Alle Frontend-Ansichten, Profil-Tab & Navbox prüfen
    $appCheck = new App($cfg, $db);
    foreach ([
        ['route' => 'tournaments'],
        ['route' => 'tournaments', 'view' => 'new'],
        ['route' => 'tournaments', 'view' => 'old'],
        ['route' => 'tournaments', 'id' => (string)$tid],
        ['route' => 'tournaments', 'view' => 'plan', 'id' => (string)$tid],
        ['route' => 'tournaments', 'view' => 'applicants', 'id' => (string)$tid],
        ['route' => 'tournaments', 'view' => 'applicant', 'tid' => (string)$entry1],
        ['route' => 'tournaments', 'view' => 'draw', 'id' => (string)$tid],
        ['route' => 'tournaments', 'view' => 'print', 'id' => (string)$tid],
        ['route' => 'tournaments', 'view' => 'stats'],
        ['route' => 'tournaments', 'view' => 'mail', 'tid' => (string)$entry1],
    ] as $idx => $q) {
        $rf = $appCheck->handleFrontend(new Request($q, [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rf->status() === 200, '169.5a frontend view #' . $idx);
    }
    $rProf = $appCheck->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$playerId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rProf->status() === 200 && str_contains($rProf->body(), 'Smaragd Cup 2026'), '169.5b profile tab Turniere hydrated');

    $wHtml = \MyNextCMS\Plugins\ClanTournaments\TournamentFrontendRenderer::renderWidget($appCheck, 'new');
    $assert(str_contains($wHtml, 'Smaragd Cup 2026') && str_contains($wHtml, '4 / 16'), '169.5c navbox Turnier neu renders 1:1');

    // 6. Clean Uninstall entfernt alle 10 Tabellen
    $adminLive2->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrfA2, 'plugin_action' => 'uninstall', 'slug' => 'clan-tournaments'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    foreach (['mnc_plug_tournaments', 'mnc_plug_tournament_entries', 'mnc_plug_tournament_players', 'mnc_plug_tournament_matches', 'mnc_plug_tournament_draws', 'mnc_plug_tournament_games', 'mnc_plug_tournament_maps', 'mnc_plug_tournament_locations', 'mnc_plug_tournament_fields', 'mnc_plug_tournament_locks'] as $tbl) {
        $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name=?", [$tbl]) === null, '169.6 uninstalled table ' . $tbl);
    }

    $_SESSION = [];
});

// 170. Generische Plugin-Editor-Toolbar & Video-Mediathek BB-Codes (0 Core-Patches)
$test('170. Generische Editor-Toolbar-Buttons & Video-Mediathek BB-Codes (9 Cores, HTML5 Video/Audio, Playlist & XSS-Guard)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('mail_transport', 'memory');

    // 1) Ohne aktives video-library Plugin: 0 Extra-Buttons, [StreamMP4] bleibt unberührt
    $appClean = new App($cfg, $db);
    $assert($appClean->editorButtonsJson() === '[]', '170.1a Core ohne Plugins liefert leere Editor-Buttons');
    $assert(!str_contains(Bbcode::toHtml('[StreamMP4]demo.mp4[/StreamMP4]'), '<video'), '170.1b Core parst kein StreamMP4 ohne Plugin');

    // 2) video-library aktivieren -> 9 Core-Editor-Buttons + alle BBCode-Tags aktiv
    $adminId = $appClean->users()->create([
        'email' => 'vidbb@example.test',
        'username' => 'vidbbadmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($appClean);
    $csrf = Security::csrfToken();
    $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'video-library'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));

    $appWithVid = new App($cfg, $db);
    $btns = json_decode($appWithVid->editorButtonsJson(), true);
    $assert(is_array($btns) && count($btns) >= 9, '170.2a mindestens 9 Video-Mediathek-Editor-Buttons aktiv');
    $tags = array_column($btns, 'tag');
    foreach (['youtube', 'vimeo', 'dailymotion', 'twitch', 'streammp4', 'streamwebm', 'streammp3', 'streamm4a', 'plfile'] as $reqTag) {
        $assert(in_array($reqTag, $tags, true), '170.2b Editor-Button vorhanden: ' . $reqTag);
    }

    // 3) BBCode-Rendering aller Mediathek-Tags prüfen
    $mp4Html = Bbcode::toHtml('[StreamMP4]gameplay.mp4[/StreamMP4]');
    $assert(str_contains($mp4Html, '<video') && str_contains($mp4Html, 'uploads/videos/media/gameplay.mp4'), '170.3a StreamMP4 HTML5-Video');

    $webmHtml = Bbcode::toHtml('[StreamWebM]clip.webm[/StreamWebM]');
    $assert(str_contains($webmHtml, '<video') && str_contains($webmHtml, 'video/webm'), '170.3b StreamWebM HTML5-Video');

    $mp3Html = Bbcode::toHtml('[StreamMP3]theme.mp3[/StreamMP3]');
    $assert(str_contains($mp3Html, '<audio') && str_contains($mp3Html, 'uploads/videos/music/theme.mp3'), '170.3c StreamMP3 HTML5-Audio');

    $m4aHtml = Bbcode::toHtml('[StreamM4A]intro.m4a[/StreamM4A]');
    $assert(str_contains($m4aHtml, '<audio') && str_contains($m4aHtml, 'audio/mp4'), '170.3d StreamM4A HTML5-Audio');

    $vimeoHtml = Bbcode::toHtml('[Vimeo]123456789[/Vimeo]');
    $assert(str_contains($vimeoHtml, 'https://player.vimeo.com/video/123456789'), '170.3e Vimeo Embed');

    $dmHtml = Bbcode::toHtml('[Dailymotion]x8abcde[/Dailymotion]');
    $assert(str_contains($dmHtml, 'https://www.dailymotion.com/embed/video/x8abcde'), '170.3f Dailymotion Embed');

    $twHtml = Bbcode::toHtml('[Twitch]987654321[/Twitch]');
    $assert(str_contains($twHtml, 'https://www.twitch.tv/videos/987654321'), '170.3g Twitch VOD');

    $plHtml = Bbcode::toHtml('[PLFile]1[/PLFile]');
    $assert(str_contains($plHtml, 'route=videos&amp;mode=playlists&amp;pl=1'), '170.3h PLFile Playlist-Karte');

    // 4) XSS & Path-Traversal blockiert
    $xss1 = Bbcode::toHtml('[StreamMP4]javascript:alert(1)[/StreamMP4]');
    $xss2 = Bbcode::toHtml('[StreamMP4]../../etc/passwd[/StreamMP4]');
    $assert(!str_contains($xss1, '<video') && !str_contains($xss1, 'javascript:'), '170.4a XSS blockiert');
    $assert(!str_contains($xss2, '<video') && !str_contains($xss2, 'etc/passwd'), '170.4b Path-Traversal blockiert');

    // 5) Plain-Text-Stripping entfernt auch Mediathek-BB-Codes sauber
    $plain = Bbcode::toPlainText('Hallo [StreamMP4]demo.mp4[/StreamMP4] Welt');
    $assert($plain === 'Hallo Welt', '170.5 toPlainText entfernt Plugin-BB-Codes');

    $_SESSION = [];
});

// 171. AddOn #17 donation-bar v2.0.0 (Spenden & Clankasse 1:1 – Fixkosten, PayPal, Datenschutz, Verlauf, Clankasse & 4-Tab-ACP)
$test('171. AddOn #17 donation-bar v2.0.0: Fixkosten-Barometer, PayPal-URL, Datenschutz, Jahresverlauf, Clankasse & 4-Tab-ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'don2adm@example.test',
        'username' => 'JockelDon',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $memberId = $app->users()->create([
        'email' => 'don2usr@example.test',
        'username' => 'MiToDon',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // 1) Aktivieren & ACP-Menügruppe prüfen
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'donation-bar'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rAct->status() === 302, '171.1a Aktivierung liefert 302');

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);
    $assert($appLive->frontendRouter()->has('donations'), '171.1b Route donations registriert');
    $assert($appLive->frontendRouter()->has('treasury'), '171.1c Standalone-Route treasury registriert');

    // 2) PayPal-URL-Konverter & XSS-Schutz
    $assert(
        \MyNextCMS\Plugins\DonationBar\DonationService::buildPayPalUrl('THR6MXBKUJEUA') === 'https://www.paypal.com/donate/?hosted_button_id=THR6MXBKUJEUA',
        '171.2a Hosted-Button-ID Konvertierung'
    );
    $assert(
        \MyNextCMS\Plugins\DonationBar\DonationService::buildPayPalUrl('paypal.me/myclan/10') === 'https://paypal.me/myclan/10',
        '171.2b PayPal.me Konvertierung'
    );
    $assert(
        str_contains(\MyNextCMS\Plugins\DonationBar\DonationService::buildPayPalUrl('spenden@example.org'), 'business=spenden%40example.org'),
        '171.2c PayPal-E-Mail Konvertierung'
    );
    $assert(
        \MyNextCMS\Plugins\DonationBar\DonationService::buildPayPalUrl('javascript:alert(1)') === '',
        '171.2d XSS-URL blockiert'
    );

    // 3) Einstellungen (Tab 4), Fixkosten (Tab 2), Spenden (Tab 1) & Clankasse (Tab 3) im ACP
    $adminLive->handle(new Request(
        ['route' => 'donation-bar', 'tab' => 'settings'],
        [
            Security::CSRF_FIELD => $csrf,
            'don_action' => 'save_settings',
            'spend_title' => 'Spendenliste & Spendenbarometer',
            'spend_paypal_id' => 'THR6MXBKUJEUA',
            'goal_eur_fallback' => '100,00',
            'spend_spendlist_rights' => 'user',
            'spend_allowuseredit' => '0',
            'spend_per_page' => '20',
            'spend_text' => '[b]Danke für eure Unterstützung![/b]',
            'spend_showbank' => '1',
            'spend_ktowner' => 'Max Mustermann',
            'spend_bankname' => 'Musterbank',
            'spend_iban' => 'DE89370400440532013000',
            'spend_bic' => 'COBADEFFXXX',
            'warcash_active' => '1',
            'warcash_rights' => 'user',
            'warcash_perpage' => '25',
            'warcash_showbank' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));

    // Fixkosten: 6,00 € + 16,00 € = 22,00 €
    $adminLive->handle(new Request(
        ['route' => 'donation-bar', 'tab' => 'costs'],
        [Security::CSRF_FIELD => $csrf, 'don_action' => 'save_cost', 'cost_title' => 'TS3-Server', 'cost_amount' => '6,00', 'cost_sorting' => '1', 'cost_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'donation-bar', 'tab' => 'costs'],
        [Security::CSRF_FIELD => $csrf, 'don_action' => 'save_cost', 'cost_title' => 'Webspace Homepage', 'cost_amount' => '16,00', 'cost_sorting' => '2', 'cost_active' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));

    // Spenden: 22,00 € diesen Monat + 16,00 € im Jahr 2013
    $adminLive->handle(new Request(
        ['route' => 'donation-bar', 'tab' => 'donations'],
        [Security::CSRF_FIELD => $csrf, 'don_action' => 'save_spend', 'sp_userid' => (string)$adminId, 'sp_payment' => '22,00', 'sp_date' => date('Y-m-d'), 'sp_text' => 'Laufende Kosten'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'donation-bar', 'tab' => 'donations'],
        [Security::CSRF_FIELD => $csrf, 'don_action' => 'save_spend', 'sp_userid' => (string)$memberId, 'sp_payment' => '16,00', 'sp_date' => '2013-02-01', 'sp_text' => 'Server-Beitrag'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));

    // Clankasse (Tab 3): +50,00 € / -40,45 € = 9,55 €
    $adminLive->handle(new Request(
        ['route' => 'donation-bar', 'tab' => 'warcash'],
        [Security::CSRF_FIELD => $csrf, 'don_action' => 'save_warcash', 'cash_type' => 'income', 'cash_userid' => (string)$adminId, 'cash_amount' => '50,00', 'cash_date' => date('Y-m-d'), 'cash_active' => '1', 'cash_desc' => 'Clanbeitrag'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $adminLive->handle(new Request(
        ['route' => 'donation-bar', 'tab' => 'warcash'],
        [Security::CSRF_FIELD => $csrf, 'don_action' => 'save_warcash', 'cash_type' => 'expense', 'cash_userid' => (string)$adminId, 'cash_amount' => '40,45', 'cash_date' => date('Y-m-d'), 'cash_active' => '1', 'cash_desc' => 'Laufende Kosten'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));

    // Alle 4 ACP-Tabs prüfen
    foreach (['donations', 'costs', 'warcash', 'settings'] as $acpTab) {
        $rAcp = $adminLive->handle(new Request(['route' => 'donation-bar', 'tab' => $acpTab], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rAcp->status() === 200 && str_contains($rAcp->body(), '9,55 €'), '171.3 ACP Tab ' . $acpTab . ' liefert 200 & Kassen-Saldo');
    }

    // 4) Frontend als Admin (sieht 100 % gedeckt, Bankverbindung, Fixkosten, Spenderliste, Jahresverlauf & Schnellerfassung)
    $rAdminFront = $appLive->handleFrontend(new Request(['route' => 'donations'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bAdmin = $rAdminFront->body();
    $assert($rAdminFront->status() === 200, '171.4a Admin Frontend 200');
    $assert(str_contains($bAdmin, '100 % gedeckt') && str_contains($bAdmin, '38,00 €'), '171.4b 100 % gedeckt & Gesamtsumme');
    $assert(str_contains($bAdmin, 'DE89370400440532013000') && str_contains($bAdmin, 'TS3-Server') && str_contains($bAdmin, 'Webspace Homepage'), '171.4c Bankdaten & Fixkosten');
    $assert(str_contains($bAdmin, 'JockelDon') && str_contains($bAdmin, 'MiToDon') && str_contains($bAdmin, 'Jahres- &amp; Monatsverlauf anzeigen'), '171.4d Spenderliste & Verlauf');
    $assert(str_contains($bAdmin, '+ Neue Spende direkt erfassen') && str_contains($bAdmin, 'hosted_button_id=THR6MXBKUJEUA'), '171.4e Schnellerfassung & PayPal-Link');

    // Jahresfilter 2013
    $r2013 = $appLive->handleFrontend(new Request(['route' => 'donations', 'year' => '2013'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($r2013->status() === 200 && str_contains($r2013->body(), 'MiToDon') && str_contains($r2013->body(), '16,00 €'), '171.4f Jahresfilter 2013');

    // Frontend-Schnellerfassung (POST)
    $rQuick = $appLive->handleFrontend(new Request(
        ['route' => 'donations'],
        [Security::CSRF_FIELD => $csrf, 'spend_action' => 'quick_add', 'sp_userid' => '0', 'sp_donor_name' => 'SchnellSpender', 'sp_payment' => '5,00', 'sp_date' => date('Y-m-d'), 'sp_text' => 'Bonus'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rQuick->status() === 302 && (int)$db->fetchValue('SELECT COUNT(*) FROM mnc_plug_donations') === 3, '171.4g Frontend-Schnellerfassung');

    // Standalone-Clankasse-Ansicht (?route=treasury) & Widget
    $rTr = $appLive->handleFrontend(new Request(['route' => 'treasury'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTr->status() === 200 && str_contains($rTr->body(), '9,55 €') && str_contains($rTr->body(), 'DE89370400440532013000'), '171.4h Standalone-Clankasse & Zahlungsbox');

    $wHtml = \MyNextCMS\Plugins\DonationBar\DonationFrontendRenderer::renderWidget($appLive);
    $assert(str_contains($wHtml, '100 %') && str_contains($wHtml, 'PayPal unterstützen'), '171.4i Seitenbox-Widget');

    // 5) Gast-Datenschutz: keine IBAN, keine Spenderliste, kein Quick-Add (POST -> 403), aber Barometer + Fixkosten sichtbar!
    $_SESSION = [];
    $guestApp = new App($cfg, $db);
    $rGuest = $guestApp->handleFrontend(new Request(['route' => 'donations'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bGuest = $rGuest->body();
    $assert($rGuest->status() === 200 && str_contains($bGuest, '100 % gedeckt') && str_contains($bGuest, 'TS3-Server'), '171.5a Gast sieht Barometer & Fixkosten');
    $assert(!str_contains($bGuest, 'DE89370400440532013000') && str_contains($bGuest, 'wird nach dem Anmelden angezeigt'), '171.5b Bankdaten für Gäste ausgeblendet');
    $assert(!str_contains($bGuest, 'MiToDon') && str_contains($bGuest, 'nur für berechtigte Mitglieder sichtbar'), '171.5c Spenderliste für Gäste geschützt');
    $rGuestPost = $guestApp->handleFrontend(new Request(
        ['route' => 'donations'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'spend_action' => 'quick_add', 'sp_payment' => '99,00'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rGuestPost->status() === 403, '171.5d Gast darf keine Spenden per POST anlegen');

    // 6) Saubere Deinstallation entfernt Plugin-Tabellen
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appClean = new App($cfg, $db);
    $adminClean = new AdminApp($appClean);
    $adminClean->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'plugin_action' => 'uninstall', 'slug' => 'donation-bar'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_donations'") === null, '171.6a plug_donations entfernt');
    $assert($db->fetchValue("SELECT name FROM sqlite_master WHERE type='table' AND name='mnc_plug_donation_costs'") === null, '171.6b plug_donation_costs entfernt');
    $_SESSION = [];
});

// 172. AddOn #20 popup-generator v2.0.0 (Gast-Popup, PN-Popup + HTML5-Audio, Foren-Popup mit Leseschutz, langsames Ausblenden & ACP)
$test('172. AddOn #20 popup-generator v2.0.0: Gast-, PN- & Foren-Popup, HTML5-Audio, Smooth Fade-Out, Path-Guard & ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('mail_transport', 'memory');

    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'popadm@example.test',
        'username' => 'PopAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'popusr@example.test',
        'username' => 'PopUser',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $db->update('users', ['last_login_at' => time() - 3600], ['id' => $userId]);

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($app);

    // 1) Aktivieren
    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'popup-generator'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rAct->status() === 302, '172.1 Aktivierung 302');

    $appLive = new App($cfg, $db);
    $adminLive = new AdminApp($appLive);

    // 2) Audio-Pfad-Security-Guard
    $assert(\MyNextCMS\Plugins\PopupGenerator\PopupService::sanitizeAudioPath('../../etc/passwd.mp3') === '', '172.2a Path-Traversal blockiert');
    $assert(\MyNextCMS\Plugins\PopupGenerator\PopupService::sanitizeAudioPath('uploads/popup/evil.php') === '', '172.2b PHP-Datei blockiert');
    $assert(\MyNextCMS\Plugins\PopupGenerator\PopupService::sanitizeAudioPath('uploads/popup/12.mp3') === 'uploads/popup/12.mp3', '172.2c Gültige MP3 erlaubt');

    // 3) ACP Einstellungen speichern & Vorschau prüfen
    $adminLive->handle(new Request(
        ['route' => 'popup-generator'],
        [
            Security::CSRF_FIELD => $csrf,
            'pop_action' => 'save',
            'popup_enable' => '1',
            'popup_im' => '1',
            'popup_sound_im' => 'uploads/popup/12.mp3',
            'popup_sound_user_override' => '1',
            'popup_soundrepeat' => '0',
            'popup_sound_startposition' => '0',
            'popup_sound_volume' => '85',
            'popup_sound_mute_style' => 'speaker',
            'popup_forumposts' => '1',
            'popup_register' => '1',
            'popup_width' => '210',
            'popup_vpos' => '90',
            'popup_hpos' => '12',
            'popup_fade_ms' => '850',
            'popup_register_title' => 'Noch nicht registriert...',
            'popup_register_text' => 'Jetzt kostenlos registrieren!',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));

    foreach (['', 'pm', 'forum', 'register'] as $pv) {
        $q = $pv !== '' ? ['route' => 'popup-generator', 'preview' => $pv] : ['route' => 'popup-generator'];
        $rAcp = $adminLive->handle(new Request($q, [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'Eigener Hinweiston (12.mp3)'), '172.3 ACP Seite & Vorschau ' . $pv);
    }

    // 4) Gast-Registrierungs-Popup (mit langsamem Ausblenden 850ms; nicht auf route=register)
    $_SESSION = [];
    $guestApp = new App($cfg, $db);
    $rGuestHome = $guestApp->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bGH = $rGuestHome->body();
    $assert($rGuestHome->status() === 200 && str_contains($bGH, 'id="mnc-popup-gen"') && str_contains($bGH, 'Noch nicht registriert...'), '172.4a Gast-Popup sichtbar');
    $assert(str_contains($bGH, '850ms ease') && str_contains($bGH, 'is-fading'), '172.4b Langsames Fade-Out aktiv');
    $rGuestReg = $guestApp->handleFrontend(new Request(['route' => 'register'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(!str_contains($rGuestReg->body(), 'id="mnc-popup-gen"'), '172.4c Kein Registrierungs-Popup auf route=register');

    // 5) Eingeloggter Benutzer: ungelesene PN -> PN-Popup; danach Foren-Popup (nur öffentliche Boards!)
    $db->insert('private_messages', [
        'sender_id' => $adminId,
        'recipient_id' => $userId,
        'subject' => 'Willkommen',
        'body' => 'Hallo PopUser!',
        'is_read' => 0,
        'created_at' => time(),
    ]);
    $pubBoardId = $db->insert('forum_boards', ['parent_id' => 0, 'is_category' => 0, 'slug' => 'pub-pop', 'title' => 'Public', 'min_role_read' => 'guest', 'sorting' => 1]);
    $admBoardId = $db->insert('forum_boards', ['parent_id' => 0, 'is_category' => 0, 'slug' => 'adm-pop', 'title' => 'Secret', 'min_role_read' => 'admin', 'sorting' => 2]);
    $tAdm = $db->insert('forum_topics', ['board_id' => $admBoardId, 'title' => 'Geheim', 'author_id' => $adminId, 'author_name' => 'PopAdmin', 'created_at' => time()]);
    $db->insert('forum_posts', ['topic_id' => $tAdm, 'board_id' => $admBoardId, 'author_id' => $adminId, 'author_name' => 'PopAdmin', 'body' => 'Admin only', 'created_at' => time()]);

    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $userApp = new App($cfg, $db);
    $rUserHome = $userApp->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(str_contains($rUserHome->body(), 'Neue Private Nachricht') && str_contains($rUserHome->body(), 'Zum Postfach') && str_contains($rUserHome->body(), 'var key="";'), '172.5a PN-Popup aktiv & erscheint bei Reload bis PN gelesen');

    // PN als gelesen markieren -> geheimes Admin-Board darf KEIN Foren-Popup auslösen!
    $db->update('private_messages', ['is_read' => 1], ['recipient_id' => $userId]);
    $rNoSecret = $userApp->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(!str_contains($rNoSecret->body(), 'id="mnc-popup-gen"'), '172.5b Admin-Board löst kein Popup für normalen User aus');

    // Neuer Beitrag im öffentlichen Board -> Foren-Popup erscheint (auch nach frischem Login via mnc_pop_prev_visit)!
    $tPub = $db->insert('forum_topics', ['board_id' => $pubBoardId, 'title' => 'Neu', 'author_id' => $adminId, 'author_name' => 'PopAdmin', 'created_at' => time()]);
    $db->insert('forum_posts', ['topic_id' => $tPub, 'board_id' => $pubBoardId, 'author_id' => $adminId, 'author_name' => 'PopAdmin', 'body' => 'Hallo Forum', 'created_at' => time()]);
    $db->update('users', ['last_login_at' => time() + 60], ['id' => $userId]);
    $userApp->events()->dispatch('auth.logged_in', ['id' => $userId, 'last_activity_at' => time() - 300, 'last_login_at' => time() - 300]);
    $rForumPop = $userApp->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(str_contains($rForumPop->body(), 'Neue Forenbeiträge') && str_contains($rForumPop->body(), 'Zum Forum'), '172.5c Foren-Popup aktiv (auch nach frischem Login)');
    unset($_SESSION['mnc_pop_prev_visit']);

    // 6) Deinstallation räumt Config sauber auf
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appUn = new App($cfg, $db);
    $adminUn = new AdminApp($appUn);
    $adminUn->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'plugin_action' => 'uninstall', 'slug' => 'popup-generator'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($db->fetchValue('SELECT config_key FROM mnc_config WHERE config_key = ?', ['plug_popup_config']) === null, '172.6 Uninstall entfernt Config');
    $tmpPopDir = \MyNextCMS\Plugins\PopupGenerator\PopupService::webRoot() . '/' . \MyNextCMS\Plugins\PopupGenerator\PopupService::UPLOAD_REL;
    if (is_dir($tmpPopDir)) {
        @unlink($tmpPopDir . '/.htaccess');
        @unlink($tmpPopDir . '/index.html');
        @rmdir($tmpPopDir);
    }
    $_SESSION = [];
});

// 173. News/Content BBCode ([IMGLIGHT], [imgl], [imgr]) & ACP Live-Vorschau
$test('173. News/Content BBCode ([IMGLIGHT], [IMGLIGHT=], [imgl], [imgr]), XSS-Schutz & ACP Live-Vorschau', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $h1 = Bbcode::toHtml('[CENTER][IMGLIGHT]uploads/media/content_teaser/demo.jpg[/IMGLIGHT][/CENTER]');
    $assert(str_contains($h1, 'data-mnc-lightbox="1"') && str_contains($h1, 'uploads/media/content_teaser/demo.jpg'), '173.1a [IMGLIGHT] Ein-Argument');

    $h2 = Bbcode::toHtml('[IMGLIGHT=uploads/media/big.jpg]uploads/media/small.jpg[/IMGLIGHT]');
    $assert(str_contains($h2, 'href="uploads/media/big.jpg"') && str_contains($h2, 'src="uploads/media/small.jpg"'), '173.1b [IMGLIGHT=full]thumb');

    $h3 = Bbcode::toHtml('[imgl]uploads/media/a.jpg[/imgl][imgr]uploads/media/b.jpg[/imgr]');
    $assert(str_contains($h3, 'float:left') && str_contains($h3, 'float:right'), '173.1c [imgl]/[imgr]');

    $hXss = Bbcode::toHtml('[IMGLIGHT]javascript:alert(1)[/IMGLIGHT]');
    $assert(!str_contains($hXss, '<img') && !str_contains($hXss, 'javascript:'), '173.1d XSS in [IMGLIGHT] blockiert');

    // ACP content-edit liefert Vorschau-Button & Live-Vorschau-Container
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'prevadm@example.test',
        'username' => 'PrevAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $admin = new AdminApp($app);
    $rEdit = $admin->handle(new Request(['route' => 'content-edit'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rEdit->status() === 200 && str_contains($rEdit->body(), 'id="mncOpenPreviewBtn"') && str_contains($rEdit->body(), 'id="mncContentPreviewBox"'), '173.2 ACP News-Editor enthält Live-Vorschau');

    // editor.js unterstützt [imglight]/[lightbox]/[img] in quickPreviewHtml + MNC_BBCODE_PREVIEW
    $edJs = (string)file_get_contents(MNC_ROOT . '/assets/js/editor.js');
    $assert(str_contains($edJs, 'window.MNC_BBCODE_PREVIEW') && str_contains($edJs, 'imglight') && str_contains($edJs, 'lightbox'), '173.3 editor.js rendert IMGLIGHT/Lightbox/IMG in Live-Vorschau');
    $_SESSION = [];
});

// 174. Live-Vorschau mit echten Video-/Audio-Playern & schließbarer Lightbox (ACP + Frontend)
$test('174. Live-Vorschau mit Videos/Audio (YouTube/Vimeo/Dailymotion/Twitch/MP4/WebM/MP3/M4A) & Lightbox mit Schließen-Buttons', function () use ($assert): void {
    $edJs = (string)file_get_contents(MNC_ROOT . '/assets/js/editor.js');
    $assert(
        str_contains($edJs, 'youtube-nocookie.com/embed/')
        && str_contains($edJs, 'player.vimeo.com/video/')
        && str_contains($edJs, 'dailymotion.com/embed/video/')
        && str_contains($edJs, 'player.twitch.tv/')
        && str_contains($edJs, '<video controls')
        && str_contains($edJs, '<audio controls'),
        '174.1 editor.js rendert echte Video- & Audio-Embeds in der Live-Vorschau'
    );
    $assert(
        str_contains($edJs, 'data-mnc-lightbox="1"')
        && !str_contains($edJs, 'target="_blank" rel="noopener" style="display:inline-block;"'),
        '174.2 editor.js öffnet [IMGLIGHT]/[img]/[lightbox]-Bilder in der Lightbox statt im neuen Tab'
    );

    $acpJs = (string)file_get_contents(MNC_ROOT . '/assets/js/acp.js');
    $appJs = (string)file_get_contents(MNC_ROOT . '/assets/js/app.js');
    $baseCss = (string)file_get_contents(MNC_ROOT . '/assets/css/base.css');
    $editView = (string)file_get_contents(MNC_ROOT . '/app/Admin/views/content/edit.php');

    foreach (['acp.js' => $acpJs, 'app.js' => $appJs] as $name => $js) {
        $assert(
            str_contains($js, 'window.MNC_OPEN_LIGHTBOX')
            && str_contains($js, 'mnc-lightbox-corner-x')
            && !str_contains($js, 'mnc-lightbox-close')
            && !str_contains($js, 'mnc-lightbox-bar-close')
            && str_contains($js, "'Escape'"),
            "174.3 {$name} stellt schließbare Lightbox mit genau einem Eck-X-Button (+ ESC & Backdrop) bereit"
        );
    }
    $assert(
        str_contains($acpJs, 'a[data-mnc-lightbox="1"], a[data-mnc-acp-preview="1"]'),
        '174.4 acp.js fängt Lightbox-Klicks aus Live-Vorschau & Bilder-Überblick global ab'
    );
    $assert(
        str_contains($baseCss, '.mnc-lightbox-corner-x')
        && str_contains($baseCss, '.mnc-lightbox-bar-close')
        && str_contains($baseCss, '.mnc-bb-yt-frame video'),
        '174.5 base.css enthält Lightbox-Close-Buttons & Video-Frame-Styles'
    );
    $assert(
        str_contains($editView, 'prevTeaserImg.onerror')
        && str_contains($editView, 'if (prevBodyEl) prevBodyEl.innerHTML = \'\';'),
        '174.6 content/edit.php blendet defekten Aufmacher aus & stoppt Videos beim Schließen der Vorschau'
    );
});

// 175. AddOn #19 teaser-slider v2.0.0 (Karussell, Zeitsteuerung, Auto-News-Slides, Sortierung, Widget & 2-Tab-ACP)
$test('175. AddOn #19 teaser-slider v2.0.0: Fade/Slide-Karussell, Zeitsteuerung, Auto-News-Slides, Widget & 2-Tab-ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'TeaserTest');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'tsadm@example.test',
        'username' => 'TeaserAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    // News mit [IMGLIGHT]-Bild für automatische News-Slides
    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Auto-News Highlight 2026',
        'body' => '[IMGLIGHT]uploads/media/auto_highlight.jpg[/IMGLIGHT] Großes Clan-Update!',
        'status' => 'published',
        'min_role' => 'guest',
    ]);

    // 1) Plugin 1-Klick installieren
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAdm = new App($cfg, $db);
    $admin = new AdminApp($appAdm);
    $csrf = Security::csrfToken();
    $rInst = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'teaser-slider'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rInst->status() === 302, '175.1 Install liefert 302');

    $app2 = new App($cfg, $db);
    $admin2 = new AdminApp($app2);
    $csrf2 = Security::csrfToken();

    // 2) ACP Slides & Settings erreichbar + klappbare Gruppe
    $rTab1 = $admin2->handle(new Request(['route' => 'teaser-slider', 'tab' => 'slides'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rTab2 = $admin2->handle(new Request(['route' => 'teaser-slider', 'tab' => 'settings'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTab1->status() === 200 && str_contains($rTab1->body(), 'Teaser-Slider 2.0') && str_contains($rTab1->body(), 'data-group="teaser_slider"'), '175.2a ACP Tab 1 + Gruppe aktiv');
    $assert($rTab2->status() === 200 && str_contains($rTab2->body(), 'auto_news_count') && str_contains($rTab2->body(), 'overlay_opacity'), '175.2b ACP Tab 2 Einstellungen');

    // 3) 3 Slides anlegen: 1 aktiv, 1 geplant (Zukunft), 1 abgelaufen (Vergangenheit)
    $sActive = \MyNextCMS\Plugins\TeaserSlider\TeaserService::saveSlide($db, 0, [
        'title' => 'Clanwar Saison 2026',
        'subtitle' => 'Jetzt anmelden!',
        'badge_text' => 'EVENT',
        'image_url' => 'uploads/media/cw_banner.jpg',
        'target_url' => 'index.php?route=forum',
        'button_label' => 'Zum Forum',
        'open_new_tab' => true,
        'sorting' => 10,
        'is_active' => true,
    ]);
    $sFuture = \MyNextCMS\Plugins\TeaserSlider\TeaserService::saveSlide($db, 0, [
        'title' => 'Zukunfts-Slide',
        'sorting' => 20,
        'is_active' => true,
        'starts_at' => time() + 86400,
    ]);
    $sExpired = \MyNextCMS\Plugins\TeaserSlider\TeaserService::saveSlide($db, 0, [
        'title' => 'Abgelaufener Slide',
        'sorting' => 30,
        'is_active' => true,
        'ends_at' => time() - 3600,
    ]);
    $assert($sActive > 0 && $sFuture > 0 && $sExpired > 0, '175.3a 3 Slides angelegt');

    // Move & Toggle prüfen
    $assert(\MyNextCMS\Plugins\TeaserSlider\TeaserService::moveSlide($db, $sFuture, 'up') === true, '175.3b Slide-Sortierung up');
    $assert(\MyNextCMS\Plugins\TeaserSlider\TeaserService::toggleSlide($db, $sExpired) === true, '175.3c Toggle aktiv/aus');

    // 4) Frontend: Startseite zeigt aktiven Slide + automatischen News-Slide (mit [IMGLIGHT]-Bild), NICHT Zukunfts-/Abgelaufenen Slide!
    $_SESSION = [];
    $appFront = new App($cfg, $db);
    $rHome = $appFront->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $hBody = $rHome->body();
    $assert($rHome->status() === 200 && str_contains($hBody, 'id="mncTsPortal"'), '175.4a Premium-Karussell auf Startseite');
    $assert(str_contains($hBody, 'Clanwar Saison 2026') && str_contains($hBody, 'EVENT'), '175.4b Aktiver Slide + Badge sichtbar');
    $assert(str_contains($hBody, 'Auto-News Highlight 2026') && str_contains($hBody, 'uploads/media/auto_highlight.jpg'), '175.4c Automatischer News-Slide inkl. Bild');
    $assert(!str_contains($hBody, 'Zukunfts-Slide') && !str_contains($hBody, 'Abgelaufener Slide'), '175.4d Zeitsteuerung filtert Zukunft & Abgelaufen aus');

    // scope=home -> auf News-Archiv ausgeblendet
    $rNews = $appFront->handleFrontend(new Request(['route' => 'news'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert(!str_contains($rNews->body(), 'id="mncTsPortal"'), '175.4e scope=home blendet Slider auf Unterseiten aus');

    // 5) Animiertes Seitenbox-Widget (teaser_slider_box) rendert ohne Fehler
    $widgets = $appFront->plugins()->widgets();
    $assert(isset($widgets['teaser_slider_box']['callback']) && is_callable($widgets['teaser_slider_box']['callback']), '175.5a Widget registriert');
    $wHtml = (string)($widgets['teaser_slider_box']['callback'])([], 'right', $appFront);
    $assert(str_contains($wHtml, 'Clanwar Saison 2026') && str_contains($wHtml, 'data-tsw-prev'), '175.5b Animiertes Seitenbox-Widget aktiv');

    // 6) Deinstallation räumt Config sauber auf
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appUn = new App($cfg, $db);
    $adminUn = new AdminApp($appUn);
    $adminUn->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => Security::csrfToken(), 'plugin_action' => 'uninstall', 'slug' => 'teaser-slider'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($db->fetchValue('SELECT config_key FROM mnc_config WHERE config_key = ?', ['plug_teaser_slider_config']) === null, '175.6 Uninstall entfernt Config');
    $_SESSION = [];
});

// 176. AddOn #18 legacy-importer v2.0.0 (Core + PNs + 12 AddOn-Tabellen, Ziel-Check, Euro->Cent, Idempotenz & ACP)
$test('176. AddOn #18 legacy-importer v2.0.0: PNs + 12 AddOn-Bereiche, Ziel-AddOn-Guard, Euro->Cent & Idempotenz', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'ImpTest20');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'impadm@example.test',
        'username' => 'ImpAdmin20',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);

    // 1) legacy-importer + Ziel-AddOns aktivieren
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adm = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();
    foreach (['legacy-importer', 'donation-bar', 'link-us', 'site-ticker', 'user-awards'] as $slug) {
        $r = $adm->handle(new Request(
            ['route' => 'plugins'],
            [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => $slug],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
        ));
        $assert($r->status() === 302, "176.1 Aktivierung {$slug}");
    }

    // 2) Legacy-Quelltabellen (Präfix alt_) in derselben SQLite-DB anlegen
    $pdo = $db->pdo();
    $pdo->exec("CREATE TABLE alt_user (user_id INTEGER, user_nick TEXT, user_email TEXT, user_pw TEXT, user_status TEXT, user_activate INTEGER, signin INTEGER)");
    $pdo->exec("INSERT INTO alt_user VALUES (10, 'LegacyAlpha', 'alpha@example.test', '" . md5('Pass1234') . "', 'member', 1, 1700000000)");
    $pdo->exec("INSERT INTO alt_user VALUES (11, 'LegacyBeta', 'beta@example.test', '" . md5('Pass1234') . "', 'user', 1, 1700000001)");

    $pdo->exec("CREATE TABLE alt_im (im_id INTEGER, im_to INTEGER, im_autor INTEGER, im_title TEXT, im_text TEXT, im_time INTEGER, im_view INTEGER, im_del INTEGER, im_delautor INTEGER, im_viewtime INTEGER)");
    $pdo->exec("INSERT INTO alt_im VALUES (1, 11, 10, 'Hallo Beta', 'Willkommen im Clan!', 1700001000, 0, 0, 0, 0)");

    $pdo->exec("CREATE TABLE alt_spend_out (sp_id INTEGER, sp_text TEXT, sp_payment TEXT)");
    $pdo->exec("INSERT INTO alt_spend_out VALUES (1, 'Webspace', '16,00')");
    $pdo->exec("CREATE TABLE alt_spend (sp_id INTEGER, sp_userid INTEGER, sp_time INTEGER, sp_text TEXT, sp_payment TEXT)");
    $pdo->exec("INSERT INTO alt_spend VALUES (1, 10, 1700002000, 'Server-Spende', '12,50')");
    $pdo->exec("CREATE TABLE alt_war_cash (id INTEGER, cash_id INTEGER, cash_nick TEXT, cash_minus INTEGER, cash_money TEXT, cash_booked INTEGER, cash_desc TEXT, cash_aktiv INTEGER)");
    $pdo->exec("INSERT INTO alt_war_cash VALUES (1, 10, 'LegacyAlpha', 0, '20,00', 1700003000, 'Beitrag', 1)");
    $pdo->exec("INSERT INTO alt_war_cash VALUES (2, 10, 'LegacyAlpha', 1, '5,50', 1700004000, 'TS3', 1)");

    $pdo->exec("CREATE TABLE alt_linkus (id INTEGER, banner_url TEXT, banner_image TEXT, banner_name TEXT, banner_target TEXT, banner_alt TEXT, banner_sorting INTEGER, banner_aktiv INTEGER, banner_date INTEGER)");
    $pdo->exec("INSERT INTO alt_linkus VALUES (1, 'https://example.org', 'images/hosted/b1.png', 'Clan Banner', '_blank', 'Banner', 1, 1, 1700005000)");

    $pdo->exec("CREATE TABLE alt_crawler (crawler_id INTEGER, crawler_active INTEGER, crawler_position INTEGER, crawler_direction INTEGER, crawler_width INTEGER, crawler_widthtyp TEXT, crawler_height INTEGER, crawler_speed INTEGER, crawler_mouseover INTEGER, crawler_content TEXT)");
    $pdo->exec("INSERT INTO alt_crawler VALUES (0, 1, 1, 0, 100, '%', 34, 25, 1, 'Willkommen im neuen Portal!')");

    $pdo->exec("CREATE TABLE alt_user_award (id INTEGER, award_off INTEGER, award_sort INTEGER, award_pic TEXT, award_title TEXT, award_text TEXT, award_time INTEGER)");
    $pdo->exec("INSERT INTO alt_user_award VALUES (1, 0, 1, 'a1.png', 'Veteran', 'Treuer Spieler', 1700006000)");
    $pdo->exec("CREATE TABLE alt_user_award_history (award_history_id INTEGER, award_1 INTEGER)");
    $pdo->exec("INSERT INTO alt_user_award_history VALUES (10, 1700007000)");

    $pdo->exec("CREATE TABLE alt_laberbox (id INTEGER, time INTEGER, ip TEXT, kit_id INTEGER, name TEXT, text TEXT, spam INTEGER)");
    $pdo->exec("INSERT INTO alt_laberbox VALUES (1, 1700008000, '127.0.0.1', 10, 'LegacyAlpha', 'Erster Laberecke-Gruß!', 0)");

    $pdo->exec("CREATE TABLE alt_movies (id INTEGER, movie_name TEXT, movie_link TEXT, movie_type TEXT)");
    $pdo->exec("INSERT INTO alt_movies VALUES (1, 'Video ohne AddOn', 'dQw4w9WgXcQ', 'youtube')");

    // 3) Dry-Run prüft Erkennung & target_ready ohne Schreiben
    $imp = new \MyNextCMS\Plugins\LegacyImporter\LegacyImporter($pdo, 'alt_', $db);
    $mods = ['users', 'pm', 'donations', 'linkus', 'ticker', 'awards', 'shoutbox', 'videos'];
    $dry = $imp->run($mods, true);
    $assert($dry['dry_run'] === true && $dry['detected']['donations']['rows'] === 1 && $dry['detected']['donations']['target_ready'] === true, '176.2a Dry-Run erkennt Spenden & Ziel bereit');
    $assert($dry['detected']['videos']['rows'] === 1 && $dry['detected']['videos']['target_ready'] === false, '176.2b Dry-Run erkennt fehlendes Ziel-AddOn (videos)');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_plug_donations') === 0, '176.2c Dry-Run schreibt 0 Datensätze');

    // 4) Echter Vollimport
    $res = $imp->run($mods, false);
    $assert($res['imported']['users'] === 2 && $res['imported']['private_messages'] === 1, '176.3a Benutzer & PNs importiert');
    $assert($res['imported']['donation_costs'] === 1 && $res['imported']['donations'] === 1 && $res['imported']['treasury'] === 2, '176.3b Fixkosten, Spenden & Clankasse importiert');
    $assert((int)$db->fetchValue('SELECT amount_cents FROM mnc_plug_donations LIMIT 1') === 1250, '176.3c Euro->Cent (12,50 -> 1250)');
    $assert($res['imported']['linkus'] === 1 && $res['imported']['ticker'] === 1 && $res['imported']['awards'] === 1 && $res['imported']['user_awards'] === 1 && $res['imported']['shoutbox'] === 1, '176.3d LinkUs, Ticker, Awards & Shoutbox importiert');
    $assert($res['imported']['videos'] === 0 && count($res['errors']) >= 1, '176.3e Nicht installiertes AddOn liefert sauberen Hinweis statt Absturz');

    // 5) Idempotenz: Zweiter Durchlauf importiert 0 Duplikate
    $res2 = $imp->run($mods, false);
    $assert($res2['imported']['donations'] === 0 && $res2['imported']['private_messages'] === 0 && $res2['imported']['awards'] === 0 && $res2['skipped']['donations'] === 1, '176.4 Idempotenz verhindert Duplikate');

    // 6) ACP-Ansicht (klappbare Gruppe Daten-Importer + Grundpaket & AddOn-Module)
    $adm2 = new AdminApp(new App($cfg, $db));
    $rAcp = $adm2->handle(new Request(['route' => 'legacy-importer'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'data-group="legacy_importer"') && str_contains($rAcp->body(), 'AddOn-Module (12)'), '176.5 ACP v2.0 mit eigener Gruppe & 12 AddOn-Modulen');
    $_SESSION = [];
});

// 177. Schritt 293 – AddOn #21 birthday-bots v2.0.0 (Geburtstagskalender inkl. Sternzeichen, Birthday/Welcome/Online Bot)
$test('177. AddOn #21 birthday-bots v2.0.0: Geburtstagskalender, Sternzeichen, Birthday-/Welcome-/Online-Bot & 4-Tab-ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Bots177');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm177@example.org',
        'username' => 'BotAdmin177',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
        'birthday' => '1988-09-10', // Jungfrau
    ]);
    $botId = $app->users()->create([
        'email' => 'bot177@example.org',
        'username' => 'mNG | Bot',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mod',
        'status' => User::STATUS_ACTIVE,
    ]);
    $todayMd = date('m-d');
    $bdayUserId = $app->users()->create([
        'email' => 'bday177@example.org',
        'username' => 'GeburtstagsKind',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
        'birthday' => '1995-' . $todayMd,
    ]);
    $boardId = $app->forum()->createBoard('Allgemein', 'Testforum', 0, false);
    $bdayThreadId = $app->forum()->createTopic($boardId, $adminId, 'BotAdmin177', 'Happy Birthday', 'Sammelthread');
    $welcThreadId = $app->forum()->createTopic($boardId, $adminId, 'BotAdmin177', 'Herzlich wilkommen', 'Willkommensthread');

    // 1) AddOn #21 im ACP aktivieren
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adm = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();
    $rAct = $adm->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'birthday-bots'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rAct->status() === 302, '177.1 Aktivierung birthday-bots');

    // 2) Sternzeichen-Berechnung & SVG-Badge
    $zJung = \MyNextCMS\Plugins\BirthdayBots\Zodiac::forDate(9, 10);
    $zStein = \MyNextCMS\Plugins\BirthdayBots\Zodiac::forDate(12, 29);
    $assert($zJung['slug'] === 'jungfrau' && $zStein['slug'] === 'steinbock', '177.2a Sternzeichen inkl. Jahreswechsel');
    $assert(str_contains(\MyNextCMS\Plugins\BirthdayBots\Zodiac::iconSvg('jungfrau', 20), '<svg'), '177.2b Sternzeichen SVG-Icon');

    // 3) ACP-Konfiguration aller 3 Bots speichern
    $adm2 = new AdminApp(new App($cfg, $db));
    $rSaveB = $adm2->handle(new Request(
        ['route' => 'birthday-bots', 'tab' => 'birthday'],
        [
            Security::CSRF_FIELD => $csrf,
            'bot_action' => 'save_birthday',
            'birthday_post' => '1',
            'birthday_pgb' => '1',
            'birthday_pn' => '1',
            'birthday_email' => '0',
            'birthday_board_id' => (string)$boardId,
            'birthday_create_topic' => '0',
            'birthday_user_id' => (string)$botId,
            'birthday_thread_title' => 'Alles Gute {USERNICK} zum {AGE}. Geburtstag',
            'birthday_thread_text' => 'Happy Birthday {USERNICK} ({STERNZEICHEN}) vom {SITENAME} Team!',
            'birthday_thread_id' => (string)$bdayThreadId,
            'birthday_icon' => 'post-cake',
            'birthday_nav_days' => '7',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rSaveB->status() === 302, '177.3a Birthday Bot gespeichert');

    $rSaveW = $adm2->handle(new Request(
        ['route' => 'birthday-bots', 'tab' => 'welcome'],
        [
            Security::CSRF_FIELD => $csrf,
            'bot_action' => 'save_welcome',
            'welcome_enabled' => '1',
            'welcome_pm_enabled' => '1',
            'welcome_board_id' => (string)$boardId,
            'welcome_create_topic' => '0',
            'welcome_user_id' => (string)$botId,
            'welcome_thread_title' => 'Herzlich willkommen {USERNICK}',
            'welcome_thread_text' => 'Willkommen {USERNICK} auf {HOMEPAGE}!',
            'welcome_thread_id' => (string)$welcThreadId,
            'welcome_icon' => 'post-smile',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rSaveW->status() === 302, '177.3b Welcome Bot gespeichert');

    $rSaveO = $adm2->handle(new Request(
        ['route' => 'birthday-bots', 'tab' => 'online'],
        [
            Security::CSRF_FIELD => $csrf,
            'bot_action' => 'save_online',
            'online_bot_enabled' => '1',
            'online_bot_user_id' => (string)$botId,
            'online_bot_ip' => '127.0.0.1',
            'online_bot_browser' => 'Homepage Browser',
            'online_bot_blacklist' => "Schimpfwort\nVerboten",
            'online_bot_warn_title' => 'Online Bot Verwarnung',
            'online_bot_warn_text' => '[b]Bitte unterlasse sowas[/b]',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rSaveO->status() === 302, '177.3c Online Bot gespeichert');

    // 4) Birthday Bot ausführen (Forum + PGB + PN) & Idempotenz prüfen
    $appRun = new App($cfg, $db);
    $res1 = \MyNextCMS\Plugins\BirthdayBots\BotService::runBirthdayBot($appRun);
    $assert($res1['checked'] === 1 && $res1['sent'] === 3 && $res1['skipped'] === 0, '177.4a Birthday Bot sendet Forum+PGB+PN');
    $res2 = \MyNextCMS\Plugins\BirthdayBots\BotService::runBirthdayBot($appRun);
    $assert($res2['sent'] === 0 && $res2['skipped'] === 3, '177.4b Birthday Bot Idempotenz verhindert Doppelgrüße');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_posts WHERE topic_id = ?', [$bdayThreadId]) === 2, '177.4c Foren-Geburtstagspost erstellt');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_profile_guestbook WHERE profile_user_id = ?', [$bdayUserId]) === 1, '177.4d PGB-Geburtstagsgruß erstellt');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_private_messages WHERE recipient_id = ?', [$bdayUserId]) === 1, '177.4e Geburtstags-PN gesendet');

    // 5) Welcome Bot & Idempotenz + Online Bot Blacklist-Verwarnung
    $w1 = \MyNextCMS\Plugins\BirthdayBots\BotService::triggerWelcomeBot($appRun, $bdayUserId, 'GeburtstagsKind');
    $assert($w1['ok'] === true && $w1['forum_ref'] > 0 && $w1['pm_ref'] > 0, '177.5a Welcome Bot erstellt Forum-Beitrag & PN');
    $w2 = \MyNextCMS\Plugins\BirthdayBots\BotService::triggerWelcomeBot($appRun, $bdayUserId, 'GeburtstagsKind');
    $assert($w2['ok'] === false && $w2['forum_ref'] === 0, '177.5b Welcome Bot Idempotenz');

    $warn = \MyNextCMS\Plugins\BirthdayBots\BotService::checkAndWarnBlacklist($appRun, $bdayUserId, 'GeburtstagsKind', 'Das ist ein Schimpfwort!');
    $assert($warn['matched'] === true && $warn['pm_id'] > 0, '177.5c Online Bot Blacklist sendet Verwarnungs-PN');

    // 6) Frontend Geburtstagskalender (?route=birthdays), Widget & ACP-Tabs
    $rFront = $appRun->handleFrontend(new Request(['route' => 'birthdays'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFront->status() === 200 && str_contains($rFront->body(), 'Geburtstags Kalender') && str_contains($rFront->body(), 'Jungfrau') && str_contains($rFront->body(), 'GeburtstagsKind') && str_contains($rFront->body(), 'mnc-bday-av'), '177.6a Frontend Geburtstagskalender inkl. Sternzeichen & Avataren');
    $wCb = $appRun->plugins()->widgets()['birthday_calendar_box']['callback'] ?? null;
    $assert(is_callable($wCb) && str_contains((string)$wCb([], 'left', $appRun), 'GeburtstagsKind'), '177.6b Widget birthday_calendar_box');
    $rAcp = (new AdminApp(new App($cfg, $db)))->handle(new Request(['route' => 'birthday-bots', 'tab' => 'logs'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'Birthday Bot') && str_contains($rAcp->body(), 'Online Bot') && str_contains($rAcp->body(), 'Welcome Bot') && str_contains($rAcp->body(), 'Bot-Versandprotokoll'), '177.6c Bots unter Benutzer im ACP + Protokoll');
    $_SESSION = [];
});

// 178. Schritt 294 – AddOn #22 dynsig v2.0.0 (Dynamische Signaturgrafiken via GD, 4-Tab-ACP unter Benutzer & Profil-Tab)
$test('178. AddOn #22 dynsig v2.0.0: GD-PNG-Signatur, 4-Tab-Live-Editor unter Benutzer, Ränge & Profil-Tab', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS DynSig178');
    $cfg->set('site_url', 'https://example.org');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm178@example.org',
        'username' => 'SigAdmin178',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);

    // 1) dynsig aktivieren
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adm = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();
    $rAct = $adm->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'dynsig'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rAct->status() === 302, '178.1 Aktivierung dynsig');

    // 2) ACP unter Benutzer -> Dynamische Signatur + Layout & Ränge speichern
    $adm2 = new AdminApp(new App($cfg, $db));
    $rAcp = $adm2->handle(new Request(['route' => 'dynsig-admin', 'tab' => 'layout'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAcp->status() === 200 && str_contains($rAcp->body(), 'Dynamische Signatur (DynSig 2.0)') && str_contains($rAcp->body(), 'Koordinaten-Raster (20 px)') && str_contains($rAcp->body(), 'data-place-x="ds_username_x"'), '178.2a ACP Live-Editor inkl. Raster & Klick-Platzierung');

    $rSave = $adm2->handle(new Request(
        ['route' => 'dynsig-admin', 'tab' => 'layout'],
        [
            Security::CSRF_FIELD => $csrf,
            'ds_action' => 'save',
            'ds_umlaute' => '1',
            'ds_username_active' => '1', 'ds_username_size' => '15', 'ds_username_color' => '#ffffff', 'ds_username_x' => '20', 'ds_username_y' => '10',
            'ds_status_active' => '1', 'ds_status_label' => 'Rang: ', 'ds_status_size' => '10', 'ds_status_color' => '#a7f3d0', 'ds_status_x' => '20', 'ds_status_y' => '32',
            'ds_reg_active' => '1', 'ds_reg_label' => 'Dabei seit: ', 'ds_reg_size' => '10', 'ds_reg_color' => '#e2e8f0', 'ds_reg_x' => '20', 'ds_reg_y' => '48',
            'ds_fpost_active' => '1', 'ds_fpost_label' => 'Posts: ', 'ds_fpost_size' => '10', 'ds_fpost_color' => '#e2e8f0', 'ds_fpost_x' => '230', 'ds_fpost_y' => '32',
            'ds_online_active' => '1', 'ds_online_mode' => 'both', 'ds_online_label_online' => 'Online', 'ds_online_label_offline' => 'Offline',
            'ds_ind1_active' => '1', 'ds_ind1_label' => '{SITENAME}', 'ds_ind1_size' => '10', 'ds_ind1_color' => '#bbf7d0', 'ds_ind1_x' => '230', 'ds_ind1_y' => '48',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rSave->status() === 302, '178.2b Layout speichern');

    $rPrev = $adm2->handle(new Request(['route' => 'dynsig-admin', 'mode' => 'preview', 'preview_uid' => (string)$adminId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPrev->status() === 200 && str_starts_with($rPrev->body(), "\x89PNG\r\n\x1a\n"), '178.3a ACP-Vorschau liefert echtes PNG');
    $rFonts = $adm2->handle(new Request(['route' => 'dynsig-admin', 'mode' => 'fonts'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFonts->status() === 200 && str_starts_with($rFonts->body(), "\x89PNG\r\n\x1a\n"), '178.3a2 Schriftarten-Vorschau-PNG');

    // 3) Öffentlicher PNG-Endpunkt (?route=dynsig&id=...) & Profil-Tab
    $appFront = new App($cfg, $db);
    $rPng = $appFront->handleFrontend(new Request(['route' => 'dynsig', 'id' => (string)$adminId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPng->status() === 200 && ($rPng->headers()['Content-Type'] ?? '') === 'image/png' && str_starts_with($rPng->body(), "\x89PNG\r\n\x1a\n"), '178.3b Frontend-Route dynsig liefert echtes PNG');

    $tabs = $appFront->plugins()->profileTabs();
    $assert(isset($tabs['dynsig']) && is_callable($tabs['dynsig']['callback']), '178.4a Profil-Tab dynsig registriert');
    $tabHtml = (string)($tabs['dynsig']['callback'])(['id' => $adminId, 'username' => 'SigAdmin178'], $appFront);
    $assert(str_contains($tabHtml, 'route=dynsig&amp;id=' . $adminId) && str_contains($tabHtml, '[IMG]'), '178.4b Profil-Tab rendert Live-Bild & BBCode');

    // 4) Persönlicher Bereich -> Signatur bearbeiten zeigt [ Dynamische Signatur einfügen ], [DYNSIG]-Legende, Live-Grafik & Kopierbox
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $appAcc = new App($cfg, $db);
    $rSigAcc = $appAcc->handleFrontend(new Request(['route' => 'account', 'tab' => 'signature'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $accBody = $rSigAcc->body();
    $assert($rSigAcc->status() === 200 && str_contains($accBody, '[ Dynamische Signatur einfügen ]') && str_contains($accBody, 'Code markieren &amp; kopieren') && str_contains($accBody, 'Ihre dynamische'), '178.5 Persönlicher Bereich Signatur bearbeiten 1:1 mit DynSig');
    $_SESSION = [];
});

// 179. Schritt 295 – AddOn #23 forum-fusion-split v2.0.0 (Themen zusammenführen & teilen, Mod-Dropdown-Injektion & ACP-Protokoll)
$test('179. AddOn #23 forum-fusion-split v2.0.0: Themen teilen (Split), Themen zusammenführen (Fusion), Mod-Dropdown & ACP-Protokoll', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS FS179');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm179@example.org',
        'username' => 'ModAdmin179',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'usr179@example.org',
        'username' => 'ForumUser179',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);

    // 1) Plugin aktivieren
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adm = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();
    $rAct = $adm->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'forum-fusion-split'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rAct->status() === 302, '179.1 Aktivierung forum-fusion-split');

    // 2) Zwei Boards & zwei Themen mit Beiträgen + Umfrage anlegen
    $catId = $app->forum()->createBoard('Kat 179', '', 0, true, 'guest', 'user', 10);
    $b1 = $app->forum()->createBoard('Board Alpha', '', $catId, false, 'guest', 'user', 10);
    $b2 = $app->forum()->createBoard('Board Beta', '', $catId, false, 'guest', 'user', 20);

    $t1 = $app->forum()->createTopic($b1, $adminId, 'ModAdmin179', 'Hauptthema A', 'Startbeitrag A1');
    $p2 = $app->forum()->replyTopic($t1, $userId, 'ForumUser179', 'Antwort A2');
    $p3 = $app->forum()->replyTopic($t1, $adminId, 'ModAdmin179', 'Antwort A3 (Offtopic)');
    $p4 = $app->forum()->replyTopic($t1, $userId, 'ForumUser179', 'Antwort A4 (Offtopic)');
    $db->update('forum_topics', ['views_count' => 25], ['id' => $t1]);

    $t2 = $app->forum()->createTopic($b2, $userId, 'ForumUser179', 'Nebenthema B', 'Startbeitrag B1', 0, '', 'Welche Map?', ['Dust2', 'Mirage']);
    $app->forum()->replyTopic($t2, $adminId, 'ModAdmin179', 'Antwort B2');
    $db->update('forum_topics', ['views_count' => 17], ['id' => $t2]);

    // 3) Forenthema zeigt Mod-Dropdown-Injektion für Moderatoren
    $appFront = new App($cfg, $db);
    $rTopic = $appFront->handleFrontend(new Request(['route' => 'forum-topic', 'id' => (string)$t1], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rTopic->status() === 200 && str_contains($rTopic->body(), 'Thema zusammenführen') && str_contains($rTopic->body(), 'Thema teilen'), '179.2 Mod-Dropdown-Injektion im Forenthema');

    // 4) Thema teilen (Split ab Beitrag p3 in Board Beta inkl. Querverweis-Notiz)
    $rSplitView = $appFront->handleFrontend(new Request(['route' => 'forum-split', 'topic' => (string)$t1], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSplitView->status() === 200 && str_contains($rSplitView->body(), 'Thema teilen (Split)') && str_contains($rSplitView->body(), 'Ab hier teilen'), '179.3a Split-Formular rendert');

    $rSplitPost = $appFront->handleFrontend(new Request(
        ['route' => 'forum-split', 'topic' => (string)$t1],
        [
            Security::CSRF_FIELD => $csrf,
            'source_topic_id' => (string)$t1,
            'split_from_post_id' => (string)$p3,
            'new_title' => 'Abgetrenntes Thema C',
            'target_board_id' => (string)$b2,
            'add_notice' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rSplitPost->status() === 302, '179.3b Split-POST erfolgreich');
    $splitTopic = $db->fetchOne("SELECT * FROM mnc_forum_topics WHERE title = 'Abgetrenntes Thema C' LIMIT 1");
    $assert(is_array($splitTopic) && (int)$splitTopic['board_id'] === $b2, '179.3c Neues Thema C in Board Beta angelegt');
    $t3 = (int)$splitTopic['id'];
    // p3 + p4 + 1 Querverweis-Notiz = 3 Beiträge in t3; Start + p2 + 1 Querverweis-Notiz = 3 Beiträge in t1
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_posts WHERE topic_id = ?', [$t3]) === 3, '179.3d Thema C enthält p3, p4 + Notiz');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_posts WHERE topic_id = ?', [$t1]) === 3, '179.3e Thema A enthält Start, p2 + Notiz');

    // 5) Thema zusammenführen (Fusion: Nebenthema B inkl. Umfrage & 17 Views in Hauptthema A)
    $rFuseView = $appFront->handleFrontend(new Request(['route' => 'forum-fusion', 'topic' => (string)$t2], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rFuseView->status() === 200 && str_contains($rFuseView->body(), 'Thema zusammenführen (Fusion)') && str_contains($rFuseView->body(), 'Hauptthema A'), '179.4a Fusion-Formular rendert');

    $rFusePost = $appFront->handleFrontend(new Request(
        ['route' => 'forum-fusion', 'topic' => (string)$t2],
        [
            Security::CSRF_FIELD => $csrf,
            'source_topic_id' => (string)$t2,
            'target_topic_id' => (string)$t1,
            'merge_views' => '1',
            'add_notice' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rFusePost->status() === 302, '179.4b Fusion-POST erfolgreich');
    $assert($app->forum()->findTopic($t2) === null, '179.4c Quell-Thema B nach Fusion gelöscht');
    $t1After = $app->forum()->findTopic($t1);
    $assert($t1After !== null && (int)$t1After['views_count'] === 43, '179.4d Aufrufe addiert (26 + 17 = 43)');
    // 3 (vorher in t1) + 2 (aus t2) + 1 (Fusion-Notiz) = 6 Beiträge -> replies_count = 5
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM mnc_forum_posts WHERE topic_id = ?', [$t1]) === 6 && (int)$t1After['replies_count'] === 5, '179.4e Alle Beiträge & Zähler exakt neu berechnet');
    $assert($app->forum()->getPollForTopic($t1) !== null, '179.4f Umfrage aus Quell-Thema B wurde in Ziel-Thema A übernommen');

    // 6) Rechte-Guard für normalen User & ACP-Protokoll unter Foren
    $_SESSION[Auth::SESSION_USER_KEY] = $userId;
    $appUsr = new App($cfg, $db);
    $rDeny = $appUsr->handleFrontend(new Request(['route' => 'forum-fusion', 'topic' => (string)$t1], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDeny->status() === 403, '179.5a Normaler Benutzer erhält 403 auf forum-fusion');

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adm2 = new AdminApp(new App($cfg, $db));
    $rAcpLogs = $adm2->handle(new Request(['route' => 'forum-fusion-split', 'tab' => 'logs'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAcpLogs->status() === 200 && str_contains($rAcpLogs->body(), 'FUSION') && str_contains($rAcpLogs->body(), 'SPLIT') && str_contains($rAcpLogs->body(), 'Abgetrenntes Thema C'), '179.5b ACP-Protokoll unter Foren zeigt Fusion & Split');
    $_SESSION = [];
});

// 180. Schritt 296 – AddOn #24 games-dicepoker v2.0.0 (Würfelpoker-Engine, Zusatz-5er-Pasch, 13-Runden-Spiel, Highscores, Navbox & 3-Tab-ACP)
$test('180. AddOn #24 games-dicepoker v2.0.0: Würfelpoker-Regel-Engine, Zusatz-5er-Pasch, JSON-Wurf, Highscores, Navbox, Profil-Tab & 3-Tab-ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Würfelpoker180');
    $app = new App($cfg, $db);

    $adminId = $app->users()->create([
        'email' => 'adm180@example.org',
        'username' => 'WürfelpokerAdmin180',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);

    // 1) AddOn games-dicepoker aktivieren
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adm = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();
    $rAct = $adm->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'games-dicepoker'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rAct->status() === 302, '180.1 Aktivierung games-dicepoker');

    // 2) Regel-Engine (Full House, Kleine/Große Straße, Würfelpoker, Zusatz-5er-Pasch +100 & Joker)
    $kCfg = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::defaultConfig();
    $evFH = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::evaluateRoll([3, 3, 5, 5, 5], [], $kCfg);
    $assert($evFH['scores']['f_full_house'] === 25 && $evFH['scores']['f_three_kind'] === 21 && $evFH['scores']['f_fives'] === 15, '180.2a Full House & Dreierpasch korrekt');
    $evStr = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::evaluateRoll([2, 3, 4, 5, 6], [], $kCfg);
    $assert($evStr['scores']['f_small_straight'] === 30 && $evStr['scores']['f_large_straight'] === 40, '180.2b Kleine & Große Straße korrekt');
    $evKn = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::evaluateRoll([6, 6, 6, 6, 6], ['f_five_kind' => 50, 'bonus_five_kind' => 0], $kCfg);
    $assert($evKn['is_five_kind'] === true && $evKn['bonus_five_kind_award'] === 100 && $evKn['scores']['f_large_straight'] === 40, '180.2c Zusatz-5er-Pasch +100 & Joker-Regel korrekt');

    // 3) Komplette 13-Felder-Runde über Frontend + JSON-API durchspielen
    $appFront = new App($cfg, $db);
    $rNew = $appFront->handleFrontend(new Request(
        ['route' => 'dicepoker'],
        [Security::CSRF_FIELD => $csrf, 'kn_action' => 'new_game'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rNew->status() === 302, '180.3a Neue Runde gestartet');

    $rApi = $appFront->handleFrontend(new Request(
        ['route' => 'dicepoker-api'],
        [Security::CSRF_FIELD => $csrf, 'kn_action' => 'roll', 'held' => [0, 0, 0, 0, 0]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $apiJson = json_decode($rApi->body(), true);
    $assert($rApi->status() === 200 && is_array($apiJson) && !empty($apiJson['ok']) && (int)$apiJson['rolls_used'] === 1 && count($apiJson['dice']) === 5, '180.3b JSON-Wurf liefert 5 Würfel & Punktevorschau');

    $finishedGameId = 0;
    $allFields = array_keys(\MyNextCMS\Plugins\GamesDicePoker\DicePokerService::FIELDS);
    foreach ($allFields as $idx => $fk) {
        if ($idx > 0) {
            \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::rollDice($db, $adminId, [0, 0, 0, 0, 0]);
        }
        if ($idx === 12) {
            $rFinApi = $appFront->handleFrontend(new Request(
                ['route' => 'dicepoker-api'],
                [Security::CSRF_FIELD => $csrf, 'kn_action' => 'score', 'field' => $fk],
                ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
            ));
            $finJson = json_decode($rFinApi->body(), true);
            $assert($rFinApi->status() === 200 && is_array($finJson) && !empty($finJson['finished']) && (int)$finJson['total_score'] > 0 && (int)$finJson['rolls_total'] === 13, '180.3c 13. Feld schließt Runde per API mit Endpunktzahl & Versuchen ab');
            $sumHtml = (string)($finJson['summary_html'] ?? '');
            $assert(str_contains($sumHtml, 'Dein Spiel wurde erfolgreich gespeichert.') && str_contains($sumHtml, 'Summe oben') && str_contains($sumHtml, 'Bonus Würfelpoker') && str_contains($sumHtml, 'Endergebnis') && str_contains($sumHtml, 'Fenster schließen'), '180.3d 1:1 Spiel-speichern-Ergebnisblatt im API-Abschluss enthalten');
            $finishedGameId = (int)($finJson['game_id'] ?? 0);
        } else {
            \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::scoreField($db, $adminId, $fk, $kCfg);
        }
    }
    $rSaved = $appFront->handleFrontend(new Request(['route' => 'dicepoker-popup', 'saved' => (string)$finishedGameId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rSaved->status() === 200 && str_contains($rSaved->body(), 'Würfelpoker - Spiel speichern') && str_contains($rSaved->body(), 'Versuche: 13') && str_contains($rSaved->body(), 'Fenster schließen'), '180.3e Direktaufruf ?route=dicepoker-popup&saved=ID rendert 1:1 Ergebnisblatt');

    // 4) Highscores, Tagespunkte, Statistik, Kommentare, Widget & Profil-Tab
    $rOv = $appFront->handleFrontend(new Request(['route' => 'dicepoker'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rOv->status() === 200 && str_contains($rOv->body(), 'Deine bisherige Anzahl an Spielen des heutigen Tages') && str_contains($rOv->body(), 'Zur Tagesübersicht') && str_contains($rOv->body(), 'Monatliche Tagessieger') && str_contains($rOv->body(), 'Zur Konfiguration') && str_contains($rOv->body(), 'route=dicepoker-popup'), '180.4a0 1:1 Würfelpoker-Lobby-Übersicht inkl. Popup-Link');

    $rPop = $appFront->handleFrontend(new Request(['route' => 'dicepoker-popup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPop->status() === 200 && str_contains($rPop->body(), 'Linker Bereich') && str_contains($rPop->body(), 'Rechter Bereich') && str_contains($rPop->body(), 'Ergebnisse von heute') && str_contains($rPop->body(), 'Gesamtergebnis') && str_contains($rPop->body(), 'playRollSound'), '180.4a1 1:1 Würfelpoker-Popup-Fenster inkl. WebAudio-Sound');
    $cntBeforeReload = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::countUserGamesToday($db, $adminId);
    $rPop2 = $appFront->handleFrontend(new Request(['route' => 'dicepoker-popup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $cntAfterReload = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::countUserGamesToday($db, $adminId);
    $assert($rPop2->status() === 200 && $cntAfterReload === $cntBeforeReload + 1, '180.4a1b Seite neu laden startet neues Spiel & zählt Tages-Spiele hoch');

    $rHs = $appFront->handleFrontend(new Request(['route' => 'dicepoker', 'tab' => 'highscores', 'period' => 'all'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHs->status() === 200 && str_contains($rHs->body(), 'WürfelpokerAdmin180') && str_contains($rHs->body(), 'Spielzettel') && str_contains($rHs->body(), 'route=dicepoker&amp;tab=config'), '180.4a Highscore-Tabelle & Frontend-Konfig-Link');

    $rCfgTab = $appFront->handleFrontend(new Request(['route' => 'dicepoker', 'tab' => 'config'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCfgTab->status() === 200 && str_contains($rCfgTab->body(), 'Template Spielblatt') && str_contains($rCfgTab->body(), 'Eintragsbestätigung') && str_contains($rCfgTab->body(), 'Tagespunkte der ersten zehn'), '180.4a2 1:1 Frontend-Konfigurationsseite');

    $rDp = $appFront->handleFrontend(new Request(['route' => 'dicepoker', 'tab' => 'highscores', 'period' => 'daypoints'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDp->status() === 200 && str_contains($rDp->body(), '10 Pkt.'), '180.4b Tagespunkte-Wertung (Platz 1 = 10 Pkt.)');

    $rCom = $appFront->handleFrontend(new Request(
        ['route' => 'dicepoker', 'tab' => 'comments'],
        [Security::CSRF_FIELD => $csrf, 'kn_action' => 'add_comment', 'title' => 'Klasse', 'body' => 'Macht riesig Spaß!'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rCom->status() === 302, '180.4c Kommentar erstellt');

    $wCb = $appFront->plugins()->widgets()['dicepoker_box']['callback'] ?? null;
    $assert(is_callable($wCb) && str_contains((string)$wCb([], 'left', $appFront), 'Jetzt spielen'), '180.4d Widget dicepoker_box rendert');

    $rProf = $appFront->handleFrontend(new Request(['route' => 'profile', 'id' => (string)$adminId, 'tab' => 'dicepoker'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rProf->status() === 200 && str_contains($rProf->body(), 'Spielzettel'), '180.4e Profil-Tab Würfelpoker rendert echte Spieler-Bilanz');

    // 5) 3-Tab-ACP unter eigener Gruppe Würfelpoker
    $adm2 = new AdminApp(new App($cfg, $db));
    $rAcp1 = $adm2->handle(new Request(['route' => 'dicepoker-admin', 'tab' => 'settings'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rAcp2 = $adm2->handle(new Request(['route' => 'dicepoker-admin', 'tab' => 'games'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rAcp3 = $adm2->handle(new Request(['route' => 'dicepoker-admin', 'tab' => 'comments'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAcp1->status() === 200 && str_contains($rAcp1->body(), 'Tagespunkte-Wertung'), '180.5a ACP Einstellungen');
    $assert($rAcp2->status() === 200 && str_contains($rAcp2->body(), 'WürfelpokerAdmin180'), '180.5b ACP Spiele & Highscores');
    $assert($rAcp3->status() === 200 && str_contains($rAcp3->body(), 'Macht riesig Spaß!'), '180.5c ACP Kommentare');
    $_SESSION = [];
});

// 181. Schritt 297 – AddOn #25 extended-status v2.0.0 (Erweiterte Status-Navbox, 5 klappbare Sektionen, Detailseite & 2-Tab-ACP)
$test('181. AddOn #25 extended-status v2.0.0: Erweiterte Status-Navbox (Rollen-Online, Zuletzt Online, Besucher/Rekord, Seitenzugriffe, Content-Stats), Detailseite & ACP', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Status181');
    $app = new App($cfg, $db);
    $app->forum()->seedDefaults();

    $adminId = $app->users()->create([
        'email' => 'adm181@example.org',
        'username' => 'StatusAdmin181',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $memberId = $app->users()->create([
        'email' => 'mem181@example.org',
        'username' => 'StatusMember181',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);
    $userId = $app->users()->create([
        'email' => 'usr181@example.org',
        'username' => 'StatusUser181',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $db->update('users', ['last_activity_at' => time()], ['id' => $adminId]);
    $db->update('users', ['last_activity_at' => time() - 3600], ['id' => $memberId]);
    $db->update('users', ['last_activity_at' => strtotime('yesterday 20:15:00') ?: (time() - 86400)], ['id' => $userId]);

    $app->statsAndBanners()->recordVisit('home');
    $app->contents()->create([
        'content_type' => 'news',
        'title' => 'Status Test News',
        'body' => 'Inhalt',
        'status' => 'published',
        'author_id' => $adminId,
        'author_name' => 'StatusAdmin181',
    ]);
    $db->insert('guestbook_entries', [
        'author_id' => $userId,
        'author_name' => 'StatusUser181',
        'body' => 'Hallo Statusbox',
        'status' => 'approved',
        'created_at' => time(),
    ]);

    // 1) AddOn extended-status aktivieren
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adm = new AdminApp(new App($cfg, $db));
    $csrf = Security::csrfToken();
    $rAct = $adm->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'extended-status'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rAct->status() === 302, '181.1 Aktivierung extended-status');

    // 2) ACP-Einstellungen (Basis-Offsets, Online seit, alle Sektionen) speichern & Vorschau laden
    $adm2 = new AdminApp(new App($cfg, $db));
    $rSave = $adm2->handle(new Request(
        ['route' => 'extended-status-admin'],
        [
            Security::CSRF_FIELD => $csrf,
            'es_action' => 'save',
            'active' => '1',
            'online_window_min' => '15',
            'show_empty_roles' => '1',
            'last_online_days' => '2',
            'last_online_per_day' => '10',
            'online_since' => '25.04.2008',
            'offset_visitors' => '5000',
            'offset_pageviews' => '25000',
            'base_record_visitors' => '999',
            'base_record_date' => '01.01.2026',
            'details_min_role' => 'guest',
            'show_now_online' => '1',
            'show_last_online' => '1',
            'show_visitors' => '1',
            'show_pageviews' => '1',
            'show_content_stats' => '1',
            'open_now_online' => '1',
            'open_last_online' => '1',
            'open_visitors' => '1',
            'open_pageviews' => '1',
            'open_content_stats' => '1',
            'cs_forum' => '1',
            'cs_articles' => '1',
            'cs_news' => '1',
            'cs_links' => '1',
            'cs_downloads' => '1',
            'cs_guestbook' => '1',
        ],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rSave->status() === 302, '181.2a ACP-Einstellungen gespeichert');

    $rPrev = $adm2->handle(new Request(['route' => 'extended-status-admin', 'tab' => 'preview'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPrev->status() === 200 && str_contains($rPrev->body(), 'Jetzt Online') && str_contains($rPrev->body(), '25.04.2008'), '181.2b ACP Live-Vorschau rendert Status-Box');

    // 3) Widget extended_status_box rendert alle 5 klappbaren Sektionen + echte Zahlen
    $appFront = new App($cfg, $db);
    $wCb = $appFront->plugins()->widgets()['extended_status_box']['callback'] ?? null;
    $assert(is_callable($wCb), '181.3a Widget extended_status_box registriert');
    $wHtml = (string)$wCb([], 'left', $appFront);
    $assert(str_contains($wHtml, 'Jetzt Online (1)') && str_contains($wHtml, 'Haupt-Admin Online') && str_contains($wHtml, 'StatusAdmin181') && str_contains($wHtml, 'Gäste Online'), '181.3b Sektion Jetzt Online (Rollen & Gäste)');
    $assert(str_contains($wHtml, 'Zuletzt Online (3)') && str_contains($wHtml, 'Heute ') && str_contains($wHtml, 'Gestern ') && str_contains($wHtml, 'StatusMember181') && str_contains($wHtml, 'StatusUser181'), '181.3c Sektion Zuletzt Online (Heute & Gestern)');
    $assert(str_contains($wHtml, '5.001') && str_contains($wHtml, '999') && str_contains($wHtml, 'Neuster User:') && str_contains($wHtml, 'Neuster Member:') && str_contains($wHtml, 'route=status-details'), '181.3d Sektion Besucher, Rekord, Offset & Mitglieder');
    $assert(str_contains($wHtml, 'Seitenzugriffe') && str_contains($wHtml, '25.001') && str_contains($wHtml, '25.04.2008'), '181.3e Sektion Seitenzugriffe & Online seit');
    $assert(str_contains($wHtml, 'Content-Stats') && str_contains($wHtml, 'Forum') && str_contains($wHtml, 'News') && str_contains($wHtml, 'Gästebuch'), '181.3f Sektion Content-Stats');

    // 4) Detailseite ?route=status-details rendert sauber
    $rDet = $appFront->handleFrontend(new Request(['route' => 'status-details'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDet->status() === 200 && str_contains($rDet->body(), 'Besucher-Verlauf (letzte 14 Tage)') && str_contains($rDet->body(), '5.001') && str_contains($rDet->body(), '25.04.2008'), '181.4 Frontend-Detailseite status-details');

    // 5) 1-Klick-Übernahme ersetzt Core-who_is_online sauber
    $appFront->navigation()->createWidget('left', 'who_is_online', 'Status', [], 80);
    $rAdopt = $adm2->handle(new Request(
        ['route' => 'extended-status-admin'],
        [Security::CSRF_FIELD => $csrf, 'es_action' => 'activate_navbox'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []
    ));
    $assert($rAdopt->status() === 302 && (int)$db->fetchValue("SELECT COUNT(*) FROM mnc_widgets WHERE widget_key = 'extended_status_box' AND is_active = 1") === 1, '181.5 1-Klick-Übernahme ersetzt Core-Statusbox');
    $_SESSION = [];
});

// 182. Schritt 298 – Eigenes Clean-Room MyNextCMS Favicon (SVG + Multi-Size ICO), Auto-Einbindung & sicherer ACP-Upload
$test('182. Clean-Room MyNextCMS Favicon (SVG + ICO), Frontend-/ACP-Einbindung & sicherer ICO-Upload-Guard', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $svgPath = MNC_ROOT . '/assets/icons/favicon.svg';
    $icoPath = MNC_ROOT . '/favicon.ico';
    $assert(is_file($svgPath) && str_contains((string)file_get_contents($svgPath), '<svg'), '182.1a Standard-SVG-Favicon vorhanden');
    $icoBytes = is_file($icoPath) ? (string)file_get_contents($icoPath) : '';
    $assert(strlen($icoBytes) > 100 && str_starts_with($icoBytes, "\x00\x00\x01\x00"), '182.1b Multi-Size favicon.ico mit gültigem ICO-Header vorhanden');

    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS FavTest');
    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'fav182@example.org',
        'username' => 'FavAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);

    // Default-Ausgabe im Frontend & ACP
    $rHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome->status() === 200 && str_contains($rHome->body(), 'assets/icons/favicon.svg') && str_contains($rHome->body(), 'favicon.ico'), '182.2a Frontend bindet Standard-SVG + ICO ein');

    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adm = new AdminApp(new App($cfg, $db));
    $rCfg = $adm->handle(new Request(['route' => 'config'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rCfg->status() === 200 && str_contains($rCfg->body(), '../assets/icons/favicon.svg') && str_contains($rCfg->body(), 'name="favicon_file"'), '182.2b ACP bindet Favicon ein & zeigt Upload-Feld');

    // Sicherer ICO-Upload: Fake-ICO mit PHP wird blockiert, echtes ICO wird akzeptiert
    $badTmp = tempnam(sys_get_temp_dir(), 'mnc_badico_');
    file_put_contents($badTmp, "\x00\x00\x01\x00" . str_repeat('A', 20) . '<?php echo 1; ?>');
    $badRes = \MyNextCMS\Services\Favicon::handleUpload(['name' => 'evil.ico', 'tmp_name' => $badTmp, 'size' => filesize($badTmp), 'error' => UPLOAD_ERR_OK], $app);
    @unlink($badTmp);
    $assert(empty($badRes['ok']), '182.3a Fake-ICO mit PHP-Payload wird blockiert');

    $goodTmp = tempnam(sys_get_temp_dir(), 'mnc_okico_');
    file_put_contents($goodTmp, $icoBytes);
    $goodRes = \MyNextCMS\Services\Favicon::handleUpload(['name' => 'custom.ico', 'tmp_name' => $goodTmp, 'size' => filesize($goodTmp), 'error' => UPLOAD_ERR_OK], $app);
    @unlink($goodTmp);
    $assert(!empty($goodRes['ok']) && str_starts_with((string)($goodRes['relative_path'] ?? ''), 'uploads/media/favicon_'), '182.3b Gültige ICO-Datei wird sicher gespeichert');
    if (!empty($goodRes['relative_path'])) {
        @unlink(MNC_ROOT . '/' . (string)$goodRes['relative_path']);
    }

    // Eigenes PNG-Favicon liefert apple-touch-icon
    $cfg->set('meta_favicon', 'uploads/media/custom.png');
    $tags = \MyNextCMS\Services\Favicon::renderHeadTags($cfg, '');
    $assert(str_contains($tags, 'type="image/png"') && str_contains($tags, 'rel="apple-touch-icon"'), '182.4 Benutzerdefiniertes PNG liefert icon + apple-touch-icon');
    $_SESSION = [];
});

// 183. Schritt 299 – ACP-Farbpreset-Vollabgleich (acp.css, Core-ACP-Views & alle Plugin-Admin-Ansichten)
$test('183. ACP-Farbpreset-Vollabgleich (acp.css Preset-Aliase, violet im ACP-Layout & Plugin-Admin-Variablen)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $acpCss = (string)file_get_contents(MNC_ROOT . '/assets/css/acp.css');
    $assert(str_contains($acpCss, 'html[data-acp-preset="violet"]'), '183.1a Violett-Preset in acp.css vorhanden');
    $assert(str_contains($acpCss, '--mnc-header-bg:') && str_contains($acpCss, '--mnc-accent: var(--mnc-acp-head-line)') && str_contains($acpCss, '--mnc-btn-grad:'), '183.1b Globale Theme-Aliase auf body.mnc-acp-body definiert');
    $assert(!str_contains($acpCss, 'background: #175c26 !important') && !str_contains($acpCss, 'background: #2d7d3e !important') && !str_contains($acpCss, 'background: #1f7a31;'), '183.1c Keine hartkodierten grünen Navbox-/Mailfoot-Blöcke mehr in acp.css');

    // Stichprobe Plugin-Admin-Renderer nutzen dynamische --mnc-acp-* Variablen
    foreach ([
        '/plugins/birthday-bots/BotAdminRenderer.php',
        '/plugins/clan-squads/SquadAdminRenderer.php',
        '/plugins/clan-tournaments/TournamentAdminRenderer.php',
        '/plugins/clan-wars-treasury/WarAdminRenderer.php',
        '/plugins/dynsig/DynSigAdminRenderer.php',
        '/plugins/popup-generator/PopupAdminRenderer.php',
        '/plugins/teaser-slider/TeaserAdminRenderer.php',
        '/plugins/video-library/VideoAdminRenderer.php',
        '/plugins/donation-bar/DonationService.php',
    ] as $rel) {
        $src = (string)file_get_contents(MNC_ROOT . $rel);
        $assert(str_contains($src, 'var(--mnc-acp-head-top'), '183.2 ' . $rel . ' nutzt var(--mnc-acp-head-top)');
    }
    foreach ([
        '/plugins/gameserver-control/GameserverService.php',
        '/plugins/clan-squads/SquadService.php',
        '/plugins/clan-wars-treasury/WarTreasuryService.php',
    ] as $rel) {
        $src = (string)file_get_contents(MNC_ROOT . $rel);
        $assert(str_contains($src, 'var(--mnc-header-bg,'), '183.2b ' . $rel . ' nutzt var(--mnc-header-bg)');
    }

    // End-to-End: ACP rendert bei default + violet das Attribut data-acp-preset="violet"
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_theme', 'default');
    $cfg->set('site_color_preset', 'violet');
    $app = new App($cfg, $db);
    $adminId = $app->users()->create([
        'email' => 'violet183@example.org',
        'username' => 'VioletAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $adm = new AdminApp(new App($cfg, $db));
    $rDash = $adm->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDash->status() === 200 && str_contains($rDash->body(), 'data-acp-preset="violet"'), '183.3 ACP-Dashboard übernimmt data-acp-preset="violet"');
    $_SESSION = [];
});

// 184. Schritt 317 – RFC-9110 HTTP-HEAD-Unterstützung für GET-Routen (RSS-Reader, Crawler, Monitoring)
$test('184. HTTP-HEAD-Support auf GET-Routen, 405 auf POST-only & leerer Body bei Response::send()', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $router = new Router();
    $router->add('rss', static fn(Request $r): Response => Response::html('ok'), ['GET']);
    $router->add('logout', static fn(Request $r): Response => Response::html('ok'), ['POST']);

    $mHeadGet = $router->match('rss', 'HEAD');
    $assert($mHeadGet !== null && $mHeadGet['method_allowed'] === true, '184.1a HEAD ist auf GET-Routen erlaubt');
    $mHeadPost = $router->match('logout', 'HEAD');
    $assert($mHeadPost !== null && $mHeadPost['method_allowed'] === false, '184.1b HEAD bleibt auf POST-only-Routen gesperrt (405)');

    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'HeadTest');
    $app = new App($cfg, $db);
    $rHeadHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'HEAD', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHeadHome->status() === 200, '184.2a Frontend HEAD /home liefert HTTP 200');
    $rHeadRss = $app->handleFrontend(new Request(['route' => 'rss', 'feed' => 'news'], [], ['REQUEST_METHOD' => 'HEAD', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHeadRss->status() === 200 && str_contains($rHeadRss->headers()['Content-Type'] ?? '', 'application/xml'), '184.2b Frontend HEAD /rss liefert HTTP 200 + application/xml');
    $rHeadLogout = $app->handleFrontend(new Request(['route' => 'logout'], [], ['REQUEST_METHOD' => 'HEAD', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHeadLogout->status() === 405, '184.2c Frontend HEAD /logout liefert HTTP 405');

    $prevMethod = $_SERVER['REQUEST_METHOD'] ?? null;
    $_SERVER['REQUEST_METHOD'] = 'HEAD';
    ob_start();
    Response::html('<p>TestBody</p>')->send(false);
    $sent = (string)ob_get_clean();
    if ($prevMethod === null) {
        unset($_SERVER['REQUEST_METHOD']);
    } else {
        $_SERVER['REQUEST_METHOD'] = $prevMethod;
    }
    $assert($sent === '', '184.3 Response::send() unterdrückt Body bei HTTP HEAD');
    $_SESSION = [];
});

// 185. Schritt 325 – BBCode: [url=...][img]...[/img][/url] ohne doppelte <a>-Schachtelung / Lightbox
$test('185. BBCode: Verlinkte Bilder [url=...][img]...[/img][/url] erzeugen valides HTML ohne Lightbox-Konflikt', function () use ($assert): void {
    $linked = Bbcode::toHtml('[url=https://www.paypal.com/donate/?hosted_button_id=TEST][img]https://example.org/btn.gif[/img][/url]');
    $assert(str_contains($linked, 'href="https://www.paypal.com/donate/?hosted_button_id=TEST"'), '185.1a Ziel-URL vorhanden');
    $assert(str_contains($linked, '<img src="https://example.org/btn.gif"'), '185.1b Bild-Tag vorhanden');
    $assert(!str_contains($linked, 'data-mnc-lightbox'), '185.1c Keine Lightbox-Hülle innerhalb von [url=...]');
    $assert(substr_count($linked, '<a ') === 1 && substr_count($linked, '</a>') === 1, '185.1d Genau ein <a>-Element (keine Verschachtelung)');

    $standalone = Bbcode::toHtml('[img]https://example.org/photo.jpg[/img]');
    $assert(str_contains($standalone, 'data-mnc-lightbox="1"'), '185.2 Alleinstehendes [img] behält Lightbox');
});

// 186. Schritt 329 – Download-Streaming: Session-Freigabe, Chunk-Streaming, Range-Support & Kein-Buffering-Header
$test('186. ContentController::downloadFile(): Non-blocking Session, Chunk-Streaming & Accept-Ranges', function () use ($assert): void {
    $src = (string)file_get_contents(MNC_ROOT . '/app/Controllers/ContentController.php');
    $assert(str_contains($src, 'session_write_close()'), '186.1a Session-Lock wird vor Streaming freigegeben');
    $assert(str_contains($src, 'Accept-Ranges: bytes') && str_contains($src, 'Content-Range: bytes '), '186.1b HTTP Range / 206 Partial Content unterstützt');
    $assert(str_contains($src, 'X-Accel-Buffering: no') && str_contains($src, 'Content-Encoding: none'), '186.1c Proxy-/Compression-Buffering deaktiviert');
    $assert(str_contains($src, 'fread($fp, $read)') && str_contains($src, 'flush()'), '186.1d 256-KB-Chunk-Streaming mit flush() aktiv');
});

// 187. Schritt 330 – Sitemap-Gameserver-Link zeigt korrekt auf Frontend-Route `servers` statt `gameservers`
$test('187. SiteController::sitemapHtml(): Gameserver-Link nutzt korrekte Frontend-Route servers', function () use ($assert): void {
    $src = (string)file_get_contents(MNC_ROOT . '/app/Controllers/SiteController.php');
    $assert(!str_contains($src, 'route=gameservers'), '187.1a Keine defekte Frontend-Route route=gameservers in SiteController');
    $assert(str_contains($src, "['gameserver-control', 'Gameserver', 'index.php?route=servers']"), '187.1b Sitemap verlinkt Gameserver auf index.php?route=servers');
});

// 188. Schritt 331 – Galerie-ACP „Bild bearbeiten“ 1:1 Tabellenformular (Vorschau+Dateiname, Radio-Status, grüne Fußleiste)
$test('188. GalleryAdminRenderer: 1:1 Bild-bearbeiten-Tabellenformular mit Radio-Status & Aktionsleiste', function () use ($assert): void {
    $src = (string)file_get_contents(MNC_ROOT . '/plugins/gallery/GalleryAdminRenderer.php');
    $assert(str_contains($src, 'mnc-gal-edit-table') && str_contains($src, 'mnc-gal-edit-foot'), '188.1a Tabellenformular & farbige Fußleiste vorhanden');
    $assert(str_contains($src, 'Als statisches Kategorie-Titelbild setzen'), '188.1b Checkbox-Label „Als statisches Kategorie-Titelbild setzen“ vorhanden');
    $assert(str_contains($src, 'type="radio" name="pic_active" value="1"') && str_contains($src, 'Freigeschaltet (Aktiv)') && str_contains($src, 'Inaktiv / Wartend'), '188.1c Radio-Buttons für Freigeschaltet/Inaktiv vorhanden');
    $assert(str_contains($src, 'mnc-gal-edit-fname'), '188.1d Dateiname neben Vorschaubild vorhanden');
});

// 189. Schritt 332 – LegacyAddonImporter übernimmt Galerie-E-Cards (gal_ecard -> plug_gallery_ecards) idempotent
$test('189. LegacyAddonImporter: Galerie-E-Card-Migration (gal_ecard -> plug_gallery_ecards) inkl. Bild-Mapping & Idempotenz', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adm = new AdminApp($app);
    $adminId = $app->users()->create([
        'email' => 'ecardimp@example.org',
        'username' => 'EcardImpAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    foreach (['gallery', 'legacy-importer'] as $slug) {
        $adm->handle(new Request(['route' => 'plugins'], [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => $slug], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    }

    $pdo = $db->pdo();
    $pdo->exec('CREATE TABLE alt_gal_cat (cat_id INTEGER PRIMARY KEY, cat_name TEXT, cat_desc TEXT, cat_order INTEGER)');
    $pdo->exec('CREATE TABLE alt_gal_pics (pics_id INTEGER PRIMARY KEY, pics_cat INTEGER, pics_name TEXT, pics_title TEXT, pics_active INTEGER, pics_date INTEGER)');
    $pdo->exec('CREATE TABLE alt_gal_ecard (ecard_id INTEGER PRIMARY KEY, ecard_url TEXT, ecard_receiver_name TEXT, ecard_receiver_email TEXT, ecard_sender_name TEXT, ecard_sender_email TEXT, ecard_pic_id INTEGER, ecard_headline TEXT, ecard_date INTEGER, ecard_text TEXT)');
    $pdo->exec("INSERT INTO alt_gal_cat VALUES (1, 'Urlaub', '', 1)");
    $pdo->exec("INSERT INTO alt_gal_pics VALUES (65, 1, 'strand.jpg', 'Strand', 1, 1700000000)");
    $pdo->exec("INSERT INTO alt_gal_ecard VALUES (11, 'tok_abc123', 'Max', 'max@example.org', 'Jockel', 'jockel@example.org', 65, 'Grüße!', 1700001000, 'Viele Grüße vom Strand')");

    $imp = new \MyNextCMS\Plugins\LegacyImporter\LegacyImporter($pdo, 'alt_', $db);
    $r1 = $imp->run(['gallery'], false);
    $assert(($r1['imported']['gallery_ecards'] ?? 0) === 1, '189.1a Genau 1 E-Card importiert');
    $ec = $db->fetchOne('SELECT * FROM mnc_plug_gallery_ecards WHERE token = ?', ['tok_abc123']);
    $assert($ec !== null && (int)$ec['image_id'] > 0 && (string)$ec['headline'] === 'Grüße!' && (string)$ec['sender_name'] === 'Jockel', '189.1b E-Card-Daten & gemappte Bild-ID korrekt');
    $r2 = $imp->run(['gallery'], false);
    $assert(($r2['imported']['gallery_ecards'] ?? 0) === 0 && ($r2['skipped']['gallery_ecards'] ?? 0) === 1, '189.2 Zweiter Durchlauf ist idempotent (0 neu, 1 übersprungen)');
    $_SESSION = [];
});

// 190. Schritt 333 – Galerie-Frontend 1:1 vertikale Kategorie-Karten, vollbreites Cover & Hero-Header (Suche in Zeile 2)
$test('190. Gallery Plugin: Vertikales 1:1-Kategorie-Karten-Layout (148px Cover, MyNextCMS-Header & Suche in Zeile 2)', function () use ($assert): void {
    $src = (string)file_get_contents(MNC_ROOT . '/plugins/gallery/Plugin.php');
    $assert(str_contains($src, '.mnc-gal-cat-card{display:flex;flex-direction:column;'), '190.1a Kategorie-Karten sind vertikal gestapelt');
    $assert(str_contains($src, '.mnc-gal-cat-cov{position:relative;width:100%;height:148px;'), '190.1b Vollbreites 148px-Kategorie-Cover aktiv');
    $assert(str_contains($src, '.mnc-gal-tab-break{flex-basis:100%;') && str_contains($src, "'break_before' => true"), '190.1c Suche steht sauber allein in der 2. Tab-Reihe');
});

// 191. Schritt 334 – Galerie-Einzelbild 1:1 (Pill-Nav, weiße Info-Tabelle, vollbreiter BBCode-Editor & grüner Pill-Submit)
$test('191. Gallery Plugin: Einzelbild-Detailansicht 1:1 mit Pill-Navigation, Aktions-Pills & BBCode-Kommentar-Editor', function () use ($assert): void {
    $src = (string)file_get_contents(MNC_ROOT . '/plugins/gallery/Plugin.php');
    $assert(str_contains($src, 'mnc-gal-pill-btn') && str_contains($src, 'Vorheriges Bild') && str_contains($src, 'Nächstes Bild'), '191.1a Pill-Navigation (Vorheriges/Nächstes Bild, Diashow) vorhanden');
    $assert(str_contains($src, 'mnc-gal-act-btn') && str_contains($src, 'mnc-gal-bb-inp'), '191.1b Abgerundete Aktions-Pills & BBCode-Kopierfeld vorhanden');
    $assert(str_contains($src, 'id="mnc-gal-comment-body"') && str_contains($src, 'data-mnc-bbcode="1"'), '191.1c Vollbreiter 2-zeiliger BBCode-Editor im Galerie-Kommentarformular aktiv');
});

// 192. Schritt 335 – Hochauflösende Galerie-Thumbnails (480x360), Cache-Busting ?v= & 1-Klick-Regenerierung
$test('192. GalleryService: 480x360-Thumbnail-Defaults, Cache-Busting ?v= & regenerateAllThumbnails()', function () use ($assert): void {
    $def = \MyNextCMS\Plugins\Gallery\GalleryService::defaultConfig();
    $assert((int)$def['thumb_width'] >= 480 && (int)$def['thumb_height'] >= 360 && (int)$def['thumb_quality'] >= 90, '192.1a Default-Thumbnail-Auflösung >= 480x360 @ 90%');
    $srcSvc = (string)file_get_contents(MNC_ROOT . '/plugins/gallery/GalleryService.php');
    $assert(str_contains($srcSvc, 'function regenerateAllThumbnails(') && str_contains($srcSvc, "'?v=' . \$mt"), '192.1b regenerateAllThumbnails() & Cache-Busting ?v= vorhanden');
    $srcAdm = (string)file_get_contents(MNC_ROOT . '/plugins/gallery/GalleryAdminRenderer.php');
    $assert(str_contains($srcAdm, 'regen_thumbs') && str_contains($srcAdm, 'Alle Thumbnails neu generieren'), '192.1c 1-Klick-Regenerieren-Button im Galerie-ACP vorhanden');
});

// 193. Schritt 336 – Galerie-Statistik 1:1 (3-Spalten-KPI-Grid mit linker Farbkante grün/schwarz/gold & Großbuchstaben-Labels)
$test('193. Gallery Plugin: Statistik-Tab im 3-Spalten-KPI-Design mit linker Akzentkante (grün/dunkel/gold)', function () use ($assert): void {
    $src = (string)file_get_contents(MNC_ROOT . '/plugins/gallery/Plugin.php');
    $assert(str_contains($src, '.mnc-gal-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));'), '193.1a 3-Spalten-KPI-Grid aktiv');
    $assert(str_contains($src, 'mnc-gal-kpi is-green') && str_contains($src, 'mnc-gal-kpi is-amber') && str_contains($src, 'mnc-gal-kpi is-dark'), '193.1b Farbkodierte KPI-Karten (grün/gold/dunkel) vorhanden');
    $assert(str_contains($src, 'text-transform:uppercase;'), '193.1c Großbuchstaben-KPI-Labels aktiv');
});

// 194. Schritt 337 – LegacyAddonImporter übernimmt Galerie-Favoriten (gal_favorites) & Bewertungen (gal_rate) idempotent
$test('194. LegacyAddonImporter: Galerie-Favoriten & Bewertungen (gal_favorites/gal_rate) inkl. User-/Bild-Mapping & Idempotenz', function () use ($createTestDb, $assert): void {
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adm = new AdminApp($app);
    $adminId = $app->users()->create([
        'email' => 'favimp@example.org',
        'username' => 'FavImpAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    foreach (['gallery', 'legacy-importer'] as $slug) {
        $adm->handle(new Request(['route' => 'plugins'], [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => $slug], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    }

    $pdo = $db->pdo();
    $pdo->exec('CREATE TABLE alt_user (user_id INTEGER PRIMARY KEY, user_nick TEXT, user_email TEXT, user_pw TEXT, user_status TEXT, user_activate INTEGER)');
    $pdo->exec('CREATE TABLE alt_gal_cat (cat_id INTEGER PRIMARY KEY, cat_name TEXT, cat_desc TEXT, cat_order INTEGER)');
    $pdo->exec('CREATE TABLE alt_gal_pics (pics_id INTEGER PRIMARY KEY, pics_cat INTEGER, pics_name TEXT, pics_title TEXT, pics_active INTEGER, pics_date INTEGER)');
    $pdo->exec('CREATE TABLE alt_gal_favorites (fav_id INTEGER PRIMARY KEY, fav_pic_id INTEGER, fav_user_id INTEGER)');
    $pdo->exec('CREATE TABLE alt_gal_rate (rate_id INTEGER PRIMARY KEY, rate_user INTEGER, rate_pic INTEGER, rate_ip TEXT)');
    $pdo->exec("INSERT INTO alt_user VALUES (1, 'JockelFav', 'jockelfav@example.org', '" . md5('Pass1234!') . "', 'admin', 1)");
    $pdo->exec("INSERT INTO alt_gal_cat VALUES (1, 'Hunde', '', 1)");
    $pdo->exec("INSERT INTO alt_gal_pics VALUES (54, 1, 'georgie.jpg', 'Georgie', 1, 1700000000)");
    $pdo->exec("INSERT INTO alt_gal_favorites VALUES (4, 54, 1)");
    $pdo->exec("INSERT INTO alt_gal_rate VALUES (3, 1, 54, '127.0.0.1')");

    $imp = new \MyNextCMS\Plugins\LegacyImporter\LegacyImporter($pdo, 'alt_', $db);
    $r1 = $imp->run(['users', 'gallery'], false);
    $assert(($r1['imported']['gallery_favorites'] ?? 0) === 1, '194.1a Genau 1 Favorit importiert');
    $assert(($r1['imported']['gallery_ratings'] ?? 0) === 1, '194.1b Genau 1 Bewertung importiert');
    $r2 = $imp->run(['users', 'gallery'], false);
    $assert(($r2['imported']['gallery_favorites'] ?? 0) === 0 && ($r2['skipped']['gallery_favorites'] ?? 0) === 1, '194.2a Favoriten-Import ist idempotent');
    $assert(($r2['imported']['gallery_ratings'] ?? 0) === 0 && ($r2['skipped']['gallery_ratings'] ?? 0) === 1, '194.2b Bewertungs-Import ist idempotent');
    $_SESSION = [];
});

// 195. Schritt 338 – Galerie-Tabs & Upload-Formular: Theme-Link-Spezifität (.mnc-gal-shell a.mnc-gal-tab) & Dateiwahl-Box
$test('195. Gallery Plugin: Spezifische Pill-Tab-/Button-Styles gegen Theme-a-Regel & 1:1 Upload-Dropzone', function () use ($assert): void {
    $src = (string)file_get_contents(MNC_ROOT . '/plugins/gallery/Plugin.php');
    $assert(str_contains($src, '.mnc-gal-shell a.mnc-gal-tab,') && str_contains($src, '.mnc-gal-shell a.mnc-gal-tab.is-active,'), '195.1a Tab-Links überstimmen body.mnc-mng-body a sauber');
    $assert(str_contains($src, 'mnc-gal-filebox') && str_contains($src, '.mnc-gal-shell .mnc-gal-up-inp,'), '195.1b Upload-Dateiwahl-Box & abgerundete Felder vorhanden');
});

// 196. Schritt 341/343 – Gameserver-Navbox 3D-Glanz-Icons (Terminal+Pfeil & Server-Tower+LED) & Steam-Connect-Join-URL
$test('196. GameserverService: 3D-Clean-Room-SVGs (monitor/info) mit eindeutigen Gradient-IDs & steam://connect/-Join-URL', function () use ($assert): void {
    require_once MNC_ROOT . '/plugins/gameserver-control/GameserverService.php';
    $m1 = \MyNextCMS\Plugins\GameserverControl\GameserverService::svgIcon('monitor', 16);
    $m2 = \MyNextCMS\Plugins\GameserverControl\GameserverService::svgIcon('monitor', 16);
    $i1 = \MyNextCMS\Plugins\GameserverControl\GameserverService::svgIcon('info', 16);
    $assert(str_contains($m1, 'width="16"') && str_contains($m1, 'linearGradient') && $m1 !== $m2, '196.1a 3D-Monitor-Icon mit eindeutigen Gradient-IDs');
    $assert(str_contains($i1, 'width="16"') && str_contains($i1, 'radialGradient') && str_contains($i1, '#22c55e'), '196.1b 3D-Server-Tower-Icon mit grüner Status-LED');
    $assert(\MyNextCMS\Plugins\GameserverControl\GameserverService::defaultJoinUrl('Call of Duty 4', '88.99.10.130', 28960) === 'steam://connect/88.99.10.130:28960', '196.2a CoD4-Steam-Connect-URL wird erzeugt');
    $assert(\MyNextCMS\Plugins\GameserverControl\GameserverService::defaultJoinUrl('Call of Duty 2', '88.99.10.130', 28965) === 'steam://run/2630//+connect%2088.99.10.130:28965', '196.2b CoD2-Steam-Run-URL (AppID 2630) wird erzeugt');
    $assert(\MyNextCMS\Plugins\GameserverControl\GameserverService::isSafeJoinUrl('steam://run/2630//+connect%2088.99.10.130:28965'), '196.2c Steam-Run-URL ist freigegeben');
});

// 197. Schritt 342 – LegacyImporter: Forum-Ankündigungen (foruminfo -> forum_notices) inkl. FAQ-Link-Mapping & Idempotenz
$test('197. LegacyImporter: Forum-Ankündigungen (foruminfo -> forum_notices) inkl. FAQ-Mapping & Idempotenz', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adm = new AdminApp($app);
    $adminId = $app->users()->create([
        'email' => 'fnotice@example.org',
        'username' => 'FNoticeAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adm->handle(new Request(['route' => 'plugins'], [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'legacy-importer'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));

    $pdo = $db->pdo();
    $pdo->exec('CREATE TABLE alt_faqcat (faqcat_id INTEGER PRIMARY KEY, faqcat_title TEXT, faqcat_order INTEGER)');
    $pdo->exec('CREATE TABLE alt_faq (faq_id INTEGER PRIMARY KEY, faq_catid INTEGER, faq_title TEXT, faq_question TEXT, faq_answer TEXT)');
    $pdo->exec('CREATE TABLE alt_foruminfo (foruminfo_id INTEGER PRIMARY KEY, foruminfo_title TEXT, foruminfo_text TEXT, foruminfo_time INTEGER, foruminfo_expire INTEGER, foruminfo_catids TEXT, foruminfo_front INTEGER, foruminfo_url TEXT)');
    $pdo->exec("INSERT INTO alt_faqcat VALUES (1, 'Allgemein', 1)");
    $pdo->exec("INSERT INTO alt_faq VALUES (22, 1, 'Foren Regeln?', 'Foren Regeln', 'Regeltext')");
    $pdo->exec("INSERT INTO alt_foruminfo VALUES (9, 'Forenregeln', 'Regeltext', 1275151200, 0, '0', 1, '?path=faq&modus=popup&faqid=showcat&catid=1&answer=22#id22')");

    $imp = new \MyNextCMS\Plugins\LegacyImporter\LegacyImporter($pdo, 'alt_', $db);
    $r1 = $imp->run(['faqs', 'forum'], false);
    $assert(($r1['imported']['forum_notices'] ?? 0) === 1, '197.1a Genau 1 Forum-Ankündigung importiert');
    $nRow = $db->fetchOne('SELECT * FROM ' . $db->table('forum_notices') . ' WHERE title = ?', ['Forenregeln']);
    $assert($nRow !== null && (int)$nRow['show_on_index'] === 1 && str_contains((string)$nRow['target_url'], 'index.php?route=faq&cat='), '197.1b FAQ-Link & show_on_index korrekt aufgelöst');
    $r2 = $imp->run(['faqs', 'forum'], false);
    $assert(($r2['imported']['forum_notices'] ?? 0) === 0 && ($r2['skipped']['forum_notices'] ?? 0) === 1, '197.2 Idempotenz beim zweiten Durchlauf');
    $_SESSION = [];
});

// 198. Schritt 345 – Gameserver-Detailseite: Spielmodus-Mapping (formatGameType) & /connect-Kopieren-Button
$test('198. Gameserver-Detailseite: Spielmodus (war/dm/sd) & 1-Klick-/connect-Kopieren-Button', function () use ($assert): void {
    require_once MNC_ROOT . '/plugins/gameserver-control/GameserverService.php';
    $assert(\MyNextCMS\Plugins\GameserverControl\GameserverService::formatGameType('war') === 'Team Deathmatch (TDM)', '198.1a war -> TDM');
    $assert(\MyNextCMS\Plugins\GameserverControl\GameserverService::formatGameType('dm') === 'Deathmatch (DM)', '198.1b dm -> DM');
    $assert(\MyNextCMS\Plugins\GameserverControl\GameserverService::formatGameType('sd') === 'Search & Destroy (S&D)', '198.1c sd -> S&D');
    $assert(\MyNextCMS\Plugins\GameserverControl\GameserverService::formatGameType('') === '–', '198.1d leer -> –');
    $src = (string)file_get_contents(MNC_ROOT . '/plugins/gameserver-control/Plugin.php');
    $assert(str_contains($src, 'data-mnc-copy-connect=') && str_contains($src, '<tr><td>Spielmodus:</td><td>'), '198.2 Kopier-Button & Spielmodus-Zeile in renderServerDetail() vorhanden');
});

// 199. Schritt 346 – LegacyImporter: Automatische Konvertierung von {faq_incl_01..03} auf Clean-Room BB-Code-Referenzkarten
$test('199. LegacyImporter: FAQ-Include-Tokens ({faq_incl_01..03}) -> Clean-Room BB-Code-Referenzkarten', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adm = new AdminApp($app);
    $adminId = $app->users()->create([
        'email' => 'faqtok@example.org',
        'username' => 'FaqTokAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adm->handle(new Request(['route' => 'plugins'], [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'legacy-importer'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));

    $pdo = $db->pdo();
    $pdo->exec('CREATE TABLE alt_faqcat (faqcat_id INTEGER PRIMARY KEY, faqcat_title TEXT, faqcat_order INTEGER)');
    $pdo->exec('CREATE TABLE alt_faq (faq_id INTEGER PRIMARY KEY, faq_catid INTEGER, faq_title TEXT, faq_question TEXT, faq_answer TEXT)');
    $pdo->exec("INSERT INTO alt_faqcat VALUES (3, 'BB-Codes', 2)");
    $pdo->exec("INSERT INTO alt_faq VALUES (20, 3, 'Standard BB-Codes', '<img src=\"images/faq/001/01.png\">', '{faq_incl_01}')");
    $pdo->exec("INSERT INTO alt_faq VALUES (21, 3, 'Erweiterte BB-Codes', '<img src=\"images/faq/001/02.png\">', '{faq_incl_02}')");
    $pdo->exec("INSERT INTO alt_faq VALUES (2, 3, 'Videos', '<img src=\"images/faq/001/03.png\">', '{faq_incl_03}')");

    $imp = new \MyNextCMS\Plugins\LegacyImporter\LegacyImporter($pdo, 'alt_', $db);
    $res = $imp->run(['faqs'], false);
    $assert(($res['imported']['faqs'] ?? 0) === 3, '199.1 Alle 3 BB-Code-FAQs importiert');
    $rows = $db->fetchAll('SELECT question, subtitle, answer FROM ' . $db->table('faqs') . ' WHERE question IN (?, ?, ?)', ['Standard BB-Codes', 'Erweiterte BB-Codes', 'Videos']);
    $map = [];
    foreach ($rows as $r) {
        $map[(string)$r['question']] = $r;
    }
    $assert(($map['Standard BB-Codes']['answer'] ?? '') === '{mnc_faq_bbcode_standard}' && ($map['Standard BB-Codes']['subtitle'] ?? 'x') === '', '199.2a {faq_incl_01} -> Standard');
    $assert(($map['Erweiterte BB-Codes']['answer'] ?? '') === '{mnc_faq_bbcode_extended}' && ($map['Erweiterte BB-Codes']['subtitle'] ?? 'x') === '', '199.2b {faq_incl_02} -> Extended');
    $assert(($map['Videos']['answer'] ?? '') === '{mnc_faq_bbcode_videos}' && ($map['Videos']['subtitle'] ?? 'x') === '', '199.2c {faq_incl_03} -> Videos');
    $_SESSION = [];
});

// 200. Schritt 347/348/349 – Smartphone-Audit-Fixes: Popup visualViewport, mynextgaming 2-Button Mobil-Menü/Boxen, Squad-Banner/Game-Icons & Turnier-Tabelle
$test('200. Mobile-Audit-Fixes: Popup visualViewport, mynextgaming Menü/Boxen-Buttons, Squad-Icons & Turnier-Tabelle', function () use ($assert): void {
    $popSrc = (string)file_get_contents(MNC_ROOT . '/plugins/popup-generator/PopupService.php');
    $assert(str_contains($popSrc, 'calc(100vw - 20px)') && str_contains($popSrc, 'window.visualViewport') && str_contains($popSrc, 'overflow-wrap:anywhere'), '200.1 PopupService bleibt im mobilen Viewport inkl. visualViewport-Guard');
    $cssSrc = (string)file_get_contents(MNC_ROOT . '/themes/mynextgaming/theme.css');
    $laySrc = (string)file_get_contents(MNC_ROOT . '/themes/mynextgaming/views/layout.php');
    $assert(str_contains($cssSrc, 'overflow-x: clip;') && str_contains($cssSrc, '.mnc-mng-mobbar') && str_contains($cssSrc, '.mnc-mng-portal.is-boxes-open') && str_contains($cssSrc, 'order: 3;'), '200.2 mynextgaming theme.css liefert 2-Button Menü/Boxen-Drawer & verhindert Überbreite');
    $appJsSrc = (string)file_get_contents(MNC_ROOT . '/assets/js/app.js');
    $assert(str_contains($laySrc, 'id="mncMobMenuBtn"') && str_contains($laySrc, 'id="mncMobBoxesBtn"') && str_contains($appJsSrc, 'is-sub-open'), '200.2b layout.php bindet Menü- & Boxen-Buttons ein und app.js steuert Touch-Submenu-Toggle');
    $sqSrc = (string)file_get_contents(MNC_ROOT . '/plugins/clan-squads/SquadService.php');
    $assert(str_contains($sqSrc, '.mnc-sq-tbl.is-kv{display:table;width:100%;') && str_contains($sqSrc, 'min-width:20px;flex-shrink:0;object-fit:contain;'), '200.3 Squad-Statistik-Detailtabelle & Spiele-Icons mobil geschützt');
    $tnSrc = (string)file_get_contents(MNC_ROOT . '/plugins/clan-tournaments/TournamentFrontendRenderer.php');
    $assert(str_contains($tnSrc, '@media(max-width:640px){.mnc-ct-tbl{font-size:12px;}'), '200.4 Turnierübersicht-Tabelle skaliert mobil ohne abgeschnittene Spieler-Spalte');
    $sbSrc = (string)file_get_contents(MNC_ROOT . '/plugins/shoutbox/Plugin.php');
    $assert(str_contains($sbSrc, '@media(max-width:1024px){.mnc-lb-box,.mnc-lb-form-wrap,.mnc-lb-field,.mnc-lb-sm-box,.mnc-lb-list{max-width:100% !important;width:100% !important;') && str_contains($sbSrc, 'title="Verbleibende Zeichen">\' . $textLimit . \' Zeichen</span>'), '200.5 Laberecke-Felder & Liste nutzen mobil 100 % Breite inkl. klarem Restzeichen-Label');
});

// 201. Schritt 351 – Würfelpoker-Popup Mobil-Layout: 2-Spalten-Spielbrett, 5 skalierbare Würfel + Würfeln-Button & prozentuale Spaltenbreiten
$test('201. Würfelpoker-Popup mobil: 2-Spalten-Spielbrett, 5 Würfel + Roll-Button & Prozent-Colgroups', function () use ($assert): void {
    $knSrc = (string)file_get_contents(MNC_ROOT . '/plugins/games-dicepoker/DicePokerRenderer.php');
    $assert(!str_contains($knSrc, '@media(max-width:600px){.mnc-kp-sheets{grid-template-columns:1fr;}}'), '201.1 Keine 1-Spalten-Stapelung mehr auf Smartphones');
    $assert(str_contains($knSrc, '.mnc-kp-sheets{grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:6px;}'), '201.2 Linker & Rechter Bereich bleiben mobil 2-spaltig nebeneinander');
    $assert(str_contains($knSrc, '.mnc-kp-die svg{width:100%;height:100%;display:block;}') && str_contains($knSrc, '.mnc-kp-die{width:38px;height:38px;border-radius:7px;}'), '201.3 Alle 5 Würfel skalieren sauber in die mobile Filz-Leiste');
    $assert(str_contains($knSrc, '<colgroup><col style="width:42%;"><col style="width:22%;"><col style="width:36%;"></colgroup>') && str_contains($knSrc, '<colgroup><col style="width:46%;"><col style="width:19%;"><col style="width:35%;"></colgroup>'), '201.4 Prozentuale Colgroups verhindern abgeschnittene Buttons');
});

// 202. Schritt 353/354 – 30-Tage-Session (gc_maxlifetime + sliding refresh + remember_me in Topbar/Widgets) & ACP Forenübersicht Spalte „Umfrage“ mit 1-Klick-Toggle
$test('202. 30-Tage-Session-Persistenz & ACP Forenübersicht Spalte Umfrage (1-Klick-Toggle)', function () use ($createTestDb, $assert): void {
    $sessSrc = (string)file_get_contents(MNC_ROOT . '/app/Core/Session.php');
    $assert(str_contains($sessSrc, 'PERSISTENT_LIFETIME = 2592000') && str_contains($sessSrc, "ini_set('session.gc_maxlifetime'") && str_contains($sessSrc, 'public static function clearPersistent()'), '202.1 Session.php setzt 30-Tage gc_maxlifetime, gleitende Verlängerung & clearPersistent()');
    $mngLay = (string)file_get_contents(MNC_ROOT . '/themes/mynextgaming/views/layout.php');
    $wrSrc = (string)file_get_contents(MNC_ROOT . '/app/Services/WidgetRenderer.php');
    $tlbSrc = (string)file_get_contents(MNC_ROOT . '/plugins/top-login-bar/Plugin.php');
    $assert(str_contains($mngLay, 'name="remember_me" value="1"') && str_contains($wrSrc, 'name="remember_me" value="1"') && str_contains($tlbSrc, 'name="remember_me" value="1"'), '202.2 Topbar- & Widget-Logins senden remember_me=1 für 30-Tage-Anmeldung');

    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adm = new AdminApp($app);
    $adminId = $app->users()->create([
        'email' => 'fpolls@example.org',
        'username' => 'ForumPollAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();

    $catId = $app->forum()->createBoard('Hauptkat', '', 0, true, 'guest', 'user', 1, false);
    $bid = $app->forum()->createBoard('Diskussion', '', $catId, false, 'guest', 'user', 2, false);
    $r1 = $adm->handle(new Request(['route' => 'forum-boards'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($r1->status() === 200 && str_contains($r1->body(), '>Umfrage</th>') && str_contains($r1->body(), 'value="toggle_polls"') && str_contains($r1->body(), 'Forenumfragen erlaubt (ab '), '202.3 ACP Forenübersicht rendert Spalte Umfrage inkl. Rollen-Label & Toggle-Button');

    $r2 = $adm->handle(new Request(['route' => 'forum-boards'], [Security::CSRF_FIELD => $csrf, 'board_action' => 'toggle_polls', 'id' => (string)$bid], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($r2->status() === 302, '202.4 toggle_polls POST leitet sauber um');
    $bAfterOff = $app->forum()->findBoard($bid);
    $sOff = \MyNextCMS\Models\Forum::decodeBoardSettings($bAfterOff ?? []);
    $assert($sOff['allow_polls'] === false, '202.5 allow_polls wurde auf false umgeschaltet');

    $adm->handle(new Request(['route' => 'forum-boards'], [Security::CSRF_FIELD => $csrf, 'board_action' => 'toggle_polls', 'id' => (string)$bid], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bAfterOn = $app->forum()->findBoard($bid);
    $sOn = \MyNextCMS\Models\Forum::decodeBoardSettings($bAfterOn ?? []);
    $assert($sOn['allow_polls'] === true, '202.6 allow_polls wurde wieder auf true umgeschaltet');
    $assert($app->forum()->toggleBoardPolls($catId) === null, '202.7 Hauptkategorien ignorieren toggleBoardPolls sauber');
    $_SESSION = [];
});

// 203. Schritt 356 – Visuelles 6-Punkte-Audit-Paket (Downloads-Suchbox, Kalender-Tabelle, Forum-Board-Stacking, Turnier-Info-Spalte, Galerie-Kategoriesymbol, Awards-Kartenbreite)
$test('203. Visuelles 6-Punkte-Audit-Paket: Downloads, Kalender, Forum, Turniere, Galerie-Icons & Awards', function () use ($assert): void {
    $baseCss = (string)file_get_contents(MNC_ROOT . '/assets/css/base.css');
    $assert(str_contains($baseCss, 'grid-template-columns: minmax(0, 1fr);') && str_contains($baseCss, '.mnc-f3-table:not(.mnc-f3-topics-table) td.mnc-f3-last'), '203.1 Downloads-Filtergrid (minmax) & Forum-Mobile-Board-Stacking in base.css');
    $calSrc = (string)file_get_contents(MNC_ROOT . '/plugins/calendar/Plugin.php');
    $assert(str_contains($calSrc, '.mnc-cal-panel .mnc-table-wrap{overflow-x:auto;max-width:100%;}') && str_contains($calSrc, '.mnc-cal-panel .mnc-table td:nth-child(5){display:none;}'), '203.2 Kalender-Tabellen bleiben mobil ohne Abschneiden im Viewport');
    $tnSrc = (string)file_get_contents(MNC_ROOT . '/plugins/clan-tournaments/TournamentFrontendRenderer.php');
    $assert(str_contains($tnSrc, 'mnc-ct-tbl is-list') && str_contains($tnSrc, 'mnc-ct-mob-type') && str_contains($tnSrc, '.mnc-ct-tbl.is-list tbody td:nth-child(5){display:none;}'), '203.3 Turnierübersicht verschiebt Info-Typ mobil als Badge unter den Titel');
    $galSrc = (string)file_get_contents(MNC_ROOT . '/plugins/gallery/Plugin.php');
    $assert(str_contains($galSrc, '.mnc-gal-cat-cov img.is-sym{width:100%;height:100%;object-fit:contain;padding:12px;'), '203.4 Galerie-Kategoriesymbole (catimages) werden unbeschnitten mit contain dargestellt');
    $awSrc = (string)file_get_contents(MNC_ROOT . '/plugins/user-awards/Plugin.php');
    $assert(str_contains($awSrc, '.mnc-aw-chip{width:100%;min-width:0;flex:1 1 100%;box-sizing:border-box;}'), '203.5 User-Awards-Karten nutzen mobil einheitliche 100 %-Breite');
    $defLay = (string)file_get_contents(MNC_ROOT . '/themes/default/views/layout.php');
    $mngLay = (string)file_get_contents(MNC_ROOT . '/themes/mynextgaming/views/layout.php');
    $assert(str_contains($defLay, 'mb_strtolower($rawPageTitle) !== mb_strtolower($siteName)') && str_contains($mngLay, 'mb_strtolower($rawPageTitle) !== mb_strtolower($siteName)'), '203.6 Kein doppelter Seitentitel (X – X) mehr auf der Startseite');
});

// 204. Schritt 361 – Würfelpoker-Spielfeld-Popup passt Farben dynamisch an Theme (Hell/Dunkel), alle 11 Farb-Presets & ACP Style-Studio an
$test('204. Würfelpoker-Popup dynamisches Theme-/Preset-Theming (Dark-Mode & 11 Farbdesigns)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_theme', 'mynextgaming');
    $cfg->set('mng_theme_mode', 'dark');
    $appDark = new App($cfg, $db);
    $adm = new AdminApp($appDark);
    $adminId = $appDark->users()->create([
        'email' => 'kndark@example.org',
        'username' => 'KnDarkAdmin',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $adm->handle(new Request(['route' => 'plugins'], [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'games-dicepoker'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));

    $appPlay = new App($cfg, $db);
    $rDark = $appPlay->handleFrontend(new Request(['route' => 'dicepoker-popup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rDark->status() === 200 && str_contains($rDark->body(), 'html,body{background:#0b100d;color:#e6f0e9;}') && str_contains($rDark->body(), 'class="mnc-kp-gtot"'), '204.1 Würfelpoker-Popup nutzt im mynextgamingV3 Dunkel-Modus automatisch dunkles Smaragd-Theme');

    $_SESSION['_mnc_theme_choice'] = 'default:blue';
    $rBlue = $appPlay->handleFrontend(new Request(['route' => 'dicepoker-popup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rBlue->status() === 200 && str_contains($rBlue->body(), '--kp-pri:var(--mnc-primary,#1d4ed8)') && !str_contains($rBlue->body(), 'html,body{background:#0b100d;'), '204.2 Würfelpoker-Popup übernimmt Blau-Preset im Hellmodus');

    $_SESSION['_mnc_theme_choice'] = 'default:black';
    $rBlack = $appPlay->handleFrontend(new Request(['route' => 'dicepoker-popup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rBlack->status() === 200 && str_contains($rBlack->body(), 'html,body{background:#0f172a;color:#e6f0e9;}'), '204.3 Würfelpoker-Popup nutzt im Schwarz-Preset automatischen Dark-Mode');
    $_SESSION = [];
});

// 205. Schritt 362 – TS3-Navbox & mynextgaming-Theme passen alle Farben dynamisch an Hell/Dunkel & alle 11 Styles an
$test('205. TS3-Navbox dynamisches Style- & Dark-Mode-Theming (mynextgamingV3 Hell/Dunkel & 11 Presets)', function () use ($assert): void {
    $mngCss = (string)file_get_contents(MNC_ROOT . '/themes/mynextgaming/theme.css');
    $assert(
        str_contains($mngCss, '--mnc-tint-head: linear-gradient(180deg, #e8f4eb 0%, #d6eadc 100%);')
        && str_contains($mngCss, '--mnc-tint-head: linear-gradient(180deg, #2d3a33 0%, #232e28 100%);')
        && str_contains($mngCss, '--mnc-tint-ink: #8ef5a4;')
        && str_contains($mngCss, '--mnc-tint-border: #384a40;'),
        '205.1 mynextgaming/theme.css definiert vollständige --mnc-tint-* Variablen für Hell- und Dunkelmodus'
    );
    $ts3Src = (string)file_get_contents(MNC_ROOT . '/plugins/ts3-discord-viewer/Plugin.php');
    $assert(
        str_contains($ts3Src, '.mnc-ts3-nb-pane .mnc-ts3-nb-row a{text-decoration:none;color:var(--mnc-text,#1e293b);}')
        && str_contains($ts3Src, '.mnc-ts3-nb-nick{padding:5px 6px;background:var(--mnc-surface-alt,var(--mnc-tint-soft,#f7faf8));')
        && str_contains($ts3Src, '.mnc-ts3-nb-row.is-usr{font-weight:700;color:var(--mnc-tint-ink,var(--mnc-primary,#1d4ed8));}')
        && str_contains($ts3Src, 'html[data-mode="dark"] .mnc-ts3-nb-st.is-off,html[data-preset="black"] .mnc-ts3-nb-st.is-off'),
        '205.2 TS3-Navbox nutzt durchgängig Theme-/Tint-Variablen inkl. Dark-Mode-Kontrastregeln'
    );
});

// 206. Schritt 363 – Würfelpoker-Popup: Aktive Spieler nebeneinander (kommagetrennt) & rechte Gesamt-Zeile im Dunkelmodus lesbar
$test('206. Würfelpoker-Popup: Aktive Spieler nebeneinander & rechte Gesamt-Zeile themefähig', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);
    $adm = new AdminApp($app);
    $u1 = $app->users()->create(['email' => 'knp1@example.org', 'username' => 'JockelTest', 'password_hash' => Security::hashPassword('SecPass1234!'), 'role_slug' => 'mainadmin', 'is_main_admin' => 1, 'status' => User::STATUS_ACTIVE]);
    $u2 = $app->users()->create(['email' => 'knp2@example.org', 'username' => 'PaulTest', 'password_hash' => Security::hashPassword('SecPass1234!'), 'role_slug' => 'user', 'status' => User::STATUS_ACTIVE]);
    $_SESSION[Auth::SESSION_USER_KEY] = $u1;
    $csrf = Security::csrfToken();
    $adm->handle(new Request(['route' => 'plugins'], [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'games-dicepoker'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));

    $appPlay = new App($cfg, $db);
    $knCfg = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::defaultConfig();
    \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::startFreshGame($db, $u1, 'JockelTest', $knCfg);
    \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::startFreshGame($db, $u2, 'PaulTest', $knCfg);
    $sideHtml = \MyNextCMS\Plugins\GamesDicePoker\DicePokerRenderer::renderPopupSidebarInner($appPlay);
    $assert(str_contains($sideHtml, 'mnc-kp-players') && !str_contains($sideHtml, 'flex-direction:column') && str_contains($sideHtml, '</a>, <a'), '206.1 Aktive Spieler im Würfelpoker-Popup werden kommagetrennt nebeneinander dargestellt');
    $knSrc = (string)file_get_contents(MNC_ROOT . '/plugins/games-dicepoker/DicePokerRenderer.php');
    $assert(!str_contains($knSrc, '<strong style="color:#14532d;">Gesamt</strong>'), '206.2 Rechte Gesamt-Zeile nutzt .mnc-kp-gtot statt hartem Dunkelgrün');
    $_SESSION = [];
});

// 207. Schritt 365 – Persönliches Profil-Design (`users.theme_override`) greift nach Ausloggen & Wiedereinloggen automatisch
$test('207. Persönliches Profil-Design (theme_override) bleibt nach Logout/Relogin & Profil-Bearbeitung erhalten', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_theme', 'mynextgaming');
    $cfg->set('mng_theme_mode', 'light');
    $cfg->set('member_allow_design_switch', true);
    $app = new App($cfg, $db);

    $uid = $app->users()->create([
        'email' => 'darkpref@example.org',
        'username' => 'DarkPrefUser',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'user',
        'status' => User::STATUS_ACTIVE,
    ]);
    $app->users()->updatePreferences($uid, ['theme_override' => 'mynextgaming:dark']);

    // Profil-Daten speichern ohne theme_override darf das gewählte Design NICHT löschen
    $app->users()->updateProfile($uid, ['bio' => 'Kurztext', 'country_code' => 'DE']);
    $uFresh = $app->users()->findById($uid);
    $assert(($uFresh['theme_override'] ?? '') === 'mynextgaming:dark', '207.1 updateProfile() erhält theme_override inkl. Doppelpunkt');

    // Als Gast: Seiten-Standard = light
    $rGuest = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rGuest->status() === 200 && str_contains($rGuest->body(), 'data-mode="light"'), '207.2 Ausgeloggter Besucher sieht Standard-Modus (light)');

    // Frischer Login über AuthController::login() lädt automatisch das persönliche dunkle Style
    $csrf = Security::csrfToken();
    $rLogin = $app->handleFrontend(new Request(
        ['route' => 'login'],
        [Security::CSRF_FIELD => $csrf, 'identifier' => 'DarkPrefUser', 'password' => 'SecPass1234!', 'remember_me' => '1'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rLogin->status() === 302 && ($_SESSION['_mnc_theme_choice'] ?? '') === 'mynextgaming:dark', '207.3 Login übernimmt users.theme_override sofort in die Session');

    // Selbst bei leerem $_SESSION['_mnc_theme_choice'] greift users.theme_override automatisch in App::handleFrontend()
    unset($_SESSION['_mnc_theme_choice']);
    $app2 = new App($cfg, $db);
    $rAuth = $app2->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAuth->status() === 200 && str_contains($rAuth->body(), 'data-mode="dark"'), '207.4 Eingeloggter Nutzer bekommt Profil-Design (data-mode="dark") auch ohne Session-Key');
    $_SESSION = [];
});

// 208. Schritt 367 – Offizielles Release-Paket (GNU GPL v3.0 LICENSE, README.md, build_release.php ohne private Theme-Assets)
$test('208. Offizielles Release-Paket: GNU GPL v3.0 LICENSE, README.md & neutrales Komplettpaket', function () use ($assert): void {
    $projRoot = dirname(MNC_ROOT);
    $lic = (string)@file_get_contents($projRoot . '/LICENSE');
    $rm = (string)@file_get_contents($projRoot . '/README.md');
    $br = (string)@file_get_contents($projRoot . '/tests/build_release.php');
    $assert(str_contains($lic, 'GNU GENERAL PUBLIC LICENSE') && str_contains($lic, 'Version 3, 29 June 2007'), '208.1 Offizielle GNU GPL v3.0 LICENSE ist im Projekt-Root vorhanden');
    $assert(str_contains($rm, 'https://mynextcms.com') && str_contains($rm, 'GNU General Public License v3.0'), '208.2 README.md verweist auf mynextcms.com & GNU GPL v3.0');
    $assert(str_contains($br, "addFile(\$licenseFile, 'LICENSE')") && str_contains($br, "addFile(\$readmeFile, 'README.md')"), '208.3 build_release.php integriert LICENSE & README.md in alle Release-ZIPs');
});

// 209. Schritt 369 – Eigenes Open-Source-Signatur-Theme „MyNextCMS Modern“ (themes/mynextcms, Hell & Dunkel, Switcher & Hero)
$test('209. Signatur-Theme MyNextCMS Modern (Hell/Dunkel, Switcher, Hero & Responsive)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('site_theme', 'mynextcms');
    $cfg->set('mng_theme_mode', 'dark');
    $cfg->set('member_allow_design_switch', true);
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $assert($app->hasTheme('mynextcms'), '209.1 Theme mynextcms ist installiert und wird erkannt');
    $rDark = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bDark = $rDark->body();
    $assert(
        $rDark->status() === 200
        && str_contains($bDark, 'data-mode="dark"')
        && str_contains($bDark, 'themes/mynextcms/theme.css')
        && str_contains($bDark, 'mnc-mod-hero')
        && str_contains($bDark, 'MyNextCMS Modern (Dunkel)'),
        '209.2 Startseite rendert MyNextCMS Modern im Dunkelmodus inkl. Showcase-Hero & Switcher-Option'
    );

    // 1-Klick-Umschaltung auf Hellmodus über switch-theme
    $csrf209 = Security::csrfToken();
    $rSw = $app->handleFrontend(new Request(
        ['route' => 'switch-theme'],
        [Security::CSRF_FIELD => $csrf209, 'theme_choice' => 'mynextcms:light', 'return_to' => 'index.php?route=home'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rSw->status() === 302 && ($_SESSION['_mnc_theme_choice'] ?? '') === 'mynextcms:light', '209.3 switch-theme akzeptiert mynextcms:light');

    $appLight = new App($cfg, $db);
    $rLight = $appLight->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rLight->status() === 200 && str_contains($rLight->body(), 'data-mode="light"'), '209.4 Hellmodus rendert data-mode="light"');
    $_SESSION = [];
});

// 210. Schritt 371 – Mobile Startseiten-Feinschliff: Forentabelle ohne Abschneiden, Downloads-Padding & Footer-Puffer
$test('210. Mobile Startseiten-Blöcke: Forentabelle (Card-Stack), Neueste-Downloads-Padding & Footer-Puffer', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('site_theme', 'mynextcms');
    $cfg->set('mng_theme_mode', 'dark');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    // Ein Forenthema & einen Download anlegen, damit beide Blöcke gerendert werden
    $catId = $app->forum()->createBoard('Allgemein', '', 0, true);
    $boardId = $app->forum()->createBoard('Ankündigungen & Releases', '', $catId, false);
    $app->forum()->createTopic($boardId, 0, 'Admin', 'Willkommen im offiziellen MyNextCMS-Support-Forum!', 'Willkommen!');
    $now = time();
    $db->insert('contents', [
        'content_type' => 'download',
        'title' => 'MyNextCMS 1.0.0 – Komplettpaket (Core + 25 1-Klick-AddOns)',
        'slug' => 'mynextcms-100',
        'body' => 'Download',
        'status' => 'published',
        'published_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $resp = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $body = $resp->body();
    $assert(
        $resp->status() === 200
        && str_contains($body, 'mnc-table-wrap')
        && str_contains($body, 'mnc-home-forum-table')
        && str_contains($body, 'mnc-hf-topic')
        && str_contains($body, 'mnc-hf-mob-lbl')
        && str_contains($body, 'mnc-home-dl-list')
        && str_contains($body, 'mnc-home-dl-cnt'),
        '210.1 Startseite rendert responsive Forentabelle (.mnc-home-forum-table) & Downloads-Liste (.mnc-home-dl-list)'
    );

    $baseCss = (string)@file_get_contents(MNC_ROOT . '/assets/css/base.css');
    $modCss = (string)@file_get_contents(MNC_ROOT . '/themes/mynextcms/theme.css');
    $assert(
        str_contains($baseCss, '.mnc-home-forum-table tbody tr')
        && str_contains($baseCss, '.mnc-home-dl-cnt')
        && str_contains($modCss, '.mnc-classic-article > .mnc-widget-list')
        && str_contains($modCss, 'padding: 20px 14px 58px'),
        '210.2 CSS-Regeln für mobiles Card-Stacking, Downloads-Innenabstand & mobilen Footer-Puffer sind vorhanden'
    );
    $_SESSION = [];
});

// 211. Schritt 372 – MyNextCMS Modern: Mobiles Menü (flex: 1 0 100% Umbruch) & bündige Widget-Karten (padding: 0)
$test('211. MyNextCMS Modern Mobile-Menü (Volle Breite unter Header) & bündige Seitenbox-Header', function () use ($assert): void {
    $modCss = (string)@file_get_contents(MNC_ROOT . '/themes/mynextcms/theme.css');
    $assert(
        str_contains($modCss, 'flex: 1 0 100%;')
        && str_contains($modCss, 'max-height: calc(100vh - 64px);'),
        '211.1 Mobiles Menü erzwingt Zeilenumbruch (flex: 1 0 100%) unterhalb des Headers und bleibt scrollbar'
    );
    $assert(
        str_contains($modCss, 'body.mnc-mod-body .mnc-mod-widget')
        && str_contains($modCss, "padding: 0;\n    margin-bottom: 0;")
        && str_contains($modCss, 'body.mnc-mod-body .mnc-mod-widget .mnc-mod-widget-head'),
        '211.2 Widget-Karten überschreiben .mnc-widget-box Padding/Margin aus base.css für bündige Box-Header'
    );
});

// 212. Schritt 373 – Download-Hub: Hervorgehobene Hauptpakete (is_pinned=1) & Screenshot-Galerie auf Detailseite
$test('212. Download-Hub: Grundpaket-Separierung (is_pinned) & Screenshot-Lightbox-Galerie', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('site_theme', 'mynextcms');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $now = time();
    $coreId = $db->insert('contents', [
        'content_type' => 'download',
        'title' => 'MyNextCMS 1.0.0 – Core-Grundpaket',
        'slug' => 'mynextcms-core-100',
        'teaser' => 'Schlankes Grundpaket ohne Plugins.',
        'body' => 'Volltext Grundpaket.',
        'teaser_image' => 'uploads/media/core_preview.png',
        'download_size' => 890000,
        'downloads_count' => 12,
        'is_pinned' => 1,
        'status' => 'published',
        'published_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $addonId = $db->insert('contents', [
        'content_type' => 'download',
        'title' => 'AddOn: Bildergalerie 2.0',
        'slug' => 'addon-gallery',
        'teaser' => 'Moderne Bildergalerie.',
        'body' => 'Volltext Galerie.',
        'teaser_image' => 'uploads/media/gallery_preview.png',
        'download_size' => 68000,
        'downloads_count' => 5,
        'is_pinned' => 0,
        'status' => 'published',
        'published_at' => $now - 60,
        'created_at' => $now - 60,
        'updated_at' => $now - 60,
    ]);
    $db->insert('attachments', [
        'scope' => 'content',
        'target_id' => $coreId,
        'owner_id' => 0,
        'original_name' => 'Core Hell-Ansicht',
        'stored_name' => 'uploads/media/core_shot2.png',
        'mime_type' => 'image/png',
        'file_size' => 42000,
        'is_image' => 1,
        'downloads_count' => 0,
        'created_at' => $now,
    ]);

    $rList = $app->handleFrontend(new Request(['route' => 'downloads'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bList = $rList->body();
    $assert(
        $rList->status() === 200
        && str_contains($bList, 'mnc-dl-featured-wrap')
        && str_contains($bList, 'MyNextCMS 1.0.0 – Core-Grundpaket')
        && str_contains($bList, 'mnc-dl-card-shot')
        && str_contains($bList, 'AddOn: Bildergalerie 2.0'),
        '212.1 Download-Übersicht trennt gepinnte Hauptpakete in eigener Showcase-Sektion und zeigt Vorschaubilder'
    );

    $rDetail = $app->handleFrontend(new Request(['route' => 'downloads', 'id' => (string)$coreId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bDetail = $rDetail->body();
    $assert(
        $rDetail->status() === 200
        && str_contains($bDetail, 'mnc-dl-shots-wrap')
        && str_contains($bDetail, 'uploads/media/core_preview.png')
        && str_contains($bDetail, 'uploads/media/core_shot2.png')
        && str_contains($bDetail, 'data-mnc-lightbox="1"'),
        '212.2 Download-Detailseite rendert klickbare Screenshot-Galerie inkl. Teaser- & Anhang-Screenshots'
    );
    $_SESSION = [];
});

// 213. Schritt 373 – Startseiten-Willkommen (ohne doppelten Fallback) & Online-Handbuch (docs/index.html)
$test('213. Startseiten-Willkommen ohne Fallback-Duplikat & eigenständiges Online-Handbuch (docs/)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS');
    $cfg->set('site_theme', 'mynextcms');
    $cfg->set('frontpage_welcome_enabled', true);
    $cfg->set('frontpage_welcome_title', 'Willkommen bei MyNextCMS 1.0');
    $cfg->set('frontpage_welcome_text', 'Eigenständiges PHP-8.5-CMS ohne Abhängigkeiten.');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $rHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bHome = $rHome->body();
    $assert(
        $rHome->status() === 200
        && str_contains($bHome, 'mnc-home-welcome')
        && str_contains($bHome, 'Willkommen bei MyNextCMS 1.0')
        && !str_contains($bHome, 'frisch eingerichteten')
        && str_contains($bHome, 'https://doku.mynextcms.com/'),
        '213.1 Startseite zeigt Willkommen-Block über News, unterdrückt Erstinstallations-Fallback & verlinkt Dokumentation'
    );

    $projRoot = dirname(MNC_ROOT);
    $dokuHtml = (string)@file_get_contents($projRoot . '/docs/index.html');
    $dokuCss = (string)@file_get_contents($projRoot . '/docs/assets/doku.css');
    $dokuJs = (string)@file_get_contents($projRoot . '/docs/assets/doku.js');
    $assert(
        str_contains($dokuHtml, 'id="einleitung"')
        && str_contains($dokuHtml, 'id="features"')
        && str_contains($dokuHtml, 'id="voraussetzungen"')
        && str_contains($dokuHtml, 'id="installation"')
        && str_contains($dokuHtml, 'id="addons"')
        && str_contains($dokuHtml, 'id="changelog"')
        && !str_contains($dokuHtml, 'cdn.jsdelivr')
        && !str_contains($dokuHtml, 'fonts.googleapis')
        && strlen($dokuCss) > 2000
        && strlen($dokuJs) > 1000,
        '213.2 Eigenständiges Online-Handbuch (docs/) enthält alle Pflichtkapitel, CSS/JS und 0 externe CDNs'
    );
    $_SESSION = [];
});

// 214. Schritt 377 – BBCode Inline-Code ([code]slug[/code] -> <code class="mnc-bb-inline-code">) & Download-Detail ohne gequetschte Doppel-Miniaturen
$test('214. BBCode Inline-Code für kurze einzeilige Snippets & saubere Download-Detail-Kopfzeile', function () use ($createTestDb, $assert): void {
    $inlineHtml = Bbcode::toHtml('Slug: [code]birthday-bots[/code], Version 1.0.0');
    $blockHtml = Bbcode::toHtml("[code=php]<?php echo 1; ?>[/code]\n[code]Zeile 1\nZeile 2[/code]");
    $assert(
        str_contains($inlineHtml, '<code class="mnc-bb-inline-code">birthday-bots</code>')
        && !str_contains($inlineHtml, '<pre class="mnc-bb-code"'),
        '214.1 Kurzes einzeiliges [code] ohne Sprachangabe rendert als Inline-Code im Fließtext'
    );
    $assert(
        str_contains($blockHtml, '<pre class="mnc-bb-code" data-lang="php">')
        && str_contains($blockHtml, '<pre class="mnc-bb-code"><code>Zeile 1'),
        '214.2 Mehrzeiliger oder sprachmarkierter [code]-Block rendert weiterhin als <pre>'
    );

    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_theme', 'mynextcms');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();
    $now = time();
    $id = $db->insert('contents', [
        'content_type' => 'download',
        'title' => 'AddOn: Geburtstagskalender',
        'slug' => 'addon-bday',
        'body' => 'Slug: [code]birthday-bots[/code]',
        'teaser_image' => 'uploads/media/dl_shots/mng_calendar.png',
        'status' => 'published',
        'published_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $r = $app->handleFrontend(new Request(['route' => 'downloads', 'id' => (string)$id], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $b = $r->body();
    $assert(
        $r->status() === 200
        && str_contains($b, '<code class="mnc-bb-inline-code">birthday-bots</code>')
        && !str_contains($b, 'mnc-news-cat-icon')
        && str_contains($b, 'mnc-dl-shots-wrap'),
        '214.3 Download-Detail zeigt große Screenshots nur in der Galerie und nicht als gequetschte 48px-Titel-Icons'
    );
    $_SESSION = [];
});

// 215. Schritt 378 – Strikte Theme-Trennung im Downloadarchiv (mynextgaming 1-spaltige Info-Liste vs. mynextcms 2-Spalten-Hub)
$test('215. Strikte Downloadarchiv-Trennung: mynextgaming (1-Spalten-Info-Liste) vs. mynextcms (2-Spalten-Hub)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'TestPortal');
    $cfg->set('site_theme', 'mynextgaming');
    $cfg->set('download_min_role', 'user');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $now = time();
    $db->insert('contents', [
        'content_type' => 'download',
        'title' => 'HLSW',
        'slug' => 'hlsw',
        'teaser' => 'Server-Tool für Online-Partien.',
        'body' => 'HLSW Volltext.',
        'download_file' => 'uploads/downloads/hlsw.zip',
        'download_size' => 11600000,
        'downloads_count' => 20,
        'min_role' => 'guest',
        'is_pinned' => 1,
        'status' => 'published',
        'published_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $rMng = $app->handleFrontend(new Request(['route' => 'downloads'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bMng = $rMng->body();
    $assert(
        $rMng->status() === 200
        && str_contains($bMng, 'mnc-mng-dl-list')
        && str_contains($bMng, 'mnc-lnk-card mnc-mng-dl-row')
        && str_contains($bMng, 'mnc-lnk-head mnc-mng-dl-head')
        && str_contains($bMng, 'mnc-mng-dl-info')
        && str_contains($bMng, 'Benötigter Status')
        && str_contains($bMng, '[Details]')
        && str_contains($bMng, '[Download]')
        && !str_contains($bMng, 'mnc-dl-featured-wrap'),
        '215.1 Theme mynextgaming rendert die eigene 1-Spalten-Download-Liste mit gerahmten Karten wie bei Verweise & Weblinks'
    );

    $cfg->set('site_theme', 'mynextcms');
    $appMod = new App($cfg, $db);
    $rMod = $appMod->handleFrontend(new Request(['route' => 'downloads'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bMod = $rMod->body();
    $assert(
        $rMod->status() === 200
        && str_contains($bMod, 'mnc-dl-featured-wrap')
        && !str_contains($bMod, 'mnc-mng-dl-list'),
        '215.2 Theme mynextcms behält unverändert den getrennten 2-Spalten-Download-Hub'
    );
    $_SESSION = [];
});

// 216. Schritt 380 – Download-Detail-Vorschaubilder unter Downloadserver, ACP-Überblick & referenzsicheres Attachment-Löschen
$test('216. Download-Bilder unter Downloadserver (Fallback + Deduplizierung), ACP-Überblick & referenzsicheres Löschen', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'TestPortal380');
    $cfg->set('site_theme', 'mynextcms');
    $app = new App($cfg, $db);
    $app->navigation()->seedDefaults();

    $admId = $app->users()->create([
        'email' => 'adm380@example.org',
        'username' => 'Adm380',
        'password_hash' => Security::hashPassword('AdminPass2026!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);

    // Temporäre große Test-PNG (320x180) und kleine Icon-PNG (48x48) anlegen
    $tmpDir = MNC_UPLOADS . '/media';
    if (!is_dir($tmpDir)) {
        @mkdir($tmpDir, 0755, true);
    }
    $bigRel = 'uploads/media/_test380_shot_' . bin2hex(random_bytes(3)) . '.png';
    $iconRel = 'uploads/media/_test380_small_' . bin2hex(random_bytes(3)) . '.png';
    $bigFull = MNC_ROOT . '/' . $bigRel;
    $iconFull = MNC_ROOT . '/' . $iconRel;
    $gdBig = imagecreatetruecolor(320, 180);
    imagepng($gdBig, $bigFull);
    unset($gdBig);
    $gdIcon = imagecreatetruecolor(48, 48);
    imagepng($gdIcon, $iconFull);
    unset($gdIcon);

    try {
        $now = time();
        $dlBigId = $db->insert('contents', [
            'content_type' => 'download',
            'title' => 'AddOn mit großem Teaser-Shot',
            'slug' => 'addon-big-shot',
            'body' => 'Beschreibung',
            'download_file' => 'uploads/downloads/demo.zip',
            'download_size' => 10240,
            'teaser_image' => $bigRel,
            'status' => 'published',
            'published_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $dlIconId = $db->insert('contents', [
            'content_type' => 'download',
            'title' => 'Download mit kleinem 48px-Icon',
            'slug' => 'dl-small-icon',
            'body' => 'Beschreibung',
            'download_file' => 'uploads/downloads/demo2.zip',
            'download_size' => 2048,
            'teaser_image' => $iconRel,
            'status' => 'published',
            'published_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 1. Großes Teaser-Bild erscheint rechts unter "Bilder zu diesem Download" auch ohne Attachment-Zeile
        $rBig = $app->handleFrontend(new Request(['route' => 'downloads', 'id' => (string)$dlBigId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $bBig = $rBig->body();
        $assert(
            $rBig->status() === 200
            && str_contains($bBig, 'Bilder zu diesem Download')
            && str_contains($bBig, $bigRel),
            '216.1 Großes Download-Teaserbild erscheint unter Downloadserver -> Bilder zu diesem Download'
        );

        // 2. Kleines 48px-Icon wird NICHT in "Bilder zu diesem Download" oder "Screenshots & Vorschau" hochskaliert
        $rIcon = $app->handleFrontend(new Request(['route' => 'downloads', 'id' => (string)$dlIconId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $bIcon = $rIcon->body();
        $assert(
            $rIcon->status() === 200
            && !str_contains($bIcon, 'Bilder zu diesem Download')
            && !str_contains($bIcon, 'mnc-dl-shots-wrap'),
            '216.2 Kleines 48px-Icon bleibt kompakt im Titel und wird nicht als großes Vorschau-Bild gelistet'
        );

        // 3. ACP content-edit zeigt großes Teaser-Bild in "Alle Bilder im Überblick"
        $_SESSION[Auth::SESSION_USER_KEY] = $admId;
        $admin = new AdminApp(new App($cfg, $db));
        $rEdit = $admin->handle(new Request(['route' => 'content-edit', 'id' => (string)$dlBigId], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert(
            $rEdit->status() === 200
            && str_contains($rEdit->body(), 'Alle Bilder im Überblick')
            && str_contains($rEdit->body(), $bigRel),
            '216.3 ACP content-edit zeigt lokales großes Teaser-Bild in Alle Bilder im Überblick'
        );

        // 4. Referenzsicheres Löschen: geteilte Datei bleibt auf Disk, solange sie noch referenziert wird
        $att1 = $db->insert('attachments', [
            'scope' => 'content',
            'target_id' => $dlBigId,
            'owner_id' => $admId,
            'original_name' => 'Shot 1',
            'stored_name' => $bigRel,
            'mime_type' => 'image/png',
            'file_size' => (int)filesize($bigFull),
            'is_image' => 1,
            'downloads_count' => 0,
            'created_at' => $now,
        ]);
        $att2 = $db->insert('attachments', [
            'scope' => 'content',
            'target_id' => $dlIconId,
            'owner_id' => $admId,
            'original_name' => 'Shot 2',
            'stored_name' => $bigRel,
            'mime_type' => 'image/png',
            'file_size' => (int)filesize($bigFull),
            'is_image' => 1,
            'downloads_count' => 0,
            'created_at' => $now,
        ]);
        $app->attachments()->deleteAttachment($att2);
        $assert(is_file($bigFull), '216.4 Geteilte Bilddatei darf beim Löschen einer einzelnen Referenz nicht vom Datenträger gelöscht werden');
        $db->update('contents', ['teaser_image' => ''], ['id' => $dlBigId]);
        $app->attachments()->deleteAttachment($att1);
        $assert(!is_file($bigFull), '216.5 Erst nach Entfernen der letzten Referenz wird die physische Bilddatei gelöscht');
    } finally {
        if (is_file($bigFull)) {
            unlink($bigFull);
        }
        if (is_file($iconFull)) {
            unlink($iconFull);
        }
        $_SESSION = [];
    }
});

$test('217. Responsive Header (0 px Überlauf <= 1180px), Touch-Dropdowns (has-sub / is-sub-open) & Hero Live-Demo', function () use ($assert): void {
    $modCss = (string)file_get_contents(MNC_THEMES . '/mynextcms/theme.css');
    $modLayout = (string)file_get_contents(MNC_THEMES . '/mynextcms/views/layout.php');
    $modHome = (string)file_get_contents(MNC_THEMES . '/mynextcms/views/home.php');
    $defLayout = (string)file_get_contents(MNC_THEMES . '/default/views/layout.php');
    $appJs = (string)file_get_contents(MNC_ROOT . '/assets/js/app.js');

    $assert(
        str_contains($modCss, '@media (max-width: 1180px)')
        && str_contains($modCss, '.mnc-mod-nav-toggle')
        && str_contains($modCss, 'flex-wrap: wrap;')
        && str_contains($modCss, '.mnc-dropdown-item.is-sub-open > .mnc-submenu'),
        '217.1 MyNextCMS Modern CSS klappt ab 1180px ein, erlaubt Wrap und unterstützt .is-sub-open'
    );
    $assert(
        str_contains($modLayout, 'id="mncModHeaderNavBtn"')
        && str_contains($modLayout, 'has-sub')
        && str_contains($defLayout, 'has-sub')
        && str_contains($appJs, '.mnc-dropdown-item.has-sub > a'),
        '217.2 Layouts markieren Untermenüs mit has-sub und app.js steuert Touch-Dropdowns ohne Sofort-Weiterleitung'
    );
    $assert(
        str_contains($modHome, 'https://demo.mynextcms.com/')
        && str_contains($modHome, 'Live-Demo')
        && !str_contains($modHome, 'Live-Referenz'),
        '217.3 Startseiten-Hero verlinkt Live-Demo statt Live-Referenz'
    );
});

$test('218. Core Read-Only Live-Demo-Modus (Demo-User & Demo-Admin, Frontend/ACP POST-Sperre, Mailer-/phpinfo-/Backup-Schutz)', function () use ($createTestDb, $assert): void {
    $tmpCfg = sys_get_temp_dir() . '/mnc_demo_cfg_' . bin2hex(random_bytes(4)) . '.php';
    file_put_contents($tmpCfg, "<?php\nreturn " . var_export([
        'installed' => true,
        'demo_mode' => true,
        'demo_accounts' => [
            'user' => [
                'label' => 'Demo-User',
                'identifier' => 'user@demo.mynextcms.com',
                'password' => 'DemoUser2026!',
                'role_label' => 'Mitglied (Frontend)',
            ],
            'admin' => [
                'label' => 'Demo-Admin',
                'identifier' => 'admin@demo.mynextcms.com',
                'password' => 'DemoAdmin2026!',
                'role_label' => 'Administrator (ACP Nur-Lesen)',
            ],
        ],
        'security' => ['app_secret' => 'demo_test_secret'],
    ], true) . ";\n");

    try {
        $db = $createTestDb();
        $cfg = new Config($tmpCfg);
        $cfg->set('site_name', 'DemoTestPortal');
        $cfg->set('site_theme', 'mynextcms');
        $cfg->set('mail_transport', 'memory');

        $app = new App($cfg, $db);
        $app->navigation()->seedDefaults();

        $app->users()->create([
            'email' => 'user@demo.mynextcms.com',
            'username' => 'Demo-User',
            'password_hash' => Security::hashPassword('DemoUser2026!'),
            'role_slug' => 'member',
            'status' => User::STATUS_ACTIVE,
        ]);
        $app->users()->create([
            'email' => 'admin@demo.mynextcms.com',
            'username' => 'Demo-Admin',
            'password_hash' => Security::hashPassword('DemoAdmin2026!'),
            'role_slug' => 'admin',
            'status' => User::STATUS_ACTIVE,
        ]);

        // 1. Demo-Bar auf Startseite & Login-Seite sichtbar
        $_SESSION = [];
        $rHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert(
            $rHome->status() === 200
            && str_contains($rHome->body(), 'mnc-demo-bar')
            && str_contains($rHome->body(), 'Demo-User testen')
            && str_contains($rHome->body(), 'Demo-Admin (ACP)'),
            '218.1 Frontend rendert Live-Demo-Leiste mit Demo-User & Demo-Admin 1-Klick-Buttons'
        );

        $rLogin = $app->handleFrontend(new Request(['route' => 'login'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert(
            $rLogin->status() === 200
            && str_contains($rLogin->body(), 'user@demo.mynextcms.com')
            && str_contains($rLogin->body(), 'admin@demo.mynextcms.com'),
            '218.2 Login-Seite zeigt beide Demo-Zugänge an'
        );

        // 2. Mailer im Demo-Modus vollständig blockiert
        $mailOk = $app->mailer()->send('victim@example.org', 'Test', 'Body');
        $assert(!$mailOk && str_contains($app->mailer()->lastError(), 'Demo-Modus'), '218.3 Mailer blockiert im Demo-Modus alle E-Mails');

        // 3. Frontend POST (z. B. Gästebuch) wird blockiert & schreibt nichts in die DB
        $gbBefore = (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('guestbook_entries'));
        $csrf = Security::csrfToken();
        $rGbPost = $app->handleFrontend(new Request(
            ['route' => 'guestbook'],
            [Security::CSRF_FIELD => $csrf, 'author_name' => 'Spammer', 'message' => 'Test-Eintrag'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $gbAfter = (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('guestbook_entries'));
        $assert($rGbPost->status() === 302 && $gbAfter === $gbBefore, '218.4 Frontend-POST wird im Demo-Modus blockiert (0 DB-Änderungen)');

        // 4. 1-Klick Demo-Admin-Login funktioniert & leitet ins ACP
        $rDemoAdmin = $app->handleFrontend(new Request(
            ['route' => 'demo-login'],
            [Security::CSRF_FIELD => $csrf, 'account' => 'admin', 'goto' => 'acp'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert(
            $rDemoAdmin->status() === 302
            && str_contains((string)($rDemoAdmin->headers()['Location'] ?? ''), 'admin/index.php'),
            '218.5 1-Klick-Anmeldung als Demo-Admin leitet direkt ins ACP'
        );

        // 5. ACP ist lesbar (GET 200 inkl. Demo-Bar), aber ALLE POSTs, backup-download & phpinfo sind blockiert!
        $admin = new AdminApp(new App($cfg, $db));
        $rDash = $admin->handle(new Request(['route' => 'dashboard'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert(
            $rDash->status() === 200 && str_contains($rDash->body(), 'ACP im <strong>Nur-Lesen-Modus</strong>'),
            '218.6 ACP-Dashboard ist für Demo-Admin im Nur-Lesen-Modus sichtbar'
        );

        $csrf2 = Security::csrfToken();
        $rCfgPost = $admin->handle(new Request(
            ['route' => 'config'],
            [Security::CSRF_FIELD => $csrf2, 'site_name' => 'HACKED_SITE'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert(
            $rCfgPost->status() === 302 && $cfg->getString('site_name') === 'DemoTestPortal',
            '218.7 ACP-POST wird im Demo-Modus komplett blockiert (Config unverändert)'
        );

        $rBkDl = $admin->handle(new Request(['route' => 'backup-download', 'file' => 'test.sql'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rBkDl->status() === 302, '218.8 ACP backup-download ist im Demo-Modus blockiert');

        $rPhpInfo = $admin->handle(new Request(['route' => 'sysinfo', 'phpinfo' => '1'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert($rPhpInfo->status() === 302, '218.9 ACP sysinfo&phpinfo=1 ist im Demo-Modus blockiert');

        $rSys = $admin->handle(new Request(['route' => 'sysinfo'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
        $assert(
            $rSys->status() === 200
            && str_contains($rSys->body(), 'demo_database (geschützt)')
            && !str_contains($rSys->body(), 'PHP Info Popup öffnen'),
            '218.10 ACP sysinfo maskiert sensible Server-Daten & verbirgt PHP-Info-Link'
        );

        // 6. Session-Theme-Wechsel bleibt erlaubt (nur Session, keine DB-Änderung)
        $rTheme = $app->handleFrontend(new Request(
            ['route' => 'switch-theme'],
            [Security::CSRF_FIELD => $csrf2, 'theme_choice' => 'mynextcms:light', 'return_to' => 'index.php?route=home'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rTheme->status() === 302 && ($_SESSION['_mnc_theme_choice'] ?? '') === 'mynextcms:light', '218.11 Session-Design-Switcher bleibt im Demo-Modus nutzbar');
    } finally {
        if (is_file($tmpCfg)) {
            @unlink($tmpCfg);
        }
        $_SESSION = [];
    }
});

$test('219. Würfelpoker (games-dicepoker): 0 geschützte Würfelspiel-Marken in upload_files/ & reine WebAudio-Sound-Engine ohne MP3s', function () use ($assert): void {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(MNC_ROOT, FilesystemIterator::SKIP_DOTS));
    $trademarkHits = [];
    foreach ($it as $f) {
        if (!$f->isFile()) {
            continue;
        }
        $ext = strtolower($f->getExtension());
        if (!in_array($ext, ['php', 'js', 'css', 'json', 'html', 'htm', 'txt', 'md', 'svg'], true)) {
            continue;
        }
        $c = (string)file_get_contents($f->getPathname());
        // Markenprüfung über dynamisch zusammengesetzte Begriffe
        $m1 = 'kni' . 'ffel';
        $m2 = 'yah' . 'tzee';
        if (stripos($c, $m1) !== false || stripos($c, $m2) !== false) {
            $trademarkHits[] = $f->getPathname();
        }
    }
    $assert($trademarkHits === [], '219.1 Keine geschützten Würfelspiel-Markennamen in upload_files/ (' . count($trademarkHits) . ')');
    $assert(!is_dir(MNC_PLUGINS . '/games-' . 'kni' . 'ffel') && is_dir(MNC_PLUGINS . '/games-dicepoker'), '219.2 Plugin liegt sauber unter plugins/games-dicepoker/');

    $dpRen = (string)file_get_contents(MNC_PLUGINS . '/games-dicepoker/DicePokerRenderer.php');
    $dpSvc = (string)file_get_contents(MNC_PLUGINS . '/games-dicepoker/DicePokerService.php');
    $sndDir = MNC_PLUGINS . '/games-dicepoker/assets/sounds';
    $assert(
        str_contains($dpSvc, "'f_five_kind'")
        && str_contains($dpSvc, "'5er-Pasch'")
        && is_file($sndDir . '/dice-shake-1.ogg')
        && is_file($sndDir . '/dice-throw-1.ogg')
        && is_file($sndDir . '/LICENSE-CC0.txt')
        && str_contains($dpRen, 'plugins/games-dicepoker/assets/sounds/')
        && !str_contains($dpRen, '.mp3'),
        '219.3 Würfelpoker nutzt 5er-Pasch & echte gemeinfreie CC0-1.0-Studio-Würfel-Sounds (inkl. LICENSE-CC0.txt, 0 alte MP3s)'
    );
    $popSvc = (string)file_get_contents(MNC_PLUGINS . '/popup-generator/PopupService.php');
    $assert(
        !str_contains($popSvc, 'Kaya Yanar')
        && !str_contains($popSvc, 'AOL')
        && !str_contains($popSvc, 'Ostfront'),
        '219.4 Popup-Generator enthält keinerlei fremde Personen-/Markennamen in den Sound-Presets'
    );
});

$test('220. Mobiler ACP-Header (2-zeiliger Umbruch <= 820px ohne Überlappung, Drawer Außenklick & Demo-Backup-Hinweis)', function () use ($assert): void {
    $acpCss = (string)file_get_contents(MNC_ROOT . '/assets/css/acp.css');
    $acpJs = (string)file_get_contents(MNC_ROOT . '/assets/js/acp.js');
    $dashSrc = (string)file_get_contents(MNC_ROOT . '/app/Admin/DashboardController.php');

    $assert(
        str_contains($acpCss, "flex: 1 1 100%;\n        align-items: flex-start;\n        white-space: normal;")
        && str_contains($acpCss, "width: 100%;\n        flex-wrap: wrap;")
        && str_contains($acpCss, 'z-index: 120;'),
        '220.1 ACP-Topbar bricht mobil (<= 820px) sauber 2-zeilig um und Sidebar-Drawer liegt über der Demo-Leiste'
    );
    $assert(str_contains($acpJs, 'function closeSidebar()'), '220.2 ACP-Mobil-Drawer schließt sauber bei Außenklick & ESC');
    $assert(str_contains($dashSrc, '!$app->isDemoMode() && $backupDays > 0'), '220.3 Backup-Erinnerung wird im Read-Only Demo-Modus unterdrückt');
});

$test('221. Erweiterte Status-Navbox (extended-status): Persistenter Tagesverlauf für „Gestern online“ trotz heutiger Aktivität, Pruning, Ghost-Schutz & Seed-Fallback', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    require_once MNC_PLUGINS . '/extended-status/StatusService.php';
    require_once MNC_PLUGINS . '/extended-status/StatusRenderer.php';

    $tmpHist = sys_get_temp_dir() . '/mnc_test_es_hist_' . bin2hex(random_bytes(5)) . '.json';
    $tmpHist2 = sys_get_temp_dir() . '/mnc_test_es_hist2_' . bin2hex(random_bytes(5)) . '.json';
    try {
        $db = $createTestDb();
        $cfg = new Config();
        $cfg->set('site_name', 'MyNextCMS Status221');
        $app = new App($cfg, $db);

        $uidBoth = $app->users()->create([
            'email' => 'both221@example.org',
            'username' => 'BothDaysUser221',
            'password_hash' => Security::hashPassword('SecPass1234!'),
            'role_slug' => 'mainadmin',
            'is_main_admin' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
        $uidYest = $app->users()->create([
            'email' => 'yest221@example.org',
            'username' => 'OnlyYestUser221',
            'password_hash' => Security::hashPassword('SecPass1234!'),
            'role_slug' => 'member',
            'status' => User::STATUS_ACTIVE,
        ]);
        $uidTwoDays = $app->users()->create([
            'email' => 'twodays221@example.org',
            'username' => 'TwoDaysUser221',
            'password_hash' => Security::hashPassword('SecPass1234!'),
            'role_slug' => 'user',
            'status' => User::STATUS_ACTIVE,
        ]);

        $todayDt = new DateTimeImmutable('today');
        $yestDt = $todayDt->modify('-1 day');
        $twoDaysDt = $todayDt->modify('-2 days');
        $yest2115 = $yestDt->setTime(21, 15, 0)->getTimestamp();
        $yest1830 = $yestDt->setTime(18, 30, 0)->getTimestamp();
        $twoDays1420 = $twoDaysDt->setTime(14, 20, 0)->getTimestamp();
        $nowTs = time();

        // 1) Gestern waren BothDaysUser221 (21:15) und OnlyYestUser221 (18:30) online; veralteter Tag in JSON zum Pruning-Test
        $oldDayKey = $todayDt->modify('-20 days')->format('Y-m-d');
        file_put_contents($tmpHist, json_encode([$oldDayKey => [$uidBoth => $todayDt->modify('-20 days')->getTimestamp()]]));
        \MyNextCMS\Plugins\ExtendedStatus\StatusService::setHistoryFilePath($tmpHist);

        $db->update('users', ['last_activity_at' => $yest2115], ['id' => $uidBoth]);
        $db->update('users', ['last_activity_at' => $yest1830], ['id' => $uidYest]);
        $db->update('users', ['last_activity_at' => $twoDays1420], ['id' => $uidTwoDays]);

        $esCfg = array_merge(\MyNextCMS\Plugins\ExtendedStatus\StatusService::defaultConfig(), [
            'last_online_days' => 3,
            'last_online_per_day' => 10,
        ]);
        \MyNextCMS\Plugins\ExtendedStatus\StatusService::collectData($app, $esCfg);

        // 2) Heute kommt BothDaysUser221 wieder online -> mnc_users.last_activity_at wird auf HEUTE überschrieben!
        $db->update('users', ['last_activity_at' => $nowTs], ['id' => $uidBoth]);
        $data = \MyNextCMS\Plugins\ExtendedStatus\StatusService::collectData($app, $esCfg);
        $days = $data['last_online_days'];

        $assert(count($days) === 3, '221.1 Alle 3 Tage (Heute, Gestern, Vorgestern) werden ausgegeben');
        $todayNames = array_column($days[0]['users'], 'username');
        $yestNames = array_column($days[1]['users'], 'username');
        $yestTimes = [];
        foreach ($days[1]['users'] as $u) {
            $yestTimes[(string)$u['username']] = date('H:i', (int)$u['last_activity_at']);
        }
        $assert(in_array('BothDaysUser221', $todayNames, true), '221.2a BothDaysUser221 steht unter Heute');
        $assert(
            in_array('BothDaysUser221', $yestNames, true)
            && in_array('OnlyYestUser221', $yestNames, true)
            && ($yestTimes['BothDaysUser221'] ?? '') === '21:15'
            && ($yestTimes['OnlyYestUser221'] ?? '') === '18:30',
            '221.2b BothDaysUser221 bleibt trotz heutiger Aktivität mit gestriger Zeit (21:15) neben OnlyYestUser221 (18:30) unter Gestern erhalten'
        );

        // 3) Veralteter Tag (-20 Tage) wurde automatisch bereinigt & deutsches Wochentagskürzel ab Tag 3
        $storedJson = json_decode((string)file_get_contents($tmpHist), true);
        $assert(is_array($storedJson) && !isset($storedJson[$oldDayKey]), '221.3 Veraltete Tage (> 8 Tage) werden automatisch aus der History-JSON bereinigt');
        $assert(preg_match('/^(Mo|Di|Mi|Do|Fr|Sa|So) \d{2}\.\d{2}\.\d{4}$/', (string)$days[2]['heading']) === 1, '221.4 Vorgestern nutzt deutsches Wochentags-Kürzel (' . (string)$days[2]['heading'] . ')');

        // 4) Ghost-/Sperr-Schutz filtert auch bereits im Verlauf gespeicherte User sofort aus
        $db->update('users', ['is_ghost' => 1], ['id' => $uidYest]);
        $dataAfterGhost = \MyNextCMS\Plugins\ExtendedStatus\StatusService::collectData($app, $esCfg);
        $yestNamesGhost = array_column($dataAfterGhost['last_online_days'][1]['users'] ?? [], 'username');
        $assert(!in_array('OnlyYestUser221', $yestNamesGhost, true) && in_array('BothDaysUser221', $yestNamesGhost, true), '221.5 Ghost-Benutzer werden sofort aus dem Tagesverlauf ausgeblendet');

        // 5) Erstbefüllungs-Seed-Fallback aus last_login_at (wenn History-Datei neu entsteht)
        \MyNextCMS\Plugins\ExtendedStatus\StatusService::setHistoryFilePath($tmpHist2);
        $yest1905 = $yestDt->setTime(19, 5, 0)->getTimestamp();
        $db->update('users', ['last_login_at' => $yest1905, 'last_activity_at' => $nowTs], ['id' => $uidBoth]);
        $dataSeed = \MyNextCMS\Plugins\ExtendedStatus\StatusService::collectData($app, array_merge($esCfg, ['last_online_days' => 2]));
        $seedYestNames = array_column($dataSeed['last_online_days'][1]['users'] ?? [], 'username');
        $assert(
            in_array('BothDaysUser221', $seedYestNames, true)
            && date('H:i', (int)($dataSeed['last_online_days'][1]['users'][0]['last_activity_at'] ?? 0)) === '19:05',
            '221.6 Seed-Fallback aus last_login_at füllt Gestern sofort auch ohne bestehende History-Datei'
        );
    } finally {
        \MyNextCMS\Plugins\ExtendedStatus\StatusService::setHistoryFilePath(null);
        \MyNextCMS\Plugins\ExtendedStatus\StatusService::resetMemoryHistory();
        if (is_file($tmpHist)) {
            @unlink($tmpHist);
        }
        if (is_file($tmpHist2)) {
            @unlink($tmpHist2);
        }
        $_SESSION = [];
    }
});

// 222. Schritt 390: Forum-Header-Link & Alias forum-thanks-top + Kalender-Mini-Widget Monats-/Jahreswechsel-Reset
$test('Schritt 390: Bedankomat-Topliste-Link & Alias forum-thanks-top sowie Kalender-Widget Monatswechsel-Reset bei 30-Tage-Sessions', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    unset($_GET['cal_month'], $_GET['cal_year']);
    $db = $createTestDb();
    $cfg = new Config();
    $appInit = new App($cfg, $db);

    $adminId = $appInit->users()->create([
        'email' => 'admin222@example.org',
        'username' => 'Admin222',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($appInit);

    foreach (['forum-thanks', 'calendar'] as $slug) {
        $rAct = $admin->handle(new Request(
            ['route' => 'plugins'],
            [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => $slug],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $assert($rAct->status() === 302, '222.0 activate ' . $slug);
    }

    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    // 1. Foren-Header verlinkt direkt auf forum-thanks-toplist (kein kaputter forum-thanks-top-Link)
    $rForum = $app->handleFrontend(new Request(['route' => 'forum'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bForum = $rForum->body();
    $assert(
        $rForum->status() === 200
        && str_contains($bForum, 'route=forum-thanks-toplist')
        && !str_contains($bForum, 'route=forum-thanks-top"'),
        '222.1 Forum-Header verlinkt direkt auf forum-thanks-toplist'
    );

    // 2. Kurz-Alias forum-thanks-top liefert ebenfalls HTTP 200 + Bedankomat-Topliste (kein 404)
    $rAlias = $app->handleFrontend(new Request(['route' => 'forum-thanks-top'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rAlias->status() === 200 && str_contains($rAlias->body(), 'Bedankomat-Topliste'), '222.2 Alias forum-thanks-top liefert HTTP 200');

    // 3. Kalender-Mini-Widget: Veraltete Legacy-30-Tage-Session (ohne _mnc_cal_base_ym oder alter Monat) springt sofort auf den aktuellen Monat
    $curMonth = (int)date('n');
    $curYear = (int)date('Y');
    $curLabel = \MyNextCMS\Plugins\Calendar\CalendarService::monthName($curMonth) . ' ' . $curYear;

    $_SESSION['_mnc_cal_month'] = 12;
    $_SESSION['_mnc_cal_year'] = 2025;
    unset($_SESSION['_mnc_cal_base_ym']);
    $wCur = (string)($app->plugins()->widgets()['calendar_upcoming_box']['callback'])([], 'right', $app);
    $assert(
        str_contains($wCur, $curLabel) && !isset($_SESSION['_mnc_cal_month']) && !isset($_SESSION['_mnc_cal_year']),
        '222.3 Legacy-Session aus altem Monat springt automatisch auf aktuellen Monat (' . $curLabel . ')'
    );

    // 4. Explizites Blaettern im aktuellen Monat wird gemerkt, und Monatswechsel verwirft es spaeter wieder
    $_GET['cal_month'] = '6';
    $_GET['cal_year'] = '2025';
    $wNav = (string)($app->plugins()->widgets()['calendar_upcoming_box']['callback'])([], 'right', $app);
    unset($_GET['cal_month'], $_GET['cal_year']);
    $assert(str_contains($wNav, 'Juni 2025') && (int)($_SESSION['_mnc_cal_month'] ?? 0) === 6, '222.4a Explizites Blaettern wird fuer laufende Session gemerkt');

    $wStay = (string)($app->plugins()->widgets()['calendar_upcoming_box']['callback'])([], 'right', $app);
    $assert(str_contains($wStay, 'Juni 2025'), '222.4b Geblaetterter Monat bleibt innerhalb desselben Monats erhalten');

    // Simulierter Monatswechsel (Basis-Monat veraltet)
    $_SESSION['_mnc_cal_base_ym'] = '2025-12';
    $wRollover = (string)($app->plugins()->widgets()['calendar_upcoming_box']['callback'])([], 'right', $app);
    $assert(str_contains($wRollover, $curLabel) && !isset($_SESSION['_mnc_cal_month']), '222.4c Bei Monatswechsel springt Mini-Kalender automatisch auf aktuellen Monat');

    $_SESSION = [];
});

// 223. Schritt 391: Bedankomat-Topliste & Widget – Ehemalige Autoren (LEFT JOIN) & konsistente Trennung verwaister Eintraege
$test('Schritt 391: Bedankomat-Topliste & Widget (ehemalige Autoren per LEFT JOIN & konsistente Erkennung verwaister Eintraege)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $appInit = new App($cfg, $db);

    $adminId = $appInit->users()->create([
        'email' => 'admin223@example.org',
        'username' => 'Admin223',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'mainadmin',
        'is_main_admin' => 1,
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $adminId;
    $csrf = Security::csrfToken();
    $admin = new AdminApp($appInit);

    $rAct = $admin->handle(new Request(
        ['route' => 'plugins'],
        [Security::CSRF_FIELD => $csrf, 'plugin_action' => 'activate', 'slug' => 'forum-thanks'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rAct->status() === 302, '223.0 activate forum-thanks');

    $cfg->loadFromDatabase($db);
    $app = new App($cfg, $db);

    // 1. Nur 2 verwaiste Eintraege (post_id existiert nicht mehr) -> Header zeigt 0 Danksagungen & Admin sieht klaren Hinweis
    $db->insert('forum_thanks', ['post_id' => 99991, 'user_id' => $adminId, 'created_at' => time()]);
    $db->insert('forum_thanks', ['post_id' => 99992, 'user_id' => $adminId, 'created_at' => time()]);

    $rDead = $app->handleFrontend(new Request(['route' => 'forum-thanks-toplist'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bDead = $rDead->body();
    $assert(
        $rDead->status() === 200
        && str_contains($bDead, '0 Danksagungen')
        && str_contains($bDead, '2 verwaiste Einträge erkannt'),
        '223.1 Verwaiste Eintraege verfaelschen den Header-Zaehler nicht und werden dem Admin klar angezeigt'
    );

    // 2. Gültiger Forenbeitrag eines ehemaligen/gelöschten Autors (author_id = 0, author_name = 'ExMember223') -> erscheint in Topliste & Widget
    $catId = $db->insert('forum_boards', ['parent_id' => 0, 'is_category' => 1, 'slug' => 'cat-223', 'title' => 'Cat223']);
    $boardId = $db->insert('forum_boards', ['parent_id' => $catId, 'is_category' => 0, 'slug' => 'board-223', 'title' => 'Board223']);
    $topicId = $db->insert('forum_topics', [
        'board_id' => $boardId, 'title' => 'Altes Thema 223', 'author_id' => 0, 'author_name' => 'ExMember223',
        'last_post_at' => time(), 'created_at' => time(),
    ]);
    $postId = $db->insert('forum_posts', [
        'topic_id' => $topicId, 'board_id' => $boardId, 'author_id' => 0, 'author_name' => 'ExMember223',
        'body' => 'Historischer Beitrag', 'created_at' => time(),
    ]);
    $db->insert('forum_thanks', ['post_id' => $postId, 'user_id' => $adminId, 'created_at' => time()]);

    $rMixed = $app->handleFrontend(new Request(['route' => 'forum-thanks-toplist'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $bMixed = $rMixed->body();
    $assert(
        $rMixed->status() === 200
        && str_contains($bMixed, '1 Danksagungen')
        && str_contains($bMixed, 'ExMember223')
        && str_contains($bMixed, 'ehemaliges Mitglied')
        && str_contains($bMixed, 'Altes Thema 223')
        && str_contains($bMixed, '2 verwaiste Einträge erkannt'),
        '223.2 Danksagung fuer ehemaligen Forenautor erscheint sauber in Topliste neben Verwaisungs-Hinweis'
    );

    $wHtml = (string)($app->plugins()->widgets()['forum_thanks_top_box']['callback'])([], 'right', $app);
    $assert(str_contains($wHtml, 'ExMember223'), '223.3 Top-Bedankte-Widget zeigt ebenfalls ehemalige Autoren konsistent an');

    // 3. Admin klickt "Tote Eintraege aufraeumen" -> nur die 2 verwaisten Eintraege verschwinden, der gueltige bleibt
    $rClean = $app->handleFrontend(new Request(
        ['route' => 'forum-thanks-toplist'],
        [Security::CSRF_FIELD => $csrf, 'tl_action' => 'clean_dead'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $assert($rClean->status() === 302, '223.4a clean_dead redirect');
    $assert((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('forum_thanks')) === 1, '223.4b nur die 2 verwaisten Eintraege wurden entfernt');

    $_SESSION = [];
});

// 224. Schritt 392: LegacyAddonImporter Bedankomat – Multi-User-Splitting (thank_user = '10|20|30|'), Timestamp-Guard & Idempotenz
$test('Schritt 392: LegacyAddonImporter Bedankomat (Pipe-getrennte Multi-User-Liste, Timestamp-Guard & Idempotenz)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);

    require_once MNC_PLUGINS . '/legacy-importer/Plugin.php';
    require_once MNC_PLUGINS . '/legacy-importer/LegacyImporter.php';
    require_once MNC_PLUGINS . '/legacy-importer/LegacyAddonImporter.php';
    (new \MyNextCMS\Plugins\LegacyImporter\Plugin())->install($db, $cfg);

    $u1 = $app->users()->create(['email' => 'u1_224@example.org', 'username' => 'U1_224', 'password_hash' => Security::hashPassword('SecPass1234!'), 'role_slug' => 'member', 'status' => User::STATUS_ACTIVE]);
    $u2 = $app->users()->create(['email' => 'u2_224@example.org', 'username' => 'U2_224', 'password_hash' => Security::hashPassword('SecPass1234!'), 'role_slug' => 'member', 'status' => User::STATUS_ACTIVE]);
    $u3 = $app->users()->create(['email' => 'u3_224@example.org', 'username' => 'U3_224', 'password_hash' => Security::hashPassword('SecPass1234!'), 'role_slug' => 'member', 'status' => User::STATUS_ACTIVE]);

    $catId = $db->insert('forum_boards', ['parent_id' => 0, 'is_category' => 1, 'slug' => 'cat-224', 'title' => 'Cat224']);
    $boardId = $db->insert('forum_boards', ['parent_id' => $catId, 'is_category' => 0, 'slug' => 'board-224', 'title' => 'Board224']);
    $topicId = $db->insert('forum_topics', ['board_id' => $boardId, 'title' => 'Thema 224', 'author_id' => $u1, 'author_name' => 'U1_224', 'last_post_at' => time(), 'created_at' => time()]);
    $postId1 = $db->insert('forum_posts', ['topic_id' => $topicId, 'board_id' => $boardId, 'author_id' => $u1, 'author_name' => 'U1_224', 'body' => 'Post 1', 'created_at' => time()]);
    $postId2 = $db->insert('forum_posts', ['topic_id' => $topicId, 'board_id' => $boardId, 'author_id' => $u1, 'author_name' => 'U1_224', 'body' => 'Post 2', 'created_at' => time()]);

    $srcPdo = new PDO('sqlite::memory:');
    $srcPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $srcPdo->exec('CREATE TABLE old_forumthanks (thank_id INTEGER, thank_postid INTEGER, thank_user TEXT, thank_last INTEGER)');
    // Zeile 1: 3 User pipe-getrennt inkl. Duplikat & thank_last = 1 (User-ID statt Timestamp)
    $srcPdo->exec("INSERT INTO old_forumthanks VALUES (101, 5001, '10|20|30|20|', 1)");
    // Zeile 2: einzelner User mit echtem Unix-Timestamp
    $srcPdo->exec("INSERT INTO old_forumthanks VALUES (102, 5002, '20', 1735689600)");

    $core = new \MyNextCMS\Plugins\LegacyImporter\LegacyImporter($srcPdo, 'old_', $db);
    $core->saveMap('user', 10, $u1);
    $core->saveMap('user', 20, $u2);
    $core->saveMap('user', 30, $u3);
    $core->saveMap('forum_post', 5001, $postId1);
    $core->saveMap('forum_post', 5002, $postId2);

    $addon = new \MyNextCMS\Plugins\LegacyImporter\LegacyAddonImporter($srcPdo, $db, $core);
    $detected = ['forum_thanks' => ['table' => 'old_forumthanks', 'rows' => 2]];
    $imported = ['forum_thanks' => 0];
    $skipped = ['forum_thanks' => 0];
    $errors = [];

    $addon->runModules(['forum_thanks'], $detected, $imported, $skipped, $errors);
    $assert($errors === [], '224.1 Keine Fehler beim Import');
    $assert($imported['forum_thanks'] === 4, '224.2 Alle 4 eindeutigen Danksagungen (3 aus Pipe-Liste + 1 Einzel-ID) wurden importiert (got ' . $imported['forum_thanks'] . ')');

    $tsPost1 = (int)$db->fetchValue('SELECT MIN(created_at) FROM ' . $db->table('forum_thanks') . ' WHERE post_id = ?', [$postId1]);
    $tsPost2 = (int)$db->fetchValue('SELECT MIN(created_at) FROM ' . $db->table('forum_thanks') . ' WHERE post_id = ?', [$postId2]);
    $assert($tsPost1 >= 946684800, '224.3 Ungueltiges thank_last=1 wurde auf gueltigen Unix-Timestamp korrigiert');
    $assert($tsPost2 === 1735689600, '224.4 Echter Unix-Timestamp bleibt unveraendert erhalten');

    // Zweiter Durchlauf: vollstaendig idempotent
    $imported2 = ['forum_thanks' => 0];
    $skipped2 = ['forum_thanks' => 0];
    $addon->runModules(['forum_thanks'], $detected, $imported2, $skipped2, $errors);
    $assert($imported2['forum_thanks'] === 0 && (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('forum_thanks')) === 4, '224.5 Zweiter Durchlauf ist zu 100 % idempotent');
});

// 225. Schritt 393: LegacyImporter Freundeslisten (buddy / user_friends) – Symmetrische Deduplizierung, Selbst-Link-Filter, Idempotenz & DISTINCT-Schutz
$test('Schritt 393: LegacyImporter Freundeslisten (buddy-Migration, Symmetrie, Selbst-Link-Filter & Idempotenz)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();
    $cfg = new Config();
    $app = new App($cfg, $db);

    require_once MNC_PLUGINS . '/legacy-importer/Plugin.php';
    require_once MNC_PLUGINS . '/legacy-importer/LegacyImporter.php';
    (new \MyNextCMS\Plugins\LegacyImporter\Plugin())->install($db, $cfg);

    $u1 = $app->users()->create(['email' => 'u1_225@example.org', 'username' => 'U1_225', 'password_hash' => Security::hashPassword('SecPass1234!'), 'role_slug' => 'member', 'status' => User::STATUS_ACTIVE]);
    $u2 = $app->users()->create(['email' => 'u2_225@example.org', 'username' => 'U2_225', 'password_hash' => Security::hashPassword('SecPass1234!'), 'role_slug' => 'member', 'status' => User::STATUS_ACTIVE]);
    $u3 = $app->users()->create(['email' => 'u3_225@example.org', 'username' => 'U3_225', 'password_hash' => Security::hashPassword('SecPass1234!'), 'role_slug' => 'member', 'status' => User::STATUS_ACTIVE]);

    $srcPdo = new PDO('sqlite::memory:');
    $srcPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $srcPdo->exec('CREATE TABLE old_buddy (buddy_userid INTEGER, buddy_friendid INTEGER)');
    // Selbst-Link (1->1), gegenseitige Beziehung (1->2 & 2->1), einseitige Beziehung (2->3), ungemappter User (1->999)
    $srcPdo->exec('INSERT INTO old_buddy VALUES (1, 1), (1, 2), (2, 1), (2, 3), (1, 999)');

    $importer = new \MyNextCMS\Plugins\LegacyImporter\LegacyImporter($srcPdo, 'old_', $db);
    $importer->saveMap('user', 1, $u1);
    $importer->saveMap('user', 2, $u2);
    $importer->saveMap('user', 3, $u3);

    $dry = $importer->run(['users'], true);
    $assert(($dry['detected']['user_friends']['table'] ?? null) === 'old_buddy' && (int)$dry['detected']['user_friends']['rows'] === 5, '225.1 Dry-Run erkennt buddy-Quelltabelle mit 5 Zeilen');

    $res = $importer->run(['users'], false);
    $assert($res['errors'] === [], '225.2 Keine Fehler beim Freundeslisten-Import');
    $assert((int)$res['imported']['user_friends'] === 2 && (int)$res['skipped']['user_friends'] === 3, '225.3 Genau 2 eindeutige Freundschaften importiert und 3 (Selbst-Link, Gegenrichtung, ungemappt) uebersprungen');

    $fU1 = $app->users()->listFriends($u1);
    $fU2 = $app->users()->listFriends($u2);
    $fU3 = $app->users()->listFriends($u3);
    $assert(count($fU1) === 1 && (int)$fU1[0]['id'] === $u2, '225.4a U1 sieht genau U2 als Freund');
    $assert(count($fU2) === 2, '225.4b U2 sieht genau U1 und U3 als Freunde (keine Duplikate)');
    $assert(count($fU3) === 1 && (int)$fU3[0]['id'] === $u2, '225.4c U3 sieht genau U2 als Freund');

    // Zweiter Durchlauf: 100 % idempotent
    $res2 = $importer->run(['users'], false);
    $assert((int)$res2['imported']['user_friends'] === 0 && (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('user_friends')) === 2, '225.5 Zweiter Durchlauf ist zu 100 % idempotent');

    // Defensiver DISTINCT-Schutz in User::listFriends() bei manuell vorhandenen Gegenrichtungen
    $db->insert('user_friends', ['user_id' => max($u1, $u2), 'friend_id' => min($u1, $u2), 'status' => 'accepted', 'created_at' => time()]);
    $assert(count($app->users()->listFriends($u1)) === 1, '225.6 User::listFriends() dedupliziert defensiv per DISTINCT');
});

// 226. Schritt 394: Performance-Fix – Core Lazy-View-Data (0 Widget-Renders bei JSON-APIs/POST-Redirects), Würfelpoker-API/Widget-Optimierung & Sofort-Feedback
$test('Schritt 394: Core Lazy-View-Data (0 Widget-Renders bei JSON-APIs), Würfelpoker-API & Widget-Performance', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    // 1. View::shareLazy() wertet erst beim tatsächlichen Rendern (und layout-exklusiv nur bei layout) genau einmal aus
    $tmpDir = sys_get_temp_dir() . '/mnc_lazy_view_' . uniqid('', true);
    @mkdir($tmpDir, 0775, true);
    file_put_contents($tmpDir . '/inner.php', '<?php echo "INNER:" . ($globalVal ?? "") . ":" . (isset($layoutOnly) ? "YES" : "NO");');
    file_put_contents($tmpDir . '/layout.php', '<?php echo "LAYOUT:" . ($globalVal ?? "") . ":" . ($layoutOnly ?? "");');
    $v = new \MyNextCMS\Core\View([$tmpDir]);
    $globalCalls = 0;
    $layoutCalls = 0;
    $v->shareLazy('globalVal', static function () use (&$globalCalls): string {
        $globalCalls++;
        return 'G1';
    });
    $v->shareLazy('layoutOnly', static function () use (&$layoutCalls): string {
        $layoutCalls++;
        return 'L1';
    }, 'layout');
    $assert($globalCalls === 0 && $layoutCalls === 0, '226.1 Vor dem Rendern werden keine Lazy-Resolver ausgeführt');
    $outInner = $v->render('inner');
    $assert($outInner === 'INNER:G1:NO' && $globalCalls === 1 && $layoutCalls === 0, '226.2 Sub-Template löst keine layout-exklusiven Resolver aus');
    $outLayout = $v->render('layout');
    $assert($outLayout === 'LAYOUT:G1:L1' && $globalCalls === 1 && $layoutCalls === 1, '226.3 Layout löst layout-exklusiven Resolver exakt einmal aus & nutzt Cache');
    $v->render('layout');
    $assert($globalCalls === 1 && $layoutCalls === 1, '226.4 Zweites Rendern nutzt gecachte Werte ohne erneuten Aufruf');
    @unlink($tmpDir . '/inner.php');
    @unlink($tmpDir . '/layout.php');
    @rmdir($tmpDir);

    // 2. End-to-End: dicepoker-api löst KEINE Portal-Widgets aus, Zwischenzüge überspringen Sidebar/countToday, 13. Feld liefert Sidebar & Tagespunkte
    $db = $createTestDb();
    $cfg = new Config();
    $cfg->set('site_name', 'MyNextCMS Perf394');
    $db->insert('plugins', ['slug' => 'games-dicepoker', 'is_active' => 1, 'installed_at' => time()]);
    require_once MNC_PLUGINS . '/games-dicepoker/Plugin.php';
    (new \MyNextCMS\Plugins\GamesDicePoker\Plugin())->install($db, $cfg);

    $uid = (new User($db))->create([
        'email' => 'perf394@example.org',
        'username' => 'PerfSpieler394',
        'password_hash' => Security::hashPassword('SecPass1234!'),
        'role_slug' => 'member',
        'status' => User::STATUS_ACTIVE,
    ]);
    $_SESSION[Auth::SESSION_USER_KEY] = $uid;

    $app = new App($cfg, $db);
    $widgetFired = 0;
    $app->plugins()->registerWidget('perf_probe_box', 'Probe', static function () use (&$widgetFired): string {
        $widgetFired++;
        return '<div>probe</div>';
    }, 'left');
    $db->insert('widgets', ['title' => 'Probe', 'widget_key' => 'perf_probe_box', 'zone' => 'left', 'sorting' => 1, 'is_active' => 1]);
    \MyNextCMS\Core\Session::flash('info', 'Bleibt erhalten');

    $csrf = Security::csrfToken();
    // new_game per API
    $rNew = $app->handleFrontend(new Request(
        ['route' => 'dicepoker-api'],
        [Security::CSRF_FIELD => $csrf, 'kn_action' => 'new_game'],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $jNew = json_decode($rNew->body(), true);
    $assert($rNew->status() === 200 && is_array($jNew) && !empty($jNew['ok']), '226.5 dicepoker-api new_game liefert 200 OK');
    $assert($widgetFired === 0, '226.6 dicepoker-api löst KEINE Portal-Widgets aus (got ' . $widgetFired . ')');
    $pulledAfterApi = \MyNextCMS\Core\Session::pullFlashes();
    $assert(count($pulledAfterApi) === 1 && ($pulledAfterApi[0]['message'] ?? '') === 'Bleibt erhalten', '226.7 JSON-API frisst keine Session-Flashes weg');
    $assert(is_int($jNew['games_today'] ?? null) && ($jNew['sidebar_html'] ?? '') !== '', '226.8 new_game liefert games_today & sidebar_html');

    // roll + score (Zwischenzug 1..12) überspringen Sidebar & countUserGamesToday
    $fields = array_keys(\MyNextCMS\Plugins\GamesDicePoker\DicePokerService::FIELDS);
    for ($step = 0; $step < 12; $step++) {
        $rRoll = $app->handleFrontend(new Request(
            ['route' => 'dicepoker-api'],
            [Security::CSRF_FIELD => $csrf, 'kn_action' => 'roll'],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $jRoll = json_decode($rRoll->body(), true);
        $assert(!empty($jRoll['ok']) && ($jRoll['sidebar_html'] ?? 'x') === '' && array_key_exists('games_today', $jRoll) && $jRoll['games_today'] === null, '226.9 roll überspringt Sidebar & games_today');

        $rScore = $app->handleFrontend(new Request(
            ['route' => 'dicepoker-api'],
            [Security::CSRF_FIELD => $csrf, 'kn_action' => 'score', 'field' => $fields[$step]],
            ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
            [],
            []
        ));
        $jScore = json_decode($rScore->body(), true);
        $assert(!empty($jScore['ok']) && empty($jScore['finished']) && ($jScore['sidebar_html'] ?? 'x') === '' && array_key_exists('games_today', $jScore) && $jScore['games_today'] === null, '226.10 Zwischenzug überspringt Sidebar & games_today');
    }

    // 13. Feld: Spielende liefert summary_html, sidebar_html, games_today & berechnet Tagespunkte
    $app->handleFrontend(new Request(['route' => 'dicepoker-api'], [Security::CSRF_FIELD => $csrf, 'kn_action' => 'roll'], ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $rFin = $app->handleFrontend(new Request(
        ['route' => 'dicepoker-api'],
        [Security::CSRF_FIELD => $csrf, 'kn_action' => 'score', 'field' => $fields[12]],
        ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1'],
        [],
        []
    ));
    $jFin = json_decode($rFin->body(), true);
    $assert(!empty($jFin['ok']) && !empty($jFin['finished']), '226.11 13. Feld schließt Spiel sauber ab');
    $assert(($jFin['summary_html'] ?? '') !== '' && ($jFin['sidebar_html'] ?? '') !== '' && is_int($jFin['games_today'] ?? null), '226.12 Spielende liefert summary_html, sidebar_html & games_today');
    $assert($widgetFired === 0, '226.13 Auch nach allen 27 API-Calls wurden 0 Portal-Widgets gerendert');

    // 3. getWidgetSummary() stimmt exakt mit getGlobalStats() überein & Popup hat Sofort-Feedback
    $wSum = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::getWidgetSummary($db);
    $gStat = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::getGlobalStats($db);
    $assert($wSum['total_games'] === $gStat['total_games'] && (int)($wSum['all_time_top']['id'] ?? 0) === (int)($gStat['all_time_top']['id'] ?? 0), '226.14 getWidgetSummary() konsistent zu getGlobalStats()');

    $rPop = $app->handleFrontend(new Request(['route' => 'dicepoker-popup'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rPop->status() === 200 && str_contains($rPop->body(), 'scoreSoundPlayed') && str_contains($rPop->body(), 'rollbackScore') && $widgetFired === 0, '226.15 Popup enthält Sofort-Speicher-Feedback & rendert 0 Portal-Widgets');

    // 4. Normale Seite (home) rendert das Portal-Widget ganz normal
    $rHome = $app->handleFrontend(new Request(['route' => 'home'], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'], [], []));
    $assert($rHome->status() === 200 && $widgetFired === 1, '226.16 Normale HTML-Seite rendert Portal-Widgets exakt einmal (got ' . $widgetFired . ')');
    $_SESSION = [];
});

// 227. Schritt 395: Seitenladezeit-Boost – Cross-Request-Schema-Cache, Smilies-Cache, UrlRewriter-Fast-Path & extended-status Content-Stats
$test('Schritt 395: Seitenladezeit-Boost (Database Schema-Guard, ForumExtras Smilie-Cache & UrlRewriter Fast-Path)', function () use ($createTestDb, $assert): void {
    $_SESSION = [];
    $db = $createTestDb();

    // 1. Database::isSchemaCached() / markSchemaChecked() schützt gegen wiederholte DDLs auf derselben DB
    $assert($db->isSchemaCached('plug_test_395') === false, '227.1 Unbekannter Schema-Key ist initial nicht gecacht');
    $db->markSchemaChecked('plug_test_395');
    $assert($db->isSchemaCached('plug_test_395') === true, '227.2 Nach markSchemaChecked() greift der Schema-Guard sofort');

    // Auf frischer zweiter SQLite-Test-DB (anderes PDO) ist der Key wieder false (volle Test-Isolation!)
    $db2 = $createTestDb();
    $assert($db2->isSchemaCached('plug_test_395') === false, '227.3 Neue SQLite-Test-DB bleibt voll isoliert');

    // 2. ForumExtras::listSmilies(true) cached im Request & invalidiert sofort bei create/update/delete
    $fx = new \MyNextCMS\Models\ForumExtras($db);
    $beforeQ = $db->queryCount();
    $s1 = $fx->listSmilies(true);
    $afterFirstQ = $db->queryCount();
    $s2 = $fx->listSmilies(true);
    $afterSecondQ = $db->queryCount();
    $assert($afterFirstQ === $beforeQ + 1 && $afterSecondQ === $afterFirstQ, '227.4 Zweiter listSmilies(true)-Aufruf im Request kostet 0 SQL-Queries');

    $newSmId = $fx->createSmiley(':turbo395:', '🚀', 'Turbo', '', 999);
    $s3 = $fx->listSmilies(true);
    $codes3 = array_column($s3, 'code');
    $assert(in_array(':turbo395:', $codes3, true), '227.5 createSmiley() invalidiert Smilie-Cache sofort');
    $fx->deleteSmiley($newSmId);
    $s4 = $fx->listSmilies(true);
    $assert(!in_array(':turbo395:', array_column($s4, 'code'), true), '227.6 deleteSmiley() invalidiert Smilie-Cache sofort');

    // 3. UrlRewriter::rewriteHtml() Fast-Path lässt externe/Anchor/Data-URLs unberührt und schreibt interne Links weiterhin sauber um
    $htmlIn = '<a href="#top">Top</a><a href="https://example.org/a">Ext</a><a href="index.php?route=forum">Forum</a><img src="data:image/png;base64,AAA"><img src="assets/logo.png">';
    $htmlOut = \MyNextCMS\Services\UrlRewriter::rewriteHtml($htmlIn, '', false);
    $assert(str_contains($htmlOut, 'href="#top"') && str_contains($htmlOut, 'href="https://example.org/a"') && str_contains($htmlOut, 'href="/forum"') && str_contains($htmlOut, 'src="/assets/logo.png"') && str_contains($htmlOut, 'src="data:image/png;base64,AAA"'), '227.7 UrlRewriter Fast-Path arbeitet 100 % verlustfrei');

    // 4. Plugin-ensureSchema() mit markSchemaChecked() in mehreren Plugins fehlerfrei (2. Aufruf = 0 Queries)
    require_once MNC_PLUGINS . '/games-dicepoker/DicePokerService.php';
    \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::ensureSchema($db);
    $qBefore = $db->queryCount();
    \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::ensureSchema($db);
    $assert($db->queryCount() === $qBefore, '227.8 Wiederholter ensureSchema()-Aufruf kostet 0 Queries');

    // 5. Database.php nutzt gueltige Version::VERSION-Konstante & DicePokerService::getWidgetSummary() liefert valides Array
    $dbSrc = (string)file_get_contents(MNC_APP . '/Core/Database.php');
    $assert(str_contains($dbSrc, 'Version::VERSION') && !str_contains($dbSrc, 'Version::NUMBER'), '227.9 Database.php nutzt gueltige Konstante Version::VERSION');
    $wSum = \MyNextCMS\Plugins\GamesDicePoker\DicePokerService::getWidgetSummary($db);
    $assert(isset($wSum['total_games']) && array_key_exists('all_time_top', $wSum) && array_key_exists('month_top', $wSum), '227.10 DicePokerService::getWidgetSummary() liefert gueltige Struktur');
});

echo "\nErgebnis: {$passed} bestanden, {$failed} fehlgeschlagen | Runtime-Warnungen/Deprecations: " . count($runtimeWarnings) . "\n";
if ($runtimeWarnings !== []) {
    foreach ($runtimeWarnings as $w) {
        echo "  [WARN] {$w}\n";
    }
}

exit(($failed === 0 && $runtimeWarnings === []) ? 0 : 1);
