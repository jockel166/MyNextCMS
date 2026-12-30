<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $links */
/** @var array<string, mixed>|null $editLink */
/** @var list<array<string, mixed>> $categories */
/** @var list<array<string, mixed>> $roles */
/** @var callable $e */
$isEdit = $editLink !== null;
$st = (string)($editLink['status'] ?? 'published');
$mr = (string)($editLink['min_role'] ?? 'guest');
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $isEdit ? 'Weblink bearbeiten (#' . (int)$editLink['id'] . ')' : 'Neuen Weblink anlegen' ?></h2>
    <form method="post" action="index.php?route=links-admin" style="margin:0;">
        <input type="hidden" name="link_action" value="save_link">
        <input type="hidden" name="id" value="<?= (int)($editLink['id'] ?? 0) ?>">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel</strong><span>Anzeigename des Weblinks.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="title" value="<?= $e((string)($editLink['title'] ?? '')) ?>" required maxlength="180"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Link-URL</strong><span>Vollständige Ziel-URL inklusive <code>https://</code>.</span></div>
                <div class="mnc-edit-ctrl"><input type="url" name="url" value="<?= $e((string)($editLink['url'] ?? '')) ?>" required maxlength="500" placeholder="https://..." style="max-width:460px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kategorie</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="category_id">
                        <option value="0">&ndash; Ohne Kategorie &ndash;</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (int)($editLink['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= $e($c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzerstatus</strong><span>Erforderlicher Mindeststatus zum Ansehen.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="min_role" style="max-width:200px;">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= $mr === (string)$r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Status</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="status" style="max-width:200px;">
                        <option value="published" <?= $st === 'published' ? 'selected' : '' ?>>Veröffentlicht</option>
                        <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>Wartet auf Freigabe</option>
                        <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Entwurf</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beschreibung</strong><span>Optionale Beschreibung (BBCode unterstützt).</span></div>
                <div class="mnc-edit-ctrl"><textarea name="description" rows="3"><?= $e((string)($editLink['description'] ?? '')) ?></textarea></div>
            </div>
            <?php if ($isEdit): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Defekt-Markierung</strong><span>Kennzeichnung als defekter Link.</span></div>
                    <div class="mnc-edit-ctrl"><label class="mnc-checkbox"><input type="checkbox" name="is_broken" value="1" <?= !empty($editLink['is_broken']) ? 'checked' : '' ?>><span>Als defekt markiert</span></label></div>
                </div>
            <?php endif; ?>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn" href="index.php?route=links-admin">Abbrechen</a>
        </div>
    </form>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Vorhandene Weblinks (<?= count($links) ?>)</h2>
    <?php if ($links === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.85rem;">Noch keine Weblinks angelegt.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead><tr><th>ID</th><th>Titel &amp; URL</th><th>Kategorie</th><th>Status</th><th>Klicks</th><th>Optionen</th></tr></thead>
                <tbody>
                <?php foreach ($links as $lnk): ?>
                    <tr>
                        <td>#<?= (int)$lnk['id'] ?></td>
                        <td>
                            <strong><?= $e($lnk['title']) ?></strong>
                            <?php if (!empty($lnk['is_broken'])): ?><span class="mnc-pill mnc-pill-err">Defekt</span><?php endif; ?>
                            <div class="mnc-muted" style="font-size:11px;word-break:break-all;"><?= $e($lnk['url']) ?></div>
                        </td>
                        <td><?= $e((string)($lnk['category_title'] ?: '–')) ?></td>
                        <td><span class="mnc-pill <?= (string)$lnk['status'] === 'published' ? 'mnc-pill-ok' : 'mnc-pill-warn' ?>"><?= $e($lnk['status']) ?></span></td>
                        <td><?= (int)$lnk['clicks_count'] ?></td>
                        <td style="white-space:nowrap;">
                            <div style="display:flex;gap:0.25rem;align-items:center;flex-wrap:wrap;">
                                <a class="mnc-acp-icobtn" href="index.php?route=links-admin&amp;edit=<?= (int)$lnk['id'] ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= \MyNextCMS\Services\Icons::svg('edit', 16) ?></a>
                                <?php if (!empty($lnk['is_broken'])): ?>
                                    <form method="post" action="index.php?route=links-admin" class="mnc-nav-inline-form">
                                        <input type="hidden" name="link_action" value="clear_broken">
                                        <input type="hidden" name="id" value="<?= (int)$lnk['id'] ?>">
                                        <button type="submit" class="mnc-acp-icobtn" title="Defekt-Markierung aufheben" aria-label="OK"><?= \MyNextCMS\Services\Icons::svg('check', 16) ?></button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="index.php?route=links-admin" class="mnc-nav-inline-form" onsubmit="return confirm('Weblink wirklich löschen?');">
                                    <input type="hidden" name="link_action" value="delete_link">
                                    <input type="hidden" name="id" value="<?= (int)$lnk['id'] ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Weblink löschen" aria-label="Löschen"><?= \MyNextCMS\Services\Icons::svg('trash', 16) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
