<?php
declare(strict_types=1);

/** @var array{topics: int, posts: int, members: int, newest_member: array<string, mixed>|null} $stats */
/** @var list<array<string, mixed>> $onlineToday */
/** @var list<array<string, mixed>> $onlineNowUsers */
/** @var int $onlineNowGuests */
/** @var list<array<string, mixed>> $todayBirthdays */
/** @var list<array<string, mixed>> $rolesLegend */
/** @var \MyNextCMS\Services\StatusColors $statusColors */

$onlineNowList = is_array($onlineNowUsers ?? null) ? $onlineNowUsers : [];
$guestsNow = (int)($onlineNowGuests ?? 0);
$birthdays = is_array($todayBirthdays ?? null) ? $todayBirthdays : [];
$legend = is_array($rolesLegend ?? null) ? $rolesLegend : [];
?>
<section class="mnc-f3-footstats">
    <div>
        Es ist / sind gerade <?= count($onlineNowList) ?> registrierte(r) Benutzer und <?= $guestsNow ?> Gäste online.
        <?php if (is_array($stats['newest_member'] ?? null)): ?>
            <?php $nm = $stats['newest_member']; ?>
            Neuestes Mitglied:
            <?= $statusColors->renderUsername(
                (string)$nm['username'],
                (string)$nm['role_slug'],
                'body',
                'index.php?route=profile&id=' . (int)$nm['id'],
                !empty($nm['is_main_admin'])
            ) ?>
        <?php endif; ?>
        <?php if ((int)($onlineRecordCount ?? 0) > 0): ?>
            <div style="margin-top:2px;">
                Mit <strong><?= (int)$onlineRecordCount ?></strong> Besuchern waren am
                <?= $e(date('d.m.Y - H:i', max(1, (int)($onlineRecordAt ?? time())))) ?>
                die meisten Besucher gleichzeitig online.
            </div>
        <?php endif; ?>
        <?php if ($onlineNowList !== []): ?>
            <div style="margin-top:3px;">
                <span class="mnc-muted">Registrierte Benutzer online:</span>
                <?php
                $onLinks = [];
                foreach ($onlineNowList as $ou) {
                    $onLinks[] = $statusColors->renderUsername(
                        (string)$ou['username'],
                        (string)$ou['role_slug'],
                        'body',
                        'index.php?route=profile&id=' . (int)$ou['id'],
                        !empty($ou['is_main_admin'])
                    );
                }
                echo implode(', ', $onLinks);
                ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($birthdays !== []): ?>
        <div class="mnc-f3-footstats-block">
            <strong>Wir gratulieren ganz herzlich zum Geburtstag:</strong><br>
            <?php
            $bdLinks = [];
            foreach ($birthdays as $bd) {
                $bdLinks[] = $statusColors->renderUsername(
                    (string)$bd['username'],
                    (string)$bd['role_slug'],
                    'body',
                    'index.php?route=profile&id=' . (int)$bd['id'],
                    !empty($bd['is_main_admin'])
                ) . ' (' . (int)$bd['turns_age'] . ')';
            }
            echo implode(', ', $bdLinks);
            ?>
        </div>
    <?php endif; ?>

    <div class="mnc-f3-footstats-block">
        <strong>Wer war heute schon online?</strong> (<?= count($onlineToday) ?>)<br>
        <?php if ($onlineToday === []): ?>
            <span class="mnc-muted">Heute waren noch keine sichtbaren Mitglieder aktiv.</span>
        <?php else: ?>
            <?php
            $todayLinks = [];
            foreach ($onlineToday as $ou) {
                $todayLinks[] = $statusColors->renderUsername(
                    (string)$ou['username'],
                    (string)$ou['role_slug'],
                    'body',
                    'index.php?route=profile&id=' . (int)$ou['id'],
                    !empty($ou['is_main_admin'])
                );
            }
            echo implode(', ', $todayLinks);
            ?>
        <?php endif; ?>
    </div>

    <?php if ($legend !== []): ?>
        <div class="mnc-f3-legend-roles">
            <strong>Legende:</strong>
            <?php
            $sortedLegend = $legend;
            usort($sortedLegend, static function (array $a, array $b): int {
                $la = (int)($a['hierarchy_level'] ?? $a['level'] ?? 0);
                $lb = (int)($b['hierarchy_level'] ?? $b['level'] ?? 0);
                if ($la !== $lb) {
                    return $lb <=> $la;
                }
                return ((string)($b['slug'] ?? '') === 'mainadmin' ? 1 : 0) <=> ((string)($a['slug'] ?? '') === 'mainadmin' ? 1 : 0);
            });
            $legParts = [];
            foreach ($sortedLegend as $rl) {
                $legParts[] = $statusColors->renderUsername(
                    (string)($rl['label'] ?? $rl['name'] ?? $rl['slug'] ?? ''),
                    (string)($rl['slug'] ?? 'user'),
                    'body',
                    null,
                    (string)($rl['slug'] ?? '') === 'mainadmin'
                );
            }
            echo implode(' &nbsp;', $legParts);
            ?>
        </div>
    <?php endif; ?>

    <div class="mnc-f3-footstats-bar">
        <a href="index.php?route=forum-search&amp;mode=24h">Aktive Themen der letzten 24 Stunden</a> |
        <a href="index.php?route=forum-top-users">Foren-Topuser</a>
    </div>
</section>
