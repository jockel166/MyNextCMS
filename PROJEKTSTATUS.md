# Projektstatus – MyNextCMS 1.0 (Clean-Room PHP 8.5 Edition)

## Kennzahlen & Schnellzugriff

| Kennzahl | Stand |
|---|---|
| **Version / Runtime** | **`1.0.0`** (Build `219/219`) · **GNU GPL v3.0** · PHP **8.5+** (lokal 8.5.13, live 8.5.14) |
| **Projektpfad / Webroot** | `C:\Users\Andreas\Desktop\MyNextCMS\` · `upload_files\` |
| **Live-Instanz** | **Offizielle Projektseite & Download-Hub: `https://mynextcms.com/`** (Wildcard-SSL, 301 von `mynextcms.de`, eigenes Signatur-Theme **`MyNextCMS Modern`** [Hell & Dunkel] + 11 Farbdesigns, getrennte Hauptpakete & 30 bebilderte Downloads, Screenshot-Galerie, Forum, FAQ, Impressum/Datenschutz & SMTP `info@mynextcms.com`) · **Offizielle Live-Demo & Test-Instanz: `https://demo.mynextcms.com/`** (Variante B Read-Only, `noindex`/`robots.txt`, eigene DB `kqkzovjx_mncdemo`, alle 25 1-Klick-AddOns aktiv, 10 Demo-User & realistische Demo-Daten) · **Offizielles Online-Handbuch: `https://doku.mynextcms.com/`** (10 Kapitel, Volltextsuche, Hell/Dunkel, 0 CDNs) · **Öffentliches GitHub-Repo: `https://github.com/jockel166/MyNextCMS`** (Release `v1.0.0`, GNU GPL v3.0) · **Produktive Live-Referenz: `https://mynextgaming.de/`** (MyNextCMS 1.0, PHP 8.5.14, Backup-PHPKIT unter `alt.mynextgaming.de`) |
| **Terminal-Startwort** | `projekt mynextcms` (oder `mynextcms`) |
| **Codebasis & Schema** | **267/267** PHP-Dateien in `upload_files/` lint-frei · **54** Core-Tabellen (`mnc_*`) · **25** entkoppelte 1-Klick-Addons · **3** Themes (`default`, `mynextcms`, privates `mynextgaming`) |
| **Automatisierte Tests** | **219/219** bestanden (`tests/run_tests.php`) · 0 Warnungen · 0 Deprecations · 0 `eval()` · 100 % Clean-Room |
| **Release-Pakete** | `MyNextCMS-1.0.0-Core.zip` (260 Dateien, 879,9 KB) · `MyNextCMS-1.0.0.zip` (359 Dateien, 1.709,8 KB, 100 % neutral inkl. `MyNextCMS Modern` & 25 AddOns) · `MyNextCMS-Theme-Modern-1.0.0.zip` (5 Dateien, 24,1 KB, GNU GPL v3.0) · **25** Addon-ZIPs + **1** Varianten-ZIP (`shoutbox-modern`) alle inkl. `LICENSE` (GNU GPL v3.0) · Privates Theme-ZIP `MyNextCMS-Theme-mynextgamingV3-1.0.0.zip` (18 Dateien, 1.225,7 KB) |
| **Dokumentation** | [README.md](README.md) · [LICENSE](LICENSE) · [ARCHITEKTURPLAN.md](ARCHITEKTURPLAN.md) · [ENTWICKLUNGSPROTOKOLL.md](ENTWICKLUNGSPROTOKOLL.md) · [INSTALLATIONSANLEITUNG.htm](INSTALLATIONSANLEITUNG.htm) *(Stand 31.12.2026)* |
| **Stand** | 31.12.2026 |

---

## Aktueller Fokus

- **Letzter abgeschlossener Schritt:** `Schritt 384` (**Markenrechtliche Komplett-Bereinigung: AddOn umbenannt auf „Würfelpoker“ [`games-dicepoker`, 50-Punkte-Feld `5er-Pasch`], alle alten MP3-Verweise durch 100 % prozedurale HTML5-WebAudio-Sounds ersetzt, 0 geschützte Würfelspiel-Marken im gesamten Projekt [Test #219], verlustfreie Live-Migration aller `17.014` Spiele & `6` Kommentare auf `mynextgaming.de` inkl. Entfernung alter Flash-MP3s, frischer `demo_dicepoker.png`-Screenshot, Golden-Snapshot & Synchron-Rollout auf alle 5 Instanzen!**), **267/267 PHP-Dateien lint-frei**, **219/219 Tests**, **0 Warnungen/Deprecations**.
- **AKTUELLER STAND (30.12.2026 – FULL OPEN-SOURCE LAUNCH COMPLETE!):**
  - **Öffentliches GitHub-Repository `https://github.com/jockel166/MyNextCMS`** – LIVE & ABGENOMMEN (GNU GPL v3.0, 346 neutrale Dateien, `.gitignore` gegen Secrets/private Assets, Beschreibung, Website, 11 Topics, offizielles **Release `v1.0.0`** inkl. `MyNextCMS-1.0.0.zip`, `MyNextCMS-1.0.0-Core.zip` & `MyNextCMS-Theme-Modern-1.0.0.zip`).
  - **Offizielle Projektseite `https://mynextcms.com/`** – ÖFFENTLICH LIVE & ABGENOMMEN (Wildcard-SSL, 301 von `mynextcms.de`, DSGVO-bereinigt, eigenes Signatur-Theme **`MyNextCMS Modern`** Hell/Dunkel + 11 Farbdesigns im Live-Switcher, Screenshot-Galerie `/gallery`, Support-Forum, FAQ, BBCode-sauberes Impressum & Datenschutz, GitHub-Verlinkung, SMTP `info@mynextcms.com` [auch im Outlook-POP3 aktiv], GNU GPL v3.0 & kompletter Download-Hub mit **30** Paketen).
  - **Offizielle Live-Demo & Staging-Instanz `https://demo.mynextcms.com/`** – ÖFFENTLICH LIVE (Variante B Read-Only, `noindex`/`robots.txt`, eigene DB `kqkzovjx_mncdemo`, alle 25 AddOns aktiv, 10 Demo-User, wiederverwendbarer Demo-Seeder, `28/28` Routen `HTTP 200` ohne Warnungen – Basis für 100 % neutrale Screenshots, detaillierte Doku & künftige 1.1.0-Updater-Tests).
  - **Produktive Live-Referenz `https://mynextgaming.de/`** – LIVE & ABGENOMMEN (inkl. 30-Tage-Session, Profil-Design-Persistenz, Würfelpoker mit WebAudio-Sounds & 17.014 migrierten Spielen, TS3-Navbox, 43/43 Videos, eigenes Firefox-Favicon, Backup-PHPKIT unter `alt.mynextgaming.de`).
  - **Private Komplettsicherung auf Server:** `/home/kqkzovjx/private_backups/` (`MyNextCMS-Backup-2026-12-30.zip` & `php85-mynextgaming-homepage-Backup-2026-12-30.zip`, SHA-256 verifiziert).
  - **Laufende Pflege (auf Nutzer-Anstoß):** GitHub-Issues/Updates (inkl. Englisch-Übersetzung), Community-Forum & Updates stets synchron auf `mynextcms.com`, `mynextgaming.de` & GitHub.
  - **Geplantes Highlight-Feature für `MyNextCMS 1.1.0` (im neuen Jahr):** **1-Klick- & Auto-Updater im ACP (wie WordPress)** – täglicher Update-Check gegen `mynextcms.com` / GitHub Releases, automatisches Vorab-`.sql.gz`-Backup, SHA-256-Prüfsummen-Verifikation, geschützter Datei-Austausch (`config.php`, `.htaccess`, `uploads/`, `storage/` bleiben unberührt), automatisches `Schema::ensureUpToDate()`, konfigurierbarer Auto-Update-Modus (*nur benachrichtigen / nur `1.0.x`-Sicherheitsupdates / alle Updates*) sowie **Admin-Bestätigungs-E-Mail** nach jedem Update.
- **Status:** **MyNextCMS 1.0.0 (GNU GPL v3.0) – `219/219` Tests, `0` Warnungen · `mynextcms.com`, `demo.mynextcms.com` (inkl. Read-Only Demo-User/Admin & Auto-Reset), `doku.mynextcms.com`, `github.com/jockel166/MyNextCMS` & `mynextgaming.de` PRODUKTIV LIVE!**

---

## Modul-Checkliste

### Vorbereitung & Projekt-Setup *(100 %)*
- [x] Marken-/Web-Namensprüfung (`MyNextCMS` – 0 CMS-Kollisionen) *(Schritt 001)*
- [x] Architekturplan, Projektstatus & lückenloses Entwicklungsprotokoll eingerichtet *(Schritt 001)*
- [x] Dauerhafter Projekt-Skill & Terminal-Startwort (`projekt mynextcms` / `mynextcms`) eingerichtet *(Schritt 001)*

### Stufe 1 – Basis-CMS MVP *(100 %)*
- [x] **Etappe 1.1:** Core-Fundament (Autoloader, Config, PDO, Schema `mnc_*`, Router, View-Engine, CSRF/Security, EventBus, Plugin-API, MIT-SVG-Icons, Testsuite) *(Schritt 002)*
- [x] **Etappe 1.2:** Web-Installer (`install.php`), Auth (E-Mail-Login, Double-Opt-In, Passwort-Reset), Rollen/Statusfarben, RBAC-Gruppen, Profil & Persönlicher Bereich *(Schritt 003)*
- [x] **Etappe 1.3:** 2-Spalten-ACP, Dashboard, Konfiguration (SMTP+Testmail, Captcha/Anti-Spam, Wartungs-/Modul-Servicemodus, Rechtliches 2026), Infomailer, DB-Backup & Cleanup, Plugin-Manager *(Schritt 004)*
- [x] **Etappe 1.4:** Inhalte (News, Artikel, Seiten, Downloads, Kategorien, Kommentare, BBCode, Anhänge/Lightbox), FAQ, Kontakt, Sitemap (HTML+XML), RSS, 3-Ebenen-Dropdown/Widgets, Themes (`default` + `mynextgaming`) & `INSTALLATIONSANLEITUNG.htm` *(Schritt 005)*

### Stufe 2 – Community-Kern *(100 %)*
- [x] Forum (Boards, Themen, Beiträge, Präfixe, Ränge, Umfragen, Mod-Tools, Suche, „Wer war heute online?“) *(Schritt 006)*
- [x] PN-Center (Anhänge, Live-Badge, HTML5-WebAudio-Sounds), Gästebuch & Portal-Umfragen *(Schritt 007)*
- [x] Bildergalerie (GD-Thumbnails, Lightbox, Kommentare), Eventkalender (RSVP) & Shoutbox *(Schritt 008)*

### Stufe 3 – Gaming- & Clan-Plugins *(100 %, 0 Core-Patches)*
- [x] `clan-squads` (Memberliste & Squads) & `clan-wars-treasury` (Warplaner & Clankasse) *(Schritt 009)*
- [x] `clan-tournaments` (Turniermanager K.o./Liga) & `gameserver-control` (UDP-Viewer & CoD Ubuntu-Agent-API) *(Schritt 010)*
- [x] `ts3-discord-viewer`, `video-library` (2-Klick-DSGVO), `donation-bar`, `usermap-osm` (SVG+OSM) & `user-awards` *(Schritt 011)*

### Stufe 4 – Migrationsassistent *(100 %, 0 Core-Patches)*
- [x] Clean-Room Daten-Migrationsassistent (`plugins/legacy-importer`, Dry-Run, Idempotenz, UTF-8, MD5→Argon2id-Login-Rehash) *(Schritt 012)*

### Ausbau-Pakete & Live-Betrieb *(100 %)*
- [x] Live-Plugin-Widgets, globale Portalsuche, Header-Banner/Logo-Upload, E-Sport-Theme v2 & URL-Hotfix *(Schritt 013)*
- [x] Live-Setup auf `mynextcms.de` (PHP 8.5.14, MySQL `kqkzovjx_mynextcms`, SSH-Deploy, `install.php` gesperrt/entfernt)
- [x] BBCode-Pro (17 Smilies, Tabellen, 2-Klick-YouTube), Foren-Anhänge & Melden, Profil-Aktivitäts-Feed & Asset-Cache-Busting *(Schritt 014)*
- [x] Klassisches 3-Spalten-Grundpaket-Portal (`default`, 8 Presets, Live-Design-Switcher, Newsflash) & getrennte Core-/Komplett-ZIPs *(Schritt 015)*

### Stufe 5 – 6-Phasen-Masterplan Grundpaket-Funktionsparität *(100 % abgeschlossen!)*
- [x] **Phase 1 (`Schritt 016`):** Weblinks/Verweise, Inhalte einreichen + ACP-Freigabe, 1–5-Sterne-Bewertungen, Defekten Link/Download melden, Reload-gesicherter Lesezähler, Druckansicht (`&print=1`), Zusatz-Boxen (`top_downloads`, `top_articles`, `random_article`, `latest_links`, `top_links`, `search_box`) & Auto-Schema-Upgrade (`Schema::ensureUpToDate()`) *(abgeschlossen & live)*
- [x] **Phase 2 (`Schritt 017`):** Benutzerdefinierte Profilfelder, Persönliches Profil-Gästebuch + PN-Benachrichtigungen, Team-Übersichtsseite (`route=team`), Geburtstags-System (`upcoming_birthdays`) & `last_users_online`-Box *(abgeschlossen & live)*
- [x] **Phase 3 (`Schritt 018`):** Foren-Ankündigungen, Favoriten/Abos/„Erledigt“-Status, Gelesen-/Ungelesen-Tracking, Bedankomat + Multi-Quote, Top-Poster (`forum-top-users`), Foren-Box, Portal-/BBCode-Hilfe (`route=help`) & ACP-Smilie-Verwaltung *(abgeschlossen & live)*
- [x] **Phase 4 (`Schritt 019`):** ACP Style- & Design-Studio (`mnc_styles`, 0 `eval()`), Komfort-Bearbeitung für Navigation & Seitenboxen, ACP Medien-, Avatar- & Foto-Manager *(abgeschlossen & live)*
- [x] **Phase 5 (`Schritt 020`):** DSGVO-Besucherstatistik (`Heute / Gestern / Gesamt` in Status-Box + ACP + Referer-Cleanup), Banner- & Werbemanager, Inhalts-Archiv (`route=archive`), Seite weiterempfehlen (`route=suggest`) & ACP Benutzer-Bereinigung *(abgeschlossen & live)*
- [x] **Phase 6 (`Schritt 021`):** Komplettes Live-/Security-/Responsive-Audit, Update `INSTALLATIONSANLEITUNG.htm`, finale Release-Pakete (`Core.zip`, Komplett-ZIP & 10 Addon-ZIPs) & finaler Live-Sync auf `mynextcms.de` *(abgeschlossen & live)*
- [x] **1:1-Feinschliff (`Schritt 022`):** Content-Wrapper (`mnc_wrappers` + DSGVO-2-Klick-Embed), Inhalts-Unterkategorien (`parent_id`), Startseiten-/Modul-Konfiguration (`config-frontpage` & `config-modules`), Plugin-ZIP-Upload im ACP (Zip-Slip-Guard) & 3 klassische Widgets (`mini_calendar`, `headline_ticker`, `suggest_box`) *(abgeschlossen & live)*
- [x] **UX-Redesign (`Schritt 023`):** Kompaktes 13px-Akkordeon-ACP mit Live-Menüfilter, 36 moderne bunte Duotone-SVG-Icons & präsenter Persönlicher Bereich *(abgeschlossen & live)*
- [x] **Vollparität-Abschluss (`Schritt 024`):** 7-Tab Persönlicher Bereich (Einstellungen/Privatsphäre, 8 lokale Galerie-Avatare, Profil-GB-Moderation, Freunde & Blockliste, Abos & Einreichungen, Konto-Löschen), ACP Template- & Block-Manager (0 `eval()`), Teaser- & News-Slider (`mnc_teasers`) & alle modulweisen Detail-Konfigurations-Sektionen (`config-section`) *(abgeschlossen & live)*
