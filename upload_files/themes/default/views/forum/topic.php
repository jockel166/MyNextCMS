<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var array<string, mixed> $topic */
/** @var string $parentCategoryTitle */
/** @var array{id: int, title: string}|null $prevTopic */
/** @var array{id: int, title: string}|null $nextTopic */
/** @var list<array<string, mixed>> $similarTopics */
/** @var int $totalPosts */
/** @var int $pageOffset */
/** @var bool $canPostNewTopic */
/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}> $jumpTree */
/** @var list<array<string, mixed>> $posts */
/** @var array<string, mixed>|null $poll */
/** @var bool $canReply */
/** @var bool $canModerate */
/** @var int $editPostId */
/** @var string $quotePrefill */
/** @var list<array<string, mixed>> $moveTargets */
/** @var string $paginationHtml */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$topicId = (int)$topic['id'];
$boardId = (int)$topic['board_id'];
$viewerId = $currentUser !== null ? (int)$currentUser['id'] : 0;
$fAllowBb = isset($forumAllowBbcode) ? (bool)$forumAllowBbcode : true;
$fAllowSm = isset($forumAllowSmilies) ? (bool)$forumAllowSmilies : true;
$fAllowImg = isset($forumAllowImages) ? (bool)$forumAllowImages : true;
$fShowRank = isset($forumShowPostRank) ? (bool)$forumShowPostRank : true;
$fQuickReply = isset($forumQuickReply) ? (bool)$forumQuickReply : true;
$fQrOpen = ($forumQuickReplyState ?? 'open') !== 'closed';
$fTrashOn = !empty($forumTrashEnabled) && (int)($forumTrashBoardId ?? 0) > 0 && $boardId !== (int)($forumTrashBoardId ?? 0);
$postsTotal = (int)($totalPosts ?? count($posts));
$offsetBase = (int)($pageOffset ?? 0);
$isClosedTopic = !empty($topic['is_locked']) || !empty($topic['board_locked']);

$isEditMode = !empty($editModeFull) && is_array($editPost ?? null);
$heroKicker = $isEditMode
    ? 'FORUM · BEARBEITUNG'
    : (!empty($replyModeFull) ? 'FORUM · BEITRAG VERFASSEN' : 'FORUM · ' . (string)$topic['board_title']);
$heroTitle = $isEditMode
    ? 'Beitrag editieren'
    : (!empty($replyModeFull) ? 'Antwort erstellen in ' . (string)$topic['title'] : (string)$topic['title']);
$heroActiveTab = 'index';

$postIcons = [
    'post-thumb-up' => 'Daumen hoch',
    'post-question' => 'Frage',
    'post-smile' => 'Lächeln',
    'check-circle' => 'Erledigt / OK',
    'file-text' => 'Beitrag / Notiz',
    'post-lifebuoy' => 'Hilfe / Wichtig',
    'post-sad' => 'Traurig',
    'post-thumb-down' => 'Daumen runter',
    'alert-triangle' => 'Warnung',
    'post-grin' => 'Grinsen',
    'post-surprised' => 'Erstaunt',
    'x' => 'Fehler / Abbruch',
    'post-wink' => 'Zwinkern',
    'post-cake' => 'Geburtstag',
];
?>
<div class="mnc-f3-wrap" id="mncTopicWrap">
    <?php require __DIR__ . '/_header.php'; ?>
    <form id="mncLogoutInlineForm" method="post" action="index.php?route=logout" style="display:none;"></form>

    <?php if ($isEditMode): ?>
        <?php
        $ep = $editPost;
        $epId = (int)$ep['id'];
        $epReason = trim((string)($ep['edit_reason'] ?? ''));
        $epTitleDefault = !empty($editPostIsFirst) ? (string)$topic['title'] : ('Re: ' . (string)$topic['title']);
        $epAtts = is_array($editPostAttachments ?? null) ? $editPostAttachments : [];
        ?>
        <!-- Dedizierte 1:1 "Beitrag editieren"-Seite -->
        <div class="mnc-f3-crumb">
            <span>
                <a href="index.php?route=forum">Forenübersicht</a>
                &raquo; Beitrag editieren
            </span>
        </div>

        <section class="mnc-f3-compose">
            <div class="mnc-f3-compose-head">
                <h2 class="mnc-f3-compose-title">Beitrag editieren</h2>
            </div>

            <form method="post" action="index.php?route=forum-topic" enctype="multipart/form-data" class="mnc-f3-compose-form" onsubmit="var del=this.querySelector('input[name=delete_post]');if(del&&del.checked){return confirm('Diesen Beitrag wirklich endgültig löschen?');}">
                <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                <input type="hidden" name="post_id" value="<?= $epId ?>">
                <input type="hidden" name="post_action" value="edit_post">

                <table class="mnc-f3-compose-table">
                    <tbody>
                        <tr>
                            <th><label for="mncEditPostTitle">Titel</label></th>
                            <td>
                                <input type="text" id="mncEditPostTitle" name="<?= !empty($editPostIsFirst) ? 'edit_title' : 'reply_title' ?>" value="<?= $e($epTitleDefault) ?>" maxlength="200" class="mnc-f3-title-input">
                            </td>
                        </tr>
                        <tr>
                            <th>Icon</th>
                            <td>
                                <?php
                                $epCurIcon = \MyNextCMS\Models\Forum::sanitizePostIcon(
                                    (string)(($ep['icon'] ?? '') !== '' ? $ep['icon'] : (!empty($editPostIsFirst) ? ($topic['icon'] ?? '') : ''))
                                );
                                ?>
                                <div class="mnc-f3-icon-grid">
                                    <label class="mnc-f3-icon-opt">
                                        <input type="radio" name="post_icon" value="" <?= $epCurIcon === '' ? 'checked' : '' ?>>
                                        <span>kein</span>
                                    </label>
                                    <?php foreach ($postIcons as $ik => $il): ?>
                                        <label class="mnc-f3-icon-opt" title="<?= $e($il) ?>">
                                            <input type="radio" name="post_icon" value="<?= $e($ik) ?>" <?= $epCurIcon === $ik ? 'checked' : '' ?>>
                                            <span><?= Icons::svg($ik, 16) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="mnc-f3-compose-editor">
                    <textarea name="body" id="mnc-edit-post-body" rows="12"<?= $fAllowBb ? ' data-mnc-bbcode="1"' : '' ?> aria-label="Beitragstext" required maxlength="20000"><?= $e((string)$ep['body']) ?></textarea>

                    <div data-mnc-ed-tab-for="mnc-edit-post-body" data-mnc-ed-tab-label="Optionen">
                        <div class="mnc-f3-edit-opt-list">
                            <label class="mnc-f3-edit-opt-row">
                                <span class="mnc-f3-edit-opt-cb"><input type="checkbox" name="allow_bbcode" value="1" checked></span>
                                <span>BB-Code verwenden</span>
                            </label>
                            <label class="mnc-f3-edit-opt-row">
                                <span class="mnc-f3-edit-opt-cb"><input type="checkbox" name="allow_smilies" value="1" checked></span>
                                <span>Smilies verwenden</span>
                            </label>
                            <label class="mnc-f3-edit-opt-row">
                                <span class="mnc-f3-edit-opt-cb"><input type="checkbox" name="delete_post" value="1"></span>
                                <span>Beitrag löschen</span>
                            </label>
                            <?php if ($canModerate): ?>
                                <label class="mnc-f3-edit-opt-row is-danger">
                                    <span class="mnc-f3-edit-opt-cb"><input type="checkbox" name="hide_edit_message" value="1"></span>
                                    <span>Edit Message ausblenden</span>
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div data-mnc-ed-tab-for="mnc-edit-post-body" data-mnc-ed-tab-label="Dateianhang">
                        <div class="mnc-f3-attach-box">
                            <?php if ($epAtts !== []): ?>
                                <div style="margin-bottom:6px;font-size:11.5px;">
                                    <strong>Vorhandene Anhänge:</strong>
                                    <?php foreach ($epAtts as $ea): ?>
                                        <span style="margin-left:6px;"><?= $e((string)$ea['original_name']) ?> (<?= max(1, (int)round(((int)$ea['file_size']) / 1024)) ?> KB)</span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="attachment" class="mnc-f3-file-input">
                            <div class="mnc-f3-attach-hint">Erlaubt (max. 5 MB): png, jpg, jpeg, gif, webp, pdf, zip, txt</div>
                        </div>
                    </div>
                </div>

                <div class="mnc-f3-editreason-row">
                    <label for="mncEditReason">Bearbeitungsgrund</label>
                    <input type="text" id="mncEditReason" name="edit_reason" value="<?= $e($epReason !== '' ? $epReason : 'keine Angabe') ?>" maxlength="255" placeholder="keine Angabe" class="mnc-f3-editreason-input">
                </div>

                <div class="mnc-f3-compose-foot">
                    <button type="submit" class="mnc-f3-submit-btn">Speichern</button>
                    <button type="button" class="mnc-f3-submit-btn" data-mnc-preview-for="mnc-edit-post-body">Vorschau</button>
                    <a class="mnc-f3-submit-btn" href="index.php?route=forum-topic&amp;id=<?= $topicId ?>#post-<?= $epId ?>">Abbrechen</a>
                </div>
            </form>
        </section>

        <?php if (!empty($jumpTree)): ?>
            <?php
            $renderEditJumpOpts = static function (array $list, int $depth = 1) use (&$renderEditJumpOpts, $e): void {
                $prefix = str_repeat('- ', $depth);
                foreach ($list as $jb) {
                    echo '<option value="' . (int)$jb['id'] . '">' . $prefix . $e((string)$jb['title']) . '</option>';
                    if (!empty($jb['subboards']) && is_array($jb['subboards'])) {
                        $renderEditJumpOpts($jb['subboards'], $depth + 1);
                    }
                }
            };
            ?>
            <form method="get" action="index.php" class="mnc-f3-jump">
                <input type="hidden" name="route" value="forum-board">
                <label for="mncEditJump"><strong>Gehe zu:</strong></label>
                <select id="mncEditJump" name="id" onchange="if(this.value>0)this.form.submit();">
                    <option value="0" selected>Forenübersicht</option>
                    <?php foreach ($jumpTree as $grp): ?>
                        <?php if ($grp['boards'] !== []): ?>
                            <optgroup label="<?= $e((string)$grp['category']['title']) ?>">
                                <?php $renderEditJumpOpts($grp['boards'], 1); ?>
                            </optgroup>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
            </form>
        <?php endif; ?>

        <?php require __DIR__ . '/_footer_stats.php'; ?>
    <?php elseif (!empty($replyModeFull)): ?>
        <!-- Dedizierte 1:1 "Antwort erstellen"-Ansicht -->
        <div class="mnc-f3-crumb">
            <span>
                <a href="index.php?route=forum">Forenübersicht</a>
                <?php if (!empty($parentCategoryTitle)): ?>&raquo; <?= $e((string)$parentCategoryTitle) ?><?php endif; ?>
                &raquo; <a href="index.php?route=forum-board&amp;id=<?= $boardId ?>"><?= $e((string)$topic['board_title']) ?></a>
                &raquo; <a href="index.php?route=forum-topic&amp;id=<?= $topicId ?>"><?= $e((string)$topic['title']) ?></a>
                &raquo; Antwort erstellen
            </span>
        </div>

        <section class="mnc-f3-compose">
            <div class="mnc-f3-compose-head">
                <h2 class="mnc-f3-compose-title">Antwort erstellen in <?= $e((string)$topic['title']) ?></h2>
            </div>
            <form method="post" action="index.php?route=forum-topic" enctype="multipart/form-data" class="mnc-f3-compose-form" onsubmit="var del=this.querySelector('input[name=delete_post]');if(del&&del.checked){return confirm('Diesen Beitrag wirklich endgültig löschen?');}">
                <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                <input type="hidden" name="post_action" value="reply">
                <table class="mnc-f3-compose-table">
                    <tbody>
                        <tr>
                            <th>Benutzer</th>
                            <td>
                                <strong class="mnc-f3-compose-user"><?= $e((string)($currentUser['username'] ?? '')) ?></strong>
                                <span class="mnc-f3-compose-logout">
                                    [ <button type="submit" form="mncLogoutInlineForm" class="mnc-f3-logout-link">ausloggen</button> ]
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Titel</th>
                            <td><input type="text" name="reply_title" value="RE: <?= $e((string)$topic['title']) ?>" class="mnc-f3-title-input"></td>
                        </tr>
                        <tr>
                            <th>Icon</th>
                            <td>
                                <div class="mnc-f3-icon-grid">
                                    <label class="mnc-f3-icon-opt">
                                        <input type="radio" name="post_icon" value="" checked>
                                        <span>kein</span>
                                    </label>
                                    <?php foreach ($postIcons as $ik => $il): ?>
                                        <label class="mnc-f3-icon-opt" title="<?= $e($il) ?>">
                                            <input type="radio" name="post_icon" value="<?= $e($ik) ?>">
                                            <span><?= Icons::svg($ik, 16) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div class="mnc-f3-compose-editor">
                    <textarea name="body" id="mnc-reply-body" rows="10"<?= $fAllowBb ? ' data-mnc-bbcode="1"' : '' ?> aria-label="Antworttext" required maxlength="20000"><?= $e($quotePrefill) ?></textarea>
                    <div data-mnc-ed-tab-for="mnc-reply-body" data-mnc-ed-tab-label="Optionen">
                        <div class="mnc-f3-opt-list">
                            <label class="mnc-f3-opt-item">
                                <input type="checkbox" name="subscribe_topic" value="1" <?= !empty($isFavorite) ? 'checked' : '' ?>>
                                <span>per E-Mail über Antworten benachrichtigen</span>
                            </label>
                            <label class="mnc-f3-opt-item">
                                <input type="checkbox" name="allow_bbcode" value="1" checked>
                                <span>BB-Code verwenden</span>
                            </label>
                            <label class="mnc-f3-opt-item">
                                <input type="checkbox" name="allow_smilies" value="1" checked>
                                <span>Smilies verwenden</span>
                            </label>
                        </div>
                    </div>
                    <div data-mnc-ed-tab-for="mnc-reply-body" data-mnc-ed-tab-label="Dateianhang">
                        <div class="mnc-f3-attach-box">
                            <input type="file" name="attachment" class="mnc-f3-file-input">
                            <div class="mnc-f3-attach-hint">Erlaubt (max. 5 MB): png, jpg, jpeg, gif, webp, pdf, zip, txt</div>
                        </div>
                    </div>
                </div>
                <div class="mnc-f3-compose-foot">
                    <button type="submit" class="mnc-f3-submit-btn">Speichern</button>
                    <button type="button" class="mnc-f3-submit-btn" data-mnc-preview-for="mnc-reply-body">Vorschau</button>
                </div>
            </form>
        </section>

        <!-- Bisherige Beiträge in diesem Thema (geschlossene 1:1 Karte) -->
        <section class="mnc-f3-compose">
            <div class="mnc-f3-compose-head">
                <h2 class="mnc-f3-compose-title">Bisherige Beiträge in diesem Thema</h2>
            </div>
            <table class="mnc-f3-prevposts-table">
                <tbody>
                <?php foreach (array_slice(array_reverse($posts), 0, 8) as $rp): ?>
                    <tr>
                        <td class="mnc-f3-prevposts-author">
                            <strong><?= $e((string)($rp['user_username'] ?: $rp['author_name'])) ?></strong>
                            <div class="mnc-muted" style="font-size:10.5px;margin-top:2px;"><?= $e(date('d.m.Y - H:i', (int)$rp['created_at'])) ?></div>
                        </td>
                        <td class="mnc-f3-prevposts-body"><?= Bbcode::toHtml((string)$rp['body'], $fAllowBb, $fAllowSm, $fAllowImg) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <?php if (!empty($jumpTree)): ?>
            <?php
            $renderReplyJumpOpts = static function (array $list, int $depth = 1) use (&$renderReplyJumpOpts, $boardId, $e): void {
                $prefix = str_repeat('- ', $depth);
                foreach ($list as $jb) {
                    $sel = (int)$jb['id'] === $boardId ? ' selected' : '';
                    echo '<option value="' . (int)$jb['id'] . '"' . $sel . '>' . $prefix . $e((string)$jb['title']) . '</option>';
                    if (!empty($jb['subboards']) && is_array($jb['subboards'])) {
                        $renderReplyJumpOpts($jb['subboards'], $depth + 1);
                    }
                }
            };
            ?>
            <form method="get" action="index.php" class="mnc-f3-jump">
                <input type="hidden" name="route" value="forum-board">
                <label for="mncReplyJump"><strong>Gehe zu:</strong></label>
                <select id="mncReplyJump" name="id" onchange="if(this.value>0)this.form.submit();">
                    <option value="0">Forenübersicht</option>
                    <?php foreach ($jumpTree as $grp): ?>
                        <?php if ($grp['boards'] !== []): ?>
                            <optgroup label="<?= $e((string)$grp['category']['title']) ?>">
                                <?php $renderReplyJumpOpts($grp['boards'], 1); ?>
                            </optgroup>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
            </form>
        <?php endif; ?>

        <?php require __DIR__ . '/_footer_stats.php'; ?>
    <?php else: ?>

    <!-- Breadcrumb + grüne Buttons "+ Neues Thema" & "Antworten" -->
    <div class="mnc-f3-crumb">
        <span>
            <a href="index.php?route=forum">Forenübersicht</a>
            <?php if (!empty($parentCategoryTitle)): ?>
                &raquo; <?= $e((string)$parentCategoryTitle) ?>
            <?php endif; ?>
            &raquo; <a href="index.php?route=forum-board&amp;id=<?= $boardId ?>"><?= $e((string)$topic['board_title']) ?></a>
            &raquo; <?= $e((string)$topic['title']) ?>
        </span>
        <span style="display:inline-flex;gap:6px;flex-wrap:wrap;">
            <?php if (!empty($canPostNewTopic)): ?>
                <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=forum-new-topic&amp;board=<?= $boardId ?>" style="border-radius:999px;padding:3px 11px;">+ Neues Thema</a>
            <?php endif; ?>
            <?php if ($canReply): ?>
                <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=forum-topic&amp;id=<?= $topicId ?>&amp;reply_mode=full" style="border-radius:999px;padding:3px 11px;">&crarr; Antworten</a>
            <?php endif; ?>
        </span>
    </div>

    <!-- Vorheriges / Nächstes Thema Balken -->
    <div class="mnc-f3-prevnext">
        <span style="display:inline-flex;gap:12px;flex-wrap:wrap;">
            <?php if (is_array($prevTopic ?? null)): ?>
                <a href="index.php?route=forum-topic&amp;id=<?= (int)$prevTopic['id'] ?>" title="<?= $e((string)$prevTopic['title']) ?>">vorheriges Thema</a>
            <?php else: ?>
                <span class="mnc-muted" style="font-weight:500;">vorheriges Thema</span>
            <?php endif; ?>
            <?php if (is_array($nextTopic ?? null)): ?>
                <a href="index.php?route=forum-topic&amp;id=<?= (int)$nextTopic['id'] ?>" title="<?= $e((string)$nextTopic['title']) ?>">nächstes Thema</a>
            <?php else: ?>
                <span class="mnc-muted" style="font-weight:500;">nächstes Thema</span>
            <?php endif; ?>
        </span>
        <span style="display:inline-flex;gap:5px;align-items:center;">
            <?php if (!empty($topic['is_solved'])): ?><span class="mnc-f3-tag">&check; Erledigt</span><?php endif; ?>
            <?php if (!empty($topic['is_pinned'])): ?><span class="mnc-f3-tag">Fixiert</span><?php endif; ?>
            <?php if ($isClosedTopic): ?><span class="mnc-f3-tag is-lock"><?= Icons::svg('lock', 11) ?> Geschlossen</span><?php endif; ?>
        </span>
    </div>

    <!-- Statuszeile: X Beiträge in diesem Thema (offen/geschlossen) + Seiten -->
    <div class="mnc-f3-topic-subbar">
        <span>
            <?= $postsTotal ?> <?= $postsTotal === 1 ? 'Beitrag' : 'Beiträge' ?> in diesem Thema
            (<?= $isClosedTopic ? 'geschlossen' : 'offen' ?>)
        </span>
        <div>
            <?php if ($paginationHtml !== ''): ?>
                <?= $paginationHtml ?>
            <?php else: ?>
                <span class="mnc-classic-pages"><strong>Seiten</strong> (1): <span class="mnc-page-cur-wrap">(<span class="mnc-page-cur">1</span>)</span></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Umfrage im Thema -->
    <?php if ($poll !== null): ?>
        <?php
        $pollMinRole = (string)($poll['min_role'] ?? 'user') ?: 'user';
        $pollClosed = !empty($poll['ends_at']) && (int)$poll['ends_at'] <= time();
        $canVotePoll = $viewerId > 0 && !$pollClosed && ($pollMinRole === 'guest' || (isset($auth) && $auth->hasMinRole($pollMinRole)));
        $hidePollResults = !empty($poll['hide_results']) && !$pollClosed && !$canModerate;
        $showNonVoters = !empty($poll['show_results_nonvoters']);
        ?>
        <section class="mnc-f3-cat mnc-forum-poll">
            <div class="mnc-f3-cat-head">
                <div class="mnc-f3-cat-left">
                    <?= Icons::svg('forum-topic-poll', 18) ?>
                    <h2 class="mnc-f3-cat-title">Umfrage: <?= $e((string)$poll['question']) ?></h2>
                </div>
                <div class="mnc-f3-cat-stats"><?= (int)$poll['total_votes'] ?> Stimmen</div>
            </div>
            <div style="padding:10px 12px;">
                <?php if ($canVotePoll && empty($poll['has_voted'])): ?>
                    <form method="post" action="index.php?route=forum-vote" class="mnc-form">
                        <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                        <input type="hidden" name="poll_id" value="<?= (int)$poll['id'] ?>">
                        <?php $inputType = !empty($poll['allow_multiple']) ? 'checkbox' : 'radio'; ?>
                        <?php foreach ($poll['options'] as $opt): ?>
                            <label class="mnc-checkbox">
                                <input type="<?= $inputType ?>" name="option_ids[]" value="<?= (int)$opt['id'] ?>">
                                <span><?= $e((string)$opt['label']) ?></span>
                            </label>
                        <?php endforeach; ?>
                        <div><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Abstimmen</button></div>
                    </form>
                <?php elseif ($hidePollResults): ?>
                    <p class="mnc-muted" style="margin:0;font-size:0.82rem;">Das Umfrage-Ergebnis bleibt bis zum Schließen der Abstimmung verborgen. (Stimmen bisher: <?= (int)$poll['total_votes'] ?>)</p>
                <?php elseif (!$canVotePoll && empty($poll['has_voted']) && !$pollClosed && !$showNonVoters && !$canModerate): ?>
                    <p class="mnc-muted" style="margin:0;font-size:0.82rem;">Bitte melden Sie sich mit dem erforderlichen Benutzerstatus an, um abzustimmen und das Ergebnis zu sehen.</p>
                <?php else: ?>
                    <?php $totalV = max(1, (int)$poll['total_votes']); ?>
                    <?php foreach ($poll['options'] as $opt): ?>
                        <?php $pct = (int)round(((int)$opt['votes_count'] / $totalV) * 100); ?>
                        <div class="mnc-poll-row">
                            <div style="display:flex;justify-content:space-between;font-size:0.84rem;">
                                <span><?= $e((string)$opt['label']) ?></span>
                                <strong><?= (int)$opt['votes_count'] ?> (<?= $pct ?> %)</strong>
                            </div>
                            <div class="mnc-poll-bar"><div class="mnc-poll-fill" style="width:<?= $pct ?>%"></div></div>
                        </div>
                    <?php endforeach; ?>
                    <p class="mnc-muted" style="margin:0.45rem 0 0;font-size:0.78rem;">Stimmen gesamt: <?= (int)$poll['total_votes'] ?></p>
                <?php endif; ?>
            </div>
        </section>
    <?php elseif ($viewerId > 0 && ($viewerId === (int)$topic['author_id'] || $canModerate) && (!$isClosedTopic || $canModerate)): ?>
        <!-- Klappbarer Balken "[+] Umfrage zu diesem Thema hinzufügen" (1:1) -->
        <section class="mnc-f3-addpoll">
            <details>
                <summary class="mnc-f3-addpoll-bar">
                    <span class="mnc-f3-addpoll-ico" aria-hidden="true">+</span>
                    <span>Umfrage zu diesem Thema hinzufügen</span>
                </summary>
                <form method="post" action="index.php?route=forum-topic" class="mnc-f3-addpoll-body">
                    <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                    <input type="hidden" name="post_action" value="add_poll">
                    <table class="mnc-f3-poll-table">
                        <tbody>
                            <tr>
                                <th><label for="mncTopicPollQ">Umfrage-Frage</label></th>
                                <td>
                                    <input type="text" id="mncTopicPollQ" name="poll_question" maxlength="255" placeholder="Optional: Frage für die Umfrage eingeben" class="mnc-f3-poll-qinput">
                                </td>
                            </tr>
                            <tr>
                                <th>
                                    Antworten
                                    <div class="mnc-f3-poll-hint">Mindestens 2, maximal 15 Antworten.</div>
                                </th>
                                <td>
                                    <div class="mnc-f3-poll-opts" id="mncTopicPollOptList">
                                        <?php for ($ti = 1; $ti <= 4; $ti++): ?>
                                            <div class="mnc-f3-poll-opt-line">
                                                <label for="mncTopicPollOpt<?= $ti ?>">Antwort <?= $ti ?>:</label>
                                                <input type="text" id="mncTopicPollOpt<?= $ti ?>" name="poll_option_items[]" maxlength="160">
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                    <button type="button" class="mnc-f3-poll-addbtn" id="mncTopicAddPollOptBtn">+ Weitere Antwort</button>
                                </td>
                            </tr>
                            <tr>
                                <th>Abstimmungs-Optionen</th>
                                <td>
                                    <div class="mnc-f3-poll-status-row">
                                        <label for="mncTopicPollRole">Abstimmen ab Status:</label>
                                        <select id="mncTopicPollRole" name="poll_min_role" class="mnc-f3-poll-select">
                                            <option value="guest">Gast</option>
                                            <option value="user" selected>Benutzer</option>
                                            <option value="junior">Junior-Mitglied</option>
                                            <option value="member">Mitglied</option>
                                            <option value="vip">V.I.P.</option>
                                            <option value="mod">Moderator</option>
                                            <option value="smod">Super-Moderator</option>
                                            <option value="admin">Administrator</option>
                                        </select>
                                    </div>
                                    <div class="mnc-f3-poll-checks">
                                        <label class="mnc-f3-opt-item">
                                            <input type="checkbox" name="poll_multiple" value="1">
                                            <span>Mehrfachauswahl erlauben</span>
                                        </label>
                                        <label class="mnc-f3-opt-item">
                                            <input type="checkbox" name="poll_hide_results" value="1">
                                            <span>Ergebnis bis zum Schließen verstecken</span>
                                        </label>
                                        <label class="mnc-f3-opt-item">
                                            <input type="checkbox" name="poll_show_nonvoters" value="1">
                                            <span>Ergebnis auch für Nicht-Stimmberechtigte anzeigen</span>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="mnc-f3-addpoll-foot">
                        <button type="submit" class="mnc-f3-submit-btn">Umfrage speichern</button>
                    </div>
                </form>
            </details>
            <script>
            (function () {
                var btn = document.getElementById('mncTopicAddPollOptBtn');
                var list = document.getElementById('mncTopicPollOptList');
                if (!btn || !list) return;
                btn.addEventListener('click', function () {
                    var cnt = list.querySelectorAll('.mnc-f3-poll-opt-line').length;
                    if (cnt >= 15) { btn.style.display = 'none'; return; }
                    var n = cnt + 1;
                    var row = document.createElement('div');
                    row.className = 'mnc-f3-poll-opt-line';
                    var lbl = document.createElement('label');
                    lbl.setAttribute('for', 'mncTopicPollOpt' + n);
                    lbl.textContent = 'Antwort ' + n + ':';
                    var inp = document.createElement('input');
                    inp.type = 'text';
                    inp.id = 'mncTopicPollOpt' + n;
                    inp.name = 'poll_option_items[]';
                    inp.maxLength = 160;
                    row.appendChild(lbl);
                    row.appendChild(inp);
                    list.appendChild(row);
                    if (n >= 15) btn.style.display = 'none';
                });
            })();
            </script>
        </section>
    <?php endif; ?>

    <!-- Beitrags-Rahmen mit Kopfzeile "Autor | Beitrag" + Moderieren & Favorit -->
    <section class="mnc-f3-posts-frame">
        <div class="mnc-f3-posts-head">
            <div class="mnc-f3-posts-head-l">Autor</div>
            <div class="mnc-f3-posts-head-r">
                <span>Beitrag</span>
                <span style="display:inline-flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <?php if ($canModerate): ?>
                        <a class="mnc-f3-head-pill" href="#mncTopicMod"><?= Icons::svg('shield', 13) ?> Moderieren</a>
                    <?php endif; ?>
                    <?php if ($viewerId > 0): ?>
                        <form method="post" action="index.php?route=forum-topic" class="mnc-nav-inline-form">
                            <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                            <input type="hidden" name="post_action" value="toggle_favorite">
                            <button type="submit" class="mnc-f3-head-pill">
                                <?= Icons::svg('star', 13) ?> <?= !empty($isFavorite) ? 'Abonniert' : 'Favorit' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <?php $onlineCutoff = time() - 900; ?>
        <?php foreach ($posts as $idx => $post): ?>
            <?php
            $pid = (int)$post['id'];
            $aid = (int)$post['author_id'];
            $postNumber = $offsetBase + $idx + 1;
            $displayName = (string)($post['user_username'] ?: $post['author_name']);
            $roleSlug = (string)($post['user_role_slug'] ?: 'user');
            $isMain = !empty($post['user_is_main_admin']);
            $init = mb_strtoupper(mb_substr($displayName, 0, 1));
            $canEditThis = $viewerId > 0 && ($viewerId === $aid || $canModerate);
            $authorOnline = $aid > 0 && empty($post['user_is_ghost']) && (int)($post['user_last_activity'] ?? 0) >= $onlineCutoff;
            $regionStr = trim((string)($post['user_region'] ?? ''));
            $countryStr = trim((string)($post['user_country'] ?? ''));
            $authorOrigin = $regionStr !== '' ? $regionStr : $countryStr;
            $authorHomepage = trim((string)($post['user_homepage'] ?? ''));
            $sigImg = trim((string)($post['user_sig_image'] ?? ''));
            $authorRank = ($fShowRank && is_array($post['author_rank'] ?? null)) ? $post['author_rank'] : null;
            ?>
            <article class="mnc-f3-post mnc-forum-post" id="post-<?= $pid ?>">
                <header class="mnc-f3-post-topbar">
                    <div class="mnc-f3-post-topbar-author">
                        <span class="mnc-f3-post-status-ico" title="<?= $authorOnline ? 'Online' : 'Offline' ?>">
                            <?= Icons::svg($authorOnline ? 'user-online' : 'user-offline', 14) ?>
                        </span>
                        <span class="mnc-f3-post-author-name">
                            <?= $statusColors->renderUsername($displayName, $roleSlug, 'body', $aid > 0 ? 'index.php?route=profile&id=' . $aid : null, $isMain) ?>
                        </span>
                    </div>
                    <div class="mnc-f3-post-topbar-main">
                        <span class="mnc-f3-post-title">
                            <?php if ($postNumber === 1): ?>
                                <?php if (!empty($topic['prefix_label'])): ?>
                                    <span class="mnc-forum-prefix" style="background:#<?= $e($topic['prefix_color'] ?: '147a42') ?>"><?= $e((string)$topic['prefix_label']) ?></span>
                                <?php endif; ?>
                                <span><?= $e((string)$topic['title']) ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="mnc-f3-post-actions">
                            <?php if ($canEditThis): ?>
                                <a class="mnc-f3-act-pill" href="index.php?route=forum-topic&amp;id=<?= $topicId ?>&amp;edit_post=<?= $pid ?>"><?= Icons::svg('edit', 12) ?> Bearbeiten</a>
                            <?php endif; ?>
                            <?php if ($canReply): ?>
                                <a class="mnc-f3-act-pill" href="index.php?route=forum-topic&amp;id=<?= $topicId ?>&amp;reply_mode=full&amp;quote=<?= $pid ?>"><?= Icons::svg('quote-bubble', 12) ?> Zitieren</a>
                                <button type="button" class="mnc-f3-act-pill mnc-multiquote-btn" data-author="<?= $e($displayName) ?>" data-body="<?= $e(mb_substr(trim((string)$post['body']), 0, 1200)) ?>" title="Beitrag für Mehrfach-Zitat vormerken"><?= Icons::svg('quote-add', 12) ?> Zitat</button>
                            <?php endif; ?>
                            <?php if (!empty($forumThanksEnabled) && $viewerId > 0 && $viewerId !== $aid): ?>
                                <form method="post" action="index.php?route=forum-topic" class="mnc-nav-inline-form">
                                    <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                                    <input type="hidden" name="post_id" value="<?= $pid ?>">
                                    <input type="hidden" name="post_action" value="toggle_thanks">
                                    <button type="submit" class="mnc-f3-act-pill"><?= Icons::svg('heart', 11) ?> Bedanken (<?= count(($thanksByPost ?? [])[$pid] ?? []) ?>)</button>
                                </form>
                            <?php endif; ?>
                            <a href="#post-<?= $pid ?>" class="mnc-f3-act-pill" title="Direktlink zu Beitrag #<?= $postNumber ?>">Post Nr.: <?= $postNumber ?></a>
                        </span>
                    </div>
                </header>

                <aside class="mnc-f3-post-author">
                    <?php if (!empty($post['user_avatar'])): ?>
                        <img class="mnc-avatar mnc-avatar-sm mnc-f3-post-av" src="<?= $e((string)$post['user_avatar']) ?>" alt="">
                    <?php else: ?>
                        <span class="mnc-f3-post-av is-placeholder" aria-hidden="true">
                            <svg viewBox="0 0 64 64" width="60" height="60" aria-hidden="true">
                                <circle cx="32" cy="23" r="13" fill="#cfd8dc" stroke="#b0bec5" stroke-width="1.5"/>
                                <path d="M12 56c2-13 10-19 20-19s18 6 20 19z" fill="#cfd8dc" stroke="#b0bec5" stroke-width="1.5"/>
                            </svg>
                        </span>
                    <?php endif; ?>
                    <?= $statusColors->renderRoleBadge($roleSlug, $isMain) ?>
                    <div class="mnc-f3-author-rankline">
                        <?= (int)$post['author_posts_count'] ?> Beiträge<?php if ($authorRank !== null): ?> - <?= $e((string)$authorRank['title']) ?><?php endif; ?>
                    </div>
                    <?php if ($authorRank !== null && !empty($authorRank['image_path'])): ?>
                        <img src="<?= $e((string)$authorRank['image_path']) ?>" alt="" class="mnc-f3-rank-stars">
                    <?php endif; ?>
                    <?php if ($authorOrigin !== ''): ?>
                        <?php $postFlag = \MyNextCMS\Services\Flags::forUser($post, 18); ?>
                        <div class="mnc-muted" style="font-size:0.71rem;margin-top:3px;display:inline-flex;align-items:center;gap:4px;"><?= $postFlag ?><span><?= $e($authorOrigin) ?></span></div>
                    <?php endif; ?>
                </aside>

                <div class="mnc-f3-post-main">
                    <div class="mnc-f3-post-body">
                        <?php if ($editPostId === $pid && $canEditThis): ?>
                            <form method="post" action="index.php?route=forum-topic" class="mnc-form">
                                <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                                <input type="hidden" name="post_id" value="<?= $pid ?>">
                                <input type="hidden" name="post_action" value="edit_post">
                                <textarea name="body" rows="6" data-mnc-bbcode="1" required><?= $e((string)$post['body']) ?></textarea>
                                <div class="mnc-form-actions">
                                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Änderung speichern</button>
                                    <a class="mnc-btn mnc-btn-sm" href="index.php?route=forum-topic&amp;id=<?= $topicId ?>#post-<?= $pid ?>">Abbrechen</a>
                                    <?php if ($canModerate): ?>
                                        <button type="submit" form="mncDelPostForm<?= $pid ?>" class="mnc-btn mnc-btn-danger mnc-btn-sm" style="margin-left:auto;">Beitrag löschen</button>
                                    <?php endif; ?>
                                </div>
                            </form>
                            <?php if ($canModerate): ?>
                                <form id="mncDelPostForm<?= $pid ?>" method="post" action="index.php?route=forum-mod" style="display:none;">
                                    <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                                    <input type="hidden" name="post_id" value="<?= $pid ?>">
                                    <input type="hidden" name="mod_action" value="delete_post">
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <?= Bbcode::toHtml((string)$post['body'], $fAllowBb, $fAllowSm, $fAllowImg) ?>
                            <?php $atts = $postAttachments[$pid] ?? []; ?>
                            <?php if ($atts !== []): ?>
                                <div class="mnc-post-attachments">
                                    <?php foreach ($atts as $att): ?>
                                        <?php $attPath = 'uploads/attachments/' . (string)$att['stored_name']; ?>
                                        <?php if (!empty($att['is_image'])): ?>
                                            <a href="<?= $e($attPath) ?>" data-mnc-lightbox="1" class="mnc-post-att-img" title="<?= $e((string)$att['original_name']) ?>">
                                                <img src="<?= $e($attPath) ?>" alt="<?= $e((string)$att['original_name']) ?>" loading="lazy">
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= $e($attPath) ?>" download="<?= $e((string)$att['original_name']) ?>" class="mnc-btn mnc-btn-sm">
                                                <?= Icons::svg('download', 14) ?> <?= $e((string)$att['original_name']) ?> (<?= max(1, (int)round(((int)$att['file_size']) / 1024)) ?> KB)
                                            </a>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <?php $postThanks = !empty($forumThanksEnabled) ? (($thanksByPost ?? [])[$pid] ?? []) : []; ?>
                            <?php if ($postThanks !== []): ?>
                                <div class="mnc-f3-thanks">
                                    <strong><?= Icons::svg('heart', 13) ?> Bedankt (<?= count($postThanks) ?>):</strong>
                                    <?php
                                    $tLinks = [];
                                    foreach ($postThanks as $th) {
                                        $tLinks[] = $statusColors->renderUsername(
                                            (string)$th['username'],
                                            (string)($th['role_slug'] ?: 'user'),
                                            'body',
                                            'index.php?route=profile&id=' . (int)$th['user_id'],
                                            !empty($th['is_main_admin'])
                                        );
                                    }
                                    echo implode(', ', $tLinks);
                                    ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($post['user_signature'])): ?>
                                <?php
                                $pSigRaw = (string)($post['user_signature'] ?? '');
                                $pSigImgHtml = $sigImg !== '' ? '<img src="' . $e($sigImg) . '" alt="Signatur" class="mnc-f3-sig-img">' : '';
                                $pSigWork = stripos($pSigRaw, '[SIGPIC]') !== false
                                    ? str_ireplace('[SIGPIC]', '%%MNC_SIGPIC%%', $pSigRaw)
                                    : $pSigRaw;
                                $pSigOut = Bbcode::toHtml($pSigWork);
                                if (str_contains($pSigOut, '%%MNC_SIGPIC%%')) {
                                    $pSigOut = str_replace('%%MNC_SIGPIC%%', $pSigImgHtml, $pSigOut);
                                }
                                ?>
                                <div class="mnc-forum-sig"><?= $pSigOut ?></div>
                            <?php endif; ?>
                            <?php if ((int)($post['edited_at'] ?? 0) > 0): ?>
                                <?php
                                $edCount = max(1, (int)($post['edit_count'] ?? 1));
                                $edBy = trim((string)($post['editor_username'] ?? ''));
                                if ($edBy === '') {
                                    $edBy = $displayName;
                                }
                                $edReasonText = trim((string)($post['edit_reason'] ?? ''));
                                ?>
                                <div class="mnc-f3-editnote">
                                    Dieser Beitrag wurde <?= $edCount ?> mal editiert, zuletzt von <?= $e($edBy) ?> am <?= $e(date('d.m.Y - H:i', (int)$post['edited_at'])) ?>.
                                </div>
                                <div class="mnc-f3-editbox">
                                    <span class="mnc-f3-editbox-ico"><?= Icons::svg('edit', 14) ?></span>
                                    <div>
                                        <strong>Bearbeitungsgrund:</strong>
                                        <div class="mnc-f3-editbox-reason"><?= $e($edReasonText !== '' ? $edReasonText : 'keine Angabe') ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <footer class="mnc-f3-post-foot">
                    <span class="mnc-f3-post-foot-date">
                        Verfasst am <?= $e(date('d.m.Y - H:i', (int)$post['created_at'])) ?>
                    </span>
                    <div class="mnc-f3-post-foot-right">
                        <span class="mnc-f3-post-foot-icons">
                            <?php if ($canModerate): ?>
                                <span title="IP-Hash: <?= $e(mb_substr((string)($post['ip_hash'] ?? ''), 0, 14)) ?>…" style="cursor:help;"><?= Icons::svg('ip-info', 16) ?></span>
                            <?php endif; ?>
                            <?php if ($aid > 0): ?>
                                <a class="mnc-f3-qpill" style="padding:1px 8px;font-size:0.71rem;" href="index.php?route=profile&amp;id=<?= $aid ?>" title="Benutzer-Info &amp; Profil"><?= Icons::svg('info', 13) ?> Info</a>
                                <a href="index.php?route=forum-search&amp;q=<?= urlencode($displayName) ?>" title="Beiträge von <?= $e($displayName) ?> suchen"><?= Icons::svg('file-text', 15) ?></a>
                                <a href="index.php?route=profile&amp;id=<?= $aid ?>" title="Profil von <?= $e($displayName) ?>"><?= Icons::svg('user-card', 16) ?></a>
                                <?php if (!empty($post['user_email_visible']) && $viewerId > 0 && trim((string)($post['user_email'] ?? '')) !== ''): ?>
                                    <a href="mailto:<?= $e((string)$post['user_email']) ?>" title="E-Mail an <?= $e($displayName) ?> senden"><?= Icons::svg('mail', 15) ?></a>
                                <?php elseif (!empty($post['user_email_visible'])): ?>
                                    <a href="index.php?route=profile&amp;id=<?= $aid ?>#kontakt" title="E-Mail / Kontakt von <?= $e($displayName) ?>"><?= Icons::svg('mail', 15) ?></a>
                                <?php endif; ?>
                                <?php if ($viewerId > 0 && $viewerId !== $aid): ?>
                                    <?php if (($post['user_pm_allow'] ?? 'all') !== 'none'): ?>
                                        <a href="index.php?route=pm-compose&amp;to=<?= urlencode($displayName) ?>" title="Private Nachricht an <?= $e($displayName) ?>"><?= Icons::svg('mail-gold', 15) ?></a>
                                    <?php endif; ?>
                                    <a href="index.php?route=profile&amp;id=<?= $aid ?>#kontakt" title="<?= $e($displayName) ?> als Freund hinzufügen"><?= Icons::svg('user-plus', 16) ?></a>
                                <?php endif; ?>
                                <?php if (!empty($post['user_pgb_enabled'])): ?>
                                    <a href="index.php?route=profile&amp;id=<?= $aid ?>#profile-gb" title="Profil-Gästebuch von <?= $e($displayName) ?>"><?= Icons::svg('book', 15) ?></a>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($authorHomepage !== '' && preg_match('#^https?://#i', $authorHomepage)): ?>
                                <a href="<?= $e($authorHomepage) ?>" target="_blank" rel="noopener noreferrer" title="Homepage: <?= $e($authorHomepage) ?>"><?= Icons::svg('home', 16) ?></a>
                            <?php elseif ($aid > 0): ?>
                                <span class="mnc-mem-ico-off" title="Keine Homepage hinterlegt"><?= Icons::svg('home', 16) ?></span>
                            <?php endif; ?>
                            <?php $uDisc = trim((string)($post['user_discord'] ?? '')); ?>
                            <?php if ($uDisc !== ''): ?>
                                <a href="index.php?route=profile&amp;id=<?= $aid ?>#kontakt" title="Discord: <?= $e($uDisc) ?>"><?= Icons::svg('discord', 16) ?></a>
                            <?php elseif ($aid > 0): ?>
                                <span class="mnc-mem-ico-off" title="Kein Discord hinterlegt"><?= Icons::svg('discord', 16) ?></span>
                            <?php endif; ?>
                            <?php $uMsg = trim((string)($post['user_messenger'] ?? '')); ?>
                            <?php if ($uMsg !== ''): ?>
                                <a href="index.php?route=profile&amp;id=<?= $aid ?>#kontakt" title="Facebook Messenger: <?= $e($uMsg) ?>"><?= Icons::svg('messenger', 16) ?></a>
                            <?php elseif ($aid > 0): ?>
                                <span class="mnc-mem-ico-off" title="Kein Messenger hinterlegt"><?= Icons::svg('messenger', 16) ?></span>
                            <?php endif; ?>
                            <?php $uWa = trim((string)($post['user_whatsapp'] ?? '')); ?>
                            <?php if ($uWa !== ''): ?>
                                <a href="index.php?route=profile&amp;id=<?= $aid ?>#kontakt" title="WhatsApp: <?= $e($uWa) ?>"><?= Icons::svg('whatsapp', 16) ?></a>
                            <?php elseif ($aid > 0): ?>
                                <span class="mnc-mem-ico-off" title="Kein WhatsApp hinterlegt"><?= Icons::svg('whatsapp', 16) ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="mnc-f3-post-foot-end">
                            <?php if ($viewerId > 0 && $viewerId !== $aid): ?>
                                <details style="display:inline-block;position:relative;">
                                    <summary style="list-style:none;cursor:pointer;color:var(--mnc-primary);font-weight:600;" title="Beitrag melden"><?= Icons::svg('alert-triangle', 14) ?></summary>
                                    <form method="post" action="index.php?route=forum-topic" class="mnc-card" style="position:absolute;right:0;bottom:100%;z-index:30;min-width:240px;padding:0.65rem;margin-bottom:0.25rem;">
                                        <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                                        <input type="hidden" name="post_id" value="<?= $pid ?>">
                                        <input type="hidden" name="post_action" value="report_post">
                                        <input type="text" name="reason" required maxlength="240" placeholder="Grund der Meldung..." style="width:100%;margin-bottom:0.4rem;">
                                        <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">An Team melden</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                            <a href="#top" title="Seitenanfang"><?= Icons::svg('arrow-up', 13) ?></a>
                        </span>
                    </div>
                </footer>
            </article>
        <?php endforeach; ?>
    </section>

    <?php if (!empty($isTreeView) && !empty($treePosts) && is_array($treePosts)): ?>
        <!-- Baumstruktur-Beitragsübersicht (1:1) -->
        <section class="mnc-f3-info-card mnc-f3-tree-card">
            <div class="mnc-f3-info-head">
                <h2 class="mnc-f3-info-title">Baumstruktur &middot; Beiträge in diesem Thema (<?= count($treePosts) ?>)</h2>
            </div>
            <table class="mnc-f3-tree-table">
                <tbody>
                <?php foreach ($treePosts as $tIdx => $tp): ?>
                    <?php
                    $tpId = (int)$tp['id'];
                    $isSel = $tpId === (int)($activePostId ?? 0);
                    $tpAuthor = (string)($tp['user_username'] ?: $tp['author_name']);
                    $tpRole = (string)($tp['user_role_slug'] ?: 'user');
                    $tpMain = !empty($tp['user_is_main_admin']);
                    $tpAid = (int)($tp['author_id'] ?? 0);
                    $tpSnippet = trim(preg_replace('/\[\/?[a-z0-9]+(?:=[^\]]*)?\]/i', '', (string)($tp['body'] ?? '')) ?? '');
                    $tpSnippet = trim(preg_replace('/\s+/', ' ', $tpSnippet) ?? '');
                    if (mb_strlen($tpSnippet) > 58) {
                        $tpSnippet = rtrim(mb_substr($tpSnippet, 0, 56)) . '…';
                    }
                    ?>
                    <tr class="<?= $isSel ? 'is-selected' : '' ?>">
                        <td class="mnc-f3-tree-title-col">
                            <?php if ($tIdx > 0): ?>
                                <span class="mnc-f3-tree-branch" aria-hidden="true">└─</span>
                            <?php endif; ?>
                            <?= Icons::svg($isSel ? 'forum-topic-unread' : 'forum-topic-read', 14) ?>
                            <a href="index.php?route=forum-topic&amp;id=<?= $topicId ?>&amp;view=tree&amp;post=<?= $tpId ?>" class="mnc-f3-tree-link">
                                <?= $tIdx === 0 ? $e((string)$topic['title']) : 'RE: ' . $e((string)$topic['title']) ?>
                            </a>
                            <?php if ($tpSnippet !== ''): ?>
                                <span class="mnc-f3-tree-snip">&ndash; <?= $e($tpSnippet) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="mnc-f3-tree-author-col">
                            <?= $statusColors->renderUsername($tpAuthor, $tpRole, 'body', $tpAid > 0 ? 'index.php?route=profile&id=' . $tpAid : null, $tpMain) ?>
                        </td>
                        <td class="mnc-f3-tree-date-col">
                            <?= $e(date('d.m.Y - H:i', (int)$tp['created_at'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>

    <!-- Schnellantwort (auf-/zuklappbar im geschlossenen 1:1 Compose-Stil) -->
    <?php if ($fQuickReply): ?>
        <section class="mnc-f3-compose mnc-f3-quickreply" id="reply">
            <details id="mncQuickReplyDetails"<?= $fQrOpen ? ' open' : '' ?>>
                <summary class="mnc-f3-quickreply-head">
                    <span class="mnc-f3-toggle" id="mncQuickReplyIco" aria-hidden="true"><?= $fQrOpen ? '&minus;' : '+' ?></span>
                    <span class="mnc-f3-quickreply-title">Schnellantwort auf- / zuklappen</span>
                </summary>
                <?php if ($canReply): ?>
                    <form method="post" action="index.php?route=forum-topic" enctype="multipart/form-data" class="mnc-f3-compose-form" onsubmit="var del=this.querySelector('input[name=delete_post]');if(del&&del.checked){return confirm('Diesen Beitrag wirklich endgültig löschen?');}">
                        <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                        <input type="hidden" name="post_action" value="reply">
                        <table class="mnc-f3-compose-table">
                            <tbody>
                                <tr>
                                    <th>Benutzer</th>
                                    <td>
                                        <strong class="mnc-f3-compose-user"><?= $e((string)($currentUser['username'] ?? '')) ?></strong>
                                        <span class="mnc-f3-compose-logout">
                                            [ <button type="submit" form="mncLogoutInlineForm" class="mnc-f3-logout-link">ausloggen</button> ]
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Titel</th>
                                    <td><input type="text" name="reply_title" value="RE: <?= $e((string)$topic['title']) ?>" class="mnc-f3-title-input"></td>
                                </tr>
                                <tr>
                                    <th>Icon</th>
                                    <td>
                                        <div class="mnc-f3-icon-grid">
                                            <label class="mnc-f3-icon-opt">
                                                <input type="radio" name="post_icon" value="" checked>
                                                <span>kein</span>
                                            </label>
                                            <?php foreach ($postIcons as $ik => $il): ?>
                                                <label class="mnc-f3-icon-opt" title="<?= $e($il) ?>">
                                                    <input type="radio" name="post_icon" value="<?= $e($ik) ?>">
                                                    <span><?= Icons::svg($ik, 16) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="mnc-f3-compose-editor">
                            <textarea name="body" id="mnc-reply-body" rows="7"<?= $fAllowBb ? ' data-mnc-bbcode="1"' : '' ?> aria-label="Schnellantwort" required maxlength="20000"><?= $e($quotePrefill) ?></textarea>
                            <div data-mnc-ed-tab-for="mnc-reply-body" data-mnc-ed-tab-label="Optionen">
                                <div class="mnc-f3-opt-list">
                                    <label class="mnc-f3-opt-item">
                                        <input type="checkbox" name="subscribe_topic" value="1" <?= !empty($isFavorite) ? 'checked' : '' ?>>
                                        <span>per E-Mail über Antworten benachrichtigen</span>
                                    </label>
                                    <label class="mnc-f3-opt-item">
                                        <input type="checkbox" name="allow_bbcode" value="1" checked>
                                        <span>BB-Code verwenden</span>
                                    </label>
                                    <label class="mnc-f3-opt-item">
                                        <input type="checkbox" name="allow_smilies" value="1" checked>
                                        <span>Smilies verwenden</span>
                                    </label>
                                </div>
                            </div>
                            <div data-mnc-ed-tab-for="mnc-reply-body" data-mnc-ed-tab-label="Dateianhang">
                                <div class="mnc-f3-attach-box">
                                    <input type="file" name="attachment" class="mnc-f3-file-input">
                                    <div class="mnc-f3-attach-hint">Erlaubt (max. 5 MB): png, jpg, jpeg, gif, webp, pdf, zip, txt</div>
                                </div>
                            </div>
                        </div>
                        <div class="mnc-f3-compose-foot">
                            <button type="submit" class="mnc-f3-submit-btn">Speichern</button>
                            <button type="button" class="mnc-f3-submit-btn" data-mnc-preview-for="mnc-reply-body">Vorschau</button>
                            <a class="mnc-f3-submit-btn" style="text-decoration:none;" href="index.php?route=forum-topic&amp;id=<?= $topicId ?>&amp;reply_mode=full">Erweitert</a>
                        </div>
                    </form>
                    <script>
                    (function(){
                        var det = document.getElementById('mncQuickReplyDetails');
                        var ico = document.getElementById('mncQuickReplyIco');
                        if (det && ico) {
                            det.addEventListener('toggle', function(){
                                ico.textContent = det.open ? '−' : '+';
                            });
                        }
                        var ta = document.getElementById('mnc-reply-body');
                        if (!ta) return;
                        document.querySelectorAll('.mnc-multiquote-btn').forEach(function(btn){
                            btn.addEventListener('click', function(){
                                var a = btn.getAttribute('data-author') || 'Mitglied';
                                var b = btn.getAttribute('data-body') || '';
                                ta.value = (ta.value ? ta.value.replace(/\s+$/, '') + "\n\n" : '') + '[quote=' + a + ']' + b + "[/quote]\n\n";
                                btn.textContent = '✓ Zitiert';
                                if (det && !det.open) det.open = true;
                                ta.focus();
                            });
                        });
                    })();
                    </script>
                <?php elseif ($isClosedTopic): ?>
                    <p class="mnc-muted" style="margin:0;padding:11px 12px;">Dieses Thema ist geschlossen.</p>
                <?php else: ?>
                    <p class="mnc-muted" style="margin:0;padding:11px 12px;"><a href="index.php?route=login">Melden Sie sich an</a>, um auf dieses Thema zu antworten.</p>
                <?php endif; ?>
            </details>
        </section>
    <?php endif; ?>

    <!-- Baumstruktur/Boardstruktur & Signaturen-Toggle links, kompaktes 1:1 Mod-Dropdown rechts -->
    <div class="mnc-f3-topic-footbar" id="mncTopicMod">
        <span class="mnc-f3-footbar-links">
            <?php if (!empty($isTreeView)): ?>
                <a href="index.php?route=forum-topic&amp;id=<?= $topicId ?>&amp;view=board" class="mnc-f3-linkbtn" style="text-decoration:none;">Boardstruktur</a>
            <?php else: ?>
                <a href="index.php?route=forum-topic&amp;id=<?= $topicId ?>&amp;view=tree" class="mnc-f3-linkbtn" style="text-decoration:none;">Baumstruktur</a>
            <?php endif; ?>
            <span class="mnc-muted">-</span>
            <button type="button" class="mnc-f3-linkbtn" id="mncToggleSigs" onclick="var w=document.getElementById('mncTopicWrap');if(w){var h=w.classList.toggle('mnc-f3-hide-sigs');this.textContent=h?'Signaturen anzeigen':'Signaturen verstecken';}">Signaturen verstecken</button>
            <?php if ($viewerId > 0 && !empty($canMarkSolved) && !$canModerate): ?>
                <span class="mnc-muted">-</span>
                <form method="post" action="index.php?route=forum-topic" class="mnc-nav-inline-form">
                    <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                    <input type="hidden" name="post_action" value="toggle_solved">
                    <button type="submit" class="mnc-f3-linkbtn"><?= !empty($topic['is_solved']) ? 'Wieder öffnen' : 'Als erledigt markieren' ?></button>
                </form>
            <?php endif; ?>
        </span>
        <?php if ($canModerate): ?>
            <form method="post" action="index.php?route=forum-mod" class="mnc-f3-mod-form" onsubmit="var v=this.mod_action.value;if(!v)return false;if(v==='delete_topic')return confirm('Dieses Thema wirklich endgültig löschen?');">
                <input type="hidden" name="topic_id" value="<?= $topicId ?>">
                <select name="mod_action" class="mnc-f3-mod-select" aria-label="Thema moderieren">
                    <option value="">Thema moderieren:</option>
                    <option value="pin"><?= !empty($topic['is_pinned']) ? 'Fixierung lösen' : 'Thema anpinnen' ?></option>
                    <option value="lock"><?= !empty($topic['is_locked']) ? 'Thema öffnen' : 'Thema schließen' ?></option>
                    <?php if (!empty($canMarkSolved)): ?>
                        <option value="toggle_solved"><?= !empty($topic['is_solved']) ? 'Erledigt-Status entfernen' : 'Als erledigt markieren' ?></option>
                    <?php endif; ?>
                    <?php if ($fTrashOn): ?>
                        <option value="trash">In Papierkorb verschieben</option>
                    <?php endif; ?>
                    <?php if (count($moveTargets) > 1): ?>
                        <optgroup label="Verschieben nach…">
                            <?php foreach ($moveTargets as $mt): ?>
                                <?php if ((int)$mt['id'] !== $boardId): ?>
                                    <option value="move:<?= (int)$mt['id'] ?>">→ <?= $e((string)$mt['title']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                    <option value="delete_topic">Thema löschen</option>
                </select>
                <button type="submit" class="mnc-f3-mod-go">Los</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Seitenleiste links & vorheriges/nächstes Thema rechts -->
    <div class="mnc-f3-topic-midnav">
        <div>
            <?php if ($paginationHtml !== ''): ?>
                <?= $paginationHtml ?>
            <?php else: ?>
                <span class="mnc-classic-pages"><strong>Seiten</strong> (1): <span class="mnc-page-cur-wrap">(<span class="mnc-page-cur">1</span>)</span></span>
            <?php endif; ?>
        </div>
        <div class="mnc-f3-midnav-links">
            <?php if (is_array($prevTopic ?? null)): ?>
                <a href="index.php?route=forum-topic&amp;id=<?= (int)$prevTopic['id'] ?>" title="<?= $e((string)$prevTopic['title']) ?>">vorheriges Thema</a>
            <?php else: ?>
                <span class="mnc-muted" style="font-weight:600;">vorheriges Thema</span>
            <?php endif; ?>
            <?php if (is_array($nextTopic ?? null)): ?>
                <a href="index.php?route=forum-topic&amp;id=<?= (int)$nextTopic['id'] ?>" title="<?= $e((string)$nextTopic['title']) ?>">nächstes Thema</a>
            <?php else: ?>
                <span class="mnc-muted" style="font-weight:600;">nächstes Thema</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Aktive Benutzer in diesem Thema (geschlossene 1:1 Karte) -->
    <section class="mnc-f3-info-card">
        <div class="mnc-f3-info-head">
            <h2 class="mnc-f3-info-title">Aktive Benutzer in diesem Thema</h2>
        </div>
        <div class="mnc-f3-active-row">
            <div class="mnc-f3-active-label">Gerade im Thema:</div>
            <div class="mnc-f3-active-users">
                <?php if (!empty($currentUser)): ?>
                    <?= $statusColors->renderUsername(
                        (string)$currentUser['username'],
                        (string)($currentUser['role_slug'] ?: 'user'),
                        'body',
                        'index.php?route=profile&id=' . (int)$currentUser['id'],
                        !empty($currentUser['is_main_admin'])
                    ) ?>
                <?php else: ?>
                    <span>1 Gast</span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Ähnliche Themen (geschlossene 1:1 Karte) -->
    <?php if (!empty($similarTopics)): ?>
        <section class="mnc-f3-info-card">
            <div class="mnc-f3-info-head">
                <h2 class="mnc-f3-info-title">Ähnliche Themen</h2>
            </div>
            <table class="mnc-f3-similar-table">
                <thead>
                    <tr>
                        <th>Thema</th>
                        <th style="width:185px;">Forum</th>
                        <th style="width:92px;text-align:center;">Antworten</th>
                        <th style="width:175px;text-align:right;">Letzter Beitrag</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($similarTopics as $st): ?>
                    <tr>
                        <td><a class="mnc-f3-similar-link" href="index.php?route=forum-topic&amp;id=<?= (int)$st['id'] ?>"><?= $e((string)$st['title']) ?></a></td>
                        <td><a class="mnc-f3-similar-forum" href="index.php?route=forum-board&amp;id=<?= (int)($st['board_id'] ?? $boardId) ?>"><?= $e((string)($st['board_title'] ?? $topic['board_title'])) ?></a></td>
                        <td style="text-align:center;"><?= (int)$st['replies_count'] ?></td>
                        <td class="is-right mnc-f3-last">
                            <div><?= $e(date('d.m.Y - H:i', max(1, (int)($st['last_post_at'] ?: $st['created_at'])))) ?></div>
                            <div class="mnc-muted">
                                von <?= $e((string)($st['last_post_author_name'] ?: $st['author_name'])) ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>

    <!-- Untere Aktionsleiste: "+ Neues Thema" + "Antworten" links, "Gehe zu:" rechts -->
    <div class="mnc-f3-board-bar">
        <div style="display:inline-flex;gap:7px;flex-wrap:wrap;">
            <?php if (!empty($canPostNewTopic)): ?>
                <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=forum-new-topic&amp;board=<?= $boardId ?>">+ Neues Thema</a>
            <?php endif; ?>
            <?php if ($canReply): ?>
                <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=forum-topic&amp;id=<?= $topicId ?>&amp;reply_mode=full">&crarr; Antworten</a>
            <?php endif; ?>
        </div>
        <?php if (!empty($jumpTree)): ?>
            <?php
            $renderTopicJumpOpts = static function (array $list, int $depth = 1) use (&$renderTopicJumpOpts, $boardId, $e): void {
                $prefix = str_repeat('- ', $depth);
                foreach ($list as $jb) {
                    $sel = (int)$jb['id'] === $boardId ? ' selected' : '';
                    echo '<option value="' . (int)$jb['id'] . '"' . $sel . '>' . $prefix . $e((string)$jb['title']) . '</option>';
                    if (!empty($jb['subboards']) && is_array($jb['subboards'])) {
                        $renderTopicJumpOpts($jb['subboards'], $depth + 1);
                    }
                }
            };
            ?>
            <form method="get" action="index.php" style="display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0;">
                <input type="hidden" name="route" value="forum-board">
                <label for="mncTopicJump"><strong>Gehe zu:</strong></label>
                <select id="mncTopicJump" name="id" onchange="if(this.value>0)this.form.submit();">
                    <option value="0">Forenübersicht</option>
                    <?php foreach ($jumpTree as $grp): ?>
                        <?php if ($grp['boards'] !== []): ?>
                            <optgroup label="<?= $e((string)$grp['category']['title']) ?>">
                                <?php $renderTopicJumpOpts($grp['boards'], 1); ?>
                            </optgroup>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Identischer Statistik-, Online-, Geburtstags- & Rollen-Legenden-Block -->
    <?php require __DIR__ . '/_footer_stats.php'; ?>
    <?php endif; ?>
</div>
