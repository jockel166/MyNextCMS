<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $events */
/** @var array<string, array<string, mixed>> $roles */
/** @var callable $e */
?>
<div class="mnc-acp-page-head">
    <h1><?= Icons::svg('bell', 17) ?> Eventkalender verwalten</h1>
</div>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('plus', 14) ?> Neuen Termin anlegen</h2>
    <form method="post" action="index.php?route=calendar-admin" style="margin:0;">
        <input type="hidden" name="cal_action" value="create">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel *</strong><span>Bezeichnung des Termins oder Events.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="title" required maxlength="180"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beginn &amp; Ende</strong><span>Startzeitpunkt (Pflicht) und optionales Ende.</span></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-grid-2">
                        <input type="datetime-local" name="starts_at" required>
                        <input type="datetime-local" name="ends_at">
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Ort / Server &amp; Kategorie</strong><span>Treffpunkt (z. B. TS3/Discord) und Kategorie-Label.</span></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-grid-2">
                        <input type="text" name="location" maxlength="160" placeholder="Ort / Server / TS3">
                        <input type="text" name="category" value="Community" maxlength="48">
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sichtbar ab Rolle</strong><span>Mindestrolle für die Anzeige im Kalender.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="min_role" style="max-width:260px;">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>"><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beschreibung (BBCode)</strong><span>Ausführliche Event-Details für Teilnehmer.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="description" rows="4" data-mnc-bbcode="1"></textarea></div>
            </div>
        </div>
        <div class="mnc-edit-footbar">
            <span></span>
            <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 14) ?> Termin speichern</button>
        </div>
    </form>
</section>

<section class="mnc-card">
    <h2>Termine (<?= count($events) ?>)</h2>
    <div class="mnc-table-wrap">
        <table class="mnc-table">
            <thead><tr><th>Datum</th><th>Titel / Kategorie</th><th>Aktion</th></tr></thead>
            <tbody>
            <?php foreach ($events as $ev): ?>
                <tr>
                    <td><?= $e(date('d.m.Y H:i', (int)$ev['starts_at'])) ?></td>
                    <td><strong><?= $e($ev['title']) ?></strong><div class="mnc-muted" style="font-size:11.5px;"><?= $e($ev['category']) ?></div></td>
                    <td>
                        <form method="post" action="index.php?route=calendar-admin" class="mnc-nav-inline-form">
                            <input type="hidden" name="cal_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$ev['id'] ?>">
                            <button type="submit" class="mnc-acp-icobtn" title="Termin löschen" aria-label="Löschen"><?= Icons::svg('trash', 16) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
