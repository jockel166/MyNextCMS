<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var list<array<string, mixed>> $pages */
/** @var callable $e */
$mode = $config->getString('frontpage_mode', 'classic_grid');
$pageId = $config->getInt('frontpage_page_id', 0);
$welcomeOn = $config->getBool('frontpage_welcome_enabled', false);
$num = static fn(string $name, int $val): string =>
    '<div class="mnc-unit-field"><input type="number" name="' . $e($name) . '" min="0" max="20" value="' . $val . '" style="width:85px;"><span class="mnc-unit-badge">Einträge</span></div>';
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('home', 14) ?> Startseite</span>
        <span style="display:flex;gap:0.25rem;">
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-all" style="<?= $headBtnStyle ?>">Alle Einstellungen</a>
        </span>
    </h2>

    <form method="post" action="index.php?route=config-frontpage" style="margin:0;">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel der Startseite</strong><span>Der Titel wird in der Titelleiste des Browsers angezeigt (leer = Standard-Seitentitel aus den Stammdaten).</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="frontpage_title" maxlength="140" value="<?= $e($config->getString('frontpage_title')) ?>" placeholder="z. B. Startseite"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Elemente der Startseite</strong>
                    <span>Reihenfolge der Module auf der Startseite – je Zeile ein Modul (<code>news</code>, <code>news:latest</code> für nur die neueste News, <code>articles</code>, <code>forum</code>, <code>downloads</code>, <code>page:slug</code> oder <code>content:ID</code>). Auch das klassische <code>news&amp;contentid=new</code> wird erkannt. Leer lassen für die Standard-Reihenfolge des gewählten Modus.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea id="mncFrontElems" name="frontpage_elements" rows="3" maxlength="1000" style="font-family:ui-monospace,Consolas,monospace;" placeholder="news&#10;articles&#10;forum&#10;downloads"><?= $e($config->getString('frontpage_elements')) ?></textarea>
                    <div style="display:flex;gap:0.35rem;flex-wrap:wrap;margin-top:0.35rem;">
                        <?php foreach (['news:latest' => '+ Neueste News (einzeln)', 'news' => '+ News-Übersicht', 'articles' => '+ Artikel', 'forum' => '+ Forum', 'downloads' => '+ Downloads'] as $bKey => $bLbl): ?>
                            <button type="button" class="mnc-btn mnc-btn-sm" onclick="var b=document.getElementById('mncFrontElems');if(b){b.value=(b.value.trim()?b.value.trim()+'\n':'')+'<?= $e($bKey) ?>';}"><?= $e($bLbl) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Link zur Startseite</strong><span>Optionale eigene Verlinkung für den Startseiten-/Logo-Link. Bleibt das Feld leer, wird <code>index.php?route=home</code> verwendet.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="frontpage_link_url" maxlength="255" value="<?= $e($config->getString('frontpage_link_url')) ?>" placeholder="Leer = Standard (index.php?route=home)"></div>
            </div>

            <div class="mnc-edit-subhead">Startseiten-Modus &amp; Anzeige-Limits (0 = ausblenden)</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Darstellungsart der Startseite</strong><span>Legt fest, welche Blöcke Besucher beim Aufruf der Domain sehen.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="frontpage_mode">
                        <option value="classic_grid" <?= $mode === 'classic_grid' ? 'selected' : '' ?>>Klassisches Portal (News + Artikel + Forum + Downloads)</option>
                        <option value="news_only" <?= $mode === 'news_only' ? 'selected' : '' ?>>Nur Aktuelle News</option>
                        <option value="static_page" <?= $mode === 'static_page' ? 'selected' : '' ?>>Ausgewählte Statische Seite</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Statische Startseite</strong><span>Nur relevant, wenn oben „Ausgewählte Statische Seite“ aktiv ist.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="frontpage_page_id">
                        <option value="0">– Keine ausgewählt –</option>
                        <?php foreach ($pages as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= $pageId === (int)$p['id'] ? 'selected' : '' ?>><?= $e($p['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Aktuelle News</strong><span>Anzahl der News-Kacheln im oberen News-Raster.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('frontpage_news_limit', $config->getInt('frontpage_news_limit', 6)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Artikel</strong><span>Anzahl der angezeigten Artikel-Auszüge unter den News.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('frontpage_articles_limit', $config->getInt('frontpage_articles_limit', 5)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Aktuelle Forenthemen</strong><span>Neueste Themen mit den letzten Antworten aus dem Forum.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('frontpage_forum_limit', $config->getInt('frontpage_forum_limit', 5)) ?></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Neueste Downloads</strong><span>Kompakte Liste der zuletzt hinzugefügten Downloads.</span></div>
                <div class="mnc-edit-ctrl"><?= $num('frontpage_downloads_limit', $config->getInt('frontpage_downloads_limit', 5)) ?></div>
            </div>

            <div class="mnc-edit-subhead">Begrüßungstext</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Begrüßungstext anzeigen</strong><span>Wenn der Begrüßungstext aktiviert ist, erscheint er als erstes Element ganz oben auf der Startseite.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:1.1rem;align-items:center;">
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="frontpage_welcome_enabled" value="1" <?= $welcomeOn ? 'checked' : '' ?>> Ja</label>
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="frontpage_welcome_enabled" value="0" <?= !$welcomeOn ? 'checked' : '' ?>> Nein</label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel der Begrüßung</strong><span>Erscheint über dem Begrüßungstext. BBCode und Smilies sind möglich.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="frontpage_welcome_title" maxlength="160" value="<?= $e($config->getString('frontpage_welcome_title', 'Willkommen in unserer Community!')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Begrüßungstext</strong><span>Begrüßungstext auf der Startseite. BBCode und Smilies sind möglich.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="frontpage_welcome_text" rows="4"><?= $e($config->getString('frontpage_welcome_text')) ?></textarea></div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <button type="reset" class="mnc-btn">Zurücksetzen</button>
        </div>
    </form>
</section>
