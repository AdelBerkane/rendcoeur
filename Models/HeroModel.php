<?php

namespace Models;

use Core\Database;
use Core\Lang;

/**
 * En-tête de la page principale (hero) : titre, accroche, image et légende. Une seule ligne est utilisée.
 * Titre : la partie entre crochets est surlignée (« Rend[coeur0420] », voir marked() dans views/helpers.php).
 */
final class HeroModel
{
    /** Page d'édition : une seule ligne, ni ajout ni suppression (créée au premier enregistrement). */
    public const ADMIN = [
        'table'   => 'heroes',
        'pk'      => 'id__hero',
        'order'   => 'id__hero',
        'label'   => 'En-tête',
        'summary' => 'title',
        'single'  => true,
        'image'   => true,
        'fields'  => [
            'title'   => ['type' => 'line', 'label' => 'Titre', 'max' => 255, 'translatable' => true,
                          'help' => 'Mettez entre crochets la partie surlignée, ex. Rend[coeur0420]. Vide : « Rendcoeur0420 ».'],
            'text'    => ['type' => 'text', 'label' => 'Accroche', 'max' => 65535, 'translatable' => true,
                          'help' => 'Texte sous le titre. Texte brut, une ligne vide sépare deux paragraphes. Vide : pas d’accroche.'],
            'caption' => ['type' => 'line', 'label' => 'Légende de l’image', 'max' => 255, 'translatable' => true,
                          'help' => 'Texte visible sous l’image, ex. « Fresque, 2,9 × 2,3 m ». Vide : pas de légende.'],
        ],
    ];

    /**
     * Lecture publique. Anglais vide → français ; titre vide partout → null (le contrôleur met t('hero.title')).
     *
     * @return array{title: ?string, text: ?string, caption: ?string, image_path: ?string, image_alt: ?string}|null
     */
    public static function get(string $lang): ?array
    {
        $l = Lang::valid($lang);

        return Database::fetch(
            "select coalesce(nullif(h.title_{$l}, ''), h.title_fr) as title,
                    coalesce(nullif(h.text_{$l}, ''), h.text_fr) as text,
                    coalesce(nullif(h.caption_{$l}, ''), h.caption_fr) as caption,
                    i.path as image_path,
                    coalesce(nullif(i.alt_{$l}, ''), i.alt_fr) as image_alt
             from heroes h
             left join images i on i.id__image = h.fkid__image
             order by h.id__hero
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
