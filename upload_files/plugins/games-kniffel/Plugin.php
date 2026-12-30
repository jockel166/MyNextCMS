<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GamesKniffel;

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
 * 1-Klick-AddOn #24: Kniffel (Spiele-Ecke 2.0 – 100 % Clean-Room, 0 Core-Patches).
 *
 * Routen & Integrationen:
 *  - Frontend: ?route=kniffel (Spielen, Highscores, Statistik, Spielregeln, Kommentare) & ?route=kniffel-api (JSON-Wurf)
 *  - Seitenbox-Widget: `kniffel_box` (linke Navbox „Spiele“ inkl. SVG-Würfel-Emblem & Rekorden)
 *  - Profil-Tab: `kniffel` (persönliche Kniffel-Bilanz & letzte Spiele)
 *  - Eigene klappbare ACP-Gruppe `Kniffel` (Einstellungen, Highscores & Kommentare)
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        require_once __DIR__ . '/KniffelService.php';
        require_once __DIR__ . '/KniffelRenderer.php';
        require_once __DIR__ . '/KniffelAdminRenderer.php';

        $manager->registerPermission('plugin.games_kniffel', 'Kniffel (Spiele-Ecke) verwalten');
        $manager->registerAdminMenuGroup('kniffel', 'Kniffel', 'star', 127);
        $manager->registerAdminMenu('kniffel', 'kniffel-admin', 'Einstellungen', 'settings', 'plugin.games_kniffel', 10);
        $manager->registerAdminMenu('kniffel', 'kniffel-admin&tab=games', 'Spiele & Highscores', 'bar-chart', 'plugin.games_kniffel', 20);
        $manager->registerAdminMenu('kniffel', 'kniffel-admin&tab=comments', 'Kommentare', 'message-square', 'plugin.games_kniffel', 30);

        $manager->adminRouter()->add(
            'kniffel-admin',
            fn(Request $r, AdminApp $admin): Response => KniffelAdminRenderer::handle($r, $admin),
            ['GET', 'POST'],
            'plugin.games_kniffel'
        );

        $manager->frontendRouter()->add(
            'kniffel',
            fn(Request $r, App $app): Response => $this->handleFrontend($r, $app),
            ['GET', 'POST']
        );

        $manager->frontendRouter()->add(
            'kniffel-popup',
            fn(Request $r, App $app): Response => $this->handlePopup($r, $app),
            ['GET', 'POST']
        );

        $manager->frontendRouter()->add(
            'kniffel-api',
            fn(Request $r, App $app): Response => $this->handleApi($r, $app),
            ['POST']
        );

        $manager->registerWidget(
            'kniffel_box',
            'Spiele (Kniffel)',
            static function (array $wCfg, string $zone, ?App $app = null): string {
                if (!$app instanceof App) {
                    return '';
                }
                $cfg = KniffelService::loadConfig($app->config());
                if (empty($cfg['active'])) {
                    return '';
                }
                return KniffelRenderer::renderNavboxWidget($app);
            },
            'left'
        );

        $manager->registerProfileTab(
            'kniffel',
            'Kniffel',
            static function (array $profileUser, mixed $arg2 = null, ?App $arg3 = null): string {
                $app = $arg3 instanceof App ? $arg3 : ($arg2 instanceof App ? $arg2 : null);
                if (!$app instanceof App) {
                    return '';
                }
                return KniffelRenderer::renderProfileTab($profileUser, $app);
            },
            'star'
        );
    }

    public function install(Database $db, Config $config): void
    {
        require_once __DIR__ . '/KniffelService.php';
        KniffelService::ensureSchema($db);
        KniffelService::saveConfig($db, $config, KniffelService::defaultConfig());
    }

    public function uninstall(Database $db, Config $config): void
    {
        require_once __DIR__ . '/KniffelService.php';
        KniffelService::saveConfig($db, $config, ['active' => false]);
    }

    private function handleFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        $cfg = KniffelService::loadConfig($app->config());
        KniffelService::ensureSchema($db);

        if (empty($cfg['active']) && !$app->auth()->can('plugin.games_kniffel')) {
            return $app->renderError(404, 'Deaktiviert', 'Kniffel ist derzeit nicht aktiviert.');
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
        $canConfig = $user !== null && ($app->auth()->can('plugin.games_kniffel') || $app->auth()->hasMinRole((string)$cfg['config_min_role']));
        if ($tab === 'config' && !$canConfig) {
            return $app->renderError(403, 'Zugriff verweigert', 'Du hast keine Berechtigung, die Kniffel-Einstellungen zu ändern.');
        }
        $error = '';
        $lastFinished = null;

        if ($request->isPost()) {
            $act = $request->postString('kn_action', '');
            try {
                if ($act === 'new_game' && $canPlay && empty($cfg['closed'])) {
                    KniffelService::startOrResumeGame($db, $uid, (string)$user['username'], $cfg);
                    return Response::redirect('index.php?route=kniffel&tab=play');
                }
                if ($act === 'roll' && $canPlay && empty($cfg['closed'])) {
                    $rawHeld = $request->post('held', []);
                    $heldMask = [];
                    for ($i = 0; $i < 5; $i++) {
                        $heldMask[$i] = (is_array($rawHeld) && !empty($rawHeld[$i])) ? 1 : 0;
                    }
                    KniffelService::rollDice($db, $uid, $heldMask);
                    return Response::redirect('index.php?route=kniffel&tab=play');
                }
                if ($act === 'score' && $canPlay && empty($cfg['closed'])) {
                    $field = $request->postString('field', '');
                    $res = KniffelService::scoreField($db, $uid, $field, $cfg);
                    if ($res['finished']) {
                        Session::set('_mnc_kniffel_last_finished', (int)$res['game']['id']);
                        Session::flash('success', 'Runde abgeschlossen! Endergebnis: ' . (int)$res['game']['total_score'] . ' Punkte.');
                    } elseif ($res['bonus_kniffel_award'] > 0) {
                        Session::flash('success', 'Zusatz-Kniffel! +100 Bonuspunkte gutgeschrieben.');
                    }
                    return Response::redirect('index.php?route=kniffel&tab=play');
                }
                if ($act === 'abort' && $canPlay) {
                    KniffelService::abortActiveGame($db, $uid);
                    Session::flash('warning', 'Laufendes Spiel wurde abgebrochen.');
                    return Response::redirect('index.php?route=kniffel&tab=play');
                }
                if ($act === 'add_comment' && $user !== null && !empty($cfg['allow_comments'])) {
                    $cleanTitle = $app->captcha()->censorText($request->postString('title', ''));
                    $cleanBody = $app->captcha()->censorText((string)$request->post('body', ''));
                    KniffelService::addComment($db, $uid, (string)$user['username'], $cleanTitle, $cleanBody);
                    Session::flash('success', 'Dein Kommentar wurde gespeichert.');
                    return Response::redirect('index.php?route=kniffel&tab=comments');
                }
                if ($act === 'save_config' && $canConfig) {
                    $dpt = [];
                    for ($i = 1; $i <= 10; $i++) {
                        $dpt[$i] = max(0, min(100, $request->postInt('pl_' . $i, 11 - $i)));
                    }
                    $statusVal = $request->postString('game_status', 'open');
                    $tplVal = $request->postString('template', 'modern');
                    $cmVal = $request->postString('confirm_mode', 'buttons');
                    KniffelService::saveConfig($db, $app->config(), [
                        'closed' => ($statusVal === 'closed'),
                        'template' => in_array($tplVal, ['modern', 'classic', 'dark'], true) ? $tplVal : 'modern',
                        'confirm_mode' => in_array($cmVal, ['buttons', 'dialog'], true) ? $cmVal : 'buttons',
                        'games_per_day' => max(0, min(500, $request->postInt('games_per_day', 0))),
                        'bonus_kniffel_max' => max(0, min(2000, $request->postInt('bonus_kniffel_max', 900))),
                        'play_min_role' => $request->postString('play_min_role', 'user') ?: 'user',
                        'config_min_role' => $request->postString('config_min_role', 'admin') ?: 'admin',
                        'day_points_table' => $dpt,
                    ]);
                    Session::flash('success', 'Kniffel-Einstellungen wurden erfolgreich gespeichert.');
                    return Response::redirect('index.php?route=kniffel&tab=config');
                }
            } catch (Throwable $ex) {
                $error = $ex->getMessage();
            }
        }

        $activeGame = ($canPlay && empty($cfg['closed'])) ? KniffelService::findActiveGame($db, $uid) : null;
        $lastFinishedId = (int)Session::get('_mnc_kniffel_last_finished', 0);
        if ($lastFinishedId > 0 && $activeGame === null) {
            $lastFinished = KniffelService::findGame($db, $lastFinishedId);
            Session::forget('_mnc_kniffel_last_finished');
        }

        $viewGameId = $request->getInt('view_game', 0);
        $viewGame = $viewGameId > 0 ? KniffelService::findGame($db, $viewGameId) : null;

        $html = KniffelRenderer::renderFrontendPage(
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
            'pageTitle' => 'Kniffel – Spiele-Ecke',
            'content' => $html,
        ]));
    }

    private function handlePopup(Request $request, App $app): Response
    {
        $db = $app->db();
        $cfg = KniffelService::loadConfig($app->config());
        KniffelService::ensureSchema($db);

        if (empty($cfg['active']) && !$app->auth()->can('plugin.games_kniffel')) {
            return $app->renderError(404, 'Deaktiviert', 'Kniffel ist derzeit nicht aktiviert.');
        }

        $user = $app->auth()->user();
        $uid = $user !== null ? (int)$user['id'] : 0;
        $canPlay = $user !== null && $app->auth()->hasMinRole((string)$cfg['play_min_role']);

        $activeGame = null;
        $savedGame = null;
        $error = '';
        $savedId = $request->getInt('saved', 0);
        if ($savedId > 0 && $user !== null) {
            $cand = KniffelService::findGame($db, $savedId);
            if ($cand !== null && ((int)$cand['user_id'] === $uid || $app->auth()->can('plugin.games_kniffel'))) {
                $savedGame = $cand;
            }
        }
        if ($savedGame === null && $canPlay && empty($cfg['closed'])) {
            try {
                // Jedes Öffnen / Seite neu laden im Popup startet eine frische Runde und zählt die Tages-Spielezahl hoch.
                $activeGame = KniffelService::startFreshGame($db, $uid, (string)$user['username'], $cfg);
            } catch (Throwable $ex) {
                $error = $ex->getMessage();
            }
        }

        return Response::html(KniffelRenderer::renderPopupWindow($app, $cfg, $activeGame, $canPlay, $error, $savedGame));
    }

    private function handleApi(Request $request, App $app): Response
    {
        $cfg = KniffelService::loadConfig($app->config());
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
                    'sidebar_html' => KniffelRenderer::renderPopupSidebarInner($app),
                ]);
            }

            if ($act === 'new_game') {
                $game = KniffelService::startFreshGame($db, $uid, $uName, $cfg);
                return Response::json(self::buildApiState($app, $game, $cfg, false, null));
            }

            if ($act === 'score') {
                $field = $request->postString('field', '');
                $res = KniffelService::scoreField($db, $uid, $field, $cfg);
                return Response::json(self::buildApiState($app, $res['game'], $cfg, $res['finished'], [
                    'field' => $field,
                    'awarded' => $res['awarded'],
                    'bonus_kniffel_award' => $res['bonus_kniffel_award'],
                ]));
            }

            // Standard: roll
            $existing = KniffelService::findActiveGame($db, $uid);
            if ($existing === null) {
                KniffelService::startOrResumeGame($db, $uid, $uName, $cfg);
            }
            $rawHeld = $request->post('held', []);
            $heldMask = [];
            for ($i = 0; $i < 5; $i++) {
                $heldMask[$i] = (is_array($rawHeld) && !empty($rawHeld[$i])) ? 1 : 0;
            }
            $game = KniffelService::rollDice($db, $uid, $heldMask);
            return Response::json(self::buildApiState($app, $game, $cfg, false, null));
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
    private static function buildApiState(App $app, array $game, array $cfg, bool $finished, ?array $lastScore): array
    {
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
        $eval = $rollsUsed > 0 ? KniffelService::evaluateRoll($dice, $game, $cfg) : ['scores' => [], 'is_kniffel' => false, 'bonus_kniffel_award' => 0];

        $fieldsState = [];
        $filledCount = 0;
        foreach (KniffelService::FIELDS as $fk => $_) {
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
                . '<span class="mnc-kn-die-svg">' . KniffelRenderer::renderDieSvg($dv, $isH, 58) . '</span>'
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
            'bonus_kniffel' => (int)($game['bonus_kniffel'] ?? 0),
            'sum_bottom' => (int)($game['sum_bottom'] ?? 0),
            'total_score' => (int)($game['total_score'] ?? 0),
            'games_today' => KniffelService::countUserGamesToday($db, $uid),
            'games_per_day' => (int)($cfg['games_per_day'] ?? 0),
            'dice_html' => $diceHtml,
            'possible' => $eval['scores'],
            'is_kniffel' => $eval['is_kniffel'],
            'bonus_kniffel_award' => $eval['bonus_kniffel_award'],
            'last_score' => $lastScore,
            'summary_html' => $finished ? KniffelRenderer::renderPopupSavedView($app, $game) : '',
            'sidebar_html' => KniffelRenderer::renderPopupSidebarInner($app),
        ];
    }
}
