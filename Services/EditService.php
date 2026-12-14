<?php

declare(strict_types=1);

namespace Services;

use Core\Database;
use Core\Lang;
use Models\AdminTable;
use Models\BiographyModel;
use Models\ImageModel;
use Models\ProjectModel;
use Models\VideoModel;

/**
 * Écritures de la page d'édition, une ligne à la fois, pilotées par la définition ADMIN de chaque modèle.
 * Validation, transaction, flux d'images (voir workflows_SKILL.md). Messages en français.
 *
 * Formes de définition gérées :
 * - liste classique (ajout, suppression ; 'position' → ordre réglable) ;
 * - 'single' => true : une seule ligne, créée au premier enregistrement, jamais supprimée ;
 * - 'key' + 'langs' : un élément par langue (videos) ; un bloc facultatif enregistré sans ses champs
 *   obligatoires supprime sa ligne ;
 * - 'image' => true : une image (fkid__image) ; 'images' => [...] : images ordonnées par table de liaison.
 */
final class EditService
{
    /** Liste blanche des tables modifiables : nom envoyé par le formulaire => modèle. */
    public const TABLES = [
        'biographies' => BiographyModel::class,
        'projects'    => ProjectModel::class,
        'videos'      => VideoModel::class,
    ];

    private const TEXT_MAX_BYTES = 65535;
    private const LINE_MAX = 255;
    private const ALT_MAX = 255;

    /** @throws NotFoundException table hors liste blanche */
    public static function definition(string $table): array
    {
        $model = self::TABLES[$table] ?? null;
        if ($model === null) {
            throw new NotFoundException('Table inconnue.');
        }
        return $model::ADMIN;
    }

    /**
     * Éléments d'une table pour /edit : [{key, row}], row null = formulaire vide (bloc pas encore créé).
     *
     * @return array<int, array{key: string, row: ?array}>
     */
    public function items(string $table): array
    {
        $def = self::definition($table);
        $rows = self::TABLES[$table]::getAllRaw();

        if (isset($def['key'])) {
            $byKey = array_column($rows, null, $def['key']);
            return array_map(
                fn(string $key): array => ['key' => $key, 'row' => $byKey[$key] ?? null],
                array_keys($def['langs'])
            );
        }
        if (!empty($def['single'])) {
            $row = $rows[0] ?? null;
            return [['key' => $row === null ? '' : (string) $row[$def['pk']], 'row' => $row]];
        }
        return array_map(fn(array $row): array => ['key' => (string) $row[$def['pk']], 'row' => $row], $rows);
    }

    /**
     * Un élément, relu après enregistrement.
     *
     * @return array{key: string, row: ?array}
     * @throws NotFoundException
     */
    public function find(string $table, string $key): array
    {
        $def = self::definition($table);
        $model = self::TABLES[$table];

        if (isset($def['key'])) {
            if (!isset($def['langs'][$key])) {
                throw new NotFoundException();
            }
            return ['key' => $key, 'row' => $model::findRawByKey($key)];
        }
        $row = $model::findRaw(self::id($key));
        if ($row === null) {
            throw new NotFoundException();
        }
        return ['key' => $key, 'row' => $row];
    }

    /**
     * Crée ($key vide) ou met à jour un élément.
     *
     * @return array{key: string, message: string}
     * @throws ValidationException|NotFoundException
     */
    public function save(string $table, string $key, array $post, array $files): array
    {
        $def = self::definition($table);
        if (isset($def['key'])) {
            return $this->saveByKey($def, $key, $post);
        }

        $id = $key === '' ? null : self::id($key);
        if ($id === null && !empty($def['single'])) {
            // Une seule ligne : si elle existe déjà (autre onglet), on la met à jour.
            $first = AdminTable::all($def)[0] ?? null;
            $id = $first === null ? null : (int) $first[$def['pk']];
        }
        $current = $id === null ? null : AdminTable::find($def, $id);
        if ($id !== null && $current === null) {
            throw new NotFoundException();
        }

        $errors = [];
        $data = $this->validateFields($def, $post, $errors);
        $single = !empty($def['image']) ? $this->planSingleImage($current, $post, $files, $errors) : null;
        $linked = isset($def['images']) ? $this->planLinkedImages($def, $id, $post, $files, $errors) : [];
        if ($errors) {
            throw new ValidationException($errors, 'Rien n’a été enregistré : corrigez les champs indiqués.');
        }

        // Tout est validé : les nouveaux fichiers sont placés avant la transaction…
        $steps = $single === null ? $linked : [...$linked, $single];
        $newFiles = $this->storeFiles($steps);
        $single = $single === null ? null : array_pop($steps);
        $linked = $steps;

        $pdo = Database::getConnection();
        $oldPaths = [];
        $pdo->beginTransaction();
        try {
            if ($single !== null) {
                // Image d'abord (nouvelle ligne images), puis la ligne de contenu qui la référence.
                $oldPaths = $this->applySingleImageBefore($single, $current, $data);
            }
            if ($id === null) {
                if (isset($def['position'])) {
                    $data[$def['position']] = AdminTable::nextPosition($def);
                }
                $id = AdminTable::insert($def, $data);
            } else {
                AdminTable::update($def, $id, $data);
            }
            if ($single !== null && $single['action'] === 'remove') {
                $oldPaths = [...$oldPaths, ...$this->releaseImage((int) $current['fkid__image'])];
            }
            if (isset($def['images'])) {
                $oldPaths = [...$oldPaths, ...$this->applyLinkedImages($def, $id, $linked)];
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            // … et supprimés si la transaction échoue.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($newFiles as $path) {
                ImageUploadService::deleteFile($path);
            }
            throw $e;
        }

        // Anciens fichiers : seulement après commit, et seulement s'ils ne servent plus.
        $this->deleteUnusedFiles($oldPaths);

        return ['key' => (string) $id, 'message' => $current === null ? 'Ajouté.' : 'Enregistré.'];
    }

    /**
     * Supprime un élément, puis ses images devenues orphelines (et leurs fichiers après commit).
     *
     * @throws NotFoundException
     */
    public function delete(string $table, string $key): void
    {
        $def = self::definition($table);
        if (!empty($def['single']) || isset($def['key'])) {
            throw new NotFoundException('Cet élément ne peut pas être supprimé.');
        }
        $id = self::id($key);

        $pdo = Database::getConnection();
        $oldPaths = [];
        $pdo->beginTransaction();
        try {
            $row = AdminTable::find($def, $id);
            if ($row === null) {
                throw new NotFoundException();
            }
            $imageIds = [];
            if (!empty($def['image']) && $row['fkid__image'] !== null) {
                $imageIds[] = (int) $row['fkid__image'];
            }
            if (isset($def['images'])) {
                foreach (AdminTable::linkedImages($def, [$id]) as $image) {
                    $imageIds[] = $image['image_id'];
                }
            }

            AdminTable::delete($def, $id); // les liens partent en cascade
            foreach (array_unique($imageIds) as $imageId) {
                $oldPaths = [...$oldPaths, ...$this->releaseImage($imageId)];
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $this->deleteUnusedFiles($oldPaths);
    }

    /**
     * Monte ou descend un élément d'un cran ; les positions sont renumérotées 1, 2, 3…
     *
     * @return int[] identifiants dans le nouvel ordre
     * @throws NotFoundException
     */
    public function move(string $table, string $key, string $direction): array
    {
        $def = self::definition($table);
        if (!isset($def['position']) || !in_array($direction, ['up', 'down'], true)) {
            throw new NotFoundException('Cet élément ne peut pas être déplacé.');
        }
        $id = self::id($key);

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $ids = AdminTable::orderedIds($def);
            $from = array_search($id, $ids, true);
            if ($from === false) {
                throw new NotFoundException();
            }
            $to = $direction === 'up' ? $from - 1 : $from + 1;
            if (isset($ids[$to])) {
                [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            }
            foreach ($ids as $i => $rowId) {
                AdminTable::setPosition($def, $rowId, $i + 1);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $ids;
    }

    // ---------------------------------------------------------------
    // Validation
    // ---------------------------------------------------------------

    /**
     * Champs de la définition → [colonne => valeur]. Erreurs indexées par colonne (title_fr, title_en…).
     * $optional : 'required' ignoré (bloc facultatif d'une langue).
     */
    private function validateFields(array $def, array $post, array &$errors, bool $optional = false): array
    {
        $data = [];
        foreach ($def['fields'] as $name => $field) {
            $columns = !empty($field['translatable'])
                ? array_combine(Lang::SUPPORTED, array_map(fn(string $l): string => $name . '_' . $l, Lang::SUPPORTED))
                : [Lang::DEFAULT => $name];

            foreach ($columns as $lang => $column) {
                // « required » ne vaut que pour le français ; l'anglais est toujours facultatif.
                $required = !$optional && !empty($field['required']) && $lang === Lang::DEFAULT;
                [$value, $error] = $this->cleanValue($field, $post[$column] ?? null, $required);
                $data[$column] = $value;
                if ($error !== null) {
                    $errors[$column] = $error;
                }
            }
        }
        return $data;
    }

    /** @return array{0: mixed, 1: ?string} valeur nettoyée, message d'erreur */
    private function cleanValue(array $field, mixed $raw, bool $required): array
    {
        $type = $field['type'] ?? 'line';

        if ($type === 'checkbox') {
            return [($raw !== null && $raw !== '' && $raw !== '0') ? 1 : 0, null];
        }

        if ($type === 'list') {
            $items = [];
            foreach (is_array($raw) ? $raw : [] as $item) {
                if (!is_string($item) || !mb_check_encoding($item, 'UTF-8')) {
                    return [null, 'Ce champ contient des caractères non valides.'];
                }
                $item = self::trim(str_replace(["\r\n", "\r", "\n"], ' ', $item));
                if ($item === '') {
                    continue;
                }
                if (isset($field['max']) && mb_strlen($item) > $field['max']) {
                    return [null, 'Chaque ligne fait au plus ' . $field['max'] . ' caractères.'];
                }
                $items[] = $item;
            }
            if (!$items) {
                return [null, $required ? 'Ce champ est obligatoire.' : null];
            }
            $json = json_encode($items, JSON_UNESCAPED_UNICODE);
            return strlen($json) > self::TEXT_MAX_BYTES ? [null, 'Cette liste est trop longue.'] : [$json, null];
        }

        if ($raw !== null && !is_string($raw)) {
            return [null, 'Valeur non valide.'];
        }
        $value = (string) $raw;
        if (!mb_check_encoding($value, 'UTF-8')) {
            return [null, 'Ce champ contient des caractères non valides.'];
        }
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        if ($type !== 'text') {
            $value = str_replace("\n", ' ', $value); // une seule ligne
        }
        $value = self::trim($value);

        if ($value === '') {
            return [null, $required ? 'Ce champ est obligatoire.' : null];
        }

        switch ($type) {
            case 'text':
                $max = (int) ($field['max'] ?? self::TEXT_MAX_BYTES);
                if (strlen($value) > $max) {
                    return [null, 'Texte trop long : ' . number_format($max, 0, ',', ' ') . ' octets au maximum (les lettres accentuées comptent double).'];
                }
                return [$value, null];

            case 'year':
                if (!ctype_digit($value) || (int) $value < 1900 || (int) $value > 2100) {
                    return [null, 'Indiquez une année entre 1900 et 2100.'];
                }
                return [(int) $value, null];

            default: // line
                $max = (int) ($field['max'] ?? self::LINE_MAX);
                if (mb_strlen($value) > $max) {
                    return [null, $max . ' caractères au maximum (actuellement ' . mb_strlen($value) . ').'];
                }
                if (!empty($field['video']) && VideoEmbed::fromUrl($value) === null) {
                    return [null, 'Lien non reconnu : collez l’adresse d’une vidéo YouTube ou Vimeo.'];
                }
                return [$value, null];
        }
    }

    /** Espaces ASCII seulement (pas les espaces insécables, qui peuvent être voulus). */
    private static function trim(string $value): string
    {
        return trim($value, " \t\n\r\0\x0B");
    }

    /** @throws NotFoundException */
    private static function id(string $key): int
    {
        if (!ctype_digit($key) || (int) $key < 1) {
            throw new NotFoundException();
        }
        return (int) $key;
    }

    /** Descriptions d'une image : alt_fr obligatoire quand un fichier est envoyé, alt_en facultatif. */
    private function cleanAlt(array $entry, string $prefix, bool $required, array &$errors): array
    {
        $alt = [];
        foreach (Lang::SUPPORTED as $lang) {
            [$value, $error] = $this->cleanValue(
                ['type' => 'line', 'max' => self::ALT_MAX],
                $entry['alt_' . $lang] ?? null,
                $required && $lang === Lang::DEFAULT
            );
            if ($error !== null) {
                $errors[$prefix . '[alt_' . $lang . ']'] = $error === 'Ce champ est obligatoire.'
                    ? 'Décrivez l’image en français (texte lu par les lecteurs d’écran).'
                    : $error;
            }
            $alt[$lang] = $value;
        }
        return $alt;
    }

    // ---------------------------------------------------------------
    // Éléments par langue (videos)
    // ---------------------------------------------------------------

    private function saveByKey(array $def, string $key, array $post): array
    {
        $lang = $def['langs'][$key] ?? null;
        if ($lang === null) {
            throw new NotFoundException();
        }
        $optional = empty($lang['required']);

        $errors = [];
        $data = $this->validateFields($def, $post, $errors, $optional);

        // Bloc facultatif envoyé sans ses champs obligatoires : la ligne est supprimée (repli sur le français).
        // Décidé sur la saisie, pas sur la valeur nettoyée : un lien invalide reste une erreur, pas un retrait.
        $requiredColumns = array_keys(array_filter($def['fields'], fn(array $f): bool => !empty($f['required'])));
        $empty = $requiredColumns && !array_filter(
            $requiredColumns,
            fn(string $column): bool => self::trim(is_string($post[$column] ?? null) ? $post[$column] : '') !== ''
        );
        if ($optional && $empty) {
            AdminTable::deleteBy($def, $def['key'], $key);
            return ['key' => $key, 'message' => $lang['label'] . ' retirée : la page de cette langue montre la vidéo française.'];
        }
        if ($optional) {
            // Les champs obligatoires reprennent effet dès que le bloc est rempli.
            foreach ($requiredColumns as $column) {
                if ($data[$column] === null && !isset($errors[$column])) {
                    $errors[$column] = 'Ce champ est obligatoire.';
                }
            }
        }
        if ($errors) {
            throw new ValidationException($errors, 'Rien n’a été enregistré : corrigez les champs indiqués.');
        }

        $data[$def['key']] = $key;
        $row = AdminTable::findBy($def, $def['key'], $key);
        if ($row === null) {
            AdminTable::insert($def, $data);
            return ['key' => $key, 'message' => 'Ajouté.'];
        }
        AdminTable::update($def, (int) $row[$def['pk']], $data);
        return ['key' => $key, 'message' => 'Enregistré.'];
    }

    // ---------------------------------------------------------------
    // Images liées (table de liaison, ex. project_images)
    // ---------------------------------------------------------------

    /**
     * Formulaire : images[<k>][id|alt_fr|alt_en|remove] et fichier image_file[<k>], dans l'ordre d'affichage.
     * <k> = e<id du lien> (image existante) ou n<numéro> (nouvelle). Erreurs indexées par nom de champ.
     *
     * @return array<int, array<string, mixed>> étapes : remove | keep | new | untouched
     */
    private function planLinkedImages(array $def, ?int $ownerId, array $post, array $files, array &$errors): array
    {
        $existing = [];
        if ($ownerId !== null) {
            foreach (AdminTable::linkedImages($def, [$ownerId]) as $link) {
                $existing[$link['link_id']] = $link;
            }
        }

        $plan = [];
        $seen = [];
        foreach (is_array($post['images'] ?? null) ? $post['images'] : [] as $k => $entry) {
            $k = (string) $k;
            if (!is_array($entry) || !preg_match('/^[en]\d{1,10}$/', $k)) {
                continue;
            }
            $prefix = 'images[' . $k . ']';
            $fileName = 'image_file[' . $k . ']';
            $linkId = isset($entry['id']) && is_string($entry['id']) && ctype_digit($entry['id']) ? (int) $entry['id'] : null;
            $link = $linkId === null ? null : ($existing[$linkId] ?? null);
            if ($linkId !== null && $link === null) {
                throw new NotFoundException('Une image de ce projet a changé entre-temps. Rechargez la page.');
            }
            if ($linkId !== null) {
                $seen[$linkId] = true;
            }

            if (!empty($entry['remove'])) {
                if ($link !== null) {
                    $plan[] = ['action' => 'remove', 'link' => $link];
                }
                continue;
            }

            $file = ImageUploadService::fromFiles($files, 'image_file', $k);
            if ($file !== null && ($error = ImageUploadService::error($file)) !== null) {
                $errors[$fileName] = $error;
            } elseif ($file === null && $link === null) {
                $errors[$fileName] = 'Choisissez un fichier image, ou retirez cette ligne.';
            }
            $alt = $this->cleanAlt($entry, $prefix, $file !== null, $errors);

            $plan[] = ['action' => $link === null ? 'new' : 'keep', 'link' => $link, 'file' => $file, 'alt' => $alt];
        }

        // Lien absent du formulaire (page ouverte avant un autre enregistrement) : gardé tel quel, à la fin.
        foreach ($existing as $linkId => $link) {
            if (!isset($seen[$linkId])) {
                $plan[] = ['action' => 'untouched', 'link' => $link];
            }
        }
        return $plan;
    }

    /**
     * Applique le plan dans la transaction ouverte.
     *
     * @return string[] chemins remplacés ou libérés, à supprimer du disque après commit s'ils ne servent plus
     */
    private function applyLinkedImages(array $def, int $ownerId, array $plan): array
    {
        $old = [];

        // Retraits d'abord : lien supprimé, puis l'image si plus rien ne l'utilise.
        foreach ($plan as $step) {
            if ($step['action'] === 'remove') {
                AdminTable::deleteLink($def, $step['link']['link_id']);
                $old = [...$old, ...$this->releaseImage($step['link']['image_id'])];
            }
        }

        $position = 0;
        foreach ($plan as $step) {
            switch ($step['action']) {
                case 'new':
                    $imageId = ImageModel::insert($step['path'], $step['alt']['fr'], $step['alt']['en']);
                    AdminTable::insertLink($def, $ownerId, $imageId, ++$position);
                    break;

                case 'keep':
                    $imageId = $step['link']['image_id'];
                    if (isset($step['path'])) {
                        [$imageId, $replaced] = $this->replaceImage($imageId, $step['link']['path'], $step['path'], $step['alt']);
                        $old = [...$old, ...$replaced];
                    } else {
                        ImageModel::updateAlt($imageId, $step['alt']['fr'], $step['alt']['en']);
                    }
                    AdminTable::updateLink($def, $step['link']['link_id'], $imageId, ++$position);
                    break;

                case 'untouched':
                    AdminTable::updateLink($def, $step['link']['link_id'], $step['link']['image_id'], ++$position);
                    break;
            }
        }
        return $old;
    }

    // ---------------------------------------------------------------
    // Image unique (colonne fkid__image, définition 'image' => true)
    // ---------------------------------------------------------------

    /** Formulaire : image[alt_fr|alt_en|remove] et fichier image_file. */
    private function planSingleImage(?array $current, array $post, array $files, array &$errors): array
    {
        $entry = is_array($post['image'] ?? null) ? $post['image'] : [];
        $hasImage = $current !== null && $current['fkid__image'] !== null;

        if (!empty($entry['remove'])) {
            return ['action' => $hasImage ? 'remove' : 'none'];
        }
        $file = ImageUploadService::fromFiles($files, 'image_file');
        if ($file !== null && ($error = ImageUploadService::error($file)) !== null) {
            $errors['image_file'] = $error;
        }
        $alt = $this->cleanAlt($entry, 'image', $file !== null, $errors);
        if ($file === null && !$hasImage) {
            return ['action' => 'none'];
        }
        return ['action' => $hasImage ? 'keep' : 'new', 'file' => $file, 'alt' => $alt];
    }

    /**
     * Partie « image » d'un enregistrement, avant l'écriture de la ligne : remplit $data['fkid__image'].
     *
     * @return string[] anciens chemins
     */
    private function applySingleImageBefore(array $step, ?array $current, array &$data): array
    {
        $imageId = $current['fkid__image'] ?? null;
        switch ($step['action']) {
            case 'new':
                $data['fkid__image'] = ImageModel::insert($step['path'], $step['alt']['fr'], $step['alt']['en']);
                return [];
            case 'keep':
                if (isset($step['path'])) {
                    $row = ImageModel::find((int) $imageId);
                    [$data['fkid__image'], $old] = $this->replaceImage((int) $imageId, (string) ($row['path'] ?? ''), $step['path'], $step['alt']);
                    return $old;
                }
                ImageModel::updateAlt((int) $imageId, $step['alt']['fr'], $step['alt']['en']);
                return [];
            case 'remove':
                $data['fkid__image'] = null; // l'image est libérée après la mise à jour de la ligne
                return [];
        }
        return [];
    }

    // ---------------------------------------------------------------
    // Fichiers et images partagées
    // ---------------------------------------------------------------

    /**
     * Remplace le fichier d'une image : sur place si elle n'est utilisée qu'ici,
     * sinon nouvelle ligne images (les autres contenus gardent l'ancienne).
     *
     * @return array{0: int, 1: string[]} id de l'image à référencer, anciens chemins
     */
    private function replaceImage(int $imageId, string $oldPath, string $newPath, array $alt): array
    {
        if (ImageModel::countReferences($imageId) > 1) {
            return [ImageModel::insert($newPath, $alt['fr'], $alt['en']), []];
        }
        ImageModel::replace($imageId, $newPath, $alt['fr'], $alt['en']);
        return [$imageId, [$oldPath]];
    }

    /**
     * Supprime la ligne images si plus aucun contenu ne la référence.
     *
     * @return string[] son chemin, à supprimer du disque après commit
     */
    private function releaseImage(int $imageId): array
    {
        if (ImageModel::countReferences($imageId) > 0) {
            return [];
        }
        $image = ImageModel::find($imageId);
        if ($image === null) {
            return [];
        }
        ImageModel::delete($imageId);
        return [(string) $image['path']];
    }

    /**
     * Place les fichiers envoyés dans uploads/ (avant la transaction). Ajoute 'path' à chaque étape concernée.
     *
     * @return string[] chemins créés, à supprimer si la suite échoue
     */
    private function storeFiles(array &$steps): array
    {
        $stored = [];
        try {
            foreach ($steps as &$step) {
                if (!empty($step['file'])) {
                    $step['path'] = ImageUploadService::store($step['file']);
                    $stored[] = $step['path'];
                }
            }
            unset($step);
        } catch (\Throwable $e) {
            foreach ($stored as $path) {
                ImageUploadService::deleteFile($path);
            }
            throw $e;
        }
        return $stored;
    }

    /**
     * Après commit : supprime du disque les fichiers qu'aucune image liée n'utilise plus.
     * Seuls les fichiers de uploads/ peuvent partir (assets/img/ n'est jamais touché).
     */
    private function deleteUnusedFiles(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            try {
                if ($path !== '' && !ImageModel::pathInUse($path)) {
                    ImageUploadService::deleteFile($path);
                }
            } catch (\Throwable $e) {
                // Le contenu est déjà enregistré : un fichier resté sur le disque n'est pas une erreur pour l'éditeur.
                error_log('[edit] fichier non supprimé ' . $path . ' : ' . $e->getMessage());
            }
        }
    }
}
