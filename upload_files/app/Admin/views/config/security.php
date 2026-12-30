<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var callable $e */
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('lock', 14) ?> Zensur- &amp; Bannfunktionen</span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-all" style="<?= $headBtnStyle ?>">Alle Einstellungen</a>
    </h2>

    <form method="post" action="index.php?route=config-security" style="margin:0;">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Benutzer- und Nicknamen</strong>
                    <span>Legt fest, welche Benutzer- und Nicknamen nicht gewählt werden können.<br>
                    Hinweis zur Verwendung:<br>
                    &raquo; <strong>du</strong> sperrt alle Übereinstimmungen<br>
                    &raquo; für die Sperrung einzelner Namen verwenden Sie die Angabe: <strong>{du}</strong><br>
                    Je Zeile nur eine Angabe.</span>
                </div>
                <div class="mnc-edit-ctrl"><textarea name="censor_usernames" rows="5" style="font-family:ui-monospace,Consolas,monospace;"><?= $e($config->getString('censor_usernames')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>E-Mail-Adressen</strong>
                    <span>Tragen Sie hier die E-Mail-Adressen ein, die nicht verwendet werden dürfen.<br>
                    Verwenden Sie <strong>*</strong> als Platzhalter, um eine Domain zu bannen.<br>
                    (Bsp: <code>*@domain.de</code> – sperrt alle domain.de E-Mail-Adressen)<br>
                    Je Zeile nur eine Angabe.</span>
                </div>
                <div class="mnc-edit-ctrl"><textarea name="censor_emails" rows="5" placeholder="*@trashmail.*" style="font-family:ui-monospace,Consolas,monospace;"><?= $e($config->getString('censor_emails')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>IP-Adressen sperren</strong>
                    <span>Tragen Sie hier die IP-Adressen ein, die Sie sperren möchten. Verwenden Sie <strong>*</strong> als Platzhalter, um IP-Bereiche zu sperren (Gesperrte Besucher erhalten HTTP 403).<br>
                    Je Zeile nur eine Angabe.</span>
                </div>
                <div class="mnc-edit-ctrl"><textarea name="banned_ips" rows="6" placeholder="203.0.113.42&#10;198.51.100.*" style="font-family:ui-monospace,Consolas,monospace;"><?= $e($config->getString('banned_ips')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Referer sperren</strong>
                    <span>Tragen Sie hier die Referer-Adressen ein, die Sie sperren möchten.<br>
                    (Beispiel: <code>www.domain.de</code> oder <code>domain.de</code> für die Domain und alle Subdomains)<br>
                    Je Zeile nur eine Angabe.</span>
                </div>
                <div class="mnc-edit-ctrl"><textarea name="banned_referrers" rows="5" placeholder="spam-domain.tld" style="font-family:ui-monospace,Consolas,monospace;"><?= $e($config->getString('banned_referrers')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Textzensur</strong>
                    <span>Tragen Sie hier die Begriffe ein, die automatisch zensiert werden sollen.<br>
                    Hinweis zur Verwendung:<br>
                    &raquo; <strong>und</strong> ersetzt alle Übereinstimmungen, z. B. Hund wird zu H***<br>
                    &raquo; für Einzelwörter verwenden Sie die Angabe: <strong>{und}</strong><br>
                    Je Zeile nur eine Angabe.</span>
                </div>
                <div class="mnc-edit-ctrl"><textarea name="word_filter" rows="5" style="font-family:ui-monospace,Consolas,monospace;"><?= $e($config->getString('word_filter')) ?></textarea></div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <button type="reset" class="mnc-btn">Zurücksetzen</button>
        </div>
    </form>
</section>
