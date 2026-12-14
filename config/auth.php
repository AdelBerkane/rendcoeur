<?php

declare(strict_types=1);

/**
 * Connexion à la page d'édition (login + code OTP par email).
 * Les adresses autorisées vont dans config/auth.local.php (ignoré par git),
 * voir config/auth.local.example.php. Sans fichier local, personne ne peut se connecter.
 */

$local = __DIR__ . '/auth.local.php';
$config = array_replace(['allowed_emails' => []], is_file($local) ? require $local : []);

if (!defined('AUTH_SESSION_DURATION')) {
    // Durée d'une session connectée : 12 h.
    define('AUTH_SESSION_DURATION', 12 * 3600);
}

if (!defined('AUTH_ALLOWED_EMAILS')) {
    // Comparées en minuscules, sans espaces autour.
    define('AUTH_ALLOWED_EMAILS', array_values(array_unique(array_filter(array_map(
        fn($email): string => strtolower(trim((string) $email)),
        (array) $config['allowed_emails']
    )))));
}
