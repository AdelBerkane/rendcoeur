<?php

namespace Models;

use Core\Database;

/**
 * Table images, partagée par les tables de contenu (aujourd'hui project_images).
 * Quand une nouvelle table référence images, l'ajouter aux deux méthodes ci-dessous.
 */
final class ImageModel
{
    /** Nombre de lignes de contenu qui utilisent cette image. */
    public static function countReferences(int $id): int
    {
        $row = Database::fetch(
            'select count(*) as n from project_images where fkid__image = :id',
            ['id' => $id]
        );
        return (int) ($row['n'] ?? 0);
    }

    /**
     * Le fichier est-il encore utilisé par une image liée à un projet ?
     * À vérifier avant de supprimer un fichier du disque (après commit).
     */
    public static function pathInUse(string $path): bool
    {
        $row = Database::fetch(
            'select exists(
                 select 1 from images i
                 join project_images pi on pi.fkid__image = i.id__image
                 where i.path = :path
             ) as used',
            ['path' => $path]
        );
        return (bool) ($row['used'] ?? false);
    }
}
