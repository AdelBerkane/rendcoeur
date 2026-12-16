<?php

namespace Models;

use Core\Database;
use Core\Lang;

/**
 * Vidéo de la page : un lien YouTube/Vimeo par langue (au plus une ligne 'fr' et une 'en').
 */
final class VideoModel
{
    /**
     * Page d'édition : un bloc par langue, identifié par la colonne lang (ni ajout ni suppression).
     * Lien vide : enregistré à NULL, la ligne (et son titre) est gardée ; voir get() pour l'affichage.
     */
    public const ADMIN = [
        'table'  => 'videos',
        'pk'     => 'id__video',
        'order'  => 'lang',
        'label'  => 'Vidéo',
        'key'    => 'lang',
        'langs'  => [
            'fr' => ['label' => 'Vidéo (FR)',
                     'help' => 'Lien vide : pas de vidéo sur la page française.'],
            'en' => ['label' => 'Vidéo (EN)',
                     'help' => 'Lien vide : la page anglaise montre la vidéo française, ou rien si elle n’a pas de lien non plus.'],
        ],
        'fields' => [
            'url'   => ['type' => 'line', 'label' => 'Lien YouTube ou Vimeo', 'max' => 500, 'video' => true,
                        'help' => 'Ex. https://www.youtube.com/watch?v=… ou https://vimeo.com/…'],
            'title' => ['type' => 'line', 'label' => 'Titre', 'max' => 255,
                        'help' => 'Vide : « Vidéo » sur la page française, « Video » sur la page anglaise.'],
        ],
    ];

    /**
     * La vidéo de la langue demandée, sinon celle de la langue par défaut (français).
     * Seules les lignes avec un lien comptent : une ligne anglaise sans lien laisse place à la française.
     * Titre et lien viennent de la même ligne. Aucun lien : null.
     *
     * @return array{title: ?string, url: string}|null
     */
    public static function get(string $lang): ?array
    {
        $l = Lang::valid($lang);

        return Database::fetch(
            "select v.title, v.url
             from videos v
             where v.lang in (:lang, :fallback)
               and v.url is not null and v.url <> ''
             order by v.lang = :preferred desc
             limit 1",
            ['lang' => $l, 'fallback' => Lang::DEFAULT, 'preferred' => $l]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public static function getAllRaw(): array
    {
        return AdminTable::all(self::ADMIN);
    }

    /** @return array<string, mixed>|null */
    public static function findRaw(int $id): ?array
    {
        return AdminTable::find(self::ADMIN, $id);
    }

    /** Ligne d'une langue ('fr' ou 'en'), null si elle n'existe pas. Code hors liste blanche → null. */
    public static function findRawByKey(string $lang): ?array
    {
        if (!in_array($lang, Lang::SUPPORTED, true)) {
            return null;
        }
        return AdminTable::findBy(self::ADMIN, 'lang', $lang);
    }
}
