<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var list<array<string, mixed>> $admins */
/** @var list<array<string, mixed>> $globalMods */
/** @var list<array<string, mixed>> $forumMods */
/** @var int $totalTeam */
/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}> $boardTree */
/** @var int $boardsCount */
/** @var array{topics: int, posts: int, members: int, newest_member: array<string, mixed>|null} $stats */
/** @var list<array<string, mixed>> $onlineToday */
/** @var list<array<string, mixed>> $onlineNowUsers */
/** @var int $onlineNowGuests */
/** @var list<array<string, mixed>> $todayBirthdays */
/** @var list<array<string, mixed>> $rolesLegend */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$heroKicker = 'FORUM · TEAM';
$heroTitle = 'Foren-Team';
$heroActiveTab = 'team';
$siteName = $config->getString('site_name', 'MyNextCMS');
$onlineCutoff = time() - 900;

$renderTeamRow = static function (array $m, bool $withBoards = false) use ($statusColors, $onlineCutoff, $e): string {
    $uid = (int)$m['id'];
    $uname = (string)$m['username'];
    $isMain = !empty($m['is_main_admin']);
    $isOn = empty($m['is_ghost']) && (int)($m['last_activity_at'] ?? 0) >= $onlineCutoff;
    $pmOk = ($m['pm_allow'] ?? 'all') !== 'none';

    $out = '<tr>'
        . '<td class="mnc-team-user">'
        . '<span class="mnc-mem-dot' . ($isOn ? ' is-on' : '') . '" title="' . ($isOn ? 'Online' : 'Offline') . '"></span>'
        . '<a href="index.php?route=profile&amp;id=' . $uid . '" title="Profil von ' . $e($uname) . '" style="display:inline-flex;align-items:center;">' . Icons::svg('user', 14) . '</a>'
        . $statusColors->renderUsername($uname, (string)$m['role_slug'], 'body', 'index.php?route=profile&id=' . $uid, $isMain)
        . '</td>';

    if ($withBoards) {
        $boards = is_array($m['boards'] ?? null) ? $m['boards'] : [];
        if ($boards !== []) {
            $bLinks = [];
            foreach ($boards as $b) {
                $bLinks[] = '<a href="index.php?route=forum-board&amp;id=' . (int)$b['id'] . '">' . $e((string)$b['title']) . '</a>';
            }
            $out .= '<td class="mnc-team-boards">' . implode(', ', $bLinks) . '</td>';
        } else {
            $out .= '<td class="mnc-team-boards"><span class="mnc-muted">&ndash;</span></td>';
        }
    }

    $out .= '<td style="width:48px;text-align:center;">'
        . ($pmOk
            ? '<a href="index.php?route=pm-compose&amp;to=' . urlencode($uname) . '" title="Private Nachricht an ' . $e($uname) . '">' . Icons::svg('mail-gold', 15) . '</a>'
            : '<span class="mnc-mem-ico-off" title="Wünscht keine PNs">' . Icons::svg('mail-gold', 15) . '</span>')
        . '</td></tr>';

    return $out;
};
?>
<div class="mnc-f3-wrap" aria-label="Team-Übersicht (<?= (int)$totalTeam ?>)">
    <?php require dirname(__DIR__) . '/forum/_header.php'; ?>

    <div class="mnc-f3-crumb">
        <span><a href="index.php?route=forum">Forenübersicht</a> &rsaquo; Foren-Team</span>
    </div>

    <div class="mnc-team-stage">
        <h2 class="mnc-team-title">Das <?= $e($siteName) ?> - Webseite Team</h2>

        <?php if ($totalTeam === 0): ?>
            <div class="mnc-uc-panel" style="padding:1.2rem;text-align:center;">
                <p class="mnc-muted" style="margin:0;">Derzeit sind keine Team-Mitglieder eingetragen.</p>
            </div>
        <?php else: ?>
            <?php if ($admins !== []): ?>
                <section class="mnc-uc-panel mnc-team-card">
                    <div class="mnc-uc-bar"><span>Administratoren</span></div>
                    <table class="mnc-team-table">
                        <thead><tr><th>Benutzername</th><th style="width:48px;text-align:center;">PN</th></tr></thead>
                        <tbody>
                            <?php foreach ($admins as $m): ?><?= $renderTeamRow($m, false) ?><?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>

            <?php if ($globalMods !== []): ?>
                <section class="mnc-uc-panel mnc-team-card">
                    <div class="mnc-uc-bar"><span>Globale Moderatoren</span></div>
                    <table class="mnc-team-table">
                        <thead><tr><th>Benutzername</th><th style="width:48px;text-align:center;">PN</th></tr></thead>
                        <tbody>
                            <?php foreach ($globalMods as $m): ?><?= $renderTeamRow($m, false) ?><?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>

            <?php if ($forumMods !== []): ?>
                <section class="mnc-uc-panel mnc-team-card">
                    <div class="mnc-uc-bar"><span>Foren-Moderatoren</span></div>
                    <table class="mnc-team-table">
                        <thead><tr><th>Benutzername</th><th>Foren</th><th style="width:48px;text-align:center;">PN</th></tr></thead>
                        <tbody>
                            <?php foreach ($forumMods as $m): ?><?= $renderTeamRow($m, true) ?><?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($boardTree)): ?>
        <form method="get" action="index.php" class="mnc-f3-jump">
            <input type="hidden" name="route" value="forum-board">
            <label for="mncTeamForumJump"><strong>Gehe zu:</strong></label>
            <select id="mncTeamForumJump" name="id" onchange="if(this.value>0)this.form.submit();">
                <option value="0">Forenübersicht</option>
                <?php foreach ($boardTree as $grp): ?>
                    <?php if (!empty($grp['boards'])): ?>
                        <optgroup label="<?= $e((string)$grp['category']['title']) ?>">
                            <?php foreach ($grp['boards'] as $jb): ?>
                                <option value="<?= (int)$jb['id'] ?>">&rarr; <?= $e((string)$jb['title']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
        </form>
    <?php endif; ?>

    <?php require dirname(__DIR__) . '/forum/_footer_stats.php'; ?>
</div>
