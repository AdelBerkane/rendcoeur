<?php

/**
 * Envoi des emails (formulaire de contact, et plus tard le code OTP).
 * Les vraies valeurs vont dans config/mail.local.php (ignoré par git),
 * voir config/mail.local.example.php.
 *
 * driver : 'smtp' pour envoyer, 'log' pour écrire les messages dans storage/mail.log (développement).
 */

$defaults = [
    'driver'     => 'log',
    'host'       => '',
    'port'       => 587,
    'encryption' => 'tls',          // 'tls' (STARTTLS), 'ssl' ou ''
    'username'   => '',
    'password'   => '',
    'from_email' => '',
    'from_name'  => 'Site Rendcoeur',
    'contact_to' => '',             // adresse de l'artiste qui reçoit les messages
];

$local = __DIR__ . '/mail.local.php';

return array_replace($defaults, is_file($local) ? require $local : []);
