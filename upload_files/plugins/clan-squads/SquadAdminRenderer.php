<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanSquads;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;

/**
 * 1:1 ACP-Verwaltung für das AddOn „clan-squads“ (Memberliste & Squads 2.0):
 * Exakte 1:1-Anordnung & strikt getrennte Einzelansichten:
 *  1) Squads verwalten -> je Squad Kopfzeile (Sort, Name, Banner, aktiviert/deaktiviert, bearbeiten, löschen),
 *                         5-Spalten-Memberliste (Sort, Nick in Statusfarbe, Titel, Games-Icons, bearbeiten/löschen)
 *                         & Fußzeile („Eine eMail an diesen Squad senden“ | „Neuen Member einfügen“);
 *                         Neu/Bearbeiten & Member-Zuweisung jeweils auf eigener Seite!
 *  2) Spiele (Games)   -> Liste | Neues Spiel / Spiel bearbeiten (eigene Seite)
 *  3) Clanmember       -> Liste (+ „eMail an alle Clanmember senden“) | Member bearbeiten (eigene Seite)
 *  4) Dienstgrade      -> Liste | Neuer Dienstgrad / Dienstgrad bearbeiten (eigene Seite)
 *  5) Konfiguration    -> Alle 12 Optionen inkl. Schreibrechts-Check
 *  +) Squad-Rundmail   -> Eigene Versandseite (direkt aus Squads/Clanmember oder Tab erreichbar)
 */
final class SquadAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        SquadService::ensureSchema($db);

        if ($request->isPost()) {
            return self::handlePost($request, $admin);
        }

        $tab = $request->getString('tab', 'squads');
        if (!in_array($tab, ['squads', 'games', 'members', 'ranks', 'config', 'mail'], true)) {
            $tab = 'squads';
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $csrfField = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $roster = SquadService::loadRoster($db, false);
        $cfg = SquadService::getConfig($app->config());

        $tabs = [
            'squads' => 'Squads verwalten (' . count($roster['squads']) . ')',
            'games' => 'Spiele (Games) (' . count($roster['games']) . ')',
            'members' => 'Clanmember (' . count($roster['uniqueUserIds']) . ')',
            'ranks' => 'Dienstgrade (' . count($roster['ranks']) . ')',
            'config' => 'Konfiguration',
            'mail' => 'Squad-Rundmail',
        ];

        $tabHtml = '<div class="mnc-sq-tabs">';
        foreach ($tabs as $tk => $tl) {
            $cls = $tk === $tab ? 'mnc-sq-tab is-active' : 'mnc-sq-tab';
            $tabHtml .= '<a class="' . $cls . '" href="index.php?route=clan-squads&amp;tab=' . $tk . '">' . $e($tl) . '</a>';
        }
        $tabHtml .= '</div>';

        $body = match ($tab) {
            'games' => self::renderGamesTab($request, $roster, $csrfField),
            'members' => self::renderMembersTab($request, $admin, $roster, $csrfField),
            'ranks' => self::renderRanksTab($request, $roster, $csrfField),
            'config' => self::renderConfigTab($cfg, $csrfField),
            'mail' => self::renderMailTab($request, $roster, $csrfField),
            default => self::renderSquadsTab($request, $admin, $roster, $csrfField),
        };

        $content = SquadService::sharedCss()
            . self::acpExtraCss()
            . '<div class="mnc-sq-shell">'
            . '<div class="mnc-sq-hero">'
            . '<div><div class="mnc-sq-kicker">ADDON #14 &middot; MEMBERLISTE &amp; SQUADS 2.0</div>'
            . '<h1>Memberliste &amp; Squads</h1></div>'
            . '<div class="mnc-sq-hero-act">'
            . '<a class="mnc-sq-hbtn" href="../index.php?route=squads" target="_blank" rel="noopener">Frontend &ouml;ffnen</a>'
            . '<a class="mnc-sq-hbtn" href="../index.php?route=squads&amp;view=stats" target="_blank" rel="noopener">Statistik</a>'
            . '<a class="mnc-sq-hbtn" href="../index.php?route=squads&amp;view=ranks" target="_blank" rel="noopener">Dienstgrade</a>'
            . '</div></div>'
            . $tabHtml
            . $body
            . '</div>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Memberliste & Squads',
            'content' => $content,
        ]));
    }

    private static function acpExtraCss(): string
    {
        return '<style>'
            . '.mnc-sq-bar-top{background:linear-gradient(180deg,var(--mnc-acp-head-top,#0f3d23),var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#14532d));border-top:3px solid var(--mnc-acp-head-line,#34b352);color:#fff;padding:10px 14px;border-radius:8px;display:flex;justify-content:space-between;align-items:center;gap:10px;font-weight:800;}'
            . '.mnc-sq-grp{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-acp-border,#cbd5e1);border-top:3px solid var(--mnc-acp-head-line,#34b352);border-radius:8px;overflow:hidden;}'
            . '.mnc-sq-grp-hd{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1c5c2e),var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#144622));color:#fff;padding:8px 14px;display:grid;grid-template-columns:46px minmax(140px,1.2fr) minmax(130px,1fr) auto auto auto;align-items:center;gap:10px;font-size:12.5px;}'
            . '.mnc-sq-grp-hd strong{color:#fff;}'
            . '.mnc-sq-grp-hd .is-cnt{color:var(--mnc-acp-top-sub,#bbf7d0);font-weight:600;font-size:12px;}'
            . '.mnc-sq-grp-hd .is-file{color:var(--mnc-acp-top-sub,#dcfce7);font-family:ui-monospace,Consolas,monospace;font-size:11.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}'
            . '.mnc-sq-grp-hd a.mnc-sq-actlink{color:#fff !important;font-weight:700;text-decoration:none !important;padding:3px 9px;border-radius:5px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.24);font-size:11.5px;white-space:nowrap;}'
            . '.mnc-sq-grp-hd a.mnc-sq-actlink:hover{background:rgba(255,255,255,.24);}'
            . '.mnc-sq-grp-hd button.mnc-sq-actbtn{font:inherit;font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:5px;cursor:pointer;white-space:nowrap;border:1px solid transparent;}'
            . '.mnc-sq-grp-hd button.is-on{background:linear-gradient(180deg,var(--mnc-acp-btn-top,#279440),var(--mnc-acp-btn-bot,#17722c));color:#fff;border-color:var(--mnc-acp-btn-line,#4ade80);}'
            . '.mnc-sq-grp-hd button.is-off{background:#64748b;color:#fff;border-color:#94a3b8;}'
            . '.mnc-sq-grp-hd button.is-del{background:rgba(220,38,38,.22);color:#fecaca;border-color:rgba(248,113,113,.55);}'
            . '.mnc-sq-grp-hd button.is-del:hover{background:#dc2626;color:#fff;}'
            . '.mnc-sq-grp-ft{background:var(--mnc-acp-th-top,#e9f3ec);border-top:1px solid var(--mnc-acp-border,#cbd5e1);padding:8px 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;font-size:12px;font-weight:700;}'
            . '.mnc-sq-grp-ft a{color:var(--mnc-acp-link,#14532d);text-decoration:none;}.mnc-sq-grp-ft a:hover{text-decoration:underline;}'
            . '.mnc-sq-opt{display:inline-flex;align-items:center;gap:10px;white-space:nowrap;font-size:12px;font-weight:700;}'
            . '.mnc-sq-opt a{color:var(--mnc-text,#1e293b);text-decoration:none;}.mnc-sq-opt a:hover{text-decoration:underline;}'
            . '.mnc-sq-opt button{background:none;border:0;padding:0;font:inherit;font-weight:700;color:#dc2626;cursor:pointer;}.mnc-sq-opt button:hover{text-decoration:underline;}'
            . '@media(max-width:860px){.mnc-sq-grp-hd{grid-template-columns:1fr auto;}}'
            . '</style>';
    }

    private static function handlePost(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $action = $request->postString('sq_action');
        $returnTab = $request->postString('return_tab', 'squads');
        if (!in_array($returnTab, ['squads', 'games', 'members', 'ranks', 'config', 'mail'], true)) {
            $returnTab = 'squads';
        }

        if ($action === 'toggle_squad') {
            $sid = $request->postInt('squad_id', 0);
            if ($sid > 0) {
                $cur = (int)($db->fetchValue('SELECT is_active FROM ' . $db->table('plug_squads') . ' WHERE id = ? LIMIT 1', [$sid]) ?? 1);
                $db->update('plug_squads', ['is_active' => $cur === 1 ? 0 : 1], ['id' => $sid]);
                Session::flash('success', $cur === 1 ? 'Squad wurde deaktiviert.' : 'Squad wurde aktiviert.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=squads');
        }

        if ($action === 'create_squad' || $action === 'save_squad') {
            $id = $request->postInt('squad_id', 0);
            $name = mb_substr(trim($request->postString('name')), 0, 120);
            if ($name === '') {
                Session::flash('danger', 'Bitte einen Squad-Namen angeben.');
                return Response::redirect('index.php?route=clan-squads&tab=squads' . ($id > 0 ? '&edit_squad=' . $id : '&action=new'));
            }
            $bannerFile = trim($request->postString('banner_file'));
            if ($bannerFile !== '' && !SquadService::isSafeFilename($bannerFile)) {
                $bannerFile = '';
            }
            if ($request->postInt('delete_banner', 0) === 1) {
                $bannerFile = '';
            }
            $bw = max(60, min(1600, $request->postInt('banner_width', 856)));
            $bh = max(20, min(400, $request->postInt('banner_height', 60)));

            $up = SquadService::handleImageUpload($_FILES['banner_upload'] ?? null, 'banners', 'sq');
            if (!$up['ok']) {
                Session::flash('danger', $up['error']);
                return Response::redirect('index.php?route=clan-squads&tab=squads' . ($id > 0 ? '&edit_squad=' . $id : '&action=new'));
            }
            if ($up['filename'] !== '') {
                $bannerFile = $up['filename'];
                if ($up['width'] > 0 && $up['height'] > 0) {
                    $bw = $up['width'];
                    $bh = $up['height'];
                }
            }

            $bgRepeat = $request->postString('bg_repeat', 'no-repeat');
            if (!in_array($bgRepeat, ['no-repeat', 'repeat-x', 'repeat-y', 'repeat'], true)) {
                $bgRepeat = 'no-repeat';
            }

            $payload = [
                'name' => $name,
                'game' => mb_substr(trim($request->postString('game')), 0, 80),
                'description' => mb_substr(trim($request->postString('description')), 0, 255),
                'banner_file' => $bannerFile,
                'banner_width' => $bw,
                'banner_height' => $bh,
                'is_collapsible' => $request->postInt('is_collapsible', 0) === 1 ? 1 : 0,
                'back_link' => $request->postInt('back_link', 0) === 1 ? 1 : 0,
                'use_bg' => $request->postInt('use_bg', 1) === 1 ? 1 : 0,
                'bg_repeat' => $bgRepeat,
                'sorting' => $request->postInt('sorting', 10),
                'is_active' => $action === 'create_squad' ? 1 : ($request->postInt('is_active', 1) === 1 ? 1 : 0),
            ];

            if ($id > 0 && $action === 'save_squad') {
                $db->update('plug_squads', $payload, ['id' => $id]);
                Session::flash('success', 'Squad "' . $name . '" wurde aktualisiert.');
            } else {
                $db->insert('plug_squads', $payload);
                Session::flash('success', 'Squad "' . $name . '" wurde erstellt.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=squads');
        }

        if ($action === 'delete_squad') {
            $sid = $request->postInt('squad_id', 0);
            if ($sid > 0) {
                $db->delete('plug_squad_members', ['squad_id' => $sid]);
                $db->delete('plug_squads', ['id' => $sid]);
                Session::flash('success', 'Squad wurde entfernt.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=squads');
        }

        if ($action === 'assign_member') {
            $sid = $request->postInt('squad_id', 0);
            $uid = $request->postInt('user_id', 0);
            if ($sid > 0 && $uid > 0) {
                $exists = $db->fetchValue(
                    'SELECT id FROM ' . $db->table('plug_squad_members') . ' WHERE squad_id = ? AND user_id = ? LIMIT 1',
                    [$sid, $uid]
                );
                $payload = [
                    'position' => mb_substr(trim($request->postString('position', 'Member')), 0, 80) ?: 'Member',
                    'status_text' => mb_substr(trim($request->postString('status_text', 'Aktiv')), 0, 48) ?: 'Aktiv',
                    'rank_id' => max(0, $request->postInt('rank_id', 0)),
                    'sorting' => $request->postInt('sorting', 10),
                ];
                if ($exists !== null) {
                    $db->update('plug_squad_members', $payload, ['id' => (int)$exists]);
                } else {
                    $payload['squad_id'] = $sid;
                    $payload['user_id'] = $uid;
                    $db->insert('plug_squad_members', $payload);
                }
                if ($request->postInt('sync_games', 0) === 1) {
                    $rawGames = $request->post('game_ids', []);
                    $gids = is_array($rawGames) ? array_map('intval', $rawGames) : [];
                    SquadService::syncUserGames($db, $uid, $gids);
                }
                Session::flash('success', 'Squad-Mitglied wurde gespeichert.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=' . $returnTab);
        }

        if ($action === 'remove_member') {
            $id = $request->postInt('id', 0);
            if ($id > 0) {
                $db->delete('plug_squad_members', ['id' => $id]);
                Session::flash('success', 'Mitglied wurde aus dem Squad entfernt.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=' . $returnTab);
        }

        if ($action === 'save_member_games') {
            $uid = $request->postInt('user_id', 0);
            if ($uid > 0) {
                $rawGames = $request->post('game_ids', []);
                $gids = is_array($rawGames) ? array_map('intval', $rawGames) : [];
                SquadService::syncUserGames($db, $uid, $gids);
                $rankId = $request->postInt('rank_id', -1);
                if ($rankId >= 0) {
                    $db->execute(
                        'UPDATE ' . $db->table('plug_squad_members') . ' SET rank_id = ? WHERE user_id = ?',
                        [$rankId, $uid]
                    );
                }
                Session::flash('success', 'Spiele & Dienstgrad des Mitglieds wurden gespeichert.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=members');
        }

        if ($action === 'save_game') {
            $gid = $request->postInt('game_id', 0);
            $name = mb_substr(trim($request->postString('name')), 0, 80);
            if ($name === '') {
                Session::flash('danger', 'Bitte einen Spielnamen angeben.');
                return Response::redirect('index.php?route=clan-squads&tab=games' . ($gid > 0 ? '&edit_game=' . $gid : '&action=new'));
            }
            $iconFile = trim($request->postString('icon_file'));
            if ($iconFile !== '' && !SquadService::isSafeFilename($iconFile)) {
                $iconFile = '';
            }
            $iw = max(16, min(300, $request->postInt('icon_width', 60)));
            $ih = max(16, min(300, $request->postInt('icon_height', 60)));

            $up = SquadService::handleImageUpload($_FILES['game_icon_upload'] ?? null, 'games', 'gm');
            if (!$up['ok']) {
                Session::flash('danger', $up['error']);
                return Response::redirect('index.php?route=clan-squads&tab=games' . ($gid > 0 ? '&edit_game=' . $gid : '&action=new'));
            }
            if ($up['filename'] !== '') {
                $iconFile = $up['filename'];
                if ($up['width'] > 0 && $up['height'] > 0) {
                    $iw = $up['width'];
                    $ih = $up['height'];
                }
            }

            $payload = [
                'name' => $name,
                'description' => mb_substr(trim($request->postString('description')), 0, 160),
                'icon_file' => $iconFile,
                'icon_width' => $iw,
                'icon_height' => $ih,
                'sorting' => $request->postInt('sorting', 10),
                'is_active' => $request->postInt('is_active', 1) === 1 ? 1 : 0,
            ];
            if ($gid > 0) {
                $db->update('plug_squad_games', $payload, ['id' => $gid]);
                Session::flash('success', 'Spiel "' . $name . '" wurde aktualisiert.');
            } else {
                $db->insert('plug_squad_games', $payload);
                Session::flash('success', 'Spiel "' . $name . '" wurde angelegt.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=games');
        }

        if ($action === 'delete_game') {
            $gid = $request->postInt('game_id', 0);
            if ($gid > 0) {
                $db->delete('plug_squad_user_games', ['game_id' => $gid]);
                $db->delete('plug_squad_games', ['id' => $gid]);
                Session::flash('success', 'Spiel wurde entfernt.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=games');
        }

        if ($action === 'save_rank') {
            $rid = $request->postInt('rank_id', 0);
            $title = mb_substr(trim($request->postString('title')), 0, 80);
            if ($title === '') {
                Session::flash('danger', 'Bitte eine Dienstgrad-Bezeichnung angeben.');
                return Response::redirect('index.php?route=clan-squads&tab=ranks' . ($rid > 0 ? '&edit_rank=' . $rid : '&action=new'));
            }
            $iconFile = trim($request->postString('icon_file'));
            if ($iconFile !== '' && !SquadService::isSafeFilename($iconFile)) {
                $iconFile = '';
            }
            $iw = max(16, min(200, $request->postInt('icon_width', 40)));
            $ih = max(12, min(200, $request->postInt('icon_height', 24)));

            $up = SquadService::handleImageUpload($_FILES['rank_icon_upload'] ?? null, 'ranks', 'dg');
            if (!$up['ok']) {
                Session::flash('danger', $up['error']);
                return Response::redirect('index.php?route=clan-squads&tab=ranks' . ($rid > 0 ? '&edit_rank=' . $rid : '&action=new'));
            }
            if ($up['filename'] !== '') {
                $iconFile = $up['filename'];
                if ($up['width'] > 0 && $up['height'] > 0) {
                    $iw = $up['width'];
                    $ih = $up['height'];
                }
            }

            $payload = [
                'title' => $title,
                'alt_text' => mb_substr(trim($request->postString('alt_text')), 0, 120) ?: $title,
                'icon_file' => $iconFile,
                'icon_width' => $iw,
                'icon_height' => $ih,
                'sorting' => $request->postInt('sorting', 10),
                'is_active' => $request->postInt('is_active', 1) === 1 ? 1 : 0,
            ];
            if ($rid > 0) {
                $db->update('plug_squad_ranks', $payload, ['id' => $rid]);
                Session::flash('success', 'Dienstgrad "' . $title . '" wurde aktualisiert.');
            } else {
                $db->insert('plug_squad_ranks', $payload);
                Session::flash('success', 'Dienstgrad "' . $title . '" wurde angelegt.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=ranks');
        }

        if ($action === 'delete_rank') {
            $rid = $request->postInt('rank_id', 0);
            if ($rid > 0) {
                $db->execute('UPDATE ' . $db->table('plug_squad_members') . ' SET rank_id = 0 WHERE rank_id = ?', [$rid]);
                $db->delete('plug_squad_ranks', ['id' => $rid]);
                Session::flash('success', 'Dienstgrad wurde entfernt.');
            }
            return Response::redirect('index.php?route=clan-squads&tab=ranks');
        }

        if ($action === 'send_squad_mail') {
            $target = trim($request->postString('mail_target', 'all'));
            $subject = trim($request->postString('subject'));
            $body = trim($request->postString('body'));
            $ccSelf = $request->postInt('cc_self', 0) === 1;

            if ($subject === '' || $body === '') {
                Session::flash('danger', 'Bitte Betreff und Nachricht ausfüllen.');
                return Response::redirect('index.php?route=clan-squads&tab=mail&target=' . rawurlencode($target));
            }

            $roster = SquadService::loadRoster($db, false);
            $recipients = [];
            if ($target === 'all') {
                foreach ($roster['memberUsers'] as $mu) {
                    $em = trim((string)($mu['email'] ?? ''));
                    if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL) !== false) {
                        $recipients[strtolower($em)] = $em;
                    }
                }
            } elseif (str_starts_with($target, 'squad:')) {
                $sid = (int)substr($target, 6);
                foreach ($roster['membersBySquad'][$sid] ?? [] as $mu) {
                    $em = trim((string)($mu['email'] ?? ''));
                    if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL) !== false) {
                        $recipients[strtolower($em)] = $em;
                    }
                }
            }

            $me = $app->auth()->user();
            $replyTo = is_array($me) ? trim((string)($me['email'] ?? '')) : '';
            if ($ccSelf && $replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL) !== false) {
                $recipients[strtolower($replyTo)] = $replyTo;
            }

            $sent = 0;
            $failed = 0;
            foreach ($recipients as $to) {
                if ($app->mailer()->send($to, $subject, $body, false, $replyTo !== '' ? $replyTo : null)) {
                    $sent++;
                } else {
                    $failed++;
                }
            }

            if ($sent === 0 && $failed === 0) {
                Session::flash('warning', 'Keine gültigen Empfänger-E-Mail-Adressen für die Auswahl gefunden.');
            } elseif ($failed > 0) {
                Session::flash('warning', "Rundmail an {$sent} Empfänger versendet ({$failed} fehlgeschlagen).");
            } else {
                Session::flash('success', "Squad-Rundmail erfolgreich an {$sent} Empfänger versendet.");
            }
            return Response::redirect('index.php?route=clan-squads&tab=mail&target=' . rawurlencode($target));
        }

        if ($action === 'save_config') {
            SquadService::saveConfig($db, $app->config(), [
                'enabled' => $request->postInt('enabled', 0) === 1,
                'allow_profile_edit' => $request->postInt('allow_profile_edit', 0) === 1,
                'ask_on_register' => $request->postInt('ask_on_register', 0) === 1,
                'collapsible_enabled' => $request->postInt('collapsible_enabled', 0) === 1,
                'show_legend' => $request->postInt('show_legend', 0) === 1,
                'show_ranks' => $request->postInt('show_ranks', 0) === 1,
                'show_stats' => $request->postInt('show_stats', 0) === 1,
                'clan_tag' => $request->postString('clan_tag'),
                'games_path' => $request->postString('games_path', 'uploads/squads/'),
                'icon_width' => $request->postInt('icon_width', 40),
                'icon_height' => $request->postInt('icon_height', 40),
                'ranks_path' => $request->postString('ranks_path', 'uploads/squads/ranks/'),
                'min_role' => $request->postString('min_role', 'guest'),
            ]);
            Session::flash('success', 'Konfiguration der Memberliste wurde gespeichert.');
            return Response::redirect('index.php?route=clan-squads&tab=config');
        }

        return Response::redirect('index.php?route=clan-squads&tab=' . $returnTab);
    }

    /**
     * Tab 1 „Squads verwalten“ – 1:1 wie im Original-ACP:
     *  a) ?action=new / ?edit_squad=ID       -> NUR Squad-Formular (eigene Seite)
     *  b) ?squad_members=ID (&sub=add / &edit_entry=ID) -> NUR Member-Formular (eigene Seite)
     *  c) Standard                           -> 1:1 Squad-Blöcke (Kopfzeile, 5-Spalten-Tabelle, Fußzeile)
     *
     * @param array<string, mixed> $roster
     */
    private static function renderSquadsTab(Request $request, AdminApp $admin, array $roster, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $admin->app()->statusColors();
        $subAction = $request->getString('action', '');
        $editSquadId = $request->getInt('edit_squad', 0);
        $manageSquadId = $request->getInt('squad_members', 0);
        $editEntryId = $request->getInt('edit_entry', 0);

        // Eigene Seite A: Squad anlegen / bearbeiten
        if ($subAction === 'new' || $editSquadId > 0) {
            $editSquad = null;
            foreach ($roster['squads'] as $sq) {
                if ((int)$sq['id'] === $editSquadId) {
                    $editSquad = $sq;
                    break;
                }
            }
            return self::renderSquadFormView($editSquad, $csrfField);
        }

        // Eigene Seite B: Member zu einem Squad hinzufügen oder bestehenden Eintrag bearbeiten
        if ($manageSquadId > 0 || $editEntryId > 0) {
            $targetSquad = null;
            $editEntry = null;
            foreach ($roster['squads'] as $sq) {
                $sid = (int)$sq['id'];
                if ($manageSquadId > 0 && $sid === $manageSquadId) {
                    $targetSquad = $sq;
                }
                if ($editEntryId > 0) {
                    foreach ($roster['membersBySquad'][$sid] ?? [] as $m) {
                        if ((int)$m['id'] === $editEntryId) {
                            $targetSquad = $sq;
                            $editEntry = $m;
                            break 2;
                        }
                    }
                }
            }
            if ($targetSquad !== null) {
                return self::renderSquadMemberFormView($admin, $targetSquad, $editEntry, $roster, $csrfField);
            }
        }

        // Standard-Ansicht C: 1:1 Squads-Übersicht (exakt wie Original-Screenshot!)
        $out = '<div class="mnc-sq-bar-top">'
            . '<span>Squads (' . count($roster['squads']) . ')</span>'
            . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=squads&amp;action=new">+ Neues Squad anlegen</a>'
            . '</div>';

        if ($roster['squads'] === []) {
            return $out . '<section class="mnc-sq-panel"><div class="mnc-sq-empty">Noch keine Squads vorhanden. Klicken Sie oben auf „+ Neues Squad anlegen“.</div></section>';
        }

        foreach ($roster['squads'] as $sq) {
            $sid = (int)$sq['id'];
            $members = $roster['membersBySquad'][$sid] ?? [];
            $isActive = !empty($sq['is_active']);
            $bFile = trim((string)($sq['banner_file'] ?? ''));
            $bImgUrl = $bFile !== '' ? SquadService::findUploadedImage($bFile, ['banners', ''], '../') : '';
            $bDisplay = $bImgUrl !== ''
                ? '<img src="' . $e($bImgUrl) . '" alt="' . $e($sq['name']) . '" title="' . $e($bFile) . '" style="height:28px;max-width:280px;width:auto;border-radius:4px;display:block;border:1px solid rgba(255,255,255,.32);object-fit:cover;">'
                : ($bFile !== '' ? '<span class="is-file">' . $e($bFile) . '</span>' : '<span class="is-file"><em>Gradient-Banner</em></span>');

            $rows = '';
            if ($members === []) {
                $rows = '<tr><td colspan="5" class="mnc-sq-empty">Noch keine Member in diesem Squad eingetragen.</td></tr>';
            } else {
                foreach ($members as $m) {
                    $uid = (int)$m['user_id'];
                    $nickHtml = $sc->renderUsername((string)$m['username'], (string)$m['role_slug'], 'body', '../index.php?route=profile&id=' . $uid, !empty($m['is_main_admin']));
                    $gIcons = '';
                    foreach ($roster['userGames'][$uid] ?? [] as $gid) {
                        if (isset($roster['games'][$gid])) {
                            $gIcons .= SquadService::renderGameIcon($roster['games'][$gid], 34, '../');
                        }
                    }
                    $rows .= '<tr>'
                        . '<td style="text-align:center;width:58px;">' . (int)$m['sorting'] . '</td>'
                        . '<td style="text-align:center;"><strong>' . $nickHtml . '</strong></td>'
                        . '<td style="text-align:center;">' . $e($m['position']) . '</td>'
                        . '<td><div class="mnc-sq-games">' . ($gIcons !== '' ? $gIcons : '<span class="mnc-muted">&mdash;</span>') . '</div></td>'
                        . '<td style="text-align:center;width:155px;"><span class="mnc-sq-opt">'
                        . '<a href="index.php?route=clan-squads&amp;tab=squads&amp;squad_members=' . $sid . '&amp;edit_entry=' . (int)$m['id'] . '">bearbeiten</a>'
                        . '<form method="post" action="index.php?route=clan-squads" class="mnc-nav-inline-form" onsubmit="return confirm(\'Member wirklich aus diesem Squad l&ouml;schen?\');">'
                        . $csrfField . '<input type="hidden" name="sq_action" value="remove_member">'
                        . '<input type="hidden" name="return_tab" value="squads"><input type="hidden" name="id" value="' . (int)$m['id'] . '">'
                        . '<button type="submit">l&ouml;schen</button></form>'
                        . '</span></td>'
                        . '</tr>';
                }
            }

            $out .= '<section class="mnc-sq-grp">'
                . '<div class="mnc-sq-grp-hd">'
                . '<strong>' . (int)$sq['sorting'] . '</strong>'
                . '<div><strong>' . $e($sq['name']) . '</strong> <span class="is-cnt">(' . count($members) . ' Member)</span></div>'
                . '<div style="display:flex;align-items:center;">' . $bDisplay . '</div>'
                . '<form method="post" action="index.php?route=clan-squads" class="mnc-nav-inline-form">'
                . $csrfField . '<input type="hidden" name="sq_action" value="toggle_squad"><input type="hidden" name="squad_id" value="' . $sid . '">'
                . '<button type="submit" class="mnc-sq-actbtn ' . ($isActive ? 'is-on' : 'is-off') . '">' . ($isActive ? 'aktiviert' : 'deaktiviert') . '</button></form>'
                . '<a class="mnc-sq-actlink" href="index.php?route=clan-squads&amp;tab=squads&amp;edit_squad=' . $sid . '">bearbeiten</a>'
                . '<form method="post" action="index.php?route=clan-squads" class="mnc-nav-inline-form" onsubmit="return confirm(\'Squad und alle Zuweisungen wirklich l&ouml;schen?\');">'
                . $csrfField . '<input type="hidden" name="sq_action" value="delete_squad"><input type="hidden" name="squad_id" value="' . $sid . '">'
                . '<button type="submit" class="mnc-sq-actbtn is-del">l&ouml;schen</button></form>'
                . '</div>'
                . '<table class="mnc-sq-tbl"><thead><tr>'
                . '<th style="width:58px;">Sort</th><th>Nick</th><th>Titel</th><th>Games</th><th style="width:155px;">Option</th>'
                . '</tr></thead><tbody>' . $rows . '</tbody></table>'
                . '<div class="mnc-sq-grp-ft">'
                . '<a href="index.php?route=clan-squads&amp;tab=mail&amp;target=squad:' . $sid . '">Eine eMail an diesen Squad senden</a>'
                . '<a href="index.php?route=clan-squads&amp;tab=squads&amp;squad_members=' . $sid . '&amp;sub=add">Neuen Member einf&uuml;gen</a>'
                . '</div></section>';
        }

        return $out;
    }

    /** @param array<string, mixed>|null $editSquad */
    private static function renderSquadFormView(?array $editSquad, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $bannerFiles = SquadService::listUploadedImages('banners');
        $curBanner = (string)($editSquad['banner_file'] ?? '');
        $bannerOpts = '<option value="">-- Clean-Room Gradient-Banner --</option>';
        foreach ($bannerFiles as $bf) {
            $bannerOpts .= '<option value="' . $e($bf) . '"' . ($bf === $curBanner ? ' selected' : '') . '>' . $e($bf) . '</option>';
        }
        if ($curBanner !== '' && !in_array($curBanner, $bannerFiles, true)) {
            $bannerOpts .= '<option value="' . $e($curBanner) . '" selected>' . $e($curBanner) . '</option>';
        }

        $bgRepeatOpts = '';
        $curBgRep = (string)($editSquad['bg_repeat'] ?? 'no-repeat');
        foreach (['no-repeat' => 'Nicht wiederholen', 'repeat-x' => 'Horizontal (repeat-x)', 'repeat-y' => 'Vertikal (repeat-y)', 'repeat' => 'Kacheln (repeat)'] as $rk => $rl) {
            $bgRepeatOpts .= '<option value="' . $rk . '"' . ($rk === $curBgRep ? ' selected' : '') . '>' . $e($rl) . '</option>';
        }

        $title = $editSquad !== null ? ('Squad bearbeiten: ' . (string)$editSquad['name']) : 'Neues Squad anlegen';
        $action = $editSquad !== null ? 'save_squad' : 'create_squad';

        $previewHtml = '';
        if ($curBanner !== '') {
            $bUrl = SquadService::findUploadedImage($curBanner, ['banners', ''], '../');
            if ($bUrl !== '') {
                $previewHtml = '<div style="margin-bottom:12px;"><img src="' . $e($bUrl) . '" alt="" style="max-width:100%;height:auto;max-height:66px;border-radius:6px;display:block;"></div>';
            }
        }

        return '<section class="mnc-sq-panel">'
            . '<div class="mnc-sq-acphead"><strong>' . $e($title) . '</strong>'
            . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=squads">&larr; Zur&uuml;ck zu Squads verwalten</a>'
            . '</div><div style="padding:16px;">'
            . $previewHtml
            . '<form method="post" action="index.php?route=clan-squads" enctype="multipart/form-data" class="mnc-form">'
            . $csrfField
            . '<input type="hidden" name="sq_action" value="' . $action . '">'
            . '<input type="hidden" name="return_tab" value="squads">'
            . ($editSquad !== null ? '<input type="hidden" name="squad_id" value="' . (int)$editSquad['id'] . '">' : '')
            . '<div class="mnc-grid-2">'
            . '<label class="mnc-field"><span>Squad-Name *</span><input type="text" name="name" required maxlength="120" value="' . $e((string)($editSquad['name'] ?? '')) . '"></label>'
            . '<label class="mnc-field"><span>Hauptspiel (optional)</span><input type="text" name="game" maxlength="80" placeholder="z. B. Call of Duty 4" value="' . $e((string)($editSquad['game'] ?? '')) . '"></label>'
            . '</div>'
            . '<label class="mnc-field"><span>Beschreibung</span><input type="text" name="description" maxlength="255" value="' . $e((string)($editSquad['description'] ?? '')) . '"></label>'
            . '<div class="mnc-grid-2">'
            . '<label class="mnc-field"><span>Vorhandenes Banner w&auml;hlen</span><select name="banner_file">' . $bannerOpts . '</select></label>'
            . '<label class="mnc-field"><span>Neues Banner hochladen (JPG/PNG/GIF/WebP)</span><input type="file" name="banner_upload" accept=".jpg,.jpeg,.png,.gif,.webp"></label>'
            . '</div>'
            . '<div class="mnc-grid-3">'
            . '<label class="mnc-field"><span>Banner-Breite (px)</span><input type="number" name="banner_width" min="60" max="1600" value="' . (int)($editSquad['banner_width'] ?? 856) . '"></label>'
            . '<label class="mnc-field"><span>Banner-H&ouml;he (px)</span><input type="number" name="banner_height" min="20" max="400" value="' . (int)($editSquad['banner_height'] ?? 60) . '"></label>'
            . '<label class="mnc-field"><span>Sortierung</span><input type="number" name="sorting" value="' . (int)($editSquad['sorting'] ?? 10) . '"></label>'
            . '</div>'
            . '<div class="mnc-grid-2">'
            . '<label class="mnc-field"><span>Hintergrund-Wiederholung</span><select name="bg_repeat">' . $bgRepeatOpts . '</select></label>'
            . '<div style="display:flex;flex-direction:column;gap:6px;justify-content:center;padding-top:10px;">'
            . '<label class="mnc-checkbox"><input type="checkbox" name="is_collapsible" value="1"' . (!empty($editSquad['is_collapsible']) ? ' checked' : '') . '><span>Squad im Frontend klappbar (eingeklappt)</span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="back_link" value="1"' . (!empty($editSquad['back_link']) ? ' checked' : '') . '><span>Zur&uuml;ck-nach-oben-Link anzeigen</span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="use_bg" value="1"' . ($editSquad === null || !empty($editSquad['use_bg']) ? ' checked' : '') . '><span>Banner als Hintergrund verwenden</span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="is_active" value="1"' . ($editSquad === null || !empty($editSquad['is_active']) ? ' checked' : '') . '><span>Squad aktiviert (&ouml;ffentlich sichtbar)</span></label>'
            . ($curBanner !== '' ? '<label class="mnc-checkbox"><input type="checkbox" name="delete_banner" value="1"><span>Aktuelles Banner entfernen</span></label>' : '')
            . '</div></div>'
            . '<div style="display:flex;gap:8px;margin-top:6px;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">' . ($editSquad !== null ? 'Squad speichern' : 'Squad anlegen') . '</button>'
            . '<a class="mnc-btn" href="index.php?route=clan-squads&amp;tab=squads">Abbrechen</a>'
            . '</div></form></div></section>';
    }

    /**
     * Eigene Seite: Member zu einem Squad hinzufügen oder bestehenden Eintrag bearbeiten.
     *
     * @param array<string, mixed> $squad
     * @param array<string, mixed>|null $editEntry
     * @param array<string, mixed> $roster
     */
    private static function renderSquadMemberFormView(AdminApp $admin, array $squad, ?array $editEntry, array $roster, string $csrfField): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $sid = (int)$squad['id'];

        $users = $db->fetchAll('SELECT id, username FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY username ASC');
        $curUid = (int)($editEntry['user_id'] ?? 0);
        $curRid = (int)($editEntry['rank_id'] ?? 0);
        $uOpts = '';
        foreach ($users as $u) {
            $sel = (int)$u['id'] === $curUid ? ' selected' : '';
            $uOpts .= '<option value="' . (int)$u['id'] . '"' . $sel . '>' . $e($u['username']) . '</option>';
        }
        $rankOpts = '<option value="0">-- Kein Dienstgrad --</option>';
        foreach ($roster['ranks'] as $rk) {
            $sel = (int)$rk['id'] === $curRid ? ' selected' : '';
            $rankOpts .= '<option value="' . (int)$rk['id'] . '"' . $sel . '>' . $e($rk['title']) . '</option>';
        }

        $uGames = $curUid > 0 ? array_flip($roster['userGames'][$curUid] ?? []) : [];
        $gameChecks = '';
        if ($roster['games'] !== []) {
            $gameChecks = '<div style="margin-top:4px;"><span style="font-size:12px;font-weight:700;display:block;margin-bottom:5px;">Gespielte Spiele dieses Mitglieds</span>'
                . '<label class="mnc-checkbox" style="margin-bottom:6px;"><input type="checkbox" name="sync_games" value="1"' . ($editEntry !== null ? ' checked' : '') . '><span>Spielauswahl beim Speichern &uuml;bernehmen</span></label>'
                . '<div style="display:flex;flex-wrap:wrap;gap:6px;">';
            foreach ($roster['games'] as $g) {
                $gid = (int)$g['id'];
                $chk = isset($uGames[$gid]) ? ' checked' : '';
                $gameChecks .= '<label class="mnc-checkbox" style="padding:4px 8px;border:1px solid var(--mnc-border);border-radius:5px;font-size:11.5px;">'
                    . '<input type="checkbox" name="game_ids[]" value="' . $gid . '"' . $chk . '>'
                    . SquadService::renderGameIcon($g, 20, '../')
                    . '<span>' . $e($g['name']) . '</span></label>';
            }
            $gameChecks .= '</div></div>';
        }

        $formTitle = $editEntry !== null
            ? ('Member bearbeiten: ' . (string)$editEntry['username'] . ' (Squad: ' . (string)$squad['name'] . ')')
            : ('Neuen Member in Squad „' . (string)$squad['name'] . '“ einfügen');

        return '<section class="mnc-sq-panel">'
            . '<div class="mnc-sq-acphead"><strong>' . $e($formTitle) . '</strong>'
            . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=squads">&larr; Zur&uuml;ck zu Squads verwalten</a></div>'
            . '<div style="padding:16px;"><form method="post" action="index.php?route=clan-squads" class="mnc-form">'
            . $csrfField
            . '<input type="hidden" name="sq_action" value="assign_member">'
            . '<input type="hidden" name="squad_id" value="' . $sid . '">'
            . '<input type="hidden" name="return_tab" value="squads">'
            . '<div class="mnc-grid-2">'
            . '<label class="mnc-field"><span>Benutzer *</span><select name="user_id" required>' . $uOpts . '</select></label>'
            . '<label class="mnc-field"><span>Dienstgrad</span><select name="rank_id">' . $rankOpts . '</select></label>'
            . '</div>'
            . '<div class="mnc-grid-3">'
            . '<label class="mnc-field"><span>Titel / Position</span><input type="text" name="position" maxlength="80" value="' . $e((string)($editEntry['position'] ?? 'Member')) . '"></label>'
            . '<label class="mnc-field"><span>Status-Text</span><input type="text" name="status_text" maxlength="48" value="' . $e((string)($editEntry['status_text'] ?? 'Aktiv')) . '"></label>'
            . '<label class="mnc-field"><span>Sortierung im Squad</span><input type="number" name="sorting" value="' . (int)($editEntry['sorting'] ?? (count($roster['membersBySquad'][$sid] ?? []) + 1)) . '"></label>'
            . '</div>'
            . $gameChecks
            . '<div style="display:flex;gap:8px;margin-top:8px;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>'
            . '<a class="mnc-btn" href="index.php?route=clan-squads&amp;tab=squads">Abbrechen</a>'
            . '</div></form></div></section>';
    }

    /**
     * Tab 3 „Clanmember“: Getrennt in Liste ODER Bearbeitungsseite eines Members.
     *
     * @param array<string, mixed> $roster
     */
    private static function renderMembersTab(Request $request, AdminApp $admin, array $roster, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $admin->app()->statusColors();

        $titlesByUser = [];
        $squadsByUser = [];
        $rankByUser = [];
        foreach ($roster['squads'] as $sq) {
            $sid = (int)$sq['id'];
            foreach ($roster['membersBySquad'][$sid] ?? [] as $m) {
                $uid = (int)$m['user_id'];
                $titlesByUser[$uid][] = trim((string)($m['position'] ?? '')) ?: 'Member';
                $squadsByUser[$uid][] = (string)$sq['name'];
                if ((int)($m['rank_id'] ?? 0) > 0 && !isset($rankByUser[$uid])) {
                    $rankByUser[$uid] = (int)$m['rank_id'];
                }
            }
        }

        // Eigene Bearbeitungsseite für ein Mitglied
        $editUid = $request->getInt('edit_user', 0);
        if ($editUid > 0 && isset($roster['memberUsers'][$editUid])) {
            $mu = $roster['memberUsers'][$editUid];
            $uGames = array_flip($roster['userGames'][$editUid] ?? []);
            $curRank = $rankByUser[$editUid] ?? 0;
            $rankOpts = '<option value="0">-- Kein Dienstgrad --</option>';
            foreach ($roster['ranks'] as $rk) {
                $sel = (int)$rk['id'] === $curRank ? ' selected' : '';
                $rankOpts .= '<option value="' . (int)$rk['id'] . '"' . $sel . '>' . $e($rk['title']) . '</option>';
            }
            $gChecks = '';
            foreach ($roster['games'] as $g) {
                $gid = (int)$g['id'];
                $chk = isset($uGames[$gid]) ? ' checked' : '';
                $gChecks .= '<label class="mnc-checkbox" style="padding:5px 9px;border:1px solid var(--mnc-border);border-radius:6px;background:var(--mnc-surface);">'
                    . '<input type="checkbox" name="game_ids[]" value="' . $gid . '"' . $chk . '>'
                    . SquadService::renderGameIcon($g, 24, '../')
                    . '<span>' . $e($g['name']) . '</span></label>';
            }
            return '<section class="mnc-sq-panel">'
                . '<div class="mnc-sq-acphead"><strong>Clanmember bearbeiten: ' . $e($mu['username']) . '</strong>'
                . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=members">&larr; Zur&uuml;ck zur Clanmember-Liste</a></div>'
                . '<div style="padding:16px;"><form method="post" action="index.php?route=clan-squads" class="mnc-form">'
                . $csrfField . '<input type="hidden" name="sq_action" value="save_member_games">'
                . '<input type="hidden" name="user_id" value="' . $editUid . '">'
                . '<label class="mnc-field"><span>Dienstgrad (f&uuml;r alle Squads dieses Mitglieds)</span><select name="rank_id">' . $rankOpts . '</select></label>'
                . '<div><span style="font-size:12px;font-weight:700;display:block;margin-bottom:6px;">Gespielte Clan-Spiele</span>'
                . '<div style="display:flex;flex-wrap:wrap;gap:6px;">' . ($gChecks !== '' ? $gChecks : '<span class="mnc-muted">Noch keine Spiele angelegt.</span>') . '</div></div>'
                . '<div style="display:flex;gap:8px;margin-top:8px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary">Spiele &amp; Dienstgrad speichern</button>'
                . '<a class="mnc-btn" href="index.php?route=clan-squads&amp;tab=members">Abbrechen</a>'
                . '</div></form></div></section>';
        }

        // Standard: 1:1 Clanmember-Liste (ID | Nick | Titel | Squads | Grad | Games | Option)
        $sortedUsers = $roster['memberUsers'];
        ksort($sortedUsers, SORT_NUMERIC);

        $rowsHtml = '';
        foreach ($sortedUsers as $uid => $mu) {
            $isInactive = ((int)($mu['user_status'] ?? 1)) === 0;
            $nameHtml = $isInactive
                ? '<a href="../index.php?route=profile&amp;id=' . $uid . '" style="color:var(--mnc-muted,#64748b);font-weight:700;text-decoration:none;">' . $e($mu['username']) . '</a>'
                : $sc->renderUsername((string)$mu['username'], (string)$mu['role_slug'], 'body', '../index.php?route=profile&id=' . $uid, !empty($mu['is_main_admin']));

            $tLines = [];
            foreach ($titlesByUser[$uid] ?? [] as $ti => $tl) {
                $tLines[] = '<div><strong>' . ($ti + 1) . '.</strong>' . $e($tl) . '</div>';
            }
            $sLines = [];
            foreach ($squadsByUser[$uid] ?? [] as $si => $sl) {
                $sLines[] = '<div><strong>' . ($si + 1) . '.</strong>' . $e($sl) . '</div>';
            }

            $rid = $rankByUser[$uid] ?? 0;
            $rankHtml = ($rid > 0 && isset($roster['ranks'][$rid]))
                ? SquadService::renderRankInsignia($roster['ranks'][$rid], '../')
                : '<span class="mnc-muted">&mdash;</span>';
            $gHtml = '';
            foreach ($roster['userGames'][$uid] ?? [] as $gid) {
                if (isset($roster['games'][$gid])) {
                    $gHtml .= SquadService::renderGameIcon($roster['games'][$gid], 34, '../');
                }
            }
            $rowsHtml .= '<tr>'
                . '<td style="text-align:center;width:54px;font-weight:700;">' . $uid . '</td>'
                . '<td style="text-align:center;"><strong>' . $nameHtml . '</strong></td>'
                . '<td style="text-align:center;line-height:1.45;">' . implode('', $tLines) . '</td>'
                . '<td style="text-align:center;line-height:1.45;">' . implode('', $sLines) . '</td>'
                . '<td style="text-align:center;width:78px;">' . $rankHtml . '</td>'
                . '<td><div class="mnc-sq-games">' . ($gHtml !== '' ? $gHtml : '<span class="mnc-muted">&mdash;</span>') . '</div></td>'
                . '<td style="text-align:center;width:110px;"><span class="mnc-sq-opt">'
                . '<a href="index.php?route=clan-squads&amp;tab=members&amp;edit_user=' . $uid . '">bearbeiten</a>'
                . '</span></td></tr>';
        }

        return '<section class="mnc-sq-panel">'
            . '<div class="mnc-sq-acphead"><strong>Member (' . count($sortedUsers) . ')</strong>'
            . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=mail&amp;target=all">Eine eMail an alle Clanmember senden</a></div>'
            . '<table class="mnc-sq-tbl"><thead><tr><th style="width:54px;">ID</th><th>Nick</th><th>Titel</th><th>Squads</th><th style="width:78px;">Grad</th><th>Games</th><th style="width:110px;">Option</th></tr></thead><tbody>'
            . ($rowsHtml !== '' ? $rowsHtml : '<tr><td colspan="7" class="mnc-sq-empty">Noch keine Clanmember zugewiesen.</td></tr>')
            . '</tbody></table></section>';
    }

    /**
     * Tab 2 „Spiele (Games)“: Getrennt in Liste ODER Formular (Neu/Bearbeiten).
     *
     * @param array<string, mixed> $roster
     */
    private static function renderGamesTab(Request $request, array $roster, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $subAction = $request->getString('action', '');
        $editId = $request->getInt('edit_game', 0);

        if ($subAction === 'new' || $editId > 0) {
            $edit = $roster['games'][$editId] ?? null;
            $files = SquadService::listUploadedImages('games');
            $curIcon = (string)($edit['icon_file'] ?? '');
            $iconOpts = '<option value="">-- Clean-Room Spiel-Badge --</option>';
            foreach ($files as $fn) {
                $iconOpts .= '<option value="' . $e($fn) . '"' . ($fn === $curIcon ? ' selected' : '') . '>' . $e($fn) . '</option>';
            }
            if ($curIcon !== '' && !in_array($curIcon, $files, true)) {
                $iconOpts .= '<option value="' . $e($curIcon) . '" selected>' . $e($curIcon) . '</option>';
            }

            return '<section class="mnc-sq-panel">'
                . '<div class="mnc-sq-acphead"><strong>' . ($edit !== null ? 'Spiel bearbeiten: ' . $e($edit['name']) : 'Neues Spiel anlegen') . '</strong>'
                . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=games">&larr; Zur&uuml;ck zur Spiele-Liste</a>'
                . '</div><div style="padding:16px;">'
                . '<form method="post" action="index.php?route=clan-squads" enctype="multipart/form-data" class="mnc-form">'
                . $csrfField . '<input type="hidden" name="sq_action" value="save_game">'
                . '<input type="hidden" name="game_id" value="' . (int)($edit['id'] ?? 0) . '">'
                . '<div class="mnc-grid-2">'
                . '<label class="mnc-field"><span>Kurzname *</span><input type="text" name="name" required maxlength="80" placeholder="z. B. COD4" value="' . $e((string)($edit['name'] ?? '')) . '"></label>'
                . '<label class="mnc-field"><span>Vollst&auml;ndige Bezeichnung</span><input type="text" name="description" maxlength="160" placeholder="z. B. Call of Duty 4: Modern Warfare" value="' . $e((string)($edit['description'] ?? '')) . '"></label>'
                . '</div>'
                . '<div class="mnc-grid-2">'
                . '<label class="mnc-field"><span>Vorhandenes Icon w&auml;hlen</span><select name="icon_file">' . $iconOpts . '</select></label>'
                . '<label class="mnc-field"><span>Neues Spiel-Icon hochladen</span><input type="file" name="game_icon_upload" accept=".png,.jpg,.jpeg,.gif,.webp"></label>'
                . '</div>'
                . '<div class="mnc-grid-3">'
                . '<label class="mnc-field"><span>Breite (px)</span><input type="number" name="icon_width" min="16" max="300" value="' . (int)($edit['icon_width'] ?? 60) . '"></label>'
                . '<label class="mnc-field"><span>H&ouml;he (px)</span><input type="number" name="icon_height" min="16" max="300" value="' . (int)($edit['icon_height'] ?? 60) . '"></label>'
                . '<label class="mnc-field"><span>Sortierung</span><input type="number" name="sorting" value="' . (int)($edit['sorting'] ?? (count($roster['games']) + 1)) . '"></label>'
                . '</div>'
                . '<label class="mnc-checkbox"><input type="checkbox" name="is_active" value="1"' . ($edit === null || !empty($edit['is_active']) ? ' checked' : '') . '><span>Spiel aktiv</span></label>'
                . '<div style="display:flex;gap:8px;margin-top:8px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary">' . ($edit !== null ? 'Spiel speichern' : 'Spiel anlegen') . '</button>'
                . '<a class="mnc-btn" href="index.php?route=clan-squads&amp;tab=games">Abbrechen</a>'
                . '</div></form></div></section>';
        }

        // Standard: 1:1 Einzel-Karten wie im Original (oben grüner Balken, links Icon, rechts 6 Detailzeilen)
        $counts = [];
        foreach ($roster['userGames'] as $gids) {
            foreach ($gids as $gid) {
                $counts[$gid] = ($counts[$gid] ?? 0) + 1;
            }
        }
        $out = '<div class="mnc-sq-bar-top" id="mnc-sq-games-top">'
            . '<span>Spiele (Games) (' . count($roster['games']) . ')</span>'
            . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=games&amp;action=new">+ Neues Spiel anlegen</a>'
            . '</div>';

        if ($roster['games'] === []) {
            return $out . '<section class="mnc-sq-panel"><div class="mnc-sq-empty">Noch keine Spiele angelegt.</div></section>';
        }

        $idx = 0;
        foreach ($roster['games'] as $gid => $g) {
            $idx++;
            $act = !empty($g['is_active']);
            $out .= '<section class="mnc-sq-panel">'
                . '<div class="mnc-sq-acphead"><strong>' . $idx . '. Spiel ' . $e($g['name']) . '</strong>'
                . '<a href="#mnc-sq-games-top" style="color:var(--mnc-acp-top-sub,#bbf7d0);text-decoration:none;font-size:12px;" title="Nach oben">&#9650;</a></div>'
                . '<div style="display:grid;grid-template-columns:220px minmax(0,1fr);">'
                . '<div style="padding:14px;border-right:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#fff);">'
                . SquadService::renderGameIcon($g, 54, '../')
                . '</div>'
                . '<table class="mnc-sq-tbl"><tbody>'
                . '<tr><td style="width:210px;font-weight:700;">Sortierung</td><td>' . (int)$g['sorting'] . '</td></tr>'
                . '<tr><td style="font-weight:700;">Spielname</td><td>' . $e($g['name']) . '</td></tr>'
                . '<tr><td style="font-weight:700;">Beschreibung / Mouseover</td><td>' . $e((string)($g['description'] ?: $g['name'])) . '</td></tr>'
                . '<tr><td style="font-weight:700;">Ma&szlig;e</td><td>' . (int)$g['icon_width'] . ' &times; ' . (int)$g['icon_height'] . ' px</td></tr>'
                . '<tr><td style="font-weight:700;">Aktiv</td><td><span style="font-weight:700;color:' . ($act ? '#15803d' : '#dc2626') . ';">' . ($act ? 'Ja' : 'Nein') . '</span></td></tr>'
                . '<tr><td style="font-weight:700;">Verwendung</td><td>' . (int)($counts[$gid] ?? 0) . ' x</td></tr>'
                . '<tr><td style="font-weight:700;">Option</td><td><span class="mnc-sq-opt">'
                . '<a href="index.php?route=clan-squads&amp;tab=games&amp;edit_game=' . $gid . '">bearbeiten</a>'
                . '<span class="mnc-muted">|</span>'
                . '<form method="post" action="index.php?route=clan-squads" class="mnc-nav-inline-form" onsubmit="return confirm(\'Spiel wirklich l&ouml;schen?\');">'
                . $csrfField . '<input type="hidden" name="sq_action" value="delete_game"><input type="hidden" name="game_id" value="' . $gid . '">'
                . '<button type="submit">l&ouml;schen</button></form>'
                . '</span></td></tr>'
                . '</tbody></table></div></section>';
        }

        return $out;
    }

    /**
     * Tab 4 „Dienstgrade“: Getrennt in Liste ODER Formular (Neu/Bearbeiten).
     *
     * @param array<string, mixed> $roster
     */
    private static function renderRanksTab(Request $request, array $roster, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $subAction = $request->getString('action', '');
        $editId = $request->getInt('edit_rank', 0);

        if ($subAction === 'new' || $editId > 0) {
            $edit = $roster['ranks'][$editId] ?? null;
            $files = SquadService::listUploadedImages('ranks');
            $curIcon = (string)($edit['icon_file'] ?? '');
            $iconOpts = '<option value="">-- Clean-Room SVG-Abzeichen --</option>';
            foreach ($files as $fn) {
                $iconOpts .= '<option value="' . $e($fn) . '"' . ($fn === $curIcon ? ' selected' : '') . '>' . $e($fn) . '</option>';
            }
            if ($curIcon !== '' && !in_array($curIcon, $files, true)) {
                $iconOpts .= '<option value="' . $e($curIcon) . '" selected>' . $e($curIcon) . '</option>';
            }

            return '<section class="mnc-sq-panel">'
                . '<div class="mnc-sq-acphead"><strong>' . ($edit !== null ? 'Dienstgrad bearbeiten: ' . $e($edit['title']) : 'Neuen Dienstgrad anlegen') . '</strong>'
                . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=ranks">&larr; Zur&uuml;ck zur Dienstgrad-Liste</a>'
                . '</div><div style="padding:16px;">'
                . '<form method="post" action="index.php?route=clan-squads" enctype="multipart/form-data" class="mnc-form">'
                . $csrfField . '<input type="hidden" name="sq_action" value="save_rank">'
                . '<input type="hidden" name="rank_id" value="' . (int)($edit['id'] ?? 0) . '">'
                . '<div class="mnc-grid-2">'
                . '<label class="mnc-field"><span>Dienstgrad-Titel *</span><input type="text" name="title" required maxlength="80" placeholder="z. B. General" value="' . $e((string)($edit['title'] ?? '')) . '"></label>'
                . '<label class="mnc-field"><span>Alt-Text / Tooltip</span><input type="text" name="alt_text" maxlength="120" value="' . $e((string)($edit['alt_text'] ?? '')) . '"></label>'
                . '</div>'
                . '<div class="mnc-grid-2">'
                . '<label class="mnc-field"><span>Vorhandene Grafik w&auml;hlen</span><select name="icon_file">' . $iconOpts . '</select></label>'
                . '<label class="mnc-field"><span>Neue Dienstgrad-Grafik hochladen</span><input type="file" name="rank_icon_upload" accept=".gif,.png,.jpg,.jpeg,.webp"></label>'
                . '</div>'
                . '<div class="mnc-grid-3">'
                . '<label class="mnc-field"><span>Breite (px)</span><input type="number" name="icon_width" min="16" max="200" value="' . (int)($edit['icon_width'] ?? 40) . '"></label>'
                . '<label class="mnc-field"><span>H&ouml;he (px)</span><input type="number" name="icon_height" min="12" max="200" value="' . (int)($edit['icon_height'] ?? 24) . '"></label>'
                . '<label class="mnc-field"><span>Sortierung (Rang-Nr.)</span><input type="number" name="sorting" value="' . (int)($edit['sorting'] ?? (count($roster['ranks']) + 1)) . '"></label>'
                . '</div>'
                . '<label class="mnc-checkbox"><input type="checkbox" name="is_active" value="1"' . ($edit === null || !empty($edit['is_active']) ? ' checked' : '') . '><span>Dienstgrad aktiv</span></label>'
                . '<div style="display:flex;gap:8px;margin-top:8px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary">' . ($edit !== null ? 'Dienstgrad speichern' : 'Dienstgrad anlegen') . '</button>'
                . '<a class="mnc-btn" href="index.php?route=clan-squads&amp;tab=ranks">Abbrechen</a>'
                . '</div></form></div></section>';
        }

        // Standard: 1:1 Dienstgrad-Karten exakt wie im Original (Screenshot 14-00-56)
        $rankUsage = [];
        foreach ($roster['membersBySquad'] as $list) {
            foreach ($list as $m) {
                $rid = (int)($m['rank_id'] ?? 0);
                if ($rid > 0) {
                    $rankUsage[$rid] = ($rankUsage[$rid] ?? 0) + 1;
                }
            }
        }

        $out = '<div class="mnc-sq-bar-top" id="mnc-sq-ranks-top">'
            . '<span>Dienstgrade (' . count($roster['ranks']) . ')</span>'
            . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=ranks&amp;action=new">+ Neuen Dienstgrad anlegen</a>'
            . '</div>';

        if ($roster['ranks'] === []) {
            return $out . '<section class="mnc-sq-panel"><div class="mnc-sq-empty">Noch keine Dienstgrade angelegt.</div></section>';
        }

        $idx = 0;
        foreach ($roster['ranks'] as $rid => $rk) {
            $idx++;
            $act = !empty($rk['is_active']);
            $imgUrl = SquadService::findUploadedImage((string)($rk['icon_file'] ?? ''), ['ranks', ''], '../');
            $leftImg = $imgUrl !== ''
                ? '<img src="' . $e($imgUrl) . '" alt="' . $e($rk['title']) . '" style="max-height:30px;width:auto;display:block;border-radius:3px;">'
                : SquadService::renderRankInsignia($rk, '../');

            $out .= '<section class="mnc-sq-panel">'
                . '<div class="mnc-sq-acphead"><strong>' . $idx . '. Dienstgrad ' . $e($rk['title']) . '</strong>'
                . '<a href="#mnc-sq-ranks-top" style="color:var(--mnc-acp-top-sub,#bbf7d0);text-decoration:none;font-size:12px;" title="Nach oben">&#9650;</a></div>'
                . '<div style="display:grid;grid-template-columns:220px minmax(0,1fr);">'
                . '<div style="padding:14px;border-right:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#fff);">'
                . $leftImg
                . '</div>'
                . '<table class="mnc-sq-tbl"><tbody>'
                . '<tr><td style="width:210px;font-weight:700;">Sortierung</td><td>' . (int)$rk['sorting'] . '</td></tr>'
                . '<tr><td style="font-weight:700;">Titel/Dienstgrad</td><td>' . $e($rk['title']) . '</td></tr>'
                . '<tr><td style="font-weight:700;">Anzeige bei mouseover</td><td>' . $e((string)($rk['alt_text'] ?: $rk['title'])) . '</td></tr>'
                . '<tr><td style="font-weight:700;">Aktiv</td><td><span style="font-weight:700;color:' . ($act ? '#15803d' : '#dc2626') . ';">' . ($act ? 'Ja' : 'Nein') . '</span></td></tr>'
                . '<tr><td style="font-weight:700;">Verwendung</td><td>' . (int)($rankUsage[$rid] ?? 0) . ' x</td></tr>'
                . '<tr><td style="font-weight:700;">Option</td><td><span class="mnc-sq-opt">'
                . '<a href="index.php?route=clan-squads&amp;tab=ranks&amp;edit_rank=' . $rid . '">bearbeiten</a>'
                . '<span class="mnc-muted">|</span>'
                . '<form method="post" action="index.php?route=clan-squads" class="mnc-nav-inline-form" onsubmit="return confirm(\'Dienstgrad wirklich l&ouml;schen?\');">'
                . $csrfField . '<input type="hidden" name="sq_action" value="delete_rank"><input type="hidden" name="rank_id" value="' . $rid . '">'
                . '<button type="submit">l&ouml;schen</button></form>'
                . '</span></td></tr>'
                . '</tbody></table></div></section>';
        }

        return $out;
    }

    /** @param array<string, mixed> $roster */
    private static function renderMailTab(Request $request, array $roster, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $preTarget = trim($request->getString('target', 'all'));
        $opts = '<option value="all"' . ($preTarget === 'all' ? ' selected' : '') . '>Alle Clanmember (' . count($roster['uniqueUserIds']) . ' eindeutige Empf&auml;nger)</option>';
        foreach ($roster['squads'] as $sq) {
            $sid = (int)$sq['id'];
            $val = 'squad:' . $sid;
            $cnt = count($roster['membersBySquad'][$sid] ?? []);
            $opts .= '<option value="' . $val . '"' . ($preTarget === $val ? ' selected' : '') . '>Squad: ' . $e($sq['name']) . ' (' . $cnt . ' Member)</option>';
        }

        return '<section class="mnc-sq-panel">'
            . '<div class="mnc-sq-acphead"><strong>Squad-Rundmail versenden</strong>'
            . '<a class="mnc-sq-hbtn" href="index.php?route=clan-squads&amp;tab=squads">&larr; Zur&uuml;ck zu Squads verwalten</a></div>'
            . '<div style="padding:16px;">'
            . '<p class="mnc-muted" style="margin-top:0;">Senden Sie eine E-Mail an ein einzelnes Squad oder an alle eindeutigen Clanmember (doppelte Adressen werden automatisch zusammengefasst).</p>'
            . '<form method="post" action="index.php?route=clan-squads" class="mnc-form">'
            . $csrfField
            . '<input type="hidden" name="sq_action" value="send_squad_mail">'
            . '<input type="hidden" name="return_tab" value="mail">'
            . '<label class="mnc-field"><span>Empf&auml;ngergruppe *</span><select name="mail_target">' . $opts . '</select></label>'
            . '<label class="mnc-field"><span>Betreff *</span><input type="text" name="subject" required maxlength="180" placeholder="z. B. Clan-Besprechung am Sonntag"></label>'
            . '<label class="mnc-field"><span>Nachricht *</span><textarea name="body" rows="8" required placeholder="Hallo Clanmember, ..."></textarea></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="cc_self" value="1" checked><span>Kopie an meine eigene E-Mail-Adresse senden</span></label>'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">Rundmail jetzt versenden</button>'
            . '</form></div></section>';
    }

    /** @param array<string, mixed> $cfg */
    private static function renderConfigTab(array $cfg, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $roleOpts = '';
        foreach (SquadService::ROLE_LABELS as $rk => $rl) {
            $sel = $rk === (string)$cfg['min_role'] ? ' selected' : '';
            $roleOpts .= '<option value="' . $rk . '"' . $sel . '>' . $e($rl) . '</option>';
        }

        $rootFs = defined('MNC_ROOT') ? rtrim((string)MNC_ROOT, '/\\') : '';
        $gamesDirFs = $rootFs !== '' ? ($rootFs . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string)$cfg['games_path'])) : '';
        $ranksDirFs = $rootFs !== '' ? ($rootFs . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string)$cfg['ranks_path'])) : '';
        $gWritable = $gamesDirFs !== '' && (is_dir($gamesDirFs) ? is_writable($gamesDirFs) : is_writable(dirname($gamesDirFs)));
        $rWritable = $ranksDirFs !== '' && (is_dir($ranksDirFs) ? is_writable($ranksDirFs) : is_writable(dirname($ranksDirFs)));

        $gStatus = $gWritable
            ? '<div style="color:#15803d;font-weight:700;font-size:11.5px;margin-top:2px;">Das gew&auml;hlte Verzeichnis hat die gew&uuml;nschten Rechte</div>'
            : '<div style="color:#b45309;font-weight:700;font-size:11.5px;margin-top:2px;">Verzeichnis wird beim ersten Upload automatisch angelegt</div>';
        $rStatus = $rWritable
            ? '<div style="color:#15803d;font-weight:700;font-size:11.5px;margin-top:2px;">Das gew&auml;hlte Verzeichnis hat die gew&uuml;nschten Rechte</div>'
            : '<div style="color:#b45309;font-weight:700;font-size:11.5px;margin-top:2px;">Verzeichnis wird beim ersten Upload automatisch angelegt</div>';

        $yesNo = static function (string $name, bool $val): string {
            return '<div style="display:flex;align-items:center;gap:18px;">'
                . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-weight:600;"><input type="radio" name="' . $name . '" value="1"' . ($val ? ' checked' : '') . '> Ja</label>'
                . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-weight:600;"><input type="radio" name="' . $name . '" value="0"' . (!$val ? ' checked' : '') . '> Nein</label>'
                . '</div>';
        };

        $row = static fn(string $title, string $desc, string $control): string =>
            '<tr><td style="width:48%;padding:10px 14px;background:var(--mnc-surface,#fff);">'
            . '<div style="font-weight:700;font-size:12.5px;">' . $title . '</div>'
            . '<div class="mnc-muted" style="font-size:11.5px;">' . $desc . '</div>'
            . '</td><td style="padding:10px 14px;background:var(--mnc-surface-alt,#f8fafc);">' . $control . '</td></tr>';

        return '<section class="mnc-sq-panel">'
            . '<div class="mnc-sq-acphead"><strong>Memberliste &ndash; Konfiguration</strong></div>'
            . '<form method="post" action="index.php?route=clan-squads" style="margin:0;">'
            . $csrfField
            . '<input type="hidden" name="sq_action" value="save_config">'
            . '<input type="hidden" name="return_tab" value="config">'
            . '<table class="mnc-sq-tbl"><tbody>'
            . $row('Memberliste', 'Soll die Memberliste aktiviert werden?', $yesNo('enabled', !empty($cfg['enabled'])))
            . $row('Gameauswahl', 'D&uuml;rfen die User im Profil die Games ausw&auml;hlen?', $yesNo('allow_profile_edit', !empty($cfg['allow_profile_edit'])))
            . $row('Registrierung', 'D&uuml;rfen die User beim Registrieren die Games ausw&auml;hlen?', $yesNo('ask_on_register', !empty($cfg['ask_on_register'])))
            . $row('Klappbar', 'Soll die Memberliste klappbar sein?', $yesNo('collapsible_enabled', !empty($cfg['collapsible_enabled'])))
            . $row('Legende', 'Soll die Legende angezeigt werden?', $yesNo('show_legend', !empty($cfg['show_legend'])))
            . $row('Dienstgrad', 'Soll der Dienstgrad in der Memberliste und im Profil angezeigt werden?', $yesNo('show_ranks', !empty($cfg['show_ranks'])))
            . $row('Statistik', 'Soll die Statistik angezeigt werden?', $yesNo('show_stats', !empty($cfg['show_stats'])))
            . $row('Clantag', 'Bitte hier euren Clantag eintragen.', '<input type="text" name="clan_tag" maxlength="60" placeholder="z. B. mNG |" value="' . $e((string)$cfg['clan_tag']) . '" style="width:100%;">')
            . $row('Ordner f&uuml;r die Grafiken von den Games', 'Bitte hier den Pfad zum Ordner f&uuml;r die Grafiken angeben.' . $gStatus, '<input type="text" name="games_path" value="' . $e((string)$cfg['games_path']) . '" style="width:100%;">')
            . $row('Abmessungen der Grafik', 'Maximale Gr&ouml;&szlig;e von Grafiken der Games in Pixeln. Breite &times; H&ouml;he', '<div style="display:flex;align-items:center;gap:8px;"><input type="number" name="icon_width" min="16" max="200" value="' . (int)$cfg['icon_width'] . '" style="width:76px;"> <span>&times;</span> <input type="number" name="icon_height" min="16" max="200" value="' . (int)$cfg['icon_height'] . '" style="width:76px;"></div>')
            . $row('Ordner f&uuml;r die Grafiken von den Dienstgraden', 'Bitte hier den Pfad zum Ordner f&uuml;r die Grafiken angeben.' . $rStatus, '<input type="text" name="ranks_path" value="' . $e((string)$cfg['ranks_path']) . '" style="width:100%;">')
            . $row('Ben&ouml;tigter Userstatus um die Memberliste einzusehen.', 'Ben&ouml;tigter Userstatus um die Memberliste einzusehen.', '<select name="min_role" style="width:100%;">' . $roleOpts . '</select>')
            . '</tbody></table>'
            . '<div style="background:linear-gradient(180deg,var(--mnc-acp-head-top,#0f3d23),var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#14532d));padding:10px 16px;text-align:center;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">speichern</button>'
            . '</div>'
            . '</form></section>';
    }
}
