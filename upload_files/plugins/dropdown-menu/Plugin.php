<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\DropdownMenu;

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

/**
 * 1-Klick-AddOn #2: 3-Ebenen-Dropdown-Navigationsleiste + ACP-Baumverwaltung (Hook: layout.after_header).
 *
 * 100 % Clean-Room, arbeitet direkt auf der Core-Tabelle mnc_nav_items (menu_zone = 'top'),
 * damit Pflege automatisch für alle 11 Standardstyles UND MyNextGaming V3 (Dunkel/Hell) gilt.
 */
final class Plugin implements PluginInterface
{
    private const string CONFIG_GROUP = 'plugin_dropdown_menu';

    /** @var list<string> */
    private const array ALLOWED_MODES = ['dropdown', 'both', 'classic'];

    /** @var array<int, bool> */
    private static array $stylesInjectedFor = [];

    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.dropdown_menu', 'Dropdown-Menüleiste & Baumstruktur verwalten');
        $manager->registerAdminMenu('navigation', 'dropdown-menu', 'Dropdown-Menü', 'compass', 'plugin.dropdown_menu', 22);
        $manager->adminRouter()->add(
            'dropdown-menu',
            fn(Request $r, AdminApp $admin): Response => $this->handleAdmin($r, $admin),
            ['GET', 'POST'],
            'plugin.dropdown_menu'
        );

        $manager->events()->listen('layout.after_header', static function (string $html, array $ctx): string {
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App) {
                return $html;
            }
            $mode = self::resolveMode($app->config());
            if ($mode === 'classic') {
                return $html;
            }
            $activeTheme = (string)($ctx['theme'] ?? $app->resolvedTheme());
            // In MyNextGaming V3 (Dunkel & Hell) bleibt die eingebaute grüne Navigationsleiste unberührt,
            // sofern im ACP nicht ausdrücklich „Auch in Themes mit eigener Leiste erzwingen“ aktiv ist.
            if ($activeTheme === 'mynextgaming' && !$app->config()->getBool('plug_ddm_force_all_themes', false)) {
                return $html;
            }
            return $html . self::renderMenuBar($app, $mode);
        }, 10);
    }

    public function install(Database $db, Config $config): void
    {
        foreach (self::defaultSettings() as $k => $v) {
            if ($config->get($k, null) === null) {
                $config->save($db, $k, $v, self::CONFIG_GROUP);
            }
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->delete('config', ['group_name' => self::CONFIG_GROUP]);
    }

    /** @return array<string, mixed> */
    private static function defaultSettings(): array
    {
        return [
            'plug_ddm_mode' => 'dropdown',
            'plug_ddm_show_search' => false,
            'plug_ddm_placeholder' => 'Portal durchsuchen…',
            'plug_ddm_hide_default_nav' => true,
            'plug_ddm_force_all_themes' => false,
        ];
    }

    private static function resolveMode(Config $cfg): string
    {
        $mode = $cfg->getString('plug_ddm_mode', '');
        if (in_array($mode, self::ALLOWED_MODES, true)) {
            return $mode;
        }
        return $cfg->getBool('plug_ddm_hide_default_nav', true) ? 'dropdown' : 'both';
    }

    private static function renderStylesOnce(App $app): string
    {
        $id = spl_object_id($app);
        if (!empty(self::$stylesInjectedFor[$id])) {
            return '';
        }
        self::$stylesInjectedFor[$id] = true;

        return '<style id="mnc-ddm-styles">'
            . '.mnc-addon-ddm{position:relative;z-index:35;background:var(--mnc-nav-bg,#1b2e30);border-bottom:2px solid var(--mnc-primary,#0f6b70);padding:0 10px;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:6px 12px;min-height:36px;font-size:12.5px;}'
            . '.mnc-addon-ddm.has-search{justify-content:space-between;}'
            . '.mnc-ddm-wrap{flex:0 1 auto;min-width:0;display:flex;justify-content:center;}'
            . '.mnc-addon-ddm.has-search .mnc-ddm-wrap{flex:1 1 auto;justify-content:flex-start;}'
            . '.mnc-ddm-mobbtn{display:none;align-items:center;gap:6px;padding:6px 11px;margin:4px 0;border-radius:6px;border:1px solid rgba(255,255,255,0.26);background:rgba(255,255,255,0.12);color:#ffffff;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;}'
            . '.mnc-ddm-list{list-style:none;margin:0;padding:0;display:flex;flex-wrap:nowrap;align-items:stretch;justify-content:center;gap:0;}'
            . '.mnc-ddm-item{position:relative;display:flex;align-items:stretch;}'
            . '.mnc-ddm-list>.mnc-ddm-item+.mnc-ddm-item{border-left:1px solid rgba(255,255,255,0.14);}'
            . '.mnc-ddm-item>a{display:inline-flex;align-items:center;gap:5px;padding:8px 11px;color:#f8fafc;text-decoration:none;font-weight:600;font-size:12.5px;line-height:18px;letter-spacing:0.01em;white-space:nowrap;border-radius:0;transition:background .15s ease,color .15s ease;}'
            . '.mnc-ddm-item:hover>a,.mnc-ddm-item:focus-within>a,.mnc-ddm-item.is-open>a{background:rgba(255,255,255,0.15);color:#ffffff;text-decoration:none;}'
            . '.mnc-ddm-item.has-sub>a .mnc-ddm-chev{display:inline-block;width:5px;height:5px;font-size:0;margin-top:-2px;border-right:1.5px solid currentColor;border-bottom:1.5px solid currentColor;transform:rotate(45deg);opacity:0.82;flex-shrink:0;}'
            . '.mnc-ddm-chev{font-size:10px;opacity:0.85;}'
            . '.mnc-ddm-sub{display:none;position:absolute;top:100%;left:0;min-width:195px;list-style:none;margin:0;padding:5px 0;background:var(--mnc-nav-bg,#1b2e30);border:1px solid rgba(255,255,255,0.18);border-top:2px solid var(--mnc-primary,#0f6b70);border-radius:0 0 8px 8px;box-shadow:0 12px 26px rgba(0,0,0,0.34);z-index:50;}'
            . '.mnc-ddm-item:hover>.mnc-ddm-sub,.mnc-ddm-item:focus-within>.mnc-ddm-sub,.mnc-ddm-item.is-open>.mnc-ddm-sub{display:block;}'
            . '.mnc-ddm-sub li{position:relative;}'
            . '.mnc-ddm-sub a{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:7px 13px;color:#e2e8f0;text-decoration:none;font-size:12.5px;font-weight:600;white-space:nowrap;transition:background .14s ease,color .14s ease;}'
            . '.mnc-ddm-sub li:hover>a,.mnc-ddm-sub li:focus-within>a,.mnc-ddm-sub li.is-open>a{background:rgba(255,255,255,0.15);color:#ffffff;text-decoration:none;}'
            . '.mnc-ddm-fly{display:none;position:absolute;top:-5px;left:100%;min-width:190px;list-style:none;margin:0;padding:5px 0;background:var(--mnc-nav-bg,#162527);border:1px solid rgba(255,255,255,0.2);border-left:2px solid var(--mnc-primary,#0f6b70);border-radius:0 8px 8px 8px;box-shadow:0 12px 28px rgba(0,0,0,0.38);z-index:60;}'
            . '.mnc-ddm-sub li:hover>.mnc-ddm-fly,.mnc-ddm-sub li:focus-within>.mnc-ddm-fly,.mnc-ddm-sub li.is-open>.mnc-ddm-fly{display:block;}'
            . '.mnc-ddm-search{display:flex;align-items:center;gap:4px;margin:4px 0;}'
            . '.mnc-ddm-search input{padding:4px 9px;border:1px solid rgba(255,255,255,0.28);border-radius:5px;background:rgba(255,255,255,0.13);color:#ffffff;font:inherit;font-size:12px;width:165px;}'
            . '.mnc-ddm-search input::placeholder{color:rgba(255,255,255,0.74);}'
            . '.mnc-ddm-search button{padding:4px 8px;border:0;border-radius:5px;background:var(--mnc-primary,#0f6b70);color:#ffffff;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;}'
            . '.mnc-ddm-search button:hover{background:var(--mnc-primary-hover,#0a4e52);}'
            . '@media (max-width:760px){'
            . '.mnc-addon-ddm{padding:4px 10px;}'
            . '.mnc-ddm-mobbtn{display:inline-flex;}'
            . '.mnc-ddm-wrap{width:100%;order:3;display:none;}'
            . '.mnc-addon-ddm.is-mob-open .mnc-ddm-wrap{display:block;}'
            . '.mnc-ddm-list{flex-direction:column;align-items:stretch;padding-bottom:6px;}'
            . '.mnc-ddm-item>a{width:100%;box-sizing:border-box;justify-content:space-between;border-radius:5px;}'
            . '.mnc-ddm-sub,.mnc-ddm-fly{position:static;box-shadow:none;border-radius:5px;margin:2px 0 4px 12px;border:1px solid rgba(255,255,255,0.12);}'
            . '.mnc-ddm-search{order:2;}'
            . '.mnc-ddm-search input{width:130px;}'
            . '}'
            . '</style>';
    }

    private static function renderMenuBar(App $app, string $mode): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $cfg = $app->config();
        $showSearch = $cfg->getBool('plug_ddm_show_search', false);
        $placeholder = trim($cfg->getString('plug_ddm_placeholder', 'Portal durchsuchen…'));
        if ($placeholder === '') {
            $placeholder = 'Portal durchsuchen…';
        }

        $nodes = $app->navigation()->getMenuTree('top', $app->permissions(), $app->auth()->user(), true);
        if ($nodes === []) {
            $nodes = [
                ['title' => 'Startseite', 'url' => 'index.php?route=home', 'open_new_tab' => 0, 'children' => []],
                ['title' => 'News', 'url' => 'index.php?route=news', 'open_new_tab' => 0, 'children' => []],
                ['title' => 'Forum', 'url' => 'index.php?route=forum', 'open_new_tab' => 0, 'children' => []],
                ['title' => 'Downloads', 'url' => 'index.php?route=downloads', 'open_new_tab' => 0, 'children' => []],
                ['title' => 'Mitglieder', 'url' => 'index.php?route=members', 'open_new_tab' => 0, 'children' => []],
                ['title' => 'Kontakt', 'url' => 'index.php?route=contact', 'open_new_tab' => 0, 'children' => []],
            ];
        }

        $renderLevel = static function (array $list, int $lvl) use (&$renderLevel, $e): string {
            $cls = $lvl === 1 ? 'mnc-ddm-list mnc-dropdown-bar' : ($lvl === 2 ? 'mnc-ddm-sub mnc-submenu' : 'mnc-ddm-fly mnc-submenu');
            $out = '<ul class="' . $cls . '">';
            foreach ($list as $n) {
                $kids = is_array($n['children'] ?? null) ? $n['children'] : [];
                $hasKids = $kids !== [];
                $rawUrl = trim((string)($n['url'] ?? ''));
                $href = ($rawUrl === '' || $rawUrl === '#') ? '#' : $rawUrl;
                $tgt = (!empty($n['open_new_tab']) && $href !== '#') ? ' target="_blank" rel="noopener noreferrer"' : '';
                $arr = $hasKids
                    ? ($lvl === 1 ? ' <span class="mnc-ddm-chev" aria-hidden="true">&#9662;</span>' : ' <span class="mnc-ddm-chev" aria-hidden="true">&#9656;</span>')
                    : '';
                $liClass = ($lvl === 1 ? 'mnc-ddm-item mnc-dropdown-item' : 'mnc-dropdown-item') . ($hasKids ? ' has-sub' : '');
                $onClick = ($href === '#' && $hasKids)
                    ? ' onclick="this.parentElement.classList.toggle(\'is-open\');return false;"'
                    : '';

                $out .= '<li class="' . $liClass . '">'
                    . '<a href="' . $e($href) . '"' . $tgt . $onClick . '>'
                    . '<span>' . $e((string)$n['title']) . '</span>' . $arr . '</a>';
                if ($hasKids && $lvl < 3) {
                    $out .= $renderLevel($kids, $lvl + 1);
                }
                $out .= '</li>';
            }
            return $out . '</ul>';
        };

        $searchHtml = '';
        if ($showSearch) {
            $searchHtml = '<form method="get" action="index.php" class="mnc-ddm-search" role="search">'
                . '<input type="hidden" name="route" value="search">'
                . '<input type="search" name="q" placeholder="' . $e($placeholder) . '" aria-label="Portal durchsuchen">'
                . '<button type="submit" aria-label="Suchen">' . Icons::svg('search', 14) . '</button>'
                . '</form>';
        }

        $hideCss = ($mode === 'dropdown')
            ? '<style id="mnc-ddm-hide-core">.mnc-classic-topnav{display:none!important;}</style>'
            : '';

        return self::renderStylesOnce($app)
            . $hideCss
            . '<nav class="mnc-addon-ddm' . ($showSearch ? ' has-search' : '') . '" id="mncDropdownNav" aria-label="Erweiterte 3-Ebenen-Navigation">'
            . '<button type="button" class="mnc-ddm-mobbtn" aria-expanded="false" aria-controls="mncDropdownWrap" onclick="var n=document.getElementById(\'mncDropdownNav\');if(n){var o=n.classList.toggle(\'is-mob-open\');this.setAttribute(\'aria-expanded\',o?\'true\':\'false\');}">'
            . Icons::svg('compass', 15) . ' <span>Menü</span></button>'
            . '<div class="mnc-ddm-wrap" id="mncDropdownWrap">' . $renderLevel($nodes, 1) . '</div>'
            . $searchHtml
            . '</nav>';
    }

    // --- ACP-3-Ebenen-Baumverwaltung ---

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function fetchTopItemsById(Database $db): array
    {
        $rows = $db->fetchAll(
            'SELECT * FROM ' . $db->table('nav_items') . " WHERE menu_zone = 'top' ORDER BY sorting ASC, id ASC"
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['id']] = $r;
        }
        return $map;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, list<array<string, mixed>>>
     */
    private static function groupByParent(array $items): array
    {
        $byParent = [];
        foreach ($items as $item) {
            $pid = (int)$item['parent_id'];
            if ($pid > 0 && !isset($items[$pid])) {
                $pid = 0;
            }
            $byParent[$pid][] = $item;
        }
        return $byParent;
    }

    /** @param array<int, array<string, mixed>> $items */
    private static function getDepth(array $items, int $id): int
    {
        $depth = 0;
        $cur = $id;
        $guard = 0;
        while ($cur > 0 && isset($items[$cur]) && $guard < 10) {
            $depth++;
            $cur = (int)$items[$cur]['parent_id'];
            $guard++;
        }
        return $depth;
    }

    /** @param array<int, list<array<string, mixed>>> $byParent */
    private static function getSubtreeDepth(array $byParent, int $id): int
    {
        if (empty($byParent[$id])) {
            return 0;
        }
        $max = 0;
        foreach ($byParent[$id] as $child) {
            $cd = 1 + self::getSubtreeDepth($byParent, (int)$child['id']);
            if ($cd > $max) {
                $max = $cd;
            }
        }
        return $max;
    }

    /**
     * @param array<int, list<array<string, mixed>>> $byParent
     * @return list<int>
     */
    private static function collectDescendants(array $byParent, int $id): array
    {
        $ids = [];
        if (empty($byParent[$id])) {
            return $ids;
        }
        foreach ($byParent[$id] as $child) {
            $cid = (int)$child['id'];
            $ids[] = $cid;
            foreach (self::collectDescendants($byParent, $cid) as $subId) {
                $ids[] = $subId;
            }
        }
        return $ids;
    }

    private static function normalizeSiblings(Database $db, int $parentId): void
    {
        $rows = $db->fetchAll(
            'SELECT id FROM ' . $db->table('nav_items') . " WHERE menu_zone = 'top' AND parent_id = ? ORDER BY sorting ASC, id ASC",
            [$parentId]
        );
        $pos = 1;
        foreach ($rows as $r) {
            $db->update('nav_items', ['sorting' => $pos], ['id' => (int)$r['id']]);
            $pos++;
        }
    }

    private static function sanitizeMenuUrl(string $raw): string
    {
        $u = trim($raw);
        if ($u === '' || $u === '#') {
            return '#';
        }
        if (preg_match('/^\s*(javascript|vbscript|data)\s*:/i', $u)) {
            return '#';
        }
        $clean = Security::sanitizeUrl($u, true);
        return $clean !== '' ? $clean : '#';
    }

    private function handleAdmin(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $cfg = $app->config();
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        // Rollenliste dynamisch aus Core-Rollen laden
        $rolesMap = ['guest' => 'Gast (alle Besucher)'];
        foreach ($app->roles()->all() as $slug => $rInfo) {
            $rolesMap[$slug] = (string)$rInfo['label'];
        }

        if ($request->isPost()) {
            $action = $request->postString('ddm_action', 'save_settings');

            if ($action === 'reset_settings') {
                foreach (self::defaultSettings() as $k => $v) {
                    $cfg->save($db, $k, $v, self::CONFIG_GROUP);
                }
                Session::flash('success', 'Anzeige-Einstellungen des Dropdown-Menüs wurden auf Standard zurückgesetzt.');
                return Response::redirect('index.php?route=dropdown-menu');
            }

            if ($action === 'save_settings') {
                $mode = $request->postString('plug_ddm_mode', 'dropdown');
                if (!in_array($mode, self::ALLOWED_MODES, true)) {
                    $mode = 'dropdown';
                }
                $cfg->save($db, 'plug_ddm_mode', $mode, self::CONFIG_GROUP);
                $cfg->save($db, 'plug_ddm_hide_default_nav', $mode === 'dropdown', self::CONFIG_GROUP);
                $cfg->save($db, 'plug_ddm_show_search', $request->postBool('plug_ddm_show_search'), self::CONFIG_GROUP);
                $cfg->save($db, 'plug_ddm_placeholder', mb_substr(trim($request->postString('plug_ddm_placeholder', 'Portal durchsuchen…')), 0, 80), self::CONFIG_GROUP);
                $cfg->save($db, 'plug_ddm_force_all_themes', $request->postBool('plug_ddm_force_all_themes'), self::CONFIG_GROUP);
                Session::flash('success', 'Anzeige-Modus & Portalsuche des Dropdown-Menüs wurden gespeichert.');
                return Response::redirect('index.php?route=dropdown-menu');
            }

            if ($action === 'save_item') {
                $allItems = self::fetchTopItemsById($db);
                $byParent = self::groupByParent($allItems);

                $editId = $request->postInt('dd_id', 0);
                $parentId = $request->postInt('dd_parent', 0);
                $title = mb_substr(trim($request->postString('dd_title')), 0, 100);
                $url = self::sanitizeMenuUrl($request->postString('dd_link'));
                $openNewTab = $request->postBool('dd_target') ? 1 : 0;
                $minRole = $request->postString('dd_rights', 'guest');
                if (!isset($rolesMap[$minRole])) {
                    $minRole = 'guest';
                }
                $isActive = $request->postBool('dd_status') ? 1 : 0;
                $order = $request->postInt('dd_order', 0);

                if ($title === '') {
                    Session::flash('danger', 'Bitte einen Titel für den Menüpunkt angeben.');
                    return Response::redirect('index.php?route=dropdown-menu&edit=' . ($editId > 0 ? $editId : 'new') . '&parent=' . $parentId);
                }

                if ($parentId > 0 && !isset($allItems[$parentId])) {
                    $parentId = 0;
                }

                // Zyklus- & 3-Ebenen-Tiefenschutz
                if ($editId > 0 && isset($allItems[$editId])) {
                    $desc = self::collectDescendants($byParent, $editId);
                    if ($parentId === $editId || in_array($parentId, $desc, true)) {
                        $parentId = (int)$allItems[$editId]['parent_id'];
                    }
                    $parentDepth = $parentId > 0 ? self::getDepth($allItems, $parentId) : 0;
                    $subDepth = self::getSubtreeDepth($byParent, $editId);
                    if (($parentDepth + 1 + $subDepth) > 3) {
                        Session::flash('danger', 'Maximal 3 Ebenen möglich. Bitte einen passenden übergeordneten Eintrag wählen.');
                        return Response::redirect('index.php?route=dropdown-menu&edit=' . $editId);
                    }
                } else {
                    $parentDepth = $parentId > 0 ? self::getDepth($allItems, $parentId) : 0;
                    if (($parentDepth + 1) > 3) {
                        Session::flash('danger', 'Maximal 3 Ebenen möglich. Unter einem Ebene-3-Eintrag können keine weiteren Unterpunkte angelegt werden.');
                        return Response::redirect('index.php?route=dropdown-menu&edit=new');
                    }
                }

                if ($order <= 0) {
                    $maxSort = (int)$db->fetchValue(
                        'SELECT COALESCE(MAX(sorting), 0) FROM ' . $db->table('nav_items') . " WHERE menu_zone = 'top' AND parent_id = ?",
                        [$parentId]
                    );
                    $order = $maxSort + 1;
                }

                if ($editId > 0 && isset($allItems[$editId])) {
                    $oldParent = (int)$allItems[$editId]['parent_id'];
                    $db->update('nav_items', [
                        'parent_id' => $parentId,
                        'title' => $title,
                        'url' => $url,
                        'open_new_tab' => $openNewTab,
                        'min_role' => $minRole,
                        'is_active' => $isActive,
                        'sorting' => $order,
                    ], ['id' => $editId]);
                    if ($oldParent !== $parentId) {
                        self::normalizeSiblings($db, $oldParent);
                    }
                    self::normalizeSiblings($db, $parentId);
                    Session::flash('success', 'Menüpunkt „' . $title . '“ wurde gespeichert.');
                } else {
                    $db->insert('nav_items', [
                        'parent_id' => $parentId,
                        'menu_zone' => 'top',
                        'title' => $title,
                        'url' => $url,
                        'open_new_tab' => $openNewTab,
                        'min_role' => $minRole,
                        'is_active' => $isActive,
                        'sorting' => $order,
                    ]);
                    self::normalizeSiblings($db, $parentId);
                    Session::flash('success', 'Neuer Menüpunkt „' . $title . '“ wurde angelegt.');
                }
                return Response::redirect('index.php?route=dropdown-menu');
            }

            if (in_array($action, ['up', 'down', 'toggle', 'delete'], true)) {
                $itemId = $request->postInt('dd_item_id', 0);
                $allItems = self::fetchTopItemsById($db);
                if ($itemId > 0 && isset($allItems[$itemId])) {
                    $cur = $allItems[$itemId];
                    $parentId = (int)$cur['parent_id'];

                    if ($action === 'toggle') {
                        $newState = !empty($cur['is_active']) ? 0 : 1;
                        $db->update('nav_items', ['is_active' => $newState], ['id' => $itemId]);
                        Session::flash('success', $newState ? 'Menüpunkt wurde aktiviert.' : 'Menüpunkt wurde gesperrt.');
                    } elseif ($action === 'delete') {
                        $byParent = self::groupByParent($allItems);
                        $toDel = self::collectDescendants($byParent, $itemId);
                        $toDel[] = $itemId;
                        foreach (array_unique($toDel) as $delId) {
                            $db->delete('nav_items', ['id' => (int)$delId]);
                        }
                        self::normalizeSiblings($db, $parentId);
                        Session::flash('warning', 'Menüpunkt (inkl. eventueller Unterpunkte) wurde gelöscht.');
                    } elseif ($action === 'up' || $action === 'down') {
                        self::normalizeSiblings($db, $parentId);
                        $siblings = $db->fetchAll(
                            'SELECT id, sorting FROM ' . $db->table('nav_items') . " WHERE menu_zone = 'top' AND parent_id = ? ORDER BY sorting ASC, id ASC",
                            [$parentId]
                        );
                        $idx = -1;
                        foreach ($siblings as $k => $s) {
                            if ((int)$s['id'] === $itemId) {
                                $idx = $k;
                                break;
                            }
                        }
                        $swapIdx = $action === 'up' ? $idx - 1 : $idx + 1;
                        if ($idx >= 0 && isset($siblings[$swapIdx])) {
                            $db->update('nav_items', ['sorting' => (int)$siblings[$swapIdx]['sorting']], ['id' => (int)$siblings[$idx]['id']]);
                            $db->update('nav_items', ['sorting' => (int)$siblings[$idx]['sorting']], ['id' => (int)$siblings[$swapIdx]['id']]);
                        }
                    }
                }
                return Response::redirect('index.php?route=dropdown-menu');
            }
        }

        // Ansicht aufbauen
        $allItems = self::fetchTopItemsById($db);
        $byParent = self::groupByParent($allItems);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $editParam = $request->getString('edit', '');
        $editId = ($editParam !== '' && $editParam !== 'new') ? (int)$editParam : 0;
        $isEditing = $editId > 0 && isset($allItems[$editId]);

        if ($isEditing) {
            $formItem = $allItems[$editId];
            $formHeadline = 'Menüpunkt bearbeiten: ' . (string)$formItem['title'];
            $forbiddenParents = self::collectDescendants($byParent, $editId);
            $forbiddenParents[] = $editId;
            $subDepth = self::getSubtreeDepth($byParent, $editId);
        } else {
            $preParent = $request->getInt('parent', 0);
            if ($preParent > 0 && (!isset($allItems[$preParent]) || self::getDepth($allItems, $preParent) >= 3)) {
                $preParent = 0;
            }
            $formItem = [
                'id' => 0,
                'parent_id' => $preParent,
                'title' => '',
                'url' => '',
                'open_new_tab' => 0,
                'min_role' => 'guest',
                'is_active' => 1,
                'sorting' => isset($byParent[$preParent]) ? count($byParent[$preParent]) + 1 : 1,
            ];
            $formHeadline = $preParent > 0
                ? 'Neuen Unterpunkt anlegen (unter „' . (string)$allItems[$preParent]['title'] . '“)'
                : 'Neuen Menüpunkt anlegen';
            $forbiddenParents = [];
            $subDepth = 0;
        }

        // Eltern-Dropdown (strikter 3-Ebenen- & Zyklusschutz)
        $selParent = (int)$formItem['parent_id'];
        $parentOptions = '<option value="0"' . ($selParent === 0 ? ' selected' : '') . '>-- Hauptleiste (Ebene 1) --</option>';
        if (($subDepth + 2) <= 3 && !empty($byParent[0])) {
            foreach ($byParent[0] as $l1) {
                $l1Id = (int)$l1['id'];
                if (in_array($l1Id, $forbiddenParents, true)) {
                    continue;
                }
                $parentOptions .= '<option value="' . $l1Id . '"' . ($selParent === $l1Id ? ' selected' : '') . '>[E1] ' . $e((string)$l1['title']) . ' &rarr; als Ebene 2</option>';
                if (($subDepth + 3) <= 3 && !empty($byParent[$l1Id])) {
                    foreach ($byParent[$l1Id] as $l2) {
                        $l2Id = (int)$l2['id'];
                        if (in_array($l2Id, $forbiddenParents, true)) {
                            continue;
                        }
                        $parentOptions .= '<option value="' . $l2Id . '"' . ($selParent === $l2Id ? ' selected' : '') . '>&nbsp;&nbsp;&#8627; [E2] ' . $e((string)$l2['title']) . ' &rarr; als Ebene 3</option>';
                    }
                }
            }
        }

        $roleOptions = '';
        foreach ($rolesMap as $rSlug => $rLabel) {
            $roleOptions .= '<option value="' . $e($rSlug) . '"' . ((string)$formItem['min_role'] === $rSlug ? ' selected' : '') . '>' . $e($rLabel) . '</option>';
        }

        // Baumzeilen rendern
        $icoUp = Icons::svg('arrow-up', 14);
        $icoDown = '<span style="display:inline-flex;transform:rotate(180deg);">' . Icons::svg('arrow-up', 14) . '</span>';
        $icoEdit = Icons::svg('edit', 14);
        $icoTrash = Icons::svg('trash', 14);
        $icoCheck = Icons::svg('check', 13);
        $icoLock = Icons::svg('lock', 13);

        $renderRow = static function (array $item, int $level, int $sibIdx, int $sibCount) use ($e, $csrf, $rolesMap, $icoUp, $icoDown, $icoEdit, $icoTrash, $icoCheck, $icoLock): string {
            $id = (int)$item['id'];
            $title = $e((string)$item['title']);
            $rawUrl = trim((string)$item['url']);
            $isActive = !empty($item['is_active']);
            $newTab = !empty($item['open_new_tab']);
            $roleLabel = $e($rolesMap[(string)$item['min_role']] ?? (string)$item['min_role']);
            $sort = (int)$item['sorting'];

            if ($level === 1) {
                $indent = '';
                $badge = '<span class="mnc-ddm-lvl is-l1">E1</span>';
                $titleHtml = '<strong>' . $title . '</strong>';
                $subBtn = '<a class="mnc-ddm-subbtn" href="index.php?route=dropdown-menu&amp;edit=new&amp;parent=' . $id . '#ddm-item-form" title="Unterpunkt (Ebene 2) anlegen">+ E2</a>';
            } elseif ($level === 2) {
                $indent = '<span class="mnc-ddm-ind2">&#8627;</span>';
                $badge = '<span class="mnc-ddm-lvl is-l2">E2</span>';
                $titleHtml = $title;
                $subBtn = '<a class="mnc-ddm-subbtn" href="index.php?route=dropdown-menu&amp;edit=new&amp;parent=' . $id . '#ddm-item-form" title="Flyout-Unterpunkt (Ebene 3) anlegen">+ E3</a>';
            } else {
                $indent = '<span class="mnc-ddm-ind3">&#8627;&#8627;</span>';
                $badge = '<span class="mnc-ddm-lvl is-l3">E3</span>';
                $titleHtml = $title;
                $subBtn = '<span class="mnc-muted" style="padding:0 7px;">&mdash;</span>';
            }

            $urlDisplay = ($rawUrl === '' || $rawUrl === '#')
                ? '<span class="mnc-muted">(Gruppentitel)</span>'
                : '<code>' . $e($rawUrl) . '</code>' . ($newTab ? ' <span class="mnc-muted">(_blank)</span>' : '');

            $statusBadge = $isActive
                ? '<span class="mnc-ddm-st is-ok">' . $icoCheck . ' Aktiv</span>'
                : '<span class="mnc-ddm-st is-off">' . $icoLock . ' Gesperrt</span>';

            $btnUp = $sibIdx > 0
                ? '<form method="post" action="index.php?route=dropdown-menu" style="display:inline;margin:0;">' . $csrf
                    . '<input type="hidden" name="ddm_action" value="up"><input type="hidden" name="dd_item_id" value="' . $id . '">'
                    . '<button type="submit" class="mnc-acp-icobtn" title="Nach oben" aria-label="Nach oben">' . $icoUp . '</button></form>'
                : '<span class="mnc-acp-icobtn" style="opacity:0.35;pointer-events:none;">' . $icoUp . '</span>';

            $btnDown = $sibIdx < ($sibCount - 1)
                ? '<form method="post" action="index.php?route=dropdown-menu" style="display:inline;margin:0;">' . $csrf
                    . '<input type="hidden" name="ddm_action" value="down"><input type="hidden" name="dd_item_id" value="' . $id . '">'
                    . '<button type="submit" class="mnc-acp-icobtn" title="Nach unten" aria-label="Nach unten">' . $icoDown . '</button></form>'
                : '<span class="mnc-acp-icobtn" style="opacity:0.35;pointer-events:none;">' . $icoDown . '</span>';

            $btnToggle = '<form method="post" action="index.php?route=dropdown-menu" style="display:inline;margin:0;">' . $csrf
                . '<input type="hidden" name="ddm_action" value="toggle"><input type="hidden" name="dd_item_id" value="' . $id . '">'
                . '<button type="submit" class="mnc-acp-icobtn" title="' . ($isActive ? 'Sperren' : 'Aktivieren') . '">'
                . ($isActive ? $icoLock : $icoCheck) . '</button></form>';

            $btnEdit = '<a class="mnc-acp-icobtn" href="index.php?route=dropdown-menu&amp;edit=' . $id . '#ddm-item-form" title="Bearbeiten">' . $icoEdit . '</a>';

            $confirmTxt = $level < 3
                ? 'Menüpunkt und alle darunterliegenden Unterpunkte wirklich löschen?'
                : 'Diesen Menüpunkt wirklich löschen?';
            $btnDel = '<form method="post" action="index.php?route=dropdown-menu" style="display:inline;margin:0;" onsubmit="return confirm(\'' . $confirmTxt . '\');">' . $csrf
                . '<input type="hidden" name="ddm_action" value="delete"><input type="hidden" name="dd_item_id" value="' . $id . '">'
                . '<button type="submit" class="mnc-acp-icobtn is-del" title="Löschen">' . $icoTrash . '</button></form>';

            return '<tr>'
                . '<td style="white-space:nowrap;">' . $indent . $badge . $titleHtml . '</td>'
                . '<td style="word-break:break-all;">' . $urlDisplay . '</td>'
                . '<td style="white-space:nowrap;">' . $roleLabel . '</td>'
                . '<td style="white-space:nowrap;">' . $statusBadge . '</td>'
                . '<td style="text-align:center;">' . $sort . '</td>'
                . '<td style="text-align:right;white-space:nowrap;"><span class="mnc-ddm-acts">' . $subBtn . $btnUp . $btnDown . $btnToggle . $btnEdit . $btnDel . '</span></td>'
                . '</tr>';
        };

        $treeRows = '';
        if (!empty($byParent[0])) {
            $c1 = count($byParent[0]);
            foreach ($byParent[0] as $i1 => $l1) {
                $treeRows .= $renderRow($l1, 1, $i1, $c1);
                $l1Id = (int)$l1['id'];
                if (!empty($byParent[$l1Id])) {
                    $c2 = count($byParent[$l1Id]);
                    foreach ($byParent[$l1Id] as $i2 => $l2) {
                        $treeRows .= $renderRow($l2, 2, $i2, $c2);
                        $l2Id = (int)$l2['id'];
                        if (!empty($byParent[$l2Id])) {
                            $c3 = count($byParent[$l2Id]);
                            foreach ($byParent[$l2Id] as $i3 => $l3) {
                                $treeRows .= $renderRow($l3, 3, $i3, $c3);
                            }
                        }
                    }
                }
            }
        } else {
            $treeRows = '<tr><td colspan="6" style="text-align:center;padding:16px;" class="mnc-muted">Noch keine Top-Menüpunkte vorhanden. Lege rechts deinen ersten Hauptpunkt (Ebene 1) an.</td></tr>';
        }

        $mode = self::resolveMode($cfg);
        $showSearch = $cfg->getBool('plug_ddm_show_search', false);
        $placeholder = $cfg->getString('plug_ddm_placeholder', 'Portal durchsuchen…');
        $forceAll = $cfg->getBool('plug_ddm_force_all_themes', false);
        $formUrlVal = ((string)$formItem['url'] === '#') ? '' : (string)$formItem['url'];

        $acpCss = '<style>'
            . '.mnc-ddm-acp-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(300px,0.95fr);gap:16px;align-items:start;}'
            . '@media (max-width:1050px){.mnc-ddm-acp-grid{grid-template-columns:1fr;}}'
            . '.mnc-ddm-lvl{display:inline-block;padding:1px 6px;border-radius:4px;font-size:10px;font-weight:800;color:#fff;margin-right:6px;vertical-align:middle;}'
            . '.mnc-ddm-lvl.is-l1{background:var(--mnc-acp-accent,#14532d);}.mnc-ddm-lvl.is-l2{background:#1d4ed8;}.mnc-ddm-lvl.is-l3{background:#64748b;}'
            . '.mnc-ddm-ind2{display:inline-block;width:18px;color:#94a3b8;font-weight:700;}'
            . '.mnc-ddm-ind3{display:inline-block;width:36px;text-align:right;padding-right:4px;color:#94a3b8;font-weight:700;}'
            . '.mnc-ddm-st{display:inline-flex;align-items:center;gap:3px;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;}'
            . '.mnc-ddm-st.is-ok{background:#dcfce7;color:#166534;}.mnc-ddm-st.is-off{background:#fee2e2;color:#991b1b;}'
            . '.mnc-ddm-subbtn{display:inline-flex;align-items:center;padding:2px 7px;border-radius:4px;border:1px solid var(--mnc-acp-border,#86efac);background:var(--mnc-acp-accent-soft,#f0fdf4);color:var(--mnc-acp-th-text,#166534);font-size:11px;font-weight:700;text-decoration:none;white-space:nowrap;}'
            . '.mnc-ddm-subbtn:hover{background:var(--mnc-acp-hover,#dcfce7);text-decoration:none;}'
            . '.mnc-ddm-acts{display:inline-flex;align-items:center;gap:4px;flex-wrap:nowrap;}'
            . '</style>';

        $html = $acpCss
            . '<div class="mnc-acp-page-head">'
            . '<h1>' . Icons::svg('compass', 18) . ' AddOn: 3-Ebenen-Dropdown-Menü</h1>'
            . '<p class="mnc-muted">Komplette Baumverwaltung (Ebene 1–3) direkt über <code>mnc_nav_items</code> – Änderungen gelten gleichzeitig für alle 11 Standardstyles sowie für die grüne Leiste in MyNextGaming V3.</p>'
            . '</div>'
            . '<div class="mnc-ddm-acp-grid">'
            // Linke Spalte: 3-Ebenen-Baumtabelle
            . '<section class="mnc-card" style="padding:0;margin:0;">'
            . '<h2 style="margin:0;display:flex;justify-content:space-between;align-items:center;gap:8px;">'
            . '<span style="display:inline-flex;align-items:center;gap:6px;">' . Icons::svg('compass', 16) . ' Dropdown-Menü – Baumstruktur (' . count($allItems) . ' Einträge)</span>'
            . '<a href="index.php?route=dropdown-menu&amp;edit=new#ddm-item-form" class="mnc-btn mnc-btn-primary mnc-btn-sm">' . Icons::svg('plus', 13) . ' Neuer Hauptpunkt</a>'
            . '</h2>'
            . '<div style="overflow-x:auto;">'
            . '<table class="mnc-table" style="margin:0;font-size:12.5px;">'
            . '<thead><tr><th>Menüpunkt</th><th>Ziel-URL</th><th>Sichtbar ab</th><th>Status</th><th style="text-align:center;">Pos.</th><th style="text-align:right;">Aktionen</th></tr></thead>'
            . '<tbody>' . $treeRows . '</tbody>'
            . '</table></div></section>'
            // Rechte Spalte: Anzeige-Modus & Formular
            . '<div style="display:flex;flex-direction:column;gap:14px;">'
            . '<section class="mnc-card" style="padding:0;margin:0;">'
            . '<h2 style="margin:0;">' . Icons::svg('settings', 16) . ' Anzeige-Modus &amp; Portalsuche</h2>'
            . '<form method="post" action="index.php?route=dropdown-menu" style="margin:0;">' . $csrf
            . '<div class="mnc-edit-table">'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label" style="width:140px;"><strong>Anzeige-Modus</strong></div>'
            . '<div class="mnc-edit-ctrl"><select name="plug_ddm_mode">'
            . '<option value="dropdown"' . ($mode === 'dropdown' ? ' selected' : '') . '>Dropdown-Menü (ersetzt Standard-Leiste)</option>'
            . '<option value="both"' . ($mode === 'both' ? ' selected' : '') . '>Beide anzeigen</option>'
            . '<option value="classic"' . ($mode === 'classic' ? ' selected' : '') . '>Klassisch (Dropdown pausiert)</option>'
            . '</select></div></div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label" style="width:140px;"><strong>Portalsuche</strong></div>'
            . '<div class="mnc-edit-ctrl">'
            . '<label class="mnc-checkbox"><input type="checkbox" name="plug_ddm_show_search" value="1"' . ($showSearch ? ' checked' : '') . '><span>Suchfeld rechts anzeigen</span></label>'
            . '<input type="text" name="plug_ddm_placeholder" value="' . $e($placeholder) . '" maxlength="80" style="margin-top:6px;" placeholder="Portal durchsuchen…">'
            . '</div></div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label" style="width:140px;"><strong>MyNextGaming V3</strong></div>'
            . '<div class="mnc-edit-ctrl"><label class="mnc-checkbox"><input type="checkbox" name="plug_ddm_force_all_themes" value="1"' . ($forceAll ? ' checked' : '') . '><span>Auch in Themes mit eigener Leiste erzwingen</span></label></div>'
            . '</div></div>'
            . '<div class="mnc-edit-footbar" style="display:flex;gap:8px;justify-content:center;">'
            . '<button type="submit" name="ddm_action" value="save_settings" class="mnc-btn mnc-btn-primary">Einstellungen speichern</button>'
            . '<button type="submit" name="ddm_action" value="reset_settings" class="mnc-btn">Zurücksetzen</button>'
            . '</div></form></section>'
            // Anlegen / Bearbeiten Formular
            . '<section class="mnc-card" id="ddm-item-form" style="padding:0;margin:0;">'
            . '<h2 style="margin:0;">' . Icons::svg($isEditing ? 'edit' : 'plus', 15) . ' ' . $e($formHeadline) . '</h2>'
            . '<form method="post" action="index.php?route=dropdown-menu" style="margin:0;">' . $csrf
            . '<input type="hidden" name="ddm_action" value="save_item">'
            . '<input type="hidden" name="dd_id" value="' . (int)$formItem['id'] . '">'
            . '<div class="mnc-edit-table">'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label" style="width:125px;"><strong>Übergeordnet</strong></div>'
            . '<div class="mnc-edit-ctrl"><select name="dd_parent">' . $parentOptions . '</select></div>'
            . '</div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label" style="width:125px;"><strong>Titel</strong></div>'
            . '<div class="mnc-edit-ctrl"><input type="text" name="dd_title" value="' . $e((string)$formItem['title']) . '" maxlength="100" required placeholder="z. B. Community"></div>'
            . '</div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label" style="width:125px;"><strong>Ziel-URL</strong><div class="mnc-muted">Leer = Gruppentitel</div></div>'
            . '<div class="mnc-edit-ctrl"><input type="text" name="dd_link" value="' . $e($formUrlVal) . '" maxlength="255" placeholder="index.php?route=forum"></div>'
            . '</div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label" style="width:125px;"><strong>Sichtbar ab</strong></div>'
            . '<div class="mnc-edit-ctrl"><select name="dd_rights">' . $roleOptions . '</select></div>'
            . '</div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label" style="width:125px;"><strong>Optionen &amp; Pos.</strong></div>'
            . '<div class="mnc-edit-ctrl" style="display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center;">'
            . '<label class="mnc-checkbox"><input type="checkbox" name="dd_target" value="1"' . (!empty($formItem['open_new_tab']) ? ' checked' : '') . '><span>Neues Fenster</span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="dd_status" value="1"' . (!empty($formItem['is_active']) ? ' checked' : '') . '><span>Aktiv</span></label>'
            . '<input type="number" name="dd_order" value="' . (int)$formItem['sorting'] . '" min="0" max="9999" style="width:74px;" title="Sortierposition">'
            . '</div></div></div>'
            . '<div class="mnc-edit-footbar" style="display:flex;gap:8px;justify-content:center;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">' . ($isEditing ? 'Änderungen speichern' : 'Eintrag anlegen') . '</button>'
            . ($isEditing ? '<a href="index.php?route=dropdown-menu" class="mnc-btn">Abbrechen</a>' : '')
            . '</div></form></section>'
            . '</div></div>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Dropdown-Menü',
            'content' => $html,
        ]));
    }
}
