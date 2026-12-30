<?php
declare(strict_types=1);

/** @var list<array{id: int, title: string, description: string, items: list<array<string, mixed>>}> $faqCategories */
/** @var int $activeCat */
/** @var string $activeCategoryTitle */
/** @var int $openFaqId */
/** @var array<string, mixed>|null $activeFaq */
/** @var int $totalCategories */
/** @var int $totalItems */
/** @var string $search */
/** @var callable $e */

$faqCategories = is_array($faqCategories ?? null) ? $faqCategories : [];
$activeCat = (int)($activeCat ?? 0);
$activeCategoryTitle = (string)($activeCategoryTitle ?? '');
$openFaqId = (int)($openFaqId ?? 0);
$activeFaq = is_array($activeFaq ?? null) ? $activeFaq : null;
$totalCategories = (int)($totalCategories ?? count($faqCategories));
$totalItems = (int)($totalItems ?? 0);
$catLabel = $totalCategories === 1 ? 'Kategorie' : 'Kategorien';
$itemLabel = $totalItems === 1 ? 'Frage' : 'Fragen';

$visibleCategories = $activeCat > 0
    ? array_values(array_filter($faqCategories, static fn(array $c): bool => (int)$c['id'] === $activeCat))
    : $faqCategories;
?>
<div class="mnc-svc-wrap">
    <div class="mnc-faq-shell">
        <header class="mnc-svc-hero mnc-faq-hero">
            <div class="mnc-svc-hero-main">
                <div class="mnc-svc-kicker">HILFE &middot; HÄUFIG GESTELLTE FRAGEN</div>
                <h1 class="mnc-svc-title">
                    FAQ - Häufig gestellte Fragen<?php if ($activeCategoryTitle !== ''): ?> &middot; <span class="mnc-faq-hero-sub"><?= $e($activeCategoryTitle) ?></span><?php endif; ?>
                </h1>
            </div>
            <div class="mnc-svc-pills">
                <span class="mnc-svc-pill"><?= $totalCategories ?> <?= $catLabel ?> &middot; <?= $totalItems ?> <?= $itemLabel ?></span>
                <?php if ($activeCat > 0): ?>
                    <a class="mnc-svc-pill mnc-faq-back-pill" href="index.php?route=faq">&larr; Alle Kategorien</a>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($faqCategories === []): ?>
            <div class="mnc-faq-body">
                <div class="mnc-faq-empty">
                    <?= $search !== '' ? 'Keine passenden FAQ-Einträge für „' . $e($search) . '“ gefunden.' : 'Derzeit sind noch keine FAQ-Einträge hinterlegt.' ?>
                </div>
            </div>
        <?php else: ?>
            <nav class="mnc-faq-pillbar" aria-label="FAQ-Kategorien">
                <a
                    href="index.php?route=faq"
                    class="mnc-faq-pill<?= $activeCat === 0 ? ' is-active' : '' ?>"
                >
                    <span>Alle Kategorien</span>
                    <span class="mnc-faq-pill-cnt"><?= $totalItems ?></span>
                </a>
                <?php foreach ($faqCategories as $cat): ?>
                    <?php $cId = (int)$cat['id']; $cCnt = count($cat['items']); ?>
                    <a
                        href="index.php?route=faq&amp;cat=<?= $cId ?>"
                        class="mnc-faq-pill<?= $activeCat === $cId ? ' is-active' : '' ?>"
                    >
                        <span><?= $e($cat['title']) ?></span>
                        <span class="mnc-faq-pill-cnt"><?= $cCnt ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="mnc-faq-body">
                <?php if ($activeFaq !== null): ?>
                    <?php
                    $ansId = (int)$activeFaq['id'];
                    $ansCatId = (int)($activeFaq['category_id'] ?? $activeCat);
                    $ansCatTitle = (string)($activeFaq['category_title'] ?? $activeCategoryTitle);
                    $ansSubHtml = (string)($activeFaq['subtitle_html'] ?? '');
                    ?>
                    <article class="mnc-faq-answer-card" id="faq-<?= $ansId ?>">
                        <header class="mnc-faq-answer-head">
                            <div>
                                <div class="mnc-faq-answer-cat"><?= $e($ansCatTitle) ?></div>
                                <h2 class="mnc-faq-answer-title"><?= $e((string)$activeFaq['question']) ?></h2>
                            </div>
                            <a class="mnc-faq-close-btn" href="index.php?route=faq&amp;cat=<?= $ansCatId ?>">Schließen</a>
                        </header>
                        <div class="mnc-faq-answer-body">
                            <?php if ($ansSubHtml !== ''): ?>
                                <?= $ansSubHtml ?>
                            <?php endif; ?>
                            <div class="mnc-faq-ans-body"><?= $activeFaq['answer_html'] ?></div>
                        </div>
                    </article>
                <?php endif; ?>

                <div class="mnc-faq-grid<?= $activeCat > 0 ? ' is-single' : '' ?>" id="mnc-faq-grid">
                    <?php foreach ($visibleCategories as $cat): ?>
                        <?php $cId = (int)$cat['id']; $cCnt = count($cat['items']); ?>
                        <section class="mnc-faq-card" data-mnc-faq-card="<?= $cId ?>">
                            <header class="mnc-faq-card-head">
                                <?php if ($activeCat === 0): ?>
                                    <a class="mnc-faq-card-title" href="index.php?route=faq&amp;cat=<?= $cId ?>"><?= $e($cat['title']) ?></a>
                                <?php else: ?>
                                    <span class="mnc-faq-card-title"><?= $e($cat['title']) ?></span>
                                <?php endif; ?>
                                <span class="mnc-faq-card-badge"><?= $cCnt ?> <?= $cCnt === 1 ? 'Frage' : 'Fragen' ?></span>
                            </header>
                            <?php if ($cat['description'] !== ''): ?>
                                <div class="mnc-faq-card-desc"><?= $e($cat['description']) ?></div>
                            <?php endif; ?>
                            <div class="mnc-faq-list">
                                <?php foreach ($cat['items'] as $f): ?>
                                    <?php
                                    $fId = (int)$f['id'];
                                    $isCur = $openFaqId === $fId;
                                    ?>
                                    <a
                                        class="mnc-faq-row<?= $isCur ? ' is-active' : '' ?>"
                                        href="index.php?route=faq&amp;cat=<?= $cId ?>&amp;id=<?= $fId ?>#faq-<?= $fId ?>"
                                    >
                                        <span class="mnc-faq-chev" aria-hidden="true">&raquo;</span>
                                        <span class="mnc-faq-row-title"><?= $e((string)$f['question']) ?></span>
                                        <?php if ($isCur): ?>
                                            <span class="mnc-faq-cur-tag">Aktiv</span>
                                        <?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
