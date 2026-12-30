<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Shoutbox;

require_once __DIR__ . '/ShoutboxService.php';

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
use MyNextCMS\Services\Icons;
use MyNextCMS\Services\Pagination;

/**
 * 1-Klick-AddOn #6: Shoutbox / Laberecke 2.1 – 100 % Original-Umfang, 1:1 Seitenbox-Optik, 0 Core-Patches.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('shoutbox.post', 'Shoutbox-Nachrichten schreiben');
        $manager->registerPermission('shoutbox.moderate', 'Shoutbox moderieren & leeren');
        $manager->registerAdminMenuGroup('shoutbox', 'Laberecke / Shoutbox', 'message-square', 30);
        $manager->registerAdminMenu('shoutbox', 'shoutbox-admin', 'Beiträge verwalten', 'message-square', 'shoutbox.moderate', 10);
        $manager->registerAdminMenu('shoutbox', 'shoutbox-admin&tab=smilies', 'Smilies', 'palette', 'shoutbox.moderate', 20);
        $manager->registerAdminMenu('shoutbox', 'shoutbox-admin&tab=settings', 'Einstellungen', 'settings', 'shoutbox.moderate', 30);

        $manager->frontendRouter()->add('shoutbox', fn(Request $r, App $app): Response => $this->handleArchive($r, $app), ['GET', 'POST']);
        $manager->frontendRouter()->add('shoutbox-archive', fn(Request $r, App $app): Response => $this->handleArchive($r, $app), ['GET', 'POST']);
        $manager->frontendRouter()->add('shoutbox-stats', fn(Request $r, App $app): Response => $this->handleStats($r, $app), ['GET']);
        $manager->frontendRouter()->add('shoutbox-api', fn(Request $r, App $app): Response => $this->handleApi($r, $app), ['GET', 'POST']);
        $manager->frontendRouter()->add('shoutbox-post', fn(Request $r, App $app): Response => $this->handleLegacyPost($r, $app), ['POST']);
        $manager->frontendRouter()->add('shoutbox-delete', fn(Request $r, App $app): Response => $this->handleLegacyDelete($r, $app), ['POST']);

        $manager->adminRouter()->add('shoutbox-admin', fn(Request $r, AdminApp $admin): Response => $this->handleAdmin($r, $admin), ['GET', 'POST'], 'shoutbox.moderate');

        $manager->registerWidget('shoutbox_addon_box', 'Laberecke', function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '<a class="mnc-btn mnc-btn-sm" href="index.php?route=shoutbox">Zur Laberecke</a>';
            }
            return $this->renderSidebarWidget($app, $wCfg, $zone);
        }, 'left');

        $manager->events()->listen('layout.before_header', static function (string $html): string {
            return $html . self::frontendCss();
        }, 25);

        $manager->events()->listen('layout.after_footer', static function (string $html): string {
            return $html . self::frontendJs();
        }, 25);
    }

    public function install(Database $db, Config $config): void
    {
        ShoutboxService::ensureSchema($db);
        $config->save($db, 'plug_shoutbox_enabled', true, ShoutboxService::CONFIG_GROUP);
        if ($config->get(ShoutboxService::CONFIG_KEY, null) === null) {
            ShoutboxService::saveConfig($db, $config, ShoutboxService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $config->save($db, 'plug_shoutbox_enabled', false, ShoutboxService::CONFIG_GROUP);
    }

    // =========================================================================
    // 1. SIDEBAR-WIDGET (1:1 EXAKT NACH MYNEXTGAMING.DE SCREENSHOT!)
    // =========================================================================

    /** @param array<string, mixed> $wCfg */
    private function renderSidebarWidget(App $app, array $wCfg, string $zone): string
    {
        $db = $app->db();
        ShoutboxService::ensureSchema($db);
        $cfg = ShoutboxService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $smilies = ShoutboxService::getSmilies($db, true);
        $limit = max(1, min(30, (int)($cfg['limit_box'] ?? 4)));
        if (!empty($wCfg['limit']) && (int)$wCfg['limit'] >= 1) {
            $limit = max(1, min(30, (int)$wCfg['limit']));
        }
        $meta = ShoutboxService::countEntries($db);
        $entries = ShoutboxService::fetchEntries($db, $limit, 0);

        $listHtml = '';
        if ($entries === []) {
            $listHtml = '<div class="mnc-lb-empty">Noch keine Einträge vorhanden.</div>';
        } else {
            foreach ($entries as $row) {
                $listHtml .= ShoutboxService::renderEntryHtml($app, $row, $cfg, $smilies, 'box', $zone);
            }
        }

        $canPost = ShoutboxService::canPost($app, $cfg);
        $isLocked = ShoutboxService::isUserLocked($app, $cfg);
        $textLimit = max(50, min(2000, (int)($cfg['max_text_len'] ?? 400)));
        $refreshSec = max(0, min(300, (int)($cfg['refresh_seconds'] ?? 15)));
        $klapp = (int)($cfg['collapsible_head'] ?? 1) === 1 ? 1 : 0;

        $boxStyles = [];
        $boxW = trim((string)($cfg['box_width'] ?? '100%'));
        if ($boxW !== '' && preg_match('/^\d{2,3}(%|px)$/', $boxW)) {
            $boxStyles[] = 'width:' . $boxW . ';max-width:100%';
        }
        if (!empty($cfg['color_box_bg'])) {
            $boxStyles[] = 'background-color:#' . $cfg['color_box_bg'];
        }
        $boxStyleAttr = $boxStyles !== [] ? ' style="' . implode(';', $boxStyles) . ';"' : '';

        $listStyles = [];
        $entW = (int)($cfg['entries_width_px'] ?? 0);
        if ($entW >= 80 && $entW <= 400) {
            $listStyles[] = 'max-width:' . $entW . 'px;margin-left:auto;margin-right:auto';
        }
        $scrollOn = (int)($cfg['auto_scroll'] ?? 0) === 1 ? 1 : 0;
        $scrollDir = (int)($cfg['scroll_dir_up'] ?? 0) === 1 ? 'up' : 'down';
        $scrollSpeed = max(1, min(99, (int)($cfg['scroll_speed'] ?? 4)));
        $scrollH = max(80, min(600, (int)($cfg['scroll_height_px'] ?? 200)));
        if ($scrollOn === 1) {
            $listStyles[] = 'height:' . $scrollH . 'px;overflow:hidden;position:relative';
        }
        $listStyleAttr = $listStyles !== [] ? ' style="' . implode(';', $listStyles) . ';"' : '';
        $listClass = $scrollOn === 1 ? 'mnc-lb-list mnc-lb-list-scroll' : 'mnc-lb-list';

        $topHtml = '';
        if ((int)($cfg['enabled'] ?? 1) !== 1) {
            $topHtml = '<div class="mnc-lb-notice">Die Laberecke ist derzeit geschlossen.</div>';
        } elseif ($isLocked) {
            $topHtml = '<div class="mnc-lb-notice">Ihr Benutzerkonto ist für die Laberecke gesperrt.</div>';
        } elseif ($canPost) {
            $user = $app->auth()->user();
            $uid = $user !== null ? (int)$user['id'] : 0;
            $useMembers = (int)($cfg['recognize_users'] ?? 1) === 1;
            $inpBg = !empty($cfg['color_input_bg']) ? ' style="background-color:#' . $cfg['color_input_bg'] . ';"' : '';
            $inpMaxW = (int)($cfg['input_width_px'] ?? 0);
            $inpWAttr = ($inpMaxW >= 80 && $inpMaxW <= 300) ? ' style="max-width:' . $inpMaxW . 'px;"' : '';

            $defaultHp = '';
            $defaultMail = '';
            if ($uid > 0 && $useMembers && is_array($user)) {
                $defaultHp = trim((string)($user['homepage'] ?? ''));
                $nameField = '<input type="text" name="laber_name" class="mnc-lb-field mnc-lb-field-ro" value="' . $e((string)$user['username']) . '" readonly' . $inpWAttr . '>';
            } else {
                $nameField = '<input type="text" name="laber_name" class="mnc-lb-field" maxlength="' . (int)($cfg['max_name_len'] ?? 24) . '" placeholder="Name *" required' . $inpWAttr . '>';
            }

            $msgField = (int)($cfg['single_line_input'] ?? 0) === 1
                ? '<input type="text" name="laber_text" class="mnc-lb-field mnc-lb-input" maxlength="' . $textLimit . '" placeholder="Nachricht *" required' . $inpWAttr . '>'
                : '<textarea name="laber_text" class="mnc-lb-field mnc-lb-input" rows="2" maxlength="' . $textLimit . '" placeholder="Nachricht *" required' . $inpWAttr . '></textarea>';

            $optFields = '';
            if ((int)($cfg['allow_homepage'] ?? 1) === 1) {
                $optFields .= '<input type="text" name="laber_homepage" class="mnc-lb-field" value="' . $e($defaultHp) . '" maxlength="160" placeholder="Homepage (optional)"' . $inpWAttr . '>';
            }
            if ((int)($cfg['allow_email'] ?? 1) === 1) {
                $optFields .= '<input type="email" name="laber_email" class="mnc-lb-field" value="' . $e($defaultMail) . '" maxlength="120" placeholder="E-Mail (optional)"' . $inpWAttr . '>';
            }

            $spamHtml = $this->renderGuestSpamHtml($app, $cfg, $uid);
            $bbHtml = $this->renderBbToolbarHtml($cfg);
            $smPicker = ShoutboxService::renderSmiliePicker($smilies, $cfg, true);
            $smHtml = '';
            if ($smPicker !== '') {
                $smW = (int)($cfg['smilie_box_width'] ?? 0);
                $smSt = ($smW >= 80 && $smW <= 300) ? ' style="max-width:' . $smW . 'px;margin-left:auto;margin-right:auto;"' : '';
                $smHtml = '<div class="mnc-lb-sm-box"' . $smSt . '>' . $smPicker . '</div>';
            }

            $klappBtn = '';
            $wrapSt = '';
            if ($klapp === 1) {
                $klappBtn = '<div class="mnc-lb-klapp-head"><a href="#mnc-lb-form" role="button" class="mnc-lb-klapp-btn" aria-expanded="false"><strong>Eintragen</strong></a></div>';
                $wrapSt = ' style="display:none;"';
            }

            $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
            $topHtml = $klappBtn
                . '<div class="mnc-lb-form-wrap"' . $wrapSt . '>'
                . '<form method="post" action="index.php?route=shoutbox-post" class="mnc-lb-form"' . $inpBg . '>'
                . $csrf
                . '<input type="hidden" name="return_to" value="home">'
                . '<input type="text" name="laber_website" value="" tabindex="-1" autocomplete="off" style="display:none !important;" aria-hidden="true">'
                . $nameField . $msgField . $optFields . $spamHtml
                . '<div class="mnc-lb-action-row"><span class="mnc-lb-counter" title="Verbleibende Zeichen">' . $textLimit . ' Zeichen</span><button type="submit" class="mnc-lb-send-btn">Eintragen</button></div>'
                . $bbHtml . $smHtml
                . '</form></div>';
        } else {
            $topHtml = '<div class="mnc-lb-klapp-head"><a href="index.php?route=login" class="mnc-lb-login-link">Zum Schreiben anmelden</a></div>';
        }

        // Schlichte Fußzeile exakt wie im Original: archiv  admin  stats
        $footLinks = [];
        if (ShoutboxService::canViewArchive($app, $cfg)) {
            $footLinks[] = '<a href="index.php?route=shoutbox" title="Archiv (' . $meta['total'] . ' Einträge)">archiv</a>';
        }
        if ($app->auth()->can('shoutbox.moderate') || $app->auth()->can('acp.access')) {
            $footLinks[] = '<a href="admin/index.php?route=shoutbox-admin" title="Laberecke im ACP verwalten">admin</a>';
        }
        if (ShoutboxService::canViewStats($app, $cfg)) {
            $footLinks[] = '<a href="index.php?route=shoutbox-stats" title="Laberecke-Statistik">stats</a>';
        }
        $footHtml = implode(' &nbsp; ', $footLinks);

        return '<div class="mnc-lb-box" data-api-url="index.php?route=shoutbox-api" data-csrf="' . $e(Security::csrfToken()) . '" data-csrf-field="' . $e(Security::CSRF_FIELD) . '"'
            . ' data-mode="box" data-zone="' . $e($zone) . '" data-klapp="' . $klapp . '" data-refresh="' . $refreshSec . '"'
            . ' data-scroll="' . $scrollOn . '" data-scroll-dir="' . $scrollDir . '" data-scroll-speed="' . $scrollSpeed . '"'
            . ' data-max-len="' . $textLimit . '" data-last-id="' . $meta['last_id'] . '" data-total="' . $meta['total'] . '"' . $boxStyleAttr . '>'
            . $topHtml
            . '<div class="mnc-lb-status" style="display:none;"></div>'
            . '<div class="' . $listClass . '"' . $listStyleAttr . '>' . $listHtml . '</div>'
            . ($footHtml !== '' ? '<div class="mnc-lb-footer">' . $footHtml . '</div>' : '')
            . '</div>';
    }

    /** @param array<string, mixed> $cfg */
    private function renderGuestSpamHtml(App $app, array $cfg, int $uid): string
    {
        if ($uid > 0) {
            return '';
        }
        $e = static fn(mixed $v): string => Security::escape($v);
        $out = '';
        if ((int)($cfg['guest_spam_check'] ?? 1) === 1) {
            $out .= '<label class="mnc-lb-spam-chk"><input type="checkbox" name="laber_spam_check" value="1" required> Kein Spam-Bot *</label>'
                . '<span style="display:none !important;" aria-hidden="true"><input type="checkbox" name="laber_spam_bot" value="1" tabindex="-1"></span>';
        }
        if ((int)($cfg['guest_spam_math'] ?? 1) === 1) {
            $math = ShoutboxService::guestMathChallenge(false);
            $bg = !empty($cfg['math_bg_hex']) ? ' style="background-color:#' . $cfg['math_bg_hex'] . ';color:#fff;padding:1px 5px;border-radius:3px;"' : '';
            $out .= '<div class="mnc-lb-math-row"><span' . $bg . '><strong class="mnc-lb-math-q">' . $e($math['question']) . '</strong></span>'
                . '<input type="text" name="laber_math" class="mnc-lb-math-in" size="4" maxlength="4" inputmode="numeric" required></div>';
        }
        if ((int)($cfg['guest_spam_captcha'] ?? 0) === 1 && $app->captcha()->isEnabled()) {
            $out .= '<div class="mnc-lb-captcha-wrap">' . $app->captcha()->renderWidget() . '</div>';
        }
        return $out;
    }

    /** @param array<string, mixed> $cfg */
    private function renderBbToolbarHtml(array $cfg): string
    {
        if ((int)($cfg['show_bbcode_bar'] ?? 1) !== 1) {
            return '';
        }
        $btns = '';
        if ((int)($cfg['parse_bbcode'] ?? 1) === 1) {
            $btns .= '<button type="button" class="mnc-lb-bb-btn" data-bb="b" title="Fett"><strong>B</strong></button>'
                . '<button type="button" class="mnc-lb-bb-btn" data-bb="i" title="Kursiv"><em>I</em></button>'
                . '<button type="button" class="mnc-lb-bb-btn" data-bb="u" title="Unterstrichen"><span style="text-decoration:underline;">U</span></button>';
        }
        if ((int)($cfg['parse_urls'] ?? 1) === 1) {
            $btns .= '<button type="button" class="mnc-lb-bb-btn" data-bb="url" title="Link einfügen">URL</button>';
        }
        if ((int)($cfg['allow_images'] ?? 1) === 1) {
            $btns .= '<button type="button" class="mnc-lb-bb-btn" data-bb="img" title="Bild einfügen">IMG</button>';
        }

        $colors = '';
        if ((int)($cfg['parse_bbcode'] ?? 1) === 1) {
            $palette = [
                '#E53935' => 'Rot',
                '#1E88E5' => 'Blau',
                '#43A047' => 'Grün',
                '#FDD835' => 'Gelb',
                '#FB8C00' => 'Orange',
                '#8E24AA' => 'Violett',
            ];
            $colors = '<div class="mnc-lb-colors">';
            foreach ($palette as $hex => $lbl) {
                $colors .= '<button type="button" class="mnc-lb-col-btn" data-color="' . $hex . '" title="Farbe: ' . $lbl . '" style="background-color:' . $hex . ';"></button>';
            }
            $colors .= '</div>';
        }

        return ($btns !== '' ? '<div class="mnc-lb-bbbar">' . $btns . '</div>' : '') . $colors;
    }

    // =========================================================================
    // 2. JSON / AJAX API (?route=shoutbox-api)
    // =========================================================================

    private function handleApi(Request $request, App $app): Response
    {
        $db = $app->db();
        ShoutboxService::ensureSchema($db);
        $cfg = ShoutboxService::getConfig($app->config());

        $action = strtolower(trim($request->getString('action', $request->postString('action', 'list'))));
        $mode = strtolower(trim($request->getString('mode', $request->postString('mode', 'box')))) === 'archiv' ? 'archiv' : 'box';
        $zone = $request->getString('zone', $request->postString('zone', 'left'));
        if (!in_array($zone, ['left', 'right', 'body'], true)) {
            $zone = 'left';
        }
        $limit = $mode === 'archiv'
            ? max(5, min(60, (int)($cfg['limit_archive'] ?? 25)))
            : max(1, min(30, (int)($cfg['limit_box'] ?? 4)));

        if ($action === 'list') {
            $afterId = $request->getInt('after_id', 0);
            $knownTotal = $request->getInt('known_total', -1);
            $meta = ShoutboxService::countEntries($db);

            if ($afterId > 0 && $meta['last_id'] === $afterId && $knownTotal === $meta['total']) {
                return Response::json([
                    'ok'      => true,
                    'changed' => false,
                    'last_id' => $meta['last_id'],
                    'total'   => $meta['total'],
                ]);
            }

            $smilies = ShoutboxService::getSmilies($db, true);
            $entries = ShoutboxService::fetchEntries($db, $limit, 0);
            $html = $entries === []
                ? '<div class="mnc-lb-empty">Noch keine Einträge vorhanden.</div>'
                : implode('', array_map(
                    static fn(array $r): string => ShoutboxService::renderEntryHtml($app, $r, $cfg, $smilies, $mode, $zone),
                    $entries
                ));

            return Response::json([
                'ok'           => true,
                'changed'      => true,
                'last_id'      => $meta['last_id'],
                'total'        => $meta['total'],
                'entries_html' => $html,
            ]);
        }

        if (!$request->isPost()) {
            return Response::json(['ok' => false, 'error' => 'Ungültige Anfrage-Methode.'], 405);
        }

        if ($action === 'post') {
            $res = ShoutboxService::createEntry($app, $cfg, [
                'name'        => $request->postString('laber_name'),
                'text'        => $request->postString('laber_text', $request->postString('body')),
                'homepage'    => $request->postString('laber_homepage'),
                'email'       => $request->postString('laber_email'),
                'math_answer' => $request->postString('laber_math'),
                'spam_check'  => $request->postInt('laber_spam_check', 0),
                'spam_bot'    => $request->postInt('laber_spam_bot', 0),
                'hp_trap'     => $request->postString('laber_website'),
            ], $request);

            $mathQ = ($app->auth()->id() <= 0 && (int)($cfg['guest_spam_math'] ?? 1) === 1)
                ? ShoutboxService::guestMathChallenge(false)['question']
                : '';

            if (!$res['ok']) {
                return Response::json([
                    'ok'            => false,
                    'error'         => $res['error'],
                    'math_question' => $mathQ,
                ], 400);
            }

            $smilies = ShoutboxService::getSmilies($db, true);
            $entries = ShoutboxService::fetchEntries($db, $limit, 0);
            $meta = ShoutboxService::countEntries($db);
            $html = implode('', array_map(
                static fn(array $r): string => ShoutboxService::renderEntryHtml($app, $r, $cfg, $smilies, $mode, $zone),
                $entries
            ));

            return Response::json([
                'ok'            => true,
                'id'            => $res['id'],
                'pending'       => $res['pending'],
                'last_id'       => $meta['last_id'],
                'total'         => $meta['total'],
                'entries_html'  => $html,
                'math_question' => $mathQ,
            ]);
        }

        if ($action === 'delete') {
            if (!ShoutboxService::canModerate($app, $cfg)) {
                return Response::json(['ok' => false, 'error' => 'Keine Berechtigung zum Löschen.'], 403);
            }
            $delId = $request->postInt('id', 0);
            if ($delId <= 0) {
                return Response::json(['ok' => false, 'error' => 'Ungültige Beitrags-ID.'], 400);
            }
            $db->delete(ShoutboxService::TABLE_ENTRIES, ['id' => $delId]);

            $smilies = ShoutboxService::getSmilies($db, true);
            $entries = ShoutboxService::fetchEntries($db, $limit, 0);
            $meta = ShoutboxService::countEntries($db);
            $html = $entries === []
                ? '<div class="mnc-lb-empty">Noch keine Einträge vorhanden.</div>'
                : implode('', array_map(
                    static fn(array $r): string => ShoutboxService::renderEntryHtml($app, $r, $cfg, $smilies, $mode, $zone),
                    $entries
                ));

            return Response::json([
                'ok'           => true,
                'deleted_id'   => $delId,
                'last_id'      => $meta['last_id'],
                'total'        => $meta['total'],
                'entries_html' => $html,
            ]);
        }

        return Response::json(['ok' => false, 'error' => 'Unbekannte Aktion.'], 400);
    }

    // =========================================================================
    // 3. KLASSISCHE POST-ROUTEN (Fallback ohne JS & 100 % Test-Kompatibilität)
    // =========================================================================

    private function handleLegacyPost(Request $request, App $app): Response
    {
        $cfg = ShoutboxService::getConfig($app->config());
        $returnTo = $request->postString('return_to', 'shoutbox');
        $target = in_array($returnTo, ['home', 'shoutbox'], true) ? $returnTo : 'shoutbox';

        $res = ShoutboxService::createEntry($app, $cfg, [
            'name'        => $request->postString('laber_name'),
            'text'        => $request->postString('laber_text', $request->postString('body')),
            'homepage'    => $request->postString('laber_homepage'),
            'email'       => $request->postString('laber_email'),
            'math_answer' => $request->postString('laber_math'),
            'spam_check'  => $request->postInt('laber_spam_check', 0),
            'spam_bot'    => $request->postInt('laber_spam_bot', 0),
            'hp_trap'     => $request->postString('laber_website'),
        ], $request);

        if ($res['ok']) {
            Session::flash('success', $res['pending'] ? 'Beitrag gespeichert – wartet auf Freischaltung.' : 'Beitrag wurde eingetragen.');
        } else {
            Session::flash('danger', $res['error']);
        }
        return Response::redirect('index.php?route=' . $target);
    }

    private function handleLegacyDelete(Request $request, App $app): Response
    {
        $cfg = ShoutboxService::getConfig($app->config());
        if (!ShoutboxService::canModerate($app, $cfg)) {
            return $app->renderError(403, 'Zugriff verweigert', 'Fehlende Moderationsrechte für die Laberecke.');
        }
        $id = $request->postInt('id', 0);
        if ($id > 0) {
            ShoutboxService::ensureSchema($app->db());
            $app->db()->delete(ShoutboxService::TABLE_ENTRIES, ['id' => $id]);
            Session::flash('success', 'Beitrag #' . $id . ' wurde gelöscht.');
        }
        return Response::redirect('index.php?route=shoutbox');
    }

    // =========================================================================
    // 4. FRONTEND-ARCHIV (?route=shoutbox)
    // =========================================================================

    private function handleArchive(Request $request, App $app): Response
    {
        $db = $app->db();
        ShoutboxService::ensureSchema($db);
        $cfg = ShoutboxService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        if (!ShoutboxService::canViewArchive($app, $cfg)) {
            return $app->renderError(403, 'Zugriff verweigert', 'Sie haben keine Berechtigung, das Laberecke-Archiv einzusehen.');
        }

        $editId = max(0, $request->getInt('edit', $request->postInt('edit_id', 0)));

        if ($request->isPost()) {
            if ($request->postString('lb_action') === 'save_edit') {
                $targetId = $request->postInt('edit_id', 0);
                $newText = trim($request->postString('edit_text'));
                $entry = $db->fetchOne('SELECT * FROM ' . $db->table(ShoutboxService::TABLE_ENTRIES) . ' WHERE id = ? LIMIT 1', [$targetId]);
                if ($entry === null) {
                    Session::flash('danger', 'Beitrag wurde nicht gefunden.');
                } elseif (!ShoutboxService::canEditEntry($app, $cfg, $entry)) {
                    Session::flash('danger', 'Sie dürfen diesen Beitrag nicht (mehr) bearbeiten.');
                } elseif ($newText === '') {
                    Session::flash('danger', 'Der Nachrichtentext darf nicht leer sein.');
                } else {
                    $filtered = ShoutboxService::filterWords($newText, $cfg, $app);
                    if ($filtered['blocked']) {
                        Session::flash('danger', 'Der Text enthält ein nicht erlaubtes Wort.');
                    } else {
                        $db->update(ShoutboxService::TABLE_ENTRIES, [
                            'body'         => $filtered['text'],
                            'edit_count'   => (int)$entry['edit_count'] + 1,
                            'edit_user_id' => $app->auth()->id(),
                        ], ['id' => $targetId]);
                        Session::flash('success', 'Beitrag #' . $targetId . ' wurde aktualisiert.');
                        return Response::redirect('index.php?route=shoutbox');
                    }
                }
            } elseif ($request->postString('lb_action') === 'post') {
                $res = ShoutboxService::createEntry($app, $cfg, [
                    'name'        => $request->postString('laber_name'),
                    'text'        => $request->postString('laber_text'),
                    'homepage'    => $request->postString('laber_homepage'),
                    'email'       => $request->postString('laber_email'),
                    'math_answer' => $request->postString('laber_math'),
                    'spam_check'  => $request->postInt('laber_spam_check', 0),
                    'spam_bot'    => $request->postInt('laber_spam_bot', 0),
                    'hp_trap'     => $request->postString('laber_website'),
                ], $request);
                if ($res['ok']) {
                    Session::flash('success', $res['pending'] ? 'Beitrag gespeichert – wartet auf Freischaltung.' : 'Beitrag wurde gespeichert.');
                } else {
                    Session::flash('danger', $res['error']);
                }
                return Response::redirect('index.php?route=shoutbox');
            }
        } else {
            // Archiv-Aufrufzähler erhöhen
            $curCnt = (int)$app->config()->get('plug_shoutbox_count_archiv', 0);
            $app->config()->save($db, 'plug_shoutbox_count_archiv', $curCnt + 1, ShoutboxService::CONFIG_GROUP);
        }

        $smilies = ShoutboxService::getSmilies($db, true);
        $searchQ = trim($request->getString('q'));
        $perPage = max(5, min(60, (int)($cfg['limit_archive'] ?? 25)));
        $page = max(1, $request->getInt('page', 1));
        $meta = ShoutboxService::countEntries($db, $searchQ);
        $total = $meta['total'];
        $pagination = new Pagination($total, $perPage, $page);
        $offset = $pagination->offset;
        $entries = ShoutboxService::fetchEntries($db, $perPage, $offset, $searchQ);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $tabs = '<div class="mnc-lb-page-tabs">'
            . '<a href="index.php?route=shoutbox" class="mnc-lb-tab is-active">Archiv</a>'
            . (ShoutboxService::canViewStats($app, $cfg) ? '<a href="index.php?route=shoutbox-stats" class="mnc-lb-tab">Statistik</a>' : '')
            . (($app->auth()->can('shoutbox.moderate') || $app->auth()->can('acp.access')) ? '<a href="admin/index.php?route=shoutbox-admin" class="mnc-lb-tab">ACP</a>' : '')
            . '</div>';

        $html = '<div class="mnc-card mnc-lb-page">'
            . '<div class="mnc-lb-page-hero">'
            . '<div><h1 style="margin:0;font-size:1.15rem;color:#fff;">' . Icons::svg('message-square', 17) . ' Laberecke / Shoutbox &ndash; Archiv (' . $total . ' Einträge)</h1></div>'
            . $tabs
            . '</div><div class="mnc-card-body" style="padding:14px;">';

        // Bearbeiten-Formular
        if ($editId > 0) {
            $editRow = $db->fetchOne('SELECT * FROM ' . $db->table(ShoutboxService::TABLE_ENTRIES) . ' WHERE id = ? LIMIT 1', [$editId]);
            if ($editRow !== null && ShoutboxService::canEditEntry($app, $cfg, $editRow)) {
                $html .= '<form method="post" action="index.php?route=shoutbox" class="mnc-lb-edit-box">'
                    . $csrf . '<input type="hidden" name="lb_action" value="save_edit"><input type="hidden" name="edit_id" value="' . $editId . '">'
                    . '<div style="font-weight:700;margin-bottom:6px;">Beitrag #' . $editId . ' bearbeiten</div>'
                    . '<textarea name="edit_text" rows="3" maxlength="' . (int)($cfg['max_text_len'] ?? 400) . '" required style="width:100%;padding:7px;border:1px solid var(--mnc-border);border-radius:4px;">' . $e((string)$editRow['body']) . '</textarea>'
                    . '<div style="margin-top:8px;display:flex;gap:8px;">'
                    . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Änderungen speichern</button>'
                    . '<a href="index.php?route=shoutbox" class="mnc-btn mnc-btn-sm">Abbrechen</a>'
                    . '</div></form>';
            }
        }

        // Suche
        $html .= '<form method="get" action="index.php" class="mnc-lb-searchbar">'
            . '<input type="hidden" name="route" value="shoutbox">'
            . '<input type="text" name="q" value="' . $e($searchQ) . '" placeholder="Beiträge oder Benutzer durchsuchen…" style="flex:1;padding:6px 10px;border:1px solid var(--mnc-border);border-radius:4px;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Suchen</button>'
            . ($searchQ !== '' ? '<a href="index.php?route=shoutbox" class="mnc-btn mnc-btn-sm">Zurücksetzen</a>' : '')
            . '</form>';

        // Schnell-Composer auf Seite 1 ohne Suche
        if (ShoutboxService::canPost($app, $cfg) && $searchQ === '' && $pagination->currentPage === 1) {
            $textLimit = max(50, min(2000, (int)($cfg['max_text_len'] ?? 400)));
            $uid = $app->auth()->id();
            $guestExtra = '';
            if ($uid <= 0 || (int)($cfg['recognize_users'] ?? 1) !== 1) {
                $guestExtra .= '<input type="text" name="laber_name" class="mnc-lb-field" maxlength="' . (int)($cfg['max_name_len'] ?? 24) . '" placeholder="Dein Name *" required style="max-width:220px;display:inline-block;margin-right:8px;">';
            }
            $guestExtra .= $this->renderGuestSpamHtml($app, $cfg, $uid);
            $smAll = ShoutboxService::renderSmiliePicker($smilies, $cfg, false);

            $html .= '<div class="mnc-lb-box mnc-lb-arch-composer" data-api-url="index.php?route=shoutbox-api" data-csrf="' . $e(Security::csrfToken()) . '" data-csrf-field="' . $e(Security::CSRF_FIELD) . '" data-mode="archiv" data-zone="body" data-klapp="0" data-refresh="0" data-max-len="' . $textLimit . '" data-last-id="' . $meta['last_id'] . '" data-total="' . $total . '">'
                . '<div class="mnc-lb-status" style="display:none;"></div>'
                . '<form method="post" action="index.php?route=shoutbox" class="mnc-lb-form">'
                . $csrf . '<input type="hidden" name="lb_action" value="post">'
                . '<input type="text" name="laber_website" value="" tabindex="-1" autocomplete="off" style="display:none !important;" aria-hidden="true">'
                . $guestExtra
                . '<textarea name="laber_text" class="mnc-lb-field mnc-lb-input" rows="2" maxlength="' . $textLimit . '" placeholder="Neuen Laberecke-Beitrag schreiben…" required></textarea>'
                . '<div class="mnc-lb-arch-bar">'
                . '<div class="mnc-lb-arch-tools">' . $this->renderBbToolbarHtml($cfg)
                . ($smAll !== '' ? '<button type="button" class="mnc-lb-sm-toggle">Smilies (' . count($smilies) . ')</button>' : '')
                . '</div>'
                . '<div style="display:flex;align-items:center;gap:8px;"><span class="mnc-lb-counter">' . $textLimit . '</span><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm mnc-lb-send-btn">Beitrag senden</button></div>'
                . '</div>'
                . ($smAll !== '' ? '<div class="mnc-lb-sm-drawer" style="display:none;">' . $smAll . '</div>' : '')
                . '</form>'
                . '<div class="mnc-lb-list" style="margin-top:12px;">';
            if ($entries === []) {
                $html .= '<div class="mnc-lb-empty">Noch keine Einträge vorhanden.</div>';
            } else {
                foreach ($entries as $row) {
                    $html .= ShoutboxService::renderEntryHtml($app, $row, $cfg, $smilies, 'archiv', 'body');
                }
            }
            $html .= '</div></div>';
        } else {
            $html .= '<div class="mnc-lb-box" data-api-url="index.php?route=shoutbox-api" data-csrf="' . $e(Security::csrfToken()) . '" data-csrf-field="' . $e(Security::CSRF_FIELD) . '" data-mode="archiv" data-zone="body" data-klapp="0" data-refresh="0"><div class="mnc-lb-list">';
            if ($entries === []) {
                $html .= '<div class="mnc-lb-empty">Keine passenden Einträge gefunden.</div>';
            } else {
                foreach ($entries as $row) {
                    $html .= ShoutboxService::renderEntryHtml($app, $row, $cfg, $smilies, 'archiv', 'body');
                }
            }
            $html .= '</div></div>';
        }

        $baseUrl = 'index.php?route=shoutbox' . ($searchQ !== '' ? '&q=' . rawurlencode($searchQ) : '');
        $html .= '<div style="margin-top:12px;">' . $pagination->render($baseUrl) . '</div>';
        $html .= '</div></div>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Laberecke – Archiv', 'content' => $html]));
    }

    // =========================================================================
    // 5. STATISTIK-SEITE (?route=shoutbox-stats)
    // =========================================================================

    private function handleStats(Request $request, App $app): Response
    {
        $db = $app->db();
        ShoutboxService::ensureSchema($db);
        $cfg = ShoutboxService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        if (!ShoutboxService::canViewStats($app, $cfg)) {
            return $app->renderError(403, 'Zugriff verweigert', 'Sie haben keine Berechtigung, die Laberecke-Statistik einzusehen.');
        }

        $curStats = (int)$app->config()->get('plug_shoutbox_count_stats', 0);
        $app->config()->save($db, 'plug_shoutbox_count_stats', $curStats + 1, ShoutboxService::CONFIG_GROUP);

        $st = ShoutboxService::collectStats($db, $app->config());
        $total = (int)$st['total'];
        $memPct = $total > 0 ? round(((int)$st['members'] / $total) * 100, 1) : 0.0;
        $gstPct = $total > 0 ? round(((int)$st['guests'] / $total) * 100, 1) : 0.0;
        $dir = (string)$cfg['smilie_dir'];

        $tabs = '<div class="mnc-lb-page-tabs">'
            . (ShoutboxService::canViewArchive($app, $cfg) ? '<a href="index.php?route=shoutbox" class="mnc-lb-tab">Archiv</a>' : '')
            . '<a href="index.php?route=shoutbox-stats" class="mnc-lb-tab is-active">Statistik</a>'
            . (($app->auth()->can('shoutbox.moderate') || $app->auth()->can('acp.access')) ? '<a href="admin/index.php?route=shoutbox-admin" class="mnc-lb-tab">ACP</a>' : '')
            . '</div>';

        $chatterRows = '';
        $rank = 1;
        foreach ($st['top_chatters'] as $c) {
            $aid = (int)$c['author_id'];
            $cnt = (int)$c['cnt'];
            $pct = $total > 0 ? round(($cnt / $total) * 100, 1) : 0.0;
            $who = $aid > 0
                ? $app->statusColors()->renderUsername((string)$c['display_name'], (string)$c['role_slug'], 'body', 'index.php?route=profile&id=' . $aid, !empty($c['is_main_admin']))
                : '<strong>' . $e((string)$c['display_name']) . '</strong> <span class="mnc-muted" style="font-size:11px;">(Gast)</span>';
            $chatterRows .= '<tr>'
                . '<td style="text-align:center;font-weight:700;">' . $rank . '.</td>'
                . '<td>' . $who . '</td>'
                . '<td style="text-align:right;font-weight:700;">' . $cnt . '</td>'
                . '<td style="width:34%;"><div class="mnc-lb-bar"><span style="width:' . min(100, max(3, (int)round($pct))) . '%;"></span></div> <span class="mnc-muted" style="font-size:11.5px;">' . number_format($pct, 1, ',', '.') . ' %</span></td>'
                . '</tr>';
            $rank++;
        }
        if ($chatterRows === '') {
            $chatterRows = '<tr><td colspan="4" style="text-align:center;" class="mnc-muted">Noch keine Einträge vorhanden.</td></tr>';
        }

        $smRows = '';
        $maxSm = !empty($st['top_smilies']) ? max(1, (int)$st['top_smilies'][0]['uses']) : 1;
        foreach ($st['top_smilies'] as $sm) {
            $fn = (string)($sm['file_name'] ?? '');
            $img = ShoutboxService::isSafeSmilieFile($fn) ? '<img src="' . $e($dir . $fn) . '" alt="' . $e((string)$sm['alt_text']) . '" style="max-height:22px;">' : '&ndash;';
            $uses = (int)$sm['uses'];
            $wPct = min(100, max(5, (int)round(($uses / $maxSm) * 100)));
            $smRows .= '<tr>'
                . '<td style="text-align:center;">' . $img . '</td>'
                . '<td><code>' . $e((string)$sm['code']) . '</code></td>'
                . '<td>' . $e((string)$sm['alt_text']) . '</td>'
                . '<td style="text-align:right;font-weight:700;">' . $uses . '</td>'
                . '<td style="width:28%;"><div class="mnc-lb-bar"><span style="width:' . $wPct . '%;"></span></div></td>'
                . '</tr>';
        }
        if ($smRows === '') {
            $smRows = '<tr><td colspan="5" style="text-align:center;" class="mnc-muted">Noch keine Smilie-Auswertung vorhanden.</td></tr>';
        }

        $firstStr = (int)$st['first_ts'] > 0 ? date('d.m.Y', (int)$st['first_ts']) : '–';
        $html = '<div class="mnc-card mnc-lb-page">'
            . '<div class="mnc-lb-page-hero">'
            . '<div><h1 style="margin:0;font-size:1.15rem;color:#fff;">' . Icons::svg('bar-chart', 17) . ' Laberecke &ndash; Statistik</h1></div>'
            . $tabs
            . '</div><div class="mnc-card-body" style="padding:14px;">'
            . '<div class="mnc-lb-kpi-grid">'
            . '<div class="mnc-lb-kpi"><div class="mnc-lb-kpi-v">' . $total . '</div><div class="mnc-lb-kpi-l">Einträge gesamt</div></div>'
            . '<div class="mnc-lb-kpi"><div class="mnc-lb-kpi-v">' . number_format($memPct, 1, ',', '.') . ' %</div><div class="mnc-lb-kpi-l">Mitglieder (' . (int)$st['members'] . ') / Gäste (' . (int)$st['guests'] . ', ' . number_format($gstPct, 1, ',', '.') . ' %)</div></div>'
            . '<div class="mnc-lb-kpi"><div class="mnc-lb-kpi-v">' . number_format((float)$st['per_day'], 2, ',', '.') . '</div><div class="mnc-lb-kpi-l">Ø Beiträge / Tag (seit ' . $e($firstStr) . ')</div></div>'
            . '<div class="mnc-lb-kpi"><div class="mnc-lb-kpi-v">' . number_format((int)$st['count_archiv'], 0, ',', '.') . ' / ' . number_format((int)$st['count_stats'], 0, ',', '.') . '</div><div class="mnc-lb-kpi-l">Archiv- / Statistik-Aufrufe</div></div>'
            . '</div>'
            . '<h2 style="font-size:1rem;margin:14px 0 8px;">Top-15 Chatter</h2>'
            . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="width:45px;text-align:center;">#</th><th>Benutzer</th><th style="text-align:right;">Einträge</th><th>Anteil</th></tr></thead><tbody>' . $chatterRows . '</tbody></table></div>'
            . '<h2 style="font-size:1rem;margin:16px 0 8px;">Beliebteste 12 Smilies</h2>'
            . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="width:55px;text-align:center;">Bild</th><th>Code</th><th>Bezeichnung</th><th style="text-align:right;">Verwendet</th><th>Balken</th></tr></thead><tbody>' . $smRows . '</tbody></table></div>'
            . '</div></div>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Laberecke – Statistik', 'content' => $html]));
    }

    // =========================================================================
    // 6. 3-TAB ACP (Beiträge | Smilies | Einstellungen – alle 7 Blöcke)
    // =========================================================================

    private function handleAdmin(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        ShoutboxService::ensureSchema($db);
        $cfg = ShoutboxService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $tab = strtolower(trim($request->getString('tab', $request->postString('tab', 'entries'))));
        if (!in_array($tab, ['entries', 'smilies', 'settings'], true)) {
            $tab = 'entries';
        }
        $view = strtolower(trim($request->getString('view', $request->postString('view', 'active'))));
        if (!in_array($view, ['active', 'pending', 'spam'], true)) {
            $view = 'active';
        }

        // POST-Aktionen im ACP
        if ($request->isPost()) {
            $act = $request->postString('acp_action');

            // TAB 1: Beiträge
            if ($act === 'save_entry') {
                $eid = $request->postInt('entry_id', 0);
                $txt = trim($request->postString('entry_text'));
                $locked = $request->postInt('entry_locked', 0) === 1 ? 1 : 0;
                if ($eid > 0 && $txt !== '') {
                    $db->update(ShoutboxService::TABLE_ENTRIES, [
                        'body'         => $txt,
                        'is_locked'    => $locked,
                        'edit_count'   => (int)$db->fetchValue('SELECT edit_count FROM ' . $db->table(ShoutboxService::TABLE_ENTRIES) . ' WHERE id = ?', [$eid]) + 1,
                        'edit_user_id' => $app->auth()->id(),
                    ], ['id' => $eid]);
                    Session::flash('success', 'Beitrag #' . $eid . ' wurde gespeichert.');
                }
                return Response::redirect('index.php?route=shoutbox-admin&tab=entries&view=' . $view);
            }
            if ($act === 'unlock_entry') {
                $uid = $request->postInt('entry_id', 0);
                if ($uid > 0) {
                    $db->update(ShoutboxService::TABLE_ENTRIES, ['is_valid' => 1, 'is_locked' => 0], ['id' => $uid]);
                    Session::flash('success', 'Beitrag #' . $uid . ' wurde freigeschaltet.');
                }
                return Response::redirect('index.php?route=shoutbox-admin&tab=entries&view=' . $view);
            }
            if ($act === 'delete_entry') {
                $did = $request->postInt('entry_id', 0);
                if ($did > 0) {
                    $db->delete(ShoutboxService::TABLE_ENTRIES, ['id' => $did]);
                    Session::flash('success', 'Beitrag #' . $did . ' wurde gelöscht.');
                }
                return Response::redirect('index.php?route=shoutbox-admin&tab=entries&view=' . $view);
            }
            if ($act === 'bulk_delete') {
                $ids = $request->post('marked_ids', []);
                $clean = [];
                if (is_array($ids)) {
                    foreach ($ids as $v) {
                        $iv = (int)$v;
                        if ($iv > 0) {
                            $clean[] = $iv;
                        }
                    }
                }
                foreach ($clean as $cid) {
                    $db->delete(ShoutboxService::TABLE_ENTRIES, ['id' => $cid]);
                }
                Session::flash('success', count($clean) . ' markierte Beiträge wurden gelöscht.');
                return Response::redirect('index.php?route=shoutbox-admin&tab=entries&view=' . $view);
            }
            if ($act === 'clear_spam') {
                $db->delete(ShoutboxService::TABLE_ENTRIES, ['is_valid' => 0]);
                Session::flash('success', 'Alle protokollierten Fehlversuche / Spam-Einträge wurden geleert.');
                return Response::redirect('index.php?route=shoutbox-admin&tab=entries&view=spam');
            }
            if ($act === 'prune_old') {
                $days = max(1, min(3650, $request->postInt('prune_days', 365)));
                $cutoff = time() - ($days * 86400);
                $db->execute('DELETE FROM ' . $db->table(ShoutboxService::TABLE_ENTRIES) . ' WHERE created_at > 0 AND created_at <= ?', [$cutoff]);
                Session::flash('success', 'Alle Laberecke-Beiträge älter als ' . $days . ' Tage wurden bereinigt.');
                return Response::redirect('index.php?route=shoutbox-admin&tab=entries&view=' . $view);
            }

            // TAB 2: Smilies
            if ($act === 'add_smilie') {
                $code = trim($request->postString('sm_code'));
                $alt = trim($request->postString('sm_alt'));
                $sort = max(0, $request->postInt('sm_sort', 10));
                $inBox = $request->postInt('sm_box', 0) === 1 ? 1 : 0;
                $file = trim($request->postString('sm_existing'));
                $dirRel = (string)$cfg['smilie_dir'];
                $dirAbs = MNC_ROOT . '/' . ltrim($dirRel, '/');
                if (!is_dir($dirAbs)) {
                    @mkdir($dirAbs, 0755, true);
                }

                $upload = $request->file('sm_upload');
                if (is_array($upload) && (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !empty($upload['tmp_name'])) {
                    $origName = basename((string)($upload['name'] ?? ''));
                    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    $info = @getimagesize((string)$upload['tmp_name']);
                    if (in_array($ext, ['gif', 'png', 'jpg', 'jpeg', 'webp'], true) && is_array($info) && (int)($upload['size'] ?? 0) <= 512000) {
                        $safeBase = preg_replace('/[^a-z0-9._\-]/i', '_', pathinfo($origName, PATHINFO_FILENAME)) ?: 'smilie';
                        $targetFile = $safeBase . '.' . $ext;
                        if (@move_uploaded_file((string)$upload['tmp_name'], $dirAbs . $targetFile) || @copy((string)$upload['tmp_name'], $dirAbs . $targetFile)) {
                            $file = $targetFile;
                        }
                    } else {
                        Session::flash('danger', 'Ungültige Smilie-Bilddatei (erlaubt: gif, png, jpg, webp bis 500 KB).');
                        return Response::redirect('index.php?route=shoutbox-admin&tab=smilies');
                    }
                }

                if ($code === '' || !ShoutboxService::isSafeSmilieFile($file)) {
                    Session::flash('danger', 'Bitte Smilie-Code und eine gültige Bilddatei angeben.');
                } else {
                    $w = 0;
                    $h = 0;
                    if (is_file($dirAbs . $file)) {
                        $dim = @getimagesize($dirAbs . $file);
                        if (is_array($dim)) {
                            $w = (int)$dim[0];
                            $h = (int)$dim[1];
                        }
                    }
                    $db->insert(ShoutboxService::TABLE_SMILIES, [
                        'sorting'     => $sort,
                        'code'        => mb_substr($code, 0, 32),
                        'file_name'   => $file,
                        'alt_text'    => mb_substr($alt !== '' ? $alt : $code, 0, 120),
                        'is_active'   => 1,
                        'show_in_box' => $inBox,
                        'width_px'    => $w,
                        'height_px'   => $h,
                    ]);
                    Session::flash('success', 'Smilie „' . $code . '“ wurde angelegt.');
                }
                return Response::redirect('index.php?route=shoutbox-admin&tab=smilies');
            }
            if ($act === 'save_smilies') {
                $rowsIn = $request->post('sm_row', []);
                if (is_array($rowsIn)) {
                    foreach ($rowsIn as $sid => $r) {
                        $id = (int)$sid;
                        if ($id <= 0 || !is_array($r)) {
                            continue;
                        }
                        $code = trim((string)($r['code'] ?? ''));
                        if ($code === '') {
                            continue;
                        }
                        $db->update(ShoutboxService::TABLE_SMILIES, [
                            'sorting'     => max(0, (int)($r['sort'] ?? 0)),
                            'code'        => mb_substr($code, 0, 32),
                            'alt_text'    => mb_substr(trim((string)($r['alt'] ?? '')), 0, 120),
                            'is_active'   => !empty($r['status']) ? 1 : 0,
                            'show_in_box' => !empty($r['box']) ? 1 : 0,
                        ], ['id' => $id]);
                    }
                }
                Session::flash('success', 'Alle Smilie-Änderungen wurden gespeichert.');
                return Response::redirect('index.php?route=shoutbox-admin&tab=smilies');
            }
            if ($act === 'delete_smilie') {
                $sid = $request->postInt('smilie_id', 0);
                if ($sid > 0) {
                    $db->delete(ShoutboxService::TABLE_SMILIES, ['id' => $sid]);
                    Session::flash('success', 'Smilie #' . $sid . ' wurde entfernt.');
                }
                return Response::redirect('index.php?route=shoutbox-admin&tab=smilies');
            }

            // TAB 3: Alle 7 Einstellungsblöcke speichern
            if ($act === 'save_settings') {
                $validRoles = array_map(static fn(array $r): string => (string)$r['slug'], $app->roles()->all());
                if (!in_array('guest', $validRoles, true)) {
                    $validRoles[] = 'guest';
                }
                $pickRole = static function (string $key, string $fallback) use ($request, $validRoles): string {
                    $v = strtolower(trim($request->postString($key, $fallback)));
                    return in_array($v, $validRoles, true) ? $v : $fallback;
                };
                $boxW = trim($request->postString('box_width', '100%'));
                if (!preg_match('/^\d{2,3}(%|px)$/', $boxW)) {
                    $boxW = '100%';
                }
                $entW = preg_replace('/[^0-9]/', '', $request->postString('entries_width_px')) ?? '';
                $smW = preg_replace('/[^0-9]/', '', $request->postString('smilie_box_width')) ?? '';

                $newCfg = [
                    'enabled'              => $request->postInt('enabled', 1) === 1 ? 1 : 0,
                    'smilie_dir'           => trim($request->postString('smilie_dir', 'uploads/shoutbox_smilies/')),
                    'allow_email'          => $request->postInt('allow_email', 0) === 1 ? 1 : 0,
                    'allow_homepage'       => $request->postInt('allow_homepage', 0) === 1 ? 1 : 0,
                    'show_bbcode_bar'      => $request->postInt('show_bbcode_bar', 0) === 1 ? 1 : 0,
                    'parse_bbcode'         => $request->postInt('parse_bbcode', 0) === 1 ? 1 : 0,
                    'allow_images'         => $request->postInt('allow_images', 0) === 1 ? 1 : 0,
                    'gd_resize'            => $request->postInt('gd_resize', 0) === 1 ? 1 : 0,
                    'img_max_width_pct'    => max(10, min(100, $request->postInt('img_max_width_pct', 99))),
                    'blocked_user_ids'     => trim($request->postString('blocked_user_ids')),
                    'min_role_post'        => $pickRole('min_role_post', 'user'),
                    'min_role_archive'     => $pickRole('min_role_archive', 'guest'),
                    'min_role_stats'       => $pickRole('min_role_stats', 'user'),
                    'min_role_moderate'    => $pickRole('min_role_moderate', 'mod'),
                    'show_delete_button'   => $request->postInt('show_delete_button', 0) === 1 ? 1 : 0,
                    'show_info_popover'    => $request->postInt('show_info_popover', 0) === 1 ? 1 : 0,
                    'collapsible_head'     => $request->postInt('collapsible_head', 0) === 1 ? 1 : 0,
                    'single_line_input'    => $request->postInt('single_line_input', 0) === 1 ? 1 : 0,
                    'recognize_users'      => $request->postInt('recognize_users', 0) === 1 ? 1 : 0,
                    'link_user_profile'    => $request->postInt('link_user_profile', 0) === 1 ? 1 : 0,
                    'show_avatar_box'      => $request->postInt('show_avatar_box', 0) === 1 ? 1 : 0,
                    'avatar_mini_px'       => max(10, min(48, $request->postInt('avatar_mini_px', 15))),
                    'show_avatar_info'     => $request->postInt('show_avatar_info', 0) === 1 ? 1 : 0,
                    'avatar_big_px'        => max(15, min(120, $request->postInt('avatar_big_px', 48))),
                    'show_pm_link'         => $request->postInt('show_pm_link', 0) === 1 ? 1 : 0,
                    'allow_smilies'        => $request->postInt('allow_smilies', 0) === 1 ? 1 : 0,
                    'smilie_box_width'     => $smW,
                    'guest_spam_math'      => $request->postInt('guest_spam_math', 0) === 1 ? 1 : 0,
                    'guest_spam_check'     => $request->postInt('guest_spam_check', 0) === 1 ? 1 : 0,
                    'guest_spam_captcha'   => $request->postInt('guest_spam_captcha', 0) === 1 ? 1 : 0,
                    'log_invalid_spam'     => $request->postInt('log_invalid_spam', 0) === 1 ? 1 : 0,
                    'protect_member_nicks' => $request->postInt('protect_member_nicks', 0) === 1 ? 1 : 0,
                    'math_bg_hex'          => ShoutboxService::normalizeHex($request->postString('math_bg_hex')),
                    'flood_seconds'        => max(0, min(3600, $request->postInt('flood_seconds', 30))),
                    'limit_box'            => max(1, min(30, $request->postInt('limit_box', 4))),
                    'limit_archive'        => max(5, min(60, $request->postInt('limit_archive', 25))),
                    'limit_admin'          => max(5, min(100, $request->postInt('limit_admin', 25))),
                    'input_width_px'       => max(80, min(300, $request->postInt('input_width_px', 140))),
                    'max_text_len'         => max(50, min(2000, $request->postInt('max_text_len', 400))),
                    'max_word_len'         => max(10, min(120, $request->postInt('max_word_len', 40))),
                    'max_name_len'         => max(5, min(60, $request->postInt('max_name_len', 24))),
                    'max_url_len'          => max(0, min(120, $request->postInt('max_url_len', 0))),
                    'spam_word_block'      => $request->postInt('spam_word_block', 0) === 1 ? 1 : 0,
                    'spam_words'           => trim($request->postString('spam_words')),
                    'censor_words_on'      => $request->postInt('censor_words_on', 0) === 1 ? 1 : 0,
                    'censor_words'         => trim($request->postString('censor_words')),
                    'notify_emails'        => trim($request->postString('notify_emails')),
                    'notify_pm_ids'        => trim($request->postString('notify_pm_ids')),
                    'parse_urls'           => $request->postInt('parse_urls', 0) === 1 ? 1 : 0,
                    'auto_scroll'          => $request->postInt('auto_scroll', 0) === 1 ? 1 : 0,
                    'scroll_dir_up'        => $request->postInt('scroll_dir_up', 0) === 1 ? 1 : 0,
                    'scroll_height_px'     => max(80, min(600, $request->postInt('scroll_height_px', 200))),
                    'scroll_speed'         => max(1, min(99, $request->postInt('scroll_speed', 4))),
                    'auto_delete_on'       => $request->postInt('auto_delete_on', 0) === 1 ? 1 : 0,
                    'auto_delete_days'     => max(1, min(3650, $request->postInt('auto_delete_days', 40))),
                    'box_width'            => $boxW,
                    'entries_width_px'     => $entW,
                    'color_box_bg'         => ShoutboxService::normalizeHex($request->postString('color_box_bg')),
                    'color_input_bg'       => ShoutboxService::normalizeHex($request->postString('color_input_bg')),
                    'color_head_bg'        => ShoutboxService::normalizeHex($request->postString('color_head_bg')),
                    'color_text_bg'        => ShoutboxService::normalizeHex($request->postString('color_text_bg')),
                    'require_approval'     => $request->postInt('require_approval', 0) === 1 ? 1 : 0,
                    'allow_edit'           => $request->postInt('allow_edit', 0) === 1 ? 1 : 0,
                    'edit_time_min'        => max(0, min(525600, $request->postInt('edit_time_min', 300))),
                    'refresh_seconds'      => max(0, min(300, $request->postInt('refresh_seconds', 15))),
                ];
                ShoutboxService::saveConfig($db, $app->config(), $newCfg);
                Session::flash('success', 'Alle Laberecke-Einstellungen (7 Blöcke) wurden gespeichert.');
                return Response::redirect('index.php?route=shoutbox-admin&tab=settings');
            }
        }

        // Zähler für Kopfleiste
        $eTbl = $db->table(ShoutboxService::TABLE_ENTRIES);
        $cntRow = $db->fetchOne(
            "SELECT SUM(CASE WHEN is_valid = 1 THEN 1 ELSE 0 END) AS ok_cnt,
                    SUM(CASE WHEN is_valid = 1 AND is_locked = 1 THEN 1 ELSE 0 END) AS wait_cnt,
                    SUM(CASE WHEN is_valid = 0 THEN 1 ELSE 0 END) AS spam_cnt
             FROM {$eTbl}"
        );
        $entryCnt = (int)($cntRow['ok_cnt'] ?? 0);
        $waitCnt = (int)($cntRow['wait_cnt'] ?? 0);
        $spamCnt = (int)($cntRow['spam_cnt'] ?? 0);
        $smilieCnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table(ShoutboxService::TABLE_SMILIES)) ?? 0);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $tabBar = '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">'
            . '<a href="index.php?route=shoutbox-admin&amp;tab=entries" class="mnc-btn mnc-btn-sm' . ($tab === 'entries' ? ' mnc-btn-primary' : '') . '">Beiträge (' . $entryCnt . ')</a>'
            . '<a href="index.php?route=shoutbox-admin&amp;tab=smilies" class="mnc-btn mnc-btn-sm' . ($tab === 'smilies' ? ' mnc-btn-primary' : '') . '">Smilies (' . $smilieCnt . ')</a>'
            . '<a href="index.php?route=shoutbox-admin&amp;tab=settings" class="mnc-btn mnc-btn-sm' . ($tab === 'settings' ? ' mnc-btn-primary' : '') . '">Einstellungen (7 Blöcke)</a>'
            . '<a href="../index.php?route=shoutbox" target="_blank" rel="noopener" class="mnc-btn mnc-btn-sm" style="margin-left:auto;">' . Icons::svg('globe', 13) . ' Frontend-Archiv</a>'
            . '</div>';

        $body = $tabBar;

        // ---------------------------------------------------------------------
        // TAB 1: Beiträge moderieren
        // ---------------------------------------------------------------------
        if ($tab === 'entries') {
            $q = trim($request->getString('q'));
            $editId = max(0, $request->getInt('edit', 0));
            $perPage = max(5, min(100, (int)($cfg['limit_admin'] ?? 25)));
            $page = max(1, $request->getInt('page', 1));

            $where = $view === 'spam' ? ['e.is_valid = 0'] : ($view === 'pending' ? ['e.is_valid = 1', 'e.is_locked = 1'] : ['e.is_valid = 1']);
            $params = [];
            if ($q !== '') {
                $like = '%' . $q . '%';
                $where[] = '(e.body LIKE ? OR e.author_name LIKE ? OR e.ip_address LIKE ? OR u.username LIKE ?)';
                $params = [$like, $like, $like, $like];
            }
            $uTbl = $db->table('users');
            $wSql = implode(' AND ', $where);
            $total = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} e LEFT JOIN {$uTbl} u ON u.id = e.author_id AND e.author_id > 0 WHERE {$wSql}", $params) ?? 0);
            $pagination = new Pagination($total, $perPage, $page);
            $offset = $pagination->offset;

            $rows = $db->fetchAll(
                "SELECT e.*, u.username AS user_nick FROM {$eTbl} e LEFT JOIN {$uTbl} u ON u.id = e.author_id AND e.author_id > 0 WHERE {$wSql} ORDER BY e.id DESC LIMIT ? OFFSET ?",
                array_merge($params, [$perPage, $offset])
            );
            $smilies = ShoutboxService::getSmilies($db, true);

            if ($editId > 0) {
                $er = $db->fetchOne("SELECT * FROM {$eTbl} WHERE id = ? LIMIT 1", [$editId]);
                if ($er !== null) {
                    $body .= '<div class="mnc-card" style="margin-bottom:14px;"><h2>Beitrag #' . $editId . ' bearbeiten</h2>'
                        . '<form method="post" action="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=' . $view . '" style="padding:12px;">'
                        . $csrf . '<input type="hidden" name="acp_action" value="save_entry"><input type="hidden" name="entry_id" value="' . $editId . '">'
                        . '<p style="margin:0 0 8px;">Autor: <strong>' . $e((string)$er['author_name']) . '</strong> · IP: <code>' . $e((string)$er['ip_address']) . '</code></p>'
                        . '<textarea name="entry_text" rows="3" required style="width:100%;padding:7px;border:1px solid var(--mnc-border);border-radius:4px;">' . $e((string)$er['body']) . '</textarea>'
                        . '<p style="margin:8px 0;"><label><input type="checkbox" name="entry_locked" value="1"' . ((int)$er['is_locked'] === 1 ? ' checked' : '') . '> Ausgeblendet / wartet auf Freischaltung</label></p>'
                        . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Speichern</button> '
                        . '<a href="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=' . $view . '" class="mnc-btn mnc-btn-sm">Abbrechen</a>'
                        . '</form></div>';
                }
            }

            $body .= '<div class="mnc-card" style="margin-bottom:12px;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">'
                . '<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">'
                . '<a href="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=active" style="' . ($view === 'active' ? 'font-weight:700;text-decoration:underline;' : '') . '">Beiträge (' . $entryCnt . ')</a>'
                . '<a href="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=pending" style="' . ($view === 'pending' ? 'font-weight:700;text-decoration:underline;' : '') . '">Wartend / Gesperrt (' . $waitCnt . ')</a>'
                . '<a href="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=spam" style="' . ($view === 'spam' ? 'font-weight:700;text-decoration:underline;' : '') . '">Fehlversuche / Spam (' . $spamCnt . ')</a>'
                . '</div>'
                . '<form method="get" action="index.php" style="display:flex;gap:6px;align-items:center;">'
                . '<input type="hidden" name="route" value="shoutbox-admin"><input type="hidden" name="tab" value="entries"><input type="hidden" name="view" value="' . $view . '">'
                . '<input type="text" name="q" value="' . $e($q) . '" placeholder="Text, Name, IP…" style="padding:4px 8px;border:1px solid var(--mnc-border);border-radius:4px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-sm">Filtern</button>'
                . ($q !== '' ? '<a href="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=' . $view . '" class="mnc-btn mnc-btn-sm">Alle</a>' : '')
                . '</form></div>';

            $rowsHtml = '';
            foreach ($rows as $r) {
                $rid = (int)$r['id'];
                $who = ((int)$r['author_id'] > 0 && !empty($r['user_nick'])) ? (string)$r['user_nick'] : (string)$r['author_name'];
                $ts = (int)$r['created_at'] > 0 ? date('d.m.Y H:i', (int)$r['created_at']) : '–';
                $txt = ShoutboxService::parseText((string)$r['body'], $cfg, $smilies, '../');
                $badges = '';
                if ((int)$r['is_valid'] === 0) {
                    $badges .= ' <span class="mnc-badge" style="background:#fef3c7;color:#92400e;">Fehlversuch</span>';
                }
                if ((int)$r['is_locked'] === 1) {
                    $badges .= ' <span class="mnc-badge" style="background:#fee2e2;color:#991b1b;">gesperrt</span>';
                }

                $unlockBtn = ((int)$r['is_locked'] === 1 || (int)$r['is_valid'] === 0)
                    ? '<button type="submit" name="acp_action" value="unlock_entry" formaction="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=' . $view . '" onclick="this.form.elements[\'entry_id\'].value=' . $rid . ';" style="border:0;background:transparent;cursor:pointer;padding:2px;" title="Freischalten">' . Icons::svg('check-circle', 15) . '</button> '
                    : '';

                $rowsHtml .= '<tr>'
                    . '<td style="text-align:center;"><input type="checkbox" name="marked_ids[]" value="' . $rid . '"></td>'
                    . '<td style="white-space:nowrap;font-size:12px;">#' . $rid . '<br><span class="mnc-muted">' . $ts . '</span></td>'
                    . '<td><strong>' . $e($who) . '</strong><br><span class="mnc-muted" style="font-size:11.5px;">' . $e((string)$r['ip_address']) . '</span></td>'
                    . '<td style="word-break:break-word;">' . $txt . $badges . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">'
                    . $unlockBtn
                    . '<a href="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=' . $view . '&amp;edit=' . $rid . '" style="display:inline-flex;padding:2px;vertical-align:middle;" title="Bearbeiten">' . Icons::svg('edit', 15) . '</a> '
                    . '<button type="submit" name="acp_action" value="delete_entry" onclick="if(!confirm(\'Beitrag #' . $rid . ' wirklich löschen?\'))return false;this.form.elements[\'entry_id\'].value=' . $rid . ';" style="border:0;background:transparent;cursor:pointer;padding:2px;vertical-align:middle;" title="Löschen">' . Icons::svg('delete-circle', 15) . '</button>'
                    . '</td></tr>';
            }
            if ($rowsHtml === '') {
                $rowsHtml = '<tr><td colspan="5" style="text-align:center;padding:14px;" class="mnc-muted">Keine Beiträge in dieser Ansicht vorhanden.</td></tr>';
            }

            $body .= '<div class="mnc-card"><form method="post" action="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=' . $view . '">'
                . $csrf . '<input type="hidden" name="entry_id" value="0">'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr>'
                . '<th style="width:32px;text-align:center;"><input type="checkbox" onclick="var c=this.checked;this.form.querySelectorAll(\'input[name=&quot;marked_ids[]&quot;]\').forEach(function(b){b.checked=c;});"></th>'
                . '<th style="width:120px;">ID / Datum</th><th style="width:170px;">Autor / IP</th><th>Nachricht</th><th style="width:120px;text-align:center;">Aktionen</th>'
                . '</tr></thead><tbody>' . $rowsHtml . '</tbody></table></div>'
                . '<div style="padding:10px 14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;border-top:1px solid var(--mnc-border);">'
                . '<div style="display:flex;gap:8px;flex-wrap:wrap;">'
                . '<button type="submit" name="acp_action" value="bulk_delete" onclick="return confirm(\'Alle markierten Beiträge wirklich löschen?\');" class="mnc-btn mnc-btn-sm" style="background:#dc2626;color:#fff;">Markierte löschen</button>'
                . ($spamCnt > 0 ? '<button type="submit" name="acp_action" value="clear_spam" onclick="return confirm(\'Alle ' . $spamCnt . ' Fehlversuche komplett leeren?\');" class="mnc-btn mnc-btn-sm">Fehlversuche leeren (' . $spamCnt . ')</button>' : '')
                . '</div>'
                . '<div>' . $pagination->render('index.php?route=shoutbox-admin&tab=entries&view=' . $view . ($q !== '' ? '&q=' . rawurlencode($q) : '')) . '</div>'
                . '</div></form></div>';

            $body .= '<div class="mnc-card" style="margin-top:12px;padding:10px 14px;">'
                . '<form method="post" action="index.php?route=shoutbox-admin&amp;tab=entries&amp;view=' . $view . '" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
                . $csrf . '<input type="hidden" name="acp_action" value="prune_old">'
                . '<strong>Alte Beiträge bereinigen:</strong> Alle Einträge älter als '
                . '<input type="number" name="prune_days" value="365" min="1" max="3650" style="width:78px;padding:4px 6px;border:1px solid var(--mnc-border);border-radius:4px;"> Tage '
                . '<button type="submit" class="mnc-btn mnc-btn-sm" onclick="return confirm(\'Wirklich alle älteren Laberecke-Beiträge löschen?\');">Jetzt bereinigen</button>'
                . '</form></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 2: Smilies verwalten
        // ---------------------------------------------------------------------
        elseif ($tab === 'smilies') {
            $smilies = ShoutboxService::getSmilies($db, false);
            $dirRel = (string)$cfg['smilie_dir'];
            $dirAbs = MNC_ROOT . '/' . ltrim($dirRel, '/');
            $avail = [];
            $bytes = 0;
            if (is_dir($dirAbs)) {
                foreach ((array)@scandir($dirAbs) as $fn) {
                    if (is_string($fn) && ShoutboxService::isSafeSmilieFile($fn)) {
                        $avail[] = $fn;
                        $bytes += (int)@filesize($dirAbs . $fn);
                    }
                }
                sort($avail, SORT_NATURAL | SORT_FLAG_CASE);
            }
            $fileOpts = '<option value="">-- Datei aus ' . $e($dirRel) . ' wählen --</option>';
            foreach ($avail as $fn) {
                $fileOpts .= '<option value="' . $e($fn) . '">' . $e($fn) . '</option>';
            }

            $body .= '<div class="mnc-card" style="margin-bottom:14px;">'
                . '<h2>Neuen Smilie hinzufügen <span style="float:right;font-size:12px;font-weight:400;">Ordner: <code>' . $e($dirRel) . '</code> (' . count($avail) . ' Dateien, ' . number_format($bytes / 1024, 1, ',', '.') . ' KB)</span></h2>'
                . '<form method="post" action="index.php?route=shoutbox-admin&amp;tab=smilies" enctype="multipart/form-data" style="padding:12px;display:grid;gap:10px;">'
                . $csrf . '<input type="hidden" name="acp_action" value="add_smilie">'
                . '<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">'
                . '<label>Code: <input type="text" name="sm_code" maxlength="32" required placeholder=":cool:" style="width:120px;padding:4px 7px;border:1px solid var(--mnc-border);border-radius:4px;"></label>'
                . '<label>Beschreibung: <input type="text" name="sm_alt" maxlength="120" placeholder="Cool" style="width:170px;padding:4px 7px;border:1px solid var(--mnc-border);border-radius:4px;"></label>'
                . '<label>Sort: <input type="number" name="sm_sort" value="' . (count($smilies) + 1) . '" style="width:65px;padding:4px 7px;border:1px solid var(--mnc-border);border-radius:4px;"></label>'
                . '<label><input type="checkbox" name="sm_box" value="1" checked> In Box anzeigen</label>'
                . '</div>'
                . '<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">'
                . '<select name="sm_existing" style="padding:5px 8px;border:1px solid var(--mnc-border);border-radius:4px;">' . $fileOpts . '</select>'
                . '<span>oder Upload:</span> <input type="file" name="sm_upload" accept=".gif,.png,.jpg,.jpeg,.webp">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Smilie anlegen</button>'
                . '</div></form></div>';

            $smRows = '';
            foreach ($smilies as $sm) {
                $sid = (int)$sm['id'];
                $fn = (string)$sm['file_name'];
                $img = ShoutboxService::isSafeSmilieFile($fn) ? '<img src="../' . $e($dirRel . $fn) . '" alt="" style="max-height:28px;">' : '&ndash;';
                $smRows .= '<tr>'
                    . '<td style="text-align:center;">' . $img . '</td>'
                    . '<td><input type="number" name="sm_row[' . $sid . '][sort]" value="' . (int)$sm['sorting'] . '" style="width:58px;padding:3px 5px;border:1px solid var(--mnc-border);border-radius:3px;"></td>'
                    . '<td><input type="text" name="sm_row[' . $sid . '][code]" value="' . $e((string)$sm['code']) . '" maxlength="32" style="width:110px;padding:3px 5px;border:1px solid var(--mnc-border);border-radius:3px;"></td>'
                    . '<td><input type="text" name="sm_row[' . $sid . '][alt]" value="' . $e((string)$sm['alt_text']) . '" maxlength="120" style="width:150px;padding:3px 5px;border:1px solid var(--mnc-border);border-radius:3px;"></td>'
                    . '<td style="font-size:12px;"><code>' . $e($fn) . '</code></td>'
                    . '<td style="text-align:center;"><input type="checkbox" name="sm_row[' . $sid . '][status]" value="1"' . ((int)$sm['is_active'] === 1 ? ' checked' : '') . '></td>'
                    . '<td style="text-align:center;"><input type="checkbox" name="sm_row[' . $sid . '][box]" value="1"' . ((int)$sm['show_in_box'] === 1 ? ' checked' : '') . '></td>'
                    . '<td style="text-align:center;"><button type="submit" name="acp_action" value="delete_smilie" onclick="if(!confirm(\'Smilie entfernen?\'))return false;this.form.elements[\'smilie_id\'].value=' . $sid . ';" style="border:0;background:transparent;cursor:pointer;padding:2px;" title="Entfernen">' . Icons::svg('delete-circle', 15) . '</button></td>'
                    . '</tr>';
            }

            $body .= '<div class="mnc-card"><form method="post" action="index.php?route=shoutbox-admin&amp;tab=smilies">'
                . $csrf . '<input type="hidden" name="smilie_id" value="0">'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr>'
                . '<th style="text-align:center;">Bild</th><th>Sort</th><th>Code</th><th>Beschreibung</th><th>Datei</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">In Box</th><th style="text-align:center;">Entf.</th>'
                . '</tr></thead><tbody>' . ($smRows !== '' ? $smRows : '<tr><td colspan="8" style="text-align:center;" class="mnc-muted">Noch keine Smilies angelegt.</td></tr>') . '</tbody></table></div>'
                . '<div style="padding:10px 14px;border-top:1px solid var(--mnc-border);"><button type="submit" name="acp_action" value="save_smilies" class="mnc-btn mnc-btn-primary mnc-btn-sm">Alle Smilies speichern</button></div>'
                . '</form></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 3: Alle 7 Einstellungsblöcke (100 % Original-Umfang)
        // ---------------------------------------------------------------------
        else {
            $roles = $app->roles()->all();
            $roleOpts = static function (string $selected) use ($roles, $e): string {
                $sel = strtolower(trim($selected));
                $out = '<option value="guest"' . ($sel === 'guest' ? ' selected' : '') . '>Gäste (alle Besucher)</option>';
                foreach ($roles as $r) {
                    $slug = (string)$r['slug'];
                    if ($slug === 'guest' || $slug === 'banned') {
                        continue;
                    }
                    $out .= '<option value="' . $e($slug) . '"' . ($sel === $slug ? ' selected' : '') . '>' . $e((string)$r['label']) . '</option>';
                }
                return $out;
            };
            $yn = static function (string $key) use ($cfg): string {
                $on = (int)($cfg[$key] ?? 0) === 1;
                return '<label style="margin-right:14px;"><input type="radio" name="' . $key . '" value="1"' . ($on ? ' checked' : '') . '> Ja</label>'
                    . '<label><input type="radio" name="' . $key . '" value="0"' . (!$on ? ' checked' : '') . '> Nein</label>';
            };
            $colorField = static function (string $key, string $fallback) use ($cfg, $e): string {
                $val = ShoutboxService::normalizeHex((string)($cfg[$key] ?? ''));
                $picker = $val !== '' ? '#' . (strlen($val) === 3 ? $val[0] . $val[0] . $val[1] . $val[1] . $val[2] . $val[2] : $val) : $fallback;
                return '<input type="color" value="' . $picker . '" style="width:32px;height:24px;vertical-align:middle;padding:0;border:1px solid var(--mnc-border);cursor:pointer;" oninput="var t=document.getElementById(\'lb_col_' . $key . '\');if(t)t.value=this.value.replace(\'#\',\'\').toUpperCase();"> '
                    . '#<input type="text" id="lb_col_' . $key . '" name="' . $key . '" value="' . $e($val) . '" size="7" maxlength="6" placeholder="Standard" style="font-family:monospace;padding:3px 6px;border:1px solid var(--mnc-border);border-radius:3px;"> '
                    . '<button type="button" class="mnc-btn mnc-btn-sm" onclick="var t=document.getElementById(\'lb_col_' . $key . '\');if(t)t.value=\'\';">Leeren</button>';
            };

            $resolveIds = array_values(array_unique(array_merge(
                ShoutboxService::parseIdList((string)$cfg['blocked_user_ids']),
                ShoutboxService::parseIdList((string)$cfg['notify_pm_ids'])
            )));
            $nickMap = [];
            foreach ($resolveIds as $rid) {
                $u = $app->users()->findById($rid);
                if ($u !== null) {
                    $nickMap[$rid] = (string)$u['username'];
                }
            }
            $fmtIds = static function (string $raw) use ($nickMap, $e): string {
                $out = [];
                foreach (ShoutboxService::parseIdList($raw) as $id) {
                    $out[] = isset($nickMap[$id]) ? ($e($nickMap[$id]) . ' (#' . $id . ')') : ('#' . $id);
                }
                return $out === [] ? '<em>keine</em>' : implode(', ', $out);
            };

            $dirAbs = MNC_ROOT . '/' . ltrim((string)$cfg['smilie_dir'], '/');
            $dirStatus = is_dir($dirAbs)
                ? (is_writable($dirAbs) ? '<span style="color:#16a34a;">Verzeichnis vorhanden &amp; beschreibbar</span>' : '<span style="color:#d97706;">Verzeichnis vorhanden (nicht beschreibbar)</span>')
                : '<span style="color:#dc2626;">Wird beim ersten Upload angelegt</span>';
            $gdStatus = extension_loaded('gd') ? '<span style="color:#16a34a;">GDLib aktiv</span>' : '<span style="color:#dc2626;">GDLib deaktiviert</span>';
            $capStatus = $app->captcha()->isEnabled() ? '<span style="color:#16a34a;">Core-Captcha aktiv</span>' : '<span class="mnc-muted">Core-Captcha global deaktiviert</span>';

            $row = static fn(string $title, string $hint, string $ctrl): string => '<tr><td style="width:45%;vertical-align:top;"><strong>' . $title . '</strong>' . ($hint !== '' ? '<br><span class="mnc-muted" style="font-size:11.5px;">' . $hint . '</span>' : '') . '</td><td>' . $ctrl . '</td></tr>';
            $head = static fn(string $title): string => '<tr><th colspan="2" style="background:var(--mnc-primary,#1f3d2d);color:#fff;text-align:left;padding:7px 12px;">' . $title . '</th></tr>';

            $body .= '<div class="mnc-card"><form method="post" action="index.php?route=shoutbox-admin&amp;tab=settings">'
                . $csrf . '<input type="hidden" name="acp_action" value="save_settings">'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><tbody>'
                . $head('1. Allgemein &amp; Benutzerrechte')
                . $row('Laberecke aktivieren', 'Für neue Beiträge geöffnet?', $yn('enabled'))
                . $row('Schreibberechtigung (ab Rolle)', 'Benötigte Mindestrolle zum Schreiben.', '<select name="min_role_post">' . $roleOpts((string)$cfg['min_role_post']) . '</select>')
                . $row('Status Archiv', 'Mindestrolle für das Archiv.', '<select name="min_role_archive">' . $roleOpts((string)$cfg['min_role_archive']) . '</select>')
                . $row('Status Statistik', 'Mindestrolle für die Statistik-Seite.', '<select name="min_role_stats">' . $roleOpts((string)$cfg['min_role_stats']) . '</select>')
                . $row('Schnelllöschtaste anzeigen', 'Kleines ×-Icon direkt an jedem Eintrag.', $yn('show_delete_button'))
                . $row('Status Löschen / Moderieren', 'Mindestrolle für Moderation.', '<select name="min_role_moderate">' . $roleOpts((string)$cfg['min_role_moderate']) . '</select>')

                . $head('2. Navbox-Aufbau, Klappkopf &amp; Benutzerfelder')
                . $row('Navboxkopf klappbar („Eintragen“)', 'Ja = Original-Look (Formular klappt beim Klick auf „Eintragen“ auf).', $yn('collapsible_head'))
                . $row('Eingabefeld-Typ', 'Einzeiliges Inputfeld oder mehrzeilige Textarea.', '<label style="margin-right:14px;"><input type="radio" name="single_line_input" value="1"' . ((int)$cfg['single_line_input'] === 1 ? ' checked' : '') . '> Inputfeld</label><label><input type="radio" name="single_line_input" value="0"' . ((int)$cfg['single_line_input'] !== 1 ? ' checked' : '') . '> Textarea</label>')
                . $row('Infofeld aktivieren (i-Icon)', 'Klickbares Info-Popover mit Avatar, Datum, HP, Mail, PN & IP.', $yn('show_info_popover'))
                . $row('Registrierte Benutzer erkennen', 'Angemeldete Mitglieder automatisch erkennen & in Statusfarbe anzeigen.', $yn('recognize_users'))
                . $row('Nick als Profillink', 'Benutzernamen zum Benutzerprofil verlinken.', $yn('link_user_profile'))
                . $row('Verlinkung zum PN-Center', 'PN-Link im Info-Popover & Archiv anzeigen.', $yn('show_pm_link'))
                . $row('E-Mail-Angabe erlauben', 'Optionales E-Mail-Feld im Formular.', $yn('allow_email'))
                . $row('Homepage-Angabe erlauben', 'Optionales Homepage-Feld im Formular.', $yn('allow_homepage'))

                . $head('3. Avatare, BBCode, Bilder &amp; Smilies')
                . $row('Avatar in Navbox anzeigen', 'Mini-Avatar neben dem Benutzernamen (10–48 px).', $yn('show_avatar_box') . ' &nbsp; Größe: <input type="number" name="avatar_mini_px" value="' . (int)$cfg['avatar_mini_px'] . '" min="10" max="48" style="width:62px;"> px')
                . $row('Avatar im Info-Popover', 'Größerer Avatar beim Klick auf i (15–120 px).', $yn('show_avatar_info') . ' &nbsp; Größe: <input type="number" name="avatar_big_px" value="' . (int)$cfg['avatar_big_px'] . '" min="15" max="120" style="width:62px;"> px')
                . $row('BBCode-Buttons im Formular', 'B/I/U/Farben/URL/IMG-Leiste anzeigen.', $yn('show_bbcode_bar'))
                . $row('BBCodes parsen', 'Erlaubt [b], [i], [u], [s], [p] und [color=#...].', $yn('parse_bbcode'))
                . $row('URL-Verlinkung ([url] &amp; Auto-Links)', 'Macht URLs automatisch klickbar (100 % XSS-sicher).', $yn('parse_urls'))
                . $row('Bildanzeige ([img] / [pic])', 'Maximale Breite in % (10–100).', $yn('allow_images') . ' &nbsp; Max.-Breite: <input type="number" name="img_max_width_pct" value="' . (int)$cfg['img_max_width_pct'] . '" min="10" max="100" style="width:62px;"> %')
                . $row('GDLib-Hinweis / Bildoption', $gdStatus, $yn('gd_resize'))
                . $row('Smilies erlauben &amp; Verzeichnis', $dirStatus, $yn('allow_smilies') . '<br><input type="text" name="smilie_dir" value="' . $e((string)$cfg['smilie_dir']) . '" size="32" style="margin-top:5px;"> &nbsp; Feldbreite: <input type="text" name="smilie_box_width" value="' . $e((string)$cfg['smilie_box_width']) . '" size="5" placeholder="auto"> px')

                . $head('4. Limits, Bearbeitung, Freischaltung &amp; Live-Refresh')
                . $row('Anzahl Einträge (Navbox / Archiv / ACP)', 'Original-Standard: 4 / 25 / 25.', 'Box: <input type="number" name="limit_box" value="' . (int)$cfg['limit_box'] . '" min="1" max="30" style="width:60px;"> &nbsp; Archiv: <input type="number" name="limit_archive" value="' . (int)$cfg['limit_archive'] . '" min="5" max="60" style="width:60px;"> &nbsp; ACP: <input type="number" name="limit_admin" value="' . (int)$cfg['limit_admin'] . '" min="5" max="100" style="width:60px;">')
                . $row('Zeichen- &amp; Wortlimits', 'URL-Limit 0 = Standard (42 Zeichen).', 'Text: <input type="number" name="max_text_len" value="' . (int)$cfg['max_text_len'] . '" min="50" max="2000" style="width:66px;"> &nbsp; Wort: <input type="number" name="max_word_len" value="' . (int)$cfg['max_word_len'] . '" min="10" max="120" style="width:58px;"> &nbsp; Name: <input type="number" name="max_name_len" value="' . (int)$cfg['max_name_len'] . '" min="5" max="60" style="width:58px;"> &nbsp; URL: <input type="number" name="max_url_len" value="' . (int)$cfg['max_url_len'] . '" min="0" max="120" style="width:58px;">')
                . $row('Eigenen Beitrag bearbeiten &amp; Zeitfenster', '0 = unbegrenzt.', $yn('allow_edit') . ' &nbsp; Zeit: <input type="number" name="edit_time_min" value="' . (int)$cfg['edit_time_min'] . '" min="0" max="525600" style="width:74px;"> Minuten')
                . $row('Beitrags-Freischaltung', 'Neue Beiträge von Nicht-Moderatoren erst nach ACP-Freigabe sichtbar.', $yn('require_approval'))
                . $row('Automatische Löschung alter Einträge', 'Löscht bei jedem Neueintrag Einträge älter als X Tage.', $yn('auto_delete_on') . ' &nbsp; Älter als: <input type="number" name="auto_delete_days" value="' . (int)$cfg['auto_delete_days'] . '" min="1" max="3650" style="width:68px;"> Tage')
                . $row('AJAX Live-Refresh im Hintergrund', 'Lautloses Nachladen neuer Einträge (0 = aus, Standard 15 Sek.).', '<input type="number" name="refresh_seconds" value="' . (int)$cfg['refresh_seconds'] . '" min="0" max="300" style="width:74px;"> Sekunden')

                . $head('5. Benutzer-Sperre &amp; Benachrichtigungen bei neuem Beitrag')
                . $row('Benutzer sperren (User-IDs, 1 pro Zeile)', 'Gewählt: ' . $fmtIds((string)$cfg['blocked_user_ids']) . ' · Deine ID: <strong>' . $app->auth()->id() . '</strong>', '<textarea name="blocked_user_ids" rows="2" style="width:95%;">' . $e((string)$cfg['blocked_user_ids']) . '</textarea>')
                . $row('Benachrichtigung per E-Mail (1 Adresse pro Zeile)', 'Nutzt den zentralen MyNextCMS-Mailer.', '<textarea name="notify_emails" rows="2" style="width:95%;">' . $e((string)$cfg['notify_emails']) . '</textarea>')
                . $row('Benachrichtigung per PN (User-IDs, 1 pro Zeile)', 'Gewählt: ' . $fmtIds((string)$cfg['notify_pm_ids']), '<textarea name="notify_pm_ids" rows="2" style="width:95%;">' . $e((string)$cfg['notify_pm_ids']) . '</textarea>')

                . $head('6. Spamschutz, Flood-Sperre &amp; Wortfilter')
                . $row('IP-Flood-Sperre', 'Wartezeit zwischen zwei Beiträgen derselben IP (0 = aus).', '<input type="number" name="flood_seconds" value="' . (int)$cfg['flood_seconds'] . '" min="0" max="3600" style="width:74px;"> Sekunden')
                . $row('Nick-Kontrolle für Gäste', 'Gäste dürfen keine registrierten Mitgliedsnamen nutzen.', $yn('protect_member_nicks'))
                . $row('Haken-Spamschutz (Gäste)', 'Checkbox „Kein Spam-Bot“ + versteckte Bot-Falle.', $yn('guest_spam_check'))
                . $row('Rechen-Captcha (Gäste)', 'Einfache Rechenaufgabe gegen Spam-Bots.', $yn('guest_spam_math'))
                . $row('Core-Captcha (Gäste)', $capStatus, $yn('guest_spam_captcha'))
                . $row('Fehlversuche speichern', 'Abgelehnte Spam-Versuche im Tab „Beiträge → Fehlversuche“ protokollieren.', $yn('log_invalid_spam'))
                . $row('Worterkennung / Spam-Blockliste', '1 Begriff pro Zeile (blockt Beiträge).', $yn('spam_word_block') . '<br><textarea name="spam_words" rows="3" style="width:95%;margin-top:5px;">' . $e((string)$cfg['spam_words']) . '</textarea>')
                . $row('Wörter zensieren (ersetzt durch ***)', '1 Begriff pro Zeile. {wort} ersetzt nur das Einzelwort.', $yn('censor_words_on') . '<br><textarea name="censor_words" rows="4" style="width:95%;margin-top:5px;">' . $e((string)$cfg['censor_words']) . '</textarea>')

                . $head('7. Scroll-Funktion &amp; Design / Farben (leer = Theme-Standard)')
                . $row('Einträge automatisch scrollen', 'Sanftes Auto-Scrolling in der Navbox (pausiert bei Mauskontakt).', $yn('auto_scroll'))
                . $row('Scrollrichtung, Höhe &amp; Tempo', 'Höhe 80–600 px, Tempo 1–99.', '<label style="margin-right:12px;"><input type="radio" name="scroll_dir_up" value="1"' . ((int)$cfg['scroll_dir_up'] === 1 ? ' checked' : '') . '> von unten nach oben</label><label><input type="radio" name="scroll_dir_up" value="0"' . ((int)$cfg['scroll_dir_up'] !== 1 ? ' checked' : '') . '> von oben nach unten</label><br>Höhe: <input type="number" name="scroll_height_px" value="' . (int)$cfg['scroll_height_px'] . '" min="80" max="600" style="width:68px;margin-top:4px;"> px &nbsp; Tempo: <input type="number" name="scroll_speed" value="' . (int)$cfg['scroll_speed'] . '" min="1" max="99" style="width:58px;">')
                . $row('Breiten (Navbox / Einträge / Inputfeld)', 'Navbox optimal 100 %.', 'Box: <input type="text" name="box_width" value="' . $e((string)$cfg['box_width']) . '" size="6"> &nbsp; Einträge: <input type="text" name="entries_width_px" value="' . $e((string)$cfg['entries_width_px']) . '" size="5" placeholder="auto"> px &nbsp; Input: <input type="number" name="input_width_px" value="' . (int)$cfg['input_width_px'] . '" min="80" max="300" style="width:62px;"> px')
                . $row('Hintergrundfarbe Navbox', '', $colorField('color_box_bg', '#f6faf7'))
                . $row('Hintergrundfarbe Eingabebereich', '', $colorField('color_input_bg', '#ffffff'))
                . $row('Hintergrundfarbe Eintragskopf', '', $colorField('color_head_bg', '#e8eee8'))
                . $row('Hintergrundfarbe Textfeld', '', $colorField('color_text_bg', '#ffffff'))
                . $row('Hintergrundfarbe Rechenaufgabe', '', $colorField('math_bg_hex', '#222222'))
                . '</tbody></table></div>'
                . '<div style="padding:12px;text-align:center;border-top:1px solid var(--mnc-border);"><button type="submit" class="mnc-btn mnc-btn-primary">Alle Einstellungen speichern</button></div>'
                . '</form></div>';
        }

        return Response::html($admin->view()->render('layout', ['pageTitle' => 'Shoutbox (Laberecke)', 'content' => $body]));
    }

    // =========================================================================
    // 7. SCHLANKES FRONTEND-CSS & VANILLA-JS (1:1 OPTIK + LIVE-REFRESH + LIGHTBOX)
    // =========================================================================

    private static function frontendCss(): string
    {
        return '<style id="mnc-lb-styles">'
            . '.mnc-lb-box{font-size:12.5px;line-height:1.38;}'
            . '.mnc-lb-klapp-head{text-align:center;margin:0 0 10px;}'
            . '.mnc-lb-klapp-btn{color:inherit;text-decoration:none;font-size:13.5px;cursor:pointer;}'
            . '.mnc-lb-klapp-btn:hover{color:var(--mnc-primary,#1f7a38);text-decoration:underline;}'
            . '.mnc-lb-login-link{font-size:12px;color:var(--mnc-primary,#1f7a38);}'
            . '.mnc-lb-notice,.mnc-lb-empty{font-size:12px;opacity:.8;text-align:center;padding:6px 4px;}'
            . '.mnc-lb-status{font-size:11.5px;padding:5px 8px;border-radius:4px;margin-bottom:8px;}'
            . '.mnc-lb-status.is-ok{background:rgba(34,197,94,.16);border:1px solid rgba(34,197,94,.45);}'
            . '.mnc-lb-status.is-err{background:rgba(220,38,38,.14);border:1px solid rgba(220,38,38,.45);}'
            // 1:1 Einträge ohne Balken/Rahmen exakt wie Screenshot
            . '.mnc-lb-entry{margin-bottom:11px;}'
            . '.mnc-lb-entry:last-child{margin-bottom:4px;}'
            . '.mnc-lb-entry-head{display:flex;align-items:center;justify-content:space-between;gap:4px;margin-bottom:3px;}'
            . '.mnc-lb-who{display:inline-flex;align-items:center;gap:5px;min-width:0;}'
            . '.mnc-lb-av-link{display:inline-flex;line-height:0;flex-shrink:0;}'
            . '.mnc-lb-avatar{border-radius:2px;object-fit:cover;border:1px solid rgba(0,0,0,.22);display:block;}'
            . '.mnc-lb-author{font-size:12.8px;word-break:break-word;}'
            . '.mnc-lb-guest{font-weight:700;}'
            . '.mnc-lb-icons{display:inline-flex;align-items:center;gap:5px;flex-shrink:0;}'
            . '.mnc-lb-icons a{display:inline-flex;align-items:center;line-height:0;opacity:.88;transition:opacity .12s,transform .12s;}'
            . '.mnc-lb-icons a:hover{opacity:1;transform:scale(1.12);}'
            . '.mnc-lb-entry-body{font-size:12.5px;word-break:break-word;overflow-wrap:anywhere;}'
            . '.mnc-lb-entry-body .mnc-lb-p{margin:2px 0;}'
            . '.mnc-lb-inline-img{display:block;width:auto;max-width:100%;max-height:180px;height:auto;border-radius:4px;margin:4px 0 2px;border:0;cursor:zoom-in;}'
            . '.mnc-lb-smilie{display:inline-block;vertical-align:middle;width:auto;height:auto;max-height:40px;}'
            . '.mnc-lb-edited{font-size:10.5px;opacity:.65;font-style:italic;}'
            // Info-Popover
            . '.mnc-lb-popover{margin:4px 0 7px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e2923);border:1px solid var(--mnc-primary,#2b7a40);border-radius:5px;font-size:11px;box-shadow:0 3px 10px rgba(0,0,0,.14);overflow:hidden;}'
            . '.mnc-lb-pop-head{background:var(--mnc-surface-alt,#e8f3ec);padding:3px 7px;font-weight:700;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--mnc-border,#cbd9d0);}'
            . '.mnc-lb-pop-close{text-decoration:none;font-size:14px;line-height:1;color:inherit;padding:0 2px;}'
            . '.mnc-lb-pop-body{padding:6px 7px;display:flex;gap:7px;align-items:flex-start;}'
            . '.mnc-lb-pop-row{margin-bottom:2px;word-break:break-word;}'
            // Klapp-Formular
            . '.mnc-lb-form-wrap{margin-bottom:10px;}'
            . '.mnc-lb-form{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd9d0);border-radius:5px;padding:7px;}'
            . '.mnc-lb-field{width:100%;box-sizing:border-box;padding:4px 6px;font:inherit;font-size:11.5px;border:1px solid var(--mnc-border,#c2d2c8);border-radius:3px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e2923);margin-bottom:5px;display:block;}'
            . '.mnc-lb-field-ro{background:var(--mnc-surface-alt,#eef4f0);font-weight:600;}'
            . '.mnc-lb-action-row{display:flex;justify-content:space-between;align-items:center;margin:3px 0 6px;}'
            . '.mnc-lb-counter{font-size:10.5px;opacity:.72;}'
            . '.mnc-lb-send-btn{background:var(--mnc-primary,#236835);color:#fff;border:1px solid rgba(0,0,0,.18);border-radius:3px;padding:3px 10px;font-size:11.5px;font-weight:700;cursor:pointer;}'
            . '.mnc-lb-bbbar{display:flex;flex-wrap:wrap;gap:3px;margin-bottom:4px;}'
            . '.mnc-lb-bb-btn,.mnc-lb-sm-toggle{background:var(--mnc-surface-alt,#eef4f0);color:var(--mnc-text,#1e2923);border:1px solid var(--mnc-border,#c2d2c8);border-radius:2px;padding:1px 6px;font-size:10.5px;cursor:pointer;}'
            . '.mnc-lb-colors{display:flex;gap:4px;margin-bottom:5px;flex-wrap:wrap;}'
            . '.mnc-lb-col-btn{width:14px;height:14px;border-radius:2px;border:1px solid rgba(0,0,0,.28);padding:0;cursor:pointer;}'
            . '.mnc-lb-sm-box,.mnc-lb-sm-drawer{display:flex;flex-wrap:wrap;gap:4px;align-items:center;background:var(--mnc-surface-alt,#f3f7f4);border:1px solid var(--mnc-border,#d5e2da);border-radius:3px;padding:4px;margin-top:4px;max-height:110px;overflow-y:auto;}'
            . '.mnc-lb-sm-btn{background:transparent;border:0;padding:1px;cursor:pointer;line-height:0;}'
            . '.mnc-lb-sm-btn img{max-height:22px;width:auto;display:block;}'
            . '.mnc-lb-spam-chk{display:block;font-size:11px;margin:3px 0;}'
            . '.mnc-lb-math-row{display:flex;align-items:center;gap:6px;margin:4px 0;font-size:11.5px;}'
            . '.mnc-lb-math-in{width:54px;padding:2px 5px;border:1px solid var(--mnc-border,#c2d2c8);border-radius:3px;}'
            . '.mnc-lb-footer{text-align:center;margin-top:10px;padding-top:2px;font-size:12px;}'
            . '.mnc-lb-footer a{color:var(--mnc-primary,#1f7a38);text-decoration:none;}'
            . '.mnc-lb-footer a:hover{text-decoration:underline;}'
            // Archiv- & Statistik-Seite
            . '.mnc-lb-page-hero{background:var(--mnc-header-bg,linear-gradient(135deg,#1b6b28 0%,#10451a 100%));border-bottom:2px solid var(--mnc-accent,#4ad660);padding:12px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;color:#fff;}'
            . '.mnc-lb-page-hero h1{color:#ffffff !important;display:flex;align-items:center;gap:7px;}'
            . '.mnc-lb-page-tabs{display:flex;gap:6px;flex-wrap:wrap;}'
            . '.mnc-lb-tab{background:rgba(255,255,255,.16);color:#fff !important;border:1px solid rgba(255,255,255,.32);padding:3px 10px;border-radius:4px;font-size:12px;font-weight:600;text-decoration:none !important;}'
            . '.mnc-lb-tab.is-active{background:#4ad660;color:#0e2215 !important;border-color:#7ce88d;}'
            . '.mnc-lb-searchbar{display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap;}'
            . '.mnc-lb-edit-box{background:var(--mnc-surface-alt,#f1f7f3);border:1px solid var(--mnc-primary,#2b7a40);border-radius:5px;padding:10px;margin-bottom:12px;}'
            . '.mnc-lb-arch-bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-top:4px;}'
            . '.mnc-lb-arch-tools{display:flex;align-items:center;gap:6px;flex-wrap:wrap;}'
            . '.mnc-lb-arch-item{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#d5e2da);border-left:3px solid var(--mnc-primary,#2b7a40);border-radius:4px;margin-bottom:8px;overflow:hidden;}'
            . '.mnc-lb-arch-meta{background:var(--mnc-surface-alt,#edf4ef);padding:5px 10px;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;border-bottom:1px solid var(--mnc-border,#dce8e0);font-size:12px;}'
            . '.mnc-lb-arch-right{display:inline-flex;align-items:center;gap:5px;}'
            . '.mnc-lb-arch-time{font-size:11.5px;opacity:.75;margin-right:4px;}'
            . '.mnc-lb-arch-body{padding:8px 10px;font-size:13px;word-break:break-word;}'
            . '.mnc-lb-act{display:inline-flex;align-items:center;justify-content:center;padding:2px;border:0;background:transparent;cursor:pointer;text-decoration:none !important;line-height:0;transition:transform .12s;}'
            . '.mnc-lb-act:hover{transform:scale(1.14);}'
            . '.mnc-lb-kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:14px;}'
            . '.mnc-lb-kpi{background:var(--mnc-surface-alt,#f4f8f5);border:1px solid var(--mnc-border,#d2e0d7);border-top:3px solid var(--mnc-primary,#2b7a40);border-radius:5px;padding:10px;text-align:center;}'
            . '.mnc-lb-kpi-v{font-size:1.3rem;font-weight:800;}'
            . '.mnc-lb-kpi-l{font-size:11.5px;opacity:.75;margin-top:2px;}'
            . '.mnc-lb-bar{background:var(--mnc-surface-alt,#e3ede7);height:8px;border-radius:99px;overflow:hidden;width:110px;display:inline-block;vertical-align:middle;}'
            . '.mnc-lb-bar span{display:block;height:100%;background:linear-gradient(90deg,#22c55e,#15803d);}'
            // Lightbox für [img]-Bilder
            . '#mncLbModal{display:none;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.8);align-items:center;justify-content:center;padding:20px;}'
            . '#mncLbModal.is-open{display:flex;}'
            . '#mncLbModal img{max-width:92vw;max-height:88vh;border-radius:6px;box-shadow:0 8px 32px rgba(0,0,0,.6);background:#fff;}'
            . '@media(max-width:1024px){.mnc-lb-box,.mnc-lb-form-wrap,.mnc-lb-field,.mnc-lb-sm-box,.mnc-lb-list{max-width:100% !important;width:100% !important;box-sizing:border-box;}.mnc-lb-field{font-size:14px;padding:7px 9px;}.mnc-lb-counter{font-size:12px;}.mnc-lb-send-btn{padding:6px 14px;font-size:13px;}}'
            . '</style>';
    }

    private static function frontendJs(): string
    {
        return '<div id="mncLbModal" role="dialog" aria-modal="true" aria-label="Bildvorschau"><img id="mncLbModalImg" src="" alt=""></div>'
            . '<script>(function(){'
            . 'if(window._mncLbInit)return;window._mncLbInit=true;'
            . 'var modal=document.getElementById("mncLbModal"),mImg=document.getElementById("mncLbModalImg");'
            . 'if(modal){modal.addEventListener("click",function(){modal.classList.remove("is-open");});document.addEventListener("keydown",function(e){if(e.key==="Escape")modal.classList.remove("is-open");});}'
            . 'function insTag(el,pre,post){if(!el)return;var s=el.selectionStart||0,e=el.selectionEnd||0,v=el.value;el.value=v.slice(0,s)+pre+v.slice(s,e)+post+v.slice(e);el.focus();el.dispatchEvent(new Event("input"));}'
            . 'document.querySelectorAll(".mnc-lb-box").forEach(function(box){'
            . '  var api=box.getAttribute("data-api-url")||"index.php?route=shoutbox-api";'
            . '  var csrf=box.getAttribute("data-csrf")||"",csrfF=box.getAttribute("data-csrf-field")||"_csrf_token";'
            . '  var mode=box.getAttribute("data-mode")||"box",zone=box.getAttribute("data-zone")||"left";'
            . '  var maxLen=parseInt(box.getAttribute("data-max-len")||"400",10);'
            . '  var refreshSec=parseInt(box.getAttribute("data-refresh")||"0",10);'
            . '  var formWrap=box.querySelector(".mnc-lb-form-wrap"),klappBtn=box.querySelector(".mnc-lb-klapp-btn");'
            . '  var form=box.querySelector(".mnc-lb-form"),inp=box.querySelector(".mnc-lb-input"),cnt=box.querySelector(".mnc-lb-counter");'
            . '  var statusEl=box.querySelector(".mnc-lb-status"),listEl=box.querySelector(".mnc-lb-list");'
            . '  function showMsg(txt,ok){if(!statusEl)return;statusEl.textContent=txt;statusEl.className="mnc-lb-status "+(ok?"is-ok":"is-err");statusEl.style.display="block";if(ok)setTimeout(function(){statusEl.style.display="none";},3500);}'
            . '  if(klappBtn&&formWrap){klappBtn.addEventListener("click",function(ev){ev.preventDefault();var open=formWrap.style.display!=="none";formWrap.style.display=open?"none":"block";klappBtn.setAttribute("aria-expanded",open?"false":"true");if(!open&&inp)inp.focus();});}'
            . '  if(inp&&cnt){inp.addEventListener("input",function(){var rem=Math.max(0,maxLen-inp.value.length);cnt.textContent=rem+" Zeichen";});}'
            . '  box.addEventListener("click",function(ev){'
            . '    var imgL=ev.target.closest(".mnc-lb-img-link");'
            . '    if(imgL&&modal&&mImg){ev.preventDefault();mImg.src=imgL.getAttribute("href")||"";modal.classList.add("is-open");return;}'
            . '    var bb=ev.target.closest(".mnc-lb-bb-btn");'
            . '    if(bb&&inp){var t=bb.getAttribute("data-bb");if(t==="url"){var u=prompt("Link-URL (https://...):","https://");if(u)insTag(inp,"[url="+u+"]","[/url]");}else if(t==="img"){var im=prompt("Bild-URL (https://...):","https://");if(im)insTag(inp,"[img]"+im,"[/img]");}else{insTag(inp,"["+t+"]","[/"+t+"]");}return;}'
            . '    var col=ev.target.closest(".mnc-lb-col-btn");'
            . '    if(col&&inp){insTag(inp,"[color="+col.getAttribute("data-color")+"]","[/color]");return;}'
            . '    var sm=ev.target.closest(".mnc-lb-sm-btn");'
            . '    if(sm&&inp){insTag(inp," "+sm.getAttribute("data-code")+" ","");return;}'
            . '    var smT=ev.target.closest(".mnc-lb-sm-toggle");'
            . '    if(smT){var dr=box.querySelector(".mnc-lb-sm-drawer");if(dr)dr.style.display=dr.style.display==="none"?"flex":"none";return;}'
            . '    var inf=ev.target.closest(".mnc-lb-info-btn");'
            . '    if(inf){ev.preventDefault();var id=inf.getAttribute("data-id");var pop=document.getElementById("mnc-lb-pop-"+id);if(pop){var vis=pop.style.display!=="none";box.querySelectorAll(".mnc-lb-popover").forEach(function(p){p.style.display="none";});pop.style.display=vis?"none":"block";}return;}'
            . '    var cls=ev.target.closest(".mnc-lb-pop-close");'
            . '    if(cls){ev.preventDefault();var p=cls.closest(".mnc-lb-popover");if(p)p.style.display="none";return;}'
            . '    var del=ev.target.closest(".mnc-lb-del-btn");'
            . '    if(del){ev.preventDefault();var did=del.getAttribute("data-id");if(!did||!confirm("Beitrag wirklich löschen?"))return;var fd=new FormData();fd.append(csrfF,csrf);fd.append("action","delete");fd.append("mode",mode);fd.append("zone",zone);fd.append("id",did);fetch(api,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json();}).then(function(d){if(d&&d.ok&&listEl){listEl.innerHTML=d.entries_html;box.setAttribute("data-last-id",String(d.last_id||0));box.setAttribute("data-total",String(d.total||0));}else if(d&&d.error){showMsg(d.error,false);}}).catch(function(){});return;}'
            . '  });'
            . '  if(form){form.addEventListener("submit",function(ev){'
            . '    ev.preventDefault();var fd=new FormData(form);fd.set("action","post");fd.set("mode",mode);fd.set("zone",zone);if(!fd.has(csrfF))fd.append(csrfF,csrf);'
            . '    fetch(api,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json();}).then(function(d){'
            . '      if(d&&d.math_question){var mq=box.querySelector(".mnc-lb-math-q");if(mq)mq.textContent=d.math_question;}'
            . '      if(d&&d.ok){if(inp){inp.value="";if(cnt)cnt.textContent=maxLen+" Zeichen";}if(listEl&&typeof d.entries_html==="string"){listEl.innerHTML=d.entries_html;}box.setAttribute("data-last-id",String(d.last_id||0));box.setAttribute("data-total",String(d.total||0));showMsg(d.pending?"Beitrag gespeichert – wartet auf Freischaltung.":"Beitrag eingetragen.",true);if(formWrap&&box.getAttribute("data-klapp")==="1"){formWrap.style.display="none";if(klappBtn)klappBtn.setAttribute("aria-expanded","false");}}else{showMsg((d&&d.error)||"Fehler beim Senden.",false);}'
            . '    }).catch(function(){form.submit();});'
            . '  });}'
            . '  if(refreshSec>=5&&listEl){setInterval(function(){if(document.hidden)return;var lid=box.getAttribute("data-last-id")||"0",tot=box.getAttribute("data-total")||"-1";fetch(api+"&action=list&mode="+encodeURIComponent(mode)+"&zone="+encodeURIComponent(zone)+"&after_id="+encodeURIComponent(lid)+"&known_total="+encodeURIComponent(tot),{credentials:"same-origin"}).then(function(r){return r.json();}).then(function(d){if(d&&d.ok&&d.changed&&typeof d.entries_html==="string"){listEl.innerHTML=d.entries_html;box.setAttribute("data-last-id",String(d.last_id||0));box.setAttribute("data-total",String(d.total||0));}}).catch(function(){});},refreshSec*1000);}'
            . '  if(box.getAttribute("data-scroll")==="1"&&listEl){var paused=false,dir=box.getAttribute("data-scroll-dir")==="up"?1:-1,spd=Math.max(1,parseInt(box.getAttribute("data-scroll-speed")||"4",10));listEl.addEventListener("mouseenter",function(){paused=true;});listEl.addEventListener("mouseleave",function(){paused=false;});setInterval(function(){if(paused||listEl.scrollHeight<=listEl.clientHeight)return;listEl.scrollTop+=dir;if(dir>0&&listEl.scrollTop+listEl.clientHeight>=listEl.scrollHeight-1)listEl.scrollTop=0;if(dir<0&&listEl.scrollTop<=0)listEl.scrollTop=listEl.scrollHeight;},Math.max(20,Math.round(180/spd)));}'
            . '});'
            . '})();</script>';
    }
}
