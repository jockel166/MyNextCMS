<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>, topics_sum?: int, posts_sum?: int}> $boardTree */
/** @var int $boardsCount */
/** @var bool $hasAnyUnread */
/** @var array{topics: int, posts: int, members: int, newest_member: array<string, mixed>|null} $stats */
/** @var list<array<string, mixed>> $onlineToday */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$heroKicker = 'COMMUNITY · FORUM';
$heroTitle = isset($pageTitle) && (string)$pageTitle !== '' ? (string)$pageTitle : 'Forenübersicht';
$heroActiveTab = 'index';
?>
<div class="mnc-f3-wrap">
    <?php require __DIR__ . '/_header.php'; ?>

    <!-- 4. Breadcrumb -->
    <div class="mnc-f3-crumb">
        <span><?= $e($heroTitle) ?></span>
    </div>

    <!-- 5. Regeln & Wichtige Foren-Hinweise -->
    <section class="mnc-f3-notice">
        <div class="mnc-f3-notice-head">Regeln &amp; Wichtige Foren-Hinweise</div>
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

    <!-- 6. Klappbare Foren-Kategorien -->
    <?php if ($boardTree === []): ?>
        <section class="mnc-card"><p class="mnc-muted" style="margin:0;">Noch keine Foren eingerichtet.</p></section>
    <?php else: ?>
        <?php foreach ($boardTree as $group): ?>
            <?php
            $cat = $group['category'];
            $catId = (int)($cat['id'] ?? 0);
            $catImg = trim((string)($cat['teaser_image'] ?? ''));
            $catTopicsSum = (int)($group['topics_sum'] ?? 0);
            $catPostsSum = (int)($group['posts_sum'] ?? 0);
            ?>
            <section class="mnc-f3-cat" data-mnc-fcat="<?= $catId ?>">
                <div class="mnc-f3-cat-head">
                    <div class="mnc-f3-cat-left">
                        <button type="button" class="mnc-f3-toggle" data-mnc-fcat-toggle="<?= $catId ?>" aria-expanded="true" title="Kategorie ein-/ausklappen">&minus;</button>
                        <?php if ($catImg !== ''): ?>
                            <img src="<?= $e($catImg) ?>" alt="<?= $e((string)$cat['title']) ?>" class="mnc-f3-board-img" style="width:26px;height:26px;">
                        <?php endif; ?>
                        <div>
                            <h2 class="mnc-f3-cat-title"><?= $e((string)$cat['title']) ?></h2>
                            <?php if (!empty($cat['description'])): ?>
                                <div class="mnc-f3-cat-desc"><?= $e((string)$cat['description']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="mnc-f3-cat-stats">
                        <?= $catTopicsSum ?> Themen<br><?= $catPostsSum ?> Beiträge
                    </div>
                </div>

                <div class="mnc-f3-cat-body">
                    <?php if ($group['boards'] === []): ?>
                        <p class="mnc-muted" style="margin:0;padding:9px 10px;">Keine Foren in dieser Kategorie.</p>
                    <?php else: ?>
                        <table class="mnc-f3-table">
                            <thead>
                                <tr>
                                    <th>Foren</th>
                                    <th style="width:235px;">Letzter Beitrag</th>
                                    <th class="is-right" style="width:92px;">Aktivität</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($group['boards'] as $b): ?>
                                <?php
                                $bImg = trim((string)($b['teaser_image'] ?? ''));
                                $isLocked = !empty($b['is_locked']);
                                $isUnread = !empty($b['has_unread']) && !$isLocked;
                                $folderIco = $isLocked
                                    ? Icons::svg('forum-folder-locked', 20, 'mnc-ico', 'Forum geschlossen')
                                    : ($isUnread
                                        ? Icons::svg('forum-folder-unread', 20, 'mnc-ico', 'Neue Beiträge')
                                        : Icons::svg('forum-folder-read', 20, 'mnc-ico', 'Keine neuen Beiträge'));
                                $mods = is_array($b['moderators'] ?? null) ? $b['moderators'] : [];
                                ?>
                                <tr>
                                    <td>
                                        <div class="mnc-f3-board-cell">
                                            <span class="mnc-f3-ico-wrap"><?= $folderIco ?></span>
                                            <?php if ($bImg !== ''): ?>
                                                <a href="index.php?route=forum-board&amp;id=<?= (int)$b['id'] ?>" style="flex-shrink:0;">
                                                    <img src="<?= $e($bImg) ?>" alt="<?= $e((string)$b['title']) ?>" class="mnc-f3-board-img">
                                                </a>
                                            <?php endif; ?>
                                            <div>
                                                <a class="mnc-f3-board-title" href="index.php?route=forum-board&amp;id=<?= (int)$b['id'] ?>">
                                                    <?= $e((string)$b['title']) ?>
                                                </a>
                                                <?php if ($isUnread): ?>
                                                    <span class="mnc-f3-tag is-new">NEU</span>
                                                <?php endif; ?>
                                                <?php if (!empty($b['description'])): ?>
                                                    <div class="mnc-f3-board-desc"><?= $e((string)$b['description']) ?></div>
                                                <?php endif; ?>
                                                <?php if ($mods !== []): ?>
                                                    <div class="mnc-f3-board-mods">
                                                        Moderatoren:
                                                        <?php
                                                        $modLinks = [];
                                                        foreach ($mods as $md) {
                                                            $modLinks[] = $statusColors->renderUsername(
                                                                (string)$md['username'],
                                                                (string)($md['role_slug'] ?: 'mod'),
                                                                'body',
                                                                'index.php?route=profile&id=' . (int)$md['id'],
                                                                !empty($md['is_main_admin'])
                                                            );
                                                        }
                                                        echo implode(', ', $modLinks);
                                                        ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="mnc-f3-last">
                                        <?php if (is_array($b['last_post'] ?? null)): ?>
                                            <?php
                                            $lp = $b['last_post'];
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
                                                von <?= $statusColors->renderUsername(
                                                    (string)$lp['author_name'],
                                                    (string)($lp['author_role_slug'] ?: 'user'),
                                                    'body',
                                                    (int)$lp['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$lp['author_id'] : null,
                                                    !empty($lp['author_is_main_admin'])
                                                ) ?>
                                                <?= $e(date('d.m.Y - H:i', (int)$lp['created_at'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="mnc-muted">Noch keine Beiträge</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="is-right mnc-f3-act">
                                        <strong><?= (int)$b['topics_count'] ?></strong> Themen<br>
                                        <strong><?= (int)$b['posts_count'] ?></strong> Beiträge
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- 7. Gehe zu: Schnellsprung -->
    <?php if ($boardTree !== []): ?>
        <?php
        $renderJumpOpts = static function (array $list, int $depth = 1) use (&$renderJumpOpts, $e): void {
            $prefix = str_repeat('– ', $depth);
            foreach ($list as $jb) {
                echo '<option value="' . (int)$jb['id'] . '">' . $prefix . $e((string)$jb['title']) . '</option>';
                if (!empty($jb['subboards']) && is_array($jb['subboards'])) {
                    $renderJumpOpts($jb['subboards'], $depth + 1);
                }
            }
        };
        ?>
        <form method="get" action="index.php" class="mnc-f3-jump">
            <input type="hidden" name="route" value="forum-board">
            <label for="mncForumJump"><strong>Gehe zu:</strong></label>
            <select id="mncForumJump" name="id" onchange="if(this.value>0)this.form.submit();">
                <option value="0">Forenübersicht</option>
                <?php foreach ($boardTree as $grp): ?>
                    <?php if ($grp['boards'] !== []): ?>
                        <optgroup label="<?= $e((string)$grp['category']['title']) ?>">
                            <?php $renderJumpOpts($grp['boards'], 1); ?>
                        </optgroup>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
        </form>
    <?php endif; ?>

    <!-- 8. Foren-Statistik, Online, Geburtstage & Rollen-Legende -->
    <?php require __DIR__ . '/_footer_stats.php'; ?>

    <!-- 9. Ordner-Legende -->
    <div class="mnc-f3-icon-legend">
        <span><?= Icons::svg('forum-folder-read', 26) ?> Keine neuen Beiträge</span>
        <span><?= Icons::svg('forum-folder-unread', 26) ?> Neue Beiträge</span>
        <span><?= Icons::svg('forum-folder-locked', 26) ?> Forum geschlossen</span>
    </div>
</div>

<script>
(function(){
    document.querySelectorAll('[data-mnc-fcat-toggle]').forEach(function(btn){
        var id = btn.getAttribute('data-mnc-fcat-toggle');
        var sec = btn.closest('.mnc-f3-cat');
        if (!sec) return;
        var key = 'mnc_f3_cat_' + id;
        try {
            if (window.localStorage && localStorage.getItem(key) === '1') {
                sec.classList.add('is-collapsed');
                btn.textContent = '+';
                btn.setAttribute('aria-expanded', 'false');
            }
        } catch (e) {}
        btn.addEventListener('click', function(){
            var collapsed = sec.classList.toggle('is-collapsed');
            btn.textContent = collapsed ? '+' : '−';
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            try {
                if (window.localStorage) {
                    if (collapsed) localStorage.setItem(key, '1');
                    else localStorage.removeItem(key);
                }
            } catch (e) {}
        });
    });
})();
</script>
