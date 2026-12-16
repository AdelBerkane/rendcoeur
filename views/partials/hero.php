<?php
/**
 * En-tête de page (table heroes, page d'édition « En-tête »).
 * Titre : la partie entre crochets est surlignée (marked()) ; vide → t('hero.title').
 *
 * @var array $hero {title: string, text: ?string, caption: ?string, image_path: ?string, image_alt: ?string}
 */
?>
<section class="hero" aria-label="<?= e(t('hero.label')) ?>">
    <div class="wrap hero__inner">
        <div class="hero__text">
            <h1 class="hero__title"><?= marked($hero['title']) ?></h1>
            <?php if ($hero['text'] !== null): ?>
                <div class="hero__lede"><?= paragraphs($hero['text']) ?></div>
            <?php endif; ?>
        </div>
        <?php if ($hero['image_path'] !== null): ?>
            <figure class="hero__figure">
                <?= responsive_img($hero['image_path'], $hero['image_alt'], '(min-width: 900px) 700px, calc(100vw - 32px)', [
                    'loading' => 'eager', 'fetchpriority' => 'high',
                ]) ?>
                <?php if ($hero['caption'] !== null): ?>
                    <figcaption><?= e($hero['caption']) ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php endif; ?>
    </div>
</section>
