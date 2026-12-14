<?php
/**
 * Mise en page de /edit, /login et /otp-verify : français seulement, jamais indexée.
 *
 * @var string      $content
 * @var string|null $pageTitle
 * @var array|null  $jsStrings  chaînes pour assets/js/edit.js (page d'édition seulement)
 */

use Controller\AuthController;
use Core\Csrf;

$loggedIn = AuthController::isAuthenticated();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($pageTitle ?? 'Édition') . ' · Rendcoeur') ?></title>
    <link rel="icon" href="<?= asset_url('assets/img/logo.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800&family=Literata:ital,opsz,wght@0,7..72,400;0,7..72,600;1,7..72,400&display=swap">
    <link rel="stylesheet" href="<?= versioned('assets/css/main.css') ?>">
    <link rel="stylesheet" href="<?= versioned('assets/css/edit.css') ?>">
    <?php if (isset($jsStrings)): ?>
        <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
        <script type="application/json" id="edit-i18n"><?= json_encode($jsStrings, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
        <script src="<?= versioned('assets/js/edit.js') ?>" defer></script>
    <?php endif; ?>
</head>
<body class="edit-body">
    <a class="skip-link" href="#contenu">Aller au contenu</a>

    <header class="site-header">
        <div class="wrap site-header__inner">
            <a class="brand" href="/edit">
                <img class="logo" src="<?= asset_url('assets/img/logo.png') ?>" alt="" width="44" height="44">
                <span>Rendcoeur <span class="edit-brand__tag">édition</span></span>
            </a>
            <?php if ($loggedIn): ?>
                <nav class="edit-nav" aria-label="Liens de la page d'édition">
                    <a href="/" target="_blank" rel="noopener">Voir le site (FR)</a>
                    <a href="/en" target="_blank" rel="noopener">Voir le site (EN)</a>
                    <form method="post" action="/logout" class="edit-nav__logout">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn-link">Se déconnecter</button>
                    </form>
                </nav>
            <?php endif; ?>
        </div>
    </header>

    <main id="contenu" tabindex="-1">
        <?= $content ?>
    </main>
</body>
</html>
