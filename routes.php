<?php

use Controller\ContactController;
use Controller\HomeController;

/** @var \Core\Router $router */

// Page principale : publique, lecture seule.
$router->get('/', [HomeController::class, 'index']);
$router->get('/accordeon', [HomeController::class, 'accordion']); // variante : projets en accordéon

// Formulaire de contact : seul POST public, géré hors de HomeController.
$router->post('/contact', [ContactController::class, 'send']);
