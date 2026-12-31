<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Schema;
use MyNextCMS\Core\Session;
use MyNextCMS\Core\Version;
use MyNextCMS\Models\User;
use MyNextCMS\Services\Installer;
use PDO;

/**
 * ACP-Controller für Datenbank-Backups, Cleanup-Werkzeuge & Systemdiagnose.
 */
final class MaintenanceController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function backup(Request $request): Response
    {
        $app = $this->admin->app();
        $backupService = $this->admin->backup();
        $maintainReport = null;
        $maintainOp = '';

        if ($request->isPost()) {
            $action = $request->postString('maint_action');

            if ($action === 'maintain_tables') {
                $maintainOp = $request->postString('maintain_op', 'check');
                if (!in_array($maintainOp, ['check', 'repair', 'optimize'], true)) {
                    $maintainOp = 'check';
                }
                $maintainReport = $backupService->maintainTables($maintainOp);
                $app->auth()->audit($app->auth()->id(), 'acp.db_maintain_' . $maintainOp, ['tables' => count($maintainReport)], $request->clientIp());
            } elseif ($action === 'export_sql') {
                $rawTables = $request->post('tables', []);
                $selectedTables = is_array($rawTables) ? array_values(array_map('strval', $rawTables)) : [];
                $opts = [
                    'tables' => $selectedTables,
                    'mode' => $request->postString('export_mode', 'both'),
                    'drop_table' => $request->postBool('opt_drop'),
                    'delete_all' => $request->postBool('opt_delete'),
                    'complete_inserts' => $request->postBool('opt_complete'),
                ];
                $saveTarget = $request->postString('save_target', 'download_sql');

                if ($saveTarget === 'server_sql' || $saveTarget === 'server_gz') {
                    $useGz = $saveTarget === 'server_gz';
                    $res = $backupService->createBackup($useGz, $opts);
                    if ($res['ok']) {
                        $app->config()->save($app->db(), 'last_db_backup_at', time(), 'maintenance');
                        $app->auth()->audit($app->auth()->id(), 'acp.backup_created', [
                            'filename' => $res['filename'],
                            'tables' => $res['tables'],
                            'rows' => $res['rows'],
                        ], $request->clientIp());
                        Session::flash(
                            'success',
                            sprintf('Backup „%s“ auf dem Server gespeichert (%d Tabellen, %d Datensätze).', $res['filename'], $res['tables'], $res['rows'])
                        );
                    } else {
                        Session::flash('danger', (string)($res['error'] ?? 'Backup fehlgeschlagen.'));
                    }
                    return Response::redirect('index.php?route=backup');
                }

                // Direkter Browser-Download (.sql oder .sql.gz)
                $dump = $backupService->generateSqlDump($opts);
                if (empty($dump['ok']) || !isset($dump['sql'])) {
                    Session::flash('danger', (string)($dump['error'] ?? 'SQL-Export fehlgeschlagen.'));
                    return Response::redirect('index.php?route=backup');
                }
                $app->config()->save($app->db(), 'last_db_backup_at', time(), 'maintenance');
                $app->auth()->audit($app->auth()->id(), 'acp.backup_downloaded', [
                    'tables' => (int)($dump['tables'] ?? 0),
                    'rows' => (int)($dump['rows'] ?? 0),
                ], $request->clientIp());

                $useGz = ($saveTarget === 'download_gz' && function_exists('gzencode'));
                $payload = $useGz ? (string)gzencode((string)$dump['sql'], 6) : (string)$dump['sql'];
                $fname = 'mynextcms_db_' . date('Y-m-d_H-i-s') . ($useGz ? '.sql.gz' : '.sql');
                $mime = $useGz ? 'application/gzip' : 'application/sql; charset=UTF-8';

                return (new Response($payload, 200, ['Content-Type' => $mime]))
                    ->withHeader('Content-Disposition', 'attachment; filename="' . $fname . '"')
                    ->withHeader('Content-Length', (string)strlen($payload));
            } elseif ($action === 'create_backup') {
                $useGz = $request->postBool('compress_gz');
                $res = $backupService->createBackup($useGz);
                if ($res['ok']) {
                    $app->config()->save($app->db(), 'last_db_backup_at', time(), 'maintenance');
                    $app->auth()->audit($app->auth()->id(), 'acp.backup_created', [
                        'filename' => $res['filename'],
                        'tables' => $res['tables'],
                        'rows' => $res['rows'],
                    ], $request->clientIp());
                    Session::flash(
                        'success',
                        sprintf('Backup "%s" erstellt (%d Tabellen, %d Datensätze).', $res['filename'], $res['tables'], $res['rows'])
                    );
                } else {
                    Session::flash('danger', (string)($res['error'] ?? 'Backup fehlgeschlagen.'));
                }
                return Response::redirect('index.php?route=backup');
            } elseif ($action === 'delete_backup') {
                $file = $request->postString('filename');
                if ($backupService->deleteBackup($file)) {
                    $app->auth()->audit($app->auth()->id(), 'acp.backup_deleted', ['filename' => $file], $request->clientIp());
                    Session::flash('success', 'Backup "' . basename($file) . '" wurde gelöscht.');
                } else {
                    Session::flash('danger', 'Backup konnte nicht gelöscht werden.');
                }
                return Response::redirect('index.php?route=backup');
            } elseif ($action === 'upgrade_schema') {
                $res = Schema::ensureUpToDate($app->db());
                $app->auth()->audit($app->auth()->id(), 'acp.schema_upgraded', $res, $request->clientIp());
                $addedParts = [];
                if ($res['created'] !== []) {
                    $addedParts[] = count($res['created']) . ' Tabelle(n): ' . implode(', ', $res['created']);
                }
                if (!empty($res['columns_added'])) {
                    $addedParts[] = count($res['columns_added']) . ' Spalte(n): ' . implode(', ', $res['columns_added']);
                }
                if ($addedParts !== []) {
                    Session::flash(
                        'success',
                        sprintf('Datenbank-Schema aktualisiert (%d Tabellen geprüft, ergänzt: %s).', $res['checked'], implode(' | ', $addedParts))
                    );
                } else {
                    Session::flash(
                        'success',
                        sprintf('Datenbank-Schema ist bereits vollständig aktuell (%d Core-Tabellen geprüft).', $res['checked'])
                    );
                }
                return Response::redirect('index.php?route=backup');
            } elseif ($action === 'run_admin_cleanup') {
                $refDays = max(1, min(730, $request->postInt('referer_days', 90)));
                $tasks = [
                    'sessions' => $request->postBool('task_sessions'),
                    'referrers' => $request->postBool('task_referrers'),
                    'audit' => $request->postBool('task_audit'),
                    'forum_reads' => $request->postBool('task_forum_reads'),
                    'ratelimit' => $request->postBool('task_temp'),
                    'cache' => $request->postBool('task_temp'),
                    'optimize' => $request->postBool('task_optimize'),
                ];
                $stats = $backupService->runSelectiveCleanup($tasks, 90, 14, $refDays);
                $app->auth()->audit($app->auth()->id(), 'acp.db_admin_cleanup', $stats, $request->clientIp());
                Session::flash(
                    'success',
                    sprintf(
                        'Admin Clean-up abgeschlossen: %d Sessions, %d Referer, %d Audit-Einträge, %d Foren-Lesemarkierungen, %d Temp-/Cache-Dateien entfernt, %d Tabellen optimiert.',
                        $stats['expired_sessions'],
                        $stats['old_referrers'],
                        $stats['old_audit_logs'],
                        $stats['old_forum_reads'],
                        $stats['ratelimit_files'] + $stats['cache_files'],
                        $stats['optimized_tables']
                    )
                );
                return Response::redirect('index.php?route=backup');
            } elseif ($action === 'run_cleanup') {
                $auditDays = max(7, min(3650, $request->postInt('audit_days', 90)));
                $pendingDays = max(1, min(365, $request->postInt('pending_days', 14)));
                $stats = $backupService->runCleanup($auditDays, $pendingDays);
                $app->auth()->audit($app->auth()->id(), 'acp.cleanup_executed', $stats, $request->clientIp());
                Session::flash(
                    'success',
                    sprintf(
                        'Bereinigung abgeschlossen: %d Sessions, %d Audit-Einträge, %d unaktivierte Konten, %d Rate-Limit- & %d Cache-Dateien entfernt.',
                        $stats['expired_sessions'],
                        $stats['old_audit_logs'],
                        $stats['stale_pending_users'],
                        $stats['ratelimit_files'],
                        $stats['cache_files']
                    )
                );
                return Response::redirect('index.php?route=backup');
            }
        }

        $tables = $backupService->listTables();
        $backups = $backupService->listBackups();
        $lastBackupAt = $app->config()->getInt('last_db_backup_at', 0);
        if ($lastBackupAt === 0 && $backups !== []) {
            $lastBackupAt = (int)$backups[0]['created_at'];
        }

        return $this->admin->render('misc/backup', [
            'pageTitle' => 'Datenbank',
            'tables' => $tables,
            'backups' => $backups,
            'lastBackupAt' => $lastBackupAt,
            'preview' => $backupService->previewCleanup(90, 14, 90),
            'maintainReport' => $maintainReport,
            'maintainOp' => $maintainOp,
            'canGzip' => function_exists('gzencode'),
        ]);
    }

    public function downloadBackup(Request $request): Response
    {
        $filename = $request->getString('file');
        $path = $this->admin->backup()->resolveBackupFile($filename);
        if ($path === null) {
            return $this->admin->render('error', [
                'pageTitle' => 'Backup nicht gefunden',
                'errorCode' => 404,
                'errorTitle' => 'Backup-Datei nicht gefunden',
                'errorMessage' => 'Die angeforderte Backup-Datei existiert nicht.',
            ], 404);
        }

        $content = (string)file_get_contents($path);
        $safeName = basename($path);
        $mime = str_ends_with($safeName, '.gz') ? 'application/gzip' : 'application/sql; charset=UTF-8';

        return (new Response($content, 200, ['Content-Type' => $mime]))
            ->withHeader('Content-Disposition', 'attachment; filename="' . $safeName . '"')
            ->withHeader('Content-Length', (string)strlen($content));
    }

    public function cleanup(Request $request): Response
    {
        $app = $this->admin->app();
        $backupService = $this->admin->backup();

        $auditDays = max(7, min(3650, $request->isPost() ? $request->postInt('audit_days', 90) : $request->getInt('audit_days', 90)));
        $pendingDays = max(1, min(365, $request->isPost() ? $request->postInt('pending_days', 14) : $request->getInt('pending_days', 14)));
        $refererDays = max(1, min(730, $request->isPost() ? $request->postInt('referer_days', $app->config()->getInt('referer_retention_days', 90)) : $request->getInt('referer_days', $app->config()->getInt('referer_retention_days', 90))));
        $pmDays = max(1, min(3650, $request->isPost() ? $request->postInt('pm_days', 90) : $request->getInt('pm_days', 90)));

        if ($request->isPost()) {
            $action = $request->postString('cleanup_action');
            if ($action === 'run_selective') {
                $cleanTemp = $request->postBool('task_temp');
                $tasks = [
                    'sessions' => $request->postBool('task_sessions'),
                    'deleted_pms' => $request->postBool('task_deleted_pms'),
                    'old_read_pms' => $request->postBool('task_old_read_pms'),
                    'audit' => $request->postBool('task_audit'),
                    'referrers' => $request->postBool('task_referrers'),
                    'forum_reads' => $request->postBool('task_forum_reads'),
                    'pending_users' => $request->postBool('task_pending_users'),
                    'ratelimit' => $cleanTemp || $request->postBool('task_ratelimit'),
                    'cache' => $cleanTemp || $request->postBool('task_cache'),
                    'optimize' => $request->postBool('task_optimize'),
                ];
                $stats = $backupService->runSelectiveCleanup($tasks, $auditDays, $pendingDays, $refererDays, $pmDays);
                $app->auth()->audit($app->auth()->id(), 'acp.system_cleanup', $stats, $request->clientIp());
                Session::flash(
                    'success',
                    sprintf(
                        'System- & DB-Cleanup abgeschlossen: %d Sessions, %d PNs, %d Referer, %d Audit-Logs, %d Foren-Lesemarkierungen, %d Temp-/Cache-Dateien entfernt, %d Tabellen optimiert.',
                        $stats['expired_sessions'],
                        $stats['deleted_pms'] + $stats['old_read_pms'],
                        $stats['old_referrers'],
                        $stats['old_audit_logs'],
                        $stats['old_forum_reads'],
                        $stats['ratelimit_files'] + $stats['cache_files'],
                        $stats['optimized_tables']
                    )
                );
                return Response::redirect('index.php?route=cleanup');
            }

            if ($action === 'upgrade_schema') {
                $res = Schema::ensureUpToDate($app->db());
                $app->auth()->audit($app->auth()->id(), 'acp.schema_upgraded', $res, $request->clientIp());
                Session::flash('success', sprintf('Schema geprüft (%d Tabellen, %d neu, %d Spalten ergänzt).', $res['checked'], count($res['created']), count($res['columns_added'])));
                return Response::redirect('index.php?route=cleanup');
            }
        }

        return $this->admin->render('misc/cleanup', [
            'pageTitle' => $app->translator()->get('acp.cleanup_title'),
            'preview' => $backupService->previewCleanup($auditDays, $pendingDays, $refererDays, $pmDays),
            'auditDays' => $auditDays,
            'pendingDays' => $pendingDays,
            'refererDays' => $refererDays,
            'pmDays' => $pmDays,
        ]);
    }

    /**
     * Messenger Cleanup: bereinigt alte/gelesene Private Nachrichten & beidseitig gelöschte Soft-Deletes (route=messenger-cleanup).
     */
    public function messengerCleanup(Request $request): Response
    {
        $app = $this->admin->app();
        $db = $app->db();
        $pmTable = $db->table('private_messages');
        $days = max(1, min(3650, $request->isPost() ? $request->postInt('days', 180) : $request->getInt('days', 180)));
        $cutoff = time() - ($days * 86400);

        if ($request->isPost()) {
            $action = $request->postString('mc_action');
            $removed = 0;
            if ($action === 'purge_orphans') {
                $removed = $db->execute("DELETE FROM {$pmTable} WHERE deleted_by_sender = 1 AND deleted_by_recipient = 1");
            } elseif ($action === 'purge_read_old') {
                $removed = $db->execute("DELETE FROM {$pmTable} WHERE is_read = 1 AND created_at < ?", [$cutoff]);
            } elseif ($action === 'purge_all_old') {
                $removed = $db->execute("DELETE FROM {$pmTable} WHERE created_at < ?", [$cutoff]);
            }
            $app->auth()->audit($app->auth()->id(), 'acp.messenger_cleanup', ['action' => $action, 'days' => $days, 'removed' => $removed], $request->clientIp());
            Session::flash('success', sprintf('Messenger Cleanup abgeschlossen: %d Private Nachricht(en) wurden entfernt.', $removed));
            return Response::redirect('index.php?route=messenger-cleanup&days=' . $days);
        }

        $stats = [
            'total' => (int)($db->fetchValue("SELECT COUNT(*) FROM {$pmTable}") ?? 0),
            'unread' => (int)($db->fetchValue("SELECT COUNT(*) FROM {$pmTable} WHERE is_read = 0") ?? 0),
            'orphans' => (int)($db->fetchValue("SELECT COUNT(*) FROM {$pmTable} WHERE deleted_by_sender = 1 AND deleted_by_recipient = 1") ?? 0),
            'read_old' => (int)($db->fetchValue("SELECT COUNT(*) FROM {$pmTable} WHERE is_read = 1 AND created_at < ?", [$cutoff]) ?? 0),
            'all_old' => (int)($db->fetchValue("SELECT COUNT(*) FROM {$pmTable} WHERE created_at < ?", [$cutoff]) ?? 0),
        ];

        return $this->admin->render('misc/messenger_cleanup', [
            'pageTitle' => 'Sonstiges: Messenger Cleanup (PN-Bereinigung)',
            'stats' => $stats,
            'days' => $days,
        ]);
    }

    public function systemInfo(Request $request): Response
    {
        $app = $this->admin->app();

        // Sicheres PHP-Info-Popup (?route=sysinfo&phpinfo=1, nur für Admins mit config.manage, im Demo-Modus gesperrt)
        if ($request->getInt('phpinfo', 0) === 1 && $app->auth()->can('config.manage') && !$app->isDemoMode()) {
            ob_start();
            phpinfo();
            $phpInfoHtml = (string)ob_get_clean();
            return Response::html($phpInfoHtml);
        }

        $pdo = $app->db()->pdo();
        $driver = strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        $dbVersion = '';
        try {
            $dbVersion = (string)$pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        } catch (\Throwable) {
            $dbVersion = $driver;
        }

        // Datenbankname & echte Größe (MariaDB/MySQL via information_schema, SQLite via PRAGMA)
        $dbName = (string)$app->config()->file('db.database', '');
        if ($dbName === '') {
            $dbName = $driver === 'sqlite' ? 'SQLite (lokal)' : '—';
        }
        $dbSizeMnc = 0;
        $dbSizeAll = 0;
        try {
            if ($driver === 'sqlite') {
                $pc = (int)($app->db()->fetchValue('PRAGMA page_count') ?? 0);
                $ps = (int)($app->db()->fetchValue('PRAGMA page_size') ?? 0);
                $dbSizeMnc = $pc * $ps;
                $dbSizeAll = $dbSizeMnc;
            } else {
                $prefLike = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $app->db()->prefix()) . '%';
                $dbSizeMnc = (int)($app->db()->fetchValue(
                    'SELECT COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE ?',
                    [$prefLike]
                ) ?? 0);
                $dbSizeAll = (int)($app->db()->fetchValue(
                    'SELECT COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
                ) ?? 0);
            }
        } catch (\Throwable) {
            $dbSizeMnc = 0;
            $dbSizeAll = 0;
        }

        // CPU-Auslastung (Linux/Unix via sys_getloadavg)
        $load1 = 'n/v';
        $load5 = 'n/v';
        $load15 = 'n/v';
        if (function_exists('sys_getloadavg')) {
            $loads = @sys_getloadavg();
            if (is_array($loads) && count($loads) >= 3) {
                $load1 = (int)round(((float)$loads[0]) * 100) . '%';
                $load5 = (int)round(((float)$loads[1]) * 100) . '%';
                $load15 = (int)round(((float)$loads[2]) * 100) . '%';
            }
        }

        $isDemo = $app->isDemoMode();
        $info = [
            'cms_version' => Version::NAME . ' ' . Version::VERSION . ' (Build ' . Version::BUILD . ')',
            'php_version' => PHP_VERSION,
            'sapi' => PHP_SAPI,
            'os' => $isDemo ? (PHP_OS_FAMILY . ' (Live-Demo-Server)') : (php_uname('s') . ' ' . php_uname('n') . ' ' . php_uname('r') . ' ' . php_uname('m')),
            'server_software' => $isDemo ? 'Webserver (geschützt)' : (string)($_SERVER['SERVER_SOFTWARE'] ?? 'CLI / Eingebaut'),
            'server_time' => date('d.m.Y - H:i:s'),
            'db_driver' => strtoupper($driver) . ($dbVersion !== '' ? ' ' . $dbVersion : ''),
            'db_version' => $dbVersion !== '' ? $dbVersion : strtoupper($driver),
            'db_name' => $isDemo ? 'demo_database (geschützt)' : $dbName,
            'db_prefix' => $app->db()->prefix(),
            'db_size_text' => self::formatBytes($dbSizeMnc) . ' (MyNextCMS) / ' . self::formatBytes($dbSizeAll) . ' (gesamt)',
            'memory_limit' => (string)ini_get('memory_limit'),
            'max_execution_time' => (string)ini_get('max_execution_time') . ' Sek.',
            'upload_max_filesize' => (string)ini_get('upload_max_filesize'),
            'post_max_size' => (string)ini_get('post_max_size'),
            'timezone' => date_default_timezone_get(),
            'avatars_size' => self::formatBytes(self::dirSize(MNC_UPLOADS . '/avatars')),
            'uploads_size' => self::formatBytes(self::dirSize(MNC_UPLOADS)),
            'storage_size' => self::formatBytes(self::dirSize(MNC_STORAGE)),
            'cpu_1' => $load1,
            'cpu_5' => $load5,
            'cpu_15' => $load15,
            'active_theme' => $app->config()->getString('site_theme', 'default'),
            'active_plugins' => (string)count($app->plugins()->booted()),
        ];

        // Schreibrechte-Checks für alle MyNextCMS-Verzeichnisse
        $writableTargets = [
            'config/' => MNC_CONFIG,
            'storage/' => MNC_STORAGE,
            'storage/backups/' => MNC_STORAGE . '/backups',
            'storage/cache/' => MNC_STORAGE . '/cache',
            'uploads/media/' => MNC_UPLOADS . '/media',
            'uploads/avatars/' => MNC_UPLOADS . '/avatars',
            'uploads/catimages/' => MNC_UPLOADS . '/catimages',
            'uploads/photos/' => MNC_UPLOADS . '/photos',
            'uploads/signatures/' => MNC_UPLOADS . '/signatures',
            'uploads/smilies/' => MNC_UPLOADS . '/smilies',
            'uploads/attachments/' => MNC_UPLOADS . '/attachments',
        ];
        $dirChecks = [];
        foreach ($writableTargets as $relLabel => $absPath) {
            if (!is_dir($absPath)) {
                @mkdir($absPath, 0755, true);
            }
            $dirChecks[] = [
                'label' => 'Schreibrechte für ' . $relLabel,
                'writable' => is_dir($absPath) && is_writable($absPath),
            ];
        }

        $extensions = ['pdo', 'pdo_mysql', 'pdo_sqlite', 'gd', 'mbstring', 'json', 'fileinfo', 'curl', 'zip', 'openssl', 'zlib'];
        $extStatus = [];
        foreach ($extensions as $ext) {
            $extStatus[$ext] = extension_loaded($ext);
        }
        $allLoadedExts = get_loaded_extensions();
        sort($allLoadedExts, SORT_NATURAL | SORT_FLAG_CASE);

        // Benutzer & Gäste online + Sicherheits-/Audit-Protokoll (aus Übersicht hierher gebündelt)
        $db = $app->db();
        $usersTable = $db->table('users');
        $sessionsTable = $db->table('sessions');
        $auditTable = $db->table('audit_log');
        $timeoutMin = max(3, min(120, $app->config()->getInt('member_online_timeout_min', 15)));
        $onlineCutoff = time() - ($timeoutMin * 60);

        $onlineUsers = $db->fetchAll(
            "SELECT id, username, role_slug, is_main_admin, is_ghost, last_activity_at
             FROM {$usersTable}
             WHERE status = ? AND last_activity_at >= ?
             ORDER BY last_activity_at DESC LIMIT 40",
            [User::STATUS_ACTIVE, $onlineCutoff]
        );
        $onlineGuests = (int)($db->fetchValue(
            "SELECT COUNT(*) FROM {$sessionsTable} WHERE user_id = 0 AND is_bot = 0 AND updated_at >= ?",
            [$onlineCutoff]
        ) ?? 0);
        $onlineBots = (int)($db->fetchValue(
            "SELECT COUNT(*) FROM {$sessionsTable} WHERE is_bot = 1 AND updated_at >= ?",
            [$onlineCutoff]
        ) ?? 0);
        $recentAudit = $db->fetchAll(
            "SELECT a.id, a.user_id, a.action, a.ip_address, a.created_at, u.username, u.role_slug, u.is_main_admin
             FROM {$auditTable} a
             LEFT JOIN {$usersTable} u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC LIMIT 15"
        );
        $backups = $this->admin->backup()->listBackups();
        $lastBackup = $backups[0] ?? null;

        return $this->admin->render('misc/systeminfo', [
            'pageTitle' => $app->translator()->get('acp.systeminfo_title'),
            'sysInfo' => $info,
            'dirChecks' => $dirChecks,
            'extStatus' => $extStatus,
            'allLoadedExts' => $allLoadedExts,
            'canPhpInfo' => !$isDemo && $app->auth()->can('config.manage'),
            'checks' => Installer::systemCheck(MNC_ROOT)['checks'],
            'tableStats' => $this->admin->backup()->tableStats(),
            'onlineUsers' => $onlineUsers,
            'onlineGuests' => $onlineGuests,
            'onlineBots' => $onlineBots,
            'onlineTimeoutMin' => $timeoutMin,
            'recentAudit' => $recentAudit,
            'lastBackup' => $lastBackup,
        ]);
    }

    private static function dirSize(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $size = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
        return $size;
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
    }
}
