<?php
declare(strict_types=1);

use MyNextCMS\Models\User;
use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $users */
/** @var array<string, array<string, mixed>> $roles */
/** @var array<int, array<string, mixed>> $groups */
/** @var array<string, string> $countries */
/** @var array<string, list<string>> $regions */
/** @var int $uidFilter */
/** @var string $search */
/** @var string $roleFilter */
/** @var int $groupFilter */
/** @var string $statusFilter */
/** @var string $onlineDays */
/** @var string $countryFilter */
/** @var string $regionFilter */
/** @var bool $canManage */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('users', 14) ?> Benutzer Übersicht (<?= count($users) ?>)</span>
        <?php if ($canManage): ?>
            <span style="display:flex;gap:0.3rem;flex-wrap:wrap;">
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=user-edit" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('plus', 12) ?> Neuer Benutzer</a>
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=user-signatures" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('image', 12) ?> Signatur-Bilder</a>
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=users-cleanup" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('trash', 12) ?> Bereinigung</a>
            </span>
        <?php endif; ?>
    </h2>

    <form method="get" action="index.php" style="margin:0;">
        <input type="hidden" name="route" value="users">
        <div class="mnc-filter-bar">
            <input type="number" name="uid" min="0" value="<?= $uidFilter > 0 ? $uidFilter : '' ?>" placeholder="ID" style="width:65px;" title="Benutzer-ID">
            <input type="text" name="q" value="<?= $e($search) ?>" placeholder="Name / Nick / E-Mail…" style="width:170px;">
            <select name="online_days" style="width:130px;" title="Online in den letzten Tagen">
                <option value="all" <?= $onlineDays === 'all' ? 'selected' : '' ?>>Online: Beliebig</option>
                <option value="1" <?= $onlineDays === '1' ? 'selected' : '' ?>>Heute (24 Std.)</option>
                <option value="7" <?= $onlineDays === '7' ? 'selected' : '' ?>>Letzte 7 Tage</option>
                <option value="30" <?= $onlineDays === '30' ? 'selected' : '' ?>>Letzte 30 Tage</option>
                <option value="90" <?= $onlineDays === '90' ? 'selected' : '' ?>>Letzte 90 Tage</option>
                <option value="365" <?= $onlineDays === '365' ? 'selected' : '' ?>>Letzte 365 Tage</option>
                <option value="never" <?= $onlineDays === 'never' ? 'selected' : '' ?>>Noch nie online</option>
            </select>
            <select name="status" style="width:115px;" title="Konto-Status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Alle Status</option>
                <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Aktiv</option>
                <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Ausstehend</option>
                <option value="2" <?= $statusFilter === '2' ? 'selected' : '' ?>>Gesperrt</option>
            </select>
            <select name="group_id" style="width:125px;" title="Benutzergruppe">
                <option value="0">Alle Gruppen</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= (int)$g['id'] ?>" <?= $groupFilter === (int)$g['id'] ? 'selected' : '' ?>><?= $e($g['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="role" style="width:115px;" title="Rolle">
                <option value="">Alle Rollen</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= $e($r['slug']) ?>" <?= $roleFilter === $r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="country" style="width:110px;" title="Land">
                <option value="">Alle Länder</option>
                <?php foreach ($countries as $cCode => $cLabel): ?>
                    <option value="<?= $e($cCode) ?>" <?= $countryFilter === $cCode ? 'selected' : '' ?>><?= $e($cLabel) ?> (<?= $e($cCode) ?>)</option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="region" list="mncRegionFilterList" value="<?= $e($regionFilter) ?>" placeholder="Region…" style="width:105px;">
            <datalist id="mncRegionFilterList">
                <?php foreach ($regions as $rCountry => $rList): ?>
                    <?php foreach ($rList as $rName): ?>
                        <option value="<?= $e($rName) ?>"><?= $e($rName) ?> (<?= $e($rCountry) ?>)</option>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </datalist>
            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm"><?= Icons::svg('search', 12) ?> Filtern</button>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=users">Reset</a>
        </div>
    </form>

    <div class="mnc-table-wrap">
        <table class="mnc-table" style="margin:0;border:0;">
            <thead>
                <tr>
                    <th style="width:55px;">ID</th>
                    <th>Benutzer / Nickname</th>
                    <th>E-Mail</th>
                    <th>Rolle / Gruppe</th>
                    <th>Herkunft</th>
                    <th>Zuletzt aktiv</th>
                    <th style="width:75px;">Status</th>
                    <th style="width:215px;">Aktionen</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($users === []): ?>
                <tr><td colspan="8" class="mnc-muted" style="text-align:center;padding:1rem;">Keine Benutzer für die gewählten Filter gefunden.</td></tr>
            <?php endif; ?>
            <?php foreach ($users as $u): ?>
                <?php
                $uid = (int)$u['id'];
                $isMain = !empty($u['is_main_admin']);
                $grp = $groups[(int)$u['group_id']] ?? null;
                $cCode = strtoupper((string)($u['country_code'] ?? ''));
                $reg = (string)($u['region'] ?? '');
                ?>
                <tr>
                    <td>#<?= $uid ?></td>
                    <td>
                        <?= $statusColors->renderUsername((string)$u['username'], (string)$u['role_slug'], 'body', '../index.php?route=profile&id=' . $uid, $isMain) ?>
                        <?php if (!empty($u['nickname']) && (string)$u['nickname'] !== (string)$u['username']): ?>
                            <div class="mnc-muted" style="font-size:11px;">Nick: <?= $e($u['nickname']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($u['profile_edit_locked'])): ?>
                            <span class="mnc-pill mnc-pill-warn" title="Profilbearbeitung gesperrt">Profil gesperrt</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $e($u['email']) ?></td>
                    <td>
                        <?= $statusColors->renderRoleBadge((string)$u['role_slug'], $isMain) ?>
                        <?php if ($grp !== null): ?>
                            <div class="mnc-muted" style="font-size:11px;"><?= $e($grp['name']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($cCode !== '' || $reg !== ''): ?>
                            <?= $e($countries[$cCode] ?? $cCode) ?><?= $reg !== '' ? ' / ' . $e($reg) : '' ?>
                        <?php else: ?>
                            <span class="mnc-muted">&mdash;</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$u['last_activity_at'] > 0): ?>
                            <?= $e(date('d.m.Y H:i', (int)$u['last_activity_at'])) ?>
                        <?php else: ?>
                            <span class="mnc-muted">Nie</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$u['status'] === User::STATUS_ACTIVE): ?>
                            <span class="mnc-pill mnc-pill-ok">Aktiv</span>
                        <?php elseif ((int)$u['status'] === User::STATUS_PENDING): ?>
                            <span class="mnc-pill mnc-pill-warn">Offen</span>
                        <?php else: ?>
                            <span class="mnc-pill mnc-pill-err">Gesperrt</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($canManage): ?>
                            <div class="mnc-acp-ico-actions">
                                <a class="mnc-acp-icobtn" href="index.php?route=user-edit&amp;id=<?= $uid ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= Icons::svg('edit', 17) ?></a>
                                <?php if (!$isMain): ?>
                                    <?php if ((int)$u['status'] !== User::STATUS_ACTIVE): ?>
                                        <form method="post" action="index.php?route=users" class="mnc-nav-inline-form">
                                            <input type="hidden" name="user_action" value="activate">
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <button type="submit" class="mnc-acp-icobtn" title="Aktivieren" aria-label="Aktivieren"><?= Icons::svg('check-circle', 17) ?></button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="index.php?route=users" class="mnc-nav-inline-form">
                                            <input type="hidden" name="user_action" value="ban">
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <button type="submit" class="mnc-acp-icobtn" title="Sperren" aria-label="Sperren"><?= Icons::svg('lock', 17) ?></button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="index.php?route=users" class="mnc-nav-inline-form">
                                        <input type="hidden" name="user_action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $uid ?>">
                                        <button type="submit" class="mnc-acp-icobtn" title="Löschen" aria-label="Löschen" onclick="return confirm('Benutzer wirklich dauerhaft löschen?');"><?= Icons::svg('delete-circle', 17) ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
