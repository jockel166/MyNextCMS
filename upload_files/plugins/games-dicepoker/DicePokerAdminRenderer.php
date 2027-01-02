<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GamesDicePoker;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;

/**
 * 3-Tab Smaragd-ACP-Renderer für AddOn #24 „5er-Pasch“ (Einstellungen, Spiele/Highscores, Kommentare).
 */
final class DicePokerAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $cfgObj = $app->config();
        DicePokerService::ensureSchema($db);

        $tab = $request->getString('tab', 'settings');
        if (!in_array($tab, ['settings', 'games', 'comments'], true)) {
            $tab = 'settings';
        }

        if ($request->isPost()) {
            $act = $request->postString('kn_admin_action', '');
            if ($act === 'save_settings') {
                $dpt = [];
                for ($i = 1; $i <= 10; $i++) {
                    $dpt[$i] = max(0, min(100, $request->postInt('pl_' . $i, 11 - $i)));
                }
                $statusPost = $request->postString('game_status', '');
                $isClosedPost = $statusPost !== '' ? ($statusPost === 'closed') : $request->postBool('closed');
                DicePokerService::saveConfig($db, $cfgObj, [
                    'active' => $request->postBool('active'),
                    'closed' => $isClosedPost,
                    'template' => in_array($request->postString('template', 'modern'), ['modern', 'classic', 'dark'], true) ? $request->postString('template', 'modern') : 'modern',
                    'confirm_mode' => in_array($request->postString('confirm_mode', 'buttons'), ['buttons', 'dialog'], true) ? $request->postString('confirm_mode', 'buttons') : 'buttons',
                    'play_min_role' => $request->postString('play_min_role', 'user') ?: 'user',
                    'config_min_role' => $request->postString('config_min_role', 'admin') ?: 'admin',
                    'games_per_day' => max(0, min(500, $request->postInt('games_per_day', 0))),
                    'bonus_five_kind_max' => max(0, min(2000, $request->postInt('bonus_five_kind_max', 900))),
                    'allow_comments' => $request->postBool('allow_comments'),
                    'day_points_table' => $dpt,
                ]);
                Session::flash('success', 'Würfelpoker-Einstellungen wurden gespeichert.');
                return Response::redirect('index.php?route=dicepoker-admin&tab=settings');
            }
            if ($act === 'delete_game') {
                $gid = $request->postInt('game_id', 0);
                if ($gid > 0) {
                    $db->delete(DicePokerService::GAMES_TABLE, ['id' => $gid]);
                    DicePokerService::invalidateWidgetSummaryCache();
                    Session::flash('success', 'Spiel #' . $gid . ' wurde gelöscht.');
                }
                return Response::redirect('index.php?route=dicepoker-admin&tab=games');
            }
            if ($act === 'cleanup_aborted') {
                $tbl = $db->table(DicePokerService::GAMES_TABLE);
                $del = $db->execute("DELETE FROM {$tbl} WHERE is_deleted = 1 OR (is_active = 1 AND started_at < ?)", [time() - 86400 * 7]);
                Session::flash('success', $del . ' abgebrochene/veraltete Spielstände wurden bereinigt.');
                return Response::redirect('index.php?route=dicepoker-admin&tab=games');
            }
            if ($act === 'delete_comment') {
                $cid = $request->postInt('comment_id', 0);
                if ($cid > 0) {
                    $db->delete(DicePokerService::COMMENTS_TABLE, ['id' => $cid]);
                    Session::flash('success', 'Kommentar wurde gelöscht.');
                }
                return Response::redirect('index.php?route=dicepoker-admin&tab=comments');
            }
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $cfg = DicePokerService::loadConfig($cfgObj);
        $stats = DicePokerService::getGlobalStats($db);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $kpis = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:14px;">'
            . '<div class="mnc-card" style="padding:12px;"><div class="mnc-muted" style="font-size:12px;">Spiele gesamt</div><div style="font-size:21px;font-weight:700;color:var(--mnc-acp-accent,#147a42);">' . number_format((int)$stats['total_games'], 0, ',', '.') . '</div></div>'
            . '<div class="mnc-card" style="padding:12px;"><div class="mnc-muted" style="font-size:12px;">Aktive Spieler</div><div style="font-size:21px;font-weight:700;color:#0369a1;">' . (int)$stats['total_players'] . '</div></div>'
            . '<div class="mnc-card" style="padding:12px;"><div class="mnc-muted" style="font-size:12px;">All-Time Rekord</div><div style="font-size:21px;font-weight:700;color:var(--mnc-acp-th-text,#15803d);">' . (int)$stats['max_score'] . ' Pkt.</div></div>'
            . '<div class="mnc-card" style="padding:12px;"><div class="mnc-muted" style="font-size:12px;">Frontend-Link</div><div style="margin-top:5px;"><a href="../index.php?route=dicepoker" target="_blank" rel="noopener" class="mnc-btn mnc-btn-secondary" style="font-size:12px;padding:4px 9px;">Würfelpoker öffnen ↗</a></div></div>'
            . '</div>';

        $tabNav = '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px;">'
            . '<a href="index.php?route=dicepoker-admin&amp;tab=settings" class="mnc-btn ' . ($tab === 'settings' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '">1. Einstellungen</a>'
            . '<a href="index.php?route=dicepoker-admin&amp;tab=games" class="mnc-btn ' . ($tab === 'games' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '">2. Spiele &amp; Highscores</a>'
            . '<a href="index.php?route=dicepoker-admin&amp;tab=comments" class="mnc-btn ' . ($tab === 'comments' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '">3. Kommentare</a>'
            . '</div>';

        $body = '';
        if ($tab === 'settings') {
            $roles = $app->roles()->all();
            $roleOpts = '';
            $cfgRoleOpts = '';
            foreach ($roles as $r) {
                $sl = (string)$r['slug'];
                $roleOpts .= '<option value="' . $e($sl) . '"' . ($cfg['play_min_role'] === $sl ? ' selected' : '') . '>' . $e((string)$r['label']) . '</option>';
                if ($sl !== 'guest') {
                    $cfgRoleOpts .= '<option value="' . $e($sl) . '"' . ($cfg['config_min_role'] === $sl ? ' selected' : '') . '>' . $e((string)$r['label']) . '</option>';
                }
            }
            $bonusOpts = '';
            for ($i = 0; $i <= 9; $i++) {
                $bVal = $i * 100;
                $bLbl = $i === 0 ? '0 zusätzliche (kein Bonus)' : ($i . ' zusätzliche (max ' . $bVal . ' Punkte Bonus)');
                $bonusOpts .= '<option value="' . $bVal . '"' . ((int)$cfg['bonus_five_kind_max'] === $bVal ? ' selected' : '') . '>' . $e($bLbl) . '</option>';
            }
            $plCell = static fn(int $nr): string => '<label style="display:flex;align-items:center;justify-content:space-between;gap:5px;font-size:12px;">'
                . '<strong>Platz ' . $nr . ':</strong>'
                . '<input type="number" name="pl_' . $nr . '" min="0" max="100" value="' . (int)($cfg['day_points_table'][$nr] ?? (11 - $nr)) . '" style="width:48px;padding:3px 5px;border:1px solid #cbd5e1;border-radius:3px;text-align:center;">'
                . '</label>';

            $lbStyle = 'background:#2d3136;color:#f8fafc;border:1px solid #64748b;border-radius:3px;padding:0;font-size:12px;overflow-y:auto;';
            $body = '<div class="mnc-card" style="padding:0;overflow:hidden;max-width:880px;">'
                . '<h2 style="margin:0;">Würfelpoker Einstellungen (Tagespunkte-Wertung &amp; Spielregeln)</h2>'
                . '<form method="post" action="index.php?route=dicepoker-admin&amp;tab=settings" style="margin:0;">'
                . $csrf
                . '<input type="hidden" name="kn_admin_action" value="save_settings">'
                . '<table style="width:100%;border-collapse:collapse;font-size:12px;">'
                . '<tr style="border-bottom:1px solid var(--mnc-acp-border,#dde7df);"><td style="width:44%;padding:10px 14px;"><strong>Status</strong><div class="mnc-muted" style="font-size:11px;">Legt fest ob das Spiel gesperrt oder offen ist.</div></td>'
                . '<td style="padding:10px 14px;"><select name="game_status" size="2" style="' . $lbStyle . 'min-width:210px;"><option value="closed"' . (!empty($cfg['closed']) ? ' selected' : '') . '>gesperrt</option><option value="open"' . (empty($cfg['closed']) ? ' selected' : '') . '>offen</option></select>'
                . '<div style="margin-top:7px;display:flex;gap:14px;flex-wrap:wrap;"><label><input type="checkbox" name="active" value="1"' . ($cfg['active'] ? ' checked' : '') . '> AddOn aktiv</label><label><input type="checkbox" name="allow_comments" value="1"' . ($cfg['allow_comments'] ? ' checked' : '') . '> Kommentare erlauben</label></div></td></tr>'
                . '<tr style="background:var(--mnc-acp-zebra,#f6faf7);border-bottom:1px solid var(--mnc-acp-border,#dde7df);"><td style="padding:10px 14px;"><strong>Template Spielblatt</strong><div class="mnc-muted" style="font-size:11px;">Welches Template soll für das Spielblatt benutzt werden?</div></td>'
                . '<td style="padding:10px 14px;"><select name="template" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:4px;min-width:260px;"><option value="modern"' . ($cfg['template'] === 'modern' ? ' selected' : '') . '>Modern (Komfort-Spielfeld – Smaragd)</option><option value="classic"' . ($cfg['template'] === 'classic' ? ' selected' : '') . '>Klassisch (Hell &amp; Kompakt)</option><option value="dark"' . ($cfg['template'] === 'dark' ? ' selected' : '') . '>Dunkel (E-Sport Dark)</option></select></td></tr>'
                . '<tr style="border-bottom:1px solid var(--mnc-acp-border,#dde7df);"><td style="padding:10px 14px;"><strong>Eintragsbestätigung</strong><div class="mnc-muted" style="font-size:11px;">Wie soll die Bestätigung zum Eintragen eines Wurfes erfolgen?</div></td>'
                . '<td style="padding:10px 14px;"><div style="display:flex;gap:20px;flex-wrap:wrap;"><label><input type="radio" name="confirm_mode" value="dialog"' . ($cfg['confirm_mode'] === 'dialog' ? ' checked' : '') . '> Abfragefenster - animiert</label><label><input type="radio" name="confirm_mode" value="buttons"' . ($cfg['confirm_mode'] === 'buttons' ? ' checked' : '') . '> Nur Buttons</label></div></td></tr>'
                . '<tr style="background:var(--mnc-acp-zebra,#f6faf7);border-bottom:1px solid var(--mnc-acp-border,#dde7df);"><td style="padding:10px 14px;"><strong>Anzahl an Spielen pro Tag</strong><div class="mnc-muted" style="font-size:11px;">Legt fest ob die Anzahl an Spielen pro User und Tag begrenzt werden soll.</div></td>'
                . '<td style="padding:10px 14px;"><input type="number" name="games_per_day" min="0" max="500" value="' . (int)$cfg['games_per_day'] . '" style="width:64px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:4px;"> <strong>0</strong> für keine Begrenzung</td></tr>'
                . '<tr style="border-bottom:1px solid var(--mnc-acp-border,#dde7df);"><td style="padding:10px 14px;"><strong>Zusätzliche Würfelpoker</strong><div class="mnc-muted" style="font-size:11px;">Wie viele zusätzliche Würfelpoker sollen mit 100 Punkten belohnt werden?</div></td>'
                . '<td style="padding:10px 14px;"><select name="bonus_five_kind_max" size="5" style="' . $lbStyle . 'min-width:265px;">' . $bonusOpts . '</select></td></tr>'
                . '<tr style="background:var(--mnc-acp-zebra,#f6faf7);border-bottom:1px solid var(--mnc-acp-border,#dde7df);"><td style="padding:10px 14px;"><strong>Status zum Spielen</strong><div class="mnc-muted" style="font-size:11px;">Welchen Benutzerstatus muss ein Besucher haben um spielen zu dürfen?</div></td>'
                . '<td style="padding:10px 14px;"><select name="play_min_role" size="5" style="' . $lbStyle . 'min-width:200px;">' . $roleOpts . '</select></td></tr>'
                . '<tr style="border-bottom:1px solid var(--mnc-acp-border,#dde7df);"><td style="padding:10px 14px;"><strong>Status zum Konfigurieren</strong><div class="mnc-muted" style="font-size:11px;">Welchen Benutzerstatus muss ein Besucher haben um das Spiel konfigurieren zu dürfen?</div></td>'
                . '<td style="padding:10px 14px;"><select name="config_min_role" size="5" style="' . $lbStyle . 'min-width:200px;">' . $cfgRoleOpts . '</select></td></tr>'
                . '<tr style="background:var(--mnc-acp-zebra,#f6faf7);"><td style="padding:10px 14px;"><strong>Tagespunkte der ersten zehn</strong><div class="mnc-muted" style="font-size:11px;">Legt fest wie viele Punkte die jeweiligen Platzierungen ergeben.</div></td>'
                . '<td style="padding:10px 14px;"><div style="display:grid;grid-template-columns:repeat(3,minmax(95px,1fr));gap:6px 12px;max-width:360px;">'
                . $plCell(1) . $plCell(2) . $plCell(3)
                . $plCell(4) . $plCell(5) . $plCell(6)
                . $plCell(7) . $plCell(8) . '<div></div>'
                . $plCell(9) . $plCell(10) . '<div></div>'
                . '</div></td></tr>'
                . '</table>'
                . '<div class="mnc-edit-footbar" style="justify-content:center;"><button type="submit" class="mnc-btn mnc-btn-primary">Änderungen speichern</button></div>'
                . '</form></div>';
        } elseif ($tab === 'games') {
            $q = trim($request->getString('q', ''));
            $gTbl = $db->table(DicePokerService::GAMES_TABLE);
            $uTbl = $db->table('users');
            $where = 'g.is_active = 0 AND g.is_deleted = 0 AND g.total_score > 0';
            $params = [];
            if ($q !== '') {
                $where .= ' AND (u.username LIKE ? OR g.user_name LIKE ?)';
                $params[] = '%' . $q . '%';
                $params[] = '%' . $q . '%';
            }
            $games = $db->fetchAll(
                "SELECT g.id, g.user_id, COALESCE(u.username, g.user_name) AS display_name,
                        COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin,
                        g.total_score, g.f_five_kind, g.bonus_five_kind, g.day_points, g.finished_at
                 FROM {$gTbl} g
                 LEFT JOIN {$uTbl} u ON u.id = g.user_id
                 WHERE {$where}
                 ORDER BY g.total_score DESC, g.finished_at DESC
                 LIMIT 60",
                $params
            );

            $rows = '';
            foreach ($games as $g) {
                $uHtml = $sc->renderUsername((string)$g['display_name'], (string)$g['role_slug'], 'body', '', !empty($g['is_main_admin']));
                $rows .= '<tr>'
                    . '<td>#' . (int)$g['id'] . '</td>'
                    . '<td>' . $uHtml . '</td>'
                    . '<td><strong style="color:var(--mnc-acp-th-text,#15803d);">' . (int)$g['total_score'] . '</strong></td>'
                    . '<td>' . ((int)$g['f_five_kind'] === 50 ? '50' : '0') . ((int)$g['bonus_five_kind'] > 0 ? ' (+' . (int)$g['bonus_five_kind'] . ')' : '') . '</td>'
                    . '<td>' . (int)$g['day_points'] . '</td>'
                    . '<td>' . ((int)$g['finished_at'] > 0 ? date('d.m.Y H:i', (int)$g['finished_at']) : '—') . '</td>'
                    . '<td style="white-space:nowrap;">'
                    . '<a href="../index.php?route=dicepoker&amp;tab=highscores&amp;view_game=' . (int)$g['id'] . '" target="_blank" rel="noopener" class="mnc-btn mnc-btn-secondary" style="padding:3px 7px;font-size:11.5px;">Zettel ↗</a> '
                    . '<form method="post" action="index.php?route=dicepoker-admin&amp;tab=games" style="display:inline;" onsubmit="return confirm(\'Spiel #' . (int)$g['id'] . ' wirklich löschen?\');">'
                    . $csrf . '<input type="hidden" name="kn_admin_action" value="delete_game"><input type="hidden" name="game_id" value="' . (int)$g['id'] . '">'
                    . '<button type="submit" class="mnc-btn mnc-btn-secondary" style="padding:3px 7px;font-size:11.5px;">Löschen</button></form>'
                    . '</td></tr>';
            }

            $body = '<div class="mnc-card" style="padding:14px;">'
                . '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">'
                . '<form method="get" action="index.php" style="display:flex;gap:6px;flex-wrap:wrap;">'
                . '<input type="hidden" name="route" value="dicepoker-admin"><input type="hidden" name="tab" value="games">'
                . '<input type="text" name="q" value="' . $e($q) . '" placeholder="Spieler suchen…" style="padding:5px 8px;border:1px solid #cbd5e1;border-radius:4px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-secondary">Filtern</button></form>'
                . '<form method="post" action="index.php?route=dicepoker-admin&amp;tab=games">'
                . $csrf . '<input type="hidden" name="kn_admin_action" value="cleanup_aborted">'
                . '<button type="submit" class="mnc-btn mnc-btn-secondary" style="font-size:12px;">Abgebrochene Spiele aufräumen</button></form>'
                . '</div>'
                . '<div style="overflow-x:auto;"><table class="mnc-table"><thead><tr><th>ID</th><th>Spieler</th><th>Punkte</th><th>5er-Pasch</th><th>Tagespkt.</th><th>Datum</th><th>Aktionen</th></tr></thead><tbody>'
                . ($rows !== '' ? $rows : '<tr><td colspan="7" class="mnc-muted">Keine Spiele gefunden.</td></tr>')
                . '</tbody></table></div></div>';
        } else {
            $comments = DicePokerService::listComments($db, 100);
            $rows = '';
            foreach ($comments as $c) {
                $uHtml = $sc->renderUsername((string)$c['display_name'], (string)$c['role_slug'], 'body', '', !empty($c['is_main_admin']));
                $rows .= '<tr>'
                    . '<td style="white-space:nowrap;">' . ((int)$c['created_at'] > 0 ? date('d.m.Y H:i', (int)$c['created_at']) : '—') . '</td>'
                    . '<td>' . $uHtml . '</td>'
                    . '<td><strong>' . $e((string)$c['title']) . '</strong><div style="font-size:12px;color:#475569;">' . $e(mb_substr((string)$c['body'], 0, 180)) . '</div></td>'
                    . '<td><form method="post" action="index.php?route=dicepoker-admin&amp;tab=comments" onsubmit="return confirm(\'Kommentar löschen?\');">'
                    . $csrf . '<input type="hidden" name="kn_admin_action" value="delete_comment"><input type="hidden" name="comment_id" value="' . (int)$c['id'] . '">'
                    . '<button type="submit" class="mnc-btn mnc-btn-secondary" style="padding:3px 7px;font-size:11.5px;">Löschen</button></form></td>'
                    . '</tr>';
            }
            $body = '<div class="mnc-card" style="padding:14px;">'
                . '<div style="overflow-x:auto;"><table class="mnc-table"><thead><tr><th>Datum</th><th>Autor</th><th>Kommentar</th><th></th></tr></thead><tbody>'
                . ($rows !== '' ? $rows : '<tr><td colspan="4" class="mnc-muted">Keine Kommentare vorhanden.</td></tr>')
                . '</tbody></table></div></div>';
        }

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Würfelpoker – Spiele-Ecke',
            'content' => $kpis . $tabNav . $body,
        ]));
    }
}
