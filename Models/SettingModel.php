<?php

declare(strict_types=1);

namespace Models;

use Core\Database;

/**
 * Réglages clé / valeur (table settings), écrits seulement depuis la page d'édition.
 */
final class SettingModel
{
    public static function get(string $name): ?string
    {
        $row = Database::fetch('select s.value from settings s where s.name = :name', ['name' => $name]);
        return $row === null ? null : ($row['value'] === null ? null : (string) $row['value']);
    }

    /** Crée ou met à jour (upsert sur name). */
    public static function set(string $name, ?string $value): void
    {
        Database::query(
            'insert into settings (name, value) values (:name, :value)
             on duplicate key update value = values(value)',
            ['name' => $name, 'value' => $value]
        );
    }
}
