<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $tab */
/** @var array<string, array<string, mixed>> $roles */
/** @var array<string, int> $roleCounts */
/** @var array<int, array<string, mixed>> $groups */
/** @var int $optInCount */
/** @var int $optOutCount */
/** @var int $activeCount */
/** @var list<array<string, mixed>> $optInUsers */
/** @var array{channel: string, total: int, sent: int, failed: int}|null $report */
/** @var string $mailTransport */
/** @var string $smtpHost */
/** @var string $siteEmail */
/** @var string $adminEmail */
/** @var string $draftFormat */
/** @var string $draftReply */
/** @var string $draftSubject */
/** @var string $draftMessage */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$tab = $tab ?? 'email';
$optInUsers = $optInUsers ?? [];
$roleCounts = $roleCounts ?? [];
$optOutCount = $optOutCount ?? max(0, (int)$activeCount - (int)$optInCount);
$isPm = $tab === 'pm';
?>

<!-- 1:1 Kopfkarte: ACP Infomailer 2.0 + weiße Tab-Leiste -->
<section class="mnc-card" style="padding:0;overflow:hidden;margin-bottom:0.85rem;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('mail', 14) ?> ACP Infomailer 2.0</h2>
    <div class="mnc-im-tabbar">
        <a href="index.php?route=infomailer&amp;tab=email" class="mnc-im-tab<?= $tab === 'email' ? ' is-active' : '' ?>">
            <?= Icons::svg('mail', 14) ?> E-Mail versenden
        </a>
        <span class="mnc-im-tabsep">|</span>
        <a href="index.php?route=infomailer&amp;tab=pm" class="mnc-im-tab<?= $tab === 'pm' ? ' is-active' : '' ?>">
            <?= Icons::svg('message-square', 14) ?> Private Nachricht (PN) versenden
        </a>
        <span class="mnc-im-tabsep">|</span>
        <a href="index.php?route=infomailer&amp;tab=optin" class="mnc-im-tab<?= $tab === 'optin' ? ' is-active' : '' ?>">
            <?= Icons::svg('users', 14) ?> Benutzer-Opt-In verwalten (<?= (int)$optInCount ?> / <?= (int)$activeCount ?>)
        </a>
    </div>
</section>

<?php if ($report !== null): ?>
    <div class="mnc-alert <?= $report['failed'] === 0 ? 'mnc-alert-success' : 'mnc-alert-warning' ?>" style="margin-bottom:0.85rem;">
        <strong>Versandbericht (<?= ($report['channel'] ?? 'email') === 'pm' ? 'Private Nachrichten' : 'E-Mails' ?>):</strong>
        <?= (int)$report['sent'] ?> von <?= (int)$report['total'] ?> Nachrichten erfolgreich gesendet (<?= (int)$report['failed'] ?> fehlgeschlagen).
    </div>
<?php endif; ?>

<?php if ($tab === 'optin'): ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('users', 14) ?> Benutzer-Opt-In verwalten (<?= (int)$optInCount ?> / <?= (int)$activeCount ?>)</h2>
    <div class="mnc-table-wrap">
        <table class="mnc-table" style="margin:0;border:0;">
            <thead>
                <tr>
                    <th style="width:65px;">ID</th>
                    <th>Benutzer</th>
                    <th>E-Mail</th>
                    <th style="width:130px;">Mitgliederinfo</th>
                    <th style="width:120px;">Aktion</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($optInUsers as $ou): ?>
                <?php $disp = trim((string)($ou['nickname'] ?? '')) !== '' ? (string)$ou['nickname'] : (string)$ou['username']; ?>
                <tr>
                    <td><code>#<?= (int)$ou['id'] ?></code></td>
                    <td><?= $statusColors->renderUsername($disp, (string)$ou['role_slug'], 'body', 'index.php?route=user-edit&id=' . (int)$ou['id'], !empty($ou['is_main_admin'])) ?></td>
                    <td><?= $e((string)$ou['email']) ?></td>
                    <td><span class="mnc-pill <?= !empty($ou['newsletter_optin']) ? 'mnc-pill-ok' : 'mnc-pill-warn' ?>"><?= !empty($ou['newsletter_optin']) ? 'Aktiviert' : 'Deaktiviert' ?></span></td>
                    <td>
                        <form method="post" action="index.php?route=infomailer&amp;tab=optin" class="mnc-nav-inline-form">
                            <input type="hidden" name="im_action" value="toggle_optin">
                            <input type="hidden" name="tab" value="optin">
                            <input type="hidden" name="user_id" value="<?= (int)$ou['id'] ?>">
                            <button type="submit" class="mnc-btn mnc-btn-sm">Umschalten</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php else: ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">
        <?= Icons::svg($isPm ? 'message-square' : 'mail', 14) ?>
        <?= $isPm ? 'Private Nachricht (PN) versenden' : 'E-Mail-Rundschreiben versenden' ?>
    </h2>
    <form method="post" action="index.php?route=infomailer&amp;tab=<?= $e($tab) ?>" style="margin:0;">
        <input type="hidden" name="tab" value="<?= $e($tab) ?>">
        <input type="hidden" name="channel" value="<?= $isPm ? 'pm' : 'email' ?>">

        <div class="mnc-edit-table">
            <?php if (!$isPm): ?>
            <!-- Zeile 1: E-Mail-Format & Absender -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>E-Mail-Format &amp; Absender:</strong></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-im-line">
                        <strong>Format:</strong>
                        <label><input type="radio" name="mail_format" value="text"<?= ($draftFormat ?? 'text') !== 'html' ? ' checked' : '' ?>> Klartext (Text)</label>
                        <label><input type="radio" name="mail_format" value="html"<?= ($draftFormat ?? 'text') === 'html' ? ' checked' : '' ?>> HTML</label>
                    </div>
                    <div class="mnc-im-line">
                        <strong>Antwortadresse:</strong>
                        <label><input type="radio" name="reply_mode" value="site"<?= ($draftReply ?? 'site') !== 'admin' ? ' checked' : '' ?>> Seiten-E-Mail (<?= $e($siteEmail ?? '') ?>)</label>
                        <label><input type="radio" name="reply_mode" value="admin"<?= ($draftReply ?? 'site') === 'admin' ? ' checked' : '' ?>> Eigene Admin-E-Mail als Reply-To (SPF-sicher<?= !empty($adminEmail) ? ': ' . $e($adminEmail) : '' ?>)</label>
                    </div>
                    <div class="mnc-im-line" style="font-size:11.5px;color:<?= ($mailTransport ?? 'php') === 'smtp' ? '#166534' : '#78350f' ?>;">
                        <?php if (($mailTransport ?? 'php') === 'smtp'): ?>
                            <?= Icons::svg('check-circle', 14) ?> Aktiver Versandweg: <strong>SMTP (<?= $e($smtpHost ?? '') ?>)</strong> (<a href="index.php?route=config-mailer">SMTP-Einstellungen</a>)
                        <?php else: ?>
                            <?= Icons::svg('alert-triangle', 14) ?> Aktiver Versandweg: <strong>PHP mail()</strong> (<a href="index.php?route=config-mailer">SMTP im ACP konfigurieren</a>)
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Zeile 2: Empfänger-Zielgruppe -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Empfänger-Zielgruppe:</strong>
                    <span>Aktiviert: <?= (int)$optInCount ?> &ndash; Gesperrt: <?= (int)$optOutCount ?> &ndash; Gesamt: <?= (int)$activeCount ?></span>
                </div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-im-radio-row">
                        <input type="radio" name="audience" value="newsletter" checked>
                        <strong>Alle Benutzer mit aktivierter Mitgliederinformation (<?= (int)$optInCount ?>)</strong>
                    </label>
                    <label class="mnc-im-radio-row">
                        <input type="radio" name="audience" value="all">
                        Alle aktiven Benutzer (inkl. gesperrter Mitgliederinformation: <?= (int)$activeCount ?>)
                    </label>
                    <label class="mnc-im-radio-row">
                        <input type="radio" name="audience" value="role">
                        Nach Benutzerstatus:
                    </label>
                    <div class="mnc-im-indent">
                        <?php foreach ($roles as $r): ?>
                            <?php if ($r['slug'] === 'guest' || $r['slug'] === 'banned') { continue; } ?>
                            <?php $rc = (int)($roleCounts[(string)$r['slug']] ?? 0); ?>
                            <label><input type="checkbox" name="role_slugs[]" value="<?= $e((string)$r['slug']) ?>"> <?= $e((string)$r['label']) ?> (<?= $rc ?>)</label>
                        <?php endforeach; ?>
                    </div>

                    <label class="mnc-im-radio-row">
                        <input type="radio" name="audience" value="group">
                        Nach Benutzergruppe(n):
                    </label>
                    <div class="mnc-im-indent">
                        <select name="group_ids[]" multiple size="<?= max(3, min(6, count($groups))) ?>" class="mnc-im-group-box">
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= (int)$g['id'] ?>"><?= $e((string)$g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <label class="mnc-im-radio-row">
                        <input type="radio" name="audience" value="inactive_days">
                        Inaktive Benutzer, die länger als
                        <input type="number" name="inactive_days" value="90" min="1" max="3650" style="width:68px;padding:0.16rem 0.35rem;">
                        Tage nicht online waren
                    </label>

                    <label class="mnc-im-radio-row">
                        <input type="radio" name="audience" value="ids">
                        Einzelne Benutzer (Name, Nick oder ID, kommagetrennt):
                    </label>
                    <div class="mnc-im-indent">
                        <input type="text" name="manual_ids" placeholder="z. B. Admin, Gamer, 12" style="width:290px;max-width:100%;padding:0.25rem 0.45rem;">
                    </div>

                    <?php if (!$isPm): ?>
                    <label class="mnc-im-radio-row" style="margin-top:0.35rem;color:var(--mnc-acp-muted, #364d3e);">
                        <input type="checkbox" name="include_optout" value="1">
                        Auch Benutzer mit deaktivierter Mitgliederinformation berücksichtigen (gilt für Status, Gruppen, Inaktive &amp; Einzelauswahl)
                    </label>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Zeile 3: Betreff -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Betreff:</strong></div>
                <div class="mnc-edit-ctrl">
                    <input type="text" name="subject" value="<?= $e($draftSubject ?? '') ?>" maxlength="180" style="width:100%;" placeholder="Betreff der Nachricht">
                </div>
            </div>

            <!-- Zeile 4: Nachricht & 8 Platzhalter -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Nachricht:</strong>
                    <div class="mnc-im-placeholders">
                        <strong>Platzhalter (Betreff &amp; Text):</strong>
                        <code>{USERNAME}</code> &ndash; Spitzname<br>
                        <code>{USERID}</code> &ndash; Benutzer-ID<br>
                        <code>{USERSTATUS}</code> &ndash; Benutzerstatus<br>
                        <code>{LASTLOGIN}</code> &ndash; Letzter Login<br>
                        <code>{DATE}</code> &ndash; Aktuelles Datum<br>
                        <code>{SITENAME}</code> &ndash; Seitenname<br>
                        <code>{SITEURL}</code> &ndash; Seiten-URL<br>
                        <code>{SITEMAIL}</code> &ndash; Seiten-E-Mail
                    </div>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea name="message" rows="10" style="width:100%;"><?= $e($draftMessage ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="mnc-im-footbar">
            <button type="submit" name="im_action" value="test_self" class="mnc-im-foot-btn">Test-Nachricht an mich senden</button>
            <button type="submit" name="im_action" value="save_draft" class="mnc-im-foot-btn">Entwurf speichern</button>
            <button type="submit" name="im_action" value="send" class="mnc-im-foot-btn" onclick="return confirm('Nachricht jetzt wirklich an die ausgewählte Zielgruppe versenden?');">Jetzt an Zielgruppe versenden</button>
        </div>
    </form>
</section>
<?php endif; ?>
