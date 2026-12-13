<?php
/**
 * @var string      $content
 * @var string|null $pageTitle
 * @var array       $nav  [ancre => libellé], fourni par la page
 */
$nav ??= [];
$title = isset($pageTitle) ? $pageTitle . ' · Rendcoeur' : 'Rendcoeur · artiste';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="Rendcoeur, artiste : fresques, collages, linogravure, broderie.">
    <link rel="icon" href="<?= asset_url('assets/img/logo.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800&family=Literata:ital,opsz,wght@0,7..72,400;0,7..72,600;1,7..72,400&display=swap">
    <link rel="stylesheet" href="<?= versioned('assets/css/main.css') ?>">
    <script>document.documentElement.classList.add('js');</script>
    <script src="<?= versioned('assets/js/main.js') ?>" defer></script>
</head>
<body>
    <a class="skip-link" href="#contenu">Aller au contenu</a>

    <header class="site-header">
        <div class="wrap site-header__inner">
            <a class="brand" href="/">
                <img class="logo" src="<?= asset_url('assets/img/logo.png') ?>" alt="" width="44" height="44">
                <span>Rendcoeur</span>
            </a>
            <?php if ($nav): ?>
                <nav class="nav" aria-label="Navigation principale">
                    <ul>
                        <?php foreach ($nav as $anchor => $label): ?>
                            <li><a href="#<?= e($anchor) ?>"><?= e($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </header>

    <main id="contenu" tabindex="-1">
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="wrap site-footer__inner">
            <img class="logo" src="<?= asset_url('assets/img/logo.png') ?>" alt="Rendcoeur" width="96" height="96" loading="lazy">
            <p>© <?= date('Y') ?> Rendcoeur. Toutes les œuvres sont protégées par le droit d’auteur.</p>
        </div>
    </footer>
</body>
</html>
