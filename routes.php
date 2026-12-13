<?php

use Controller\ContactController;
use Controller\HomeController;

/** @var \Core\Router $router */

// Page principale : publique, lecture seule. Français à /, anglais à /en (le 3e élément est passé à index()).
$router->get('/', [HomeController::class, 'index', 'fr']);
$router->get('/en', [HomeController::class, 'index', 'en']);

// Ancienne adresse de l'accordéon, devenu la seule mise en page des projets.
$router->redirect('/accordeon', '/');

// Formulaire de contact : seul POST public, géré hors de HomeController.
$router->post('/contact', [ContactController::class, 'send']);
