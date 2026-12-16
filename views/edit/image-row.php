<?php
/**
 * Une image dans un formulaire de /edit : aperçu, fichier (envoi ou remplacement), descriptions FR / EN, retrait.
 *
 * - Images liées (project_images) : $k = 'e<id du lien>' (existante) ou 'n<numéro>' (nouvelle, '__k__' dans le gabarit) ;
 *   champs images[<k>][…] et fichier image_file[<k>]. L'ordre des lignes est l'ordre sur le site.
 * - Image unique (fkid__image) : $k = null ; champs image[…] et fichier image_file.
 *
 * @var string      $uid
 * @var string|null $k
 * @var array|null  $img  {link_id?, path, alt_fr, alt_en} ; null = nouvelle image
 */

use Services\ImageUploadService;

$linked = $k !== null;
$name = static fn(string $field): string => $linked ? 'images[' . $k . '][' . $field . ']' : 'image[' . $field . ']';
$fileName = $linked ? 'image_file[' . $k . ']' : 'image_file';
$base = $uid . '-img-' . ($k ?? 'unique');
$isNew = $img === null;
$path = $img['path'] ?? null;
$exists = !$isNew && ImageUploadService::exists($path);
$isOriginal = $path !== null && !str_starts_with($path, ImageUploadService::DIR . '/');
?>
<li class="image-row<?= $isNew ? ' image-row--new' : '' ?>" data-image-row<?= $linked ? ' data-k="' . e($k) . '"' : '' ?>>
    <?php if ($linked && !$isNew): ?>
        <input type="hidden" name="<?= e($name('id')) ?>" value="<?= (int) $img['link_id'] ?>">
    <?php endif; ?>

    <div class="image-row__preview" data-image-preview>
        <?php if ($exists): ?>
            <img src="<?= e(asset_url($path)) ?>" alt="" loading="lazy">
        <?php elseif (!$isNew): ?>
            <span class="badge badge--warn">Fichier introuvable</span>
        <?php else: ?>
            <span class="image-row__empty"><?= $linked ? 'Nouvelle image' : 'Aucune image' ?></span>
        <?php endif; ?>
        <?php if ($linked): ?>
            <span class="image-row__main">Principale</span>
        <?php endif; ?>
    </div>

    <div class="image-row__fields">
        <div class="field" data-field="<?= e($fileName) ?>">
            <label for="<?= e($base) ?>-fichier"><?= $isNew ? 'Fichier' : 'Remplacer le fichier' ?><?= $isNew && $linked ? ' <span class="req" aria-hidden="true">*</span>' : '' ?></label>
            <input type="file" id="<?= e($base) ?>-fichier" name="<?= e($fileName) ?>" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="<?= e($base) ?>-fichier-erreur"<?= $isNew && $linked ? ' required' : '' ?> data-image-file>
            <p class="field__error" id="<?= e($base) ?>-fichier-erreur" hidden></p>
        </div>
        <?php foreach (['fr' => 'Description (FR)', 'en' => 'Description (EN)'] as $lang => $label):
            $id = $base . '-alt_' . $lang; ?>
            <div class="field" data-field="<?= e($name('alt_' . $lang)) ?>">
                <label for="<?= e($id) ?>"><?= e($label) ?></label>
                <input type="text" id="<?= e($id) ?>" name="<?= e($name('alt_' . $lang)) ?>" maxlength="255"
                       value="<?= e((string) ($img['alt_' . $lang] ?? '')) ?>" aria-describedby="<?= e($id) ?>-aide <?= e($id) ?>-erreur">
                <p class="field__help" id="<?= e($id) ?>-aide"><?= $lang === 'fr'
                    ? 'Ce que montre l’image, lu par les lecteurs d’écran. Obligatoire avec un nouveau fichier.'
                    : 'Facultatif. Vide : la description française est utilisée.' ?></p>
                <p class="field__error" id="<?= e($id) ?>-erreur" hidden></p>
            </div>
        <?php endforeach; ?>
        <?php if ($path !== null): ?>
            <p class="image-row__path"><code><?= e($path) ?></code><?= $isOriginal ? ' · image d’origine : la retirer ne supprime pas le fichier' : '' ?></p>
        <?php endif; ?>
    </div>

    <div class="image-row__tools">
        <?php if ($linked): ?>
            <button type="button" class="icon-btn" data-image-move="up" aria-label="Monter l’image" title="Monter">↑</button>
            <button type="button" class="icon-btn" data-image-move="down" aria-label="Descendre l’image" title="Descendre">↓</button>
        <?php endif; ?>
        <?php if ($isNew && $linked): ?>
            <button type="button" class="btn-link" data-image-cancel>Annuler</button>
        <?php elseif (!$isNew): ?>
            <label class="checkbox"><input type="checkbox" name="<?= e($name('remove')) ?>" value="1" data-image-remove> Retirer</label>
        <?php endif; ?>
    </div>
</li>
