<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use InvalidArgumentException;
use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;

/**
 * ACP-Controller für Weblinks/Verweise, Einreichungs-Freigabe & Defekt-Meldungen.
 */
final class PortalContentAdminController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function links(Request $request): Response
    {
        $app = $this->admin->app();
        $editId = $request->getInt('edit', 0);

        if ($request->isPost()) {
            $action = $request->postString('link_action');
            try {
                if ($action === 'save_link') {
                    $id = $request->postInt('id', 0);
                    $payload = [
                        'category_id' => $request->postInt('category_id', 0),
                        'title' => $request->postString('title'),
                        'url' => $request->postString('url'),
                        'description' => $request->postString('description'),
                        'preview_image' => $request->postString('preview_image'),
                        'status' => $request->postString('status', 'published'),
                        'min_role' => $request->postString('min_role', 'guest'),
                        'is_broken' => $request->postBool('is_broken') ? 1 : 0,
                        'author_id' => $app->auth()->id(),
                        'author_name' => (string)($app->auth()->user()['username'] ?? 'Admin'),
                    ];
                    if ($id > 0) {
                        $app->links()->update($id, $payload);
                        $app->auth()->audit($app->auth()->id(), 'acp.link_updated', ['id' => $id], $request->clientIp());
                        Session::flash('success', 'Weblink wurde aktualisiert.');
                    } else {
                        $newId = $app->links()->create($payload);
                        $app->auth()->audit($app->auth()->id(), 'acp.link_created', ['id' => $newId], $request->clientIp());
                        Session::flash('success', 'Neuer Weblink wurde angelegt.');
                    }
                    return Response::redirect('index.php?route=links-admin');
                }

                if ($action === 'delete_link') {
                    $id = $request->postInt('id', 0);
                    if ($app->links()->delete($id)) {
                        $app->auth()->audit($app->auth()->id(), 'acp.link_deleted', ['id' => $id], $request->clientIp());
                        Session::flash('success', 'Weblink wurde gelöscht.');
                    }
                    return Response::redirect('index.php?route=links-admin');
                }

                if ($action === 'clear_broken') {
                    $id = $request->postInt('id', 0);
                    if ($app->links()->markBroken($id, false)) {
                        Session::flash('success', 'Defekt-Markierung wurde aufgehoben.');
                    }
                    return Response::redirect('index.php?route=links-admin');
                }
            } catch (InvalidArgumentException $ex) {
                Session::flash('danger', $ex->getMessage());
            }
        }

        $editLink = $editId > 0 ? $app->links()->findById($editId) : null;
        $list = $app->links()->listLinks('all', 0, '', 1, 100);

        return $this->admin->render('content/links', [
            'pageTitle' => 'Weblinks & Verweise verwalten',
            'links' => $list['items'],
            'editLink' => $editLink,
            'categories' => $app->contents()->listCategories('link'),
            'roles' => $app->roles()->all(),
        ]);
    }

    public function submissions(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('sub_action');
            $id = $request->postInt('id', 0);

            if ($action === 'approve_content' && $id > 0) {
                $item = $app->contents()->findById($id);
                if ($item !== null && $app->contents()->approve($id)) {
                    $this->notifySubmitter(
                        (int)$item['author_id'],
                        'Ihre Einreichung wurde freigegeben',
                        'Ihr eingereichter Beitrag [b]' . (string)$item['title'] . '[/b] wurde geprüft und veröffentlicht. Vielen Dank für Ihre Mitarbeit!'
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.submission_approved', ['scope' => 'content', 'id' => $id], $request->clientIp());
                    Session::flash('success', 'Inhalt "' . (string)$item['title'] . '" wurde veröffentlicht.');
                }
                return Response::redirect('index.php?route=submissions');
            }

            if ($action === 'reject_content' && $id > 0) {
                $item = $app->contents()->findById($id);
                if ($item !== null && $app->contents()->delete($id)) {
                    $this->notifySubmitter(
                        (int)$item['author_id'],
                        'Rückmeldung zu Ihrer Einreichung',
                        'Ihre Einreichung [b]' . (string)$item['title'] . '[/b] konnte leider nicht veröffentlicht werden.'
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.submission_rejected', ['scope' => 'content', 'id' => $id], $request->clientIp());
                    Session::flash('success', 'Eingereichter Inhalt wurde entfernt.');
                }
                return Response::redirect('index.php?route=submissions');
            }

            if ($action === 'approve_link' && $id > 0) {
                $link = $app->links()->findById($id);
                if ($link !== null && $app->links()->approve($id)) {
                    $this->notifySubmitter(
                        (int)$link['author_id'],
                        'Ihr Weblink wurde freigegeben',
                        'Ihr eingereichter Verweis [b]' . (string)$link['title'] . '[/b] wurde geprüft und veröffentlicht. Vielen Dank!'
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.submission_approved', ['scope' => 'link', 'id' => $id], $request->clientIp());
                    Session::flash('success', 'Weblink "' . (string)$link['title'] . '" wurde veröffentlicht.');
                }
                return Response::redirect('index.php?route=submissions');
            }

            if ($action === 'reject_link' && $id > 0) {
                $link = $app->links()->findById($id);
                if ($link !== null && $app->links()->delete($id)) {
                    $this->notifySubmitter(
                        (int)$link['author_id'],
                        'Rückmeldung zu Ihrer Weblink-Einreichung',
                        'Ihr eingereichter Verweis [b]' . (string)$link['title'] . '[/b] konnte leider nicht aufgenommen werden.'
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.submission_rejected', ['scope' => 'link', 'id' => $id], $request->clientIp());
                    Session::flash('success', 'Eingereichter Weblink wurde entfernt.');
                }
                return Response::redirect('index.php?route=submissions');
            }
        }

        $pendingContents = array_values(array_filter(
            $app->contents()->listByType('all', 'pending', 0, '', 1, 100)['items'],
            static fn(array $c): bool => (string)($c['content_type'] ?? '') !== 'link'
        ));
        $pendingLinks = $app->links()->listLinks('pending', 0, '', 1, 100)['items'];

        return $this->admin->render('content/submissions', [
            'pageTitle' => 'Eingereichte Inhalte & Freigabe',
            'pendingContents' => $pendingContents,
            'pendingLinks' => $pendingLinks,
        ]);
    }

    public function brokenReports(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('report_action');
            $id = $request->postInt('id', 0);

            if ($action === 'resolve' && $id > 0) {
                if ($app->links()->resolveBrokenReport($id, $app->auth()->id())) {
                    $app->auth()->audit($app->auth()->id(), 'acp.broken_resolved', ['id' => $id], $request->clientIp());
                    Session::flash('success', 'Defekt-Meldung wurde als erledigt markiert.');
                }
                return Response::redirect('index.php?route=broken-reports');
            }

            if ($action === 'delete' && $id > 0) {
                if ($app->links()->deleteBrokenReport($id)) {
                    Session::flash('success', 'Meldung wurde gelöscht.');
                }
                return Response::redirect('index.php?route=broken-reports');
            }
        }

        return $this->admin->render('content/broken_reports', [
            'pageTitle' => 'Defekte Links & Downloads',
            'reports' => $app->links()->listBrokenReports(null, 150),
        ]);
    }

    public function wrappers(Request $request): Response
    {
        $app = $this->admin->app();
        $editId = $request->getInt('edit', 0);

        if ($request->isPost()) {
            $action = $request->postString('wrapper_action');
            try {
                if ($action === 'save') {
                    $id = $request->postInt('id', 0);
                    $payload = [
                        'title' => $request->postString('title'),
                        'slug' => $request->postString('slug'),
                        'target_url' => $request->postString('target_url'),
                        'height_px' => $request->postInt('height_px', 680),
                        'min_role' => $request->postString('min_role', 'guest'),
                        'require_consent' => $request->postBool('require_consent'),
                        'description' => $request->postString('description'),
                        'is_active' => $request->postBool('is_active'),
                    ];
                    if ($id > 0) {
                        $app->wrappers()->update($id, $payload);
                        Session::flash('success', 'Content-Wrapper wurde aktualisiert.');
                    } else {
                        $newId = $app->wrappers()->create($payload);
                        $app->auth()->audit($app->auth()->id(), 'acp.wrapper_created', ['id' => $newId], $request->clientIp());
                        Session::flash('success', 'Content-Wrapper wurde angelegt.');
                    }
                } elseif ($action === 'delete') {
                    $app->wrappers()->delete($request->postInt('id', 0));
                    Session::flash('success', 'Content-Wrapper wurde gelöscht.');
                }
            } catch (InvalidArgumentException $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=wrappers');
        }

        return $this->admin->render('content/wrappers', [
            'pageTitle' => 'Content-Wrapper (Externe Einbettungen)',
            'wrappers' => $app->wrappers()->listAll(),
            'editWrapper' => $editId > 0 ? $app->wrappers()->findById($editId) : null,
            'roles' => $app->roles()->all(),
        ]);
    }

    private function notifySubmitter(int $recipientId, string $subject, string $body): void
    {
        $senderId = $this->admin->app()->auth()->id();
        if ($recipientId <= 0 || $senderId <= 0 || $recipientId === $senderId) {
            return;
        }
        try {
            $this->admin->app()->pm()->send($senderId, $recipientId, $subject, $body);
        } catch (\Throwable) {
            // Benachrichtigung optional
        }
    }
}
