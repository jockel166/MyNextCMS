<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $members */
/** @var int $total */
/** @var int $totalAllMembers */
/** @var int $page */
/** @var int $totalPages */
/** @var string $search */
/** @var string $roleFilter */
/** @var string $letter */
/** @var string $gender */
/** @var string $region */
/** @var string $sort */
/** @var string $dir */
/** @var list<string> $availableRegions */
/** @var array<string, array{id: int, slug: string, label: string, level: int, color_hex: string, is_system: int}> $roles */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$letter = (string)($letter ?? '');
$gender = (string)($gender ?? '');
$region = (string)($region ?? '');
$sort = (string)($sort ?? 'username');
$dir = (string)($dir ?? 'asc');
$totalAllMembers = (int)($totalAllMembers ?? $total);
$availableRegions = is_array($availableRegions ?? null) ? $availableRegions : [];
$viewerId = $currentUser !== null ? (int)$currentUser['id'] : 0;

$buildUrl = static function (array $overrides = []) use ($search, $roleFilter, $letter, $gender, $region, $sort, $dir): string {
    $params = [
        'route' => 'members',
        'q' => $search,
        'role' => $roleFilter,
        'letter' => $letter,
        'gender' => $gender,
        'region' => $region,
        'sort' => $sort,
        'dir' => $dir,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = (string)$v;
    }
    $clean = ['route' => 'members'];
    foreach ($params as $k => $v) {
        if ($k === 'route' || $v === '' || ($k === 'page' && $v === '1') || ($k === 'sort' && $v === 'username' && ($params['dir'] ?? 'asc') === 'asc') || ($k === 'dir' && $v === 'asc' && ($params['sort'] ?? 'username') === 'username')) {
            continue;
        }
        $clean[$k] = $v;
    }
    return 'index.php?' . http_build_query($clean);
};

$nextDir = static fn(string $col): string => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
$sortArrow = static fn(string $col): string => $sort === $col ? ($dir === 'desc' ? ' &#9660;' : ' &#9650;') : ' &#9662;';

$hasFilters = ($search !== '' || $roleFilter !== '' || $letter !== '' || $gender !== '' || $region !== '');

$rolePills = [];
foreach ($roles as $r) {
    $slug = (string)($r['slug'] ?? '');
    if ($slug === 'guest' || $slug === 'banned') {
        continue;
    }
    $rolePills[] = $r;
}
usort($rolePills, static fn(array $a, array $b): int => ((int)($b['level'] ?? 0)) <=> ((int)($a['level'] ?? 0)));

$onlineCutoff = time() - 900;
?>

<section class="mnc-uc-welcome has-tabs">
    <div>
        <div class="mnc-prof-eyebrow">COMMUNITY &middot; MITGLIEDERLISTE</div>
        <div class="mnc-uc-welcome-title">Registrierte Benutzer</div>
    </div>
    <div class="mnc-prof-hero-actions">
        <span class="mnc-prof-hero-pill"><?= $totalAllMembers ?> Benutzer</span>
    </div>
</section>

<section class="mnc-mem-filter is-attached">
    <!-- Zeile 1: A-Z Buchstaben-Leiste -->
    <div class="mnc-mem-az">
        <a href="<?= $e($buildUrl(['letter' => '', 'page' => '1'])) ?>" class="<?= $letter === '' ? 'is-active' : '' ?>">Alle</a>
        <?php foreach (range('A', 'Z') as $ch): ?>
            <a href="<?= $e($buildUrl(['letter' => $ch, 'page' => '1'])) ?>" class="<?= $letter === $ch ? 'is-active' : '' ?>"><?= $ch ?></a>
        <?php endforeach; ?>
    </div>

    <!-- Zeile 2: Geschlechts-Filter-Pills -->
    <div class="mnc-mem-genders">
        <a href="<?= $e($buildUrl(['gender' => '', 'page' => '1'])) ?>" class="mnc-mem-gbtn<?= $gender === '' ? ' is-active' : '' ?>" title="Alle Geschlechter">&#9794;/&#9792;</a>
        <a href="<?= $e($buildUrl(['gender' => 'm', 'page' => '1'])) ?>" class="mnc-mem-gbtn is-m<?= $gender === 'm' ? ' is-active' : '' ?>" title="Männlich">&#9794;</a>
        <a href="<?= $e($buildUrl(['gender' => 'w', 'page' => '1'])) ?>" class="mnc-mem-gbtn is-w<?= $gender === 'w' ? ' is-active' : '' ?>" title="Weiblich">&#9792;</a>
        <a href="<?= $e($buildUrl(['gender' => 'd', 'page' => '1'])) ?>" class="mnc-mem-gbtn is-d<?= $gender === 'd' ? ' is-active' : '' ?>" title="Divers">&#9895;</a>
    </div>

    <!-- Zeile 3: Benutzerstatus / Rollen-Pills in dynamischen ACP-Statusfarben -->
    <div class="mnc-mem-roles">
        <a href="<?= $e($buildUrl(['role' => '', 'page' => '1'])) ?>" class="mnc-mem-rpill<?= $roleFilter === '' ? ' is-active' : '' ?>">Alle</a>
        <?php foreach ($rolePills as $rp): ?>
            <?php
            $rSlug = (string)$rp['slug'];
            $rHex = preg_replace('/[^0-9a-fA-F]/', '', (string)($rp['color_hex'] ?? '15803d')) ?: '15803d';
            $isAct = ($roleFilter === $rSlug);
            $rStyle = $isAct
                ? 'background:#' . $rHex . ';border-color:#' . $rHex . ';color:#ffffff !important;'
                : 'color:#' . $rHex . ';border-color:color-mix(in srgb, #' . $rHex . ' 35%, var(--mnc-border));background:color-mix(in srgb, #' . $rHex . ' 9%, var(--mnc-surface));';
            ?>
            <a href="<?= $e($buildUrl(['role' => $rSlug, 'page' => '1'])) ?>" class="mnc-mem-rpill<?= $isAct ? ' is-active' : '' ?>" style="<?= $e($rStyle) ?>">
                <?= $e((string)$rp['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Zeile 4: Suche + Herkunft + Los -->
    <form method="get" action="index.php" class="mnc-mem-search">
        <input type="hidden" name="route" value="members">
        <?php if ($letter !== ''): ?><input type="hidden" name="letter" value="<?= $e($letter) ?>"><?php endif; ?>
        <?php if ($gender !== ''): ?><input type="hidden" name="gender" value="<?= $e($gender) ?>"><?php endif; ?>
        <?php if ($roleFilter !== ''): ?><input type="hidden" name="role" value="<?= $e($roleFilter) ?>"><?php endif; ?>
        <input type="text" name="q" value="<?= $e($search) ?>" placeholder="Benutzer suchen">
        <select name="region" aria-label="Herkunft filtern">
            <option value="">Keine Angabe</option>
            <?php foreach ($availableRegions as $regOpt): ?>
                <option value="<?= $e($regOpt) ?>" <?= $region === $regOpt ? 'selected' : '' ?>><?= $e($regOpt) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
        <?php if ($hasFilters): ?>
            <a href="index.php?route=members" class="mnc-muted" style="font-size:0.71rem;margin-left:4px;">Zurücksetzen</a>
        <?php endif; ?>
    </form>
</section>

<section class="mnc-uc-panel">
    <?php if ($members === []): ?>
        <div style="padding:1.25rem;text-align:center;" class="mnc-muted">Keine passenden Benutzer gefunden.</div>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="mnc-mem-table">
                <thead>
                    <tr>
                        <th style="width:24px;text-align:center;">
                            <a href="<?= $e($buildUrl(['sort' => 'online', 'dir' => $nextDir('online'), 'page' => '1'])) ?>" title="Nach Online-Status sortieren"><?= $sort === 'online' ? ($dir === 'desc' ? '&#9660;' : '&#9650;') : '&#9662;' ?></a>
                        </th>
                        <th>
                            <a href="<?= $e($buildUrl(['sort' => 'username', 'dir' => $nextDir('username'), 'page' => '1'])) ?>">Benutzername<?= $sortArrow('username') ?></a>
                        </th>
                        <th style="width:46px;text-align:center;" title="Herkunft"></th>
                        <th style="width:36px;text-align:center;">Sex</th>
                        <th style="width:36px;text-align:center;">Mail</th>
                        <th style="width:36px;text-align:center;">PN</th>
                        <th style="width:36px;text-align:center;">GB</th>
                        <th style="width:36px;text-align:center;">HP</th>
                        <th style="width:82px;text-align:center;">Messenger</th>
                        <th style="width:52px;text-align:center;">Freund</th>
                        <th style="width:94px;text-align:right;">
                            <a href="<?= $e($buildUrl(['sort' => 'joined', 'dir' => $nextDir('joined'), 'page' => '1'])) ?>">Angemeldet<?= $sortArrow('joined') ?></a>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <?php
                        $uid = (int)$m['id'];
                        $uname = (string)$m['username'];
                        $isMain = !empty($m['is_main_admin']);
                        $isOn = empty($m['is_ghost']) && (int)($m['last_activity_at'] ?? 0) >= $onlineCutoff;
                        $mOrigin = trim((string)($m['region'] ?? ''));
                        if ($mOrigin === '') {
                            $mOrigin = trim((string)($m['country_code'] ?? ''));
                        }
                        $mOriginShort = $mOrigin !== '' ? mb_strtoupper(mb_substr($mOrigin, 0, 2)) : '';
                        $mSex = match ((string)($m['gender'] ?? '')) {
                            'm' => '<span style="color:#2563eb;font-weight:700;font-size:0.84rem;" title="Männlich">&#9794;</span>',
                            'w' => '<span style="color:#db2777;font-weight:700;font-size:0.84rem;" title="Weiblich">&#9792;</span>',
                            'd' => '<span style="color:#7c3aed;font-weight:700;font-size:0.84rem;" title="Divers">&#9895;</span>',
                            default => '<span class="mnc-muted">&ndash;</span>',
                        };
                        $mailOk = !empty($m['email_visible']) && $viewerId > 0 && trim((string)($m['email'] ?? '')) !== '';
                        $pmOk = ($m['pm_allow'] ?? 'all') !== 'none';
                        $gbOk = !empty($m['profile_gb_enabled']);
                        $hpUrl = trim((string)($m['homepage'] ?? ''));
                        $hpOk = $hpUrl !== '' && preg_match('#^https?://#i', $hpUrl);
                        $mDisc = trim((string)($m['discord'] ?? ''));
                        $mMsg = trim((string)($m['messenger'] ?? ''));
                        $mWa = trim((string)($m['whatsapp'] ?? ''));
                        ?>
                        <tr>
                            <td style="text-align:center;">
                                <span class="mnc-mem-dot<?= $isOn ? ' is-on' : '' ?>" title="<?= $isOn ? 'Online' : 'Offline' ?>"></span>
                            </td>
                            <td style="font-weight:700;">
                                <?= $statusColors->renderUsername($uname, (string)$m['role_slug'], 'body', 'index.php?route=profile&id=' . $uid, $isMain) ?>
                            </td>
                            <td style="text-align:center;">
                                <?php $mFlag = \MyNextCMS\Services\Flags::forUser($m, 22); ?>
                                <?php if ($mFlag !== ''): ?>
                                    <span class="mnc-flag-wrap" title="<?= $e($mOrigin) ?>"><?= $mFlag ?></span>
                                <?php elseif ($mOrigin !== ''): ?>
                                    <span class="mnc-mem-origin" title="<?= $e($mOrigin) ?>"><?= $e($mOriginShort) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;"><?= $mSex ?></td>
                            <td style="text-align:center;">
                                <?php if ($mailOk): ?>
                                    <a href="mailto:<?= $e((string)$m['email']) ?>" title="E-Mail an <?= $e($uname) ?>"><?= Icons::svg('mail', 15) ?></a>
                                <?php else: ?>
                                    <span class="mnc-mem-ico-off" title="Keine öffentliche E-Mail"><?= Icons::svg('mail', 15) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($pmOk): ?>
                                    <a href="index.php?route=pm-compose&amp;to=<?= urlencode($uname) ?>" title="Private Nachricht an <?= $e($uname) ?>"><?= Icons::svg('mail-gold', 15) ?></a>
                                <?php else: ?>
                                    <span class="mnc-mem-ico-off" title="Wünscht keine PNs"><?= Icons::svg('mail-gold', 15) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($gbOk): ?>
                                    <a href="index.php?route=profile&amp;id=<?= $uid ?>#profile-gb" title="Profil-Gästebuch von <?= $e($uname) ?>"><?= Icons::svg('book', 15) ?></a>
                                <?php else: ?>
                                    <span class="mnc-mem-ico-off" title="Profil-Gästebuch deaktiviert"><?= Icons::svg('book', 15) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($hpOk): ?>
                                    <a href="<?= $e($hpUrl) ?>" target="_blank" rel="noopener noreferrer" title="<?= $e($hpUrl) ?>"><?= Icons::svg('home', 15) ?></a>
                                <?php else: ?>
                                    <span class="mnc-mem-ico-off" title="Keine Homepage"><?= Icons::svg('home', 15) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;white-space:nowrap;">
                                <span style="display:inline-flex;align-items:center;gap:4px;">
                                    <?php if ($mDisc !== ''): ?>
                                        <a href="index.php?route=profile&amp;id=<?= $uid ?>#kontakt" title="Discord: <?= $e($mDisc) ?>"><?= Icons::svg('discord', 14) ?></a>
                                    <?php else: ?>
                                        <span class="mnc-mem-ico-off"><?= Icons::svg('discord', 14) ?></span>
                                    <?php endif; ?>
                                    <?php if ($mMsg !== ''): ?>
                                        <a href="index.php?route=profile&amp;id=<?= $uid ?>#kontakt" title="Messenger: <?= $e($mMsg) ?>"><?= Icons::svg('messenger', 14) ?></a>
                                    <?php else: ?>
                                        <span class="mnc-mem-ico-off"><?= Icons::svg('messenger', 14) ?></span>
                                    <?php endif; ?>
                                    <?php if ($mWa !== ''): ?>
                                        <a href="index.php?route=profile&amp;id=<?= $uid ?>#kontakt" title="WhatsApp: <?= $e($mWa) ?>"><?= Icons::svg('whatsapp', 14) ?></a>
                                    <?php else: ?>
                                        <span class="mnc-mem-ico-off"><?= Icons::svg('whatsapp', 14) ?></span>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($viewerId > 0 && $viewerId !== $uid): ?>
                                    <a href="index.php?route=profile&amp;id=<?= $uid ?>#kontakt" title="<?= $e($uname) ?> als Freund hinzufügen"><?= Icons::svg('user-plus', 15) ?></a>
                                <?php elseif ($viewerId === $uid): ?>
                                    <a href="index.php?route=account&amp;tab=friends" title="Eigene Freundesliste"><?= Icons::svg('users', 15) ?></a>
                                <?php else: ?>
                                    <span class="mnc-mem-ico-off"><?= Icons::svg('user-plus', 15) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right;white-space:nowrap;" class="mnc-muted">
                                <?= $e(date('d.m.Y', max(1, (int)($m['created_at'] ?? 0)))) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="mnc-up-pager" style="padding:8px 11px;border-top:1px solid var(--mnc-border);background:var(--mnc-surface-alt);">
                <strong>Seiten (<?= $totalPages ?>):</strong>
                <?php if ($page > 1): ?>
                    <a href="<?= $e($buildUrl(['page' => (string)($page - 1)])) ?>">&lt; zurück</a>
                <?php endif; ?>
                <?php for ($p = max(1, $page - 4); $p <= min($totalPages, $page + 4); $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="is-cur">(<?= $p ?>)</span>
                    <?php else: ?>
                        <a href="<?= $e($buildUrl(['page' => (string)$p])) ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= $e($buildUrl(['page' => (string)($page + 1)])) ?>">weiter &gt;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
