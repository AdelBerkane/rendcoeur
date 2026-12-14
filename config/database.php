<?php

/**
 * Connexion MySQL / MariaDB (Core\Database).
 * Les vraies valeurs vont dans config/database.local.php (ignoré par git),
 * voir config/database.local.example.php.
 */

$defaults = [
    'host'     => '',
    'port'     => '',
    'name'     => '',
    'user'     => '',
    'password' => '',
];

$local = __DIR__ . '/database.local.php';

return array_replace($defaults, is_file($local) ? require $local : []);
