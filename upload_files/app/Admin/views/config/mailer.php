<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var bool $hasSmtpPass */
/** @var list<array<string, mixed>>|null $helpdeskCandidates */
/** @var callable $e */
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
$candidates = is_array($helpdeskCandidates ?? null) ? $helpdeskCandidates : [];
$curTransport = $config->getString('mail_transport', 'php');
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('mail', 14) ?> E-Mail-Versand</span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-all" style="<?= $headBtnStyle ?>">Alle Einstellungen</a>
    </h2>
    <form method="post" action="index.php?route=config-mailer" style="margin:0;">
        <input type="hidden" name="mail_action" value="save">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel des Kontaktformulars</strong><span>Tragen Sie hier einen Titel für das Kontaktformular ein. Bleibt das Feld leer, wird der Standardtitel verwendet.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="contact_page_title" maxlength="120" value="<?= $e($config->getString('contact_page_title', 'Kontakt')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Text des Kontaktformulars</strong><span>Einleitungstext über dem Kontaktformular (BBCode möglich). Bleibt leer für den Standardtext.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="contact_page_text" rows="3" maxlength="4000"><?= $e($config->getString('contact_page_text')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Helpdesk Benutzer</strong>
                    <span>Tragen Sie die Benutzer-IDs ein, die als Helpdesk-Ansprechpartner im Kontaktformular angezeigt werden. Nach der ID den Bereich in <code>{}</code> angeben – je Zeile ein Eintrag.<br><strong>Beispiel:</strong> <code>1 {Mitgliederverwaltung}</code></span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea id="mncHelpdeskBox" name="contact_helpdesk_users" rows="3" maxlength="4000" style="font-family:ui-monospace,Consolas,monospace;" placeholder="1 {Mitgliederverwaltung}"><?= $e($config->getString('contact_helpdesk_users')) ?></textarea>
                    <div style="display:flex;gap:0.4rem;align-items:center;flex-wrap:wrap;margin-top:0.4rem;">
                        <?php if ($candidates !== []): ?>
                            <select id="mncHelpdeskPick" style="max-width:220px;">
                                <option value="">Benutzer schnell hinzufügen…</option>
                                <?php foreach ($candidates as $cand): ?>
                                    <option value="<?= (int)$cand['id'] ?>">ID <?= (int)$cand['id'] ?> – <?= $e((string)$cand['username']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" id="mncHelpdeskDept" placeholder="Bereich (z. B. Support)" style="max-width:185px;">
                            <button type="button" class="mnc-btn mnc-btn-sm" onclick="var p=document.getElementById('mncHelpdeskPick'),d=document.getElementById('mncHelpdeskDept'),b=document.getElementById('mncHelpdeskBox');if(p&&p.value&&b){var lbl=d?d.value.trim():'';b.value=(b.value.trim()?b.value.trim()+'\n':'')+p.value+(lbl?' {'+lbl+'}':'');if(d)d.value='';}">+ Übernehmen</button>
                        <?php endif; ?>
                        <a class="mnc-btn mnc-btn-sm" href="index.php?route=users" target="_blank" rel="noopener"><?= Icons::svg('search', 12) ?> Benutzer suchen</a>
                    </div>
                </div>
            </div>

            <div class="mnc-edit-subhead">E-Mail-Fußzeilen</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Fußzeile für Text-E-Mails</strong><span>Wird an alle ausgehenden Text-E-Mails angehängt. Die Verwendung von HTML ist nicht möglich.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="mail_footer_text" rows="3" maxlength="2000" placeholder="Mit freundlichen Grüßen, dein Team"><?= $e($config->getString('mail_footer_text')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Fußzeile für HTML-E-Mails</strong><span>Wird an alle ausgehenden E-Mails angehängt, die im HTML-Modus verschickt werden (HTML möglich).</span></div>
                <div class="mnc-edit-ctrl"><textarea name="mail_footer_html" rows="3" maxlength="4000"><?= $e($config->getString('mail_footer_html')) ?></textarea></div>
            </div>

            <div class="mnc-edit-subhead">E-Mail-Versand &amp; SMTP-Einstellungen (UTF-8)</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Versandmethode</strong><span>Wählen Sie zwischen dem lokalen PHP-<code>mail()</code> oder einem externen SMTP-Server mit TLS/SSL &amp; Authentifizierung (empfohlen für SPF / DKIM).</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:1.1rem;align-items:center;flex-wrap:wrap;">
                    <label style="display:inline-flex;align-items:center;gap:0.35rem;cursor:pointer;"><input type="radio" name="mail_transport" value="php" <?= $curTransport !== 'smtp' ? 'checked' : '' ?>> PHP mail() (Server-Standard)</label>
                    <label style="display:inline-flex;align-items:center;gap:0.35rem;cursor:pointer;"><input type="radio" name="mail_transport" value="smtp" <?= $curTransport === 'smtp' ? 'checked' : '' ?>> SMTP-Server verwenden</label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>SMTP-Server (Host)</strong><span>Hostname Ihres Ausgangsmailservers (z. B. <code>smtp.ihredomain.de</code>).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="smtp_host" value="<?= $e($config->getString('smtp_host')) ?>" placeholder="smtp.ihredomain.de"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>SMTP-Port</strong><span>Standardports: <strong>587</strong> für STARTTLS, <strong>465</strong> für SSL/TLS, <strong>25</strong> unverschlüsselt.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="smtp_port" value="<?= $e($config->getInt('smtp_port', 587)) ?>" min="1" max="65535" style="max-width:95px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Verschlüsselung</strong><span>Empfohlen ist STARTTLS (Port 587) oder SSL/TLS (Port 465).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="smtp_encryption">
                        <option value="tls" <?= $config->getString('smtp_encryption', 'tls') === 'tls' ? 'selected' : '' ?>>STARTTLS (Empfohlen, Port 587)</option>
                        <option value="ssl" <?= $config->getString('smtp_encryption') === 'ssl' ? 'selected' : '' ?>>SSL / SMTPS (Port 465)</option>
                        <option value="none" <?= $config->getString('smtp_encryption') === 'none' ? 'selected' : '' ?>>Keine (nur lokal)</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>SMTP-Benutzername</strong><span>Anmeldename bzw. E-Mail-Adresse am Postausgangsserver.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="smtp_user" value="<?= $e($config->getString('smtp_user')) ?>" autocomplete="off"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>SMTP-Passwort</strong><span><?= $hasSmtpPass ? 'Bereits hinterlegt – leer lassen zum Beibehalten.' : 'Passwort für die SMTP-Anmeldung.' ?></span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="password" name="smtp_pass" value="" autocomplete="new-password">
                    <?php if ($hasSmtpPass): ?>
                        <label class="mnc-checkbox" style="margin-top:0.35rem;"><input type="checkbox" name="clear_smtp_pass" value="1"> <span>Gespeichertes SMTP-Passwort entfernen</span></label>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <button type="reset" class="mnc-btn">Zurücksetzen</button>
        </div>
    </form>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('mail', 14) ?> Test-E-Mail versenden</h2>
    <form method="post" action="index.php?route=config-mailer" style="margin:0;">
        <input type="hidden" name="mail_action" value="test_mail">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Empfänger-E-Mail-Adresse</strong><span>Sendet eine UTF-8-Testmail mit den aktuell gespeicherten Einstellungen.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
                    <input type="email" name="test_recipient" value="<?= $e($config->getString('site_email')) ?>" required style="max-width:300px;">
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm"><?= Icons::svg('mail', 13) ?> Testmail jetzt senden</button>
                </div>
            </div>
        </div>
    </form>
</section>
