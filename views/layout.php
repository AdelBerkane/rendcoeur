<?php
/**
 * @var string      $content
 * @var string|null $pageTitle
 * @var array       $nav      [ancre => libellé], fourni par la page
 * @var bool|null   $isError  page d'erreur : pas de liens hreflang
 */

use Core\Lang;

$nav ??= [];
$title = isset($pageTitle) ? t('meta.title_page', ['title' => $pageTitle]) : t('meta.title');
$otherLang = Lang::other();

// Chaînes dont le JavaScript a besoin (voir assets/js/main.js).
$jsStrings = ['videoTitle' => t('video.title')];
?>
<!doctype html>
<html lang="<?= e(Lang::get()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e(t('meta.description')) ?>">
    <?php if (empty($isError)): ?>
        <?php foreach (Lang::SUPPORTED as $code): ?>
            <link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e(absolute_url(Lang::url(Lang::path(), $code))) ?>">
        <?php endforeach; ?>
        <link rel="alternate" hreflang="x-default" href="<?= e(absolute_url(Lang::url(Lang::path(), Lang::DEFAULT))) ?>">
    <?php endif; ?>
    <link rel="icon" href="<?= asset_url('assets/img/logo.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800&family=Literata:ital,opsz,wght@0,7..72,400;0,7..72,600;1,7..72,400&display=swap">
    <link rel="stylesheet" href="<?= versioned('assets/css/main.css') ?>">
    <script>document.documentElement.classList.add('js');</script>
    <script type="application/json" id="i18n"><?= json_encode($jsStrings, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
    <script src="<?= versioned('assets/js/main.js') ?>" defer></script>
</head>
<body>
    <a class="skip-link" href="#contenu"><?= e(t('layout.skip_link')) ?></a>

    <header class="site-header">
        <div class="wrap site-header__inner">
            <a class="brand" href="<?= e(Lang::url('/')) ?>">
                <img class="logo" src="<?= asset_url('assets/img/logo.png') ?>" alt="" width="44" height="44">
                <span>Rendcoeur</span>
            </a>
            <?php if ($nav): ?>
                <nav class="nav" aria-label="<?= e(t('layout.nav_label')) ?>">
                    <ul>
                        <?php foreach ($nav as $anchor => $label): ?>
                            <li><a href="#<?= e($anchor) ?>"><?= e($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>
            <?php // Libellés dans la langue de destination : « English version » / « Version française ». ?>
            <a class="lang-switch" href="<?= e(Lang::alternate()) ?>" lang="<?= e($otherLang) ?>" hreflang="<?= e($otherLang) ?>"
               aria-label="<?= e(t('lang.label', [], $otherLang)) ?>"><?= e(t('lang.code', [], $otherLang)) ?></a>
        </div>
    </header>

    <main id="contenu" tabindex="-1">
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="wrap site-footer__inner">
            <img class="logo" src="<?= asset_url('assets/img/logo.png') ?>" alt="Rendcoeur" width="96" height="96" loading="lazy">
            <p><?= e(t('layout.footer', ['year' => date('Y')])) ?></p>
        </div>
    </footer>
</body>
</html>
