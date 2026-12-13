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
     * La vidéo de la langue demandée, sinon celle de la langue par défaut (français).
     *
     * @return array{title: ?string, url: string}|null
     */
    public static function get(string $lang): ?array
    {
        $l = Lang::valid($lang);

        return Database::fetch(
            'select v.title, v.url
             from videos v
             where v.lang in (:lang, :fallback)
             order by v.lang = :preferred desc
             limit 1',
            ['lang' => $l, 'fallback' => Lang::DEFAULT, 'preferred' => $l]
        );
    }
}
