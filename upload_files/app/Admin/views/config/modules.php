<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var list<array<string, mixed>>|null $helpdeskCandidates */
/** @var callable $e */
$sw = static fn(string $name, bool $checked): string =>
    '<label class="mnc-switch"><input type="checkbox" name="' . $e($name) . '" value="1"' . ($checked ? ' checked' : '') . '><span class="mnc-switch-slider"></span></label>';
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
$candidates = is_array($helpdeskCandidates ?? null) ? $helpdeskCandidates : [];
$userNameById = [];
foreach ($candidates as $cand) {
    $userNameById[(int)$cand['id']] = (string)$cand['username'];
}
$resolvePicked = static function (string $raw) use ($userNameById): string {
    $labels = [];
    foreach (preg_split('/[\r\n,;]+/', trim($raw)) ?: [] as $ln) {
        $id = (int)trim($ln);
        if ($id > 0) {
            $labels[] = isset($userNameById[$id]) ? ($userNameById[$id] . ' (#' . $id . ')') : ('#' . $id);
        }
    }
    return $labels !== [] ? implode(', ', $labels) : '–';
};

$eventBlocks = [
    ['key' => 'reg', 'title' => 'bei Registrierungen', 'desc' => 'neuen Registrierungen'],
    ['key' => 'comment', 'title' => 'bei neuen Kommentaren', 'desc' => 'neuen Kommentaren'],
    ['key' => 'guestbook', 'title' => 'bei Gästebuch-Einträgen', 'desc' => 'neuen Gästebuch-Einträgen'],
    ['key' => 'forum', 'title' => 'bei neuen Forenthemen- und Beiträgen', 'desc' => 'neuen Forenthemen oder Antworten'],
    ['key' => 'submit', 'title' => 'bei neuen Einreichungen & Defekt-Meldungen', 'desc' => 'neuen Inhalts-/Link-Einreichungen und Defekt-Meldungen'],
];
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('bell', 14) ?> Benachrichtigungen</span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-all" style="<?= $headBtnStyle ?>">Alle Einstellungen</a>
    </h2>

    <form method="post" action="index.php?route=config-modules" style="margin:0;">
        <div class="mnc-edit-table">
            <?php foreach ($eventBlocks as $ev):
                $ek = $ev['key'];
                $mailVal = $config->getString('notify_' . $ek . '_emails');
                $pmVal = $config->getString('notify_' . $ek . '_pms');
                $pmBoxId = 'mncNotifyPm_' . $ek;
                $pickId = 'mncNotifyPick_' . $ek;
            ?>
            <div class="mnc-edit-subhead"><?= $e($ev['title']) ?></div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>per E-Mail</strong>
                    <span>Tragen Sie hier die E-Mail-Adressen ein, an die eine Information bei <?= $e($ev['desc']) ?> gesendet werden soll. Mehrere Angaben möglich, je Zeile nur eine Angabe.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea name="notify_<?= $e($ek) ?>_emails" rows="3" maxlength="4000" style="font-family:ui-monospace,Consolas,monospace;" placeholder="info@example.org"><?= $e($mailVal) ?></textarea>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>per PN*</strong>
                    <span>Tragen Sie hier die ID der Benutzer ein, die eine Kurznachricht bei <?= $e($ev['desc']) ?> erhalten sollen. Mehrere Angaben möglich, je Zeile nur eine Angabe.</span>
                    <span style="display:block;margin-top:0.3rem;font-weight:700;color:var(--mnc-acp-th-text, #145321);">Gewählte Benutzer: <?= $e($resolvePicked($pmVal)) ?></span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea id="<?= $e($pmBoxId) ?>" name="notify_<?= $e($ek) ?>_pms" rows="2" maxlength="2000" style="font-family:ui-monospace,Consolas,monospace;" placeholder="1"><?= $e($pmVal) ?></textarea>
                    <div style="display:flex;gap:0.4rem;align-items:center;flex-wrap:wrap;margin-top:0.35rem;">
                        <?php if ($candidates !== []): ?>
                            <select id="<?= $e($pickId) ?>" style="max-width:210px;">
                                <option value="">Benutzer hinzufügen…</option>
                                <?php foreach ($candidates as $cand): ?>
                                    <option value="<?= (int)$cand['id'] ?>">ID <?= (int)$cand['id'] ?> – <?= $e((string)$cand['username']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="mnc-btn mnc-btn-sm" onclick="var p=document.getElementById('<?= $e($pickId) ?>'),b=document.getElementById('<?= $e($pmBoxId) ?>');if(p&&p.value&&b){b.value=(b.value.trim()?b.value.trim()+'\n':'')+p.value;}">+ ID übernehmen</button>
                        <?php endif; ?>
                        <a class="mnc-btn mnc-btn-sm" href="index.php?route=users" target="_blank" rel="noopener"><?= Icons::svg('search', 12) ?> Benutzer suchen</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <details class="mnc-sec-extra">
            <summary>&#9656; Automatische Benutzer- &amp; Team-PN-Schalter (Freundschaften, Profil-GB, Themen-Abos, Team-Standards)</summary>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Neue Inhalts- oder Link-Einreichung (Team-PN)</strong><span>Informiert das Team per PN, sobald ein Mitglied einen Beitrag zur Freigabe einreicht.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('notify_new_submission', $config->getBool('notify_new_submission', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Defekter Link / Download gemeldet (Team-PN)</strong><span>Sendet eine Team-Benachrichtigung bei neuen Defekt-Meldungen.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('notify_broken_report', $config->getBool('notify_broken_report', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Neuer Profil-Gästebuch-Eintrag</strong><span>Benachrichtigt Profil-Inhaber per PN über neue Gästebuch-Einträge.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('notify_profile_gb_pm', $config->getBool('notify_profile_gb_pm', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Freundschaftsanfragen</strong><span>Sendet automatisch eine PN bei neuen Anfragen oder Annahmen.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('notify_friend_pm', $config->getBool('notify_friend_pm', true)) ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Antworten auf abonnierte Themen</strong><span>Informiert Abonnenten per PN, wenn im Thema ein neuer Beitrag erscheint.</span></div>
                    <div class="mnc-edit-ctrl"><?= $sw('notify_forum_reply_pm', $config->getBool('notify_forum_reply_pm', true)) ?></div>
                </div>
            </div>
        </details>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <button type="reset" class="mnc-btn">Zurücksetzen</button>
        </div>
    </form>
</section>
