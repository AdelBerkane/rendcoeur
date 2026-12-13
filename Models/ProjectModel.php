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
}
