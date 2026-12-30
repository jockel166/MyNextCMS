<?php
declare(strict_types=1);

/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var string $query */
/** @var string $scope */
/** @var int $totalHits */
/** @var list<array<string, mixed>> $contents */
/** @var list<array<string, mixed>> $topics */
/** @var list<array<string, mixed>> $members */
/** @var callable $e */

$scope = (string)($scope ?? 'all');
$totalHits = (int)($totalHits ?? (count($contents) + count($topics) + count($members)));
$scopes = [
    'all' => 'Alles',
    'contents' => 'Inhalte',
    'forum' => 'Forum',
    'members' => 'Mitglieder',
];
?>
<div class="mnc-svc-wrap">
    <header class="mnc-svc-hero">
        <div class="mnc-svc-hero-main">
            <div class="mnc-svc-kicker">SERVICE &middot; PORTALSUCHE</div>
            <h1 class="mnc-svc-title">Portalsuche</h1>
        </div>
        <div class="mnc-svc-pills">
            <?php if ($query !== ''): ?>
                <span class="mnc-svc-pill"><?= $totalHits ?> <?= $totalHits === 1 ? 'Treffer' : 'Treffer' ?></span>
            <?php endif; ?>
            <a href="index.php?route=forum-search" class="mnc-svc-pill">Forensuche</a>
            <a href="index.php?route=sitemap" class="mnc-svc-pill">Sitemap</a>
        </div>
    </header>

    <section class="mnc-reg-shell">
        <div class="mnc-reg-head">
            <h2 class="mnc-reg-title mnc-reg-title-accent">Inhalte, Forum &amp; Mitglieder durchsuchen</h2>
        </div>
        <form method="get" action="index.php" class="mnc-srch-form">
            <input type="hidden" name="route" value="search">
            <div class="mnc-srch-bar">
                <input
                    type="search"
                    name="q"
                    value="<?= $e($query) ?>"
                    placeholder="Suchbegriff eingeben (mind. 2 Zeichen)…"
                    required
                    minlength="2"
                    class="mnc-srch-input"
                >
                <button type="submit" class="mnc-reg-submit">Suchen</button>
                <?php if ($query !== ''): ?>
                    <a href="index.php?route=search" class="mnc-ct-reset" style="text-decoration:none;">Zurücksetzen</a>
                <?php endif; ?>
            </div>
            <div class="mnc-srch-scopes" role="radiogroup" aria-label="Suchbereich">
                <?php foreach ($scopes as $sKey => $sLabel): ?>
                    <label class="mnc-srch-scope-pill<?= $scope === $sKey ? ' is-active' : '' ?>">
                        <input type="radio" name="scope" value="<?= $e($sKey) ?>"<?= $scope === $sKey ? ' checked' : '' ?>>
                        <span><?= $e($sLabel) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </form>
    </section>

    <?php if ($query === ''): ?>
        <section class="mnc-reg-shell">
            <div class="mnc-reg-body">
                <p class="mnc-muted" style="margin:0;font-size:0.75rem;">Geben Sie mindestens 2 Zeichen ein, um News, Artikel, Downloads, Forenthemen und Mitglieder zu durchsuchen.</p>
            </div>
        </section>
    <?php elseif ($contents === [] && $topics === [] && $members === []): ?>
        <section class="mnc-reg-shell">
            <div class="mnc-reg-body">
                <p class="mnc-muted" style="margin:0;font-size:0.75rem;">Keine Treffer für „<strong><?= $e($query) ?></strong>“ gefunden.</p>
            </div>
        </section>
    <?php else: ?>
        <?php if ($contents !== []): ?>
            <section class="mnc-sm-card">
                <header class="mnc-sm-head">
                    <span>Inhalte</span>
                    <span class="mnc-sm-head-cnt">(<?= count($contents) ?>)</span>
                </header>
                <div class="mnc-sm-body">
                    <ul class="mnc-sm-list is-divided">
                        <?php foreach ($contents as $c): ?>
                            <?php
                            $r = match ((string)$c['content_type']) {
                                'article' => 'articles',
                                'download' => 'downloads',
                                'page' => 'page',
                                default => 'news',
                            };
                            $href = $r === 'page'
                                ? 'index.php?route=page&slug=' . urlencode((string)$c['slug'])
                                : 'index.php?route=' . $r . '&id=' . (int)$c['id'];
                            ?>
                            <li>
                                <div class="mnc-srch-hit-head">
                                    <a href="<?= $e($href) ?>" class="mnc-sm-link"><strong><?= $e((string)$c['title']) ?></strong></a>
                                    <span class="mnc-srch-badge"><?= $e(strtoupper((string)$c['content_type'])) ?></span>
                                </div>
                                <?php if (trim((string)($c['excerpt'] ?? '')) !== ''): ?>
                                    <div class="mnc-srch-excerpt"><?= $e((string)$c['excerpt']) ?></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($topics !== []): ?>
            <section class="mnc-sm-card">
                <header class="mnc-sm-head">
                    <span>Forenthemen</span>
                    <span class="mnc-sm-head-cnt">(<?= count($topics) ?>)</span>
                </header>
                <div class="mnc-sm-body">
                    <ul class="mnc-sm-list is-divided">
                        <?php foreach ($topics as $t): ?>
                            <li>
                                <div class="mnc-srch-hit-head">
                                    <a href="index.php?route=forum-topic&amp;id=<?= (int)$t['id'] ?>" class="mnc-sm-link"><strong><?= $e((string)$t['title']) ?></strong></a>
                                    <span class="mnc-sm-cnt">in <?= $e((string)$t['board_title']) ?> &middot; <?= (int)$t['replies_count'] ?> Antworten</span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($members !== []): ?>
            <section class="mnc-sm-card">
                <header class="mnc-sm-head">
                    <span>Mitglieder</span>
                    <span class="mnc-sm-head-cnt">(<?= count($members) ?>)</span>
                </header>
                <div class="mnc-srch-members">
                    <?php foreach ($members as $m): ?>
                        <span class="mnc-srch-member-chip">
                            <?= $statusColors->renderUsername((string)$m['username'], (string)$m['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$m['id'], !empty($m['is_main_admin'])) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>
