<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, mixed> $board */
/** @var string $parentCategoryTitle */
/** @var list<array<string, mixed>> $ancestors */
/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}> $jumpTree */
/** @var list<array<string, mixed>> $prefixes */
/** @var string $error */
/** @var array{title: string, body: string, prefix_id: int, poll_question: string, poll_options: string, poll_option_items?: list<string>} $old */
/** @var array<string, mixed>|null $currentUser */
/** @var callable $e */

$boardId = (int)$board['id'];
$heroKicker = 'FORUM · BEITRAG VERFASSEN';
$heroTitle = 'Thema erstellen in ' . (string)$board['title'];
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

$pollItems = is_array($old['poll_option_items'] ?? null) ? $old['poll_option_items'] : ['', '', '', ''];
while (count($pollItems) < 4) {
    $pollItems[] = '';
}
$hasPollValues = trim((string)($old['poll_question'] ?? '')) !== '';
?>
<div class="mnc-f3-wrap">
    <?php require __DIR__ . '/_header.php'; ?>

    <div class="mnc-f3-crumb">
        <span>
            <a href="index.php?route=forum">Forenübersicht</a>
            <?php if (!empty($ancestors) && is_array($ancestors)): ?>
                <?php foreach ($ancestors as $anc): ?>
                    &raquo;
                    <?php if (!empty($anc['is_category'])): ?>
                        <?= $e((string)$anc['title']) ?>
                    <?php else: ?>
                        <a href="index.php?route=forum-board&amp;id=<?= (int)$anc['id'] ?>"><?= $e((string)$anc['title']) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php elseif (!empty($parentCategoryTitle)): ?>
                &raquo; <?= $e((string)$parentCategoryTitle) ?>
            <?php endif; ?>
            &raquo; <a href="index.php?route=forum-board&amp;id=<?= $boardId ?>"><?= $e((string)$board['title']) ?></a>
            &raquo; Thema erstellen
        </span>
    </div>

    <form id="mncLogoutInlineForm" method="post" action="index.php?route=logout" style="display:none;"></form>

    <section class="mnc-f3-compose">
        <div class="mnc-f3-compose-head">
            <h2 class="mnc-f3-compose-title">Thema erstellen in <?= $e((string)$board['title']) ?></h2>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mnc-alert mnc-alert-danger" style="margin:10px 12px 0;"><?= $e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="index.php?route=forum-new-topic" enctype="multipart/form-data" class="mnc-f3-compose-form">
            <input type="hidden" name="board_id" value="<?= $boardId ?>">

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
                        <th><label for="mncNewTopicTitle">Titel</label></th>
                        <td>
                            <div class="mnc-f3-title-row">
                                <?php if ($prefixes !== []): ?>
                                    <select name="prefix_id" class="mnc-f3-prefix-sel" aria-label="Präfix">
                                        <option value="0">Kein Präfix</option>
                                        <?php foreach ($prefixes as $p): ?>
                                            <option value="<?= (int)$p['id'] ?>" <?= $old['prefix_id'] === (int)$p['id'] ? 'selected' : '' ?>>
                                                <?= $e((string)$p['label']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <input type="hidden" name="prefix_id" value="0">
                                <?php endif; ?>
                                <input type="text" id="mncNewTopicTitle" name="title" value="<?= $e($old['title']) ?>" required maxlength="200" class="mnc-f3-title-input">
                            </div>
                        </td>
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
                <textarea name="body" id="mnc-new-topic-body" rows="11" data-mnc-bbcode="1" aria-label="Beitragstext" required maxlength="20000"><?= $e($old['body']) ?></textarea>

                <div data-mnc-ed-tab-for="mnc-new-topic-body" data-mnc-ed-tab-label="Optionen">
                    <div class="mnc-f3-opt-list">
                        <label class="mnc-f3-opt-item">
                            <input type="checkbox" name="subscribe_topic" value="1" checked>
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

                <div data-mnc-ed-tab-for="mnc-new-topic-body" data-mnc-ed-tab-label="Dateianhang">
                    <div class="mnc-f3-attach-box">
                        <input type="file" name="attachment" class="mnc-f3-file-input">
                        <div class="mnc-f3-attach-hint">Erlaubt (max. 5 MB): png, jpg, jpeg, gif, webp, pdf, zip, txt</div>
                    </div>
                </div>

                <div data-mnc-ed-tab-for="mnc-new-topic-body" data-mnc-ed-tab-label="Umfrage">
                    <table class="mnc-f3-poll-table">
                        <tbody>
                            <tr>
                                <th><label for="mncPollQuestion">Umfrage-Frage</label></th>
                                <td>
                                    <input type="text" id="mncPollQuestion" name="poll_question" value="<?= $e((string)($old['poll_question'] ?? '')) ?>" maxlength="255" placeholder="Optional: Frage für die Umfrage eingeben" class="mnc-f3-poll-qinput">
                                </td>
                            </tr>
                            <tr>
                                <th>
                                    Antworten
                                    <div class="mnc-f3-poll-hint">Mindestens 2, maximal 15 Antworten.</div>
                                </th>
                                <td>
                                    <div class="mnc-f3-poll-opts" id="mncPollOptList">
                                        <?php foreach ($pollItems as $piIdx => $piVal): ?>
                                            <div class="mnc-f3-poll-opt-line">
                                                <label for="mncPollOpt<?= $piIdx + 1 ?>">Antwort <?= $piIdx + 1 ?>:</label>
                                                <input type="text" id="mncPollOpt<?= $piIdx + 1 ?>" name="poll_option_items[]" value="<?= $e((string)$piVal) ?>" maxlength="160">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="mnc-f3-poll-addbtn" id="mncAddPollOptBtn">+ Weitere Antwort</button>
                                </td>
                            </tr>
                            <tr>
                                <th>Abstimmungs-Optionen</th>
                                <td>
                                    <div class="mnc-f3-poll-status-row">
                                        <label for="mncPollMinRole">Abstimmen ab Status:</label>
                                        <select id="mncPollMinRole" name="poll_min_role" class="mnc-f3-poll-select">
                                            <?php
                                            $selPollRole = (string)($old['poll_min_role'] ?? 'user');
                                            foreach ([
                                                'guest' => 'Gast',
                                                'user' => 'Benutzer',
                                                'junior' => 'Junior-Mitglied',
                                                'member' => 'Mitglied',
                                                'vip' => 'V.I.P.',
                                                'mod' => 'Moderator',
                                                'smod' => 'Super-Moderator',
                                                'admin' => 'Administrator',
                                            ] as $rk => $rl):
                                            ?>
                                                <option value="<?= $e($rk) ?>" <?= $selPollRole === $rk ? 'selected' : '' ?>><?= $e($rl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mnc-f3-poll-checks">
                                        <label class="mnc-f3-opt-item">
                                            <input type="checkbox" name="poll_multiple" value="1" <?= !empty($old['poll_multiple']) ? 'checked' : '' ?>>
                                            <span>Mehrfachauswahl erlauben</span>
                                        </label>
                                        <label class="mnc-f3-opt-item">
                                            <input type="checkbox" name="poll_hide_results" value="1" <?= !empty($old['poll_hide_results']) ? 'checked' : '' ?>>
                                            <span>Ergebnis bis zum Schließen verstecken</span>
                                        </label>
                                        <label class="mnc-f3-opt-item">
                                            <input type="checkbox" name="poll_show_nonvoters" value="1" <?= !empty($old['poll_show_nonvoters']) ? 'checked' : '' ?>>
                                            <span>Ergebnis auch für Nicht-Stimmberechtigte anzeigen</span>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mnc-f3-compose-foot">
                <button type="submit" class="mnc-f3-submit-btn">Speichern</button>
                <button type="button" class="mnc-f3-submit-btn" data-mnc-preview-for="mnc-new-topic-body">Vorschau</button>
            </div>
        </form>
    </section>

    <?php if (!empty($jumpTree)): ?>
        <?php
        $renderJumpOpts = static function (array $list, int $depth = 1) use (&$renderJumpOpts, $boardId, $e): void {
            $prefix = str_repeat('- ', $depth);
            foreach ($list as $jb) {
                $sel = (int)$jb['id'] === $boardId ? ' selected' : '';
                echo '<option value="' . (int)$jb['id'] . '"' . $sel . '>' . $prefix . $e((string)$jb['title']) . '</option>';
                if (!empty($jb['subboards']) && is_array($jb['subboards'])) {
                    $renderJumpOpts($jb['subboards'], $depth + 1);
                }
            }
        };
        ?>
        <form method="get" action="index.php" class="mnc-f3-jump">
            <input type="hidden" name="route" value="forum-board">
            <label for="mncNewTopicJump"><strong>Gehe zu:</strong></label>
            <select id="mncNewTopicJump" name="id" onchange="if(this.value>0)this.form.submit();">
                <option value="0">Forenübersicht</option>
                <?php foreach ($jumpTree as $grp): ?>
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

    <?php require __DIR__ . '/_footer_stats.php'; ?>
</div>

<script>
(function () {
    var addBtn = document.getElementById('mncAddPollOptBtn');
    var list = document.getElementById('mncPollOptList');
    if (addBtn && list) {
        addBtn.addEventListener('click', function () {
            var count = list.querySelectorAll('.mnc-f3-poll-opt-line').length;
            if (count >= 15) {
                addBtn.style.display = 'none';
                return;
            }
            var row = document.createElement('div');
            row.className = 'mnc-f3-poll-opt-line';
            var nextNum = count + 1;
            var lbl = document.createElement('label');
            lbl.setAttribute('for', 'mncPollOpt' + nextNum);
            lbl.textContent = 'Antwort ' + nextNum + ':';
            var inp = document.createElement('input');
            inp.type = 'text';
            inp.id = 'mncPollOpt' + nextNum;
            inp.name = 'poll_option_items[]';
            inp.maxLength = 160;
            row.appendChild(lbl);
            row.appendChild(inp);
            list.appendChild(row);
            if (nextNum >= 15) {
                addBtn.style.display = 'none';
            }
        });
    }
})();
</script>
