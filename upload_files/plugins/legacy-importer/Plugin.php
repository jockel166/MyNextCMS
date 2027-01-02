<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\LegacyImporter;

require_once __DIR__ . '/LegacyImporter.php';
require_once __DIR__ . '/LegacyAddonImporter.php';

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use PDO;

/**
 * 1-Klick-AddOn #18: Daten-Migrationsassistent 2.0 (Core + 12 AddOn-Bereiche, 0 Core-Patches).
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.legacy_importer', 'Daten-Migrationsassistent (Altportal-Import) ausführen');
        $manager->registerAdminMenuGroup('legacy_importer', 'Daten-Importer', 'upload', 128);
        $manager->registerAdminMenu('legacy_importer', 'legacy-importer', 'Migrationsassistent', 'upload', 'plugin.legacy_importer', 10);

        $manager->adminRouter()->add('legacy-importer', fn(Request $r, AdminApp $admin): Response => $this->handleAdmin($r, $admin), ['GET', 'POST'], 'plugin.legacy_importer');
    }

    public function install(Database $db, Config $config): void
    {
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_import_map` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                entity_type TEXT NOT NULL,
                legacy_id INTEGER NOT NULL,
                target_id INTEGER NOT NULL,
                imported_at INTEGER NOT NULL DEFAULT 0,
                UNIQUE(entity_type, legacy_id)
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_import_map` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `entity_type` VARCHAR(32) NOT NULL,
                `legacy_id` INT UNSIGNED NOT NULL,
                `target_id` INT UNSIGNED NOT NULL,
                `imported_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_entity_legacy` (`entity_type`, `legacy_id`)
            ) {$eng};");
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        // Entfernt ausschließlich die Zuordnungstabelle – bereits importierte CMS-Daten bleiben erhalten!
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_import_map'));
    }

    private function handleAdmin(Request $request, AdminApp $admin): Response
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        $coreModLabels = [
            'users'     => 'Benutzer (MD5-Rehash, Profilfelder, Gaming-IDs & Freundeslisten)',
            'contents'  => 'Kategorien, Themen, News, Artikel, Seiten, Downloads & Links',
            'comments'  => 'Kommentare (Inhalte, Gästebuch & Abstimmungen)',
            'faqs'      => 'FAQ-Kategorien & Fragen',
            'forum'     => 'Forum (Ränge, Präfixe, Boards, Themen, Beiträge & Smilies)',
            'guestbook' => 'Gästebuch-Einträge',
            'polls'     => 'Abstimmungen & Antworten',
            'pm'        => 'Private Nachrichten (Postfach)',
        ];
        $addonModLabels = [
            'shoutbox'     => 'Laberecke / Shoutbox',
            'gallery'      => 'Bildergalerie (Kategorien, Bilder, Kommentare, E-Cards & Favoriten)',
            'calendar'     => 'Eventkalender (Termine & Zusagen)',
            'videos'       => 'Video-Mediathek (Kategorien, Videos, Kommentare & Playlisten)',
            'awards'       => 'User Awards (Auszeichnungen & Verleihungen)',
            'donations'    => 'Spenden, Fixkosten & Clankasse',
            'linkus'       => 'LinkUs-Banner',
            'forum_thanks' => 'Bedankomat (Forum-Danke)',
            'ticker'       => 'Site-Ticker / Crawler (4 Slots)',
            'squads'       => 'Memberliste (Squads & Dienstgrade)',
            'wars'         => 'Warplaner (Clanwars & Runden)',
            'tournaments'  => 'Turniermanager (Turniere, Teams & Matches)',
        ];
        $allowedMods = array_merge(array_keys($coreModLabels), array_keys($addonModLabels));

        $report = null;
        $form = [
            'source_mode'   => 'same_db',
            'source_prefix' => 'legacy_',
            'ext_host'      => '127.0.0.1',
            'ext_port'      => 3306,
            'ext_db'        => '',
            'ext_user'      => '',
            'modules'       => array_keys($coreModLabels),
        ];

        if ($request->isPost()) {
            $action = $request->postString('imp_action', 'dry_run');
            if ($action === 'reset_map') {
                $db->execute('DELETE FROM ' . $db->table('plug_import_map'));
                Session::flash('success', 'Import-Zuordnungsprotokoll wurde zurückgesetzt.');
                return Response::redirect('index.php?route=legacy-importer');
            }

            $form['source_mode'] = $request->postString('source_mode', 'same_db') === 'external' ? 'external' : 'same_db';
            $form['source_prefix'] = trim($request->postString('source_prefix', 'legacy_'));
            $form['ext_host'] = trim($request->postString('ext_host', '127.0.0.1'));
            $form['ext_port'] = max(1, min(65535, $request->postInt('ext_port', 3306)));
            $form['ext_db'] = trim($request->postString('ext_db'));
            $form['ext_user'] = trim($request->postString('ext_user'));
            $extPass = (string)($request->post('ext_pass') ?? '');

            $rawMods = $request->post('modules');
            $selectedMods = [];
            if (is_array($rawMods)) {
                foreach ($rawMods as $m) {
                    if (is_string($m) && in_array($m, $allowedMods, true)) {
                        $selectedMods[] = $m;
                    }
                }
            }
            $form['modules'] = $selectedMods !== [] ? $selectedMods : array_keys($coreModLabels);

            try {
                if ($form['source_mode'] === 'external') {
                    if ($form['ext_host'] === '' || $form['ext_db'] === '' || $form['ext_user'] === '') {
                        throw new \RuntimeException('Bitte Host, Datenbankname und Benutzername für die externe Quelldatenbank angeben.');
                    }
                    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $form['ext_host'], $form['ext_port'], $form['ext_db']);
                    $sourcePdo = new PDO($dsn, $form['ext_user'], $extPass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]);
                } else {
                    $sourcePdo = $db->pdo();
                }

                $importer = new LegacyImporter($sourcePdo, $form['source_prefix'], $db);
                $dryRun = ($action !== 'import');
                $report = $importer->run($form['modules'], $dryRun);
            } catch (\Throwable $ex) {
                Session::flash('danger', 'Migrationsfehler: ' . $ex->getMessage());
            }
        }

        $mappedStats = $db->fetchAll(
            'SELECT entity_type, COUNT(*) AS cnt FROM ' . $db->table('plug_import_map') . ' GROUP BY entity_type ORDER BY entity_type ASC'
        );
        $totalMapped = 0;
        foreach ($mappedStats as $ms) {
            $totalMapped += (int)$ms['cnt'];
        }

        $reportHtml = '';
        if ($report !== null) {
            $modeLabel = $report['dry_run'] ? 'Dry-Run-Vorschau (es wurden KEINE Daten geschrieben)' : 'Migration abgeschlossen';
            $rows = '';
            $labels = [
                'users'                => 'Benutzer (MD5-Rehash & Profilfelder)',
                'user_friends'         => 'Freundeslisten',
                'content_categories'   => 'Inhalts-Kategorien',
                'content_themes'       => 'Inhalts-Unterkategorien (Themen)',
                'contents'             => 'Inhalte (News/Artikel/Seiten/Downloads)',
                'links'                => 'Verweise / Weblinks',
                'comments'             => 'Kommentare',
                'faq_categories'       => 'FAQ-Kategorien',
                'faqs'                 => 'FAQ-Einträge',
                'forum_ranks'          => 'Forum-Ränge',
                'forum_prefixes'       => 'Forum-Präfixe',
                'forum_boards'         => 'Forum-Kategorien & Boards',
                'forum_topics'         => 'Forum-Themen',
                'forum_posts'          => 'Forum-Beiträge',
                'forum_notices'        => 'Forum-Ankündigungen',
                'smilies'              => 'Smilies',
                'guestbook'            => 'Gästebuch-Einträge',
                'polls'                => 'Abstimmungen',
                'poll_options'         => 'Abstimmungs-Optionen',
                'private_messages'     => 'Private Nachrichten',
                'shoutbox'             => 'AddOn: Laberecke / Shoutbox',
                'gallery_cats'         => 'AddOn: Galerie-Kategorien',
                'gallery_images'       => 'AddOn: Galerie-Bilder',
                'gallery_comments'     => 'AddOn: Galerie-Kommentare',
                'gallery_ecards'       => 'AddOn: Galerie-E-Cards',
                'gallery_favorites'    => 'AddOn: Galerie-Favoriten',
                'gallery_ratings'      => 'AddOn: Galerie-Bewertungen',
                'calendar_events'      => 'AddOn: Kalender-Termine',
                'calendar_rsvps'       => 'AddOn: Kalender-Zusagen',
                'video_cats'           => 'AddOn: Video-Kategorien',
                'videos'               => 'AddOn: Videos',
                'video_comments'       => 'AddOn: Video-Kommentare',
                'video_playlists'      => 'AddOn: Video-Playlisten',
                'video_playlist_items' => 'AddOn: Playlist-Einträge',
                'awards'               => 'AddOn: User Awards',
                'user_awards'          => 'AddOn: Award-Verleihungen',
                'donation_costs'       => 'AddOn: Fixkosten (Spenden)',
                'donations'            => 'AddOn: Spenden',
                'treasury'             => 'AddOn: Clankasse',
                'linkus'               => 'AddOn: LinkUs-Banner',
                'forum_thanks'         => 'AddOn: Bedankomat',
                'ticker'               => 'AddOn: Site-Ticker / Crawler',
                'squads'               => 'AddOn: Squads / Teams',
                'squad_ranks'          => 'AddOn: Dienstgrade',
                'wars'                 => 'AddOn: Clanwars',
                'war_results'          => 'AddOn: War-Runden',
                'tournaments'          => 'AddOn: Turniere',
                'tournament_entries'   => 'AddOn: Turnier-Teams',
                'tournament_matches'   => 'AddOn: Turnier-Matches',
            ];
            foreach ($labels as $key => $label) {
                $det = $report['detected'][$key] ?? ['table' => null, 'rows' => 0];
                $tReady = array_key_exists('target_ready', $det)
                    ? (!empty($det['target_ready'])
                        ? '<span class="mnc-pill mnc-pill-ok">Bereit</span>'
                        : '<span class="mnc-pill mnc-pill-warn">AddOn fehlt</span>')
                    : '<span class="mnc-pill mnc-pill-ok">Core</span>';
                $rows .= '<tr><td><strong>' . $e($label) . '</strong></td>'
                    . '<td>' . ($det['table'] !== null ? '<code>' . $e($det['table']) . '</code>' : '<span class="mnc-muted">nicht gefunden</span>') . '</td>'
                    . '<td>' . $tReady . '</td>'
                    . '<td>' . (int)$det['rows'] . '</td>'
                    . '<td><strong>' . (int)($report['imported'][$key] ?? 0) . '</strong></td>'
                    . '<td>' . (int)($report['skipped'][$key] ?? 0) . '</td></tr>';
            }
            $reportHtml = '<section class="mnc-card" style="margin-bottom:1.1rem;"><h2>' . $e($modeLabel) . '</h2>'
                . '<table class="mnc-table"><thead><tr><th>Bereich</th><th>Quelltabelle</th><th>Ziel</th><th>Gefunden</th><th>Importiert</th><th>Übersprungen</th></tr></thead><tbody>'
                . $rows . '</tbody></table>';
            if ($report['errors'] !== []) {
                $reportHtml .= '<div class="mnc-alert mnc-alert-danger" style="margin-top:0.75rem;"><strong>Hinweise:</strong><br>'
                    . implode('<br>', array_map($e, array_slice($report['errors'], 0, 20))) . '</div>';
            }
            $reportHtml .= '</section>';
        }

        $coreChecks = '';
        foreach ($coreModLabels as $mk => $ml) {
            $chk = in_array($mk, $form['modules'], true) ? ' checked' : '';
            $coreChecks .= '<label class="mnc-check" style="display:flex;align-items:center;gap:6px;margin-bottom:4px;"><input type="checkbox" name="modules[]" data-imp-grp="core" value="' . $mk . '"' . $chk . '> <span>' . $e($ml) . '</span></label>';
        }
        $addonChecks = '';
        foreach ($addonModLabels as $mk => $ml) {
            $chk = in_array($mk, $form['modules'], true) ? ' checked' : '';
            $addonChecks .= '<label class="mnc-check" style="display:flex;align-items:center;gap:6px;margin-bottom:4px;"><input type="checkbox" name="modules[]" data-imp-grp="addon" value="' . $mk . '"' . $chk . '> <span>' . $e($ml) . '</span></label>';
        }

        $mapRows = '';
        foreach ($mappedStats as $st) {
            $mapRows .= '<tr><td><code>' . $e($st['entity_type']) . '</code></td><td><strong>' . (int)$st['cnt'] . '</strong></td></tr>';
        }

        $content = '<div class="mnc-acp-page-head"><h1>Daten-Migrationsassistent 2.0 (Core + 12 AddOns)</h1></div>'
            . $reportHtml
            . '<div class="mnc-grid-2" style="align-items:start;">'
            . '<section class="mnc-card"><h2>Quelle &amp; Module konfigurieren</h2>'
            . '<p class="mnc-muted" style="margin-top:0;">Migriert eigene Bestandsdaten sicher &amp; duplikatfrei in die <code>mnc_*</code>-Core- und AddOn-Tabellen. Zuerst immer eine <strong>Dry-Run-Vorschau</strong> ausführen!</p>'
            . '<form method="post" action="index.php?route=legacy-importer" class="mnc-form" id="mncImpForm">'
            . '<label class="mnc-field"><span>Datenbank-Quelle</span><select name="source_mode">'
            . '<option value="same_db"' . ($form['source_mode'] === 'same_db' ? ' selected' : '') . '>Gleiche Datenbank (anderes Tabellen-Präfix)</option>'
            . '<option value="external"' . ($form['source_mode'] === 'external' ? ' selected' : '') . '>Externe MySQL-Datenbank (Zugangsdaten werden nicht gespeichert)</option>'
            . '</select></label>'
            . '<label class="mnc-field"><span>Quell-Tabellenpräfix</span><input type="text" name="source_prefix" value="' . $e($form['source_prefix']) . '" maxlength="32" placeholder="z. B. alt_"></label>'
            . '<details style="margin:0.4rem 0;"><summary style="cursor:pointer;font-size:0.86rem;">Externe MySQL-Zugangsdaten (nur bei externer Quelle)</summary>'
            . '<div class="mnc-grid-2" style="margin-top:0.5rem;">'
            . '<label class="mnc-field"><span>Host</span><input type="text" name="ext_host" value="' . $e($form['ext_host']) . '"></label>'
            . '<label class="mnc-field"><span>Port</span><input type="number" name="ext_port" value="' . (int)$form['ext_port'] . '"></label>'
            . '</div>'
            . '<div class="mnc-grid-2">'
            . '<label class="mnc-field"><span>Datenbankname</span><input type="text" name="ext_db" value="' . $e($form['ext_db']) . '"></label>'
            . '<label class="mnc-field"><span>Benutzer</span><input type="text" name="ext_user" value="' . $e($form['ext_user']) . '"></label>'
            . '</div>'
            . '<label class="mnc-field"><span>Passwort</span><input type="password" name="ext_pass" autocomplete="off"></label>'
            . '</details>'
            . '<div style="display:flex;gap:6px;flex-wrap:wrap;margin:0.4rem 0;">'
            . '<button type="button" class="mnc-btn mnc-btn-sm" onclick="document.querySelectorAll(\'#mncImpForm input[name=\\\'modules[]\\\']\').forEach(function(c){c.checked=true;});">Alle auswählen</button>'
            . '<button type="button" class="mnc-btn mnc-btn-sm" onclick="document.querySelectorAll(\'#mncImpForm input[name=\\\'modules[]\\\']\').forEach(function(c){c.checked=c.getAttribute(\'data-imp-grp\')===\'core\';});">Nur Grundpaket</button>'
            . '<button type="button" class="mnc-btn mnc-btn-sm" onclick="document.querySelectorAll(\'#mncImpForm input[name=\\\'modules[]\\\']\').forEach(function(c){c.checked=false;});">Keine</button>'
            . '</div>'
            . '<fieldset style="border:1px solid var(--mnc-border);border-radius:var(--mnc-radius);padding:0.65rem 0.85rem;margin:0.35rem 0;">'
            . '<legend style="font-weight:700;padding:0 0.35rem;">Grundpaket-Module (8)</legend>' . $coreChecks . '</fieldset>'
            . '<fieldset style="border:1px solid var(--mnc-border);border-radius:var(--mnc-radius);padding:0.65rem 0.85rem;margin:0.35rem 0;">'
            . '<legend style="font-weight:700;padding:0 0.35rem;">AddOn-Module (12)</legend>' . $addonChecks . '</fieldset>'
            . '<div style="display:flex;gap:0.6rem;flex-wrap:wrap;margin-top:0.5rem;">'
            . '<button type="submit" name="imp_action" value="dry_run" class="mnc-btn">1. Dry-Run (Vorschau)</button>'
            . '<button type="submit" name="imp_action" value="import" class="mnc-btn mnc-btn-primary">2. Migration jetzt starten</button>'
            . '</div></form></section>'
            . '<section class="mnc-card"><h2>Bereits migrierte Datensätze (' . $totalMapped . ')</h2>'
            . '<p class="mnc-muted" style="margin-top:0;">Verhindert doppelte Einträge bei wiederholten Durchläufen (Idempotenz-Map).</p>'
            . '<table class="mnc-table"><thead><tr><th>Bereich</th><th>Zugeordnete IDs</th></tr></thead><tbody>'
            . ($mapRows !== '' ? $mapRows : '<tr><td colspan="2" class="mnc-muted">Noch keine Datensätze importiert.</td></tr>')
            . '</tbody></table>'
            . ($mapRows !== '' ? '<form method="post" action="index.php?route=legacy-importer" style="margin-top:0.75rem;" onsubmit="return confirm(\'Mapping-Protokoll wirklich leeren?\');"><input type="hidden" name="imp_action" value="reset_map"><button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Mapping-Protokoll leeren</button></form>' : '')
            . '</section></div>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Daten-Migrationsassistent 2.0',
            'content'   => $content,
        ]));
    }
}
