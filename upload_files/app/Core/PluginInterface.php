<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Verbindliche Schnittstelle für alle MyNextCMS-Plugins (0 Core-Patches erforderlich).
 */
interface PluginInterface
{
    /**
     * Wird beim Booten aktiver Plugins aufgerufen (Routen, Hooks, Widgets, ACP-Menüs registrieren).
     */
    public function boot(PluginManager $manager): void;

    /**
     * Einmalige Installationsroutine (z. B. eigene Plugin-Tabellen mnc_p_<slug>_* anlegen).
     */
    public function install(Database $db, Config $config): void;

    /**
     * Saubere Deinstallationsroutine (z. B. Plugin-Tabellen & Einstellungen entfernen).
     */
    public function uninstall(Database $db, Config $config): void;
}
