<?php
declare(strict_types=1);

/**
 * Beispiel-Konfiguration für MyNextCMS 1.0.
 * Wird beim Ausführen von install.php automatisch als config/config.php erzeugt.
 * WICHTIG: config/config.php niemals in Live-Update-Paketen überschreiben!
 */
return [
    'installed' => false,
    'debug' => false,
    'timezone' => 'Europe/Berlin',
    'locale' => 'de',
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'database' => 'mynextcms',
        'username' => 'mynextcms_user',
        'password' => '',
        'prefix' => 'mnc_',
    ],
    'security' => [
        'app_secret' => '',
    ],
];
