<?php

namespace Controller;

use Core\Lang;
use Core\View;
use Models\BiographyModel;
use Models\ProjectModel;
use Models\VideoModel;
use Services\ContactService;
use Services\VideoEmbed;

/**
 * Page principale (/ et /en), publique et en lecture seule.
 * Le contenu vient de la base dans la langue de la page ; l'en-tête (hero) vient de lang/*.php.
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

        $hero = $this->hero();
        if ($hero['image_path'] !== null && !$this->fileExists($hero['image_path'])) {
            $hero['image_path'] = null;
        }

        // Vidéo de la langue, sinon la française. Lien absent ou non reconnu : section masquée.
        $video = VideoModel::get($lang);
        $video = [
            'title' => $video['title'] ?? null,
            'embed' => VideoEmbed::fromUrl($video['url'] ?? null),
        ];

        return [
            'hero'     => $hero,
            'about'    => BiographyModel::get($lang) ?? ['title' => null, 'text' => ''],
            'projects' => $projects,
            'video'    => $video,
            'contact'  => ContactService::formState(),
        ];
    }

    /** En-tête de page : phrase d'accroche et image principale (pas en base). */
    private function hero(): array
    {
        return [
            'tagline'    => Lang::t('hero.tagline'),
            'image_path' => 'assets/img/img-7171.jpg',
            'image_alt'  => Lang::t('hero.image_alt'),
            'caption'    => Lang::t('hero.caption'),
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
