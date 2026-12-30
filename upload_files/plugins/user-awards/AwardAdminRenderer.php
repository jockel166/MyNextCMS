<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\UserAwards;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Icons;

/**
 * Vollständige 4-Tab-ACP-Verwaltung für AddOn #11 „User Awards 2.0“ (100 % Clean-Room, 0 Kürzungen):
 *  - Tab 1: Alle Awards (inkl. Statistik aktiv/gesperrt, Metadaten, Edit-Historie, ausgezeichnete User & Forum-Award-Auswahl)
 *  - Tab 2: Award erstellen / bearbeiten (Aktiv, Titel, Sortnr., Beschreibung, Link, Bild-Upload mit Dimensions-/KB-Prüfung & 3D-Icon-Fallback)
 *  - Tab 3: User hinzufügen / entfernen pro Award + Einzel-User-Übersicht (Aktivierte/Deaktivierte) + Forum-Award für User wählen
 *  - Tab 4: Konfiguration (alle 7 Original-Optionen 1:1)
 */
final class AwardAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        AwardService::ensureSchema($db);
        $cfg = AwardService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $actor = $app->auth()->user();
        $actorId = (int)($actor['id'] ?? 0);
        $actorName = (string)($actor['username'] ?? 'Admin');

        $allowedTabs = ['list', 'edit', 'assign', 'user_awards', 'forum', 'config'];
        $tab = strtolower(trim($request->getString('tab', 'list')));
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'list';
        }

        $tAwards = $db->table(AwardService::TABLE_AWARDS);
        $tGrants = $db->table(AwardService::TABLE_GRANTS);
        $tForum  = $db->table(AwardService::TABLE_FORUM);
        $tUsers  = $db->table('users');

        // =====================================================================
        // POST-AKTIONEN (CSRF-geschützt + PRG-Redirect)
        // =====================================================================
        if ($request->isPost()) {
            if (!Security::verifyCsrf((string)$request->post(Security::CSRF_FIELD, ''))) {
                Session::flash('error', 'Ungültiges Sicherheitstoken (CSRF).');
                return Response::redirect('index.php?route=user-awards&tab=' . rawurlencode($tab));
            }
            $act = $request->postString('aw_action');

            // 1) Award anlegen oder bearbeiten (abwärtskompatibel zu create_award in Test #51!)
            if ($act === 'create_award' || $act === 'save_award') {
                $aid = max(0, $request->postInt('award_id', 0));
                $title = mb_substr(trim($request->postString('title')), 0, 120);
                $desc = mb_substr(trim($request->postString('description')), 0, 500);
                $link = AwardService::sanitizeUrl($request->postString('link_url'));
                $isActive = $request->postInt('is_active', 1) === 1 ? 1 : 0;
                $sorting = max(0, $request->postInt('sorting', 0));
                $icon = in_array($request->postString('icon_name'), ['shield', 'award', 'star', 'check', 'users', 'globe', 'layers', 'palette'], true)
                    ? $request->postString('icon_name')
                    : 'shield';
                $color = AwardService::sanitizeHex($request->postString('badge_color', '10b981'));
                $removeImg = $request->postInt('remove_image', 0) === 1;

                if ($title === '') {
                    Session::flash('error', 'Bitte einen Titel für den Award angeben.');
                    return Response::redirect('index.php?route=user-awards&tab=edit' . ($aid > 0 ? '&id=' . $aid : ''));
                }

                $existing = $aid > 0 ? $db->fetchOne("SELECT * FROM {$tAwards} WHERE id = ?", [$aid]) : null;
                $imgFile = (string)($existing['image_file'] ?? '');
                $imgOrig = (string)($existing['image_orig_name'] ?? '');
                $imgW = (int)($existing['image_width'] ?? 0);
                $imgH = (int)($existing['image_height'] ?? 0);
                $imgSize = (int)($existing['image_size'] ?? 0);

                if ($removeImg) {
                    if ($imgFile !== '') {
                        @unlink(AwardService::rootDir() . (string)$cfg['upload_path'] . basename($imgFile));
                    }
                    $imgFile = '';
                    $imgOrig = '';
                    $imgW = 0;
                    $imgH = 0;
                    $imgSize = 0;
                }

                if (isset($_FILES['award_image']) && is_array($_FILES['award_image'])
                    && (int)($_FILES['award_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
                ) {
                    $up = AwardService::handleImageUpload($_FILES['award_image'], $cfg);
                    if (!$up['ok']) {
                        Session::flash('error', $up['error']);
                        return Response::redirect('index.php?route=user-awards&tab=edit' . ($aid > 0 ? '&id=' . $aid : ''));
                    }
                    if ($imgFile !== '' && $imgFile !== $up['file']) {
                        @unlink(AwardService::rootDir() . (string)$cfg['upload_path'] . basename($imgFile));
                    }
                    $imgFile = $up['file'];
                    $imgOrig = $up['orig_name'];
                    $imgW = $up['width'];
                    $imgH = $up['height'];
                    $imgSize = $up['size'];
                }

                if ($existing !== null) {
                    $db->execute(
                        "UPDATE {$tAwards} SET title = ?, description = ?, icon_name = ?, badge_color = ?, is_active = ?, sorting = ?, image_file = ?, image_orig_name = ?, image_width = ?, image_height = ?, image_size = ?, link_url = ?, updated_by = ?, updated_by_name = ?, updated_at = ?, edit_count = edit_count + 1 WHERE id = ?",
                        [$title, $desc, $icon, $color, $isActive, $sorting, $imgFile, $imgOrig, $imgW, $imgH, $imgSize, $link, $actorId, $actorName, time(), $aid]
                    );
                    Session::flash('success', 'Award „' . $title . '“ wurde aktualisiert.');
                } else {
                    if ($sorting === 0) {
                        $sorting = (int)($db->fetchValue("SELECT COALESCE(MAX(sorting), 0) FROM {$tAwards}") ?? 0) + 1;
                    }
                    $db->execute(
                        "INSERT INTO {$tAwards} (title, description, icon_name, badge_color, is_active, sorting, image_file, image_orig_name, image_width, image_height, image_size, link_url, created_by, created_by_name, updated_by, updated_by_name, updated_at, edit_count, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, '', 0, 0, ?)",
                        [$title, $desc, $icon, $color, $isActive, $sorting, $imgFile, $imgOrig, $imgW, $imgH, $imgSize, $link, $actorId, $actorName, time()]
                    );
                    Session::flash('success', 'Auszeichnung „' . $title . '“ wurde angelegt.');
                }
                return Response::redirect('index.php?route=user-awards&tab=list');
            }

            // 2) Award sperren / freigeben
            if ($act === 'toggle_award') {
                $aid = max(0, $request->postInt('award_id', 0));
                $newAct = $request->postInt('new_active', 1) === 1 ? 1 : 0;
                if ($aid > 0) {
                    $db->execute("UPDATE {$tAwards} SET is_active = ? WHERE id = ?", [$newAct, $aid]);
                    Session::flash('success', 'Award #' . $aid . ' wurde ' . ($newAct === 1 ? 'aktiviert.' : 'gesperrt.'));
                }
                return Response::redirect('index.php?route=user-awards&tab=list');
            }

            // 3) Award löschen
            if ($act === 'delete_award') {
                $aid = max(0, $request->postInt('award_id', 0));
                if ($aid > 0) {
                    $row = $db->fetchOne("SELECT image_file FROM {$tAwards} WHERE id = ?", [$aid]);
                    if ($row !== null && !empty($row['image_file'])) {
                        @unlink(AwardService::rootDir() . (string)$cfg['upload_path'] . basename((string)$row['image_file']));
                    }
                    $db->execute("DELETE FROM {$tForum} WHERE award_id = ?", [$aid]);
                    $db->execute("DELETE FROM {$tGrants} WHERE award_id = ?", [$aid]);
                    $db->execute("DELETE FROM {$tAwards} WHERE id = ?", [$aid]);
                    Session::flash('success', 'Auszeichnung #' . $aid . ' wurde entfernt.');
                }
                return Response::redirect('index.php?route=user-awards&tab=list');
            }

            // 4) Einzeln verleihen (abwärtskompatibel zu Test #51!) oder mehrere User hinzufügen
            if ($act === 'grant' || $act === 'assign_users') {
                $aid = max(0, $request->postInt('award_id', 0));
                $reason = mb_substr(trim($request->postString('reason')), 0, 255);
                $uids = [];
                $single = $request->postInt('user_id', 0);
                if ($single > 0) {
                    $uids[] = $single;
                }
                $multi = $request->post('user_ids', []);
                if (is_array($multi)) {
                    foreach ($multi as $m) {
                        $iv = (int)$m;
                        if ($iv > 0 && !in_array($iv, $uids, true)) {
                            $uids[] = $iv;
                        }
                    }
                }
                $added = 0;
                if ($aid > 0) {
                    foreach ($uids as $uid) {
                        if (AwardService::grantAward($db, $aid, $uid, $reason, $actorId)) {
                            $added++;
                        }
                    }
                }
                if ($added > 0) {
                    Session::flash('success', $added === 1 ? 'Auszeichnung wurde an das Mitglied verliehen.' : ($added . ' Mitglieder wurden ausgezeichnet.'));
                }
                $back = ($act === 'assign_users' && $aid > 0) ? ('index.php?route=user-awards&tab=assign&id=' . $aid) : 'index.php?route=user-awards&tab=list';
                return Response::redirect($back);
            }

            // 5) Verleihung widerrufen (per Grant-ID oder per award_id + user_id)
            if ($act === 'revoke' || $act === 'remove_user') {
                $gid = max(0, $request->postInt('id', 0));
                $aid = max(0, $request->postInt('award_id', 0));
                $uid = max(0, $request->postInt('user_id', 0));
                if ($gid > 0) {
                    $g = $db->fetchOne("SELECT award_id, user_id FROM {$tGrants} WHERE id = ?", [$gid]);
                    if ($g !== null) {
                        AwardService::revokeUserAward($db, (int)$g['award_id'], (int)$g['user_id']);
                        Session::flash('success', 'Verleihung wurde widerrufen.');
                    }
                } elseif ($aid > 0 && $uid > 0) {
                    AwardService::revokeUserAward($db, $aid, $uid);
                    Session::flash('success', 'Award wurde vom Mitglied entfernt.');
                }
                $ret = $request->postString('return_tab', $aid > 0 ? 'assign' : 'list');
                if ($ret === 'assign' && $aid > 0) {
                    return Response::redirect('index.php?route=user-awards&tab=assign&id=' . $aid);
                }
                if ($ret === 'user_awards' && $uid > 0) {
                    return Response::redirect('index.php?route=user-awards&tab=user_awards&uid=' . $uid);
                }
                return Response::redirect('index.php?route=user-awards&tab=list');
            }

            // 6) Forum-Award für einen Benutzer setzen
            if ($act === 'set_forum_award') {
                $uid = max(0, $request->postInt('user_id', 0));
                $aid = max(0, $request->postInt('award_id', 0));
                if ($uid > 0) {
                    if (AwardService::setUserForumAward($db, $uid, $aid)) {
                        Session::flash('success', $aid > 0 ? 'Forum-Award für das Mitglied wurde gespeichert.' : 'Forum-Award wurde für dieses Mitglied deaktiviert.');
                    } else {
                        Session::flash('error', 'Der gewählte Award ist diesem Mitglied nicht zugeordnet oder inaktiv.');
                    }
                }
                return Response::redirect('index.php?route=user-awards&tab=forum&uid=' . $uid);
            }

            // 7) Konfiguration speichern (alle 7 Original-Optionen)
            if ($act === 'save_config') {
                $newCfg = [
                    'enabled'        => $request->postInt('enabled', 1) === 1 ? 1 : 0,
                    'forum_enabled'  => $request->postInt('forum_enabled', 1) === 1 ? 1 : 0,
                    'upload_path'    => trim($request->postString('upload_path', 'uploads/awards/')),
                    'max_width'      => max(24, min(800, $request->postInt('max_width', 140))),
                    'max_height'     => max(24, min(800, $request->postInt('max_height', 100))),
                    'max_size_kb'    => max(10, min(5120, $request->postInt('max_size_kb', 100))),
                    'per_page_front' => max(1, min(100, $request->postInt('per_page_front', 20))),
                    'per_page_acp'   => max(1, min(100, $request->postInt('per_page_acp', 20))),
                ];
                AwardService::saveConfig($db, $app->config(), $newCfg);
                Session::flash('success', 'User-Awards-Konfiguration wurde gespeichert.');
                return Response::redirect('index.php?route=user-awards&tab=config');
            }
        }

        // =====================================================================
        // BASIS-DATEN & KOPFLEISTE
        // =====================================================================
        $allAwards = AwardService::allAwards($db, false);
        $cntTotal = count($allAwards);
        $cntActive = count(array_filter($allAwards, static fn(array $a): bool => !empty($a['is_active'])));
        $cntLocked = $cntTotal - $cntActive;
        $awardedUsers = AwardService::usersWithAwards($db, false);
        $userCntMap = AwardService::countMapByUser($db);

        $csrf = AwardService::csrfInput();
        $icoEdit = Icons::svg('edit', 16, 'mnc-ico', 'Bearbeiten');
        $icoUsers = Icons::svg('users', 16, 'mnc-ico', 'User hinzufügen / entfernen');
        $icoOk = Icons::svg('check-circle', 16, 'mnc-ico', 'Aktiv – klicken zum Sperren');
        $icoNo = Icons::svg('x', 16, 'mnc-ico', 'Gesperrt – klicken zum Aktivieren');
        $icoDel = Icons::svg('delete-circle', 16, 'mnc-ico', 'Löschen');

        // Forum-Award-Dropdown für schnellen Zugriff
        $selForumUid = max(0, $request->getInt('uid', 0));
        $forumDropOpts = '<option value="">-- Auswahl (' . count($awardedUsers) . ' Mitglieder) --</option>';
        foreach ($awardedUsers as $au) {
            $uId = (int)$au['id'];
            $roleHint = !empty($au['is_main_admin']) ? ' (Admin)' : ((string)$au['role_slug'] === 'member' ? ' (Member)' : '');
            $forumDropOpts .= '<option value="' . $uId . '"' . ($uId === $selForumUid ? ' selected' : '') . '>'
                . $e((string)$au['username']) . $roleHint . ' (' . (int)$au['award_cnt'] . ')</option>';
        }

        $topBar = '<div class="mnc-card" style="margin-bottom:14px;">'
            . '<div class="mnc-card-head"><span>User Awards 2.0 &ndash; Alle Awards (' . $cntTotal . ' &ndash; ' . $cntActive . ' aktiv / ' . $cntLocked . ' gesperrt)</span>'
            . '<div style="display:flex;gap:6px;flex-wrap:wrap;">'
            . '<a class="mnc-btn mnc-btn-sm" href="../index.php?route=awards" target="_blank">' . Icons::svg('eye', 14) . ' Frontend-Übersicht</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=user-awards&amp;tab=edit">' . Icons::svg('plus', 14) . ' Neuen Award erstellen</a>'
            . '</div></div>'
            . '<div class="mnc-aw-acp-bar">'
            . '<div class="mnc-aw-acp-tabs">'
            . '<a class="mnc-aw-acp-tab' . ($tab === 'list' ? ' is-active' : '') . '" href="index.php?route=user-awards&amp;tab=list">Alle Awards (' . $cntTotal . ')</a>'
            . '<a class="mnc-aw-acp-tab' . ($tab === 'edit' ? ' is-active' : '') . '" href="index.php?route=user-awards&amp;tab=edit">Award erstellen / bearbeiten</a>'
            . '<a class="mnc-aw-acp-tab' . (in_array($tab, ['assign', 'user_awards', 'forum'], true) ? ' is-active' : '') . '" href="index.php?route=user-awards&amp;tab=assign' . ($allAwards !== [] ? ('&amp;id=' . (int)$allAwards[0]['id']) : '') . '">User zuweisen</a>'
            . '<a class="mnc-aw-acp-tab' . ($tab === 'config' ? ' is-active' : '') . '" href="index.php?route=user-awards&amp;tab=config">Konfiguration (7)</a>'
            . '</div>'
            . '<form method="get" action="index.php" style="display:flex;align-items:center;gap:6px;margin:0;">'
            . '<input type="hidden" name="route" value="user-awards"><input type="hidden" name="tab" value="forum">'
            . '<label style="font-size:0.8rem;font-weight:700;white-space:nowrap;">Forum-Award für User wählen:</label>'
            . '<select name="uid" onchange="if(this.value)this.form.submit();" style="padding:4px 8px;font-size:0.8rem;">' . $forumDropOpts . '</select>'
            . '</form>'
            . '</div></div>';

        $body = '';

        // ---------------------------------------------------------------------
        // TAB 1: ALLE AWARDS (1:1 DETAIL-ÜBERSICHT MIT PAGINIERUNG)
        // ---------------------------------------------------------------------
        if ($tab === 'list') {
            $perPage = (int)$cfg['per_page_acp'];
            $page = max(1, $request->getInt('page', 1));
            $totalPages = max(1, (int)ceil($cntTotal / $perPage));
            if ($page > $totalPages) {
                $page = $totalPages;
            }
            $slice = array_slice($allAwards, ($page - 1) * $perPage, $perPage);

            // Alle Verleihungen pro Award in einem Bulk-Query laden
            $grantsByAward = [];
            $allGr = $db->fetchAll(
                "SELECT ua.award_id, ua.user_id, u.username, u.role_slug, u.is_main_admin
                 FROM {$tGrants} ua
                 INNER JOIN {$tUsers} u ON u.id = ua.user_id AND u.status = 1
                 ORDER BY u.username ASC"
            );
            foreach ($allGr as $g) {
                $grantsByAward[(int)$g['award_id']][] = $g;
            }

            $rowsHtml = '';
            foreach ($slice as $a) {
                $aid = (int)$a['id'];
                $isAct = !empty($a['is_active']);
                $gfx = AwardService::renderAwardGraphic($a, $cfg, '../', false);
                $linkStr = (string)($a['link_url'] ?? '') !== ''
                    ? '<a href="' . $e((string)$a['link_url']) . '" target="_blank" rel="noopener">' . $e((string)$a['link_url']) . '</a>'
                    : '<span class="mnc-muted">Keine Angabe</span>';
                $dimStr = (string)($a['image_file'] ?? '') !== ''
                    ? ((int)$a['image_width'] . ' &times; ' . (int)$a['image_height'] . ' px (' . AwardService::formatSizeKb((int)$a['image_size']) . ') &middot; ' . $e((string)($a['image_orig_name'] ?: $a['image_file'])))
                    : '<span class="mnc-muted">3D-SVG-Icon-Fallback (' . $e((string)$a['icon_name']) . ')</span>';
                $creator = (string)($a['created_by_name'] ?? '') !== '' ? $e((string)$a['created_by_name']) : 'System';
                $createdDate = !empty($a['created_at']) ? date('d.m.Y', (int)$a['created_at']) : '–';
                $editLine = (int)($a['edit_count'] ?? 0) > 0
                    ? '<div class="mnc-muted" style="font-size:0.75rem;">Bearbeitet: Dieser Award wurde ' . (int)$a['edit_count'] . '&times; bearbeitet, zuletzt von <strong>' . $e((string)($a['updated_by_name'] ?: 'Admin')) . '</strong> am ' . date('d.m.Y H:i:s', (int)$a['updated_at']) . '</div>'
                    : '';

                $uList = [];
                foreach ($grantsByAward[$aid] ?? [] as $ug) {
                    $uid = (int)$ug['user_id'];
                    $uCnt = (int)($userCntMap[$uid] ?? 1);
                    $uStyled = $sc->renderUsername((string)$ug['username'], (string)$ug['role_slug'], 'body', 'index.php?route=user-awards&tab=user_awards&uid=' . $uid, !empty($ug['is_main_admin']));
                    $uList[] = $uStyled . ' <a href="index.php?route=user-awards&amp;tab=user_awards&amp;uid=' . $uid . '" class="mnc-muted" style="font-size:0.76rem;text-decoration:none;" title="Alle Awards dieses Users ansehen">(' . $uCnt . ')</a>';
                }
                $uListHtml = $uList !== [] ? implode(', ', $uList) : '<span class="mnc-muted">Noch keine Benutzer ausgezeichnet</span>';

                $rowsHtml .= '<tr' . (!$isAct ? ' style="opacity:0.65;"' : '') . '>'
                    . '<td style="width:158px;text-align:center;">' . $gfx . '</td>'
                    . '<td>'
                    . '<div style="font-size:0.94rem;"><strong>' . $e((string)$a['title']) . '</strong> <span class="mnc-muted" style="font-size:0.78rem;">(Sortnr.: ' . (int)$a['sorting'] . ' &middot; Gesperrt: ' . ($isAct ? 'Nein' : '<strong style="color:#dc2626;">Ja</strong>') . ')</span></div>'
                    . '<div style="margin:3px 0;font-size:0.84rem;">' . $e((string)$a['description']) . '</div>'
                    . '<div style="font-size:0.77rem;"><strong>Link:</strong> ' . $linkStr . '</div>'
                    . '<div style="font-size:0.77rem;"><strong>Abmessungen:</strong> ' . $dimStr . '</div>'
                    . '<div style="font-size:0.77rem;"><strong>Ersteller:</strong> ' . $creator . ' &middot; <strong>Erstellt am:</strong> ' . $createdDate . '</div>'
                    . $editLine
                    . '<div style="font-size:0.8rem;margin-top:4px;"><strong>Ausgezeichnete User:</strong> ' . $uListHtml . '</div>'
                    . '</td>'
                    . '<td style="width:140px;text-align:center;white-space:nowrap;">'
                    . '<span class="mnc-ico-free-grp">'
                    . '<a href="index.php?route=user-awards&amp;tab=edit&amp;id=' . $aid . '" class="mnc-ico-free-btn" title="Bearbeiten">' . $icoEdit . '</a>'
                    . '<a href="index.php?route=user-awards&amp;tab=assign&amp;id=' . $aid . '" class="mnc-ico-free-btn" title="User hinzufügen / entfernen">' . $icoUsers . '</a>'
                    . '<form method="post" action="index.php?route=user-awards&amp;tab=list" style="display:inline;margin:0;">' . $csrf
                    . '<input type="hidden" name="aw_action" value="toggle_award"><input type="hidden" name="award_id" value="' . $aid . '"><input type="hidden" name="new_active" value="' . ($isAct ? 0 : 1) . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" title="' . ($isAct ? 'Aktiv – klicken zum Sperren' : 'Gesperrt – klicken zum Aktivieren') . '">' . ($isAct ? $icoOk : $icoNo) . '</button></form>'
                    . '<form method="post" action="index.php?route=user-awards&amp;tab=list" style="display:inline;margin:0;">' . $csrf
                    . '<input type="hidden" name="aw_action" value="delete_award"><input type="hidden" name="award_id" value="' . $aid . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Award #' . $aid . ' inkl. aller Verleihungen wirklich löschen?\');" title="Löschen">' . $icoDel . '</button></form>'
                    . '</span></td></tr>';
            }

            if ($rowsHtml === '') {
                $rowsHtml = '<tr><td colspan="3" class="mnc-muted" style="text-align:center;padding:18px;">Noch keine Awards angelegt. Klicke oben auf <strong>Neuen Award erstellen</strong>.</td></tr>';
            }

            $pager = '';
            if ($totalPages > 1) {
                $pl = [];
                for ($i = 1; $i <= $totalPages; $i++) {
                    $pl[] = $i === $page ? ('<strong>(' . $i . ')</strong>') : ('<a href="index.php?route=user-awards&amp;tab=list&amp;page=' . $i . '">' . $i . '</a>');
                }
                $pager = '<div style="padding:8px 12px;font-size:0.82rem;border-top:1px solid var(--mnc-border);">Seiten (' . $totalPages . '): ' . implode(' ', $pl) . '</div>';
            }

            $body = '<div class="mnc-card">'
                . '<div class="mnc-card-head"><span>Installierte Awards (' . $cntTotal . ')</span></div>'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="text-align:center;">Grafik</th><th>Titel, Beschreibung &amp; Ausgezeichnete User</th><th style="text-align:center;">Optionen</th></tr></thead><tbody>'
                . $rowsHtml . '</tbody></table></div>' . $pager . '</div>';
        }

        // ---------------------------------------------------------------------
        // TAB 2: AWARD ERSTELLEN / BEARBEITEN
        // ---------------------------------------------------------------------
        elseif ($tab === 'edit') {
            $editId = max(0, $request->getInt('id', 0));
            $row = $editId > 0 ? $db->fetchOne("SELECT * FROM {$tAwards} WHERE id = ?", [$editId]) : null;
            $nextSort = (int)($db->fetchValue("SELECT COALESCE(MAX(sorting), 0) FROM {$tAwards}") ?? 0) + 1;
            $a = $row ?? [
                'id' => 0, 'title' => '', 'description' => '', 'icon_name' => 'shield', 'badge_color' => '10b981',
                'is_active' => 1, 'sorting' => $nextSort, 'image_file' => '', 'image_orig_name' => '',
                'image_width' => 0, 'image_height' => 0, 'image_size' => 0, 'link_url' => '',
            ];
            $curImgHtml = (string)$a['image_file'] !== ''
                ? '<div style="margin-bottom:8px;display:flex;align-items:center;gap:12px;">'
                    . AwardService::renderAwardGraphic($a, $cfg, '../', false)
                    . '<div style="font-size:0.78rem;"><strong>' . $e((string)($a['image_orig_name'] ?: $a['image_file'])) . '</strong><br>'
                    . (int)$a['image_width'] . ' &times; ' . (int)$a['image_height'] . ' px (' . AwardService::formatSizeKb((int)$a['image_size']) . ')<br>'
                    . '<label style="color:#dc2626;cursor:pointer;"><input type="checkbox" name="remove_image" value="1"> Aktuelles Bild entfernen</label></div></div>'
                : '';

            $iconOpts = '';
            foreach (['shield' => 'Schild / Trophäe', 'award' => 'Medaille / Award', 'star' => 'Stern', 'check' => 'Auszeichnung', 'users' => 'Teamplayer', 'globe' => 'Community'] as $ik => $il) {
                $iconOpts .= '<option value="' . $ik . '"' . ((string)$a['icon_name'] === $ik ? ' selected' : '') . '>' . $e($il) . '</option>';
            }

            $body = '<div class="mnc-card">'
                . '<div class="mnc-card-head"><span>' . ((int)$a['id'] > 0 ? 'Award #' . (int)$a['id'] . ' bearbeiten' : 'Neuen Award erstellen') . '</span>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=user-awards&amp;tab=list">&laquo; Zurück zur Übersicht</a></div>'
                . '<form method="post" action="index.php?route=user-awards&amp;tab=edit" enctype="multipart/form-data">'
                . $csrf . '<input type="hidden" name="aw_action" value="save_award"><input type="hidden" name="award_id" value="' . (int)$a['id'] . '">'
                . '<table class="mnc-table"><tbody>'
                . '<tr><td style="width:36%;"><strong>Aktiv</strong><div class="mnc-muted" style="font-size:0.76rem;">Soll dieser Award im Frontend aktiv sein?</div></td>'
                . '<td><label style="margin-right:14px;"><input type="radio" name="is_active" value="1"' . (!empty($a['is_active']) ? ' checked' : '') . '> Ja</label>'
                . '<label><input type="radio" name="is_active" value="0"' . (empty($a['is_active']) ? ' checked' : '') . '> Nein</label></td></tr>'
                . '<tr><td><strong>Titel *</strong><div class="mnc-muted" style="font-size:0.76rem;">Wird in der Übersicht, Legende &amp; als Tooltip angezeigt.</div></td>'
                . '<td><input type="text" name="title" value="' . $e((string)$a['title']) . '" required maxlength="120" style="width:100%;max-width:420px;"></td></tr>'
                . '<tr><td><strong>Sortierungsnummer *</strong></td>'
                . '<td><input type="number" name="sorting" value="' . (int)$a['sorting'] . '" min="0" style="width:90px;"></td></tr>'
                . '<tr><td><strong>Beschreibung *</strong><div class="mnc-muted" style="font-size:0.76rem;">Begründung / Bedeutung dieses Awards (Tooltip &amp; Legende).</div></td>'
                . '<td><textarea name="description" rows="3" maxlength="500" style="width:100%;max-width:480px;">' . $e((string)$a['description']) . '</textarea></td></tr>'
                . '<tr><td><strong>Optionaler Link</strong><div class="mnc-muted" style="font-size:0.76rem;">Bitte mit <code>https://</code> angeben.</div></td>'
                . '<td><input type="url" name="link_url" value="' . $e((string)$a['link_url']) . '" placeholder="https://..." maxlength="255" style="width:100%;max-width:420px;"></td></tr>'
                . '<tr><td><strong>Award-Grafik (max. ' . (int)$cfg['max_width'] . ' &times; ' . (int)$cfg['max_height'] . ' px)</strong><div class="mnc-muted" style="font-size:0.76rem;">Max. Dateigröße: ' . (int)$cfg['max_size_kb'] . ' KB &middot; Erlaubt: JPG, PNG, GIF, WebP.</div></td>'
                . '<td>' . $curImgHtml . '<input type="file" name="award_image" accept="image/jpeg,image/png,image/gif,image/webp"></td></tr>'
                . '<tr><td><strong>3D-Icon &amp; Farbe (Fallback ohne Bild)</strong><div class="mnc-muted" style="font-size:0.76rem;">Wird angezeigt, wenn keine eigene Bilddatei hinterlegt ist.</div></td>'
                . '<td><select name="icon_name">' . $iconOpts . '</select> &nbsp; Farbe (Hex): <input type="text" name="badge_color" value="' . $e((string)$a['badge_color']) . '" maxlength="7" style="width:90px;"></td></tr>'
                . '</tbody></table>'
                . '<div style="padding:12px;display:flex;gap:8px;"><button type="submit" class="mnc-btn mnc-btn-primary">Award speichern</button>'
                . '<a class="mnc-btn" href="index.php?route=user-awards&amp;tab=list">Abbrechen</a></div></form></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 3A: USER HINZUFÜGEN / ENTFERNEN FÜR EINEN AWARD
        // ---------------------------------------------------------------------
        elseif ($tab === 'assign') {
            $aid = max(0, $request->getInt('id', (int)($allAwards[0]['id'] ?? 0)));
            $award = $aid > 0 ? $db->fetchOne("SELECT * FROM {$tAwards} WHERE id = ?", [$aid]) : null;
            if ($award === null) {
                $body = '<div class="mnc-card"><div style="padding:16px;" class="mnc-muted">Bitte zuerst einen Award anlegen.</div></div>';
            } else {
                $awSel = '';
                foreach ($allAwards as $opt) {
                    $awSel .= '<option value="' . (int)$opt['id'] . '"' . ((int)$opt['id'] === $aid ? ' selected' : '') . '>#' . (int)$opt['id'] . ' – ' . $e((string)$opt['title']) . '</option>';
                }
                $assigned = $db->fetchAll(
                    "SELECT ua.id AS grant_id, ua.user_id, ua.reason, ua.awarded_at, u.username, u.role_slug, u.is_main_admin
                     FROM {$tGrants} ua INNER JOIN {$tUsers} u ON u.id = ua.user_id AND u.status = 1
                     WHERE ua.award_id = ? ORDER BY ua.awarded_at DESC, u.username ASC",
                    [$aid]
                );
                $assignedIds = array_map(static fn(array $r): int => (int)$r['user_id'], $assigned);
                $allUsers = $db->fetchAll("SELECT id, username, role_slug, is_main_admin FROM {$tUsers} WHERE status = 1 ORDER BY username ASC");
                $availOpts = '';
                $availCnt = 0;
                foreach ($allUsers as $u) {
                    if (in_array((int)$u['id'], $assignedIds, true)) {
                        continue;
                    }
                    $availCnt++;
                    $availOpts .= '<option value="' . (int)$u['id'] . '">' . $e((string)$u['username']) . '</option>';
                }

                $assRows = '';
                foreach ($assigned as $g) {
                    $uid = (int)$g['user_id'];
                    $uHtml = $sc->renderUsername((string)$g['username'], (string)$g['role_slug'], 'body', 'index.php?route=user-awards&tab=user_awards&uid=' . $uid, !empty($g['is_main_admin']));
                    $assRows .= '<tr><td>' . $uHtml . '</td>'
                        . '<td>' . ($g['reason'] !== '' ? $e((string)$g['reason']) : '<span class="mnc-muted">–</span>') . '</td>'
                        . '<td style="text-align:center;white-space:nowrap;">' . date('d.m.Y H:i', (int)$g['awarded_at']) . '</td>'
                        . '<td style="text-align:center;">'
                        . '<form method="post" action="index.php?route=user-awards&amp;tab=assign&amp;id=' . $aid . '" style="display:inline;margin:0;">'
                        . $csrf . '<input type="hidden" name="aw_action" value="remove_user"><input type="hidden" name="award_id" value="' . $aid . '"><input type="hidden" name="user_id" value="' . $uid . '"><input type="hidden" name="return_tab" value="assign">'
                        . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Award von diesem Mitglied entfernen?\');" title="Entfernen">' . $icoDel . '</button></form></td></tr>';
                }

                $body = '<div class="mnc-card" style="margin-bottom:14px;">'
                    . '<div class="mnc-card-head"><span>' . $e((string)$award['title']) . ' &ndash; User hinzufügen / entfernen (' . $availCnt . ' verfügbar / ' . count($assigned) . ' ausgezeichnet)</span>'
                    . '<form method="get" action="index.php" style="margin:0;display:flex;gap:6px;align-items:center;"><input type="hidden" name="route" value="user-awards"><input type="hidden" name="tab" value="assign">'
                    . '<select name="id" onchange="this.form.submit();" style="padding:3px 6px;font-size:0.8rem;">' . $awSel . '</select></form></div>'
                    . '<div style="padding:12px 14px;display:flex;gap:14px;align-items:center;border-bottom:1px solid var(--mnc-border);background:var(--mnc-surface-alt);">'
                    . AwardService::renderAwardGraphic($award, $cfg, '../', false)
                    . '<div><strong>' . $e((string)$award['title']) . '</strong><div class="mnc-muted" style="font-size:0.82rem;">' . $e((string)$award['description']) . '</div></div></div>'
                    . '<form method="post" action="index.php?route=user-awards&amp;tab=assign&amp;id=' . $aid . '" style="padding:12px 14px;display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start;">'
                    . $csrf . '<input type="hidden" name="aw_action" value="assign_users"><input type="hidden" name="award_id" value="' . $aid . '">'
                    . '<div><label style="display:block;font-weight:700;margin-bottom:5px;">Mitglieder auswählen (Mehrfachauswahl mit Strg):</label>'
                    . '<select name="user_ids[]" multiple size="8" style="width:100%;padding:4px;">' . $availOpts . '</select></div>'
                    . '<div><label style="display:block;font-weight:700;margin-bottom:5px;">Optionale Begründung:</label>'
                    . '<input type="text" name="reason" maxlength="255" placeholder="z. B. 1. Platz Turnier 2026" style="width:100%;margin-bottom:10px;">'
                    . '<button type="submit" class="mnc-btn mnc-btn-primary">' . Icons::svg('plus', 14) . ' Ausgewählte Mitglieder auszeichnen</button></div>'
                    . '</form></div>'
                    . '<div class="mnc-card"><div class="mnc-card-head"><span>Ausgezeichnete Mitglieder (' . count($assigned) . ')</span>'
                    . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=user-awards&amp;tab=list">&laquo; Zurück zur Award-Übersicht</a></div>'
                    . '<table class="mnc-table"><thead><tr><th>Mitglied</th><th>Begründung</th><th style="text-align:center;">Verliehen am</th><th style="text-align:center;">Entfernen</th></tr></thead><tbody>'
                    . ($assRows !== '' ? $assRows : '<tr><td colspan="4" class="mnc-muted" style="text-align:center;padding:14px;">Diesem Award sind noch keine Benutzer zugewiesen.</td></tr>')
                    . '</tbody></table></div>';
            }
        }

        // ---------------------------------------------------------------------
        // TAB 3B: AWARDS EINES EINZELNEN USERS (AKTIVIERTE / DEAKTIVIERTE)
        // ---------------------------------------------------------------------
        elseif ($tab === 'user_awards') {
            $uid = max(0, $request->getInt('uid', 0));
            $u = $uid > 0 ? $db->fetchOne("SELECT id, username, role_slug, is_main_admin FROM {$tUsers} WHERE id = ?", [$uid]) : null;
            if ($u === null) {
                $body = '<div class="mnc-card"><div style="padding:16px;" class="mnc-muted">Benutzer nicht gefunden.</div></div>';
            } else {
                $uAws = AwardService::userAwards($db, $uid, false);
                $actList = array_values(array_filter($uAws, static fn(array $r): bool => !empty($r['is_active'])));
                $offList = array_values(array_filter($uAws, static fn(array $r): bool => empty($r['is_active'])));
                $curForumAw = AwardService::getUserForumAwardId($db, $uid);

                $renderList = static function (array $items) use ($cfg, $e, $csrf, $uid, $icoDel, $curForumAw): string {
                    if ($items === []) {
                        return '<div style="padding:12px;" class="mnc-muted">Keine Awards in diesem Abschnitt.</div>';
                    }
                    $h = '<table class="mnc-table"><tbody>';
                    foreach ($items as $it) {
                        $isF = ((int)$it['award_id'] === $curForumAw && $curForumAw > 0);
                        $h .= '<tr><td style="width:150px;text-align:center;">' . AwardService::renderAwardGraphic($it, $cfg, '../', false) . '</td>'
                            . '<td><strong>' . $e((string)$it['title']) . '</strong>' . ($isF ? ' <span style="background:#b45309;color:#fff;font-size:0.7rem;padding:1px 6px;border-radius:4px;font-weight:700;">Forum-Award</span>' : '')
                            . '<div class="mnc-muted" style="font-size:0.8rem;">' . $e((string)$it['description']) . '</div>'
                            . '<div class="mnc-muted" style="font-size:0.76rem;">Verliehen am: ' . date('d.m.Y H:i', (int)$it['awarded_at']) . ($it['reason'] !== '' ? (' &middot; Grund: ' . $e((string)$it['reason'])) : '') . '</div></td>'
                            . '<td style="width:70px;text-align:center;"><form method="post" action="index.php?route=user-awards&amp;tab=user_awards&amp;uid=' . $uid . '" style="margin:0;">'
                            . $csrf . '<input type="hidden" name="aw_action" value="remove_user"><input type="hidden" name="award_id" value="' . (int)$it['award_id'] . '"><input type="hidden" name="user_id" value="' . $uid . '"><input type="hidden" name="return_tab" value="user_awards">'
                            . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Award wirklich entfernen?\');" title="Entfernen">' . $icoDel . '</button></form></td></tr>';
                    }
                    return $h . '</tbody></table>';
                };

                $body = '<div class="mnc-card" style="margin-bottom:14px;">'
                    . '<div class="mnc-card-head"><span>Awards von ' . $e((string)$u['username']) . ' &ndash; Aktivierte Awards (' . count($actList) . ')</span>'
                    . '<div style="display:flex;gap:6px;"><a class="mnc-btn mnc-btn-sm" href="index.php?route=user-awards&amp;tab=forum&amp;uid=' . $uid . '">Forum-Award wählen</a>'
                    . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=user-awards&amp;tab=list">&laquo; Zurück zur Übersicht</a></div></div>'
                    . $renderList($actList) . '</div>'
                    . '<div class="mnc-card"><div class="mnc-card-head"><span>Deaktivierte Awards (' . count($offList) . ')</span></div>'
                    . $renderList($offList) . '</div>';
            }
        }

        // ---------------------------------------------------------------------
        // TAB 3C: FORUM-AWARD FÜR EINEN USER WÄHLEN
        // ---------------------------------------------------------------------
        elseif ($tab === 'forum') {
            $uid = max(0, $request->getInt('uid', (int)($awardedUsers[0]['id'] ?? 0)));
            $u = $uid > 0 ? $db->fetchOne("SELECT id, username FROM {$tUsers} WHERE id = ?", [$uid]) : null;
            if ($u === null) {
                $body = '<div class="mnc-card"><div style="padding:16px;" class="mnc-muted">Bitte oben im Dropdown ein ausgezeichnetes Mitglied wählen.</div></div>';
            } else {
                $uAws = AwardService::userAwards($db, $uid, true);
                $curForumAw = AwardService::getUserForumAwardId($db, $uid);
                $optsHtml = '<label class="mnc-aw-fopt"><input type="radio" name="award_id" value="0"' . ($curForumAw === 0 ? ' checked' : '') . '> <strong>Kein Forum-Award anzeigen</strong></label>';
                foreach ($uAws as $it) {
                    $aid = (int)$it['award_id'];
                    $optsHtml .= '<label class="mnc-aw-fopt"><input type="radio" name="award_id" value="' . $aid . '"' . ($curForumAw === $aid ? ' checked' : '') . '> '
                        . AwardService::renderAwardGraphic($it, $cfg, '../', false)
                        . '<span><strong>' . $e((string)$it['title']) . '</strong><br><small class="mnc-muted">' . $e((string)$it['description']) . '</small></span></label>';
                }
                $body = '<div class="mnc-card">'
                    . '<div class="mnc-card-head"><span>Forum-Award für ' . $e((string)$u['username']) . ' wählen</span>'
                    . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=user-awards&amp;tab=list">&laquo; Zurück zur Übersicht</a></div>'
                    . '<form method="post" action="index.php?route=user-awards&amp;tab=forum&amp;uid=' . $uid . '" style="padding:14px;">'
                    . $csrf . '<input type="hidden" name="aw_action" value="set_forum_award"><input type="hidden" name="user_id" value="' . $uid . '">'
                    . '<div style="display:flex;flex-direction:column;gap:8px;margin-bottom:12px;">' . $optsHtml . '</div>'
                    . '<button type="submit" class="mnc-btn mnc-btn-primary">Forum-Award speichern</button></form></div>';
            }
        }

        // ---------------------------------------------------------------------
        // TAB 4: KONFIGURATION (ALLE 7 ORIGINAL-OPTIONEN 1:1)
        // ---------------------------------------------------------------------
        elseif ($tab === 'config') {
            $absDir = AwardService::rootDir() . trim((string)$cfg['upload_path'], '/');
            $dirOk = is_dir($absDir) && @is_writable($absDir);
            $dirMsg = $dirOk
                ? '<div style="margin-top:4px;font-size:0.78rem;color:#16a34a;font-weight:700;">&#10004; Verzeichnis existiert und ist beschreibbar.</div>'
                : '<div style="margin-top:4px;font-size:0.78rem;color:#d97706;font-weight:700;">Hinweis: Verzeichnis wird beim ersten Upload automatisch erstellt (' . $e((string)$cfg['upload_path']) . ').</div>';

            $yn = static fn(string $name, mixed $val): string =>
                '<label style="margin-right:14px;cursor:pointer;"><input type="radio" name="' . $name . '" value="1"' . (!empty($val) ? ' checked' : '') . '> Ja</label>'
                . '<label style="cursor:pointer;"><input type="radio" name="' . $name . '" value="0"' . (empty($val) ? ' checked' : '') . '> Nein</label>';

            $body = '<div class="mnc-card">'
                . '<div class="mnc-card-head"><span>User Awards 2.0 &ndash; Konfiguration</span></div>'
                . '<form method="post" action="index.php?route=user-awards&amp;tab=config">'
                . $csrf . '<input type="hidden" name="aw_action" value="save_config">'
                . '<table class="mnc-table"><tbody>'
                . '<tr><td style="width:48%;"><strong>1. User Award aktivieren</strong><div class="mnc-muted" style="font-size:0.77rem;">Aktiviert oder deaktiviert das komplette Award-System im Frontend.</div></td><td>' . $yn('enabled', $cfg['enabled']) . '</td></tr>'
                . '<tr><td><strong>2. Anzeige im Forum</strong><div class="mnc-muted" style="font-size:0.77rem;">Darf ein Benutzer einen seiner Awards für die Anzeige im Forum auswählen?</div></td><td>' . $yn('forum_enabled', $cfg['forum_enabled']) . '</td></tr>'
                . '<tr><td><strong>3. Verzeichnispfad für Awards</strong><div class="mnc-muted" style="font-size:0.77rem;">Relativer Pfad, in dem die Award-Grafiken gespeichert werden (Standard: <code>uploads/awards/</code>).</div></td><td><input type="text" name="upload_path" value="' . $e((string)$cfg['upload_path']) . '" style="width:100%;max-width:340px;">' . $dirMsg . '</td></tr>'
                . '<tr><td><strong>4. Maximale Bildabmessungen</strong><div class="mnc-muted" style="font-size:0.77rem;">Maximale Breite und Höhe für neue Award-Grafiken in Pixeln.</div></td><td><input type="number" name="max_width" value="' . (int)$cfg['max_width'] . '" min="24" max="800" style="width:82px;"> &times; <input type="number" name="max_height" value="' . (int)$cfg['max_height'] . '" min="24" max="800" style="width:82px;"> px</td></tr>'
                . '<tr><td><strong>5. Maximale Dateigröße</strong><div class="mnc-muted" style="font-size:0.77rem;">Maximale Dateigröße beim Bild-Upload in KB.</div></td><td><input type="number" name="max_size_kb" value="' . (int)$cfg['max_size_kb'] . '" min="10" max="5120" style="width:92px;"> KB</td></tr>'
                . '<tr><td><strong>6. Einträge pro Seite (Frontend)</strong><div class="mnc-muted" style="font-size:0.77rem;">Maximale Anzahl ausgezeichneter Benutzer pro Seite in der Übersicht.</div></td><td><input type="number" name="per_page_front" value="' . (int)$cfg['per_page_front'] . '" min="1" max="100" style="width:82px;"> pro Seite</td></tr>'
                . '<tr><td><strong>7. Einträge pro Seite (ACP)</strong><div class="mnc-muted" style="font-size:0.77rem;">Maximale Anzahl Awards pro Seite im Administrationsbereich.</div></td><td><input type="number" name="per_page_acp" value="' . (int)$cfg['per_page_acp'] . '" min="1" max="100" style="width:82px;"> pro Seite</td></tr>'
                . '</tbody></table>'
                . '<div style="padding:12px;"><button type="submit" class="mnc-btn mnc-btn-primary">Konfiguration speichern</button></div>'
                . '</form></div>';
        }

        $css = '<style>'
            . '.mnc-aw-acp-wrap .mnc-card{padding:0 !important;overflow:hidden;}'
            . '.mnc-aw-acp-wrap .mnc-card-head{background:var(--mnc-header-bg,linear-gradient(180deg,var(--mnc-primary,#1f6e38) 0%,var(--mnc-primary-dark,#144d26) 100%));color:#fff !important;font-weight:700;font-size:0.9rem;padding:8px 13px;border-bottom:2px solid var(--mnc-accent,#4ad660);display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;}'
            . '.mnc-aw-acp-wrap .mnc-card-head a,.mnc-aw-acp-wrap .mnc-card-head span{color:#fff !important;}'
            . '.mnc-aw-acp-wrap .mnc-card-head .mnc-btn{background:rgba(255,255,255,0.16);border-color:rgba(255,255,255,0.4);color:#fff !important;}'
            . '.mnc-aw-acp-wrap .mnc-table{margin:0;border:0;}'
            . '.mnc-aw-acp-bar{padding:10px 13px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;background:var(--mnc-surface-alt);}'
            . '.mnc-aw-acp-tabs{display:flex;flex-wrap:wrap;gap:6px;}'
            . '.mnc-aw-acp-tab{display:inline-flex;align-items:center;padding:5px 11px;border-radius:999px;border:1px solid var(--mnc-border);background:var(--mnc-surface);color:var(--mnc-text);font-size:0.82rem;font-weight:600;text-decoration:none;}'
            . '.mnc-aw-acp-tab:hover{border-color:var(--mnc-primary);color:var(--mnc-primary);}'
            . '.mnc-aw-acp-tab.is-active{background:var(--mnc-primary);border-color:var(--mnc-primary);color:#fff !important;}'
            . '.mnc-ico-free-grp{display:inline-flex;align-items:center;gap:9px;}'
            . '.mnc-ico-free-btn{background:transparent !important;border:0 !important;padding:2px !important;margin:0;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;box-shadow:none !important;}'
            . '.mnc-ico-free-btn:hover{transform:scale(1.12);}'
            . '.mnc-aw-fopt{display:flex;align-items:center;gap:12px;padding:9px 12px;border:1px solid var(--mnc-border);border-radius:6px;background:var(--mnc-surface-alt);cursor:pointer;}'
            . '.mnc-aw-fopt:hover{border-color:var(--mnc-primary);}'
            . '</style>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'User Awards',
            'content'   => $css . '<div class="mnc-aw-acp-wrap">' . $topBar . $body . '</div>',
        ]));
    }
}
