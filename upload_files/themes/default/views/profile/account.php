<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var string $tab */
/** @var array<string, mixed> $user */
/** @var array<string, mixed>|null $userGroup */
/** @var list<array<string, mixed>> $customFields */
/** @var list<array{file: string, path: string, label: string}> $galleryAvatars */
/** @var list<array<string, mixed>> $profileGbEntries */
/** @var list<array<string, mixed>> $friends */
/** @var list<array<string, mixed>> $incomingRequests */
/** @var list<array<string, mixed>> $ignoredUsers */
/** @var list<array<string, mixed>> $forumFavorites */
/** @var list<array<string, mixed>> $mySubmissions */
/** @var list<array<string, mixed>> $myLinks */
/** @var int $unreadPmCount */
/** @var int $forumPostCount */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
/** @var callable $t */

$isMainAdmin = !empty($user['is_main_admin']);
$avKb = $config->getInt('avatar_max_kb', 512);
$avPx = $config->getInt('avatar_max_px', 256);
$phKb = $config->getInt('photo_max_kb', 2048);
$phPx = $config->getInt('photo_max_px', 1200);
$unreadPmCount = (int)($unreadPmCount ?? 0);
$totalInboxPm = (int)($totalInboxPm ?? 0);
$forumPostCount = (int)($forumPostCount ?? 0);
$totalCommunityUsers = (int)($totalCommunityUsers ?? 0);
$roleBreakdown = is_array($roleBreakdown ?? null) ? $roleBreakdown : [];
$myUploads = is_array($myUploads ?? null) ? $myUploads : [];
$myUploadsCount = (int)($myUploadsCount ?? count($myUploads));
$hostedCount = (int)($hostedCount ?? 0);
$attachmentsCount = (int)($attachmentsCount ?? 0);
$uploadsSub = (string)($uploadsSub ?? 'images');
$upPage = max(1, (int)($upPage ?? 1));
$upPerPage = max(1, (int)($upPerPage ?? 15));
$upTotalPages = max(1, (int)($upTotalPages ?? 1));
$hostedMaxKb = (int)($hostedMaxKb ?? 3500);
$uploadsBaseUrl = (string)($uploadsBaseUrl ?? '');
$dashboardPluginRows = is_array($dashboardPluginRows ?? null) ? $dashboardPluginRows : [];
$timezones = ['Europe/Berlin', 'Europe/Vienna', 'Europe/Zurich', 'Europe/London', 'UTC', 'America/New_York', 'America/Los_Angeles'];

$tabTitles = [
    'overview' => 'Übersicht',
    'profile' => 'Profil bearbeiten',
    'settings' => 'Einstellungen',
    'signature' => 'Signatur bearbeiten',
    'avatar' => 'Avatar verwalten',
    'photo' => 'Profilfoto verwalten',
    'media' => 'Avatar & Benutzerfoto',
    'uploads' => 'Meine Bilder & Anhänge',
    'friends' => 'Freundesliste',
    'guestbook' => 'Profil-Gästebuch',
    'subscriptions' => 'Abos & Beiträge',
    'security' => 'Sicherheit & Konto',
];
$curTitle = $tabTitles[$tab] ?? 'Übersicht';
?>

<?php if ($tab !== 'overview'): ?>
<section class="mnc-uc-welcome has-tabs">
    <div>
        <div class="mnc-prof-eyebrow">KONTO &middot; <?= $e(mb_strtoupper((string)$user['username'])) ?></div>
        <div class="mnc-uc-welcome-title"><?= $e($curTitle) ?></div>
    </div>
    <div class="mnc-prof-hero-actions">
        <?php if ($tab === 'uploads'): ?>
            <span class="mnc-prof-hero-pill"><?= $hostedCount ?> Bilder &middot; <?= $attachmentsCount ?> Anhänge</span>
        <?php endif; ?>
        <a class="mnc-prof-hero-btn" href="index.php?route=profile&amp;id=<?= (int)$user['id'] ?>">Mein Profil</a>
        <form method="post" action="index.php?route=logout" style="margin:0;">
            <button type="submit" class="mnc-prof-hero-btn">Abmelden</button>
        </form>
    </div>
</section>

<nav class="mnc-uc-tabs is-attached" aria-label="Persönlicher Bereich">
    <a href="index.php?route=account&amp;tab=overview" class="<?= $tab === 'overview' ? 'is-active' : '' ?>">Übersicht</a>
    <a href="index.php?route=account&amp;tab=profile" class="<?= $tab === 'profile' ? 'is-active' : '' ?>">Profil</a>
    <a href="index.php?route=account&amp;tab=settings" class="<?= $tab === 'settings' ? 'is-active' : '' ?>">Optionen</a>
    <a href="index.php?route=account&amp;tab=signature" class="<?= $tab === 'signature' ? 'is-active' : '' ?>">Signatur</a>
    <a href="index.php?route=account&amp;tab=avatar" class="<?= ($tab === 'avatar' || $tab === 'media') ? 'is-active' : '' ?>">Avatar</a>
    <a href="index.php?route=account&amp;tab=photo" class="<?= $tab === 'photo' ? 'is-active' : '' ?>">Foto</a>
    <a href="index.php?route=pm">PN Center <?php if ($unreadPmCount > 0): ?><span class="mnc-uc-badge"><?= $unreadPmCount ?></span><?php endif; ?></a>
    <a href="index.php?route=account&amp;tab=friends" class="<?= $tab === 'friends' ? 'is-active' : '' ?>">
        Freunde
        <?php if (count($incomingRequests) > 0): ?><span class="mnc-uc-badge"><?= count($incomingRequests) ?></span><?php endif; ?>
    </a>
    <a href="index.php?route=account&amp;tab=uploads" class="<?= $tab === 'uploads' ? 'is-active' : '' ?>">Bilder</a>
</nav>
<?php endif; ?>

<?php if ($incomingRequests !== [] && $tab !== 'friends'): ?>
    <div class="mnc-alert mnc-alert-warning" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
        <span>Du hast <strong><?= count($incomingRequests) ?></strong> offene Freundschaftsanfrage(n).</span>
        <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=account&amp;tab=friends">Jetzt ansehen</a>
    </div>
<?php endif; ?>

<?php if ($tab === 'overview'): ?>
    <section class="mnc-uc-welcome">
        <div>
            <div class="mnc-prof-eyebrow">Konto &middot; Persönlicher Bereich</div>
            <div class="mnc-uc-welcome-title">Willkommen, <?= $e($user['username']) ?></div>
            <div class="mnc-uc-welcome-sub">
                Online seit <?= $e(date('d.m.Y – H:i', max(1, (int)($user['last_login_at'] ?: $user['last_activity_at'] ?: time())))) ?> Uhr
            </div>
        </div>
        <div class="mnc-prof-hero-actions">
            <a class="mnc-prof-hero-btn is-primary" href="index.php?route=profile&amp;id=<?= (int)$user['id'] ?>">Mein Profil</a>
            <a class="mnc-prof-hero-btn" href="index.php?route=pm">PN Center</a>
            <a class="mnc-prof-hero-btn" href="index.php?route=account&amp;tab=profile">Profil bearbeiten</a>
            <form method="post" action="index.php?route=logout" style="margin:0;">
                <button type="submit" class="mnc-prof-hero-btn">Abmelden</button>
            </form>
        </div>
    </section>

    <div class="mnc-uc-kpi-row">
        <a class="mnc-uc-kpi-tile is-green" href="index.php?route=pm">
            <strong><?= $totalInboxPm ?></strong>
            <small>Erhaltene PNs<?= $unreadPmCount > 0 ? ' (' . $unreadPmCount . ' neu)' : '' ?></small>
        </a>
        <a class="mnc-uc-kpi-tile is-blue" href="index.php?route=account&amp;tab=friends">
            <strong><?= count($friends) ?></strong>
            <small>Freunde</small>
        </a>
        <a class="mnc-uc-kpi-tile is-amber" href="index.php?route=members">
            <strong><?= $totalCommunityUsers ?></strong>
            <small>Community-User</small>
        </a>
        <a class="mnc-uc-kpi-tile is-slate" href="index.php?route=account&amp;tab=settings">
            <strong><?= Icons::svg('settings', 19) ?></strong>
            <small>Einstellungen</small>
        </a>
    </div>

    <div class="mnc-uc-dash-grid">
        <div class="mnc-uc-dir-box">
            <div class="mnc-uc-dir-head">
                <span>Bereich &amp; Beschreibung</span>
                <span>Schnellzugriff</span>
            </div>

            <div class="mnc-uc-dir-row">
                <span class="mnc-uc-dir-ico"><?= Icons::svg('user-card', 20) ?></span>
                <div class="mnc-uc-dir-desc">Machen Sie hier Angaben zu Ihrem persönlichen Profil, Gaming-IDs &amp; Clan-Spielen. Hier können Sie außerdem Nicknamen, Passwort und E-Mail-Adresse ändern.</div>
                <div class="mnc-uc-dir-links">
                    <a href="index.php?route=account&amp;tab=profile">&raquo; Profil bearbeiten</a>
                    <a href="index.php?route=profile&amp;id=<?= (int)$user['id'] ?>">&raquo; Profil Vorschau</a>
                </div>
            </div>

            <div class="mnc-uc-dir-row">
                <span class="mnc-uc-dir-ico"><?= Icons::svg('settings', 20) ?></span>
                <div class="mnc-uc-dir-desc">Nehmen Sie weitere Einstellungen vor: PN-Sound, E-Mail-Benachrichtigung, Design, Foto-Sichtbarkeit &amp; Geist-Modus.</div>
                <div class="mnc-uc-dir-links">
                    <a href="index.php?route=account&amp;tab=settings">&raquo; Einstellungen</a>
                    <a href="index.php?route=account&amp;tab=avatar">&raquo; Avatar auswählen</a>
                    <a href="index.php?route=account&amp;tab=photo">&raquo; Foto hochladen</a>
                </div>
            </div>

            <div class="mnc-uc-dir-row">
                <span class="mnc-uc-dir-ico"><?= Icons::svg('edit', 20) ?></span>
                <div class="mnc-uc-dir-desc">Definieren Sie Ihre persönliche Foren- &amp; Profilsignatur inkl. BBCode und Smilies.</div>
                <div class="mnc-uc-dir-links">
                    <a href="index.php?route=account&amp;tab=signature">&raquo; Signatur bearbeiten</a>
                </div>
            </div>

            <div class="mnc-uc-dir-row">
                <span class="mnc-uc-dir-ico"><?= Icons::svg('mail-gold', 20) ?></span>
                <div class="mnc-uc-dir-desc">Verschicken Sie private Nachrichten (PN) an andere Benutzer und sehen Sie empfangene und gesendete Nachrichten.</div>
                <div class="mnc-uc-dir-links">
                    <a href="index.php?route=pm">&raquo; PN Center öffnen</a>
                    <a href="index.php?route=pm-compose">&raquo; Neue PN schreiben</a>
                    <a href="index.php?route=pm">&raquo; Erhaltene PNs [ <?= $totalInboxPm ?> ]</a>
                </div>
            </div>

            <div class="mnc-uc-dir-row">
                <span class="mnc-uc-dir-ico"><?= Icons::svg('image', 20) ?></span>
                <div class="mnc-uc-dir-desc">Hier finden Sie Ihre hochgeladenen Bilder (mit BB-Code &amp; Direktlink) sowie Ihre Dateianhänge aus Forum, PNs, Kommentaren und Gästebuch.</div>
                <div class="mnc-uc-dir-links">
                    <a href="index.php?route=account&amp;tab=uploads">&raquo; Meine Bilder &amp; Anhänge</a>
                    <a href="index.php?route=account&amp;tab=uploads">&raquo; Hochgeladene Dateien [ <?= $myUploadsCount ?> ]</a>
                </div>
            </div>

            <?php foreach ($dashboardPluginRows as $pRow): ?>
                <?php if (!is_array($pRow)) { continue; } ?>
                <div class="mnc-uc-dir-row">
                    <span class="mnc-uc-dir-ico"><?= Icons::svg((string)($pRow['icon'] ?? 'award'), 20) ?></span>
                    <div class="mnc-uc-dir-desc"><?= $e((string)($pRow['description'] ?? '')) ?></div>
                    <div class="mnc-uc-dir-links">
                        <?php foreach ((array)($pRow['links'] ?? []) as $pLnk): ?>
                            <?php if (!is_array($pLnk) || empty($pLnk['url']) || empty($pLnk['label'])) { continue; } ?>
                            <a href="<?= $e((string)$pLnk['url']) ?>">&raquo; <?= $e((string)$pLnk['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="mnc-uc-dir-row">
                <span class="mnc-uc-dir-ico"><?= Icons::svg('heart', 20) ?></span>
                <div class="mnc-uc-dir-desc">Die Liste Ihrer Freunde mit Profil-Links, Online-Status, offenen Freundschaftsanfragen und Blockliste.</div>
                <div class="mnc-uc-dir-links">
                    <a href="index.php?route=account&amp;tab=friends">&raquo; Freundesliste anzeigen</a>
                    <a href="index.php?route=account&amp;tab=friends">&raquo; Ihre Freunde [ <?= count($friends) ?> ]</a>
                </div>
            </div>

            <div class="mnc-uc-dir-row">
                <span class="mnc-uc-dir-ico"><?= Icons::svg('book', 20) ?></span>
                <div class="mnc-uc-dir-desc">Ihr persönliches Profil-Gästebuch auf einen Blick – Einträge lesen, moderieren oder freischalten.</div>
                <div class="mnc-uc-dir-links">
                    <a href="index.php?route=account&amp;tab=guestbook">&raquo; Dein Gästebuch anzeigen</a>
                    <a href="index.php?route=account&amp;tab=guestbook">&raquo; Bisherige GB Einträge [ <?= count($profileGbEntries) ?> ]</a>
                </div>
            </div>

            <div class="mnc-uc-dir-row">
                <span class="mnc-uc-dir-ico"><?= Icons::svg('star', 20) ?></span>
                <div class="mnc-uc-dir-desc">Hier finden Sie alle Ihre favorisierten Forenthemen sowie Ihre eingereichten Beiträge und Weblinks.</div>
                <div class="mnc-uc-dir-links">
                    <a href="index.php?route=account&amp;tab=subscriptions">&raquo; Deine Foren Favoriten</a>
                    <a href="index.php?route=account&amp;tab=subscriptions">&raquo; Gespeicherte Favoriten [ <?= count($forumFavorites) ?> ]</a>
                </div>
            </div>

            <div class="mnc-uc-dir-row">
                <span class="mnc-uc-dir-ico"><?= Icons::svg('users', 20) ?></span>
                <div class="mnc-uc-dir-desc">Übersicht aller registrierten Benutzer der Community sowie aller Team-Mitglieder.</div>
                <div class="mnc-uc-dir-links">
                    <a href="index.php?route=members">&raquo; Mitgliederliste anzeigen</a>
                    <a href="index.php?route=members">&raquo; Registrierte User [ <?= $totalCommunityUsers ?> ]</a>
                </div>
            </div>

            <?php if ($roleBreakdown !== []): ?>
                <div class="mnc-uc-roles-row">
                    <span class="mnc-uc-dir-ico"><?= Icons::svg('shield', 20) ?></span>
                    <div class="mnc-uc-role-list">
                        <?php foreach ($roleBreakdown as $rb): ?>
                            <a href="index.php?route=members&amp;role=<?= $e($rb['slug']) ?>" style="color:#<?= $e($rb['color_hex']) ?>;">
                                &raquo; <?= (int)$rb['count'] ?> <?= $e($rb['label']) ?>
                            </a>
                        <?php endforeach; ?>
                        <a href="index.php?route=team" style="color:var(--mnc-primary);">&raquo; Gesamtes Team</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <aside>
            <div class="mnc-uc-side-box">
                <div class="mnc-uc-side-head">Avatar</div>
                <div class="mnc-uc-side-body">
                    <?php if ((string)$user['avatar_path'] !== ''): ?>
                        <img src="<?= $e($user['avatar_path']) ?>" alt="Avatar">
                    <?php else: ?>
                        <span class="mnc-avatar" style="width:84px;height:84px;font-size:1.8rem;border-radius:10px;margin-bottom:0.45rem;"><?= $e(mb_strtoupper(mb_substr((string)$user['username'], 0, 1))) ?></span>
                    <?php endif; ?>
                    <div class="mnc-uc-side-links">
                        <a href="index.php?route=account&amp;tab=avatar">Auswählen</a>
                        &middot;
                        <a href="index.php?route=account&amp;tab=avatar">Hochladen</a>
                        <?php if ((string)$user['avatar_path'] !== ''): ?>
                            &middot;
                            <form method="post" action="index.php?route=account&amp;tab=avatar" style="display:inline;margin:0;">
                                <input type="hidden" name="account_action" value="delete_avatar">
                                <button type="submit" style="background:none;border:0;padding:0;color:#dc2626;font:inherit;cursor:pointer;">Abwählen</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="mnc-uc-side-box">
                <div class="mnc-uc-side-head">Profilfoto</div>
                <div class="mnc-uc-side-body">
                    <?php if ((string)$user['photo_path'] !== ''): ?>
                        <img src="<?= $e($user['photo_path']) ?>" alt="Profilfoto">
                    <?php else: ?>
                        <p class="mnc-muted" style="margin:0.8rem 0;">Kein Foto</p>
                    <?php endif; ?>
                    <div class="mnc-uc-side-links" style="margin-bottom:0.5rem;">
                        <a href="index.php?route=account&amp;tab=photo">Hochladen</a>
                        <?php if ((string)$user['photo_path'] !== ''): ?>
                            &middot;
                            <form method="post" action="index.php?route=account&amp;tab=photo" style="display:inline;margin:0;">
                                <input type="hidden" name="account_action" value="delete_photo">
                                <button type="submit" style="background:none;border:0;padding:0;color:#dc2626;font:inherit;cursor:pointer;">Abwählen</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <form method="post" action="index.php?route=account&amp;tab=overview" style="text-align:left;">
                        <input type="hidden" name="account_action" value="quick_photo_visibility">
                        <label style="display:block;font-size:0.72rem;color:var(--mnc-muted);margin-bottom:0.2rem;">Sichtbar für:</label>
                        <div style="display:flex;gap:0.25rem;">
                            <select name="photo_visibility" style="flex:1;min-width:0;font-size:0.74rem;padding:0.2rem 0.3rem;border:1px solid var(--mnc-border);border-radius:4px;">
                                <option value="all" <?= ($user['photo_visibility'] ?? '') === 'all' ? 'selected' : '' ?>>Alle</option>
                                <option value="users" <?= ($user['photo_visibility'] ?? 'users') === 'users' ? 'selected' : '' ?>>Mitglieder</option>
                                <option value="friends" <?= ($user['photo_visibility'] ?? '') === 'friends' ? 'selected' : '' ?>>Freunde</option>
                                <option value="private" <?= ($user['photo_visibility'] ?? '') === 'private' ? 'selected' : '' ?>>Privat</option>
                            </select>
                            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm" style="padding:0.18rem 0.45rem;font-size:0.74rem;">OK</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="mnc-uc-side-box">
                <div class="mnc-uc-side-head">Freunde</div>
                <div class="mnc-uc-side-body">
                    <?php if ($friends === []): ?>
                        <p class="mnc-muted" style="margin:0.35rem 0 0.55rem;">Noch keine Freunde</p>
                    <?php else: ?>
                        <ul class="mnc-uc-side-friends">
                            <?php foreach (array_slice($friends, 0, 5) as $fr): ?>
                                <?php $frOn = empty($fr['is_ghost']) && (int)($fr['last_activity_at'] ?? 0) >= (time() - 900); ?>
                                <li>
                                    <span style="color:<?= $frOn ? '#16a34a' : '#ef4444' ?>;">&#9679;</span>
                                    <?= $statusColors->renderUsername((string)$fr['username'], (string)$fr['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$fr['id'], !empty($fr['is_main_admin'])) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <a class="mnc-btn mnc-btn-sm" href="index.php?route=account&amp;tab=friends" style="width:100%;">Verwalten (<?= count($friends) ?>)</a>
                </div>
            </div>
        </aside>
    </div>

<?php elseif ($tab === 'avatar'): ?>
    <?php
    $avPath = trim((string)($user['avatar_path'] ?? ''));
    $avMetaParts = [];
    if ($avPath !== '') {
        $avMetaParts[] = basename($avPath);
        $avRel = ltrim(str_replace('\\', '/', $avPath), '/');
        $avAbs = defined('MNC_ROOT') && !str_contains($avRel, '..') ? MNC_ROOT . '/' . $avRel : '';
        if ($avAbs !== '' && is_file($avAbs)) {
            $imgInfo = @getimagesize($avAbs);
            if (is_array($imgInfo) && !empty($imgInfo[0]) && !empty($imgInfo[1])) {
                $avMetaParts[] = (int)$imgInfo[0] . ' × ' . (int)$imgInfo[1] . ' px';
            }
            $avBytes = (int)@filesize($avAbs);
            if ($avBytes > 0) {
                $avMetaParts[] = number_format($avBytes / 1024, 1, ',', '.') . ' KB';
            }
        }
    }
    $avUploadOn = $config->getBool('avatar_upload_enabled', true);
    $avMaxW = $config->getInt('avatar_max_width', $avPx);
    $avMaxH = $config->getInt('avatar_max_height', $avPx);
    ?>
    <!-- Karte 1: Aktueller Avatar (1:1 nach Screenshot 21-03-20) -->
    <section class="mnc-uc-panel">
        <div class="mnc-uc-bar">
            <span>Aktueller Avatar</span>
            <span style="display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;">
                <?php if ($avUploadOn): ?>
                    <a href="#mncAvatarUploadBox" data-mnc-open-avup="1">Eigenen Avatar hochladen</a>
                <?php endif; ?>
                <?php if ($avPath !== ''): ?>
                    <form method="post" action="index.php?route=account&amp;tab=avatar" style="margin:0;display:inline-flex;">
                        <input type="hidden" name="account_action" value="delete_avatar">
                        <button type="submit" style="background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:4px;padding:0.18rem 0.55rem;color:var(--mnc-primary);font:inherit;font-size:0.78rem;font-weight:600;cursor:pointer;">Avatar abwählen</button>
                    </form>
                <?php endif; ?>
            </span>
        </div>
        <div style="padding:1rem;text-align:center;">
            <?php if ($avPath !== ''): ?>
                <img src="<?= $e($avPath) ?>" alt="Aktueller Avatar" style="max-width:120px;max-height:120px;border-radius:6px;border:1px solid var(--mnc-border);display:inline-block;">
                <?php if ($avMetaParts !== []): ?>
                    <div class="mnc-muted" style="font-size:0.74rem;margin-top:6px;"><?= $e(implode(' · ', $avMetaParts)) ?></div>
                <?php endif; ?>
            <?php else: ?>
                <span class="mnc-avatar" style="width:88px;height:88px;font-size:1.8rem;border-radius:8px;"><?= $e(mb_strtoupper(mb_substr((string)$user['username'], 0, 1))) ?></span>
                <div class="mnc-muted" style="font-size:0.76rem;margin-top:6px;">Kein Avatar ausgewählt.</div>
            <?php endif; ?>
        </div>
        <?php if ($avUploadOn): ?>
            <div id="mncAvatarUploadBox" hidden style="border-top:1px solid var(--mnc-border);padding:0.85rem 1rem;background:var(--mnc-surface-alt);">
                <form method="post" action="index.php?route=account&amp;tab=avatar" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:center;margin:0;">
                    <input type="hidden" name="account_action" value="upload_avatar">
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" required style="font-size:0.8rem;">
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Hochladen</button>
                </form>
                <div class="mnc-muted" style="text-align:center;font-size:0.73rem;margin-top:5px;">
                    Erlaubte Formate: JPG, PNG, GIF, WebP &middot; Max. <?= $avKb ?> KB &middot; Max. <?= $avMaxW ?> &times; <?= $avMaxH ?> px
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Karte 2: 3-Spalten Avatar-Galerie (1:1 nach Screenshot 21-03-20) -->
    <?php if ($config->getBool('avatar_gallery_enabled', true) && !empty($galleryAvatars)): ?>
        <section class="mnc-uc-panel">
            <div class="mnc-uc-bar">
                <span>Persönlicher Bereich &raquo; Erweiterte Einstellungen &raquo; Avatar auswählen</span>
            </div>
            <?php if ($avUploadOn): ?>
                <div style="text-align:center;padding:0.55rem;font-size:0.78rem;font-weight:700;border-bottom:1px solid var(--mnc-border);">
                    <a href="#mncAvatarUploadBox" data-mnc-open-avup="1">Eigenes Avatar hochladen</a>
                </div>
            <?php endif; ?>

            <div class="mnc-av-grid">
                <?php foreach (array_chunk($galleryAvatars, 3) as $avChunk): ?>
                    <div class="mnc-av-row">
                        <?php foreach ($avChunk as $gav): ?>
                            <?php $isSel = $avPath === $gav['path']; ?>
                            <div class="mnc-av-cell">
                                <form method="post" action="index.php?route=account&amp;tab=avatar" style="margin:0;">
                                    <input type="hidden" name="account_action" value="select_gallery_avatar">
                                    <input type="hidden" name="gallery_file" value="<?= $e($gav['file']) ?>">
                                    <button type="submit" class="mnc-av-pick<?= $isSel ? ' is-selected' : '' ?>" title="<?= $e($gav['label']) ?> auswählen">
                                        <img src="<?= $e($gav['path']) ?>" alt="<?= $e($gav['label']) ?>">
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                        <?php for ($pad = count($avChunk); $pad < 3; $pad++): ?>
                            <div class="mnc-av-cell"></div>
                        <?php endfor; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($avUploadOn): ?>
                <div style="text-align:center;padding:0.55rem;font-size:0.78rem;font-weight:700;border-top:1px solid var(--mnc-border);">
                    <a href="#mncAvatarUploadBox" data-mnc-open-avup="1">Eigenes Avatar hochladen</a>
                </div>
            <?php endif; ?>
            <div class="mnc-uc-foot" style="justify-content:flex-end;font-size:0.73rem;color:var(--mnc-muted);">
                MyNextCMS Avatar-Galerie (<?= count($galleryAvatars) ?> Avatare)
            </div>
        </section>
    <?php endif; ?>
    <script>
    (function () {
        var box = document.getElementById('mncAvatarUploadBox');
        if (!box) { return; }
        document.querySelectorAll('[data-mnc-open-avup="1"]').forEach(function (lnk) {
            lnk.addEventListener('click', function (ev) {
                ev.preventDefault();
                box.hidden = !box.hidden;
                if (!box.hidden) { box.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
            });
        });
    })();
    </script>

<?php elseif ($tab === 'photo'): ?>
    <?php
    $phPath = trim((string)($user['photo_path'] ?? ''));
    $phMetaParts = [];
    if ($phPath !== '') {
        $phMetaParts[] = basename($phPath);
        $phRel = ltrim(str_replace('\\', '/', $phPath), '/');
        $phAbs = defined('MNC_ROOT') && !str_contains($phRel, '..') ? MNC_ROOT . '/' . $phRel : '';
        if ($phAbs !== '' && is_file($phAbs)) {
            $imgInfo = @getimagesize($phAbs);
            if (is_array($imgInfo) && !empty($imgInfo[0]) && !empty($imgInfo[1])) {
                $phMetaParts[] = (int)$imgInfo[0] . ' × ' . (int)$imgInfo[1] . ' px';
            }
            $phBytes = (int)@filesize($phAbs);
            if ($phBytes > 0) {
                $phMetaParts[] = number_format($phBytes / 1024, 1, ',', '.') . ' KB';
            }
        }
    }
    $phMaxW = $config->getInt('photo_max_width', $phPx);
    $phMaxH = $config->getInt('photo_max_height', $phPx);
    $phUploadOn = $config->getString('photo_mode', 'upload') === 'upload';
    ?>
    <!-- Karte 1: Aktuelles Profilfoto (1:1 nach Screenshot 21-08-09) -->
    <section class="mnc-uc-panel">
        <div class="mnc-uc-bar">
            <span>Aktuelles Profilfoto</span>
            <?php if ($phPath !== ''): ?>
                <form method="post" action="index.php?route=account&amp;tab=photo" style="margin:0;display:inline-flex;">
                    <input type="hidden" name="account_action" value="delete_photo">
                    <button type="submit" style="background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:4px;padding:0.18rem 0.55rem;color:var(--mnc-primary);font:inherit;font-size:0.78rem;font-weight:600;cursor:pointer;">Foto abwählen</button>
                </form>
            <?php endif; ?>
        </div>
        <div style="padding:1.1rem;text-align:center;">
            <?php if ($phPath !== ''): ?>
                <img src="<?= $e($phPath) ?>" alt="Aktuelles Profilfoto" style="max-width:220px;max-height:260px;border-radius:6px;border:1px solid var(--mnc-border);display:inline-block;">
                <?php if ($phMetaParts !== []): ?>
                    <div class="mnc-muted" style="font-size:0.74rem;margin-top:6px;"><?= $e(implode(' · ', $phMetaParts)) ?></div>
                <?php endif; ?>
            <?php else: ?>
                <span class="mnc-muted" style="font-size:0.82rem;">Noch kein Profilfoto hochgeladen.</span>
            <?php endif; ?>
        </div>
    </section>

    <!-- Karte 2: Foto hochladen (1:1 nach Screenshot 21-08-09) -->
    <section class="mnc-uc-panel">
        <div class="mnc-uc-bar">
            <span>Persönlicher Bereich &raquo; Erweiterte Einstellungen &raquo; Foto hochladen</span>
        </div>
        <?php if ($phUploadOn): ?>
            <div style="padding:0.75rem 1rem;text-align:center;font-size:0.78rem;font-weight:700;background:var(--mnc-surface-alt);border-bottom:1px solid var(--mnc-border);line-height:1.45;">
                Das hochzuladende Foto wird automatisch auf<br>
                <span style="color:#dc2626;"><?= $phMaxH ?> &times; <?= $phMaxW ?></span> Pixel angepasst und darf höchstens <span style="color:#dc2626;"><?= $phKb ?></span> (Angabe in KB) haben.
            </div>
            <form method="post" action="index.php?route=account&amp;tab=photo" enctype="multipart/form-data">
                <input type="hidden" name="account_action" value="upload_photo">
                <div class="mnc-uc-rows">
                    <div class="mnc-uc-row">
                        <div class="mnc-uc-label">Datei auswählen</div>
                        <div class="mnc-uc-val">
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/gif,image/webp" required style="font-size:0.8rem;">
                        </div>
                    </div>
                </div>
                <div class="mnc-uc-foot is-center">
                    <button type="submit" class="mnc-btn mnc-btn-primary">Hochladen</button>
                    <a class="mnc-btn mnc-btn-primary" href="index.php?route=account&amp;tab=settings">Abbrechen</a>
                </div>
            </form>
        <?php else: ?>
            <div style="padding:1rem;text-align:center;" class="mnc-muted">Das Hochladen eigener Profilfotos ist derzeit in der Administration deaktiviert.</div>
        <?php endif; ?>
    </section>

<?php else: ?>
<section class="mnc-uc-panel">
    <div class="mnc-uc-bar">
        <span>Persönlicher Bereich &raquo; <?= $e(match ($tab) { 'profile' => 'Profil editieren', 'settings' => 'Erweiterte Einstellungen', 'friends' => 'Freunde', default => $curTitle }) ?></span>
    </div>

    <?php if ($tab === 'profile'): ?>
        <?php
        $uRoleLbl = (string)($userRoleLabel ?? ($isMainAdmin ? 'Hauptadministrator' : ucfirst((string)$user['role_slug'])));
        $uStars = max(1, min(7, (int)($userRoleStars ?? ($isMainAdmin ? 7 : 1))));
        $uNick = trim((string)($user['nickname'] ?? '')) !== '' ? (string)$user['nickname'] : (string)$user['username'];
        $uMinPw = (int)$config->getInt('register_min_password_len', 8);
        ?>
        <form method="post" action="index.php?route=account&amp;tab=profile" id="mncProfileEditForm">
            <input type="hidden" name="account_action" value="save_profile">

            <!-- Konto-Kopfdaten (exakt wie im 1:1 Screenshot) -->
            <div class="mnc-uc-rows">
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Benutzername<small>Der Benutzername ist der <strong>Loginname</strong> und kann nicht geändert werden.</small></div>
                    <div class="mnc-uc-val"><strong><?= $e($user['email'] ?: $user['username']) ?></strong></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Benutzerstatus<small>Der Benutzerstatus legt Ihre Zugriffsrechte auf der Website fest.</small></div>
                    <div class="mnc-uc-val">
                        <div style="font-weight:700;"><?= $e($uRoleLbl) ?></div>
                        <div style="margin-top:2px;display:inline-flex;gap:1px;" aria-label="<?= $uStars ?> Rang-Sterne">
                            <?php for ($si = 0; $si < $uStars; $si++): ?><?= Icons::svg('star', 13) ?><?php endfor; ?>
                        </div>
                    </div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Mitglied seit</div>
                    <div class="mnc-uc-val"><?= $e(date('d.m.Y – H:i', max(1, (int)($user['created_at'] ?? time())))) ?></div>
                </div>
            </div>

            <!-- 4 Sub-Tabs (Benutzerkontodaten | Kontaktdaten | Weitere Angaben | Zusatzfelder & Gaming) -->
            <div class="mnc-prof-subtabs" role="tablist">
                <button type="button" class="mnc-prof-subtab is-active" data-mnc-ptab="account">Benutzerkontodaten</button>
                <button type="button" class="mnc-prof-subtab" data-mnc-ptab="contact">Kontaktdaten</button>
                <button type="button" class="mnc-prof-subtab" data-mnc-ptab="more">Weitere Angaben</button>
                <button type="button" class="mnc-prof-subtab" data-mnc-ptab="gaming">Gaming &amp; Spiele</button>
            </div>

            <!-- Sub-Tab 1: Benutzerkontodaten -->
            <div class="mnc-uc-rows" data-mnc-ppane="account">
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Aktuelles Passwort<small>Zur Änderung Ihrer Benutzerkontodaten geben Sie bitte Ihr aktuelles Passwort an.</small></div>
                    <div class="mnc-uc-val"><input type="password" name="current_password" autocomplete="current-password"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Nick(Spitz-)name<small>Frei wählbar – muss aber einmalig in der gesamten Community sein.</small></div>
                    <div class="mnc-uc-val"><input type="text" name="nickname" value="<?= $e($uNick) ?>" maxlength="64"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Passwort<small>Neues Passwort festlegen (mind. <?= $uMinPw ?> Zeichen).</small></div>
                    <div class="mnc-uc-val"><input type="password" name="new_password" id="mncProfNewPw" autocomplete="new-password"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Passwort wiederholen<small>Bestätigen Sie das Passwort.</small></div>
                    <div class="mnc-uc-val"><input type="password" name="new_password_confirm" autocomplete="new-password"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Passwortsicherheit<small>Wie sicher ist mein neues Passwort.</small></div>
                    <div class="mnc-uc-val">
                        <div class="mnc-pw-meter"><div class="mnc-pw-meter-bar" id="mncPwBar"></div></div>
                        <small id="mncPwLabel" class="mnc-muted">Kein neues Passwort eingegeben</small>
                    </div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">E-Mail-Adresse<small>Ihre E-Mail-Adresse wird benötigt, falls Sie Ihr Passwort vergessen.</small></div>
                    <div class="mnc-uc-val">
                        <input type="email" name="new_email" value="<?= $e($user['email']) ?>" autocomplete="email">
                        <?php if ((string)$user['pending_email'] !== ''): ?>
                            <div class="mnc-alert mnc-alert-warning" style="margin:6px 0 0;padding:5px 8px;font-size:0.78rem;">Offene Bestätigung für: <strong><?= $e($user['pending_email']) ?></strong></div>
                        <?php endif; ?>
                        <div class="mnc-muted" style="font-size:0.67rem;margin-top:4px;line-height:1.35;">
                            <strong style="color:var(--mnc-text);">Wenn Sie Ihre E-Mail-Adresse ändern wollen, müssen Sie Ihre neue E-Mail-Adresse bestätigen, bevor diese geändert wird!</strong><br>
                            Wenn Sie eine neue gültige E-Mail-Adresse angeben, erhalten Sie auf Ihrer neuen Adresse eine E-Mail mit einem Bestätigungslink, mit dem Sie Ihre neue Adresse bestätigen können.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sub-Tab 2: Kontaktdaten -->
            <div class="mnc-uc-rows" data-mnc-ppane="contact" hidden>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">E-Mail-Adresse anzeigen<small>Wollen Sie, dass andere Benutzer Ihre E-Mail-Adresse angezeigt bekommen?</small></div>
                    <div class="mnc-uc-val" style="display:flex;gap:14px;align-items:center;">
                        <label class="mnc-checkbox"><input type="radio" name="email_visible" value="1" <?= !empty($user['email_visible']) ? 'checked' : '' ?>><span>anzeigen</span></label>
                        <label class="mnc-checkbox"><input type="radio" name="email_visible" value="0" <?= empty($user['email_visible']) ? 'checked' : '' ?>><span>verbergen</span></label>
                    </div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Homepage<small>Geben Sie die Adresse Ihrer Website ein.</small></div>
                    <div class="mnc-uc-val"><input type="url" name="homepage" value="<?= $e($user['homepage']) ?>" placeholder="https://..."></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Facebook Messenger<small>Tragen Sie hier Ihren Facebook-Messenger-Benutzernamen ein (z. B. max.mustermann).</small></div>
                    <div class="mnc-uc-val"><input type="text" name="messenger" value="<?= $e($user['messenger']) ?>" maxlength="100" placeholder="z. B. max.mustermann"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">WhatsApp<small>Tragen Sie hier Ihre WhatsApp-Nummer im internationalen Format ein (z. B. +49 170 1234567).</small></div>
                    <div class="mnc-uc-val"><input type="text" name="whatsapp" value="<?= $e($user['whatsapp']) ?>" maxlength="32" placeholder="+49 170 1234567"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Discord<small>Tragen Sie hier Ihren Discord-Benutzernamen, Ihre Discord-ID oder einen Invite-Link ein.</small></div>
                    <div class="mnc-uc-val"><input type="text" name="discord" value="<?= $e($user['discord']) ?>" maxlength="64" placeholder="Benutzername"></div>
                </div>
            </div>

            <!-- Sub-Tab 3: Weitere Angaben (1:1 nach Screenshot) -->
            <?php
            $bdParts = explode('-', (string)($user['birthday'] ?? ''));
            $bdY = count($bdParts) === 3 ? (int)$bdParts[0] : 0;
            $bdM = count($bdParts) === 3 ? (int)$bdParts[1] : 0;
            $bdD = count($bdParts) === 3 ? (int)$bdParts[2] : 0;
            $monthsDe = [
                1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April',
                5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
            ];
            $regionOptions = [
                'Baden-Württemberg', 'Bayern', 'Berlin', 'Brandenburg', 'Bremen', 'Hamburg',
                'Hessen', 'Mecklenburg-Vorpommern', 'Niedersachsen', 'Nordrhein-Westfalen',
                'Rheinland-Pfalz', 'Saarland', 'Sachsen', 'Sachsen-Anhalt', 'Schleswig-Holstein', 'Thüringen',
                'Österreich', 'Schweiz', 'Luxemburg', 'Niederlande', 'Belgien', 'Frankreich', 'Polen', 'Sonstiges',
            ];
            $curRegion = (string)($user['region'] ?? '');
            ?>
            <div class="mnc-uc-rows" data-mnc-ppane="more" hidden>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Geschlecht<small>Geben Sie Ihr Geschlecht an.</small></div>
                    <div class="mnc-uc-val">
                        <select name="gender" style="max-width:220px;">
                            <option value="" <?= ($user['gender'] ?? '') === '' ? 'selected' : '' ?>>Keine Angabe</option>
                            <option value="m" <?= ($user['gender'] ?? '') === 'm' ? 'selected' : '' ?>>männlich</option>
                            <option value="w" <?= ($user['gender'] ?? '') === 'w' ? 'selected' : '' ?>>weiblich</option>
                            <option value="d" <?= ($user['gender'] ?? '') === 'd' ? 'selected' : '' ?>>divers</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Geburtsdatum<small>Geben Sie Ihr Geburtsdatum an.</small></div>
                    <div class="mnc-uc-val" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                        <select name="bday_day" aria-label="Tag" style="width:auto;">
                            <option value="0">--</option>
                            <?php for ($d = 1; $d <= 31; $d++): ?>
                                <option value="<?= $d ?>" <?= $bdD === $d ? 'selected' : '' ?>><?= $d ?></option>
                            <?php endfor; ?>
                        </select>
                        <select name="bday_month" aria-label="Monat" style="width:auto;">
                            <option value="0">-- Monat --</option>
                            <?php foreach ($monthsDe as $mNum => $mLbl): ?>
                                <option value="<?= $mNum ?>" <?= $bdM === $mNum ? 'selected' : '' ?>><?= $e($mLbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="bday_year" aria-label="Jahr" style="width:auto;">
                            <option value="0">-- Jahr --</option>
                            <?php for ($y = (int)date('Y'); $y >= 1930; $y--): ?>
                                <option value="<?= $y ?>" <?= $bdY === $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Herkunft<small>Wählen Sie Ihr Herkunftsland aus.</small></div>
                    <div class="mnc-uc-val">
                        <select name="region">
                            <option value="">– Keine Angabe –</option>
                            <?php foreach ($regionOptions as $reg): ?>
                                <option value="<?= $e($reg) ?>" <?= $curRegion === $reg ? 'selected' : '' ?>><?= $e($reg) ?></option>
                            <?php endforeach; ?>
                            <?php if ($curRegion !== '' && !in_array($curRegion, $regionOptions, true)): ?>
                                <option value="<?= $e($curRegion) ?>" selected><?= $e($curRegion) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Zitat<small>Hier können Sie ein Zitat festlegen.</small></div>
                    <div class="mnc-uc-val"><textarea name="quote" rows="2" maxlength="255"><?= $e((string)($user['quote'] ?? '')) ?></textarea></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Hobbys<small>Tragen Sie hier Ihre Hobbys ein.</small></div>
                    <div class="mnc-uc-val"><textarea name="hobbies" rows="3" maxlength="2000"><?= $e((string)($user['hobbies'] ?? '')) ?></textarea></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Telefonnummer<small>Telefonnummer eingeben</small></div>
                    <div class="mnc-uc-val"><input type="text" name="phone" value="<?= $e((string)($user['phone'] ?? '')) ?>" maxlength="32"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">PLZ<small>Postleitzahl</small></div>
                    <div class="mnc-uc-val"><input type="text" name="postal_code" value="<?= $e((string)($user['postal_code'] ?? '')) ?>" maxlength="16" style="max-width:160px;"></div>
                </div>
                <div class="mnc-uc-row" style="grid-template-columns:1fr;">
                    <div class="mnc-uc-label" style="border-right:0;border-bottom:1px solid var(--mnc-border);">Signatur<small>Hier können Sie eine Signatur festlegen.</small></div>
                    <div class="mnc-uc-val">
                        <textarea name="signature" rows="5" data-mnc-bbcode="1" maxlength="<?= (int)$config->getInt('forum_max_sig_len', 600) ?>"><?= $e((string)$user['signature']) ?></textarea>
                        <?php if (!empty($signatureExtraHtml)): ?>
                            <div style="margin-top:8px;"><?= (string)$signatureExtraHtml ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sub-Tab 4: Gaming & Spiele (1:1 nach Screenshot) -->
            <div class="mnc-uc-rows" data-mnc-ppane="gaming" hidden>
                <div class="mnc-uc-subhead">Gaming-IDs (optional)</div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:7px;"><?= Icons::svg('steam', 15) ?> <span>Steam</span></div>
                    <div class="mnc-uc-val"><input type="text" name="steam_id" value="<?= $e((string)($user['steam_id'] ?? '')) ?>" maxlength="80" placeholder="Steam-Name oder SteamID"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:7px;"><?= Icons::svg('battlenet', 15) ?> <span>Battle.net</span></div>
                    <div class="mnc-uc-val"><input type="text" name="battlenet_id" value="<?= $e((string)($user['battlenet_id'] ?? '')) ?>" maxlength="80" placeholder="BattleTag (z. B. Spieler#1234)"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:7px;"><?= Icons::svg('xbox', 15) ?> <span>Xbox</span></div>
                    <div class="mnc-uc-val"><input type="text" name="xbox_id" value="<?= $e((string)($user['xbox_id'] ?? '')) ?>" maxlength="80" placeholder="Xbox Gamertag"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:7px;"><?= Icons::svg('psn', 15) ?> <span>PSN</span></div>
                    <div class="mnc-uc-val"><input type="text" name="psn_id" value="<?= $e((string)($user['psn_id'] ?? '')) ?>" maxlength="80" placeholder="PlayStation Online-ID"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:7px;"><?= Icons::svg('ea', 15) ?> <span>EA App</span></div>
                    <div class="mnc-uc-val"><input type="text" name="ea_id" value="<?= $e((string)($user['ea_id'] ?? '')) ?>" maxlength="80" placeholder="EA-ID / Origin-Name"></div>
                </div>
                <?php if (!empty($profileGamingHtml)): ?>
                    <?= (string)$profileGamingHtml ?>
                <?php endif; ?>
                <?php if (!empty($customFields)): ?>
                    <div class="mnc-uc-subhead">Weitere Profilfelder</div>
                    <?php foreach ($customFields as $cf): ?>
                        <?php $cfId = (int)$cf['id']; $cfVal = (string)($cf['value'] ?? ''); $req = !empty($cf['is_required']) ? ' required' : ''; ?>
                        <div class="mnc-uc-row">
                            <div class="mnc-uc-label"><?= $e($cf['label']) ?><?= !empty($cf['is_required']) ? ' *' : '' ?></div>
                            <div class="mnc-uc-val">
                                <?php if ((string)$cf['field_type'] === 'checkbox'): ?>
                                    <label class="mnc-checkbox"><input type="checkbox" name="custom_fields[<?= $cfId ?>]" value="1" <?= $cfVal === '1' ? 'checked' : '' ?><?= $req ?>><span>Aktivieren</span></label>
                                <?php elseif ((string)$cf['field_type'] === 'select'): ?>
                                    <select name="custom_fields[<?= $cfId ?>]"<?= $req ?>>
                                        <option value="">– Bitte wählen –</option>
                                        <?php foreach ((is_array($cf['options']) ? $cf['options'] : []) as $opt): ?>
                                            <option value="<?= $e($opt) ?>" <?= $cfVal === $opt ? 'selected' : '' ?>><?= $e($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ((string)$cf['field_type'] === 'textarea'): ?>
                                    <textarea name="custom_fields[<?= $cfId ?>]" rows="3" maxlength="1000"<?= $req ?>><?= $e($cfVal) ?></textarea>
                                <?php else: ?>
                                    <input type="<?= (string)$cf['field_type'] === 'url' ? 'url' : 'text' ?>" name="custom_fields[<?= $cfId ?>]" value="<?= $e($cfVal) ?>" maxlength="255"<?= $req ?>>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="mnc-uc-foot is-center">
                <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                <button type="reset" class="mnc-btn">Zurücksetzen</button>
            </div>
        </form>
        <script>
        (function () {
            var tabs = document.querySelectorAll('[data-mnc-ptab]');
            var panes = document.querySelectorAll('[data-mnc-ppane]');
            tabs.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var target = btn.getAttribute('data-mnc-ptab');
                    tabs.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
                    panes.forEach(function (p) { p.hidden = (p.getAttribute('data-mnc-ppane') !== target); });
                });
            });
            var pw = document.getElementById('mncProfNewPw');
            var bar = document.getElementById('mncPwBar');
            var lbl = document.getElementById('mncPwLabel');
            if (pw && bar && lbl) {
                pw.addEventListener('input', function () {
                    var v = pw.value || '';
                    if (!v) {
                        bar.style.width = '0%';
                        bar.style.background = '#cbd5e1';
                        lbl.textContent = 'Kein neues Passwort eingegeben';
                        return;
                    }
                    var score = 0;
                    if (v.length >= 8) score++;
                    if (v.length >= 12) score++;
                    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
                    if (/\d/.test(v)) score++;
                    if (/[^a-zA-Z0-9]/.test(v)) score++;
                    var levels = [
                        { w: '22%', c: '#dc2626', t: 'Sehr schwach' },
                        { w: '42%', c: '#ea580c', t: 'Schwach' },
                        { w: '64%', c: '#ca8a04', t: 'Mittel' },
                        { w: '84%', c: '#16a34a', t: 'Stark' },
                        { w: '100%', c: '#15803d', t: 'Sehr stark' }
                    ];
                    var idx = Math.max(0, Math.min(4, score - 1));
                    bar.style.width = levels[idx].w;
                    bar.style.background = levels[idx].c;
                    lbl.textContent = levels[idx].t;
                });
            }
        })();
        </script>

    <?php elseif ($tab === 'settings'): ?>
        <?php
        $optDesigns = is_array($designChoices ?? null) ? $designChoices : ['' => 'Seiten-Standard', 'default' => 'Standard', 'mynextgaming' => 'MyNextGaming'];
        $curThemeVal = (string)($user['theme_override'] ?? '');
        $pmOn = ($user['pm_allow'] ?? 'all') !== 'none';
        $sigOn = !array_key_exists('show_signatures', $user) || !empty($user['show_signatures']);
        $gbOn = !array_key_exists('profile_gb_enabled', $user) || !empty($user['profile_gb_enabled']);
        $ghostOn = !empty($user['is_ghost']);
        $pnNotifyOn = !empty($user['pm_notify_email']);
        $newsOn = !empty($user['newsletter_optin']);
        $curSound = (int)($user['pn_sound'] ?? 1);
        ?>
        <form method="post" action="index.php?route=account&amp;tab=settings">
            <input type="hidden" name="account_action" value="save_settings">
            <div class="mnc-uc-rows is-split">
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Avatar<small>Wählen Sie einen Avatar, der bei all Ihren Forenbeiträgen, im Benutzerprofil etc. angezeigt wird.</small></div>
                    <div class="mnc-uc-val" style="align-items:center;text-align:center;">
                        <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:10px;font-size:0.78rem;font-weight:700;margin-bottom:6px;">
                            <?php if ((string)$user['avatar_path'] !== ''): ?>
                                <button type="submit" name="quick_remove" value="avatar" style="background:none;border:0;padding:0;color:var(--mnc-primary);font:inherit;cursor:pointer;">Entfernen</button>
                            <?php endif; ?>
                            <a href="index.php?route=account&amp;tab=avatar">Auswählen</a>
                            <a href="index.php?route=account&amp;tab=avatar">Eigenes Avatar hochladen</a>
                        </div>
                        <?php if ((string)$user['avatar_path'] !== ''): ?>
                            <img src="<?= $e($user['avatar_path']) ?>" alt="Avatar" style="max-width:96px;max-height:96px;border-radius:6px;border:1px solid var(--mnc-border);">
                        <?php else: ?>
                            <span class="mnc-avatar" style="width:72px;height:72px;font-size:1.5rem;border-radius:8px;"><?= $e(mb_strtoupper(mb_substr((string)$user['username'], 0, 1))) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Profil Foto<small>Laden Sie Ihr eigenes Profilfoto hoch, das in Ihrem Benutzerprofil angezeigt wird.</small></div>
                    <div class="mnc-uc-val" style="align-items:center;text-align:center;">
                        <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:10px;font-size:0.78rem;font-weight:700;margin-bottom:6px;">
                            <?php if ((string)$user['photo_path'] !== ''): ?>
                                <button type="submit" name="quick_remove" value="photo" style="background:none;border:0;padding:0;color:var(--mnc-primary);font:inherit;cursor:pointer;">Entfernen</button>
                            <?php endif; ?>
                            <a href="index.php?route=account&amp;tab=photo">Eigenes Foto hochladen</a>
                        </div>
                        <?php if ((string)$user['photo_path'] !== ''): ?>
                            <img src="<?= $e($user['photo_path']) ?>" alt="Profil Foto" style="max-width:170px;max-height:190px;border-radius:6px;border:1px solid var(--mnc-border);">
                        <?php else: ?>
                            <span class="mnc-muted" style="font-size:0.78rem;">Kein Profilfoto hochgeladen</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Foto-Sichtbarkeit<small>Legt fest, ab welchem Benutzerstatus dein Profilfoto angezeigt wird.</small></div>
                    <div class="mnc-uc-val">
                        <select name="photo_visibility" style="max-width:220px;">
                            <option value="all" <?= ($user['photo_visibility'] ?? '') === 'all' ? 'selected' : '' ?>>Alle</option>
                            <option value="users" <?= ($user['photo_visibility'] ?? 'users') === 'users' ? 'selected' : '' ?>>Mitglieder</option>
                            <option value="friends" <?= ($user['photo_visibility'] ?? '') === 'friends' ? 'selected' : '' ?>>Freunde</option>
                            <option value="private" <?= ($user['photo_visibility'] ?? '') === 'private' ? 'selected' : '' ?>>Privat</option>
                        </select>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">PN Nutzung<small>Wenn Sie keine privaten Nachrichten (PN) wünschen, schalten Sie diese Option ab.</small></div>
                    <div class="mnc-uc-val" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:14px;">
                        <label class="mnc-checkbox"><input type="radio" name="pm_allow" value="all" <?= $pmOn ? 'checked' : '' ?>><span>angeschaltet</span></label>
                        <label class="mnc-checkbox"><input type="radio" name="pm_allow" value="none" <?= !$pmOn ? 'checked' : '' ?>><span>abgeschaltet</span></label>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">PN-Sound<small>Wähle deinen individuellen Benachrichtigungston für neue Private Nachrichten oder schalte ihn stumm.</small></div>
                    <div class="mnc-uc-val" style="gap:6px;">
                        <select name="pn_sound" id="mncPnSoundSelect" style="max-width:340px;">
                            <option value="0" <?= $curSound === 0 ? 'selected' : '' ?>>Stumm (kein Benachrichtigungston)</option>
                            <option value="1" <?= $curSound === 1 ? 'selected' : '' ?>>Ton 1 – Standard-Gong (Sanft)</option>
                            <option value="2" <?= $curSound === 2 ? 'selected' : '' ?>>Ton 2 – Heller Signal-Ping</option>
                            <option value="3" <?= $curSound === 3 ? 'selected' : '' ?>>Ton 3 – Doppel-Chime (E-Sport)</option>
                        </select>
                        <div>
                            <button type="button" id="mncPnSoundTest" class="mnc-btn mnc-btn-sm">&#9654; Probehören</button>
                        </div>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">PN Benachrichtigung<small>E-Mail-Benachrichtigung, wenn eine neue private Nachricht für Sie vorliegt.</small></div>
                    <div class="mnc-uc-val" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:14px;">
                        <label class="mnc-checkbox"><input type="radio" name="pm_notify_email" value="1" <?= $pnNotifyOn ? 'checked' : '' ?>><span>angeschaltet</span></label>
                        <label class="mnc-checkbox"><input type="radio" name="pm_notify_email" value="0" <?= !$pnNotifyOn ? 'checked' : '' ?>><span>abgeschaltet</span></label>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Mitgliederinformation<small>Legt fest, ob Mitgliederinformationen erwünscht sind.</small></div>
                    <div class="mnc-uc-val" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:14px;">
                        <label class="mnc-checkbox"><input type="radio" name="newsletter_optin" value="1" <?= $newsOn ? 'checked' : '' ?>><span>angeschaltet</span></label>
                        <label class="mnc-checkbox"><input type="radio" name="newsletter_optin" value="0" <?= !$newsOn ? 'checked' : '' ?>><span>abgeschaltet</span></label>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Signaturen<small>Signaturen aller User anzeigen.</small></div>
                    <div class="mnc-uc-val" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:14px;">
                        <label class="mnc-checkbox"><input type="radio" name="show_signatures" value="1" <?= $sigOn ? 'checked' : '' ?>><span>angeschaltet</span></label>
                        <label class="mnc-checkbox"><input type="radio" name="show_signatures" value="0" <?= !$sigOn ? 'checked' : '' ?>><span>abgeschaltet</span></label>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Persönliches Gästebuch<small>Persönliches Gästebuch allen Benutzer anzeigen.</small></div>
                    <div class="mnc-uc-val" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:14px;">
                        <label class="mnc-checkbox"><input type="radio" name="profile_gb_enabled" value="1" <?= $gbOn ? 'checked' : '' ?>><span>angeschaltet</span></label>
                        <label class="mnc-checkbox"><input type="radio" name="profile_gb_enabled" value="0" <?= !$gbOn ? 'checked' : '' ?>><span>abgeschaltet</span></label>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Geistmodus<small>Wenn angeschaltet werden die Onlineanzeigen für Ihr Benutzerkonto unterdrückt.</small></div>
                    <div class="mnc-uc-val" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:14px;">
                        <label class="mnc-checkbox"><input type="radio" name="is_ghost" value="1" <?= $ghostOn ? 'checked' : '' ?>><span>angeschaltet</span></label>
                        <label class="mnc-checkbox"><input type="radio" name="is_ghost" value="0" <?= !$ghostOn ? 'checked' : '' ?>><span>abgeschaltet</span></label>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Design<small>Legen Sie hier ein individuelles Design für sich fest.</small></div>
                    <div class="mnc-uc-val">
                        <select name="theme_override" style="max-width:260px;">
                            <?php foreach ($optDesigns as $dVal => $dLbl): ?>
                                <option value="<?= $e($dVal) ?>" <?= $curThemeVal === $dVal ? 'selected' : '' ?>><?= $e($dLbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Benutzerkonto löschen<small>Das Benutzerkonto wird nach einer weiteren Bestätigung gelöscht.</small></div>
                    <div class="mnc-uc-val">
                        <?php if ($isMainAdmin): ?>
                            <input type="checkbox" disabled title="Hauptadministrator-Konto ist geschützt" style="width:15px;height:15px;">
                        <?php else: ?>
                            <input type="checkbox" name="request_delete_account" value="1" aria-label="Benutzerkonto löschen" style="width:15px;height:15px;">
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="mnc-uc-foot is-center">
                <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                <button type="reset" class="mnc-btn">Zurücksetzen</button>
            </div>
        </form>
        <script>
        (function () {
            var btn = document.getElementById('mncPnSoundTest');
            var sel = document.getElementById('mncPnSoundSelect');
            if (!btn || !sel) { return; }
            btn.addEventListener('click', function () {
                var val = parseInt(sel.value || '0', 10);
                if (!val || !(window.AudioContext || window.webkitAudioContext)) { return; }
                try {
                    var Ctx = window.AudioContext || window.webkitAudioContext;
                    var ctx = new Ctx();
                    var playTone = function (freq, start, dur) {
                        var osc = ctx.createOscillator();
                        var gain = ctx.createGain();
                        osc.type = val === 2 ? 'triangle' : 'sine';
                        osc.frequency.setValueAtTime(freq, ctx.currentTime + start);
                        gain.gain.setValueAtTime(0.16, ctx.currentTime + start);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + dur);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(ctx.currentTime + start);
                        osc.stop(ctx.currentTime + start + dur);
                    };
                    if (val === 1) { playTone(523.25, 0, 0.28); playTone(659.25, 0.12, 0.3); }
                    else if (val === 2) { playTone(880, 0, 0.22); }
                    else { playTone(587.33, 0, 0.16); playTone(880, 0.14, 0.28); }
                } catch (e) {}
            });
        })();
        </script>

    <?php elseif ($tab === 'signature'): ?>
        <?php
        $sigPath = trim((string)($user['sig_image_path'] ?? ''));
        $sigMaxKb = $config->getInt('sig_image_max_kb', 2048);
        $sigMaxW = $config->getInt('sig_image_max_width', 500);
        $sigMaxH = $config->getInt('sig_image_max_height', 200);
        $sigDispH = $config->getInt('sig_image_display_max_height', 250);
        $sigImgAllowed = $config->getBool('member_allow_sig_images', true);
        $sigRaw = (string)($user['signature'] ?? '');
        $sigPreviewHtml = $sigRaw !== '' ? Bbcode::toHtml($sigRaw) : '';
        if ($sigPreviewHtml !== '' && stripos($sigPreviewHtml, '[sigpic]') !== false) {
            $sigImgTag = $sigPath !== ''
                ? '<img src="' . $e($sigPath) . '" alt="Signatur-Bild" style="max-width:100%;max-height:' . $sigDispH . 'px;border-radius:4px;">'
                : '';
            $sigPreviewHtml = (string)preg_replace('/\[sigpic\]/i', $sigImgTag, $sigPreviewHtml);
        }
        ?>
        <div id="mncSigTopPreview" style="display:none;border-bottom:1px solid var(--mnc-border);">
            <div style="background:linear-gradient(90deg,rgba(20,122,66,.12),rgba(20,122,66,.05));border-bottom:1px solid var(--mnc-border);padding:7px 12px;text-align:center;font-weight:800;font-size:12.5px;color:var(--mnc-primary,#14532d);">Vorschau (noch nicht gespeichert)</div>
            <div id="mncSigTopPreviewBody" class="mnc-bb-preview" style="background:#d8e6ea;padding:12px 14px;text-align:center;color:#1e293b;"></div>
        </div>
        <div class="mnc-uc-rows">
            <div class="mnc-uc-row">
                <div class="mnc-uc-label">Aktuelle Signatur</div>
                <div class="mnc-uc-val" style="align-items:center;text-align:center;">
                    <?php if ($sigPreviewHtml !== ''): ?>
                        <div><?= $sigPreviewHtml ?></div>
                    <?php else: ?>
                        <span class="mnc-muted" style="font-size:0.78rem;">Noch keine Signatur hinterlegt.</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mnc-uc-row">
                <div class="mnc-uc-label">Aktuelles Signatur-Bild</div>
                <div class="mnc-uc-val" style="align-items:center;text-align:center;">
                    <?php if ($sigPath !== ''): ?>
                        <img src="<?= $e($sigPath) ?>" alt="Aktuelles Signatur-Bild" style="max-width:100%;max-height:<?= $sigDispH ?>px;border-radius:4px;border:1px solid var(--mnc-border);">
                    <?php else: ?>
                        <span class="mnc-muted" style="font-size:0.78rem;">Kein Signatur-Bild hochgeladen.</span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($sigImgAllowed): ?>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Neues Signatur-Bild hochladen</div>
                    <div class="mnc-uc-val">
                        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                            <form method="post" action="index.php?route=account&amp;tab=signature" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0;">
                                <input type="hidden" name="account_action" value="upload_sig_image">
                                <input type="file" name="sig_image" accept="image/jpeg,image/png,image/gif,image/webp" required style="font-size:0.76rem;max-width:260px;">
                                <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Hochladen</button>
                            </form>
                            <?php if ($sigPath !== ''): ?>
                                <form method="post" action="index.php?route=account&amp;tab=signature" style="margin:0;">
                                    <input type="hidden" name="account_action" value="delete_sig_image">
                                    <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Löschen</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <small class="mnc-muted" style="margin-top:5px;line-height:1.35;">
                            Erlaubte Formate: GIF, JPG, PNG, WebP | Maximale Dateigröße: <?= $sigMaxKb ?> KB<br>
                            Maximale Höhe: <?= $sigMaxH ?> Pixel | Maximale Breite: <?= $sigMaxW ?> Pixel
                        </small>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <form method="post" action="index.php?route=account&amp;tab=signature">
            <input type="hidden" name="account_action" value="save_signature">
            <div style="padding:0.65rem 0.9rem 0.2rem;display:flex;justify-content:flex-end;flex-wrap:wrap;gap:8px;font-size:0.76rem;font-weight:700;">
                <?php if ($sigImgAllowed): ?>
                    <a href="#mncSigTextarea" data-mnc-insert-sig="[SIGPIC]">[ Signatur-Bild in die Signatur einfügen ]</a>
                <?php endif; ?>
                <?php if (!empty($signatureInsertHtml)): ?>
                    <?= (string)$signatureInsertHtml ?>
                <?php endif; ?>
            </div>
            <div style="padding:0.2rem 0.9rem 0.75rem;">
                <textarea name="signature" id="mncSigTextarea" rows="6" data-mnc-bbcode="1" maxlength="<?= (int)$config->getInt('forum_max_sig_len', 600) ?>"><?= $e($sigRaw) ?></textarea>
            </div>
            <div class="mnc-uc-foot is-center">
                <button type="button" class="mnc-btn mnc-btn-primary" id="mncSigPreviewBtn">Vorschau</button>
                <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                <a href="index.php?route=account" style="font-size:0.78rem;margin-left:6px;">Zurück zum Persönlichen Bereich</a>
            </div>
        </form>

        <div class="mnc-uc-rows" style="border-top:1px solid var(--mnc-border);">
            <div class="mnc-uc-row">
                <div class="mnc-uc-label"><strong>[SIGPIC]</strong></div>
                <div class="mnc-uc-val" style="font-size:0.78rem;">An dieser Stelle wird Ihr hochgeladenes Signatur-Bild angezeigt. Jeder Benutzer kann diesen Code in seiner Signatur verwenden.</div>
            </div>
            <div class="mnc-uc-row">
                <div class="mnc-uc-label"><strong>Bilder</strong></div>
                <div class="mnc-uc-val" style="font-size:0.78rem;">Bild-BB-Codes: <code>[IMG]</code>, <code>[IMGR]</code>, <code>[IMGL]</code></div>
            </div>
        </div>

        <?php if (!empty($signatureExtraHtml)): ?>
            <div style="border-top:1px solid var(--mnc-border);"><?= (string)$signatureExtraHtml ?></div>
        <?php endif; ?>

        <script>
        (function () {
            var ta = document.getElementById('mncSigTextarea');
            if (!ta) { return; }
            document.querySelectorAll('[data-mnc-insert-sig]').forEach(function (lnk) {
                lnk.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    var tag = lnk.getAttribute('data-mnc-insert-sig') || '';
                    if (!tag) { return; }
                    var s = ta.selectionStart || 0;
                    var e = ta.selectionEnd || 0;
                    ta.value = ta.value.slice(0, s) + tag + ta.value.slice(e);
                    ta.focus();
                    ta.setSelectionRange(s + tag.length, s + tag.length);
                });
            });
            var pBtn = document.getElementById('mncSigPreviewBtn');
            var pBox = document.getElementById('mncSigTopPreview');
            var pBody = document.getElementById('mncSigTopPreviewBody');
            var sigImgUrl = <?= json_encode($sigPath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
            var sigDispH = <?= (int)$sigDispH ?>;
            function escHtml(s) {
                return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }
            function renderSigPreview(raw) {
                var s = escHtml(raw);
                s = s.replace(/\[b\]([\s\S]*?)\[\/b\]/gi, '<strong>$1</strong>');
                s = s.replace(/\[i\]([\s\S]*?)\[\/i\]/gi, '<em>$1</em>');
                s = s.replace(/\[u\]([\s\S]*?)\[\/u\]/gi, '<u>$1</u>');
                s = s.replace(/\[s\]([\s\S]*?)\[\/s\]/gi, '<s>$1</s>');
                s = s.replace(/\[center\]([\s\S]*?)\[\/center\]/gi, '<div style="text-align:center;">$1</div>');
                s = s.replace(/\[right\]([\s\S]*?)\[\/right\]/gi, '<div style="text-align:right;">$1</div>');
                s = s.replace(/\[left\]([\s\S]*?)\[\/left\]/gi, '<div style="text-align:left;">$1</div>');
                s = s.replace(/\[color=([#a-z0-9]+)\]([\s\S]*?)\[\/color\]/gi, '<span style="color:$1;">$2</span>');
                s = s.replace(/\[size=(\d{1,2})\]([\s\S]*?)\[\/size\]/gi, '<span style="font-size:$1px;">$2</span>');
                s = s.replace(/\[url=(https?:\/\/[^\]]+)\]([\s\S]*?)\[\/url\]/gi, '<a href="$1" target="_blank" rel="noopener noreferrer">$2</a>');
                s = s.replace(/\[img\](https?:\/\/[^\[]+|uploads\/[^\[]+|plugins\/[^\[]+)\[\/img\]/gi, '<img src="$1" alt="Bild" style="max-width:100%;height:auto;">');
                s = s.replace(/\[imgl\](https?:\/\/[^\[]+|uploads\/[^\[]+|plugins\/[^\[]+)\[\/imgl\]/gi, '<img src="$1" alt="Bild" style="max-width:100%;height:auto;float:left;margin:0 8px 4px 0;">');
                s = s.replace(/\[imgr\](https?:\/\/[^\[]+|uploads\/[^\[]+|plugins\/[^\[]+)\[\/imgr\]/gi, '<img src="$1" alt="Bild" style="max-width:100%;height:auto;float:right;margin:0 0 4px 8px;">');
                if (sigImgUrl) {
                    s = s.replace(/\[sigpic\]/gi, '<img src="' + escHtml(sigImgUrl) + '" alt="Signatur-Bild" style="max-width:100%;max-height:' + sigDispH + 'px;border-radius:4px;">');
                } else {
                    s = s.replace(/\[sigpic\]/gi, '');
                }
                return s.replace(/\r?\n/g, '<br>');
            }
            if (pBtn && pBox && pBody) {
                pBtn.addEventListener('click', function () {
                    var val = ta.value || '';
                    pBody.innerHTML = val.trim() ? renderSigPreview(val) : '<span class="mnc-muted">Leere Signatur</span>';
                    document.dispatchEvent(new CustomEvent('mnc:sig-preview', { detail: { body: pBody, raw: val } }));
                    pBox.style.display = 'block';
                    pBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
            }
        })();
        </script>

    <?php elseif ($tab === 'avatar' || $tab === 'media'): ?>
        <div class="mnc-uc-subhead"><?= Icons::svg('palette', 14) ?> Aktueller Avatar &amp; Upload (max. <?= $avKb ?> KB, <?= $avPx ?>&times;<?= $avPx ?> px)</div>
        <div class="mnc-uc-rows">
            <div class="mnc-uc-row">
                <div class="mnc-uc-label">Aktueller Avatar</div>
                <div class="mnc-uc-val" style="display:flex;align-items:center;gap:0.85rem;flex-wrap:wrap;">
                    <?php if ((string)$user['avatar_path'] !== ''): ?>
                        <img class="mnc-avatar" src="<?= $e($user['avatar_path']) ?>" alt="Aktueller Avatar">
                        <form method="post" action="index.php?route=account&amp;tab=<?= $e($tab) ?>">
                            <input type="hidden" name="account_action" value="delete_avatar">
                            <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm"><?= Icons::svg('trash', 13) ?> Avatar entfernen</button>
                        </form>
                    <?php else: ?>
                        <span class="mnc-muted">Kein Avatar ausgewählt.</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($config->getBool('avatar_upload_enabled', true)): ?>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Eigenen Avatar hochladen<small>JPG, PNG oder WebP</small></div>
                    <div class="mnc-uc-val">
                        <form method="post" action="index.php?route=account&amp;tab=<?= $e($tab) ?>" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                            <input type="hidden" name="account_action" value="upload_avatar">
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm"><?= Icons::svg('upload', 13) ?> Hochladen</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($config->getBool('avatar_gallery_enabled', true) && !empty($galleryAvatars)): ?>
            <div class="mnc-uc-subhead"><?= Icons::svg('star', 14) ?> Avatar-Galerie (1-Klick-Auswahl)</div>
            <div style="padding:0.8rem 0.9rem;display:flex;flex-wrap:wrap;gap:0.65rem;">
                <?php foreach ($galleryAvatars as $gav): ?>
                    <?php $isSel = (string)$user['avatar_path'] === $gav['path']; ?>
                    <form method="post" action="index.php?route=account&amp;tab=<?= $e($tab) ?>" style="text-align:center;">
                        <input type="hidden" name="account_action" value="select_gallery_avatar">
                        <input type="hidden" name="gallery_file" value="<?= $e($gav['file']) ?>">
                        <button type="submit" style="background:<?= $isSel ? 'var(--mnc-primary-soft)' : 'var(--mnc-surface-alt)' ?>;border:2px solid <?= $isSel ? 'var(--mnc-primary)' : 'var(--mnc-border)' ?>;border-radius:9px;padding:0.4rem;cursor:pointer;">
                            <img src="<?= $e($gav['path']) ?>" alt="<?= $e($gav['label']) ?>" style="width:58px;height:58px;display:block;border-radius:7px;">
                            <small style="display:block;margin-top:0.2rem;font-size:0.72rem;"><?= $e($gav['label']) ?></small>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'media'): ?>
            <div class="mnc-uc-subhead"><?= Icons::svg('image', 14) ?> Benutzerfoto (max. <?= $phKb ?> KB, <?= $phPx ?>&times;<?= $phPx ?> px)</div>
            <div class="mnc-uc-rows">
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Benutzerfoto</div>
                    <div class="mnc-uc-val">
                        <?php if ((string)$user['photo_path'] !== ''): ?>
                            <p style="margin:0 0 0.5rem;"><img class="mnc-user-photo" src="<?= $e($user['photo_path']) ?>" alt="Benutzerfoto" style="max-height:200px;"></p>
                        <?php endif; ?>
                        <form method="post" action="index.php?route=account&amp;tab=media" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                            <input type="hidden" name="account_action" value="upload_photo">
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
                            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm"><?= Icons::svg('upload', 13) ?> Foto speichern</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'photo'): ?>
        <div class="mnc-uc-subhead"><?= Icons::svg('image', 14) ?> Persönliches Benutzerfoto (max. <?= $phKb ?> KB, <?= $phPx ?>&times;<?= $phPx ?> px)</div>
        <div class="mnc-uc-rows">
            <div class="mnc-uc-row">
                <div class="mnc-uc-label">Aktuelles Foto</div>
                <div class="mnc-uc-val">
                    <?php if ((string)$user['photo_path'] !== ''): ?>
                        <p style="margin:0 0 0.6rem;"><img class="mnc-user-photo" src="<?= $e($user['photo_path']) ?>" alt="Aktuelles Benutzerfoto" style="max-height:260px;"></p>
                        <form method="post" action="index.php?route=account&amp;tab=photo">
                            <input type="hidden" name="account_action" value="delete_photo">
                            <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm"><?= Icons::svg('trash', 13) ?> Foto entfernen</button>
                        </form>
                    <?php else: ?>
                        <span class="mnc-muted">Noch kein Benutzerfoto hochgeladen.</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mnc-uc-row">
                <div class="mnc-uc-label">Neues Foto hochladen<small>JPG, PNG oder WebP</small></div>
                <div class="mnc-uc-val">
                    <form method="post" action="index.php?route=account&amp;tab=photo" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                        <input type="hidden" name="account_action" value="upload_photo">
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm"><?= Icons::svg('upload', 13) ?> Foto speichern</button>
                    </form>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'guestbook'): ?>
        <form method="post" action="index.php?route=account&amp;tab=guestbook">
            <input type="hidden" name="account_action" value="pgb_toggle">
            <div class="mnc-uc-rows">
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Profil-Gästebuch</div>
                    <div class="mnc-uc-val" style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                        <label class="mnc-checkbox"><input type="checkbox" name="profile_gb_enabled" value="1" <?= (!array_key_exists('profile_gb_enabled', $user) || !empty($user['profile_gb_enabled'])) ? 'checked' : '' ?>><span>Für andere Mitglieder freischalten</span></label>
                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Speichern</button>
                    </div>
                </div>
            </div>
        </form>
        <div class="mnc-uc-subhead"><?= Icons::svg('book', 14) ?> Einträge in meinem Profil-Gästebuch (<?= count($profileGbEntries) ?>)</div>
        <div style="padding:0.75rem 0.9rem;">
            <?php if (empty($profileGbEntries)): ?>
                <p class="mnc-muted" style="margin:0;">Noch keine Einträge in deinem Profil-Gästebuch vorhanden.</p>
            <?php else: ?>
                <?php foreach ($profileGbEntries as $gbe): ?>
                    <div class="mnc-comment-item" style="margin-bottom:0.6rem;">
                        <div class="mnc-comment-head">
                            <strong><?= $e($gbe['author_name']) ?></strong>
                            <span class="mnc-muted" style="font-size:0.8rem;"><?= $e(date('d.m.Y H:i', max(1, (int)$gbe['created_at']))) ?></span>
                        </div>
                        <div><?= Bbcode::toHtml((string)$gbe['body']) ?></div>
                        <form method="post" action="index.php?route=account&amp;tab=guestbook" style="margin-top:0.4rem;">
                            <input type="hidden" name="account_action" value="pgb_delete">
                            <input type="hidden" name="entry_id" value="<?= (int)$gbe['id'] ?>">
                            <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm"><?= Icons::svg('trash', 12) ?> Entfernen</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    <?php elseif ($tab === 'friends'): ?>
        <?php if ($incomingRequests !== []): ?>
            <div class="mnc-uc-subhead"><?= Icons::svg('bell', 14) ?> Offene Freundschaftsanfragen (<?= count($incomingRequests) ?>)</div>
            <div class="mnc-table-wrap">
                <table class="mnc-pm-table">
                    <thead><tr><th>Benutzer</th><th style="text-align:right;">Aktion</th></tr></thead>
                    <tbody>
                    <?php foreach ($incomingRequests as $reqUser): ?>
                        <tr>
                            <td><?= $statusColors->renderUsername((string)$reqUser['username'], (string)$reqUser['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$reqUser['id'], !empty($reqUser['is_main_admin'])) ?></td>
                            <td style="text-align:right;white-space:nowrap;">
                                <form method="post" action="index.php?route=account&amp;tab=friends" style="display:inline-flex;margin:0;"><input type="hidden" name="account_action" value="friend_accept"><input type="hidden" name="other_id" value="<?= (int)$reqUser['id'] ?>"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Annehmen</button></form>
                                <form method="post" action="index.php?route=account&amp;tab=friends" style="display:inline-flex;margin:0;"><input type="hidden" name="account_action" value="friend_remove"><input type="hidden" name="other_id" value="<?= (int)$reqUser['id'] ?>"><button type="submit" class="mnc-btn mnc-btn-sm">Ablehnen</button></form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($friends === []): ?>
            <div style="padding:1rem;text-align:center;" class="mnc-muted">Noch keine Freunde hinzugefügt. Besuche die <a href="index.php?route=members">Mitgliederliste</a>.</div>
        <?php else: ?>
            <div class="mnc-table-wrap">
                <table class="mnc-pm-table">
                    <thead>
                        <tr>
                            <th style="width:26px;text-align:center;"><?= Icons::svg('user', 13) ?></th>
                            <th>Benutzername</th>
                            <th>Mail</th>
                            <th style="width:42px;text-align:center;">Sex</th>
                            <th style="width:38px;text-align:center;">PN</th>
                            <th style="width:38px;text-align:center;">GB</th>
                            <th style="width:38px;text-align:center;">HP</th>
                            <th style="width:82px;text-align:center;">Messenger</th>
                            <th style="width:58px;text-align:center;">Löschen</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($friends as $f): ?>
                        <?php
                        $fid = (int)$f['id'];
                        $fOn = empty($f['is_ghost']) && (int)($f['last_activity_at'] ?? 0) >= (time() - 900);
                        $fMailVis = !empty($f['email_visible']) && (string)($f['email'] ?? '') !== '';
                        $fGender = (string)($f['gender'] ?? '');
                        $fPmOk = ($f['pm_allow'] ?? 'all') !== 'none';
                        $fGbOk = !array_key_exists('profile_gb_enabled', $f) || !empty($f['profile_gb_enabled']);
                        $fHp = trim((string)($f['homepage'] ?? ''));
                        $fDisc = trim((string)($f['discord'] ?? ''));
                        $fMsg = trim((string)($f['messenger'] ?? ''));
                        $fWa = trim((string)($f['whatsapp'] ?? ''));
                        $dimStyle = 'opacity:0.24;filter:grayscale(1);';
                        ?>
                        <tr>
                            <td style="text-align:center;" title="<?= $fOn ? 'Online' : 'Offline' ?>">
                                <span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:<?= $fOn ? '#16a34a' : '#dc2626' ?>;"></span>
                            </td>
                            <td>
                                <?= $statusColors->renderUsername((string)$f['username'], (string)$f['role_slug'], 'body', 'index.php?route=profile&id=' . $fid, !empty($f['is_main_admin'])) ?>
                            </td>
                            <td style="font-size:0.75rem;">
                                <?php if ($fMailVis): ?>
                                    <a href="mailto:<?= $e((string)$f['email']) ?>"><?= $e((string)$f['email']) ?></a>
                                <?php else: ?>
                                    <span class="mnc-muted">Wünscht keine E-Mails</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;font-size:0.9rem;font-weight:700;">
                                <?php if ($fGender === 'm'): ?>
                                    <span style="color:#2563eb;" title="Männlich">&#9794;</span>
                                <?php elseif ($fGender === 'w'): ?>
                                    <span style="color:#db2777;" title="Weiblich">&#9792;</span>
                                <?php elseif ($fGender === 'd'): ?>
                                    <span style="color:#7c3aed;" title="Divers">&#9895;</span>
                                <?php else: ?>
                                    <span class="mnc-muted">&ndash;</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($fPmOk): ?>
                                    <a href="index.php?route=pm-compose&amp;to=<?= rawurlencode((string)$f['username']) ?>" title="PN schreiben"><?= Icons::svg('mail-gold', 14) ?></a>
                                <?php else: ?>
                                    <span style="<?= $dimStyle ?>" title="Keine PNs erwünscht"><?= Icons::svg('mail-gold', 14) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($fGbOk): ?>
                                    <a href="index.php?route=profile&amp;id=<?= $fid ?>#profile-gb" title="Profil-Gästebuch"><?= Icons::svg('book', 14) ?></a>
                                <?php else: ?>
                                    <span style="<?= $dimStyle ?>" title="Gästebuch deaktiviert"><?= Icons::svg('book', 14) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($fHp !== ''): ?>
                                    <a href="<?= $e($fHp) ?>" target="_blank" rel="noopener noreferrer" title="<?= $e($fHp) ?>"><?= Icons::svg('home', 14) ?></a>
                                <?php else: ?>
                                    <span style="<?= $dimStyle ?>" title="Keine Homepage"><?= Icons::svg('home', 14) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;white-space:nowrap;">
                                <span style="display:inline-flex;align-items:center;gap:4px;">
                                    <span style="<?= $fDisc === '' ? $dimStyle : '' ?>" title="<?= $fDisc !== '' ? ('Discord: ' . $e($fDisc)) : 'Kein Discord' ?>"><?= Icons::svg('discord', 14) ?></span>
                                    <span style="<?= $fMsg === '' ? $dimStyle : '' ?>" title="<?= $fMsg !== '' ? ('Messenger: ' . $e($fMsg)) : 'Kein Messenger' ?>"><?= Icons::svg('messenger', 14) ?></span>
                                    <span style="<?= $fWa === '' ? $dimStyle : '' ?>" title="<?= $fWa !== '' ? ('WhatsApp: ' . $e($fWa)) : 'Kein WhatsApp' ?>"><?= Icons::svg('whatsapp', 14) ?></span>
                                </span>
                            </td>
                            <td style="text-align:center;">
                                <form method="post" action="index.php?route=account&amp;tab=friends" style="margin:0;display:inline-flex;" onsubmit="return confirm('Freund wirklich aus der Liste entfernen?');">
                                    <input type="hidden" name="account_action" value="friend_remove">
                                    <input type="hidden" name="other_id" value="<?= $fid ?>">
                                    <button type="submit" title="Aus Freundesliste entfernen" style="background:none;border:0;padding:0;cursor:pointer;line-height:1;display:inline-flex;"><?= Icons::svg('delete-circle', 14) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <details style="border-top:1px solid var(--mnc-border);">
            <summary class="mnc-uc-subhead" style="cursor:pointer;list-style:none;"><?= Icons::svg('lock', 14) ?> Blockliste / Ignorierte Benutzer (<?= count($ignoredUsers) ?>)</summary>
            <div style="padding:0.7rem 0.9rem;">
                <form method="post" action="index.php?route=account&amp;tab=friends" style="display:flex;gap:0.45rem;margin-bottom:0.7rem;max-width:420px;">
                    <input type="hidden" name="account_action" value="ignore_add">
                    <input type="text" name="ignore_username" placeholder="Benutzername blockieren…" required style="flex:1;padding:0.36rem 0.55rem;border:1px solid var(--mnc-border);border-radius:5px;">
                    <button type="submit" class="mnc-btn mnc-btn-sm">Blockieren</button>
                </form>
                <?php if (empty($ignoredUsers)): ?>
                    <p class="mnc-muted" style="margin:0;">Deine Blockliste ist leer.</p>
                <?php else: ?>
                    <table class="mnc-pm-table">
                        <thead><tr><th>Benutzer</th><th style="text-align:right;">Aktion</th></tr></thead>
                        <tbody>
                        <?php foreach ($ignoredUsers as $ig): ?>
                            <tr>
                                <td><?= $e($ig['username']) ?></td>
                                <td style="text-align:right;"><form method="post" action="index.php?route=account&amp;tab=friends" style="margin:0;display:inline-flex;"><input type="hidden" name="account_action" value="ignore_remove"><input type="hidden" name="other_id" value="<?= (int)$ig['id'] ?>"><button type="submit" class="mnc-btn mnc-btn-sm">Entblocken</button></form></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </details>

    <?php elseif ($tab === 'subscriptions'): ?>
        <div class="mnc-uc-subhead"><?= Icons::svg('star', 14) ?> Abonnierte Forenthemen (<?= count($forumFavorites) ?>)</div>
        <div style="padding:0.7rem 0.9rem;">
            <?php if (empty($forumFavorites)): ?>
                <p class="mnc-muted" style="margin:0;">Du hast noch keine Forenthemen abonniert.</p>
            <?php else: ?>
                <table class="mnc-table">
                    <thead><tr><th>Thema</th><th>Board</th><th>Antworten</th><th>Aktion</th></tr></thead>
                    <tbody>
                    <?php foreach ($forumFavorites as $fav): ?>
                        <tr>
                            <td><a href="index.php?route=forum-topic&amp;id=<?= (int)$fav['topic_id'] ?>"><?= $e($fav['title']) ?></a></td>
                            <td><?= $e($fav['board_title'] ?? '') ?></td>
                            <td><?= (int)($fav['replies_count'] ?? 0) ?></td>
                            <td><form method="post" action="index.php?route=account&amp;tab=subscriptions"><input type="hidden" name="account_action" value="unsub_topic"><input type="hidden" name="topic_id" value="<?= (int)$fav['topic_id'] ?>"><button type="submit" class="mnc-btn mnc-btn-sm">Abmelden</button></form></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="mnc-uc-subhead"><?= Icons::svg('file-text', 14) ?> Meine eingereichten Inhalte (<?= count($mySubmissions) ?>) &amp; Weblinks (<?= count($myLinks) ?>)</div>
        <div style="padding:0.7rem 0.9rem;" class="mnc-grid-2">
            <div>
                <?php if (empty($mySubmissions)): ?>
                    <p class="mnc-muted" style="margin:0;">Keine eingereichten Inhalte. <a href="index.php?route=submit">Jetzt einreichen &raquo;</a></p>
                <?php else: ?>
                    <table class="mnc-table">
                        <thead><tr><th>Titel</th><th>Typ</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($mySubmissions as $ms): ?>
                            <tr><td><?= $e($ms['title']) ?></td><td><code><?= $e($ms['content_type']) ?></code></td><td><span class="mnc-pill <?= (string)$ms['status'] === 'published' ? 'mnc-pill-ok' : 'mnc-pill-warn' ?>"><?= $e($ms['status']) ?></span></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            <div>
                <?php if (empty($myLinks)): ?>
                    <p class="mnc-muted" style="margin:0;">Keine eingereichten Weblinks.</p>
                <?php else: ?>
                    <table class="mnc-table">
                        <thead><tr><th>Weblink</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($myLinks as $ml): ?>
                            <tr><td><a href="<?= $e($ml['url']) ?>" target="_blank" rel="noopener"><?= $e($ml['title']) ?></a></td><td><span class="mnc-pill <?= (string)$ml['status'] === 'published' ? 'mnc-pill-ok' : 'mnc-pill-warn' ?>"><?= $e($ml['status']) ?></span></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($tab === 'uploads'): ?>
        <?php
        $renderUpPager = static function (int $cur, int $total, string $sub) use ($e): string {
            if ($total <= 1) {
                return '';
            }
            $base = 'index.php?route=account&tab=uploads&sub=' . urlencode($sub) . '&up_page=';
            $out = '<div class="mnc-up-pager"><strong>Seiten (' . $total . '):</strong> ';
            if ($cur > 1) {
                $out .= '<a href="' . $e($base . ($cur - 1)) . '">&lt; zurück</a> ';
            }
            $start = max(1, $cur - 4);
            $end = min($total, $cur + 4);
            if ($start > 1) {
                $out .= '<a href="' . $e($base . '1') . '">1</a> ';
                if ($start > 2) {
                    $out .= '<span class="mnc-muted">&hellip;</span> ';
                }
            }
            for ($p = $start; $p <= $end; $p++) {
                if ($p === $cur) {
                    $out .= '<span class="is-cur">(' . $p . ')</span> ';
                } else {
                    $out .= '<a href="' . $e($base . $p) . '">' . $p . '</a> ';
                }
            }
            if ($end < $total) {
                if ($end < $total - 1) {
                    $out .= '<span class="mnc-muted">&hellip;</span> ';
                }
                $out .= '<a href="' . $e($base . $total) . '">' . $total . '</a> ';
            }
            if ($cur < $total) {
                $out .= '<a href="' . $e($base . ($cur + 1)) . '">weiter &gt;</a>';
            }
            $out .= '</div>';
            return $out;
        };
        ?>
        <div class="mnc-up-wrap">
            <div class="mnc-up-subtabs">
                <a class="mnc-up-subtab<?= $uploadsSub === 'images' ? ' is-active' : '' ?>" href="index.php?route=account&amp;tab=uploads&amp;sub=images">Meine Bilder (<?= $hostedCount ?>)</a>
                <a class="mnc-up-subtab<?= $uploadsSub === 'attachments' ? ' is-active' : '' ?>" href="index.php?route=account&amp;tab=uploads&amp;sub=attachments">Meine Anhänge (<?= $attachmentsCount ?>)</a>
            </div>

            <?php if ($uploadsSub === 'images'): ?>
                <form method="post" action="index.php?route=account&amp;tab=uploads&amp;sub=images" enctype="multipart/form-data" class="mnc-up-upload-box">
                    <input type="hidden" name="account_action" value="upload_hosted_image">
                    <div class="mnc-up-upload-title">Neues Bild hochladen (JPG, PNG, GIF, WebP &ndash; max. <?= (int)$hostedMaxKb ?> KB)</div>
                    <div class="mnc-up-upload-row">
                        <input type="file" name="hosted_image" accept="image/jpeg,image/png,image/gif,image/webp" required>
                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Bild hochladen</button>
                    </div>
                </form>

                <?= $renderUpPager($upPage, $upTotalPages, 'images') ?>

                <?php if ($myUploads === []): ?>
                    <div class="mnc-up-empty">Du hast noch keine eigenen Bilder hochgeladen. Lade oben dein erstes Bild hoch, um direkt BB-Code, Lightbox-Code und Direktlink zu erhalten.</div>
                <?php else: ?>
                    <?php foreach ($myUploads as $idx => $up): ?>
                        <?php
                        $num = (($upPage - 1) * $upPerPage) + $idx + 1;
                        $upPath = (string)$up['stored_name'];
                        $upOrig = (string)$up['original_name'];
                        $upBb = '[img]' . $upPath . '[/img]';
                        $upLb = '[lightbox=' . $upPath . ']' . $upPath . '[/lightbox]';
                        $upDirect = ($uploadsBaseUrl !== '' ? $uploadsBaseUrl . '/' : '') . ltrim($upPath, '/');
                        $imgW = (int)($up['img_w'] ?? 0);
                        $imgH = (int)($up['img_h'] ?? 0);
                        ?>
                        <article class="mnc-up-card">
                            <div class="mnc-up-card-left">
                                <div class="mnc-up-num">#<?= $num ?></div>
                                <a href="<?= $e($upPath) ?>" data-mnc-lightbox="1" title="<?= $e($upOrig) ?>" class="mnc-up-thumb-link">
                                    <img src="<?= $e($upPath) ?>" alt="<?= $e($upOrig) ?>" loading="lazy">
                                </a>
                            </div>
                            <div class="mnc-up-card-right">
                                <div class="mnc-up-code-row">
                                    <span class="mnc-up-code-lbl">BB-Code:</span>
                                    <input type="text" readonly value="<?= $e($upBb) ?>" onclick="this.select();">
                                    <button type="button" class="mnc-up-copy-btn" data-mnc-copy="<?= $e($upBb) ?>">Kopieren</button>
                                </div>
                                <div class="mnc-up-code-row">
                                    <span class="mnc-up-code-lbl">Lightbox:</span>
                                    <input type="text" readonly value="<?= $e($upLb) ?>" onclick="this.select();">
                                    <button type="button" class="mnc-up-copy-btn" data-mnc-copy="<?= $e($upLb) ?>">Kopieren</button>
                                </div>
                                <div class="mnc-up-code-row">
                                    <span class="mnc-up-code-lbl">Direktlink:</span>
                                    <input type="text" readonly value="<?= $e($upDirect) ?>" onclick="this.select();">
                                    <button type="button" class="mnc-up-copy-btn" data-mnc-copy="<?= $e($upDirect) ?>">Kopieren</button>
                                </div>
                                <div class="mnc-up-card-foot">
                                    <span>
                                        Upload: <strong><?= $e(date('d.m.Y (H:i)', max(1, (int)$up['created_at']))) ?></strong>
                                        &middot; Größe: <strong><?= $e(number_format(((int)$up['file_size']) / 1024, 2, ',', '.')) ?> KB</strong>
                                        <?php if ($imgW > 0 && $imgH > 0): ?>
                                            &middot; Format: <strong><?= $imgW ?> &times; <?= $imgH ?> px</strong>
                                        <?php endif; ?>
                                    </span>
                                    <form method="post" action="index.php?route=account&amp;tab=uploads&amp;sub=images" style="margin:0;" onsubmit="return confirm('Dieses Bild wirklich dauerhaft löschen?');">
                                        <input type="hidden" name="account_action" value="delete_upload">
                                        <input type="hidden" name="upload_id" value="<?= (int)$up['id'] ?>">
                                        <input type="hidden" name="sub" value="images">
                                        <button type="submit" class="mnc-up-del-btn">&#10005; Bild löschen</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?= $renderUpPager($upPage, $upTotalPages, 'images') ?>
            <?php else: ?>
                <?= $renderUpPager($upPage, $upTotalPages, 'attachments') ?>

                <?php if ($myUploads === []): ?>
                    <div class="mnc-up-empty">Du hast noch keine Dateianhänge hochgeladen. Anhänge aus Forum, PNs, Kommentaren, Gästebuch und Inhalten erscheinen automatisch hier.</div>
                <?php else: ?>
                    <?php foreach ($myUploads as $idx => $up): ?>
                        <?php
                        $num = (($upPage - 1) * $upPerPage) + $idx + 1;
                        $upPath = (string)$up['stored_name'];
                        $upOrig = (string)$up['original_name'];
                        $upIsImg = !empty($up['is_image']);
                        $upBb = $upIsImg
                            ? '[img]' . $upPath . '[/img]'
                            : '[url=' . $upPath . ']' . $upOrig . '[/url]';
                        $upDirect = ($uploadsBaseUrl !== '' ? $uploadsBaseUrl . '/' : '') . ltrim($upPath, '/');
                        $imgW = (int)($up['img_w'] ?? 0);
                        $imgH = (int)($up['img_h'] ?? 0);
                        $scopeLbl = match ((string)$up['scope']) {
                            'forum' => 'Forum',
                            'pm' => 'PN',
                            'guestbook' => 'Gästebuch',
                            'comment' => 'Kommentar',
                            default => 'Inhalt',
                        };
                        ?>
                        <article class="mnc-up-card">
                            <div class="mnc-up-card-left">
                                <div class="mnc-up-num">#<?= $num ?> <span class="mnc-pill" style="font-size:0.65rem;padding:1px 6px;"><?= $e($scopeLbl) ?></span></div>
                                <?php if ($upIsImg): ?>
                                    <a href="<?= $e($upPath) ?>" data-mnc-lightbox="1" title="<?= $e($upOrig) ?>" class="mnc-up-thumb-link">
                                        <img src="<?= $e($upPath) ?>" alt="<?= $e($upOrig) ?>" loading="lazy">
                                    </a>
                                <?php else: ?>
                                    <a href="<?= $e($upPath) ?>" target="_blank" rel="noopener" class="mnc-up-file-ico" title="<?= $e($upOrig) ?>">
                                        <?= Icons::svg('paperclip', 28) ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="mnc-up-card-right">
                                <div class="mnc-up-att-name">
                                    <a href="<?= $e($upPath) ?>" target="_blank" rel="noopener"><?= $e($upOrig) ?></a>
                                </div>
                                <div class="mnc-up-code-row">
                                    <span class="mnc-up-code-lbl">BB-Code:</span>
                                    <input type="text" readonly value="<?= $e($upBb) ?>" onclick="this.select();">
                                    <button type="button" class="mnc-up-copy-btn" data-mnc-copy="<?= $e($upBb) ?>">Kopieren</button>
                                </div>
                                <div class="mnc-up-code-row">
                                    <span class="mnc-up-code-lbl">Direktlink:</span>
                                    <input type="text" readonly value="<?= $e($upDirect) ?>" onclick="this.select();">
                                    <button type="button" class="mnc-up-copy-btn" data-mnc-copy="<?= $e($upDirect) ?>">Kopieren</button>
                                </div>
                                <div class="mnc-up-card-foot">
                                    <span>
                                        Upload: <strong><?= $e(date('d.m.Y (H:i)', max(1, (int)$up['created_at']))) ?></strong>
                                        &middot; Größe: <strong><?= $e(number_format(((int)$up['file_size']) / 1024, 2, ',', '.')) ?> KB</strong>
                                        <?php if ($imgW > 0 && $imgH > 0): ?>
                                            &middot; Format: <strong><?= $imgW ?> &times; <?= $imgH ?> px</strong>
                                        <?php endif; ?>
                                    </span>
                                    <form method="post" action="index.php?route=account&amp;tab=uploads&amp;sub=attachments" style="margin:0;" onsubmit="return confirm('Diesen Dateianhang wirklich dauerhaft löschen?');">
                                        <input type="hidden" name="account_action" value="delete_upload">
                                        <input type="hidden" name="upload_id" value="<?= (int)$up['id'] ?>">
                                        <input type="hidden" name="sub" value="attachments">
                                        <button type="submit" class="mnc-up-del-btn">&#10005; Anhang löschen</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?= $renderUpPager($upPage, $upTotalPages, 'attachments') ?>
            <?php endif; ?>
        </div>
        <script>
        (function(){
            document.querySelectorAll('.mnc-up-copy-btn[data-mnc-copy]').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var val = btn.getAttribute('data-mnc-copy') || '';
                    var done = function(){
                        var old = btn.textContent;
                        btn.textContent = 'Kopiert \u2713';
                        btn.classList.add('is-copied');
                        setTimeout(function(){ btn.textContent = old; btn.classList.remove('is-copied'); }, 1400);
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(val).then(done).catch(function(){
                            var inp = btn.previousElementSibling;
                            if (inp && inp.select) { inp.select(); try { document.execCommand('copy'); } catch(e){} done(); }
                        });
                    } else {
                        var inp = btn.previousElementSibling;
                        if (inp && inp.select) { inp.select(); try { document.execCommand('copy'); } catch(e){} done(); }
                    }
                });
            });
        })();
        </script>

    <?php else: ?>
        <form method="post" action="index.php?route=account&amp;tab=security">
            <input type="hidden" name="account_action" value="change_password">
            <div class="mnc-uc-subhead"><?= Icons::svg('lock', 14) ?> Passwort ändern</div>
            <div class="mnc-uc-rows">
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label"><?= $e($t('auth.current_password')) ?></div>
                    <div class="mnc-uc-val"><input type="password" name="current_password" required autocomplete="current-password"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label"><?= $e($t('auth.new_password')) ?><small>mind. <?= (int)$config->getInt('register_min_password_len', 8) ?> Zeichen</small></div>
                    <div class="mnc-uc-val"><input type="password" name="new_password" required minlength="<?= (int)$config->getInt('register_min_password_len', 8) ?>" autocomplete="new-password"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label"><?= $e($t('auth.password_confirm')) ?></div>
                    <div class="mnc-uc-val"><input type="password" name="new_password_confirm" required minlength="<?= (int)$config->getInt('register_min_password_len', 8) ?>" autocomplete="new-password"></div>
                </div>
            </div>
            <div class="mnc-uc-foot"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Passwort aktualisieren</button></div>
        </form>

        <form method="post" action="index.php?route=account&amp;tab=security">
            <input type="hidden" name="account_action" value="change_email">
            <div class="mnc-uc-subhead"><?= Icons::svg('mail', 14) ?> E-Mail-Adresse ändern (aktuell: <?= $e($user['email']) ?>)</div>
            <?php if ((string)$user['pending_email'] !== ''): ?>
                <div class="mnc-alert mnc-alert-warning" style="margin:0.6rem 0.9rem;">Offene Bestätigung für: <strong><?= $e($user['pending_email']) ?></strong></div>
            <?php endif; ?>
            <div class="mnc-uc-rows">
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Neue E-Mail-Adresse</div>
                    <div class="mnc-uc-val"><input type="email" name="new_email" required autocomplete="email"></div>
                </div>
                <div class="mnc-uc-row">
                    <div class="mnc-uc-label">Aktuelles Passwort</div>
                    <div class="mnc-uc-val"><input type="password" name="email_password" required autocomplete="current-password"></div>
                </div>
            </div>
            <div class="mnc-uc-foot"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Bestätigungslink senden</button></div>
        </form>

        <div class="mnc-uc-subhead" style="color:#b91c1c;"><?= Icons::svg('alert-triangle', 14) ?> Konto dauerhaft löschen</div>
        <div style="padding:0.75rem 0.9rem;">
            <?php if ($isMainAdmin): ?>
                <p class="mnc-muted" style="margin:0;">Das Hauptadministrator-Konto ist geschützt und kann nicht selbst gelöscht werden.</p>
            <?php else: ?>
                <form method="post" action="index.php?route=account&amp;tab=security" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                    <input type="hidden" name="account_action" value="delete_account">
                    <input type="password" name="delete_password" placeholder="Aktuelles Passwort zur Bestätigung" required autocomplete="current-password" style="width:260px;padding:0.36rem 0.55rem;border:1px solid var(--mnc-border);border-radius:5px;">
                    <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm"><?= Icons::svg('trash', 13) ?> Konto endgültig löschen</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
