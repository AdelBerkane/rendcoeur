<?php
/**
 * Page d'édition. Chaque élément est un formulaire autonome (views/edit/item.php),
 * enregistré ou supprimé seul par assets/js/edit.js.
 *
 * @var array  $sections     table => {def, items}
 * @var array  $maintenance  {switch: ?bool (null = réglage illisible), config: bool}
 * @var string $maxUpload
 * @var int    $maxUploadBytes
 * @var int    $maxPostBytes   post_max_size (0 = pas de limite)
 */

use Core\Csrf;

$switch = $maintenance['switch'];
?>
<div class="wrap edit" data-edit data-max-upload="<?= (int) $maxUploadBytes ?>" data-max-post="<?= (int) $maxPostBytes ?>">
    <header class="edit__intro">
        <h1>Édition du contenu</h1>
        <p>Chaque bloc s’enregistre séparément. Un champ <strong>(EN)</strong> laissé vide affiche le texte français sur la page anglaise.
           Images : JPEG, PNG ou WebP, <?= e($maxUpload) ?> au maximum.</p>
        <noscript><p class="form-status form-status--error">Cette page a besoin de JavaScript pour enregistrer.</p></noscript>
    </header>

    <nav class="edit__toc" aria-label="Sections">
        <a href="#section-maintenance">Maintenance</a>
        <?php foreach ($sections as $table => $section): ?>
            <a href="#section-<?= e($table) ?>"><?= e($section['def']['label']) ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="edit-section" id="section-maintenance" aria-labelledby="titre-maintenance">
        <h2 id="titre-maintenance">Maintenance</h2>
        <form class="item maintenance" method="post" action="/edit/maintenance" data-maintenance>
            <?= Csrf::field() ?>
            <label class="switch">
                <input type="checkbox" name="on" value="1"<?= $switch === true ? ' checked' : '' ?><?= $switch === null ? ' disabled' : '' ?>>
                <span>Mettre le site en maintenance</span>
            </label>
            <p class="field__help">Les visiteurs voient une page « Site en maintenance » (503). Vous, connecté, voyez toujours le vrai site.</p>
            <?php if ($switch === null): ?>
                <p class="form-status form-status--error">Réglage illisible (base indisponible ou migration non lancée) : l’interrupteur est désactivé et compte comme éteint.</p>
            <?php endif; ?>
            <?php if ($maintenance['config']): ?>
                <p class="form-status form-status--error">La maintenance est aussi forcée par <code>config/maintenance.php</code> : le site reste en maintenance quel que soit cet interrupteur.</p>
            <?php endif; ?>
            <p class="item__status" role="status" aria-live="polite" data-status></p>
        </form>
    </section>

    <?php foreach ($sections as $table => $section):
        $def = $section['def'];
        $addable = empty($def['single']) && !isset($def['key']);
    ?>
        <section class="edit-section" id="section-<?= e($table) ?>" aria-labelledby="titre-<?= e($table) ?>">
            <h2 id="titre-<?= e($table) ?>"><?= e($def['label']) ?></h2>
            <?php if (isset($def['position'])): ?>
                <p class="field__help">Les flèches ↑ ↓ changent l’ordre sur le site (enregistré tout de suite).</p>
            <?php endif; ?>

            <div class="items" data-items="<?= e($table) ?>">
                <?php foreach ($section['items'] as $item): ?>
                    <?= \Core\View::fetch('edit/item', ['table' => $table, 'def' => $def, 'item' => $item]) ?>
                <?php endforeach; ?>
            </div>

            <?php if ($addable): ?>
                <button type="button" class="btn btn--ghost" data-add-item="<?= e($table) ?>"><?= e($def['add'] ?? 'Ajouter') ?></button>
                <template data-item-template="<?= e($table) ?>">
                    <?= \Core\View::fetch('edit/item', ['table' => $table, 'def' => $def, 'item' => ['key' => '', 'row' => null], 'uid' => '__uid__']) ?>
                </template>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <template id="image-row-template">
        <?= \Core\View::fetch('edit/image-row', ['uid' => '__uid__', 'k' => '__k__', 'img' => null]) ?>
    </template>
</div>
