<?php
declare(strict_types=1);

/** @var array<string, string> $smilies */
/** @var list<array<string, mixed>> $ranks */
/** @var callable $e */

$bbExamples = [
    ['[b]Fett[/b]', 'Fetter Text'],
    ['[i]Kursiv[/i]', 'Kursiver Text'],
    ['[u]Unterstrichen[/u]', 'Unterstrichener Text'],
    ['[s]Durchgestrichen[/s]', 'Durchgestrichener Text'],
    ['[color=#147a42]Grün[/color]', 'Farbiger Text (Hex-Farbe)'],
    ['[url=https://example.org]Linktext[/url]', 'Klickbarer Link'],
    ['[img]uploads/media/bild.png[/img]', 'Bild einbinden'],
    ['[lightbox=uploads/hosted/bild.png]uploads/hosted/bild.png[/lightbox]', 'Klickbares Bild mit Lightbox'],
    ['[quote=Autor]Zitattext[/quote]', 'Zitatblock (auch Multi-Zitat im Forum)'],
    ['[spoiler=Titel]Versteckter Text[/spoiler]', 'Ausklappbarer Spoiler'],
    ['[code]echo "Hallo";[/code]', 'Quelltextblock'],
    ['[table][tr][th]Kopf[/th][/tr][tr][td]Wert[/td][/tr][/table]', 'Strukturierte Tabelle'],
    ['[youtube]VIDEO_ID[/youtube]', 'YouTube-Video einbetten'],
];
?>
<div class="mnc-svc-wrap">
    <header class="mnc-svc-hero">
        <div class="mnc-svc-hero-main">
            <div class="mnc-svc-kicker">HILFE &middot; FORMATIERUNG &amp; FORENRÄNGE</div>
            <h1 class="mnc-svc-title">Portal-Hilfe, BBCodes &amp; Smilies</h1>
        </div>
        <div class="mnc-svc-pills">
            <span class="mnc-svc-pill"><?= count($bbExamples) ?> BBCodes</span>
            <span class="mnc-svc-pill"><?= count($smilies) ?> Smilies</span>
            <a href="index.php?route=faq" class="mnc-svc-pill">FAQ</a>
        </div>
    </header>

    <section class="mnc-sm-card">
        <header class="mnc-sm-head">BBCode-Befehle</header>
        <div class="mnc-help-tbl-wrap">
            <table class="mnc-help-tbl">
                <thead>
                    <tr>
                        <th style="width:52%;">Eingabe</th>
                        <th>Wirkung</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bbExamples as [$code, $desc]): ?>
                        <tr>
                            <td><code><?= $e($code) ?></code></td>
                            <td><?= $e($desc) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="mnc-sm-card">
        <header class="mnc-sm-head">
            <span>Aktive Smilies</span>
            <span class="mnc-sm-head-cnt">(<?= count($smilies) ?>)</span>
        </header>
        <div class="mnc-help-smilies">
            <?php foreach ($smilies as $code => $symbol): ?>
                <div class="mnc-help-smilie-chip">
                    <span class="mnc-help-smilie-ico"><?= str_starts_with($symbol, '<img ') ? $symbol : $e($symbol) ?></span>
                    <code><?= $e($code) ?></code>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($ranks !== []): ?>
        <section class="mnc-sm-card">
            <header class="mnc-sm-head">
                <span>Forenränge</span>
                <span class="mnc-sm-head-cnt">(<?= count($ranks) ?>)</span>
            </header>
            <div class="mnc-help-tbl-wrap">
                <table class="mnc-help-tbl">
                    <thead>
                        <tr>
                            <th>Rang</th>
                            <th style="width:160px;">Ab Beiträgen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ranks as $r): ?>
                            <tr>
                                <td><span class="mnc-help-rank-pill" style="border-color:#<?= $e((string)$r['badge_color']) ?>;color:#<?= $e((string)$r['badge_color']) ?>;"><?= $e((string)$r['title']) ?></span></td>
                                <td><strong><?= (int)$r['min_posts'] ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
