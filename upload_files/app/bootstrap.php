<?php
declare(strict_types=1);

/**
 * MyNextCMS Bootstrap – lädt Autoloader, Pfade, Encoding & Fehlerprotokollierung.
 */

if (!defined('MNC_ROOT')) {
    define('MNC_ROOT', str_replace('\\', '/', dirname(__DIR__)));
}

if (!defined('MNC_APP')) {
    define('MNC_APP', MNC_ROOT . '/app');
}

if (!defined('MNC_CONFIG')) {
    define('MNC_CONFIG', MNC_ROOT . '/config');
}

if (!defined('MNC_THEMES')) {
    define('MNC_THEMES', MNC_ROOT . '/themes');
}

if (!defined('MNC_PLUGINS')) {
    define('MNC_PLUGINS', MNC_ROOT . '/plugins');
}

if (!defined('MNC_STORAGE')) {
    define('MNC_STORAGE', MNC_ROOT . '/storage');
}

if (!defined('MNC_UPLOADS')) {
    define('MNC_UPLOADS', MNC_ROOT . '/uploads');
}

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

if (is_dir(MNC_STORAGE . '/logs') && is_writable(MNC_STORAGE . '/logs')) {
    @ini_set('log_errors', '1');
    @ini_set('error_log', MNC_STORAGE . '/logs/php_error.log');
}

require_once MNC_APP . '/Core/Autoloader.php';
\MyNextCMS\Core\Autoloader::register(MNC_APP);

if (!\MyNextCMS\Core\Version::isPhpCompatible()) {
    http_response_code(500);
    exit(
        'MyNextCMS benötigt mindestens PHP ' . \MyNextCMS\Core\Version::MIN_PHP
        . '. Aktiv installiert: PHP ' . PHP_VERSION
    );
}
