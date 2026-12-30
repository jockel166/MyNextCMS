<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $tab */
/** @var array<string, string> $tabLabels */
/** @var string $tabTitle */
/** @var list<array<string, mixed>> $topics */
/** @var int $totalTopics */
/** @var string $paginationHtml */
/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}> $boardTree */
/** @var int $boardsCount */
/** @var int $postsPerPage */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$heroKicker = 'FORUM · STATISTIK';
$heroTitle = 'Forum-Statistik';
$heroActiveTab = 'stats';
$ppp = max(5, (int)($postsPerPage ?? 15));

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
        <span><a href="index.php?route=forum">Forenübersicht</a> &raquo; <strong>Forum-Statistik</strong></span>
    </div>

    <nav class="mnc-f3-stat-tabs" aria-label="Statistik-Filter">
        <?php foreach ($tabLabels as $tKey => $tLabel): ?>
            <a class="mnc-f3-stat-tab<?= $tab === $tKey ? ' is-active' : '' ?>" href="index.php?route=forum-stats&amp;tab=<?= rawurlencode($tKey) ?>"><?= $e($tLabel) ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="mnc-f3-listcard">
        <div class="mnc-f3-listcard-head">
            <h2 class="mnc-f3-listcard-title">Forum-Statistik: <?= $e($tabTitle) ?> (<?= (int)$totalTopics ?>)</h2>
            <?php if ($paginationHtml !== ''): ?>
                <div class="mnc-f3-listcard-pager"><?= $paginationHtml ?></div>
            <?php endif; ?>
        </div>

        <?php if ($topics === []): ?>
            <div class="mnc-f3-listcard-empty">In dieser Kategorie sind aktuell keine Themen vorhanden.</div>
        <?php else: ?>
            <table class="mnc-f3-listtable">
                <thead>
                    <tr>
                        <th>Thema &amp; Forum</th>
                        <th class="is-center" style="width:76px;">Antworten</th>
                        <th class="is-center" style="width:76px;">Aufrufe</th>
                        <th class="is-right" style="width:170px;">Letzter Beitrag</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($topics as $t): ?>
                    <?php
                    $tid = (int)$t['id'];
                    $replies = (int)($t['replies_count'] ?? 0);
                    $views = (int)($t['views_count'] ?? 0);
                    $lastAt = max(1, (int)($t['last_post_at'] ?: $t['created_at']));
                    $lastAuthorName = (string)($t['last_post_author_name'] ?: $t['author_name']);
                    $lastAuthorId = (int)($t['last_post_author_id'] ?: $t['author_id']);
                    $lastRole = (string)($t['last_role_slug'] ?: $t['author_role_slug'] ?: 'user');
                    $lastMain = !empty($t['last_post_author_id']) ? !empty($t['last_is_main_admin']) : !empty($t['author_is_main_admin']);
                    ?>
                    <tr>
                        <td>
                            <?php $tIcon = \MyNextCMS\Models\Forum::sanitizePostIcon((string)($t['icon'] ?? '')); ?>
                            <div class="mnc-f3-lt-titleline">
                                <?php if ($tIcon !== ''): ?>
                                    <span class="mnc-f3-lt-ico"><?= Icons::svg($tIcon, 14) ?></span>
                                <?php elseif (!empty($t['is_solved'])): ?>
                                    <span class="mnc-f3-lt-ico" title="Als erledigt markiert"><?= Icons::svg('check-circle', 14) ?></span>
                                <?php elseif (!empty($t['is_locked'])): ?>
                                    <span class="mnc-f3-lt-ico" title="Thema geschlossen"><?= Icons::svg('forum-topic-locked', 14) ?></span>
                                <?php elseif (!empty($t['is_pinned'])): ?>
                                    <span class="mnc-f3-lt-ico" title="Fixiertes Thema"><?= Icons::svg('file-text', 14) ?></span>
                                <?php endif; ?>
                                <a class="mnc-f3-board-title" href="index.php?route=forum-topic&amp;id=<?= $tid ?>"><?= $e((string)$t['title']) ?></a>
                            </div>
                            <div class="mnc-f3-lt-sub">
                                <a href="index.php?route=forum-board&amp;id=<?= (int)$t['board_id'] ?>"><?= $e((string)$t['board_title']) ?></a>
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
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <?php if (!empty($boardTree)): ?>
        <form method="get" action="index.php" class="mnc-f3-jump">
            <input type="hidden" name="route" value="forum-board">
            <label for="mncStatsForumJump"><strong>Gehe zu:</strong></label>
            <select id="mncStatsForumJump" name="id" onchange="if(this.value>0)this.form.submit();">
                <option value="0">Forenübersicht</option>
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
</div>
