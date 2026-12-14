<?php

// Copier en config/database.local.php et remplir. Ne jamais committer le fichier local.
// Environnement actif : 'dev' sur le poste de développement, 'prod' sur le serveur.
$env = 'dev';

$environments = [
    'dev' => [
        'host'     => '',
        'port'     => '',
        'name'     => '',
        'user'     => '',
        'password' => '',
    ],
    'prod' => [
        'host'     => '',
        'port'     => '',
        'name'     => '',
        'user'     => '',
        'password' => '',
    ],
];

if (!isset($environments[$env])) {
    throw new \RuntimeException("Environnement de base inconnu : {$env} (config/database.local.php).");
}

return $environments[$env];
