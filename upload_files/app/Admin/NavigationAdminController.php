<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\Navigation;

/**
 * ACP-Controller für 3-Ebenen-Navigation und Seitenboxen/Widgets (inkl. Komfort-Bearbeitung & Sortierung).
 */
final class NavigationAdminController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function menus(Request $request): Response
    {
        $app = $this->admin->app();
        $editId = $request->getInt('edit', 0);
        $tab = $request->getString('tab');
        $sortGroup = $request->getString('sort');
        $presetParent = max(0, $request->getInt('parent_id', 0));

        if ($request->isPost()) {
            $action = $request->postString('nav_action');
            $returnSort = $request->postString('return_sort');
            $redirectUrl = $returnSort !== '' ? ('index.php?route=navigation&sort=' . urlencode($returnSort)) : 'index.php?route=navigation';
            try {
                if ($action === 'create' || $action === 'save') {
                    $id = $request->postInt('id', 0);
                    if ($id > 0 && $request->postBool('delete_confirm')) {
                        $app->navigation()->deleteNavItem($id);
                        Session::flash('success', 'Verweis wurde dauerhaft gelöscht.');
                        return Response::redirect('index.php?route=navigation');
                    }
                    $rawUrl = trim($request->postString('url'));
                    if ($rawUrl === '') {
                        $rawUrl = '#';
                    }
                    if ($id > 0) {
                        $app->navigation()->updateNavItem(
                            $id,
                            $request->postString('title'),
                            $rawUrl,
                            $request->postInt('parent_id', 0),
                            $request->postString('menu_zone', 'top'),
                            $request->postInt('sorting', 0),
                            $request->postString('min_role', 'guest'),
                            $request->postBool('open_new_tab'),
                            $request->post('is_active') === null ? true : $request->postBool('is_active')
                        );
                        Session::flash('success', 'Verweis wurde aktualisiert.');
                        return Response::redirect('index.php?route=navigation&edit=' . $id);
                    } else {
                        $newId = $app->navigation()->createNavItem(
                            $request->postString('title'),
                            $rawUrl,
                            $request->postInt('parent_id', 0),
                            $request->postString('menu_zone', 'top'),
                            $request->postInt('sorting', 0),
                            $request->postString('min_role', 'guest'),
                            $request->postBool('open_new_tab'),
                            $request->post('is_active') === null ? true : $request->postBool('is_active')
                        );
                        Session::flash('success', 'Verweis wurde angelegt.');
                        return Response::redirect('index.php?route=navigation&edit=' . $newId);
                    }
                } elseif ($action === 'move_up' || $action === 'move_down') {
                    $app->navigation()->moveNavItem($request->postInt('id', 0), $action === 'move_up' ? 'up' : 'down');
                    Session::flash('success', 'Sortierung wurde angepasst.');
                } elseif ($action === 'delete') {
                    $app->navigation()->deleteNavItem($request->postInt('id', 0));
                    Session::flash('success', 'Verweis wurde gelöscht.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect($redirectUrl);
        }

        $editItem = $editId > 0 ? $app->navigation()->findNavItem($editId) : null;
        $mode = 'overview';
        if ($editItem !== null || $tab === 'new') {
            $mode = 'form';
        } elseif ($sortGroup !== '') {
            $mode = 'sort';
        }

        return $this->admin->render('navigation/menus', [
            'pageTitle' => 'Verweise verwalten',
            'mode' => $mode,
            'sortGroup' => $sortGroup,
            'presetParent' => $presetParent,
            'items' => $app->navigation()->listAllNavItems(),
            'editItem' => $editItem,
            'roles' => $app->roles()->all(),
        ]);
    }

    public function widgets(Request $request): Response
    {
        $app = $this->admin->app();
        $editId = $request->getInt('edit', 0);
        $tab = $request->getString('tab');
        $selId = $request->getInt('sel', 0);

        if ($request->isPost()) {
            $action = $request->postString('widget_action');
            try {
                if ($action === 'board_op') {
                    $op = $request->postString('board_op');
                    $id = $request->postInt('id', 0);
                    if ($op === 'new') {
                        return Response::redirect('index.php?route=widgets&tab=new');
                    }
                    if ($id <= 0) {
                        Session::flash('warning', 'Bitte wählen Sie zuerst eine Navbox aus einer der vier Zonen aus.');
                        return Response::redirect('index.php?route=widgets');
                    }
                    if ($op === 'edit') {
                        return Response::redirect('index.php?route=widgets&edit=' . $id);
                    }
                    if ($op === 'enable') {
                        $app->db()->update('widgets', ['is_active' => 1], ['id' => $id]);
                        Session::flash('success', 'Navbox wurde freigegeben.');
                        return Response::redirect('index.php?route=widgets&sel=' . $id);
                    }
                    if ($op === 'disable') {
                        $app->db()->update('widgets', ['is_active' => 0], ['id' => $id]);
                        Session::flash('success', 'Navbox wurde gesperrt.');
                        return Response::redirect('index.php?route=widgets&sel=' . $id);
                    }
                    if ($op === 'up' || $op === 'down') {
                        $app->navigation()->moveWidget($id, $op);
                        Session::flash('success', 'Sortierung der Navbox wurde angepasst.');
                        return Response::redirect('index.php?route=widgets&sel=' . $id);
                    }
                    if (in_array($op, ['zone_top', 'zone_left', 'zone_right', 'zone_bottom'], true)) {
                        $tz = substr($op, 5);
                        if ($app->navigation()->setWidgetZone($id, $tz)) {
                            $zMap = ['top' => 'Oben', 'left' => 'Links', 'right' => 'Rechts', 'bottom' => 'Unten'];
                            Session::flash('success', 'Navbox wurde nach „' . ($zMap[$tz] ?? ucfirst($tz)) . '“ verschoben.');
                        }
                        return Response::redirect('index.php?route=widgets&sel=' . $id);
                    }
                    return Response::redirect('index.php?route=widgets&sel=' . $id);
                }

                if ($action === 'create' || $action === 'save') {
                    $id = $request->postInt('id', 0);
                    if ($id > 0 && $request->postBool('delete_confirm')) {
                        $app->navigation()->deleteWidget($id);
                        Session::flash('success', 'Navbox wurde dauerhaft gelöscht.');
                        return Response::redirect('index.php?route=widgets');
                    }
                    $zone = $request->postString('zone', 'left');
                    $key = $request->postString('widget_key', 'nav_link');
                    if ($zone === 'top' || $zone === 'bottom') {
                        $key = 'nav_link';
                    }
                    $cfg = [];
                    if ($key === 'custom_text') {
                        $cfg['body'] = (string)$request->post('body', '');
                    } elseif ($key !== 'nav_link') {
                        $lim = $request->postInt('limit', 0);
                        if ($lim > 0) {
                            $cfg['limit'] = max(1, min(20, $lim));
                        }
                    }
                    // 1:1 Kategorie-Optionen in config_json speichern (0 Schema-Migration nötig)
                    if ($request->post('show_title') !== null) {
                        $cfg['show_title'] = $request->postBool('show_title');
                    }
                    $titleUrl = trim($request->postString('title_url'));
                    if ($titleUrl !== '') {
                        $cfg['title_url'] = $titleUrl;
                    }
                    if ($request->post('title_new_tab') !== null) {
                        $cfg['title_new_tab'] = $request->postBool('title_new_tab');
                    }
                    $collapsible = $request->postString('collapsible');
                    if (in_array($collapsible, ['always', 'open', 'closed'], true)) {
                        $cfg['collapsible'] = $collapsible;
                    }

                    if ($id > 0) {
                        $app->navigation()->updateWidget(
                            $id,
                            $request->postString('zone', 'left'),
                            $key,
                            $request->postString('title'),
                            $cfg,
                            $request->postInt('sorting', 0),
                            $request->postString('min_role', 'guest'),
                            $request->postBool('is_active')
                        );
                        Session::flash('success', 'Seitenbox / Widget wurde aktualisiert.');
                        return Response::redirect('index.php?route=widgets&sel=' . $id);
                    } else {
                        $newId = $app->navigation()->createWidget(
                            $request->postString('zone', 'left'),
                            $key,
                            $request->postString('title'),
                            $cfg,
                            $request->postInt('sorting', 0),
                            $request->postString('min_role', 'guest'),
                            $request->post('is_active') === null ? true : $request->postBool('is_active')
                        );
                        Session::flash('success', 'Seitenbox / Widget wurde angelegt.');
                        return Response::redirect('index.php?route=widgets&sel=' . $newId);
                    }
                } elseif ($action === 'move_up' || $action === 'move_down') {
                    $app->navigation()->moveWidget($request->postInt('id', 0), $action === 'move_up' ? 'up' : 'down');
                    Session::flash('success', 'Widget-Sortierung wurde angepasst.');
                } elseif ($action === 'set_zone') {
                    $targetZone = $request->postString('target_zone');
                    if ($app->navigation()->setWidgetZone($request->postInt('id', 0), $targetZone)) {
                        Session::flash('success', 'Seitenbox wurde in Zone „' . ucfirst($targetZone) . '“ verschoben.');
                    }
                } elseif ($action === 'toggle') {
                    $app->navigation()->toggleWidget($request->postInt('id', 0));
                    Session::flash('success', 'Widget-Status wurde umgeschaltet.');
                } elseif ($action === 'delete') {
                    $app->navigation()->deleteWidget($request->postInt('id', 0));
                    Session::flash('success', 'Widget wurde gelöscht.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=widgets');
        }

        $widgetTypes = Navigation::CORE_WIDGETS;
        foreach ($app->plugins()->widgets() as $k => $meta) {
            $widgetTypes[$k] = '[Plugin] ' . (string)$meta['title'];
        }

        $editWidget = $editId > 0 ? $app->navigation()->findWidget($editId) : null;
        $mode = ($editWidget !== null || $tab === 'new') ? 'form' : 'board';

        return $this->admin->render('navigation/widgets', [
            'pageTitle' => 'Navboxen verwalten',
            'mode' => $mode,
            'selectedId' => $selId,
            'widgets' => $app->navigation()->listWidgets(null, null, null, false),
            'editWidget' => $editWidget,
            'widgetTypes' => $widgetTypes,
            'zones' => Navigation::WIDGET_ZONES,
            'roles' => $app->roles()->all(),
        ]);
    }
}
