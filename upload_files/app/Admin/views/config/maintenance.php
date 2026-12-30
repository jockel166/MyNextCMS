<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var array<string, string> $serviceModules */
/** @var array<string, array{slug: string, name: string, routes: list<string>}>|null $activeAddonModules */
/** @var list<string> $activeServiceRoutes */
/** @var callable $e */
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
$isMaintOn = $config->getBool('site_maintenance', false);
$isSvcOn = $config->getBool('service_mode_enabled', $activeServiceRoutes !== []);
$addonModules = is_array($activeAddonModules ?? null) ? $activeAddonModules : [];
$activeSvcCount = ($isSvcOn && $activeServiceRoutes !== []) ? count($activeServiceRoutes) : 0;
$commKeys = ['forum', 'guestbook', 'polls'];
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('alert-triangle', 14) ?> Wartungs- &amp; Servicemodus</span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-all" style="<?= $headBtnStyle ?>">Alle Einstellungen</a>
    </h2>

    <?php if ($isMaintOn): ?>
        <div style="padding:0.55rem 0.85rem;background:#fef2f2;color:#991b1b;border-bottom:1px solid #fecaca;font-weight:700;font-size:12.5px;display:flex;align-items:center;gap:0.45rem;">
            <?= Icons::svg('alert-triangle', 14) ?> Achtung: Der globale Wartungsmodus ist derzeit AKTIV (HTTP 503 für Besucher).
        </div>
    <?php elseif ($activeSvcCount > 0): ?>
        <div style="padding:0.55rem 0.85rem;background:#fffbeb;color:#92400e;border-bottom:1px solid #fde68a;font-weight:700;font-size:12.5px;display:flex;align-items:center;gap:0.45rem;">
            <?= Icons::svg('alert-triangle', 14) ?> Service-Modus aktiv: <?= $activeSvcCount ?> Frontend-Modul<?= $activeSvcCount === 1 ? '' : 'e' ?> derzeit für Besucher gesperrt.
        </div>
    <?php else: ?>
        <div style="padding:0.55rem 0.85rem;background:var(--mnc-acp-surface-soft, #f0fdf4);color:var(--mnc-acp-th-text, #15803d);border-bottom:1px solid var(--mnc-acp-border, #bbf7d0);font-weight:700;font-size:12.5px;display:flex;align-items:center;gap:0.45rem;">
            <?= Icons::svg('check', 14) ?> Website ist regulär online – es befindet sich derzeit kein einzelnes Modul im Service-Modus.
        </div>
    <?php endif; ?>

    <form method="post" action="index.php?route=config-maintenance" style="margin:0;">
        <div class="mnc-edit-table">
            <div class="mnc-edit-subhead">1. Globaler Wartungsmodus (gesamte Website)</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Wartungsmodus aktivieren</strong><span>Im Wartungsmodus ist es nur Administratoren möglich, die Webseite zu betreten (HTTP 503 für alle anderen Besucher).</span></div>
                <div class="mnc-edit-ctrl" style="display:inline-flex;gap:1.1rem;align-items:center;">
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="site_maintenance" value="1" <?= $isMaintOn ? 'checked' : '' ?>> Eingeschaltet</label>
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="site_maintenance" value="0" <?= !$isMaintOn ? 'checked' : '' ?>> Abgeschaltet</label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Wartungsmeldung</strong><span>Nachricht (mit BBCode), die Besuchern angezeigt wird, wenn der Wartungsmodus eingeschaltet ist.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="site_maintenance_msg" rows="4" maxlength="4000"><?= $e($config->getString('site_maintenance_msg', 'An unserer Website werden gerade Wartungsarbeiten durchgeführt. Bitte schauen Sie in Kürze wieder vorbei.')) ?></textarea></div>
            </div>

            <div class="mnc-edit-subhead">2. Gezielter Service-Modus (einzelne Frontend-Module &amp; aktive AddOns)</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Service Modus</strong><span>Aktiviert den gezielten Wartungsmodus für die unten ausgewählten Frontend-Module (Administratoren behalten vollen Zugriff).</span></div>
                <div class="mnc-edit-ctrl" style="display:inline-flex;gap:1.1rem;align-items:center;">
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="service_mode_enabled" value="1" <?= $isSvcOn ? 'checked' : '' ?>> Aktiviert</label>
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="service_mode_enabled" value="0" <?= !$isSvcOn ? 'checked' : '' ?>> Deaktiviert</label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Betroffene Frontend-Module</strong>
                    <span>Wählen Sie ein oder mehrere Module aus. Aktivierte AddOns mit eigenen Frontend-Seiten erscheinen automatisch im unteren Bereich. Login &amp; Logout bleiben zum Schutz vor Aussperrung stets erreichbar.</span>
                </div>
                <div class="mnc-edit-ctrl" id="mncSvcModsWrap">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.03em;color:#164955;margin-bottom:0.35rem;">Grundpaket-Module</div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:0.35rem 0.6rem;">
                        <?php foreach ($serviceModules as $routeKey => $label):
                            $grp = in_array($routeKey, $commKeys, true) ? 'comm' : 'core';
                        ?>
                            <label class="mnc-checkbox" style="padding:0.25rem 0.45rem;border:1px solid var(--mnc-acp-border, #dce5de);border-radius:3px;background:#fff;margin:0;">
                                <input type="checkbox" class="mnc-svc-cb" data-grp="<?= $e($grp) ?>" name="service_mode_routes[]" value="<?= $e($routeKey) ?>" <?= in_array($routeKey, $activeServiceRoutes, true) ? 'checked' : '' ?>>
                                <span><?= $e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($addonModules !== []): ?>
                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.03em;color:var(--mnc-acp-th-text, #15803d);margin:0.75rem 0 0.35rem;display:flex;align-items:center;gap:0.4rem;">
                            <span>Aktive AddOns</span>
                            <span style="font-size:10px;background:var(--mnc-acp-accent-soft, #dcfce7);color:var(--mnc-acp-th-text, #166534);border:1px solid var(--mnc-acp-border, #86efac);border-radius:999px;padding:0.05rem 0.45rem;text-transform:none;letter-spacing:0;">automatisch erkannt</span>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:0.35rem 0.6rem;">
                            <?php foreach ($addonModules as $pSlug => $pMeta):
                                $pVal = 'plugin:' . $pSlug;
                                $isChecked = in_array($pVal, $activeServiceRoutes, true) || in_array($pSlug, $activeServiceRoutes, true);
                            ?>
                                <label class="mnc-checkbox" style="padding:0.25rem 0.45rem;border:1px solid var(--mnc-acp-border, #bbf7d0);border-radius:3px;background:var(--mnc-acp-surface-soft, #f7fef9);margin:0;">
                                    <input type="checkbox" class="mnc-svc-cb" data-grp="addon" name="service_mode_routes[]" value="<?= $e($pVal) ?>" <?= $isChecked ? 'checked' : '' ?>>
                                    <span><?= $e((string)$pMeta['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="mnc-muted" style="font-size:0.78rem;margin-top:0.55rem;">Hinweis: Sobald unter <em>AddOns</em> ein Plugin mit Frontend-Seiten aktiviert wird, erscheint es hier automatisch zur Auswahl.</div>
                    <?php endif; ?>

                    <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-top:0.65rem;">
                        <button type="button" class="mnc-btn mnc-btn-sm" onclick="document.querySelectorAll('#mncSvcModsWrap .mnc-svc-cb').forEach(function(c){c.checked=false;});">Auswahl leeren</button>
                        <button type="button" class="mnc-btn mnc-btn-sm" onclick="document.querySelectorAll('#mncSvcModsWrap .mnc-svc-cb').forEach(function(c){c.checked=(c.dataset.grp==='comm');});">Community &amp; Forum wählen</button>
                        <?php if ($addonModules !== []): ?>
                            <button type="button" class="mnc-btn mnc-btn-sm" onclick="document.querySelectorAll('#mncSvcModsWrap .mnc-svc-cb').forEach(function(c){c.checked=(c.dataset.grp==='addon');});">Alle AddOns wählen</button>
                        <?php endif; ?>
                        <button type="button" class="mnc-btn mnc-btn-sm" onclick="document.querySelectorAll('#mncSvcModsWrap .mnc-svc-cb').forEach(function(c){c.checked=true;});">Alle wählen</button>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Wartungshinweis für Service-Modus (optional)</strong><span>Optionaler Text (mit BBCode), der Besuchern beim Aufruf eines gesperrten Moduls angezeigt wird.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="service_mode_msg" rows="3" maxlength="4000" placeholder="Dieser Bereich befindet sich derzeit im Servicemodus und steht in Kürze wieder zur Verfügung."><?= $e($config->getString('service_mode_msg')) ?></textarea></div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <button type="reset" class="mnc-btn">Zurücksetzen</button>
        </div>
    </form>
</section>
