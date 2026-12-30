<?php
declare(strict_types=1);

namespace MyNextCMS\Controllers;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Captcha;
use MyNextCMS\Services\Pagination;
use MyNextCMS\Services\PdfExporter;

/**
 * Frontend-Controller für News, Artikel, Statische Seiten, Downloads, Anhänge & Kommentare.
 */
final class ContentController
{
    public function __construct(
        private readonly App $app
    ) {
    }

    public function news(Request $request): Response
    {
        if ($request->getInt('id', 0) <= 0 && $request->getString('slug') === '') {
            return (new SiteController($this->app))->renderArchive($request, 'news', 'news');
        }
        return $this->handleTypedRoute($request, 'news', 'News', 'news');
    }

    public function articles(Request $request): Response
    {
        if ($request->getInt('id', 0) <= 0 && $request->getString('slug') === '') {
            return (new SiteController($this->app))->renderArchive($request, 'article', 'articles');
        }
        return $this->handleTypedRoute($request, 'article', 'Artikel', 'articles');
    }

    public function downloads(Request $request): Response
    {
        if ($request->getInt('id', 0) <= 0 && $request->getString('slug') === '') {
            return (new SiteController($this->app))->renderArchive($request, 'download', 'downloads');
        }
        return $this->handleTypedRoute($request, 'download', 'Downloads', 'downloads');
    }

    public function page(Request $request): Response
    {
        $id = $request->getInt('id', 0);
        $slug = $request->getString('slug');

        $item = $id > 0
            ? $this->app->contents()->findById($id)
            : ($slug !== '' ? $this->app->contents()->findBySlug('page', $slug) : null);

        if ($item === null || (string)$item['content_type'] !== 'page' || (string)$item['status'] !== 'published') {
            return $this->app->renderError(404, 'Seite nicht gefunden', 'Die angeforderte statische Seite existiert nicht.');
        }

        if (!$this->app->auth()->hasMinRole((string)$item['min_role'])) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Für diese Seite fehlen Ihnen die erforderlichen Rechte.');
        }

        if ($this->incrementViewsOnce((int)$item['id'])) {
            $item['views_count'] = (int)$item['views_count'] + 1;
        }

        $bodyHtml = Bbcode::toHtml((string)$item['body']);
        $sourceUrl = $this->app->baseUrl($request) . '/index.php?route=page&id=' . (int)$item['id'];
        $exportMode = $request->getString('export');
        if (in_array($exportMode, ['pdf', 'pdf_download'], true)) {
            return $this->buildPdfResponse($item, 'Seite', $bodyHtml, $sourceUrl, $exportMode === 'pdf_download');
        }
        if ($request->getInt('print', 0) === 1) {
            return Response::html($this->app->view()->render('content/print', [
                'item' => $item,
                'sectionHeading' => 'Seite',
                'bodyHtml' => $bodyHtml,
                'sourceUrl' => $sourceUrl,
                'isDocExport' => false,
                'autoPrint' => $request->getInt('noprint', 0) !== 1,
            ]));
        }

        return $this->app->renderPage('content/page', [
            'pageTitle' => (string)$item['title'],
            'item' => $item,
            'bodyHtml' => $bodyHtml,
            'attachments' => $this->app->contents()->listAttachments((int)$item['id']),
        ]);
    }

    /**
     * Geschützte Auslieferung einer Download-Datei inkl. optionaler Nutzungsbedingungs-Prüfung & Zähler.
     */
    public function downloadFile(Request $request): Response
    {
        $id = $request->isPost() ? $request->postInt('id', 0) : $request->getInt('id', 0);
        $item = $this->app->contents()->findById($id);

        if ($item === null || (string)$item['content_type'] !== 'download' || (string)$item['status'] !== 'published') {
            return $this->app->renderError(404, 'Download nicht gefunden', 'Die angeforderte Datei existiert nicht.');
        }

        $globalDlRole = $this->app->config()->getString('download_min_role', 'guest');
        if (!$this->app->auth()->hasMinRole((string)$item['min_role']) || !$this->app->auth()->hasMinRole($globalDlRole)) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Bitte melden Sie sich an, um diesen Download zu starten.');
        }

        $requireTerms = !empty($item['require_dl_terms']) || $this->app->config()->getBool('download_require_terms', false);
        if ($requireTerms && !$request->isPost()) {
            return $this->app->renderPage('content/download_terms', [
                'pageTitle' => (string)$item['title'] . ' – Nutzungsbedingungen',
                'item' => $item,
                'termsText' => trim($this->app->config()->getString('download_terms_text', '')),
            ]);
        }
        if ($requireTerms && !$request->postBool('accept_terms')) {
            Session::flash('warning', 'Bitte akzeptieren Sie zuerst die Download-Nutzungsbedingungen.');
            return Response::redirect('index.php?route=downloads&id=' . $id);
        }

        $relPath = (string)$item['download_file'];
        if ($relPath === '' && (string)$item['external_url'] !== '') {
            $this->app->contents()->incrementDownloads($id);
            return Response::redirect((string)$item['external_url']);
        }

        $full = $this->app->attachments()->resolvePath($relPath);
        if ($full === null) {
            return $this->app->renderError(404, 'Datei fehlt', 'Die hinterlegte Download-Datei wurde auf dem Server nicht gefunden.');
        }

        $this->app->contents()->incrementDownloads($id);
        $safeName = Security::sanitizeFilename(basename($full));
        $fileSize = (int)(@filesize($full) ?: 0);

        if (PHP_SAPI !== 'cli' && $fileSize > 256 * 1024) {
            // Session sofort freigeben, damit parallele Seitenaufrufe/Widgets nicht bis Download-Ende blockieren
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_write_close();
            }
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }

            $start = 0;
            $end = $fileSize > 0 ? $fileSize - 1 : 0;
            $status = 200;
            $rangeHeader = (string)($_SERVER['HTTP_RANGE'] ?? '');
            if ($fileSize > 0 && preg_match('/^bytes=(\d*)-(\d*)$/i', trim($rangeHeader), $rm) === 1) {
                $rStart = $rm[1] !== '' ? (int)$rm[1] : null;
                $rEnd = $rm[2] !== '' ? (int)$rm[2] : null;
                if ($rStart === null && $rEnd !== null && $rEnd > 0) {
                    $start = max(0, $fileSize - $rEnd);
                    $end = $fileSize - 1;
                } elseif ($rStart !== null) {
                    $start = $rStart;
                    $end = ($rEnd !== null && $rEnd < $fileSize) ? $rEnd : ($fileSize - 1);
                }
                if ($start <= $end && $start < $fileSize) {
                    $status = 206;
                } else {
                    $start = 0;
                    $end = $fileSize - 1;
                }
            }

            $length = $fileSize > 0 ? ($end - $start + 1) : 0;
            http_response_code($status);
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $safeName . '"');
            header('Accept-Ranges: bytes');
            header('Content-Encoding: none');
            header('X-Accel-Buffering: no');
            header('X-Content-Type-Options: nosniff');
            header('Content-Length: ' . $length);
            if ($status === 206) {
                header('Content-Range: bytes ' . $start . '-' . $end . '/' . $fileSize);
            }

            $fp = @fopen($full, 'rb');
            if ($fp !== false) {
                if ($start > 0) {
                    @fseek($fp, $start);
                }
                $remaining = $length;
                $chunkSize = 262144; // 256 KB Chunks für sofortigen Download-Start & niedrigen RAM-Bedarf
                while ($remaining > 0 && !feof($fp) && !connection_aborted()) {
                    $read = (int)min($chunkSize, $remaining);
                    $buf = @fread($fp, $read);
                    if ($buf === false || $buf === '') {
                        break;
                    }
                    echo $buf;
                    flush();
                    $remaining -= strlen($buf);
                }
                @fclose($fp);
            }
            exit;
        }

        $bytes = (string)file_get_contents($full);

        return (new Response($bytes, 200, ['Content-Type' => 'application/octet-stream']))
            ->withHeader('Content-Disposition', 'attachment; filename="' . $safeName . '"')
            ->withHeader('Accept-Ranges', 'bytes')
            ->withHeader('Content-Length', (string)strlen($bytes));
    }

    /**
     * Speichert einen neuen Kommentar (mit Wortfilter, Rate-Limit & Berechtigungsprüfung).
     */
    public function postComment(Request $request): Response
    {
        $contentId = $request->postInt('content_id', 0);
        $returnRoute = $request->postString('return_route', 'news');
        if (!in_array($returnRoute, ['news', 'articles', 'downloads', 'links'], true)) {
            $returnRoute = 'news';
        }

        $commentScope = $returnRoute === 'links' ? 'link' : 'content';
        if ($commentScope === 'link') {
            $link = $this->app->links()->findById($contentId);
            if ($link === null || (string)$link['status'] !== 'published') {
                return $this->app->renderError(404, 'Kommentare nicht verfügbar', 'Für diesen Verweis sind keine Kommentare möglich.');
            }
        } else {
            $item = $this->app->contents()->findById($contentId);
            if ($item === null || (string)$item['status'] !== 'published' || empty($item['allow_comments'])) {
                return $this->app->renderError(404, 'Kommentare nicht verfügbar', 'Für diesen Eintrag sind keine Kommentare möglich.');
            }
        }

        $cfg = $this->app->config();
        $user = $this->app->auth()->user();
        $guestsAllowed = $cfg->getBool('comment_guests_allowed', false);

        if ($user === null) {
            if (!$guestsAllowed) {
                Session::flash('warning', 'Bitte melden Sie sich an, um einen Kommentar zu schreiben.');
                return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId);
            }
            $appSecret = (string)$cfg->file('security.app_secret', 'mnc_cm');
            if ($request->post('_mnc_form_ts') !== null && !Captcha::verifyFormGuard($request, $appSecret, 1)) {
                Session::flash('danger', 'Spam-Prüfung fehlgeschlagen. Bitte warten Sie kurz und versuchen Sie es erneut.');
                return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId . '#comments');
            }
            if (!$this->app->captcha()->verify($request)) {
                Session::flash('danger', 'Die Sicherheitsfrage (Captcha) wurde nicht korrekt beantwortet.');
                return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId . '#comments');
            }
        } elseif (!$this->app->auth()->can('comments.create')) {
            Session::flash('warning', 'Sie haben keine Berechtigung, Kommentare zu verfassen.');
            return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId);
        }

        $canMod = $this->app->auth()->can('comments.moderate');
        $floodSec = $cfg->get('comment_flood_min') !== null
            ? max(0, min(1440, $cfg->getInt('comment_flood_min', 5))) * 60
            : max(0, min(86400, $cfg->getInt('comment_flood_sec', 300)));

        if (!$canMod && $floodSec > 0) {
            if (!Security::checkRateLimit('comment_flood', $request->clientIp(), 1, $floodSec)) {
                $waitLabel = $floodSec >= 60 ? ((int)ceil($floodSec / 60) . ' Min.') : ($floodSec . ' Sek.');
                Session::flash('danger', 'Spamschutz aktiv: Bitte warten Sie ' . $waitLabel . ', bevor Sie einen weiteren Kommentar absenden.');
                return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId . '#comments');
            }
        } elseif (!$canMod && !Security::checkRateLimit('comment_post', $request->clientIp(), 10, 300)) {
            Session::flash('danger', $this->app->translator()->get('error.rate_limit'));
            return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId . '#comments');
        }

        $maxLen = max(100, min(10000, $cfg->getInt('comment_max_len', 10000)));
        $body = $this->app->captcha()->censorText($request->postString('body'));
        if (mb_strlen($body) < 2) {
            Session::flash('danger', 'Bitte geben Sie einen Kommentartext ein.');
            return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId . '#comments');
        }
        if (mb_strlen($body) > $maxLen) {
            Session::flash('danger', 'Der Kommentar darf maximal ' . $maxLen . ' Zeichen lang sein.');
            return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId . '#comments');
        }

        $authorId = $user !== null ? (int)$user['id'] : 0;
        $authorName = $user !== null
            ? (string)$user['username']
            : trim($this->app->captcha()->censorText(mb_substr($request->postString('author_name', 'Gast'), 0, 64)));
        if ($authorName === '') {
            $authorName = 'Gast';
        }

        $moderate = $cfg->getBool('comment_moderate', false) && !$canMod;
        $status = $moderate ? 'pending' : 'approved';

        $this->app->comments()->create(
            $commentScope,
            $contentId,
            $authorId,
            $authorName,
            $body,
            $request->clientIp(),
            $status
        );
        $this->app->notifyEvent(
            'comment',
            'Neuer Kommentar von ' . $authorName,
            "Ein neuer Kommentar wurde zu Inhalt #{$contentId} verfasst.\nAutor: {$authorName}\nStatus: {$status}\n\n" . mb_substr($body, 0, 400),
            $authorId
        );

        Session::flash('success', $moderate
            ? 'Ihr Kommentar wurde gespeichert und wird nach Prüfung freigeschaltet.'
            : 'Ihr Kommentar wurde veröffentlicht.');
        return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId . '#comments');
    }

    public function deleteComment(Request $request): Response
    {
        if (!$this->app->auth()->can('comments.moderate')) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Fehlende Moderationsrechte.');
        }
        $commentId = $request->postInt('comment_id', 0);
        $contentId = $request->postInt('content_id', 0);
        $returnRoute = $request->postString('return_route', 'news');
        if (!in_array($returnRoute, ['news', 'articles', 'downloads', 'links'], true)) {
            $returnRoute = 'news';
        }

        if ($commentId > 0) {
            $this->app->comments()->delete($commentId);
            Session::flash('success', 'Kommentar wurde entfernt.');
        }

        return Response::redirect('index.php?route=' . $returnRoute . '&id=' . $contentId . '#comments');
    }

    private function handleTypedRoute(Request $request, string $type, string $heading, string $routeSlug): Response
    {
        $id = $request->getInt('id', 0);
        $slug = $request->getString('slug');

        if ($id > 0 || $slug !== '') {
            $item = $id > 0
                ? $this->app->contents()->findById($id)
                : $this->app->contents()->findBySlug($type, $slug);

            if ($item === null || (string)$item['content_type'] !== $type || (string)$item['status'] !== 'published') {
                return $this->app->renderError(404, 'Eintrag nicht gefunden', 'Der angeforderte Inhalt existiert nicht.');
            }
            if ((int)($item['expires_at'] ?? 0) > 0 && (int)$item['expires_at'] < time() && !$this->app->auth()->can('content.manage')) {
                return $this->app->renderError(404, 'Eintrag abgelaufen', 'Der Gültigkeitszeitraum dieses Inhalts ist abgelaufen.');
            }
            if (!$this->app->auth()->hasMinRole((string)$item['min_role'])) {
                return $this->app->renderError(403, 'Zugriff verweigert', 'Für diesen Inhalt fehlen Ihnen die erforderlichen Rechte.');
            }

            if ($this->incrementViewsOnce((int)$item['id'])) {
                $item['views_count'] = (int)$item['views_count'] + 1;
            }

            $cfg = $this->app->config();
            $bodyHtml = Bbcode::toHtml((string)$item['body']);
            $printAllowed = $cfg->getBool('content_print_enabled', true) && (!array_key_exists('allow_print', $item) || !empty($item['allow_print']));
            $sourceUrl = $this->app->baseUrl($request) . '/index.php?route=' . $routeSlug . '&id=' . (int)$item['id'];
            $exportMode = $request->getString('export');
            if (in_array($exportMode, ['pdf', 'pdf_download'], true) && $printAllowed) {
                return $this->buildPdfResponse($item, $heading, $bodyHtml, $sourceUrl, $exportMode === 'pdf_download');
            }
            if ($exportMode === 'doc' && $printAllowed) {
                $docHtml = $this->app->view()->render('content/print', [
                    'item' => $item,
                    'sectionHeading' => $heading,
                    'bodyHtml' => $bodyHtml,
                    'sourceUrl' => $sourceUrl,
                    'isDocExport' => true,
                    'autoPrint' => false,
                ]);
                $baseSlug = preg_replace('/[^a-z0-9_-]+/i', '-', (string)($item['slug'] ?: ('inhalt-' . (int)$item['id'])));
                $docFile = Security::sanitizeFilename(trim((string)$baseSlug, '-') . '.doc');
                return (new Response("\xEF\xBB\xBF" . $docHtml, 200, ['Content-Type' => 'application/msword; charset=UTF-8']))
                    ->withHeader('Content-Disposition', 'attachment; filename="' . $docFile . '"');
            }
            if ($request->getInt('print', 0) === 1 && $printAllowed) {
                return Response::html($this->app->view()->render('content/print', [
                    'item' => $item,
                    'sectionHeading' => $heading,
                    'bodyHtml' => $bodyHtml,
                    'sourceUrl' => $sourceUrl,
                    'isDocExport' => false,
                    'autoPrint' => $request->getInt('noprint', 0) !== 1,
                ]));
            }
            if (!$cfg->getBool('content_ratings_enabled', true)) {
                $item['allow_rating'] = 0;
            }
            if (!$printAllowed) {
                $item['allow_print'] = 0;
            }

            $ratingSummary = $this->app->ratings()->summary(
                'content',
                (int)$item['id'],
                $this->app->auth()->id(),
                $request->clientIp(),
                (string)$this->app->config()->file('app_secret', '')
            );

            $cfg = $this->app->config();
            $isLoggedIn = $this->app->auth()->check();
            $guestsAllowed = $cfg->getBool('comment_guests_allowed', false);
            $canComment = $isLoggedIn ? $this->app->auth()->can('comments.create') : $guestsAllowed;
            $appSecret = (string)$cfg->file('security.app_secret', 'mnc_cm');

            $blMinRole = $cfg->getString('brokenlink_min_role', $cfg->getBool('brokenlink_guests_allowed', true) ? 'guest' : 'user');
            $canReportBroken = $blMinRole !== 'none' && $this->app->auth()->hasMinRole($blMinRole);
            $blCapMode = $cfg->getString('brokenlink_captcha_mode', 'none');

            return $this->app->renderPage('content/show', [
                'pageTitle' => (string)$item['title'],
                'item' => $item,
                'routeSlug' => $routeSlug,
                'sectionHeading' => $heading,
                'bodyHtml' => $bodyHtml,
                'ratingSummary' => $ratingSummary,
                'attachments' => $this->app->contents()->listAttachments((int)$item['id']),
                'comments' => $this->app->comments()->listForTarget('content', (int)$item['id'], true, $cfg->getString('comment_order', 'desc')),
                'canComment' => $canComment,
                'isGuestCommenter' => !$isLoggedIn,
                'commentAllowBbcode' => $cfg->getBool('comment_allow_bbcode', true),
                'commentAllowSmilies' => $cfg->getBool('comment_allow_smilies', true),
                'commentAllowImages' => $cfg->getBool('comment_allow_images', true),
                'commentMaxLen' => max(100, min(10000, $cfg->getInt('comment_max_len', 10000))),
                'commentGuardHtml' => (!$isLoggedIn && $canComment) ? Captcha::renderFormGuard($appSecret) : '',
                'commentCaptchaHtml' => (!$isLoggedIn && $canComment) ? $this->app->captcha()->renderWidget() : '',
                'canReportBroken' => $canReportBroken,
                'brokenCaptchaMode' => $blCapMode,
                'brokenCaptchaHtml' => ($canReportBroken && $blCapMode === 'standard') ? $this->app->captcha()->renderWidget() : '',
                'canModerate' => $this->app->auth()->can('comments.moderate'),
            ]);
        }

        $cfg = $this->app->config();
        $catId = $request->getInt('cat', 0);
        $search = $request->getString('q');
        $page = max(1, $request->getInt('page', 1));
        $perPageKey = match ($type) {
            'article' => 'content_articles_per_page',
            'download' => 'content_downloads_per_page',
            default => 'content_news_per_page',
        };
        $teaserKey = match ($type) {
            'article' => 'content_articles_teaser_len',
            'download' => 'content_downloads_teaser_len',
            default => 'content_teaser_len',
        };
        $titleKey = match ($type) {
            'article' => 'content_archive_title_articles',
            'download' => 'content_archive_title_downloads',
            default => 'content_overview_title_news',
        };
        $displayHeading = trim($cfg->getString($titleKey, '')) ?: $heading;
        $perPage = max(1, min(100, $cfg->getInt($perPageKey, 10)));
        $teaserLen = max(40, min(2000, $cfg->getInt($teaserKey, $cfg->getInt('content_teaser_len', 250))));

        $res = $this->app->contents()->listByType($type, 'published', $catId, $search, $page, $perPage, 0, 0, 'default', true);
        $visible = [];
        foreach ($res['items'] as $row) {
            if ($this->app->auth()->hasMinRole((string)$row['min_role'])) {
                $row['comment_count'] = $this->app->comments()->countForTarget('content', (int)$row['id']);
                $row['excerpt'] = (string)$row['teaser'] !== ''
                    ? Bbcode::toPlainText((string)$row['teaser'], $teaserLen)
                    : Bbcode::toPlainText((string)$row['body'], $teaserLen);
                $visible[] = $row;
            }
        }

        $pagination = new Pagination($res['total'], $perPage, $page);
        $baseUrl = 'index.php?route=' . $routeSlug
            . ($catId > 0 ? '&cat=' . $catId : '')
            . ($search !== '' ? '&q=' . urlencode($search) : '');

        $categories = $this->app->contents()->listCategories($type);
        $cardsMode = $cfg->getString('content_archive_cards_mode', $cfg->getBool('content_archive_cards', true) ? 'articles_downloads' : 'off');
        $showCatCards = $catId === 0 && $search === '' && $categories !== [] && (
            $cardsMode === 'all'
            || ($cardsMode === 'articles_downloads' && in_array($type, ['article', 'download'], true))
            || ($cardsMode === 'downloads' && $type === 'download')
        );
        $catCounts = [];
        if ($showCatCards) {
            $rowsCnt = $this->app->db()->fetchAll(
                'SELECT category_id, COUNT(*) AS cnt FROM ' . $this->app->db()->table('contents')
                . " WHERE content_type = ? AND status = 'published' GROUP BY category_id",
                [$type]
            );
            foreach ($rowsCnt as $rc) {
                $catCounts[(int)$rc['category_id']] = (int)$rc['cnt'];
            }
        }

        return $this->app->renderPage('content/list', [
            'pageTitle' => $displayHeading,
            'sectionHeading' => $displayHeading,
            'contentType' => $type,
            'routeSlug' => $routeSlug,
            'items' => $visible,
            'totalItems' => (int)$res['total'],
            'categories' => $categories,
            'showCategoryCards' => $showCatCards,
            'categoryCounts' => $catCounts,
            'activeCategory' => $catId,
            'search' => $search,
            'paginationHtml' => $pagination->render($baseUrl),
        ]);
    }

    /**
     * Erzeugt eine direkte PDF-1.4-Antwort (inline im Browser oder als Download).
     *
     * @param array<string, mixed> $item
     */
    private function buildPdfResponse(array $item, string $heading, string $bodyHtml, string $sourceUrl, bool $download): Response
    {
        $siteName = $this->app->config()->getString('site_name', 'MyNextCMS');
        $pdfBytes = PdfExporter::renderContentPdf($item, $heading, $bodyHtml, $sourceUrl, $siteName);
        $baseSlug = preg_replace('/[^a-z0-9_-]+/i', '-', (string)($item['slug'] ?: ('inhalt-' . (int)$item['id'])));
        $pdfFile = Security::sanitizeFilename(trim((string)$baseSlug, '-') . '.pdf');
        $disp = $download ? 'attachment' : 'inline';

        return (new Response($pdfBytes, 200, ['Content-Type' => 'application/pdf']))
            ->withHeader('Content-Disposition', $disp . '; filename="' . $pdfFile . '"')
            ->withHeader('Content-Length', (string)strlen($pdfBytes));
    }

    /**
     * Reload-gesicherter Lesezähler: zählt einen Inhalt pro Session nur einmal hoch.
     */
    private function incrementViewsOnce(int $contentId): bool
    {
        if ($contentId <= 0) {
            return false;
        }
        if (!isset($_SESSION['_mnc_viewed_content']) || !is_array($_SESSION['_mnc_viewed_content'])) {
            $_SESSION['_mnc_viewed_content'] = [];
        }
        if (!empty($_SESSION['_mnc_viewed_content'][$contentId])) {
            return false;
        }
        $_SESSION['_mnc_viewed_content'][$contentId] = time();
        $this->app->contents()->incrementViews($contentId);
        return true;
    }
}
