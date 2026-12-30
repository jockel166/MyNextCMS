<?php
declare(strict_types=1);

use MyNextCMS\Core\Version;
use MyNextCMS\Services\Icons;

/** @var list<array{label: string, count: int, route: string, alert: bool}> $quickFinderLeft */
/** @var list<array{label: string, count: int, route: string, alert: bool}> $quickFinderRight */
/** @var list<array<string, mixed>> $latestUsers */
/** @var list<array{id: int, content_type: string, title: string, created_at: int, edit_url: string}> $latestContents */
/** @var list<string> $warnings */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$typeLabels = [
    'news' => 'News',
    'article' => 'Artikel',
    'page' => 'Seite',
    'download' => 'Download',
    'link' => 'Verweis',
];
?>
<?php foreach ($warnings as $w): ?>
    <div class="mnc-alert mnc-alert-warning"><?= Icons::svg('alert-triangle', 14) ?> <?= $e($w) ?></div>
<?php endforeach; ?>

<!-- Karte 1: Schnellfinder -->
<section class="mnc-dash-card">
    <div class="mnc-dash-head"><?= Icons::svg('search', 14) ?> Schnellfinder</div>
    <table class="mnc-dash-qf-table">
        <tbody>
            <tr>
                <td class="mnc-dash-qf-label">Benutzer suchen</td>
                <td class="mnc-dash-qf-val">
                    <form method="get" action="index.php" class="mnc-dash-search-form">
                        <input type="hidden" name="route" value="users">
                        <input type="text" name="q" aria-label="Benutzer suchen">
                        <button type="submit" class="mnc-btn mnc-btn-primary">Suche</button>
                    </form>
                </td>
                <td class="mnc-dash-qf-label mnc-dash-qf-divider">Inhalte suchen</td>
                <td class="mnc-dash-qf-val">
                    <form method="get" action="index.php" class="mnc-dash-search-form">
                        <input type="hidden" name="route" value="contents">
                        <input type="text" name="q" aria-label="Inhalte suchen">
                        <button type="submit" class="mnc-btn mnc-btn-primary">Suche</button>
                    </form>
                </td>
            </tr>
            <?php for ($i = 0; $i < 3; $i++): ?>
                <?php
                $left = $quickFinderLeft[$i] ?? null;
                $right = $quickFinderRight[$i] ?? null;
                ?>
                <tr>
                    <td class="mnc-dash-qf-label"><?= $left !== null ? $e($left['label']) : '' ?></td>
                    <td class="mnc-dash-qf-val">
                        <?php if ($left !== null): ?>
                            <span class="mnc-dash-qf-count<?= $left['alert'] ? ' is-alert' : '' ?>"><?= (int)$left['count'] ?></span>
                            <a href="index.php?route=<?= $e($left['route']) ?>" class="mnc-dash-qf-link">&raquo; anzeigen</a>
                        <?php endif; ?>
                    </td>
                    <td class="mnc-dash-qf-label mnc-dash-qf-divider"><?= $right !== null ? $e($right['label']) : '' ?></td>
                    <td class="mnc-dash-qf-val">
                        <?php if ($right !== null): ?>
                            <span class="mnc-dash-qf-count<?= $right['alert'] ? ' is-alert' : '' ?>"><?= (int)$right['count'] ?></span>
                            <a href="index.php?route=<?= $e($right['route']) ?>" class="mnc-dash-qf-link">&raquo; anzeigen</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>
</section>

<!-- Karte 2: Neue Benutzer | Neue Inhalte (vereinte 2-Spalten-Box) -->
<section class="mnc-dash-card">
    <div class="mnc-dash-head mnc-dash-head-split">
        <div><?= Icons::svg('users', 14) ?> Neue Benutzer</div>
        <div><?= Icons::svg('file-text', 14) ?> Neue Inhalte</div>
    </div>
    <div class="mnc-dash-split-grid">
        <div class="mnc-dash-split-col">
            <?php if ($latestUsers === []): ?>
                <p class="mnc-muted" style="margin:0;padding:0.7rem 0.85rem;">Noch keine Benutzer vorhanden.</p>
            <?php else: ?>
                <table class="mnc-dash-list-table">
                    <tbody>
                        <?php foreach ($latestUsers as $u): ?>
                            <tr>
                                <td class="mnc-dash-col-id"><?= (int)$u['id'] ?></td>
                                <td class="mnc-dash-col-main">
                                    <?= $statusColors->renderUsername(
                                        (string)$u['username'],
                                        (string)$u['role_slug'],
                                        'body',
                                        'index.php?route=user-edit&id=' . (int)$u['id'],
                                        !empty($u['is_main_admin'])
                                    ) ?>
                                </td>
                                <td class="mnc-dash-col-date"><?= $e(date('d.m.Y - H:i', max(1, (int)$u['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="mnc-dash-split-col">
            <?php if ($latestContents === []): ?>
                <p class="mnc-muted" style="margin:0;padding:0.7rem 0.85rem;">Noch keine Inhalte vorhanden.</p>
            <?php else: ?>
                <table class="mnc-dash-list-table">
                    <tbody>
                        <?php foreach ($latestContents as $c): ?>
                            <tr>
                                <td class="mnc-dash-col-type"><?= $e($typeLabels[(string)$c['content_type']] ?? (string)$c['content_type']) ?></td>
                                <td class="mnc-dash-col-main">
                                    <a href="<?= $e($c['edit_url']) ?>" title="<?= $e($c['title']) ?>">
                                        <?= $e(mb_strimwidth((string)$c['title'], 0, 38, '..')) ?>
                                    </a>
                                </td>
                                <td class="mnc-dash-col-date"><?= $e(date('d.m.Y - H:i', max(1, (int)$c['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Klassischer zentrierter ACP-Footer -->
<footer class="mnc-acp-footer">
    <div class="mnc-acp-footer-links">
        <a href="index.php?route=sysinfo"><?= Icons::svg('shield', 13) ?> Systeminformationen</a>
        <a href="index.php?route=plugins"><?= Icons::svg('puzzle', 13) ?> AddOn Manager</a>
        <a href="index.php?route=stats"><?= Icons::svg('bar-chart', 13) ?> Statistiken</a>
    </div>
    <div class="mnc-acp-footer-copy"><?= $e(Version::NAME . ' ' . Version::VERSION) ?> &copy; <?= date('Y') ?> &middot; PHP <?= $e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> Clean-Room Edition</div>
</footer>
