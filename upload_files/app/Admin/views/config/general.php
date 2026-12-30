<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var array<string, string> $presets */
/** @var callable $e */
$activePreset = \MyNextCMS\Models\Style::normalizePreset($config->getString('site_color_preset', 'petrol'));
$curBanner = $config->getString('site_banner_path', '');
$curLogo = $config->getString('site_logo_path', '');
$curBg = $config->getString('site_bg_path', '');
$gdLoaded = extension_loaded('gd');
$curTz = $config->getString('site_timezone', (string)$config->file('timezone', 'Europe/Berlin'));
$tzOptions = [
    'Europe/Berlin' => 'Europe/Berlin (MEZ/MESZ – automatische Sommerzeit)',
    'Europe/Vienna' => 'Europe/Vienna (Österreich – automatische Sommerzeit)',
    'Europe/Zurich' => 'Europe/Zurich (Schweiz – automatische Sommerzeit)',
    'Europe/Luxembourg' => 'Europe/Luxembourg (Luxemburg)',
    'Europe/Amsterdam' => 'Europe/Amsterdam (Niederlande)',
    'Europe/Paris' => 'Europe/Paris (Frankreich)',
    'Europe/Warsaw' => 'Europe/Warsaw (Polen)',
    'Europe/London' => 'Europe/London (UK – GMT/BST)',
    'UTC' => 'UTC (Weltzeit ohne Sommerzeit)',
];
if ($curTz !== '' && !isset($tzOptions[$curTz])) {
    $tzOptions[$curTz] = $curTz;
}
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('settings', 14) ?> Stammdaten &amp; Allgemein</span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-all" style="<?= $headBtnStyle ?>">Alle Einstellungen</a>
    </h2>

    <form method="post" action="index.php?route=config" enctype="multipart/form-data" style="margin:0;">
        <div class="mnc-edit-table">
            <div class="mnc-edit-subhead">Stammdaten</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Seitenname</strong><span>Name der Webseite. Wird verwendet um die Seite zu personalisieren.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="site_name" value="<?= $e($config->getString('site_name', 'MyNextCMS')) ?>" required maxlength="100"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Webseitenslogan</strong><span>Das Motto oder der Werbeslogan der Webseite.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="site_slogan" value="<?= $e($config->getString('site_slogan')) ?>" maxlength="160"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Standard Seitentitel</strong><span>Seitentitel der in der Titelleiste des Browsers angezeigt wird, wenn für die aufgerufene Seite kein individueller Titel vorliegt.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="site_default_title" value="<?= $e($config->getString('site_default_title', $config->getString('site_name', 'MyNextCMS'))) ?>" maxlength="140"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Präfix des Seitentitels</strong><span>Präfix das dem Seitentitel vorangestellt wird.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="site_title_prefix" value="<?= $e($config->getString('site_title_prefix')) ?>" maxlength="80" placeholder="z. B. [Clan] "></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Suffix des Seitentitels</strong><span>Suffix das an den Seitentitel angehängt wird.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="site_title_suffix" value="<?= $e($config->getString('site_title_suffix')) ?>" maxlength="80" placeholder="z. B. – seit 2026"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Webseite-URL</strong><span>Webseite-URL in vollständiger Form (Bsp.: https://mynextcms.de).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="url" name="site_url" value="<?= $e($config->getString('site_url', 'https://localhost')) ?>" required></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Alias der Webseite-URL</strong><span>URL der Webseite zur Verwendung in Texten und E-Mails (Bsp.: mynextcms.de).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="site_url_alias" value="<?= $e($config->getString('site_url_alias', (string)(parse_url($config->getString('site_url', ''), PHP_URL_HOST) ?? ''))) ?>" maxlength="140" placeholder="mynextcms.de"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>E-Mail-Adresse der Webseite</strong><span>E-Mail-Adresse die als Absender bei ausgehenden E-Mails angezeigt wird.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="email" name="site_email" value="<?= $e($config->getString('site_email')) ?>" required></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Webseiten-Informationen (Copyright)</strong><span>Tragen Sie hier Ihr Copyright und ähnliche Angaben ein. Wird im Fußbereich jeder Seite angezeigt.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="site_copyright" value="<?= $e($config->getString('site_copyright')) ?>" maxlength="320" placeholder="© 2026 Deine Community"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Datenbank-Backup-Hinweis</strong><span>Nach wie vielen Tagen ein Hinweis auf der ACP-Übersicht erscheint (0 = keine Hinweismeldung).</span></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-unit-field"><input type="number" name="backup_reminder_days" min="0" max="365" value="<?= (int)$config->getInt('backup_reminder_days', 14) ?>" style="width:95px;"><span class="mnc-unit-badge">Tage</span></div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Zeitzone &amp; Sommerzeit-Automatik</strong><span>Globale Zeitzone für alle Datums- und Uhrzeitangaben. Bei regionalen Zeitzonen (z. B. <code>Europe/Berlin</code>) vollzieht PHP den Wechsel zwischen Sommer- und Winterzeit automatisch.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="site_timezone">
                        <?php foreach ($tzOptions as $tzKey => $tzLabel): ?>
                            <option value="<?= $e($tzKey) ?>" <?= $curTz === $tzKey ? 'selected' : '' ?>><?= $e($tzLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-subhead">Design, Theme &amp; Portal-Grafiken</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Aktives Theme</strong><span>Grundlayout der Website.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="site_theme">
                        <option value="default" <?= $config->getString('site_theme', 'default') === 'default' ? 'selected' : '' ?>>Grundpaket (3-Spalten · 11 Farbdesigns)</option>
                        <?php if (isset($app) && $app->hasTheme('mynextgaming')): ?>
                            <option value="mynextgaming" <?= $config->getString('site_theme') === 'mynextgaming' ? 'selected' : '' ?>>MyNextGaming Theme-Paket</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Farbdesign</strong><span>Standard-Farbpalette für Besucher ohne eigene Design-Auswahl.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="site_color_preset">
                        <?php foreach ($presets as $pKey => $pLabel): ?>
                            <option value="<?= $e($pKey) ?>" <?= $activePreset === $pKey ? 'selected' : '' ?>><?= $e($pLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>MyNextGamingV3 Modus</strong><span>Farbmodus für das optionale Theme-Paket.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="mng_theme_mode">
                        <option value="light" <?= $config->getString('mng_theme_mode', 'light') === 'light' ? 'selected' : '' ?>>mynextgamingV3 Hell</option>
                        <option value="dark" <?= $config->getString('mng_theme_mode', 'light') === 'dark' ? 'selected' : '' ?>>mynextgamingV3 (Dunkel)</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Laufband-Ticker-Text</strong><span>Optionaler Text im Ticker (leer = automatische News-Schlagzeilen).</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="site_ticker_text" value="<?= $e($config->getString('site_ticker_text', '')) ?>" maxlength="500"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Header-Banner</strong><span>Optionales Bannerbild (JPG/PNG/WebP, max. 1920&times;480 px).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="file" name="site_banner_file" accept="image/jpeg,image/png,image/webp">
                    <?php if ($curBanner !== ''): ?>
                        <div style="margin-top:0.35rem;"><img src="../<?= $e($curBanner) ?>" alt="Banner" style="max-height:48px;border:1px solid var(--mnc-acp-border);border-radius:3px;"><br><label class="mnc-checkbox"><input type="checkbox" name="remove_site_banner" value="1"> <span>Entfernen</span></label></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Portal-Logo</strong><span>Optionales Logo (JPG/PNG/WebP, max. 400&times;400 px).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="file" name="site_logo_file" accept="image/jpeg,image/png,image/webp">
                    <?php if ($curLogo !== ''): ?>
                        <div style="margin-top:0.35rem;"><img src="../<?= $e($curLogo) ?>" alt="Logo" style="max-height:48px;border:1px solid var(--mnc-acp-border);border-radius:3px;"><br><label class="mnc-checkbox"><input type="checkbox" name="remove_site_logo" value="1"> <span>Entfernen</span></label></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php
            $curFav = trim($config->getString('meta_favicon', ''));
            $favPrev = \MyNextCMS\Services\Favicon::previewUrl($config, '../');
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Favicon (Browser-Tab &amp; Adresszeile)</strong><span>Eigenes Icon hochladen (ICO/PNG/JPG/WebP, wird automatisch auf 64&times;64 px optimiert). Ohne eigenes Icon wird das MyNextCMS-Standard-Favicon genutzt.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:0.4rem;flex-wrap:wrap;">
                        <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:6px 6px 0 0;background:#f1f5f9;border:1px solid var(--mnc-acp-border);font-size:11.5px;font-weight:600;color:#1e293b;">
                            <img src="<?= $e($favPrev) ?>" alt="Favicon 16px" width="16" height="16" style="display:block;object-fit:contain;">
                            <?= $e($config->getString('site_name', 'MyNextCMS')) ?>
                        </span>
                        <img src="<?= $e($favPrev) ?>" alt="Favicon 32px" width="32" height="32" style="display:block;border:1px solid var(--mnc-acp-border);border-radius:6px;padding:2px;background:#fff;">
                        <span class="mnc-muted" style="font-size:11px;"><?= $curFav !== '' ? 'Eigenes Favicon aktiv' : 'MyNextCMS-Standard-Favicon aktiv' ?></span>
                    </div>
                    <input type="file" name="favicon_file" accept=".ico,image/x-icon,image/png,image/jpeg,image/webp">
                    <?php if ($curFav !== ''): ?>
                        <div style="margin-top:0.35rem;"><label class="mnc-checkbox"><input type="checkbox" name="remove_favicon" value="1"> <span>Eigenes Favicon entfernen (zurück zum Standard)</span></label></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Hintergrundbild (optional)</strong><span>Optionales Hintergrundbild für das Portal.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="file" name="site_bg_file" accept="image/jpeg,image/png,image/webp">
                    <?php if ($curBg !== ''): ?>
                        <div style="margin-top:0.35rem;"><img src="../<?= $e($curBg) ?>" alt="Hintergrund" style="max-height:48px;border:1px solid var(--mnc-acp-border);border-radius:3px;"><br><label class="mnc-checkbox"><input type="checkbox" name="remove_site_bg" value="1"> <span>Entfernen</span></label></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mnc-edit-subhead">Automatische Skalierung von Grafiken</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Anpassung in Benutzereingaben</strong>
                    <span>Wenn aktiviert, werden Grafiken in öffentlichen Texten (Beiträge, News, Kommentare &amp; Gästebuch) proportional skaliert.</span>
                    <span style="display:inline-block;margin-top:0.25rem;font-weight:700;color:<?= $gdLoaded ? '#15803d' : '#b91c1c' ?>;">PHP-Erweiterung gdLib benötigt: <?= $gdLoaded ? 'vorhanden' : 'nicht vorhanden' ?></span>
                </div>
                <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="text_imgresize" value="1" <?= $config->getBool('text_imgresize', true) ? 'checked' : '' ?>> Aktiviert</label>
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="text_imgresize" value="0" <?= !$config->getBool('text_imgresize', true) ? 'checked' : '' ?>> Deaktiviert</label>
                    <div class="mnc-unit-field"><input type="number" name="image_resize_width" min="100" max="2560" value="<?= (int)$config->getInt('image_resize_width', 800) ?>" style="width:85px;"><span class="mnc-unit-badge">Breite px</span></div>
                    <div class="mnc-unit-field"><input type="number" name="image_resize_height" min="100" max="2560" value="<?= (int)$config->getInt('image_resize_height', 600) ?>" style="width:85px;"><span class="mnc-unit-badge">Höhe px</span></div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Anpassung in Signaturen</strong>
                    <span>Wenn aktiviert, werden Grafiken in Foren- und Profil-Signaturen der Benutzer in der Größe angepasst.</span>
                    <span style="display:inline-block;margin-top:0.25rem;font-weight:700;color:<?= $gdLoaded ? '#15803d' : '#b91c1c' ?>;">PHP-Erweiterung gdLib benötigt: <?= $gdLoaded ? 'vorhanden' : 'nicht vorhanden' ?></span>
                </div>
                <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="user_imgresize" value="1" <?= $config->getBool('user_imgresize', true) ? 'checked' : '' ?>> Aktiviert</label>
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="user_imgresize" value="0" <?= !$config->getBool('user_imgresize', true) ? 'checked' : '' ?>> Deaktiviert</label>
                    <div class="mnc-unit-field"><input type="number" name="sig_image_max_width" min="60" max="1600" value="<?= (int)$config->getInt('sig_image_max_width', 500) ?>" style="width:85px;"><span class="mnc-unit-badge">Breite px</span></div>
                    <div class="mnc-unit-field"><input type="number" name="sig_image_max_height" min="40" max="600" value="<?= (int)$config->getInt('sig_image_max_height', 150) ?>" style="width:85px;"><span class="mnc-unit-badge">Höhe px</span></div>
                </div>
            </div>

            <div class="mnc-edit-subhead">Weitere Einstellungen</div>

            <?php
            $cbRole = $config->getString('captcha_bypass_role', '');
            $capProvider = $config->getString('captcha_provider', 'local');
            $capEnabled = $config->getBool('captcha_enabled', true);
            $hasCapSecret = !empty($hasCaptchaSecret) || $config->getString('captcha_secretkey', '') !== '';
            ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Sicherheitsprüfung / Captcha verwenden</strong>
                    <span>Schützt Kontaktformular, Registrierung, Gästebuch, Kommentare und weitere Formulare gegen Bots (Einmal-Prüfung pro Absenden).</span>
                    <span style="display:inline-block;margin-top:0.25rem;font-weight:700;color:<?= $gdLoaded ? '#15803d' : '#b91c1c' ?>;">Für das lokale Captcha: gdLib (<?= $gdLoaded ? 'vorhanden' : 'nicht vorhanden' ?>)</span>
                </div>
                <div class="mnc-edit-ctrl" style="display:flex;flex-direction:column;gap:0.55rem;">
                    <div style="display:flex;gap:1rem;align-items:center;">
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="captcha_enabled" value="1" <?= $capEnabled ? 'checked' : '' ?>> Ja</label>
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="captcha_enabled" value="0" <?= !$capEnabled ? 'checked' : '' ?>> Nein</label>
                    </div>
                    <div>
                        <div style="font-weight:600;font-size:0.8rem;margin-bottom:0.2rem;">Captcha-System:</div>
                        <select name="captcha_provider" style="max-width:340px;">
                            <option value="local" <?= $capProvider === 'local' ? 'selected' : '' ?>>Lokal gehärtet (100 % DSGVO, ohne externe Dienste)</option>
                            <option value="turnstile" <?= $capProvider === 'turnstile' ? 'selected' : '' ?>>Cloudflare Turnstile</option>
                            <option value="recaptcha" <?= $capProvider === 'recaptcha' ? 'selected' : '' ?>>Google reCAPTCHA v2</option>
                        </select>
                    </div>
                    <div>
                        <select name="captcha_bypass_role" style="max-width:260px;">
                            <option value="" <?= $cbRole === '' ? 'selected' : '' ?>>Nie ausblenden (alle lösen Captcha)</option>
                            <option value="user" <?= $cbRole === 'user' ? 'selected' : '' ?>>Benutzer</option>
                            <option value="junior" <?= $cbRole === 'junior' ? 'selected' : '' ?>>Junior-Mitglied</option>
                            <option value="member" <?= $cbRole === 'member' ? 'selected' : '' ?>>Mitglied</option>
                            <option value="vip" <?= $cbRole === 'vip' ? 'selected' : '' ?>>VIP</option>
                            <option value="mod" <?= $cbRole === 'mod' ? 'selected' : '' ?>>Moderator</option>
                            <option value="supermod" <?= $cbRole === 'supermod' ? 'selected' : '' ?>>Super-Moderator</option>
                            <option value="admin" <?= $cbRole === 'admin' ? 'selected' : '' ?>>Administrator</option>
                        </select>
                        <div class="mnc-muted" style="font-size:0.78rem;margin-top:0.2rem;">Captcha wird ab Status ausgeblendet.</div>
                    </div>
                    <div>
                        <div style="font-weight:600;font-size:0.8rem;margin-bottom:0.2rem;">Kontakt-Anti-Spam (Honeypot + Zeitprüfung + IP-Limit immer aktiv):</div>
                        <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;font-size:0.82rem;">
                            <span>max.</span>
                            <input type="number" name="contact_rate_limit" min="1" max="50" value="<?= (int)$config->getInt('contact_rate_limit', 3) ?>" style="width:68px;">
                            <span>Nachrichten pro IP innerhalb von 15 Minuten (Standard: 3)</span>
                        </div>
                    </div>
                    <details style="margin-top:0.15rem;">
                        <summary style="cursor:pointer;font-size:0.78rem;color:var(--mnc-acp-muted);">Optionale API-Schlüssel (nur für Cloudflare Turnstile / Google reCAPTCHA)</summary>
                        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.4rem;">
                            <input type="text" name="captcha_sitekey" value="<?= $e($config->getString('captcha_sitekey')) ?>" placeholder="Site-Key" style="max-width:220px;">
                            <input type="password" name="captcha_secretkey" value="" autocomplete="new-password" placeholder="<?= $hasCapSecret ? 'Secret hinterlegt (leer = behalten)' : 'Secret-Key' ?>" style="max-width:240px;">
                        </div>
                    </details>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Automatischer Textumbruch</strong><span>Maximale Zeichenanzahl pro zusammenhängendem Wort in Benutzereingaben, bevor ein Umbruch erzwungen wird (<code>0</code> deaktiviert diese Funktion).</span></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-unit-field"><input type="number" name="text_wordwrap" min="0" max="500" value="<?= (int)$config->getInt('text_wordwrap', 60) ?>" style="width:85px;"><span class="mnc-unit-badge">Zeichen</span></div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Automatische Administrationsanmeldung</strong><span>Bei <strong>Ja</strong> gelangen angemeldete Administratoren direkt ins ACP. Bei <strong>Nein</strong> muss beim Öffnen des ACP zur Sicherheit erneut das Passwort bestätigt werden.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:1rem;align-items:center;">
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="acp_auto_login" value="1" <?= $config->getBool('acp_auto_login', true) ? 'checked' : '' ?>> Ja</label>
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="acp_auto_login" value="0" <?= !$config->getBool('acp_auto_login', true) ? 'checked' : '' ?>> Nein</label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Profilbesucher Reloadsperre</strong><span>Zeitraum in Minuten, in dem wiederholte Besuche desselben Besuchers auf einem Benutzerprofil nicht erneut gezählt werden (<code>0</code> = immer zählen).</span></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-unit-field"><input type="number" name="profile_visit_reload_minutes" min="0" max="1440" value="<?= (int)$config->getInt('profile_visit_reload_minutes', 60) ?>" style="width:85px;"><span class="mnc-unit-badge">Minute(n)</span></div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Werbebanner anzeigen</strong><span>Bestimmt, ob aktive Werbebanner der Zone <em>Kopfbereich</em> (aus <em>Sonstiges → Werbung &amp; Banner</em>) im Seitenkopf angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:1rem;align-items:center;">
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="banner_header_enabled" value="1" <?= $config->getBool('banner_header_enabled', false) ? 'checked' : '' ?>> Ja</label>
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="banner_header_enabled" value="0" <?= !$config->getBool('banner_header_enabled', false) ? 'checked' : '' ?>> Nein</label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Templatenamen im Quelltext</strong><span>Fügt am Anfang und Ende jeder Inhalts-View einen HTML-Kommentar mit dem Dateinamen ein. Ausschließlich zur Fehlersuche aktivieren und im Live-Betrieb auf <strong>Nein</strong> belassen.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:1rem;align-items:center;">
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="debug_template_comments" value="1" <?= $config->getBool('debug_template_comments', false) ? 'checked' : '' ?>> Ja</label>
                    <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="debug_template_comments" value="0" <?= !$config->getBool('debug_template_comments', false) ? 'checked' : '' ?>> Nein</label>
                </div>
            </div>

            <?php
            $prettyEnabled = $config->getBool('pretty_urls_enabled', false);
            $rwStatus = \MyNextCMS\Services\UrlRewriter::supportsRewrite(MNC_ROOT);
            $rwReady = $rwStatus['htaccess'] && $rwStatus['admin_htaccess'];
            $rwBasePath = isset($request) && $request instanceof \MyNextCMS\Core\Request
                ? \MyNextCMS\Services\UrlRewriter::detectBasePath($request, true)
                : '';
            $rwTestForumUrl = $rwBasePath . '/forum';
            ?>
            <div class="mnc-edit-subhead">Sprechende URLs (Pretty URLs / mod_rewrite)</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Sprechende URLs verwenden</strong>
                    <span>Wandelt interne Links und Weiterleitungen automatisch in kurze, suchmaschinenfreundliche Adressen um (z. B. <code>/forum</code>, <code>/news/12</code>, <code>/forum/topic/7</code>, <code>/admin/plugins</code>). Alle klassischen <code>index.php?route=...</code>-Links bleiben dauerhaft 100 % gültig.</span>
                    <span style="display:inline-block;margin-top:0.28rem;font-weight:700;color:<?= ($rwReady && $rwStatus['recommended']) ? '#15803d' : ($rwReady ? '#b45309' : '#b91c1c') ?>;">
                        <?= $rwReady ? '✓ .htaccess &amp; admin/.htaccess vorhanden' : '✗ .htaccess fehlt' ?> · <?= $e($rwStatus['server_hint']) ?>
                    </span>
                </div>
                <div class="mnc-edit-ctrl" style="display:flex;flex-direction:column;gap:0.45rem;">
                    <div style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="pretty_urls_enabled" value="1" <?= $prettyEnabled ? 'checked' : '' ?>> Aktiviert</label>
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;"><input type="radio" name="pretty_urls_enabled" value="0" <?= !$prettyEnabled ? 'checked' : '' ?>> Deaktiviert (klassisch: index.php?route=...)</label>
                    </div>
                    <div class="mnc-muted" style="font-size:0.78rem;">
                        Beispiele: <code>/news/12</code> · <code>/forum/board/2</code> · <code>/forum/topic/7</code> · <code>/page/impressum</code> · <code>/rss/news</code> · <code>/sitemap.xml</code> · <code>/admin/plugins</code>
                        · <a href="<?= $e($rwTestForumUrl) ?>" target="_blank" rel="noopener">Testlink <code><?= $e($rwTestForumUrl) ?></code> öffnen &nearr;</a>
                    </div>
                </div>
            </div>

            <div class="mnc-edit-subhead">SEO &amp; Meta-Angaben</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Meta-Beschreibung</strong><span>Kurzbeschreibung für Suchmaschinen &amp; Social Media (max. 320 Zeichen).</span></div>
                <div class="mnc-edit-ctrl"><textarea name="meta_description" rows="2" maxlength="320"><?= $e($config->getString('meta_description')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Meta-Keywords</strong><span>Schlagwörter (kommagetrennt, bis 1000 Zeichen).</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="meta_keywords" value="<?= $e($config->getString('meta_keywords')) ?>" maxlength="1000" placeholder="Keywords (kommagetrennt)"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>OpenGraph-Vorschaubild</strong><span>Standard-Vorschaubild beim Teilen.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="meta_og_image" value="<?= $e($config->getString('meta_og_image')) ?>" placeholder="uploads/media/og.png oder https://..."></div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <button type="reset" class="mnc-btn">Zurücksetzen</button>
        </div>
    </form>
</section>
