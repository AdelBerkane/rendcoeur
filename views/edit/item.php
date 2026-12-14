<?php
/**
 * Un élément de la page d'édition : un formulaire autonome, rendu aussi par EditController après
 * enregistrement (le JS remplace l'ancien formulaire par ce HTML).
 * Les champs, libellés et limites viennent de la définition ADMIN du modèle.
 *
 * @var string      $table
 * @var array       $def
 * @var array       $item  {key: string ('' = nouveau), row: ?array}
 * @var string|null $uid   préfixe des id HTML ('__uid__' dans le gabarit « nouvel élément »)
 */

use Core\Csrf;
use Core\Lang;

$row = $item['row'];
$key = $item['key'];
$uid ??= $table . '-' . ($key !== '' ? $key : 'nouveau');

$byLang = isset($def['key']);
$single = !empty($def['single']);
$langBlock = $byLang ? $def['langs'][$key] : null;
$optional = $byLang && empty($langBlock['required']);
$deletable = !$byLang && !$single && $key !== '';
$movable = isset($def['position']) && $key !== '';

// Titre de l'élément : libellé de langue (vidéo), résumé (titre FR) ou libellé par défaut.
$summary = isset($def['summary']) && $row !== null ? trim((string) ($row[$def['summary'] . '_fr'] ?? $row[$def['summary']] ?? '')) : '';
$heading = match (true) {
    $byLang          => $langBlock['label'],
    $single          => null,
    $key === ''      => $def['new'] ?? 'Nouvel élément',
    $summary !== ''  => $summary,
    default          => $def['untitled'] ?? 'Sans titre',
};
$confirmName = $summary !== '' ? $summary : ($heading ?? $def['label']);

$langSuffix = static fn(string $lang): string => ' (' . strtoupper($lang) . ')';
?>
<form class="item" method="post" action="/edit/item/save" enctype="multipart/form-data" novalidate
      data-item data-table="<?= e($table) ?>" data-id="<?= e($key) ?>" data-uid="<?= e($uid) ?>"
      data-name="<?= e($confirmName) ?>"<?= $key === '' && !$byLang && !$single ? ' data-new' : '' ?>>
    <?= Csrf::field() ?>
    <input type="hidden" name="table" value="<?= e($table) ?>">
    <input type="hidden" name="id" value="<?= e($key) ?>">

    <?php if ($heading !== null || $movable): ?>
        <header class="item__head">
            <?php if ($heading !== null): ?>
                <h3 class="item__title"><?= e($heading) ?></h3>
            <?php endif; ?>
            <?php if ($movable): ?>
                <span class="item__move">
                    <button type="button" class="icon-btn" data-move="up" aria-label="Monter « <?= e($confirmName) ?> »" title="Monter">↑</button>
                    <button type="button" class="icon-btn" data-move="down" aria-label="Descendre « <?= e($confirmName) ?> »" title="Descendre">↓</button>
                </span>
            <?php endif; ?>
        </header>
    <?php endif; ?>

    <?php if ($byLang && !empty($langBlock['help'])): ?>
        <p class="field__help"><?= e($langBlock['help']) ?></p>
    <?php endif; ?>
    <?php if ($byLang && $row === null): ?>
        <p class="badge">Pas encore enregistrée</p>
    <?php endif; ?>

    <div class="item__fields">
        <?php foreach ($def['fields'] as $name => $field):
            $type = $field['type'] ?? 'line';
            $columns = !empty($field['translatable'])
                ? array_combine(Lang::SUPPORTED, array_map(fn(string $l): string => $name . '_' . $l, Lang::SUPPORTED))
                : ['' => $name];
            foreach ($columns as $lang => $column):
                $id = $uid . '-' . $column;
                $label = $field['label'] . ($lang !== '' ? $langSuffix($lang) : '');
                $required = !empty($field['required']) && ($lang === '' || $lang === Lang::DEFAULT) && !$optional;
                $value = $row[$column] ?? null;
                $help = $lang === '' || $lang === Lang::DEFAULT
                    ? ($field['help'] ?? null)
                    : 'Facultatif. Vide : le texte français s’affiche sur la page anglaise.';
                $describedBy = trim(($help ? $id . '-aide ' : '') . $id . '-erreur');
                $common = 'id="' . e($id) . '" name="' . e($column) . '" aria-describedby="' . e($describedBy) . '"'
                    . ($required ? ' required' : '');
        ?>
            <div class="field field--<?= e($type) ?><?= $type === 'text' ? ' field--wide' : '' ?>" data-field="<?= e($column) ?>">
                <?php if ($type === 'checkbox'): ?>
                    <label class="checkbox"><input type="checkbox" value="1" <?= $common ?><?= $value ? ' checked' : '' ?>> <?= e($label) ?></label>
                <?php else: ?>
                    <label for="<?= e($id) ?>"><?= e($label) ?><?= $required ? ' <span class="req" aria-hidden="true">*</span>' : '' ?></label>
                    <?php if ($type === 'text'): ?>
                        <textarea <?= $common ?> rows="7" data-max-bytes="<?= (int) ($field['max'] ?? 65535) ?>"><?= e((string) $value) ?></textarea>
                    <?php elseif ($type === 'year'): ?>
                        <input type="number" min="1900" max="2100" step="1" inputmode="numeric" <?= $common ?> value="<?= e((string) $value) ?>">
                    <?php elseif ($type === 'list'):
                        $list = json_decode((string) ($value ?? '[]'), true) ?: []; ?>
                        <?php foreach ([...$list, ''] as $i => $entry): ?>
                            <input type="text" name="<?= e($column) ?>[]" value="<?= e((string) $entry) ?>"
                                   <?= $i === 0 ? 'id="' . e($id) . '" ' : '' ?>aria-describedby="<?= e($describedBy) ?>"
                                   <?= isset($field['max']) ? 'maxlength="' . (int) $field['max'] . '"' : '' ?>>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <input type="<?= !empty($field['video']) ? 'url' : 'text' ?>" <?= $common ?>
                               maxlength="<?= (int) ($field['max'] ?? 255) ?>" value="<?= e((string) $value) ?>"
                               <?= !empty($field['video']) ? 'inputmode="url" placeholder="https://"' : '' ?>>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($help): ?>
                    <p class="field__help" id="<?= e($id) ?>-aide"><?= e($help) ?></p>
                <?php endif; ?>
                <p class="field__error" id="<?= e($id) ?>-erreur" hidden></p>
            </div>
        <?php endforeach; endforeach; ?>
    </div>

    <?php if (!empty($def['image'])):
        // Une seule image (colonne fkid__image) : mêmes champs qu'une ligne d'images liées.
        $img = $row !== null && $row['fkid__image'] !== null ? \Models\ImageModel::find((int) $row['fkid__image']) : null;
    ?>
        <fieldset class="images">
            <legend>Image</legend>
            <ul class="images__list">
                <?= \Core\View::fetch('edit/image-row', [
                    'uid' => $uid, 'k' => null,
                    'img' => $img === null ? null : ['path' => $img['path'], 'alt_fr' => $img['alt_fr'], 'alt_en' => $img['alt_en']],
                ]) ?>
            </ul>
        </fieldset>
    <?php endif; ?>

    <?php if (isset($def['images'])):
        $images = $row['images'] ?? [];
    ?>
        <fieldset class="images" data-images>
            <legend><?= e($def['images']['label']) ?></legend>
            <?php if (!empty($def['images']['help'])): ?>
                <p class="field__help"><?= e($def['images']['help']) ?></p>
            <?php endif; ?>
            <?php if ($key !== '' && !$images): ?>
                <p class="badge">Aucune image : la bande s’affiche avec un fond uni sur le site.</p>
            <?php endif; ?>
            <ol class="images__list" data-image-list>
                <?php foreach ($images as $img): ?>
                    <?= \Core\View::fetch('edit/image-row', ['uid' => $uid, 'k' => 'e' . $img['link_id'], 'img' => $img]) ?>
                <?php endforeach; ?>
            </ol>
            <p class="field__error" data-images-error hidden></p>
            <button type="button" class="btn btn--ghost btn--small" data-add-image>Ajouter une image</button>
        </fieldset>
    <?php endif; ?>

    <div class="item__actions">
        <button type="submit" class="btn">Enregistrer</button>
        <?php if ($deletable): ?>
            <button type="button" class="btn btn--danger" data-delete>Supprimer</button>
        <?php elseif ($key === '' && !$byLang && !$single): ?>
            <button type="button" class="btn btn--ghost" data-cancel>Annuler</button>
        <?php endif; ?>
        <p class="item__status" role="status" aria-live="polite" data-status></p>
    </div>
</form>
