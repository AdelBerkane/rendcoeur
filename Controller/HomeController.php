<?php

namespace Controller;

use Core\Lang;
use Core\View;
use Models\BiographyModel;
use Models\HeroModel;
use Models\ProjectModel;
use Models\VideoModel;
use Services\ContactService;
use Services\VideoEmbed;

/**
 * Page principale (/ et /en), publique et en lecture seule.
 * Le contenu vient de la base dans la langue de la page (anglais vide → français).
 */
final class HomeController
{
    public function index(string $lang = Lang::DEFAULT): void
    {
        Lang::set($lang);
        View::render('home', $this->pageData());
    }

    private function pageData(): array
    {
        $lang = Lang::get();

        // Images absentes du disque retirées (jamais de <img> cassée) ; un projet sans image
        // garde sa bande, avec un fond uni à la place de l'image.
        $projects = [];
        foreach (ProjectModel::getAll($lang) as $project) {
            $project['images'] = $this->existingImages($project['images']);
            $projects[] = $project;
        }

        // Vidéo de la langue, sinon la française. Pas de lien ou lien non reconnu : null, section masquée.
        $video = VideoModel::get($lang);
        $embed = VideoEmbed::fromUrl($video['url'] ?? null);
        $video = $embed === null ? null : ['title' => $video['title'] ?? null, 'embed' => $embed];

        return [
            'hero'     => $this->hero($lang),
            'about'    => BiographyModel::get($lang) ?? ['title' => null, 'text' => ''],
            'projects' => $projects,
            'video'    => $video,
            'contact'  => ContactService::formState(),
        ];
    }

    /**
     * En-tête de page (table heroes). Pas de ligne ou champ vide : titre par défaut t('hero.title'),
     * pas d'accroche, de légende ni d'image. Fichier absent du disque : pas d'image (jamais de <img> cassée).
     */
    private function hero(string $lang): array
    {
        $row = HeroModel::get($lang) ?? [];
        $text = static function (string $key) use ($row): ?string {
            $value = trim((string) ($row[$key] ?? ''));
            return $value === '' ? null : $value;
        };

        $path = $text('image_path');
        if ($path !== null && !$this->fileExists($path)) {
            $path = null;
        }

        return [
            'title'      => $text('title') ?? Lang::t('hero.title'),
            'text'       => $text('text'),
            'caption'    => $text('caption'),
            'image_path' => $path,
            'image_alt'  => $path === null ? null : (string) ($row['image_alt'] ?? ''),
        ];
    }

    /** Retire les images dont le fichier n'existe pas (jamais de <img> cassée). */
    private function existingImages(array $images): array
    {
        return array_values(array_filter($images, fn(array $img) => $this->fileExists($img['path'] ?? '')));
    }

    private function fileExists(string $path): bool
    {
        return $path !== '' && !str_contains($path, '..') && is_file(ROOT . '/' . $path);
    }
}
