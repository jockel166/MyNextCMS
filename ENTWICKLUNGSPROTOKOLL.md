# Entwicklungsprotokoll – MyNextCMS 1.0

Dieses Protokoll hält **jeden einzelnen Entwicklungsschritt** von `MyNextCMS` chronologisch und lückenlos fest (Ziel, Architektur-Entscheidungen, erstellte/geänderte Dateien und Testergebnisse). Es dient sowohl als Arbeitsgrundlage zwischen Sessions als auch als transparenter Nachweis der **100 % eigenständigen Clean-Room-Entwicklung**.

## Chronologische Übersicht

| Schritt | Datum | Bereich / Meilenstein | PHP-Dateien | Tests |
|---|---|---|---:|---:|
| [001](#schritt-001--23122026-projektinitialisierung-namensprüfung-bauplan--terminal-skill) | 23.12.2026 | Projektinitialisierung, Namensprüfung, Bauplan & Skill | 0 | – |
| [002](#schritt-002--23122026-stufe-1--etappe-11--clean-room-core-fundament-db-schema-plugin-api--testsuite) | 23.12.2026 | Stufe 1.1: Core-Fundament, DB-Schema (19 Tab.), Plugin-API | 20 | 12/12 |
| [003](#schritt-003--23122026-stufe-1--etappe-12--web-installer-auth-rollenstatusfarben-rbac-gruppen--profilbereich) | 23.12.2026 | Stufe 1.2: Web-Installer, Auth, Statusfarben, RBAC & Profil | 45 | 19/19 |
| [004](#schritt-004--23122026-stufe-1--etappe-13--2-spalten-acp-dashboard-konfiguration-captchaanti-spam-infomailer-backup--1-klick-plugin-manager) | 23.12.2026 | Stufe 1.3: 2-Spalten-ACP, SMTP, Captcha, Wartung, Backup & Plugin-Manager | 73 | 25/25 |
| [005](#schritt-005--23122026-stufe-1--etappe-14-mvp-abschluss--inhalte-faq-kontakt-sitemaprss-3-ebenen-dropdown-widgets--beide-themes-default--mynextgaming) | 23.12.2026 | Stufe 1.4 (MVP): Inhalte, FAQ, Kontakt, Sitemap/RSS, Themes & Doku | 101 | 32/32 |
| [006](#schritt-006--23122026-stufe-2--etappe-21--eigenständiges-clean-room-forum-boards-themen-präfixe-ränge-umfragen-mod-tools-suche--wer-war-heute-online) | 23.12.2026 | Stufe 2.1: Forum (Boards, Präfixe, Ränge, Umfragen, Mod-Tools, Suche) | 112 | 36/36 |
| [007](#schritt-007--23122026-stufe-2--etappe-22--pn-center-anhänge--html5-sounds-gästebuch--portal-umfragen) | 23.12.2026 | Stufe 2.2: PN-Center (Anhänge & WebAudio), Gästebuch & Portal-Umfragen | 124 | 40/40 |
| [008](#schritt-008--23122026-stufe-2--etappe-23-abschluss-community-kern--bildergalerie-eventkalender--shoutbox) | 23.12.2026 | Stufe 2.3: Bildergalerie, Eventkalender (RSVP) & Shoutbox (37 Tab.) | 135 | 44/44 |
| [009](#schritt-009--23122026-stufe-3--etappe-31--erste-entkoppelte-1-klick-plugins-memberliste--squads-clan-squads--warplaner--clankasse-clan-wars-treasury) | 23.12.2026 | Stufe 3.1: Plugins `clan-squads` & `clan-wars-treasury` (0 Core-Patches) | 137 | 46/46 |
| [010](#schritt-010--23122026-stufe-3--etappe-32--1-klick-plugins-turniermanager-clan-tournaments--gameserver-viewer--cod-server-control-gameserver-control) | 23.12.2026 | Stufe 3.2: Plugins `clan-tournaments` & `gameserver-control` | 141 | 48/48 |
| [011](#schritt-011--23122026-stufe-3--etappe-33-abschluss-gaming---clan-plugins--ts3-discord-viewer-video-library-donation-bar-usermap-osm--user-awards) | 23.12.2026 | Stufe 3.3: 5 weitere Plugins (`voice`, `video`, `donation`, `usermap`, `awards`) | 146 | 51/51 |
| [012](#schritt-012--23122026-stufe-4-abschluss-der-gesamt-roadmap--clean-room-daten-migrationsassistent-legacy-importer) | 23.12.2026 | Stufe 4: Clean-Room Migrationsassistent (`legacy-importer`) | 148 | 52/52 |
| [013](#schritt-013--23122026-ausbau-paket-1--e-sport-portal-optik-header-bannerlogo-upload-globale-suche--echte-live-seitenboxen) | 23.12.2026 | Ausbau-Paket 1: Live-Widgets, Portalsuche, Banner-Upload & URL-Hotfix | 151 | 53/53 |
| [014](#schritt-014--23122026-ausbau-paket-2--bbcode-pro-smilies-tabellen-2-klick-youtube-foren-anhängemelden--profil-aktivitäts-feed) | 23.12.2026 | Ausbau-Paket 2: BBCode-Pro, Foren-Anhänge/Melden, Profil-Feed & Cache-Busting | 151 | 54/54 |
| [015](#schritt-015--23122026-klassisches-3-spalten-grundpaket-portal-design-live-design-switcher-newsflash--core-zip) | 23.12.2026 | Klassisches 3-Spalten-Grundpaket, Live-Design-Switcher & Core-/Komplett-ZIP | 151 | 55/55 |
| [016](#schritt-016--23122026-phase-1--weblinks-einreichungen-bewertungen-druckansicht-zusatz-boxen--schema-upgrade) | 23.12.2026 | Phase 1: Weblinks, Einreichungen, 1–5-Sterne, Defekt-Melden, Druckansicht & Auto-Schema | 158 | 57/57 |
| [017](#schritt-017--23122026-phase-2--eigene-profilfelder-profil-gästebuch-team-seite-geburtstage--zuletzt-online) | 23.12.2026 | Phase 2: Profilfelder, Profil-Gästebuch + PN, Team-Seite, Geburtstage & Zuletzt-online | 161 | 59/59 |
| [018](#schritt-018--23122026-phase-3--forum-komplettparität-bedankomat-multi-quote-hilfe-seite--acp-smilies) | 23.12.2026 | Phase 3: Foren-Ankündigungen, Favoriten/Abos, Erledigt, Bedankomat, Top-Poster, Hilfe & ACP-Smilies | 167 | 61/61 |
| [019](#schritt-019--23122026-phase-4--acp-style-studio-komfort-navigationwidgets--medien-avatar-manager) | 23.12.2026 | Phase 4: Style- & Design-Studio (0 eval), Komfort-Navigation/Widgets & Medien-/Avatar-Manager | 171 | 63/63 |
| [020](#schritt-020--23122026-phase-5--dsgvo-besucherstatistik-banner-manager-archiv-weiterempfehlen--benutzer-bereinigung) | 23.12.2026 | Phase 5: DSGVO-Besucherstatistik, Banner-Manager, Inhalts-Archiv, Suggest & Benutzer-Bereinigung | 178 | 65/65 |
| [021](#schritt-021--23122026-phase-6--release-100-routen-audit-installationsanleitung--separate-addon-zips) | 23.12.2026 | Phase 6 (Release 1.0.0): Vollständiges Frontend-/ACP-/Live-Audit, Doku & alle Release-/Addon-ZIPs | 178 | 66/66 |
| [022](#schritt-022--23122026-11-feinschliff--content-wrapper-unterkategorien-startseiten-modul-config-plugin-zip-upload--3-widgets) | 23.12.2026 | 1:1-Feinschliff: Wrapper (DSGVO 2-Klick), Unterkategorien, Startseiten-/Modul-Config, ZIP-Upload & 3 Widgets | 186 | 67/67 |
| [023](#schritt-023--23122026-ux-redesign--kompaktes-akkordeon-acp-bunte-duotone-svg-icons--persönlicher-bereich) | 23.12.2026 | UX-Redesign: Kompaktes Akkordeon-ACP (13px), bunte Duotone-SVG-Icons & präsenter Persönlicher Bereich | 186 | 67/67 |
| [024](#schritt-024--23122026-vollparität--7-tab-persönlicher-bereich-acp-template-manager-teaser-slider--detail-konfiguration) | 23.12.2026 | Vollparität: 7-Tab Persönlicher Bereich, Avatar-Galerie, Blockliste, Template-Manager (0 eval), Teaser-Slider & Detail-Config | 190 | 68/68 |
| [025](#schritt-025--23122026-acp-konfigurations-ux--2-spalten-einstellungszeilen-kippschalter-einheiten-felder--topbar-kontrast) | 23.12.2026 | ACP-Konfigurations-UX: 2-Spalten-Zeilen mit Erklärtext, Kippschaltern, Einheiten-Badges & Topbar-Kontrast | 190 | 68/68 |
| [026](#schritt-026--23122026-externe-quellenangabe-für-inhalte-source_name--source_url) | 23.12.2026 | Externe Quellenangabe (Name + Link, z. B. `Quelle: callofduty.com`) im Inhalts-Editor, Frontend & Druckansicht | 190 | 68/68 |
| [027](#schritt-027--23122026-profi-bbcode-editor-box-mit-2-zeiliger-bunter-icon-toolbar-farbpalette-live-vorschau--smilies-panel) | 23.12.2026 | Profi-BBCode-Editor-Box (2-zeilige bunte Icon-Toolbar, Farbpalette, Live-Vorschau & Smilies-Panel unter Textarea) | 190 | 68/68 |
| [028](#schritt-028--23122026-redesign-persönlicher-bereich--benutzerprofil-im-pill-tab--hero-header-stil) | 23.12.2026 | Redesign Persönlicher Bereich & Benutzerprofil (Pill-Tabs, Hero-Header, 2-Spalten-Raster & Avatar/Foto-Box) | 190 | 68/68 |
| [029](#schritt-029--23122026-persönlicher-bereich-startseite-dashboard-hero-4-kpi-karten-schnellzugriffstabelle--medienfreunde-sidebar) | 23.12.2026 | Persönlicher Bereich Startseite: Willkommens-Hero, 4 KPI-Karten, Bereich/Schnellzugriff-Tabelle & Medien/Freunde-Sidebar | 190 | 68/68 |
| [030](#schritt-030--23122026-mynextgaming-portal-theme-20-komplette-frontend-übernahme-im-clean-room-verfahren) | 23.12.2026 | MyNextGaming Portal-Theme 2.0 (Top-Login, Laufband-Ticker, Hintergrundbild, Hell/Dunkel) | 188 | 69/69 |
| [031](#schritt-031--24122026-paket-1--grundpaket-acp-11-0-kürzungen) | 24.12.2026 | Paket 1: Grundpaket-ACP 1:1 (10 Gruppen + AddOns, 8-Zähler-Schnellfinder, 20 Config-Punkte, Voll-Benutzerverwaltung, Forum-Info/-Polls, Sysinfo & Cleanup) | 192 | 71/71 |
| [032](#schritt-032--24122026-paket-2--grundpaket-frontend-11-neutrale-farbdesigns-layout-hooks--theme-paket-abtrennung) | 24.12.2026 | Paket 2: Grundpaket-Frontend, 11 neutrale Farbdesigns, 4 Layout-Hooks (`before_header`/`after_header`/`before_portal`/`after_footer`) & separates Theme-Paket `mynextgamingV3` | 192 | 72/72 |
| [033](#schritt-033--24122026-paket-3--7-eigenständige-1-klick-addons--gesamt-17-addon-zips) | 24.12.2026 | Paket 3: 7 eigenständige 1-Klick-Addons (`top-login-bar`, `dropdown-menu`, `site-ticker`, `link-us`, `shoutbox`, `gallery`, `calendar`) → **17 Addon-ZIPs** | 199 | 73/73 |
| [034](#schritt-034--24122026-paket-4--live-deploy-schema-upgrade--abnahme-auf-httpmynextcmsde) | 24.12.2026 | Paket 4 (Abschluss 4-Paket-Plan): Live-Deploy auf `http://mynextcms.de/` (Grundpaket-Demo + 11 Farbdesigns + 17 1-Klick-Addons, 21/21 HTTP 200 OK) | 199 | 73/73 |
| [035](#schritt-035--24122026-11-feinschliff-nach-live-vergleich-acp-topbar-schnellfinder-suche-alle-einstellungen-avatarefotos-messenger-cleanup--ip-bannliste) | 24.12.2026 | 1:1-Feinschliff nach Live-Vergleich: ACP-Topbar (PN+Datum), Schnellfinder-Suche, Alle Einstellungen, Avatare/Fotos, Messenger-Cleanup, IP-Bannliste & News-Teaserbilder | 202 | 74/74 |

---

## Schritt 001 – 23.12.2026: Projektinitialisierung, Namensprüfung, Bauplan & Terminal-Skill

### Ziel
Grundsteinlegung für das vollständig eigene, urheberrechtlich unabhängige PHP-8.5-Community-CMS **MyNextCMS** (Strategie B + C: universeller Community-Kern mit vertrauter ACP-Struktur, echtem 1-Klick-Plugin-System und 1:1 `mynextgaming.de`-Theme als Praxistest).

### Getroffene Entscheidungen
1. **Projektname:** **`MyNextCMS`** (Präfix `mnc_`, Namespace `MyNextCMS\`). Per Websuche auf Kollisionen geprüft (0 Treffer für `MyNextCMS`, `mynextcms.de`, `mynextcms.com`; über 20 andere Kandidaten wegen bestehender IT-/CMS-Überschneidungen aussortiert).
2. **Strikte Projekt-Trennung:** Eigener Projektordner `C:\Users\Andreas\Desktop\MyNextCMS\`, vollständig getrennt vom bestehenden PHPKIT-Projekt.
3. **Clean-Room-Prinzip:** 0 Zeilen, 0 Templates, 0 Sprachdateien und 0 Grafiken aus PHPKIT. Freie MIT-SVG-Icons, reines PHP 8.5 ohne Composer-/Node.js-Zwang (FTP-ready), PDO mit 100 % Prepared Statements (`InnoDB`, `utf8mb4`), JSON statt `serialize()`.
4. **Dauerhaftes Terminal-Startwort:** **`projekt mynextcms`** (oder kurz **`mynextcms`**) über eigenen globalen Antigravity-Skill `mynextcms-dev` hinterlegt.

### Erstellte Dateien
- `C:\Users\Andreas\.gemini\config\skills\mynextcms-dev\SKILL.md` (Globaler Projekt-Skill & Workflow-Regeln)
- `C:\Users\Andreas\Desktop\MyNextCMS\ARCHITEKTURPLAN.md` (Architektur-, DB-, ACP-, Theme-, Plugin- & Stufenplan)
- `C:\Users\Andreas\Desktop\MyNextCMS\PROJEKTSTATUS.md` (Zentraler Status & Modul-Checkliste)
- `C:\Users\Andreas\Desktop\MyNextCMS\ENTWICKLUNGSPROTOKOLL.md` (Dieses lückenlose Schritt-für-Schritt-Protokoll)

### Verifikation
- Initiale Dokumentations- und Skill-Struktur erfolgreich angelegt; noch kein PHP-Code vorhanden.

### Nächster Schritt
- **Schritt 002 (Stufe 1 / Etappe 1.1):** Anlegen des Clean-Room-Core-Fundaments (`upload_files/app/Core/*`, DB-Schema `mnc_*`, Security, View-Engine, EventBus, PluginManager, MIT-SVG-Icons & erste PHP-8.5-Testsuite).

---

## Schritt 002 – 23.12.2026: Stufe 1 / Etappe 1.1 – Clean-Room Core-Fundament, DB-Schema, Plugin-API & Testsuite

### Ziel
Aufbau des vollständigen, eigenständigen PHP-8.5-Kerns von **MyNextCMS 1.0** (Zero-Dependency, `declare(strict_types=1);`, PDO + Prepared Statements, JSON-Config, Argon2id/CSRF/Rate-Limit, eval-freie View-Engine, entkoppelte Plugin-API, lokale MIT-SVG-Icons, Apache-2.4-Schutz & automatisierte Testsuite).

### Getroffene Architektur-Entscheidungen
1. **PSR-4-Autoloader (`MyNextCMS\Core\Autoloader`):** Lädt `MyNextCMS\*` aus `upload_files/app/` und dynamische Plugin-Namespaces `MyNextCMS\Plugins\<StudlySlug>\*` ohne Composer.
2. **PDO-Layer (`Database`) & Schema (`Schema`):** 19 normalisierte `InnoDB` / `utf8mb4_unicode_ci`-Tabellen mit Präfix- und Identifier-Validation (`mnc_*`). Konfigurationswerte werden typsicher als Skalar/JSON gespeichert (kein PHP-`serialize()`).
3. **Sicherheit (`Security`, `Session`, `Response`):** `Argon2id`/`Bcrypt`-Passwort-Hashing inkl. optionalem Migrations-Rehash für importierte Legacy-MD5-Hashes, CSRF-Token-Rotation inkl. Vorgänger-Token für Zweit-Tabs, automatische CSRF-Injektion in POST-Formulare, XSS-Escape, URL- & Dateinamen-Filter, DSGVO-konformes SHA-256-IP-Rate-Limit und Apache-2.4-`.htaccess`-Ausführungssperren.
4. **Entkoppelte Plugin-API (`EventBus`, `PluginInterface`, `PluginManager`):** Plugins in `upload_files/plugins/<slug>/` registrieren Routen, ACP-Menüeinträge, Widgets, Profil-Tabs, Gruppenrechte und Hooks ohne eine einzige Core-Datei zu verändern.
5. **Freie MIT-SVG-Icons (`Services\Icons`):** 27 gestochen scharfe lokale Vektor-Icons (Lucide-Stil, 0 externe CDNs, 0 Alt-Grafiken).

### Erstellte Dateien (25 Dateien)
- `upload_files/app/bootstrap.php`
- `upload_files/app/Core/Version.php`
- `upload_files/app/Core/Autoloader.php`
- `upload_files/app/Core/Config.php`
- `upload_files/app/Core/Database.php`
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Core/Request.php`
- `upload_files/app/Core/Response.php`
- `upload_files/app/Core/Session.php`
- `upload_files/app/Core/Security.php`
- `upload_files/app/Core/Router.php`
- `upload_files/app/Core/View.php`
- `upload_files/app/Core/EventBus.php`
- `upload_files/app/Core/PluginInterface.php`
- `upload_files/app/Core/PluginManager.php`
- `upload_files/app/Core/Translator.php`
- `upload_files/app/Services/Icons.php`
- `upload_files/app/Lang/de/core.php`
- `upload_files/config/config.example.php`
- `upload_files/.htaccess`, `upload_files/app/.htaccess`, `upload_files/config/.htaccess`, `upload_files/storage/.htaccess`, `upload_files/uploads/.htaccess`
- `tests/run_tests.php`

### Verifikation
- **PHP-8.5-Lint:** **20/20** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **12/12 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room (0 Fremd-Altlasten)**.

### Nächster Schritt
- **Schritt 003 (Stufe 1 / Etappe 1.2):** Web-Installer (`upload_files/install.php`), Auth-Service & Rollen/Statusfarben (`StatusColors`, `Auth`), Benutzergruppen-RBAC, Login/Registrierung/Logout/Passwort-Reset sowie Profil & Persönlicher Bereich + Erweiterung der Testsuite.

---

## Schritt 003 – 23.12.2026: Stufe 1 / Etappe 1.2 – Web-Installer, Auth, Rollen/Statusfarben, RBAC-Gruppen & Profilbereich

### Ziel
Umsetzung des geführten Web-Installers (`install.php`), der vollständigen Benutzer-Authentifizierung (E-Mail-Login, Registrierung mit Double-Opt-In, Passwort-Reset, E-Mail-Änderung), des dynamischen Rollen-/Statusfarben-Systems, der feingranularen Benutzergruppen (RBAC), des Zero-Dependency-Mailers (PHP mail + natives SMTP), des sicheren GD-Bilduploaders sowie von Mitgliederliste, öffentlichem Profil und Persönlichem Bereich.

### Getroffene Architektur-Entscheidungen
1. **Rollen & dynamische Statusfarben (`Models\Role`, `Services\StatusColors`):** Rollen-Hierarchie (`level`) und 6-stellige Hex-Farben werden zentral aus `mnc_roles` geladen (inkl. Zonensteuerung `body`/`left`/`right`, automatischem `--mnc-role-*`-CSS-Variablen-Export und unentziehbarer Priorität für `is_main_admin`).
2. **Benutzergruppen & RBAC (`Models\Group`, `Core\Permissions`):** Vereinigung von Rollen-Basisrechten mit JSON-basierten Gruppenrechten (`mnc_groups.permissions_json`), Unterstützung für Bereichs-Wildcards (`content.*`) sowie nahtlose Integration von Plugin-Berechtigungen über `PluginManager::permissions()`.
3. **Auth & Sicherheit (`Core\Auth`, `Core\App`, `Services\Mailer`):** Zentraler CSRF-Guard für alle POST-Anfragen im Kernel, E-Mail-Login mit transparentem Argon2id/Bcrypt-Rehash für importierte Legacy-Hashes, IP-Rate-Limiting, Honeypot, Double-Opt-In-Aktivierung, zeitbegrenzter Passwort-Reset ohne Account-Enumeration, E-Mail-Wechsel-Bestätigung, Session-Tracking (`mnc_sessions`) und Audit-Log (`mnc_audit_log`). Der `Mailer` unterstützt `php`, natives `smtp` (`STARTTLS`/`SMTPS`/`AUTH LOGIN`) und `memory` für automatisierte Tests.
4. **Sicherer Bildupload (`Services\ImageUploader`):** Strikt PHP-8.5-deprecation-frei (ohne `imagedestroy()` / `finfo_close()`), validiert MIME via `finfo` + `getimagesize()`, skaliert und re-kodiert Bilder per GD (Neutralisierung von EXIF-/Polyglot-Payloads).
5. **Geführter 4-Schritte-Web-Installer (`install.php`, `Services\Installer`):** Systemprüfung, Live-DB-Test, Seiten- & Hauptadmin-Einrichtung, Schema-/Gruppen-/Navigations-Seed, atomare `config/config.php`-Erzeugung mit 64-Hex-`app_secret` sowie harte 403-Sperre nach abgeschlossener Installation.

### Erstellte / geänderte Dateien (26 Dateien)
- `upload_files/app/Models/Role.php`
- `upload_files/app/Models/Group.php`
- `upload_files/app/Models/User.php`
- `upload_files/app/Services/StatusColors.php`
- `upload_files/app/Services/Mailer.php`
- `upload_files/app/Services/ImageUploader.php`
- `upload_files/app/Services/Installer.php`
- `upload_files/app/Core/Permissions.php`
- `upload_files/app/Core/Auth.php`
- `upload_files/app/Core/App.php`
- `upload_files/app/Controllers/AuthController.php`
- `upload_files/app/Controllers/ProfileController.php`
- `upload_files/app/Lang/de/auth.php`
- `upload_files/index.php`
- `upload_files/install.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/views/layout.php`
- `upload_files/themes/default/views/home.php`
- `upload_files/themes/default/views/errors/error.php`
- `upload_files/themes/default/views/auth/login.php`
- `upload_files/themes/default/views/auth/register.php`
- `upload_files/themes/default/views/auth/forgot_password.php`
- `upload_files/themes/default/views/auth/reset_password.php`
- `upload_files/themes/default/views/profile/show.php`
- `upload_files/themes/default/views/profile/members.php`
- `upload_files/themes/default/views/profile/account.php`
- `tests/run_tests.php` *(erweitert auf 19 Tests inkl. echter PDO-SQLite-End-to-End- & GD-Tests)*

### Verifikation
- **PHP-8.5-Lint:** **45/45** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **19/19 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 004 (Stufe 1 / Etappe 1.3):** Vertrautes 2-Spalten-ACP (`upload_files/admin/index.php`), Dashboard, komplette Konfiguration (SMTP-Mailer + Testmail, Captcha/Anti-Spam, Wartungs-/Modul-Servicemodus, Impressum/Datenschutz 2026), Benutzer-/Rollen-/Statusfarben-/Gruppen-Verwaltung, Infomailer, DB-Backup & Cleanup.

---

## Schritt 004 – 23.12.2026: Stufe 1 / Etappe 1.3 – 2-Spalten-ACP, Dashboard, Konfiguration, Captcha/Anti-Spam, Infomailer, Backup & 1-Klick-Plugin-Manager

### Ziel
Aufbau des vertrauten, mobil bedienbaren 2-Spalten-Administrationsbereichs (ACP) im modernen Smaragd-Stil inkl. Dashboard, Benutzer-/Rollen-/Statusfarben-/RBAC-Gruppenverwaltung, kompletter Systemkonfiguration (SMTP-Mailer + 1-Klick-Testmail, Multi-Provider-Captcha & Anti-Spam, globaler Wartungs- & Modul-Servicemodus mit HTTP 503, Impressum/Datenschutz 2026 & Social Media), Infomailer, Zero-Dependency-SQL-Backup & Cleanup sowie 1-Klick-Plugin-Manager.

### Getroffene Architektur-Entscheidungen
1. **2-Spalten-ACP-Kernel (`Core\AdminApp`, `admin/index.php`, `acp.css`, `acp.js`):** Klappbare linke Navigationsgruppen mit `localStorage`-Persistenz, mobiler Drawer, automatisches Einhängen aktiver Plugin-Menüeinträge über `PluginManager::adminMenuItems()`, striktes `acp.access`-Gate, zentraler CSRF-Schutz auf allen POST-Aktionen und lückenloses Audit-Logging.
2. **Multi-Provider-Captcha & Anti-Spam (`Services\Captcha`):** Lokales DSGVO-konformes GD-PNG-Captcha (0 externe CDNs, PHP-8.5-deprecation-frei) plus Cloudflare Turnstile & Google reCAPTCHA v2, ergänzt um signierten Zeitstempel-/Honeypot-FormGuard und konfigurierbaren Wortfilter.
3. **Wartungs- & Modul-Servicemodus (`Core\App`, `Admin\ConfigController`):** Globaler Wartungsmodus (HTTP 503 + `Retry-After`) sowie gezielter Modul-Servicemodus für einzelne Routen (`service_mode_routes` als JSON), während Administratoren jederzeit vollen Zugriff behalten.
4. **Zero-Dependency Backup & Cleanup (`Services\BackupService`, `Admin\MaintenanceController`):** Reiner PDO-SQL-Dump-Generator (`.sql` & `.sql.gz`, MySQL/MariaDB- & SQLite-kompatibel), Path-Traversal-geschützter Download, Bereinigung abgelaufener Sessions, alter Audit-Logs, unaktivierter Konten, Rate-Limit- & Cache-Dateien sowie Systemdiagnose.
5. **1-Klick-Plugin-Manager (`Admin\PluginsController`):** Entdeckt Plugins unter `plugins/<slug>/`, führt `install()` / `uninstall()` aus und verwaltet den Aktivstatus in `mnc_plugins` ohne Core-Patches. `Config::save()` wurde zudem treiberneutral (Standard-SQL) gestaltet.

### Erstellte / geänderte Dateien (30 Dateien)
- `upload_files/admin/index.php`
- `upload_files/app/Core/AdminApp.php`
- `upload_files/app/Core/App.php` *(Wartungs- & Modul-Servicemodus, Captcha-Service)*
- `upload_files/app/Core/Config.php` *(treiberneutrales `save()`)*
- `upload_files/app/Controllers/ProfileController.php` *(Plugin-Tab-Callback-Abgleich)*
- `upload_files/app/Services/Captcha.php`
- `upload_files/app/Services/BackupService.php`
- `upload_files/app/Admin/DashboardController.php`
- `upload_files/app/Admin/UsersController.php`
- `upload_files/app/Admin/ConfigController.php`
- `upload_files/app/Admin/InfomailerController.php`
- `upload_files/app/Admin/MaintenanceController.php`
- `upload_files/app/Admin/PluginsController.php`
- `upload_files/app/Lang/de/acp.php`
- `upload_files/assets/css/acp.css`
- `upload_files/assets/js/acp.js`
- `upload_files/themes/default/views/errors/maintenance.php`
- `upload_files/app/Admin/views/layout.php`, `dashboard.php`, `error.php`
- `upload_files/app/Admin/views/users/index.php`, `edit.php`, `roles.php`, `groups.php`
- `upload_files/app/Admin/views/config/general.php`, `mailer.php`, `security.php`, `maintenance.php`, `legal.php`
- `upload_files/app/Admin/views/misc/infomailer.php`, `backup.php`, `systeminfo.php`
- `upload_files/app/Admin/views/plugins/index.php`
- `tests/run_tests.php` *(erweitert auf 25 End-to-End-Tests)*

### Verifikation
- **PHP-8.5-Lint:** **73/73** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **25/25 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 005 (Stufe 1 / Etappe 1.4):** Inhalte (News, Artikel, Statische Seiten, Downloads, Kategorien, Kommentare, BBCode-Editor, Anhänge/Lightbox), FAQ, Kontakt, Rechtliches-Frontend (Impressum/Datenschutz/Regeln), Sitemap (HTML + XML), RSS, 3-Ebenen-Dropdown & Widgets sowie beide Themes (`default` mit 6 Farb-Presets + `mynextgaming` 1:1 3-Spalten-Portal Dunkel/Hell).

---

## Schritt 005 – 23.12.2026: Stufe 1 / Etappe 1.4 (MVP-Abschluss) – Inhalte, FAQ, Kontakt, Sitemap/RSS, 3-Ebenen-Dropdown, Widgets & beide Themes (`default` + `mynextgaming`)

### Ziel
Vollständiger Abschluss von **Stufe 1 (Basis-CMS MVP)**: Inhaltsmodule (News, Artikel, Statische Seiten, Downloads, Kategorien, Kommentare, XSS-sicherer BBCode-Parser + Editor, Dateianhänge mit Lightbox), FAQ, DSGVO-Kontaktformular, Rechtliches-Frontend, HTML-/XML-Sitemap, RSS-2.0-Feed, 3-Ebenen-Dropdown & Widget-Engine, vollständige ACP-Verwaltung aller Bereiche, beide Clean-Room-Themes (`default` mit 6 Farb-Presets & `mynextgaming` 1:1 3-Spalten-Portal Dunkel/Hell) sowie `INSTALLATIONSANLEITUNG.htm`.

### Getroffene Architektur-Entscheidungen
1. **XSS-sicherer BBCode-Parser & Vanilla-JS-Editor (`Services\Bbcode`, `assets/js/editor.js`):** Escaped vorab sämtliches HTML, extrahiert `[code]`-Blöcke geschützt und wandelt nur validierte Tags (`[b]`, `[i]`, `[u]`, `[s]`, `[h2]`, `[h3]`, `[quote]`, `[spoiler]`, `[list]`, `[url]`, `[img]` mit Lightbox, `[color]`) mittels `Security::sanitizeUrl()` um.
2. **Inhalte, Kommentare & sichere Uploads (`Models\Content`, `Models\Comment`, `Services\AttachmentUploader`, `Services\Pagination`):** Einheitliches Inhaltsmodell mit automatischer Umlaut-Slug-Generierung, Rollen-Sichtbarkeit (`min_role`), geschütztem Dateidownload inkl. optionaler Nutzungsbedingungen (`require_dl_terms`), Whitelist-MIME-Prüfung (blockiert `.php`/Skripte strikt) und Wortfilter-geschützter Kommentarfunktion.
3. **3-Ebenen-Navigation & Widget-Engine (`Models\Navigation`, `Services\WidgetRenderer`):** Rekursiver 3-Ebenen-Menübaum mit Rollenfilterung sowie zonenspezifische Seitenboxen (`left`, `right`, `top`, `bottom`) inkl. Core-Widgets (`login_box`, `latest_news`, `latest_downloads`, `who_is_online`, `social_links`, `custom_text`) und dynamischer Plugin-Widgets mit Zonen-Statusfarben.
4. **Zwei vollständige Clean-Room-Themes (0 CDNs):**
   - `default`: 6 Farb-Presets (`emerald`, `ocean`, `slate`, `amber`, `crimson`, `violet`) über `data-preset` und `--mnc-*`-Variablen, 3-Ebenen-Dropdown, optionale Sidebar & Lightbox (`assets/js/app.js`).
   - `mynextgaming`: 1:1 **3-Spalten-Portal-Layout** (Header-Banner, 3-Ebenen-Dropdown, linke/rechte Widget-Spalten, Hauptbereich, Bottom-Widgets, Footer) im Smaragd-E-Sport-Stil mit **Dunkel- & Hell-Modus** (`data-mode="dark|light"` + Client-Umschalter).
5. **SEO & Feeds (`Controllers\SiteController`):** HTML-Sitemap, standardkonforme XML-Sitemap (`sitemap-xml`), RSS-2.0-Feed (`rss`), FAQ mit Akkordeon/Suche, Kontaktformular (FormGuard + Captcha + Rate-Limit + Mailer) & Rechtliches-Seiten (`imprint`, `privacy`, `rules`).

### Erstellte / geänderte Dateien (35 Dateien)
- `upload_files/app/Services/Bbcode.php`, `Pagination.php`, `AttachmentUploader.php`, `WidgetRenderer.php`, `Installer.php` *(Navigation/Widget-Seeds)*
- `upload_files/app/Models/Content.php`, `Comment.php`, `Faq.php`, `Navigation.php`
- `upload_files/app/Controllers/ContentController.php`, `SiteController.php`
- `upload_files/app/Core/App.php`, `AdminApp.php`
- `upload_files/app/Admin/ContentAdminController.php`, `FaqAdminController.php`, `NavigationAdminController.php`
- `upload_files/app/Admin/views/layout.php`, `content/index.php`, `content/edit.php`, `content/categories.php`, `content/comments.php`, `faq/index.php`, `navigation/menus.php`, `navigation/widgets.php`
- `upload_files/assets/css/base.css`, `assets/js/editor.js`, `assets/js/app.js`
- `upload_files/themes/default/views/layout.php`, `home.php`, `content/list.php`, `content/show.php`, `content/page.php`, `site/faq.php`, `site/contact.php`, `site/legal.php`, `site/sitemap.php`
- `upload_files/themes/mynextgaming/theme.css`, `themes/mynextgaming/views/layout.php`
- `INSTALLATIONSANLEITUNG.htm`
- `tests/run_tests.php` *(erweitert auf 32 End-to-End-Tests)*

### Verifikation
- **PHP-8.5-Lint:** **101/101** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **32/32 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 006 (Stufe 2 – Community-Kern):** Start von Stufe 2 mit dem eigenständigen **Forum** (Kategorien/Boards, Themen, Beiträge, Präfixe, Forenränge, Umfragen, Mod-Tools, Suche, „Wer war online?“), danach PN-Center (inkl. Anhänge & HTML5-Sounds), Gästebuch, Umfragen, Bildergalerie, Eventkalender & Shoutbox.

---

## Schritt 006 – 23.12.2026: Stufe 2 / Etappe 2.1 – Eigenständiges Clean-Room Forum (Boards, Themen, Präfixe, Ränge, Umfragen, Mod-Tools, Suche & „Wer war heute online?“)

### Ziel
Aufbau des vollständigen, eigenständigen Community-Forums als ersten großen Baustein von **Stufe 2** – inklusive normalisiertem 8-Tabellen-Schema (`mnc_forum_*`), RBAC-Berechtigungen, dynamischen Statusfarben, Themen-Präfixen, automatischen Forenrängen nach Beitragszahl, Themen-Umfragen (Single-/Multi-Choice mit Doppelstimm-Schutz), Moderationswerkzeugen, Forensuche, „Wer war heute online?“ sowie kompletter ACP-Verwaltung.

### Getroffene Architektur-Entscheidungen
1. **8 normalisierte Forum-Tabellen (`Core\Schema`):** `mnc_forum_boards`, `mnc_forum_prefixes`, `mnc_forum_ranks`, `mnc_forum_topics`, `mnc_forum_posts`, `mnc_forum_polls`, `mnc_forum_poll_options`, `mnc_forum_poll_votes` (Gesamtschema nun **27 `InnoDB`/`utf8mb4`-Tabellen**) inkl. idempotentem Seed für Standard-Ränge, -Präfixe und Starter-Foren.
2. **RBAC- & Rollen-Integration (`Core\Permissions`, `Models\Forum`):** Neue Rechte `forum.post`, `forum.moderate` und `forum.manage` sowie board-spezifische Lese-/Schreibrollen (`min_role_read` / `min_role_post`). Gesperrte Boards/Themen lassen nur noch Moderatoren schreiben; die Forensuche filtert Treffer strikt nach Leserechten.
3. **Foren-Umfragen & Mod-Tools (`Controllers\ForumController`):** Optionale Umfragen direkt beim Erstellen eines Themas mit manipulationssicherer Stimmabgabe (`UNIQUE (poll_id, user_id, option_id)`), Zitat-/Bearbeitungsfunktion (eigener Beitrag oder Mod), Anpinnen, Schließen/Öffnen, Verschieben zwischen Boards inkl. automatischer Zähler-Neuberechnung sowie Löschen mit Audit-Log.
4. **ACP-Forenverwaltung (`Admin\ForumAdminController`, `Core\AdminApp`):** Neue ACP-Navigationsgruppe **Forum** mit den Ansichten `forum-boards` (Kategorien/Boards + Sperrschalter), `forum-prefixes` (Hex-Farb-Präfixe) und `forum-ranks` (Beitragsränge).

### Erstellte / geänderte Dateien (19 Dateien)
- `upload_files/app/Core/Schema.php` *(8 neue `mnc_forum_*`-Tabellen & Default-Seed)*
- `upload_files/app/Core/Permissions.php` *(`forum.post`, `forum.moderate`, `forum.manage`)*
- `upload_files/app/Core/App.php` *(7 Forum-Frontend-Routen)*
- `upload_files/app/Core/AdminApp.php` *(ACP-Gruppe „Forum“ + 3 Routen)*
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Models/Navigation.php` *(Standard-Menüpunkt „Forum“)*
- `upload_files/app/Admin/ConfigController.php` *(Modul-Servicemodus „forum“)*
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/app/Admin/ForumAdminController.php`
- `upload_files/app/Admin/views/forum/boards.php`, `prefixes.php`, `ranks.php`
- `upload_files/themes/default/views/forum/index.php`, `board.php`, `topic.php`, `new_topic.php`, `search.php`
- `upload_files/themes/default/views/layout.php`, `upload_files/themes/mynextgaming/views/layout.php`
- `upload_files/assets/css/base.css` *(Forum-, Präfix- & Umfrage-Styles)*
- `tests/run_tests.php` *(erweitert auf 36 End-to-End-Tests)*

### Verifikation
- **PHP-8.5-Lint:** **112/112** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **36/36 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 007 (Stufe 2 / Etappe 2.2):** **PN-Center** (Private Nachrichten: Posteingang, Postausgang, Konversationen, Dateianhänge, Ungelesen-Zähler, HTML5-WebAudio-Benachrichtigungstöne ohne externe Assets) + **Gästebuch** & eigenständige **Portal-Umfragen** (inkl. Widget & ACP-Verwaltung).

---

## Schritt 007 – 23.12.2026: Stufe 2 / Etappe 2.2 – PN-Center (Anhänge & HTML5-Sounds), Gästebuch & Portal-Umfragen

### Ziel
Umsetzung der drei zentralen Community-Module **PN-Center** (Private Nachrichten mit Posteingang/Postausgang, Dateianhängen, Live-Ungelesen-Badge & HTML5-WebAudio-Benachrichtigungstönen), **Gästebuch** (mit Anti-Spam, Wortfilter, Team-Antwort & ACP-Moderation) sowie eigenständigen **Portal-Umfragen** (inkl. Seitenbox-Widget `active_poll` & ACP-Verwaltung).

### Getroffene Architektur-Entscheidungen
1. **5 neue normalisierte Tabellen (`Core\Schema`):** `mnc_private_messages`, `mnc_guestbook_entries`, `mnc_polls`, `mnc_poll_options`, `mnc_poll_votes` (Gesamtschema nun **32 `InnoDB`/`utf8mb4`-Tabellen**). PN-Anhänge nutzen direkt die bestehende `mnc_attachments`-Tabelle (`scope = 'pm'`).
2. **Privatsphäre & Soft-Delete im PN-Center (`Models\PrivateMessage`, `Controllers\CommunityController`):** Strikte Besitzprüfung (`findForUser`: Dritte erhalten HTTP 404), beidseitiges Soft-Delete (`deleted_by_sender` / `deleted_by_recipient` – endgültige Löschung inkl. Anhängen erst, wenn beide Seiten gelöscht haben), direkter „PN senden“-Button im Benutzerprofil & Live-JSON-Endpunkt `pm-poll`.
3. **HTML5-WebAudio-Benachrichtigungstöne (`assets/js/app.js`):** Drei eigenständig über `AudioContext` synthetisierte Hinweistöne (0 externe Audio-Dateien/CDNs), gesteuert über die im Persönlichen Bereich gespeicherte Nutzerpräferenz (`pn_sound = 0..3`) und gekoppelt an den Live-Ungelesen-Badge in beiden Themes (`default` & `mynextgaming`).
4. **Gästebuch & Portal-Umfragen (`Models\Guestbook`, `Models\Poll`, `Admin\CommunityAdminController`):** Gäste-Einträge sind durch FormGuard + Captcha + Rate-Limit + Wortfilter geschützt; Portal-Umfragen verhindern Doppelabstimmungen per `user_id` und DSGVO-konformem SHA-256-`ip_hash` und lassen sich über das neue Core-Widget `active_poll` direkt in der Seitenleiste bedienen.

### Erstellte / geänderte Dateien (21 Dateien)
- `upload_files/app/Core/Schema.php` *(5 neue Tabellen, gesamt 32)*
- `upload_files/app/Core/Permissions.php` *(`pm.use`, `guestbook.moderate`, `polls.manage`)*
- `upload_files/app/Core/App.php`, `upload_files/app/Core/AdminApp.php`
- `upload_files/app/Models/PrivateMessage.php`, `Guestbook.php`, `Poll.php`, `Navigation.php`
- `upload_files/app/Services/WidgetRenderer.php` *(Widget `active_poll`)*
- `upload_files/app/Controllers/CommunityController.php`
- `upload_files/app/Admin/CommunityAdminController.php`, `ConfigController.php`
- `upload_files/app/Admin/views/community/guestbook.php`, `polls.php`
- `upload_files/themes/default/views/community/pm_list.php`, `pm_view.php`, `pm_compose.php`, `guestbook.php`, `polls.php`
- `upload_files/themes/default/views/layout.php`, `themes/mynextgaming/views/layout.php`, `themes/default/views/profile/show.php`
- `upload_files/assets/js/app.js` *(HTML5-WebAudio-PN-Sounds & Live-Badge)*
- `tests/run_tests.php` *(erweitert auf 40 End-to-End-Tests)*

### Verifikation
- **PHP-8.5-Lint:** **124/124** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **40/40 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 008 (Stufe 2 / Etappe 2.3 – Abschluss von Stufe 2 Community-Kern):** **Bildergalerie** (Alben, GD-Thumbnails, Lightbox & Kommentare), **Eventkalender** (Monats-/Listenansicht, Zu-/Absagen, Termine im ACP) & **Shoutbox** (Live-Widget + Archiv + Anti-Spam/Moderation).

---

## Schritt 008 – 23.12.2026: Stufe 2 / Etappe 2.3 (Abschluss Community-Kern) – Bildergalerie, Eventkalender & Shoutbox

### Ziel
Vollständiger Abschluss von **Stufe 2 (Community-Kern)** mit den drei Modulen **Bildergalerie** (Alben, automatische GD-Thumbnails, Lightbox & Kommentare), **Eventkalender** (Monatskalender-Grid, kommende Termine, RSVP-Zu-/Absagen & Widget `upcoming_events`) sowie **Shoutbox** (Live-Seitenbox-Widget `shoutbox`, Archiv, Wortfilter, Rate-Limit & Moderation).

### Getroffene Architektur-Entscheidungen
1. **5 neue normalisierte Tabellen (`Core\Schema`):** `mnc_gallery_albums`, `mnc_gallery_images`, `mnc_events`, `mnc_event_rsvps` (`UNIQUE (event_id, user_id)`), `mnc_shoutbox_messages` (Gesamtschema nun **37 `InnoDB`/`utf8mb4`-Tabellen**). Galerie-Kommentare nutzen das bestehende universelle `mnc_comments`-System (`scope = 'gallery'`).
2. **Bildergalerie (`Models\Gallery`, `Admin\CommunityExtraAdminController`):** Erzeugt beim Upload automatisch sowohl ein optimiertes Vollbild (max. 1600×1600) als auch ein kompaktes GD-Thumbnail (380×280, PHP-8.5-deprecation-frei), setzt das erste Bild automatisch als Album-Cover und bindet die bestehende Lightbox (`data-mnc-lightbox="1"`) sowie Bild-Kommentare ein.
3. **Eventkalender & RSVP (`Models\EventCalendar`, `Services\WidgetRenderer`):** Monatsansicht mit Vor-/Zurück-Navigation, Detailansicht mit BBCode-Beschreibung, Zu-/Vielleicht-/Absage-System inkl. Notiz und dynamischen Statusfarben in der Teilnehmerliste sowie neues Core-Widget `upcoming_events`.
4. **Shoutbox (`Models\Shoutbox`, `Services\WidgetRenderer`):** Kompaktes Live-Seitenbox-Widget `shoutbox` mit direktem Eingabeformular und Zonen-Statusfarben, vollständiges paginiertes Archiv (`route=shoutbox`), Wortfilter, IP-Rate-Limit sowie Einzel-Löschung & Komplett-Leerung im ACP.

### Erstellte / geänderte Dateien (19 Dateien)
- `upload_files/app/Core/Schema.php` *(5 neue Tabellen, gesamt 37)*
- `upload_files/app/Core/Permissions.php` *(`gallery.manage`, `calendar.manage`, `shoutbox.post`, `shoutbox.moderate`)*
- `upload_files/app/Core/App.php`, `upload_files/app/Core/AdminApp.php`
- `upload_files/app/Models/Gallery.php`, `EventCalendar.php`, `Shoutbox.php`, `Navigation.php`
- `upload_files/app/Services/WidgetRenderer.php` *(Widgets `shoutbox` & `upcoming_events`)*
- `upload_files/app/Controllers/CommunityExtraController.php`
- `upload_files/app/Admin/CommunityExtraAdminController.php`, `ConfigController.php`
- `upload_files/app/Admin/views/community/gallery.php`, `calendar.php`, `shoutbox.php`
- `upload_files/themes/default/views/community/gallery.php`, `calendar.php`, `shoutbox.php`
- `upload_files/assets/css/base.css` *(Galerie-, Kalender- & Shoutbox-Styles)*
- `tests/run_tests.php` *(erweitert auf 44 End-to-End-Tests)*

### Verifikation
- **PHP-8.5-Lint:** **135/135** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **44/44 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 009 (Stufe 3 – Gaming- & Clan-Plugins, 100 % entkoppelt unter `upload_files/plugins/<slug>/` ohne Core-Patches):** Start mit den ersten 1-Klick-Plugins **Memberliste & Squads** (`clan-squads`) sowie **Warplaner & Clankasse** (`clan-wars-treasury`).

---

## Schritt 009 – 23.12.2026: Stufe 3 / Etappe 3.1 – Erste entkoppelte 1-Klick-Plugins: Memberliste & Squads (`clan-squads`) & Warplaner & Clankasse (`clan-wars-treasury`)

### Ziel
Start von **Stufe 3 (Gaming- & Clan-Plugins)** mit den ersten beiden vollständig entkoppelten 1-Klick-Plugins unter `upload_files/plugins/<slug>/` – **ohne eine einzige Core-Datei zu patchen**!

### Getroffene Architektur-Entscheidungen
1. **0 Core-Patches:** Beide Plugins implementieren ausschließlich `MyNextCMS\Core\PluginInterface` (`boot`, `install`, `uninstall`), bringen ihre eigenen Datenbanktabellen (`mnc_plug_*`, MySQL-InnoDB & SQLite-kompatibel) mit und räumen diese bei `uninstall()` rückstandslos auf.
2. **Plugin 1 – `clan-squads` (Memberliste & Squads):** Registriert Frontend-Route `squads` (Squad-Karten mit dynamischen Statusfarben & Positionen), Profil-Tab `squads`, Widget `clan_squads_box`, RBAC-Recht `plugin.clan_squads` sowie ACP-Verwaltung `clan-squads`.
3. **Plugin 2 – `clan-wars-treasury` (Warplaner & Clankasse):** Registriert Frontend-Routen `wars` (Match-Bilanz W/D/L, Maps & Lineup-Zu-/Absagen per `war-lineup`) & `treasury` (rollen-geschützt ab `member`, Cent-genaue Buchhaltung `amount_cents` ohne Rundungsfehler), Widget `clan_wars_box`, RBAC-Rechte `plugin.clan_wars` & `plugin.clan_treasury` sowie zwei ACP-Bereiche (`clan-wars`, `clan-treasury`).

### Erstellte / geänderte Dateien (5 Dateien, 0 Core-Dateien geändert!)
- `upload_files/plugins/clan-squads/plugin.json`
- `upload_files/plugins/clan-squads/Plugin.php`
- `upload_files/plugins/clan-wars-treasury/plugin.json`
- `upload_files/plugins/clan-wars-treasury/Plugin.php`
- `tests/run_tests.php` *(erweitert auf 46 End-to-End-Tests inkl. 1-Klick-Install/Boot/ACP/Frontend/Uninstall)*

### Verifikation
- **PHP-8.5-Lint:** **137/137** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **46/46 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 010 (Stufe 3 / Etappe 3.2):** Weitere 1-Klick-Plugins unter `upload_files/plugins/<slug>/`: **Turniermanager** (`clan-tournaments`) sowie **Gameserver-Viewer & CoD Server-Control** (`gameserver-control` inkl. Ubuntu-Agent-API-Anbindung).

---

## Schritt 010 – 23.12.2026: Stufe 3 / Etappe 3.2 – 1-Klick-Plugins Turniermanager (`clan-tournaments`) & Gameserver-Viewer + CoD Server-Control (`gameserver-control`)

### Ziel
Ausbau von **Stufe 3 (Gaming- & Clan-Plugins)** um zwei weitere vollständig entkoppelte 1-Klick-Plugins unter `upload_files/plugins/<slug>/` mit **0 Core-Patches**: den **Turniermanager** (K.o.-Bracket & Liga-Modus) sowie den **Gameserver-Viewer & CoD Server-Control** inkl. Ubuntu-Agent-Anbindung.

### Getroffene Architektur-Entscheidungen
1. **0 Core-Patches & rückstandslose Deinstallation:** Beide Plugins implementieren `MyNextCMS\Core\PluginInterface`, legen ihre `mnc_plug_*`-Tabellen (MySQL-InnoDB & SQLite-kompatibel) bei `install()` an und entfernen sie bei `uninstall()` vollständig.
2. **Plugin 3 – `clan-tournaments` (Turniermanager):**
   - Tabellen: `mnc_plug_tournaments`, `mnc_plug_tournament_entries`, `mnc_plug_tournament_matches`.
   - Frontend-Routen `tournaments` (Übersicht, Detailansicht mit visuellem K.o.-Bracket oder Liga-Tabelle) & `tournament-join` (Anmeldung für eingeloggte Mitglieder), Seitenbox-Widget `clan_tournaments_box`, RBAC-Recht `plugin.clan_tournaments` sowie ACP-Verwaltung `clan-tournaments`.
   - Automatischer 1-Klick-Bracket-/Spielplan-Generator: füllt K.o.-Turniere auf die nächste Zweierpotenz auf, schiebt Freilose (BYE) automatisch in Runde 2 weiter, schreibt Match-Sieger bis zum Finale fort und ermittelt im Liga-Modus automatisch die Abschlusstabelle (3/1/0 Punkte + Differenz) samt Turniersieger.
3. **Plugin 4 – `gameserver-control` (Gameserver-Viewer & CoD Server-Control):**
   - Tabellen: `mnc_plug_gameservers`, `mnc_plug_gameserver_logs`.
   - Eigenständiger Zero-Dependency-UDP-Query-Client (`ServerQuery.php`) für Quake3/Call of Duty (`getstatus` inkl. Entfernung von `^0`–`^9`-Farbcodes & Spielerliste) und Valve Source (`A2S_INFO` inkl. Challenge-Response) mit 15s-Cache und sauberem Offline-Fallback.
   - Sicherer HTTP-JSON-API-Client (`AgentClient.php`) für den Ubuntu-Gameserver-Agenten: Allow-List (`status`, `start`, `stop`, `restart`, `rcon`), Authentifizierung via `X-Agent-Token` + `X-Agent-Timestamp` + `X-Agent-Signature` (HMAC-SHA256), keine hartcodierten Zugangsdaten, kein Token-Leak im Frontend, vollständiges Audit-Protokoll im ACP (`cod-control`) sowie PHP-8.5-konforme Header-Auswertung (`http_get_last_response_headers()`).

### Erstellte / geänderte Dateien (7 Dateien, 0 Core-Dateien geändert!)
- `upload_files/plugins/clan-tournaments/plugin.json`
- `upload_files/plugins/clan-tournaments/Plugin.php`
- `upload_files/plugins/gameserver-control/plugin.json`
- `upload_files/plugins/gameserver-control/ServerQuery.php`
- `upload_files/plugins/gameserver-control/AgentClient.php`
- `upload_files/plugins/gameserver-control/Plugin.php`
- `tests/run_tests.php` *(erweitert auf 48 End-to-End-Tests inkl. K.o.-Bracket/Freilos/Liga, Quake3/Source-Parser, Ubuntu-Agent-HMAC-Signatur & Audit-Log)*

### Verifikation
- **PHP-8.5-Lint:** **141/141** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **48/48 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 011 (Stufe 3 / Etappe 3.3 – Abschluss Gaming- & Clan-Plugins, 0 Core-Patches):** 1-Klick-Plugins **TeamSpeak 3 / Discord-Viewer** (`ts3-discord-viewer`), **Video-Mediathek** (`video-library`), **Spendenbarometer** (`donation-bar`), **Usermap (OpenStreetMap, DSGVO-konform)** (`usermap-osm`) & **User Awards** (`user-awards` inkl. Profil-Tab).

---

## Schritt 011 – 23.12.2026: Stufe 3 / Etappe 3.3 (Abschluss Gaming- & Clan-Plugins) – `ts3-discord-viewer`, `video-library`, `donation-bar`, `usermap-osm` & `user-awards`

### Ziel
Vollständiger Abschluss von **Stufe 3 (Gaming- & Clan-Plugins)** mit den letzten fünf vollständig entkoppelten 1-Klick-Plugins unter `upload_files/plugins/<slug>/` – insgesamt nun **9 eigenständige 1-Klick-Plugins bei 0 Core-Patches**!

### Getroffene Architektur-Entscheidungen
1. **Plugin 5 – `ts3-discord-viewer` (TeamSpeak 3 & Discord-Viewer):** Tabelle `mnc_plug_voice_servers`, TS3-ServerQuery-Parser (`parseTs3ServerInfo` inkl. TS3-Escaping) & serverseitiger DSGVO-konformer Discord-Widget-JSON-Parser (`parseDiscordWidgetJson`, 0 Tracking-Iframes), Frontend `voice`, Widget `voice_viewer_box`, ACP `voice-servers`.
2. **Plugin 6 – `video-library` (Video-Mediathek):** Tabelle `mnc_plug_videos`, strikter Quell-Parser (`parseVideoSource` für YouTube/Vimeo/Twitch/lokale `uploads/...mp4|webm`, Abwehr von `javascript:` & Path-Traversal), **DSGVO-2-Klick-Schutz** (kein automatisches Laden externer Iframes ohne explizites `load=1` via `youtube-nocookie.com`), Frontend `videos`, Widget `video_library_box`, ACP `video-library`.
3. **Plugin 7 – `donation-bar` (Spendenbarometer):** Tabelle `mnc_plug_donations` + Kampagnen-Config, Cent-genaue Berechnung (`amount_cents`), CSS-Fortschrittsbalken (`role="progressbar"`), zuverlässige Anonymisierung (`is_anonymous = 1` → „Anonym“ ohne Klartext-Leak), Frontend `donations`, Widget `donation_bar_box`, ACP `donation-bar`.
4. **Plugin 8 – `usermap-osm` (DSGVO-konforme OpenStreetMap-Usermap):** Tabelle `mnc_plug_usermap_pins`, freiwilliges Nutzer-Opt-In (`usermap-save`) mit strikter Koordinaten-Prüfung (`-90..90` / `-180..180`), lokale 640×360-SVG-Europakarte (0 externe CDNs) + direkter 2-Klick-Link zu OpenStreetMap pro Mitglied, Frontend `usermap`, Widget `usermap_osm_box`, ACP-Moderation `usermap-osm`.
5. **Plugin 9 – `user-awards` (User Awards & Hall of Fame):** Tabellen `mnc_plug_awards` & `mnc_plug_user_awards`, eigenes **Profil-Tab `awards`** direkt im Benutzerprofil, Hall of Fame (`awards`, optional nach `?user=ID` filterbar) mit dynamischen Statusfarben & MIT-SVG-Icons, Widget `user_awards_box` sowie ACP-Verwaltung & -Vergabe (`user-awards`).

### Erstellte / geänderte Dateien (11 Dateien, 0 Core-Dateien geändert!)
- `upload_files/plugins/ts3-discord-viewer/plugin.json`, `Plugin.php`
- `upload_files/plugins/video-library/plugin.json`, `Plugin.php`
- `upload_files/plugins/donation-bar/plugin.json`, `Plugin.php`
- `upload_files/plugins/usermap-osm/plugin.json`, `Plugin.php`
- `upload_files/plugins/user-awards/plugin.json`, `Plugin.php`
- `tests/run_tests.php` *(erweitert auf 51 End-to-End-Tests inkl. aller 5 Plugins, DSGVO-2-Klick-Schutz, Anonymisierung, Koordinaten-Validierung, Profil-Tab & rückstandsloser Deinstallation)*

### Verifikation
- **PHP-8.5-Lint:** **146/146** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **51/51 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 012 (Stufe 4 – Abschluss der Roadmap):** Eigenständiger, 100 % Clean-Room **Daten-Migrationsassistent** (als optionales 1-Klick-Plugin `legacy-importer` mit 0 Core-Patches) zum sicheren Import eigener Bestandsdaten (Benutzer inkl. MD5-Passworthash-Übernahme mit transparentem Argon2id-Rehash beim Login, News/Artikel/Downloads, Forum, Gästebuch & Kommentare) in die `mnc_*`-Tabellen – inkl. Vorschau/Dry-Run, Idempotenz-Schutz und End-to-End-Tests.

---

## Schritt 012 – 23.12.2026: Stufe 4 (Abschluss der Gesamt-Roadmap) – Clean-Room Daten-Migrationsassistent (`legacy-importer`)

### Ziel
Abschluss von **Stufe 4 (Migrationsassistent)** und damit der gesamten Roadmap von **MyNextCMS 1.0**: Ein vollständig entkoppeltes, 100 % Clean-Room 1-Klick-Plugin (`upload_files/plugins/legacy-importer/`, **0 Core-Patches**), mit dem Administratoren eigene Bestandsdaten sicher in die `mnc_*`-Tabellen übernehmen können.

### Getroffene Architektur-Entscheidungen
1. **100 % Clean-Room & flexible Datenquelle:** `LegacyImporter.php` enthält keinerlei Fremdcode oder Markenbegriffe und unterstützt sowohl den Import aus derselben Datenbank (mit frei wählbarem Quell-Tabellenpräfix) als auch aus einer externen MySQL-Datenbank (Zugangsdaten werden nur für den laufenden Request genutzt und niemals gespeichert).
2. **Dry-Run-Vorschau & Idempotenz-Schutz:** Vor dem eigentlichen Import prüft `inspectSource()` lesend alle vorhandenen Quelltabellen und zeigt die exakte Datensatzanzahl an (0 Schreibzugriffe). Beim Import speichert `mnc_plug_import_map` jede `(entity_type, legacy_id) -> target_id`-Zuordnung, sodass wiederholte Durchläufe keine Duplikate erzeugen und alle Relationen (`user_id`, `category_id`, `board_id`, `topic_id`, `content_id`) exakt erhalten bleiben.
3. **Nahtlose Passwort-Migration & UTF-8-Normalisierung:** Importierte Benutzer behalten gültige Argon2id/Bcrypt- oder 32-stellige Legacy-MD5-Hashes und können sich sofort mit ihrem gewohnten Passwort anmelden, wobei `Core\Auth::attemptLogin()` den Hash beim ersten Login automatisch und transparent auf Argon2id/Bcrypt anhebt. Ältere Windows-1252-/ISO-8859-1-Texte werden automatisch sauber nach UTF-8 konvertiert.
4. **Abgedeckte Migrationsbereiche:** Benutzer (inkl. Rollen-Mapping ohne automatische Hauptadmin-Vergabe), Inhalts-Kategorien & Inhalte (`news`, `article`, `page`, `download`), Kommentare, komplettes Forum (Kategorien, Boards inkl. Eltern-Auflösung, Themen, Beiträge + Neuberechnung aller Zähler & `last_post_*`-Metadaten) sowie Gästebuch-Einträge. Bei `uninstall()` wird ausschließlich `mnc_plug_import_map` entfernt – alle importierten CMS-Daten bleiben erhalten.

### Erstellte / geänderte Dateien (4 Dateien, 0 Core-Dateien geändert!)
- `upload_files/plugins/legacy-importer/plugin.json`
- `upload_files/plugins/legacy-importer/LegacyImporter.php`
- `upload_files/plugins/legacy-importer/Plugin.php`
- `tests/run_tests.php` *(erweitert auf 52 End-to-End-Tests inkl. Dry-Run, Vollimport, Windows-1252→UTF-8, echtem MD5→Argon2id-Login-Rehash, Idempotenz-Prüfung & sauberem Uninstall)*

### Verifikation
- **PHP-8.5-Lint:** **148/148** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **52/52 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Gesamtstatus
- **Alle 4 Ausbaustufen (Basis-CMS MVP, Community-Kern, 9 Gaming-/Clan-Plugins + Migrationsassistent = 10 entkoppelte 1-Klick-Plugins) sind zu 100 % abgeschlossen und vollständig automatisiert getestet.**

---

## Schritt 013 – 23.12.2026: Ausbau-Paket 1 – E-Sport Portal-Optik, Header-Banner/Logo-Upload, Globale Suche & echte Live-Seitenboxen

### Ziel
Massiver Ausbau der Portal-Tiefe & Optik auf echtes MyNextGaming-Niveau (100 % Clean-Room): Live-Daten in allen Core- & Plugin-Seitenboxen, globale Portalsuche, Header-Banner- & Logo-Upload im ACP, ausgebaute Gaming-Startseite und komplett überarbeitetes `mynextgaming`-Theme (Dunkel & Hell).

### Getroffene Architektur-Entscheidungen
1. **Abwärtskompatible Live-Widget-API (`WidgetRenderer`):** Plugin-Widgets erhalten nun zusätzlich `$app` als 3. Parameter, sodass alle 7 Gaming-/Clan-Widgets echte Live-Daten direkt in der Seitenbox rendern (Gameserver-LED + Map + Spieler-Balken, Spenden-Fortschrittsbalken in %, Clanwar W/D/L-Bilanz + Matches, Squad-Zähler, Turnier-Plätze, TS3/Discord-Liste & letzte Awards).
2. **2 neue Core-Live-Widgets (`Navigation::CORE_WIDGETS` & `WidgetRenderer`):** `latest_forum_posts` (Letzte Forenthemen mit Antwortzahl & Autoren-Statusfarbe) sowie `portal_stats` (Kompakte 4-Kachel-Community-Statistik + neuestes Mitglied).
3. **Globale Portalsuche (`SiteController::search`, Route `search`) & ausgebaute Startseite (`home.php`):** Durchsucht News/Artikel/Seiten/Downloads, Forenthemen und Mitglieder gleichzeitig (inkl. Rollen-Zugriffsfilter); die Startseite bietet nun KPI-Kennzahlenleiste, hervorgehobene News-Karten mit Kategorie/Aufrufen/Kommentaren sowie die 5 aktivsten Forenthemen direkt unter den News.
4. **Header-Banner- & Logo-Upload im ACP (`ConfigController::general`):** Sicherer Upload (`ImageUploader` mit GD-Re-Encoding) für eigenes Portal-Banner (max. 1920×480) und Logo (max. 400×400) direkt unter *Konfiguration → Allgemein*.
5. **Theme `mynextgaming` v2 (`theme.css` & `views/layout.php`):** Neue Top-Utility-Bar (Uhrzeit, Schnelllinks, Hell/Dunkel-Umschalter, PN-Badge, ACP), E-Sport-Hero-Banner mit optionalem Upload-Bild + Grid-FX, sticky 3-Ebenen-Navigation mit integrierter Portalsuche, Smaragd-Titelbalken mit Icon auf jeder Seitenbox sowie durchgängige Dark-Mode-Kontrastoptimierung für Tabellen, Formulare, Pills und Badges.

### Erstellte / geänderte Dateien (16 Dateien)
- `upload_files/app/Models/Navigation.php`, `upload_files/app/Services/WidgetRenderer.php`
- `upload_files/app/Core/App.php`, `upload_files/app/Controllers/SiteController.php`
- `upload_files/app/Admin/ConfigController.php`, `upload_files/app/Admin/views/config/general.php`
- `upload_files/themes/default/views/home.php`, `upload_files/themes/default/views/site/search.php`
- `upload_files/themes/mynextgaming/views/layout.php`, `upload_files/themes/mynextgaming/theme.css`, `upload_files/assets/css/base.css`
- `upload_files/plugins/{gameserver-control,donation-bar,clan-wars-treasury,clan-squads,clan-tournaments,ts3-discord-viewer,user-awards}/Plugin.php`
- `tests/preview_router.php`, `tests/run_tests.php` *(erweitert auf 53 Tests)*

### Verifikation
- **PHP-8.5-Lint:** **151/151** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **53/53 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`-Tokens**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.

### Nachtrag (Hotfix `Security::sanitizeUrl`)
- Relative interne Routen wie `index.php?route=...` wurden bei `Security::sanitizeUrl($url, true)` zuvor mit `https://` ergänzt (`https://index.php?...`), wodurch Navigations- & Dropdown-Links im Browser zu „Server nicht gefunden“ führten. Behoben in `upload_files/app/Core/Security.php`, mit Regressionstest in `tests/run_tests.php` abgesichert und per Live-Link-Audit auf `http://127.0.0.1:8088/` (**40/40 eindeutige Links → HTTP 200 OK**) sowie neuem Release-ZIP (`MyNextCMS-1.0.0.zip`) verifiziert.

---

## Schritt 014 – 23.12.2026: Ausbau-Paket 2 – BBCode-Pro (Smilies, Tabellen, 2-Klick-YouTube), Foren-Anhänge/Melden & Profil-Aktivitäts-Feed

### Ziel
Spürbare Vertiefung von **Forum, BBCode-Editor & Benutzerprofilen** (ohne destruktive Schema-Änderungen, 100 % kompatibel mit der laufenden Live-Datenbank auf `mynextcms.de`).

### Getroffene Architektur-Entscheidungen
1. **BBCode-Parser & Editor-Ausbau (`Services\Bbcode`, `assets/js/editor.js`):**
   - 17 lokale Gaming- & Community-Smilies (`:gg:` 🏆, `:fire:` 🔥, `:target:` 🎯, `:thumbsup:` 👍, `:)`, `:D`, u. a.) – kontext-sicher nur außerhalb von HTML-Tags, URLs und `[code]`-Blöcken ersetzt.
   - Neue BBCode-Tags: `[table][tr][th/td]...[/table]` sowie DSGVO-konformes `[youtube]ID_ODER_URL[/youtube]` mit 2-Klick-Schutz (lädt `youtube-nocookie.com` erst nach aktivem Klick).
   - Erweiterte Editor-Toolbar (Streichen, Zentrieren, Farbe, YouTube, Tabelle) plus eigene klickbare **Smilie-Leiste** unter jeder BBCode-Textarea.
2. **Forum-Komfort (`Controllers\ForumController`, `forum/new_topic.php`, `forum/topic.php`):**
   - **Dateianhänge im Forum:** Startbeiträge und Antworten nutzen die bestehende `mnc_attachments`-Tabelle (`scope = 'forum_post'`, max. 5 MB); Bilder erscheinen als Thumbnail mit Lightbox, sonstige Dateien als sicherer Download-Chip.
   - **Beitrag melden (`post_action = 'report_post'`):** Rate-limitiert, protokolliert in `mnc_audit_log` und verschickt automatisch eine **Team-PN** mit Direktlink `#post-X` an alle aktiven Admins/Moderatoren.
   - Direkt-PN-Button unter dem Foren-Avatar für schnelle Kontaktaufnahme.
3. **Erweiterte Benutzerprofile (`Controllers\ProfileController`, `profile/show.php`):**
   - Zeigt Forenrang-Badge, Forenpost- & Kommentarzähler im Profilkopf, rendert Signaturen vollwertig als BBCode und ergänzt einen **Aktivitäts-Feed** (letzte Forenbeiträge unter Beachtung von `min_role_read` sowie letzte Kommentare).

### Erstellte / geänderte Dateien (9 Dateien)
- `upload_files/app/Services/Bbcode.php`
- `upload_files/assets/js/editor.js`, `upload_files/assets/css/base.css`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/new_topic.php`, `upload_files/themes/default/views/forum/topic.php`
- `upload_files/app/Controllers/ProfileController.php`
- `upload_files/themes/default/views/profile/show.php`
- `tests/run_tests.php` *(erweitert auf 54 End-to-End-Tests)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **151/151** PHP-Dateien fehlerfrei.
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **54/54 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Nachtrag Cache-Busting:** Alle CSS-/JS-Einbindungen in `themes/default/views/layout.php`, `themes/mynextgaming/views/layout.php` und `app/Admin/views/layout.php` wurden um automatisches `?v=filemtime(...)`-Cache-Busting ergänzt.
- **Release-ZIP & Live-Deploy:** `MyNextCMS-1.0.0.zip` aktualisiert (170 Dateien, 325,6 KB) und direkt per SSH auf `mynextcms.de` (`/home/kqkzovjx/public_html`) ausgerollt.

---

## Schritt 015 – 23.12.2026: Klassisches 3-Spalten Grundpaket-Portal-Design, Live-Design-Switcher, Newsflash & Core-ZIP

### Ziel
Umsetzung des gewünschten, zeitlosen **klassischen 3-Spalten-Grundpaket-Layouts** (100 % Clean-Room, responsive) als Standard-Look von **MyNextCMS 1.0** inklusive Live-Design-Umschalter („… Ihr Design!“), Newsflash-Widget, kompakter 2-Spalten-News-Startseite mit Artikel-Titelbalken sowie sauberer Trennung in **`MyNextCMS-1.0.0-Core.zip`** (reines Grundpaket ohne Plugins) und **`MyNextCMS-1.0.0.zip`** (Komplettpaket).

### Getroffene Architektur-Entscheidungen
1. **Klassisches 3-Spalten Boxed-Portal-Theme (`themes/default/theme.css` & `themes/default/views/layout.php`):**
   - Zentrierter Portal-Rahmen (`max-width: 1120px`) auf Petrol-/Farbschema-Außenhintergrund mit zweistufigem Header (Titel/Slogan links, deutsches Datum & Benutzer-/ACP-Status rechts) und kompakter zentrierter Top-Navigationsleiste.
   - Nahtloses 3-Spalten-Portal-Grid (`185px` linke Menü-Spalte | flexibler weißer Hauptbereich | `195px` rechte Info-Spalte) sowie dunkler Footer-Abschlussstreifen mit echter Seiten-Generierungszeit (`App::elapsedSeconds()`).
   - 8 fertige Farb-Presets (`petrol` als neuer Grundpaket-Standard, `emerald`, `ocean`, `slate`, `amber`, `crimson`, `violet`, `dark`).
2. **Neue klassische Grundpaket-Seitenboxen (`Models\Navigation`, `Services\WidgetRenderer`):**
   - Links: `nav_main` (Hauptmenü), `nav_contact` (Kontakt), `nav_interactive` (Interaktiv), `login_box` (Mitglieder), `social_links` (Soziale Netzwerke).
   - Rechts: `newsflash` (aktuellste Meldung mit `[mehr »]`), `design_switcher` (**„… Ihr Design!“** – schaltet per CSRF-geschützter Route `POST switch-theme` die Session live zwischen Classic Petrol/Smaragd/Ozean/Schiefer/Dunkel und E-Sport Dunkel/Hell um!), `active_poll` (Ihre Meinung), `who_is_online` (Status mit registrierten Mitgliedern, Online-Mitgliedern in Statusfarben & Gästen).
3. **Startseite im klassischen Portal-Stil (`themes/default/views/home.php`):**
   - Oben **„Aktuelle News“** im kompakten 2-Spalten-Grid mit Datum, Kurz-Anreißer, `(X mal gelesen)` & **`Lesen Sie mehr…`**.
   - Darunter Startseiten-Artikel / Willkommens-Beitrag mit dezentem grauem Titelbalken (`Titel` links, `(X mal gelesen)` rechts) sowie kompakte Blöcke für aktuelle Forenthemen & neueste Downloads.
4. **Getrennte Release-Pakete (`tests/build_release.php`):** Erzeugt ab sofort sowohl das reine Grundpaket `MyNextCMS-1.0.0-Core.zip` (ohne `plugins/*`) als auch das Komplettpaket `MyNextCMS-1.0.0.zip`.

### Erstellte / geänderte Dateien (10 Dateien)
- `upload_files/themes/default/theme.css` *(neu)*, `upload_files/themes/default/views/layout.php`, `upload_files/themes/default/views/home.php`
- `upload_files/themes/mynextgaming/views/layout.php`
- `upload_files/app/Core/App.php`, `upload_files/app/Controllers/SiteController.php`, `upload_files/app/Admin/ConfigController.php`
- `upload_files/app/Models/Navigation.php`, `upload_files/app/Services/WidgetRenderer.php`
- `tests/build_release.php`, `tests/run_tests.php` *(erweitert auf 55 End-to-End-Tests)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **151/151** PHP-Dateien fehlerfrei.
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **55/55 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (148 Dateien, 264,9 KB) & `MyNextCMS-1.0.0.zip` (171 Dateien, 331,5 KB); live auf `mynextcms.de` ausgerollt.

---

## Schritt 016 – 23.12.2026: Phase 1 – Weblinks, Einreichungen, Bewertungen, Druckansicht, Zusatz-Boxen & Schema-Upgrade

### Ziel
Umsetzung von **Phase 1** des 6-Phasen-Masterplans für vollständige Clean-Room-Funktionsparität im Grundpaket: Weblinks/Verweise, Mitglieder-Einreichungen mit ACP-Freigabe, 1–5-Sterne-Bewertungen, Defekt-Meldungen für Downloads & Links, Reload-gesicherter Lesezähler, werbefreie Druck-/PDF-Ansicht (`&print=1`), 6 klassische Portal-Seitenboxen sowie sicheres 1-Klick-Schema-Upgrade (`Schema::ensureUpToDate()`).

### Getroffene Architektur-Entscheidungen
1. **3 neue Core-Tabellen (gesamt 40 `InnoDB`/`utf8mb4`-Tabellen) & Auto-Schema-Upgrade (`Core\Schema`):**
   - `mnc_links`, `mnc_content_ratings`, `mnc_broken_reports` ergänzt; Link-Kategorien nutzen direkt `mnc_content_categories` (`content_type = 'link'`).
   - `Schema::ensureUpToDate(Database $db)` unterstützt sowohl **MySQL/MariaDB** als auch **SQLite** (für Testsuite & Vorschau), prüft vorhandene Tabellen, legt fehlende nicht-destruktiv an und ist zusätzlich per 1-Klick-Button im ACP (*Sonstiges → Backup & Wartung*) ausführbar.
2. **Weblinks, Einreichungen, 1–5-Sterne & Defekt-Meldungen (`Models\Weblink`, `Models\Rating`, `Controllers\PortalContentController`, `Admin\PortalContentAdminController`):**
   - `GET links` & `GET link-go` (Session-deduplizierter Klick-Zähler + URL-Sanitizing).
   - `GET/POST submit` (`content.submit`): Mitglieder reichen News, Artikel, Downloads oder Weblinks als `status = 'pending'` ein (inkl. automatischer Team-PN); Admins geben im ACP (`submissions`) per 1 Klick frei oder lehnen ab (inkl. Rückmeldungs-PN).
   - `POST rate-item`: DSGVO-konforme 1–5-Sterne-Bewertung mit Doppelabstimmungsschutz (`user_id` bzw. HMAC-SHA-256-`ip_hash`).
   - `POST report-broken`: Meldet defekte Downloads/Weblinks mit Rate-Limit, Audit-Log, automatischer Team-PN & ACP-Verwaltung (`broken-reports`).
3. **Reload-gesicherter Lesezähler, Druckansicht (`&print=1`) & 6 neue Seitenboxen (`ContentController`, `WidgetRenderer`, `Navigation`):**
   - Session-Sperre `$_SESSION['_mnc_viewed_content']` verhindert künstliches Hochzählen durch F5; `&print=1` rendert `themes/default/views/content/print.php` (werbe-/boxfrei mit `@media print`).
   - Hauptmenü-Box um `Verweise / Links` & `Inhalt einreichen` ergänzt; 6 neue Core-Widgets (`top_downloads`, `top_articles`, `random_article`, `latest_links`, `top_links`, `search_box`) registriert.

### Erstellte / geänderte Dateien (19 Dateien)
- `upload_files/app/Core/Schema.php`, `Permissions.php`, `App.php`, `AdminApp.php`
- `upload_files/app/Models/Weblink.php` *(neu)*, `Rating.php` *(neu)*, `Content.php`, `Navigation.php`
- `upload_files/app/Controllers/PortalContentController.php` *(neu)*, `ContentController.php`
- `upload_files/app/Admin/PortalContentAdminController.php` *(neu)*, `MaintenanceController.php`
- `upload_files/app/Services/WidgetRenderer.php`, `Icons.php`
- `upload_files/themes/default/views/content/print.php` *(neu)*, `links.php` *(neu)*, `submit.php` *(neu)*, `show.php`, `page.php`
- `upload_files/app/Admin/views/content/links.php` *(neu)*, `submissions.php` *(neu)*, `broken_reports.php` *(neu)*, `misc/backup.php`
- `tests/run_tests.php` *(erweitert auf 57 End-to-End-Tests)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **158/158** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **57/57 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (158 Dateien, 288,8 KB) & `MyNextCMS-1.0.0.zip` (181 Dateien, 355,4 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Per SSH aktualisiert, `Schema::ensureUpToDate()` live auf MySQL ausgeführt (`40` geprüft, `mnc_links`, `mnc_content_ratings`, `mnc_broken_reports` angelegt), Live-Routes (`home`, `links`, `submit`) → **HTTP 200 OK**.

---

## Schritt 017 – 23.12.2026: Phase 2 – Eigene Profilfelder, Profil-Gästebuch, Team-Seite, Geburtstage & Zuletzt-online

### Ziel
Umsetzung von **Phase 2** des 6-Phasen-Masterplans: frei konfigurierbare benutzerdefinierte Profilfelder im ACP & Profil, persönliches Profil-Gästebuch mit PN-Benachrichtigungen, automatische Freundschafts-PNs, öffentliche Team-Übersichtsseite (`route=team`), Geburtstags-System (`upcoming_birthdays`) sowie die Seitenbox `last_users_online`.

### Getroffene Architektur-Entscheidungen
1. **3 neue Core-Tabellen (gesamt 43 `InnoDB`/`utf8mb4`-Tabellen) + sichere Spalten-Migration (`Core\Schema`):**
   - `mnc_profile_fields`, `mnc_user_field_values` (`UNIQUE (user_id, field_id)`) & `mnc_profile_guestbook` sowie neue Spalte `mnc_users.profile_gb_enabled`.
   - `Schema::ensureUpToDate()` unterstützt ab sofort neben neuen Tabellen auch idempotente `ALTER TABLE ADD COLUMN`-Upgrades für MySQL & SQLite (`columns_added`).
2. **Benutzerdefinierte Profilfelder & Profil-Gästebuch (`Models\ProfileExtras`, `Controllers\ProfileController`, `Admin\UsersController`):**
   - ACP-Verwaltung (`profile-fields`) für 5 Feldtypen (`text`, `url`, `textarea`, `select`, `checkbox`) inkl. Pflichtfeld-/Öffentlich-Flag und Sortierung; Bearbeitung direkt in `account`, Anzeige im öffentlichen `profile`.
   - Profil-Gästebuch (`#profile-gb`) pro Mitglied ein-/ausschaltbar, mit Rate-Limit, Wortfilter, Löschrecht für Profil-Inhaber/Autor/Moderator und automatischer PN-Benachrichtigung bei neuen Einträgen sowie bei Freundschaftsanfragen/-annahmen.
3. **Team-Seite & neue Seitenboxen (`ProfileController::team`, `WidgetRenderer`, `Navigation`):**
   - `GET team` listet alle Administratoren & Moderatoren gruppiert nach Rolle mit Avatar, Statusfarben & Direkt-PN.
   - Treiberneutrale Geburtstags-Berechnung (inkl. Jahreswechsel & Schaltjahr) für Seitenbox `upcoming_birthdays` sowie neue Seitenbox `last_users_online` (beide mit Zonen-Statusfarben).

### Erstellte / geänderte Dateien (13 Dateien)
- `upload_files/app/Core/Schema.php`, `App.php`, `AdminApp.php`
- `upload_files/app/Models/ProfileExtras.php` *(neu)*, `User.php`, `Navigation.php`
- `upload_files/app/Controllers/ProfileController.php`
- `upload_files/app/Admin/UsersController.php`, `MaintenanceController.php`, `views/users/profile_fields.php` *(neu)*
- `upload_files/app/Services/WidgetRenderer.php`
- `upload_files/themes/default/views/profile/team.php` *(neu)*, `show.php`, `account.php`
- `tests/run_tests.php` *(erweitert auf 59 End-to-End-Tests)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **161/161** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **59/59 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (161 Dateien, 300,0 KB) & `MyNextCMS-1.0.0.zip` (184 Dateien, 366,6 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Per SSH ausgerollt, Live-Schema-Upgrade auf 43 Tabellen + `mnc_users.profile_gb_enabled` durchgeführt, Live-Routes (`home`, `team`) → **HTTP 200 OK**.

---

## Schritt 018 – 23.12.2026: Phase 3 – Forum-Komplettparität, Bedankomat, Multi-Quote, Hilfe-Seite & ACP-Smilies

### Ziel
Umsetzung von **Phase 3** des 6-Phasen-Masterplans für vollständige Forum-Parität: Foren-Ankündigungen, Themen-Favoriten & Abonnements mit automatischer Antwort-PN, „Erledigt“-Status, Gelesen-/Ungelesen-Tracking („NEU“-Badges & „Alle als gelesen markieren“), Bedankomat + Multi-Quote, Top-Poster-Rangliste (`forum-top-users`), Foren-Seitenbox (`forum_categories_box`), Portal-/BBCode-Hilfeseite (`route=help`) sowie ACP-Smilie-Verwaltung (`mnc_smilies`).

### Getroffene Architektur-Entscheidungen
1. **5 neue Core-Tabellen (gesamt 48 `InnoDB`/`utf8mb4`-Tabellen) + Spalten-Upgrade (`Core\Schema`):**
   - `mnc_forum_notices`, `mnc_forum_favorites`, `mnc_forum_reads`, `mnc_forum_thanks`, `mnc_smilies` sowie `mnc_forum_topics.is_solved` (idempotent per `Schema::ensureUpToDate()`).
2. **Forum-Komplett-Features (`Models\ForumExtras`, `Controllers\ForumController`, `Admin\ForumAdminController`):**
   - Globale & Board-spezifische Ankündigungen (`forum-notices`), Themen-Favoriten (`forum-favorites`) inkl. automatischer PN an Abonnenten bei jeder Antwort, „Erledigt“-Toggle für Themenstarter & Moderatoren.
   - Gelesen-/Ungelesen-Tracking pro Thema (`mnc_forum_reads`) + `POST forum-mark-read`, Bedankomat (1-Query-Batch `getThanksForPosts()`, kein Selbst-Bedanken, Statusfarben), Vanilla-JS-Multi-Quote direkt ins Antwort-Feld & Top-Poster-Rangliste (`forum-top-users`).
3. **Dynamische ACP-Smilies & Hilfeseite (`Services\Bbcode`, `Core\App`, `SiteController::help`):**
   - `App::bootSmilies()` lädt aktive ACP-Smilies (`mnc_smilies`) automatisch in `Bbcode::setCustomSmilies()` (Emoji oder sicherer lokaler Bildpfad), sofort verfügbar in Forum/Kommentaren/News & auf `route=help`.

### Erstellte / geänderte Dateien (16 Dateien)
- `upload_files/app/Core/Schema.php`, `App.php`, `AdminApp.php`
- `upload_files/app/Models/ForumExtras.php` *(neu)*, `Navigation.php`
- `upload_files/app/Services/Bbcode.php`, `WidgetRenderer.php`
- `upload_files/app/Controllers/ForumController.php`, `SiteController.php`
- `upload_files/app/Admin/ForumAdminController.php`
- `upload_files/themes/default/views/forum/index.php`, `board.php`, `topic.php`, `favorites.php` *(neu)*, `top_users.php` *(neu)*
- `upload_files/themes/default/views/site/help.php` *(neu)*
- `upload_files/app/Admin/views/forum/notices.php` *(neu)*, `smilies.php` *(neu)*
- `tests/run_tests.php` *(erweitert auf 61 End-to-End-Tests)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **167/167** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **61/61 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (167 Dateien, 313,5 KB) & `MyNextCMS-1.0.0.zip` (190 Dateien, 380,1 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Per SSH ausgerollt, Live-Schema-Upgrade auf 48 Tabellen + `mnc_forum_topics.is_solved` durchgeführt, Live-Routes (`forum`, `forum-top-users`, `help`) → **HTTP 200 OK**.

---

## Schritt 019 – 23.12.2026: Phase 4 – ACP Style-Studio, Komfort-Navigation/Widgets & Medien-/Avatar-Manager

### Ziel
Umsetzung von **Phase 4** des 6-Phasen-Masterplans: visuelles ACP Style- & Design-Studio (`mnc_styles`, 100 % ohne `eval()`), komfortables Bearbeiten & Sortieren von Navigationspunkten und Seitenboxen sowie ein zentraler ACP Medien-, Avatar- & Foto-Manager (`acp route=media`).

### Getroffene Architektur-Entscheidungen
1. **Neue Core-Tabelle `mnc_styles` (gesamt 49 `InnoDB`/`utf8mb4`-Tabellen) & sicheres CSS-Studio (`Models\Style`, `Admin\DesignMediaController`):**
   - Visuelle Konfiguration für Basis-Theme (`default` / `mynextgaming`), Preset/Modus, Portalbreite (`900–1680 px`), Grund-Schriftgröße (`12–18 px`), 7 individuelle Farb-Overrides (`<input type="color">`) und bereinigtes Custom-CSS (`Style::sanitizeCss()` blockiert `</style>`, `<script>`, `javascript:`, `expression(`, `@import`).
   - Styles lassen sich duplizieren, als Portal-Standard aktivieren oder direkt im Besucher-Umschalter („… Ihr Design!“ via `style:<id>`) freigeben; Ausgabe erfolgt nahtlos im `<head>` beider Themes.
2. **Komfort-Bearbeitung für Navigation & Seitenboxen (`Models\Navigation`, `Admin\NavigationAdminController`):**
   - Bestehende Menüpunkte und Seitenboxen lassen sich direkt bearbeiten (`?edit=ID`), umhängen (Parent/Zone/Rolle/Limit/Text) und per Hoch-/Runter-Pfeilen (`move_up`/`move_down`) sortieren.
3. **ACP Medien-, Avatar- & Foto-Manager (`DesignMediaController::media`, `views/misc/media.php`):**
   - Direkt-Upload nach `uploads/media/` über `ImageUploader`, Vorschau-Galerie mit 1-Klick-BBCode-Kopierfeld `[img]uploads/media/...[/img]`, Path-Traversal-geschütztes Löschen (`basename()` + `realpath()`-Prefix-Check) sowie zentrale Moderation von Benutzer-Avataren und Profilfotos.

### Erstellte / geänderte Dateien (13 Dateien)
- `upload_files/app/Core/Schema.php`, `App.php`, `AdminApp.php`
- `upload_files/app/Models/Style.php` *(neu)*, `Navigation.php`
- `upload_files/app/Controllers/SiteController.php`, `Services/WidgetRenderer.php`
- `upload_files/app/Admin/DesignMediaController.php` *(neu)*, `NavigationAdminController.php`
- `upload_files/app/Admin/views/misc/styles.php` *(neu)*, `media.php` *(neu)*, `navigation/menus.php`, `navigation/widgets.php`
- `upload_files/themes/default/views/layout.php`, `themes/mynextgaming/views/layout.php`
- `tests/run_tests.php` *(erweitert auf 63 End-to-End-Tests)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **171/171** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **63/63 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (171 Dateien, 325,6 KB) & `MyNextCMS-1.0.0.zip` (194 Dateien, 392,2 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Per SSH ausgerollt, Live-Schema-Upgrade auf 49 Tabellen (`mnc_styles` neu angelegt), Live-Check → **HTTP 200 OK**.

---

## Schritt 020 – 23.12.2026: Phase 5 – DSGVO-Besucherstatistik, Banner-Manager, Archiv, Weiterempfehlen & Benutzer-Bereinigung

### Ziel
Umsetzung von **Phase 5** des 6-Phasen-Masterplans: DSGVO-konforme Besucher- & Aufruf-Statistik (`Heute / Gestern / Gesamt` live in der Status-Box + ACP mit Referer-Cleanup), Banner- & Werbemanager mit Klick-Tracking, zeitliches Inhalts-Archiv (`route=archive`), Spam-gehärtetes „Seite weiterempfehlen“-Formular (`route=suggest`) sowie ACP Benutzer-Bereinigung mit Vorschau & Hauptadmin-Schutz (`users-cleanup`).

### Getroffene Architektur-Entscheidungen
1. **DSGVO-Besucherstatistik ohne IP-Speicherung (`Models\StatsAndBanners`, `Core\App`, `WidgetRenderer`):**
   - Zählt `visitors` (Session-dedupliziert pro Tag) und `pageviews` in `mnc_stats_daily` sowie anonymisierte externe Referer-Hosts (ohne Query-PII) in `mnc_referrers`.
   - Die rechte **Status-Box** (`who_is_online`) zeigt nun live `Besucher: Heute / Gestern / Gesamt (Aufrufe)` über den angemeldeten Benutzern & Gästen; im ACP (`route=stats`) inkl. 30-Tage-Verlauf, Top-Inhalten & gezielter Referer-Bereinigung (`> 30/90/180/365 Tage` oder `alle`).
2. **Banner- & Werbemanager (`mnc_banners`, `banner_box`, `route=banner-click`, ACP `banners`):**
   - 5 moderne Kampagnen-Spalten per `Schema::ensureUpToDate()` nachgerüstet (`image_url`, `target_url`, `clicks_count`, `starts_at`, `ends_at`), gewichtete Auslieferung nach Zone (`header`/`sidebar`/`footer`), Session-dedupliziertes Klick-Tracking & CTR-Anzeige im ACP.
3. **Inhalts-Archiv, Weiterempfehlen & Benutzer-Bereinigung (`SiteController`, `Admin\UsersController`):**
   - `GET archive`: Zeitliche Übersicht aller News/Artikel/Downloads nach Jahr & Monat.
   - `GET/POST suggest`: Geschützt durch Honeypot, signierte Zeitprüfung (`Captcha::verifyFormGuard`), Captcha, IP-Rate-Limit & `Reply-To`-Mailer.
   - `ACP users-cleanup`: Filterbare Vorschau für unaktivierte, gesperrte und lange inaktive Konten mit Checkbox-Auswahl sowie striktem Schutz für Hauptadmin & eigenen Account.

### Erstellte / geänderte Dateien (14 Dateien)
- `upload_files/app/Core/Schema.php`, `App.php`, `AdminApp.php`
- `upload_files/app/Models/StatsAndBanners.php` *(neu)*, `Navigation.php`
- `upload_files/app/Services/WidgetRenderer.php`, `Controllers/SiteController.php`
- `upload_files/app/Admin/StatsBannerAdminController.php` *(neu)*, `UsersController.php`
- `upload_files/themes/default/views/site/archive.php` *(neu)*, `suggest.php` *(neu)*
- `upload_files/app/Admin/views/misc/stats.php` *(neu)*, `banners.php` *(neu)*, `users/cleanup.php` *(neu)*
- `tests/run_tests.php` *(erweitert auf 65 End-to-End-Tests)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **178/178** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **65/65 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (178 Dateien, 340,1 KB) & `MyNextCMS-1.0.0.zip` (201 Dateien, 406,7 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Per SSH ausgerollt, 5 neue Banner-Spalten per `Schema::ensureUpToDate()` nachgerüstet, Live-Routes (`home` inkl. `Heute:`, `archive`, `suggest`) → **HTTP 200 OK**.

---

## Schritt 021 – 23.12.2026: Phase 6 – Release 1.0.0, Routen-Audit, Installationsanleitung & separate Addon-ZIPs

### Ziel
Abschluss von **Phase 6** und offizielles **Release `MyNextCMS 1.0.0` (Build `100/100`)**: vollständiges automatisiertes Frontend-, ACP- & Security-Gate-Audit, Live-HTTP-Audit auf `http://mynextcms.de/`, Aktualisierung von `INSTALLATIONSANLEITUNG.htm` sowie Erzeugung aller 12 Release-Archive (`Core.zip`, Komplett-ZIP & 10 separate 1-Klick-Addon-ZIPs unter `releases/addons/`).

### Getroffene Architektur-Entscheidungen
1. **Offizielles Release `1.0.0` (`Core\Version`):** Versionsnummer von `1.0.0-dev` auf `1.0.0` (Build `100/100`) angehoben.
2. **Vollständiges End-to-End-Routen- & Security-Audit (`tests/run_tests.php`, Test 66):** Verifiziert alle 30 öffentlichen Frontend-Routen, alle 5 Mitglieder-Routen, alle 40 Core-ACP-Routen sowie das strenge ACP-Security-Gate (Gast → HTTP 302, normaler User → HTTP 403, Hauptadmin → HTTP 200).
3. **Erweiterter Release-Builder (`tests/build_release.php`) & `INSTALLATIONSANLEITUNG.htm`:** Erzeugt nun automatisch das schlanke Grundpaket (`MyNextCMS-1.0.0-Core.zip`), das Komplettpaket (`MyNextCMS-1.0.0.zip`) sowie alle 10 einzelnen 1-Klick-Addon-ZIPs (`releases/addons/MyNextCMS-Addon-<slug>-1.0.0.zip`). `INSTALLATIONSANLEITUNG.htm` vollständig auf 49 Core-Tabellen, CloudLinux/cPanel PHP 8.5 und 1-Klick-Schema-Upgrade aktualisiert.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/Version.php`
- `tests/build_release.php`, `tests/run_tests.php` *(erweitert auf 66 End-to-End-Tests)*
- `INSTALLATIONSANLEITUNG.htm`
- `ARCHITEKTURPLAN.md`, `PROJEKTSTATUS.md`, `ENTWICKLUNGSPROTOKOLL.md`

### Verifikation & Final-Deploy
- **PHP-8.5-Lint:** **178/178** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **66/66 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (178 Dateien, 341,2 KB), `MyNextCMS-1.0.0.zip` (201 Dateien, 407,8 KB) + **10 einzelne Addon-ZIPs** unter `releases/addons/`.
- **Live-Audit (`http://mynextcms.de/`):** Finales Release `1.0.0` per SSH synchronisiert, **29/29 öffentliche Live-Routen → HTTP 200 OK (0 Fehler)**.

---

## Schritt 022 – 23.12.2026: 1:1-Feinschliff – Content-Wrapper, Unterkategorien, Startseiten-/Modul-Config, Plugin-ZIP-Upload & 3 Widgets

### Ziel
Schließung der 4 letzten beim strengen 1:1-Abgleich gegen die Funktions-Referenz festgestellten Detail-Bausteine für 100 % Grundpaket-Funktionsparität – vollständig im Clean-Room-Verfahren ohne Fremdcode.

### Getroffene Architektur-Entscheidungen
1. **Content-Wrapper-Modul (`mnc_wrappers`, 50. Core-Tabelle, `Models\Wrapper`, `route=embed`, ACP `wrappers`):**
   - Einbindung externer Seiten via gesandboxtem `<iframe>` (`sandbox="allow-scripts allow-same-origin allow-forms allow-popups"`, `referrerpolicy="no-referrer"`, `loading="lazy"`).
   - Standardmäßig aktiver **DSGVO-2-Klick-Schutz**: ohne `&load=1` wird kein externes `<iframe>` geladen, sondern erst nach expliziter Nutzer-Zustimmung.
2. **Inhalts-Unterkategorien (`parent_id` in `mnc_content_categories`):**
   - `Models\Content::createCategory()` unterstützt nun optional `int $parentId = 0`; im ACP unter `content-categories` wählbar und hierarchisch dargestellt.
3. **Dedizierte Startseiten- & Modul-Konfiguration (`config-frontpage`, `config-modules` + 20 neue Config-Defaults):**
   - `config-frontpage`: Startseiten-Modus (`classic_grid`, `news_only`, `static_page` inkl. Seitenauswahl) und individuelle Anzeige-Limits für News, Artikel, Forum und Downloads – live wirksam in `SiteController::home()` und `themes/default/views/home.php`.
   - `config-modules`: Benachrichtigungs-Schalter (`notify_*`), Avatar-/Profilfoto-Limits (`avatar_max_kb`/`px`, `photo_max_kb`/`px` live wirksam in `ProfileController`), RSS-Steuerung (`rss_enabled` → HTTP 404 wenn deaktiviert, `rss_limit`) sowie Paginierungs-Limits für Forum & Gästebuch.
4. **Browser-Plugin-ZIP-Upload & 3 klassische Seitenboxen:**
   - `Admin\PluginsController::installFromZip()` erlaubt das direkte Hochladen und Entpacken von 1-Klick-Addon-ZIPs im ACP (`plugins`) mit striktem **Zip-Slip-Guard** (`..`, absolute Pfade, Nullbytes blockiert) und `plugin.json`-Validierung.
   - `Services\WidgetRenderer` & `Models\Navigation` um 3 klassische Seitenboxen ergänzt: `mini_calendar` (kompakter Monatskalender mit Termin-Markierung), `headline_ticker` (Schlagzeilen-Box) und `suggest_box` (Weiterempfehlen-Box).

### Erstellte / geänderte Dateien (19 Dateien)
- `upload_files/app/Core/Schema.php`, `App.php`, `AdminApp.php`
- `upload_files/app/Models/Wrapper.php` *(neu)*, `Content.php`, `Navigation.php`
- `upload_files/app/Controllers/PortalContentController.php`, `SiteController.php`, `ProfileController.php`
- `upload_files/app/Services/WidgetRenderer.php`
- `upload_files/app/Admin/PortalContentAdminController.php`, `ContentAdminController.php`, `ConfigController.php`, `PluginsController.php`
- `upload_files/app/Admin/views/content/wrappers.php` *(neu)*, `content/categories.php`, `config/frontpage.php` *(neu)*, `config/modules.php` *(neu)*, `plugins/index.php`
- `upload_files/themes/default/views/content/embed.php` *(neu)*, `home.php`
- `tests/run_tests.php` *(erweitert auf 67 End-to-End-Tests)*, `INSTALLATIONSANLEITUNG.htm`, `ARCHITEKTURPLAN.md`, `PROJEKTSTATUS.md`, `ENTWICKLUNGSPROTOKOLL.md`

### Verifikation & Final-Deploy
- **PHP-8.5-Lint:** **186/186** PHP-Dateien fehlerfrei (`php -d error_reporting=E_ALL -l`).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **67/67 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % UTF-8 ohne BOM**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (183 Dateien, 352,3 KB), `MyNextCMS-1.0.0.zip` (206 Dateien, 418,8 KB) + **10 einzelne Addon-ZIPs** unter `releases/addons/`.
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** Per SSH ausgerollt, `Schema::ensureUpToDate()` über `/opt/alt/php85/usr/bin/php` erfolgreich auf **50 Core-Tabellen** (`mnc_wrappers` + 20 neue Config-Defaults) aktualisiert, **29/29 öffentliche Live-Routen → HTTP 200 OK**.

---

## Schritt 023 – 23.12.2026: UX-Redesign – Kompaktes Akkordeon-ACP, bunte Duotone-SVG-Icons & Persönlicher Bereich

### Ziel
Umsetzung des direkten Nutzer-Feedbacks: (1) ACP deutlich kompakter, schärfer und übersichtlicher gestalten, (2) alle Icons auf moderne, bunte Duotone-SVG-Icons umstellen und (3) den **Persönlichen Bereich** samt aller Portal-Funktionen im Frontend sofort sichtbar und direkt anklickbar platzieren.

### Getroffene Architektur-Entscheidungen
1. **Kompaktes, übersichtliches Classic-ACP (`assets/css/acp.css`, `app/Core/AdminApp.php`, `app/Admin/views/layout.php`, `dashboard.php`, `assets/js/acp.js`):**
   - Grundschrift auf `13px`, schlanke Topbar (`40px`), kompakte Sidebar (`212px`), enge Tabellen/Formulare/Karten im augenfreundlichen Petrol-Schiefer-Stil.
   - Klare 8-Gruppen-Struktur (`Inhalte`, `Forum`, `Community`, `Design & Layout`, `Benutzer`, `Konfiguration`, `System & Tools`, `Plugins`) + `Dashboard` direkt oben.
   - **Akkordeon-Standard:** Alle Gruppen außer der aktiven sind standardmäßig eingeklappt (kein Scrollen mehr!), plus Live-Suchfilter (`Menü filtern…`), `+/−`-Schalter und 12 Schnellzugriffs-Kacheln auf dem Dashboard.
2. **Moderne bunte Duotone-SVG-Icons (`app/Services/Icons.php`):**
   - Alle 36 lokalen MIT-SVG-Icons auf 2-Ton-Farbgebung (`stroke` + halbtransparente `--ico-fill`-Füllung) in harmonischen Signalfarben umgestellt – 100 % lokal, 0 externe CDNs, sofort bunt in ACP, Seitenboxen, Header und Modulen.
3. **Prominenter „Persönlicher Bereich“ & vollständige Frontend-Links (`Services/WidgetRenderer.php`, `Models/Navigation.php`, `themes/default/views/layout.php`):**
   - `login_box` zeigt eingeloggten Nutzern ein vollständiges buntes Menü (*Persönlicher Bereich, Mein Profil, Private Nachrichten mit Ungelesen-Zähler, Freunde & Profil-GB, Foren-Favoriten/Abos, Inhalt/Link einreichen, Administration ACP, Abmelden*) und sitzt direkt rechts ganz oben.
   - Bunte Icons in allen Seitenbox-Titeln, Haupt-/Interaktiv-/Kontakt-Menüboxen sowie gut sichtbarer `Persönlicher Bereich`-Link im Portal-Header.

### Erstellte / geänderte Dateien (9 Dateien)
- `upload_files/app/Core/AdminApp.php`, `app/Services/Icons.php`, `app/Services/WidgetRenderer.php`, `app/Models/Navigation.php`
- `upload_files/assets/css/acp.css`, `assets/js/acp.js`
- `upload_files/app/Admin/views/layout.php`, `app/Admin/views/dashboard.php`
- `upload_files/themes/default/views/layout.php`, `themes/default/views/home.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **186/186** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **67/67 bestanden**, **0 Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (183 Dateien, 356,4 KB) & `MyNextCMS-1.0.0.zip` (206 Dateien, 423,0 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Per SSH eingespielt, Live-Widgets & Top-Menü synchronisiert (`Persönlicher Bereich` direkt rechts oben, bunte Icons aktiv, HTTP 200 OK).

---

## Schritt 024 – 23.12.2026: Vollparität – 7-Tab Persönlicher Bereich, ACP Template-Manager, Teaser-Slider & Detail-Konfiguration

### Ziel
Vollständige Schließung sämtlicher noch verbleibender Unterschiede gegenüber dem Referenz-Grundpaket – 100 % Clean-Room, 0 `eval()`, PHP 8.5, inklusive aller Detail-Einstellungen im Persönlichen Bereich und im ACP.

### Getroffene Architektur-Entscheidungen
1. **3 neue Core-Tabellen (gesamt 53 `InnoDB`/`utf8mb4`-Tabellen) + 8 neue Benutzer-Spalten (`Core\Schema`):**
   - `mnc_user_ignores` (Block-/Ignore-Liste pro Mitglied), `mnc_template_overrides` (sichere Layout-Block-Overrides ohne `eval()`), `mnc_teasers` (Teaser-/News-Slider).
   - 8 neue Präferenz-Spalten auf `mnc_users` (`timezone`, `email_visible`, `pm_allow`, `pm_notify_email`, `forum_notify_email`, `show_signatures`, `show_avatars`, `posts_per_page_pref`) + 38 neue Config-Defaults, idempotent per `Schema::ensureUpToDate()`.
2. **Vollständiger 7-Tab „Persönlicher Bereich“ (`Controllers\ProfileController`, `Models\User`, `profile/account.php`):**
   - 7 Tabs mit bunten Icons: *Profil*, *Einstellungen & Privatsphäre* (Geist-Modus, E-Mail-Sichtbarkeit, PN-Regel/Ton, E-Mail-Benachrichtigungen, Zeitzone, Design-Wahl, Forum-Optionen), *Avatar & Foto* (Upload + **8 lokale bunte SVG-Galerie-Avatare** unter `assets/avatars/av-01.svg` … `av-08.svg`), *Profil-GB* (eigene Moderation), *Freunde & Blockliste*, *Abos & Beiträge* (Foren-Favoriten + eigene Einreichungen) sowie *Sicherheit & Konto* (inkl. selbstständiger Konto-Löschung mit Passwort-Prüfung & Hauptadmin-Schutz).
3. **ACP Template- & Block-Manager (0 `eval()`) & Teaser-Slider (`Models\TemplateAndTeaser`, `Admin\DesignMediaController`):**
   - `route=templates`: 8 sichere Layout-Slots (`home_intro_top`, `home_bottom`, `header_banner_extra`, `footer_extra`, `forum_header`, `login_notice`, `register_notice`, `mail_signature`) mit striktem PHP-/Script-/Event-Handler-Sanitizer und Reset-Funktion.
   - `route=teasers`: Vollständige Slider-Verwaltung inkl. Bildupload + interaktivem Vanilla-JS-Slider auf der Startseite & Seitenbox `teaser_slider`.
4. **Modulweise Detail-Konfiguration (`Admin\ConfigController::section`, `views/config/section.php`):**
   - Alle 20 Konfigurations-Themen über 4 dedizierte Detail-Sektionen (`content`, `community`, `users`, `stats`) + 7 bestehende Konfigurations-Seiten direkt im ACP-Menü erreichbar.

### Erstellte / geänderte Dateien (21 Dateien)
- `upload_files/app/Core/Schema.php`, `App.php`, `AdminApp.php`
- `upload_files/app/Models/User.php`, `Navigation.php`, `TemplateAndTeaser.php` *(neu)*
- `upload_files/app/Controllers/ProfileController.php`, `Services/WidgetRenderer.php`
- `upload_files/app/Admin/DesignMediaController.php`, `ConfigController.php`, `views/layout.php`, `views/misc/templates.php` *(neu)*, `views/misc/teasers.php` *(neu)*, `views/config/section.php` *(neu)*
- `upload_files/themes/default/views/profile/account.php`, `home.php`, `layout.php`
- `upload_files/assets/js/app.js`, `upload_files/assets/avatars/av-01.svg` … `av-08.svg` *(8 neue Galerie-Avatare)*
- `tests/run_tests.php` *(erweitert auf 68 End-to-End-Tests)*, `INSTALLATIONSANLEITUNG.htm`, `ARCHITEKTURPLAN.md`, `PROJEKTSTATUS.md`, `ENTWICKLUNGSPROTOKOLL.md`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **190/190** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **68/68 bestanden**, **0 Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (195 Dateien, 377,4 KB) & `MyNextCMS-1.0.0.zip` (218 Dateien, 443,9 KB) + 10 Addon-ZIPs.
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** Per SSH eingespielt, `Schema::ensureUpToDate()` auf **53 Core-Tabellen** + 8 Benutzer-Spalten durchgeführt, **29/29 öffentliche Live-Routen → HTTP 200 OK**.

---

## Schritt 025 – 23.12.2026: ACP-Konfigurations-UX – 2-Spalten-Einstellungszeilen, Kippschalter, Einheiten-Felder & Topbar-Kontrast

### Ziel
Umsetzung des direkten Screenshot-Feedbacks für maximale Übersichtlichkeit im ACP-Konfigurationsbereich: weg von überbreiten Eingabefeldern hin zu klaren, logisch gegliederten 2-Spalten-Einstellungszeilen.

### Getroffene Architektur-Entscheidungen
1. **Neues Einstellungszeilen-System (`assets/css/acp.css`):**
   - Begrenzte Lese-/Arbeitsbreite (`max-width: 920px`, `.mnc-cfg-wrap`) mit klaren Themen-Karten (`.mnc-cfg-card`, z. B. *Registrierung*, *Mitglieder & Profile*, *Avatare & Profilfotos*).
   - Jede Einstellung als saubere Zeile (`.mnc-cfg-row`): links Titel + 1-Zeilen-Erklärung, rechts moderner CSS-**An/Aus-Kippschalter** (`.mnc-switch`) oder schmales **Zahlenfeld mit Einheiten-Badge** (`.mnc-unit-field`, z. B. `512 | KB`, `256 | px`, `15 | Min.`, `8 | Zeichen`).
2. **Topbar-Kontrast-Fix (`app/Admin/views/layout.php`):**
   - Eingeloggter Admin-Benutzername sitzt nun auf einem hellen Pill-Chip (`.mnc-acp-user-pill`), sodass auch dunkle Rollen-Statusfarben (z. B. Hauptadmin-Blau) in der dunklen Topbar perfekt lesbar sind.
3. **Aufgeräumte Konfigurations-Views:** `section.php`, `frontpage.php`, `modules.php` und `security.php` vollständig auf das neue 2-Spalten-Einstellungsraster umgestellt.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/assets/css/acp.css`
- `upload_files/app/Admin/views/layout.php`
- `upload_files/app/Admin/views/config/section.php`, `frontpage.php`, `modules.php`, `security.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **190/190** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **68/68 bestanden**, **0 Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (195 Dateien, 381,0 KB) & `MyNextCMS-1.0.0.zip` (218 Dateien, 447,5 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Per SSH eingespielt & verifiziert (`acp.css` live mit `.mnc-switch` & `.mnc-unit-field`).

---

## Schritt 026 – 23.12.2026: Externe Quellenangabe für Inhalte (`source_name` & `source_url`)

### Ziel
Erweiterung des Inhalts-Editors und der Beitrags-/Druckansicht um eine optionale, klickbare externe Quellenangabe (z. B. `Quelle: callofduty.com ↗`).

### Getroffene Architektur-Entscheidungen
1. **Schema-Erweiterung (`Core\Schema`):** Zwei neue Spalten `source_name` (`VARCHAR(160)`) und `source_url` (`VARCHAR(500)`) auf `mnc_contents` inkl. idempotentem Live-Upgrade (`columnUpgrades()`).
2. **Validierung & automatische Domain-Anzeige (`Models\Content`, `themes/default/views/content/show.php`, `print.php`):** URLs werden über `Security::sanitizeUrl(..., false)` bereinigt (`callofduty.com` wird automatisch zu `https://callofduty.com`); bleibt `source_name` leer, wird der saubere Hostname ohne `www.` angezeigt; Links öffnen sicher mit `target="_blank" rel="noopener noreferrer nofollow"`.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/app/Core/Schema.php`, `app/Models/Content.php`
- `upload_files/app/Admin/ContentAdminController.php`, `app/Admin/views/content/edit.php`
- `upload_files/themes/default/views/content/show.php`, `print.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **190/190** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **68/68 bestanden**, **0 Warnungen/Deprecations**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (195 Dateien, 381,6 KB) & `MyNextCMS-1.0.0.zip` (218 Dateien, 448,2 KB).
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** `mnc_contents.source_name` und `mnc_contents.source_url` live ergänzt, `route=news` → HTTP 200 OK.

---

## Schritt 027 – 23.12.2026: Profi-BBCode-Editor-Box mit 2-zeiliger bunter Icon-Toolbar, Farbpalette, Live-Vorschau & Smilies-Panel

### Ziel
Umbau aller `data-mnc-bbcode="1"`-Textareas (ACP-Inhalte, Forum, Gästebuch, PN-Center, Kommentare, Einreichungen) in eine geschlossene, gerahmte Classic-Profi-Editor-Box nach Screenshot-Vorlage (100 % Clean-Room, 0 Fremd-Icons, 0 externe CDNs).

### Getroffene Architektur-Entscheidungen
1. **2-zeilige bunte Icon-Toolbar (`assets/js/editor.js`, `assets/css/base.css`):**
   - **Zeile 1:** `B`, `I`, `U`, `S` · `X₂`/`X²` (`[sub]`/`[sup]`) · `H1–H4` · Ausrichtung (`[left]`/`[center]`/`[right]`/`[justify]`) · Listen (`[list]`/`[list=1]`), `[hr]` · Formatierung entfernen & **Live-Vorschau**.
   - **Zeile 2:** Link-Prompt, E-Mail, Bild-Prompt, YouTube 2-Klick, Tabelle · **9 direkte Farbfelder + eigener Color-Picker** · Schriftgrößen-Auswahl (`[size=11..22]`) · Zitat, Code, Spoiler, Hinweis-Box (`[info]`) · Sonderzeichen (`©`, `®`, `™`, `€`).
2. **Smilies-Panel direkt unter der Textarea:** Reiter `Smilies`, 20 Standard-Smilies + aufklappbares `Mehr Smilies (+14)` + Direktlink `Smilie- & BBCode-Hilfe` sowie Zeichenzähler unten rechts.
3. **Erweiterter BBCode-Parser (`Services\Bbcode.php`):** Unterstützung für `[sub]`, `[sup]`, `[h1]`, `[h4]`, `[left]`, `[right]`, `[justify]`, `[size=10..28]`, `[email]`, `[info]` sowie 39 Standard-Smilies (zusätzlich zu dynamischen ACP-Smilies).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/assets/js/editor.js`, `upload_files/assets/css/base.css`
- `upload_files/app/Services/Bbcode.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **190/190** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **68/68 bestanden**, **0 Warnungen/Deprecations**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (195 Dateien, 387,0 KB) & `MyNextCMS-1.0.0.zip` (218 Dateien, 453,5 KB).
- **Live-Deploy (`http://mynextcms.de/`):** `editor.js`, `base.css` & `Bbcode.php` per SSH eingespielt und live verifiziert.

---

## Schritt 028 – 23.12.2026: Redesign Persönlicher Bereich & Benutzerprofil im Pill-Tab- & Hero-Header-Stil

### Ziel
Optische Angleichung des Persönlichen Bereichs (`route=account`) und des Öffentlichen Benutzerprofils (`route=profile`) an die aufgeräumte, moderne Darstellung der Screenshot-Vorlagen – 100 % Clean-Room & voll theme-adaptiv (`--mnc-*`).

### Getroffene Architektur-Entscheidungen
1. **Persönlicher Bereich (`themes/default/views/profile/account.php`, `Controllers/ProfileController.php`):**
   - Kompakte Pill-Tab-Leiste oben (*Übersicht, Profil, Optionen, Signatur, Avatar, Foto, PN-Center mit Badge, Freunde mit Badge, Profil-GB, Abos, Sicherheit*), Breadcrumb-Kopfzeile (`Persönlicher Bereich » …`), sauberes 2-Spalten-Formularraster (`210px`-Label links, kompakte Felder rechts) sowie eigener Signatur-Tab mit Profi-BBCode-Editor & Vorschau.
2. **Öffentliches Benutzerprofil (`themes/default/views/profile/show.php`, `assets/js/app.js`, `assets/css/base.css`):**
   - Farbiger Hero-Header mit eckig gerahmtem Avatar, Online-/Offline-Pill, Status-Chips & Action-Buttons (*Persönlicher Bereich / PN senden / Freundschaft / Gästebuch*).
   - 2-Spalten-Aufbau: links Pill-Tabs (*Account Infos, Forum & Kommentare, Kontakt, Freunde* + Plugin-Tabs) mit strukturierter Info-Tabelle + Bio/Signatur + Profil-Gästebuch; rechts schmale Sidebar (`196px`) mit **Avatar/Foto-Umschalt-Karte** und **Profil-Gästebuch-Box**.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/assets/css/base.css`, `assets/js/app.js`
- `upload_files/app/Controllers/ProfileController.php`
- `upload_files/themes/default/views/profile/account.php`, `show.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **190/190** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **68/68 bestanden**, **0 Warnungen/Deprecations**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (195 Dateien, 390,6 KB) & `MyNextCMS-1.0.0.zip` (218 Dateien, 457,1 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Erfolgreich ausgerollt & verifiziert (`route=profile&id=1` → HTTP 200 OK inkl. `mnc-prof-hero` & `data-mnc-prof-media`).

---

## Schritt 029 – 23.12.2026: Persönlicher Bereich Startseite (Dashboard-Hero, 4 KPI-Karten, Schnellzugriffstabelle & Medien/Freunde-Sidebar)

### Ziel
Umsetzung der vollständigen Übersichts-Startseite im Persönlichen Bereich (`route=account&tab=overview`) exakt nach der modernen Screenshot-Struktur (100 % Clean-Room & voll theme-adaptiv).

### Getroffene Architektur-Entscheidungen
1. **Willkommens-Hero & 4 farbige KPI-Karten (`themes/default/views/profile/account.php`, `assets/css/base.css`):**
   - Hero mit Online-Zeitstempel & 4 Aktions-Buttons (*Mein Profil, PN Center, Profil bearbeiten, Abmelden*).
   - 4 klickbare KPI-Kacheln (*Erhaltene PNs, Freunde, Community-User, Einstellungen*) mit farbigem Top-Akzent.
2. **2-Spalten-Dashboard (`Bereich & Beschreibung | Schnellzugriff` + rechte `196px`-Sidebar):**
   - 8 übersichtliche Funktionszeilen mit bunten Icons & `»`-Direktlinks sowie dynamische **Rollen-Aufschlüsselung in echten ACP-Statusfarben** (`Controllers\ProfileController`).
   - Rechte Sidebar mit **Avatar**-Box (`Auswählen · Hochladen · Abwählen`), **Profilfoto**-Box inkl. direktem **`Sichtbar für:`-Dropdown + `OK`** (`quick_photo_visibility`) und **Freunde**-Liste mit Online-Indikator.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/ProfileController.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/views/profile/account.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **190/190** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **68/68 bestanden**, **0 Warnungen/Deprecations**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (195 Dateien, 393,0 KB) & `MyNextCMS-1.0.0.zip` (218 Dateien, 459,6 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Erfolgreich ausgerollt & verifiziert (`base.css` live mit `.mnc-uc-welcome` & `.mnc-uc-dir-row`).

---

## Schritt 030 – 23.12.2026: MyNextGaming Portal-Theme 2.0 (Komplette Frontend-Übernahme im Clean-Room-Verfahren)

### Ziel
Vollständige, 100 % Clean-Room-Umsetzung des individuellen `mynextgaming.de`-Frontend-Aufbaus (zentrierter Portal-Rahmen, Top-Login-/Quick-Action-Leiste, Hero-Header, zentrierte 3-Ebenen-Dropdown-Leiste, Laufband-Ticker, 3-Spalten-Portal im Petrol-/Smaragd-Look, Hell- & Dunkel-Modus, zentrierter Footer) als `themes/mynextgaming/` und Live-Aktivierung auf `http://mynextcms.de/`.

### Getroffene Architektur-Entscheidungen
1. **Neue ACP-Optionen für Ticker & Hintergrundbild (`Core\Schema`, `Admin\ConfigController`, `views/config/general.php`):**
   - `site_ticker_text` (konfigurierbarer Laufband-Ticker-Text) und `site_bg_path` (optionales Portal-Hintergrundbild inkl. Upload/Vorschau/Entfernen über `ImageUploader`).
   - Standardmodus für `mng_theme_mode` auf `light` (Portal-Look) gesetzt, jederzeit per 1-Klick-Button (`#mncModeToggle`) zwischen Hell- und Dunkel-Modus umschaltbar.
2. **Komplett neu geschriebenes Portal-Theme (`themes/mynextgaming/views/layout.php`, `home.php`, `theme.css`):**
   - **Zentrierter Portal-Rahmen (`.mnc-mng-shell`, max. `1200px`)** über einem Petrol-Verlauf oder individuellem Hintergrundbild.
   - **Top-Login- & Quick-Action-Leiste (`.mnc-mng-topbar`)** ganz oben im Rahmen: für Gäste kompaktes Inline-Login-Formular (CSRF-geschützt, mobil klappbar) + `Passwort?` + `Registrieren`; für Mitglieder Direkt-Buttons (`Persönlicher Bereich`, `Profil`, `PN` mit Live-Badge, `ACP`) + `Willkommen, <Username>` (ACP-Statusfarbe) + `Abmelden`.
   - **Hero-Header-Banner (`.mnc-mng-banner`)**, **zentrierte 3-Ebenen-Dropdown-Navigationsleiste** inkl. Portalsuche, **Laufband-Ticker (`.mnc-mng-ticker`)** mit konfigurierbarem Text & aktuellen News-Links, **3-Spalten-Portal (`214px | 1fr | 214px`)** mit bunten Duotone-Box-Icons (`Icons::svg`, neu um `key` & `clock` erweitert), Petrol-/Smaragd-Sektionsbalken (`.mnc-mng-secbar`), 2-Spalten-News-Karten und zentriertem Footer inkl. `ADMINISTRATION`-Link & Generierungszeit.
   - Volle Unterstützung aller ACP-Template-Slots (`header_banner_extra`, `home_intro_top`, `home_bottom`, `footer_extra`) und des Teaser-Sliders.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Core/Schema.php`, `app/Admin/ConfigController.php`, `app/Admin/views/config/general.php`, `app/Services/Icons.php`
- `upload_files/themes/mynextgaming/views/layout.php`, `views/home.php` *(neu)*, `theme.css`
- `tests/run_tests.php` *(erweitert auf 69 End-to-End-Tests)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** **188/188** PHP-Dateien unter `upload_files/` fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **69/69 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (196 Dateien, 401,2 KB) & `MyNextCMS-1.0.0.zip` (219 Dateien, 467,8 KB) + 10 Addon-ZIPs.
- **Live-Deploy & Aktivierung (`http://mynextcms.de/`):** Per SSH ausgerollt, `site_theme = mynextgaming` & `mng_theme_mode = light` live aktiviert, **13/13 geprüfte Live-Routen → HTTP 200 OK (0 Fehler)**, alle Layout-Elemente live verifiziert.

---

## Meilenstein-Absprache – 23.12.2026: Abgenommener 4-Paket-Umsetzungsplan (Startpunkt für nächste Session)

### Abgestimmtes Zielbild (vom Nutzer freigegeben, Start ab `Schritt 031`)
1. **Paket 1 – Grundpaket-ACP 1:1 (0 Kürzungen!):**
   - ACP-Kopfzeile & 10 Grundsystem-Menügruppen (*ACP Übersicht, Inhalte, F.A.Q., Foren, Abstimmungen, Navigation, Benutzer, Sonstiges, Statistiken, Konfiguration, AddOns*) + dynamische Addon-Menüs nur für aktive Plugins.
   - ACP-Übersicht mit Besucher-/Seitenimpressionen (*Heute / Gestern / Gesamt*), *Benutzer & Gäste online*, **Schnellfinder** (8 Live-Zähler mit Direkt-Links) sowie *Neue Benutzer* & *Neue Inhalte*.
   - **Vollständige Benutzerverwaltung:** Filter-/Suchleiste (ID, Name/E-Mail, Online-Tage, Gesperrt, Gruppe, Status, Land/Bundesland), komplette 5-Sektionen-Bearbeitungsmaske inkl. Login+Nickname, Geburtsdatum, Herkunft (Länder + DE/AT-Bundesländer), Gaming-IDs (Discord, FB Messenger, WhatsApp, Steam, Battle.net, Xbox, PSN, EA App), Signatur (BBCode-Editor) + Zitat + Hobbies + benutzerdefinierte Profilfelder + Plugin-Hook `acp.user_edit_extra`, Avatar/Foto + Foto-Sichtbarkeit, PN-Nutzung & Geistmodus inkl. Benutzerauswahl-Sperre, Newsletter, Signaturen anzeigen, Profil-GB, Konto aktivieren, Profilbearbeitung sperren, Forenbeiträge `+/-` Offset, Löschen, E-Mail-Benachrichtigung; sowie Signatur-Bilder & Gruppen-Mitgliederlisten.
   - Weitere ACP-Detailpunkte: *Foreninformationen*, *Forenumfragen verwalten*, *Systeminformationen (`sysinfo`)*, *System- & DB-Cleanup* und alle 20 Konfigurations-Einzelpunkte im Menü.
2. **Paket 2 – Grundpaket-Frontend & 11 Farbdesigns (ohne Addons):**
   - Klassisches 3-Spalten-Grundpaket (`default`-Theme) im kompakten, modernen Look aller Grundseiten mit allen **11 neutralen Farbdesigns** (*Petrol [Standard], Blau, Grün, Orange, Rot, Violett, Pink, Braun, Sand, Silber, Schwarz*) + feste Layout-Hooks (`before_header`, `after_header`, `before_portal`, `after_footer`).
   - **`mynextgamingV3`** (Dunkel) und **`mynextgamingV3 Hell`** als separates MyNextGaming-Theme-Paket (nicht im `Core.zip`).
3. **Paket 3 – 7 neue / aus dem Core ausgelagerte 1-Klick-Addons (+ 10 bestehende = 17 Addon-ZIPs):**
   - `top-login-bar`, `dropdown-menu`, `site-ticker` (Crawler), `shoutbox` (Laberecke), `gallery` (Bildergalerie), `calendar` (Eventkalender), `link-us`.
4. **Paket 4 – Live-Deploy auf `http://mynextcms.de/`:**
   - Reines Grundpaket (3-Spalten-Portal + 11 Farbdesigns) mit allen 17 Addons per 1 Klick im ACP schaltbar.

### Übergabehinweis
- Paket 1 wurde in `Schritt 031` vollständig umgesetzt und verifiziert; nächster Schritt ist **Paket 2 (`Schritt 032`)**.

---

## Schritt 031 – 24.12.2026: Paket 1 – Grundpaket-ACP 1:1 (0 Kürzungen)

### Ziel
Vollständiger Clean-Room-Ausbau des gesamten Grundpaket-ACP auf 1:1-Funktionsumfang (0 Kürzungen): vertraute Kopfzeile, exakte 10 Grundsystem-Menügruppen + dynamische AddOns, ACP-Übersicht mit Besucher-/Impressions-Statistik, Online-Status & 8-Zähler-Schnellfinder, komplette Benutzerverwaltung (alle 8 Filter, 5 Edit-Sektionen inkl. Plugin-Hook `acp.user_edit_extra`, Signatur-Bilder & Gruppen-Mitglieder), Foreninformationen, Forenumfragen, Systeminformationen (`sysinfo`), System-/DB-Cleanup sowie alle 20 Konfigurations-Einzelpunkte.

### Getroffene Architektur-Entscheidungen
1. **Schema- & Modell-Erweiterungen (`Core\Schema`, `Models\User`, `Models\Group`, `Models\Forum`, `Services\BackupService`):**
   - 15 neue Spalten auf `mnc_users` (inkl. idempotentem Live-Upgrade in `Schema::columnUpgrades()`): `nickname`, `sig_image_path`, `quote`, `hobbies`, `region`, `city`, `steam_id`, `battlenet_id`, `xbox_id`, `psn_id`, `ea_id`, `ghost_locked`, `pm_locked`, `profile_edit_locked`, `forum_posts_offset`.
   - Länder- & DE/AT/CH-Bundesländer/-Kantone-Listen direkt in `Models\User`; Sperren `pm_locked`, `ghost_locked` und `profile_edit_locked` werden im Frontend (`User::updatePreferences()`, `ProfileController`) verbindlich durchgesetzt.
   - `Forum::countUserPosts()` berücksichtigt `forum_posts_offset` (mit Floor bei 0); neue Methoden `Forum::adminInfo()`, `recountAll()`, `listAllPolls()`, `closePoll()`, `reopenPoll()`, `resetPollVotes()`, `deletePoll()`.
   - `Group::members()` & `Group::memberCounts()` für die Gruppen-Mitgliederverwaltung; `BackupService::previewCleanup()`, `runSelectiveCleanup()` & `optimizeTables()` (`OPTIMIZE TABLE` / `VACUUM`).
2. **ACP-Kopfzeile, 10 Grundsystem-Gruppen + AddOns & 20 Konfigurations-Einzelpunkte (`Core\AdminApp`, `Admin\ConfigController`, `views/layout.php`, `views/config/section.php`):**
   - Exakte Struktur: *ACP Übersicht, Inhalte, F.A.Q., Foren, Abstimmungen, Navigation, Benutzer, Sonstiges, Statistiken, Konfiguration, AddOns*.
   - Alle 20 Konfigurations-Einzelpunkte direkt im Menü (inkl. Abwärtskompatibilität für `content`, `community`, `users`).
3. **ACP-Übersicht (`Admin\DashboardController`, `views/dashboard.php`):**
   - Besucher & Seitenimpressionen (*Heute / Gestern / Monat / Gesamt*), *Benutzer & Gäste online* (inkl. Geist-Kennzeichnung & Bots), **Schnellfinder mit allen 8 Live-Zählern**, *Neue Benutzer*, *Neue Inhalte* sowie Audit-Protokoll.
4. **Vollständige Benutzerverwaltung (`Admin\UsersController`, `views/users/index.php`, `edit.php`, `signatures.php`, `groups.php`):**
   - 8 Filterfelder (*Benutzer-ID, Name/Nickname/E-Mail, Online-Tage, Gesperrt/Status, Gruppe, Rolle, Land, Bundesland/Region*).
   - Vollständige 5-Sektionen-Edit-Maske inkl. Login+Nickname, Herkunft, 8 Gaming-/Messenger-IDs, BBCode-Signatur + Signatur-Bild + Zitat + Bio + Hobbies + benutzerdefinierte Profilfelder + Plugin-Hooks `acp.user_edit_extra` / `acp.user_edit_saved`, Avatar/Foto/Sichtbarkeit, PN+Geistmodus mit Benutzerauswahl-Sperre, Profilbearbeitung sperren, Forenbeiträge `+/-` Offset, E-Mail-Benachrichtigung & Löschen.
   - Neue Seiten `user-signatures` (Signatur-Bilder) sowie Gruppen-Mitgliederlisten (Zuweisen & Entfernen) unter `groups`.
5. **Foreninformationen, Forenumfragen, `sysinfo` & `cleanup` (`Admin\ForumAdminController`, `Admin\MaintenanceController`):**
   - `forum-info` (Kennzahlen, Top-Boards, Top-Poster, 1-Klick `recount_all`), `forum-polls` (Schließen/Öffnen/Zurücksetzen/Löschen), `sysinfo` (inkl. PHP-Extensions & Speichergrößen) und `cleanup` (selektive Bereinigung + Tabellen-Optimierung + Schema-Check).

### Erstellte / geänderte Dateien (21 Dateien, 4 neu)
- `upload_files/app/Core/Schema.php`, `app/Core/AdminApp.php`
- `upload_files/app/Models/User.php`, `app/Models/Group.php`, `app/Models/Forum.php`
- `upload_files/app/Controllers/ProfileController.php`, `app/Services/BackupService.php`, `app/Lang/de/acp.php`
- `upload_files/app/Admin/DashboardController.php`, `UsersController.php`, `ConfigController.php`, `ForumAdminController.php`, `MaintenanceController.php`
- `upload_files/app/Admin/views/layout.php`, `dashboard.php`, `config/section.php`, `users/index.php`, `users/edit.php`, `users/groups.php`, `users/signatures.php` *(neu)*, `forum/info.php` *(neu)*, `forum/polls.php` *(neu)*, `misc/cleanup.php` *(neu)*, `misc/systeminfo.php`
- `upload_files/assets/css/acp.css`
- `tests/run_tests.php` *(erweitert auf 71 End-to-End-Tests)*

### Verifikation
- **PHP-8.5-Lint:** **192/192** PHP-Dateien unter `upload_files/` fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **71/71 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.

### Nächster Schritt
- **Schritt 032 (Paket 2):** Grundpaket-Frontend & alle **11 neutralen Farbdesigns** (*Petrol [Standard], Blau, Grün, Orange, Rot, Violett, Pink, Braun, Sand, Silber, Schwarz*) + saubere Layout-Hooks (`before_header`, `after_header`, `before_portal`, `after_footer`) sowie Auslagerung von `mynextgamingV3` / `mynextgamingV3 Hell` als eigenes MyNextGaming-Theme-Paket.

---

## Schritt 032 – 24.12.2026: Paket 2 – Grundpaket-Frontend, 11 neutrale Farbdesigns, Layout-Hooks & Theme-Paket-Abtrennung

### Ziel
Vollständige Finalisierung des add-on-freien 3-Spalten-Grundpaket-Frontends (`default`-Theme) mit allen **11 neutralen Farbdesigns**, 4 festen Layout-Hooks für 1-Klick-Addons sowie sauberer Abtrennung des MyNextGaming-Themes (`mynextgamingV3` & `mynextgamingV3 Hell`) als eigenes Theme-Paket außerhalb des `Core.zip`.

### Getroffene Architektur-Entscheidungen
1. **Alle 11 neutralen Farbdesigns als Single Source of Truth (`Models\Style::PRESETS`, `themes/default/theme.css`):**
   - `petrol` (*Petrol [Standard]*), `blue` (*Blau*), `green` (*Grün*), `orange` (*Orange*), `red` (*Rot*), `violet` (*Violett*), `pink` (*Pink*), `brown` (*Braun*), `sand` (*Sand*), `silver` (*Silber*), `black` (*Schwarz*).
   - Abwärtskompatible Alias-Normalisierung (`Style::normalizePreset()`: `ocean` → `blue`, `emerald` → `green`, `amber` → `orange`, `crimson` → `red`, `slate` → `silver`, `dark` → `black`) plus entsprechende CSS-Selektoren.
   - Einheitlicher, kompakter Grundpaket-Stil für alle Grundseiten (Karten, Tabellen, Buttons, Inputs, Seitenboxen) passend zu Persönlichem Bereich, Profil & BBCode-Editor.
2. **4 offizielle Layout-Hooks (`Core\App`, `themes/default/views/layout.php`, `themes/mynextgaming/views/layout.php`):**
   - `layout.before_header`, `layout.after_header`, `layout.before_portal`, `layout.after_footer` über `$renderHook(...)` + `EventBus::filter()` – 100 % Core-patch-frei für Addons aus Paket 3.
3. **Saubere Theme-Paket-Abtrennung (`Core\App::hasTheme()` / `availableThemes()`, `tests/build_release.php`):**
   - `MyNextCMS-1.0.0-Core.zip` enthält ausschließlich das `default`-Grundpaket (keine Plugins, kein `themes/mynextgaming/`).
   - Fehlt `themes/mynextgaming/`, blendet das System `mynextgamingV3` / `mynextgamingV3 Hell` im Design-Switcher & ACP automatisch aus und fällt immer sicher auf `default` zurück.
   - Neues separates Release-Archiv `releases/themes/MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` inkl. `theme.json` & `README.txt`.

### Erstellte / geänderte Dateien (13 Dateien, 1 neu)
- `upload_files/app/Models/Style.php`, `app/Core/App.php`, `app/Admin/ConfigController.php`, `app/Controllers/SiteController.php`, `app/Services/WidgetRenderer.php`
- `upload_files/app/Admin/views/config/general.php`, `config/section.php`, `misc/styles.php`
- `upload_files/themes/default/theme.css`, `themes/default/views/layout.php`
- `upload_files/themes/mynextgaming/views/layout.php`, `themes/mynextgaming/theme.json` *(neu)*
- `tests/build_release.php`, `tests/run_tests.php` *(erweitert auf 72 End-to-End-Tests)*

### Verifikation & Release-Build
- **PHP-8.5-Lint:** **192/192** PHP-Dateien unter `upload_files/` fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **72/72 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (197 Dateien, 416,1 KB) · `MyNextCMS-1.0.0.zip` (224 Dateien, 497,2 KB) · `releases/themes/MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (5 Dateien, 14,7 KB) · 10 Addon-ZIPs.

### Nächster Schritt
- **Schritt 033 (Paket 3):** Auslagerung & Bau der 7 eigenständigen 1-Klick-Addons (`top-login-bar`, `dropdown-menu`, `site-ticker`, `shoutbox`, `gallery`, `calendar`, `link-us`) – zusammen mit den 10 bestehenden Addons insgesamt **17 eigenständige 1-Klick-Addon-ZIPs** unter `releases/addons/`.

---

## Schritt 033 – 24.12.2026: Paket 3 – 7 eigenständige 1-Klick-Addons (gesamt 17 Addon-ZIPs)

### Ziel
Umsetzung und Auslagerung aller 7 neuen bzw. vom Core entkoppelten 1-Klick-Addons unter `upload_files/plugins/<slug>/` – vollständig ohne Core-Patches und paketiert als insgesamt **17 eigenständige 1-Klick-Addon-ZIPs** unter `releases/addons/`.

### Getroffene Architektur-Entscheidungen
1. **4 neue Layout- & Portal-Addons über die Layout-Hooks aus Paket 2:**
   - `plugins/top-login-bar`: Inline-Login & Quick-Action-Leiste über `layout.before_header` (inkl. PN-Badge, ACP-Statusfarben, 3 Farbstilen & ACP-Config `top-login-bar`).
   - `plugins/dropdown-menu`: 3-Ebenen-Dropdown-Menüleiste + integrierte Portalsuche über `layout.after_header` (ACP-Config `dropdown-menu`).
   - `plugins/site-ticker`: CSS-Laufband-Ticker (Crawler) mit eigenem Lauftext & automatischen News-Schlagzeilen über `layout.before_portal` + Seitenbox-Widget `site_ticker_box` (ACP-Config `site-ticker`).
   - `plugins/link-us`: Eigene Tabelle `mnc_plug_linkus_banners`, Frontend-Seite `route=link-us` mit 1-Klick kopierbarem HTML- & BBCode, Seitenbox-Widget `link_us_box`, optionaler Footer-Hinweis über `layout.after_footer` & ACP-Verwaltung `link-us-admin` (rückstandsloses `uninstall()`).
2. **3 aus dem Core-ACP-Menü entkoppelte 1-Klick-Community-Addons:**
   - `plugins/shoutbox` (*Shoutbox / Laberecke* + Widget `shoutbox_addon_box`), `plugins/gallery` (*Bildergalerie* + Widget `gallery_latest_box`), `plugins/calendar` (*Eventkalender* + Widget `calendar_upcoming_box`).
   - Statische ACP-Menüpunkte in `AdminApp::navigation()` entfernt: im reinen Grundpaket bleibt das ACP-Menü vollständig frei von Addons; nach 1-Klick-Aktivierung erscheinen die Einträge dynamisch unter **AddOns**.

### Erstellte / geänderte Dateien (16 Dateien, 14 neu)
- `upload_files/plugins/top-login-bar/plugin.json`, `Plugin.php` *(neu)*
- `upload_files/plugins/dropdown-menu/plugin.json`, `Plugin.php` *(neu)*
- `upload_files/plugins/site-ticker/plugin.json`, `Plugin.php` *(neu)*
- `upload_files/plugins/link-us/plugin.json`, `Plugin.php` *(neu)*
- `upload_files/plugins/shoutbox/plugin.json`, `Plugin.php` *(neu)*
- `upload_files/plugins/gallery/plugin.json`, `Plugin.php` *(neu)*
- `upload_files/plugins/calendar/plugin.json`, `Plugin.php` *(neu)*
- `upload_files/app/Core/AdminApp.php` *(Entfernung statischer Addon-Menüpunkte aus `misc`)*
- `tests/run_tests.php` *(erweitert auf 73 End-to-End-Tests)*

### Verifikation & Release-Build
- **PHP-8.5-Lint:** **199/199** PHP-Dateien unter `upload_files/` fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php` unter PHP 8.5.13):** **73/73 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (197 Dateien, 416,0 KB) · `MyNextCMS-1.0.0.zip` (238 Dateien, 519,9 KB) · `releases/themes/MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (5 Dateien, 14,7 KB) · **17 eigenständige Addon-ZIPs** unter `releases/addons/`.

### Nächster Schritt
- **Schritt 034 (Paket 4):** Live-Deploy & Abnahme auf `http://mynextcms.de/` als saubere **Grundpaket-Demo** (3-Spalten-Portal `default` + 11 Farbdesigns, Schema-Upgrade `ensureUpToDate()` + alle 17 Addons per 1 Klick im ACP schaltbar).

---

## Schritt 034 – 24.12.2026: Paket 4 – Live-Deploy, Schema-Upgrade & Abnahme auf `http://mynextcms.de/`

### Ziel
Vollständiges Live-Deployment aller Ergebnisse aus Paket 1–3 auf `http://mynextcms.de/` (`/home/kqkzovjx/public_html`, PHP 8.5.14), nicht-destruktives Live-Schema-Upgrade auf MySQL, Aktivierung der sauberen **Grundpaket-Demo** (3-Spalten-Portal `default` mit 11 Farbdesigns und 17 per 1 Klick im ACP schaltbaren Addons) sowie vollständiges Live-Routen-Audit.

### Durchgeführte Maßnahmen
1. **SSH-Deploy (`admin/`, `app/`, `assets/`, `plugins/`, `themes/`, `index.php`):**
   - Sauber auf `/home/kqkzovjx/public_html` ausgerollt ohne Überschreiben von `.htaccess` (cPanel-Block), `.user.ini`, `php.ini`, `config/config.php`, `uploads/` oder `storage/`. `install.php` entfernt.
   - Unix-Dateirechte für suPHP/cPanel auf `0755` (Verzeichnisse) und `0644` (Dateien) normalisiert.
2. **Live-Schema-Upgrade & Grundpaket-Demo-Konfiguration (MySQL):**
   - `Schema::ensureUpToDate()` hat alle **53 Core-Tabellen** geprüft und alle **15 neuen `mnc_users`-Spalten** (`nickname`, `sig_image_path`, `quote`, `hobbies`, `region`, `city`, `steam_id`, `battlenet_id`, `xbox_id`, `psn_id`, `ea_id`, `ghost_locked`, `pm_locked`, `profile_edit_locked`, `forum_posts_offset`) erfolgreich ergänzt.
   - Live-Konfiguration auf `site_theme = default`, `site_color_preset = petrol`, `styles.is_default = 0` gesetzt; alle **17 Addons** sind im ACP-AddOn-Manager entdeckt und per 1 Klick ein-/ausschaltbar (`0` voraktiviert → saubere Grundpaket-Demo).
3. **Live-HTTP-Audit (`http://mynextcms.de/`):**
   - **21/21 öffentliche Routen → HTTP 200 OK** (`0` Fehler, `0` PHP-Warnungen/Deprecations): `home`, `news`, `articles`, `downloads`, `links`, `forum`, `faq`, `members`, `team`, `guestbook`, `polls`, `archive`, `help`, `search`, `sitemap`, `rss`, `contact`, `login`, `register`, `imprint`, `privacy`.
   - Verifiziert im Live-HTML: `data-preset="petrol"`, `mnc-classic-grid` (3-Spalten-Portal) sowie alle 11 neutralen Farbdesigns im Design-Switcher.

### Abschlussstatus des 4-Paket-Plans
- **Alle 4 Pakete (`Schritt 031` bis `Schritt 034`) vollständig abgeschlossen, getestet & live abgenommen!**
- **Sicherheitshinweis für den Nutzer:** Der temporäre Lese-Testaccount `test-ansicht@mynextgaming.de` auf `mynextgaming.de` wird nicht mehr benötigt und kann dort nun gelöscht werden.

---

## Schritt 035 – 24.12.2026: 1:1-Feinschliff nach Live-Vergleich (ACP-Topbar, Schnellfinder-Suche, Alle Einstellungen, Avatare/Fotos, Messenger-Cleanup & IP-Bannliste)

### Ziel
Gezieltes Schließen aller im direkten Live-Vergleich zwischen `mynextgaming.de` (rein lesend) und `mynextcms.de` identifizierten Detail-Lücken – 100 % Clean-Room, PHP 8.5, inkl. Live-Deploy.

### Getroffene Architektur-Entscheidungen
1. **ACP-Topbar & Schnellfinder (`Core\AdminApp`, `Admin\views\layout.php`, `DashboardController.php`, `dashboard.php`):**
   - ACP-Kopfzeile ergänzt um Direktlink **Private Nachrichten** (mit Live-Ungelesen-Badge) sowie **aktuelles deutsches Datum & Uhrzeit**.
   - Schnellfinder auf der ACP-Übersicht erweitert um **2 echte Live-Suchfelder** (*Benutzer suchen* & *Inhalte suchen*) sowie den Zähler **Ungenutzte Konten** (`last_activity_at = 0`).
2. **Neue ACP-Werkzeuge & exakte Menü-Zuordnung:**
   - **IP-Bannliste (`banned_ips`):** In *Konfiguration → Sicherheit & Captcha* pflegbar (exakte IPv4/IPv6 + Wildcards wie `203.0.113.*`), zentral im Frontend-Kernel (`App::handleFrontend()`) mit HTTP 403 durchgesetzt (Admin-Login bleibt erreichbar).
   - **Konfiguration → Alle Einstellungen (`route=config-all`):** Kompakte Komplett-Übersicht aller 21 Konfigurationskarten inkl. Live-Statuswerten.
   - **Benutzer → Benutzeravatare (`route=user-avatars`) & Benutzerfotos (`route=user-photos`):** Eigene Verwaltungsansichten inkl. Upload, Vorschau, Sichtbarkeits-Badge, 1-Klick-Entfernen und Galerie-Avatar-Übersicht.
   - **Sonstiges → Messenger Cleanup (`route=messenger-cleanup`):** Gezielte PN-Bereinigung (beidseitig gelöschte Soft-Deletes, gelesene PNs älter als X Tage, alle PNs älter als X Tage) mit Live-Vorschau.
   - **Statistiken:** *Seitenzugriffe*, *Referrer-Links* und *Systeminformationen* sauber gebündelt; `dropdown-menu`-Addon hängt sich automatisch unter **Navigation** ein.
3. **Grundpaket-Frontend (`themes/default/views/home.php`, `Services\WidgetRenderer.php`, `Models\Navigation.php`):**
   - Startseiten-News-Kacheln zeigen optionale Vorschaubilder (`teaser_image`) automatisch im 16:9-Kopfrahmen.
   - `nav_interactive` und Standard-Seed zeigen Links zu optionalen Addons (`gallery`, `calendar`, `shoutbox`, `link-us`) ausschließlich bei aktiviertem 1-Klick-Addon.

### Erstellte / geänderte Dateien (16 Dateien, 3 neu)
- `upload_files/app/Core/Schema.php`, `app/Core/App.php`, `app/Core/AdminApp.php`
- `upload_files/app/Admin/DashboardController.php`, `ConfigController.php`, `UsersController.php`, `MaintenanceController.php`
- `upload_files/app/Admin/views/layout.php`, `dashboard.php`, `config/security.php`, `config/all.php` *(neu)*, `users/media_list.php` *(neu)*, `misc/messenger_cleanup.php` *(neu)*
- `upload_files/plugins/dropdown-menu/Plugin.php`, `upload_files/themes/default/views/home.php`, `upload_files/app/Services/WidgetRenderer.php`, `upload_files/app/Models/Navigation.php`
- `tests/run_tests.php` *(erweitert auf 74 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **202/202** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **74/74 bestanden**, **0 fehlgeschlagen**, **0 Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (200 Dateien, 423,4 KB) · `MyNextCMS-1.0.0.zip` (241 Dateien, 527,2 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** Erfolgreich ausgerollt (`DEPLOY35_OK`), Schema geprüft (53 Tabellen), HTTP 200 OK verifiziert.

---

## Schritt 036 – 24.12.2026: Inhalts-Kategorien 1:1 mit Kategorie-Bildern (Icon-Upload, Galerie-Auswahl, Bearbeiten & Frontend-Ausgabe) + ACP-Link im neuen Tab

### Ziel
Umsetzung der vollständigen 1:1-Kategorieverwaltung unter *ACP → Inhalte → Kategorien* (`route=content-categories`) inklusive **Kategorie-Bildern / Icons** (Upload, Galerie-Auswahl mit Live-Vorschau, Bearbeiten bestehender Kategorien, Inhalts-Zähler pro Kategorie & automatische Anzeige im Frontend) sowie Öffnen aller Frontend-ACP-Links in einem neuen Browser-Tab.

### Getroffene Architektur-Entscheidungen
1. **Frontend-ACP-Links im neuen Tab:**
   - Alle 8 Frontend-Links auf `admin/index.php` (`WidgetRenderer.php`, `plugins/top-login-bar/Plugin.php`, `themes/default/views/home.php` & `layout.php`, `themes/mynextgaming/views/home.php` & `layout.php`) mit `target="_blank" rel="noopener"` versehen.
2. **Kategorie-Bilder, Zähler & Bearbeitung (`Models\Content`, `Models\Weblink`, `Admin\ContentAdminController`):**
   - `Content::findCategory()`, `Content::updateCategory()`, `Content::listCategoriesWithCounts()` (inkl. `mnc_contents` + `mnc_links`), `Content::listCategoryImages()` (Scan von `uploads/catimages/`), `Content::categoryImageUsageCounts()` und `Content::clearCategoryImage()`.
   - `Content::findById()`, `findBySlug()`, `listByType()`, `latestPublished()` sowie `Weblink::findById()` & `listLinks()` liefern nun automatisch `cat.teaser_image AS category_image`.
   - `ContentAdminController::categories()` unterstützt `create`, `update` (`?edit=<id>`), `delete`, `upload_icon` („Neues Icon hochladen“ via `ImageUploader` nach `uploads/catimages/`, max. 2 MB / 512×512 px, GD-Re-Encoding) sowie `delete_icon` (Path-Guard + Referenz-Bereinigung).
   - **Wichtiger Sicherheits-/Regex-Fix in `Core\Security::sanitizeUrl()`:** Relative Pfade unter `uploads/...`, `assets/...` und `themes/...` werden nun exakt erhalten statt fälschlich um `https://` ergänzt zu werden (direkt durch End-to-End-Test 75 entdeckt und behoben).
3. **ACP-Ansicht & Frontend-Ausgabe (`views/content/categories.php`, `content/list.php`, `show.php`, `links.php`, `home.php`):**
   - ACP: Kompaktes 2-Spalten-Layout mit Live-Vorschau, Dropdown + Direkt-Upload, Entfernen-Checkbox, Inhalts-Zähler, Bearbeiten-Button sowie darunterliegender visueller Icon-Galerie (*Kategorie-Bilder / Icons verwalten*) mit 1-Klick-„Wählen“- und „Löschen“-Aktion.
   - Frontend: Automatische Darstellung des Kategorie-Bildes in News-/Artikel-/Download-Listen (`list.php`), Einzelansichten (`show.php`), Weblinks (`links.php`) sowie auf der Startseite beider Themes (`default` & `mynextgaming`) als sauberer Fallback, wenn kein eigenes Teaser-Bild gesetzt ist.

### Erstellte / geänderte Dateien (12 Dateien)
- `upload_files/app/Core/Security.php`
- `upload_files/app/Models/Content.php`, `app/Models/Weblink.php`
- `upload_files/app/Admin/ContentAdminController.php`
- `upload_files/app/Admin/views/content/categories.php`, `app/Admin/views/content/edit.php`
- `upload_files/themes/default/views/content/list.php`, `show.php`, `links.php`, `home.php`
- `upload_files/themes/mynextgaming/views/home.php`
- `tests/run_tests.php` *(erweitert auf 75 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **202/202** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **75/75 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (201 Dateien, 429,6 KB) · `MyNextCMS-1.0.0.zip` (242 Dateien, 533,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (5 Dateien, 15,0 KB) · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** Erfolgreich ausgerollt (`DEPLOY36_OK`), `uploads/catimages/` (`0755`) angelegt, `home`, `news`, `articles`, `downloads`, `links` & `admin/index.php` → **HTTP 200 OK**.

---

## Schritt 037 – 24.12.2026: Systematischer 75-Seiten-ACP-Tiefenscan & 1:1-Vollparität (Inhalte/Themen/Massenaktionen, FAQ-Edit+Verschieben, Navbox-1-Klick-Zonen, Grafikarchiv-Ordner, Gästebuch-Filter/Bulk, Umfragen-Edit/Reset, Forum-Edit, Infomailer 2.0 & Konfiguration)

### Ziel
Vollständiger, eigenständiger 1:1-Tiefenabgleich aller **75 Grundsystem-ACP-Seiten** auf `mynextgaming.de` (rein lesend, jedes Formular, Feld und jede Aktion) gegen MyNextCMS und direkte Umsetzung sämtlicher identifizierten Grundpaket-Funktionslücken – 100 % Clean-Room, PHP 8.5, inkl. Live-Schema-Upgrade und Live-Deploy.

### Getroffene Architektur-Entscheidungen
1. **Schema-Erweiterung auf 54 Core-Tabellen (`Core\Schema`):**
   - Neue Tabelle `mnc_content_themes` (Inhalts-Themen unterhalb/neben Kategorien) sowie Spalten-Upgrades `mnc_contents.theme_id` und `mnc_faqs.subtitle` (*Erläuterung*), idempotent über `Schema::ensureUpToDate()`.
2. **Inhalte & F.A.Q. 1:1 (`Models\Content`, `Models\Faq`, `ContentAdminController`, `FaqAdminController`, `AdminApp`):**
   - **Inhalts-Übersicht (`route=contents`):** Filterleiste mit ID-Suche, Kategorie, Thema, Typ, Status & Volltextsuche, sortierbare Spaltenköpfe (Status, Titel, Kategorie & Thema, Datum, Typ, ID), Paginierung, Frontend-Direktlink (`&nearr;`), Vorschaubild sowie **Massenaktionen** (`content_id[]` + „Alle markieren“: *Freigeben*, *Sperren/Entwurf*, *Archivieren*, *Löschen*).
   - **Inhalts-Themen (`route=content-themes`):** Eigener ACP-Menüpunkt unter *Inhalte → Themen* mit Anlegen, Bearbeiten, Löschen und Inhalts-Zähler.
   - **Inhalt bearbeiten (`route=content-edit`):** Thema-Auswahl (`theme_id`), Veröffentlichungsdatum (`datetime-local`) sowie direkter Teaser-Bild-Upload (`teaser_image_file`) mit Vorschau & Entfernen-Option.
   - **F.A.Q. 1:1 (`route=faqs`):** Kategorien bearbeiten, Mindeststatus setzen, **beim Löschen einer Kategorie vorhandene Fragen optional in eine Ziel-Kategorie verschieben**, FAQ-Einträge bearbeiten (inkl. kurzer *Erläuterung* `subtitle`, sichtbar auch im Frontend `site/faq.php`), Aktiv/Versteckt-Toggle & Kategorie-Filter.
3. **Navigation, Grafikarchiv, Gästebuch, Umfragen, Forum & Infomailer 2.0:**
   - **Navboxen / Seitenboxen (`route=widgets`):** Zonen-gruppierte Übersicht (*Oben, Links, Rechts, Unten*) mit **1-Klick-Steuerung** (`↑`/`↓`, `Freigeben`/`Sperren`, direkter Zonenwechsel `Oben`/`Links`/`Rechts`/`Unten`).
   - **Grafikarchiv (`route=media`):** Whitelist-Ordnerumschalter (`uploads/media/`, `uploads/catimages/`, `uploads/avatars/`, `uploads/photos/`) inkl. Upload in den aktiven Ordner und 1-Klick-BBCode-Feld.
   - **Gästebuch (`route=guestbook`):** Filterleiste (Autor, Status, Von/Bis-Datum, Einträge pro Seite), Paginierung, **Eintrag bearbeiten** sowie **Massenaktionen** (*Markierte aktivieren*, *ausblenden*, *löschen*).
   - **Portal-Umfragen (`route=polls`):** Bestehende Umfragen **bearbeiten**, Ablaufdatum (`datetime-local`), **Stimmen zurücksetzen** sowie Ergebnis-Balken direkt im ACP.
   - **Forum (`route=forum-boards`, `route=forum-ranks`):** Bestehende Foren-Kategorien/Boards und Forenränge direkt **bearbeiten**.
   - **Infomailer 2.0 (`route=infomailer`):** **3 Tabs** (*E-Mail versenden*, *Private Nachricht (PN) an Zielgruppe*, *Benutzer-Opt-In verwalten*), erweiterte Zielgruppen (*Aktiv in X Tagen*, *Manuelle Benutzer-IDs*) und **„Test-Nachricht an mich senden“**.
4. **Konfiguration & Durchsetzung (`ConfigController`, `Auth`, `layout.php`, `home.php`):**
   - Stammdaten ergänzt um *Seitentitel-Präfix/-Suffix*, *Copyright* & *DB-Backup-Hinweis*; Meta ergänzt um *Autor*, *Herausgeber*, *Copyright*, *Favicon* & *Robots* (live im `<head>` von `layout.php`).
   - Startseite ergänzt um konfigurierbare **Begrüßungsbox** (An/Aus, Titel, BBCode-Text – live auf `home.php` beider Themes).
   - Forum-Konfiguration ergänzt um *Doppelpost-Sperre*, *Editierungszeit*, *Schnellantwort*, *Wer war heute online*, *Geburtstage* & *Ähnliche Themen*.
   - Zensur- & Bannfunktionen ergänzt um **gesperrte Benutzernamen** (`censor_usernames`) und **gesperrte E-Mail-Domains** (`censor_emails`, Wildcard `*`), live durchgesetzt in `Auth::register()` (inkl. `register_min_password_len`).

### Erstellte / geänderte Dateien (37 Dateien, 1 neu)
- `upload_files/app/Core/Schema.php`, `AdminApp.php`, `Auth.php`
- `upload_files/app/Models/Content.php`, `Faq.php`, `Navigation.php`, `Guestbook.php`, `Poll.php`, `Forum.php`
- `upload_files/app/Admin/ContentAdminController.php`, `FaqAdminController.php`, `NavigationAdminController.php`, `DesignMediaController.php`, `CommunityAdminController.php`, `ForumAdminController.php`, `InfomailerController.php`, `ConfigController.php`
- `upload_files/app/Admin/views/content/index.php`, `edit.php`, `themes.php` *(neu)*, `faq/index.php`, `navigation/widgets.php`, `misc/media.php`, `misc/infomailer.php`, `community/guestbook.php`, `community/polls.php`, `forum/boards.php`, `forum/ranks.php`, `config/general.php`, `config/frontpage.php`, `config/section.php`, `config/security.php`
- `upload_files/themes/default/views/site/faq.php`, `home.php`, `layout.php`, `upload_files/themes/mynextgaming/views/home.php`
- `tests/run_tests.php` *(erweitert auf 76 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **76/76 bestanden**, **0 fehlgeschlagen**, **0 Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (202 Dateien, 449,5 KB) · `MyNextCMS-1.0.0.zip` (243 Dateien, 553,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (5 Dateien, 15,0 KB) · **17 Addon-ZIPs**.
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** Erfolgreich ausgerollt (`DEPLOY37_OK`), Live-MySQL auf **54 Core-Tabellen** aktualisiert (`content_themes=YES`, `contents.theme_id=YES`, `faqs.subtitle=YES`), alle geprüften Routen (`home`, `news`, `articles`, `downloads`, `links`, `forum`, `faq`, `guestbook`, `polls`, `admin/index.php`) → **HTTP 200 OK**.

---

## Schritt 038 – 24.12.2026: Inhalt verfassen / bearbeiten 1:1 (Inline „Neues Thema erstellen“, Autor, Mehrfach-Bildupload + `[img]`-Einfügen, Zähler/Zeit zurücksetzen & Duplizieren)

### Ziel
Abgleich der vollständigen Bearbeitungsmaske `contentcompose&step=3` auf `mynextgaming.de` (rein lesend) und 1:1-Nachrüstung aller fehlenden Komfortfunktionen direkt in *ACP → Inhalte → Neuer Beitrag / Inhalt bearbeiten* (`route=content-edit`).

### Getroffene Architektur-Entscheidungen
1. **Inline-Thema erstellen (`Content::findOrCreateTheme()`, `ContentAdminController::edit()`, `views/content/edit.php`):**
   - Direkt neben dem Themen-Dropdown gibt es das Feld **„Neuen Themenbereich erstellen“** (`new_theme_title`): Ist das gesuchte Thema noch nicht vorhanden, genügt die Eingabe direkt im Formular – beim Speichern wird es automatisch angelegt (oder bei identischem Namen wiederverwendet) und dem Beitrag zugeordnet.
2. **Vollständige 1:1-Bearbeitungsfunktionen:**
   - **Editierbarer Autor** (`author_name`), **Mehrfach-Bildupload** (`attachment_upload[]` mit `multiple`) + 1-Klick-Button **`[img] einfügen`** direkt in das Inhaltsfeld.
   - Beim Bearbeiten bestehender Inhalte: Checkboxen **„Zeit auf jetzt aktualisieren“** (`reset_time`), **„Aufruf- & Download-Zähler zurücksetzen“** (`reset_counter`) sowie Button **„Als Kopie duplizieren“** (`Content::duplicate()`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Models/Content.php`
- `upload_files/app/Admin/ContentAdminController.php`
- `upload_files/app/Admin/views/content/edit.php`
- `tests/run_tests.php` *(Test 76 um Inline-Thema, Autor, Zähler-Reset & Duplizieren erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** PHP-Dateien fehlerfrei (`0` Fehler).
- **Testsuite (`tests/run_tests.php`):** **76/76 bestanden**, **0 fehlgeschlagen**, **0 Warnungen/Deprecations**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (202 Dateien, 451,1 KB) · `MyNextCMS-1.0.0.zip` (243 Dateien, 555,4 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Erfolgreich ausgerollt (`DEPLOY38_OK`), HTTP 200 OK verifiziert.

---

## Schritt 039 – 24.12.2026: Sub-Screen-Tiefenabgleich & Vervollständigung (Inhalts-Ablaufdatum/Optionen/Anhang-Anzeigeart, Foren-Ankündigungen/Präfixe/Smilies Edit + Smilie-Upload & Umfragen-Limits)

### Ziel
Vollständiger Abgleich sämtlicher mehrstufiger Unter- und Bearbeitungsformulare (`contentcompose&step=3` für News/Downloads/Links, `foruminfo`, `praefix`, `smilies`, `pollcompose`, `useredit`, `usergroup`, `userprofilefields`) auf `mynextgaming.de` (rein lesend) und gezieltes Schließen aller verbliebenen Unterformular-Lücken.

### Getroffene Architektur-Entscheidungen
1. **8 neue Spalten via `Schema::ensureUpToDate()` (`Core\Schema`):**
   - `mnc_contents`: `expires_at` (Ablaufdatum), `allow_rating` (Bewertungen erlauben), `allow_print` (Druck-/PDF-Ansicht erlauben), `attachment_display_mode` (`gallery` vs. `inline_only`).
   - `mnc_polls`: `description` (Beschreibung), `starts_at` (Startzeitpunkt), `max_votes` (automatisches Schließen bei Erreichen der Stimmenzahl), `hide_results` (Ergebnisse bis Ablauf verstecken).
2. **Inhalte-Editor & Frontend (`Models\Content`, `ContentAdminController`, `ContentController`, `content/edit.php`, `content/show.php`):**
   - Gültigkeitszeitraum (`Gültig ab` + `Gültig bis`) live im Frontend durchgesetzt (abgelaufene Beiträge liefern für Besucher HTTP 404 und verschwinden aus Listen/Startseite, bleiben im ACP aber bearbeitbar).
   - Pro Beitrag steuerbar: *Bewertungen erlauben*, *Druckansicht/PDF anzeigen*, *Anzeigeart für Anhänge* (`Galerie-Kasten` vs. `Nur hochladen für [img]`), *Dateigröße in KB* (für externe Downloads), *Alle Anhänge löschen* sowie *Inhalt direkt löschen*.
3. **Foren-Ankündigungen, Präfixe, Smilies & Umfragen (`ForumExtras`, `Forum`, `Poll`, `ForumAdminController`, `CommunityAdminController`):**
   - **Foren-Ankündigungen (`route=forum-notices`):** Vollständig bearbeitbar (`?edit=<id>`) inkl. Gültigkeitszeitraum (`starts_at` / `ends_at`).
   - **Forum-Präfixe (`route=forum-prefixes`):** Vollständig bearbeitbar (`?edit=<id>`) inkl. Board-Namen in der Tabelle.
   - **Smilies (`route=smilies`):** Vollständig bearbeitbar (`?edit=<id>`) inkl. direktem Smilie-Bildupload nach `uploads/smilies/`.
   - **Portal-Umfragen (`route=polls`):** Beschreibung, Startzeitpunkt, `max_votes` (mit Auto-Schließen in `Poll::vote()`) und `hide_results`.

### Erstellte / geänderte Dateien (16 Dateien)
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Models/Content.php`, `ForumExtras.php`, `Forum.php`, `Poll.php`
- `upload_files/app/Controllers/ContentController.php`, `themes/default/views/content/show.php`
- `upload_files/app/Admin/ContentAdminController.php`, `ForumAdminController.php`, `CommunityAdminController.php`
- `upload_files/app/Admin/views/content/edit.php`, `forum/notices.php`, `forum/prefixes.php`, `forum/smilies.php`, `community/polls.php`
- `tests/run_tests.php` *(erweitert auf 77 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **77/77 bestanden**, **0 fehlgeschlagen**, **0 Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (202 Dateien, 455,3 KB) · `MyNextCMS-1.0.0.zip` (243 Dateien, 559,6 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** Ausgerollt (`DEPLOY39_OK`), alle 8 neuen Spalten auf Live-MySQL verifiziert, `uploads/smilies/` (`0755`) angelegt, alle geprüften Routen → **HTTP 200 OK**.

---

## Schritt 040 – 24.12.2026: Klassisches Smaragd-ACP-Design (100 % Clean-Room)

### Ziel
Optische Neugestaltung des MyNextCMS-ACP im vertrauten, klaren **klassischen Smaragd- & Hell-Salbei-Admin-Stil** (54px-Smaragd-Kopfzeile mit zweizeiligem Benutzer-/Datum-/Versionsblock, helle 224px-Salbei-Navigation mit waldgrünen Kategoriebalken, scharfen `3px`-Karten mit Smaragd-Kopfzeilen und mintfarbenen Tabellenköpfen) – vollständig eigenständig geschrieben (0 Zeilen Fremd-CSS/Grafiken, voll mobil-ready).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/assets/css/acp.css` *(komplett neu gestaltet im klassischen Smaragd-/Hell-Salbei-Stil)*
- `upload_files/app/Admin/views/layout.php` *(zweizeilige Smaragd-Kopfzeile mit „Angemeldet als“, Abmelden, Private Nachrichten, Webseite, deutschem Datum & Edition)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** Dateien fehlerfrei.
- **Testsuite (`tests/run_tests.php`):** **77/77 bestanden**, **0 Warnungen/Deprecations**, **100 % Clean-Room**.
- **Release-ZIPs:** `MyNextCMS-1.0.0-Core.zip` (456,0 KB) · `MyNextCMS-1.0.0.zip` (560,2 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Ausgerollt (`DEPLOY40_OK`), `acp.css` & `admin/index.php` → **HTTP 200 OK**.

---

## Schritt 041 – 24.12.2026: Bildgrößen-Einstellungen (Beiträge, Kommentare & Signaturen)

### Ziel
Umsetzung der automatischen Bildgrößenanpassung (Breite × Höhe in Pixeln, separat ein-/ausschaltbar für Benutzereingaben/Beiträge sowie für Signaturen) inklusive Live-Durchsetzung im Frontend-CSS beider Themes (`default` & `mynextgaming`) sowie komfortabler Pflege an beiden Stellen im ACP (*Stammdaten & Allgemein* sowie *Avatare & Bildgrößen*).

### Getroffene Architektur-Entscheidungen
1. **Neue Konfigurationswerte & Defaults (`Core\Schema`):**
   - `text_imgresize` (Standard `true`), `image_resize_width` (`800` px, Bereich `100–2560`), `image_resize_height` (`600` px, Bereich `100–2560`).
   - `user_imgresize` (Standard `true`), `sig_image_max_width` (`500` px, Bereich `60–1600`), `sig_image_max_height` (`150` px, Bereich `40–600`).
2. **Dynamisches Frontend-CSS (`Core\App::buildImageResizeCss()`, `themes/default/views/profile/show.php`):**
   - Generiert strikt geklammerte CSS-Regeln direkt im `<style>`-Block beider Themes:
     - Aktiv für Beiträge/Eingaben: `.mnc-bb-img,.mnc-content-body img,.mnc-post-att-img img{max-width:min(100%,{W}px);max-height:{H}px;width:auto;height:auto;object-fit:contain;}` (Klick öffnet weiterhin die Lightbox in Originalgröße).
     - Aktiv für Signaturen: `.mnc-forum-sig img,.mnc-profile-sig img,.mnc-sig-img{max-width:min(100%,{SW}px);max-height:{SH}px;width:auto;height:auto;object-fit:contain;}`.
     - Profil-Signaturbox in `profile/show.php` um Klasse `.mnc-profile-sig` ergänzt.
3. **ACP-Oberfläche & Navigation (`ConfigController`, `AdminApp`, `views/config/general.php`, `views/config/section.php`):**
   - Alle 6 Bildgrößen-Optionen direkt unter *Konfiguration → Stammdaten & Allgemein* (`route=config`) **und** unter *Konfiguration → Avatare & Bildgrößen* (`route=config-section&s=avatars`) pflegbar; Menüpunkt & Übersichtskarte entsprechend beschriftet.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Core/Schema.php`, `app/Core/App.php`, `app/Core/AdminApp.php`
- `upload_files/app/Admin/ConfigController.php`
- `upload_files/app/Admin/views/config/general.php`, `app/Admin/views/config/section.php`
- `upload_files/themes/default/views/profile/show.php`
- `tests/run_tests.php` *(erweitert auf 78 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **78/78 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (202 Dateien, 457,7 KB) · `MyNextCMS-1.0.0.zip` (243 Dateien, 561,9 KB) · Theme-ZIP (15,0 KB) · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** Erfolgreich ausgerollt (`DEPLOY41_OK`) & Live-CSS im Frontend verifiziert.

---

## Schritt 042 – 24.12.2026: Design-Switcher-Hotfix („… Ihr Design!“ Session-Auflösung nach `Session::start()`)

### Ziel
Behebung des Fehlers, durch den die Seitenbox **„… Ihr Design!“** (`design_switcher` → `route=switch-theme`) im echten Browser-Betrieb auf `http://mynextcms.de/` das gewählte Farbdesign bzw. Theme nicht übernahm.

### Ursache & Lösung
1. **Lifecycle-Reihenfolge (`Core\App`):** `index.php` bootet `App::bootFromConfig()` vor dem Aufruf von `Session::start()` in `App::handleFrontend()`. Dadurch war `$_SESSION['_mnc_theme_choice']` im Konstruktor im echten HTTP-Request immer leer, sodass `resolvedTheme`, `resolvedPreset`, `activeStyleCss` und die `View`-Suchpfade fest auf dem Standardwert blieben.
   - **Fix:** Auslagerung der kompletten Theme-/Style-/View-Auflösung in `App::resolveActiveThemeAndView()` und erneuter Aufruf direkt nach `Session::start()` am Anfang von `App::handleFrontend()`.
2. **Sofort-Wechsel per Dropdown (`Services\WidgetRenderer`):** `<select name="theme_choice">` um `onchange="this.form.submit()"` ergänzt (Wechsel klappt sofort bei Auswahl sowie weiterhin über den „Los“-Button).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Core/App.php`
- `upload_files/app/Services/WidgetRenderer.php`
- `tests/run_tests.php` *(erweitert auf 79 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** PHP-Dateien fehlerfrei (`0` Fehler).
- **Automatisierte Testsuite (`tests/run_tests.php`):** **79/79 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (202 Dateien, 457,8 KB) · `MyNextCMS-1.0.0.zip` (243 Dateien, 562,1 KB).
- **Live-Deploy & Live-Session-Test (`http://mynextcms.de/`):** Ausgerollt (`DEPLOY42_OK`), Live-POST auf `default:blue` & `mynextgaming:dark` erfolgreich verifiziert.

---

## Schritt 043 – 24.12.2026: Vollständiges 100-Screen-ACP-Audit & Live-Verdrahtung aller Detail-Einstellungen

### Ziel
Systematische Prüfung aller 11 ACP-Menügruppen, aller Untermenüs, aller Bearbeitungs-Unterformulare (**100 gerenderte ACP-Screens**) und aller Formularfelder – inklusive Behebung aller bisher hart-codierten oder unverdrahteten Optionen sowie Ergänzung der letzten fehlenden Konfigurations-Detailfelder aus dem Feld-für-Feld-Vergleich.

### Getroffene Architektur-Entscheidungen
1. **Automatisierter 100-Screen-ACP-Audit:**
   - Alle 100 Haupt-, Unter- und Bearbeitungsseiten im ACP gegen eine voll befüllte Test-DB gerendert: **100/100 HTTP 200**, **0 PHP-Warnungen**, **0 defekte interne ACP-Links**.
2. **Bisher hart-codierte / unverdrahtete ACP-Optionen live angeschlossen:**
   - `DashboardController`: `backup_reminder_days` aus Konfiguration statt hart `14` Tagen (`0` = Warnung aus).
   - `ContentController`: `content_news_per_page`, `content_articles_per_page`, `content_downloads_per_page` (statt hart `10`), `content_teaser_len` (statt hart `240`), globale `download_require_terms` & `download_min_role`, `comment_moderate`, `comment_max_len` & `comment_order` (`asc`/`desc` in `Comment::listForTarget()`).
   - `CommunityController` (Gästebuch): `guestbook_per_page` (statt hart `12`), `guestbook_guests_allowed`, `guestbook_moderate`, `guestbook_enabled`, `guestbook_title`, `guestbook_welcome`, `guestbook_max_len`.
   - `ProfileController`: `member_list_public`, `member_per_page` (statt hart `24`), `member_allow_ghost`, `member_allow_delete`.
   - `StatsAndBanners::recordVisit()`: `stats_tracking_enabled`, `referer_tracking_enabled` & `referer_filter` live berücksichtigt.
   - `themes/default/views/layout.php` & `themes/mynextgaming/views/layout.php`: Vollständig angeglichene Meta-Ausgabe (`site_title_prefix`/`suffix`, `meta_author`, `meta_author_email`, `meta_publisher`, `meta_copyright`, `meta_robots`, `meta_robots_revisit`, `meta_favicon`, `site_bodyclass`).
3. **Ergänzte Konfigurations-Detailfelder (`ConfigController`, `views/config/*`, `Schema`):**
   - **Meta & SEO (`s=meta`):** `meta_author_email`, `meta_robots_revisit`, `site_bodyclass`.
   - **E-Mail & SMTP (`config-mailer`):** `contact_page_title`, `contact_page_text`, `mail_footer_text`, `mail_footer_html` (live in `Mailer::send()` & `site/contact.php`).
   - **Startseite (`config-frontpage`):** `frontpage_title`.
   - **Sicherheit & Captcha (`config-security`):** `captcha_bypass_role` (live via `Captcha::setBypassed()`), `banned_referrers` (live HTTP 403 in `App::handleFrontend()`).
   - **Downloads (`s=downloads`):** `download_min_role`, `download_terms_text` (live in `content/show.php`).
   - **Kommentare (`s=comments`):** `comment_order`.
   - **Gästebuch (`s=guestbook`):** `guestbook_enabled`, `guestbook_title`, `guestbook_welcome`, `guestbook_max_len`.
   - **Mitglieder (`s=member`):** `member_per_page`, `member_name_min`, `member_name_max`, `member_allow_ghost`, `member_allow_delete`, `member_allow_design_switch` (live in `WidgetRenderer`, `SiteController` & `App`).
   - **Statistik & Referer (`s=stats`):** `referer_filter`.
   - **Rechtliches & Social (`config-legal`):** `legal_liability`, `social_facebook`, `social_tiktok`.

### Erstellte / geänderte Dateien (24 Dateien)
- `upload_files/app/Core/Schema.php`, `app/Core/App.php`
- `upload_files/app/Services/Captcha.php`, `app/Services/Mailer.php`, `app/Services/WidgetRenderer.php`
- `upload_files/app/Models/StatsAndBanners.php`, `app/Models/Comment.php`
- `upload_files/app/Controllers/ContentController.php`, `CommunityController.php`, `SiteController.php`, `ProfileController.php`
- `upload_files/app/Admin/DashboardController.php`, `ConfigController.php`
- `upload_files/app/Admin/views/config/mailer.php`, `security.php`, `frontpage.php`, `legal.php`, `section.php`
- `upload_files/themes/default/views/layout.php`, `content/show.php`, `community/guestbook.php`, `site/contact.php`
- `upload_files/themes/mynextgaming/views/layout.php`
- `tests/run_tests.php` *(erweitert auf 80 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** PHP-Dateien fehlerfrei (`0` Fehler).
- **100-Screen-ACP-Audit:** **100/100** Screens HTTP 200, **0** defekte interne Links, **0** Warnungen.
- **Automatisierte Testsuite (`tests/run_tests.php`):** **80/80 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (202 Dateien, 462,9 KB) · `MyNextCMS-1.0.0.zip` (243 Dateien, 567,4 KB) · Theme-ZIP (15,3 KB) · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** Ausgerollt (`DEPLOY43_OK`), alle geprüften Live-Routen → **HTTP 200 OK**.

---

## Schritt 044 – 24.12.2026: Einheitliches Quellen-Feld im Inhalts-Editor (`source_text`, 1 Feld für URL, `Name | URL`, BBCode & mehrere Zeilen)

### Ziel
Zusammenführung der bisher zwei getrennten Felder (*Externe Quelle – Name* und *Externe Quelle – URL*) in *ACP → Inhalte → Neuer Beitrag / Inhalt bearbeiten* zu **einem einzigen, komfortablen `Quelle`-Feld** (genau wie auf `mynextgaming.de`, inkl. mehrerer Quellen je Zeile und BBCode-Links).

### Getroffene Architektur-Entscheidungen
1. **Schema-Erweiterung (`Core\Schema`):** Neue Spalte `mnc_contents.source_text` (`TEXT NULL`, idempotent via `Schema::ensureUpToDate()`), 100 % abwärtskompatibel zu bestehenden `source_name`/`source_url`-Daten.
2. **ACP-Editor & Speicherung (`Admin\ContentAdminController`, `views/content/edit.php`, `Models\Content`):**
   - Ein einziges Textarea-Feld `Quelle (optional)` (`source_text`): akzeptiert reine URLs (`https://...`), `Name | https://...`, BBCode `[url=https://...]Name[/url]` sowie mehrere Quellen zeilenweise.
   - Bestehende Einträge mit `source_name` / `source_url` werden automatisch in das Feld vorbelegt; `Content::duplicate()` kopiert `source_text` mit.
3. **Frontend-Ausgabe (`themes/default/views/content/show.php`):**
   - Rendert jede nicht-leere Quellenzeile XSS-sicher (URL als Domain-Link, `Name | URL` als benannter Link, BBCode via `Bbcode::toHtml()`) und zeigt bei mehreren Zeilen automatisch „Quellen:“.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/Schema.php`, `app/Models/Content.php`
- `upload_files/app/Admin/ContentAdminController.php`, `app/Admin/views/content/edit.php`
- `upload_files/themes/default/views/content/show.php`
- `tests/run_tests.php` *(Test 80 um Mehrzeilen-URL + BBCode-Quelle erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** Dateien fehlerfrei · **Testsuite:** **80/80 bestanden** (0 Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (463,9 KB) · `MyNextCMS-1.0.0.zip` (568,4 KB).
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** `mnc_contents.source_text` live angelegt & verifiziert (`DEPLOY44_OK`).

---

## Schritt 045 – 24.12.2026: Inhalts-Editor 2.0 (2-Spalten-Layout, HTML5 Drag-&-Drop Teaser-Bildupload vor dem ersten Speichern & Live-Bilderkarten)

### Ziel
Neugestaltung der Inhalts-Bearbeitungsmaske (*ACP → Inhalte → Neuer Beitrag / Inhalt bearbeiten*) im klaren klassischen 2-Spalten-Layout mit 2-Zeilen-Auswahlbox für die **Anzeigeart (Teaser-Bilder)** und echtem **HTML5-Drag-&-Drop-Sofortupload** (inkl. GIF/JPG/PNG/WebP), sodass Bilder bereits **vor dem ersten Speichern** hochgeladen und ohne Textverlust direkt per 1 Klick als `[img]` eingefügt oder als Teaser-Bild übernommen werden können.

### Getroffene Architektur-Entscheidungen
1. **AJAX-Sofortupload & Vorab-Verknüpfung (`Services\AttachmentUploader`, `Core\AdminApp`, `Admin\ContentAdminController`):**
   - `AttachmentUploader`: `gif` (`image/gif`) ergänzt sowie `attachOrphanIds()` zum sicheren Zuordnen vorab hochgeladener Bilder (`target_id = 0`, `owner_id = admin`) beim ersten Speichern eines neuen Beitrags.
   - Neue geschützte ACP-POST-Route `route=content-upload` (`ContentAdminController::uploadImages()`, JSON-Antwort, CSRF-geschützt) für Mehrfach-Sofortupload, Einzel-Löschen und Alle-Löschen ohne Seitenreload.
2. **2-Spalten-Editor-Layout & Smaragd-Fußleiste (`views/content/edit.php`, `assets/css/acp.css`):**
   - Strukturierte 2-Spalten-Zeilen (`.mnc-edit-row`: links Bezeichnung & Hilfetext, rechts Steuerung), 2-Zeilen-Auswahlbox `.mnc-listbox-2` für *Anzeigeart (Teaser-Bilder)*, gestrichelte HTML5-Dropzone `.mnc-dropzone` + `Upload starten`, Live-Vorschaukarten (`.mnc-upload-grid`) mit `[img] einfügen`, `Teaser`-Übernahme & Löschen, einheitliches `Quelle`-Feld, 2-Spalten-Optionen, Gültigkeitszeitraum und klassische Smaragd-Fußleiste (*Abbrechen* / *Duplizieren* / *Löschen* / *Speichern*).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Services/AttachmentUploader.php`, `app/Core/AdminApp.php`
- `upload_files/app/Admin/ContentAdminController.php`, `app/Admin/views/content/edit.php`
- `upload_files/assets/css/acp.css`
- `tests/run_tests.php` *(Test 80 um Vorab-Upload-Verknüpfung & AJAX-Delete erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** Dateien fehlerfrei · **Testsuite:** **80/80 bestanden** (0 Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (468,4 KB) · `MyNextCMS-1.0.0.zip` (572,9 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Exakt 1:1 nach Screenshot bereinigt (ohne extra *Teaser-Vorschaubild*-/*Kurz-Teaser*-/*URL-Slug*-Felder; Download-/Link-Felder nur beim jeweiligen Typ; 5-Felder-Gültigkeitszeitraum `TT MM JJJJ SS:MM`; Optionen inkl. *Freigabe*, *Zeit aktualisieren*, *Zähler zurücksetzen*, *löschen*, *duplizieren*), ausgerollt (`DEPLOY45B_OK`) & HTTP 200 OK verifiziert.


---

## Schritt 046 – 24.12.2026: Einheitliches 2-Spalten-Smaragd-Tabellenlayout auf allen ACP-Formularen (1:1-Vollvereinheitlichung)

### Ziel
Umsetzung des vom Nutzer abgenommenen 2-Spalten-Smaragd-Tabellenlayouts (`.mnc-edit-table` / `.mnc-edit-row` mit linker Bezeichnungs-/Hilfespalte, Zebra-Streifung `#f9fcfa`, voller Arbeitsbreite und waldgrüner Aktions-Fußleiste `.mnc-edit-footbar`) auf **sämtliche ACP-Formular- und Konfigurationsseiten** von MyNextCMS – strikt ohne erfundene Extra-Felder und unter 100 % Erhalt aller Feldnamen, Validierungen, CSRF-/Plugin-Hooks und Tests.

### Getroffene Architektur-Entscheidungen
1. **Globales Konfigurations-Layout (`assets/css/acp.css`):**
   - `.mnc-cfg-wrap` auf volle Breite (`max-width: none`) erweitert, `.mnc-cfg-row` an das exakte 2-Spalten-Smaragd-Tabellenraster (`260px minmax(0, 1fr)` + Zebra-Streifung `#f9fcfa`) angepasst und `.mnc-cfg-submitbar` einheitlich an die waldgrüne `.mnc-edit-footbar` angeglichen – vereinheitlicht automatisch `config/frontpage.php`, `config/security.php`, `config/modules.php`, `misc/cleanup.php` sowie alle 14+ Einzel-Sektionen in `config/section.php`.
2. **Vollständige Umstellung aller 36 übrigen ACP-Formular-Views auf `.mnc-edit-table` + `.mnc-edit-footbar`:**
   - **Konfiguration:** `config/general.php`, `config/mailer.php`, `config/legal.php`, `config/maintenance.php`.
   - **Inhalte, FAQ, Forum & Umfragen:** `content/categories.php`, `content/themes.php`, `content/links.php`, `content/wrappers.php`, `faq/index.php`, `forum/boards.php`, `forum/prefixes.php`, `forum/ranks.php`, `forum/notices.php`, `forum/smilies.php`, `community/polls.php`.
   - **Navigation, Benutzer, Design, System & Addon-Views:** `navigation/menus.php`, `navigation/widgets.php`, `misc/teasers.php`, `misc/banners.php`, `misc/infomailer.php`, `misc/styles.php`, `misc/templates.php`, `misc/backup.php`, `misc/messenger_cleanup.php`, `misc/media.php`, `users/edit.php` (alle 5 Benutzer-Sektionen), `users/groups.php`, `users/profile_fields.php`, `users/roles.php`, `users/cleanup.php`, `users/media_list.php`, `users/signatures.php`, `community/guestbook.php` (Edit-Formular), `community/gallery.php`, `community/calendar.php`, `plugins/index.php`.

### Erstellte / geänderte Dateien (37 Dateien)
- `upload_files/assets/css/acp.css`
- `upload_files/app/Admin/views/config/{general,mailer,legal,maintenance}.php`
- `upload_files/app/Admin/views/content/{categories,themes,links,wrappers}.php`
- `upload_files/app/Admin/views/faq/index.php`
- `upload_files/app/Admin/views/forum/{boards,prefixes,ranks,notices,smilies}.php`
- `upload_files/app/Admin/views/community/{polls,guestbook,gallery,calendar}.php`
- `upload_files/app/Admin/views/navigation/{menus,widgets}.php`
- `upload_files/app/Admin/views/users/{edit,groups,profile_fields,roles,cleanup,media_list,signatures}.php`
- `upload_files/app/Admin/views/misc/{teasers,banners,infomailer,styles,templates,backup,messenger_cleanup,media}.php`
- `upload_files/app/Admin/views/plugins/index.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** Dateien unter `upload_files/` fehlerfrei (`0` Fehler).
- **100-Screen-ACP-Audit (`audit_mnc_acp.php`):** **100/100** ACP-Screens HTTP 200 OK · **0** fehlgeschlagene Screens · **0** defekte ACP-Links · **0** Warnungen.
- **Automatisierte Testsuite (`tests/run_tests.php`):** **80/80 bestanden**, **0 fehlgeschlagen**, **0 Runtime-Warnungen/Deprecations**, **0 `eval()`**, **100 % Clean-Room**.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (474,6 KB) · `MyNextCMS-1.0.0.zip` (579,1 KB) · Theme-ZIP · **17 Addon-ZIPs** neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `assets/css/acp.css` und sämtliche `app/Admin/views/**/*.php` inkl. Wiederherstellung der abgenommenen 11:06-Screenshot-Fassung von `content/edit.php` (12 strukturierte 2-Spalten-Zeilen inkl. Spalten-Labels, `Teaser-Vorschaubild`, `Quelle`, `Download/Externer Link`, `Kurz-Teaser & URL-Slug`, `datetime-local` Gültigkeitszeitraum & `✓ Speichern`-Fußleiste) per SSH ausgerollt (`DEPLOY46_OK` / `DEPLOY46B_OK`), Rechte auf `0644` gesetzt und live verifiziert (`LIVE_CSS_HTTP=200`, `LIVE_ACP_HTTP=200`).


---

## Schritt 047 – 24.12.2026: Benutzerkonto Editieren 1:1 nach Referenz-Screenshot (geschlossene Tabelle mit hellgrünen Trennzeilen)

### Ziel
Exakte 1:1-Umsetzung von *ACP → Benutzer → Benutzerkonto Editieren / Erstellen* (`route=user-edit`) nach der Screenshot-Vorlage: eine einzige geschlossene Tabelle unter waldgrüner Kopfzeile mit hellgrünen Sektions-Trennzeilen (`.mnc-edit-subhead`), kompakten Einzelzeilen für jedes Feld (max. `300px` Breite), 3-teiligem Geburtsdatum (`Tag / Monat / Jahr`), kombiniertem `Herkunft`-Dropdown (Deutsche Bundesländer, Österreich, Schweiz & Länder) und einheitlichen `aktiviert / deaktiviert`-Radios.

### Getroffene Architektur-Entscheidungen
1. **Neues Subhead- & Kompaktzeilen-CSS (`assets/css/acp.css`):**
   - `.mnc-edit-subhead` (hellgrüner Trennbalken `#e4f2e8 → #d4eadb` für *Weitere Angaben*, *Signatur, Zitat & Hobbies*, *Avatar & Benutzerfoto*, *Einstellungen & Optionen*), `.mnc-edit-ctrl-compact` (`max-width: 300px`), `.mnc-bd-row` (3-teilige Geburtsdatum-Auswahl) und `.mnc-radio-row`.
2. **Voll rückwärtskompatibler Controller (`Admin\UsersController::edit`):**
   - Unterstützt `user_bd_day` / `user_bd_month` / `user_bd_year` (mit `checkdate()`-Validierung) neben `birthday`, `origin_select` (`DE:Schleswig-Holstein`) neben `country_code`/`region`, `edit_activate` neben `status`, direktes Konto-Löschen über Checkbox `user_delete` (mit Hauptadmin-/Selbstschutz) sowie Login-Namen inkl. `@` (3–80 Zeichen).
3. **1:1-Formular (`app/Admin/views/users/edit.php`):**
   - Alle Basis-, Messenger-/Gaming-, Signatur-/Zitat-/Hobbies-, Profilfeld-, Plugin-Hook-, Avatar-/Foto- und Optionszeilen exakt in der Referenz-Reihenfolge mit `Abbrechen` / `Zurücksetzen` / `✓ Speichern`-Fußleiste.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/assets/css/acp.css`
- `upload_files/app/Admin/UsersController.php`
- `upload_files/app/Admin/views/users/edit.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **100-Screen-ACP-Audit:** `100/100` OK (`0` Warnungen) · **Testsuite:** `80/80 bestanden` (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (474,6 KB) · `MyNextCMS-1.0.0.zip` (579,1 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY47_OK`, `LIVE_CSS_HTTP=200 HAS_SUBHEAD=True`.


---

## Schritt 048 – 24.12.2026: 1:1-Optik-Ausbau für 5 ACP-Verwaltungsseiten (Kategorien inkl. 60×60 Icon-Raster & 12 Basis-SVGs, Benutzergruppen, Foren/Boards, Abstimmungen & Artikelthemen)

### Ziel
Umsetzung der vom Nutzer per lokaler Browser-Vorschau abgenommenen 1:1-Optik (oben `Aktion wählen`-Listbox → darunter geschlossene 1-Feld-pro-Zeile-Tabelle mit hellgrünen Sektions-Trennzeilen und zentrierter `Speichern / Abbrechen`-Fußleiste) auf **Kategorien**, **Artikelthemen**, **Benutzergruppen**, **Foren/Boards** und **Abstimmungen** – unter vollständigem Erhalt von `content/edit.php` (*Neuer Inhalt anlegen*).

### Getroffene Architektur-Entscheidungen
1. **12 eigene Clean-Room-SVG-Basis-Kategoriesymbole (`assets/catimages/cat-*.svg`) & klickbares `60×60`-Raster:**
   - Neue neutrale Basis-Icons (`cat-news`, `cat-article`, `cat-download`, `cat-link`, `cat-gaming`, `cat-community`, `cat-info`, `cat-star`, `cat-folder`, `cat-tech`, `cat-media`, `cat-trophy`) via `Models\Content::listBuiltinCategoryIcons()` kombiniert mit allen eigenen Nutzer-Uploads in `uploads/catimages/` (JPG/PNG/WebP/GIF).
   - `Models\Content::deleteCategory()` unterstützt nun neben `keep` auch `move` (Inhalte in andere Kategorie verschieben) und `delete_items` (Artikel & Themenbereiche mitlöschen) direkt aus der `Löschen`-Zeile.
2. **Einheitliche `Aktion wählen`-Listbox & zentrierte Fußleiste (`assets/css/acp.css`):**
   - Neue Klassen `.mnc-listbox-action`, `.mnc-cat-icon-grid` / `.mnc-cat-icon-tile`, `.mnc-edit-footbar-center` und `.mnc-perm-row-list`.
   - Alle 5 Views (`content/categories.php`, `content/themes.php`, `users/groups.php`, `forum/boards.php`, `community/polls.php`) sowie die zugehörigen Controller (`delete_confirm`-Unterstützung) sauber umgestellt; in `users/groups.php` sind alle RBAC-Rechte automatisch nach Bereichen (Inhalte, F.A.Q., Foren, Gästebuch & Kommentare, Abstimmungen, Navigation, Benutzer, Konfiguration & Sonstiges, AddOns) zeilenweise gruppiert.

### Erstellte / geänderte Dateien (24 Dateien, 12 neue SVGs)
- `upload_files/assets/catimages/cat-{news,article,download,link,gaming,community,info,star,folder,tech,media,trophy}.svg` *(12 neue Clean-Room-SVGs)*
- `upload_files/assets/css/acp.css`
- `upload_files/app/Models/Content.php`
- `upload_files/app/Admin/{ContentAdminController,UsersController,ForumAdminController,CommunityAdminController}.php`
- `upload_files/app/Admin/views/content/{categories,themes}.php`
- `upload_files/app/Admin/views/users/groups.php`
- `upload_files/app/Admin/views/forum/boards.php`
- `upload_files/app/Admin/views/community/polls.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** Dateien fehlerfrei (`0` Fehler) · **100-Screen-ACP-Audit:** `100/100` OK (`0` Warnungen) · **Testsuite:** `80/80 bestanden` (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 480,8 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 585,3 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY48_OK`, `LIVE_CSS=200`, `LIVE_SVG=200`, `LIVE_ACP=200`; temporäre `vorschau_acp.html` entfernt.


---

## Schritt 049 – 24.12.2026: F.A.Q. 1:1 (inkl. „Datei einlesen“ & 3 Menüpunkte), Forum-Kategorie-/Board-Teaserbilder & weiße ACP-Navigation ohne grüne Balken

### Ziel
Umsetzung dreier konkreter Nutzer-Wünsche (F.A.Q. & Forum-Teaserbilder nach vorab abgenommener Browser-Vorschau):
1. **F.A.Q.** auf 3 eigene ACP-Menüpunkte (*FAQ Übersicht*, *Frage hinzufügen*, *FAQ Kategorie*) und 1:1-Formular inkl. **`Datei einlesen`** direkt im Feld *Antwort* (`.txt`, `.htm`, `.html`, `.md` per sofortigem Browser-`FileReader` + sicherem Server-Upload-Fallback).
2. **Forum-Kategorie-/Board-Teaserbilder (`mnc_forum_boards.teaser_image`):** Upload nach `uploads/forum_teasers/`, Klick-Wiederverwendung aller hochgeladenen & Basis-Symbole, Board-Duplizieren sowie Anzeige in Forenübersicht (`forum/index.php`) und Board-Kopf (`forum/board.php`).
3. **Linke ACP-Navigation ohne grüne Balken (`assets/css/acp.css`, `app/Admin/views/layout.php`):** Saubere weiße Sidebar mit Aufklapp-Dreieck (`▸`/`▾`) links vor dem bunten Icon und fettem dunklem Gruppentitel, ohne grüne Balken – exakt im ruhigen Stil von `mynextgaming.de`.

### Erstellte / geänderte Dateien (12 Dateien)
- `upload_files/app/Core/Schema.php`, `app/Core/AdminApp.php`
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Admin/FaqAdminController.php`, `app/Admin/ForumAdminController.php`
- `upload_files/app/Admin/views/layout.php`, `app/Admin/views/faq/index.php`, `app/Admin/views/forum/boards.php`
- `upload_files/themes/default/views/forum/index.php`, `themes/default/views/forum/board.php`
- `upload_files/assets/css/acp.css`
- `tests/run_tests.php` *(erweitert auf 81 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** Dateien fehlerfrei (`0` Fehler) · **ACP-Audit:** `102/102` Screens OK (`0` Warnungen) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 486,3 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 590,8 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** `SCHEMA49_OK cols=mnc_forum_boards.teaser_image`, `DEPLOY49_OK`, `LIVE_FORUM=200`, `LIVE_CSS=200`, `LIVE_ACP=200`; temporäre `vorschau_faq.html` entfernt.


---

## Schritt 050 – 24.12.2026: Block 1 – 1:1-Optik für restliche Inhalts-Verwaltung (Content Archiv, Wrapper, Weblinks, Einsendungen, Kommentare) & Live-Probeinhalte

### Ziel
Umsetzung der vom Nutzer per Browser-Vorschau (`vorschau_block1.html`) abgenommenen 1:1-Optik für die 5 übrigen Inhalts-ACP-Seiten (unter vollständigem Erhalt aller bereits fertigen Seiten inkl. `content/edit.php`) sowie Befüllung der Live-Demo `http://mynextcms.de/` mit einem kompletten Satz sauberer Clean-Room-Probeinhalte.

### Getroffene Architektur-Entscheidungen
1. **Einzeilige kompakte Filterleiste (`.mnc-filter-bar` in `assets/css/acp.css`):**
   - `content/index.php` (*Content Archiv*) direkt als geschlossene Tabelle mit waldgrüner Kopfzeile (`+ Neu verfassen`), einzeiliger Filterleiste (`ID`, `Kategorie`, `Thema`, `Typ`, `Status`, `Suchbegriff`), kompakter Archiv-Tabelle und grüner `markierte:`-Massenaktions-Fußleiste.
2. **Einheitliche 1-Feld-pro-Zeile-Masken & geschlossene Listen:**
   - `content/wrappers.php` (*Externe Inhalte*), `content/links.php` (*Weblinks*), `content/submissions.php` (*Einsendungen*) und `content/comments.php` (*Kommentare*) auf das exakte Smaragd-Tabellenmuster mit zentrierter `Speichern / Abbrechen`-Fußleiste umgestellt.
3. **Live-Probeinhalte auf `http://mynextcms.de/`:**
   - Idempotent angelegt: `4` Kategorien inkl. eigener SVG-Symbole, `3` Themenbereiche, `5` Inhalte (2 News, 1 Artikel, 1 Download, 1 offene Einsendung), `1` Wrapper (2-Klick), `2` Weblinks, `2` Kommentare (1 aktiv + 1 wartend), Forum-Teaser-Bilder + `1` Beispiel-Thema, `2` FAQs, `1` aktive Abstimmung & `1` Gästebuch-Eintrag.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/assets/css/acp.css`
- `upload_files/app/Admin/views/content/{index,wrappers,links,submissions,comments}.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** Dateien fehlerfrei (`0` Fehler) · **ACP-Audit:** `102/102` Screens OK (`0` Warnungen) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 486,4 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 590,9 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy & Demo-Seed (`http://mynextcms.de/`):** `DEPLOY50_OK`, `SEED50_COMPLETE`, **10/10 Live-Routen HTTP 200 OK**; temporäre `vorschau_block1.html` entfernt.


---

## Schritt 051 – 24.12.2026: Block 2 – 1:1-Optik für restliche Foren-ACP-Seiten (Ankündigungen, Themen-Präfixe, Forenränge & Smilies)

### Ziel
Umsetzung der vom Nutzer per Browser-Vorschau (`vorschau_block2.html`) abgenommenen 1:1-Optik für die 4 übrigen Foren-Verwaltungsseiten (geschlossene 1-Feld-pro-Zeile-Tabellen, kompakte Feldbreiten, zentrierte `Speichern / Abbrechen`-Fußleiste, ohne doppelte Überschriften-Kästen).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/views/forum/{notices,prefixes,ranks,smilies}.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **ACP-Audit:** `102/102` Screens OK (`0` Warnungen) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 486,5 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 591,1 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY51_OK`, `LIVE_ACP=200`; temporäre `vorschau_block2.html` entfernt.


---

## Schritt 052 – 24.12.2026: Block 3 – 1:1-Optik für Navigation, Seitenboxen, Designs, Vorlagen & Teaser-Slider + Menü-Zuordnung unter „Sonstiges“

### Ziel
Umsetzung der vom Nutzer per Browser-Vorschau (`vorschau_block3.html`) abgenommenen 1:1-Optik für alle 5 Verwaltungsseiten aus Block 3 sowie Korrektur der ACP-Menü-Zuordnung: **Designs (Style-Studio)** und **Vorlagen (Templates)** gehören analog zur Referenz in die Gruppe **Sonstiges** statt **Navigation**.

### Getroffene Architektur-Entscheidungen
1. **ACP-Menü-Zuordnung (`app/Core/AdminApp.php`):**
   - Gruppe **Navigation:** `Seitenboxen / Navboxen` (`widgets`), `Navigation / Menü` (`navigation`), `Teaser-Slider` (`teasers`).
   - Gruppe **Sonstiges:** `Designs (Style-Studio)` (`styles`) und `Vorlagen (Templates)` (`templates`) direkt an den Anfang von *Sonstiges* verschoben.
2. **Einheitliche geschlossene 1-Feld-pro-Zeile-Masken & Übersichten:**
   - `navigation/menus.php` & `misc/teasers.php`: 1 Feld pro Zeile mit kompakten Breiten (`.mnc-edit-ctrl-compact` / `max-width:95px`), zentrierter `Speichern / Abbrechen`-Fußleiste und geschlossener Tabelle darunter.
   - `navigation/widgets.php`: 1 Feld pro Zeile + geschlossene 4-Zonen-Steuerung (*Oben, Linke Spalte, Rechte Spalte, Unten*) mit hellgrünen `.mnc-edit-subhead`-Trennleisten und 1-Klick-Buttons.
   - `misc/styles.php`: 1 Feld pro Zeile + hellgrüne `.mnc-edit-subhead`-Trennleisten (*Farb-Overrides & eigenes CSS*, *Veröffentlichung & Optionen*) + geschlossene Style-Übersicht mit `Standard-Theme aus Konfiguration nutzen` direkt im Header.
   - `misc/templates.php`: Klassische Mehrzeilen-Auswahlliste (`.mnc-listbox-action`) für alle Template-Slots + geschlossener Vorlagen-Editor mit zentrierter Fußleiste (`Block speichern`, `Auf Standard zurücksetzen`, `Abbrechen`).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/AdminApp.php`
- `upload_files/app/Admin/views/navigation/{menus,widgets}.php`
- `upload_files/app/Admin/views/misc/{styles,templates,teasers}.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** PHP-Dateien fehlerfrei (`0` Fehler) · **ACP-Audit:** `102/102` Screens OK (`0` Warnungen, `0` defekte Links) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 487,4 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 592,0 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY52_OK`, `LIVE_FRONT=200`, `LIVE_ACP=200`; temporäre `vorschau_block3.html` entfernt.


---

## Schritt 053 – 24.12.2026: Block 4 – 1:1-Optik für restliche Benutzer-, Sonstiges- & AddOn-Seiten (14 ACP-Views)

### Ziel
Umsetzung der vom Nutzer per Browser-Vorschau (`vorschau_block4.html`) abgenommenen 1:1-Optik für alle 14 übrigen Verwaltungsseiten in den Gruppen **Benutzer**, **Sonstiges** und **AddOns** (ohne doppelte Überschriften-Kästen, geschlossene 1-Feld-pro-Zeile-Tabellen, kompakte `.mnc-filter-bar`-Filterleisten, zentrierte `Speichern / Abbrechen`-Fußleisten und geschlossene Übersichtstabellen).

### Erstellte / geänderte Dateien (14 Dateien)
- `upload_files/app/Admin/views/users/{index,profile_fields,roles,media_list,signatures,cleanup}.php`
- `upload_files/app/Admin/views/community/guestbook.php`
- `upload_files/app/Admin/views/misc/{infomailer,banners,backup,media,cleanup,messenger_cleanup}.php`
- `upload_files/app/Admin/views/plugins/index.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** PHP-Dateien fehlerfrei (`0` Fehler) · **ACP-Audit:** `102/102` Screens OK (`0` Warnungen, `0` defekte Links) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 488,2 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 592,7 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY53_OK`, `LIVE_FRONT=200`, `LIVE_ACP=200`; temporäre `vorschau_block4.html` entfernt.


---

## Schritt 054 – 24.12.2026: Block 5 (Abschluss 1:1-ACP-Optik) – Übersicht, Statistiken, Sysinfo, Foren-Info/Umfragen, Defekt-Meldungen & alle Konfigurationsseiten inkl. 1:1 „Inhalt Einstellung“

### Ziel
Vollständiger Abschluss der 1:1-ACP-Design-Vereinheitlichung über alle verbleibenden 15 Core-ACP-Views (Blöcke 1–5 damit 100 % abgeschlossen!) sowie Aufnahme der gebündelten 1:1-Konfigurationsseite **Konfiguration → Inhalt Einstellung** (`config-section&s=content`) mit sämtlichen Abschnitten (*Artikeleinstellungen*, *Newseinstellungen*, *Newsblockeinstellungen*, *Linkeinstellungen*, *Downloadeinstellungen*, *Archiv-Darstellung & Dateiservice*).

### Getroffene Architektur-Entscheidungen
1. **Neue 1:1-Seite „Inhalt Einstellung“ (`AdminApp.php`, `ConfigController.php`, `views/config/section.php`):**
   - Neuer ACP-Menüpunkt **Konfiguration → Inhalt Einstellung** (`config-section&s=content`) mit 32 Feldern in 6 klar gegliederten `.mnc-edit-subhead`-Abschnitten (u. a. Archivtitel für Artikel/News/Links/Downloads, `newsblock_per_page`, `newsblock_teaser_len`, individuelle Kürzungslängen, Einsenden-Benutzerstatus-Dropdowns pro Inhaltstyp, `content_download_path`, `download_require_terms` + Text & `content_archive_cards`).
2. **Einheitliche geschlossene 1:1-Optik über das gesamte restliche ACP:**
   - `dashboard.php`, `misc/stats.php`, `misc/systeminfo.php`, `forum/info.php`, `forum/polls.php`, `content/broken_reports.php`, `config/{all,general,frontpage,security,modules,mailer,legal,maintenance,section}.php` ohne doppelte Überschriften-Kästen, mit geschlossenen Tabellen/Karten, hellgrünen `.mnc-edit-subhead`-Abschnittstrennern, kompakten Feldbreiten & zentrierten dunkelgrünen `Speichern / Abbrechen`-Fußleisten.
   - Bereits abgenommene Seiten (`content/edit.php`, `users/edit.php`, `faq/index.php` usw.) sowie die `pdo_sqlite`-Anzeige in `systeminfo.php` blieben bewusst unverändert.

### Erstellte / geänderte Dateien (17 Dateien)
- `upload_files/app/Core/AdminApp.php`, `upload_files/app/Admin/ConfigController.php`
- `upload_files/app/Admin/views/dashboard.php`
- `upload_files/app/Admin/views/misc/{stats,systeminfo}.php`
- `upload_files/app/Admin/views/forum/{info,polls}.php`
- `upload_files/app/Admin/views/content/broken_reports.php`
- `upload_files/app/Admin/views/config/{all,general,frontpage,security,modules,mailer,legal,maintenance,section}.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **203/203** PHP-Dateien fehlerfrei (`0` Fehler) · **ACP-Audit:** `103/103` Screens OK (`0` Warnungen, `0` defekte Links, *Inhalt Einstellung* mit 32 Feldern HTTP 200) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 491,2 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 595,7 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY54_OK`, `LIVE_FRONT=200`, `LIVE_ACP=200`; temporäre `vorschau_block5.html` entfernt.


---

## Schritt 055 – 24.12.2026: 1:1 Forenübersicht & Trennung „Kategorie Übersicht“ / „Kategorie hinzufügen“

### Ziel
Ergänzung der vom Nutzer vermissten **Forenübersicht**-Tabelle unter **Foren → Kategorie Übersicht** (`route=forum-boards`) sowie eigener ACP-Menüpunkt **Foren → Kategorie hinzufügen** (`route=forum-boards&tab=new`) nach abgenommener Browser-Vorschau (`vorschau_forenuebersicht.html`).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Core/AdminApp.php` *(Menüpunkte „Kategorie Übersicht“ & „Kategorie hinzufügen“)*
- `upload_files/app/Admin/ForumAdminController.php` *(`$showForm` für `&tab=new` / `&edit=<id>`)*
- `upload_files/app/Admin/views/forum/boards.php` *(oben „Foren bearbeiten“, darunter Tabelle „Forenübersicht“ mit Icon, Forum, Forentyp/Unterforum, farbigen Lese-/Schreibrechten, Themen & ID)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **ACP-Audit:** `104/104` Screens OK (`0` Warnungen, `0` defekte Links) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 492,4 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 596,9 KB).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY55_OK`, `LIVE_ACP=200`; temporäre `vorschau_forenuebersicht.html` entfernt.


---

## Schritt 056 – 24.12.2026: 1:1 Foreninformationen (Übersicht + Neue Information erstellen) & Menü-Korrektur

### Ziel
Umstellung von **Foren → Foreninformationen** (`route=forum-notices`) auf die exakte 1:1-**Übersicht Foreninformationen** (oben rechts *Neue Information erstellen*, Spalten *Symbol, Titel, Autor, Datum, Ablauf, Option*) sowie saubere Umbenennung der Foren-Statistik in **Foren-Statistik & Wartung** (`route=forum-info`) nach abgenommener Browser-Vorschau (`vorschau_foreninfo.html`).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Core/AdminApp.php` *(Menüpunkt „Foreninformationen“ direkt auf `forum-notices`, „Foren-Statistik & Wartung“ auf `forum-info`)*
- `upload_files/app/Admin/ForumAdminController.php` *(`$showForm` für `&tab=new` / `&edit=<id>` & Autor-Fallback)*
- `upload_files/app/Admin/views/forum/notices.php` *(Übersicht Foreninformationen + separates Erstellen-/Bearbeiten-Formular)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **ACP-Audit:** `104/104` Screens OK (`0` Warnungen, `0` defekte Links) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 492,9 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 597,4 KB).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY56_OK`, `LIVE_ACP=200`; temporäre `vorschau_foreninfo.html` entfernt.


---

## Schritt 057 – 24.12.2026: Vollständige 1:1 Foren-Kategorie (alle 26 Felder, Rechte-Listboxen, Präfix-Zuweisung & `settings_json`)

### Ziel
Vollständiger Ausbau von **Foren → Kategorie hinzufügen / bearbeiten** (`route=forum-boards&tab=new` / `&edit=<id>`) auf alle 26 1:1-Felder nach abgenommener Browser-Vorschau (`vorschau_forum_kategorie_voll.html`) inkl. sauberer JSON-Speicherung (`mnc_forum_boards.settings_json`) und vollständiger Spalten in der **Forenübersicht** (*Anhänge, Leserechte, Schreibrechte, Themenrechte, Themen, ID*).

### Getroffene Architektur-Entscheidungen
1. **Schema-Erweiterung (`Core\Schema`):**
   - Spalte `mnc_forum_boards.settings_json` (`TEXT NULL`) für `CREATE TABLE` und automatisches Live-Upgrade in `Schema::ensureUpToDate()`.
2. **Model & Controller (`Models\Forum`, `Admin\ForumAdminController`):**
   - `Forum::decodeBoardSettings()` mit sicheren Defaults für *Beschreibung anzeigen/verbergen*, *Unterforenanzeige* (`hide/full/short`), *Schreib-Rechte 2* (Themen erstellen), *Moderatoren*, *Benutzer*, *Präfix-Zuweisung*, *Themen erlauben*, *Dateianhänge erlauben* + *Upload-Status*, *Umfragen erlauben* + *Mindeststatus*, *Antworten / Aufrufe* („heiß“), *Themen / Beiträge pro Seite*.
   - `createBoard()`, `updateBoard()` & `duplicateBoard()` speichern/kopieren `settings_json` 100 % abwärtskompatibel.
3. **1:1 ACP-View & CSS (`views/forum/boards.php`, `assets/css/acp.css`):**
   - Schmale Mehrzeilen-Listboxen (`.mnc-role-listbox`) für *Unterforenanzeige*, *Status*, *Lese-Rechte*, *Schreib-Rechte*, *Schreib-Rechte 2*, *Themen/Anhänge/Umfragen erlauben* sowie Mehrfachauswahlboxen (`.mnc-multi-box`) für *Moderatoren*, *Benutzer* & *Präfixe* – zusätzlich zu Kategorie-Teaser-Bild, Icon-Grid, Duplizieren & Löschen.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Admin/ForumAdminController.php`
- `upload_files/app/Admin/views/forum/boards.php`
- `upload_files/assets/css/acp.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **ACP-Audit:** `104/104` Screens OK (`0` Warnungen, `0` defekte Links, *Kategorie hinzufügen* mit 26 Feldern HTTP 200) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 495,8 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 600,3 KB).
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** `SCHEMA57_OK cols=mnc_forum_boards.settings_json`, `DEPLOY57_OK`, `LIVE_FORUM=200`, `LIVE_ACP=200`; temporäre `vorschau_forum_kategorie_voll.html` entfernt.


---

## Schritt 058 – 24.12.2026: 1:1 Forenränge (Inline-Tabelle + Ranggrafik-Direkt-Upload & Frontend-Anzeige)

### Ziel
Umstellung von **Foren → Forenränge** (`route=forum-ranks`) exakt auf das 1:1-Inline-Tabellenlayout nach abgenommener Browser-Vorschau (`vorschau_forenraenge.html`) inklusive direktem Ranggrafik-Upload (`uploads/ranks/`), Live-Vorschau, zeilenweisem `Speichern` / `Löschen` und automatischer Ranggrafik-Ausgabe im Forum-Frontend.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/app/Core/Schema.php` *(neue Spalte `mnc_forum_ranks.image_path` + Live-Upgrade)*
- `upload_files/app/Models/Forum.php` *(`image_path` in `listRanks`, `findRank`, `createRank`, `updateRank`)*
- `upload_files/app/Admin/ForumAdminController.php` *(Upload-Handler `resolveRankImageUpload()` nach `uploads/ranks/`)*
- `upload_files/app/Admin/views/forum/ranks.php` *(1:1 Inline-Tabelle „Rang hinzufügen“ & „Bestehende Ränge“ + Live-Vorschau)*
- `upload_files/themes/default/views/forum/{topic,top_users}.php` *(Ranggrafik-Ausgabe im Frontend)*
- `upload_files/assets/css/acp.css` *(`.mnc-rank-table`, `.mnc-rank-gfx-wrap`, `.mnc-rank-divider`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **ACP-Audit:** `104/104` Screens OK (`0` Warnungen, `0` defekte Links) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 496,8 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 601,4 KB).
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** `SCHEMA58_OK cols=mnc_forum_ranks.image_path`, `DEPLOY58_OK`, `LIVE_FORUM=200`, `LIVE_ACP=200`; temporäre `vorschau_forenraenge.html` entfernt.


---

## Schritt 059 – 24.12.2026: 1:1 Forenumfragen verwalten (reine Forenumfragen, Ergebnis verstecken/anzeigen & Mindeststatus-Dropdown)

### Ziel
Exakte 1:1-Umsetzung von **Foren → Umfragen verwalten** (`route=forum-polls`) nach abgenommener Browser-Vorschau (`vorschau_forenumfragen.html`) & Nutzer-Screenshot: Entfernung aller fremden Header-Buttons (*Foreninformationen*, *Portal-Abstimmungen*), 1:1-Tabellenspalten (*Umfrage / Thema, Ersteller, Stimmen + Antw., Status [Offen/Zu + Sichtbar/Versteckt], Ab Status, Aktionen*) sowie vollständiges Aktions-Dropdown (*Umfrage schließen/öffnen, Ergebnis verstecken/anzeigen, Mindeststatus setzen [Status: Gast … Administrator], Stimmen zurücksetzen, Umfrage löschen*) + `OK`.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Core/Schema.php` *(neue Spalten `mnc_forum_polls.hide_results` & `min_role` + Live-Upgrade)*
- `upload_files/app/Core/AdminApp.php` *(Menüpunkt „Umfragen verwalten“)*
- `upload_files/app/Models/Forum.php` *(`setPollHideResults()`, `setPollMinRole()`, Erweiterung `listAllPolls()`)*
- `upload_files/app/Admin/ForumAdminController.php` *(Actions `hide_results`, `show_results`, `set_role:<slug>`)*
- `upload_files/app/Admin/views/forum/polls.php` *(1:1-Tabelle ohne fremde Buttons + Aktions-Dropdown)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **ACP-Audit:** `104/104` Screens OK (`0` Warnungen, `0` defekte Links) · **Testsuite:** **81/81 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 497,5 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 602,0 KB).
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** `SCHEMA59_OK cols=mnc_forum_polls.hide_results,mnc_forum_polls.min_role`, `DEPLOY59_OK`, `LIVE_FORUM=200`, `LIVE_ACP=200`; temporäre `vorschau_forenumfragen.html` entfernt.


---

## Schritt 060 – 25.12.2026: 1:1 ACP Übersicht (Schnellfinder, vereinte Box „Neue Benutzer / Neue Inhalte“ inkl. Verweise & ACP-Footer)

### Ziel
Umstellung der **ACP Übersicht** (`route=dashboard`) exakt auf den 1:1-Aufbau laut Nutzer-Screenshot und abgenommener Browser-Vorschau (`vorschau_acp_uebersicht.html`) inkl. Erhalt aller farbigen Duotone-SVG-Icons in Navigation, Kopfzeilen & Footer sowie Verlagerung von Online-Status und Sicherheits-/Audit-Protokoll in **Systeminformationen** (`route=sysinfo`), damit keine Funktionalität verloren geht.

### Getroffene Architektur-Entscheidungen
1. **Schlanker 1:1-Schnellfinder (`Admin\DashboardController`, `views/dashboard.php`, `assets/css/acp.css`):**
   - Kompakte 2×4-Tabelle: Zeile 1 mit `Benutzer suchen` & `Inhalte suchen` (Eingabefeld + `Suche`-Button), Zeilen 2–4 mit den 6 1:1-Zählern (`Nicht aktivierte Benutzerkonten`, `Ungenutzte Benutzerkonten`, `Zu löschende Benutzerkonten` links; `Unbearbeitete Einsendungen`, `Neue Kommentare (Inhalte)`, `Defekte gemeldete (Inhalte)` rechts) samt `<Anzahl> » anzeigen`.
   - Optionale Sicherheitswarnungen (`install.php`, Wartungsmodus, Backup-Erinnerung) werden weiterhin nur bei Bedarf kompakt darüber eingeblendet.
2. **Vereinte 2-Spalten-Liste „Neue Benutzer | Neue Inhalte“:**
   - Gemeinsame grüne Kopfleiste mit Icons (`users`, `file-text`), bis zu **15 Einträge** je Seite.
   - Links: `ID`, klickbarer Benutzername in dynamischer Rollen-Statusfarbe, `TT.MM.JJJJ - HH:MM`.
   - Rechts: kombinierte Liste aus `mnc_contents` & `mnc_links` (`Verweis`, `News`, `Artikel`, `Download`, `Seite`), klickbarer Titel, `TT.MM.JJJJ - HH:MM`.
3. **Zentrierter ACP-Footer & Verlagerung nach Systeminformationen (`Admin\MaintenanceController`, `views/misc/systeminfo.php`):**
   - Klassischer Footer unter der Übersicht mit Icons: `Systeminformationen`, `AddOn Manager`, `Statistiken` + `MyNextCMS 1.0.0 © 2026`.
   - `Benutzer & Gäste online` (inkl. letztem Backup-Stand) und `Sicherheits- & Audit-Protokoll` wurden sauber unter **Statistiken → Systeminformationen** (`route=sysinfo`) integriert.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/assets/css/acp.css`
- `upload_files/app/Admin/DashboardController.php`
- `upload_files/app/Admin/views/dashboard.php`
- `upload_files/app/Admin/MaintenanceController.php`
- `upload_files/app/Admin/views/misc/systeminfo.php`
- `tests/run_tests.php` *(erweitert auf 82 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **82/82 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 497,5 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 602,0 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY60_OK`, `LIVE_FRONT=200`, `LIVE_CSS=200`, `LIVE_ACP=200`; temporäre `vorschau_acp_uebersicht.html` entfernt.


---

## Schritt 061 – 25.12.2026: 1:1 ACP-Menüzuordnung „Inhalte“ / „Foren“ vs. „Sonstiges“ (Weblinks, Kommentare, Defekt-Meldungen & Smilies verschoben)

### Ziel
Bereinigung der ACP-Navigationsgruppen **Inhalte** (*Inhalt Übersicht, Inhalt verfassen, Kategorien, Themen, Einsendungen, Externe Inhalte*) und **Foren** (ohne systemweite Smilies) sowie Verschiebung von **Weblinks**, **Kommentare**, **Defekt-Meldungen** und **Smilies** in die Gruppe **Sonstiges**.

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/app/Core/AdminApp.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **82/82 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY62_OK`, `LIVE_ACP=200`.


---

## Schritt 062 – 25.12.2026: 1:1 Abstimmungen (Abstimmung Übersicht, Abstimmung erstellen / bearbeiten, Ergebnis-Ansicht & `mnc_polls.allow_comments`)

### Ziel
Vollständige 1:1-Umsetzung des ACP-Bereichs **Abstimmungen** laut Nutzer-Screenshot und abgenommener Browser-Vorschau (`vorschau_abstimmungen.html`): Trennung in **Abstimmung Übersicht** (`route=polls`) & **Abstimmung erstellen** (`route=polls&tab=new`), Status-Fähnchen-Filter, Optionen-Dropdown + `Los`, getrennte Datums-/Uhrzeitfelder für den Gültigkeitszeitraum, neue Option **Kommentare erlauben** (`mnc_polls.allow_comments`) sowie eigene **Ergebnis-Ansicht** (`route=polls&result=<id>`).

### Getroffene Architektur-Entscheidungen
1. **Schema- & Model-Erweiterung (`Core\Schema`, `Models\Poll`):**
   - Neue Spalte `mnc_polls.allow_comments` (`TINYINT(1) UNSIGNED NOT NULL DEFAULT 1`) inkl. Live-Migration in `Schema::ensureUpToDate()` und abwärtskompatiblem Parameter in `Poll::create()` / `Poll::update()`.
2. **ACP-Menü & Controller (`Core\AdminApp`, `Admin\CommunityAdminController`):**
   - Zwei eigene Menüpunkte unter **Abstimmungen**: *Abstimmung Übersicht* (`polls`) und *Abstimmung erstellen* (`polls&tab=new`).
   - Controller unterstützt Status-Fähnchen-Filter (`active`/`paused`/`closed`), Pagination (20 pro Seite), Zeilen-Dropdown-Aktionen (`row_option`: `result`, `edit`, `toggle`, `reset_votes`, `delete`), getrennte Datums-/Uhrzeitfelder (`starts_date/starts_time`, `ends_date/ends_time`, weiterhin abwärtskompatibel zu `starts_at_input`/`ends_at_input`) sowie die eigene Ergebnis-Ansicht (`&result=<id>`).
3. **1:1 Views & Styles (`views/community/polls.php`, `assets/css/acp.css`):**
   - Übersicht mit Status-Fähnchen (lokale SVGs), rotem Hinweis *Gültigkeitszeitraum abgelaufen*, Spalten *Titel, Stimmen, Status, Datum, Optionen* (`Los`) und Fußleiste (*Seiten* + *Neue Abstimmung erstellen*).
   - Erstellen/Bearbeiten-Maske mit schmaler Rollen-Listbox, Zeitraum Von/Bis, Beenden-Limit, Kommentare, Multiple Antworten, Ergebnisse verstecken & Status-Listbox.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Core/AdminApp.php`
- `upload_files/app/Models/Poll.php`
- `upload_files/app/Admin/CommunityAdminController.php`
- `upload_files/app/Admin/views/community/polls.php`
- `upload_files/assets/css/acp.css`
- `tests/run_tests.php` *(erweitert auf 83 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **83/83 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 500,9 KB) · `MyNextCMS-1.0.0.zip` (255 Dateien, 605,5 KB) · Theme-ZIP · **17 Addon-ZIPs**.
- **Live-Deploy & Schema-Upgrade (`http://mynextcms.de/`):** `SCHEMA62_OK added=mnc_polls.allow_comments has_col=YES`, `DEPLOY62_OK`, `LIVE_FRONT=200`, `LIVE_POLLS=200`, `LIVE_CSS=200`, `LIVE_ACP=200`; temporäre `vorschau_abstimmungen.html` entfernt.


---

## Schritt 063 – 25.12.2026: 1:1 Navigation → Navboxen (Navigationskategorien verwalten & visuelles 4-Zonen-Steuerkreuz „Navigationsleisten“)

### Ziel
Umstellung von **Navigation → Navboxen** (`route=widgets`) exakt auf das 1:1-Original-Layout laut Nutzer-Screenshot und abgenommener Browser-Vorschau (`vorschau_navboxen.html`): Menüpunkte *Navboxen* & *Verweise* (Dropdown-Menü bleibt eigenständiges 1-Klick-Addon), oben *Navigationskategorien verwalten* (Mehrzeilen-Aktion-Listbox + `Auswählen`) und darunter das visuelle 4-Zonen-Steuerkreuz *Navigationsleisten* (*Oben*, *Links*, *Rechts*, *Unten* + Steuer-Konsole *freigeben / sperren / hoch / runter / oben / links / rechts / unten / editieren / Neu*).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Core/AdminApp.php` *(Menüpunkte „Navboxen“ & „Verweise“)*
- `upload_files/app/Admin/NavigationAdminController.php` *(`board_op`-Handler für 4-Zonen-Steuerkreuz, `&sel=`-Persistenz, `&tab=new` & `delete_confirm`)*
- `upload_files/app/Admin/views/navigation/widgets.php` *(1:1 Aktions-Listbox + visuelles 4-Zonen-Steuerkreuz + separates Bearbeiten-/Neuanlage-Formular)*
- `upload_files/assets/css/acp.css` *(`.mnc-navbox-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 84 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **84/84 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY63_OK`, `LIVE_FRONT=200`, `LIVE_CSS=200`, `LIVE_ACP=200`; temporäre `vorschau_navboxen.html` entfernt.


---

## Schritt 064 – 25.12.2026: 1:1 Navigation komplett – Navbox „Kategorie Editieren“ (11 Felder + Frontend) & Verweise „Links verwalten“ (inkl. `&hnav=`-Info-Box, 7 Buttons & echter Frontend-Zonenausblendung)

### Ziel
Vollständiger 1:1-Abschluss der ACP-Gruppe **Navigation** laut Nutzer-Screenshots (`Navboxen → Kategorie Editieren` & `Verweise → Links verwalten` / `Link Editieren`) und abgenommener Vorschau (`vorschau_verweise.html`).

### Getroffene Architektur-Entscheidungen
1. **Navboxen → Kategorie Editieren (`Admin\NavigationAdminController`, `views/navigation/widgets.php`, `Services\WidgetRenderer`, `themes/default/views/layout.php`):**
   - Alle 11 1:1-Felder über `mnc_widgets.config_json` (0 Schema-Migration nötig): *Titel, Titel anzeigen (Ja/Nein), Verlinkung, Link in neuem Fenster öffnen (Ja/Nein), Navigationsbox, Ausrichtung, Aufklappbar (Immer geöffnet / Aufklappbar geöffnet / Aufklappbar geschlossen), Benutzerstatus, Aktivierung, Sortierung, Löschen*.
   - Echte Frontend-Unterstützung: Titel ausblendbar, Titel verlinkbar (inkl. `target="_blank"`), Aufklappbar per nativem `<details>`/`<summary>` ohne JS-Overhead.
2. **Verweise → Links verwalten (`views/navigation/menus.php`, `assets/css/acp.css`):**
   - Hauptkarte *Links verwalten* mit 3 durch grüne Trennlinien getrennten Abschnitten (*Neuen Link erstellen*, *Link editieren* per Mehrzeilen-Listbox + Doppelklick, *Links sortieren* pro Kategorie/Ebene).
   - Blaue Info-Box *Erklärung zur Ausblendung von Navigationen* (`&hnav=l/r/o/u/lr/ou/all`), 7 klickbare 1-Klick-Buttons direkt über dem Zieladresse-Feld, interne Seiten-Schnellauswahl, Zielfenster-Dropdown & Lösch-Checkbox.
3. **Echte Frontend-Auswertung von `&hnav=` (`Core\App`, `themes/default/views/layout.php`):**
   - `?hnav=l|r|o|u|lr|ou|all` blendet die entsprechenden Zonen (Links, Rechts, Oben, Unten) live aus und erweitert den Hauptbereich automatisch auf die frei gewordene Breite.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Core/App.php`
- `upload_files/app/Services/WidgetRenderer.php`
- `upload_files/themes/default/views/layout.php`
- `upload_files/app/Admin/NavigationAdminController.php`
- `upload_files/app/Admin/views/navigation/widgets.php`
- `upload_files/app/Admin/views/navigation/menus.php`
- `upload_files/assets/css/acp.css`
- `tests/run_tests.php` *(erweitert auf 85 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **85/85 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY64_OK`, `LIVE_FRONT=200`, `LIVE_HNAV=200`, `LIVE_CSS=200`, `LIVE_ACP=200`; temporäre `vorschau_verweise.html` entfernt.


---

## Schritt 065 – 25.12.2026: Teaser-Slider als eigenständiges 1-Klick-Addon (`plugins/teaser-slider/`, nun 18 Addons)

### Ziel
Vollständige Auslagerung des **Teaser-Sliders** aus dem Core-ACP-Menü **Navigation** in das eigenständige 1-Klick-Addon `plugins/teaser-slider/`, sodass die Navigationsgruppe im Grundpaket 100 % 1:1 nur noch **Navboxen** und **Verweise** enthält.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/plugins/teaser-slider/plugin.json` *(neu)*
- `upload_files/plugins/teaser-slider/Plugin.php` *(neu: 1-Klick-Install/Uninstall, ACP-Menüeintrag unter AddOns & Widget `teaser_slider_box`)*
- `upload_files/app/Core/AdminApp.php` *(Navigation 1:1 nur Navboxen & Verweise; RSS-Feed-Label bereinigt)*
- `upload_files/app/Models/Navigation.php` *(`teaser_slider` aus Core-Widgets entfernt)*
- `upload_files/app/Admin/views/config/frontpage.php`, `app/Admin/views/config/section.php`
- `tests/run_tests.php` *(erweitert auf 86 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **86/86 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` · `MyNextCMS-1.0.0.zip` · Theme-ZIP · **18 Addon-ZIPs** (inkl. `MyNextCMS-Addon-teaser-slider-1.0.0.zip`).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY65_OK`, `LIVE_FRONT=200`, `LIVE_ACP=200`.


---

## Schritt 066 – 25.12.2026: „Rollen & Statusfarben“ nach Konfiguration → Benutzer-Einstellungen verschoben & Topbar-Brand-Kontrast korrigiert

### Ziel
Umsetzung des Nutzer-Hinweises zu **Benutzer**: Verschiebung von **Rollen & Statusfarben** aus der Menügruppe **Benutzer** nach **Konfiguration → Benutzer-Einstellungen** (direkt im Menü sowie als Schnellbutton in `config-section&s=member`) sowie Kontrast-Fix für den weißen `.mnc-acp-brand`-Schriftzug im dunkelgrünen ACP-Header.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Core/AdminApp.php`
- `upload_files/app/Admin/views/config/section.php`
- `upload_files/assets/css/acp.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **86/86 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY66_OK`, `LIVE_CSS=200`, `LIVE_ACP=200`.


---

## Schritt 067 – 25.12.2026: 1:1 Benutzer → Benutzergruppen (Übersicht mit Mitglieds-Listboxen & 1-spaltige Rechte-Maske)

### Ziel
Umstellung von **Benutzer → Benutzergruppen** (`route=groups`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshots (`10-23-07` & `10-23-32`) und abgenommener Browser-Vorschau (`vorschau_benutzergruppen.html`): oben Zähler + zentrierter Button *Neue Benutzergruppe erstellen*, darunter *Bestehende Benutzergruppen* als klar getrennte Blöcke mit Beschreibung, direktem Benutzer-Hinzufügen und Mitglieds-Listbox + *Entfernen*, sowie die 1-spaltige Bearbeiten-/Erstellen-Maske mit dunkelgrüner Trennleiste *Zugriffsrechte dieser Gruppe*.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/UsersController.php` *(Übersicht mit `$membersByGroup` & Mehrfach-Entfernen `user_ids[]`, `&tab=new`)*
- `upload_files/app/Admin/views/users/groups.php` *(1:1 Übersicht + 1-spaltige Bearbeiten-/Erstellen-Maske)*
- `upload_files/assets/css/acp.css` *(`.mnc-grp-*`, `.mnc-perm-stack`, `.mnc-perm-subhead-dark`)*
- `tests/run_tests.php` *(erweitert auf 87 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **87/87 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY67_OK`, `LIVE_CSS=200`, `LIVE_ACP=200`; temporäre `vorschau_benutzergruppen.html` entfernt.


---

## Schritt 068 – 25.12.2026: 1:1 Benutzer → Benutzeravatare (Rollen-Filter, 6-Spalten-Bildraster, Massenlöschung & Galerie-Upload)

### Ziel
Umstellung von **Benutzer → Benutzeravatare** (`route=user-avatars`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshots (`10-35-16` & `10-35-51`) und abgenommener Browser-Vorschau (`vorschau_benutzeravatare.html`) sowie Entfernung des überflüssigen Header-Buttons *Benutzerliste* bei Avataren & Benutzerfotos.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/UsersController.php` *(Rollen-Filter `view=all|custom|role_*|upload`, Galerie-Avatar-Upload in `avatar_gallery_meta` & `bulk_delete`)*
- `upload_files/app/Admin/views/users/media_list.php` *(1:1 „Avatare verwalten“ Auswahlbox + 6-Spalten-Raster + leerer Gruppen-Hinweis + Upload-Formular; `Benutzerliste`-Button entfernt)*
- `upload_files/assets/css/acp.css` *(`.mnc-av-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 88 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **88/88 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY68_OK`, `LIVE_CSS=200`, `LIVE_ACP=200`; temporäre `vorschau_benutzeravatare.html` entfernt.


---

## Schritt 069 – 25.12.2026: 1:1 Benutzer → Benutzer Fotos (reine 4-Spalten-Kontroll-Übersicht ohne Upload & Massenlöschung)

### Ziel
Umstellung von **Benutzer → Benutzerfotos** (`route=user-photos`) auf eine reine Moderations- und Kontroll-Übersicht exakt laut Nutzer-Screenshot (`10-42-31`) und abgenommener Browser-Vorschau (`vorschau_benutzerfotos.html`): Entfernung des Admin-Upload-Formulars, 4-Spalten-Bildraster mit farbigem Benutzernamen-Link & Checkbox `☐ löschen` sowie zentrierter Fußleiste *Markierte löschen*.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/UsersController.php` *(`bulk_delete` auf Benutzerfotos erweitert)*
- `upload_files/app/Admin/views/users/media_list.php` *(reine 4-Spalten-Kontroll-Übersicht „Benutzer Fotos“)*
- `upload_files/assets/css/acp.css` *(`.mnc-photo-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 89 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **89/89 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY69_OK`, `LIVE_CSS=200`, `LIVE_ACP=200`; temporäre `vorschau_benutzerfotos.html` entfernt.


---

## Schritt 070 – 25.12.2026: 1:1 Benutzer → Signatur-Bilder (reine Kachel-Kontroll-Übersicht ohne Upload & Entfernen)

### Ziel
Umstellung von **Benutzer → Signatur-Bilder** (`route=user-signatures`) auf die reine Moderations- und Kontroll-Übersicht exakt laut Nutzer-Screenshot (`10-47-21`) und abgenommener Browser-Vorschau (`vorschau_signaturbilder.html`): Entfernung des Upload-Formulars und des Header-Buttons *Zur Benutzerliste*, kompakte Kacheln mit farbigem Benutzernamen-Link + `(#ID · KB)`, Signatur-Bild und rotem *Löschen*-Button.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/UsersController.php` *(Filter auf `sig_image_path != ''` + Live-Dateigröße in KB)*
- `upload_files/app/Admin/views/users/signatures.php` *(reine Kachel-Kontroll-Übersicht „Benutzer Signatur-Bilder“)*
- `upload_files/assets/css/acp.css` *(`.mnc-sig-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 90 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **90/90 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY70_OK`, `LIVE_CSS=200`, `LIVE_ACP=200`; temporäre `vorschau_signaturbilder.html` entfernt.



---

## Schritt 071 – 25.12.2026: 1:1 Benutzer → Benutzer DB Säubern (3×3 Schnellauswahl-Kacheln, 2×2 Filter, E-Mail-Liste & Userabgleich)

### Ziel
Umstellung von **Benutzer → Benutzer DB Säubern** (`route=users-cleanup`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshot (`10-52-34`) und abgenommener Browser-Vorschau (`vorschau_benutzer_cleanup.html`): Backup-Warnhinweis mit Direktlink, 3×3 Schnellauswahl-Kacheln mit farbigen Duotone-SVG-Icons, 2×2 Filterleiste, E-Mail-Listen-Massenlöschung, Userabgleich (verwaiste User-IDs in Core- und eigenen Tabellen prüfen & 1-Klick-bereinigen) sowie paginierte *User Tabelle verwalten* mit Rollenfarben, Forenpost-Zähler und striktem Hauptadmin-/Selbstschutz. Damit ist der gesamte ACP-Bereich **Benutzer** zu 100 % 1:1 abgeschlossen.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/UsersController.php` *(alle 9 Filtermodi, `delete_by_emails`, `check_orphan`/`purge_orphan` kompatibel mit MySQL & SQLite, Forenpost-Zähler & Pagination)*
- `upload_files/app/Admin/views/users/cleanup.php` *(1:1 Backup-Hinweis, 3×3 Kacheln, E-Mail-Listen-Formular, 2×2 Filterleiste, Userabgleich & paginierte User-Tabelle)*
- `upload_files/assets/css/acp.css` *(`.mnc-uc-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 91 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal PHP 8.5.13 & live PHP 8.5.14) · **Testsuite:** **91/91 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 517,0 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 623,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY71_OK`, Live-PHP-Lint fehlerfrei, temporäre `vorschau_benutzer_cleanup.html` entfernt.



---

## Schritt 072 – 25.12.2026: 1:1 Benutzer DB Säubern – Info-Mail Konfiguration, Direktversand ({USERNAME}) & Tabellen-Sortierung

### Ziel
Umsetzung der **Info-Mail Konfiguration** hinter der Kachel *Mail Konfiguration starten.* in **Benutzer → Benutzer DB Säubern** exakt laut Nutzer-Screenshot (`11-07-17`) und abgenommener Browser-Vorschau (`vorschau_cleanup_mailconfig.html`) inklusive Direktversand an ausgewählte Benutzer, klickbarer Spalten-Sortierung, grün/rot Status-Farbcodierung und MariaDB-`information_schema.COLUMNS`-Fix.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Services/Mailer.php` *(optionaler Parameter `$fromNameOverride` für konfigurierbaren Absendernamen)*
- `upload_files/app/Admin/UsersController.php` *(`mode=mail_config`, `save_mail_config`, `send_info_mail` mit `{USERNAME}`-Ersetzung, Spalten-Sortierung `sort`/`dir`, MariaDB-`information_schema.COLUMNS`-Abfrage)*
- `upload_files/app/Admin/views/users/cleanup.php` *(1:1 Info-Mail Konfiguration, Seitennummern-Leiste, Sortierpfeile, grün/rot Aktivitäts- & Forenpost-Farbcodierung, Senden-Button)*
- `upload_files/assets/css/acp.css` *(`.mnc-uc-pageline`, `.mnc-uc-sort-*`, `.mnc-uc-act-*`, `.mnc-uc-posts-*`, `.mnc-uc-mailfoot`)*
- `tests/run_tests.php` *(erweitert auf 92 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal PHP 8.5.13 & live PHP 8.5.14) · **Testsuite:** **92/92 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 519,0 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 625,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Erfolgreich ausgerollt & direkt gegen Live-MariaDB verifiziert (`MAILCFG=200:OK SORT=200:OK`); temporäre `vorschau_cleanup_mailconfig.html` entfernt.



---

## Schritt 073 – 25.12.2026: 1:1 ACP-Menü „Sonstiges“ exakt sortiert (+ Duplikat-Bereinigung auf mynextgaming.de)

### Ziel
Exakte 1:1-Sortierung der 13 Einträge unter **ACP → Sonstiges** in `AdminApp.php` passend zur bereinigten Referenz-Reihenfolge (Infomailer, Werbung & Banner, Kommentare, Datenbank-Backup, System- & DB-Cleanup, Grafiken & Medien, Smilies, Designs, Vorlagen, Gästebuch, Messenger Cleanup, Weblinks, Defekt-Meldungen) bei Erhalt aller farbigen Duotone-Icons. Zudem wurden auf ausdrücklichen Nutzer-Wunsch die 5 doppelten Einträge in `pk__admin_menu` der Referenz-Instanz `mynextgaming.de` bereinigt.

### Erstellte / geänderte Dateien (MyNextCMS: 1 Datei)
- `upload_files/app/Core/AdminApp.php` *(1:1-Sortierung des Menüs `misc` / Sonstiges)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** 0 Fehler · **Testsuite:** **92/92 bestanden** (`0` Warnungen/Deprecations) · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY73_OK`.



---

## Schritt 074 – 25.12.2026: 1:1 Sonstiges → Infomailer (ACP Infomailer 2.0)

### Ziel
Umstellung von **Sonstiges → Infomailer** (`route=infomailer`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshot (`11-23-30`) und abgenommener Browser-Vorschau (`vorschau_infomailer.html`): Kopfkarte *ACP Infomailer 2.0* mit weißer 3-Tab-Leiste, Format/Reply-To/SMTP-Status-Zeile, vollständige Zielgruppen-Auswahl (inkl. Multi-Rollen-Checkboxen mit Live-Zählern, Multi-Gruppen-Listbox, Inaktive > X Tage, Einzelbenutzer per Name/Nick/ID & Opt-Out-Schalter), alle 8 Platzhalter, Entwurfs-Speicherung und dunkelgrüne Fußleiste mit 3 weißen Buttons.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/InfomailerController.php` *(HTML/Klartext, Reply-To, Multi-Rollen/Gruppen, Inaktive > X Tage, Name/Nick/ID-Auflösung, alle 8 Platzhalter, Entwurfs-Speicherung `save_draft`)*
- `upload_files/app/Admin/views/misc/infomailer.php` *(1:1 Kopfkarte + weiße Tab-Leiste + Formular + 3 Fuß-Buttons)*
- `upload_files/assets/css/acp.css` *(`.mnc-im-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 93 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **93/93 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 521,6 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 628,3 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Tabs gegen Live-MariaDB verifiziert (`EMAIL=200:OK PM=200:OK OPTIN=200:OK`); temporäre `vorschau_infomailer.html` entfernt.



---

## Schritt 075 – 25.12.2026: 1:1 Sonstiges → Werbung & Banner (Sicherheitswarnbox, Neue Einblendung & geschaltete Banner)

### Ziel
Umstellung von **Sonstiges → Werbung & Banner** (`route=banners`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshot (`11-31-07`) und abgenommener Browser-Vorschau (`vorschau_werbung.html`): gelbe Sicherheitswarnbox oben, Karte *Neue Einblendung* (Bannercode, Relation der Einblendung, Optionen `aktiviert` / `zurücksetzen`, einklappbare Bild-/Link-/Zeitraum-Optionen, dunkelgrüne Fußleiste *Speichern* / *Löschen*) sowie der untere Bereich *geschaltete Banner* als 2-spaltige Blockkarten mit prozentualer Einblendungshäufigkeit, Relation, Aktiv-seit-Zeitstempel, Einblendungen, grün/rot Status-Toggle und Duotone-Bearbeiten-/Löschen-Icons.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Models/StatsAndBanners.php` *(optionales `reset_stats` in `updateBanner()`)*
- `upload_files/app/Admin/StatsBannerAdminController.php` *(automatischer Titel-Fallback aus Bannercode + `reset_stats`)*
- `upload_files/app/Admin/views/misc/banners.php` *(1:1 Warnbox, Neue Einblendung & geschaltete Banner)*
- `upload_files/assets/css/acp.css` *(`.mnc-ad-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 94 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **94/94 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 522,7 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 629,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`BANNERS=200:OK`); temporäre `vorschau_werbung.html` entfernt.



---

## Schritt 076 – 25.12.2026: 1:1 Navboxen „Oben“ & „Unten“ (Standard-Seeds & echte Live-Steuerung im Frontend)

### Ziel
Befüllung der bisher leeren Zonen **Oben** (Header-Navigationsleiste) und **Unten** (Footer-Navigationsleiste) im Navboxen-Board (`route=widgets`) mit dem neuen Navbox-Typ `nav_link` sowie echte Live-Steuerung der oberen und unteren Portalleiste im Frontend (`default`-Theme inkl. `&hnav=o`/`&hnav=u`-Unterstützung).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Models/Navigation.php` *(`nav_link` in `CORE_WIDGETS` + idempotentes `seedTopBottomDefaults()` für Oben `1–9` & Unten `1–6`)*
- `upload_files/app/Services/WidgetRenderer.php` *(`renderNavLinkItem()` für `nav_link`)*
- `upload_files/app/Core/App.php` *(`topWidgets` ans Frontend-View übergeben)*
- `upload_files/themes/default/views/layout.php` *(live Ausgabe von `$topWidgets` in `<nav class="mnc-classic-topnav">` & `$bottomWidgets` in `<footer class="mnc-classic-footer">` inkl. `&hnav=u`)*
- `tests/run_tests.php` *(erweitert auf 95 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **95/95 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 523,6 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 630,3 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** `seedTopBottomDefaults()` auf Live-MariaDB ausgeführt & live verifiziert (`HAS_TOP=YES HAS_BOT=YES`, `LIVE_HOME=200`).



---

## Schritt 077 – 25.12.2026: 1:1 Sonstiges → Kommentare (Steuerleiste, BBCode-Karten & Bearbeiten im neuen Fenster)

### Ziel
Umstellung von **Sonstiges → Kommentare** (`route=comments`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshots (`11-54-04` & `11-56-26`) und abgenommener Browser-Vorschau (`vorschau_kommentare.html`): hellgrüne Steuerleiste mit Seitennummern links und Bereichs-/Status-Filter + Massenlöschung rechts, einzelne BBCode-gerenderte Kommentar-Karten mit 4 farbigen Duotone-Aktions-Icons sowie die separate Ansicht *Kommentar bearbeiten* (`&edit=<id>`, öffnet im neuen Fenster via `target="_blank"`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Models/Comment.php` *(`listPaginated()`, `findById()`, `updateComment()`, `deleteMany()`)*
- `upload_files/app/Admin/ContentAdminController.php` *(Pagination, Bereichs-/Status-Filter, `edit`, `update`, `bulk_delete`)*
- `upload_files/app/Admin/views/content/comments.php` *(1:1 Kommentar-Übersicht & separate Maske „Kommentar bearbeiten“)*
- `upload_files/assets/css/acp.css` *(`.mnc-cm-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 96 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **96/96 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 526,9 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 633,6 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`COMMENTS=200:OK`); temporäre `vorschau_kommentare.html` entfernt.



---

## Schritt 078 – 25.12.2026: 1:1 Sonstiges → Datenbank (Datenbank pflegen, Datenbankexport & Admin Clean-up)

### Ziel
Umstellung von **Sonstiges → Datenbank** (`route=backup`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshot (`11-59-06`) und abgenommener Browser-Vorschau (`vorschau_datenbank.html`): Block *Datenbank pflegen* (`Überprüfen`, `Reparieren`, `Optimieren`, `Schema prüfen & aktualisieren`), Block *Datenbankexport* (Multi-Tabellen-Auswahl, Struktur/Daten/DROP/DELETE/vollständige INSERTS, Letztes Backup-Warnhinweis, direkter Download oder Server-Speicherung) sowie Block *System & Datenbank aufräumen (Admin Clean-up)* mit Live-Zählern. Menü-Label unter *Sonstiges* auf *Datenbank* vereinheitlicht.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Services/BackupService.php` *(`generateSqlDump()`, `maintainTables()` für MariaDB & SQLite, `old_forum_reads` & `total_referrers`)*
- `upload_files/app/Admin/MaintenanceController.php` *(`maintain_tables`, `export_sql` Download/Server, `run_admin_cleanup`, `last_db_backup_at`)*
- `upload_files/app/Core/AdminApp.php` *(Menü-Label „Datenbank“)*
- `upload_files/app/Admin/views/misc/backup.php` *(1:1 3-Block-Ansicht + Server-Backups)*
- `upload_files/assets/css/acp.css` *(`.mnc-db-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 97 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **97/97 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 531,0 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 637,7 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`DB_VIEW=200:OK`, alle MariaDB-Tabellen per `CHECK TABLE` geprüft); temporäre `vorschau_datenbank.html` entfernt.



---

## Schritt 079 – 25.12.2026: 1:1 Sonstiges → System- & DB-Cleanup 2.0 (gelöschte PNs, Foren-Lesemarkierungen & Referer)

### Ziel
Umstellung von **Sonstiges → System- & DB-Cleanup** (`route=cleanup`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshot (`12-15-42`) und abgenommener Browser-Vorschau (`vorschau_system_cleanup.html`): Ergänzung der fehlenden Bereinigungs-Aufgaben (*Gelöschte Private Nachrichten* & *Alte Foren-Lesemarkierungen > 90 Tage*), Referer-/Audit-Tage-Dropdowns mit Gesamt-/Frist-Zählern und einheitlicher dunkelgrüner Fußleiste *Ausgewählte Bereinigungen starten*.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Services/BackupService.php` *(`deleted_pms` in `previewCleanup()` & `runSelectiveCleanup()`)*
- `upload_files/app/Admin/MaintenanceController.php` *(`task_deleted_pms`, `task_forum_reads`, `task_temp`)*
- `upload_files/app/Admin/views/misc/cleanup.php` *(1:1 System- & DB-Cleanup 2.0)*
- `tests/run_tests.php` *(erweitert auf 98 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **98/98 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 531,1 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 637,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`CLEANUP=200:OK`); temporäre `vorschau_system_cleanup.html` entfernt.



---

## Schritt 080 – 25.12.2026: 1:1 Sonstiges → Grafiken (2-Spalten-Grafikarchiv mit BB-Code, 5-Spalten-Raster & Ordnerbaum)

### Ziel
Umstellung von **Sonstiges → Grafiken** (`route=media`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshot (`12-18-02`) und abgenommener Browser-Vorschau (`vorschau_grafiken.html`): 2-Spalten-Grafikarchiv mit aufklappbarem *Neue Grafik hochladen*-Panel, *Markierte Grafik: Löschen*, Live-`BB-Code:`-Feld, 5-Spalten-Bildraster mit Pagination (25/Seite) und rechter Verzeichnis- & Dateiliste (`uploads/media`, `catimages`, `avatars`, `photos`, `signatures`, `attachments`). Menü-Label auf *Grafiken* gekürzt.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Admin/DesignMediaController.php` *(6 Verzeichnisse, alphabetische Sortierung & Pagination 25/Seite)*
- `upload_files/app/Core/AdminApp.php` *(Menü-Label „Grafiken“)*
- `upload_files/app/Admin/views/misc/media.php` *(1:1 2-Spalten-Grafikarchiv)*
- `upload_files/assets/css/acp.css` *(`.mnc-gfx-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 99 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **99/99 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`MEDIA=200:OK`, `LIVE_HOME=200`, `LIVE_CSS=200`); temporäre `vorschau_grafiken.html` entfernt.



---

## Schritt 081 – 25.12.2026: 1:1 Sonstiges → Smilies (Übersicht + Smilie Erstellen/Bearbeiten im neuen Fenster)

### Ziel
Umstellung von **Sonstiges → Smilies** (`route=smilies`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshots (`12-27-15` & `12-27-42`) und abgenommener Browser-Vorschau (`vorschau_smilies.html`): Radio-Auswahlliste mit *Smilie*, *Code*, *Bedeutung*, *Pfadangabe* & *Anzeige* (`Direkt` / `Pop-Up`) sowie separate Maske *Smilie Erstellen / Bearbeiten* (`&tab=new` / `&edit=<id>`), die per `target="_blank"` im neuen Fenster öffnet.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/ForumAdminController.php` *(`mode=list|form`, `display_mode` Direkt/Pop-Up in `mnc_config` `smilies_popup_ids`)*
- `upload_files/app/Admin/views/forum/smilies.php` *(1:1 Smilies-Übersicht + separate Maske im neuen Fenster)*
- `upload_files/assets/css/acp.css` *(`.mnc-sm-*`-Styles)*
- `tests/run_tests.php` *(Meilenstein: **100** End-to-End-Tests!)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **100/100 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 533,2 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 639,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`SM_LIST=200:OK SM_NEW=200:OK`); temporäre `vorschau_smilies.html` entfernt.



---

## Schritt 082 – 25.12.2026: 1:1 Sonstiges → Designs (Übersicht, Design bearbeiten/erstellen, ZIP- & JSON-Export/Import inkl. aller Theme-Ordner)

### Ziel
Umstellung von **Sonstiges → Designs** (`route=styles`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshots (`12-33-29`, `12-33-49`, `12-35-06`, `12-35-36`) und abgenommener Browser-Vorschau (`vorschau_designs.html`) sowie Ausbau um vollständigen **ZIP-Export & ZIP-Import inklusive aller Theme- & Asset-Ordner** (`.mncdesign.zip` + `.mncstyle.json`).

### Getroffene Architektur-Entscheidungen
1. **Kombinierte 1:1-Design-Übersicht (`DesignMediaController::buildDesignCatalog()` & `views/misc/styles.php`):**
   - Zeigt alle installierten Themes (z. B. `mynextgamingV3` / `mynextgamingV3 Hell` oder per ZIP importierte Themes), die 11 eingebauten Standard-Farbdesigns (`Standardvorlagen (schreibgeschützt)`) sowie alle eigenen Custom-Styles aus `mnc_styles` in einer Radio-Auswahltabelle (*Design*, *Vorlagenpaket*, *Benutzerauswahl*).
   - Aktives Standard-Design fett hervorgehoben (+ `Aktiv`-Badge); 1-Klick-Aktivierung funktioniert sowohl für eingebaute Themes/Presets (schreibt via `Config::save()` in `mnc_config` + `Style::setDefault(0)`) als auch für Custom-Styles (`Style::setDefault($id)`).
2. **Design bearbeiten / erstellen (`&tab=new`, `&edit=<id>`, `&copy=<key>`):**
   - Separate 1:1-Bearbeitungsansicht mit 2-spaltiger Sprungmarken-Box, Basisangaben, Vorlagenpaket (alle lokal installierten Themes via `Style::cleanBaseTheme()`), Farbpreset, Hell-/Dunkel-Modus, Custom-CSS, Benutzerauswahl/Standard-Radios sowie *Hintergrund- & Basisangaben* (Seitenbreite, Grund-Schriftgröße, Farb-Overrides). Schreibgeschützte Standard-Designs werden beim Klick auf *Editieren* direkt als eigene Kopie vorbelegt.
3. **Vollständiger ZIP- & JSON-Export/Import inkl. aller Theme-Ordner (`exportDesignByKey()`, `importDesignZipFile()`):**
   - **Exportieren (`Exportieren >>`):** Erstellt per `ZipArchive` ein komplettes `.mncdesign.zip` mit `design.json` sowie rekursiv allen Unterordnern & Dateien aus `themes/<slug>/` (`theme/<slug>/...`) und optional `assets/themes/<slug>/` (Fallback `.mncstyle.json`, falls `ZipArchive` fehlt).
   - **Importieren (`&tab=import`):** Gelbe Sicherheits-Warnbox, Datei-Upload oder sicherer Server-Pfad (`storage/` / `uploads/` mit `realpath`-Guard). Entpackt `.zip`/`.mncdesign.zip` mit striktem Zip-Slip-Schutz, Dateiendungs-Whitelist und Schutz für das Core-Theme `default` direkt in `themes/<slug>/` und legt das zugehörige Style-Profil in `mnc_styles` an.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Models/Style.php` *(`PRESET_COLORS`, `cleanBaseTheme()` für beliebige Theme-Slugs)*
- `upload_files/app/Core/AdminApp.php` *(Menü-Label „Designs“)*
- `upload_files/app/Admin/DesignMediaController.php` *(1:1-Katalog, Aktivieren, Editor-Vorbelegung, ZIP-/JSON-Export & sicherer ZIP-/JSON-Import inkl. aller Theme-Ordner)*
- `upload_files/app/Admin/views/misc/styles.php` *(1:1 Übersicht, Bearbeiten/Erstellen & Importieren)*
- `upload_files/assets/css/acp.css` *(`.mnc-design-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 101 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **101/101 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 541,8 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 648,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`DES_LIST=200:OK DES_NEW=200:OK DES_IMP=200:OK ZIP_EXT=YES HTTP_HOME=200`); temporäre `vorschau_designs.html` entfernt.



---

## Schritt 083 – 25.12.2026: Design bearbeiten / erstellen 1:1 Vollversion (Alle 14 Sprungmarken & alle 13 Design-Sektionen)

### Ziel
Vollständiger Ausbau der Design-Bearbeitungsmaske (*Sonstiges → Designs → Design bearbeiten / erstellen*) auf alle **14 Sprungmarken und 13 detaillierten Design-Sektionen** (gemäß Nutzer-Feedback zu Screenshot `12-48-27` und abgenommener Vorschau `vorschau_design_editor.html`) inkl. `{IMAGEDIR}`-Grafikverzeichnis, optionaler lokaler CSS-Datei, synchronisierter Color-Picker/Hex-Felder und vollständiger Live-CSS-Ausgabe im Frontend (0 DB-Migrationen, 100 % sicher in `mnc_styles.vars_json` ohne `eval()`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Models/Style.php` *(alle 35 Farb-Keys, `FONT_FAMILIES`-Whitelist, 13 Layout-/Pfad-Optionen & vollständiger `renderStyleCss()`-Generator inkl. `{IMAGEDIR}` & Path-Traversal-geschützter optionaler CSS-Datei)*
- `upload_files/app/Admin/DesignMediaController.php` *(Verarbeitung aller 13 neuen Layout-/Pfad-Felder & 35 Farb-Overrides beim Speichern)*
- `upload_files/app/Admin/views/misc/styles.php` *(alle 14 Sprungmarken, alle 13 Design-Sektionen & Live-Hex/Color-Picker-Synchronisation)*
- `upload_files/assets/css/acp.css` *(`.mnc-design-cfield` & `.mnc-design-hex`)*
- `tests/run_tests.php` *(Test 101 um alle 13 Sektionen, `{IMAGEDIR}`-Auflösung & Live-CSS-Ausgabe erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **101/101 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 548,5 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 655,3 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`DES_FULL13=200:OK HTTP_HOME=200`); temporäre `vorschau_design_editor.html` entfernt.



---

## Schritt 084 – 25.12.2026: Design-Editor Detail-Ergänzung (Kopfzelle, Hauptnavigation, Linker & Rechter Inhaltsbereich 1:1)

### Ziel
Ergänzung sämtlicher Detailfelder aus Nutzer-Screenshot `12-53-16` direkt im Design-Editor (*Sonstiges → Designs → Design bearbeiten / erstellen*) inkl. vollständiger Live-CSS-Ausgabe:
- **Kopf- & Logobereich / Hauptnavigation:** `Schriftart der Kopfzelle`, `Schriftgröße der Kopfzelle`, `Schriftfarbe`, `Linkfarbe`, `Hoverfarbe` sowie Schriftart/Größe für die Hauptnavigation.
- **Linker & Rechter Inhaltsbereich (spiegelbildlich):** `Breite` (Pixel `100–400` oder `auto`), `Hintergrundfarbe`, `Hintergrundgrafik`, `Wiederholung der Hintergrundgrafik` (inkl. `repeat-y` Y-Achse), `Randabstand`, `Einzug` der Kategorietitel, `Ausrichtung der Kategorietitel`, `Schriftart`, `Schriftgröße`, `Schriftfarbe`, `Hoverfarbe`, `Hintergrundfarbe der Kategorieleiste` und `Hintergrundgrafik der Kategorieleisten`.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Models/Style.php` *(`BG_REPEATS`, erweiterte `FONT_FAMILIES` & `VAR_KEYS`, `auto`-Spaltenbreite, `{IMAGEDIR}`-relativer Grafik-Resolver & vollständiges Seitenleisten-/Kopfzellen-CSS)*
- `upload_files/app/Admin/DesignMediaController.php` *(Speichern aller 23 neuen Detailfelder)*
- `upload_files/app/Admin/views/misc/styles.php` *(alle Detail-Zeilen in Sektionen 1, 3, 4, 5 & 6)*
- `tests/run_tests.php` *(Test 101 um Einzug, Padding, `repeat-y`, Kopfzellen- & Seitenleisten-Hover/Grafiken erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **101/101 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 550,6 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 657,4 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`DES_EXT84=200:OK HTTP_HOME=200`).



---

## Schritt 085 – 25.12.2026: Design-Editor Abschluss-Ergänzung (Verweisleisten oben/unten, Copyright-Detailfelder & „Als Kopie speichern“)

### Ziel
Ergänzung aller restlichen Felder aus Nutzer-Screenshot `12-59-46` im Design-Editor (*Sonstiges → Designs → Design bearbeiten / erstellen*):
- **Hauptnavigation (oben) & Ergänzende Navigation (unten):** `Ausrichtung`, `Hintergrundfarbe der Verweisleiste`, `Hintergrundgrafik der Verweisleiste`, `Schriftart der Verweise`, `Schriftgröße der Verweise`, `Schriftfarbe`, `Linkfarbe`, `Hoverfarbe`.
- **Website-Informationen (Copyright):** `Schriftart`, `Schriftgröße`, `Schriftfarbe`, `Linkfarbe`, `Hintergrundfarbe`, `Hintergrundgrafik`, `Ausrichtung`.
- **Sektion „Speichern“:** eigener dunkelgrüner Abschnitt mit Radio-Auswahl **`Als Kopie speichern`** (`Ja`/`Nein`), die beim Speichern direkt ein neues Design anlegt statt das bestehende zu überschreiben.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Models/Style.php` *(Verweisleisten- & Footer-CSS inkl. Ausrichtung, Hintergrundgrafik & Schriftart/-größe)*
- `upload_files/app/Admin/DesignMediaController.php` *(`save_as_copy` & neue Nav-/Footer-Optionen)*
- `upload_files/app/Admin/views/misc/styles.php` *(Sektionen 4, 7, 13 & 14 „Speichern“ mit „Als Kopie speichern“)*
- `tests/run_tests.php` *(Test 101 um Verweisleisten-Grafiken, Copyright-Felder & „Als Kopie speichern“ erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **101/101 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 551,5 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 658,2 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`DES_EXT85=200:OK HTTP_HOME=200`).



---

## Schritt 086 – 25.12.2026: 1:1 Sonstiges → Vorlagen (Übersicht, Code-Editor mit Vorschau/Kopieren/Zurücksetzen/Suche, eigene Vorlagen & ZIP-/JSON-Export/Import)

### Ziel
Umstellung von **Sonstiges → Vorlagen** (`route=templates`) auf das exakte 1:1-Original-Layout laut Nutzer-Screenshots (`13-03-35` & `13-06-10`) und abgenommener Browser-Vorschau (`vorschau_vorlagen.html`): gelbe Sicherheits-Warnbox, *Vorlagenpaket*-Auswahl inkl. *Optionen*, Live-Suche + Listbox mit 4 gestapelten Aktionsbuttons (*Editieren, Exportieren >>, Erstellen, Löschen*), *Vorlage importieren* sowie 1:1-Code-Editor (*Vorlagenname*, *Vorlagenpaket*, *Vorschau*, *Kopieren*, *Zurücksetzen*, *Suche im Code* & *Speichern / Abbrechen / Löschen*).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Models/TemplateAndTeaser.php` *(`isValidSlotKey()` für eigene Vorlagen-Schlüssel, `resetAllOverrides()`, 0 `eval()`)*
- `upload_files/app/Core/AdminApp.php` *(Menü-Label „Vorlagen“)*
- `upload_files/app/Admin/DesignMediaController.php` *(Paket-Auflistung, Theme-Views schreibgeschützt, Einzel-JSON-Export `.mnctpl.json`, Paket-ZIP-Export `.mnctemplates.zip`, sicherer Upload-Import)*
- `upload_files/app/Admin/views/misc/templates.php` *(1:1 Übersicht, Code-Editor mit Toolbar & Paket-Optionen)*
- `upload_files/assets/css/acp.css` *(`.mnc-tpl-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 102 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **102/102 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 557,5 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 664,2 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`TPL_LIST=200:OK TPL_EDIT=200:OK TPL_OPTS=200:OK HTTP_HOME=200`); temporäre `vorschau_vorlagen.html` entfernt.



---

## Schritt 087 – 25.12.2026: Eigene Vorlagenpakete (Anlegen/Umbenennen/Löschen), HTML-Mustervorlagen & `mynextgamingV3` Live-Testinstallation

### Ziel
1. Alle 8 Layout-Blöcke (`TemplateAndTeaser::SLOTS`) mit sofort nutzbaren HTML-Standardmustern vorbelegt (bleiben im Frontend inaktiv bis zum Speichern).
2. Nachrüstung eigener benannter **Vorlagenpakete** unter *Sonstiges → Vorlagen → Optionen* (anlegen mit optionaler Vorbelegung, umbenennen, löschen, ZIP-Export & Import direkt ins gewählte Paket; gespeichert in `mnc_config.template_packs` & `mnc_template_overrides` ohne DB-Migration).
3. Test-Installation des separaten Theme-Pakets `themes/mynextgaming/` (`mynextgamingV3` & `mynextgamingV3 Hell`) auf `http://mynextcms.de/` (Core-ZIP bleibt weiterhin sauber getrennt).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Models/TemplateAndTeaser.php` *(HTML-Mustervorlagen für alle 8 Slots)*
- `upload_files/app/Admin/DesignMediaController.php` *(`pack_create`, `pack_rename`, `pack_delete`, `loadCustomTemplatePacks()`, Paket-Prefix `pack/<slug>/`)*
- `upload_files/app/Admin/views/misc/templates.php` *(Dropdown inkl. eigener Pakete + Optionen-Verwaltung)*
- `tests/run_tests.php` *(Test 102 um eigenes Vorlagenpaket Anlegen/Umbenennen/Löschen erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **102/102 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 559,8 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 666,6 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** `DES_MNG=200:OK`, `TPL_MNG=200:OK`, `TPL_PACK_OPT=200:OK`, `HTTP_HOME=200`.



---

## Schritt 088 – 25.12.2026: 1:1 Sonstiges → Gästebuch + scharfe SVG-Dreieckspfeile in der linken ACP-Navigation

### Ziel
1. Austausch der winzigen Unicode-Chevrons in der linken ACP-Navigation durch gestochen scharfe **SVG-Dreieckspfeile** (geschlossen dunkel nach rechts `▶`, geöffnet orange nach unten `▼`).
2. Umstellung von **Sonstiges → Gästebuch** (`route=guestbook`) auf das exakte 1:1-Layout laut Nutzer-Screenshot (`13-27-03`) und abgenommener Vorschau (`vorschau_gaestebuch.html`): gelbe Prüf-Hinweis-Leiste (*Offene Einträge anzeigen*), 4-Spalten-Filterkarte inkl. *Admin-Freigabe*-Badge, *Autor / User-ID* & DSGVO-konformem *IP-Adresse / Hash*-Filter sowie 3-Spalten-Eintragsansicht (*Checkbox*, *Autor / Metadaten*, *Beitrag* inkl. BBCode-Rendering & Team-Antwort) + Massenaktions-Fußleiste.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Admin/views/layout.php` *(SVG-Dreieckspfeile in der linken ACP-Navigation)*
- `upload_files/app/Models/Guestbook.php` *(`countPending()`, IP-Hash- & User-ID-Filter in `listFiltered()`)*
- `upload_files/app/Admin/CommunityAdminController.php` *(`ip`-Filter, `pendingCount`, `moderateActive`, Standard `epp=10` & Kopf-Pagination)*
- `upload_files/app/Admin/views/community/guestbook.php` *(1:1 Gästebuch-Verwaltung)*
- `upload_files/assets/css/acp.css` *(`.mnc-acp-chevron` & `.mnc-gb-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 103 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **103/103 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 561,6 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 668,3 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`GB_VIEW=200:OK HTTP_HOME=200`); temporäre `vorschau_gaestebuch.html` entfernt.



---

## Schritt 089 – 25.12.2026: `Messenger Cleanup` aus `Sonstiges` entfernt & PN-Bereinigung zentral in `System- & DB-Cleanup 2.0` integriert

### Ziel
Entfernen des nicht benötigten Legacy-Menüpunkts *Messenger Cleanup* aus *Sonstiges* (auf Nutzer-Entscheidung) und Integration der Option **„Alte gelesene Private Nachrichten > X Tage“** direkt in *Sonstiges → System- & DB-Cleanup 2.0*.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Core/AdminApp.php` *(Menüpunkt `Messenger Cleanup` aus `Sonstiges` entfernt)*
- `upload_files/app/Services/BackupService.php` *(`old_read_pms` in `previewCleanup()` & `runSelectiveCleanup()`)*
- `upload_files/app/Admin/MaintenanceController.php` *(`task_old_read_pms` & `pm_days`)*
- `upload_files/app/Admin/views/misc/cleanup.php` *(Zeile „Alte gelesene Private Nachrichten“)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **103/103 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 561,8 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 668,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`CLEANUP89=200:OK`).



---

## Schritt 090 – 25.12.2026: 1:1 Statistiken → Seitenzugriffe (6-Spalten-Block, Rekord online, Wer ist online? & getrennter Referrer-Tab)

### Ziel
Umstellung von **Statistiken → Seitenzugriffe** (`route=stats`) auf das exakte 1:1-Layout laut Nutzer-Screenshot (`13-43-22`) und abgenommener Vorschau (`vorschau_statistiken.html`) sowie saubere Trennung vom Tab **Referrer-Links** (`route=stats&tab=referrers`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Models/StatsAndBanners.php` *(`extendedSummary()` mit Max/Min/Durchschnitt & `onlineSnapshot()` für aktive Benutzer & Gast-Sessions ohne Klartext-IP)*
- `upload_files/app/Admin/StatsBannerAdminController.php` *(`tab=impressions|referrers`, automatische Aktualisierung von `stats_record_online_count`/`at` in `mnc_config`)*
- `upload_files/app/Admin/views/misc/stats.php` *(1:1 6-Spalten-Statistikblock, Rekord online, Wer ist online? Benutzer + Gäste, 30-Tage-Verlauf, Top-Inhalte & separater Referrer-Tab)*
- `upload_files/assets/css/acp.css` *(`.mnc-st-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 104 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **104/104 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 564,5 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 671,3 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`ST_IMP=200:OK ST_REF=200:OK`); temporäre `vorschau_statistiken.html` entfernt.



---

## Schritt 091 – 25.12.2026: 1:1 Statistiken → Systeminformationen (kompakte 2-Spalten-Tabelle, DB-Größe, CPU-Load, 11 Schreibrechte & Erweiterte Statistik)

### Ziel
Umstellung von **Statistiken → Systeminformationen** (`route=sysinfo`) auf das exakte 1:1-Layout laut Nutzer-Screenshot (`13-49-53`) und abgenommener Vorschau (`vorschau_systeminfo.html`): kompakte 2-Spalten-Systemtabelle mit echter MariaDB-/SQLite-Datenbankgröße, Avatar-/Upload-Größe, CPU-Auslastung (1/5/15 Min.), 11 Verzeichnis-Schreibrechten (`gesetzt` / `nicht beschreibbar`) sowie aufklappbarer *Erweiterte Statistik* (*Tabellen anzeigen*, *PHP Info Popup öffnen* via `&phpinfo=1`, *PHP-Erweiterungen*, *Online* & *Sicherheits-/Audit-Protokoll*).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/MaintenanceController.php` *(`&phpinfo=1`, `information_schema.TABLES`/SQLite-Größe, `sys_getloadavg()`, 11 Schreibrechte-Checks, `allLoadedExts`)*
- `upload_files/app/Admin/views/misc/systeminfo.php` *(1:1 2-Spalten-Tabelle + aufklappbare Erweiterte Statistik)*
- `upload_files/assets/css/acp.css` *(`.mnc-sys-*`-Styles)*
- `tests/run_tests.php` *(erweitert auf 105 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **Testsuite:** **105/105 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 567,1 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 673,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Direkt gegen Live-MariaDB verifiziert (`SYS91=200:OK`); temporäre `vorschau_systeminfo.html` entfernt.



---

## Schritt 092 – 25.12.2026: 1:1 Konfiguration → Alle Einstellungen (`route=config-all`), Menü-Sortierung & `Standard Seitentitel` / `Alias der Webseite-URL`

### Ziel
Umstellung von **Konfiguration → Alle Einstellungen** (`route=config-all`) auf das exakte 1:1-Layout laut Nutzer-Screenshot (`13-56-41`) und abgenommener Vorschau (`vorschau_konfiguration.html`): 5-Spalten-*Konfiguration Übersicht* mit bunten Duotone-SVG-Icons und darunter **alle 22 Konfigurations-Sektionen direkt eingebettet**, exakte 1:1-Sortierung der linken `Konfiguration`-Navigation sowie Ergänzung der Felder **Standard Seitentitel** (`site_default_title`) und **Alias der Webseite-URL** (`site_url_alias`).

### Getroffene Architektur-Entscheidungen
1. **Exakte 1:1-Menüreihenfolge (`Core\AdminApp`):** `Konfiguration`-Navigation exakt nach Screenshot sortiert (*Alle Einstellungen, Hauptkonfiguration, Artikel, Bewertung, Bots/Crawler, Downloads, E-Mail/SMTP, F.A.Q., Foren, Gästebuch, Inhalt, Kommentar, Link/Verweis, Navigation, News, Seiten, Rechtliches, Sicherheit, Startseite, Statistik, Umfragen, Benutzer, Wartung*).
2. **Vollständige Komplett-Ansicht (`Admin\ConfigController`, `views/config/all.php`):**
   - 5-Spalten-Sprungübersicht (`.mnc-cfg5`) mit bunten Duotone-Icons (`#sec-<key>`).
   - Alle 22 Konfigurations-Views direkt darunter in `.mnc-cfg-all-block` eingebettet inkl. `▲ Nach oben`-Sprunglink und automatischer `return_to`-Injektion in jedes Formular, sodass `ConfigController::redirectAfterSave()` nach dem Speichern direkt zur jeweiligen Sektion (`route=config-all#sec-...`) zurückspringt.
3. **Neue Felder (`views/config/general.php`, `themes/default/views/layout.php`, `themes/mynextgaming/views/layout.php`):**
   - `site_default_title` wird live im `<title>` beider Themes als Fallback/Standard-Seitentitel genutzt; `site_url_alias` speichert alternative Domains/Aliase in `mnc_config`.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Core/AdminApp.php` *(1:1-Sortierung der `Konfiguration`-Navigation)*
- `upload_files/app/Admin/ConfigController.php` *(`site_default_title`, `site_url_alias`, `redirectAfterSave()`, vollständiges Laden aller Sektionsdaten in `allOverview()`)*
- `upload_files/app/Admin/views/config/general.php` *(neue Felder `Standard Seitentitel` & `Alias der Webseite-URL`)*
- `upload_files/app/Admin/views/config/all.php` *(5-Spalten-Sprungübersicht + alle 22 Konfigurations-Sektionen direkt eingebettet)*
- `upload_files/themes/default/views/layout.php` & `upload_files/themes/mynextgaming/views/layout.php` *(`site_default_title` im `<title>`)*
- `upload_files/assets/css/acp.css` *(`.mnc-cfg5`, `.mnc-cfg-all-block`, `.mnc-cfg-all-jump`)*
- `tests/run_tests.php` *(erweitert auf 106 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5.14) · **Testsuite:** **106/106 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 567,7 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 674,4 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 7 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`CONFIG-ALL=200:OK`, `CONFIG=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_konfiguration.html` entfernt.



---

## Schritt 093 – 25.12.2026: 1:1 Konfiguration → Stammdaten-Komplettparität (Zeitzone, gdLib-Status, Textumbruch, ACP-Reauth, Profil-Reloadsperre, Header-Banner & View-Debug)

### Ziel
Vollständige Schließung aller 7 restlichen Stammdaten-Einstellungen laut Nutzer-Screenshots (`14-12-37` & `14-14-45`) und abgenommener Vorschau (`vorschau_stammdaten.html`) – jeweils inklusive echter Live-Wirkung im Core ohne tote Schalter.

### Getroffene Architektur-Entscheidungen
1. **Zeitzone & Sommerzeit-Automatik (`site_timezone`):** In `Core\App::__construct()` per `\DateTimeZone::listIdentifiers()` validiert und via `date_default_timezone_set()` aktiviert; Auswahlfeld in `views/config/general.php`.
2. **Grüner Live-Status `gdLib` (`extension_loaded('gd')`):** Sichtbar bei *Automatische Skalierung von Grafiken* (`general.php`, inkl. `Aktiviert`/`Deaktiviert`-Radios) sowie beim lokalen DSGVO-Captcha (`security.php`).
3. **Automatischer Textumbruch (`text_wordwrap`, Standard `60`, `0` = aus):** In `Services\Bbcode::setWordWrap()` & `applyWordWrapSafe()` umgesetzt – bricht überlange Wörter außerhalb von HTML-Tags & Links mit `<wbr>` um.
4. **Automatische Administrationsanmeldung (`acp_auto_login`, Standard `Ja`):** Bei `Nein` zeigt `Core\AdminApp::handle()` ein sicheres Passwort-Bestätigungs-Gate (`renderReauthGate()`, `password_verify()`, Session-Flag `_mnc_acp_verified_uid`, Audit-Log `acp.reauth_ok`).
5. **Profilbesucher Reloadsperre (`profile_visit_reload_minutes`, Standard `60`):** DSGVO-konform über Session-Map `_mnc_prof_views` in `Controllers\ProfileController::show()` (keine IP-Speicherung).
6. **Werbebanner anzeigen (`banner_header_enabled`, Standard `Nein`):** Lädt über `StatsAndBanners::pickForZone('header')` aktive Kopfbereich-Banner in `App::renderHeaderBanner()` und gibt sie in `themes/default/views/layout.php` & `themes/mynextgaming/views/layout.php` aus.
7. **Templatenamen im Quelltext (`debug_template_comments`, Standard `Nein`):** `Core\View::setDebugComments()` umschließt bei Aktivierung alle Inhalts-Views (nicht `layout`, damit `<!doctype html>` an Position 0 bleibt) mit `<!-- mnc-view: ... -->`.

### Erstellte / geänderte Dateien (11 Dateien)
- `upload_files/app/Core/App.php`, `View.php`, `AdminApp.php`
- `upload_files/app/Services/Bbcode.php`
- `upload_files/app/Controllers/ProfileController.php`
- `upload_files/app/Admin/ConfigController.php`
- `upload_files/app/Admin/views/config/general.php`, `security.php`
- `upload_files/themes/default/views/layout.php`, `themes/mynextgaming/views/layout.php`
- `tests/run_tests.php` *(erweitert auf 107 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **107/107 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 572,1 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 678,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 10 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`CONFIG=200:OK`, `CONFIG-ALL=200:OK`, `CONFIG-SECURITY=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_stammdaten.html` entfernt.



---

## Schritt 094 – 25.12.2026: 1:1 Konfiguration → Meta-Angaben (Schlüsselwörter bis 1000 Zeichen, Live-Zähler, Twitter Cards & Eigene Headerangaben)

### Ziel
Vervollständigung von **Konfiguration → Meta-Angaben** (`route=config-section&s=meta`) auf 1:1-Parität laut Nutzer-Screenshot (`14-20-46`) und abgenommener Vorschau (`vorschau_meta.html`).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Admin/ConfigController.php` *(`meta_keywords` bis 1000 Zeichen, `meta_custom_head` bis 8000 Zeichen bereinigt gegen PHP-/Struktur-Ausbruch)*
- `upload_files/app/Admin/views/config/section.php` *(1:1-Feldreihenfolge, Textareas mit Live-Restzeichenzähler für Schlüsselwörter & Beschreibung, Open-Graph-Hinweis & Eigene Headerangaben)*
- `upload_files/app/Admin/views/config/general.php` *(`meta_keywords` maxlength=1000)*
- `upload_files/themes/default/views/layout.php` & `upload_files/themes/mynextgaming/views/layout.php` *(`twitter:card`, `twitter:image` & `$metaCustomHead` im `<head>`)*
- `tests/run_tests.php` *(erweitert auf 108 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5.14) · **Testsuite:** **108/108 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 572,8 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 679,7 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`META94=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_meta.html` entfernt.



---

## Schritt 095 – 25.12.2026: 1:1 Konfiguration → E-Mail-Versand (Helpdesk Benutzer, 1:1-Aufbau & Kontaktformular-Empfängerwahl)

### Ziel
Umstellung von **Konfiguration → E-Mail-Versand** (`route=config-mailer`) auf die exakte 1:1-Struktur laut Nutzer-Screenshot (`14-25-27`) und abgenommener Vorschau (`vorschau_email.html`) sowie Einführung und Live-Verdrahtung von **Helpdesk Benutzer** (`contact_helpdesk_users`) im öffentlichen Kontaktformular (`route=contact`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Admin/ConfigController.php` *(`contact_helpdesk_users` speichern & `loadHelpdeskCandidates()` für Schnellauswahl in `mailer` & `allOverview`)*
- `upload_files/app/Admin/views/config/mailer.php` *(1:1-Aufbau: Kontaktformular inkl. Helpdesk Benutzer + Schnellauswahl → E-Mail-Fußzeilen → SMTP UTF-8 mit Versandmethode-Radios → Testmail)*
- `upload_files/app/Controllers/SiteController.php` & `upload_files/themes/default/views/site/contact.php` *(DSGVO-sichere Helpdesk-Empfänger-Auflösung & Auswahlfeld ohne Klartext-E-Mail im HTML)*
- `tests/run_tests.php` *(erweitert auf 109 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **109/109 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 574,7 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 681,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`MAIL95=200:OK`, `CONTACT95=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_email.html` entfernt.



---

## Schritt 096 – 25.12.2026: 1:1 Konfiguration → Startseite (Elemente der Startseite, Link zur Startseite & BBCode im Begrüßungstitel)

### Ziel
Vervollständigung von **Konfiguration → Startseite** (`route=config-frontpage`) auf 1:1-Parität laut Nutzer-Screenshot (`14-32-43`) und abgenommener Vorschau (`vorschau_startseite.html`).

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Admin/ConfigController.php` *(`frontpage_elements`, `frontpage_link_url` & Radio `frontpage_welcome_enabled`)*
- `upload_files/app/Admin/views/config/frontpage.php` *(1:1-Reihenfolge inkl. `Elemente der Startseite` + Schnellbuttons, `Link zur Startseite` & `Ja/Nein`-Begrüßung)*
- `upload_files/app/Controllers/SiteController.php` *(sicheres Parsing von `news`/`articles`/`forum`/`downloads`/`page:<slug>` ohne PHP-Include-Risiko)*
- `upload_files/themes/default/views/home.php` & `upload_files/themes/mynextgaming/views/home.php` *(dynamische Blockreihenfolge + BBCode im Begrüßungstitel)*
- `upload_files/themes/default/views/layout.php` & `upload_files/themes/mynextgaming/views/layout.php` *(custom `frontpage_link_url` am Brand-/Logo-Link)*
- `tests/run_tests.php` *(erweitert auf 110 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **110/110 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 575,8 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 682,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 7 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`FRONT96=200:OK`, `HOME96=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_startseite.html` entfernt.



---

## Schritt 097 – 25.12.2026: 1:1 Konfiguration → Zensur- & Bannfunktionen (`{wort}`-Exaktwort-Logik) & globale `Speichern`/`Zurücksetzen`-Fußleiste

### Ziel
Umstellung von **Konfiguration → Zensur- & Bannfunktionen** (`route=config-security`) auf das exakte 1:1-Layout laut Nutzer-Screenshot (`14-37-52`) und abgenommener Vorschau (`vorschau_zensur.html`) sowie Vereinheitlichung der dunklen Smaragd-Speicherleiste (`.mnc-edit-footbar`) mit kräftig grünem **Speichern**- und weißem **Zurücksetzen**-Button.

### Erstellte / geänderte Dateien (12 Dateien)
- `upload_files/app/Core/Auth.php` *(`{wort}`-Exaktmatch, `*`/`?`-Wildcards & Teilstring-Prüfung in `matchesPatternList()`)*
- `upload_files/app/Services/Captcha.php` *(`{wort}`-Einzelwort vs. Teilstring-Zensur in `censorText()`)*
- `upload_files/assets/css/acp.css` *(globaler grüner `Speichern`-Button & weißer `Zurücksetzen`-Button in `.mnc-edit-footbar` + `.mnc-sec-extra`)*
- `upload_files/app/Admin/views/config/security.php` *(1:1 5-Textarea-Aufbau + aufklappbare Captcha-/Registrierungs-/Statusfarben-Optionen)*
- `upload_files/app/Admin/views/config/general.php`, `mailer.php`, `frontpage.php`, `modules.php`, `maintenance.php`, `legal.php`, `section.php` *(einheitliche `Speichern` + `Zurücksetzen`-Leiste)*
- `tests/run_tests.php` *(erweitert auf 111 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **111/111 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 576,5 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 683,7 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 11 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`SEC97=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_zensur.html` entfernt.



---

## Schritt 098 – 25.12.2026: Captcha/Anti-Spam 1:1 in `Stammdaten` & 1:1 `Konfiguration → Benachrichtigungen` (per E-Mail / per PN* live verdrahtet)

### Ziel
Umsetzung der verbindlichen Nutzer-Regel („alles exakt an der Screenshot-Position platzieren“): Verschieben von **Sicherheitsprüfung / Captcha verwenden & Kontakt-Anti-Spam** an seine 1:1-Stelle in *Stammdaten → Weitere Einstellungen* (und Bereinigung von *Zensur- & Bannfunktionen* auf die 5 Listen) sowie vollständige 1:1-Umsetzung von **Konfiguration → Benachrichtigungen** (`route=config-modules`) laut Screenshot (`14-46-19`) mit echter Live-Auslösung.

### Erstellte / geänderte Dateien (10 Dateien)
- `upload_files/app/Core/App.php` *(neue zentrale `notifyEvent()`-Methode für `reg`, `comment`, `guestbook`, `forum`, `submit` + EventBus-Listener `auth.registered`)*
- `upload_files/app/Admin/ConfigController.php` *(Captcha/Anti-Spam-Speicherung in `general()`, abwärtskompatibler Guard in `security()`, 10 Benachrichtigungs-Listen in `modules()`)*
- `upload_files/app/Admin/views/config/general.php` *(1:1 Captcha-/Anti-Spam-Block direkt unter *Weitere Einstellungen*)*
- `upload_files/app/Admin/views/config/security.php` *(saubere 1:1 5-Textarea-Ansicht)*
- `upload_files/app/Admin/views/config/modules.php` *(1:1 Benachrichtigungen: `per E-Mail` & `per PN*` inkl. „Gewählte Benutzer“-Anzeige & Schnellauswahl)*
- `upload_files/app/Controllers/ContentController.php`, `CommunityController.php`, `ForumController.php`, `PortalContentController.php` *(Live-Auslösung von `notifyEvent()`)*
- `tests/run_tests.php` *(erweitert auf 112 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **112/112 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 578,1 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 685,2 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 9 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`CONFIG=200:OK`, `CONFIG-SECURITY=200:OK`, `CONFIG-MODULES=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_benachrichtigungen.html` entfernt.



---

## Schritt 099 – 25.12.2026: 1:1 Konfiguration → Registrierung (3 Auswahlboxen & Aktivierung durch Administrator)

### Ziel
Umstellung von **Konfiguration → Registrierung** (`route=config-section&s=register`) auf die exakte 1:1-Darstellung laut Nutzer-Screenshot (`15-01-35`) und abgenommener Vorschau (`vorschau_registrierung.html`) inkl. Live-Implementierung der *Aktivierung durch Administrator*.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Core/Auth.php` *(`register_activation_mode = admin` legt Konten als `STATUS_PENDING` ohne Selbst-Aktivierungslink an)*
- `upload_files/app/Controllers/AuthController.php` *(klare Rückmeldung bei erforderlicher Admin-Freischaltung)*
- `upload_files/app/Admin/ConfigController.php` *(Mapping von `register_method` & Speicherung von `register_activation_mode`)*
- `upload_files/app/Admin/views/config/section.php` *(1:1 3 Auswahlboxen: Registrierungsmethode, Aktivierungsmethode, Disclaimer anzeigen)*
- `tests/run_tests.php` *(erweitert auf 113 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **113/113 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 578,7 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 685,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`REG99=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_registrierung.html` entfernt.



---

## Schritt 100 – 25.12.2026: Meilenstein – 1:1 Konfiguration → Benutzer Einstellungen (Statusfarben integriert, Kontolösch-Workflow, Benutzerrechte, PN-Vorhaltezeit & Signaturbilder)

### Ziel
Vollständige 1:1-Umsetzung von **Konfiguration → Benutzer Einstellungen** (`route=config-section&s=member`) anhand aller 3 Nutzer-Screenshots (`15-05-54`, `15-09-29`, `15-07-29`) und der abgenommenen Vorschau (`vorschau_benutzer_einstellungen.html`).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/App.php` *(`user_delete`-Ereignis in `notifyEvent()` & `sig_image_display_max_height` in `buildImageResizeCss()`)*
- `upload_files/app/Core/AdminApp.php` *(doppelter Extra-Menüpunkt `Rollen & Statusfarben` aus `Konfiguration` entfernt; `route=roles` über Kopf-Button „Eigene Rollen“ weiterhin erreichbar)*
- `upload_files/app/Admin/ConfigController.php` *(Speicherung aller Rollenfarben, Zonen-Schalter, Kontolösch-Optionen, Benutzerrechte, PN-Vorhaltezeit, Sonstiges & aller 6 Signaturbilder-Felder; Übergabe von `roles` & `helpdeskCandidates` in `section()` & `allOverview()`)*
- `upload_files/app/Controllers/ProfileController.php` *(Durchsetzung von `member_view_min_role` auf Mitgliederliste & Profilen sowie 3-stufiger Kontolösch-Workflow `disabled`/`mark`/`auto` inkl. Team-Benachrichtigung `user_delete`)*
- `upload_files/app/Admin/views/config/section.php` *(vollständige 1:1-Sektion `member` mit Live-Farb-Sync & Gewählte-Benutzer-Anzeige)*
- `tests/run_tests.php` *(erweitert auf 114 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **114/114 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 582,8 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 689,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`MEMBER100=200:OK`, `ALL100=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_benutzer_einstellungen.html` entfernt.



---

## Schritt 101 – 25.12.2026: 1:1 Konfiguration → Foto- & Avatareinstellungen (Benutzer Avatar- & Fotoeinstellung inkl. Rollenstatus & Abmessungen)

### Ziel
Umstellung von **Konfiguration → Foto- & Avatareinstellungen** (`route=config-section&s=avatars`) auf die exakten 2 Blöcke laut Nutzer-Screenshot (`15-30-38`) und abgenommener Vorschau (`vorschau_foto_avatar.html`) inkl. Live-Prüfung im `ProfileController`.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/ConfigController.php` *(Speicherung von `avatar_mode`, `avatar_upload_min_role`, `avatar_dir`, `avatar_max_height`/`width`, `photo_mode`, `photo_dir`, `photo_max_height`/`width` mit voller Abwärtskompatibilität)*
- `upload_files/app/Admin/views/config/section.php` *(1:1 2-Block-Darstellung: Benutzer Avatareinstellung & Benutzer Fotoeinstellung)*
- `upload_files/app/Controllers/ProfileController.php` *(Durchsetzung von `avatar_upload_min_role`, `photo_mode` & getrennten Höhe×Breite-Abmessungen beim Upload)*
- `tests/run_tests.php` *(erweitert auf 115 End-to-End-Tests inkl. Zufalls-IP-Absicherung gegen lokalen Rate-Limit-Cache)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **115/115 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 583,7 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 690,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`AVATAR101=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_foto_avatar.html` entfernt.



---

## Schritt 102 – 25.12.2026: 1:1 Konfiguration → Referrer-Einstellungen (Referrer aufzeichnen, Speicherzeitraum 0 & Live-Anzeige-Filter)

### Ziel
Umstellung von **Konfiguration → Referrer-Einstellungen** (`route=config-section&s=stats`) auf das exakte 1:1-Layout laut Nutzer-Screenshot (`15-32-16`) und abgenommener Vorschau (`vorschau_referrer.html`) inkl. Live-Filterung in *Statistiken → Referrer-Links*.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/ConfigController.php` *(`referer_retention_days` ab `0` erlaubt, sichere Übernahme von `referer_tracking_enabled` & `referer_filter`)*
- `upload_files/app/Admin/views/config/section.php` *(1:1 3-Felder-Ansicht: Referrer aufzeichnen, Speicherzeitraum, Referrer filtern)*
- `upload_files/app/Admin/StatsBannerAdminController.php` *(Live-Ausfilterung von `referer_filter`-Mustern in der Referrer-Links-Anzeige)*
- `tests/run_tests.php` *(erweitert auf 116 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **116/116 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 584,1 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 691,3 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`REF102=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_referrer.html` entfernt.



---

## Schritt 103 – 25.12.2026: Vereinter `Wartungs- & Servicemodus` mit automatischer AddOn-Erkennung & Service-Master-Schalter

### Ziel
Ausbau von **Konfiguration → Wartungs- & Servicemodus** (`route=config-maintenance`) als einziger vereinter Menüpunkt für globalen Wartungsmodus und gezielten Modul-Service-Modus laut Nutzer-Vorgabe & abgenommener Vorschau (`vorschau_wartung_service.html`) – inklusive automatischer Erkennung aller aktivierten AddOns mit Frontend-Seiten.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/PluginManager.php` *(`activeFrontendModules()` & `expandServiceRoutes()` – automatisches Tracking aller von aktiven Plugins registrierten Frontend-Routen ohne Plugin-Patches)*
- `upload_files/app/Core/App.php` *(Service-Master-Schalter `service_mode_enabled`, Expansion von `plugin:<slug>` + Core-Routengruppen, BBCode-fähiger `service_mode_msg`)*
- `upload_files/app/Admin/ConfigController.php` *(10 reine Core-Module + dynamische `activeAddonModules` in `maintenance()` & `allOverview()`, Speicherung von `service_mode_enabled` & `service_mode_msg`)*
- `upload_files/app/Admin/views/config/maintenance.php` *(Live-Status-Banner, Globaler Wartungsmodus, Service-Master-Schalter, Grundpaket-Module + grüner Block „Aktive AddOns“, Schnellbuttons & BBCode-Service-Hinweis)*
- `upload_files/themes/default/views/errors/maintenance.php` *(BBCode-Rendering für Wartungs- & Service-Hinweise)*
- `tests/run_tests.php` *(erweitert auf 117 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **117/117 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 586,7 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 693,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`MAINT103=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_wartung_service.html` entfernt.



---

## Schritt 104 – 25.12.2026: 1:1 Konfiguration → Kommentareinstellungen (BB-Code/Smilies/Grafiken, Gäste-Kommentare, Spamschutz-Minuten & 10.000 Zeichen)

### Ziel
Umstellung von **Konfiguration → Kommentareinstellungen** (`route=config-section&s=comments`) auf das exakte 1:1-Layout laut Nutzer-Screenshot (`15-49-26`) und abgenommener Vorschau (`vorschau_kommentareinstellungen.html`) inkl. vollständiger Live-Verdrahtung im Frontend.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/app/Services/Bbcode.php` *(abwärtskompatible Flags `$allowBbcode`, `$allowSmilies`, `$allowImages` in `Bbcode::toHtml()`)*
- `upload_files/app/Models/Comment.php` *(Zeichenlimit in `create()` & `updateComment()` von 4.000 auf 10.000 Zeichen angehoben)*
- `upload_files/app/Admin/views/config/section.php` *(1:1 Kommentareinstellungen mit kompakten 2-zeiligen Listboxen, Spamschutz in Minuten & 10.000 Zeichen)*
- `upload_files/app/Admin/ConfigController.php` *(Speicherung von `comment_allow_bbcode`, `comment_allow_smilies`, `comment_allow_images`, `comment_guests_allowed`, `comment_flood_min` + Synchronisation `comment_flood_sec`, `comment_max_len` & `comment_moderate`)*
- `upload_files/app/Controllers/ContentController.php` *(echte Gäste-Kommentare mit Gastname, Form-Guard & Captcha, Minuten-Spamschutz, 10.000-Zeichen-Prüfung & Übergabe aller Render-Flags)*
- `upload_files/themes/default/views/content/show.php` *(Verwendung der `Bbcode::toHtml()`-Flags, Gast-Formularfelder & dynamische `maxlength` / BBCode-Leiste)*
- `tests/run_tests.php` *(erweitert auf 118 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **118/118 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 588,5 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 695,6 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 6 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`COMM104=200:OK`, `ALL104=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_kommentareinstellungen.html` entfernt.



---

## Schritt 105 – 25.12.2026: 1:1 Konfiguration → Gästebuch Einstellung (Ja/Nein-Radios, GB-Kommentare, BBCode/Grafiken/Smilies, Spamschutz-Minuten & 10.000 Zeichen)

### Ziel
Umstellung von **Konfiguration → Gästebuch Einstellung** (`route=config-section&s=guestbook`) auf das exakte 1:1-Layout laut Nutzer-Screenshot (`16-11-47`) und abgenommener Vorschau (`vorschau_gaestebuch_einstellung.html`) inkl. vollständiger Live-Verdrahtung im Gästebuch-Frontend.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Models/Guestbook.php` *(Zeichenlimit in `create()` von 4.000 auf 10.000 Zeichen angehoben)*
- `upload_files/app/Admin/views/config/section.php` *(1:1 Gästebuch Einstellung mit `Ja/Nein`-Radios, Kommentaren, BBCode/Grafiken/Smilies, Spamschutz in Minuten & 10.000 Zeichen)*
- `upload_files/app/Admin/ConfigController.php` *(Speicherung von `guestbook_allow_comments`, `guestbook_allow_bbcode`, `guestbook_allow_images`, `guestbook_allow_smilies`, `guestbook_flood_min` + Synchronisation `guestbook_flood_sec`, `guestbook_per_page` ab 1 & `guestbook_max_len` bis 10.000)*
- `upload_files/app/Controllers/CommunityController.php` *(Gästebuch-Kommentare über `mnc_comments` `scope='guestbook'`, Minuten-Spamschutz pro IP & Übergabe aller Render-Flags)*
- `upload_files/themes/default/views/community/guestbook.php` *(`Bbcode::toHtml()`-Flags, Kommentaranzeige + Antwortformular unter jedem Eintrag & dynamische `maxlength`/BBCode-Leiste)*
- `tests/run_tests.php` *(erweitert auf 119 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **119/119 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 590,5 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 697,6 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`GB105=200:OK`, `GBFRONT105=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_gaestebuch_einstellung.html` entfernt.



---

## Schritt 106 – 25.12.2026: 1:1 Konfiguration → Inhalt Einstellung (Kategorie-Übersicht-Modi, bereinigtes Konfig-Menü & echte Frontend-Verdrahtung)

### Ziel
Feinschliff von **Konfiguration → Inhalt Einstellung** (`route=config-section&s=content`) laut Nutzer-Screenshots (`16-17-17` & `16-17-44`) und abgenommener Vorschau (`vorschau_inhalt_einstellung.html`), Bereinigung der 3 doppelten Legacy-Menüeinträge (*News & Artikel*, *Downloads*, *Dateiservice & Uploads*) sowie vollständige Live-Verdrahtung aller Archivtitel, Vorschau-Kürzungen und Einsenden-Mindestrollen im Frontend.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/AdminApp.php` *(3 doppelte Menüpunkte entfernt, „Defekte Inhalte“ 1:1 benannt)*
- `upload_files/app/Admin/ConfigController.php` *(`allOverview()` bereinigt, Speicherung von `content_archive_cards_mode` mit Abwärtskompatibilität zu `content_archive_cards`)*
- `upload_files/app/Admin/views/config/section.php` *(4-stufiges Dropdown für Kategorie-Übersicht direkt unter Downloadeinstellungen, bereinigte Defaults & kompakter Abschlussblock)*
- `upload_files/app/Controllers/ContentController.php` *(Live-Auswertung von Archiv-/Übersichtstiteln, typspezifischen Vorschau-Kürzungen, `content_ratings_enabled` & `content_print_enabled`)*
- `upload_files/app/Controllers/PortalContentController.php` *(Live-Auswertung von `content_archive_title_links`, `content_links_per_page`, `content_links_teaser_len`, `content_submissions_enabled` & typspezifischen `content_submit_role_*` inkl. `none`)*
- `tests/run_tests.php` *(erweitert auf 120 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **120/120 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 591,1 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 698,2 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`CONTENT106=200:OK`, `ALL106=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_inhalt_einstellung.html` entfernt.



---

## Schritt 107 – 25.12.2026: 1:1 Konfiguration → Defekte Inhalte (Brokenlink Einstellungen inkl. Mindeststatus, Word-Captcha & gezielte PN-Empfänger)

### Ziel
Umstellung von **Konfiguration → Defekte Inhalte** (`route=config-section&s=links`) auf das exakte 1:1-Layout laut Nutzer-Screenshot (`16-25-25`) und abgenommener Vorschau (`vorschau_defekte_inhalte.html`) inkl. Live-Verdrahtung im Frontend und Bonus-Fix in `config/all.php` für die Weitergabe von `$roles`, `$helpdeskCandidates` & `$activeAddonModules`.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Admin/views/config/all.php` *(Durchreichen von `$roles`, `$helpdeskCandidates` & `$activeAddonModules` in die eingebetteten Sektionen)*
- `upload_files/app/Admin/views/config/section.php` *(1:1 Brokenlink Einstellungen: Mindeststatus, Captchamethode, Eigenes Word Captcha mit dynamischer Statusanzeige & Mehrfach-Empfängerliste)*
- `upload_files/app/Admin/ConfigController.php` *(Speicherung von `brokenlink_min_role`, `brokenlink_captcha_mode`, `brokenlink_word_captcha`, `brokenlink_notify_users` mit Abwärtskompatibilität)*
- `upload_files/app/Controllers/PortalContentController.php` *(serverseitige Durchsetzung von Mindeststatus, Standard-/Word-Captcha & gezielten Empfänger-PNs in `reportBroken()`)*
- `upload_files/app/Controllers/ContentController.php` *(Übergabe von `canReportBroken`, `brokenCaptchaMode` & `brokenCaptchaHtml` an Download-Detailseiten)*
- `upload_files/themes/default/views/content/{show,links}.php` *(Sichtbarkeit & Captcha-/Sicherheitswort-Feld direkt im Melde-Formular)*
- `tests/run_tests.php` *(erweitert auf 121 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **121/121 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 593,2 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 700,3 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 7 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`BROKEN107=200:OK`, `ALL107=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_defekte_inhalte.html` entfernt.



---

## Schritt 108 – 25.12.2026: 1:1 Konfiguration → Forum Einstellung (alle 4 Abschnitte, 31 Felder & echte Forum-Verdrahtung inkl. Papierkorb-Board)

### Ziel
Vollständige 1:1-Umsetzung von **Konfiguration → Forum Einstellung** (`route=config-section&s=forum`) laut den 3 Nutzer-Screenshots (`16-27-43`, `16-28-14`, `16-28-48`) und abgenommener Vorschau (`vorschau_forum_einstellung.html`) inklusive Live-Verdrahtung im Forum-Frontend.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/app/Admin/ConfigController.php` *(Übergabe von `$forumBoards` für Papierkorb-Dropdown in `section()` & `allOverview()`, Speicherung aller 31 1:1-Felder + 5 MyNextCMS-Felder)*
- `upload_files/app/Admin/views/config/all.php` *(Durchreichen von `$forumBoards` in die eingebetteten Sektionen)*
- `upload_files/app/Admin/views/config/section.php` *(1:1 4-Abschnitts-Formular: Allgemeines, Seitentitel, Foren-Anzeige, Benutzer-Optionen inkl. Live-Stundenrechner & Papierkorb-Board-Dropdown + kompakter Abschnitt Seitengrößen/Extras)*
- `upload_files/app/Models/Forum.php` *(`listPosts()` um `$order` `asc`/`desc` erweitert)*
- `upload_files/app/Controllers/ForumController.php` *(Live-Prüfung für `forum_enabled`, `forum_search_enabled`, `forum_index_title`, `forum_topics/posts_per_page`, `forum_post_order`, `forum_prevent_doublepost`, `forum_edit_timeout_enabled`/`min`, BBCode/Smilies/Grafiken-Flags & 1-Klick-Papierkorb-Verschiebung `mod_action=trash`)*
- `upload_files/themes/default/views/forum/topic.php` *(Auswertung der `Bbcode::toHtml()`-Flags, Poststatus-Toggle, Schnellantwort-Standardzustand `open`/`closed` & 1-Klick-Button „In Papierkorb“)*
- `tests/run_tests.php` *(erweitert auf 122 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **204/204** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **122/122 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (214 Dateien, 597,9 KB) · `MyNextCMS-1.0.0.zip` (257 Dateien, 705,0 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 6 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`FORUM108=200:OK`, `ALL108=200:OK`, `FFRONT108=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_forum_einstellung.html` entfernt.



---

## Schritt 109 – 25.12.2026: 1:1 Konfiguration → RSS Feed Einstellung (6 Core-Feeds + automatischer Video-Feed, Einzel-XML-Feeds & RSS-Auswahlseite)

### Ziel
Umstellung von **Konfiguration → RSS Feed Einstellung** (`route=config-section&s=rss`) auf das exakte 1:1-Layout laut den 3 Nutzer-Screenshots (`16-36-34`, `16-37-24`, `16-37-41`) und abgenommener Vorschau (`vorschau_rss_einstellung.html`) inkl. echter Einzel-XML-Feeds und eigener HTML-Auswahlseite.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/PluginManager.php` *(neue Helfermethode `isActive(string $slug): bool`)*
- `upload_files/app/Admin/views/config/section.php` *(1:1 RSS Feed Einstellung: Seitentitel, Seitentext, 6 Core-Feed-Blöcke + automatischer Video-Feed bei aktivem `video-library`-AddOn)*
- `upload_files/app/Admin/ConfigController.php` *(Speicherung aller Feed-Konfigurationskeys inkl. Abwärtskompatibilität für `rss_enabled`/`rss_limit`)*
- `upload_files/app/Controllers/SiteController.php` *(HTML-Auswahlseite `?route=rss&view=list` + echte Einzel-XML-Feeds `?route=rss&feed=content|article|news|links|downloads|forum|videos` + 404 bei deaktivierten Feeds)*
- `upload_files/themes/default/views/site/rss_list.php` *(neu: responsive RSS-Feed-Auswahlseite im Theme-Stil)*
- `tests/run_tests.php` *(erweitert auf 123 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **205/205** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **123/123 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (215 Dateien, 601,3 KB) · `MyNextCMS-1.0.0.zip` (258 Dateien, 708,4 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **18** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 geänderten/neuen Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`RSS109=200:OK`, `RSSLIST109=200:OK`, `RSSNEWS109=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_rss_einstellung.html` entfernt.



---

## Schritt 110 – 25.12.2026: Forum-Bedankomat als eigenständiges 19. 1-Klick-AddOn (`plugins/forum-thanks/`) ausgelagert

### Ziel
Umsetzung des Nutzer-Hinweises, dass der **Forum-Bedankomat** ein optionales AddOn (kein Grundpaket-Bestandteil) ist: Auslagerung als 19. eigenständiges 1-Klick-AddOn inkl. eigener ACP-Verwaltungs- & Top-10-Statistikseite (`route=forum-thanks`) und sauberem Ausblenden im Grundpaket.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/plugins/forum-thanks/plugin.json` *(neu)*
- `upload_files/plugins/forum-thanks/Plugin.php` *(neu: 1-Klick-Install/Uninstall, ACP-Seite mit Ein-/Ausschalter & Top-10-Danksagungs-Statistik)*
- `upload_files/app/Admin/views/config/section.php` *(Bedankomat-Checkbox in Forum Einstellung nur bei aktivem `forum-thanks`-AddOn sichtbar)*
- `upload_files/app/Admin/ConfigController.php` *(Bedankomat-Key nur bei aktivem AddOn / explizitem POST speichern)*
- `upload_files/app/Controllers/ForumController.php` *(`toggle_thanks` & `forumThanksEnabled` an aktives AddOn `forum-thanks` gekoppelt)*
- `upload_files/themes/default/views/forum/topic.php` *(Danke-Button & Bedankt-Liste nur bei aktivem AddOn anzeigen)*
- `tests/run_tests.php` *(Test 61 angepasst, Plugin-Zähler auf 19 erhöht & Test 124 ergänzt)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **206/206** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **124/124 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (215 Dateien, 601,5 KB) · `MyNextCMS-1.0.0.zip` (260 Dateien, 711,2 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **19** Addon-ZIPs (neu: `MyNextCMS-Addon-forum-thanks-1.0.0.zip`, 2,5 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Alle 6 Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`THANKS110_CFG=200:OK`, `THANKS110_PLG=200:OK`, `LIVE_HTTP=200`).



---

## Schritt 111 – 25.12.2026: 1:1 Konfiguration → Soziale Netzwerke (Handle-/Code-Normalisierung, Individuelle Linkbeschriftung & Abschluss der Gruppe „Konfiguration“)

### Ziel
Umsetzung von **Konfiguration → Soziale Netzwerke** (`route=config-section&s=social`) laut den beiden Nutzer-Screenshots (`16-43-09`, `16-43-24`) und abgenommener Vorschau (`vorschau_soziale_netzwerke.html`) inklusive sauberer Trennung von **Rechtliches (DDG / DSGVO)** – damit ist die gesamte ACP-Gruppe **Konfiguration** zu 100 % 1:1 abgeschlossen.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/app/Core/AdminApp.php` *(eigener Menüpunkt „Soziale Netzwerke“ direkt unter RSS Feed Einstellung, „Rechtliches (DDG / DSGVO)“ sauber getrennt)*
- `upload_files/app/Admin/ConfigController.php` *(`normalizeSocialUrl()` mit Handle-/Code-zu-HTTPS-Auflösung & XSS-Schutz, Speicherung von `social_links` + `social_labels` in `section('social')` & `allOverview()`, Abwärtskompatibilitäts-Guard in `legal()`)*
- `upload_files/app/Admin/views/config/all.php` *(Durchreichen von `$socialLabels` in die eingebetteten Sektionen)*
- `upload_files/app/Admin/views/config/section.php` *(1:1 Soziale Netzwerke mit Datenschutz-Hinweisbox & allen 9 Plattform-Blöcken inkl. Individueller Linkbeschriftung)*
- `upload_files/app/Admin/views/config/legal.php` *(fokussiert auf DDG/DSGVO-Rechtstexte + Direktlink zu Soziale Netzwerke)*
- `upload_files/app/Services/WidgetRenderer.php` *(`renderSocialLinks()` nutzt individuelle Linkbeschriftungen aus `social_labels`)*
- `tests/run_tests.php` *(erweitert auf 125 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **206/206** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **125/125 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (215 Dateien, 603,1 KB) · `MyNextCMS-1.0.0.zip` (260 Dateien, 712,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 6 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`SOCIAL111=200:OK`, `LEGAL111=200:OK`, `ALL111=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_soziale_netzwerke.html` entfernt.



---

## Schritt 112 – 25.12.2026: 1:1 AddOns → AddOn Manager (Listenübersicht, Sortierung, 25/50-Limit, ZIP-Tab, Admin-Notiz & Massen-Deaktivierung) – Abschluss aller 10 ACP-Bereiche!

### Ziel
Umstellung von **AddOns → AddOn Übersicht** (`route=plugins`) auf das 1:1-Tabellenlayout laut den 3 Nutzer-Screenshots (`16-51-54`, `16-52-48`, `16-53-14`) und abgenommener Vorschau (`vorschau_addon_manager.html`), kombiniert mit der echten 1-Klick-Plugin-Engine – damit ist der komplette 1:1-ACP-Durchgang über **alle 10 ACP-Bereiche** abgeschlossen!

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Core/AdminApp.php` *(Menüpunkt 1:1 in „AddOn Übersicht“ umbenannt)*
- `upload_files/app/Admin/PluginsController.php` *(Tabs `list`/`add`/`note`, Sortierung nach Name/Installiert/Art/Herausgeber/Status, `per_page` 25/50 + Pagination, Admin-Notiz + Support-/Download-URLs in `mnc_config.plugin_notes` & `bulk_deactivate`)*
- `upload_files/app/Admin/views/plugins/index.php` *(1:1 Kopfzeile „AddOn Listenübersicht | AddOn hinzufügen (ZIP-Upload)“, sortierbare Tabelle, Notiz-Formular & Fußleiste)*
- `tests/run_tests.php` *(erweitert auf 126 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **206/206** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **126/126 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (215 Dateien, 606,3 KB) · `MyNextCMS-1.0.0.zip` (260 Dateien, 716,1 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 geänderten Dateien hochgeladen und direkt gegen Live-MariaDB verifiziert (`PLG112_LIST=200:OK`, `PLG112_ADD=200:OK`, `LIVE_HTTP=200`); temporäre `vorschau_addon_manager.html` entfernt.




---

## Schritt 113 – 25.12.2026: Finish-Paket – Sprechende URLs / Pretty URLs (`mod_rewrite`) für Frontend, ACP & alle 19 AddOns

### Ziel
Umsetzung des vorgemerkten Finish-Pakets **Sprechende URLs / Pretty URLs (`mod_rewrite`)** gemäß abgenommener Vorschau (`vorschau_sprechende_urls.html`) und Abstimmung mit dem Nutzer: eingehende sprechende URLs dauerhaft fest im Core aktiv, ausgehendes Link- & Redirect-Rewriting zentral per 1-Klick-Schalter in *Konfiguration → Stammdaten* (sowie Auto-Voreinstellung bei erkanntem Apache/LiteSpeed im Web-Installer), 100 % Rückwärtskompatibilität zu `index.php?route=...` und sofortige Live-Aktivierung auf `http://mynextcms.de/`.

### Getroffene Architektur-Entscheidungen
1. **Zentrale Engine `MyNextCMS\Services\UrlRewriter`:**
   - **Eingehend (immer aktiv):** Löst Frontend-Pfade (`/`, `/forum`, `/news/12`, `/articles/5`, `/downloads/3`, `/page/regeln`, `/forum/board/2`, `/forum/topic/7`, `/forum/new-topic/2`, `/profile/1`, `/pm/9`, `/rss/news`, `/sitemap.xml` sowie alle 19 AddOn-Routen) und ACP-Pfade (`/admin/dashboard`, `/admin/plugins`, `/admin/config-section/forum`, `/admin/content-edit/5`, `/admin/user-edit/2` usw.) verlustfrei in die erwarteten Query-Parameter auf; klassische `?route=...`-Aufrufe bleiben unverändert.
   - **Ausgehend (`pretty_urls_enabled`):** Schreibt HTML-Attribute (`href`, `action`, `src`), Inline-CSS (`url(...)`) und `Location:`-Redirects zentral in `App::handleFrontend()` & `AdminApp::handle()` um, sichert relative Asset-Pfade (`assets/`, `themes/`, `uploads/`) für verschachtelte URLs root-relativ ab (inkl. Unterordner-Support via `detectBasePath()` mit Windows/Linux-Normalisierung), schützt `<textarea>`- & `<pre>`-Blöcke gegen unerwünschte Veränderungen und behält root-relative `/index.php`-Formularziele für GET-Such-/Filterformulare bei.
2. **Apache 2.4 `.htaccess` & `admin/.htaccess` + cPanel-Schutz:**
   - Root `.htaccess` leitet nicht existierende Pfade auf `index.php?mnc_path=$1 [QSA,L]`; neue `admin/.htaccess` übernimmt alle `/admin/...`-Pfade sauber für das ACP.
   - Auf dem Live-Server `mynextcms.de` wurde ausschließlich die `RewriteRule`-Zeile aktualisiert, sodass der cPanel-MultiPHP-Block (`# BEGIN cPanel-generated php ini directives`) 100 % unverändert erhalten blieb.
3. **ACP-Steuerung & Web-Installer:**
   - Neuer Abschnitt *Sprechende URLs (Pretty URLs / mod_rewrite)* in *Konfiguration → Stammdaten* mit `Aktiviert`/`Deaktiviert`-Auswahl, Live-Prüfung von `.htaccess`, `admin/.htaccess` & Webserver-Umgebung sowie direktem `/forum`-Testlink.
   - `Services\Installer::systemCheck()` ergänzt optionalen Rewrite-Check; `runDatabaseSetup()` aktiviert `pretty_urls_enabled` bei erkanntem Apache/LiteSpeed automatisch.

### Erstellte / geänderte Dateien (11 Dateien)
- `upload_files/app/Services/UrlRewriter.php` *(neu: Inbound- & Outbound-Pretty-URL-Engine, Asset-/Textarea-Schutz & Server-Check)*
- `upload_files/admin/.htaccess` *(neu: Apache-2.4-Rewrite-Regeln für `/admin/...`)*
- `upload_files/.htaccess` *(`mnc_path=$1` inkl. Punkt für `/sitemap.xml`)*
- `upload_files/app/Core/Request.php` *(`query()` & unveränderliches `withQuery()`)*
- `upload_files/app/Core/Response.php` *(unveränderliches `withBody()`)*
- `upload_files/app/Core/App.php` *(`resolveFrontendRequest()` & zentrales `rewriteResponse()`)*
- `upload_files/app/Core/AdminApp.php` *(`resolveAdminRequest()` & zentrales `rewriteResponse()`)*
- `upload_files/app/Admin/ConfigController.php` *(Speicherung von `pretty_urls_enabled` in `general()`)*
- `upload_files/app/Admin/views/config/general.php` *(Abschnitt „Sprechende URLs (Pretty URLs / mod_rewrite)“ inkl. Live-Status & Testlink)*
- `upload_files/app/Services/Installer.php` *(optionaler Systemcheck & Apache/LiteSpeed-Auto-Voreinstellung)*
- `tests/run_tests.php` *(erweitert auf 127 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **207/207** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **127/127 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (217 Dateien, 612,7 KB) · `MyNextCMS-1.0.0.zip` (262 Dateien, 722,4 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (15,7 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle Dateien hochgeladen, cPanel-`.htaccess`-Block erhalten (`CPANEL_BLOCK=PRESERVED`), `pretty_urls_enabled=true` in Live-MariaDB aktiviert und live per echtem Apache `mod_rewrite` via `curl.exe` verifiziert: `/` (200, `href="/forum"` & `/assets/css/base.css`), `/forum` (200), `/news` (200), `/sitemap.xml` (200, `<urlset`), `/rss/news` (200, `<rss`), `/index.php?route=forum` (200 Fallback), `/admin/plugins` (302 → `/login`), ACP-Checks `LIVE_ACP_CFG=200:OK` & `LIVE_ACP_SEC=200:OK`; temporäre `vorschau_sprechende_urls.html` entfernt.




---

## Schritt 114 – 25.12.2026: Frontend Block 1 – `mynextgamingV3 Hell/Dunkel` 1:1 (pixelgenau auf eigenen PSDResource-Grafiken) + Grundpaket `default` & 1-Spalten-Newsübersicht

### Ziel
Umsetzung von **Frontend Block 1 (Rahmen, Seitenboxen, Startseite & Newsübersicht)** gemäß den beiden Nutzer-Screenshots (`17-40-52` & `17-41-50`) und der abgenommenen Vorschau (`vorschau_block1_v5.html`) inkl. Nutzer-Feinschliff für die 5 farbigen Top-Login-Icons und den komplett freien Mittelbereich im Header/Topbar.

### Getroffene Architektur-Entscheidungen
1. **Separates Theme `themes/mynextgaming/` (1:1 auf eigenen PSDResource-Grafiken, 0 Zeilen Fremdcode):**
   - Die 4 nutzereigenen Grafiken (`bg2.jpg` 2000×1124, `logo.jpg` 1000×267, `top.jpg`, `menu.jpg`) liegen sauber getrennt unter `themes/mynextgaming/assets/` (im `Core.zip` bleiben 0 Clan-Grafiken!).
   - Exakte 1000px-Ausrichtung auf `bg2.jpg`: `37px` Topbar (links 5 farbige Clean-Room-Duotone-SVG-Icons: Abmelden, Mitglieder, Profil/Persönlicher Bereich, PN + Badge, ACP; Mitte komplett frei; rechts runde User-Pill `(X) Willkommen, [Name]`), `273px` komplett freies Banner-Fenster (klickbar zur Startseite), `35px` Navigationsleiste mit schwebender dunkelgrüner 3-Ebenen-Dropdown-Menü-Pille + Datum rechts & `5px` Abschlusskante.
   - 3-Spalten-Portal (`170px | 646px | 170px`): abgerundete Boxen (`5px`) mit grüner `2px`-Unterlinie unter dem Titel (Hell `#eef3ef`/`#ffffff`, Dunkel Schiefer-Smaragd `#1a211e`/`#232c28`/`#252f2a`), abgerundete dunkle Ticker-Röhre mit `4px` grünem Balken links oben in der Mittelspalte, kompakter Footer (`#39453f → #323d38` Hell, `#1b2320 → #171e1b` mit grünem Rand Dunkel) & voller Mobil-Fallback (`<=1000px`) über `top.jpg`, `logo.jpg` und `menu.jpg`.
2. **Vollbreite 1-Spalten-Newsübersicht in beiden Themes (`mynextgaming` & `default`):**
   - Dunkelgrüner bzw. farbvariabler *Newsübersicht*-Hero-Header (`Community · Aktuelle Meldungen`, Pill-Buttons `X News`, `News-Archiv`, `+ News einsenden`) und vollbreite News-Karten (Kopfzeile `News » Titel` + Aufrufe + Druck-Icon, Autor in Statusfarbe, Kategorie-Icon, `NEWS`-Badge, formatierter BBCode-Inhalt, Aktions-Fußleiste `Druckbare Version · News empfehlen · X Kommentare · Seitenanfang ▲`).

### Erstellte / geänderte Dateien (12 Dateien)
- `upload_files/themes/mynextgaming/assets/{bg2.jpg,logo.jpg,top.jpg,menu.jpg}` *(4 eigene PSDResource-Grafiken des Nutzers im separaten Theme-Paket)*
- `upload_files/themes/mynextgaming/views/layout.php` *(1:1 1000px-Layout, 5 farbige Top-Login-Icons, freie Mitte, transparente Banner-Bühne, Menü-Pille & Footer)*
- `upload_files/themes/mynextgaming/views/home.php` *(1:1 Newsübersicht-Hero & 1-Spalten-News-Karten)*
- `upload_files/themes/mynextgaming/theme.css` *(pixelgenaues Responsive-CSS für Hell & Dunkel)*
- `upload_files/app/Controllers/SiteController.php` *(`totalNews`, `body_html` & `has_more` für Startseiten-News)*
- `upload_files/themes/default/theme.css`, `views/home.php`, `views/content/list.php` *(moderne 1-Spalten-Newsübersicht für alle 11 Grundpaket-Farbdesigns)*
- `tests/run_tests.php` *(erweitert auf 128 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **207/207** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **128/128 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (217 Dateien, 614,9 KB – 100 % neutral) · `MyNextCMS-1.0.0.zip` (266 Dateien, 1.919,2 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle Dateien & Grafiken hochgeladen und live per HTTP verifiziert (`HOME=200`, `BG2=200`, `CSS=200`, `NEWS=200`, `HAS_STAGE=True`, `HAS_HERO=True`, `HAS_PILL=True`); temporäre `vorschau_block1_v5.html` entfernt.




---

## Schritt 115 – 25.12.2026: Systemweite Umstellung auf 41 vollfarbige, plastische 3D-Glanz-SVGs (`Services\Icons`)

### Ziel
Umstellung der gesamten zentralen Icon-Bibliothek auf den vom Nutzer bevorzugten satt-farbigen, plastischen 3D-Glanz-Stil (100 % eigenständige Clean-Room-SVGs mit kräftigen Vollfarben, dunklen Konturen, Glanzlichtern & dezenter Schattenwirkung – 0 Fremdgrafiken) gemäß abgenommener Browser-Vorschau (`vorschau_icons_3d.html`).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/app/Services/Icons.php` *(alle 41 Icons inkl. `printer`, `link`, `award` im neuen vollfarbigen 3D-Glanz-Stil)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **207/207** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **128/128 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (217 Dateien, 615,3 KB) · `MyNextCMS-1.0.0.zip` (266 Dateien, 1.919,6 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** `Icons.php` hochgeladen und live verifiziert (`LIVE_3D_ICONS=True`); temporäre `vorschau_icons_3d.html` entfernt.




---

## Schritt 116 – 25.12.2026: Frontend Block 2 – Inhalte & Portalseiten im Smaragd-E-Sport-Stil + 10 eigene Kategorie-SVGs

### Ziel
Umsetzung von **Frontend Block 2 (Inhalte & Portalseiten)** gemäß abgenommener Browser-Vorschau (`vorschau_frontend_block2.html`) im style-adaptiven Smaragd-E-Sport-Look für alle Themes (`mynextgamingV3 Hell/Dunkel` & alle 11 `default`-Farbdesigns) inkl. 10 eigener Clean-Room-Kategorie-SVGs.

### Erstellte / geänderte Dateien (18 Dateien)
- `upload_files/app/Controllers/ContentController.php` *(Übergabe von `totalItems`, `showCategoryCards` gemäß `content_archive_cards_mode` & `categoryCounts`)*
- `upload_files/assets/css/base.css` *(`.mnc-p2-*`-Klassen: Hero, Bereichs-Pills, 2-Spalten-Kategoriekarten, Download-KPI-Box, Bewertungsleiste & 54px/44px-Kommentar-Karten)*
- `upload_files/themes/default/views/content/{show,list,links,page,submit}.php` *(einheitlicher Smaragd-Hero mit Bereichs-Quick-Tabs, Detail- & Übersichtskarten, abgerundete Avatar-Kommentarkarten & Download-KPI-Box)*
- `upload_files/uploads/catimages/cat-{news,gaming,download,guide,info,hot,link,folder,community,award}.svg` *(10 eigene Clean-Room 3D-Glanz-Kategorie-SVGs)*
- `tests/run_tests.php` *(erweitert auf 129 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **207/207** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **129/129 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (227 Dateien, 622,5 KB) · `MyNextCMS-1.0.0.zip` (276 Dateien, 1.926,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle Dateien & 10 Kategorie-SVGs hochgeladen und live verifiziert (`NEWS1=200`, `DL=200`, `LINKS=200`, `CATSVG=200`, `HAS_P2HERO=True`); temporäre `vorschau_frontend_block2.html` entfernt.




---

## Schritt 117 – 25.12.2026: Theme-Feinschliff – Präsentere Standard-Kopfzeile (`default`) & grüne Navbox-Trennlinie (`mynextgamingV3 Hell/Dunkel`)

### Ziel
Direkte Behebung der beiden vom Nutzer gemeldeten Optik-Punkte aus dem Live-Test auf `http://mynextcms.de/`:
1. **Standarddesign (`themes/default/`):** Der bisher sehr flache Header (`.mnc-classic-header`) wirkte zu schmal in der Höhe.
2. **`mynextgamingV3 Hell` (`themes/mynextgaming/`):** Die `2px`-grüne Linie unter dem Titel der Seiten-/Navboxen fehlte, weil `.mnc-widget-box h3` aus `base.css` (Spezifität `0,1,1`) `.mnc-mng-box-head` (`0,1,0`) überschrieb.

### Getroffene Architektur-Entscheidungen
1. **Standarddesign-Header (`themes/default/theme.css`, `themes/default/views/layout.php`):**
   - `.mnc-classic-header` auf `min-height: 128px`, großzügiges Padding (`1.15rem 1.55rem 1rem`), größeren Titel (`2rem`, dezenter Textschatten), größeres Logo-Limit (`68px`) sowie vertikale Spalten-Aufteilung rechts (Benutzer-/Login-Links oben, deutsches Datum unten) erweitert; mobil (`<= 720px`) weiterhin kompakt.
2. **Navbox-Spezifität & Footer-Ausrichtung (`themes/mynextgaming/theme.css`):**
   - Selektor auf `.mnc-widget-box.mnc-mng-box > h3.mnc-mng-box-head` (Spezifität `0,3,1`) angehoben – dadurch greifen `border-bottom: 2px solid var(--mnc-box-head-accent)` (`#249e46`), `margin: 0`, `padding: 5px 8px` und `11.5px` Schriftgröße in **Hell & Dunkel** zuverlässig ohne Überschreibung durch `base.css`.
   - Zusätzlich `.mnc-footer.mnc-mng-footer` explizit auf `display: block; max-width: none;` gesetzt, damit der zentrierte Footer nicht von `base.css` `.mnc-footer` (`display: flex`) gestreckt wird.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/themes/default/theme.css`
- `upload_files/themes/default/views/layout.php`
- `upload_files/themes/mynextgaming/theme.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **207/207** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **129/129 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (227 Dateien, 622,6 KB) · `MyNextCMS-1.0.0.zip` (276 Dateien, 1.927,1 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,3 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`LIVE_HOME=200`, `DEF_HEADER_128=True`, `MNG_GREEN_LINE=True`, `MNG_FOOTER_BLOCK=True`).
- **Nachtrag Portalbreiten (25.12.2026):** `mynextgamingV3 Hell/Dunkel` auf exakte **`1280px`** (`180px | 906px | 180px`, `top.jpg` & `menu.jpg` `1280px`, `logo.jpg` `1000px` mittig über `bg2.jpg`) und Standarddesign `default` auf **`1000px`** (`182px | 630px | 188px`) angeglichen, Release-ZIPs neu gebaut & live verifiziert (`LIVE_MNG_1280=True`, `LIVE_DEF_1000=True`).




---

## Schritt 118 – 25.12.2026: Frontend Block 3 – Forum 1:1 im Smaragd-E-Sport-Stil + 10 neue 3D-Glanz-Foren-SVGs

### Ziel
Vollständige, 100 % Clean-Room-Umsetzung von **Frontend Block 3 (Forum)** gemäß dem Nutzer-Screenshot der Forenübersicht und der freigegebenen Browser-Vorschau (`vorschau_frontend_block3.html`) – voll adaptiv für `mynextgamingV3 Hell/Dunkel` (`1280px`) und alle 11 `default`-Farbdesigns (`1000px`).

### Getroffene Architektur-Entscheidungen
1. **10 neue vollfarbige 3D-Glanz-SVGs (`Services\Icons`, gesamt 51 Icons):**
   - `info`, `forum-folder-read`, `forum-folder-unread`, `forum-folder-locked`, `forum-topic-pin`, `forum-topic-unread`, `forum-topic-read`, `forum-topic-solved`, `forum-topic-locked`, `forum-topic-poll`.
2. **Erweiterte Forum-Controller-Daten ohne N+1-Queries (`Controllers\ForumController`):**
   - Bulk-Auflösung aller Board-Moderatoren (inkl. ACP-Statusfarben) & Board-Ungelesen-Status in je 1 Query, Kategorie-Summen (`topics_sum`, `posts_sum`), Live-Online-Zähler (Benutzer + Gäste via `sessions.updated_at`), heutige Geburtstage, dynamische Rollen-Legende aus `mnc_roles` sowie neuer `mode=latest`/`mode=24h`-Modus unter `forum-search` für *Neueste Themen* & *Aktive Themen (24 Std.)*.
3. **Alle 7 Forum-Views & adaptives `.mnc-f3-*`-CSS (`assets/css/base.css`, `themes/default/views/forum/*.php`):**
   - `index.php`: Smaragd-Hero, Quick-Nav-Pill-Leiste, Status-/Meta-Zeile, Breadcrumb, Regeln-/Hinweise-Box, klappbare Kategorien (`−`/`+` mit `localStorage`), 3-Spalten-Forenliste, `Gehe zu:`-Dropdown, Online-/Geburtstags-/Rollen-Legende & Ordner-Legende.
   - `board.php`, `topic.php`, `new_topic.php`, `search.php`, `favorites.php`, `top_users.php`: einheitliche Smaragd-Heros, Breadcrumbs, Status-Icons, moderne `.mnc-f3-post`-Beitragskarten, Mod-Leiste, Umfrage-Karten & Schnellantwort.

### Erstellte / geänderte Dateien (11 Dateien)
- `upload_files/app/Services/Icons.php` *(+10 3D-Glanz-SVGs → 51 Icons)*
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/assets/css/base.css` *(`.mnc-f3-*`-Klassen)*
- `upload_files/themes/default/views/forum/{index,board,topic,new_topic,search,favorites,top_users}.php`
- `tests/run_tests.php` *(erweitert auf 130 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **207/207** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (227 Dateien, 630,6 KB) · `MyNextCMS-1.0.0.zip` (276 Dateien, 1.935,1 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,3 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 10 Dateien hochgeladen und live verifiziert (`FORUM=200`, `LATEST=200`, `TOP=200`, `HAS_F3HERO=True`, `HAS_JUMP=True`, `HAS_LEGEND=True`); temporäre `vorschau_frontend_block3.html` entfernt.




---

## Schritt 119 – 25.12.2026: Forum-Board / Themenliste 1:1 nach Screenshot (`AW / AR`, Umfrage-/Anhang-Chips, Inline-Seiten & 6-Icon-Legende)

### Ziel
1:1-Feinschliff der Foren-Themenliste (`forum/board.php`) exakt nach dem Nutzer-Screenshot (`Admins`-Board) inkl. einheitlichem Forum-Kopf & -Fuß via geteilter Partials (`_header.php`, `_footer_stats.php`).

### Getroffene Architektur-Entscheidungen
1. **Gemeinsame Partials & 0-N+1-Bulk-Abfragen (`ForumController::forumSharedMeta()`, `board()`, `_header.php`, `_footer_stats.php`):**
   - Forum-Hero, Quick-Nav-Pills, Statuszeile sowie Online-/Geburtstags-/Rollen-Legenden-Block jetzt zentral wiederverwendet auf Übersicht & Board.
   - Bulk-Ermittlung von Umfragen (`forum_polls.ends_at` → aktiv vs. geschlossen) und Anhangszählern (`attachments` auf `forum_post`) pro Thema in 2 Queries.
2. **Board-Themenliste 1:1 (`themes/default/views/forum/board.php`, `Services\Icons` +3 SVGs → 54 Icons, `assets/css/base.css`):**
   - Spalten `Thema | AW / AR | Letzter Beitrag`, farbige Präfixe, Anhang-Chips (`📎 N`), Umfrage-Chips (`Umfrage` grün / `Umfrage (zu)` rot), Inline-Seitenlinks (`Seiten (X): (1) 2 3 »`), Hot-Topic-Icons (`forum-topic-hot-read`, `forum-topic-hot-unread`), untere Aktionsleiste (`+ Neues Thema` links, `Gehe zu:` rechts) & 6-Icon-Themen-Legende.

### Erstellte / geänderte Dateien (8 Dateien, 2 neu)
- `upload_files/app/Services/Icons.php` *(+3 SVGs: `forum-topic-hot-read`, `forum-topic-hot-unread`, `paperclip` → 54 Icons)*
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/views/forum/_header.php` *(neu)*, `_footer_stats.php` *(neu)*, `index.php`, `board.php`
- `tests/run_tests.php` *(Test 130 um Board-1:1-Assertions erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 634,1 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.938,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,3 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 7 Dateien hochgeladen und live verifiziert (`FORUM=200`, `BOARD2=200`, `HAS_AWAR=True`, `HAS_BAR=True`, `HAS_6LEGEND=True`).
- **Quick-Fix `mynextgamingV3 Hell/Dunkel` Footer-Boxen (25.12.2026):** In `themes/mynextgaming/views/layout.php` werden `nav_link`-Einträge aus der Zone „Unten“ (`RSS`, `Impressum`, `Datenschutz`, `Regeln`, `Sitemap`, `Suche`) jetzt direkt als kompakte Inline-Links innerhalb von `.mnc-mng-footer-links` gerendert statt als 6 große Boxen über dem Footer (`GB_NO_BOTTOM_BOXES=True`, `HAS_FOOTER_LINKS=True`).




---

## Schritt 120 – 25.12.2026: Forum-Themen-/Beitragsansicht 1:1 nach Screenshot (`vorheriges/nächstes Thema`, `Autor | Beitrag`, `Post Nr.:`, `Aktive Benutzer` & `Ähnliche Themen`)

### Ziel
Vollständige 1:1-Angleichung von `forum/topic.php` an den Nutzer-Screenshot (`Spiele Test`), damit alle 3 zentralen Forum-Ansichten (Übersicht, Board, Thema) aus einem Guss sind.

### Getroffene Architektur-Entscheidungen
1. **Erweiterte Datenabfrage (`Models\Forum::listPosts()`, `Controllers\ForumController::topic()`):**
   - `listPosts()` liefert zusätzlich `country_code`, `region`, `homepage`, `sig_image_path`, `last_activity_at` & `is_ghost` ohne zusätzliche Queries.
   - `topic()` ermittelt `prevTopic`, `nextTopic`, bis zu 5 `similarTopics` aus demselben Board, `parentCategoryTitle`, `jumpTree`, `totalPosts` & `pageOffset` (für exakte `Post Nr.: N` über alle Seiten).
2. **1:1 Themenansicht (`themes/default/views/forum/topic.php`, `assets/css/base.css`):**
   - Gemeinsamer Forum-Kopf (`_header.php`) & -Fuß (`_footer_stats.php`), Breadcrumb mit `+ Neues Thema` & `↩ Antworten`, `vorheriges / nächstes Thema`-Balken, Beitragszähler (`offen`/`geschlossen`), `Autor | Beitrag`-Rahmen mit Online-Indikator, Herkunft, Signatur-Bild, Beitrags-Fußzeile (`Verfasst am …`, `Info`, `PN`, `Web`, `Melden`, `▲`), klappbare `Schnellantwort auf-/zuklappen`, `Signaturen verstecken`-Toggle, Mod-Leiste, `Aktive Benutzer in diesem Thema` & `Ähnliche Themen`.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/views/forum/topic.php`
- `tests/run_tests.php` *(Test 130 um Themenansicht-1:1-Assertions erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 637,1 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.941,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`TOPIC_1=200`, `HAS_PREVNEXT=True`, `HAS_POSTNR=True`, `HAS_ACTIVE=True`).




---

## Schritt 121 – 25.12.2026: Newsarchiv / Inhalts-Archiv 1:1 nach Screenshot (A–Z, Sortierung, Suche, 2-Spalten-Kategoriekarten & 2-Spalten-Übersicht)

### Ziel
Vollständige 1:1-Umsetzung der Archiv-Ansicht (`site/archive.php` & `SiteController::archive()`) gemäß Nutzer-Screenshot (`Newsarchiv`), adaptiv für News, Artikel, Downloads & Gesamt-Archiv.

### Getroffene Architektur-Entscheidungen
1. **Erweiterter Archiv-Controller (`Controllers\SiteController::archive()`):**
   - Unterstützt Typ-Filter (`news`, `article`, `download`, `all`), **A–Z / 0–9 Titelauswahl** (`&letter=`), **Sortierung** (`title_asc`, `title_desc`, `date_desc`, `date_asc`), **Volltext-Suche** (`&q=`), **Kategorie-Filter** (`&cat=`), **Jahr-/Monatsfilter** (`&year=&month=`) & Pagination (`10` Einträge/Seite).
   - Aggregiert alle sichtbaren Kategorien inkl. Zähler, Kategorie-Bild und jeweils neuestem Eintrag für die 2-Spalten-Kategoriekarten.
2. **1:1 Archiv-Layout (`themes/default/views/site/archive.php`, `assets/css/base.css`):**
   - Smaragd-Hero (`.mnc-p2-hero`), Filterbox (`.mnc-arch-filter`), 2-Spalten-Kategoriekarten (`.mnc-arch-cat-grid`), Sammel-Balken (`.mnc-arch-summary`) & 2-Spalten-Übersichts-Grid (`.mnc-arch-list-grid`) mit Thumbnail, Textauszug, Lesezähler & `Lesen Sie mehr…`.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/views/site/archive.php`
- `tests/run_tests.php` *(Test 130 um 1:1-Newsarchiv-Assertions erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 640,8 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.945,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`ARCHIVE=200`, `HAS_FILTER=True`, `HAS_CATGRID=True`, `HAS_LISTGRID=True`, `HAS_TITLE=True`).




---

## Schritt 122 – 25.12.2026: Forum „Antwort erstellen (Erweitert)“ & „Neues Thema“ 1:1 nach Screenshot (`Speichern | Vorschau`, *Bisherige Beiträge* & einheitlicher Forum-Kopf/-Fuß)

### Ziel
1:1-Umsetzung der Beitrags- & Antwort-Verfassen-Ansichten (`forum/new_topic.php` & `forum/topic.php?reply_mode=full`) sowie Verdrahtung direkter `Vorschau`-Buttons im BBCode-Editor (`assets/js/editor.js`) gemäß Nutzer-Screenshot (`Antwort erstellen in Spiele Test`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Controllers/ForumController.php` *(shared Meta für `newTopic()`, `replyModeFull`-Flag für `topic()`)*
- `upload_files/themes/default/views/forum/new_topic.php` *(einheitlicher `_header.php`/`_footer_stats.php`, `Benutzer`/`Titel`-Tabelle, `Speichern | Vorschau | Abbrechen` & `Gehe zu:`)*
- `upload_files/themes/default/views/forum/topic.php` *(`Vorschau` & `Erweitert`-Button in Schnellantwort + dedizierte 1:1 „Antwort erstellen“-Ansicht inkl. *Bisherige Beiträge in diesem Thema*)*
- `upload_files/assets/js/editor.js` *(`data-mnc-preview-for` Live-Vorschau-Verdrahtung)*
- `tests/run_tests.php` *(Test 130 um `new_topic`-Vorschau & `reply_mode=full`-Assertions erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 642,4 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.947,1 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`TOPIC=200`, `HAS_PREVIEW_WIRE=True`).




---

## Schritt 123 – 25.12.2026: Forum-Editor-Tabs (`Smilies | Optionen | Dateianhang`), Beitrags-Icon-Auswahl, Button-Kontrast & Rollen-Legenden-Reihenfolge

### Ziel
Direkter Abgleich der Live-Themenansicht (`19-29-31`) gegen die Referenz (`19-22-43`) und Schließen aller 5 gefundenen Optik-/Funktionsdetails.

### Durchgeführte Maßnahmen
1. **Button-Kontrast-Fix (`assets/css/base.css`):** `a.mnc-btn-primary` / `a.mnc-btn-danger` (inkl. `body.mnc-mng-body` & `.mnc-f3-crumb`) erzwingen `color: #ffffff !important`, sodass `+ Neues Thema`, `↩ Antworten` und `Erweitert` wieder glasklar weiß auf grün lesbar sind.
2. **2-zeilige Editor-Toolbar ohne Umbruch (`assets/css/base.css`):** `.mnc-ed-select` auf `width: auto !important; flex: 0 0 auto;` fixiert.
3. **3-Tab-Editor-Panel (`assets/js/editor.js`, `forum/topic.php`, `forum/new_topic.php`):** Direkt unter der Textarea umschaltbare Tabs **`Smilies` | `Optionen` | `Dateianhang`** (`data-mnc-ed-tab-for`), inkl. Abo-Checkbox (`subscribe_topic`) in `ForumController`.
4. **Beitrags-Icon-Auswahl & Rollen-Legende:** Kompakte Radio-Icon-Zeile (`kein` + 10 3D-Glanz-Icons) in Schnellantwort, Erweitert & Neuem Thema; Rollen-Legende absteigend nach `hierarchy` sortiert (*Hauptadministrator → Benutzer*, ohne `banned`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/assets/css/base.css`
- `upload_files/assets/js/editor.js`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/themes/default/views/forum/new_topic.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 643,8 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.948,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 Dateien hochgeladen und live verifiziert (`TOPIC=200`, `BTN_WHITE=True`, `ED_TABS=True`).




---

## Schritt 124 – 25.12.2026: Linkarchiv / Verweise & Weblinks 1:1 nach Screenshot (Filterbox, Kategoriekarten & Link-Karten mit rechter `Link-Infos`-Sidebar)

### Ziel
Vollständige 1:1-Umsetzung des Linkarchivs (`content/links.php` & `PortalContentController::links()`) gemäß Nutzer-Screenshot (`Linkarchiv`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/PortalContentController.php` *(A–Z-Filter, Sortierung, Suche, Kategorie-Karten-Aggregation, Autor-Statusfarbe & Pagination)*
- `upload_files/assets/css/base.css` *(`.mnc-lnk-*`-Klassen für 2-Spalten-Linkkarten mit rechter `172px` `Link-Infos`-Sidebar)*
- `upload_files/themes/default/views/content/links.php` *(Smaragd-Hero, `.mnc-arch-filter`, `.mnc-arch-cat-grid`, `.mnc-arch-summary` & `.mnc-lnk-card` inkl. Bewerten-Dropdown + `Go` & inline Defekt-Melden)*
- `tests/run_tests.php` *(Test 129 um Linkarchiv-Filter-Assertion erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 646,8 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.951,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`LINKS=200`, `HAS_FILTER=True`, `HAS_SUMMARY=True`, `HAS_TITLE=True`).




---

## Schritt 125 – 25.12.2026: 1:1 Foren-Beitragsfußzeile mit vollständiger Kontakt-, Profil- & Messenger-Iconleiste (+7 3D-Glanz-SVGs)

### Ziel
Umsetzung der vollständigen bunten Icon-Leiste in der Beitragsfußzeile (`forum/topic.php`) exakt nach Detail-Screenshot (`19-36-09`) inkl. 7 neuer Clean-Room 3D-Glanz-SVGs.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Services/Icons.php` *(+7 3D-Glanz-SVGs: `ip-info`, `user-card`, `mail-gold`, `user-plus`, `discord`, `messenger`, `whatsapp` → **61 Icons**)*
- `upload_files/app/Models/Forum.php` *(`listPosts()` liefert `user_discord`, `user_messenger`, `user_whatsapp`, `user_email_visible`, `user_pgb_enabled` ohne Zusatz-Queries)*
- `upload_files/themes/default/views/forum/topic.php` *(1:1 Beitrags-Fußzeile mit Mod-IP, `ⓘ Info`-Pill, Beiträge suchen, Profil-Karte, E-Mail, goldener PN, + Freund, Profil-GB, Homepage, Discord, Messenger, WhatsApp, Melden & Seitenanfang)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 648,0 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.952,7 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`TOPIC_FOOT_PILL=True`, `HAS_POSTS_ICO=True`).




---

## Schritt 126 – 25.12.2026: News-/Inhalts-Detailansicht (`content/show.php`) 1:1 nach Screenshot

### Ziel
Angleichung der Einzelansicht für News, Artikel & Downloads (`themes/default/views/content/show.php`) an den Nutzer-Screenshot (`Modern Warfare 4 – Saison 1 Reloaded`).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/themes/default/views/content/show.php` *(einzeiliger Smaragd-Hero mit `Aufrufe | ← Alle News | Newsarchiv`, `(X mal gelesen)` + ACP-Edit-Icon, Typ-Badge `NEWS`/`ARTIKEL`/`DOWNLOAD`, 4-Punkte-Fußzeile `Druckbare Version · Empfehlen · Kommentare · Seitenanfang ▲` & `Newsarchiv`-Link)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 648,1 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.952,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** `content/show.php` hochgeladen und live verifiziert (`NEWS1=200`, `HAS_BADGE=True`, `HAS_PRINT=True`, `HAS_ARCH=True`).




---

## Schritt 127 – 25.12.2026: Download-Detailansicht (`content/show.php`) 1:1 nach Screenshot

### Ziel
Umsetzung der 1:1 Download-Detailansicht (`themes/default/views/content/show.php`) exakt nach Nutzer-Screenshot (`Call Of Duty v.1.5 Patch`).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/themes/default/views/content/show.php` *(Download-Hero `X Downloads | X,X MB | ← Alle Downloads`, 2-Spalten-`.mnc-lnk-card` mit rechter `Download-Infos`-Sidebar: Download-Badge, Größe, Download-Zähler, ACP-Edit, Empfehlen, Einsenden, inline Defekt-Melden inkl. Captcha, Kommentare, 1–5★-Bewertung + `Go`, `Downloadserver`-Host-Box, `Bilder zu diesem Download` mit Lightbox, Kartenfuß `Druckbare Version` / `Seitenanfang ▲` & `Hinweis (Downloadbedingungen):`-Box)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 649,2 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.953,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** `content/show.php` hochgeladen und live verifiziert (`NEWS1=200`, `DL_LIST=200`, `DL_DETAIL=200` auf `http://mynextcms.de/downloads/4`, `HAS_INFO=True`, `HAS_SRV=True`, `HAS_TERMS=True`).




---

## Schritt 128 – 25.12.2026: News-/Inhalts-Detail 1:1-Feinschliff (Hero-Ausrichtung, PDF/DOC-Export, Admin-Lösch-Icon & klappbare Kommentare)

### Ziel
Vollständige 1:1-Angleichung der News-/Inhalts-Detailansicht (`content/show.php`) an den Vergleichs-Screenshot (`19-40-07` vs. `19-49-58`) inkl. auf Klick klappbarem Kommentarbereich.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Services/Icons.php` *(+4 3D-Glanz-SVGs: `file-pdf`, `file-doc`, `delete-circle`, `external-link` → **65 Icons**)*
- `upload_files/app/Controllers/ContentController.php` *(echter UTF-8 Word-`.doc`-Export via `&export=doc` & Auto-Print-PDF-Flag `&print=1&pdf=1`)*
- `upload_files/themes/default/views/content/print.php` *(`$isDocExport` blendet Druckleiste im `.doc`-Export aus; `$autoPrint` löst `window.print()` für PDF-Export aus)*
- `upload_files/themes/default/views/content/show.php` *(linksbündiger einzeiliger Hero via `.mnc-p2-hero-top`, 2 Admin-Icons rechts im Kartenkopf [Bearbeiten + Löschen], 3 Export-/Druck-Icons `[PDF] [DOC] [Drucker] Druckbare Version`, kompakte Inline-Quellenangabe mit `external-link`-Icon & standardmäßig eingeklappter Kommentarbereich `id="comments" hidden` mit Toggle-Klick auf den Kommentar-Link + `#comments`-Auto-Open)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 650,3 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.955,0 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`NEWS1=200`, `HERO_TOP=True`, `PDF=True`, `DOC_LNK=True`, `CMT_HIDDEN=True`, `DOC_EXP=200`, `DOC_CT=application/msword; charset=UTF-8`, `DL4=200`).




---

## Schritt 129 – 25.12.2026: 1:1 Weblink-/Verweis-Einzelansicht (`links&id=...`), Link-Kommentare, Druckansicht & Archiv-Hero

### Ziel
Umsetzung der 1:1 Weblink-/Verweis-Einzelansicht (`PortalContentController::links()`, `themes/default/views/content/links.php`) nach Nutzer-Screenshot (`Call of Duty: Warzone`) inkl. Vorschau-Banner, Link-Löschen, Link-Kommentaren (`scope='link'`), Druckansicht (`&print=1`) und einzeiligem Hero-Layout in `links.php` & `site/archive.php`.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/PortalContentController.php` *(Einzelansicht `links&id=<ID>` mit ungekürzter Beschreibung, Druckansicht `&print=1`, 0-N+1-Kommentarzähler-Bulk-Query & Link-Kommentardaten)*
- `upload_files/app/Controllers/ContentController.php` *(`postComment()` & `deleteComment()` um `return_route='links'` / `scope='link'` erweitert)*
- `upload_files/themes/default/views/content/links.php` *(einzeiliger linksbündiger Hero `.mnc-p2-hero-top`, `preview_image`-Banner links im Hauptbereich, komplette `Link-Infos`-Sidebar inkl. `Link bearbeiten` `&edit=<ID>`, `Link löschen` mit `delete-circle` & `X Kommentare`, `Druckbare Version` + `Seitenanfang ▲`, klappbarer Kommentarbereich `id="comments" hidden`)*
- `upload_files/themes/default/views/site/archive.php` *(einzeiliger linksbündiger Smaragd-Hero via `.mnc-p2-hero-top`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 653,0 KB) · `MyNextCMS-1.0.0.zip` (278 Dateien, 1.957,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (9 Dateien, 1.210,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`LINKS=200`, `HERO=True`, `PRINT=True`, `ARCH=200`, `ARCH_HERO=True`, `LINK1=200`, `HAS_1=True`, `CMT_HID=True`, `HAS_CMT_LNK=True`, `LINK1_PRINT=200`).




---

## Schritt 130 – 25.12.2026: Eigene Top-Login-Icons des Nutzers in `themes/mynextgaming` eingebunden

### Ziel
Einbindung der 8 eigenen 16×16-Top-Login-PNG-Icons des Nutzers (Screenshot `20-03-30`) exakt in die Top-Login-Leiste von `mynextgamingV3` / `mynextgamingV3 Hell` bei strikter Isolation im privaten Theme-Paket (`Core.zip` bleibt 100 % Clean-Room).

### Erstellte / geänderte Dateien (9 Dateien)
- `upload_files/themes/mynextgaming/assets/toplogin/{logout,member,profile,pncenter,pncenternew,admin,lostpw,register}.png` *(8 eigene Top-Login-Icons des Nutzers, nach Prüfung nicht Bestandteil von PHPKIT 1.7.0, exklusiv im separaten Theme-Paket)*
- `upload_files/themes/mynextgaming/views/layout.php` *(Einbindung der 5 Member-Icons links inkl. automatischem Wechsel auf `pncenternew.png` bei ungelesenen PNs sowie `lostpw.png` & `register.png` im Gast-Login)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 653,0 KB – unverändert Clean-Room!) · `MyNextCMS-1.0.0.zip` (286 Dateien, 1.964,4 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 8 PNGs & `layout.php` hochgeladen und live verifiziert (`HOME=200`, `HAS_TL=True`, `LOGOUT_PNG=200`, `ADMIN_PNG=200`).




---

## Schritt 131 – 25.12.2026: Frontend Block 4 – 1:1 Persönlicher Bereich Dashboard („Meine Bilder & Anhänge“ + Plugin-Hook `account.dashboard_rows`)

### Ziel
Vervollständigung der Startseite des Persönlichen Bereichs (`profile/account.php`) nach Nutzer-Screenshot (`20-04-11`) inkl. eigener Medien-/Anhangs-Zeile + Tab `uploads` sowie entkoppeltem Plugin-Hook für AddOn-Zeilen (z. B. `user-awards`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(Tab `uploads` freigeschaltet, `mnc_attachments`-Zähler & -Liste für den eigenen Benutzer geladen, entkoppelter `EventBus::filter('account.dashboard_rows', ...)`-Hook eingebunden)*
- `upload_files/themes/default/views/profile/account.php` *(neue Dashboard-Zeile `Meine Bilder & Anhänge` mit Zähler, dynamische Plugin-Hook-Zeilen, neuer Tab `uploads` mit Thumbnails/Lightbox/kopierbarem BBCode & Direktlink, 3D-Glanz-Icons `user-card` & `mail-gold`)*
- `upload_files/plugins/user-awards/Plugin.php` *(registriert über `$manager->events()->listen('account.dashboard_rows', ...)` die Award-Dashboard-Zeile ohne Core-Patch)*
- `upload_files/assets/css/base.css` *(`a.mnc-prof-hero-btn` weißer Kontrast-Schutz in `mynextgamingV3 Hell/Dunkel`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 654,2 KB) · `MyNextCMS-1.0.0.zip` (286 Dateien, 1.965,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`CSS=200`, `HAS_HERO_BTN=True`, `PROF1=200`, `MEMBERS=200`).




---

## Schritt 132 – 25.12.2026: Frontend Block 4 – 1:1 `Profil bearbeiten` (Unter-Tab-Hero, Konto-Kopfdaten, 4 Sub-Tabs & Live-Passwortsicherheit)

### Ziel
Umsetzung der 1:1 Profil-Bearbeiten-Ansicht (`profile/account.php?tab=profile`) nach Nutzer-Screenshot (`20-11-48`) inkl. einheitlichem Smaragd-Hero über allen Unter-Tabs des Persönlichen Bereichs.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(`save_profile` unterstützt jetzt auch Region, Wohnort, einmaligen Nickname sowie optionale Passwort- & Double-Opt-In-E-Mail-Änderung direkt aus `Benutzerkontodaten`; Übergabe von `$userRoleLabel`, `$userRoleStars` & entkoppeltem Filter-Hook `account.profile_gaming_extra`)*
- `upload_files/themes/default/views/profile/account.php` *(einheitlicher Smaragd-Hero über allen Unter-Tabs `KONTO · <USER>` + `Mein Profil`/`Abmelden`, Konto-Infoblock mit Rang-Sternen & `Mitglied seit`, 4 umschaltbare Sub-Tabs `Benutzerkontodaten` [inkl. Live-Passwortstärke-Balken] / `Kontaktdaten` / `Weitere Angaben` / `Gaming & Zusatzfelder` & zentrierte Buttons `Speichern` + `Zurücksetzen`)*
- `upload_files/assets/css/base.css` *(`.mnc-prof-subtabs`, `.mnc-prof-subtab`, `.mnc-pw-meter` & `.mnc-uc-foot.is-center`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 657,3 KB) · `MyNextCMS-1.0.0.zip` (286 Dateien, 1.968,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`CSS=200`, `SUBTAB=True`, `PWMETER=True`, `PROF1=200`).




---

## Schritt 133 – 25.12.2026: Frontend Block 4 – 1:1 Sub-Tab `Kontaktdaten` in `Profil bearbeiten`

### Ziel
Exakte 1:1-Angleichung des Sub-Tabs `Kontaktdaten` (`profile/account.php?tab=profile`) an Nutzer-Screenshot (`20-20-10`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/themes/default/views/profile/account.php` *(Sub-Tab `Kontaktdaten`: `E-Mail-Adresse anzeigen` [anzeigen/verbergen], `Homepage`, `Facebook Messenger`, `WhatsApp` & `Discord` inkl. exakter Hilfetexte & Reihenfolge)*
- `upload_files/app/Controllers/ProfileController.php` *(`save_profile` speichert `email_visible` direkt mit)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 657,6 KB) · `MyNextCMS-1.0.0.zip` (286 Dateien, 1.969,2 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`DEPLOY=OK`, `PROF1=200`).




---

## Schritt 134 – 25.12.2026: Frontend Block 4 – 1:1 Registerkarten-Reiter, `Weitere Angaben` & `Gaming & Spiele`

### Ziel
Umgestaltung der 4 Profil-Tabs (`Benutzerkontodaten`, `Kontaktdaten`, `Weitere Angaben`, `Gaming & Spiele`) als echte Registerkarten-Reiter sowie 1:1-Umsetzung von `Weitere Angaben` (Screenshot `20-20-40`) und `Gaming & Spiele`.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Core/Schema.php` *(neue `users`-Spalten `postal_code` & `phone` in `CREATE TABLE` + `ensureUpToDate()`-Auto-Migration)*
- `upload_files/app/Controllers/ProfileController.php` *(`save_profile` verarbeitet `bday_day`/`bday_month`/`bday_year`, `quote`, `hobbies`, `phone`, `postal_code` & alle 5 Gaming-IDs; Hook `account.signature_extra`)*
- `upload_files/themes/default/views/profile/account.php` *(1:1 Reiter `Weitere Angaben` mit Geschlecht, 3-Dropdown-Geburtsdatum, Herkunft-Dropdown, Zitat, Hobbys, Telefonnummer, PLZ & BBCode-Signatur-Editor; Reiter `Gaming & Spiele` mit Steam/Battle.net/Xbox/PSN/EA + Custom-Fields)*
- `upload_files/assets/css/base.css` *(`.mnc-prof-subtabs` & `.mnc-prof-subtab` als echte oben abgerundete Registerkarten-Reiter auf grüner `2px`-Basislinie)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 659,0 KB) · `MyNextCMS-1.0.0.zip` (286 Dateien, 1.970,6 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen, Live-DB via `Schema::ensureUpToDate()` synchronisiert und verifiziert (`CSS=200`, `REITER=True`, `PROF1=200`).




---

## Schritt 135 – 25.12.2026: Hotfix – Echte Reiter-Umschaltung (`[hidden]` vs. `display: flex` in `base.css`)

### Ziel
Behebung des CSS-Konflikts, durch den `.mnc-uc-rows { display: flex; }` das HTML-Attribut `hidden` überschrieb und alle 4 Profil-Reiter gleichzeitig untereinander statt einzeln umschaltbar anzeigte.

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/assets/css/base.css` *(`[hidden], .mnc-uc-rows[hidden], .mnc-p2-panel[hidden] { display: none !important; }`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **209/209** PHP-Dateien lint-frei · **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `assets/css/base.css` hochgeladen, Release-ZIPs neu gebaut und live verifiziert (`CSS=200`, `HIDDEN_FIX=True`).




---

## Schritt 136 – 25.12.2026: Frontend Block 4 – 1:1 Optik-Feinschliff `Persönlicher Bereich` (hellgrüner Balken, weiße Labels / graue Eingabespalte, 1-zeilige Tabs)

### Ziel
1:1-Angleichung der Farben, Spalten-Kontraste und Tab-Leiste im Persönlichen Bereich (`account.php`, `base.css`) an Nutzer-Screenshot (`20-32-15`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/assets/css/base.css` *(`.mnc-uc-bar` im zarten Hellgrün `var(--mnc-primary-soft)`, `.mnc-uc-label` weiß / `.mnc-uc-val` hellgrau `var(--mnc-surface-alt)` mit `max-width: 100%`-Eingabefeldern, `body.mnc-mng-body .mnc-uc-tabs a.is-active { color: #ffffff !important; }`)*
- `upload_files/themes/default/views/profile/account.php` *(1-zeilige kompakte Tab-Leiste ohne Icon-Überladung, sauberer Kopf `Persönlicher Bereich » Profil editieren` & `Benutzername` ohne Klammerzusatz)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 658,9 KB) · `MyNextCMS-1.0.0.zip` (286 Dateien, 1.970,6 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`CSS=200`, `UC_BAR_SOFT=True`, `ACTIVE_TAB_WHITE=True`).




---

## Schritt 137 – 25.12.2026: Frontend Block 4 – 1:1 Bündige 9-Pill-Leiste unter dem Account-Hero

### Ziel
Nahtlose Ankopplung der weißen Kapsel-Pill-Leiste direkt an die Unterkante des grünen Account-Heros mit exakt den 9 Pills nach Nutzer-Screenshot (`20-36-59`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/assets/css/base.css` *(`.mnc-uc-welcome.has-tabs` mit `border-radius: 8px 8px 0 0; margin-bottom: 0`, `.mnc-uc-tabs.is-attached` weiß mit `border-top: 0; border-radius: 0 0 8px 8px` & luftige Kapsel-Pills)*
- `upload_files/themes/default/views/profile/account.php` *(genau die 9 Pills `Übersicht | Profil | Optionen | Signatur | Avatar | Foto | PN Center | Freunde | Bilder` direkt bündig unter dem Hero)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`CSS=200`, `ATTACHED=True`).




---

## Schritt 138 – 25.12.2026: Frontend Block 4 – 1:1 Reiter `Gaming & Spiele` (+5 Plattform-SVGs & `clan-squads`-Spiele-Checkboxen)

### Ziel
Umsetzung des 4. Profil-Reiters `Gaming & Spiele` exakt nach Nutzer-Screenshot (`20-37-47`) mit allen 5 Gaming-Plattform-Icons und entkoppelter Clan-Spiele-Auswahl über das `clan-squads`-AddOn (0 Core-Patches).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Services/Icons.php` *(+5 farbige Clean-Room Plattform-SVGs: `steam`, `battlenet`, `xbox`, `psn`, `ea` → **70 Icons**)*
- `upload_files/themes/default/views/profile/account.php` *(Sektionskopf `Gaming-IDs (optional)`, 5 Plattform-Zeilen mit Icons & Placeholdern, Plugin-Slot `profileGamingHtml` & Custom-Fields)*
- `upload_files/app/Controllers/ProfileController.php` *(Event-Dispatch `account.profile_saved` nach erfolgreichem Profil-Speichern)*
- `upload_files/plugins/clan-squads/Plugin.php` *(entkoppelte Listener auf `account.profile_gaming_extra` & `account.profile_saved` für Abschnitt `Gespielte Spiele (Memberliste)` inkl. Checkbox-Synchronisierung mit `mnc_plug_squad_members`)*
- `upload_files/assets/css/base.css` *(`.mnc-uc-subhead` im zarten Hellgrün `var(--mnc-primary-soft)`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 659,4 KB) · `MyNextCMS-1.0.0.zip` (286 Dateien, 1.971,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 Dateien hochgeladen und live verifiziert (`DEPLOY=OK`, `CSS=200`, `PROF1=200`).




---

## Schritt 139 – 25.12.2026: Frontend Block 4 – 1:1 Tab `Optionen` (`Erweiterte Einstellungen`)

### Ziel
Vollständige 1:1-Umsetzung des Tabs `Optionen` (`profile/account.php?tab=settings`) nach Nutzer-Screenshot (`20-43-26`) inkl. WebAudio-Probehören & Live-Design-Auswahl.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(`save_settings` verarbeitet `quick_remove` [Avatar/Foto], Radio-Optionen, vollständige `$designChoices`-Liste inkl. Live-Session-Wechsel & sichere Weiterleitung bei `request_delete_account`)*
- `upload_files/themes/default/views/profile/account.php` *(Hero `Einstellungen`, Balken `Persönlicher Bereich » Erweiterte Einstellungen`, alle 12 Zeilen in 1:1 Reihenfolge: Avatar, Profil Foto, Foto-Sichtbarkeit, PN Nutzung, PN-Sound + WebAudio `▶ Probehören`, PN Benachrichtigung, Mitgliederinformation, Signaturen, Persönliches Gästebuch, Geistmodus, Design & Benutzerkonto löschen + `Speichern`/`Zurücksetzen`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 661,0 KB) · `MyNextCMS-1.0.0.zip` (286 Dateien, 1.973,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`DEPLOY=OK`, `PROF1=200`).




---

## Schritt 140 – 25.12.2026: Frontend Block 4 – 1:1 Tab `Signatur bearbeiten` (Signatur-Bild-Upload, `[SIGPIC]` & DynSig-AddOn-Hooks)

### Ziel
1:1-Umsetzung des Tabs `Signatur bearbeiten` (`profile/account.php?tab=signature`) nach Nutzer-Screenshot (`20-46-10`) mit sauberer Trennung zwischen Core-Signatur/Signatur-Bild und den entkoppelten Hooks für das optionale AddOn *Dynamische Signatur*.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(neue Actions `upload_sig_image` & `delete_sig_image` mit ACP-Limit-Prüfung & GD-Re-Encoding, Filter-Hook `account.signature_insert_links`)*
- `upload_files/themes/default/views/profile/account.php` *(Hero `Signatur bearbeiten`, 3-Zeilen-Kopf `Aktuelle Signatur` / `Aktuelles Signatur-Bild` / `Neues Signatur-Bild hochladen` + `Hochladen`/`Löschen`, `[ Signatur-Bild in die Signatur einfügen ]`, Profi-BBCode-Editor mit `Vorschau` / `Speichern` / `Zurück zum Persönlichen Bereich`, Info-Tabelle `[SIGPIC]` & `Bilder`, Plugin-Slots für *Dynamische Signatur*)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (229 Dateien, 662,5 KB) · `MyNextCMS-1.0.0.zip` (286 Dateien, 1.975,0 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`DEPLOY=OK`, `PROF1=200`).




---

## Schritt 141 – 25.12.2026: Frontend Block 4 – 1:1 Layout-Feinschliff `Optionen` (50/50-Spalten, hellgrüne Fußzeile & zarte Trennlinien)

### Ziel
Exakte optische Angleichung der `Optionen`-Tabelle an Nutzer-Screenshot (`20-49-18`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/assets/css/base.css` *(`.mnc-uc-rows.is-split` mit `minmax(220px, 48%) minmax(0, 1fr)` & `justify-content: flex-start`, feine Trennlinien & hellgrüner Footer-Balken `.mnc-uc-foot`)*
- `upload_files/themes/default/views/profile/account.php` *(`is-split` am `settings`-Container & schlichte Löschen-Checkbox)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`CSS=200`, `SPLIT=True`).




---

## Schritt 142 – 25.12.2026: Frontend Block 4 – Dashboard-Bereinigung (`» Passwort & E-Mail` entfernt)

### Ziel
Entfernung des redundanten Schnellzugriff-Links `» Passwort & E-Mail` aus Zeile 1 der Dashboard-Übersicht (`profile/account.php`) gemäß Nutzer-Screenshot (`21-01-23`).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/themes/default/views/profile/account.php` *(Zeile 1 nur noch `» Profil bearbeiten` & `» Profil Vorschau`, Beschreibungstext 1:1 angeglichen)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** `account.php` hochgeladen und live verifiziert (`DEPLOY=OK`, `PROF1=200`).




---

## Schritt 143 – 25.12.2026: Frontend Block 4 – 1:1 Tab `Avatar verwalten` & 24 Clean-Room Galerie-Avatare

### Ziel
1:1-Umsetzung des Tabs `Avatar verwalten` (`profile/account.php?tab=avatar`) nach Nutzer-Screenshot (`21-03-20`) sowie Befüllung der Standard-Avatar-Galerie (`assets/avatars/`) mit 24 bunten Clean-Room-SVG-Avataren (8 volle 3er-Reihen).

### Erstellte / geänderte Dateien (20 Dateien)
- `upload_files/assets/avatars/av-09.svg` bis `av-24.svg` *(16 neue 128×128 Clean-Room-SVG-Avatare: Krone, Taktikhelm, Gamer-Headset, Ninja, Roboter, Alien, Fuchs, Wolf, Katze, Panda, Drache, Pirat, Ritter, Zauberer, Gamepad, Rakete → gesamt **24 Avatare**)*
- `upload_files/app/Models/User.php` *(`galleryAvatars()` erkennt zusätzlich `.gif`)*
- `upload_files/app/Controllers/ProfileController.php` *(Avatar-Aktionen leiten sauber zurück auf `tab=avatar`)*
- `upload_files/themes/default/views/profile/account.php` *(2-Karten-Layout: Karte 1 `Aktueller Avatar` mit `Eigenen Avatar hochladen` / `Avatar abwählen`, Pixel-/KB-Metadaten & klappbarer Upload-Box; Karte 2 `Persönlicher Bereich » Erweiterte Einstellungen » Avatar auswählen` mit 3-Spalten-Zebra-Raster)*
- `upload_files/assets/css/base.css` *(`.mnc-av-grid`, `.mnc-av-row` [3 Spalten + Zebra], `.mnc-av-cell`, `.mnc-av-pick`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Live-Deploy (`http://mynextcms.de/`):** Alle Dateien & alle 24 Avatar-SVGs hochgeladen, Release-ZIPs neu gebaut und live verifiziert (`CSS=200`, `AV_GRID=True`, `AV09=200`, `AV24=200`).




---

## Schritt 144 – 25.12.2026: Frontend Block 4 – 1:1 Tab `Profilfoto verwalten`

### Ziel
1:1-Umsetzung des Tabs `Profilfoto verwalten` (`profile/account.php?tab=photo`) nach Nutzer-Screenshot (`21-08-09`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(`upload_photo` & `delete_photo` leiten sauber zurück auf `tab=photo`)*
- `upload_files/themes/default/views/profile/account.php` *(Hero `Profilfoto verwalten`, Karte 1 `Aktuelles Profilfoto` mit `Foto abwählen`-Pill + Pixel-/KB-Metadaten, Karte 2 `Persönlicher Bereich » Erweiterte Einstellungen » Foto hochladen` mit hervorgehobenen ACP-Limits, `Datei auswählen` & `Hochladen`/`Abbrechen`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **209/209** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (245 Dateien, 672,8 KB) · `MyNextCMS-1.0.0.zip` (302 Dateien, 1.985,3 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`DEPLOY=OK`, `PROF1=200`).




---

## Schritt 145 – 25.12.2026: 1:1 PN-Center (Übersicht, Nachricht schreiben, Nachricht lesen & Benutzer-Such-Popup im neuen Fenster)

### Ziel
Komplette 1:1-Umsetzung des PN-Centers (`pm_list.php`, `pm_compose.php`, `pm_view.php`) nach Nutzer-Screenshots (`21-09-30` & `21-10-05`) inkl. Benutzer-Suche im neuen Popup-Fenster (`members&picker=1`).

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Services/Icons.php` *(+3 PN-Ordner-SVGs: `pm-all`, `pm-in`, `pm-out` → **73 Icons**)*
- `upload_files/app/Controllers/CommunityController.php` *(`pmList` Standard-Ordner `all` inkl. beider Listen, Zähler & `pruneDays`; `pmDelete` um Massenlöschung `ids[]` erweitert; `pmView`/`pmCompose` übergeben `user` & `unreadCount`)*
- `upload_files/app/Controllers/ProfileController.php` *(`members()` mit `?picker=1&target=...`: kompaktes Benutzer-Such-Popup im neuen Fenster mit 1-Klick-Übernahme in `window.opener`)*
- `upload_files/themes/default/views/community/_pm_header.php` *(NEU: einheitlicher Account-Hero + bündige 9-Pill-Leiste für alle PN-Ansichten)*
- `upload_files/themes/default/views/community/pm_list.php` *(1:1 PN-Center mit 3 Ordner-Icons, `Neue Kurznachricht verfassen`, `Empfangene Nachrichten`, `Gesendete Nachrichten`, Massenlösch-Checkboxen & `Symbol Erklärung`)*
- `upload_files/themes/default/views/community/pm_compose.php` *(1:1 Kurznachricht verfassen mit `Benutzer suchen`-Popup, BBCode-Editor + `Smilies | Optionen | Dateianhang`-Tabs & `Senden / Vorschau / Abbrechen`)*
- `upload_files/themes/default/views/community/pm_view.php` *(1:1 Nachricht lesen im einheitlichen Account-Hero- & Panel-Design)*
- `upload_files/assets/css/base.css` *(`.mnc-pm-*`-Styles für Ordner, Tabelle, Bulk-Leiste & Symbol-Legende)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 677,7 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.990,2 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 8 Dateien hochgeladen und live verifiziert (`CSS=200`, `PM_CSS=True`, `PICKER=200`, `HAS_PICK=True`).




---

## Schritt 146 – 25.12.2026: 1:1 `Benutzer suchen`-Popup im neuen Fenster (inkl. Freunde-Dropdown)

### Ziel
Exakte 1:1-Umsetzung des `Benutzer suchen`-Popups (`members&picker=1`) nach Nutzer-Screenshot (`21-20-12`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(hellgrün-graue Karte mit grüner 3px-Oberkante, `[ Fenster schließen ]`, `Benutzername` ab 2 Zeichen + `Suche`-Button & `Freunde`-Dropdown `Freund wählen:` mit sofortiger 1-Klick-Übernahme in `window.opener`)*
- `upload_files/themes/default/views/community/pm_compose.php` *(kompakte Popup-Fenstergröße `500×340`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 678,2 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.990,8 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`PICKER=200`, `HAS_CLOSE=True`, `HAS_FRIEND=True`).




---

## Schritt 147 – 25.12.2026: Frontend Block 4 – 1:1 Tab `Freundesliste`

### Ziel
Exakte 1:1-Umsetzung der `Freundesliste` (`profile/account.php?tab=friends`) nach Nutzer-Screenshot (`21-20-42`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Models/User.php` *(`listFriends()` selektiert zusätzlich `email`, `email_visible`, `gender`, `pm_allow`, `profile_gb_enabled`, `homepage`, `discord`, `messenger`, `whatsapp` ohne Zusatz-Queries)*
- `upload_files/themes/default/views/profile/account.php` *(Hero `Freundesliste`, Balken `Persönlicher Bereich » Freunde`, 9-Spalten-Tabelle Online/Offline · Benutzername · Mail · Sex · PN · GB · HP · Discord/Messenger/WhatsApp · Löschen + klappbare Blockliste)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **130/130 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 679,4 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.991,9 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`DEPLOY=OK`, `PROF1=200`).




---

## Schritt 148 – 25.12.2026: Frontend Block 4 – 1:1 Tab `Meine Bilder & Anhänge` (eigener Bild-Upload, `[lightbox=...]`, 1-Klick-Kopieren & Löschen)

### Ziel
Exakte 1:1-Umsetzung des Tabs `Meine Bilder & Anhänge` (`account&tab=uploads`) nach Nutzer-Screenshot (`21-26-57`) inkl. eigenem Bilder-Hosting, Sub-Tabs `Meine Bilder` / `Meine Anhänge`, `BB-Code` / `Lightbox` / `Direktlink` mit `Kopieren`-Buttons, 15er-Pagination, Pixel-Format-Anzeige und Löschfunktion.

### Getroffene Architektur-Entscheidungen
1. **Eigener Bild-Upload & Löschen (`Controllers\ProfileController`, `Services\ImageUploader`):**
   - `ImageUploader` um `image/gif` (GD-Re-Encoding mit Transparenzerhalt) erweitert (`JPG, PNG, GIF, WebP`).
   - Neue POST-Aktionen `upload_hosted_image` (speichert nach `uploads/hosted/` bis max. `3500 KB` in `mnc_attachments` mit `scope = 'hosted'`, 0 Schema-Änderung) und `delete_upload` (Eigentümer-Prüfung, löscht Datei + DB-Zeile).
   - Getrennte Zähler (`hostedCount`, `attachmentsCount`), 15er-Pagination (`up_page`) sowie automatische Pixel-Ermittlung (`@getimagesize`).
2. **BBCode `[lightbox=...]` (`Services\Bbcode`):**
   - Neuer XSS-geprüfter Tag `[lightbox=FULL_URL]THUMB_URL[/lightbox]` (via `Security::sanitizeUrl(..., true)`), sodass der kopierte Lightbox-Code überall im Forum, in News, PNs und Kommentaren direkt funktioniert.
3. **1:1 View & Styles (`themes/default/views/profile/account.php`, `assets/css/base.css`):**
   - Hero-Pill `X Bilder · Y Anhänge` neben `Mein Profil` / `Abmelden`.
   - Sub-Pills `Meine Bilder (X)` & `Meine Anhänge (Y)`, Upload-Box `Neues Bild hochladen (JPG, PNG, GIF, WebP – max. 3500 KB)`, Pagination oben & unten (`Seiten (N): (1) 2 ... weiter >`), gestapelte `.mnc-up-card`-Karten mit `#N` + Lightbox-Thumb links, 3 Kopier-Zeilen (`BB-Code`, `Lightbox`, `Direktlink`) rechts, Fußzeile (`Upload · Größe · Format`) und rotem `✕ Bild löschen` / `✕ Anhang löschen`.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Services/ImageUploader.php`
- `upload_files/app/Services/Bbcode.php`
- `upload_files/app/Controllers/ProfileController.php`
- `upload_files/themes/default/views/profile/account.php`
- `upload_files/assets/css/base.css`
- `tests/run_tests.php` *(erweitert auf 131 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 682,9 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.995,4 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 geänderten Dateien hochgeladen und live verifiziert (`DEPLOY148=OK`, `HOME=200`, `CSS=200`, `HAS_UP_CSS=True`).




---

## Schritt 149 – 25.12.2026: Frontend Block 4 – 1:1 Öffentliches Benutzerprofil (`profile/show.php`) nach Screenshot `21-27-58`

### Ziel
1:1-Feinschliff des öffentlichen Benutzerprofils nach Nutzer-Screenshot (`21-27-58`): Rollen-Label & `region`-Herkunft im Hero, durchgängige Tab-Leiste inkl. `Foren & Galerie` und `Gamer Infos`, deutsches Datumsformat beim Geburtstag, `Telefonnummer` & `PLZ`, 2-Spalten-Karten `Zitat` | `Hobbies` sowie `[SIGPIC]`-Rendering in der Signatur-Box.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(`show()`: übergibt Rollen-Label, Hierarchie-Sternanzahl, gehostete Profilbilder für `Foren & Galerie` sowie entkoppelten `profile.gamer_infos_extra`-Hook)*
- `upload_files/plugins/clan-squads/Plugin.php` *(Listener auf `profile.gamer_infos_extra` zeigt aktive Clan-Spiele direkt im `Gamer Infos`-Tab, 0 Core-Patches)*
- `upload_files/themes/default/views/profile/show.php` *(Hero mit `region`-Herkunft, durchgängige Tabs `Account Infos | Foren & Galerie | Kontakt | Gamer Infos | Plugin-Tabs | Freunde`, Geburtstag im deutschen Langformat `7. Oktober 1966 - Alter : 60`, `Telefonnummer` & `PLZ`, 2-Spalten-Karten `Zitat` | `Hobbies`, Signatur inkl. `[SIGPIC]`-Bild)*
- `upload_files/assets/js/app.js` *(Hash-Deep-Links `#infos`, `#forum`, `#kontakt`, `#gamer`, `#freunde`, `#profile-gb` für nahtlose Rücksprünge von Plugin-Tabs)*
- `upload_files/assets/css/base.css` *(`.mnc-prof-dual` 2-Spalten-Grid & Weiß-Kontrast-Schutz für aktive `.mnc-prof-tabs a.is-active` im `mynextgaming`-Theme)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 684,8 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.997,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.216,9 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 geänderten Dateien hochgeladen und live verifiziert (`DEPLOY149=OK`, `PROF1=200`, `HAS_GAMER=True`, `HAS_FG=True`, `CSS=200`, `HAS_DUAL=True`).




---

## Schritt 150 – 25.12.2026: 1:1 Kompakt-Feinschliff Persönlicher Bereich & 4 Profil-Reiter (Direktvergleich `21-36-09` vs. `21-37-25`)

### Ziel
Exakte pixelgenaue Angleichung der Proportionen, Abstände, Schriftgrößen und der 4 Reiter in `Profil bearbeiten` (und allen Tabs im Persönlichen Bereich) nach Nutzer-Direktvergleich (`21-36-09` vs. `21-37-25`).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/themes/mynextgaming/theme.css` *(`.mnc-mng-main-card`: `-10px`-Fix beseitigt den unerwünschten Flex-Gap zwischen Hero und bündiger 9-Pill-Leiste; saubere 10px-Abstände darunter)*
- `upload_files/assets/css/base.css` *(kompakte 1:1-Hero-, Pill-, Zeilen-, Input- & Footer-Proportionen; 4 Reiter von Ordner-Tabs auf rechteckige 4px-Buttons auf grau-grüner Leiste umgestellt; volle Breite bei 4px-Passwortsicherheits-Leiste; ungefettete 11,5px-Labels links)*
- `upload_files/themes/default/views/profile/account.php` *(kompakte 10,5px-Schriftgröße für den E-Mail-Bestätigungshinweis)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 684,9 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.997,7 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY150=OK`, `BASE=200`, `MNG=200`, `ATTACH_FIX=True`).




---

## Schritt 151 – 25.12.2026: Frontend Block 4 – 1:1 Profil-Tab `Foren & Galerie` (`Foren-Aktivität` & `Bildergalerie-Aktivität`)

### Ziel
Exakte 1:1-Umsetzung des Profil-Reiters `Foren & Galerie` nach Nutzer-Screenshot (`21-40-07`) inkl. kompakter 1:1-Profil-Proportionen.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(`show()`: selektiert zusätzlich Board-Titel, Themenanzahl `forumTopicCount`, `latestUserTopic`, `forumRankStars`, `galleryUploadCount` und `latestGalleryImage` inkl. Album-Leseschutz)*
- `upload_files/themes/default/views/profile/show.php` *(Karte 1 `Foren-Aktivität`: Forenrang + Sterne, Beiträge + pro Tag, Erstellte Themen, Letzte Beiträge inkl. Board/Datum, Neuestes Thema; Karte 2 `Bildergalerie-Aktivität`: Hochgeladene Bilder + pro Tag, Zuletzt hochgeladen inkl. `46×46`-Thumb & Album-Link)*
- `upload_files/assets/css/base.css` *(kompakte 1:1-Proportionen für `.mnc-prof-hero`, `.mnc-prof-tabs`, `.mnc-prof-info-tbl` & `.mnc-prof-subcard-head`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 686,1 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.998,9 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY151=OK`, `PROF1=200`, `HAS_FOREN_AKT=True`, `HAS_GAL_AKT=True`).




---

## Schritt 152 – 25.12.2026: Saubere AddOn-Entkopplung der `Bildergalerie-Aktivität` im Profil (`plugins/gallery/Plugin.php`)

### Ziel
Umsetzung des Nutzer-Hinweises: Die `Bildergalerie-Aktivität` und das kombinierte Tab-Label `Foren & Galerie` gehören ausschließlich in das 1-Klick-Addon `gallery` und dürfen im Grundpaket nicht sichtbar sein.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(Galerie-Queries aus dem Core entfernt; neue EventBus-Filter `profile.forum_tab_label` [Standard: `Foren-Aktivität`] und `profile.forum_tab_extra`)*
- `upload_files/themes/default/views/profile/show.php` *(zeigt im Core sauber `Foren-Aktivität` + gibt `$forumTabExtraHtml` aus)*
- `upload_files/plugins/gallery/Plugin.php` *(Listener auf `profile.forum_tab_label` → `Foren & Galerie` und `profile.forum_tab_extra` → komplette 1:1-Karte `Bildergalerie-Aktivität`, 0 Core-Patches)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 685,3 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.998,9 KB) · `MyNextCMS-Addon-gallery-1.0.0.zip` (3,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY152=OK`, `PROF1=200`, `HAS_FOREN_AKT=True`, `HAS_GAL_AKT=False`).




---

## Schritt 153 – 25.12.2026: Frontend Block 4 – 1:1 Profil-Reiter `Kontakt` (`Kontaktmöglichkeiten`)

### Ziel
Exakte 1:1-Umsetzung des Profil-Reiters `Kontakt` nach Nutzer-Screenshot (`21-46-18`).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/themes/default/views/profile/show.php` *(Karte `Kontaktmöglichkeiten` mit allen 7 1:1-Zeilen: `Private Nachricht`, `E-Mail`, `Homepage`, `Discord`, `Facebook Messenger`, `WhatsApp`, `Freundschaft` inkl. Freunde- & Profil-Gästebuch-Icon)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 685,7 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.999,4 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Hochgeladen und live verifiziert (`DEPLOY153=OK`, `PROF1=200`, `HAS_KM=True`, `HAS_FR=True`).




---

## Schritt 154 – 25.12.2026: Frontend Block 4 – 1:1 Profil-Reiter `Gamer Infos` & entkoppelte Spiele/Clan-Squads

### Ziel
Exakte 1:1-Umsetzung des Profil-Reiters `Gamer Infos` nach Nutzer-Screenshot (`21-53-02`) mit sauberer Trennung zwischen Core (`Gaming-IDs` als runde Plattform-Pills) und AddOn (`Clan-Squads` & `Spiele` ausschließlich über `plugins/clan-squads/Plugin.php`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/ProfileController.php` *(neuer EventBus-Filter `profile.gamer_card_title` [Standard: `Gamer Infos`])*
- `upload_files/themes/default/views/profile/show.php` *(Zeile `Gaming-IDs` mit runden `.mnc-gamer-id-pill`-Pills `[Icon] Plattform: ID` im Core + `$gamerInfosExtraHtml` für AddOns)*
- `upload_files/plugins/clan-squads/Plugin.php` *(Listener auf `profile.gamer_card_title` → `Gamer- & Clan-Infos` sowie `profile.gamer_infos_extra` → `Clan-Squads` mit Position & deduplizierte `Spiele`-Zeile, 0 Core-Patches)*
- `upload_files/assets/css/base.css` *(`.mnc-gamer-id-pill`-Styling)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 685,9 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.999,7 KB) · `MyNextCMS-Addon-clan-squads-1.0.0.zip` (5,5 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`DEPLOY154=OK`, `PROF1=200`, `CSS=200`, `HAS_PILL=True`).




---

## Schritt 155 – 25.12.2026: Frontend Block 4 – 1:1 Profil-Reiter `Freunde` (`Freunde von <Name>`)

### Ziel
Exakte 1:1-Umsetzung des Profil-Reiters `Freunde` nach Nutzer-Screenshot (`21-56-59`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/themes/default/views/profile/show.php` *(Karte `Freunde von <Name>` mit 2-Spalten-Tabelle: `Freundes-Statistik` & `Freundesliste` als kompakte Online/Offline-Chips in Rollen-Statusfarbe)*
- `upload_files/assets/css/base.css` *(`.mnc-prof-friend-chips`, `.mnc-prof-friend-chip` & `.mnc-prof-friend-dot`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 686,1 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 1.999,9 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`DEPLOY155=OK`, `PROF1=200`, `HAS_FSTAT=True`, `HAS_FC=True`).




---

## Schritt 156 – 25.12.2026: Forum-Beitragsfußzeile – Profil-Kontaktdaten-Icons & `[SIGPIC]`-Signaturbild

### Ziel
Verifikation und Feinschliff der Profil-Kontaktdaten-Icons unter jeder Forenantwort (`forum/topic.php`) sowie einheitliches `[SIGPIC]`-Rendering.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Models/Forum.php` *(`listPosts()` selektiert zusätzlich `u.email AS user_email` & `u.pm_allow AS user_pm_allow`)*
- `upload_files/themes/default/views/forum/topic.php` *(E-Mail-Icon direkt als `mailto:` bei Freigabe, PN-Icon respektiert `pm_allow`, Profil-Gästebuch direkt auf `#profile-gb`, Discord/Messenger/WhatsApp & Freund-Icon direkt auf `#kontakt`, `[SIGPIC]`-Platzhalter in Foren-Signaturen sauber gerendert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 686,5 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.000,3 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`DEPLOY156=OK`, `TOPIC1=200`, `HAS_GB_HASH=True`).




---

## Schritt 157 – 25.12.2026: Frontend Block 4 – 1:1 Mitgliederliste (`Registrierte Benutzer`) nach Screenshot `22-03-43`

### Ziel
Exakte 1:1-Umsetzung der Mitgliederliste (`profile/members.php`) nach Nutzer-Screenshot (`22-03-43`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Models/User.php` *(`listMembers()` erweitert um A–Z-Buchstaben-, Geschlechts-, Regions- & `mainadmin`-Filter, Sortierung nach `username`/`online`/`joined` sowie alle Kontakt-/Messenger-Spalten; neue Methode `listMemberRegions()`)*
- `upload_files/app/Controllers/ProfileController.php` *(`members()` wertet `letter`, `gender`, `region`, `sort`, `dir` aus und übergibt `availableRegions` & `totalAllMembers`)*
- `upload_files/themes/default/views/profile/members.php` *(Smaragd-Hero `COMMUNITY · MITGLIEDERLISTE / Registrierte Benutzer` + `X Benutzer`-Pill, bündige Filterbox mit A–Z, Geschlechts-Pills, farbigen Status-Pills, Suche + Herkunft + `Los`, 10-Spalten-Tabelle mit Sortierköpfen, farbigen/ausgegrauten Kontakt- & Messenger-Icons sowie Pagination)*
- `upload_files/assets/css/base.css` *(`.mnc-mem-*`-Styles für Filterbox, A–Z, Geschlecht, Status-Pills & kompakte Tabelle)*
- `upload_files/themes/mynextgaming/theme.css` *(0px-bündiger Anschluss von `.mnc-mem-filter.is-attached` an den Hero)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 690,5 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.004,3 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 Dateien hochgeladen und live verifiziert (`DEPLOY157=OK`, `MEM=200`, `HAS_HERO=True`, `HAS_AZ=True`, `HAS_TBL=True`).




---

## Schritt 158 – 25.12.2026: Frontend Block 4 abgeschlossen – 1:1 Foren-Team (`profile/team.php`) nach Screenshot `22-05-14`

### Ziel
Exakte 1:1-Umsetzung der Team-Seite (`route=team` → `Foren-Team`) nach Nutzer-Screenshot (`22-05-14`) inkl. komplettem Foren-Hero, Quick-Nav-Leiste, 3 Team-Gruppenkarten (`Administratoren`, `Globale Moderatoren`, `Foren-Moderatoren`), `Gehe zu`-Schnellsprung und Online-/Legenden-Footer.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Models/ProfileExtras.php` *(`listTeamMembers()` selektiert zusätzlich `u.pm_allow`)*
- `upload_files/app/Controllers/ProfileController.php` *(`team()` gruppiert in `admins`, `globalMods` & `forumMods`, löst zugewiesene Foren pro Moderator ohne N+1 auf und liefert Foren-Header-/Footer-Statistiken)*
- `upload_files/themes/default/views/profile/team.php` *(wiederverwendet `forum/_header.php` & `forum/_footer_stats.php`; zentrierte Überschrift `Das <Seitenname> - Webseite Team`, 3 Karten `Administratoren`, `Globale Moderatoren`, `Foren-Moderatoren` inkl. Online-Punkt, Profil-Icon, Statusfarbe, Foren-Spalte & PN-Icon)*
- `upload_files/assets/css/base.css` *(`.mnc-team-*`-Styles)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 692,3 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.006,1 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`DEPLOY158=OK`, `TEAM=200`, `HAS_FT=True`, `HAS_ADM=True`, `HAS_FOOT=True`).




---

## Schritt 159 – 25.12.2026: 1:1 Forensuche (`forum/search.php`) inkl. heller Multi-Foren-Listbox & `Forum::searchAdvanced()`

### Ziel
Exakte 1:1-Umsetzung der Forensuche (`route=forum-search`) nach Nutzer-Screenshot (`22-11-14`) inkl. ausdrücklichem Nutzer-Fix: die Mehrfachauswahl-Listbox `Alle Foren durchsuchen` im Hell-Modus hell (`var(--mnc-surface)`) darstellen.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Models/Forum.php` *(neue Methode `searchAdvanced()`: `OR (-)`/`AND (+)`-Suchbegriffe, Benutzername exakt/teilweise, Benutzer-ID, Titel/Text, auf-/absteigende Sortierung, Themen-/Beitrags-Anzeige & Multi-Board-Filter inkl. Rollen-Leseschutz)*
- `upload_files/app/Controllers/ForumController.php` *(`search()` verarbeitet alle erweiterten Parameter & liefert Foren-Header/-Footer-Statistiken sowie `boardTree`)*
- `upload_files/themes/default/views/forum/search.php` *(kompletter Foren-Hero, Toolbar, Statuszeile, Breadcrumb, Suchkarte `<Seitenname> Forum durchsuchen`, `Suchoptionen`, helle Multi-Select-Foren-Listbox, `Suche`/`Zurücksetzen`, Ergebnis-Tabellen für Themen & Beiträge, `Gehe zu`-Sprung & Foren-Footer)*
- `upload_files/assets/css/base.css` *(`.mnc-fs-*`-Styles inkl. heller `.mnc-fs-boardlist`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 695,2 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.009,0 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`DEPLOY159=OK`, `FS=200`, `HAS_OPTS=True`, `HAS_LIST=True`).




---

## Schritt 160 – 25.12.2026: Frontend Block 5 – 1:1 Gästebuch (`community/guestbook.php`) nach Screenshot `22-13-26`

### Ziel
Exakte 1:1-Umsetzung des Gästebuchs (`route=guestbook`) nach Nutzer-Screenshot (`22-13-26`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Models/Guestbook.php` *(`listEntries()` selektiert zusätzlich `u.avatar_path` & `u.email_visible`; neue Methoden `countInactive()` & `setAllStatus()`)*
- `upload_files/app/Controllers/CommunityController.php` *(`guestbook()` ergänzt um `toggle_status`, `admin_reply`, `bulk_activate`, `bulk_deactivate` sowie Zähler für inaktive Einträge & 1:1-Pagination)*
- `upload_files/themes/default/views/community/guestbook.php` *(Smaragd-Hero `COMMUNITY · GÄSTEBUCH`, `[ Alle deaktivieren | Alle aktivieren ]`, zentrierter Button `Neuen GB Eintrag verfassen` mit aufklappbarem Formular, 2-Spalten-Rahmen `Autor | Eintrag` mit Avatar/Silhouette, `Nr. X`, Inline-Team-Antwort, Kommentaren, Aktions-Icons & `[ Eintragen ]`-Fußzeile)*
- `upload_files/assets/css/base.css` *(`.mnc-gb-*`-Styles)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 698,3 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.012,1 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`DEPLOY160=OK`, `GB=200`, `HAS_FRAME=True`, `HAS_BTN=True`).




---

## Schritt 161 – 25.12.2026: Frontend Block 5 abgeschlossen – 1:1 Abstimmungen (`community/polls.php`) im Smaragd-Stil nach Screenshot `22-17-38`

### Ziel
Exakte 1:1-Umsetzung und stilistische Angleichung der Abstimmungen (`route=polls`) nach Nutzer-Screenshot (`22-17-38`) inkl. 2-Spalten-Layout (`Abstimmen` | `Ergebnis` & `Weitere Abstimmungen`) und Abstimmungs-Kommentaren (`scope = 'poll'`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Core/App.php` *(Route `polls` um `POST` für Abstimmungs-Kommentare erweitert)*
- `upload_files/app/Models/Comment.php` *(neue 0-N+1-Methode `countByTargets()`)*
- `upload_files/app/Controllers/CommunityController.php` *(`polls()` unterstützt Einzelauswahl `&id=`, Kommentar-Erstellung/-Löschung `scope='poll'`, Zähler & Captcha)*
- `upload_files/themes/default/views/community/polls.php` *(Smaragd-Hero, 2-Spalten-Stage mit `Abstimmen` links, `Ergebnis` mit theme-adaptiven Fortschrittsbalken & `Weitere Abstimmungen` rechts, Kommentar-Liste im 2-Spalten-Stil sowie `Kommentar schreiben`-BBCode-Formular)*
- `upload_files/assets/css/base.css` *(`.mnc-poll-*`-Styles)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 701,6 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.015,4 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 Dateien hochgeladen und live verifiziert (`DEPLOY161=OK`, `POLLS=200`, `HAS_STAGE=True`, `HAS_ARCH=True`).




---

## Schritt 162 – 25.12.2026: Frontend Block 5 – 1:1 Seite `Ins Gästebuch eintragen` (`guestbook&new=1`) nach Screenshot `22-22-51`

### Ziel
Exakte 1:1-Umsetzung der dedizierten Eintragen-Ansicht (`route=guestbook&new=1`) nach Nutzer-Screenshot (`22-22-51`).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/CommunityController.php` *(`guestbook()` ergänzt um `isNewView`, `title`, `discord`, `show_email` & `notify_comments` sowie sichere Titel-Speicherung `[gbtitle]...[/gbtitle]` ohne Schema-Bruch)*
- `upload_files/themes/default/views/community/guestbook.php` *(eigene 1:1-Ansicht `Ins Gästebuch eintragen` mit Hero `← Zurück zum Gästebuch`, 2-Spalten-Kopf inkl. aller 6 Felder + Hinweistext, BBCode-Editor, Live-`Vorschau` & `Speichern`; Titel wird in der Gästebuch-Übersicht pro Karte angezeigt)*
- `upload_files/assets/css/base.css` *(`.mnc-gb-new-*`-Styles)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 702,7 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.016,5 KB) · Theme-ZIP · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY162=OK`, `GB_NEW=200`, `HAS_TITLE=True`, `HAS_FIELDS=True`).




---

## Schritt 163 – 25.12.2026: Frontend Block 7 – 1:1 Impressum & Datenschutz (6-Tab Legal Center) nach 6 Screenshots (`22-29-43` bis `22-31-37`)

### Ziel
Exakte 1:1-Umsetzung der Seite **Impressum & Datenschutz** (`route=imprint` & `route=privacy`) als kombiniertes 6-Tab-Rechtscenter nach den 6 Nutzer-Screenshots (`22-29-43`, `22-30-07`, `22-30-35`, `22-30-57`, `22-31-17`, `22-31-37`) inkl. sauberer Unterstützung eigener ACP-Texte und vollständiger Clean-Room-2026-Standardtexte (DSGVO, TDDDG, DDG, DSA).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/SiteController.php` *(`legal()` liefert `imprintHtml`, `privacyHtml`, `rulesHtml`, `activeLegalTab`, `siteName`, `siteEmail` & `siteUrl` für beide Routen `imprint`/`privacy` sowie `rules`)*
- `upload_files/themes/default/views/site/legal.php` *(dunkel-smaragdener Hero `Impressum & Datenschutz`, 6 Reiter `Impressum`, `Datenschutz`, `Social Media & Drittinhalte`, `Haftung`, `Betroffenenrechte`, `Wirksamkeit` mit sofortiger JS-Umschaltung & `#hash`-Deep-Links, `.mnc-legal-h2`-Abschnittsbalken, vollständige Clean-Room-2026-Texte + ACP-Freitext-Unterstützung sowie saubere `rules`-Ansicht)*
- `upload_files/assets/css/base.css` *(`.mnc-legal-*`-Styles für Hero, 6-Tab-Leiste, Typografie, Listen & Dunkel-/Hell-Adaption)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **131/131 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 709,0 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.022,8 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY163=OK`, `IMPRINT=200 HAS_TABS=True HAS_DDG=True HAS_6=True`, `PRIVACY=200 HAS_DSGVO=True HAS_SOCIAL=True`, `RULES=200 HAS_RULES=True`).




---

## Schritt 164 – 26.12.2026: Frontend Block 6 – 1:1 2-stufige Registrierung (`auth/register.php`) nach 2 Screenshots (`08-49-50` & `08-50-29`)

### Ziel
Exakte 1:1-Umsetzung der zweistufigen Benutzerregistrierung (`route=register`) nach beiden Nutzer-Screenshots (`08-49-50` & `08-50-29`) inkl. 6-Tab-Nutzungsbedingungen & Datenschutz mit Zustimmungshaken (Schritt 1), 3-spaltigem Registrierungsformular mit doppeltem Passwort, doppelter E-Mail-Adresse, Geschlecht, Geburtsdatum, Herkunft und lokalem Zeichen-Captcha mit Live-Reload (Schritt 2) sowie direkter Anbindung an die ACP-Registrierungs-/Benutzer-Einstellungen (`register_require_rules`, `member_name_min`/`max`, `member_allow_gender`, `member_allow_birthday`).

### Architektur- & Umsetzungsentscheidungen
- **Schritt 1 (`Nutzungsbedingungen & Datenschutz`):** Nutzt denselben dunkel-smaragdenen Hero & das 6-Tab-Rechtscenter (`Regeln`, `Datenschutz`, `Social Media & Drittinhalte`, `Haftung`, `Betroffenenrechte`, `Wirksamkeit`) mit ACP-Freitexten (`legal_rules`, `legal_privacy`) oder Clean-Room-2026-Standardtexten sowie den Zustimmungsblock (`Nutzungs- & Datenschutzhinweis`, Checkbox, erst nach Haken aktiver `Akzeptiert`-Button & `Abgelehnt`-Link). Ist im ACP `register_require_rules` deaktiviert, wird Schritt 1 automatisch übersprungen.
- **Schritt 2 (`Registrierung`):** 3-spaltige Tabelle (Label | Eingabefeld(er) | Hilfetext) mit Benutzername (`member_name_min`–`member_name_max`, Standard 3–50), Passwort + Wiederholung, E-Mail-Adresse + Wiederholung, Geschlecht, Geburtsdatum (Tag/Monat/Jahr inkl. `checkdate()`-Validierung), Herkunftsland (`User::COUNTRIES`) sowie lokalem 6-Zeichen-GD-Captcha (0 externe Schriftarten, leicht geneigte Zeichen + Wellen-/Störlinien) inkl. Klick-Reload & `↻ Neu laden` über `GET ?route=captcha-image` (`/captcha-image`).
- **Voll rückwärtskompatibel:** `Auth::register()` nimmt optionales `array $profile = []` entgegen; bestehende Aufrufe & Tests bleiben 100 % kompatibel.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/app/Core/Auth.php` *(`register()` unterstützt `member_name_min`/`max` (Standard 3–50) sowie optionales `$profile` für `gender`, `birthday` & `country_code`)*
- `upload_files/app/Services/Captcha.php` *(neue Methoden `generateCodeChallenge()` & `renderCodePngBinary()` für lokales 6-Zeichen-GD-Captcha ohne externe Schriftarten)*
- `upload_files/app/Core/App.php` *(neue Frontend-Route `GET captcha-image`)*
- `upload_files/app/Controllers/AuthController.php` *(2-stufige `register()`-Steuerung mit Session-Zustimmung, `email_confirm`, Geburtsdatum-Validierung, Captcha-Prüfung & ACP-Flags; neue Action `captchaImage()`)*
- `upload_files/themes/default/views/auth/register.php` *(komplette 1:1-Views für Schritt 1 & Schritt 2 inkl. Tab-JS, Checkbox-Aktivierung & Captcha-Reload-JS)*
- `upload_files/assets/css/base.css` *(`.mnc-reg-*`-Styles für Schritt 1 & Schritt 2, Hell-/Dunkel- & Mobil-Adaption)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 132 für Schritt 1, Schritt 2, `captcha-image`, E-Mail-Prüfung & Profilfeld-Speicherung)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **132/132 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 717,8 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.031,6 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 6 Dateien hochgeladen und live verifiziert (`DEPLOY164=OK`, `STEP1=200 TABS=True CONSENT=True`, `STEP2=200 INTRO=True EMAIL2=True CAPIMG=True`, `CAP=200 CT=image/png BYTES=2847`).




---

## Schritt 165 – 26.12.2026: Frontend Block 6 – 1:1 Ansicht „Registrierung nicht möglich“ (`auth/register.php`) nach Screenshot `091157`

### Ziel
Exakte 1:1-Umsetzung des Zustands bei deaktivierter Neuregistrierung (`registration_enabled = false`) nach Nutzer-Screenshot (`Screenshot 2026-12-26 091157.png`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/AuthController.php` *(setzt bei deaktivierter Registrierung den Seitentitel auf `Registrierung nicht möglich`)*
- `upload_files/themes/default/views/auth/register.php` *(1:1-Karte `Registrierung nicht möglich` mit rot umrandeter Hinweisbox inkl. grünem Kontakt-Link `Administrator` + Seitenname sowie grün umrandeter Weiterleitungsbox inkl. automatischem 5-Sekunden-Redirect zur Startseite & Direktlink `klicken Sie bitte hier`)*
- `upload_files/assets/css/base.css` *(`.mnc-reg-title-accent`, `.mnc-reg-disabled-body`, `.mnc-reg-notice-danger`, `.mnc-reg-notice-redirect` inkl. Dunkelmodus-Adaption)*
- `tests/run_tests.php` *(Test Nr. 132 um Prüfung des Zustands `registration_enabled = false` erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **132/132 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 718,2 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.032,0 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen (`DEPLOY165=OK`).




---

## Schritt 166 – 26.12.2026: Fix – Registrieren-Icon & Sidebar-Link bleiben auch bei deaktivierter Registrierung sichtbar (`mynextgaming/layout.php`, `WidgetRenderer.php`, `top-login-bar`)

### Ziel
Behebung des gemeldeten Verhaltens (Screenshot `09-17-19`): Wenn im ACP die Neuregistrierung deaktiviert wird (`registration_enabled = false`), verschwanden bisher das `register.png`-Icon in der Topbar und der `Registrieren`-Link in der Seitenbox, sodass neben `Login` nur noch das `Passwort vergessen`-Icon übrig blieb. Wie auf `mynextgaming.de` bleiben nun beide Topbar-Icons (`lostpw.png` & `register.png`) sowie der `Registrieren`-Link sichtbar und führen direkt auf die 1:1-Seite **„Registrierung nicht möglich“** (`/register`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/themes/mynextgaming/views/layout.php` *(zeigt `register.png` in der Gast-Topbar und `Registrieren` im Mobil-Header dauerhaft – Desktop-Topbar 1:1 icon-only wie `lostpw.png`)*
- `upload_files/app/Services/WidgetRenderer.php` *(`renderLoginBox()` zeigt den `Registrieren`-Link dauerhaft neben `Passwort?`)*
- `upload_files/plugins/top-login-bar/Plugin.php` *(zeigt `Registrieren` anhand `plug_tlb_show_register`, ohne bei `registration_enabled = false` auszublenden)*
- `tests/run_tests.php` *(Test Nr. 132 erweitert um Prüfung, dass der `route=register`-Link auf der Startseite auch bei deaktivierter Registrierung vorhanden bleibt)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **132/132 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 718,2 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.032,0 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY166=OK`, `HOME_HAS_REG=True`, `REG_STATUS=200`, `REG_DISABLED=True`, `REG_LINK=True`).




---

## Schritt 167 – 26.12.2026: Frontend Block 6 – 1:1 Abschlussseite „Registrierung erfolgreich“ (`register&done=1`) nach Screenshot `091519`

### Ziel
Exakte 1:1-Umsetzung der Abschlussseite **„Registrierung erfolgreich“** nach Screenshot `Screenshot 2026-12-26 091519.png` für alle 3 Registrierungs-/Aktivierungsmodi (`email` / Double-Opt-In, `admin` / Freischaltung durch Administrator sowie `instant` / sofortiger automatischer Login).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/AuthController.php` *(PRG-Redirect nach erfolgreicher Registrierung auf `index.php?route=register&done=1` mit Session-Status `_mnc_reg_done`; beim Modus `instant` erfolgt zusätzlich der echte sofortige Login inkl. Session-Regeneration & CSRF-Rotation)*
- `upload_files/themes/default/views/auth/register.php` *(neuer Schritt 3 `Registrierung erfolgreich`: grüner Kopf, grün umrandete Erfolgsbox `.mnc-reg-notice-success` mit exaktem Text `Ihre Registrierung war erfolgreich.` + modusabhängigem Hinweistext – bei E-Mail-Bestätigung: `In Ihrem E-Mail-Postfach finden Sie eine Bestätigungsmail mit einem Link zu Ihrem Benutzerprofil.` – sowie grüner Weiterleitungsbox mit 5-Sekunden-Auto-Redirect & Direktlink)*
- `upload_files/assets/css/base.css` *(`.mnc-reg-notice-success` inkl. Dunkelmodus-Adaption)*
- `tests/run_tests.php` *(Test Nr. 132 erweitert um End-to-End-Prüfung der Abschlussseite für Sofort-Login und E-Mail-Bestätigung)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **132/132 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 718,9 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.032,7 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen (`DEPLOY167=OK`).




---

## Schritt 168 – 26.12.2026: Frontend Block 6 abgeschlossen – 1:1 Anmelden (`auth/login.php`), Passwort anfordern (`auth/forgot_password.php`) & Passwort zurücksetzen (`auth/reset_password.php`) nach 2 Screenshots (`09-27-14` & `09-27-44`)

### Ziel
Exakte 1:1-Umsetzung von **Anmelden** (`route=login`) und **Passwort anfordern** (`route=forgot-password`) nach beiden Nutzer-Screenshots (`09-27-14` & `09-27-44`) sowie stilistische Vereinheitlichung von **Passwort zurücksetzen** (`route=reset-password`), womit **Frontend Block 6 – Auth** zu 100 % abgeschlossen ist.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Core/Session.php` *(neue Methode `extendCookie()` für „Anmeldedaten dauerhaft speichern“ – 30 Tage HttpOnly/SameSite=Lax)*
- `upload_files/app/Core/Auth.php` *(1:1 Fehlermeldung `Sie haben einen falschen Benutzernamen oder ein falsches Passwort eingegeben!`)*
- `upload_files/app/Controllers/AuthController.php` *(`login()` verarbeitet `remember_me`; `forgotPassword()` ergänzt um lokales 6-Zeichen-GD-Captcha + PRG-Bestätigungsseite `?route=forgot-password&sent=1`)*
- `upload_files/themes/default/views/auth/login.php` *(1:1 Karte `Anmelden`, zentriertes rotes Fehlerbanner, 3-Spalten-Raster mit `Benutzername` + `Kein Benutzerkonto? Registrieren Sie sich jetzt!`, `Passwort` + `Benutzername oder Passwort vergessen? Kein Problem!`, Checkbox `Anmeldedaten dauerhaft speichern` & grüner `Anmelden`-Footer)*
- `upload_files/themes/default/views/auth/forgot_password.php` *(1:1 Karte `Passwort anfordern`, Info-Banner mit rotem Akzentstreifen, `E-Mail-Adresse` + Hilfetext, `Sicherheitsprüfung` mit 6-Zeichen-GD-Captcha + `↻ Neu laden`, `Abschicken`/`Abbrechen`-Footer sowie 1:1 Erfolgsseite `Passwort angefordert` mit 5-Sekunden-Auto-Redirect)*
- `upload_files/themes/default/views/auth/reset_password.php` *(vereinheitlichtes 1:1-Layout im selben Block-6-Stil)*
- `upload_files/assets/css/base.css` *(`.mnc-auth-banner-danger`, `.mnc-auth-banner-info`, `.mnc-auth-inline-link`, `.mnc-auth-remember` & Mehrbutton-Footer `.mnc-reg-foot`)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 133 für Login inkl. Fehlerbanner, Passwort anfordern mit Captcha & Bestätigungsseite sowie Reset-Ansicht)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **133/133 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 721,1 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.034,9 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 7 Dateien hochgeladen und live verifiziert (`DEPLOY168=OK`, `LOGIN=200 REM=True`, `BADLOGIN=200 BANNER=True MSG=True`, `FORGOT=200 CAP=True BTN=True`).




---

## Schritt 169 – 26.12.2026: Frontend Block 7 – 1:1 Kontaktformular (`site/contact.php`) nach Screenshot `09-29-21`

### Ziel
Exakte 1:1-Umsetzung des **Kontaktformulars** (`route=contact`) nach Nutzer-Screenshot (`09-29-21`) inkl. Service-Hero mit 3 Schnell-Pills (`Impressum & Datenschutz`, `FAQ`, `Sitemap`), zentriertem Einleitungstext, 2-Spalten-Formular-Tabelle, optionaler Helpdesk-Auswahl ohne E-Mail-Leak, Checkbox `Kopie an Ihre E-Mail-Adresse` inkl. realem Kopie-Versand, lokalem 6-Zeichen-GD-Captcha mit Klick-/`↻ Neu laden` sowie `Senden`/`Zurücksetzen`-Footer.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/SiteController.php` *(`contact()` erweitert um `send_copy`-Kopie-E-Mail-Versand, lokales 6-Zeichen-GD-Captcha (`generateCodeChallenge(6)`) & Seitentitel `Kontaktformular`)*
- `upload_files/themes/default/views/site/contact.php` *(1:1 Service-Hero `SERVICE · KONTAKTFORMULAR` + 3 Pills, grüner Kartenkopf, zentrierte Einleitung bzw. ACP-Freitext, 2-Spalten-Formular-Tabelle inkl. `Kopie an Ihre E-Mail-Adresse` & `Sicherheitsprüfung` + `Senden`/`Zurücksetzen`-Footer)*
- `upload_files/assets/css/base.css` *(wiederverwendbarer `.mnc-svc-hero` für Block 7 sowie `.mnc-ct-*`-Styles inkl. Mobil-Responsive)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 134 für 1:1 Kontaktformular inkl. Service-Hero, Zeichen-Captcha & Kopie-Mail-Versand)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **134/134 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 723,1 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.036,8 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY169=OK`, `DEPLOY169B=OK`, `CONTACT=200 HERO=True INTRO=True COPY=True CAP=True RESET=True`).




---

## Schritt 170 – 26.12.2026: Frontend Block 7 – 1:1 FAQ (`site/faq.php`) nach Screenshot `09-35-24`

### Ziel
Exakte 1:1-Umsetzung der Seite **FAQ - Häufig gestellte Fragen** (`route=faq`) nach Nutzer-Screenshot (`09-35-24`) inkl. Smaragd-Hero (`HILFE · HÄUFIG GESTELLTE FRAGEN` + Zähler-Pill `X Kategorien · Y Fragen`), klickbarer Kategorie-Filter-Pills mit Zähler-Bubbles, 2-Spalten-Kategoriekarten mit grünen Köpfen & `X Fragen`-Badge sowie aufklappbaren `»`-Fragen inkl. Deep-Link-Unterstützung (`?cat=`, `?id=`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/SiteController.php` *(`faq()` gruppiert nach `category_id` unter Berücksichtigung der Kategorie- und Eintrags-Mindestrollen und liefert `faqCategories`, `activeCat`, `openFaqId`, `totalCategories` & `totalItems`)*
- `upload_files/themes/default/views/site/faq.php` *(1:1 Hero, Kategorie-Filter-Pills inkl. sofortiger JS-Umschaltung & Deep-Links, 2-Spalten-Kategoriekarten mit aufklappbaren `»`-Fragen & BBCode-Antworten)*
- `upload_files/assets/css/base.css` *(`.mnc-faq-pillbar`, `.mnc-faq-pill`, `.mnc-faq-grid`, `.mnc-faq-card`, `.mnc-faq-q` & `.mnc-faq-ans` inkl. Hell-/Dunkel- & Mobil-Adaption)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 135 für 1:1 FAQ inkl. Hero, Kategorie-Pills, 2-Spalten-Karten, `?cat=`-Filter & `?id=`-Deep-Link)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **135/135 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 724,6 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.038,4 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY170=OK`, `FAQ=200 HERO=True PILLS=True GRID=True`).




---

## Schritt 171 – 26.12.2026: Frontend Block 7 – 1:1 Sitemap – Seitenübersicht (`site/sitemap.php`) nach Screenshot `09-39-14`

### Ziel
Exakte 1:1-Umsetzung der **Sitemap – Seitenübersicht** (`route=sitemap`) nach Nutzer-Screenshot (`09-39-14`) inkl. Smaragd-Hero (`NAVIGATION · SEITENÜBERSICHT` + Pills `X Bereiche`, `RSS-Feeds`, `XML-Sitemap`), 2-Spalten-Karten (`Allgemeine Bereiche`, `Community & Clan`, `Artikel`, `News`, `Verweise`, `Downloads`, `Forum`, optionale `Statische Seiten`) mit hierarchischen Kategoriebäumen, aufsummierten Zählern & dynamischer Erkennung aktiver 1-Klick-AddOns (inkl. Event-Hook `sitemap.community_links`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/SiteController.php` *(`sitemapHtml()` lädt ohne N+1 alle sichtbaren Kategoriebäume inkl. Unterkategorien-Summen für Artikel, News, Verweise & Downloads, den Foren-Baum (`Forum::getBoardTree()`), aktive AddOn-Routen + Hook `sitemap.community_links` sowie `totalAreas`)*
- `upload_files/themes/default/views/site/sitemap.php` *(1:1 Hero + 2-Spalten-Sitemap-Karten mit grünen Bullets, eingerückten Unterkategorien mit Zählern, Foren-Boards & statischen Seiten)*
- `upload_files/assets/css/base.css` *(`.mnc-sm-*`-Styles für 2-Spalten-Grid, Baumstruktur, Bullets, Zähler & Mobil-Responsive)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 136 für 1:1 Sitemap inkl. Hero, hierarchischer Kategoriebäume & Foren-Boards)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **136/136 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 728,2 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.042,0 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY171=OK`, `SITEMAP=200 HERO=True GRID=True FORUM=True`, `XML=200 HAS_URLSET=True`).




---

## Schritt 172 – 26.12.2026: Frontend Block 7 – 1:1 RSS-FEEDS & Soziale Netzwerke (`site/rss_list.php`) nach Screenshot `09-40-13`

### Ziel
Exakte 1:1-Umsetzung der **RSS-FEEDS**-Übersichtsseite (`route=rss&view=list`) nach Nutzer-Screenshot (`09-40-13`) inkl. Smaragd-Hero (`FEEDS · AKTUELLES ABONNIEREN` + Pills `X Feeds`, `Sitemap`), 2-Spalten-Feed-Karten mit grünem Akzentstreifen, orangefarbenem RSS-Icon, `Webseite ansehen` + `RSS abonnieren` sowie `Soziale Netzwerke`-Karte (aus ACP `social_links` / `social_labels`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Controllers/SiteController.php` *(`rss()` liefert bei `view=list` zusätzlich `web_url` je Feed sowie aufbereitete, URL-sanitisierte `socialItems` inkl. benutzerdefinierter ACP-Labels)*
- `upload_files/themes/default/views/site/rss_list.php` *(1:1 Hero, Einleitungstext, 2-Spalten-Feed-Karten mit `Webseite ansehen` & `RSS abonnieren` sowie `Soziale Netzwerke`-Box)*
- `upload_files/themes/mynextgaming/views/layout.php` *(Footer-Fallback-Link `RSS` verweist auf `index.php?route=rss&view=list`)*
- `upload_files/assets/css/base.css` *(`.mnc-rss-*`-Styles für 2-Spalten-Feed-Karten, Pill-Buttons & Soziale-Netzwerke-Pills)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 137 für 1:1 RSS-FEEDS inkl. Feed-Karten & Soziale Netzwerke)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **137/137 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 729,1 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.042,9 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien hochgeladen und live verifiziert (`DEPLOY172=OK`, `RSS=200 HERO=True GRID=True SUB=True`, `RSS_XML=200 HAS_RSS=True`).




---

## Schritt 173 – 26.12.2026: 1:1 Feinschliff Sitemap (`site/sitemap.php`) nach Screenshot `09-45-42`

### Ziel
Optische 1:1-Angleichung der Sitemap auf `http://mynextcms.de/sitemap` an `mynextgaming.de` (Screenshot `09-45-42`): gleich hohe Karten je Zeile (`align-items: stretch`), feine Zeilen-Trennlinien + luftige Abstände in `Allgemeine Bereiche`, `Community & Clan` & `Forum`, grüne Top-Akzentlinie an den Inhalts-/Forum-Karten (`has-accent`) sowie fette Hauptkategorien mit eingerückten Einträgen darunter auch bei flachen Kategorien ohne Unterkategorien.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/SiteController.php` *(`sitemapHtml()` liefert bis zu 12 veröffentlichte Einträge je Kategorie für flache Kategorien ohne Unterkategorien)*
- `upload_files/themes/default/views/site/sitemap.php` *(Karten mit `has-accent`, Listen mit `is-divided`, fette Hauptkategorien mit eingerückten Unterkategorien/Einträgen & flache getrennte Forenliste)*
- `upload_files/assets/css/base.css` *(`.mnc-sm-grid` mit `align-items: stretch`, `.mnc-sm-card.has-accent`, `.mnc-sm-list.is-divided` & `.mnc-sm-tree`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **137/137 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 729,5 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.043,2 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen und live verifiziert (`DEPLOY173=OK`, `SITEMAP=200 ACCENT=True DIV=True SUBLIST=True`).




---

## Schritt 174 – 26.12.2026: Fix – Grüne Top-Linie einheitlich auf allen Sitemap-Karten inkl. „Allgemeine Bereiche“ & „Community & Clan“

### Ziel
Behebung des gemeldeten optischen Unterschieds (Screenshot `09-49-51`): Auch die beiden oberen Sitemap-Karten **Allgemeine Bereiche** und **Community & Clan** erhalten nun die einheitliche 2px grüne Top-Akzentlinie wie alle übrigen Karten.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/themes/default/views/site/sitemap.php` *(Klasse `has-accent` auf allen Sitemap-Karten inkl. `Allgemeine Bereiche` & `Community & Clan`)*
- `upload_files/assets/css/base.css` *(`border-top: 2px solid var(--mnc-accent, var(--mnc-primary))` direkt auf `.mnc-sm-card`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **137/137 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 729,4 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.043,2 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen und live verifiziert (`DEPLOY174=OK`, `ACCENT_COUNT=7`).




---

## Schritt 175 – 26.12.2026: Frontend Block 7 vollständig abgeschlossen – 1:1 Portalsuche (`site/search.php`), Hilfe & BBCodes (`site/help.php`), Seite weiterempfehlen (`site/suggest.php`) & Fehler-/Wartungsseiten (`errors/{error,maintenance}.php`)

### Ziel
Abschluss der letzten 4 Ansichten von **Frontend Block 7 – Service & Info** im einheitlichen 1:1-Smaragd-Design, womit **das gesamte Grundpaket-CMS (ACP 10/10 + alle 7 Frontend-Blöcke 1–7)** zu 100 % 1:1 umgesetzt und live ist.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Controllers/SiteController.php` *(`search()` erweitert um `scope`-Filter (`all`/`contents`/`forum`/`members`) & `totalHits`; `suggest()` ergänzt um lokales 6-Zeichen-GD-Captcha (`generateCodeChallenge(6)`))*
- `upload_files/themes/default/views/site/search.php` *(Service-Hero `SERVICE · PORTALSUCHE` + Treffer-Pill/Forensuche/Sitemap, Suchkarte mit Bereichs-Pills & getrennte Ergebniskarten mit grüner Top-Linie für Inhalte, Forenthemen & Mitglieder)*
- `upload_files/themes/default/views/site/help.php` *(Service-Hero `HILFE · FORMATIERUNG & FORENRÄNGE`, kompakte BBCode-Tabelle inkl. `[lightbox=...]`, Smilie-Chip-Raster & Forenränge-Tabelle)*
- `upload_files/themes/default/views/site/suggest.php` *(Service-Hero `SERVICE · EMPFEHLUNG`, 1:1-Kontaktformular-Stil inkl. 2-Spalten-Tabelle, lokalem 6-Zeichen-GD-Captcha mit Klick-/`↻ Neu laden` & `Empfehlung senden`/`Zurücksetzen`-Footer)*
- `upload_files/themes/default/views/errors/error.php` *(1:1-Hinweiskarte im Block-6/7-Stil mit rotem Akzent-Callout & Rücklink)*
- `upload_files/themes/default/views/errors/maintenance.php` *(1:1-Warnkarte `.mnc-reg-notice-warn` für globalen Wartungs- & Modul-Servicemodus inkl. BBCode-Hinweis)*
- `upload_files/assets/css/base.css` *(`.mnc-srch-*`, `.mnc-help-*` & `.mnc-reg-notice-warn` inkl. Hell-/Dunkel-Adaption)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 138 für Portalsuche inkl. Scope, Hilfe/BBCodes, Weiterempfehlen mit Zeichen-Captcha, 404-Fehlerkarte & 503-Wartungsmodus)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **138/138 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 732,2 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.046,0 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 7 Dateien hochgeladen und live verifiziert (`DEPLOY175=OK`, `SEARCH=200 HITS=True`, `HELP=200 TBL=True`, `SUG=200 CAP=True`).





---

## Schritt 176 – 26.12.2026: Live-Core-Testimport aus `trmqwcje_php85mynextgaming.sql` & LegacyImporter-Vollausbau (MariaDB Strict-Mode & 2-Ebenen-Kategorien)

### Ziel
Erster vollständiger Real-World-**Core-Testimport** aller echten Grundpaket-Bestandsdaten aus dem aktuellen Altportal-Dump (`trmqwcje_php85mynextgaming.sql`, Präfix `pk__`) in die Live-Testinstanz `http://mynextcms.de/` (`kqkzovjx_mynextcms`) über unser 100 % Clean-Room-Plugin `legacy-importer` – inklusive vorherigem Voll-Backup der Live-DB, Ausbau des Importers auf volle Core-Parität und Behebung realer MariaDB-Strict-Mode-Funde.

### Getroffene Architektur-Entscheidungen & Fixes
1. **Vollausbau `plugins/legacy-importer/LegacyImporter.php` & `Plugin.php` (100 % Clean-Room):**
   - Automatische Schema-Erkennung für Multi-Typ-Kategorien (`contentcat_type0..4`: `0=page`, `1=article`, `2=news`, `3=link`, `4=download`) sowie volle Abwärtskompatibilität zum bisherigen Schema (`contentcat_type`).
   - 2-Ebenen-Kategorieimport: `contenttheme` wird als Unterkategorie (`parent_id`) je gemappter Hauptkategorie angelegt und über `content_themeid` direkt mit den Inhalten verknüpft.
   - Zusätzliche Core-Module: Weblinks (`content_option=3` → `mnc_links`), FAQ-Kategorien & FAQs (`faqcat`, `faq`), Abstimmungen & Optionen (`votetheme`, `vote`), Forenränge (`forumrank`), Forenpräfixe (`forumpraefix`), Foren-Leserechte (`rrights`/`wrights`), Status/Erledigt-Flags (`forumthread_status`, `forumthread_finish`), Gästebuch (`[gbtitle]`, `gbook_activate`), Kommentare (`cont`/`gb`/`vote`) sowie vollständige Benutzerprofile & Gaming-IDs (`user_gamingids`, Geburtstag, Geschlecht, Länder-ISO, Motto, Hobbys, MD5→Argon2id-Login-Rehash).
2. **Real-World MariaDB-Strict-Mode-Fixes (im Live-Test entdeckt & behoben):**
   - `sourceTableExists()` von `SHOW TABLES LIKE ?` (bei MariaDB mit `ATTR_EMULATE_PREPARES => false` unzulässig) auf standardkonformes `information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?` umgestellt.
   - `targetColumnExists()` von doppelten Backticks befreit (`SHOW COLUMNS FROM $full`).
   - Exakte `VARCHAR`-Längenbegrenzungen an `Core\Schema` angepasst (`forum_ranks.title` 64, `forum_prefixes.label` 48, `forum_boards.description` 255, `guestbook_entries.homepage` 255, `poll_options.label` 160).
3. **Sicheres Live-Backup & Staging-Setup (`http://mynextcms.de/`):**
   - Voll-Backup der Live-Datenbank vor dem Import gespeichert unter `/home/kqkzovjx/backup_mynextcms_pre_import_20261226.sql.gz` (180.178 Bytes).
   - Dump in separate Staging-DB `kqkzovjx_mng_src` geladen (141 Tabellen; temporäre Upload- & Runner-Dateien direkt wieder gelöscht). Staging-DB bleibt vorübergehend für die anschließende AddOn-Migrationsrunde bestehen.
   - `mnc_users` (`mainadmin` #1), `mnc_config`, `mnc_roles`, `mnc_groups`, `mnc_nav_items`, `mnc_widgets` und `mnc_styles` blieben vollständig unberührt.

### Import-Ergebnis auf `http://mynextcms.de/` (Laufzeit: 35,86 s · `0` Fehler!)
- **Benutzer:** `101` (`mainadmin` + 100 Altportal-Accounts inkl. Profilfeldern, Gaming-IDs & MD5→Argon2id-Rehash)
- **Kategorien (2 Ebenen):** `113` (`23` Hauptkategorien + `90` Unterkategorien über News, Downloads, Verweise, Artikel & Seiten)
- **Inhalte:** `449` (`382` News, `57` Downloads, `9` Seiten [7 aktiv, 2 Entwürfe], `1` Artikel)
- **Verweise / Weblinks:** `22` (`mnc_links`)
- **Kommentare (Core):** `333` *(994 weitere Kommentare gehören zu AddOn-Modulen wie Galerie/Clanwars und folgen in der AddOn-Runde)*
- **FAQ:** `4` Kategorien + `20` Fragen & Antworten
- **Forum:** `35` Foren/Kategorien (inkl. übernommener Rollen-Leserechte), `12` Forenränge, `1` Präfix, `397` Themen, `3.007` Beiträge
- **Gästebuch:** `289` Einträge
- **Abstimmungen:** `3` Umfragen + `14` Antwortoptionen
- **Idempotenz-Mapping:** `4.823` Einträge in `mnc_plug_import_map`

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/plugins/legacy-importer/LegacyImporter.php`
- `upload_files/plugins/legacy-importer/Plugin.php`
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 139 für LegacyImporter Core-Vollausbau)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 732,2 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.050,2 KB) · Theme-ZIP (17 Dateien, 1.217,0 KB) · **19** Addon-ZIPs (`MyNextCMS-Addon-legacy-importer-1.0.0.zip` 14,5 KB).
- **Live-Verifikation (`http://mynextcms.de/`):** Alle 12 Kern-Übersichten (`/`, `/sitemap`, `/news`, `/articles`, `/downloads`, `/links`, `/faq`, `/forum`, `/guestbook`, `/polls`, `/members`, `/search?q=Call`) sowie öffentliche Detailseiten (`/news/449`, `/forum/board/3`, `/profile&id=2`) liefern **HTTP 200**, `0` PHP-Fehler/Warnungen in `118–341 ms`; interne Foren (z. B. Board #2) liefern korrekt **HTTP 403** für Gäste.





---

## Schritt 177 – 26.12.2026: Live-Medienübernahme (1.411 Nutzer-Bilder in `uploads/`), Bildpfad-/Quellen-/Teaser-Mapping im LegacyImporter & 1:1 News-Fußzeile (PDF/Word/Druck/Quelle)

### Ziel
Übernahme der echten Core-Nutzer-Medien (ausschließlich reine Bilddateien aus den 11 Core-Medien-Ordnern von `Z:\home\trmqwcje\public_html\php85-mynextgaming`, streng getrennt vom Clean-Room-Projekt auf dem Desktop!) direkt nach `http://mynextcms.de/uploads/`, Vollausbau von `LegacyImporter` & `Bbcode` für Alt-Bildpfade, Quellenangaben, Teaserbilder, Avatare, Fotos, Signaturbilder, Foren-Teaser, Rang-Sterne & Smilies sowie 1:1-Angleichung der News-Übersichts-Fußzeile (Screenshot `10-27-00`).

### Getroffene Änderungen
1. **Clean-Room Medien- & BBCode-Ausbau (`upload_files/plugins/legacy-importer/LegacyImporter.php`, `upload_files/app/Services/Bbcode.php`):**
   - `Bbcode::toHtml()` unterstützt nun auch `[font=10..28]...[/font]` (numerische Alt-Schriftgrößen wie `[FONT=14]`) sowie `[font=Name]...[/font]` ohne Rohtag-Reste.
   - `LegacyImporter::rewriteLegacyMedia()` & `mapLegacyMediaUrl()` wandeln Alt-HTML-`<img ... src="...">` sicher in `[img]...[/img]` um und schreiben alle lokalen Medienpfade (`content/images/`, `images/content_images/`, `images/Guestbook_Banner/`, `images/hosted/`, `images/smilies/`, `images/avatar/`, `images/photo/`, `images/usersigs/`, `images/catimages/`, `images/forumcat_teaser/`, `images/sterne/`) auf `uploads/...` um.
   - `importContents()` erkennt Bildpfade in `content_teaser` / `content_picteaser` automatisch als `teaser_image` (statt Text-Teaser!) und übernimmt `content_altdat` bei News/Artikeln/Seiten als `source_text` (`Quelle:`).
   - `importUsers()` pflegt `avatar_path`, `photo_path` & `sig_image_path` (auch schonend bei bereits vorhandenen Benutzern); `importContentCategories()` übernimmt `contentcat_symbol`; `importForumBoards()` übernimmt `forumcat_picteaser`; `importForumRanks()` trennt eingebettete `<img src="images/sterne/...">` sauber in reinen `title` + `image_path`; `importSmilies()` importiert benutzerdefinierte Smilies in `mnc_smilies`.
2. **1:1 News-Übersichten (`themes/mynextgaming/views/home.php` & `themes/default/views/content/list.php`):**
   - Exakte Angleichung an Screenshot `10-27-00` & `content/show.php`: **`Quelle:`**-Zeile mit externem Link-Icon über der Fußzeile sowie vollständige Fußzeile mit **PDF-Icon** (`&print=1&pdf=1`), **Word-Icon** (`&export=doc`), **Druckbare Version**, **News empfehlen + Mail-Icon**, **Kommentar-Zähler** und **Seitenanfang + Pfeil-Icon**.
3. **Live-Medien-Transfer (nur auf `http://mynextcms.de/uploads/`, nicht im Clean-Room-Repo!):**
   - **1.411 reine Bilddateien** (`jpg/jpeg/png/gif/webp/svg`, 193,28 MB, 0 PHP/Code/Config) nach `/home/kqkzovjx/public_html/uploads/` übertragen (`media`, `media/content_images`, `media/guestbook_banner`, `media/hosted`, `avatars`, `photos`, `signatures`, `catimages`, `catimages/forum`, `ranks`, `smilies`) und Re-Import mit `0` Fehlern ausgeführt (`233` Smilies neu importiert, `5.056` Mapping-Einträge).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Services/Bbcode.php`
- `upload_files/plugins/legacy-importer/LegacyImporter.php`
- `upload_files/themes/mynextgaming/views/home.php`
- `upload_files/themes/default/views/content/list.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 732,9 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.053,9 KB) · Theme-ZIP (17 Dateien, 1.217,7 KB) · **19** Addon-ZIPs (`MyNextCMS-Addon-legacy-importer-1.0.0.zip` 16,8 KB).
- **Live-Bild- & Funktionscheck (`http://mynextcms.de/`):**
  - `/` (`200`, 17 Bilder aus `/uploads/...` HTTP 200, `Quelle:` + PDF + Word + Druck aktiv)
  - `/news` (`200`, 32 Bilder HTTP 200, `Quelle:` + PDF + Word + Druck aktiv)
  - `/news/449` (`200`, 3 Bilder, `Quelle:` + PDF + Word + Druck)
  - `/guestbook` (`200`, 9 Banner/Smilies HTTP 200)
  - `/forum` (`200`, 10 Foren-Teaserbilder HTTP 200)
  - `/help` (`200`, 233 echte Smilies HTTP 200)





---

## Schritt 178 – 26.12.2026: Startseiten-Element `news:latest` / `news&contentid=new` (neueste News einzeln) & 1:1 Admin-Schnell-Icons in News-Kopfzeilen

### Ziel
Umsetzung des Nutzer-Wunsches (`news&contentid=new` in *Elemente der Startseite*) sowie des 1:1-Screenshots (`10-43-26`): Unterstützung für **`news:latest`** (sowie klassisches `news&contentid=new` & `content:<ID>`) als Startseiten-Element ohne extra Hero-Header, sowie Ersatz des doppelten Drucker-Icons rechts in der News-Kopfzeile durch die 1:1 Admin-Schnell-Icons (**Im ACP bearbeiten** & **Inhalt löschen**) in allen News-Übersichten.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Controllers/SiteController.php` *(Erkennung von `news:latest`, `news&contentid=new` & `content:<ID>` in `frontpage_elements`)*
- `upload_files/app/Admin/views/config/frontpage.php` *(neuer Schnell-Button `+ Neueste News (einzeln)` & Hilfetext)*
- `upload_files/themes/mynextgaming/views/home.php` *(Block `news_latest` ohne Hero/Pager + 1:1 Admin-Icons in `.mnc-news-top`)*
- `upload_files/themes/default/views/home.php` *(Block `news_latest`, 1:1 Admin-Icons in `.mnc-news-top`, `Quelle:`-Zeile & PDF/Word/Druck-Fußzeile)*
- `upload_files/themes/default/views/content/list.php` *(1:1 Admin-Icons in `.mnc-news-top`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 Dateien live ausgerollt (`DEPLOY178=OK | HOME=200 err=False | NEWS=200 err=False`).





---

## Schritt 179 – 26.12.2026: 1:1 Artikelarchiv (`/articles`) & Downloadarchiv (`/downloads`) inkl. 2-Ebenen-Kategorie-Rollup & Themen-Filter

### Ziel
Umstellung von `/articles` und `/downloads` direkt auf die 1:1-Archivansicht laut Screenshot `10-46-38` (*Artikelarchiv*): Smaragd-Hero (`CONTENT · ARTIKEL`), A–Z-Titelauswahl, Sortierung, Suche, 2-Spalten-Hauptkategorie-Karten mit Unterkategorie-Rollup (`ESL-Regelwerk (1)` inkl. geerbtem Eltern-Icon), Themen-Chips bei gewählter Kategorie, Sammel-Balken & 2-Spalten-Übersicht (`Artikel » Übersicht`).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/SiteController.php` *(neue wiederverwendbare `renderArchive()` mit echtem 2-Ebenen-Kategorie-Rollup `parent_id`, geerbtem Eltern-Kategoriebild & Themen-Filter `$activeSubCats`)*
- `upload_files/app/Controllers/ContentController.php` *(`articles()` & `downloads()` nutzen ohne `&id`/`&slug` direkt `SiteController::renderArchive()`)*
- `upload_files/themes/default/views/site/archive.php` *(1:1 Kicker `CONTENT · ARTIKEL`/`DOWNLOADS`/`NEWS`, Singular/Plural `1 Eintrag`, `baseRoute`-Unterstützung, Themen-Chips & Monatsleiste nur bei News/Alle)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien live ausgerollt und verifiziert (`/articles` HTTP 200 `catCards=1 esl(1)=True`, `/downloads` HTTP 200 `catCards=9`, `/archive?type=news` HTTP 200 `catCards=3`, `err=False`).





---

## Schritt 180 – 26.12.2026: 1:1 Newsarchiv direkt auf `/news` (kompaktes 2-Spalten-Archiv statt Volltext-Liste)

### Ziel
Umstellung von `/news` (ohne `&id`/`&slug`) auf die kompakte **1:1-Newsarchiv-Ansicht** laut Screenshot-Vergleich (`10-48-59` → `10-49-34`): Smaragd-Hero (`COMMUNITY · NEWS-ARCHIV / Newsarchiv`), A–Z-Titelauswahl, Sortierung, Suche & Kategorien-Dropdown, 2-Spalten-Hauptkategorie-Karten (`Fullmenber`, `News`, `Trials`), Sammel-Balken & kompaktes 2-Spalten-Übersichts-Grid (`News » Übersicht`, 10 Kacheln je Seite mit Thumbnail, Auszug, Aufrufzahl & `Lesen Sie mehr…`).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/ContentController.php` *(`news()` nutzt ohne `&id`/`&slug` direkt `SiteController::renderArchive($request, 'news', 'news')`)*
- `upload_files/app/Controllers/SiteController.php` *(Kategorie-Karten im Newsarchiv aktiv, solange `content_archive_cards_mode !== 'off'`)*
- `upload_files/themes/default/views/site/archive.php` *(Kicker `COMMUNITY · NEWS-ARCHIV`, Klasse `mnc-news-hero` & Ausblendung der Monatsleiste in den 1:1-Standardarchiven)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien live ausgerollt und verifiziert (`/news` HTTP 200, `catCards=3` [`Fullmenber`, `News`, `Trials`], `Insgesamt sind 382 News in 3 Kategorien`, kompaktes 2-Spalten-Grid, `err=False`).





---

## Schritt 181 – 26.12.2026: 1:1 Linkarchiv (`/links`) mit 2-Ebenen-Kategorie-Rollup (`Link (22)`), Themen-Chips, Link-Vorschaubildern & Newsflash-Bild-URL-Fix

### Ziel
Umsetzung des Screenshot-Vergleichs (`10-51-47` → `10-52-16`): 2-Ebenen-Kategorie-Rollup im **Linkarchiv** (`/links`), sodass statt 23 flacher Unterkategorien sauber die Hauptkategorie **`Link (22)`** samt Themen-Chips & allen 22 Verweisen angezeigt wird, Übernahme von `preview_image` für Weblinks im `LegacyImporter` sowie Bereinigung von `[img]`-/`[lightbox]`-/`[youtube]`-URLs in `Bbcode::toPlainText()` (sauberer **Newsflash** ohne Bildpfade im Text).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Controllers/PortalContentController.php` *(2-Ebenen-Kategorie-Rollup `parent_id`, Root-Filter inkl. Unterkategorien & `$activeSubCats` in `links()`)*
- `upload_files/themes/default/views/content/links.php` *(Themen-Chips unter dem Filter-Kasten bei aktiver Kategorie)*
- `upload_files/app/Services/Bbcode.php` *(`toPlainText()` entfernt komplette `[img]`, `[lightbox]` & `[youtube]`-Blöcke inkl. URL)*
- `upload_files/plugins/legacy-importer/LegacyImporter.php` *(`preview_image` für importierte Weblinks in `mnc_links`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Dateien live ausgerollt + Link-Vorschaubilder nachsynchronisiert (`LIVE181=OK | LINKS=200 | catCards=1 | lnkCards=20 | sum1=True | link22=True | nfLeak=False | err=False`).





---

## Schritt 182 – 26.12.2026: 1:1 News-Feinschliff – Bewertungen bei News entfernt, Admin-Icons pixelgenau ausgerichtet & `catimages` linksbündig unter der Byline

### Ziel
Umsetzung der 3 gemeldeten optischen Punkte aus Screenshot `10-56-46` (`Modern Warfare 4 – Saison 1 Reloaded`):
1. Bewertungsleiste (`.mnc-p2-rate-bar`) bei News entfernt (bleibt bei Artikeln, Downloads & Weblinks erhalten).
2. Bearbeiten- & Löschen-Icons in allen News-Kopfzeilen über `.mnc-news-admin-acts` / `.mnc-news-top-meta` exakt auf dieselbe vertikale Linie (`display: inline-flex; align-items: center; line-height: 1`) ausgerichtet.
3. Kategorie-/Teaser-Icons aus `uploads/catimages/` erscheinen nicht mehr mittig in `.mnc-news-media`, sondern 1:1 linksbündig in `.mnc-news-cat-icon` direkt unter *„Verfasst von …“*.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/themes/default/views/content/show.php`
- `upload_files/themes/mynextgaming/views/home.php`
- `upload_files/themes/default/views/home.php`
- `upload_files/themes/default/views/content/list.php`
- `upload_files/themes/mynextgaming/theme.css`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 6 Dateien live ausgerollt und verifiziert (`LIVE182=OK | NEWS449=200 | rateBar=False | leftCatIcon=True | centerMedia=False | err=False`).





---

## Schritt 183 – 26.12.2026: 1:1 Link-Banner auf `/links` (alle 22 Weblinks) & ACP „Inhalt verfassen“ um Schritt-4/4-Felder (Aufmacher-Vorlage Dropdown/Standard + Live-Vorschau + Neuen Link erstellen) erweitert

### Ziel
1. Nachsynchronisation aller **22 Weblink-Vorschaubilder** (`COD_MW_4_.2026.webp`, `battalion.jpg`, `silenthunter_online_logo.jpg`, `battlefield4.jpg`, `titanfall_logo.png` usw.) auf `http://mynextcms.de/links` inkl. 1:1-Bannergröße (`max-width: 68%`, `max-height: 220px`) wie in Screenshot `11-01-18`.
2. Ausbau von **ACP → Inhalte → Inhalt verfassen / bearbeiten** exakt nach Screenshot `11-02-40` (*Schritt 4/4*): **Aufmacher Vorlage** (`Drop Down Vorlage` mit allen Grafiken aus `uploads/catimages/` ↔ `Standard Vorlage` mit Pfad & Upload + Button *Vorlage wechseln*), **Aufmacher-Grafik Live-Vorschau** sowie **Neuen Link erstellen** (*Kategorie auswählen in der ein Link erstellt werden soll*).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/themes/default/views/content/links.php` *(1:1 große Link-Banner links neben dem Text)*
- `upload_files/app/Admin/ContentAdminController.php` *(Scan von `uploads/catimages/`, `teaser_template_mode` Dropdown/Standard & automatische Navigations-Link-Erstellung `create_nav_target`)*
- `upload_files/app/Admin/views/content/edit.php` *(1:1 Aufmacher Vorlage, Live-Vorschau, `uploads/catimages/`-Dropdown, Vorlage-wechseln-JS & Neuen Link erstellen)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `LINKS_PREVIEW_UPDATED=22` (alle Link-Banner HTTP 200 auf `/links`), `DEPLOY183B=OK`.





---

## Schritt 184 – 26.12.2026: 1:1 Artikel-Detailseite mit rechter „Artikel-Infos“-Sidebar & geerbter Eltern-Kategorie (Screenshot `11-10-03`)

### Ziel
Umstellung der **Artikel-Detailansicht** (`/articles/<id>`) exakt auf das 1:1-Layout aus Screenshot `11-10-03`: 2-Spalten-Artikelkarte (`mnc-lnk-card`) mit Breadcrumb (`Artikel » ESL-Regelwerk » …`), geerbtem Kategorie-Icon links & rechts im Titelkopf, rechter **`Artikel-Infos`**-Sidebar (*Artikel löschen*, *Artikel bearbeiten*, *Artikel empfehlen*, *Artikel einsenden*, *Kommentare*, *Browser PDF*, *PDF / Word Download* + kompaktes Bewertungs-Widget) sowie `Druckbare Version` / `Seitenanfang` in der Fußzeile.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Models/Content.php` *(`findById()` & `findBySlug()` vererben `category_image` & `root_category_title` automatisch von der Eltern-Kategorie `parent_id`)*
- `upload_files/themes/default/views/content/show.php` *(eigener 1:1-Branch `$isArticle` mit Hero-Pills `Aufrufe` / `★ Wertung` / `← Alle Artikel` / `Druckansicht` & 2-Spalten-Karte inkl. `Artikel-Infos`-Sidebar)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut (`MyNextCMS-1.0.0-Core.zip` 739,8 KB, `MyNextCMS-1.0.0.zip` 2.061,2 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien live ausgerollt und verifiziert (`LIVE184=OK | ART205=200 | infoBar=True | eslCat=True | eslImg=True | browserPdf=True | err=False`).





---

## Schritt 185 – 26.12.2026: Weblinks (`mnc_links`) direkt in ACP „Inhalte → Inhalt Übersicht“ integriert & Kontrast-Fix „+ Neu verfassen“ (Screenshot `11-12-54`)

### Ziel
Behebung des gemeldeten Verhaltens aus Screenshot `11-12-54`: Unter **ACP → Inhalte → Inhalt Übersicht** (`route=contents`) erscheinen bei Filter **`Typ: Link`** sowie **`Alle Typen`** nun nahtlos alle Weblinks aus `mnc_links` (inkl. Vorschaubild, Kategorie + Unterthema, Klicks, Bearbeiten → `route=links&edit=<id>`, Frontend-Vorschau, Löschen & Massenaktionen) statt `0 Einträge`. Zugleich wurde der Kontrast des Buttons **`+ Neu verfassen`** oben rechts im grünen Header korrigiert.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Admin/ContentAdminController.php` *(Integration von `mnc_links` über `listLinksAsContentRows()` in `index()` inkl. Suche/Filter/Sortierung/2-Ebenen-Kategorie, Einzel-Löschen & Bulk-Aktionen)*
- `upload_files/app/Admin/views/content/index.php` *(Link-Zeilen mit eigenem Bearbeiten-Link & Delete-Formular + kontrastreicher Header-Button `+ Neu verfassen` & `+ Neuen Link anlegen`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien live ausgerollt & Remote-PHP-8.5-Lint fehlerfrei (`DEPLOY185=OK`).





---

## Schritt 186 – 26.12.2026: 1:1 2-Seiten-Assistent für ACP „Inhalt verfassen / bearbeiten“ (Seite 2/2: Aufmacher Vorlage, Aufmacher-Grafik, Freigabe & Neuen Link erstellen)

### Ziel
Umbau von **ACP → Inhalte → Inhalt verfassen / bearbeiten** (`route=content-edit`) auf den gewünschten **2-Seiten-Assistenten** exakt wie im Altportal (Screenshot `11-02-40`):
- **Seite 1/2 („Inhalt verfassen – Schritt 1/2“):** Inhaltstyp, Kategorie, Titel & Autor, Thema, Text, Bilder-Upload, Quelle, Download/Link, Optionen & Zeitraum + Button **`Weiter »`**.
- **Seite 2/2 („Inhalt verfassen – Schritt 2/2“):** Eigenständige Seite exakt mit **Aufmacher Vorlage** (`Drop Down Vorlage` / `Standard Vorlage` + `Vorlage wechseln`), **Aufmacher-Grafik** (große Live-Vorschau links + `uploads/catimages/`-Dropdown oder Pfad/Upload), **Freigabe** (`Ja` / `Nein`, live synchronisiert mit Status) und **Neuen Link erstellen** (`verlinken in`) sowie der 1:1-Fußleiste (**`Abbrechen`** links | **`Zurück`** + **`Fertig`** rechts).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/app/Admin/views/content/edit.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `edit.php` live ausgerollt & Remote-PHP-8.5-Lint fehlerfrei (`DEPLOY186=OK`).





---

## Schritt 187 – 26.12.2026: Fix – ACP-Route `links-admin` für Weblink-Bearbeiten aus „Inhalt Übersicht“ (Screenshot `11-18-11`)

### Ziel
Behebung des 404-Fehlers beim Klick auf *Bearbeiten* bzw. *+ Neuen Link anlegen* in **ACP → Inhalte → Inhalt Übersicht** bei Weblinks (`route=links` → korrekte ACP-Route `route=links-admin`).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/app/Admin/views/content/index.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **139/139 bestanden** · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY187=OK`.





---

## Schritt 188 – 26.12.2026: Weblinks direkt im einheitlichen 2-Schritt-Inhaltseditor (`route=content-edit`) anlegen, bearbeiten, duplizieren & löschen

### Ziel
Umsetzung des Nutzer-Wunsches, Weblinks (`mnc_links`) im **exakt selben 2-Schritt-Bearbeitungsfenster** (`route=content-edit`) wie Artikel, News, Seiten und Downloads zu erstellen, zu bearbeiten, zu duplizieren und zu löschen – inklusive Seite 2/2 mit `Aufmacher Vorlage` (`Drop Down Vorlage` aus `uploads/catimages/` ↔ `Standard Vorlage` + Live-Vorschau), `Freigabe` (`Ja`/`Nein`) und `Neuen Link erstellen` (`verlinken in`).

### Getroffene Architektur-Entscheidungen
1. **Model `Models\Weblink` (`upload_files/app/Models/Weblink.php`):**
   - `STATUSES` um `'archived'` erweitert (`draft`, `pending`, `published`, `archived`).
   - `create()` unterstützt optionales `created_at` & `is_broken`; `update()` zusätzlich `author_name`, `created_at` & `reset_counter` (`clicks_count = 0`).
2. **Einheitlicher Controller (`upload_files/app/Admin/ContentAdminController.php`):**
   - `edit()` erkennt `kind=link` / `item_kind=link` sowie Neuanlagen mit `content_type=link`.
   - Bestehende Weblinks werden aus `mnc_links` geladen und 1:1 auf die Maske von `views/content/edit.php` gemappt (`body` ↔ `description`, `external_url` ↔ `url`, `teaser_image` ↔ `preview_image`).
   - Speichern (`create`/`update`), Duplizieren, Löschen, Klick-Zähler-Reset, Defekt-Flag sowie automatischer Navigations-Link (`create_nav_target`) arbeiten direkt auf `mnc_links`.
3. **2-Schritt-Maske & Verlinkungen (`views/content/edit.php`, `views/content/index.php`, `themes/default/views/content/links.php`):**
   - Dynamische Pflichtfeld-Umschaltung im 2-Schritt-Formular: bei Typ `Link` ist `Externe URL / Link-Ziel *` Pflichtfeld und `Beschreibung` optional; `goToStep(2)` validiert typgerecht.
   - *Bearbeiten*- und *+ Neuen Link anlegen*-Links in ACP *Inhalt Übersicht* sowie *Link bearbeiten* in der Frontend-Link-Sidebar führen nun direkt in `route=content-edit&kind=link&id=<id>` bzw. `route=content-edit&type=link` (die bisherige Route `route=links-admin` unter *Sonstiges → Weblinks* bleibt 100 % abwärtskompatibel erhalten).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Models/Weblink.php`
- `upload_files/app/Admin/ContentAdminController.php`
- `upload_files/app/Admin/views/content/edit.php`
- `upload_files/app/Admin/views/content/index.php`
- `upload_files/themes/default/views/content/links.php`
- `tests/run_tests.php` *(Test #140 für einheitliches Erstellen/Bearbeiten/Duplizieren/Löschen von Weblinks über `content-edit`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **140/140 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (246 Dateien, 744,3 KB) · `MyNextCMS-1.0.0.zip` (303 Dateien, 2.065,7 KB) · Theme-ZIP (17 Dateien, 1.218,1 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 Dateien live ausgerollt & Remote-PHP-8.5-Lint fehlerfrei (`DEPLOY188=OK`).





---

## Schritt 189 – 26.12.2026: 1:1 Aufmacher- & Kategorie-Image oben rechts in News & Artikeln (Screenshot `11-34-23`) + 1:1 ACP Schritt 2/2 (Screenshot `11-39-32`)

### Ziel
Exakte 1:1-Umsetzung der Bild-Logik für **News** & **Artikel** (Screenshot `11-34-23`) sowie des 2. Schritts im ACP-Inhaltseditor (Screenshot `11-39-32`):
1. **News & Artikel oben rechts (`.mnc-news-header-img`):**
   - Ist eine Aufmacher-Grafik (`teaser_image` via `Drop Down Vorlage` oder `Standard Vorlage`) gesetzt, erscheint genau dieses Bild oben rechts neben Titel & `Verfasst von ...`.
   - Ist **weder** `Drop Down Vorlage` **noch** `Standard Vorlage` gesetzt, erscheint an exakt derselben Stelle oben rechts automatisch das **Kategorie-Image (`category_image`, inkl. Vererbung von der Hauptkategorie `parent_id`)**.
   - Entfernung doppelter Bilder (links unter dem Datum / zentriertes Banner über dem Text / doppeltes Artikel-Icon) in Startseite, Listen und Detailansichten.
2. **ACP Schritt 2/2 (`views/content/edit.php`, 1:1 wie Screenshot `11-39-32`):**
   - `Standard Vorlage` standardmäßig aktiv mit breitem Pfad-Eingabefeld (`uploads/catimages/...`) ohne überflüssige Zusatzfelder, großes rahmenloses Vorschaubild direkt links unter `Aufmacher-Grafik:`, Umschalten per `Drop Down Vorlage` / `Standard Vorlage` + `Vorlage wechseln`, sowie grüne Buttons `Abbrechen` | `Zurück` + `Fertig` in der dunkelgrünen Fußleiste.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Models/Content.php` *(Parent-Kategorie-Image-Vererbung via `COALESCE(NULLIF(cat.teaser_image, ''), pcat.teaser_image, '')` auch in `listByType()` & `latestPublished()`)*
- `upload_files/themes/mynextgaming/views/home.php`
- `upload_files/themes/default/views/home.php`
- `upload_files/themes/default/views/content/list.php`
- `upload_files/themes/default/views/content/show.php`
- `upload_files/assets/css/base.css` *(`.mnc-news-header-img`)*
- `upload_files/app/Admin/views/content/edit.php`
- `tests/run_tests.php` *(Test #141 für Aufmacher-/Kategorie-Image-Logik oben rechts inkl. Parent-Vererbung)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **141/141 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` · `MyNextCMS-1.0.0.zip` · Theme-ZIP · **19** Addon-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 7 Produktiv-Dateien live ausgerollt & Remote-PHP-8.5-Lint fehlerfrei (`DEPLOY189=OK`).





---

## Schritt 190 – 26.12.2026: Pixelgenauer 1:1-Feinschliff für ACP Schritt 2/2 (`.mnc-step2-table`, Screenshot `11-39-32`)

### Ziel
Behebung des Spalten-Überlaufs auf Seite 2/2 von `route=content-edit` (Screenshot `11-43-37` → `11-39-32`): Die linke Spalte war mit `235px` schmaler als das `340px`-Vorschaubild, sodass das Bild in die rechte Spalte ragte.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/assets/css/acp.css` *(dedizierte `.mnc-step2-table` mit `380px` linker Spalte, `max-width: 100%` Vorschau ohne Überlauf, einheitlich weißem Tabellenhintergrund, kompaktem `165px`-Dropdown `verlinken in` & abgerundetem Eingabefeld)*
- `upload_files/app/Admin/views/content/edit.php` *(Ausblenden der doppelten weißen Kopfleiste & Schritt-Tabs auf Seite 2/2 für pixelgenaue 1:1-Darstellung wie Screenshot `11-39-32`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **141/141 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY190=OK`.





---

## Schritt 191 – 26.12.2026: 16:9 YouTube-Direktplayer (`youtube-nocookie.com`) statt 2-Klick-Hinweiskasten im BBCode (Screenshot `11-47-22`)

### Ziel
Umstellung des `[youtube]`-BBCodes vom reinen Text-Platzhalterkasten (Screenshot `11-47-22`) auf einen zentrierten, responsiven **16:9-YouTube-Player** (`https://www.youtube-nocookie.com/embed/<ID>?rel=0&modestbranding=1`, inkl. YouTube-Shorts-Support) analog zu `mynextgaming.de` – mit optionalem Config-Flag `bbcode_youtube_two_click` für Administratoren, die den 2-Klick-Schutz explizit einschalten möchten.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Services/Bbcode.php` *(`setYoutubeTwoClick(bool)` mit Standard `false` -> direkter 16:9-Player `.mnc-bb-yt-player` + `.mnc-bb-yt-frame` + `.mnc-bb-yt-bar`; optional 2-Klick-Modus)*
- `upload_files/app/Core/App.php` *(liest `bbcode_youtube_two_click` aus `mnc_config`)*
- `upload_files/assets/css/base.css` *(`.mnc-bb-yt-player`, `.mnc-bb-yt-frame` 16:9, `.mnc-bb-yt-bar`)*
- `tests/run_tests.php` *(Test #54 prüft beide YouTube-Modi)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **141/141 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY191=OK`.





---

## Schritt 192 – 26.12.2026: Inhaltstyp-Label `Statische Seite` → `Inhalt` (1:1 wie Altportal)

### Ziel
Umbenennung des zentralen Typ-Labels `Content::TYPE_LABELS['page']` von `Statische Seite` auf das gewohnte `Inhalt` (für freie Einzelseiten wie Disclaimer, Clanregeln, Teamspeak 3, Mitgliedsbeiträge etc.).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Models/Content.php` *(`'page' => 'Inhalt'`)*
- `upload_files/app/Admin/views/content/edit.php` *(Hilfetext angepasst)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **141/141 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY192=OK`.





---

## Schritt 193 – 26.12.2026: 1:1 Content-Archiv-Suchfilter (`Alle Inhaltstypen` inkl. `Defekter Inhalt`) & 2-Zeilen-Kategorieanzeige (Screenshot `120129`)

### Ziel
Angleichung des Such-/Filter-Dropdowns in **ACP → Inhalte → Inhalt Übersicht (Content Archiv)** exakt an Screenshot `120129`:
- Reihenfolge & Bezeichnung: `Alle Inhaltstypen`, `Inhalte`, `Artikel`, `News`, `Links`, `Downloads`, **`Defekter Inhalt`**.
- Echte Filterung für `type=broken` (`listBrokenAsContentRows()`): lädt alle defekt markierten Weblinks (`is_broken = 1` / offene Meldungen) sowie defekt gemeldete Downloads.
- 2-Zeilen-Anzeige in Spalte *Kategorie & Thema* (`Hauptkategorie /` darunter `Unterkategorie`, z. B. `Link / Call of Duty: Warzone`, `News / Call of Duty: Modern Warfare 4`) sowie Typ-Anzeige `Verweis` bei Weblinks.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Admin/ContentAdminController.php` *(`listBrokenAsContentRows()` + `type=broken`)*
- `upload_files/app/Admin/views/content/index.php` *(1:1 Inhaltstypen-Dropdown inkl. `Defekter Inhalt`, 2-Zeilen-Kategorie & `Verweis`-Badge)*
- `tests/run_tests.php` *(Test #142 für 1:1 Inhaltstypen-Dropdown & `Defekter Inhalt`-Filter)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY193=OK`.





---

## Schritt 194 – 26.12.2026: Vollständige Zusammenführung aller 5 Inhaltstypen (inkl. Weblinks) in einer einzigen Tabelle `mnc_contents`

### Ziel
Auf ausdrücklichen Nutzer-Wunsch vollständige Zusammenführung der bisher getrennten Weblinks (`mnc_links`) mit allen übrigen Inhaltstypen (`Inhalt`, `Artikel`, `News`, `Download`) in **eine einzige gemeinsame Tabelle `mnc_contents`**, sodass:
- alle 5 Typen dieselbe ID-Reihe, dasselbe 2-Schritt-Bearbeitungsformular, dieselben Felder (*Thema*, *Quelle*, *Gültig bis*, *Anhänge*, *URL-Slug*, *Anpinnen*) und denselben Codepfad teilen,
- der **Inhaltstyp jederzeit frei geändert werden kann** (z. B. `Link` → `Artikel` / `News` / `Download` / `Inhalt` und umgekehrt),
- bestehende Installationen (inkl. `http://mynextcms.de/`) beim Schema-Upgrade verlustfrei und idempotent migriert werden.

### Getroffene Architektur-Entscheidungen
1. **Schema & idempotente Altdaten-Migration (`upload_files/app/Core/Schema.php`):**
   - Neue Spalte `mnc_contents.is_broken` (`TINYINT(1) UNSIGNED NOT NULL DEFAULT 0`) in `CREATE TABLE` & `columnUpgrades()`.
   - `Schema::migrateLegacyLinksToContents($db)` überführt verbliebene Zeilen aus `mnc_links` verlustfrei nach `mnc_contents` (`content_type = 'link'`), hängt zugehörige `comments`, `content_ratings` und `broken_reports` (`scope = 'link'`) kollisionsfrei auf die neuen Inhalts-IDs um und leert `mnc_links`.
2. **Abwärtskompatibles Repository (`upload_files/app/Models/Weblink.php`, `Models\Content.php`):**
   - `Weblink` arbeitet jetzt transparent auf `mnc_contents WHERE content_type = 'link'` (100 % API-kompatibel zu allen Widgets, Einreichungen, Defekt-Meldungen und Frontend-Routen).
   - `Content::create()/update()/delete()/listCategoriesWithCounts()` unterstützen `is_broken` und zählen einheitlich aus `mnc_contents`.
3. **Bereinigung aller Controller, Views & Importer:**
   - `ContentAdminController.php`: ~300 Zeilen Sonderfall-Logik (`item_kind`, `_is_link`, `listLinksAsContentRows()`) entfernt; ein einziger einheitlicher Code-Pfad für alle 5 Typen inkl. `type=broken`.
   - `views/content/edit.php` & `index.php`: `content_type`-Dropdown ist jetzt auch bei bestehenden Links jederzeit frei umschaltbar; `is_broken` direkt im Editor steuerbar.
   - `DashboardController.php`, `PortalContentAdminController.php`, `PortalContentController.php`, `ProfileController.php`, `SiteController.php`, `themes/default/views/content/links.php` & `plugins/legacy-importer/LegacyImporter.php` einheitlich auf `mnc_contents` umgestellt.

### Erstellte / geänderte Dateien (14 Dateien)
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Models/Content.php`
- `upload_files/app/Models/Weblink.php`
- `upload_files/app/Admin/ContentAdminController.php`
- `upload_files/app/Admin/DashboardController.php`
- `upload_files/app/Admin/PortalContentAdminController.php`
- `upload_files/app/Admin/views/content/edit.php`
- `upload_files/app/Admin/views/content/index.php`
- `upload_files/app/Controllers/PortalContentController.php`
- `upload_files/app/Controllers/ProfileController.php`
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/themes/default/views/content/links.php`
- `upload_files/plugins/legacy-importer/LegacyImporter.php`
- `tests/run_tests.php` *(Test #140 prüft zusätzlich freien Typ-Wechsel `link` ↔ `article` & `Schema::migrateLegacyLinksToContents()`)*

### Verifikation, Release-Build & Live-Migration
- **PHP-8.5-Lint (lokal & live):** **210/210** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` · `MyNextCMS-1.0.0.zip` · Theme-ZIP · **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Live-Migration (`http://mynextcms.de/`):** Alle 13 Produktiv-Dateien ausgerollt, Spalte `mnc_contents.is_broken` angelegt, alle **22 Live-Weblinks** verlustfrei aus `mnc_links` nach `mnc_contents` migriert & `/links` live verifiziert (`DEPLOY194=OK`).





---

## Schritt 195 – 26.12.2026: Doppelten Menüpunkt „Weblinks“ aus ACP „Sonstiges“ entfernt

### Ziel
Entfernung des nun doppelten Menüpunkts **Weblinks** aus **ACP → Sonstiges** in `AdminApp.php`, nachdem alle 5 Inhaltstypen (inkl. Weblinks/Verweise) vollständig unter **ACP → Inhalte** vereint wurden (die Route `links-admin` bleibt abwärtskompatibel im Router erhalten).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/app/Core/AdminApp.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY195=OK`.





---

## Schritt 196 – 26.12.2026: Aufmacher-/Kategorie-Grafik in News & Artikeln direkt aufs News-/Artikelarchiv verlinkt

### Ziel
Verlinkung der Aufmacher-/Kategorie-Grafik oben rechts (`.mnc-news-header-img`) in allen News- und Artikelansichten direkt auf das zugehörige **Newsarchiv** (`route=news&cat=<category_id>`) bzw. **Artikelarchiv** (`route=articles&cat=<category_id>`), 1:1 wie im Altportal.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/themes/mynextgaming/views/home.php`
- `upload_files/themes/default/views/home.php`
- `upload_files/themes/default/views/content/list.php`
- `upload_files/themes/default/views/content/show.php`
- `tests/run_tests.php` *(Test #141 um Archiv-Link-Assertion erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY196=OK`.





---

## Schritt 197 – 26.12.2026: Downloads-Import-Fix (`download_file`, KB→Bytes, Streaming) & Live-Download-Sync

### Ziel
Behebung der Dateizuordnung und Größenberechnung beim Download-Import sowie Bereitstellung der Live-Download-Dateien zur direkten Kontrolle auf `http://mynextcms.de/downloads`:
- `LegacyImporter`: unterscheidet bei Downloads (`content_option = 4`) sauber zwischen echten externen URLs (`https?://...` → `external_url`) und lokalen Dateinamen (`uploads/downloads/<datei>` → `download_file`) und rechnet `content_filesize` (KB) korrekt in Bytes (`* 1024`) um.
- `ContentController::downloadFile()`: streamt größere Dateien (`> 4 MB`) im Web-Betrieb speicherschonend per `readfile()` statt komplett in den PHP-RAM zu laden.
- Live-Testinstanz (`http://mynextcms.de/`): alle **57 Downloads** in `mnc_contents` neu synchronisiert (`download_file`, `external_url`, exakte `download_size` in Bytes, `blank.gif` entfernt) + **35** echte Download-Dateien bis 16 MB (~107 MB, 0 PHP-Dateien) nach `/home/kqkzovjx/public_html/uploads/downloads/` übertragen (strikt außerhalb von Clean-Room-Repo & Release-ZIPs).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/plugins/legacy-importer/LegacyImporter.php`
- `upload_files/app/Controllers/ContentController.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy & Download-Sync (`http://mynextcms.de/`):** `DEPLOY197=OK`.





---

## Schritt 198 – 26.12.2026: 1:1 Themen-Dropdown statt großer Themen-Linkwand in News-, Artikel-, Download- & Linkarchiv (Screenshot `12-27-36`)

### Ziel
Ersetzung der großen mehrzeiligen `Themen:`-Linkwand in allen Archiven (Screenshot `12-27-36`) durch das kompakte 1:1 **Themen-Dropdown (`Alle Themen` + `Los`)** direkt unter dem Kategorie-Dropdown rechts im Filterkasten – inklusive korrekter Vorauswahl der Hauptkategorie sowie Anzeige des aktiven Themen-/Kategorienamens in der Ergebnis-Überschrift (`News » Call of Duty: Modern Warfare 4`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/themes/default/views/site/archive.php`
- `upload_files/themes/default/views/content/links.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY198=OK`.





---

## Schritt 199 – 26.12.2026: 1:1 auf-/zuklappbare „ⓘ Themen“-Schublade in allen Archiv-Kategoriekarten & Teaser-Bildpfad-Fix

### Ziel
Aktivierung des echten 1:1 **Auf-/Zuklappens beim Klick auf `ⓘ Themen`** direkt innerhalb jeder Kategorie-Karte (Newsarchiv, Artikelarchiv, Downloadarchiv & Linkarchiv) sowie Bereinigung von `[imgc]`/nackten Bildpfaden (`content/images/content_teaser/...`) in `Bbcode::toPlainText()`.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/app/Controllers/PortalContentController.php`
- `upload_files/themes/default/views/site/archive.php`
- `upload_files/themes/default/views/content/links.php`
- `upload_files/app/Services/Bbcode.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY199=OK`.





---

## Schritt 200 – 26.12.2026: 1:1 Download-Detailseite (Screenshot `12-34-54`), Download-Zähler & echte Cover-Bilder in „Bilder zu diesem Download“

### Ziel
Angleichung der Download-Detailseite (`themes/default/views/content/show.php`) exakt 1:1 an Screenshot `12-34-54` sowie Live-Synchronisation der echten Download-Zähler (`content_views` → `downloads_count`) und der Cover-/Anhang-Bilder (`uploads/media/content_teaser/<legacy_id>_*` → `mnc_attachments`):
- Breadcrumb zeigt Hauptkategorie (`Downloads » Call of Duty » Call Of Duty v.1.5 Patch`), Aufmacher-Icon links + verlinktes Kategorie-Icon rechts.
- Entfernung des überflüssigen grünen Button-Kastens im Textbereich (Download startet direkt über das Download-Icon oben rechts in `Download-Infos` und über den `Downloadserver`-Button; Checkbox-Kasten nur bei verpflichtenden Nutzungsbedingungen).
- `Download löschen` & `Download bearbeiten` mit Icons in `Download-Infos`; `Bilder zu diesem Download` zeigt ausschließlich echte Cover-/Bild-Anhänge (`mnc_attachments`) mit Lightbox statt des Kategorie-Icons.
- Fußleiste links sauber nur `Druckbare Version` + blauer linker Akzentbalken beim Downloadbedingungen-Hinweis.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/themes/default/views/content/show.php`
- `upload_files/plugins/legacy-importer/LegacyImporter.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy & Cover/Zähler-Sync (`http://mynextcms.de/`):** `DEPLOY200=OK`.





---

## Schritt 201 – 26.12.2026: 1:1 ACP „Inhalt bearbeiten / verfassen“ – Alle Bilder im Überblick, Datei oder Link (+ Download-Picker), Grösse, Optionen & TT.MM.JJJJ-Zeitraum (Screenshot `12-47-54`)

### Ziel
Angleichung der unteren Hälfte von **ACP → Inhalte → Inhalt bearbeiten / verfassen** (`views/content/edit.php`, `ContentAdminController.php`, `acp.css`) exakt 1:1 an Screenshot `12-47-54`:
- **Anzeigeart (Teaser-Bilder)** mit eigenem Button `Anzeigeart speichern`.
- **Alle Bilder im Überblick** als eigene Zeile oberhalb von *Bilder hochladen* im kompakten Zeilenlayout (Thumbnail + Dateiname + Vorschau/Löschen/`[img]`/Aufmacher) + `Alle Bilder entfernen`.
- **Datei oder Link** als breite Textarea (unterstützt sowohl lokale Dateinamen wie `hlsw_1_4_0_3_setup.exe` in `uploads/downloads/` als auch externe URLs) inkl. aufklappbarem **`Download suchen / hinzufügen`**-Picker (scannt `uploads/downloads/` mit Live-Suche, Klick übernimmt Dateiname + kByte-Größe automatisch, plus Direkt-Upload).
- **Grösse der Downloaddatei** (`kByte`), **Optionen** mit 1:1-Fußnoten (`*` / `**` / `***` / `****`) + `Freigabe` / `Zeit aktualisieren` / `Zähler zurücksetzen *` / `löschen` / `duplizieren` sowie **Gültigkeitszeitraum** in `TT MM JJJJ` `SS MM`-Feldern.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Admin/ContentAdminController.php`
- `upload_files/app/Admin/views/content/edit.php`
- `upload_files/assets/css/acp.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY201=OK`.





---

## Schritt 202 – 26.12.2026: Pixelgenauer 1:1-Feinschliff für „Alle Bilder im Überblick“ (5 freie 16px-Icons + geschlossene Kartenbox, Screenshot `12-57-46`)

### Ziel
Angleichung der Box **Alle Bilder im Überblick** in `views/content/edit.php` & `acp.css` exakt 1:1 an Screenshot `12-57-46`: geschlossene Box (oben weißer Bildbereich, direkt bündig darunter hellgrüne Fußleiste mit `Alle Bilder entfernen`) und **5 freie farbige 16px-Icons ohne Button-Rahmen** (Original ansehen, Bild löschen, Als Aufmacher übernehmen, `[img]` einfügen, `[lightbox]` einfügen) inkl. `closest()`-Fix für Klicks auf SVG-Kindelemente.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Admin/views/content/edit.php`
- `upload_files/assets/css/acp.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY202=OK`.





---

## Schritt 203 – 26.12.2026: Fix – Horizontale 1-Zeilen-Ausrichtung in „Alle Bilder im Überblick“ (`.mnc-upload-item` `flex-direction: column`-Konflikt entfernt)

### Ziel
Behebung des CSS-Konflikts durch die verbliebene Alt-Klasse `.mnc-upload-item` (`flex-direction: column` & `img { width: 100%; height: 92px }`), die Thumbnail, Dateiname und 5 Icons in `Alle Bilder im Überblick` untereinander statt nebeneinander anordnete.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Admin/views/content/edit.php` *(`.mnc-upload-item` von `.mnc-img-row` entfernt; JS-Selektoren auf `[data-att-id]` umgestellt)*
- `upload_files/assets/css/acp.css` *(`.mnc-img-row` explizit `flex-direction: row; flex-wrap: nowrap;`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY203=OK`.





---

## Schritt 204 – 26.12.2026: Bildvorschau / Lightbox im Frontend & ACP zuverlässig schließbar (`× Schließen`, Klick & ESC, `z-index: 10000`)

### Ziel
Behebung des Problems, dass die Bildvorschau (Lightbox) im Frontend und ACP nicht offensichtlich/zuverlässig geschlossen werden konnte:
- `.mnc-lightbox` auf `z-index: 10000` angehoben und deutlich sichtbaren **`× Schließen`**-Button (`z-index: 10002`) oben rechts ergänzt.
- Schließen funktioniert jetzt jederzeit über **`× Schließen`**, **Klick überall (Hintergrund oder Bild)** und **`ESC`**.
- Auch im ACP (`views/content/edit.php`) öffnet der Klick auf das Bild oder die Lupe nun direkt diese schließbare Vorschau-Lightbox statt eines neuen Browser-Tabs.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/assets/css/base.css`
- `upload_files/assets/js/app.js`
- `upload_files/app/Admin/views/content/edit.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY204=OK`.





---

## Schritt 205 – 26.12.2026: Fix – Pretty-URL-Bildpfad in ACP- & Frontend-Lightbox (`thumbImg.src` / `link.href`)

### Ziel
Behebung des 404-Bildpfads in der ACP-Vorschau-Lightbox unter Pretty URLs (`/admin/content-edit/...`): Statt des unumgeschriebenen `data-mnc-acp-preview="../uploads/..."` nutzt die Lightbox jetzt direkt die bereits von `PrettyUrls` & Browser korrekt aufgelöste URL (`thumbImg.src` bzw. `link.href`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Admin/views/content/edit.php`
- `upload_files/assets/js/app.js`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`0` Fehler) · **Testsuite:** **142/142 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY205=OK`.






---

## Schritt 206 – 26.12.2026: 1:1 Download-Nutzungsbedingungen-Zwischenseite (`DOWNLOADS · NUTZUNGSBEDINGUNGEN`, Screenshot `13-14-18`)

### Ziel
Umsetzung der exakten 1:1-Zwischenseite **Download-Nutzungsbedingungen** beim Klick auf den Download-Button oder den Downloadserver-Link auf jeder Download-Detailseite (laut Nutzer-Screenshot `13-14-18`):
- Klick auf das große **Download-Icon** (`.mnc-lnk-go-badge`) oder den **Downloadserver**-Button öffnet `GET index.php?route=download-file&id=<id>`.
- Smaragd-Hero mit Kicker `DOWNLOADS · NUTZUNGSBEDINGUNGEN`, Download-Titel als `<h1>` und rechtem Pill-Button `← Zur Beschreibung`.
- Weiße Inhaltskarte mit umrandeter Hinweisbox (`download_terms_text`, Standardtext: *„Mit dem Herunterladen bestätige ich, dass die bereitgestellten Dateien ausschließlich privat und auf eigene Verantwortung genutzt werden.“*), Pflicht-Checkbox `Ich habe die Downloadbedingungen gelesen und akzeptiere sie.`, grünem Primary-Button `Akzeptieren & Download starten` (POST mit CSRF-Schutz & Download-Zähler +1) sowie `Zurück zur Beschreibung`.
- Alte Inline-Box `.mnc-p2-dl-box` im Download-Beschreibungstext entfernt; `download_require_terms = 1` auf `http://mynextcms.de/` aktiviert (jederzeit im ACP unter *Konfiguration → Downloads* schaltbar).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/themes/default/views/content/download_terms.php` *(neu – 1:1 Nutzungsbedingungen-Zwischenseite)*
- `upload_files/app/Controllers/ContentController.php` *(`downloadFile()` rendert bei `GET` + aktiven Bedingungen `content/download_terms`)*
- `upload_files/themes/default/views/content/show.php` *(Inline-Box entfernt; beide Download-Buttons verlinken bei aktiven Bedingungen auf `index.php?route=download-file&id=...`)*
- `tests/run_tests.php` *(erweitert auf 143 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **143/143 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (247 Dateien, 751,0 KB) · `MyNextCMS-1.0.0.zip` (304 Dateien, 2.072,8 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `download_require_terms = 1` aktiviert und direkt gegen Live-MariaDB für Download `#276` verifiziert (`DEPLOY206=OK`).






---

## Schritt 207 – 26.12.2026: 1:1 Smilie-Abgleich (DB-Smilies im BBCode-Editor, 15 Direkt vs. 218 Pop-Up, Originalgröße & `:code::code:`-Parser)

### Ziel
Vollständiger 1:1-Abgleich aller Smilies zwischen Altportal (`pk__smilies`) und MyNextCMS (`mnc_smilies`) inkl. Live-Anbindung an den BBCode-Editor:
- **1:1 Aufteilung `Direkt` vs. `Pop-Up`:** Live-Abgleich von `smilie_option` aus `pk__smilies` in `mnc_config.smilies_popup_ids` (**15 Direkt-Smilies** neben dem Eingabefeld, **218 Pop-Up-Smilies** unter *Mehr Smilies*, exakt nach Original-Sortierung; auch im `LegacyImporter` direkt beim Import integriert).
- **Echte DB-Smilies im BBCode-Editor (`editor.js` + `App::editorSmiliesJson()`):** Statt fest verdrahteter Unicode-Emojis zeigt der Editor im Frontend und ACP nun automatisch alle aktiven Datenbank-Smilies als echte Bilder (15 Direkt-Smilies + aufklappbares, scrollbares *Mehr Smilies*-Panel mit Live-Suchfeld & echten Bildern in der Live-Vorschau; Emoji-Fallback bleibt bei leerer DB erhalten).
- **Originalgröße statt Zwangs-Stauchung (`ForumExtras::exportForBbcode()`, `base.css`):** Starres Inline-`height:1.25em` entfernt; `.mnc-smilie-img` rendert Smilies in ihrer echten Größe (mit sauberem Limit `max-width: 120px; max-height: 80px`).
- **Robusteres Smilie-Parsing (`Bbcode::replaceSmiliesSafe()`):** Längere Codes werden zuerst geprüft; Doppelpunkt-Smilies (`:lachend::ärgerlich:`) funktionieren jetzt auch ohne Leerzeichen direkt hintereinander, während kurze Satzzeichen-Smilies (`:)`, `:P`) weiterhin Wortgrenzen einhalten (Uhrzeiten wie `12:30` bleiben unberührt).

### Erstellte / geänderte Dateien (11 Dateien)
- `upload_files/app/Models/ForumExtras.php` *(`exportForBbcode()` ohne Inline-Stauchung, neues `exportForEditor()`)*
- `upload_files/app/Services/Bbcode.php` *(verbessertes `replaceSmiliesSafe()` mit Längen-Sortierung & `strtr()` für `:code:`-Smilies)*
- `upload_files/app/Core/App.php` *(`editorSmiliesJson()`)*
- `upload_files/themes/default/views/layout.php`, `upload_files/themes/mynextgaming/views/layout.php`, `upload_files/app/Admin/views/layout.php` *(`window.MNC_SMILIES` vor `editor.js`)*
- `upload_files/assets/js/editor.js` *(dynamische DB-Smilies, automatische Root-URL-Erkennung für Pretty URLs/ACP, Suchfilter im Mehr-Panel & echte Bild-Vorschau)*
- `upload_files/assets/css/base.css` *(`.mnc-smilie-img`, `.mnc-ed-smilie img`, `.mnc-ed-smilie-search` & Scroll-Panel)*
- `upload_files/themes/default/views/site/help.php` *(YouTube-Hinweis aktualisiert)*
- `upload_files/plugins/legacy-importer/LegacyImporter.php` *(`smilie_option = 0` → `smilies_popup_ids`)*
- `tests/run_tests.php` *(erweitert auf 144 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **144/144 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (247 Dateien, 752,7 KB) · `MyNextCMS-1.0.0.zip` (304 Dateien, 2.074,7 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY207=OK DIRECT=15 POPUP=218 ED_PRIMARY=15 ED_EXTRA=218` (233/233 Bilddateien vorhanden, 0 defekte Bilder).






---

## Schritt 208 – 26.12.2026: 1:1 Forenübersicht, rekursive Unterforen-Aggregation, Unterforen-Tabelle in `board.php`, Moderatoren & Online-Rekord (Screenshot `13-31-49`)

### Ziel
Vollständiger 1:1-Abgleich der Forenübersicht und verschachtelter Unterforen laut Nutzer-Screenshot `13-31-49`:
- **Rekursive Unterforen-Aggregation (`Forum::getBoardTree()`, `listSubBoards()`, `countVisibleBoards()`, `getBoardAncestors()`):**
  - Container-Foren wie **Spiele** (7 Spiel-Unterforen + 6 *Tactik Center*-Unterforen) und **Server/Teamspeak/Clankasse** (*Clankasse*) summieren Themen, Beiträge, den jeweils neuesten Beitrag und den Ungelesen-Status nun rekursiv über alle sichtbaren Unterforen.
  - Die Statuszeile zählt alle sichtbaren Foren inkl. Unterforen (`countVisibleBoards()`).
  - Das `Gehe zu:`-Schnellsprung-Dropdown listet alle Unterforen sauber eingerückt auf.
- **Unterforen-Ansicht & mehrstufiger Breadcrumb in `forum/board.php`:**
  - Klick auf Foren mit Unterforen (z. B. *Spiele* oder *COD MW*) zeigt eine eigene 1:1-**Unterforen-Karte** (inkl. Ordner-Icon, Board-Teaser-Bild, Moderatoren, letztem Beitrag & Aktivität) sowie den vollständigen Breadcrumb (`Forenübersicht » Clan » Spiele » COD MW » Tactik Center COD4`).
- **Moderatoren-Abgleich (`LegacyImporter.php` + Live-Sync):** `forumcat_mods` (`-1-68-11-` → `Jockel`, `kumite`, `MiTo`) wird jetzt in `settings_json.moderator_ids` importiert und für alle Live-Foren abgeglichen.
- **1:1 Optik (`index.php`, `_header.php`, `_footer_stats.php`):** Kicker `COMMUNITY · FORUM`, schlichte Breadcrumb-Leiste, kompaktes `ⓘ Forenregeln`, `Online seit: HH:i` aus Session-Startzeit, `Bedankomat-Topliste`-Link (bei aktivem Plugin), Online-Rekord-Zeile im Foren-Footer und `Aktive Themen der letzten 24 Stunden | Foren-Topuser`.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/app/Models/Forum.php` *(rekursive Aggregation, `countVisibleBoards()`, `listSubBoards()`, `getBoardAncestors()`)*
- `upload_files/app/Controllers/ForumController.php` *(Subboards, Ancestors, Online-Rekord, Session-Startzeit & Unterforen-Ungelesen-Prüfung)*
- `upload_files/themes/default/views/forum/index.php` *(1:1 Kicker, Breadcrumb, `Forenregeln`, rekursives `Gehe zu:`)*
- `upload_files/themes/default/views/forum/board.php` *(Unterforen-Tabelle, mehrstufiger Breadcrumb, rekursives `Gehe zu:`)*
- `upload_files/themes/default/views/forum/_header.php` & `_footer_stats.php` *(Session-Startzeit, `Bedankomat-Topliste`, Online-Rekord, `|`-Trenner)*
- `upload_files/plugins/legacy-importer/LegacyImporter.php` *(Import von `forumcat_mods` in `settings_json.moderator_ids`)*
- `tests/run_tests.php` *(erweitert auf 145 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **145/145 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (247 Dateien, 755,4 KB) · `MyNextCMS-1.0.0.zip` (304 Dateien, 2.077,7 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 7 Dateien hochgeladen, Moderatoren für alle Live-Foren aus `pk__forumcat` abgeglichen und `/forum` + `/forum-board?id=24` (*Spiele*) live verifiziert (`DEPLOY208=OK`).






---

## Schritt 209 – 26.12.2026: Benutzernamen-Validierung für Leerzeichen & Clan-Tags im ACP & bei Registrierung gelockert (`Sergeant Rex`, `[TeDu] @chill?s` etc.)

### Ziel
Behebung des Speicherfehlers im ACP (*Benutzer bearbeiten*, z. B. `Sergeant Rex`) und bei der Registrierung für Benutzernamen mit Leerzeichen oder typischen Gaming-/Clan-Sonderzeichen (`[ ]`, `|`, `*`, `=`, `~`, `^`, `?`):
- Statt der zu strengen Whitelist `/^[\p{L}\p{N}_\-\.@]{3,80}$/u` prüfen `UsersController::edit()` (2–80 Zeichen) und `Auth::register()` (konfigurierbare Länge `$minNameLen`–`$maxNameLen`) nun sauber gegen Steuerzeichen, Zeilenumbrüche und XSS-relevante HTML-Zeichen (`<`, `>`, `"`, `'`, `\`).
- Alle **101/101** importierten Live-Benutzerkonten (inkl. der 12 vorher blockierten Konten wie `Sergeant Rex`, `[TeDu] @chill?s`, `mNG | Bot`, `*bM.T0T0~ ?`) lassen sich nun fehlerfrei bearbeiten und speichern.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Admin/UsersController.php` *(Benutzernamen-Prüfung für Leerzeichen & Clan-Tags gelockert, Steuer-/HTML-Zeichen weiterhin blockiert)*
- `upload_files/app/Core/Auth.php` *(gleiche sichere Prüfung bei der Neuregistrierung)*
- `upload_files/app/Admin/views/users/edit.php` *(`minlength="2"`)*
- `tests/run_tests.php` *(erweitert auf 146 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **146/146 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY209=OK TOTAL_USERS=101 INVALID=0`.






---

## Schritt 210 – 26.12.2026: Doppelte „Gesperrt“-/„Zu“-Badges in Foren- & Themenlisten entfernt (Screenshot `13-42-13`)

### Ziel
Entfernen der redundanten gelben Text-Badges (`🔒 Gesperrt` bzw. `🔒 Zu`) neben Foren- und Thementiteln in der Forenübersicht, Unterforen-Tabelle und Themenliste, da das linke Schloss-Ordner- bzw. Schloss-Themen-Icon (`forum-folder-locked` / `forum-topic-locked`) den gesperrten Zustand bereits 1:1 eindeutig anzeigt.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/themes/default/views/forum/index.php` *(gelbes `Gesperrt`-Badge entfernt)*
- `upload_files/themes/default/views/forum/board.php` *(gelbes `Gesperrt`-Badge bei Unterforen & `Zu`-Badge bei Themen entfernt)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **146/146 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY210=OK`.






---

## Schritt 211 – 26.12.2026: 1:1 Forenübersicht-Styling (rahmenlose Foren-Icons, dunkelgrüne Kategorie-Header, kompakte einzeilige „Letzter Beitrag“-Spalte, Screenshot `13-51-03`)

### Ziel
Angleichung der visuellen Details der Forenübersicht (`base.css`, `index.php`, `board.php`, `_header.php`) 1:1 an Screenshot `13-51-03`:
- **Rahmenlose Foren-Icons (`.mnc-f3-board-img`):** grauen Kasten/Rahmen/Padding entfernt (`32×32px` frei neben dem Ordner-Icon).
- **Kategorie-Header & Tabellenkopf:** dunkelgrüne Kategorie-Titel und -Statistiken, dezente 1px-Trennlinie statt 2px-Strich, hellgrüner Tabellenkopf (`Foren | Letzter Beitrag | Aktivität`) und kompaktere Zeilenhöhe (`padding: 6px 9px`).
- **Einzeilige `Letzter Beitrag`-Spalte:** sauber auf 26 Zeichen + `…` gekürzt (mit vollem Titel im `title`-Tooltip), kompaktes `arrow-right`-Icon und einzeiliges `von Name TT.MM.JJJJ - HH:MM` ohne Umbruch.
- **Statuszeile (`_header.php`):** `✓ Alle als gelesen markieren` wird nur eingeblendet, wenn tatsächlich ungelesene Beiträge vorhanden sind.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/views/forum/index.php`
- `upload_files/themes/default/views/forum/board.php`
- `upload_files/themes/default/views/forum/_header.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **146/146 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY211=OK`.






---

## Schritt 212 – 26.12.2026: 1:1 Hauptkategoriefelder der Forenübersicht (`border-top: 2.5px` grün, 44px Verlauf-Kopf, weißer Schatten-Toggle & Zebra-Zeilen, Screenshot `13-51-03`)

### Ziel
Pixelgenaue 1:1-Umsetzung der **Hauptkategoriefelder** (`Chefetage`, `Clan`, `Plauderecke`, `Archiv`) aus dem Detail-Zoom von Screenshot `13-51-03`:
- Kräftige **grüne Oberkante** (`border-top: 2.5px solid var(--mnc-primary)`) über jeder Kategorie-Karte (statt unter der Kopfzeile).
- 44px hoher satt-hellgrüner Kategorie-Kopf (`linear-gradient(180deg, #e7f4ea 0%, #cde6d3 100%)`), dunkelgrüne Überschrift & Statistik (`#14532d`), weißer 22×22px-Klappbutton mit Schatten.
- Hellgrüner Tabellenkopf (`Foren | Letzter Beitrag | Aktivität`), sanfte Zebra-Zeilenfärbung und vollständige Dunkelmodus-Abstimmung.

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **Testsuite:** **146/146 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY212=OK`.






---

## Schritt 213 – 26.12.2026: Hauptkategoriefelder & Hinweise rundum abgerundet (alle 4 Ecken rund + 5px Abstand zur Forentabelle)

### Ziel
Umsetzung des exakten 1:1-Kartenaufbaus aus Screenshot `13-51-03`: `.mnc-f3-cat-head` und `.mnc-f3-notice-head` als eigenständige, **oben und unten rundum abgerundete** Balken (`border-radius: 7px`, `margin-bottom: 5px`) getrennt von der darunterliegenden abgerundeten Forentabelle (`.mnc-f3-cat-body`) bzw. Regelkarte (`.mnc-f3-notice-row`).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **Testsuite:** **146/146 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY213=OK`.






---

## Schritt 214 – 26.12.2026: Aufmachergrafik in News, Artikeln & Downloads verlinkt auf das gesamte Archiv (alle Einträge statt Unterthema)

### Ziel
Behebung des zu engen Kategorie-Filters beim Klick auf die Aufmachergrafik (`.mnc-news-header-img`): Statt auf `index.php?route=news&cat=<subId>` (was z. B. bei *Modern Warfare 4* nur 3 Einträge statt aller News anzeigte), verlinkt die Aufmachergrafik in News, Artikeln und Downloads jetzt direkt auf das vollständige Archiv (`index.php?route=news` / `articles` / `downloads`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/themes/mynextgaming/views/home.php`
- `upload_files/themes/default/views/home.php`
- `upload_files/themes/default/views/content/show.php`
- `upload_files/themes/default/views/content/list.php`
- `tests/run_tests.php` *(Test #141 angepasst)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **146/146 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY214=OK` · **Download-Dateien-Upload abgeschlossen:** alle **55/55** lokalen Download-Dateien (~3,3 GB) erfolgreich auf den Live-Server übertragen und Dateigrößen synchronisiert (`ALL_DL_SYNC_OK on_disk=55/55`).






---

## Schritt 215 – 26.12.2026: 1:1 Foren-Kopfkarte (Toolbar + Statuszeile + Breadcrumb als geschlossene 3-Zonen-Box & Hero-Feinschliff, Screenshot `14-11-09`)

### Ziel
Angleichung des oberen Foren-Kopfbereichs exakt 1:1 an Screenshot `14-11-09`:
- **Geschlossene 3-Zonen-Kopfkarte:** Quick-Nav-Pill-Leiste (`.mnc-f3-toolbar`, hellgrüner Verlauf oben mit `8px` oberen Rundungen), Status- & Meta-Zeile (`.mnc-f3-statusrow`, reinweißer Mittelteil mit normaler Schrift & `·`-getrennten Links) und Breadcrumb-Leiste (`.mnc-f3-crumb`, hellgrüner Abschlussstreifen mit `8px` unteren Rundungen) sitzen jetzt nahtlos ohne Zwischenlücken in einem geschlossenen Rahmen (inkl. Dunkelmodus).
- **Hero-Feinschliff (`.mnc-f3-hero`):** `10px` Radius, `14px 16px` Innenabstand, grüne 3px-Unterkante (`#269c46`) und etwas größere Pill-Buttons.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/views/forum/_header.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **146/146 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY215=OK`.






---

## Schritt 216 – 26.12.2026: 1:1 Forenübersicht Komplett-Abgleich unten („Gehe zu“ + weiße Statistik-Karte als geschlossene Box, eingerücktes „Foren“, freie Ordner-Legende)

### Ziel
Vollständiger Pixel-für-Pixel-Abgleich des unteren Forenübersichts-Bereichs anhand des 100%-Zooms von Screenshot `13-51-03`:
- **Geschlossene untere Statistik-Karte (`.mnc-f3-jump` + `.mnc-f3-footstats`):** Hellgrüner `Gehe zu:`-Kopf (oben 8px rund) sitzt nahtlos über dem reinweißen Statistik-Block (unten 8px rund) mit `Wer war heute schon online? (X)`, `·`-getrennter Rollen-Legende und abgesetzter Fußzeile `Aktive Themen der letzten 24 Stunden | Foren-Topuser`.
- **Freie Ordner-Legende (`.mnc-f3-icon-legend`):** Rahmen & Kasten entfernt; 24px-Ordner-Icons mit fetter Beschriftung direkt zentriert darunter.
- **Tabellenkopf-Einrückung:** `Foren`-Spaltenüberschrift auf `padding-left: 44px` exakt über den Forentiteln ausgerichtet.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/views/forum/_footer_stats.php`
- `upload_files/themes/default/views/forum/index.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **146/146 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY216=OK`.






---

## Schritt 217 – 26.12.2026: Exakter RGB-Hex-Farbabgleich der Forenübersicht & rahmenlose „Forenregeln“-Zeile

### Ziel
Direktes Ausmessen aller RGB-Hex-Werte aus den Screenshots `13-51-03` & `14-11-09` und 1:1-Übertragung in `base.css`:
- Foren-Zeilen einheitlich `#F0F5F2` (Hover `#E6F2E9`), Statuszeile / `Forenregeln` / Statistik-Box `#FAFCFA`, **Rahmen um `Forenregeln` entfernt** (`border: 0`).
- Exakte Verlaufswerte: Hero `#1E552D` + `#2B8A3E`, Toolbar `#E3F1E7 → #D4E7D9`, Breadcrumb `#E5F2E9 → #D5E8DA`, Regeln-Kopf `#E6F3EA → #D5E7DA`, Kategorie-Kopf `#E3F1E7 → #D6E9DC` + `border-top: 3px solid #2B8A3E`, Tabellenkopf `#E6F2E9 → #D6E8DA`, `Gehe zu:` `#E6F2E9 → #D3DFD7` (inkl. voller Dunkelmodus-Abstimmung).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **Release-ZIPs** neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY217=OK`.






---

## Schritt 218 – 26.12.2026: Exakte Seiten-Footer-Maße (132px + grüne Oberkante) & feinere 1:1 Foren-Proportionen

### Ziel
Vermessung des Seiten-Footers (`132px` reale Höhe, `#226D31` grüne Oberkante, `30px` Abstand vor Meta-Zeile) sowie Verfeinerung sämtlicher Schriftgrößen, Paddings und Radien im Forum (`10.5px–12.5px`, `36px` Kategorie-Köpfe, feinere Pill-Buttons, `Gehe zu:` & 20px-Ordner-Legende) auf das exakte `mynextgaming.de`-Feinmaß.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/themes/mynextgaming/theme.css` *(Seiten-Footer `min-height: 132px`, `border-top: 2px solid #226d31`, `padding: 24px 16px 22px`, `30px` Abstand vor Meta-Zeile)*
- `upload_files/assets/css/base.css` *(feinere 1:1 Foren-Proportionen für Hero, Toolbar, Status, Breadcrumb, Kategorien, Tabellen, `Gehe zu:` & Foren-Footer)*
- `upload_files/themes/default/views/forum/index.php` *(20px Ordner-Legende)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **211/211** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **146/146 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY218=OK`.






---

## Schritt 219 – 26.12.2026: Kompaktere Footer-/Foren-Höhen & leichtere 1:1 Schriftstärken (kein Extra-Bold 800, kein langgezogener Footer)

### Ziel
Feinschliff für den direkten Tab-Vergleich zwischen `mynextgaming.de` und `mynextcms.de`:
- **Seiten-Footer (`theme.css`):** Künstliche `min-height: 132px` und `30px` Lücke entfernt (`padding: 15px 14px 14px`, `margin-bottom: 16px`, `font-weight: 600`), grüne `2px`-Oberkante erhalten.
- **Forenübersicht & Foren-Footer (`base.css`):** Alle `font-weight: 800` auf `700`/`600` reduziert, Aktivitätszahlen auf `500` statt dick, Zeilen-Padding (`4px 10px`), Kategorie-Kopf (`32px`), Toolbar/Status/Gehe-zu/Statistik kompakter und feiner abgestimmt (`gap: 8px`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/themes/mynextgaming/theme.css`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **Release-ZIPs** neu gebaut · **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY219=OK`.






---

## Schritt 220 – 27.12.2026: 1:1 News-Fußzeile (bündig ohne weißes Karten-Padding, echte PDF-1.4-Ansicht + PDF-Download statt DOC) & Startseiten-Paginierung (`Seiten (X): (1) 2 … weiter >`)

### Ziel
Vollständiger 1:1-Abgleich des unteren News-Kartenbereichs und der Startseiten-Seitenleiste anhand des direkten Screenshot-Vergleichs (`08-10-07` vs. `08-11-13`):
- **Bündige News-Aktionsleiste (`.mnc-news-card` / `.mnc-news-foot`):** Veraltetes `padding: 0.95rem; margin-bottom: 0.85rem;` auf `.mnc-news-card` in `base.css` entfernt und in beiden Themes (`mynextgaming` & `default`) explizit auf `padding: 0; margin: 0; overflow: hidden;` gesetzt, sodass Kopf- und Fußleiste nahtlos bis an die abgerundeten Kartenränder durchlaufen. Hellgrüner Verlauf (`#e8f4eb → #d4e8d9`) und fettes `Druckbare Version` (`font-weight: 700`) 1:1 angepasst.
- **Echter Zero-Dependency PDF-1.4-Export statt blauem DOC-Icon:** Neuer Clean-Room-Service `PdfExporter.php` erzeugt standardkonforme, mehrseitige A4-PDF-1.4-Dokumente (inkl. WinAnsi-Umlauten `äöüÄÖÜß€`, Wortumbruch, Quellenangabe & Fußzeile) für **Browser PDF** (`&export=pdf`, `Content-Disposition: inline`) und **PDF Download** (`&export=pdf_download`, `Content-Disposition: attachment`). Neues 3D-Glanz-SVG `file-pdf-download` (rotes PDF-Dokument mit grünem Download-Pfeil) in `Icons.php` ergänzt; alle News- & Artikel-Views aktualisiert (`&export=doc` bleibt als abwärtskompatibler Endpunkt im Controller erhalten).
- **Startseiten-Paginierung 1:1 (`Seiten (X): (1) 2 3 … 10 weiter >`):** `SiteController::home()` unterstützt jetzt `?page=N` über `contents()->listByType(...)`; neue Methode `Pagination::renderClassic()` rendert das klassische Format mit roter aktiver Seitenzahl `(<span class="mnc-page-cur">1</span>)`, `< zurück` und `weiter >` direkt unter den News-Karten (ohne störende graue Trennlinie).

### Erstellte / geänderte Dateien (13 Dateien)
- `upload_files/app/Services/PdfExporter.php` *(neu: 100 % eigenständiger PHP-8.5 PDF-1.4-Generator)*
- `upload_files/app/Services/Icons.php` *(neues SVG-Icon `file-pdf-download`)*
- `upload_files/app/Services/Pagination.php` *(neue Methode `renderClassic()`)*
- `upload_files/app/Controllers/ContentController.php` *(direkte PDF-1.4-Auslieferung inline & download für `export=pdf` / `export=pdf_download`)*
- `upload_files/app/Controllers/SiteController.php` *(paginierter Startseiten-Newsabruf inkl. `newsPaginationHtml`)*
- `upload_files/themes/mynextgaming/views/home.php`
- `upload_files/themes/default/views/home.php`
- `upload_files/themes/default/views/content/list.php`
- `upload_files/themes/default/views/content/show.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/mynextgaming/theme.css`
- `upload_files/themes/default/theme.css`
- `tests/run_tests.php` *(erweitert auf 147 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **212/212** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **147/147 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 761,9 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.084,1 KB) · Theme-ZIP `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.218,2 KB) · **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Live-Check (`http://mynextcms.de/`):** `DEPLOY220=OK` · `/` (`200`, `HAS_PDF_DL=True`, `HAS_DOC=False`, `HAS_PAGES=True`), `/?page=2` (`200`, `HAS_CUR2=True`), `/news/449?export=pdf` (`200`, `application/pdf`, `inline`, `%PDF-1.4`) & `/news/449?export=pdf_download` (`200`, `application/pdf`, `attachment`, `%PDF-1.4`) verifiziert.






---

## Schritt 221 – 27.12.2026: Echte eingebettete Bilder & Video-Vorschaubilder im PDF-1.4-Export + Auto-Print für „Druckbare Version“

### Ziel
Erweiterung des Clean-Room-PDF-Exporters und der Druckansicht nach Live-Prüfung von `/news/449`:
- **Bilder & Videos als echte PDF-Grafiken (`PdfExporter.php`):** Lokale (`uploads/`, `assets/`, `themes/` mit `realpath()`-Path-Traversal-Guard) und externe Bilder (`JPEG/PNG/GIF/WebP`, inkl. `teaser_image`) werden per GD auf max. `1000px` skaliert, auf weißem Hintergrund abgeflacht, als Baseline-JPEG (`/Subtype /Image /Filter /DCTDecode /ColorSpace /DeviceRGB`) direkt im Textfluss eingebettet und mit sauberem Seitenumbruch gerendert.
- **Eingebettete Videos (`[youtube]`, `<iframe>`, `<video>`):** YouTube-Thumbnails (`i.ytimg.com/vi/<ID>/hqdefault.jpg`) werden mit einem roten Play-Symbol-Overlay versehen (inkl. automatischer 16:9-GD-Fallback-Videokarte bei fehlendem Netzwerkzugriff) und samt lesbarem Video-Link im PDF dargestellt. 100 % PHP-8.5-deprecation-frei (kein `imagedestroy()` / `curl_close()`).
- **„Druckbare Version“ startet sofort den Drucker (`ContentController.php` & `print.php`):** Bei `?print=1` (News, Artikel, Downloads & statische Seiten) wird `autoPrint` nun standardmäßig aktiviert (`window.print()` nach `load` + `250ms` Bildlade-Puffer; optional per `&noprint=1` deaktivierbar).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Services/PdfExporter.php` *(PDF Image-XObjects, GD-Normalisierung, YouTube-Thumbnails + Play-Overlay & Fallback-Videokarte)*
- `upload_files/app/Controllers/ContentController.php` *(`autoPrint` bei `?print=1` standardmäßig aktiv)*
- `upload_files/themes/default/views/content/print.php` *(zuverlässiger `window.focus(); window.print();`-Start nach `load` + Print-CSS für Bilder & Videos)*
- `tests/run_tests.php` *(erweitert auf 148 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** **212/212** PHP-Dateien fehlerfrei (`0` Fehler) · **Testsuite:** **148/148 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 767,1 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.089,4 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Live-Check (`http://mynextcms.de/`):** `DEPLOY221=OK` · `/news/449?export=pdf` (`200`, `296.870 Bytes`, `IMAGES=3`, `PAGES=2`, `HAS_DCT=True`) & `/news/449?print=1` (`200`, `HAS_AUTOPRINT=True`) live verifiziert.






---

## Schritt 222 – 27.12.2026: Direktdruck ohne neuen Tab (`app.js`) & farbige YouTube-Vorschaubilder statt weißer `<iframe>`-Kästen in der Druckansicht (`print.php`)

### Ziel
Perfektionierung der „Druckbare Version“-Funktion anhand des Drucker-Screenshots (`083230`):
- **Direktdruck ohne neuen Tab (`assets/js/app.js`):** Klicks auf `?print=1`-Links öffnen den Browser-Druckdialog jetzt direkt über ein temporäres, verstecktes Same-Origin-`<iframe>` (`mncPrintFrame` mit `?print=1&noprint=1` & automatischem Aufräumen nach `afterprint`), sodass kein extra Druck-Tab offen bleibt. Mittelklick / direkter Aufruf von `?print=1` bleibt als Auto-Print-Fallback erhalten.
- **YouTube-Vorschaubild im Drucker (`themes/default/views/content/print.php`):** Eingebettete YouTube-Player (`.mnc-bb-yt-player`, `.mnc-bb-yt` & `<iframe>`) werden in der Druckansicht automatisch in ein echtes 16:9-`<img>`-Vorschaubild (`https://i.ytimg.com/vi/<ID>/hqdefault.jpg`) mit rotem Inline-SVG-Play-Badge und Video-URL umgewandelt – dadurch drucken Firefox/Chrome/Edge das Vorschaubild vollfarbig statt als weißen Kasten.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/assets/js/app.js` *(Direktdruck-Handler `mncPrintFrame`)*
- `upload_files/themes/default/views/content/print.php` *(YouTube-`<img>`-Vorschaubild + SVG-Play-Badge statt `<iframe>`)*
- `tests/run_tests.php` *(Test #148 um `mncPrintFrame` & Druck-Vorschaubild erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei · **148/148 bestanden** (`0` Warnungen/Deprecations) · Release-ZIPs neu gebaut.
- **Live-Deploy & Live-Check (`http://mynextcms.de/`):** `DEPLOY222=OK` · `/assets/js/app.js` (`HAS_IFRAME_PRINT=True`), `/news/448?print=1` (`200`, `HAS_YT_IMG=True`, `HAS_IFRAME=False`) & `/news/448?export=pdf` (`200`, `130.197 Bytes`, `IMAGES=3`).






---

## Schritt 223 – 27.12.2026: Login leitet direkt auf die Startseite weiter (`index.php?route=home` statt Persönlicher Bereich)

### Ziel
Umstellung der Login-Weiterleitung in `AuthController::login()`: Nach erfolgreicher Anmeldung (sowie beim Aufruf von `/login` im bereits eingeloggten Zustand) landet der Benutzer ab sofort direkt auf der **Startseite** (`index.php?route=home` / `/`) statt im Persönlichen Bereich (`account`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Controllers/AuthController.php` *(Login-Redirect auf `index.php?route=home` umgestellt)*
- `tests/run_tests.php` *(Login-Redirect-Assertion auf `index.php?route=home` angepasst)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei · **148/148 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 768,6 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.090,9 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY223=OK`.






---

## Schritt 224 – 27.12.2026: 1:1 Forum-Board-Ansicht (`Allgemeines/ Intern`) & Foren-FAQ-Hinweise (`Bildgröße`, `Bilder hochladen`, `Videos einbinden`, `Forenregeln`)

### Ziel
Vollständiger 1:1-Abgleich der Foren-Board-Ansicht anhand des Screenshot-Vergleichs (`08-38-25` vs. `08-38-52`) sowie Wiederherstellung der 4 Foren-FAQ-Hinweis-Links:
- **Foren-FAQ-Hinweise (`Schema.php`, `ForumExtras.php`, `ForumAdminController.php`, `notices.php`):** `mnc_forum_notices` um `target_url` (optionaler direkter Ziel-/FAQ-Link) und `show_on_index` (Anzeige auf Haupt-Forenübersicht vs. nur in den Boards) per `Schema::ensureUpToDate()` erweitert. In `board.php` & `index.php` werden Link-Hinweise als kompakte Einzeiler gerendert (ohne doppelte `Forenregeln`). Auf dem Live-Server wurden alle 4 Hinweise (`Bildgröße` → FAQ #1, `Bilder hochladen` → FAQ #3, `Videos einbinden` → FAQ #2, `Forenregeln` → FAQ #19) eingespielt.
- **1:1 Board-Ansicht (`board.php`, `ForumController.php`, `Forum.php`, `base.css`):**
  - Weißes Quadrat-Icon im Board-Hero entfernt (`$heroImage = ''`).
  - Klassische Seiten-Paginierung `Seiten (6): (1) 2 3 4 5 6 weiter >` (`Pagination::renderClassic()`) oben rechts & unten links; Live-Einstellung `forum_topics_per_page = 15`.
  - Doppeltes `Fixiert`-Tag neben Thementiteln entfernt, `AW / AR` leichter (`font-weight: 500`), Tabellenfläche `#F0F5F2`.
  - Untere Aktionsleiste (`.mnc-f3-board-bar`) als hellgrüner Kopf nahtlos an die weiße Statistik-Karte angedockt; 6-Punkte-Themen-Legende (`.mnc-f3-legend-grid`) rahmenlos und `hot_views`-Standard auf `100` angepasst.

### Erstellte / geänderte Dateien (10 Dateien)
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Models/ForumExtras.php`
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/app/Admin/ForumAdminController.php`
- `upload_files/app/Admin/views/forum/notices.php`
- `upload_files/themes/default/views/forum/board.php`
- `upload_files/themes/default/views/forum/index.php`
- `upload_files/assets/css/base.css`
- `tests/run_tests.php` *(erweitert auf 149 End-to-End-Tests)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 769,5 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.091,7 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Live-Check (`http://mynextcms.de/`):** `DEPLOY224=OK SYNC224=OK ALLG_ID=2 NOTICES=4` · `/forum` (`Forenregeln` aktiv, Board-only FAQs ausgeblendet) & `/forum/board/3` (`Bildgröße`, `Bilder hochladen`, `Videos einbinden`, `Forenregeln`, `100x gelesen`, kein Hero-Icon) live verifiziert.






---

## Schritt 225 – 27.12.2026: Pixel-für-Pixel-Feinschliff Forum-Board (`mnc-f3-pager-bar`, 1:1 Themen-Icons, „Zum letzten Beitrag“-Icon, geschlossene Hinweis-Liste & absteigende Rollen-Legende)

### Ziel
Pixelgenauer 1:1-Abgleich von `Allgemeines/ Intern` anhand von Screenshot `08-55-06`:
- **Hellgrüne Seiten-Leiste über der Themen-Tabelle (`.mnc-f3-pager-bar`):** Abgerundeter hellgrüner Balken (`#E6F3EA → #D5E7DA`) für `Seiten (6): (1) 2 3 4 5 6 weiter >` oben; unten frei linksbündig.
- **Geschlossene Hinweis-Liste (`.mnc-f3-notice-row`):** Reinweiße Zeilen mit feinen `#e6eee8`-Trennlinien, `16px` Abstand nach dem `(i)`-Icon und normaler Link-Schriftstärke (`font-weight: 400`).
- **1:1 Themen-Icons & `topic-lastpost` (`Icons.php`, `board.php`):** Themen-Icons links auf `16px` (`15px` in der rahmenlosen 6-Punkte-Legende) im warm-gelben/hellgrünen/orange-roten Dokument-Stil umgestellt; neues kleines `topic-lastpost`-Icon direkt rechts neben jedem Thementitel („Zum letzten Beitrag springen“); `(1)` in mehrseitigen Themen-Links fett dunkel hervorgehoben.
- **Tabellenfläche, untere `board-bar` & absteigende Rollen-Legende (`_footer_stats.php`, `base.css`):** Zeilenfläche `#F4F8F5` (Hover `#E7F3EA`), sanfte hellgrün-weiße `board-bar` (`#F5FAF6 → #E7F1EA`, `22px` kompakte Controls) nahtlos an `.mnc-f3-footstats`, Rollen-Legende absteigend (`Hauptadministrator` → `Benutzer`) ohne graue Trennpunkte.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/themes/default/views/forum/board.php`
- `upload_files/themes/default/views/forum/_footer_stats.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 770,0 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.092,2 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Live-Check (`http://mynextcms.de/`):** `DEPLOY225=OK` · `LIVE225 HAS_LASTPOST_ICO=True HAS_MAINADM_FIRST=True`.






---

## Schritt 226 – 27.12.2026: 100%-Zoom-Ausmessung Forum-Board (4-Spalten-Wechselfarben, umrahmte Hinweis-Liste, 6 Mini-Ordner-Icons, Kästchen-Icon & 8 Live-Rollenfarben)

### Ziel
Exakter 100%-Zoom-Abgleich anhand der 4 ausgeschnittenen Detail-Ausschnitte von Screenshot `08-55-06`:
- **4-Spalten-Themen-Tabelle (`board.php`, `base.css`):** Eigene schmale Icon-Spalte (`48px`), Spalte 1 & 3 (`AW / AR`) hellweiß (`#FAFCFA`), Spalte 2 (`Thema`) & Spalte 4 (`Letzter Beitrag`) sanft hellgrün (`#F0F5F2`), Hover `#E6F2E9`, voller Dunkelmodus-Support.
- **Umrahmte Hinweis-Liste (`.mnc-f3-notice-list`):** Alle Hinweis-Zeilen gemeinsam in abgerundetem `#FAFCFA`-Kasten (`border: 1px solid #d5e2d8; border-radius: 7px`) mit feinen Trennlinien (`#e7efe9`).
- **6 flache Mini-Ordner-Icons (`Icons.php`):** Einheitliche Mini-Ordner für alle 6 Themenzustände (Gelb = gelesen, Hellgrün = neu, Rot/Orange = Hot, Hellblau = Fixiert, Dunkelgrau = Geschlossen) + graues `20×18px`-Rahmenkästchen um das `topic-lastpost`-Icon rechts neben jedem Thementitel.
- **Untere `board-bar` & 8 Live-Rollenfarben:** Inline-Style am `+ Neues Thema`-Button entfernt, grüner Pill-Button + weißes `Gehe zu:`-Select + grüner `Los`-Button auf `#E5F2E9 → #D2DFD7`-Kopf nahtlos an `.mnc-f3-footstats`; Datumsformat `d.m.Y - H:i`; alle 8 Live-Rollenfarben in `mnc_roles` (`Hauptadministrator #2563EB`, `Administrator #DC2626`, `Super-Moderator #9333EA`, `Moderator #16A34A`, `VIP #06B6D4`, `Mitglied #EA580C`, `Junior-Mitglied #CA8A04`, `Benutzer #15803D`) abgeglichen.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/themes/default/views/forum/board.php`
- `upload_files/themes/default/views/forum/index.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 770,3 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.092,5 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `ROLES_COLOR_SYNC=OK` · `DEPLOY226=OK`.






---

## Schritt 227 – 27.12.2026: Direkter Live-Firefox-Side-by-Side-Abgleich für Forum-Board & Themenansicht (`Pagination`, Eigene-Beteiligung-Badge, 10-Seiten-Themenlinks & schlichte Autor-Spalte)

### Ziel
Direkter automatisierter Side-by-Side-Screenshot-Abgleich über lokalen Headless-Firefox zwischen `http://mynextcms.de/` und `https://www.mynextgaming.de/` für Forum-Board (`/forum/board/3`) und Forum-Themenansicht (`/forum/topic/382`):
- **Board-Feinschliff (`Pagination.php`, `ForumController.php`, `board.php`, `base.css`):**
  - Aktive Seitenzahl in `Pagination::renderClassic()` als `<span class="mnc-page-cur-wrap">(<span class="mnc-page-cur">1</span>)</span>` gewrappt (verhindert Flexbox-Lücken `( 1 )`).
  - Bulk-Query `userPostedMap` in `ForumController::board()` (0 N+1), sodass das Kästchen-Icon (`.mnc-f3-lastpost-ico`) rechts neben dem Thementitel 1:1 nur bei eigener Beteiligung (und nie für Gäste) erscheint.
  - Bis zu 10 Seitenlinks bei mehrseitigen Themen (`(1) 2 3 4 5 6 7 8 9 10 »`) und feinerer Außenrahmen (`#e2ece5`) um `.mnc-f3-notice-list`.
- **Themenansicht 1:1 (`ForumController.php`, `topic.php`, `base.css`):**
  - Klassische Seitenleiste auch in `ForumController::topic()` (`renderClassic`), geschlossene 2-Zonen-Box `.mnc-f3-prevnext` + `.mnc-f3-topic-subbar` (inkl. `Seiten (1): (1)` rechts).
  - Hellgrüner `Autor | Beitrag`-Kopf (`#E6F2E9 → #D6E8DA`), neutrale `74×74px`-Avatar-Silhouette (Inline-SVG statt grünem Buchstabenkasten) sowie schlichte Rollen-/Rangzeilen ohne doppelte Pill-Rahmen.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Services/Pagination.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/board.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 771,1 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.093,3 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Visuelle Verifikation (`http://mynextcms.de/`):** `DEPLOY227=OK` · frische Headless-Firefox-Screenshots von `/forum/board/3` & `/forum/topic/382` direkt gegen `mynextgaming.de` verifiziert.






---

## Schritt 228 – 27.12.2026: 1:1 Forenübersicht-Prüfung (5px Kategorie-Kopf-Abstand & fehlende SVG-Icons `arrow-right` / `arrow-up`)

### Ziel
Direkter Headless-Firefox-Side-by-Side-Live-Abgleich von `http://mynextcms.de/forum` gegen `https://www.mynextgaming.de/include.php?path=forumsdisplay` inkl. Behebung der 2 gefundenen Detail-Abweichungen:
- **Fehlende SVG-Icons (`upload_files/app/Services/Icons.php`):** `'arrow-right'` (grüner Pfeil mit kleinem goldenem Punkt für die Spalte *Letzter Beitrag*) und `'arrow-up'` (für *Seitenanfang*) ergänzt – zuvor fiel `Icons::svg('arrow-right', 12)` in `forum/index.php` still auf das blaue `file-text`-Fallback-Icon zurück.
- **Kategorie-Kopf-Abstand (`upload_files/assets/css/base.css`):** `.mnc-f3-cat-head { margin-bottom: 5px; }` sowie `.mnc-f3-cat-body { border-top: 1px solid var(--mnc-border); }` wiederhergestellt, sodass der rundum abgerundete Kategorie-Balken (z. B. `Plauderecke`) 1:1 mit 5px Luft über der Forentabelle sitzt.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 771,2 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.093,4 KB) · Theme-ZIP `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.218,2 KB) & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Visuelle Verifikation (`http://mynextcms.de/`):** `DEPLOY228=OK` · frischer Headless-Firefox-Screenshot von `/forum` (`after_idx_top.png`) direkt gegen `mynextgaming.de` verifiziert (5px Abstand am Kategorie-Kopf, grüner Pfeil vor *Letzter Beitrag*, Statistik-Box, Rollenfarben, `Gehe zu:` & Ordner-Legende 1:1 deckungsgleich).






---

## Schritt 229 – 27.12.2026: 1:1 Foren-Ordner-Icons (`forum-folder-read` / `unread` / `locked`) im offenen 3D-Stil & Legenden-Proportionen

### Ziel
Anpassung der 3 Foren-Ordner-Icons in der Forenübersicht (sowie Unterforen-Tabellen) an das 1:1-Erscheinungsbild der Referenz (`mynextgaming.de`) als 100 % eigenständige Clean-Room-SVGs:
- **Offene Ordner-Geometrie (`upload_files/app/Services/Icons.php`):** Alle 3 Zustände (`forum-folder-read`, `forum-folder-unread`, `forum-folder-locked`) mit rechteckiger Hinterwand, schräg geöffneter Vorderklappe inkl. abgestufter Oberkante und hellem Licht-Highlight:
  - *Keine neuen Beiträge:* zartes Pastell-Goldgelb (`#f7d568` / `#fce48b`, weicher ockerfarbener Rahmen `#c8962c`).
  - *Neue Beiträge:* leuchtendes Apfel-/Limettengrün (`#77bf16` / `#92d41e`, Rahmen `#46750b`) ohne gelben Punkt.
  - *Forum geschlossen:* Anthrazit-/Mittelgrau (`#6b7280` / `#8b95a5`, Rahmen `#374151`) mit prominentem mittigem goldgelbem Vorhängeschloss + hellem Bügel.
- **1:1 Größen- & Legenden-Abstimmung (`forum/index.php`, `forum/board.php`, `base.css`):** Ordner in den Foren-/Unterforen-Zeilen auf `20px`, in der unteren `.mnc-f3-icon-legend` prominent auf `26px` mit zentriertem Flexbox-Gap (`7px`) und fett gesetzten Beschriftungen (`11.5px`, `font-weight: 700`).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/themes/default/views/forum/index.php`
- `upload_files/themes/default/views/forum/board.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 771,3 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.093,5 KB) · Theme-ZIP `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.218,2 KB) & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Visuelle Verifikation (`http://mynextcms.de/`):** `DEPLOY229=OK` · frische Headless-Firefox-Screenshots (`after229_top.png` & `after229_bot.png`) direkt gegen `mynextgaming.de` verifiziert.






---

## Schritt 230 – 27.12.2026: 1:1 Forum „Neues Thema“ (`Thema erstellen in …`, geschlossene Karte, 7-Spalten-Icon-Raster, 4 Editor-Tabs inkl. Umfrage & Smilie-Pop-Up)

### Ziel
Direkter Headless-Firefox-Side-by-Side-Vergleich der Seite **Neues Thema** (`index.php?route=forum-new-topic&board=3`) gegen `https://www.mynextgaming.de/include.php?path=forumsnewpost&catid=4` und vollständige 1:1-Angleichung als Clean-Room-Umsetzung:
- **1:1 Geschlossene Formular-Karte (`new_topic.php`, `base.css`):**
  - Hero-Titel `Thema erstellen in <Board>`, Breadcrumb ohne doppelten `« Zurück`-Link, einheitliche Karte `.mnc-f3-compose` mit hellgrüner Kopfzeile (ohne `+`-Icon), ruhiger 2-Spalten-Meta-Tabelle (`Benutzer`, `Titel`, `Icon`) und hellgrüner Abschlussleiste `.mnc-f3-compose-foot` mit den 2 zentrierten grünen Buttons **Speichern** und **Vorschau**.
  - `Benutzer`-Zeile zeigt neben dem Benutzernamen `[ ausloggen ]` über ein separates CSRF-geschütztes HTML5-`form="mncLogoutInlineForm"`-Formular (ohne verschachtelte `<form>`-Tags).
  - `Icon`-Zeile als 7-Spalten-Raster (`.mnc-f3-icon-grid`) mit `kein` + 14 Clean-Room-Themen-Icons (`Icons.php`: 10 neue SVGs `post-thumb-up`, `post-thumb-down`, `post-question`, `post-smile`, `post-grin`, `post-sad`, `post-surprised`, `post-wink`, `post-lifebuoy`, `post-cake`).
- **4 Editor-Tabs & Smilie-Pop-Up (`editor.js`, `Bbcode.php`, `ForumController.php`):**
  - Alle 4 Tabs direkt im Editor-Panel unter der Textarea (`Smilies` mit blauer 2px-Oberkante, `Optionen` mit E-Mail-Abo/BB-Code/Smilies, `Dateianhang` mit erlaubten Dateitypen, `Umfrage` mit Checkbox, Frage, dynamischen Antwortfeldern 1–15 via `+ Weitere Antwort` und Mehrfachauswahl — keine extra `<details>`-Box mehr darunter).
  - Neuer Button **Im Fenster öffnen** neben `Mehr Smilies (+N) ▾` mit eigenem Live-Such-Pop-Up (`window.__mncInsertSmilie`), `(?) Smilie-Hilfe` mit blauem Fragezeichen-Icon, `eager`-Loading für die 15 direkt sichtbaren Smilies sowie `[h5]`/`[h6]` in Toolbar & `Bbcode.php`.
  - `ForumController::newTopic()` nutzt `countVisibleBoards()` (korrekte Gesamt-Forenanzahl inkl. Unterforen), übergibt `$ancestors`, verarbeitet `poll_option_items[]` abwärtskompatibel neben `poll_options` und `new_topic.php` rendert das `Gehe zu:`-Select rekursiv.

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/app/Services/Bbcode.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/new_topic.php`
- `upload_files/assets/js/editor.js`
- `upload_files/assets/css/base.css`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 775,3 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.097,6 KB) · Theme-ZIP `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.218,2 KB) & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Visuelle Verifikation (`http://mynextcms.de/`):** `DEPLOY230=OK` · frische Headless-Firefox-Screenshots (`mnc_nt_top.png` gegen `mng_nt_top.png` sowie Live-Smilies-Check `live_gb_ed.png`) verifiziert.






---

## Schritt 231 – 27.12.2026: 1:1 Umfrage-Tab im Forum-Editor (`Abstimmen ab Status`, versteckte Ergebnisse, Nicht-Stimmberechtigte & 2-Spalten-Raster)

### Ziel
Pixelgenaue 1:1-Umsetzung des **Umfrage**-Tabs in `Neues Thema` laut Nutzer-Screenshot (`09-50-17`) inklusive vollständiger Datenbank- und Frontend-Durchsetzung aller Abstimmungs-Optionen:
- **2-Spalten-Umfrage-Tabelle (`new_topic.php`, `base.css`):**
  - Zeile 1: `Umfrage-Frage` mit abgerundetem Eingabefeld und Placeholder `Optional: Frage für die Umfrage eingeben` (bei leerer Frage und ≥ 2 Antworten automatischer Fallback auf den Thementitel).
  - Zeile 2: `Antworten` + Hinweis `Mindestens 2, maximal 15 Antworten.`, fette Labels `Antwort 1:`–`Antwort 4:` mit abgerundeten Feldern und Button `+ Weitere Antwort` (bis 15 Antworten dynamisch per JS).
  - Zeile 3: `Abstimmungs-Optionen` mit `Abstimmen ab Status:`-Dropdown (`Gast` bis `Administrator`, Standard `Benutzer`) sowie den 3 Checkboxen `Mehrfachauswahl erlauben`, `Ergebnis bis zum Schließen verstecken` und `Ergebnis auch für Nicht-Stimmberechtigte anzeigen`.
- **Schema & Live-Durchsetzung (`Schema.php`, `Forum.php`, `ForumController.php`, `topic.php`):**
  - Neue Spalte `show_results_nonvoters` in `mnc_forum_polls` (inkl. `Schema::ensureUpToDate()`-Migration).
  - `Forum::createTopic()` speichert `min_role`, `allow_multiple`, `hide_results` & `show_results_nonvoters`; `ForumController::vote()` prüft `min_role` serverseitig; `topic.php` setzt `min_role`, versteckte Ergebnisse (bis Schließen / Mod) und Sichtbarkeit für Nicht-Stimmberechtigte live durch.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/new_topic.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 776,6 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.098,8 KB) · Theme-ZIP `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.218,2 KB) & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy, Migration & Sichtprüfung (`http://mynextcms.de/`):** `SCHEMA231=OK` · `DEPLOY231=OK` · Headless-Firefox-Screenshot des geöffneten Umfrage-Tabs (`mnc_poll_crop.png`) direkt gegen Screenshot `09-50-17` verifiziert.






---

## Schritt 232 – 27.12.2026: 1:1 Forum „Allgemeines/ Intern“ (Board, Thema, 2-Spalten-Beitragsfußzeile, Schloss-Icon, kompakte Autor-Spalte & 1:1 Schnellantwort / Erweiterte Antwort)

### Ziel
Seite-für-Seite-Abgleich von **Allgemeines/ Intern** (Board `id=2` + Thema `nur mal so` + Schnellantwort + Erweiterte Antwort) per Headless-Firefox gegen `mynextgaming.de` (`catid=3` & `threadid=136`):
- **Geschlossenes Themen-Icon (`Icons.php`):** `forum-topic-locked` erhält ein kleines goldgelbes Vorhängeschloss direkt auf dem dunkelgrauen Ordner (wie bei *Clanpause*).
- **Konsistente Foren-Gesamtzahl (`ForumController.php`):** `topic()` und `search()` nutzen jetzt ebenfalls `countVisibleBoards()` statt nur Top-Level-Boards.
- **1:1 Themenansicht (`topic.php`, `base.css`):**
  - `vorheriges Thema` / `nächstes Thema` ohne `«`/`»`; Statuszeile `X Beiträge in diesem Thema (offen/geschlossen)` ohne doppelten Aufrufzähler.
  - Kompakte Autor-Spalte: `92×92px` Avatar, `770 Beiträge - Major General` in einer Zeile (ohne doppelte Rang-Pill), Rang-Sterne darunter und Region ohne `, DE`.
  - Beitrags-Titel im Kopf nur beim Startbeitrag (`#1`).
  - Neue **2-Spalten-Beitrags-Fußzeile** (`.mnc-f3-post-foot` über die volle Breite): `Verfasst am d.m.Y - H:i` bündig unter der Autor-Spalte | `IP`, `(i) Info` & Kontakt-Icons linksbündig ab der Trennlinie | Melden & grüner `↑`-Seitenanfang-Pfeil ganz rechts außen.
  - **Schnellantwort & Erweiterte Antwort (`reply_mode=full`)** auf die neue geschlossene `.mnc-f3-compose`-Karte (inkl. `[ ausloggen ]`, `500px`-Titelfeld, 7-Spalten-Icon-Raster, 3 Editor-Tabs & grüner Abschluss-Buttonleiste) sowie rekursives `Gehe zu:`-Select umgestellt.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 777,3 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.099,5 KB) · Theme-ZIP `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.218,2 KB) & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY232=OK` · frische Headless-Firefox-Screenshots von Board #2 & Thema #90 direkt gegen `mynextgaming.de` verifiziert.






---

## Schritt 233 – 27.12.2026: 1:1 Themenkopf, `[+] Umfrage zu diesem Thema hinzufügen`, 2-Spalten-Post-Kopfzeile & silbergraue `Zitat` / `Post Nr.:`-Buttons

### Ziel
Pixelgenaue 1:1-Umsetzung des Themenkopfes und der Beitrags-Kopfzeile laut Nutzer-Screenshot (`10-07-13`):
- **Klappbarer Balken `[+] Umfrage zu diesem Thema hinzufügen` (`topic.php`, `Forum.php`, `ForumController.php`, `base.css`):**
  - Erscheint zwischen `X Beiträge in diesem Thema (offen)` und `Autor | Beitrag`, solange das Thema noch keine Umfrage hat (für Autor & Moderatoren); klappt die 1:1 2-Spalten-Umfrage-Tabelle `.mnc-f3-poll-table` (bis 15 Antworten, `Abstimmen ab Status`, 3 Abstimmungs-Checkboxen) auf und speichert sie über `post_action=add_poll` / `Forum::createPollForTopic()`.
- **`Autor | Beitrag`-Kopfzeile:**
  - Zeigt sauber die 2 weißen runden Pill-Buttons `Moderieren` & `Favorit` (`.mnc-f3-head-pill`); `Als erledigt markieren` wandert in die untere Aktionsleiste `#mncTopicMod`.
- **Neue 2-Spalten-Beitrags-Kopfzeile (`.mnc-f3-post-topbar`):**
  - Links über der Autor-Spalte: kleines Online-/Offline-Benutzer-Männchen (`Icons.php`: `user-online` / `user-offline`) links außen + zentrierter Benutzername.
  - Rechts: Beitragstitel (`#1`) + 4 1:1-Aktions-Buttons: `Bearbeiten` & `Zitieren` als runde helle Pills (`.mnc-f3-act-pill`, neues `quote-bubble`-Icon) + `Zitat` (Multi-Zitat, neues `quote-add`-Icon) und `Post Nr.: X` (grüne fette Nummer) als silbergraue 3D-Buttons (`.mnc-f3-act-silver`). `Beitrag löschen` für Moderatoren sauber im `Bearbeiten`-Formular platziert.
- **Sanfter Graugruen-Verlauf** für `.mnc-f3-prevnext` + `.mnc-f3-topic-subbar`.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 779,8 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.102,0 KB) · Theme-ZIP `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.218,2 KB) & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY233=OK` · Headless-Firefox-Screenshot (`mnc_topic233_crop.png`) direkt gegen Nutzer-Screenshot `10-07-13` verifiziert.






---

## Schritt 234 – 27.12.2026: Einheitlicher Pill-Stil für alle 4 Beitrags-Buttons (`Bearbeiten`, `Zitieren`, `Zitat`, `Post Nr.: X`)

### Ziel
Vereinheitlichung der Beitrags-Kopf-Buttons laut Nutzer-Wunsch (`Screenshot 10-15-15`): `Zitat` (Multi-Zitat) und `Post Nr.: X` nutzen jetzt exakt denselben runden hellgrün-weißen Pill-Stil (`.mnc-f3-act-pill`, einheitliche dunkelgrüne Schriftfarbe `#14532d`, gleiche Höhe & Rahmenfarbe `#c9dcd0`) wie `Bearbeiten` und `Zitieren`.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 779,7 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.102,0 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `DEPLOY234=OK`.






---

## Schritt 235 – 27.12.2026: Systemweite Modernisierung der 4 Kontakt-Icons (`home`, `discord`, `messenger`, `whatsapp`) & ausgegraute Inaktiv-Icons im Forum

### Ziel
Systemweite Umstellung der 4 Kontakt-Icons in `Icons.php` laut Nutzer-Screenshot (`10-17-36`) als 100 % eigenständige Clean-Room-SVGs (wirkt gleichzeitig in Forum, Profil, Mitgliederliste, Gästebuch & Navigation):
- **`home`:** Gemütliches weißes Häuschen mit warmbraunem Dach, grauer Tür und kleinen grünen Büschen links & rechts.
- **`discord`:** Modernes abgerundetes Blurple-Quadrat (`#5865f2`, ohne dicken dunklen Rand) mit weißem Discord-Symbol.
- **`messenger`:** Moderne Sprechblase mit Blau→Violett→Pink-Farbverlauf (`#0084ff → #a033ff → #ff5280`, eindeutige Gradient-IDs via Laufzähler `$svgSeq`) und weißem Blitz.
- **`whatsapp`:** Sattgrüne Sprechblase (`#25d366`, ohne dicken dunklen Rand) mit zentriertem weißen Telefonhörer.
- **Foren-Beitragsfußzeile (`topic.php`):** Nicht hinterlegte Homepage-/Discord-/Messenger-/WhatsApp-Einträge eines registrierten Benutzers erscheinen jetzt harmonisch ausgegraut (`.mnc-mem-ico-off`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/themes/default/views/forum/topic.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 780,2 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.102,4 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY235=OK` · Headless-Firefox-Vorschau der 4 SVGs verifiziert.






---

## Schritt 236 – 27.12.2026: „Antworten“ & „Zitieren“ öffnen dedizierte 1:1-Seite „Antwort erstellen“ (`reply_mode=full`) + geschlossene „Bisherige Beiträge“-Karte

### Ziel
Umsetzung des Nutzer-Wunschs laut Screenshot (`10-31-19`):
- **Direktlink zur „Antwort erstellen“-Seite (`topic.php`):** Beide grünen **`↩ Antworten`**-Buttons (oben im Breadcrumb-Kopf & unten in der Aktionsleiste) sowie **`Zitieren`** an jedem Beitrag öffnen jetzt direkt `index.php?route=forum-topic&id=<ID>&reply_mode=full` (statt nur auf `#reply` zu scrollen; funktioniert auch unabhängig von der Schnellantwort-Einstellung).
- **1:1 „Antwort erstellen“-Ansicht (`topic.php`, `base.css`):**
  - Reinweißes `Titel`-Eingabefeld (`RE: <Thementitel>`).
  - „Bisherige Beiträge in diesem Thema“ als geschlossene `.mnc-f3-compose`-Karte mit neuer `.mnc-f3-prevposts-table` (nahtlos ohne 5px Lücke unter der hellgrünen Kopfzeile, Autor fett + Datum `d.m.Y - H:i` links, Beitragstext rechts).
  - Rekursives `Gehe zu:`-Dropdown inkl. `Forenübersicht` und Unterforen.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 780,4 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.102,6 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY236=OK` · Headless-Firefox-Screenshot von `reply_mode=full` gegen Screenshot `10-31-19` verifiziert.






---

## Schritt 237 – 27.12.2026: 1:1 Schnellantwort (`Speichern` / `Erweitert`), kompaktes `Thema moderieren:`-Dropdown, „Aktive Benutzer“ & „Ähnliche Themen“

### Ziel
Pixelgenauer 1:1-Abgleich des gesamten unteren Bereichs der Themenansicht laut den beiden Nutzer-Screenshots (`10-37-54` & `10-38-49`):
- **Schnellantwort (`topic.php`, `base.css`):**
  - Sanft grau-grüne Kopfzeile `.mnc-f3-quickreply-head` (ohne oberen 2px-Strich) mit dynamischem `−`/`+`-Umschalt-Icon beim Auf-/Zuklappen.
  - Reinweißes `Titel`-Feld, Abschluss-Buttonleiste mit den exakt 2 Buttons **`Speichern`** und **`Erweitert`**.
- **Weiße Mod-Fußleiste (`.mnc-f3-topic-footbar`, `ForumController.php`):**
  - Abgerundeter weißer Kasten mit **`Signaturen verstecken`** links und dem kompakten Dropdown **`Thema moderieren:`** + grünem **`Los`**-Button rechts (enthält Anpinnen/Lösen, Schließen/Öffnen, Erledigt, Papierkorb, direktes Verschieben `move:<boardId>` per `<optgroup>` & Thema löschen mit Bestätigung).
- **Mittlere Seiten-/Themen-Navigationszeile (`.mnc-f3-topic-midnav`):**
  - `Seiten (1): (1)` links, `vorheriges Thema   nächstes Thema` rechts.
- **Geschlossene 1:1-Karten „Aktive Benutzer in diesem Thema“ & „Ähnliche Themen“ (`.mnc-f3-info-card`, `.mnc-f3-similar-table`):**
  - Nahtlose hellgrüne Kopfzeile ohne Lücke, 2-Spalten-Zeile `Gerade im Thema:` | Benutzername, sowie sanft abgestufte Tabelle für ähnliche Themen mit `d.m.Y - H:i` & einheitlicher unterer Aktionsleiste (`+ Neues Thema`, `↩ Antworten`, `Gehe zu:`).

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 781,3 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.103,5 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY237=OK` · Headless-Firefox-Screenshot (`mnc_topic237_bot.png`) gegen beide Nutzer-Screenshots (`10-37-54` & `10-38-49`) verifiziert.






---

## Schritt 238 – 27.12.2026: Echte Foren-Baumstruktur (`Baumstruktur` ↔ `Boardstruktur`, Einzelbeitrags-Ansicht & klickbarer Beitragsbaum)

### Ziel
Vollständige Clean-Room-Umsetzung des Ansichts-Umschalters **Baumstruktur** ↔ **Boardstruktur** direkt in der Themenansicht (`index.php?route=forum-topic&id=<ID>&view=tree|board`):
- **Umschalter in der Fußleiste (`topic.php`):** Links neben `Signaturen verstecken` steht jetzt **`Baumstruktur - Signaturen verstecken`** (bzw. **`Boardstruktur - Signaturen verstecken`** im Baum-Modus). Die gewählte Ansicht wird in der Benutzersession (`_mnc_forum_topic_view`) gemerkt.
- **Baumstruktur-Modus (`ForumController.php`, `topic.php`, `base.css`):**
  - Zeigt oben im großen `Autor | Beitrag`-Rahmen gezielt den ausgewählten einzelnen Beitrag (`&post=<id>`, Standard Beitrag #1 mit korrekter `Post Nr.:`).
  - Direkt darunter erscheint die geschlossene Baumstruktur-Karte `.mnc-f3-tree-card` (**Baumstruktur · Beiträge in diesem Thema**) mit eingerückten Antwortzeilen (`└─`), Ordner-Icon, Titel + Textvorschau, farbigem Benutzernamen & Datum; der aktive Beitrag ist grün hervorgehoben (`is-selected`), jeder Klick lädt den jeweiligen Beitrag oben groß.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 782,5 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.104,7 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY238=OK` · Headless-Firefox-Screenshot (`mnc_tree238_crop.png`) verifiziert.






---

## Schritt 239 – 27.12.2026: 1:1 Dedizierte Seite „Beitrag editieren“ (inkl. `Bearbeitungsgrund`, Bearbeitungszähler & grauer Edit-Box im Beitrag)

### Ziel
Umsetzung des Nutzer-Wunschs laut Screenshot (`10-45-31`): Klick auf **`Bearbeiten`** öffnet jetzt eine eigene, dedizierte 1:1-Seite **„Beitrag editieren“** (statt Inline-Textarea im Beitrag):
- **Schema & Model (`Schema.php`, `Models/Forum.php`):**
  - 2 neue Spalten in `mnc_forum_posts`: `edit_reason` (`VARCHAR(255)`) & `edit_count` (`INT UNSIGNED`) inkl. automatischer Migration in `Schema::ensureUpToDate()`.
  - `Forum::updatePost()` zählt `edit_count` hoch, speichert `edit_reason`, `edited_by` & `edited_at`, und erlaubt beim Bearbeiten des Startbeitrags auch das Anpassen des Thementitels; `listPosts()` lädt `editor_username` per Join mit.
- **Dedizierte Seite „Beitrag editieren“ (`ForumController.php`, `topic.php`, `base.css`):**
  - Hero `FORUM · BEARBEITUNG` / `Beitrag editieren`, Breadcrumb `Forenübersicht » Beitrag editieren`, geschlossene `.mnc-f3-compose`-Karte mit `Titel`, 7-Spalten-`Icon`-Raster, 2-zeiligem Profi-BBCode-Editor (`Smilies | Optionen | Dateianhang` inkl. vorhandener Anhänge & neuem Upload), **`Bearbeitungsgrund`**-Zeile (`keine Angabe`) sowie Abschlussleiste **`Speichern`**, **`Vorschau`**, **`Abbrechen`** (+ `Beitrag löschen` für Moderatoren) und `Gehe zu:` + Foren-Statistik darunter.
- **1:1 Bearbeitungs-Box im Beitrag (`topic.php`, `base.css`):**
  - Bei editierten Beiträgen erscheint unter dem Beitrag/Signatur sauber `Dieser Beitrag wurde X mal editiert, zuletzt von <User> am d.m.Y - H:i.` sowie der graue Kasten **`✎ Bearbeitungsgrund: ...`**.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations, inkl. neuem Test für „Beitrag editieren“).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 784,2 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.106,5 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy, Migration & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY239=OK` · Headless-Firefox-Screenshot (`mnc_edit239_crop.png`) direkt gegen Screenshot `10-45-31` verifiziert.






---

## Schritt 240 – 27.12.2026: 1:1 Tab „Optionen“ in „Beitrag editieren“ (`Beitrag löschen`, `Edit Message ausblenden` & saubere 3-Button-Fußleiste)

### Ziel
Umsetzung des Nutzer-Wunschs laut Screenshot (`10-55-39`):
- **1:1 Optionen-Tab in „Beitrag editieren“ (`topic.php`, `base.css`):**
  - 2-Spalten-Zeilen (`.mnc-f3-edit-opt-row`) mit den 4 Optionen: `BB-Code verwenden`, `Smilies verwenden`, **`Beitrag löschen`** (mit Bestätigungs-Dialog beim Absenden) und **`Edit Message ausblenden`** (rot fett `#dc2626`, für Moderatoren).
  - Untere Abschlussleiste wieder exakt mit den 3 grünen Buttons **`Speichern`**, **`Vorschau`**, **`Abbrechen`** (ohne extra roten Button daneben).
- **Echte Logik (`Models/Forum.php`, `ForumController.php`):**
  - `delete_post` im Bearbeiten-Formular löscht den Beitrag direkt und leitet sauber ins Thema bzw. ins Board weiter.
  - `hide_edit_message` (für Moderatoren) speichert die Änderung über `Forum::updatePost(..., true)` ohne Anzeige einer Edit-Message / Bearbeitungsgrund-Box im Beitrag.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **212/212** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (248 Dateien, 784,6 KB) · `MyNextCMS-1.0.0.zip` (305 Dateien, 2.106,8 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY240=OK` · Headless-Firefox-Screenshot (`mnc_edit240_crop.png`) direkt gegen Screenshot `10-55-39` verifiziert.


---

## Schritt 241 – 27.12.2026: 1:1 Foren-Seiten komplett (`Neueste Themen / 24h`, `Forum-Statistik`, `Foren-Topbenutzer`, `Forensuche` & `favorisierte Themen`)

### Ziel
Vollständiger 1:1-Seite-für-Seite-Abgleich der 4 verbleibenden Foren-Bereiche gegen die Live-Referenz `mynextgaming.de` (100 % Clean-Room):
1. **Neueste Themen (`?route=forum-search&mode=latest`) & Aktive Themen der letzten 24 Stunden (`mode=24h`):**
   - Hero `FORUM · AKTIVITÄT` / `Neueste Themen`, Breadcrumb `Forenübersicht » Neueste Themen`.
   - Geschlossene Karte **„Die 15 neuesten Forenthemen“** mit dynamischem Limit-Schalter **`Anzeigen: 10 · 15 · 25 | Forum-Statistik`**.
   - 4-Spalten-Tabelle **`Thema & Kategorie | Antworten | Aufrufe | Letzter Beitrag`** inkl. Eltern-Kategorie (`Plauderecke » Allgemein · von ...`), Statusfarben und `»`-Direktsprung zum letzten Beitrag (inkl. richtiger Seite & `#post-<id>`).
   - Im `24h`-Modus ohne Treffer: 1:1 Karte **„Suche“** mit roter Hinweisbox `Ihre Suchanfrage liefert leider keine Ergebnisse.`, Suchformular und 6-Punkte Themen-Legende.
2. **Forum-Statistik (`?route=forum-stats`, NEU) & Foren-Topbenutzer (`?route=forum-top-users`):**
   - Neue eigenständige Route `forum-stats` (`App.php`, `ForumController::stats()`, `views/forum/stats.php`, in `_header.php` unter `Statistik` & `Forum-Statistik` verlinkt) mit den 5 Filter-Buttons **`Ohne Antworten`**, **`Aktivste Themen`**, **`Meistgelesene Themen`**, **`Geschlossene Themen`**, **`Neueste Themen`**, klassischer Pagination (`15`/Seite) und 4-Spalten-Tabelle.
   - `Foren-Topbenutzer` (`top_users.php`, `ForumController::topUsers()`, `ForumExtras::topPosters()` + `countTopPosters()`): voller `_header.php`, Breadcrumb, Pagination oben & unten (`20`/Seite), `forum_posts_offset`-Berücksichtigung, Rollen-Bezeichnung (`Status`), 5-Spalten-Tabelle (`Topuser | Forenrang | Ranggrafik | Status | Beiträge`) inkl. Rang-Sternen unter dem Rangnamen, rekursives `Gehe zu:` & `_footer_stats.php`.
3. **Forensuche (`?route=forum-search`):**
   - Geschlossene Karte `<SiteName> Forum durchsuchen`, dunkle Multi-Select-Foren-Listbox inkl. rekursiver Unterforen, 0-Treffer-Box über dem Formular, 4-Spalten-Themen-Ergebnistabelle, zentrierte Buttons (`Suche` & `Zurücksetzen`) und rekursives `Gehe zu:`.
4. **Favoriten (`?route=forum-favorites`):**
   - Voller `_header.php` (`FORUM · PERSÖNLICH` / `favorisierte Themen`), Breadcrumb, geschlossene 1:1-Liste mit Kategorie-Pfad, Statusfarben, `»`-Sprung zum letzten Beitrag und Pill-Button `Entfernen`, rekursives `Gehe zu:` & `_footer_stats.php`.

### Erstellte / geänderte Dateien (10 Dateien)
- `upload_files/app/Core/App.php` (Route `forum-stats` & Servicemodus-Gruppe)
- `upload_files/app/Models/ForumExtras.php` (`listFavorites`, `topPosters` inkl. `forum_posts_offset` & `role_label`, `countTopPosters`)
- `upload_files/app/Controllers/ForumController.php` (`boardCategoryMap`, `search`, neu `stats`, `topUsers`, `favorites`)
- `upload_files/themes/default/views/forum/_header.php`
- `upload_files/themes/default/views/forum/search.php`
- `upload_files/themes/default/views/forum/stats.php` *(neu)*
- `upload_files/themes/default/views/forum/top_users.php`
- `upload_files/themes/default/views/forum/favorites.php`
- `upload_files/assets/css/base.css`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **213/213** PHP-Dateien fehlerfrei (`0` Fehler) · **149/149 bestanden** (`0` Warnungen/Deprecations, inkl. erweiterter Assertions für `Neueste Themen`, `Forum-Statistik`, `Foren-Topbenutzer` & `favorisierte Themen`).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (249 Dateien, 792,4 KB) · `MyNextCMS-1.0.0.zip` (306 Dateien, 2.114,6 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY241=OK` / `SYNC241=OK` · Alle 5 Live-Seiten (`forum-search&mode=latest`, `forum-stats`, `forum-top-users`, `forum-search`, `forum-favorites`) per Headless-Firefox gegen die Live-Referenz verifiziert (`HTTP 200 OK`).


---

## Schritt 242 – 27.12.2026: 1:1 Forum-Statistik & Themen-Icons (`mnc_forum_topics.icon` + `mnc_forum_posts.icon`, 63 Icons migriert & Aktiv-Tab-Farben)

### Ziel
Umsetzung der 1:1-Details aus Screenshot `13-02-26` (*Forum-Statistik → Meistgelesene Themen*):
- **Persistente Themen- & Beitrags-Icons (`Schema.php`, `Models/Forum.php`, `ForumExtras.php`, `ForumController.php`):**
  - Neue Spalte `icon VARCHAR(32) NOT NULL DEFAULT ''` in `mnc_forum_topics` und `mnc_forum_posts` inkl. `Schema::ensureUpToDate()`-Migration (MySQL & SQLite).
  - Whitelist `Forum::ALLOWED_POST_ICONS` / `Forum::sanitizePostIcon()` für alle 14 Clean-Room-SVGs; Speicherung beim Erstellen von Themen, Antworten und beim Editieren (inkl. Vorauswahl im Bearbeiten-Formular in `topic.php`).
  - Live-Migration der 63 gesetzten Themen-Icons (z. B. `Happy Birthday` & `Herzlich wilkommen` → `file-text`, `Xfire Video` → `post-grin`, `Cups um Sponsoren zufinden` → `post-smile`, `Gewinnspiel` → `check-circle`).
- **1:1 Forum-Statistik (`stats.php`, `base.css`) & Foren-Listen (`search.php`, `board.php`, `favorites.php`):**
  - Anzeige der gesetzten Clean-Room-Themen-Icons links vor dem Thementitel in allen Foren-Listen (`stats.php`, `search.php`, `board.php`, `favorites.php`).
  - Reiter **`Neueste Themen`** in `stats.php` bleibt direkt im Statistik-Panel (`?route=forum-stats&tab=newest`, inkl. `Seiten (27): ...`).
  - Tab-Farben in `.mnc-f3-stat-tab` 1:1 umgestellt: **aktiv** hellgrün (`#DFF0E3`) mit grünem Rahmen (`#2B8A3E`), **inaktiv** weiß (`#FFFFFF`) mit dezentem Rahmen (`#D2DED5`).

### Erstellte / geänderte Dateien (10 Dateien)
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Models/Forum.php`
- `upload_files/app/Models/ForumExtras.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/stats.php`
- `upload_files/themes/default/views/forum/search.php`
- `upload_files/themes/default/views/forum/favorites.php`
- `upload_files/themes/default/views/forum/board.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **213/213** PHP-Dateien fehlerfrei (`0` Fehler) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (249 Dateien, 793,1 KB) · `MyNextCMS-1.0.0.zip` (306 Dateien, 2.115,3 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy, Migration & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY242=OK` · `ICONS_UPDATED=63` · Headless-Firefox-Screenshots (`live242_views.png` & `live242_latest.png`) direkt gegen Screenshot `13-02-26` verifiziert (`HTTP 200 OK`).


---

## Schritt 243 – 27.12.2026: 1:1 Favoriten-Tabelle (`favorisierte Themen` mit 7 Spalten, `Seite: 1 2 3`, Status-Icons & Benachrichtigungsumschalter)

### Ziel
Umsetzung der ausgefüllten 1:1-Favoriten-Ansicht laut Screenshot `13-05-19`:
- **3 neue Clean-Room-SVGs (`Icons.php`):** `fav-remove` (rotes Quadrat mit weißem X), `fav-notify-on` (Briefumschlag aktiv) und `fav-notify-off` (rot durchgestrichener Briefumschlag).
- **Benachrichtigung pro Favorit umschaltbar (`ForumExtras.php`, `ForumController.php`):**
  - Neue Methode `ForumExtras::toggleFavoriteNotify(int $userId, int $topicId): ?bool` schaltet `notify_reply` direkt aus der Favoriten-Liste um (`fav_action=toggle_notify` vs. `fav_action=remove`).
- **1:1 7-Spalten-Tabelle (`favorites.php`, `base.css`):**
  - Direkt unter dem Breadcrumb `Forenübersicht » favorisierte Themen` ohne Extra-Kopfzeile, mit grünem Top-Border und spaltenweisem Weiß/Mint-Wechsel (`.mnc-f3-fav-table`).
  - Spalten: Status-Icon (`forum-topic-*`) | `Thema` (Themen-Icon + Titel + `im Forum <Board> – Seite: 1 2 3`) | `Antworten` | `Aufrufe` | `Autor` (Statusfarbe) | `Letzter Beitrag` (Datum + `von <Autor>`) | `Option` (`[X]` + `[Briefumschlag an/aus]`).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/app/Models/ForumExtras.php`
- `upload_files/app/Controllers/ForumController.php`
- `upload_files/themes/default/views/forum/favorites.php`
- `upload_files/assets/css/base.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **213/213** PHP-Dateien fehlerfrei (`0` Fehler) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (249 Dateien, 793,9 KB) · `MyNextCMS-1.0.0.zip` (306 Dateien, 2.116,1 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY243=OK` · Headless-Firefox-Screenshot (`live243_fav.png`) direkt gegen Screenshot `13-05-19` verifiziert (`HTTP 200 OK`).


---

## Schritt 244 – 27.12.2026: Systemweites 3D-Glanz-Icon-Upgrade (vertrauter Retro-Glanz-Stil, `+2px` Größen-Boost & 1:1 ACP-Aktions-Icons)

### Ziel
Umsetzung des Nutzer-Wunschs nach plastischeren, größeren und optisch dem vertrauten `mynextgaming.de`-Stil sehr nahen Clean-Room-Icons im gesamten CMS (ACP + Frontend):
- **3D-Glanz-Redesign in `Icons.php` (100 % Clean-Room SVG, 0 Fremdgrafiken):**
  - Echte SVG-`<linearGradient>`/`<radialGradient>`-Verläufe mit oberen Glanzlichtern und klaren Konturen auf fast allen Icons (`trash`, `delete-circle`, `x`, `fav-remove`, `edit`, `check-circle`, `plus`, `info`, `help-circle`, `alert-triangle`, `settings`, `folder`, `mail`, `mail-gold`, `user`, `users`, `search`, `lock`, `shield`, `database`, `file-text`, `star`, `heart`, `rss`, `globe`, `bell`, `forum-topic-*`, `post-*`).
  - Einheitliches **Lösch-Icon** (`trash` / `delete-circle` / `fav-remove`): glänzender roter 3D-Kreis mit kräftigem weißem X.
  - Klassisches **Bearbeiten-Icon** (`edit`): schlanker gold-gelber 3D-Bleistift mit silberner Zwinge, rosa Radiergummi und feiner Spitze.
  - Neues **`eye`**-Icon ergänzt (für Ausblenden/Ansicht im ACP-Gästebuch etc.).
- **Systemweite Größenanhebung (`Icons::svg` + `admin/views/layout.php`):**
  - Automatischer `+2px`-Boost für kompakte UI-Icons (`11–20px` → `13–22px`) im gesamten CMS (Frontend & ACP).
  - ACP-Sidebar-Icons zusätzlich von `12px`/`13px` auf `14px`/`15px` (effektiv `16px`/`17px`) vergrößert.
- **1:1 ACP-Aktions-Icons (`acp.css`, `content/index.php`, `users/index.php`):**
  - Transparente Hover-Icon-Buttons (`.mnc-acp-icobtn`) statt klobiger Text-/Rahmen-Buttons in der `Optionen`-Spalte (gold-gelber Bleistift, Vorschau, roter 3D-Löschkreis, Aktivieren/Sperren).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/app/Services/Icons.php`
- `upload_files/app/Admin/views/layout.php`
- `upload_files/app/Admin/views/content/index.php`
- `upload_files/app/Admin/views/users/index.php`
- `upload_files/assets/css/acp.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **213/213** PHP-Dateien fehlerfrei (`0` Fehler) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (249 Dateien, 795,6 KB) · `MyNextCMS-1.0.0.zip` (306 Dateien, 2.117,8 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY244=OK` · Headless-Firefox-Screenshots vom ACP Content-Archiv (`live244_acp.png`) und Frontend (`live244_fav.png`) verifiziert (`HTTP 200 OK`).


---

## Schritt 245 – 27.12.2026: Einheitliches Smaragd-Design im gesamten ACP & 11-Farben-Harmonisierung aller Standardstyles

### Ziel
Umsetzung des Nutzer-Wunschs nach durchgängigem Smaragd-Design im gesamten ACP (orientiert an Screenshot `13-34-05`) sowie automatischer Farbharmonie aller 11 Standardstyles (`Petrol`, `Blau`, `Grün`, `Orange`, `Rot`, `Violett`, `Pink`, `Braun`, `Sand`, `Silber`, `Schwarz`) über alle modernen Frontend-Komponenten:
- **ACP 100 % einheitliches Smaragd-Design (`assets/css/acp.css`, `app/Admin/views/misc/styles.php`):**
  - Alle Admin-Karten (`.mnc-card`, `.mnc-cfg-card`, `.mnc-acp-page-head`, `.mnc-cfg-submitbar`, KPI-/Schnellfinder-Kacheln) modern abgerundet (`border-radius: 7px` / `6px`), mit sattem Smaragd-Kopfverlauf (`#267f39 → #155823`), sanften Hell-Salbei-Tabellenköpfen (`#ebf5ee → #dcece0`), ruhiger weißer Sidebar und abgerundeten Smaragd-Inputs & Buttons (`5px`).
  - Design-Editor-Fallbacks in `misc/styles.php` von altem Petrol auf Smaragdgrün (`#14532d` / `#166534`) umgestellt.
- **11-Farben-Standardstyles komplett harmonisiert (`themes/default/theme.css`, `assets/css/base.css`):**
  - Vollständige Preset-Variablen (`--mnc-hero-grad`, `--mnc-tint-head`, `--mnc-tint-th`, `--mnc-tint-row`, `--mnc-tint-row-alt`, `--mnc-tint-hover`, `--mnc-tint-soft`, `--mnc-tint-border`, `--mnc-tint-accent`, `--mnc-tint-ink`, `--mnc-btn-grad`, `--mnc-btn-grad-hover`, `--mnc-btn-border`) für alle 11 Standardstyles in `themes/default/theme.css`.
  - Sämtliche Hero-Banner, Foren-Karten, Kategorie-Köpfe, Tabellen, Statistik-Tabs, Suche, Favoriten, Compose-/Antwort-/Bearbeiten-Karten, `Gehe zu:`-Leisten und Primär-Buttons innerhalb von `body.mnc-classic-body` färben sich automatisch in der exakten Preset-Farbe (während `mynextgamingV3 Hell/Dunkel` zu 100 % unverändert im Smaragd-Stil bleibt).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/assets/css/acp.css`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/theme.css`
- `upload_files/app/Admin/views/misc/styles.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **213/213** PHP-Dateien fehlerfrei (`0` Fehler) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (249 Dateien, 798,0 KB) · `MyNextCMS-1.0.0.zip` (306 Dateien, 2.120,2 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY245=OK` · Headless-Firefox-Screenshots vom ACP (`live245_acp.png`) sowie den Standardstyles **Blau** (`live245p_blue.png`) und **Rot** (`live245p_red.png`) verifiziert (`HTTP 200 OK`).


---

## Schritt 246 – 27.12.2026: 1:1 ACP-Kopf- & Fußzeilen-Optik (Anthrazit-Topbar mit Bernstein-Links & smaragdgrüne Fußleisten mit Grün/Weiß-Buttons)

### Ziel
Umsetzung der 1:1-Optik der ACP-Kopf- und Fußzeilen laut Screenshots `13-34-05` & `13-51-45`:
- **Edle Anthrazit-ACP-Kopfzeile (`app/Admin/views/layout.php`, `assets/css/acp.css`):**
  - Dunkelgrauer Verlauf (`#323633 → #1c1f1d`) mit dezenter dunkler Unterkante, links `MyNextCMS ACP | MyNextCMS 1.0.0 (PHP 8.5 Edition)`, rechts zweizeilig `Angemeldet als: <Name> | Abmelden | Private Nachrichten | Webseite` in Bernstein-Gold (`#e8a838`, Hover `#fde047`, ohne klobige Boxen) und Datum/Uhrzeit in Silber-Grau darunter.
  - Aktive aufgeklappte Hauptgruppe in der weißen Sidebar in warmem Bernstein-Orange (`#d97706`) hervorgehoben.
- **Smaragdgrüne Panel-Köpfe & Fußleisten (`assets/css/acp.css`):**
  - Tiefes Smaragd-Waldgrün (`#1d6b2d → #114b1c`) für Panel-Kopfzeilen (`border-radius: 7px 7px 0 0`) und Fußleisten (`.mnc-edit-footbar`, `.mnc-cfg-submitbar`, `border-radius: 0 0 6px 6px`).
  - Auf den dunkelgrünen Fußleisten klare Kontrast-Buttons: leuchtend-smaragdgrüner Primär-Button (`Speichern` / `Importieren`) neben reinweißem Sekundär-Button (`Zurücksetzen` / `Abbrechen`, `#ffffff` mit dunkelgrüner fetter Schrift).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Admin/views/layout.php`
- `upload_files/assets/css/acp.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **213/213** PHP-Dateien fehlerfrei (`0` Fehler) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (249 Dateien, 798,1 KB) · `MyNextCMS-1.0.0.zip` (306 Dateien, 2.120,3 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/admin/`):** `DEPLOY246=OK` · Headless-Firefox-Screenshots (`live246_users.png` & `live246_foot.png`) direkt gegen Screenshots `13-34-05` & `13-51-45` verifiziert (`HTTP 200 OK`).


---

## Schritt 247 – 27.12.2026: Abgenommene 1:1 ACP-Smaragd-Optik & dynamische 11-Farben-Synchronisation zwischen Frontend-Standardstyle und ACP

### Ziel
Umsetzung der vom Nutzer per 1:1-Desktop-Vorschau abgenommenen ACP-Optik (`Vorschau_ACP_Smaragd_users.png` & `Vorschau_ACP_Smaragd_form.png` nach Ausschnitt `14-05-17`) inkl. dynamischer Farbsynchronisation mit dem aktiven Frontend-Standardstyle:
- **Abgenommene 1:1 ACP-Balken- & Karten-Optik (`assets/css/acp.css`):**
  - Farbige ACP-Kopfzeile oben bleibt vollständig erhalten.
  - Abgerundete `8px`-Admin-Karten mit tiefem 3-Stop-Balkenverlauf, leuchtender **2px-Oberkante** (`border-top: 2px solid var(--mnc-acp-head-line)`), `border-radius: 7px 7px 0 0` und großzügiger Höhe (`9px 15px`).
  - Tiefe Fußleisten (`.mnc-edit-footbar`, `.mnc-cfg-submitbar`) mit farbigem Primär-Button neben reinweißem Sekundär-Button (`Abbrechen` / `Zurücksetzen`).
- **Dynamische 11-Farben-ACP-Synchronisation (`app/Core/AdminApp.php`, `app/Admin/views/layout.php`, `assets/css/acp.css`):**
  - `AdminApp::shareViewData()` ermittelt automatisch den aktiven Frontend-Standardstyle (`$acpPreset = $this->app->resolvedTheme() === 'mynextgaming' ? 'green' : $this->app->resolvedPreset()`) und setzt `<html data-acp-preset="...">`.
  - Alle **11 Farb-Paletten** (`green`/Smaragd, `petrol`, `blue`, `orange`, `red`, `violet`, `pink`, `brown`, `sand`, `silver`, `black`) steuern Topbar, Panel-Köpfe, Fußleisten, Tabellenköpfe, Zebra-Zeilen, Hover, Buttons, Links, Pills, Kippschalter und aktive Sidebar-Markierung durchgängig.
  - Auch `AdminApp::renderReauthGate()` auf den modernen Smaragd-Stil umgestellt.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/app/Core/AdminApp.php`
- `upload_files/app/Admin/views/layout.php`
- `upload_files/assets/css/acp.css`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **213/213** PHP-Dateien fehlerfrei (`0` Fehler) · **149/149 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (249 Dateien, 801,2 KB) · `MyNextCMS-1.0.0.zip` (306 Dateien, 2.123,4 KB) · Theme-ZIP & **19** Addon-ZIPs neu gebaut.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/admin/`):** `DEPLOY247=OK` · `CSS247_FIX=OK` · Live-Screenshots für **Smaragd** (`live247_emerald_fix.png`) und **Violett** (`live247_violet.png`) verifiziert (`HTTP 200 OK`).

- **Hotfix `DEPLOY247B=OK` (`App.php`, `AdminApp.php`, `DesignMediaController.php`):** `App::refreshActiveTheme()` wird nun in `AdminApp::shareViewData()` nach `Session::start()` erneut aufgerufen (damit der Frontend-Design-Switcher sofort im ACP greift), und `DesignMediaController::activateDesignByKey()` leert `$_SESSION['_mnc_theme_choice']`, damit ein im ACP neu aktiviertes Design sofort global im ACP & Frontend sichtbar wird (`HTML_TAG=<html lang="de" data-acp-preset="violet">` live verifiziert).
- **Feinschliff `DEPLOY247C=OK` (`assets/css/acp.css`):** Die `3px`-Akzentlinie (`border-top: 3px solid var(--mnc-acp-head-line)`) liegt jetzt direkt auf der äußeren abgerundeten Karte (`border-radius: 9px 9px 7px 7px`) über dem `6px`-abgerundeten Balkenkopf – exakt wie in der Nahaufnahme `14-24-22` in allen 11 Farb-Presets (live verifiziert per `live247c_emerald.png` & `live247c_violet.png`).
- **Dashboard- & Vollabdeckung `DEPLOY247D=OK` (`assets/css/acp.css`):** Die `3px`-Oberlinie (`border-top: 3px solid var(--mnc-acp-head-line) !important`) und der 1:1-Kopf-/Fußzeilen-Stil greifen jetzt auch auf `.mnc-dash-card` / `.mnc-dash-head` (ACP Übersicht: *Schnellfinder* & *Neue Benutzer / Neue Inhalte*), `.mnc-poll-card` / `.mnc-poll-head` sowie alle weiteren ACP-Subheads & Fußleisten (live verifiziert per `live247d_emerald.png` & `live247d_violet.png`).



---

## Schritt 248 – 27.12.2026: 1:1 FAQ-Seite (Layout, Antwort-Karte mit `Schließen`/`Aktiv`, Kategorie-Ansicht, Sortierung, Standardstyle-Farben & BB-Code-FAQ-Bereinigung)

### Ziel
Vollständige 1:1-Angleichung der FAQ-Seite (`?route=faq`) an `mynextgaming.de` nach Nutzer-Screenshot `14-32-35` inkl. aller Funktionen (Übersicht, Kategorie-Ansicht, eigene Antwort-Karte oben), gleich hoher 2-Spalten-Karten, alphabetischer Sortierung, 11-Standardstyles-Farbharmonie und Clean-Room-Bereinigung der 3 alten Platzhalter-FAQs (`{faq_incl_01..03}`).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **1:1 FAQ-Shell, Kategorie- & Antwort-Ansicht (`SiteController::faq()`, `themes/default/views/site/faq.php`, `assets/css/base.css`):**
   - Einheitliche weiße `.mnc-faq-shell`-Umrahmung um Hero, Kategorie-Tab-Leiste und Body.
   - **Kategorie-Ansicht (`?route=faq&cat=<id>`):** Hero-Titel ergänzt um `· <Kategorie>` (`.mnc-faq-hero-sub`), rechts erscheint neben dem Zähler-Badge der Button **`← Alle Kategorien`**; die gewählte Kategorie steht in voller Breite (`.is-single`).
   - **Antwort-Ansicht (`?route=faq&cat=<id>&id=<faqId>`, inkl. Alias `catid`/`answer`):** Zeigt über der Fragenliste eine eigene abgesetzte **Antwort-Karte (`.mnc-faq-answer-card`)** mit 3px-Oberlinie, Kategorie-Kicker, großer Fragen-Überschrift, **`Schließen`-Pill-Button** rechts (`?route=faq&cat=<id>`) und sauber gerendertem BBCode-Antworttext (inkl. kompakter `.mnc-bb-table`- & Inline-Code-Darstellung). In der Fragenliste darunter bleibt die geöffnete Frage farbig hervorgehoben mit einem **`Aktiv`-Badge** rechts.
   - **2-Spalten-Übersicht:** `align-items: stretch` + `height: 100%` auf `.mnc-faq-card`, sodass linke & rechte Karte einer Zeile stets exakt gleich hoch sind (z. B. `Teamspeak` neben `Persönlicher Bereich`); 3px-Akzent-Oberlinie auf jeder Karte; Kategorietitel im Kartenkopf in der Übersicht als Direktlink zur Kategorie.
2. **Alphabetische Kategorie- & Fragen-Sortierung (`Models\Faq::listItems()`):**
   - `ORDER BY c.sorting ASC, c.title ASC, f.sorting ASC, f.question ASC, f.id ASC`, damit Kategorien (`Allgemein`, `BB-Codes`, `Persönlicher Bereich`, `Teamspeak`) und Fragen (z. B. `Bildergröße?` → `Clan Regeln?` → `Foren Regeln?`) 1:1 sortiert erscheinen.
3. **11-Standardstyles-Farbharmonie (`themes/default/theme.css`):**
   - Alle `.mnc-faq-*`-Elemente (3px-Oberlinie, Karten- & Antwortköpfe, aktive Tab-Pill, Pfeile, Hover-/Aktiv-Zeilen, `Aktiv`-Badge, `Schließen`-Hover) nutzen in `body.mnc-classic-body` durchgängig `--mnc-tint-*` & `--mnc-btn-grad`, während `mynextgamingV3 Hell/Dunkel` smaragdgrün bleibt.
4. **Clean-Room-Bereinigung der 3 Live-BB-Code-FAQs (`mnc_faqs` #17, #18, #2):**
   - Ersetzung der defekten Roh-Platzhalter (`{faq_incl_01..03}` und escaped `<img>`-Untertitel) durch vollständige, im ACP frei bearbeitbare Clean-Room-BBCode-Referenztabellen für **Die Standard BB-Code-Funktionen** (`#17`), **Denksmilie BBCode/FSK** (`#18`) und **Videos** (`#2`).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Models/Faq.php`
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/themes/default/views/site/faq.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/theme.css`
- `tests/run_tests.php` *(Test #135 aktualisiert + neuer End-to-End-Test #150 für 1:1 FAQ)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **213/213** PHP-Dateien fehlerfrei (`0` Fehler) · **150/150 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (249 Dateien, 802,3 KB) · `MyNextCMS-1.0.0.zip` (306 Dateien, 2.124,5 KB) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, 1.218,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `DEPLOY248_DONE` · `FAQ_BBCODE_UPDATED=3` · `FIX_CAT_ORDER_DONE` · Headless-Firefox-Screenshots (`mnc_faq248_idx2.png`, `mnc_faq248_ans1.png`, `mnc_faq248_bbcode.png`) direkt gegen `mynextgaming.de` verifiziert (`HTTP 200 OK`).



---

## Schritt 249 – 27.12.2026: Saubere AddOn-Entkopplung der FAQ-Einträge (`plugin_slug` + automatisches Seeding/Ein-/Ausblenden in `ts3-discord-viewer`, `clan-squads` & `video-library`)

### Ziel
Umsetzung des Nutzerwunsches, AddOn-bezogene FAQ-Kategorien und -Fragen im Grundpaket nicht vorab anzuzeigen, sondern erst automatisch mit dem jeweiligen 1-Klick-AddOn einzutragen und einzublenden.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Schema & Core-Filter (`Core\Schema`, `Models\Faq`, `Controllers\SiteController`):**
   - Neue Spalte `plugin_slug VARCHAR(64) NOT NULL DEFAULT ''` in `mnc_faq_categories` und `mnc_faqs` (inkl. Auto-Upgrade via `Schema::ensureUpToDate()` für MySQL & SQLite).
   - `Faq::listCategories(?array $activePluginSlugs)` & `Faq::listItems(..., ?array $activePluginSlugs)` zeigen im Frontend (`SiteController::faq()`) ausschließlich Core-FAQs (`plugin_slug = ''`) sowie FAQs aktuell aktiver Plugins an (`$activePlugins = array_keys($this->app->plugins()->booted())`).
   - Neue idempotente Plugin-Helper in `Faq`: `syncPluginCategory()`, `seedPluginItem()`, `hasPluginEntries()` und `removePluginEntries()` – bei Deaktivierung bleiben individuelle ACP-Anpassungen erhalten und werden nur ausgeblendet; bei Deinstallation werden ausschließlich die zum Plugin gehörenden Einträge/Kategorien entfernt (Core-Kategorien wie `Allgemein` und `BB-Codes` bleiben unangetastet).
2. **AddOn-FAQ-Seeding & Cleanup (0 Core-Patches):**
   - `plugins/ts3-discord-viewer/Plugin.php`: legt Kategorie **`Teamspeak`** + 3 TS3-FAQs an bzw. räumt sie bei Uninstall sauber auf.
   - `plugins/clan-squads/Plugin.php`: legt **`Clan Regeln?`** in `Allgemein` an bzw. entfernt sie bei Uninstall.
   - `plugins/video-library/Plugin.php`: legt **`Videos`** in `BB-Codes` an bzw. entfernt sie bei Uninstall.
3. **Live-DB-Zuordnung (`http://mynextcms.de/`):**
   - Bestehende Live-Einträge wurden ohne Datenverlust per `plugin_slug` zugeordnet: `15 × [CORE]` (`Allgemein`: 2, `BB-Codes`: 3, `Persönlicher Bereich`: 10), `3 × [ts3-discord-viewer]` (`Teamspeak`), `1 × [clan-squads]` (`Clan Regeln?`) und `1 × [video-library]` (`Videos`).

### Erstellte / geänderte Dateien (7 Dateien)
- `upload_files/app/Core/Schema.php`
- `upload_files/app/Models/Faq.php`
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/plugins/ts3-discord-viewer/Plugin.php`
- `upload_files/plugins/clan-squads/Plugin.php`
- `upload_files/plugins/video-library/Plugin.php`
- `tests/run_tests.php` *(neuer End-to-End-Test #151 für AddOn-FAQs: Grundpaket → Aktivierung → Deaktivierung → Uninstall)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **213/213** PHP-Dateien fehlerfrei (`0` Fehler) · **151/151 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (249 Dateien, 803,4 KB) · `MyNextCMS-1.0.0.zip` (306 Dateien, 2.126,7 KB) · Theme-ZIP (17 Dateien, 1.218,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `MIGRATE249_OK` · `ALL249_DONE` · Live-Screenshot `mnc_faq249_core.png` verifiziert (`2 Kategorien · 5 Fragen` für Gäste im Grundpaket; `Teamspeak`, `Clan Regeln?` & `Videos` sauber ausgeblendet bis zur AddOn-Aktivierung).



---

## Schritt 250 – 27.12.2026: 1:1 Visuelle BB-Code-FAQ-Referenzkarten (`FaqHelpRenderer`: 2-reihige Toolbar-Vorschau + 3-Spalten-Tabelle)

### Ziel
Umsetzung der 1:1-Optik für die BB-Code-Hilfe-FAQs nach Nutzer-Screenshot `14-54-04` (`Die Standard BB-Code-Funktionen`, `Denksmilie BBCode/FSK` sowie `Videos` im AddOn `video-library`) – 100 % Clean-Room ohne fremde Grafiken und voll adaptiv für alle 11 Standardstyles & Dark-Mode.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Eigener Clean-Room-Renderer (`app/Services/FaqHelpRenderer.php`):**
   - Rendert für die 3 Vorlagen-Tokens `{mnc_faq_bbcode_standard}`, `{mnc_faq_bbcode_extended}` und `{mnc_faq_bbcode_videos}` jeweils:
     - **2-reihige Editor-Toolbar-Vorschau** mit eigenen CSS-/SVG-Mini-Buttons, bei der genau die zur jeweiligen FAQ gehörenden Button-Gruppen blau markiert (`.is-focus`) und die übrigen dezent abgeblendet (`.is-dim`) sind.
     - **Grüner bzw. Preset-farbiger Balkenkopf** (`Standard BB-Codes im Editor`, `Erweiterte BB-Codes, Dateianhänge & Community-Funktionen`, `Hilfe zur Einbindung von Videos (HTML5-Player)`).
     - **3-Spalten-Referenztabelle** (Icon-Button | Live-Darstellung inkl. grüner Zitat-Box, Links & mehrfarbigem `Farbe` | Beschreibung + leicht lesbarer Monospace-BB-Code) bzw. 3 strukturierte Video-Blöcke mit Code-Box rechts.
2. **Einbindung & Live-Daten (`SiteController.php`, `plugins/video-library/Plugin.php`, `base.css`, `themes/default/theme.css`):**
   - `SiteController::faq()` löst die 3 Tokens vor dem normalen BBCode-Parser auf (normale Freitext-/BBCode-FAQs bleiben voll erhalten).
   - `video-library/Plugin.php` nutzt `FaqHelpRenderer::TOKEN_VIDEOS` für die AddOn-FAQ `Videos`.
   - Live-DB `#17`, `#18` und `#2` auf die 3 Tokens umgestellt (`FAQ_TPL250_OK`).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Services/FaqHelpRenderer.php` *(NEU)*
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/theme.css`
- `upload_files/plugins/video-library/Plugin.php`
- `tests/run_tests.php` *(Test #150 erweitert um Prüfung der 3 BB-Code-Referenzkarten)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **214/214** PHP-Dateien fehlerfrei (`0` Fehler) · **151/151 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (250 Dateien, 809,4 KB) · `MyNextCMS-1.0.0.zip` (307 Dateien, 2.132,4 KB) · Theme-ZIP (17 Dateien, 1.218,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `FAQ_TPL250_OK` · `ALL250_DONE` · Headless-Firefox-Screenshots `mnc_faq250_std.png` & `mnc_faq250_ext.png` direkt gegen Screenshot `14-54-04` verifiziert (`HTTP 200 OK`).



---

## Schritt 251 – 27.12.2026: 1:1 FAQ Lead-Box mit 32×32px 3D-Glanz-Icons (Persönlicher Bereich & Text-Untertitel)

### Ziel
Umsetzung der 1:1 Lead-Box mit linker grüner 3px-Akzentlinie und großem 32×32px 3D-Glanz-Icon über dem Antworttext der FAQ (insbesondere für alle 10 Einträge unter **Persönlicher Bereich** nach Nutzer-Screenshot `15-15-02`) – 100 % Clean-Room ohne alte `fx/icons/vista/`-Fremdgrafiken.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Clean-Room Lead-Box-Renderer (`Services\FaqHelpRenderer::renderSubtitleLead()`):**
   - Erkennt `[icon=<key>]`-Tokens (`user`, `image`, `settings`, `star`, `users`, `book`, `mail`, `palette`) und rendert sie als `.mnc-faq-lead-box.is-icon` mit `Icons::svg($key, 32)`.
   - Automatisches Clean-Room-Fallback-Mapping für eventuell importierte `[IMG].../<icon>.png[/IMG]`-Untertitel auf eigene 3D-Glanz-SVGs.
   - Reguläre Text-Untertitel (z. B. `my.Next Gaming - Foren Regeln`) erscheinen stilgerecht als `.mnc-faq-lead-box.is-text`.
2. **Styling & 11-Standardstyles-Harmonisierung (`base.css`, `themes/default/theme.css`, `views/site/faq.php`, `SiteController.php`):**
   - Dezenter hellgrün-grauer Hintergrund, feiner Rahmen, `3px` farbige linke Akzent-Leiste; automatische Farbanpassung in allen 11 Standardstyles & im Dark-Mode.
3. **Live-DB-Migration (`http://mynextcms.de/`):**
   - Alle 10 Einträge in **Persönlicher Bereich** (`#7`–`#16`) sauber auf `[icon=...]` umgestellt (`FAQ_ICONS251_OK`, 0 Fremd-Icon-Pfade in `mnc_faqs`).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Services/FaqHelpRenderer.php`
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/themes/default/views/site/faq.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/theme.css`
- `tests/run_tests.php` *(Test #150 erweitert um Lead-Box-Prüfung für `[icon=...]` & Legacy-Fallback)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **214/214** PHP-Dateien fehlerfrei (`0` Fehler) · **151/151 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (250 Dateien, 810,0 KB) · `MyNextCMS-1.0.0.zip` (307 Dateien, 2.133,1 KB) · Theme-ZIP (17 Dateien, 1.218,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 Dateien hochgeladen und alle 10 `Persönlicher Bereich`-FAQs aktualisiert (`FAQ_ICONS251_OK`).



---

## Schritt 252 – 27.12.2026: Grundpaket-Feinschliff nach Voll-Audit Punkt 1 & 2 (`[IMGLIGHT]`, Download-Hero, 11-Standardstyles-Restbindung & systemweite ACP-3D-Glanz-Icons)

### Ziel
Vollständige Bereinigung aller im systematischen Grundpaket-Audit (26 Frontend-Routen + alle 56 ACP-Views) entdeckten Restpunkte für einen 100 % runden Grundpaket-Abschluss.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Frontend-Fixes (`Bbcode.php`, `base.css`, `themes/default/theme.css`):**
   - **`[imglight]...[/imglight]`-Support:** `Bbcode::toHtml()` löst den Lightbox-Kurztag (wie `[img]`/`[lightbox]`) XSS-sicher als Lightbox-Bild auf (`LIVE_IMGLIGHT_REMAINING=False`); `Bbcode::toPlainText()` bereinigt ihn ebenfalls.
   - **Downloadarchiv-Hero:** `.mnc-p2-hero-top { width: 100%; }` behebt die eingerückte Überschrift auf allen Archiv-/Download-/News-Seiten.
   - **11-Standardstyles-Vollabdeckung:** `.mnc-p2-pill.is-cta`, `.mnc-p2-dl-box`, `.mnc-uc-welcome` und `.mnc-lightbox-close` auf `--mnc-btn-grad` / `--mnc-tint-accent` / `--mnc-hero-grad` gebunden.
2. **ACP-Design- & Farb-Harmonisierung (`assets/css/acp.css`, 4 ACP-Views):**
   - Die 3 verbliebenen Spezial-Klassen `.mnc-cm-head`, `.mnc-sig-tile` / `.mnc-sig-tile-head` und `.mnc-member-card` in die `3px`-Oberlinien- & 11-Farben-Synchronisation aufgenommen.
   - Design-Inline-Grüntöne in `community/polls.php`, `config/maintenance.php`, `forum/smilies.php` und `misc/backup.php` auf `var(--mnc-acp-*)` umgestellt (semantische Ampelfarben wie gdLib-OK bleiben grün).
3. **Systemweite 3D-Glanz-Aktions-Icons (`.mnc-acp-icobtn`) in 15 weiteren ACP-Tabellen-Views:**
   - `faq/index.php`, `content/categories.php`, `content/broken_reports.php`, `content/links.php`, `content/submissions.php`, `content/wrappers.php`, `forum/notices.php`, `forum/prefixes.php`, `forum/ranks.php`, `navigation/menus.php`, `users/profile_fields.php`, `misc/teasers.php` sowie `community/calendar.php`, `community/gallery.php`, `community/shoutbox.php` einheitlich auf die kompakten 3D-Glanz-Aktions-Icons (`edit`, `trash`, `check`, `eye` mit `title`/`aria-label`) umgestellt.

### Erstellte / geänderte Dateien (24 Dateien)
- `upload_files/app/Services/Bbcode.php`
- `upload_files/assets/css/base.css`
- `upload_files/assets/css/acp.css`
- `upload_files/themes/default/theme.css`
- 19 ACP-Views unter `upload_files/app/Admin/views/` *(s. o.)*
- `tests/run_tests.php` *(Test #151 um `[IMGLIGHT]`-Lightbox- & Klartext-Prüfung erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **214/214** PHP-Dateien fehlerfrei (`0` Fehler) · **151/151 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (250 Dateien, 811,1 KB) · `MyNextCMS-1.0.0.zip` (307 Dateien, 2.134,1 KB) · Theme-ZIP (17 Dateien, 1.218,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `REMOTE_UNPACK_OK` · `LIVE_IMGLIGHT_REMAINING=False` · Downloadarchiv-Hero live per `aud_downloads252.png` verifiziert.



---

## Schritt 253 – 27.12.2026: Grundpaket-Frischinstallations-Feinschliff (`Faq::seedDefaults()`, dynamisches `install.php`-Design-Dropdown, 54 Tabellen & vollständige Upload-Ordner)

### Ziel
Umsetzung der 4 beim isolierten Frischinstallations-Check von `MyNextCMS-1.0.0-Core.zip` gefundenen Verbesserungen, damit das Grundpaket auch ohne Datenimport out-of-the-box zu 100 % vollständig und stimmig startet.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Idempotente Grundpaket-FAQs (`Models\Faq::seedDefaults()`):**
   - Legt bei leerer `mnc_faq_categories` automatisch **3 Core-Kategorien** & **15 neutrale Grundpaket-FAQs** an (`Allgemein`: *Bildergröße?*, *Forenregeln* · `BB-Codes`: *Bilder hochladen?*, *Die Standard BB-Code-Funktionen* via `{mnc_faq_bbcode_standard}`, *Erweiterte BB-Codes & Smilies* via `{mnc_faq_bbcode_extended}` · `Persönlicher Bereich` [`min_role = 'user'`]: alle 10 Einträge inkl. `[icon=...]` 3D-Glanz-Lead-Boxen). Überschreibt niemals bestehende Daten.
2. **Installer-Feinschliff (`install.php`, `Services\Installer.php`):**
   - `Installer::ensureDirectories()` erstellt ab sofort auch `uploads/hosted`, `uploads/catimages`, `uploads/signatures` und `uploads/ranks` direkt beim Setup.
   - `install.php` Schritt 3 bietet direkt alle **11 Standard-Farbdesigns** (`default:petrol` bis `default:black`) an und ergänzt `MyNextGaming V3 (Hell/Dunkel)` dynamisch nur dann, wenn `themes/mynextgaming/` im Paket vorhanden ist (`Installer::runDatabaseSetup()` speichert `site_theme` & `theme_preset` sauber getrennt).
   - `install.php` Schritt 4 zeigt dynamisch `count(Schema::tables())` (**`Alle 54 Datenbanktabellen`**) statt der veralteten Zahl `19`.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/app/Models/Faq.php`
- `upload_files/app/Services/Installer.php`
- `upload_files/install.php`
- `tests/run_tests.php` *(neuer End-to-End-Test #152 für Frischinstallation `Faq::seedDefaults()`, Idempotenz & Gast-/Mitglieder-Zähler)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **214/214** PHP-Dateien fehlerfrei (`0` Fehler) · **152/152 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (250 Dateien, 813,2 KB) · `MyNextCMS-1.0.0.zip` (307 Dateien, 2.136,3 KB) · Theme-ZIP (17 Dateien, 1.218,2 KB) · **19** Addon-ZIPs.
- **Frischinstallations-Verify & Live-Sync:** Isolierter `Core.zip`-Neustart zeigt jetzt direkt `2 Kategorien · 5 Fragen` für Gäste (`3 Kategorien · 15 Fragen` für Mitglieder) im Petrol-Design (`fresh_faq253.png` verifiziert); `Faq.php` & `Installer.php` live synchronisiert (`install.php` bleibt auf Live entfernt).



---

## Schritt 254 – 27.12.2026: Zentraler Clean-Room SVG-Länderflaggen-Service (`Services\Flags`) für Grundpaket & alle AddOns

### Ziel
Aufbau eines zentralen, wiederverwendbaren Clean-Room-Länderflaggen-Services im Grundpaket (0 Fremd-GIFs/-PNGs, 0 Redundanz über AddOns), der sofort im Core (*Mitgliederliste, Öffentliches Profil, Forenbeiträge*) sowie anschließend von allen AddOns (*Memberliste, Warplaner, Turniere, Gameserver, Usermap*) mitgenutzt wird.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Neuer Service `upload_files/app/Services/Flags.php`:**
   - **37 gestochen scharfe 4:3 Vektor-Flaggen** mit abgerundeten Ecken, feinem Rahmen und 3D-Glanz-Verlauf (`DE`, `AT`, `CH`, `LU`, `LI`, `BE`, `NL`, `FR`, `IT`, `PL`, `CZ`, `DK`, `SE`, `NO`, `FI`, `ES`, `PT`, `GB`, `IE`, `US`, `CA`, `HU`, `SK`, `SI`, `HR`, `GR`, `RO`, `BG`, `UA`, `RU`, `TR`, `JP`, `KR`, `AU`, `BR`, `EU` + Globus `INT`).
   - Intelligentes `Flags::resolveCode()`: erkennt 2-stellige ISO-Codes, 3-stellige Alt-Codes (`DEU`, `AUT`, `CHE`, `GBR`, `USA` …), Dateinamen (`DEU.png`), deutsche/englische Ländernamen sowie **alle deutschen & österreichischen Bundesländer und Schweizer Kantone** (inkl. Bundesland-Kürzeln wie `SH`, `HE`, `BB`, `BY`, `NW`).
   - Komfort-API: `Flags::svg()`, `Flags::forUser()`, `Flags::label()`, `Flags::supportedCodes()`.
2. **Core-Integration (`members.php`, `show.php`, `topic.php`, `base.css`):**
   - Mitgliederliste zeigt jetzt farbige 22×16px SVG-Flaggen mit Regions-Tooltip statt grauer Text-Kürzel.
   - Öffentliches Profil (Hero-Chip & Account-Infos) und Foren-Autorenspalte zeigen die passende Flagge direkt vor der Herkunft.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Services/Flags.php` *(NEU)*
- `upload_files/themes/default/views/profile/members.php`
- `upload_files/themes/default/views/profile/show.php`
- `upload_files/themes/default/views/forum/topic.php`
- `upload_files/assets/css/base.css`
- `tests/run_tests.php` *(neuer End-to-End-Test #153 für `Flags` & Anzeige in Mitgliederliste/Profil)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **215/215** PHP-Dateien fehlerfrei (`0` Fehler) · **153/153 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 818,2 KB) · `MyNextCMS-1.0.0.zip` (308 Dateien, 2.141,3 KB) · Theme-ZIP (17 Dateien, 1.218,2 KB) · **19** Addon-ZIPs.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `REMOTE254_OK` · `ALL254_DONE` · Live-Screenshots `live_flags_members.png` & `live_flags_profile.png` verifiziert.



---

## Schritt 255 – 27.12.2026: Alle 16 deutschen & 9 österreichischen Bundesland-Flaggen in `Services\Flags` (62 Vektor-Flaggen)

### Ziel
Erweiterung des zentralen Flaggen-Services `Services\Flags` auf echte, eigene Bundesland-Flaggen (z. B. **Schleswig-Holstein** Blau-Weiß-Rot statt Deutschland-Flagge, sobald ein Bundesland in der Herkunft hinterlegt ist).

### Getroffene Architektur- & Umsetzungsentscheidungen
- **Alle 16 deutschen Bundesländer (`DE-BW` bis `DE-TH`)** inkl. Schleswig-Holstein (Blau-Weiß-Rot), Bayern, Berlin (mit Bären-Emblem), Bremen (Speckflagge), Hamburg (3-Turm-Burg), Hessen, NRW, Niedersachsen, Rheinland-Pfalz, Saarland, Sachsen, Sachsen-Anhalt, Thüringen, Brandenburg & Mecklenburg-Vorpommern sowie **alle 9 österreichischen Bundesländer (`AT-1` bis `AT-9`)** als gestochen scharfe 4:3 Clean-Room-Vektor-SVGs ergänzt (**62 Flaggen insgesamt**).
- `Flags::resolveCode()` priorisiert spezifische Bundesländer/Kürzel (`Schleswig-Holstein`/`SH` → `DE-SH`, `Hessen`/`HE` → `DE-HE`, `Brandenburg`/`BB` → `DE-BB`, `Tirol` → `AT-7`) vor der allgemeinen Landesflagge.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/app/Services/Flags.php`
- `tests/run_tests.php` *(Test #153 um Bundesland-Flaggen-Prüfung `DE-SH`, `DE-BY`, `AT-7` erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **215/215** PHP-Dateien fehlerfrei (`0` Fehler) · **153/153 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 819,7 KB) · `MyNextCMS-1.0.0.zip` (308 Dateien, 2.142,7 KB) · Theme-ZIP & **19** Addon-ZIPs.
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `ALL255_DONE` · Live-Screenshots `live_flags255_profile.png` (Schleswig-Holstein Blau-Weiß-Rot im Profil) & `live_flags255_members.png` (verschiedene Bundesland-Flaggen in der Mitgliederliste) verifiziert.




---

## Schritt 256 – 27.12.2026: AddOn-Runde Paket A – AddOn #1 `top-login-bar` (Top-Login- & Quick-Action-Leiste 1:1 Clean-Room)

### Ziel
Vollständiger 1:1 Clean-Room-Ausbau von **AddOn #1 (`top-login-bar`)** ohne jegliche Funktions-Kürzung und ohne Core-Patches – basierend auf abgenommener Desktop-Vorschau (`Vorschau_Addon_TopLoginBar.png`), mit 100 % Wiederverwendung der zentralen Core-Services (`Services\Icons`, `Services\StatusColors`, `Core\Security`, `Core\Auth`, `Models\Pm`) sowie striktem Schutz der eigenen PNG-Topbar-Icons im Theme `mynextgaming` (Dunkel & Hell).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Vollständige 1:1-Konfiguration (`mnc_config`, Gruppe `plugin_top_login_bar`):**
   - `plug_tlb_enable` (Aktiviert/Deaktiviert), `plug_tlb_style` (`auto` für automatische Übernahme aller 11 Standardstyles über `--mnc-nav-bg`/`--mnc-primary`, `dark`, `light`, `primary`), `plug_tlb_compact` (Icon + Text vs. Kompakt-Icons mit Tooltip), `plug_tlb_avatar` (runder 22px-Avatar aus `avatar_path` oder Initialen-Kreis), `plug_tlb_greeting` + `plug_tlb_welcome`, `plug_tlb_member`, `plug_tlb_show_register`, `plug_tlb_force_all_themes`.
   - Einmalige CSS-Injektion pro `App`-Instanz (`spl_object_id`) mit explizitem Kontrast-Schutz (`a.mnc-tlb-ico { color: #f8fafc; }` auf dunklen Varianten) sowie Rückwärtskompatibilitäts-Klasse `mnc-addon-tlb`.
2. **Frontend-Hook `layout.before_header` & Seitenbox-Widget `top_login_box`:**
   - **Mitglieder-Modus:** Alle 5 zentralen 3D-Glanz-Icon-Buttons (**Abmelden** per CSRF-POST, **Mitglieder** schaltbar, **Profil**, **PN** mit rotem Live-Badge `data-mnc-pm-badge`, **ACP** nach `acp.access`), Begrüßungstext, runder 22px-Avatar-/Initialen-Kreis und Benutzername in dynamischer Statusfarbe.
   - **Gast-Modus:** Direktes CSRF-Login-Formular (`identifier`, `password`, `Anmelden`), **Passwort?**- und **Registrieren**-Button sowie Smartphone-Aufklapp-Toggle (`<= 680 px`).
   - **MyNextGaming-V3-Schutz:** Bei aktivem Theme `mynextgaming` (Dunkel & Hell) wird die Leiste standardmäßig nicht doppelt gerendert, sodass die eigenen PNG-Icons unter `themes/mynextgaming/assets/toplogin/` 100 % unverändert bleiben (nur über `plug_tlb_force_all_themes` erzwingbar).
   - **Seitenbox-Widget `top_login_box`:** Kompaktes Schnell-Login- & Mitglieder-Quickbox-Widget für linke/rechte Seitenleiste.
3. **ACP-Konfiguration (`route=top-login-bar`):**
   - Einheitliches Smaragd-/11-Farben-ACP-Design (`mnc-card`, `mnc-edit-table`, `mnc-edit-row`, `mnc-edit-footbar`) inkl. **Speichern** & **Zurücksetzen** auf Standardwerte.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/plugins/top-login-bar/Plugin.php`
- `upload_files/plugins/top-login-bar/plugin.json` *(Version `1.1.0`)*
- `tests/run_tests.php` *(neuer End-to-End-Test #154: Gast-/Mitglieder-Modus, Avatar, PN-Badge, 11-Styles, Kompakt-Modus, MyNextGaming-Schutz, Widget `top_login_box`, ACP Speichern & Zurücksetzen)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **215/215** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **154/154 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 819,7 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (308 Dateien, 2.146,0 KB) · Theme-ZIP (17 Dateien, 1.218,2 KB) · **19** Addon-ZIPs (aktualisiert: `MyNextCMS-Addon-top-login-bar-1.0.0.zip`, 6,9 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `top-login-bar` live in `mnc_plugins` aktiviert (`LIVE_PLUGINS_ACTIVE=legacy-importer,top-login-bar`, `LIVE_TLB_STYLE=auto`), Live-Checks bestanden (`MNG_DARK_STATUS=200 HAS_PNG=True HAS_DUP_TLB=False`, `MNG_LIGHT_STATUS=200 HAS_PNG=True HAS_DUP_TLB=False`, `PETROL_STATUS=200 HAS_TLB=True HAS_AUTO=True HAS_PW=True HAS_REG=True HAS_MOB=True`) und per Live-Screenshot `live_petrol_tlb.png` visuell verifiziert.




---

## Schritt 257 – 27.12.2026: AddOn #1 Feinschliff (doppelte Header-Links ausblenden) & AddOn #2 `dropdown-menu` (3-Ebenen-Dropdown + ACP-Baumverwaltung 1:1 Clean-Room)

### Ziel
1. **AddOn #1 (`top-login-bar`):** Automatisches Ausblenden der doppelten `.mnc-classic-header-actions` im Standard-Header (`plug_tlb_hide_header_actions`, Standard `true`, im ACP schaltbar, 0 Core-Patches), sobald die Top-Login-Leiste aktiv gerendert wird.
2. **AddOn #2 (`dropdown-menu`):** Vollständiger 1:1 Clean-Room-Ausbau nach freigegebener Desktop-Vorschau (`Vorschau_Addon_DropdownMenu.png`) ohne jegliche Funktions-Kürzung und ohne Core-Patches.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **`top-login-bar` (`upload_files/plugins/top-login-bar/Plugin.php`):**
   - Neue Konfigurationsoption `plug_tlb_hide_header_actions` (Standard `true`): injiziert beim Rendern der Leiste `<style id="mnc-tlb-hide-hdr">.mnc-classic-header-actions{display:none!important;}</style>`, sodass im farbigen Standard-Header keine doppelten Anmelde-/Profil-/PN-/ACP-Links erscheinen, während das Datum sauber stehen bleibt.
2. **`dropdown-menu` (`upload_files/plugins/dropdown-menu/Plugin.php` & `plugin.json` `v1.1.0`):**
   - Arbeitet direkt auf der Core-Tabelle `mnc_nav_items` (`menu_zone = 'top'`) – keine doppelte Menüpflege zwischen den **11 Standardstyles** und **MyNextGaming V3 (Dunkel & Hell)**.
   - **Frontend (`layout.after_header`):** 3-Ebenen-Navigation (Ebene 1 Hauptleiste, Ebene 2 Dropdown, Ebene 3 Flyout) mit Hover-, `:focus-within`- & Touch-Support, optionalem Portalsuchfeld rechts (`plug_ddm_show_search`, `plug_ddm_placeholder`), automatischer 11-Standardstyles-Farbharmonie (`var(--mnc-nav-bg)`, `var(--mnc-primary)`), mobilem Aufklapp-Menü (`<= 760 px`), Anzeige-Modi (`dropdown` / `both` / `classic`) sowie MyNextGaming-V3-Schutz (`plug_ddm_force_all_themes = false`).
   - **ACP-3-Ebenen-Baumverwaltung (`route=dropdown-menu`):** Smaragd-/11-Farben-Design mit E1/E2/E3-Badges, Einrückung (`↳` / `↳↳`), `+ E2` & `+ E3`-Schnellbuttons, 3D-Glanz-Aktions-Icons (`.mnc-acp-icobtn` für `↑`, `↓`, Aktivieren/Sperren, Bearbeiten, Löschen inkl. rekursivem Mitlöschen von Unterpunkten), Zyklus- & 3-Ebenen-Tiefenschutz, dynamischer Rollenwahl aus `mnc_roles` sowie Speichern & Zurücksetzen der Anzeige-Einstellungen.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/plugins/top-login-bar/Plugin.php`
- `upload_files/plugins/dropdown-menu/Plugin.php`
- `upload_files/plugins/dropdown-menu/plugin.json` *(Version `1.1.0`)*
- `tests/run_tests.php` *(Test #154 um Header-Ausblendung erweitert; neuer End-to-End-Test #155 für `dropdown-menu`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **215/215** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **155/155 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 819,7 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (308 Dateien, 2.153,3 KB) · Theme-ZIP · **19** Addon-ZIPs (`top-login-bar` 7,0 KB, `dropdown-menu` 10,4 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `LIVE_PLUGINS_ACTIVE=dropdown-menu,legacy-importer,top-login-bar`, `TLB_HIDE_HDR=1`, `DDM_MODE=dropdown` · Live-Checks bestanden (`MNG_DARK_STATUS=200 HAS_PNG=True HAS_DUP_TLB=False HAS_DUP_DDM=False`, `VIOLET_STATUS=200 HAS_TLB=True HAS_HIDE_HDR=True HAS_DDM=True HAS_HIDE_NAV=True`) und per Live-Screenshot `live_violet_tlb_ddm.png` visuell verifiziert.




---

## Schritt 258 – 27.12.2026: AddOn-Runde Paket A – AddOn #3 `site-ticker` (SiteCrawler / Laufband-Ticker mit 4 Slots, 5 Laufrichtungen & Live-Vorschau 1:1 Clean-Room)

### Ziel
Vollständiger 1:1 Clean-Room-Ausbau von **AddOn #3 (`site-ticker`)** nach freigegebener Desktop-Vorschau (`Vorschau_Addon_SiteTicker.png`) ohne jegliche Funktions-Kürzung und ohne Core-Patches – inklusive Übernahme des echten rot/grünen Willkommenstexts aus `kqkzovjx_mng_src.pk__crawler` (Slot 0) auf `http://mynextcms.de/`.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Eigene Datenbanktabelle `mnc_site_crawler` (MySQL & SQLite kompatibel):**
   - Wird bei `install()` automatisch mit allen **4 eigenständigen Slots** (`0` = Site Crawler, `1..3` = Navbox 1–3) angelegt und bei `uninstall()` rückstandsfrei entfernt.
   - Speichert pro Slot alle 12 Einstellungen: `is_active`, `position` (`0` = `before_header`, `1` = `before_portal`, `2` = `after_header`, `3` = `after_footer`), `direction` (`0` = links, `1` = rechts, `2` = hoch, `3` = runter, `4` = statisch), `width_val`, `width_unit` (`%`/`px`), `height_px`, `speed_sec`, `pause_on_hover`, `offset_x`, `offset_y`, `show_badge`, `badge_label`, `news_count` (`0–10`) & `content`.
2. **Sicheres HTML + BBCode (`Plugin::sanitizeContent()`):**
   - Erlaubt harmloses Formatierungs-HTML (`<a>`, `<img>`, `<span>`, `<strong>`, `<b>`, `<em>`, `<i>`, `<br>`, `<small>`, `<center>`, `<div>`, `<p>`) mit strikter Attribut-/CSS-Whitelist (0 `<script>`, 0 `on*=`, 0 `javascript:`/`data:`, nur sichere Farb-/Text-CSS-Properties) sowie BBCode über `Services\Bbcode`.
3. **Frontend & 4 Seitenbox-Widgets:**
   - Alle 5 Laufrichtungen in 100 % Clean-Room-CSS (kein altes jScroller-JS), automatische Hell/Dunkel- & 11-Standardstyles-Farbanpassung, Hover-Pause.
   - 4 Widgets registriert: `site_ticker_box` (Slot 0 abwärtskompatibel) + `site_ticker_box_1`, `site_ticker_box_2`, `site_ticker_box_3` (Navbox 1–3).
4. **ACP-Verwaltung (`AddOns → Laufband-Ticker`):**
   - Einheitliches Smaragd-/11-Farben-ACP-Design mit 4 Slot-Tabs (grün/grauer Aktiv-Status), **integrierter Live-Vorschau im ACP** vor dem Speichern sowie **Speichern** & **Zurücksetzen**.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/plugins/site-ticker/Plugin.php`
- `upload_files/plugins/site-ticker/plugin.json` *(Version `1.1.0`)*
- `tests/run_tests.php` *(neuer End-to-End-Test #156: 4 Slots, 5 Laufrichtungen, 4 Positionen, XSS-Filter, ACP Live-Vorschau & alle 4 Widgets)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **215/215** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **156/156 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 819,7 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (308 Dateien, 2.159,5 KB) · Theme-ZIP · **19** Addon-ZIPs (`site-ticker` 9,3 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `SRC_SLOT0_IMPORTED=1`, `LIVE_PLUGINS_ACTIVE=dropdown-menu,legacy-importer,site-ticker,top-login-bar`, `CRAWLER_SLOTS=4` · Live-Check bestanden (`MNG_STATUS=200 HAS_TICKER=True HAS_WELCOME=True HAS_RED=True HAS_GREEN=True`) und per Live-Screenshot `live_mng_ticker.png` visuell verifiziert.




---

## Schritt 259 – 27.12.2026: AddOn-Runde Paket A – AddOn #4 `forum-thanks` (Forum-Bedankomat 1:1 Original-Umfang aus Gamer, 0 Core-Patches)

### Ziel
Vollständiger 1:1 Clean-Room-Ausbau von **AddOn #4 (`forum-thanks`)** nach Abgleich mit dem Original-Bedankomat (`Gamer`: `class/bedankomat.php`, `public/toplist.php` & Templates) und freigegebener Desktop-Vorschau (`Vorschau_Addon_ForumThanks.png`) – inklusive 4-Sekunden-Statusfenster oben links, 0 Core-Patches sowie Live-Migration der echten Danksagungen aus `kqkzovjx_mng_src.pk__forumthanks` (sowie 1:1-Feinschliff an MyNextGaming-V3-Dropdown-Länge, Standardstyle-Dropdown ohne Suche & 28-px-Laufband / Partner & Friends Box).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **1:1 Original-Beitragskasten & Thread-Zusammenfassung (`layout.after_footer`, 0 Core-Patches):**
   - Zeigt unter jedem Forenbeitrag den Original-Kasten **„Danksagungen“** mit *Danke erhalten (Autor gesamt)*, *Für diesen Post*, *zuletzt von (in Statusfarbe)*, dem Button **`Bei „<Autor>“ bedanken`** / **`Dank zurücknehmen`** (Selbst-Bedanken blockiert) sowie 4 Schnell-Buttons (*Admin: Thread leeren*, *User-Danke*, *Topliste*, *`#thanks`*).
   - Rendert ganz unten im Thema die Zusammenfassungs-Box **`#thanks`** (*„Für diesen Thread haben sich folgende User bedankt (X):“* in Rollen-Statusfarben).
2. **4-Sekunden-Statusfenster oben links (`mncThanksToast`):**
   - Erscheint nach Bedanken, Zurückziehen, Thread-Leeren oder DB-Wartung fest oben links (`310 px`, grüner 3D-Haken / rotes 3D-Kreuz, Original-Meldungstext, Schließen-`×`) und blendet nach 4 Sekunden sanft aus.
3. **Öffentliche Bedankomat-Topliste (`index.php?route=forum-thanks-toplist`):**
   - Dynamische **Rollen-Filterleiste** aus `mnc_roles`, **Admin-Datenbankwartung** (*Tote Einträge aufräumen* & *Tabelle zurücksetzen*, CSRF-POST), **Benutzer-Karten (10 pro Seite + Pagination)** mit den **letzten 5 bedankten Forenthemen** je User (*Forumthreadtitel*, *Antworten*, *Letzte Danksagung*, *Für diesen Beitrag*) sowie Einzel-Benutzer-Detailansicht (`&id=<uid>`).
4. **Profil-Reiter, Widget & ACP-Moderation:**
   - Automatischer Profil-Tab **„Danksagungen“** (`registerProfileTab`), Seitenbox-Widget `forum_thanks_top_box` (Top 5) sowie ACP-Seite (`AddOns → Forum-Bedankomat`) mit 3 KPI-Karten, Ein-/Ausschalter, DB-Wartung, Top-10-Tabelle & Einzel-Löschfunktion (3D-Glanz-Icon).
5. **1:1-Feinschliff der AddOns #2 & #3 aus Live-Abgleich mit `mynextgaming.de`:**
   - `site-ticker/Plugin.php`: Laufband exakt auf `28 px` Höhe (`#2d4939` → `#22382b`, `4 px` linke Akzentlinie `#4ad660`, ohne Badge-Wort „TICKER“) direkt in der mittleren Hauptspalte; horizontale Partner-Banner ohne Überlappung & ohne `loading="lazy"`, Box **`Partner & Friends`** rechts unter *Status*.
   - `dropdown-menu/Plugin.php` & `themes/mynextgaming/theme.css`: Alle 50 echten Menüpunkte importiert; MyNextGaming-V3-Leiste 1:1 auf `12,5 px`, `6×12 px` Padding, Trennlinien & CSS-V-Chevrons angeglichen; Standardstyles-Dropdown mittig ohne Standard-Suchfeld.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/forum-thanks/Plugin.php`
- `upload_files/plugins/forum-thanks/plugin.json` *(Version `1.1.0`)*
- `upload_files/plugins/site-ticker/Plugin.php` *(28-px-Laufband + Partner-Banner-Fix)*
- `upload_files/plugins/dropdown-menu/Plugin.php` *(Standardstyles mittig, Portalsuche Default aus)*
- `upload_files/themes/mynextgaming/theme.css` *(1:1 Dropdown-Länge, Trennlinien & CSS-V-Chevrons)*
- `tests/run_tests.php` *(neuer End-to-End-Test #157 für `forum-thanks`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **215/215** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **157/157 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 819,7 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (308 Dateien, 2.170,7 KB) · Theme-ZIP (1.218,6 KB) · **19** Addon-ZIPs (`forum-thanks` 12,6 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/`):** `LIVE_PLUGINS_ACTIVE=dropdown-menu,forum-thanks,legacy-importer,site-ticker,top-login-bar`, `THANKS_TOTAL_LIVE=5` (alle 5 zu existierenden Posts gehörenden Danksagungen gemappt, 2 verwaiste Gelöscht-Thread-Einträge sauber übersprungen) · Live-Checks bestanden (`TOPLIST_STATUS=200 HAS_TITLE=True HAS_5=True HAS_CARD=True`, `TOPIC_STATUS=200 HAS_BT_BOX=True HAS_THANKS_SUM=True`) und per Live-Screenshot `live_thanks_toplist.png` visuell verifiziert.




---

## Schritt 260 – 27.12.2026: AddOn-Runde Paket A abgeschlossen – AddOn #5 `link-us` (Link Us mit Format-Tabs, Textlink, 1-Klick-Kopieren & 12 echten Bannern)

### Ziel
Vollständiger 1:1 Clean-Room-Ausbau von **AddOn #5 (`link-us`)** nach freigegebener Desktop-Vorschau (`Vorschau_Addon_LinkUs.png`) – inklusive Live-Migration aller **12 echten Banner** (+ aller 12 Banner-Grafiken) aus `kqkzovjx_mng_src.pk__linkus`. Damit ist **Paket A (Portal- & Navigations-AddOns)** vollständig abgeschlossen!

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Abwärtskompatible DB-Erweiterung (`mnc_plug_linkus_banners`):**
   - `ensureTable()` legt automatisch fehlende Spalten `target_attr` (`_blank`/`_self`) & `alt_text` an (MySQL & SQLite kompatibel, 0 Core-Patches).
2. **Frontend (`index.php?route=link-us`):**
   - Smaragd-/11-Farben-Hero-Header mit aktivem Banner-Zähler.
   - Interaktive Format-Tabs (automatische Größenangabe per `getimagesize()` & `filesize()`, z. B. `88 × 31 px`, `468 × 60 px`, `100 × 200 px`, `150 × 600 px` …) **+ eigener Textlink-Tab**.
   - Banner-Bühne, Größen-/KB-Pill, fertige HTML- & BBCode-Boxen mit **1-Klick-Kopieren** (`navigator.clipboard` + Fallback & `✓ Kopiert!`-Feedback).
3. **ACP-Verwaltung (`AddOns → Link Us (Banner)`):**
   - Paginierte Banner-Übersicht (10 pro Seite) mit Live-Vorschau, automatischer **Intern / Extern**-Erkennung, Abmessungen & Dateigröße, **1-Klick-Status-Toggle**, **Neu-anlegen- & Bearbeiten-Formular** (inkl. Direkt-Bildupload über `Services\ImageUploader`), Einzel- & **Sammel-Löschen per Checkbox** sowie Option für optionalen Footer-Hinweis.
4. **Seitenbox-Widget `link_us_box`:** Zeigt ersten aktiven Banner + Direktlink zu allen Bannern & Codes.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/plugins/link-us/Plugin.php`
- `upload_files/plugins/link-us/plugin.json` *(Version `1.1.0`)*
- `tests/run_tests.php` *(neuer End-to-End-Test #158 für `link-us`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **215/215** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **158/158 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 819,7 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (308 Dateien, 2.176,2 KB) · Theme-ZIP (1.218,6 KB) · **19** Addon-ZIPs (`link-us` 10,2 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/index.php?route=link-us`):** `LINKUS_IMG_FOUND=12`, `LINKUS_IMPORTED=12 ACTIVE=9`, `LIVE_PLUGINS_ACTIVE=dropdown-menu,forum-thanks,legacy-importer,link-us,site-ticker,top-login-bar` · Live-Check bestanden (`LINKUS_STATUS=200 HAS_9=True HAS_TABS=True HAS_TEXTLINK=True HAS_COPY=True`) und per Live-Screenshot `live_linkus.png` visuell verifiziert.




---

## Schritt 261 – 27.12.2026: AddOn-Runde Paket B – AddOn #6 `shoutbox` (Laberecke 2.1, 1:1 Seitenbox, AJAX-Live-Refresh, Archiv/Statistik & 3-Tab-ACP)

### Ziel
Vollständiger 1:1 Clean-Room-Ausbau von **Paket B – AddOn #6 (`shoutbox` / Laberecke 2.1)** exakt nach dem Nutzer-Screenshot von `mynextgaming.de` und freigegebener 1:1-Desktop-Vorschau (`Vorschau_Addon_Shoutbox.png`) – inklusive 100 % aller Original-Funktionen (0 Kürzungen!), Live-Migration aller **154 Einträge** (57 reguläre Beiträge + 97 protokollierte Fehlversuche/Spam), aller **28 echten Laberecke-Smilies**, der kompletten Live-Konfiguration, der beiden Inline-Bilder sowie Platzierung der Seitenbox **„Laberecke“** in der linken Spalte ganz oben (Position 1).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Saubere Plugin-Router-Priorität (`Core\App` & `Core\AdminApp`):**
   - `App::__construct()` registriert Core-Fallback-Routen vor `bootPlugins()`, und `AdminApp::registerCoreAdminRoutes()` registriert `gallery-admin`, `calendar-admin` & `shoutbox-admin` nur als Fallback (`!$router->has(...)`), sodass aktive AddOns ihre eigenen Frontend- & ACP-Routen ohne Kollision übernehmen können (Grundpaket ohne Plugins bleibt unverändert).
2. **Modulare Clean-Room-Architektur (`plugins/shoutbox/ShoutboxService.php` & `Plugin.php`):**
   - Eigene Tabellen `mnc_plug_shoutbox_entries`, `mnc_plug_shoutbox_smilies` und `mnc_plug_shoutbox_flood` (MySQL & SQLite kompatibel) sowie vollständige JSON-Konfiguration (`plug_shoutbox_config`, alle ~55 Original-Optionen).
   - **1:1 Seitenbox-Widget `shoutbox_addon_box` („Laberecke“, Zone `left`, Pos. 1):** Schlichtes zentriertes **`Eintragen`** (Klappkopf), kompakte Einträge ohne Balken/Rahmen (Mini-Avatar + Rollen-Statusfarbe links; `i`-Info-Popover mit großem Avatar/Datum/HP/E-Mail/PN/IP, rotes `×`-Schnelllöschen & gelber Bearbeiten-Stift rechts; abgerundete Inline-Bilder mit Klick-Lightbox & originale Smilies), Fußzeile `archiv admin stats`, lautloser AJAX-Live-Refresh (`15 s`) & optionales Auto-Scrolling mit Hover-Pause.
   - **JSON/AJAX-API (`?route=shoutbox-api`):** CSRF-geschütztes Live-Posten, effizientes `list`-Polling (`after_id`/`known_total`) & Mod-Löschen ohne Seitenreload.
   - **Archiv (`?route=shoutbox`) & Statistik (`?route=shoutbox-stats`):** Suche, Pagination, Schnell-Composer (BBCode, 6 Farben, 28 Smilies), Inline-Bearbeiten im konfigurierten Zeitfenster (`300 Min.`), KPI-Karten, **Top-15-Chatter** & **Beliebteste 12 Smilies**.
   - **3-Tab-ACP (`AddOns → Shoutbox (Laberecke)`):** Tab 1 *Beiträge* (Ansichten Beiträge / Wartend / Fehlversuche, Suche, Bearbeiten, Freischalten, Sammel-Löschen, Fehlversuche leeren, Prune > X Tage), Tab 2 *Smilies* (Verwaltung, Sortierung, Box-Flag, Upload nach `uploads/shoutbox_smilies/`), Tab 3 *Einstellungen* (alle 7 Original-Blöcke inkl. dynamischer Rollen aus `mnc_roles`, User-Sperre, E-Mail-/PN-Benachrichtigungen, IP-Flood, Gast-Nick-Schutz, 3-stufigem Gäste-Spamschutz, Spam-Blockliste & `***`-Wortzensur inkl. `{einzelwort}`, Auto-Scroll & 5 Hex-Farbfeldern).
   - **CSS-Hook-Fix:** Styles werden über `layout.before_header` injiziert und Inline-Bilder/Smilies ohne verzögerndes `loading="lazy"` ausgegeben.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/shoutbox/ShoutboxService.php` *(neu)*
- `upload_files/plugins/shoutbox/Plugin.php` *(kompletter 1:1 Clean-Room-Vollausbau)*
- `upload_files/plugins/shoutbox/plugin.json` *(Version `1.1.0`)*
- `upload_files/app/Core/App.php` *(Core-Frontend-Routen vor `bootPlugins()`)*
- `upload_files/app/Core/AdminApp.php` *(Fallback-Check `!$router->has(...)` für `gallery-admin`, `calendar-admin`, `shoutbox-admin`)*
- `tests/run_tests.php` *(neuer End-to-End-Test #159 für `shoutbox` / Laberecke 2.1)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **216/216** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **159/159 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 819,9 KB) · `MyNextCMS-1.0.0.zip` (309 Dateien, 2.210,3 KB) · Theme-ZIP (1.218,6 KB) · **19** Addon-ZIPs (`shoutbox` 35,7 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/` & `?route=shoutbox`):** `UPLOAD_SMILIES_COUNT=28`, `OK smilies=28 entries=154` (57 reguläre + 97 Fehlversuche), beide Original-Inline-Bilder in `uploads/gallery/` übernommen, Widget **Laberecke** in linker Spalte Position 1 · Live-Checks bestanden (`HOME_STATUS=200 HAS_LABERECKE=True HAS_MNC_LB=True`, `ARCH_STATUS=200 HAS_SEARCH=True`, `API_STATUS=200 API_OK=True`) und per Live-Screenshots `live_shoutbox_home.png` & `live_shoutbox_arch.png` 1:1 visuell gegen den Referenz-Screenshot verifiziert.
- **Zusätzliche Download-Design-Variante (`addon_variants/shoutbox-modern/`):** Der erste moderne dunkle Smaragd-Karten-Entwurf (mit grünem `Live 15s`-Statuspunkt & dunklen Eintrags-Karten) wurde als eigenständiges, 100 % datenkompatibles 1-Klick-ZIP-AddOn unter `releases/addons/MyNextCMS-Addon-shoutbox-modern-1.0.0.zip` (`35,9 KB`, PHP-8.5-lintfrei) für den Download-Bereich paketiert (`tests/build_release.php` um automatisches `addon_variants/`-Packaging erweitert).




---

## Schritt 262 – 27.12.2026: AddOn-Runde Paket B – AddOn #7 `calendar` (Event- & Terminkalender 2.0, Mini-Monatskalender-Widget, 6 Ansichten, Zusage-System & 3-Tab-ACP)

### Ziel
Vollständiger 1:1 Clean-Room-Ausbau von **Paket B – AddOn #7 (`calendar` / Event- & Terminkalender 2.0)** nach freigegebener Desktop-Vorschau (`Vorschau_Addon_Calendar.png`) – inklusive interaktiver rechter Navbox **„Kalender“**, aller 6 Frontend-Ansichten, Zusage-/Vielleicht-/Absage-System, automatischer Mitglieder-Geburtstage sowie Clanwar-/Turnier-Integration und 3-Tab-ACP mit zentralen freistehenden CMS-3D-Glanz-Icons (0 Core-Patches).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Eigene Tabellen & 100 % Abwärtskompatibilität (`plugins/calendar/CalendarService.php` & `Plugin.php`):**
   - Eigene Tabellen `mnc_plug_calendar_events` (inkl. Wiederholungen `e`/`w`/`m`/`j`, `repeat_key`, `location`, `time_text`, `ext_link`, `rsvp_enabled`, `is_important`, `is_pending`) und `mnc_plug_calendar_rsvps` (pro Termin-Datum `occ_day`/`occ_month`/`occ_year`, Status `1`=Zugesagt / `2`=Abgesagt / `3`=Vielleicht, Bemerkung & Soft-Delete `is_deleted` für „zurückgenommen“); Konfiguration als JSON (`plug_calendar_config`).
   - Core-Tabellen `mnc_events`/`mnc_event_rsvps` bleiben unangetastet; bestehende Links `?route=calendar&event=<id>` bleiben abwärtskompatibel.
2. **Rechte Seitenbox „Kalender“ (`calendar_upcoming_box`, Zone `right`, Pos. 2):**
   - Interaktiver Mini-Monatskalender (`« Monat Jahr »`, Mo–So, Session-Speicher, Heute hervorgehoben), alle 8 Original-Farbpunkte (Einmalig, Wichtig, Wöchentlich, Monatlich, Jährlich, **Geburtstage** direkt aus `mnc_users.birthday`, **Clanwars** aus `mnc_plug_wars` & **Turniere** aus `mnc_plug_tournaments`), Legende & Direktlinks (`Monate · Alle · Neu`).
3. **Alle 6 Frontend-Ansichten (`?route=calendar`):**
   - `view=month` (Jahres-Auswahl, 4 KPIs, alle 12 Monate), `view=all` (Typ-Filter-Pills + Pagination), `view=day` (Vortag/Nächster Tag, Termin-Karte, Zusage-/Vielleicht-/Absage-System + Rückmeldung zurücknehmen, Geburtstage mit Alter, Clanwars & Turniere), `view=birthdays` (12 Monats-Pills + `Heute!`-Badge), `view=new` / `view=edit` (inkl. Gäste-Captcha & Moderations-Freischaltung mit automatischer Admin-PN) & `view=cleanup` (Sammel-Löschen).
4. **3-Tab-ACP (`AddOns → Eventkalender`, `calendar-admin`):**
   - Tab 1 *Termine verwalten* (Anlegen/Bearbeiten + Übersicht mit zentralen CMS-3D-Glanz-Icons `check-circle`/`x`, `edit`, `delete-circle`), Tab 2 *Freischaltung* (1-Klick-Freigabe oder Ablehnen) & Tab 3 *Konfiguration* (alle 5 Rollen-Rechte dynamisch aus `mnc_roles`, Ersteller-Anzeige, Freischaltungspflicht mit Wartend-Schutz, Clanwar-/Turnier-Schalter, Gäste-Captcha, Max./Seite & PN-Benachrichtigungs-IDs).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/plugins/calendar/CalendarService.php` *(neu)*
- `upload_files/plugins/calendar/Plugin.php` *(kompletter 1:1 Clean-Room-Vollausbau)*
- `upload_files/plugins/calendar/plugin.json` *(Version `1.1.0`)*
- `tests/run_tests.php` *(neuer End-to-End-Test #160 für `calendar` / Eventkalender 2.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **217/217** PHP-Dateien fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **160/160 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 819,9 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (310 Dateien, 2.229,6 KB) · Theme-ZIP (1.218,6 KB) · **19** Addon-ZIPs (`calendar` 21,8 KB) + 1 Design-Varianten-ZIP (`shoutbox-modern` 35,7 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/` & `?route=calendar`):** `OK events=1 rsvps=1 bd_days_cur_month=8` (Termin `#32 Silvester` 31.12.2026 + Jockels Zusage + Live-Konfiguration aus `pk__termine_config` + 8 echte Dezember-Geburtstagstage aus `mnc_users` + Navbox **Kalender** rechts Pos. 2) · Live-Checks bestanden (`HOME_STATUS=200 HAS_CAL_MINI=True`, `MON_STATUS=200 HAS_SILVESTER=True`, `DAY_STATUS=200 HAS_RSVP=True HAS_JOCKEL=True`, `GEB_STATUS=200 HAS_GEB=True`) und per Live-Screenshots `live_calendar_home.png` & `live_calendar_day.png` visuell verifiziert.




---

## Schritt 263 – 27.12.2026: AddOn-Runde Paket B – AddOn #8 `gallery` (Bildergalerie 2.0: 13 Frontend-Ansichten, E-Cards, Vollbild-Diashow, HTML5 Multi-Upload, GD/Wasserzeichen/EXIF & 8-Tab-ACP)

### Ziel
Vollständiger 1:1 Clean-Room-Ausbau von **Paket B – AddOn #8 (`gallery` / Bildergalerie 2.0)** nach freigegebener Desktop-Vorschau (`Vorschau_Addon_Gallery.png`) – mit 0 Funktions-Kürzungen, durchgehender `--mnc-*`-Style-Integration (für alle 8 Standardstyles inkl. Violett sowie `mynextgamingV3` Dunkel & Hell), zentralen freistehenden 3D-Glanz-CMS-Icons (`Services\Icons`) sowie sofortiger Live-Migration aller **11 Kategorien**, **309 Originalbilder + 309 Thumbnails + 2 Kategoriesymbole**, **10 Kommentare**, **50 Bewertungen**, **4 Favoriten**, **7 E-Cards** und der Live-Konfiguration auf `http://mynextcms.de/` (0 Core-Patches).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Saubere Plugin-Tabellen & Business-Logik (`plugins/gallery/GalleryService.php`):**
   - 6 normalisierte Tabellen (`mnc_plug_gallery_categories`, `mnc_plug_gallery_images`, `mnc_plug_gallery_comments`, `mnc_plug_gallery_ratings`, `mnc_plug_gallery_favorites`, `mnc_plug_gallery_ecards`, MySQL InnoDB utf8mb4 + SQLite für Unit-Tests) sowie JSON-Konfiguration (`plug_gallery_config` mit allen 7 Einstellungs-Sektionen).
   - Vollständige GD-Upload-Pipeline (JPG/PNG/GIF/WebP mit Transparenzerhalt, automatische Skalierung, Wasserzeichen Position 1–9 + Transparenz 5–100 %, Thumbnail-Erzeugung, JPEG-EXIF-Auslesung), Path-Guard-gesicherter FTP-Massenimport (`uploads/gallery/ftp/`), 1–10-Bewertung mit Doppel-Vote-Sperre (User/IP), Favoriten-System, Admin-PN-Benachrichtigungen & Core-Mailer-E-Card-Versand.
2. **Vollständiges Frontend + Diashow + Widget + Profil-Tab (`plugins/gallery/Plugin.php`):**
   - Alle **13 Frontend-Modi** (`cats`, `cat`, `pic`, `new`, `top`, `flop`, `popular`, `comments`, `users`, `stats`, `favorites`, `search`, `upload`) plus **E-Card-Versand (`ecard`) & Token-Ansicht (`ecard-show`)**.
   - **Vollbild-Diashow-Overlay** (Zero-Dependency JS mit Play/Pause, 2/4/6/10 s Tempo, Schleife, Tastatur & Touch-Swipe), Vorschau-Thumbnail-Streifen, Lightbox-Zoom, Forum-BBCode-Kopierbox, Eigene-Bilder-Moderation & Melde-Klappbox.
   - Seitenbox-Widget `gallery_latest_box` sowie entkoppelter Profil-Tab-Hook (`Foren & Galerie` / `Bildergalerie-Aktivität`).
3. **8-Tab-ACP (`plugins/gallery/GalleryAdminRenderer.php`):**
   - `Aktive Bilder` (inkl. HTML5 Multi-Upload, Bearbeiten, Als Kategorie-Cover setzen, Filter & Massenaktionen), `Inaktive / Wartend`, `FTP-Import`, `Kategorien` (alle 41 Optionen: Unterkategorien, 1-Klick-Sortierung, 3 Cover-Typen, 9 Rollenrechte & 21 Anzeige-Schalter), `Kategoriesymbole`, `Kommentare`, `E-Cards` & `Einstellungen` (alle 7 Sektionen) – durchgehend mit freistehenden CMS-3D-Glanz-Icons.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/plugins/gallery/GalleryService.php` *(neu)*
- `upload_files/plugins/gallery/GalleryAdminRenderer.php` *(neu)*
- `upload_files/plugins/gallery/Plugin.php` *(kompletter 1:1 Clean-Room-Vollausbau)*
- `upload_files/plugins/gallery/plugin.json` *(Version `1.1.0`)*
- `tests/run_tests.php` *(neuer End-to-End-Test #161 für `gallery` / Bildergalerie 2.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **221/221** PHP-Dateien (`219` in `upload_files/` + `2` in `addon_variants/`) fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **161/161 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 820,3 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (312 Dateien, 2.277,7 KB) · Theme-ZIP (1.218,6 KB) · **19** Addon-ZIPs (`gallery` 50,8 KB) + 1 Varianten-ZIP (`shoutbox-modern` 35,7 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/index.php?route=gallery`):** `REMOTE_COUNTS: pics=309 thumb=309 catimages=2`, `MIGRATE_GALLERY_OK: cats=11 pics=309 comments=10 rates=50 favs=4 ecards=7`, `GALLERY_ACTIVATED=OK` · Live-Checks bestanden (`CATS=200 HAS_WHII=True HAS_SONST=True`, `CAT12=200 HAS_BLAVAND=True HAS_SS=True`, `PIC500=200 HAS_IVO=True HAS_BB=True`, `STATS=200 USERS=200`) und per Live-Screenshots `live_gallery_cats.png` & `live_gallery_pic.png` visuell verifiziert.




---

## Schritt 264 – 27.12.2026: Feinschliff AddOn #8 `gallery` (1:1 HTML5 Multi-Upload-Optik inkl. Drag-&-Drop-Zone & markante ACP-Sektionsköpfe)

### Ziel
1:1-Feinschliff des Frontend-Upload-Formulars (`?route=gallery&mode=upload`) nach Nutzer-Screenshot (`20-28-39`) sowie stärkere Hervorhebung aller Sektions- und Feldüberschriften im Galerie-ACP (`admin/index.php?route=gallery-admin`) nach Nutzer-Screenshot (`20-30-14`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/plugins/gallery/Plugin.php` *(runde Kapsel-Tabs, gerahmte Breadcrumb-Box, dezente `Max. X Dateien · Y MB`-Pill, gestrichelte Akzent-Dropzone mit echtem Drag-&-Drop-Highlight, 50/50 Titel/Tags-Spalten & rechtsbündiger Pill-Button `⇧ Bilder jetzt hochladen`)*
- `upload_files/plugins/gallery/GalleryAdminRenderer.php` *(`.mnc-gal-acp-wrap`: farbige Header-Balken mit `var(--mnc-header-bg)`/`var(--mnc-primary)`, weißer Fettschrift & Akzentlinie für alle Sektionsköpfe + fette Feld-Labels links)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **221/221** PHP-Dateien fehlerfrei (lokal & live auf PHP 8.5) · **161/161 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (820,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (2.278,5 KB) · `MyNextCMS-Addon-gallery-1.0.0.zip` (51,6 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen & remote PHP-8.5-gelintet.




---

## Schritt 265 – 27.12.2026: AddOn-Runde Paket B – AddOn #9 `video-library` (Video-Mediathek 2.0 / MVS: 1:1 Vollausbau inkl. aller 14 MVS-Einstellungs-Sektionen, Core Verwaltung, HTML5 MP4/WebM/Audio, DSGVO 2-Klick, Kino-Zoom, Playlisten & ~6,6 GB MP4-Migration)

### Ziel
Vollständiger 1:1 Clean-Room-Vollausbau von **Paket B – AddOn #9 (`video-library` / Video-Mediathek 2.0)** nach freigegebener Desktop-Vorschau (`Vorschau_Addon_VideoLibrary.png`) und vollständigem 1:1-Einstellungs-Abgleich gegen `mynextgaming.de` – mit 0 Funktions-Kürzungen, durchgehender `--mnc-*`-Style-Integration, zentralen freistehenden 3D-Glanz-CMS-Icons (`Services\Icons`), markanten farbigen ACP-Sektionsköpfen sowie sofortiger Live-Migration aller **7 Kategorien**, **116 Videos** (73 YouTube + 43 lokale HTML5-MP4s), **4 Playlisten / 18 Einträge**, **4 Kommentare**, **62 MVS-Einstellungen**, **47 Thumbnails**, **16 Kategorie-Teaser** und aller **47 MP4-Videos (~6,6 GB)** direkt Server-zu-Server auf `http://mynextcms.de/` (0 Core-Patches).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Sauberes Plugin-Schema & Geschäftslogik (`plugins/video-library/VideoService.php`):**
   - 7 normalisierte Tabellen (`mnc_plug_videos`, `mnc_plug_video_cats`, `mnc_plug_video_comments`, `mnc_plug_video_votes`, `mnc_plug_video_playlists`, `mnc_plug_video_playlist_items`, `mnc_plug_video_cores` inkl. 9 Standard-HTML5-Cores & Werkseinstellungen-Reset; MySQL InnoDB utf8mb4 + SQLite für Unit-Tests).
   - Vollständige JSON-Konfiguration (`plug_video_library_config`) mit **allen 62 Original-Optionen aus allen 14 MVS-Sektionen**.
   - `parseVideoSource()` für YouTube, Vimeo, Dailymotion, Twitch sowie lokale HTML5-Videos (`mp4`/`webm`) und HTML5-Audio (`mp3`/`m4a`); 3-fach 1–5-Sterne-Bewertung (`Allgemein` / `Video-Qualität` / `Audio-Qualität`) mit Doppel-Vote-Sperre; HD-Erkennung (`_HD`), lokaler MP4-/WebM-Upload, dynamische Rollen/Statusfarben, Admin-PN- & Einsender-Entscheidungs-E-Mails.
2. **Vollständiges Frontend + rechte Seitenbox `Videos` (`plugins/video-library/Plugin.php`):**
   - Alle Ansichten: `overview` (Filter nach Suche/Kategorie/Uploader/Sortierung, Spalten/Kürzungen/Maße), `cats` (Kategorie-Teaser & Rechtefilter), `detail` (HTML5 `<video>`/`<audio>` mit Volume/Loop/Object-Fit/Standby-Logo/HD-Download & DSGVO-2-Klick-Schutz, **Kino-Zoom** mit konfigurierbarer Größe & Fade-Dauer, Vorheriges/Nächstes, 3-fach-Wertung, Defekt-Melden inkl. Gast-Captcha `renderWidget()`, Forum-BBCode, Ähnliche Videos, Kommentare), `playlists` (Trackliste + Auto-Next), `submit` (URL + lokaler MP4-/WebM-Upload) & `rss` (RSS-2.0-XML-Feed).
   - 1:1 rechte Seitenbox `video_library_box` (Highlight-Video mit konfigurierbarer Kategorie & Maßen, Video-Liste mit `NEU`-Badge, Kommentar-Liste mit eigener Sortierung & Kürzung) + automatische Video-FAQ unter `BB-Codes`.
3. **8-Tab-ACP (`plugins/video-library/VideoAdminRenderer.php`):**
   - `Videos verwalten` (Kategorie-, Uploader-, Suchfilter, Spalten-Sortierung, 20/50/100, BBCode-Zeile, Ø-Sterne), `Einsendungen` (inkl. Entscheidungs-E-Mail an Einsender), `Defekte Videos`, `Kategorien`, **`Core Verwaltung`** (Anbieter/Formate + Video-Zähler + Löschschutz + Werkseinstellungen-Reset), `Playlisten` (Reihenfolge, Leeren, Duplikat-Schutz), `Kommentare` & **`MVS-Einstellungen` (alle 14 Sektionen / 62 Optionen** mit Erklärtexten, Live-Ordner-/Schreibrechte-Status, Farbvorschau & HTML5-Player-Skin-Vorschau).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/plugins/video-library/VideoService.php` *(neu)*
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(neu)*
- `upload_files/plugins/video-library/Plugin.php` *(kompletter 1:1 Clean-Room-Vollausbau)*
- `upload_files/plugins/video-library/plugin.json` *(Version `1.1.0`)*
- `tests/run_tests.php` *(neuer End-to-End-Test #162 inkl. aller 8 ACP-Tabs, 14 Einstellungs-Sektionen & Gast-Captcha)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **223/223** PHP-Dateien (`221` in `upload_files/` + `2` in `addon_variants/`) fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **162/162 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 820,3 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (314 Dateien, 2.320,9 KB) · Theme-ZIP (1.218,6 KB) · **19** Addon-ZIPs (`video-library` 47,4 KB) + 1 Varianten-ZIP (`shoutbox-modern` 35,7 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/index.php?route=videos`):** `MIGRATE_VIDEO_OK: cats=7 videos=116 comments=4 playlists=4 pl_items=18` · `IMGS_DONE: thumbs=47 cats=16` · 6-fach paralleler Server-zu-Server-Transfer aller 47 MP4s (~6,6 GB) direkt nach `uploads/videos/media/` · Live-Checks bestanden (`HOME=200 HAS_VIDBOX=True`, `OV=200 HAS_VIDEOECKE=True`, `CATS=200 HAS_COD=True`, `PL=200 HAS_ESC=True`, `MP4_71=200 HAS_VIDEO_TAG=True`, `RSS=200 HAS_RSS=True`) und per Live-Screenshots `live_video_ov.png` & `live_video_mp4.png` visuell verifiziert.




---

## Schritt 266 – 27.12.2026: AddOn-Runde Paket B – AddOn #10 `usermap-osm` (Usermap 2.0 OpenStreetMap: 109 Städte, 37 Länder, 11.482 PLZs, 51 kartierte Mitglieder, CMS-SVG-Flaggen & 4-Tab-ACP) + Entfernung DSGVO-2-Klick-Schutz bei `video-library`

### Ziel
1. Vollständige Entfernung des DSGVO-2-Klick-Schutzes in **AddOn #9 `video-library`** nach Nutzer-Wunsch (direkte YouTube-Vorschaubilder & sofortiges YouTube/Vimeo/Dailymotion-Embed wie auf `mynextgaming.de`, Option aus MVS-Einstellungen entfernt).
2. Vollständiger 1:1 Clean-Room-Ausbau von **Paket B – AddOn #10 (`usermap-osm` / Usermap 2.0 – OpenStreetMap)** nach freigegebener Desktop-Vorschau (`Vorschau_Addon_Usermap.png`) ohne DSGVO-Sperre, mit 0 Funktions-Kürzungen, zentralen CMS-SVG-Länderflaggen (`Services\Flags::forUser()` inkl. Bundesländern wie Schleswig-Holstein), freistehenden CMS-3D-Glanz-Icons, 4-Tab-ACP sowie sofortiger Live-Migration aller **109 Städte**, **37 Länder-Zuordnungen**, **11.482 PLZ-Koordinaten**, **12 Live-Konfigurationswerte** und der Mitglieder-Postleitzahlen auf `http://mynextcms.de/` (0 Core-Patches).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Saubere Plugin-Tabellen & Bulk-Geo-Service (`plugins/usermap-osm/UsermapService.php`):**
   - 4 Tabellen (`mnc_plug_usermap_pins`, `mnc_plug_usermap_cities`, `mnc_plug_usermap_countries`, `mnc_plug_usermap_data`; MySQL InnoDB utf8mb4 + SQLite für Tests, `WeakMap`-Schema-Guard) + JSON-Konfiguration (`plug_usermap_config`).
   - Kalibrierte affine Transformation `xyToLatLng()` / `latLngToXy()` für alle 11.482 D-A-CH-PLZ-Koordinaten; liest Postleitzahlen aus dem konfigurierbaren Core-Profilfeld (`mnc_profile_fields` + `mnc_user_field_values`) sowie optionale manuelle Pins (`mnc_plug_usermap_pins`) in schnellen Bulk-Queries; gruppiert nach PLZ-Clustern mit dynamischen ACP-Statusfarben & zentralen CMS-SVG-Länderflaggen (`Flags::forUser()`).
2. **Interaktiver Zero-Dependency OpenStreetMap-Kachel-Viewer (`plugins/usermap-osm/Plugin.php`):**
   - Direktes OpenStreetMap-Kachel-Rendering (`tile.openstreetmap.org`, 0 externe JS/CSS-CDNs), Panning (Maus & Touch), Mausrad-/Button-Zoom, Live-Suche nach Mitglied/Ort/PLZ, Checkbox `Städte (109)`, `◎ Mein Standort`, `↻ D-A-CH`, `⛶ Vollbild`, farbige Cluster-Pins mit Zähler, interaktives Standort-Popup (Avatar, SVG-Flagge, Statusfarbe, Profil- & PN-Link), rechte Sidebar (`Filter & Legende` mit Rollen-Checkboxen + klickbare Mitgliederliste) sowie Live-Seitenbox-Widget `usermap_osm_box`.
3. **4-Tab-ACP (`plugins/usermap-osm/UsermapAdminRenderer.php`):**
   - `Konfiguration` (PLZ-Profilfeld-Dropdown, Kartenhöhe, Standard-Zoom, Städte/Gäste-Schalter, Rollen-Legenden-Bezeichnungen), `Städte`, `Länder-Zuordnung` & `PLZ & Koordinaten` (Anlegen per GPS Lat/Lng ODER X/Y, PLZ-Suche & berechnete GPS-Anzeige) mit markanten farbigen Sektionsköpfen und freistehenden CMS-3D-Glanz-Icons.

### Erstellte / geänderte Dateien (9 Dateien)
- `upload_files/plugins/usermap-osm/UsermapService.php` *(neu)*
- `upload_files/plugins/usermap-osm/UsermapAdminRenderer.php` *(neu)*
- `upload_files/plugins/usermap-osm/Plugin.php` *(kompletter 1:1 Clean-Room-Vollausbau)*
- `upload_files/plugins/usermap-osm/plugin.json` *(Version `1.1.0`)*
- `upload_files/plugins/video-library/VideoService.php`, `VideoAdminRenderer.php`, `Plugin.php`, `plugin.json` *(DSGVO-2-Klick-Schutz entfernt, YouTube-Thumbnails & Embeds direkt aktiv)*
- `tests/run_tests.php` *(Test #49 angepasst + neuer End-to-End-Test #163 für `usermap-osm`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **225/225** PHP-Dateien (`223` in `upload_files/` + `2` in `addon_variants/`) fehlerfrei (`0` Fehler, lokal & live auf PHP 8.5) · **163/163 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 820,3 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (316 Dateien, 2.337,3 KB) · Theme-ZIP (1.218,6 KB) · **19** Addon-ZIPs (`usermap-osm` 21,5 KB, `video-library` 47,0 KB) + 1 Varianten-ZIP (`shoutbox-modern` 35,7 KB).
- **Live-Deploy & Sichtprüfung (`http://mynextcms.de/index.php?route=usermap` & `?route=videos`):** `MIGRATE_USERMAP_OK: cities=109 countries=37 plz_coords=11482 user_plz=59 mapped_users=51` · Live-Screenshots `live_video_ov_yt.png` & `live_usermap.png` visuell verifiziert.




---

## Schritt 267 – 27.12.2026: Feinschliff AddOn #9 `video-library` (Video-Vorschaubilder in ACP- & Frontend-Playlisten-Listen)

### Ziel
Umsetzung des direkten Nutzer-Wunsches (`Screenshot 21-33-43`): Anzeige klickbarer Video-Vorschaubilder für jeden einzelnen Eintrag in der Playlisten-Videoliste im ACP (`Videos in Playlist „…“`) sowie als Mini-Thumbnails in der Frontend-Playlisten-Trackliste (`?route=videos&mode=playlists`).

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(neue Spalte `Vorschau` mit klickbarem `64×40px`-Thumbnail + Auge-Icon + hervorgehobener ausgewählter Playlist + Playlist-Name in der Kopfzeile)*
- `upload_files/plugins/video-library/Plugin.php` *(`46×30px`-Vorschaubilder in der Frontend-Playlisten-Trackliste)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **225/225** PHP-Dateien fehlerfrei (lokal & live auf PHP 8.5) · **163/163 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (820,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (2.337,6 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (47,3 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien hochgeladen & remote PHP-8.5-gelintet.




---

## Schritt 268 – 27.12.2026: Feinschliff AddOn #9 `video-library` (HTML5 Live-Video-Standbild-Vorschau ohne JPG-Thumb & In-ACP Video-Vorschau-Lightbox)

### Ziel
Umsetzung des direkten Nutzer-Wunsches (`Screenshot 21-35-53`): Auch lokale MP4-/WebM-Videos ohne separates JPG-Thumbnail (z. B. im Tab *Einsendungen*) zeigen automatisch ein echtes Video-Standbild (`#t=0.5`), und jedes Vorschaubild in allen 4 ACP-Video-Listen (*Videos verwalten*, *Einsendungen*, *Defekte Videos*, *Playlisten*) öffnet per Klick eine In-ACP Video-Vorschau-Lightbox zum direkten Prüfen & Abspielen vor der Freigabe.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(`renderAcpThumbCell()` mit `<video muted preload="metadata" src="...#t=0.5">`-Fallback + Play-Symbol & In-ACP Lightbox-Modal für MP4/WebM/Audio/YouTube/Vimeo/Dailymotion)*
- `upload_files/plugins/video-library/Plugin.php` *(gleicher `#t=0.5` Live-Standbild-Fallback in der Frontend-Videoübersicht)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **225/225** PHP-Dateien fehlerfrei (lokal & live auf PHP 8.5) · **163/163 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (820,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (2.339,1 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (48,8 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Beide Dateien + `vimeo119.mp4`/`vimeo120.mp4` hochgeladen & remote PHP-8.5-gelintet (MP4-Stand auf Live: bereits **22/47 MP4s / 2,5 GB**).




---

## Schritt 269 – 27.12.2026: Feinschliff AddOn #9 `video-library` (Kino-Zoom als zentriertes „Licht aus“-Overlay mit exakter ACP-Breite/Höhe/Fade-Dauer)

### Ziel
Umsetzung des Nutzer-Wunsches für **MVS-Einstellungen → Punkt 9 (`Zoom-Einstellungen`)**: Klick auf **Kino-Zoom** vergrößert den laufenden HTML5- oder YouTube-Player nahtlos als zentriertes „Licht aus“-Overlay über dem Portal in exakt der im ACP eingestellten Breite, Höhe & Fade-Dauer (schließbar per Button, Hintergrund-Klick oder `ESC`).

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/plugins/video-library/Plugin.php` *(`mncVidKinoToggle()` / `mncVidKinoClose()` + `.mnc-vid-stage.is-kino`, `.mnc-vid-kino-bg` & `.mnc-vid-kino-x`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **225/225** PHP-Dateien fehlerfrei (lokal & live auf PHP 8.5) · **163/163 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (820,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (2.339,6 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (49,3 KB).
- **Live-Deploy (`http://mynextcms.de/`):** `Plugin.php` hochgeladen & remote PHP-8.5-gelintet (MP4-Transfer-Stand: **23/47 MP4s / 2,9 GB**).




---

## Schritt 270 – 27.12.2026: Feinschliff AddOn #9 `video-library` (1:1 Video Player Skin Vorschau mit allen 13 HTML5-Player-Skins im 3-Spalten-Raster)

### Ziel
Umsetzung des direkten Nutzer-Wunsches (`Screenshot 21-50-20`): Eigene 3-spaltige ACP-Ansicht **`Video Player Skin Vorschau`** (`tab=skinpreview`, erreichbar über Button in `MVS-Einstellungen` & eigenen Tab `Skin Vorschau`) mit allen **13 HTML5-Player-Skins** (`beelden`, `bekle`, `cinema`, `five`, `glow`, `griffel`, `mynextgaming`, `roundster`, `seven`, `six`, `stormtrooper`, `vapor`, `standard`), 1-Klick-Vorauswahl in den Einstellungen sowie aktivem Skin-Rahmen-/Glow-Styling im Frontend.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/plugins/video-library/VideoService.php` *(`availableSkins()` mit allen 13 HTML5-Player-Skins & Farbdefinitionen)*
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(9. Tab `Skin Vorschau`, `Skin Vorschau`-Button in `MVS-Einstellungen`, 1:1 Kopfzeile + Erklärtext + 3-Spalten-Vorschau-Karten & `?skin=<name>`-Vorauswahl)*
- `upload_files/plugins/video-library/Plugin.php` *(alle 13 `.mnc-vid-stage.skin-*` Rahmen- & Glow-Stile im Frontend)*
- `tests/run_tests.php` *(Test #162 um `tab=skinpreview` & alle 13 Skins erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **225/225** PHP-Dateien fehlerfrei (lokal & live auf PHP 8.5) · **163/163 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (820,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (2.342,8 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (52,5 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Alle 3 Dateien hochgeladen & remote PHP-8.5-gelintet (MP4-Transfer-Stand: **24/47 MP4s / 3,3 GB**).




---

## Schritt 271 – 27.12.2026: Feinschliff AddOn #9 `video-library` (1:1 ACP-Navigationsmenü-Dashboard + kompakte 14-Spalten-Videotabelle inkl. Sammel-Löschen & Sortier-/Hilfe-Tabs)

### Ziel
1:1-Angleichung der Video-Mediathek-ACP-Oberfläche an den Referenz-Screenshot (`21-54-32`): Navigationsmenü-Kopfblock mit 6 Funktions-Kacheln, `Wichtige Funktionen`-Box (`Video Types`, `Video Config`, `Kategorien`, `Defekte Videos`), dynamischen Live-`BB-Code`-/`Link-Code`-Feldern beim Überfahren jeder Zeile, `Such Optionen`-Block, neuen Tabs `Videos sortieren` & `Einbindungs-Hilfe` sowie der kompakten 14-Spalten-Videotabelle inkl. Sammel-Löschen per Checkbox.

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(komplettes 1:1 `Navigationsmenü`-Dashboard, `tab=sort`, `tab=help`, `bulk_delete_videos` & kompakte 14-Spalten-Tabelle `ID | S-ID | Aktiv | Vorschau | Video Name | Erstellt | Veröffentlicht | Kategorie | Bewertung | Aufrufe | DL | C's | Bearbeiten | Löschen`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **225/225** PHP-Dateien fehlerfrei (lokal & live auf PHP 8.5) · **163/163 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (820,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (2.345,5 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (55,1 KB).
- **Live-Deploy (`http://mynextcms.de/`):** `VideoAdminRenderer.php` hochgeladen & remote PHP-8.5-gelintet (MP4-Transfer-Stand: **3,6 GB** bereits auf dem Zielserver).




---

## Schritt 272 – 27.12.2026: Finaler 1:1-ACP-Abschluss für AddOn #9 `video-library` (3-Sektionen-Formular, Massenaktionen, 4 Reset-Optionen, volle Core-Details & 5-Sektionen-Hilfe mit Live-Systemcheck)

### Ziel
Vollständiger 1:1-Abschluss aller verbliebenen ACP-Details von AddOn #9 (`video-library`) ohne Funktionskürzungen:
1. **3-Sektionen-Formular „Video hinzufügen / bearbeiten“** mit Server-Dateilisten (`listServerFiles()` für Videos, Musik & Thumbnails inkl. Unterordner-Hervorhebung), Erstellungs-/Gültigkeitszeit (`TT.MM.JJJJ SS:MM`), Profi-BBCode-Editor, HD-Status-Check, farbigen FSK-0/6/12/16/18-Badges, Uploader-IP/E-Mail sowie den **Reset-Checkboxen** beim Bearbeiten (`Zeit aktualisieren`, `Freigabe`, `Zähler zurücksetzen`, `Bewertung zurücksetzen` inkl. Löschen aus `mnc_plug_video_votes`).
2. **Massenaktionen unter der Videotabelle:** `Alle auswählen`-Checkbox im Kopf & Fuß + Dropdown `markierte: löschen / sperren / freigeben` (`bulk_action` mit `del` / `close` / `free`).
3. **Core Verwaltung – alle Detail-Felder 1:1:** Idempotente JSON-Spalte `extra_json` in `mnc_plug_video_cores` (`ensureCoreExtraColumn()` für SQLite & MySQL) mit `Logo Grafik Pfad`, `BB-Code Mini Grafik` (inkl. Live-Datei-Check), Darstellungs-Modus (`HTML5` / `Iframe` / `Legacy`), `Header-JavaScript`, `STLOGO`, `PLAYER SKIN` sowie `PLAYER-PARAMETER` mit allen 13 Klick-Platzhalter-Buttons (`{LINK}` … `{PLUGINS}`).
4. **Aufgeräumte ACP-Kopfzeile:** Doppelte 9-Pill-Leiste unter dem `Navigationsmenü` durch eine schlanke 1-Zeilen-Kontextleiste ersetzt.
5. **Praxis-Hilfeseite (`tab=help`):** 5 kompakt einklappbare Sektionen (`Infos anzeigen » …`) – *Skin auswählen & speichern*, *Defekt gemeldete Videos prüfen & zurücksetzen*, *Live-Systemcheck* (`VideoService::runSystemCheck()` prüft alle 7 Tabellen, 5 Ordner inkl. Schreibrechten, aktive Cores & PHP-Upload-Limits per 1-Klick), *HD Button Option* (`_HD.mp4`) und *Videolink & BB-Code Beispiele* für alle 9 Typen mit kopierbarem BB-Code-Feld.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/plugins/video-library/VideoService.php` *(`listServerFiles()`, `ensureCoreExtraColumn()`, `parseCoreExtra()`, `runSystemCheck()` & bereinigte HTML5-Core-Labels)*
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(3-Sektionen-Add/Edit-Formular + 4 Reset-Optionen + Uploader-IP, Massenaktion `del/close/free` + Alle auswählen, alle Core-Detailfelder + 13 Platzhalter-Buttons, kompakte Kontextleiste & 5-Sektionen-Hilfe mit Live-Systemcheck)*
- `tests/run_tests.php` *(Test #162 um alle 11 ACP-Tabs, Bulk `close/free`, `counterreset`/`votereset`, `extra_json` & Live-Systemcheck erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **225/225** PHP-Dateien fehlerfrei (lokal & live auf PHP 8.5) · **163/163 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 820,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (316 Dateien, 2.355,3 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (4 Dateien, 64,9 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Plugin-Dateien hochgeladen, remote PHP-8.5-gelintet & live geprüft (`HTTP_VIDEOS=200`, MP4-Transfer-Stand: **36/47 MP4s / 4,7 GB** bereits oben, 6 parallel aktiv).




---

## Schritt 273 – 28.12.2026: MP4-47/47-Abschlussprüfung, Entfernung alter Flash-/JW-Player-Relikte in `video-library` (`tab=cores`) & vollständige Aktualisierung der Bedienungsanleitung (`INSTALLATIONSANLEITUNG.htm`)

### Ziel
1. Live-Abschlussprüfung des MP4-Transfers auf `http://mynextcms.de/` (Bestätigung aller **47/47 MP4-Videos / 6,6 GB**) inkl. Bereinigung der temporären Transfer-Skripte/Logs unter `/tmp/mnc_vid_mp4*`.
2. Entfernung aller veralteten Flash-/JW-Player-Relikte in **AddOn #9 `video-library`** (`tab=cores` & `VideoService::parseCoreExtra()`): `Header-JavaScript`, `STLOGO`, `PLAYER SKIN`, `PLAYER-PARAMETER`, Darstellungs-Modus `legacy` sowie der alten Platzhalter `{SKIN}`, `{SKINSPACE}`, `{VOLUME}`, `{SCALEIMAGE}`, `{REPEAT}`, `{BARPOSITION}`, `{PLUGINS}`, `{CUTLINK}` und `{THUMBSPACE}` – nur noch die aktuellen HTML5-Felder & 5 HTML5-Platzhalter (`{LINK}`, `{SITE}`, `{VIDEOSPACE}`, `{MUSIKSPACE}`, `{ID}`) bleiben erhalten.
3. Vollständige Aktualisierung der Installations-, Bedienungs- & Update-Anleitung (`INSTALLATIONSANLEITUNG.htm`) auf den aktuellen Projektstand (54 Core-Tabellen, 11 Farbdesigns, 73 3D-Glanz-Icons, 24 Galerie-Avatare, zentrale SVG-Länder- & Bundeslandflaggen, Pretty URLs, separates Theme-Paket `mynextgamingV3`, komplette Übersicht & Bedienhinweise zu allen 19 1-Klick-AddOns + Design-Variante `shoutbox-modern`, Frontend- & ACP-Bedienung sowie Update-/Systemcheck-Workflow).

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/plugins/video-library/VideoService.php` *(`parseCoreExtra()` auf die 3 reinen HTML5-Felder `logo_path`, `bb_mini_icon`, `render_mode` verschlankt)*
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(Flash-/JW-Player-Felder & -Platzhalter aus `save_core` & `tab=cores` entfernt; nur noch 5 HTML5-Platzhalter `{LINK}`, `{SITE}`, `{VIDEOSPACE}`, `{MUSIKSPACE}`, `{ID}` sowie `HTML5 Player Modus` / `Iframe Modus`)*
- `tests/run_tests.php` *(Test #162: Prüft sauber auf die 5 HTML5-Platzhalter und stellt sicher, dass keine Flash-Relikte `PLAYER-PARAMETER` / `Header-JavaScript` / `{SKINSPACE}` mehr erscheinen)*
- `INSTALLATIONSANLEITUNG.htm` *(komplett aktualisierte Installations-, Bedienungs- & Update-Anleitung, automatisch in `MyNextCMS-1.0.0-Core.zip` & `MyNextCMS-1.0.0.zip` enthalten)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **225/225** PHP-Dateien (`223` in `upload_files/` + `2` in `addon_variants/`) fehlerfrei (`0` Fehler, lokal PHP 8.5.13 & live PHP 8.5.14) · **163/163 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 825,0 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (316 Dateien, 2.359,4 KB) · Theme-ZIP (1.218,6 KB) · **19** Addon-ZIPs (`video-library` 64,4 KB) + 1 Varianten-ZIP (`shoutbox-modern` 35,7 KB).
- **Live-Deploy & Prüfung (`http://mynextcms.de/`):** `VideoService.php` & `VideoAdminRenderer.php` hochgeladen, remote mit PHP 8.5.14 gelintet, `/tmp/mnc_vid_mp4*` aufgeräumt, `MP4_COUNT=47` (6,6 GB komplett) & `HTTP_VIDEOS=200` bestätigt.




---

## Schritt 274 – 28.12.2026: Hotfix Video-Einsenden & Groß-Uploads (Live PHP-Limits `256M`/`264M`, `413 Upload zu groß` statt 403-CSRF, exakte Upload-Fehlermeldungen & Größen-Vorabprüfung)

### Ziel
Behebung des gemeldeten Problems „Videos lassen sich nicht einsenden“: Im Live-Log (`/home/kqkzovjx/logs/php.error.log`) wurde ein 15-MB-MP4-Upload (`15.722.242 Bytes`) durch das Server-Standardlimit (`upload_max_filesize = 2M`, `post_max_size = 8M`) blockiert, wodurch PHP `$_POST` leerte und `App.php` fälschlich 403-CSRF meldete.

### Getroffene Umsetzungsentscheidungen
1. **Live-PHP-Limits erhöht (`/home/kqkzovjx/public_html/php.ini` & `.user.ini`, cPanel-Direktiven beibehalten):** `upload_max_filesize = 256M`, `post_max_size = 264M`, `max_execution_time = 300`, `max_input_time = 300`, `memory_limit = 512M` (live per HTTPS-Probe bestätigt: `SAPI=cgi-fcgi UPLOAD=256M POST=264M EXEC=300 MEM=512M`).
2. **Core-Verbesserung für zu große POST-Uploads (`app/Core/Request.php`, `app/Core/App.php`):** `Request::hasPostPayload()` erkennt zuverlässig, wenn PHP bei überschrittenem `post_max_size` `$_POST`/`$_FILES` trotz `CONTENT_LENGTH > 0` leert, und zeigt eine klare **HTTP-413-Meldung** („Upload zu groß“) statt eines irreführenden 403-CSRF-Fehlers.
3. **Video-Mediathek Upload-UX & Fehlerbehandlung (`plugins/video-library/VideoService.php`, `Plugin.php`, `VideoAdminRenderer.php`):**
   - `parseIniBytes()`, `maxUploadBytes()`, `formatBytes()` & `uploadErrorMessage()` für exakte deutsche Fehlermeldungen bei allen PHP-Upload-Fehlern (z. B. `UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_PARTIAL`) in Frontend & ACP.
   - Frontend-Formular (`mode=submit`) zeigt live das effektive Server-Limit (`Max. Dateigröße: 256 MB`), unterstützt zusätzlich `.m4v` und prüft die Dateigröße bereits clientseitig vor dem Absenden.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/app/Core/Request.php` *(`hasPostPayload()`)*
- `upload_files/app/Core/App.php` *(HTTP-413-Erkennung bei überschrittenem `post_max_size` vor dem CSRF-Check)*
- `upload_files/plugins/video-library/VideoService.php` *(`parseIniBytes()`, `maxUploadBytes()`, `formatBytes()`, `uploadErrorMessage()`, `.m4v`-Unterstützung)*
- `upload_files/plugins/video-library/Plugin.php` *(sauberes Upload-Error-Handling, Live-Anzeige `Max. Dateigröße` & JS-Größenprüfung vor dem Absenden)*
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(sauberes Upload-Error-Handling auch im ACP-Video-Formular)*
- `tests/run_tests.php` *(Test #162 um `Max. Dateigröße`, HTTP-413-Oversized-POST-Test & `uploadErrorMessage()` erweitert)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **225/225** PHP-Dateien fehlerfrei (lokal PHP 8.5.13 & live PHP 8.5.14) · **163/163 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 825,3 KB) · `MyNextCMS-1.0.0.zip` (316 Dateien, 2.360,5 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (65,2 KB).
- **Live-Deploy (`https://mynextcms.de/`):** Alle 5 Dateien + `php.ini`/`.user.ini` (`256M`/`264M`) live, remote gelintet & geprüft (`HTTP_SUBMIT=200`).




---

## Schritt 275 – 28.12.2026: Paket B Abschluss – AddOn #11 `user-awards` (User Awards 2.0: 8 Awards, 8 Grafiken, 21 Verleihungen, 5 Forum-Awards, Legende, Profil-Tab, Foren-Anzeige & 4-Tab-ACP) + Video-Einsenden UX-Update (immer Einsendungen, Drag & Drop ohne Auto-Start & Live-Ladebalken)

### Ziel
1. **Abschluss von Paket B (6/6 komplett live!)** – vollständiger 1:1 Clean-Room-Ausbau von **AddOn #11 `user-awards` (User Awards 2.0)** nach freigegebener Desktop-Vorschau (`Vorschau_Addon_UserAwards.png`, 0 Core-Patches, 0 Kürzungen) samt sofortiger Live-Migration auf `https://mynextcms.de/`.
2. Umsetzung von drei direkten Nutzer-Wünschen beim **Video-Einsenden (`video-library`, `mode=submit`)**:
   - Jede Video-Einsendung (auch durch Admins) landet immer gesperrt (`is_active = 0`, `is_submitted = 1`) im ACP-Tab **Einsendungen** zur Prüfung.
   - Echte **Drag-&-Drop-Zone** inkl. globalem `window` `dragover`/`drop`-Blocker, sodass hineingezogene Videos nicht im Browser starten, sondern direkt ausgewählt werden.
   - **Live-Upload-Ladebalken** (`0 % – 100 %`, übertragene MB & Statusmeldung per XHR mit JSON-Response + PRG-Flash).

### Getroffene Architektur- & Umsetzungsentscheidungen (`user-awards`)
1. **Saubere Plugin-Tabellen & Service (`plugins/user-awards/AwardService.php`):**
   - 3 Tabellen (`mnc_plug_awards` mit idempotentem Spalten-Upgrade `is_active`, `sorting`, `image_file`, `image_orig_name`, `image_width`, `image_height`, `image_size`, `link_url`, `created_by*`, `updated_by*`, `edit_count`; `mnc_plug_user_awards`; `mnc_plug_user_award_forum` für die persönliche Forum-Award-Wahl – 0 Core-Patches an `mnc_users`!).
   - Alle 7 Original-Konfigurationsoptionen (`enabled`, `forum_enabled`, `upload_path`, `max_width`, `max_height`, `max_size_kb`, `per_page_front`, `per_page_acp`) + sicherer GD-Bild-Upload (`JPG/PNG/GIF/WebP`, Dimensions- & KB-Prüfung) + 3D-SVG-Fallback für neutrale Release-ZIPs.
2. **Frontend, Profil-Tab & Forum-Award-Anzeige (`plugins/user-awards/Plugin.php`):**
   - `?route=awards` (`mode=overview`, `&user=<id>`, `mode=legend`, `mode=choose` inkl. POST), Seitenbox-Widget `user_awards_box` & Dashboard-Zeile im Persönlichen Bereich.
   - 0-Core-Patch Hydration für den **Profil-Tab `Awards`** (`mnc-prof-awards-tpl`) und die **Forum-Award-Anzeige unter dem Avatar in Forenthemen** (`mnc-f3-forum-award` per Bulk-Query in `layout.after_footer`).
3. **4-Tab-ACP (`plugins/user-awards/AwardAdminRenderer.php`):**
   - `Alle Awards` (inkl. Statistik aktiv/gesperrt, Abmessungen, Edit-Historie, klickbare User-Zähler, Dropdown `Forum-Award für User wählen` & freistehende CMS-3D-Glanz-Icons), `Award erstellen / bearbeiten`, `User hinzufügen / entfernen` + Einzel-User-Ansicht (*Aktivierte / Deaktivierte Awards*) + Forum-Award-Wahl, sowie `Konfiguration (7)`.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/user-awards/AwardService.php` *(neu)*
- `upload_files/plugins/user-awards/AwardAdminRenderer.php` *(neu)*
- `upload_files/plugins/user-awards/Plugin.php` *(kompletter 1:1 Clean-Room-Vollausbau)*
- `upload_files/plugins/user-awards/plugin.json` *(Version `1.1.0`)*
- `upload_files/plugins/video-library/Plugin.php` *(Einsendungen immer unfreigeschaltet `is_active=0/is_submitted=1`, Drag-&-Drop ohne Browser-Autoplay & XHR-Upload-Ladebalken)*
- `tests/run_tests.php` *(Test #162 um `is_submitted=1`/DropZone/Progress-Bar erweitert + neuer End-to-End-Test #164 für `user-awards`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **227/227** PHP-Dateien (`225` in `upload_files/` + `2` in `addon_variants/`) fehlerfrei (lokal PHP 8.5.13 & live PHP 8.5.14) · **164/164 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 825,3 KB – **0 Core-Patches!**) · `MyNextCMS-1.0.0.zip` (318 Dateien, 2.382,9 KB) · Theme-ZIP (1.218,6 KB) · **19** Addon-ZIPs (`user-awards` 25,3 KB, `video-library` 67,0 KB) + 1 Varianten-ZIP (`shoutbox-modern` 35,7 KB).
- **Live-Deploy & Migration (`https://mynextcms.de/`):** `MIGRATE_AWARDS_OK: awards=8 images=8 grants=21 users=10(aktiv)/11(gesamt) forum_awards=5` · `HTTP_AWARDS=200`, `HTTP_LEGEND=200`, `HTTP_VIDSUB=200`.




---

## Schritt 276 – 28.12.2026: Video-Mediathek E-Mail- & PN-Benachrichtigungen beim Einsenden, Freischalten & Ablehnen 1:1 vervollständigt

### Ziel
Behebung fehlender E-Mail- und PN-Benachrichtigungen beim Video-Einsenden (`video-library`):
1. `VideoService::notifyAdmins()` verschickte zuvor keine Admin-E-Mails und übersprang die PN bei Selbst-Einsendung durch Admin #1 (`if ($rid === $fromId)` / Core-PM-Selbstversand-Sperre).
2. Beim Einsenden ging noch keine Eingangsbestätigungs-E-Mail an den Einsender (`contact_email`) raus, und der Original-Hinweis über dem Einsenden-Formular fehlte.
3. Im ACP fehlte im Flash-Banner die Rückmeldung über den tatsächlichen E-Mail-Versandstatus bei Freigabe/Ablehnung; zudem stand live noch `site_email = info@mynextcms.com` statt `noreply@mynextcms.de`.

### Erstellte / geänderte Dateien (4 Dateien)
- `upload_files/plugins/video-library/VideoService.php` *(neu `sendSubmitReceiptMail()`, `sendSubmitDecisionMail(): bool`, `notifyAdmins()` versendet jetzt PN [bei Selbst-Test als System-PN `sender_id=0`] **und** Admin-E-Mail an alle `notify_pm_ids`-Empfänger bzw. `site_email`-Fallback)*
- `upload_files/plugins/video-library/Plugin.php` *(Original-Hinweis im Einsenden-Formular + automatischer Versand der Eingangsbestätigungs-E-Mail an den Einsender + Kontakt-E-Mail im Admin-Benachrichtigungstext)*
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(klare E-Mail-Versandbestätigung bzw. Fehlerhinweis im ACP-Flash-Banner beim Freischalten/Ablehnen eingesendeter Videos)*
- `tests/run_tests.php` *(Test #162 prüft jetzt Admin-E-Mail, Einsender-Bestätigungs-E-Mail und Admin-PN bei Selbst-Einsendung mit `mail_transport=memory`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **227/227** PHP-Dateien fehlerfrei (lokal PHP 8.5.13 & live PHP 8.5.14) · **164/164 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (825,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (2.383,9 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (68,0 KB).
- **Live-Deploy (`https://mynextcms.de/`):** Alle 3 Dateien hochgeladen & remote gelintet, `site_email` auf `noreply@mynextcms.de` korrigiert (`HTTP_VIDSUB=200`).




---

## Schritt 277 – 28.12.2026: Video-Mediathek ACP 1:1 Spalte „Video Link“ (eigene Clean-Room-SVG-Anbieterlogos für YouTube, MP4/M4V, WebM, Audio & Portale)

### Ziel
Umsetzung des direkten Nutzer-Wunsches (`Screenshot 2026-12-28 at 07-05-24 my.Next Gaming Administration.png`): Ergänzung der fehlenden 1:1 Spalte **„Video Link“** in der ACP-Videotabelle (zwischen `Veröffentlicht` und `Kategorie` → 15 Spalten) mit klickbaren, 100 % eigenständigen Clean-Room-SVG-Logos (YouTube, MP4/M4V, WebM, MP3/M4A, Vimeo, Dailymotion, Twitch), die direkt zum Original-Video bzw. zur lokalen Datei führen.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(neue Spalte `Video Link` + `renderProviderLinkCell()` mit eigenen SVG-Badges)*
- `tests/run_tests.php` *(Test #162 prüft jetzt zusätzlich auf die Spalte `Video Link` & YouTube-Direktlink)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **227/227** PHP-Dateien fehlerfrei (lokal PHP 8.5.13 & live PHP 8.5.14) · **164/164 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (825,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (2.384,9 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (68,9 KB).
- **Live-Deploy (`https://mynextcms.de/`):** `VideoAdminRenderer.php` hochgeladen & remote PHP-8.5.14-gelintet.




---

## Schritt 278 – 28.12.2026: Video-Mediathek ACP 1:1 Seite „Hier können Sie die Videos sortieren“ (`tab=sort`)

### Ziel
Vollständige 1:1-Umsetzung der ACP-Sortierseite (`Screenshot 2026-12-28 at 07-07-50 my.Next Gaming Administration.png`):
- 4 1-Klick-Auto-Sortier-Kacheln (*SIDs nach Datum ALT→NEU*, *NEU→ALT*, *Aufrufe WENIG→VIEL*, *VIEL→WENIG*) mit eigenen Clean-Room-SVG-Pfeil-Icons.
- Große Mehrfachauswahl-Liste (`STRG`/`SHIFT`, Format `SID:X Erstellt:TT.MM.JJJJ - SS:MM | Titel`).
- Sektion *Spezielle Sortieroptionen* (*Wert X erhöhen*, *Wert X verringern*) mit Buttons **Hoch**, **Runter** (+1/-1 oder ±X) & **Abbrechen**.

### Erstellte / geänderte Dateien (2 Dateien)
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(POST-Handler `sort_preset` & `sort_shift` + 1:1 `tab=sort`-Ansicht)*
- `tests/run_tests.php` *(Test #162 prüft jetzt auch die 1:1 `tab=sort`-Ansicht)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **227/227** PHP-Dateien fehlerfrei (lokal PHP 8.5.13 & live PHP 8.5.14) · **164/164 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (825,3 KB, 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (2.386,7 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (70,8 KB).
- **Live-Deploy (`https://mynextcms.de/`):** `VideoAdminRenderer.php` hochgeladen & remote PHP-8.5.14-gelintet.




---

## Schritt 279 – 28.12.2026: Hotfix `user-awards` Forum-Award- & Profil-Tab-Grafikpfad unter Pretty URLs (`/uploads/awards/...`)

### Ziel
Behebung des kaputten Award-Bildes (nur Alt-Text „Silber Teamplayer“) unter dem Avatar in Forenthemen mit Pretty URLs (`/forum/thema/...`, `Screenshot 2026-12-28 at 07-16-25`): Der relative Pfad `uploads/awards/...` im per JS injizierten JSON-HTML wurde auf Unterpfaden relativ zu `/forum/thema/` aufgelöst.

### Erstellte / geänderte Dateien (1 Datei)
- `upload_files/plugins/user-awards/Plugin.php` *(`UrlRewriter::detectBasePath()` als `$basePrefix` für `renderForumAwardsInjection()` und `renderProfileTabHydration()`, sodass Award-Grafiken unter Pretty URLs immer sauber von `/uploads/awards/...` laden – zudem in voller Originalgröße bis `140×100 px` im Forum)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **227/227** PHP-Dateien fehlerfrei (lokal PHP 8.5.13 & live PHP 8.5.14) · **164/164 bestanden** (`0` Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-Addon-user-awards-1.0.0.zip` (25,4 KB) & Komplett-ZIP neu gebaut.
- **Live-Deploy (`https://mynextcms.de/`):** `plugins/user-awards/Plugin.php` hochgeladen & remote PHP-8.5.14-gelintet.


---

## Schritt 280 – 28.12.2026: Paket C Start – AddOn #12 `ts3-discord-viewer` v1.1.0 (TeamSpeak 3 Viewer 2.0 & komplettes ServerQuery-Webinterface) + 1:1 `Videos`-Navbox

### Ziel
100 % Clean-Room-Vollausbau von **AddOn #12 `ts3-discord-viewer` v1.1.0** (Start Paket C, 0 Core-Patches, 0 Fremdgrafiken) nach 3 abgenommenen ungekürzten Desktop-Vorschauen sowie 1:1-Optik-Angleichung der rechten **`Videos`-Navbox** (`video-library`) laut Nutzer-Screenshot:
- **TS3-Service & Clean-Room Icons (`Ts3Service.php`):**
  - Echter PHP-8.5-TCP-ServerQuery-Client (`fetchLiveTs3`, `executeWebCommand`, 0 Runtime-Warnings via `openTcpSocket()`), hierarchischer Kanal-/Client-Baum (`buildChannelTree()` mit Ausblendung von Channels, Subchannels & Nicks), DB-Cache-TTL, serverseitiger Discord-Widget-JSON-Fetcher (0 Tracking-Iframes), Rollen-Mindeststatus-Prüfung & Bot-Schutz.
  - 100 % eigenständige, gestochen scharfe **TS3-SVG-Icons** (Server, Channel Grün/Gelb/Rot, Home, Moderiert, Musik, Client Online/Spricht/Away/Stumm/Aufnahme/Commander, Gruppen-Badges `Q/S/C/O/V`, Serverinfo-Icons) + zentrale CMS-SVG-Länderflaggen (`Services\Flags`).
  - Alle **85+ `virtualserver_*`-Statistik-Felder** mit deutscher Formatierung (Uptime, Bytes, Bandbreite, Zeitstempel) und alle **110 TS3-ServerQuery-Befehls-Vorlagen** für das Webinterface.
- **Ungekürztes 4-Tab-ACP inkl. komplettem TS3 Webinterface (`Ts3AdminRenderer.php`):**
  - **Tab 1 (`list`):** Vollständige 10-Spalten-Server-Übersicht inkl. freistehender 3D-Glanz-Icons (Live-Vorschau, Bearbeiten, Webinterface, Aktiv-Toggle, Löschen).
  - **Tab 2 (`edit`):** Alle **56 Einzelpunkte** 1:1 (9 Live-Server-/Metadaten-Zeilen, Basis/Ports/SID, 4 Navbox-Kürzungen, DB-Cache, Statistik-Mehrfachauswahl aller 85+ Felder, Maße/Schriftgröße/Hover, 5 Farben + 2 Schriftarten, Join-Link/Passwort, Live-Channel-/Subchannel-/Nick-Ausblendungen, Icon-Sets, Mindeststatus, Notizen, Bearbeitungs-Protokoll, Webinterface-Login & `Verbindung jetzt live testen`).
  - **Tab 3 (`web`):** Vollständiges **TS3 Webinterface** (ServerQuery-Login-Maske mit DB-Passwort-Übernahme + 2-Spalten-Live-Dashboard: Live-Baum mit Suche/`Belegt`/`Zuklappen`/Direkt-Join/Client-Schnellaktionen *Anstupsen, PN, Kick* & globaler Server-Nachricht links; ServerQuery-Konsole + Live-Ausgabe, durchsuchbare 110 Befehls-Vorlagen mit 1-Klick-Übernahme, Verbinden & Serverinfo mit Willkommensnachricht, Host-Banner & allen 4 Join-Feldern *Nick, Server-PW, Channel-PW, Privilege-Key/Token* rechts).
  - **Tab 4 (`config`):** Globale Konfiguration (Modul aktiv, Navbox Dropdown vs. Liste, Navbox klappbar, Bot-Schutz, AJAX-Intervall, Serverdaten-Link) + Tab `preview`.
- **Frontend & Rechte Navbox (`ts3-discord-viewer/Plugin.php`):**
  - 1:1 Vollansicht (`?route=voice`) mit Live-Hero, 1-Klick-`Verbinden`, `IP kopieren`, `Aktualisieren` (JSON-AJAX-Endpunkt `?route=voice&ajax=1&scope=full|nav`, 20s Auto-Refresh), Nick-Eingabe, Echtzeit-Suche, `Nur belegte`, `Alle zuklappen`, 2-Spalten-Layout (*Kanäle & Benutzer* links + *Serverinfo(s)* rechts), Channel-/Client-Hover-Popups, aufklappbarer 16-Icon-Legende & optionaler Discord-Ansicht.
  - Rechte Navbox **`TS Viewer`** (`voice_viewer_box`) mit Bot-Schutz, Dropdown/Liste, Klappbar, Zeichenkürzungen, AJAX-Refresh & Direkt-Join.
- **1:1 `Videos`-Navbox (`video-library/Plugin.php`):** Highlight-Titel als abgerundete weiße Pill-Zeile mit grünem Punkt, direkter Mini-Player (YouTube-NoCookie / HTML5-Video) im dunklen abgerundeten Rahmen mit grünem Rand & Glow (volle Boxbreite), vollbreite weiße Pill-Zeilen mit grünem Punkt für Videos & Chat-SVG-Icon für Kommentare.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/ts3-discord-viewer/plugin.json` *(Version `1.1.0`)*
- `upload_files/plugins/ts3-discord-viewer/Ts3Service.php` *(neu)*
- `upload_files/plugins/ts3-discord-viewer/Ts3AdminRenderer.php` *(neu)*
- `upload_files/plugins/ts3-discord-viewer/Plugin.php` *(Vollausbau Frontend, AJAX & rechte Navbox)*
- `upload_files/plugins/video-library/Plugin.php` *(1:1 `Videos`-Navbox mit Mini-Player & vollbreiten Pill-Zeilen)*
- `tests/run_tests.php` *(erweitert auf 165 End-to-End-Tests inkl. Test #165 für `ts3-discord-viewer` v1.1.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **227/227** PHP-Dateien in `upload_files/` fehlerfrei (`0` Fehler) · **Testsuite:** **165/165 bestanden** (`0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 825,3 KB) · `MyNextCMS-1.0.0.zip` (320 Dateien, 2.429,4 KB) · Theme-ZIP · **19** Addon-ZIPs (`MyNextCMS-Addon-ts3-discord-viewer-1.0.0.zip` 46,8 KB, `MyNextCMS-Addon-video-library-1.0.0.zip` 71,7 KB) + 1 Varianten-ZIP neu gebaut.
- **Live-Deploy & Altdaten-Migration (`https://mynextcms.de/`):**
  - `ts3-discord-viewer` v1.1.0 aktiviert, Server `my.Next Gaming` (`88.99.10.130:9987`, Query `10011`, SID `1`) + globale Konfiguration + **3 Teamspeak-FAQs** (*my.Next Gaming TS3 Zugangsdaten*, *Download*, *TS Viewer*) + rechte Seitenbox **`TS Viewer`** migriert.
  - **Live-ServerQuery-Test vom Webserver:** `ONLINE name=my.Next Gaming clients=0/32 channels=16` (TCP-Port `10011` direkt offen!), `HTTP_VOICE=200`, `HTTP_AJAX=200`, `HTTP_FAQ=200`, `HTTP_HOME=200`.

---

## Schritt 281 – 28.12.2026: Paket C (2/6) – AddOn #13 `gameserver-control` v2.3.0 (1:1 Gameserver-Viewer, linke Navbox `Server` & CoD Server-Control 2.3) + Dark-Mode Dropdown-Pill-Fix

### Ziel
100 % Clean-Room-Vollausbau von **AddOn #13 `gameserver-control` v2.3.0** (0 Core-Patches, 0 kopierte Fremdgrafiken) nach 4 ungekürzten Desktop-Vorschauen & direktem 1:1-Seitenvergleich mit `mynextgaming.de` (inkl. Dark-Mode-Korrektur der Hauptnavigations-Pille in `themes/mynextgaming/theme.css`).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **Erweiterter UDP-Query- & Direkt-RCON-Client (`ServerQuery.php`):**
   - Warnungsfreie UDP-Sockets (`openUdpSocket()`), vollständige Quake3/CoD- & Valve-Source-A2S-Abfrage inklusive aller **13 Server-Detailfelder** (`Hostname`, `Karten Name`, `Spielname`, `Spieler`, `Maximale-Spieler`, `Protokoll Version`, `Bots`, `Dedizierter Server`, `Server Betriebssystem`, `Passwort`, `VAC`, `Spiel-Version` inkl. CoD4X-Build-Fallback, `Ping`).
   - Direkter **UDP-RCON-Client** (`rconSend()`, `parseRconStatus()`) für Live-Spielerliste (Slot, Score, Ping, GUID, IP), Map-Wechsel, Fast-/Map-Restart, Next-Map, Config-Exec, Gametype, Clanwar-Passwort, `say`, Kick, Temp-Ban, Perm-Ban, Unban & gefilterte RCON-Konsole.
2. **Ubuntu-Agent-2.3-Client (`AgentClient.php`):**
   - 100 % abwärtskompatibel zur nativen v1-API (`sendCommand()` für Test #48) **plus** vollständige Live-Kompatibilität zu `cod_control_agent.py` v2.3 (`callAgent23()` mit `Authorization: Bearer`, `X-PK-Timestamp`, `X-PK-Signature: sha256=…`, konfigurierbarem `verify_ssl`, `status`, `start`, `stop`, `restart`, `set_mod`, `set_start_cfg`, `read_cfg`, `save_cfg`, `upload_chunk`, `upload_finish`, `delete_pkg`, `set_schedule`).
3. **Gameserver-Service, 9-Module-Katalog & Clean-Room Map-Karten (`GameserverService.php`):**
   - Schema-Auto-Migration (`mnc_plug_gameservers`, `mnc_plug_gameserver_logs`, `mnc_plug_gsv_control`), alle 9 GSV-Spiele-Module, 3-Stufen-Rechtematrix (`mod`, `admin`, `power`), taktische Clean-Room-SVG-Mapkarten & Game-Badges (0 Emojis) sowie optionaler Upload eigener Map-Screenshots (`.jpg/.png/.webp` → `uploads/gameservers/maps/`).
4. **1:1 Frontend, linke Navbox `Server` & 2-Spalten-Kartenansicht (`Plugin.php`):**
   - `?route=servers` (*Clan Gameserver Übersicht*: Smaragd-Hero, 4 KPI-Karten, Server-Karten mit Progress-Bar, `Beitreten`, `Details →`, `Unsere Server`, `Server steuern →`).
   - `?route=servers&view=cards` (*Unsere Server*: 2-Spalten-Kartenansicht mit großer Map-Vorschau, 4 Infozeilen, Fortschrittsbalken & `Details anzeigen / Beitreten / Steuern`).
   - `?route=servers&id=…` (*Server-Details*: Hero, Hostname/IP/Karte, große Map-Vorschau + optionales Streamingbanner, alle 13 Infozeilen & sortierbare Spieler-Tabelle).
   - Linke Navbox **`Server`** (`gameserver_viewer_box`, direkt unter `Laberecke`): Map-Vorschau in konfigurierbarer `Navbox-Breite` (`150px`), Join-/Info-Icons, `Details anzeigen`, `IP / Port / Karte / Spieler`, `Serverliste` & `Server steuern →`.
5. **CoD Server-Control 2.3 (identisch im Frontend `?route=server-control` & ACP `?route=cod-control`, `ControlWorkspaceRenderer.php`):**
   - Server-Auswahlkarten, Power-Buttons (`Hochfahren / Neustarten / Runterfahren`) & alle **6 Tabs ungekürzt**: `Live & Steuerung` (2×2 Live-KPIs, Map/Runden, Config/Start-Config/Modus/Passwort, vollbreite `say`-Leiste, vollbreiter Auto-Restart-Zeitplan mit Mo–So & Spieler-Schutz), `Spieler & Banns`, `Mods & Configs` (Mod-Wechsel, 1-MB-Chunked-Upload bis 120 MB mit Fortschrittsbalken, Paket-Chips mit Löschen, Config-Editor mit `.bak`-Backup), `RCON-Konsole`, `Rechte & Logbuch` (Statusfarben) & `Server & Agent einrichten` (globale 3-Stufen-Rechtematrix + alle 13 Server-Felder).
6. **GSV ACP (`admin/index.php?route=gameservers`, `GameserverAdminRenderer.php`):**
   - 1:1 Umsetzung inkl. 3 Schnellkarten, 6-Spalten-Serverliste mit interaktiven Status-/Navbox-Pills & Massenaktionen, aufklappbarem 9-Module-Kartenraster (`9 / 9 Module aktiv`), Server-Formular (+ Map-Upload), allen **8 GSV-Einstellungen** sowie `Hilfe & Fehlerbehebung`.
7. **Theme-Feinschliff (`themes/mynextgaming/theme.css`):**
   - Dark-Mode-Dropdown-Pille (`html[data-mode="dark"] .mnc-mng-nav-pill`) von ungültigem `background-color: linear-gradient(...)` auf sauberes `background: linear-gradient(180deg, #476d4c 0%, #36593c 55%, #2a4930 100%)` korrigiert – 1:1 wie im Original.

### Erstellte / geänderte Dateien (9 Dateien)
- `upload_files/plugins/gameserver-control/plugin.json` *(Version `2.3.0`)*
- `upload_files/plugins/gameserver-control/ServerQuery.php` *(13 Detailfelder, Direkt-UDP-RCON & Status-Parser)*
- `upload_files/plugins/gameserver-control/AgentClient.php` *(v1-API + Ubuntu-Agent-2.3-Live-Protokoll)*
- `upload_files/plugins/gameserver-control/GameserverService.php` *(neu)*
- `upload_files/plugins/gameserver-control/ControlWorkspaceRenderer.php` *(neu)*
- `upload_files/plugins/gameserver-control/GameserverAdminRenderer.php` *(neu)*
- `upload_files/plugins/gameserver-control/Plugin.php` *(1:1 Übersicht, Kartenansicht, Details, Navbox & Routing)*
- `upload_files/themes/mynextgaming/theme.css` *(Dark-Mode Dropdown-Pille 1:1 korrigiert)*
- `tests/run_tests.php` *(erweitert auf 166 End-to-End-Tests inkl. Test #166 für `gameserver-control` v2.3.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **230/230** PHP-Dateien in `upload_files/` fehlerfrei (`0` Fehler) · **Testsuite:** **166/166 bestanden** (`0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 826,0 KB) · `MyNextCMS-1.0.0.zip` (323 Dateien, 2.470,0 KB) · Theme-ZIP (1.218,7 KB) · **19** Addon-ZIPs (`MyNextCMS-Addon-gameserver-control-1.0.0.zip` 49,2 KB) + 1 Varianten-ZIP neu gebaut.
- **Live-Deploy & Altdaten-Migration (`https://mynextcms.de/`):**
  - `gameserver-control` v2.3.0 aktiviert, beide GSV-Server (`88.99.10.130:28960` CoD4 & `88.99.10.130:28965` CoD2), beide CoD-Control-Server (`cod4server` & `cod2server`), alle **78 Audit-Log-Einträge**, GSV-/Control-Konfigurationen, linke Navbox **`Server`** (direkt unter `Laberecke`) & Top-Menü-Links migriert.
  - **Live-Verifikation:** Beide Server per Live-UDP (`mp_crash` 1 ms, `mp_toujane` 2 ms) **ONLINE** und beide Ubuntu-Agent-2.3-Handshakes (`https://server.mynextgaming.de:8443`) **OK** (`public_mng.cfg` / `rifles_only_mng.cfg`); **433 echte Modul-Map-Bilder** (`cod4/`, `cod2/`, `cod/`, `coduo/`, `codwaw/`, `codmw3/`, `cstrike/`, `left4dead/`, `left4dead2/`, `hl2mp/`, `tf/`, `bf2/`, `aix2/`, `bc2/`, `usermaps/` inkl. `_big`-Varianten) nach `/home/kqkzovjx/public_html/uploads/gameservers/maps/` importiert (Release-ZIPs bleiben 100 % Clean-Room mit SVG-Fallback) und per Live-Screenshots in Übersicht, „Unsere Server“, Server-Details & linker Navbox `Server` 1:1 verifiziert.

---

## Schritt 282 – 28.12.2026: Paket C (3/6) – AddOn #14 `clan-squads` v2.0.0 (1:1 Memberliste & Squads, 35 Dienstgrade, Vollstatistik, Profil-Integration, Clan-Regeln-FAQ & 6-Tab-ACP) + News-Aufmachergrafik oben rechts

### Ziel
100 % Clean-Room-Vollausbau von **AddOn #14 `clan-squads` v2.0.0** (0 Core-Patches, 0 kopierte Fremdgrafiken in Release-ZIPs) nach 4 abgenommenen ungekürzten Desktop-Vorschauen & direktem 1:1-Abgleich mit `mynextgaming.de` sowie Wiederherstellung der News-Aufmachergrafik / Kategoriebild-Position oben rechts auf Startseite, News-Übersicht und News-Detailseite.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **5-Tabellen-Schema & Bulk-Datenschicht (`SquadService.php`):**
   - Idempotente Schema-Auto-Migration für SQLite & MariaDB (`mnc_plug_squads` inkl. `banner_file`, `banner_width/height`, `is_collapsible`, `back_link`, `use_bg`, `bg_repeat`, `mnc_plug_squad_members` inkl. `rank_id`, `mnc_plug_squad_games`, `mnc_plug_squad_ranks`, `mnc_plug_squad_user_games`).
   - 0-N+1-Bulk-Loader (`loadRoster()`), Upload-Validierung (`banners/`, `games/`, `ranks/` unter `uploads/squads/`), Clean-Room-Gradient-Banner & SVG-Dienstgrad-Fallbacks für neutrale Installationen sowie direkte Anbindung an den zentralen CMS-SVG-Flaggenservice (`Services\Flags::forUser()` für alle DACH-Bundesländer & Länder).
2. **Ungekürztes 6-Tab-ACP (`SquadAdminRenderer.php`):**
   - **Tab 1 (`squads`):** Squads anlegen/bearbeiten/löschen (alle 10 Felder inkl. Banner-Upload, Klappbar, Zurück-Link, BG-Optionen) + Mitglied-Zuweisung (Position, Status, Dienstgrad, Sortierung & optionale Spiele-Übernahme; 100 % abwärtskompatibel zu Test #45).
   - **Tab 2 (`members`):** Eindeutige Clanmember-Übersicht mit 4 KPIs, Squad-Zuordnungen, Dienstgrad, Spiel-Icons & Inline-Spiele-/Rang-Pflege.
   - **Tab 3 (`games`):** Spielekatalog (Boxart-Upload, Maße, Sortierung, Spielerzähler).
   - **Tab 4 (`ranks`):** Dienstgrad-Verwaltung (35+ Ränge, Abzeichen-Upload, Maße, Sortierung, Verwendungszähler).
   - **Tab 5 (`mail`):** **Squad-Rundmail** via `$app->mailer()->send()` an einzelnes Squad oder alle eindeutigen Clanmember (automatisch dedupliziert + optionales CC an Absender).
   - **Tab 6 (`config`):** Alle **12 Original-Konfigurationsoptionen** (Aktiv, Profil-Spiele-Bearbeitung, Registrierungs-Abfrage, Klappbare Squads, Spiele-Legende, Dienstgrade, Statistik, Clan-Tag, Grafik-Pfade inkl. Schreibrechts-Badge, Icon-Maße `40×40`, Mindeststatus).
3. **1:1 Frontend, Profil-/Account-Integration & Clan-Regeln-FAQ (`Plugin.php`):**
   - `?route=squads`: Hero (`Die Memberliste vom mNG | Clan` + `N Member`, `Statistik`, `Dienstgrade`), klickbare Spiel-Filter-Chips, vollbreite Squad-Banner (mit Count-Badge & `<details>` für klappbare Squads), exakte **9-Spalten-Tabelle** (`Avatar | Nickname | Status | Games | Land | Messenger | eM | PN | DG`) & Spiele-Legende am Seitenende.
   - `?route=squads&view=ranks`: 2-Spalten-Dienstgrad-Legende (`RANG #1` .. `RANG #35`).
   - `?route=squads&view=stats`: 4 KPI-Karten, 7-zeilige *Benutzer- & Avatar-Details*-Tabelle sowie zwei vollbreite 2-Spalten-Karten **Games Member** & **Games User** über alle 12 Einzelspiele.
   - Profil-Integration: `profile.gamer_infos_extra` (Squads, Dienstgrad-Abzeichen & Spiele-Icons), 0-Core-Patch-Hydration für Profil-Tab `Squads`, Spiele-Auswahl im Persönlichen Bereich (`account.profile_gaming_extra` / `account.profile_saved`) & Seitenbox-Widget `clan_squads_box`.
   - `Clan Regeln?` FAQ-Seed (Test #151) und vollständige Deinstallation aller 5 Tabellen + FAQ-Einträge.
4. **News-Aufmachergrafik oben rechts wiederhergestellt:**
   - `.mnc-news-header-img` in `themes/mynextgaming/views/home.php`, `themes/default/views/content/list.php` und `themes/default/views/content/show.php` wieder oben rechts platziert (Aufmachergrafik → Kategoriebild → Fallback `cat-news.svg`).

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/plugins/clan-squads/plugin.json` *(Version `2.0.0`)*
- `upload_files/plugins/clan-squads/SquadService.php` *(neu)*
- `upload_files/plugins/clan-squads/SquadAdminRenderer.php` *(neu)*
- `upload_files/plugins/clan-squads/Plugin.php` *(Vollausbau 1:1 Frontend, Profil-/Account-Hooks, Widget & 5-Tabellen-Lifecycle)*
- `upload_files/themes/mynextgaming/views/home.php`, `upload_files/themes/default/views/content/{list,show}.php` *(News-Aufmachergrafik / Kategoriebild wieder oben rechts)*
- `tests/run_tests.php` *(erweitert auf 167 End-to-End-Tests inkl. Test #167 für `clan-squads` v2.0.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **232/232** PHP-Dateien in `upload_files/` fehlerfrei (`0` Fehler) · **Testsuite:** **167/167 bestanden** (`0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 826,1 KB) · `MyNextCMS-1.0.0.zip` (325 Dateien, 2.493,3 KB) · Theme-ZIP (1.218,7 KB) · **19** Addon-ZIPs (`MyNextCMS-Addon-clan-squads-1.0.0.zip` 4 Dateien, 27,8 KB – 100 % Clean-Room) + 1 Varianten-ZIP neu gebaut.
- **Live-Deploy & Altdaten-Migration (`https://mynextcms.de/`):**
  - `clan-squads` v2.0.0 aktiviert, **7/7 Squads**, **12/12 Spiele**, **35/35 Dienstgrade**, **25/25 Squad-Mitglieder** (`0` übersprungen), **128 User-Spiel-Zuordnungen**, alle **12 Konfigurationsoptionen** (`mNG |`) & die originale **`Clan Regeln?`-FAQ (§§ 1–15)** aus `kqkzovjx_mng_src` migriert; die 54 eigenen Grafiken des Nutzers (7 Squad-Banner, 12 Spiel-Boxarts, 35 Dienstgrade) ausschließlich nach `/home/kqkzovjx/public_html/uploads/squads/{banners,games,ranks}/` eingespielt.
  - **Live-Verifikation:** Alle 3 Live-Ansichten (`?route=squads`, `?route=squads&view=ranks`, `?route=squads&view=stats`) per Edge-Headless-Screenshot 1:1 verifiziert (inkl. DACH-Bundeslandflaggen `DE-SH`, `DE-NW`, `DE-BB`, klappbaren Squads `FunnyTeam` & `mNG 4 Fun`, allen 35 Dienstgraden & beiden 12-Spiele-Statistikrastern).
  - **PLZ- & User-ID-Korrektur (Usermap & Memberliste):** Durch fehlende gelöschte Alt-User-IDs (`4, 9, 10, …`) in `pk__user` waren `pk__user.user_id` und `mnc_users.id` ab ID 4 gegeneinander verschoben. Beide Zuordnungen (`mnc_user_field_values` PLZ + `mnc_users.postal_code` sowie `mnc_plug_squad_members` + `mnc_plug_squad_user_games`) wurden strikt per Benutzername/E-Mail (101/101 Benutzer) korrigiert: Usermap zeigt jetzt **69/69 Mitglieder** 1:1 mit exakten PLZ (`[Stz] Baal 50181`, `=DVG=Killerfrey 74417`, `Anubis 55469`, `BeKkA 17268`, `Jockel 23566`, `Locke 32052`, `chris20 AT 3340`) und die Memberliste zeigt exakt die echten Squad-Besetzungen (`Jockel` & `MiTo` Clanleader, `BeKkA` Warorga, `icegirl08`/`ma77e`/`Matze`/`kumite`/`paschR` Fullmember, `Locke`/`Olli` Inaktive). `user-awards` war bereits korrekt per Benutzername gemappt.


---

## Schritt 283 – 28.12.2026: Paket C (4/6) – AddOn #15 `clan-wars-treasury` v2.0.0 (1:1 Warplaner, Match-Center, Statistik, FightUs/JoinUs, Kartenpool, War-Squads, Cent-genaue Clankasse, Profil-Tab, Kalender-Anbindung, Navbox `Wars` & 1:1 Smaragd-Panel-ACP)

### Ziel
100 % Clean-Room-Vollausbau von **AddOn #15 `clan-wars-treasury` v2.0.0** (0 Core-Patches, 0 kopierte Fremdgrafiken in Release-ZIPs) nach vollständigem lesendem 1:1-Abgleich mit `mynextgaming.de`, Analyse der Altdaten-DB `kqkzovjx_mng_src` sowie exakter 1:1-Übernahme des vom Nutzer vorgegebenen ACP-Layouts (`Screenshot 2026-12-28 at 15-20-05`).

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **13-Tabellen-Schema & Auto-Migration (`WarTreasuryService.php`):**
   - Vollständig abwärtskompatible Auto-Migration bestehender Tabellen `mnc_plug_wars` (inkl. 100 % Kalender-Kompatibilität zu `CalendarService::warsInRange()`), `mnc_plug_war_lineup` und `mnc_plug_treasury` (Cent-genau, `is_active`/`is_voluntary`) sowie 10 neue Tabellen (`plug_war_results`, `plug_war_games`, `plug_war_squads`, `plug_war_matches`, `plug_war_types`, `plug_war_locations`, `plug_war_maps`, `plug_war_fields`, `plug_war_join_fields`, `plug_war_applications`) für SQLite & MariaDB (`InnoDB`, `utf8mb4_unicode_ci`).
   - Zentrale Statistik-Engine (`computeClanStats()` für Clan-Gesamt & `computeUserWarStats()` für persönliche Profil-Statistiken), Cent-genaue Clankasse-Bilanz (`computeTreasurySummary()` inkl. Jahres-Filter), automatische Gesamtpunkt-Neuberechnung aus Map-Runden (`recalculateWarTotals()`), Upload-Validator (`uploads/wars/{images,maps,screens}/` mit `.htaccess`), zentrale CMS-SVG-Länderflaggen (`Services\Flags`) sowie taktische Clean-Room-SVG-Fallbacks für Maps/Games/Squads.
2. **Alle 8 Frontend-Ansichten, Navbox `Wars` & Profil-Tab `War Infos` 1:1 nach Vorlage (`WarFrontendRenderer.php` & `Plugin.php`):**
   - `?route=wars`: Smaragd-Hero (`WAR(s) vom mNG | - Clan` mit `Statistik` & `FightUs anfragen`), 5 umrandete KPI-Kacheln (`602 Wars gesamt`, `385 Siege`, `32 Unentschieden`, `176 Niederlagen`, `65% Siegquote`), einzeilige 5-Dropdown-Filterleiste (`Squad/Gegner/Game/Typ/Map Suche` + `OK`), 1:1 Match-Karten (38×38 Game-Icon-Box links, `mNG | VS Gegner`, grüne Squad- & graue Datums-/Typ-Pills, Ergebnis- & `Details →`-Pills rechts nebeneinander) + klassische Paginierung `Seiten (61)`.
   - `?route=wars&id=<id>`: 1:1 Match-Center mit dunkelgrünem Hero (Squad-Logo, Score-Box, Gegner-Banner & 5 Meta-Pills), 2-Spalten-Runden-Ergebnisboxen mit `[screenshot]`-Lightbox, 2-Spalten-Info-Panels (`Angaben vom mNG | Clan` in ACP-Statusfarben & `Info <Gegner>` inkl. Flaggen, Spamschutz-E-Mail-Formular & Custom-Felder) & 3-Spalten-Lineup (`✓ Zusagen`, `? Unentschlossen`, `✕ Absagen`).
   - `?route=war-stats`: 1:1 Statistik-Dashboard (5 KPIs, einzelne Balken mit Prozent-Pills für `Wars` & `Punkte`, `Kennzahlen & Bestände` & `Durchschnitt`, 2-Spalten-Aufschlüsselungen `Typen`, `Squads`, `Match`, `Games`, `Location`).
   - `?route=war-fightus` & `?route=war-joinus`: 1:1 2-Spalten-Formular-Tabellen mit hellgrünen Abschnitts-Balken (`Game Infos`, `Kontakt`, `Event`, `Info Fight` inkl. Banner-Upload & Kopie bzw. `Deine Daten` inkl. Mindestalter & Kopie), CMS-Captcha für Gäste und grünen Pill-Buttons (`Herausforderung`/`abbrechen`, `bewerben`/`abbrechen`).
   - `?route=war-maps` & `?route=war-squads`: 1:1 Dropdown-Filter `Anzeige Maps` + `Go`, 2-Spalten-Map-Karten (`#1 backlot` + `COD MW`-Badge, 160×120 Bild + `Beschreibung`/`Sortierung`/`Pfad`) & 2-Spalten-Squad-Karten mit Logo-Box und weißen Fighter-Pills in ACP-Statusfarben.
   - `?route=treasury`: 1:1 Clankasse (Gast strikt HTTP `403`, `Bilanz` mit Jahres-Dropdown + `Go` & 4-Spalten-Tabelle, `Einnahmen` & `Ausgaben` mit 5 Spalten & klassischer Paginierung, `Freiwillige Einzahlung` mit aufklappbarem `einzahlen`-Formular & Bankverbindung).
   - Rechte Seitenbox **`Wars`** (`clan_wars_box`, Position 3 direkt unter `Kalender`) mit zentrierten Match-Karten (Datum, `mNG | vs Gegner`, Game-Icon + Game, Squad, zentrierte Ergebnis-Pill `27 : 9 · Win` / `NO WAR`) & optionalem sanftem CSS-Auto-Scroll; Profil-Tab **`War Infos`** mit 0-Core-Patch Hydration über `layout.after_footer`.
3. **1:1 Smaragd-Panel-ACP (`WarAdminRenderer.php`):**
   - Exakt nach Nutzer-Screenshots umgesetzte Hauptansicht `Clanwars & Anfragen`: 3 aufgeräumte dunkelgrüne Smaragd-Panels (**Offene Anfragen** inkl. `+ Neuen War erstellen`-Pill, **Aktive Games**, **Games erledigt** mit 16×16 Game-Icons, allen einzelnen farbigen Runden-Ergebnissen `Won`/`Lost`/`Draw`/`ausgefallen`, getrennten Spalten `Datum`/`Zeit`, `anschauen`-Pill & klassischer Paginierung `Seiten (61): (1) 2 ... 10 weiter >`).
   - Alle 1:1 Unterseiten durchgängig im identischen 2-Spalten-Smaragd-Formularlayout mit dunkelgrüner Fußleiste & Übersichts-Panels direkt darunter: **`Neuen War erstellen`** (4 Abschnitts-Balken + `Vorhandenen Clan wählen`-Auto-Fill), **`WAR`-Detailansicht** (`anschauen` inkl. Flaggen, Banner, Ergebnistabelle & `War wieder aktivieren?`), **`Daten vom Bewerber`** (Join-Us-Detailansicht inkl. `Wieder zur Bearbeitung aktivieren` & `Bewerbung löschen?`), **`Game`/`Squad`/`Match`/`Typ`/`Location` erstellen & bearbeiten** (inkl. Mehrfach-Fighter-Listbox mit Rollen, `Zugewiesene Fighter`-Anzeige & `Grafik löschen?`), **`Map erstellen`/`MAP bearbeiten`**, **`Joinus Feld erstellen/bearbeiten`**, **`Fightus Feld erstellen/bearbeiten`** (einzelne `Feld 1..N`-Dropdown-Zeilen) sowie **`Clankasse` (`Neuer Eintrag für Einnahmen/Ausgaben` & `Eintrag bearbeiten`** mit getrennten `EURO`/`CENT`- & 6-teiligen Datum/Zeit-Feldern).
   - Alle 8 Original-Bereiche (`Clanwars & Anfragen`, `Bewerbungen (Join-Us)`, `Spiele, Squads & Server`, `Maps verwalten`, `Join-Us Felder`, `Eigene Felder`, `Rundmail`, `Konfiguration` mit allen 8 Abschnitten & 7 Farbwählern) sowie eigene ACP-Route `Clankasse` (`Bilanz` mit Jahres-Dropdown, `Einnahmen`, `Ausgaben` mit 1-Klick-Freischaltung vorgemerkter Einzahlungen).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/clan-wars-treasury/plugin.json` *(Version `2.0.0`)*
- `upload_files/plugins/clan-wars-treasury/WarTreasuryService.php` *(neu)*
- `upload_files/plugins/clan-wars-treasury/WarFrontendRenderer.php` *(neu)*
- `upload_files/plugins/clan-wars-treasury/WarAdminRenderer.php` *(neu)*
- `upload_files/plugins/clan-wars-treasury/Plugin.php` *(Vollausbau Routing, Widget, Profil-Tab & 13-Tabellen-Lifecycle)*
- `tests/run_tests.php` *(erweitert auf 168 End-to-End-Tests inkl. Test #168 für `clan-wars-treasury` v2.0.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **235/235** PHP-Dateien in `upload_files/` fehlerfrei (`0` Fehler, lokal PHP 8.5.13 & live PHP 8.5.14) · **Testsuite:** **168/168 bestanden** (`0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 826,8 KB) · `MyNextCMS-1.0.0.zip` (328 Dateien, 2.561,2 KB) · Theme-ZIP (1.218,7 KB) · **19** Addon-ZIPs (`MyNextCMS-Addon-clan-wars-treasury-1.0.0.zip` 5 Dateien, 69,0 KB · `MyNextCMS-Addon-ts3-discord-viewer-1.0.0.zip` 4 Dateien, 48,9 KB – 100 % Clean-Room) + 1 Varianten-ZIP neu gebaut.
- **BBCode & Inhaltsseiten-Parität (`app/Services/Bbcode.php` & `themes/default/views/content/page.php`):** Kombinierte `[FONT=<größe>=<hex>]`- & `[FONT=<hex>]`-Tags XSS-sicher ergänzt (inkl. Unit-Test); `content/page.php` 1:1 auf `INHALT · INHALTE`-Hero (`N Aufrufe` + `Druckansicht`), Kopf-/Bearbeitungsleiste (`(N mal gelesen)`, ACP-Bearbeiten- & Löschen-Icons) sowie PDF-/Druck-Fußzeile (`PDF anzeigen`, `PDF herunterladen`, `Druckbare Version`, `Seitenanfang ▴`) angeglichen; TS3-`Serverdaten`-Links live auf `/page?id=232` (`Teamspeak 3`) umgestellt.
- **1:1 TS3-Vollansicht (`?route=voice`) & `TS Viewer`-Navbox gegen `17-16-21` & `17-43-08` angeglichen (`ts3-discord-viewer/Plugin.php`):** Vollansicht als zusammenhängende Karte mit schlankem dunkelgrünem Hero (`12px 18px`, `2px`-Linie `#2f9649`, ohne grünen Punkt am Titel), nahtloser Toolbar, kompaktem Kanalbaum (`0/32`-Pill, ohne `Joinen`/`0/1` & `└`-Äste), `Serverinfo(s)` ohne `9 Felder`-Label & weißer `Legende anzeigen`-Karte; rechte `TS Viewer`-Navbox im zusammenhängenden Kasten mit zartgrünem Status-Kopf (Halo-Punkt + `0/32` + eckige `Aktiv`/`↻`-Buttons), Nick-Streifen, abgerundeter Server-Kapsel (`my.Next Gaming`), klickbaren Auf-/Zuklapp-Pfeilen (`▾ Fun War`, `▾ Pause`), gestrichelten Baum-Linien (`border-left: 1px dashed`) & zartgrünem Footer (`Vollansicht` / `Serverdaten`).
- **1:1 Frontend-Pixel-Feinschliff (gegen alle Live-Seiten von `mynextgaming.de` inkl. eingeloggter Clankasse, FightUs & TS3-Navbox):** Zusammenhängende Gesamtkarte (`.mnc-wt-card`) mit schlankerem dunkelgrünem Header (`12px 18px`, `2px`-Abschlusslinie `#2f9649`) & feinerer Typografie (`font-weight: 700/600` statt `800`), alle 5 KPI-Kacheln mit `3,5px`-Links-Akzentbalken (`602 / 385 / 32 / 176 / 65%` exakt synchronisiert), Clankasse-Bilanz-Tabelle auf feste 4-Spalten-Breiten (`.mnc-wt-kv-4`, behebt senkrechten Textumbruch), alle 5 Clankasse-Header-Buttons & 2 Bilanz-Dropdowns (`Bilanz`/`Einnahmen`/`Ausgaben` + Jahr), FightUs `anschauen`-Links, `Squads`-Statistik auf aktive War-Squads gefiltert & `TS Viewer`-Navbox (`ts3-discord-viewer/Plugin.php`) ohne `(16)` und mit kompakter Zeilenhöhe (`line-height: 1.2`, `10.5px`) exakt auf Originalhöhe gebracht.
- **Live-Deploy & Altdaten-Migration (`https://mynextcms.de/`):**
  - `clan-wars-treasury` v2.0.0 aktiviert; **101/101** Benutzer strikt per Benutzername/E-Mail gemappt; **602/602** Clanwars, **1.164/1.164** Map-Runden, **9** aktive Lineups, **6** Games, **3** War-Squads, **2** Matchtypen, **13** Spieltypen, **2** Locations, **81** Maps, **1** FightUs-Feld (+ 10 Werte), **6** JoinUs-Bewerbungen, komplette Konfiguration & **81/81** Clankasse-Buchungen (exakter Saldo **`9,55 €`**: `+504,63 €` Einnahmen / `-495,08 €` Ausgaben – 1:1 identisch zu `mynextgaming.de`) aus `kqkzovjx_mng_src` migriert; rechte Seitenbox **`Wars`** auf Position 3 direkt unter `Kalender` aktiviert.
  - **1.287 historische Bilder des Nutzers** (`82` Map-Bilder in `uploads/wars/maps/` & `1.205` Match-Screenshots, Game-Icons & Squad-Logos in `uploads/wars/images/`, inkl. Apache-2.4-`.htaccess`) live eingespielt; alle 10 Live-Endpunkte & 4 ungekürzte Desktop-Vorschauen (`Vorschau_Addon15_{Wars,WarDetail,WarStats,WarMaps}_Live.png`) 1:1 verifiziert.


---

## Schritt 284 – 28.12.2026: Paket C (5/6) – AddOn #16 `clan-tournaments` v2.0.0 (1:1 Turniermanager mit Vorrunde A–H, K.o.-Bracket, Team-/Einzelspieler-Bewerbungen, Auslosung, Druckansicht, Statistik, Profilfeldern, Navbox `Turnier neu`, Profil-Tab `Turniere`, Kalender-Anbindung & 8-Tab-Smaragd-ACP)

### Ziel
100 % Clean-Room-Vollausbau von **AddOn #16 `clan-tournaments` v2.0.0** (0 Core-Patches, 0 kopierte Fremdgrafiken in Release-ZIPs) nach vollständiger rein lesender Seite-für-Seite-Prüfung auf `mynextgaming.de` sowie Altdaten-Analyse von 14 Tabellen in `kqkzovjx_mng_src`, inklusive sofortiger Live-Vorschau im Browser auf `http://mynextcms.de/`.

### Getroffene Architektur- & Umsetzungsentscheidungen
1. **10-Tabellen-Schema & Berechnungs-Engine (`TournamentService.php`):**
   - Vollständig abwärtskompatible Auto-Migration (SQLite & MariaDB `InnoDB`/`utf8mb4_unicode_ci`, 100 % kompatibel zu Test #47 & `CalendarService::tournamentsInRange()`): `plug_tournaments`, `plug_tournament_entries`, `plug_tournament_players`, `plug_tournament_matches`, `plug_tournament_draws`, `plug_tournament_games`, `plug_tournament_maps`, `plug_tournament_locations`, `plug_tournament_fields`, `plug_tournament_locks`.
   - Fortschrittsberechnung (`computeProgressPercent()`), Vorrunden-Gruppentabellen A–H (`computeGroupStandings()` inkl. Wertungs-Flag `is_rated`, Punktevergabe & manueller Rang-Korrektur), Zufalls-Auslosung (`performDraw()`), automatische K.o.-Fortschreibung (`syncKoProgression()` inkl. Achtelfinale → Viertelfinale → Halbfinale → Finale & Spiel um Platz 3/4 + Teilnehmer-Rang-Flags), Statistik-Engine (`computeStats()`), Profil-Tab-Abfrage (`userTournaments()`), 3-Fehlversuche/24h-IP-Sperre (`plug_tournament_locks`), Upload-Validator (`uploads/tournaments/{banners,games,maps,screens,teams,fields}/` + `.htaccess`) & taktische Clean-Room-SVG-Fallbacks.
2. **Alle 10 Frontend-Ansichten, 3 Seitenboxen & Profil-Tab `Turniere` (`TournamentFrontendRenderer.php` & `Plugin.php`):**
   - Übersicht (`?route=tournaments`, `&view=all|new|old`, Pagination, Game-Icon-Chips, Fortschrittsbalken, Spieler-Pill & Statistik-Link), Turnier-Detailseite (`&id=X` mit Hero, Banner, Sieger-Banner, Fortschrittsbalken, 4 Stat-Kacheln, Eckdaten & 4 BBCode-Info-Karten).
   - Spielplan (`&view=plan&id=X`): Vorrunden-Tabellen A–H, Vorrunden-Spielpläne je Gruppe, horizontal wischbares K.o.-Bracket (Flaggen via `Services\Flags::svg()`, Gold-Finale & Bronze-Platz-3), K.o.-Spielplan mit Screenshot-Lightbox sowie optionale Selbsteintragung von Ergebnis & Screenshot.
   - Bewerber-Übersicht (`&view=applicants&id=X` in ACP-Statusfarben via `StatusColors::renderUsername()`), Bewerbungsformular (`&view=apply&id=X` inkl. Mindestalter, Custom-Profilfeldern, Mitspieler-Slots, Banner-Upload, Argon2id-Bewerber-Passwort, CMS-Captcha & Admin-E-Mail/PN-Benachrichtigung), Selbstbearbeitung (`&view=edit-applicant`) mit 3-Fehlversuche/24h-IP-Sperre, Bewerber-/Mitspieler-Detailansichten (`&view=applicant` / `&view=player`), Auslosung + Live-Countdown (`&view=draw`), dedizierte weiße Druckansicht (`&view=print`), Statistik-Dashboard + Gewinner-Tabelle (`&view=stats`) & Spamschutz-Mailformular (`&view=mail`).
   - 3 Seitenbox-Widgets (`Turnier neu`, `Turnier alt`, `Turniere`) mit Banner, Anmeldezeitraum (grün/rot), Teilnehmer-Pill & sanftem CSS-Auto-Scrolling sowie Profil-Tab **`Turniere`** (0 Core-Patches via `registerProfileTab` + `layout.after_footer`).
3. **8-Tab-Smaragd-ACP (`TournamentAdminRenderer.php`):**
   - **Tab 1 (`tournaments`):** Offene/aktive & erledigte Turniere (paginiert), `Neues Turnier erstellen` (Wizard), `Turnier bearbeiten` (alle 20+ Konfigurationsfelder, Auslosung ausführen/löschen, Vorrunden-Vorschau, Match-Screenshot-Upload), `Vorrunde bearbeiten` (Gruppen A–H, Punkte, Matches mit Wertungs-Checkbox `W`), `KO Runde bearbeiten` (AF/VF/HF/Platz 3/Finale mit Auto-Progression), `Einzelansicht` (inkl. `Wieder aktivieren`) & `Löschen` (inkl. Bewerber-Swap).
   - **Tab 2 (`teams`):** Alle Bewerber/Teams mit Turnier-Filter & ID-Suche, Bearbeiten (inkl. User-Zuordnung, allen Feldern, Mitspielern, Aktivieren/Sperren), Direkt-Mail & Löschen.
   - **Tabs 3–8:** `Spiele, Maps & Server` (paginierte Map-Karten, Games, Locations/Server), `Konfiguration` (alle 27 Original-Optionen), `Profilfelder` (Input/Textarea/Dropdown, Rollen, Verlinkung), `Fehlversuche` (IP-Sperren), `Statistik` (inkl. interner Aufrufzähler) & `Anleitung` (100 % Clean-Room).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/clan-tournaments/plugin.json` *(Version `2.0.0`)*
- `upload_files/plugins/clan-tournaments/TournamentService.php` *(neu)*
- `upload_files/plugins/clan-tournaments/TournamentFrontendRenderer.php` *(neu)*
- `upload_files/plugins/clan-tournaments/TournamentAdminRenderer.php` *(neu)*
- `upload_files/plugins/clan-tournaments/Plugin.php` *(Vollausbau Routing, 3 Widgets, Profil-Tab & 10-Tabellen-Lifecycle)*
- `tests/run_tests.php` *(erweitert auf 169 End-to-End-Tests inkl. Test #169 für `clan-tournaments` v2.0.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **238/238** PHP-Dateien in `upload_files/` fehlerfrei (`0` Fehler, lokal PHP 8.5.13 & live PHP 8.5.14) · **Testsuite:** **169/169 bestanden** (`0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 826,8 KB) · `MyNextCMS-1.0.0.zip` (331 Dateien, 2.617,3 KB) · Theme-ZIP (1.218,7 KB) · **19** Addon-ZIPs (`MyNextCMS-Addon-clan-tournaments-1.0.0.zip` 5 Dateien, 65,7 KB – 100 % Clean-Room) + 1 Varianten-ZIP neu gebaut.
- **Live-Deploy & Altdaten-Migration (`http://mynextcms.de/`):**
  - `clan-tournaments` v2.0.0 aktiviert; **101/101** Benutzer strikt per Benutzername/E-Mail gemappt; **16/16** Turniere (`1` offen, `15` abgeschlossen), **272/272** Bewerber/Teams, **1/1** Mitspieler-Bewerbung, **240/240** Auslosungen, **560/560** Matches, **4/4** Games, **66/66** Maps, **3/3** Locations, **1/1** Profilfeld (`Telefonnummer`), komplette Konfiguration & rechte Seitenbox **`Turnier neu`** aus `kqkzovjx_mng_src` migriert.
  - **737 historische Bilder des Nutzers** (`33` Banner, `4` Game-Icons, `66` Maps, `447` Match-Screenshots, `185` Team-/Spieler-Bilder, `2` Feld-Icons + Apache-2.4-`.htaccess`) live nach `/home/kqkzovjx/public_html/uploads/tournaments/` eingespielt (100 % außerhalb der Release-ZIPs); alle **16/16** Live-Endpunkte (inkl. Startseiten-Navbox `Turnier neu`, Vorrunde/K.o.-Spielplan, Statistik `272`/`447` & Profil-Tab `Turniere`) mit HTTP `200` & `0` PHP-Fehlern verifiziert.
- **1:1 Detailansicht- & Navbox-Feinschliff + vollständiger Medien-Abgleich (nach Nutzer-Screenshots `20-30-06` & `20-34-00`):**
  - `TournamentFrontendRenderer.php`: Detailansicht exakt auf 1:1-Layout angeglichen (zentrierter dunkelgrüner Hero mit eingebettetem Turnier-Banner & 3 Aktionsbuttons mit sauberen lokalen Inline-SVGs für `Bewerber`, weiß hervorgehobenen `Spielplan` & `Drucken`, separate Status-Karte `75%`, 4 Stat-Kacheln mit `3px`-grünem oberem Akzentbalken, rosa Anmeldeschluss-Box & hellgrüner Auslosungs-Box, `TURNIER-ECKDATEN` im 2×2-Raster, goldgelber `🏆 GEWINNE`-Kopf, zentrierter `zurück zum Turnier`-Button sowie vollständige Dark-Mode-Unterstützung via `html[data-mode="dark"]`).
  - Rechte Seitenbox **`Turnier neu`** (`renderWidget()`): auf Position `sorting = 7` direkt zwischen **Partner & Friends** und **Videos** platziert; Karte 1:1 mit Banner, Titel, rosa-roter `ANMELDUNG`-Box (hellgrün bei offener Anmeldung), `32 / 32`-Pill und mathematisch nahtlosem CSS-Endlos-Scroll auch bei nur 1 offenen Turnier (`200px` Viewport ohne Lücke).
  - **Medien-Vollabgleich auf `http://mynextcms.de/`:** 16 fehlende Turnier-Banner aus `turnier_intern/` nach `uploads/tournaments/banners/` hochgeladen und 32 `team_*`-Banner aus `banners/` nach `teams/` verschoben → **100 % Abdeckung (`750/750` DB-Referenzen, `0` fehlend: `16/16` Turnier-Banner, `4/4` Games, `66/66` Maps, `447/447` Match-Screenshots, `216/216` Team-Banner, `1/1` Feld-Icon)** live per HTTP 200 verifiziert.
  - **1:1 Spielplan-Vollbreite, Match-Datenkorrektur & Detail-Feinschliff (nach Nutzer-Screenshots `20-49-36`, `20-55-13`, `20-59-06` & `20-59-57`):**
    - **Altdaten-Korrektur (`mnc_plug_tournament_matches` & `entries`):** Exakte Zuordnung aller `464` realen Matches (`96` leere 16er-Dummy-Gruppenzeilen bereinigt) über `result_first_round` (`9`=Vorrunde mit exakter `group_num 1..8` aus `pk__turnier_group`, `8`=Achtelfinale `r16`, `4`=Viertelfinale `qf`, `2`=Halbfinale `sf`, `3`=Platz 3 `third`, `1`=Finale `final`); `TournamentService::computeGroupStandings()` berücksichtigt nun bei Punkt-/Differenz-Gleichstand auch den Weiterkommer-Status (`advanced`) & Gruppen-Slot (`GRUPPE A–H` inkl. `GRUPPE E: Team 8, Team 114, Team 23, Team 18` sowie alle 8 `ACHTELFINALE`-Partien 100 % zahlenidentisch).
    - **Frontend (`TournamentFrontendRenderer.php`):** `Mein Profil` aus Detail-Hero entfernt; bei beendeten Turnieren sitzt **`🏆 Gewinner: ...`** jetzt 1:1 als goldgelbe Pill zentriert **im** dunkelgrünen Hero direkt unter den 3 Aktionsbuttons (nach Screenshot `21-03-50`); `renderPlan()` öffnet immer in **voller Portalbreite ohne linke/rechte Navboxen** (`hnavHideLeft/Right = true` + 0-Core-Patch CSS), zentrierter hellgrüner Titelbalken, dunkelgrüne Abschnittsbalken, weiß gerahmte Punkte-Legende (`point_win/draw/loss`), 4-Spalten-Gruppenraster (`GRUPPE A–H`) mit grünem Oberstrich, `3px`-Links-Akzent, Quadrat-Rang- & Punkte-Pills (`P`), Gruppen- & K.o.-Spielpläne mit Grün/Rot-Siegerfärbung & Screenshot-Lightbox, 4-Spalten-K.o.-Turnierbaum mit Verbindungslinien, Mint-Score-Pills & goldgerahmtem `★ FINALE` + `PLATZ 3 UND 4` sowie 3 dunkelgrüne Fuß-Buttons.
    - **1:1 Auslosung (`&view=draw`, nach Nutzer-Screenshots `21-05-33` & `21-09-51`):** 192 Auslosungs-Zeilen in `mnc_plug_tournament_draws` sauber von Slot-Index `1..32` auf `group_num 1..8` (`slot_num 1..4`) korrigiert; `renderDraw()` auf den hellgrünen Titelbalken (`Auslosung vom Turnier ... am ...`), den zentrierten Intro-Text `Hier nun die Auslosung`, die 1-spaltige Gruppenliste (`Gruppe A–H` als hellgrüne Vollbreiten-Trennbalken, zentrierte Flagge + Teamlink je Zeile) & die Fußleiste (`Zurück zum Turnier` & `Zurück zur Homepage`) umgestellt.
    - **1:1 Bewerberübersicht (`&view=applicants`, nach Nutzer-Screenshots `21-08-15` & `21-17-34`):** Dunkelgrüner Kopfbalken mit Users-Icon (`Bewerberübersicht von ...`), grün gerahmte Karten-Tabelle (`ID` im Quadrat-Badge, `Name` inkl. Statusfarbe & `(3 / 31)`, `Beworben`, `Erreicht` zeigt bei laufenden Turnieren strikt `Keine Wertung` als Klartext und bei beendeten Turnieren die echte Endplatzierung `Sieger` / `Finale` / `3./4. Platz` / `Halbfinale` / `Viertelfinale` / `Achtelfinale` / `Vorrunde`, `Status` als grüne `aktiviert`-Pill), Hervorhebung eigener Bewerbungen sowie separate weiße Fuß-Karte darunter (`Turnieransicht` weiß · `Spielplan` grün · `Turnierübersicht` weiß).
    - **1:1 Druckansicht (`&view=print`) & Gruppen-Feinschliff (nach Nutzer-Screenshot `21-12-26`):** Druckansicht öffnet sofort automatisch den Browser-Druckdialog (`window.print()` nach `load`), umfasst das komplette Turnier (Banner, Eckdaten, Info/Regeln/Gewinne/Map, `Gruppe A–H`, vollständigen Gruppen-Spielplan, K.o.-Turnierbaum, K.o.-Spielplan mit Runden-Überschriften & Bewerberliste) und verhindert mit `overflow: visible !important` in `@media print` das Abschneiden von Druckseiten; Gruppen-Tabellen `Gruppe A–H` erhalten kräftigeres Grün (`#d4f2dc` / `#16a34a`) & Rot (`#f9d6d6` / `#dc2626`) sowie strikte Punkte-vor-Tie-Breaker-Sortierung (`GRUPPE A: 1. Team 11`, `GRUPPE D: 1. Team 31`, `GRUPPE H: 1. Team 5 / 2. Team 30`).
    - **1:1 ACP-Sidebar-Gruppe `Turniermanager` & Vollabgleich `Turnier bearbeiten` (`edit=29`, nach Nutzer-Screenshots `21-18-58`, `21-24-40`, `21-29-46` & `21-34-38` sowie 1:1-Vergleich gegen `acp_turnier_edit_29.html`):**
      - Generische Core-Plugin-API `PluginManager::registerAdminMenuGroup()` + `AdminApp::navigation()` ergänzt (100 % plugin-agnostisch); `clan-tournaments/Plugin.php` registriert nun eine eigene aufklappbare linke ACP-Gruppe **`Turniermanager`** mit allen 8 Unterpunkten (`Turniere verwalten`, `Teams & Spieler`, `Spiele, Maps & Server`, `Konfiguration`, `Profilfelder`, `Fehlversuche`, `Statistik`, `Anleitung`) ohne redundante obere Tab-Leiste.
      - `TournamentAdminRenderer.php`: `Turniere verwalten` (2 zentrierte dunkelgrüne Panels, Spalte `Ende`, 3D-Glanz-Icons, `Neues Turnier erstellen`-Fußzeile, `../uploads/tournaments/...`-Bildpfade); `Teams & Spieler` (dunkelgrüne Kopfzeile `Alle Teams/Player` mit beiden Filter-Dropdowns [Mitspieler-Turniere & Alle Turniere] + `Go`, 2-spaltige Suchzeile `ID vom Bewerber suchen` & `ID vom Teammitglied suchen`, dunkelgrüne Spalten-Kopfzeile, ACP-Statusfarben, `(eingetragen / Bewerbungen / max)`, grünes `Ja` / rotes `Nein`, 3 3D-Icons, Mitspieler-Ansicht & Löschen) inkl. **`Bewerber bearbeiten`** (`&tab=teams&edit_entry=X`) 1:1 nach Screenshot `22-22-20` (`eine Mail versenden`-Link, alle Sichtbarkeits-Checkboxen, Custom-Profilfelder, `Info:` mit nativem BBCode-&-Smilies-Editor via `data-mnc-bbcode="1"`, Gast-PW, Team-Grafik-Vorschau + `Grafik löschen` + Upload, alle `1. Spieler:`..`N. Spieler:`-Slots, Aktiv/Gesperrt & vollständige POST-Speicherung); `Turnier bearbeiten` (`&edit=X`) 1:1 gegen `acp_turnier_edit_29.html`: 4-Zeilen-Kopfkarte, **`Ansicht Vorrunde / Gruppenansicht`** (`GRUPPE A–H` immer sichtbar; `[+]` / `[−]` über `mncTaToggle()` klappt exakt 1:1 nur den Vorrunden-Spielplan `SPIELPLAN GRUPPE A–H` auf/zu, standardmäßig zugeklappt, inkl. Grün/Rot/Gelb-Färbung, Screenshot-Lightbox- & 1-Klick-Upload-Modal-Icons), **`Ansicht KO System`** (4-Spalten-K.o.-Turnierbaum immer sichtbar; `[+]` / `[−]` klappt exakt 1:1 nur den K.o.-Spielplan `ACHTELFINALE` bis `🏆 FINALE` auf/zu, standardmäßig zugeklappt) sowie Panel **`Konfiguration`** mit allen 24 Original-Feldern, Banner-Vorschau + `Grafik löschen?`, Inline-Auslosungsbuttons & Edit-Info-Zeile; **`Vorrunde bearbeiten`** (`&group_edit=X`) 1:1 nach Screenshot `21-43-52` & `acp_turnier_group_29.html` (`Punktevergabe`-3-Spalten-Kasten, 4-Spalten-Gruppenraster `Gruppe A–H` mit Gruppen- & Weiterkommen-Checkboxen + Live-Grün/Rot-Dropdowns inkl. Speicherung in `group_advancers_json`, getrennte hellgrüne Abschnitts-Balken `SPIELZEITEN GRUPPE A–H`, gruppenspezifische `A VS B`-Dropdowns, Grün/Rot/Gelb-Färbung auf Teams & Ergebnis-Boxen, `W`-Checkbox, `Location`/`Map/Arena`, Auto-Match-Anlage für neue Gruppen, Edit-Info & `speichern`/`zurück zum Turnier`); **`KO Runde bearbeiten`** (`&ko_edit=X`) 1:1 nach Screenshot `21-53-56` & `acp_turnier_ko_29.html` (4-Checkbox-Toolbar inkl. `Spiel um Platz 3`, interaktiver 4-Spalten-K.o.-Turnierbaum mit Verbindungslinien, Dropdowns in der 1. K.o.-Runde, Readonly-Karten in VF/HF, goldgerahmtem `★ FINALE` & bronzegerahmtem `PLATZ 3 UND 4`, getrennte Spielplan-Tabellen `SPIELPLAN ACHTELFINALE` bis `🏆 SPIELPLAN FINALE` mit Live-Team-Synchronisation & Live-Ergebnis-Färbung, Edit-Info & `KO Runde speichern`/`zurück zum Turnier`); **`Einzelansicht`** abgeschlossener Turniere (`&view_id=X`) 1:1 nach Screenshot `22-19-10` & `acp_turnier_alone_28.html` (Kopfkarte inkl. Team-Bewerbungen & Spielerzähler, 4-Spalten-`GRUPPE A–H` inkl. rosa `deaktiviert`-Karten für inaktive Gruppen + kompletter Vorrunden-Spielplan mit Screenshot-Lightbox, offener K.o.-Turnierbaum + kompletter K.o.-Spielplan, Read-only `Konfiguration` inkl. 2×2-Meta-Box, Banner, BBCode-Texten & `Turnier wieder zum editieren aktivieren`/`zurück`); **`Spiele, Maps & Server`** (`&tab=dropdowns`) 1:1 nach Screenshot `22-00-09` & `acp_turnier_dropdown.html` (5 Maps pro Seite als Vollbreiten-Blöcke `1. Map's oder Arenas <name>` mit 160×80-Vorschau links + 7-Zeilen-Tabelle `Sortierung/Name/Beschreibung/Standard/Aktiv/Pfad/Option` rechts, Pager `Seiten (14)` + `Neue Map anlegen`, Vollbreiten-Panels `Games` & `Location` mit `Vorrang`/`Aktiv`/3D-Icons sowie eigene Erstellen-/Bearbeiten-Unterformulare für Map/Game/Location); **`Konfiguration`** (`&tab=config`) 1:1 nach Screenshot `22-04-31` & `acp_turnier_config.html` (50/50-Formular mit zentrierten dunkelgrünen Abschnitts-Balken, kompakten Eingabefeldern, beiden Verzeichnispfaden inkl. Live-Rechte- & MB-Größenanzeige, `Gewählte Benutzer:` + `Deine-ID` + `Benutzer suchen`-Picker, Live-Captcha-Status, Edit-Info & `Speichern`/`Zurücksetzen`); **`Profilfelder`** (`&tab=fields`) 1:1 nach `acp_turnier_field.html` (7-Spalten-Übersicht `Sort/Bild/Name/Pflicht/Info/Aktiv/Option` mit 16×16-Feld-Icon & 3D-Icons + `Neues Profilfeld erstellen`-Link sowie vollem Erstellen-/Bearbeiten-Unterformular inkl. Icon-Upload, `Grafik löschen?`, `hide_value`, `Verlinkung`, `BBCode`, `Nur Zahlen`, Rollen & Aktiv-Schalter); **`Statistik`** (`&tab=stats`) 1:1 nach `acp_turnier_statistik.html` (6-Spalten-Smaragd-Tabelle mit allen 5 Abschnitten `Infos zu den Turnieren`, `Infos von den Bewerbern`, `Zusatzinfo`, `Interne Infos`, 35 Kennzahlen & verlinkter Tabelle `Die letzten Gewinner`); **bebilderte `Anleitung`** (`&tab=manual`) 1:1-Struktur mit Inhaltsverzeichnis, `↑`/`↓`-Sprungmarken, 7 bebilderten Kapiteln im 2-Spalten-Layout, 100 % Clean-Room Vektor-UI-Grafiken inkl. nummerierter roter Callout-Pins & Klick-Zoom-Lightbox; Frontend **`Bewerber bearbeiten`** (`&view=edit-applicant&tid=X` in `TournamentFrontendRenderer.php`) 1:1 nach Screenshot `21-56-55` (hellgrüner Kopf `Bewerber bearbeiten`, alle 16 Original-Profil- & Sichtbarkeitsfelder inkl. Custom-Feldern, voller MyNextCMS-BBCode-&-Smilies-Editor via `data-mnc-bbcode="1"`, Gast-PW, Team-Grafik-Vorschau + `Grafik löschen` + Upload, alle `1. Spieler:`..`N. Spieler:`-Slots, Status `aktiviert`, `bearbeiten`/`abbruch`-Buttons & vollständige POST-Speicherung); live deployed, **169/169** Tests (`0` Warnungen), Release-ZIPs aktualisiert (`MyNextCMS-1.0.0-Core.zip` 827,0 KB, `MyNextCMS-1.0.0.zip` 2.653,5 KB, `MyNextCMS-Addon-clan-tournaments-1.0.0.zip` 101,7 KB).


---

## Schritt 285 – 2026-12-28

### Ziel
Vereinheitlichung der linken ACP-Navigation auf **1:1 klappbare AddOn-Hauptgruppen** unterhalb von `AddOns` (analog zu `mynextgaming.de`, auf ausdrücklichen Nutzer-Wunsch inkl. Screenshots `22-36-14` & `22-37-34`) über die generische, 0-Core-Patch-fähige Plugin-API `PluginManager::registerAdminMenuGroup()` – inkl. automatischem Ausblenden bei Deaktivierung eines AddOns in `AddOn Übersicht` sowie exakter Aktiv-Markierung in `app/Admin/views/layout.php`.

### Architektur- & Umsetzungsentscheidungen
1. **13 eigenständige, klappbare AddOn-Menügruppen unterhalb von `AddOns` (exakt 1:1 Reihenfolge & Unterpunkte):**
   - `Video-Mediathek` (`video-library`, Sort `10`): `Videos verwalten`, `Einsendungen`, `Defekte Videos`, `Kategorien`, `Playlisten`, `Kommentare`, `Core Verwaltung`, `Konfiguration`, `Anleitung & Hilfe`.
   - `Bildergalerie` (`gallery`, Sort `20`): `Aktive Bilder`, `Inaktive / Wartend`, `FTP-Import`, `Kategorien`, `Kategoriesymbole`, `Kommentare`, `E-Cards`, `Einstellungen`.
   - `Laberecke / Shoutbox` (`shoutbox`, Sort `30`): `Beiträge verwalten`, `Smilies`, `Einstellungen`.
   - `Memberliste` (`clan-squads`, Sort `40`): `Squads verwalten`, `Spiele (Games)`, `Clanmember`, `Dienstgrade`, `Squad-Rundmail`, `Konfiguration`.
   - `Spendenbarometer` (`donation-bar`, Sort `45`): `Spenden & Zielbetrag`.
   - `Warplaner` (`clan-wars-treasury`, Sort `50`, 1:1 nach Screenshot `22-36-14`): `Clanwars & Anfragen`, `Bewerbungen (Join-Us)`, `Clankasse`, `Spiele, Squads & Server`, `Maps verwalten`, `Join-Us Felder`, `Eigene Felder`, `Rundmail`, `Konfiguration`.
   - `Turniermanager` (`clan-tournaments`, Sort `60`): 8 Unterpunkte direkt unterhalb von `Warplaner`.
   - `Gameserver (GSV)` (`gameserver-control`, Sort `70`): `Server Übersicht`, `Neuen Server anlegen`, `Konfiguration`, `Hilfe`, `CoD Server-Control`.
   - `TeamSpeak 3` (`ts3-discord-viewer`, Sort `80`): `Server verwalten`, `Neuen Server anlegen`, `TS3 Webinterface`, `Konfiguration`.
   - `Usermap 2.0` (`usermap-osm`, Sort `90`): `Konfiguration`, `Städte`, `Länder-Zuordnung`, `PLZ & Koordinaten`.
   - `User Award` (`user-awards`, Sort `100`): `Alle Awards`, `Award erstellen`, `User zuweisen`, `Konfiguration`.
   - `LinkUs` (`link-us`, Sort `110`): `Banner verwalten`, `Neuen Banner anlegen` (`&tab=new`-Alias ergänzt).
   - `Eventkalender` (`calendar`, Sort `120`): `Termine verwalten`, `Freischaltung`, `Konfiguration`.
   - `Crawler` (`site-ticker` / SiteCrawler, Sort `130`, direkt unterhalb von `Eventkalender` wie auf Screenshot `22-37-34`): `Site Crawler (Portal)`, `Navbox 1`, `Navbox 2`, `Navbox 3` (inkl. `&tab=slot1..3`-Unterstützung abwärtskompatibel zu `&slot=0..3`).
   - Kleine 1-Seiten-Helfer-AddOns (`top-login-bar`, `teaser-slider`, `forum-thanks`, `legacy-importer`) verbleiben sauber unter `AddOns` (bzw. `dropdown-menu` unter `Navigation`).
2. **Verbesserte generische Aktiv-Markierung (`app/Admin/views/layout.php`):**
   - Erkennt neben exakten Route+Tab-Treffern (`&tab=...`) auch Standard-Tab-URLs (`&tab=wars`, `&tab=tournaments`, `&tab=pics` etc.) über `$exactInGroup` und hebt dann sauber den Basis-Menüpunkt der jeweiligen Gruppe hervor.

### Geänderte Dateien (15 Dateien)
- `upload_files/app/Admin/views/layout.php`
- `upload_files/plugins/video-library/Plugin.php`
- `upload_files/plugins/gallery/Plugin.php`
- `upload_files/plugins/shoutbox/Plugin.php`
- `upload_files/plugins/clan-squads/Plugin.php`
- `upload_files/plugins/donation-bar/Plugin.php`
- `upload_files/plugins/clan-wars-treasury/Plugin.php`
- `upload_files/plugins/clan-tournaments/Plugin.php`
- `upload_files/plugins/gameserver-control/Plugin.php`
- `upload_files/plugins/ts3-discord-viewer/Plugin.php`
- `upload_files/plugins/usermap-osm/Plugin.php`
- `upload_files/plugins/user-awards/Plugin.php`
- `upload_files/plugins/link-us/Plugin.php`
- `upload_files/plugins/calendar/Plugin.php`
- `upload_files/plugins/site-ticker/Plugin.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** 14/14 geänderte PHP-Dateien lokal (PHP 8.5.13) & live (PHP 8.5.14) fehlerfrei (`0` Fehler).
- **Testsuite:** **169/169 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 827,1 KB), `MyNextCMS-1.0.0.zip` (331 Dateien, 2.654,7 KB) sowie alle 19 Addon-ZIPs + 1 Varianten-ZIP neu gebaut.
- **Live-Deploy:** Alle 14 Dateien per `scp` nach `/home/kqkzovjx/public_html/` auf `http://mynextcms.de/` eingespielt & live verifiziert.


---

## Schritt 286 – 2026-12-28

### Ziel
Vollständige, 100 % Clean-Room & 0-Core-Patch-fähige Integration der **Video-Mediathek BB-Codes** in den BBCode-Editor (Frontend & ACP) sowie in den zentralen BBCode-Parser (nach Nutzer-Screenshot `22-44-55` – eigene Medien-Button-Leiste für alle aktiven Video-Mediathek-Cores).

### Architektur- & Umsetzungsentscheidungen
1. **Generische Core-Erweiterungs-APIs (0 Plugin-Wissen im Core):**
   - `PluginManager::registerEditorButtons(callable $provider, int $priority)` & `resolveEditorButtons(App $app)` + `App::editorButtonsJson()`.
   - `App::__construct()` setzt `Bbcode::clearCustomTags()` und feuert nach `bootPlugins()` den generischen Event-Hook `app.booted`.
   - `Bbcode::registerTag(string $tag, callable $renderer)` + `Bbcode::clearCustomTags()` + `Bbcode::isYoutubeTwoClick()` inkl. Platzhalter-Schutz vor `nl2br()`/Smilies & automatischem Stripping in `Bbcode::toPlainText()`.
   - Alle 3 Layouts (`app/Admin/views/layout.php`, `themes/default/views/layout.php`, `themes/mynextgaming/views/layout.php`) geben `window.MNC_EDITOR_BUTTONS` direkt neben `window.MNC_SMILIES` aus.
   - `assets/js/editor.js` & `assets/css/base.css`: Rendert bei aktiven Plugin-Buttons eine eigene 3. Medien-Toolbar-Zeile (`.mnc-ed-row-media` mit 28×28-3D-Glanz-Buttons), vermeidet doppelte YouTube-Buttons, unterstützt Auswahl-Wrapping + Prompt-Dialog sowie Vorschau-Badges.
2. **Video-Mediathek BBCode-Integration (`plugins/video-library/VideoService.php` & `Plugin.php`):**
   - Dynamisch für **alle aktiven Cores** aus `mnc_plug_video_cores` (inkl. eigener vom Admin angelegter Cores): `Youtube`, `Vimeo`, `Dailymotion`, `Twitch`, `StreamMP4`, `StreamWebM`, `StreamMP3`, `StreamM4A`, `PLFile` + Kurz-Tags `[video]` & `[mvs]`.
   - 9 handgefertigte, 100 % Clean-Room Inline-SVG-Toolbar-Icons (0 Fremdgrafiken, 0 CDNs).
   - XSS- & Path-Traversal-sicheres Rendering als HTML5-`<video>` (inkl. Poster & Mediathek-Link), HTML5-`<audio>`, DSGVO-Embeds (`youtube-nocookie.com` inkl. 2-Klick-Option, Vimeo, Dailymotion, Twitch) & interaktive Playlist-Karte (`[PLFile]`) in der konfigurierten `bbcode_width`.
   - Bei Deaktivierung/Deinstallation von `video-library` verschwinden Toolbar-Leiste & Tags automatisch komplett aus Core.
   - `FaqHelpRenderer::renderVideos()` um alle Mediathek-BB-Codes ergänzt.

### Geänderte Dateien (12 Dateien)
- `upload_files/app/Core/PluginManager.php`
- `upload_files/app/Core/App.php`
- `upload_files/app/Services/Bbcode.php`
- `upload_files/app/Services/FaqHelpRenderer.php`
- `upload_files/app/Admin/views/layout.php`
- `upload_files/themes/default/views/layout.php`
- `upload_files/themes/mynextgaming/views/layout.php`
- `upload_files/assets/js/editor.js`
- `upload_files/assets/css/base.css`
- `upload_files/plugins/video-library/Plugin.php`
- `upload_files/plugins/video-library/VideoService.php`
- `tests/run_tests.php` *(neuer End-to-End-Test #170 für generische Editor-Buttons, alle 9 Mediathek-BB-Codes & XSS-/Traversal-Guard)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** 10/10 lokal (PHP 8.5.13) & 9/9 live (PHP 8.5.14) fehlerfrei.
- **Testsuite:** **170/170 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete & Live-Deploy:** Alle 11 Webroot-Dateien per `scp` nach `/home/kqkzovjx/public_html/` auf `http://mynextcms.de/` eingespielt, live verifiziert (`HTTP 200`, `MNC_EDITOR_BUTTONS` & `mnc-ed-row-media` aktiv), Release-ZIPs neu gebaut (`MyNextCMS-1.0.0-Core.zip` 828,8 KB, `MyNextCMS-1.0.0.zip` 2.661,4 KB, `MyNextCMS-Addon-video-library-1.0.0.zip` 77,3 KB) & **vom Nutzer im Live-Browser abgenommen (`ja passen`)**.
- **Gespeicherter Meilenstein (28.12.2026):** Grundpaket 100 % + Paket A (5/5) + Paket B (6/6) + Paket C (5/6 inkl. `#16 clan-tournaments`, 14 klappbare ACP-AddOn-Gruppen & Video-Mediathek-BB-Codes) live abgenommen; nächster Einstiegspunkt: **Paket C (6/6) – AddOn #17 `donation-bar` (Spenden & Clankasse)**.


---

## Schritt 287 – 2026-12-29

### Ziel
Vollständiger 1:1 Clean-Room-Ausbau von **AddOn #17 `donation-bar` v2.0.0 („Spenden & Clankasse“)** als Abschluss von **Paket C (6/6)** gegen `mynextgaming.de` & `kqkzovjx_mng_src` (0 Core-Patches, PHP 8.5, 100 % Prepared Statements, volle Rückwärtskompatibilität zu v1.0 & nahtlose gemeinsame Clankasse-Nutzung mit `clan-wars-treasury`).

### Architektur- & Umsetzungsentscheidungen
1. **Modulare 4-Dateien-Architektur (`upload_files/plugins/donation-bar/`):**
   - `DonationService.php`: Zentrale Schema-Verwaltung (`mnc_plug_donations` inkl. `user_id`-Upgrade, neue Tabelle `mnc_plug_donation_costs` für monatliche Fixkosten sowie schema-kompatible gemeinsame Nutzung von `mnc_plug_treasury`), JSON-Konfiguration `plug_donation_config` (mit automatischem Sync der v1.0-Schlüssel `plug_donation_title`/`goal_cents`/`url`), sicherer PayPal-URL-Konverter (`buildPayPalUrl()` für Hosted-Button-ID, `paypal.me`, E-Mail & HTTPS-URL inkl. XSS-Blockade), Rollen-/Gruppen-Rechteprüfung (`hasMinRole()`, `canManageFrontend()`), 0-N+1-Statistikberechnung (`computeOverview()` inkl. Monatsdeckung, Fixkosten-Ziel oder Kampagnen-Fallback, Differenz Überschuss/Fehlbetrag, Gesamt, Jahres-/Monatsverlauf & Clankasse-Saldo) sowie Hell-/Dunkelmodus-adaptives Smaragd-CSS.
   - `DonationFrontendRenderer.php`: 1:1 Smaragd-Hero (`CLAN · UNTERSTÜTZUNG & FINANZEN`, Deckungs-Pill `100 % gedeckt`, Pill-Tabs `Spendenliste | Clankasse | Kassen-Bilanz | ACP-Verwaltung`), 4 KPI-Kacheln (`Diesen Monat`, `Fixkosten`, `Überschuss`/`Fehlbetrag`, `Gesamt`), optionaler BBCode-Infotext, 2-Spalten-Top-Bereich (`Spendenbarometer – <Monat> <Jahr>` inkl. PayPal-Button + DSGVO-geschützte `Bankverbindung (Überweisung)` nur für angemeldete Benutzer), klappbare Admin-/Gruppen-Schnellerfassung (`+ Neue Spende direkt erfassen`) & Inline-Löschung, Tabelle `Monatliche Fixkosten` inkl. Gesamtsumme, `Spendenübersicht` mit Jahres-Pills (`Alle`, `2026`, …), Mindeststatus-Rechteprüfung, Sortierung nach Datum/Betrag (`▲`/`▼`), ACP-Statusfarben & Profil-Links, strikter Anonymisierung, Seitensumme & klassischer Pagination, klappbarer `Jahres- & Monatsverlauf`, Zahlungsbox-Renderer (`renderPaymentBoxHtml()`), Standalone-Clankasse-Ansicht (falls `clan-wars-treasury` nicht aktiv ist) sowie Smaragd-Seitenbox-Widget `donation_bar_box`.
   - `DonationAdminRenderer.php`: Einheitlicher Smaragd-ACP-Kopf (`Monat: X / Y | Kassen-Saldo: Z | Spendenliste · Clankasse`) und alle **4 1:1-Tabs** (`1. Spendenliste`, `2. Fixkosten`, `3. Clankasse` direkt auf `mnc_plug_treasury`, `4. Einstellungen` für PayPal, Sichtbarkeit, Benutzergruppe, Infotext, Bankverbindung & Clankasse) inkl. 100 % Abwärtskompatibilität zu den v1.0-Aktionen `save_goal`/`add`/`delete`.
   - `Plugin.php`: Eigene klappbare ACP-Sidebar-Gruppe **`Spenden & Clankasse`** (`Sort 45`, direkt zwischen `Memberliste` und `Warplaner`) mit allen 4 Unterpunkten, `GET`/`POST`-Route `donations`, `app.booted`-Fallback für `treasury`, Sitemap-Integration (`sitemap.community_links`), `layout.after_footer`-Zahlungsbox-Hook unter der Clankasse sowie sicheres `uninstall()` (schont `mnc_plug_treasury`, solange `clan-wars-treasury` installiert ist).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/donation-bar/plugin.json` *(Version `2.0.0`, Name `Spenden & Clankasse`)*
- `upload_files/plugins/donation-bar/DonationService.php` *(neu)*
- `upload_files/plugins/donation-bar/DonationFrontendRenderer.php` *(neu)*
- `upload_files/plugins/donation-bar/DonationAdminRenderer.php` *(neu)*
- `upload_files/plugins/donation-bar/Plugin.php` *(Vollausbau v2.0.0)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 171 für AddOn #17 `donation-bar` v2.0.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **241/241** PHP-Dateien in `upload_files/` lokal (PHP 8.5.13) & alle 4 Plugin-Dateien live (PHP 8.5.14) fehlerfrei (`0` Fehler).
- **Testsuite:** **171/171 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations (inkl. Abwärtskompatibilitätstest #50 & neuem Volltest #171).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 828,8 KB – 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (334 Dateien, 2.683,2 KB) · `MyNextCMS-Addon-donation-bar-1.0.0.zip` (5 Dateien, 26,0 KB) + alle weiteren 18 Addon-ZIPs, Theme-ZIP & Varianten-ZIP neu gebaut.
- **Live-Deploy & Altdaten-Migration (`http://mynextcms.de/`):**
  - Alle 5 Plugin-Dateien nach `/home/kqkzovjx/public_html/plugins/donation-bar/` eingespielt, `donation-bar` v2.0.0 aktiviert und Daten exakt 1:1 aus `kqkzovjx_mng_src` (`pk__spend`, `pk__spend_out`, `pk__config`) migriert: **2/2** Fixkosten (`TS3-Server` 6,00 € + `Webspace Homepage` 16,00 € = **22,00 €**), **74/74** Spenden (**74/74** Benutzer sauber gemappt, Gesamt **776,08 €**, aktueller Monat **22,00 €** = **100 % gedeckt**, 6 Jahre `2009–2026`), alle **15** Original-Einstellungen (`THR6MXBKUJEUA`, Bankverbindung, Rechte) sowie Live-Anbindung an die bestehenden **81** Clankasse-Buchungen (**Saldo 9,55 €**).
  - Live-HTTP-Verifikation: `/donations`, `/index.php?route=donations`, `/index.php?route=donations&year=2012`, `/sitemap` & `/` liefern **HTTP 200**, `0` PHP-Fehler, `100 % gedeckt`, `776,08 €`, PayPal-Link aktiv & Gast-Datenschutz (0 Bankdaten-Leak, Spenderliste geschützt) verifiziert.
- **1:1 Optik-Feinschliff nach Nutzer-Screenshot `08-05-34 Spendenliste.png` (`DonationService.php`, `DonationFrontendRenderer.php`):**
  - Eigenständige abgerundete Karten statt äußerer Box; Hero mit allen 5 Pills rechts (`100 % gedeckt`, `Spendenliste`, `Clankasse`, `Kassen-Bilanz`, grüner `ACP-Verwaltung`-Pill); 4. KPI-Kachel (`Gesamt`) in Gold/Amber (`#d97706`/`#b45309`); kombiniertes Spendenbarometer-Panel mit hellgrünem Kopf, 10px-Fortschrittsbalken, goldgelbem PayPal-Button links & hellgrauer Bankverbindung-Box rechts; Jahres-Pills direkt rechts im hellgrünen Kopf der `Spendenübersicht`; Betrags-Farbstufung (`>= 20 €` grün, `>= 10 €` gold/amber, `< 10 €` dunkel); kompakte 15×15-Stift-/Lösch-Icons in der `Aktion`-Spalte; `Seitensumme` im Tabellen-Footer & zentrierte Pagination; live deployed, **171/171** Tests (`0` Warnungen), Release-ZIPs aktualisiert (`MyNextCMS-1.0.0.zip` 2.684,1 KB, `MyNextCMS-Addon-donation-bar-1.0.0.zip` 26,9 KB).
- **1:1 ACP-Feinschliff nach Nutzer-Screenshot `08-06-37 my.Next Gaming Administration.png` (`DonationService.php`, `DonationAdminRenderer.php`):**
  - Kombiniertes ACP-Kopfpanel (dunkelgrüner Titelbalken + direkte Text-Tab-Zeile `1. Spendenliste | 2. Fixkosten | 3. Clankasse | 4. Einstellungen` mit fett unterstrichenem aktivem Tab), kompakte 4-Zeilen-Formular-Maske mit dunkelgrüner Submit-Fußzeile (`.mnc-da-bar` + grüner `.mnc-da-submit`-Button), hellgrüne Tabellen-Spaltenköpfe (`#eaf5ee`) sowie kompakte 15×15-Aktions-Icons (Stift, Status-Häkchen, roter Kreis-×) in allen 3 ACP-Tabellen; live deployed, **171/171** Tests (`0` Warnungen), Release-ZIPs aktualisiert (`MyNextCMS-1.0.0.zip` 2.684,4 KB, `MyNextCMS-Addon-donation-bar-1.0.0.zip` 27,2 KB).
- **1:1 ACP Tab `2. Fixkosten` Feinschliff nach Nutzer-Screenshot `08-13-57 my.Next Gaming Administration.png` (`DonationAdminRenderer.php`):**
  - Kompakte 2-Zeilen-Maske (`Bezeichnung` + `Monatlicher Betrag (€)`) mit Button `Fixkosten hinzufügen` sowie schlanke 4-Spalten-Tabelle (`ID | Position | Betrag / Monat | Aktion` mit Stift- & Lösch-Icon); live deployed, **171/171** Tests (`0` Warnungen), Release-ZIPs aktualisiert (`MyNextCMS-1.0.0.zip` 2.684,3 KB, `MyNextCMS-Addon-donation-bar-1.0.0.zip` 27,1 KB).
- **1:1 ACP Tab `4. Einstellungen` Feinschliff nach Nutzer-Screenshot `08-21-21 my.Next Gaming Administration.png` (`DonationService.php`, `DonationAdminRenderer.php`):**
  - Alle 3 Abschnitts-Balken (`Spendenliste & PayPal-Einstellungen`, `Bankverbindung (wird aus Datenschutzgründen nur angemeldeten Benutzern gezeigt)`, `Clankasse-Einstellungen (?route=treasury)`) im einheitlichen dunkelgrünen Smaragd-Balkenstil, Hilfetext unter dem PayPal-Feld, Vollbreiten-BBCode-Textarea, exakte Feldbreiten & neue IBAN live nachgezogen; **171/171** Tests (`0` Warnungen), Release-ZIPs aktualisiert (`MyNextCMS-1.0.0.zip` 2.684,2 KB, `MyNextCMS-Addon-donation-bar-1.0.0.zip` 27,0 KB).


---

## Schritt 288 – 2026-12-29

### Ziel
Neuentwicklung des eigenständigen 1-Klick-Clean-Room-AddOns **#20 `popup-generator` v2.0.0 („Popup Generator 2.0“)** auf Nutzerwunsch – mit PN-Popup & HTML5-Audio-Player (12 Sound-Vorlagen + `Ring.mp3` inkl. #12 *„Achtung! SMS von der Ostfront“*, Lautstärke, Startposition, Endlosschleife, Mute-Toggle & Auto-Stop), Neue-Forenbeiträge-Popup (mit Board-Leseschutz), Gäste-Registrierungs-Popup, **sanftem langsamem Ausblenden (Fade-Out) beim Bestätigen**, Smartphone-Toast (`<= 900px`) & eigenem ACP inkl. Audio-Test, Sound-Upload & Live-Vorschau (0 Core-Patches).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/popup-generator/plugin.json` *(neu, Version `2.0.0`)*
- `upload_files/plugins/popup-generator/PopupService.php` *(neu – Config, Audio-Pfad-/Upload-Validator, Apache-2.4-`.htaccess`, 12 Sound-Vorlagen, PN-/Foren-/Gast-Logik mit Board-Leseschutz, Clean-Room Inline-SVGs, HTML5-`<audio>`-Player, langsames `fade_ms` Ausblenden + `sessionStorage`-Bestätigung & Smartphone-Toast)*
- `upload_files/plugins/popup-generator/PopupAdminRenderer.php` *(neu – 1:1 Smaragd-ACP mit allen Einstellungen, Vorlagen-Dropdown, Live-HTML5-Audio-Test, MP3/OGG/WAV/M4A-Upload & Live-Vorschau für PN/Forum/Gast)*
- `upload_files/plugins/popup-generator/Plugin.php` *(neu – eigene klappbare ACP-Gruppe `Popup Generator` & `layout.after_footer`-Injektion, 0 Core-Patches)*
- `tests/build_release.php` *(`uploads/popup/` explizit aus `Core.zip` ausgeschlossen)*
- `tests/run_tests.php` *(Plugin-Zähler auf 20 aktualisiert + neuer End-to-End-Test Nr. 172 für `popup-generator` v2.0.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **244/244** PHP-Dateien lokal (PHP 8.5.13) & alle 3 neuen Plugin-Dateien live (PHP 8.5.14) fehlerfrei (`0` Fehler).
- **Testsuite:** **172/172 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 828,8 KB – 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (338 Dateien, 2.700,1 KB) · **20** Addon-ZIPs inkl. `MyNextCMS-Addon-popup-generator-1.0.0.zip` (4 Dateien, 15,7 KB) + 1 Varianten-ZIP.
- **Live-Deploy (`http://mynextcms.de/`):** `popup-generator` v2.0.0 aktiviert, alle 13 Nutzer-Audio-Dateien (`Ring.mp3` + `1.mp3..12.mp3` inkl. #12 *„Achtung! SMS von der Ostfront“*) live nach `/home/kqkzovjx/public_html/uploads/popup/` übertragen (strikt außerhalb der Release-ZIPs), Original-Einstellungen aus `kqkzovjx_mng_src` übernommen (`popup_width=180`, `popup_vpos=90`, `popup_hpos=0`, `popup_fade_ms=750`, `Ring.mp3`) und live per HTTP verifiziert (`HOME_POP=True`, `FADE=True`, `REG_HIDDEN=True`, `MP3_12=200`).


---

## Schritt 289 – 2026-12-29

### Ziel
Behebung des gemeldeten Problems beim Bearbeiten von News/Inhalten im ACP: volle Unterstützung von `[IMGLIGHT]` / `[IMGLIGHT=full]thumb` / `[imgl]` / `[imgr]` / `[lightbox]` & `[img]` in der Editor-Live-Vorschau (`editor.js`) und im Parser (`Bbcode.php`), eigener **`Vorschau`**-Button mit Live-Vorschau-Karte in `content/edit.php` sowie automatische Anzeige im Text referenzierter `uploads/media/content_teaser/`-Bilder in **„Alle Bilder im Überblick“**.

### Geänderte Dateien (5 Dateien)
- `upload_files/app/Services/Bbcode.php` *(ergänzt `[imgl]`, `[imgr]` & Zwei-Argument-`[IMGLIGHT=full]thumb[/IMGLIGHT]` neben `[IMGLIGHT]url[/IMGLIGHT]`)*
- `upload_files/assets/js/editor.js` *(`resolvePreviewUrl()` mit `SITE_ROOT`-Pfadauflösung & XSS-Guard, vollständiges Rendering von `[IMGLIGHT]`, `[lightbox=...]`, `[img]`, `[imgl]`, `[imgr]`, `[font=...]` & `[url]` in `quickPreviewHtml()` + Export `window.MNC_BBCODE_PREVIEW`)*
- `upload_files/app/Admin/ContentAdminController.php` *(erkennt beim Bearbeiten vorhandene `uploads/...`-Bilder aus `[img]`/`[IMGLIGHT]`/`[lightbox]`/`[imgl]`/`[imgr]` im `body` und zeigt sie direkt mit Thumbnail in „Alle Bilder im Überblick“ an)*
- `upload_files/app/Admin/views/content/edit.php` *(neuer `Vorschau`-Button in der Fußleiste + vollständige Live-Vorschau-Karte `#mncContentPreviewBox` mit Titel, Aufmacher-Grafik, BBCode & Quelle sowie Thumbnail-Support für erkannte Content-Teaser-Bilder)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 173 für `[IMGLIGHT]`/`[imgl]`/`[imgr]`, XSS-Schutz, ACP-Live-Vorschau & `editor.js`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** alle 3 geänderten PHP-Dateien lokal (PHP 8.5.13) & live (PHP 8.5.14) fehlerfrei (`0` Fehler).
- **Testsuite:** **173/173 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete & Live-Deploy:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 830,7 KB) · `MyNextCMS-1.0.0.zip` (338 Dateien, 2.702,0 KB); alle 4 Dateien live nach `/home/kqkzovjx/public_html/` eingespielt & verifiziert (`NEWS448_IMG=True`, `NEWS448_NO_RAW=True`, `ED_JS_PREVIEW=True`).
- **1:1 Popup-Design-Feinschliff nach Nutzer-Screenshot `08-51-24` (`PopupService.php`):**
  - Verankerung am zentrierten Portal-Container (`.mnc-mng-shell` / `.mnc-portal`, `position: absolute; left: 0px; top: 90px;`, sodass das Popup exakt linksbündig im Header-Banner direkt über der `Laberecke` sitzt!), hell-mintgrüner Kopf mit dunkelgrüner Schrift & rotem rundem 3D-`×`-Schließen-Icon (mit langsamem `750ms` Fade-Out beim Bestätigen), zentrierter Text + dunkelgrüner fetter Link `Zur Registrierung` + darunter großes 38×38-Stift-/Brief-/Forum-Vektor-Icon; live deployed, **173/173** Tests (`0` Warnungen), `MyNextCMS-Addon-popup-generator-1.0.0.zip` (16,1 KB).


---

## Schritt 290 – 2026-12-29

### Ziel
Erweiterung der BBCode-Live-Vorschau und Lightbox im ACP & Frontend nach Nutzer-Screenshot `08-55-52 Inhalt bearbeiten – ACP – MyNextCMS.png`:
1. **Echte abspielbare Video- & Audio-Player in der Live-Vorschau (`editor.js`)** statt roher `[YOUTUBE] ID`-Platzhalter-Badges.
2. **`[IMGLIGHT]`-, `[lightbox]`-, `[img]`-, `[imgl]`-, `[imgr]`- & `[imgc]`-Bilder in der Live-Vorschau öffnen direkt in der Lightbox** (`data-mnc-lightbox="1"`, kein neuer Browser-Tab).
3. **Unübersehbare, zuverlässige Schließen-Funktion für geöffnete Bilder in ACP & Frontend (`acp.js`, `app.js`, `base.css`):** festes `× Schließen` oben rechts, roter runder `×`-Button direkt an der oberen rechten Bildecke, Fußleiste mit Bildname & `× Bild schließen`, Klick auf den dunklen Hintergrund sowie `ESC`-Taste.
4. **Saubere Vorschau-Steuerung in `content/edit.php`:** defektes/nicht vorhandenes `Aufmacher`-Bild wird per `onerror` ausgeblendet, intakte Aufmacher öffnen per Klick in der Lightbox und beim Schließen der Vorschau wird `#mncPrevBody` geleert, damit laufende Videos sofort stoppen.

### Architektur- & Umsetzungsentscheidungen
- **Platzhalter-geschütztes Preview-Parsing (`editor.js`):** Bilder, Code-Blöcke und Video-/Audio-Player werden in `quickPreviewHtml()` vor der Smilie- und `<br>`-Ersetzung in Platzhalter (`%%MNC_PREV_n%%`) ausgelagert, sodass Smilie-Codes niemals HTML-Attribute oder Embed-URLs beschädigen können; Live-Updates beim Tippen werden sauber mit `350 ms` gedrosselt.
- **Unterstützte Medien-BBCodes in der Live-Vorschau:** `[youtube]` (`youtube-nocookie.com/embed/`), `[vimeo]` (`player.vimeo.com/video/`), `[dailymotion]` (`dailymotion.com/embed/video/`), `[twitch]` (`player.twitch.tv`), `[streammp4]`/`[streamwebm]` (HTML5 `<video controls>`), `[streammp3]`/`[streamm4a]` (HTML5 `<audio controls>`), `[plfile]` (Playlist-Karte) sowie `[video]`/`[mvs]` (Auto-Erkennung).
- **Einheitliche globale Lightbox (`acp.js` & `app.js`):** Ein einziger globaler Click-Delegator für `a[data-mnc-lightbox="1"], a[data-mnc-acp-preview="1"]` (mit `window.MNC_OPEN_LIGHTBOX` & Body-Scroll-Lock) ersetzt die vorherige rein lokale Vorschau-Funktion in `content/edit.php`.

### Geänderte Dateien (6 Dateien)
- `upload_files/assets/js/editor.js`
- `upload_files/assets/js/acp.js`
- `upload_files/assets/js/app.js`
- `upload_files/assets/css/base.css`
- `upload_files/app/Admin/views/content/edit.php`
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 174)*

### Verifikation, Release-Build & Live-Deploy
- **Syntax- & Lint-Prüfung:** `node --check` für `editor.js`, `acp.js` & `app.js` (`0` Fehler); PHP-8.5-Lint lokal (PHP 8.5.13) & live (PHP 8.5.14) fehlerfrei (`244/244` PHP-Dateien, `REMOTE_LINT=OK`).
- **Testsuite:** **174/174 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 834,3 KB) · `MyNextCMS-1.0.0.zip` (338 Dateien, 2.706,1 KB) · Theme-ZIP · **20** Addon-ZIPs + **1** Varianten-ZIP neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 5 Produktivdateien live eingespielt & per HTTP verifiziert (`LIVE_ED_YT=True`, `LIVE_ED_LB=True`, `LIVE_ACP_LB=True`, `LIVE_APP_LB=True`, `LIVE_CSS_LB=True`, `LIVE_NEWS448_OK=True`).
- **Popup-Generator Login-Fix (`plugins/popup-generator/Plugin.php`, `PopupService.php`):** Listener auf `auth.logged_in` sichert den vorherigen Besuchszeitstempel in `$_SESSION['mnc_pop_prev_visit']`, bevor `last_login_at` überschrieben wird, sodass das Neue-Forenbeiträge-Popup direkt nach dem Anmelden zuverlässig greift (`174/174` Tests, `0` Warnungen, live deployed `REMOTE_POPUP_OK=1`, `MyNextCMS-Addon-popup-generator-1.0.0.zip` 16,3 KB).
- **Popup-Generator Gäste-Sichtbarkeit & 1:1 Position (`PopupService.php`):** `sessionStorage`-Unterdrückung für Gäste (`type=register`) entfernt (Klick auf das rote `×` blendet das Popup weich auf der aktuellen Seite aus, beim nächsten Laden/Ausloggen erscheint es sofort wieder – 1:1 wie `mynextgaming.de`), Startzustand direkt sichtbar (`opacity: 1`) sowie Live-Ausrichtung auf `width=186px`, `top=90px`, `left=12px` exakt bündig über der `Laberecke` (`174/174` Tests, `0` Warnungen, live verifiziert: `LIVE_VISIBLE_DEFAULT=True`, `LIVE_NO_GUEST_DISMISS=True`, `LIVE_POS_186_12=True`).
- **Popup-Generator PN-Reload & langsames Ausblenden (`PopupService.php`, `PopupAdminRenderer.php`):** Auch das PN-Popup (`type=pm`) setzt kein `sessionStorage`-Dismiss mehr, sodass es nach Klick auf das rote `×` beim nächsten Laden der Seite wieder erscheint, bis die Nachricht(en) tatsächlich gelesen wurden; Standard-Ausblenddauer auf **`1800 ms`** erhöht (im ACP konfigurierbar von `200–5000 ms`, live auf `1800 ms` gesetzt; `174/174` Tests, `0` Warnungen, live verifiziert: `LIVE_FADE_1800=True`).
- **Popup-Generator Standardstyle-Anchor (`PopupService.php`):** `.mnc-classic-shell` im JS-Anchor-Selector ergänzt, sodass das Popup nun auch in allen 11 Farbdesigns des Standardstyles (`default`) exakt im Portal über der `Laberecke` verankert ist (`174/174` Tests, `0` Warnungen, live verifiziert: `LIVE_CLASSIC_ANCHOR=True`, `LIVE_FADE_1800=True`).


---

## Schritt 291 – 2026-12-29

### Ziel
Vollständiger Clean-Room-Vollausbau von **AddOn #19 `teaser-slider` v2.0.0 („Teaser-Slider 2.0 – Startseiten-Karussell“)** als erster Baustein von **Paket D** (0 Core-Patches, PHP 8.5, 100 % Prepared Statements, Hell-/Dunkelmodus-kompatibel).

### Architektur- & Umsetzungsentscheidungen
1. **Modulare 4-Dateien-Architektur (`upload_files/plugins/teaser-slider/`):**
   - `TeaserService.php`: Abwärtskompatibles Schema-Upgrade für `mnc_teasers` (ergänzt `badge_text`, `open_new_tab`, `starts_at`, `ends_at` unter SQLite & MySQL/MariaDB), JSON-Konfiguration `plug_teaser_slider_config`, Zeitsteuerung (`starts_at`/`ends_at`), Sortier-Verschieben (`moveSlide`), 1-Klick-Toggle (`toggleSlide`), **automatische News-Slides** (`auto_news_count`, extrahiert bestes Bild aus `[IMGLIGHT]`/`[lightbox]`/`[img]`, `teaser_image` oder `category_image`), Clean-Room Hero-Karussell (`Fade` & `Slide`, konfigurierbare Höhe & Overlay-Deckkraft, Pfeile, Punkte, Fortschrittsbalken, Hover-Pause, Touch-Swipe) sowie animiertes Seitenbox-Widget (`renderWidgetSliderHtml()`).
   - `TeaserAdminRenderer.php`: 2-Tab Smaragd-ACP (`1. Slides verwalten` inkl. Bild-Upload, Thumbnail-Lightbox, Zeitstatus-Pills `Aktiv`/`Geplant`/`Abgelaufen`/`Aus`, Sortier-Pfeilen `▲`/`▼`, 1-Klick-Toggle & Live-Karussell-Vorschau; `2. Slider-Einstellungen` mit Position, Sichtbarkeit, Auto-News, Autoplay, Übergangseffekt, Höhe, Overlay & Controls).
   - `Plugin.php`: Eigene klappbare ACP-Gruppe **`Teaser-Slider`** (`Sort 48`, eigene konfliktfreie Route `teaser-slider`), Frontend-Hook `layout.before_portal` (vermeidet Doppelanzeige mit Core-`home.php` durch sauberes Config-Sync) sowie repariertes, animiertes Seitenbox-Widget `teaser_slider_box` (ersetzt den früheren fehlerhaften `listTeasers()`-Aufruf).

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/plugins/teaser-slider/plugin.json` *(Version `2.0.0`)*
- `upload_files/plugins/teaser-slider/TeaserService.php` *(neu)*
- `upload_files/plugins/teaser-slider/TeaserAdminRenderer.php` *(neu)*
- `upload_files/plugins/teaser-slider/Plugin.php` *(Vollausbau v2.0.0)*
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 175 für AddOn #19 `teaser-slider` v2.0.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **246/246** PHP-Dateien lokal (PHP 8.5.13) & alle 3 Plugin-Dateien live (PHP 8.5.14) fehlerfrei (`0` Fehler).
- **Testsuite:** **175/175 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 834,3 KB – 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (340 Dateien, 2.720,6 KB) · `MyNextCMS-Addon-teaser-slider-1.0.0.zip` (4 Dateien, 16,3 KB) + alle übrigen 19 Addon-ZIPs, Theme-ZIP & Varianten-ZIP neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 4 Plugin-Dateien ausgerollt, `teaser-slider` v2.0.0 live aktiviert & per HTTP verifiziert (`LIVE_TEASER_ACTIVATE=OK`, `HOME_STATUS=200`, `HOME_HAS_SLIDER=True`, `HOME_HAS_SLIDE_IMG=True`, `NEWS_NO_SLIDER=True`).


---

## Schritt 292 – 2026-12-29

### Ziel
1. **Paket D Abschluss – AddOn #18 `legacy-importer` v2.0.0 („Daten-Migrationsassistent 2.0“):** Erweiterung um Private Nachrichten (`pm`) sowie **alle 12 AddOn-Migrations-Module** (Laberecke, Galerie, Kalender, Video-Mediathek, User Awards, Spenden & Clankasse, LinkUs, Bedankomat, Site-Ticker, Squads/Dienstgrade, Warplaner & Turniere) inkl. Ziel-AddOn-Prüfung, Euro→Cent-Konvertierung, Idempotenz-Map & eigener klappbarer ACP-Gruppe **`Daten-Importer`** (0 Core-Patches).
2. **1:1 MVS-Einstellungen der Video-Mediathek nach Nutzer-Screenshot `11-05-07 my.Next Gaming Administration.png`:** Geschlossene weiße Karte mit hellgrünen Abschnittsbalken, vollen Dropdown-/Listbox-Breiten (`size="2"`), dunkelgrüner Fußleiste (`Speichern` + `Zurücksetzen`), wirksamer `bbcode_height` in `VideoService::renderBbcodeTag()` sowie exakten Live-Maßen (`navbox_width=140`, `navbox_height=140`, `navbox_cut=15`, `navbox_cut_coms=15`, `bbcode_width=380`, `bbcode_height=350`).

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/plugins/legacy-importer/plugin.json` *(Version `2.0.0`)*
- `upload_files/plugins/legacy-importer/LegacyAddonImporter.php` *(neu – PNs + 12 AddOn-Migrations-Module, Euro→Cent, Zieltabellen-Guard, Idempotenz)*
- `upload_files/plugins/legacy-importer/LegacyImporter.php` *(Delegation an `LegacyAddonImporter`, `targetTableExists()` mit Backtick-Trimming)*
- `upload_files/plugins/legacy-importer/Plugin.php` *(klappbare ACP-Gruppe `Daten-Importer`, 2-Spalten-Modulauswahl Core [8] + AddOns [12], Schnellbuttons & Ziel-Status-Ampel)*
- `upload_files/plugins/video-library/VideoAdminRenderer.php` *(1:1 geschlossene MVS-Einstellungskarte mit hellgrünen Abschnittsbalken & dunkelgrüner Fußleiste `Speichern`/`Zurücksetzen`)*
- `upload_files/plugins/video-library/VideoService.php` *(Defaults `140×140` / `15` / `380×350` + aktive `bbcode_height` in `renderBbcodeTag()`)*
- `upload_files/plugins/video-library/Plugin.php` *(Navbox-Highlight-Größenbereich ab `60px`/`80px` für exakte `140×140`)*
- `tests/run_tests.php` *(Test `162.5c` aktualisiert + neuer End-to-End-Test Nr. 176 für `legacy-importer` v2.0.0)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **247/247** PHP-Dateien lokal (PHP 8.5.13) & alle 6 geänderten Plugin-Dateien live (PHP 8.5.14) fehlerfrei (`REMOTE_LINT_292=OK`).
- **Testsuite:** **176/176 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 834,3 KB – 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (341 Dateien, 2.732,7 KB) · `MyNextCMS-Addon-legacy-importer-1.0.0.zip` (4 Dateien, 28,9 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (4 Dateien, 78,0 KB) + alle übrigen ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** `legacy-importer` v2.0.0 & `video-library` 1:1 MVS-Einstellungen live eingespielt & verifiziert (`LIVE_SYNC_292=OK navbox=140x140 bb=380x350`, `HOME_200=True NAVBOX_140=True`, `NEWS448_200=True BB_380_350=True`).
- **TS3-Viewer Navbox Unterchannel-Einrückung (`plugins/ts3-discord-viewer/Plugin.php`):** `.mnc-ts3-nb-kids` auf `margin: 1px 0 2px 20px; padding-left: 12px;` (plus verschachtelte Ebene `.mnc-ts3-nb-kids .mnc-ts3-nb-kids { margin-left: 6px; padding-left: 11px; }`) angepasst, sodass die gestrichelte Baumlinie mittig unter dem Eltern-Channel-Icon sitzt und Unterchannel deutlich weiter rechts (exakt unter dem Eltern-Channelnamen) eingerückt sind (`176/176` Tests, `0` Warnungen, `MyNextCMS-Addon-ts3-discord-viewer-1.0.0.zip` 49 KB, live verifiziert: `HOME_200=True INDENT_OK=True`).


---

## Schritt 293 – 2026-12-29

### Ziel
**Extras 1/5:** 100 % eigenständiges Clean-Room-AddOn **#21 `birthday-bots` v2.0.0 („Geburtstagskalender & Bots 2.0“)** als entkoppeltes 1-Klick-Plugin (0 Core-Patches, PHP 8.5, 100 % Prepared Statements) inkl. 1:1 Geburtstagskalender mit Sternzeichen, Birthday Bot, Welcome Bot und Online Bot.

### Architektur- & Umsetzungsentscheidungen
1. **Clean-Room Sternzeichen-Engine (`Zodiac.php`):** Alle 12 Sternzeichen inkl. exakter Datumsbereiche (auch Jahreswechsel Steinbock `22.12. - 20.1.`), Elemente sowie 12 scharfe lokale Vektor-SVG-Badges (`20×20` / skalierbar, 0 Fremdgrafiken, 0 CDNs).
2. **Geburtstags-Kalender & Seitenbox (`Plugin.php`):**
   - Frontend `?route=birthdays`: 1:1 Aufbau mit 3 Tabs (*Alle Geburtstage*, *Geburtstag diesen Monat*, *Heute Geburtstag*), *Monat auswählen*-Dropdown, *User suchen*-Dropdown, Sternzeichen-Filterleiste sowie Eintragszeilen (*Usernick*, *Geboren*, *wird am DD.MM.YYYY – XX Jahre alt*, *Sternzeichen* + Zeitraum).
   - Seitenbox-Widget `birthday_calendar_box`: zeigt heutige & anstehende Geburtstage (konfigurierbar `birthday_nav_days = 7`) mit Sternzeichen-Mini-Icon + Link `Alle Geburtstage »` auf `?route=birthdays`.
   - Profil-Tab `Sternzeichen` im Mitgliederprofil (inkl. Element, Alter & Direktlink auf alle Mitglieder mit demselben Sternzeichen).
3. **3 Community-Bots + Idempotenz-Protokoll (`BotService.php`, `mnc_plug_bot_logs`):**
   - **Birthday Bot:** 4 unabhängige Kanäle (Forum-Post/Thread, Persönliches Gästebuch `mnc_profile_guestbook`, Private Nachricht `mnc_private_messages`, UTF-8/SMTP-E-Mail), Platzhalter `{USERNICK}`, `{AGE}`/`{ALTER}`, `{SITENAME}`/`{HOMEPAGE}`, `{STERNZEICHEN}`, `{GRAPHIC}`/`{GRAFIK}`, `{QUOTE}`, 1×/Tag automatischer Pseudo-Cron & manueller Prüflauf, 100 % idempotent pro Benutzer/Jahr/Kanal.
   - **Welcome Bot:** Forum-Post/Thread + optionale Willkommens-PN, automatisch gekoppelt an `auth.registered` (sofort aktiv) & `auth.activated` (Double-Opt-In), idempotent.
   - **Online Bot:** periodischer Präsenz-Heartbeat (`last_activity_at` alle 4 Min.) sowie konfigurierbare Wortfilter-Blacklist inkl. automatischer Verwarnungs-PN.
4. **4-Tab Smaragd-ACP (`BotAdminRenderer.php`):** Eigene klappbare ACP-Gruppe **`Geburtstag & Bots`** (`Sort 126`, Route `birthday-bots`) mit den Tabs `Birthday Bot`, `Welcome Bot`, `Online Bot` und `Protokoll & Vorschau` inkl. Live-Threadtitel-Auflösung.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/birthday-bots/plugin.json` *(neu)*
- `upload_files/plugins/birthday-bots/Zodiac.php` *(neu)*
- `upload_files/plugins/birthday-bots/BotService.php` *(neu)*
- `upload_files/plugins/birthday-bots/BotAdminRenderer.php` *(neu)*
- `upload_files/plugins/birthday-bots/Plugin.php` *(neu)*
- `tests/run_tests.php` *(Plugin-Anzahl 20→21 + neuer End-to-End-Test Nr. 177)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **251/251** PHP-Dateien lokal (PHP 8.5.13) & alle 4 Plugin-PHP-Dateien live (PHP 8.5.14) fehlerfrei (`REMOTE_LINT_293=OK`).
- **Testsuite:** **177/177 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (251 Dateien, 834,3 KB – 0 Core-Patches) · `MyNextCMS-1.0.0.zip` (346 Dateien, 2.754,9 KB) · `MyNextCMS-Addon-birthday-bots-1.0.0.zip` (5 Dateien, 21,9 KB) + alle übrigen 20 Addon-ZIPs, Theme-ZIP & Varianten-ZIP neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** AddOn #21 live ausgerollt, aktiviert & 1:1 vorkonfiguriert (`mNG | Bot` #4, Birthday-Thread #143 *Happy Birthday*, Welcome-Thread #356 *Herzlich wilkommen*, linke Navbox #36 auf `birthday_calendar_box` umgestellt) sowie per HTTP verifiziert (`LIVE_SYNC_293=OK birthdays=90`, `HOME_200=True HOME_BDAY_LINK=True BDAY_200=True BDAY_TITLE=True BDAY_ZODIAC=True ZOD_FILTER_200=True ZOD_STEINBOCK=True`).
- **Geburtstagskalender 1:1 Avatar-Spalte (`plugins/birthday-bots/Plugin.php`):** Jede Geburtstagskarte zeigt links im 1:1-Layout (`85×85 px`, Profil-Link) das hochgeladene Benutzer-Avatarbild (`mnc_users.avatar_path`) bzw. einen lokalen Clean-Room-SVG-Platzhalter mit Initiale (`177/177` Tests, `0` Warnungen, live verifiziert: `BDAY_200=True AVATAR_COL=True IMG_AVATARS=True FALLBACK_AV=True`).
- **ACP-Einordnung & 1:1 Layout nach Screenshot `11-57-21` (`plugins/birthday-bots/Plugin.php`, `BotAdminRenderer.php`):** Exakt die 3 Menüpunkte `Birthday Bot`, `Online Bot`, `Welcome Bot` direkt unter `Benutzer` (0 Core-Patches), geschlossene weiße Einstellungs-Karte mit dunkelgrünem Kopfbalken (inkl. dezenten Links `Protokoll` & `Kalender ↗`), hellgrünem Sektionsbalken (`Birthday Bot – Einstellungen` etc.), klickbaren hellgrünen Monospace-Platzhalter-Buttons (`{USERNICK}`, `{QUOTE}`, `{AGE}`, `{GRAPHIC}`, `{SITENAME}`, `{STERNZEICHEN}`), vollbreiten Eingabefeldern & zentrierter dunkelgrüner Fußleiste (`Speichern` + `Zurücksetzen`), live deployed (`REMOTE_LINT_BOTS=OK`, `177/177` Tests, `0` Warnungen).


---

## Schritt 294 – 2026-12-29

### Ziel
1. **1:1 Online-Bot-Feinschliff** exakt nach Nutzer-Screenshot `11-59-26 my.Next Gaming Administration.png` (grüner Statushinweis links unter *Bot Online Status*, exakte Feldnamen *Online Bot IP-Adresse*, *Online Bot Browser*, *Online Bot Blackliste*, *Forum Post Titel*, *Forum Post Text*).
2. **Extras 2/5 – AddOn #22 `dynsig` v2.0.0 („Dynamische Signatur 2.0“):** 100 % eigenständiges Clean-Room-Plugin für dynamische PNG-Signaturgrafiken (GD, 0 Core-Patches, PHP 8.5 ohne veraltetes `imagedestroy()`).

### Architektur- & Umsetzungsentscheidungen
1. **GD-Signatur-Engine (`DynSigService.php`):** Generiert echte `image/png`-Grafiken für jeden aktiven Benutzer (`?route=dynsig&id=<uid>`) mit Benutzername, Rang/Status, Registrierungsdatum, Forenbeiträgen, Online-/Offline-Statuspunkt + Text sowie 3 konfigurierbaren Freitext-Zeilen (`{SITENAME}`, `{USERCOUNT}`, `{POSTCOUNT}`, `{USERPOSTS}`), optionaler `.ttf`-Schriftart (`uploads/dynsig/fonts/`) oder garantierter GD-Standardschrift + Umlaut-Option sowie 3 automatisch erzeugten Clean-Room-Bannern (`emerald_esport.png`, `carbon_dark.png`, `classic_light.png`).
2. **4-Tab Live-Editor unter `Benutzer → Dynamische Signatur` (`DynSigAdminRenderer.php`, `Plugin.php`):**
   - Live-Vorschau-Leiste mit Benutzer-Auswahl & Online-/Offline-Umschalter (`mode=preview`).
   - Tab 1 (`Texte & Positionen`), Tab 2 (`Ränge & Farben`), Tab 3 (`Banner & Schriftarten` inkl. sicherem GD-Upload & Löschen), Tab 4 (`Einbindung & Systemcheck`).
   - Profil-Tab **`Dynamische Signatur`** im Mitgliederprofil mit Live-Vorschau sowie Direkt-URL-, BBCode- und HTML-Kopierfeldern.

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/birthday-bots/BotAdminRenderer.php` *(Online-Bot 1:1 Labels & Statuszeile nach Screenshot `11-59-26`)*
- `upload_files/plugins/dynsig/plugin.json` *(neu)*
- `upload_files/plugins/dynsig/DynSigService.php` *(neu)*
- `upload_files/plugins/dynsig/DynSigAdminRenderer.php` *(neu)*
- `upload_files/plugins/dynsig/Plugin.php` *(neu)*
- `tests/run_tests.php` *(Plugin-Anzahl 21→22 + neuer End-to-End-Test Nr. 178)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** **254/254** PHP-Dateien lokal (PHP 8.5.13) & alle geänderten/neuen Plugin-Dateien live (PHP 8.5.14) fehlerfrei (`REMOTE_LINT_294=OK`).
- **Testsuite:** **178/178 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (254 Dateien, 838,2 KB) · `MyNextCMS-1.0.0.zip` (353 Dateien, 2.774,9 KB) · `MyNextCMS-Addon-dynsig-1.0.0.zip` (4 Dateien, 14,8 KB) + alle übrigen 21 Addon-ZIPs neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Online-Bot-Feinschliff & AddOn #22 `dynsig` v2.0.0 live ausgerollt, aktiviert & per HTTP verifiziert (`LIVE_SYNC_294=OK banners=3`, `DYNSIG_200=True IS_PNG=True BYTES=4853`).
- **Birthday Bot Grafik- & Icon-Livevorschau nach Screenshot `12-04-09` (`plugins/birthday-bots/assets/birthday_bot.svg`, `BotService.php`, `BotAdminRenderer.php`):** Eigene festliche Clean-Room-SVG-Geburtstagsgrafik gebündelt & als Standard gesetzt sowie Live-Vorschau (`Gewählte Geburtstagsgrafik:` + `Momentanes Icon:` inkl. sofortiger JS-Aktualisierung beim Auswählen) direkt in der linken Spalte unter *Birthday Grafik* & *Beitrags-Icon* ergänzt (`178/178` Tests, `0` Warnungen, live deployed).
- **DynSig 2.0 1:1 Live-Editor nach Screenshot `12-47-32` (`plugins/dynsig/{DynSigService,DynSigAdminRenderer,Plugin}.php`):** Exakte Baseline-TTF-Positionierung, `Online simulieren`, einblendbares `Koordinaten-Raster (20 px)`, Live-Mauskoordinaten (`Maus: X, Y px`), `✎ Platzieren`-Klick-Positionierung pro Element inkl. sofortiger Live-Vorschau ohne Neuladen (`mode=preview&live=1`), Banner-Auswahl direkt in Tab 1 (`Allgemeine Optionen`), `.ttf`-Font-Upload in Tab 3 sowie generischer `[DYNSIG=uid]`-BBCode; auf dem Live-Server (`uploads/dynsig/` & `fonts/`, strikt getrennt vom Clean-Room-Release) die eigenen Signatur-Banner des Nutzers (`signatur.png`, `signatur1.png`), 31 TrueType-Fonts & die exakten Koordinaten aus Screenshot `12-47-32` übernommen (`178/178` Tests, `0` Warnungen, live verifiziert).
- **Direkte Foren-Verlinkung bei allen 3 Bots nach Screenshot `12-52-05` (`plugins/birthday-bots/BotAdminRenderer.php`):** `Gewählter Foren-Thread` (Birthday Bot #143 *Happy Birthday* & Welcome Bot #356 *Herzlich wilkommen*), `Gewähltes Forum` (Board-Link) sowie der Foren-Link im Online Bot und Kopfbalken verlinken jetzt direkt klickbar ins Forum (`../index.php?route=forum-topic&id=...` / `forum-board` / `forum`, live deployed & `REMOTE_LINT_FLINK=OK`, `178/178` Tests).
- **DynSig 2.0 Tab `2. Ränge & Farben` & feine Eingabefeld-Ränder nach Screenshot `12-56-38` (`plugins/dynsig/{DynSigService,DynSigAdminRenderer}.php`):** Alle Eingabefelder/Dropdowns mit schlankem `1px solid #d5dfe6`-Rand (`box-shadow: none`) & randlosen flachen Farbfeldern (`::-webkit-color-swatch-wrapper { padding: 0; }`), 1:1 Tab `2. Ränge & Farben` mit den beiden Global-Checkboxen (`Rang-Farben für den Status-Text verwenden` & `Namens-Farben nach Benutzerrang verwenden`), 10-zeiliger Tabelle (`#`, `Rollen-Status-Key`, `Anzeigename auf dem Banner`, `Rang-Farbe`, `Namens-Farbe`) sowie Fußleiste `Einstellungen speichern` / `Standardwerte wiederherstellen` (`178/178` Tests, `0` Warnungen, live mit Original-Rangfarben verifiziert).
- **DynSig 2.0 in `Persönlicher Bereich → Signatur bearbeiten` nach Screenshot `13-01-07` (`plugins/dynsig/Plugin.php`):** Über die generischen Core-Hooks `account.signature_insert_links`, `account.signature_extra` & `layout.after_footer` (0 Core-Patches) jetzt 1:1 mit `[ Dynamische Signatur einfügen ]`, `[DYNSIG]`-Legende, Sektion *Ihre dynamische {SITENAME}-Signatur* (Live-PNG), Sektion *auf anderen Seiten verwenden* (BBCode + `Code markieren & kopieren`) sowie automatischer Live-Auflösung von `[DYNSIG]` / `[DYNSIG=id]` in *Aktuelle Signatur*, *Vorschau*, Profil & Forum-Signaturen (`178/178` Tests inkl. `178.5`, `0` Warnungen, live deployed).
- **DynSig 2.0 Tab `3. Banner & Schriftarten` nach Screenshot `13-02-44` (`plugins/dynsig/{DynSigService,DynSigAdminRenderer}.php`):** Blaue Aktiv-Karten mit `✓ Auswählen` / `Aktiv` / `✕ Löschen` sowie echtes GD-gerendertes **Schriftarten-Vorschau-PNG (`mode=fonts`)** auf dunklem Hintergrund (`#181e27`) für alle `*.ttf`-Schriftarten inkl. Umschalt-Button *Schriftarten-Vorschau ein-/ausblenden* (`178/178` Tests inkl. `178.3a2`, `0` Warnungen, live deployed).
- **1:1 Signatur-Vorschau nach Screenshot `13-09-18` (`themes/default/views/profile/account.php`, `plugins/dynsig/Plugin.php`):** Klick auf *Vorschau* öffnet jetzt exakt über *Aktuelle Signatur* den hellgrün-blauen Kasten **`Vorschau (noch nicht gespeichert)`** inkl. BBCode, `[SIGPIC]` und generischem CustomEvent `mnc:sig-preview` für sofortige `[DYNSIG]`-Auflösung (`178/178` Tests, `0` Warnungen, live deployed `REMOTE_LINT_SIGPREV=OK`).
- **Signatur-Bild `[SIGPIC]` streng opt-in nach Screenshot `13-10-25` (`themes/default/views/forum/topic.php`, `themes/default/views/profile/show.php`):** Ein hochgeladenes Signatur-Bild (`sig_image_path`) wird in Forum-Beiträgen und Benutzerprofilen nur noch dort angezeigt, wo `[SIGPIC]` explizit im Signaturtext steht (identisch zu `account.php` & `mynextgaming.de` – keine doppelte Anzeige mehr über `[DYNSIG]`; `178/178` Tests, `0` Warnungen, live deployed `REMOTE_LINT_SIGPIC=OK`).


---

## Schritt 295 – 2026-12-29

### Ziel
1. **Grundpaket-Bugfixes für Benutzergruppen** nach Nutzer-Screenshot `13-27-34 my.Next Gaming Administration.png` (Lesbarkeit im ACP & Beschreibungslänge > 255 Zeichen) sowie **Live-Übernahme der 4 Original-Benutzergruppen** (`Moderatoren`, `News`, `VIP`, `Warorga`) aus `kqkzovjx_mng_src.pk__usergroup`.
2. **Extras 3/5 – AddOn #23 `forum-fusion-split` v2.0.0 („Forum Fusion-Split – Themen zusammenführen & teilen“):** 100 % Clean-Room-Plugin ohne Core-Patches (PHP 8.5, 100 % Prepared Statements, atomare PDO-Transaktionen).

### Architektur- & Umsetzungsentscheidungen
1. **Grundpaket-Fix Benutzergruppen (sofort im Core & `Core.zip`):**
   - `upload_files/assets/css/acp.css`: `.mnc-acp-body .mnc-grp-block-head` aus den beiden dunkelgrünen Header-Selektoren entfernt (dunkelgrüne Schrift `#16301d` auf dunkelgrünem Verlauf machte Gruppennamen unlesbar) und `.mnc-grp-block` 1:1 wie im Screenshot `13-27-34` als geschlossene weiße Karte mit grünem 2-px-Kopfrand & dunklem Titel gestylt.
   - `upload_files/app/Core/Schema.php`, `app/Models/Group.php`, `app/Admin/views/users/groups.php`: `mnc_groups.description` von `VARCHAR(255)` auf `TEXT NULL` bzw. `2.000` Zeichen erweitert (damit ausführliche Gruppenbeschreibungen wie *Moderatoren* [263 Zeichen] ungekürzt gespeichert werden).
   - `upload_files/app/Admin/PluginsController.php`: Kategorien im AddOn-Manager um `forum-fusion-split`, `birthday-bots`, `dynsig` und `popup-generator` ergänzt.
2. **AddOn #23 `forum-fusion-split` v2.0.0 (`plugins/forum-fusion-split/`):**
   - **Nahtlose Frontend-Integration (0 Core-Patches):** `layout.after_footer` hängt für Moderatoren (`forum.moderate` / `plugin.forum_fusion_split`) automatisch `Thema zusammenführen` und `Thema teilen` direkt in das bestehende Foren-Moderations-Dropdown `.mnc-f3-mod-select` ein und liest `topic_id` direkt aus dem Formular-DOM.
   - **Thema zusammenführen (`?route=forum-fusion&topic=ID`):** Board-/Suchfilter & Ziel-ID-Direkteingabe, optionaler neuer Ziel-Titel, Aufrufe-Addition, automatische Umfrage-Übernahme (sofern Ziel keine Umfrage besitzt), konfliktfreie Zusammenführung von `forum_favorites` & `forum_reads` (Anhänge & Bedankomat bleiben über `post_id` 100 % erhalten), optionaler Hinweisbeitrag sowie wahlweise Löschen oder geschlossener Verweis-Thread des Quell-Themas.
   - **Thema teilen (`?route=forum-split&topic=ID`):** Einzelbeitrags-Auswahl per Checkboxen ODER 1-Klick-Button **`Ab hier teilen ↓`** ab beliebigem Beitrag, Ziel-Forum, Präfix, Pin/Lock, Schutz gegen 0 verbleibende Beiträge & optionale gegenseitige Querverweis-Notiz.
   - **ACP unter `Foren → Themen teilen & fusionieren` (`?route=forum-fusion-split`):** 3 Tabs (*Direkt-Werkzeuge*, *Protokoll* aus `mnc_plug_forum_fs_log` mit Fusion-/Split-Filter & *Einstellungen*).

### Erstellte / geänderte Dateien (9 Dateien)
- `upload_files/assets/css/acp.css` *(Core-Fix: Benutzergruppen-Kopfzeile 1:1 weiß & lesbar)*
- `upload_files/app/Core/Schema.php` *(Core-Fix: `groups.description` als `TEXT NULL`)*
- `upload_files/app/Models/Group.php` *(Core-Fix: Beschreibungslimit 255 → 2000)*
- `upload_files/app/Admin/views/users/groups.php` *(Core-Fix: `maxlength="2000"`)*
- `upload_files/app/Admin/PluginsController.php` *(Kategorie-Mapping um 4 neue AddOns ergänzt)*
- `upload_files/plugins/forum-fusion-split/plugin.json` *(neu)*
- `upload_files/plugins/forum-fusion-split/FusionSplitService.php` *(neu)*
- `upload_files/plugins/forum-fusion-split/Plugin.php` *(neu)*
- `tests/run_tests.php` *(Plugin-Anzahl 22→23 + neuer End-to-End-Test Nr. 179)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** Alle neuen/geänderten PHP-Dateien lokal (PHP 8.5.13) & live (PHP 8.5.14) fehlerfrei (`0` Fehler).
- **Testsuite:** **179/179 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (254 Dateien, 839,0 KB) · `MyNextCMS-1.0.0.zip` (357 Dateien, 2.800,5 KB) · `MyNextCMS-Addon-forum-fusion-split-1.0.0.zip` (3 Dateien, 15,6 KB) + alle übrigen 22 Addon-ZIPs (**23 Addon-ZIPs gesamt**).
- **Live-Deploy (`http://mynextcms.de/`):** Core-Fixes, `ALTER TABLE mnc_groups MODIFY COLUMN description TEXT NULL`, Migration der 4 Original-Benutzergruppen (`Moderatoren`, `News`, `VIP`, `Warorga` neben Systemgruppe `Administratoren`) sowie AddOn #23 `forum-fusion-split` live ausgerollt, aktiviert & per HTTP verifiziert (`LIVE_SYNC=OK`, `CSS_200=True GRP_HEAD_FIXED=True`, `TOPIC=200 FUSE=403 SPLIT=403`).
- **Grundpaket-Fix Navbox- & Verweis-Sortierung im 1er-Schritt (`upload_files/app/Models/Navigation.php`):** `moveWidget()` und `moveNavItem()` springen nicht mehr in 10er-Sprüngen (`5 → 15`), sondern verschieben exakt um `±1` (`5 → 6`, `6 → 5`, nie negativ) und tauschen bei besetzter Ziel-Position automatisch die Plätze mit dem Nachbarn derselben Zone (Regressionstest in `tests/run_tests.php` ergänzt, `MyNextCMS-1.0.0-Core.zip` neu gebaut & live deployed).


---

## Schritt 296 – 2026-12-29

### Ziel
**Extras 4/5:** 100 % eigenständiges Clean-Room-AddOn **#24 `games-kniffel` v2.0.0 („Kniffel – Spiele-Ecke 2.0“)** auf Nutzer-Entscheidung (bewusster Fokus ausschließlich auf Kniffel ohne ungenutzte Alt-Spiele), inkl. linker Navbox **`Spiele`**, Profil-Tab **`Kniffel`**, 3-Tab-ACP unter eigener Gruppe **`Kniffel`** sowie Live-Migration aller **16.944 abgeschlossenen Spiele** & **6 historischen Kommentare** seit 2009.

### Architektur- & Umsetzungsentscheidungen
1. **Serverseitige Kniffel-Engine (`KniffelService.php`):**
   - Tabellen `mnc_plug_kniffel_games` (13 Wertungsfelder, Summen, oberer Bonus +35 ab 63, Zusatz-Kniffel-Bonus bis max. 900 Pkt., `dice_json`/`held_json`/`rolls_used`, Tagespunkte) & `mnc_plug_kniffel_comments` (SQLite & MySQL/MariaDB).
   - Alle Würfelwürfe (`random_int(1, 6)`), das Halten einzelner Würfel, die 13-Felder-Wertung inkl. **Zusatz-Kniffel (+100)** & **Joker-Regel** sowie die **Tagespunkte-Wertung** (`pl1..pl10`, Standard `10..1`) laufen strikt serverseitig und manipulationssicher.
2. **Spielbrett, Highscores, Statistik, Regeln, Kommentare, Navbox & Profil-Tab (`KniffelRenderer.php`, `Plugin.php`):**
   - 5 lokale 3D-Elfenbein-SVG-Würfel (0 Fremdgrafiken, 0 CDNs), Klick-Halten, AJAX-Wurf-Endpunkt `?route=kniffel-api` mit Non-JS-Fallback, Würfel-Animation & abschaltbarem WebAudio-Würfelsound.
   - 5 Frontend-Tabs (`Spielen`, `Highscores` [Heute / Monat / Jahr / Ewige Bestenliste / Tagespunkte + Spielzettel-Detailansicht], `Statistik`, `Spielregeln`, `Kommentare`).
   - Linke Seitenbox `kniffel_box` (*Spiele*) mit lokalem SVG-Würfel-Emblem, Rekord, Monatsführer, Spielzähler & Direktlink sowie Profil-Tab **`Kniffel`**.
3. **3-Tab-ACP unter eigener klappbarer Gruppe `Kniffel` (`KniffelAdminRenderer.php`):**
   - Tab 1 *Einstellungen* (Aktiv/Geschlossen, Mindestrolle, Tageslimit, Zusatz-Kniffel-Limit, Tagespunkte Platz 1–10, Kommentare), Tab 2 *Spiele & Highscores* (Suche, Spielzettel, Löschen, Abgebrochene aufräumen), Tab 3 *Kommentare*.
4. **Grundpaket-Verbesserung (`ProfileController.php`, `PluginsController.php`):**
   - `ProfileController.php`: übergibt `$this->app` als 3. Parameter an Plugin-Profil-Tab-Callbacks (`($profile, $viewer, $this->app)`), 100 % abwärtskompatibel.
   - `PluginsController.php`: Kategorie `'games-kniffel' => 'Gaming / Clan'` ergänzt.

### Erstellte / geänderte Dateien (8 Dateien)
- `upload_files/plugins/games-kniffel/plugin.json` *(neu)*
- `upload_files/plugins/games-kniffel/KniffelService.php` *(neu)*
- `upload_files/plugins/games-kniffel/KniffelRenderer.php` *(neu)*
- `upload_files/plugins/games-kniffel/KniffelAdminRenderer.php` *(neu)*
- `upload_files/plugins/games-kniffel/Plugin.php` *(neu)*
- `upload_files/app/Controllers/ProfileController.php` *(Core-Fix: `$this->app` als 3. Callback-Argument für Profil-Tabs)*
- `upload_files/app/Admin/PluginsController.php` *(AddOn-Kategorie für `games-kniffel`)*
- `tests/run_tests.php` *(Plugin-Anzahl 23→24 + neuer End-to-End-Test Nr. 180)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** Alle neuen/geänderten PHP-Dateien lokal (PHP 8.5.13) & live (PHP 8.5.14) fehlerfrei (`0` Fehler).
- **Testsuite:** **180/180 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (254 Dateien, 839,3 KB) · `MyNextCMS-1.0.0.zip` (362 Dateien, 2.826,6 KB) · `MyNextCMS-Addon-games-kniffel-1.0.0.zip` (5 Dateien, 25,6 KB) + alle übrigen 23 Addon-ZIPs (**24 Addon-ZIPs gesamt**).
- **Live-Deploy (`http://mynextcms.de/`):** AddOn #24 aktiviert, Original-Konfiguration (`game_more_kniffel=900`, `pl1..pl10=10..1`), **16.944 abgeschlossene Spiele** (Rekord: `paulbacke` 745 Pkt., 0 abgebrochene Leereinträge) + **6 historische Kommentare** migriert sowie linke Navbox **`Spiele`** direkt unter *Geburtstage* aktiviert (`LIVE_KNIFFEL_SYNC=OK`).
- **Admin-Schnelllink „Konfiguration“ im Frontend-Kniffel (`plugins/games-kniffel/KniffelRenderer.php`):** Benutzer mit `plugin.games_kniffel`-Recht sehen jetzt rechts in der Kniffel-Tab-Leiste direkt den Button `Konfiguration` (`admin/index.php?route=kniffel-admin`, `180/180` Tests, live deployed).
- **1:1 Kniffel-Lobby-Übersicht nach Screenshot `14-09-59` (`plugins/games-kniffel/{KniffelService,KniffelRenderer,Plugin}.php`):** `?route=kniffel` startet jetzt direkt auf der vertrauten Lobby-Übersicht mit Breadcrumb, grünem Clean-Room-SVG-Titelbanner (Würfelbecher + 2 Würfel), persönlichem Tagesstatus (`Deine bisherige Anzahl an Spielen des heutigen Tages`, Bonuslimit `900`, `Gesamtanzahl an heutigen Spielen`, `Anzahl an Spielern im Moment`) sowie dem 2×4-Kachel-Menü (*Zum Spiel*, *Deine Spiele diesen Monat* inkl. eigenem `my_month`-Filter, *Statistiken*, *Kommentare zum Spiel*, *Zur Tagesübersicht*, *Monatliche Tagessieger*, *Spielregeln*, *Zur Konfiguration* für Admins; `180/180` Tests, live deployed).
- **1:1 Eigenständiges Kniffel-Popup-Fenster nach Screenshot `14-17-15` (`plugins/games-kniffel/{KniffelRenderer,Plugin}.php`):** Neue Standalone-Route `?route=kniffel-popup` (öffnet per `window.open` aus Lobby, Tab-Leiste & linker `Spiele`-Navbox) im exakten 1:1-Look: dunkelgrüner Kopfbalken (`KNIFFEL`, `Spiele: X/∞`, `Würfe`, `↻ Neues Spiel`, Ton-Button), dunkelgrüne Filz-Würfelablage mit 5 weißen 3D-SVG-Würfeln + großem goldgelbem Pill-Button `3 / Würfeln` (inkl. Leertaste), 2-Spalten-Spielzettel (*Linker Bereich* mit Würfel-Icons 1–6 & `0/63` / `35 bei 63+`, *Rechter Bereich* mit `Kniffel Bonus max 900`), dunkelgrüner Fußbalken `Gesamtergebnis` + rechte Live-Seitenleiste (`Aktualisieren`, `Anzahl an Spielern`, `Ergebnisse von heute`); komplett AJAX-gestützt über `?route=kniffel-api` (`roll`, `score`, `new_game`, `sidebar`), `180/180` Tests, live deployed (`POPUP_200=True POPUP_1TO1=True`).
- **1:1 Kniffel-Konfigurationsseite im Frontend nach Screenshot `14-20-58` (`plugins/games-kniffel/{KniffelService,KniffelRenderer,KniffelAdminRenderer,Plugin}.php`):** `?route=kniffel&tab=config` zeigt alle 8 Original-Zeilen (*Status* gesperrt/offen, *Template Spielblatt* Modern/Klassisch/Dunkel, *Eintragsbestätigung* Abfragefenster vs. Nur Buttons, *Anzahl an Spielen pro Tag*, *Zusätzliche Kniffel* 0–900, *Status zum Spielen*, *Status zum Konfigurieren*, *Tagespunkte der ersten zehn* im 3-Spalten-Raster + hellgrüne Fußleiste `Abbrechen` / `Änderungen speichern`), live wirksam im Popup & synchron mit ACP (`180/180` Tests, live deployed).
- **1:1 Spielfeld-Feinschliff nach Screenshot `14-17-15` (`plugins/games-kniffel/KniffelRenderer.php`):** Höhenausgleich Linker vs. Rechter Bereich (`mnc-kp-padrow`), bündige Seitenleiste (`align-items: stretch`), einheitliche grüngraue Elfenbein-Würfel mit durchgängig dunklen Augen (`renderPopupDieSvg`), Display-Typografie (`KNIFFEL` / `Linker Bereich` / `Rechter Bereich` / `Gesamtergebnis`), SVG-Lautsprecher-Icon sowie eigenes animiertes Bestätigungs-Modal (`#kpModalBg`) bei `Eintragsbestätigung: Abfragefenster - animiert` (`180/180` Tests, live verifiziert `POPUP_11_200=True PADROW=True MODAL=True STRETCH=True`).
- **1:1 Spielfeld-Vollparität inkl. exakter Maße, Schriften, 360°-Würfelrotation & Original-MP3-Sounds nach Screenshots `142811.png`, `143358.png`, `144211.png`, `145736.png` & `150643.png` (`plugins/games-kniffel/{KniffelService,KniffelRenderer,Plugin}.php`):** Exakte unskalierte 1:1-Spielfeldmaße (`640px` Spielfeld + `245px` Sidebar im weißen Hauptfeld mit grüner Top-Linie, `38px` Tabellenzeilen, `29px` Wertungsbuttons, `35px` Topbar-Buttons, `52×52px` Würfel mit `18px` Abstand & 45°-Gold-HOLD), originale Font-Stacks (`Exo 2` / `Bebas Neue` / `Rajdhani`, 0 CDNs), 360°-Tumble-Rotation + 13-stufig ausrollende Würfel-Animation (`mncKpTumble` + `runRollAnim`), lokale MP3-Sound-Engine mit `WebAudio GainNode(2.1)` + `DynamicsCompressor` (`uploads/kniffel-sounds/{click,move,dice,nopoints,kniffel,applause}.mp3` live migriert, 0 Fremd-MP3s im Release-ZIP, inkl. Clean-Room WebAudio-Fallback), rote `0`-Ergebnis-Badges, Game-Over- & Neues-Spiel-Modals sowie `startFreshGame()` bei jedem Öffnen/Seite-Neu-Laden mit sofortiger `Spiele: X/∞`-Zählung (`180/180` Tests inkl. `180.4a1b`, live verifiziert `REMOTE_LINT_FINAL=OK HTTP=200 NOSCALE=True ROW38=True MODAL=True`).
- **Exakte Pixel-Vermessung & 1:1-Spielfeld-Feinabgleich nach Side-by-Side-Screenshot `Screenshot 2026-12-29 152313.png` (`plugins/games-kniffel/KniffelRenderer.php`):** Per GD-Pixelanalyse bei exakt `1,500×` DPI-Skalierung jedes einzelne Feld, jeden Button & die Seitenleiste ohne Schätzen ausgemessen und umgesetzt: Grid `632px` Spielfeld + `15px` Abstand + `238px` Seitenleiste (`min-height: 571px`, `8px` Innenrand, `32px` *Aktualisieren*, `25px` Header mit zentriertem *Ergebnisse von heute*), Topbar `48px` hoch mit kompakten `24px`-Status-Pills (`Spiele:`/`Würfe:`), `140×36px` *Neues Spiel*, `32×36px` Ton-Button & fixiertem `18px`-Markenwürfel (`flex-shrink: 0`), Würfelfilz `85px` hoch mit `50×50px`-Würfeln (`18px` Abstand) & `117×55px` *Würfeln*-Button, `35px`-Kartenköpfe + feste `<colgroup>`-Spaltenbreiten (`113/70/113px` links, `130/59/107px` rechts), alle 13 Spielfeldzeilen exakt `45px` hoch mit **`36px`-Wertungsbuttons** (`99×36px` links, `93×36px` rechts, klar lesbarer `—`-Indikator), reinweiße `33px`-Summenzeilen (`Bonus`, `Kniffel Bonus`, `Gesamt`) sowie `48px`-Gesamtergebnis-Balken (`180/180` Tests, `0` Warnungen, Komplett-ZIP `2.845,1 KB`, `MyNextCMS-Addon-games-kniffel-1.0.0.zip` `44,1 KB`, live deployed & `REMOTE_LINT_152313=OK`).
- **1:1 „Kniffel - Spiel speichern“-Ergebnisblatt im Popup nach Screenshot `16-03-53` (`plugins/games-kniffel/{KniffelService,KniffelRenderer,Plugin}.php`, `tests/run_tests.php`):** Nach dem 13. Feld wechselt der linke Bereich im Popup-Fenster jetzt direkt in das exakte 1:1-Ergebnisblatt (`{SiteName} » Spiele » Kniffel - Spiel speichern`, *Hallo {User}*, *Dein Spiel wurde erfolgreich gespeichert. Hier noch einmal das erzielte Ergebnis*, Kopfzeile mit `Start`, `Ende` & serverseitig neu mitgezählter Spalte `rolls_total` [`Versuche: X`, automatisches Schema-Upgrade SQLite + MySQL], 4-Spalten-Ergebnistabelle `426px` mit 3er-Würfelgruppen `[1][1][1]`..`[6][6][6]` links + allen 13 Feldern, `Summe oben` / `Bonus oben` / `Gesamt oben` / `Krempel` / `Bonus Kniffel` / `Summe unten`, unterstrichenem **`Endergebnis`** sowie den Buttons **`↻ Neues Spiel`** & **`Fenster schließen`** bei gleichzeitig aktualisierter rechter Seitenleiste; auch direkt per `?route=kniffel-popup&saved=ID` aufrufbar; `180/180` Tests inkl. `180.3d`/`180.3e`, `0` Warnungen, Komplett-ZIP `2.847,2 KB`, `MyNextCMS-Addon-games-kniffel-1.0.0.zip` `46,3 KB`, live deployed & verifiziert).


---

## Schritt 297 – 2026-12-29

### Ziel
**Extras 5/5 (Abschluss aller 5 Extra-Pakete!):** 100 % eigenständiges Clean-Room-AddOn **#25 `extended-status` v2.0.0 („Erweiterte Status-Navbox 2.0“)** – 0 Core-Patches, klappbare Status- & Statistik-Seitenbox mit allen 5 Akkordeon-Sektionen, eigenständiger Statistik-Detailseite (`?route=status-details`) & 2-Tab-ACP unter `Statistiken → Erweiterte Status-Box`.

### Architektur- & Umsetzungsentscheidungen
1. **Daten- & Statistik-Service (`StatusService.php`):**
   - Dynamische Gruppierung aller aktuell eingeloggten Benutzer nach CMS-Rollen (`mnc_roles` absteigend nach `level`: *Haupt-Admin Online*, *Admin Online*, *Super-Mod Online*, *Moderator Online*, *VIP Online*, *Member Online*, *Junior Mitglied Online*, *User Online*) + DSGVO-konforme Gast-Zählung (`mnc_sessions`, ohne Klartext-IP) unter Respektierung von Ghost-Usern.
   - `Zuletzt Online`: gruppiert nach *Heute DD.MM.YYYY* / *Gestern DD.MM.YYYY* (konfigurierbar 1–7 Tage, Uhrzeit `HH:MM` + Benutzername in Zonen-Statusfarbe).
   - `Besucher` & `Seitenzugriffe`: aggregiert aus `mnc_stats_daily` inkl. Tages-Rekord (+ Rekord-Datum), konfigurierbarer historischer Basis-Offsets (`offset_visitors`, `offset_pageviews`, `base_record_visitors`) für nahtlose Community-Migrationen, `Alle User`, `Neuster User`, `Neuster Member` (≥ `member`-Level) & `Online seit`-Datum.
   - `Content-Stats`: gebündelte Live-Abfragen über Forum (*Themen, Beiträge, Aufrufe ges.*), Artikel, News, Links (*Klicks*), Downloads (*Geladen*), Gästebuch (*Einträge*) sowie automatisch erkannte optionale AddOn-Tabellen (*Videos* aus `plug_videos`, *Bildergalerie* aus `gallery_images`, *Spiele/Kniffel* aus `plug_kniffel_games`).
2. **Klappbare Navbox, Detailseite & 2-Tab-ACP (`StatusRenderer.php`, `Plugin.php`):**
   - Widget `extended_status_box` mit eigenem `+`/`−`-Akkordeon-JS/CSS (0 Fremdgrafiken, 0 CDNs, kompatibel mit allen Hell-/Dunkel-Themes über `--mnc-*`-Variablen).
   - Eigenständige Detailseite `?route=status-details` (erreichbar über `Details: anzeigen`): 6 KPI-Kacheln inkl. Laufzeit in Tagen, 14-Tage-Besucherverlauf als reines CSS-Balkendiagramm, Content-Stats-Karten sowie Online- & Zuletzt-Online-Übersicht.
   - 2-Tab-ACP unter `Statistiken → Erweiterte Status-Box` (*1. Einstellungen & Sektionen* inkl. Sichtbarkeit & Startzustand je Sektion, Basis-Offsets & 1-Klick-Button „Als aktive Status-Navbox übernehmen“ + *2. Live-Vorschau*).

### Erstellte / geänderte Dateien (6 Dateien)
- `upload_files/plugins/extended-status/plugin.json` *(neu)*
- `upload_files/plugins/extended-status/StatusService.php` *(neu)*
- `upload_files/plugins/extended-status/StatusRenderer.php` *(neu)*
- `upload_files/plugins/extended-status/Plugin.php` *(neu)*
- `upload_files/app/Admin/PluginsController.php` *(AddOn-Kategorie `'extended-status' => 'Layout / UI'`)*
- `tests/run_tests.php` *(Plugin-Anzahl 24→25 + neuer End-to-End-Test Nr. 181)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** Alle neuen/geänderten PHP-Dateien lokal (PHP 8.5.13) & live (PHP 8.5.14) fehlerfrei (**263/263** PHP-Dateien in `upload_files/`).
- **Testsuite:** **181/181 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (254 Dateien, 839,3 KB) · `MyNextCMS-1.0.0.zip` (366 Dateien, 2.862,1 KB) · `MyNextCMS-Addon-extended-status-1.0.0.zip` (4 Dateien, 14,6 KB) + alle übrigen 24 Addon-ZIPs (**25 Addon-ZIPs gesamt**).
- **Live-Deploy (`http://mynextcms.de/`):** AddOn #25 live installiert, aktiviert, bestehende `Status`-Navbox nahtlos auf `extended_status_box` umgestellt, historische Basis-Zähler (`Online seit: 25.04.2008`, Besucher-Offset `2.984.583`, Seitenzugriffe-Offset `51.798.430`, Rekord `20.562`) eingetragen & per HTTP verifiziert (`HOME=200 ES_BOX=True NOW_ON=True LAST_ON=True PV=True CS=True SINCE=True`, `DETAILS=200 CHART=True`).
- **Grundpaket- & AddOn-Farbpreset-Fix im Forum & Status-Navbox nach Screenshot `16-36-40` (`themes/default/theme.css`, `assets/css/base.css`, `plugins/extended-status/StatusRenderer.php`):** Alle bisher im `default`-Farbdesign-Umschalter (*Orange*, *Blau*, *Rot*, *Violett*, *Braun*, *Sand*, *Silber*, *Schwarz* usw.) grün verbliebenen Themenansicht-Balken & unteren Buttons (`.mnc-f3-prevnext`, `.mnc-f3-topic-subbar`, `.mnc-f3-addpoll` / `.mnc-f3-addpoll-bar`, `.mnc-f3-posts-head`, `.mnc-f3-board-bar` inkl. `+ Neues Thema` / `✓ Antworten` / `Los`, `.mnc-f3-act-pill`, `.mnc-f3-head-pill`, `.mnc-f3-act-silver.is-postnr`, `.mnc-f3-post-topbar`, `.mnc-f3-post-foot`, `.mnc-f3-footstats`, `.mnc-f3-chip-poll`) sowie die neue `Status`-Navbox & Detailseite (`.mnc-es-*`, `.mnc-esd-*`) vollständig an `--mnc-tint-*` / `--mnc-btn-*` gekoppelt + 3 verwaiste CSS-Zeilen in `base.css` bereinigt (`181/181` Tests, `0` Warnungen, `Core.zip` `839,5 KB` / Komplett-ZIP `2.862,4 KB`, live deployed & verifiziert).
- **Kompletter Farbpreset-Abgleich über Laufband, BBCode-Editor, Forum-Formulare & alle rechten Navboxen nach Screenshot `16-41-46` (`themes/default/theme.css`, `themes/default/views/forum/search.php`, `app/Services/WidgetRenderer.php`, `plugins/site-ticker/Plugin.php`, `plugins/ts3-discord-viewer/Plugin.php`, `plugins/calendar/Plugin.php`, `plugins/clan-wars-treasury/WarTreasuryService.php`, `plugins/clan-tournaments/TournamentFrontendRenderer.php`):** Laufband-Hintergrund, Akzentrand & Lauftext (inkl. Überschreibung harter Inline-Grünfarben in `default`-Presets, während `mynextgaming` unberührt bleibt), kompletter BBCode-Editor (`.mnc-ed-*` Toolbar, Textfeld, aktiver `Smilies`-Tab, Panel & Rahmen) sowie alle Forum-Compose-/Antwort-/Umfrage-/Such-Ansichten, `Abstimmen`-Button in der Abstimmungen-Navbox, komplette `TS Viewer`-Navbox & Detailseite (`.mnc-ts3-nb-*` & `.mnc-ts3-*`), `Kalender` Heute-Rahmen, `Wars`-Navbox-Karten & `Turnier`-Navbox-Karten inkl. neuer **`2px`-Akzentlinie am oberen Kartenrand** (analog zur `Wars`-Navbox) vollständig an die aktiven `--mnc-tint-*` / `--mnc-hero-grad` / `--mnc-btn-*` Variablen gebunden (`181/181` Tests, `0` Warnungen, `Core.zip` `839,9 KB` / Komplett-ZIP `2.863,2 KB`, live deployed & verifiziert).
- **Nachbesserung `Aktive Benutzer in diesem Thema`, `Baumstruktur` & Fußleiste nach Screenshot `16-52-29` (`themes/default/theme.css`):** `.mnc-f3-active-users`, `.mnc-f3-active-label`, `.mnc-f3-topic-footbar` und `.mnc-f3-tree-table` (inkl. Hover/Auswahl/Zweig) an `--mnc-tint-soft` / `--mnc-tint-border` / `--mnc-tint-hover` gekoppelt, Release-Pakete neu gebaut & live verifiziert.


---

## Schritt 298 – 2026-12-29

### Ziel
Eigenes Clean-Room-Marken-**Favicon** für MyNextCMS (`favicon.svg` + Multi-Size `favicon.ico`) inklusive zentralem Favicon-Service (`app/Services/Favicon.php`), automatischer `<link rel="icon">`-Einbindung in allen Frontend-Themes, ACP & Kniffel-Popup sowie komfortablem, sicherem **Favicon-Upload im ACP** (mit 16×16-Tab-Vorschau & 32×32-Vorschau).

### Architektur- & Umsetzungsentscheidungen
1. **Clean-Room-Standard-Favicon (`assets/icons/favicon.svg`, `favicon.ico`):**
   - Gestochen scharfes Vektor-Favicon (`64×64` viewBox, abgerundete smaragdgrüne Kachel `#2ea84d → #0f471e` mit weißem **`M`**-Monogramm & hellem Mint-Akzent) plus echte Multi-Size-ICO-Datei (`16×16` & `32×32` PNG-Frames, `2.127 Bytes`) direkt im Webroot `upload_files/favicon.ico` (0 404-Fehler bei direktem `/favicon.ico`-Abruf).
2. **Zentraler Service (`app/Services/Favicon.php`):**
   - `Favicon::renderHeadTags()`: gibt bei leerem `meta_favicon` automatisch SVG + ICO + Shortcut-Icon inkl. Cache-Busting (`?v=mtime`) aus; bei eigenem Favicon passendes MIME-Type-Attribut + `apple-touch-icon` (bei PNG/JPG/WebP).
   - `Favicon::handleUpload()`: PNG/JPG/WebP werden per GD sicher auf `64×64 px` re-encodet; `.ico`-Uploads durchlaufen strenge Magic-Byte-Prüfung (`\x00\x00\x01\x00`), PHP/Script-Schutz und 256-KB-Limit.
3. **ACP-Integration (`ConfigController.php`, `config/general.php`, `config/section.php`):**
   - Live-Browser-Tab-Vorschau (`16×16`) + `32×32`-Vorschau, direkter Datei-Upload (`favicon_file`) & 1-Klick-Zurücksetzen auf das MyNextCMS-Standard-Favicon sowohl unter **Konfiguration → Stammdaten** als auch unter **Konfiguration → Meta-Angaben**.

### Erstellte / geänderte Dateien (11 Dateien)
- `upload_files/assets/icons/favicon.svg` *(neu)*
- `upload_files/favicon.ico` *(neu, Multi-Size 16×16 + 32×32)*
- `upload_files/app/Services/Favicon.php` *(neu)*
- `upload_files/themes/default/views/layout.php`
- `upload_files/themes/mynextgaming/views/layout.php`
- `upload_files/app/Admin/views/layout.php`
- `upload_files/plugins/games-kniffel/KniffelRenderer.php`
- `upload_files/app/Admin/ConfigController.php`
- `upload_files/app/Admin/views/config/general.php`
- `upload_files/app/Admin/views/config/section.php`
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 182)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** Alle 8 geänderten/neuen PHP-Dateien lokal (PHP 8.5.13) & live (PHP 8.5.14) fehlerfrei (**264/264** PHP-Dateien in `upload_files/`).
- **Testsuite:** **182/182 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (257 Dateien, 845,8 KB) · `MyNextCMS-1.0.0.zip` (369 Dateien, 2.869,1 KB).
- **Live-Deploy (`http://mynextcms.de/`):** Alle 10 Dateien ausgerollt, `REMOTE_LINT_FAVICON=OK`, `favicon.ico` (`HTTP=200`), `assets/icons/favicon.svg` (`HTTP=200`) & `<link rel="icon">` im Frontend live verifiziert.



---

## Schritt 299 – 2026-12-29

### Ziel
Vollständige **ACP-Farbpreset-Synchronisation** über das gesamte Admin-Control-Panel (Stylesheet `acp.css`, alle Core-ACP-Views & alle 15 Plugin-Admin-Ansichten), damit beim Umschalten des Farbdesigns (z. B. *Violett*, *Blau*, *Rot*, *Orange*, *Pink*, *Braun*, *Sand*, *Silber*, *Schwarz*, *Petrol*) keinerlei hartkodierte grüne Felder, Buttons, Balken, Tabs, Tabellenköpfe oder Fußleisten mehr stehen bleiben.

### Architektur- & Umsetzungsentscheidungen
1. **Globale Theme-Variablen-Aliase auf `body.mnc-acp-body` (`assets/css/acp.css`):**
   - Neben `--mnc-primary` werden nun auch `--mnc-bg`, `--mnc-surface`, `--mnc-surface-alt`, `--mnc-surface-2`, `--mnc-bar-bg`, `--mnc-header-bg`, `--mnc-btn-grad`, `--mnc-primary-dark`, `--mnc-accent` (`var(--mnc-acp-head-line)`), `--mnc-tint-*` und `--mnc-text` dynamisch auf die aktiven `--mnc-acp-*`-Preset-Variablen gemappt. Damit übernehmen auch alle bereits variablenbasierten AddOn-ACPs (`gallery`, `user-awards`, `usermap-osm`, `video-library`, `donation-bar`) sofort das gewählte ACP-Farbpreset statt auf grüne Fallbacks zurückzufallen.
2. **Bereinigung aller verbliebenen hartkodierten Grüntöne in `acp.css` & `base.css`:**
   - Alle noch grünen ACP-Komponenten (Sidebar-Rahmen/Trennlinien, Fokus-Ringe, Zahlenfelder & Einheiten-Badges, Kippschalter-Fokus, Schnellfinder, Edit-Formulare/Dropzones/Listboxen, Kategorie-Icon-Auswahl, Filterleisten, Forenränge, Dashboard, Abstimmungen, Navboxen-Steuerkreuz inkl. aktiver Auswahl `#1f7a31`, Benutzergruppen-Blöcke, Benutzer-DB-Säubern inkl. `.mnc-uc-mailfoot`/`.mnc-uc-cancel-btn`, Infomailer, Werbung, Kommentare-Zitate, Datenbank-Wartung, Grafikarchiv, Designs-TOC, Vorlagen-Vorschau, Gästebuch-Filter/Antwortbox, Systeminfo, Konfig-5-Spalten-Menü & 3D-Icon-Hover) vollständig an `--mnc-acp-*` gekoppelt.
   - Zusätzlich in `assets/css/base.css` den verbliebenen grünen Board-Bar-Button (`.mnc-f3-board-bar .mnc-btn:not(.mnc-f3-newtopic-pill)`) auf `var(--mnc-btn-grad)` / `var(--mnc-tint-accent)` umgestellt.
   - Rein semantische Status-Ampelfarben (z. B. `OK`/`Aktiv` grün vs. `Fehler`/`Inaktiv` rot) bleiben bewusst unverändert.
3. **14 Core-ACP-Views & 15 Plugin-Admin-Renderer/Plugins vollständig umgestellt:**
   - Sämtliche eigenen `<style>`-Blöcke und Inline-Styles in den Plugin-ACPs (`birthday-bots`, `clan-squads`, `clan-tournaments`, `clan-wars-treasury`, `dropdown-menu`, `dynsig`, `extended-status`, `forum-fusion-split`, `forum-thanks`, `games-kniffel`, `popup-generator`, `site-ticker`, `teaser-slider`, `ts3-discord-viewer`, `video-library`) sowie den 14 Core-ACP-Views auf `var(--mnc-acp-*)` umgestellt.

### Erstellte / geänderte Dateien (32 Dateien)
- `upload_files/assets/css/acp.css`
- `upload_files/assets/css/base.css`
- `upload_files/app/Admin/views/community/polls.php`
- `upload_files/app/Admin/views/config/maintenance.php`
- `upload_files/app/Admin/views/config/modules.php`
- `upload_files/app/Admin/views/config/section.php`
- `upload_files/app/Admin/views/content/categories.php`
- `upload_files/app/Admin/views/content/edit.php`
- `upload_files/app/Admin/views/content/index.php`
- `upload_files/app/Admin/views/faq/index.php`
- `upload_files/app/Admin/views/forum/boards.php`
- `upload_files/app/Admin/views/misc/banners.php`
- `upload_files/app/Admin/views/misc/infomailer.php`
- `upload_files/app/Admin/views/navigation/menus.php`
- `upload_files/app/Admin/views/plugins/index.php`
- `upload_files/app/Admin/views/users/cleanup.php`
- `upload_files/plugins/birthday-bots/BotAdminRenderer.php`
- `upload_files/plugins/clan-squads/SquadAdminRenderer.php`
- `upload_files/plugins/clan-tournaments/TournamentAdminRenderer.php`
- `upload_files/plugins/clan-wars-treasury/WarAdminRenderer.php`
- `upload_files/plugins/dropdown-menu/Plugin.php`
- `upload_files/plugins/dynsig/DynSigAdminRenderer.php`
- `upload_files/plugins/extended-status/StatusRenderer.php`
- `upload_files/plugins/forum-fusion-split/Plugin.php`
- `upload_files/plugins/forum-thanks/Plugin.php`
- `upload_files/plugins/games-kniffel/KniffelAdminRenderer.php`
- `upload_files/plugins/popup-generator/PopupAdminRenderer.php`
- `upload_files/plugins/site-ticker/Plugin.php`
- `upload_files/plugins/teaser-slider/TeaserAdminRenderer.php`
- `upload_files/plugins/ts3-discord-viewer/Ts3AdminRenderer.php`
- `upload_files/plugins/video-library/VideoAdminRenderer.php`
- `tests/run_tests.php` *(neuer End-to-End-Test Nr. 183)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** Alle 29 geänderten PHP-Dateien lokal (PHP 8.5.13) & live (PHP 8.5.14) fehlerfrei (**264/264** PHP-Dateien in `upload_files/`).
- **Testsuite:** **183/183 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (257 Dateien, 845,6 KB) · `MyNextCMS-1.0.0.zip` (369 Dateien, 2.870,6 KB) · alle 25 Addon-ZIPs + 1 Varianten-ZIP neu gebaut.
- **Live-Deploy (`http://mynextcms.de/`):** Alle 31 Dateien ausgerollt, Remote-PHP-8.5-Lint & Live-HTTP-Check (`acp.css`, `base.css`, Startseite) bestanden.
- **Nachtrag AddOn-Services im ACP (`plugins/donation-bar/DonationService.php`, `plugins/gameserver-control/GameserverService.php`, `plugins/clan-squads/SquadService.php`, `plugins/clan-wars-treasury/WarTreasuryService.php`, `plugins/games-kniffel/KniffelAdminRenderer.php`):** Auch die 4 verbliebenen Service-Stylesheets (`DonationService::acpCss()` & `sharedCss()`, `GameserverService::sharedCss()`, `SquadService::sharedCss()`, `WarTreasuryService::sharedCss()`) inkl. aller `.mnc-da-*`, `.mnc-don-*`, `.mnc-gsv-*`, `.mnc-gctrl-*`, `.mnc-sq-*` und `.mnc-wt-*` Köpfe, Tabs, Pills, Kartenränder, Fortschrittsbalken, Submit-Leisten und Buttons vollständig auf `--mnc-acp-*` / `--mnc-header-bg` / `--mnc-btn-grad` / `--mnc-tint-*` umgestellt. Test #183 erweitert (`183/183`, `0` Warnungen), Release-ZIPs (`MyNextCMS-1.0.0.zip`: `2.871,2 KB`) neu gebaut & live auf `http://mynextcms.de/` ausgerollt.
- **Nachtrag nach Screenshot `17-29-52` (`assets/css/acp.css`, `plugins/gameserver-control/GameserverService.php`, `plugins/gameserver-control/GameserverAdminRenderer.php`):** CSS-Kaskadenfehler behoben, bei dem `.mnc-acp-body .mnc-btn` den roten Hintergrund regulärer `.mnc-btn-danger`-Buttons (z. B. `Löschen` in Tabellen außerhalb von Footbars) überschrieb (`color: #fff` auf hellem Hintergrund) – `.mnc-acp-body .mnc-btn-danger` & `:hover` mit rotem Verlauf & weißer Schrift ergänzt; im Gameserver-Viewer neue Preset-Pill `.mnc-gsv-pill.is-accent` eingeführt und Spiel-/Protokoll-/Modul-Badges (`Call of Duty`, `Gamespy v3`, `A2S`, `Quake 3`, `Custom`, `9 / 9 Module aktiv`) von grünem `.is-ok` auf `.is-accent` umgestellt (nur echte Status-Ampeln wie `Online`/`Aktiv` bleiben semantisch grün/rot).


---

## Schritt 300 – 2026-12-29

### Ziel
1:1-Anpassung der ACP-Maske **„Neues Turnier erstellen“** im AddOn #16 (`clan-tournaments`) an das kompakte 5-Zeilen-Format (ohne `Turniertitel *` im 1. Schritt, mit rotem Warnhinweis im Kopfbalken, dynamischer Kapazitätsanzeige und zentrierten `erstellen`/`abbruch`-Buttons in der jeweiligen ACP-Preset-Farbe).

### Architektur- & Umsetzungsentscheidungen
- **Kopfbalken (`mnc-ta-head is-center is-stack`):** Zentrierter Titel `Neues Turnier erstellen` mit darunterliegendem roten Warnhinweis `Diese Angaben können später nicht mehr geändert werden!`.
- **Kompakte 5-Zeilen-Tabelle (`mnc-ta-wiz-tbl`):**
  1. `Mit oder ohne Vorrunde` (`Direkt KO System` / `Mit Vorrunde (Gruppen A–H)`)
  2. `Teams oder Einzelspieler` (`Team` / `Einzelspieler`)
  3. `Mit oder ohne Achtelfinale (Max. 16 Teams)` – die Kapazitätsangabe (`Max. 8 / 16 / 32 Teams` bzw. `Spieler`) aktualisiert sich live per Inline-JS je nach Kombination der 3 Dropdowns.
  4. `Standard-Location / Server (optional)` inkl. Unterzeile `Wird automatisch in alle Spiele voreingetragen (leer lassen = keine Vorbelegung).`
  5. `Standard-Map / Arena (optional)` inkl. Unterzeile `Wird automatisch in alle Spiele voreingetragen (leer lassen = keine Vorbelegung).`
- **Fußleiste (`mnc-ta-wiz-foot`):** Zentrierte preset-farbige Buttons `erstellen` und `abbruch` (über `--mnc-acp-btn-top`/`--mnc-acp-btn-bot`). Der Turniername wird anschließend direkt in der Bearbeitungsmaske vergeben (`create_wizard` legt das Turnier weiterhin abwärtskompatibel mit Fallback-Titel `Neues Turnier` an und leitet direkt in `edit=<ID>` weiter).

### Geänderte Dateien (1 Datei)
- `upload_files/plugins/clan-tournaments/TournamentAdminRenderer.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** Lokal (PHP 8.5.13) & live (PHP 8.5.14) fehlerfrei (`No syntax errors detected`).
- **Testsuite:** **183/183 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (257 Dateien, 845,7 KB) · `MyNextCMS-1.0.0.zip` (369 Dateien, 2.871,6 KB) · `MyNextCMS-Addon-clan-tournaments-1.0.0.zip` (5 Dateien, 102,4 KB).
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_300=OK`, `ASKPASS_DELETED=OK`.


---

## Schritt 301 – 2026-12-29

### Ziel
Entfernung des dicken Standard-Browser-Rahmens (`2px inset`) bei Eingabefeldern (z. B. `input[type="email"]`, `password`, `search`, `tel`, `date`, `time`) im gesamten ACP und Vereinheitlichung auf feine, abgerundete `1px solid var(--mnc-acp-border)`-Rahmen (`border-radius: 6px`) in der aktiven ACP-Preset-Farbe.

### Architektur- & Umsetzungsentscheidungen
- **Vollständige Input-Typ-Abdeckung in `upload_files/assets/css/acp.css`:**
  - `.mnc-edit-ctrl` um die fehlenden Feldtypen `email`, `password`, `search`, `tel`, `date`, `time` sowie einen sauberen `:focus`-Zustand ergänzt (löste u. a. den dicken Rahmen bei *E-Mail-Adresse der Webseite*, *SMTP-Passwort* usw. aus).
  - `.mnc-cfg-ctrl`, `.mnc-acp-body .mnc-field`, `.mnc-edit-ctrl-compact`, `.mnc-filter-bar` und `.mnc-unit-field` einheitlich auf alle modernen Input-Typen und `border-radius: 6px` umgestellt.
  - **ACP-weiter `:where(.mnc-acp-body)`-Basisstil (Spezifität 0):** Jedes textähnliche `<input>`, `<select>` und `<textarea>` im gesamten ACP (Core & alle 25 AddOns) erhält automatisch `border: 1px solid var(--mnc-acp-border); border-radius: 6px; padding: 0.34rem 0.54rem; background: #ffffff;` und weichen Preset-Fokus, ohne Spezialfelder (`.mnc-unit-field input[type="number"]`, Plugin-Sonderklassen, Checkboxen, Radios, Buttons oder Farbwähler) zu überschreiben.

### Geänderte Dateien (1 Datei)
- `upload_files/assets/css/acp.css`

### Verifikation & Live-Deploy
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_301=OK`, `ACP_CSS_HTTP=200` (`HAS_INPUT_FIX=True`), `ASKPASS_DELETED=OK`.
- **Testsuite:** **183/183 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (257 Dateien, 846,0 KB) · `MyNextCMS-1.0.0.zip` (369 Dateien, 2.871,9 KB).


---

## Schritt 302 – 2026-12-29

### Ziel
Vollständige Farbpreset-Bindung des **BBCode-Editors (`.mnc-ed-*`) im gesamten ACP** (Inhalte verfassen/bearbeiten, FAQ, Newsletter/Infomailer, Benutzer-/Gästebuch-/Plugin-Textfelder), damit Toolbar-Kopf, Smilies-Tab-Leiste, Smilies-Panel, Rahmen und Hover-Zustände im ACP nicht mehr im hellgrünen Basisstil aus `base.css` stehen bleiben.

### Architektur- & Umsetzungsentscheidungen
- In `upload_files/assets/css/acp.css` den vollständigen `body.mnc-acp-body .mnc-ed-*`-Override-Block ergänzt (analog zu `body.mnc-classic-body` im Frontend): `.mnc-ed-shell`, `.mnc-ed-head`, `.mnc-ed-row-media`, `.mnc-ed-btn`/`.mnc-ed-media-btn`/`.mnc-ed-select`/`.mnc-ed-swatches`, `.mnc-ed-smilies-panel`, `.mnc-ed-smilies-tabbar`, `.mnc-ed-smilies-tab` (inkl. `.is-active`-Akzentlinie), `.mnc-ed-smilies-foot` und `.mnc-ed-help-link` nutzen nun vollständig `--mnc-acp-*`.
- Auf `body.mnc-acp-body` zusätzlich `--mnc-tint-hover` und `--mnc-tint-th` auf die aktiven ACP-Preset-Variablen gemappt.

### Geänderte Dateien (1 Datei)
- `upload_files/assets/css/acp.css`

### Verifikation & Live-Deploy
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_302=OK`, `ACP_CSS_HTTP=200` (`HAS_ED_PRESET=True`), `ASKPASS_DELETED=OK`.
- **Testsuite:** **183/183 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (257 Dateien, 846,3 KB) · `MyNextCMS-1.0.0.zip` (369 Dateien, 2.872,1 KB).


---

## Schritt 303 – 2026-12-29

### Ziel
1. **Kompakte 2-zeilige BBCode-Toolbar** über allen Textfeldern (exakte Gruppen-Anordnung inkl. `X²`/`X₂`, `H1`–`H6`, Ausrichtung, `Spoiler`/`Zitat`/`Code`, 4 Bild-Buttons `[imgl]`/`[img]`/`[imgr]`/`[imglight]`, Farbwähler + 9 Farbfelder, Schriftgröße, Sonderzeichen + Hilfe sowie alle Video-/Medien-AddOn-Buttons direkt rechts auf Zeile 2 statt separater 3. Zeile).
2. **Vollständige, sofort reagierende Live-Vorschau im Vorschau-Auge & `Vorschau`-Button** (inkl. `[table]`, `[email]`/`[email=...]`, `[url]`/`www.`/relativ, benannten Farben, 3-stufiger Verschachtelung, 4 Bild-Ausrichtungen, Video-Mediathek-Tags, Smilies, Schutz gegen HTML5-`<label>`-Klickumleitung & sauberer Vorschau-Kopfzeile).
3. **`Vorschau`-Button + `Speichern`/`Zurücksetzen` in allen Kommentar- & Einreichungsformularen** (News/Artikel/Downloads/Seiten, Weblinks, Abstimmungen, Profil-Gästebuch & Inhalt einreichen).

### Geänderte Dateien (8 Dateien)
- `upload_files/assets/js/editor.js`
- `upload_files/assets/css/base.css`
- `upload_files/assets/css/acp.css`
- `upload_files/themes/default/views/content/show.php`
- `upload_files/themes/default/views/content/links.php`
- `upload_files/themes/default/views/community/polls.php`
- `upload_files/themes/default/views/profile/show.php`
- `upload_files/themes/default/views/content/submit.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** Alle 5 geänderten Views fehlerfrei (`LOCAL_PHP_LINT=OK`).
- **JS-Syntax (`node --check`):** `JS_SYNTAX=OK`.
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_303=OK`, `EDITOR_JS_HTTP=200` (`HAS_TABLE_PREV=True`), `ASKPASS_DELETED=OK`, `TAR_DELETED=OK`.
- **BBCode-Vorschau-Test (`node`):** **27/27** BBCode-Fälle bestanden (`PREVIEW_CASES_OK=27/27`).
- **Testsuite:** **183/183 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (257 Dateien, 849,0 KB) · `MyNextCMS-1.0.0.zip` (369 Dateien, 2.874,9 KB).


---

## Schritt 304 – 2026-12-29

### Ziel
Umstellung der **BBCode-Vorschau** gemäß Nutzer-Screenshot (`18-18-57`): kein Vorschau-Auge mehr in der BBCode-Toolbar, stattdessen eine eigenständige abgerundete **`Vorschau`-Karte direkt oberhalb der Kommentar-/Antwort-/Formular-Karte** (mit preset-farbigem Kopfbalken `Vorschau` & weißem Inhaltsfeld), gesteuert über den `Vorschau`-Button im Formularfuß.

### Architektur- & Umsetzungsentscheidungen
- **Toolbar bereinigt (`assets/js/editor.js`):** Das Vorschau-Auge aus Zeile 1 der BBCode-Toolbar entfernt; `.mnc-ed-preview-card` wird per `editor.js` direkt **oberhalb** der umschließenden Karte (`.mnc-cmt-write-card`, `section.mnc-f3-compose`, `section.mnc-uc-panel`) bzw. direkt oberhalb von `.mnc-ed-shell` eingefügt und beim Klick auf den `Vorschau`-Button geöffnet, live aktualisiert und per `×` oder `Zurücksetzen` geschlossen.
- **1:1 `Kommentar schreiben`-Karte (`themes/default/views/content/show.php` & `links.php`):** Kommentarformular als eigene abgerundete Karte `.mnc-cmt-write-card` (Kopfbalken `Kommentar schreiben` + `Seitenanfang ▲`, Autor-Zeile, BBCode-Editor & Fußleiste `Speichern` · `Vorschau` · `Zurücksetzen`).
- **Gästebuch & Forum-Schnellantwort vereinheitlicht (`guestbook.php`, `forum/topic.php`):** Gästebuch-Vorschau vom reinen Klartext auf echte BBCode-Vorschaukarte (`data-mnc-preview-for="mncGbBody"`) umgestellt; `Vorschau`-Button auch in der Foren-Schnellantwort ergänzt.

### Geänderte Dateien (7 Dateien)
- `upload_files/assets/js/editor.js`
- `upload_files/assets/css/base.css`
- `upload_files/assets/css/acp.css`
- `upload_files/themes/default/views/content/show.php`
- `upload_files/themes/default/views/content/links.php`
- `upload_files/themes/default/views/community/guestbook.php`
- `upload_files/themes/default/views/forum/topic.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live) + JS-Syntax (`node --check`) + 27/27 BBCode-Vorschau-Cases:** bestanden.
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_304=OK`, `EDITOR_JS_HTTP=200` (`HAS_CARD=True`, `HAS_EYE=False`), `ASKPASS_DELETED=OK`, `TAR_DELETED=OK`.
- **Testsuite:** **183/183 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (257 Dateien, 849,1 KB) · `MyNextCMS-1.0.0.zip` (369 Dateien, 2.875,0 KB).


---

## Schritt 305 – 2026-12-29

### Ziel
Exakte 1:1-Anordnung & kompakte 22×22px-Silber-Optik der **2-zeiligen BBCode-Toolbar** gemäß Nutzer-Screenshot (`18-20-53`, 100 % Clean-Room mit eigenen SVGs):
- **Zeile 1:** `B` `I` `U` `S` `x²` `x₂` `|` `H1` `H2` `H3` `H4` `H5` `H6` `|` Ausrichtung (4) · Liste · Trennlinie · Absatz (`¶`) · Zitat · Code `|` (ohne Radiergummi/Auge).
- **Zeile 2:** Link · E-Mail · Bild links (`[imgl]`) · Bild (`[img]`) · Bild rechts (`[imgr]`) · Lightbox-Bild (`[imglight]`) · Spoiler (`[spoiler]`) · Hinweis-Box (`[info]`) · Tabelle (`[table]`) `|` 3×3-Farbpaletten-Button + 9-Farben-Kapsel · `€` `©` `®` `TM` `?` (rundes Hilfe-Icon) `|` alle Video-/Medien-AddOn-Buttons direkt rechts auf Zeile 2 (ohne `Größe`-Dropdown, dadurch maximal kompakt).

### Geänderte Dateien (2 Dateien)
- `upload_files/assets/js/editor.js`
- `upload_files/assets/css/base.css`

### Verifikation & Live-Deploy
- **JS-Syntax (`node --check`) & 27/27 BBCode-Vorschau-Cases:** bestanden (`PREVIEW_CASES_OK=27/27`).
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_305=OK`, `EDITOR_JS_HTTP=200` (`HAS_COLORGRID=True`, `HAS_PARAGRAPH=True`), `ASKPASS_DELETED=OK`, `TAR_DELETED=OK`.
- **Testsuite:** **183/183 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (257 Dateien, 849,3 KB) · `MyNextCMS-1.0.0.zip` (369 Dateien, 2.875,2 KB).


---

## Schritt 306 – 2026-12-29

### Ziel
Symmetrische Ausbalancierung beider BBCode-Toolbar-Zeilen (~563 px vs. ~561 px), damit die Buttons selbst in der schmalen `646px`-Mittelspalte des 3-Spalten-Portals **garantiert auf exakt 2 Zeilen** bleiben (kein Umbruch auf eine 3. Zeile).

### Änderungen (`assets/js/editor.js`, `assets/css/base.css`)
- Sonderzeichen `€`, `©`, `®`, `TM` nach rechts in **Zeile 1** verschoben (Zeile 1: 25 Buttons = ~563 px).
- **Zeile 2** enthält nun Link, E-Mail, 4 Bild-Buttons, Spoiler, Hinweis, Tabelle `|` Farbwähler + 9 Farbfelder + `?` `|` alle 9 Video-/Medien-Buttons (~561 px) bei kompaktem `20×21px`-Raster (`2px` Gap).
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_306=OK`, `BASE_CSS_HTTP=200` (`HAS_20PX=True`), `ASKPASS_DELETED=OK`, `TAR_DELETED=OK`.
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (849,3 KB) · `MyNextCMS-1.0.0.zip` (2.875,2 KB).


---

## Schritt 307 – 2026-12-29

### Ziel
Vollflächige, gleichmäßige Verteilung beider **BBCode-Toolbar-Zeilen über 100 % der Editor-Breite** (sowohl im 3-Spalten-Portal als auch im breiten Forum/ACP).

### Änderungen (`upload_files/assets/css/base.css`)
- `.mnc-ed-row` mit `width: 100%; justify-content: space-between;` ausgestattet.
- Buttons (`.mnc-ed-btn`, `.mnc-ed-media-btn`, `.mnc-ed-colorwrap`) wachsen proportional von `20px` bis `30px` (`height: 24px`) mit, `.mnc-ed-swatches` wächst proportional von `114px` bis `190px` (inkl. flexibler Farbfelder), Trennlinien bleiben exakt `1px` und `?` kompakt rund.
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_307=OK`, `BASE_CSS_HTTP=200` (`HAS_FULLWIDTH=True`), `ASKPASS_DELETED=OK`.
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (849,4 KB) · `MyNextCMS-1.0.0.zip` (2.875,2 KB).


---

## Schritt 308 – 2026-12-29

### Ziel
Zentrierung der **Smilies-Leiste** (`.mnc-ed-smilies-grid`), Smilie-Suche (`.mnc-ed-smilie-search`) und Smilies-Fußzeile (`.mnc-ed-smilies-foot`) im BBCode-Editor.

### Geänderte Dateien (1 Datei)
- `upload_files/assets/css/base.css`

### Verifikation & Live-Deploy
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_308=OK`, `BASE_CSS_HTTP=200`, `ASKPASS_DELETED=OK`.
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (849,4 KB) · `MyNextCMS-1.0.0.zip` (2.875,2 KB).


---

## Schritt 309 – 2026-12-29

### Ziel
Umstellung des **RSS-Footer-Links** auf die 1:1-Übersichtsseite **RSS-FEEDS** (`/rss-feeds` statt rohem XML `/rss`) in beiden Themes (`default` & `mynextgaming`) sowie vollständige Farbpreset-Bindung aller RSS-Feed-Karten, Buttons und der *Soziale Netzwerke*-Karte unter allen 11 Farbdesigns.

### Architektur- & Umsetzungsentscheidungen
- **Footer- & Navigations-Defaults (`app/Models/Navigation.php`, `themes/default/views/layout.php`, `themes/mynextgaming/views/layout.php`):** Default-Footer-Link `RSS` verweist auf `index.php?route=rss&view=list`; bestehende Bottom-Widgets mit `index.php?route=rss` werden im Layout automatisch auf die Übersichtsseite geleitet (während `<link rel="alternate" type="application/rss+xml">`, `/rss` und `/rss/<feed>` weiterhin normgerechtes RSS-2.0-XML ausliefern).
- **Pretty URL `/rss-feeds` (`app/Services/UrlRewriter.php`):** `index.php?route=rss&view=list` wird sauber auf `/rss-feeds` umgeschrieben und rückaufgelöst (`/rss?view=list` bleibt ebenfalls aktiv).
- **11-Preset-Farb-Synchronisation (`assets/css/base.css`, `themes/default/theme.css`):** `.mnc-rss-card`, `.mnc-rss-btn-web`, `.mnc-rss-btn-sub` (mit `--mnc-btn-grad`), `.mnc-sm-card`, `.mnc-sm-head` (*Soziale Netzwerke*) und `.mnc-rss-social-pill` an `--mnc-tint-*` gebunden.

### Geänderte Dateien (6 Dateien)
- `upload_files/app/Models/Navigation.php`
- `upload_files/app/Services/UrlRewriter.php`
- `upload_files/themes/default/views/layout.php`
- `upload_files/themes/mynextgaming/views/layout.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/default/theme.css`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** Alle 4 geänderten PHP-Dateien fehlerfrei (`LOCAL_PHP_LINT=OK`, `REMOTE_DEPLOY_309=OK`).
- **Live-HTTP (`http://mynextcms.de/`):** `HOME_HAS_RSS_FEEDS=True`, `/rss-feeds` (`HTTP 200`, `7` Feed-Karten), `/rss/news` (`HTTP 200`, `RSS-2.0-XML`).
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (849,6 KB) · `MyNextCMS-1.0.0.zip` (2.875,5 KB).


---

## Schritt 310 – 2026-12-29

### Ziel
Direkte, formatierte **Browser-Anzeige beim Klick auf „RSS abonnieren“** (statt Datei-Download oder rohem XML-Baum) über ein eigenes Clean-Room-XSLT-Stylesheet (`assets/xsl/rss.xsl`) und `Content-Type: application/xml; charset=UTF-8` – bei 100 % normgerechter RSS-2.0-XML-Kompatibilität für alle Feedreader.

### Architektur- & Umsetzungsentscheidungen
- **Clean-Room-XSLT (`upload_files/assets/xsl/rss.xsl`):** Responsive Browser-Ansicht für jeden RSS-2.0-Feed mit Hero-Kopfzeile, Eintragszähler, 1-Klick-Button **`Feed-URL kopieren`** (Clipboard-API + Prompt-Fallback), Direktlinks **`Alle RSS-Feeds`** & **`Zur Webseite`**, Abo-Hinweisbox sowie klickbaren Beitragskarten (Titel, Datum, Kategorie, Auszug).
- **Same-Origin-sichere Einbindung (`SiteController::rss()` & `plugins/video-library/Plugin.php`):** `<?xml-stylesheet type="text/xsl" href="/assets/xsl/rss.xsl"?>` (unterordner-kompatibel via `UrlRewriter::detectBasePath()`), `Content-Type: application/xml; charset=UTF-8`, `<lastBuildDate>`, `<docs>` & `<generator>MyNextCMS 1.0</generator>`.

### Erstellte / geänderte Dateien (3 Dateien)
- `upload_files/assets/xsl/rss.xsl` *(neu)*
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/plugins/video-library/Plugin.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live) + XML-Validierung (`rss.xsl`):** fehlerfrei (`XSL_XML_VALID=True`).
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_310=OK`, `/rss/news` (`HTTP 200`, `Content-Type: application/xml; charset=UTF-8`, `HAS_XSL=True`), `/assets/xsl/rss.xsl` (`HTTP 200`), `ASKPASS_DELETED=OK`, `TAR_DELETED=OK`.
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (258 Dateien, 852,5 KB) · `MyNextCMS-1.0.0.zip` (370 Dateien, 2.878,5 KB) · `MyNextCMS-Addon-video-library-1.0.0.zip` (78,2 KB).


---

## Schritt 311 – 2026-12-29

### Ziel
1. **Video-RSS-Feed (`/rss/videos`) reparieren:** In `SiteController::rss()` fragte der Video-Feed noch `WHERE status = 'published'` ab, während `video-library` 2.0 `is_active = 1` verwendet – umgestellt auf `WHERE is_active = 1` (mit Legacy-Fallback `status = 'published'`), sodass nun alle 15 aktuellen Videos ausgeliefert werden.
2. **Dark-Slate-Optik für `assets/xsl/rss.xsl` (analog Nutzer-Screenshot `18-54-32`):** Dunkelblauer Hintergrund (`#0d1320`), warm-amberfarbene Abo-Hinweisbox oben mit orangefarbenem `Feed-URL kopieren`, `Alle RSS-Feeds` & `Zur Website`, orange `RSS 2.0`-Pill + Meta-Zeile (`Einträge`, `Aktualisiert`, Link) und dunkle Beitragskarten mit blauen `Beitrag öffnen →`-Links.

### Geänderte Dateien (2 Dateien)
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/assets/xsl/rss.xsl`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live) + XML-Validierung:** fehlerfrei (`XSL_XML_VALID=True`).
- **Live-Deploy (`http://mynextcms.de/`):** `REMOTE_DEPLOY_311=OK`, `/rss/videos` (`HTTP 200`, `15` Einträge), `XSL_DARK=True`, `ASKPASS_DELETED=OK`, `TAR_DELETED=OK`.
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (258 Dateien, 852,3 KB) · `MyNextCMS-1.0.0.zip` (370 Dateien, 2.878,3 KB).


---

## Schritt 312 – 2026-12-29

### Ziel
1:1-Anpassung der **Erweiterten Status-Navbox** (`plugins/extended-status`) gemäß Nutzer-Screenshot (`18-52-39`, 100 % Clean-Room mit eigenen SVGs & `Services\Flags`):
- Persönliche Begrüßung oben (`Hallo <Name>,` + rote Online-Dauer `<X> Min. online seit <HH:MM>` aus Session-Startzeit) und 3 zentrierte SVG-Flaggen (`GB`, `FR`, `DE`).
- Rahmenloser **„Jetzt Online (N)“**-Bereich mit rechtsbündigem User-Icon, schlichten zentrierten Rollen-Überschriften (`Haupt-Admin Online` bis `User Online` + `Gäste Online`) sowie linksbündigen Online-Benutzern inkl. kleinem PN-Icon (`index.php?route=pm-compose&to=<ID>`) und ACP-Rollen-Statusfarbe.
- Schlichte **`+`-Klappzeilen** ohne schwere Kastenrahmen (`Zuletzt Online (N)`, `Besucher`, `Seitenzugriffe`, `Content-Stats`, alle 4 standardmäßig eingeklappt `open_visitors => false`).

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/extended-status/StatusRenderer.php`
- `upload_files/plugins/extended-status/StatusService.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`LOCAL_LINT=OK`, `REMOTE_DEPLOY_312=OK`).
- **Live-HTTP (`http://mynextcms.de/`):** `HOME_HTTP=200`, `HAS_FLAGS=True`, `HAS_NOW=True`, `ASKPASS_DELETED=OK`, `TAR_DELETED=OK`.
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (852,3 KB) · `MyNextCMS-1.0.0.zip` (2.879,3 KB) · `MyNextCMS-Addon-extended-status-1.0.0.zip` (15,8 KB).


---

## Schritt 313 – 2026-12-29

### Ziel
Animiertes **Wehen im Wind** (100 % Clean-Room CSS-3D-Flatter- & Licht-/Schatten-Faltenwurf-Animation `mncEsWave` + `mncEsFold`) für die 3 SVG-Flaggen (`GB`, `FR`, `DE`) in der Erweiterten Status-Navbox (`plugins/extended-status/StatusRenderer.php`), inkl. versetztem Timing und `prefers-reduced-motion`-Respekt.

### Geänderte Dateien (1 Datei)
- `upload_files/plugins/extended-status/StatusRenderer.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`REMOTE_DEPLOY_313=OK`, `HAS_WAVE=True`, `HAS_KEYFRAME=True`, `ASKPASS_DELETED=OK`).
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (852,3 KB) · `MyNextCMS-1.0.0.zip` (2.879,7 KB) · `MyNextCMS-Addon-extended-status-1.0.0.zip` (16,2 KB).


---

## Schritt 314 – 2026-12-29

### Ziel
Farbiger Hover-Effekt auf dem `+`/`−`-Kreuzbutton (`.mnc-es-toggle:hover .mnc-es-pm`) in der Erweiterten Status-Navbox (`plugins/extended-status/StatusRenderer.php`) – leuchtet beim Überfahren mit der Maus grün bzw. in der aktiven Farbpreset-Akzentfarbe (`var(--mnc-tint-accent, var(--mnc-primary, #1e7a32))`) mit weißem `+`/`−`.

### Geänderte Dateien (1 Datei)
- `upload_files/plugins/extended-status/StatusRenderer.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`REMOTE_DEPLOY_314=OK`, `HAS_PM_HOVER=True`, `ASKPASS_DELETED=OK`).
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (852,3 KB) · `MyNextCMS-1.0.0.zip` (2.879,8 KB) · `MyNextCMS-Addon-extended-status-1.0.0.zip` (16,2 KB).


---

## Schritt 315 – 2026-12-29

### Ziel
1:1-Feinschliff der Erweiterten Status-Navbox nach Direktvergleich (`Screenshot 190740`):
- **„Gesperrt Online“ entfernt (`StatusService.php`):** Rollen mit `slug IN ('guest','banned','locked')` bzw. `Gesperrt` im Label werden in „Jetzt Online“ ausgeblendet.
- **Kompaktere Zeilenabstände & schärfere Flaggen-Animation (`StatusRenderer.php`):** Zeilenabstände enger an die Vorlage angepasst und `rotateY` der Flaggen-Animation für maximale SVG-Schärfe verfeinert.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/extended-status/StatusService.php`
- `upload_files/plugins/extended-status/StatusRenderer.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** fehlerfrei (`REMOTE_DEPLOY_315=OK`, `HAS_GESPERRT=False`, `ASKPASS_DELETED=OK`, `TAR_DELETED=OK`).
- **Testsuite & Release:** **183/183 bestanden**, `0` Warnungen · `MyNextCMS-1.0.0-Core.zip` (852,3 KB) · `MyNextCMS-1.0.0.zip` (2.879,8 KB) · `MyNextCMS-Addon-extended-status-1.0.0.zip` (16,3 KB).


---

## Schritt 316 – 2026-12-29: Finaler Projektabschluss MyNextCMS 1.0.0 (Dokumentation, Live-Aufräumen & finale Release-Pakete)

### Ziel
Abschließende Aktualisierung der `INSTALLATIONSANLEITUNG.htm` auf den finalen Stand von MyNextCMS 1.0.0, Bereinigung der temporären Staging-Datenbank auf dem Live-Webspace, Korrektur der Live-Domain (`site_url` / `site_url_alias` → `http://mynextcms.de` / `mynextcms.de`) sowie finaler End-to-End-Testlauf und Release-Build.

### Durchgeführte Maßnahmen
- **`INSTALLATIONSANLEITUNG.htm` aktualisiert (Stand 29.12.2026):** Vollständige Übersicht aller **25 eigenständigen 1-Klick-AddOns** (+ `shoutbox-modern`), Clean-Room-Favicon (`SVG` + `ICO`), ACP-Farbpreset-Synchronisation für alle 11 Designs, 2-zeiliger BBCode-Editor inkl. Live-Vorschau sowie `/rss-feeds` & XSLT-RSS-Browseransicht.
- **Live-Webspace (`kqkzovjx@c3dwc.server.juno.nodecore.eu`) aufgeräumt:**
  - Temporäre Staging-Datenbank `kqkzovjx_mng_src` per cPanel UAPI gelöscht (einzige verbleibende DB: `kqkzovjx_mynextcms`).
  - `site_url` (`http://mynextcms.de`) & `site_url_alias` (`mynextcms.de`) korrigiert (`RSS_HAS_DE=True`, `RSS_HAS_COM=False`).
  - Keine temporären `.tar.gz`- oder `askpass`-Dateien vorhanden (`NO_TAR`, `ASKPASS_DELETED=OK`).

### Finale Verifikation & Release-Pakete
- **PHP-8.5-Lint:** **264/264** PHP-Dateien in `upload_files/` fehlerfrei (`0` Fehler).
- **Testsuite:** **183/183 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete:**
  - `MyNextCMS-1.0.0-Core.zip` (**258** Dateien, **852,9 KB**)
  - `MyNextCMS-1.0.0.zip` (**370** Dateien, **2.880,4 KB**)
  - `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (**17** Dateien, **1.218,7 KB**)
  - `releases/addons/` (**25** Addon-ZIPs + **1** Design-Varianten-ZIP `shoutbox-modern`)


---

## Schritt 317 – 2026-12-29: Komplettes End-to-End-Durchtesten, Sicherheits-/Clean-Room-Audit & RFC-9110 HTTP-`HEAD`-Fix

### Ziel
Umfassende End-to-End-Abschlussprüfung der Live-Instanz `http://mynextcms.de/`, des Webspaces, aller Release-ZIPs sowie eines echten Clean-Install-Boot-Tests aus dem entpackten `MyNextCMS-1.0.0-Core.zip` — inkl. sofortiger Behebung jedes gefundenen Problems.

### Geprüfte Bereiche & Ergebnisse
1. **Live-Routen-Crawl (`http://mynextcms.de/`):** Alle 55+ Frontend-, Plugin-, RSS-, Sitemap-, Asset- & Detailseiten-URLs (inkl. `/voice`, `/servers`, `/link-us`, `/news/221`, `/forum/board/3`, alle 7 RSS-Feeds + `/rss-feeds` + `/assets/xsl/rss.xsl`) liefern **HTTP 200** ohne PHP-Fehler, Warnungen oder Deprecations; ACP `/admin/index.php` leitet unauthentifiziert per **302 → `/login`** um inkl. Security-Headern (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `HttpOnly; SameSite=Lax`).
2. **Sicherheits-Sperren (4/4 aktiv):** `/config/config.php`, `/install.php`, `/storage/` und `/uploads/.htaccess` sauber blockiert (`403`/`404`).
3. **Live-Server-Integrität:** Remote PHP-8.5-Lint über alle **264/264** Live-PHP-Dateien fehlerfrei (`ERR=0`); **0** Laufzeitfehler in `error_log` & `admin/error_log`.
4. **Clean-Room-, ZIP- & Clean-Install-Audit (`full_audit.php`):** **0** UTF-8 BOMs, **0** `T_EVAL` (`eval()`), **0** externe CDNs, **0** Secrets/verbotene Dateien in allen 3 Haupt-ZIPs + allen 26 Addon-ZIPs; Entpack- & Clean-Boot-Test direkt aus `MyNextCMS-1.0.0-Core.zip` liefert HTTP **200** für Home, `/rss-feeds` & RSS-XML (`rss.xsl`).
5. **Gefundener & sofort behobener Fund (HTTP `HEAD` → `405`):**
   - **Ursache:** `Router::match()` prüfte ausschließlich strikt gegen `$route['methods']`, sodass HTTP-`HEAD`-Requests (von RSS-Readern, Suchmaschinen-Crawlern & Uptime-Monitoren) auf `GET`-Routen mit `405 Method Not Allowed` abgelehnt wurden.
   - **Fix:** `Router::match()` erlaubt `HEAD` automatisch auf jeder `GET`-Route (während `POST`-only-Routen weiterhin `405` liefern); `Response::send()` unterdrückt bei `REQUEST_METHOD === 'HEAD'` RFC-9110-konform den Response-Body.

### Geänderte Dateien (3 Dateien)
- `upload_files/app/Core/Router.php`
- `upload_files/app/Core/Response.php`
- `tests/run_tests.php` *(neuer Test **184** für HTTP-`HEAD`-Support auf `GET`-Routen, `405` auf `POST`-only & leeren Body bei `Response::send()`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint (lokal & live):** `Router.php` & `Response.php` fehlerfrei (`264/264`).
- **Testsuite:** **184/184 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Live-HEAD-Verifikation:** `HEAD http://mynextcms.de/` → `200 OK`, `HEAD http://mynextcms.de/rss/videos` → `200 OK` (`application/xml; charset=UTF-8`), `HEAD http://mynextcms.de/sitemap.xml` → `200 OK` (`application/xml; charset=UTF-8`).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (258 Dateien, **853,0 KB**) · `MyNextCMS-1.0.0.zip` (370 Dateien, **2.880,5 KB**) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (17 Dateien, **1.218,8 KB**) · **25** Addon-ZIPs + `shoutbox-modern`.



---

## Schritt 318 – 2026-12-29: Staging-Migration auf `https://neu.mynextgaming.de/` + 1:1 War-Navbox & Legacy-Importer Strict-Mode-Fixes

### Ziel
Vollständige, risikofreie Staging-Installation von MyNextCMS 1.0.0 auf `trmqwcje` (`https://neu.mynextgaming.de/`, eigene DB `trmqwcje_mynextcms`, PHP 8.5.14 + SSL), 1:1-Übernahme aller Live-Daten, Medien, Navboxen & AddOn-Konfigurationen sowie Behebung dreier praxisnaher Details aus dem Live-Einsatz.

### Umgesetzte Verbesserungen & Fixes
1. **`LegacyImporter.php` & `LegacyAddonImporter.php` (MySQL-Strict-Mode):**
   - `config_group` → `group_name` beim Smilie-Popup-Config-Insert korrigiert.
   - Fehlende `NOT NULL TEXT`-Pflichtspalten (`info_text`, `prizes_text`, `mapcycle_text`, `group_*_json`, `team_players_json`, `custom_fields_json`) beim Turnier- & Teilnehmer-Import ergänzt.
2. **1:1 War-Navbox (`WarTreasuryService.php`, `WarFrontendRenderer.php`):**
   - Farbige obere 2px-Kartenlinien analog `www.mynextgaming.de` (`#dc2626` rot bei `NO WAR`/`Lost`, `#16a34a` grün bei `Win`, `#d97706` gelb bei `Draw`).
   - Kompakte einzeilige Meta-Zeile `[Icon] Spiel · Squad` (`.mnc-wt-nb-meta`).
3. **Staging-Instanz `https://neu.mynextgaming.de/` (100 % isoliert von Live-`mynextgaming.de`):**
   - Alle 25 AddOns installiert (`teaser-slider` auf Wunsch deaktiviert), alle Core- & AddOn-Daten (101 Benutzer inkl. `Jockel` als `mainadmin`, 471 Inhalte, 3.009 Forenbeiträge, 602 Wars, 16 Turniere, 16.958 Kniffel-Spiele, 57 Laberecke-Einträge, 2 Gameserver, 1 TS3-Server) & Medien (`43/43` Startseiten-Medien `HTTP 200 OK`) migriert.
   - Rechte Navbox-Reihenfolge 1:1 (`Wars` → `Abstimmungen` → `Partner & Friends` → `Turnier neu` → `Videos`).

### Geänderte Dateien (4 Dateien)
- `upload_files/plugins/legacy-importer/LegacyImporter.php`
- `upload_files/plugins/legacy-importer/LegacyAddonImporter.php`
- `upload_files/plugins/clan-wars-treasury/WarTreasuryService.php`
- `upload_files/plugins/clan-wars-treasury/WarFrontendRenderer.php`

### Verifikation & Release
- **PHP-8.5-Lint (lokal & live):** alle 4 Dateien fehlerfrei (`264/264`).
- **Testsuite:** **184/184 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Live-Deploy:** auf **`https://neu.mynextgaming.de/`** und **`http://mynextcms.de/`** eingespielt (`ORDER_UPDATED=OK`, `LIVE_WAR_META=True`, `LIVE_WAR_REDTOP=True`).
- **Release-Pakete:** `MyNextCMS-1.0.0-Core.zip` (853,0 KB) · `MyNextCMS-1.0.0.zip` (**2.880,7 KB**) · Theme-ZIP · **25** Addon-ZIPs + `shoutbox-modern`.



---

## Schritt 319 – 2026-12-29: `LegacyImporter` Sonderrollen-Mapping (`ous1`/`ous2`/`ous3`/`mainadmin`) & 1:1-Rollenfarben auf `neu.mynextgaming.de`

### Ziel
Behebung der fehlenden VIP-Farbe bei `paulbacke` (und 3 weiteren VIPs) in der Erweiterten Statusbox: Altportal-Statuswerte `ous1` (Super-Mod), `ous2` (VIP), `ous3` (Junior-Mitglied) und `mainadmin` korrekt mappen sowie die exakten 9 Rollenfarben von `www.mynextgaming.de` auf `neu.mynextgaming.de` übernehmen.

### Geänderte Dateien (1 Datei)
- `upload_files/plugins/legacy-importer/LegacyImporter.php` *(`mapLegacyRole()` um `ous1` → `supermod`, `ous2` → `vip`, `ous3` → `junior` & `mainadmin` → `mainadmin` ergänzt)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `LegacyImporter.php` fehlerfrei · **184/184 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`).
- **Live-Deploy (`neu.mynextgaming.de` & `mynextcms.de`):** Alle 4 VIPs (`paulbacke`, `MiTo`, `Sergeant Rex`, `Myrddin`) auf `vip` + alle 9 Rollenfarben 1:1 synchronisiert (`paulbacke` → `mnc-role-vip`, `color:#00ccef`).



---

## Schritt 320 – 2026-12-29: Laberecke 1:1 Inline-Bild-Sizing (`max-height: 180px`, `border-radius: 4px`, ohne Rahmen)

### Ziel
Exakte 1:1-Angleichung der Inline-Bilder in der Laberecke (`.mnc-lb-inline-img`) an `www.mynextgaming.de` (`max-height: 180px; border-radius: 4px; border: 0;`).

### Geänderte Dateien (1 Datei)
- `upload_files/plugins/shoutbox/Plugin.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `plugins/shoutbox/Plugin.php` fehlerfrei · **184/184 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`).
- **Live-Deploy (`neu.mynextgaming.de` & `mynextcms.de`):** `LIVE_LB_MAXH180=True`.



---

## Schritt 321 – 2026-12-29: `LegacyImporter` Medien-Rewrite für alle Bild-BBCode-Tags (`[imglight]`/`[imgl]`/`[imgr]`/`[lightbox]`) & DB-Cleanup (50 Beiträge)

### Ziel
Behebung defekter Bild-URLs (`https://content/images/...`) und langer DNS-Timeouts in der Druckansicht (`/news/469?print=1&noprint=1`), verursacht durch nicht umgeschriebene `[IMGLIGHT]`/`[IMGL]`/`[IMGR]`/`[LIGHTBOX]`-Tags beim Altportal-Import.

### Geänderte Dateien (1 Datei)
- `upload_files/plugins/legacy-importer/LegacyImporter.php` *(`mapLegacyMediaUrl()` fängt defekte `https?://content/images/...` & `https?://images/...` ab; `rewriteLegacyMedia()` schreibt alle 5 Bild-BBCode-Tags `img`, `imgl`, `imgr`, `imglight`, `lightbox` inkl. optionaler `=URL`-Parameter um)*

### Verifikation & Live-Deploy
- **DB-Cleanup auf `neu.mynextgaming.de`:** **33** Einträge in `mnc_contents.body` + **17** in `mnc_forum_posts.body` repariert; `/news/469?print=1&noprint=1` lädt in **431 ms** mit **4/4 Bildern `HTTP 200 OK`**.
- **PHP-8.5-Lint & Testsuite:** `LegacyImporter.php` fehlerfrei · **184/184 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`) · auf beiden Servern (`neu.mynextgaming.de` & `mynextcms.de`) eingespielt.



---

## Schritt 322 – 2026-12-29: Foren-Ungelesen-Status (`hasAnyUnread`) auf allen Forenseiten & atomares Batch-`markAllRead()`

### Ziel
Behebung des fehlenden „✓ Alle als gelesen markieren“-Buttons in Foren-Boards/Unterseiten (`ForumController::board()` übergab kein `hasAnyUnread`) sowie Beschleunigung von `ForumExtras::markAllRead()` unter MySQL/MariaDB.

### Geänderte Dateien (2 Dateien)
- `upload_files/app/Controllers/ForumController.php` *(`forumSharedMeta()` berechnet `hasAnyUnread` zentral per 1 `LIMIT 1`-Query für alle Forenseiten)*
- `upload_files/app/Models/ForumExtras.php` *(`markAllRead()` nutzt unter MySQL ein atomares `INSERT INTO ... SELECT ... ON DUPLICATE KEY UPDATE` über `uniq_read_user_topic`)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** Beide Dateien fehlerfrei · **184/184 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`).
- **Live-Deploy (`neu.mynextgaming.de` & `mynextcms.de`):** `DEPLOY_NEU=OK`, `DEPLOY_MNC=OK`.



---

## Schritt 323 – 2026-12-29: DynSig root-relative Pretty-URL-Einbindung (`/index.php?route=dynsig`) & User-Awards-Importer-Fix (`is_active` + `award_pic_new`)

### Ziel
Behebung zweier Probleme auf verschachtelten Foren-Pretty-URLs (`/forum/topic/326`):
1. `[DYNSIG]`-Signatur lud wegen fehlendem führenden `/` im JS (`src="index.php?route=dynsig..."`) unter `/forum/topic/index.php?...` ins Leere (404).
2. Alle 8 importierten User-Awards standen durch invertiertes `award_off` auf `is_active = 0` und hatten `image_file` ↔ `image_orig_name` vertauscht (`award_pic` statt `award_pic_new`).

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/dynsig/Plugin.php` *(`mkImg()` nutzt root-relative `/index.php?route=dynsig&id=...` und `/index.php?route=profile&id=...`)*
- `upload_files/plugins/legacy-importer/LegacyAddonImporter.php` *(`importAwards()` übernimmt `award_pic_new` als `image_file`, `award_pic` als `image_orig_name` und korrektes `is_active`)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** Beide Dateien fehlerfrei · **184/184 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`).
- **Live-Deploy (`neu.mynextgaming.de` & `mynextcms.de`):** 36 DynSig-Assets übernommen, alle **8/8** Awards aktiviert & Bilder `HTTP 200 OK` (`AWARDS_IMGS_200=8/8`).



---

## Schritt 324 – 2026-12-29: Forum-Award-Auswahl (`pk__user.user_award_forum` → `mnc_plug_user_award_forum`) im `LegacyAddonImporter` & Live-Sync

### Ziel
Übernahme der gewählten Forum-Awards (`pk__user.user_award_forum`) in `mnc_plug_user_award_forum`, damit die Auszeichnungen direkt unter dem Benutzer-Avatar in Forenthemen erscheinen.

### Geänderte Dateien (1 Datei)
- `upload_files/plugins/legacy-importer/LegacyAddonImporter.php` *(`importAwards()` übernimmt `user_award_forum > 0` idempotent nach `mnc_plug_user_award_forum`)*

### Verifikation & Live-Deploy
- **Live-Sync (`neu.mynextgaming.de`):** Alle 5 gewählten Forum-Awards (`Jockel → Silber Teamplayer`, `MiTo → Forum Award`, `hAnSii → Bronze Teamplayer`, `[Stz] Baal → Bronze Teamplayer`, `kumite → AK-74u Award`) übernommen.
- **PHP-8.5-Lint & Testsuite:** `LegacyAddonImporter.php` fehlerfrei · **184/184 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`) · auf beide Server deployt.


---

## Schritt 325 – 2026-12-29: BBCode-Fix für verlinkte Bilder (`[url=...][img]...[/img][/url]`) & Staging-Link-Abgleich (`Paypal` → `174`, `Teamspeak 3` → `244`, Bot-IDs → `5`)

### Ziel
Behebung der 404-Meldung auf `https://neu.mynextgaming.de/` beim Aufruf statischer Seiten sowie sauberes Rendering verlinkter Bilder (u. a. PayPal-Spendenbutton) im BBCode-Parser ohne doppelte `<a>`-Schachtelung / Lightbox-Konflikt.

### Änderungen
- **Core (`upload_files/app/Services/Bbcode.php`):** Der `[url=...]`-Renderer entpackt innerhalb von Links automatisch erzeugte Lightbox-Hüllen (`<a ... data-mnc-lightbox="1" class="mnc-bb-img-link"><img ...></a>`) wieder zu reinem `<img ...>`, sodass `[url=ZIEL][img]BILD[/img][/url]` standardkonformes HTML mit genau einem `<a>`-Element ergibt, während alleinstehende `[img]`-Bilder die Lightbox behalten.
- **Testsuite (`tests/run_tests.php`):** Neuer Test **#185** für `[url=...][img]...[/img][/url]` vs. alleinstehendes `[img]`.
- **Staging-Datenbank (`neu.mynextgaming.de`):**
  - `mnc_nav_items.id = 26` (`Paypal`): `index.php?route=page&id=163` → **`index.php?route=page&id=174`**; HTML-`<form>` auf Seite `174` sauber in klickbaren BBCode-Spendenbutton (`https://www.paypal.com/donate/?hosted_button_id=9RY94M79RDNWS`) umgestellt.
  - `mnc_config.plugin_ts3_viewer_config`: `serverdata_url` `id=232` → **`index.php?route=page&id=244`** (`Teamspeak 3`); alter PHPKIT-Viewer-Link auf Seite `244` → `index.php?route=voice`.
  - `mnc_config.plug_birthday_bots_config`: `birthday_user_id` & `welcome_user_id` von `4` (`[TeDu] @chill?s`) auf **`5`** (`mNG | Bot`) sowie Mojibake `AusdrÃ¼cke` → `Ausdrücke` bereinigt.

### Geänderte Dateien (2 Dateien)
- `upload_files/app/Services/Bbcode.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `Bbcode.php` fehlerfrei · **185/185 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`).
- **Live-Verifikation (`neu.mynextgaming.de`):** Alle 54 Navigations- & Footer-Links geprüft (0× 404, 0× 500; geschützte Bereiche `treasury`/`server-control` korrekt `403`), `/index.php?route=page&id=174` (PayPal-Button) & `/index.php?route=page&id=244` (Teamspeak 3) `HTTP 200 OK`.


---

## Schritt 326 – 2026-12-29: Vollbreites Kommentar- & Signatur-Editor-Layout (`polls.php` & `account.php`) + Usermap-Profilfelder auf Staging

### Ziel
Behebung des 4-zeiligen Umbruchs der BBCode-Toolbar im Abstimmungs-Kommentarformular (verursacht durch die 2-spaltige `.mnc-uc-row`-Labelspalte) sowie im Profil-Signatur-Editor; außerdem Sync der Legacy-Profilfelder (`PLZ` & `Telefonnummer`) auf `https://neu.mynextgaming.de/` für die Memberkarte.

### Geänderte Dateien (2 Dateien)
- `upload_files/themes/default/views/community/polls.php` *(Kommentarformular analog zu News/Links auf vollflächige `.mnc-cmt-write-card` umgestellt – 2-zeilige BBCode-Toolbar über die volle Breite)*
- `upload_files/themes/default/views/profile/account.php` *(Signatur-Editor-Zeile auf `grid-template-columns:1fr` gestellt, sodass die BBCode-Leiste auch im Profil vollbreit 2-zeilig bleibt)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** Beide Views fehlerfrei · **185/185 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`).
- **Live-Deploy (`neu.mynextgaming.de`):** `polls.php` & `account.php` hochgeladen (`chmod 0644`), Abstimmungsseite `HTTP 200 OK` mit `.mnc-cmt-write-card`; Memberkarte `https://neu.mynextgaming.de/usermap` zeigt nach Profilfeld-Sync **69/69 Mitglieder**.


---

## Schritt 327 – 2026-12-29: Kalender-Importer-Fix (`termin_aktiv = 0` → freigeschaltet) & Silvester-Termin auf Staging

### Ziel
Behebung des fehlenden Termins am 31.12.2026 (`Silvester`) auf `https://neu.mynextgaming.de/`: In PHPKIT-Kalender (`pk__termine`) bedeutet `termin_aktiv = 0` aktiv/freigeschaltet und `1` wartend, was in `LegacyAddonImporter::importCalendar()` invertiert abgebildet war (`is_pending = 1`).

### Geänderte Dateien (1 Datei)
- `upload_files/plugins/legacy-importer/LegacyAddonImporter.php` *(`importCalendar()`: `is_pending` korrekt auf `(int)self::pick($row, ['termin_aktiv'], 0) === 1 ? 1 : 0` korrigiert)*

### Verifikation & Live-Deploy
- **Live-Fix (`neu.mynextgaming.de`):** `mnc_plug_calendar_events.id = 1` (`Silvester`, 31.12.2026, `19:00 Uhr`, `zu Hause`) auf `is_pending = 0` gesetzt; `/calendar?view=day&day=31&month=12&year=2026` zeigt `1 Eintrag` inkl. Jockels Zusage und rotem Punkt in der Kalender-Navbox.
- **PHP-8.5-Lint & Testsuite:** `LegacyAddonImporter.php` fehlerfrei · **185/185 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`).


---

## Schritt 328 – 2026-12-29: Lightbox-Aufräumung – genau ein Schließen-Button (rotes Eck-`×` + ESC & Backdrop)

### Ziel
Entfernung der zwei redundanten Lightbox-Schließen-Buttons (`× Schließen` oben rechts und `× Bild schließen` in der Fußleiste), sodass sowohl im Frontend als auch im ACP ausschließlich der saubere rote Eck-`×`-Button (`.mnc-lightbox-corner-x`) am Bild sowie ESC und Klick auf den Hintergrund aktiv sind.

### Geänderte Dateien (3 Dateien)
- `upload_files/assets/js/app.js` *(Frontend-Lightbox auf einzigen `.mnc-lightbox-corner-x`-Button + Fokus reduziert)*
- `upload_files/assets/js/acp.js` *(ACP-Lightbox analog auf einzigen `.mnc-lightbox-corner-x`-Button + Fokus reduziert)*
- `tests/run_tests.php` *(Assertion `174.3` auf genau einen Schließen-Button angepasst)*

### Verifikation & Live-Deploy
- **Live-Deploy (`neu.mynextgaming.de`):** `assets/js/app.js` & `assets/js/acp.js` hochgeladen (`chmod 0644`), Live-Check bestätigt kein `mnc-lightbox-close` / `mnc-lightbox-bar-close` mehr.
- **Testsuite & Release-Build:** **185/185 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`).


---

## Schritt 329 – 2026-12-29: Download-Streaming-Optimierung (Session-Freigabe, 256-KB-Chunks, HTTP-Range `206` & Staging-Download-Sync)

### Ziel
Schnellerer, blockierungsfreier Download großer Dateien (ab 256 KB) sowie vollständige Bereitstellung aller 55 lokalen Download-Dateien + Downloadbedingungen auf `https://neu.mynextgaming.de/`.

### Änderungen
- **Core (`upload_files/app/Controllers/ContentController.php`):**
  - `session_write_close()` unmittelbar vor dem Dateiversand, sodass parallele Seitenaufrufe, Tabs und Ajax-Widgets während laufender Downloads nicht mehr durch den PHP-Session-Lock blockiert werden.
  - `set_time_limit(0)`, `Content-Encoding: none`, `X-Accel-Buffering: no`, `Accept-Ranges: bytes` + HTTP-Range-Unterstützung (`206 Partial Content`) und sofortiges 256-KB-Chunk-Streaming (`fread()` + `flush()` + `connection_aborted()`).
- **Testsuite (`tests/run_tests.php`):** Neuer Test **#186** für non-blocking Session-Freigabe, Chunk-Streaming, Buffering-Header und HTTP-Range-Support.
- **Staging (`neu.mynextgaming.de`):** Alle 22 fehlenden `.exe`/`.Gadget`/`.gtmp`-Dateien nach `uploads/downloads/` übernommen (`55/55` lokal + `2` extern = `57/57`), `download_require_terms = 1` & Original-Hinweistext aus `pk__config` aktiviert.

### Geänderte Dateien (2 Dateien)
- `upload_files/app/Controllers/ContentController.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `ContentController.php` fehlerfrei · **186/186 bestanden**, `0` Warnungen/Deprecations · Release-ZIPs neu gebaut (`BUILD_EXIT=0`).
- **Live-Deploy (`neu.mynextgaming.de`):** `ContentController.php` hochgeladen (`chmod 0644`), Live-Messung bestätigt sofortigen Download-Start (`Accept-Ranges: bytes`, schnelles Streaming ohne Session-Blockade).


---

## Schritt 330 – 2026-12-30: Impressum & Datenschutzerklärung auf `neu.mynextgaming.de`, Komplett-Audit aller 159 ACP- & 25 Fachmodul-Routen + Sitemap-Gameserver-Fix

### Ziel
Übernahme von Impressum (§ 5 DDG / § 18 Abs. 2 MStV) und Datenschutzerklärung (DSGVO/TDDDG, alle 14 Abschnitte) aus `pk__config` auf `https://neu.mynextgaming.de/`, vollständiges Live-Durchtesten aller ACP-Bereiche, Clan-/Community-Module und Medien sowie Behebung des gefundenen Sitemap-Routenfehlers (`gameservers` → `servers`).

### Durchgeführte Maßnahmen & Funde
1. **Rechtliches auf `https://neu.mynextgaming.de/` übernommen (`mnc_config`):**
   - `legal_imprint` (291 Zeichen, Clean-Room BBCode inkl. anklickbarer URL/E-Mail) aus `pk__config.terms_webmaster` eingespielt.
   - `legal_privacy` (10.531 Zeichen, 100 % Clean-Room BBCode, UTF-8 ohne HTML-Entities oder Alt-Klassen, alle 14 Abschnitte inkl. ULD Schleswig-Holstein & Stand Dezember 2026) aus `pk__config.terms_privacy` eingespielt.
   - `site_email` auf `info@mynextgaming.de` angeglichen; `/imprint` und `/privacy` live verifiziert (`HTTP 200`, 0 escapte HTML-Tags).
2. **Vollständiges Live-Audit auf `https://neu.mynextgaming.de/` (PHP 8.5.14):**
   - **ACP komplett:** **159/159** ACP-Seiten (alle Core-Bereiche + alle 24 aktiven Plugins inkl. Unter-Tabs) liefern `HTTP 200` mit **0** PHP-Warnungen/Notices/Deprecations/Exceptions.
   - **Fachmodule (angemeldet & öffentlich):** **25/25** geprüfte Kern- & Clan-Module (Clankasse, Squads, Turniere + Detail, Wars + Detail, PN Posteingang/Postausgang/Neu/Ansicht, Videos + Detail, Gästebuch, Kniffel, Gameserver, CoD Server-Control, TeamSpeak 3, Usermap, Spenden, Awards, Galerie, Kalender, Laberecke, Impressum, Datenschutz) `HTTP 200`, **0** Warnungen; **0** Einträge in `error_log` / `admin/error_log`.
   - **Medien-Check:** **21/21** öffentliche Hauptseiten `HTTP 200`, **135/135** eindeutige lokale Bilder `HTTP 200` (**0** defekte Bilder).
   - **Mail/SMTP-Status geprüft:** `mail_transport = php` (`sendmail_path = /usr/sbin/sendmail -t -i`, `site_email = info@mynextgaming.de`, analog Live-`pk__config` mit `smtp_enabled = 0`).
3. **Gefundener & sofort behobener Bug (`SiteController.php`):**
   - **Ursache:** In `SiteController::sitemapHtml()` zeigte der Gameserver-Link in `$addonMap` auf `index.php?route=gameservers` (ACP-Slug) statt auf die Frontend-Route `index.php?route=servers`, wodurch `/gameservers` auf der Sitemap 404 lieferte.
   - **Fix:** Auf `index.php?route=servers` korrigiert, live auf `https://neu.mynextgaming.de/` eingespielt (`HAS_GAMESERVERS_BAD=NO`, `HAS_SERVERS_GOOD=YES`) und durch Test **#187** abgesichert.

### Geänderte Dateien (2 Dateien)
- `upload_files/app/Controllers/SiteController.php`
- `tests/run_tests.php` *(neuer Test **#187**)*

### Verifikation & Release-Build
- **PHP-8.5-Lint:** `SiteController.php` fehlerfrei (`264/264`).
- **Testsuite:** **187/187 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (258 Dateien, **853,9 KB**) · `MyNextCMS-1.0.0.zip` (370 Dateien, **2.882,3 KB**) · Theme-ZIP (17 Dateien, **1.218,8 KB**) · **25** Addon-ZIPs + `shoutbox-modern`.
- **Live-Sync `http://mynextcms.de/` (Punkt 3 erledigt):** Alle 8 geänderten Dateien aus Schritten 325–330 (`Bbcode.php`, `polls.php`, `account.php`, `LegacyAddonImporter.php`, `app.js`, `acp.js`, `ContentController.php`, `SiteController.php`) hochgeladen (`chmod 0644`, `opcache_reset=true`, `bbcode_fix=true`); alle 11 geprüften Live-Routen (`/`, `/sitemap`, `/polls`, `/downloads`, `/forum`, `/videos`, `/imprint`, `/privacy`, `/rss-feeds`, `/assets/js/app.js`, `/assets/js/acp.js`) `HTTP 200`, `OLD_CLOSE_BTNS=NO`, `CORNER_X=YES`, `0` defekte `/gameservers`-Links.


---

## Schritt 331 – 2026-12-30: Galerie-ACP „Bild bearbeiten“ 1:1-Tabellenformular (`GalleryAdminRenderer.php`)

### Ziel
Umstellung des Bearbeitungsformulars unter **ACP → Bildergalerie → Aktive Bilder / Inaktive → Bild bearbeiten** auf das 2-spaltige 1:1-Tabellenlayout (dunkelgrüne Kopf- & Fußleiste passend zum aktiven ACP-Farbpreset, Vorschau-Zeile inkl. Dateiname in Klammern, Kategorie-Dropdown + Checkbox „Als statisches Kategorie-Titelbild setzen“, Stichwörter/Tags, vollbreite Beschreibung, Status-Radio-Buttons „Freigeschaltet (Aktiv)“ / „Inaktiv / Wartend“ sowie mittiger „Speichern“-Button & „Abbrechen“-Link in der Fußleiste).

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/gallery/GalleryAdminRenderer.php` *(2-spaltiges Tabellenformular `.mnc-gal-edit-table`, farbpreset-synchrone Kopf-/Fußleiste `.mnc-gal-edit-head` / `.mnc-gal-edit-foot`, Lightbox-Vorschau + Dateiname, Radio-Status-Buttons, Responsive-Umstellung unter 720 px)*
- `tests/run_tests.php` *(neuer Test **#188**)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** `GalleryAdminRenderer.php` fehlerfrei (`264/264`).
- **Testsuite:** **188/188 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (853,9 KB) · `MyNextCMS-1.0.0.zip` (**2.883,3 KB**) · `MyNextCMS-Addon-gallery-1.0.0.zip` (**52,7 KB**).
- **Live-Deploy:** Auf **`https://neu.mynextgaming.de/`** (`pic_id=500`, `status=200`, alle 6 Marker `true`) und **`http://mynextcms.de/`** eingespielt.


---

## Schritt 332 – 2026-12-30: Galerie-E-Card-Migration im `LegacyAddonImporter` (`pk__gal_ecard` → `mnc_plug_gallery_ecards`) & Live-Sync (7/7 E-Cards)

### Ziel
Übernahme der 7 vorhandenen Galerie-E-Cards aus `pk__gal_ecard` nach `mnc_plug_gallery_ecards` (inkl. idempotentem Mapping `gal_ecard`, Bild-ID-Auflösung via `gal_pic` und Token-Eindeutigkeit) sowie Anzeige im Migrationsassistenten.

### Geänderte Dateien (3 Dateien)
- `upload_files/plugins/legacy-importer/LegacyAddonImporter.php` *(`gallery_ecards` in `sourceDefs()`, `targetTables()` und `importGallery()` ergänzt)*
- `upload_files/plugins/legacy-importer/Plugin.php` *(Modul- & Bericht-Label für Galerie-E-Cards ergänzt)*
- `tests/run_tests.php` *(neuer Test **#189** für E-Card-Import, Bild-Mapping & Idempotenz)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** `LegacyAddonImporter.php` & `Plugin.php` fehlerfrei (`264/264`).
- **Testsuite:** **189/189 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (853,9 KB) · `MyNextCMS-1.0.0.zip` (**2.883,7 KB**) · `MyNextCMS-Addon-legacy-importer-1.0.0.zip` (**30,1 KB**).
- **Live-Deploy & Daten-Sync (`https://neu.mynextgaming.de/`):** Alle **7/7** E-Cards importiert (`imported_ecards=7`, `errors=[]`, `acp_status=200`, `E-Cards (7)` live sichtbar); veraltete `gal_pic`-Zuordnungen in `mnc_plug_import_map` auf alle **309/309** Original-Bild-IDs abgeglichen, sodass alle **7/7 E-Cards** (`496 King_Georg.jpg`, `55 paul.jpg`, `495`, `54 georgie.jpg`, `65 hansii.jpg`) und **10/10** Galerie-Kommentare exakt ihre Original-Vorschaubilder anzeigen.


---

## Schritt 333 – 2026-12-30: Bildergalerie-Frontend 1:1 vertikale Kategorie-Karten, vollbreites 148px-Cover & Hero-Pills (`plugins/gallery/Plugin.php`)

### Ziel
1:1-Angleichung der Frontend-Bildergalerie (`/gallery`) an das vertikale 3-Spalten-Karten-Layout von `www.mynextgaming.de` sowie Behebung des Flexbox-Collapsings bei Kategorie-Covern (feste `height: 148px` statt `min-height: 92px` in horizontalem `108px 1fr`-Grid).

### Änderungen
- **Galerie-Frontend (`upload_files/plugins/gallery/Plugin.php`):**
  - Kategorie-Karten (`.mnc-gal-cat-card`) von horizontalem `108px 1fr`-Grid auf vertikale abgerundete Karten (`display: flex; flex-direction: column; border-radius: 10px`) umgestellt.
  - Vollbreites Cover oben (`.mnc-gal-cat-cov`: `width: 100%; height: 148px; display: block; border-bottom: 3px solid var(--mnc-primary)`), `object-fit: cover` auch für Kategoriesymbole (`.is-sym`, z. B. `Balkenkreuz.png`) und abgerundetes dunkles Zähler-Badge unten rechts.
  - Hero-Leiste 1:1 angepasst: weiße Zähler-Pill (`11 Kategorien · 307 Bilder`), grün-transparenter `+ Hochladen`-Pill-Button, weißer Tab-Streifen, abgerundete Breadcrumb-Box und hellgrüne `Neueste Bilder`-Sektionsleiste.
- **Testsuite (`tests/run_tests.php`):** Neuer Test **#190** für das vertikale 1:1-Karten-Layout, 148px-Cover & weiße Hero-Pill.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/gallery/Plugin.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** `plugins/gallery/Plugin.php` fehlerfrei (`264/264`).
- **Testsuite:** **190/190 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (853,9 KB) · `MyNextCMS-1.0.0.zip` (**2.883,9 KB**) · `MyNextCMS-Addon-gallery-1.0.0.zip` (**52,9 KB**).
- **Live-Deploy & Medien-Check (`https://neu.mynextgaming.de/`):** `Plugin.php` eingespielt (`OPCACHE_OK`, `HAS_FLEX_COL=YES`, `HAS_148PX=YES`, `HAS_WHITE_PILL=YES`); alle **11/11** Kategorien + Hauptseite (`309/309` Bilder & `309/309` Thumbs) liefern `HTTP 200`, `empty_cov=0`, `missing_files=0`.


---

## Schritt 334 – 2026-12-30: Bildergalerie-Einzelbild-Detailansicht 1:1 (Pill-Navigation, weiße Info-Tabelle, vollbreiter BBCode-Editor & grüner Pill-Submit)

### Ziel
1:1-Angleichung der Galerie-Einzelbildansicht (`/gallery?pic=500`) an die Vorlage von `www.mynextgaming.de` inkl. abgerundeter Pill-Navigation, hervorgehobenem aktivem Thumbnail, hellgrünen Panel-Headern mit weißen Pills, abgerundeten Aktions-Buttons, reinweißer Metadaten-Tabelle und dem vollbreiten 2-zeiligen BBCode-Editor mit Smilies im Kommentarformular.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/gallery/Plugin.php` *(Pill-Buttons `.mnc-gal-pill-btn` & `.mnc-gal-act-btn`, leicht vergrößertes aktives Thumbnail `.is-cur`, weiße Header-Pills `.is-soft`, hellgrüne Panel-Header, reinweiße Info-Tabelle `.mnc-gal-info-tbl`, BBCode-Editor `data-mnc-bbcode="1"` auf `#mnc-gal-comment-body` & abgerundeter grüner `Kommentar speichern`-Pill-Button)*
- `tests/run_tests.php` *(neuer Test **#191**)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** `plugins/gallery/Plugin.php` fehlerfrei (`264/264`).
- **Testsuite:** **191/191 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (853,9 KB) · `MyNextCMS-1.0.0.zip` (**2.884,2 KB**) · `MyNextCMS-Addon-gallery-1.0.0.zip` (**53,2 KB**).
- **Live-Deploy (`https://neu.mynextgaming.de/`):** `Plugin.php` eingespielt (`OPCACHE_OK`); Live-Check auf `/gallery?pic=500` bestätigt `HTTP 200`, `bbcode_editor=true`, `fav_btn=true`, `ecard_btn=true`, `edit_btn=true`, `vote_sel=true`, `submit_pill=true`.


---

## Schritt 335 – 2026-12-30: Knackscharfe 480×360-Galerie-Thumbnails (309/309 neu generiert), Cache-Busting `?v=` & 1-Klick-Regenerierung im ACP

### Ziel
Behebung unscharfer Vorschaubilder in der Galerie-Übersicht, Kategorien, Neueste & Top-Bilder (verursacht durch winzige 75–135 px Altportal-Thumbnails in 309/309 Dateien) durch hochauflösende GD-Regenerierung aus den Vollbildern, automatisches Cache-Busting und einen dauerhaften 1-Klick-Regenerieren-Button im Galerie-ACP.

### Änderungen
- **`upload_files/plugins/gallery/GalleryService.php`:**
  - Standard-Thumbnail-Größe auf `480×360 px` @ `90 %` angehoben.
  - `picUrl()` hängt für Thumbnails automatisch `?v=<filemtime>` an (sofortiges Browser-Cache-Busting nach Regenerierung).
  - Neue Methode `regenerateAllThumbnails(Database $db, array $cfg): array` zum sauberen GD-Neuaufbau aller Thumbnails aus `uploads/gallery/pics/` ohne Hochskalieren kleiner Originale.
- **`upload_files/plugins/gallery/GalleryAdminRenderer.php`:**
  - Thumbnail-Größenlimit in den Einstellungen auf `960 px` erweitert und 1-Klick-Button **„Alle Thumbnails neu generieren“** (`gal_acp_action=regen_thumbs`) ergänzt.
- **`tests/run_tests.php`:** Neuer Test **#192** für 480×360-Defaults, Cache-Busting `?v=` & `regenerateAllThumbnails()`.

### Geänderte Dateien (3 Dateien)
- `upload_files/plugins/gallery/GalleryService.php`
- `upload_files/plugins/gallery/GalleryAdminRenderer.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** Beide Dateien fehlerfrei (`264/264`).
- **Testsuite:** **192/192 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (853,9 KB) · `MyNextCMS-1.0.0.zip` (**2.884,9 KB**) · `MyNextCMS-Addon-gallery-1.0.0.zip` (**54,0 KB**).
- **Live-Regenerierung (`https://neu.mynextgaming.de/`):** Konfiguration auf `480×360 @ 90%` gesetzt, alle **309/309** Thumbnails in **10,92 s** fehlerfrei neu erzeugt (`ok=309, skipped=0, failed=0`, z. B. `89_shot0003.jpg` `100×56` → `480×270`, `498_Kerzenhalter_Bakelit.jpg` `100×75` → `480×360`, `500_20230822_131027.jpg` `135×180` → `270×360`), Cache-Busting `?v=` live verifiziert.


---

## Schritt 336 – 2026-12-30: Galerie-Statistik-Tab 1:1 (3-Spalten-KPI-Karten mit farbiger linker Kante & Großbuchstaben-Labels)

### Ziel
1:1-Angleichung der Galerie-Statistik (`/gallery?mode=stats`) an die Vorlage von `www.mynextgaming.de`: 3-Spalten × 2-Zeilen-KPI-Grid mit weißen abgerundeten Karten, farbiger linker 3px-Akzentkante (`grün` für Kategorien & Aktive Bilder, `gold` für Ø Bewertung, `dunkel` für Bildaufrufe, Kommentare & Uploader) und Großbuchstaben-Labels.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/gallery/Plugin.php` *(KPI-Grid auf 3 Spalten, linke Farbkanten `.is-green` / `.is-amber` / `.is-dark`, Großbuchstaben-Labels; weiße Header-Pill bei Benutzer-Galerien)*
- `tests/run_tests.php` *(neuer Test **#193**)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** `plugins/gallery/Plugin.php` fehlerfrei (`264/264`).
- **Testsuite:** **193/193 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (853,9 KB) · `MyNextCMS-1.0.0.zip` (**2.885,0 KB**) · `MyNextCMS-Addon-gallery-1.0.0.zip` (**54,1 KB**).
- **Live-Deploy (`https://neu.mynextgaming.de/`):** `Plugin.php` eingespielt (`OPCACHE_OK`); Live-Check auf `/gallery?mode=stats` bestätigt `HTTP 200` mit allen 6 KPI-Karten (`11`, `307`, `182.733`, `8,35 / 10 (48 Stimmen)`, `10`, `2`).


---

## Schritt 337 – 2026-12-30: Galerie-Favoriten & Bewertungen im `LegacyAddonImporter` (`pk__gal_favorites` & `pk__gal_rate`) + Live-Sync auf Staging

### Ziel
Übernahme der fehlenden Galerie-Favoriten (`pk__gal_favorites` → `mnc_plug_gallery_favorites`) und Bewertungs-Sperren (`pk__gal_rate` → `mnc_plug_gallery_ratings`) im Daten-Migrationsassistenten inkl. User-/Bild-Mapping & Idempotenz sowie Live-Sync auf `https://neu.mynextgaming.de/`.

### Geänderte Dateien (3 Dateien)
- `upload_files/plugins/legacy-importer/LegacyAddonImporter.php` *(`gallery_favorites` & `gallery_ratings` in `sourceDefs()`, `targetTables()` und `importGallery()` ergänzt)*
- `upload_files/plugins/legacy-importer/Plugin.php` *(Modul- & Bericht-Labels ergänzt)*
- `tests/run_tests.php` *(neuer Test **#194**)*

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** Beide Dateien fehlerfrei (`264/264`).
- **Testsuite:** **194/194 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (853,9 KB) · `MyNextCMS-1.0.0.zip` (**2.885,4 KB**) · `MyNextCMS-Addon-legacy-importer-1.0.0.zip` (**30,5 KB**).
- **Live-Deploy & Sync (`https://neu.mynextgaming.de/`):** Alle **4/4** Favoriten (`Jockel`: `Zari`, `Paul`, `Georgie`; `evolution`: `Georgie`) und **48/48** Bewertungen übernommen (`errors=[]`); `/gallery?mode=favorites` zeigt für `Jockel` alle **3** Favoriten (`HTTP 200`).


---

## Schritt 338 – 2026-12-30: Galerie-Tabs, Aktions-Pills & Upload-Dropzone CSS-Spezifität gegen Theme-Overrides (`plugins/gallery/Plugin.php`)

### Ziel
Behebung der durch `body.mnc-mng-body a` & `.mnc-mng-body input/select/textarea` aus `themes/mynextgaming/theme.css` überschriebenen Tab-Buttons, Aktions-Pills und Upload-Formularfelder sowie 1:1-Anpassung der Upload-Seite (`/gallery?mode=upload`) an die Vorlage von `www.mynextgaming.de`.

### Änderungen
- **`upload_files/plugins/gallery/Plugin.php`:**
  - Spezifische Selektoren (`.mnc-gal-shell a.mnc-gal-tab`, `.mnc-gal-shell a.mnc-gal-pill-btn`, `.mnc-gal-shell a.mnc-gal-act-btn`, `.mnc-gal-shell a.mnc-gal-hero-cta`, `.mnc-gal-shell .mnc-gal-up-inp`) mit `!important`-Farben/Text-Decoration gegen `body.mnc-mng-body a` aus `theme.css`.
  - Tab-Pills im hellgrünen 1:1-Look (`#f3f8f4`, dunkler fetter Text, kein Hover-Underline, aktiver Tab grün mit weißem Text) + untere Trennlinie unter `.mnc-gal-navstrip` und dezent abgesetzter `.mnc-gal-inner`-Fläche.
  - Upload-Dropzone mit zentrierter weißer Dateiwahl-Box (`.mnc-gal-filebox`) und abgerundeten 8px-Formularfeldern.
- **`tests/run_tests.php`:** Neuer Test **#195**.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/gallery/Plugin.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** `plugins/gallery/Plugin.php` fehlerfrei (`264/264`).
- **Testsuite:** **195/195 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (853,9 KB) · `MyNextCMS-1.0.0.zip` (**2.885,6 KB**) · `MyNextCMS-Addon-gallery-1.0.0.zip` (**54,2 KB**).
- **Live-Deploy (`https://neu.mynextgaming.de/`):** `Plugin.php` eingespielt (`OPCACHE_OK`); Live-Check auf `/gallery?mode=upload` bestätigt `HTTP 200`, `TAB_SPEC=YES`, `FILEBOX_CSS=YES`, `has_active_upload_tab=true`.



---

## Schritt 339 – 2026-12-30: Galerie-Header im MyNextCMS-Look (`Suche` allein in Zeile 2) + Nachzug der 7 Squad-Banner & 4 Turnier-Spiel-Icons auf Staging

### Ziel
1. Kombination des heute erarbeiteten Galerie-Layouts (vertikale 148px-Kategorie-Karten, scharfe 480×360-Thumbnails, Einzelbild + BBCode-Editor, 3-Spalten-Statistik, Upload-Dropzone, 7/7 E-Cards, 4/4 Favoriten) mit dem gewünschten MyNextCMS-Galerie-Header (dunkelgrüner Balken mit Akzent-Linie, transparente Statistik-Pill, weißer `[Upload-Icon] + Hochladen`-Button, weiße grünbeschriftete Tab-Pills), wobei gezielt **nur `Suche`** in der zweiten Tab-Reihe steht.
2. Übernahme der auf `https://neu.mynextgaming.de/` fehlenden Original-Medien für `/squads` (7 Squad-Banner) und `/tournaments` (4 Turnier-Spiel-Icons).

### Änderungen
- **`upload_files/plugins/gallery/Plugin.php`:**
  - `.mnc-gal-hero` (`border-bottom: 2px solid var(--mnc-accent,#249e46)`), transparente Pill `.mnc-gal-hero-pill` (`rgba(255,255,255,0.16)`), weißer CTA-Button `.mnc-gal-hero-cta` mit `Icons::svg('upload', 15) . ' + Hochladen'` und weiße Tab-Pills mit grüner Schrift (`var(--mnc-primary)`).
  - Tab-Reihenfolge angepasst (`+ Hochladen` vor `Suche`), `<span class="mnc-gal-tab-break" aria-hidden="true"></span>` (`flex-basis: 100%; height: 0;`) vor `Suche` sowie kompaktes `gap: 5px; padding: 5px 10px; white-space: nowrap;`, sodass alle 10 Haupttabs in Reihe 1 passen und nur `Suche` in Reihe 2 steht.
- **`tests/run_tests.php`:** Test **#190** auf den neuen Header & `.mnc-gal-tab-break` vor `Suche` aktualisiert.
- **Staging-Medien-Sync (`https://neu.mynextgaming.de/`):**
  - Alle **7/7 Squad-Banner** (`856×60`: `2_Squad_clanleader.jpg`, `3_Squad_warorga.jpg`, `4_Squad_fullmember.jpg`, `6_Squad_inaktive.jpg`, `7_Squad_trialmember.jpg`, `8_Squad_mng4fun.jpg`, `9_Squad_funnyteam.jpg`) 1:1 aus `/home/trmqwcje/public_html/php85-mynextgaming/images/` nach `uploads/squads/banners/` übernommen.
  - Alle **4/4 Turnier-Spiel-Icons** (`16×16`: `1_1684_game_cod4.png`, `2_3209_game_cod6.png`, `3_4676_game_cod_black_ops_1.jpg`, `4_9966_game_mw3_icon1.png`) 1:1 nach `uploads/tournaments/games/` übernommen.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/gallery/Plugin.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint:** `plugins/gallery/Plugin.php` fehlerfrei (`264/264`).
- **Testsuite:** **195/195 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (258 Dateien, 853,9 KB) · `MyNextCMS-1.0.0.zip` (370 Dateien, **2.885,7 KB**) · `MyNextCMS-Addon-gallery-1.0.0.zip` (**54,3 KB**).
- **Live-Verifikation (`https://neu.mynextgaming.de/`):**
  - `/gallery`: `HTTP 200`, `35` Bilder, `0` defekt (`TAB_BREAK=YES`, `TRANS_PILL=YES`, `SEARCH_ROW2=YES`)
  - `/squads`: `HTTP 200`, `52` Bilder, `0` defekt (alle **7/7** Squad-Banner sichtbar)
  - `/tournaments`: `HTTP 200`, `22` Bilder, `0` defekt (alle **10/10** Spiel-Icon-Referenzen geladen)
  - Dropdown **`Clan → Clanregeln`** (`mnc_nav_items.id = 38`): von `index.php?route=faq` auf die Inhalts-Seite `index.php?route=page&slug=clanregeln` (`mnc_contents.id = 65`) umgestellt (`HTTP 200`, BBCode vollständig gerendert)



---

## Schritt 340 – 2026-12-30: Live-Sync Galerie & Importer auf `http://mynextcms.de/` (inkl. 480×360-Thumbnails) + Dropdown `Clan → Clanregeln` auf FAQ-Einzelantwort (beide Instanzen)

### Ziel
1. Vollständiger Code- & Thumbnail-Sync aller heutigen Galerie- und Importer-Anpassungen (Schritte 331–339) auf **`http://mynextcms.de/`** (und Alias `mynextcms.com`), sodass beide Instanzen exakt denselben aktuellen Stand tragen.
2. Umstellung des Dropdown-Punkts **`Clan → Clanregeln`** auf beiden Instanzen auf die direkt geöffnete FAQ-Antwort **„Clan Regeln?“** (`§ 1.` bis `§ 15.`, nach Nutzer-Screenshot `08-54-51`) statt der gesamten FAQ-Übersicht.

### Durchgeführte Live-Änderungen
- **Code-Sync auf `http://mynextcms.de/` (5 Dateien):**
  - `plugins/gallery/Plugin.php`
  - `plugins/gallery/GalleryService.php`
  - `plugins/gallery/GalleryAdminRenderer.php`
  - `plugins/legacy-importer/LegacyAddonImporter.php`
  - `plugins/legacy-importer/Plugin.php`
- **480×360-Thumbnail-Regenerierung auf `http://mynextcms.de/`:**
  - Galerie-Konfiguration auf `thumb_width = 480`, `thumb_height = 360`, `thumb_quality = 90` gesetzt und alle **307/309** Thumbnails in 17 s neu generiert (`ok=307, skip=2, fail=0`, Cache-Busting `?v=` aktiv).
- **Dropdown-Menü `Clan → Clanregeln` (`mnc_nav_items.id = 38`, `min_role = guest`, `is_active = 1`):**
  - `https://neu.mynextgaming.de/`: `index.php?route=faq&cat=5&id=40` (`/faq?cat=5&id=40`)
  - `http://mynextcms.de/`: `index.php?route=faq&cat=1&id=20` (`/faq?cat=1&id=20`)

### Verifikation
- **Codebasis & Tests:** unverändert **264/264** PHP-Dateien lint-frei · **195/195** Tests bestanden (`0` Warnungen) · alle Release-ZIPs aktuell.
- **Live-Verifikation (`http://mynextcms.de/`):**
  - `/` (`HTTP 200`): `CLANREGELN_LINK=/faq?cat=1&id=20`
  - `/gallery` (`HTTP 200`): `35` Bilder, `0` defekt, `HAS_148PX=YES`, `SEARCH_ROW2=YES`, `CACHEBUST=YES`
  - `/gallery?mode=stats` (`HTTP 200`): `KPI_3COL=YES`
  - `/faq?cat=1&id=20` (`HTTP 200`): `PARA1=YES`, `PARA15=YES`
- **Live-Verifikation (`https://neu.mynextgaming.de/`):**
  - `/faq?cat=5&id=40` (`HTTP 200`): `PARA1=YES`, `PARA15=YES`, `HAS_AKTIV=YES`



---

## Schritt 341 – 2026-12-30: Gameserver-Navbox 3D-Glanz-Icons (Konsole + Server-Tower), CoD2-Join-URL & Forenregeln in `/rules` (beide Instanzen)

### Ziel
1. Ersatz der flachen Linien-Icons in der linken **Server**-Seitenbox (`gameserver-control`) durch 100 % eigenständige 16×16 Clean-Room 3D-Glanz-SVGs nach Nutzer-Screenshot `08-57-46` (Terminal mit blauem Pfeil zum Beitreten + Server-Tower mit grüner Status-LED neben *Details anzeigen*) sowie Ergänzung der `cod2://`-Join-URL für Server #2 (`Call of Duty 2`).
2. Befüllung der Seite `/rules` (*Nutzungs- & Community-Regeln*, Config-Key `legal_rules`) mit den echten `my.Next Gaming - Foren Regeln` (`§ 1 ~ Allgemeine Regeln` bis `§ 6.1 Abbau von Verwarnungen`, nach Nutzer-Screenshots `09-01-03` → `09-01-46`) auf beiden Live-Instanzen.

### Änderungen
- **`upload_files/plugins/gameserver-control/GameserverService.php`:**
  - `svgIcon('monitor', 16)`: 100 % Clean-Room 3D-Konsole (`>_`) mit silbernem Rahmen, dunklem Screen & blauem 3D-Pfeil (eindeutige Gradient-IDs pro Aufruf).
  - `svgIcon('info', 16)`: 100 % Clean-Room 3D-Server-Tower mit seitlicher 3D-Kante, Laufwerksschlitzen & grüner Status-LED.
  - `defaultJoinUrl()`: Unterstützung für `Call of Duty 2` / `cod2` (`cod2://host:port`) ergänzt.
- **`upload_files/plugins/gameserver-control/Plugin.php`:**
  - Server-Navbox (`renderWidget`) auf `16 px` 3D-Icons umgestellt und `$mapGame` (aus Live-Query `gamename` mit Fallback auf `$srv['game']`) an `defaultJoinUrl()` übergeben (ebenso in der Kartenansicht `/servers`).
- **`tests/run_tests.php`:** Neuer Test **#196** für 3D-Clean-Room-SVGs, eindeutige Gradient-IDs & `cod2://`-Join-URL.
- **Live-Config (`legal_rules`, Gruppe `legal`):** Auf `https://neu.mynextgaming.de/` (aus FAQ `#39`) und `http://mynextcms.de/` (aus FAQ `#19`) mit den vollständigen `my.Next Gaming - Foren Regeln` (`2.790` Zeichen) befüllt.

### Geänderte Dateien (3 Dateien)
- `upload_files/plugins/gameserver-control/GameserverService.php`
- `upload_files/plugins/gameserver-control/Plugin.php`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint:** Beide geänderten Dateien fehlerfrei (`264/264`).
- **Testsuite:** **196/196 bestanden**, `0` fehlgeschlagen, `0` Runtime-Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (258 Dateien, 853,9 KB) · `MyNextCMS-1.0.0.zip` (370 Dateien, **2.886,2 KB**) · `MyNextCMS-Addon-gameserver-control-1.0.0.zip` (**51,0 KB**).
- **Live-Verifikation (beide Instanzen):**
  - `https://neu.mynextgaming.de/`: `/` (`HTTP 200`, `COD4=YES`, `COD2=YES`, `3D_MON=YES`, `3D_SRV=YES`) · `/rules` (`HTTP 200`, `HAS_P1=YES`, `HAS_P61=YES`, `HAS_EMPTY=NO`)
  - `http://mynextcms.de/`: `/` (`HTTP 200`, `COD4=YES`, `COD2=YES`, `3D_MON=YES`, `3D_SRV=YES`) · `/rules` (`HTTP 200`, `HAS_P1=YES`, `HAS_P61=YES`, `HAS_EMPTY=NO`)



---

## Schritt 342 – 2026-12-30: Forum-Ankündigungen (`pk__foruminfo` → `mnc_forum_notices`) im `LegacyImporter` & Live-Import auf Staging

### Ziel
Übernahme der fehlenden Foren-Hinweisbox **„Ankündigungen, Hinweise, Informationen & Regeln“** (*Bildgröße*, *Bilder hochladen*, *Videos einbinden*, *Forenregeln*, nach Nutzer-Screenshot `09-06-09`) aus `pk__foruminfo` in `mnc_forum_notices` inkl. automatischem FAQ-Link-Mapping & Idempotenz im Daten-Migrationsassistenten.

### Änderungen
- **`upload_files/plugins/legacy-importer/LegacyImporter.php`:**
  - `forum_notices` (`['foruminfo', 'forum_notices']`) in `inspectSource()`, `run()` und neuer Methode `importForumNotices()` ergänzt.
  - Löst `?path=faq...&catid=X&answer=Y` automatisch über `mnc_plug_import_map` (`faq`/`faq_cat`) auf `index.php?route=faq&cat=<cid>&id=<fid>` auf, übernimmt `show_on_index` (`foruminfo_front`) sowie Board-Zuordnung und sichert Idempotenz (`entity_type = 'forum_notice'`).
- **`upload_files/plugins/legacy-importer/Plugin.php`:** Bericht-Label `'forum_notices' => 'Forum-Ankündigungen'` ergänzt.
- **`tests/run_tests.php`:** Neuer Test **#197**.

### Geänderte Dateien (3 Dateien)
- `upload_files/plugins/legacy-importer/LegacyImporter.php`
- `upload_files/plugins/legacy-importer/Plugin.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **197/197 bestanden**, `0` Warnungen.
- **Live-Deploy & Import (`https://neu.mynextgaming.de/` + Code-Sync `http://mynextcms.de/`):**
  - Alle **4/4 Forum-Ankündigungen** auf `neu.mynextgaming.de` importiert (`Bildgröße` → `cat=5&id=21`, `Bilder hochladen` → `cat=6&id=23`, `Videos einbinden` → `cat=6&id=22`, `Forenregeln` → `cat=5&id=39`, `show_on_index=1`).
  - Live-Check `/forum-board?id=2`: `HTTP 200`, `BOX=YES`, alle 4 Einträge sichtbar.


---

## Schritt 343 – 2026-12-30: Gameserver-Beitreten-Button auf `steam://connect/` umgestellt (beide Instanzen)

### Ziel
Behebung des wirkungslosen Server-Beitreten-Buttons (nach Nutzer-Screenshots `09-09-18` → `091113`): Umstellung von `cod4://`/`cod2://` (ohne Windows-Protokoll-Handler) auf funktionierendes **`steam://connect/<host>:<port>`**, sodass beim Klick sofort Steam startet.

### Änderungen
- **`upload_files/plugins/gameserver-control/GameserverService.php`:** `defaultJoinUrl()` erzeugt für Call of Duty 4, Call of Duty 2 sowie Source/CS2 standardmäßig `steam://connect/<host>:<port>`.
- **`tests/run_tests.php`:** Test **#196** auf `steam://connect/` für CoD4 & CoD2 aktualisiert.
- **Live-DB & Deploy (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** `GameserverService.php` deployt, `mnc_plug_gameservers.join_url` auf beiden Servern für `#1` (`steam://connect/88.99.10.130:28960`) & `#2` (`steam://connect/88.99.10.130:28965`) aktualisiert.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/gameserver-control/GameserverService.php`
- `tests/run_tests.php`

### Verifikation & Release-Build
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **197/197 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (258 Dateien, 853,9 KB) · `MyNextCMS-1.0.0.zip` (370 Dateien, **2.886,8 KB**) · `MyNextCMS-Addon-gameserver-control-1.0.0.zip` (`51,0 KB`) · `MyNextCMS-Addon-legacy-importer-1.0.0.zip` (**31,1 KB**).
- **Live-Verifikation (beide Instanzen):** `HTTP 200`, `STEAM_28960=YES`, `STEAM_28965=YES`, `OLD_COD4=NO`.



---

## Schritt 344 – 2026-12-30: CoD2-Gameserver-Beitreten auf `steam://run/2630//+connect%20...` umgestellt (beide Instanzen)

### Ziel
Behebung der Steam-Fehlermeldung *„Anw.-ID ungültig“* beim Klick auf den Beitreten-Button des Call-of-Duty-2-Servers (Port `28965`, klassischer Quake3-Server ohne Steam-A2S-AppID-Antwort, nach Nutzer-Screenshot `091645`).

### Änderungen
- **`upload_files/plugins/gameserver-control/GameserverService.php`:** `defaultJoinUrl()` liefert für Call of Duty 2 (`cod2`/`duty 2`) ab sofort `steam://run/2630//+connect%20<host>:<port>` (direkte Steam AppID `2630`), während CoD4X/Source weiterhin `steam://connect/<host>:<port>` nutzen.
- **`tests/run_tests.php`:** Test **#196** auf `steam://run/2630//+connect%2088.99.10.130:28965` aktualisiert.
- **Live-DB & Deploy (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** `GameserverService.php` deployt und `mnc_plug_gameservers.join_url` für Port `28965` auf `steam://run/2630//+connect%2088.99.10.130:28965` gesetzt.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/gameserver-control/GameserverService.php`
- `tests/run_tests.php`

### Verifikation & Release-Build
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **197/197 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`853,9 KB`) · `MyNextCMS-1.0.0.zip` (`2.886,8 KB`) · `MyNextCMS-Addon-gameserver-control-1.0.0.zip` (`51,0 KB`).
- **Live-Verifikation (beide Instanzen):** `HTTP 200`, `COD4_STEAM=YES`, `COD2_RUN2630=YES`.



---

## Schritt 345 – 2026-12-30: Gameserver-Detailseite mit Spielmodus-Anzeige & 1-Klick-`/connect`-Kopierbutton (beide Instanzen)

### Ziel
Erweiterung der Gameserver-Detailansicht (`/servers?id=1` & `?id=2`) um den aktuellen **Spielmodus** in Klartext (`Team Deathmatch (TDM)`, `Deathmatch (DM)`, `Search & Destroy (S&D)` usw.) sowie einen **1-Klick-Button „`/connect <host>:<port>` kopieren“** (neben `Per Steam beitreten`) für Spieler mit CD-/Retail-Version.

### Änderungen
- **`upload_files/plugins/gameserver-control/GameserverService.php`:** Neue Methode `formatGameType(string $raw): string` für saubere Klartext-Auflösung aller gängigen CoD-/Quake3-Spielmodi (`war`/`tdm`, `dm`/`ffa`, `sd`, `dom`, `koth`/`hq`, `sab`, `ctf`, `bel`, `re`, `gun`).
- **`upload_files/plugins/gameserver-control/Plugin.php`:** In `renderServerDetail()` Spielmodus-Zeile (`<tr><td>Spielmodus:</td><td>...`) inkl. Kürzel in Klammern, Untertitel-Ergänzung unter IP sowie Aktionszeile mit `Per Steam beitreten` + `data-mnc-copy-connect` (Zero-Dependency Clipboard-Kopieren mit `✓ Kopiert!`-Feedback) ergänzt.
- **`tests/run_tests.php`:** Neuer Test **#198**.

### Geänderte Dateien (3 Dateien)
- `upload_files/plugins/gameserver-control/GameserverService.php`
- `upload_files/plugins/gameserver-control/Plugin.php`
- `tests/run_tests.php`

### Verifikation & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **198/198 bestanden**, `0` Warnungen.
- **Live-Deploy & Check (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** `/servers?id=1` & `?id=2` auf beiden Servern `HTTP 200`, `MODE_ROW=YES`, `TDM_OR_DM=YES`, `COPY_BTN=YES`, `STEAM_BTN=YES`.


---

## Schritt 346 – 2026-12-30: FAQ-Include-Token-Mapping (`{faq_incl_01..03}`) im `LegacyImporter` + FAQ-Bereinigung auf Staging

### Ziel
Behebung des Roh-Platzhalters `{faq_incl_01}` in **Die Standard BB-Code-Funktionen** sowie Bereinigung der doppelten Seed-FAQ-Kategorien (`8 Kategorien · 40 Fragen` → `4 Kategorien · 20 Fragen`, nach Nutzer-Screenshot `09-24-34`) auf `https://neu.mynextgaming.de/`.

### Änderungen
- **`upload_files/plugins/legacy-importer/LegacyImporter.php`:** In `importFaqs()` automatische Konvertierung von `{faq_incl_01}` → `{mnc_faq_bbcode_standard}`, `{faq_incl_02}` → `{mnc_faq_bbcode_extended}` und `{faq_incl_03}` → `{mnc_faq_bbcode_videos}` (inkl. Bereinigung veralteter `<img src="images/faq/...">`-Untertitel).
- **`tests/run_tests.php`:** Neuer Test **#199**.
- **Staging-Bereinigung (`https://neu.mynextgaming.de/`):**
  - 4 doppelte Seed-Kategorien (`id 1..4`) & 20 Seed-FAQs (`id 1..20`) entfernt (`cats_after = 4`, `faqs_after = 20`, Sortierung `10/20/30/40`; alle bestehenden Links wie `Clan → Clanregeln` `cat=5&id=40` & alle 4 Forum-Ankündigungen `cat=5/6 & id=21/23/22/39` bleiben 100 % gültig).
  - `#37`, `#38`, `#22` auf `{mnc_faq_bbcode_standard}`, `_extended`, `_videos` umgestellt (`leftover_incl = 0`).
  - Alle 10 Einträge unter **Persönlicher Bereich** (`#27`–`#36`) sauber auf `[icon=...]` 3D-Glanz-Tokens umgestellt (0 Alt-Pfade).

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/legacy-importer/LegacyImporter.php`
- `tests/run_tests.php`

### Verifikation & Release-Build
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **199/199 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`853,9 KB`) · `MyNextCMS-1.0.0.zip` (**2.887,8 KB**) · `MyNextCMS-Addon-gameserver-control-1.0.0.zip` (**51,9 KB**) · `MyNextCMS-Addon-legacy-importer-1.0.0.zip` (**31,2 KB**).
- **Live-Verifikation (`https://neu.mynextgaming.de/`):** `/faq?cat=6&id=37`, `?cat=6&id=38`, `?cat=6&id=22`, `?cat=5&id=40` alle `HTTP 200`, `RAW_INCL=NO`, `HAS_BB_CARD=YES`, `HAS_4CATS=YES`.



---

## Schritt 347 – 2026-12-30: Smartphone-Popup-Viewport-Fix (Samsung Browser / `visualViewport`), Mobiles `overflow-x: clip` & Squad-Statistik-Tabelle `.is-kv` (200/200 Tests!)

### Ziel
Behebung des im Samsung Browser auf Smartphones rechts aus dem Viewport ragenden Gast-Popups (*„Noch nicht registriert...“*, Text & Schließen-`×` abgeschnitten) sowie der rechts nicht vollen Breite der 2-Spalten-Statistik-Tabelle (`Benutzer- & Avatar-Details`, nach Nutzer-Screenshot `Screenshot_20261230_093330_Samsung Browser.jpg`).

### Änderungen
- **`upload_files/plugins/popup-generator/PopupService.php`:**
  - `.mnc-pop-txt` um `word-wrap: break-word; overflow-wrap: anywhere;` ergänzt.
  - `@media(max-width:900px)` auf `max-width: min(380px, calc(100vw - 20px)) !important; box-sizing: border-box !important;` gehärtet.
  - JS-Positionierung (`syncPos()`): Hängt das Popup auf Mobilgeräten (`<= 900 px`) direkt an `document.body` statt `.mnc-mng-shell` und richtet `left` & `width` live nach `window.visualViewport` (`resize`/`scroll`/`orientationchange`) aus, sodass Text und roter `×`-Button auch bei Zoom oder breitem Layout immer 100 % sichtbar sind.
- **`upload_files/themes/mynextgaming/theme.css`:**
  - Im `@media (max-width: 1024px)` `overflow-x: clip; max-width: 100%;` für `html`, `body.mnc-mng-body`, `.mnc-mng-shell`, `.mnc-mng-portal` und die 3 Spalten ergänzt.
- **`upload_files/plugins/clan-squads/Plugin.php` & `SquadService.php`:**
  - Statistik-Detailtabelle mit `.mnc-sq-tbl.is-kv` (`display: table; width: 100%;`) auch unter `860 px` über volle Kartenbreite.
- **`tests/run_tests.php`:** Neuer Test **#200** (Meilenstein **200/200**!).

### Geänderte Dateien (5 Dateien)
- `upload_files/plugins/popup-generator/PopupService.php`
- `upload_files/themes/mynextgaming/theme.css`
- `upload_files/plugins/clan-squads/Plugin.php`
- `upload_files/plugins/clan-squads/SquadService.php`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **200/200 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`853,9 KB`) · `MyNextCMS-1.0.0.zip` (**2.888,2 KB**) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (`1.218,8 KB`) · `MyNextCMS-Addon-popup-generator-1.0.0.zip` (**16,8 KB**) · `MyNextCMS-Addon-clan-squads-1.0.0.zip` (`31,6 KB`).
- **Live-Deploy & Check (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** Alle 4 Dateien auf beiden Servern aktiv (`OPCACHE_OK`, `HTTP 200`, `POP_VV=YES`, `POP_100VW=YES`).



---

## Schritt 348 – 2026-12-30: 14-Seiten Smartphone-Audit (390×844 Samsung-Browser-Emulation) & Mobile-Fixes für Topbar, Hauptnavigation, Memberliste & Turnierübersicht

### Ziel
Systematische End-to-End-Prüfung aller 14 Hauptseiten im echten **390×844 Smartphone-Viewport** (Headless-Edge CDP mit `mobile: true`, Samsung-Browser-User-Agent, Overflow-Messung & Retina-Screenshots) und Behebung aller gefundenen Mobile-Darstellungsfehler (nach Nutzer-Screenshot `094203`).

### Gefundene & behobene Punkte
1. **`upload_files/themes/mynextgaming/theme.css`:**
   - **Mobile Hauptnavigation (`<= 1024 px`):** `.mnc-mng-nav-pill .mnc-dropdown-bar` auf `flex-wrap: wrap; justify-content: center;` umgestellt (statt `nowrap`), `.mnc-mng-navbar` mit sauberem grünem Verlauf und `.mnc-submenu` mit `max-width: calc(100vw - 24px)` – alle Menüpunkte sind mobil komplett sichtbar, nichts wird links/rechts abgeschnitten.
   - **Mobile Gast-Topbar (`<= 680 px`):** Durchgehender grüner Verlauf statt verzerrtem 37px-`top.jpg`, `Gast`-Pill bleibt in Zeile 1 rechts (`order: 2; margin-left: auto;`), Login-Formular klappt erst sauber darunter auf (`order: 3`) mit feiner Trennlinie.
2. **`upload_files/plugins/clan-squads/SquadService.php`:**
   - `loading="lazy"` bei Squad-Bannern und Spiele-Icons entfernt (sofortiges Laden ohne schwarzen Balken / 1px-Platzhalter auf dem Handy) sowie `.mnc-sq-games { min-width: 108px; }` & `.mnc-sq-game-img { min-width: 20px; flex-shrink: 0; object-fit: contain; }`, damit die Spiele-Icons mobil nicht mehr zu dünnen Strichen gequetscht werden.
3. **`upload_files/plugins/clan-tournaments/TournamentFrontendRenderer.php`:**
   - `@media(max-width:640px)`-Regeln für kompaktere Zellabstände & Fortschrittsbalken in `.mnc-ct-tbl`, sodass `Game`, `Turniertitel`, `Status` und `Spieler` (`32 / 32`) auf 390 px vollständig ohne Abschneiden im Blickfeld liegen.
4. **`tests/run_tests.php`:** Test **#200** um alle Mobile-Audit-Prüfungen erweitert.

### Geänderte Dateien (4 Dateien)
- `upload_files/themes/mynextgaming/theme.css`
- `upload_files/plugins/clan-squads/SquadService.php`
- `upload_files/plugins/clan-tournaments/TournamentFrontendRenderer.php`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **200/200 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`853,9 KB`) · `MyNextCMS-1.0.0.zip` (**2.888,4 KB**) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (**1.218,9 KB**) · `MyNextCMS-Addon-clan-squads-1.0.0.zip` (`31,6 KB`) · `MyNextCMS-Addon-clan-tournaments-1.0.0.zip` (**102,5 KB**).
- **Live-Deploy (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** Alle 3 Dateien auf beiden Servern aktiv (`OPCACHE_OK`).
- **390×844 Smartphone-Emulations-Audit (14/14 Seiten bestanden):** Startseite, Galerie, Einzelbild, Memberliste, Statistik, Forum, Board, Serverliste, Server-Detail, Turniere, Warplaner, FAQ BB-Codes, Videos & Gästebuch – überall `vw=390, sw=390, bw=390, overflow=no`, `pop=[10..380 (ok=YES)]` und visuelle Re-Verifikation von `squads` & `tournaments` bestätigt.



---

## Schritt 349 – 2026-12-30: Mobile 2-Button-Steuerung (`≡ Menü` & `☷ Boxen`) für `themes/mynextgaming` (Hell & Dunkel, 1:1 wie Nutzer-Vorlage `095436`)

### Ziel
Umstellung der Smartphone-Ansicht (`<= 1024 px`) im Theme `mynextgaming` auf die vom Nutzer gewünschte, aufgeräumte **2-Button-Steuerung** (`≡ Menü` & `☷ Boxen`, nach Screenshot `095436`), sodass Mobilbesucher sofort den Hauptinhalt sehen und Navigation (inkl. Touch-Untermenüs) sowie alle Seitenboxen per 1-Klick-Toggle direkt oben ein-/ausblenden können (Desktop `> 1024 px` bleibt 100 % unverändert).

### Änderungen
- **`upload_files/themes/mynextgaming/views/layout.php`:**
  - `.mnc-mng-mobbar` mit `#mncMobMenuBtn` (`≡ Menü`, Clean-Room SVG) und `#mncMobBoxesBtn` (`☷ Boxen`, Clean-Room SVG) direkt über `<nav id="mncMobNav">`.
  - Zero-Dependency Vanilla-JS vor `</body>`: gegenseitiges Ein-/Ausklappen von `#mncMobNav.is-mob-open` und `#mncPortal.is-boxes-open`, Touch-Untermenü-Toggle (`.has-sub.is-sub-open`: 1. Tipp klappt Untermenü auf, 2. Tipp öffnet Ziel) und `Escape`-Schließen.
- **`upload_files/themes/mynextgaming/theme.css`:**
  - `.mnc-mng-mobbar` auf Desktop `display: none`; unter `<= 1024 px` 2-spaltiges Grid mit weißen abgerundeten Schatten-Buttons (`.is-active` in Theme-Grün, volle Hell-/Dunkelmodus-Unterstützung).
  - Vertikales Akkordeon-Menü mit eingerückten Untermenüs statt überlappendem `position: absolute`; Seitenboxen standardmäßig eingeklappt und bei `.is-boxes-open` direkt oben über dem Hauptinhalt (`order: 3` für `.mnc-mng-col-main`).
- **`tests/run_tests.php`:** Test **#200** um die 2-Button-Mobile-Steuerung (`mncMobMenuBtn`, `mncMobBoxesBtn`, `.mnc-mng-mobbar`, `.is-boxes-open`, `is-sub-open`) erweitert.

### Geänderte Dateien (3 Dateien)
- `upload_files/themes/mynextgaming/views/layout.php`
- `upload_files/themes/mynextgaming/theme.css`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **200/200 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`853,9 KB`) · `MyNextCMS-1.0.0.zip` (**2.889,4 KB**) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (**1.219,9 KB**).
- **Live-Deploy & Interaktiver 390×844 Smartphone-Test (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** Alle 3 Zustände (`geschlossen`, `Menü + Clan-Untermenü offen`, `Boxen offen`) per CDP-Emulator visuell abgenommen (`OPCACHE_OK`).



---

## Schritt 350 – 2026-12-30: Laberecke (Shoutbox) – 100 % Eingabefeld-Breite in der Smartphone-Boxen-Ansicht

### Ziel
Behebung der zu schmalen Laberecke-Eingabefelder (`150px` Desktop-Sidebar-Breite) im mobilen Boxen-Drawer (`<= 1024 px`, nach Nutzer-Screenshot `100152.png`), sodass Name-, Textfeld, Smilie-Leiste und Beitragsliste auf Smartphones die volle Breite nutzen.

### Änderungen
- **`upload_files/plugins/shoutbox/Plugin.php`:**
  - Responsive Regel `@media(max-width:1024px){.mnc-lb-field,.mnc-lb-sm-box,.mnc-lb-list{max-width:100% !important;width:100% !important;box-sizing:border-box;}}` ergänzt (Desktop-Sidebar bleibt 1:1 unverändert).
- **`tests/run_tests.php`:** Test **#200** um Prüfung `200.5` für die mobile 100-%-Breite der Laberecke erweitert.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/shoutbox/Plugin.php`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **200/200 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0.zip` (`2.889,5 KB`) · `MyNextCMS-Addon-shoutbox-1.0.0.zip` (`35,4 KB`).
- **Live-Deploy (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** Auf beiden Servern aktiv (`OPCACHE_OK`, `HTTP 200`, `SB_MOB100=YES`).



---

## Schritt 351 – 2026-12-30: Kniffel-Spielbrett mobil 1:1 optimiert (2-Spalten-Spielzettel, alle 5 Würfel + `Würfeln`-Button & vollständiger Header)

### Ziel
Anpassung des Kniffel-Spiel-Popups (`?route=kniffel-popup`) auf Smartphones (`<= 640 px`) nach den Nutzer-Screenshots `100253.png` (Ist) und `100352.png` (Soll): alle 5 Würfel + goldener `Würfeln`-Button vollständig in einer Zeile, `↻ Neues Spiel` + Ton-Button ohne Abschneiden sowie `Linker Bereich` & `Rechter Bereich` kompakt nebeneinander in 2 Spalten auf einen Blick (Desktop `> 640 px` bleibt 100 % unverändert).

### Änderungen
- **`upload_files/plugins/games-kniffel/KniffelRenderer.php`:**
  - Entfernen der alten 1-Spalten-Stapelung `@media(max-width:600px){.mnc-kp-sheets{grid-template-columns:1fr;}}`.
  - Prozentuale `<colgroup>`-Spaltenbreiten (`42% / 22% / 36%` links, `46% / 19% / 35%` rechts) statt fixer Desktop-Pixelbreiten (`113/70/113px` & `130/59/107px`), sodass Buttons und Werte auf keiner Displaybreite mehr abgeschnitten werden.
  - Skalierbare Würfel-SVGs (`.mnc-kp-die svg{width:100%;height:100%;display:block;}`) und kompaktes `@media(max-width:640px)`- (+ `@media(max-width:370px)`-) Paket: reduzierte Außenabstände, 2-zeilige Topbar mit vollständig sichtbarem `↻ Neues Spiel` & Sound-Toggle, alle 5 Würfel (`38×38 px`, unter `370 px` `33×33 px`) + kompakter goldener `Würfeln`-Button in einer Zeile, 2-spaltiges Spielbrett (`minmax(0,1fr) minmax(0,1fr)`), kompakte Zeilenhöhen/Schriften, `★ Gesamtergebnis`-Leiste und nahtlose Sidebar darunter (`min-height: 0`).
- **`tests/run_tests.php`:** Neuer Test **#201** (`Kniffel-Popup mobil: 2-Spalten-Spielbrett, 5 Würfel + Roll-Button & Prozent-Colgroups`).

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/games-kniffel/KniffelRenderer.php`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **201/201 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`853,9 KB`) · `MyNextCMS-1.0.0.zip` (**2.890,0 KB**) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (`1.219,9 KB`) · `MyNextCMS-Addon-games-kniffel-1.0.0.zip` (**46,9 KB**).
- **Live-Deploy (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** Auf beiden Servern aktiv (`OPCACHE_OK`, `HTTP 200`, `MOB2COL=YES`, `PCTCOL=YES`).
- **Smartphone-CDP-Emulation (`390×844` & `360×800` auf `neu.mynextgaming.de`):** `vw=sw` (`overflow=false`), alle 5 Würfel (`dieW=38px`/`33px`) + `Würfeln`-Button (`rollRight=358`/`328`) + `Neues Spiel` + Sound-Button vollständig im Bild, `Linker Bereich` & `Rechter Bereich` sauber nebeneinander (`sameRowCols=true`, `footBottom=572px`) visuell per Retina-Screenshot bestätigt.



---

## Schritt 352 – 2026-12-30: Laberecke (Shoutbox) – Restzeichen-Label (`400 Zeichen`) & 100-%-Mobile-Härtung für Box + Formular

### Ziel
Verständliche Beschriftung des bisher nackten Restzeichen-Zählers (`400` → `400 Zeichen` inkl. Live-Update beim Tippen & Tooltip `Verbleibende Zeichen`) sowie zusätzliche Mobile-Härtung (`<= 1024 px`) für `.mnc-lb-box` & `.mnc-lb-form-wrap` inkl. touch-freundlicher Eingabefeld-/Button-Größe (nach Nutzerfrage zu Screenshot `100942.png`).

### Änderungen
- **`upload_files/plugins/shoutbox/Plugin.php`:**
  - `.mnc-lb-counter` zeigt initial `400 Zeichen` (mit `title="Verbleibende Zeichen"`) und aktualisiert per JS live als `<N> Zeichen`.
  - Mobile-Regel `@media(max-width:1024px)` auf `.mnc-lb-box`, `.mnc-lb-form-wrap`, `.mnc-lb-field`, `.mnc-lb-sm-box`, `.mnc-lb-list` (`max-width: 100% !important; width: 100% !important;`) ausgeweitet und Eingabefelder/Button mobil besser bedienbar gemacht (`14px` Schrift / `7px 9px` Padding).
- **`tests/run_tests.php`:** Test **#200.5** um Prüfung für `.mnc-lb-box`/`.mnc-lb-form-wrap` & `Zeichen`-Label erweitert.

### Geänderte Dateien (2 Dateien)
- `upload_files/plugins/shoutbox/Plugin.php`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **201/201 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0.zip` (**2.890,1 KB**) · `MyNextCMS-Addon-shoutbox-1.0.0.zip` (**35,5 KB**).
- **Live-Deploy (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** Auf beiden Servern aktiv (`OPCACHE_OK`, `HTTP 200`, `SB_MOB100=YES`, `SB_LBL=YES`).



---

## Schritt 353 – 2026-12-30: 30-Tage-Session-Persistenz (`gc_maxlifetime`, gleitende Verlängerung & „Angemeldet bleiben“ in Topbar/Widgets)

### Ziel
Behebung vorzeitiger automatischer Abmeldungen nach 24 Minuten Inaktivität oder Smartphone-Browser-Neustart (PHP-Default `gc_maxlifetime = 1440` sowie fehlendes `remember_me` im Topbar- & Widget-Login).

### Änderungen
- **`upload_files/app/Core/Session.php`:**
  - `PERSISTENT_LIFETIME = 2592000` (30 Tage), `REMEMBER_KEY = '_mnc_remember'`, `REFRESHED_AT_KEY = '_mnc_cookie_refreshed_at'`.
  - In `Session::start()`: `session.gc_maxlifetime = 2592000`, `gc_probability = 1`, `gc_divisor = 200`, automatische Anlage von `storage/sessions` (falls fehlend) sowie stündliche gleitende Verlängerung des `MNCSESSID`-Cookies für dauerhaft angemeldete Nutzer.
  - Neue Methode `Session::clearPersistent()` zum sauberen Zurücksetzen beim Logout.
- **`upload_files/app/Core/Auth.php` & `upload_files/app/Controllers/AuthController.php`:**
  - `logout()` ruft `Session::clearPersistent()` auf; `/login` setzt `remember_me` standardmäßig vorangehakt und nutzt `Session::PERSISTENT_LIFETIME`.
- **`upload_files/themes/mynextgaming/views/layout.php`, `upload_files/app/Services/WidgetRenderer.php`, `upload_files/plugins/top-login-bar/Plugin.php` & `upload_files/themes/default/views/auth/login.php`:**
  - Alle Schnell-Login-Formulare (Top-Leiste & Seitenbox-Widgets) senden `remember_me=1` mit.



---

## Schritt 354 – 2026-12-30: ACP Forenübersicht – Spalte „Umfrage“ mit Clean-Room Säulendiagramm-Icon & 1-Klick-Toggle

### Ziel
Ergänzung der fehlenden Spalte **`Umfrage`** in **ACP → Foren → Kategorie Übersicht** (`route=forum-boards`) nach Nutzer-Screenshot `11-17-10`, inklusive 1-Klick-Umschaltung der Umfrage-Berechtigung (`allow_polls`) pro Board.

### Änderungen
- **`upload_files/app/Models/Forum.php`:** Neue Methode `toggleBoardPolls(int $id): ?bool` (schaltet `allow_polls` in `settings_json` für Boards um, ignoriert Hauptkategorien sauber).
- **`upload_files/app/Admin/ForumAdminController.php`:** Neuer CSRF-geschützter POST-Handler `board_action = toggle_polls` inkl. Audit-Log & Flash-Meldung.
- **`upload_files/app/Admin/views/forum/boards.php`:** Spalte **`Umfrage`** zwischen `Themen` und `ID` mit buntem Clean-Room 16×16-Säulendiagramm-SVG (aktiv vollfarbig, deaktiviert ausgegraut, bei Hauptkategorien leer) als 1-Klick-Toggle-Button inkl. Rollen-Tooltip.
- **`tests/run_tests.php`:** Neuer Test **#202** (`30-Tage-Session-Persistenz & ACP Forenübersicht Spalte Umfrage`).

### Geänderte Dateien (Schritte 353 & 354 – 11 Dateien)
- `upload_files/app/Core/Session.php`, `upload_files/app/Core/Auth.php`, `upload_files/app/Controllers/AuthController.php`, `upload_files/app/Services/WidgetRenderer.php`
- `upload_files/app/Models/Forum.php`, `upload_files/app/Admin/ForumAdminController.php`, `upload_files/app/Admin/views/forum/boards.php`
- `upload_files/themes/mynextgaming/views/layout.php`, `upload_files/themes/default/views/auth/login.php`, `upload_files/plugins/top-login-bar/Plugin.php`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei (`10/10` geänderte Dateien `LINT_ERR=0`) · **202/202 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (**855,1 KB**) · `MyNextCMS-1.0.0.zip` (**2.891,3 KB**) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (`1.219,9 KB`) · `MyNextCMS-Addon-top-login-bar-1.0.0.zip` (`7,0 KB`).
- **Live-Deploy (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** Alle `10/10` Dateien auf beiden Servern aktiv (`OPCACHE_OK`, `SESS_WRITABLE=YES`, `HTTP 200`, `REM_TOP=YES`).



---

## Schritt 355 – 2026-12-30: ACP Forenübersicht – Umfrage-Mindestrolle direkt in der Spalte „Umfrage“ & konsistenter Fallback auf Schreibrechte

### Ziel
Direkte Anzeige der konfigurierten Umfrage-Mindestrolle (`min_role_polls`, in Rollen-Statusfarbe) neben dem Säulendiagramm-Icon in der Spalte **`Umfrage`** der ACP-Forenübersicht (analog zu *Anhänge*, *Leserechte*, *Schreibrechte* & *Themenrechte*) sowie konsistenter Fallback auf `min_role_post` statt pauschal `user`, falls bei einem Board keine eigene Umfrage-Rolle gesetzt ist.

### Änderungen
- **`upload_files/app/Admin/views/forum/boards.php`:** Spalte `Umfrage` (`120px`) zeigt `[Säulendiagramm-Icon] <Rolle in Statusfarbe>` (bei `allow_polls = true`) bzw. `[ausgegrautes Icon] aus` (bei `allow_polls = false`) weiterhin als 1-Klick-Toggle.
- **`upload_files/app/Models/Forum.php`:** `decodeBoardSettings()` nutzt `$defaultPost` (`min_role_post`) als konsistenten Standard für `min_role_polls` (wie bei `min_role_topic`).
- **`tests/run_tests.php`:** Test **#202.3** um Prüfung des Rollen-Labels in der Spalte `Umfrage` erweitert.

### Geänderte Dateien (3 Dateien)
- `upload_files/app/Admin/views/forum/boards.php`
- `upload_files/app/Models/Forum.php`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **202/202 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (**855,2 KB**) · `MyNextCMS-1.0.0.zip` (**2.891,4 KB**).
- **Live-Deploy (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** Beide Dateien auf beiden Servern aktiv (`2/2 OK`, `OPCACHE_OK`).



---

## Schritt 356 – 2026-12-30: Visuelles 6-Punkte-Audit-Paket (Desktop & Smartphone: Downloads, Kalender, Forum, Turniere, Galerie-Symbole & User Awards)

### Ziel
Nach einem vollständigen visuellen Screenshot-Audit über 22 Seiten auf Desktop (`1366×900`) und Smartphone (`390×844`) wurden alle 6 gefundenen Darstellungsfehler nach Nutzer-Freigabe sauber behoben (Desktop bleibt – außer den Galerie-Kategoriesymbolen – 100 % unverändert).

### Änderungen
1. **Download-/Link-/Inhaltsarchiv (`upload_files/assets/css/base.css`):** Unter `<= 760 px` `grid-template-columns: minmax(0, 1fr)` und `min-width: 0; max-width: 100%` für `.mnc-arch-filter-grid`, sodass Suchfeld, Kategorie-Dropdown, `Los`-Buttons und `Erweiterte Suche` mobil bündig passen.
2. **Eventkalender (`upload_files/plugins/calendar/Plugin.php`):** `.mnc-cal-panel .mnc-table-wrap` auf `overflow-x: auto; max-width: 100%;` gesetzt und mobil (`<= 640 px`) die Nebenspalten `Wochentag` & `Eingetragen` ausgeblendet, sodass `Datum`, `Typ` und `Beschreibung` komplett ohne Abschneiden auf `390 px` passen (`maxTbl: 515px → 345px`).
3. **Forenübersicht (`upload_files/assets/css/base.css`):** Unter `<= 640 px` stapelt `.mnc-f3-table:not(.mnc-f3-topics-table)` jede Board-Zeile sauber (Board-Icon unbeschnitten, Titel/Beschreibung auf voller Breite, *Letzter Beitrag* sauber darunter eingerückt).
4. **Turnierübersicht (`upload_files/plugins/clan-tournaments/TournamentFrontendRenderer.php`):** Hauptliste mit Klasse `is-list` und mobilem Typ-Badge (`.mnc-ct-mob-type`, *Team* / *Einzelspieler*) direkt unter dem Turniertitel; die 5. Spalte *Info* wird mobil ausgeblendet, sodass alle Spalten ohne Abschneiden im Viewport sitzen.
5. **Bildergalerie (`upload_files/plugins/gallery/Plugin.php`):** `.mnc-gal-cat-cov img.is-sym` (explizite Kategorie-Symbole aus `catimages/`) auf `object-fit: contain; padding: 12px; background: var(--mnc-surface-alt,#eef4f0);` umgestellt – echte Foto-Cover bleiben vollflächig `cover`.
6. **User Awards (`upload_files/plugins/user-awards/Plugin.php`):** Unter `<= 640 px` `.mnc-aw-chip` auf `width: 100%; flex: 1 1 100%;` für einheitliche Kartenbreiten.
- **`tests/run_tests.php`:** Neuer Test **#203** für alle 6 visuellen Fixes.

### Geänderte Dateien (6 Dateien)
- `upload_files/assets/css/base.css`
- `upload_files/plugins/calendar/Plugin.php`
- `upload_files/plugins/clan-tournaments/TournamentFrontendRenderer.php`
- `upload_files/plugins/gallery/Plugin.php`
- `upload_files/plugins/user-awards/Plugin.php`
- `tests/run_tests.php`

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei (`4/4` geänderte Plugin-PHP-Dateien `LINT_ERR=0`) · **203/203 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (**855,4 KB**) · `MyNextCMS-1.0.0.zip` (**2.891,7 KB**) · `MyNextCMS-Addon-calendar-1.0.0.zip` (**22,0 KB**) · `MyNextCMS-Addon-clan-tournaments-1.0.0.zip` (**102,6 KB**) · `MyNextCMS-Addon-gallery-1.0.0.zip` (`54,3 KB`) · `MyNextCMS-Addon-user-awards-1.0.0.zip` (`25,5 KB`).
- **Live-Deploy (`https://neu.mynextgaming.de/` & `http://mynextcms.de/`):** Alle `5/5` Dateien auf beiden Servern aktiv (`OPCACHE_OK`).
- **Visuelle CDP-Abnahme (`390×844` & `1366×900` auf `neu.mynextgaming.de`):** Alle 7 Kontroll-Screenshots (`downloads`, `calendar`, `forum`, `tournaments`, `gallery` Mobil+Desktop, `awards`) mit `0 px` Überlauf und sauberer Darstellung per Screenshot bestätigt.



---

## Schritt 357 – 2026-12-30: Produktiver Go-Live von `https://mynextgaming.de/` auf MyNextCMS 1.0!

### Ziel
Verlustfreier Produktiv-Umzug der Hauptdomain **`https://mynextgaming.de/`** vom alten PHPKIT 2.0.0 auf **MyNextCMS 1.0** (PHP 8.5.14) inklusive frischem Kniffel-Delta-Abgleich und vollständig erhaltenem Sofort-Rollback-Backup.

### Durchgeführte Schritte
1. **Kniffel-Delta-Abgleich (`pk__kitkniff_spiel` → `mnc_plug_kniffel_games`):** Alle **9/9** seit dem 28.12.2026 im Alt-System gespielten Kniffel-Partien (`paulbacke`: 340, 421, 271, 300, 445, 268, 264, 252 Pkt.; `Jockel`: 187 Pkt.) verlustfrei und duplikatfrei nachgezogen (`16.962 → 16.971` Spiele). Alle übrigen Bereiche (Benutzer 100/100, Forum 397/397, Inhalte 471/471, Galerie 309/309, Gästebuch 289/289, Laberecke 57/57) waren bereits 100 % synchron.
2. **Produktive Domain-Konfiguration (`trmqwcje_mynextcms`):** `site_url` auf **`https://mynextgaming.de`** (ohne `www`, nach Nutzer-Wunsch) und `site_url_alias` auf `https://www.mynextgaming.de` umgestellt + OPcache geleert (`0` verbliebene `neu.mynextgaming.de`-Reste in `mnc_config`).
3. **Document-Root-Umschaltung im cPanel (`SubDomain::changedocroot`):** Addon-Domain `mynextgaming.de` (`alt-php85`) von `/home/trmqwcje/public_html/php85-mynextgaming` auf **`/home/trmqwcje/public_html/mynextcms`** umgeschaltet (`result = 1`). Altes PHPKIT-Verzeichnis und Alt-DB `trmqwcje_php85mynextgaming` bleiben unangetastet als Sofort-Backup erhalten.
4. **Live-Abnahme (`https://mynextgaming.de/`):**
   - **18/18 Kernrouten `HTTP 200`** ohne PHP-Fehler (`/`, `/forum`, `/gallery`, `/squads`, `/servers`, `/tournaments`, `/wars`, `/kniffel`, `kniffel-popup`, `/imprint`, `/privacy`, `/rules`, `/downloads`, `/calendar`, `/voice`, `/rss`, `/sitemap.xml`, `/admin/index.php`).
   - **Cookie & HTTPS:** `Set-Cookie: MNCSESSID=...; path=/; secure; HttpOnly; SameSite=Lax`, `remember_me=1` aktiv.
   - **Server-Zugänge** (cPanel-Tokens für beide Server) bleiben auf ausdrücklichen Nutzer-Wunsch für schnelle Wartung & Weiterentwicklung aktiv.

### Nächster Fokus
Gemerkte 4-Punkte-Launch-Liste für das öffentliche **`mynextcms.de` / `mynextcms.com`** (DSGVO-/Daten-Reset auf neutrale Demo-Daten, SSL + Impressum/Datenschutz + SMTP, öffentlicher Download-Hub für Core/Komplett/25 Addons, Lizenz + `LICENSE`/`README.md`).



---

## Schritt 358 – 2026-12-30: Kanonische 301-Weiterleitung (`https://mynextgaming.de/`) & doppelten Startseiten-`<title>` behoben

### Ziel
1. Vermeidung doppelter Seitentitel (`my.Next Gaming – my.Next Gaming`) in beiden Core-Themes, wenn `$pageTitle` identisch zum `$siteName` ist.
2. Saubere kanonische 301-Weiterleitung (`http://` und `www.mynextgaming.de` → `https://mynextgaming.de/...`) in der Produktiv-`.htaccess` auf `mynextgaming.de` (Subdomain `neu.mynextgaming.de` und cPanel `alt-php85`-Handler bleiben unberührt).

### Änderungen
- **`upload_files/themes/default/views/layout.php` & `upload_files/themes/mynextgaming/views/layout.php`:** Prüft `mb_strtolower($rawPageTitle) !== mb_strtolower($siteName)`, bevor `– $siteName` angehängt wird.
- **Live-`.htaccess` (`/home/trmqwcje/public_html/mynextcms/.htaccess`):** Kanonische `301`-Rewrite-Regel für `(www.)?mynextgaming.de` → `https://mynextgaming.de%{REQUEST_URI}` ergänzt.
- **`tests/run_tests.php`:** Test **#203.6** ergänzt.

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **203/203 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`855,4 KB`) · `MyNextCMS-1.0.0.zip` (**2.891,8 KB**) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (**1.220,0 KB**).
- **Live-Verifikation:**
  - `http://mynextgaming.de/` → `301 → https://mynextgaming.de/`
  - `http://www.mynextgaming.de/forum` → `301 → https://mynextgaming.de/forum`
  - `https://www.mynextgaming.de/forum` → `301 → https://mynextgaming.de/forum`
  - `https://mynextgaming.de/` → `HTTP 200`, `<title>my.Next Gaming</title>`
  - `http://mynextcms.de/` → `2/2` Theme-Layouts synchron (`OPCACHE_OK`).



---

## Schritt 359 – 2026-12-30: Stammdaten, SEO-Meta-Angaben & Rechtstext-URLs auf `https://mynextgaming.de/` komplett abgeglichen

### Ziel
Vollständiger 1:1-Abgleich aller Stammdaten, SEO-Meta-Angaben, Titel-Präfix/-Suffix, persönlicher Wartungsmeldung und kanonischer Ohne-`www.`-URLs auf der Live-Seite `https://mynextgaming.de/`.

### Durchgeführte Änderungen (Live-DB `trmqwcje_mynextcms`)
1. **Stammdaten:** `site_url_alias = mynextgaming.de`, `site_default_title = my.Next Gaming`, `site_ticker_text` geleert (da eigenes `site-ticker`-Plugin läuft).
2. **SEO-Meta-Angaben (1:1 aus Alt-Bestand übernommen):** `meta_description` (231 Z.), `meta_keywords` (115 Z.), `meta_author`, `meta_author_email`, `meta_publisher`, `meta_copyright`, `meta_robots = all`, `meta_robots_revisit = 1 days` → live im `<head>` inkl. `og:title` & `og:description` verifiziert.
3. **Rechtstexte:** `https://www.mynextgaming.de` in `legal_imprint` & `legal_privacy` sauber auf `https://mynextgaming.de` (ohne `www.`) angeglichen.
4. **Titel & Wartung:** `site_title_prefix = "my.Next Gaming Multigamingclan · "`, `site_title_suffix = " seit 2008"` & bereinigte persönliche `site_maintenance_msg` (324 Z.) eingetragen + OPcache geleert.



---

## Schritt 360 – 2026-12-30: Fehlende 28 MP4-Videos (`6,42 GB`) auf `mynextgaming.de` verlustfrei nachgezogen & Video-Seitenbox gegen fehlende Dateien abgesichert

### Ziel
Behebung der Browser-Fehlermeldung *„Kein Video mit unterstütztem Format und MIME-Typ“* im Seitenbox-Widget `Videos` (Nutzer-Screenshot `12-32-18`, Video `COD-Elite`): Ursache waren 28 größere `.mp4`-Dateien (`120–180 MB`, gesamt `6,42 GB`) aus `/php85-mynextgaming/mvs/videos/`, die beim Erstkopieren noch fehlten.

### Durchgeführte Maßnahmen
1. **Vollständiger Medien-Sync auf `mynextgaming.de`:** Alle 28 fehlenden MP4-Dateien (inkl. `codelite-tio-preview.mp4`, `127,2 MB`) per POSIX-Hardlink nach `/home/trmqwcje/public_html/mynextcms/uploads/videos/media/` übernommen (`already=19`, `hardlinked=28`, `failed=0`, `db_local_still_missing=[]`, `0 Bytes` doppelter Speicherverbrauch, eigenständig auch bei späterem Löschen des Alt-Ordners). Live-Check `HEAD /uploads/videos/media/codelite-tio-preview.mp4` → `HTTP 200`, `Content-Type: video/mp4`, `127,2 MB`.
2. **Code-Schutz in `upload_files/plugins/video-library/Plugin.php`:** `renderSidebarWidget()` prüft vor dem Ausgeben eines `<video>`-Tags per `is_file()`, ob die lokale Datei wirklich existiert – anderenfalls fällt das Widget sauber auf das klickbare Vorschaubild + Play-Button zurück.

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **203/203 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0.zip` (**2.891,9 KB**) · `MyNextCMS-Addon-video-library-1.0.0.zip` (**78,3 KB**).
- **Live-Deploy (`https://mynextgaming.de/` & `http://mynextcms.de/`):** `video-library/Plugin.php` auf beiden Servern aktiv (`OPCACHE_OK`).



---

## Schritt 361 – 2026-12-30: Kniffel-Spielfeld-Popup passt sich dynamisch an alle Themes (Hell/Dunkel), 11 Farb-Presets & ACP Style-Studio an

### Ziel
Automatische Farbanpassung des Kniffel-Popups (`?route=kniffel-popup`) an das aktuell aktive Theme, den gewählten Design-Switcher-Modus (`mynextgamingV3 Dunkel/Hell`, alle 11 Grundpaket-Farbdesigns) und benutzerdefinierte ACP-Styles (nach Nutzer-Screenshot `124724.png`).

### Änderungen
- **`upload_files/plugins/games-kniffel/KniffelRenderer.php`:**
  - Neue Methode `buildPopupThemeCss(App $app, string $popupTpl): string`: wertet `$app->resolvedTheme()`, `$app->resolvedMngMode()`, `$app->resolvedPreset()` (`Style::PRESET_COLORS`) sowie `$app->activeStyleCss()` aus.
  - Schaltet bei `mynextgamingV3 Dunkel`, `default:black` oder Kniffel-`template=dark` automatisch auf das abgestimmte Dunkel-Theme (dunkel-smaragd bzw. slate) mit kontrastreichen Tabellen, Buttons, Sidebar, Modal & Auswertungsansicht um.
  - Übernimmt bei allen 11 Farbdesigns (Petrol, Blau, Grün, Orange, Rot, Violett, Pink, Braun, Sand, Silber, Schwarz) und benutzerdefinierten ACP-Styles dynamisch die Akzentfarben (`--kp-pri` / `var(--mnc-primary)`).
  - Inline-Farbe an `Gesamt` durch Klasse `.mnc-kp-gtot` ersetzt (volle Lesbarkeit im Dunkelmodus).
- **`tests/run_tests.php`:** Neuer Test **#204** (`Kniffel-Popup dynamisches Theme-/Preset-Theming`).

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **204/204 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0.zip` (**2.893,2 KB**) · `MyNextCMS-Addon-games-kniffel-1.0.0.zip` (**48,2 KB**).
- **Live-Deploy (`https://mynextgaming.de/` & `http://mynextcms.de/`):** Auf beiden Servern aktiv (`OPCACHE_OK`) und live im Session-Design-Switcher verifiziert (`LIVE_MNG_DARK: hasDarkBg=YES`, `LIVE_DEF_BLUE: hasBlue=YES`).



---

## Schritt 362 – 2026-12-30: TS3-Navbox & `mynextgaming`-Theme passen alle Farben dynamisch an Hell/Dunkel & alle 11 Styles an

### Ziel
Vollständige Farbanpassung der rechten **TS3-Seitenbox (`TS Viewer`)** sowie der zugehörigen Theme-Tint-Variablen an alle aktiven Styles (`mynextgamingV3 Dunkel`, `mynextgamingV3 Hell`, alle 11 Grundpaket-Farbdesigns inkl. `Schwarz` sowie ACP Style-Studio), damit im Dunkelmodus keine weißen Kopf-, Nickname-, Server-Pill- oder Fußzeilen mehr entstehen (nach Nutzer-Screenshot `12-49-48`).

### Ursache & Änderungen
- **`upload_files/themes/mynextgaming/theme.css`:**
  - Die systemweiten `--mnc-tint-*`-Variablen (`--mnc-hero-grad`, `--mnc-tint-head`, `--mnc-tint-th`, `--mnc-tint-row`, `--mnc-tint-row-alt`, `--mnc-tint-hover`, `--mnc-tint-soft`, `--mnc-tint-border`, `--mnc-tint-accent`, `--mnc-tint-ink`, `--mnc-btn-grad`, `--mnc-btn-grad-hover`, `--mnc-btn-border`) für `:root, html[data-mode="light"]` und `html[data-mode="dark"]` ergänzt – zuvor fehlten sie im `mynextgaming`-Theme, sodass die TS3-Navbox im Dunkelmodus auf ihre hellen Fallback-Hexwerte zurückfiel.
- **`upload_files/plugins/ts3-discord-viewer/Plugin.php`:**
  - `renderNavboxStyles()` durchgängig auf Theme-/Tint-Variablen (`--mnc-surface`, `--mnc-surface-alt`, `--mnc-tint-head`, `--mnc-tint-border`, `--mnc-tint-ink`, `--mnc-text`, `--mnc-muted`, `--mnc-primary`) umgestellt.
  - Höhere Spezifität für `.mnc-ts3-nb-pane .mnc-ts3-nb-row a` und `.mnc-ts3-nb-pane .mnc-ts3-nb-foot a`, Hover-Hervorhebung, Placeholder-/Focus-Farben am Nickname-Feld, lesbare Benutzerfarben (`.is-usr`) auch im Dunkelmodus sowie dedizierte Dark-Mode-Kontrastregeln (`html[data-mode="dark"]`, `html[data-preset="black"]`, `html[data-preset="dark"]`) für Status-Badges & Online-Punkt.
  - `renderFrontendStyles()`: `.mnc-ts3-frow.is-usr` ebenfalls auf `var(--mnc-tint-ink, var(--mnc-primary, #1d4ed8))` umgestellt.
- **`tests/run_tests.php`:** Neuer Test **#205** (`TS3-Navbox dynamisches Style- & Dark-Mode-Theming`).

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **205/205 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (**855,4 KB**) · `MyNextCMS-1.0.0.zip` (**2.893,6 KB**) · `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (**1.220,2 KB**) · `MyNextCMS-Addon-ts3-discord-viewer-1.0.0.zip` (**49,5 KB**).
- **Live-Deploy (`https://mynextgaming.de/` & `http://mynextcms.de/`):** Auf beiden Servern aktiv (`OPCACHE_OK`, `HTTP 200`, `NB_PANE_LINK=YES`, `NB_DARK=YES`) und visuell per Headless-Edge in 4 Styles (`mynextgamingV3 Dunkel`, `mynextgamingV3 Hell`, `Blau`, `Schwarz`) geprüft.



---

## Schritt 363 – 2026-12-30: Kniffel-Würfelsounds auf `mynextgaming.de` wiederhergestellt & aktive Spieler nebeneinander

### Ziel
Behebung zweier Probleme im Kniffel-Spielfeld-Popup auf `https://mynextgaming.de/` (Nutzer-Screenshot `13-02-24`):
1. Der echte Würfel-/Spielton fiel auf den WebAudio-Piep-Fallback zurück, weil der Ordner `uploads/kniffel-sounds/` beim Umzug auf `mynextgaming.de` noch fehlte (`HTTP 404`).
2. In der rechten Seitenleiste (`Anzahl an Spielern`) standen die aktiven Spielernamen (`Jockel`, `paulbacke`) untereinander statt nebeneinander.

### Änderungen
- **Live-Sound-Sync (`https://mynextgaming.de/uploads/kniffel-sounds/`):** Alle 6 MP3-Sounddateien (`applause.mp3`, `click.mp3`, `dice.mp3`, `kniffel.mp3`, `move.mp3`, `nopoints.mp3`) übertragen und per `HEAD` mit **`6/6 HTTP 200`** (`audio/mpeg`) verifiziert.
- **`upload_files/plugins/games-kniffel/KniffelRenderer.php`:**
  - `renderPopupSidebarInner()`: Aktive Spieler werden nun kommagetrennt nebeneinander (`.mnc-kp-players`, z. B. `Jockel, paulbacke`) statt per `flex-direction:column` untereinander gerendert.
  - Rechte `Gesamt`-Zeile ebenfalls von festem Inline-Dunkelgrün (`style="color:#14532d;"`) auf `.mnc-kp-gtot` umgestellt (volle Lesbarkeit im Dunkelmodus).
- **`tests/run_tests.php`:** Neuer Test **#206** (`Kniffel-Popup: Aktive Spieler nebeneinander & rechte Gesamt-Zeile themefähig`).

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **206/206 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0.zip` (**2.893,7 KB**) · `MyNextCMS-Addon-games-kniffel-1.0.0.zip` (**48,2 KB**).
- **Live-Deploy (`https://mynextgaming.de/` & `http://mynextcms.de/`):** `KniffelRenderer.php` auf beiden Servern aktiv (`OPCACHE_OK`), **`6/6`** MP3-Sounds auf beiden Servern live (`HTTP 200`).



---

## Schritt 364 – 2026-12-30: Eigenes `mynextgaming.de`-Favicon auf der Live-Seite übernommen

### Ziel
Umstellung des Browser-Tab-Icons auf `https://mynextgaming.de/` vom MyNextCMS-Standard-Favicon auf das bisherige eigene **`mynextgaming.de`-Favicon** (`favicon.ico`, `4.286 Bytes`).

### Durchgeführte Maßnahmen (nur Live-Instanz `https://mynextgaming.de/`, Core/Release-ZIPs bleiben neutral)
- Eigenes `favicon.ico` (`4.286 B`) aus `/home/trmqwcje/public_html/php85-mynextgaming/favicon.ico` nach `uploads/media/favicon_mng.ico` sowie `/favicon.ico` kopiert.
- In `mnc_config` `meta_favicon = uploads/media/favicon_mng.ico` gesetzt + OPcache geleert.
- **Live-Verifikation:** Startseite (`/`), Kniffel-Popup (`/index.php?route=kniffel-popup`) und ACP (`/admin/index.php`) binden `<link rel="icon" type="image/x-icon" href="/uploads/media/favicon_mng.ico?v=...">` ein; `/uploads/media/favicon_mng.ico` & `/favicon.ico` liefern `HTTP 200` (`image/x-icon`, `4.286 B`).



---

## Schritt 365 – 2026-12-30: Persönliches Profil-Design (`users.theme_override`) greift nach Ausloggen & Wiedereinloggen automatisch (Desktop & Handy)

### Ziel
Behebung des Bugs, dass das im Persönlichen Bereich gespeicherte Design (z. B. `mynextgaming:dark`) nach dem Ausloggen und erneuten Einloggen (insb. am Handy in einer neuen Session) nicht automatisch wieder aktiv wurde.

### Änderungen
- **`upload_files/app/Core/App.php`:**
  - Neue zentrale Methoden `effectiveThemeChoice()` & `isValidThemeChoice()` für `resolveActiveThemeAndView()`, `resolvedPreset()` und `resolvedMngMode()`.
  - Liegt kein expliziter Session-Switcher-Wert (`$_SESSION['_mnc_theme_choice']`) vor, wird automatisch `users.theme_override` des angemeldeten Benutzers (ohne vorzeitiges Festlegen von `Auth::$resolved`) geladen.
- **`upload_files/app/Controllers/AuthController.php`:**
  - `login()` übernimmt `users.theme_override` nach erfolgreicher Anmeldung direkt in `$_SESSION['_mnc_theme_choice']` und ruft `$this->app->refreshActiveTheme()` auf.
- **`upload_files/app/Models/User.php`:**
  - `updateProfile()` überschreibt `theme_override` nur noch dann, wenn das Feld explizit übergeben wurde, und bewahrt Doppelpunkte (`:`) in Werten wie `mynextgaming:dark` oder `default:blue`.
- **`tests/run_tests.php`:** Neuer Test **#207** (`Persönliches Profil-Design (theme_override) bleibt nach Logout/Relogin & Profil-Bearbeitung erhalten`).

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **207/207 bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (**855,8 KB**) · `MyNextCMS-1.0.0.zip` (**2.894,1 KB**).
- **Live-Deploy (`https://mynextgaming.de/` & `http://mynextcms.de/`):** Alle 3 Core-Dateien auf beiden Servern aktiv (`OPCACHE_OK`, `HTTP 200`, `FATAL=NO`).
- **Zusätzlich erledigt (Server-Infrastruktur):** Subdomain `alt.mynextgaming.de` auf das alte PHPKIT-Backup (`/public_html/php85-mynextgaming`, `HTTP 200`) eingerichtet, PHP-8.5-Extensions für `mynextgaming.de` dauerhaft in `php.ini` + `admin/php.ini` abgesichert (per `.htaccess` gesperrt) sowie private Desktop-Komplett-Backups (`/home/kqkzovjx/private_backups/MyNextCMS-Backup-2026-12-30.zip` `10,54 MB` & `php85-mynextgaming-homepage-Backup-2026-12-30.zip` `711,78 MB`, SHA-256 verifiziert) angelegt.



---

## Schritt 366 – 2026-12-30: Öffentlicher Launch von `https://mynextcms.com/` – Stufe 1 & 2 (Wildcard-SSL, 301-Umleitung, DSGVO-Reset, neutrales Portal, Impressum/Datenschutz & SMTP)

### Ziel
Umstellung der offiziellen Projektseite auf die kanonische Hauptdomain **`https://mynextcms.com/`** (mit 301-Weiterleitung von `mynextcms.de` & `www.*`), vollständige Entfernung aller privaten `mynextgaming.de`-Testdaten (DSGVO) sowie Einrichtung von SSL, Rechtstexten, SMTP-Postfach und neutralen MyNextCMS-1.0-Startinhalten.

### Durchgeführte Maßnahmen (ausschließlich auf `kqkzovjx` / `mynextcms.com`, `mynextgaming.de` 100 % unberührt)
1. **Wildcard-SSL & kanonische 301-Weiterleitung:**
   - Domains in cPanel AutoSSL entsperrt und Zertifikat ausgestellt (`*.mynextcms.com`, `mynextcms.com`, `*.mynextcms.de`, `mynextcms.de`, `self=0`).
   - `.htaccess` um `/.well-known/`-Ausnahme & kanonische 301-Weiterleitung (`http://`, `www.*`, `mynextcms.de` → `https://mynextcms.com/`) erweitert und live verifiziert (`4/4` `HTTP 301`).
2. **DSGVO- & Daten-Reset:**
   - Alle 100 fremden Test-Benutzerkonten, privaten Uploads (`uploads/*`), das private Theme `themes/mynextgaming/`, alte Sessions/Caches sowie alle privaten Inhalts-/Clan-/Forum-/PN-/Galerie-Daten entfernt.
   - Nur Hauptadmin-Account `ID 1` (`Jockel` / `Andreas`, unverändertes Passwort) und saubere System-Defaults (`10` Rollen, `3` Gruppen, `5` Forenränge, `anti-bot-shield` aktiv) eingerichtet.
3. **Neutrales Portal, Rechtliches & SMTP:**
   - Theme auf neutrales `default` (Petrol + Live-Design-Switcher mit allen 11 Farbdesigns) und Standard-MyNextCMS-SVG-Favicon gesetzt.
   - Vollständiges **Impressum (§ 5 DDG)** & **Datenschutzerklärung (DSGVO & TDDDG)** für `https://mynextcms.com` / `info@mynextcms.com` eingetragen.
   - Postfach `info@mynextcms.com` im cPanel angelegt, als SMTP (Port 465 SSL) konfiguriert und per Live-Testmail erfolgreich verifiziert (`smtp_ok: true`).
   - Startinhalte angelegt: 2 Startseiten-Ankündigungen, 7 Foren-Boards inkl. gepinntem Willkommensthema, 6 FAQ-Einträge, 4 Download-Kategorien, saubere Top-Navigation & 8 Seitenboxen.
   - Live-Verifikation: alle 8 HTTPS-Routen (`/`, `/downloads`, `/forum`, `/faq`, `/imprint`, `/privacy`, `/contact`, `/admin/index.php`) → **`HTTP 200`**, `FATAL=NO`.



---

## Schritt 367 – 2026-12-30: Öffentlicher Launch von `https://mynextcms.com/` abgeschlossen – GNU GPL v3.0 (`LICENSE`), `README.md`, neutrale Release-ZIPs & kompletter Download-Hub (29 Pakete live!)

### Ziel
Finaler Abschluss der öffentlichen Veröffentlichung von **MyNextCMS 1.0.0** unter der Open-Source-Lizenz **GNU General Public License v3.0 (GPL-3.0)** samt vollständig bestücktem Download-Hub auf **`https://mynextcms.com/downloads`**.

### Änderungen & Veröffentlichungen
- **`LICENSE` (neu):** Offizielle vollständige **GNU GPL v3.0** (`35.149 Bytes`, direkt von `gnu.org`).
- **`README.md` (neu):** Vollständige Projekt- & Installations-README mit Highlights, Systemanforderungen (PHP 8.5+), 5-Minuten-Installation, Live-Referenz (`https://mynextgaming.de`), Projektseite (`https://mynextcms.com`) & GNU-GPL-v3.0-Lizenzhinweis.
- **`INSTALLATIONSANLEITUNG.htm`:** Auf finalen Release-Stand `30.12.2026`, `https://mynextcms.com`, GNU GPL v3.0 & neutrales öffentliches Komplettpaket aktualisiert.
- **`tests/build_release.php`:**
  - `LICENSE` & `README.md` werden automatisch in `MyNextCMS-1.0.0-Core.zip` und `MyNextCMS-1.0.0.zip` sowie `LICENSE` in alle 25 AddOn-ZIPs (+ `shoutbox-modern`) integriert.
  - Private `themes/mynextgaming/`-PSD-Assets bleiben aus dem öffentlichen `MyNextCMS-1.0.0.zip` strikt ausgeschlossen (verbleiben ausschließlich im separaten privaten Theme-Paket `releases/themes/MyNextCMS-Theme-mynextgamingV3-1.0.0.zip`).
- **`tests/run_tests.php`:** Neuer Test **#208** (`Offizielles Release-Paket: GNU GPL v3.0 LICENSE, README.md & neutrales Komplettpaket`).
- **Öffentlicher Download-Hub auf `https://mynextcms.com/downloads`:**
  - Alle **29 Dateien** (`MyNextCMS-1.0.0.zip`, `MyNextCMS-1.0.0-Core.zip`, `INSTALLATIONSANLEITUNG.htm`, alle **25** einzelnen AddOn-ZIPs + `shoutbox-modern`) nach `/uploads/downloads/` hochgeladen (`29/29`) und sauber in 4 Kategorien (*MyNextCMS Hauptpakete*, *Community- & Portal-AddOns*, *Gaming- & Clan-AddOns*, *System- & Hilfs-AddOns*) veröffentlicht.
  - Lizenz-FAQ (*„Unter welcher Lizenz steht MyNextCMS 1.0?“* → GNU GPL v3.0) im FAQ-Bereich (`7` Einträge gesamt) ergänzt.

### Verifikation & Release-Stand
- **PHP-8.5-Lint & Testsuite:** `264/264` PHP-Dateien fehlerfrei · **208/208 bestanden**, `0` Warnungen/Deprecations.
- **Finale Release-Pakete (GNU GPL v3.0):**
  - `MyNextCMS-1.0.0-Core.zip` (**260 Dateien | 869,8 KB**)
  - `MyNextCMS-1.0.0.zip` (**356 Dateien | 1.687,6 KB**, 100 % neutral inkl. aller 25 AddOns)
  - `releases/addons/*.zip` (**25** AddOn-ZIPs + **1** Varianten-ZIP, alle inkl. `LICENSE`)
  - `releases/themes/MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (**17 Dateien | 1.220,2 KB**, privates Theme-Paket)
- **Live-Verifikation:** `https://mynextcms.com/downloads`, `/faq` & direkte ZIP-/HTML-Downloads alle **`HTTP 200`**.



---

## Schritt 368 – 2026-12-30: Firefox-Lesezeichen-Favicon auf `mynextgaming.de` & öffentliche Screenshot-Galerie auf `https://mynextcms.com/gallery`

### Ziel
1. Behebung des Firefox-Lesezeichen-Favicon-Problems auf `https://mynextgaming.de/` (Firefox nutzte aus seinem `favicons.sqlite`-Cache weiterhin das alte `/assets/icons/favicon.svg` statt dem ICO).
2. Aufbau der öffentlichen **Screenshot-Galerie** auf `https://mynextcms.com/gallery` inkl. Verlinkung in der Top-Navigation sowie Korrektur des Download-`content_type` (`29 Downloads` sauber in `/downloads`, `2 News` auf `/`).

### Durchgeführte Maßnahmen
1. **`https://mynextgaming.de/` – Firefox-Lesezeichen-Favicon:**
   - Eigenes `favicon_mng.ico` (`32×32`, 32 bpp RGBA) per GD in `128×128` PNG (`uploads/media/favicon_mng.png`) sowie SVG (`assets/icons/favicon.svg`) konvertiert und auf `mynextgaming.de` hinterlegt.
   - `meta_favicon = uploads/media/favicon_mng.png` gesetzt → `<head>` liefert `<link rel="icon" type="image/png">`, `<link rel="shortcut icon">` & `<link rel="apple-touch-icon">` inkl. Cache-Busting `?v=...`, und auch `/assets/icons/favicon.svg` & `/favicon.ico` liefern das echte `mynextgaming.de`-Emblem.
2. **`https://mynextcms.com/` – Download-Korrektur & Screenshot-Galerie:**
   - Alle 29 hochgeladenen Pakete auf `content_type = 'download'` korrigiert (`news: 2`, `downloads: 29` in 4 Kategorien).
   - `gallery`-AddOn aktiviert, 6 gestochen scharfe Live-Screenshots (4× MyNextCMS 1.0 Grundpaket, 2× Live-Referenz `mynextgaming.de`) per `GalleryService::importFtpFile()` inkl. GD-Thumbnails importiert (`errors: []`) und Menüpunkt **„Screenshots“** in der Top-Navigation ergänzt.
   - Visuelle Live-Verifikation von `/`, `/downloads` und `/gallery` (`HTTP 200`, `FATAL=NO`).



---

## Schritt 369 – 2026-12-30: Offizielles Open-Source-Signatur-Theme `MyNextCMS Modern` (Hell & Dunkel, GNU GPL v3.0) + BBCode-Fix für Impressum/Datenschutz & `[email=...]Label[/email]`

### Ziel
1. Entwicklung eines eigenständigen, modernen Open-Source-Signatur-Themes **`themes/mynextcms/` („MyNextCMS Modern“ – Hell & Dunkel, 100 % Clean-Room, 0 CDNs)** für die offizielle Projektseite `https://mynextcms.com/` sowie als kostenloses Bonus-Theme im öffentlichen Komplettpaket & Download-Hub (während das Core-Grundpaket `MyNextCMS-1.0.0-Core.zip` weiterhin bewusst schlank mit dem klassischen `default`-Theme & 11 Farbdesigns bleibt).
2. Behebung der HTML-escaped Darstellung in Impressum & Datenschutz auf `https://mynextcms.com/` (Umstellung von gespeichertem Raw-HTML auf sauberen BBCode) sowie Erweiterung des BBCode-Parsers um `[email=adresse]Label[/email]`.

### Architektur- & Umsetzungsentscheidungen
1. **Generischer Core-Support für Zusatz-Themes mit Hell-/Dunkel-Modus:**
   - `upload_files/app/Core/App.php` (`isValidThemeChoice()`, `resolveActiveThemeAndView()`, `resolvedMngMode()`): Unterstützt generisch jedes installierte Zusatz-Theme mit `:dark` / `:light` (inkl. `mynextcms:dark`, `mynextcms:light` & `mynextgaming:dark`, `mynextgaming:light`).
   - `upload_files/app/Services/WidgetRenderer.php`, `upload_files/app/Controllers/SiteController.php`, `upload_files/app/Controllers/ProfileController.php`, `upload_files/app/Admin/DesignMediaController.php`: Live-Design-Switcher („… Ihr Design!“), persönliches Profil-Design (`theme_override`) und ACP-Designmanager erkennen `themes/mynextcms/` automatisch und bieten **MyNextCMS Modern (Dunkel)** & **MyNextCMS Modern (Hell)** direkt an.
2. **Neues Open-Source-Signatur-Theme `themes/mynextcms/` (100 % Clean-Room):**
   - `upload_files/themes/mynextcms/views/layout.php`: Sticky-Header mit eigenem Clean-Room-SVG-Emblem, einzeiliger Desktop-Dropdown-Navigation, 1-Klick Hell-/Dunkel-Umschalter mit CSRF-Token, Mobile-Menü-/Seitenboxen-Leiste, responsivem 3-Spalten-Portal-Grid und modernem Footer.
   - `upload_files/themes/mynextcms/views/home.php`: Prägnanter Open-Source-Showcase-Hero (GNU GPL v3.0 · PHP 8.5, 3 Aktionsbuttons, 4 Feature-Kacheln) oberhalb der dynamischen Startseiten-Blöcke.
   - `upload_files/themes/mynextcms/theme.css`: Vollständiges Smaragd- & Schiefer-Designsystem für Hell- & Dunkelmodus inkl. moderner News-, Forum-, Download-, Galerie- & Artikel-Karten und 0-px-Überlauf-Responsive-Grid.
3. **BBCode-Parser & Rechtliches auf `mynextcms.com`:**
   - `upload_files/app/Services/Bbcode.php`: Unterstützung für `[email=adresse]Text[/email]` zusätzlich zu `[email]adresse[/email]` ergänzt (XSS-sicher mit `FILTER_VALIDATE_EMAIL`).
   - Auf `https://mynextcms.com/` wurden `legal_imprint` und `legal_privacy` sauber auf BBCode (`[h3]`, `[b]`, `[url=...]`, `[email]...[/email]`) umgestellt und live verifiziert (`ESC_HTML=NO`, `RAW_BB=NO`).

### Erstellte / geänderte Dateien (11 Dateien)
- `upload_files/themes/mynextcms/theme.css` *(neu)*
- `upload_files/themes/mynextcms/views/layout.php` *(neu)*
- `upload_files/themes/mynextcms/views/home.php` *(neu)*
- `upload_files/app/Core/App.php`
- `upload_files/app/Services/WidgetRenderer.php`
- `upload_files/app/Services/Bbcode.php`
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/app/Controllers/ProfileController.php`
- `upload_files/app/Admin/DesignMediaController.php`
- `tests/build_release.php` *(baut `releases/themes/MyNextCMS-Theme-Modern-1.0.0.zip`, inkludiert `themes/mynextcms/` im öffentlichen `MyNextCMS-1.0.0.zip`, hält es aus `MyNextCMS-1.0.0-Core.zip` raus)*
- `tests/run_tests.php` *(neuer Test **#209**: `Signatur-Theme MyNextCMS Modern (Hell/Dunkel, Switcher, Hero & Responsive)`)*

### Verifikation, Release-Build & Live-Deploy
- **PHP-8.5-Lint & Testsuite:** **266/266** PHP-Dateien fehlerfrei · **209/209 bestanden**, **0 Warnungen/Deprecations**.
- **Release-Pakete (GNU GPL v3.0):**
  - `MyNextCMS-1.0.0-Core.zip` (**260 Dateien | 870,1 KB**)
  - `MyNextCMS-1.0.0.zip` (**359 Dateien | 1.699,0 KB**, inkl. `MyNextCMS Modern` & 25 AddOns)
  - `releases/themes/MyNextCMS-Theme-Modern-1.0.0.zip` (**5 Dateien | 23,2 KB**, inkl. `LICENSE` + `README.txt`, als 30. Paket im Download-Hub auf `https://mynextcms.com/downloads`)
- **Live-Deploy & visuelle Prüfung:** Core-Updates + `Bbcode.php` auf beiden Servern (`https://mynextcms.com/` & `https://mynextgaming.de/`) ausgerollt; `MyNextCMS Modern (Dunkel)` auf `https://mynextcms.com/` aktiviert und per Desktop- (`1366px`) & Mobile-Screenshots (`/`, `/downloads`, `/forum`, `/gallery`, `/privacy`) abgenommen (`HTTP 200`, `FATAL=NO`).



---

## Schritt 370 – 2026-12-30: Öffentliches GitHub-Repository `https://github.com/jockel166/MyNextCMS`, Release `v1.0.0` (GNU GPL v3.0) & GitHub-Verlinkung auf `https://mynextcms.com/`

### Ziel
Veröffentlichung des 100 % neutralen Open-Source-Quellcodes von **MyNextCMS 1.0.0** im öffentlichen GitHub-Repository **`https://github.com/jockel166/MyNextCMS`** inklusive strikter `.gitignore`, offiziellem **Release `v1.0.0`** (mit allen 3 offiziellen ZIP-Paketen) sowie direkter Verlinkung auf `https://mynextcms.com/`.

### Durchgeführte Maßnahmen
1. **Sicherheits- & Clean-Room-Audit vor dem Erst-Upload:**
   - Neue [`.gitignore`](.gitignore) angelegt: schließt sämtliche privaten Schlüssel (`id_rsa`), lokale Notizen, interne Protokolle (`ENTWICKLUNGSPROTOKOLL.md`, `PROJEKTSTATUS.md`, `ARCHITEKTURPLAN.md`), private `themes/mynextgaming/`-Grafiken, `config/config.php`, Laufzeit-Caches/Uploads und lokale ZIPs strikt aus.
   - Automatisierter Vollscan aller **342** Dateien in `upload_files/` auf Secrets, Servernamen, API-Tokens & private Daten: **`0` Treffer**.
   - Fine-Grained-GitHub-Token (exklusiv beschränkt auf `jockel166/MyNextCMS`) außerhalb des Projektordners sicher lokal hinterlegt (`0` Secrets im Projekt).
2. **Erstveröffentlichung & Release `v1.0.0` auf GitHub:**
   - `README.md` um `MyNextCMS Modern`, GitHub-Releases-Link & kurze englische Zusammenfassung ergänzt.
   - Alle **346** neutralen Projektdateien (`345` Text- + `1` Binärdatei) als ein einziger sauberer Root-Commit (`01da84e9098337f0f06529ea719f429d991754a6`) auf `main` veröffentlicht (`HTTP 200`).
   - Repository-Metadaten gesetzt: Beschreibung, Homepage `https://mynextcms.com`, Issues aktiviert, 11 Topics (`php`, `php85`, `cms`, `community`, `forum`, `portal`, `zero-dependency`, `gplv3`, `open-source`, `clean-room`, `mynextcms`).
   - Offizielles **GitHub Release `v1.0.0`** (`HTTP 201`) inkl. zweisprachiger Release-Notes & aller 3 offiziellen ZIP-Assets (`MyNextCMS-1.0.0.zip`, `MyNextCMS-1.0.0-Core.zip`, `MyNextCMS-Theme-Modern-1.0.0.zip`, jeweils `HTTP 201`) erstellt.
3. **Verlinkung auf `https://mynextcms.com/` & HTML-Entity-Bereinigung:**
   - `upload_files/themes/mynextcms/views/home.php` & `layout.php`: direkter **GitHub**-Button im Startseiten-Hero sowie **GitHub**-Link im Footer ergänzt, gelintet und live auf `https://mynextcms.com/` ausgerollt.
   - Zuvor im selben Zuge sämtliche wörtlichen HTML-Entities (`&rarr;`, `&amp;` etc.) in BBCode-Texten auf **beiden** Servern bereinigt (`mynextcms.com`: 27 Download-Texte, `mynextgaming.de`: 20 Inhalte/FAQs).

### Verifikation
- **PHP-8.5-Lint & Testsuite:** `266/266` PHP-Dateien fehlerfrei · `209/209` Tests bestanden (`0` Warnungen/Deprecations).
- **Live-Checks:** `https://github.com/jockel166/MyNextCMS`, `https://github.com/jockel166/MyNextCMS/releases/tag/v1.0.0` & `https://mynextcms.com/` alle **`HTTP 200`**.



---

## Schritt 371 – 2026-12-30: Mobiler Startseiten-Feinschliff (Forentabelle als Card-Stack, Neueste-Downloads-Innenabstand & Footer-Puffer)

### Ziel
Behebung der auf dem mobilen Smartphone-Screenshot (`https://mynextcms.com/`, Theme `MyNextCMS Modern`) erkannten Darstellungsprobleme:
1. Rechts abgeschnittene 4-Spalten-Forentabelle (`Aktuelle Forenthemen`) auf schmalen Mobilgeräten (`Be…`, `An…`, Datum abgeschnitten).
2. Fehlender linker/rechter Innenabstand & Trennlinien in der Startseiten-Box `Neueste Downloads` (Text und `(0×)`-Zähler klebten an der Karten-Rahmenlinie).
3. Zu geringer unterer Abstand im mobilen Footer, wodurch native Smartphone-Browser-Overlays (z. B. Samsung Internet „Nach oben“-Button) die Footer-Links (`FAQ`, `GitHub`) überdecken konnten.

### Architektur- & Umsetzungsentscheidungen
1. **Responsive Startseiten-Forentabelle (`upload_files/themes/default/views/home.php` & `upload_files/assets/css/base.css`):**
   - Tabelle in `.mnc-table-wrap` gekapselt und semantische Klassen (`.mnc-home-forum-table`, `.mnc-hf-topic`, `.mnc-hf-board`, `.mnc-hf-replies`, `.mnc-hf-last`) sowie mobil sichtbare Labels (`.mnc-hf-mob-lbl`, `.mnc-hf-mob-pill`) ergänzt.
   - Desktop (`> 640px`): 100 % unveränderte 4-Spalten-Tabelle; Mobile (`<= 640px`): sauberes gestapeltes Karten-Layout (Thema in voller Breite, darunter Board-Pill + Antworten-Anzahl und vollständiger „Letzter Beitrag“-Block – 0 px Abschneiden, 0 horizontales Wischen nötig).
2. **Innenabstand & Trennlinien für `Neueste Downloads` & Tabellen-Feinschliff (`upload_files/themes/mynextcms/theme.css` & `base.css`):**
   - `.mnc-home-dl-list` mit `white-space: nowrap; flex-shrink: 0;` für `.mnc-home-dl-cnt` (`(0×)`).
   - Im Theme `MyNextCMS Modern`: `padding: 4px 15px 10px` und feine gestrichelte Trennlinien für `.mnc-classic-article > .mnc-widget-list` sowie `margin-bottom: 0` und saubere Abschlusslinie für `.mnc-classic-article .mnc-table`.
3. **Mobiler Footer-Puffer (`upload_files/themes/mynextcms/theme.css`):**
   - Unter `@media (max-width: 920px)` wurde `.mnc-mod-footer` auf `padding: 20px 14px 58px` erweitert, sodass alle Footer-Links auch auf Smartphones mit schwebendem Browser-Overlay frei antippbar bleiben.

### Geänderte Dateien (4 Dateien)
- `upload_files/themes/default/views/home.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/mynextcms/theme.css`
- `tests/run_tests.php` *(neuer Test **#210**: `Mobile Startseiten-Blöcke: Forentabelle (Card-Stack), Neueste-Downloads-Padding & Footer-Puffer`)*

### Verifikation, Release-Build & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** `266/266` PHP-Dateien fehlerfrei · **`210/210` bestanden**, **0 Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`870,9 KB`), `MyNextCMS-1.0.0.zip` (`1.700,0 KB`), `MyNextCMS-Theme-Modern-1.0.0.zip` (`23,4 KB`).
- **Synchron ausgerollt & verifiziert (`HTTP 200`, `FATAL=NO`):**
  - `https://mynextcms.com/` (3 Dateien + 3 aktualisierte ZIPs im Download-Hub, `php -l` ok)
  - `https://mynextgaming.de/` (`home.php` & `base.css` via cPanel API, `base.css` live verifiziert)
  - `https://github.com/jockel166/MyNextCMS` (Commit `475cf3a5c969d4df1891547697ef3609349a6e20` + 3 aktualisierte Release-ZIP-Assets unter `v1.0.0`)



---

## Schritt 372 – 2026-12-30: `MyNextCMS Modern` – Mobiles Menü (voller Zeilenumbruch unter Header) & bündige Seitenbox-Header

### Ziel
Behebung zweier visueller Layout-Fehler aus dem mobilen Screenshot (`https://mynextcms.com/`, aufgeklapptes Menü & Seitenboxen):
1. Aufgeklapptes mobiles Hauptmenü (`.mnc-mod-nav.is-open`) quetschte sich rechts neben die Header-Buttons (`Login`) und lief rechts aus dem Viewport, da `.mnc-mod-nav` von der Desktop-Regel `flex: 1` (`flex-basis: 0%`) erbte und damit `width: 100%` überstimmte.
2. Seitenboxen (`... Ihr Design!`, `Portalsuche`, `Top Downloads`) hatten rund um ihren Header-Balken einen ungewollten doppelten Innenabstand, weil `.mnc-widget-box` aus `assets/css/base.css` (`padding: 1rem 1.1rem; margin-bottom: 1rem;`) nicht durch `.mnc-mod-widget` zurückgesetzt wurde.

### Umsetzungsentscheidungen
- `upload_files/themes/mynextcms/theme.css`:
  - Unter `@media (max-width: 920px)` für `.mnc-mod-nav`: `flex: 1 0 100%; width: 100%; max-width: 100%;` sowie `max-height: calc(100vh - 64px); overflow-y: auto;` im `.is-open`-Zustand und touchfreundliche Link-Abstände (`padding: 9px 10px; font-size: 0.9rem;`).
  - Höhere Spezifität (`body.mnc-mod-body .mnc-mod-widget`) mit explizitem `padding: 0; margin-bottom: 0;`, sodass alle Widget-Header (`mnc-mod-widget-head`) auf Desktop und Mobile sauber bündig an der oberen Kartenkante abschließen.
- `tests/run_tests.php`: Neuer Test **#211** (`MyNextCMS Modern Mobile-Menü (Volle Breite unter Header) & bündige Seitenbox-Header`).

### Verifikation, Release-Build & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** `266/266` PHP-Dateien fehlerfrei · **`211/211` bestanden**, **0 Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0.zip` (`1.700,1 KB`), `MyNextCMS-Theme-Modern-1.0.0.zip` (`23,5 KB`).
- **Live synchronisiert & verifiziert (`HTTP 200`):**
  - `https://mynextcms.com/` (`themes/mynextcms/theme.css` + 2 aktualisierte ZIPs im Download-Hub, `flexWrapFix=YES`, `widgetPadFix=YES`)
  - `https://mynextgaming.de/` geprüft (nutzt `themes/mynextcms` nicht)
  - `https://github.com/jockel166/MyNextCMS` (Commit `688962a09146098720cf9ecd93ce642d32cf6e41` + 2 aktualisierte Release-ZIP-Assets unter `v1.0.0`)



---

## Schritt 373 – 2026-12-30: Download-Hub-Upgrade (Grundpaket-Separierung & Screenshot-Galerie), eigenständiges Online-Handbuch (`https://doku.mynextcms.com/`) & Startseiten-Neuordnung

### Ziel
Umsetzung des kompletten Praxis-Feedbacks (4 Pakete):
1. **Download-Hub klar trennen & bebildern:** Offizielle Hauptpakete (`Komplettpaket`, `Core-Grundpaket`, `Installationsanleitung`) in eigener hervorgehobener Showcase-Sektion oben von Themes & 25 AddOns trennen; neue Kategorie **„Themes & Designs“**; echte, klickbare 16:9-Screenshots (Lightbox) für alle 30 Downloads & mehrteilige Screenshot-Galerien auf Detailseiten.
2. **Eigenständiges Online-Handbuch (`https://doku.mynextcms.com/`):** Vollständige, durchsuchbare, 0-CDN-Dokumentation (Hell & Dunkel, 10 Kapitel inkl. Features, Systemvoraussetzungen, Installation, ACP, Themes, aller 25 AddOns & Versions-Changelog) + direkter Menüpunkt **„Dokumentation“** (Dropdown: Online-Handbuch, FAQ & Hilfe, GitHub) auf `https://mynextcms.com/`.
3. **Startseite & News aufräumen:** Willkommens- & CMS-Kurzbeschreibung nach oben über die News (`frontpage_welcome_enabled = 1`), doppelten Erstinstallations-Fallback unterdrücken, News in kompakte Release- & Changelog-Meldungen umwandeln und Startseiten-Bausteine sauber ordnen (`news`, `downloads`, `forum`).

### Architektur- & Umsetzungsentscheidungen
1. **Core Download-Hub (`upload_files/app/Controllers/SiteController.php`, `themes/default/views/site/archive.php`, `themes/default/views/content/show.php`, `assets/css/base.css`):**
   - `SiteController::renderArchive()` fragt `is_pinned`, `download_size`, `downloads_count` mit ab und übergibt gepinnte Downloads im ungefilterten Download-Archiv als `$featuredDownloads` (ohne Duplikat in der unteren Liste).
   - `archive.php` rendert eine prominente 3-Spalten-Showcase-Sektion `.mnc-dl-featured-wrap` („Offizielle Hauptpakete & Grundpaket“) sowie 16:9-Vorschaubilder (`.mnc-dl-card-shot`) mit Lightbox-Klick.
   - `content/show.php` rendert auf Download-Detailseiten eine große, klickbare Screenshot-Galerie (`.mnc-dl-shots-wrap`) aus `teaser_image` + `mnc_attachments` (`is_image = 1`).
2. **Startseiten- & Hero-/Footer-Verlinkung (`themes/default/views/home.php`, `themes/mynextcms/views/home.php`, `layout.php`, `theme.css`):**
   - Generischer Erstinstallations-Fallback wird unterdrückt, sobald `frontpage_welcome_enabled = true`.
   - Hero & Footer im Theme `MyNextCMS Modern` sowie `README.md` verlinken direkt auf `https://doku.mynextcms.com/`.
3. **Eigenes Online-Handbuch (`docs/index.html`, `docs/assets/doku.css`, `docs/assets/doku.js`, `docs/.htaccess`):**
   - Subdomain `doku.mynextcms.com` via cPanel UAPI angelegt (`/home/kqkzovjx/public_html/doku.mynextcms.com`, mit `RewriteEngine Off` in `.htaccess` gegen Parent-Rewrite) + Mirror unter `/doku/`.
4. **Live-Kuration auf `https://mynextcms.com/`:**
   - 18 echte 16:9-Live-Screenshots in `uploads/media/dl_shots/` hochgeladen und allen 30 Downloads zugeordnet; mehrteilige Lightbox-Galerien (`mnc_attachments`) für Komplettpaket, Core & `MyNextCMS Modern`.
   - Neue Download-Kategorie **„Themes & Designs“**, `ID 3/4/5` gepinnt, `ID 32` in *Themes & Designs* einsortiert, Changelog ergänzt, News 1 & 2 als kompakte Release-/Changelog-Einträge neu verfasst, Menüpunkt **„Dokumentation“** eingerichtet.

### Erstellte / geänderte Dateien (14 Dateien)
- `upload_files/app/Controllers/SiteController.php`
- `upload_files/themes/default/views/site/archive.php`
- `upload_files/themes/default/views/content/show.php`
- `upload_files/themes/default/views/home.php`
- `upload_files/themes/mynextcms/views/home.php`
- `upload_files/themes/mynextcms/views/layout.php`
- `upload_files/assets/css/base.css`
- `upload_files/themes/mynextcms/theme.css`
- `docs/index.html` *(neu)*
- `docs/assets/doku.css` *(neu)*
- `docs/assets/doku.js` *(neu)*
- `docs/.htaccess` *(neu)*
- `README.md`
- `tests/run_tests.php` *(neue Tests **#212** & **#213**)*

### Verifikation, Release-Build & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** `266/266` PHP-Dateien fehlerfrei · **`213/213` bestanden**, **0 Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`872,7 KB`), `MyNextCMS-1.0.0.zip` (`1.702,0 KB`), `MyNextCMS-Theme-Modern-1.0.0.zip` (`23,6 KB`).
- **Synchron live ausgerollt & visuell geprüft (`HTTP 200`, `FATAL=NO`):**
  - `https://mynextcms.com/` + `/downloads` + `/index.php?route=downloads&id=32`
  - `https://doku.mynextcms.com/` (Desktop & Mobile verifiziert)
  - `https://mynextgaming.de/` (5 Core-Dateien per cPanel API synchronisiert)
  - `https://github.com/jockel166/MyNextCMS` (Commit `ba720614a997e428b2fbd4596ef2ba8262476d65` + 3 aktualisierte Release-ZIP-Assets unter `v1.0.0`)



---

## Schritt 374 – 2026-12-30: Nachimport der fehlenden Download-Cover auf `https://mynextgaming.de/` & Screenshot-Galerie-Feinschliff (`object-fit: contain`)

### Ziel
1. Nachimport der auf `https://mynextgaming.de/` fehlenden Download-Cover-Bilder („Bilder zu diesem Download“, z. B. *Call Of Duty v.1.5 Patch*) aus der bestehenden Legacy-Instanz `alt.mynextgaming.de` (`pk__content.content_picteaser` + `content/images/`).
2. Feinschliff der neuen Screenshot-Galerie auf Download-Detailseiten (`upload_files/themes/default/views/content/show.php` & `assets/css/base.css`): Kleine Kategorie-Icons (`_icon.*` / `/catimages/` / identisch mit Kategorie-Icon) werden nicht mehr in die große Screenshot-Galerie hochskaliert, und `object-fit: contain` stellt auch hochformatige Spielecover vollständig unbeschnitten dar.

### Durchgeführte Maßnahmen
- **Core-Feinschliff:**
  - `upload_files/themes/default/views/content/show.php`: Filter `$teaserIsCatIcon` verhindert, dass kleine Kategorie-Icons doppelt/verpixelt in `.mnc-dl-shots-wrap` erscheinen.
  - `upload_files/assets/css/base.css`: `.mnc-dl-shot-item img` nutzt `object-fit: contain; background: var(--mnc-surface-alt);` für verlustfreie Anzeige von 16:9-Screenshots und Hochformat-Spielecovern.
- **Cover-Nachimport auf `https://mynextgaming.de/`:**
  - Alle **35** mit `content_picteaser` versehenen Downloads (aus 57 Downloads in `pk__content`) wurden idempotent mit ihren Original-Covern nach `/home/trmqwcje/public_html/mynextcms/uploads/media/dl_covers/` kopiert und sauber in `mnc_attachments` (`scope = 'content'`, `is_image = 1`) verknüpft; der geschützte Einmal-Runner wurde automatisch rückstandsfrei entfernt (`HTTP 404`).
- **Synchron-Deploy & Live-Verifikation:**
  - `show.php` & `base.css` synchron auf `https://mynextgaming.de/`, `https://mynextcms.com/` und GitHub (`1c72f5e9ffbc54bcbf94cbd0a759edb0a5e91761`) ausgerollt.
  - Visuelle Live-Prüfung von `https://mynextgaming.de/downloads/290` (`Call Of Duty v.1.5 Patch`): unbeschnittenes PC CD-ROM Cover sowohl im Hauptbereich (*Screenshots & Vorschau (1)*) als auch rechts unter *Bilder zu diesem Download* (`HTTP 200`, `FATAL=NO`).



---

## Schritt 375 – 2026-12-30: `mynextgaming`-Theme 1:1 Download-Layout (Bilder kompakt rechts mit Lightbox) & Icon-Guard in `archive.php`

### Ziel
1. Auf `https://mynextgaming.de/` (`themes/mynextgaming`) sollen Download-Bilder genau wie im `HLSW`-Vorbild ausschließlich kompakt rechts in der Box **„Bilder zu diesem Download“** im weißen Kartenrahmen stehen und per Klick in der **Lightbox** öffnen (ohne zusätzliche `Screenshots & Vorschau`-Box im linken Hauptbereich, während `mynextcms.com` / `default` die große Screenshot-Galerie beibehalten).
2. In `upload_files/themes/default/views/site/archive.php` kleine Kategorie-Icons (`_icon.*`, `/catimages/` oder reines `category_image`) als kompaktes Icon rendern statt sie als großes 16:9-Vorschaubild zu strecken.

### Geänderte Dateien (2 Dateien)
- `upload_files/themes/mynextgaming/theme.css` *(blendet `.mnc-dl-shots-wrap` auf `body.mnc-mng-body` aus und rahmt die Lightbox-Bilder in `.mnc-lnk-info` 1:1 hell/dunkel ein)*
- `upload_files/themes/default/views/site/archive.php` *(`$thumbIsSmallIcon`-Guard für Download-Karten)*

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** `266/266` PHP-Dateien fehlerfrei · **`213/213` Tests bestanden**, `0` Warnungen/Deprecations.
- **Live synchronisiert & visuell abgenommen:** `https://mynextgaming.de/downloads/290` (`HTTP 200`, 1:1 Screenshot-Prüfung), `https://mynextcms.com/downloads` (`HTTP 200`) und GitHub (`a5547b26e401366d6bfecf8723474cd8912db689`, nur neutrales `archive.php`).



---

## Schritt 376 – 2026-12-30: `https://mynextcms.com/downloads` – Zugeschnittene 16:9-Modul-Screenshots (ohne Fremd-Banner) & Vollprüfung aller 19 Vorschaubilder

### Ziel
Behebung zweier im Vollbild-Screenshot von `https://mynextcms.com/downloads` erkannter Bildprobleme:
1. Zwei fehlende Vorschaubilder (`AddOn: Bildergalerie 2.0` & `AddOn: Kniffel`) wegen des früheren SSH-Rate-Limits bei Einzel-`scp`-Uploads.
2. Bei den Gaming-/Community-AddOns war auf den ungeschnittenen Screenshots primär der obere `MY NEXT GAMING`-Header statt des eigentlichen Modul-Inhalts sichtbar.

### Durchgeführte Maßnahmen
- Alle **19** Vorschaubilder im Format `960×540` (16:9) neu erzeugt:
  - Neutrale `MyNextCMS Modern`-Screenshots (`modern_dark.png`, `forum_modern.png`, `gallery_modern.png`, `faq_modern.png`, `doku_manual.png`).
  - Alle **13** AddOn-Modul-Screenshots (`calendar`, `squads`, `tournaments`, `wars`, `servers`, `usermap`, `videos`, `shoutbox`, `awards`, `donations`, `linkus`, `kniffel`, `status`) per PHP GD pixelgenau auf den reinen Mittelbereich (`846×476` ab `X=212, Y=412`) zugeschnitten – **0 fremde Banner**, jedes AddOn zeigt direkt seine echte Oberfläche (Kalender, Squads, Turniere, Warplaner, Gameserver, Usermap, Kniffel usw.) plus eigener zentrierter `mng_ts3.png`-Zuschnitt für den TeamSpeak-3-Viewer (`ID 28`).
- Alle 19 PNGs als **ein einziges ZIP-Archiv** auf `mynextcms.com` hochgeladen und in `/home/kqkzovjx/public_html/uploads/media/dl_shots/` entpackt.
- **Verifikation:** **`19/19` PNGs bytegenau per HTTP `200` live verifiziert** + visueller Kontroll-Screenshot von `https://mynextcms.com/downloads` abgenommen (0 fehlende Bilder, 0 Fremd-Banner).



---

## Schritt 377 – 2026-12-30: BBCode Inline-Code (`[code]slug[/code]`) & saubere Download-Detail-Kopfzeile (ohne gequetschte Doppel-Miniaturen)

### Ziel
Behebung zweier im Detail-Screenshot (`AddOn: Geburtstagskalender & Bots 2.0`) sichtbarer Formatierungsprobleme:
1. Kurze einzeilige `[code]...[/code]`-Tags (z. B. `[code]birthday-bots[/code]`, `[code]themes/mynextcms/[/code]`) wurden mitten im Fließtext als großer dunkler `<pre>`-Block gerendert.
2. Auf Download-Detailseiten ohne separates Kategorie-Icon wurden große 16:9-Vorschaubilder zusätzlich zweimal winzig (48px) links und rechts neben der Überschrift angezeigt.

### Geänderte Dateien (4 Dateien)
- `upload_files/app/Services/Bbcode.php` *(kurzes einzeiliges `[code]` ohne Sprachparameter und `<= 64` Zeichen rendert als `<code class="mnc-bb-inline-code">`; mehrzeilige oder sprachmarkierte Blöcke bleiben `<pre class="mnc-bb-code">`)*
- `upload_files/assets/css/base.css` *(`.mnc-bb-inline-code` Inline-Code-Styling)*
- `upload_files/themes/default/views/content/show.php` *(nur echte Kategorie-Icons neben dem Download-Titel; große Screenshots ausschließlich in der Screenshot-Galerie)*
- `tests/run_tests.php` *(neuer Test **#214**: `BBCode Inline-Code für kurze einzeilige Snippets & saubere Download-Detail-Kopfzeile`)*

### Verifikation, Release-Build & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** `266/266` PHP-Dateien fehlerfrei · **`214/214` Tests bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`873,0 KB`), `MyNextCMS-1.0.0.zip` (`1.702,3 KB`).
- **Synchron ausgerollt & visuell verifiziert:** `https://mynextcms.com/index.php?route=downloads&id=6` (`HTTP 200`, `inlineCode=YES`, `noMiniTitleIcons=YES`), `https://mynextgaming.de/` (`HTTP 200`) und GitHub (`8c8ce2a097fd2dc2ed5fe283877e9f950270f639` + Release-ZIPs unter `v1.0.0`).



---

## Schritt 378 – 2026-12-30: Strikte Theme-Trennung im Downloadarchiv (`mynextgaming` 1-Spalten-Info-Liste vs. `mynextcms` 2-Spalten-Hub) & `< 240px`-Icon-Guard

### Ziel
Strikte Trennung des Download-Archiv-Layouts auf Theme-Ebene:
1. **`themes/mynextgaming/` (`https://mynextgaming.de/downloads`):** Klassische 1-spaltige Download-Liste (1:1 Vorbild: kleines 42×42-Icon links + Beschreibungstext + rechte `Info`-Spalte mit `Benötigter Status`, `Größe`, `Datum`, `Downloads`, `Bewertung`, `Adminbar` & `[Details] [Download]`).
2. **`themes/default/` & `themes/mynextcms/` (`https://mynextcms.com/downloads`):** Moderner 2-Spalten-Download-Hub mit hervorgehobenen Grundpaketen und großen 16:9-Screenshots, ergänzt um einen `< 240px`-Pixel-Guard gegen das Hochstrecken kleiner Icons.

### Erstellte / geänderte Dateien (5 Dateien)
- `upload_files/themes/mynextgaming/views/site/archive.php` *(neu – dedizierter Theme-View-Override für Downloads im `mynextgaming`-Theme; delegiert News/Artikel an `default`)*
- `upload_files/themes/mynextgaming/theme.css` *(Hell-/Dunkel-Styles für `.mnc-mng-dl-list`, `.mnc-mng-dl-row`, `.mnc-mng-dl-info`, `.mnc-mng-dl-meta`)*
- `upload_files/app/Controllers/SiteController.php` *(`download_file`, `external_url` & Batch-Query für Bewertungen in `renderArchive()`)*
- `upload_files/themes/default/views/site/archive.php` *(`< 240px`-Breitenprüfung für große 16:9-Download-Vorschaubilder)*
- `tests/run_tests.php` *(neuer Test **#215**: `Strikte Downloadarchiv-Trennung: mynextgaming (1-Spalten-Info-Liste) vs. mynextcms (2-Spalten-Hub)`)*

### Verifikation, Release-Build & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** `267/267` PHP-Dateien fehlerfrei · **`215/215` Tests bestanden**, `0` Warnungen/Deprecations.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`873,5 KB`), `MyNextCMS-1.0.0.zip` (`1.702,8 KB`), `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (`18 Dateien | 1.225,7 KB`).
- **Live verifiziert (`HTTP 200`, `FATAL=NO`):**
  - `https://mynextgaming.de/downloads` (`mngList=YES`, `infoCol=YES`, per Live-Screenshot abgenommen)
  - `https://mynextcms.com/downloads` (`featured=YES`, `noMngList=YES`)
  - `https://github.com/jockel166/MyNextCMS` (Commit `4b62ec216712a3340c81f7aba0d0d106d4cb3c84`, nur neutrale Dateien + Release-ZIPs `HTTP 201`)



---

## Schritt 379 – 2026-12-30: `themes/mynextgaming/` Downloadarchiv – Eigenständige gerahmte Fenster-Karten im Stil von „Verweise & Weblinks“

### Ziel
Angleichung des Fenster-Layouts der 1-Spalten-Download-Liste im privaten `mynextgaming`-Theme (`https://mynextgaming.de/downloads`) an das bewährte Einzelkarten-Fensterdesign von **Verweise & Weblinks** (`.mnc-lnk-card`): statt einer großen Sammelbox steht jeder Download nun in einem eigenen freistehenden Fenster mit eigenem Kopfbalken (`Titel | Download-Infos`), zweispaltigem Inhalt (links `44×44`-Icon + Beschreibung, rechts Info-Spalte mit `Benötigter Status`, `Größe`, `Datum`, `Downloads`, `Bewertung`, `Adminbar`, `[Details] [Download]`) und eigener Fußzeile (`Druckbare Version` | `Seitenanfang ▲`). `https://mynextcms.com/downloads` bleibt vollständig getrennt und unberührt.

### Geänderte Dateien (3 Dateien)
- `upload_files/themes/mynextgaming/views/site/archive.php` *(einzelner `Downloads » Übersicht`-Balken, darunter freistehende `<article class="mnc-lnk-card mnc-mng-dl-row">`-Fenster mit `.mnc-lnk-head`, `.mnc-mng-dl-body` und `.mnc-lnk-foot` sowie einzelner gerundeter Pager-Balken unten)*
- `upload_files/themes/mynextgaming/theme.css` *(transparente Flex-Liste `.mnc-mng-dl-list` mit `gap: 8px`, exakte Spaltenbreite `minmax(0, 1fr) 196px` für `.mnc-mng-dl-head` & `.mnc-mng-dl-body`)*
- `tests/run_tests.php` *(Test **#215** erweitert um explizite Prüfung der gerahmten Fensterklassen `mnc-lnk-card mnc-mng-dl-row` und `mnc-lnk-head mnc-mng-dl-head`)*

### Verifikation, Release-Build & Live-Deploy (ausschließlich `mynextgaming.de`)
- **PHP-8.5-Lint & Testsuite:** `267/267` PHP-Dateien fehlerfrei · **`215/215` Tests bestanden**, `0` Warnungen/Deprecations.
- **Privates Theme-ZIP neu gebaut:** `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (`18 Dateien | 1.225,8 KB`); neutrale Core-/Komplett-ZIPs & GitHub unverändert.
- **Live-Deploy & visuelle Kontrolle (`HTTP 200`, `FATAL=NO`):**
  - `https://mynextgaming.de/downloads` (`card=YES`, `head=YES`, `info=YES`, per Headless-Edge-Live-Screenshot `1280×2200` vollständig abgenommen)
  - `https://mynextcms.com/downloads` (`featured=YES`, `noMngCard=YES` – weiterhin strikt getrennt)



---

## Schritt 380 – 2026-12-31: Vollprüfung aller Downloads – „Bilder zu diesem Download“ unter Downloadserver, ACP „Alle Bilder im Überblick“ & referenzsicheres Attachment-Löschen

### Ziel
Behebung der fehlenden kleinen Vorschau-Bilder rechts unter **Downloadserver → „Bilder zu diesem Download“** sowie des fehlenden Blocks **„Alle Bilder im Überblick“** im ACP (`Inhalt bearbeiten`) bei Downloads, deren Vorschaubild bisher nur in `mnc_contents.teaser_image` und noch nicht in `mnc_attachments` verknüpft war – inkl. Vollprüfung **aller** Downloads auf `mynextcms.com` (30) und `mynextgaming.de` (57).

### Ursache & Durchgeführte Maßnahmen
1. **Vollständige Bestandsaufnahme beider Live-Instanzen:**
   - **`https://mynextcms.com/` (30 Downloads):** 3 Downloads (`#03` Komplettpaket, `#04` Core-Grundpaket, `#32` Theme Modern) besaßen bereits je 4 `mnc_attachments`; bei den übrigen **27 Downloads (`#05`–`#31`)** war der 960×540-Screenshot nur in `teaser_image` hinterlegt (`atts=0`).
   - **`https://mynextgaming.de/` (57 Downloads):** 16 Downloads besitzen echte Cover-/Screenshot-Anhänge in `mnc_attachments` (`0` defekte Anhänge), während die 47 `teaser_image`-Pfade dort kleine 40×40-Aufmacher-Icons (`rar.png`, `cod5.png`, `icon_cod4.png`, `promod.png` etc.) sind, die kompakt im Titel bleiben müssen.
2. **Idempotente Daten-Nachpflege auf `https://mynextcms.com/`:**
   - Alle **27 fehlenden `mnc_attachments`-Einträge** (`#05`–`#31`, inkl. sauberem `original_name`, echter Dateigröße & MIME-Type `image/png`) nachgetragen → **`30/30` Downloads vollständig** (`STILL_MISSING=0`).
3. **Core-Absicherung (3 neutrale Core-Dateien + Test #216):**
   - `upload_files/app/Services/AttachmentUploader.php`: `deleteAttachment()` löscht die physische Datei erst, nachdem geprüft wurde, dass keine weitere `mnc_attachments`-Zeile und kein `mnc_contents.teaser_image` mehr auf denselben `stored_name` verweist (schützt gemeinsam genutzte Screenshots).
   - `upload_files/themes/default/views/content/show.php`: `< 240px`-Icon-Guard für `$teaserIsCatIcon` (analog `archive.php`) sowie deduplizierter Fallback für `$dlThumbs`, sodass große Nicht-Icon-Teaserbilder stets auch rechts unter **Downloadserver → „Bilder zu diesem Download“** erscheinen, ohne kleine 40×40-Aufmacher-Icons hochzuskalieren.
   - `upload_files/app/Admin/ContentAdminController.php`: `edit()` zeigt lokale große Nicht-Icon-Teaserbilder (analog zu Inline-BBCode-Bildern) ebenfalls in **„Alle Bilder im Überblick“** an, falls sie noch nicht als eigener Anhang verknüpft sind.
   - `tests/run_tests.php`: Neuer Test **#216** (`Download-Bilder unter Downloadserver (Fallback + Deduplizierung), ACP-Überblick & referenzsicheres Löschen`).

### Verifikation, Release-Build & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`216/216` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`260 Dateien | 874,1 KB`), `MyNextCMS-1.0.0.zip` (`359 Dateien | 1.703,4 KB`).
- **Synchron ausgerollt & live verifiziert (`HTTP 200`, `FATAL=NO`):**
  - `https://mynextcms.com/`: Alle **`30/30`** Download-Detailseiten (`#03`–`#32`) live geprüft – überall **„Bilder zu diesem Download“** unter Downloadserver, Screenshot-Galerie & vollständiger ACP-Überblick (`uploads/downloads/` ZIPs inkl. Dateigröße aktualisiert).
  - `https://mynextgaming.de/`: 3 Core-Dateien synchronisiert; `#290` (*CoD 1.5 Patch* mit Cover: `hasSide=True`), `#20` (*cod4_pach1.1* mit 40×40-Icon: `hasSide=False`) verifiziert.
  - `https://github.com/jockel166/MyNextCMS`: Commit `18c5dd473af9e36b858b7f5ba8a70f12f3a79b75` + aktualisierte Release-Assets (`MyNextCMS-1.0.0-Core.zip` & `MyNextCMS-1.0.0.zip` unter `v1.0.0`).



---

## Schritt 381 – 2026-12-31: Offizielle Live-Demo & Test-Instanz `https://demo.mynextcms.com/` (Variante B: Public Read-Only, alle 25 AddOns & Demo-Daten)

### Ziel
Aufbau einer vollständig getrennten, 100 % neutralen **Live-Demo- & Staging-Instanz** unter **`https://demo.mynextcms.com/`** mit eigener Datenbank, allen 25 aktivierten 1-Klick-AddOns, realistischen Demo-Benutzern und Beispiel-Inhalten – sowohl als öffentliche, spamsichere Live-Demo (Variante B, Read-Only) als auch als sichere Grundlage für 100 % neutrale AddOn-Screenshots, bebilderte Schritt-für-Schritt-Anleitungen und künftige Tests (z. B. 1-Klick-Updater `1.1.0`).

### Durchgeführte Maßnahmen
1. **Infrastruktur & Isolation (cPanel / SSH, PHP 8.5.14):**
   - Subdomain `demo.mynextcms.com` mit eigenem Docroot (`/home/kqkzovjx/public_html/demo.mynextcms.com`, Wildcard-SSL) angelegt.
   - Eigene, strikt getrennte MySQL-Datenbank `kqkzovjx_mncdemo` + Benutzer `kqkzovjx_mncdem` angelegt.
   - Offizielles neutrales Komplettpaket `MyNextCMS-1.0.0.zip` (`356` Webroot-Dateien) entpackt, per `Installer::runDatabaseSetup()` & `Installer::writeConfigFile()` installiert, `install.php` sofort entfernt (`HTTP 404`).
   - `.htaccess` (cPanel-PHP-Direktiven, HTTPS-Redirect auf `demo.mynextcms.com`, Pretty-URLs, `X-Robots-Tag: noindex, nofollow, noarchive`) sowie `robots.txt` (`Disallow: /`) eingerichtet.
2. **Alle 25 1-Klick-AddOns & vollständiges Demo-Seeding (100 % Clean-Room):**
   - Alle **25** AddOns über `install()` aktiviert und mit realistischen, neutralen Beispiel-Daten befüllt:
     - **10 Demo-Benutzer** (`Jockel`, `Lena_Mod`, `Markus_Dev`, `Timo_FPS`, `Sarah_Strat`, `Niklas_92`, `Julia_Design`, `Kevin_Taktik`, `Max_K`, `Hannah_Stream`) mit Rollen, Statusfarben, Galerie-Avataren und Geburtsdaten (inkl. heutigem Geburtstag für den Geburtstagskalender).
     - **Core-Inhalte:** 4 News, 3 Artikel, 3 Downloads (inkl. `mnc_attachments`), 4 Weblinks, 1 aktive Portal-Umfrage, 3 Foren-Themen mit 8 Beiträgen, Foren-Umfrage & Bedankungen, 4 Gästebuch-Einträge.
     - **AddOn-Daten:** Bildergalerie 2.0 (3 Alben, 8 neutrale Screenshots + 480×360-GD-Thumbnails), Eventkalender (5 Events + RSVPs), Member & Squads (3 Squads, 10 Zuordnungen), Turniermanager 2.0 (*Winter-Cup 2027* 8-Spieler-K.o.-Bracket mit Viertelfinals & Halbfinals), Warplaner (3 Clanwars + Lineup) & Clankasse (6 Buchungen, öffentlich einsehbar in der Demo), Spendenbalken (3 Kostenpunkte + 4 Spenden), Kniffel (7 Highscores bis 318 Punkte + Kommentare), Gameserver-Viewer (2 Demo-Server mit Live-Cache), TS3/Voice-Viewer (5 Channels, 6 Demo-Clients im echten `cid`/`pid`-Schema), User Awards (4 Awards, 5 Verleihungen), Usermap OSM (8 DACH-Standorte), Video-Mediathek 2.0 (3 DSGVO-2-Klick-Demo-Videos), Shoutbox (6 Einträge), Link Us (3 lokale GD-Banner `468×60`, `234×60`, `88×31`), Teaser-Slider 2.0 (3 Startseiten-Slides).
   - **Theme & Read-Only-Schutz:** `MyNextCMS Modern` (Dunkel als Standard + Live-Design-Switcher für Hell/Dunkel & alle 11 Farbdesigns); Registrierung, Gast-Kommentare, Gast-Gästebuch, Gast-Shoutbox, Einreichungen, Kontakt, FightUs & JoinUs zum Schutz vor Spam deaktiviert.
   - Aufgeräumtes 3-Ebenen-Top-Menü (`Startseite`, `Inhalte ▾`, `Community ▾`, `Gaming & Clan ▾`, `Link Us`, `Download & Doku`) sowie 12 aktive Seitenboxen links/rechts.

### Live-Verifikation
- **Alle `28/28` Frontend-Routen** auf `https://demo.mynextcms.com/` (`/` bis `/privacy`, inkl. sämtlicher AddOn-Module) live geprüft: **`HTTP 200`, `0` Fatal Errors, `0` Warnings/Deprecations/Notices**.
- **Sicherheits- & SEO-Checks:** `X-Robots-Tag: noindex` = `True` · `robots.txt Disallow: /` = `True` · Registrierung deaktiviert = `True` · `install.php` = `HTTP 404`.
- **Codebasis lokal unverändert sauber:** `267/267` PHP-Dateien lint-frei · `216/216` Tests bestanden · `0` Warnungen.



---

## Schritt 382 – 2026-12-31: 100 % neutrale Demo-Screenshots für `mynextcms.com`, bebildertes Handbuch (`doku.mynextcms.com`) & Live-Demo-Verlinkung

### Ziel
1. Ersetzung sämtlicher Download-Screenshots auf `https://mynextcms.com/` durch 22 frische, 100 % neutrale `960×540`-Screenshots (16:9) direkt aus der offiziellen Live-Demo `https://demo.mynextcms.com/`.
2. Erweiterung des offiziellen Online-Handbuchs `https://doku.mynextcms.com/` (`docs/`) um 11 eingebettete lokale Modul-Screenshots (`docs/img/*.png`) samt lokaler Klick-Lightbox (0 CDNs) sowie Changelog-Update.
3. Prominente Verlinkung von **`Live-Demo` (`https://demo.mynextcms.com/`)** im Top-Menü, Footer und Willkommenstext von `https://mynextcms.com/`, im Header/Sidebar/Footer von `https://doku.mynextcms.com/` sowie in der GitHub-[`README.md`](README.md).

### Durchgeführte Maßnahmen
- **Demo-Feinschliff (`https://demo.mynextcms.com/`):** Echter `MyNextCMS Modern` Dark-Mode (`mng_theme_mode = 'dark'`), Gast-Popup im `popup-generator` abgeschaltet, doppelte Header-Leisten (`top-login-bar` / `dropdown-menu`) im Modern-Theme deaktiviert und textfreie Gradient-Grid-Hintergründe für den Teaser-Slider erzeugt.
- **22 neutrale Demo-Screenshots (`960×540`, 16:9):** Per Headless-Edge (`1280×720`) direkt aus `demo.mynextcms.com` aufgenommen, via PHP 8.5 GD verlustfrei auf `960×540` skaliert und auf `mynextcms.com` (`/uploads/media/dl_shots/`) unter eindeutigen neuen `demo_*.png`-Dateinamen ausgerollt (Cache-Busting gegen Browser-Cache; alle 14 alten `mng_*.png`-Dateien entfernt, 28 `mnc_contents` & 35 `mnc_attachments` umgestellt – inkl. separatem `demo_birthdays.png` für `#06`, `demo_calendar.png` für `#07` und zusätzlichem `demo_treasury.png` für `#10`; per Headless-Edge-Vollbild-Screenshot von `https://mynextcms.com/downloads` visuell abgenommen).
- **Bebildertes Online-Handbuch (`docs/`):**
  - `docs/index.html`: Live-Demo-Links (Header, Sidebar, Footer), 11 `<figure>`-Vorschaukarten in den Kapiteln 01, 02 & 08 sowie Changelog `Update 31.12.2026 (Build 216)`.
  - `docs/assets/doku.css` & `docs/assets/doku.js`: Responsives 2-Spalten-Screenshot-Grid (`.d-shot-grid`, `.d-figure`) + leichtgewichtige lokale Klick-Lightbox (`.d-lightbox`, ESC & Klick schließt).
  - `docs/img/` (11 PNGs, 100 % lokal, 0 externe CDNs).
- **Verlinkung „Live-Demo“:**
  - `https://mynextcms.com/`: Neuer Top-Menüpunkt `Live-Demo`, Footer-Link `Live-Demo` sowie direkter Demo-Hinweis im Startseiten-Willkommenstext.
  - `README.md`: Prominenter Link `https://demo.mynextcms.com` direkt unter der Projektseite.

### Verifikation & Synchron-Deploy
- **PHP-8.5-Testsuite:** `267/267` PHP-Dateien lint-frei · **`216/216` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Live verifiziert (`HTTP 200`, `FATAL=NO`):**
  - `https://mynextcms.com/` (`LIVE_DEMO=True`, `#06 demo_birthdays.png=True`, `#10 demo_treasury.png=True`, `8/8` Stichproben-Screenshots `HTTP 200`).
  - `https://doku.mynextcms.com/` (`DOKU_DEMO_LINK=True`, alle `11/11` Handbuch-Bilder `HTTP 200`).
  - `https://github.com/jockel166/MyNextCMS`: Commit `5168538a3a23db5fbd48d28fe67381e48f4cc06f` (`README.md`, `docs/` + 11 lokale Handbuch-Screenshots).



---

## Schritt 383 – 2026-12-31: Interaktiver Read-Only Demo-Modus (`Demo-User` & `Demo-Admin` + Auto-Reset), Responsive-Header-Fix (0 px Überlappung) & Touch-Dropdowns

### Ziel
Umsetzung des Praxis-Feedbacks (inkl. Smartphone-Querformat-Screenshot) in 4 abgestimmten Paketen:
1. **Responsive Top-Menü ohne Überlappung (`themes/mynextcms`):** Verhindern des Zusammenlaufens von Logo, Top-Menü und Login-Buttons im Smartphone-Querformat / Tablet-Bereich (`921px–1180px`) sowie auf Desktop bei vielen Menüpunkten.
2. **Touch-/Handy-Dropdowns (`assets/js/app.js` + `base.css` + Layouts):** 1. Tipp auf einen Menüpunkt mit Untermenü (z. B. `Dokumentation ▾`, `Inhalte ▾`, `Community ▾`) klappt das Untermenü am Handy/Tablet sauber auf, statt sofort weiterzuleiten.
3. **Aufgeräumte Navigation & Hero (`mynextcms.com` & `docs/`):** Entfernung von `Live-Referenz` zugunsten der offiziellen `Live-Demo` (`https://demo.mynextcms.com/`).
4. **Wasserdichter Read-Only Live-Demo-Modus (`demo_mode`) auf `https://demo.mynextcms.com/`:** Öffentlicher **`Demo-User`** (`user@demo.mynextcms.com`) und **`Demo-Admin`** (`admin@demo.mynextcms.com`) mit vollem Frontend- & ACP-Einblick im strikten Nur-Lesen-Modus, 1-Klick-Demo-Leiste sowie täglichem automatischem Golden-Snapshot-Reset per Server-Cronjob.

### Konkrete Architektur- & Umsetzungsentscheidungen
- **Responsive Header & Touch-Dropdowns:**
  - `upload_files/themes/mynextcms/theme.css` & `upload_files/themes/mynextcms/views/layout.php`: Kompakter `☰ Menü`-Button (`#mncModHeaderNavBtn`, `.mnc-mod-icon-btn.mnc-mod-nav-toggle`) direkt in der Header-Aktionsleiste ab `max-width: 1180px` (bis `921px`; ab `920px` übernimmt `.mnc-mod-mobbar`), `flex-wrap: wrap` auf Desktop `.mnc-dropdown-bar` und strikte `.is-sub-open`-Steuerung (Desktop-`:hover` gekapselt in `@media (hover: hover) and (pointer: fine)`).
  - `upload_files/assets/js/app.js`, `upload_files/assets/css/base.css`, `upload_files/themes/default/views/layout.php` & `upload_files/themes/mynextgaming/views/layout.php`: Einheitliche `has-sub`-Markierung und zentraler Touch-/Mobil-Click-Handler in `app.js` (1. Tipp öffnet Untermenü & schließt Geschwister, 2. Tipp folgt echter URL oder schließt Dummy-Link `#`, Klick außerhalb / `ESC` schließt alle offenen Dropdowns).
  - `upload_files/themes/mynextcms/views/home.php`: Hero-Button `Live-Referenz` durch `Live-Demo` (`https://demo.mynextcms.com/`, bzw. im Demo-Modus selbst `Projektseite`) ersetzt; auf `mynextcms.com` zusätzlich Menüpunkt `#5 (Live-Referenz)` entfernt.
- **Core Read-Only Demo-Modus (`demo_mode`, Standard `false` → 0 Einfluss auf Produktiv-Installationen):**
  - `upload_files/app/Core/Config.php`: Neue Helper `isDemoMode()` & `demoAccounts()` (gelesen ausschließlich aus `config/config.php`).
  - `upload_files/app/Core/App.php`: Zentraler Frontend-Read-Only-Guard (blockiert im `demo_mode` alle `POST`-Anfragen außer `login`, `logout`, `demo-login`, `switch-theme`; 0 DB-Writes bei Besuchen/Sessions; `renderDemoBarHtml()` über Hook `layout.before_header` für alle Themes; neue Route `demo-login`).
  - `upload_files/app/Core/AdminApp.php`: Zentraler ACP-Read-Only-Guard (blockiert im `demo_mode` **alle `POST`-Anfragen** im gesamten ACP inkl. aller 25 AddOns, blockiert `backup-download`, `sysinfo&phpinfo=1` sowie mutierende `GET`-Query-Parameter, bindet `demoBarHtml` im ACP-Layout ein).
  - `upload_files/app/Admin/MaintenanceController.php`: Doppelte `phpinfo()`-Sperre + Maskierung sensibler Server-Details (`db_name`, `os`, `server_software`) im `demo_mode`.
  - `upload_files/app/Core/Auth.php` & `upload_files/app/Controllers/AuthController.php` & `upload_files/themes/default/views/auth/login.php`: Schreibfreie Demo-An-/Abmeldung, 1-Klick-`demoLogin()` (für Demo-User & direkten Sprung als Demo-Admin ins ACP) sowie übersichtliche Demo-Zugangskarte auf der Login-Seite.
  - `upload_files/app/Services/Mailer.php`: Harter Abbruch in `Mailer::send()` im `demo_mode` (0 ausgehende E-Mails möglich).
  - `demo.mynextcms.com` Server-Setup: `Demo-User` (`#11`, `user@demo.mynextcms.com`, Rolle `member`) & `Demo-Admin` (`#12`, `admin@demo.mynextcms.com`, Rolle `admin`) angelegt, alle E-Mails in der Demo-DB auf `@demo.mynextcms.com` neutralisiert, Golden-SQL-Snapshot (`/home/kqkzovjx/private_backups/demo_golden_snapshot.sql.gz`, `38,6 KB`) erstellt, Reset-Skript (`/home/kqkzovjx/private_backups/reset_demo.php`) getestet (`DEMO_RESET_OK`) und als täglicher Cronjob (`0 4 * * *`) eingetragen.

### Geänderte Dateien (17 Dateien)
- `upload_files/assets/css/base.css`
- `upload_files/assets/js/app.js`
- `upload_files/app/Core/Config.php`
- `upload_files/app/Core/Auth.php`
- `upload_files/app/Core/App.php`
- `upload_files/app/Core/AdminApp.php`
- `upload_files/app/Services/Mailer.php`
- `upload_files/app/Controllers/AuthController.php`
- `upload_files/app/Admin/MaintenanceController.php`
- `upload_files/app/Admin/views/layout.php`
- `upload_files/themes/default/views/layout.php`
- `upload_files/themes/default/views/auth/login.php`
- `upload_files/themes/mynextcms/theme.css`
- `upload_files/themes/mynextcms/views/layout.php`
- `upload_files/themes/mynextcms/views/home.php`
- `upload_files/themes/mynextgaming/views/layout.php`
- `docs/index.html` *(Build-218-Changelog & Sidebar bereinigt)*
- `tests/run_tests.php` *(Test #200.2b auf zentrales `app.js` angepasst + neue Tests **#217** & **#218**)*

### Verifikation, Release-Build & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`218/218` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`260 Dateien | 879,9 KB`), `MyNextCMS-1.0.0.zip` (`359 Dateien | 1.709,7 KB`), `MyNextCMS-Theme-Modern-1.0.0.zip` (`5 Dateien | 24,1 KB`), `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (`18 Dateien | 1.225,7 KB`).
- **Live- & Screenshot-Verifikation (`15/15` E2E-Live-Checks bestanden):**
  - `https://mynextcms.com/`: `HTTP 200`, `Live-Referenz` aus Top-Menü & Hero entfernt, per Headless-Edge-Live-Screenshot (`980×680`) 0 px Header-Überlappung bestätigt.
  - `https://demo.mynextcms.com/`: `HTTP 200`, 1-Klick-Demo-Admin-Login → `/admin/dashboard` (`HTTP 200`), `POST /admin/config` blockiert (`302`, 0 DB-Änderungen), `/admin/sysinfo?phpinfo=1` & `/admin/backup-download` blockiert (`302`), DB-Name maskiert, per Headless-Edge-Live-Screenshot (`1280×720`) visuell abgenommen, täglicher Auto-Reset-Cronjob (`0 4 * * *`) aktiv.
  - `https://doku.mynextcms.com/`: `HTTP 200`, Build-218-Changelog live.
  - `https://mynextgaming.de/`: `13/13` Core-/Layout-Dateien synchron via cPanel-API aktualisiert, `HTTP 200`, Demo-Mode inaktiv.
  - `https://github.com/jockel166/MyNextCMS`: Neutraler Code-Commit + aktualisierte Release-Assets (`v1.0.0`) gepusht.



---

## Schritt 384 – 2026-12-31: Markenrechtliche Komplett-Bereinigung – AddOn „Würfelpoker“ (`games-dicepoker`, 5er-Pasch) & 100 % prozedurale WebAudio-Sound-Engine

### Ziel
Vollständige, rückstandsfreie Entfernung des markenrechtlich geschützten Namens (*Schmidt Spiele GmbH*, Klasse 9/28) aus der gesamten Codebasis, allen Release-ZIPs, der Dokumentation, der Live-Demo, GitHub sowie der Live-Referenz `mynextgaming.de` – bei gleichzeitiger Ablösung jeglicher alter MP3-Verweise durch eine 100 % eigene, realistische HTML5-WebAudio-Synthese und 100 % verlustfreier Übernahme aller bestehenden Highscores.

### Durchgeführte Maßnahmen
- **Plugin-Umbenennung & Clean-Room-WebAudio (`upload_files/plugins/games-dicepoker/`):**
  - `plugins/games-kniffel/` vollständig entfernt und durch `plugins/games-dicepoker/` ersetzt (`MyNextCMS\Plugins\GamesDicePoker\`, `DicePokerService`, `DicePokerRenderer`, `DicePokerAdminRenderer`).
  - Tabellen `mnc_plug_dicepoker_games` (Spalten `f_five_kind`, `bonus_five_kind`) & `mnc_plug_dicepoker_comments`, Routen `dicepoker` / `dicepoker-popup` / `dicepoker-api` / `dicepoker-admin`, Widget `dicepoker_box`, Profil-Tab `dicepoker`, Recht `plugin.games_dicepoker`.
  - Spieltitel **`Würfelpoker (Spiele-Ecke 2.0)`**, 50-Punkte-Feld **`5er-Pasch`**, Zusatzbonus **`Bonus-5er-Pasch`**.
  - **100 % prozedurale WebAudio-Sound-Engine** in `DicePokerRenderer.php`: entfernt sämtliche MP3-Abfragen (`uploads/...-sounds/`), erzeugt stattdessen realistische Würfelbecher-Klappergeräusche (Bandpass-gefilterte Rausch-Bursts + Holz-Klicks), Halte-Klicks, 0-Punkte-Ton und 5er-Pasch-Fanfare vollständig mathematisch im Browser (0 KB Fremd-Audio, 0 Urheberrechtsrisiko).
- **Querverweise, Doku & Tests bereinigt:**
  - `upload_files/app/Admin/PluginsController.php`, `upload_files/plugins/extended-status/StatusService.php` & `StatusRenderer.php`, `docs/index.html`, `docs/img/demo_dicepoker.png` (`960×540` frisch aus `demo.mynextcms.com/dicepoker`), `INSTALLATIONSANLEITUNG.htm`, `README.md`.
  - `tests/run_tests.php`: alle AddOn-Tests auf `games-dicepoker` / `Würfelpoker` umgestellt + neuer Test **#219** (dauerhafter Marken- & Pure-WebAudio-Clean-Room-Guard über ganz `upload_files/`).
- **Verlustfreie Live-Migrationen & Aufräumen aller 5 Instanzen:**
  - **`https://mynextgaming.de/`:** `21/21` Dateien ins echte Webroot (`/home/trmqwcje/public_html/mynextcms`) ausgerollt, **alle `17.014/17.014` Spiele/Highscores & `6/6` Kommentare 100 % verlustfrei migriert**, alten Plugin-Ordner (`5` Dateien) sowie alte Flash-AddOn-MP3s (`uploads/kniffel-sounds/`, `6` Dateien) rückstandsfrei entfernt.
  - **`https://demo.mynextcms.com/`:** `7/7` Demo-Spiele & `2/2` Kommentare migriert, alten Plugin-Ordner entfernt, Golden-Snapshot (`/home/kqkzovjx/private_backups/demo_golden_snapshot.sql.gz`, `38,6 KB`) neu erzeugt.
  - **`https://mynextcms.com/`:** Download `#18` auf `AddOn: Würfelpoker (Spiele-Ecke 2.0) (v1.0.0)` inkl. `MyNextCMS-Addon-games-dicepoker-1.0.0.zip` (`60,1 KB`) & `demo_dicepoker.png` umgestellt, alte ZIP- und Bilddateien gelöscht, Texte bereinigt.
  - **`https://doku.mynextcms.com/`:** Aktualisierte `index.html` + `img/demo_dicepoker.png` live, altes Bild entfernt.
  - **`https://github.com/jockel166/MyNextCMS`:** Atomarer Commit (löscht alte Plugin-Dateien & `demo_kniffel.png`, fügt `games-dicepoker/` & `demo_dicepoker.png` hinzu) + Release `v1.0.0` Assets (`MyNextCMS-1.0.0.zip`) aktualisiert.

### Verifikation
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`219/219` Tests bestanden**, **`0` Warnungen/Deprecations**, **`0` geschützte Würfelspiel-Marken in `upload_files/`**.
- **Live verifiziert (`HTTP 200`, `FATAL=NO`):** `https://demo.mynextcms.com/dicepoker`, `https://mynextgaming.de/dicepoker`, `https://mynextcms.com/downloads/18`, `https://doku.mynextcms.com/img/demo_dicepoker.png`.



---

## Schritt 385 – 2026-12-31: Mobiler ACP-Header ohne Überlappung (`<= 820px`), Außenklick-Drawer & Demo-Dashboard-Feinschliff

### Ziel
Behebung der im Smartphone-Hochformat-Screenshot gemeldeten Überlappung in der mobilen ACP-Kopfzeile (`.mnc-acp-topbar`: `Demo-Admin`, `Abmelden`, `Private Nachrichten`, `Webseite` schoben sich über den `Menü`-Button und den Seitentitel), Verbesserung des mobilen ACP-Sidebar-Drawers sowie Ausblenden der Backup-Erinnerung im Read-Only-Demo-Modus.

### Geänderte Dateien (4 Dateien)
- `upload_files/assets/css/acp.css` *(ab `<= 820px` sauberer 2-zeiliger Umbruch der `.mnc-acp-topbar` – Zeile 1: `Menü`-Button + Brand, Zeile 2: Benutzer-Pill & Aktionslinks mit `flex-wrap: wrap`; Sidebar-Drawer auf `top: 0; z-index: 120`, damit er auch unterhalb der Live-Demo-Leiste vollflächig & sauber aufklappt)*
- `upload_files/assets/js/acp.js` *(mobiler ACP-Sidebar-Drawer schließt nun auch bequem bei Außenklick und `ESC`)*
- `upload_files/app/Admin/DashboardController.php` *(unterdrückt die gelbe „Backup-Empfehlung“-Warnung im Read-Only-`demo_mode`)*
- `tests/run_tests.php` *(neuer Test **#220**: `Mobiler ACP-Header (2-zeiliger Umbruch <= 820px ohne Überlappung, Drawer Außenklick & Demo-Backup-Hinweis)`)*

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`220/220` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Synchron ausgerollt auf:** `https://mynextcms.com/`, `https://demo.mynextcms.com/`, `https://mynextgaming.de/` & `https://github.com/jockel166/MyNextCMS` (inkl. aktualisierter `MyNextCMS-1.0.0-Core.zip` & `MyNextCMS-1.0.0.zip`).



---

## Schritt 386 – 2026-12-31: Realistischer 2-Phasen-WebAudio-Würfelton (`Würfelpoker`) & Vollständiges Urheberrechts-/Marken-Audit (`Popup-Generator` bereinigt)

### Ziel
1. Wiederherstellung eines lauten, klaren, realistischen Würfeltons für **Würfelpoker** (`games-dicepoker`) – 100 % eigenständig per HTML5 Web Audio API ohne fremde MP3-Dateien.
2. Vollständige Urheberrechts-, Marken- & Lizenzprüfung über sämtliche Dateien, Assets, Icons, Avatare, Plugins, Themes & Dokumentationen in `MyNextCMS`.

### Durchgeführte Maßnahmen & Audit-Ergebnis
- **Realistische 2-Phasen-Würfel-Sound-Engine (`upload_files/plugins/games-dicepoker/DicePokerRenderer.php`):**
  - Master-Kompressor (`DynamicsCompressorNode` + `GainNode 1.75`) für kräftige, klare Wiedergabe auf Desktop- & Smartphone-Lautsprechern.
  - Async-sicheres `c.resume().then(...)`, sodass bereits der allererste Klick zuverlässig abgespielt wird.
  - **2-Phasen-Würfelwurf (`dice`, ~1,05 s synchron zur Würfel-Animation):** Phase 1 (*Würfelbecher schütteln*: 6 hohle Holz-/Becher-Schläge) → Phase 2 (*5 Würfel fallen & kullern auf dem Spieltisch aus*: 9 realistisch abbremsende, leiser werdende Holz-/Elfenbein-Klicks); plus kräftiger Halte-Ton, 0-Punkte-Ton, 5er-Pasch-Fanfare und Spielende-Applaus.
  - DOM-ID `kpBonusWürfelpoker` auf ASCII `kpBonusFiveKind` bereinigt.
- **Vollständiges Urheberrechts- & Marken-Audit über `upload_files/`:**
  - **Fremdcode / CDNs / Fonts / Icons / Binär-Assets:** `0` PHPKIT-/Fremdcode-Reste, `0` geschützte Würfelspiel-Marken, `0` externe CDNs/Fonts/Icons, alle `36` Avatare & Kategoriebilder sind selbst generierte Clean-Room-SVGs, `0` fremde Audio-/Bilddateien im öffentlichen Paket.
  - **Gefundener & sofort behobener Altlast-Punkt in `upload_files/plugins/popup-generator/PopupService.php`:** Die 12 historischen Sound-Preset-Bezeichnungen enthielten noch fremde Personen-/Markennamen (*„Kaya Yanar“*, *„AOL-Stimme“*, *„Ostfront“*). Alle 12 Preset-Labels wurden auf 100 % neutrale, eigenständige Bezeichnungen umgestellt (`tests/run_tests.php` Test **#172.3** & **#219.4** angepasst/erweitert).
  - **Einordnung externer Schnittstellen-Namen:** Kompatibilitätsangaben wie *YouTube*, *Vimeo*, *Twitch*, *TeamSpeak 3*, *Discord*, *OpenStreetMap*, *PayPal* oder Gameserver-Protokolle (*Call of Duty*, *Counter-Strike*, *Battlefield*) sind zulässige beschreibende/nominative Schnittstellen-Hinweise (§ 23 MarkenG), keine eigenen Produkt- oder Markennamen.

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`220/220` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Synchron ausgerollt auf:** `https://mynextcms.com/`, `https://demo.mynextcms.com/`, `https://mynextgaming.de/` & `https://github.com/jockel166/MyNextCMS` (inkl. aktualisierter ZIPs `MyNextCMS-1.0.0.zip`, `MyNextCMS-Addon-games-dicepoker-1.0.0.zip` & `MyNextCMS-Addon-popup-generator-1.0.0.zip`).



---

## Schritt 387 – 2026-12-31: Würfelpoker-Audio-Feinschliff – 5 unabhängige Physik-Würfel-Kollisionen statt gleichmäßigem Ticken

### Ziel
Ersetzen der noch zu regelmäßig abbremsenden Klick-Folge (Glücksrad-Eindruck) durch eine physikalisch modellierte **5-Würfel-Kollisions-Synthese** in `DicePokerRenderer.php` (100 % Clean-Room HTML5 Web Audio API, 0 externe Dateien).

### Umsetzung
- `upload_files/plugins/games-dicepoker/DicePokerRenderer.php`:
  - `dieHit()` simuliert ultra-kurze, trockene Acryl-/Elfenbein-Aufprall-Transienten (`8–14 ms` Impulsrauschen + 2 feste Modalfrequenzen `2,1–5,4 kHz` ohne tonales Auf-/Ab-Pitchen + dezenter Tisch-Thud).
  - Jeder der **5 Würfel** fällt mit eigener Startzeit, eigener Sprunghöhe und eigenem Abprall-Faktor (`0,48–0,66`) inkl. zufälliger Würfel-auf-Würfel-Doppelklicks (`11–20 ms`), sodass ein echtes, lebendiges, chaotisches Würfel-Klappern entsteht (kein regelmäßiges Rad-Ticken mehr).
- `tests/run_tests.php`: Test **#219.3** auf `dieHit` aktualisiert.

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** `267/267` PHP-Dateien fehlerfrei · `220/220` Tests bestanden · `0` Warnungen.
- **Synchron live ausgerollt auf:** `mynextgaming.de`, `demo.mynextcms.com`, `mynextcms.com` (inkl. ZIPs) & GitHub.



---

## Schritt 388 – 2026-12-31: Echte Studio-Würfel-Sounds unter CC0 1.0 Public Domain (`Kenney Casino Audio`) für „Würfelpoker“

### Ziel
Ersatz der künstlichen Oszillator-Würfelgeräusche durch **echte, studioaufgenommene Würfel-Sounds** unter **Creative Commons Zero (CC0 1.0 Universal – Public Domain / gemeinfrei, 100 % GPL-v3.0-kompatibel, ohne Lizenzgebühren oder Urheberrechtsrisiko)**.

### Umsetzung
- **6 echte CC0-Studio-Audiodateien + `LICENSE-CC0.txt`** in `upload_files/plugins/games-dicepoker/assets/sounds/` integriert (`~62 KB` gesamt, Quelle: *Kenney Vleugels – Casino Audio 1.1*, `CC0 1.0 Universal`):
  - `dice-shake-1.ogg` (echtes Würfelbecher-Schütteln)
  - `dice-throw-1.ogg`, `dice-throw-2.ogg`, `dice-throw-3.ogg` (3 abwechselnde echte Würfelwürfe auf dem Spieltisch)
  - `dice-grab-1.ogg` (Würfel halten / HOLD)
  - `chip-lay-1.ogg` (Punkte eintragen / Klick)
  - `LICENSE-CC0.txt` (dokumentierter CC0-1.0-Nachweis direkt im AddOn)
- `upload_files/plugins/games-dicepoker/DicePokerRenderer.php`: `soundEngine` lädt die CC0-`.ogg`-Dateien lokal per WebAudio `decodeAudioData` (mit `HTMLAudioElement`-Fallback), kombiniert beim Würfeln echtes Becher-Schütteln (`dice-shake-1.ogg`) + nach `280 ms` abwechselnd einen der 3 echten Würfelwürfe (`dice-throw-1..3.ogg`) und nutzt weiterhin WebAudio-Töne für die musikalische 5er-Pasch-Fanfare & den 0-Punkte-Ton.
- `tests/run_tests.php`: Test **#219.3** prüft Vorhandensein der CC0-Dateien & `LICENSE-CC0.txt` sowie 0 Alt-MP3-Verweise.

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** `267/267` PHP-Dateien fehlerfrei · `220/220` Tests bestanden · `0` Warnungen.
- **Synchron ausgerollt auf:** `mynextgaming.de`, `demo.mynextcms.com`, `mynextcms.com` (inkl. ZIPs) & GitHub; `HTTP 200` auf `plugins/games-dicepoker/assets/sounds/dice-shake-1.ogg` & `dice-throw-1.ogg` live geprüft.


---

## Schritt 389 – 2027-01-01: Erweiterte Status-Navbox (`extended-status`) – Persistenter Tagesverlauf für „Gestern online“

### Ziel
Behebung des Fehlers in der Erweiterten Status-Navbox (`plugins/extended-status`), bei dem Benutzer aus dem Block **„Gestern“** verschwanden, sobald sie am heutigen Tag wieder online waren (weil `mnc_users.last_activity_at` pro Benutzer immer nur den aktuellsten Einzelzeitstempel speichert).

### Architektur & Umsetzung (100 % Clean-Room, 0 Core-Patches, 0 DB-Schema-Änderungen)
- **`upload_files/plugins/extended-status/StatusService.php`:**
  - Neuer `flock`-geschützter, DSGVO-konformer Tagesverlauf unter `storage/cache/extended_status_days.json` (speichert pro Kalendertag `YYYY-MM-DD` nur `user_id => max_timestamp`, max. 1 Schreibvorgang pro Minute bei Aktivität, automatisches Pruning aller Tage älter als `max(7, last_online_days) + 1`, im Demo-Modus strikt Read-Only, bei SQLite-Testdatenbanken vollständig isoliert im Speicher bzw. über `setHistoryFilePath()` testbar).
  - **Erstbefüllungs-/Seed-Fallback:** Kombiniert neben `mnc_users.last_activity_at` auch `mnc_users.last_login_at` sowie `mnc_audit_log` (per `INNER JOIN` auf aktive Nicht-Ghost-Konten), sodass bereits gestrige Logins/Aktivitäten unmittelbar ab dem ersten Aufruf unter „Gestern“ sichtbar werden.
  - **Live-Verifikation & Datenschutz:** Alle Benutzerdaten (`username`, `role_slug`, `is_main_admin`, `status = 1`, `is_ghost = 0`) werden live per Bulk-Query aus `mnc_users` aufgelöst – gesperrte, gelöschte oder auf Ghost umgestellte Benutzer verschwinden sofort aus allen Tages-Buckets.
  - **DST-sichere Kalendertage & UX:** Umstellung auf `DateTimeImmutable('today')->modify("-{$d} days")` (fehlerfrei bei Sommer-/Winterzeitumstellung), deutsche Wochentag-Kürzel (`Mo`–`So`) ab Tag 3 sowie Standard `last_online_per_day => 10`.
- **`upload_files/plugins/extended-status/Plugin.php`:**
  - Zusätzliche Event-Listener auf `auth.logged_in` und `layout.before_header` (über `StatusService::recordUserActivity()`), damit aktive Benutzer auch auf Seiten ohne gerenderte Status-Navbox im Tagesverlauf festgehalten werden.
- **`tests/run_tests.php`:**
  - Neuer Test **#221** prüft echten Mehrtages-Verlauf (User an beiden Tagen online bleibt unter „Gestern“ mit gestriger Uhrzeit erhalten), automatisches Pruning veralteter JSON-Tage, Ghost-Schutz, deutsche Wochentag-Kürzel und `last_login_at`-Seed-Fallback.

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`221/221` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0.zip` (`1.766,8 KB`), `MyNextCMS-Addon-extended-status-1.0.0.zip` (`31,6 KB`).
- **Synchron live ausgerollt & verifiziert (`HTTP 200`, `FATAL=NO`):** `https://mynextgaming.de/` (inkl. verifizierter Erstellung von `storage/cache/extended_status_days.json`), `https://mynextcms.com/` (inkl. aktualisierter Download-ZIPs & Dateigrößen), `https://demo.mynextcms.com/` sowie `https://github.com/jockel166/MyNextCMS` (Commit & Release-Asset `v1.0.0`).


---

## Schritt 390 – 2027-01-02: Fix Bedankomat-Topliste 404 (`/forum-thanks-top`) & Kalender-Mini-Widget Monats-/Jahreswechsel-Reset

### Ziel
Behebung zweier im Live-Betrieb auf `mynextgaming.de` festgestellter Fehler:
1. Klick auf **„Bedankomat-Topliste“** im Foren-Header führte zu **Fehler 404** unter `/forum-thanks-top`, da der Link auf die falsche Route zeigte (`forum-thanks-top` statt `forum-thanks-toplist`).
2. Die **Kalender-Seitenbox** (`plugins/calendar`) blieb nach dem Jahreswechsel (31.12.2026 → 01.01.2027) bei laufenden 30-Tage-Sessions auf **Dezember 2026** stehen, weil `renderSidebarWidget()` bei jedem Seitenaufruf Monat und Jahr dauerhaft in die Session schrieb.

### Umsetzung
- **`upload_files/themes/default/views/forum/_header.php`:** Link im Foren-Statusbereich von `index.php?route=forum-thanks-top` auf `index.php?route=forum-thanks-toplist` korrigiert.
- **`upload_files/plugins/forum-thanks/Plugin.php`:** Zusätzlich den Kurz-Alias `forum-thanks-top` auf `handleToplist()` registriert, damit auch bestehende Lesezeichen oder direkte Aufrufe von `/forum-thanks-top` sauber mit `HTTP 200` funktionieren.
- **`upload_files/plugins/calendar/Plugin.php`:** In `renderSidebarWidget()` den Basis-Monat `_mnc_cal_base_ym` (`YYYY-MM`) eingeführt. Bei Monats-/Jahreswechsel sowie bei bestehenden Alt-Sessions ohne `_mnc_cal_base_ym` werden veraltete `_mnc_cal_month`/`_mnc_cal_year`-Werte sofort verworfen und der aktuelle Kalendermonat angezeigt. Ein Session-Override wird nur noch bei explizitem Blättern (`cal_month`/`cal_year`) gesetzt und beim Zurückblättern auf den aktuellen Monat wieder entfernt.
- **`tests/run_tests.php`:** Neuer Test **#222** verifiziert den Foren-Header-Link, den Kurz-Alias `forum-thanks-top` (`HTTP 200`) sowie den automatischen Monats-/Jahreswechsel-Reset des Mini-Kalender-Widgets inkl. Legacy-Session-Bereinigung.

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`222/222` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`880,2 KB`), `MyNextCMS-1.0.0.zip` (`1.767,0 KB`), `MyNextCMS-Addon-forum-thanks-1.0.0.zip` (`24,6 KB`), `MyNextCMS-Addon-calendar-1.0.0.zip` (`34,1 KB`).
- **Synchron live ausgerollt & verifiziert (`HTTP 200`):** `https://mynextgaming.de/`, `https://mynextcms.com/` (inkl. aktualisierter Download-ZIPs), `https://demo.mynextcms.com/` sowie `https://github.com/jockel166/MyNextCMS` (Commit & Release-Assets `v1.0.0`).


---

## Schritt 391 – 2027-01-02: Bedankomat-Topliste & Widget – Ehemalige Autoren (`LEFT JOIN`) & konsistente Erkennung verwaister Einträge

### Ziel
Behebung des Widerspruchs in der öffentlichen Bedankomat-Topliste (`plugins/forum-thanks`), bei dem im Header z. B. „2 Danksagungen“ angezeigt wurden, darunter jedoch „Noch keine Danksagungen im Forum vorhanden.“ erschien (wenn Danksagungen auf Beiträge ehemaliger/gelöschter Forenautoren ohne aktiven Account oder auf verwaiste Einträge gelöschter Forenbeiträge zeigten).

### Umsetzung
- **`upload_files/plugins/forum-thanks/Plugin.php`:**
  - `handleToplist()` und `renderTopWidget()` auf `INNER JOIN mnc_forum_posts` + `INNER JOIN mnc_forum_topics` + `LEFT JOIN mnc_users` umgestellt (analog zur ACP-Auswertung, kompatibel mit MySQL `ONLY_FULL_GROUP_BY` und SQLite). Danksagungen an ehemalige/gelöschte Autoren (`author_id = 0` oder gelöschter Account) erscheinen nun sauber mit Autorennamen und Kennzeichnung `(ehemaliges Mitglied)` in der Topliste und im Seitenbox-Widget.
  - Header-Badge zählt konsistent `$totalThanksValid` (nur gültige, existierende Forenbeiträge); echte verwaiste Einträge (`$deadThanksCount = $totalThanksGlobal - $totalThanksValid`) werden Admins in der gelben Wartungsleiste als rotes Hinweis-Badge (`X verwaiste Einträge erkannt`) sowie ggf. im Leer-Hinweis angezeigt und lassen sich per „Tote Einträge aufräumen“ sauber bereinigen.
- **`tests/run_tests.php`:** Neuer Test **#223** prüft verwaiste Einträge (Header-Zähler & Admin-Hinweis), Danksagungen an ehemalige Forenautoren (`author_id = 0`) in Topliste & Widget sowie `clean_dead`.

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`223/223` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0.zip` (`1.767,6 KB`), `MyNextCMS-Addon-forum-thanks-1.0.0.zip` (`25,2 KB`).
- **Synchron live ausgerollt & verifiziert (`HTTP 200`):** `https://mynextgaming.de/`, `https://mynextcms.com/` (inkl. aktualisierter Download-ZIPs & DB-Dateigrößen), `https://demo.mynextcms.com/` sowie `https://github.com/jockel166/MyNextCMS` (Commit & Release-Asset `v1.0.0`).


---

## Schritt 392 – 2027-01-02: `legacy-importer` Bedankomat – `|`-Multi-User-Splitting & Timestamp-Guard

### Ziel
Vollständige Übernahme aller Bedanker bei Altportal-Migrationen, in denen mehrere Benutzer-IDs pro Forenbeitrag in einer einzigen Zeile als `|`-getrennte Liste (z. B. `thank_user = '1|5|12|'`) gespeichert sind, statt nur den ersten Eintrag per `(int)`-Cast zu übernehmen.

### Umsetzung
- **`upload_files/plugins/legacy-importer/LegacyAddonImporter.php` (`importForumThanks`):**
  - Zerlegt `thank_user`/`user_id` sauber an Trennzeichen (`|`, `,`, `;`, Leerzeichen), dedupliziert Benutzer-IDs pro Zeile und legt für jeden gemappten Benutzer idempotent einen eigenen Eintrag in `mnc_forum_thanks` an.
  - **Timestamp-Guard:** Prüft `created_at`/`thank_time`/`thank_date`/`thank_last` auf einen plausiblen Unix-Timestamp (`>= 946684800`, ab Jahr 2000), damit Alt-Datenbanken, in denen `thank_last` statt eines Datums die letzte Benutzer-ID (z. B. `1`) enthält, kein fehlerhaftes `1970`-Datum erzeugen.
- **`tests/run_tests.php`:** Neuer Test **#224** prüft Multi-User-Import (`'10|20|30|20|'`), klassische Einzel-ID, Timestamp-Guard (`thank_last = 1` vs. echter Timestamp) sowie 100 % Idempotenz beim zweiten Durchlauf.

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`224/224` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0.zip` (`1.767,9 KB`), `MyNextCMS-Addon-legacy-importer-1.0.0.zip` (`43,4 KB`).
- **Synchron ausgerollt auf:** `https://mynextgaming.de/`, `https://mynextcms.com/` (inkl. aktualisierter Download-ZIPs & DB-Dateigrößen), `https://demo.mynextcms.com/` sowie `https://github.com/jockel166/MyNextCMS` (Commit & Release-Asset `v1.0.0`).


---

## Schritt 393 – 2027-01-02: `legacy-importer` Freundeslisten-Migration (`buddy`/`user_friends`) & `DISTINCT`-Schutz in `User::listFriends()`

### Ziel
Behebung der leeren Freundeslisten nach einer Altportal-Migration (gemeldet im Benutzerprofil auf `mynextgaming.de`, wo `mnc_user_friends` bislang `0` Einträge enthielt, weil der Daten-Migrationsassistent Altportal-Freundeslisten aus `buddy`/`user_friends` noch nicht übernahm).

### Umsetzung (100 % Clean-Room, 0 Fremdcode)
- **`upload_files/plugins/legacy-importer/LegacyImporter.php`:**
  - `inspectSource()` erkennt nun automatisch die Quelltabelle `'user_friends' => ['buddy', 'user_friends', 'friends']`.
  - Neue Methode `importUserFriends()` wird idempotent im Modul `users` mitausgeführt:
    - Mappt `buddy_userid`/`user_id` und `buddy_friendid`/`friend_id` über `mnc_plug_import_map` auf die migrierten Benutzer.
    - Filtert ungültige IDs und Selbst-Verknüpfungen (`user_id === friend_id`, z. B. `1 -> 1`) sauber heraus.
    - Prüft bidirektional gegen `mnc_user_friends` (`(user_id = A AND friend_id = B) OR (user_id = B AND friend_id = A)`), normalisiert bestätigte Freundschaften kanonisch auf `(min, max)` (keine doppelten Zeilen bei gegenseitigen Alt-Einträgen) und speichert die Zuordnung zusätzlich in `mnc_plug_import_map` (`user_friend`).
    - Übernimmt plausible Zeitstempel (`>= 946684800`, sonst `time()`).
- **`upload_files/plugins/legacy-importer/Plugin.php`:**
  - Modul-Beschreibung um „Freundeslisten“ ergänzt und `user_friends` als eigene Zeile (`Freundeslisten`) in der Dry-Run- und Import-Ergebnistabelle ausgewiesen.
- **`upload_files/app/Models/User.php`:**
  - `listFriends()` nutzt zusätzlich defensiv `SELECT DISTINCT u.id, ...`, damit jeder Freund selbst bei manuell vorhandenen Gegenrichtungen garantiert nur einmal erscheint.
- **`tests/run_tests.php`:**
  - Neuer Test **#225** prüft Dry-Run-Erkennung, symmetrische Deduplizierung (`1<->2`), einseitige Beziehungen (`2->3`), Selbst-Link-Filter (`1->1`), ungemappte Benutzer, 100 % Idempotenz beim zweiten Durchlauf sowie den defensiven `DISTINCT`-Schutz in `User::listFriends()`.

### Verifikation & Synchron-Deploy
- **PHP-8.5-Lint & Testsuite:** **`267/267`** PHP-Dateien fehlerfrei · **`225/225` Tests bestanden**, **`0` Warnungen/Deprecations**.
- **Release-Pakete neu gebaut:** `MyNextCMS-1.0.0-Core.zip` (`880,2 KB`), `MyNextCMS-1.0.0.zip` (`1.768,5 KB`), `MyNextCMS-Addon-legacy-importer-1.0.0.zip` (`43,9 KB`).
- **Synchron ausgerollt & verifiziert (`HTTP 200`):**
  - `https://mynextgaming.de/`: Geänderte Dateien ausgerollt und `pk__buddy` (`105` Zeilen) sauber nachmigriert → **`52` symmetrische Freundschaften** in `mnc_user_friends` importiert (`53` Gegenrichtungen/Selbst-Links übersprungen, `0` Fehler); Jockels Profil (`/index.php?route=profile&id=2`) zeigt live alle **25 aktiven Freunde** (`HTTP 200`, 0 Warnungen).
  - `https://mynextcms.com/` (inkl. aktualisierter Download-ZIPs & DB-Dateigrößen), `https://demo.mynextcms.com/` sowie `https://github.com/jockel166/MyNextCMS` (Commit & Release-Assets `v1.0.0`).
