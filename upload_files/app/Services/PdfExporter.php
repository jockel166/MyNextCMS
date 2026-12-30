<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

/**
 * 100 % eigenständiger Clean-Room PDF-1.4-Generator ohne externe Abhängigkeiten (Zero-Dependency, PHP 8.5).
 * Erzeugt standardkonforme, mehrseitige A4-PDF-Dokumente mit:
 * - WinAnsi-Umlautunterstützung (äöüÄÖÜß€), sauberem Wortumbruch, Kopf- & Fußzeile
 * - Echten eingebetteten Bildern (JPEG/PNG/GIF/WebP via GD -> PDF Image XObject /DCTDecode)
 * - Video-Vorschaubildern (YouTube-Thumbnail + Play-Overlay bzw. GD-Fallback-Videokarte)
 */
final class PdfExporter
{
    private const float PAGE_W = 595.28; // A4 Breite in pt
    private const float PAGE_H = 841.89; // A4 Höhe in pt
    private const float MARGIN_X = 48.0;
    private const float MARGIN_TOP = 54.0;
    private const float MARGIN_BOTTOM = 54.0;
    private const int MAX_IMAGES_PER_PDF = 24;

    /**
     * Erzeugt die vollständigen Binärdaten eines PDF-1.4-Dokuments für einen CMS-Inhalt.
     *
     * @param array<string, mixed> $item
     */
    public static function renderContentPdf(
        array $item,
        string $sectionHeading,
        string $bodyHtml,
        string $sourceUrl,
        string $siteName
    ): string {
        $title = trim((string)($item['title'] ?? 'Inhalt'));
        $author = trim((string)($item['author_name'] ?? '')) ?: 'Redaktion';
        $catTitle = trim((string)($item['category_title'] ?? ''));
        $ts = max(1, (int)($item['published_at'] ?? $item['created_at'] ?? time()));
        $dateStr = date('d.m.Y H:i', $ts) . ' Uhr';

        $metaLine = 'Bereich: ' . $sectionHeading
            . ($catTitle !== '' ? ' / ' . $catTitle : '')
            . '  |  Autor: ' . $author
            . '  |  Datum: ' . $dateStr;

        // HTML in strukturierte Text-, Bild- & Video-Blöcke umwandeln
        $blocks = self::htmlToBlocks($bodyHtml);

        // Aufmacher-/Teaser-Bild oben ergänzen, falls gesetzt und nicht bereits im Body vorhanden
        $teaserImg = trim((string)($item['teaser_image'] ?? ''));
        if ($teaserImg !== '') {
            $normTeaser = ltrim($teaserImg, '/');
            $alreadyInBody = false;
            foreach ($blocks as $b) {
                if ($b['kind'] === 'image' && ltrim((string)($b['src'] ?? ''), '/') === $normTeaser) {
                    $alreadyInBody = true;
                    break;
                }
            }
            if (!$alreadyInBody) {
                array_unshift($blocks, ['kind' => 'image', 'src' => $teaserImg, 'alt' => $title, 'text' => '']);
            }
        }

        // Externe Quellen anhängen
        $sources = self::extractSources($item);
        if ($sources !== []) {
            $blocks[] = ['kind' => 'hr', 'text' => ''];
            $blocks[] = [
                'kind' => 'meta',
                'text' => (count($sources) > 1 ? 'Quellen: ' : 'Quelle: ') . implode(' | ', $sources),
            ];
        }

        // Seiten-Streams & Bild-XObjects mit automatischem Seitenumbruch aufbauen
        $pages = [];
        $currentOps = [];
        $currentImages = [];
        $imageCatalog = []; // key ('Im1', ...) => ['jpeg' => string, 'w' => int, 'h' => int]
        $embeddedCount = 0;

        $y = self::PAGE_H - self::MARGIN_TOP;
        $contentWidth = self::PAGE_W - (2.0 * self::MARGIN_X);

        $startPage = static function (bool $isFirst) use (&$currentOps, &$currentImages, &$y, $siteName, $sectionHeading): void {
            $currentOps = [];
            $currentImages = [];
            $y = self::PAGE_H - self::MARGIN_TOP;

            // Dezenter grüner Kopfbalken oben
            $currentOps[] = '0.09 0.43 0.19 rg';
            $currentOps[] = sprintf('%.2F %.2F %.2F %.2F re f', self::MARGIN_X, self::PAGE_H - 36.0, self::PAGE_W - 2.0 * self::MARGIN_X, 2.2);
            $currentOps[] = '0.35 0.42 0.38 rg';
            $currentOps[] = self::textOp('F2', 8.5, self::MARGIN_X, self::PAGE_H - 30.0, $siteName . '  -  ' . $sectionHeading);
            $currentOps[] = '0 0 0 rg';

            if (!$isFirst) {
                $y = self::PAGE_H - self::MARGIN_TOP - 4.0;
            }
        };

        $flushPage = static function () use (&$pages, &$currentOps, &$currentImages): void {
            if ($currentOps !== []) {
                $pages[] = ['ops' => $currentOps, 'images' => $currentImages];
                $currentOps = [];
                $currentImages = [];
            }
        };

        $ensureSpace = static function (float $needed) use (&$y, $flushPage, $startPage): void {
            if ($y - $needed < self::MARGIN_BOTTOM + 16.0) {
                $flushPage();
                $startPage(false);
            }
        };

        $placeImage = static function (
            array $imgData,
            float $maxWidthPt,
            float $maxHeightPt,
            string $caption = ''
        ) use (&$y, &$currentOps, &$currentImages, &$imageCatalog, $ensureSpace, $contentWidth): void {
            $pxW = max(1, (int)$imgData['w']);
            $pxH = max(1, (int)$imgData['h']);

            // Natürliche Größe bei 96 DPI (~0.75 pt/px), nicht künstlich hochskalieren
            $natW = $pxW * 0.75;
            $natH = $pxH * 0.75;
            $scale = min(1.0, $maxWidthPt / $natW, $maxHeightPt / $natH);
            $drawW = max(24.0, $natW * $scale);
            $drawH = max(24.0, $natH * $scale);

            $captionH = $caption !== '' ? 14.0 : 0.0;
            $ensureSpace($drawH + $captionH + 10.0);

            $imName = 'Im' . (count($imageCatalog) + 1);
            $imageCatalog[$imName] = $imgData;
            $currentImages[$imName] = true;

            $drawX = self::MARGIN_X + (($contentWidth - $drawW) / 2.0);
            $drawY = $y - $drawH;

            $currentOps[] = sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q', $drawW, $drawH, $drawX, $drawY, $imName);
            // Dezenter 0.6pt-Rahmen um das Bild
            $currentOps[] = '0.80 0.85 0.82 RG 0.6 w';
            $currentOps[] = sprintf('%.2F %.2F %.2F %.2F re S', $drawX, $drawY, $drawW, $drawH);

            $y = $drawY - 8.0;

            if ($caption !== '') {
                $capLines = self::wrapText($caption, 88);
                $currentOps[] = '0.32 0.42 0.36 rg';
                foreach ($capLines as $cl) {
                    $ensureSpace(12.0);
                    $currentOps[] = self::textOp('F1', 8.5, self::MARGIN_X, $y, $cl);
                    $y -= 11.5;
                }
                $currentOps[] = '0.12 0.16 0.13 rg';
                $y -= 4.0;
            }
        };

        $startPage(true);

        // Haupttitel
        $titleLines = self::wrapText($title, 58);
        $currentOps[] = '0.08 0.24 0.13 rg';
        foreach ($titleLines as $tl) {
            $ensureSpace(22.0);
            $currentOps[] = self::textOp('F2', 16.0, self::MARGIN_X, $y, $tl);
            $y -= 21.0;
        }
        $y -= 2.0;

        // Metazeile
        $metaLines = self::wrapText($metaLine, 96);
        $currentOps[] = '0.34 0.42 0.37 rg';
        foreach ($metaLines as $ml) {
            $ensureSpace(13.0);
            $currentOps[] = self::textOp('F1', 8.8, self::MARGIN_X, $y, $ml);
            $y -= 12.5;
        }

        // Trennlinie unter Metazeile
        $y -= 3.0;
        $currentOps[] = '0.78 0.85 0.80 RG 0.8 w';
        $currentOps[] = sprintf('%.2F %.2F m %.2F %.2F l S', self::MARGIN_X, $y, self::MARGIN_X + $contentWidth, $y);
        $y -= 16.0;
        $currentOps[] = '0.12 0.16 0.13 rg';

        // Inhaltliche Blöcke rendern
        foreach ($blocks as $block) {
            $kind = (string)$block['kind'];
            $txt = (string)($block['text'] ?? '');

            if ($kind === 'image') {
                if ($embeddedCount < self::MAX_IMAGES_PER_PDF) {
                    $src = (string)($block['src'] ?? '');
                    $imgData = self::loadImageAsJpeg($src);
                    if ($imgData !== null) {
                        $embeddedCount++;
                        $placeImage($imgData, $contentWidth, 320.0);
                        continue;
                    }
                }
                $alt = trim((string)($block['alt'] ?? ''));
                if ($alt !== '' && strcasecmp($alt, 'Bild') !== 0) {
                    $ensureSpace(14.0);
                    $currentOps[] = '0.35 0.43 0.38 rg';
                    $currentOps[] = self::textOp('F1', 9.0, self::MARGIN_X, $y, '[Bild: ' . $alt . ']');
                    $currentOps[] = '0.12 0.16 0.13 rg';
                    $y -= 15.0;
                }
                continue;
            }

            if ($kind === 'video') {
                $vidId = (string)($block['video_id'] ?? '');
                $vidUrl = (string)($block['url'] ?? '');
                $poster = (string)($block['poster'] ?? '');
                $vidLabel = $vidUrl !== '' ? ('Video: ' . $vidUrl) : 'Eingebettetes Video';

                if ($embeddedCount < self::MAX_IMAGES_PER_PDF) {
                    $imgData = self::loadVideoPreviewAsJpeg($vidId, $poster, $vidUrl);
                    if ($imgData !== null) {
                        $embeddedCount++;
                        $placeImage($imgData, min($contentWidth, 420.0), 250.0, $vidLabel);
                        continue;
                    }
                }

                $ensureSpace(16.0);
                $currentOps[] = '0.10 0.38 0.20 rg';
                $currentOps[] = self::textOp('F2', 9.5, self::MARGIN_X, $y, '[' . $vidLabel . ']');
                $currentOps[] = '0.12 0.16 0.13 rg';
                $y -= 16.0;
                continue;
            }

            if ($kind === 'hr') {
                $ensureSpace(16.0);
                $y -= 4.0;
                $currentOps[] = '0.82 0.87 0.84 RG 0.6 w';
                $currentOps[] = sprintf('%.2F %.2F m %.2F %.2F l S', self::MARGIN_X, $y, self::MARGIN_X + $contentWidth, $y);
                $y -= 12.0;
                continue;
            }

            if ($kind === 'heading') {
                $lines = self::wrapText($txt, 74);
                $ensureSpace(24.0);
                $y -= 4.0;
                $currentOps[] = '0.09 0.35 0.17 rg';
                foreach ($lines as $ln) {
                    $ensureSpace(16.0);
                    $currentOps[] = self::textOp('F2', 11.5, self::MARGIN_X, $y, $ln);
                    $y -= 15.5;
                }
                $currentOps[] = '0.12 0.16 0.13 rg';
                $y -= 3.0;
                continue;
            }

            if ($kind === 'quote') {
                $lines = self::wrapText($txt, 82);
                $currentOps[] = '0.30 0.38 0.33 rg';
                foreach ($lines as $ln) {
                    $ensureSpace(14.0);
                    $currentOps[] = self::textOp('F1', 9.6, self::MARGIN_X + 12.0, $y, $ln);
                    $y -= 13.8;
                }
                $currentOps[] = '0.12 0.16 0.13 rg';
                $y -= 6.0;
                continue;
            }

            if ($kind === 'meta') {
                $lines = self::wrapText($txt, 92);
                $currentOps[] = '0.20 0.36 0.25 rg';
                foreach ($lines as $ln) {
                    $ensureSpace(13.5);
                    $currentOps[] = self::textOp('F2', 9.2, self::MARGIN_X, $y, $ln);
                    $y -= 13.0;
                }
                $currentOps[] = '0.12 0.16 0.13 rg';
                $y -= 5.0;
                continue;
            }

            $lines = self::wrapText($txt, 88);
            foreach ($lines as $ln) {
                $ensureSpace(14.5);
                $currentOps[] = self::textOp('F1', 10.2, self::MARGIN_X, $y, $ln);
                $y -= 14.5;
            }
            $y -= 6.0;
        }

        $flushPage();
        if ($pages === []) {
            $pages[] = ['ops' => ['0 0 0 rg'], 'images' => []];
        }

        // Fußzeile (Quelle + Seitennummer) auf jeder Seite ergänzen
        $totalPages = count($pages);
        $footerDate = date('d.m.Y H:i');
        $shortUrl = mb_strlen($sourceUrl) > 78 ? (mb_substr($sourceUrl, 0, 75) . '...') : $sourceUrl;
        foreach ($pages as $idx => &$pg) {
            $pageNum = $idx + 1;
            $pg['ops'][] = '0.78 0.85 0.80 RG 0.6 w';
            $pg['ops'][] = sprintf('%.2F %.2F m %.2F %.2F l S', self::MARGIN_X, 42.0, self::PAGE_W - self::MARGIN_X, 42.0);
            $pg['ops'][] = '0.40 0.46 0.42 rg';
            $pg['ops'][] = self::textOp('F1', 8.0, self::MARGIN_X, 29.0, 'URL: ' . $shortUrl . '  |  Erstellt: ' . $footerDate);
            $pg['ops'][] = self::textOp('F1', 8.0, self::PAGE_W - self::MARGIN_X - 52.0, 29.0, 'Seite ' . $pageNum . ' / ' . $totalPages);
        }
        unset($pg);

        return self::assemblePdfDocument($pages, $imageCatalog, $title, $author, $siteName);
    }

    /**
     * @param list<array{ops: list<string>, images: array<string, bool>}> $pages
     * @param array<string, array{jpeg: string, w: int, h: int}> $imageCatalog
     */
    private static function assemblePdfDocument(array $pages, array $imageCatalog, string $title, string $author, string $creator): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font Regular, 4: Font Bold, 5: Info
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Title (' . self::escapePdfString($title) . ')'
            . ' /Author (' . self::escapePdfString($author) . ')'
            . ' /Creator (' . self::escapePdfString($creator . ' (MyNextCMS PDF-1.4)') . ')'
            . ' /CreationDate (D:' . gmdate('YmdHis') . 'Z) >>';

        $nextId = 6;
        $imageObjIds = [];
        foreach ($imageCatalog as $imName => $imData) {
            $imId = $nextId++;
            $imageObjIds[$imName] = $imId;
            $jpeg = $imData['jpeg'];
            $objects[$imId] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                (int)$imData['w'],
                (int)$imData['h'],
                strlen($jpeg),
                $jpeg
            );
        }

        $pageObjIds = [];
        foreach ($pages as $pg) {
            $stream = implode("\n", $pg['ops']) . "\n";
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageObjIds[] = $pageId;

            if (function_exists('gzcompress')) {
                $compressed = gzcompress($stream, 6);
                if (is_string($compressed)) {
                    $objects[$contentId] = '<< /Filter /FlateDecode /Length ' . strlen($compressed) . " >>\nstream\n" . $compressed . "\nendstream";
                } else {
                    $objects[$contentId] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
                }
            } else {
                $objects[$contentId] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
            }

            $xobjParts = [];
            foreach (array_keys($pg['images']) as $imName) {
                if (isset($imageObjIds[$imName])) {
                    $xobjParts[] = '/' . $imName . ' ' . $imageObjIds[$imName] . ' 0 R';
                }
            }
            $xobjDict = $xobjParts !== [] ? (' /XObject << ' . implode(' ', $xobjParts) . ' >>') : '';

            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>%s >> /Contents %d 0 R >>',
                self::PAGE_W,
                self::PAGE_H,
                $xobjDict,
                $contentId
            );
        }

        $kids = implode(' ', array_map(static fn(int $id): string => $id . ' 0 R', $pageObjIds));
        $objects[2] = '<< /Type /Pages /Kids [' . $kids . '] /Count ' . count($pageObjIds) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        $maxId = max(array_keys($objects));
        for ($id = 1; $id <= $maxId; $id++) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objects[$id] . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxId; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }

        $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R /Info 5 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF\n";

        return $pdf;
    }

    /**
     * Lädt ein lokales oder externes Bild (JPEG/PNG/GIF/WebP) und konvertiert es per GD
     * sicher in ein Baseline-JPEG für PDF /DCTDecode.
     *
     * @return array{jpeg: string, w: int, h: int}|null
     */
    private static function loadImageAsJpeg(string $src): ?array
    {
        $bytes = self::fetchImageBytes($src);
        if ($bytes === null || $bytes === '') {
            return null;
        }
        return self::normalizeToBaselineJpeg($bytes, false);
    }

    /**
     * Erzeugt ein Video-Vorschaubild (YouTube-Thumbnail oder Poster-Bild) mit rotem Play-Overlay.
     * Fällt bei fehlendem Netzwerkzugriff automatisch auf eine generierte 16:9-Videokarte zurück.
     *
     * @return array{jpeg: string, w: int, h: int}|null
     */
    private static function loadVideoPreviewAsJpeg(string $videoId, string $posterUrl, string $videoUrl): ?array
    {
        $bytes = null;
        if ($posterUrl !== '') {
            $bytes = self::fetchImageBytes($posterUrl);
        }
        if ($bytes === null && $videoId !== '' && preg_match('/^[A-Za-z0-9_\-]{11}$/', $videoId) === 1) {
            foreach ([
                'https://i.ytimg.com/vi/' . $videoId . '/hqdefault.jpg',
                'https://i.ytimg.com/vi/' . $videoId . '/mqdefault.jpg',
            ] as $thumbUrl) {
                $bytes = self::fetchImageBytes($thumbUrl);
                if ($bytes !== null && strlen($bytes) > 1024) {
                    break;
                }
                $bytes = null;
            }
        }

        if ($bytes !== null) {
            $norm = self::normalizeToBaselineJpeg($bytes, true);
            if ($norm !== null) {
                return $norm;
            }
        }

        // Offline-/Fallback-Videokarte via GD (16:9 mit Play-Symbol & Label)
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            return null;
        }
        $w = 480;
        $h = 270;
        $im = imagecreatetruecolor($w, $h);
        if ($im === false) {
            return null;
        }
        $bgTop = imagecolorallocate($im, 20, 34, 26);
        $bgBot = imagecolorallocate($im, 12, 20, 16);
        $border = imagecolorallocate($im, 46, 138, 69);
        $txtCol = imagecolorallocate($im, 232, 245, 236);
        $subCol = imagecolorallocate($im, 154, 198, 168);
        imagefilledrectangle($im, 0, 0, $w, $h, $bgTop);
        imagefilledrectangle($im, 0, (int)($h / 2), $w, $h, $bgBot);
        imagerectangle($im, 1, 1, $w - 2, $h - 2, $border);
        self::drawPlayOverlay($im, $w, $h);
        imagestring($im, 4, 20, $h - 46, 'YouTube-Video', $txtCol);
        $shortLbl = $videoUrl !== '' ? mb_substr($videoUrl, 0, 56) : ('Video-ID: ' . $videoId);
        imagestring($im, 2, 20, $h - 24, $shortLbl, $subCol);

        imageinterlace($im, false);
        ob_start();
        imagejpeg($im, null, 85);
        $jpeg = (string)ob_get_clean();
        unset($im);

        return $jpeg !== '' ? ['jpeg' => $jpeg, 'w' => $w, 'h' => $h] : null;
    }

    /**
     * Wandelt Rohbilddaten per GD in ein sauberes Baseline-JPEG (max. 1000 px, weißer Hintergrund bei Alpha) um.
     *
     * @return array{jpeg: string, w: int, h: int}|null
     */
    private static function normalizeToBaselineJpeg(string $bytes, bool $drawPlayBadge): ?array
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            $info = @getimagesizefromstring($bytes);
            if (is_array($info) && ($info[2] ?? 0) === IMAGETYPE_JPEG && ($info[0] ?? 0) > 0 && ($info[1] ?? 0) > 0) {
                return ['jpeg' => $bytes, 'w' => (int)$info[0], 'h' => (int)$info[1]];
            }
            return null;
        }

        $srcIm = @imagecreatefromstring($bytes);
        if ($srcIm === false) {
            return null;
        }

        $origW = imagesx($srcIm);
        $origH = imagesy($srcIm);
        if ($origW < 4 || $origH < 4) {
            unset($srcIm);
            return null;
        }

        $maxDim = 1000;
        $scale = min(1.0, $maxDim / $origW, $maxDim / $origH);
        $dstW = max(1, (int)round($origW * $scale));
        $dstH = max(1, (int)round($origH * $scale));

        $dstIm = imagecreatetruecolor($dstW, $dstH);
        if ($dstIm === false) {
            unset($srcIm);
            return null;
        }
        $white = imagecolorallocate($dstIm, 255, 255, 255);
        imagefilledrectangle($dstIm, 0, 0, $dstW, $dstH, $white);
        imagealphablending($dstIm, true);
        imagecopyresampled($dstIm, $srcIm, 0, 0, 0, 0, $dstW, $dstH, $origW, $origH);
        unset($srcIm);

        if ($drawPlayBadge) {
            self::drawPlayOverlay($dstIm, $dstW, $dstH);
        }

        imageinterlace($dstIm, false);
        ob_start();
        imagejpeg($dstIm, null, 85);
        $jpeg = (string)ob_get_clean();
        unset($dstIm);

        return $jpeg !== '' ? ['jpeg' => $jpeg, 'w' => $dstW, 'h' => $dstH] : null;
    }

    /**
     * Zeichnet ein gut erkennbares rotes Play-Badge in die Bildmitte (Video-Kennzeichnung).
     */
    private static function drawPlayOverlay(\GdImage $im, int $w, int $h): void
    {
        $bw = max(44, min(92, (int)round($w * 0.19)));
        $bh = (int)round($bw * 0.68);
        $cx = (int)round($w / 2);
        $cy = (int)round($h / 2);
        $x1 = $cx - (int)round($bw / 2);
        $y1 = $cy - (int)round($bh / 2);
        $x2 = $x1 + $bw;
        $y2 = $y1 + $bh;
        $r = max(6, (int)round($bh * 0.22));

        $red = imagecolorallocatealpha($im, 214, 24, 24, 14);
        $white = imagecolorallocate($im, 255, 255, 255);
        $outline = imagecolorallocate($im, 255, 255, 255);

        // Abgerundetes rotes Rechteck
        imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $red);
        imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $red);
        imagefilledellipse($im, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $red);
        imagefilledellipse($im, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $red);
        imagefilledellipse($im, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $red);
        imagefilledellipse($im, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $red);
        imagerectangle($im, $x1 + 1, $y1 + 1, $x2 - 1, $y2 - 1, $outline);

        // Weißes Play-Dreieck mittig
        $triH = (int)round($bh * 0.44);
        $triW = (int)round($triH * 0.9);
        $pts = [
            $cx - (int)round($triW * 0.38), $cy - (int)round($triH / 2),
            $cx - (int)round($triW * 0.38), $cy + (int)round($triH / 2),
            $cx + (int)round($triW * 0.62), $cy,
        ];
        imagefilledpolygon($im, $pts, $white);
    }

    /**
     * Lädt Bildbytes aus dem lokalen Webroot (sicherer Path-Traversal-Guard) oder per HTTPS/HTTP.
     */
    private static function fetchImageBytes(string $src): ?string
    {
        $clean = html_entity_decode(trim($src), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($clean === '' || str_starts_with($clean, 'data:')) {
            return null;
        }

        // 1. Lokaler Pfad (uploads/..., /uploads/..., assets/..., themes/...)
        $rootDir = defined('MNC_ROOT') ? str_replace('\\', '/', (string)MNC_ROOT) : str_replace('\\', '/', dirname(__DIR__, 2));
        $realRoot = realpath($rootDir);
        if (!preg_match('#^https?://#i', $clean)) {
            $rel = ltrim((string)(parse_url($clean, PHP_URL_PATH) ?? $clean), '/');
            if ($rel === '' || str_contains($rel, '..')) {
                return null;
            }
            $cand = realpath($rootDir . '/' . $rel);
            if ($cand === false || $realRoot === false || !is_file($cand)) {
                return null;
            }
            $normCand = str_replace('\\', '/', $cand);
            $normRoot = rtrim(str_replace('\\', '/', $realRoot), '/') . '/';
            if (!str_starts_with($normCand, $normRoot)) {
                return null;
            }
            $size = @filesize($cand);
            if ($size === false || $size <= 0 || $size > 8 * 1024 * 1024) {
                return null;
            }
            $data = @file_get_contents($cand);
            return is_string($data) && $data !== '' ? $data : null;
        }

        // 2. Externe HTTP(S)-URL (SSRF-Guard: keine Loopback/Private-IPs, max. 4 MB, 4s Timeout)
        $host = strtolower((string)(parse_url($clean, PHP_URL_HOST) ?? ''));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local')) {
            return null;
        }
        $ip = @gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return null;
            }
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($clean);
            if ($ch === false) {
                return null;
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 4,
                CURLOPT_USERAGENT => 'MyNextCMS-PDF/1.0',
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            unset($ch);
            if (is_string($res) && $code >= 200 && $code < 300 && $res !== '' && strlen($res) <= 5 * 1024 * 1024) {
                return $res;
            }
            return null;
        }

        $ctx = stream_context_create([
            'http' => ['timeout' => 4, 'user_agent' => 'MyNextCMS-PDF/1.0', 'ignore_errors' => false],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $data = @file_get_contents($clean, false, $ctx, 0, 5 * 1024 * 1024);
        return is_string($data) && $data !== '' ? $data : null;
    }

    private static function textOp(string $fontKey, float $size, float $x, float $y, string $text): string
    {
        return sprintf('BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET', $fontKey, $size, $x, $y, self::escapePdfString($text));
    }

    /**
     * Kodiert UTF-8-Text sauber nach Windows-1252 (PDF WinAnsiEncoding) und maskiert PDF-Steuerzeichen.
     */
    private static function escapePdfString(string $utf8): string
    {
        $clean = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", '    '], $utf8);
        $clean = str_replace(["\u{2013}", "\u{2014}", "\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{201E}", "\u{2026}", "\u{00A0}", "\u{2022}"], ['-', '-', "'", "'", '"', '"', '"', '...', ' ', '*'], $clean);

        if (function_exists('iconv')) {
            $win = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean);
            $bytes = is_string($win) ? $win : $clean;
        } else {
            $bytes = mb_convert_encoding($clean, 'Windows-1252', 'UTF-8');
            if (!is_string($bytes)) {
                $bytes = $clean;
            }
        }

        $out = '';
        $len = strlen($bytes);
        for ($i = 0; $i < $len; $i++) {
            $ch = $bytes[$i];
            $ord = ord($ch);
            if ($ord < 32 || $ord === 127) {
                continue;
            }
            if ($ch === '\\' || $ch === '(' || $ch === ')') {
                $out .= '\\' . $ch;
            } else {
                $out .= $ch;
            }
        }
        return $out;
    }

    /**
     * @return list<string>
     */
    private static function wrapText(string $text, int $maxChars): array
    {
        $text = trim(preg_replace('/[ \t]+/', ' ', $text) ?? $text);
        if ($text === '') {
            return [];
        }

        $lines = [];
        foreach (explode("\n", $text) as $rawLine) {
            $rawLine = trim($rawLine);
            if ($rawLine === '') {
                continue;
            }
            $words = preg_split('/\s+/u', $rawLine) ?: [];
            $buf = '';
            foreach ($words as $w) {
                if (mb_strlen($w) > $maxChars) {
                    if ($buf !== '') {
                        $lines[] = $buf;
                        $buf = '';
                    }
                    while (mb_strlen($w) > $maxChars) {
                        $lines[] = mb_substr($w, 0, $maxChars);
                        $w = mb_substr($w, $maxChars);
                    }
                    $buf = $w;
                    continue;
                }
                if ($buf === '') {
                    $buf = $w;
                } elseif (mb_strlen($buf) + 1 + mb_strlen($w) <= $maxChars) {
                    $buf .= ' ' . $w;
                } else {
                    $lines[] = $buf;
                    $buf = $w;
                }
            }
            if ($buf !== '') {
                $lines[] = $buf;
            }
        }
        return $lines;
    }

    /**
     * Zerlegt HTML in strukturierte Text-, Bild- und Video-Blöcke in exakter Dokumentreihenfolge.
     *
     * @return list<array<string, string>>
     */
    private static function htmlToBlocks(string $html): array
    {
        $work = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $work = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $work) ?? $work;

        $mediaTokens = [];
        $pushMedia = static function (array $block) use (&$mediaTokens): string {
            $key = '%%MNC_PDF_MEDIA_' . count($mediaTokens) . '%%';
            $mediaTokens[$key] = $block;
            return "\n\n" . $key . "\n\n";
        };

        // 1. MyNextCMS YouTube-Player-Container (direkt & 2-Klick-Schutz)
        $work = preg_replace_callback(
            '/<div\b[^>]*class=["\'][^"\']*\bmnc-bb-yt(?:-player)?\b[^"\']*["\'][^>]*>\s*<div\b[^>]*>.*?<\/div>\s*<div\b[^>]*>.*?<\/div>\s*<\/div>/is',
            static function (array $m) use ($pushMedia): string {
                $id = self::extractYoutubeId($m[0]);
                if ($id === '') {
                    return $m[0];
                }
                return $pushMedia([
                    'kind' => 'video',
                    'video_id' => $id,
                    'url' => 'https://www.youtube.com/watch?v=' . $id,
                    'poster' => '',
                    'text' => '',
                ]);
            },
            $work
        ) ?? $work;

        // 2. Generische YouTube-/Video-iframes
        $work = preg_replace_callback(
            '/<iframe\b[^>]*src=["\']([^"\']+)["\'][^>]*>.*?<\/iframe>/is',
            static function (array $m) use ($pushMedia): string {
                $src = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $id = self::extractYoutubeId($src);
                if ($id !== '') {
                    return $pushMedia([
                        'kind' => 'video',
                        'video_id' => $id,
                        'url' => 'https://www.youtube.com/watch?v=' . $id,
                        'poster' => '',
                        'text' => '',
                    ]);
                }
                return $pushMedia([
                    'kind' => 'video',
                    'video_id' => '',
                    'url' => $src,
                    'poster' => '',
                    'text' => '',
                ]);
            },
            $work
        ) ?? $work;

        // 3. HTML5 <video>-Tags (inkl. optionalem poster-Attribut)
        $work = preg_replace_callback(
            '/<video\b([^>]*)>(.*?)<\/video>/is',
            static function (array $m) use ($pushMedia): string {
                $poster = preg_match('/\bposter=["\']([^"\']+)["\']/i', $m[1], $pm) === 1 ? trim($pm[1]) : '';
                $src = preg_match('/\bsrc=["\']([^"\']+)["\']/i', $m[1] . ' ' . $m[2], $sm) === 1 ? trim($sm[1]) : '';
                return $pushMedia([
                    'kind' => 'video',
                    'video_id' => '',
                    'url' => $src,
                    'poster' => $poster,
                    'text' => '',
                ]);
            },
            $work
        ) ?? $work;

        // 4. Eingebettete Bilder <img> (Smilies bleiben Text/alt, echte Inhaltsbilder werden als XObject eingebettet)
        $work = preg_replace_callback(
            '/(?:<a\b[^>]*data-mnc-lightbox=["\']1["\'][^>]*>\s*)?<img\b([^>]+)>(?:\s*<\/a>)?/is',
            static function (array $m) use ($pushMedia): string {
                $attrs = $m[1];
                $cls = preg_match('/\bclass=["\']([^"\']*)["\']/i', $attrs, $cm) === 1 ? $cm[1] : '';
                $alt = preg_match('/\balt=["\']([^"\']*)["\']/i', $attrs, $am) === 1 ? html_entity_decode($am[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
                if (str_contains($cls, 'mnc-smilie-img')) {
                    return $alt !== '' ? (' ' . $alt . ' ') : '';
                }
                $src = preg_match('/\bsrc=["\']([^"\']+)["\']/i', $attrs, $sm) === 1 ? trim($sm[1]) : '';
                if ($src === '') {
                    return '';
                }
                return $pushMedia([
                    'kind' => 'image',
                    'src' => $src,
                    'alt' => $alt,
                    'text' => '',
                ]);
            },
            $work
        ) ?? $work;

        // 5. Links als "Text (URL)" sichtbar erhalten
        $work = preg_replace_callback(
            '/<a\b[^>]*href=["\'](https?:\/\/[^"\']+)["\'][^>]*>(.*?)<\/a>/is',
            static function (array $m): string {
                $label = trim(strip_tags($m[2]));
                $url = trim($m[1]);
                if ($label === '' || strcasecmp($label, $url) === 0) {
                    return $url;
                }
                return $label . ' (' . $url . ')';
            },
            $work
        ) ?? $work;

        $work = preg_replace('/<hr\b[^>]*>/i', "\n\n[[HR]]\n\n", $work) ?? $work;
        $work = preg_replace('/<h[1-6]\b[^>]*>(.*?)<\/h[1-6]>/is', "\n\n[[H]]$1[[/H]]\n\n", $work) ?? $work;
        $work = preg_replace('/<blockquote\b[^>]*>(.*?)<\/blockquote>/is', "\n\n[[Q]]$1[[/Q]]\n\n", $work) ?? $work;
        $work = preg_replace('/<li\b[^>]*>/i', "\n* ", $work) ?? $work;
        $work = preg_replace('/<br\s*\/?>/i', "\n", $work) ?? $work;
        $work = preg_replace('/<\/(?:p|div|li|tr|ul|ol|table|section|article)>/i', "\n\n", $work) ?? $work;

        $plain = html_entity_decode(strip_tags($work), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $chunks = preg_split('/\n{2,}/', str_replace("\r\n", "\n", $plain)) ?: [];

        $out = [];
        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }
            if (isset($mediaTokens[$chunk])) {
                $out[] = $mediaTokens[$chunk];
                continue;
            }
            // Falls ein Media-Token inline im Absatz steckt, sauber in Einzelteile aufbrechen
            if (str_contains($chunk, '%%MNC_PDF_MEDIA_')) {
                $parts = preg_split('/(%%MNC_PDF_MEDIA_\d+%%)/', $chunk, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($parts as $p) {
                    $pt = trim($p);
                    if ($pt === '') {
                        continue;
                    }
                    if (isset($mediaTokens[$pt])) {
                        $out[] = $mediaTokens[$pt];
                    } else {
                        $out[] = ['kind' => 'p', 'text' => str_replace(['[[HR]]', '[[H]]', '[[/H]]', '[[Q]]', '[[/Q]]'], '', $pt)];
                    }
                }
                continue;
            }
            if ($chunk === '[[HR]]') {
                $out[] = ['kind' => 'hr', 'text' => ''];
            } elseif (preg_match('/^\[\[H\]\](.*?)\[\[\/H\]\]$/s', $chunk, $m) === 1) {
                $t = trim($m[1]);
                if ($t !== '') {
                    $out[] = ['kind' => 'heading', 'text' => $t];
                }
            } elseif (preg_match('/^\[\[Q\]\](.*?)\[\[\/Q\]\]$/s', $chunk, $m) === 1) {
                $t = trim($m[1]);
                if ($t !== '') {
                    $out[] = ['kind' => 'quote', 'text' => $t];
                }
            } else {
                $clean = trim(str_replace(['[[HR]]', '[[H]]', '[[/H]]', '[[Q]]', '[[/Q]]'], '', $chunk));
                if ($clean !== '') {
                    $out[] = ['kind' => 'p', 'text' => $clean];
                }
            }
        }
        return $out;
    }

    private static function extractYoutubeId(string $haystack): string
    {
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/|youtube-nocookie\.com/embed/)([A-Za-z0-9_\-]{11})#i', $haystack, $m) === 1) {
            return $m[1];
        }
        return '';
    }

    /**
     * @param array<string, mixed> $item
     * @return list<string>
     */
    private static function extractSources(array $item): array
    {
        $sources = [];
        $srcText = trim((string)($item['source_text'] ?? ''));
        if ($srcText !== '') {
            foreach (preg_split('/\r?\n/', $srcText) ?: [] as $ln) {
                $ln = trim($ln);
                if ($ln === '') {
                    continue;
                }
                if (preg_match('/\[url=([^\]]+)\](.*?)\[\/url\]/i', $ln, $m) === 1) {
                    $sources[] = trim($m[2]) . ' (' . trim($m[1]) . ')';
                } elseif (preg_match('/^(.+?)\s*\|\s*(https?:\/\/\S+)$/i', $ln, $m) === 1) {
                    $sources[] = trim($m[1]) . ' (' . trim($m[2]) . ')';
                } else {
                    $sources[] = strip_tags($ln);
                }
            }
        } else {
            $name = trim((string)($item['source_name'] ?? ''));
            $url = trim((string)($item['source_url'] ?? ''));
            if ($name !== '' && $url !== '' && $name !== $url) {
                $sources[] = $name . ' (' . $url . ')';
            } elseif ($url !== '') {
                $sources[] = $url;
            } elseif ($name !== '') {
                $sources[] = $name;
            }
        }
        return $sources;
    }
}
