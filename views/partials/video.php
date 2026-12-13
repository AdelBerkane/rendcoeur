<?php
/**
 * @var array    $video  {title?, embed: ?{provider, embed, watch}, file_path?, poster_path?, caption?}
 * @var callable $number
 */
$heading = trim((string) ($video['title'] ?? '')) ?: 'Vidéo';
$embed   = $video['embed'];
?>
<section class="section" id="video" aria-labelledby="video-titre">
    <div class="wrap">
        <header class="section-intro">
            <span class="section-intro__num" aria-hidden="true"><?= $number('video') ?></span>
            <h2 id="video-titre"><?= e($heading) ?></h2>
        </header>

        <figure class="video reveal">
            <?php if ($embed !== null): ?>
                <?php // Façade : rien n'est chargé depuis la plateforme avant le clic. Sans JS, le lien ouvre la vidéo. ?>
                <div class="video__frame" data-video-embed="<?= e($embed['embed']) ?>" data-video-title="<?= e($heading) ?>">
                    <?php if ($video['poster_path'] !== null): ?>
                        <?= responsive_img($video['poster_path'], '', '(min-width: 1240px) 1180px, calc(100vw - 32px)', ['class' => 'video__poster']) ?>
                    <?php endif; ?>
                    <a class="video__play" href="<?= e($embed['watch']) ?>" target="_blank" rel="noopener">
                        <span aria-hidden="true">▶</span> Lire la vidéo
                    </a>
                </div>
                <p class="video__notice">La vidéo est hébergée sur <?= e($embed['provider']) ?> : la lancer charge son lecteur et peut déposer des cookies.</p>
            <?php else: ?>
                <div class="video__frame">
                    <video controls preload="none" playsinline
                        <?php if ($video['poster_path'] !== null): ?>poster="<?= asset_url($video['poster_path']) ?>"<?php endif; ?>>
                        <source src="<?= asset_url($video['file_path']) ?>" type="video/mp4">
                        <a href="<?= asset_url($video['file_path']) ?>">Télécharger la vidéo</a>
                    </video>
                </div>
            <?php endif; ?>
            <?php if (!empty($video['caption'])): ?>
                <figcaption><?= e($video['caption']) ?></figcaption>
            <?php endif; ?>
        </figure>
    </div>
</section>
