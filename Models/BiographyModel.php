<?php

namespace Models;

use Core\Database;
use Core\Lang;

/**
 * Présentation de l'artiste (section « À propos »). Une seule ligne est utilisée.
 */
final class BiographyModel
{
    /** Page d'édition : une seule ligne, ni ajout ni suppression (créée au premier enregistrement). */
    public const ADMIN = [
        'table'   => 'biographies',
        'pk'      => 'id__biography',
        'order'   => 'id__biography',
        'label'   => 'À propos',
        'summary' => 'title',
        'single'  => true,
        'fields'  => [
            'title' => ['type' => 'line', 'label' => 'Titre', 'max' => 255, 'translatable' => true,
                        'help' => 'Vide : « À propos » sur la page française, « About » sur la page anglaise.'],
            'text'  => ['type' => 'text', 'label' => 'Texte', 'max' => 65535, 'required' => true, 'translatable' => true,
                        'help' => 'Texte brut. Une ligne vide sépare deux paragraphes.'],
        ],
    ];

    /**
     * Texte : anglais vide → français. Titre : vide → null, la vue affiche alors t('about.title')
     * (jamais le titre français sur la page anglaise).
     *
     * @return array{title: ?string, text: string}|null
     */
    public static function get(string $lang): ?array
    {
        $l = Lang::valid($lang);

        return Database::fetch(
            "select nullif(b.title_{$l}, '') as title,
                    coalesce(nullif(b.text_{$l}, ''), b.text_fr) as text
             from biographies b
             order by b.id__biography
             limit 1"
        );
    }

    /** @return array<int, array<string, mixed>> colonnes brutes (fr et en), sans repli de langue */
    public static function getAllRaw(): array
    {
        return AdminTable::all(self::ADMIN);
    }

    /** @return array<string, mixed>|null */
    public static function findRaw(int $id): ?array
    {
        return AdminTable::find(self::ADMIN, $id);
    }
}
