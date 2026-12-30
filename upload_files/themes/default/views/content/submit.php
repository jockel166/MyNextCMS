<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, mixed> $form */
/** @var string $error */
/** @var array<string, list<array<string, mixed>>> $categoriesByType */
/** @var callable $e */
$type = (string)($form['submit_type'] ?? 'news');
?>
<div class="mnc-p2-hero">
    <div class="mnc-p2-hero-top">
        <div>
            <div class="mnc-p2-kicker">Community &middot; Mitmachen</div>
            <h1>Inhalt oder Weblink einreichen</h1>
        </div>
    </div>
    <div class="mnc-p2-pills">
        <a class="mnc-p2-pill" href="index.php?route=news">News</a>
        <a class="mnc-p2-pill" href="index.php?route=articles">Artikel</a>
        <a class="mnc-p2-pill" href="index.php?route=downloads">Downloads</a>
        <a class="mnc-p2-pill" href="index.php?route=links">Weblinks</a>
        <span class="mnc-p2-pill is-active">Einsenden</span>
    </div>
</div>

<section class="mnc-p2-panel">
    <div class="mnc-p2-panel-hd">
        <span><?= Icons::svg('plus', 15) ?> Neuen Beitrag zur Prüfung einreichen</span>
    </div>
    <div class="mnc-p2-panel-bd">
        <p class="mnc-muted" style="margin-top:0;">Reichen Sie News, Artikel, Download-Tipps oder Weblinks ein. Nach kurzer Prüfung durch unser Team wird Ihr Beitrag veröffentlicht.</p>

        <?php if ($error !== ''): ?>
            <div class="mnc-alert mnc-alert-danger"><?= $e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="index.php?route=submit" class="mnc-form">
            <div class="mnc-grid-2">
                <label class="mnc-field">
                    <span>Art der Einreichung</span>
                    <select name="submit_type" id="mnc-submit-type">
                        <option value="news" <?= $type === 'news' ? 'selected' : '' ?>>News-Meldung</option>
                        <option value="article" <?= $type === 'article' ? 'selected' : '' ?>>Artikel / Guide</option>
                        <option value="download" <?= $type === 'download' ? 'selected' : '' ?>>Download-Tipp</option>
                        <option value="link" <?= $type === 'link' ? 'selected' : '' ?>>Weblink / Verweis</option>
                    </select>
                </label>

                <label class="mnc-field">
                    <span>Kategorie</span>
                    <select name="category_id" id="mnc-submit-cat">
                        <option value="0">– Ohne Kategorie –</option>
                        <?php foreach ($categoriesByType as $cType => $cats): ?>
                            <?php foreach ($cats as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" data-type="<?= $e($cType) ?>" <?= (int)$form['category_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                                    <?= $e($c['title']) ?> (<?= $e(strtoupper($cType)) ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <label class="mnc-field">
                <span>Titel *</span>
                <input type="text" name="title" value="<?= $e((string)$form['title']) ?>" required maxlength="180">
            </label>

            <label class="mnc-field" id="mnc-submit-url-wrap">
                <span>Ziel-URL / Download-URL (bei Weblinks &amp; Downloads erforderlich)</span>
                <input type="url" name="url" value="<?= $e((string)$form['url']) ?>" placeholder="https://...">
            </label>

            <label class="mnc-field" id="mnc-submit-teaser-wrap">
                <span>Kurz-Anreißer (optional)</span>
                <input type="text" name="teaser" value="<?= $e((string)$form['teaser']) ?>" maxlength="320">
            </label>

            <div class="mnc-field">
                <label for="mnc-submit-body">Inhalt / Beschreibung (BBCode unterstützt) *</label>
                <textarea id="mnc-submit-body" name="body" rows="8" data-mnc-bbcode="1" required><?= $e((string)$form['body']) ?></textarea>
            </div>

            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check-circle', 15) ?> Zur Freigabe einreichen</button>
                <button type="button" class="mnc-btn" data-mnc-preview-for="mnc-submit-body">Vorschau</button>
            </div>
        </form>
    </div>
</section>

<script>
(function(){
    var sel = document.getElementById('mnc-submit-type');
    var cat = document.getElementById('mnc-submit-cat');
    var urlWrap = document.getElementById('mnc-submit-url-wrap');
    var teaserWrap = document.getElementById('mnc-submit-teaser-wrap');
    if (!sel || !cat) return;
    function sync() {
        var t = sel.value;
        urlWrap.style.display = (t === 'link' || t === 'download') ? '' : 'none';
        teaserWrap.style.display = (t === 'link') ? 'none' : '';
        Array.prototype.forEach.call(cat.options, function(opt) {
            var dt = opt.getAttribute('data-type');
            if (!dt) return;
            opt.hidden = (dt !== t);
        });
    }
    sel.addEventListener('change', sync);
    sync();
})();
</script>
