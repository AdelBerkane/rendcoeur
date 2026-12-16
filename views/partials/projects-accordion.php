<?php
/**
 * Section Projets : accordéon de bandes.
 *
 * - Bandes (role="tab") : une seule ouverte, elle prend le format réel de son image principale.
 *   Fermées : image recadrée et assombrie, titre à la verticale. Projet sans image : fond uni.
 * - Sous les bandes, un panneau par projet (role="tabpanel") : titre, texte, autres images.
 * - Sans JavaScript : la première bande est ouverte et tous les panneaux s'affichent à la suite.
 * - Visionneuse (<dialog data-lightbox>, assets/js/main.js) : par projet, l'image principale puis les vignettes
 *   ([data-lightbox-item] du panneau, dans l'ordre). S'ouvre en activant la bande déjà ouverte, le lien
 *   « Agrandir l'image principale » du panneau ou une vignette. Sans JavaScript, ces liens mènent au fichier image.
 *
 * @var array    $projects  [{id, title?, text?, images: [{path, alt}]}]
 */

$items = array_values($projects);
?>
<section class="section" id="projets" aria-labelledby="projets-titre">
    <div class="wrap">
        <header class="section-intro">
            <h2 id="projets-titre"><?= e(t('projects.title')) ?></h2>
        </header>

        <div class="bandes-zone" data-bandes>
            <div class="bandes" role="tablist" aria-label="<?= e(t('projects.title')) ?>" style="--n: <?= count($items) ?>">
                <?php foreach ($items as $k => $project):
                    $id    = (int) $project['id'];
                    $title = trim((string) ($project['title'] ?? ''));
                    $main  = $project['images'][0] ?? null;
                    $ratio = ($main ? image_ratio($main['path']) : null) ?? 0.75;
                    $open  = $k === 0;
                ?>
                    <button type="button" class="bande<?= $main ? ' bande--image' : '' ?><?= $open ? ' is-open' : '' ?>" role="tab"
                            id="bande-<?= $id ?>" aria-controls="bande-panneau-<?= $id ?>"
                            aria-selected="<?= $open ? 'true' : 'false' ?>" tabindex="<?= $open ? '0' : '-1' ?>"
                            aria-label="<?= e($title !== '' ? $title : t('projects.untitled', ['n' => $k + 1])) ?>"
                            style="--ratio: <?= $ratio ?>">
                        <?php if ($main): ?>
                            <?= responsive_img($main['path'], '', '(min-width: 900px) 600px, 100vw', ['class' => 'bande__fond', 'draggable' => 'false']) ?>
                            <?= responsive_img($main['path'], '', '(min-width: 900px) 600px, 100vw', ['class' => 'bande__photo', 'draggable' => 'false']) ?>
                            <?php // Indice visuel seulement : la bande ouverte est elle-même le bouton qui agrandit. ?>
                            <span class="bande__agrandir" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>
                            </span>
                        <?php else: ?>
                            <span class="bande__vide" aria-hidden="true"></span>
                        <?php endif; ?>
                        <?php if ($title !== ''): ?>
                            <span class="bande__label" aria-hidden="true"><?= e($title) ?></span>
                            <span class="bande__legende" aria-hidden="true"><?= e($title) ?></span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <button type="button" class="bandes__pause" data-bandes-pause hidden aria-pressed="false">
                <span class="bandes__pause-on"><?= e(t('projects.pause')) ?></span>
                <span class="bandes__pause-off"><?= e(t('projects.resume')) ?></span>
            </button>

            <div class="bandes-panneaux">
                <?php foreach ($items as $k => $project):
                    $id     = (int) $project['id'];
                    $title  = trim((string) ($project['title'] ?? ''));
                    $text   = trim((string) ($project['text'] ?? ''));
                    $main   = $project['images'][0] ?? null;
                    $others = array_slice($project['images'], 1);
                ?>
                    <div class="bande-panneau<?= $k === 0 ? ' is-active' : '' ?>" role="tabpanel"
                         id="bande-panneau-<?= $id ?>" aria-labelledby="bande-<?= $id ?>" data-lightbox-group>
                        <div class="bande-panneau__texte">
                            <?php if ($title !== ''): ?>
                                <h3><?= e($title) ?></h3>
                            <?php endif; ?>
                            <?= paragraphs($text) ?>
                            <?php // L'image principale est décorative dans la bande : sa description est donnée ici. ?>
                            <?php if ($main): ?>
                                <p class="visually-hidden"><?= e(t('projects.main_image', ['alt' => $main['alt'] ?? ''])) ?></p>
                                <p class="bande-panneau__agrandir">
                                    <a href="<?= e(asset_url($main['path'])) ?>" data-lightbox-item data-alt="<?= e($main['alt'] ?? '') ?>"><?= e(t('lightbox.open_main')) ?></a>
                                </p>
                            <?php endif; ?>
                        </div>
                        <?php if ($others): ?>
                            <ul class="proj__thumbs bande-panneau__images" role="list">
                                <?php foreach ($others as $n => $img):
                                    $alt = trim((string) ($img['alt'] ?? ''));
                                    // Nom du lien : la description, sinon le rang de l'image dans le projet (2, 3…).
                                    $label = $alt !== '' ? t('lightbox.open', ['alt' => $alt]) : t('lightbox.open_untitled', ['n' => $n + 2]);
                                ?>
                                    <li class="paste">
                                        <a class="paste__lien" href="<?= e(asset_url($img['path'])) ?>" data-lightbox-item
                                           data-alt="<?= e($alt) ?>" aria-label="<?= e($label) ?>">
                                            <?= responsive_img($img['path'], $alt, '(min-width: 900px) 200px, 31vw') ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php // Visionneuse partagée : jamais ouverte sans JavaScript. Le bouton Fermer vient en premier (focus à l'ouverture). ?>
    <dialog class="lightbox" data-lightbox aria-label="<?= e(t('lightbox.label')) ?>">
        <button type="button" class="lightbox__btn lightbox__close" data-lightbox-close>
            <span aria-hidden="true">×</span><span class="visually-hidden"><?= e(t('lightbox.close')) ?></span>
        </button>
        <figure class="lightbox__figure">
            <img class="lightbox__img" data-lightbox-img src="data:," alt="">
            <figcaption class="lightbox__caption" aria-hidden="true">
                <span data-lightbox-alt></span>
                <span class="lightbox__count" data-lightbox-count></span>
            </figcaption>
        </figure>
        <button type="button" class="lightbox__btn lightbox__prev" data-lightbox-prev>
            <span aria-hidden="true">‹</span><span class="visually-hidden"><?= e(t('lightbox.prev')) ?></span>
        </button>
        <button type="button" class="lightbox__btn lightbox__next" data-lightbox-next>
            <span aria-hidden="true">›</span><span class="visually-hidden"><?= e(t('lightbox.next')) ?></span>
        </button>
        <p class="visually-hidden" role="status" aria-live="polite" data-lightbox-status></p>
    </dialog>
</section>
