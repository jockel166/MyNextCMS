<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $polls */
/** @var array<string, mixed>|null $selectedPoll */
/** @var array<int, int> $commentCounts */
/** @var list<array<string, mixed>> $pollComments */
/** @var bool $canCommentPoll */
/** @var bool $canModerateComments */
/** @var string $captchaHtml */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$selected = is_array($selectedPoll ?? null) ? $selectedPoll : ($polls[0] ?? null);
$cmCounts = is_array($commentCounts ?? null) ? $commentCounts : [];
$comments = is_array($pollComments ?? null) ? $pollComments : [];
$canCm = !empty($canCommentPoll);
$canModCm = !empty($canModerateComments);

$otherPolls = [];
$selId = $selected !== null ? (int)$selected['id'] : 0;
foreach ($polls as $p) {
    if ((int)$p['id'] !== $selId) {
        $otherPolls[] = $p;
    }
}

$silhouetteSvg = '<svg viewBox="0 0 64 64" width="54" height="54" aria-hidden="true">'
    . '<rect width="64" height="64" rx="6" fill="#e5e9ec"/>'
    . '<circle cx="32" cy="24" r="11" fill="#c2cbd2"/>'
    . '<path d="M12 56c2-11 10-16 20-16s18 5 20 16" fill="#c2cbd2"/>'
    . '</svg>';
?>

<section class="mnc-uc-welcome" style="padding:10px 14px;margin-bottom:0;">
    <div>
        <div class="mnc-prof-eyebrow">COMMUNITY &middot; ABSTIMMUNGEN</div>
        <div class="mnc-uc-welcome-title" style="font-size:1rem;">Abstimmungen</div>
    </div>
    <div class="mnc-prof-hero-actions">
        <span class="mnc-prof-hero-pill"><?= count($polls) ?> Abstimmungen</span>
        <?php if ($otherPolls !== []): ?>
            <a href="#weitere-abstimmungen" class="mnc-prof-hero-btn">Archiv</a>
        <?php endif; ?>
    </div>
</section>

<?php if ($selected === null): ?>
    <section class="mnc-uc-panel" style="padding:1.25rem;text-align:center;">
        <p class="mnc-muted" style="margin:0;">Derzeit sind keine Abstimmungen vorhanden.</p>
    </section>
<?php else: ?>
    <?php
    $isActive = !empty($selected['is_active']);
    $hasVoted = !empty($selected['has_voted']);
    $hideResults = !empty($selected['hide_results']) && $isActive && !$hasVoted;
    $totalVotes = (int)($selected['total_votes'] ?? 0);
    $cmCount = (int)($cmCounts[$selId] ?? count($comments));
    $allowComments = !array_key_exists('allow_comments', $selected) || !empty($selected['allow_comments']);
    $canVoteNow = $isActive && !$hasVoted;
    ?>

    <div class="mnc-poll-stage">
        <!-- Linke Spalte: Abstimmen-Box -->
        <section class="mnc-uc-panel" style="margin-bottom:0;">
            <div class="mnc-uc-bar">
                <span><?= $e((string)$selected['question']) ?></span>
                <span class="mnc-pill <?= $isActive ? 'mnc-pill-ok' : 'mnc-pill-warn' ?>" style="font-size:0.65rem;padding:1px 6px;">
                    <?= $isActive ? 'Aktiv' : 'Geschlossen' ?>
                </span>
            </div>
            <div style="padding:10px 12px;">
                <?php if (!empty($selected['description'])): ?>
                    <p class="mnc-muted" style="margin:0 0 8px;font-size:0.74rem;"><?= nl2br($e((string)$selected['description'])) ?></p>
                <?php endif; ?>

                <?php if ($canVoteNow): ?>
                    <form method="post" action="index.php?route=poll-vote" style="display:flex;flex-direction:column;gap:6px;margin:0;">
                        <input type="hidden" name="poll_id" value="<?= $selId ?>">
                        <input type="hidden" name="return_to" value="polls">
                        <?php $inType = !empty($selected['allow_multiple']) ? 'checkbox' : 'radio'; ?>
                        <?php foreach ($selected['options'] as $opt): ?>
                            <label class="mnc-poll-choice">
                                <input type="<?= $inType ?>" name="option_ids[]" value="<?= (int)$opt['id'] ?>">
                                <span><?= $e((string)$opt['label']) ?></span>
                            </label>
                        <?php endforeach; ?>
                        <div style="display:flex;justify-content:flex-end;margin-top:4px;">
                            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Abstimmen</button>
                        </div>
                    </form>
                <?php elseif (!$isActive): ?>
                    <p class="mnc-muted" style="margin:0;font-size:0.75rem;">Diese Abstimmung ist geschlossen. Das Endergebnis findest du rechts.</p>
                <?php else: ?>
                    <p class="mnc-muted" style="margin:0;font-size:0.75rem;">Vielen Dank &ndash; du hast bei dieser Abstimmung bereits abgestimmt.</p>
                <?php endif; ?>
            </div>
            <div class="mnc-poll-card-foot">
                <span><strong><?= $totalVotes ?></strong> Stimmen</span>
                <?php if ($allowComments): ?>
                    <a href="#comments"><?= $cmCount > 0 ? ($cmCount . ' ' . ($cmCount === 1 ? 'Kommentar' : 'Kommentare')) : 'Keine Kommentare' ?></a>
                <?php else: ?>
                    <span class="mnc-muted">Keine Kommentare</span>
                <?php endif; ?>
            </div>
        </section>

        <!-- Rechte Spalte: Ergebnis + Weitere Abstimmungen -->
        <div style="display:flex;flex-direction:column;gap:10px;min-width:0;">
            <section class="mnc-uc-panel" style="margin-bottom:0;">
                <div class="mnc-uc-bar">
                    <span><?= $e((string)$selected['question']) ?><?= !$isActive ? ' (geschlossen)' : '' ?></span>
                </div>
                <div style="padding:10px 12px;">
                    <?php if ($hideResults): ?>
                        <p class="mnc-muted" style="margin:0;font-size:0.75rem;">Das Ergebnis wird erst nach deiner Stimmabgabe angezeigt.</p>
                    <?php else: ?>
                        <?php $denom = max(1, $totalVotes); ?>
                        <div class="mnc-poll-results">
                            <?php foreach ($selected['options'] as $opt): ?>
                                <?php
                                $vCnt = (int)$opt['votes_count'];
                                $pct = $totalVotes > 0 ? (int)round(($vCnt / $denom) * 100) : 0;
                                ?>
                                <div class="mnc-poll-res-row">
                                    <div class="mnc-poll-res-top">
                                        <span><?= $e((string)$opt['label']) ?></span>
                                        <span class="mnc-muted"><?= $vCnt ?> Stimme(n) &ndash; <strong><?= $pct ?> %</strong></span>
                                    </div>
                                    <div class="mnc-poll-res-track">
                                        <div class="mnc-poll-res-fill" style="width:<?= $pct ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="mnc-poll-card-foot">
                    <span><strong><?= $totalVotes ?></strong> Stimmen</span>
                    <?php if ($allowComments): ?>
                        <a href="#comments"><?= $cmCount > 0 ? ($cmCount . ' ' . ($cmCount === 1 ? 'Kommentar' : 'Kommentare')) : 'Keine Kommentare' ?></a>
                    <?php else: ?>
                        <span class="mnc-muted">Keine Kommentare</span>
                    <?php endif; ?>
                </div>
            </section>

            <section class="mnc-uc-panel" id="weitere-abstimmungen" style="margin-bottom:0;">
                <div class="mnc-uc-bar"><span>Weitere Abstimmungen</span></div>
                <div style="padding:8px 12px;">
                    <?php if ($otherPolls === []): ?>
                        <p class="mnc-muted" style="margin:0;font-size:0.74rem;">Keine weiteren Abstimmungen im Archiv.</p>
                    <?php else: ?>
                        <ul class="mnc-poll-archive-list">
                            <?php foreach ($otherPolls as $op): ?>
                                <li>
                                    <a href="index.php?route=polls&amp;id=<?= (int)$op['id'] ?>"><?= $e((string)$op['question']) ?></a>
                                    <span class="mnc-muted" style="font-size:0.7rem;white-space:nowrap;">
                                        <?= (int)($op['total_votes'] ?? 0) ?> Stimmen
                                        <?= empty($op['is_active']) ? ' &middot; geschlossen' : '' ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

    <?php if ($allowComments): ?>
        <!-- Kommentare zur Abstimmung -->
        <section class="mnc-gb-frame" id="comments">
            <div class="mnc-uc-bar">
                <span>Kommentare (<?= count($comments) ?>)</span>
                <?php if ($canCm): ?>
                    <a href="#comment-form">Kommentar schreiben</a>
                <?php endif; ?>
            </div>
            <?php if ($comments === []): ?>
                <div style="padding:12px;text-align:center;" class="mnc-muted">Noch keine Kommentare zu dieser Abstimmung.</div>
            <?php else: ?>
                <?php foreach ($comments as $cIdx => $cm): ?>
                    <?php $cmUid = (int)($cm['author_id'] ?? 0); ?>
                    <article class="mnc-gb-entry">
                        <div class="mnc-gb-entry-top" style="grid-template-columns:1fr;">
                            <div class="mnc-gb-entry-meta">
                                <span>
                                    Geschrieben von
                                    <strong>
                                        <?= $statusColors->renderUsername(
                                            (string)($cm['user_username'] ?: $cm['author_name']),
                                            (string)($cm['user_role_slug'] ?: 'guest'),
                                            'body',
                                            $cmUid > 0 ? 'index.php?route=profile&id=' . $cmUid : null,
                                            !empty($cm['user_is_main_admin'])
                                        ) ?>
                                    </strong>
                                    <span class="mnc-muted">am <?= $e(date('d.m.Y - H:i', max(1, (int)$cm['created_at']))) ?></span>
                                </span>
                                <span style="display:inline-flex;align-items:center;gap:8px;">
                                    <span class="mnc-muted">Nr. <?= $cIdx + 1 ?></span>
                                    <?php if ($canModCm): ?>
                                        <form method="post" action="index.php?route=polls&amp;id=<?= $selId ?>" style="margin:0;display:inline-flex;">
                                            <input type="hidden" name="poll_action" value="comment_delete">
                                            <input type="hidden" name="poll_id" value="<?= $selId ?>">
                                            <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                            <button type="submit" class="mnc-gb-icobtn" title="Kommentar löschen"><?= Icons::svg('delete-circle', 14) ?></button>
                                        </form>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                        <div class="mnc-gb-entry-body">
                            <div class="mnc-gb-avatar-col">
                                <?php if (!empty($cm['user_avatar'])): ?>
                                    <img src="<?= $e((string)$cm['user_avatar']) ?>" alt="">
                                <?php else: ?>
                                    <?= $silhouetteSvg ?>
                                <?php endif; ?>
                            </div>
                            <div class="mnc-gb-content-col">
                                <div class="mnc-gb-text"><?= Bbcode::toHtml((string)$cm['body']) ?></div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <?php if ($canCm): ?>
            <div class="mnc-cmt-write-card" id="comment-form">
                <div class="mnc-cmt-write-head">
                    <span>Kommentar schreiben</span>
                    <a href="#top">Seitenanfang &#9650;</a>
                </div>
                <form method="post" action="index.php?route=polls&amp;id=<?= $selId ?>" style="margin:0;">
                    <input type="hidden" name="poll_action" value="comment_create">
                    <input type="hidden" name="poll_id" value="<?= $selId ?>">
                    <div class="mnc-cmt-write-body mnc-form">
                        <?php if ($currentUser !== null): ?>
                            <div style="font-size:12px;color:var(--mnc-muted);">Autor: <strong style="color:var(--mnc-text);"><?= $e((string)$currentUser['username']) ?></strong></div>
                        <?php else: ?>
                            <label class="mnc-field">
                                <span>Autor (Gast)</span>
                                <input type="text" name="comment_author" required maxlength="64" placeholder="Ihr Name" style="max-width:280px;">
                            </label>
                        <?php endif; ?>
                        <div class="mnc-field">
                            <textarea id="mnc-poll-comment-body" name="comment_body" rows="6" data-mnc-bbcode="1" aria-label="Kommentar schreiben" required maxlength="4000"></textarea>
                        </div>
                        <?php if ($captchaHtml !== ''): ?>
                            <?= $captchaHtml ?>
                        <?php endif; ?>
                    </div>
                    <div class="mnc-cmt-write-foot">
                        <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                        <button type="button" class="mnc-btn mnc-btn-primary" data-mnc-preview-for="mnc-poll-comment-body">Vorschau</button>
                        <button type="reset" class="mnc-btn">Zurücksetzen</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
