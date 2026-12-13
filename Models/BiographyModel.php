<?php

namespace Models;

use Core\Database;
use Core\Lang;

/**
 * Présentation de l'artiste (section « À propos »). Une seule ligne est utilisée.
 */
final class BiographyModel
{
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
}
