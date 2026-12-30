<?php
declare(strict_types=1);

/** @var string $legalTitle */
/** @var string $legalSection */
/** @var string $activeLegalTab */
/** @var string $imprintHtml */
/** @var string $privacyHtml */
/** @var string $rulesHtml */
/** @var string $siteName */
/** @var string $siteEmail */
/** @var string $siteUrl */
/** @var callable $e */

$siteName = (string)($siteName ?? 'MyNextCMS');
$siteEmail = (string)($siteEmail ?? 'info@example.org');
$siteUrl = (string)($siteUrl ?? '');
$activeTab = (string)($activeLegalTab ?? ($legalSection === 'privacy' ? 'datenschutz' : 'impressum'));
?>

<?php if ($legalSection === 'rules'): ?>
    <section class="mnc-legal-shell">
        <div class="mnc-legal-hero">Nutzungs- &amp; Community-Regeln</div>
        <div class="mnc-legal-body">
            <h2 class="mnc-legal-h2">Foren- &amp; Community-Regeln</h2>
            <div class="mnc-legal-prose"><?= $rulesHtml ?></div>
            <div style="margin-top:14px;padding-top:10px;border-top:1px solid var(--mnc-border);font-size:0.74rem;">
                <a href="index.php?route=imprint">Impressum &amp; Datenschutz ansehen &raquo;</a>
            </div>
        </div>
    </section>
<?php else: ?>
    <section class="mnc-legal-shell">
        <div class="mnc-legal-hero">Impressum &amp; Datenschutz</div>

        <nav class="mnc-legal-tabs" role="tablist" aria-label="Rechtliche Hinweise">
            <button type="button" role="tab" class="mnc-legal-tab<?= $activeTab === 'impressum' ? ' is-active' : '' ?>" data-mnc-ltab="impressum">Impressum</button>
            <button type="button" role="tab" class="mnc-legal-tab<?= $activeTab === 'datenschutz' ? ' is-active' : '' ?>" data-mnc-ltab="datenschutz">Datenschutz</button>
            <button type="button" role="tab" class="mnc-legal-tab<?= $activeTab === 'social' ? ' is-active' : '' ?>" data-mnc-ltab="social">Social Media &amp; Drittinhalte</button>
            <button type="button" role="tab" class="mnc-legal-tab<?= $activeTab === 'haftung' ? ' is-active' : '' ?>" data-mnc-ltab="haftung">Haftung</button>
            <button type="button" role="tab" class="mnc-legal-tab<?= $activeTab === 'rechte' ? ' is-active' : '' ?>" data-mnc-ltab="rechte">Betroffenenrechte</button>
            <button type="button" role="tab" class="mnc-legal-tab<?= $activeTab === 'wirksamkeit' ? ' is-active' : '' ?>" data-mnc-ltab="wirksamkeit">Wirksamkeit</button>
        </nav>

        <div class="mnc-legal-body">
            <!-- 1. Impressum -->
            <div class="mnc-legal-pane" data-mnc-lpane="impressum"<?= $activeTab === 'impressum' ? '' : ' hidden' ?>>
                <h2 class="mnc-legal-h2">Angaben gemäß § 5 DDG</h2>
                <div class="mnc-legal-prose">
                    <?php if ($imprintHtml !== ''): ?>
                        <?= $imprintHtml ?>
                    <?php else: ?>
                        <p><strong><?= $e($siteName) ?></strong></p>
                        <p>
                            Kontakt:<br>
                            <?php if ($siteUrl !== ''): ?>Internet-Adresse: <a href="<?= $e($siteUrl) ?>"><?= $e($siteUrl) ?></a><br><?php endif; ?>
                            E-Mail-Adresse: <a href="mailto:<?= $e($siteEmail) ?>"><?= $e($siteEmail) ?></a>
                        </p>
                        <p class="mnc-muted">Hinweis: Das vollständige Impressum (Name, ladungsfähige Anschrift, § 18 Abs. 2 MStV) kann im ACP unter <em>Konfiguration &rarr; Rechtliches</em> gepflegt werden.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2. Datenschutz -->
            <div class="mnc-legal-pane" data-mnc-lpane="datenschutz"<?= $activeTab === 'datenschutz' ? '' : ' hidden' ?>>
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
                            <li><strong>Rechtliche Verpflichtung (Art. 6 Abs. 1 lit. c DSGVO):</strong> sofern eine Verarbeitung zur Erfüllung gesetzlicher Pflichten erforderlich ist.</li>
                            <li><strong>Berechtigte Interessen (Art. 6 Abs. 1 lit. f DSGVO):</strong> zur sicheren, stabilen und missbrauchsfreien Bereitstellung unseres Onlineangebotes (Server-Logfiles, IT-Sicherheit, Spam-Abwehr).</li>
                            <li><strong>Endgerätezugriff / Cookies (§ 25 Abs. 2 Nr. 2 TDDDG):</strong> für technisch unbedingt erforderliche Cookies zur Bereitstellung der von Ihnen gewünschten Webseitenfunktionen.</li>
                        </ul>

                        <h3>3. SSL-/TLS-Verschlüsselung (HTTPS)</h3>
                        <p>Unsere Webseite nutzt aus Sicherheitsgründen und zum Schutz der Übertragung vertraulicher Inhalte (z. B. Anmeldedaten, Registrierung, Private Nachrichten, Kontaktanfragen) eine durchgängige SSL-/TLS-Verschlüsselung.</p>

                        <h3>4. Hosting &amp; Server-Logfiles</h3>
                        <p>Wir nutzen für den Betrieb dieser Webseite und der Datenbank einen Webhoster (Auftragsverarbeitung gemäß Art. 28 DSGVO). Bei jedem Zugriff auf unseren Server werden automatisch technische Zugriffsdaten in Server-Logfiles gespeichert (abgerufene Seite/Datei, Datum/Uhrzeit, übertragene Datenmenge, HTTP-Statuscode, Browsertyp/-version, Betriebssystem, Referrer-URL und IP-Adresse). Die Verarbeitung erfolgt gemäß Art. 6 Abs. 1 lit. f DSGVO und wird nach Ablauf der technisch erforderlichen Aufbewahrungsfrist automatisch gelöscht.</p>

                        <h3>5. Cookies &amp; lokale Speicherung (§ 25 TDDDG)</h3>
                        <p>Wir setzen <strong>keine Tracking-, Werbe- oder Analyse-Cookies Dritter</strong> ein (kein Google Analytics, kein Facebook Pixel, keine Werbenetzwerke). Es kommen ausschließlich <strong>technisch notwendige First-Party-Cookies</strong> gemäß § 25 Abs. 2 Nr. 2 TDDDG zum Einsatz (Session- &amp; Anmelde-Cookie, CSRF-Schutz sowie lokale Bedienzustände wie Designwahl oder ein-/ausgeklappte Forenbereiche).</p>

                        <h3>6. Registrierung, Benutzerkonto &amp; Profil</h3>
                        <p>Bei der Registrierung eines Benutzerkontos verarbeiten wir Ihre E-Mail-Adresse, Ihren gewählten Benutzernamen, Ihr kryptographisch gehashtes Passwort (niemals im Klartext gespeichert) sowie Zeitpunkt der Registrierung und letzten Anmeldung (Art. 6 Abs. 1 lit. b DSGVO). Alle freiwilligen Profilangaben (Avatar, Profilfoto, Signatur, Gaming-IDs, Messenger, Geburtstag, Herkunft, Geist-Modus) können Sie jederzeit selbst im Persönlichen Bereich ändern oder entfernen.</p>

                        <h3>7. Community-Funktionen, Beiträge &amp; Uploads</h3>
                        <p>Wenn Sie unsere Community-Funktionen nutzen (Forum, Kommentare, Gästebuch, Private Nachrichten, Dateianhänge, Abstimmungen), verarbeiten wir die jeweils von Ihnen eingegebenen Inhalte, hochgeladenen Dateien und Zeitstempel zur Darstellung im jeweiligen Bereich (Art. 6 Abs. 1 lit. b und lit. f DSGVO). Zur Missbrauchs- und Spam-Abwehr werden beim Absenden von Beiträgen kryptographische IP-Hashes verarbeitet.</p>

                        <h3>8. Kontaktformular, E-Mail-Versand &amp; lokaler Spam-Schutz</h3>
                        <p>Bei einer Kontaktaufnahme über unser Kontaktformular oder per E-Mail werden Ihre Angaben zur Bearbeitung Ihrer Anfrage verarbeitet (Art. 6 Abs. 1 lit. b bzw. lit. f DSGVO). Zum Schutz vor automatisiertem Spam setzen wir ausschließlich <strong>lokale Sicherheitsmechanismen ohne externe Drittanbieter</strong> ein (lokales Bild-Captcha, Honeypot-Feld, Mindest-Ausfüllzeit sowie temporäres Rate-Limit).</p>

                        <h3>9. Speicherdauer &amp; Löschung</h3>
                        <p>Wir speichern personenbezogene Daten nur so lange, wie dies für die jeweiligen Zwecke erforderlich ist oder gesetzliche Aufbewahrungspflichten bestehen. Bei Löschung eines Benutzerkontos werden die personenbezogenen Kontodaten gelöscht; öffentliche Foren- oder Diskussionsbeiträge können zur Wahrung des Gesprächszusammenhangs anonymisiert erhalten bleiben oder auf berechtigten Wunsch ebenfalls entfernt werden.</p>

                        <h3>10. Ihre Rechte als betroffene Person</h3>
                        <p>Sie haben jederzeit das Recht auf <strong>Auskunft</strong> (Art. 15 DSGVO), <strong>Berichtigung</strong> (Art. 16 DSGVO), <strong>Löschung</strong> (Art. 17 DSGVO), <strong>Einschränkung der Verarbeitung</strong> (Art. 18 DSGVO), <strong>Datenübertragbarkeit</strong> (Art. 20 DSGVO), <strong>Widerspruch</strong> (Art. 21 DSGVO), <strong>Widerruf</strong> (Art. 7 Abs. 3 DSGVO) sowie Beschwerde bei einer Datenschutz-Aufsichtsbehörde (Art. 77 DSGVO). Hierzu genügt eine formlose E-Mail an <a href="mailto:<?= $e($siteEmail) ?>"><?= $e($siteEmail) ?></a>.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 3. Social Media & Drittinhalte -->
            <div class="mnc-legal-pane" data-mnc-lpane="social"<?= $activeTab === 'social' ? '' : ' hidden' ?>>
                <h2 class="mnc-legal-h2">Soziale Netzwerke &amp; eingebettete Inhalte</h2>
                <div class="mnc-legal-prose">
                    <h3>Direkte Links zu Sozialen Netzwerken (kein Tracking)</h3>
                    <p><strong>Auf dieser Webseite sind keine Tracking-Plugins</strong> (wie Facebook Like-Buttons, X-/Twitter-Widgets, Google Analytics oder Werbenetzwerke) eingebunden. Verweise auf externe Profile (z. B. Discord, YouTube, Twitch, Instagram, X, Facebook, TikTok oder GitHub) erfolgen ausschließlich als normale HTTPS-Links. Erst wenn Sie aktiv auf einen solchen Link klicken, verlassen Sie unsere Webseite und es gelten die Datenschutzbestimmungen der jeweiligen Plattform.</p>

                    <h3>Eingebettete Videos (2-Klick-Lösung &amp; BBCode)</h3>
                    <p>In einzelnen Beiträgen können externe Videos über eine datenschutzfreundliche 2-Klick-Einbettung bereitgestellt werden. Erst nach Ihrem aktiven Klick wird eine Verbindung zum jeweiligen Anbieter aufgebaut:</p>
                    <ul>
                        <li><strong>YouTube (erweiterter Datenschutzmodus):</strong> Einbindung über <code>youtube-nocookie.com</code> (Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Irland). Weitere Infos: <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">policies.google.com/privacy</a>.</li>
                        <li><strong>Vimeo / Dailymotion:</strong> Sofern externe Videos dieser Anbieter eingebunden sind, wird erst beim aktiven Abruf eine Verbindung zu den Servern des jeweiligen Anbieters hergestellt.</li>
                    </ul>

                    <h3>Optionale Community-Erweiterungen</h3>
                    <p>Sofern optionale Erweiterungen wie eine Mitgliederkarte (OpenStreetMap) oder Gameserver-/TeamSpeak-Statusanzeigen aktiv sind, werden Serverstatus-Abfragen serverseitig über unseren Webserver durchgeführt; Kartenkacheln werden erst beim bewussten Aufruf der entsprechenden Seite geladen.</p>
                </div>
            </div>

            <!-- 4. Haftung -->
            <div class="mnc-legal-pane" data-mnc-lpane="haftung"<?= $activeTab === 'haftung' ? '' : ' hidden' ?>>
                <h2 class="mnc-legal-h2">Haftungsausschluss &amp; Urheberrecht</h2>
                <div class="mnc-legal-prose">
                    <h3>Haftung für eigene Inhalte</h3>
                    <p>Die Inhalte dieser Webseite wurden mit größter Sorgfalt erstellt. Für die Richtigkeit, Vollständigkeit und Aktualität der bereitgestellten Inhalte übernehmen wir jedoch keine Gewähr. Als Diensteanbieter sind wir für eigene Inhalte auf diesen Seiten nach den allgemeinen Gesetzen (insbesondere dem Digitale-Dienste-Gesetz &ndash; DDG) verantwortlich.</p>
                    <p>Nach den Bestimmungen des Digital Services Act (Verordnung (EU) 2022/2065 &ndash; DSA) sind wir nicht verpflichtet, übermittelte oder gespeicherte fremde Informationen allgemein zu überwachen oder aktiv nach Umständen zu forschen, die auf eine rechtswidrige Tätigkeit hinweisen. Verpflichtungen zur Entfernung oder Sperrung der Nutzung von Informationen nach den allgemeinen Gesetzen bleiben hiervon unberührt. Bei Bekanntwerden konkreter Rechtsverletzungen werden wir entsprechende Inhalte umgehend entfernen.</p>

                    <h3>Haftung für Nutzerbeiträge (Forum, Gästebuch, Kommentare)</h3>
                    <p>Für Beiträge, die von Benutzern in Foren, Kommentaren, Gästebüchern, Profilen oder sonstigen Community-Bereichen verfasst werden, ist stets der jeweilige Verfasser selbst verantwortlich. Sollten Sie auf rechtswidrige Inhalte aufmerksam werden, bitten wir um einen kurzen Hinweis über das Kontaktformular oder per E-Mail; wir prüfen und entfernen entsprechende Inhalte umgehend.</p>

                    <h3>Haftung für externe Links</h3>
                    <p>Unser Angebot enthält Links zu externen Webseiten Dritter, auf deren Inhalte wir keinen Einfluss haben. Deshalb können wir für diese fremden Inhalte auch keine Gewähr übernehmen. Für die Inhalte der verlinkten Seiten ist stets der jeweilige Anbieter oder Betreiber verantwortlich. Bei Bekanntwerden von Rechtsverletzungen werden wir derartige Links umgehend entfernen.</p>

                    <h3>Urheber- und Kennzeichenrecht</h3>
                    <p>Die durch die Seitenbetreiber erstellten Inhalte und Werke auf diesen Seiten unterliegen dem deutschen Urheberrecht. Die Vervielfältigung, Bearbeitung, Verbreitung und jede Art der Verwertung außerhalb der Grenzen des Urheberrechtes bedürfen der schriftlichen Zustimmung des jeweiligen Autors bzw. Erstellers. Soweit Inhalte nicht vom Betreiber erstellt wurden, werden die Urheberrechte Dritter beachtet. Alle innerhalb des Internetangebotes genannten Marken- und Warenzeichen unterliegen uneingeschränkt den Besitzrechten der jeweiligen eingetragenen Eigentümer.</p>
                </div>
            </div>

            <!-- 5. Betroffenenrechte -->
            <div class="mnc-legal-pane" data-mnc-lpane="rechte"<?= $activeTab === 'rechte' ? '' : ' hidden' ?>>
                <h2 class="mnc-legal-h2">Ihre Rechte nach der DSGVO</h2>
                <div class="mnc-legal-prose">
                    <p>Nach der Datenschutz-Grundverordnung (DSGVO) stehen Ihnen gegenüber dem Verantwortlichen folgende Rechte hinsichtlich der Sie betreffenden personenbezogenen Daten zu:</p>
                    <ul>
                        <li><strong>Auskunftsrecht (Art. 15 DSGVO):</strong> Sie haben das Recht, eine Bestätigung darüber zu verlangen, ob wir personenbezogene Daten von Ihnen verarbeiten, sowie Auskunft über diese Daten und eine Kopie zu erhalten.</li>
                        <li><strong>Recht auf Berichtigung (Art. 16 DSGVO):</strong> Sie können die unverzügliche Berichtigung unrichtiger oder Vervollständigung unvollständiger Daten verlangen.</li>
                        <li><strong>Recht auf Löschung (Art. 17 DSGVO):</strong> Sie können die Löschung Ihrer personenbezogenen Daten verlangen, sofern keine gesetzlichen Aufbewahrungspflichten entgegenstehen.</li>
                        <li><strong>Recht auf Einschränkung der Verarbeitung (Art. 18 DSGVO):</strong> Unter den gesetzlichen Voraussetzungen können Sie die Einschränkung der Verarbeitung Ihrer Daten verlangen.</li>
                        <li><strong>Recht auf Datenübertragbarkeit (Art. 20 DSGVO):</strong> Sie haben das Recht, die uns bereitgestellten Daten in einem strukturierten, gängigen und maschinenlesbaren Format zu erhalten.</li>
                        <li><strong>Widerspruchsrecht (Art. 21 DSGVO):</strong> Sie können der Verarbeitung Ihrer Daten, die auf Grundlage von Art. 6 Abs. 1 lit. f DSGVO (berechtigte Interessen) erfolgt, jederzeit aus Gründen Ihrer besonderen Situation widersprechen.</li>
                        <li><strong>Widerrufsrecht (Art. 7 Abs. 3 DSGVO):</strong> Eine einmal erteilte Einwilligung können Sie jederzeit mit Wirkung für die Zukunft widerrufen.</li>
                        <li><strong>Beschwerderecht bei einer Aufsichtsbehörde (Art. 77 DSGVO):</strong> Sie haben das Recht, sich bei einer Datenschutz-Aufsichtsbehörde zu beschweren, wenn Sie der Ansicht sind, dass die Verarbeitung Ihrer personenbezogenen Daten gegen die DSGVO verstößt.</li>
                    </ul>
                    <p>Zur Ausübung Ihrer Rechte genügt eine formlose Mitteilung per E-Mail an <strong><a href="mailto:<?= $e($siteEmail) ?>"><?= $e($siteEmail) ?></a></strong>.</p>
                </div>
            </div>

            <!-- 6. Wirksamkeit -->
            <div class="mnc-legal-pane" data-mnc-lpane="wirksamkeit"<?= $activeTab === 'wirksamkeit' ? '' : ' hidden' ?>>
                <h2 class="mnc-legal-h2">Rechtswirksamkeit &amp; Änderungen</h2>
                <div class="mnc-legal-prose">
                    <p>Diese Nutzungs- und Datenschutzhinweise sind Bestandteil des Internetangebotes von <?= $e($siteName) ?>. Sofern Teile oder einzelne Formulierungen dieses Textes der geltenden Rechtslage nicht, nicht mehr oder nicht vollständig entsprechen sollten, bleiben die übrigen Teile des Dokumentes in ihrem Inhalt und ihrer Gültigkeit davon unberührt.</p>
                    <p>Wir behalten uns vor, diese Hinweise bei technischen Änderungen, neuen Funktionen oder geänderten rechtlichen Anforderungen anzupassen. Es gilt jeweils die aktuell auf dieser Webseite veröffentlichte Fassung.</p>
                </div>
            </div>
        </div>
    </section>

    <script>
    (function(){
        var tabs = document.querySelectorAll('[data-mnc-ltab]');
        var panes = document.querySelectorAll('[data-mnc-lpane]');
        if (!tabs.length || !panes.length) return;
        function activate(key) {
            tabs.forEach(function(b){ b.classList.toggle('is-active', b.getAttribute('data-mnc-ltab') === key); });
            panes.forEach(function(p){ p.hidden = (p.getAttribute('data-mnc-lpane') !== key); });
        }
        tabs.forEach(function(btn){
            btn.addEventListener('click', function(){
                var k = btn.getAttribute('data-mnc-ltab');
                if (k) {
                    activate(k);
                    try { history.replaceState(null, '', '#' + k); } catch(e){}
                }
            });
        });
        var h = (window.location.hash || '').replace(/^#/, '');
        if (h && document.querySelector('[data-mnc-lpane="' + h + '"]')) {
            activate(h);
        }
    })();
    </script>
<?php endif; ?>
