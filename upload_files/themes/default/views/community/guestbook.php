<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var list<array<string, mixed>> $entries */
/** @var int $total */
/** @var int $inactiveCount */
/** @var int $page */
/** @var int $perPage */
/** @var int $totalPages */
/** @var bool $isNewView */
/** @var bool $openForm */
/** @var string $paginationHtml */
/** @var bool $canModerate */
/** @var string $error */
/** @var array<string, mixed> $old */
/** @var string $formGuardHtml */
/** @var string $captchaHtml */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$allowBb = isset($gbAllowBbcode) ? (bool)$gbAllowBbcode : true;
$allowImg = isset($gbAllowImages) ? (bool)$gbAllowImages : true;
$allowSm = isset($gbAllowSmilies) ? (bool)$gbAllowSmilies : true;
$allowCm = isset($gbAllowComments) ? (bool)$gbAllowComments : true;
$canCm = !empty($canCommentGb);
$cmMap = is_array($commentsByEntry ?? null) ? $commentsByEntry : [];
$maxLenVal = max(100, min(10000, (int)($gbMaxLen ?? 10000)));
$titleText = (string)($gbTitle ?? 'Gästebuch');
$siteName = $config->getString('site_name', 'MyNextCMS');
$inactiveCnt = (int)($inactiveCount ?? 0);
$curPage = max(1, (int)($page ?? 1));
$perPageVal = max(1, (int)($perPage ?? 8));
$totalPgs = max(1, (int)($totalPages ?? 1));
$showNewPage = !empty($isNewView);

$valAuthor = (string)($old['author_name'] ?? ($currentUser['username'] ?? ''));
$valEmail = (string)($old['author_email'] ?? ($currentUser['email'] ?? ''));
$valHomepage = (string)($old['homepage'] ?? ($currentUser['homepage'] ?? ''));
$valDiscord = (string)($old['discord'] ?? ($currentUser['discord'] ?? ''));
$valTitle = (string)($old['title'] ?? '');
$valBody = (string)($old['body'] ?? '');
$valShowEmail = array_key_exists('show_email', $old) ? !empty($old['show_email']) : true;
$valNotifyCm = !empty($old['notify_comments']);

$renderGbPager = static function (int $cur, int $tot) use ($e): string {
    if ($tot <= 1) {
        return '<div class="mnc-up-pager"><strong>Seiten (1):</strong> <span class="is-cur">(1)</span></div>';
    }
    $out = '<div class="mnc-up-pager"><strong>Seiten (' . $tot . '):</strong> ';
    if ($cur > 1) {
        $out .= '<a href="index.php?route=guestbook&amp;page=' . ($cur - 1) . '">&lt; zurück</a> ';
    }
    $s = max(1, $cur - 4);
    $en = min($tot, $cur + 5);
    for ($p = $s; $p <= $en; $p++) {
        if ($p === $cur) {
            $out .= '<span class="is-cur">(' . $p . ')</span> ';
        } else {
            $out .= '<a href="index.php?route=guestbook&amp;page=' . $p . '">' . $p . '</a> ';
        }
    }
    if ($cur < $tot) {
        $out .= '<a href="index.php?route=guestbook&amp;page=' . ($cur + 1) . '">weiter &gt;</a>';
    }
    return $out . '</div>';
};

$silhouetteSvg = '<svg viewBox="0 0 64 64" width="60" height="60" aria-hidden="true">'
    . '<rect width="64" height="64" rx="6" fill="#e5e9ec"/>'
    . '<circle cx="32" cy="24" r="11" fill="#c2cbd2"/>'
    . '<path d="M12 56c2-11 10-16 20-16s18 5 20 16" fill="#c2cbd2"/>'
    . '</svg>';
?>

<?php if ($showNewPage): ?>
    <!-- 1:1 Ansicht: Ins Gästebuch eintragen (nach Screenshot 22-22-51) -->
    <section class="mnc-uc-welcome" style="padding:10px 14px;margin-bottom:0;">
        <div>
            <div class="mnc-prof-eyebrow">COMMUNITY &middot; GÄSTEBUCH</div>
            <div class="mnc-uc-welcome-title" style="font-size:1rem;">Ins Gästebuch eintragen</div>
        </div>
        <div class="mnc-prof-hero-actions">
            <a href="index.php?route=guestbook" class="mnc-prof-hero-btn">&larr; Zurück zum Gästebuch</a>
        </div>
    </section>

    <section class="mnc-uc-panel" id="mncGbFormWrap" style="margin-bottom:0;">
        <div class="mnc-uc-bar"><span>Eintragen</span></div>
        <?php if ($error !== ''): ?>
            <div class="mnc-alert mnc-alert-danger" style="margin:8px 12px 0;"><?= $e($error) ?></div>
        <?php endif; ?>

        <?php if (!isset($canPost) || $canPost): ?>
            <form method="post" action="index.php?route=guestbook" style="margin:0;">
                <input type="hidden" name="gb_action" value="create">
                <?= $formGuardHtml ?>

                <div class="mnc-gb-new-top">
                    <div class="mnc-gb-new-fields">
                        <div class="mnc-gb-new-row">
                            <label for="mncGbAuthor">Autor</label>
                            <input id="mncGbAuthor" type="text" name="author_name" value="<?= $e($valAuthor) ?>" <?= $currentUser !== null ? 'readonly' : 'required' ?> maxlength="64">
                        </div>
                        <div class="mnc-gb-new-row">
                            <label for="mncGbEmail">E-Mail-Adresse</label>
                            <input id="mncGbEmail" type="email" name="author_email" value="<?= $e($valEmail) ?>" <?= $currentUser !== null ? 'readonly' : '' ?>>
                        </div>
                        <div class="mnc-gb-new-row">
                            <label>E-Mail-Optionen</label>
                            <div style="display:flex;flex-direction:column;gap:3px;font-size:0.71rem;">
                                <label style="display:inline-flex;align-items:center;gap:5px;font-weight:400;cursor:pointer;">
                                    <input type="checkbox" name="show_email" value="1" <?= $valShowEmail ? 'checked' : '' ?>> Im Gästebuch anzeigen
                                </label>
                                <label style="display:inline-flex;align-items:center;gap:5px;font-weight:400;cursor:pointer;">
                                    <input type="checkbox" name="notify_comments" value="1" <?= $valNotifyCm ? 'checked' : '' ?>> Bei Kommentaren benachrichtigen
                                </label>
                            </div>
                        </div>
                        <div class="mnc-gb-new-row">
                            <label for="mncGbHp">Homepage</label>
                            <input id="mncGbHp" type="url" name="homepage" value="<?= $e($valHomepage) ?>" placeholder="https://...">
                        </div>
                        <div class="mnc-gb-new-row">
                            <label for="mncGbDiscord">Discord</label>
                            <input id="mncGbDiscord" type="text" name="discord" value="<?= $e($valDiscord) ?>" maxlength="64">
                        </div>
                        <div class="mnc-gb-new-row">
                            <label for="mncGbTitle">Titel</label>
                            <input id="mncGbTitle" type="text" name="title" value="<?= $e($valTitle) ?>" maxlength="120">
                        </div>
                    </div>

                    <div class="mnc-gb-new-info">
                        <strong>Verfassen Sie einen Beitrag für das <?= $e($siteName) ?>-Gästebuch.</strong>
                        <p class="mnc-muted" style="margin:6px 0 10px;">Autor, Titel und Text müssen eingetragen werden.</p>
                        <a href="index.php?route=guestbook" style="font-weight:700;">Zur Übersicht</a>
                    </div>
                </div>

                <div style="padding:8px 12px 10px;background:var(--mnc-surface-alt);">
                    <textarea id="mncGbBody" name="body" rows="8"<?= $allowBb ? ' data-mnc-bbcode="1"' : '' ?> required minlength="5" maxlength="<?= $maxLenVal ?>" style="width:100%;"><?= $e($valBody) ?></textarea>
                    <?php if ($captchaHtml !== ''): ?>
                        <div style="margin-top:8px;"><?= $captchaHtml ?></div>
                    <?php endif; ?>
                </div>

                <div class="mnc-uc-foot is-center">
                    <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                    <button type="button" class="mnc-btn mnc-btn-primary" id="mncGbPrevBtn" data-mnc-preview-for="mncGbBody">Vorschau</button>
                    <button type="reset" class="mnc-btn">Zurücksetzen</button>
                </div>
            </form>
        <?php else: ?>
            <div style="padding:14px;text-align:center;" class="mnc-muted">
                Gästebucheinträge sind nur für angemeldete Mitglieder möglich. <a href="index.php?route=login">Jetzt anmelden</a>
            </div>
        <?php endif; ?>
    </section>

<?php else: ?>
    <!-- 1:1 Gästebuch-Übersicht (nach Screenshot 22-13-26) -->
    <section class="mnc-uc-welcome" style="padding:10px 14px;margin-bottom:0;">
        <div>
            <div class="mnc-prof-eyebrow">COMMUNITY &middot; GÄSTEBUCH</div>
            <div class="mnc-uc-welcome-title" style="font-size:1rem;"><?= $e($titleText) ?></div>
        </div>
        <div class="mnc-prof-hero-actions">
            <span class="mnc-prof-hero-pill"><?= (int)$total ?> Einträge<?php if ($canModerate && $inactiveCnt > 0): ?> &middot; <?= $inactiveCnt ?> inaktiv<?php endif; ?></span>
            <?php if (!isset($canPost) || $canPost): ?>
                <a href="index.php?route=guestbook&amp;new=1" class="mnc-prof-hero-btn is-primary">+ Eintragen</a>
            <?php endif; ?>
        </div>
    </section>

    <div class="mnc-gb-topbar">
        <strong class="mnc-gb-topbar-title"><?= $e($titleText) ?></strong>
        <?php if ($canModerate): ?>
            <div class="mnc-gb-bulk-links">
                <span>[</span>
                <form method="post" action="index.php?route=guestbook" style="display:inline;margin:0;" onsubmit="return confirm('Wirklich alle Gästebucheinträge deaktivieren?');">
                    <input type="hidden" name="gb_action" value="bulk_deactivate">
                    <button type="submit" class="mnc-gb-linkbtn">Alle deaktivieren</button>
                </form>
                <span>|</span>
                <form method="post" action="index.php?route=guestbook" style="display:inline;margin:0;">
                    <input type="hidden" name="gb_action" value="bulk_activate">
                    <button type="submit" class="mnc-gb-linkbtn">Alle aktivieren</button>
                </form>
                <span>]</span>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($gbWelcome)): ?>
        <div class="mnc-muted" style="font-size:0.78rem;padding:0 4px;"><?= Bbcode::toHtml((string)$gbWelcome) ?></div>
    <?php endif; ?>

    <?php if (!isset($canPost) || $canPost): ?>
        <div style="text-align:center;margin:2px 0;">
            <a href="index.php?route=guestbook&amp;new=1" class="mnc-btn mnc-btn-primary mnc-btn-sm" style="padding:5px 15px;font-size:0.74rem;">Neuen GB Eintrag verfassen</a>
        </div>
    <?php else: ?>
        <p class="mnc-muted" style="text-align:center;font-size:0.78rem;">Gästebucheinträge sind nur für angemeldete Mitglieder möglich. <a href="index.php?route=login">Jetzt anmelden</a></p>
    <?php endif; ?>

    <div class="mnc-gb-pager-row">
        <?= $renderGbPager($curPage, $totalPgs) ?>
        <div style="font-size:0.71rem;font-weight:700;color:var(--mnc-text);">
            <?= (int)$total ?> Einträge<?php if ($canModerate && $inactiveCnt > 0): ?> davon sind <?= $inactiveCnt ?> inaktiv<?php endif; ?>
        </div>
    </div>

    <section class="mnc-gb-frame">
        <div class="mnc-gb-head">
            <div class="mnc-gb-head-l">Autor</div>
            <div class="mnc-gb-head-r">Eintrag</div>
        </div>

        <?php if ($entries === []): ?>
            <div style="padding:16px;text-align:center;" class="mnc-muted">Noch keine Gästebucheinträge vorhanden. Seien Sie der Erste!</div>
        <?php else: ?>
            <?php foreach ($entries as $idx => $entry):
                $eid = (int)$entry['id'];
                $entryNum = max(1, (int)$total - (($curPage - 1) * $perPageVal) - $idx);
                $entryComments = is_array($cmMap[$eid] ?? null) ? $cmMap[$eid] : [];
                $authorId = (int)($entry['author_id'] ?? 0);
                $authorDisplay = (string)($entry['user_username'] ?: $entry['author_name']);
                $isInactive = (string)($entry['status'] ?? 'approved') !== 'approved';
                $avPath = trim((string)($entry['user_avatar'] ?? ''));
                $hpUrl = trim((string)($entry['homepage'] ?? ''));
                $hpOk = $hpUrl !== '' && preg_match('#^https?://#i', $hpUrl);
                $mailAddr = trim((string)($entry['author_email'] ?? ''));
                $mailOk = $mailAddr !== '' && ($canModerate || !empty($entry['user_email_visible']));
                $rawBody = (string)$entry['body'];
                $entryTitle = 'Gästebucheintrag';
                if (preg_match('/^\[gbtitle\](.*?)\[\/gbtitle\]\s*/s', $rawBody, $tm)) {
                    $entryTitle = trim($tm[1]) !== '' ? trim($tm[1]) : $entryTitle;
                    $rawBody = (string)substr($rawBody, strlen($tm[0]));
                }
            ?>
                <article class="mnc-gb-entry<?= $isInactive ? ' is-inactive' : '' ?>" id="gb-<?= $eid ?>">
                    <div class="mnc-gb-entry-top">
                        <div class="mnc-gb-entry-author">
                            <?= Icons::svg('user', 13) ?>
                            <?= $statusColors->renderUsername(
                                $authorDisplay,
                                (string)($entry['user_role_slug'] ?: 'guest'),
                                'body',
                                $authorId > 0 ? 'index.php?route=profile&id=' . $authorId : null,
                                !empty($entry['user_is_main_admin'])
                            ) ?>
                        </div>
                        <div class="mnc-gb-entry-meta">
                            <span style="font-weight:700;">
                                <?php if ($isInactive): ?><span class="mnc-pill mnc-pill-warn" style="font-size:0.65rem;padding:1px 5px;margin-right:4px;">Inaktiv</span><?php endif; ?>
                                <?= $e($entryTitle) ?>
                            </span>
                            <span class="mnc-muted"><?= $e(date('d.m.Y - H:i', (int)$entry['created_at'])) ?> Uhr</span>
                        </div>
                    </div>

                    <div class="mnc-gb-entry-body">
                        <div class="mnc-gb-avatar-col">
                            <?php if ($avPath !== ''): ?>
                                <img src="<?= $e($avPath) ?>" alt="<?= $e($authorDisplay) ?>">
                            <?php else: ?>
                                <?= $silhouetteSvg ?>
                            <?php endif; ?>
                        </div>
                        <div class="mnc-gb-content-col">
                            <div class="mnc-gb-nr">Nr. <?= $entryNum ?></div>
                            <div class="mnc-gb-text"><?= Bbcode::toHtml($rawBody, $allowBb, $allowSm, $allowImg) ?></div>

                            <?php if (!empty($entry['admin_reply'])): ?>
                                <div class="mnc-bb-quote" style="margin-top:8px;font-size:0.75rem;">
                                    <cite class="mnc-bb-quote-author">Team-Antwort:</cite>
                                    <?= nl2br($e($entry['admin_reply'])) ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($allowCm && ($entryComments !== [] || $canCm)): ?>
                                <div class="mnc-gb-comments" id="gb-cm-<?= $eid ?>">
                                    <?php foreach ($entryComments as $gcm): ?>
                                        <div class="mnc-gb-cm-item">
                                            <div>
                                                <strong><?= $e((string)($gcm['user_username'] ?: $gcm['author_name'])) ?></strong>
                                                <span class="mnc-muted">&middot; <?= $e(date('d.m.Y H:i', max(1, (int)$gcm['created_at']))) ?>:</span>
                                                <div><?= Bbcode::toHtml((string)$gcm['body'], $allowBb, $allowSm, $allowImg) ?></div>
                                            </div>
                                            <?php if ($canModerate): ?>
                                                <form method="post" action="index.php?route=guestbook" class="mnc-nav-inline-form">
                                                    <input type="hidden" name="gb_action" value="comment_delete">
                                                    <input type="hidden" name="comment_id" value="<?= (int)$gcm['id'] ?>">
                                                    <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm" style="padding:1px 6px;font-size:0.7rem;">&times;</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if ($canCm): ?>
                                        <details style="margin-top:4px;">
                                            <summary style="cursor:pointer;font-size:0.72rem;font-weight:600;color:var(--mnc-primary);">Kommentar schreiben (<?= count($entryComments) ?>)</summary>
                                            <form method="post" action="index.php?route=guestbook" class="mnc-form" style="margin-top:5px;">
                                                <input type="hidden" name="gb_action" value="comment_create">
                                                <input type="hidden" name="entry_id" value="<?= $eid ?>">
                                                <?php if ($currentUser === null): ?>
                                                    <input type="text" name="comment_author" maxlength="64" required placeholder="Ihr Name" style="max-width:220px;">
                                                <?php endif; ?>
                                                <textarea name="comment_body" rows="2" required maxlength="4000" placeholder="Ihr Kommentar zum Eintrag..."></textarea>
                                                <div><button type="submit" class="mnc-btn mnc-btn-sm mnc-btn-primary">Kommentar speichern</button></div>
                                            </form>
                                        </details>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($canModerate): ?>
                                <div id="gb-reply-<?= $eid ?>" hidden style="margin-top:7px;padding:7px;border:1px solid var(--mnc-border);border-radius:5px;background:var(--mnc-surface-alt);">
                                    <form method="post" action="index.php?route=guestbook" style="display:flex;flex-direction:column;gap:5px;margin:0;">
                                        <input type="hidden" name="gb_action" value="admin_reply">
                                        <input type="hidden" name="id" value="<?= $eid ?>">
                                        <textarea name="admin_reply" rows="2" placeholder="Team-Antwort verfassen..." style="width:100%;font-size:0.73rem;padding:4px 7px;border:1px solid var(--mnc-border);border-radius:4px;"><?= $e((string)($entry['admin_reply'] ?? '')) ?></textarea>
                                        <div><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Antwort speichern</button></div>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <div class="mnc-gb-icons">
                                <?php if ($mailOk): ?>
                                    <a href="mailto:<?= $e($mailAddr) ?>" title="E-Mail senden"><?= Icons::svg('mail', 14) ?></a>
                                <?php else: ?>
                                    <span class="mnc-mem-ico-off" title="Keine öffentliche E-Mail"><?= Icons::svg('mail', 14) ?></span>
                                <?php endif; ?>
                                <?php if ($hpOk): ?>
                                    <a href="<?= $e($hpUrl) ?>" target="_blank" rel="noopener noreferrer" title="<?= $e($hpUrl) ?>"><?= Icons::svg('home', 14) ?></a>
                                <?php else: ?>
                                    <span class="mnc-mem-ico-off" title="Keine Website"><?= Icons::svg('home', 14) ?></span>
                                <?php endif; ?>
                                <?php if ($authorId > 0): ?>
                                    <a href="index.php?route=profile&amp;id=<?= $authorId ?>" title="Profil von <?= $e($authorDisplay) ?>"><?= Icons::svg('user-card', 14) ?></a>
                                <?php endif; ?>
                                <?php if ($canModerate): ?>
                                    <span title="IP-Hash: <?= $e(mb_substr((string)($entry['ip_hash'] ?? ''), 0, 14)) ?>…" style="cursor:help;display:inline-flex;"><?= Icons::svg('ip-info', 14) ?></span>
                                    <button type="button" class="mnc-gb-icobtn" title="Team-Antwort bearbeiten" onclick="var el=document.getElementById('gb-reply-<?= $eid ?>');if(el)el.hidden=!el.hidden;"><?= Icons::svg('edit', 14) ?></button>
                                    <form method="post" action="index.php?route=guestbook" style="display:inline-flex;margin:0;" onsubmit="return confirm('Gästebucheintrag wirklich löschen?');">
                                        <input type="hidden" name="gb_action" value="delete">
                                        <input type="hidden" name="id" value="<?= $eid ?>">
                                        <button type="submit" class="mnc-gb-icobtn" title="Eintrag löschen"><?= Icons::svg('delete-circle', 14) ?></button>
                                    </form>
                                    <form method="post" action="index.php?route=guestbook" style="display:inline-flex;margin:0;">
                                        <input type="hidden" name="gb_action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?= $eid ?>">
                                        <button type="submit" class="mnc-gb-icobtn" title="<?= $isInactive ? 'Aktivieren' : 'Deaktivieren' ?>"><?= Icons::svg($isInactive ? 'alert-triangle' : 'check-circle', 14) ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <div class="mnc-gb-pager-row">
        <?= $renderGbPager($curPage, $totalPgs) ?>
        <?php if (!isset($canPost) || $canPost): ?>
            <a href="index.php?route=guestbook&amp;new=1" style="font-size:0.72rem;font-weight:700;">[ Eintragen ]</a>
        <?php endif; ?>
    </div>
    <template id="mncGbFormMeta"><textarea maxlength="<?= $maxLenVal ?>"></textarea></template>
<?php endif; ?>
