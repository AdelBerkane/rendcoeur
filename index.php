<?php

declare(strict_types=1);

use Core\Router;
use Core\Session;

define('ROOT', __DIR__);

require ROOT . '/vendor/autoload.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

Session::start();

$router = new Router();
require ROOT . '/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
