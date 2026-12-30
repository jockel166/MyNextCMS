<?php
declare(strict_types=1);

use MyNextCMS\Models\Forum;
use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $favorites */
/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}> $boardTree */
/** @var int $boardsCount */
/** @var int $postsPerPage */
/** @var int $hotAw */
/** @var int $hotAr */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$heroKicker = 'FORUM · PERSÖNLICH';
$heroTitle = 'favorisierte Themen';
$heroActiveTab = '';
$ppp = max(5, (int)($postsPerPage ?? 15));
$hotAwVal = max(1, (int)($hotAw ?? 20));
$hotArVal = max(1, (int)($hotAr ?? 100));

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
        <span><a href="index.php?route=forum">Forenübersicht</a> &raquo; <strong>favorisierte Themen</strong></span>
    </div>

    <section class="mnc-f3-listcard mnc-f3-fav-card">
        <?php if ($favorites === []): ?>
            <div class="mnc-f3-listcard-empty">
                Sie haben derzeit keine Forenthemen als Favorit gespeichert.
                In jedem Thema können Sie oben über <strong>Favorit</strong> ein Thema hinzufügen.
            </div>
        <?php else: ?>
            <table class="mnc-f3-fav-table">
                <thead>
                    <tr>
                        <th style="width:36px;"></th>
                        <th>Thema</th>
                        <th class="is-center" style="width:74px;">Antworten</th>
                        <th class="is-center" style="width:74px;">Aufrufe</th>
                        <th class="is-center" style="width:120px;">Autor</th>
                        <th class="is-center" style="width:142px;">Letzter Beitrag</th>
                        <th class="is-center" style="width:66px;">Option</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($favorites as $f): ?>
                    <?php
                    $tid = (int)$f['topic_id'];
                    $replies = (int)($f['replies_count'] ?? 0);
                    $views = (int)($f['views_count'] ?? 0);
                    $isUnread = (int)$f['last_post_at'] > (int)$f['last_read_at'];
                    $isPin = !empty($f['is_pinned']);
                    $isLock = !empty($f['is_locked']);
                    $isHot = ($replies >= $hotAwVal || $views >= $hotArVal);
                    $topicPages = max(1, (int)ceil(($replies + 1) / $ppp));
                    $fPostIcon = Forum::sanitizePostIcon((string)($f['icon'] ?? ''));

                    if ($isPin) {
                        $statusIco = Icons::svg('forum-topic-pin', 16, 'mnc-ico', 'Fixiertes Thema');
                    } elseif ($isLock) {
                        $statusIco = Icons::svg('forum-topic-locked', 16, 'mnc-ico', 'Thema geschlossen');
                    } elseif ($isHot) {
                        $statusIco = $isUnread
                            ? Icons::svg('forum-topic-hot-unread', 16, 'mnc-ico', 'Hot-Thema (neu)')
                            : Icons::svg('forum-topic-hot-read', 16, 'mnc-ico', 'Hot-Thema');
                    } elseif ($isUnread) {
                        $statusIco = Icons::svg('forum-topic-unread', 16, 'mnc-ico', 'Neue Beiträge');
                    } else {
                        $statusIco = Icons::svg('forum-topic-read', 16, 'mnc-ico', 'Keine neuen Beiträge');
                    }

                    $lastAt = max(1, (int)$f['last_post_at']);
                    $lastAuthorName = (string)($f['last_post_author_name'] ?: ($f['author_name'] ?? ''));
                    $lastAuthorId = (int)($f['last_post_author_id'] ?? 0);
                    $lastRole = (string)($f['last_role_slug'] ?: 'user');
                    $notifyOn = !empty($f['notify_reply']);
                    ?>
                    <tr>
                        <td class="is-center mnc-f3-fav-statuscol"><?= $statusIco ?></td>
                        <td>
                            <div class="mnc-f3-lt-titleline">
                                <?php if ($fPostIcon !== ''): ?>
                                    <span class="mnc-f3-lt-ico"><?= Icons::svg($fPostIcon, 14) ?></span>
                                <?php elseif (!empty($f['is_solved'])): ?>
                                    <span class="mnc-f3-lt-ico" title="Als erledigt markiert"><?= Icons::svg('check-circle', 14) ?></span>
                                <?php endif; ?>
                                <a class="mnc-f3-fav-title" href="index.php?route=forum-topic&amp;id=<?= $tid ?>"><?= $e((string)$f['title']) ?></a>
                            </div>
                            <div class="mnc-f3-lt-sub">
                                im Forum <a href="index.php?route=forum-board&amp;id=<?= (int)$f['board_id'] ?>"><?= $e((string)$f['board_title']) ?></a>
                                <?php if ($topicPages > 1): ?>
                                    &ndash; Seite:
                                    <?php for ($tp = 1; $tp <= min(8, $topicPages); $tp++): ?>
                                        <a href="index.php?route=forum-topic&amp;id=<?= $tid ?>&amp;page=<?= $tp ?>"><?= $tp ?></a>
                                    <?php endfor; ?>
                                    <?php if ($topicPages > 8): ?>
                                        &hellip; <a href="index.php?route=forum-topic&amp;id=<?= $tid ?>&amp;page=<?= $topicPages ?>"><?= $topicPages ?></a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="is-center mnc-f3-lt-num"><?= $replies ?></td>
                        <td class="is-center mnc-f3-lt-num"><?= $views ?></td>
                        <td class="is-center mnc-f3-fav-author">
                            <?= $statusColors->renderUsername(
                                (string)($f['author_name'] ?? ''),
                                (string)($f['author_role_slug'] ?: 'user'),
                                'body',
                                (int)($f['author_id'] ?? 0) > 0 ? 'index.php?route=profile&id=' . (int)$f['author_id'] : null,
                                !empty($f['author_is_main_admin'])
                            ) ?>
                        </td>
                        <td class="is-center mnc-f3-last">
                            <div class="mnc-f3-lt-date"><?= $e(date('d.m.Y - H:i', $lastAt)) ?></div>
                            <div class="mnc-f3-lt-by">
                                von <?= $statusColors->renderUsername(
                                    $lastAuthorName,
                                    $lastRole,
                                    'body',
                                    $lastAuthorId > 0 ? 'index.php?route=profile&id=' . $lastAuthorId : null,
                                    !empty($f['last_is_main_admin'])
                                ) ?>
                            </div>
                        </td>
                        <td class="is-center">
                            <div class="mnc-f3-fav-opts">
                                <form method="post" action="index.php?route=forum-favorites" class="mnc-nav-inline-form">
                                    <input type="hidden" name="topic_id" value="<?= $tid ?>">
                                    <input type="hidden" name="fav_action" value="remove">
                                    <button type="submit" class="mnc-f3-fav-icobtn" title="Aus Favoriten entfernen" aria-label="Aus Favoriten entfernen">
                                        <?= Icons::svg('fav-remove', 16) ?>
                                    </button>
                                </form>
                                <form method="post" action="index.php?route=forum-favorites" class="mnc-nav-inline-form">
                                    <input type="hidden" name="topic_id" value="<?= $tid ?>">
                                    <input type="hidden" name="fav_action" value="toggle_notify">
                                    <button type="submit" class="mnc-f3-fav-icobtn" title="<?= $notifyOn ? 'Benachrichtigung deaktivieren' : 'Benachrichtigung aktivieren' ?>" aria-label="<?= $notifyOn ? 'Benachrichtigung deaktivieren' : 'Benachrichtigung aktivieren' ?>">
                                        <?= Icons::svg($notifyOn ? 'fav-notify-on' : 'fav-notify-off', 16) ?>
                                    </button>
                                </form>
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
            <label for="mncFavForumJump"><strong>Gehe zu:</strong></label>
            <select id="mncFavForumJump" name="id" onchange="if(this.value>0)this.form.submit();">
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
