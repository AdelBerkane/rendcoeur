<?php

// Copier en config/maintenance.local.php si besoin. Ne jamais committer le fichier local.
return [
    'enabled'     => false,       // true : maintenance quel que soit l'interrupteur de /edit
    'allowed_ips' => [],          // ex. ['203.0.113.7'] : ces adresses voient le vrai site
];
