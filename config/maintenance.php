<?php

declare(strict_types=1);

/**
 * Mode maintenance (Services\MaintenanceService).
 * Le site est en maintenance si 'enabled' est vrai OU si l'interrupteur de la page d'édition est allumé.
 * Les adresses IP de 'allowed_ips' voient le vrai site. Valeurs locales dans config/maintenance.local.php
 * (ignoré par git), voir config/maintenance.local.example.php.
 */

$defaults = [
    'enabled'     => false,
    'allowed_ips' => [],
];

$local = __DIR__ . '/maintenance.local.php';

return array_replace($defaults, is_file($local) ? require $local : []);
