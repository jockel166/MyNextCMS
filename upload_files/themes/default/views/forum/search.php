<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var string $mode */
/** @var int $latestLimit */
/** @var string $query */
/** @var string $author */
/** @var bool $authorExact */
/** @var int $authorId */
/** @var string $scope */
/** @var string $order */
/** @var string $display */
/** @var int $boardId */
/** @var list<int> $selectedBoardIds */
/** @var list<array<string, mixed>> $boards */
/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}> $boardTree */
/** @var int $boardsCount */
/** @var int $postsPerPage */
/** @var int $hotAw */
/** @var int $hotAr */
/** @var bool $didSearch */
/** @var list<array<string, mixed>> $results */
/** @var list<array<string, mixed>> $latestTopics */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$curMode = (string)($mode ?? '');
$isLatest = ($curMode === 'latest');
$is24h = ($curMode === '24h');
$limitCur = in_array((int)($latestLimit ?? 15), [10, 15, 25], true) ? (int)$latestLimit : 15;
$ppp = max(5, (int)($postsPerPage ?? 15));
$hotAwVal = max(1, (int)($hotAw ?? 20));
$hotArVal = max(1, (int)($hotAr ?? 100));

$is24hEmpty = $is24h && empty($latestTopics);
$heroKicker = ($isLatest || ($is24h && !$is24hEmpty)) ? 'FORUM · AKTIVITÄT' : 'FORUM · SUCHE';
$heroTitle = $isLatest
    ? 'Neueste Themen'
    : (($is24h && !$is24hEmpty) ? 'Aktive Themen der letzten 24 Stunden' : 'Forensuche');
$heroActiveTab = $isLatest ? 'latest' : 'search';

$siteName = $config->getString('site_name', 'MyNextCMS');
$author = (string)($author ?? '');
$authorExact = !empty($authorExact);
$authorId = max(0, (int)($authorId ?? 0));
$scope = (string)($scope ?? 'both');
$order = (string)($order ?? 'desc');
$display = (string)($display ?? 'topics');
$selectedBoardIds = is_array($selectedBoardIds ?? null) ? $selectedBoardIds : [];
$didSearch = !empty($didSearch);
$showSearchForm = !$isLatest && (!$is24h || $is24hEmpty);

$renderBoardOptions = static function (array $list, int $depth = 1) use (&$renderBoardOptions, $selectedBoardIds, $e): void {
    $prefix = str_repeat('-', $depth) . ' ';
    foreach ($list as $b) {
        $bid = (int)$b['id'];
        $sel = in_array($bid, $selectedBoardIds, true) ? ' selected' : '';
        echo '<option value="' . $bid . '"' . $sel . '>' . $prefix . $e((string)$b['title']) . '</option>';
        if (!empty($b['subboards']) && is_array($b['subboards'])) {
            $renderBoardOptions($b['subboards'], $depth + 1);
        }
    }
};

$renderJumpOptions = static function (array $list, int $depth = 1) use (&$renderJumpOptions, $e): void {
    $prefix = str_repeat('– ', $depth);
    foreach ($list as $jb) {
        echo '<option value="' . (int)$jb['id'] . '">' . $prefix . $e((string)$jb['title']) . '</option>';
        if (!empty($jb['subboards']) && is_array($jb['subboards'])) {
            $renderJumpOptions($jb['subboards'], $depth + 1);
        }
    }
};
?>
<div class="mnc-f3-wrap">
    <?php require __DIR__ . '/_header.php'; ?>

    <div class="mnc-f3-crumb">
        <span><a href="index.php?route=forum">Forenübersicht</a> &raquo; <strong><?= $e($heroTitle) ?></strong></span>
    </div>

    <?php if ($isLatest || ($is24h && !$is24hEmpty)): ?>
        <section class="mnc-f3-listcard">
            <div class="mnc-f3-listcard-head">
                <h2 class="mnc-f3-listcard-title">
                    <?= $isLatest ? ('Die ' . $limitCur . ' neuesten Forenthemen') : ('Aktive Themen der letzten 24 Stunden (' . count($latestTopics) . ')') ?>
                </h2>
                <div class="mnc-f3-listcard-meta">
                    <?php if ($isLatest): ?>
                        <span>Anzeigen:</span>
                        <?php foreach ([10, 15, 25] as $idxLim => $optLim): ?>
                            <?php if ($idxLim > 0): ?> &middot; <?php endif; ?>
                            <?php if ($optLim === $limitCur): ?>
                                <strong><?= $optLim ?></strong>
                            <?php else: ?>
                                <a href="index.php?route=forum-search&amp;mode=latest&amp;limit=<?= $optLim ?>"><?= $optLim ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <span class="mnc-f3-meta-sep">|</span>
                    <?php endif; ?>
                    <a href="index.php?route=forum-stats">Forum-Statistik</a>
                </div>
            </div>

            <?php if (empty($latestTopics)): ?>
                <div class="mnc-f3-listcard-empty">Aktuell wurden keine passenden Themen gefunden.</div>
            <?php else: ?>
                <table class="mnc-f3-listtable">
                    <thead>
                        <tr>
                            <th>Thema &amp; Kategorie</th>
                            <th class="is-center" style="width:76px;">Antworten</th>
                            <th class="is-center" style="width:76px;">Aufrufe</th>
                            <th class="is-right" style="width:170px;">Letzter Beitrag</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($latestTopics as $lt): ?>
                        <?php
                        $tid = (int)$lt['id'];
                        $replies = (int)($lt['replies_count'] ?? 0);
                        $views = (int)($lt['views_count'] ?? 0);
                        $lastPage = max(1, (int)ceil(($replies + 1) / $ppp));
                        $lastPostId = (int)($lt['last_post_id'] ?? 0);
                        $lastHref = 'index.php?route=forum-topic&amp;id=' . $tid
                            . ($lastPage > 1 ? '&amp;page=' . $lastPage : '')
                            . ($lastPostId > 0 ? '#post-' . $lastPostId : '');
                        $catTitle = trim((string)($lt['cat_title'] ?? ''));
                        $catId = (int)($lt['cat_id'] ?? 0);
                        $lastAt = max(1, (int)($lt['last_post_at'] ?: $lt['created_at']));
                        $lastAuthorName = (string)($lt['last_post_author_name'] ?: $lt['author_name']);
                        $lastAuthorId = (int)($lt['last_post_author_id'] ?: $lt['author_id']);
                        $lastRole = (string)($lt['last_role_slug'] ?: $lt['author_role_slug'] ?: 'user');
                        $lastMain = !empty($lt['last_post_author_id']) ? !empty($lt['last_is_main_admin']) : !empty($lt['author_is_main_admin']);
                        ?>
                        <tr>
                            <td>
                                <?php $ltIcon = \MyNextCMS\Models\Forum::sanitizePostIcon((string)($lt['icon'] ?? '')); ?>
                                <div class="mnc-f3-lt-titleline">
                                    <?php if ($ltIcon !== ''): ?>
                                        <span class="mnc-f3-lt-ico"><?= Icons::svg($ltIcon, 14) ?></span>
                                    <?php elseif (!empty($lt['is_pinned'])): ?>
                                        <span class="mnc-f3-lt-ico" title="Fixiertes Thema"><?= Icons::svg('file-text', 14) ?></span>
                                    <?php elseif (!empty($lt['is_solved'])): ?>
                                        <span class="mnc-f3-lt-ico" title="Als erledigt markiert"><?= Icons::svg('check-circle', 14) ?></span>
                                    <?php elseif (!empty($lt['is_locked'])): ?>
                                        <span class="mnc-f3-lt-ico" title="Thema geschlossen"><?= Icons::svg('forum-topic-locked', 14) ?></span>
                                    <?php endif; ?>
                                    <a class="mnc-f3-board-title" href="index.php?route=forum-topic&amp;id=<?= $tid ?>"><?= $e((string)$lt['title']) ?></a>
                                </div>
                                <div class="mnc-f3-lt-sub">
                                    <?php if ($catTitle !== ''): ?>
                                        <a href="index.php?route=forum<?= $catId > 0 ? '#cat-' . $catId : '' ?>"><?= $e($catTitle) ?></a> &raquo;
                                    <?php endif; ?>
                                    <a href="index.php?route=forum-board&amp;id=<?= (int)$lt['board_id'] ?>"><?= $e((string)$lt['board_title']) ?></a>
                                    &middot; von
                                    <?= $statusColors->renderUsername(
                                        (string)$lt['author_name'],
                                        (string)($lt['author_role_slug'] ?: 'user'),
                                        'body',
                                        (int)$lt['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$lt['author_id'] : null,
                                        !empty($lt['author_is_main_admin'])
                                    ) ?>
                                </div>
                            </td>
                            <td class="is-center mnc-f3-lt-num"><?= $replies ?></td>
                            <td class="is-center mnc-f3-lt-num"><?= $views ?></td>
                            <td class="is-right mnc-f3-last">
                                <div class="mnc-f3-lt-date"><?= $e(date('d.m.Y - H:i', $lastAt)) ?></div>
                                <div class="mnc-f3-lt-by">
                                    von <?= $statusColors->renderUsername(
                                        $lastAuthorName,
                                        $lastRole,
                                        'body',
                                        $lastAuthorId > 0 ? 'index.php?route=profile&id=' . $lastAuthorId : null,
                                        $lastMain
                                    ) ?>
                                    <a class="mnc-f3-lt-jump" href="<?= $lastHref ?>" title="Zum letzten Beitrag">&raquo;</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($showSearchForm): ?>
        <?php if ($is24hEmpty || ($didSearch && $results === [])): ?>
            <section class="mnc-f3-listcard">
                <div class="mnc-f3-listcard-head">
                    <h2 class="mnc-f3-listcard-title">Suche</h2>
                </div>
                <div class="mnc-f3-search-empty-wrap">
                    <div class="mnc-f3-search-empty-box">Ihre Suchanfrage liefert leider keine Ergebnisse.</div>
                </div>
            </section>
        <?php endif; ?>

        <section class="mnc-f3-compose">
            <div class="mnc-f3-compose-head">
                <h2 class="mnc-f3-compose-title"><?= $e($siteName) ?> Forum durchsuchen</h2>
            </div>
            <form method="get" action="index.php" style="margin:0;">
                <input type="hidden" name="route" value="forum-search">

                <!-- Zeile 1: Suchbegriff & Benutzer -->
                <div class="mnc-fs-top-grid">
                    <div class="mnc-fs-col">
                        <div class="mnc-fs-col-hd">Suchbegriff</div>
                        <input type="text" name="q" value="<?= $e($query) ?>" placeholder="">
                        <small class="mnc-muted">Begriffe durch OR (-) bzw. AND (+) verknüpfen.</small>
                    </div>
                    <div class="mnc-fs-col">
                        <div class="mnc-fs-col-hd">Benutzer</div>
                        <div class="mnc-fs-user-split">
                            <div>
                                <input type="text" name="author" value="<?= $e($author) ?>" placeholder="">
                                <div class="mnc-fs-radios">
                                    <label><input type="radio" name="author_exact" value="0" <?= !$authorExact ? 'checked' : '' ?>> irgendeine Übereinstimmung</label>
                                    <label><input type="radio" name="author_exact" value="1" <?= $authorExact ? 'checked' : '' ?>> exakter Name</label>
                                </div>
                            </div>
                            <div class="mnc-fs-uid-col">
                                <input type="number" name="author_id" value="<?= $authorId ?>" min="0" style="text-align:right;">
                                <small class="mnc-muted">oder nach Benutzer-ID</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Zeile 2: Suchoptionen -->
                <div class="mnc-fs-subhead">Suchoptionen</div>
                <div class="mnc-fs-opts-grid">
                    <div>
                        <div class="mnc-fs-opt-lbl">Inhalte durchsuchen</div>
                        <div class="mnc-fs-radios">
                            <label><input type="radio" name="scope" value="both" <?= $scope !== 'title' ? 'checked' : '' ?>> Titel und Text</label>
                            <label><input type="radio" name="scope" value="title" <?= $scope === 'title' ? 'checked' : '' ?>> nur Titel</label>
                        </div>
                    </div>
                    <div>
                        <div class="mnc-fs-opt-lbl">Ergebnisse sortieren</div>
                        <div class="mnc-fs-radios">
                            <label><input type="radio" name="order" value="desc" <?= $order !== 'asc' ? 'checked' : '' ?>> neueste zuerst</label>
                            <label><input type="radio" name="order" value="asc" <?= $order === 'asc' ? 'checked' : '' ?>> älteste zuerst</label>
                        </div>
                    </div>
                    <div>
                        <div class="mnc-fs-opt-lbl">Ergebnisse anzeigen</div>
                        <div class="mnc-fs-radios">
                            <label><input type="radio" name="display" value="topics" <?= $display !== 'posts' ? 'checked' : '' ?>> als Themen</label>
                            <label><input type="radio" name="display" value="posts" <?= $display === 'posts' ? 'checked' : '' ?>> als Beiträge</label>
                        </div>
                    </div>
                </div>

                <!-- Zeile 3: Foren-Multi-Select-Listbox -->
                <div class="mnc-fs-board-wrap">
                    <select name="boards[]" multiple size="7" class="mnc-fs-boardlist" aria-label="Foren auswählen">
                        <option value="0" <?= $selectedBoardIds === [] ? 'selected' : '' ?>>Alle Foren durchsuchen</option>
                        <?php foreach (($boardTree ?? []) as $grp): ?>
                            <option disabled class="is-cat"><?= $e((string)$grp['category']['title']) ?></option>
                            <?php $renderBoardOptions($grp['boards'], 1); ?>
                        <?php endforeach; ?>
                    </select>
                    <small class="mnc-muted">Mehrfachauswahl durch drücken der STRG/CTRL-Taste</small>
                </div>

                <div class="mnc-fs-foot">
                    <button type="submit" class="mnc-f3-submit-btn">Suche</button>
                    <a class="mnc-fs-reset-btn" href="index.php?route=forum-search">Zurücksetzen</a>
                </div>
            </form>
        </section>

        <?php if ($didSearch && $results !== []): ?>
            <section class="mnc-f3-listcard">
                <div class="mnc-f3-listcard-head">
                    <h2 class="mnc-f3-listcard-title">Suchergebnisse<?= $query !== '' ? ' für „' . $e($query) . '“' : '' ?></h2>
                    <div class="mnc-f3-listcard-meta"><strong><?= count($results) ?></strong> Treffer</div>
                </div>
                <?php if ($display === 'topics'): ?>
                    <table class="mnc-f3-listtable">
                        <thead>
                            <tr>
                                <th>Thema &amp; Kategorie</th>
                                <th class="is-center" style="width:76px;">Antworten</th>
                                <th class="is-center" style="width:76px;">Aufrufe</th>
                                <th class="is-right" style="width:170px;">Autor &amp; Datum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $r): ?>
                                <?php $catTitle = trim((string)($r['cat_title'] ?? '')); ?>
                                <tr>
                                    <td>
                                        <div class="mnc-f3-lt-titleline">
                                            <a class="mnc-f3-board-title" href="index.php?route=forum-topic&amp;id=<?= (int)$r['topic_id'] ?>#post-<?= (int)$r['post_id'] ?>"><?= $e((string)$r['topic_title']) ?></a>
                                        </div>
                                        <div class="mnc-f3-lt-sub">
                                            <?php if ($catTitle !== ''): ?>
                                                <span><?= $e($catTitle) ?></span> &raquo;
                                            <?php endif; ?>
                                            <a href="index.php?route=forum-board&amp;id=<?= (int)$r['board_id'] ?>"><?= $e((string)$r['board_title']) ?></a>
                                        </div>
                                    </td>
                                    <td class="is-center mnc-f3-lt-num"><?= (int)($r['replies_count'] ?? 0) ?></td>
                                    <td class="is-center mnc-f3-lt-num"><?= (int)($r['views_count'] ?? 0) ?></td>
                                    <td class="is-right mnc-f3-last">
                                        <div class="mnc-f3-lt-date"><?= $e(date('d.m.Y - H:i', (int)$r['created_at'])) ?></div>
                                        <div class="mnc-f3-lt-by">
                                            von <?= $statusColors->renderUsername((string)$r['author_name'], (string)($r['author_role_slug'] ?: 'user'), 'body', (int)$r['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$r['author_id'] : null, !empty($r['author_is_main_admin'])) ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="padding:10px 12px;background:var(--mnc-surface);">
                        <?php foreach ($results as $r): ?>
                            <article style="padding:0.65rem 0;border-bottom:1px solid var(--mnc-border);">
                                <div style="font-weight:700;font-size:12px;">
                                    <a href="index.php?route=forum-topic&amp;id=<?= (int)$r['topic_id'] ?>#post-<?= (int)$r['post_id'] ?>"><?= $e((string)$r['topic_title']) ?></a>
                                </div>
                                <div class="mnc-muted" style="font-size:11px;margin:2px 0 4px;">
                                    in <a href="index.php?route=forum-board&amp;id=<?= (int)$r['board_id'] ?>"><?= $e((string)$r['board_title']) ?></a> &middot; von
                                    <?= $statusColors->renderUsername((string)$r['author_name'], (string)($r['author_role_slug'] ?: 'user'), 'body', (int)$r['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$r['author_id'] : null, !empty($r['author_is_main_admin'])) ?>
                                    &middot; <?= $e(date('d.m.Y - H:i', (int)$r['created_at'])) ?>
                                </div>
                                <p style="margin:0;font-size:11.5px;"><?= $e((string)($r['snippet'] ?? '')) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!empty($boardTree)): ?>
        <form method="get" action="index.php" class="mnc-f3-jump">
            <input type="hidden" name="route" value="forum-board">
            <label for="mncSearchForumJump"><strong>Gehe zu:</strong></label>
            <select id="mncSearchForumJump" name="id" onchange="if(this.value>0)this.form.submit();">
                <option value="0"><?= $showSearchForm ? 'Suche' : 'Forenübersicht' ?></option>
                <?php foreach ($boardTree as $grp): ?>
                    <?php if (!empty($grp['boards'])): ?>
                        <optgroup label="<?= $e((string)$grp['category']['title']) ?>">
                            <?php $renderJumpOptions($grp['boards'], 1); ?>
                        </optgroup>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
        </form>
    <?php endif; ?>

    <?php require __DIR__ . '/_footer_stats.php'; ?>

    <?php if ($is24hEmpty || $didSearch): ?>
        <div class="mnc-f3-legend-grid">
            <span><?= Icons::svg('forum-topic-read', 16) ?> Keine neuen Beiträge</span>
            <span><?= Icons::svg('forum-topic-hot-read', 16) ?> mehr als <?= $hotAwVal ?> AW oder <?= $hotArVal ?>x gelesen</span>
            <span><?= Icons::svg('forum-topic-pin', 16) ?> Fixiertes Thema</span>
            <span><?= Icons::svg('forum-topic-unread', 16) ?> Neue Beiträge</span>
            <span><?= Icons::svg('forum-topic-hot-unread', 16) ?> mehr als <?= $hotAwVal ?> AW oder <?= $hotArVal ?>x neu</span>
            <span><?= Icons::svg('forum-topic-locked', 16) ?> Thema geschlossen</span>
        </div>
    <?php endif; ?>
</div>
