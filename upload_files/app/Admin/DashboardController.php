<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Models\User;

/**
 * 1:1 ACP-Übersicht: Schnellfinder (Benutzer-/Inhaltssuche + 6 Live-Zähler),
 * vereinte 2-Spalten-Liste (15 Neue Benutzer | 15 Neue Inhalte inkl. Verweise) & ACP-Footer.
 */
final class DashboardController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function index(Request $request): Response
    {
        $app = $this->admin->app();
        $db = $app->db();
        $usersTable = $db->table('users');
        $contentsTable = $db->table('contents');

        // Schnellfinder-Zähler (links: Benutzer)
        $pendingUsers = (int)($db->fetchValue("SELECT COUNT(*) FROM {$usersTable} WHERE status = ?", [User::STATUS_PENDING]) ?? 0);
        $unusedUsers = (int)($db->fetchValue("SELECT COUNT(*) FROM {$usersTable} WHERE status = ? AND last_activity_at = 0 AND is_main_admin = 0", [User::STATUS_ACTIVE]) ?? 0);
        $bannedUsers = (int)($db->fetchValue("SELECT COUNT(*) FROM {$usersTable} WHERE status = ?", [User::STATUS_BANNED]) ?? 0);

        // Schnellfinder-Zähler (rechts: Inhalte inkl. Weblinks/Verweise)
        $pendingSubmissions = (int)($db->fetchValue("SELECT COUNT(*) FROM {$contentsTable} WHERE status = 'pending'") ?? 0);
        $pendingComments = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('comments') . " WHERE status != 'approved'") ?? 0);
        $openBroken = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('broken_reports') . " WHERE status = 'open'") ?? 0);

        $quickFinderLeft = [
            [
                'label' => 'Nicht aktivierte Benutzerkonten',
                'count' => $pendingUsers,
                'route' => 'users&status=0',
                'alert' => $pendingUsers > 0,
            ],
            [
                'label' => 'Ungenutzte Benutzerkonten',
                'count' => $unusedUsers,
                'route' => 'users&online_days=never',
                'alert' => false,
            ],
            [
                'label' => 'Zu löschende Benutzerkonten',
                'count' => $bannedUsers,
                'route' => 'users&status=2',
                'alert' => $bannedUsers > 0,
            ],
        ];

        $quickFinderRight = [
            [
                'label' => 'Unbearbeitete Einsendungen',
                'count' => $pendingSubmissions,
                'route' => 'submissions',
                'alert' => $pendingSubmissions > 0,
            ],
            [
                'label' => 'Neue Kommentare (Inhalte)',
                'count' => $pendingComments,
                'route' => 'comments',
                'alert' => $pendingComments > 0,
            ],
            [
                'label' => 'Defekte gemeldete (Inhalte)',
                'count' => $openBroken,
                'route' => 'broken-reports',
                'alert' => $openBroken > 0,
            ],
        ];

        // Neue Benutzer (bis zu 15)
        $latestUsers = $db->fetchAll(
            "SELECT id, username, nickname, role_slug, is_main_admin, status, created_at
             FROM {$usersTable}
             ORDER BY created_at DESC, id DESC
             LIMIT 15"
        );

        // Neue Inhalte (alle 5 Inhaltstypen inkl. Verweise einheitlich aus mnc_contents, bis zu 15)
        $contentRows = $db->fetchAll(
            "SELECT id, content_type, title, created_at
             FROM {$contentsTable}
             ORDER BY created_at DESC, id DESC
             LIMIT 15"
        );

        $latestContents = [];
        foreach ($contentRows as $row) {
            $latestContents[] = [
                'id' => (int)$row['id'],
                'content_type' => (string)$row['content_type'],
                'title' => (string)$row['title'],
                'created_at' => (int)$row['created_at'],
                'edit_url' => 'index.php?route=content-edit&id=' . (int)$row['id'],
            ];
        }

        $backups = $this->admin->backup()->listBackups();
        $lastBackup = $backups[0] ?? null;

        $warnings = [];
        if (is_file(MNC_ROOT . '/install.php')) {
            $warnings[] = 'Sicherheitswarnung: Die Datei install.php liegt noch im Webroot. Bitte per FTP löschen!';
        }
        if ($app->config()->getBool('site_maintenance', false)) {
            $warnings[] = 'Hinweis: Der globale Wartungsmodus ist derzeit AKTIV (nur Administratoren sehen das Frontend).';
        }
        $backupDays = max(0, min(365, $app->config()->getInt('backup_reminder_days', 14)));
        if (!$app->isDemoMode() && $backupDays > 0 && ($lastBackup === null || (time() - (int)$lastBackup['created_at']) > $backupDays * 86400)) {
            $warnings[] = 'Backup-Empfehlung: Seit über ' . $backupDays . ' Tagen wurde kein Datenbank-Backup erstellt.';
        }

        return $this->admin->render('dashboard', [
            'pageTitle' => $app->translator()->get('acp.dashboard_title'),
            'quickFinderLeft' => $quickFinderLeft,
            'quickFinderRight' => $quickFinderRight,
            'latestUsers' => $latestUsers,
            'latestContents' => $latestContents,
            'warnings' => $warnings,
        ]);
    }
}
