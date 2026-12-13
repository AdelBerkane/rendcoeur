<?php use Core\Lang; ?>
<section class="section section--404">
    <div class="wrap">
        <header class="section-intro">
            <span class="section-intro__num" aria-hidden="true">404</span>
            <h1><?= e(t('404.title')) ?></h1>
        </header>
        <p><?= e(t('404.text')) ?> <a href="<?= e(Lang::url('/')) ?>"><?= e(t('404.back')) ?></a></p>
    </div>
</section>
