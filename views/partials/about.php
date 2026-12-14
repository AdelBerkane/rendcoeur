<?php
/**
 * @var array  $about
 * @var string $aboutTitle
 */
?>
<section class="section" id="apropos" aria-labelledby="apropos-titre">
    <div class="wrap">
        <header class="section-intro">
            <h2 id="apropos-titre"><?= e($aboutTitle) ?></h2>
        </header>
        <div class="statement reveal">
            <?= paragraphs($about['text']) ?>
        </div>
    </div>
</section>
