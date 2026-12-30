<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var array<string, string> $socialLinks */
/** @var callable $e */
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('book', 14) ?> Rechtliches (DDG / DSGVO)</span>
        <span style="display:flex;gap:0.25rem;">
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-section&amp;s=social" style="<?= $headBtnStyle ?>"><?= Icons::svg('globe', 12) ?> Soziale Netzwerke</a>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-all" style="<?= $headBtnStyle ?>">Alle Einstellungen</a>
        </span>
    </h2>
    <form method="post" action="index.php?route=config-legal" style="margin:0;">
        <div class="mnc-edit-table">
            <div class="mnc-edit-subhead">Rechtstexte (DDG / DSGVO)</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Impressum (&sect; 5 DDG)</strong><span>Anbieterkennzeichnung der Website.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="legal_imprint" rows="6"><?= $e($config->getString('legal_imprint')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Datenschutzerklärung</strong><span>Hinweise nach DSGVO / TDDDG 2026.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="legal_privacy" rows="8"><?= $e($config->getString('legal_privacy')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Community- &amp; Nutzungsregeln</strong><span>Verhaltensregeln bei Registrierung und Nutzung.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="legal_rules" rows="5"><?= $e($config->getString('legal_rules')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Haftungsausschluss / Disclaimer</strong><span>Optionaler Hinweis zur Haftung für Inhalte und externe Links.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="legal_liability" rows="4"><?= $e($config->getString('legal_liability')) ?></textarea></div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <button type="reset" class="mnc-btn">Zurücksetzen</button>
        </div>
    </form>
</section>
