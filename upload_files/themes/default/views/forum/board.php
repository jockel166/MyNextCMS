<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var array<string, mixed> $board */
/** @var string $parentCategoryTitle */
/** @var list<array<string, mixed>> $topics */
/** @var int $totalTopics */
/** @var array<int, array{is_closed: bool}> $pollMap */
/** @var array<int, int> $attCountMap */
/** @var int $postsPerPage */
/** @var int $hotReplies */
/** @var int $hotViews */
/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}> $jumpTree */
/** @var bool $canPost */
/** @var string $paginationHtml */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$boardId = (int)$board['id'];
$topicsTotal = (int)($totalTopics ?? count($topics));
$ppp = max(5, (int)($postsPerPage ?? 15));
$hotAw = max(1, (int)($hotReplies ?? 20));
$hotAr = max(1, (int)($hotViews ?? 100));
$polls = is_array($pollMap ?? null) ? $pollMap : [];
$atts = is_array($attCountMap ?? null) ? $attCountMap : [];

$heroKicker = 'Forum · Kategorie';
$heroTitle = (string)$board['title'];
$heroImage = '';
$heroActiveTab = 'index';
?>
<div class="mnc-f3-wrap">
    <?php require __DIR__ . '/_header.php'; ?>

    <!-- Breadcrumb + direkter "+ Neues Thema"-Button rechts -->
    <div class="mnc-f3-crumb">
        <span>
            <a href="index.php?route=forum">Forenübersicht</a>
            <?php if (!empty($ancestors) && is_array($ancestors)): ?>
                <?php foreach ($ancestors as $anc): ?>
                    <?php if (!empty($anc['is_category'])): ?>
                        &raquo; <?= $e((string)$anc['title']) ?>
                    <?php else: ?>
                        &raquo; <a href="index.php?route=forum-board&amp;id=<?= (int)$anc['id'] ?>"><?= $e((string)$anc['title']) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php elseif (!empty($parentCategoryTitle)): ?>
                &raquo; <?= $e((string)$parentCategoryTitle) ?>
            <?php endif; ?>
            &raquo; <?= $e((string)$board['title']) ?>
        </span>
        <?php if ($canPost): ?>
            <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=forum-new-topic&amp;board=<?= $boardId ?>" style="border-radius:999px;padding:3px 12px;">
                + Neues Thema
            </a>
        <?php endif; ?>
    </div>

    <!-- Ankündigungen, Hinweise, Informationen & Regeln -->
    <section class="mnc-f3-notice">
        <div class="mnc-f3-notice-head">Ankündigungen, Hinweise, Informationen &amp; Regeln</div>
        <div class="mnc-f3-notice-list">
        <?php
        $hasRulesNotice = false;
        foreach (($notices ?? []) as $nt):
            $ntTitle = trim((string)($nt['title'] ?? ''));
            $ntUrl = trim((string)($nt['target_url'] ?? ''));
            $ntBody = trim((string)($nt['body'] ?? ''));
            if ($ntUrl === '' && preg_match('/^(?:index\.php\?|https?:\/\/)\S+$/i', $ntBody) === 1) {
                $ntUrl = $ntBody;
                $ntBody = '';
            }
            if (mb_strtolower($ntTitle) === 'forenregeln') {
                $hasRulesNotice = true;
            }
        ?>
            <div class="mnc-f3-notice-row">
                <?= Icons::svg('info', 16) ?>
                <div>
                    <?php if ($ntUrl !== ''): ?>
                        <a href="<?= $e($ntUrl) ?>"><?= $e($ntTitle) ?></a>
                    <?php else: ?>
                        <strong><?= $e($ntTitle) ?></strong>
                        <?php if ($ntBody !== ''): ?>
                            <div style="margin-top:2px;"><?= Bbcode::toHtml($ntBody) ?></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$hasRulesNotice): ?>
            <div class="mnc-f3-notice-row">
                <?= Icons::svg('info', 16) ?>
                <div><a href="index.php?route=rules">Forenregeln</a></div>
            </div>
        <?php endif; ?>
        </div>
    </section>

    <?php if (!empty($subBoards) && is_array($subBoards)): ?>
    <!-- Unterforen dieses Bereichs -->
    <section class="mnc-f3-cat">
        <div class="mnc-f3-cat-head">
            <div class="mnc-f3-cat-left">
                <h2 class="mnc-f3-cat-title">Unterforen &middot; <?= $e((string)$board['title']) ?></h2>
            </div>
            <div class="mnc-f3-cat-stats"><?= count($subBoards) ?> <?= count($subBoards) === 1 ? 'Unterforum' : 'Unterforen' ?></div>
        </div>
        <div class="mnc-f3-cat-body">
            <table class="mnc-f3-table">
                <thead>
                    <tr>
                        <th>Unterforen</th>
                        <th style="width:235px;">Letzter Beitrag</th>
                        <th class="is-right" style="width:92px;">Aktivität</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($subBoards as $sb): ?>
                    <?php
                    $sbImg = trim((string)($sb['teaser_image'] ?? ''));
                    $sbLocked = !empty($sb['is_locked']);
                    $sbUnread = !empty($sb['has_unread']) && !$sbLocked;
                    $sbIco = $sbLocked
                        ? Icons::svg('forum-folder-locked', 20, 'mnc-ico', 'Forum geschlossen')
                        : ($sbUnread
                            ? Icons::svg('forum-folder-unread', 20, 'mnc-ico', 'Neue Beiträge')
                            : Icons::svg('forum-folder-read', 20, 'mnc-ico', 'Keine neuen Beiträge'));
                    $sbMods = is_array($sb['moderators'] ?? null) ? $sb['moderators'] : [];
                    ?>
                    <tr>
                        <td>
                            <div class="mnc-f3-board-cell">
                                <span class="mnc-f3-ico-wrap"><?= $sbIco ?></span>
                                <?php if ($sbImg !== ''): ?>
                                    <a href="index.php?route=forum-board&amp;id=<?= (int)$sb['id'] ?>" style="flex-shrink:0;">
                                        <img src="<?= $e($sbImg) ?>" alt="<?= $e((string)$sb['title']) ?>" class="mnc-f3-board-img">
                                    </a>
                                <?php endif; ?>
                                <div>
                                    <a class="mnc-f3-board-title" href="index.php?route=forum-board&amp;id=<?= (int)$sb['id'] ?>"><?= $e((string)$sb['title']) ?></a>
                                    <?php if ($sbUnread): ?><span class="mnc-f3-tag is-new">NEU</span><?php endif; ?>
                                    <?php if (!empty($sb['description'])): ?>
                                        <div class="mnc-f3-board-desc"><?= $e((string)$sb['description']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($sbMods !== []): ?>
                                        <div class="mnc-f3-board-mods">
                                            Moderatoren:
                                            <?php
                                            $ml = [];
                                            foreach ($sbMods as $md) {
                                                $ml[] = $statusColors->renderUsername((string)$md['username'], (string)($md['role_slug'] ?: 'mod'), 'body', 'index.php?route=profile&id=' . (int)$md['id'], !empty($md['is_main_admin']));
                                            }
                                            echo implode(', ', $ml);
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="mnc-f3-last">
                            <?php if (is_array($sb['last_post'] ?? null)): ?>
                                <?php
                                $lp = $sb['last_post'];
                                $lpTitle = (string)$lp['topic_title'];
                                $lpShort = mb_strlen($lpTitle) > 27 ? (rtrim(mb_substr($lpTitle, 0, 26)) . '…') : $lpTitle;
                                ?>
                                <div>
                                    <a class="mnc-f3-last-title" href="index.php?route=forum-topic&amp;id=<?= (int)$lp['topic_id'] ?>#post-<?= (int)$lp['id'] ?>" title="<?= $e($lpTitle) ?>">
                                        <?= Icons::svg('arrow-right', 12) ?>
                                        <span><?= $e($lpShort) ?></span>
                                    </a>
                                </div>
                                <div class="mnc-muted">
                                    von <?= $statusColors->renderUsername((string)$lp['author_name'], (string)($lp['author_role_slug'] ?: 'user'), 'body', (int)$lp['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$lp['author_id'] : null, !empty($lp['author_is_main_admin'])) ?>
                                    <?= $e(date('d.m.Y - H:i', (int)$lp['created_at'])) ?>
                                </div>
                            <?php else: ?>
                                <span class="mnc-muted">Noch keine Beiträge</span>
                            <?php endif; ?>
                        </td>
                        <td class="is-right mnc-f3-act">
                            <strong><?= (int)$sb['topics_count'] ?></strong> Themen<br>
                            <strong><?= (int)$sb['posts_count'] ?></strong> Beiträge
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($paginationHtml !== ''): ?>
        <div class="mnc-f3-pager-bar"><?= $paginationHtml ?></div>
    <?php endif; ?>

    <?php if ($topics !== [] || empty($subBoards)): ?>
    <!-- Themen-Tabelle 1:1 (Thema | AW / AR | Letzter Beitrag) -->
    <section class="mnc-f3-cat">
        <?php if ($topics === []): ?>
            <div class="mnc-f3-cat-head">
                <h2 class="mnc-f3-cat-title"><?= $e((string)$board['title']) ?></h2>
                <div class="mnc-f3-cat-stats">0 Themen</div>
            </div>
            <p class="mnc-muted" style="margin:0;padding:12px;">In diesem Forum gibt es noch keine Themen.</p>
        <?php else: ?>
            <table class="mnc-f3-table mnc-f3-topics-table">
                <thead>
                    <tr>
                        <th style="width:48px;padding:4px;"></th>
                        <th>Thema</th>
                        <th style="width:98px;text-align:center;">AW / AR</th>
                        <th style="width:205px;text-align:center;">Letzter Beitrag</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($topics as $t): ?>
                    <?php
                    $tid = (int)$t['id'];
                    $lastRead = (int)(($readMap ?? [])[$tid] ?? 0);
                    $isUnread = !empty($currentUser) && (int)($t['last_post_at'] ?: $t['created_at']) > $lastRead;
                    $isPin = !empty($t['is_pinned']);
                    $isLock = !empty($t['is_locked']);
                    $isSolved = !empty($t['is_solved']);
                    $replies = (int)$t['replies_count'];
                    $views = (int)$t['views_count'];
                    $isHot = ($replies >= $hotAw || $views >= $hotAr);
                    $pollInfo = $polls[$tid] ?? null;
                    $attCnt = (int)($atts[$tid] ?? 0);
                    $topicPages = (int)ceil(($replies + 1) / $ppp);

                    if ($isPin) {
                        $tIco = Icons::svg('forum-topic-pin', 16, 'mnc-ico', 'Fixiertes Thema');
                    } elseif ($isLock) {
                        $tIco = Icons::svg('forum-topic-locked', 16, 'mnc-ico', 'Thema geschlossen');
                    } elseif ($isHot) {
                        $tIco = $isUnread
                            ? Icons::svg('forum-topic-hot-unread', 16, 'mnc-ico', 'Hot-Thema (neu)')
                            : Icons::svg('forum-topic-hot-read', 16, 'mnc-ico', 'Hot-Thema');
                    } elseif ($isUnread) {
                        $tIco = Icons::svg('forum-topic-unread', 16, 'mnc-ico', 'Neue Beiträge');
                    } else {
                        $tIco = Icons::svg('forum-topic-read', 16, 'mnc-ico', 'Keine neuen Beiträge');
                    }
                    ?>
                    <tr>
                        <td class="mnc-f3-topic-ico-col"><?= $tIco ?></td>
                        <td>
                            <div style="min-width:0;">
                                <div>
                                    <?php $tPostIcon = \MyNextCMS\Models\Forum::sanitizePostIcon((string)($t['icon'] ?? '')); ?>
                                    <?php if ($tPostIcon !== ''): ?>
                                        <span class="mnc-f3-lt-ico" style="vertical-align:middle;margin-right:3px;"><?= Icons::svg($tPostIcon, 14) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($t['prefix_label'])): ?>
                                        <span class="mnc-forum-prefix" style="background:#<?= $e($t['prefix_color'] ?: '147a42') ?>"><?= $e((string)$t['prefix_label']) ?></span>
                                    <?php endif; ?>
                                    <a class="mnc-f3-board-title" href="index.php?route=forum-topic&amp;id=<?= $tid ?>"><?= $e((string)$t['title']) ?></a>
                                    <?php if (!empty($userPostedMap[$tid])): ?>
                                        <?php
                                        $lastPostHref = 'index.php?route=forum-topic&amp;id=' . $tid
                                            . ($topicPages > 1 ? '&amp;page=' . $topicPages : '')
                                            . (!empty($t['last_post_id']) ? '#post-' . (int)$t['last_post_id'] : '');
                                        ?>
                                        <a class="mnc-f3-lastpost-ico" href="<?= $lastPostHref ?>" title="Sie haben in diesem Thema geantwortet – zum letzten Beitrag"><?= Icons::svg('topic-lastpost', 12) ?></a>
                                    <?php endif; ?>
                                    <?php if ($isUnread): ?><span class="mnc-f3-tag is-new" style="margin-left:4px;">NEU</span><?php endif; ?>
                                    <?php if ($isSolved): ?><span class="mnc-f3-tag" style="margin-left:4px;">&check; Erledigt</span><?php endif; ?>
                                    <?php if ($attCnt > 0): ?>
                                        <span class="mnc-f3-chip mnc-f3-chip-att" title="<?= $attCnt ?> Dateianhänge"><?= Icons::svg('paperclip', 11) ?> <?= $attCnt ?></span>
                                    <?php endif; ?>
                                    <?php if ($pollInfo !== null): ?>
                                        <span class="mnc-f3-chip mnc-f3-chip-poll<?= !empty($pollInfo['is_closed']) ? ' is-closed' : '' ?>">
                                            <?= Icons::svg('bar-chart', 11) ?> <?= !empty($pollInfo['is_closed']) ? 'Umfrage (zu)' : 'Umfrage' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="mnc-f3-topic-meta">
                                    <div class="mnc-f3-board-desc">
                                        Ersteller: <?= $statusColors->renderUsername(
                                            (string)$t['author_name'],
                                            (string)($t['author_role_slug'] ?: 'user'),
                                            'body',
                                            (int)$t['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$t['author_id'] : null,
                                            !empty($t['author_is_main_admin'])
                                        ) ?>
                                    </div>
                                    <?php if ($topicPages > 1): ?>
                                        <div class="mnc-f3-topic-pages">
                                            <strong>Seiten</strong> (<?= $topicPages ?>):
                                            <?php for ($tp = 1; $tp <= min(10, $topicPages); $tp++): ?>
                                                <a href="index.php?route=forum-topic&amp;id=<?= $tid ?>&amp;page=<?= $tp ?>"<?= $tp === 1 ? ' style="color:var(--mnc-text);font-weight:700;"' : '' ?>><?= $tp === 1 ? '(1)' : $tp ?></a>
                                            <?php endfor; ?>
                                            <a href="index.php?route=forum-topic&amp;id=<?= $tid ?>&amp;page=<?= $topicPages ?>">&raquo;</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td style="text-align:center;white-space:nowrap;font-weight:400;color:var(--mnc-text);">
                            <?= $replies ?> / <?= $views ?>
                        </td>
                        <td class="mnc-f3-last" style="text-align:center;">
                            <div><?= $e(date('d.m.Y - H:i', max(1, (int)$t['last_post_at']))) ?></div>
                            <div class="mnc-muted">
                                von <?= $statusColors->renderUsername(
                                    (string)$t['last_post_author_name'],
                                    (string)($t['last_role_slug'] ?: 'user'),
                                    'body',
                                    (int)$t['last_post_author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$t['last_post_author_id'] : null,
                                    !empty($t['last_is_main_admin'])
                                ) ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($paginationHtml !== ''): ?>
        <div><?= $paginationHtml ?></div>
    <?php endif; ?>

    <!-- Aktionsleiste unten: links "+ Neues Thema", rechts "Gehe zu: [...] Los" -->
    <div class="mnc-f3-board-bar">
        <div>
            <?php if ($canPost): ?>
                <a class="mnc-btn mnc-btn-primary mnc-btn-sm mnc-f3-newtopic-pill" href="index.php?route=forum-new-topic&amp;board=<?= $boardId ?>">
                    + Neues Thema
                </a>
            <?php endif; ?>
        </div>
        <?php if (!empty($jumpTree)): ?>
            <?php
            $renderBoardJump = static function (array $list, int $depth = 1) use (&$renderBoardJump, $boardId, $e): void {
                $prefix = str_repeat('– ', $depth);
                foreach ($list as $jb) {
                    $sel = ((int)$jb['id'] === $boardId) ? ' selected' : '';
                    echo '<option value="' . (int)$jb['id'] . '"' . $sel . '>' . $prefix . $e((string)$jb['title']) . '</option>';
                    if (!empty($jb['subboards']) && is_array($jb['subboards'])) {
                        $renderBoardJump($jb['subboards'], $depth + 1);
                    }
                }
            };
            ?>
            <form method="get" action="index.php" style="display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0;">
                <input type="hidden" name="route" value="forum-board">
                <label for="mncBoardJump"><strong>Gehe zu:</strong></label>
                <select id="mncBoardJump" name="id" onchange="if(this.value>0)this.form.submit();">
                    <?php foreach ($jumpTree as $grp): ?>
                        <?php if ($grp['boards'] !== []): ?>
                            <optgroup label="<?= $e((string)$grp['category']['title']) ?>">
                                <?php $renderBoardJump($grp['boards'], 1); ?>
                            </optgroup>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Identische Statistik-, Online-, Geburtstags- & Rollen-Legenden-Box -->
    <?php require __DIR__ . '/_footer_stats.php'; ?>

    <!-- 6-Punkte Themen-Legende exakt wie im Screenshot -->
    <div class="mnc-f3-legend-grid">
        <span><?= Icons::svg('forum-topic-read', 16) ?> Keine neuen Beiträge</span>
        <span><?= Icons::svg('forum-topic-hot-read', 16) ?> mehr als <?= $hotAw ?> AW oder <?= $hotAr ?>x gelesen</span>
        <span><?= Icons::svg('forum-topic-pin', 16) ?> Fixiertes Thema</span>
        <span><?= Icons::svg('forum-topic-unread', 16) ?> Neue Beiträge</span>
        <span><?= Icons::svg('forum-topic-hot-unread', 16) ?> mehr als <?= $hotAw ?> AW oder <?= $hotAr ?>x neu</span>
        <span><?= Icons::svg('forum-topic-locked', 16) ?> Thema geschlossen</span>
    </div>
</div>
