<?php

namespace Models;

use Core\Database;

/**
 * Table images, partagée par les tables de contenu (aujourd'hui project_images et heroes).
 * Quand une nouvelle table référence images, l'ajouter aux deux méthodes ci-dessous.
 */
final class ImageModel
{
    /** Nombre de lignes de contenu qui utilisent cette image. */
    public static function countReferences(int $id): int
    {
        $row = Database::fetch(
            'select (select count(*) from project_images where fkid__image = :project)
                  + (select count(*) from heroes where fkid__image = :hero) as n',
            ['project' => $id, 'hero' => $id]
        );
        return (int) ($row['n'] ?? 0);
    }

    /**
     * Le fichier est-il encore utilisé par une image liée à un projet ou à l'en-tête ?
     * À vérifier avant de supprimer un fichier du disque (après commit).
     */
    public static function pathInUse(string $path): bool
    {
        $row = Database::fetch(
            'select exists(
                 select 1 from images i
                 join project_images pi on pi.fkid__image = i.id__image
                 where i.path = :project
             ) or exists(
                 select 1 from images i
                 join heroes h on h.fkid__image = i.id__image
                 where i.path = :hero
             ) as used',
            ['project' => $path, 'hero' => $path]
        );
        return (bool) ($row['used'] ?? false);
    }

    /** @return array{id__image: int, path: string, alt_fr: ?string, alt_en: ?string}|null */
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'select i.id__image, i.path, i.alt_fr, i.alt_en from images i where i.id__image = :id',
            ['id' => $id]
        );
    }

    public static function insert(string $path, ?string $altFr, ?string $altEn): int
    {
        Database::query(
            'insert into images (path, alt_fr, alt_en) values (:path, :alt_fr, :alt_en)',
            ['path' => $path, 'alt_fr' => $altFr, 'alt_en' => $altEn]
        );
        return Database::lastInsertId();
    }

    /** Remplacement sur place : nouveau fichier et nouvelles descriptions. */
    public static function replace(int $id, string $path, ?string $altFr, ?string $altEn): void
    {
        Database::query(
            'update images set path = :path, alt_fr = :alt_fr, alt_en = :alt_en where id__image = :id',
            ['path' => $path, 'alt_fr' => $altFr, 'alt_en' => $altEn, 'id' => $id]
        );
    }

    public static function updateAlt(int $id, ?string $altFr, ?string $altEn): void
    {
        Database::query(
            'update images set alt_fr = :alt_fr, alt_en = :alt_en where id__image = :id',
            ['alt_fr' => $altFr, 'alt_en' => $altEn, 'id' => $id]
        );
    }

    public static function delete(int $id): void
    {
        Database::query('delete from images where id__image = :id', ['id' => $id]);
    }
}
