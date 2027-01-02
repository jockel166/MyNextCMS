<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GamesDicePoker;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Security;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/**
 * Clean-Room Frontend-, Widget- & Profil-Tab-Renderer für AddOn #24 „5er-Pasch“ (0 Fremdgrafiken, 0 CDNs).
 */
final class DicePokerRenderer
{
    /**
     * Erzeugt einen gestochen scharfen 3D-Elfenbein-SVG-Würfel (Wert 0 = Fragezeichen / 1–6 = Augen).
     */
    public static function renderDieSvg(int $value, bool $held = false, int $size = 56): string
    {
        $pips = match ($value) {
            1 => [[30, 30]],
            2 => [[17, 17], [43, 43]],
            3 => [[17, 17], [30, 30], [43, 43]],
            4 => [[17, 17], [43, 17], [17, 43], [43, 43]],
            5 => [[17, 17], [43, 17], [30, 30], [17, 43], [43, 43]],
            6 => [[17, 15], [43, 15], [17, 30], [43, 30], [17, 45], [43, 45]],
            default => [],
        };

        $border = $held ? '#16a34a' : '#94a3b8';
        $fill1 = $held ? '#f0fdf4' : '#ffffff';
        $fill2 = $held ? '#dcfce7' : '#e2e8f0';
        $gid = 'mncDie' . $value . ($held ? 'H' : 'N') . random_int(100, 999);

        $dots = '';
        if ($pips === []) {
            $dots = '<text x="30" y="38" text-anchor="middle" font-size="24" font-weight="800" fill="#94a3b8" font-family="Arial,sans-serif">?</text>';
        } else {
            foreach ($pips as [$cx, $cy]) {
                $col = ($value === 1) ? '#dc2626' : '#1e293b';
                $dots .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="5.2" fill="' . $col . '"/>'
                    . '<circle cx="' . ($cx - 1.3) . '" cy="' . ($cy - 1.3) . '" r="1.4" fill="rgba(255,255,255,0.45)"/>';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 60" width="' . $size . '" height="' . $size . '" aria-hidden="true">'
            . '<defs><linearGradient id="' . $gid . '" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="' . $fill1 . '"/><stop offset="100%" stop-color="' . $fill2 . '"/>'
            . '</linearGradient></defs>'
            . '<rect x="3" y="3" width="54" height="54" rx="11" fill="url(#' . $gid . ')" stroke="' . $border . '" stroke-width="' . ($held ? '3.4' : '2.2') . '"/>'
            . '<rect x="6" y="6" width="48" height="20" rx="8" fill="rgba(255,255,255,0.52)"/>'
            . $dots
            . '</svg>';
    }

    /**
     * Kompaktes 2-Würfel-Emblem für die linke Navbox „Spiele“.
     */
    public static function renderWidgetEmblem(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 116 74" width="116" height="74" aria-hidden="true" style="display:block;margin:0 auto;">'
            . '<defs><linearGradient id="mncKnbBg" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#14532d"/><stop offset="100%" stop-color="#166534"/></linearGradient></defs>'
            . '<rect x="2" y="2" width="112" height="70" rx="10" fill="url(#mncKnbBg)" stroke="#22c55e" stroke-width="1.5"/>'
            . '<g transform="translate(13,11) rotate(-8 24 24)">'
            . '<rect x="0" y="0" width="44" height="44" rx="9" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.6"/>'
            . '<circle cx="13" cy="13" r="4" fill="#1e293b"/><circle cx="31" cy="13" r="4" fill="#1e293b"/>'
            . '<circle cx="22" cy="22" r="4" fill="#dc2626"/>'
            . '<circle cx="13" cy="31" r="4" fill="#1e293b"/><circle cx="31" cy="31" r="4" fill="#1e293b"/>'
            . '</g>'
            . '<g transform="translate(59,16) rotate(10 22 22)">'
            . '<rect x="0" y="0" width="42" height="42" rx="8.5" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.6"/>'
            . '<circle cx="12" cy="11" r="3.6" fill="#1e293b"/><circle cx="30" cy="11" r="3.6" fill="#1e293b"/>'
            . '<circle cx="12" cy="21" r="3.6" fill="#1e293b"/><circle cx="30" cy="21" r="3.6" fill="#1e293b"/>'
            . '<circle cx="12" cy="31" r="3.6" fill="#1e293b"/><circle cx="30" cy="31" r="3.6" fill="#1e293b"/>'
            . '</g>'
            . '</svg>';
    }

    /**
     * Rendert die komplette Frontend-Seite `?route=dicepoker`.
     *
     * @param array<string, mixed> $cfg
     * @param array<string, mixed>|null $activeGame
     * @param array<string, mixed>|null $lastFinishedGame
     * @param array<string, mixed>|null $viewGame
     */
    public static function renderFrontendPage(
        App $app,
        string $tab,
        string $period,
        array $cfg,
        ?array $activeGame,
        ?array $lastFinishedGame,
        ?array $viewGame,
        bool $canPlay,
        string $errorMsg = ''
    ): string {
        $e = static fn(mixed $v): string => Security::escape($v);
        $db = $app->db();
        $sc = $app->statusColors();
        $user = $app->auth()->user();
        $uid = $user !== null ? (int)$user['id'] : 0;
        $gStats = DicePokerService::getGlobalStats($db);
        $uStats = $uid > 0 ? DicePokerService::getUserStats($db, $uid) : null;
        $csrf = Security::csrfToken();
        $csrfField = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e($csrf) . '">';

        $tabs = [
            'overview' => 'Übersicht',
            'play' => 'Zum Spiel',
            'highscores' => 'Highscores',
            'stats' => 'Statistiken',
            'rules' => 'Spielregeln',
            'comments' => 'Kommentare',
        ];
        $popupOnClick = "window.open('index.php?route=dicepoker-popup','mncWürfelpokerPopup','width=980,height=770,resizable=yes,scrollbars=yes');return false;";
        $tabHtml = '<div class="mnc-kn-tabs">';
        foreach ($tabs as $tk => $tLbl) {
            $cls = $tab === $tk ? 'mnc-kn-tab is-active' : 'mnc-kn-tab';
            if ($tk === 'play') {
                $tabHtml .= '<a href="index.php?route=dicepoker-popup" target="_blank" rel="noopener" onclick="' . $popupOnClick . '" class="' . $cls . '">' . $e($tLbl) . '</a>';
            } else {
                $tabHtml .= '<a href="index.php?route=dicepoker&amp;tab=' . $tk . '" class="' . $cls . '">' . $e($tLbl) . '</a>';
            }
        }
        $canConfig = $user !== null && ($app->auth()->can('plugin.games_dicepoker') || $app->auth()->hasMinRole((string)$cfg['config_min_role']));
        if ($canConfig) {
            $cfgCls = $tab === 'config' ? 'mnc-kn-tab is-active' : 'mnc-kn-tab';
            $tabHtml .= '<a href="index.php?route=dicepoker&amp;tab=config" class="' . $cfgCls . '" style="margin-left:auto;display:inline-flex;align-items:center;gap:5px;">'
                . Icons::svg('settings', 13) . ' Konfiguration</a>';
        }
        $tabHtml .= '</div>';

        $topRec = $gStats['all_time_top'];
        $recBadge = is_array($topRec)
            ? 'Rekord: <strong>' . (int)$topRec['total_score'] . ' Pkt.</strong> (' . $e((string)$topRec['display_name']) . ')'
            : 'Noch kein Rekord';

        $body = '';
        if ($errorMsg !== '') {
            $body .= '<div class="mnc-alert mnc-alert-danger" style="margin:10px 14px 0;">' . $e($errorMsg) . '</div>';
        }

        if ($tab === 'overview') {
            $body .= self::renderOverviewLobby($app, $cfg, $canPlay);
        } elseif ($tab === 'play') {
            $body .= self::renderPlayTab($app, $cfg, $activeGame, $lastFinishedGame, $uStats, $canPlay, $csrf);
        } elseif ($tab === 'highscores') {
            $body .= self::renderHighscoresTab($app, $period, $viewGame);
        } elseif ($tab === 'stats') {
            $body .= self::renderStatsTab($app, $gStats, $uStats);
        } elseif ($tab === 'rules') {
            $body .= self::renderRulesTab($cfg);
        } elseif ($tab === 'config') {
            $body .= self::renderConfigTab($app, $cfg, $csrfField);
        } else {
            $body .= self::renderCommentsTab($app, $cfg, $csrfField);
        }

        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        $crumb = $tab === 'config'
            ? '<div class="mnc-kn-crumb">' . $e($siteName) . ' &raquo; <a href="index.php?route=dicepoker" style="color:inherit;">Würfelpoker</a> &raquo; <strong>Würfelpoker Einstellungen</strong></div>'
            : '<div class="mnc-kn-crumb">' . $e($siteName) . ' &raquo; Spiele &raquo; <strong>Würfelpoker</strong></div>';

        return self::frontendCss()
            . $crumb
            . '<section class="mnc-card mnc-kn-shell" style="padding:0;overflow:hidden;">'
            . ($tab === 'config' ? '' : '<div class="mnc-kn-banner">' . self::renderBannerSvg() . '</div>')
            . $tabHtml
            . '<div class="mnc-kn-body">' . $body . '</div>'
            . '</section>';
    }

    /**
     * 1:1 Frontend-Konfigurationsseite exakt nach Screenshot 14-20-58 (8 Einstellungszeilen + Fußleiste).
     *
     * @param array<string, mixed> $cfg
     */
    private static function renderConfigTab(App $app, array $cfg, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $roles = $app->roles()->all();
        $isClosed = !empty($cfg['closed']);
        $tpl = (string)($cfg['template'] ?? 'modern');
        $cm = (string)($cfg['confirm_mode'] ?? 'buttons');
        $bonusMax = (int)($cfg['bonus_five_kind_max'] ?? 900);
        $playRole = (string)($cfg['play_min_role'] ?? 'user');
        $cfgRole = (string)($cfg['config_min_role'] ?? 'admin');
        $dpt = is_array($cfg['day_points_table'] ?? null) ? $cfg['day_points_table'] : DicePokerService::defaultConfig()['day_points_table'];

        $bonusOpts = '';
        for ($i = 0; $i <= 9; $i++) {
            $val = $i * 100;
            $lbl = $i === 0 ? '0 zusätzliche (kein Bonus)' : ($i . ' zusätzliche (max ' . $val . ' Punkte Bonus)');
            $bonusOpts .= '<option value="' . $val . '"' . ($bonusMax === $val ? ' selected' : '') . '>' . $e($lbl) . '</option>';
        }

        $playRoleOpts = '';
        $cfgRoleOpts = '';
        foreach ($roles as $r) {
            $sl = (string)$r['slug'];
            $rl = (string)$r['label'];
            $playRoleOpts .= '<option value="' . $e($sl) . '"' . ($playRole === $sl ? ' selected' : '') . '>' . $e($rl) . '</option>';
            if ($sl !== 'guest') {
                $cfgRoleOpts .= '<option value="' . $e($sl) . '"' . ($cfgRole === $sl ? ' selected' : '') . '>' . $e($rl) . '</option>';
            }
        }

        $plCell = static fn(int $nr): string => '<label class="mnc-kn-pl-item"><span>Platz ' . $nr . ':</span><input type="number" name="pl_' . $nr . '" min="0" max="100" value="' . (int)($dpt[$nr] ?? (11 - $nr)) . '"></label>';

        return '<form method="post" action="index.php?route=dicepoker&amp;tab=config" style="margin:0;">'
            . $csrfField
            . '<input type="hidden" name="kn_action" value="save_config">'
            . '<table class="mnc-kn-cfg-tbl">'
            . '<tr>'
            . '<td class="mnc-kn-cfg-l"><strong>Status</strong><span>Legt fest ob das Spiel gesperrt oder offen ist.</span></td>'
            . '<td class="mnc-kn-cfg-r"><select name="game_status" size="2" class="mnc-kn-cfg-lb" style="min-width:210px;">'
            . '<option value="closed"' . ($isClosed ? ' selected' : '') . '>gesperrt</option>'
            . '<option value="open"' . (!$isClosed ? ' selected' : '') . '>offen</option>'
            . '</select></td>'
            . '</tr>'
            . '<tr>'
            . '<td class="mnc-kn-cfg-l"><strong>Template Spielblatt</strong><span>Welches Template soll für das Spielblatt benutzt werden?</span></td>'
            . '<td class="mnc-kn-cfg-r"><select name="template" class="mnc-kn-cfg-sel">'
            . '<option value="modern"' . ($tpl === 'modern' ? ' selected' : '') . '>Modern (Komfort-Spielfeld – Smaragd)</option>'
            . '<option value="classic"' . ($tpl === 'classic' ? ' selected' : '') . '>Klassisch (Hell &amp; Kompakt)</option>'
            . '<option value="dark"' . ($tpl === 'dark' ? ' selected' : '') . '>Dunkel (E-Sport Dark)</option>'
            . '</select></td>'
            . '</tr>'
            . '<tr>'
            . '<td class="mnc-kn-cfg-l"><strong>Eintragsbestätigung</strong><span>Wie soll die Bestätigung zum Eintragen eines Wurfes erfolgen?</span></td>'
            . '<td class="mnc-kn-cfg-r"><div class="mnc-kn-cfg-radios">'
            . '<label><input type="radio" name="confirm_mode" value="dialog"' . ($cm === 'dialog' ? ' checked' : '') . '> Abfragefenster - animiert</label>'
            . '<label><input type="radio" name="confirm_mode" value="buttons"' . ($cm === 'buttons' ? ' checked' : '') . '> Nur Buttons</label>'
            . '</div></td>'
            . '</tr>'
            . '<tr>'
            . '<td class="mnc-kn-cfg-l"><strong>Anzahl an Spielen pro Tag</strong><span>Legt fest ob die Anzahl an Spielen pro User und Tag begrenzt werden soll.</span></td>'
            . '<td class="mnc-kn-cfg-r"><input type="number" name="games_per_day" min="0" max="500" value="' . (int)$cfg['games_per_day'] . '" class="mnc-kn-cfg-num"> <span style="font-size:12px;"><strong>0</strong> für keine Begrenzung</span></td>'
            . '</tr>'
            . '<tr>'
            . '<td class="mnc-kn-cfg-l"><strong>Zusätzliche Würfelpoker</strong><span>Wie viele zusätzliche Würfelpoker sollen mit 100 Punkten belohnt werden?</span></td>'
            . '<td class="mnc-kn-cfg-r"><select name="bonus_five_kind_max" size="5" class="mnc-kn-cfg-lb" style="min-width:255px;">' . $bonusOpts . '</select></td>'
            . '</tr>'
            . '<tr>'
            . '<td class="mnc-kn-cfg-l"><strong>Status zum Spielen</strong><span>Welchen Benutzerstatus muss ein Besucher haben um spielen zu dürfen?<br>Gäste werden <strong>nicht</strong> in die Highscores eingetragen!!!!</span></td>'
            . '<td class="mnc-kn-cfg-r"><select name="play_min_role" size="5" class="mnc-kn-cfg-lb" style="min-width:190px;">' . $playRoleOpts . '</select></td>'
            . '</tr>'
            . '<tr>'
            . '<td class="mnc-kn-cfg-l"><strong>Status zum Konfigurieren</strong><span>Welchen Benutzerstatus muss ein Besucher haben um das Spiel konfigurieren zu dürfen?</span></td>'
            . '<td class="mnc-kn-cfg-r"><select name="config_min_role" size="5" class="mnc-kn-cfg-lb" style="min-width:190px;">' . $cfgRoleOpts . '</select></td>'
            . '</tr>'
            . '<tr>'
            . '<td class="mnc-kn-cfg-l"><strong>Tagespunkte der ersten zehn</strong><span>Legt fest wie viele Punkte die jeweiligen Platzierungen ergeben.<br>Die Punkte werden für die Ermittlung der Tages- &amp; Monatslisten genutzt.</span></td>'
            . '<td class="mnc-kn-cfg-r"><div class="mnc-kn-pl-grid">'
            . $plCell(1) . $plCell(2) . $plCell(3)
            . $plCell(4) . $plCell(5) . $plCell(6)
            . $plCell(7) . $plCell(8) . '<div></div>'
            . $plCell(9) . $plCell(10) . '<div></div>'
            . '</div></td>'
            . '</tr>'
            . '</table>'
            . '<div class="mnc-kn-cfg-foot">'
            . '<a href="index.php?route=dicepoker" class="mnc-btn mnc-btn-secondary">Abbrechen</a>'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">Änderungen speichern</button>'
            . '</div>'
            . '</form>'
            . '<script>(function(){document.querySelectorAll("select.mnc-kn-cfg-lb").forEach(function(s){var o=s.options[s.selectedIndex];if(o&&o.scrollIntoView){try{o.scrollIntoView({block:"nearest"});}catch(e){}}});})();</script>';
    }

    /**
     * Scharfes Clean-Room-SVG-Titelbanner im 1:1-Stil (Würfelbecher + Titel Würfelpoker + 2 Würfel).
     */
    private static function renderBannerSvg(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 72" width="100%" height="72" preserveAspectRatio="xMidYMid meet" aria-label="Würfelpoker" style="display:block;max-width:640px;margin:0 auto;">'
            . '<g transform="translate(115,10) rotate(-14 26 26)">'
            . '<rect x="0" y="6" width="50" height="36" rx="10" fill="#8b4513" stroke="#451a03" stroke-width="2"/>'
            . '<ellipse cx="48" cy="24" rx="8" ry="17" fill="#5c2d0c" stroke="#451a03" stroke-width="1.8"/>'
            . '<ellipse cx="49" cy="24" rx="5" ry="13" fill="#291204"/>'
            . '<rect x="6" y="10" width="32" height="8" rx="4" fill="rgba(255,255,255,0.22)"/>'
            . '</g>'
            . '<text x="316" y="49" text-anchor="middle" font-size="36" font-weight="900" fill="#ffffff" stroke="#0f3d21" stroke-width="1.6" font-family="Trebuchet MS,Verdana,Arial,sans-serif" letter-spacing="0.5">Würfelpoker</text>'
            . '<g transform="translate(454,18) rotate(-12 16 16)">'
            . '<rect x="0" y="0" width="32" height="32" rx="6.5" fill="#ffffff" stroke="#94a3b8" stroke-width="1.5"/>'
            . '<circle cx="9" cy="9" r="3" fill="#1e293b"/><circle cx="23" cy="9" r="3" fill="#1e293b"/>'
            . '<circle cx="16" cy="16" r="3" fill="#dc2626"/>'
            . '<circle cx="9" cy="23" r="3" fill="#1e293b"/><circle cx="23" cy="23" r="3" fill="#1e293b"/>'
            . '</g>'
            . '<g transform="translate(492,24) rotate(14 15 15)">'
            . '<rect x="0" y="0" width="30" height="30" rx="6" fill="#f8fafc" stroke="#94a3b8" stroke-width="1.5"/>'
            . '<circle cx="8.5" cy="8.5" r="2.7" fill="#1e293b"/><circle cx="21.5" cy="8.5" r="2.7" fill="#1e293b"/>'
            . '<circle cx="8.5" cy="15" r="2.7" fill="#1e293b"/><circle cx="21.5" cy="15" r="2.7" fill="#1e293b"/>'
            . '<circle cx="8.5" cy="21.5" r="2.7" fill="#1e293b"/><circle cx="21.5" cy="21.5" r="2.7" fill="#1e293b"/>'
            . '</g>'
            . '</svg>';
    }

    /**
     * 1:1 Lobby-Übersicht nach Screenshot 14-09-59 (Begrüßung, Tagesstatus & 2×4 Kachel-Menü).
     *
     * @param array<string, mixed> $cfg
     */
    private static function renderOverviewLobby(App $app, array $cfg, bool $canPlay): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $db = $app->db();
        $sc = $app->statusColors();
        $user = $app->auth()->user();
        $uid = $user !== null ? (int)$user['id'] : 0;
        $uName = $user !== null ? (string)$user['username'] : 'Gast';

        $myToday = DicePokerService::countUserGamesToday($db, $uid);
        $myMonth = DicePokerService::countUserGamesThisMonth($db, $uid);
        $allToday = DicePokerService::countAllGamesToday($db);
        $activeNow = DicePokerService::listActivePlayersNow($db);
        $comCount = DicePokerService::countComments($db);
        $maxPerDay = (int)($cfg['games_per_day'] ?? 0);
        $bonusMax = (int)($cfg['bonus_five_kind_max'] ?? 900);

        $limitLine = $maxPerDay === 0
            ? 'Anhand der Einstellungen des Spieles kannst Du heute <strong>unbegrenzt</strong> spielen.'
            : 'Anhand der Einstellungen des Spieles kannst Du heute noch <strong>' . max(0, $maxPerDay - $myToday) . ' von ' . $maxPerDay . '</strong> Spielen spielen.';

        if ($activeNow === []) {
            $activeNowHtml = 'Niemand';
        } else {
            $parts = [];
            foreach ($activeNow as $ap) {
                $parts[] = $sc->renderUsername((string)$ap['display_name'], (string)$ap['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$ap['user_id'], !empty($ap['is_main_admin']));
            }
            $activeNowHtml = count($activeNow) . ' (' . implode(', ', $parts) . ')';
        }

        $intro = '<div class="mnc-kn-lobby-intro">'
            . '<div style="font-weight:700;margin-bottom:8px;">Hallo ' . $e($uName) . '</div>'
            . '<div>Deine bisherige Anzahl an Spielen des heutigen Tages: <strong>' . $myToday . '</strong></div>'
            . '<div>' . $limitLine . '</div>'
            . '<div>Der Bonus für zusätzliche 5er-Paschs liegt bei maximal <strong>' . $bonusMax . '</strong> Punkten.</div>'
            . '<div style="margin-top:10px;">Gesamtanzahl an heutigen Spielen: <strong>' . $allToday . '</strong></div>'
            . '<div>Anzahl an Spielern im Moment: ' . $activeNowHtml . '</div>'
            . '</div>';

        $tile = static function (string $href, string $iconSvg, string $title, string $sub, bool $newTab = false, string $rowClass = '', string $onClick = ''): string {
            $tgt = $newTab ? ' target="_blank" rel="noopener"' : '';
            $oc = $onClick !== '' ? ' onclick="' . $onClick . '"' : '';
            return '<a href="' . $href . '"' . $tgt . $oc . ' class="mnc-kn-tile ' . $rowClass . '">'
                . '<span class="mnc-kn-tile-ico">' . $iconSvg . '</span>'
                . '<span class="mnc-kn-tile-txt"><strong>' . $title . '</strong><span>' . $sub . '</span></span>'
                . '</a>';
        };

        $myMonthUrl = $uid > 0 ? 'index.php?route=dicepoker&amp;tab=highscores&amp;period=my_month' : 'index.php?route=dicepoker&amp;tab=highscores&amp;period=month';
        $monthLabel = date('m / Y');
        $popupJs = "window.open('index.php?route=dicepoker-popup','mncWürfelpokerPopup','width=980,height=770,resizable=yes,scrollbars=yes');return false;";

        $grid = '<div class="mnc-kn-lobby-grid">'
            . $tile('index.php?route=dicepoker-popup', self::renderDieSvg(5, false, 30), 'Zum Spiel', 'Öffnet ein neues Fenster', true, 'is-alt', $popupJs)
            . $tile($myMonthUrl, Icons::svg('user', 28), 'Deine Spiele diesen Monat: ' . $myMonth, 'Nur die Spiele von ' . $monthLabel, false, 'is-alt')
            . $tile('index.php?route=dicepoker&amp;tab=stats', Icons::svg('bar-chart', 28), 'Statistiken', 'Ein paar Zahlen zum Spiel')
            . $tile('index.php?route=dicepoker&amp;tab=comments', Icons::svg('message-square', 28), 'Kommentare zum Spiel: ' . $comCount, 'Zu den Kommentaren')
            . $tile('index.php?route=dicepoker&amp;tab=highscores&amp;period=today', Icons::svg('calendar', 28), 'Zur Tagesübersicht', 'Zeigt die besten Ergebnisse jedes Spielers des heutigen Tages', false, 'is-alt')
            . $tile('index.php?route=dicepoker&amp;tab=highscores&amp;period=daypoints_month', Icons::svg('calendar', 28), 'Monatliche Tagessieger', 'Zeigt die Tagessieger der jeweiligen Monate', false, 'is-alt')
            . $tile('index.php?route=dicepoker&amp;tab=rules', Icons::svg('book', 28), 'Spielregeln', 'Wie funktioniert das Spiel eigentlich');

        $canConfig = $user !== null && ($app->auth()->can('plugin.games_dicepoker') || $app->auth()->hasMinRole((string)$cfg['config_min_role']));
        if ($canConfig) {
            $grid .= $tile('index.php?route=dicepoker&amp;tab=config', Icons::svg('settings', 28), 'Zur Konfiguration', 'Einstellungen des Spieles');
        } else {
            $grid .= $tile('index.php?route=dicepoker&amp;tab=highscores&amp;period=all', Icons::svg('star', 28), 'Ewige Bestenliste', 'Alle All-Time-Rekorde ansehen');
        }
        $grid .= '</div>';

        return $intro . $grid;
    }

    /**
     * @param array<string, mixed> $cfg
     * @param array<string, mixed>|null $game
     * @param array<string, mixed>|null $lastFinished
     * @param array<string, mixed>|null $uStats
     */
    private static function renderPlayTab(
        App $app,
        array $cfg,
        ?array $game,
        ?array $lastFinished,
        ?array $uStats,
        bool $canPlay,
        string $csrf
    ): string {
        $e = static fn(mixed $v): string => Security::escape($v);

        if (!empty($cfg['closed'])) {
            return '<div class="mnc-alert mnc-alert-warning">Würfelpoker ist derzeit vorübergehend geschlossen. Highscores und Statistiken bleiben weiterhin einsehbar.</div>';
        }
        if (!$canPlay) {
            return '<div class="mnc-kn-guest-box">'
                . '<div style="margin-bottom:10px;">' . self::renderWidgetEmblem() . '</div>'
                . '<h2 style="margin:0 0 6px;font-size:16px;">Anmelden &amp; Mitwürfeln!</h2>'
                . '<p class="mnc-muted" style="margin:0 0 12px;">Melde dich an, um deine eigenen Würfelpoker-Runden zu spielen und in die ewige Bestenliste einzutragen.</p>'
                . '<a href="index.php?route=login" class="mnc-btn mnc-btn-primary">Jetzt anmelden</a> '
                . '<a href="index.php?route=dicepoker&amp;tab=highscores" class="mnc-btn mnc-btn-secondary">Highscores ansehen</a>'
                . '</div>';
        }

        $out = '';

        // Feier-Banner nach abgeschlossener Runde
        if (is_array($lastFinished) && $game === null) {
            $tot = (int)($lastFinished['total_score'] ?? 0);
            $out .= '<div class="mnc-kn-finish-banner">'
                . '<div style="font-size:13px;font-weight:700;color:#14532d;text-transform:uppercase;letter-spacing:.05em;">Runde abgeschlossen!</div>'
                . '<div style="font-size:28px;font-weight:800;color:#15803d;margin:4px 0;">' . $tot . ' Punkte</div>'
                . '<div style="font-size:12.5px;color:#334155;margin-bottom:10px;">Oben: ' . (int)$lastFinished['top_total']
                . ' (Bonus: ' . (int)$lastFinished['top_bonus'] . ') · Unten: ' . (int)$lastFinished['sum_bottom']
                . ((int)$lastFinished['bonus_five_kind'] > 0 ? ' · Zusatz-5er-Pasch: +' . (int)$lastFinished['bonus_five_kind'] : '') . '</div>'
                . '<form method="post" action="index.php?route=dicepoker" style="display:inline-flex;gap:8px;flex-wrap:wrap;justify-content:center;">'
                . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e($csrf) . '">'
                . '<input type="hidden" name="kn_action" value="new_game">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary">Neue Runde starten</button>'
                . '<a href="index.php?route=dicepoker&amp;tab=highscores&amp;view_game=' . (int)$lastFinished['id'] . '" class="mnc-btn mnc-btn-secondary">Spielzettel ansehen</a>'
                . '</form>'
                . '</div>';
            return $out;
        }

        if (!is_array($game)) {
            $out .= '<div class="mnc-kn-guest-box">'
                . '<div style="margin-bottom:10px;">' . self::renderWidgetEmblem() . '</div>'
                . '<h2 style="margin:0 0 6px;font-size:16px;">Bereit für eine neue Runde Würfelpoker?</h2>'
                . ($uStats !== null && (int)$uStats['games'] > 0
                    ? '<p class="mnc-muted" style="margin:0 0 12px;">Deine Bestleistung: <strong>' . (int)$uStats['best'] . ' Punkte</strong> · Gespielt: ' . (int)$uStats['games'] . '× · Schnitt: Ø ' . number_format((float)$uStats['avg'], 1, ',', '.') . '</p>'
                    : '<p class="mnc-muted" style="margin:0 0 12px;">5 Würfel, 3 Würfe pro Zug, 13 Felder – knacke den Community-Rekord!</p>')
                . '<form method="post" action="index.php?route=dicepoker">'
                . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e($csrf) . '">'
                . '<input type="hidden" name="kn_action" value="new_game">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary" style="font-size:14px;padding:8px 18px;">Neue Runde starten</button>'
                . '</form>'
                . '</div>';
            return $out;
        }

        $dice = json_decode((string)($game['dice_json'] ?? '[]'), true);
        if (!is_array($dice) || count($dice) !== 5) {
            $dice = [0, 0, 0, 0, 0];
        }
        $held = json_decode((string)($game['held_json'] ?? '[0,0,0,0,0]'), true);
        if (!is_array($held) || count($held) !== 5) {
            $held = [0, 0, 0, 0, 0];
        }
        $rollsUsed = (int)($game['rolls_used'] ?? 0);
        $eval = $rollsUsed > 0 ? DicePokerService::evaluateRoll($dice, $game, $cfg) : ['scores' => [], 'is_five_kind' => false, 'bonus_five_kind_award' => 0];
        $possible = $eval['scores'];

        $filledCount = 0;
        foreach (DicePokerService::FIELDS as $fk => $_) {
            if ($game[$fk] !== null) {
                $filledCount++;
            }
        }

        // Persönliche Mini-Statistikzeile
        $statStrip = '<div class="mnc-kn-userstrip">'
            . '<span>Runde <strong>' . ($filledCount + 1) . ' / 13</strong></span>'
            . '<span>Aktuell: <strong id="mncKnLiveTotal">' . (int)$game['total_score'] . ' Pkt.</strong></span>'
            . ($uStats !== null ? '<span>Dein Rekord: <strong>' . (int)$uStats['best'] . ' Pkt.</strong> (' . (int)$uStats['games'] . ' Spiele)</span>' : '')
            . '<label style="margin-left:auto;display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-size:11.5px;"><input type="checkbox" id="mncKnSoundToggle" checked> Würfel-Sound</label>'
            . '</div>';

        // Würfel-Arena
        $diceBtns = '';
        for ($i = 0; $i < 5; $i++) {
            $dv = (int)$dice[$i];
            $isH = $rollsUsed > 0 && !empty($held[$i]);
            $diceBtns .= '<button type="button" class="mnc-kn-die-btn' . ($isH ? ' is-held' : '') . '" data-idx="' . $i . '" data-val="' . $dv . '" ' . ($rollsUsed === 0 ? 'disabled' : '') . '>'
                . '<span class="mnc-kn-die-svg">' . self::renderDieSvg($dv, $isH, 58) . '</span>'
                . '<span class="mnc-kn-die-tag">' . ($isH ? 'GEHALTEN' : ($rollsUsed > 0 ? 'Halten' : 'Bereit')) . '</span>'
                . '<input type="hidden" name="held[' . $i . ']" value="' . ($isH ? '1' : '0') . '" class="mnc-kn-held-input">'
                . '</button>';
        }

        $dicepokerBanner = !empty($eval['is_five_kind'])
            ? '<div class="mnc-kn-yay" id="mncKnYay">5ER-PASCH! ' . ((int)$eval['bonus_five_kind_award'] > 0 ? '(+100 Zusatz-5er-Pasch-Bonus!)' : '(50 Punkte verfügbar!)') . '</div>'
            : '<div class="mnc-kn-yay" id="mncKnYay" style="display:none;"></div>';

        $arena = '<div class="mnc-kn-arena">'
            . $dicepokerBanner
            . '<form id="mncKnRollForm" method="post" action="index.php?route=dicepoker">'
            . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e($csrf) . '">'
            . '<input type="hidden" name="kn_action" value="roll">'
            . '<div class="mnc-kn-dice-row" id="mncKnDiceRow">' . $diceBtns . '</div>'
            . '<div class="mnc-kn-controls">'
            . '<button type="submit" id="mncKnRollBtn" class="mnc-btn mnc-btn-primary mnc-kn-roll-btn"' . ($rollsUsed >= 3 ? ' disabled' : '') . '>'
            . ($rollsUsed === 0 ? 'Würfeln (1 / 3)' : ($rollsUsed < 3 ? 'Nochmal würfeln (' . ($rollsUsed + 1) . ' / 3)' : 'Alle 3 Würfe verbraucht – Feld wählen!'))
            . '</button>'
            . '<span class="mnc-kn-roll-hint" id="mncKnRollHint">'
            . ($rollsUsed === 0 ? 'Klicke auf „Würfeln“, um den Zug zu starten.' : ($rollsUsed < 3 ? 'Klicke Würfel an, um sie zu halten – oder trage direkt unten Punkte ein.' : 'Wähle jetzt ein freies Feld im Spielzettel aus.'))
            . '</span>'
            . '</div>'
            . '</form>'
            . '</div>';

        // 2-Spalten-Spielzettel (Oben / Unten)
        $renderRow = static function (string $fk, array $meta) use ($game, $rollsUsed, $possible, $csrf, $e): string {
            $val = $game[$fk];
            $isFilled = $val !== null;
            if ($isFilled) {
                $ctrl = '<span class="mnc-kn-val-locked">' . (int)$val . '</span>';
            } elseif ($rollsUsed > 0) {
                $pot = (int)($possible[$fk] ?? 0);
                $btnCls = $pot > 0 ? 'mnc-kn-pick-btn is-pos' : 'mnc-kn-pick-btn is-zero';
                $btnLbl = $pot > 0 ? ('+' . $pot . ' Pkt.') : 'Streichen (0)';
                $ctrl = '<form method="post" action="index.php?route=dicepoker" class="mnc-kn-score-form" data-field="' . $fk . '" style="margin:0;">'
                    . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e($csrf) . '">'
                    . '<input type="hidden" name="kn_action" value="score">'
                    . '<input type="hidden" name="field" value="' . $fk . '">'
                    . '<button type="submit" class="' . $btnCls . '">' . $btnLbl . '</button>'
                    . '</form>';
            } else {
                $ctrl = '<span class="mnc-muted" style="font-size:11.5px;">—</span>';
            }
            return '<tr class="' . ($isFilled ? 'is-filled' : 'is-open') . '" data-field-row="' . $fk . '">'
                . '<td><strong>' . $e($meta['label']) . '</strong><div class="mnc-kn-fhint">' . $e($meta['hint']) . '</div></td>'
                . '<td style="text-align:right;width:126px;">' . $ctrl . '</td>'
                . '</tr>';
        };

        $topRows = '';
        $botRows = '';
        foreach (DicePokerService::FIELDS as $fk => $meta) {
            if ($meta['block'] === 'top') {
                $topRows .= $renderRow($fk, $meta);
            } else {
                $botRows .= $renderRow($fk, $meta);
            }
        }

        $needForBonus = max(0, 63 - (int)$game['sum_top']);
        $topRows .= '<tr class="mnc-kn-sumrow"><td>Zwischensumme Oben</td><td style="text-align:right;" id="mncKnSumTop">' . (int)$game['sum_top'] . '</td></tr>'
            . '<tr class="mnc-kn-sumrow"><td>Bonus ab 63 <span class="mnc-muted" style="font-weight:400;">(' . ($needForBonus === 0 ? 'erreicht!' : 'noch ' . $needForBonus) . ')</span></td><td style="text-align:right;" id="mncKnTopBonus">' . ((int)$game['top_bonus'] > 0 ? '+35' : '0') . '</td></tr>'
            . '<tr class="mnc-kn-totrow"><td>Gesamt Oben</td><td style="text-align:right;" id="mncKnTopTotal">' . (int)$game['top_total'] . '</td></tr>';

        $botRows .= '<tr class="mnc-kn-sumrow"><td>Zusatz-5er-Pasch-Bonus <span class="mnc-muted" style="font-weight:400;">(max. ' . (int)$cfg['bonus_five_kind_max'] . ')</span></td><td style="text-align:right;" id="mncKnBonusKn">' . (int)$game['bonus_five_kind'] . '</td></tr>'
            . '<tr class="mnc-kn-sumrow"><td>Gesamt Unten</td><td style="text-align:right;" id="mncKnSumBot">' . (int)$game['sum_bottom'] . '</td></tr>'
            . '<tr class="mnc-kn-totrow"><td>GESAMTPUNKTZAHL</td><td style="text-align:right;font-size:15px;" id="mncKnGrandTotal">' . (int)$game['total_score'] . '</td></tr>';

        $sheet = '<div class="mnc-kn-sheet-grid">'
            . '<div class="mnc-kn-sheet-col"><div class="mnc-kn-col-head">Oberer Block</div><table class="mnc-kn-table">' . $topRows . '</table></div>'
            . '<div class="mnc-kn-sheet-col"><div class="mnc-kn-col-head">Unterer Block</div><table class="mnc-kn-table">' . $botRows . '</table></div>'
            . '</div>';

        $foot = '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-top:12px;">'
            . '<span class="mnc-muted" style="font-size:11.5px;">Spielstand #' . (int)$game['id'] . ' wird automatisch nach jedem Zug gespeichert.</span>'
            . '<form method="post" action="index.php?route=dicepoker" onsubmit="return confirm(\'Laufendes Spiel wirklich abbrechen und neu starten?\');">'
            . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e($csrf) . '">'
            . '<input type="hidden" name="kn_action" value="abort">'
            . '<button type="submit" class="mnc-btn mnc-btn-secondary" style="font-size:11.5px;padding:4px 10px;">Spiel abbrechen &amp; neu starten</button>'
            . '</form>'
            . '</div>';

        $js = self::playScript($csrf);
        return $statStrip . $arena . $sheet . $foot . $js;
    }

    /** @param array<string, mixed>|null $viewGame */
    private static function renderHighscoresTab(App $app, string $period, ?array $viewGame): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $db = $app->db();
        $sc = $app->statusColors();

        $periods = [
            'today' => 'Heute',
            'month' => 'Dieser Monat',
            'year' => 'Dieses Jahr',
            'all' => 'Ewige Bestenliste',
            'daypoints' => 'Tagespunkte (Gesamt)',
            'daypoints_month' => 'Monatliche Tagessieger',
        ];
        if ($app->auth()->check()) {
            $periods['my_month'] = 'Meine Spiele (' . date('m/Y') . ')';
        }
        $pills = '<div class="mnc-kn-pills">';
        foreach ($periods as $pk => $pLbl) {
            $cls = $period === $pk ? 'mnc-kn-ppill is-active' : 'mnc-kn-ppill';
            $pills .= '<a href="index.php?route=dicepoker&amp;tab=highscores&amp;period=' . $pk . '" class="' . $cls . '">' . $e($pLbl) . '</a>';
        }
        $pills .= '</div>';

        $detailBox = '';
        if (is_array($viewGame)) {
            $detailBox = self::renderGameSheetModal($app, $viewGame, $period);
        }

        if ($period === 'daypoints' || $period === 'daypoints_month') {
            $rows = DicePokerService::getDayPointsRanking($db, $period === 'daypoints_month', 40);
            $tr = '';
            foreach ($rows as $idx => $r) {
                $rk = $idx + 1;
                $medal = match ($rk) { 1 => '🥇', 2 => '🥈', 3 => '🥉', default => '#' . $rk };
                $uHtml = $sc->renderUsername((string)$r['display_name'], (string)$r['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$r['user_id'], !empty($r['is_main_admin']));
                $tr .= '<tr>'
                    . '<td style="width:52px;font-weight:700;">' . $medal . '</td>'
                    . '<td>' . $uHtml . '</td>'
                    . '<td><strong style="color:#15803d;">' . (int)$r['points_sum'] . ' Pkt.</strong></td>'
                    . '<td>' . (int)$r['scored_days'] . ' Tage</td>'
                    . '<td>' . (int)$r['best_score'] . ' Pkt.</td>'
                    . '</tr>';
            }
            $table = '<div style="overflow-x:auto;"><table class="mnc-kn-htable">'
                . '<thead><tr><th>Platz</th><th>Spieler</th><th>Tagespunkte</th><th>Gewertete Tage</th><th>Bestspiel</th></tr></thead>'
                . '<tbody>' . ($tr !== '' ? $tr : '<tr><td colspan="5" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine Tagespunkte in diesem Zeitraum.</td></tr>') . '</tbody>'
                . '</table></div>';
            return $pills . $detailBox . $table;
        }

        $rows = $period === 'my_month'
            ? DicePokerService::getUserMonthGames($db, $app->auth()->id(), 100)
            : DicePokerService::getHighscores($db, $period, 50);
        $tr = '';
        foreach ($rows as $idx => $r) {
            $rk = $idx + 1;
            $medal = match ($rk) { 1 => '🥇', 2 => '🥈', 3 => '🥉', default => '#' . $rk };
            $uHtml = $sc->renderUsername((string)$r['display_name'], (string)$r['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$r['user_id'], !empty($r['is_main_admin']));
            $knInfo = ((int)$r['f_five_kind'] === 50 ? '50' : '0')
                . ((int)$r['bonus_five_kind'] > 0 ? ' <span style="color:#15803d;font-weight:700;">(+' . (int)$r['bonus_five_kind'] . ')</span>' : '');
            $tr .= '<tr>'
                . '<td style="width:52px;font-weight:700;">' . $medal . '</td>'
                . '<td>' . $uHtml . '</td>'
                . '<td><strong style="color:#15803d;font-size:13.5px;">' . (int)$r['total_score'] . '</strong></td>'
                . '<td>' . ((int)$r['top_bonus'] > 0 ? '+35' : '—') . '</td>'
                . '<td>' . $knInfo . '</td>'
                . '<td style="white-space:nowrap;">' . ((int)$r['finished_at'] > 0 ? date('d.m.Y H:i', (int)$r['finished_at']) : '—') . '</td>'
                . '<td style="text-align:right;"><a href="index.php?route=dicepoker&amp;tab=highscores&amp;period=' . $e($period) . '&amp;view_game=' . (int)$r['id'] . '" class="mnc-kn-linkbtn">Spielzettel</a></td>'
                . '</tr>';
        }

        $table = '<div style="overflow-x:auto;"><table class="mnc-kn-htable">'
            . '<thead><tr><th>Platz</th><th>Spieler</th><th>Punkte</th><th>Bonus</th><th>5er-Pasch</th><th>Datum</th><th></th></tr></thead>'
            . '<tbody>' . ($tr !== '' ? $tr : '<tr><td colspan="7" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine abgeschlossenen Spiele in diesem Zeitraum.</td></tr>') . '</tbody>'
            . '</table></div>';

        return $pills . $detailBox . $table;
    }

    /** @param array<string, mixed> $g */
    private static function renderGameSheetModal(App $app, array $g, string $period): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $uHtml = $sc->renderUsername((string)$g['display_name'], (string)$g['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$g['user_id'], !empty($g['is_main_admin']));

        $top = '';
        $bot = '';
        foreach (DicePokerService::FIELDS as $fk => $meta) {
            $val = $g[$fk] !== null ? (string)(int)$g[$fk] : '—';
            $row = '<tr><td>' . $e($meta['label']) . '</td><td style="text-align:right;font-weight:700;">' . $val . '</td></tr>';
            if ($meta['block'] === 'top') {
                $top .= $row;
            } else {
                $bot .= $row;
            }
        }
        $top .= '<tr class="mnc-kn-sumrow"><td>Zwischensumme / Bonus</td><td style="text-align:right;">' . (int)$g['sum_top'] . ' + ' . (int)$g['top_bonus'] . ' = <strong>' . (int)$g['top_total'] . '</strong></td></tr>';
        $bot .= '<tr class="mnc-kn-sumrow"><td>Zusatz-5er-Pasch</td><td style="text-align:right;">+' . (int)$g['bonus_five_kind'] . '</td></tr>'
            . '<tr class="mnc-kn-totrow"><td>Gesamtpunktzahl</td><td style="text-align:right;">' . (int)$g['total_score'] . ' Pkt.</td></tr>';

        return '<div class="mnc-kn-detail-card">'
            . '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">'
            . '<div><strong>Spielzettel #' . (int)$g['id'] . '</strong> · ' . $uHtml . ' · <span class="mnc-muted">' . ((int)$g['finished_at'] > 0 ? date('d.m.Y H:i', (int)$g['finished_at']) : '') . '</span></div>'
            . '<a href="index.php?route=dicepoker&amp;tab=highscores&amp;period=' . $e($period) . '" class="mnc-kn-linkbtn">✕ Schließen</a>'
            . '</div>'
            . '<div class="mnc-kn-sheet-grid">'
            . '<table class="mnc-kn-table">' . $top . '</table>'
            . '<table class="mnc-kn-table">' . $bot . '</table>'
            . '</div>'
            . '</div>';
    }

    /**
     * @param array<string, mixed> $gStats
     * @param array<string, mixed>|null $uStats
     */
    private static function renderStatsTab(App $app, array $gStats, ?array $uStats): string
    {
        $sc = $app->statusColors();
        $kpis = '<div class="mnc-kn-kpis">'
            . '<div class="mnc-kn-kpi"><span>Spiele gesamt</span><strong>' . number_format((int)$gStats['total_games'], 0, ',', '.') . '</strong></div>'
            . '<div class="mnc-kn-kpi"><span>Aktive Spieler</span><strong>' . (int)$gStats['total_players'] . '</strong></div>'
            . '<div class="mnc-kn-kpi"><span>Höchste Punktzahl</span><strong style="color:#15803d;">' . (int)$gStats['max_score'] . '</strong></div>'
            . '<div class="mnc-kn-kpi"><span>Community-Schnitt</span><strong>Ø ' . number_format((float)$gStats['avg_score'], 1, ',', '.') . '</strong></div>'
            . '<div class="mnc-kn-kpi"><span>Würfel-Würfelpoker (50)</span><strong>' . number_format((int)$gStats['total_five_kinds'], 0, ',', '.') . '</strong></div>'
            . '</div>';

        $myBox = '';
        if ($uStats !== null && (int)$uStats['games'] > 0) {
            $myBox = '<div class="mnc-kn-mybox">'
                . '<strong>Deine persönliche Bilanz:</strong> '
                . number_format((int)$uStats['games'], 0, ',', '.') . ' Spiele · Bestleistung <strong>' . (int)$uStats['best'] . ' Pkt.</strong> · Schnitt Ø ' . number_format((float)$uStats['avg'], 1, ',', '.')
                . ' · Würfelpoker: ' . (int)$uStats['five_kinds'] . ' · Tagespunkte: ' . (int)$uStats['day_points']
                . '</div>';
        }

        $mostRows = '';
        foreach ($gStats['most_games'] as $idx => $r) {
            $uHtml = $sc->renderUsername((string)$r['display_name'], (string)$r['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$r['user_id'], !empty($r['is_main_admin']));
            $mostRows .= '<tr><td>#' . ($idx + 1) . '</td><td>' . $uHtml . '</td><td><strong>' . number_format((int)$r['games_cnt'], 0, ',', '.') . '</strong></td><td>' . (int)$r['best_score'] . '</td><td>Ø ' . number_format((float)$r['avg_score'], 1, ',', '.') . '</td><td>' . (int)$r['dicepoker_cnt'] . '</td></tr>';
        }

        $avgRows = '';
        foreach ($gStats['best_avg'] as $idx => $r) {
            $uHtml = $sc->renderUsername((string)$r['display_name'], (string)$r['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$r['user_id'], !empty($r['is_main_admin']));
            $avgRows .= '<tr><td>#' . ($idx + 1) . '</td><td>' . $uHtml . '</td><td><strong style="color:#15803d;">Ø ' . number_format((float)$r['avg_score'], 1, ',', '.') . '</strong></td><td>' . (int)$r['best_score'] . '</td><td>' . number_format((int)$r['games_cnt'], 0, ',', '.') . '</td></tr>';
        }

        return $kpis . $myBox
            . '<div class="mnc-kn-sheet-grid" style="margin-top:12px;">'
            . '<div class="mnc-kn-sheet-col"><div class="mnc-kn-col-head">Meiste abgeschlossene Spiele</div>'
            . '<table class="mnc-kn-htable"><thead><tr><th>#</th><th>Spieler</th><th>Spiele</th><th>Best</th><th>Schnitt</th><th>5er-Pasch</th></tr></thead><tbody>'
            . ($mostRows !== '' ? $mostRows : '<tr><td colspan="6" class="mnc-muted">Noch keine Daten.</td></tr>') . '</tbody></table></div>'
            . '<div class="mnc-kn-sheet-col"><div class="mnc-kn-col-head">Bester Punkteschnitt (ab 3 Spielen)</div>'
            . '<table class="mnc-kn-htable"><thead><tr><th>#</th><th>Spieler</th><th>Schnitt</th><th>Best</th><th>Spiele</th></tr></thead><tbody>'
            . ($avgRows !== '' ? $avgRows : '<tr><td colspan="5" class="mnc-muted">Mindestens 3 Spiele je Spieler benötigt.</td></tr>') . '</tbody></table></div>'
            . '</div>';
    }

    /** @param array<string, mixed> $cfg */
    private static function renderRulesTab(array $cfg): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $rows = '';
        foreach (DicePokerService::FIELDS as $meta) {
            $rows .= '<tr><td><strong>' . $e($meta['label']) . '</strong></td><td>' . ($meta['block'] === 'top' ? 'Oberer Block' : 'Unterer Block') . '</td><td>' . $e($meta['hint']) . '</td></tr>';
        }
        $dpt = is_array($cfg['day_points_table'] ?? null) ? $cfg['day_points_table'] : [];
        $dpStr = [];
        for ($i = 1; $i <= 10; $i++) {
            $dpStr[] = 'Platz ' . $i . ': <strong>' . (int)($dpt[$i] ?? 0) . '</strong>';
        }

        return '<div style="line-height:1.55;font-size:13px;">'
            . '<h2 style="margin:0 0 8px;font-size:15px;">So wird Würfelpoker gespielt</h2>'
            . '<ul style="margin:0 0 14px;padding-left:18px;">'
            . '<li>Jede Runde besteht aus <strong>13 Zügen</strong> (für jedes Wertungsfeld genau ein Eintrag).</li>'
            . '<li>Pro Zug darfst du bis zu <strong>3× würfeln</strong>. Nach dem 1. und 2. Wurf kannst du beliebige Würfel per Klick <strong>halten</strong> und nur die restlichen erneut würfeln.</li>'
            . '<li><strong>Oberer Bonus:</strong> Erreichst du im oberen Block (1er bis 6er) mindestens <strong>63 Punkte</strong>, erhältst du automatisch <strong>+35 Bonuspunkte</strong>.</li>'
            . '<li><strong>Zusatz-5er-Pasch &amp; Joker:</strong> Hast du bereits einen Würfelpoker (50 Pkt.) eingetragen und würfelst erneut 5 gleiche Zahlen, bekommst du automatisch <strong>+100 Zusatz-5er-Pasch-Punkte</strong> (bis max. ' . (int)$cfg['bonus_five_kind_max'] . ' Pkt.) und darfst Full House / Straßen als Joker voll werten.</li>'
            . '<li><strong>Tagespunkte:</strong> Die besten 10 Spieler jedes Tages erhalten Tagespunkte (' . implode(' · ', $dpStr) . ').</li>'
            . '</ul>'
            . '<table class="mnc-kn-htable"><thead><tr><th>Feld</th><th>Block</th><th>Wertung</th></tr></thead><tbody>' . $rows . '</tbody></table>'
            . '</div>';
    }

    /** @param array<string, mixed> $cfg */
    private static function renderCommentsTab(App $app, array $cfg, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $comments = DicePokerService::listComments($app->db(), 60);

        $form = '';
        if (!empty($cfg['allow_comments']) && $app->auth()->check()) {
            $form = '<form method="post" action="index.php?route=dicepoker&amp;tab=comments" class="mnc-kn-cform">'
                . $csrfField
                . '<input type="hidden" name="kn_action" value="add_comment">'
                . '<div style="font-weight:700;margin-bottom:6px;">Kommentar zu Würfelpoker schreiben</div>'
                . '<input type="text" name="title" maxlength="120" placeholder="Titel (optional)" style="width:100%;max-width:340px;padding:6px 8px;border:1px solid #cbd5e1;border-radius:4px;margin-bottom:6px;box-sizing:border-box;">'
                . '<textarea name="body" rows="3" required maxlength="2000" placeholder="Dein Kommentar…" style="width:100%;padding:7px 9px;border:1px solid #cbd5e1;border-radius:4px;box-sizing:border-box;"></textarea>'
                . '<div style="margin-top:6px;"><button type="submit" class="mnc-btn mnc-btn-primary">Kommentar abschicken</button></div>'
                . '</form>';
        }

        $list = '';
        foreach ($comments as $c) {
            $uHtml = $sc->renderUsername((string)$c['display_name'], (string)$c['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$c['user_id'], !empty($c['is_main_admin']));
            $parsed = Bbcode::toHtml((string)$c['body']);
            $list .= '<div class="mnc-kn-comment">'
                . '<div class="mnc-kn-chead">'
                . '<span>' . $uHtml . ((string)$c['title'] !== '' ? ' · <strong>' . $e((string)$c['title']) . '</strong>' : '') . '</span>'
                . '<span class="mnc-muted" style="font-size:11px;">' . ((int)$c['created_at'] > 0 ? date('d.m.Y H:i', (int)$c['created_at']) : '') . '</span>'
                . '</div>'
                . '<div class="mnc-kn-cbody">' . $parsed . '</div>'
                . '</div>';
        }

        return $form . ($list !== '' ? $list : '<p class="mnc-muted">Noch keine Kommentare vorhanden.</p>');
    }

    /**
     * Rendert die linke Seitenbox „Spiele“ (`dicepoker_box`).
     */
    public static function renderNavboxWidget(App $app): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $st = DicePokerService::getWidgetSummary($app->db());
        $top = $st['all_time_top'];
        $mon = $st['month_top'];

        $topLine = is_array($top)
            ? '<div style="font-size:11px;margin-top:5px;">Rekord: <strong>' . (int)$top['total_score'] . ' Pkt.</strong><br>'
              . $sc->renderUsername((string)$top['display_name'], (string)$top['role_slug'], 'side', 'index.php?route=profile&id=' . (int)$top['user_id'], !empty($top['is_main_admin']))
              . '</div>'
            : '';

        $monLine = is_array($mon)
            ? '<div style="font-size:11px;margin-top:4px;">Monat: <strong>' . (int)$mon['total_score'] . ' Pkt.</strong> ('
              . $sc->renderUsername((string)$mon['display_name'], (string)$mon['role_slug'], 'side', 'index.php?route=profile&id=' . (int)$mon['user_id'], !empty($mon['is_main_admin']))
              . ')</div>'
            : '';

        return '<div style="text-align:center;padding:4px 2px;">'
            . '<a href="index.php?route=dicepoker" title="Würfelpoker spielen" style="display:inline-block;text-decoration:none;">'
            . self::renderWidgetEmblem()
            . '</a>'
            . '<div style="font-weight:700;font-size:12px;margin-top:5px;"><a href="index.php?route=dicepoker">Würfelpoker</a></div>'
            . '<div style="font-size:11px;opacity:.82;">Gespielt: ' . number_format((int)$st['total_games'], 0, ',', '.') . '×</div>'
            . $topLine
            . $monLine
            . '<div style="margin-top:7px;"><a href="index.php?route=dicepoker-popup" target="_blank" rel="noopener" onclick="window.open(\'index.php?route=dicepoker-popup\',\'mncWürfelpokerPopup\',\'width=980,height=770,resizable=yes,scrollbars=yes\');return false;" class="mnc-btn mnc-btn-primary" style="font-size:11px;padding:3px 10px;display:inline-block;">Jetzt spielen &raquo;</a></div>'
            . '<div style="margin-top:4px;font-size:11px;"><a href="index.php?route=dicepoker">Zur Übersicht</a></div>'
            . '</div>';
    }

    /**
     * Rendert den Inhalt der rechten Live-Seitenleiste im Würfelpoker-Popup (1:1 nach Screenshot 14-17-15).
     */
    public static function renderPopupSidebarInner(App $app): string
    {
        $db = $app->db();
        $sc = $app->statusColors();
        $activeNow = DicePokerService::listActivePlayersNow($db);
        $todayRows = DicePokerService::getHighscores($db, 'today', 60);

        $playersHtml = '';
        if ($activeNow === []) {
            $playersHtml = '<div class="mnc-kp-sbody mnc-kp-players" style="color:#64748b;">Niemand</div>';
        } else {
            $parts = [];
            foreach ($activeNow as $ap) {
                $parts[] = $sc->renderUsername((string)$ap['display_name'], (string)$ap['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$ap['user_id'], !empty($ap['is_main_admin']));
            }
            $playersHtml = '<div class="mnc-kp-sbody mnc-kp-players">' . implode(', ', $parts) . '</div>';
        }

        $todayHtml = '';
        if ($todayRows === []) {
            $todayHtml = '<div class="mnc-kp-sbody" style="color:#64748b;">Heute noch keine Ergebnisse.</div>';
        } else {
            $seenBest = [];
            $rank = 1;
            $todayHtml = '<div class="mnc-kp-tlist">';
            foreach ($todayRows as $r) {
                $uid = (int)$r['user_id'];
                if ($uid > 0 && isset($seenBest[$uid])) {
                    continue;
                }
                if ($uid > 0) {
                    $seenBest[$uid] = true;
                }
                $uHtml = $sc->renderUsername((string)$r['display_name'], (string)$r['role_slug'], 'body', 'index.php?route=profile&id=' . $uid, !empty($r['is_main_admin']));
                $todayHtml .= '<div class="mnc-kp-trow">'
                    . '<span class="mnc-kp-trk">' . $rank . '.</span>'
                    . '<span class="mnc-kp-tico">' . Icons::svg('user', 13) . '</span>'
                    . '<span class="mnc-kp-tname">' . $uHtml . '</span>'
                    . '<strong class="mnc-kp-tpts">' . (int)$r['total_score'] . '</strong>'
                    . '</div>';
                $rank++;
                if ($rank > 15) {
                    break;
                }
            }
            $todayHtml .= '</div>';
        }

        return '<div class="mnc-kp-shead">Anzahl an Spielern: ' . count($activeNow) . '</div>'
            . $playersHtml
            . '<div class="mnc-kp-shead is-center">Ergebnisse von heute</div>'
            . $todayHtml;
    }

    /**
     * Rendert das 1:1 „Spiel speichern“-Ergebnisblatt im Würfelpoker-Popup nach Screenshot 16-03-53.
     *
     * @param array<string, mixed> $game
     */
    public static function renderPopupSavedView(App $app, array $game): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        $user = $app->auth()->user();
        $uName = trim((string)($game['display_name'] ?? $game['user_name'] ?? ($user['username'] ?? 'Spieler')));
        $startedAt = (int)($game['started_at'] ?? 0);
        $finishedAt = (int)($game['finished_at'] ?? 0);
        if ($finishedAt <= 0) {
            $finishedAt = time();
        }
        if ($startedAt <= 0) {
            $startedAt = $finishedAt;
        }
        $rollsTotal = max(13, (int)($game['rolls_total'] ?? 0));

        $tripleDice = static function (int $pip): string {
            $d = self::renderPopupDieSvg($pip, false, 18);
            return '<span class="mnc-kps-d3">' . $d . $d . $d . '</span>';
        };

        $pairs = [
            [$tripleDice(1), (int)($game['f_ones'] ?? 0), 'Pasch Drei', (int)($game['f_three_kind'] ?? 0), false],
            [$tripleDice(2), (int)($game['f_twos'] ?? 0), 'Pasch Vier', (int)($game['f_four_kind'] ?? 0), false],
            [$tripleDice(3), (int)($game['f_threes'] ?? 0), 'Full House', (int)($game['f_full_house'] ?? 0), false],
            [$tripleDice(4), (int)($game['f_fours'] ?? 0), 'Kl. Straße', (int)($game['f_small_straight'] ?? 0), false],
            [$tripleDice(5), (int)($game['f_fives'] ?? 0), 'Gr. Straße', (int)($game['f_large_straight'] ?? 0), false],
            [$tripleDice(6), (int)($game['f_sixes'] ?? 0), 'Würfelpoker', (int)($game['f_five_kind'] ?? 0), false],
            ['<strong>Summe oben</strong>', (int)($game['sum_top'] ?? 0), 'Krempel', (int)($game['f_chance'] ?? 0), true],
            ['<strong>Bonus oben</strong>', (int)($game['top_bonus'] ?? 0), 'Bonus Würfelpoker', (int)($game['bonus_five_kind'] ?? 0), true],
            ['<strong>Gesamt oben</strong>', (int)($game['top_total'] ?? 0), 'Summe unten', (int)($game['sum_bottom'] ?? 0), true],
        ];

        $rowsHtml = '';
        foreach ($pairs as $idx => [$lLbl, $lVal, $rLbl, $rVal, $isSum]) {
            $isBoldVal = ($idx === 8);
            $rCls = $isSum ? ' class="is-sum"' : ' class="is-die"';
            $rowsHtml .= '<tr' . $rCls . '>'
                . '<td class="mnc-kps-ll">' . $lLbl . '</td>'
                . '<td class="mnc-kps-lv">' . ($isBoldVal ? '<strong>' . $lVal . '</strong>' : (string)$lVal) . '</td>'
                . '<td class="mnc-kps-rl"><strong>' . $e($rLbl) . '</strong></td>'
                . '<td class="mnc-kps-rv">' . ($isBoldVal ? '<strong>' . $rVal . '</strong>' : (string)$rVal) . '</td>'
                . '</tr>';
        }

        return '<div class="mnc-kps-wrap">'
            . '<div class="mnc-kps-crumb">' . $e($siteName) . ' &raquo; Spiele &raquo; Würfelpoker - Spiel speichern</div>'
            . '<div class="mnc-kps-intro">'
            . '<div class="mnc-kps-hello">Hallo ' . $e($uName) . '</div>'
            . '<div>Dein Spiel wurde erfolgreich gespeichert.</div>'
            . '<div>Hier noch einmal das erzielte Ergebnis</div>'
            . '</div>'
            . '<div class="mnc-kps-band">'
            . '<table class="mnc-kps-tbl">'
            . '<colgroup><col style="width:168px;"><col style="width:44px;"><col style="width:168px;"><col style="width:46px;"></colgroup>'
            . '<thead><tr><th colspan="4" class="mnc-kps-meta">'
            . '<div>Start: ' . date('d.m.Y - H:i:s', $startedAt) . '</div>'
            . '<div>Ende: ' . date('d.m.Y - H:i:s', $finishedAt) . '</div>'
            . '<div>Versuche: ' . $rollsTotal . '</div>'
            . '</th></tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody>'
            . '<tfoot><tr class="mnc-kps-end">'
            . '<td colspan="2" style="text-align:right;padding-right:6px;"><u><strong>Endergebnis</strong></u></td>'
            . '<td colspan="2" style="text-align:center;"><u><strong>' . (int)($game['total_score'] ?? 0) . '</strong></u></td>'
            . '</tr></tfoot>'
            . '</table>'
            . '<div class="mnc-kps-actions">'
            . '<button type="button" class="mnc-kps-btn is-new" id="kpSavedNewBtn">↻ Neues Spiel</button>'
            . '<button type="button" class="mnc-kps-btn is-close" id="kpSavedCloseBtn">Fenster schließen</button>'
            . '</div>'
            . '</div>'
            . '<div class="mnc-kps-footbar"></div>'
            . '</div>';
    }

    /**
     * Eigenständiges 1:1 Würfelpoker-Popup-Fenster exakt nach Screenshot 14-17-15 & 16-03-53 (Clean-Room, 0 CDNs).
     *
     * @param array<string, mixed> $cfg
     * @param array<string, mixed>|null $game
     * @param array<string, mixed>|null $savedGame
     */
    public static function renderPopupWindow(App $app, array $cfg, ?array $game, bool $canPlay, string $error = '', ?array $savedGame = null): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $db = $app->db();
        $uid = $app->auth()->id();
        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        $csrf = Security::csrfToken();
        $roleCss = $app->statusColors()->exportCssVariables();

        $gamesToday = DicePokerService::countUserGamesToday($db, $uid);
        $gamesLimit = (int)($cfg['games_per_day'] ?? 0);
        $limitStr = $gamesLimit > 0 ? (string)$gamesLimit : '∞';
        $bonusMax = (int)($cfg['bonus_five_kind_max'] ?? 900);

        $dice = [1, 2, 3, 4, 5];
        $held = [0, 0, 0, 0, 0];
        $rollsUsed = 0;
        $filledCount = 0;
        $possible = [];
        $sumTop = 0;
        $topBonus = 0;
        $topTotal = 0;
        $bonusWürfelpoker = 0;
        $sumBottom = 0;
        $totalScore = 0;

        if (is_array($game)) {
            $rollsUsed = (int)($game['rolls_used'] ?? 0);
            $rawD = json_decode((string)($game['dice_json'] ?? '[]'), true);
            if ($rollsUsed > 0 && is_array($rawD) && count($rawD) === 5) {
                $dice = array_map('intval', $rawD);
                $eval = DicePokerService::evaluateRoll($dice, $game, $cfg);
                $possible = $eval['scores'];
            }
            $rawH = json_decode((string)($game['held_json'] ?? '[0,0,0,0,0]'), true);
            if ($rollsUsed > 0 && is_array($rawH) && count($rawH) === 5) {
                $held = array_map('intval', $rawH);
            }
            foreach (DicePokerService::FIELDS as $fk => $_) {
                if (($game[$fk] ?? null) !== null) {
                    $filledCount++;
                }
            }
            $sumTop = (int)($game['sum_top'] ?? 0);
            $topBonus = (int)($game['top_bonus'] ?? 0);
            $topTotal = (int)($game['top_total'] ?? 0);
            $bonusWürfelpoker = (int)($game['bonus_five_kind'] ?? 0);
            $sumBottom = (int)($game['sum_bottom'] ?? 0);
            $totalScore = (int)($game['total_score'] ?? 0);
        }

        $rollsLeft = max(0, 3 - $rollsUsed);

        $leftDefs = [
            ['f_ones', 'Einer', 1],
            ['f_twos', 'Zweier', 2],
            ['f_threes', 'Dreier', 3],
            ['f_fours', 'Vierer', 4],
            ['f_fives', 'Fünfer', 5],
            ['f_sixes', 'Sechser', 6],
        ];
        $rightDefs = [
            ['f_three_kind', 'Pasch Drei'],
            ['f_four_kind', 'Pasch Vier'],
            ['f_full_house', 'Full House'],
            ['f_small_straight', 'Kl. Straße'],
            ['f_large_straight', 'Gr. Straße'],
            ['f_five_kind', 'Würfelpoker'],
            ['__bonus_five_kind__', 'Würfelpoker Bonus'],
            ['f_chance', 'Krempel'],
        ];

        $renderFieldRow = static function (string $fk, string $label, ?int $diePip) use ($game, $rollsUsed, $possible, $e): string {
            $val = is_array($game) ? ($game[$fk] ?? null) : null;
            $isFilled = $val !== null;
            $ico = $diePip !== null ? ('<span class="mnc-kp-pip">' . self::renderPopupDieSvg($diePip, false, 22) . '</span>') : '';
            if ($isFilled) {
                $intVal = (int)$val;
                $valCell = $intVal === 0
                    ? '<span class="mnc-kp-val-zero">0</span>'
                    : '<span class="mnc-kp-val">' . $intVal . '</span>';
            } else {
                $valCell = '';
            }
            if ($isFilled) {
                $btnHtml = '<span class="mnc-kp-done-pill">✓</span>';
            } elseif ($rollsUsed > 0) {
                $pot = (int)($possible[$fk] ?? 0);
                $btnHtml = '<button type="button" class="mnc-kp-pick ' . ($pot > 0 ? 'is-pos' : 'is-zero') . '" data-score-field="' . $fk . '" data-field-label="' . $e($label) . '">' . ($pot > 0 ? ('+' . $pot) : '0') . '</button>';
            } else {
                $btnHtml = '<button type="button" class="mnc-kp-pick is-idle" data-score-field="' . $fk . '" data-field-label="' . $e($label) . '" disabled>—</button>';
            }
            return '<tr class="mnc-kp-frow' . (!$isFilled && $rollsUsed > 0 ? ' is-playable' : '') . '" data-kp-row="' . $fk . '"><td class="mnc-kp-lbl">' . $ico . '<strong>' . $e($label) . '</strong></td>'
                . '<td class="mnc-kp-vcol" data-kp-val="' . $fk . '">' . $valCell . '</td>'
                . '<td class="mnc-kp-bcol" data-kp-btn="' . $fk . '">' . $btnHtml . '</td></tr>';
        };

        $leftRows = '';
        foreach ($leftDefs as [$fk, $lbl, $pip]) {
            $leftRows .= $renderFieldRow($fk, $lbl, $pip);
        }
        $leftRows .= '<tr class="mnc-kp-srow"><td class="mnc-kp-lbl"><strong>Bonus</strong></td>'
            . '<td class="mnc-kp-vcol"><span class="mnc-kp-val" id="kpTopBonus">' . $sumTop . '/63</span></td>'
            . '<td class="mnc-kp-bcol"><em class="mnc-kp-note" id="kpTopBonusNote">' . ($topBonus > 0 ? '+35 ✓' : '35 bei 63+') . '</em></td></tr>'
            . '<tr class="mnc-kp-grow"><td class="mnc-kp-lbl"><strong class="mnc-kp-gtot">Gesamt</strong></td>'
            . '<td class="mnc-kp-vcol"><span class="mnc-kp-val" id="kpTopTotal">' . $topTotal . '</span></td>'
            . '<td class="mnc-kp-bcol"></td></tr>'
            . '<tr class="mnc-kp-padrow"><td class="mnc-kp-lbl">&nbsp;</td><td class="mnc-kp-vcol"></td><td class="mnc-kp-bcol"></td></tr>';

        $rightRows = '';
        foreach ($rightDefs as [$fk, $lbl]) {
            if ($fk === '__bonus_five_kind__') {
                $rightRows .= '<tr class="mnc-kp-srow"><td class="mnc-kp-lbl"><strong>' . $e($lbl) . '</strong></td>'
                    . '<td class="mnc-kp-vcol"><span class="mnc-kp-val" id="kpBonusFiveKind">' . $bonusWürfelpoker . '</span></td>'
                    . '<td class="mnc-kp-bcol"><em class="mnc-kp-note">max ' . $bonusMax . '</em></td></tr>';
            } else {
                $rightRows .= $renderFieldRow($fk, $lbl, null);
            }
        }
        $rightRows .= '<tr class="mnc-kp-grow"><td class="mnc-kp-lbl"><strong class="mnc-kp-gtot">Gesamt</strong></td>'
            . '<td class="mnc-kp-vcol"><span class="mnc-kp-val" id="kpBotTotal">' . $sumBottom . '</span></td>'
            . '<td class="mnc-kp-bcol"></td></tr>';

        $diceHtml = '';
        for ($i = 0; $i < 5; $i++) {
            $dv = (int)$dice[$i];
            $isH = $rollsUsed > 0 && !empty($held[$i]);
            $diceHtml .= '<button type="button" class="mnc-kp-die' . ($isH ? ' is-held' : '') . '" data-idx="' . $i . '"' . ($rollsUsed === 0 ? ' disabled' : '') . '>'
                . self::renderPopupDieSvg($dv, $isH, 50)
                . '</button>';
        }

        $sidebarInner = self::renderPopupSidebarInner($app);
        $savedInitialHtml = is_array($savedGame) ? self::renderPopupSavedView($app, $savedGame) : '';
        $isSavedMode = ($savedInitialHtml !== '');
        $csrfJs = json_encode($csrf, JSON_UNESCAPED_UNICODE);
        $popupTpl = (string)($cfg['template'] ?? 'modern');
        $confirmDialog = ((string)($cfg['confirm_mode'] ?? 'buttons') === 'dialog');
        $tplExtraCss = self::buildPopupThemeCss($app, $popupTpl);

        $gateHtml = '';
        if (!empty($cfg['closed'])) {
            $gateHtml = '<div class="mnc-kp-alert">Würfelpoker ist derzeit geschlossen.</div>';
        } elseif (!$canPlay) {
            $gateHtml = '<div class="mnc-kp-alert">Bitte melde dich zuerst auf der Webseite an, um Würfelpoker zu spielen.</div>';
        } elseif ($error !== '') {
            $gateHtml = '<div class="mnc-kp-alert">' . $e($error) . '</div>';
        }

        return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Würfelpoker – ' . $e($siteName) . '</title>'
            . \MyNextCMS\Services\Favicon::renderHeadTags($app->config(), '')
            . '<style>'
            . $roleCss
            . '*{box-sizing:border-box;}html,body{margin:0;padding:0;background:#dbe5df;font-family:"Exo 2",Verdana,Arial,sans-serif;font-size:13px;color:#1b2a20;overflow-x:hidden;}'
            . 'body{padding:6px 8px;}'
            . 'a{color:#156627;text-decoration:none;}a:hover{text-decoration:underline;}'
            . '.mnc-kp-outer{max-width:954px;margin:0 auto;background:#ffffff;border:1px solid #c6d5cb;border-top:3px solid #2b8a3e;border-radius:6px;padding:12px 11px;box-shadow:0 3px 14px rgba(18,48,28,.10);}'
            . '.mnc-kp-stage{background:#e4ece7;border-radius:4px;padding:6px 10px 8px;}'
            . '.mnc-kp-grid{display:grid;grid-template-columns:minmax(0,632px) 238px;gap:15px;align-items:start;justify-content:center;}'
            . '@media(max-width:860px){.mnc-kp-grid{grid-template-columns:1fr;}}'
            . '.mnc-kp-board{width:100%;padding:10px 11px 11px;border-radius:12px;background:linear-gradient(165deg,#f8fcf9 0%,#ebf4ee 55%,#e3efe7 100%);border:1px solid #b8d0bf;border-top:3px solid #2b8a3e;box-shadow:0 6px 20px rgba(18,48,28,.14),inset 0 1px 0 #fff;overflow:hidden;}'
            . '.mnc-kp-topbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:nowrap;gap:8px;height:48px;padding:0 12px;margin-bottom:10px;background:linear-gradient(180deg,#27873a 0%,#1e6c2e 100%);border:1px solid #1a6128;border-radius:9px;box-shadow:0 2px 8px rgba(16,52,24,.18);color:#fff;}'
            . '.mnc-kp-brand{display:inline-flex;align-items:center;gap:7px;font-family:"Bebas Neue",Impact,sans-serif;font-size:26px;font-weight:400;letter-spacing:.08em;text-shadow:0 1px 2px rgba(0,0,0,.28);white-space:nowrap;min-width:0;line-height:1;overflow:hidden;}'
            . '.mnc-kp-brand svg{flex-shrink:0;}'
            . '.mnc-kp-brand small{font-family:"Exo 2",Verdana,Arial,sans-serif;font-size:11.5px;font-weight:700;letter-spacing:0;opacity:.92;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}'
            . '.mnc-kp-ttools{display:flex;align-items:center;gap:7px;flex-shrink:0;}'
            . '.mnc-kp-pill{font-family:"Rajdhani",Verdana,sans-serif;font-size:12.5px;font-weight:700;color:#eef9f0;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.30);border-radius:6px;height:24px;padding:0 9px;white-space:nowrap;display:inline-flex;align-items:center;gap:3px;line-height:1;}'
            . '.mnc-kp-pill b{color:#ffe885;}'
            . '.mnc-kp-topbtn{height:36px;padding:0 14px;border-radius:8px;border:1px solid rgba(255,255,255,.36);background:rgba(255,255,255,.18);color:#fff;font-family:"Rajdhani",Verdana,sans-serif;font-size:14px;font-weight:700;letter-spacing:.03em;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:5px;white-space:nowrap;transition:all .16s ease;}'
            . '.mnc-kp-topbtn.is-new{min-width:140px;}'
            . '.mnc-kp-topbtn.is-new:hover{background:#ffe27a;border-color:#fff3be;color:#143b1c;}'
            . '.mnc-kp-topbtn.is-snd{width:32px;height:36px;padding:0;border-color:rgba(255,255,255,.32);background:rgba(255,255,255,.16);}'
            . '.mnc-kp-topbtn.is-snd:hover{background:rgba(255,255,255,.28);border-color:#fff;}'
            . '.mnc-kp-topbtn.is-muted{opacity:.6;color:#d0e8d5;}'
            . '.mnc-kp-felt{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 18px;margin-bottom:10px;height:85px;min-height:85px;background:radial-gradient(ellipse 75% 90% at 45% 50%,rgba(102,224,126,.22) 0%,transparent 72%),linear-gradient(180deg,#27883a 0%,#1b692b 100%);border:2px solid #185c26;border-radius:11px;box-shadow:inset 0 2px 10px rgba(8,38,15,.35),0 2px 6px rgba(16,48,24,.14);}'
            . '.mnc-kp-dice{display:flex;align-items:center;justify-content:center;gap:18px;flex:1;}'
            . '.mnc-kp-die{width:50px;height:50px;padding:0;border:0;border-radius:10px;background:transparent;cursor:pointer;position:relative;flex-shrink:0;transition:transform .16s ease,filter .16s ease,opacity .16s ease;filter:drop-shadow(0 4px 6px rgba(8,36,15,.42));}'
            . '.mnc-kp-die svg{width:100%;height:100%;display:block;}'
            . '.mnc-kp-die:hover:not(:disabled):not(.is-held){transform:translateY(-3px) scale(1.05);filter:drop-shadow(0 7px 10px rgba(8,36,15,.52));}'
            . '.mnc-kp-die:disabled{cursor:default;opacity:.88;}'
            . '.mnc-kp-die.is-held{transform:rotate(45deg);filter:drop-shadow(0 0 6px rgba(255,224,102,.65)) drop-shadow(0 4px 8px rgba(8,36,15,.50));}'
            . '.mnc-kp-die.is-held:hover:not(:disabled){transform:rotate(45deg) scale(1.05);}'
            . '.mnc-kp-die.is-rolling{animation:mncKpTumble 1.4s cubic-bezier(.36,.07,.19,.97) infinite;opacity:.88;filter:blur(.3px) drop-shadow(0 5px 8px rgba(8,36,15,.42));transform-origin:center center;}'
            . '@keyframes mncKpTumble{0%{transform:rotate(0deg) scale(1) translateY(0);}10%{transform:rotate(45deg) scale(1.16) translateY(-7px);}20%{transform:rotate(-28deg) scale(.94) translateY(6px);}32%{transform:rotate(135deg) scale(1.14) translateY(-8px);}44%{transform:rotate(65deg) scale(.96) translateY(6px);}56%{transform:rotate(215deg) scale(1.16) translateY(-7px);}68%{transform:rotate(140deg) scale(.84) translateY(7px);}80%{transform:rotate(295deg) scale(1.10) translateY(-5px);}92%{transform:rotate(345deg) scale(1.02) translateY(2px);}100%{transform:rotate(360deg) scale(1) translateY(0);}}'
            . '.mnc-kp-rollbtn{font-family:"Bebas Neue",Impact,sans-serif;font-size:17px;letter-spacing:.06em;background:linear-gradient(180deg,#ffe27a 0%,#e6a920 100%);color:#163b1e;border:2px solid #fff3be;height:55px;min-width:117px;padding:4px 18px;border-radius:44px;cursor:pointer;box-shadow:0 4px 14px rgba(8,36,15,.38);transition:all .18s ease;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1px;line-height:1;flex-shrink:0;}'
            . '.mnc-kp-rollbtn:hover:not(:disabled){background:linear-gradient(180deg,#ffea99 0%,#f0b62b 100%);box-shadow:0 6px 18px rgba(8,36,15,.45);color:#0e2e15;border-color:#fff;transform:translateY(-2px);}'
            . '.mnc-kp-rollbtn:disabled{background:linear-gradient(180deg,rgba(255,255,255,.22) 0%,rgba(255,255,255,.12) 100%);border-color:rgba(255,255,255,.24);color:rgba(255,255,255,.65);box-shadow:none;opacity:.7;cursor:not-allowed;transform:none;}'
            . '.mnc-kp-rollbtn .num{font-family:"Bebas Neue",Impact,sans-serif;font-size:24px;color:#14471e;line-height:1;}'
            . '.mnc-kp-rollbtn:disabled .num{color:rgba(255,255,255,.70);}'
            . '.mnc-kp-rollbtn .txt{font-size:17px;line-height:1;}'
            . '.mnc-kp-sheets{display:grid;grid-template-columns:1fr 1fr;gap:12px;align-items:stretch;}'
            . '.mnc-kp-col{display:flex;flex-direction:column;background:#fff;border:1px solid #bfd4c5;border-radius:9px;overflow:hidden;box-shadow:0 2px 6px rgba(18,48,28,.07);}'
            . '.mnc-kp-chead{background:linear-gradient(180deg,#e6f2e9 0%,#d5e8da 100%);color:#155723;font-family:"Bebas Neue",Impact,sans-serif;font-size:17px;font-weight:400;letter-spacing:.08em;height:35px;line-height:33px;padding:0 8px;text-align:center;border-bottom:2px solid #2b8a3e;flex-shrink:0;}'
            . '.mnc-kp-tbl{width:100%;border-collapse:separate;border-spacing:0;font-size:12px;margin:0;table-layout:fixed;flex:1;}'
            . '.mnc-kp-tbl td{background:#ffffff;border-bottom:1px solid #e1ece4;border-right:1px solid #e6f0e9;padding:4px 7px;vertical-align:middle;font-weight:700;}'
            . '.mnc-kp-tbl tr.mnc-kp-frow td{height:45px;}'
            . '.mnc-kp-tbl tr.mnc-kp-srow td,.mnc-kp-tbl tr.mnc-kp-grow td{height:33px;background:#ffffff;}'
            . '.mnc-kp-tbl tr.mnc-kp-padrow td{height:45px;padding:0;background:#ffffff;}'
            . '.mnc-kp-tbl td:last-child{border-right:0;}'
            . '.mnc-kp-tbl tr:last-child td{border-bottom:0;}'
            . '.mnc-kp-tbl tr.is-playable:hover td{background:#eef8f1;}'
            . '.mnc-kp-lbl{font-size:11.5px;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}'
            . '.mnc-kp-gtot{color:#14532d;}'
            . '.mnc-kp-pip{display:inline-flex;vertical-align:middle;margin-right:6px;}'
            . '.mnc-kp-pip svg{display:block;}'
            . '.mnc-kp-vcol{text-align:center;}'
            . '.mnc-kp-val{font-family:"Rajdhani",Verdana,sans-serif;font-size:16px;font-weight:700;color:#166e29;font-variant-numeric:tabular-nums;line-height:1;}'
            . '.mnc-kp-val-zero{display:inline-block;min-width:28px;background:#fdeaea;color:#b52b27;border:1px solid #f0bebe;padding:3px 8px;border-radius:4px;font-family:"Rajdhani",Verdana,sans-serif;font-size:13.5px;font-weight:700;line-height:1.1;}'
            . '.mnc-kp-bcol{text-align:center;}'
            . '.mnc-kp-pick{width:100%;height:36px;border-radius:6px;border:1px solid #e4ece6;background:#f4f8f5;color:#2c3e32;font-family:"Rajdhani",Verdana,sans-serif;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:4px;white-space:nowrap;line-height:1;padding:0 6px;transition:all .15s ease;}'
            . '.mnc-kp-pick.is-pos{background:linear-gradient(180deg,#2ca043 0%,#1f7a30 100%);border-color:#1a6929;color:#fff;}'
            . '.mnc-kp-pick.is-pos:hover:not(:disabled){background:linear-gradient(180deg,#35b44e 0%,#248a37 100%);border-color:#1d752e;box-shadow:0 2px 6px rgba(31,122,48,.30);}'
            . '.mnc-kp-pick.is-zero{background:linear-gradient(180deg,#fdf1f0 0%,#f7dcd9 100%);border-color:#df9e98;color:#9e2620;}'
            . '.mnc-kp-pick.is-zero:hover:not(:disabled){background:linear-gradient(180deg,#d6453d 0%,#b5322b 100%);border-color:#9e2620;color:#fff;box-shadow:0 2px 6px rgba(181,50,43,.28);}'
            . '.mnc-kp-pick:disabled{background:#f4f8f5;border-color:#e4ece6;color:#2c3e32;opacity:1;cursor:default;box-shadow:none;}'
            . '.mnc-kp-done-pill{display:inline-block;color:#166e29;font-weight:800;font-size:15px;}'
            . '.mnc-kp-note{font-size:11px;color:#1e293b;font-weight:700;}'
            . '.mnc-kp-foot{display:flex;align-items:center;justify-content:space-between;height:48px;padding:0 16px;margin-top:9px;background:linear-gradient(180deg,#268439 0%,#1b652a 100%);border:1px solid #165422;border-radius:9px;box-shadow:0 3px 10px rgba(16,52,24,.20);color:#fff;}'
            . '.mnc-kp-ftitle{display:inline-flex;align-items:center;gap:8px;font-family:"Bebas Neue",Impact,sans-serif;font-size:24px;font-weight:400;letter-spacing:.06em;}'
            . '.mnc-kp-fscore{font-family:"Bebas Neue",Impact,sans-serif;font-size:35px;color:#ffe885;text-shadow:0 1px 4px rgba(0,0,0,.28);line-height:1;font-variant-numeric:tabular-nums;}'
            . '.mnc-kp-status{margin-top:10px;text-align:center;font-size:11.5px;font-weight:600;color:#4a6353;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}'
            . '.mnc-kp-yay{display:none;background:#fef08a;color:#713f12;border:1px solid #eab308;border-radius:6px;padding:5px 10px;text-align:center;font-weight:800;margin-bottom:8px;}'
            . '.mnc-kp-alert{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:10px 12px;border-radius:6px;margin-bottom:10px;font-weight:700;text-align:center;}'
            . '.mnc-kp-side{background:#fff;border:1px solid #c6d5cb;border-top:3px solid #2b8a3e;border-radius:12px;padding:0 8px 10px;overflow:hidden;display:flex;flex-direction:column;min-height:571px;box-shadow:0 6px 20px rgba(18,48,28,.12);}'
            . '.mnc-kp-modal-bg{position:fixed;inset:0;background:rgba(15,32,20,.48);display:none;align-items:center;justify-content:center;z-index:50;opacity:0;transition:opacity .18s ease;}'
            . '.mnc-kp-modal-bg.is-open{display:flex;opacity:1;}'
            . '.mnc-kp-modal{background:#fff;border:1px solid #237835;border-top:4px solid #237835;border-radius:9px;padding:16px 18px;width:320px;max-width:90vw;box-shadow:0 14px 36px rgba(0,0,0,.28);text-align:center;transform:scale(.92);transition:transform .18s ease;}'
            . '.mnc-kp-modal-bg.is-open .mnc-kp-modal{transform:scale(1);}'
            . '.mnc-kp-modal h3{margin:0 0 6px;font-family:"Bebas Neue",Impact,sans-serif;font-size:26px;font-weight:400;letter-spacing:.08em;color:#165e26;}'
            . '.mnc-kp-modal p{margin:0 0 14px;font-size:12.5px;color:#334155;}'
            . '.mnc-kp-go-score{font-family:"Bebas Neue",Impact,sans-serif;font-size:62px;line-height:1;color:#197a2d;text-shadow:0 2px 8px rgba(25,122,45,.20);margin:8px 0 14px;font-variant-numeric:tabular-nums;}'
            . '.mnc-kp-mbtns{display:flex;justify-content:center;gap:8px;}'
            . '.mnc-kp-mbtn{padding:7px 16px;border-radius:8px;border:1px solid #c0d4c6;background:#eef4f0;color:#2c4034;font-family:"Rajdhani",Verdana,sans-serif;font-size:14px;font-weight:700;cursor:pointer;transition:all .15s ease;}'
            . '.mnc-kp-mbtn:hover{background:#d6453d;border-color:#b5322b;color:#fff;}'
            . '.mnc-kp-mbtn.is-ok{background:linear-gradient(180deg,#2ca043 0%,#1e782f 100%);border-color:#1a6929;color:#fff;box-shadow:0 3px 10px rgba(31,122,48,.28);}'
            . '.mnc-kp-mbtn.is-ok:hover{background:linear-gradient(180deg,#35b44e 0%,#248a37 100%);transform:translateY(-1px);}'
            . '.mnc-kp-sref{display:block;text-align:center;height:32px;line-height:32px;padding:0;font-size:11.5px;font-weight:700;color:#15803d;cursor:pointer;background:#fff;width:100%;border:0;font-family:inherit;}'
            . '.mnc-kp-sref:hover{background:#f0fdf4;}'
            . '#kpSideInner{display:flex;flex-direction:column;flex:1;background:#fafcfa;}'
            . '.mnc-kp-shead{background:linear-gradient(180deg,#e7f3ea 0%,#d5e8da 100%);color:#175925;font-weight:800;font-size:12px;height:25px;line-height:24px;padding:0 8px;border-bottom:1px solid #b3ccb9;}'
            . '.mnc-kp-shead.is-center{text-align:center;}'
            . '.mnc-kp-sbody{padding:6px 8px;font-size:12px;min-height:27px;background:#fafcfa;}'
            . '.mnc-kp-players{line-height:1.5;word-break:break-word;}'
            . '.mnc-kp-tlist{padding:2px 6px;background:#fafcfa;}'
            . '.mnc-kp-trow{display:flex;align-items:center;gap:5px;min-height:31px;padding:4px 2px;border-bottom:1px solid #dfeae2;font-size:12px;}'
            . '.mnc-kp-trow:last-child{border-bottom:0;}'
            . '.mnc-kp-trk{width:20px;font-weight:700;color:#334155;}'
            . '.mnc-kp-tico{display:inline-flex;align-items:center;}'
            . '.mnc-kp-tname{flex:1 1 auto;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}'
            . '.mnc-kp-tpts{color:#15803d;font-size:12.5px;}'
            . '.mnc-kp-board.is-saved{background:#ffffff;padding:8px 10px 10px;}'
            . '.mnc-kps-wrap{font-family:Verdana,Arial,sans-serif;font-size:12px;color:#1e293b;}'
            . '.mnc-kps-crumb{background:linear-gradient(180deg,#e7f3ea 0%,#d9eade 100%);border-bottom:1px solid #b3ccb9;color:#14532d;font-weight:700;font-size:12px;height:26px;line-height:25px;padding:0 10px;}'
            . '.mnc-kps-intro{background:#fafcfa;text-align:center;padding:8px 12px 12px;line-height:1.45;font-size:11.5px;}'
            . '.mnc-kps-hello{font-weight:700;margin-bottom:10px;font-size:12px;}'
            . '.mnc-kps-band{background:#f0f5f2;padding:4px 0 18px;}'
            . '.mnc-kps-tbl{width:426px;max-width:100%;margin:0 auto;border-collapse:collapse;font-size:11.5px;color:#1e293b;}'
            . '.mnc-kps-meta{background:#e4f3e8;text-align:left;font-weight:400;padding:5px 8px;line-height:1.42;font-size:11.5px;color:#1e293b;}'
            . '.mnc-kps-tbl tr.is-die td{height:29px;}'
            . '.mnc-kps-tbl tr.is-sum td{height:24px;}'
            . '.mnc-kps-ll,.mnc-kps-rl{background:#fafcfa;padding:2px 6px;vertical-align:middle;text-align:left;}'
            . '.mnc-kps-lv,.mnc-kps-rv{background:#f0f5f2;padding:2px 8px;vertical-align:middle;text-align:right;font-variant-numeric:tabular-nums;}'
            . '.mnc-kps-d3{display:inline-flex;align-items:center;gap:2px;vertical-align:middle;}'
            . '.mnc-kps-end td{background:#e4f3e8;height:22px;padding:2px 6px;font-size:12px;color:#1e293b;}'
            . '.mnc-kps-actions{display:flex;justify-content:center;align-items:center;gap:12px;margin-top:12px;}'
            . '.mnc-kps-btn{height:35px;padding:0 18px;border-radius:6px;border:1px solid transparent;color:#ffffff;font-family:"Exo 2",Verdana,Arial,sans-serif;font-size:13.5px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;box-shadow:0 3px 8px rgba(16,44,24,.24);transition:transform .12s ease,filter .12s ease;}'
            . '.mnc-kps-btn:hover{transform:translateY(-1px);filter:brightness(1.06);}'
            . '.mnc-kps-btn.is-new{background:linear-gradient(180deg,#2ca043 0%,#1d772e 100%);border-color:#176325;}'
            . '.mnc-kps-btn.is-close{background:linear-gradient(180deg,#57625b 0%,#3c453f 100%);border-color:#303833;}'
            . '.mnc-kps-footbar{background:#e4f3e8;height:22px;margin-top:2px;}'
            . '@media(max-width:640px){'
            . 'body{padding:4px;}'
            . '.mnc-kp-outer{padding:6px;border-radius:6px;}'
            . '.mnc-kp-stage{padding:4px;}'
            . '.mnc-kp-grid{gap:10px;}'
            . '.mnc-kp-board{padding:6px 6px 8px;border-radius:9px;}'
            . '.mnc-kp-topbar{height:auto;padding:6px 8px;gap:5px 8px;flex-wrap:wrap;margin-bottom:7px;}'
            . '.mnc-kp-brand{font-size:21px;gap:5px;}'
            . '.mnc-kp-brand small{font-size:10.5px;}'
            . '.mnc-kp-ttools{width:100%;justify-content:space-between;flex-wrap:nowrap;gap:4px;}'
            . '.mnc-kp-pill{font-size:11px;height:24px;padding:0 6px;}'
            . '.mnc-kp-topbtn{height:28px;padding:0 8px;font-size:12px;border-radius:6px;gap:4px;}'
            . '.mnc-kp-topbtn.is-new{min-width:0;flex:0 1 auto;padding:0 9px;}'
            . '.mnc-kp-topbtn.is-snd{width:28px;height:28px;flex-shrink:0;}'
            . '.mnc-kp-felt{padding:7px 8px;margin-bottom:7px;height:auto;min-height:58px;gap:6px;border-radius:9px;}'
            . '.mnc-kp-dice{gap:5px;justify-content:space-between;min-width:0;}'
            . '.mnc-kp-die{width:38px;height:38px;border-radius:7px;}'
            . '.mnc-kp-rollbtn{height:44px;min-width:78px;padding:3px 10px;font-size:13.5px;border-radius:30px;}'
            . '.mnc-kp-rollbtn .num{font-size:18px;}'
            . '.mnc-kp-rollbtn .txt{font-size:13px;}'
            . '.mnc-kp-sheets{grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:6px;}'
            . '.mnc-kp-col{border-radius:7px;min-width:0;}'
            . '.mnc-kp-chead{font-size:13.5px;height:26px;line-height:25px;padding:0 4px;letter-spacing:.05em;}'
            . '.mnc-kp-tbl{font-size:10px;}'
            . '.mnc-kp-tbl td{padding:2px 3px;}'
            . '.mnc-kp-tbl tr.mnc-kp-frow td,.mnc-kp-tbl tr.mnc-kp-padrow td{height:31px;}'
            . '.mnc-kp-tbl tr.mnc-kp-srow td,.mnc-kp-tbl tr.mnc-kp-grow td{height:24px;}'
            . '.mnc-kp-lbl{font-size:9.5px;letter-spacing:-.01em;}'
            . '.mnc-kp-pip{margin-right:3px;}'
            . '.mnc-kp-pip svg{width:14px;height:14px;}'
            . '.mnc-kp-val{font-size:12px;}'
            . '.mnc-kp-val-zero{min-width:18px;padding:1px 4px;font-size:10.5px;}'
            . '.mnc-kp-pick{height:24px;font-size:11.5px;padding:0 2px;border-radius:4px;}'
            . '.mnc-kp-done-pill{font-size:12px;}'
            . '.mnc-kp-note{font-size:8.5px;white-space:nowrap;}'
            . '.mnc-kp-foot{height:38px;padding:0 10px;margin-top:7px;border-radius:7px;}'
            . '.mnc-kp-ftitle{font-size:18px;gap:5px;}'
            . '.mnc-kp-ftitle svg{width:16px;height:16px;}'
            . '.mnc-kp-fscore{font-size:26px;}'
            . '.mnc-kp-status{margin-top:6px;font-size:10px;}'
            . '.mnc-kp-side{min-height:0;border-radius:9px;}'
            . '}'
            . '@media(max-width:370px){.mnc-kp-die{width:33px;height:33px;}.mnc-kp-rollbtn{min-width:68px;padding:3px 8px;}.mnc-kp-lbl{font-size:9px;}.mnc-kp-note{font-size:8px;}}'
            . $tplExtraCss
            . '</style></head><body>'
            . '<div class="mnc-kp-outer"><div class="mnc-kp-stage">'
            . '<div class="mnc-kp-grid">'
            . '<div class="mnc-kp-board' . ($isSavedMode ? ' is-saved' : '') . '" id="kpBoardCard">'
            . '<div id="kpPlayView"' . ($isSavedMode ? ' style="display:none;"' : '') . '>'
            . $gateHtml
            . '<div class="mnc-kp-topbar">'
            . '<div class="mnc-kp-brand">' . self::renderPopupDieSvg(5, false, 18) . ' WÜRFELPOKER <small id="kpGameTag">Spiel ' . ($game !== null ? '#' . (int)$game['id'] : '…') . '</small></div>'
            . '<div class="mnc-kp-ttools">'
            . '<span class="mnc-kp-pill is-games">Spiele: <b id="kpGamesToday">' . $gamesToday . '/' . $e($limitStr) . '</b></span>'
            . '<span class="mnc-kp-pill is-rolls">Würfe: <b id="kpRollsCount">' . $rollsUsed . '</b></span>'
            . '<button type="button" class="mnc-kp-topbtn is-new" id="kpNewGameBtn"' . (!$canPlay || !empty($cfg['closed']) ? ' disabled' : '') . '>↻ Neues Spiel</button>'
            . '<button type="button" class="mnc-kp-topbtn is-snd" id="kpSoundBtn" title="Ton an/aus"><svg id="kpSndIco" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" fill="#e2e8f0" stroke="#e2e8f0"/><path class="snd-wave" d="M15.5 8.5a5 5 0 0 1 0 7" stroke="#86efac"/></svg></button>'
            . '</div></div>'
            . '<div class="mnc-kp-yay" id="kpYayBanner"></div>'
            . '<div class="mnc-kp-felt">'
            . '<div class="mnc-kp-dice" id="kpDiceRow">' . $diceHtml . '</div>'
            . '<button type="button" class="mnc-kp-rollbtn" id="kpRollBtn"' . (!$canPlay || !empty($cfg['closed']) || $rollsLeft <= 0 ? ' disabled' : '') . '>'
            . '<span class="num" id="kpRollsLeft">' . $rollsLeft . '</span>'
            . '<span class="txt">Würfeln</span>'
            . '</button>'
            . '</div>'
            . '<div class="mnc-kp-sheets">'
            . '<div class="mnc-kp-col"><div class="mnc-kp-chead">Linker Bereich</div><table class="mnc-kp-tbl"><colgroup><col style="width:42%;"><col style="width:22%;"><col style="width:36%;"></colgroup>' . $leftRows . '</table></div>'
            . '<div class="mnc-kp-col"><div class="mnc-kp-chead">Rechter Bereich</div><table class="mnc-kp-tbl"><colgroup><col style="width:46%;"><col style="width:19%;"><col style="width:35%;"></colgroup>' . $rightRows . '</table></div>'
            . '</div>'
            . '<div class="mnc-kp-foot">'
            . '<div class="mnc-kp-ftitle">' . Icons::svg('star', 20) . ' Gesamtergebnis</div>'
            . '<div class="mnc-kp-fscore" id="kpGrandTotal">' . $totalScore . '</div>'
            . '</div>'
            . '<div class="mnc-kp-status" id="kpStatusLine">Klicke auf „Würfeln“ (oder Leertaste) · Runde ' . min(13, $filledCount + 1) . '/13</div>'
            . '</div>'
            . '<div id="kpSavedView"' . ($isSavedMode ? '' : ' style="display:none;"') . '>' . $savedInitialHtml . '</div>'
            . '</div>'
            . '<aside class="mnc-kp-side">'
            . '<button type="button" class="mnc-kp-sref" id="kpRefreshSide">Aktualisieren</button>'
            . '<div id="kpSideInner">' . $sidebarInner . '</div>'
            . '</aside>'
            . '</div></div></div>'
            . '<div class="mnc-kp-modal-bg" id="kpModalBg" role="dialog" aria-modal="true">'
            . '<div class="mnc-kp-modal"><h3 id="kpModalTitle">Wurf eintragen?</h3><div id="kpModalScore" class="mnc-kp-go-score" style="display:none;">0</div><p id="kpModalMsg"></p>'
            . '<div class="mnc-kp-mbtns"><button type="button" class="mnc-kp-mbtn" id="kpModalCancel">Abbrechen</button><button type="button" class="mnc-kp-mbtn is-ok" id="kpModalOk">Ja, eintragen</button></div>'
            . '</div></div>'
            . '<script>(function(){'
            . 'var csrf=' . $csrfJs . ';var useDialog=' . ($confirmDialog ? 'true' : 'false') . ';'
            . 'var soundOn=(function(){try{return localStorage.getItem("mnc_dicepoker_sound")!=="0";}catch(e){return true;}})();'
            . 'var soundEngine=(function(){'
            . 'var base="plugins/games-dicepoker/assets/sounds/";'
            . 'var files={shake:"dice-shake-1.ogg",t1:"dice-throw-1.ogg",t2:"dice-throw-2.ogg",t3:"dice-throw-3.ogg",grab:"dice-grab-1.ogg",chip:"chip-lay-1.ogg"};'
            . 'var ctx=null,outNode=null,bufs={},loading={},failed={},throwIdx=0;'
            . 'function initCtx(){if(ctx)return ctx;var C=window.AudioContext||window.webkitAudioContext;if(!C)return null;try{ctx=new C();var comp=ctx.createDynamicsCompressor();comp.threshold.value=-12;comp.knee.value=10;comp.ratio.value=4;outNode=ctx.createGain();outNode.gain.value=1.45;outNode.connect(comp);comp.connect(ctx.destination);return ctx;}catch(e){return null;}}'
            . 'function loadBuf(k){if(bufs[k]||loading[k]||failed[k]||!files[k])return;loading[k]=true;fetch(base+files[k]+"?v=cc0",{credentials:"same-origin"}).then(function(r){if(!r.ok)throw new Error("404");return r.arrayBuffer();}).then(function(ab){var c=initCtx();if(!c)return null;return c.decodeAudioData(ab);}).then(function(dec){if(dec)bufs[k]=dec;loading[k]=false;}).catch(function(){failed[k]=true;loading[k]=false;});}'
            . 'function playBuf(k,delaySec,gainMul){var c=initCtx();var d=delaySec||0;var gVal=gainMul||1.0;if(c&&outNode&&bufs[k]){try{var run=function(){var s=c.createBufferSource();s.buffer=bufs[k];var g=c.createGain();g.gain.value=gVal;s.connect(g);g.connect(outNode);s.start(c.currentTime+d);};if(c.state==="suspended"){c.resume().then(run).catch(function(){});}else{run();}return true;}catch(e){}}if(!failed[k]&&files[k]){loadBuf(k);var fireHtml=function(){try{var a=new Audio(base+files[k]+"?v=cc0");a.volume=Math.min(1,0.95*gVal);var p=a.play();if(p&&p.catch)p.catch(function(){});}catch(e){}};if(d>0){setTimeout(fireHtml,Math.round(d*1000));}else{fireHtml();}return true;}return false;}'
            . 'function tone(c,t,f1,f2,d,v,tp){var o=c.createOscillator();var g=c.createGain();o.type=tp||"triangle";o.frequency.setValueAtTime(f1,t);if(f2&&f2!==f1){o.frequency.exponentialRampToValueAtTime(f2,t+d);}g.gain.setValueAtTime(0.001,t);g.gain.linearRampToValueAtTime(v||0.40,t+0.008);g.gain.exponentialRampToValueAtTime(0.001,t+d);o.connect(g);g.connect(outNode);o.start(t);o.stop(t+d+0.02);}'
            . 'function playTone(key){var c=initCtx();if(!c)return;var run=function(){var t=c.currentTime+0.01;'
            . 'if(key==="nopoints"){tone(c,t,275,215,0.15,0.38,"sawtooth");tone(c,t+0.13,195,135,0.22,0.34,"sawtooth");}'
            . 'else if(key==="dicepoker"||key==="fivekind"){tone(c,t,523.25,523.25,0.12,0.44,"triangle");tone(c,t+0.09,659.25,659.25,0.12,0.44,"triangle");tone(c,t+0.18,783.99,783.99,0.14,0.48,"triangle");tone(c,t+0.28,1046.5,1046.5,0.36,0.54,"triangle");tone(c,t+0.28,1567.98,1567.98,0.32,0.22,"sine");}'
            . 'else if(key==="applause"){tone(c,t,523.25,523.25,0.11,0.42,"triangle");tone(c,t+0.10,659.25,659.25,0.11,0.42,"triangle");tone(c,t+0.20,783.99,783.99,0.13,0.46,"triangle");tone(c,t+0.31,1046.5,1046.5,0.40,0.50,"triangle");}'
            . 'else{tone(c,t,580,460,0.05,0.25,"triangle");}};'
            . 'try{if(c.state==="suspended"){c.resume().then(run).catch(function(){});}else{run();}}catch(e){}}'
            . 'function play(key){if(!soundOn)return;'
            . 'if(key==="dice"){throwIdx=(throwIdx+1)%3;var tk=["t1","t2","t3"][throwIdx];playBuf("shake",0,1.0);playBuf(tk,0.28,1.05);return;}'
            . 'if(key==="move"){if(!playBuf("grab",0,0.9))playTone("click");return;}'
            . 'if(key==="click"){if(!playBuf("chip",0,0.85))playTone("click");return;}'
            . 'playTone(key);}'
            . 'function warmUp(){initCtx();Object.keys(files).forEach(loadBuf);}'
            . 'return {play:play,warmUp:warmUp};'
            . '})();'
            . 'var busy=false;var rollsUsed=' . $rollsUsed . ';var finished=' . ($isSavedMode ? 'true' : 'false') . ';var totalRollsInGame=' . (int)($game['rolls_total'] ?? $rollsUsed) . ';var filledCount=' . $filledCount . ';var scoreSoundPlayed=false;'
            . 'var boardCard=document.getElementById("kpBoardCard");'
            . 'var playView=document.getElementById("kpPlayView");'
            . 'var savedView=document.getElementById("kpSavedView");'
            . 'var diceRow=document.getElementById("kpDiceRow");'
            . 'var rollBtn=document.getElementById("kpRollBtn");'
            . 'var newBtn=document.getElementById("kpNewGameBtn");'
            . 'var sndBtn=document.getElementById("kpSoundBtn");'
            . 'var refBtn=document.getElementById("kpRefreshSide");'
            . 'var modalBg=document.getElementById("kpModalBg");var pendingField=null;var modalMode="";'
            . 'var held=[0,0,0,0,0];'
            . 'var fieldNames={f_ones:"Einer",f_twos:"Zweier",f_threes:"Dreier",f_fours:"Vierer",f_fives:"Fünfer",f_sixes:"Sechser",f_three_kind:"Pasch Drei",f_four_kind:"Pasch Vier",f_full_house:"Full House",f_small_straight:"Kl. Straße",f_large_straight:"Gr. Straße",f_five_kind:"5er-Pasch",f_chance:"Krempel"};'
            . 'function playRollSound(){soundEngine.play("dice");}'
            . 'function playHoldSound(isH){soundEngine.play(isH?"move":"click");}'
            . 'function playScoreSound(pts){soundEngine.play(pts>0?"click":"nopoints");}'
            . 'function updateSoundUi(){if(!sndBtn)return;sndBtn.classList.toggle("is-muted",!soundOn);var waves=sndBtn.querySelectorAll(".snd-wave");waves.forEach(function(w){w.style.display=soundOn?"":"none";});sndBtn.title=soundOn?"Ton ausschalten":"Ton einschalten";}'
            . 'updateSoundUi();document.addEventListener("pointerdown",function(){soundEngine.warmUp();},{once:true});'
            . 'function makeDieSvg(v,isH){var pm={1:[[30,30]],2:[[17,17],[43,43]],3:[[17,17],[30,30],[43,43]],4:[[17,17],[43,17],[17,43],[43,43]],5:[[17,17],[43,17],[30,30],[17,43],[43,43]],6:[[17,15],[43,15],[17,30],[43,30],[17,45],[43,45]]};var pts=pm[v]||[];var br=isH?"#f2bf2c":"#d7e4da";var bg=isH?"#fff7cf":"#f7faf7";var pipCol=isH?"#1e330e":"#18291e";var ds="";pts.forEach(function(p){ds+=\'<circle cx="\'+p[0]+\'" cy="\'+p[1]+\'" r="4.2" fill="\'+pipCol+\'"/>\';});var holdTag=isH?\'<text x="30" y="55" text-anchor="middle" font-size="9" font-weight="700" fill="#8a5c00" font-family="Rajdhani,Verdana,sans-serif" letter-spacing="0.8">HOLD</text>\':"";return \'<svg viewBox="0 0 60 60" width="50" height="50"><rect x="2" y="2" width="56" height="56" rx="11" fill="\'+bg+\'" stroke="\'+br+\'" stroke-width="2.4"/><rect x="5" y="5" width="50" height="15" rx="7" fill="rgba(255,255,255,0.65)"/>\'+ds+holdTag+\'</svg>\';}'
            . 'function renderDice(vals,hMask,used){diceRow.innerHTML="";for(var i=0;i<5;i++){var b=document.createElement("button");b.type="button";var isH=used>0&&!!hMask[i];b.className="mnc-kp-die"+(isH?" is-held":"");b.dataset.idx=String(i);b.disabled=(used===0||finished);b.innerHTML=makeDieSvg(vals[i]||i+1,isH);(function(idx,btn){btn.addEventListener("click",function(){if(btn.disabled||busy)return;held[idx]=held[idx]?0:1;btn.classList.toggle("is-held",!!held[idx]);btn.innerHTML=makeDieSvg(vals[idx]||idx+1,!!held[idx]);playHoldSound(!!held[idx]);});})(i,b);diceRow.appendChild(b);}}'
            . 'function openModal(mode,title,msg,okTxt,cancelTxt,bigScore){modalMode=mode;document.getElementById("kpModalTitle").textContent=title;document.getElementById("kpModalMsg").textContent=msg;document.getElementById("kpModalOk").textContent=okTxt;document.getElementById("kpModalCancel").textContent=cancelTxt;var sc=document.getElementById("kpModalScore");if(sc){if(bigScore!==null&&bigScore!==undefined){sc.textContent=String(bigScore);sc.style.display="block";}else{sc.style.display="none";}}modalBg.classList.add("is-open");}'
            . 'function openConfirm(fk,ptsTxt){pendingField=fk;openModal("score",(fieldNames[fk]||fk)+" eintragen?","Möchtest du "+ptsTxt+" Punkte im Feld „"+(fieldNames[fk]||fk)+"“ verbindlich eintragen?","Ja, eintragen","Abbrechen",null);}'
            . 'document.getElementById("kpModalCancel").onclick=function(){pendingField=null;modalMode="";modalBg.classList.remove("is-open");soundEngine.play("click");};'
            . 'document.getElementById("kpModalOk").onclick=function(){var m=modalMode;var fk=pendingField;pendingField=null;modalMode="";modalBg.classList.remove("is-open");if(m==="score"&&fk){doApi("score",{field:fk});}else if(m==="newgame"||m==="gameover"){doApi("new_game");}};'
            . 'function bindSavedBtns(){var sn=document.getElementById("kpSavedNewBtn");if(sn){sn.onclick=function(){doApi("new_game");};}var sc=document.getElementById("kpSavedCloseBtn");if(sc){sc.onclick=function(){soundEngine.play("click");window.close();setTimeout(function(){if(!window.closed){window.location.href="index.php?route=dicepoker";}},150);};}}'
            . 'function showPlayView(){if(boardCard)boardCard.classList.remove("is-saved");if(savedView){savedView.style.display="none";savedView.innerHTML="";}if(playView)playView.style.display="";}'
            . 'function showSavedView(html){if(boardCard)boardCard.classList.add("is-saved");if(playView)playView.style.display="none";if(savedView){savedView.innerHTML=html;savedView.style.display="";}bindSavedBtns();}'
            . 'function bindScoreBtns(){document.querySelectorAll("[data-score-field]").forEach(function(btn){btn.onclick=function(){if(busy||btn.disabled)return;var fk=btn.getAttribute("data-score-field");if(useDialog){openConfirm(fk,btn.textContent);return;}doApi("score",{field:fk});};});}'
            . 'function applyState(st){'
            . 'rollsUsed=st.rolls_used||0;finished=!!st.finished;if(typeof st.rolls_total==="number"){totalRollsInGame=st.rolls_total;}if(typeof st.filled_count==="number"){filledCount=st.filled_count;}held=(st.held&&st.held.length===5)?st.held.map(Number):[0,0,0,0,0];'
            . 'if(!finished){showPlayView();}'
            . 'var dVals=(st.dice&&st.dice.length===5&&rollsUsed>0)?st.dice:[1,2,3,4,5];'
            . 'renderDice(dVals,held,rollsUsed);'
            . 'document.getElementById("kpGameTag").textContent="Spiel #"+(st.game_id||"…");'
            . 'if(typeof st.games_today==="number"){document.getElementById("kpGamesToday").textContent=st.games_today+"/"+(st.games_per_day>0?st.games_per_day:"∞");}'
            . 'document.getElementById("kpRollsCount").textContent=String(totalRollsInGame);'
            . 'document.getElementById("kpRollsLeft").textContent=String(finished?0:st.rolls_left);'
            . 'rollBtn.disabled=(finished||st.rolls_left<=0);'
            . 'document.getElementById("kpTopBonus").textContent=st.sum_top+"/63";'
            . 'var bn=document.getElementById("kpTopBonusNote");if(bn)bn.textContent=st.top_bonus>0?"+35 ✓":"35 bei 63+";'
            . 'document.getElementById("kpTopTotal").textContent=String(st.top_total);'
            . 'document.getElementById("kpBonusFiveKind").textContent=String(st.bonus_five_kind);'
            . 'document.getElementById("kpBotTotal").textContent=String(st.sum_bottom);'
            . 'document.getElementById("kpGrandTotal").textContent=String(st.total_score);'
            . 'var yay=document.getElementById("kpYayBanner");'
            . 'if(finished){scoreSoundPlayed=false;yay.style.display="none";soundEngine.play("applause");if(st.summary_html){showSavedView(st.summary_html);}else{openModal("gameover","Spiel beendet!","Dein Ergebnis wurde automatisch in der Highscore-Liste gespeichert.","↻ Neues Spiel","Schließen",st.total_score);}}'
            . 'else if(st.is_five_kind){scoreSoundPlayed=false;yay.style.display="block";yay.textContent="5ER-PASCH! "+(st.bonus_five_kind_award>0?"(+100 Zusatz-5er-Pasch-Bonus!)":"(50 Punkte verfügbar!)");soundEngine.play("dicepoker");}'
            . 'else{yay.style.display="none";if(st.last_score&&typeof st.last_score.awarded==="number"){if(!scoreSoundPlayed){playScoreSound(st.last_score.awarded);}scoreSoundPlayed=false;}}'
            . 'document.getElementById("kpStatusLine").textContent=finished?("Spiel beendet · "+st.total_score+" Punkte"):(rollsUsed>0?("Würfel anklicken (1–5) zum Halten (HOLD) · Rechts eintragen · Runde "+Math.min(13,(st.filled_count||0)+1)+"/13"):("Klicke auf „Würfeln“ (oder Leertaste) · Runde "+Math.min(13,(st.filled_count||0)+1)+"/13"));'
            . 'if(st.fields){Object.keys(st.fields).forEach(function(fk){'
            . 'var row=document.querySelector("[data-kp-row="+fk+"]");'
            . 'var vTd=document.querySelector("[data-kp-val="+fk+"]");'
            . 'var bTd=document.querySelector("[data-kp-btn="+fk+"]");'
            . 'var fv=st.fields[fk];'
            . 'if(row)row.classList.toggle("is-playable",fv===null&&rollsUsed>0);'
            . 'if(fv!==null&&fv!==undefined){if(vTd)vTd.innerHTML=(fv===0?\'<span class="mnc-kp-val-zero">0</span>\':\'<span class="mnc-kp-val">\'+fv+\'</span>\');if(bTd)bTd.innerHTML=\'<span class="mnc-kp-done-pill">✓</span>\';}'
            . 'else{if(vTd)vTd.innerHTML="";if(bTd){if(rollsUsed>0&&st.possible){var pt=st.possible[fk]||0;bTd.innerHTML=\'<button type="button" class="mnc-kp-pick \'+(pt>0?"is-pos":"is-zero")+\'" data-score-field="\'+fk+\'">\'+(pt>0?"+"+pt:"0")+\'</button>\';}else{bTd.innerHTML=\'<button type="button" class="mnc-kp-pick is-idle" data-score-field="\'+fk+\'" disabled>—</button>\';}}}'
            . '});}'
            . 'bindScoreBtns();'
            . 'if(st.sidebar_html){document.getElementById("kpSideInner").innerHTML=st.sidebar_html;}'
            . '}'
            . 'function runRollAnim(finalRes){'
            . 'var delays=[38,42,46,52,58,66,76,88,105,125,148,175,195];'
            . 'var step=0;'
            . 'var rollingBtns=diceRow.querySelectorAll(".mnc-kp-die:not(.is-held)");'
            . 'rollingBtns.forEach(function(el){el.classList.add("is-rolling");});'
            . 'function tick(){'
            . 'if(step<delays.length){'
            . 'rollingBtns.forEach(function(el){var rv=Math.floor(Math.random()*6)+1;el.innerHTML=makeDieSvg(rv,false);});'
            . 'var d=delays[step++];setTimeout(tick,d);'
            . '}else{'
            . 'rollingBtns.forEach(function(el){el.classList.remove("is-rolling");});'
            . 'busy=false;applyState(finalRes);'
            . '}'
            . '}'
            . 'tick();'
            . '}'
            . 'function doApi(action,extra){'
            . 'if(busy)return;busy=true;'
            . 'var fd=new FormData();fd.append("' . Security::CSRF_FIELD . '",csrf);fd.append("kn_action",action);'
            . 'var rollbackScore=null;'
            . 'if(action==="roll"){totalRollsInGame++;for(var i=0;i<5;i++){fd.append("held["+i+"]",held[i]?"1":"0");}diceRow.querySelectorAll(".mnc-kp-die:not(.is-held)").forEach(function(el){el.classList.add("is-rolling");});playRollSound();}'
            . 'if(action==="new_game"){totalRollsInGame=0;filledCount=0;held=[0,0,0,0,0];soundEngine.play("click");}'
            . 'if(action==="score"&&extra&&extra.field){'
            . 'var sFk=extra.field;var sBtn=document.querySelector("[data-score-field="+sFk+"]");var sVTd=document.querySelector("[data-kp-val="+sFk+"]");'
            . 'var sPrevV=sVTd?sVTd.innerHTML:"";var sPrevB=sBtn?sBtn.textContent:"";var sPrevRollDis=rollBtn?rollBtn.disabled:false;'
            . 'var sPts=sBtn?parseInt(String(sBtn.textContent||"0").replace(/[^0-9-]/g,""),10):0;if(isNaN(sPts))sPts=0;'
            . 'if(filledCount<12){playScoreSound(sPts);scoreSoundPlayed=true;}else{scoreSoundPlayed=false;}'
            . 'if(sVTd){sVTd.innerHTML=(sPts===0?\'<span class="mnc-kp-val-zero">0</span>\':\'<span class="mnc-kp-val">\'+sPts+\'</span>\');}'
            . 'if(sBtn){sBtn.textContent="…";}'
            . 'document.querySelectorAll("[data-score-field]").forEach(function(b){b.disabled=true;});'
            . 'if(rollBtn){rollBtn.disabled=true;}'
            . 'var stEl=document.getElementById("kpStatusLine");if(stEl){stEl.textContent=filledCount>=12?"Spiel wird gespeichert …":"Speichere "+(fieldNames[sFk]||sFk)+" …";}'
            . 'rollbackScore=function(){scoreSoundPlayed=false;if(sVTd)sVTd.innerHTML=sPrevV;if(sBtn)sBtn.textContent=sPrevB;document.querySelectorAll("[data-score-field]").forEach(function(b){if(!b.classList.contains("is-idle"))b.disabled=false;});if(rollBtn)rollBtn.disabled=sPrevRollDis;};'
            . '}'
            . 'if(extra){Object.keys(extra).forEach(function(k){fd.append(k,extra[k]);});}'
            . 'fetch("index.php?route=dicepoker-api",{method:"POST",body:fd,credentials:"same-origin"})'
            . '.then(function(r){return r.json();})'
            . '.then(function(res){if(!res||!res.ok){busy=false;if(rollbackScore)rollbackScore();diceRow.querySelectorAll(".mnc-kp-die").forEach(function(el){el.classList.remove("is-rolling");});alert(res&&res.error?res.error:"Aktion fehlgeschlagen.");return;}if(action==="sidebar"){busy=false;if(res.sidebar_html)document.getElementById("kpSideInner").innerHTML=res.sidebar_html;return;}if(action==="roll"){runRollAnim(res);return;}busy=false;applyState(res);})'
            . '.catch(function(){busy=false;if(rollbackScore)rollbackScore();diceRow.querySelectorAll(".mnc-kp-die").forEach(function(el){el.classList.remove("is-rolling");});});'
            . '}'
            . 'if(rollBtn)rollBtn.addEventListener("click",function(){if(!rollBtn.disabled)doApi("roll");});'
            . 'if(newBtn)newBtn.addEventListener("click",function(){if(!finished){soundEngine.play("click");openModal("newgame","Neues Spiel starten?","Das aktuelle Spiel wird abgebrochen und eine neue Runde gestartet.","Ja, neu starten","Abbrechen",null);return;}doApi("new_game");});'
            . 'if(sndBtn)sndBtn.addEventListener("click",function(){soundOn=!soundOn;try{localStorage.setItem("mnc_dicepoker_sound",soundOn?"1":"0");}catch(e){}updateSoundUi();if(soundOn)soundEngine.play("click");});'
            . 'if(refBtn)refBtn.addEventListener("click",function(){doApi("sidebar");});'
            . 'document.addEventListener("keydown",function(ev){if(busy||pendingField||document.activeElement.tagName==="INPUT"||document.activeElement.tagName==="TEXTAREA")return;if(ev.code==="Space"&&rollBtn&&!rollBtn.disabled){ev.preventDefault();doApi("roll");}else if(rollsUsed>0&&!finished&&ev.key>="1"&&ev.key<="5"){var idx=parseInt(ev.key,10)-1;var b=diceRow.querySelector(".mnc-kp-die[data-idx=\'"+idx+"\']");if(b&&!b.disabled){ev.preventDefault();b.click();}}});'
            . 'bindScoreBtns();bindSavedBtns();'
            . '})();</script>'
            . '</body></html>';
    }

    /**
     * Einheitlicher 1:1 Popup-Würfel (sanftes grüngraues Elfenbein + durchgängig tiefdunkle Augen wie in Screenshot 14-17-15).
     */
    private static function renderPopupDieSvg(int $value, bool $held = false, int $size = 50): string
    {
        $pips = match ($value) {
            1 => [[30, 30]],
            2 => [[17, 17], [43, 43]],
            3 => [[17, 17], [30, 30], [43, 43]],
            4 => [[17, 17], [43, 17], [17, 43], [43, 43]],
            5 => [[17, 17], [43, 17], [30, 30], [17, 43], [43, 43]],
            6 => [[17, 15], [43, 15], [17, 30], [43, 30], [17, 45], [43, 45]],
            default => [],
        };
        $border = $held ? '#f2bf2c' : '#d7e4da';
        $fill1 = $held ? '#fffdf0' : '#ffffff';
        $fill2 = $held ? '#fff0b3' : '#f1f5f1';
        $pipColor = $held ? '#1e330e' : '#18291e';
        $gid = 'mncKpD' . $value . ($held ? 'H' : 'N') . random_int(100, 999);
        $dots = '';
        $pipR = $size <= 24 ? '4.8' : '4.2';
        foreach ($pips as [$cx, $cy]) {
            $dots .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $pipR . '" fill="' . $pipColor . '"/>';
        }
        $holdTxt = $held ? '<text x="30" y="55" text-anchor="middle" font-size="9" font-weight="700" fill="#8a5c00" font-family="Rajdhani,Verdana,sans-serif" letter-spacing="0.8">HOLD</text>' : '';
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 60" width="' . $size . '" height="' . $size . '" aria-hidden="true">'
            . '<defs><linearGradient id="' . $gid . '" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="' . $fill1 . '"/><stop offset="100%" stop-color="' . $fill2 . '"/>'
            . '</linearGradient></defs>'
            . '<rect x="2" y="2" width="56" height="56" rx="11" fill="url(#' . $gid . ')" stroke="' . $border . '" stroke-width="2.4"/>'
            . '<rect x="5" y="5" width="50" height="15" rx="7" fill="rgba(255,255,255,0.65)"/>'
            . $dots
            . $holdTxt
            . '</svg>';
    }

    /**
     * Profil-Tab „5er-Pasch“ im Benutzerprofil.
     *
     * @param array<string, mixed> $profileUser
     */
    public static function renderProfileTab(array $profileUser, App $app): string
    {
        $uid = (int)($profileUser['id'] ?? 0);
        $st = DicePokerService::getUserStats($app->db(), $uid);
        if ((int)$st['games'] === 0) {
            return '<p class="mnc-muted" style="margin:0;">Dieses Mitglied hat noch keine Würfelpoker-Runde abgeschlossen. <a href="index.php?route=dicepoker">Jetzt spielen &raquo;</a></p>';
        }
        $rows = '';
        foreach ($st['recent'] as $r) {
            $rows .= '<tr>'
                . '<td><strong style="color:#15803d;">' . (int)$r['total_score'] . ' Pkt.</strong></td>'
                . '<td>' . ((int)$r['f_five_kind'] === 50 ? '50' : '0') . ((int)$r['bonus_five_kind'] > 0 ? ' (+' . (int)$r['bonus_five_kind'] . ')' : '') . '</td>'
                . '<td>' . ((int)$r['finished_at'] > 0 ? date('d.m.Y H:i', (int)$r['finished_at']) : '—') . '</td>'
                . '<td><a href="index.php?route=dicepoker&amp;tab=highscores&amp;view_game=' . (int)$r['id'] . '">Spielzettel</a></td>'
                . '</tr>';
        }
        return '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:8px;margin-bottom:10px;">'
            . '<div style="background:var(--mnc-surface-alt,#f8fafc);border:1px solid var(--mnc-border,#cbd5e1);border-radius:6px;padding:8px;text-align:center;"><div class="mnc-muted" style="font-size:11px;">Spiele</div><strong style="font-size:16px;">' . number_format((int)$st['games'], 0, ',', '.') . '</strong></div>'
            . '<div style="background:var(--mnc-surface-alt,#f8fafc);border:1px solid var(--mnc-border,#cbd5e1);border-radius:6px;padding:8px;text-align:center;"><div class="mnc-muted" style="font-size:11px;">Rekord</div><strong style="font-size:16px;color:#15803d;">' . (int)$st['best'] . '</strong></div>'
            . '<div style="background:var(--mnc-surface-alt,#f8fafc);border:1px solid var(--mnc-border,#cbd5e1);border-radius:6px;padding:8px;text-align:center;"><div class="mnc-muted" style="font-size:11px;">Schnitt</div><strong style="font-size:16px;">Ø ' . number_format((float)$st['avg'], 1, ',', '.') . '</strong></div>'
            . '<div style="background:var(--mnc-surface-alt,#f8fafc);border:1px solid var(--mnc-border,#cbd5e1);border-radius:6px;padding:8px;text-align:center;"><div class="mnc-muted" style="font-size:11px;">Würfelpoker</div><strong style="font-size:16px;">' . (int)$st['five_kinds'] . '</strong></div>'
            . '</div>'
            . '<table style="width:100%;border-collapse:collapse;font-size:12.5px;"><thead><tr style="border-bottom:1px solid #cbd5e1;text-align:left;"><th>Punkte</th><th>5er-Pasch</th><th>Datum</th><th></th></tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    private static function playScript(string $csrf): string
    {
        $csrfJs = json_encode($csrf, JSON_UNESCAPED_UNICODE);
        return '<script>(function(){'
            . 'var csrf=' . $csrfJs . ';'
            . 'var diceRow=document.getElementById("mncKnDiceRow");'
            . 'var rollForm=document.getElementById("mncKnRollForm");'
            . 'var soundCb=document.getElementById("mncKnSoundToggle");'
            . 'if(!diceRow||!rollForm)return;'
            . 'function playBeep(freq,dur){'
            . 'if(!soundCb||!soundCb.checked)return;'
            . 'try{var Ctx=window.AudioContext||window.webkitAudioContext;if(!Ctx)return;var c=new Ctx();var o=c.createOscillator();var g=c.createGain();o.type="triangle";o.frequency.value=freq;g.gain.setValueAtTime(0.08,c.currentTime);g.gain.exponentialRampToValueAtTime(0.001,c.currentTime+dur);o.connect(g);g.connect(c.destination);o.start();o.stop(c.currentTime+dur);}catch(e){}'
            . '}'
            . 'function bindDice(){'
            . 'diceRow.querySelectorAll(".mnc-kn-die-btn").forEach(function(btn){'
            . 'btn.addEventListener("click",function(){'
            . 'if(btn.disabled)return;'
            . 'var held=btn.classList.toggle("is-held");'
            . 'var inp=btn.querySelector(".mnc-kn-held-input");'
            . 'var tag=btn.querySelector(".mnc-kn-die-tag");'
            . 'if(inp)inp.value=held?"1":"0";'
            . 'if(tag)tag.textContent=held?"GEHALTEN":"Halten";'
            . 'playBeep(held?520:360,0.06);'
            . '});'
            . '});'
            . '}'
            . 'bindDice();'
            . 'rollForm.addEventListener("submit",function(ev){'
            . 'if(!window.fetch)return;'
            . 'ev.preventDefault();'
            . 'var btn=document.getElementById("mncKnRollBtn");'
            . 'if(btn)btn.disabled=true;'
            . 'document.querySelectorAll(".mnc-kn-pick-btn").forEach(function(sb){sb.disabled=true;});'
            . 'diceRow.querySelectorAll(".mnc-kn-die-btn:not(.is-held)").forEach(function(d){d.classList.add("is-rolling");});'
            . 'playBeep(260,0.08);setTimeout(function(){playBeep(340,0.07);},70);'
            . 'var fd=new FormData(rollForm);'
            . 'fetch("index.php?route=dicepoker-api",{method:"POST",body:fd,credentials:"same-origin"})'
            . '.then(function(r){return r.json();})'
            . '.then(function(res){'
            . 'if(!res||!res.ok){alert(res&&res.error?res.error:"Fehler beim Würfeln.");window.location.reload();return;}'
            . 'setTimeout(function(){'
            . 'if(res.dice_html){diceRow.innerHTML=res.dice_html;bindDice();}'
            . 'if(btn){btn.disabled=(res.rolls_used>=3);btn.textContent=res.rolls_used<3?("Nochmal würfeln ("+(res.rolls_used+1)+" / 3)"):"Alle 3 Würfe verbraucht – Feld wählen!";}'
            . 'var hint=document.getElementById("mncKnRollHint");'
            . 'if(hint)hint.textContent=res.rolls_used<3?"Klicke Würfel an, um sie zu halten – oder trage direkt unten Punkte ein.":"Wähle jetzt ein freies Feld im Spielzettel aus.";'
            . 'var yay=document.getElementById("mncKnYay");'
            . 'if(yay){if(res.is_five_kind){yay.style.display="block";yay.textContent="5ER-PASCH! "+(res.bonus_five_kind_award>0?"(+100 Zusatz-5er-Pasch-Bonus!)":"(50 Punkte verfügbar!)");playBeep(780,0.18);}else{yay.style.display="none";}}'
            . 'if(res.possible){'
            . 'Object.keys(res.possible).forEach(function(fk){'
            . 'var row=document.querySelector("tr[data-field-row="+fk+"].is-open");'
            . 'if(!row)return;'
            . 'var td=row.querySelector("td:last-child");'
            . 'if(!td)return;'
            . 'var pts=res.possible[fk];'
            . 'var cls=pts>0?"mnc-kn-pick-btn is-pos":"mnc-kn-pick-btn is-zero";'
            . 'var lbl=pts>0?("+"+pts+" Pkt."):"Streichen (0)";'
            . 'td.innerHTML=\'<form method="post" action="index.php?route=dicepoker" class="mnc-kn-score-form" style="margin:0;"><input type="hidden" name="' . Security::CSRF_FIELD . '" value="\'+csrf+\'"><input type="hidden" name="kn_action" value="score"><input type="hidden" name="field" value="\'+fk+\'"><button type="submit" class="\'+cls+\'">\'+lbl+\'</button></form>\';'
            . '});'
            . '}'
            . '},180);'
            . '})'
            . '.catch(function(){window.location.reload();});'
            . '});'
            . '})();</script>';
    }

    private static function frontendCss(): string
    {
        return '<style>'
            . '.mnc-kn-crumb{font-size:12.5px;font-weight:700;color:#14532d;margin-bottom:8px;padding:6px 10px;background:var(--mnc-surface-alt,#eef5ef);border:1px solid var(--mnc-border,#cbd5e1);border-radius:4px;}'
            . '.mnc-kn-banner{background:linear-gradient(180deg,#2d8a3e 0%,#166534 55%,#14532d 100%);border-bottom:2px solid #22c55e;padding:6px 12px;text-align:center;}'
            . '.mnc-kn-lobby-intro{padding:6px 4px 14px;font-size:12.5px;line-height:1.6;color:var(--mnc-text,#1e293b);}'
            . '.mnc-kn-lobby-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));border:1px solid var(--mnc-border,#d5e0d7);border-radius:6px;overflow:hidden;}'
            . '@media(max-width:620px){.mnc-kn-lobby-grid{grid-template-columns:1fr;}}'
            . '.mnc-kn-tile{display:flex;align-items:center;gap:12px;padding:12px 14px;text-decoration:none;background:var(--mnc-surface,#ffffff);border-bottom:1px solid var(--mnc-border,#e5ece7);border-right:1px solid var(--mnc-border,#e5ece7);color:var(--mnc-text,#1e293b);transition:background .12s ease;}'
            . '.mnc-kn-tile.is-alt{background:var(--mnc-surface-alt,#f5f7f5);}'
            . '.mnc-kn-tile:hover{background:#e7f6ec;text-decoration:none;}'
            . '.mnc-kn-tile-ico{flex:0 0 34px;display:inline-flex;align-items:center;justify-content:center;}'
            . '.mnc-kn-tile-txt{display:flex;flex-direction:column;gap:2px;min-width:0;}'
            . '.mnc-kn-tile-txt strong{font-size:12.5px;color:#14532d;}'
            . '.mnc-kn-tile-txt span{font-size:11px;color:var(--mnc-muted,#52675b);}'
            . '.mnc-kn-hero{background:linear-gradient(135deg,#1b4f2a 0%,#14532d 100%);border-bottom:2px solid #22c55e;padding:13px 16px;color:#fff;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;}'
            . '.mnc-kn-kicker{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:#bbf7d0;font-weight:700;}'
            . '.mnc-kn-title{margin:2px 0 0;font-size:19px;font-weight:800;color:#fff;}'
            . '.mnc-kn-meta-pills{display:flex;gap:6px;flex-wrap:wrap;}'
            . '.mnc-kn-pill{padding:4px 10px;border-radius:999px;background:rgba(0,0,0,.28);border:1px solid rgba(255,255,255,.22);font-size:11.5px;color:#ecfdf5;}'
            . '.mnc-kn-tabs{display:flex;gap:6px;flex-wrap:wrap;padding:9px 14px;background:var(--mnc-surface-alt,#f5f9f6);border-bottom:1px solid var(--mnc-border,#dbe5df);}'
            . '.mnc-kn-tab{padding:5px 12px;border-radius:6px;background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);color:var(--mnc-text,#1e293b);text-decoration:none;font-size:12px;font-weight:700;}'
            . '.mnc-kn-tab.is-active{background:#166534;border-color:#14532d;color:#fff;}'
            . '.mnc-kn-body{padding:14px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);}'
            . '.mnc-kn-userstrip{display:flex;gap:14px;flex-wrap:wrap;align-items:center;padding:8px 11px;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface-alt,#f8fafc);border-radius:6px;font-size:12.5px;margin-bottom:12px;}'
            . '.mnc-kn-arena{background:linear-gradient(180deg,#14532d 0%,#0f3d21 100%);border:2px solid #16a34a;border-radius:10px;padding:14px;margin-bottom:14px;color:#fff;text-align:center;}'
            . '.mnc-kn-yay{background:#facc15;color:#1e293b;font-weight:800;font-size:13.5px;padding:6px 12px;border-radius:6px;margin-bottom:10px;display:inline-block;}'
            . '.mnc-kn-dice-row{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;}'
            . '.mnc-kn-die-btn{background:rgba(255,255,255,.08);border:2px solid transparent;border-radius:10px;padding:6px 7px;cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:4px;color:#e2e8f0;transition:transform .14s ease,border-color .14s ease;}'
            . '.mnc-kn-die-btn:hover:not(:disabled){transform:translateY(-2px);background:rgba(255,255,255,.15);}'
            . '.mnc-kn-die-btn.is-held{border-color:#4ade80;background:rgba(34,197,94,.24);}'
            . '.mnc-kn-die-btn.is-rolling{animation:mncKnShake .22s linear infinite;}'
            . '@keyframes mncKnShake{0%{transform:rotate(-8deg);}50%{transform:rotate(8deg);}100%{transform:rotate(-8deg);}}'
            . '.mnc-kn-die-tag{font-size:10px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;}'
            . '.mnc-kn-controls{display:flex;flex-direction:column;align-items:center;gap:6px;}'
            . '.mnc-kn-roll-btn{font-size:14px;padding:8px 22px;font-weight:800;border-radius:7px;}'
            . '.mnc-kn-roll-hint{font-size:11.5px;color:#bbf7d0;}'
            . '.mnc-kn-sheet-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:12px;}'
            . '.mnc-kn-sheet-col{border:1px solid var(--mnc-border,#cbd5e1);border-radius:7px;overflow:hidden;background:var(--mnc-surface,#fff);}'
            . '.mnc-kn-col-head{background:#166534;color:#fff;font-weight:700;font-size:12.5px;padding:7px 10px;}'
            . '.mnc-kn-table{width:100%;border-collapse:collapse;font-size:12.5px;}'
            . '.mnc-kn-table td{padding:6px 10px;border-bottom:1px solid var(--mnc-border,#e2e8f0);vertical-align:middle;}'
            . '.mnc-kn-table tr.is-filled td{background:var(--mnc-surface-alt,#f8fafc);}'
            . '.mnc-kn-fhint{font-size:10.5px;color:var(--mnc-muted,#64748b);}'
            . '.mnc-kn-val-locked{display:inline-block;min-width:34px;text-align:center;font-weight:800;font-size:13.5px;padding:2px 8px;border-radius:4px;background:#e2e8f0;color:#0f172a;}'
            . '.mnc-kn-pick-btn{padding:4px 10px;border-radius:5px;font-size:12px;font-weight:700;cursor:pointer;border:1px solid transparent;}'
            . '.mnc-kn-pick-btn.is-pos{background:#16a34a;color:#fff;border-color:#15803d;}'
            . '.mnc-kn-pick-btn.is-pos:hover{background:#15803d;}'
            . '.mnc-kn-pick-btn.is-zero{background:#f1f5f9;color:#64748b;border-color:#cbd5e1;}'
            . '.mnc-kn-pick-btn.is-zero:hover{background:#fee2e2;color:#991b1b;border-color:#fca5a5;}'
            . '.mnc-kn-sumrow td{background:#f0fdf4 !important;font-weight:700;color:#14532d;}'
            . '.mnc-kn-totrow td{background:#dcfce7 !important;font-weight:800;color:#14532d;border-top:2px solid #22c55e;}'
            . '.mnc-kn-finish-banner,.mnc-kn-guest-box{text-align:center;padding:22px 14px;border:1px solid #bbf7d0;background:#f0fdf4;border-radius:8px;}'
            . '.mnc-kn-pills{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;}'
            . '.mnc-kn-ppill{padding:4px 11px;border-radius:999px;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);text-decoration:none;font-size:11.5px;font-weight:700;}'
            . '.mnc-kn-ppill.is-active{background:#166534;border-color:#14532d;color:#fff;}'
            . '.mnc-kn-htable{width:100%;border-collapse:collapse;font-size:12.5px;}'
            . '.mnc-kn-htable th{background:var(--mnc-surface-alt,#f1f5f9);text-align:left;padding:7px 8px;border-bottom:2px solid var(--mnc-border,#cbd5e1);font-size:11.5px;}'
            . '.mnc-kn-htable td{padding:7px 8px;border-bottom:1px solid var(--mnc-border,#e2e8f0);}'
            . '.mnc-kn-linkbtn{padding:2px 8px;border:1px solid #cbd5e1;border-radius:4px;font-size:11.5px;text-decoration:none;background:#fff;color:#1e293b;}'
            . '.mnc-kn-detail-card{border:2px solid #16a34a;border-radius:8px;padding:10px 12px;margin-bottom:14px;background:#f0fdf4;}'
            . '.mnc-kn-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;margin-bottom:12px;}'
            . '.mnc-kn-kpi{border:1px solid var(--mnc-border,#cbd5e1);border-radius:7px;padding:10px;text-align:center;background:var(--mnc-surface-alt,#f8fafc);}'
            . '.mnc-kn-kpi span{display:block;font-size:11px;color:var(--mnc-muted,#64748b);margin-bottom:3px;}'
            . '.mnc-kn-kpi strong{font-size:18px;}'
            . '.mnc-kn-mybox{padding:10px 12px;border-radius:6px;background:#f0fdf4;border:1px solid #bbf7d0;font-size:12.5px;color:#14532d;}'
            . '.mnc-kn-cform{padding:12px;border:1px solid var(--mnc-border,#cbd5e1);border-radius:7px;background:var(--mnc-surface-alt,#f8fafc);margin-bottom:14px;}'
            . '.mnc-kn-comment{border:1px solid var(--mnc-border,#e2e8f0);border-radius:6px;padding:9px 11px;margin-bottom:8px;background:var(--mnc-surface,#fff);}'
            . '.mnc-kn-chead{display:flex;justify-content:space-between;gap:8px;margin-bottom:5px;font-size:12px;border-bottom:1px solid var(--mnc-border,#f1f5f9);padding-bottom:4px;}'
            . '.mnc-kn-cbody{font-size:12.5px;line-height:1.48;}'
            . '.mnc-kn-cfg-tbl{width:100%;border-collapse:collapse;font-size:12px;}'
            . '.mnc-kn-cfg-tbl tr:nth-child(odd){background:var(--mnc-surface,#fff);}'
            . '.mnc-kn-cfg-tbl tr:nth-child(even){background:var(--mnc-surface-alt,#f5f8f5);}'
            . '.mnc-kn-cfg-tbl td{padding:9px 11px;border-bottom:1px solid var(--mnc-border,#dde7df);vertical-align:top;}'
            . '.mnc-kn-cfg-l{width:46%;}'
            . '.mnc-kn-cfg-l strong{display:block;font-size:12.5px;color:var(--mnc-text,#1e293b);margin-bottom:2px;}'
            . '.mnc-kn-cfg-l span{display:block;font-size:11px;color:var(--mnc-muted,#52675b);line-height:1.4;}'
            . '.mnc-kn-cfg-r{width:54%;}'
            . '.mnc-kn-cfg-lb{background:#2d3136 !important;color:#f8fafc !important;border:1px solid #64748b;border-radius:3px;padding:0 !important;font-size:12px;overflow-y:auto;}'
            . '.mnc-kn-cfg-lb option{padding:3px 8px;background:#2d3136;color:#f8fafc;}'
            . '.mnc-kn-cfg-lb option:checked{background:#16a34a;color:#ffffff;}'
            . '.mnc-kn-cfg-sel{padding:5px 8px;border:1px solid #cbd5e1;border-radius:4px;font-size:12px;background:#fff;color:#0f172a;min-width:255px;}'
            . '.mnc-kn-cfg-num{width:56px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:4px;font-size:12px;background:#fff;color:#0f172a;}'
            . '.mnc-kn-cfg-radios{display:flex;gap:22px;flex-wrap:wrap;align-items:center;font-size:12px;}'
            . '.mnc-kn-cfg-radios label{display:inline-flex;align-items:center;gap:5px;cursor:pointer;}'
            . '.mnc-kn-pl-grid{display:grid;grid-template-columns:repeat(3,minmax(92px,1fr));gap:6px 12px;max-width:360px;}'
            . '.mnc-kn-pl-item{display:flex;align-items:center;justify-content:space-between;gap:5px;font-size:11.5px;}'
            . '.mnc-kn-pl-item span{font-weight:700;white-space:nowrap;}'
            . '.mnc-kn-pl-item input{width:44px;padding:3px 5px;border:1px solid #cbd5e1;border-radius:3px;text-align:center;font-size:12px;}'
            . '.mnc-kn-cfg-foot{display:flex;justify-content:center;gap:10px;padding:10px 14px;background:#dfeedf;border-top:1px solid #c3d9c6;}'
            . '</style>';
    }

    /**
     * Erzeugt das dynamische Farb- & Hell-/Dunkelmodus-CSS für das Würfelpoker-Spielfeld-Popup,
     * passend zum aktuell gewählten Theme, Design-Switcher-Preset und ACP Style-Studio.
     */
    private static function buildPopupThemeCss(App $app, string $popupTpl): string
    {
        $activeTheme = $app->resolvedTheme();
        $mngMode = $app->resolvedMngMode();
        $preset = \MyNextCMS\Models\Style::normalizePreset($app->resolvedPreset());
        $customStyleCss = trim($app->activeStyleCss());

        $isDark = ($popupTpl === 'dark')
            || ($activeTheme === 'mynextgaming' && $mngMode === 'dark')
            || ($activeTheme !== 'mynextgaming' && $preset === 'black');

        $isMngGreen = ($activeTheme === 'mynextgaming') || ($preset === 'green');
        $presetHex = \MyNextCMS\Models\Style::PRESET_COLORS[$preset] ?? '#1e5f74';
        $pri = $activeTheme === 'mynextgaming' ? '#27873a' : ($preset === 'black' ? '#2563eb' : $presetHex);
        $priDark = $activeTheme === 'mynextgaming' ? '#1b692b' : ('color-mix(in srgb, ' . $pri . ' 76%, #000)');
        $priBright = $activeTheme === 'mynextgaming' ? '#4ade80' : ('color-mix(in srgb, ' . $pri . ' 62%, #fff)');

        $css = $customStyleCss !== '' ? ($customStyleCss . "\n") : '';
        $css .= ':root{--kp-pri:var(--mnc-primary,' . $pri . ');--kp-pri-d:' . $priDark . ';--kp-pri-b:' . $priBright . ';}';

        // Dynamische Akzentfarben für alle Nicht-Grün-Presets oder benutzerdefinierte ACP-Styles
        if (!$isMngGreen || $customStyleCss !== '') {
            $css .= 'a{color:var(--kp-pri);}'
                . '.mnc-kp-outer,.mnc-kp-board,.mnc-kp-side{border-top-color:var(--kp-pri);}'
                . '.mnc-kp-topbar,.mnc-kp-foot{background:linear-gradient(180deg,var(--kp-pri) 0%,var(--kp-pri-d) 100%);border-color:var(--kp-pri-d);}'
                . '.mnc-kp-felt{background:radial-gradient(ellipse 75% 90% at 45% 50%,rgba(255,255,255,.16) 0%,transparent 72%),linear-gradient(180deg,var(--kp-pri) 0%,var(--kp-pri-d) 100%);border-color:var(--kp-pri-d);}'
                . '.mnc-kp-chead,.mnc-kp-shead,.mnc-kps-crumb{background:linear-gradient(180deg,color-mix(in srgb,var(--kp-pri) 16%,#fff) 0%,color-mix(in srgb,var(--kp-pri) 24%,#fff) 100%);color:var(--kp-pri-d);border-bottom-color:var(--kp-pri);}'
                . '.mnc-kp-val,.mnc-kp-tpts,.mnc-kp-done-pill,.mnc-kp-sref,.mnc-kp-gtot,.mnc-kp-modal h3,.mnc-kp-go-score{color:var(--kp-pri);}'
                . '.mnc-kp-pick.is-pos,.mnc-kp-mbtn.is-ok,.mnc-kps-btn.is-new{background:linear-gradient(180deg,var(--kp-pri) 0%,var(--kp-pri-d) 100%);border-color:var(--kp-pri-d);color:#fff;}'
                . '.mnc-kp-tbl tr.is-playable:hover td,.mnc-kp-sref:hover{background:color-mix(in srgb,var(--kp-pri) 10%,#fff);}'
                . '.mnc-kp-modal{border-color:var(--kp-pri);border-top-color:var(--kp-pri);}';
        }

        // Vollständiger Dunkelmodus passend zum gewählten dunklen Theme/Style
        if ($isDark) {
            $bgPage = $activeTheme === 'mynextgaming' ? '#0b100d' : '#0f172a';
            $bgOuter = $activeTheme === 'mynextgaming' ? '#121915' : '#111827';
            $bgStage = $activeTheme === 'mynextgaming' ? '#0e1410' : '#0b1120';
            $bgCard = $activeTheme === 'mynextgaming' ? '#17211b' : '#1e293b';
            $bgCard2 = $activeTheme === 'mynextgaming' ? '#131c16' : '#162033';
            $bgIdle = $activeTheme === 'mynextgaming' ? '#0f1712' : '#0f172a';
            $brd = $activeTheme === 'mynextgaming' ? '#293b30' : '#334155';
            $hover = $activeTheme === 'mynextgaming' ? '#1f2e25' : '#26354d';

            $css .= 'html,body{background:' . $bgPage . ';color:#e6f0e9;}'
                . 'a{color:var(--kp-pri-b);}'
                . '.mnc-kp-outer{background:' . $bgOuter . ';border-color:' . $brd . ';border-top-color:var(--kp-pri);box-shadow:0 4px 18px rgba(0,0,0,.45);}'
                . '.mnc-kp-stage{background:' . $bgStage . ';}'
                . '.mnc-kp-board{background:linear-gradient(165deg,' . $bgCard . ' 0%,' . $bgCard2 . ' 100%);border-color:' . $brd . ';border-top-color:var(--kp-pri);box-shadow:0 6px 20px rgba(0,0,0,.45),inset 0 1px 0 rgba(255,255,255,.04);}'
                . '.mnc-kp-col,.mnc-kp-side{background:' . $bgCard . ';border-color:' . $brd . ';color:#e6f0e9;box-shadow:0 4px 14px rgba(0,0,0,.35);}'
                . '.mnc-kp-side{border-top-color:var(--kp-pri);}'
                . '.mnc-kp-chead,.mnc-kp-shead,.mnc-kps-crumb{background:linear-gradient(180deg,color-mix(in srgb,var(--kp-pri) 34%,' . $bgCard . ') 0%,color-mix(in srgb,var(--kp-pri) 22%,' . $bgCard2 . ') 100%);color:#ecfdf5;border-bottom-color:var(--kp-pri);}'
                . '.mnc-kp-tbl td,.mnc-kp-tbl tr.mnc-kp-srow td,.mnc-kp-tbl tr.mnc-kp-grow td,.mnc-kp-tbl tr.mnc-kp-padrow td{background:' . $bgCard . ';border-color:' . $brd . ';color:#e6f0e9;}'
                . '.mnc-kp-tbl tr.is-playable:hover td{background:' . $hover . ';}'
                . '.mnc-kp-lbl{color:#e6f0e9;}'
                . '.mnc-kp-gtot{color:var(--kp-pri-b);}'
                . '.mnc-kp-val,.mnc-kp-tpts,.mnc-kp-done-pill,.mnc-kp-go-score{color:var(--kp-pri-b);}'
                . '.mnc-kp-val-zero{background:#3b1618;color:#fca5a5;border-color:#7f1d1d;}'
                . '.mnc-kp-note,.mnc-kp-status,.mnc-kp-trk{color:#94a3b8;}'
                . '.mnc-kp-pick.is-idle,.mnc-kp-pick:disabled{background:' . $bgIdle . ';border-color:' . $brd . ';color:#64748b;}'
                . '.mnc-kp-pick.is-zero{background:#3b181a;border-color:#7f1d1d;color:#fca5a5;}'
                . '.mnc-kp-sref{background:' . $bgCard . ';color:var(--kp-pri-b);border-bottom:1px solid ' . $brd . ';}'
                . '.mnc-kp-sref:hover{background:' . $hover . ';}'
                . '#kpSideInner,.mnc-kp-sbody,.mnc-kp-tlist{background:' . $bgCard2 . ';color:#e6f0e9;}'
                . '.mnc-kp-trow{border-bottom-color:' . $brd . ';}'
                . '.mnc-kp-modal{background:' . $bgCard . ';border-color:var(--kp-pri);color:#e6f0e9;}'
                . '.mnc-kp-modal h3{color:var(--kp-pri-b);}'
                . '.mnc-kp-modal p{color:#cbd5e1;}'
                . '.mnc-kp-mbtn{background:' . $hover . ';border-color:' . $brd . ';color:#e6f0e9;}'
                . '.mnc-kp-board.is-saved,.mnc-kps-intro,.mnc-kps-band,.mnc-kps-ll,.mnc-kps-rl{background:' . $bgCard . ';color:#e6f0e9;}'
                . '.mnc-kps-lv,.mnc-kps-rv,.mnc-kps-meta,.mnc-kps-end td,.mnc-kps-footbar{background:' . $bgIdle . ';color:#e6f0e9;}'
                . '.mnc-kp-alert{background:#3b1618;border-color:#7f1d1d;color:#fecaca;}';
        }

        if ($popupTpl === 'classic') {
            $css .= '.mnc-kp-outer{border-radius:4px;box-shadow:none;}.mnc-kp-board,.mnc-kp-side,.mnc-kp-col,.mnc-kp-topbar,.mnc-kp-felt,.mnc-kp-foot{border-radius:4px;}';
        }

        return $css;
    }
}
