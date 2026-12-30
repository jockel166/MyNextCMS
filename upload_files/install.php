<?php
declare(strict_types=1);

/**
 * MyNextCMS 1.0 – Geführter Web-Installer (Zero-Dependency, 100 % Clean-Room, PHP 8.5+).
 */

require_once __DIR__ . '/app/bootstrap.php';

use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Core\Version;
use MyNextCMS\Services\Icons;
use MyNextCMS\Services\Installer;

$request = Request::fromGlobals();
Session::start($request->isHttps());

$configFile = MNC_CONFIG . '/config.php';
$existingConfig = new Config($configFile);

// Harte Sicherheitssperre: Sobald installiert, keine Neuinstallation über install.php erlauben
if ($existingConfig->isInstalled() && Session::get('_mnc_install_just_finished') !== true) {
    http_response_code(403);
    $e = static fn(mixed $v): string => Security::escape($v);
    ?>
    <!doctype html>
    <html lang="de">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>MyNextCMS Installer gesperrt</title>
        <link rel="stylesheet" href="assets/css/base.css">
    </head>
    <body class="mnc-install-body">
        <main class="mnc-install-shell">
            <div class="mnc-card">
                <div class="mnc-install-head">
                    <span class="mnc-brand-badge"><?= Icons::svg('shield', 22) ?></span>
                    <div>
                        <h1>Installation bereits abgeschlossen</h1>
                        <p class="mnc-muted">MyNextCMS <?= $e(Version::VERSION) ?></p>
                    </div>
                </div>
                <div class="mnc-alert mnc-alert-warning">
                    <strong>Sicherheitshinweis:</strong> <code>config/config.php</code> ist bereits als installiert markiert.
                    Bitte löschen Sie <code>install.php</code> per FTP von Ihrem Server.
                </div>
                <p><a class="mnc-btn mnc-btn-primary" href="index.php">Zur Startseite</a></p>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}

$step = max(1, min(4, $request->getInt('step', 1)));
$errors = [];
$e = static fn(mixed $v): string => Security::escape($v);

$dbState = Session::get('_mnc_install_db', [
    'host' => 'localhost',
    'port' => 3306,
    'database' => 'mynextcms',
    'username' => '',
    'password' => '',
    'prefix' => Version::DEFAULT_PREFIX,
]);

$defaultUrl = ($request->isHttps() ? 'https://' : 'http://') . $request->host();
$setupState = Session::get('_mnc_install_setup', [
    'site_name' => 'MyNextCMS',
    'site_url' => $defaultUrl,
    'site_email' => 'info@' . preg_replace('/:\d+$/', '', $request->host()),
    'site_theme' => 'default:petrol',
    'admin_username' => 'Admin',
    'admin_email' => '',
]);

if ($request->isPost()) {
    if (!Security::verifyCsrf($request->postString(Security::CSRF_FIELD))) {
        $errors[] = 'Die Sicherheitsprüfung (CSRF) ist fehlgeschlagen. Bitte versuchen Sie es erneut.';
    } else {
        $postStep = $request->postInt('action_step', 0);

        if ($postStep === 2) {
            $dbState = [
                'host' => $request->postString('db_host', 'localhost'),
                'port' => max(1, min(65535, $request->postInt('db_port', 3306))),
                'database' => $request->postString('db_name'),
                'username' => $request->postString('db_user'),
                'password' => (string)$request->post('db_pass', ''),
                'prefix' => $request->postString('db_prefix', Version::DEFAULT_PREFIX),
            ];
            Session::set('_mnc_install_db', $dbState);

            try {
                Database::validateIdentifier($dbState['prefix'], true);
                if ($dbState['host'] === '' || $dbState['database'] === '' || $dbState['username'] === '') {
                    throw new \InvalidArgumentException('Host, Datenbankname und Benutzername sind Pflichtfelder.');
                }
                Database::connect(
                    $dbState['host'],
                    $dbState['database'],
                    $dbState['username'],
                    $dbState['password'],
                    $dbState['prefix'],
                    $dbState['port']
                );
                header('Location: install.php?step=3');
                exit;
            } catch (\Throwable $ex) {
                $errors[] = 'Datenbankverbindung fehlgeschlagen: ' . $ex->getMessage();
                $step = 2;
            }
        } elseif ($postStep === 3) {
            $setupState = [
                'site_name' => $request->postString('site_name', 'MyNextCMS'),
                'site_url' => $request->postString('site_url', $defaultUrl),
                'site_email' => $request->postString('site_email'),
                'site_theme' => $request->postString('site_theme', 'default'),
                'admin_username' => $request->postString('admin_username'),
                'admin_email' => $request->postString('admin_email'),
                'admin_password' => (string)$request->post('admin_password', ''),
                'admin_password_confirm' => (string)$request->post('admin_password_confirm', ''),
            ];

            $errors = Installer::validateSetupInput($setupState);
            if ($errors === []) {
                try {
                    Installer::ensureDirectories(MNC_ROOT);
                    $db = Database::connect(
                        (string)$dbState['host'],
                        (string)$dbState['database'],
                        (string)$dbState['username'],
                        (string)$dbState['password'],
                        (string)$dbState['prefix'],
                        (int)$dbState['port']
                    );
                    Installer::runDatabaseSetup($db, $setupState);

                    if (!Installer::writeConfigFile($configFile, [
                        'host' => (string)$dbState['host'],
                        'port' => (int)$dbState['port'],
                        'database' => (string)$dbState['database'],
                        'username' => (string)$dbState['username'],
                        'password' => (string)$dbState['password'],
                        'prefix' => (string)$dbState['prefix'],
                    ])) {
                        throw new \RuntimeException('config/config.php konnte nicht geschrieben werden.');
                    }

                    Session::remove('_mnc_install_db');
                    Session::remove('_mnc_install_setup');
                    Session::set('_mnc_install_just_finished', true);
                    header('Location: install.php?step=4');
                    exit;
                } catch (\Throwable $ex) {
                    $errors[] = 'Installation fehlgeschlagen: ' . $ex->getMessage();
                    $step = 3;
                }
            } else {
                $step = 3;
            }
        }
    }
}

$sysCheck = Installer::systemCheck(MNC_ROOT);
$csrf = Security::csrfToken();
?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MyNextCMS <?= $e(Version::VERSION) ?> – Installation</title>
    <link rel="stylesheet" href="assets/css/base.css">
</head>
<body class="mnc-install-body">
<main class="mnc-install-shell">
    <div class="mnc-card">
        <div class="mnc-install-head">
            <span class="mnc-brand-badge"><?= Icons::svg('layers', 24) ?></span>
            <div>
                <h1>MyNextCMS <?= $e(Version::VERSION) ?> – Installationsassistent</h1>
                <p class="mnc-muted">Zero-Dependency Clean-Room CMS für PHP 8.5+</p>
            </div>
        </div>

        <ol class="mnc-stepper">
            <li class="<?= $step === 1 ? 'is-active' : ($step > 1 ? 'is-done' : '') ?>">1. Systemprüfung</li>
            <li class="<?= $step === 2 ? 'is-active' : ($step > 2 ? 'is-done' : '') ?>">2. Datenbank</li>
            <li class="<?= $step === 3 ? 'is-active' : ($step > 3 ? 'is-done' : '') ?>">3. Seite & Admin</li>
            <li class="<?= $step === 4 ? 'is-active' : '' ?>">4. Fertig</li>
        </ol>

        <?php if ($errors !== []): ?>
            <div class="mnc-alert mnc-alert-danger">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= $e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <h2>Schritt 1: Server- & Berechtigungsprüfung</h2>
            <table class="mnc-table">
                <thead>
                    <tr>
                        <th>Prüfpunkt</th>
                        <th>Status</th>
                        <th>Hinweis</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($sysCheck['checks'] as $c): ?>
                    <tr>
                        <td><?= $e($c['label']) ?></td>
                        <td>
                            <span class="mnc-pill <?= $c['ok'] ? 'mnc-pill-ok' : ($c['required'] ? 'mnc-pill-err' : 'mnc-pill-warn') ?>">
                                <?= $c['ok'] ? 'OK' : ($c['required'] ? 'Fehlt' : 'Optional') ?>
                            </span>
                        </td>
                        <td><?= $e($c['detail']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="mnc-form-actions">
                <?php if ($sysCheck['ok']): ?>
                    <a class="mnc-btn mnc-btn-primary" href="install.php?step=2">Weiter zur Datenbank</a>
                <?php else: ?>
                    <span class="mnc-alert mnc-alert-danger">Bitte beheben Sie zuerst alle rot markierten Pflichtpunkte und laden Sie die Seite neu.</span>
                <?php endif; ?>
            </div>

        <?php elseif ($step === 2): ?>
            <h2>Schritt 2: Datenbankverbindung (MySQL / MariaDB)</h2>
            <form method="post" action="install.php?step=2" class="mnc-form">
                <input type="hidden" name="<?= $e(Security::CSRF_FIELD) ?>" value="<?= $e($csrf) ?>">
                <input type="hidden" name="action_step" value="2">
                <div class="mnc-grid-2">
                    <label class="mnc-field">
                        <span>Datenbank-Host</span>
                        <input type="text" name="db_host" value="<?= $e($dbState['host']) ?>" required>
                    </label>
                    <label class="mnc-field">
                        <span>Port</span>
                        <input type="number" name="db_port" value="<?= $e($dbState['port']) ?>" min="1" max="65535" required>
                    </label>
                </div>
                <div class="mnc-grid-2">
                    <label class="mnc-field">
                        <span>Datenbankname</span>
                        <input type="text" name="db_name" value="<?= $e($dbState['database']) ?>" required>
                    </label>
                    <label class="mnc-field">
                        <span>Tabellenpräfix</span>
                        <input type="text" name="db_prefix" value="<?= $e($dbState['prefix']) ?>" pattern="[a-zA-Z][a-zA-Z0-9_]{0,30}" required>
                    </label>
                </div>
                <div class="mnc-grid-2">
                    <label class="mnc-field">
                        <span>Benutzername</span>
                        <input type="text" name="db_user" value="<?= $e($dbState['username']) ?>" required>
                    </label>
                    <label class="mnc-field">
                        <span>Passwort</span>
                        <input type="password" name="db_pass" value="" autocomplete="new-password">
                    </label>
                </div>
                <div class="mnc-form-actions">
                    <a class="mnc-btn" href="install.php?step=1">Zurück</a>
                    <button type="submit" class="mnc-btn mnc-btn-primary">Verbindung testen & weiter</button>
                </div>
            </form>

        <?php elseif ($step === 3): ?>
            <h2>Schritt 3: Website & Hauptadministrator einrichten</h2>
            <form method="post" action="install.php?step=3" class="mnc-form">
                <input type="hidden" name="<?= $e(Security::CSRF_FIELD) ?>" value="<?= $e($csrf) ?>">
                <input type="hidden" name="action_step" value="3">
                <div class="mnc-grid-2">
                    <label class="mnc-field">
                        <span>Seitenname</span>
                        <input type="text" name="site_name" value="<?= $e($setupState['site_name']) ?>" required maxlength="100">
                    </label>
                    <label class="mnc-field">
                        <span>Website-URL</span>
                        <input type="url" name="site_url" value="<?= $e($setupState['site_url']) ?>" required>
                    </label>
                </div>
                <div class="mnc-grid-2">
                    <label class="mnc-field">
                        <span>System-E-Mail-Adresse</span>
                        <input type="email" name="site_email" value="<?= $e($setupState['site_email']) ?>" required>
                    </label>
                    <label class="mnc-field">
                        <span>Standard-Design</span>
                        <?php
                        $designChoices = [
                            'default:petrol' => 'Standard – Petrol (Empfohlen)',
                            'default:blue' => 'Standard – Blau',
                            'default:green' => 'Standard – Grün',
                            'default:orange' => 'Standard – Orange',
                            'default:red' => 'Standard – Rot',
                            'default:violet' => 'Standard – Violett',
                            'default:pink' => 'Standard – Pink',
                            'default:brown' => 'Standard – Braun',
                            'default:sand' => 'Standard – Sand',
                            'default:silver' => 'Standard – Silber',
                            'default:black' => 'Standard – Schwarz',
                        ];
                        if (is_dir(MNC_THEMES . '/mynextgaming')) {
                            $designChoices['mynextgaming:light'] = 'MyNextGaming V3 (Hell)';
                            $designChoices['mynextgaming:dark'] = 'MyNextGaming V3 (Dunkel)';
                        }
                        $curDesign = (string)($setupState['site_theme'] ?? 'default:petrol');
                        if (!isset($designChoices[$curDesign])) {
                            $curDesign = 'default:petrol';
                        }
                        ?>
                        <select name="site_theme">
                            <?php foreach ($designChoices as $dKey => $dLabel): ?>
                                <option value="<?= $e($dKey) ?>" <?= $curDesign === $dKey ? 'selected' : '' ?>><?= $e($dLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <hr class="mnc-divider">
                <h3>Hauptadministrator-Konto</h3>
                <div class="mnc-grid-2">
                    <label class="mnc-field">
                        <span>Benutzername</span>
                        <input type="text" name="admin_username" value="<?= $e($setupState['admin_username']) ?>" required minlength="3" maxlength="32">
                    </label>
                    <label class="mnc-field">
                        <span>Admin-E-Mail (Login)</span>
                        <input type="email" name="admin_email" value="<?= $e($setupState['admin_email']) ?>" required>
                    </label>
                </div>
                <div class="mnc-grid-2">
                    <label class="mnc-field">
                        <span>Passwort (mind. 8 Zeichen)</span>
                        <input type="password" name="admin_password" required minlength="8" autocomplete="new-password">
                    </label>
                    <label class="mnc-field">
                        <span>Passwort wiederholen</span>
                        <input type="password" name="admin_password_confirm" required minlength="8" autocomplete="new-password">
                    </label>
                </div>
                <div class="mnc-form-actions">
                    <a class="mnc-btn" href="install.php?step=2">Zurück</a>
                    <button type="submit" class="mnc-btn mnc-btn-primary">MyNextCMS jetzt installieren</button>
                </div>
            </form>

        <?php else: ?>
            <?php Session::remove('_mnc_install_just_finished'); ?>
            <h2>Schritt 4: Installation erfolgreich abgeschlossen!</h2>
            <div class="mnc-alert mnc-alert-success">
                Alle <?= count(\MyNextCMS\Core\Schema::tables()) ?> Datenbanktabellen, Standardrollen (inkl. Statusfarben), Benutzergruppen, Grundpaket-FAQs, Ihr Hauptadministrator
                sowie <code>config/config.php</code> wurden erfolgreich eingerichtet.
            </div>
            <div class="mnc-alert mnc-alert-warning">
                <strong>Wichtiger Sicherheitsschritt:</strong> Bitte löschen Sie die Datei <code>install.php</code> jetzt per FTP von Ihrem Webspace!
            </div>
            <div class="mnc-form-actions">
                <a class="mnc-btn mnc-btn-primary" href="index.php?route=login">Zum Login</a>
                <a class="mnc-btn" href="index.php">Zur Startseite</a>
            </div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
