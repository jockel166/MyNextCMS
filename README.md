# MyNextCMS 1.0

**MyNextCMS** ist ein zu 100 % eigenständiges Clean-Room Community-, Gaming- & Portal-CMS für **PHP 8.5+** – vollständig **Zero-Dependency** (kein Composer, kein Node.js auf dem Zielserver), **FTP-Ready** und ohne externe CDNs (DSGVO-konform).

- **Offizielle Projektseite & Download-Hub:** [https://mynextcms.com](https://mynextcms.com)
- **Interaktive Live-Demo (alle 25 AddOns):** [https://demo.mynextcms.com](https://demo.mynextcms.com)
- **Online-Handbuch & Dokumentation:** [https://doku.mynextcms.com](https://doku.mynextcms.com)
- **GitHub Releases (fertige ZIP-Pakete):** [https://github.com/jockel166/MyNextCMS/releases](https://github.com/jockel166/MyNextCMS/releases)
- **Screenshot-Galerie:** [https://mynextcms.com/gallery](https://mynextcms.com/gallery)
- **Produktive Live-Referenz:** [https://mynextgaming.de](https://mynextgaming.de)
- **Lizenz:** [GNU General Public License v3.0 (GPL-3.0)](LICENSE)

---

## Highlights & Funktionen

- **Modernes PHP-8.5-Fundament:** `declare(strict_types=1);`, 100 % PDO Prepared Statements (`InnoDB`, `utf8mb4`), Argon2id-/Bcrypt-Passwort-Hashing, zentraler CSRF-/XSS-Schutz, sichere 30-Tage-Sessions (`HttpOnly`, `SameSite=Lax`, `Secure`), `0` `eval()`.
- **Eigenes Signatur-Theme `MyNextCMS Modern` (Hell & Dunkel) + 11 klassische Farbdesigns:** Modernes 3-Spalten-Theme mit 1-Klick-Hell-/Dunkel-Schalter und Showcase-Hero sowie das klassische Grundpaket-Theme `default` mit 11 Farb-Presets (Petrol, Blau, Grün, Orange, Rot, Violett, Pink, Braun, Sand, Silber, Schwarz), Live-Design-Switcher und **ACP Style- & Design-Studio**.
- **Komplettes Community-Grundpaket:** News, Artikel, statische Seiten, Downloads, Weblinks, Forum (Boards, Unterforen, Umfragen, Moderation, Präfixe, Ränge, Suche), PN-Center, Gästebuch, Umfragen, FAQ, Kontakt, Sitemap (HTML/XML), RSS 2.0 + XSLT-Ansicht, Pretty URLs, 7-Tab Persönlicher Bereich.
- **25 entkoppelte 1-Klick-AddOns (0 Core-Patches):** Bildergalerie, Eventkalender, Videothek (HTML5 + 2-Klick-Embeds), Shoutbox, Usermap (OpenStreetMap), Mitglieder-Awards, Teaser-Slider, Popup-Generator, Geburtstags-Bots, Dynamische Signaturen, Foren-Bedankomat, Foren-Fusion/Split, Clan-Squads, Warplaner & Clankasse, Turniermanager, Gameserver-Viewer, TeamSpeak-3-/Discord-Viewer, Spendenbarometer, Würfelpoker u. v. m.
- **Komfortables 2-Spalten-ACP:** Akkordeon-Navigation mit Live-Filter, Rollen & RBAC-Gruppen, Infomailer, 1-Klick `.sql.gz`-Backup, Schema-Auto-Upgrade und integrierter ZIP-AddOn-Manager.

---

## Systemanforderungen

- **PHP:** `8.5.0` oder höher (`pdo`, `pdo_mysql`, `mbstring`, `json`, empfohlen: `gd`, `fileinfo`, `openssl`, `curl`, `zip`, `zlib`)
- **Datenbank:** MySQL `8.0+` oder MariaDB `10.6+` (`InnoDB`, `utf8mb4_unicode_ci`)
- **Webserver:** Apache 2.4+ (mit `mod_rewrite` für Pretty URLs)

---

## 5-Minuten-Installation

1. Fertiges Release-Paket unter **[Releases](https://github.com/jockel166/MyNextCMS/releases)** oder auf **[mynextcms.com/downloads](https://mynextcms.com/downloads)** herunterladen (`MyNextCMS-1.0.0.zip` oder schlankes `MyNextCMS-1.0.0-Core.zip`) und entpacken.
2. Den gesamten Inhalt des Ordners `upload_files/` per FTP/SFTP in das Webverzeichnis hochladen.
3. Im Browser `https://deine-domain.de/install.php` aufrufen und dem 4-Schritte-Assistenten folgen.
4. Nach erfolgreicher Installation `install.php` vollständig vom Server entfernen.

Eine ausführliche Installations-, Bedienungs- und Update-Anleitung liegt jedem Paket als `INSTALLATIONSANLEITUNG.htm` bei.

---

## English Summary

**MyNextCMS 1.0** is a standalone, clean-room, zero-dependency Community & Portal CMS built natively for **PHP 8.5+** (no Composer, no Node.js, no external CDNs). Upload `upload_files/` via FTP, run `install.php`, and you get a full portal with Forums, News, Downloads, PM Center, 11 classic color presets + the **MyNextCMS Modern** (Light/Dark) theme, and **25 decoupled 1-click plugins**. Licensed under **GNU GPL v3.0**.

---

## Lizenz & Urheberrecht

Copyright (C) 2026 Andreas Deiwick ([https://mynextcms.com](https://mynextcms.com))

MyNextCMS ist Freie Software: Du kannst es unter den Bedingungen der **GNU General Public License Version 3** weitergeben und/oder modifizieren. Die Veröffentlichung erfolgt in der Hoffnung, dass es von Nutzen sein wird, aber **ohne irgendeine Garantie** – siehe die vollständige Datei [`LICENSE`](LICENSE).
