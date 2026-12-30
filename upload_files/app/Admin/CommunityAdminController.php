<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Pagination;

/**
 * ACP-Controller für Gästebuch-Moderation (Filter, Bearbeiten & Massenaktionen) und Portal-Umfragen (Erstellen, Bearbeiten, Reset).
 */
final class CommunityAdminController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function guestbook(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('gb_action');
            $id = $request->postInt('id', 0);

            try {
                if ($action === 'bulk') {
                    $op = $request->postString('bulk_op');
                    $rawIds = $request->post('gb_ids', []);
                    $ids = is_array($rawIds) ? array_map('intval', $rawIds) : [];
                    if ($ids === []) {
                        Session::flash('warning', 'Bitte markieren Sie mindestens einen Gästebucheintrag.');
                    } elseif (in_array($op, ['approve', 'hide', 'delete'], true)) {
                        $cnt = $app->guestbook()->bulkAction($ids, $op);
                        $labels = ['approve' => 'freigegeben', 'hide' => 'ausgeblendet', 'delete' => 'gelöscht'];
                        Session::flash('success', "{$cnt} Gästebucheintrag/-einträge wurden {$labels[$op]}.");
                    }
                } elseif ($action === 'update' && $id > 0) {
                    $app->guestbook()->updateEntry(
                        $id,
                        (string)$request->post('body', ''),
                        $request->postString('admin_reply'),
                        $request->postString('status', 'approved')
                    );
                    Session::flash('success', 'Gästebucheintrag #' . $id . ' wurde aktualisiert.');
                } elseif ($id > 0) {
                    if ($action === 'approve') {
                        $app->guestbook()->setStatus($id, 'approved');
                        Session::flash('success', 'Gästebucheintrag wurde freigegeben.');
                    } elseif ($action === 'hide') {
                        $app->guestbook()->setStatus($id, 'hidden');
                        Session::flash('warning', 'Gästebucheintrag wurde ausgeblendet.');
                    } elseif ($action === 'reply') {
                        $app->guestbook()->setAdminReply($id, $request->postString('admin_reply'));
                        Session::flash('success', 'Team-Antwort wurde gespeichert.');
                    } elseif ($action === 'delete') {
                        $app->guestbook()->delete($id);
                        Session::flash('success', 'Gästebucheintrag wurde gelöscht.');
                    }
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=guestbook');
        }

        $author = $request->getString('author');
        $ipFilter = $request->getString('ip');
        $status = $request->getString('status', 'all');
        $fromStr = $request->getString('from');
        $toStr = $request->getString('to');
        $perPage = max(5, min(100, $request->getInt('epp', 10)));
        $page = max(1, $request->getInt('page', 1));
        $editId = $request->getInt('edit', 0);

        $fromTs = $fromStr !== '' ? (int)(strtotime($fromStr . ' 00:00:00') ?: 0) : 0;
        $toTs = $toStr !== '' ? (int)(strtotime($toStr . ' 23:59:59') ?: 0) : 0;

        $list = $app->guestbook()->listFiltered($author, $status, $fromTs, $toTs, $page, $perPage, $ipFilter);
        $totalPages = max(1, (int)ceil($list['total'] / $perPage));
        $page = min($page, $totalPages);
        $baseQuery = array_filter([
            'route' => 'guestbook',
            'author' => $author !== '' ? $author : null,
            'ip' => $ipFilter !== '' ? $ipFilter : null,
            'status' => $status !== 'all' ? $status : null,
            'from' => $fromStr !== '' ? $fromStr : null,
            'to' => $toStr !== '' ? $toStr : null,
            'epp' => $perPage !== 10 ? $perPage : null,
        ], static fn($v): bool => $v !== null);

        return $this->admin->render('community/guestbook', [
            'pageTitle' => 'Gästebuch',
            'entries' => $list['items'],
            'total' => $list['total'],
            'pendingCount' => $app->guestbook()->countPending(),
            'moderateActive' => $app->config()->getBool('guestbook_moderate', false),
            'editEntry' => $editId > 0 ? $app->guestbook()->findById($editId) : null,
            'authorFilter' => $author,
            'ipFilter' => $ipFilter,
            'statusFilter' => $status,
            'fromFilter' => $fromStr,
            'toFilter' => $toStr,
            'perPage' => $perPage,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'baseQueryUrl' => 'index.php?' . http_build_query($baseQuery),
            'paginationHtml' => (new Pagination($list['total'], $perPage, $page))->render('index.php?' . http_build_query($baseQuery)),
        ]);
    }

    public function polls(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('poll_action');
            try {
                // Zeilen-Dropdown-Aktion aus der Abstimmung Übersicht ("Optionen" + "Los")
                if ($action === 'row_option') {
                    $pid = $request->postInt('id', 0);
                    $op = $request->postString('row_op', 'result');
                    if ($pid <= 0) {
                        return Response::redirect('index.php?route=polls');
                    }
                    if ($op === 'result') {
                        return Response::redirect('index.php?route=polls&result=' . $pid);
                    }
                    if ($op === 'edit') {
                        return Response::redirect('index.php?route=polls&edit=' . $pid);
                    }
                    if ($op === 'toggle') {
                        $app->polls()->toggleActive($pid);
                        Session::flash('success', 'Status der Abstimmung wurde umgeschaltet.');
                        return Response::redirect('index.php?route=polls');
                    }
                    if ($op === 'reset_votes') {
                        if ($app->polls()->resetVotes($pid)) {
                            Session::flash('success', 'Alle Stimmen dieser Abstimmung wurden zurückgesetzt.');
                        }
                        return Response::redirect('index.php?route=polls');
                    }
                    if ($op === 'delete') {
                        $app->polls()->delete($pid);
                        $app->auth()->audit($app->auth()->id(), 'acp.poll_deleted', ['id' => $pid], $request->clientIp());
                        Session::flash('success', 'Abstimmung wurde dauerhaft gelöscht.');
                        return Response::redirect('index.php?route=polls');
                    }
                    return Response::redirect('index.php?route=polls');
                }

                // Gültigkeitszeitraum: unterstützt getrennte Datum/Uhrzeit-Felder UND datetime-local (abwärtskompatibel)
                $startsAt = 0;
                $startsDate = trim($request->postString('starts_date'));
                $startsTime = trim($request->postString('starts_time'));
                $startsInput = trim($request->postString('starts_at_input'));
                if ($startsDate !== '') {
                    $parsedStart = strtotime($startsDate . ' ' . ($startsTime !== '' ? $startsTime : '00:00'));
                    if ($parsedStart !== false && $parsedStart > 0) {
                        $startsAt = $parsedStart;
                    }
                } elseif ($startsInput !== '') {
                    $parsedStart = strtotime($startsInput);
                    if ($parsedStart !== false && $parsedStart > 0) {
                        $startsAt = $parsedStart;
                    }
                }

                $endsAt = 0;
                $endsDate = trim($request->postString('ends_date'));
                $endsTime = trim($request->postString('ends_time'));
                $endsInput = trim($request->postString('ends_at_input'));
                if ($endsDate !== '') {
                    $parsedEnd = strtotime($endsDate . ' ' . ($endsTime !== '' ? $endsTime : '23:59'));
                    if ($parsedEnd !== false && $parsedEnd > 0) {
                        $endsAt = $parsedEnd;
                    }
                } elseif ($endsInput !== '') {
                    $parsedEnd = strtotime($endsInput);
                    if ($parsedEnd !== false && $parsedEnd > 0) {
                        $endsAt = $parsedEnd;
                    }
                }

                $description = $request->postString('description');
                $maxVotes = max(0, $request->postInt('max_votes', 0));
                $hideResults = $request->postBool('hide_results');
                $allowComments = $request->post('allow_comments_present') !== null
                    ? $request->postBool('allow_comments')
                    : ($request->post('allow_comments') === null ? true : $request->postBool('allow_comments'));

                if ($action === 'create') {
                    $rawOpts = preg_split('/\r?\n/', trim((string)$request->post('options', ''))) ?: [];
                    $isActive = $request->post('is_active') === null ? true : $request->postBool('is_active');
                    $app->polls()->create(
                        $request->postString('question'),
                        $rawOpts,
                        $request->postBool('allow_multiple'),
                        $request->postString('min_role', 'guest'),
                        $isActive,
                        $endsAt,
                        $description,
                        $startsAt,
                        $maxVotes,
                        $hideResults,
                        $allowComments
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.poll_created', ['question' => $request->postString('question')], $request->clientIp());
                    Session::flash('success', 'Abstimmung wurde erfolgreich erstellt.');
                } elseif ($action === 'update') {
                    $pid = $request->postInt('id', 0);
                    if ($pid > 0 && $request->postBool('delete_confirm')) {
                        $app->polls()->delete($pid);
                        $app->auth()->audit($app->auth()->id(), 'acp.poll_deleted', ['id' => $pid], $request->clientIp());
                        Session::flash('success', 'Abstimmung wurde dauerhaft gelöscht.');
                        return Response::redirect('index.php?route=polls');
                    }
                    $rawOpts = preg_split('/\r?\n/', trim((string)$request->post('options', ''))) ?: [];
                    if (!$app->polls()->update(
                        $pid,
                        $request->postString('question'),
                        $rawOpts,
                        $request->postBool('allow_multiple'),
                        $request->postString('min_role', 'guest'),
                        $request->postBool('is_active'),
                        $endsAt,
                        $description,
                        $startsAt,
                        $maxVotes,
                        $hideResults,
                        $allowComments
                    )) {
                        throw new \RuntimeException('Abstimmung nicht gefunden.');
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.poll_updated', ['id' => $pid], $request->clientIp());
                    Session::flash('success', 'Abstimmung wurde aktualisiert.');
                    return Response::redirect('index.php?route=polls&edit=' . $pid);
                } elseif ($action === 'reset_votes') {
                    $pid = $request->postInt('id', 0);
                    if ($app->polls()->resetVotes($pid)) {
                        Session::flash('success', 'Alle Stimmen dieser Abstimmung wurden zurückgesetzt.');
                    }
                    if ($request->postString('return_to') === 'result' && $pid > 0) {
                        return Response::redirect('index.php?route=polls&result=' . $pid);
                    }
                } elseif ($action === 'toggle') {
                    $app->polls()->toggleActive($request->postInt('id', 0));
                    Session::flash('success', 'Status der Abstimmung wurde umgeschaltet.');
                } elseif ($action === 'delete') {
                    $app->polls()->delete($request->postInt('id', 0));
                    Session::flash('success', 'Abstimmung wurde gelöscht.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=polls');
        }

        $tab = $request->getString('tab');
        $editId = $request->getInt('edit', 0);
        $resultId = $request->getInt('result', 0);
        $statusFilter = $request->getString('filter', 'all');
        if (!in_array($statusFilter, ['all', 'active', 'paused', 'closed'], true)) {
            $statusFilter = 'all';
        }

        $allPolls = $app->polls()->listAll();
        $now = time();
        $filteredPolls = [];
        foreach ($allPolls as $p) {
            $startsAt = (int)($p['starts_at'] ?? 0);
            $endsAt = (int)($p['ends_at'] ?? 0);
            $maxVotes = (int)($p['max_votes'] ?? 0);
            $totalVotes = (int)($p['total_votes'] ?? 0);
            $isActiveFlag = !empty($p['is_active']);

            $isExpired = $endsAt > 0 && $endsAt < $now;
            $isLimitReached = $maxVotes > 0 && $totalVotes >= $maxVotes;
            $isScheduled = $startsAt > 0 && $startsAt > $now;

            if ($isExpired || $isLimitReached) {
                $state = 'closed';
            } elseif (!$isActiveFlag || $isScheduled) {
                $state = 'paused';
            } else {
                $state = 'active';
            }
            $p['_state'] = $state;
            $p['_expired'] = $isExpired;
            $p['_limit_reached'] = $isLimitReached;
            $p['_scheduled'] = $isScheduled;

            if ($statusFilter === 'all' || $statusFilter === $state) {
                $filteredPolls[] = $p;
            }
        }

        $perPage = 20;
        $totalCount = count($filteredPolls);
        $totalPages = max(1, (int)ceil($totalCount / $perPage));
        $page = max(1, min($totalPages, $request->getInt('page', 1)));
        $pagedPolls = array_slice($filteredPolls, ($page - 1) * $perPage, $perPage);

        $editPoll = $editId > 0 ? $app->polls()->findById($editId) : null;
        $resultPoll = $resultId > 0 ? $app->polls()->findById($resultId) : null;

        $mode = 'list';
        $pageTitle = 'Abstimmungen';
        if ($resultPoll !== null) {
            $mode = 'result';
            $pageTitle = 'Abstimmung Ergebnis';
        } elseif ($editPoll !== null) {
            $mode = 'form';
            $pageTitle = 'Abstimmung bearbeiten';
        } elseif ($tab === 'new') {
            $mode = 'form';
            $pageTitle = 'Abstimmung erstellen';
        }

        return $this->admin->render('community/polls', [
            'pageTitle' => $pageTitle,
            'mode' => $mode,
            'polls' => $pagedPolls,
            'totalCount' => $totalCount,
            'page' => $page,
            'totalPages' => $totalPages,
            'statusFilter' => $statusFilter,
            'editPoll' => $editPoll,
            'resultPoll' => $resultPoll,
            'roles' => $app->roles()->all(),
        ]);
    }
}
