<?php
declare(strict_types=1);

/** @var bool $registrationEnabled */
/** @var int $registerStep */
/** @var string|null $registerDoneMode */
/** @var string $error */
/** @var array{username: string, email: string, email_confirm: string, gender: string, birth_day: int, birth_month: int, birth_year: int, country_code: string} $old */
/** @var int $minNameLen */
/** @var int $maxNameLen */
/** @var int $minPwLen */
/** @var bool $allowGender */
/** @var bool $allowBirthday */
/** @var array<string, string> $countries */
/** @var bool $captchaEnabled */
/** @var string $captchaProvider */
/** @var array{code: string, png: string, image_data_uri: string}|null $captchaChallenge */
/** @var string $captchaWidgetHtml */
/** @var string $siteName */
/** @var string $siteEmail */
/** @var string $siteUrl */
/** @var string $rulesHtml */
/** @var string $privacyHtml */
/** @var callable $e */
/** @var callable $t */

$siteName = (string)($siteName ?? 'MyNextCMS');
$siteEmail = (string)($siteEmail ?? 'info@example.org');
$siteUrl = (string)($siteUrl ?? '');
$registerStep = (int)($registerStep ?? 1);
$minNameLen = (int)($minNameLen ?? 3);
$maxNameLen = (int)($maxNameLen ?? 50);
$minPwLen = (int)($minPwLen ?? 8);
$allowGender = (bool)($allowGender ?? true);
$allowBirthday = (bool)($allowBirthday ?? true);
$months = [
    1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April',
    5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
];
$curYear = (int)date('Y');
?>

<?php if (!$registrationEnabled): ?>
    <section class="mnc-reg-shell mnc-reg-disabled">
        <div class="mnc-reg-head">
            <h1 class="mnc-reg-title mnc-reg-title-accent">Registrierung nicht möglich</h1>
        </div>
        <div class="mnc-reg-disabled-body">
            <div class="mnc-reg-notice-danger">
                <p>Eine Registrierung auf dieser Webseite ist nicht möglich.</p>
                <p>Bitte wenden Sie sich an den <a href="index.php?route=contact">Administrator</a> von <?= $e($siteName) ?>, wenn Sie an einer Mitgliedschaft interessiert sind.</p>
            </div>
            <div class="mnc-reg-notice-redirect">
                <p>Sie werden in wenigen Sekunden weitergeleitet, wenn Sie nicht warten möchten, <a href="index.php?route=home" id="mnc-reg-redir-link">klicken Sie bitte hier</a>.</p>
            </div>
        </div>
    </section>
    <script>
    (function(){
        var link = document.getElementById('mnc-reg-redir-link');
        if (!link) return;
        var target = link.getAttribute('href') || 'index.php?route=home';
        window.setTimeout(function(){ window.location.href = target; }, 5000);
    })();
    </script>

<?php elseif ($registerStep === 3): ?>
    <?php
    $doneMode = (string)($registerDoneMode ?? 'email');
    $doneTarget = $doneMode === 'instant' ? 'index.php?route=account' : 'index.php?route=home';
    ?>
    <section class="mnc-reg-shell mnc-reg-success">
        <div class="mnc-reg-head">
            <h1 class="mnc-reg-title mnc-reg-title-accent">Registrierung erfolgreich</h1>
        </div>
        <div class="mnc-reg-disabled-body">
            <div class="mnc-reg-notice-success">
                <p>Ihre Registrierung war erfolgreich.</p>
                <?php if ($doneMode === 'admin'): ?>
                    <p>Ihr Benutzerkonto wurde erstellt und wird nach Prüfung durch einen Administrator freigeschaltet.</p>
                <?php elseif ($doneMode === 'instant'): ?>
                    <p>Ihr Benutzerkonto wurde erfolgreich aktiviert und Sie wurden direkt angemeldet.</p>
                <?php else: ?>
                    <p>In Ihrem E-Mail-Postfach finden Sie eine Bestätigungsmail mit einem Link zu Ihrem Benutzerprofil.</p>
                <?php endif; ?>
            </div>
            <div class="mnc-reg-notice-redirect">
                <p>Sie werden in wenigen Sekunden weitergeleitet, wenn Sie nicht warten möchten, <a href="<?= $e($doneTarget) ?>" id="mnc-reg-redir-link">klicken Sie bitte hier</a>.</p>
            </div>
        </div>
    </section>
    <script>
    (function(){
        var link = document.getElementById('mnc-reg-redir-link');
        if (!link) return;
        var target = link.getAttribute('href') || 'index.php?route=home';
        window.setTimeout(function(){ window.location.href = target; }, 5000);
    })();
    </script>

<?php elseif ($registerStep === 1): ?>
    <!-- Schritt 1: Nutzungsbedingungen & Datenschutz (6-Tab-Center + Zustimmung) -->
    <section class="mnc-legal-shell mnc-reg-step1">
        <div class="mnc-legal-hero">Nutzungsbedingungen &amp; Datenschutz</div>

        <nav class="mnc-legal-tabs" role="tablist" aria-label="Nutzungsbedingungen und Datenschutz">
            <button type="button" role="tab" class="mnc-legal-tab is-active" data-mnc-rtab="regeln">Regeln</button>
            <button type="button" role="tab" class="mnc-legal-tab" data-mnc-rtab="datenschutz">Datenschutz</button>
            <button type="button" role="tab" class="mnc-legal-tab" data-mnc-rtab="social">Social Media &amp; Drittinhalte</button>
            <button type="button" role="tab" class="mnc-legal-tab" data-mnc-rtab="haftung">Haftung</button>
            <button type="button" role="tab" class="mnc-legal-tab" data-mnc-rtab="rechte">Betroffenenrechte</button>
            <button type="button" role="tab" class="mnc-legal-tab" data-mnc-rtab="wirksamkeit">Wirksamkeit</button>
        </nav>

        <div class="mnc-legal-body">
            <!-- 1. Regeln -->
            <div class="mnc-legal-pane" data-mnc-rpane="regeln">
                <h2 class="mnc-legal-h2">Nutzungsregeln der Webseite</h2>
                <div class="mnc-legal-prose">
                    <?php if ($rulesHtml !== ''): ?>
                        <?= $rulesHtml ?>
                    <?php else: ?>
                        <p><strong>Mit der Registrierung und Nutzung des Angebotes von <?= $e($siteName) ?> erkennen Sie die folgenden Regeln an:</strong></p>
                        <ul>
                            <li>Sie verpflichten sich, keine Beiträge, Nachrichten oder Dateien zu veröffentlichen, die gegen geltendes Recht verstoßen, beleidigend, volksverhetzend, gewaltverherrlichend, pornografisch oder rassistisch sind oder Rechte Dritter (insbesondere Urheber- und Persönlichkeitsrechte) verletzen.</li>
                            <li>Administratoren und Moderatoren sind berechtigt, Beiträge bei Verstößen zu bearbeiten, zu sperren oder zu entfernen sowie Benutzerkonten bei erheblichen oder wiederholten Verstößen vorübergehend oder dauerhaft zu sperren.</li>
                            <li>Manipulationsversuche, Spam, automatisierte Massenanfragen sowie Störungen der technischen Funktionen und Inhalte dieser Webseite sind ausdrücklich untersagt.</li>
                            <li>Die Registrierung und Nutzung der Community-Funktionen ist kostenlos. Ein Anspruch auf dauerhafte Verfügbarkeit des Angebotes besteht nicht.</li>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2. Datenschutz -->
            <div class="mnc-legal-pane" data-mnc-rpane="datenschutz" hidden>
                <h2 class="mnc-legal-h2">Datenschutzerklärung (DSGVO &amp; TDDDG)</h2>
                <div class="mnc-legal-prose">
                    <?php if ($privacyHtml !== ''): ?>
                        <?= $privacyHtml ?>
                    <?php else: ?>
                        <p>Diese Datenschutzerklärung informiert Sie gemäß der Datenschutz-Grundverordnung (DSGVO) sowie dem Telekommunikation-Digitale-Dienste-Datenschutz-Gesetz (TDDDG) über Art, Umfang und Zweck der Verarbeitung personenbezogener Daten innerhalb des Onlineangebotes <strong><?= $e($siteName) ?></strong><?= $siteUrl !== '' ? ' (' . $e($siteUrl) . ')' : '' ?>.</p>

                        <h3>1. Verantwortlicher</h3>
                        <p><?= $e($siteName) ?> &middot; E-Mail: <a href="mailto:<?= $e($siteEmail) ?>"><?= $e($siteEmail) ?></a></p>

                        <h3>2. Maßgebliche Rechtsgrundlagen</h3>
                        <ul>
                            <li><strong>Einwilligung (Art. 6 Abs. 1 lit. a DSGVO):</strong> soweit Sie uns für bestimmte freiwillige Angaben oder Funktionen eine Einwilligung erteilt haben.</li>
                            <li><strong>Vertragserfüllung / Nutzung des Benutzerkontos (Art. 6 Abs. 1 lit. b DSGVO):</strong> zur Bereitstellung der Registrierung, des Benutzerkontos, der Community-Funktionen sowie zur Beantwortung von Anfragen.</li>
                            <li><strong>Berechtigte Interessen (Art. 6 Abs. 1 lit. f DSGVO):</strong> zur sicheren, stabilen und missbrauchsfreien Bereitstellung unseres Onlineangebotes (Server-Logfiles, IT-Sicherheit, Spam-Abwehr).</li>
                            <li><strong>Endgerätezugriff / Cookies (§ 25 Abs. 2 Nr. 2 TDDDG):</strong> für technisch unbedingt erforderliche First-Party-Cookies zur Bereitstellung der von Ihnen gewünschten Webseitenfunktionen.</li>
                        </ul>

                        <h3>3. Registrierung, Benutzerkonto &amp; Speicherdauer</h3>
                        <p>Bei der Registrierung verarbeiten wir Ihre E-Mail-Adresse, Ihren gewählten Benutzernamen, Ihr kryptographisch gehashtes Passwort (niemals im Klartext gespeichert) sowie optionale Profilangaben (Geschlecht, Geburtsdatum, Herkunft). Alle freiwilligen Angaben können Sie jederzeit selbst im Persönlichen Bereich ändern oder löschen.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 3. Social Media & Drittinhalte -->
            <div class="mnc-legal-pane" data-mnc-rpane="social" hidden>
                <h2 class="mnc-legal-h2">Soziale Netzwerke &amp; eingebettete Inhalte</h2>
                <div class="mnc-legal-prose">
                    <h3>Direkte Links zu Sozialen Netzwerken (kein Tracking)</h3>
                    <p><strong>Auf dieser Webseite sind keine Tracking-Plugins</strong> (wie Facebook Like-Buttons, X-/Twitter-Widgets, Google Analytics oder Werbenetzwerke) eingebunden. Verweise auf externe Profile erfolgen ausschließlich als normale HTTPS-Links.</p>
                    <h3>Eingebettete Videos (2-Klick-Lösung)</h3>
                    <p>Externe Videos (z. B. YouTube über <code>youtube-nocookie.com</code>) werden erst nach Ihrem aktiven Klick geladen.</p>
                </div>
            </div>

            <!-- 4. Haftung -->
            <div class="mnc-legal-pane" data-mnc-rpane="haftung" hidden>
                <h2 class="mnc-legal-h2">Haftungsausschluss &amp; Urheberrecht</h2>
                <div class="mnc-legal-prose">
                    <h3>Haftung für eigene &amp; nutzergenerierte Inhalte</h3>
                    <p>Als Diensteanbieter sind wir für eigene Inhalte nach den allgemeinen Gesetzen (DDG/DSA) verantwortlich. Für Beiträge in Foren, Kommentaren, Gästebüchern oder Profilen ist stets der jeweilige Verfasser selbst verantwortlich. Bei Bekanntwerden konkreter Rechtsverletzungen entfernen wir entsprechende Inhalte umgehend.</p>
                    <h3>Urheberrecht</h3>
                    <p>Die durch die Seitenbetreiber erstellten Inhalte und Werke unterliegen dem deutschen Urheberrecht. Inhalte Dritter werden entsprechend gekennzeichnet.</p>
                </div>
            </div>

            <!-- 5. Betroffenenrechte -->
            <div class="mnc-legal-pane" data-mnc-rpane="rechte" hidden>
                <h2 class="mnc-legal-h2">Ihre Rechte nach der DSGVO</h2>
                <div class="mnc-legal-prose">
                    <ul>
                        <li><strong>Auskunft (Art. 15 DSGVO)</strong>, <strong>Berichtigung (Art. 16 DSGVO)</strong> &amp; <strong>Löschung (Art. 17 DSGVO)</strong></li>
                        <li><strong>Einschränkung der Verarbeitung (Art. 18 DSGVO)</strong> &amp; <strong>Datenübertragbarkeit (Art. 20 DSGVO)</strong></li>
                        <li><strong>Widerspruch (Art. 21 DSGVO)</strong>, <strong>Widerruf (Art. 7 Abs. 3 DSGVO)</strong> &amp; <strong>Beschwerde bei einer Aufsichtsbehörde (Art. 77 DSGVO)</strong></li>
                    </ul>
                    <p>Kontakt zur Ausübung Ihrer Rechte: <a href="mailto:<?= $e($siteEmail) ?>"><?= $e($siteEmail) ?></a>.</p>
                </div>
            </div>

            <!-- 6. Wirksamkeit -->
            <div class="mnc-legal-pane" data-mnc-rpane="wirksamkeit" hidden>
                <h2 class="mnc-legal-h2">Rechtswirksamkeit &amp; Änderungen</h2>
                <div class="mnc-legal-prose">
                    <p>Diese Nutzungs- und Datenschutzhinweise sind Bestandteil des Internetangebotes von <?= $e($siteName) ?>. Sollten einzelne Formulierungen der geltenden Rechtslage nicht oder nicht vollständig entsprechen, bleiben die übrigen Teile in ihrem Inhalt und ihrer Gültigkeit davon unberührt.</p>
                </div>
            </div>
        </div>

        <form method="post" action="index.php?route=register" class="mnc-reg-consent">
            <input type="hidden" name="register_step" value="accept_terms">

            <?php if ($error !== ''): ?>
                <div class="mnc-alert mnc-alert-danger" style="margin-bottom:10px;"><?= $e($error) ?></div>
            <?php endif; ?>

            <div class="mnc-reg-consent-box">
                <strong>Nutzungs- &amp; Datenschutzhinweis:</strong> Ich habe die Nutzungsregeln sowie die Datenschutzerklärung gelesen, verstanden und erkenne die Nutzungsbedingungen an.
            </div>

            <label class="mnc-reg-consent-check">
                <input type="checkbox" name="accept_terms" value="1" id="mnc-reg-accept-cb">
                <span>Mit dem Setzen dieses Häkchens <strong>akzeptiere</strong> ich die Nutzungsbedingungen und bestätige die Kenntnisnahme der Datenschutzerklärung.</span>
            </label>

            <div class="mnc-reg-consent-actions">
                <button type="submit" class="mnc-reg-btn-accept" id="mnc-reg-accept-btn" disabled>Akzeptiert</button>
                <a href="index.php?route=home" class="mnc-reg-btn-decline">Abgelehnt</a>
            </div>
        </form>
    </section>

    <script>
    (function(){
        var tabs = document.querySelectorAll('[data-mnc-rtab]');
        var panes = document.querySelectorAll('[data-mnc-rpane]');
        tabs.forEach(function(btn){
            btn.addEventListener('click', function(){
                var k = btn.getAttribute('data-mnc-rtab');
                tabs.forEach(function(b){ b.classList.toggle('is-active', b.getAttribute('data-mnc-rtab') === k); });
                panes.forEach(function(p){ p.hidden = (p.getAttribute('data-mnc-rpane') !== k); });
            });
        });
        var cb = document.getElementById('mnc-reg-accept-cb');
        var submitBtn = document.getElementById('mnc-reg-accept-btn');
        if (cb && submitBtn) {
            var sync = function(){ submitBtn.disabled = !cb.checked; };
            cb.addEventListener('change', sync);
            sync();
        }
    })();
    </script>

<?php else: ?>
    <!-- Schritt 2: 1:1 Registrierungsformular -->
    <section class="mnc-reg-shell">
        <div class="mnc-reg-head">
            <h1 class="mnc-reg-title"><?= $e($t('auth.register_title')) ?></h1>
        </div>

        <form method="post" action="index.php?route=register" class="mnc-reg-form">
            <input type="hidden" name="register_step" value="submit_form">
            <div class="mnc-hp" aria-hidden="true">
                <label>Website <input type="text" name="website_hp" tabindex="-1" autocomplete="off"></label>
            </div>

            <div class="mnc-reg-body">
                <p class="mnc-reg-intro">
                    Zur Erstellung Ihres Benutzerkontos wählen Sie bitte einen Benutzernamen und ein Passwort aus, geben Sie zusätzlich Ihre E-Mail-Adresse an.
                </p>

                <?php if ($error !== ''): ?>
                    <div class="mnc-alert mnc-alert-danger" style="margin-bottom:12px;"><?= $e($error) ?></div>
                <?php endif; ?>

                <div class="mnc-reg-table">
                    <!-- Benutzername -->
                    <div class="mnc-reg-row">
                        <label class="mnc-reg-label" for="mnc-reg-username">Benutzername</label>
                        <div class="mnc-reg-ctrl">
                            <input type="text" id="mnc-reg-username" name="username" value="<?= $e($old['username']) ?>" required minlength="<?= $minNameLen ?>" maxlength="<?= $maxNameLen ?>" autocomplete="username">
                        </div>
                        <div class="mnc-reg-help">
                            Wählen Sie Ihren Benutzernamen aus. Beachten Sie dabei bitte, dass der Name nur zwischen <?= $minNameLen ?> und <?= $maxNameLen ?> Zeichen lang sein darf.
                        </div>
                    </div>

                    <!-- Passwort (2x) -->
                    <div class="mnc-reg-row">
                        <label class="mnc-reg-label" for="mnc-reg-pw">Passwort</label>
                        <div class="mnc-reg-ctrl mnc-reg-stack">
                            <input type="password" id="mnc-reg-pw" name="password" required minlength="<?= $minPwLen ?>" autocomplete="new-password">
                            <input type="password" id="mnc-reg-pw2" name="password_confirm" required minlength="<?= $minPwLen ?>" autocomplete="new-password" aria-label="Passwort wiederholen">
                        </div>
                        <div class="mnc-reg-help">
                            Legen Sie bitte hier ein individuelles Passwort fest (mind. <?= $minPwLen ?> Zeichen). Wiederholen Sie die Angabe im Feld darunter nochmals.
                        </div>
                    </div>

                    <!-- E-Mail-Adresse (2x) -->
                    <div class="mnc-reg-row">
                        <label class="mnc-reg-label" for="mnc-reg-email">E-Mail-Adresse</label>
                        <div class="mnc-reg-ctrl mnc-reg-stack">
                            <input type="email" id="mnc-reg-email" name="email" value="<?= $e($old['email']) ?>" required autocomplete="email">
                            <input type="email" id="mnc-reg-email2" name="email_confirm" value="<?= $e($old['email_confirm']) ?>" required autocomplete="email" aria-label="E-Mail-Adresse wiederholen">
                        </div>
                        <div class="mnc-reg-help">
                            Tragen Sie hier bitte Ihre E-Mail-Adresse ein und wiederholen Sie diese im Eingabefeld darunter.
                        </div>
                    </div>

                    <!-- Geschlecht -->
                    <?php if ($allowGender): ?>
                    <div class="mnc-reg-row">
                        <label class="mnc-reg-label" for="mnc-reg-gender">Geschlecht</label>
                        <div class="mnc-reg-ctrl">
                            <select id="mnc-reg-gender" name="gender">
                                <option value=""<?= $old['gender'] === '' ? ' selected' : '' ?>>Keine Angabe</option>
                                <option value="m"<?= $old['gender'] === 'm' ? ' selected' : '' ?>>männlich</option>
                                <option value="w"<?= $old['gender'] === 'w' ? ' selected' : '' ?>>weiblich</option>
                                <option value="d"<?= $old['gender'] === 'd' ? ' selected' : '' ?>>divers</option>
                            </select>
                        </div>
                        <div class="mnc-reg-help">
                            Wählen Sie bitte hier Ihr Geschlecht aus.
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Geburtsdatum -->
                    <?php if ($allowBirthday): ?>
                    <div class="mnc-reg-row">
                        <label class="mnc-reg-label" for="mnc-reg-bday">Geburtsdatum</label>
                        <div class="mnc-reg-ctrl mnc-reg-bday">
                            <select id="mnc-reg-bday" name="birth_day" aria-label="Geburtstag">
                                <option value="0">Tag</option>
                                <?php for ($d = 1; $d <= 31; $d++): ?>
                                    <option value="<?= $d ?>"<?= $old['birth_day'] === $d ? ' selected' : '' ?>><?= $d ?></option>
                                <?php endfor; ?>
                            </select>
                            <select name="birth_month" aria-label="Geburtsmonat">
                                <option value="0">Monat</option>
                                <?php foreach ($months as $mNum => $mLabel): ?>
                                    <option value="<?= $mNum ?>"<?= $old['birth_month'] === $mNum ? ' selected' : '' ?>><?= $e($mLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="birth_year" aria-label="Geburtsjahr">
                                <option value="0">Jahr</option>
                                <?php for ($y = $curYear; $y >= 1920; $y--): ?>
                                    <option value="<?= $y ?>"<?= $old['birth_year'] === $y ? ' selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="mnc-reg-help">
                            Wählen Sie bitte hier Ihr Geburtsdatum aus.
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Herkunft -->
                    <div class="mnc-reg-row">
                        <label class="mnc-reg-label" for="mnc-reg-country">Herkunft</label>
                        <div class="mnc-reg-ctrl">
                            <select id="mnc-reg-country" name="country_code">
                                <option value=""<?= $old['country_code'] === '' ? ' selected' : '' ?>>Keine Angabe</option>
                                <?php foreach ($countries as $cc => $cName): ?>
                                    <option value="<?= $e($cc) ?>"<?= $old['country_code'] === $cc ? ' selected' : '' ?>><?= $e($cName) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mnc-reg-help">
                            Wählen Sie bitte hier Ihr Herkunftsland aus.
                        </div>
                    </div>

                    <!-- Sicherheitsprüfung (Captcha) -->
                    <?php if ($captchaEnabled): ?>
                        <div class="mnc-reg-row mnc-reg-row-cap">
                            <label class="mnc-reg-label" for="mnc-reg-captcha">Sicherheitsprüfung</label>
                            <div class="mnc-reg-cap-wrap">
                                <?php if ($captchaProvider === 'local' && is_array($captchaChallenge)): ?>
                                    <div class="mnc-reg-cap-top">
                                        <?php if ($captchaChallenge['image_data_uri'] !== ''): ?>
                                            <img
                                                id="mnc-reg-cap-img"
                                                class="mnc-reg-cap-img"
                                                src="<?= $e($captchaChallenge['image_data_uri']) ?>"
                                                alt="Sicherheitscode"
                                                width="176"
                                                height="48"
                                                title="Klicken, um einen neuen Sicherheitscode zu laden"
                                            >
                                        <?php else: ?>
                                            <strong class="mnc-reg-cap-fallback" id="mnc-reg-cap-fallback"><?= $e($captchaChallenge['code']) ?></strong>
                                        <?php endif; ?>
                                        <a href="index.php?route=captcha-image" class="mnc-reg-cap-reload" id="mnc-reg-cap-reload">&#8635; Neu laden</a>
                                    </div>
                                    <input
                                        type="text"
                                        id="mnc-reg-captcha"
                                        name="_mnc_captcha"
                                        class="mnc-reg-cap-input"
                                        placeholder="Code eingeben"
                                        autocomplete="off"
                                        required
                                    >
                                    <div class="mnc-reg-cap-note">
                                        Bitte tragen Sie die Zeichen, die Sie auf der Grafik erkennen, in das Textfeld ein. Sie können die Grafik durch anklicken erneut laden.
                                    </div>
                                <?php else: ?>
                                    <?= $captchaWidgetHtml ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mnc-reg-foot">
                <button type="submit" class="mnc-reg-submit">Senden</button>
            </div>
        </form>
    </section>

    <script>
    (function(){
        var img = document.getElementById('mnc-reg-cap-img');
        var link = document.getElementById('mnc-reg-cap-reload');
        if (!img || !link) return;
        function reloadCaptcha(ev) {
            if (ev) ev.preventDefault();
            var base = link.getAttribute('href') || 'index.php?route=captcha-image';
            var sep = base.indexOf('?') === -1 ? '?' : '&';
            img.src = base + sep + 't=' + Date.now();
        }
        link.addEventListener('click', reloadCaptcha);
        img.addEventListener('click', reloadCaptcha);
    })();
    </script>
<?php endif; ?>
