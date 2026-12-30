<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $topPosters */
/** @var int $totalUsers */
/** @var string $paginationHtml */
/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}> $boardTree */
/** @var int $boardsCount */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$heroKicker = 'FORUM · RANGLISTE';
$heroTitle = 'Foren-Topbenutzer';
$heroActiveTab = 'top';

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
        <span><a href="index.php?route=forum">Forenübersicht</a> &raquo; <strong>Foren-Topbenutzer</strong></span>
    </div>

    <?php if ($paginationHtml !== ''): ?>
        <div class="mnc-f3-topusers-pager is-top"><?= $paginationHtml ?></div>
    <?php endif; ?>

    <section class="mnc-f3-listcard mnc-f3-topusers-card">
        <?php if ($topPosters === []): ?>
            <div class="mnc-f3-listcard-empty">Noch keine Forenbeiträge vorhanden.</div>
        <?php else: ?>
            <table class="mnc-f3-topusers-table">
                <thead>
                    <tr>
                        <th>Topuser</th>
                        <th class="is-center">Forenrang</th>
                        <th class="is-center" style="width:110px;">Ranggrafik</th>
                        <th class="is-center" style="width:130px;">Status</th>
                        <th class="is-right" style="width:82px;">Beiträge</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($topPosters as $tp): ?>
                    <?php
                    $rk = is_array($tp['rank'] ?? null) ? $tp['rank'] : null;
                    $rkImg = $rk !== null ? trim((string)($rk['image_path'] ?? '')) : '';
                    $roleLabel = (string)($tp['role_label'] ?? $tp['role_slug'] ?? 'Benutzer');
                    ?>
                    <tr>
                        <td class="mnc-f3-tu-user">
                            <?= $statusColors->renderUsername(
                                (string)$tp['username'],
                                (string)($tp['role_slug'] ?: 'user'),
                                'body',
                                'index.php?route=profile&id=' . (int)$tp['id'],
                                !empty($tp['is_main_admin'])
                            ) ?>
                        </td>
                        <td class="is-center mnc-f3-tu-rank">
                            <?php if ($rk !== null): ?>
                                <div class="mnc-f3-tu-rankname"><?= $e((string)$rk['title']) ?></div>
                                <?php if ($rkImg !== ''): ?>
                                    <img src="<?= $e($rkImg) ?>" alt="" class="mnc-f3-rank-stars">
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="mnc-muted">&ndash;</span>
                            <?php endif; ?>
                        </td>
                        <td class="is-center mnc-f3-tu-gfx">
                            <?php if ($rk !== null && !empty($rk['custom_graphic'])): ?>
                                <img src="<?= $e((string)$rk['custom_graphic']) ?>" alt="" style="max-height:20px;vertical-align:middle;">
                            <?php endif; ?>
                        </td>
                        <td class="is-center mnc-f3-tu-status"><?= $e($roleLabel) ?></td>
                        <td class="is-right mnc-f3-tu-posts"><?= (int)$tp['posts_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <?php if ($paginationHtml !== ''): ?>
        <div class="mnc-f3-topusers-pager is-bottom"><?= $paginationHtml ?></div>
    <?php endif; ?>

    <?php if (!empty($boardTree)): ?>
        <form method="get" action="index.php" class="mnc-f3-jump">
            <input type="hidden" name="route" value="forum-board">
            <label for="mncTopUsersForumJump"><strong>Gehe zu:</strong></label>
            <select id="mncTopUsersForumJump" name="id" onchange="if(this.value>0)this.form.submit();">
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
