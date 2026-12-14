<?php

use Controller\AuthController;
use Controller\ContactController;
use Controller\EditController;
use Controller\HomeController;

/** @var \Core\Router $router */

// Page principale : publique, lecture seule. Français à /, anglais à /en (le 3e élément est passé à index()).
$router->get('/', [HomeController::class, 'index', 'fr']);
$router->get('/en', [HomeController::class, 'index', 'en']);

// Ancienne adresse de l'accordéon, devenu la seule mise en page des projets.
$router->redirect('/accordeon', '/');

// Formulaire de contact : seul POST public, géré hors de HomeController.
$router->post('/contact', [ContactController::class, 'send']);

// Connexion à la page d'édition (français seulement) : email → code OTP → /edit.
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'handleLogin']);
$router->get('/otp-verify', [AuthController::class, 'showOtpVerify']);
$router->post('/otp-verify', [AuthController::class, 'handleOtpVerify']);
$router->post('/logout', [AuthController::class, 'logout']);          // POST + CSRF seulement
$router->get('/logout', [AuthController::class, 'logoutRedirect']);   // GET ne fait que rediriger

// Page d'édition. Le middleware couvre aussi /edit/* : redirection vers /login pour la page (GET),
// 401 pour les points d'entrée JSON (POST).
$router->get('/edit', [EditController::class, 'index']);
$router->addMiddleware('/edit', fn() => AuthController::requireAuth());

// Points d'entrée JSON : une seule garde pour session + taille du corps + CSRF.
$adminPost = function (string $path, array $handler) use ($router): void {
    $router->post($path, $handler);
    $router->addMiddleware($path, fn() => EditController::guardApi());
};
$adminPost('/edit/item/save', [EditController::class, 'save']);
$adminPost('/edit/item/delete', [EditController::class, 'delete']);
$adminPost('/edit/item/move', [EditController::class, 'move']);
$adminPost('/edit/maintenance', [EditController::class, 'maintenance']);
