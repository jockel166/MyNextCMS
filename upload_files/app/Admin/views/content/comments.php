<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var array<string, mixed>|null $editComment */
/** @var list<array<string, mixed>> $comments */
/** @var array<int, array{type: string, slug: string}> $contentTypes */
/** @var string $filter */
/** @var int $page */
/** @var int $total */
/** @var int $totalPages */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$editComment = $editComment ?? null;
$contentTypes = $contentTypes ?? [];
$filter = $filter ?? 'all';
$page = (int)($page ?? 1);
$total = (int)($total ?? count($comments));
$totalPages = (int)($totalPages ?? 1);

$scopeLabels = [
    'content' => 'Inhalt',
    'poll' => 'Abstimmung',
    'gallery' => 'Galerie',
];
$pageBase = 'index.php?route=comments' . ($filter !== 'all' ? '&filter=' . rawurlencode($filter) : '');
?>

<?php if ($editComment !== null): ?>
<!-- 1:1 Kommentar bearbeiten (im eigenen Fenster / Tab) -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('edit', 14) ?> Kommentar bearbeiten</h2>
    <form method="post" action="index.php?route=comments&amp;edit=<?= (int)$editComment['id'] ?>" style="margin:0;">
        <input type="hidden" name="comment_action" value="update">
        <input type="hidden" name="id" value="<?= (int)$editComment['id'] ?>">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Autor</strong></div>
                <div class="mnc-edit-ctrl">
                    <input type="text" name="author_name" value="<?= $e((string)$editComment['author_name']) ?>" maxlength="64" required style="width:260px;max-width:100%;">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kommentar</strong></div>
                <div class="mnc-edit-ctrl">
                    <textarea name="body" rows="10" maxlength="4000" required style="width:100%;"><?= $e((string)$editComment['body']) ?></textarea>
                </div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center mnc-uc-mailfoot">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a href="index.php?route=comments" class="mnc-btn mnc-btn-primary mnc-uc-cancel-btn">Abbrechen</a>
        </div>
    </form>
</section>
<?php else: ?>
<!-- 1:1 Sonstiges -> Kommentare -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('message-square', 14) ?> Kommentare<?= $total > 0 ? ' (' . $total . ')' : '' ?></h2>

    <!-- Hellgrüne Steuerleiste: Seiten links, Bereichs-Auswahl & Löschen rechts -->
    <div class="mnc-cm-bar">
        <div class="mnc-cm-pager">
            <strong>Seiten (<?= $totalPages ?>):</strong>
            <?php if ($page > 1): ?>
                <a href="<?= $e($pageBase . '&page=' . ($page - 1)) ?>">&lt; zurück</a>
            <?php endif; ?>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === $page): ?>
                    <strong class="is-cur">(<?= $p ?>)</strong>
                <?php elseif ($p <= 10 || $p === $totalPages || abs($p - $page) <= 2): ?>
                    <a href="<?= $e($pageBase . '&page=' . $p) ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="<?= $e($pageBase . '&page=' . ($page + 1)) ?>">weiter &gt;</a>
            <?php endif; ?>
        </div>

        <div class="mnc-cm-tools">
            <form method="get" action="index.php" style="margin:0;display:inline-flex;align-items:center;gap:0.35rem;">
                <input type="hidden" name="route" value="comments">
                <select name="filter" onchange="this.form.submit()" aria-label="Kommentar-Bereich filtern">
                    <option value="all"<?= $filter === 'all' ? ' selected' : '' ?>>Kommentare</option>
                    <option value="content"<?= $filter === 'content' ? ' selected' : '' ?>>Inhalte / News</option>
                    <option value="poll"<?= $filter === 'poll' ? ' selected' : '' ?>>Abstimmungen</option>
                    <option value="gallery"<?= $filter === 'gallery' ? ' selected' : '' ?>>Galerie</option>
                    <option value="pending"<?= $filter === 'pending' ? ' selected' : '' ?>>Ausstehend (Moderation)</option>
                    <option value="hidden"<?= $filter === 'hidden' ? ' selected' : '' ?>>Ausgeblendet</option>
                </select>
            </form>
            <button type="submit" form="mncCommentsBulkForm" class="mnc-btn mnc-btn-primary mnc-btn-sm" onclick="return confirm('Alle markierten Kommentare dauerhaft löschen?');">Löschen</button>
        </div>
    </div>

    <?php if ($comments === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.9rem 1rem;">Noch keine Kommentare in dieser Auswahl vorhanden.</p>
    <?php else: ?>
        <form id="mncCommentsBulkForm" method="post" action="<?= $e($pageBase) ?>" style="margin:0;">
            <input type="hidden" name="comment_action" value="bulk_delete">
            <input type="hidden" name="filter" value="<?= $e($filter) ?>">
        </form>

        <?php foreach ($comments as $cm): ?>
            <?php
                $cid = (int)$cm['id'];
                $st = (string)($cm['status'] ?? 'approved');
                $scopeName = $scopeLabels[(string)($cm['scope'] ?? 'content')] ?? ucfirst((string)($cm['scope'] ?? 'Inhalt'));
                $authorDisplay = trim((string)($cm['user_nickname'] ?? '')) !== ''
                    ? (string)$cm['user_nickname']
                    : (trim((string)($cm['user_username'] ?? '')) !== '' ? (string)$cm['user_username'] : (string)$cm['author_name']);
                $authorLink = !empty($cm['author_id']) ? ('index.php?route=user-edit&id=' . (int)$cm['author_id']) : null;
                $ipInfo = !empty($cm['ip_hash']) ? 'IP-Hash gespeichert' : 'ohne IP';
                $statusLabel = $st === 'approved' ? 'Aktiv' : ($st === 'pending' ? 'Ausstehend' : 'Ausgeblendet');
                $scopeKey = (string)($cm['scope'] ?? 'content');
                $tid = (int)($cm['target_id'] ?? 0);
                if ($scopeKey === 'poll') {
                    $commentJumpUrl = '../index.php?route=polls&id=' . $tid . '#comment-' . $cid;
                } elseif ($scopeKey === 'gallery') {
                    $commentJumpUrl = '../index.php?route=gallery&image=' . $tid . '#comment-' . $cid;
                } else {
                    $cMeta = $contentTypes[$tid] ?? null;
                    $cType = is_array($cMeta) ? (string)$cMeta['type'] : 'news';
                    $cRoute = match ($cType) {
                        'article' => 'article',
                        'download' => 'download',
                        'page' => 'page',
                        default => 'news',
                    };
                    $commentJumpUrl = '../index.php?route=' . $cRoute . '&id=' . $tid . '#comment-' . $cid;
                }
            ?>
            <article class="mnc-cm-entry">
                <div class="mnc-cm-head">
                    <div>
                        <label style="margin-right:0.35rem;cursor:pointer;">
                            <input type="checkbox" form="mncCommentsBulkForm" name="comment_ids[]" value="<?= $cid ?>" aria-label="Kommentar #<?= $cid ?> markieren">
                        </label>
                        <strong><?= $e(date('d.m.Y - H:i', max(1, (int)$cm['created_at']))) ?> Uhr</strong> | geschrieben von:
                        <?= $statusColors->renderUsername(
                            $authorDisplay,
                            (string)($cm['user_role_slug'] ?: 'guest'),
                            'body',
                            $authorLink,
                            !empty($cm['user_is_main_admin'])
                        ) ?>
                        <span class="mnc-pill" style="margin-left:0.35rem;"><?= $e($scopeName) ?> #<?= (int)$cm['target_id'] ?></span>
                        <?php if ($st !== 'approved'): ?>
                            <span class="mnc-pill mnc-pill-warn" style="margin-left:0.2rem;"><?= $e($statusLabel) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="mnc-cm-icons">
                        <span class="mnc-cm-ico-btn" title="Kommentar #<?= $cid ?> · Status: <?= $e($statusLabel) ?> · <?= $e($ipInfo) ?>">
                            <?= Icons::svg('globe', 15) ?>
                        </span>

                        <?php if ($st !== 'approved'): ?>
                            <form method="post" action="<?= $e($pageBase) ?>" style="margin:0;display:inline;">
                                <input type="hidden" name="comment_action" value="approve">
                                <input type="hidden" name="filter" value="<?= $e($filter) ?>">
                                <input type="hidden" name="id" value="<?= $cid ?>">
                                <button type="submit" class="mnc-cm-ico-btn" title="Kommentar freigeben"><?= Icons::svg('lock', 15) ?></button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="<?= $e($pageBase) ?>" style="margin:0;display:inline;">
                                <input type="hidden" name="comment_action" value="hide">
                                <input type="hidden" name="filter" value="<?= $e($filter) ?>">
                                <input type="hidden" name="id" value="<?= $cid ?>">
                                <button type="submit" class="mnc-cm-ico-btn" title="Aktiv – klicken zum Ausblenden"><?= Icons::svg('check-circle', 15) ?></button>
                            </form>
                        <?php endif; ?>

                        <a href="<?= $e($commentJumpUrl) ?>" target="_blank" rel="noopener" class="mnc-cm-ico-btn" title="Zum Kommentar im Frontend springen">
                            <?= Icons::svg('message-square', 15) ?>
                        </a>

                        <a href="index.php?route=comments&amp;edit=<?= $cid ?>" target="_blank" rel="noopener" class="mnc-cm-ico-btn" title="Kommentar im neuen Fenster bearbeiten">
                            <?= Icons::svg('edit', 15) ?>
                        </a>

                        <form method="post" action="<?= $e($pageBase) ?>" style="margin:0;display:inline;">
                            <input type="hidden" name="comment_action" value="delete">
                            <input type="hidden" name="filter" value="<?= $e($filter) ?>">
                            <input type="hidden" name="id" value="<?= $cid ?>">
                            <button type="submit" class="mnc-cm-ico-btn" title="Kommentar löschen" onclick="return confirm('Kommentar #<?= $cid ?> dauerhaft löschen?');"><?= Icons::svg('x', 15) ?></button>
                        </form>
                    </div>
                </div>

                <div class="mnc-cm-body">
                    <?= Bbcode::toHtml((string)$cm['body']) ?>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php endif; ?>
