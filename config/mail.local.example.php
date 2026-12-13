<?php

// Copier en config/mail.local.php et remplir. Ne jamais committer le fichier local.
return [
    'driver'     => 'smtp',
    'host'       => 'smtp.exemple.fr',
    'port'       => 587,
    'encryption' => 'tls',
    'username'   => 'site@exemple.fr',
    'password'   => '',
    'from_email' => 'site@exemple.fr',
    'from_name'  => 'Site Rendcoeur',
    'contact_to' => 'artiste@exemple.fr',
];
