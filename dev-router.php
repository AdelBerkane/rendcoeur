<?php

/**
 * Routeur pour le serveur PHP intégré (développement uniquement) :
 *   php -S localhost:8000 dev-router.php
 * Sert les fichiers statiques de assets/ et uploads/, envoie tout le reste à index.php,
 * comme le fait .htaccess en production.
 */

$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

// uploads/ : seulement les images au nom généré, comme uploads/.htaccess (jamais de script exécuté).
if (str_starts_with($path, '/uploads/') && !preg_match('#^/uploads/[a-f0-9]{32}(-800)?\.(jpg|png|webp)$#', $path)) {
    http_response_code(403);
    return true;
}

if (preg_match('#^/(assets|uploads)/#', $path) && is_file(__DIR__ . $path)) {
    return false;
}

require __DIR__ . '/index.php';
