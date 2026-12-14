<?php /** @var array $hero */ ?>
<section class="hero" aria-label="<?= e(t('hero.label')) ?>">
    <div class="wrap hero__inner">
        <div class="hero__text">
            <h1 class="hero__title">Rend<span class="mark">coeur0420</span></h1>
            <?php if (!empty($hero['tagline'])): ?>
                <p class="hero__lede"><?= e($hero['tagline']) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($hero['image_path'] !== null): ?>
            <figure class="hero__figure">
                <?= responsive_img($hero['image_path'], $hero['image_alt'], '(min-width: 900px) 700px, calc(100vw - 32px)', [
                    'loading' => 'eager', 'fetchpriority' => 'high',
                ]) ?>
                <?php if (!empty($hero['caption'])): ?>
                    <figcaption><?= e($hero['caption']) ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php endif; ?>
    </div>
</section>
