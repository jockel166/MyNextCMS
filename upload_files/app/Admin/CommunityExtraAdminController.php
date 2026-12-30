<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;

/**
 * ACP-Controller für Bildergalerie (Alben + GD-Thumbnails), Eventkalender & Shoutbox.
 */
final class CommunityExtraAdminController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function gallery(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('gal_action');
            try {
                if ($action === 'create_album') {
                    $app->gallery()->createAlbum(
                        $request->postString('title'),
                        $request->postString('description'),
                        $request->postString('min_role', 'guest'),
                        $request->postInt('sorting', 10)
                    );
                    Session::flash('success', 'Galerie-Album wurde angelegt.');
                } elseif ($action === 'delete_album') {
                    $app->gallery()->deleteAlbum($request->postInt('album_id', 0), $app->uploader());
                    Session::flash('success', 'Album (inkl. Bilder) wurde gelöscht.');
                } elseif ($action === 'upload_image') {
                    $albumId = $request->postInt('album_id', 0);
                    $file = $request->file('image');
                    if ($file === null || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        throw new \RuntimeException('Bitte eine gültige Bilddatei (JPG, PNG, WebP) auswählen.');
                    }
                    $fullRes = $app->uploader()->uploadImage($file, 'media', 5242880, 1600, 1600, 'gal');
                    if (!$fullRes['ok']) {
                        throw new \RuntimeException((string)($fullRes['error'] ?? 'Bildupload fehlgeschlagen.'));
                    }
                    $tmpPath = (string)($file['tmp_name'] ?? '');
                    $thumbRes = $app->uploader()->processFile($tmpPath, 'media', 380, 280, 'galthumb');
                    $thumbPath = $thumbRes['ok'] ? (string)$thumbRes['relative_path'] : (string)$fullRes['relative_path'];

                    $app->gallery()->addImage(
                        $albumId,
                        $app->auth()->id(),
                        $request->postString('title', 'Bild'),
                        $request->postString('caption'),
                        (string)$fullRes['relative_path'],
                        $thumbPath
                    );
                    Session::flash('success', 'Bild inkl. Thumbnail wurde zur Galerie hinzugefügt.');
                } elseif ($action === 'delete_image') {
                    $app->gallery()->deleteImage($request->postInt('image_id', 0), $app->uploader());
                    Session::flash('success', 'Bild wurde gelöscht.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=gallery-admin');
        }

        $albums = $app->gallery()->listAlbums();
        $selectedAlbum = $request->getInt('album', isset($albums[0]) ? (int)$albums[0]['id'] : 0);

        return $this->admin->render('community/gallery', [
            'pageTitle' => 'Bildergalerie verwalten',
            'albums' => $albums,
            'selectedAlbum' => $selectedAlbum,
            'images' => $selectedAlbum > 0 ? $app->gallery()->listImages($selectedAlbum) : [],
            'roles' => $app->roles()->all(),
        ]);
    }

    public function calendar(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('cal_action');
            try {
                if ($action === 'create') {
                    $startsAt = strtotime($request->postString('starts_at')) ?: 0;
                    $endsRaw = $request->postString('ends_at');
                    $endsAt = $endsRaw !== '' ? (strtotime($endsRaw) ?: 0) : 0;

                    $app->calendar()->create(
                        $request->postString('title'),
                        $startsAt,
                        (string)$request->post('description', ''),
                        $request->postString('location'),
                        $endsAt,
                        $request->postString('category', 'Community'),
                        $request->postString('min_role', 'guest'),
                        $app->auth()->id()
                    );
                    Session::flash('success', 'Termin wurde im Kalender eingetragen.');
                } elseif ($action === 'delete') {
                    $app->calendar()->delete($request->postInt('id', 0));
                    Session::flash('success', 'Termin wurde gelöscht.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=calendar-admin');
        }

        return $this->admin->render('community/calendar', [
            'pageTitle' => 'Eventkalender verwalten',
            'events' => $app->calendar()->listAll(100),
            'roles' => $app->roles()->all(),
        ]);
    }

    public function shoutbox(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('sb_action');
            if ($action === 'delete') {
                $app->shoutbox()->delete($request->postInt('id', 0));
                Session::flash('success', 'Eintrag wurde gelöscht.');
            } elseif ($action === 'purge') {
                $count = $app->shoutbox()->purgeAll();
                Session::flash('warning', "Shoutbox wurde komplett geleert ({$count} Einträge entfernt).");
            }
            return Response::redirect('index.php?route=shoutbox-admin');
        }

        $list = $app->shoutbox()->listMessages(1, 80);

        return $this->admin->render('community/shoutbox', [
            'pageTitle' => 'Shoutbox moderieren',
            'messages' => $list['items'],
            'total' => $list['total'],
        ]);
    }
}
