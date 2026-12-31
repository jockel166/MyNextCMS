<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\Content;
use MyNextCMS\Services\Pagination;

/**
 * ACP-Controller für Inhalte (News, Artikel, Seiten, Downloads), Kategorien, Themen & Kommentar-Moderation.
 */
final class ContentAdminController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function index(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('content_action');
            if ($action === 'delete') {
                $id = $request->postInt('id', 0);
                if ($id > 0 && $app->contents()->delete($id)) {
                    $app->auth()->audit($app->auth()->id(), 'acp.content_deleted', ['id' => $id], $request->clientIp());
                    Session::flash('success', 'Inhalt wurde gelöscht.');
                }
            } elseif ($action === 'bulk') {
                $bulkOp = $request->postString('bulk_op');
                $rawIds = $request->post('content_id', []);
                $contentIds = [];
                if (is_array($rawIds)) {
                    foreach ($rawIds as $rv) {
                        $s = trim((string)$rv);
                        if (str_starts_with($s, 'link:')) {
                            $s = substr($s, 5);
                        }
                        $cid = (int)$s;
                        if ($cid > 0) {
                            $contentIds[] = $cid;
                        }
                    }
                }
                if ($contentIds === []) {
                    Session::flash('warning', 'Bitte markieren Sie mindestens einen Inhalt.');
                } elseif (in_array($bulkOp, ['publish', 'draft', 'archive', 'delete'], true)) {
                    $cnt = $app->contents()->bulkAction($contentIds, $bulkOp);
                    $app->auth()->audit($app->auth()->id(), 'acp.content_bulk_' . $bulkOp, ['count' => $cnt], $request->clientIp());
                    $labelMap = [
                        'publish' => 'freigegeben',
                        'draft' => 'gesperrt (Entwurf)',
                        'archive' => 'archiviert',
                        'delete' => 'gelöscht',
                    ];
                    Session::flash('success', "{$cnt} Inhalt(e) wurden {$labelMap[$bulkOp]}.");
                }
            }
            return Response::redirect('index.php?route=contents');
        }

        $type = $request->getString('type', 'all');
        $status = $request->getString('status', 'all');
        $catId = $request->getInt('cat', 0);
        $themeId = $request->getInt('theme', 0);
        $idFilter = $request->getInt('id_q', 0);
        $search = $request->getString('q');
        $order = $request->getString('order', 'date_desc');
        $page = max(1, $request->getInt('page', 1));
        $perPage = 25;

        if ($type === 'broken') {
            $res = $this->listBrokenAsContentRows($app, $status, $catId, $search, $idFilter, $order, $page, $perPage);
        } else {
            $res = $app->contents()->listByType($type, $status, $catId, $search, $page, $perPage, $idFilter, $themeId, $order);
        }

        $queryParams = array_filter([
            'route' => 'contents',
            'type' => $type !== 'all' ? $type : null,
            'status' => $status !== 'all' ? $status : null,
            'cat' => $catId > 0 ? $catId : null,
            'theme' => $themeId > 0 ? $themeId : null,
            'id_q' => $idFilter > 0 ? $idFilter : null,
            'q' => $search !== '' ? $search : null,
            'order' => $order !== 'date_desc' ? $order : null,
        ], static fn($v): bool => $v !== null);

        $baseUrl = 'index.php?' . http_build_query($queryParams);

        return $this->admin->render('content/index', [
            'pageTitle' => 'Inhalte verwalten',
            'items' => $res['items'],
            'total' => $res['total'],
            'typeFilter' => $type,
            'statusFilter' => $status,
            'catFilter' => $catId,
            'themeFilter' => $themeId,
            'idFilter' => $idFilter,
            'search' => $search,
            'order' => $order,
            'categories' => $app->contents()->listCategories(),
            'themes' => $app->contents()->listThemesWithCounts(),
            'paginationHtml' => (new Pagination($res['total'], $perPage, $page))->render($baseUrl),
            'typeLabels' => Content::TYPE_LABELS,
        ]);
    }

    public function edit(Request $request): Response
    {
        $app = $this->admin->app();
        $id = $request->isPost() ? $request->postInt('id', 0) : $request->getInt('id', 0);
        $existing = $id > 0 ? $app->contents()->findById($id) : null;
        $error = '';

        if ($request->isPost()) {
            $action = $request->postString('edit_action', 'save');

            if ($action === 'delete_attachment' && $existing !== null) {
                $attId = $request->postInt('attachment_id', 0);
                if ($attId > 0) {
                    $app->attachments()->deleteAttachment($attId);
                    Session::flash('success', 'Anhang wurde entfernt.');
                }
                return Response::redirect('index.php?route=content-edit&id=' . (int)$existing['id']);
            }

            if ($action === 'delete_all_attachments' && $existing !== null) {
                $atts = $app->contents()->listAttachments((int)$existing['id']);
                foreach ($atts as $att) {
                    $app->attachments()->deleteAttachment((int)$att['id']);
                }
                Session::flash('success', count($atts) . ' Anhang/Anhänge wurden entfernt.');
                return Response::redirect('index.php?route=content-edit&id=' . (int)$existing['id']);
            }

            if (($action === 'delete' || $request->postBool('cont_delete')) && $existing !== null) {
                $delId = (int)$existing['id'];
                $app->contents()->delete($delId);
                $app->auth()->audit($app->auth()->id(), 'acp.content_deleted', ['id' => $delId], $request->clientIp());
                Session::flash('success', 'Inhalt #' . $delId . ' wurde dauerhaft gelöscht.');
                return Response::redirect('index.php?route=contents');
            }

            if (($action === 'duplicate' || $request->postBool('cont_duplicate')) && $existing !== null) {
                try {
                    $copyId = $app->contents()->duplicate((int)$existing['id']);
                    $app->auth()->audit($app->auth()->id(), 'acp.content_duplicated', ['source_id' => (int)$existing['id'], 'copy_id' => $copyId], $request->clientIp());
                    Session::flash('success', 'Inhalt wurde als Entwurf dupliziert (#' . $copyId . ').');
                    return Response::redirect('index.php?route=content-edit&id=' . $copyId);
                } catch (\Throwable $ex) {
                    Session::flash('danger', $ex->getMessage());
                    return Response::redirect('index.php?route=content-edit&id=' . (int)$existing['id']);
                }
            }

            try {
                $user = $app->auth()->user();
                $canPublish = $app->auth()->can('content.publish');
                if ($request->post('status') !== null) {
                    $reqStatus = $request->postString('status', 'published');
                } else {
                    $reqStatus = $request->postBool('is_published') ? 'published' : 'draft';
                }
                if (!$canPublish && $reqStatus === 'published') {
                    $reqStatus = 'pending';
                }

                $teaserMode = $request->postString('teaser_template_mode', 'standard');
                if ($request->postBool('remove_teaser_image')) {
                    $teaserImage = '';
                } elseif ($teaserMode === 'dropdown' && $request->post('teaser_image_select') !== null) {
                    $teaserImage = trim($request->postString('teaser_image_select', ''));
                } else {
                    $teaserImage = $request->post('teaser_image') !== null
                        ? trim($request->postString('teaser_image'))
                        : (string)($existing['teaser_image'] ?? '');
                }
                $teaserFile = $request->file('teaser_image_file');
                if ($teaserFile !== null && (int)($teaserFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $upImg = $app->uploader()->uploadImage($teaserFile, 'media', 4 * 1024 * 1024, 1600, 1200, 'teaser');
                    if (!$upImg['ok']) {
                        throw new \RuntimeException((string)($upImg['error'] ?? 'Teaser-Bild-Upload fehlgeschlagen.'));
                    }
                    $teaserImage = (string)($upImg['relative_path'] ?? '');
                }

                $publishedAtTs = 0;
                if ($request->postBool('reset_time')) {
                    $publishedAtTs = time();
                } else {
                    $pubD = $request->postInt('pub_d', 0);
                    $pubM = $request->postInt('pub_m', 0);
                    $pubY = $request->postInt('pub_y', 0);
                    if ($pubD > 0 && $pubM > 0 && $pubY >= 1970) {
                        $pubH = max(0, min(23, $request->postInt('pub_h', 0)));
                        $pubMin = max(0, min(59, $request->postInt('pub_min', 0)));
                        $ts = mktime($pubH, $pubMin, 0, $pubM, $pubD, $pubY);
                        if ($ts !== false && $ts > 0) {
                            $publishedAtTs = $ts;
                        }
                    } else {
                        $pubInput = trim($request->postString('published_at_input'));
                        if ($pubInput !== '') {
                            $parsed = strtotime($pubInput);
                            if ($parsed !== false && $parsed > 0) {
                                $publishedAtTs = $parsed;
                            }
                        }
                    }
                }

                $categoryId = $request->postInt('category_id', 0);
                $themeId = $request->postInt('theme_id', 0);
                $newThemeTitle = trim($request->postString('new_theme_title'));
                if ($newThemeTitle !== '') {
                    $themeId = $app->contents()->findOrCreateTheme($newThemeTitle, $categoryId);
                }

                $postedAuthor = trim($request->postString('author_name'));
                $defaultAuthor = $existing !== null
                    ? (string)($existing['author_name'] ?? 'Admin')
                    : ($user !== null ? (string)$user['username'] : 'Admin');

                $expiresAtTs = 0;
                $expD = $request->postInt('exp_d', 0);
                $expM = $request->postInt('exp_m', 0);
                $expY = $request->postInt('exp_y', 0);
                if ($expD > 0 && $expM > 0 && $expY >= 1970) {
                    $expH = max(0, min(23, $request->postInt('exp_h', 0)));
                    $expMin = max(0, min(59, $request->postInt('exp_min', 0)));
                    $tsExp = mktime($expH, $expMin, 0, $expM, $expD, $expY);
                    if ($tsExp !== false && $tsExp > 0) {
                        $expiresAtTs = $tsExp;
                    }
                } else {
                    $expInput = trim($request->postString('expires_at_input'));
                    if ($expInput !== '') {
                        $parsedExp = strtotime($expInput);
                        if ($parsedExp !== false && $parsedExp > 0) {
                            $expiresAtTs = $parsedExp;
                        }
                    }
                }

                $allowRating = $request->post('allow_rating') === null ? true : $request->postBool('allow_rating');
                $allowPrint = $request->post('allow_print') === null ? true : $request->postBool('allow_print');

                // Einheitliches Quellen-Feld (1 Textarea wie auf mynextgaming.de: URL, "Name | URL" oder BBCode je Zeile)
                $sourceTextRaw = $request->post('source_text');
                $sourceName = $request->postString('source_name');
                $sourceUrl = $request->postString('source_url');
                $sourceText = '';
                if ($sourceTextRaw !== null) {
                    $sourceText = trim((string)$sourceTextRaw);
                    $sourceName = '';
                    $sourceUrl = '';
                    $srcLines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $sourceText) ?: []), static fn(string $l): bool => $l !== ''));
                    if (count($srcLines) === 1) {
                        $line = $srcLines[0];
                        if (preg_match('/^\[url=([^\]]+)\](.*?)\[\/url\]$/i', $line, $um) === 1) {
                            $sourceUrl = trim($um[1]);
                            $sourceName = trim($um[2]);
                        } elseif (preg_match('/^(.+?)\s*\|\s*(https?:\/\/\S+)$/i', $line, $pm) === 1) {
                            $sourceName = trim($pm[1]);
                            $sourceUrl = trim($pm[2]);
                        } elseif (preg_match('/^https?:\/\/\S+$/i', $line) === 1) {
                            $sourceUrl = $line;
                        } else {
                            $sourceName = $line;
                        }
                    }
                }

                $cTypePosted = $request->postString('content_type', 'news');
                $rawExtOrFile = trim($request->postString('external_url'));
                $extUrlPosted = $rawExtOrFile;
                $downloadFilePath = $existing !== null ? (string)($existing['download_file'] ?? '') : '';
                $autoDiskSize = 0;

                if ($cTypePosted === 'download') {
                    $firstLine = '';
                    foreach (preg_split('/\r?\n/', $rawExtOrFile) ?: [] as $ln) {
                        $ln = trim($ln);
                        if ($ln !== '') {
                            $firstLine = $ln;
                            break;
                        }
                    }
                    if ($firstLine === '') {
                        $extUrlPosted = '';
                        $downloadFilePath = '';
                    } elseif (preg_match('#^https?://#i', $firstLine) === 1) {
                        $extUrlPosted = \MyNextCMS\Core\Security::sanitizeUrl($firstLine, false);
                        $downloadFilePath = '';
                    } else {
                        $cleanDl = basename(str_replace('\\', '/', $firstLine));
                        $downloadFilePath = ($cleanDl !== '' && $cleanDl !== '.' && $cleanDl !== '..')
                            ? ('uploads/downloads/' . $cleanDl)
                            : '';
                        $extUrlPosted = '';
                        if ($downloadFilePath !== '' && is_file(MNC_ROOT . '/' . $downloadFilePath)) {
                            $autoDiskSize = (int)(@filesize(MNC_ROOT . '/' . $downloadFilePath) ?: 0);
                        }
                    }
                } elseif ($cTypePosted === 'link' && \MyNextCMS\Core\Security::sanitizeUrl($extUrlPosted, false) === '') {
                    throw new \InvalidArgumentException('Bitte eine gültige Webadresse (https://...) für den Verweis angeben.');
                }

                $payload = [
                    'content_type' => $cTypePosted,
                    'category_id' => $categoryId,
                    'theme_id' => $themeId,
                    'title' => $request->postString('title'),
                    'slug' => $request->postString('slug'),
                    'teaser' => $request->postString('teaser'),
                    'body' => (string)$request->post('body', ''),
                    'teaser_image' => $teaserImage,
                    'external_url' => $extUrlPosted,
                    'source_name' => $sourceName,
                    'source_url' => $sourceUrl,
                    'source_text' => $sourceText,
                    'min_role' => $request->postString('min_role', 'guest'),
                    'status' => $reqStatus,
                    'allow_comments' => $request->postBool('allow_comments'),
                    'allow_rating' => $allowRating,
                    'allow_print' => $allowPrint,
                    'attachment_display_mode' => $request->postString('attachment_display_mode', 'gallery'),
                    'require_dl_terms' => $request->postBool('require_dl_terms'),
                    'is_pinned' => $request->postBool('is_pinned'),
                    'is_broken' => $request->post('is_broken') !== null ? $request->postBool('is_broken') : !empty($existing['is_broken']),
                    'reset_counter' => $request->postBool('reset_counter'),
                    'published_at' => $publishedAtTs,
                    'expires_at' => $expiresAtTs,
                    'author_id' => $user !== null ? (int)$user['id'] : 0,
                    'author_name' => $postedAuthor !== '' ? $postedAuthor : $defaultAuthor,
                ];

                if ($cTypePosted === 'download') {
                    $payload['download_file'] = $downloadFilePath;
                    $payload['download_size'] = $autoDiskSize > 0
                        ? $autoDiskSize
                        : ($existing !== null ? (int)($existing['download_size'] ?? 0) : 0);
                }

                $manualSizeKb = $request->postInt('download_size_kb', -1);
                if ($manualSizeKb >= 0 && $request->post('download_size_kb') !== '') {
                    if (!array_key_exists('download_file', $payload)) {
                        $payload['download_file'] = $downloadFilePath;
                    }
                    $payload['download_size'] = $manualSizeKb * 1024;
                }

                // Optionaler Download-Datei-Upload
                $dlFile = $request->file('download_upload');
                if ($dlFile !== null && (int)($dlFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $stored = $app->attachments()->storeFile($dlFile, 'downloads');
                    if (!$stored['ok']) {
                        throw new \RuntimeException((string)($stored['error'] ?? 'Download-Upload fehlgeschlagen.'));
                    }
                    $payload['download_file'] = (string)$stored['relative_path'];
                    $payload['download_size'] = (int)$stored['file_size'];
                }

                if ($existing === null) {
                    $savedId = $app->contents()->create($payload);
                    $app->auth()->audit($app->auth()->id(), 'acp.content_created', ['id' => $savedId], $request->clientIp());
                    Session::flash('success', 'Inhalt wurde erfolgreich erstellt.');
                } else {
                    $savedId = (int)$existing['id'];
                    $app->contents()->update($savedId, $payload);
                    $app->auth()->audit($app->auth()->id(), 'acp.content_updated', ['id' => $savedId], $request->clientIp());
                    Session::flash('success', 'Inhalt wurde aktualisiert.');
                }

                // Vorab per HTML5-Drag-&-Drop hochgeladene Anhänge dem Beitrag zuordnen
                $pendingRaw = $request->post('pending_attachment_ids', []);
                if (is_array($pendingRaw) && $pendingRaw !== []) {
                    $app->attachments()->attachOrphanIds($savedId, array_map('intval', $pendingRaw), $app->auth()->id(), 'content');
                } elseif (is_string($pendingRaw) && trim($pendingRaw) !== '') {
                    $ids = array_map('intval', array_filter(explode(',', $pendingRaw)));
                    if ($ids !== []) {
                        $app->attachments()->attachOrphanIds($savedId, $ids, $app->auth()->id(), 'content');
                    }
                }

                // Optionaler Anhang-/Mehrfach-Bildupload (unterstützt Einzel- & Mehrfachauswahl)
                $attRaw = $request->file('attachment_upload');
                if ($attRaw !== null) {
                    $attFiles = [];
                    if (isset($attRaw['name']) && is_array($attRaw['name'])) {
                        $countFiles = count($attRaw['name']);
                        for ($fi = 0; $fi < $countFiles; $fi++) {
                            $attFiles[] = [
                                'name' => $attRaw['name'][$fi] ?? '',
                                'type' => $attRaw['type'][$fi] ?? '',
                                'tmp_name' => $attRaw['tmp_name'][$fi] ?? '',
                                'error' => $attRaw['error'][$fi] ?? UPLOAD_ERR_NO_FILE,
                                'size' => $attRaw['size'][$fi] ?? 0,
                            ];
                        }
                    } else {
                        $attFiles[] = $attRaw;
                    }
                    $attErrors = [];
                    foreach ($attFiles as $singleAtt) {
                        if ((int)($singleAtt['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                            $attRes = $app->attachments()->uploadAttachment($singleAtt, 'content', $savedId, $app->auth()->id());
                            if (!$attRes['ok']) {
                                $attErrors[] = (string)($attRes['error'] ?? 'Fehler');
                            }
                        }
                    }
                    if ($attErrors !== []) {
                        Session::flash('warning', 'Inhalt gespeichert, aber Anhang-Upload fehlgeschlagen: ' . implode(' | ', $attErrors));
                    }
                }

                // Optionaler automatischer Navigations-Link (Schritt 4/4: „Neuen Link erstellen“)
                $navTarget = trim($request->postString('create_nav_target', ''));
                if ($navTarget !== '' && $savedId > 0) {
                    $cTypeForUrl = (string)$payload['content_type'];
                    $navRouteSlug = match ($cTypeForUrl) {
                        'article' => 'articles',
                        'download' => 'downloads',
                        'page' => 'page',
                        'link' => 'links',
                        default => 'news',
                    };
                    $navUrl = 'index.php?route=' . $navRouteSlug . '&id=' . $savedId;
                    $navTitle = mb_substr(trim((string)$payload['title']), 0, 100);
                    $navRole = (string)($payload['min_role'] ?? 'guest');
                    if (str_starts_with($navTarget, 'zone:')) {
                        $z = substr($navTarget, 5);
                        if (in_array($z, ['top', 'footer'], true) && $navTitle !== '') {
                            $app->navigation()->createNavItem($navTitle, $navUrl, 0, $z, 50, $navRole);
                        }
                    } elseif (str_starts_with($navTarget, 'parent:')) {
                        $pid = (int)substr($navTarget, 7);
                        $pRow = $pid > 0 ? $app->navigation()->findNavItem($pid) : null;
                        if ($pRow !== null && $navTitle !== '') {
                            $app->navigation()->createNavItem($navTitle, $navUrl, $pid, (string)$pRow['menu_zone'], 50, $navRole);
                        }
                    }
                }

                return Response::redirect('index.php?route=content-edit&id=' . $savedId);
            } catch (\Throwable $ex) {
                $error = $ex->getMessage();
            }
        }

        // Alle verfügbaren Aufmacher-Grafiken aus uploads/catimages/ scannen (für Drop-Down-Vorlage)
        $catImages = [];
        $catDir = MNC_ROOT . '/uploads/catimages';
        if (is_dir($catDir)) {
            $entries = @scandir($catDir);
            if (is_array($entries)) {
                foreach ($entries as $fn) {
                    if ($fn === '.' || $fn === '..' || !is_file($catDir . '/' . $fn)) {
                        continue;
                    }
                    if (preg_match('/\.(?:jpg|jpeg|png|gif|webp|svg)$/i', $fn) === 1) {
                        $catImages[] = 'uploads/catimages/' . $fn;
                    }
                }
                natcasesort($catImages);
                $catImages = array_values($catImages);
            }
        }

        // Navigations-Zielkategorien für „Neuen Link erstellen“
        $navLinkTargets = [
            ['value' => 'zone:top', 'label' => 'Hauptmenü (Oben)'],
            ['value' => 'zone:footer', 'label' => 'Fußzeile (Unten)'],
        ];
        foreach ($app->navigation()->listAllNavItems() as $ni) {
            if ((int)($ni['parent_id'] ?? 0) === 0 && !empty($ni['is_active'])) {
                $zLbl = (string)($ni['menu_zone'] ?? 'top') === 'footer' ? 'Unten' : 'Oben';
                $navLinkTargets[] = [
                    'value' => 'parent:' . (int)$ni['id'],
                    'label' => '↳ ' . (string)$ni['title'] . ' (' . $zLbl . ')',
                ];
            }
        }

        // Verfügbare Dateien aus uploads/downloads/ scannen (für „Download suchen / hinzufügen“)
        $downloadFiles = [];
        $dlScanDir = MNC_ROOT . '/uploads/downloads';
        if (is_dir($dlScanDir)) {
            $dlEntries = @scandir($dlScanDir);
            if (is_array($dlEntries)) {
                foreach ($dlEntries as $fn) {
                    if ($fn === '.' || $fn === '..' || !is_file($dlScanDir . '/' . $fn)) {
                        continue;
                    }
                    if (preg_match('/\.(?:php|phtml|htaccess|html?)$/i', $fn) === 1) {
                        continue;
                    }
                    $downloadFiles[] = [
                        'name' => $fn,
                        'size_kb' => (int)round(((int)(@filesize($dlScanDir . '/' . $fn) ?: 0)) / 1024),
                    ];
                }
                usort($downloadFiles, static fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));
            }
        }

        $attachments = $existing !== null ? $app->contents()->listAttachments((int)$existing['id']) : [];

        // Auch lokales Teaser-Vorschaubild (kein Kategorie-Icon) sowie im Text referenzierte Medienbilder in „Alle Bilder im Überblick“ anzeigen
        if ($existing !== null) {
            $seenPaths = [];
            foreach ($attachments as $at) {
                $seenPaths[ltrim(str_replace('\\', '/', (string)($at['stored_name'] ?? '')), '/')] = true;
            }
            $teaserCand = ltrim(str_replace('\\', '/', trim((string)($existing['teaser_image'] ?? ''))), '/');
            if (
                $teaserCand !== ''
                && !str_contains($teaserCand, '..')
                && !isset($seenPaths[$teaserCand])
                && str_starts_with($teaserCand, 'uploads/')
                && !str_starts_with($teaserCand, 'uploads/catimages/')
                && preg_match('/\.(?:jpe?g|png|gif|webp)$/i', $teaserCand) === 1
                && preg_match('/_icon\.(?:jpe?g|png|gif|webp)$/i', basename($teaserCand)) !== 1
            ) {
                $teaserDisk = MNC_ROOT . '/' . $teaserCand;
                if (is_file($teaserDisk)) {
                    $tDim = @getimagesize($teaserDisk);
                    $isSmallIcon = is_array($tDim) && (int)($tDim[0] ?? 0) > 0 && (int)$tDim[0] < 240;
                    if (!$isSmallIcon) {
                        $seenPaths[$teaserCand] = true;
                        array_unshift($attachments, [
                            'id' => 0,
                            'stored_name' => $teaserCand,
                            'original_name' => basename($teaserCand),
                            'is_image' => 1,
                            'is_inline_ref' => 1,
                        ]);
                    }
                }
            }
            if (!empty($existing['body']) && preg_match_all('/\[(?:img|imgl|imgr|imglight|lightbox)(?:=([^\]]+))?\]([^\[]+)\[\/(?:img|imgl|imgr|imglight|lightbox)\]/i', (string)$existing['body'], $bm, PREG_SET_ORDER)) {
                foreach ($bm as $match) {
                    foreach ([(string)($match[2] ?? ''), (string)($match[1] ?? '')] as $candRaw) {
                        $cand = ltrim(str_replace('\\', '/', trim($candRaw)), '/');
                        if ($cand === '' || str_contains($cand, '..') || isset($seenPaths[$cand])) {
                            continue;
                        }
                        if (!str_starts_with($cand, 'uploads/')) {
                            continue;
                        }
                        if (preg_match('/\.(?:jpe?g|png|gif|webp)$/i', $cand) !== 1) {
                            continue;
                        }
                        if (!is_file(MNC_ROOT . '/' . $cand)) {
                            continue;
                        }
                        $seenPaths[$cand] = true;
                        $attachments[] = [
                            'id' => 0,
                            'stored_name' => $cand,
                            'original_name' => basename($cand),
                            'is_image' => 1,
                            'is_inline_ref' => 1,
                        ];
                    }
                }
            }
        }

        return $this->admin->render('content/edit', [
            'pageTitle' => $existing !== null ? 'Inhalt bearbeiten' : 'Neuen Inhalt verfassen',
            'item' => $existing,
            'categories' => $app->contents()->listCategories(),
            'themes' => $app->contents()->listThemesWithCounts(),
            'attachments' => $attachments,
            'catImages' => $catImages,
            'downloadFiles' => $downloadFiles,
            'navLinkTargets' => $navLinkTargets,
            'roles' => $app->roles()->all(),
            'typeLabels' => Content::TYPE_LABELS,
            'error' => $error,
        ]);
    }

    /**
     * AJAX-/HTML5-Sofort-Upload & -Löschen von Teaser-/Inhaltsbildern (auch bereits vor dem ersten Speichern).
     */
    public function uploadImages(Request $request): Response
    {
        $app = $this->admin->app();
        $action = $request->postString('upload_action', 'upload');
        $contentId = max(0, $request->postInt('content_id', 0));
        $ownerId = $app->auth()->id();

        if ($action === 'delete') {
            $attId = $request->postInt('attachment_id', 0);
            if ($attId <= 0) {
                return Response::json(['ok' => false, 'error' => 'Ungültige Bild-ID.'], 400);
            }
            $row = $app->db()->fetchOne(
                'SELECT id, scope, target_id, owner_id FROM ' . $app->db()->table('attachments') . ' WHERE id = ? LIMIT 1',
                [$attId]
            );
            if ($row === null || (string)$row['scope'] !== 'content') {
                return Response::json(['ok' => false, 'error' => 'Anhang nicht gefunden.'], 404);
            }
            if ((int)$row['target_id'] === 0 && (int)$row['owner_id'] !== $ownerId) {
                return Response::json(['ok' => false, 'error' => 'Zugriff verweigert.'], 403);
            }
            $app->attachments()->deleteAttachment($attId);
            return Response::json(['ok' => true, 'deleted_id' => $attId]);
        }

        if ($action === 'delete_all') {
            $deleted = 0;
            if ($contentId > 0) {
                foreach ($app->contents()->listAttachments($contentId) as $att) {
                    if ($app->attachments()->deleteAttachment((int)$att['id'])) {
                        $deleted++;
                    }
                }
            }
            $pendingRaw = $request->postString('pending_ids', '');
            if ($pendingRaw !== '') {
                foreach (array_filter(array_map('intval', explode(',', $pendingRaw))) as $pid) {
                    $row = $app->db()->fetchOne(
                        'SELECT id, target_id, owner_id FROM ' . $app->db()->table('attachments') . " WHERE id = ? AND scope = 'content' LIMIT 1",
                        [$pid]
                    );
                    if ($row !== null && (int)$row['target_id'] === 0 && (int)$row['owner_id'] === $ownerId) {
                        if ($app->attachments()->deleteAttachment($pid)) {
                            $deleted++;
                        }
                    }
                }
            }
            return Response::json(['ok' => true, 'deleted' => $deleted]);
        }

        $attRaw = $request->file('files');
        if ($attRaw === null) {
            $attRaw = $request->file('attachment_upload');
        }
        if ($attRaw === null) {
            return Response::json(['ok' => false, 'error' => 'Bitte mindestens eine Bilddatei auswählen.'], 400);
        }

        $files = [];
        if (isset($attRaw['name']) && is_array($attRaw['name'])) {
            $cnt = count($attRaw['name']);
            for ($i = 0; $i < $cnt; $i++) {
                $files[] = [
                    'name' => $attRaw['name'][$i] ?? '',
                    'type' => $attRaw['type'][$i] ?? '',
                    'tmp_name' => $attRaw['tmp_name'][$i] ?? '',
                    'error' => $attRaw['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $attRaw['size'][$i] ?? 0,
                ];
            }
        } else {
            $files[] = $attRaw;
        }

        $maxMb = max(1, min(128, $app->config()->getInt('fileservice_max_mb', 10)));
        $maxBytes = $maxMb * 1024 * 1024;
        $uploaded = [];
        $errors = [];

        foreach ($files as $f) {
            if ((int)($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $res = $app->attachments()->uploadAttachment($f, 'content', $contentId, $ownerId, $maxBytes);
            if (!empty($res['ok'])) {
                $uploaded[] = [
                    'id' => (int)($res['id'] ?? 0),
                    'stored_name' => (string)($res['relative_path'] ?? ''),
                    'original_name' => (string)($res['original_name'] ?? basename((string)($res['relative_path'] ?? ''))),
                    'file_size' => (int)($res['file_size'] ?? 0),
                    'is_image' => !empty($res['is_image']),
                ];
            } else {
                $errors[] = (string)($f['name'] ?? 'Datei') . ': ' . (string)($res['error'] ?? 'Upload fehlgeschlagen');
            }
        }

        return Response::json([
            'ok' => $uploaded !== [],
            'items' => $uploaded,
            'errors' => $errors,
        ], $uploaded !== [] ? 200 : 400);
    }

    public function themes(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('theme_action');
            try {
                if ($action === 'create') {
                    $tid = $app->contents()->createTheme(
                        $request->postString('title'),
                        $request->postInt('category_id', 0),
                        $request->postString('description'),
                        $request->postInt('sorting', 0)
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.content_theme_created', ['id' => $tid], $request->clientIp());
                    Session::flash('success', 'Themenbereich wurde angelegt.');
                } elseif ($action === 'update') {
                    $tid = $request->postInt('id', 0);
                    if ($request->postBool('delete_confirm') && $tid > 0) {
                        if ($app->contents()->deleteTheme($tid)) {
                            $app->auth()->audit($app->auth()->id(), 'acp.content_theme_deleted', ['id' => $tid], $request->clientIp());
                            Session::flash('success', 'Themenbereich wurde gelöscht.');
                        }
                        return Response::redirect('index.php?route=content-themes');
                    }
                    if (!$app->contents()->updateTheme(
                        $tid,
                        $request->postString('title'),
                        $request->postInt('category_id', 0),
                        $request->postString('description'),
                        $request->postInt('sorting', 0)
                    )) {
                        throw new \RuntimeException('Themenbereich wurde nicht gefunden.');
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.content_theme_updated', ['id' => $tid], $request->clientIp());
                    Session::flash('success', 'Themenbereich wurde aktualisiert.');
                    return Response::redirect('index.php?route=content-themes&edit=' . $tid);
                } elseif ($action === 'delete') {
                    $tid = $request->postInt('id', 0);
                    if ($app->contents()->deleteTheme($tid)) {
                        $app->auth()->audit($app->auth()->id(), 'acp.content_theme_deleted', ['id' => $tid], $request->clientIp());
                        Session::flash('success', 'Themenbereich wurde gelöscht.');
                    }
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=content-themes');
        }

        $editId = $request->getInt('edit', 0);
        return $this->admin->render('content/themes', [
            'pageTitle' => 'Inhalts-Themen verwalten',
            'themes' => $app->contents()->listThemesWithCounts(),
            'categories' => $app->contents()->listCategories(),
            'editTheme' => $editId > 0 ? $app->contents()->findTheme($editId) : null,
            'typeLabels' => Content::TYPE_LABELS,
        ]);
    }

    public function categories(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('cat_action');
            try {
                if ($action === 'create') {
                    $imagePath = $this->resolveCategoryImageUpload($request, $request->postString('existing_image'));
                    $catId = $app->contents()->createCategory(
                        $request->postString('content_type', 'news'),
                        $request->postString('title'),
                        $request->postString('description'),
                        $request->postInt('sorting', 0),
                        $request->postString('min_role', 'guest'),
                        $request->postInt('parent_id', 0),
                        $imagePath
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.content_category_created', ['id' => $catId], $request->clientIp());
                    Session::flash('success', 'Kategorie wurde angelegt.');
                } elseif ($action === 'update') {
                    $catId = $request->postInt('id', 0);
                    $existing = $app->contents()->findCategory($catId);
                    if ($existing === null) {
                        throw new \RuntimeException('Kategorie wurde nicht gefunden.');
                    }
                    if ($request->postBool('delete_confirm')) {
                        $delModeRaw = $request->postString('delete_mode', 'keep');
                        $delMode = 'keep';
                        $moveToId = 0;
                        if ($delModeRaw === 'delete_items') {
                            $delMode = 'delete_items';
                        } elseif (str_starts_with($delModeRaw, 'move:')) {
                            $delMode = 'move';
                            $moveToId = (int)substr($delModeRaw, 5);
                        }
                        if ($app->contents()->deleteCategory($catId, $delMode, $moveToId)) {
                            $app->auth()->audit($app->auth()->id(), 'acp.content_category_deleted', ['id' => $catId, 'mode' => $delMode], $request->clientIp());
                            Session::flash('success', 'Kategorie wurde entfernt.');
                        }
                        return Response::redirect('index.php?route=content-categories');
                    }
                    $baseImage = $request->postBool('remove_image')
                        ? ''
                        : $request->postString('existing_image', (string)($existing['teaser_image'] ?? ''));
                    $imagePath = $this->resolveCategoryImageUpload($request, $baseImage);

                    $app->contents()->updateCategory(
                        $catId,
                        $request->postString('content_type', (string)$existing['content_type']),
                        $request->postString('title'),
                        $request->postString('description'),
                        $request->postInt('sorting', 0),
                        $request->postString('min_role', 'guest'),
                        $request->postInt('parent_id', 0),
                        $imagePath
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.content_category_updated', ['id' => $catId], $request->clientIp());
                    Session::flash('success', 'Kategorie wurde aktualisiert.');
                    return Response::redirect('index.php?route=content-categories&edit=' . $catId);
                } elseif ($action === 'delete') {
                    $delId = $request->postInt('id', 0);
                    if ($app->contents()->deleteCategory($delId)) {
                        $app->auth()->audit($app->auth()->id(), 'acp.content_category_deleted', ['id' => $delId], $request->clientIp());
                        Session::flash('success', 'Kategorie wurde entfernt.');
                    }
                } elseif ($action === 'upload_icon') {
                    $file = $request->file('icon_file');
                    if ($file === null || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        throw new \RuntimeException('Bitte wählen Sie eine Bilddatei (JPG, PNG oder WebP) aus.');
                    }
                    $up = $app->uploader()->uploadImage($file, 'catimages', 2 * 1024 * 1024, 512, 512, 'cat');
                    if (!$up['ok']) {
                        throw new \RuntimeException((string)($up['error'] ?? 'Kategorie-Bild konnte nicht hochgeladen werden.'));
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.category_image_uploaded', ['file' => $up['relative_path'] ?? ''], $request->clientIp());
                    Session::flash('success', 'Neues Kategorie-Bild „' . (string)($up['filename'] ?? '') . '“ wurde hochgeladen.');
                    return Response::redirect('index.php?route=content-categories&mode=icon');
                } elseif ($action === 'delete_icon') {
                    $iconPath = trim($request->postString('icon_path'));
                    if (preg_match('#^uploads/catimages/[a-zA-Z0-9_\-]+\.(?:jpg|jpeg|png|webp|gif)$#i', $iconPath) !== 1) {
                        throw new \RuntimeException('Ungültiger Kategorie-Bildpfad.');
                    }
                    $app->contents()->clearCategoryImage($iconPath);
                    $app->uploader()->deleteRelative($iconPath);
                    $app->auth()->audit($app->auth()->id(), 'acp.category_image_deleted', ['file' => $iconPath], $request->clientIp());
                    Session::flash('success', 'Kategorie-Bild wurde aus dem Archiv entfernt.');
                    return Response::redirect('index.php?route=content-categories&mode=icon');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=content-categories');
        }

        $editId = $request->getInt('edit', 0);
        $editCategory = $editId > 0 ? $app->contents()->findCategory($editId) : null;
        $modeParam = $request->getString('mode');
        $catMode = $editCategory !== null ? 'edit' : ($modeParam === 'icon' ? 'icon' : 'new');

        return $this->admin->render('content/categories', [
            'pageTitle' => 'Inhalts-Kategorien',
            'categories' => $app->contents()->listCategoriesWithCounts(),
            'editCategory' => $editCategory,
            'catMode' => $catMode,
            'categoryImages' => Content::listCategoryImages(),
            'builtinIcons' => Content::listBuiltinCategoryIcons(),
            'imageUsage' => $app->contents()->categoryImageUsageCounts(),
            'typeLabels' => Content::TYPE_LABELS,
            'roles' => $app->roles()->all(),
        ]);
    }

    private function resolveCategoryImageUpload(Request $request, string $fallbackImage): string
    {
        $file = $request->file('teaser_image_file');
        if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = $this->admin->app()->uploader()->uploadImage($file, 'catimages', 2 * 1024 * 1024, 512, 512, 'cat');
            if (!$up['ok']) {
                throw new \RuntimeException((string)($up['error'] ?? 'Kategorie-Bild-Upload fehlgeschlagen.'));
            }
            return (string)($up['relative_path'] ?? '');
        }
        return trim($fallbackImage);
    }

    public function comments(Request $request): Response
    {
        $app = $this->admin->app();
        $filter = $request->getString('filter', 'all');
        if (!in_array($filter, ['all', 'content', 'poll', 'gallery', 'pending', 'hidden'], true)) {
            $filter = 'all';
        }
        $page = max(1, $request->getInt('page', 1));
        $editId = $request->getInt('edit', 0);

        if ($request->isPost()) {
            $action = $request->postString('comment_action');
            $postFilter = $request->postString('filter', $filter);
            if (!in_array($postFilter, ['all', 'content', 'poll', 'gallery', 'pending', 'hidden'], true)) {
                $postFilter = 'all';
            }
            $cid = $request->postInt('id', 0);

            try {
                if ($action === 'update' && $cid > 0) {
                    $app->comments()->updateComment(
                        $cid,
                        $request->postString('author_name'),
                        (string)$request->post('body', '')
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.comment_updated', ['id' => $cid], $request->clientIp());
                    Session::flash('success', 'Kommentar #' . $cid . ' wurde gespeichert.');
                    return Response::redirect('index.php?route=comments&edit=' . $cid);
                } elseif ($action === 'bulk_delete') {
                    $rawIds = $request->post('comment_ids', []);
                    $ids = is_array($rawIds) ? array_map('intval', $rawIds) : [];
                    $deleted = $app->comments()->deleteMany($ids);
                    $app->auth()->audit($app->auth()->id(), 'acp.comments_bulk_deleted', ['count' => $deleted], $request->clientIp());
                    Session::flash($deleted > 0 ? 'success' : 'warning', sprintf('%d Kommentar(e) dauerhaft gelöscht.', $deleted));
                } elseif ($cid > 0) {
                    if ($action === 'approve') {
                        $app->comments()->setStatus($cid, 'approved');
                        Session::flash('success', 'Kommentar freigegeben.');
                    } elseif ($action === 'hide') {
                        $app->comments()->setStatus($cid, 'hidden');
                        Session::flash('warning', 'Kommentar ausgeblendet.');
                    } elseif ($action === 'delete') {
                        $app->comments()->delete($cid);
                        Session::flash('success', 'Kommentar dauerhaft gelöscht.');
                    }
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }

            $redir = 'index.php?route=comments';
            if ($postFilter !== 'all') {
                $redir .= '&filter=' . rawurlencode($postFilter);
            }
            return Response::redirect($redir);
        }

        if ($editId > 0) {
            $editComment = $app->comments()->findById($editId);
            if ($editComment !== null) {
                return $this->admin->render('content/comments', [
                    'pageTitle' => 'Kommentar bearbeiten',
                    'editComment' => $editComment,
                    'comments' => [],
                    'filter' => $filter,
                    'page' => 1,
                    'total' => 0,
                    'totalPages' => 1,
                ]);
            }
            Session::flash('warning', 'Kommentar wurde nicht gefunden.');
        }

        $paged = $app->comments()->listPaginated($filter, $page, 15);
        $contentTypes = [];
        $contentIds = [];
        foreach ($paged['items'] as $item) {
            if ((string)($item['scope'] ?? '') === 'content' && (int)($item['target_id'] ?? 0) > 0) {
                $contentIds[] = (int)$item['target_id'];
            }
        }
        $contentIds = array_values(array_unique($contentIds));
        if ($contentIds !== []) {
            $ph = \MyNextCMS\Core\Database::placeholders(count($contentIds));
            $cRows = $app->db()->fetchAll(
                'SELECT id, content_type, slug FROM ' . $app->db()->table('contents') . " WHERE id IN ({$ph})",
                $contentIds
            );
            foreach ($cRows as $cr) {
                $contentTypes[(int)$cr['id']] = [
                    'type' => (string)$cr['content_type'],
                    'slug' => (string)$cr['slug'],
                ];
            }
        }

        return $this->admin->render('content/comments', [
            'pageTitle' => 'Kommentare',
            'editComment' => null,
            'comments' => $paged['items'],
            'contentTypes' => $contentTypes,
            'filter' => $filter,
            'page' => $paged['page'],
            'total' => $paged['total'],
            'totalPages' => $paged['total_pages'],
        ]);
    }

    /**
     * Lädt alle als defekt gemeldeten Inhalte (Links & Downloads in mnc_contents) für Filter „Defekter Inhalt“.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    private function listBrokenAsContentRows(
        \MyNextCMS\Core\App $app,
        string $status,
        int $catId,
        string $search,
        int $idFilter,
        string $order,
        int $page,
        int $perPage
    ): array {
        $db = $app->db();
        $brTbl = $db->table('broken_reports');
        $cTbl = $db->table('contents');
        $catTbl = $db->table('content_categories');
        $thTbl = $db->table('content_themes');
        $uTbl = $db->table('users');

        $where = ["(c.is_broken = 1 OR EXISTS (SELECT 1 FROM {$brTbl} br WHERE br.scope IN ('download', 'link') AND br.target_id = c.id AND br.status = 'open'))"];
        $params = [];
        if ($status !== '' && $status !== 'all') {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        if ($catId > 0) {
            $where[] = '(c.category_id = ? OR cat.parent_id = ?)';
            $params[] = $catId;
            $params[] = $catId;
        }
        if ($idFilter > 0) {
            $where[] = 'c.id = ?';
            $params[] = $idFilter;
        }
        if (trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = '(LOWER(c.title) LIKE LOWER(?) OR LOWER(c.body) LIKE LOWER(?) OR LOWER(c.external_url) LIKE LOWER(?))';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $orderSql = match ($order) {
            'title_asc' => 'c.title ASC, c.id DESC',
            'title_desc' => 'c.title DESC, c.id DESC',
            'id_asc' => 'c.id ASC',
            'id_desc' => 'c.id DESC',
            'type_asc' => 'c.content_type ASC, c.published_at DESC',
            'type_desc' => 'c.content_type DESC, c.published_at DESC',
            'status_asc' => 'c.status ASC, c.published_at DESC',
            'status_desc' => 'c.status DESC, c.published_at DESC',
            'cat_asc' => 'cat.title ASC, c.published_at DESC',
            'cat_desc' => 'cat.title DESC, c.published_at DESC',
            'date_asc' => 'c.published_at ASC, c.id ASC',
            default => 'c.published_at DESC, c.id DESC',
        };
        $whereSql = implode(' AND ', $where);

        $total = (int)($db->fetchValue(
            "SELECT COUNT(*) FROM {$cTbl} c LEFT JOIN {$catTbl} cat ON cat.id = c.category_id WHERE {$whereSql}",
            $params
        ) ?? 0);

        $offset = max(0, ($page - 1) * $perPage);
        $rows = $db->fetchAll(
            "SELECT c.*, cat.title AS category_title, cat.slug AS category_slug,
                    COALESCE(NULLIF(cat.teaser_image, ''), pcat.teaser_image, '') AS category_image,
                    COALESCE(NULLIF(pcat.title, ''), cat.title) AS root_category_title,
                    th.title AS theme_title, th.slug AS theme_slug,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$cTbl} c
             LEFT JOIN {$catTbl} cat ON cat.id = c.category_id
             LEFT JOIN {$catTbl} pcat ON pcat.id = cat.parent_id
             LEFT JOIN {$thTbl} th ON th.id = c.theme_id
             LEFT JOIN {$uTbl} u ON u.id = c.author_id
             WHERE {$whereSql}
             ORDER BY {$orderSql}
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );
        foreach ($rows as &$r) {
            $r['_is_broken'] = true;
        }
        unset($r);

        return ['items' => $rows, 'total' => $total];
    }
}
