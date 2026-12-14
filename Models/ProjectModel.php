<?php

namespace Models;

use Core\Database;
use Core\Lang;

/**
 * Projets (table projects) et leurs images (project_images, position 1 = image principale de la bande).
 */
final class ProjectModel
{
    /**
     * Page d'édition : bandes ordonnées par position (flèches monter / descendre),
     * chacune avec ses images ordonnées par la table de liaison project_images.
     */
    public const ADMIN = [
        'table'    => 'projects',
        'pk'       => 'id__project',
        'order'    => 'position, id__project',
        'label'    => 'Projets',
        'summary'  => 'title',
        'add'      => 'Ajouter un projet',
        'new'      => 'Nouveau projet',
        'untitled' => 'Projet sans titre',
        'position' => 'position',
        'images'   => [
            'table'    => 'project_images',
            'pk'       => 'id__project_image',
            'owner'    => 'fkid__project',
            'position' => 'position',
            'label'    => 'Images',
            'help'     => 'La première image est l’image principale de la bande, les suivantes sont les vignettes.',
        ],
        'fields'   => [
            'title' => ['type' => 'line', 'label' => 'Titre', 'max' => 255, 'translatable' => true],
            'text'  => ['type' => 'text', 'label' => 'Texte', 'max' => 65535, 'translatable' => true,
                        'help' => 'Texte brut. Une ligne vide sépare deux paragraphes.'],
        ],
    ];

    /**
     * Lecture publique, par position croissante. Anglais vide → français.
     *
     * @return array<int, array{id: int, position: int, title: ?string, text: ?string, images: array<int, array{path: string, alt: ?string}>}>
     */
    public static function getAll(string $lang): array
    {
        // Liste blanche : seul un code connu entre dans les noms de colonnes.
        $l = Lang::valid($lang);

        $projects = Database::fetchAll(
            "select p.id__project as id, p.position,
                    coalesce(nullif(p.title_{$l}, ''), p.title_fr) as title,
                    coalesce(nullif(p.text_{$l}, ''), p.text_fr) as text
             from projects p
             order by p.position, p.id__project"
        );
        if (!$projects) {
            return [];
        }

        // Toutes les images en une requête, regroupées ensuite par projet (pas de N+1).
        $images = Database::fetchAll(
            "select pi.fkid__project as project_id, i.path,
                    coalesce(nullif(i.alt_{$l}, ''), i.alt_fr) as alt
             from project_images pi
             join images i on i.id__image = pi.fkid__image
             order by pi.fkid__project, pi.position, pi.id__project_image"
        );

        $byProject = [];
        foreach ($images as $image) {
            $byProject[$image['project_id']][] = ['path' => $image['path'], 'alt' => $image['alt']];
        }

        return array_map(
            fn(array $project): array => $project + ['images' => $byProject[$project['id']] ?? []],
            $projects
        );
    }

    /**
     * Colonnes brutes (fr et en, sans repli) et images liées, dans l'ordre d'affichage.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getAllRaw(): array
    {
        return AdminTable::withImages(self::ADMIN, AdminTable::all(self::ADMIN));
    }

    /** @return array<string, mixed>|null */
    public static function findRaw(int $id): ?array
    {
        $row = AdminTable::find(self::ADMIN, $id);
        return $row === null ? null : AdminTable::withImages(self::ADMIN, [$row])[0];
    }
}
