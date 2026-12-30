<?php
declare(strict_types=1);

/**
 * MyNextCMS 1.0 – Administrationsbereich (ACP) Einstiegspunkt.
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Request;

$config = new Config(MNC_CONFIG . '/config.php');
if (!$config->isInstalled()) {
    header('Location: ../install.php');
    exit;
}

$request = Request::fromGlobals();
$app = App::bootFromConfig(MNC_CONFIG . '/config.php');
$adminApp = new AdminApp($app);
$response = $adminApp->handle($request);
$response->send(true);
