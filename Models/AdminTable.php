<?php

declare(strict_types=1);

namespace Models;

use Core\Database;
use Core\Lang;

/**
 * SQL générique de la page d'édition, piloté par la définition ADMIN d'un modèle
 * (voir workflows_SKILL.md). Les noms de table et de colonnes viennent uniquement de la définition ;
 * les valeurs sont filtrées sur ces colonnes puis liées.
 *
 * Clés de définition utilisées ici :
 * - table, pk, order, fields : obligatoires ;
 * - image    : true si la table a une colonne fkid__image (une seule image) ;
 * - images   : table de liaison pour plusieurs images ordonnées
 *              ['table', 'pk', 'owner' (FK vers la ligne), 'position'] ;
 * - position : colonne d'ordre d'affichage (ajout en fin de liste, flèches monter / descendre) ;
 * - key      : colonne qui identifie l'élément à la place de pk (ex. lang pour videos).
 */
final class AdminTable
{
    /**
     * Colonnes de la table que la page d'édition lit et écrit (sans la clé primaire).
     * Un champ traduisible donne une colonne par langue : title → title_fr, title_en.
     *
     * @return string[]
     */
    public static function columns(array $def): array
    {
        $columns = [];
        foreach ($def['fields'] as $name => $field) {
            if (!empty($field['translatable'])) {
                foreach (Lang::SUPPORTED as $lang) {
                    $columns[] = $name . '_' . $lang;
                }
            } else {
                $columns[] = $name;
            }
        }
        if (!empty($def['image'])) {
            $columns[] = 'fkid__image';
        }
        foreach (['position', 'key'] as $option) {
            if (isset($def[$option])) {
                $columns[] = $def[$option];
            }
        }
        return array_map([self::class, 'identifier'], array_values(array_unique($columns)));
    }

    /** @return array<int, array<string, mixed>> */
    public static function all(array $def): array
    {
        return Database::fetchAll(
            'select ' . self::selectList($def) . ' from ' . self::identifier($def['table'])
            . ' order by ' . $def['order']
        );
    }

    /** @return array<string, mixed>|null */
    public static function find(array $def, int $id): ?array
    {
        return Database::fetch(
            'select ' . self::selectList($def) . ' from ' . self::identifier($def['table'])
            . ' where ' . self::identifier($def['pk']) . ' = ?',
            [$id]
        );
    }

    /** Ligne par une colonne de la définition (ex. lang pour videos). */
    public static function findBy(array $def, string $column, string $value): ?array
    {
        return Database::fetch(
            'select ' . self::selectList($def) . ' from ' . self::identifier($def['table'])
            . ' where ' . self::column($def, $column) . ' = ? limit 1',
            [$value]
        );
    }

    /** @param array<string, mixed> $data colonne => valeur, filtrées sur les colonnes de la définition */
    public static function insert(array $def, array $data): int
    {
        $data = self::filter($def, $data);
        $sql = 'insert into ' . self::identifier($def['table'])
            . ' (' . implode(', ', array_keys($data)) . ')'
            . ' values (' . implode(', ', array_fill(0, count($data), '?')) . ')';
        Database::query($sql, array_values($data));
        return Database::lastInsertId();
    }

    public static function update(array $def, int $id, array $data): void
    {
        $data = self::filter($def, $data);
        if (!$data) {
            return;
        }
        $set = implode(', ', array_map(fn(string $c): string => $c . ' = ?', array_keys($data)));
        Database::query(
            'update ' . self::identifier($def['table']) . ' set ' . $set
            . ' where ' . self::identifier($def['pk']) . ' = ?',
            [...array_values($data), $id]
        );
    }

    /** @return bool la ligne existait */
    public static function delete(array $def, int $id): bool
    {
        return Database::query(
            'delete from ' . self::identifier($def['table']) . ' where ' . self::identifier($def['pk']) . ' = ?',
            [$id]
        )->rowCount() > 0;
    }

    public static function deleteBy(array $def, string $column, string $value): void
    {
        Database::query(
            'delete from ' . self::identifier($def['table']) . ' where ' . self::column($def, $column) . ' = ?',
            [$value]
        );
    }

    /** Position d'un nouvel élément : après le dernier. */
    public static function nextPosition(array $def): int
    {
        $row = Database::fetch(
            'select coalesce(max(' . self::column($def, $def['position']) . '), 0) + 1 as next from '
            . self::identifier($def['table'])
        );
        return (int) ($row['next'] ?? 1);
    }

    /**
     * Identifiants dans l'ordre d'affichage, lignes verrouillées jusqu'à la fin de la transaction.
     *
     * @return int[]
     */
    public static function orderedIds(array $def): array
    {
        $pk = self::identifier($def['pk']);
        $rows = Database::fetchAll(
            'select ' . $pk . ' as id from ' . self::identifier($def['table']) . ' order by ' . $def['order'] . ' for update'
        );
        return array_map(fn(array $r): int => (int) $r['id'], $rows);
    }

    public static function setPosition(array $def, int $id, int $position): void
    {
        self::update($def, $id, [$def['position'] => $position]);
    }

    // ---------------------------------------------------------------
    // Images liées par une table de liaison (définition 'images')
    // ---------------------------------------------------------------

    /**
     * Images liées, par propriétaire puis par position. $ownerIds null = tous les propriétaires.
     * Une seule requête pour toutes les lignes (pas de N+1).
     *
     * @param int[]|null $ownerIds
     * @return array<int, array{link_id: int, owner_id: int, image_id: int, position: int, path: string, alt_fr: ?string, alt_en: ?string}>
     */
    public static function linkedImages(array $def, ?array $ownerIds = null): array
    {
        $link = self::linkDef($def);
        $params = [];
        $where = '';
        if ($ownerIds !== null) {
            if (!$ownerIds) {
                return [];
            }
            $where = ' where l.' . $link['owner'] . ' in (' . implode(', ', array_fill(0, count($ownerIds), '?')) . ')';
            $params = array_map('intval', array_values($ownerIds));
        }

        $rows = Database::fetchAll(
            'select l.' . $link['pk'] . ' as link_id, l.' . $link['owner'] . ' as owner_id,
                    l.fkid__image as image_id, l.' . $link['position'] . ' as position,
                    i.path, i.alt_fr, i.alt_en
             from ' . $link['table'] . ' l
             join images i on i.id__image = l.fkid__image'
            . $where
            . ' order by l.' . $link['owner'] . ', l.' . $link['position'] . ', l.' . $link['pk'],
            $params
        );

        return array_map(fn(array $r): array => [
            'link_id'  => (int) $r['link_id'],
            'owner_id' => (int) $r['owner_id'],
            'image_id' => (int) $r['image_id'],
            'position' => (int) $r['position'],
            'path'     => (string) $r['path'],
            'alt_fr'   => $r['alt_fr'],
            'alt_en'   => $r['alt_en'],
        ], $rows);
    }

    /**
     * Ajoute à chaque ligne la clé 'images' (ses images liées, dans l'ordre).
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    public static function withImages(array $def, array $rows): array
    {
        if (!$rows) {
            return [];
        }
        $byOwner = [];
        foreach (self::linkedImages($def, array_map(fn(array $r): int => (int) $r[$def['pk']], $rows)) as $image) {
            $byOwner[$image['owner_id']][] = $image;
        }
        return array_map(
            fn(array $row): array => $row + ['images' => $byOwner[(int) $row[$def['pk']]] ?? []],
            $rows
        );
    }

    public static function insertLink(array $def, int $ownerId, int $imageId, int $position): void
    {
        $link = self::linkDef($def);
        Database::query(
            'insert into ' . $link['table'] . ' (' . $link['owner'] . ', fkid__image, ' . $link['position'] . ') values (?, ?, ?)',
            [$ownerId, $imageId, $position]
        );
    }

    public static function updateLink(array $def, int $linkId, int $imageId, int $position): void
    {
        $link = self::linkDef($def);
        Database::query(
            'update ' . $link['table'] . ' set fkid__image = ?, ' . $link['position'] . ' = ? where ' . $link['pk'] . ' = ?',
            [$imageId, $position, $linkId]
        );
    }

    public static function deleteLink(array $def, int $linkId): void
    {
        $link = self::linkDef($def);
        Database::query('delete from ' . $link['table'] . ' where ' . $link['pk'] . ' = ?', [$linkId]);
    }

    // ---------------------------------------------------------------

    /** pk + colonnes de la définition. */
    private static function selectList(array $def): string
    {
        return implode(', ', [self::identifier($def['pk']), ...self::columns($def)]);
    }

    /** Garde seulement les colonnes de la définition. */
    private static function filter(array $def, array $data): array
    {
        return array_intersect_key($data, array_flip(self::columns($def)));
    }

    private static function column(array $def, string $column): string
    {
        if (!in_array($column, self::columns($def), true)) {
            throw new \InvalidArgumentException('Colonne hors définition : ' . $column);
        }
        return $column;
    }

    /** @return array{table: string, pk: string, owner: string, position: string} */
    private static function linkDef(array $def): array
    {
        $link = $def['images'] ?? null;
        if (!is_array($link)) {
            throw new \InvalidArgumentException('Pas de table de liaison d\'images pour ' . $def['table']);
        }
        return [
            'table'    => self::identifier($link['table']),
            'pk'       => self::identifier($link['pk']),
            'owner'    => self::identifier($link['owner']),
            'position' => self::identifier($link['position']),
        ];
    }

    /** Défense en profondeur : un identifiant SQL ne contient que [a-z0-9_]. */
    private static function identifier(string $name): string
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException('Identifiant SQL invalide : ' . $name);
        }
        return $name;
    }
}
