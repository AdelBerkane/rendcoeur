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
$current = Lang::get();
$social = social_links();

// Chaînes dont le JavaScript a besoin (voir assets/js/main.js).
$jsStrings = [
    'videoTitle'        => t('video.title'),
    'lightboxCount'     => t('lightbox.count'),
    'lightboxStatus'    => t('lightbox.status'),
    'lightboxStatusAlt' => t('lightbox.status_alt'),
];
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
            <?php // Sélecteur de langue : <details> fonctionne sans JS ; main.js ferme au clic extérieur / Échap. ?>
            <details class="lang-menu" data-lang-menu>
                <summary class="lang-menu__toggle">
                    <span class="visually-hidden"><?= e(t('lang.menu')) ?></span>
                    <span><?= e(t('lang.code')) ?></span>
                    <svg class="lang-menu__caret" aria-hidden="true" focusable="false" width="10" height="6" viewBox="0 0 10 6"><path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
                </summary>
                <ul class="lang-menu__list">
                    <?php foreach (Lang::SUPPORTED as $code): ?>
                        <?php // Chaque langue est nommée dans sa propre langue : « Français », « English ». ?>
                        <li><a href="<?= e(Lang::alternate($code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"<?= $code === $current ? ' aria-current="true"' : '' ?>><?= e(t('lang.name', [], $code)) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </details>
        </div>
    </header>

    <main id="contenu" tabindex="-1">
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="wrap site-footer__inner">
            <img class="logo" src="<?= asset_url('assets/img/logo.png') ?>" alt="Rendcoeur" width="96" height="96" loading="lazy">
            <?php if ($social): ?>
                <ul class="social" aria-label="<?= e(t('social.label')) ?>">
                    <?php foreach ($social as $network => $url): ?>
                        <li>
                            <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e(t('social.' . $network)) ?>">
                                <?= social_icon($network) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <p><?= e(t('layout.footer', ['year' => date('Y')])) ?></p>
        </div>
    </footer>
</body>
</html>
