<?php

declare(strict_types=1);

use Core\Router;
use Core\Session;
use Services\MaintenanceService;

define('ROOT', __DIR__);

require ROOT . '/vendor/autoload.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

Session::start();

// Maintenance : page 503 pour les visiteurs, sauf connexion et édition (voir MaintenanceService).
MaintenanceService::handle($_SERVER['REQUEST_URI'] ?? '/');

$router = new Router();
require ROOT . '/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
