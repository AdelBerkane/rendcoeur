<?php
/**
 * Section Projets : accordéon de bandes.
 *
 * - Bandes (role="tab") : une seule ouverte, elle prend le format réel de son image principale.
 *   Fermées : image recadrée et assombrie, titre à la verticale. Projet sans image : fond uni.
 * - Sous les bandes, un panneau par projet (role="tabpanel") : titre, texte, autres images.
 * - Sans JavaScript : la première bande est ouverte et tous les panneaux s'affichent à la suite.
 *
 * @var array    $projects  [{id, title?, text?, images: [{path, alt}]}]
 * @var callable $number
 */

$items = array_values($projects);
?>
<section class="section" id="projets" aria-labelledby="projets-titre">
    <div class="wrap">
        <header class="section-intro">
            <span class="section-intro__num" aria-hidden="true"><?= $number('projets') ?></span>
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
                    <button type="button" class="bande<?= $open ? ' is-open' : '' ?>" role="tab"
                            id="bande-<?= $id ?>" aria-controls="bande-panneau-<?= $id ?>"
                            aria-selected="<?= $open ? 'true' : 'false' ?>" tabindex="<?= $open ? '0' : '-1' ?>"
                            aria-label="<?= e($title !== '' ? $title : t('projects.untitled', ['n' => $k + 1])) ?>"
                            style="--ratio: <?= $ratio ?>">
                        <?php if ($main): ?>
                            <?= responsive_img($main['path'], '', '(min-width: 900px) 600px, 100vw', ['class' => 'bande__fond', 'draggable' => 'false']) ?>
                            <?= responsive_img($main['path'], '', '(min-width: 900px) 600px, 100vw', ['class' => 'bande__photo', 'draggable' => 'false']) ?>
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
                         id="bande-panneau-<?= $id ?>" aria-labelledby="bande-<?= $id ?>">
                        <div class="bande-panneau__texte">
                            <?php if ($title !== ''): ?>
                                <h3><?= e($title) ?></h3>
                            <?php endif; ?>
                            <?= paragraphs($text) ?>
                            <?php // L'image principale est décorative dans la bande : sa description est donnée ici. ?>
                            <?php if ($main): ?>
                                <p class="visually-hidden"><?= e(t('projects.main_image', ['alt' => $main['alt'] ?? ''])) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if ($others): ?>
                            <ul class="proj__thumbs bande-panneau__images" role="list">
                                <?php foreach ($others as $img): ?>
                                    <li class="paste">
                                        <?= responsive_img($img['path'], $img['alt'] ?? '', '(min-width: 900px) 200px, 31vw') ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
