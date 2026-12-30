<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, mixed> $info */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
?>
<div class="mnc-kpi-grid" style="margin-bottom:0.75rem;">
    <div class="mnc-kpi-card">
        <div class="mnc-kpi-label">Kategorien / Boards</div>
        <div class="mnc-kpi-value"><?= (int)$info['categories'] ?> / <?= (int)$info['boards'] ?></div>
    </div>
    <div class="mnc-kpi-card">
        <div class="mnc-kpi-label">Themen (Gelöst)</div>
        <div class="mnc-kpi-value"><?= (int)$info['topics'] ?> <small class="mnc-muted" style="font-size:0.75rem;">(<?= (int)$info['solved_topics'] ?>)</small></div>
    </div>
    <div class="mnc-kpi-card">
        <div class="mnc-kpi-label">Beiträge (&Oslash; / Thema)</div>
        <div class="mnc-kpi-value"><?= (int)$info['posts'] ?> <small class="mnc-muted" style="font-size:0.75rem;">(<?= $e((string)$info['posts_per_topic']) ?>)</small></div>
    </div>
    <div class="mnc-kpi-card">
        <div class="mnc-kpi-label">Forenumfragen / Stimmen</div>
        <div class="mnc-kpi-value"><?= (int)$info['polls'] ?> / <?= (int)$info['poll_votes'] ?></div>
    </div>
</div>

<div class="mnc-grid-2">
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
            <span><?= Icons::svg('bar-chart', 14) ?> Foreninformationen — Detail-Kennzahlen</span>
            <span style="display:flex;gap:0.25rem;">
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=forum-boards" style="<?= $headBtnStyle ?>">Boards</a>
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=forum-polls" style="<?= $headBtnStyle ?>">Umfragen</a>
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-section&amp;s=forum" style="<?= $headBtnStyle ?>">Konfig</a>
            </span>
        </h2>
        <div style="padding:0.7rem 0.85rem;">
            <dl class="mnc-kv" style="margin:0;">
                <dt>Gesperrte Boards</dt><dd><?= (int)$info['locked_boards'] ?></dd>
                <dt>Themen-Aufrufe gesamt</dt><dd><?= number_format((int)$info['total_views'], 0, ',', '.') ?></dd>
                <dt>Themen-Präfixe</dt><dd><?= (int)$info['prefixes'] ?></dd>
                <dt>Forenränge</dt><dd><?= (int)$info['ranks'] ?></dd>
                <dt>Foren-Ankündigungen</dt><dd><?= (int)$info['notices'] ?></dd>
                <dt>Dateianhänge im Forum</dt><dd><?= (int)$info['attachments'] ?></dd>
                <dt>Bedankungen (Bedankomat)</dt><dd><?= (int)$info['thanks'] ?></dd>
                <dt>Erster / Letzter Beitrag</dt>
                <dd>
                    <?= (int)$info['first_post_at'] > 0 ? $e(date('d.m.Y H:i', (int)$info['first_post_at'])) : '—' ?>
                    /
                    <?= (int)$info['last_post_at'] > 0 ? $e(date('d.m.Y H:i', (int)$info['last_post_at'])) : '—' ?>
                </dd>
            </dl>
        </div>
    </section>

    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('check-circle', 14) ?> Foren-Wartung</h2>
        <form method="post" action="index.php?route=forum-info" style="margin:0;">
            <input type="hidden" name="info_action" value="recount_all">
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Zähler abgleichen</strong><span>Hilfreich nach Massen-Löschungen oder Importen.</span></div>
                    <div class="mnc-edit-ctrl"><span class="mnc-muted">Berechnet die gespeicherten Antwort-, Themen-, Beitrags- und Letzter-Beitrag-Zähler für alle Boards und Themen exakt aus den Rohdaten neu.</span></div>
                </div>
            </div>
            <div class="mnc-edit-footbar mnc-edit-footbar-center">
                <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check-circle', 14) ?> Alle Board- &amp; Themen-Zähler neu berechnen</button>
            </div>
        </form>
    </section>
</div>

<div class="mnc-grid-2">
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('message-square', 14) ?> Aktivste Boards</h2>
        <?php if (empty($info['top_boards'])): ?>
            <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Noch keine Foren-Boards vorhanden.</p>
        <?php else: ?>
            <div class="mnc-table-wrap">
                <table class="mnc-table" style="margin:0;border:0;">
                    <thead><tr><th>Board</th><th>Themen</th><th>Beiträge</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ((array)$info['top_boards'] as $b): ?>
                        <tr>
                            <td><a href="../index.php?route=forum-board&amp;id=<?= (int)$b['id'] ?>" target="_blank" rel="noopener"><?= $e($b['title']) ?></a></td>
                            <td><?= (int)$b['topics_count'] ?></td>
                            <td><strong><?= (int)$b['posts_count'] ?></strong></td>
                            <td><?= !empty($b['is_locked']) ? '<span class="mnc-pill mnc-pill-warn">Gesperrt</span>' : '<span class="mnc-pill mnc-pill-ok">Offen</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('users', 14) ?> Aktivste Foren-Autoren</h2>
        <?php if (empty($info['top_posters'])): ?>
            <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Noch keine Forenbeiträge vorhanden.</p>
        <?php else: ?>
            <div class="mnc-table-wrap">
                <table class="mnc-table" style="margin:0;border:0;">
                    <thead><tr><th>Benutzer</th><th>Echte Beiträge</th><th>Offset</th><th>Angezeigt</th></tr></thead>
                    <tbody>
                    <?php foreach ((array)$info['top_posters'] as $tp): ?>
                        <?php $raw = (int)$tp['raw_posts']; $off = (int)$tp['posts_offset']; ?>
                        <tr>
                            <td>
                                <?= $statusColors->renderUsername((string)$tp['username'], (string)($tp['role_slug'] ?? 'user'), 'body', 'index.php?route=user-edit&id=' . (int)$tp['author_id'], !empty($tp['is_main_admin'])) ?>
                            </td>
                            <td><?= $raw ?></td>
                            <td><?= $off !== 0 ? ($off > 0 ? '+' . $off : (string)$off) : '0' ?></td>
                            <td><strong><?= max(0, $raw + $off) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
