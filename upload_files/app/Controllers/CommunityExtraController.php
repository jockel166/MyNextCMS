<?php
declare(strict_types=1);

namespace MyNextCMS\Controllers;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Pagination;

/**
 * Frontend-Controller für Bildergalerie, Eventkalender & Shoutbox (Stufe 2.3).
 */
final class CommunityExtraController
{
    public function __construct(
        private readonly App $app
    ) {
    }

    // =====================================================================
    // Bildergalerie
    // =====================================================================

    public function gallery(Request $request): Response
    {
        $imageId = $request->getInt('image', 0);
        if ($imageId > 0) {
            $image = $this->app->gallery()->findImage($imageId);
            if ($image === null) {
                return $this->app->renderError(404, 'Bild nicht gefunden', 'Das angeforderte Galeriebild existiert nicht.');
            }
            if (!$this->app->auth()->hasMinRole((string)$image['album_min_role'])) {
                return $this->app->renderError(403, 'Zugriff verweigert', 'Für dieses Album fehlen Ihnen die erforderlichen Rechte.');
            }

            $this->app->gallery()->incrementViews($imageId);
            $image['views_count'] = (int)$image['views_count'] + 1;

            return $this->app->renderPage('community/gallery', [
                'pageTitle' => (string)$image['title'] . ' – Galerie',
                'mode' => 'image',
                'image' => $image,
                'comments' => $this->app->comments()->listForTarget('gallery', $imageId, true),
                'canComment' => $this->app->auth()->check() && $this->app->auth()->can('comments.create'),
                'albums' => [],
                'album' => null,
                'images' => [],
            ]);
        }

        $albumId = $request->getInt('album', 0);
        if ($albumId > 0) {
            $album = $this->app->gallery()->findAlbum($albumId);
            if ($album === null) {
                return $this->app->renderError(404, 'Album nicht gefunden', 'Das angeforderte Album existiert nicht.');
            }
            if (!$this->app->auth()->hasMinRole((string)$album['min_role'])) {
                return $this->app->renderError(403, 'Zugriff verweigert', 'Für dieses Album fehlen Ihnen die erforderlichen Rechte.');
            }

            return $this->app->renderPage('community/gallery', [
                'pageTitle' => (string)$album['title'] . ' – Galerie',
                'mode' => 'album',
                'album' => $album,
                'images' => $this->app->gallery()->listImages($albumId),
                'albums' => [],
                'image' => null,
                'comments' => [],
                'canComment' => false,
            ]);
        }

        $albums = array_values(array_filter(
            $this->app->gallery()->listAlbums(),
            fn(array $a): bool => $this->app->auth()->hasMinRole((string)$a['min_role'])
        ));

        return $this->app->renderPage('community/gallery', [
            'pageTitle' => 'Bildergalerie',
            'mode' => 'albums',
            'albums' => $albums,
            'album' => null,
            'images' => [],
            'image' => null,
            'comments' => [],
            'canComment' => false,
        ]);
    }

    public function galleryComment(Request $request): Response
    {
        $imageId = $request->postInt('image_id', 0);
        $image = $this->app->gallery()->findImage($imageId);
        $user = $this->app->auth()->user();

        if ($image === null || $user === null || !$this->app->auth()->can('comments.create')) {
            return Response::redirect('index.php?route=gallery');
        }

        if (!Security::checkRateLimit('gallery_comment', $request->clientIp(), 10, 300)) {
            Session::flash('danger', $this->app->translator()->get('error.rate_limit'));
            return Response::redirect('index.php?route=gallery&image=' . $imageId);
        }

        $body = $this->app->captcha()->censorText($request->postString('body'));
        if (mb_strlen($body) >= 2) {
            $this->app->comments()->create('gallery', $imageId, (int)$user['id'], (string)$user['username'], $body, $request->clientIp());
            Session::flash('success', 'Ihr Kommentar wurde gespeichert.');
        }

        return Response::redirect('index.php?route=gallery&image=' . $imageId . '#comments');
    }

    // =====================================================================
    // Eventkalender
    // =====================================================================

    public function calendar(Request $request): Response
    {
        $eventId = $request->getInt('event', 0);
        if ($eventId > 0) {
            $event = $this->app->calendar()->findById($eventId);
            if ($event === null) {
                return $this->app->renderError(404, 'Termin nicht gefunden', 'Der angeforderte Termin existiert nicht.');
            }
            if (!$this->app->auth()->hasMinRole((string)$event['min_role'])) {
                return $this->app->renderError(403, 'Zugriff verweigert', 'Für diesen Termin fehlen Ihnen die erforderlichen Rechte.');
            }

            $rsvps = $this->app->calendar()->listRsvps($eventId);
            $viewerId = $this->app->auth()->id();
            $myRsvp = null;
            foreach ($rsvps as $r) {
                if ((int)$r['user_id'] === $viewerId) {
                    $myRsvp = $r;
                    break;
                }
            }

            return $this->app->renderPage('community/calendar', [
                'pageTitle' => (string)$event['title'] . ' – Eventkalender',
                'mode' => 'detail',
                'event' => $event,
                'eventHtml' => Bbcode::toHtml((string)($event['description'] ?? '')),
                'rsvps' => $rsvps,
                'myRsvp' => $myRsvp,
                'month' => date('Y-m', (int)$event['starts_at']),
                'monthEvents' => [],
                'upcoming' => [],
            ]);
        }

        $monthParam = $request->getString('month', date('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam)) {
            $monthParam = date('Y-m');
        }

        $firstTs = strtotime($monthParam . '-01 00:00:00') ?: time();
        $lastDay = (int)date('t', $firstTs);
        $endTs = strtotime($monthParam . '-' . str_pad((string)$lastDay, 2, '0', STR_PAD_LEFT) . ' 23:59:59') ?: ($firstTs + 31 * 86400);

        $filterVisible = fn(array $list): array => array_values(array_filter(
            $list,
            fn(array $ev): bool => $this->app->auth()->hasMinRole((string)$ev['min_role'])
        ));

        return $this->app->renderPage('community/calendar', [
            'pageTitle' => 'Eventkalender',
            'mode' => 'month',
            'month' => $monthParam,
            'firstTs' => $firstTs,
            'daysInMonth' => $lastDay,
            'monthEvents' => $filterVisible($this->app->calendar()->listInRange($firstTs, $endTs)),
            'upcoming' => $filterVisible($this->app->calendar()->listUpcoming(10)),
            'event' => null,
            'rsvps' => [],
            'myRsvp' => null,
        ]);
    }

    public function calendarRsvp(Request $request): Response
    {
        $user = $this->app->auth()->user();
        $eventId = $request->postInt('event_id', 0);
        if ($user === null || $eventId <= 0) {
            return Response::redirect('index.php?route=login');
        }

        $event = $this->app->calendar()->findById($eventId);
        if ($event === null || !$this->app->auth()->hasMinRole((string)$event['min_role'])) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Für diesen Termin können Sie keine Rückmeldung geben.');
        }

        $status = $request->postString('status', 'yes');
        $note = $this->app->captcha()->censorText($request->postString('note'));
        if ($this->app->calendar()->setRsvp($eventId, (int)$user['id'], $status, $note)) {
            Session::flash('success', 'Ihre Rückmeldung zum Termin wurde gespeichert.');
        }

        return Response::redirect('index.php?route=calendar&event=' . $eventId);
    }

    // =====================================================================
    // Shoutbox
    // =====================================================================

    public function shoutbox(Request $request): Response
    {
        $page = max(1, $request->getInt('page', 1));
        $perPage = 25;
        $list = $this->app->shoutbox()->listMessages($page, $perPage);
        $pagination = new Pagination($list['total'], $perPage, $page);

        return $this->app->renderPage('community/shoutbox', [
            'pageTitle' => 'Shoutbox',
            'messages' => $list['items'],
            'total' => $list['total'],
            'paginationHtml' => $pagination->render('index.php?route=shoutbox'),
            'canPost' => $this->app->auth()->check() && $this->app->auth()->can('shoutbox.post'),
            'canModerate' => $this->app->auth()->can('shoutbox.moderate'),
        ]);
    }

    public function shoutboxPost(Request $request): Response
    {
        $returnTo = $request->postString('return_to', 'shoutbox');
        $safeTarget = in_array($returnTo, ['home', 'shoutbox'], true) ? $returnTo : 'shoutbox';

        $user = $this->app->auth()->user();
        if ($user === null || !$this->app->auth()->can('shoutbox.post')) {
            Session::flash('warning', 'Bitte melden Sie sich an, um in der Shoutbox zu schreiben.');
            return Response::redirect('index.php?route=' . $safeTarget);
        }

        if (!Security::checkRateLimit('shoutbox_post', $request->clientIp(), 10, 120)) {
            Session::flash('danger', $this->app->translator()->get('error.rate_limit'));
            return Response::redirect('index.php?route=' . $safeTarget);
        }

        try {
            $clean = $this->app->captcha()->censorText($request->postString('body'));
            $this->app->shoutbox()->post((int)$user['id'], (string)$user['username'], $clean, $request->clientIp());
        } catch (\Throwable $ex) {
            Session::flash('danger', $ex->getMessage());
        }

        return Response::redirect('index.php?route=' . $safeTarget);
    }

    public function shoutboxDelete(Request $request): Response
    {
        if (!$this->app->auth()->can('shoutbox.moderate')) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Fehlende Moderationsrechte für die Shoutbox.');
        }
        $id = $request->postInt('id', 0);
        if ($id > 0) {
            $this->app->shoutbox()->delete($id);
            Session::flash('success', 'Shoutbox-Eintrag wurde entfernt.');
        }
        return Response::redirect('index.php?route=shoutbox');
    }
}
