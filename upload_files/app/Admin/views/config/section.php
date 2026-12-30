<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var string $sec */
/** @var array<string, string> $presets */
/** @var callable $e */

$sw = static fn(string $name, bool $checked): string =>
    '<label class="mnc-switch"><input type="checkbox" name="' . $e($name) . '" value="1"' . ($checked ? ' checked' : '') . '><span class="mnc-switch-slider"></span></label>';

$num = static fn(string $name, int $val, int $min, int $max, string $unit): string =>
    '<div class="mnc-unit-field"><input type="number" name="' . $e($name) . '" min="' . $min . '" max="' . $max . '" value="' . $val . '" style="width:85px;"><span class="mnc-unit-badge">' . $e($unit) . '</span></div>';

$submitRoles = [
    'none' => 'Einsenden nicht möglich',
    'guest' => 'Gast',
    'user' => 'Benutzer',
    'junior' => 'Junior Mitglied',
    'member' => 'Mitglied',
    'vip' => 'VIP',
    'mod' => 'Moderator',
    'supermod' => 'Super-Moderator',
    'admin' => 'Administrator',
];
$roleSelect = static function (string $name, string $current, bool $allowNone = true) use ($submitRoles, $e): string {
    $html = '<select name="' . $e($name) . '">';
    foreach ($submitRoles as $rk => $rl) {
        if (!$allowNone && $rk === 'none') {
            continue;
        }
        $sel = $current === $rk ? ' selected' : '';
        $html .= '<option value="' . $e($rk) . '"' . $sel . '>' . $e($rl) . '</option>';
    }
    return $html . '</select>';
};

$secMeta = [
    'meta' => ['Meta-Tags & SEO', 'globe'],
    'design' => ['Design, Theme & Ticker', 'palette'],
    'content' => ['Inhalt Einstellung', 'file-text'],
    'news' => ['News & Artikel', 'file-text'],
    'downloads' => ['Downloads', 'download'],
    'links' => ['Defekte Inhalte', 'alert-triangle'],
    'fileservice' => ['Dateiservice & Uploads', 'upload'],
    'comments' => ['Kommentareinstellungen', 'message-square'],
    'guestbook' => ['Gästebuch Einstellung', 'book'],
    'forum' => ['Forum Einstellung', 'message-square'],
    'register' => ['Registrierung', 'plus'],
    'member' => ['Benutzer Einstellungen', 'users'],
    'avatars' => ['Foto- & Avatareinstellungen', 'image'],
    'stats' => ['Referrer-Einstellungen', 'bar-chart'],
    'rss' => ['RSS Feed Einstellung', 'rss'],
    'social' => ['Soziale Netzwerke', 'globe'],
    'community' => ['Forum, Kommentare & Gästebuch', 'message-square'],
    'users' => ['Mitglieder, Registrierung & Avatare', 'users'],
];
[$headTitle, $headIco] = $secMeta[$sec] ?? ['Detail-Konfiguration', 'settings'];
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg($headIco, 14) ?> <?= $e($headTitle) ?></span>
        <span style="display:flex;gap:0.25rem;">
            <?php if ($sec === 'member'): ?>
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=roles" style="<?= $headBtnStyle ?>"><?= Icons::svg('palette', 12) ?> Eigene Rollen</a>
            <?php endif; ?>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-all" style="<?= $headBtnStyle ?>">Alle Einstellungen</a>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=config" style="<?= $headBtnStyle ?>"><?= Icons::svg('settings', 12) ?> Stammdaten</a>
        </span>
    </h2>

    <form method="post" action="index.php?route=config-section&amp;s=<?= $e($sec) ?>" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="sec" value="<?= $e($sec) ?>">

        <div class="mnc-edit-table">
        <?php if ($sec === 'content'): ?>
            <div class="mnc-edit-subhead">Artikeleinstellungen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel des Artikelarchiv</strong><span>Geben Sie hier einen Titel für das Artikelarchiv ein.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="content_archive_title_articles" maxlength="120" value="<?= $e($config->getString('content_archive_title_articles', 'Artikelarchiv')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Anzeige pro Seite</strong><span>Legt fest, wie viele Artikel auf den Übersichtsseiten angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="content_articles_per_page" min="1" max="100" value="<?= (int)$config->getInt('content_articles_per_page', 10) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kürzen</strong><span>Legt fest, auf wie viele Zeichen die Vorschau der Artikel im Archiv gekürzt wird.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="content_articles_teaser_len" min="40" max="2000" value="<?= (int)$config->getInt('content_articles_teaser_len', 250) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Einsenden</strong><span>Benötigter Benutzerstatus für das Einsenden von Artikeln.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('content_submit_role_articles', $config->getString('content_submit_role_articles', 'user')) ?></div>
            </div>

            <div class="mnc-edit-subhead">Newseinstellungen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel des Newsarchiv</strong><span>Geben Sie hier einen Titel für das Newsarchiv ein.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="content_archive_title_news" maxlength="120" value="<?= $e($config->getString('content_archive_title_news', 'Newsarchiv')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel der Newsübersicht</strong><span>Geben Sie hier einen Titel für die Newsübersicht an.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="content_overview_title_news" maxlength="120" value="<?= $e($config->getString('content_overview_title_news', 'Newsübersicht')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Anzeige pro Seite</strong><span>Legt fest, wie viele News auf den Newsübersichtsseiten angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="content_news_per_page" min="1" max="100" value="<?= (int)$config->getInt('content_news_per_page', 10) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Anzeige neuste News</strong><span>Legt fest, wie viele neuste News angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="content_latest_news_limit" min="1" max="50" value="<?= (int)$config->getInt('content_latest_news_limit', 2) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kürzen</strong><span>Legt fest, auf wie viele Zeichen die Vorschau der News gekürzt wird.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="content_teaser_len" min="40" max="2000" value="<?= (int)$config->getInt('content_teaser_len', 250) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Einsenden</strong><span>Benötigter Benutzerstatus für das Einsenden von News.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('content_submit_role_news', $config->getString('content_submit_role_news', 'user')) ?></div>
            </div>

            <div class="mnc-edit-subhead">Newsblockeinstellungen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Anzeige pro Seite</strong><span>Legt fest, wie viele News im Newsblock angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="newsblock_per_page" min="1" max="50" value="<?= (int)$config->getInt('newsblock_per_page', 4) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kürzen</strong><span>Legt fest, auf wie viele Zeichen die Vorschau im Newsblock gekürzt wird.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="newsblock_teaser_len" min="40" max="1000" value="<?= (int)$config->getInt('newsblock_teaser_len', 150) ?>" style="max-width:85px;"></div>
            </div>

            <div class="mnc-edit-subhead">Linkeinstellungen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel des Linkarchiv</strong><span>Geben Sie hier einen Titel für das Linkarchiv ein.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="content_archive_title_links" maxlength="120" value="<?= $e($config->getString('content_archive_title_links', 'Linkarchiv')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Anzeige pro Seite</strong><span>Legt fest, wie viele Links pro Seite angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="content_links_per_page" min="1" max="100" value="<?= (int)$config->getInt('content_links_per_page', 12) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kürzen</strong><span>Legt fest, auf wie viele Zeichen die Vorschau der Links gekürzt wird.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="content_links_teaser_len" min="40" max="2000" value="<?= (int)$config->getInt('content_links_teaser_len', 250) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Einsenden</strong><span>Benutzerstatus, der für das Einsenden von Verweisen benötigt wird.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('content_submit_role_links', $config->getString('content_submit_role_links', 'user')) ?></div>
            </div>

            <div class="mnc-edit-subhead">Downloadeinstellungen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel des Downloadarchiv</strong><span>Geben Sie hier einen Titel für das Downloadarchiv ein.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="content_archive_title_downloads" maxlength="120" value="<?= $e($config->getString('content_archive_title_downloads', 'Downloadarchiv')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Anzeige pro Seite</strong><span>Legt fest, wie viele Downloads auf den Übersichtsseiten angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="content_downloads_per_page" min="1" max="100" value="<?= (int)$config->getInt('content_downloads_per_page', 12) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kürzen</strong><span>Legt fest, auf wie viele Zeichen die Beschreibung auf der Übersichtsseite gekürzt wird.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="content_downloads_teaser_len" min="40" max="2000" value="<?= (int)$config->getInt('content_downloads_teaser_len', 250) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Einsenden</strong><span>Benutzerstatus, der für das Einsenden von Download-Links benötigt wird.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('content_submit_role_downloads', $config->getString('content_submit_role_downloads', 'user')) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Download erlauben</strong><span>Benutzerstatus, der zum Herunterladen von Dateien benötigt wird.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('download_min_role', $config->getString('download_min_role', 'guest'), false) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Download-Verzeichnis</strong><span>Das Verzeichnis muss existieren und für den Upload Schreibzugriff haben.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="content_download_path" maxlength="180" value="<?= $e($config->getString('content_download_path', 'uploads/downloads')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Downloadbedingungen aktivieren</strong><span>Besucher müssen vor dem Herunterladen die unten stehenden Nutzungs-/Downloadbedingungen bestätigen.</span></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox"><input type="checkbox" name="download_require_terms" value="1" <?= $config->getBool('download_require_terms', false) ? 'checked' : '' ?>> <span>Downloadbedingungen vor Download abfragen</span></label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Text der Downloadbedingungen</strong><span>Hinweistext, der vor dem Start des Downloads angezeigt wird.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="download_terms_text" rows="3"><?= $e($config->getString('download_terms_text')) ?></textarea></div>
            </div>
            <?php
            $cardsMode = $config->getString('content_archive_cards_mode', '');
            if (!in_array($cardsMode, ['all', 'articles_downloads', 'downloads', 'off'], true)) {
                $cardsMode = $config->getBool('content_archive_cards', true) ? 'all' : 'off';
            }
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kategorie-Übersicht (2-Spalten-Karten)</strong><span>Zeigt im Archiv oben 2-spaltige Kategorie-Karten mit neuestem Eintrag und Zähler an.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="content_archive_cards_mode" style="min-width:320px;max-width:460px;">
                        <option value="all" <?= $cardsMode === 'all' ? 'selected' : '' ?>>Alle Archive – Artikel, News, Links &amp; Downloads (Standard)</option>
                        <option value="articles_downloads" <?= $cardsMode === 'articles_downloads' ? 'selected' : '' ?>>Nur Artikel &amp; Downloads</option>
                        <option value="downloads" <?= $cardsMode === 'downloads' ? 'selected' : '' ?>>Nur Downloads</option>
                        <option value="off" <?= $cardsMode === 'off' ? 'selected' : '' ?>>Deaktiviert (klassische Liste)</option>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-subhead">Erweiterte Funktionen &amp; Dateiservice</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Bewertungen, Druckansicht &amp; Einreichungen</strong><span>Globale Freigabe-Schalter für 1–5-Sterne-Bewertungen, Druckansicht (&amp;print=1) und Benutzer-Einreichungen.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
                    <label class="mnc-checkbox"><input type="checkbox" name="content_ratings_enabled" value="1" <?= $config->getBool('content_ratings_enabled', true) ? 'checked' : '' ?>> <span>1–5-Sterne-Bewertungen</span></label>
                    <label class="mnc-checkbox"><input type="checkbox" name="content_print_enabled" value="1" <?= $config->getBool('content_print_enabled', true) ? 'checked' : '' ?>> <span>Druckansicht (&amp;print=1)</span></label>
                    <label class="mnc-checkbox"><input type="checkbox" name="content_submissions_enabled" value="1" <?= $config->getBool('content_submissions_enabled', true) ? 'checked' : '' ?>> <span>Benutzer-Einreichungen (global)</span></label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Maximale Upload-Dateigröße</strong><span>Obergrenze für Datei-Anhänge und Downloads.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('fileservice_max_mb', $config->getInt('fileservice_max_mb', 10), 1, 128, 'MB') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Erlaubte Dateiendungen</strong><span>Kommagetrennte Liste ohne Punkte.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="fileservice_allowed_ext" value="<?= $e($config->getString('fileservice_allowed_ext', 'zip,pdf,png,jpg,jpeg,webp,txt,mp3,mp4')) ?>"></div>
            </div>

        <?php elseif ($sec === 'meta'): ?>
            <?php
            $kwVal = $config->getString('meta_keywords');
            $dsVal = $config->getString('meta_description');
            $kwLeft = max(0, 1000 - mb_strlen($kwVal));
            $dsLeft = max(0, 320 - mb_strlen($dsVal));
            ?>
            <div class="mnc-edit-subhead">Meta-Angaben, SEO &amp; OpenGraph</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Autor</strong><span>Der Name des Autors der Website (Meta-Tag <code>author</code>).</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="meta_author" maxlength="120" value="<?= $e($config->getString('meta_author')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>E-Mail-Adresse</strong><span>Die E-Mail-Adresse des Autors der Website.</span></div>
                <div class="mnc-edit-ctrl"><input type="email" name="meta_author_email" maxlength="160" value="<?= $e($config->getString('meta_author_email')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Herausgeber</strong><span>Der Name des Herausgebers der Website (<code>publisher</code>).</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="meta_publisher" maxlength="120" value="<?= $e($config->getString('meta_publisher')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Copyright</strong><span>Weisen Sie den geistigen Urheber des Inhalts der Website aus.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="meta_copyright" maxlength="160" value="<?= $e($config->getString('meta_copyright')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Schlüsselwörter</strong><span>Schlüsselbegriffe, die den Inhalt der Website beschreiben (kommagetrennt, bis 1000 Zeichen).</span></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-muted" style="font-size:0.78rem;margin-bottom:0.25rem;">Sie können noch <strong data-mnc-left="kw"><?= $kwLeft ?></strong> Zeichen eingeben.</div>
                    <textarea name="meta_keywords" rows="3" maxlength="1000" oninput="var el=this.parentElement.querySelector('[data-mnc-left=kw]');if(el)el.textContent=Math.max(0,1000-this.value.length);"><?= $e($kwVal) ?></textarea>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beschreibung</strong><span>Beschreibung des Inhalts der Website für Suchmaschinen &amp; Social Media (empfohlen bis 200, max. 320 Zeichen).</span></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-muted" style="font-size:0.78rem;margin-bottom:0.25rem;">Sie können noch <strong data-mnc-left="ds"><?= $dsLeft ?></strong> Zeichen eingeben.</div>
                    <textarea name="meta_description" rows="3" maxlength="320" oninput="var el=this.parentElement.querySelector('[data-mnc-left=ds]');if(el)el.textContent=Math.max(0,320-this.value.length);"><?= $e($dsVal) ?></textarea>
                </div>
            </div>
            <?php
            $curMetaFav = trim($config->getString('meta_favicon', ''));
            $metaFavPrev = \MyNextCMS\Services\Favicon::previewUrl($config, '../');
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Favoriten-Icon (Favicon)</strong><span>Icon für Browser-Tab &amp; Favoriten. Direkt hochladen (ICO/PNG/JPG/WebP) oder Pfad angeben (leer = MyNextCMS-Standard-Favicon).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:0.35rem;">
                        <img src="<?= $e($metaFavPrev) ?>" alt="Favicon" width="24" height="24" style="display:block;border:1px solid var(--mnc-acp-border);border-radius:4px;padding:2px;background:#fff;">
                        <span class="mnc-muted" style="font-size:11px;"><?= $curMetaFav !== '' ? $e($curMetaFav) : 'MyNextCMS-Standard-Favicon aktiv' ?></span>
                    </div>
                    <input type="file" name="favicon_file" accept=".ico,image/x-icon,image/png,image/jpeg,image/webp" style="margin-bottom:0.35rem;">
                    <input type="text" name="meta_favicon" maxlength="255" value="<?= $e($curMetaFav) ?>" placeholder="Optional: Pfad/URL (leer = Standard-Favicon)">
                    <?php if ($curMetaFav !== ''): ?>
                        <div style="margin-top:0.3rem;"><label class="mnc-checkbox"><input type="checkbox" name="remove_favicon" value="1"> <span>Eigenes Favicon entfernen</span></label></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Open-Graph-Vorschaubild (Discord / WhatsApp / Social Media)</strong><span>Optionales Vorschaubild für geteilte Links (<code>og:image</code> / <code>twitter:image</code>). Relativer Pfad oder vollständige HTTPS-URL. Empfohlen: 1200&times;630 px.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="meta_og_image" maxlength="255" value="<?= $e($config->getString('meta_og_image')) ?>" placeholder="z. B. uploads/media/og.png oder https://..."></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Suchmaschinen-Robots</strong><span>Legt fest, wie Suchmaschinen-Robots Ihre Seite indizieren (z. B. <code>all</code>, <code>index,follow</code>, <code>noindex,nofollow</code>).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="meta_robots" maxlength="80" value="<?= $e($config->getString('meta_robots', 'index,follow')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Wiederbesuch</strong><span>Nach welchem Zeitraum Suchmaschinen-Robots die Website erneut besuchen sollen (z. B. <code>1 days</code> oder <code>7 days</code>).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="meta_robots_revisit" maxlength="40" value="<?= $e($config->getString('meta_robots_revisit')) ?>" placeholder="7 days"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Eigene Headerangaben</strong><span>Weitere Angaben für den <code>&lt;head&gt;</code>-Bereich (z. B. zusätzliche <code>&lt;meta&gt;</code>-Verifizierungen, <code>&lt;link&gt;</code>-Tags oder lokale Skripte).</span></div>
                <div class="mnc-edit-ctrl"><textarea name="meta_custom_head" rows="4" maxlength="8000" style="font-family:ui-monospace,Consolas,monospace;"><?= $e($config->getString('meta_custom_head')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Zusätzliche Body-CSS-Klasse</strong><span>Optionale CSS-Klasse auf dem <code>&lt;body&gt;</code>-Element.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="site_bodyclass" maxlength="120" value="<?= $e($config->getString('site_bodyclass')) ?>" placeholder="z. B. clan-portal"></div>
            </div>

        <?php elseif ($sec === 'design'): ?>
            <div class="mnc-edit-subhead">Theme, Farbschema &amp; Laufband-Ticker</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Aktives Portal-Theme</strong><span>Universelles 3-Spalten-Grundpaket oder optionales Theme-Paket.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="site_theme">
                        <option value="default" <?= $config->getString('site_theme', 'default') === 'default' ? 'selected' : '' ?>>Grundpaket (3-Spalten · 11 Farbdesigns)</option>
                        <?php if (isset($app) && $app->hasTheme('mynextgaming')): ?>
                            <option value="mynextgaming" <?= $config->getString('site_theme') === 'mynextgaming' ? 'selected' : '' ?>>MyNextGaming Theme-Paket (mynextgamingV3)</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Farbdesign (11 Farbdesigns)</strong><span>Standard-Farbpalette für Besucher ohne eigene Design-Wahl.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <?php $curPre = \MyNextCMS\Models\Style::normalizePreset($config->getString('site_color_preset', 'petrol')); ?>
                    <select name="site_color_preset">
                        <?php foreach ($presets as $pk => $pl): ?>
                            <option value="<?= $e($pk) ?>" <?= $curPre === $pk ? 'selected' : '' ?>><?= $e($pl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>MyNextGamingV3 Modus</strong><span>Farbmodus für das optionale MyNextGaming-Theme-Paket.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="mng_theme_mode">
                        <option value="light" <?= $config->getString('mng_theme_mode', 'light') === 'light' ? 'selected' : '' ?>>mynextgamingV3 Hell</option>
                        <option value="dark" <?= $config->getString('mng_theme_mode', 'light') === 'dark' ? 'selected' : '' ?>>mynextgamingV3 (Dunkel)</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Laufband-Ticker-Text</strong><span>Begrüßungstext im News-Ticker (leer lassen für automatische Schlagzeilen).</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="site_ticker_text" maxlength="500" value="<?= $e($config->getString('site_ticker_text')) ?>"></div>
            </div>

        <?php elseif ($sec === 'news'): ?>
            <div class="mnc-edit-subhead">News &amp; Artikel</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>News pro Seite</strong><span>Anzahl der Meldungen auf einer Übersichtsseite im News-Bereich.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('content_news_per_page', $config->getInt('content_news_per_page', 10), 3, 100, 'Einträge') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Artikel pro Seite</strong><span>Anzahl der Artikel pro Seite im Artikel-Archiv.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('content_articles_per_page', $config->getInt('content_articles_per_page', 12), 3, 100, 'Einträge') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Vorschau-Kürzung</strong><span>Maximale Zeichenlänge der Textvorschau in News-, Artikel- &amp; Download-Listen.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('content_teaser_len', $config->getInt('content_teaser_len', 240), 60, 1000, 'Zeichen') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>1–5-Sterne-Bewertungen</strong><span>Besucher &amp; Mitglieder können Artikel, Downloads und Weblinks bewerten.</span></div>
                <div class="mnc-edit-ctrl"><?= $sw('content_ratings_enabled', $config->getBool('content_ratings_enabled', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Druckansicht (&amp;print=1)</strong><span>Zeigt einen sauberen Druck-/PDF-Link bei News und Artikeln an.</span></div>
                <div class="mnc-edit-ctrl"><?= $sw('content_print_enabled', $config->getBool('content_print_enabled', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzer-Einreichungen erlauben</strong><span>Mitglieder dürfen über „Inhalt einreichen“ Vorschläge zur ACP-Freigabe senden.</span></div>
                <div class="mnc-edit-ctrl"><?= $sw('content_submissions_enabled', $config->getBool('content_submissions_enabled', true)) ?></div>
            </div>

        <?php elseif ($sec === 'downloads'): ?>
            <div class="mnc-edit-subhead">Downloads &amp; Nutzungsbedingungen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Downloads pro Seite</strong><span>Anzahl der Download-Einträge pro Seite.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('content_downloads_per_page', $config->getInt('content_downloads_per_page', 15), 3, 100, 'Einträge') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Download erlauben ab Status</strong><span>Mindestrolle, die zum Herunterladen von Dateien erforderlich ist.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('download_min_role', $config->getString('download_min_role', 'guest'), false) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Nutzungsbedingungen vor Download</strong><span>Zeigt vor dem Datei-Download eine Bestätigungs-Checkbox an.</span></div>
                <div class="mnc-edit-ctrl"><?= $sw('download_require_terms', $config->getBool('download_require_terms', false)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Text der Downloadbedingungen</strong><span>Optionaler Hinweistext über der Bestätigungs-Checkbox.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="download_terms_text" rows="3"><?= $e($config->getString('download_terms_text')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Gäste dürfen defekte Downloads melden</strong><span>Erlaubt das Melden defekter Dateien auch ohne Login.</span></div>
                <div class="mnc-edit-ctrl"><?= $sw('brokenlink_guests_allowed', $config->getBool('brokenlink_guests_allowed', true)) ?></div>
            </div>

        <?php elseif ($sec === 'links'): ?>
            <?php
            $blMinRole = $config->getString('brokenlink_min_role', $config->getBool('brokenlink_guests_allowed', true) ? 'guest' : 'user');
            $blCapMode = $config->getString('brokenlink_captcha_mode', 'none');
            if (!in_array($blCapMode, ['none', 'standard', 'word'], true)) {
                $blCapMode = 'none';
            }
            $blWord = $config->getString('brokenlink_word_captcha');
            $blNotifyRaw = $config->get('brokenlink_notify_users', []);
            $blNotifyIds = is_array($blNotifyRaw) ? array_values(array_unique(array_filter(array_map('intval', $blNotifyRaw), static fn(int $v): bool => $v > 0))) : [];
            $blCandidates = is_array($helpdeskCandidates ?? null) ? $helpdeskCandidates : [];
            $blStateLabel = match ($blCapMode) {
                'standard' => 'Standard-Captcha',
                'word' => 'Eigenes Word Captcha',
                default => 'deaktiviert',
            };
            $blStateColor = $blCapMode === 'none' ? '#b91c1c' : '#15803d';
            $blRoles = [
                'none' => 'Meldung deaktiviert',
                'guest' => 'Gast',
                'user' => 'Benutzer',
                'junior' => 'Junior Mitglied',
                'member' => 'Mitglied',
                'vip' => 'VIP',
                'mod' => 'Moderator',
                'supermod' => 'Super-Moderator',
                'admin' => 'Administrator',
            ];
            ?>
            <div class="mnc-edit-subhead">Brokenlink Einstellungen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Brokenlink melden</strong><span>Mindeststatus, um einen Brokenlink melden zu können.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="brokenlink_min_role">
                        <?php foreach ($blRoles as $rk => $rl): ?>
                            <option value="<?= $e($rk) ?>" <?= $blMinRole === $rk ? 'selected' : '' ?>><?= $e($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sicherheitsprüfung</strong><span>Wählen Sie hier eine Captchamethode aus.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="brokenlink_captcha_mode" onchange="var s=document.getElementById('mncBlCapState');if(!s)return;if(this.value==='none'){s.textContent='deaktiviert';s.style.color='#b91c1c';}else if(this.value==='word'){s.textContent='Eigenes Word Captcha';s.style.color='#15803d';}else{s.textContent='Standard-Captcha';s.style.color='#15803d';}">
                        <option value="none" <?= $blCapMode === 'none' ? 'selected' : '' ?>>Keine Sicherheitsprüfung</option>
                        <option value="standard" <?= $blCapMode === 'standard' ? 'selected' : '' ?>>Standard-Captcha (aus Stammdaten)</option>
                        <option value="word" <?= $blCapMode === 'word' ? 'selected' : '' ?>>Eigenes Word Captcha</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Eigenes Word Captcha</strong>
                    <span>Geben Sie hier ein Wort ein, für das Wort Captcha.<br>( Captchamethode: <strong id="mncBlCapState" style="color:<?= $e($blStateColor) ?>;"><?= $e($blStateLabel) ?></strong> )</span>
                </div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="brokenlink_word_captcha" maxlength="80" value="<?= $e($blWord) ?>" placeholder="z. B. Gaming2026">
                </div>
            </div>
            <div class="mnc-edit-row" style="align-items:start;">
                <div class="mnc-edit-label">
                    <strong>Empfänger auswählen</strong>
                    <span>Auswählen, wer benachrichtigt werden soll bei defekten Links / Downloads. Sie können mehrere Benutzer auswählen, wenn Sie die STRG-Taste gedrückt halten.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <select name="brokenlink_notify_users[]" multiple size="7" style="width:100%;min-height:145px;padding:4px;">
                        <option value="0" <?= $blNotifyIds === [] ? 'selected' : '' ?>>Keinen auswählen</option>
                        <?php foreach ($blCandidates as $cand):
                            $cid = (int)$cand['id'];
                        ?>
                            <option value="<?= $cid ?>" <?= in_array($cid, $blNotifyIds, true) ? 'selected' : '' ?>><?= $e((string)$cand['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

        <?php elseif ($sec === 'fileservice'): ?>
            <div class="mnc-edit-subhead">Dateiservice &amp; Upload-Whitelist</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Maximale Dateigröße</strong><span>Obergrenze für Datei-Anhänge, PN-Anhänge und Downloads.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('fileservice_max_mb', $config->getInt('fileservice_max_mb', 10), 1, 128, 'MB') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Erlaubte Dateiendungen</strong><span>Kommagetrennte Whitelist ohne Punkte. Skripte werden immer blockiert.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="fileservice_allowed_ext" value="<?= $e($config->getString('fileservice_allowed_ext', 'zip,pdf,png,jpg,jpeg,webp,txt,mp3,mp4')) ?>"></div>
            </div>

        <?php elseif ($sec === 'forum'): ?>
            <?php
            $fRad = static fn(string $name, bool $val, string $lbl1 = 'Ja', string $lbl0 = 'Nein'): string =>
                '<div style="display:inline-flex;gap:1.1rem;align-items:center;flex-wrap:wrap;">'
                . '<label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="1"' . ($val ? ' checked' : '') . '> ' . $e($lbl1) . '</label>'
                . '<label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="0"' . (!$val ? ' checked' : '') . '> ' . $e($lbl0) . '</label>'
                . '</div>';
            $fNavMode = $config->getString('forum_nav_mode', 'normal');
            $fStruct = $config->getString('forum_structure', 'board');
            $fSearch = $config->getBool('forum_search_enabled', true);
            $fMods = $config->getBool('forum_show_moderators', true);
            $fOrder = $config->getString('forum_post_order', 'asc') === 'desc' ? 'desc' : 'asc';
            $fRank = $config->getBool('forum_show_post_rank', true);
            $fBb = $config->getBool('forum_allow_bbcode', true);
            $fSm = $config->getBool('forum_allow_smilies', true);
            $fImg = $config->getBool('forum_allow_images', true);
            $fDbl = $config->getBool('forum_prevent_doublepost', false);
            $fQrState = $config->getString('forum_quick_reply_state', 'open') === 'closed' ? 'closed' : 'open';
            $fEdMin = $config->getInt('forum_edit_timeout_min', 60);
            $fEdHours = (int)floor($fEdMin / 60);
            $fEdRem = $fEdMin % 60;
            $fTrashStatus = $config->getString('forum_trash_status', 'closed');
            $fTrashBoardId = $config->getInt('forum_trash_board_id', 0);
            $fBoardsList = is_array($forumBoards ?? null) ? $forumBoards : [];
            ?>
            <div class="mnc-edit-subhead">Allgemeines</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Status</strong><span>Hier legen Sie fest, ob das Forum geschlossen ist. Wird das Forum geschlossen, kann auf keinen Bereich des Forums mehr zugegriffen werden.</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_enabled', $config->getBool('forum_enabled', true), 'Geöffnet', 'Geschlossen') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Forennavigation</strong><span>Legt die Art der Anzeige der Navigationsbereiche im Forum fest.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="forum_nav_mode" style="min-width:290px;">
                        <option value="normal" <?= $fNavMode === 'normal' ? 'selected' : '' ?>>Normale Anzeige der Navigationsbereiche</option>
                        <option value="hide_left" <?= $fNavMode === 'hide_left' ? 'selected' : '' ?>>Linke Navigation ausblenden</option>
                        <option value="hide_right" <?= $fNavMode === 'hide_right' ? 'selected' : '' ?>>Rechte Navigation ausblenden</option>
                        <option value="hide_both" <?= $fNavMode === 'hide_both' ? 'selected' : '' ?>>Alle Seitenleisten ausblenden (Vollbreite)</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Startlink</strong><span>Legt fest, auf welche Seite der Startbutton verlinkt.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="forum_start_link" maxlength="200" value="<?= $e($config->getString('forum_start_link', 'index.php?route=forum')) ?>"></div>
            </div>

            <div class="mnc-edit-subhead">Seitentitel</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Präfix des Seitentitels</strong><span>Präfix des Seitentitels innerhalb des Forums. Wenn Sie keine Angabe machen, wird das Präfix der Standardeinstellungen verwendet.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="forum_title_prefix" maxlength="80" value="<?= $e($config->getString('forum_title_prefix')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Suffix des Seitentitels</strong><span>Suffix des Seitentitels innerhalb des Forums. Wenn Sie keine Angabe machen, wird das Suffix der Standardeinstellungen verwendet.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="forum_title_suffix" maxlength="80" value="<?= $e($config->getString('forum_title_suffix')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Seitentitel „Forenübersicht“</strong><span>Legen Sie hier den Seitentitel für die Übersicht der Foren fest.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="forum_index_title" maxlength="120" value="<?= $e($config->getString('forum_index_title')) ?>" placeholder="Forum"></div>
            </div>

            <div class="mnc-edit-subhead">Foren-Anzeige</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Forenstruktur</strong><span>Legt die Art fest, in der die Foren angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_structure" size="2" style="min-width:190px;height:auto;padding:3px;">
                        <option value="board" <?= $fStruct !== 'tree' ? 'selected' : '' ?>>Boardstruktur</option>
                        <option value="tree" <?= $fStruct === 'tree' ? 'selected' : '' ?>>Baumstruktur</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Suchfunktion</strong><span>Die Forensuchfunktion aktivieren oder deaktivieren.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_search_enabled" size="2" style="min-width:190px;height:auto;padding:3px;">
                        <option value="0" <?= !$fSearch ? 'selected' : '' ?>>deaktiviert</option>
                        <option value="1" <?= $fSearch ? 'selected' : '' ?>>aktiviert</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Moderatoren</strong><span>Moderatoren in der Forenübersicht anzeigen.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_show_moderators" size="2" style="min-width:190px;height:auto;padding:3px;">
                        <option value="0" <?= !$fMods ? 'selected' : '' ?>>verbergen</option>
                        <option value="1" <?= $fMods ? 'selected' : '' ?>>anzeigen</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sortierung der Beiträge</strong><span>Legt fest, ob Beiträge auf- oder absteigend angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_post_order" size="2" style="min-width:230px;height:auto;padding:3px;">
                        <option value="asc" <?= $fOrder === 'asc' ? 'selected' : '' ?>>aufsteigend – älteste zuerst</option>
                        <option value="desc" <?= $fOrder === 'desc' ? 'selected' : '' ?>>absteigend – neuste zuerst</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Poststatus</strong><span>Status (Forenrang), der sich aus der Postanzahl ergibt.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_show_post_rank" size="2" style="min-width:190px;height:auto;padding:3px;">
                        <option value="0" <?= !$fRank ? 'selected' : '' ?>>verbergen</option>
                        <option value="1" <?= $fRank ? 'selected' : '' ?>>anzeigen</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Letzte Antworten</strong><span>Legt die Anzahl vorhergehender Beiträge fest, die beim Antworten angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="forum_reply_history_limit" min="0" max="30" value="<?= (int)$config->getInt('forum_reply_history_limit', 5) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Schnellantwort (Quickly Post)</strong><span>Aktiviert oder deaktiviert die aufklappbare Schnellantwort direkt unter Forenthemen.</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_quick_reply', $config->getBool('forum_quick_reply', true), 'aktivieren', 'deaktivieren') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Schnellantwort für Gäste</strong><span>Erlaubt auch nicht angemeldeten Gästen die Schnellantwort (sofern die Kategorie Schreibrechte für Gäste hat).</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_quick_reply_guests', $config->getBool('forum_quick_reply_guests', false), 'aktivieren', 'deaktivieren') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Schnellantwort Standardzustand</strong><span>Legt fest, ob die Schnellantwort beim Öffnen eines Themas sofort aufgeklappt oder zunächst zugeklappt erscheint.</span></div>
                <div class="mnc-edit-ctrl">
                    <div style="display:inline-flex;gap:1.1rem;align-items:center;">
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="forum_quick_reply_state" value="open" <?= $fQrState === 'open' ? 'checked' : '' ?>> aufgeklappt</label>
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="forum_quick_reply_state" value="closed" <?= $fQrState === 'closed' ? 'checked' : '' ?>> zugeklappt</label>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Smilies in Schnellantwort</strong><span>Legt fest, ob die Smilie-Auswahl in der Schnellantwort eingeblendet wird.</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_quick_reply_smilies', $config->getBool('forum_quick_reply_smilies', true), 'Ja', 'Nein') ?></div>
            </div>

            <div class="mnc-edit-subhead">Benutzer-Optionen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>BB-Code</strong><span>Legt fest, ob Textformatierungen im Forum erlaubt sind.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_allow_bbcode" size="2" style="min-width:190px;height:auto;padding:3px;">
                        <option value="0" <?= !$fBb ? 'selected' : '' ?>>deaktiviert</option>
                        <option value="1" <?= $fBb ? 'selected' : '' ?>>aktiviert</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Smilies</strong><span>Legt fest, ob Smilies im Forum erlaubt sind.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_allow_smilies" size="2" style="min-width:190px;height:auto;padding:3px;">
                        <option value="0" <?= !$fSm ? 'selected' : '' ?>>deaktiviert</option>
                        <option value="1" <?= $fSm ? 'selected' : '' ?>>aktiviert</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Grafiken</strong><span>Legt fest, ob Bilder per BB-Code erlaubt sind.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_allow_images" size="2" style="min-width:190px;height:auto;padding:3px;">
                        <option value="0" <?= !$fImg ? 'selected' : '' ?>>deaktiviert</option>
                        <option value="1" <?= $fImg ? 'selected' : '' ?>>aktiviert</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Doppelpost</strong><span>Legt fest, ob ein Benutzer 2 Beiträge hintereinander verfassen darf.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_prevent_doublepost" size="2" style="min-width:190px;height:auto;padding:3px;">
                        <option value="1" <?= $fDbl ? 'selected' : '' ?>>unterbinden</option>
                        <option value="0" <?= !$fDbl ? 'selected' : '' ?>>möglich</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Edit Message</strong><span>Benutzerstatus, der min. benötigt wird, um die Bearbeitungs-Meldung ausblenden zu können.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('forum_hide_edit_min_role', $config->getString('forum_hide_edit_min_role', 'user'), false) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Favoriten</strong><span>Maximale Anzahl an favorisierten Themen pro Benutzer.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="forum_max_favorites" min="1" max="500" value="<?= (int)$config->getInt('forum_max_favorites', 15) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Editierungszeit aktivieren</strong><span>Geben Sie bitte hier an, ob der Editierungszeitraum aktiviert werden soll.</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_edit_timeout_enabled', $config->getBool('forum_edit_timeout_enabled', false), 'aktivieren', 'deaktivieren') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Max. Editierungszeit</strong>
                    <span>Geben Sie bitte hier an, wie lange (in Minuten) ein Benutzer seinen eigenen Beitrag editieren kann.<br>1 Stunde =&gt; 60 Minuten · 1 Tag =&gt; 1440 Minuten<br><strong>Geben Sie bitte eine 0 ein, wenn Sie keine Editierungen durch den Benutzer wünschen.</strong></span>
                </div>
                <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                    <input type="number" name="forum_edit_timeout_min" min="0" max="10080" value="<?= $fEdMin ?>" style="width:88px;" oninput="var m=Math.max(0,parseInt(this.value||'0',10));var el=document.getElementById('mncFEdHint');if(el)el.textContent='Minuten. Dies entspricht '+Math.floor(m/60)+' Stunden und '+(m%60)+' Minuten.';">
                    <span id="mncFEdHint" class="mnc-muted" style="font-size:0.82rem;">Minuten. Dies entspricht <?= $fEdHours ?> Stunden und <?= $fEdRem ?> Minuten.</span>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Geburtstage anzeigen</strong><span>Listet heutige Geburtstagskinder in der Forenübersicht.</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_show_birthdays', $config->getBool('forum_show_birthdays', true), 'Ja', 'Nein') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Wer war heute schon online?</strong><span>Zeigt heute aktive, sichtbare Mitglieder mit Statusfarben und Legende im Forum-Footer an (respektiert Geist-Modus).</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_show_today_online', $config->getBool('forum_show_today_online', true), 'Ja', 'Nein') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Ähnliche Themen unter Forenthemen</strong><span>Zeigt bis zu 5 thematisch passende Forenthemen aus lesbaren Kategorien unter dem Thema an.</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_similar_topics', $config->getBool('forum_similar_topics', true), 'Ja', 'Nein') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Aktive Benutzer im Thema anzeigen</strong><span>Zeigt an, welche Mitglieder (mit Statusfarben, Geist-Modus geschützt) und Gäste das Thema gerade lesen.</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_show_active_readers', $config->getBool('forum_show_active_readers', true), 'Ja', 'Nein') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Papierkorb aktivieren</strong><span>Aktiviert bzw. deaktiviert die Papierkorb-Verschiebefunktion (Trash-Thread) im Forum.</span></div>
                <div class="mnc-edit-ctrl"><?= $fRad('forum_trash_enabled', $config->getBool('forum_trash_enabled', true), 'Ja', 'Nein') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Status verschobener Themen im Papierkorb</strong><span>Legt fest, welchen Status ein Thema beim Verschieben in den Papierkorb automatisch erhält.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_trash_status" style="width:100%;max-width:480px;">
                        <option value="closed" <?= $fTrashStatus === 'closed' ? 'selected' : '' ?>>geschlossen</option>
                        <option value="open" <?= $fTrashStatus === 'open' ? 'selected' : '' ?>>offen</option>
                        <option value="closed_unpin" <?= $fTrashStatus === 'closed_unpin' ? 'selected' : '' ?>>geschlossen &amp; Anpinnen entfernen</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Papierkorb-Forum (Trash-Thread)</strong><span>Optionale Zielkategorie, in die Moderatoren Themen per 1-Klick verschieben können (statt endgültig zu löschen).</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="forum_trash_board_id" style="width:100%;max-width:480px;">
                        <option value="0" <?= $fTrashBoardId === 0 ? 'selected' : '' ?>>Deaktiviert (kein Papierkorb-Forum)</option>
                        <?php foreach ($fBoardsList as $fb):
                            $fbId = (int)$fb['id'];
                        ?>
                            <option value="<?= $fbId ?>" <?= $fTrashBoardId === $fbId ? 'selected' : '' ?>><?= $e((string)$fb['title']) ?> (#<?= $fbId ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-subhead">Seitengrößen, Signatur &amp; Extras</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Themen / Beiträge pro Seite &amp; Signaturlänge</strong><span>Standard-Seitengrößen für Boards/Themen sowie maximale Signaturlänge.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:0.65rem;flex-wrap:wrap;align-items:center;">
                    <?= $num('forum_topics_per_page', $config->getInt('forum_topics_per_page', 20), 5, 100, 'Themen') ?>
                    <?= $num('forum_posts_per_page', $config->getInt('forum_posts_per_page', 15), 5, 100, 'Beiträge') ?>
                    <?= $num('forum_max_sig_len', $config->getInt('forum_max_sig_len', 600), 0, 2000, 'Zeichen Sig.') ?>
                </div>
            </div>
            <?php $hasThanksAddon = isset($app) && $app->plugins()->isActive('forum-thanks'); ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Dateianhänge<?= $hasThanksAddon ? ' &amp; Bedankomat' : '' ?></strong><span>Datei-/Bilduploads im Forum<?= $hasThanksAddon ? ' sowie 1-Klick-Bedanken (AddOn aktiv)' : '' ?>.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:1.1rem;flex-wrap:wrap;align-items:center;">
                    <label class="mnc-checkbox"><input type="checkbox" name="forum_attachments_enabled" value="1" <?= $config->getBool('forum_attachments_enabled', true) ? 'checked' : '' ?>> <span>Dateianhänge im Forum erlauben</span></label>
                    <?php if ($hasThanksAddon): ?>
                        <label class="mnc-checkbox"><input type="checkbox" name="forum_thanks_enabled" value="1" <?= $config->getBool('forum_thanks_enabled', true) ? 'checked' : '' ?>> <span>Bedankomat aktivieren</span></label>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($sec === 'community'): ?>
            <div class="mnc-edit-subhead">Forum-Einstellungen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Themen pro Board-Seite</strong><span>Standard-Anzahl der Themen pro Seite in einem Forum-Board.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('forum_topics_per_page', $config->getInt('forum_topics_per_page', 20), 5, 100, 'Themen') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beiträge pro Themenseite</strong><span>Standard-Anzahl der Antworten pro Seite innerhalb eines Themas.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('forum_posts_per_page', $config->getInt('forum_posts_per_page', 15), 5, 100, 'Beiträge') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Maximale Signaturlänge</strong><span>Höchstlänge der Benutzersignatur im Profil &amp; Forum.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('forum_max_sig_len', $config->getInt('forum_max_sig_len', 600), 0, 2000, 'Zeichen') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Bedankomat aktivieren</strong><span>Mitglieder können sich unter Forenbeiträgen per 1 Klick bedanken.</span></div>
                <div class="mnc-edit-ctrl"><?= $sw('forum_thanks_enabled', $config->getBool('forum_thanks_enabled', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Dateianhänge im Forum</strong><span>Erlaubt das Hochladen von Bildern/Dateien direkt an Forenbeiträgen.</span></div>
                <div class="mnc-edit-ctrl"><?= $sw('forum_attachments_enabled', $config->getBool('forum_attachments_enabled', true)) ?></div>
            </div>
            <?php if ($sec === 'community'): ?>
                <div class="mnc-edit-subhead">Kommentare</div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Gäste-Kommentare erlauben</strong><span>Wenn deaktiviert, können nur angemeldete Mitglieder kommentieren.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('comment_guests_allowed', $config->getBool('comment_guests_allowed', false)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Kommentare vorab moderieren</strong><span>Neue Kommentare werden erst nach Freigabe im ACP sichtbar.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('comment_moderate', $config->getBool('comment_moderate', false)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Flood-Schutz (Wartezeit)</strong><span>Mindestabstand zwischen zwei Kommentaren.</span></div>
                    <div class="mnc-edit-ctrl"><?= $num('comment_flood_sec', $config->getInt('comment_flood_sec', 20), 0, 600, 'Sek.') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Maximale Kommentarlänge</strong><span>Obergrenze für einen einzelnen Kommentar.</span></div>
                    <div class="mnc-edit-ctrl"><?= $num('comment_max_len', $config->getInt('comment_max_len', 2500), 100, 10000, 'Zeichen') ?></div>
                </div>

                <div class="mnc-edit-subhead">Gästebuch</div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Einträge pro Seite</strong><span>Anzahl der Gästebuch-Einträge pro Seite.</span></div>
                    <div class="mnc-edit-ctrl"><?= $num('guestbook_per_page', $config->getInt('guestbook_per_page', 15), 5, 100, 'Einträge') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Gäste-Einträge erlauben</strong><span>Besucher ohne Konto dürfen ins Gästebuch schreiben.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('guestbook_guests_allowed', $config->getBool('guestbook_guests_allowed', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Einträge moderieren</strong><span>Neue Einträge müssen erst im ACP freigeschaltet werden.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('guestbook_moderate', $config->getBool('guestbook_moderate', false)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Flood-Schutz (Wartezeit)</strong><span>Mindestpause zwischen zwei Gästebuch-Einträgen.</span></div>
                    <div class="mnc-edit-ctrl"><?= $num('guestbook_flood_sec', $config->getInt('guestbook_flood_sec', 30), 0, 600, 'Sek.') ?></div>
                </div>
            <?php endif; ?>

        <?php elseif ($sec === 'comments'): ?>
            <?php
            $cmOrder = $config->getString('comment_order', 'desc') === 'asc' ? 'asc' : 'desc';
            $cmBb = $config->getBool('comment_allow_bbcode', true);
            $cmSm = $config->getBool('comment_allow_smilies', true);
            $cmImg = $config->getBool('comment_allow_images', true);
            $cmGuests = $config->getBool('comment_guests_allowed', false);
            $cmMod = $config->getBool('comment_moderate', false);
            $cmFloodMin = $config->get('comment_flood_min') !== null
                ? $config->getInt('comment_flood_min', 5)
                : (int)round($config->getInt('comment_flood_sec', 300) / 60);
            $cmMaxLen = $config->getInt('comment_max_len', 10000);
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sortierung</strong><span>Legt die Reihenfolge fest, in der die Kommentare angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="comment_order" size="2" style="min-width:230px;height:auto;padding:3px;">
                        <option value="asc" <?= $cmOrder === 'asc' ? 'selected' : '' ?>>älteste zuerst</option>
                        <option value="desc" <?= $cmOrder === 'desc' ? 'selected' : '' ?>>neuste zuerst</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>BB-Code</strong><span>Legt fest, ob BB-Code in Kommentaren verwendet werden darf.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="comment_allow_bbcode" size="2" style="min-width:230px;height:auto;padding:3px;">
                        <option value="1" <?= $cmBb ? 'selected' : '' ?>>erlauben</option>
                        <option value="0" <?= !$cmBb ? 'selected' : '' ?>>nicht erlauben</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Smilies</strong><span>Legt fest, ob Smilies in Kommentaren verwendet werden dürfen.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="comment_allow_smilies" size="2" style="min-width:230px;height:auto;padding:3px;">
                        <option value="1" <?= $cmSm ? 'selected' : '' ?>>erlauben</option>
                        <option value="0" <?= !$cmSm ? 'selected' : '' ?>>nicht erlauben</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Grafiken</strong><span>Bilder und Grafiken per BB-Code erlauben.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="comment_allow_images" size="2" style="min-width:230px;height:auto;padding:3px;">
                        <option value="1" <?= $cmImg ? 'selected' : '' ?>>erlauben</option>
                        <option value="0" <?= !$cmImg ? 'selected' : '' ?>>nicht erlauben</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Wer darf kommentieren?</strong><span>Bestimmt, ob die Abgabe von Kommentaren registrierten Benutzern vorbehalten ist.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="comment_guests_allowed" size="2" style="min-width:230px;height:auto;padding:3px;">
                        <option value="0" <?= !$cmGuests ? 'selected' : '' ?>>registrierte Benutzer</option>
                        <option value="1" <?= $cmGuests ? 'selected' : '' ?>>alle Benutzer und Gäste</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Spamschutz</strong><span>Geben Sie hier die Zeit in Minuten an, die gewartet werden muss, bevor ein weiterer Kommentar gestattet ist (0 = deaktiviert).</span></div>
                <div class="mnc-edit-ctrl"><?= $num('comment_flood_min', $cmFloodMin, 0, 1440, 'Min.') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Maximal erlaubte Zeichen</strong><span>Anzahl der maximal pro Kommentar erlaubten Zeichen (100–10.000).</span></div>
                <div class="mnc-edit-ctrl"><?= $num('comment_max_len', $cmMaxLen, 100, 10000, 'Zeichen') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Moderation</strong><span>Legt fest, ob neue Kommentare sofort sichtbar sind oder erst nach Freigabe im ACP erscheinen.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="comment_moderate" size="2" style="min-width:230px;height:auto;padding:3px;">
                        <option value="0" <?= !$cmMod ? 'selected' : '' ?>>sofort veröffentlichen</option>
                        <option value="1" <?= $cmMod ? 'selected' : '' ?>>erst nach Freigabe im ACP</option>
                    </select>
                </div>
            </div>

        <?php elseif ($sec === 'guestbook'): ?>
            <?php
            $gbRad = static fn(string $name, bool $val): string =>
                '<div style="display:inline-flex;gap:1.1rem;align-items:center;">'
                . '<label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="1"' . ($val ? ' checked' : '') . '> Ja</label>'
                . '<label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="0"' . (!$val ? ' checked' : '') . '> Nein</label>'
                . '</div>';
            $gbFloodMin = $config->get('guestbook_flood_min') !== null
                ? $config->getInt('guestbook_flood_min', 5)
                : (int)round($config->getInt('guestbook_flood_sec', 300) / 60);
            $gbMaxLen = $config->getInt('guestbook_max_len', 10000);
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Gästebuchmodul verwenden</strong><span>Hier können Sie festlegen, ob Sie das Gästebuchmodul verwenden möchten.</span></div>
                <div class="mnc-edit-ctrl"><?= $gbRad('guestbook_enabled', $config->getBool('guestbook_enabled', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Einträge erst nach Prüfung freischalten</strong><span>Wenn aktiviert, werden neue Gästebucheinträge zunächst als inaktiv gespeichert und müssen erst von einem Administrator geprüft und freigegeben werden.</span></div>
                <div class="mnc-edit-ctrl"><?= $gbRad('guestbook_moderate', $config->getBool('guestbook_moderate', false)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel des Gästebuchs</strong><span>Legen Sie hier einen Titel für das Gästebuch fest.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="guestbook_title" maxlength="120" value="<?= $e($config->getString('guestbook_title', 'Gästebuch')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Begrüßungstext</strong><span>Der Begrüßungstext, der auf der Übersichtsseite des Gästebuches angezeigt wird. BB-Code und Smilies möglich.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="guestbook_welcome" rows="5" maxlength="3000"><?= $e($config->getString('guestbook_welcome')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Einträge pro Seite</strong><span>Legt fest, wie viele Einträge pro Seite angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('guestbook_per_page', $config->getInt('guestbook_per_page', 8), 1, 100, 'Einträge') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kommentare erlauben</strong><span>Aktivierungsoption für Kommentare zu den Gästebucheinträgen.</span></div>
                <div class="mnc-edit-ctrl"><?= $gbRad('guestbook_allow_comments', $config->getBool('guestbook_allow_comments', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Textformatierungen erlauben</strong><span>Textformatierungen (BB-Code) in Gästebucheinträgen gestatten.</span></div>
                <div class="mnc-edit-ctrl"><?= $gbRad('guestbook_allow_bbcode', $config->getBool('guestbook_allow_bbcode', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Grafiken erlauben</strong><span>Grafiken und Bilder in den Gästebucheinträgen gestatten.</span></div>
                <div class="mnc-edit-ctrl"><?= $gbRad('guestbook_allow_images', $config->getBool('guestbook_allow_images', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Smilies erlauben</strong><span>Smilies in den Gästebucheinträgen gestatten.</span></div>
                <div class="mnc-edit-ctrl"><?= $gbRad('guestbook_allow_smilies', $config->getBool('guestbook_allow_smilies', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Spamschutz</strong><span>Geben Sie hier die Zeit in Minuten an, die gewartet werden muss, bevor ein weiterer Gästebucheintrag gestattet ist (0 = deaktiviert).</span></div>
                <div class="mnc-edit-ctrl"><?= $num('guestbook_flood_min', $gbFloodMin, 0, 1440, 'Min.') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Maximal erlaubte Zeichen</strong><span>Anzahl der maximal pro Gästebucheintrag erlaubten Zeichen (100–10.000).</span></div>
                <div class="mnc-edit-ctrl"><?= $num('guestbook_max_len', $gbMaxLen, 100, 10000, 'Zeichen') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Gäste-Einträge erlauben</strong><span>Besucher ohne Konto dürfen ins Gästebuch schreiben (mit Captcha &amp; Spamschutz).</span></div>
                <div class="mnc-edit-ctrl"><?= $gbRad('guestbook_guests_allowed', $config->getBool('guestbook_guests_allowed', true)) ?></div>
            </div>

        <?php elseif ($sec === 'register' || $sec === 'users'): ?>
            <?php
            $regEnabled = $config->getBool('registration_enabled', true);
            $regDoubleOpt = $config->getBool('registration_require_activation', true);
            $curRegMethod = !$regEnabled ? 'disabled' : ($regDoubleOpt ? 'email_activation' : 'instant');
            $curActMode = $config->getString('register_activation_mode', 'auto') === 'admin' ? 'admin' : 'auto';
            $curDisclaimer = $config->getBool('register_require_rules', true);
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Registrierungsmethode</strong><span>Legt fest, ob und wie eine Registrierung auf der Seite möglich ist.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="register_method" size="3" style="min-width:320px;max-width:440px;height:auto;padding:3px;">
                        <option value="instant" <?= $curRegMethod === 'instant' ? 'selected' : '' ?>>Registrierung und sofortiger Login</option>
                        <option value="email_activation" <?= $curRegMethod === 'email_activation' ? 'selected' : '' ?>>Registrierung mit E-Mail-Bestätigung (Double-Opt-In)</option>
                        <option value="disabled" <?= $curRegMethod === 'disabled' ? 'selected' : '' ?>>Keine Registrierung möglich</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Aktivierungsmethode</strong><span>Legt fest, ob neue Benutzerkonten automatisch oder erst nach Freigabe durch einen Administrator aktiviert werden.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="register_activation_mode" size="2" style="min-width:320px;max-width:440px;height:auto;padding:3px;">
                        <option value="auto" <?= $curActMode === 'auto' ? 'selected' : '' ?>>Automatische Aktivierung</option>
                        <option value="admin" <?= $curActMode === 'admin' ? 'selected' : '' ?>>Aktivierung durch Administrator</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Disclaimer anzeigen</strong><span>Muss bei der Registrierung der Disclaimer bzw. die Nutzungsregeln akzeptiert werden?</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="register_require_rules" size="2" style="min-width:320px;max-width:440px;height:auto;padding:3px;">
                        <option value="1" <?= $curDisclaimer ? 'selected' : '' ?>>Disclaimer muss akzeptiert werden</option>
                        <option value="0" <?= !$curDisclaimer ? 'selected' : '' ?>>Disclaimer nicht verwenden</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Mindest-Passwortlänge &amp; Willkommens-PN</strong><span>Minimale Zeichenzahl bei Registrierung/Passwortänderung sowie automatische Begrüßungs-PN nach Aktivierung.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
                    <?= $num('register_min_password_len', $config->getInt('register_min_password_len', 8), 6, 32, 'Zeichen') ?>
                    <label class="mnc-checkbox"><input type="checkbox" name="register_welcome_pm" value="1" <?= $config->getBool('register_welcome_pm', true) ? 'checked' : '' ?>> <span>Automatische Willkommens-PN senden</span></label>
                </div>
            </div>
            <?php if ($sec === 'users'): ?>
                <div class="mnc-edit-subhead">Mitglieder &amp; Profile</div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Mitgliederliste öffentlich einsehbar</strong><span>Auch nicht angemeldete Gäste dürfen die Mitgliederliste ansehen.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('member_list_public', $config->getBool('member_list_public', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Persönliche Profil-Gästebücher</strong><span>Mitglieder können ein eigenes Gästebuch in ihrem Profil aktivieren.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('member_profile_gb_global', $config->getBool('member_profile_gb_global', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Freundschafts- &amp; Blocklisten</strong><span>Aktiviert Freunde hinzufügen, Anfragen sowie Blocklisten.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('member_friends_enabled', $config->getBool('member_friends_enabled', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Online-Status Timeout</strong><span>Zeitraum für „Wer ist online?“.</span></div>
                    <div class="mnc-edit-ctrl"><?= $num('member_online_timeout_min', $config->getInt('member_online_timeout_min', 15), 3, 120, 'Min.') ?></div>
                </div>

                <div class="mnc-edit-subhead">Avatare, Profilfotos &amp; Bildgrößen</div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Lokale Avatar-Galerie aktiv</strong><span>Stellt fertige SVG-Avatare im Persönlichen Bereich bereit.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('avatar_gallery_enabled', $config->getBool('avatar_gallery_enabled', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Eigene Avatar-Uploads erlauben</strong><span>Mitglieder dürfen eigene Avatare hochladen (GD-geprüft).</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('avatar_upload_enabled', $config->getBool('avatar_upload_enabled', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Avatar – Dateigröße &amp; Kantenlänge</strong><span>Maximale Größe und GD-Skalierung.</span></div>
                    <div class="mnc-edit-ctrl" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                        <?= $num('avatar_max_kb', $config->getInt('avatar_max_kb', 512), 64, 4096, 'KB') ?>
                        <?= $num('avatar_max_px', $config->getInt('avatar_max_px', 256), 64, 1024, 'px') ?>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Profilfoto – Dateigröße &amp; Kantenlänge</strong><span>Maximale Größe und GD-Skalierung.</span></div>
                    <div class="mnc-edit-ctrl" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                        <?= $num('photo_max_kb', $config->getInt('photo_max_kb', 2048), 128, 8192, 'KB') ?>
                        <?= $num('photo_max_px', $config->getInt('photo_max_px', 1200), 200, 2400, 'px') ?>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Bildgrößen in Beiträgen &amp; Eingaben</strong><span>Automatische Anpassung (Breite &times; Höhe) für <code>[img]</code>- &amp; Inhaltsbilder.</span></div>
                    <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                        <?= $sw('text_imgresize', $config->getBool('text_imgresize', true)) ?>
                        <?= $num('image_resize_width', $config->getInt('image_resize_width', 800), 100, 2560, 'B px') ?>
                        <?= $num('image_resize_height', $config->getInt('image_resize_height', 600), 100, 2560, 'H px') ?>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Bildgrößen in Signaturen</strong><span>Automatische Begrenzung (Breite &times; Höhe) für Signatur-Bilder.</span></div>
                    <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                        <?= $sw('user_imgresize', $config->getBool('user_imgresize', true)) ?>
                        <?= $num('sig_image_max_width', $config->getInt('sig_image_max_width', 500), 60, 1600, 'B px') ?>
                        <?= $num('sig_image_max_height', $config->getInt('sig_image_max_height', 150), 40, 600, 'H px') ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php elseif ($sec === 'member'): ?>
            <?php
            $rad = static fn(string $name, bool $val): string =>
                '<div style="display:inline-flex;gap:1.1rem;align-items:center;">'
                . '<label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="1"' . ($val ? ' checked' : '') . '> aktiviert</label>'
                . '<label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="0"' . (!$val ? ' checked' : '') . '> deaktiviert</label>'
                . '</div>';
            $viewMinRole = $config->getString('member_view_min_role', $config->getBool('member_list_public', true) ? 'guest' : 'user');
            $rolesList = is_array($roles ?? null) ? $roles : [];
            $orderedSlugs = ['mainadmin', 'admin', 'supermod', 'mod', 'vip', 'member', 'junior', 'user'];
            $displayRoles = [];
            foreach ($orderedSlugs as $os) {
                if (isset($rolesList[$os])) {
                    $displayRoles[$os] = $rolesList[$os];
                }
            }
            foreach ($rolesList as $rs => $rObj) {
                if (!isset($displayRoles[$rs]) && !in_array($rs, ['guest', 'banned'], true)) {
                    $displayRoles[$rs] = $rObj;
                }
            }
            $inactiveHex = $config->getString('status_color_inactive', '808080');
            $delMode = $config->getString('member_delete_mode', $config->getBool('member_allow_delete', true) ? 'auto' : 'disabled');
            $delPmVal = $config->getString('notify_user_delete_pms');
            $candList = is_array($helpdeskCandidates ?? null) ? $helpdeskCandidates : [];
            $candMap = [];
            foreach ($candList as $cRow) {
                $candMap[(int)$cRow['id']] = (string)$cRow['username'];
            }
            $pickedDelNames = [];
            foreach (preg_split('/[\r\n,;]+/', trim($delPmVal)) ?: [] as $dLn) {
                $dId = (int)trim($dLn);
                if ($dId > 0) {
                    $pickedDelNames[] = isset($candMap[$dId]) ? ($candMap[$dId] . ' (#' . $dId . ')') : ('#' . $dId);
                }
            }
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzer- und Nicknamen</strong><span>Bestimmt die minimale und maximale Anzahl an Zeichen, die in Benutzer- und Nicknamen vorkommen dürfen (max. 50 Zeichen).</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;flex-direction:column;gap:0.35rem;">
                    <div style="display:flex;align-items:center;gap:0.4rem;"><span>min.</span><input type="number" name="member_name_min" min="2" max="16" value="<?= (int)$config->getInt('member_name_min', 3) ?>" style="width:72px;"><span>Zeichen</span></div>
                    <div style="display:flex;align-items:center;gap:0.4rem;"><span>max.</span><input type="number" name="member_name_max" min="12" max="50" value="<?= (int)$config->getInt('member_name_max', 50) ?>" style="width:72px;"><span>Zeichen</span></div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzerinformationen</strong><span>Benutzerstatus, der benötigt wird, um die Benutzerliste &amp; Profile einzusehen.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('member_view_min_role', $viewMinRole, false) ?></div>
            </div>

            <div class="mnc-edit-subhead">Benutzerstatus-Farben</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Linke Navigation</strong><span>Benutzerstatus-Farben für die linke Navigation aktivieren.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('status_colors_left', $config->getBool('status_colors_left', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Rechte Navigation</strong><span>Benutzerstatus-Farben für die rechte Navigation aktivieren.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('status_colors_right', $config->getBool('status_colors_right', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Hauptcontent</strong><span>Benutzerstatus-Farben für den Hauptcontent aktivieren.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('status_colors_body', $config->getBool('status_colors_body', true)) ?></div>
            </div>
            <?php foreach ($displayRoles as $rSlug => $rInfo):
                $hex = (string)$rInfo['color_hex'];
                $rLbl = (string)$rInfo['label'];
                $cpId = 'mncRcCp_' . $rSlug;
                $txId = 'mncRcTx_' . $rSlug;
                $pvId = 'mncRcPv_' . $rSlug;
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong><?= $e($rLbl) ?></strong><span>Hex-Farbcode (ohne #) für den Status <?= $e($rLbl) ?>.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
                    <input type="color" id="<?= $e($cpId) ?>" value="#<?= $e($hex) ?>" style="width:32px;height:26px;padding:1px;border:1px solid var(--mnc-acp-border);border-radius:3px;cursor:pointer;" oninput="var h=this.value.slice(1);var t=document.getElementById('<?= $e($txId) ?>');var p=document.getElementById('<?= $e($pvId) ?>');if(t)t.value=h;if(p)p.style.color='#'+h;">
                    <span>#</span>
                    <input type="text" id="<?= $e($txId) ?>" name="role_colors[<?= $e($rSlug) ?>]" value="<?= $e($hex) ?>" maxlength="6" pattern="[0-9a-fA-F]{6}" style="width:80px;font-family:ui-monospace,Consolas,monospace;" oninput="var h=this.value.replace(/[^0-9a-f]/gi,'').slice(0,6);if(h.length===6){var c=document.getElementById('<?= $e($cpId) ?>');var p=document.getElementById('<?= $e($pvId) ?>');if(c)c.value='#'+h;if(p)p.style.color='#'+h;}">
                    <strong id="<?= $e($pvId) ?>" style="color:#<?= $e($hex) ?>;margin-left:0.35rem;"><?= $e($rLbl) ?></strong>
                </div>
            </div>
            <?php endforeach; ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Nicht aktivierte Benutzer</strong><span>Hex-Farbcode (ohne #) für nicht aktivierte Benutzer.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
                    <input type="color" id="mncRcCp_inactive" value="#<?= $e($inactiveHex) ?>" style="width:32px;height:26px;padding:1px;border:1px solid var(--mnc-acp-border);border-radius:3px;cursor:pointer;" oninput="var h=this.value.slice(1);var t=document.getElementById('mncRcTx_inactive');var p=document.getElementById('mncRcPv_inactive');if(t)t.value=h;if(p)p.style.color='#'+h;">
                    <span>#</span>
                    <input type="text" id="mncRcTx_inactive" name="status_color_inactive" value="<?= $e($inactiveHex) ?>" maxlength="6" pattern="[0-9a-fA-F]{6}" style="width:80px;font-family:ui-monospace,Consolas,monospace;" oninput="var h=this.value.replace(/[^0-9a-f]/gi,'').slice(0,6);if(h.length===6){var c=document.getElementById('mncRcCp_inactive');var p=document.getElementById('mncRcPv_inactive');if(c)c.value='#'+h;if(p)p.style.color='#'+h;}">
                    <span id="mncRcPv_inactive" style="color:#<?= $e($inactiveHex) ?>;font-weight:700;margin-left:0.35rem;">Nicht aktiviert</span>
                </div>
            </div>

            <div class="mnc-edit-subhead">Benutzerkonten Löschen</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>per E-Mail</strong><span>E-Mail-Adressen, an die eine Information bei Benutzerkonten-Löschung bzw. Löschmarkierung gesendet werden soll (je Zeile eine Angabe).</span></div>
                <div class="mnc-edit-ctrl"><textarea name="notify_user_delete_emails" rows="3" maxlength="4000" style="font-family:ui-monospace,Consolas,monospace;" placeholder="info@example.org"><?= $e($config->getString('notify_user_delete_emails')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>per PN*</strong>
                    <span>Benutzer-IDs, die eine Kurznachricht bei Benutzerkonten-Löschung erhalten sollen (je Zeile eine ID).</span>
                    <span style="display:block;margin-top:0.25rem;font-weight:700;color:var(--mnc-acp-th-text, #145321);">Gewählte Benutzer: <?= $e($pickedDelNames !== [] ? implode(', ', $pickedDelNames) : '–') ?></span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea id="mncDelPmBox" name="notify_user_delete_pms" rows="2" maxlength="2000" style="font-family:ui-monospace,Consolas,monospace;" placeholder="1"><?= $e($delPmVal) ?></textarea>
                    <div style="display:flex;gap:0.4rem;align-items:center;flex-wrap:wrap;margin-top:0.35rem;">
                        <?php if ($candList !== []): ?>
                            <select id="mncDelPmPick" style="max-width:210px;">
                                <option value="">Benutzer hinzufügen…</option>
                                <?php foreach ($candList as $cand): ?>
                                    <option value="<?= (int)$cand['id'] ?>">ID <?= (int)$cand['id'] ?> – <?= $e((string)$cand['username']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="mnc-btn mnc-btn-sm" onclick="var p=document.getElementById('mncDelPmPick'),b=document.getElementById('mncDelPmBox');if(p&&p.value&&b){b.value=(b.value.trim()?b.value.trim()+'\n':'')+p.value;}">+ ID übernehmen</button>
                        <?php endif; ?>
                        <a class="mnc-btn mnc-btn-sm" href="index.php?route=users" target="_blank" rel="noopener"><?= Icons::svg('search', 12) ?> Benutzer suchen</a>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzerkonten löschen</strong><span>Legt fest, ob eine Löschung von Benutzerkonten durch Mitglieder möglich ist.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="member_delete_mode" size="3" style="min-width:290px;max-width:380px;height:auto;padding:3px;">
                        <option value="disabled" <?= $delMode === 'disabled' ? 'selected' : '' ?>>Löschoption nicht verfügbar</option>
                        <option value="mark" <?= $delMode === 'mark' ? 'selected' : '' ?>>Benutzer dürfen nur markieren</option>
                        <option value="auto" <?= $delMode === 'auto' ? 'selected' : '' ?>>Automatische Löschung durch Benutzer</option>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-subhead">Benutzerrechte</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Geschlechtauswahl</strong><span>Wenn aktiviert, kann jeder Benutzer sein Geschlecht ändern.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('member_allow_gender', $config->getBool('member_allow_gender', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Geburtstag</strong><span>Wenn aktiviert, kann jeder Benutzer sein Geburtsdatum ändern.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('member_allow_birthday', $config->getBool('member_allow_birthday', true)) ?></div>
            </div>

            <div class="mnc-edit-subhead">Einstellungen für private Nachrichten</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Vorhaltezeit privater Nachrichten</strong><span>Standard-Vorhaltezeit privater Nachrichten in Tagen (0 = unbegrenzt).</span></div>
                <div class="mnc-edit-ctrl"><?= $num('pm_retention_days', $config->getInt('pm_retention_days', 90), 0, 3650, 'Tage') ?></div>
            </div>

            <div class="mnc-edit-subhead">Sonstiges</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Textformatierungen</strong><span>BB-Code für Signaturen, private Nachrichten usw. zulassen.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('member_allow_bbcode', $config->getBool('member_allow_bbcode', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Smilies</strong><span>Smilies in Signaturen, Kurznachrichten usw. zulassen.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('member_allow_smilies', $config->getBool('member_allow_smilies', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Grafiken</strong><span>Grafiken und Bilder in Signaturen, Kurznachrichten usw. zulassen.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('member_allow_sig_images', $config->getBool('member_allow_sig_images', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Gästebuch</strong><span>Aktiviert bzw. deaktiviert das persönliche Gästebuch der Mitglieder.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('member_profile_gb_global', $config->getBool('member_profile_gb_global', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Formularmailer</strong><span>Legt fest, ob E-Mails an Benutzer direkt über die Website versendet werden.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('member_formmailer_enabled', $config->getBool('member_formmailer_enabled', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Geistmodus erlauben</strong><span>Mitglieder können ihren Online-Status in den Profileinstellungen verbergen.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('member_allow_ghost', $config->getBool('member_allow_ghost', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Individuelle Designs gestatten</strong><span>Jeder Benutzer darf ein eigenes freigegebenes Design wählen.</span></div>
                <div class="mnc-edit-ctrl"><?= $rad('member_allow_design_switch', $config->getBool('member_allow_design_switch', true)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Seitenanzeige</strong><span>Legt fest, wie viele Benutzer auf den Übersichtsseiten angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="member_per_page" min="6" max="100" value="<?= (int)$config->getInt('member_per_page', 40) ?>" style="max-width:85px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Freunde &amp; Online-Timeout</strong><span>Zusätzliche Community-Optionen (Freundschafts-/Blocklisten &amp; Online-Zeitraum).</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
                    <label class="mnc-checkbox"><input type="checkbox" name="member_friends_enabled" value="1" <?= $config->getBool('member_friends_enabled', true) ? 'checked' : '' ?>> <span>Freunde &amp; Blocklisten aktiv</span></label>
                    <?= $num('member_online_timeout_min', $config->getInt('member_online_timeout_min', 15), 3, 120, 'Min.') ?>
                </div>
            </div>

            <div class="mnc-edit-subhead">Signaturbilder</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Signaturbild-Verzeichnis</strong><span>Speicherort für hochgeladene Signaturbilder ausgehend vom Installationsverzeichnis (z. B. <code>uploads/signatures</code>).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="sig_image_dir" maxlength="160" value="<?= $e($config->getString('sig_image_dir', 'uploads/signatures')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzerstatus für Signaturbilder</strong><span>Ab welchem Benutzerstatus dürfen Mitglieder Signaturbilder hochladen?</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('sig_image_min_role', $config->getString('sig_image_min_role', 'user'), false) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Maximale Dateigröße</strong><span>Legt die maximale Dateigröße eines Signaturbildes in kB fest.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('sig_image_max_kb', $config->getInt('sig_image_max_kb', 2048), 32, 8192, 'kB') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Maximale Abmessungen</strong><span>Maximale Größe von Signaturbildern in Pixeln (Höhe &times; Breite).</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
                    <input type="number" name="sig_image_max_height" min="40" max="1000" value="<?= (int)$config->getInt('sig_image_max_height', 200) ?>" style="width:80px;">
                    <span>&times;</span>
                    <input type="number" name="sig_image_max_width" min="60" max="1600" value="<?= (int)$config->getInt('sig_image_max_width', 500) ?>" style="width:80px;">
                    <span>px</span>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Maximale Anzahl Bilder</strong><span>Wie viele Signaturbilder pro Benutzer gleichzeitig gespeichert werden dürfen.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="sig_image_max_count" min="1" max="10" value="<?= (int)$config->getInt('sig_image_max_count', 1) ?>" style="max-width:75px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Maximale Anzeigehöhe</strong><span>Maximale Höhe der Signaturbild-Darstellung im Forum/Profil in Pixeln.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('sig_image_display_max_height', $config->getInt('sig_image_display_max_height', 250), 40, 800, 'px') ?></div>
            </div>

        <?php elseif ($sec === 'avatars'): ?>
            <?php
            $curAvMode = $config->getString('avatar_mode', '');
            if (!in_array($curAvMode, ['upload', 'gallery', 'disabled'], true)) {
                $curAvMode = $config->getBool('avatar_upload_enabled', true)
                    ? 'upload'
                    : ($config->getBool('avatar_gallery_enabled', true) ? 'gallery' : 'disabled');
            }
            $curPhMode = $config->getString('photo_mode', 'upload');
            if (!in_array($curPhMode, ['upload', 'gallery', 'disabled'], true)) {
                $curPhMode = 'upload';
            }
            $avPxDef = $config->getInt('avatar_max_px', 256);
            $phPxDef = $config->getInt('photo_max_px', 1200);
            ?>
            <div class="mnc-edit-subhead">Benutzer Avatareinstellung</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Verwendung von Avataren</strong><span>Legt fest, ob Benutzer Avatare benutzen und hochladen können.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="avatar_mode" size="3" style="min-width:310px;max-width:420px;height:auto;padding:3px;">
                        <option value="upload" <?= $curAvMode === 'upload' ? 'selected' : '' ?>>Hochladen &amp; Verwendung von Avataren erlauben</option>
                        <option value="gallery" <?= $curAvMode === 'gallery' ? 'selected' : '' ?>>nur vorgegebene Avatare</option>
                        <option value="disabled" <?= $curAvMode === 'disabled' ? 'selected' : '' ?>>keine Verwendung von Avataren</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzerstatus für Avatar-Upload</strong><span>Ab welchem Benutzerstatus dürfen Mitglieder eigene Avatare hochladen?</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><?= $roleSelect('avatar_upload_min_role', $config->getString('avatar_upload_min_role', 'user'), false) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Avatar Verzeichnis</strong><span>Speicherort für alle Avatare. Dieses Verzeichnis muss vorhanden sein und Schreibrechte besitzen (ausgehend vom Installationsverzeichnis).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="avatar_dir" maxlength="160" value="<?= $e($config->getString('avatar_dir', 'uploads/avatars')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Dateigröße</strong><span>Legt die maximale Dateigröße von Benutzer-Avataren fest (Angabe in kB).</span></div>
                <div class="mnc-edit-ctrl"><?= $num('avatar_max_kb', $config->getInt('avatar_max_kb', 512), 16, 4096, 'kB') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Abmessungen</strong><span>Maximale Größe von Avataren in Pixel (Höhe &times; Breite).</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
                    <input type="number" name="avatar_max_height" min="32" max="1024" value="<?= (int)$config->getInt('avatar_max_height', $avPxDef) ?>" style="width:80px;">
                    <span>&times;</span>
                    <input type="number" name="avatar_max_width" min="32" max="1024" value="<?= (int)$config->getInt('avatar_max_width', $avPxDef) ?>" style="width:80px;">
                    <span>px</span>
                </div>
            </div>

            <div class="mnc-edit-subhead">Benutzer Fotoeinstellung</div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Verwendung von Profil Foto</strong><span>Legt fest, ob Benutzer ein eigenes Profilfoto verwenden dürfen.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="photo_mode" size="3" style="min-width:310px;max-width:420px;height:auto;padding:3px;">
                        <option value="upload" <?= $curPhMode === 'upload' ? 'selected' : '' ?>>Hochladen &amp; Verwendung von Profil Foto erlauben</option>
                        <option value="gallery" <?= $curPhMode === 'gallery' ? 'selected' : '' ?>>nur vorgegebene Fotos</option>
                        <option value="disabled" <?= $curPhMode === 'disabled' ? 'selected' : '' ?>>keine Verwendung von Profil Fotos</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Foto Verzeichnis</strong><span>Speicherort für alle Fotos. Dieses Verzeichnis muss vorhanden sein und Schreibrechte besitzen (ausgehend vom Installationsverzeichnis).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="photo_dir" maxlength="160" value="<?= $e($config->getString('photo_dir', 'uploads/photos')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Dateigröße</strong><span>Legt die maximale Dateigröße von Benutzerfotos fest (Angabe in kB; <code>0</code> = Standard 2048 kB).</span></div>
                <div class="mnc-edit-ctrl"><?= $num('photo_max_kb', $config->getInt('photo_max_kb', 2048), 0, 8192, 'kB') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Abmessungen</strong><span>Maximale Größe vom Foto in Pixel (Höhe &times; Breite).</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
                    <input type="number" name="photo_max_height" min="64" max="2400" value="<?= (int)$config->getInt('photo_max_height', $phPxDef) ?>" style="width:80px;">
                    <span>&times;</span>
                    <input type="number" name="photo_max_width" min="64" max="2400" value="<?= (int)$config->getInt('photo_max_width', $phPxDef) ?>" style="width:80px;">
                    <span>px</span>
                </div>
            </div>

        <?php elseif ($sec === 'rss'): ?>
            <?php
            $rssRad = static fn(string $name, bool $val): string =>
                '<div style="display:inline-flex;gap:1.1rem;align-items:center;">'
                . '<label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="1"' . ($val ? ' checked' : '') . '> Ja</label>'
                . '<label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="0"' . (!$val ? ' checked' : '') . '> Nein</label>'
                . '</div>';
            $rssBlocks = [
                'content' => ['RSS-Feed für Inhaltstexte', 'Inhalts-Feed aktivieren', 'Inhaltstexte', 'Titel für Inhaltstexte', 'Inhalts-Feed', 10, 'content'],
                'article' => ['RSS-Feed für Artikel', 'Artikel-Feed aktivieren', 'Artikel', 'Titel für Artikel-Feed', 'Artikel-Feed', 10, 'article'],
                'news' => ['RSS-Feed für News', 'News-Feed aktivieren', 'News', 'Titel für News-Feed', 'News-Feed', 10, 'news'],
                'links' => ['RSS-Feed für Verweise (externe Links)', 'Verweis-Feed aktivieren', 'Verweise', 'Titel für den Verweis-Feed', 'Verweis-Feed', 10, 'links'],
                'downloads' => ['RSS-Feed für Downloads', 'Download-Feed aktivieren', 'Downloads', 'Titel für Download-Feed', 'Download-Feed', 10, 'downloads'],
                'forum' => ['RSS-Feed für Foren', 'Foren-Feed aktivieren', 'Foren', 'Titel für den Foren-Feed', 'Foren-Feed', 10, 'forum'],
            ];
            $hasVideoAddon = isset($app) && $app->plugins()->isActive('video-library');
            if ($hasVideoAddon) {
                $rssBlocks['video'] = ['RSS-Feed für Videos', 'Video-Feed aktivieren', 'Videos', 'Titel für den Video-Feed', 'Video-Feed', 15, 'videos'];
            }
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Seitentitel</strong><span>Titel der RSS-Feed Auswahlseite (<code>index.php?route=rss&amp;view=list</code>).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="rss_page_title" maxlength="120" value="<?= $e($config->getString('rss_page_title', 'RSS-FEEDS')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Seitentext</strong><span>Dieser Text wird auf der Auswahlseite der RSS-Feeds angezeigt. Wenn Sie das Feld leer lassen, wird ein Standardtext angezeigt. Verwendung von BB-Code erlaubt.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="rss_page_text" rows="4" maxlength="3000"><?= $e($config->getString('rss_page_text')) ?></textarea></div>
            </div>
            <?php foreach ($rssBlocks as $rk => [$subTitle, $actLbl, $typeLbl, $titleLbl, $defTitle, $defLim, $feedParam]): ?>
                <div class="mnc-edit-subhead" style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                    <span><?= $e($subTitle) ?></span>
                    <code style="font-size:0.75rem;font-weight:400;">index.php?route=rss&amp;feed=<?= $e($feedParam) ?></code>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong><?= $e($actLbl) ?></strong><span>Legt fest, ob der RSS-Feed für <?= $e($typeLbl) ?> zur Verfügung gestellt werden soll.</span></div>
                    <div class="mnc-edit-ctrl"><?= $rssRad('rss_' . $rk . '_enabled', $config->getBool('rss_' . $rk . '_enabled', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong><?= $e($titleLbl) ?></strong><span>Dieser Titel wird für den RSS-Feed verwendet. Wenn Sie keinen Titel angeben, wird ein Standardtitel verwendet.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="rss_<?= $e($rk) ?>_title" maxlength="120" value="<?= $e($config->getString('rss_' . $rk . '_title', $defTitle)) ?>"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Anzahl der angezeigten Einträge</strong><span>Legen Sie die Anzahl der maximal angezeigten Einträge fest. Erlaubter Zahlenbereich 1 bis 100.</span></div>
                    <div class="mnc-edit-ctrl"><input type="number" name="rss_<?= $e($rk) ?>_limit" min="1" max="100" value="<?= (int)$config->getInt('rss_' . $rk . '_limit', $defLim) ?>" style="max-width:85px;"></div>
                </div>
            <?php endforeach; ?>

        <?php elseif ($sec === 'social'): ?>
            <?php
            $sLinks = is_array($socialLinks ?? null) ? $socialLinks : (is_array($config->get('social_links', [])) ? $config->get('social_links', []) : []);
            $sLabels = is_array($socialLabels ?? null) ? $socialLabels : (is_array($config->get('social_labels', [])) ? $config->get('social_labels', []) : []);
            $socialDefs = [
                'discord' => ['Discord', 'Discord Einladungslink oder Code', 'Tragen Sie hier den Einladungslink (z. B. https://discord.gg/ihrcode) oder nur den Einladungscode Ihres Discord-Servers ein.', 'https://discord.gg/...'],
                'youtube' => ['YouTube', 'YouTube-Kanal (@Handle oder URL)', 'Tragen Sie hier Ihr YouTube-Handle (z. B. @MeinKanal) oder die vollständige Kanal-URL ein.', '@MeinKanal oder https://www.youtube.com/@MeinKanal'],
                'instagram' => ['Instagram', 'Instagram Benutzername oder URL', 'Tragen Sie hier Ihren Instagram-Benutzernamen oder die vollständige Profil-URL ein.', 'benutzername oder https://www.instagram.com/...'],
                'x' => ['X (ehemals Twitter)', 'X / Twitter Benutzername oder URL', 'Tragen Sie hier Ihren X-Benutzernamen (z. B. @meinname) oder die Profil-URL (https://x.com/...) ein.', '@meinname oder https://x.com/...'],
                'facebook' => ['Facebook', 'Facebook Seitenname oder URL', 'Tragen Sie hier den Benutzernamen Ihrer Facebook-Seite oder die vollständige URL (https://www.facebook.com/...) ein.', 'seitenname oder https://www.facebook.com/...'],
                'tiktok' => ['TikTok', 'TikTok Benutzername oder URL', 'Tragen Sie hier Ihren TikTok-Benutzernamen (z. B. @meinname) oder die vollständige Profil-URL ein.', '@benutzername oder https://www.tiktok.com/@...'],
                'twitch' => ['Twitch', 'Twitch Kanalname oder URL', 'Tragen Sie hier Ihren Twitch-Kanalnamen oder die vollständige URL (https://www.twitch.tv/...) ein.', 'kanalname oder https://www.twitch.tv/...'],
                'github' => ['GitHub', 'GitHub Benutzername / Organisation oder URL', 'Tragen Sie hier Ihren GitHub-Namen, ein Repository (user/repo) oder die vollständige URL ein.', 'benutzername oder https://github.com/...'],
                'steam' => ['Steam', 'Steam Gruppenname oder URL', 'Tragen Sie hier den Namen Ihrer Steam-Gruppe oder die vollständige URL (https://steamcommunity.com/groups/...) ein.', 'gruppenname oder https://steamcommunity.com/groups/...'],
            ];
            ?>
            <div style="padding:0.65rem 0.9rem;background:var(--mnc-acp-surface-soft, #f5faf6);border-bottom:1px solid var(--mnc-acp-border, #d7e6da);font-size:0.82rem;color:var(--mnc-acp-th-text, #1c3a23);">
                <strong>Datenschutzfreundlich:</strong> Alle hinterlegten Profile werden als direkte HTTPS-Links ohne externe Tracking-Skripte eingebunden. Aktivieren Sie unter <strong>Navigation &rarr; Navboxen</strong> die Box <strong>„Soziale Netzwerke“</strong>, um alle ausgefüllten Kanäle gemeinsam anzuzeigen. Leere Felder werden automatisch ausgeblendet.
            </div>
            <?php foreach ($socialDefs as $sk => [$sHeading, $sFieldTitle, $sDesc, $sPh]): ?>
                <div class="mnc-edit-subhead"><?= $e($sHeading) ?></div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong><?= $e($sFieldTitle) ?></strong><span><?= $e($sDesc) ?></span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="social_<?= $e($sk) ?>" maxlength="255" value="<?= $e((string)($sLinks[$sk] ?? '')) ?>" placeholder="<?= $e($sPh) ?>"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Individuelle Linkbeschriftung</strong><span>Optionaler Anzeigetext für den Link. Bleibt das Feld leer, wird eine Standardbeschriftung verwendet.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="social_label_<?= $e($sk) ?>" maxlength="80" value="<?= $e((string)($sLabels[$sk] ?? '')) ?>"></div>
                </div>
            <?php endforeach; ?>

        <?php else: ?>
            <?php $refTrackOn = $config->getBool('referer_tracking_enabled', true); ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Referrer aufzeichnen</strong><span>Wenn diese Option aktiviert ist, werden die Herkunfts-Domains Ihrer Besucher DSGVO-konform aufgezeichnet.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="referer_tracking_enabled" size="2" style="min-width:120px;height:auto;padding:3px;">
                        <option value="1" <?= $refTrackOn ? 'selected' : '' ?>>aktiviert</option>
                        <option value="0" <?= !$refTrackOn ? 'selected' : '' ?>>deaktiviert</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Speicherzeitraum</strong><span>Referrer bleiben für die Anzahl der eingetragenen Tage gespeichert. Tragen Sie <strong>0</strong> ein, wird die automatische Löschung deaktiviert.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('referer_retention_days', $config->getInt('referer_retention_days', 90), 0, 730, 'Tage') ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Referrer filtern</strong><span>URL oder Teile einer URL, die durch die Aufzeichnung der Referrer nicht erfasst werden sollen. Bereits erfasste Adressen, auf die diese Einstellungen zutreffen, werden bei der Anzeige ausgefiltert.<br>Mehrere Angaben möglich, je Zeile nur eine Angabe.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="referer_filter" rows="6" style="font-family:ui-monospace,Consolas,monospace;" placeholder="example-ignore.tld&#10;*.intern.local"><?= $e($config->getString('referer_filter')) ?></textarea></div>
            </div>
        <?php endif; ?>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <button type="reset" class="mnc-btn">Zurücksetzen</button>
        </div>
    </form>
</section>
