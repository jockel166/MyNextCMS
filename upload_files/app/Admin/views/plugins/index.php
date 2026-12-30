<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $tab */
/** @var string $noteSlug */
/** @var array<string, mixed>|null $noteManifest */
/** @var array<string, string> $noteData */
/** @var list<array<string, mixed>> $rows */
/** @var int $totalRows */
/** @var int $page */
/** @var int $totalPages */
/** @var int $perPage */
/** @var int $offset */
/** @var string $sort */
/** @var string $dir */
/** @var bool $canUploadZip */
/** @var callable $e */

$sortLink = static function (string $col, string $label) use ($sort, $dir, $perPage, $e): string {
    $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $sort === $col ? ($dir === 'asc' ? ' &#9650;' : ' &#9660;') : ' &#9650;&#9660;';
    return '<a href="index.php?route=plugins&amp;sort=' . $e($col) . '&amp;dir=' . $e($nextDir) . '&amp;per_page=' . $perPage . '" style="color:inherit;text-decoration:none;white-space:nowrap;">' . $e($label) . '<span style="font-size:10px;opacity:0.75;">' . $arrow . '</span></a>';
};
$topLinkStyle = 'color:var(--mnc-acp-top-sub, #dcfce7);text-decoration:none;font-size:12px;font-weight:600;';
$topActiveStyle = 'color:#fff;text-decoration:underline;font-size:12px;font-weight:700;';
?>
<section class="mnc-card" style="padding:0;overflow:hidden;margin-bottom:0.75rem;">
    <h2 style="margin:0;border-radius:2px;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('puzzle', 14) ?> AddOn Manager</span>
        <span style="display:flex;align-items:center;gap:0.55rem;flex-wrap:wrap;">
            <a href="index.php?route=plugins" style="<?= $tab === 'list' ? $topActiveStyle : $topLinkStyle ?>">AddOn Listenübersicht</a>
            <?php if ($canUploadZip): ?>
                <span style="opacity:0.55;">|</span>
                <a href="index.php?route=plugins&amp;tab=add" style="<?= $tab === 'add' ? $topActiveStyle : $topLinkStyle ?>">AddOn hinzufügen (ZIP-Upload)</a>
            <?php endif; ?>
        </span>
    </h2>
</section>

<?php if ($tab === 'add' && $canUploadZip): ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('upload', 14) ?> AddOn hinzufügen – Plugin-Paket (.zip) hochladen</h2>
    <form method="post" action="index.php?route=plugins" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="plugin_action" value="upload_zip">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Addon-ZIP-Datei (.zip) *</strong><span><code>MyNextCMS-Addon-*.zip</code> (max. 5 MB) wird mit Zip-Slip- &amp; Manifest-Prüfung sicher nach <code>plugins/&lt;slug&gt;/</code> entpackt.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="file" name="plugin_zip" accept=".zip,application/zip" required></div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('upload', 14) ?> Plugin-ZIP hochladen</button>
            <a href="index.php?route=plugins" class="mnc-btn">Zurück zur Übersicht</a>
        </div>
    </form>
</section>

<?php elseif ($tab === 'note' && is_array($noteManifest)): ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('file-text', 14) ?> Notiz &amp; Zusatzinfos: <?= $e((string)$noteManifest['name']) ?></h2>
    <form method="post" action="index.php?route=plugins" style="margin:0;">
        <input type="hidden" name="plugin_action" value="save_note">
        <input type="hidden" name="slug" value="<?= $e($noteSlug) ?>">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Interne Admin-Notiz</strong><span>Eigener Hinweis (z. B. Installations- oder Konfigurationsnotiz, max. 1000 Zeichen).</span></div>
                <div class="mnc-edit-ctrl"><textarea name="note" rows="4" maxlength="1000"><?= $e((string)($noteData['note'] ?? '')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Support-Link (optional)</strong><span>Optionaler Link zu Dokumentation oder Support-Seite (<code>https://...</code>).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="url" name="support_url" maxlength="255" value="<?= $e((string)($noteData['support_url'] ?? '')) ?>" placeholder="https://..."></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Download-Link (optional)</strong><span>Optionaler Link zur Paket-Quelle (<code>https://...</code>).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="url" name="download_url" maxlength="255" value="<?= $e((string)($noteData['download_url'] ?? '')) ?>" placeholder="https://..."></div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a href="index.php?route=plugins" class="mnc-btn">Abbrechen</a>
        </div>
    </form>
</section>

<?php else: ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span>AddOn Manager - Übersicht (<?= (int)$totalRows ?>)</span>
        <span style="font-size:12px;font-weight:600;">
            Einträge (
            <a href="index.php?route=plugins&amp;sort=<?= $e($sort) ?>&amp;dir=<?= $e($dir) ?>&amp;per_page=25" style="color:<?= $perPage === 25 ? '#fff' : 'var(--mnc-acp-top-sub, #ccebd3)' ?>;text-decoration:<?= $perPage === 25 ? 'underline' : 'none' ?>;">25</a>
            |
            <a href="index.php?route=plugins&amp;sort=<?= $e($sort) ?>&amp;dir=<?= $e($dir) ?>&amp;per_page=50" style="color:<?= $perPage === 50 ? '#fff' : 'var(--mnc-acp-top-sub, #ccebd3)' ?>;text-decoration:<?= $perPage === 50 ? 'underline' : 'none' ?>;">50</a>
            )
        </span>
    </h2>

    <?php if ($rows === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">
            Aktuell sind noch keine Plugins im Verzeichnis <code>plugins/</code> vorhanden.
        </p>
    <?php else: ?>
        <form id="mncBulkPluginsForm" method="post" action="index.php?route=plugins" style="margin:0;">
            <input type="hidden" name="plugin_action" value="bulk_deactivate">
        </form>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th style="width:34px;">#</th>
                        <th style="width:94px;"><?= $sortLink('installed', 'Installiert') ?></th>
                        <th style="width:62px;">Version</th>
                        <th style="width:112px;"><?= $sortLink('category', 'Art') ?></th>
                        <th><?= $sortLink('name', 'AddOn Name') ?></th>
                        <th style="width:105px;"><?= $sortLink('author', 'Herausgeber') ?></th>
                        <th style="width:52px;text-align:center;">Notiz</th>
                        <th style="width:106px;"><?= $sortLink('status', 'Status') ?></th>
                        <th style="width:245px;">Optionen</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $idx => $r):
                    $slug = (string)$r['slug'];
                    $isActive = !empty($r['is_active']);
                    $isInst = !empty($r['is_installed']);
                    $instAt = (int)$r['installed_at'];
                    $nd = is_array($r['note_data'] ?? null) ? $r['note_data'] : [];
                    $hasNote = trim((string)($nd['note'] ?? '')) !== '' || trim((string)($nd['support_url'] ?? '')) !== '' || trim((string)($nd['download_url'] ?? '')) !== '';
                ?>
                    <tr>
                        <td><?= (int)($offset + $idx + 1) ?></td>
                        <td style="white-space:nowrap;font-size:12px;"><?= $instAt > 0 ? $e(date('d.m.Y', $instAt)) : '&ndash;' ?></td>
                        <td><?= $e((string)$r['version']) ?></td>
                        <td><span class="mnc-pill"><?= $e((string)$r['category']) ?></span></td>
                        <td>
                            <strong><?= $e((string)$r['name']) ?></strong> <code>(<?= $e($slug) ?>)</code>
                            <?php if ((string)$r['description'] !== ''): ?>
                                <div class="mnc-muted" style="font-size:11.5px;"><?= $e((string)$r['description']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($nd['support_url']) || !empty($nd['download_url'])): ?>
                                <div style="font-size:11px;margin-top:2px;display:flex;gap:0.5rem;">
                                    <?php if (!empty($nd['support_url'])): ?><a href="<?= $e((string)$nd['support_url']) ?>" target="_blank" rel="noopener noreferrer">Support &nearr;</a><?php endif; ?>
                                    <?php if (!empty($nd['download_url'])): ?><a href="<?= $e((string)$nd['download_url']) ?>" target="_blank" rel="noopener noreferrer">Download &nearr;</a><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:12px;"><?= $e((string)$r['author']) ?></td>
                        <td style="text-align:center;">
                            <a class="mnc-btn mnc-btn-sm" href="index.php?route=plugins&amp;tab=note&amp;slug=<?= $e($slug) ?>" title="<?= $hasNote ? $e((string)($nd['note'] ?: 'Notiz/Links hinterlegt')) : 'Notiz / Support-Link hinzufügen' ?>" style="<?= $hasNote ? 'border-color:var(--mnc-acp-accent, #1e6b2d);background:var(--mnc-acp-accent-soft, #eefaf0);' : '' ?>">
                                <?= Icons::svg('file-text', 12) ?>
                            </a>
                        </td>
                        <td>
                            <?php if ($isActive): ?>
                                <span class="mnc-pill mnc-pill-ok">Aktiv</span>
                            <?php elseif ($isInst): ?>
                                <span class="mnc-pill mnc-pill-warn">Deaktiviert</span>
                            <?php else: ?>
                                <span class="mnc-pill">Verfügbar</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:0.25rem;flex-wrap:wrap;align-items:center;">
                                <?php if (!$isActive): ?>
                                    <form method="post" action="index.php?route=plugins" class="mnc-nav-inline-form">
                                        <input type="hidden" name="plugin_action" value="activate">
                                        <input type="hidden" name="slug" value="<?= $e($slug) ?>">
                                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">
                                            <?= !$isInst ? 'Installieren &amp; Aktivieren' : 'Aktivieren' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="index.php?route=plugins" class="mnc-nav-inline-form">
                                        <input type="hidden" name="plugin_action" value="deactivate">
                                        <input type="hidden" name="slug" value="<?= $e($slug) ?>">
                                        <button type="submit" class="mnc-btn mnc-btn-sm">Deaktivieren</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($isInst): ?>
                                    <form method="post" action="index.php?route=plugins" class="mnc-nav-inline-form">
                                        <input type="hidden" name="plugin_action" value="uninstall">
                                        <input type="hidden" name="slug" value="<?= $e($slug) ?>">
                                        <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Deinstallieren</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($isActive): ?>
                                    <input type="checkbox" form="mncBulkPluginsForm" name="selected_slugs[]" value="<?= $e($slug) ?>" title="Für Massen-Deaktivierung markieren" style="margin-left:2px;">
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;padding:0.55rem 0.85rem;background:var(--mnc-acp-surface-soft, #f5f9f6);border-top:1px solid var(--mnc-acp-border, #d7e3da);font-size:12px;">
            <div>
                <strong>Seiten (<?= (int)$totalPages ?>):</strong>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <strong>(<?= $p ?>)</strong>
                    <?php else: ?>
                        <a href="index.php?route=plugins&amp;sort=<?= $e($sort) ?>&amp;dir=<?= $e($dir) ?>&amp;per_page=<?= $perPage ?>&amp;page=<?= $p ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
            <button type="submit" form="mncBulkPluginsForm" class="mnc-btn mnc-btn-primary mnc-btn-sm">Markierte deaktivieren</button>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
