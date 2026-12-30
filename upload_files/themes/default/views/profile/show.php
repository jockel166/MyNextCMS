<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var array<string, mixed> $profile */
/** @var array<string, mixed>|null $profileGroup */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var bool $canViewPhoto */
/** @var string $friendshipStatus */
/** @var list<array<string, mixed>> $friends */
/** @var array<string, array{label: string, callback: callable}> $pluginTabs */
/** @var string $activeTab */
/** @var string $pluginTabHtml */
/** @var callable $e */

$profileId = (int)$profile['id'];
$viewerId = $currentUser !== null ? (int)$currentUser['id'] : 0;
$initial = mb_strtoupper(mb_substr((string)$profile['username'], 0, 1));
$isMainAdmin = !empty($profile['is_main_admin']);
$isOnline = empty($profile['is_ghost']) && (int)($profile['last_activity_at'] ?? 0) >= (time() - 900);
$pgbEntries = $profileGuestbook ?? [];
$rPosts = $recentForumPosts ?? [];
$rComms = $recentComments ?? [];
$forumTabLbl = (string)($forumTabLabel ?? 'Foren-Aktivität');
$forumTabExtra = (string)($forumTabExtraHtml ?? '');
$roleLabel = (string)($profileRoleLabel ?? ($isMainAdmin ? 'Hauptadministrator' : ucfirst((string)$profile['role_slug'])));
$herkunftText = trim((string)($profile['region'] ?? ''));
if ($herkunftText === '') {
    $herkunftText = trim((string)($profile['country_code'] ?? ''));
}

$genderMap = ['m' => '♂ männlich', 'w' => '♀ weiblich', 'd' => '⚧ divers'];
$genderText = $genderMap[(string)($profile['gender'] ?? '')] ?? 'Keine Angabe';
$birthdayText = '';
$deMonths = [1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April', 5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember'];
if ((string)($profile['birthday'] ?? '') !== '' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$profile['birthday'], $bm)) {
    $bTs = strtotime((string)$profile['birthday']);
    $age = $bTs !== false ? (int)date('Y') - (int)$bm[1] - ((int)date('md') < (int)($bm[2] . $bm[3]) ? 1 : 0) : 0;
    $monthName = $deMonths[(int)$bm[2]] ?? $bm[2];
    $birthdayText = (int)$bm[3] . '. ' . $monthName . ' ' . $bm[1] . ($age > 0 ? ' - Alter : ' . $age : '');
}
$starCount = max(1, min(8, (int)($profileRoleStars ?? ($isMainAdmin ? 8 : 1))));
$gamerIds = [
    ['key' => 'steam_id', 'label' => 'Steam', 'ico' => 'steam'],
    ['key' => 'battlenet_id', 'label' => 'Battle.net', 'ico' => 'battlenet'],
    ['key' => 'xbox_id', 'label' => 'Xbox Live', 'ico' => 'xbox'],
    ['key' => 'psn_id', 'label' => 'PlayStation (PSN)', 'ico' => 'psn'],
    ['key' => 'ea_id', 'label' => 'EA / Origin', 'ico' => 'ea'],
];
$gamerInfosExtraHtml = (string)($gamerInfosExtraHtml ?? '');
$quoteText = trim((string)($profile['quote'] ?? ''));
$hobbiesText = trim((string)($profile['hobbies'] ?? ''));
$sigRaw = (string)($profile['signature'] ?? '');
$sigImgPath = trim((string)($profile['sig_image_path'] ?? ''));
$sigRendered = '';
if ($sigRaw !== '') {
    $sigImgHtml = $sigImgPath !== ''
        ? '<img src="' . $e($sigImgPath) . '" alt="Signatur-Bild" class="mnc-f3-sig-img" style="max-height:130px;">'
        : '';
    $sigWork = stripos($sigRaw, '[SIGPIC]') !== false
        ? str_ireplace('[SIGPIC]', '%%MNC_SIGPIC%%', $sigRaw)
        : $sigRaw;
    $sigRendered = Bbcode::toHtml($sigWork);
    if (str_contains($sigRendered, '%%MNC_SIGPIC%%')) {
        $sigRendered = str_replace('%%MNC_SIGPIC%%', $sigImgHtml, $sigRendered);
    }
}
?>

<section class="mnc-prof-hero">
    <div class="mnc-prof-hero-left">
        <?php if ((string)$profile['avatar_path'] !== ''): ?>
            <img class="mnc-prof-hero-av" src="<?= $e($profile['avatar_path']) ?>" alt="Avatar von <?= $e($profile['username']) ?>">
        <?php else: ?>
            <span class="mnc-prof-hero-av" aria-hidden="true"><?= $e($initial) ?></span>
        <?php endif; ?>
        <div>
            <div class="mnc-prof-eyebrow">Community &middot; Benutzerprofil</div>
            <div class="mnc-prof-name-row">
                <span class="mnc-prof-name-pill">
                    <?= $statusColors->renderUsername((string)$profile['username'], (string)$profile['role_slug'], 'body', null, $isMainAdmin) ?>
                </span>
                <span class="mnc-prof-online<?= $isOnline ? '' : ' is-off' ?>">
                    &#9679; <?= $isOnline ? 'Online' : 'Offline' ?>
                </span>
            </div>
            <div class="mnc-prof-chips">
                <span class="mnc-prof-chip"><?= $e($roleLabel) ?></span>
                <span class="mnc-prof-chip">Mitglied seit <?= $e(date('d.m.Y', max(1, (int)$profile['created_at']))) ?></span>
                <?php $profFlag = \MyNextCMS\Services\Flags::forUser($profile, 18); ?>
                <?php if ($herkunftText !== ''): ?>
                    <span class="mnc-prof-chip"><?= $profFlag !== '' ? $profFlag . ' ' : '' ?>Herkunft: <?= $e($herkunftText) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="mnc-prof-hero-actions">
        <?php if ($viewerId > 0 && $viewerId === $profileId): ?>
            <a class="mnc-prof-hero-btn is-primary" href="index.php?route=account">Persönlicher Bereich</a>
        <?php elseif ($viewerId > 0): ?>
            <a class="mnc-prof-hero-btn" href="index.php?route=pm-compose&amp;to=<?= urlencode((string)$profile['username']) ?>">PN senden</a>
            <form method="post" action="index.php?route=profile&amp;id=<?= $profileId ?>" style="margin:0;">
                <?php if ($friendshipStatus === 'none'): ?>
                    <input type="hidden" name="friend_action" value="add">
                    <button type="submit" class="mnc-prof-hero-btn is-primary">Freund anfragen</button>
                <?php elseif ($friendshipStatus === 'outgoing_pending'): ?>
                    <input type="hidden" name="friend_action" value="remove">
                    <button type="submit" class="mnc-prof-hero-btn">Anfrage zurückziehen</button>
                <?php elseif ($friendshipStatus === 'incoming_pending'): ?>
                    <input type="hidden" name="friend_action" value="accept">
                    <button type="submit" class="mnc-prof-hero-btn is-primary">Anfrage annehmen</button>
                <?php else: ?>
                    <input type="hidden" name="friend_action" value="remove">
                    <button type="submit" class="mnc-prof-hero-btn">Freund entfernen</button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
        <?php if (!empty($profile['profile_gb_enabled'])): ?>
            <a class="mnc-prof-hero-btn" href="#profile-gb" data-mnc-open-prof-tab="guestbook">Gästebuch</a>
        <?php endif; ?>
    </div>
</section>

<div class="mnc-prof-grid">
    <div>
        <nav class="mnc-prof-tabs" <?= $activeTab === 'overview' ? 'data-mnc-prof-tabs="1"' : '' ?>>
            <?php if ($activeTab === 'overview'): ?>
                <a href="#infos" data-mnc-prof-tab="infos" class="is-active">Account Infos</a>
                <a href="#forum" data-mnc-prof-tab="forum"><?= $e($forumTabLbl) ?></a>
                <a href="#kontakt" data-mnc-prof-tab="kontakt">Kontakt</a>
                <a href="#gamer" data-mnc-prof-tab="gamer">Gamer Infos</a>
            <?php else: ?>
                <a href="index.php?route=profile&amp;id=<?= $profileId ?>&amp;tab=overview#infos">Account Infos</a>
                <a href="index.php?route=profile&amp;id=<?= $profileId ?>&amp;tab=overview#forum"><?= $e($forumTabLbl) ?></a>
                <a href="index.php?route=profile&amp;id=<?= $profileId ?>&amp;tab=overview#kontakt">Kontakt</a>
                <a href="index.php?route=profile&amp;id=<?= $profileId ?>&amp;tab=overview#gamer">Gamer Infos</a>
            <?php endif; ?>
            <?php foreach ($pluginTabs as $tabKey => $tabMeta): ?>
                <a href="index.php?route=profile&amp;id=<?= $profileId ?>&amp;tab=<?= $e($tabKey) ?>" class="<?= $activeTab === $tabKey ? 'is-active' : '' ?>">
                    <?= $e($tabMeta['label']) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($activeTab === 'overview'): ?>
                <a href="#freunde" data-mnc-prof-tab="freunde">Freunde<?= count($friends) > 0 ? ' (' . count($friends) . ')' : '' ?></a>
            <?php else: ?>
                <a href="index.php?route=profile&amp;id=<?= $profileId ?>&amp;tab=overview#freunde">Freunde<?= count($friends) > 0 ? ' (' . count($friends) . ')' : '' ?></a>
            <?php endif; ?>
        </nav>

        <?php if ($activeTab !== 'overview'): ?>
            <section class="mnc-card"><?= $pluginTabHtml ?></section>
        <?php else: ?>
            <div data-mnc-prof-pane="infos">
                <div class="mnc-prof-subcard">
                    <div class="mnc-prof-subcard-head">Account-Informationen</div>
                    <table class="mnc-prof-info-tbl">
                        <tbody>
                            <tr><th>Geschlecht</th><td><?= $e($genderText) ?></td></tr>
                            <?php if ($birthdayText !== ''): ?>
                                <tr><th>Geburtstag</th><td><?= $e($birthdayText) ?></td></tr>
                            <?php endif; ?>
                            <?php if ($herkunftText !== ''): ?>
                                <tr><th>Herkunft</th><td><?= $profFlag !== '' ? $profFlag . ' ' : '' ?><?= $e($herkunftText) ?></td></tr>
                            <?php endif; ?>
                            <tr><th>Mitglied seit</th><td><?= $e(date('d.m.Y', max(1, (int)$profile['created_at']))) ?></td></tr>
                            <tr>
                                <th>Zuletzt online</th>
                                <td>
                                    <?php if (!empty($profile['is_ghost'])): ?>
                                        <span class="mnc-muted">Verborgen (Geist-Modus)</span>
                                    <?php elseif ((int)$profile['last_activity_at'] > 0): ?>
                                        <?= $e(date('d.m.Y - H:i', (int)$profile['last_activity_at'])) ?>
                                    <?php else: ?>
                                        <span class="mnc-muted">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php if ((int)($profile['last_login_at'] ?? 0) > 0 && empty($profile['is_ghost'])): ?>
                                <tr><th>Letzte Anmeldung</th><td><?= $e(date('d.m.Y - H:i', (int)$profile['last_login_at'])) ?></td></tr>
                            <?php endif; ?>
                            <tr>
                                <th>Benutzerstatus</th>
                                <td>
                                    <div><strong><?= $e($roleLabel) ?></strong>
                                    <?php if (is_array($forumRank ?? null)): ?>
                                        &middot; <span style="color:#<?= $e($forumRank['badge_color']) ?>;font-weight:600;"><?= $e($forumRank['title']) ?></span>
                                    <?php endif; ?>
                                    </div>
                                    <div class="mnc-prof-stars" aria-hidden="true"><?= str_repeat('★', $starCount) ?></div>
                                </td>
                            </tr>
                            <tr>
                                <th>Online-Status</th>
                                <td><?= $isOnline ? '<strong style="color:#15803d;">&#9679; Online</strong>' : '<span class="mnc-muted">&#9675; Offline</span>' ?></td>
                            </tr>
                            <tr>
                                <th>Benutzergruppe</th>
                                <td>
                                    <?php if ($profileGroup !== null): ?>
                                        <strong><?= $e($profileGroup['name']) ?></strong>
                                    <?php else: ?>
                                        <?= $statusColors->renderUsername((string)$profile['username'], (string)$profile['role_slug'], 'body', null, $isMainAdmin) ?> <span class="mnc-muted">ist in keiner Benutzergruppe</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php if (trim((string)($profile['phone'] ?? '')) !== ''): ?>
                                <tr><th>Telefonnummer</th><td><?= $e((string)$profile['phone']) ?></td></tr>
                            <?php endif; ?>
                            <?php if (trim((string)($profile['postal_code'] ?? '')) !== '' || trim((string)($profile['city'] ?? '')) !== ''): ?>
                                <tr>
                                    <th>PLZ<?= trim((string)($profile['city'] ?? '')) !== '' ? ' / Ort' : '' ?></th>
                                    <td><?= $e(trim((string)($profile['postal_code'] ?? '') . ' ' . (string)($profile['city'] ?? ''))) ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <th>Beiträge &amp; Aufrufe</th>
                                <td>Forenposts: <strong><?= (int)($forumPostCount ?? 0) ?></strong> &middot; Kommentare: <strong><?= (int)($commentCount ?? 0) ?></strong> &middot; Profilaufrufe: <strong><?= (int)$profile['profile_views'] ?></strong></td>
                            </tr>
                            <?php foreach (($customFields ?? []) as $cf): ?>
                                <?php $cfVal = (string)($cf['value'] ?? ''); ?>
                                <?php if ($cfVal === '' || ((string)$cf['field_type'] === 'checkbox' && $cfVal !== '1')) { continue; } ?>
                                <tr>
                                    <th><?= $e($cf['label']) ?></th>
                                    <td>
                                        <?php if ((string)$cf['field_type'] === 'url'): ?>
                                            <a href="<?= $e($cfVal) ?>" target="_blank" rel="noopener noreferrer"><?= $e($cfVal) ?></a>
                                        <?php elseif ((string)$cf['field_type'] === 'checkbox'): ?>
                                            Ja
                                        <?php elseif ((string)$cf['field_type'] === 'textarea'): ?>
                                            <?= nl2br($e($cfVal)) ?>
                                        <?php else: ?>
                                            <?= $e($cfVal) ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php
            $memberDays = max(1.0, (time() - max(1, (int)($profile['created_at'] ?? time()))) / 86400.0);
            $postsPerDay = number_format(((int)($forumPostCount ?? 0)) / $memberDays, 1, ',', '.');
            $fTopicCount = (int)($forumTopicCount ?? 0);
            $fRankStars = max(1, min(10, (int)($forumRankStars ?? 1)));
            $fRankTitle = is_array($forumRank ?? null) ? (string)$forumRank['title'] : 'Mitglied';
            $fRankColor = is_array($forumRank ?? null) && !empty($forumRank['badge_color']) ? '#' . ltrim((string)$forumRank['badge_color'], '#') : '#2563eb';
            $latestTop = is_array($latestUserTopic ?? null) ? $latestUserTopic : null;
            ?>
            <div data-mnc-prof-pane="forum" style="display:none;" aria-label="Letzte Aktivitäten">
                <div class="mnc-prof-subcard">
                    <div class="mnc-prof-subcard-head">Foren-Aktivität</div>
                    <table class="mnc-prof-info-tbl">
                        <tbody>
                            <tr>
                                <th>Forenrang</th>
                                <td>
                                    <div><?= $e($fRankTitle) ?></div>
                                    <div style="color:<?= $e($fRankColor) ?>;letter-spacing:1px;font-size:0.82rem;line-height:1.1;margin-top:2px;" aria-hidden="true"><?= str_repeat('★', $fRankStars) ?></div>
                                </td>
                            </tr>
                            <tr>
                                <th>Beiträge</th>
                                <td><strong><?= (int)($forumPostCount ?? 0) ?></strong> <span class="mnc-muted">(<?= $e($postsPerDay) ?> pro Tag)</span></td>
                            </tr>
                            <tr>
                                <th>Erstellte Themen</th>
                                <td><strong><?= $fTopicCount ?></strong></td>
                            </tr>
                            <tr>
                                <th>Letzte Beiträge</th>
                                <td>
                                    <?php if ($rPosts === []): ?>
                                        <span class="mnc-muted">Noch keine Forenbeiträge vorhanden.</span>
                                    <?php else: ?>
                                        <div style="display:flex;flex-direction:column;gap:6px;">
                                            <?php foreach (array_slice($rPosts, 0, 3) as $rp): ?>
                                                <div>
                                                    <a href="index.php?route=forum-topic&amp;id=<?= (int)$rp['topic_id'] ?>#post-<?= (int)$rp['post_id'] ?>" style="font-weight:700;"><?= $e($rp['topic_title']) ?></a>
                                                    <div style="font-size:0.7rem;" class="mnc-muted">
                                                        <?php if (!empty($rp['board_title'])): ?>
                                                            in <a href="index.php?route=forum-board&amp;id=<?= (int)($rp['board_id'] ?? 0) ?>"><?= $e((string)$rp['board_title']) ?></a> &middot;
                                                        <?php endif; ?>
                                                        <?= $e(date('d.m.Y - H:i', (int)$rp['created_at'])) ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Neuestes Thema</th>
                                <td>
                                    <?php if ($latestTop !== null): ?>
                                        <a href="index.php?route=forum-topic&amp;id=<?= (int)$latestTop['topic_id'] ?>" style="font-weight:700;"><?= $e((string)$latestTop['topic_title']) ?></a>
                                        <?php if (!empty($latestTop['board_title'])): ?>
                                            <span class="mnc-muted">in</span> <a href="index.php?route=forum-board&amp;id=<?= (int)$latestTop['board_id'] ?>"><?= $e((string)$latestTop['board_title']) ?></a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="mnc-muted">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php if ($rComms !== []): ?>
                                <tr>
                                    <th>Letzte Kommentare</th>
                                    <td>
                                        <div style="display:flex;flex-direction:column;gap:4px;">
                                            <?php foreach (array_slice($rComms, 0, 3) as $rc): ?>
                                                <?php $cRoute = match ((string)$rc['content_type']) { 'article' => 'articles', 'download' => 'downloads', default => 'news' }; ?>
                                                <div><a href="index.php?route=<?= $cRoute ?>&amp;id=<?= (int)$rc['target_id'] ?>#comments" style="font-weight:600;"><?= $e($rc['content_title']) ?></a> <span class="mnc-muted" style="font-size:0.7rem;">(<?= date('d.m.Y', (int)$rc['created_at']) ?>)</span></div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?= $forumTabExtra ?>
            </div>

            <div data-mnc-prof-pane="gamer" style="display:none;">
                <div class="mnc-prof-subcard">
                    <div class="mnc-prof-subcard-head"><?= $e((string)($gamerCardTitle ?? 'Gamer Infos')) ?></div>
                    <?php
                    $filledGamerIds = [];
                    foreach ($gamerIds as $gi) {
                        $gVal = trim((string)($profile[$gi['key']] ?? ''));
                        if ($gVal !== '') {
                            $gi['value'] = $gVal;
                            $filledGamerIds[] = $gi;
                        }
                    }
                    $hasAnyGamer = $filledGamerIds !== [] || $gamerInfosExtraHtml !== '';
                    ?>
                    <?php if (!$hasAnyGamer): ?>
                        <div style="padding:0.75rem 0.9rem;"><p class="mnc-muted" style="margin:0;">Keine Gaming-IDs hinterlegt.</p></div>
                    <?php else: ?>
                        <table class="mnc-prof-info-tbl">
                            <tbody>
                                <?php if ($filledGamerIds !== []): ?>
                                    <tr>
                                        <th>Gaming-IDs</th>
                                        <td>
                                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                                <?php foreach ($filledGamerIds as $gi): ?>
                                                    <span class="mnc-gamer-id-pill">
                                                        <?= Icons::svg($gi['ico'], 15) ?>
                                                        <span><?= $e($gi['label']) ?>:</span>
                                                        <strong><?= $e($gi['value']) ?></strong>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?= $gamerInfosExtraHtml ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <div data-mnc-prof-pane="kontakt" style="display:none;">
                <div class="mnc-prof-subcard">
                    <div class="mnc-prof-subcard-head">Kontaktmöglichkeiten</div>
                    <table class="mnc-prof-info-tbl">
                        <tbody>
                            <tr>
                                <th>Private Nachricht</th>
                                <td>
                                    <?php if (($profile['pm_allow'] ?? 'all') === 'none'): ?>
                                        <span class="mnc-muted">Wünscht keine PNs</span>
                                    <?php else: ?>
                                        <a href="index.php?route=pm-compose&amp;to=<?= urlencode((string)$profile['username']) ?>" title="Private Nachricht an <?= $e($profile['username']) ?> senden" style="display:inline-flex;align-items:center;gap:5px;"><?= Icons::svg('mail-gold', 16) ?></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>E-Mail</th>
                                <td>
                                    <?php if (!empty($profile['email_visible']) && $viewerId > 0): ?>
                                        <a href="mailto:<?= $e($profile['email']) ?>" title="E-Mail an <?= $e($profile['username']) ?> senden" style="display:inline-flex;align-items:center;gap:5px;"><?= Icons::svg('mail', 16) ?></a>
                                    <?php elseif (!empty($profile['email_visible'])): ?>
                                        <span class="mnc-muted" title="Anmelden, um E-Mail zu sehen"><?= Icons::svg('mail', 16) ?></span>
                                    <?php else: ?>
                                        <span class="mnc-muted">Wünscht keine E-Mails</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Homepage</th>
                                <td>
                                    <?php if (trim((string)$profile['homepage']) !== ''): ?>
                                        <a href="<?= $e($profile['homepage']) ?>" target="_blank" rel="noopener noreferrer" title="<?= $e($profile['homepage']) ?>" style="display:inline-flex;align-items:center;gap:5px;"><?= Icons::svg('home', 16) ?></a>
                                    <?php else: ?>
                                        <span class="mnc-muted">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Discord</th>
                                <td>
                                    <?php if (trim((string)$profile['discord']) !== ''): ?>
                                        <span style="display:inline-flex;align-items:center;gap:6px;"><?= Icons::svg('discord', 15) ?> <?= $e($profile['discord']) ?></span>
                                    <?php else: ?>
                                        <span class="mnc-muted">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Facebook Messenger</th>
                                <td>
                                    <?php if (trim((string)$profile['messenger']) !== ''): ?>
                                        <span style="display:inline-flex;align-items:center;gap:6px;"><?= Icons::svg('messenger', 15) ?> <?= $e($profile['messenger']) ?></span>
                                    <?php else: ?>
                                        <span class="mnc-muted">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>WhatsApp</th>
                                <td>
                                    <?php if (trim((string)$profile['whatsapp']) !== ''): ?>
                                        <span style="display:inline-flex;align-items:center;gap:6px;"><?= Icons::svg('whatsapp', 15) ?> <?= $e($profile['whatsapp']) ?></span>
                                    <?php else: ?>
                                        <span class="mnc-muted">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Freundschaft</th>
                                <td>
                                    <div style="display:inline-flex;align-items:center;gap:9px;">
                                        <?php if ($viewerId > 0 && $viewerId === $profileId): ?>
                                            <a href="index.php?route=account&amp;tab=friends" title="Freundesliste verwalten" style="display:inline-flex;align-items:center;"><?= Icons::svg('users', 16) ?></a>
                                        <?php elseif ($viewerId > 0): ?>
                                            <form method="post" action="index.php?route=profile&amp;id=<?= $profileId ?>" style="margin:0;display:inline-flex;">
                                                <?php if ($friendshipStatus === 'none'): ?>
                                                    <input type="hidden" name="friend_action" value="add">
                                                    <button type="submit" title="Als Freund hinzufügen" style="background:none;border:0;padding:0;cursor:pointer;display:inline-flex;"><?= Icons::svg('users', 16) ?></button>
                                                <?php elseif ($friendshipStatus === 'incoming_pending'): ?>
                                                    <input type="hidden" name="friend_action" value="accept">
                                                    <button type="submit" title="Freundschaftsanfrage annehmen" style="background:none;border:0;padding:0;cursor:pointer;display:inline-flex;"><?= Icons::svg('users', 16) ?></button>
                                                <?php else: ?>
                                                    <input type="hidden" name="friend_action" value="remove">
                                                    <button type="submit" title="Freund entfernen / Anfrage zurückziehen" style="background:none;border:0;padding:0;cursor:pointer;display:inline-flex;"><?= Icons::svg('users', 16) ?></button>
                                                <?php endif; ?>
                                            </form>
                                        <?php else: ?>
                                            <a href="index.php?route=login" title="Anmelden für Freundschaftsanfrage" style="display:inline-flex;align-items:center;opacity:0.6;"><?= Icons::svg('users', 16) ?></a>
                                        <?php endif; ?>
                                        <?php if (!empty($profile['profile_gb_enabled'])): ?>
                                            <a href="#profile-gb" data-mnc-open-prof-tab="guestbook" title="Profil-Gästebuch öffnen" style="display:inline-flex;align-items:center;"><?= Icons::svg('book', 16) ?></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div data-mnc-prof-pane="freunde" style="display:none;">
                <?php $fCount = count($friends); ?>
                <div class="mnc-prof-subcard">
                    <div class="mnc-prof-subcard-head">Freunde von <?= $e($profile['username']) ?></div>
                    <table class="mnc-prof-info-tbl">
                        <tbody>
                            <tr>
                                <th>Freundes-Statistik</th>
                                <td><strong><?= $e($profile['username']) ?></strong> hat <strong><?= $fCount ?></strong> <?= $fCount === 1 ? 'Freund' : 'Freunde' ?> und steht in <strong><?= $fCount ?></strong> <?= $fCount === 1 ? 'Freundesliste' : 'Freundeslisten' ?>.</td>
                            </tr>
                            <tr>
                                <th>Freundesliste</th>
                                <td>
                                    <?php if ($friends === []): ?>
                                        <span class="mnc-muted">Noch keine Freunde verknüpft.</span>
                                    <?php else: ?>
                                        <div class="mnc-prof-friend-chips">
                                            <?php foreach ($friends as $f): ?>
                                                <?php $fOn = empty($f['is_ghost']) && (int)($f['last_activity_at'] ?? 0) >= (time() - 900); ?>
                                                <span class="mnc-prof-friend-chip">
                                                    <span class="mnc-prof-friend-dot<?= $fOn ? ' is-on' : '' ?>" title="<?= $fOn ? 'Online' : 'Offline' ?>"></span>
                                                    <?= $statusColors->renderUsername((string)$f['username'], (string)$f['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$f['id'], !empty($f['is_main_admin'])) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if (!empty($profile['profile_gb_enabled'])): ?>
                <div data-mnc-prof-pane="guestbook" id="profile-gb" style="display:none;">
                    <div class="mnc-prof-subcard">
                        <div class="mnc-prof-subcard-head"><?= Icons::svg('book', 14) ?> Profil-Gästebuch von <?= $e($profile['username']) ?> (<?= count($pgbEntries) ?>)</div>
                        <div style="padding:0.75rem 0.9rem;">
                            <?php if ($pgbEntries === []): ?>
                                <p class="mnc-muted" style="margin:0 0 0.75rem;">Noch keine Einträge im Profil-Gästebuch vorhanden.</p>
                            <?php else: ?>
                                <?php foreach ($pgbEntries as $entry): ?>
                                    <div class="mnc-comment-item">
                                        <div class="mnc-comment-head">
                                            <span>
                                                <?= $statusColors->renderUsername((string)($entry['user_username'] ?: $entry['author_name']), (string)($entry['user_role_slug'] ?: 'user'), 'body', (int)$entry['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$entry['author_id'] : null, !empty($entry['user_is_main_admin'])) ?>
                                                <span class="mnc-muted">&middot; <?= $e(date('d.m.Y H:i', max(1, (int)$entry['created_at']))) ?></span>
                                            </span>
                                            <?php if ($viewerId > 0 && ($viewerId === $profileId || $viewerId === (int)$entry['author_id'] || !empty($canModeratePgb))): ?>
                                                <form method="post" action="index.php?route=profile&amp;id=<?= $profileId ?>" class="mnc-nav-inline-form">
                                                    <input type="hidden" name="pgb_action" value="delete">
                                                    <input type="hidden" name="entry_id" value="<?= (int)$entry['id'] ?>">
                                                    <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Löschen</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                        <div><?= Bbcode::toHtml((string)$entry['body']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <?php if ($viewerId > 0): ?>
                                <form method="post" action="index.php?route=profile&amp;id=<?= $profileId ?>" class="mnc-form" style="margin-top:0.75rem;">
                                    <input type="hidden" name="pgb_action" value="add">
                                    <div class="mnc-field">
                                        <label for="mnc-pgb-body">Eintrag ins Profil-Gästebuch schreiben</label>
                                        <textarea id="mnc-pgb-body" name="body" rows="4" data-mnc-bbcode="1" required maxlength="2000"></textarea>
                                    </div>
                                    <div style="display:flex;gap:0.45rem;flex-wrap:wrap;">
                                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Eintrag speichern</button>
                                        <button type="button" class="mnc-btn mnc-btn-sm" data-mnc-preview-for="mnc-pgb-body">Vorschau</button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <p class="mnc-muted" style="margin:0.5rem 0 0;"><a href="index.php?route=login">Melde dich an</a>, um einen Eintrag zu hinterlassen.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <aside>
        <div class="mnc-prof-side-card" data-mnc-prof-media="1">
            <div class="mnc-prof-media-tabs">
                <button type="button" class="mnc-prof-media-btn is-active" data-mnc-media-tab="av">Avatar</button>
                <button type="button" class="mnc-prof-media-btn" data-mnc-media-tab="ph">Foto</button>
            </div>
            <div class="mnc-prof-media-body" data-mnc-media-pane="av">
                <?php if ((string)$profile['avatar_path'] !== ''): ?>
                    <img src="<?= $e($profile['avatar_path']) ?>" alt="Avatar von <?= $e($profile['username']) ?>">
                <?php else: ?>
                    <span class="mnc-avatar" style="width:96px;height:96px;font-size:2.2rem;border-radius:10px;"><?= $e($initial) ?></span>
                <?php endif; ?>
            </div>
            <div class="mnc-prof-media-body" data-mnc-media-pane="ph" style="display:none;">
                <?php if ($canViewPhoto): ?>
                    <a href="<?= $e($profile['photo_path']) ?>" data-mnc-lightbox="1">
                        <img src="<?= $e($profile['photo_path']) ?>" alt="Foto von <?= $e($profile['username']) ?>">
                    </a>
                <?php else: ?>
                    <p class="mnc-muted" style="margin:1.2rem 0;font-size:0.8rem;">Kein sichtbares Benutzerfoto vorhanden.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($profile['profile_gb_enabled'])): ?>
            <div class="mnc-prof-side-card">
                <div class="mnc-prof-subcard-head" style="text-align:center;">Profil-Gästebuch</div>
                <div style="padding:0.65rem;text-align:center;">
                    <a class="mnc-btn mnc-btn-sm" href="#profile-gb" data-mnc-open-prof-tab="guestbook" style="width:100%;"><?= Icons::svg('book', 13) ?> Gästebuch öffnen</a>
                </div>
            </div>
        <?php endif; ?>
    </aside>
</div>

<?php if ($activeTab === 'overview'): ?>
    <?php if ($quoteText !== '' || $hobbiesText !== ''): ?>
        <div class="mnc-prof-dual">
            <div class="mnc-prof-subcard" style="margin-bottom:0;">
                <div class="mnc-prof-subcard-head">Zitat</div>
                <div style="padding:0.7rem 0.9rem;font-size:0.83rem;"><?= $quoteText !== '' ? nl2br($e($quoteText)) : '<span class="mnc-muted">&ndash;</span>' ?></div>
            </div>
            <div class="mnc-prof-subcard" style="margin-bottom:0;">
                <div class="mnc-prof-subcard-head">Hobbies</div>
                <div style="padding:0.7rem 0.9rem;font-size:0.83rem;"><?= $hobbiesText !== '' ? nl2br($e($hobbiesText)) : '<span class="mnc-muted">&ndash;</span>' ?></div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ((string)$profile['bio'] !== ''): ?>
        <div class="mnc-prof-subcard mnc-prof-fullwidth">
            <div class="mnc-prof-subcard-head">Über mich</div>
            <div style="padding:0.7rem 0.9rem;"><?= nl2br($e($profile['bio'])) ?></div>
        </div>
    <?php endif; ?>

    <?php if ($sigRendered !== ''): ?>
        <div class="mnc-prof-subcard mnc-prof-fullwidth">
            <div class="mnc-prof-subcard-head">Signatur</div>
            <div class="mnc-profile-sig" style="padding:0.75rem 0.9rem;text-align:center;"><?= $sigRendered ?></div>
        </div>
    <?php endif; ?>
<?php endif; ?>
