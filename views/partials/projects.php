<?php
/**
 * @var array    $projects  [{id, title?, text?, images: [{path, alt}]}]
 * @var callable $number
 */
$i = 0;
?>
<section class="section" id="projets" aria-labelledby="projets-titre">
    <div class="wrap">
        <header class="section-intro">
            <span class="section-intro__num" aria-hidden="true"><?= $number('projets') ?></span>
            <h2 id="projets-titre">Projets</h2>
        </header>

        <?php foreach ($projects as $project):
            $title  = trim((string) ($project['title'] ?? ''));
            $text   = trim((string) ($project['text'] ?? ''));
            $images = $project['images'] ?? [];
            if ($title === '' && $text === '' && !$images) {
                continue;
            }
            $main   = $images[0] ?? null;
            $thumbs = array_slice($images, 1);
            $titleId = 'projet-' . (int) $project['id'];
            $classes = 'proj reveal' . ($i++ % 2 ? ' proj--flip' : '') . ($main ? '' : ' proj--text-only');
        ?>
            <article class="<?= $classes ?>"<?= $title !== '' ? ' aria-labelledby="' . $titleId . '"' : '' ?>>
                <?php if ($main): ?>
                    <div class="proj__media">
                        <figure class="proj__main">
                            <?= responsive_img($main['path'], $main['alt'] ?? '', '(min-width: 1240px) 680px, (min-width: 900px) 56vw, calc(100vw - 32px)') ?>
                        </figure>
                        <?php if ($thumbs): ?>
                            <ul class="proj__thumbs" role="list">
                                <?php foreach ($thumbs as $thumb): ?>
                                    <li class="paste">
                                        <?= responsive_img($thumb['path'], $thumb['alt'] ?? '', '(min-width: 900px) 230px, 31vw') ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($title !== '' || $text !== ''): ?>
                    <div class="proj__text">
                        <?php if ($title !== ''): ?>
                            <h3 id="<?= $titleId ?>"><?= e($title) ?></h3>
                        <?php endif; ?>
                        <?= paragraphs($text) ?>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>
