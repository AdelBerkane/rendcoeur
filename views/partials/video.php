<?php
/**
 * Vidéo YouTube/Vimeo, chargée seulement avec l'accord du visiteur (cookies de la plateforme).
 *
 * data-state (posé par assets/js/main.js) choisit le panneau affiché :
 * - nojs     : sans JavaScript, un simple lien vers la plateforme ;
 * - ask      : pas encore de choix, « Accepter et lire » ou « Refuser » ;
 * - refused  : refusé, rien n'est chargé, lien vers la plateforme ou « Accepter et lire » ;
 * - accepted : accord déjà donné, bouton « Lire la vidéo » ;
 * - playing  : lecteur chargé, l'accord peut être retiré sous la vidéo.
 *
 * @var array    $video  {title?, embed: {provider, embed, watch}}
 * @var callable $number
 */
$heading  = trim((string) ($video['title'] ?? '')) ?: t('video.title');
$embed    = $video['embed'];
$provider = $embed['provider'];
$play     = '<span aria-hidden="true">▶</span> ';
?>
<section class="section" id="video" aria-labelledby="video-titre">
    <div class="wrap">
        <header class="section-intro">
            <span class="section-intro__num" aria-hidden="true"><?= $number('video') ?></span>
            <h2 id="video-titre"><?= e($heading) ?></h2>
        </header>

        <div class="video reveal" data-video data-state="nojs"
             data-video-embed="<?= e($embed['embed']) ?>"
             data-video-title="<?= e($heading) ?>"
             data-video-provider="<?= e(strtolower($provider)) ?>">
            <div class="video__frame">
                <div class="video__player" data-video-player></div>

                <div class="video__panel video__panel--nojs">
                    <p><?= e(t('video.consent', ['provider' => $provider])) ?></p>
                    <div class="video__actions">
                        <a class="video__play" href="<?= e($embed['watch']) ?>" target="_blank" rel="noopener">
                            <?= $play ?><?= e(t('video.watch', ['provider' => $provider])) ?>
                        </a>
                    </div>
                </div>

                <div class="video__panel video__panel--ask">
                    <p><?= e(t('video.consent', ['provider' => $provider])) ?></p>
                    <div class="video__actions">
                        <button type="button" class="video__play" data-video-accept><?= $play ?><?= e(t('video.accept')) ?></button>
                        <button type="button" class="video__link" data-video-refuse><?= e(t('video.refuse')) ?></button>
                    </div>
                </div>

                <div class="video__panel video__panel--refused">
                    <p><?= e(t('video.refused', ['provider' => $provider])) ?></p>
                    <div class="video__actions">
                        <button type="button" class="video__play" data-video-accept><?= $play ?><?= e(t('video.accept')) ?></button>
                        <a class="video__link" href="<?= e($embed['watch']) ?>" target="_blank" rel="noopener"><?= e(t('video.watch', ['provider' => $provider])) ?></a>
                    </div>
                </div>

                <div class="video__panel video__panel--accepted">
                    <div class="video__actions">
                        <button type="button" class="video__play" data-video-play><?= $play ?><?= e(t('video.play')) ?></button>
                    </div>
                </div>
            </div>

            <p class="video__notice video__notice--consent">
                <button type="button" class="video__withdraw" data-video-withdraw><?= e(t('video.withdraw', ['provider' => $provider])) ?></button>
            </p>
        </div>
    </div>
</section>
