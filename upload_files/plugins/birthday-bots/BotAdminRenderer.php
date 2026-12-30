<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\BirthdayBots;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\Forum;
use MyNextCMS\Services\Icons;

/**
 * 1:1 ACP-Oberfläche für Birthday Bot, Online Bot, Welcome Bot & Protokoll (exakt nach Screenshot 11-57-21).
 */
final class BotAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $db = $admin->app()->db();
        $config = $admin->app()->config();
        BotService::ensureSchema($db);
        $cfg = BotService::getConfig($config);
        $tab = $request->getString('tab', 'birthday');
        if (!in_array($tab, ['birthday', 'welcome', 'online', 'logs'], true)) {
            $tab = 'birthday';
        }

        if ($request->isPost()) {
            $act = $request->postString('bot_action', '');
            if ($act === 'save_birthday') {
                $cfg['birthday_post'] = $request->postInt('birthday_post', 0) === 1 ? 1 : 0;
                $cfg['birthday_pgb'] = $request->postInt('birthday_pgb', 0) === 1 ? 1 : 0;
                $cfg['birthday_pn'] = $request->postInt('birthday_pn', 0) === 1 ? 1 : 0;
                $cfg['birthday_email'] = $request->postInt('birthday_email', 0) === 1 ? 1 : 0;
                $cfg['birthday_board_id'] = max(0, $request->postInt('birthday_board_id', 0));
                $cfg['birthday_create_topic'] = $request->postInt('birthday_create_topic', 0) === 1 ? 1 : 0;
                $cfg['birthday_user_id'] = max(0, $request->postInt('birthday_user_id', 0));
                $cfg['birthday_thread_title'] = mb_substr(trim($request->postString('birthday_thread_title', '')), 0, 180);
                $cfg['birthday_thread_text'] = mb_substr(trim($request->postString('birthday_thread_text', '')), 0, 8000);
                $cfg['birthday_thread_id'] = max(0, $request->postInt('birthday_thread_id', 0));
                $cfg['birthday_graphic'] = mb_substr(trim($request->postString('birthday_graphic', '')), 0, 255);
                $cfg['birthday_icon'] = Forum::sanitizePostIcon($request->postString('birthday_icon', ''));
                $cfg['birthday_nav_days'] = max(0, min(60, $request->postInt('birthday_nav_days', 7)));
                BotService::saveConfig($db, $config, $cfg);
                Session::flash('success', 'Birthday-Bot-Einstellungen wurden gespeichert.');
                return Response::redirect('index.php?route=birthday-bots&tab=birthday');
            }

            if ($act === 'save_welcome') {
                $cfg['welcome_enabled'] = $request->postInt('welcome_enabled', 0) === 1 ? 1 : 0;
                $cfg['welcome_pm_enabled'] = $request->postInt('welcome_pm_enabled', 0) === 1 ? 1 : 0;
                $cfg['welcome_board_id'] = max(0, $request->postInt('welcome_board_id', 0));
                $cfg['welcome_create_topic'] = $request->postInt('welcome_create_topic', 0) === 1 ? 1 : 0;
                $cfg['welcome_user_id'] = max(0, $request->postInt('welcome_user_id', 0));
                $cfg['welcome_thread_title'] = mb_substr(trim($request->postString('welcome_thread_title', '')), 0, 180);
                $cfg['welcome_thread_text'] = mb_substr(trim($request->postString('welcome_thread_text', '')), 0, 8000);
                $cfg['welcome_thread_id'] = max(0, $request->postInt('welcome_thread_id', 0));
                $cfg['welcome_icon'] = Forum::sanitizePostIcon($request->postString('welcome_icon', ''));
                BotService::saveConfig($db, $config, $cfg);
                Session::flash('success', 'Welcome-Bot-Einstellungen wurden gespeichert.');
                return Response::redirect('index.php?route=birthday-bots&tab=welcome');
            }

            if ($act === 'save_online') {
                $cfg['online_bot_enabled'] = $request->postInt('online_bot_enabled', 0) === 1 ? 1 : 0;
                $cfg['online_bot_user_id'] = max(0, $request->postInt('online_bot_user_id', 0));
                $cfg['online_bot_ip'] = mb_substr(trim($request->postString('online_bot_ip', '')), 0, 64);
                $cfg['online_bot_browser'] = mb_substr(trim($request->postString('online_bot_browser', '')), 0, 120);
                $cfg['online_bot_blacklist'] = mb_substr(trim($request->postString('online_bot_blacklist', '')), 0, 8000);
                $cfg['online_bot_warn_title'] = mb_substr(trim($request->postString('online_bot_warn_title', '')), 0, 160);
                $cfg['online_bot_warn_text'] = mb_substr(trim($request->postString('online_bot_warn_text', '')), 0, 4000);
                BotService::saveConfig($db, $config, $cfg);
                if (!empty($cfg['online_bot_enabled']) && (int)$cfg['online_bot_user_id'] > 0) {
                    BotService::pulseOnlineBot($db, (int)$cfg['online_bot_user_id']);
                }
                Session::flash('success', 'Online-Bot-Einstellungen wurden gespeichert.');
                return Response::redirect('index.php?route=birthday-bots&tab=online');
            }

            if ($act === 'run_birthday_now') {
                $res = BotService::runBirthdayBot($admin->app());
                Session::flash(
                    'success',
                    'Birthday-Bot-Prüfung abgeschlossen: ' . $res['checked'] . ' Geburtstagskind(er) heute, '
                    . $res['sent'] . ' Grüße gesendet, ' . $res['skipped'] . ' bereits versendet.'
                );
                return Response::redirect('index.php?route=birthday-bots&tab=logs');
            }

            if ($act === 'clear_logs') {
                $db->pdo()->exec('DELETE FROM ' . $db->table(BotService::TABLE_LOGS));
                Session::flash('success', 'Das Bot-Protokoll wurde geleert.');
                return Response::redirect('index.php?route=birthday-bots&tab=logs');
            }
        }

        $boards = $db->fetchAll(
            'SELECT id, title FROM ' . $db->table('forum_boards') . ' WHERE is_category = 0 ORDER BY title ASC, id ASC'
        );
        $teamUsers = $db->fetchAll(
            'SELECT id, username, role_slug FROM ' . $db->table('users') . " WHERE status = 1 AND role_slug IN ('mainadmin','admin','mod','member') ORDER BY username ASC"
        );
        $allUsers = $db->fetchAll(
            'SELECT id, username, role_slug FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY username ASC'
        );

        [$headTitle, $headIcon] = match ($tab) {
            'online' => ['Online Bot', 'activity'],
            'welcome' => ['Welcome Bot', 'user-plus'],
            'logs' => ['Bot-Protokoll & Vorschau', 'list'],
            default => ['Birthday Bot', 'gift'],
        };

        $body = match ($tab) {
            'welcome' => self::renderWelcomeTab($db, $cfg, $boards, $teamUsers),
            'online' => self::renderOnlineTab($cfg, $allUsers),
            'logs' => self::renderLogsTab($db, $cfg),
            default => self::renderBirthdayTab($db, $cfg, $boards, $teamUsers),
        };

        $headRight = $tab === 'logs'
            ? '<a class="mnc-bb-hlink" href="index.php?route=birthday-bots&amp;tab=birthday">&laquo; Birthday Bot</a>'
              . '<a class="mnc-bb-hlink" href="../index.php?route=forum" target="_blank" rel="noopener">Forum &nearr;</a>'
            : '<a class="mnc-bb-hlink" href="index.php?route=birthday-bots&amp;tab=logs">Protokoll</a>'
              . '<a class="mnc-bb-hlink" href="../index.php?route=forum" target="_blank" rel="noopener">Forum &nearr;</a>'
              . '<a class="mnc-bb-hlink" href="../index.php?route=birthdays" target="_blank" rel="noopener">Kalender &nearr;</a>';

        $html = self::adminCss()
            . '<div class="mnc-bb-card">'
            . '<div class="mnc-bb-head">'
            . '<div class="mnc-bb-head-l">' . Icons::svg($headIcon, 16) . '<span>' . Security::escape($headTitle) . '</span></div>'
            . '<div class="mnc-bb-head-r">' . $headRight . '</div>'
            . '</div>'
            . $body
            . '</div>'
            . self::placeholderScript();

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => $headTitle,
            'content' => $html,
        ]));
    }

    /**
     * @param array<string, mixed> $cfg
     * @param list<array<string, mixed>> $boards
     * @param list<array<string, mixed>> $users
     */
    private static function renderBirthdayTab(Database $db, array $cfg, array $boards, array $users): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $tid = (int)$cfg['birthday_thread_id'];
        $bid = (int)$cfg['birthday_board_id'];
        $topicTitle = $tid > 0 ? (string)($db->fetchValue('SELECT title FROM ' . $db->table('forum_topics') . ' WHERE id = ? LIMIT 1', [$tid]) ?? '') : '';
        $boardTitle = $bid > 0 ? (string)($db->fetchValue('SELECT title FROM ' . $db->table('forum_boards') . ' WHERE id = ? LIMIT 1', [$bid]) ?? '') : '';

        $graphicVal = trim((string)$cfg['birthday_graphic']);
        $graphicPrevSrc = $graphicVal !== ''
            ? (preg_match('#^https?://#i', $graphicVal) === 1 ? $graphicVal : ('../' . ltrim($graphicVal, '/')))
            : '';
        $curIcon = (string)$cfg['birthday_icon'];

        return '<form method="post" action="index.php?route=birthday-bots&amp;tab=birthday" style="margin:0;">'
            . '<input type="hidden" name="bot_action" value="save_birthday">'
            . '<div class="mnc-bb-sec">Birthday Bot &ndash; Einstellungen</div>'
            . '<table class="mnc-bb-tbl"><tbody>'
            . self::radioRow('Foren-Post erstellen', 'Soll ein Geburtstags-Beitrag im Forum verfasst werden?', 'birthday_post', !empty($cfg['birthday_post']))
            . self::radioRow('Persönliches Gästebuch (PGB)', 'Soll ein Geburtstagsgruß im persönlichen Profil-Gästebuch eingetragen werden?', 'birthday_pgb', !empty($cfg['birthday_pgb']))
            . self::radioRow('Private Nachricht (PN) erstellen', 'Soll dem Geburtstagskind automatisch eine Private Nachricht gesendet werden?', 'birthday_pn', !empty($cfg['birthday_pn']))
            . self::radioRow('E-Mail Nachricht versenden', 'Soll dem Geburtstagskind eine Geburtstags-E-Mail (via UTF-8/SMTP-Mailer) gesendet werden?', 'birthday_email', !empty($cfg['birthday_email']))
            . '<tr><th>Forum auswählen<small>In welchem Forum soll der Geburtstagsgruß erstellt werden, falls noch <strong>keine</strong> Thread-ID vorhanden ist?</small></th><td>'
            . self::boardSelect('birthday_board_id', $boards, $bid)
            . ($boardTitle !== '' ? '<div class="mnc-bb-hint">Gewähltes Forum: <a class="mnc-bb-flink" href="../index.php?route=forum-board&amp;id=' . $bid . '" target="_blank" rel="noopener">' . $e($boardTitle) . ' &nearr;</a></div>' : '')
            . '</td></tr>'
            . '<tr><th>Neues Foren-Thema erstellen<small>Soll automatisch ein neues Thema angelegt werden, falls noch keine Thread-ID vorhanden ist?</small></th><td>'
            . '<label class="mnc-bb-chk"><input type="checkbox" name="birthday_create_topic" value="1"' . (!empty($cfg['birthday_create_topic']) ? ' checked' : '') . '> Thema automatisch vom System erstellen</label></td></tr>'
            . '<tr><th>Senden als<small>Welcher Benutzer / Bot soll die Geburtstagsgrüße verfassen?</small></th><td>'
            . self::userSelect('birthday_user_id', $users, (int)$cfg['birthday_user_id']) . '</td></tr>'
            . '<tr><th>Titel der Geburtstagsgrüße<small>Titel für Forum-Post, PN &amp; E-Mail.</small>'
            . self::tokenList('mnc_bday_title', ['{USERNICK}' => 'Benutzername'])
            . '</th><td><input type="text" id="mnc_bday_title" name="birthday_thread_title" value="' . $e($cfg['birthday_thread_title']) . '" maxlength="180"></td></tr>'
            . '<tr><th>Text der Geburtstagsgrüße<small>Text mit BBCode &amp; Platzhaltern:</small>'
            . self::tokenList('mnc_bday_text', [
                '{USERNICK}' => 'Benutzername',
                '{QUOTE}' => 'Zufalls-Zitat',
                '{AGE}' => 'Alter',
                '{GRAPHIC}' => 'Geburtstagsgrafik',
                '{SITENAME}' => 'Seitenname',
                '{STERNZEICHEN}' => 'Sternzeichen',
            ])
            . '</th><td><textarea id="mnc_bday_text" name="birthday_thread_text" rows="6">' . $e($cfg['birthday_thread_text']) . '</textarea></td></tr>'
            . '<tr><th>Forum Thread-ID<small>Thread-ID des Sammel-Geburtstagsthreads, in den geantwortet werden soll.</small></th><td>'
            . '<input type="text" name="birthday_thread_id" value="' . $tid . '">'
            . ($topicTitle !== ''
                ? '<div class="mnc-bb-hint">Gewählter Foren-Thread: <a class="mnc-bb-flink" href="../index.php?route=forum-topic&amp;id=' . $tid . '" target="_blank" rel="noopener">' . $e($topicTitle) . '</a></div>'
                : '<div class="mnc-bb-hint">0 = kein Sammelthread (legt neues Thema im gewählten Forum an)</div>')
            . '</td></tr>'
            . '<tr><th>Birthday Grafik<small>Pfad zur Grafik für <strong>{GRAPHIC}</strong> (z. B. <code>plugins/birthday-bots/assets/birthday_bot.svg</code>).</small>'
            . '<div class="mnc-bb-prevwrap" id="mnc_bday_gwrap"' . ($graphicPrevSrc === '' ? ' style="display:none;"' : '') . '>'
            . '<div class="mnc-bb-prevlbl">Gewählte Geburtstagsgrafik:</div>'
            . '<img id="mnc_bday_gimg" src="' . $e($graphicPrevSrc) . '" alt="Gewählte Geburtstagsgrafik" class="mnc-bb-gprev" onerror="this.style.display=\'none\';">'
            . '</div></th><td>'
            . '<input type="text" id="mnc_bday_graphic" name="birthday_graphic" value="' . $e($graphicVal) . '" placeholder="plugins/birthday-bots/assets/birthday_bot.svg">'
            . '<div class="mnc-bb-hint">Standard-Grafik: <code>plugins/birthday-bots/assets/birthday_bot.svg</code></div></td></tr>'
            . '<tr><th>Beitrags-Icon<small>Optionales Foren-Beitragsicon für den Geburtstags-Beitrag.</small>'
            . '<div class="mnc-bb-icoprev">Momentanes Icon: <span id="mnc_bday_icoprev">' . ($curIcon !== '' ? Icons::svg($curIcon, 20) : '<span class="mnc-muted">keins</span>') . '</span></div>'
            . '</th><td>'
            . self::iconSelect('birthday_icon', $curIcon, 'mnc_bday_icoprev') . '</td></tr>'
            . '<tr><th>Navbox-Vorschau (Tage)<small>Wie viele Tage im Voraus zeigt die Geburtstags-Navbox kommende Geburtstage an?</small></th><td>'
            . '<input type="number" name="birthday_nav_days" min="0" max="60" value="' . (int)$cfg['birthday_nav_days'] . '"></td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-bb-bar"><button type="submit" class="mnc-bb-save">Speichern</button><button type="reset" class="mnc-bb-reset">Zurücksetzen</button></div>'
            . '</form>';
    }

    /**
     * @param array<string, mixed> $cfg
     * @param list<array<string, mixed>> $boards
     * @param list<array<string, mixed>> $users
     */
    private static function renderWelcomeTab(Database $db, array $cfg, array $boards, array $users): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $tid = (int)$cfg['welcome_thread_id'];
        $bid = (int)$cfg['welcome_board_id'];
        $topicTitle = $tid > 0 ? (string)($db->fetchValue('SELECT title FROM ' . $db->table('forum_topics') . ' WHERE id = ? LIMIT 1', [$tid]) ?? '') : '';
        $boardTitle = $bid > 0 ? (string)($db->fetchValue('SELECT title FROM ' . $db->table('forum_boards') . ' WHERE id = ? LIMIT 1', [$bid]) ?? '') : '';

        return '<form method="post" action="index.php?route=birthday-bots&amp;tab=welcome" style="margin:0;">'
            . '<input type="hidden" name="bot_action" value="save_welcome">'
            . '<div class="mnc-bb-sec">Welcome Bot &ndash; Forum Einstellungen</div>'
            . '<table class="mnc-bb-tbl"><tbody>'
            . self::radioRow('Begrüßung erstellen', 'Soll bei neuen Mitgliedern automatisch eine Begrüßung im Forum verfasst werden?', 'welcome_enabled', !empty($cfg['welcome_enabled']))
            . self::radioRow('Willkommens-PN senden', 'Soll neuen Mitgliedern zusätzlich eine automatische Willkommens-PN gesendet werden?', 'welcome_pm_enabled', !empty($cfg['welcome_pm_enabled']))
            . '<tr><th>Forum auswählen<small>In welchem Forum soll die Begrüßung erstellt werden, falls noch <strong>keine</strong> Thread-ID vorhanden ist?</small></th><td>'
            . self::boardSelect('welcome_board_id', $boards, $bid)
            . ($boardTitle !== '' ? '<div class="mnc-bb-hint">Gewähltes Forum: <a class="mnc-bb-flink" href="../index.php?route=forum-board&amp;id=' . $bid . '" target="_blank" rel="noopener">' . $e($boardTitle) . ' &nearr;</a></div>' : '')
            . '</td></tr>'
            . '<tr><th>Neues Foren-Thema erstellen<small>Soll automatisch ein neues Thema angelegt werden, falls noch keine Thread-ID vorhanden ist?</small></th><td>'
            . '<label class="mnc-bb-chk"><input type="checkbox" name="welcome_create_topic" value="1"' . (!empty($cfg['welcome_create_topic']) ? ' checked' : '') . '> Thema automatisch vom System erstellen</label></td></tr>'
            . '<tr><th>Senden als<small>Welcher Benutzer / Bot soll die Begrüßung im Forum verfassen?</small></th><td>'
            . self::userSelect('welcome_user_id', $users, (int)$cfg['welcome_user_id']) . '</td></tr>'
            . '<tr><th>Titel der Begrüßung im Forum<small>Titel für den Willkommens-Beitrag.</small>'
            . self::tokenList('mnc_welc_title', ['{USERNICK}' => 'Benutzername'])
            . '</th><td><input type="text" id="mnc_welc_title" name="welcome_thread_title" value="' . $e($cfg['welcome_thread_title']) . '" maxlength="180"></td></tr>'
            . '<tr><th>Text der Begrüßung im Forum<small>Text mit BBCode &amp; Platzhaltern:</small>'
            . self::tokenList('mnc_welc_text', [
                '{USERNICK}' => 'Benutzername',
                '{HOMEPAGE}' => 'Seitenname',
                '{SITENAME}' => 'Seitenname',
            ])
            . '</th><td><textarea id="mnc_welc_text" name="welcome_thread_text" rows="6">' . $e($cfg['welcome_thread_text']) . '</textarea></td></tr>'
            . '<tr><th>Forum Thread-ID<small>Thread-ID des Willkommensthreads, in den geantwortet werden soll.</small></th><td>'
            . '<input type="text" name="welcome_thread_id" value="' . $tid . '">'
            . ($topicTitle !== '' ? '<div class="mnc-bb-hint">Gewählter Foren-Thread: <a class="mnc-bb-flink" href="../index.php?route=forum-topic&amp;id=' . $tid . '" target="_blank" rel="noopener">' . $e($topicTitle) . '</a></div>' : '')
            . '</td></tr>'
            . '<tr><th>Beitrags-Icon<small>Optionales Icon für den Willkommens-Beitrag.</small>'
            . '<div class="mnc-bb-icoprev">Momentanes Icon: <span id="mnc_welc_icoprev">' . ((string)$cfg['welcome_icon'] !== '' ? Icons::svg((string)$cfg['welcome_icon'], 20) : '<span class="mnc-muted">keins</span>') . '</span></div>'
            . '</th><td>'
            . self::iconSelect('welcome_icon', (string)$cfg['welcome_icon'], 'mnc_welc_icoprev') . '</td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-bb-bar"><button type="submit" class="mnc-bb-save">Speichern</button><button type="reset" class="mnc-bb-reset">Zurücksetzen</button></div>'
            . '</form>';
    }

    /**
     * @param array<string, mixed> $cfg
     * @param list<array<string, mixed>> $users
     */
    private static function renderOnlineTab(array $cfg, array $users): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $stateNote = !empty($cfg['online_bot_enabled'])
            ? '<span style="display:block;margin-top:4px;color:#15803d;font-weight:700;font-size:11.5px;">Der Online Bot ist aktiviert</span>'
            : '<span style="display:block;margin-top:4px;color:#64748b;font-weight:600;font-size:11.5px;">Der Online Bot ist deaktiviert</span>';

        return '<form method="post" action="index.php?route=birthday-bots&amp;tab=online" style="margin:0;">'
            . '<input type="hidden" name="bot_action" value="save_online">'
            . '<div class="mnc-bb-sec">Online Bot &ndash; Einstellungen</div>'
            . '<table class="mnc-bb-tbl"><tbody>'
            . '<tr><th>Bot Online Status<small>Soll der Online Bot aktiviert werden?</small>' . $stateNote . '</th><td>'
            . '<label class="mnc-bb-rad"><input type="radio" name="online_bot_enabled" value="1"' . (!empty($cfg['online_bot_enabled']) ? ' checked' : '') . '> Aktiviert</label>'
            . '<label class="mnc-bb-rad"><input type="radio" name="online_bot_enabled" value="0"' . (empty($cfg['online_bot_enabled']) ? ' checked' : '') . '> Deaktiviert</label>'
            . '</td></tr>'
            . '<tr><th>Online Bot User<small>Welcher Benutzer soll als Bot auf der Seite aktiv angezeigt werden?</small></th><td>'
            . self::userSelect('online_bot_user_id', $users, (int)$cfg['online_bot_user_id']) . '</td></tr>'
            . '<tr><th>Online Bot IP-Adresse<small>IP-Adresse für die Bot-Session (Standard: 127.0.0.1).</small></th><td>'
            . '<input type="text" name="online_bot_ip" value="' . $e($cfg['online_bot_ip']) . '" placeholder="127.0.0.1"></td></tr>'
            . '<tr><th>Online Bot Browser<small>Angezeigter Browser-Name in der Wer-ist-online-Ansicht.</small></th><td>'
            . '<input type="text" name="online_bot_browser" value="' . $e($cfg['online_bot_browser']) . '"></td></tr>'
            . '<tr><th>Online Bot Blackliste<small>Schlüsselwörter (pro Zeile ein Wort), bei denen der Bot automatisch einen Hinweis-Beitrag im Forum bzw. eine Verwarnung verfasst.</small></th><td>'
            . '<textarea name="online_bot_blacklist" rows="6">' . $e($cfg['online_bot_blacklist']) . '</textarea></td></tr>'
            . '<tr><th>Forum Post Titel<small>Titel des automatischen Hinweis-Beitrags bei Blacklist-Treffer.</small></th><td>'
            . '<input type="text" name="online_bot_warn_title" value="' . $e($cfg['online_bot_warn_title']) . '" maxlength="160"></td></tr>'
            . '<tr><th>Forum Post Text<small>Inhalt (BBCode erlaubt) für den automatischen Hinweis-Beitrag im Forum.</small></th><td>'
            . '<textarea name="online_bot_warn_text" rows="5">' . $e($cfg['online_bot_warn_text']) . '</textarea>'
            . '<div class="mnc-bb-hint">Direkt zum Forum: <a class="mnc-bb-flink" href="../index.php?route=forum" target="_blank" rel="noopener">Foren-Übersicht öffnen &nearr;</a></div></td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-bb-bar"><button type="submit" class="mnc-bb-save">Speichern</button><button type="reset" class="mnc-bb-reset">Zurücksetzen</button></div>'
            . '</form>';
    }

    /** @param array<string, mixed> $cfg */
    private static function renderLogsTab(Database $db, array $cfg): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $upcoming = BotService::upcomingWithinDays($db, 14, 12);
        $logs = BotService::recentLogs($db, 50);

        $upRows = '';
        foreach ($upcoming as $b) {
            $z = $b['zodiac'];
            $when = !empty($b['is_today']) ? '<strong style="color:#15803d;">Heute!</strong>' : ('in ' . (int)$b['days_until'] . ' Tagen (' . $e($b['next_date_label']) . ')');
            $upRows .= '<tr><td><strong>' . $e($b['username']) . '</strong></td>'
                . '<td>' . $e($b['born_label']) . '</td>'
                . '<td>' . $when . ' &middot; wird ' . (int)$b['next_age'] . '</td>'
                . '<td>' . Zodiac::iconSvg((string)$z['slug'], 18) . ' ' . $e($z['name']) . ' <span class="mnc-muted">(' . $e($z['range']) . ')</span></td></tr>';
        }
        if ($upRows === '') {
            $upRows = '<tr><td colspan="4" class="mnc-muted" style="text-align:center;padding:12px;">Keine Geburtstage in den nächsten 14 Tagen.</td></tr>';
        }

        $logRows = '';
        foreach ($logs as $lg) {
            $logRows .= '<tr>'
                . '<td>' . date('d.m.Y H:i', (int)$lg['created_at']) . '</td>'
                . '<td><span class="mnc-pill">' . $e($lg['bot_type']) . '</span></td>'
                . '<td>' . $e($lg['channel']) . '</td>'
                . '<td>' . $e($lg['username']) . '</td>'
                . '<td>' . $e($lg['summary']) . '</td>'
                . '</tr>';
        }
        if ($logRows === '') {
            $logRows = '<tr><td colspan="5" class="mnc-muted" style="text-align:center;padding:12px;">Noch keine Bot-Aktionen protokolliert.</td></tr>';
        }

        return '<div class="mnc-bb-sec" style="display:flex;justify-content:space-between;align-items:center;">'
            . '<span>Geburtstage heute &amp; nächste 14 Tage</span>'
            . '<form method="post" action="index.php?route=birthday-bots&amp;tab=logs" style="margin:0;">'
            . '<input type="hidden" name="bot_action" value="run_birthday_now">'
            . '<button type="submit" class="mnc-bb-save" style="padding:4px 12px;font-size:11px;">Birthday Bot jetzt für heute ausführen</button></form></div>'
            . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th>Mitglied</th><th>Geboren</th><th>Nächster Geburtstag</th><th>Sternzeichen</th></tr></thead><tbody>' . $upRows . '</tbody></table></div>'
            . '<div class="mnc-bb-sec" style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--mnc-acp-border, #d4e6da);">'
            . '<span>Bot-Versandprotokoll (letzte 50 Aktionen)</span>'
            . '<form method="post" action="index.php?route=birthday-bots&amp;tab=logs" style="margin:0;" onsubmit="return confirm(\'Protokoll wirklich leeren?\');">'
            . '<input type="hidden" name="bot_action" value="clear_logs">'
            . '<button type="submit" class="mnc-bb-reset" style="padding:3px 10px;font-size:11px;">Protokoll leeren</button></form></div>'
            . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th>Zeit</th><th>Bot</th><th>Kanal</th><th>Mitglied</th><th>Details</th></tr></thead><tbody>' . $logRows . '</tbody></table></div>';
    }

    /** @param array<string, string> $tokens */
    private static function tokenList(string $targetId, array $tokens): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $h = '<div class="mnc-bb-toks">';
        foreach ($tokens as $tok => $desc) {
            $h .= '<div class="mnc-bb-tokrow">'
                . '<button type="button" class="mnc-bb-tokbtn" data-bb-ins="' . $e($tok) . '" data-bb-target="' . $e($targetId) . '" title="Klicken zum Einfügen">' . $e($tok) . '</button>'
                . '<span>= ' . $e($desc) . '</span></div>';
        }
        return $h . '</div>';
    }

    private static function radioRow(string $label, string $desc, string $name, bool $active, string $extra = ''): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        return '<tr><th>' . $e($label) . '<small>' . $e($desc) . '</small></th><td>'
            . '<label class="mnc-bb-rad"><input type="radio" name="' . $e($name) . '" value="1"' . ($active ? ' checked' : '') . '> Aktiviert</label>'
            . '<label class="mnc-bb-rad"><input type="radio" name="' . $e($name) . '" value="0"' . (!$active ? ' checked' : '') . '> Deaktiviert</label>'
            . $extra . '</td></tr>';
    }

    /** @param list<array<string, mixed>> $boards */
    private static function boardSelect(string $name, array $boards, int $selected): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $opts = '<option value="0">— Kein Forum gewählt —</option>';
        foreach ($boards as $b) {
            $id = (int)$b['id'];
            $opts .= '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>' . $e($b['title']) . '</option>';
        }
        return '<select name="' . $e($name) . '">' . $opts . '</select>';
    }

    /** @param list<array<string, mixed>> $users */
    private static function userSelect(string $name, array $users, int $selected): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $roleNames = [
            'mainadmin' => 'Hauptadministrator',
            'admin' => 'Administrator',
            'mod' => 'Moderator',
            'member' => 'Mitglied',
            'vip' => 'V.I.P.',
            'user' => 'Benutzer',
        ];
        $opts = '<option value="0">— Automatisch (Hauptadministrator) —</option>';
        foreach ($users as $u) {
            $id = (int)$u['id'];
            $rSlug = (string)$u['role_slug'];
            $rLabel = $roleNames[$rSlug] ?? $rSlug;
            $opts .= '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>' . $e($u['username'] . ' (' . $rLabel . ')') . '</option>';
        }
        return '<select name="' . $e($name) . '">' . $opts . '</select>';
    }

    private static function iconSelect(string $name, string $selected, string $previewId = ''): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $labels = [
            '' => '— Kein Icon —',
            'post-cake' => 'Geburtstagstorte',
            'post-smile' => 'Lächeln',
            'post-grin' => 'Grinsen',
            'post-thumb-up' => 'Daumen hoch',
            'check-circle' => 'Bestätigt',
            'post-wink' => 'Zwinkern',
        ];
        $opts = '';
        $svgMap = [];
        foreach ($labels as $k => $v) {
            $opts .= '<option value="' . $e($k) . '"' . ($k === $selected ? ' selected' : '') . '>' . $e($v) . '</option>';
            $svgMap[$k] = $k !== '' ? Icons::svg($k, 20) : '<span class="mnc-muted">keins</span>';
        }
        $extra = $previewId !== ''
            ? ' data-bb-ico-prev="' . $e($previewId) . '" data-bb-ico-map="' . $e((string)json_encode($svgMap, JSON_UNESCAPED_UNICODE)) . '"'
            : '';
        return '<select name="' . $e($name) . '"' . $extra . '>' . $opts . '</select>';
    }

    private static function placeholderScript(): string
    {
        return '<script>(function(){document.addEventListener("click",function(ev){'
            . 'var b=ev.target.closest("[data-bb-ins]");if(!b)return;'
            . 'var el=document.getElementById(b.getAttribute("data-bb-target")||"");if(!el)return;'
            . 'var tok=b.getAttribute("data-bb-ins")||"",s=el.selectionStart||el.value.length,e=el.selectionEnd||s;'
            . 'el.value=el.value.slice(0,s)+tok+el.value.slice(e);el.focus();el.setSelectionRange(s+tok.length,s+tok.length);'
            . '});'
            . 'document.addEventListener("change",function(ev){'
            . 'var sel=ev.target.closest("select[data-bb-ico-prev]");if(!sel)return;'
            . 'var tgt=document.getElementById(sel.getAttribute("data-bb-ico-prev")||"");if(!tgt)return;'
            . 'try{var m=JSON.parse(sel.getAttribute("data-bb-ico-map")||"{}");tgt.innerHTML=m[sel.value]||"";}catch(e){}'
            . '});'
            . 'var gi=document.getElementById("mnc_bday_graphic"),gw=document.getElementById("mnc_bday_gwrap"),gm=document.getElementById("mnc_bday_gimg");'
            . 'if(gi&&gw&&gm){gi.addEventListener("input",function(){var v=gi.value.trim();if(!v){gw.style.display="none";return;}'
            . 'gm.style.display="";gm.src=/^https?:\/\//i.test(v)?v:("../"+v.replace(/^\/+/,""));gw.style.display="";});}'
            . '})();</script>';
    }

    private static function adminCss(): string
    {
        return '<style>'
            . '.mnc-bb-card{background:#fff;border:1px solid var(--mnc-acp-border, #c9dcd0);border-top:3px solid var(--mnc-acp-head-line, #34b352);border-radius:8px;overflow:hidden;box-shadow:0 1px 4px rgba(15,23,42,.05);}'
            . '.mnc-bb-head{background:linear-gradient(180deg,var(--mnc-acp-head-top,#194d29) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#143f21) 100%);color:#fff;padding:11px 16px;display:flex;justify-content:space-between;align-items:center;gap:10px;}'
            . '.mnc-bb-head-l{display:flex;align-items:center;gap:8px;font-weight:800;font-size:14px;color:#fff;}'
            . '.mnc-bb-head-r{display:flex;align-items:center;gap:8px;}'
            . '.mnc-bb-hlink{color:var(--mnc-acp-top-sub, #dcfce7);text-decoration:none;font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:5px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.08);}'
            . '.mnc-bb-hlink:hover{background:rgba(255,255,255,.18);color:#fff;}'
            . '.mnc-bb-sec{background:var(--mnc-acp-th-top, #e7f3eb);border-bottom:1px solid var(--mnc-acp-border, #d1e3d7);padding:8px 14px;font-weight:800;font-size:12.5px;color:var(--mnc-acp-th-text, #14532d);}'
            . '.mnc-bb-tbl{width:100%;border-collapse:collapse;font-size:12.5px;}'
            . '.mnc-bb-tbl th{width:25%;min-width:210px;text-align:left;vertical-align:top;padding:11px 14px;border-bottom:1px solid var(--mnc-acp-border, #e8efea);color:#1e293b;font-weight:700;background:#fff;line-height:1.35;}'
            . '.mnc-bb-tbl th small{display:block;font-weight:400;color:#475569;margin-top:3px;line-height:1.35;font-size:11.5px;}'
            . '.mnc-bb-tbl td{padding:11px 14px;border-bottom:1px solid var(--mnc-acp-border, #e8efea);vertical-align:middle;background:#fff;}'
            . '.mnc-bb-tbl input[type=text],.mnc-bb-tbl input[type=number],.mnc-bb-tbl select,.mnc-bb-tbl textarea{width:100%;box-sizing:border-box;padding:7px 10px;border:1px solid #cbd5e1;border-radius:5px;font-size:12.5px;background:#fff;color:#1e293b;font-family:inherit;}'
            . '.mnc-bb-tbl textarea{line-height:1.5;resize:vertical;}'
            . '.mnc-bb-rad{display:inline-flex;align-items:center;gap:6px;margin-right:18px;font-weight:500;cursor:pointer;color:#1e293b;}'
            . '.mnc-bb-chk{display:inline-flex;align-items:center;gap:7px;font-weight:500;cursor:pointer;color:#1e293b;}'
            . '.mnc-bb-hint{margin-top:6px;font-size:11.5px;color:#334155;}'
            . '.mnc-bb-flink{color:var(--mnc-acp-link, #14532d);font-weight:700;text-decoration:none;}'
            . '.mnc-bb-flink:hover{color:var(--mnc-acp-link-hover, #16a34a);text-decoration:underline;}'
            . '.mnc-bb-prevwrap{margin-top:8px;}'
            . '.mnc-bb-prevlbl{font-size:11.5px;font-weight:600;color:#334155;margin-bottom:5px;}'
            . '.mnc-bb-gprev{max-width:240px;width:100%;height:auto;display:block;border-radius:5px;}'
            . '.mnc-bb-icoprev{margin-top:7px;font-size:11.5px;font-weight:600;color:#334155;display:flex;align-items:center;gap:6px;}'
            . '.mnc-bb-toks{display:flex;flex-direction:column;gap:4px;margin-top:8px;}'
            . '.mnc-bb-tokrow{display:flex;align-items:center;gap:7px;font-size:11.5px;font-weight:400;color:#334155;}'
            . '.mnc-bb-tokbtn{min-width:92px;padding:2px 8px;border-radius:5px;border:1px solid var(--mnc-acp-border, #a7d7b8);background:var(--mnc-acp-accent-soft, #eef9f1);color:var(--mnc-acp-th-text, #166534);font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:11px;font-weight:700;cursor:pointer;text-align:center;}'
            . '.mnc-bb-tokbtn:hover{background:var(--mnc-acp-hover, #dcfce7);border-color:var(--mnc-acp-accent, #22c55e);}'
            . '.mnc-bb-bar{background:linear-gradient(180deg,var(--mnc-acp-head-top,#194d29) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#143f21) 100%);padding:10px 14px;display:flex;justify-content:center;gap:10px;}'
            . '.mnc-bb-save{background:linear-gradient(180deg,var(--mnc-acp-btn-top,#279440) 0%,var(--mnc-acp-btn-bot,#17722c) 100%);border:1px solid var(--mnc-acp-btn-line,#35a852);color:#fff;font-weight:700;font-size:12.5px;padding:7px 20px;border-radius:6px;cursor:pointer;}'
            . '.mnc-bb-save:hover{background:linear-gradient(180deg,var(--mnc-acp-btn-hover-top,#2ca347) 0%,var(--mnc-acp-btn-hover-bot,#1b8133) 100%);}'
            . '.mnc-bb-reset{background:#fff;border:1px solid #cbd5e1;color:#1e293b;font-weight:700;font-size:12.5px;padding:7px 18px;border-radius:6px;cursor:pointer;}'
            . '.mnc-bb-reset:hover{background:#f1f5f9;}'
            . '</style>';
    }
}
