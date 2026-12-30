<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;

/**
 * ACP-Controller für FAQ-Kategorien und FAQ-Einträge (Anlegen, Bearbeiten, Datei einlesen, Verschieben & Aktiv/Inaktiv).
 */
final class FaqAdminController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function index(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('faq_action');
            try {
                if ($action === 'create_cat') {
                    $app->faqs()->createCategory(
                        $request->postString('title'),
                        $request->postString('description'),
                        $request->postInt('sorting', 0),
                        $request->postString('min_role', 'guest')
                    );
                    Session::flash('success', 'FAQ-Kategorie wurde angelegt.');
                    return Response::redirect('index.php?route=faqs&tab=categories');
                } elseif ($action === 'update_cat') {
                    $cid = $request->postInt('id', 0);
                    if ($cid > 0 && $request->postBool('delete_confirm')) {
                        $moveTo = $request->postInt('move_to_cat_id', 0);
                        $app->faqs()->deleteCategory($cid, $moveTo);
                        Session::flash('success', $moveTo > 0
                            ? 'FAQ-Kategorie wurde gelöscht und vorhandene Fragen wurden verschoben.'
                            : 'FAQ-Kategorie (inkl. zugeordneter Fragen) wurde gelöscht.');
                        return Response::redirect('index.php?route=faqs&tab=categories');
                    }
                    if (!$app->faqs()->updateCategory(
                        $cid,
                        $request->postString('title'),
                        $request->postString('description'),
                        $request->postInt('sorting', 0),
                        $request->postString('min_role', 'guest')
                    )) {
                        throw new \RuntimeException('FAQ-Kategorie nicht gefunden.');
                    }
                    Session::flash('success', 'FAQ-Kategorie wurde aktualisiert.');
                    return Response::redirect('index.php?route=faqs&tab=categories&edit_cat=' . $cid);
                } elseif ($action === 'delete_cat') {
                    $cid = $request->postInt('id', 0);
                    $moveTo = $request->postInt('move_to_cat_id', 0);
                    $app->faqs()->deleteCategory($cid, $moveTo);
                    Session::flash('success', $moveTo > 0
                        ? 'FAQ-Kategorie wurde gelöscht und vorhandene Fragen wurden verschoben.'
                        : 'FAQ-Kategorie (inkl. zugeordneter Fragen) wurde gelöscht.');
                    return Response::redirect('index.php?route=faqs&tab=categories');
                } elseif ($action === 'create_item') {
                    $isActive = $request->post('is_active') === null ? true : $request->postBool('is_active');
                    $answer = $this->resolveAnswerText($request, (string)$request->post('answer', ''));
                    $app->faqs()->createItem(
                        $request->postInt('category_id', 0),
                        $request->postString('question'),
                        $answer,
                        $request->postInt('sorting', 0),
                        $isActive,
                        $request->postString('min_role', 'guest'),
                        $request->postString('subtitle')
                    );
                    Session::flash('success', 'FAQ-Frage wurde hinzugefügt.');
                    return Response::redirect('index.php?route=faqs');
                } elseif ($action === 'update_item') {
                    $fid = $request->postInt('id', 0);
                    if ($fid > 0 && $request->postBool('delete_confirm')) {
                        $app->faqs()->deleteItem($fid);
                        Session::flash('success', 'FAQ-Eintrag wurde gelöscht.');
                        return Response::redirect('index.php?route=faqs');
                    }
                    $answer = $this->resolveAnswerText($request, (string)$request->post('answer', ''));
                    if (!$app->faqs()->updateItem(
                        $fid,
                        $request->postInt('category_id', 0),
                        $request->postString('question'),
                        $answer,
                        $request->postInt('sorting', 0),
                        $request->postBool('is_active'),
                        $request->postString('min_role', 'guest'),
                        $request->postString('subtitle')
                    )) {
                        throw new \RuntimeException('FAQ-Eintrag nicht gefunden.');
                    }
                    Session::flash('success', 'FAQ-Eintrag wurde aktualisiert.');
                    return Response::redirect('index.php?route=faqs&tab=compose&edit_item=' . $fid);
                } elseif ($action === 'toggle_item') {
                    $app->faqs()->toggleItemActive($request->postInt('id', 0));
                    Session::flash('success', 'FAQ-Status wurde umgeschaltet.');
                } elseif ($action === 'delete_item') {
                    $app->faqs()->deleteItem($request->postInt('id', 0));
                    Session::flash('success', 'FAQ-Eintrag wurde gelöscht.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=faqs');
        }

        $editCatId = $request->getInt('edit_cat', 0);
        $editItemId = $request->getInt('edit_item', 0);
        $catFilter = $request->getInt('cat', 0);
        $tabParam = $request->getString('tab');
        if ($editItemId > 0) {
            $activeTab = 'compose';
        } elseif ($editCatId > 0) {
            $activeTab = 'categories';
        } elseif (in_array($tabParam, ['compose', 'categories', 'overview'], true)) {
            $activeTab = $tabParam;
        } else {
            $activeTab = 'overview';
        }

        return $this->admin->render('faq/index', [
            'pageTitle' => 'FAQ & Kategorien verwalten',
            'activeTab' => $activeTab,
            'categories' => $app->faqs()->listCategoriesWithCounts(),
            'items' => $app->faqs()->listItems(false, '', $catFilter),
            'editCategory' => $editCatId > 0 ? $app->faqs()->findCategory($editCatId) : null,
            'editItem' => $editItemId > 0 ? $app->faqs()->findItem($editItemId) : null,
            'catFilter' => $catFilter,
            'roles' => $app->roles()->all(),
        ]);
    }

    /**
     * Liest optional eine hochgeladene Text-/HTML-/Markdown-Datei (max. 512 KB) als FAQ-Antwort ein.
     */
    private function resolveAnswerText(Request $request, string $postedAnswer): string
    {
        $file = $request->file('answer_file');
        if ($file === null || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $postedAnswer;
        }
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Datei zum Einlesen konnte nicht übertragen werden.');
        }
        $name = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ['txt', 'htm', 'html', 'md', 'csv'], true)) {
            throw new \RuntimeException('Für „Datei einlesen“ sind nur Text-, HTML- oder Markdown-Dateien (.txt, .htm, .html, .md) erlaubt.');
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > 512 * 1024) {
            throw new \RuntimeException('Die einzulesende Datei darf maximal 512 KB groß sein.');
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            throw new \RuntimeException('Temporäre Datei zum Einlesen nicht gefunden.');
        }
        $raw = (string)@file_get_contents($tmp);
        $raw = str_replace("\0", '', $raw);
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252,ISO-8859-1');
        }
        $raw = trim($raw);
        return $raw !== '' ? $raw : $postedAnswer;
    }
}
