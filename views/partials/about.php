<?php
/**
 * @var array    $about
 * @var string   $aboutTitle
 * @var callable $number
 */
?>
<section class="section" id="apropos" aria-labelledby="apropos-titre">
    <div class="wrap">
        <header class="section-intro">
            <span class="section-intro__num" aria-hidden="true"><?= $number('apropos') ?></span>
            <h2 id="apropos-titre"><?= e($aboutTitle) ?></h2>
        </header>
        <div class="statement reveal">
            <?= paragraphs($about['text']) ?>
        </div>
    </div>
</section>
