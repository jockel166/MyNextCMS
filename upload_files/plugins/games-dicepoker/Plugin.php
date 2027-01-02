<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GamesDicePoker;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use Throwable;

/**
 * 1-Klick-AddOn #24: Würfelpoker (Spiele-Ecke 2.0 – 100 % Clean-Room, 0 Core-Patches).
 *
 * Routen & Integrationen:
 *  - Frontend: ?route=dicepoker (Spielen, Highscores, Statistik, Spielregeln, Kommentare) & ?route=dicepoker-api (JSON-Wurf)
 *  - Seitenbox-Widget: `dicepoker_box` (linke Navbox „Spiele“ inkl. SVG-Würfel-Emblem & Rekorden)
 *  - Profil-Tab: `dicepoker` (persönliche Würfelpoker-Bilanz & letzte Spiele)
 *  - Eigene klappbare ACP-Gruppe `Würfelpoker` (Einstellungen, Highscores & Kommentare)
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        require_once __DIR__ . '/DicePokerService.php';
        require_once __DIR__ . '/DicePokerRenderer.php';
        require_once __DIR__ . '/DicePokerAdminRenderer.php';

        $manager->registerPermission('plugin.games_dicepoker', 'Würfelpoker (Spiele-Ecke) verwalten');
        $manager->registerAdminMenuGroup('dicepoker', 'Würfelpoker', 'star', 127);
        $manager->registerAdminMenu('dicepoker', 'dicepoker-admin', 'Einstellungen', 'settings', 'plugin.games_dicepoker', 10);
        $manager->registerAdminMenu('dicepoker', 'dicepoker-admin&tab=games', 'Spiele & Highscores', 'bar-chart', 'plugin.games_dicepoker', 20);
        $manager->registerAdminMenu('dicepoker', 'dicepoker-admin&tab=comments', 'Kommentare', 'message-square', 'plugin.games_dicepoker', 30);

        $manager->adminRouter()->add(
            'dicepoker-admin',
            fn(Request $r, AdminApp $admin): Response => DicePokerAdminRenderer::handle($r, $admin),
            ['GET', 'POST'],
            'plugin.games_dicepoker'
        );

        $manager->frontendRouter()->add(
            'dicepoker',
            fn(Request $r, App $app): Response => $this->handleFrontend($r, $app),
            ['GET', 'POST']
        );

        $manager->frontendRouter()->add(
            'dicepoker-popup',
            fn(Request $r, App $app): Response => $this->handlePopup($r, $app),
            ['GET', 'POST']
        );

        $manager->frontendRouter()->add(
            'dicepoker-api',
            fn(Request $r, App $app): Response => $this->handleApi($r, $app),
            ['POST']
        );

        $manager->registerWidget(
            'dicepoker_box',
            'Spiele (Würfelpoker)',
            static function (array $wCfg, string $zone, ?App $app = null): string {
                if (!$app instanceof App) {
                    return '';
                }
                $cfg = DicePokerService::loadConfig($app->config());
                if (empty($cfg['active'])) {
                    return '';
                }
                return DicePokerRenderer::renderNavboxWidget($app);
            },
            'left'
        );

        $manager->registerProfileTab(
            'dicepoker',
            'Würfelpoker',
            static function (array $profileUser, mixed $arg2 = null, ?App $arg3 = null): string {
                $app = $arg3 instanceof App ? $arg3 : ($arg2 instanceof App ? $arg2 : null);
                if (!$app instanceof App) {
                    return '';
                }
                return DicePokerRenderer::renderProfileTab($profileUser, $app);
            },
            'star'
        );
    }

    public function install(Database $db, Config $config): void
    {
        require_once __DIR__ . '/DicePokerService.php';
        DicePokerService::ensureSchema($db);
        DicePokerService::saveConfig($db, $config, DicePokerService::defaultConfig());
    }

    public function uninstall(Database $db, Config $config): void
    {
        require_once __DIR__ . '/DicePokerService.php';
        DicePokerService::saveConfig($db, $config, ['active' => false]);
    }

    private function handleFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        $cfg = DicePokerService::loadConfig($app->config());
        DicePokerService::ensureSchema($db);

        if (empty($cfg['active']) && !$app->auth()->can('plugin.games_dicepoker')) {
            return $app->renderError(404, 'Deaktiviert', 'Würfelpoker ist derzeit nicht aktiviert.');
        }

        $tab = $request->getString('tab', 'overview');
        if (!in_array($tab, ['overview', 'play', 'highscores', 'stats', 'rules', 'comments', 'config'], true)) {
            $tab = 'overview';
        }
        $period = $request->getString('period', 'all');
        if (!in_array($period, ['today', 'month', 'year', 'all', 'daypoints', 'daypoints_month', 'my_month'], true)) {
            $period = 'all';
        }

        $user = $app->auth()->user();
        $uid = $user !== null ? (int)$user['id'] : 0;
        $canPlay = $user !== null && $app->auth()->hasMinRole((string)$cfg['play_min_role']);
        $canConfig = $user !== null && ($app->auth()->can('plugin.games_dicepoker') || $app->auth()->hasMinRole((string)$cfg['config_min_role']));
        if ($tab === 'config' && !$canConfig) {
            return $app->renderError(403, 'Zugriff verweigert', 'Du hast keine Berechtigung, die Würfelpoker-Einstellungen zu ändern.');
        }
        $error = '';
        $lastFinished = null;

        if ($request->isPost()) {
            $act = $request->postString('kn_action', '');
            try {
                if ($act === 'new_game' && $canPlay && empty($cfg['closed'])) {
                    DicePokerService::startOrResumeGame($db, $uid, (string)$user['username'], $cfg);
                    return Response::redirect('index.php?route=dicepoker&tab=play');
                }
                if ($act === 'roll' && $canPlay && empty($cfg['closed'])) {
                    $rawHeld = $request->post('held', []);
                    $heldMask = [];
                    for ($i = 0; $i < 5; $i++) {
                        $heldMask[$i] = (is_array($rawHeld) && !empty($rawHeld[$i])) ? 1 : 0;
                    }
                    DicePokerService::rollDice($db, $uid, $heldMask);
                    return Response::redirect('index.php?route=dicepoker&tab=play');
                }
                if ($act === 'score' && $canPlay && empty($cfg['closed'])) {
                    $field = $request->postString('field', '');
                    $res = DicePokerService::scoreField($db, $uid, $field, $cfg);
                    if ($res['finished']) {
                        Session::set('_mnc_dicepoker_last_finished', (int)$res['game']['id']);
                        Session::flash('success', 'Runde abgeschlossen! Endergebnis: ' . (int)$res['game']['total_score'] . ' Punkte.');
                    } elseif ($res['bonus_five_kind_award'] > 0) {
                        Session::flash('success', 'Zusatz-5er-Pasch! +100 Bonuspunkte gutgeschrieben.');
                    }
                    return Response::redirect('index.php?route=dicepoker&tab=play');
                }
                if ($act === 'abort' && $canPlay) {
                    DicePokerService::abortActiveGame($db, $uid);
                    Session::flash('warning', 'Laufendes Spiel wurde abgebrochen.');
                    return Response::redirect('index.php?route=dicepoker&tab=play');
                }
                if ($act === 'add_comment' && $user !== null && !empty($cfg['allow_comments'])) {
                    $cleanTitle = $app->captcha()->censorText($request->postString('title', ''));
                    $cleanBody = $app->captcha()->censorText((string)$request->post('body', ''));
                    DicePokerService::addComment($db, $uid, (string)$user['username'], $cleanTitle, $cleanBody);
                    Session::flash('success', 'Dein Kommentar wurde gespeichert.');
                    return Response::redirect('index.php?route=dicepoker&tab=comments');
                }
                if ($act === 'save_config' && $canConfig) {
                    $dpt = [];
                    for ($i = 1; $i <= 10; $i++) {
                        $dpt[$i] = max(0, min(100, $request->postInt('pl_' . $i, 11 - $i)));
                    }
                    $statusVal = $request->postString('game_status', 'open');
                    $tplVal = $request->postString('template', 'modern');
                    $cmVal = $request->postString('confirm_mode', 'buttons');
                    DicePokerService::saveConfig($db, $app->config(), [
                        'closed' => ($statusVal === 'closed'),
                        'template' => in_array($tplVal, ['modern', 'classic', 'dark'], true) ? $tplVal : 'modern',
                        'confirm_mode' => in_array($cmVal, ['buttons', 'dialog'], true) ? $cmVal : 'buttons',
                        'games_per_day' => max(0, min(500, $request->postInt('games_per_day', 0))),
                        'bonus_five_kind_max' => max(0, min(2000, $request->postInt('bonus_five_kind_max', 900))),
                        'play_min_role' => $request->postString('play_min_role', 'user') ?: 'user',
                        'config_min_role' => $request->postString('config_min_role', 'admin') ?: 'admin',
                        'day_points_table' => $dpt,
                    ]);
                    Session::flash('success', 'Würfelpoker-Einstellungen wurden erfolgreich gespeichert.');
                    return Response::redirect('index.php?route=dicepoker&tab=config');
                }
            } catch (Throwable $ex) {
                $error = $ex->getMessage();
            }
        }

        $activeGame = ($canPlay && empty($cfg['closed'])) ? DicePokerService::findActiveGame($db, $uid) : null;
        $lastFinishedId = (int)Session::get('_mnc_dicepoker_last_finished', 0);
        if ($lastFinishedId > 0 && $activeGame === null) {
            $lastFinished = DicePokerService::findGame($db, $lastFinishedId);
            Session::forget('_mnc_dicepoker_last_finished');
        }

        $viewGameId = $request->getInt('view_game', 0);
        $viewGame = $viewGameId > 0 ? DicePokerService::findGame($db, $viewGameId) : null;

        $html = DicePokerRenderer::renderFrontendPage(
            $app,
            $tab,
            $period,
            $cfg,
            $activeGame,
            $lastFinished,
            $viewGame,
            $canPlay,
            $error
        );

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Würfelpoker – Spiele-Ecke',
            'content' => $html,
        ]));
    }

    private function handlePopup(Request $request, App $app): Response
    {
        $db = $app->db();
        $cfg = DicePokerService::loadConfig($app->config());
        DicePokerService::ensureSchema($db);

        if (empty($cfg['active']) && !$app->auth()->can('plugin.games_dicepoker')) {
            return $app->renderError(404, 'Deaktiviert', 'Würfelpoker ist derzeit nicht aktiviert.');
        }

        $user = $app->auth()->user();
        $uid = $user !== null ? (int)$user['id'] : 0;
        $canPlay = $user !== null && $app->auth()->hasMinRole((string)$cfg['play_min_role']);

        $activeGame = null;
        $savedGame = null;
        $error = '';
        $savedId = $request->getInt('saved', 0);
        if ($savedId > 0 && $user !== null) {
            $cand = DicePokerService::findGame($db, $savedId);
            if ($cand !== null && ((int)$cand['user_id'] === $uid || $app->auth()->can('plugin.games_dicepoker'))) {
                $savedGame = $cand;
            }
        }
        if ($savedGame === null && $canPlay && empty($cfg['closed'])) {
            try {
                // Jedes Öffnen / Seite neu laden im Popup startet eine frische Runde und zählt die Tages-Spielezahl hoch.
                $activeGame = DicePokerService::startFreshGame($db, $uid, (string)$user['username'], $cfg);
            } catch (Throwable $ex) {
                $error = $ex->getMessage();
            }
        }

        return Response::html(DicePokerRenderer::renderPopupWindow($app, $cfg, $activeGame, $canPlay, $error, $savedGame));
    }

    private function handleApi(Request $request, App $app): Response
    {
        $cfg = DicePokerService::loadConfig($app->config());
        $db = $app->db();
        $user = $app->auth()->user();
        if ($user === null || empty($cfg['active']) || !empty($cfg['closed']) || !$app->auth()->hasMinRole((string)$cfg['play_min_role'])) {
            return Response::json(['ok' => false, 'error' => 'Nicht berechtigt oder Spiel geschlossen.'], 403);
        }

        $act = $request->postString('kn_action', 'roll');
        $uid = (int)$user['id'];
        $uName = (string)$user['username'];

        try {
            if ($act === 'sidebar') {
                return Response::json([
                    'ok' => true,
                    'sidebar_html' => DicePokerRenderer::renderPopupSidebarInner($app),
                ]);
            }

            if ($act === 'new_game') {
                $game = DicePokerService::startFreshGame($db, $uid, $uName, $cfg);
                return Response::json(self::buildApiState($app, $game, $cfg, false, null, true, true));
            }

            if ($act === 'score') {
                $field = $request->postString('field', '');
                $res = DicePokerService::scoreField($db, $uid, $field, $cfg);
                $isFin = !empty($res['finished']);
                return Response::json(self::buildApiState($app, $res['game'], $cfg, $isFin, [
                    'field' => $field,
                    'awarded' => $res['awarded'],
                    'bonus_five_kind_award' => $res['bonus_five_kind_award'],
                ], $isFin, $isFin));
            }

            // Standard: roll
            $existing = DicePokerService::findActiveGame($db, $uid);
            if ($existing === null) {
                DicePokerService::startOrResumeGame($db, $uid, $uName, $cfg);
            }
            $rawHeld = $request->post('held', []);
            $heldMask = [];
            for ($i = 0; $i < 5; $i++) {
                $heldMask[$i] = (is_array($rawHeld) && !empty($rawHeld[$i])) ? 1 : 0;
            }
            $game = DicePokerService::rollDice($db, $uid, $heldMask);
            return Response::json(self::buildApiState($app, $game, $cfg, false, null, false, false));
        } catch (Throwable $ex) {
            return Response::json(['ok' => false, 'error' => $ex->getMessage()], 400);
        }
    }

    /**
     * @param array<string, mixed> $game
     * @param array<string, mixed> $cfg
     * @param array<string, mixed>|null $lastScore
     * @return array<string, mixed>
     */
    private static function buildApiState(
        App $app,
        array $game,
        array $cfg,
        bool $finished,
        ?array $lastScore,
        bool $includeSidebar = true,
        bool $includeGamesToday = true
    ): array {
        $db = $app->db();
        $uid = $app->auth()->id();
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

        $fieldsState = [];
        $filledCount = 0;
        foreach (DicePokerService::FIELDS as $fk => $_) {
            $v = $game[$fk] ?? null;
            if ($v !== null) {
                $filledCount++;
                $fieldsState[$fk] = (int)$v;
            } else {
                $fieldsState[$fk] = null;
            }
        }

        $diceHtml = '';
        for ($i = 0; $i < 5; $i++) {
            $dv = (int)$dice[$i];
            $isH = $rollsUsed > 0 && !empty($held[$i]);
            $diceHtml .= '<button type="button" class="mnc-kn-die-btn' . ($isH ? ' is-held' : '') . '" data-idx="' . $i . '" data-val="' . $dv . '"' . ($rollsUsed === 0 ? ' disabled' : '') . '>'
                . '<span class="mnc-kn-die-svg">' . DicePokerRenderer::renderDieSvg($dv, $isH, 58) . '</span>'
                . '<span class="mnc-kn-die-tag">' . ($isH ? 'GEHALTEN' : ($rollsUsed > 0 ? 'Halten' : 'Bereit')) . '</span>'
                . '<input type="hidden" name="held[' . $i . ']" value="' . ($isH ? '1' : '0') . '" class="mnc-kn-held-input">'
                . '</button>';
        }

        return [
            'ok' => true,
            'game_id' => (int)($game['id'] ?? 0),
            'finished' => $finished,
            'dice' => $dice,
            'held' => $held,
            'rolls_used' => $rollsUsed,
            'rolls_total' => (int)($game['rolls_total'] ?? 0),
            'rolls_left' => max(0, 3 - $rollsUsed),
            'filled_count' => $filledCount,
            'fields' => $fieldsState,
            'sum_top' => (int)($game['sum_top'] ?? 0),
            'top_bonus' => (int)($game['top_bonus'] ?? 0),
            'top_total' => (int)($game['top_total'] ?? 0),
            'bonus_five_kind' => (int)($game['bonus_five_kind'] ?? 0),
            'sum_bottom' => (int)($game['sum_bottom'] ?? 0),
            'total_score' => (int)($game['total_score'] ?? 0),
            'games_today' => $includeGamesToday ? DicePokerService::countUserGamesToday($db, $uid) : null,
            'games_per_day' => (int)($cfg['games_per_day'] ?? 0),
            'dice_html' => $diceHtml,
            'possible' => $eval['scores'],
            'is_five_kind' => $eval['is_five_kind'],
            'bonus_five_kind_award' => $eval['bonus_five_kind_award'],
            'last_score' => $lastScore,
            'summary_html' => $finished ? DicePokerRenderer::renderPopupSavedView($app, $game) : '',
            'sidebar_html' => $includeSidebar ? DicePokerRenderer::renderPopupSidebarInner($app) : '',
        ];
    }
}
